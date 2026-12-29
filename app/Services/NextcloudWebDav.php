<?php

namespace App\Services;

use App\Project;
use App\ProjectReport;
use App\ProjectReportTeamFile;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class NextcloudWebDav
{
    private $client;
    private $timeout;

    public function __construct(Client $client = null)
    {
        $this->client = $client ?: new Client();
        $this->timeout = (int) config('filesystems.project_report_nextcloud_timeout', 60);
    }

    public function reportPath(ProjectReport $report, $fileName = null)
    {
        $project = $report->project;
        $projectFolder = $project ? (string) $project->link_dokumen : '';
        $subdirectory = trim((string) config('filesystems.project_report_nextcloud_subdirectory', '30_Preventive_Maintenance'));

        if (!Project::isValidNextcloudFolderName($projectFolder)) {
            throw new NextcloudWebDavException('Nama folder project belum diisi atau mengandung karakter path yang tidak diperbolehkan.');
        }

        if (!Project::isValidNextcloudFolderName($subdirectory)) {
            throw new NextcloudWebDavException('Subfolder laporan Nextcloud belum dikonfigurasi atau mengandung karakter path yang tidak diperbolehkan.');
        }

        $root = $project
            ? $project->nextcloudRoot()
            : config('filesystems.project_report_nextcloud_root', '');
        $segments = $this->rootSegments($root);

        $fileName = $fileName ?: 'report-' . $report->getKey() . '.pdf';
        if (strpos($fileName, '/') !== false || strpos($fileName, '\\') !== false || $fileName === '.' || $fileName === '..') {
            throw new NextcloudWebDavException('Nama file laporan tidak valid.');
        }

        $segments[] = $projectFolder;
        $segments[] = $subdirectory;
        $segments[] = $fileName;

        return implode('/', $segments);
    }

    public function reportTeamPath(ProjectReportTeamFile $teamFile, $fileName = null)
    {
        $teamFile->loadMissing('report.project');
        $fileName = $fileName ?: $teamFile->uploadFilename();

        return $this->reportPath($teamFile->report, $fileName);
    }

    public function projectFolderPath(Project $project, $projectFolder = null)
    {
        $projectFolder = trim((string) ($projectFolder === null ? $project->link_dokumen : $projectFolder));

        if (!Project::isValidNextcloudFolderName($projectFolder)) {
            throw new NextcloudWebDavException('Nama folder project belum diisi atau mengandung karakter path yang tidak diperbolehkan.');
        }

        $segments = $this->rootSegments($project->nextcloudRoot());
        $segments[] = $projectFolder;

        return implode('/', $segments);
    }

    public function projectFolderExists(Project $project, $projectFolder = null)
    {
        $projectPath = $this->projectFolderPath($project, $projectFolder);
        $metadata = $this->fileMetadata($projectPath, $project);

        return !empty($metadata['exists']);
    }

    /**
     * Ensure the project folder and all configured maintenance subfolders exist.
     * Existing folders are intentionally treated as a successful, idempotent result.
     */
    public function ensureProjectFolders(Project $project, $projectFolder = null)
    {
        $company = $project->relationLoaded('company')
            ? $project->getRelation('company')
            : $project->company;

        if ($company) {
            $subdirectories = $company->projectNextcloudStandardSubdirectories();
        } else {
            $standardSubdirectories = config('filesystems.project_report_nextcloud_standard_subdirectories', []);
            if (!is_array($standardSubdirectories)) {
                throw new NextcloudWebDavException('Konfigurasi struktur folder standard Nextcloud harus berupa daftar folder.');
            }

            $subdirectories = array_map('trim', array_merge($standardSubdirectories, [
                trim((string) config('filesystems.project_report_nextcloud_subdirectory', '30_Preventive_Maintenance')),
                trim((string) config('filesystems.project_report_nextcloud_document_subdirectory', '31_Document_Maintenance')),
            ]));
        }

        $subdirectories = array_values(array_unique(array_filter($subdirectories, function ($directory) {
            return $directory !== '';
        })));

        foreach ($subdirectories as $subdirectory) {
            if (!Project::isValidNextcloudFolderName($subdirectory)) {
                throw new NextcloudWebDavException('Subfolder Nextcloud belum dikonfigurasi atau mengandung karakter path yang tidak diperbolehkan.');
            }
        }

        $projectPath = $this->projectFolderPath($project, $projectFolder);
        $this->ensureDirectory($projectPath, $project);

        foreach ($subdirectories as $subdirectory) {
            $this->ensureDirectory($projectPath . '/' . $subdirectory, $project);
        }
    }

    public function caseDocumentPath(Project $project, $fileName)
    {
        return $this->maintenanceDocumentPath($project, $fileName);
    }

    public function maintenanceDocumentPath(Project $project, $fileName)
    {
        $projectFolder = trim((string) $project->link_dokumen);
        $subdirectory = trim((string) config('filesystems.project_report_nextcloud_document_subdirectory', '31_Document_Maintenance'));

        if (!Project::isValidNextcloudFolderName($projectFolder)) {
            throw new NextcloudWebDavException('Folder Project di Nextcloud belum diisi atau tidak valid.');
        }

        if (!Project::isValidNextcloudFolderName($subdirectory)) {
            throw new NextcloudWebDavException('Subfolder dokumen maintenance belum dikonfigurasi dengan benar.');
        }

        if ($fileName === '' || strpos($fileName, '/') !== false || strpos($fileName, '\\') !== false) {
            throw new NextcloudWebDavException('Nama dokumen maintenance tidak valid.');
        }

        $segments = $this->rootSegments($project->nextcloudRoot());
        $segments[] = $projectFolder;
        $segments[] = $subdirectory;
        $segments[] = $fileName;

        return implode('/', $segments);
    }

    public function upload($localPath, $remotePath, Project $project)
    {
        if (!is_file($localPath) || !is_readable($localPath)) {
            throw new NextcloudWebDavException('File upload sementara tidak dapat dibaca.');
        }

        $stream = fopen($localPath, 'rb');
        if ($stream === false) {
            throw new NextcloudWebDavException('File upload sementara tidak dapat dibuka.');
        }

        try {
            $this->request('PUT', $remotePath, ['body' => $stream], [], $project);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    public function download($remotePath, Project $project)
    {
        return $this->request('GET', $remotePath, ['stream' => true], [], $project);
    }

    public function fileMetadata($remotePath, Project $project)
    {
        $response = $this->request('PROPFIND', $remotePath, [
            'headers' => ['Depth' => '0'],
        ], [200, 207, 404], $project);

        if ($response->getStatusCode() === 404) {
            return [
                'exists' => false,
                'is_collection' => false,
                'size' => null,
                'content_type' => null,
            ];
        }

        $metadata = [
            'exists' => true,
            'is_collection' => false,
            'size' => null,
            'content_type' => null,
        ];
        $xml = (string) $response->getBody();

        if ($xml === '' || !class_exists(\DOMDocument::class)) {
            return $metadata;
        }

        $previousUseInternalErrors = libxml_use_internal_errors(true);
        $document = new \DOMDocument();
        $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($previousUseInternalErrors);

        if (!$loaded) {
            return $metadata;
        }

        $xpath = new \DOMXPath($document);
        $sizeNode = $xpath->query('//*[local-name()="getcontentlength"]')->item(0);
        $typeNode = $xpath->query('//*[local-name()="getcontenttype"]')->item(0);

        $metadata['is_collection'] = $xpath->query('//*[local-name()="resourcetype"]/*[local-name()="collection"]')->length > 0;
        $metadata['size'] = $sizeNode && is_numeric(trim($sizeNode->textContent))
            ? (int) trim($sizeNode->textContent)
            : null;
        $metadata['content_type'] = $typeNode ? trim($typeNode->textContent) : null;

        return $metadata;
    }

    public function delete($remotePath, Project $project)
    {
        return $this->request('DELETE', $remotePath, [], [], $project);
    }

    private function ensureDirectory($remotePath, Project $project)
    {
        $response = $this->request('PROPFIND', $remotePath, [
            'headers' => ['Depth' => '0'],
        ], [200, 207, 404], $project);

        if ($response->getStatusCode() !== 404) {
            return;
        }

        // HTTP 405 can occur when another request created the same folder
        // between PROPFIND and MKCOL, so it is safe to treat it as existing.
        // HTTP 409 occurs when a parent collection does not exist yet; create
        // missing parent segments recursively and retry.
        $mkcolResponse = $this->request('MKCOL', $remotePath, [], [201, 405, 409], $project);
        if ($mkcolResponse->getStatusCode() === 409) {
            $parentPos = strrpos(trim($remotePath, '/'), '/');
            if ($parentPos === false) {
                throw new NextcloudWebDavException(
                    'Nextcloud menolak permintaan WebDAV (HTTP 409). Folder tujuan Nextcloud tidak ditemukan. Periksa folder induk, nama folder project, dan subfolder.',
                    409
                );
            }

            $parentPath = substr(trim($remotePath, '/'), 0, $parentPos);
            $this->ensureDirectory($parentPath, $project);
            $this->request('MKCOL', $remotePath, [], [201, 405], $project);
        }
    }

    private function rootSegments($root)
    {
        $root = trim((string) $root, '/');
        if (!Project::isValidNextcloudRoot($root)) {
            throw new NextcloudWebDavException('Folder induk Nextcloud tidak valid.');
        }

        return $root === '' ? [] : explode('/', $root);
    }

    private function request($method, $remotePath, array $options, array $acceptedStatusCodes, Project $project)
    {
        $connection = $this->connectionForProject($project);
        $url = $this->urlForPath($remotePath, $connection);
        $options['auth'] = [$connection['username'], $connection['password']];
        $options['http_errors'] = false;
        $options['timeout'] = $this->timeout;
        $options['verify'] = true;

        try {
            $response = $this->client->request($method, $url, $options);
        } catch (GuzzleException $e) {
            throw new NextcloudWebDavException(
                'Tidak dapat terhubung ke Nextcloud. Periksa URL WebDAV, koneksi server, dan sertifikat HTTPS.',
                0,
                $e
            );
        }

        $statusCode = $response->getStatusCode();
        $isAccepted = in_array($statusCode, $acceptedStatusCodes, true)
            || (empty($acceptedStatusCodes) && $statusCode >= 200 && $statusCode < 300);

        if (!$isAccepted) {
            if ($statusCode === 401 || $statusCode === 403) {
                $message = 'Periksa username/app password Nextcloud dan izin tulis/baca pada folder tujuan.';
            } elseif ($statusCode === 404 || $statusCode === 409) {
                $message = 'Folder tujuan Nextcloud tidak ditemukan. Periksa folder induk, nama folder project, dan subfolder.';
            } else {
                $message = 'Periksa konfigurasi WebDAV, koneksi server, dan izin folder.';
            }

            throw new NextcloudWebDavException(
                'Nextcloud menolak permintaan WebDAV (HTTP ' . $statusCode . '). ' . $message,
                $statusCode
            );
        }

        return $response;
    }

    private function urlForPath($remotePath, array $connection)
    {
        $segments = explode('/', trim((string) $remotePath, '/'));
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new NextcloudWebDavException('Path file Nextcloud tidak valid.');
            }
        }

        $encodedPath = implode('/', array_map('rawurlencode', $segments));

        return $connection['webdav_url'] . '/' . rawurlencode($connection['username']) . '/' . $encodedPath;
    }

    private function connectionForProject(Project $project)
    {
        $integration = $project->relationLoaded('nextcloudIntegration')
            ? $project->getRelation('nextcloudIntegration')
            : $project->nextcloudIntegration;

        if ($project->getAttribute('nextcloud_integration_id') !== null && !$integration) {
            throw new NextcloudWebDavException('Profil koneksi Nextcloud untuk project ini tidak ditemukan.');
        }

        if ($project->getAttribute('nextcloud_integration_id') === null && !$integration) {
            $company = $project->relationLoaded('company')
                ? $project->getRelation('company')
                : $project->company;

            if ($company) {
                $companyIntegration = $company->relationLoaded('currentNextcloudIntegration')
                    ? $company->getRelation('currentNextcloudIntegration')
                    : $company->currentNextcloudIntegration;

                if ($company->getAttribute('current_nextcloud_integration_id') !== null && !$companyIntegration) {
                    throw new NextcloudWebDavException('Profil koneksi Nextcloud aktif untuk company tidak ditemukan.');
                }

                $integration = $companyIntegration;
            }
        }

        if (
            $integration
            && (int) $integration->company_id !== (int) $project->company_id
        ) {
            throw new NextcloudWebDavException('Profil koneksi Nextcloud tidak sesuai dengan company project.');
        }

        $webdavUrl = $integration
            ? $integration->webdav_url
            : config('filesystems.project_report_nextcloud_webdav_url', '');
        $username = $integration
            ? $integration->username
            : config('filesystems.project_report_nextcloud_username', '');
        $password = $integration
            ? $integration->password
            : config('filesystems.project_report_nextcloud_password', '');

        $webdavUrl = rtrim(trim((string) $webdavUrl), '/');
        $username = trim((string) $username);
        $password = (string) $password;
        $urlParts = parse_url($webdavUrl);

        if ($webdavUrl === '' || $username === '' || $password === '') {
            throw new NextcloudWebDavException('Konfigurasi WebDAV Nextcloud untuk company ini belum lengkap.');
        }

        if (
            !is_array($urlParts)
            || strtolower($urlParts['scheme'] ?? '') !== 'https'
            || empty($urlParts['host'])
            || isset($urlParts['user'])
            || isset($urlParts['pass'])
            || isset($urlParts['query'])
            || isset($urlParts['fragment'])
        ) {
            throw new NextcloudWebDavException('URL WebDAV Nextcloud harus menggunakan HTTPS, memiliki host yang valid, dan tidak berisi kredensial.');
        }

        return [
            'webdav_url' => $webdavUrl,
            'username' => $username,
            'password' => $password,
        ];
    }
}

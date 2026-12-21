<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$project = new App\Project([
    'nama_project' => 'Test',
    'link_dokumen' => '2026_Test',
]);
$project->exists = true;

$errors = new Illuminate\Support\ViewErrorBag();
$errors->put('default', new Illuminate\Support\MessageBag());

$html = view('project.partials.form-project-info', [
    'project' => $project,
    'categories' => collect([1 => 'Cat']),
    'statusim' => collect([1 => 'Active']),
    'statusma' => collect([1 => 'Active']),
    'clients' => collect([]),
    'saless' => collect([]),
    'mprojectmanager' => collect([1 => 'PM']),
    'teamSupports' => collect([]),
    'selectedTeamSupports' => [],
    'isNextcloudDisk' => true,
    'nextcloudFolderExists' => true,
    'nextcloudCheckError' => null,
    'isNextcloudFolderLocked' => true,
    'errors' => $errors,
])->render();

echo (strpos($html, 'disabled') !== false ? 'DISABLED FOUND' : 'DISABLED MISSING') . PHP_EOL;
echo (strpos($html, 'Folder sudah ada di Nextcloud') !== false ? 'BADGE FOUND' : 'BADGE MISSING') . PHP_EOL;
echo (strpos($html, 'name="link_dokumen"') !== false ? 'FIELD FOUND' : 'FIELD MISSING') . PHP_EOL;

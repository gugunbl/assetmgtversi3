<?php

namespace App\Jobs;

use App\Services\AI\GeminiVisionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessDailyTaskReportImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;

    public $timeout = 180;

    protected $path;

    protected $importId;

    public function __construct(string $path, int $importId)
    {
        $this->path = $path;
        $this->importId = $importId;
    }

    public function handle(GeminiVisionService $aiService)
    {
        $isTextImport = strtolower(pathinfo($this->path, PATHINFO_EXTENSION)) === 'txt';

        DB::table('daily_task_report_imports')->where('id', $this->importId)->update([
            'status' => 'processing',
            'message' => $isTextImport
                ? 'Teks laporan sedang dianalisis oleh Gemini AI.'
                : 'Gambar sedang dianalisis oleh Gemini AI.',
            'updated_at' => now(),
        ]);

        $fullPath = storage_path('app/public/' . $this->path);

        if (!is_file($fullPath)) {
            throw new \RuntimeException('Uploaded report file is missing: ' . $this->path);
        }

        $result = $isTextImport
            ? $aiService->extractFromText((string) file_get_contents($fullPath))
            : $aiService->extractFromImage($fullPath);

        if (empty($result['success']) || empty($result['data'])) {
            throw new \RuntimeException($result['error'] ?? 'Gemini returned no report data.');
        }

        $data = $result['data'];
        $reports = (!empty($data['reports']) && is_array($data['reports']))
            ? $data['reports']
            : [$data];

        $insertedDays = 0;
        $insertedActivities = 0;
        $processedEmployees = [];

        foreach ($reports as $reportData) {
            $employeeName = trim((string) ($reportData['employee_name'] ?? 'Unknown'));
            if ($employeeName === '') {
                $employeeName = 'Unknown';
            }

            if (!empty($reportData['entries']) && is_array($reportData['entries'])) {
                $entries = $reportData['entries'];
            } else {
                $entries = [[
                    'report_date' => $reportData['report_date'] ?? date('Y-m-d'),
                    'day_name' => $reportData['day_name'] ?? null,
                    'activities' => $reportData['activities'] ?? [],
                ]];
            }

            foreach ($entries as $entry) {
                $reportDate = $entry['report_date'] ?? date('Y-m-d');
                $activities = $entry['activities'] ?? [];

                if (empty($activities)) {
                    continue;
                }

                $exists = DB::table('daily_task_reports')
                    ->where('employee_name', $employeeName)
                    ->where('report_date', $reportDate)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $activitiesToInsert = [];
                $totalMinutes = 0;

                foreach ($activities as $activity) {
                    $duration = $activity['duration_minutes'] ?? null;

                    if ($duration === null && !empty($activity['start_time']) && !empty($activity['end_time'])) {
                        try {
                            $start = \Carbon\Carbon::parse($activity['start_time']);
                            $end = \Carbon\Carbon::parse($activity['end_time']);
                            $duration = abs($start->diffInMinutes($end));
                        } catch (\Exception $e) {
                            $duration = null;
                        }
                    }

                    $totalMinutes += (int) ($duration ?? 0);
                    $activitiesToInsert[] = [
                        'start_time' => $activity['start_time'] ?? '00:00',
                        'end_time' => $activity['end_time'] ?? '00:00',
                        'activity_description' => $activity['description'] ?? '',
                        'duration_minutes' => $duration,
                        'is_parallel' => $activity['is_parallel'] ?? false,
                        'created_at' => now(),
                    ];
                }

                $effectiveHours = 8;
                $utilizationPct = $totalMinutes > 0
                    ? round(($totalMinutes / 60) / $effectiveHours * 100, 2)
                    : ($reportData['work_utilization_percentage'] ?? null);
                $hours = floor($totalMinutes / 60);
                $minutes = $totalMinutes % 60;
                $totalProductiveTime = $totalMinutes > 0
                    ? sprintf('%02d:%02d:00', $hours, $minutes)
                    : ($reportData['total_productive_time'] ?? null);

                DB::transaction(function () use (
                    $employeeName,
                    $reportDate,
                    $entry,
                    $totalProductiveTime,
                    $utilizationPct,
                    $effectiveHours,
                    $result,
                    $reportData,
                    $activitiesToInsert,
                    $isTextImport
                ) {
                    $reportId = DB::table('daily_task_reports')->insertGetId([
                        'employee_name' => $employeeName,
                        'report_date' => $reportDate,
                        'day_name' => $entry['day_name'] ?? null,
                        'total_productive_time' => $totalProductiveTime,
                        'work_utilization_percentage' => $utilizationPct,
                        'effective_work_hours' => $effectiveHours,
                        'image_path' => $this->path,
                        'ocr_method' => $isTextImport ? 'gemini_text' : 'gemini',
                        'ai_confidence_score' => $result['confidence'] ?? null,
                        'raw_ai_response' => json_encode($result['raw_response'] ?? []),
                        'extracted_entities' => json_encode($reportData),
                        'status' => 'ai_parsed',
                        'processed_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    foreach ($activitiesToInsert as &$activity) {
                        $activity['report_id'] = $reportId;
                    }
                    unset($activity);

                    DB::table('task_activities')->insert($activitiesToInsert);
                });

                $insertedDays++;
                $insertedActivities += count($activitiesToInsert);
                $processedEmployees[$employeeName] = true;
            }
        }

        $employeeNames = array_keys($processedEmployees);
        $employeeLabel = count($employeeNames) > 1
            ? count($employeeNames) . ' karyawan (' . implode(', ', $employeeNames) . ')'
            : ($employeeNames[0] ?? 'Unknown');

        $message = $insertedDays > 0
            ? "Berhasil mengimpor {$insertedDays} hari dan {$insertedActivities} aktivitas untuk {$employeeLabel}."
            : 'Proses selesai, tetapi tidak ada data baru. Tanggal mungkin duplikat atau aktivitas tidak ditemukan.';

        DB::table('daily_task_report_imports')->where('id', $this->importId)->update([
            'status' => 'completed',
            'message' => $message,
            'inserted_days' => $insertedDays,
            'inserted_activities' => $insertedActivities,
            'updated_at' => now(),
        ]);

        Log::info('Daily task report import completed.', [
            'import_id' => $this->importId,
            'file_path' => $this->path,
            'employees' => $employeeNames,
            'inserted_days' => $insertedDays,
            'inserted_activities' => $insertedActivities,
        ]);
    }

    public function failed(\Throwable $exception)
    {
        DB::table('daily_task_report_imports')->where('id', $this->importId)->update([
            'status' => 'failed',
            'message' => 'Gagal memproses laporan dengan AI. Silakan coba lagi beberapa saat lagi.',
            'updated_at' => now(),
        ]);

        Log::error('Daily task report import job failed.', [
            'import_id' => $this->importId,
            'image_path' => $this->path,
            'error' => $exception->getMessage(),
        ]);
    }
}
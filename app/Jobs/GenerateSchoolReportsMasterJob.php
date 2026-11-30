<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Bus;
use Illuminate\Bus\Batch;
use App\Models\ReportBatch;
use App\Jobs\GenerateClassSectionReportJob;
use App\Jobs\MergeClassSectionPdfJob;

class GenerateSchoolReportsMasterJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $schoolId;
    public array $studentIds;
    public int $termId;
    public ?int $report_batch = null;
    public ?string $action = null;

    public $timeout = 3600;
    public $tries = 3;

    public function __construct(int $schoolId, array $studentIds = [], $termId, ?int $report_batch = null, ?string $action = null) {
        $this->schoolId = $schoolId;
        $this->studentIds = $studentIds;
        $this->termId = $termId;
        $this->report_batch = $report_batch;
        $this->action = $action;
    }


    public function handle() {
        
        $students = DB::table('students')
            ->where('school_id', $this->schoolId)
            ->where('status', 'active')
            ->select('id', 'class_id', 'section_id')
            ->when(!empty($this->studentIds), fn($q) => $q->whereIn('id', $this->studentIds))
            ->get();


        if ($students->isEmpty()) {
            Log::warning("No students found", ['school_id' => $this->schoolId]);
            return;
        }

        $classSections = [];
        foreach ($students as $s) {
            $classSections[$s->class_id][$s->section_id][] = $s->id;
        }

        $totalStudents = $students->count();

        ReportBatch::where('id', $this->report_batch)
        ->update([
            'total_students' => $totalStudents,
            'completed_students' => 0,
            'status' => 'in_progress',
        ]);


        foreach ($classSections as $classId => $sections) {
            foreach ($sections as $sectionId => $studentIds) {
                GenerateClassSectionReportJob::dispatch(
                    $this->schoolId,
                    $classId,
                    $sectionId,
                    $studentIds,
                    $this->report_batch,
                    $this->termId,
                    $this->action
                )->onQueue('report_generation');
            }
        }

    }

}
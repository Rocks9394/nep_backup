<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * The figures of the Activity Analytics dashboard: P.E. sessions and attendance from view_dart,
 * the most active trainers, the latest activity reports and each class's students and sessions.
 */
class ActivityDashboardDataService
{
    /**
     * Most trainers and latest activity reports loaded; the Dashboard shows the top 10 and the latest 5,
     * the Trainers and Recent activities pages show them all.
     */
    private const TRAINER_LIMIT = 50;

    private const LATEST_ACTIVITY_LIMIT = 25;

    /**
     * Activity figures of one school for the terms of the selected academic year.
     *
     * Example: 3 terms with 120 reported sessions by 4 trainers → sessions 120, trainers 4, plus up to 50
     * trainers by sessions, the 25 latest reports and one row per class and section.
     *
     * @param  array<int, int>  $termIds  The school's terms in the selected academic year.
     * @return array{sessions: int, trainers: int, unique_activities: int, present: int, absent: int, trainers_list: array<int, array{name: string, sessions: int, days_active: int}>, latest: array<int, array{date: string, activity: string, trainer: string, class_name: string, section: string, period: string}>, classes: array<int, array{name: string, section: string, students: int, boys: int, girls: int, sessions: int, present: int}>}
     */
    public function forSchoolYear(int $schoolId, string $academicYear, array $termIds): array
    {
        $activitySummary = $termIds === []
            ? (object) ['sessions' => 0, 'trainers' => 0, 'unique_activities' => 0, 'present' => 0, 'absent' => 0]
            : DB::table('view_dart')
                ->where('school_id', $schoolId)
                ->whereIn('term_master_id', $termIds)
                ->selectRaw('
                    COUNT(*) as sessions,
                    COUNT(DISTINCT trainer_id) as trainers,
                    COUNT(DISTINCT activity_id) as unique_activities,
                    COALESCE(SUM(present), 0) as present,
                    COALESCE(SUM(absent), 0) as absent
                ')
                ->first();
        $trainerRows = $termIds === []
            ? collect()
            : DB::table('view_dart as activity_record')
                ->join('users as trainer', 'trainer.id', '=', 'activity_record.trainer_id')
                ->where('activity_record.school_id', $schoolId)
                ->whereIn('activity_record.term_master_id', $termIds)
                ->selectRaw('trainer.name, COUNT(*) as sessions, COUNT(DISTINCT activity_record.date) as days_active')
                ->groupBy('trainer.id', 'trainer.name')
                ->orderByDesc('sessions')
                ->limit(self::TRAINER_LIMIT)
                ->get();
        $latestActivities = $termIds === []
            ? collect()
            : DB::table('view_dart as activity_record')
                ->leftJoin('users as trainer', 'trainer.id', '=', 'activity_record.trainer_id')
                ->leftJoin('activity as activity_item', 'activity_item.id', '=', 'activity_record.activity_id')
                ->leftJoin('custom_classes as custom_class', 'custom_class.id', '=', 'activity_record.custm_cls_id')
                ->leftJoin('class as school_class', 'school_class.id', '=', 'custom_class.class_id')
                ->where('activity_record.school_id', $schoolId)
                ->whereIn('activity_record.term_master_id', $termIds)
                ->orderByDesc('activity_record.date')
                ->limit(self::LATEST_ACTIVITY_LIMIT)
                ->get([
                    'activity_record.date',
                    'activity_item.title as activity',
                    'trainer.name as trainer',
                    'school_class.name as class_name',
                    'custom_class.section',
                    'activity_record.period',
                ]);
        $classSummaryRows = DB::table('students as s')
            ->leftJoin('custom_classes as custom_class', 'custom_class.id', '=', 's.custom_class_id')
            ->leftJoin('class as school_class', 'school_class.id', '=', 's.class_id')
            ->where('s.school_id', $schoolId)
            ->where('s.academic_year', $academicYear)
            ->whereIn('s.status', ['active', 'promoted'])
            ->selectRaw("
                s.class_id,
                s.custom_class_id,
                COALESCE(school_class.name, CONCAT('Class ', s.class_id)) as class_name,
                COALESCE(custom_class.section, 'All sections') as section,
                COUNT(*) as students,
                SUM(CASE WHEN LOWER(s.gender) IN ('male', 'boy', 'boys') THEN 1 ELSE 0 END) as boys,
                SUM(CASE WHEN LOWER(s.gender) IN ('female', 'girl', 'girls') THEN 1 ELSE 0 END) as girls
            ")
            ->groupBy('s.class_id', 's.custom_class_id', 'school_class.name', 'custom_class.section')
            ->orderBy('s.class_id')
            ->get();
        $classSessionCounts = $termIds === []
            ? collect()
            : DB::table('view_dart')
                ->where('school_id', $schoolId)
                ->whereIn('term_master_id', $termIds)
                ->selectRaw('custm_cls_id, COUNT(*) as sessions, COALESCE(SUM(present), 0) as present')
                ->groupBy('custm_cls_id')
                ->get()
                ->keyBy('custm_cls_id');
        $activityClasses = $classSummaryRows->map(function (object $class) use ($classSessionCounts): array {
            $sessions = $classSessionCounts->get($class->custom_class_id);

            return [
                'name' => (string) $class->class_name,
                'section' => (string) $class->section,
                'students' => (int) $class->students,
                'boys' => (int) $class->boys,
                'girls' => (int) $class->girls,
                'sessions' => (int) ($sessions->sessions ?? 0),
                'present' => (int) ($sessions->present ?? 0),
            ];
        })->all();

        return [
            'sessions' => (int) $activitySummary->sessions,
            'trainers' => (int) $activitySummary->trainers,
            'unique_activities' => (int) $activitySummary->unique_activities,
            'present' => (int) $activitySummary->present,
            'absent' => (int) $activitySummary->absent,
            'trainers_list' => $trainerRows->map(fn (object $trainer): array => [
                'name' => (string) $trainer->name,
                'sessions' => (int) $trainer->sessions,
                'days_active' => (int) $trainer->days_active,
            ])->all(),
            'latest' => $latestActivities->map(fn (object $activity): array => [
                'date' => (string) $activity->date,
                'activity' => (string) ($activity->activity ?? 'Activity'),
                'trainer' => (string) ($activity->trainer ?? '—'),
                'class_name' => (string) ($activity->class_name ?? '—'),
                'section' => (string) ($activity->section ?? '—'),
                'period' => (string) ($activity->period ?? '—'),
            ])->all(),
            'classes' => $activityClasses,
        ];
    }
}

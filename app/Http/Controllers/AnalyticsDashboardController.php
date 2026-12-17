<?php

namespace App\Http\Controllers;

use App\Services\ActivityDashboardDataService;
use App\Services\AnalyticsDashboardDataService;
use App\Services\CwsnFitnessNationalApi;
use App\Services\NationalFitnessDistributionApi;
use App\Services\NationalHealthDistributionApi;
use App\Services\Rankings\SchoolRankingCalculator;
use App\Services\Rankings\SchoolRankingReader;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;

class AnalyticsDashboardController extends Controller
{
    public function __construct(
        private AnalyticsDashboardDataService $dashboardDataService,
        private ActivityDashboardDataService $activityDataService = new ActivityDashboardDataService,
    ) {}

    /**
     * @var array<string, array{label: string, description: string, icon: string}>
     */
    private const PAGES = [
        'overview' => [
            'label' => 'Dashboard',
            'description' => 'School-wide wellbeing and fitness indicators for the selected academic year.',
            'icon' => 'analytics-icon-grid',
        ],
        'health' => [
            'label' => 'Health indicators',
            'description' => 'BMI health categories and changes between terms.',
            'icon' => 'analytics-icon-heart',
        ],
        'fitness' => [
            'label' => 'Fitness indicators',
            'description' => 'Fitness skill-level distribution and test results.',
            'icon' => 'analytics-icon-activity',
        ],
        'trends' => [
            'label' => 'Trends & benchmarks',
            'description' => 'Test results by term and age- and gender-aware benchmark comparisons.',
            'icon' => 'analytics-icon-grid',
        ],
        'cwsn' => [
            'label' => 'CWSN insights',
            'description' => 'Inclusive fitness outcomes and skill-level results.',
            'icon' => 'analytics-icon-accessibility',
        ],
        'rankings' => [
            'label' => 'School rankings',
            'description' => 'School health and fitness indicators compared with benchmarks.',
            'icon' => 'analytics-icon-award',
        ],
        'geography' => [
            'label' => 'Geographic view',
            'description' => 'Health and fitness results by state and district.',
            'icon' => 'analytics-icon-map',
        ],
    ];

    /**
     * Pages of the Activity Analytics menu, a dashboard of its own beside Analytics. "overview" is its Dashboard,
     * which shows every activity panel; the other pages show one panel each.
     *
     * @var array<string, array{label: string, description: string, icon: string}>
     */
    private const ACTIVITY_PAGES = [
        'overview' => [
            'label' => 'Dashboard',
            'description' => 'P.E. sessions, attendance, trainers and recent activities for the selected academic year.',
            'icon' => 'analytics-icon-grid',
        ],
        'classes' => [
            'label' => 'Class sessions',
            'description' => 'Students, sessions and attendance by class and section.',
            'icon' => 'analytics-icon-users',
        ],
        'trainers' => [
            'label' => 'Trainers',
            'description' => 'Trainers with reported sessions and the days they were active.',
            'icon' => 'analytics-icon-award',
        ],
        'recent' => [
            'label' => 'Recent activities',
            'description' => 'The latest activity reports by class.',
            'icon' => 'analytics-icon-clock',
        ],
    ];

    private const OTHER_MENU_GROUPS = [
        [
            'label' => 'School Management',
            'aria_label' => 'School management menu',
            'items' => [
                ['label' => 'Manage Students', 'icon' => 'analytics-icon-users', 'route' => 'managestudent'],
                ['label' => 'Manage Trainers', 'icon' => 'analytics-icon-users', 'route' => 'mapping.trainer'],
                ['label' => 'Map Sports', 'icon' => 'analytics-icon-map', 'route' => 'mapping.sports'],
                ['label' => 'Students Sport Mapping', 'icon' => 'analytics-icon-map', 'route' => 'students-sports-mapping'],
                ['label' => 'Delegate Portal Access', 'icon' => 'analytics-icon-users', 'route' => 'view.school.admin'],
            ],
        ],
        [
            'label' => 'Learning & Activities',
            'aria_label' => 'Learning and activities menu',
            'items' => [
                ['label' => 'Learn Sports', 'icon' => 'analytics-icon-activity', 'route' => 'learn.sports'],
                ['label' => 'Activity Planner', 'icon' => 'analytics-icon-activity', 'route' => 'activity.according.to.class'],
                ['label' => 'Battery of Tests', 'icon' => 'analytics-icon-heart', 'route' => 'test.videos'],
                ['label' => 'Training Manual', 'icon' => 'analytics-icon-award', 'route' => 'admin.manual', 'target' => '_blank'],
                ['label' => 'Get Active', 'icon' => 'analytics-icon-activity', 'route' => 'getactive'],
            ],
        ],
        [
            'label' => 'Assessments & Reports',
            'aria_label' => 'Assessments and reports menu',
            'items' => [
                ['label' => 'Upload Test Data', 'icon' => 'analytics-icon-activity', 'route' => 'upload.test.data'],
                ['label' => 'View DART', 'icon' => 'analytics-icon-grid', 'route' => 'viewschooldart'],
                ['label' => 'Assessment Reports', 'icon' => 'analytics-icon-award', 'route' => 'fitness.report'],
                ['label' => 'Activity Gallery', 'icon' => 'analytics-icon-map', 'route' => 'activity.gallary', 'badge' => 'Admin', 'admin_only' => true],
                ['label' => 'Skill Report', 'icon' => 'analytics-icon-activity', 'route' => 'skill.reports', 'badge' => 'Admin', 'admin_only' => true],
                ['label' => 'Test Summary (Upto Class-3)', 'icon' => 'analytics-icon-check', 'route' => 'lowerclasstestsummary'],
                ['label' => 'Test Summary (Class-4 & Above)', 'icon' => 'analytics-icon-check', 'route' => 'higherclasstestsummary'],
                ['label' => 'CWSN Summary (Class-5 & Above)', 'icon' => 'analytics-icon-accessibility', 'route' => 'trainer.cwsn.status'],
            ],
        ],
    ];

    /**
     * Sections that only concern one student group; they are hidden from schools without students in that group.
     *
     * @var array<string, string>
     */
    private const GROUP_SECTIONS = [
        'fitness' => 'normal',
        'cwsn' => 'cwsn',
    ];

    /**
     * Sections that only show test results, with the charts that make them up; a section whose charts all lack results is hidden.
     *
     * @var array<string, list<string>>
     */
    private const RESULT_SECTIONS = [
        'health' => ['health'],
        'fitness' => ['fitness_skills', 'fitness_levels'],
        'rankings' => ['ranking_health', 'ranking_fitness', 'ranking_cwsn_fitness'],
    ];

    public function index(): View|RedirectResponse
    {
        return $this->renderPage('overview');
    }

    public function show(string $section): View|RedirectResponse
    {
        abort_unless(isset(self::PAGES[$section]) && $section !== 'overview', 404);

        return $this->renderPage($section);
    }

    /**
     * The Dashboard of the Activity Analytics menu.
     */
    public function activityIndex(): View|RedirectResponse
    {
        return $this->renderPage('overview', 'activity');
    }

    /**
     * One page of the Activity Analytics menu: classes, trainers or recent.
     */
    public function activityShow(string $section): View|RedirectResponse
    {
        abort_unless(isset(self::ACTIVITY_PAGES[$section]) && $section !== 'overview', 404);

        return $this->renderPage($section, 'activity');
    }

    /**
     * National L1–L7 fitness distribution from CISCE, for the fitness level chart.
     */
    public function nationalFitness(Request $request, NationalFitnessDistributionApi $nationalFitnessApi): JsonResponse
    {
        $fitnessSkills = DB::table('skill_reports')
            ->whereIn('id', [16, 17, 19, 20, 21, 22, 23])
            ->pluck('skill_name')
            ->all();
        $validated = $request->validate([
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'skill' => ['nullable', 'string', Rule::in($fitnessSkills)],
        ]);

        return response()->json($nationalFitnessApi->fetchDistribution(
            $validated['academic_year'],
            $validated['skill'] ?? null
        ));
    }

    /**
     * National CWSN fitness zone summary from CISCE, for the CWSN fitness indicator chart.
     *
     * It is loaded separately from the school results so the school bars do not wait for the national API.
     */
    public function nationalCwsnFitness(Request $request, CwsnFitnessNationalApi $nationalApi): JsonResponse
    {
        $validated = $request->validate([
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'test_id' => ['required', Rule::in([...array_map('strval', CwsnFitnessNationalApi::TEST_IDS), 'all'])],
        ]);

        try {
            return response()->json([
                'national' => $nationalApi->fetchSummary($validated['academic_year'], (string) $validated['test_id']),
                'national_error' => null,
            ]);
        } catch (ConnectionException|RuntimeException $exception) {
            report($exception);

            return response()->json([
                'national' => null,
                'national_error' => 'National CWSN data is unavailable; showing school results only.',
            ]);
        }
    }

    /**
     * National result rates and the school's ranks for the school comparison cards.
     *
     * Once the rankings have been built, the national rates and ranks come from the combined GoForFit and CISCE totals;
     * until then the national rates come from the CISCE APIs, and there are no ranks.
     * It is loaded after the page so the dashboard never waits for the national APIs.
     *
     * This is the request to look for in the browser's Network tab on the analytic dashboard:
     *   GET /analytic-dashboard/national-comparison?academic_year=2026-2027
     *
     * Steps:
     * 1. Find the logged-in user's school (403 when there is none).
     * 2. Has the year ever been ranked (a succeeded run in ranking_sync_runs)?
     *    - No  → national_source "cisce": national rates from the CISCE APIs, rankings null, ranked_at null.
     *    - Yes → national_source "combined": national rates from school_indicator_totals (SchoolRankingReader),
     *            the school's saved ranks (looked up by its school code), and ranked_at = time of the last build.
     * 3. Always include minimum_results, so the page can explain why a school has no rank.
     *
     * Example response (school 132905): national.health 31.7%, rankings.health 30.3% with ranks 483/723, 56/78, 3/7,
     * ranked_at "2026-12-14T10:57:41+00:00", minimum_results {health: 100, fitness: 100, cwsn_fitness: 20}.
     */
    public function nationalComparison(
        Request $request,
        SchoolRankingReader $rankingReader,
        NationalHealthDistributionApi $nationalHealthApi,
        NationalFitnessDistributionApi $nationalFitnessApi,
        CwsnFitnessNationalApi $nationalCwsnApi
    ): JsonResponse {
        $validated = $request->validate([
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
        ]);
        $academicYear = $validated['academic_year'];
        $schoolDetails = $this->schoolDetailsForCurrentUser();
        abort_unless($schoolDetails, 403, 'No active school is available for this account.');

        $rankedAt = $rankingReader->lastUpdatedAt($academicYear);

        if ($rankedAt === null) {
            return response()->json([
                'national' => $this->nationalRates($nationalHealthApi, $nationalFitnessApi, $nationalCwsnApi, $academicYear),
                'national_source' => 'cisce',
                'rankings' => null,
                'ranked_at' => null,
                'minimum_results' => SchoolRankingCalculator::minimumResultsFromConfig(),
            ]);
        }

        return response()->json([
            'national' => $rankingReader->combinedNationalRates($academicYear),
            'national_source' => 'combined',
            'rankings' => $rankingReader->schoolRankings($academicYear, trim((string) ($schoolDetails->school_code ?? ''))),
            'ranked_at' => $rankedAt->toIso8601String(),
            'minimum_results' => SchoolRankingCalculator::minimumResultsFromConfig(),
        ]);
    }

    /**
     * The national share of results with normal BMI, at L5–L7 and (for CWSN) in HFZ, or null for an indicator whose API has no data.
     *
     * Only used before the year's rankings have ever been built (see nationalComparison). It asks the CISCE APIs:
     * - health:       the share of the 2nd BMI category (normal);
     * - fitness:      the shares of L5 + L6 + L7 added up (positions 4–6 of the L1–L7 percentages);
     * - cwsn_fitness: the HFZ share of all CWSN tests; when that API fails, it is logged and left null.
     *
     * Example: ['health' => ['percentage' => 31.2, 'sample_size' => 450000], 'fitness' => [...], 'cwsn_fitness' => null]
     *
     * @return array{health: array{percentage: float, sample_size: int}|null, fitness: array{percentage: float, sample_size: int}|null, cwsn_fitness: array{percentage: float, sample_size: int}|null}
     */
    private function nationalRates(
        NationalHealthDistributionApi $nationalHealthApi,
        NationalFitnessDistributionApi $nationalFitnessApi,
        CwsnFitnessNationalApi $nationalCwsnApi,
        string $academicYear
    ): array {
        $healthDistribution = $nationalHealthApi->fetchDistribution();
        $fitnessDistribution = $nationalFitnessApi->fetchDistribution($academicYear);

        try {
            $cwsnSummary = $nationalCwsnApi->fetchSummary($academicYear, 'all');
        } catch (ConnectionException|RuntimeException $exception) {
            report($exception);
            $cwsnSummary = null;
        }

        return [
            'health' => $healthDistribution['sample_size'] > 0
                ? ['percentage' => (float) $healthDistribution['percentages'][1], 'sample_size' => $healthDistribution['sample_size']]
                : null,
            'fitness' => $fitnessDistribution['sample_size'] > 0
                ? ['percentage' => round(array_sum(array_slice($fitnessDistribution['percentages'], 4, 3)), 1), 'sample_size' => $fitnessDistribution['sample_size']]
                : null,
            'cwsn_fitness' => $cwsnSummary !== null && (int) $cwsnSummary['total_results'] > 0
                ? ['percentage' => round((float) $cwsnSummary['categories']['HFZ']['percentage'], 1), 'sample_size' => (int) $cwsnSummary['total_results']]
                : null,
        ];
    }

    /**
     * Renders a page of the Analytics menu ($dashboard "analytics") or of the Activity Analytics menu ("activity").
     * Both share the sidebar, the academic year picker and the page layout; each loads only its own data.
     */
    private function renderPage(string $section, string $dashboard = 'analytics'): View|RedirectResponse
    {
        $isActivityDashboard = $dashboard === 'activity';
        $activePage = $isActivityDashboard ? self::ACTIVITY_PAGES[$section] : self::PAGES[$section];
        $schoolDetails = $this->schoolDetailsForCurrentUser();
        $academicTerms = collect();
        $academicYears = collect();
        $selectedAcademicYear = null;

        if ($schoolDetails) {
            $academicTerms = DB::table('term_masters')
                ->select('id', 'term_name', 'academic_year', 'term_start_date', 'term_end_date')
                ->where('school_id', $schoolDetails->id)
                ->whereNotNull('academic_year')
                ->where('academic_year', '!=', '')
                ->orderByDesc('term_start_date')
                ->orderByDesc('id')
                ->get();

            $academicYears = $academicTerms
                ->groupBy('academic_year')
                ->map(fn ($terms, string $year): array => [
                    'academic_year' => $year,
                    'term_names' => $terms->pluck('term_name')->filter()->unique()->values()->all(),
                ])
                ->values();

            $currentAcademicYear = now()->month >= 4
                ? now()->year.'-'.(now()->year + 1)
                : (now()->year - 1).'-'.now()->year;
            $requestedAcademicYear = request()->query('academic_year');

            $selectedAcademicYear = $academicYears->firstWhere('academic_year', $requestedAcademicYear)['academic_year']
                ?? $academicYears->firstWhere('academic_year', $currentAcademicYear)['academic_year']
                ?? $academicYears->first()['academic_year']
                ?? null;
        }

        $selectedTerms = $academicTerms
            ->where('academic_year', $selectedAcademicYear)
            ->sortBy('term_start_date')
            ->values();
        $selectedTermIds = $selectedTerms->pluck('id')->all();
        $termQuery = $selectedAcademicYear ? ['academic_year' => $selectedAcademicYear] : [];

        if ($isActivityDashboard) {
            $dashboardData = $schoolDetails && $selectedAcademicYear
                ? ['activity' => $this->activityDataService->forSchoolYear(
                    (int) $schoolDetails->id,
                    $selectedAcademicYear,
                    array_map('intval', $selectedTermIds)
                )]
                : null;
            $studentGroups = $this->studentGroupsToShow(null);
            $chartsWithData = $this->chartsWithData(null, $studentGroups);
        } else {
            $dashboardData = $schoolDetails && $selectedAcademicYear
                ? $this->dashboardDataService->forSchoolYear((int) $schoolDetails->id, $selectedAcademicYear, $selectedTerms)
                : null;
            $studentGroups = $this->studentGroupsToShow($dashboardData);
            $chartsWithData = $this->chartsWithData($dashboardData, $studentGroups);

            if (! $this->sectionIsShown($section, $studentGroups, $chartsWithData)) {
                return redirect()->route('filldart.analytic-dashboard.preview', $termQuery);
            }
        }

        $analyticsMenu = [];

        foreach (self::PAGES as $key => $page) {
            if (! $this->sectionIsShown($key, $studentGroups, $chartsWithData)) {
                continue;
            }

            $analyticsMenu[] = [
                'key' => $key,
                'label' => $page['label'],
                'icon' => $page['icon'],
                'url' => $key === 'overview'
                    ? route('filldart.analytic-dashboard.preview', $termQuery)
                    : route('filldart.analytic-dashboard.section', ['section' => $key] + $termQuery),
                'active' => ! $isActivityDashboard && $key === $section,
                'badge' => null,
                'target' => null,
            ];
        }

        $activityMenu = [];

        foreach (self::ACTIVITY_PAGES as $key => $page) {
            $activityMenu[] = [
                'label' => $page['label'],
                'icon' => $page['icon'],
                'url' => $key === 'overview'
                    ? route('filldart.activity-dashboard', $termQuery)
                    : route('filldart.activity-dashboard.section', ['section' => $key] + $termQuery),
                'active' => $isActivityDashboard && $key === $section,
                'badge' => null,
                'target' => null,
            ];
        }

        $menuGroups = [
            [
                'label' => 'Fitness Analytics',
                'aria_label' => 'Analytics sections',
                'items' => $analyticsMenu,
                'open' => ! $isActivityDashboard,
            ],
            [
                'label' => 'Activity Analytics',
                'aria_label' => 'Activity analytics sections',
                'items' => $activityMenu,
                'open' => $isActivityDashboard,
            ],
        ];
        $canSeeAdminItems = in_array((int) auth()->id(), [974, 995], true);

        foreach (self::OTHER_MENU_GROUPS as $group) {
            $items = [];

            foreach ($group['items'] as $item) {
                if (($item['admin_only'] ?? false) && ! $canSeeAdminItems) {
                    continue;
                }

                $items[] = [
                    'label' => $item['label'],
                    'icon' => $item['icon'],
                    'url' => route($item['route']),
                    'active' => false,
                    'badge' => $item['badge'] ?? null,
                    'target' => $item['target'] ?? null,
                ];
            }

            $menuGroups[] = [
                'label' => $group['label'],
                'aria_label' => $group['aria_label'],
                'items' => $items,
                'open' => false,
            ];
        }

        // echo "<pre>"; print_r($dashboardData); exit();

        return view('fill-darts.analytic-dashboard', [
            'activePage' => $activePage,
            'activeSection' => $isActivityDashboard ? 'activity-'.$section : $section,
            'isActivityDashboard' => $isActivityDashboard,
            'menuGroups' => $menuGroups,
            'schoolDetails' => $schoolDetails,
            'academicTerms' => $academicTerms,
            'academicYears' => $academicYears,
            'selectedAcademicYear' => $selectedAcademicYear,
            'selectedTermIds' => $selectedTermIds,
            'dashboardData' => $dashboardData,
            'showAllDashboardSections' => ! $isActivityDashboard && $section === 'overview',
            'showNormalSections' => $studentGroups['normal'],
            'showCwsnSections' => $studentGroups['cwsn'],
            'chartsWithData' => $chartsWithData,
        ]);
    }

    /**
     * @param  array{normal: bool, cwsn: bool}  $studentGroups
     * @param  array<string, bool>  $chartsWithData
     */
    private function sectionIsShown(string $section, array $studentGroups, array $chartsWithData): bool
    {
        if (isset(self::GROUP_SECTIONS[$section]) && ! $studentGroups[self::GROUP_SECTIONS[$section]]) {
            return false;
        }

        if (! isset(self::RESULT_SECTIONS[$section])) {
            return true;
        }

        foreach (self::RESULT_SECTIONS[$section] as $chart) {
            if ($chartsWithData[$chart]) {
                return true;
            }
        }

        return false;
    }

    /**
     * Which charts have test results to show for the selected academic year.
     * Without dashboard data (no school or academic year) every chart keeps its own empty message.
     *
     * @param  array<string, mixed>|null  $dashboardData
     * @param  array{normal: bool, cwsn: bool}  $studentGroups
     * @return array{health: bool, fitness_skills: bool, fitness_levels: bool, cwsn_fitness: bool, class_performance: bool, leaderboard: bool, ranking_health: bool, ranking_fitness: bool, ranking_cwsn_fitness: bool}
     */
    private function chartsWithData(?array $dashboardData, array $studentGroups): array
    {
        if ($dashboardData === null) {
            return array_fill_keys(['health', 'fitness_skills', 'fitness_levels', 'cwsn_fitness', 'class_performance', 'leaderboard', 'ranking_health', 'ranking_fitness', 'ranking_cwsn_fitness'], true);
        }

        $schoolResults = fn (string $indicator): bool => (int) ($dashboardData['school_comparison'][$indicator]['sample_size'] ?? 0) > 0;

        return [
            'health' => ($dashboardData['health']['current_term'] ?? null) !== null || ($dashboardData['health']['previous_term'] ?? null) !== null,
            'fitness_skills' => ($dashboardData['fitness']['categories'] ?? []) !== [],
            'fitness_levels' => ($dashboardData['fitness_levels']['skills'] ?? []) !== [],
            'cwsn_fitness' => (int) ($dashboardData['cwsn']['test_results'] ?? 0) > 0 || ($dashboardData['cwsn']['categories'] ?? []) !== [],
            'class_performance' => ($dashboardData['class_performance'] ?? []) !== [],
            'leaderboard' => ($dashboardData['leaderboard']['groups'] ?? []) !== [],
            'ranking_health' => $schoolResults('health'),
            'ranking_fitness' => $studentGroups['normal'] && $schoolResults('fitness'),
            'ranking_cwsn_fitness' => $studentGroups['cwsn'] && $schoolResults('cwsn_fitness'),
        ];
    }

    /**
     * Which student groups the school has in the selected academic year, by its registered students.
     * A school with no registered students yet sees every section.
     *
     * @param  array<string, mixed>|null  $dashboardData
     * @return array{normal: bool, cwsn: bool}
     */
    private function studentGroupsToShow(?array $dashboardData): array
    {
        $hasNormalStudents = (int) ($dashboardData['students']['normal'] ?? 0) > 0;
        $hasCwsnStudents = (int) ($dashboardData['students']['cwsn'] ?? 0) > 0;

        if (! $hasNormalStudents && ! $hasCwsnStudents) {
            return ['normal' => true, 'cwsn' => true];
        }

        return ['normal' => $hasNormalStudents, 'cwsn' => $hasCwsnStudents];
    }

    private function schoolDetailsForCurrentUser(): ?object
    {
        $user = auth()->user();

        if ((int) $user->role_id === 3) {
            $schoolId = request()->session()->get('SelectSchoolId');

            if (! $schoolId) {
                $schoolId = DB::table('school_trainers')
                    ->where('trainer_id', $user->id)
                    ->where('status', 1)
                    ->value('school_id');
            }
        } else {
            $schoolId = DB::table('school_reference')
                ->where('school_user_id', $user->id)
                ->where('status', 1)
                ->value('school_id');
        }

        if (! $schoolId) {
            return null;
        }

        return DB::table('schools')
            ->select('id', 'school_name', 'school_code', 'logo')
            ->where('id', $schoolId)
            ->first();
    }
}

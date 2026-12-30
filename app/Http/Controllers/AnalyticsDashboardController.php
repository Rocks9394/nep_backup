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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
        // TOP PERFORMERS (added 21-12-2026): the school's best students by average fitness percentile
        'toppers' => [
            'label' => 'Top performers',
            'description' => 'The school\'s best boys and girls by average fitness percentile, compared with children of the same age and gender.',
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
                ['label' => 'Manage Students', 'icon' => 'analytics-icon-users', 'route' => 'managestudent', 'tick' => 'managestudent'],
                ['label' => 'Manage Trainers', 'icon' => 'analytics-icon-users', 'route' => 'mapping.trainer', 'tick' => 'mapping.trainer'],
                ['label' => 'Map Sports', 'icon' => 'analytics-icon-map', 'route' => 'mapping.sports', 'tick' => 'mapping.sports'],
                // the page itself checks the "Manage Students" tick (module_access:managestudent in routes/web.php)
                ['label' => 'Students Sport Mapping', 'icon' => 'analytics-icon-map', 'route' => 'students-sports-mapping', 'tick' => 'managestudent'],
                // never in a delegate's tick list, so delegates never see it
                ['label' => 'Delegate Portal Access', 'icon' => 'analytics-icon-users', 'route' => 'view.school.admin', 'tick' => 'view.school.admin'],
            ],
        ],
        [
            'label' => 'Learning & Activities',
            'aria_label' => 'Learning and activities menu',
            'items' => [
                ['label' => 'Learn Sports', 'icon' => 'analytics-icon-activity', 'route' => 'learn.sports'],
                ['label' => 'Activity Planner', 'icon' => 'analytics-icon-activity', 'route' => 'activity.according.to.class', 'tick' => 'activity.according.to.class'],
                ['label' => 'Battery of Tests', 'icon' => 'analytics-icon-heart', 'route' => 'test.videos'],
                ['label' => 'Training Manual', 'icon' => 'analytics-icon-award', 'route' => 'admin.manual', 'target' => '_blank'],
                ['label' => 'Get Active', 'icon' => 'analytics-icon-activity', 'route' => 'getactive'],
            ],
        ],
        [
            'label' => 'Assessments & Reports',
            'aria_label' => 'Assessments and reports menu',
            'items' => [
                ['label' => 'Upload Test Data', 'icon' => 'analytics-icon-activity', 'route' => 'upload.test.data', 'tick' => 'upload.test.data'],
                ['label' => 'View DART', 'icon' => 'analytics-icon-grid', 'route' => 'viewschooldart', 'tick' => 'viewschooldart'],
                ['label' => 'Assessment Reports', 'icon' => 'analytics-icon-award', 'route' => 'fitness.report', 'tick' => 'fitness.report'],
                ['label' => 'Activity Gallery', 'icon' => 'analytics-icon-map', 'route' => 'activity.gallary', 'badge' => 'Admin', 'admin_only' => true],
                ['label' => 'Skill Report', 'icon' => 'analytics-icon-activity', 'route' => 'skill.reports', 'badge' => 'Admin', 'admin_only' => true],
                ['label' => 'Test Summary (Upto Class-3)', 'icon' => 'analytics-icon-check', 'route' => 'lowerclasstestsummary', 'tick' => 'lowerclasstestsummary'],
                ['label' => 'Test Summary (Class-4 & Above)', 'icon' => 'analytics-icon-check', 'route' => 'higherclasstestsummary', 'tick' => 'higherclasstestsummary'],
                ['label' => 'CWSN Summary (Class-5 & Above)', 'icon' => 'analytics-icon-accessibility', 'route' => 'trainer.cwsn.status', 'tick' => 'trainer.cwsn.status'],
            ],
        ],
    ];

    /**
     * TRAINER MENU (added 29-12-2026): what a School Assessor (trainer) sees below Fitness and Activity Analytics:
     * the tools from their old dashboard, their test status pages and the learning resources.
     */
    private const TRAINER_MENU_GROUPS = [
        [
            'label' => 'Trainer Tools',
            'aria_label' => 'Trainer tools menu',
            'items' => [
                ['label' => 'Take Test', 'icon' => 'analytics-icon-heart', 'route' => 'all-test'],
                ['label' => 'Fill DART', 'icon' => 'analytics-icon-check', 'route' => 'fill.dart'],
                ['label' => 'View DART', 'icon' => 'analytics-icon-grid', 'route' => 'view-trainer'],
                ['label' => 'Map Students', 'icon' => 'analytics-icon-map', 'route' => 'map.sports'],
                ['label' => 'Activity Planner', 'icon' => 'analytics-icon-activity', 'route' => 'activity.according.to.class'],
            ],
        ],
        [
            'label' => 'Test Status',
            'aria_label' => 'Test status menu',
            'items' => [
                ['label' => 'Fitness Test Status (Upto Class-3)', 'icon' => 'analytics-icon-check', 'route' => 'lowerclasstestsummary'],
                ['label' => 'Fitness Test Status (Class-4 & Above)', 'icon' => 'analytics-icon-check', 'route' => 'higherclasstestsummary'],
                ['label' => 'CWSN Summary (Class-5 & Above)', 'icon' => 'analytics-icon-accessibility', 'route' => 'trainer.cwsn.status'],
            ],
        ],
        [
            'label' => 'Learning Resources',
            'aria_label' => 'Learning resources menu',
            'items' => [
                ['label' => 'Learn Sports', 'icon' => 'analytics-icon-activity', 'route' => 'learn.sports'],
                ['label' => 'Battery of Tests', 'icon' => 'analytics-icon-heart', 'route' => 'test.videos'],
                ['label' => 'Training Manual', 'icon' => 'analytics-icon-award', 'route' => 'admin.manual', 'target' => '_blank'],
                ['label' => 'Get Active', 'icon' => 'analytics-icon-activity', 'route' => 'getactive'],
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
        // TOP PERFORMERS (added 21-12-2026): only regular students are ranked, so CWSN-only schools don't see it
        'toppers' => 'normal',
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

        // CHART LINES (23-12-2026): the copy saved hourly by analytics:refresh-national-data, not the CISCE site;
        // with no saved copy it is empty (sample_size 0) and the chart hides the national line, as when the site failed.
        return response()->json($nationalFitnessApi->cachedDistribution(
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

        // CHART LINES (23-12-2026): the copy saved hourly by analytics:refresh-national-data, not the CISCE site;
        // with no saved copy the chart shows the same "unavailable" note as when the site failed.
        $summary = $nationalApi->cachedSummary($validated['academic_year'], (string) $validated['test_id']);

        return response()->json([
            'national' => $summary,
            'national_error' => $summary === null ? 'National CWSN data is unavailable; showing school results only.' : null,
        ]);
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
     * Only used before the year's rankings have ever been built (see nationalComparison). It reads the copies of the
     * CISCE APIs saved hourly by analytics:refresh-national-data (NATIONAL DATA REFRESH, 23-12-2026); a missing copy is null:
     * - health:       the share of the 2nd BMI category (normal);
     * - fitness:      the shares of L5 + L6 + L7 added up (positions 4–6 of the L1–L7 percentages);
     * - cwsn_fitness: the HFZ share of all CWSN tests.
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
        // NATIONAL DATA REFRESH (23-12-2026): read the copies saved every hour by analytics:refresh-national-data
        // instead of asking the CISCE site, which kept the national comparison on "Loading" for 10-60 seconds when slow or down.
        $healthDistribution = $nationalHealthApi->cachedDistribution();
        $fitnessDistribution = $nationalFitnessApi->cachedDistribution($academicYear);
        $cwsnSummary = $nationalCwsnApi->cachedSummary($academicYear);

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
            // GETTING STARTED (21-12-2026): a school without an academic year has no results, so its empty sections
            // (and the rankings table, which can't load without a year) are hidden like those of any school without results.
            $chartsWithData = $schoolDetails && $dashboardData === null
                ? array_fill_keys(array_keys($this->chartsWithData(null, $studentGroups)), false)
                : $this->chartsWithData($dashboardData, $studentGroups);
            $gettingStarted = $this->gettingStarted($schoolDetails, $academicYears, $selectedAcademicYear, $dashboardData, $chartsWithData);
            $hiddenForNewSchool = $this->pagesHiddenForNewSchool($gettingStarted, $dashboardData);

            if (! $this->sectionIsShown($section, $studentGroups, $chartsWithData) || in_array($section, $hiddenForNewSchool, true)) {
                return redirect()->route('filldart.analytic-dashboard.preview', $termQuery);
            }
        }

        $analyticsMenu = [];

        foreach (self::PAGES as $key => $page) {
            if (! $this->sectionIsShown($key, $studentGroups, $chartsWithData)) {
                continue;
            }

            // GETTING STARTED (21-12-2026): pages that can only be empty for a new school are left out of the menu
            if (in_array($key, $hiddenForNewSchool ?? [], true)) {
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

        $roleId = (int) auth()->user()->role_id;
        $tickedModules = $roleId === 8
            ? (json_decode(auth()->user()->usermeta->module_access ?? '[]', true) ?: [])
            : [];

        $otherMenuGroups = $roleId === 3 ? self::TRAINER_MENU_GROUPS : self::OTHER_MENU_GROUPS;

        foreach ($otherMenuGroups as $group) {
            $items = [];

            foreach ($group['items'] as $item) {
                if (($item['admin_only'] ?? false) && ! $canSeeAdminItems) {
                    continue;
                }

                if ($roleId === 8 && isset($item['tick']) && ! in_array($item['tick'], $tickedModules, true)) {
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

            if ($items === []) {
                continue;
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
            'trainerSchools' => $this->trainerSchools(),
            'academicTerms' => $academicTerms,
            'academicYears' => $academicYears,
            'selectedAcademicYear' => $selectedAcademicYear,
            'selectedTermIds' => $selectedTermIds,
            'dashboardData' => $dashboardData,
            'showAllDashboardSections' => ! $isActivityDashboard && $section === 'overview',
            'showNormalSections' => $studentGroups['normal'],
            'showCwsnSections' => $studentGroups['cwsn'],
            'chartsWithData' => $chartsWithData,
            // GETTING STARTED (21-12-2026): the new-school steps, or null once the school has results
            'gettingStarted' => $gettingStarted ?? null,
            // GETTING STARTED (21-12-2026): no students yet, so sections about students (CWSN profile) are hidden too
            'noStudentsYet' => (int) ($dashboardData['students']['total'] ?? 0) === 0,
        ]);
    }

    /**
     * GETTING STARTED (added 21-12-2026): pages left out of the menu (and redirected to the overview) for a new school,
     * as they could only show empty messages: Top performers until the school has results, and the CWSN page until it
     * has students.
     *
     * @param  array<string, mixed>|null  $gettingStarted
     * @param  array<string, mixed>|null  $dashboardData
     * @return list<string>
     */
    private function pagesHiddenForNewSchool(?array $gettingStarted, ?array $dashboardData): array
    {
        if ($gettingStarted === null) {
            return [];
        }

        return (int) ($dashboardData['students']['total'] ?? 0) === 0 ? ['toppers', 'cwsn'] : ['toppers'];
    }

    /**
     * GETTING STARTED (added 21-12-2026): the 3 steps a new school takes before its dashboard fills in, or null once
     * the school has health, fitness or CWSN results for the selected year (and for users without a school).
     *
     * Each step is "done", "next" (the first one not done) or "waiting", worked out from data the page already loads:
     * 1. a term is set up (the school has an academic year), 2. students are registered, 3. results are recorded.
     * Steps 1 and 2 link to the existing term setup and Manage students pages; tests are recorded by trainers in the app.
     *
     * @param  Collection<int, array{academic_year: string, term_names: array<int, string>}>  $academicYears
     * @param  array<string, mixed>|null  $dashboardData
     * @param  array<string, bool>  $chartsWithData
     * @return array{done: int, total: int, steps: list<array{key: string, title: string, text: string, state: string, action_label: ?string, action_url: ?string}>}|null
     */
    private function gettingStarted(?object $schoolDetails, Collection $academicYears, ?string $selectedAcademicYear, ?array $dashboardData, array $chartsWithData): ?array
    {
        $hasResults = $chartsWithData['health'] || $chartsWithData['fitness_skills']
            || $chartsWithData['fitness_levels'] || $chartsWithData['cwsn_fitness'];

        if ($schoolDetails === null || $hasResults) {
            return null;
        }

        $selectedYear = $academicYears->firstWhere('academic_year', $selectedAcademicYear);
        $studentCount = (int) ($dashboardData['students']['total'] ?? 0);
        $termNames = implode(', ', $selectedYear['term_names'] ?? []);

        $roleId = (int) auth()->user()?->role_id;
        $isPrincipal = $roleId === 4;
        $tickedModules = $roleId === 8
            ? (json_decode(auth()->user()->usermeta->module_access ?? '[]', true) ?: [])
            : [];
        $canManageStudents = $isPrincipal || in_array('managestudent', $tickedModules, true);

        $steps = [

            [
                'key' => 'term',
                'title' => 'Set up a term',
                'done' => $selectedYear !== null,
                'text' => $selectedYear !== null
                    ? trim($termNames.' '.$selectedAcademicYear).' is set up.'
                    : ($isPrincipal
                        ? 'Add the academic year and its terms on your School Profile, so results can be recorded against them.'
                        : 'Your school sets up the academic year and its terms on its School Profile.'),
                'action_label' => 'Set up a term',
                'action_url' => $isPrincipal ? route('update.profile') : null,
            ],
            [
                'key' => 'students',
                'title' => 'Add your students',
                'done' => $studentCount > 0,
                'text' => $studentCount > 0
                    ? number_format($studentCount).' '.($studentCount === 1 ? 'student is' : 'students are').' registered.'
                    : ($canManageStudents
                        ? 'No students yet. Add them one by one or upload your class lists.'
                        : 'No students yet. Your school adds them in Manage Students.'),
                'action_label' => 'Add students',
                'action_url' => $canManageStudents ? route('managestudent') : null,
            ],

            [
                'key' => 'tests',
                'title' => 'Record fitness & BMI tests',
                'done' => false,
                'text' => 'Your GoForFit trainers record the tests in the app. Results appear here once they are recorded.',
                'action_label' => null,
                'action_url' => null,
            ],
        ];

        $nextFound = false;

        foreach ($steps as &$step) {
            if ($step['done']) {
                $step['state'] = 'done';
            } elseif (! $nextFound) {
                $step['state'] = 'next';
                $nextFound = true;
            } else {
                $step['state'] = 'waiting';
            }

            // Only the next step offers its button
            if ($step['state'] !== 'next') {
                $step['action_label'] = null;
                $step['action_url'] = null;
            }

            unset($step['done']);
        }

        unset($step);

        return [
            'done' => count(array_filter($steps, fn (array $step): bool => $step['state'] === 'done')),
            'total' => count($steps),
            'steps' => $steps,
        ];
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

            $assignedSchoolIds = DB::table('school_trainers')->where('trainer_id', $user->id)->where('status', 1)
                ->orderBy('id')->pluck('school_id')->map(fn ($id): int => (int) $id);

            $sessionSchoolId = (int) request()->session()->get('SelectSchoolId');
            $requestedSchoolId = (int) request()->query('school');

            if ($assignedSchoolIds->contains($requestedSchoolId)) {
                $schoolId = $requestedSchoolId;
            } elseif ($assignedSchoolIds->contains($sessionSchoolId)) {
                $schoolId = $sessionSchoolId;
            } else {
                $schoolId = $assignedSchoolIds->first();
            }

            if ($schoolId && $schoolId !== $sessionSchoolId) {
                request()->session()->put('SelectSchoolId', $schoolId);
            }

        } else {
            $schoolId = DB::table('school_reference')->where('school_user_id', $user->id)->where('status', 1)->value('school_id');
        }

        if (! $schoolId) {
            return null;
        }

        return DB::table('schools')
            ->select('id', 'school_name', 'school_code', 'logo')
            ->where('id', $schoolId)
            ->first();
    }

    /**
     * SCHOOL PICKER (added 29-12-2026): the schools a trainer is actively mapped to, for the top-bar picker.
     * Empty for everyone else, so only trainers ever see the picker.
     *
     * @return Collection<int, object>
     */
    private function trainerSchools(): Collection
    {
        $user = auth()->user();

        if ((int) $user->role_id !== 3) {
            return collect();
        }

        return DB::table('school_trainers')
            ->join('schools', 'schools.id', '=', 'school_trainers.school_id')
            ->where('school_trainers.trainer_id', $user->id)
            ->where('school_trainers.status', 1)
            ->orderBy('schools.school_name')
            ->get(['schools.id', 'schools.school_name', 'schools.school_code']);
    }
}

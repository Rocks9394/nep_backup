<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101b33">
    <title>Analytics Dashboard</title>
    <link rel="stylesheet" href="{{ asset('assets/css/analytic-dashboard.css') }}?v={{ filemtime(public_path('assets/css/analytic-dashboard.css')) }}">
    <script>
        window.analyticsDashboardData = {
            fitnessTests: @json($dashboardData['fitness']['tests'] ?? []),
            cwsnFitnessTests: @json($dashboardData['cwsn']['tests'] ?? []),
            healthGroups: @json($dashboardData['health']['groups'] ?? []),
            healthTermLabels: {
                previous: @json($dashboardData['health']['previous_term'] ?? 'Previous term'),
                current: @json($dashboardData['health']['current_term'] ?? 'Current term')
            },
            nationalHealthPercentages: @json($dashboardData['health']['national_percentages'] ?? []),
            nationalHealthSampleSize: @json($dashboardData['health']['national_sample_size'] ?? 0),
            fitnessLevels: @json($dashboardData['fitness_levels'] ?? null),
            nationalFitnessUrl: @json(\Illuminate\Support\Facades\Route::has('filldart.analytic-dashboard.national-fitness') ? route('filldart.analytic-dashboard.national-fitness') : null),
            academicYear: @json($selectedAcademicYear)
        };
    </script>
    <script src="{{ asset('assets/js/analytic-dashboard.js') }}?v={{ filemtime(public_path('assets/js/analytic-dashboard.js')) }}" defer></script>
</head>
<body class="analytics-page" data-theme="light">
    <script>
        const savedAnalyticsTheme = localStorage.getItem('analyticsDashboardTheme');
        if (savedAnalyticsTheme === 'dark' || savedAnalyticsTheme === 'light') {
            document.body.dataset.theme = savedAnalyticsTheme;
        }
    </script>
    <a class="skip-link" href="#analyticsMain">Skip to dashboard content</a>

    <svg class="icon-sprite" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <symbol id="analytics-icon-grid" viewBox="0 0 24 24">
            <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
            <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
            <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
            <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
        </symbol>
        <symbol id="analytics-icon-heart" viewBox="0 0 24 24">
            <path d="M20.8 8.6c0 5.2-8.8 11-8.8 11s-8.8-5.8-8.8-11A4.6 4.6 0 0 1 12 6.1a4.6 4.6 0 0 1 8.8 2.5Z"></path>
            <path d="M3.8 12h4l2-3.5 3.2 7 2-3.5h5.2"></path>
        </symbol>
        <symbol id="analytics-icon-activity" viewBox="0 0 24 24">
            <path d="M2.5 12h4l2.2-7 4.6 14 2.2-7h6"></path>
        </symbol>
        <symbol id="analytics-icon-accessibility" viewBox="0 0 24 24">
            <circle cx="12" cy="4" r="2"></circle>
            <path d="M4 8.5 12 7l8 1.5M12 7v7m0 0-5 7m5-7 5 7m-5-7-6-3m6 3 6-3"></path>
        </symbol>
        <symbol id="analytics-icon-award" viewBox="0 0 24 24">
            <circle cx="12" cy="8" r="5"></circle>
            <path d="m8.5 12-1 9 4.5-2.5 4.5 2.5-1-9"></path>
        </symbol>
        <symbol id="analytics-icon-map" viewBox="0 0 24 24">
            <path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3V6Z"></path>
            <path d="M9 3v15m6-12v15"></path>
        </symbol>
        <symbol id="analytics-icon-chevron" viewBox="0 0 24 24">
            <path d="m7 10 5 5 5-5"></path>
        </symbol>
        <symbol id="analytics-icon-menu" viewBox="0 0 24 24">
            <path d="M4 6h16M4 12h16M4 18h16"></path>
        </symbol>
        <symbol id="analytics-icon-close" viewBox="0 0 24 24">
            <path d="m6 6 12 12M18 6 6 18"></path>
        </symbol>
        <symbol id="analytics-icon-arrow" viewBox="0 0 24 24">
            <path d="M5 12h14m-6-6 6 6-6 6"></path>
        </symbol>
        <symbol id="analytics-icon-users" viewBox="0 0 24 24">
            <path d="M16 20v-1.5a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4V20"></path>
            <circle cx="9.5" cy="7" r="4"></circle>
            <path d="M17 11a4 4 0 0 0 0-8m4 17v-1.5a4 4 0 0 0-3-3.9"></path>
        </symbol>
        <symbol id="analytics-icon-check" viewBox="0 0 24 24">
            <path d="m5 12 4 4L19 6"></path>
        </symbol>
        <symbol id="analytics-icon-clock" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9"></circle>
            <path d="M12 7v5l3 2"></path>
        </symbol>
        <symbol id="analytics-icon-hourglass" viewBox="0 0 24 24">
            <path d="M6 3h12M6 21h12M7 3c0 5 5 5.5 5 9s-5 4-5 9m10-18c0 5-5 5.5-5 9s5 4 5 9"></path>
        </symbol>
        <symbol id="analytics-icon-sun" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="4"></circle>
            <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path>
        </symbol>
        <symbol id="analytics-icon-moon" viewBox="0 0 24 24">
            <path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5a8.6 8.6 0 1 0 12 12Z"></path>
        </symbol>
        <symbol id="analytics-icon-panel" viewBox="0 0 24 24">
            <rect x="3" y="4" width="18" height="16" rx="2"></rect>
            <path d="M9 4v16"></path>
        </symbol>
        <symbol id="analytics-icon-expand" viewBox="0 0 24 24">
            <path d="M8 3H3v5m13-5h5v5M3 16v5h5m13-5v5h-5"></path>
            <path d="m3 8 6-6m12 6-6-6M3 16l6 6m12-6-6 6"></path>
        </symbol>
        <symbol id="analytics-icon-compress" viewBox="0 0 24 24">
            <path d="M8 3v5H3m13-5v5h5M3 16h5v5m13-5h-5v5"></path>
        </symbol>
        <symbol id="analytics-icon-settings" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="3"></circle>
            <path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.5.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.5-.9l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.8l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.5-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.5.9l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 1.8Z"></path>
        </symbol>
        <symbol id="analytics-icon-lock" viewBox="0 0 24 24">
            <rect x="4" y="10" width="16" height="11" rx="2"></rect>
            <path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"></path>
        </symbol>
        <symbol id="analytics-icon-logout" viewBox="0 0 24 24">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4m7 14 5-5-5-5m5 5H9"></path>
        </symbol>
    </svg>

    <div class="analytics-shell">
        @php
            $schoolName = $schoolDetails?->school_name ?? 'School';
            $schoolLogo = $schoolDetails?->logo
                ? asset('assets/uploads/logos/' . $schoolDetails->logo)
                : asset('assets/uploads/logos/default_school-logo.png');
        @endphp
        <aside class="analytics-sidebar" id="analyticsSidebar" aria-label="Dashboard sidebar">
            <div class="sidebar-brand">
                <a class="brand-link" href="#overview" aria-label="{{ $schoolName }} dashboard home">
                    <div class="school-logo-frame school-logo-frame--sidebar" role="img" aria-label="{{ $schoolName }} logo">
                        <img src="{{ $schoolLogo }}" alt="">
                    </div>
                    <span class="brand-copy">
                        <strong>{{ $schoolName }}</strong>
                    </span>
                </a>
                <button class="icon-button sidebar-close" id="sidebarClose" type="button" aria-label="Close navigation">
                    <svg><use href="#analytics-icon-close"></use></svg>
                </button>
            </div>

            <div class="sidebar-navigation">
                @foreach ($menuGroups as $group)
                <details class="nav-group" @if ($group['open']) open @endif>
                    <summary class="nav-group-heading">
                        <span>{{ $group['label'] }}</span>
                        <svg><use href="#analytics-icon-chevron"></use></svg>
                    </summary>
                    <nav class="analytics-nav" aria-label="{{ $group['aria_label'] }}">
                        @foreach ($group['items'] as $item)
                        <a class="nav-link{{ $item['active'] ? ' active' : '' }}" href="{{ $item['url'] }}" @if ($item['target']) target="{{ $item['target'] }}" rel="noopener noreferrer" @endif @if ($item['active']) aria-current="page" @endif>
                            <svg><use href="#{{ $item['icon'] }}"></use></svg>
                            <span>{{ $item['label'] }}</span>
                            @if ($item['badge'])
                            <small class="nav-item-note">{{ $item['badge'] }}</small>
                            @endif
                        </a>
                        @endforeach
                    </nav>
                </details>
                @endforeach
            </div>

        </aside>

        <button class="sidebar-backdrop" id="sidebarBackdrop" type="button" aria-label="Close navigation"></button>

        <div class="analytics-main">
            <header class="analytics-topbar">
                <div class="topbar-leading">
                    <button class="icon-button sidebar-visibility-toggle" id="sidebarVisibilityToggle" type="button" aria-label="Hide sidebar" aria-expanded="true" aria-controls="analyticsSidebar" title="Hide sidebar">
                        <svg><use href="#analytics-icon-panel"></use></svg>
                    </button>
                    <button class="icon-button mobile-menu-toggle" id="mobileMenuToggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="analyticsSidebar">
                        <svg><use href="#analytics-icon-menu"></use></svg>
                    </button>
                </div>

                <a class="topbar-company-brand" href="#overview" aria-label="GoForFit">
                    <img src="{{ asset('resources/images/gofor-fit-logo.png') }}" alt="GoForFit">
                </a>

                <div class="topbar-actions">
                    <form class="period-control" id="academicTermForm" method="GET" action="{{ url()->current() }}">
                        <span class="period-icon">AY</span>
                        
                        <span class="period-copy" style="margin-right: -25px;">
                            <small>Academic year</small>
                            <select class="period-select form-select" id="academicTermSelect" name="academic_year" aria-label="Select academic year" @disabled($academicYears->isEmpty())>
                                @forelse ($academicYears as $year)
                                <option value="{{ $year['academic_year'] }}" @selected($year['academic_year'] === $selectedAcademicYear)>
                                    {{ $year['academic_year'] }} | {{ implode(', ', $year['term_names']) }}
                                </option>
                                @empty
                                <option value="">No academic years available</option>
                                @endforelse
                            </select>
                        </span>


                        
                        
                        <button class="period-submit" id="academicTermToggle" type="button" aria-label="Open academic year and term options" aria-controls="academicTermSelect">
                            <svg aria-hidden="true"><use href="#analytics-icon-chevron"></use></svg>
                        </button>
                    </form>
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch to dark theme" aria-pressed="false" title="Switch to dark theme">
                        <svg class="theme-icon theme-icon--sun" aria-hidden="true"><use href="#analytics-icon-sun"></use></svg>
                        <svg class="theme-icon theme-icon--moon" aria-hidden="true"><use href="#analytics-icon-moon"></use></svg>
                    </button>
                    <button class="icon-button fullscreen-toggle" id="fullscreenToggle" type="button" aria-label="Enter full screen" aria-pressed="false" title="Enter full screen">
                        <svg class="fullscreen-icon fullscreen-icon--enter" aria-hidden="true"><use href="#analytics-icon-expand"></use></svg>
                        <svg class="fullscreen-icon fullscreen-icon--exit" aria-hidden="true"><use href="#analytics-icon-compress"></use></svg>
                    </button>
                    <div class="profile-menu-wrapper">
                        <button class="profile-toggle" id="profileMenuToggle" type="button" aria-label="Open administrator profile menu" aria-expanded="false" aria-controls="profileMenu">
                            <span class="profile-avatar" aria-hidden="true">SA</span>
                            <svg aria-hidden="true"><use href="#analytics-icon-chevron"></use></svg>
                        </button>
                        <div class="profile-menu" id="profileMenu" role="group" aria-label="Administrator profile options" hidden>
                            <div class="profile-menu-heading">
                                <span class="profile-avatar" aria-hidden="true">SA</span>
                                <span><strong>School administrator</strong><small>Account settings</small></span>
                            </div>
                            <a class="profile-menu-item" href="{{ route('update.profile') }}">
                                <svg aria-hidden="true"><use href="#analytics-icon-settings"></use></svg>
                                <span>Profile settings</span>
                            </a>
                            <a class="profile-menu-item" href="{{ route('password.change') }}">
                                <svg aria-hidden="true"><use href="#analytics-icon-lock"></use></svg>
                                <span>Change password</span>
                            </a>
                            <form class="profile-menu-logout" method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="profile-menu-item profile-menu-item--logout" type="submit">
                                    <svg aria-hidden="true"><use href="#analytics-icon-logout"></use></svg>
                                    <span>Log out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <div class="dashboard-ui-status" id="dashboardUiStatus" role="status" aria-live="polite" hidden></div>

            <main class="analytics-content" id="analyticsMain">
                @php
                    $healthCategories = $dashboardData['health']['categories'] ?? [];
                    $fitnessCategories = $dashboardData['fitness']['categories'] ?? [];
                    $cwsnCategories = $dashboardData['cwsn']['categories'] ?? [];
                    $leaderboardStudents = $dashboardData['leaderboard'] ?? [];
                    $stateDistributions = $dashboardData['geography']['states'] ?? [];
                    $activityClasses = $dashboardData['activity']['classes'] ?? [];
                    $activityTrainers = $dashboardData['activity']['trainers_list'] ?? [];
                    $latestActivities = $dashboardData['activity']['latest'] ?? [];
                @endphp

                @unless ($showAllDashboardSections)
                <section class="analytics-section-heading" aria-labelledby="analyticsPageTitle">
                    <div>
                        <span class="panel-kicker">SCHOOL ANALYTICS</span>
                        <h1 id="analyticsPageTitle">{{ $activePage['label'] }}</h1>
                        <p>{{ $activePage['description'] }}</p>
                    </div>
                    <a href="{{ route('filldart.analytic-dashboard.preview') }}">Dashboard overview</a>
                </section>
                @endunless


                @if ($showAllDashboardSections)
                @php
                    $hasAssessmentGroupCounts = (($dashboardData['assessment']['groups']['normal']['registered'] ?? 0) + ($dashboardData['assessment']['groups']['cwsn']['registered'] ?? 0)) > 0;
                @endphp
                <section class="metric-grid" id="overview" aria-label="School overview metrics">
                    <article class="metric-card metric-card--blue">
                        
                        <div class="metric-top">
                            <span class="metric-icon"><svg><use href="#analytics-icon-users"></use></svg></span>
                            <span class="metric-trend trend-neutral">Registered students</span>
                        </div>
                         <p></p>

                        <div class="metric-value">{{ number_format($dashboardData['students']['total'] ?? 0) }}</div>
                          <p></p>
                         <div class="metric-foot">
                            <span>{{ number_format($dashboardData['students']['boys'] ?? 0) }} Boys </span>
                            <span class="metric-separator">|</span> 
                            <span>{{ number_format($dashboardData['students']['girls'] ?? 0) }} Girls</span>
                        </div>
                        
                        <div class="metric-foot">
                            <span>{{ number_format($dashboardData['students']['normal'] ?? 0) }} Normal</span>
                            <span class="metric-separator">|</span>
                            <span>{{ number_format($dashboardData['students']['cwsn'] ?? 0) }} CWSN</span>
                        </div>                       

                    </article>


                    <article class="metric-card metric-card--green">
                        <div class="metric-top">
                            <span class="metric-icon"><svg><use href="#analytics-icon-check"></use></svg></span>
                            <span class="metric-trend trend-neutral">Assessment completed</span>
                        </div>
                        <p></p>

                        <div class="metric-value">{{ number_format($dashboardData['assessment']['completed'] ?? 0) }}</div>
                          <p></p>
                        


                        @if ($hasAssessmentGroupCounts)
                        <div class="metric-foot">
                            <span>{{ number_format($dashboardData['assessment']['groups']['normal']['completed'] ?? 0) }} Normal</span>
                            <span class="metric-separator">|</span>
                            <span>{{ number_format($dashboardData['assessment']['groups']['cwsn']['completed'] ?? 0) }} CWSN</span>
                        </div>
                        @endif
                        <div class="metric-foot">
                            <span>{{ number_format($dashboardData['assessment']['completion_percentage'] ?? 0, 1) }}% of reported registrations</span>
                        </div>

                    </article>

                    <article class="metric-card metric-card--amber">
                        <div class="metric-top">
                            <span class="metric-icon"><svg><use href="#analytics-icon-clock"></use></svg></span>
                            <span class="metric-trend trend-neutral">In progress</span>
                        </div>
                        <p></p>

                        <div class="metric-value">{{ number_format($dashboardData['assessment']['ongoing'] ?? 0) }}</div>
                          <p></p>
                        
                        
                        @if ($hasAssessmentGroupCounts)
                        <div class="metric-foot">
                            <span>{{ number_format($dashboardData['assessment']['groups']['normal']['ongoing'] ?? 0) }} Normal</span>
                            <span class="metric-separator">|</span>
                            <span>{{ number_format($dashboardData['assessment']['groups']['cwsn']['ongoing'] ?? 0) }} CWSN</span>
                        </div>
                        @endif

                        <div class="metric-foot"><span>{{ number_format($dashboardData['assessment']['ongoing_percentage'] ?? 0, 1) }}% of reported registrations</span></div>

                    </article>

                    <article class="metric-card metric-card--rose">
                        <div class="metric-top">
                            <span class="metric-icon"><svg><use href="#analytics-icon-hourglass"></use></svg></span>
                            <span class="metric-trend trend-neutral">Yet to start</span>
                        </div>
                        <p></p>
                        <div class="metric-value">{{ number_format($dashboardData['assessment']['yet_to_start'] ?? 0) }}</div>
                          <p></p>
                        
                        @if ($hasAssessmentGroupCounts)
                        <div class="metric-foot">
                            <span>{{ number_format($dashboardData['assessment']['groups']['normal']['yet_to_start'] ?? 0) }} Normal</span>
                            <span class="metric-separator">|</span>
                            <span>{{ number_format($dashboardData['assessment']['groups']['cwsn']['yet_to_start'] ?? 0) }} CWSN</span>
                        </div>
                        @endif

                        <div class="metric-foot"><span>{{ number_format($dashboardData['assessment']['yet_to_start_percentage'] ?? 0, 1) }}% of reported registrations</span></div>
                    </article>
                </section>
                @endif

                @if ($showAllDashboardSections || $activeSection === 'health')
                <section class="dashboard-grid dashboard-grid--health{{ $showAllDashboardSections ? '' : ' dashboard-grid--single' }}" aria-label="Health analytics">
                    
                    <article class="panel health-panel" id="health">
                        <div class="panel-heading">
                            <div>
                                <span class="panel-kicker">STUDENT WELLNESS</span>
                                <h2>Health indicator</h2>
                                <p>BMI test-result distribution across health categories</p>
                            </div>
                            <div class="chart-filter" data-chart-filter="health">
                                <button class="static-select" type="button" aria-expanded="false" aria-controls="healthStudentFilterMenu" data-chart-filter-toggle>
                                    <span data-chart-filter-label>All students</span>
                                    <svg aria-hidden="true"><use href="#analytics-icon-chevron"></use></svg>
                                </button>
                                <div class="chart-filter-menu" id="healthStudentFilterMenu" data-chart-filter-menu hidden>
                                    <button class="chart-filter-option" type="button" data-filter-option="all" aria-pressed="true">All students</button>
                                    <button class="chart-filter-option" type="button" data-filter-option="normal" aria-pressed="false">Normal students</button>
                                    <button class="chart-filter-option" type="button" data-filter-option="cwsn" aria-pressed="false">CWSN students</button>
                                </div>
                            </div>
                        </div>

                        <div class="chart-legend">
                            <span><i class="legend-swatch legend-swatch--previous"></i> Previous Term</span>
                            <span><i class="legend-swatch legend-swatch--current"></i> Current Term</span>
                            <span id="healthNationalLegend"><i class="health-national-curve-swatch"></i>National</span>
                            
                            {{--
                            @if ($dashboardData['health']['previous_term'] ?? null)
                            <span><i class="legend-swatch legend-swatch--previous"></i> {{ $dashboardData['health']['previous_term'] }}</span>
                            @endif
                            <span><i class="legend-swatch legend-swatch--current"></i> {{ $dashboardData['health']['current_term'] ?? 'Current term' }}</span>
                            @if (($dashboardData['health']['national_sample_size'] ?? 0) > 0)
                            <span id="healthNationalLegend"><i class="health-national-curve-swatch"></i>National</span>
                            @endif
                            --}}
                        </div>

                        <div class="health-chart" role="group" aria-label="Grouped bar chart for underweight, healthy, overweight and health risk BMI test results">
                            <div class="chart-axis" aria-hidden="true">
                                <span>100%</span><span>90%</span><span>80%</span><span>70%</span><span>60%</span><span>50%</span><span>40%</span><span>30%</span><span>20%</span><span>10%</span><span>0%</span>
                            </div>
                            <div class="health-chart-content">
                                <div class="health-chart-grid" aria-hidden="true"></div>
                                <svg class="health-national-curve" id="healthNationalCurve" role="group" aria-label="National health distribution. Focus points to hear each category percentage." @if (($dashboardData['health']['national_sample_size'] ?? 0) === 0) hidden @endif></svg>
                                @forelse ($healthCategories as $category)
                                <div class="health-category">
                                    <div class="health-bars">
                                        @if ($dashboardData['health']['previous_term'] ?? null)
                                        <span class="health-bar health-bar--previous" role="img" tabindex="0" aria-label="{{ $dashboardData['health']['previous_term'] }}: {{ number_format($category['previous'], 1) }}%, {{ $category['label'] }}" aria-describedby="healthChartTooltip" data-health-period="previous" style="--bar-height: {{ $category['previous'] }}%"><span class="health-bar-value">{{ number_format($category['previous'], 1) }}%</span></span>
                                        @endif
                                        <span class="health-bar health-bar--current" role="img" tabindex="0" aria-label="{{ $dashboardData['health']['current_term'] ?? 'Current term' }}: {{ number_format($category['current'], 1) }}%, {{ $category['label'] }}" aria-describedby="healthChartTooltip" data-health-period="current" style="--bar-height: {{ $category['current'] }}%"><span class="health-bar-value">{{ number_format($category['current'], 1) }}%</span></span>
                                    </div>
                                    <span class="health-category-label">{{ $category['label'] }}</span>
                                </div>
                                @empty
                                <p class="fitness-test-note health-chart-empty" data-health-empty>No health test results are available for this academic year.</p>
                                @endforelse
                            </div>
                        </div>
                        <div class="panel-insight">
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span>Bars show each category's share of recorded health results for the latest two terms in the selected academic year. Counts are shown on hover.</span>
                        </div>
                    </article>

                    @if ($showAllDashboardSections)
                    <article class="panel completion-panel">
                        <div class="panel-heading">
                            <div>
                                <span class="panel-kicker">ASSESSMENT STATUS</span>
                                <h2>Completion overview</h2>
                                <p>Reported school assessment totals</p>
                            </div>
                            <span class="panel-menu" aria-hidden="true">•••</span>
                        </div>
                        <div class="completion-ring-wrap">
                            @php
                                $completionPercentage = $dashboardData['assessment']['completion_percentage'] ?? 0;
                            @endphp
                            <div class="completion-ring" style="background: conic-gradient(#4b66d4 0 {{ $completionPercentage }}%, #e8ebf3 {{ $completionPercentage }}% 100%)" role="img" aria-label="{{ $completionPercentage }} percent of reported assessments completed">
                                <div class="completion-ring-center"><strong>{{ number_format($completionPercentage, 1) }}%</strong><span>Completed</span></div>
                            </div>
                        </div>
                        <div class="completion-breakdown">
                            <div><span class="breakdown-dot breakdown-dot--complete"></span><span>Completed</span><strong>{{ number_format($dashboardData['assessment']['completed'] ?? 0) }} <small class="completion-percentage">{{ number_format($dashboardData['assessment']['completion_percentage'] ?? 0, 1) }}%</small></strong></div>
                            <div><span class="breakdown-dot breakdown-dot--progress"></span><span>In progress</span><strong>{{ number_format($dashboardData['assessment']['ongoing'] ?? 0) }} <small class="completion-percentage">{{ number_format($dashboardData['assessment']['ongoing_percentage'] ?? 0, 1) }}%</small></strong></div>
                            <div><span class="breakdown-dot breakdown-dot--pending"></span><span>Not started</span><strong>{{ number_format($dashboardData['assessment']['yet_to_start'] ?? 0) }} <small class="completion-percentage">{{ number_format($dashboardData['assessment']['yet_to_start_percentage'] ?? 0, 1) }}%</small></strong></div>
                        </div>
                        
                        @php
                            $assessmentGroups = $dashboardData['assessment']['groups'] ?? [];
                            $hasAssessmentGroupBreakdown = (($assessmentGroups['normal']['registered'] ?? 0) + ($assessmentGroups['cwsn']['registered'] ?? 0)) > 0;
                        @endphp
                        
                        {{--
                        <div class="completion-groups">
                            <strong class="completion-groups-title">By student group</strong>
                            @if ($hasAssessmentGroupBreakdown)
                            <table class="completion-group-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Group</th>
                                        <th scope="col">Completed</th>
                                        <th scope="col">In progress</th>
                                        <th scope="col">Not started</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (['normal' => 'Normal', 'cwsn' => 'CWSN'] as $assessmentGroupKey => $assessmentGroupLabel)
                                    @php
                                        $assessmentGroup = $assessmentGroups[$assessmentGroupKey] ?? [];
                                    @endphp
                                    <tr>
                                        <th scope="row">{{ $assessmentGroupLabel }} <small>{{ number_format($assessmentGroup['registered'] ?? 0) }} registered</small></th>
                                        <td>{{ number_format($assessmentGroup['completed'] ?? 0) }} <small>{{ number_format($assessmentGroup['completed_percentage'] ?? 0, 1) }}%</small></td>
                                        <td>{{ number_format($assessmentGroup['ongoing'] ?? 0) }} <small>{{ number_format($assessmentGroup['ongoing_percentage'] ?? 0, 1) }}%</small></td>
                                        <td>{{ number_format($assessmentGroup['yet_to_start'] ?? 0) }} <small>{{ number_format($assessmentGroup['yet_to_start_percentage'] ?? 0, 1) }}%</small></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @else
                            <p class="completion-note">Group breakdown is not available for this academic year.</p>
                            @endif
                        </div>
                        --}}


                        <div class="panel-insight" style="justify-content: space-between;">                      
                            Registered in school report <strong>{{ number_format($dashboardData['assessment']['registered'] ?? 0) }}</strong>


                        </div>

                         @if (($dashboardData['assessment']['uncategorised'] ?? 0) > 0)
                        <p class="completion-note">{{ number_format($dashboardData['assessment']['uncategorised']) }} registered students are not in any status, for example CWSN students outside classes 5–12.</p>
                        @endif

                    </article>
                    @endif
                </section>
                @endif

                

                @if ($showAllDashboardSections || $activeSection === 'fitness')
                <section class="dashboard-grid dashboard-grid--map" aria-label="Fitness analytics">
                    <article class="panel fitness-panel" id="fitness" data-fitness-skill-panel>
                        <div class="panel-heading">
                            <div>
                                <span class="panel-kicker">FITNESS INDICATOR</span>
                                <h2>Skill level distribution</h2>
                                <p>Normal-student results across assessed fitness categories. Select a category to inspect test results.</p>
                            </div>
                            <div class="chart-filter" data-chart-filter="fitness">
                                <button class="static-select" type="button" aria-expanded="false" aria-controls="fitnessSkillFilterMenu" data-chart-filter-toggle>
                                    <span data-chart-filter-label>All skills</span>
                                    <svg aria-hidden="true"><use href="#analytics-icon-chevron"></use></svg>
                                </button>
                                <div class="chart-filter-menu" id="fitnessSkillFilterMenu" data-chart-filter-menu hidden>
                                    <button class="chart-filter-option" type="button" data-filter-option="all" aria-pressed="true">All skills</button>
                                    @foreach ($fitnessCategories as $category)
                                    <button class="chart-filter-option" type="button" data-filter-option="{{ $category['key'] }}" aria-pressed="false">{{ $category['name'] }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="fitness-chart-legend">
                            <span><i class="fitness-dot fitness-dot--one"></i> L1–L2</span>
                            <span><i class="fitness-dot fitness-dot--two"></i> L3–L4</span>
                            <span><i class="fitness-dot fitness-dot--three"></i> L5–L7</span>
                        </div>
                        <div class="skill-bars" role="group" aria-label="Normal-student fitness level distribution. Select a category to view its tests.">
                            @if (empty($fitnessCategories))
                            <p class="fitness-test-note">No fitness test results are available for this academic year.</p>
                            @else
                            @foreach ($fitnessCategories as $category)
                            @php
                                $lowLevels = ($category['levels']['L1'] ?? 0) + ($category['levels']['L2'] ?? 0);
                                $middleLevels = ($category['levels']['L3'] ?? 0) + ($category['levels']['L4'] ?? 0);
                                $highLevels = ($category['levels']['L5'] ?? 0) + ($category['levels']['L6'] ?? 0) + ($category['levels']['L7'] ?? 0);
                            @endphp
                            <button class="skill-row fitness-skill-category" type="button" data-fitness-skill="{{ $category['key'] }}" aria-controls="fitnessTestDetails" aria-expanded="false">
                                <span class="skill-name">{{ $category['name'] }}</span>
                                <span class="skill-track" aria-hidden="true"><i style="width: {{ $lowLevels }}%"></i><i style="width: {{ $middleLevels }}%"></i><i style="width: {{ $highLevels }}%"></i></span>
                                <strong title="L5–L7 share; n={{ $category['sample_size'] }}">{{ number_format($category['target_percentage'], 1) }}%</strong>
                            </button>
                            @endforeach
                            @endif
                        </div>
                        <div class="fitness-test-details" id="fitnessTestDetails" data-skill-details hidden aria-live="polite">
                            <div class="fitness-test-details-heading">
                                <div>
                                    <h3 data-skill-detail-title></h3>
                                    <p>Share of students in the target fitness zone for each test.</p>
                                </div>
                                <button class="fitness-test-back" type="button" data-close-skill-details>Back to skills</button>
                            </div>
                            <div class="fitness-test-list" data-fitness-test-list></div>
                            <div class="panel-insight">
                                <span class="insight-check" aria-hidden="true">i</span>
                                <span>Percentages show the share of recorded L5–L7 results; each test includes its sample count.</span>
                            </div>
                        </div>
                        <div class="panel-insight">
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span>Results at levels L5–L7 <strong>{{ number_format($dashboardData['fitness']['target_percentage'] ?? 0, 1) }}%</strong></span>
                        </div>
                    </article>

                    @php
                        $fitnessLevelData = $dashboardData['fitness_levels'] ?? [];
                        $fitnessLevelSkills = $fitnessLevelData['skills'] ?? [];
                        $fitnessPreviousTerm = $fitnessLevelData['previous_term'] ?? null;
                        $fitnessCurrentTerm = $fitnessLevelData['current_term'] ?? null;
                    @endphp
                    <article class="panel fitness-level-panel" id="fitness-levels">
                        <div class="panel-heading">
                            <div>
                                <span class="panel-kicker">FITNESS INDICATOR</span>
                                <h2>Level distribution</h2>
                                <p>Normal-student results by fitness level, compared with the national distribution</p>
                            </div>
                            <div class="chart-filter" data-chart-filter="fitness-levels">
                                <button class="static-select" type="button" aria-expanded="false" aria-controls="fitnessLevelSkillFilterMenu" data-chart-filter-toggle @disabled($fitnessLevelSkills === [])>
                                    <span data-chart-filter-label>All skills</span>
                                    <svg aria-hidden="true"><use href="#analytics-icon-chevron"></use></svg>
                                </button>
                                <div class="chart-filter-menu" id="fitnessLevelSkillFilterMenu" data-chart-filter-menu hidden>
                                    <button class="chart-filter-option" type="button" data-filter-option="all" aria-pressed="true">All skills</button>
                                    @foreach ($fitnessLevelSkills as $fitnessLevelSkill)
                                    <button class="chart-filter-option" type="button" data-filter-option="{{ $fitnessLevelSkill }}" aria-pressed="false">{{ $fitnessLevelSkill }}</button>
                                    @endforeach
                                </div>
                            </div>

                        </div>

                        

                        <div class="chart-legend">
                            <span><i class="legend-swatch legend-swatch--previous"></i> Previous Term</span>                
                            <span><i class="legend-swatch legend-swatch--current"></i> Current Term</span>                            
                            <span id="fitnessNationalLegend" hidden><i class="health-national-curve-swatch"></i>National</span>
                            <span class="fitness-national-status" id="fitnessNationalStatus" role="status" aria-live="polite" hidden></span>
                        </div>

                        <div class="health-chart fitness-level-chart" role="group" aria-label="Grouped bar chart for fitness levels L1 to L7">
                            <div class="chart-axis" aria-hidden="true">
                                <span>100%</span><span>90%</span><span>80%</span><span>70%</span><span>60%</span><span>50%</span><span>40%</span><span>30%</span><span>20%</span><span>10%</span><span>0%</span>
                            </div>
                            <div class="fitness-level-chart-content">
                                <div class="health-chart-grid" aria-hidden="true"></div>
                                <svg class="health-national-curve" id="fitnessNationalCurve" role="group" aria-label="National fitness level distribution. Focus points to hear each level percentage." hidden></svg>
                                @foreach (['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'] as $fitnessLevel)
                                <div class="fitness-level-column" @if ($fitnessLevelSkills === []) hidden @endif>
                                    <div class="health-bars">
                                        @if ($fitnessPreviousTerm)
                                        <span class="health-bar health-bar--previous" role="img" tabindex="0" aria-label="{{ $fitnessPreviousTerm }}, {{ $fitnessLevel }}" aria-describedby="fitnessLevelTooltip" data-fitness-period="previous" style="--bar-height: 0%"></span>
                                        @endif
                                        <span class="health-bar health-bar--current" role="img" tabindex="0" aria-label="{{ $fitnessCurrentTerm ?? 'Current term' }}, {{ $fitnessLevel }}" aria-describedby="fitnessLevelTooltip" data-fitness-period="current" style="--bar-height: 0%"></span>
                                    </div>
                                    <span class="health-category-label">{{ $fitnessLevel }}</span>
                                </div>
                                @endforeach
                                <p class="fitness-test-note health-chart-empty" data-fitness-level-empty @if ($fitnessLevelSkills !== []) hidden @endif>No fitness test results are available for this academic year.</p>
                            </div>
                        </div>
                        <div class="panel-insight">
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span>Bars show each level's share of normal-student fitness results for the two terms compared. The national line represents nationwide fitness health data for the selected academic year. Counts are shown on hover</span>
                        </div>
                    </article>
                </section>
                @endif

                @if ($showAllDashboardSections || $activeSection === 'cwsn')                
                <section class="dashboard-grid dashboard-grid--map" aria-label="CWSN analytics">
                    <article class="panel cwsn-panel" id="cwsn">
                        <div class="panel-heading">
                            <div>
                                <span class="panel-kicker">INCLUSIVE FITNESS</span>
                                <h2>CWSN overview</h2>
                                <p>Assessment coverage and outcomes</p>
                            </div>
                            <span class="cwsn-icon"><svg><use href="#analytics-icon-accessibility"></use></svg></span>
                        </div>
                        <div class="cwsn-summary">
                            @php
                                $cwsnEnrolled = $dashboardData['cwsn']['enrolled_students'] ?? 0;
                                $cwsnAssessed = $dashboardData['cwsn']['assessed_students'] ?? 0;
                                $cwsnCoverage = $cwsnEnrolled > 0 ? ($cwsnAssessed / $cwsnEnrolled) * 100 : 0;
                            @endphp
                            <div class="cwsn-summary-item"><span>Students assessed</span><strong>{{ number_format($cwsnAssessed) }} <small>/ {{ number_format($cwsnEnrolled) }}</small></strong><div class="mini-progress"><i style="width: {{ min(100, $cwsnCoverage) }}%"></i></div></div>
                            <div class="cwsn-summary-item"><span>Test results</span><strong>{{ number_format($dashboardData['cwsn']['test_results'] ?? 0) }}</strong><div class="cwsn-summary-note">Across recorded CWSN tests</div></div>
                        </div>
                        
                        <div class="outcome-title"><strong>Fitness outcomes</strong>
                            <span>Selected academic year</span>
                        </div>


                        <div class="outcome-list">
                            <div><span class="outcome-mark outcome-mark--good"></span><span>Healthy Fitness Zone</span><strong>{{ number_format($dashboardData['cwsn']['outcomes']['HFZ'] ?? 0, 1) }}%</strong></div>
                            <div><span class="outcome-mark outcome-mark--mid"></span><span>Adopted Fitness Zone</span><strong>{{ number_format($dashboardData['cwsn']['outcomes']['AFZ'] ?? 0, 1) }}%</strong></div>
                            <div><span class="outcome-mark outcome-mark--low"></span><span>Needs Improvement</span><strong>{{ number_format($dashboardData['cwsn']['outcomes']['NI'] ?? 0, 1) }}%</strong></div>
                        </div>

                        <div class="panel-insight">                    
                            <span>Outcome percentages include results with an applicable age- and gender-specific benchmark.</span>
                        </div>

                    </article>
                </section>
                @endif



                @if ($showAllDashboardSections || $activeSection === 'cwsn')
                <section class="panel cwsn-skills-panel" aria-label="CWSN skill analysis" data-fitness-skill-panel>
                    <div class="panel-heading">
                        <div>
                            <span class="panel-kicker">CWSN SKILL ANALYSIS</span>
                            <h2>Fitness zone by skill</h2>
                            <p>Select a category to view benchmarked test outcomes.</p>
                        </div>
                        <span class="small-static-label">Selected academic year</span>
                    </div>
                    <div class="cwsn-skill-layout">
                        <div class="cwsn-skill-chart" role="group" aria-label="CWSN fitness zone results by skill. Select a skill to view its demo tests.">
                            @forelse ($cwsnCategories as $category)
                            <button class="cwsn-skill-row fitness-skill-category" type="button" data-fitness-skill="{{ $category['key'] }}" aria-controls="cwsnFitnessTestDetails" aria-expanded="false">
                                <span>{{ $category['name'] }}</span>
                                <span class="stacked-track" aria-hidden="true"><i class="zone-ni" style="width:{{ $category['outcomes']['NI'] }}%"></i><i class="zone-afz" style="width:{{ $category['outcomes']['AFZ'] }}%"></i><i class="zone-hfz" style="width:{{ $category['outcomes']['HFZ'] }}%"></i></span>
                                <strong title="Benchmarked results; n={{ $category['sample_size'] }}">{{ number_format($category['outcomes']['HFZ'], 1) }}%</strong>
                            </button>
                            @empty
                            <p class="fitness-test-note">No benchmarked CWSN fitness results are available for this academic year.</p>
                            @endforelse
                        </div>
                        <div class="zone-legend">
                            <span><i class="zone-ni"></i> Needs Improvement</span>
                            <span><i class="zone-afz"></i> Adopted Fitness Zone</span>
                            <span><i class="zone-hfz"></i> Healthy Fitness Zone</span>
                        </div>
                    </div>
                    <div class="fitness-test-details" id="cwsnFitnessTestDetails" data-skill-details hidden aria-live="polite">
                        <div class="fitness-test-details-heading">
                            <div>
                                <h3 data-skill-detail-title></h3>
                                <p>Share of benchmarked results in the Healthy Fitness Zone for each test.</p>
                            </div>
                            <button class="fitness-test-back" type="button" data-close-skill-details>Back to skills</button>
                        </div>
                        <div class="fitness-test-list" data-fitness-test-list></div>
                        <div class="panel-insight">
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span>Each test shows the share of benchmarked results in HFZ and its sample count.</span>
                        </div>
                    </div>
                </section>
                @endif

                {{--
                @if ($showAllDashboardSections || $activeSection === 'cwsn')                
                <section class="dashboard-grid dashboard-grid--single" aria-label="CWSN analytics">
                    <article class="panel cwsn-panel" id="cwsn">
                        <div class="panel-heading">
                            <div>
                                <span class="panel-kicker">INCLUSIVE FITNESS</span>
                                <h2>CWSN overview</h2>
                                <p>Assessment coverage and outcomes</p>
                            </div>
                            <span class="cwsn-icon"><svg><use href="#analytics-icon-accessibility"></use></svg></span>
                        </div>
                        <div class="cwsn-summary">
                            @php
                                $cwsnEnrolled = $dashboardData['cwsn']['enrolled_students'] ?? 0;
                                $cwsnAssessed = $dashboardData['cwsn']['assessed_students'] ?? 0;
                                $cwsnCoverage = $cwsnEnrolled > 0 ? ($cwsnAssessed / $cwsnEnrolled) * 100 : 0;
                            @endphp
                            <div class="cwsn-summary-item"><span>Students assessed</span><strong>{{ number_format($cwsnAssessed) }} <small>/ {{ number_format($cwsnEnrolled) }}</small></strong><div class="mini-progress"><i style="width: {{ min(100, $cwsnCoverage) }}%"></i></div></div>
                            <div class="cwsn-summary-item"><span>Test results</span><strong>{{ number_format($dashboardData['cwsn']['test_results'] ?? 0) }}</strong><div class="cwsn-summary-note">Across recorded CWSN tests</div></div>
                        </div>
                        
                        <div class="outcome-title"><strong>Fitness outcomes</strong>
                            <span>Selected academic year</span>
                        </div>


                        <div class="outcome-list">
                            <div><span class="outcome-mark outcome-mark--good"></span><span>Healthy Fitness Zone</span><strong>{{ number_format($dashboardData['cwsn']['outcomes']['HFZ'] ?? 0, 1) }}%</strong></div>
                            <div><span class="outcome-mark outcome-mark--mid"></span><span>Adopted Fitness Zone</span><strong>{{ number_format($dashboardData['cwsn']['outcomes']['AFZ'] ?? 0, 1) }}%</strong></div>
                            <div><span class="outcome-mark outcome-mark--low"></span><span>Needs Improvement</span><strong>{{ number_format($dashboardData['cwsn']['outcomes']['NI'] ?? 0, 1) }}%</strong></div>
                        </div>

                        <div class="panel-insight">                    
                            <span>Outcome percentages include results with an applicable age- and gender-specific benchmark.</span>
                        </div>

                    </article>
                </section>
                @endif



                @if ($showAllDashboardSections || $activeSection === 'cwsn')
                <section class="panel cwsn-skills-panel" aria-label="CWSN skill analysis" data-fitness-skill-panel>
                    <div class="panel-heading">
                        <div>
                            <span class="panel-kicker">CWSN SKILL ANALYSIS</span>
                            <h2>Fitness zone by skill</h2>
                            <p>Select a category to view benchmarked test outcomes.</p>
                        </div>
                        <span class="small-static-label">Selected academic year</span>
                    </div>
                    <div class="cwsn-skill-layout">
                        <div class="cwsn-skill-chart" role="group" aria-label="CWSN fitness zone results by skill. Select a skill to view its demo tests.">
                            @forelse ($cwsnCategories as $category)
                            <button class="cwsn-skill-row fitness-skill-category" type="button" data-fitness-skill="{{ $category['key'] }}" aria-controls="cwsnFitnessTestDetails" aria-expanded="false">
                                <span>{{ $category['name'] }}</span>
                                <span class="stacked-track" aria-hidden="true"><i class="zone-ni" style="width:{{ $category['outcomes']['NI'] }}%"></i><i class="zone-afz" style="width:{{ $category['outcomes']['AFZ'] }}%"></i><i class="zone-hfz" style="width:{{ $category['outcomes']['HFZ'] }}%"></i></span>
                                <strong title="Benchmarked results; n={{ $category['sample_size'] }}">{{ number_format($category['outcomes']['HFZ'], 1) }}%</strong>
                            </button>
                            @empty
                            <p class="fitness-test-note">No benchmarked CWSN fitness results are available for this academic year.</p>
                            @endforelse
                        </div>
                        <div class="zone-legend">
                            <span><i class="zone-ni"></i> Needs Improvement</span>
                            <span><i class="zone-afz"></i> Adopted Fitness Zone</span>
                            <span><i class="zone-hfz"></i> Healthy Fitness Zone</span>
                        </div>
                    </div>
                    <div class="fitness-test-details" id="cwsnFitnessTestDetails" data-skill-details hidden aria-live="polite">
                        <div class="fitness-test-details-heading">
                            <div>
                                <h3 data-skill-detail-title></h3>
                                <p>Share of benchmarked results in the Healthy Fitness Zone for each test.</p>
                            </div>
                            <button class="fitness-test-back" type="button" data-close-skill-details>Back to skills</button>
                        </div>
                        <div class="fitness-test-list" data-fitness-test-list></div>
                        <div class="panel-insight">
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span>Each test shows the share of benchmarked results in HFZ and its sample count.</span>
                        </div>
                    </div>
                </section>
                @endif
                --}}


                @if ($showAllDashboardSections || $activeSection === 'trends')
                <section class="school-insights-grid" id="school-insights" aria-label="Test trends and benchmark comparisons">
                    <article class="panel test-trend-panel">
                        <div class="panel-heading class-performance-heading">
                            <div>
                                <span class="panel-kicker">TEST PERFORMANCE</span>
                                <h2>Test results by term</h2>
                                <p>Share of students in the target fitness zone</p>
                            </div>
                        </div>
                        <div class="insight-control-row">
                            <label class="performance-filter" for="trendCategorySelect">
                                <span>Fitness category</span>
                                <select id="trendCategorySelect">
                                    @foreach ($fitnessCategories as $category)
                                    <option value="{{ $category['key'] }}">{{ $category['name'] }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="performance-filter" for="trendTestSelect">
                                <span>Test</span>
                                <select id="trendTestSelect"></select>
                            </label>
                        </div>
                        <div class="test-trend-chart" id="testTrendChart" role="list" aria-live="polite"></div>
                        <div class="panel-insight">
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span id="testTrendNote">Select a category and test to view results.</span>
                        </div>
                    </article>

                    <article class="panel benchmark-panel">
                        <div class="panel-heading class-performance-heading">
                            <div>
                                <span class="panel-kicker">AGE &amp; GENDER BENCHMARKS</span>
                                <h2>Benchmark attainment</h2>
                                <p>Students meeting verified age- and gender-specific benchmarks</p>
                            </div>
                        </div>


                        <div class="panel-insight">
                            <span>No verified benchmark mapping is available for the selected fitness tests.</span>
                        </div>

                    </article>
                </section>
                @endif

                @if ($showAllDashboardSections || $activeSection === 'rankings')
                <section class="panel rankings-panel" id="rankings">
                    <div class="panel-heading">
                        <div>
                            <span class="panel-kicker">PERFORMANCE COMPARISON</span>
                            <h2>School indicator rankings</h2>
                            <p>Ranks among active schools with recorded results for the selected academic year</p>
                        </div>
                        <span class="small-static-label">Whole academic year</span>
                    </div>
                    <div class="ranking-chart-grid">
                        @foreach (['health' => ['title' => 'Health indicator', 'icon' => 'analytics-icon-heart', 'class' => 'indicator-health'], 'fitness' => ['title' => 'Fitness indicator', 'icon' => 'analytics-icon-activity', 'class' => 'indicator-fitness']] as $indicator => $display)
                        @php
                            $indicatorRanking = $dashboardData['rankings'][$indicator] ?? [];
                        @endphp
                        <article class="ranking-chart-card">
                            <div class="ranking-chart-heading">
                                <span class="table-indicator {{ $display['class'] }}"><svg><use href="#{{ $display['icon'] }}"></use></svg></span>
                                <h3>{{ $display['title'] }}</h3>
                                <span class="ranking-outcome"><small>School result rate</small><strong>{{ isset($indicatorRanking['national']['percentage']) ? number_format($indicatorRanking['national']['percentage'], 1).'%' : 'N/A' }}</strong></span>
                            </div>
                            <div class="ranking-bars">
                                @foreach (['national' => 'National', 'regional' => 'Regional', 'zonal' => 'Zonal'] as $scope => $scopeLabel)
                                @php
                                    $ranking = $indicatorRanking[$scope] ?? ['rank' => null, 'total_schools' => 0];
                                    $standing = $ranking['rank'] && $ranking['total_schools'] > 0
                                        ? (($ranking['total_schools'] - $ranking['rank'] + 1) / $ranking['total_schools']) * 100
                                        : 0;
                                    $topPercentage = $ranking['rank'] && $ranking['total_schools'] > 0
                                        ? ($ranking['rank'] / $ranking['total_schools']) * 100
                                        : null;
                                @endphp
                                <div class="ranking-bar-row ranking-bar-row--{{ $scope }}">
                                    <div class="ranking-bar-meta">
                                        <span>{{ $scopeLabel }}</span>
                                        <strong>{{ $ranking['rank'] ? '#'.$ranking['rank'] : 'N/A' }} <small>of {{ number_format($ranking['total_schools']) }}</small></strong>
                                        <span class="ranking-top">{{ $topPercentage !== null ? 'Top '.number_format($topPercentage, 1).'%' : 'No comparison' }}</span>
                                    </div>
                                    <div class="ranking-bar-track" role="img" aria-label="{{ $scopeLabel }} rank {{ $ranking['rank'] ?? 'unavailable' }} of {{ $ranking['total_schools'] }} schools">
                                        <span style="--ranking-standing:{{ $standing }}%"></span>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </article>
                        @endforeach
                    </div>
                </section>
                @endif

                @if ($showAllDashboardSections)
                <section class="class-performance-grid" aria-label="Class and student health and fitness performance">
                    <article class="panel class-performance-panel">
                        <div class="panel-heading class-performance-heading">
                            <div>
                                <span class="panel-kicker">CLASS PERFORMANCE</span>
                                <h2>Health &amp; fitness by class</h2>
                                <p>Healthy BMI and L5–L7 target-zone result rates by class</p>
                            </div>
                            <div class="performance-filters">
                                <label class="performance-filter" for="classMetricSelect">
                                    <span>Indicator</span>
                                    <select id="classMetricSelect">
                                        <option value="fitness">Fitness</option>
                                        <option value="health">Health</option>
                                    </select>
                                </label>
                                <label class="performance-filter" for="classGroupSelect">
                                    <span>Student group</span>
                                    <select id="classGroupSelect">
                                        <option value="all">All students</option>
                                        <option value="normal">Normal</option>
                                        <option value="cwsn">CWSN</option>
                                    </select>
                                </label>
                            </div>
                        </div>
                        <div class="class-performance-legend" aria-label="Student group legend">
                            <span><i class="performance-legend-swatch performance-legend-swatch--normal"></i>Normal</span>
                            <span><i class="performance-legend-swatch performance-legend-swatch--cwsn"></i>CWSN</span>
                        </div>

                        <div class="class-performance-chart-scroll">
                            @php
                                $classPerformanceRows = $dashboardData['class_performance'] ?? [];
                                $classPlotLeft = 78;
                                $classAxisLabelX = 64;
                                $classPlotBottom = 220;
                                $classPlotHeight = 160;
                                $classChartHeight = 270;
                                
                                $classChartWidth = max(560, count($classPerformanceRows) * 90 + $classPlotLeft + 24);

                                $classPlotWidth = $classChartWidth - $classPlotLeft - 24;
                                $classSlotWidth = $classPlotWidth / max(1, count($classPerformanceRows));
                                $initialFitnessValues = [];

                                foreach ($classPerformanceRows as $classRow) {
                                    foreach (['normal', 'cwsn'] as $groupKey) {
                                        $fitnessValue = $classRow['groups'][$groupKey]['fitness'] ?? null;

                                        if ($fitnessValue !== null) {
                                            $initialFitnessValues[] = (float) $fitnessValue;
                                        }
                                    }
                                }

                                $initialClassScaleMax = $initialFitnessValues !== []
                                    ? min(100, (int) (ceil((max($initialFitnessValues) + 10) / 10) * 10))
                                    : 100;
                            @endphp
                            <svg class="class-performance-svg" id="classPerformanceChart" width="{{ $classChartWidth }}" height="{{ $classChartHeight }}" viewBox="40 0 {{ $classChartWidth }} {{ $classChartHeight }}" data-plot-bottom="{{ $classPlotBottom }}" data-plot-height="{{ $classPlotHeight }}" data-axis-x="{{ $classPlotLeft }}" data-axis-label-x="{{ $classAxisLabelX }}" role="img" aria-label="Health and fitness result rates by class" font-family="Arial, sans-serif">
                                <title>Health and fitness result rates by class</title>
                                <g id="classPerformanceAxis" aria-hidden="true">
                                    @for ($tickValue = $initialClassScaleMax; $tickValue >= 0; $tickValue -= 10)
                                    @php
                                        $tickY = $classPlotBottom - (($tickValue / $initialClassScaleMax) * $classPlotHeight);
                                    @endphp
                                    <line class="class-performance-gridline" x1="{{ $classPlotLeft }}" y1="{{ $tickY }}" x2="{{ $classChartWidth }}" y2="{{ $tickY }}" stroke="#e7ebf2"></line>
                                    <text class="class-performance-axis-label" x="{{ $classAxisLabelX }}" y="{{ $tickY + 4 }}" text-anchor="end">{{ $tickValue }}%</text>
                                    @endfor
                                </g>
                                @foreach ($classPerformanceRows as $classIndex => $class)
                                @php
                                    $classCenter = $classPlotLeft + (($classIndex + 0.5) * $classSlotWidth);
                                @endphp
                                <g class="class-performance-row">
                                    <text class="class-performance-name" x="{{ $classCenter }}" y="250" text-anchor="middle">{{ $class['name'] }}</text>
                                    @foreach (['normal' => ['x' => $classCenter - 42, 'color' => '#536bd5'], 'cwsn' => ['x' => $classCenter + 4, 'color' => '#38a783']] as $group => $style)
                                    @php
                                        $groupData = $class['groups'][$group];
                                        $hasInitialFitness = $groupData['fitness'] !== null;
                                        $initialValue = $groupData['fitness'] ?? 0;
                                        $initialHeight = ($initialValue / $initialClassScaleMax) * $classPlotHeight;
                                        $initialY = $classPlotBottom - $initialHeight;
                                    @endphp
                                    <g class="class-performance-series" data-group="{{ $group }}" data-class-name="{{ $class['name'] }}" @if (! $hasInitialFitness) style="display: none" @endif>
                                        <rect class="class-performance-bar" x="{{ $style['x'] }}" y="{{ $classPlotBottom - max(7, $initialHeight) }}" width="38" height="{{ max(7, $initialHeight) }}" rx="5" fill="{{ $style['color'] }}" role="img" tabindex="0" aria-describedby="classPerformanceTooltip" aria-label="{{ $class['name'] }}, {{ $group === 'normal' ? 'Normal students' : 'CWSN students' }}, Fitness target-zone rate {{ number_format($initialValue, 1) }}%, {{ $groupData['fitness_level'] }}" data-health="{{ $groupData['health'] ?? '' }}" data-fitness="{{ $groupData['fitness'] ?? '' }}" data-health-level="{{ $groupData['health_level'] }}" data-fitness-level="{{ $groupData['fitness_level'] }}"></rect>
                                        <text class="class-performance-value" x="{{ $style['x'] + 19 }}" y="{{ $classPlotBottom - (max(7, $initialHeight) / 2) + 3 }}" text-anchor="middle" fill="#ffffff">{{ number_format($initialValue, 1) }}%</text>
                                        <text class="class-performance-level" x="{{ $style['x'] + 19 }}" y="{{ $classPlotBottom - max(7, $initialHeight) - 8 }}" text-anchor="middle">{{ $groupData['fitness_level'] }}</text>
                                    </g>
                                    @endforeach
                                </g>
                                @endforeach
                            </svg>
                        </div>

                        @if (empty($classPerformanceRows))
                        <div class="panel-insight">
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span>No class-level health or fitness results are available for this academic year.</span>
                        </div>
                        @endif


                        <div class="panel-insight">
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span>Bars show the share of results in the healthy BMI category or fitness levels L5–L7. CWSN fitness is shown in its benchmarked panel.</span>
                        </div>
                    </article>

                    <article class="panel student-leaderboard-panel">
                        <div class="panel-heading class-performance-heading">
                            <div>
                                <span class="panel-kicker">STUDENT TOPPERS</span>
                                <h2>Top student result rates</h2>
                                <p>Ranked by healthy BMI rate or fitness target-zone rate</p>
                            </div>
                            <div class="performance-filters">
                                <label class="performance-filter" for="leaderboardMetricSelect"><span>Indicator</span><select id="leaderboardMetricSelect"><option value="fitness">Fitness</option><option value="health">Health</option></select></label>
                                <label class="performance-filter" for="leaderboardGroupSelect"><span>Student group</span><select id="leaderboardGroupSelect"><option value="all">All students</option><option value="normal">Normal</option><option value="cwsn">CWSN</option></select></label>
                            </div>
                        </div>
                        <p class="leaderboard-summary" id="leaderboardSummary" aria-live="polite">Showing top students with recorded results</p>
                        <div class="leaderboard-list-heading"><span>Top students</span><strong id="leaderboardScoreHeading">Fitness target-zone rate</strong></div>
                        <div class="student-leaderboard-list" id="studentLeaderboardBody" role="list">
                            @forelse ($leaderboardStudents as $student)
                            @php
                                $initialStudentScore = $student['fitness'] ?? $student['health'] ?? 0;
                                $initialStudentLevel = $student['fitness'] !== null ? $student['fitness_level'] : $student['health_level'];
                            @endphp
                            <article class="student-leaderboard-item" data-group="{{ $student['group'] }}" data-health="{{ $student['health'] ?? '' }}" data-fitness="{{ $student['fitness'] ?? '' }}" data-health-level="{{ $student['health_level'] }}" data-fitness-level="{{ $student['fitness_level'] }}" role="listitem">
                                <div class="leaderboard-item-heading">
                                    <div class="leaderboard-student-main">
                                        <strong class="leaderboard-rank">{{ $loop->iteration }}</strong>
                                        <span class="leaderboard-student-name">{{ $student['name'] }}</span>
                                        <span class="leaderboard-group-pill">{{ $student['group'] === 'cwsn' ? 'CWSN' : 'Normal' }}</span>
                                        <span class="leaderboard-class">{{ $student['class_name'] }}</span>
                                    </div>
                                    <strong class="leaderboard-score">{{ number_format($initialStudentScore, 1) }}%</strong>
                                </div>
                                <div class="leaderboard-performance-row">
                                    <div class="leaderboard-performance-bar" role="progressbar" aria-label="{{ $student['name'] }} result rate" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $initialStudentScore }}"><span style="width:{{ $initialStudentScore }}%">{{ number_format($initialStudentScore, 1) }}%</span></div>
                                    <span class="leaderboard-performance-level">{{ $initialStudentLevel }}</span>
                                </div>
                            </article>
                            @empty
                            <div class="panel-insight">
                                <span class="insight-check" aria-hidden="true">i</span>
                                <span>No health or fitness test results are available for this academic year.</span>
                            </div>
                            @endforelse
                        </div>
                    </article>
                </section>
                @endif

                @if ($showAllDashboardSections || $activeSection === 'geography')
                <section class="dashboard-grid dashboard-grid--map" id="geography" aria-label="Geographic health overview">
                    <article class="panel map-panel">
                        <div class="panel-heading">
                            <div>
                                <span class="panel-kicker">GEOGRAPHIC VIEW</span>
                                <h2>State health distribution</h2>
                                <p>Healthy BMI rate across states for the selected academic year</p>
                            </div>
                            <span class="map-period">{{ $selectedAcademicYear ?? '' }}</span>
                        </div>
                        <div class="table-scroll">
                            <table class="school-data-table">
                                <thead><tr><th scope="col">State</th><th scope="col">Healthy BMI rate</th><th scope="col">Results</th></tr></thead>
                                <tbody>
                                    @forelse ($stateDistributions as $state)
                                    <tr><td>{{ $state['name'] }}</td><td>{{ number_format($state['healthy_percentage'], 1) }}%</td><td>{{ number_format($state['sample_size']) }}</td></tr>
                                    @empty
                                    <tr><td colspan="3">No state-level health results are available for this academic year.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </article>
                    <article class="panel regional-panel">
                        <div class="panel-heading">
                            <div>
                                <span class="panel-kicker">NATIONAL BENCHMARK</span>
                                <h2>Health distribution</h2>
                                <p>Normal-student BMI results across schools</p>
                            </div>
                            <span class="panel-menu" aria-hidden="true">•••</span>
                        </div>
                        @if (($dashboardData['geography']['sample_size'] ?? 0) > 0)
                        <div class="regional-score"><strong>{{ number_format($dashboardData['geography']['healthy_percentage'], 1) }}%</strong><span>Healthy BMI rate</span></div>
                        <div class="regional-meter"><i style="width:{{ $dashboardData['geography']['healthy_percentage'] }}%"></i></div>
                        <div class="regional-stats">
                            <div><span class="regional-dot regional-dot--green"></span><span>Healthy</span><strong>{{ number_format($dashboardData['geography']['healthy_percentage'], 1) }}%</strong></div>
                            <div><span class="regional-dot regional-dot--yellow"></span><span>Needs improvement</span><strong>{{ number_format($dashboardData['geography']['needs_improvement_percentage'], 1) }}%</strong></div>
                            <div><span class="regional-dot regional-dot--red"></span><span>Health risk</span><strong>{{ number_format($dashboardData['geography']['health_risk_percentage'], 1) }}%</strong></div>
                        </div>
                        <div class="panel-insight">
                            <span>Percentages aggregate {{ number_format($dashboardData['geography']['sample_size']) }} normal-student health results across active schools and selected-year terms.</span>
                        </div>
                        @else
                        <div class="panel-insight">
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span>No comparable national health results are available for this academic year.</span>
                        </div>
                        @endif
                    </article>
                </section>
                @endif

                @if ($showAllDashboardSections)
                <section class="school-activity-overview" aria-label="School activity overview">
                    <div class="panel-heading operations-section-heading">
                        <div>
                            <span class="panel-kicker">SCHOOL OPERATIONS</span>
                            <h2>Activity overview</h2>
                            <p>Sessions, trainers and physical education activity</p>
                        </div>
                    </div>
                    <div class="metric-grid operations-metric-grid">
                        <article class="metric-card metric-card--blue">
                            <div class="metric-top">
                                <span class="metric-icon"><svg><use href="#analytics-icon-clock"></use></svg></span>
                            </div>
                            <p>Active sessions</p>
                            <div class="metric-value">{{ number_format($dashboardData['activity']['sessions'] ?? 0) }}</div>
                            <div class="metric-foot">Across the selected academic year</div>
                        </article>
                        <article class="metric-card metric-card--green">
                            <div class="metric-top">
                                <span class="metric-icon"><svg><use href="#analytics-icon-hourglass"></use></svg></span>
                            </div>
                            <p>Students present</p>
                            <div class="metric-value">{{ number_format($dashboardData['activity']['present'] ?? 0) }}</div>
                            <div class="metric-foot">{{ number_format(($dashboardData['activity']['present'] ?? 0) + ($dashboardData['activity']['absent'] ?? 0)) }} recorded attendance entries</div>
                        </article>
                        <article class="metric-card metric-card--amber">
                            <div class="metric-top">
                                <span class="metric-icon"><svg><use href="#analytics-icon-activity"></use></svg></span>
                            </div>
                            <p>P.E. &amp; activities</p>
                            <div class="metric-value">{{ number_format($dashboardData['activity']['unique_activities'] ?? 0) }}</div>
                            <div class="metric-foot">Distinct activities reported</div>
                        </article>
                        <article class="metric-card metric-card--rose">
                            <div class="metric-top">
                                <span class="metric-icon"><svg><use href="#analytics-icon-users"></use></svg></span>
                            </div>
                            <p>Active trainers</p>
                            <div class="metric-value">{{ number_format($dashboardData['activity']['trainers'] ?? 0) }}</div>
                            <div class="metric-foot">With reported sessions</div>
                        </article>
                    </div>
                </section>
                @endif

                @if ($showAllDashboardSections)
                <section class="school-details-section" aria-label="School dashboard details">
                    <article class="panel class-summary-panel">
                        <div class="panel-heading">
                            <div>
                                <span class="panel-kicker">STUDENT DISTRIBUTION</span>
                                <h2>Class &amp; section summary</h2>
                                <p>Student counts and activity by class</p>
                            </div>
                        </div>
                        <div class="table-scroll">
                            <table class="school-data-table school-data-table--classes">
                                <thead>
                                    <tr>
                                        <th scope="col">Class</th>
                                        <th scope="col">Section</th>
                                        <th scope="col">Students</th>
                                        <th scope="col">Boys</th>
                                        <th scope="col">Girls</th>
                                        <th scope="col">Active sessions</th>
                                        <th scope="col">Students present</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($activityClasses as $class)
                                    <tr><td>{{ $class['name'] }}</td><td>{{ $class['section'] }}</td><td>{{ number_format($class['students']) }}</td><td>{{ number_format($class['boys']) }}</td><td>{{ number_format($class['girls']) }}</td><td>{{ number_format($class['sessions']) }}</td><td>{{ number_format($class['present']) }}</td></tr>
                                    @empty
                                    <tr><td colspan="7">No active students are recorded for this academic year.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </article>

                    <div class="school-details-grid">
                        <article class="panel school-detail-panel">
                            <div class="panel-heading">
                                <div>
                                    <span class="panel-kicker">STAFF ACTIVITY</span>
                                    <h2>Active trainers</h2>
                                    <p>Sessions and days active</p>
                                </div>
                            </div>
                            <div class="table-scroll">
                                <table class="school-data-table school-data-table--trainers">
                                    <thead>
                                        <tr><th scope="col">Name</th><th scope="col">Sessions</th><th scope="col">Days active</th></tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($activityTrainers as $trainer)
                                        <tr><td>{{ $trainer['name'] }}</td><td>{{ number_format($trainer['sessions']) }}</td><td>{{ number_format($trainer['days_active']) }}</td></tr>
                                        @empty
                                        <tr><td colspan="3">No trainers have reported sessions for this academic year.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </article>

                        <article class="panel school-detail-panel">
                            <div class="panel-heading">
                                <div>
                                    <span class="panel-kicker">RECENT SESSIONS</span>
                                    <h2>Latest activities</h2>
                                    <p>Recent activity reports by class</p>
                                </div>
                            </div>
                            <div class="table-scroll">
                                <table class="school-data-table school-data-table--activities">
                                    <thead>
                                        <tr>
                                            <th scope="col">Date</th>
                                            <th scope="col">Activity</th>
                                            <th scope="col">Trainer</th>
                                            <th scope="col">Class</th>
                                            <th scope="col">Section</th>
                                            <th scope="col">Period</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($latestActivities as $activity)
                                        <tr><td>{{ filled($activity['date']) ? \Carbon\Carbon::parse($activity['date'])->format('d M Y') : '—' }}</td><td>{{ $activity['activity'] }}</td><td>{{ $activity['trainer'] }}</td><td>{{ $activity['class_name'] }}</td><td>{{ $activity['section'] }}</td><td>{{ $activity['period'] }}</td></tr>
                                        @empty
                                        <tr><td colspan="6">No activity reports are available for this academic year.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </article>
                    </div>
                </section>
                @endif

            </main>
        </div>
    </div>
</body>
</html>

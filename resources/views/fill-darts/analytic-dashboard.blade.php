<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0a87cd">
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
            geography: @json($dashboardData['geography'] ?? null),
            indiaMapUrl: @json(asset('assets/uploads/map.svg')),
            
           

            fitnessLevels: @json($dashboardData['fitness_levels'] ?? null),
            classDetails: @json($dashboardData['class_details'] ?? null),

            nationalFitnessUrl: @json(\Illuminate\Support\Facades\Route::has('filldart.analytic-dashboard.national-fitness') ? route('filldart.analytic-dashboard.national-fitness') : null),
            academicYear: @json($selectedAcademicYear),
            
            cwsnFitnessUrl: @json(\Illuminate\Support\Facades\Route::has('api.cwsn-fitness-analytics') ? route('api.cwsn-fitness-analytics') : null),
            cwsnFitnessTermId: @json(\Illuminate\Support\Arr::last($selectedTermIds ?? [])),
            
            cwsnNationalFitnessUrl: @json(\Illuminate\Support\Facades\Route::has('filldart.analytic-dashboard.national-cwsn-fitness') ? route('filldart.analytic-dashboard.national-cwsn-fitness') : null),
            
            nationalComparisonUrl: @json(\Illuminate\Support\Facades\Route::has('filldart.analytic-dashboard.national-comparison') ? route('filldart.analytic-dashboard.national-comparison') : null)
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
        <symbol id="analytics-icon-switch" viewBox="0 0 24 24">
            <path d="M4 8h14m-4-4 4 4-4 4M20 16H6m4-4-4 4 4 4"></path>
        </symbol>
        <symbol id="analytics-icon-logout" viewBox="0 0 24 24">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4m7 14 5-5-5-5m5 5H9"></path>
        </symbol>
    </svg>

    <div class="analytics-shell">
        @php
            $schoolName = $schoolDetails?->school_name ?? 'School';
            $schoolCode = trim((string) ($schoolDetails?->school_code ?? ''));
            $schoolLogo = $schoolDetails?->logo
                ? asset('assets/uploads/logos/' . $schoolDetails->logo)
                : asset('assets/uploads/logos/default_school-logo.png');

            $profileSettingsUrl = (int) (auth()->user()?->role_id) === 4 ? route('update.profile') : route('editprofile');
            $profileTitle = match ((int) (auth()->user()?->role_id)) {
                3 => 'School Assessor',
                8 => 'School Delegate',
                default => 'School administrator',
            };

        @endphp
        <aside class="analytics-sidebar" id="analyticsSidebar" aria-label="Dashboard sidebar">
            <div class="sidebar-brand">
                <a class="brand-link sidebar-company-brand" href="#overview" aria-label="GoForFit dashboard home">
                    <img src="{{ asset('resources/images/goforfit-logo-white-600.png') }}" alt="GoForFit">
                </a>
                <button class="icon-button sidebar-close" id="sidebarClose" type="button" aria-label="Close navigation">
                    <svg><use href="#analytics-icon-close"></use></svg>
                </button>
            </div>

            <div class="sidebar-navigation">
                @foreach ($menuGroups as $group)
                <details class="nav-group" name="sidebar-menu-group" @if ($group['open']) open @endif>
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

            <div class="sidebar-account">
                <button class="nav-link sidebar-theme-toggle" id="themeToggle" type="button" aria-label="Switch to dark theme" aria-pressed="false" title="Switch to dark theme">
                    <svg class="theme-icon theme-icon--sun" aria-hidden="true"><use href="#analytics-icon-sun"></use></svg>
                    <svg class="theme-icon theme-icon--moon" aria-hidden="true"><use href="#analytics-icon-moon"></use></svg>
                    <span>Dark theme</span>
                    <span class="sidebar-theme-switch" aria-hidden="true"></span>
                </button>
                <div class="profile-menu-wrapper sidebar-profile">
                    <span class="profile-avatar" aria-hidden="true">SA</span>
                    <span class="sidebar-profile-copy">
                        <strong>{{ $profileTitle }}</strong>
                        <small>{{ $schoolName }}</small>
                    </span>
                    <button class="profile-toggle sidebar-profile-toggle" id="profileMenuToggle" type="button" aria-label="Open {{ $profileTitle }} profile menu" aria-expanded="false" aria-controls="profileMenu">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="1.6"></circle><circle cx="12" cy="12" r="1.6"></circle><circle cx="12" cy="19" r="1.6"></circle></svg>
                    </button>
                    <div class="profile-menu" id="profileMenu" role="group" aria-label="{{ $profileTitle }} profile options" hidden>
                            <div class="profile-menu-heading">
                                <span class="profile-avatar" aria-hidden="true">SA</span>
                                <span><strong>{{ $profileTitle }}</strong><small>Account settings</small></span>
                            </div>
                            
                            @if (($trainerSchools ?? collect())->count() > 1)
                            <form class="profile-menu-schools" method="GET" action="{{ url()->current() }}">
                                

                                <label class="profile-menu-item profile-menu-school-label" for="profileSchoolSelect">
                                    <svg aria-hidden="true"><use href="#analytics-icon-switch"></use></svg>
                                    <span>Switch school</span>
                                </label>
                                <select class="profile-menu-select" id="profileSchoolSelect" name="school" onchange="this.form.submit()">
                                        @foreach ($trainerSchools as $trainerSchool)
                                        <option value="{{ $trainerSchool->id }}" @selected((int) $trainerSchool->id === (int) ($schoolDetails->id ?? 0))>
                                            {{ $trainerSchool->school_name }}{{ $trainerSchool->school_code ? ' ('.$trainerSchool->school_code.')' : '' }}
                                        </option>
                                        @endforeach
                                    </select>
                            </form>
                            @endif

                            <a class="profile-menu-item" href="{{ $profileSettingsUrl }}">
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
                    <a class="topbar-goforfit" href="#overview" aria-label="GoForFit dashboard home">
                        <img class="topbar-goforfit-logo topbar-goforfit-logo--light" src="{{ asset('resources/images/gofor-fit-logo.png') }}" alt="">
                        <img class="topbar-goforfit-logo topbar-goforfit-logo--dark" src="{{ asset('resources/images/goforfit-logo-white-600.png') }}" alt="">
                    </a>
                </div>

                <span class="topbar-company-brand topbar-school-brand" role="img" aria-label="{{ $schoolName }} logo{{ $schoolCode !== '' ? ', school code '.$schoolCode : '' }}">
                    <img src="{{ $schoolLogo }}" alt="">
                    @if ($schoolCode !== '')
                    <span class="topbar-school-code" aria-hidden="true"><small>School code</small><strong>{{ $schoolCode }}</strong></span>
                    @endif
                </span>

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
                    <button class="icon-button fullscreen-toggle" id="fullscreenToggle" type="button" aria-label="Enter full screen" aria-pressed="false" title="Enter full screen">
                        <svg class="fullscreen-icon fullscreen-icon--enter" aria-hidden="true"><use href="#analytics-icon-expand"></use></svg>
                        <svg class="fullscreen-icon fullscreen-icon--exit" aria-hidden="true"><use href="#analytics-icon-compress"></use></svg>
                    </button>
                </div>
            </header>

            <div class="dashboard-ui-status" id="dashboardUiStatus" role="status" aria-live="polite" hidden></div>

            <main class="analytics-content" id="analyticsMain">
                @php
                    $healthCategories = $dashboardData['health']['categories'] ?? [];
                    $fitnessCategories = $dashboardData['fitness']['categories'] ?? [];
                    $cwsnCategories = $dashboardData['cwsn']['categories'] ?? [];
                    $stateMap = $dashboardData['geography'] ?? [];
                    $activityClasses = $dashboardData['activity']['classes'] ?? [];
                    $activityTrainers = $dashboardData['activity']['trainers_list'] ?? [];
                    $latestActivities = $dashboardData['activity']['latest'] ?? [];
                @endphp

                @php
                    $showNormalSections = $showNormalSections ?? true;
                    $showCwsnSections = $showCwsnSections ?? true;
                    $hasBothStudentGroups = $showNormalSections && $showCwsnSections;
                    $chartsWithData = $chartsWithData ?? [];
                    $hasChart = fn (string $chart): bool => $chartsWithData[$chart] ?? true;
                    $showFitnessSkills = $hasChart('fitness_skills');
                    $showFitnessLevels = $hasChart('fitness_levels');
                    $rankingIndicators = array_values(array_filter(
                        ['health', 'fitness', 'cwsn_fitness'],
                        fn (string $indicator): bool => $hasChart('ranking_'.$indicator)
                            && ! ($indicator === 'fitness' && ! $showNormalSections)
                            && ! ($indicator === 'cwsn_fitness' && ! $showCwsnSections)
                    ));
                @endphp

                @php
                    $isActivityDashboard ??= false;
                    $activityPage = $isActivityDashboard ? \Illuminate\Support\Str::after($activeSection, 'activity-') : null;
                    $yearQuery = $selectedAcademicYear ? ['academic_year' => $selectedAcademicYear] : [];
                @endphp

                @unless ($showAllDashboardSections)
                <section class="analytics-section-heading" aria-labelledby="analyticsPageTitle">
                    <div>
                        <span class="panel-kicker">{{ $isActivityDashboard ? 'ACTIVITY ANALYTICS' : 'SCHOOL ANALYTICS' }}</span>
                        <h1 id="analyticsPageTitle">{{ $activePage['label'] }}</h1>
                        <p>{{ $activePage['description'] }}</p>
                    </div>
                    @if (! $isActivityDashboard)
                    <a href="{{ route('filldart.analytic-dashboard.preview', $yearQuery) }}">Dashboard overview</a>
                    @elseif ($activityPage !== 'overview')
                    <a href="{{ route('filldart.activity-dashboard', $yearQuery) }}">Activity dashboard</a>
                    @endif
                </section>
                @endunless


                {{-- GETTING STARTED (added 21-12-2026): the 3 steps a new school takes before its dashboard fills in.
                     State from AnalyticsDashboardController::gettingStarted(); null (no panel) once the school has results. --}}
                @if ($showAllDashboardSections && ($gettingStarted ?? null) !== null)
                <section class="panel getting-started" aria-labelledby="gettingStartedTitle">
                    <div class="getting-started-strip" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
                    <div class="getting-started-heading">
                        <div>
                            <span class="panel-kicker">GETTING STARTED</span>
                            <h2 id="gettingStartedTitle">Welcome to your fitness dashboard{{ ! empty($schoolDetails->school_name) ? ', '.$schoolDetails->school_name : '' }}</h2>
                            <p>Your charts fill in as soon as the first results are recorded. {{ $gettingStarted['total'] }} steps to get there:</p>
                        </div>
                        <div class="getting-started-progress">
                            <div><span>Progress</span><strong>{{ $gettingStarted['done'] }} of {{ $gettingStarted['total'] }} done</strong></div>
                            <div class="getting-started-bar" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $gettingStarted['total'] }}" aria-valuenow="{{ $gettingStarted['done'] }}" aria-label="Setup progress">
                                <span style="width: {{ round($gettingStarted['done'] / max($gettingStarted['total'], 1) * 100, 1) }}%"></span>
                            </div>
                        </div>
                    </div>
                    <ol class="getting-started-steps">
                        @foreach ($gettingStarted['steps'] as $stepIndex => $step)
                        <li class="getting-started-step getting-started-step--{{ $step['state'] }}">
                            <div class="getting-started-step-top">
                                <span class="getting-started-badge" aria-hidden="true">{{ $step['state'] === 'done' ? '✓' : $stepIndex + 1 }}</span>
                                <span class="getting-started-state">{{ ['done' => 'Done', 'next' => 'Next step', 'waiting' => 'After step '.$stepIndex][$step['state']] }}</span>
                            </div>
                            <h3><span class="visually-hidden">Step {{ $stepIndex + 1 }}: </span>{{ $step['title'] }}</h3>
                            <p>{{ $step['text'] }}</p>
                            @if ($step['action_url'])
                            <a class="getting-started-action" href="{{ $step['action_url'] }}">{{ $step['action_label'] }}</a>
                            @endif
                        </li>
                        @endforeach
                    </ol>
                    <div class="panel-insight graph-interpretation">
                        <span class="insight-check" aria-hidden="true">i</span>
                        <span>Health, fitness, rankings and student toppers appear here once results are in. Meanwhile, the state map below shows how schools across India are doing.</span>
                    </div>
                </section>
                @endif

                @if ($showAllDashboardSections)
                @php
                    // GETTING STARTED (21-12-2026): with no students yet the cards show "–" in place of 0 and 0.0%
                    $noStudentsYet = (int) ($dashboardData['students']['total'] ?? 0) === 0;
                    $hasAssessmentGroupCounts = (($dashboardData['assessment']['groups']['normal']['registered'] ?? 0) + ($dashboardData['assessment']['groups']['cwsn']['registered'] ?? 0)) > 0;
                @endphp
                <section class="metric-grid" id="overview" aria-label="School overview metrics">
                    <article class="metric-card metric-card--blue">
                        
                        <div class="metric-top">
                            <span class="metric-icon"><svg><use href="#analytics-icon-users"></use></svg></span>
                            <span class="metric-trend trend-neutral">Registered students</span>
                        </div>
                         <p></p>

                        <div class="metric-value">{{ $noStudentsYet ? '–' : number_format($dashboardData['students']['total'] ?? 0) }}</div>
                          <p></p>
                         @if ($noStudentsYet)
                         <div class="metric-foot"><span>No students yet</span></div>
                         @else
                         <div class="metric-foot">
                            <span>{{ number_format($dashboardData['students']['boys'] ?? 0) }} Boys </span>
                            <span class="metric-separator">|</span> 
                            <span>{{ number_format($dashboardData['students']['girls'] ?? 0) }} Girls</span>
                        </div>
                         @endif
                        
                        @if ($hasBothStudentGroups)
                        <div class="metric-foot">
                            <span>{{ number_format($dashboardData['students']['normal'] ?? 0) }} Normal</span>
                            <span class="metric-separator">|</span>
                            <span>{{ number_format($dashboardData['students']['cwsn'] ?? 0) }} CWSN</span>
                        </div>
                        @endif

                    </article>


                    <article class="metric-card metric-card--green">
                        <div class="metric-top">
                            <span class="metric-icon"><svg><use href="#analytics-icon-check"></use></svg></span>
                            <span class="metric-trend trend-neutral">Assessment completed</span>
                        </div>
                        <p></p>

                        <div class="metric-value">{{ $noStudentsYet ? '–' : number_format($dashboardData['assessment']['completed'] ?? 0) }}</div>
                          <p></p>
                        


                        @if ($hasAssessmentGroupCounts && $hasBothStudentGroups)
                        <div class="metric-foot">
                            <span>{{ number_format($dashboardData['assessment']['groups']['normal']['completed'] ?? 0) }} Normal</span>
                            <span class="metric-separator">|</span>
                            <span>{{ number_format($dashboardData['assessment']['groups']['cwsn']['completed'] ?? 0) }} CWSN</span>
                        </div>
                        @endif
                        <div class="metric-foot">
                            <span>{{ $noStudentsYet ? 'Shown once tests start' : number_format($dashboardData['assessment']['completion_percentage'] ?? 0, 1).'% of reported registrations' }}</span>
                        </div>

                    </article>

                    <article class="metric-card metric-card--amber">
                        <div class="metric-top">
                            <span class="metric-icon"><svg><use href="#analytics-icon-clock"></use></svg></span>
                            <span class="metric-trend trend-neutral">In progress</span>
                        </div>
                        <p></p>

                        <div class="metric-value">{{ $noStudentsYet ? '–' : number_format($dashboardData['assessment']['ongoing'] ?? 0) }}</div>
                          <p></p>
                        
                        
                        @if ($hasAssessmentGroupCounts && $hasBothStudentGroups)
                        <div class="metric-foot">
                            <span>{{ number_format($dashboardData['assessment']['groups']['normal']['ongoing'] ?? 0) }} Normal</span>
                            <span class="metric-separator">|</span>
                            <span>{{ number_format($dashboardData['assessment']['groups']['cwsn']['ongoing'] ?? 0) }} CWSN</span>
                        </div>
                        @endif

                        <div class="metric-foot"><span>{{ $noStudentsYet ? 'Shown once tests start' : number_format($dashboardData['assessment']['ongoing_percentage'] ?? 0, 1).'% of reported registrations' }}</span></div>

                    </article>

                    <article class="metric-card metric-card--rose">
                        <div class="metric-top">
                            <span class="metric-icon"><svg><use href="#analytics-icon-hourglass"></use></svg></span>
                            <span class="metric-trend trend-neutral">Yet to start</span>
                        </div>
                        <p></p>
                        <div class="metric-value">{{ $noStudentsYet ? '–' : number_format($dashboardData['assessment']['yet_to_start'] ?? 0) }}</div>
                          <p></p>
                        
                        @if ($hasAssessmentGroupCounts && $hasBothStudentGroups)
                        <div class="metric-foot">
                            <span>{{ number_format($dashboardData['assessment']['groups']['normal']['yet_to_start'] ?? 0) }} Normal</span>
                            <span class="metric-separator">|</span>
                            <span>{{ number_format($dashboardData['assessment']['groups']['cwsn']['yet_to_start'] ?? 0) }} CWSN</span>
                        </div>
                        @endif

                        <div class="metric-foot"><span>{{ $noStudentsYet ? 'Shown once tests start' : number_format($dashboardData['assessment']['yet_to_start_percentage'] ?? 0, 1).'% of reported registrations' }}</span></div>
                    </article>
                </section>
                @endif

                @if ($showAllDashboardSections || ($activeSection === 'health' && $hasChart('health')))
                <section class="dashboard-grid dashboard-grid--health{{ $showAllDashboardSections && $hasChart('health') ? '' : ' dashboard-grid--single' }}" aria-label="Health analytics">

                    @if ($hasChart('health'))
                    <article class="panel health-panel" id="health">
                        <div class="panel-heading">
                            <div>
                                <span class="panel-kicker">STUDENT WELLNESS</span>
                                <h2>Health indicator</h2>
                                <p>BMI test-result distribution across health categories</p>
                            </div>
                            @if ($hasBothStudentGroups)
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
                            @endif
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

                        <div class="health-chart" role="group" aria-label="Grouped bar chart for underweight, healthy, overweight and obese BMI test results">
                            <div class="chart-axis" aria-hidden="true">
                                <span>100%</span><span>90%</span><span>80%</span><span>70%</span><span>60%</span><span>50%</span><span>40%</span><span>30%</span><span>20%</span><span>10%</span><span>0%</span>
                            </div>
                            <div class="health-chart-content">
                                <div class="health-chart-grid" aria-hidden="true"></div>
                                <svg class="health-national-curve" id="healthNationalCurve" role="group" aria-label="National health distribution. Focus points to hear each category percentage." @if (($dashboardData['health']['national_sample_size'] ?? 0) === 0) hidden @endif></svg>
                                @forelse ($healthCategories as $category)
                                <div class="health-category health-category--{{ \Illuminate\Support\Str::slug($category['label']) }}">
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
                    @endif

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
                        <div class="completion-ring-wrap" data-completion-donut>
                            @php
                                $completionPercentage = $dashboardData['assessment']['completion_percentage'] ?? 0;
                                $completionSlices = array_values(array_filter([
                                    ['name' => 'Completed', 'count' => (int) ($dashboardData['assessment']['completed'] ?? 0), 'share' => (float) $completionPercentage, 'colour_class' => 'completion-donut-slice--complete'],
                                    ['name' => 'In progress', 'count' => (int) ($dashboardData['assessment']['ongoing'] ?? 0), 'share' => (float) ($dashboardData['assessment']['ongoing_percentage'] ?? 0), 'colour_class' => 'completion-donut-slice--progress'],
                                    ['name' => 'Not started', 'count' => (int) ($dashboardData['assessment']['yet_to_start'] ?? 0), 'share' => (float) ($dashboardData['assessment']['yet_to_start_percentage'] ?? 0), 'colour_class' => 'completion-donut-slice--pending'],
                                ], fn (array $slice): bool => $slice['share'] > 0));
                            @endphp
                            <svg class="completion-donut" viewBox="0 0 42 42" role="img" aria-label="{{ number_format($completionPercentage, 1) }} percent of reported assessments completed">
                                <circle class="completion-donut-track" cx="21" cy="21" r="15.915"></circle>
                                @php $completionOffset = 0.0; @endphp
                                @foreach ($completionSlices as $slice)
                                @php
                                    $sliceLength = max(0.0, $slice['share'] - (count($completionSlices) > 1 ? 0.8 : 0.0));
                                @endphp
                                <circle class="completion-donut-slice {{ $slice['colour_class'] }}" cx="21" cy="21" r="15.915" tabindex="0"
                                    stroke-dasharray="{{ $sliceLength }} {{ 100 - $sliceLength }}"
                                    stroke-dashoffset="{{ 25 - $completionOffset }}"
                                    data-disability-category="{{ $slice['name'] }}" data-disability-count="{{ $slice['count'] }}" data-disability-share="{{ number_format($slice['share'], 1) }}" data-disability-types='[]'></circle>
                                @php $completionOffset += $slice['share']; @endphp
                                @endforeach
                                <text class="completion-donut-total" x="21" y="21">{{ number_format($completionPercentage, 1) }}%</text>
                                <text class="completion-donut-caption" x="21" y="26">completed</text>
                            </svg>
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

                        <div class="panel-insight graph-interpretation">
                            <span class="insight-check" aria-hidden="true">i</span>
                            @if (($dashboardData['assessment']['registered'] ?? 0) > 0)
                            <span><strong>{{ number_format($completionPercentage, 1) }}%</strong> of reported registrations have completed their assessment. <strong>{{ number_format($dashboardData['assessment']['ongoing'] ?? 0) }}</strong> {{ ($dashboardData['assessment']['ongoing'] ?? 0) === 1 ? 'student is' : 'students are' }} still in progress and <strong>{{ number_format($dashboardData['assessment']['yet_to_start'] ?? 0) }}</strong> {{ ($dashboardData['assessment']['yet_to_start'] ?? 0) === 1 ? 'has' : 'have' }} not started yet.</span>
                            @else
                            <span>No students are registered for assessment in this academic year yet.</span>
                            @endif
                        </div>
                    </article>
                    @endif
                </section>
                @endif

                

                @if ($showNormalSections && ($showFitnessSkills || $showFitnessLevels) && ($showAllDashboardSections || $activeSection === 'fitness'))
                <section class="dashboard-grid {{ $showFitnessSkills && $showFitnessLevels ? 'dashboard-grid--map' : 'dashboard-grid--single' }}" aria-label="Fitness analytics">
                    @if ($showFitnessSkills)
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
                                $categoryLevelCounts = $category['level_counts'] ?? [];
                            @endphp
                            <button class="skill-row fitness-skill-category" type="button" data-fitness-skill="{{ $category['key'] }}" aria-controls="fitnessTestDetails" aria-expanded="false" aria-describedby="fitnessCategoryTooltip"
                                data-low-count="{{ ($categoryLevelCounts['L1'] ?? 0) + ($categoryLevelCounts['L2'] ?? 0) }}"
                                data-middle-count="{{ ($categoryLevelCounts['L3'] ?? 0) + ($categoryLevelCounts['L4'] ?? 0) }}"
                                data-high-count="{{ ($categoryLevelCounts['L5'] ?? 0) + ($categoryLevelCounts['L6'] ?? 0) + ($categoryLevelCounts['L7'] ?? 0) }}"
                                data-result-count="{{ $category['sample_size'] ?? 0 }}"
                                data-student-count="{{ $category['student_count'] ?? 0 }}"
                                data-not-benchmarked="{{ $category['not_benchmarked'] ?? 0 }}"
                                data-below-range="{{ $category['below_range'] ?? 0 }}"
                                data-above-range="{{ $category['above_range'] ?? 0 }}">
                                <span class="skill-name">{{ $category['name'] }}</span>
                                <span class="skill-track" aria-hidden="true"><i style="width: {{ $lowLevels }}%" data-range="L1–L2" data-range-count="{{ ($categoryLevelCounts['L1'] ?? 0) + ($categoryLevelCounts['L2'] ?? 0) }}" data-range-share="{{ $lowLevels }}"></i><i style="width: {{ $middleLevels }}%" data-range="L3–L4" data-range-count="{{ ($categoryLevelCounts['L3'] ?? 0) + ($categoryLevelCounts['L4'] ?? 0) }}" data-range-share="{{ $middleLevels }}"></i><i style="width: {{ $highLevels }}%" data-range="L5–L7" data-range-count="{{ ($categoryLevelCounts['L5'] ?? 0) + ($categoryLevelCounts['L6'] ?? 0) + ($categoryLevelCounts['L7'] ?? 0) }}" data-range-share="{{ $highLevels }}"></i></span>
                                <strong>{{ number_format($category['target_percentage'], 1) }}%</strong>
                            </button>
                            @endforeach
                            @endif
                        </div>
                        <div class="fitness-test-details" id="fitnessTestDetails" data-skill-details hidden aria-live="polite">
                            <div class="fitness-test-details-heading">
                                <div>
                                    <h3 data-skill-detail-title></h3>
                                    <p>Share of students in the target fitness zone for each test.</p>
                                    <p class="fitness-test-summary" data-skill-detail-summary hidden></p>
                                </div>
                                <button class="fitness-test-back" type="button" data-close-skill-details>Back to skills</button>
                            </div>
                            <div class="fitness-test-list" data-fitness-test-list></div>
                           {{--                            <div class="panel-insight">
                                <span class="insight-check" aria-hidden="true">i</span>
                                <span>Percentages show the share of L1–L7 results at L5–L7; each test includes its sample count. N.A., L0 and L8 results are outside the benchmark range, so they are counted separately and not included in the percentage.</span>
                            </div>
                            --}}
                            
                        </div>
                        <div class="panel-insight">
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span>Results at levels L5–L7 <strong>{{ number_format($dashboardData['fitness']['target_percentage'] ?? 0, 1) }}%</strong></span>
                        </div>
                        @php
                            $fitnessNotBenchmarked = collect($fitnessCategories)->sum('not_benchmarked');
                            $fitnessBelowRange = collect($fitnessCategories)->sum('below_range');
                            $fitnessAboveRange = collect($fitnessCategories)->sum('above_range');
                            $fitnessNotIncluded = $fitnessNotBenchmarked + $fitnessBelowRange + $fitnessAboveRange;
                        @endphp
                        @if ($fitnessNotIncluded > 0)
                        <div class="panel-insight fitness-not-benchmarked-note">
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span><strong>{{ number_format($fitnessNotIncluded) }}</strong> test results are not included (outside the benchmark range): {{ number_format($fitnessNotBenchmarked) }} N.A. · {{ number_format($fitnessBelowRange) }} L0 · {{ number_format($fitnessAboveRange) }} L8</span>
                        </div>
                        @endif
                    </article>
                    @endif

                    @php
                        $fitnessLevelData = $dashboardData['fitness_levels'] ?? [];
                        $fitnessLevelSkills = $fitnessLevelData['skills'] ?? [];
                        $fitnessPreviousTerm = $fitnessLevelData['previous_term'] ?? null;
                        $fitnessCurrentTerm = $fitnessLevelData['current_term'] ?? null;
                    @endphp
                    @if ($showFitnessLevels)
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
                                <div class="fitness-level-column fitness-level-column--{{ strtolower($fitnessLevel) }}" @if ($fitnessLevelSkills === []) hidden @endif>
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
                    @endif
                </section>
                @endif

                {{-- GETTING STARTED (21-12-2026): hidden while a new school has no students to show yet --}}
                @if ($showCwsnSections && ! (($gettingStarted ?? null) !== null && ($noStudentsYet ?? false)) && ($showAllDashboardSections || $activeSection === 'cwsn'))
                <section class="dashboard-grid dashboard-grid--single cwsn-profile-section" aria-label="CWSN students">
                    <article class="panel cwsn-panel" id="cwsn">
                        <div class="panel-heading">
                            <div>
                                <span class="panel-kicker">INCLUSIVE FITNESS</span>
                                <h2>Disability categories</h2>
                                <p>CWSN students by gender and disability category. Hover for counts and disability types.</p>
                            </div>
                            <span class="cwsn-icon"><svg><use href="#analytics-icon-accessibility"></use></svg></span>
                        </div>

                       
                        
                        @php
                            $cwsnProfile = $dashboardData['cwsn']['profile'] ?? null;
                            $cwsnGender = $cwsnProfile['gender'] ?? ['boys' => 0, 'girls' => 0, 'other' => 0];
                            $cwsnProfileTotal = array_sum($cwsnGender);
                            $cwsnShare = fn (int $count): float => $cwsnProfileTotal > 0 ? round(($count / $cwsnProfileTotal) * 100, 1) : 0.0;
                            $cwsnGenderSlices = array_values(array_filter([
                                ['name' => 'Boys', 'count' => (int) $cwsnGender['boys'], 'colour_class' => 'cwsn-gender--boys'],
                                ['name' => 'Girls', 'count' => (int) $cwsnGender['girls'], 'colour_class' => 'cwsn-gender--girls'],
                                ['name' => 'Not recorded', 'count' => (int) $cwsnGender['other'], 'colour_class' => 'cwsn-gender--other'],
                            ], fn (array $slice): bool => $slice['count'] > 0));
                            $cwsnDisabilityCategories = $cwsnProfile['disability']['categories'] ?? [];
                            $cwsnDisabilitySegments = [];

                            foreach (array_slice($cwsnDisabilityCategories, 0, 5) as $index => $disabilityCategory) {
                                $cwsnDisabilitySegments[] = $disabilityCategory + ['colour_class' => 'cwsn-cat--'.($index + 1)];
                            }

                            $cwsnOtherCategories = array_slice($cwsnDisabilityCategories, 5);

                            if ($cwsnOtherCategories !== []) {
                                $cwsnDisabilitySegments[] = [
                                    'name' => 'Other ('.count($cwsnOtherCategories).' categories)',
                                    'count' => array_sum(array_column($cwsnOtherCategories, 'count')),
                                    'types' => array_map(fn (array $category): array => ['name' => $category['name'], 'count' => $category['count']], $cwsnOtherCategories),
                                    'colour_class' => 'cwsn-cat--other',
                                ];
                            }

                            $cwsnSegmentTotal = array_sum(array_column($cwsnDisabilitySegments, 'count'));
                        @endphp
                        @if ($cwsnProfileTotal > 0)
                        <div class="cwsn-profile" data-cwsn-profile>
                            <div class="cwsn-profile-gender">
                                <div class="outcome-title"><strong>Gender</strong>
                                    <span>{{ number_format($cwsnProfileTotal) }} CWSN students</span>
                                </div>

                                <div class="cwsn-chart-body">
                                    <svg class="cwsn-donut" viewBox="0 0 42 42" role="img" aria-label="CWSN students: {{ $cwsnGender['boys'] }} boys, {{ $cwsnGender['girls'] }} girls{{ $cwsnGender['other'] > 0 ? ', '.$cwsnGender['other'].' not recorded' : '' }}">
                                        <circle class="cwsn-donut-track" cx="21" cy="21" r="15.915"></circle>
                                        @php $donutOffset = 0.0; @endphp
                                        @foreach ($cwsnGenderSlices as $slice)
                                        @php
                                            $sliceShare = $cwsnShare($slice['count']);
                                            $sliceLength = max(0.0, $sliceShare - (count($cwsnGenderSlices) > 1 ? 0.8 : 0.0));
                                        @endphp
                                        <circle class="cwsn-donut-slice {{ $slice['colour_class'] }}" cx="21" cy="21" r="15.915" tabindex="0"
                                            stroke-dasharray="{{ $sliceLength }} {{ 100 - $sliceLength }}"
                                            stroke-dashoffset="{{ 25 - $donutOffset }}"
                                            data-disability-category="{{ $slice['name'] }}" data-disability-count="{{ $slice['count'] }}" data-disability-share="{{ number_format($sliceShare, 1) }}" data-disability-types='[]'></circle>
                                        @php $donutOffset += $sliceShare; @endphp
                                        @endforeach
                                        <text class="cwsn-donut-total" x="21" y="21">{{ number_format($cwsnProfileTotal) }}</text>
                                        <text class="cwsn-donut-caption" x="21" y="26">students</text>
                                    </svg>
                                    <div class="cwsn-gender-legend">
                                        <span><i class="cwsn-gender--boys"></i> Boys <strong>{{ number_format($cwsnGender['boys']) }}</strong> <small>{{ number_format($cwsnShare($cwsnGender['boys']), 1) }}%</small></span>
                                        <span><i class="cwsn-gender--girls"></i> Girls <strong>{{ number_format($cwsnGender['girls']) }}</strong> <small>{{ number_format($cwsnShare($cwsnGender['girls']), 1) }}%</small></span>
                                        @if ($cwsnGender['other'] > 0)
                                        <span><i class="cwsn-gender--other"></i> Not recorded <strong>{{ number_format($cwsnGender['other']) }}</strong> <small>{{ number_format($cwsnShare($cwsnGender['other']), 1) }}%</small></span>
                                        @endif
                                    </div>


                                  

                                </div>

                                
                            </div>

                            <div class="cwsn-profile-categories">
                             <div class="outcome-title"><strong>Disability categories</strong>
                                <span>Students per category</span>
                            </div>

                            @if ($cwsnDisabilitySegments === [])
                            <p class="fitness-test-note">No disability types are recorded for these students.</p>
                            @else
                                <div class="cwsn-segmented-bar" role="img" aria-label="Disability categories: {{ collect($cwsnDisabilitySegments)->map(fn (array $segment): string => $segment['name'].' '.$segment['count'])->implode(', ') }}" aria-describedby="cwsnDisabilityTooltip">
                                    @foreach ($cwsnDisabilitySegments as $segment)
                                    @php $segmentShare = $cwsnSegmentTotal > 0 ? round(($segment['count'] / $cwsnSegmentTotal) * 100, 1) : 0.0; @endphp
                                    <span class="cwsn-segment {{ $segment['colour_class'] }}" style="width: {{ $segmentShare }}%" tabindex="0" data-disability-category="{{ $segment['name'] }}" data-disability-count="{{ $segment['count'] }}" data-disability-share="{{ number_format($segmentShare, 1) }}" data-disability-types='@json($segment['types'])'>
                                        @if ($segmentShare >= 8)<span class="cwsn-segment-label">{{ round($segmentShare) }}%</span>@endif
                                    </span>
                                    @endforeach
                                </div>

                                <ul class="cwsn-chart-legend">
                                    @foreach ($cwsnDisabilitySegments as $segment)
                                    <li><i class="{{ $segment['colour_class'] }}"></i><span>{{ $segment['name'] }}</span><strong>{{ number_format($segment['count']) }}<small>{{ number_format($cwsnSegmentTotal > 0 ? ($segment['count'] / $cwsnSegmentTotal) * 100 : 0, 1) }}%</small></strong></li>
                                    @endforeach
                                    @if ((int) ($cwsnProfile['disability']['unmapped'] ?? 0) > 0)
                                    <li><i class="cwsn-cat--unmapped"></i><span>No type recorded</span><strong>{{ number_format($cwsnProfile['disability']['unmapped']) }}</strong></li>
                                    @endif
                                </ul>

                                @php
                                    $largestDisabilityCategory = $cwsnDisabilityCategories[0];
                                @endphp

                                {{--
                                <div class="panel-insight">
                                    <span class="insight-check" aria-hidden="true">i</span>
                                    <p class="cwsn-profile-note">
                                        Most CWSN students have <strong>{{ $largestDisabilityCategory['name'] }}</strong> ({{ number_format($largestDisabilityCategory['count']) }} of {{ number_format($cwsnProfileTotal) }}). Plan adapted activities with this group in mind.
                                    </p>
                                </div>
                                --}}
                            @endif
                            </div>
                        </div>

                       


                        <div class="panel-insight cwsn-profile-insight">
                            <span class="insight-check" aria-hidden="true">i</span>

                            <div class="cwsn-profile-notes">
                                @if (!empty($largestDisabilityCategory) && ($cwsnProfileTotal ?? 0) > 0)
                                    <p class="cwsn-profile-note">
                                        Most CWSN students have <strong>{{ $largestDisabilityCategory['name'] }}</strong> ({{ number_format($largestDisabilityCategory['count']) }} of {{ number_format($cwsnProfileTotal) }}). Plan adapted activities with this group in mind.
                                    </p>

                                    <p class="cwsn-profile-note">
                                        A student with more than one disability type is counted in each matching category, so the counts can add up to more than {{ number_format($cwsnProfileTotal) }}. These counts are for planning support; categories with very few students may identify individuals, so please share with care.
                                    </p>
                                @endif

                                 @php
                            $unmappedCwsnStudents = (int) ($cwsnProfile['disability']['unmapped'] ?? 0);
                        @endphp
                                @if (($unmappedCwsnStudents ?? 0) > 0)
                                    <p class="cwsn-profile-note">
                                        <strong>{{ number_format($unmappedCwsnStudents) }} {{ \Illuminate\Support\Str::plural('student', $unmappedCwsnStudents) }} </strong>{{ $unmappedCwsnStudents === 1 ? 'has' : 'have' }} no disability type recorded. Update {{ $unmappedCwsnStudents === 1 ? 'their profile' : 'their profiles' }} so they are included here and get suitable test recommendations.
                                    </p>
                                @endif
                            </div>
                        </div>


                        @else
                        <p class="fitness-test-note">No CWSN students are enrolled for this academic year.</p>
                        @endif

                    </article>
                </section>

                @php
                    $hasCwsnFitnessIndicator = ($dashboardData['cwsn']['enrolled_students'] ?? 0) > 0;
                @endphp
                @if ($hasChart('cwsn_fitness'))
                <section class="dashboard-grid {{ $hasCwsnFitnessIndicator ? 'dashboard-grid--map' : 'dashboard-grid--single' }} cwsn-fitness-section" aria-label="CWSN fitness analytics">
                    <article class="panel cwsn-skills-panel" aria-label="CWSN skill analysis" data-fitness-skill-panel data-cwsn-skill-panel>
                        <div class="panel-heading">
                            <div>
                                <span class="panel-kicker">CWSN SKILL ANALYSIS</span>
                                <h2>Fitness zone by skill</h2>
                                <p>CWSN results across benchmarked fitness categories. Select a category to inspect test results.</p>
                            </div>
                            <div class="chart-filter" data-chart-filter="cwsn-skills">
                                <button class="static-select" type="button" aria-expanded="false" aria-controls="cwsnSkillFilterMenu" data-chart-filter-toggle @disabled($cwsnCategories === [])>
                                    <span data-chart-filter-label>All skills</span>
                                    <svg aria-hidden="true"><use href="#analytics-icon-chevron"></use></svg>
                                </button>
                                <div class="chart-filter-menu" id="cwsnSkillFilterMenu" data-chart-filter-menu hidden>
                                    <button class="chart-filter-option" type="button" data-filter-option="all" aria-pressed="true">All skills</button>
                                    @foreach ($cwsnCategories as $category)
                                    <button class="chart-filter-option" type="button" data-filter-option="{{ $category['key'] }}" aria-pressed="false">{{ $category['name'] }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="fitness-chart-legend">
                            <span><i class="fitness-dot zone-ni"></i> Needs Improvement (NI)</span>
                            <span><i class="fitness-dot zone-afz"></i> Adopted Fitness Zone (AFZ)</span>
                            <span><i class="fitness-dot zone-hfz"></i> Healthy Fitness Zone (HFZ)</span>
                        </div>
                        <div class="skill-bars" role="group" aria-label="CWSN fitness zone results by skill. Select a skill to view its tests.">
                            @forelse ($cwsnCategories as $category)
                            @php
                                $cwsnZoneCounts = $category['outcome_counts'] ?? [];
                            @endphp
                            <button class="skill-row fitness-skill-category" type="button" data-fitness-skill="{{ $category['key'] }}" aria-controls="cwsnFitnessTestDetails" aria-expanded="false" aria-describedby="cwsnCategoryTooltip"
                                data-ni-count="{{ $cwsnZoneCounts['NI'] ?? 0 }}"
                                data-afz-count="{{ $cwsnZoneCounts['AFZ'] ?? 0 }}"
                                data-hfz-count="{{ $cwsnZoneCounts['HFZ'] ?? 0 }}"
                                data-result-count="{{ $category['sample_size'] ?? 0 }}"
                                data-not-benchmarked="{{ $category['not_benchmarked'] ?? 0 }}">
                                <span class="skill-name">{{ $category['name'] }}</span>
                                <span class="skill-track" aria-hidden="true"><i class="zone-ni" style="width: {{ $category['outcomes']['NI'] }}%" data-range="NI" data-range-count="{{ $cwsnZoneCounts['NI'] ?? 0 }}" data-range-share="{{ $category['outcomes']['NI'] }}"></i><i class="zone-afz" style="width: {{ $category['outcomes']['AFZ'] }}%" data-range="AFZ" data-range-count="{{ $cwsnZoneCounts['AFZ'] ?? 0 }}" data-range-share="{{ $category['outcomes']['AFZ'] }}"></i><i class="zone-hfz" style="width: {{ $category['outcomes']['HFZ'] }}%" data-range="HFZ" data-range-count="{{ $cwsnZoneCounts['HFZ'] ?? 0 }}" data-range-share="{{ $category['outcomes']['HFZ'] }}"></i></span>
                                <strong>{{ number_format($category['outcomes']['HFZ'], 1) }}%</strong>
                            </button>
                            @empty
                            <p class="fitness-test-note">No benchmarked CWSN fitness results are available for this academic year.</p>
                            @endforelse
                        </div>
                        <div class="fitness-test-details" id="cwsnFitnessTestDetails" data-skill-details hidden aria-live="polite">
                            <div class="fitness-test-details-heading">
                                <div>
                                    <h3 data-skill-detail-title></h3>
                                    <p>Share of benchmarked results in each fitness zone for each test.</p>
                                    <p class="fitness-test-summary" data-skill-detail-summary hidden></p>
                                </div>
                                <button class="fitness-test-back" type="button" data-close-skill-details>Back to skills</button>
                            </div>
                            <div class="fitness-test-list" data-fitness-test-list></div>
                        </div>
                        <div class="panel-insight">
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span>Percentages on the right show the share of benchmarked results in the Healthy Fitness Zone (HFZ). Counts are shown on hover.</span>
                        </div>
                    </article>

                    @if ($hasCwsnFitnessIndicator)
                    <article class="panel cwsn-indicator-panel" id="cwsn-fitness-indicator" data-cwsn-indicator-panel>
                        <div class="panel-heading">
                            <div>
                                <span class="panel-kicker">INCLUSIVE FITNESS</span>
                                <h2>CWSN Fitness Indicator</h2>
                               
                            </div>
                            <div class="chart-filter" data-chart-filter="cwsn-indicator">
                                <button class="static-select" type="button" aria-expanded="false" aria-controls="cwsnIndicatorFilterMenu" data-chart-filter-toggle>
                                    <span data-chart-filter-label>All Tests (Combined)</span>
                                    <svg aria-hidden="true"><use href="#analytics-icon-chevron"></use></svg>
                                </button>
                                <div class="chart-filter-menu" id="cwsnIndicatorFilterMenu" data-chart-filter-menu hidden>
                                    <button class="chart-filter-option" type="button" data-filter-option="all" aria-pressed="true">All Tests (Combined)</button>
                                    @foreach ($dashboardData['cwsn']['fitness_test_options'] ?? [] as $cwsnFitnessTestOption)
                                    <button class="chart-filter-option" type="button" data-filter-option="{{ $cwsnFitnessTestOption['id'] }}" aria-pressed="false">{{ $cwsnFitnessTestOption['name'] }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="chart-legend">
                            <span><i class="legend-swatch legend-swatch--previous"></i> Previous Term</span>
                            <span><i class="legend-swatch legend-swatch--current"></i> Current Term</span>
                            <span data-cwsn-indicator-national-legend hidden><i class="health-national-curve-swatch"></i>National</span>
                            <span class="fitness-national-status" data-cwsn-indicator-status role="status" aria-live="polite" hidden></span>
                        </div>

                        <div class="health-chart cwsn-indicator-chart" role="group" aria-label="Grouped bar chart for CWSN fitness zones">
                            <div class="chart-axis" aria-hidden="true" data-cwsn-indicator-axis>
                                <span>100%</span><span>90%</span><span>80%</span><span>70%</span><span>60%</span><span>50%</span><span>40%</span><span>30%</span><span>20%</span><span>10%</span><span>0%</span>
                            </div>
                            <div class="cwsn-indicator-chart-content" data-cwsn-indicator-content>
                                <div class="health-chart-grid" aria-hidden="true"></div>
                                <svg class="health-national-curve" data-cwsn-indicator-national-curve role="group" aria-label="National CWSN fitness zone distribution" hidden></svg>
                                <p class="fitness-test-note health-chart-empty" data-cwsn-indicator-empty hidden>No CWSN fitness results are available for this selection.</p>
                            </div>
                        </div>

                        <div class="panel-insight">
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span>NI – Needs Improvement · AFZ – Adopted Fitness Zone · HFZ – Healthy Fitness Zone. 
                                {{--
                                <p class="cwsn-profile-note">
                                    The national line represents nationwide fitness health data for the selected academic year. Counts are shown on hover
                                </p>
                                --}}
                            </span>


                        </div>
                    </article>
                    @endif
                </section>
                @endif
                @endif



                {{--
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

                --}}
                
                @if ($rankingIndicators !== [] && ($showAllDashboardSections || $activeSection === 'rankings'))
                <section class="panel rankings-panel" id="rankings" data-school-comparison>
                    <div class="panel-heading">
                        <div>
                            <span class="panel-kicker">PERFORMANCE COMPARISON</span>
                            <h2>School indicator rankings</h2>
                            <p>How your school compares with schools nationwide this academic year.</p>
                        </div>
                        <span class="small-static-label" data-ranked-at>Whole academic year</span>
                    </div>
                    <div class="scorecard-wrap">
                        <table class="scorecard-table">
                            <caption class="visually-hidden">Your school's result rate, the nationwide rate, the difference and your school's rank for each indicator</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Indicator</th>
                                    <th scope="col">Your school</th>
                                    <th scope="col">Comparison</th>
                                    <th scope="col">Nationwide</th>
                                    <th scope="col">Difference</th>
                                    <th scope="col">Rank</th>
                                </tr>
                            </thead>
                            <tbody>
                        @foreach ([
                            'health' => [
                                'title' => 'Health indicator',
                                'measure' => 'Healthy BMI results',
                                'icon' => 'analytics-icon-heart',
                                'class' => 'indicator-health',
                                'unit' => 'BMI results',
                                'positive_word' => 'healthy',
                                'about' => [
                                    'Each BMI result of a student in a term counts once.',
                                    'Healthy: Normal BMI (test 18), or Healthy Fitness Zone for CWSN students (test 33).',
                                    'Not healthy: Underweight, Overweight, Obese, Very Lean, Needs Improvement or Health Risk.',
                                ],
                            ],
                            'fitness' => [
                                'title' => 'Fitness indicator',
                                'measure' => 'Fitness results at L5–L7',
                                'icon' => 'analytics-icon-activity',
                                'class' => 'indicator-fitness',
                                'unit' => 'fitness results',
                                'positive_word' => 'at L5–L7',
                                'about' => [
                                    'Results of the 7 fitness tests at levels L1–L7, for students who are not CWSN.',
                                    'Target: L5, L6 or L7.',
                                    'L0, L8 and N.A. results are not counted.',
                                ],
                            ],
                            'cwsn_fitness' => [
                                'title' => 'CWSN fitness',
                                'measure' => 'CWSN results in the Healthy Fitness Zone',
                                'icon' => 'analytics-icon-accessibility',
                                'class' => 'indicator-fitness',
                                'unit' => 'CWSN results',
                                'positive_word' => 'in HFZ',
                                'about' => [
                                    'CWSN fitness results checked against the age and gender benchmarks.',
                                    'Target: Healthy Fitness Zone (HFZ).',
                                    'Two-sided tests use the weaker side. One-mile run/walk is not counted.',
                                ],
                            ],
                        ] as $indicator => $display)
                        @continue(! in_array($indicator, $rankingIndicators, true))
                        @php
                            $schoolRate = $dashboardData['school_comparison'][$indicator] ?? ['percentage' => null, 'positive' => 0, 'sample_size' => 0];
                            $schoolPositive = (int) ($schoolRate['positive'] ?? 0);
                            $schoolResults = (int) $schoolRate['sample_size'];
                        @endphp
                                <tr data-comparison-card="{{ $indicator }}" data-school-percentage="{{ $schoolRate['percentage'] ?? '' }}" data-school-positive="{{ $schoolPositive }}" data-school-results="{{ $schoolResults }}" data-indicator-title="{{ $display['title'] }}" data-unit="{{ $display['unit'] }}" data-positive-word="{{ $display['positive_word'] }}" data-about='@json($display['about'])'>
                                    <th scope="row">
                                        <div class="scorecard-indicator">
                                            <span class="table-indicator {{ $display['class'] }}"><svg><use href="#{{ $display['icon'] }}"></use></svg></span>
                                            <span class="scorecard-indicator-name"><strong>{{ $display['title'] }}</strong><small>{{ $display['measure'] }}</small></span>
                                            <button class="comparison-info" type="button" data-comparison-tip="about" aria-label="What is counted in {{ $display['title'] }}" aria-describedby="rankingTooltip">i</button>
                                        </div>
                                    </th>
                                    <td>
                                        <div class="scorecard-cell" tabindex="0" data-comparison-tip="school" aria-describedby="rankingTooltip">
                                            <strong class="scorecard-value">{{ $schoolRate['percentage'] !== null ? number_format($schoolRate['percentage'], 1).'%' : 'N/A' }}</strong>
                                            <small>{{ $schoolResults > 0 ? number_format($schoolPositive).' of '.number_format($schoolResults).' results' : 'No results this year' }}</small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="scorecard-cell comparison-scale" tabindex="0" role="img" data-comparison-tip="scale" aria-describedby="rankingTooltip" aria-label="Your school {{ $schoolRate['percentage'] !== null ? number_format($schoolRate['percentage'], 1).'%' : 'has no results' }}; nationwide rate loading" data-comparison-scale>
                                            <div class="comparison-scale-track">
                                                <span class="comparison-scale-fill" style="--school-rate:{{ min(100, max(0, $schoolRate['percentage'] ?? 0)) }}%"></span>
                                                <span class="comparison-scale-marker" data-national-marker hidden></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="scorecard-cell" tabindex="0" data-comparison-tip="national" aria-describedby="rankingTooltip">
                                            <strong class="scorecard-value" data-national-value>…</strong>
                                            <small data-national-sample>Loading</small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="scorecard-cell" tabindex="0" data-comparison-tip="gap" aria-describedby="rankingTooltip">
                                            <strong class="comparison-gap" data-comparison-gap>{{ $schoolRate['percentage'] === null ? '—' : '…' }}</strong>
                                            <small data-comparison-gap-note>{{ $schoolRate['percentage'] === null ? 'No results this year' : 'Loading' }}</small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="scorecard-rank-cell" data-ranking-rows><small class="scorecard-muted">Loading</small></div>
                                    </td>
                                </tr>
                        @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="scorecard-legend" aria-hidden="true">
                        <span><i class="scorecard-legend-school"></i>Your school</span>
                        <span><i class="scorecard-legend-national"></i>Nationwide</span>
                    </div>
                    <div class="panel-insight">
                        <span class="insight-check" aria-hidden="true">i</span>
                        <span data-ranking-note>Ranks will appear after the first nightly ranking. Hover over any value to see how it is worked out.</span>
                    </div>
                </section>
                @endif

                {{-- HIDDEN (21-12-2026): the "Class health & fitness results" section is switched off at the school's request.
                     Its code is kept; set $showClassHealthFitnessResults to true to show it again. Class detail below is not affected. --}}
                @php $showClassHealthFitnessResults = false; @endphp
                @if ($showClassHealthFitnessResults && $showAllDashboardSections && $hasChart('class_performance'))
                <section class="class-performance-grid class-performance-grid--single" aria-label="Class health and fitness performance">
                    @if ($hasChart('class_performance'))
                    <article class="panel class-performance-panel">
                        @php
                            $classPerformanceComparison = [
                                'averages' => $dashboardData['class_performance_summary']['averages'] ?? [],
                                'previous_term' => $dashboardData['class_performance_summary']['previous_term'] ?? null,
                                'current_term' => $dashboardData['class_performance_summary']['current_term'] ?? null,
                            ];
                        @endphp
                        <div class="panel-heading class-performance-heading">
                            <div>
                                <span class="panel-kicker">CLASS PERFORMANCE</span>
                                <h2>Class health &amp; fitness results</h2>
                                <p>How each class performs in health and fitness</p>
                            </div>
                            <div class="performance-filters">
                                <label class="performance-filter" for="classMetricSelect">
                                    <span>Indicator</span>
                                    <select id="classMetricSelect">
                                        <option value="fitness">Fitness</option>
                                        <option value="health">Health</option>
                                    </select>
                                </label>
                                <label class="performance-filter" for="classGroupSelect" @unless ($hasBothStudentGroups) hidden @endunless>
                                    <span>Student group</span>
                                    <select id="classGroupSelect">
                                        <option value="all">All students</option>
                                        <option value="normal">Normal</option>
                                        <option value="cwsn">CWSN</option>
                                    </select>
                                </label>
                                <label class="performance-filter" for="classTestSelect" @if (empty($dashboardData['class_performance_summary']['fitness_tests'] ?? [])) hidden @endif>
                                    <span>Test</span>
                                    <select id="classTestSelect">
                                        <option value="all">All fitness tests</option>
                                        @foreach ($dashboardData['class_performance_summary']['fitness_tests'] ?? [] as $fitnessTest)
                                        <option value="{{ $fitnessTest['id'] }}">{{ $fitnessTest['name'] }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="performance-filter" for="classCountSelect">
                                    <span>Count by</span>
                                    <select id="classCountSelect">
                                        <option value="results">Test results</option>
                                        <option value="students">Students</option>
                                    </select>
                                </label>
                                <label class="performance-filter" for="classSortSelect">
                                    <span>Sort</span>
                                    <select id="classSortSelect">
                                        <option value="class">Class order</option>
                                        <option value="best">Best first</option>
                                    </select>
                                </label>
                            </div>
                        </div>
                        <div class="class-view-toggle" role="group" aria-label="Class performance view">
                            <button type="button" data-class-view-button="bars" aria-pressed="true">By class</button>
                            <button type="button" data-class-view-button="top" aria-pressed="false">Top classes</button>
                        </div>
                        <div class="class-performance-split" id="classPerformanceSplit" data-class-view="bars">
                        <div class="class-performance-view class-performance-view--bars">
                        <div class="top-classes-heading class-bars-heading">
                            <h3 id="classPerformanceTitle">Fitness results at L5–L7</h3>
                            <p id="classPerformanceSubtitle">% of each class's fitness results at L5–L7 (HFZ for CWSN)</p>
                        </div>
                        <div class="class-performance-legend" aria-label="Student group legend">
                            @if ($showNormalSections)
                            <span><i class="performance-legend-swatch performance-legend-swatch--normal"></i>Normal</span>
                            @endif
                            @if ($showCwsnSections)
                            <span><i class="performance-legend-swatch performance-legend-swatch--cwsn"></i>CWSN</span>
                            @endif
                            @if ($showNormalSections)
                            <span data-class-average-legend="normal"><i class="performance-legend-average performance-legend-average--normal"></i>Normal school avg <b data-class-average-value></b></span>
                            @endif
                            @if ($showCwsnSections)
                            <span data-class-average-legend="cwsn"><i class="performance-legend-average performance-legend-average--cwsn"></i>CWSN school avg <b data-class-average-value></b></span>
                            @endif
                            @if ($classPerformanceComparison['previous_term'] && $classPerformanceComparison['current_term'])
                            <span class="performance-legend-change"><b class="is-up">▲</b><b class="is-down">▼</b>{{ $classPerformanceComparison['current_term'] }} vs {{ $classPerformanceComparison['previous_term'] }}</span>
                            @elseif (! empty($dashboardData['class_performance']))
                            <span class="performance-legend-change performance-legend-change--unavailable">No earlier term to compare</span>
                            @endif
                        </div>

                        @php
                            $classPerformanceRows = $dashboardData['class_performance'] ?? [];
                            $classPerformanceGroups = array_values(array_filter([
                                $showNormalSections ? 'normal' : null,
                                $showCwsnSections ? 'cwsn' : null,
                            ]));
                            $classGroupLabels = ['normal' => 'Normal students', 'cwsn' => 'CWSN students'];
                        @endphp
                        <div class="class-bars" id="classPerformanceChart" role="group" aria-label="Health and fitness result rates by class" data-groups="{{ implode(',', $classPerformanceGroups) }}" data-averages="{{ json_encode((object) $classPerformanceComparison['averages']) }}" data-previous-term="{{ $classPerformanceComparison['previous_term'] }}" data-current-term="{{ $classPerformanceComparison['current_term'] }}">
                            <div class="class-bars-axis" aria-hidden="true">
                                <span></span>
                                <div class="class-bars-ticks">
                                    @foreach ([0, 25, 50, 75, 100] as $tickValue)
                                    <span style="left: {{ $tickValue }}%">{{ $tickValue }}%</span>
                                    @endforeach
                                </div>
                                <span>Rate · change</span>
                            </div>
                            <div class="class-bars-body">
                                @foreach ($classPerformanceRows as $classIndex => $class)
                                <div class="class-bars-row" data-class-index="{{ $classIndex }}">
                                    <div class="class-bars-label"><span class="class-bars-rank" hidden></span><span>{{ $class['name'] }}</span></div>
                                    <div class="class-bars-plot">
                                        <i class="class-bars-average class-bars-average--normal" data-average-group="normal" hidden></i>
                                        <i class="class-bars-average class-bars-average--cwsn" data-average-group="cwsn" hidden></i>
                                        @foreach ($classPerformanceGroups as $group)
                                        @php
                                            $groupData = $class['groups'][$group] ?? [];
                                            $initialValue = $groupData['fitness'] ?? null;
                                        @endphp
                                        <div class="class-performance-series class-bars-track" data-group="{{ $group }}" data-class-name="{{ $class['name'] }}">
                                            <i class="class-performance-bar class-bars-bar class-bars-bar--{{ $group }}" style="width: {{ $initialValue ?? 0 }}%" role="img" tabindex="0" aria-describedby="classPerformanceTooltip" aria-label="{{ $class['name'] }}, {{ $classGroupLabels[$group] }}, Fitness results at L5–L7 {{ $initialValue === null ? 'no results' : number_format($initialValue, 1).'%' }}" data-health="{{ $groupData['health'] ?? '' }}" data-fitness="{{ $groupData['fitness'] ?? '' }}" data-health-level="{{ $groupData['health_level'] ?? '—' }}" data-fitness-level="{{ $groupData['fitness_level'] ?? '—' }}" data-health-counts="{{ json_encode((object) ($groupData['health_counts'] ?? [])) }}" data-fitness-counts="{{ json_encode((object) ($groupData['fitness_counts'] ?? [])) }}" data-health-students="{{ $groupData['health_students'] ?? 0 }}" data-fitness-students="{{ $groupData['fitness_students'] ?? 0 }}" data-healthy-students="{{ $groupData['healthy_students'] ?? 0 }}" data-fit-students="{{ $groupData['fit_students'] ?? 0 }}" data-fitness-tests="{{ json_encode((object) ($groupData['fitness_tests'] ?? [])) }}" data-healthy-students-change="{{ $groupData['healthy_students_change'] ?? '' }}" data-fit-students-change="{{ $groupData['fit_students_change'] ?? '' }}" data-enrolled-students="{{ $groupData['enrolled_students'] ?? 0 }}" data-tested-students="{{ $groupData['tested_students'] ?? 0 }}" data-complete-students="{{ $groupData['complete_students'] ?? 0 }}" data-required-tests="{{ $groupData['required_fitness_tests'] ?? '' }}" data-health-change="{{ $groupData['health_change'] ?? '' }}" data-fitness-change="{{ $groupData['fitness_change'] ?? '' }}"></i>
                                        </div>
                                        @endforeach
                                    </div>
                                    <div class="class-bars-values">
                                        @foreach ($classPerformanceGroups as $group)
                                        @php
                                            $initialValue = $class['groups'][$group]['fitness'] ?? null;
                                        @endphp
                                        <div class="class-bars-value" data-group="{{ $group }}">
                                            @if (count($classPerformanceGroups) > 1)
                                            <span class="class-bars-group" aria-hidden="true">{{ $group === 'normal' ? 'N' : 'C' }}</span>
                                            @endif
                                            <b class="class-performance-level">{{ $initialValue === null ? 'No results' : number_format($initialValue, 1).'%' }}</b>
                                            <span class="class-performance-change"></span>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        <p class="class-bars-note" id="classPerformanceSmallNote" hidden></p>

                        @if (empty($classPerformanceRows))
                        <div class="panel-insight">
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span>No class-level health or fitness results are available for this academic year.</span>
                        </div>
                        @endif


                        <div class="panel-insight">
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span>Dashed lines show the school average. Faded bars have too few students (under 10, or 3 for CWSN) and aren't ranked. In <b>Students</b> mode, only students who completed their required tests are counted. Hover a bar for details.</span>
                        </div>
                        </div>
                        <section class="class-performance-view class-performance-view--top top-classes" aria-labelledby="topClassesTitle">
                            <div class="top-classes-heading">
                                <h3 id="topClassesTitle">Top classes in the school</h3>
                                <p>Ranked by healthy BMI results and by fitness results at L5–L7</p>
                            </div>
                            <div class="top-classes-indicator" data-top-indicator="health">
                                <h4>Health</h4>
                                <ol class="top-classes-podium" id="topClassesHealthPodium" aria-label="Top three classes in health"></ol>
                                <p class="top-classes-empty" data-top-empty hidden>No class has enough health results to rank yet.</p>
                            </div>
                            <div class="top-classes-indicator" data-top-indicator="fitness">
                                <h4>Fitness</h4>
                                <ol class="top-classes-podium" id="topClassesFitnessPodium" aria-label="Top three classes in fitness"></ol>
                                <p class="top-classes-empty" data-top-empty hidden>No class has enough fitness results to rank yet.</p>
                            </div>
                            <button class="top-classes-more" id="topClassesMore" type="button" hidden aria-expanded="false" aria-controls="topClassesTable">View all classes</button>
                            <div class="top-classes-table-wrap" id="topClassesTable" hidden>
                                <table class="top-classes-table">
                                    <caption class="visually-hidden">Health and fitness rank of every class</caption>
                                    <thead>
                                        <tr>
                                            <th scope="col">Class</th>
                                            <th scope="col">Health</th>
                                            <th scope="col">Rank</th>
                                            <th scope="col">Fitness</th>
                                            <th scope="col">Rank</th>
                                        </tr>
                                    </thead>
                                    <tbody id="topClassesTableBody"></tbody>
                                </table>
                            </div>
                            <p class="top-classes-note" id="topClassesNote" hidden></p>
                        </section>
                        </div>
                    </article>

                    @endif
                </section>
                @endif

                @php
                    $classDetailGroups = array_values(array_filter(
                        array_keys($dashboardData['class_details']['groups'] ?? []),
                        fn (string $group): bool => ($group === 'normal' && $showNormalSections) || ($group === 'cwsn' && $showCwsnSections)
                    ));
                @endphp
                @if ($showAllDashboardSections && $hasChart('class_performance') && $classDetailGroups !== [])
                <section class="dashboard-grid dashboard-grid--single class-detail-section" aria-label="Class detail">
                    <article class="panel class-detail-panel" id="classDetail" data-class-detail data-groups="{{ implode(',', $classDetailGroups) }}">
                        <div class="panel-heading class-performance-heading">
                            <div>
                                <span class="panel-kicker">CLASS PERFORMANCE</span>
                                <h2>Class detail</h2>
                                <p>Fitness levels, BMI categories and toppers of one class</p>
                            </div>
                            <div class="class-detail-filters">
                                <div class="class-detail-filter">
                                    <span id="classDetailGenderLabel">Gender</span>
                                    <div class="class-detail-segmented" role="group" aria-labelledby="classDetailGenderLabel">
                                        <button type="button" data-class-detail-gender="all" aria-pressed="true">All</button>
                                        <button type="button" data-class-detail-gender="boys" aria-pressed="false">Boys</button>
                                        <button type="button" data-class-detail-gender="girls" aria-pressed="false">Girls</button>
                                    </div>
                                </div>
                                @if (count($classDetailGroups) > 1)
                                <div class="class-detail-filter">
                                    <span id="classDetailGroupLabel">Student group</span>
                                    <div class="class-detail-segmented" role="group" aria-labelledby="classDetailGroupLabel">
                                        @foreach ($classDetailGroups as $group)
                                        <button type="button" data-class-detail-group="{{ $group }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $group === 'cwsn' ? 'CWSN' : 'Normal' }}</button>
                                        @endforeach
                                    </div>
                                </div>
                                @endif
                            </div>
                        </div>
                        <div class="class-detail-tabs" role="tablist" aria-label="Classes" data-class-detail-tabs></div>
                        <div class="class-detail-body" id="classDetailBody" role="tabpanel" aria-live="polite">
                            <div class="class-detail-stats">
                                <div class="class-detail-stat"><span>Students tested</span><strong data-class-detail-stat="students">–</strong><small data-class-detail-note="students"></small></div>
                                <div class="class-detail-stat"><span data-class-detail-label="fit">Fit (L5–L7)</span><strong data-class-detail-stat="fit">–</strong><small data-class-detail-note="fit"></small></div>
                                <div class="class-detail-stat"><span>Healthy BMI</span><strong data-class-detail-stat="healthy">–</strong><small data-class-detail-note="healthy"></small></div>
                                <div class="class-detail-stat"><span>Compared with school</span><strong data-class-detail-stat="gap">–</strong><small data-class-detail-note="gap"></small></div>
                            </div>
                            <div class="class-detail-grid">
                                <section class="class-detail-card" aria-labelledby="classDetailLevelsTitle">
                                    <div class="class-detail-card-title"><h3 id="classDetailLevelsTitle">Fitness levels</h3><p>Each student is placed at the middle level of their fitness results</p></div>
                                    <div class="class-detail-donut-wrap">
                                        <svg class="class-detail-donut" viewBox="0 0 42 42" role="img" data-class-detail-donut>
                                            <circle class="class-detail-donut-track" cx="21" cy="21" r="15.915"></circle>
                                            <g data-class-detail-slices></g>
                                            <text class="class-detail-donut-total" x="21" y="21" data-class-detail-donut-total>–</text>
                                            <text class="class-detail-donut-caption" x="21" y="26" data-class-detail-donut-caption>at L5–L7</text>
                                        </svg>
                                        <ul class="class-detail-legend" data-class-detail-legend></ul>
                                    </div>
                                </section>
                                <section class="class-detail-card" aria-labelledby="classDetailBmiTitle">
                                    <div class="class-detail-card-title"><h3 id="classDetailBmiTitle">BMI categories</h3><p>Share of students in each category</p></div>
                                    <div class="class-detail-bmi-chart">
                                        <div class="class-detail-bmi-axis" data-class-detail-bmi-axis aria-hidden="true"></div>
                                        <div class="class-detail-bmi-plot">
                                            <div class="class-detail-bmi-gridlines" data-class-detail-bmi-gridlines aria-hidden="true"></div>
                                            <div class="class-detail-bmi-bars" data-class-detail-bmi></div>
                                        </div>
                                        <span class="class-detail-bmi-axis-title" aria-hidden="true">Students</span>
                                        <div class="class-detail-bmi-labels" data-class-detail-bmi-labels aria-hidden="true"></div>
                                    </div>
                                </section>
                                <section class="class-detail-card" aria-labelledby="classDetailToppersTitle">
                                    <div class="class-detail-card-title"><h3 id="classDetailToppersTitle">Toppers</h3><p data-class-detail-toppers-note>Top students by fitness level in this class</p></div>
                                    <ol class="class-detail-toppers" data-class-detail-toppers></ol>
                                    <p class="class-detail-empty" data-class-detail-toppers-empty hidden></p>
                                </section>
                            </div>
                        </div>
                        <div class="panel-insight">
                            <span class="insight-check" aria-hidden="true">i</span>
                            {{-- CLASS TOPPERS BY PERCENTILE (21-12-2026): toppers note now explains the percentile ranking --}}
                            <span>CWSN students in Classes 5 and above are placed in fitness zones (HFZ, AFZ or NI) instead of levels. Toppers are ranked by average fitness percentile over all their class's tests; CWSN toppers need at least {{ $dashboardData['class_details']['minimum_results'] ?? 3 }} fitness results.</span>
                        </div>
                    </article>
                </section>
                @endif

                {{-- TOP PERFORMERS (added 21-12-2026): the school's best boys and girls by average fitness percentile.
                     Data: AnalyticsDashboardDataService::topPerformers(); percentiles: FitnessPercentileCalculator.
                     CWSN students are not ranked here, as their tests have no percentile cut-offs. --}}
                @php
                    $topPerformers = $dashboardData['top_performers'] ?? null;
                    $topPerformerGroups = array_filter(
                        $topPerformers['groups'] ?? [],
                        fn (array $group): bool => collect($group['terms'])->flatMap(fn (array $genders): array => $genders)->sum('ranked') > 0
                    );
                    // TOP PERFORMERS (21-12-2026): the Junior/Senior filter is offered only when both have ranked students;
                    // otherwise "All classes" already shows everyone.
                    if (count(array_diff_key($topPerformerGroups, ['all' => true])) < 2) {
                        $topPerformerGroups = array_intersect_key($topPerformerGroups, ['all' => true]);
                    }
                    $topPerformerTerms = $topPerformers['terms'] ?? [];
                    $firstTopPerformerGroup = array_key_first($topPerformerGroups);
                @endphp
                {{-- GETTING STARTED (21-12-2026): hidden for a new school, which can't have ranked students yet --}}
                @if ($showNormalSections && $topPerformers !== null && ($gettingStarted ?? null) === null && ($showAllDashboardSections || $activeSection === 'toppers'))
                <section class="panel toppers-panel" id="toppers" aria-labelledby="toppersTitle" data-toppers>
                    <div class="panel-heading toppers-heading">
                        <div>
                            <span class="panel-kicker">STUDENT TOPPERS</span>
                            <h2 id="toppersTitle">Top performers of the school</h2>
                            <p>Ranked by average percentile across the class's fitness tests. Each percentile compares the student with children of the same age and gender.</p>
                        </div>
                        @if ($topPerformerGroups !== [])
                        {{-- TOP PERFORMERS (21-12-2026): same drop-downs as Class performance, label above each --}}
                        <div class="performance-filters toppers-filters">
                            @if (count($topPerformerGroups) > 1)
                            <label class="performance-filter" for="toppersGroupSelect">
                                <span>Classes</span>
                                <select id="toppersGroupSelect" data-toppers-group>
                                    @foreach ($topPerformerGroups as $groupKey => $group)
                                    <option value="{{ $groupKey }}" @selected($groupKey === $firstTopPerformerGroup)>{{ $group['label'] }}</option>
                                    @endforeach
                                </select>
                            </label>
                            @endif
                            @if (count($topPerformerTerms) > 1)
                            <label class="performance-filter" for="toppersTermSelect">
                                <span>Term</span>
                                <select id="toppersTermSelect" data-toppers-term>
                                    @foreach ($topPerformerTerms as $term)
                                    <option value="{{ $term['key'] }}">{{ $term['label'] }}</option>
                                    @endforeach
                                </select>
                            </label>
                            @endif
                        </div>
                        @endif
                    </div>

                    @if ($topPerformerGroups === [])
                    <p class="toppers-empty">No student has a result for every fitness test of their class yet. Students appear here once all their class's tests are recorded.</p>
                    @endif

                    @foreach ($topPerformerGroups as $groupKey => $group)
                    @foreach ($group['terms'] as $termKey => $genders)
                    <div class="toppers-view" data-toppers-view data-group="{{ $groupKey }}" data-term="{{ $termKey }}" @if ($groupKey !== $firstTopPerformerGroup || $termKey !== 'all') hidden @endif>
                        <div class="toppers-grid">
                            @foreach (['boys' => 'Boys', 'girls' => 'Girls'] as $gender => $genderLabel)
                            @php $list = $genders[$gender] ?? ['ranked' => 0, 'students' => []]; @endphp
                            <div class="toppers-list">
                                <div class="toppers-list-head">
                                    <h3><span class="toppers-dot toppers-dot--{{ $gender }}" aria-hidden="true"></span>{{ $genderLabel }}</h3>
                                    @if ($list['ranked'] > 0)
                                    <span>Top {{ count($list['students']) }} of {{ number_format($list['ranked']) }} ranked</span>
                                    @endif
                                </div>
                                @if ($list['students'] === [])
                                <p class="toppers-empty">No {{ strtolower($genderLabel) }} have a result for all {{ $groupKey === 'all' ? 'their class\'s' : count($group['tests']) }} tests yet.</p>
                                @else
                                <div class="toppers-table-wrap">
                                    <table class="toppers-table">
                                        <caption class="visually-hidden">Top {{ strtolower($genderLabel) }} in {{ $group['label'] }} by average percentile</caption>
                                        <thead>
                                            <tr>
                                                <th scope="col" class="toppers-col-rank">Rank</th>
                                                <th scope="col">Student</th>
                                                <th scope="col">Class</th>
                                                <th scope="col">Age</th>
                                                <th scope="col">Avg percentile</th>
                                                <th scope="col" class="toppers-col-level">Level</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($list['students'] as $student)
                                            <tr @class(['is-first' => $student['rank'] === 1])>
                                                <td class="toppers-col-rank"><span class="toppers-rank toppers-rank--{{ min($student['rank'], 4) }}" aria-label="Rank {{ $student['rank'] }}">{{ $student['rank'] }}</span></td>
                                                <th scope="row">
                                                    {{-- Click (or Enter) on the name shows the student's percentile for each test --}}
                                                    <details class="toppers-details">
                                                        <summary>{{ $student['name'] }}</summary>
                                                        <table class="toppers-breakdown">
                                                            <caption class="visually-hidden">{{ $student['name'] }}: percentile for each test</caption>
                                                            <thead><tr><th scope="col">Test</th><th scope="col">Score</th><th scope="col">Level</th><th scope="col">Percentile</th></tr></thead>
                                                            <tbody>
                                                                @foreach ($student['tests'] as $test)
                                                                <tr><th scope="row">{{ $test['name'] }}</th><td>{{ $test['score'] }}</td><td>{{ $test['level'] }}</td><td>{{ number_format($test['percentile'], 1) }}</td></tr>
                                                                @endforeach
                                                            </tbody>
                                                            <tfoot><tr><th scope="row">Average</th><td></td><td></td><td>{{ number_format($student['percentile'], 1) }}</td></tr></tfoot>
                                                        </table>
                                                    </details>
                                                </th>
                                                <td><span class="toppers-class">{{ $student['class_name'] }}</span></td>
                                                <td class="toppers-age">{{ $student['age'] ?? '–' }}</td>
                                                <td>
                                                    <div class="toppers-score">
                                                        <strong>{{ number_format($student['percentile'], 1) }}</strong>
                                                        <span class="toppers-bar" role="presentation"><span style="width: {{ $student['percentile'] }}%"></span></span>
                                                    </div>
                                                </td>
                                                <td class="toppers-col-level"><span class="toppers-level">{{ $student['level'] }}</span></td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                @endif
                            </div>
                            @endforeach
                        </div>
                        {{-- TOP PERFORMERS (21-12-2026): what the lists mean, written from the data of this class range and term --}}
                        @php
                            $leaders = [];

                            foreach (['boys' => ['boy', 'his', 'boys'], 'girls' => ['girl', 'her', 'girls']] as $gender => [$singular, $pronoun, $plural]) {
                                $genderStudents = $genders[$gender]['students'] ?? [];

                                if ($genderStudents !== []) {
                                    $leaders[] = [
                                        'student' => $genderStudents[0],
                                        'joint' => ($genderStudents[1]['rank'] ?? null) === 1,
                                        'singular' => $singular,
                                        'pronoun' => $pronoun,
                                        'plural' => $plural,
                                    ];
                                }
                            }
                        @endphp
                        @if ($leaders !== [])
                        <div class="panel-insight graph-interpretation toppers-interpretation">
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span>
                                @foreach ($leaders as $leader)
                                <strong>{{ $leader['student']['name'] }}</strong> ({{ $leader['student']['class_name'] }}) {{ $leader['joint'] ? 'jointly tops' : 'tops' }} the {{ $leader['plural'] }} at <strong>{{ number_format($leader['student']['percentile'], 1) }}</strong>, ahead of about {{ number_format($leader['student']['percentile']) }}% of {{ $leader['plural'] }} {{ $leader['pronoun'] }} age.
                                @endforeach
                            </span>
                        </div>
                        @endif
                    </div>
                    @endforeach
                    @endforeach
                </section>
                <script>
                    // TOP PERFORMERS (added 21-12-2026): the class and term drop-downs show one list at a time.
                    (function () {
                        const panel = document.querySelector('[data-toppers]');

                        if (! panel) {
                            return;
                        }

                        const groupSelect = panel.querySelector('[data-toppers-group]');
                        const termSelect = panel.querySelector('[data-toppers-term]');
                        const firstGroup = panel.querySelector('[data-toppers-view]')?.dataset.group ?? '';

                        const show = function () {
                            const group = groupSelect ? groupSelect.value : firstGroup;
                            const term = termSelect ? termSelect.value : 'all';

                            panel.querySelectorAll('[data-toppers-view]').forEach(function (view) {
                                view.hidden = view.dataset.group !== group || view.dataset.term !== term;
                            });
                        };

                        groupSelect?.addEventListener('change', show);
                        termSelect?.addEventListener('change', show);
                    })();
                </script>
                @endif

                {{-- CONSISTENT PERFORMERS (added 21-12-2026): students who stayed strong in each compared term, ranked by their
                     lowest term average percentile. Data: AnalyticsDashboardDataService::consistentPerformers().
                     COMBINED LIST (22-12-2026): one scrolling table per Terms option with every ranked student, boys and girls
                     together; the Classes and Gender drop-downs hide rows and switch each row to its rank for that filter.
                     Shown with Top performers (same page); CWSN students are not ranked, as their tests have no percentile cut-offs. --}}
                @php
                    $consistentPerformers = $dashboardData['consistent_performers'] ?? null;
                    $consistentWindows = $consistentPerformers['windows'] ?? [];
                    $consistentGroups = $consistentPerformers['groups'] ?? [];
                    $consistentLists = $consistentPerformers['lists'] ?? [];
                    $consistentHasStudents = (bool) ($consistentPerformers['ranked'] ?? false);
                    // ALL TERMS (22-12-2026): open on the service's default option ("All terms", or the longest one that ranks students)
                    $firstConsistentWindow = $consistentPerformers['default_window'] ?? ($consistentWindows[0]['key'] ?? null);
                    $consistentWindowTerms = array_column($consistentWindows, 'terms', 'key');
                    $consistentRingLength = 2 * M_PI * 15;
                    $consistentGenders = ['all' => 'All students', 'boys' => 'Boys', 'girls' => 'Girls'];
                    // Words for each Gender filter: [one, many]
                    $consistentNouns = ['all' => ['student', 'students'], 'boys' => ['boy', 'boys'], 'girls' => ['girl', 'girls']];
                @endphp
                {{-- GETTING STARTED (21-12-2026): hidden for a new school, as for Top performers --}}
                @if ($showNormalSections && $consistentPerformers !== null && ($gettingStarted ?? null) === null && ($showAllDashboardSections || $activeSection === 'toppers'))
                <section class="panel toppers-panel consistent-panel" id="consistent" aria-labelledby="consistentTitle" data-consistent data-gender-filter="all">
                    <div class="panel-heading toppers-heading">
                        <div>
                            <span class="panel-kicker">STUDENT CONSISTENCY</span>
                            <h2 id="consistentTitle">Consistent performers</h2>
                            <p>Students who stayed strong in every term, including last year's terms after promotion. Ranked by their lowest term percentile, so one good term isn't enough.</p>
                        </div>
                        @if ($consistentHasStudents)
                        <div class="performance-filters toppers-filters">
                            @if (count($consistentGroups) > 1)
                            <label class="performance-filter" for="consistentGroupSelect">
                                <span>Classes</span>
                                <select id="consistentGroupSelect" data-consistent-group>
                                    @foreach ($consistentGroups as $groupKey => $groupLabel)
                                    <option value="{{ $groupKey }}" @selected($groupKey === 'all')>{{ $groupLabel }}</option>
                                    @endforeach
                                </select>
                            </label>
                            @endif
                            @if (count($consistentWindows) > 1)
                            <label class="performance-filter" for="consistentWindowSelect">
                                <span>Terms</span>
                                <select id="consistentWindowSelect" data-consistent-window>
                                    @foreach ($consistentWindows as $window)
                                    <option value="{{ $window['key'] }}" @selected($window['key'] === $firstConsistentWindow)>{{ $window['label'] }}</option>
                                    @endforeach
                                </select>
                            </label>
                            @endif
                            {{-- COMBINED LIST (22-12-2026): Gender filter; "All students" ranks boys and girls together --}}
                            <label class="performance-filter" for="consistentGenderSelect">
                                <span>Gender</span>
                                <select id="consistentGenderSelect" data-consistent-gender>
                                    @foreach ($consistentGenders as $genderKey => $genderLabel)
                                    <option value="{{ $genderKey }}" @selected($genderKey === 'all')>{{ $genderLabel }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                        @endif
                    </div>

                    @if (! $consistentHasStudents)
                    <p class="toppers-empty">No student has results for all their class's fitness tests in two or more terms yet. Students appear here once they are tested in at least two terms.</p>
                    @else
                    @foreach ($consistentWindows as $window)
                    @php
                        $windowKey = (string) $window['key'];
                        $windowTerms = $consistentWindowTerms[$window['key']] ?? [];
                        $windowList = $consistentLists[$window['key']] ?? ['counts' => [], 'students' => []];
                        $termsText = count($windowTerms) === 2 ? 'both terms' : 'all '.count($windowTerms).' terms';
                        $allCount = $windowList['counts']['all-all'] ?? 0;
                    @endphp
                    <div class="toppers-view consistent-view" data-consistent-view data-window="{{ $windowKey }}" @if ($windowKey !== (string) $firstConsistentWindow) hidden @endif>
                        {{-- REMOVED COUNT LINE (22-12-2026): "N students ranked · tested in both terms" is no longer shown; the
                             counts stay on data-counts, as the script still needs them for the empty note. --}}
                        <span hidden data-consistent-count data-counts="{{ json_encode($windowList['counts']) }}"></span>
                        <p class="toppers-empty" data-consistent-empty @if ($allCount > 0) hidden @endif>No students have results for all their class's fitness tests in each of these terms yet.</p>
                        @if ($windowList['students'] !== [])
                        <div class="toppers-table-wrap consistent-scroll" data-consistent-table>
                            <table class="toppers-table consistent-table">
                                <caption class="visually-hidden">Most consistent students, {{ implode(' and ', $windowTerms) }}</caption>
                                <thead>
                                    <tr>
                                        <th scope="col" class="toppers-col-rank">Rank</th>
                                        <th scope="col">Student</th>
                                        <th scope="col" class="consistent-col-class">Class</th>
                                        <th scope="col" class="consistent-col-gender">Gender</th>
                                        <th scope="col" class="consistent-col-age">Age</th>
                                        @foreach ($windowTerms as $termLabel)
                                        <th scope="col">{{ $termLabel }}</th>
                                        @endforeach
                                        <th scope="col" class="consistent-col-change">Change</th>
                                        <th scope="col" class="consistent-col-lowest">Lowest term</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($windowList['students'] as $student)
                                    <tr @class(['is-first' => $student['rank'] === 1]) data-consistent-row data-group="{{ $student['group'] }}" data-gender="{{ $student['gender'] }}" data-ranks="{{ json_encode($student['ranks']) }}">
                                        <td class="toppers-col-rank"><span class="toppers-rank toppers-rank--{{ min($student['rank'], 4) }}" aria-label="Rank {{ $student['rank'] }}" data-consistent-rank>{{ $student['rank'] }}</span></td>
                                        <th scope="row" class="consistent-name">
                                            {{ $student['name'] }}
                                            {{-- MOBILE (22-12-2026): on phones the Class column is hidden and the class shows here instead --}}
                                            <small class="consistent-name-class">{{ $student['class_name'] }}</small>
                                            {{-- CROSS-YEAR (21-12-2026): moved from Class 3 to Class 4 within these terms, so the terms used different tests --}}
                                            @if ($student['tests_changed'] ?? false)
                                            <br><small title="Classes 1–3 take plate tapping and flamingo balance; Classes 4–12 take five other tests. Each percentile is still compared with children of the same age and gender.">Different tests after moving to Class 4</small>
                                            @endif
                                        </th>
                                        <td class="consistent-col-class"><span class="toppers-class">{{ $student['class_name'] }}</span></td>
                                        <td class="consistent-col-gender"><span class="consistent-gender consistent-gender--{{ $student['gender'] }}">{{ $student['gender'] === 'boys' ? 'Boy' : 'Girl' }}</span></td>
                                        <td class="toppers-age consistent-col-age">{{ $student['age'] ?? '–' }}</td>
                                        @foreach ($student['terms'] as $termIndex => $termPercentile)
                                        <td>
                                            {{-- A ring per term, filled to the term's average percentile; hover shows the class the
                                                 student was in for that term (CROSS-YEAR, 21-12-2026) --}}
                                            <span class="consistent-term" title="{{ $student['term_classes'][$termIndex] ?? $student['class_name'] }} · {{ $windowTerms[$termIndex] ?? '' }}: {{ number_format($termPercentile, 1) }}">
                                                <svg class="consistent-ring" viewBox="0 0 36 36" aria-hidden="true">
                                                    <circle class="consistent-ring-track" cx="18" cy="18" r="15"></circle>
                                                    <circle class="consistent-ring-fill" cx="18" cy="18" r="15" stroke-dasharray="{{ round($termPercentile / 100 * $consistentRingLength, 1) }} {{ round($consistentRingLength, 1) }}" transform="rotate(-90 18 18)"></circle>
                                                </svg>
                                                <strong>{{ number_format($termPercentile, 1) }}</strong>
                                            </span>
                                        </td>
                                        @endforeach
                                        <td class="consistent-col-change">
                                            @if ($student['change'] > 0)
                                            <span class="consistent-change consistent-change--up"><span aria-hidden="true">▲</span> +{{ number_format($student['change'], 1) }}</span>
                                            @elseif ($student['change'] < 0)
                                            <span class="consistent-change consistent-change--down"><span aria-hidden="true">▼</span> {{ number_format($student['change'], 1) }}</span>
                                            @else
                                            <span class="consistent-change">No change</span>
                                            @endif
                                        </td>
                                        <td class="consistent-col-lowest"><span class="consistent-lowest" title="Level {{ $student['level'] }}">{{ number_format($student['lowest'], 1) }}</span></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @endif
                        {{-- What the list means, one sentence per Classes x Gender filter; the script shows the one for the current filters --}}
                        @foreach (array_keys($windowList['counts']) as $filterKey)
                        @php
                            [$filterGroup, $filterGender] = explode('-', $filterKey);
                            $leaders = array_values(array_filter($windowList['students'], fn (array $listed): bool => ($listed['ranks'][$filterKey] ?? null) === 1));
                            $leader = $leaders[0] ?? null;
                        @endphp
                        @if ($leader !== null)
                        <div class="panel-insight graph-interpretation toppers-interpretation" data-consistent-insight="{{ $filterKey }}" @if ($filterKey !== 'all-all') hidden @endif>
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span>
                                {{-- SIMPLE INTERPRETATION (changed 21-12-2026): plain words, no "percentile" --}}
                                @php
                                    [$noun, $nouns] = $consistentNouns[$filterGender];
                                    $leaderChange = $leader['change'];
                                @endphp
                                <strong>{{ $leader['name'] }}</strong> ({{ $leader['class_name'] }}) is {{ count($leaders) > 1 ? 'one of the most consistent '.$nouns : 'the most consistent '.$noun }}. {{ $leader['gender'] === 'boys' ? 'His' : 'Her' }} score never went below <strong>{{ number_format($leader['lowest'], 1) }}</strong> in {{ $termsText }}{{ $leaderChange > 0 ? ', and it went up by '.number_format($leaderChange, 1).'.' : ($leaderChange < 0 ? ', even though it dropped by '.number_format(abs($leaderChange), 1).' in the latest term.' : ', and it stayed the same.') }}
                                Consistent performers do well every term, not just once. The higher the lowest score, the steadier the student.
                            </span>
                        </div>
                        @endif
                        @endforeach
                    </div>
                    @endforeach
                    @endif
                </section>
                <script>
                    // CONSISTENT PERFORMERS (added 21-12-2026; COMBINED LIST 22-12-2026): the Terms drop-down shows one table; the
                    // Classes and Gender drop-downs hide rows and give each row its rank for that filter (from data-ranks).
                    (function () {
                        const panel = document.querySelector('[data-consistent]');

                        if (! panel) {
                            return;
                        }

                        const groupSelect = panel.querySelector('[data-consistent-group]');
                        const windowSelect = panel.querySelector('[data-consistent-window]');
                        const genderSelect = panel.querySelector('[data-consistent-gender]');
                        const words = { all: ['student', 'students'], boys: ['boy', 'boys'], girls: ['girl', 'girls'] };

                        const show = function () {
                            const group = groupSelect ? groupSelect.value : 'all';
                            const gender = genderSelect ? genderSelect.value : 'all';
                            const filterKey = group + '-' + gender;
                            const firstView = panel.querySelector('[data-consistent-view]');
                            const termWindow = windowSelect ? windowSelect.value : (firstView?.dataset.window ?? '');

                            // The Gender column is left out when one gender is shown: every row would say the same.
                            panel.dataset.genderFilter = gender;

                            panel.querySelectorAll('[data-consistent-view]').forEach(function (view) {
                                view.hidden = view.dataset.window !== termWindow;

                                if (view.hidden) {
                                    return;
                                }

                                view.querySelectorAll('[data-consistent-row]').forEach(function (row) {
                                    const rank = JSON.parse(row.dataset.ranks || '{}')[filterKey];
                                    const rankBadge = row.querySelector('[data-consistent-rank]');

                                    row.hidden = rank === undefined;
                                    row.classList.toggle('is-first', rank === 1);

                                    if (rank !== undefined && rankBadge) {
                                        rankBadge.textContent = rank;
                                        rankBadge.className = 'toppers-rank toppers-rank--' + Math.min(rank, 4);
                                        rankBadge.setAttribute('aria-label', 'Rank ' + rank);
                                    }
                                });

                                const countLine = view.querySelector('[data-consistent-count]');
                                const count = JSON.parse(countLine?.dataset.counts || '{}')[filterKey] || 0;

                                const emptyNote = view.querySelector('[data-consistent-empty]');

                                if (emptyNote) {
                                    emptyNote.hidden = count > 0;
                                    emptyNote.textContent = 'No ' + words[gender][1] + " have results for all their class's fitness tests in each of these terms yet.";
                                }

                                const table = view.querySelector('[data-consistent-table]');

                                if (table) {
                                    table.hidden = count === 0;
                                    table.scrollTop = 0;
                                }

                                view.querySelectorAll('[data-consistent-insight]').forEach(function (insight) {
                                    insight.hidden = insight.dataset.consistentInsight !== filterKey;
                                });
                            });
                        };

                        groupSelect?.addEventListener('change', show);
                        windowSelect?.addEventListener('change', show);
                        genderSelect?.addEventListener('change', show);
                    })();
                </script>
                @endif

                @if ($showAllDashboardSections || $activeSection === 'geography')
                <section class="dashboard-grid dashboard-grid--single geo-map-section" id="geography" aria-label="State health and fitness map">
                    <article class="panel geo-map-panel" id="geoMap" @if ($stateMap['available'] ?? false) data-geo-indicator="health" @endif>
                        <div class="panel-heading">
                            <div>
                                <span class="panel-kicker">GEOGRAPHIC VIEW</span>
                                <h2>State health &amp; fitness map</h2>
                                <p id="geoMapSubtitle">Healthy BMI results by state, across CISCE and GoForFit schools</p>
                            </div>
                            <div class="geo-map-controls">
                                @if ($stateMap['available'] ?? false)
                                <div class="geo-map-toggle" role="group" aria-label="Indicator shown on the map">
                                    <button type="button" data-geo-indicator="health" aria-pressed="true">Health</button>
                                    <button type="button" data-geo-indicator="fitness" aria-pressed="false">Fitness</button>
                                </div>
                                @endif
                                <span class="map-period">{{ $selectedAcademicYear ?? '' }}</span>
                            </div>
                        </div>
                        @if ($stateMap['available'] ?? false)
                        <div class="geo-map-layout">
                            <figure class="geo-map-figure">
                                <div class="geo-map-canvas" id="geoMapCanvas" aria-hidden="true"></div>
                                <div class="geo-map-tooltip" id="geoMapTooltip" hidden></div>
                                <figcaption>
                                    <ul class="geo-map-legend" id="geoMapLegend" aria-label="Map colour key"></ul>
                                </figcaption>
                            </figure>
                            <div class="geo-map-side">
                                <div class="geo-map-summary" id="geoMapSummary" aria-live="polite"></div>
                                <div class="geo-map-list-wrap">
                                    <ol class="geo-map-list" id="geoMapList"></ol>
                                </div>
                                <p class="geo-map-note" id="geoMapNote"></p>
                                <div class="geo-map-tooltip geo-map-school-tooltip" id="geoMapSchoolTooltip" aria-hidden="true" hidden></div>
                            </div>
                        </div>
                        
                        <p class="geo-map-updated">
                            Built nightly from {{ number_format($stateMap['sources']['cisce'] ?? 0) }} CISCE and {{ number_format($stateMap['sources']['goforfit'] ?? 0) }} GoForFit schools.
                            A state needs {{ $stateMap['minimum_schools'] }} schools and {{ $stateMap['minimum_results'] }} results to be coloured on the map; districts are rated whatever their size.
                            @if ($stateMap['updated_at'])
                            Updated {{ $stateMap['updated_at'] }}.
                            @endif
                        </p>
                        @else
                        <div class="panel-insight">
                            <span class="insight-check" aria-hidden="true">i</span>
                            <span>State data is built nightly; it is not available yet for {{ $selectedAcademicYear ?? 'this academic year' }}.</span>
                        </div>
                        @endif
                    </article>
                </section>
                @endif

                @if ($activityPage === 'overview')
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

                @if (in_array($activityPage, ['overview', 'classes', 'trainers', 'recent'], true))
                @php
                    $shownTrainers = $activityPage === 'overview' ? array_slice($activityTrainers, 0, 10) : $activityTrainers;
                    $shownActivities = $activityPage === 'overview' ? array_slice($latestActivities, 0, 5) : $latestActivities;
                @endphp
                <section class="school-details-section" aria-label="School activity details">
                    @if (in_array($activityPage, ['overview', 'classes'], true))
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
                    @endif

                    @if (in_array($activityPage, ['overview', 'trainers', 'recent'], true))
                    <div class="school-details-grid{{ $activityPage === 'overview' ? '' : ' school-details-grid--single' }}">
                        @if (in_array($activityPage, ['overview', 'trainers'], true))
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
                                        @forelse ($shownTrainers as $trainer)
                                        <tr><td>{{ $trainer['name'] }}</td><td>{{ number_format($trainer['sessions']) }}</td><td>{{ number_format($trainer['days_active']) }}</td></tr>
                                        @empty
                                        <tr><td colspan="3">No trainers have reported sessions for this academic year.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </article>
                        @endif

                        @if (in_array($activityPage, ['overview', 'recent'], true))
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
                                        @forelse ($shownActivities as $activity)
                                        <tr><td>{{ filled($activity['date']) ? \Carbon\Carbon::parse($activity['date'])->format('d M Y') : '—' }}</td><td>{{ $activity['activity'] }}</td><td>{{ $activity['trainer'] }}</td><td>{{ $activity['class_name'] }}</td><td>{{ $activity['section'] }}</td><td>{{ $activity['period'] }}</td></tr>
                                        @empty
                                        <tr><td colspan="6">No activity reports are available for this academic year.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </article>
                        @endif
                    </div>
                    @endif
                </section>
                @endif

                <footer class="analytics-footer">
                    <div class="powered-by-badge" role="img" aria-label="Powered by Sequoia Fitness and Sports Technology">
                        <span class="powered-by-label" aria-hidden="true">Powered by</span>
                        <img src="{{ asset('resources/images/sequoia-logo-transparent.png') }}" alt="">
                    </div>
                </footer>
            </main>
        </div>
    </div>
</body>
</html>

<style>
    .health-dashboard {
        --health-red: #e10600;
        --health-yellow: #ffcc00;
        --health-green: #00a651;
        --health-orange: #ff8a00;
        --health-blue: #1687d4;
        --health-dark: #263238;
        --health-muted: #78838d;
        --health-border: #e5ebef;
        --health-bg: #f5f9fb;
        color: var(--health-dark);
        padding: 10px 0 25px;
    }

    .health-dashboard * {
        box-sizing: border-box;
    }

    .health-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        margin-bottom: 22px;
    }

    .health-title-wrap {
        display: flex;
        align-items: center;
        gap: 13px;
    }

    .health-title-icon {
        width: 48px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 14px;
        color: var(--health-red);
        background: #fff0ef;
        font-size: 22px;
    }

    .health-title-wrap h3 {
        font-size: 22px;
        font-weight: 800;
        margin: 0 0 5px;
        color: var(--health-dark);
    }

    .health-title-wrap p {
        font-size: 12px;
        color: var(--health-muted);
        margin: 0;
    }

    .health-week-label {
        padding: 11px 15px;
        background: #fff;
        border: 1px solid var(--health-border);
        border-radius: 9px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .health-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 15px;
        margin-bottom: 18px;
    }

    .health-stat-card {
        position: relative;
        overflow: hidden;
        background: #fff;
        border: 1px solid var(--health-border);
        border-radius: 14px;
        padding: 19px;
        box-shadow: 0 3px 14px rgba(28,55,75,.04);
        transition: all .3s ease;
        animation: healthFadeUp .65s ease both;
    }

    .health-stat-card:nth-child(2) {
        animation-delay: .08s;
    }

    .health-stat-card:nth-child(3) {
        animation-delay: .16s;
    }

    .health-stat-card:nth-child(4) {
        animation-delay: .24s;
    }

    .health-stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(28,55,75,.10);
    }

    .health-stat-card:after {
        content: "";
        position: absolute;
        width: 110px;
        height: 110px;
        right: -45px;
        bottom: -55px;
        border-radius: 50%;
        background: currentColor;
        opacity: .07;
        transition: transform .4s ease;
    }

    .health-stat-card:hover:after {
        transform: scale(1.5);
    }

    .health-stat-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }

    .health-stat-label {
        font-size: 12px;
        font-weight: 700;
        color: var(--health-muted);
    }

    .health-stat-icon {
        width: 42px;
        height: 42px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        font-size: 19px;
        animation: healthFloat 3s ease-in-out infinite;
    }

    .health-red {
        color: var(--health-red);
        background: #fff0ef;
    }

    .health-blue {
        color: var(--health-blue);
        background: #eaf6ff;
    }

    .health-yellow {
        color: #c99c00;
        background: #fff9df;
    }

    .health-green {
        color: var(--health-green);
        background: #eaf8ef;
    }

    .health-stat-value {
        font-size: 27px;
        font-weight: 800;
        color: var(--health-dark);
        line-height: 1.2;
    }

    .health-stat-unit {
        font-size: 11px;
        font-weight: 500;
        color: var(--health-muted);
    }

    .health-stat-subtitle {
        font-size: 11px;
        color: var(--health-muted);
        margin-top: 8px;
    }

    .health-stat-subtitle strong {
        color: var(--health-dark);
    }

    .health-stat-track {
        height: 5px;
        background: #eff2f4;
        border-radius: 20px;
        overflow: hidden;
        margin-top: 15px;
    }

    .health-stat-track span {
        display: block;
        height: 100%;
        border-radius: 20px;
        animation: healthGrow 1.5s ease forwards;
    }

    .health-layout {
        display: grid;
        grid-template-columns: 1.55fr 1fr;
        gap: 17px;
        margin-bottom: 18px;
    }

    .health-panel {
        background: #fff;
        border: 1px solid var(--health-border);
        border-radius: 14px;
        padding: 20px;
        box-shadow: 0 3px 14px rgba(28,55,75,.04);
        min-width: 0;
        animation: healthFadeUp .7s ease both;
    }

    .health-panel-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 15px;
    }

    .health-panel-header h5 {
        font-size: 15px;
        font-weight: 800;
        margin: 0;
        color: var(--health-dark);
    }

    .health-panel-header small {
        color: var(--health-muted);
        font-size: 11px;
    }

    .health-chart-area {
        height: 350px;
        position: relative;
    }

    .health-goal-item {
        margin-bottom: 10px;
    }

    .health-goal-item:last-child {
        margin-bottom: 0;
    }

    .health-goal-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 9px;
        font-size: 12px;
        font-weight: 600;
    }

    .health-goal-heading span:first-child {
        color: #596574;
    }

    .health-goal-heading span:last-child {
        color: var(--health-dark);
        font-weight: 800;
    }

    .health-goal-track {
        height: 9px;
        border-radius: 20px;
        background: #eff2f4;
        overflow: hidden;
    }

    .health-goal-fill {
        height: 100%;
        width: 0;
        border-radius: 20px;
        animation: healthGrow 1.5s ease forwards;
    }

    .health-goal-footer {
        display: flex;
        justify-content: space-between;
        margin-top: 7px;
        font-size: 10px;
        color: var(--health-muted);
    }

    .health-completion-box {
        display: flex;
        align-items: center;
        gap: 18px;
        padding: 17px;
        border-radius: 12px;
        background: #f0faf4;
        border: 1px solid #e0f2e7;
        margin-bottom: 20px;
    }

    .health-completion-circle {
        width: 100px;
        height: 100px;
        flex-shrink: 0;
        border-radius: 50%;
        background: conic-gradient(var(--health-green) var(--completion-angle), #e7eee9 0);
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        animation: healthRotateIn 1s ease;
    }

    .health-completion-circle:before {
        content: "";
        position: absolute;
        inset: 8px;
        background: #f0faf4;
        border-radius: 50%;
    }

    .health-completion-circle div {
        position: relative;
        text-align: center;
    }

    .health-completion-circle strong {
        display: block;
        font-size: 20px;
        font-weight: 800;
    }

    .health-completion-circle small {
        font-size: 9px;
        color: var(--health-muted);
    }

    .health-completion-text h6 {
        font-size: 14px;
        font-weight: 800;
        margin: 0 0 6px;
    }

    .health-completion-text p {
        font-size: 11px;
        color: var(--health-muted);
        margin: 0;
        line-height: 1.6;
    }

    .health-info-box {
        display: flex;
        gap: 10px;
        align-items: flex-start;
        padding: 12px 14px;
        background: #edf8f3;
        border-radius: 9px;
        color: #56666a;
        font-size: 11px;
        line-height: 1.6;
        margin-top: 12px;
    }

    .health-info-box i {
        color: var(--health-green);
        font-size: 14px;
        margin-top: 2px;
    }

    .health-table-wrap {
        overflow-x: auto;
    }

    .health-table {
        width: 100%;
        border-collapse: collapse;
    }

    .health-table th {
        padding: 10px 10px;
        text-align: left;
        border-bottom: 1px solid var(--health-border);
        color: var(--health-muted);
        font-size: 12px;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .health-table td {
        padding: 9px 10px;
        border-bottom: 1px solid #f0f2f4;
        font-size: 11px;
        color: #596574;
        font-weight: 600;
        white-space: nowrap;
    }

    .health-table tbody tr {
        transition: background .2s ease;
    }

    .health-table tbody tr:hover {
        background: #f8fbfc;
    }

    .health-table td:first-child {
        color: var(--health-dark);
        font-weight: 700;
    }

    .health-water-summary {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 17px;
        border-radius: 11px;
        background: linear-gradient(110deg, #eaf6ff, #f6fbff);
        border: 1px solid #e0f0fb;
        margin-bottom: 17px;
    }

    .health-water-summary h3 {
        color: var(--health-blue);
        font-size: 25px;
        font-weight: 800;
        margin: 0;
    }

    .health-water-summary p {
        color: var(--health-muted);
        font-size: 11px;
        margin: 5px 0 0;
    }

    .health-water-summary i {
        font-size: 45px;
        color: var(--health-blue);
        animation: healthFloat 3s ease-in-out infinite;
    }

    .health-empty {
        text-align: center;
        padding: 25px 10px !important;
        color: var(--health-muted) !important;
    }

    @keyframes healthFadeUp {
        from {
            opacity: 0;
            transform: translateY(18px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes healthFloat {
        0%, 100% {
            transform: translateY(0);
        }
        50% {
            transform: translateY(-5px);
        }
    }

    @keyframes healthGrow {
        from {
            width: 0;
        }
    }

    @keyframes healthRotateIn {
        from {
            transform: rotate(-90deg);
            opacity: .4;
        }
        to {
            transform: rotate(0);
            opacity: 1;
        }
    }

    @media(max-width: 1100px) {
        .health-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .health-layout {
            grid-template-columns: 1fr;
        }
    }

    @media(max-width: 575px) {
        .health-header {
            flex-direction: column;
            align-items: flex-start;
        }
        .health-stats-grid {
            gap: 10px;
        }
        .health-stat-card {
            padding: 13px;
        }
        .health-stat-value {
            font-size: 22px;
        }
        .health-stat-icon {
            width: 36px;
            height: 36px;
            font-size: 16px;
        }
        .health-panel {
            padding: 14px;
        }
        .health-completion-box {
            gap: 12px;
            padding: 12px;
        }
        .health-completion-circle {
            width: 80px;
            height: 80px;
        }
        .health-table th, .health-table td {
            padding: 11px 7px;
            font-size: 10px;
        }
    }

    @media(prefers-reduced-motion: reduce) {
        .health-dashboard *, .health-dashboard *:before, .health-dashboard *:after {
            animation: none !important;
            transition: none !important;
        }
    }
</style>

@php
    $steps = (int) $weeklyTotals['steps'];
    $water = (int) $weeklyTotals['water'];
    $calories = (int) $weeklyTotals['calories'];
    $active = (int) $weeklyTotals['active_minutes'];

    $stepsProgress = min(100, round(($steps / max($goals->steps_goal * 7, 1)) * 100));
    $waterProgress = min(100, round(($water / max($goals->water_goal_ml * 7, 1)) * 100));
    $caloriesProgress = min(100, round(($calories / max($goals->calories_goal * 7, 1)) * 100));
    $activeProgress = min(100, round(($active / max($goals->active_minutes_goal * 7, 1)) * 100));

    $todayCompletion = round(collect($goalProgress)->avg());
    $todayCompletion = min(100, $todayCompletion);
@endphp

<div class="health-dashboard">

    <div class="health-header">
        <div class="health-title-wrap">
            <div class="health-title-icon"><i class="fa-solid fa-heart-pulse"></i></div>
            <div>
                <h3>Health Overview</h3>
                <p>Monitor your daily health and weekly fitness progress</p>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="health-week-label"><i class="fa-regular fa-calendar me-2"></i>{{ $weekLabel }}</div>
            <!-- <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#manualHealthModal"><i class="fa-solid fa-plus me-2"></i>Manual Entry</button> -->
        </div>
    </div>

    <div class="health-stats-grid">

        <div class="health-stat-card">
            <div class="health-stat-top">
                <span class="health-stat-label">Total Steps</span>
                <div class="health-stat-icon health-red"><i class="fa-solid fa-person-walking"></i></div>
            </div>
            <div class="health-stat-value">{{ number_format($steps) }}</div>
            <div class="health-stat-unit">Steps this week</div>
            <div class="health-stat-subtitle"><strong>{{ number_format($weeklyAverages['steps']) }}</strong> daily average</div>
            <div class="health-stat-track"><span style="width:{{ $stepsProgress }}%;background:var(--health-red);"></span></div>
        </div>

        <div class="health-stat-card">
            <div class="health-stat-top">
                <span class="health-stat-label">Water Intake</span>
                <div class="health-stat-icon health-blue"><i class="fa-solid fa-droplet"></i></div>
            </div>
            <div class="health-stat-value">{{ number_format($water / 1000, 2) }} <span class="health-stat-unit">L</span></div>
            <div class="health-stat-unit">Total this week</div>
            <div class="health-stat-subtitle"><strong>{{ number_format($weeklyAverages['water'] / 1000, 2) }} L</strong> daily average</div>
            <div class="health-stat-track"><span style="width:{{ $waterProgress }}%;background:var(--health-blue);"></span></div>
        </div>

        <div class="health-stat-card">
            <div class="health-stat-top">
                <span class="health-stat-label">Calories Burned</span>
                <div class="health-stat-icon health-yellow"><i class="fa-solid fa-fire"></i></div>
            </div>
            <div class="health-stat-value">{{ number_format($calories) }}</div>
            <div class="health-stat-unit">Kcal this week</div>
            <div class="health-stat-subtitle"><strong>{{ number_format($weeklyAverages['calories']) }} kcal</strong> daily average</div>
            <div class="health-stat-track"><span style="width:{{ $caloriesProgress }}%;background:var(--health-yellow);"></span></div>
        </div>

        <div class="health-stat-card">
            <div class="health-stat-top">
                <span class="health-stat-label">Active Minutes</span>
                <div class="health-stat-icon health-green"><i class="fa-solid fa-stopwatch"></i></div>
            </div>
            <div class="health-stat-value">{{ number_format($active) }}</div>
            <div class="health-stat-unit">Minutes this week</div>
            <div class="health-stat-subtitle"><strong>{{ number_format($weeklyAverages['active_minutes']) }} min</strong> daily average</div>
            <div class="health-stat-track"><span style="width:{{ $activeProgress }}%;background:var(--health-green);"></span></div>
        </div>
    </div>

    <div class="health-layout">

        <div class="health-panel">
            <div class="health-panel-header">
                <div>
                    <h5><i class="fa-solid fa-chart-column me-2" style="color:var(--health-red);"></i>Weekly Activity</h5>
                    <small>Daily fitness performance</small>
                </div>
                <small>Last 7 days</small>
            </div>
            <div class="health-chart-area">
                <canvas id="weeklyActivityChart"></canvas>
            </div>
            <div class="health-info-box">
                <i class="fa-solid fa-circle-info"></i>
                <div>Track your steps, calories and active minutes throughout the week. Hover over the chart to view daily values.</div>
            </div>
        </div>

        <div class="health-panel">
            <div class="health-panel-header">
                <div>
                    <h5><i class="fa-solid fa-bullseye me-2" style="color:var(--health-green);"></i>Today's Goal Completion</h5>
                    <small>Your daily fitness targets</small>
                </div>
            </div>

            <div class="health-completion-box">
                <div class="health-completion-circle" style="--completion-angle:{{ $todayCompletion * 3.6 }}deg;">
                    <div>
                        <strong>{{ $todayCompletion }}%</strong>
                        <small>Completed</small>
                    </div>
                </div>
                <div class="health-completion-text">
                    <h6>{{ $todayCompletion >= 100 ? 'Excellent Work!' : ($todayCompletion >= 50 ? 'Good Progress!' : 'Keep Going!') }}</h6>
                    <p>{{ $todayCompletion >= 100 ? 'You have achieved all your daily goals.' : 'Keep moving towards your daily health goals.' }}</p>
                </div>
            </div>

            <div class="health-goal-item">
                <div class="health-goal-heading"><span><i class="fa-solid fa-person-walking me-2" style="color:var(--health-red);"></i>Steps</span><span>{{ $goalProgress['steps'] }}%</span></div>
                <div class="health-goal-track"><div class="health-goal-fill" style="width:{{ $goalProgress['steps'] }}%;background:var(--health-red);"></div></div>
                <div class="health-goal-footer"><span>{{ number_format($todayLog->steps) }}</span><span>{{ number_format($goals->steps_goal) }} steps</span></div>
            </div>

            <div class="health-goal-item">
                <div class="health-goal-heading"><span><i class="fa-solid fa-droplet me-2" style="color:var(--health-blue);"></i>Water</span><span>{{ $goalProgress['water'] }}%</span></div>
                <div class="health-goal-track"><div class="health-goal-fill" style="width:{{ $goalProgress['water'] }}%;background:var(--health-blue);"></div></div>
                <div class="health-goal-footer"><span>{{ number_format($todayLog->water_intake_ml) }} ml</span><span>{{ number_format($goals->water_goal_ml) }} ml</span></div>
            </div>

            <div class="health-goal-item">
                <div class="health-goal-heading"><span><i class="fa-solid fa-fire me-2" style="color:var(--health-orange);"></i>Calories</span><span>{{ $goalProgress['calories'] }}%</span></div>
                <div class="health-goal-track"><div class="health-goal-fill" style="width:{{ $goalProgress['calories'] }}%;background:var(--health-orange);"></div></div>
                <div class="health-goal-footer"><span>{{ number_format($todayLog->calories_burned) }} kcal</span><span>{{ number_format($goals->calories_goal) }} kcal</span></div>
            </div>

            <div class="health-goal-item">
                <div class="health-goal-heading"><span><i class="fa-solid fa-stopwatch me-2" style="color:var(--health-green);"></i>Active Minutes</span><span>{{ $goalProgress['active_minutes'] }}%</span></div>
                <div class="health-goal-track"><div class="health-goal-fill" style="width:{{ $goalProgress['active_minutes'] }}%;background:var(--health-green);"></div></div>
                <div class="health-goal-footer"><span>{{ number_format($todayLog->active_minutes) }} min</span><span>{{ number_format($goals->active_minutes_goal) }} min</span></div>
            </div>
        </div>

    </div>

    <div class="health-layout">

        <div class="health-panel">
            <div class="health-panel-header">
                <div>
                    <h5><i class="fa-solid fa-calendar-days me-2" style="color:var(--health-red);"></i>Daily Activity Summary</h5>
                    <small>Your complete weekly health report</small>
                </div>
                <small>7 Days</small>
            </div>

            <div class="health-table-wrap">
                <table class="health-table">
                    <thead>
                        <tr>
                            <th>Day</th>
                            <th>Steps</th>
                            <th>Water</th>
                            <th>Calories</th>
                            <th>Active</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($weeklyLogs as $log)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($log->date)->format('D, d M') }}</td>
                                <td>{{ number_format($log->steps) }}</td>
                                <td>{{ number_format($log->water_intake_ml / 1000, 2) }} L</td>
                                <td>{{ number_format($log->calories_burned) }} kcal</td>
                                <td>{{ number_format($log->active_minutes) }} min</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="health-info-box">
                <i class="fa-solid fa-circle-info"></i>
                <div>Daily values are collected from your health activity records. Days without recorded activity are displayed as zero.</div>
            </div>
        </div>

        <div class="health-panel">
            <div class="health-panel-header">
                <div>
                    <h5><i class="fa-solid fa-glass-water me-2" style="color:var(--health-blue);"></i>Water Intake Trend</h5>
                    <small>Your daily hydration pattern</small>
                </div>
                <small>This Week</small>
            </div>

            <div class="health-water-summary">
                <div>
                    <h3>{{ number_format($water / 1000, 2) }} L</h3>
                    <p>Total water consumed</p>
                </div>
                <i class="fa-solid fa-droplet"></i>
            </div>

            <div class="health-chart-area" style="height:190px;">
                <canvas id="weeklyWaterChart"></canvas>
            </div>

            <div class="health-info-box">
                <i class="fa-solid fa-circle-info"></i>
                <div>Daily water intake target is {{ number_format($goals->water_goal_ml) }} ml. Your weekly average is {{ number_format($weeklyAverages['water']) }} ml per day.</div>
            </div>
        </div>

    </div>

    <div class="modal fade" id="manualHealthModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa-solid fa-heart-pulse me-2"></i>Add Health Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="manualHealthForm">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Date</label>
                            <input type="date" name="log_date" class="form-control" min="{{ now()->subDays(6)->toDateString() }}" max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Steps</label>
                            <input type="number" name="steps" class="form-control" min="0" max="100000" placeholder="Enter steps">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Water Intake (ml)</label>
                            <input type="number" name="water_intake_ml" class="form-control" min="0" max="20000" placeholder="Enter water intake">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Calories Burned (kcal)</label>
                            <input type="number" name="calories_burned" class="form-control" min="0" max="20000" placeholder="Enter calories">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Active Minutes</label>
                            <input type="number" name="active_minutes" class="form-control" min="0" max="1440" placeholder="Enter active minutes">
                        </div>
                        <div id="manualHealthMessage"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="saveManualHealthBtn">Save Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>

document.getElementById('manualHealthForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const form = this;
    const button = document.getElementById('saveManualHealthBtn');
    const message = document.getElementById('manualHealthMessage');

    button.disabled = true;
    button.textContent = 'Saving...';
    message.innerHTML = '';

    try {
        const response = await fetch("{{ route('guest.health.manual-entry') }}", {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value
            },
            body: new FormData(form)
        });

        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || Object.values(result.errors || {}).flat().join('<br>') || 'Unable to save health data.');
        }

        message.innerHTML = '<div class="alert alert-success">' + result.message + '</div>';
        setTimeout(() => window.location.reload(), 1000);

    } catch (error) {
        message.innerHTML = '<div class="alert alert-danger">' + error.message + '</div>';
    } finally {
        button.disabled = false;
        button.textContent = 'Save Data';
    }
});

document.addEventListener('DOMContentLoaded', function () {
    const labels = @json($weeklyLogs->pluck('short_day')->values());
    const steps = @json($weeklyLogs->pluck('steps')->values());
    const calories = @json($weeklyLogs->pluck('calories_burned')->values());
    const active = @json($weeklyLogs->pluck('active_minutes')->values());
    const water = @json($weeklyLogs->map(fn($log) => round($log->water_intake_ml / 1000, 2))->values());

    const tooltipOptions = {
        backgroundColor: '#263238',
        padding: 12,
        cornerRadius: 8,
        titleFont: {size: 12, weight: 'bold'},
        bodyFont: {size: 11},
        displayColors: true
    };

    const activityCanvas = document.getElementById('weeklyActivityChart');

    if (activityCanvas) {
        new Chart(activityCanvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Steps',
                        data: steps,
                        backgroundColor: '#e10600',
                        hoverBackgroundColor: '#b80000',
                        borderRadius: 5,
                        borderSkipped: false,
                        yAxisID: 'y',
                        order: 2
                    },
                    {
                        label: 'Calories',
                        data: calories,
                        backgroundColor: '#ffcc00',
                        hoverBackgroundColor: '#e6b800',
                        borderRadius: 5,
                        borderSkipped: false,
                        yAxisID: 'y1',
                        order: 2
                    },
                    {
                        label: 'Active Minutes',
                        data: active,
                        type: 'line',
                        borderColor: '#00a651',
                        backgroundColor: '#00a651',
                        pointBackgroundColor: '#00a651',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 8,
                        borderWidth: 3,
                        tension: 0.4,
                        fill: false,
                        yAxisID: 'y2',
                        order: 0
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 1500,
                    easing: 'easeOutQuart'
                },
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 8,
                            padding: 18,
                            font: {size: 10}
                        }
                    },
                    tooltip: tooltipOptions
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {color: '#edf1f3', drawBorder: false},
                        ticks: {
                            font: {size: 10},
                            callback: value => Number(value).toLocaleString()
                        }
                    },
                    y1: {
                        beginAtZero: true,
                        position: 'right',
                        grid: {display: false},
                        ticks: {font: {size: 10}}
                    },
                    y2: {
                        beginAtZero: true,
                        position: 'right',
                        display: false,
                        grid: {display: false},
                        min: 0,
                        suggestedMax: 60
                    },
                    x: {
                        grid: {display: false},
                        ticks: {font: {size: 11,  weight: 'bold'}}
                    }
                }
            }
        });
    }

    const waterCanvas = document.getElementById('weeklyWaterChart');

    if (waterCanvas) {
        new Chart(waterCanvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Water Intake (L)',
                    data: water,
                    backgroundColor: ['#b9def5', '#1687d4', '#b9def5', '#1687d4', '#b9def5', '#1687d4', '#b9def5'],
                    hoverBackgroundColor: '#006db6',
                    borderRadius: 6,
                    borderSkipped: false,
                    barThickness: 20
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 1500,
                    easing: 'easeOutQuart'
                },
                plugins: {
                    legend: {display: false},
                    tooltip: tooltipOptions
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {color: '#edf1f3', drawBorder: false},
                        ticks: {
                            font: {size: 10},
                            callback: value => value + ' L'
                        }
                    },
                    x: {
                        grid: {display: false},
                        ticks: {font: {size: 10}}
                    }
                }
            }
        });
    }
});
</script>
<style>
    .guest-health-dashboard { margin-top: 30px; }
    .guest-health-header { display: flex; justify-content: space-between; align-items: center; gap: 15px; margin-bottom: 22px; }
    .guest-health-header h4 { font-size: 22px; font-weight: 800; color: #292775; margin: 0 0 5px; }
    .guest-health-header p { color: #8993a4; font-size: 13px; margin: 0; }
    .guest-health-week { background: #fff; border: 1px solid #e5edf5; border-radius: 9px; padding: 10px 15px; font-size: 12px; font-weight: 600; color: #292775; white-space: nowrap; }
    .guest-health-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 20px; }
    .guest-health-card { background: #fff; border: 1px solid #e8edf3; border-radius: 14px; padding: 20px; box-shadow: 0 4px 15px rgba(23,43,77,.04); }
    .guest-health-card-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 17px; }
    .guest-health-label { color: #7b8794; font-size: 12px; font-weight: 600; }
    .guest-health-icon { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 19px; }
    .guest-health-steps { background: #edf5ff; color: #1687d4; }
    .guest-health-water { background: #e8f8ff; color: #00a5d5; }
    .guest-health-calories { background: #fff0e8; color: #f47a35; }
    .guest-health-active { background: #eaf9f0; color: #2caf69; }
    .guest-health-value { font-size: 27px; font-weight: 800; color: #292775; line-height: 1.3; }
    .guest-health-unit { font-size: 12px; color: #929bab; font-weight: 500; }
    .guest-health-caption { margin-top: 9px; font-size: 11px; color: #929bab; }
    .guest-health-caption strong { color: #2caf69; }
    .guest-health-panels { display: grid; grid-template-columns: 1.6fr 1fr; gap: 18px; margin-bottom: 20px; }
    .guest-health-panel { background: #fff; border: 1px solid #e8edf3; border-radius: 14px; padding: 22px; box-shadow: 0 4px 15px rgba(23,43,77,.04); min-width: 0; }
    .guest-health-panel-heading { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 22px; }
    .guest-health-panel-heading h5 { font-size: 15px; font-weight: 800; color: #292775; margin: 0; }
    .guest-health-panel-heading span { font-size: 11px; color: #929bab; }
    .guest-health-chart { height: 260px; position: relative; }
    .guest-health-goal { margin-bottom: 23px; }
    .guest-health-goal:last-child { margin-bottom: 0; }
    .guest-health-goal-info { display: flex; justify-content: space-between; font-size: 12px; font-weight: 600; color: #536076; margin-bottom: 9px; }
    .guest-health-goal-info span:last-child { color: #929bab; }
    .guest-health-progress { height: 9px; background: #f0f2f6; border-radius: 20px; overflow: hidden; }
    .guest-health-progress-bar { height: 100%; border-radius: 20px; }
    .guest-health-daily-table { width: 100%; border-collapse: collapse; }
    .guest-health-daily-table th { color: #929bab; font-size: 10px; font-weight: 700; text-transform: uppercase; padding: 12px 10px; text-align: left; border-bottom: 1px solid #edf0f5; white-space: nowrap; }
    .guest-health-daily-table td { padding: 14px 10px; font-size: 12px; font-weight: 600; color: #536076; border-bottom: 1px solid #f1f3f7; white-space: nowrap; }
    .guest-health-daily-table tr:last-child td { border-bottom: 0; }
    .guest-health-daily-table td:first-child { color: #292775; font-weight: 700; }
    .guest-health-water-summary { background: #effaff; border-radius: 12px; padding: 17px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; }
    .guest-health-water-summary h4 { font-size: 24px; color: #1687d4; font-weight: 800; margin: 0; }
    .guest-health-water-summary p { font-size: 11px; color: #8993a4; margin: 5px 0 0; }
    .guest-health-water-summary i { font-size: 34px; color: #1687d4; }
    .guest-health-empty { padding: 25px 15px; text-align: center; color: #8993a4; font-size: 13px; }
    @media(max-width: 1100px) { .guest-health-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .guest-health-panels { grid-template-columns: 1fr; } }
    @media(max-width: 575px) { .guest-health-header { align-items: flex-start; flex-direction: column; } .guest-health-grid { gap: 10px; } .guest-health-card { padding: 14px; } .guest-health-value { font-size: 22px; } .guest-health-card-top { margin-bottom: 12px; } .guest-health-panel { padding: 15px; } .guest-health-daily-table th, .guest-health-daily-table td { padding: 11px 7px; font-size: 10px; } }
</style>

<div class="guest-health-dashboard">
    <div class="guest-health-header">
        <div>
            <h4><i class="fa-solid fa-heart-pulse me-2"></i>My Health</h4>
            <p>Track your weekly health and fitness activities.</p>
        </div>
        <div class="guest-health-week"><i class="fa-regular fa-calendar me-2"></i>Last 7 Days</div>
    </div>

    <div class="guest-health-grid">
        <div class="guest-health-card">
            <div class="guest-health-card-top">
                <span class="guest-health-label">Total Steps</span>
                <div class="guest-health-icon guest-health-steps"><i class="fa-solid fa-person-walking"></i></div>
            </div>
            <div class="guest-health-value">42,580</div>
            <div class="guest-health-unit">Steps this week</div>
            <div class="guest-health-caption"><strong>6,083</strong> daily average</div>
        </div>
        <div class="guest-health-card">
            <div class="guest-health-card-top">
                <span class="guest-health-label">Water Intake</span>
                <div class="guest-health-icon guest-health-water"><i class="fa-solid fa-droplet"></i></div>
            </div>
            <div class="guest-health-value">14.5 <span class="guest-health-unit">L</span></div>
            <div class="guest-health-unit">Total this week</div>
            <div class="guest-health-caption"><strong>2.07 L</strong> daily average</div>
        </div>
        <div class="guest-health-card">
            <div class="guest-health-card-top">
                <span class="guest-health-label">Calories Burned</span>
                <div class="guest-health-icon guest-health-calories"><i class="fa-solid fa-fire"></i></div>
            </div>
            <div class="guest-health-value">2,240</div>
            <div class="guest-health-unit">Kcal this week</div>
            <div class="guest-health-caption"><strong>320 kcal</strong> daily average</div>
        </div>
        <div class="guest-health-card">
            <div class="guest-health-card-top">
                <span class="guest-health-label">Active Minutes</span>
                <div class="guest-health-icon guest-health-active"><i class="fa-solid fa-stopwatch"></i></div>
            </div>
            <div class="guest-health-value">245</div>
            <div class="guest-health-unit">Minutes this week</div>
            <div class="guest-health-caption"><strong>35 min</strong> daily average</div>
        </div>
    </div>

    <div class="guest-health-panels">
        <div class="guest-health-panel">
            <div class="guest-health-panel-heading">
                <h5>Weekly Activity</h5>
                <span>Last 7 Days</span>
            </div>
            <div class="guest-health-chart">
                <canvas id="guestWeeklyActivityChart"></canvas>
            </div>
        </div>

        <div class="guest-health-panel">
            <div class="guest-health-panel-heading">
                <h5>Weekly Goals</h5>
                <span>Progress</span>
            </div>
            <div class="guest-health-goal">
                <div class="guest-health-goal-info"><span>Steps Goal</span><span>85%</span></div>
                <div class="guest-health-progress"><div class="guest-health-progress-bar" style="width:85%;background:#1687d4;"></div></div>
            </div>
            <div class="guest-health-goal">
                <div class="guest-health-goal-info"><span>Water Intake</span><span>69%</span></div>
                <div class="guest-health-progress"><div class="guest-health-progress-bar" style="width:69%;background:#00a5d5;"></div></div>
            </div>
            <div class="guest-health-goal">
                <div class="guest-health-goal-info"><span>Calories Burned</span><span>75%</span></div>
                <div class="guest-health-progress"><div class="guest-health-progress-bar" style="width:75%;background:#f47a35;"></div></div>
            </div>
            <div class="guest-health-goal">
                <div class="guest-health-goal-info"><span>Active Minutes</span><span>82%</span></div>
                <div class="guest-health-progress"><div class="guest-health-progress-bar" style="width:82%;background:#2caf69;"></div></div>
            </div>
        </div>
    </div>

    <div class="guest-health-panels">
        <div class="guest-health-panel">
            <div class="guest-health-panel-heading">
                <h5>Daily Activity Summary</h5>
                <span>7 Days</span>
            </div>
            <div class="table-responsive">
                <table class="guest-health-daily-table">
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
                        <tr><td>Monday</td><td>6,200</td><td>2.0 L</td><td>310</td><td>35 min</td></tr>
                        <tr><td>Tuesday</td><td>7,100</td><td>2.5 L</td><td>350</td><td>40 min</td></tr>
                        <tr><td>Wednesday</td><td>5,800</td><td>1.5 L</td><td>280</td><td>30 min</td></tr>
                        <tr><td>Thursday</td><td>6,900</td><td>2.0 L</td><td>340</td><td>38 min</td></tr>
                        <tr><td>Friday</td><td>5,500</td><td>1.5 L</td><td>290</td><td>32 min</td></tr>
                        <tr><td>Saturday</td><td>6,800</td><td>2.5 L</td><td>370</td><td>42 min</td></tr>
                        <tr><td>Sunday</td><td>4,280</td><td>2.5 L</td><td>300</td><td>28 min</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="guest-health-panel">
            <div class="guest-health-panel-heading">
                <h5>Water Intake</h5>
                <span>This Week</span>
            </div>
            <div class="guest-health-water-summary">
                <div>
                    <h4>14.5 L</h4>
                    <p>Total water consumed</p>
                </div>
                <i class="fa-solid fa-glass-water"></i>
            </div>
            <div class="guest-health-chart" style="height:190px;">
                <canvas id="guestWeeklyWaterChart"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const activityCanvas = document.getElementById('guestWeeklyActivityChart');
        const waterCanvas = document.getElementById('guestWeeklyWaterChart');

        if (activityCanvas) {
            new Chart(activityCanvas, {
                type: 'bar',
                data: {
                    labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    datasets: [
                        {
                            label: 'Steps',
                            data: [6200, 7100, 5800, 6900, 5500, 6800, 4280],
                            backgroundColor: '#1687d4',
                            borderRadius: 5,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Calories',
                            data: [310, 350, 280, 340, 290, 370, 300],
                            backgroundColor: '#f58a00',
                            borderRadius: 5,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, font: { size: 10 } } } },
                    scales: {
                        y: { beginAtZero: true, grid: { color: '#f1f3f7' }, ticks: { font: { size: 10 } } },
                        y1: { beginAtZero: true, position: 'right', grid: { display: false }, ticks: { font: { size: 10 } } },
                        x: { grid: { display: false }, ticks: { font: { size: 10 } } }
                    }
                }
            });
        }

        if (waterCanvas) {
            new Chart(waterCanvas, {
                type: 'bar',
                data: {
                    labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    datasets: [{
                        label: 'Water (Litres)',
                        data: [2, 2.5, 1.5, 2, 1.5, 2.5, 2.5],
                        backgroundColor: '#36b6e8',
                        borderRadius: 5,
                        barThickness: 17
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, max: 4, grid: { color: '#f1f3f7' }, ticks: { font: { size: 10 } } },
                        x: { grid: { display: false }, ticks: { font: { size: 10 } } }
                    }
                }
            });
        }
    });
</script>
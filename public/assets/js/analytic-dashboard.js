document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('analyticsSidebar');
    const menuToggle = document.getElementById('mobileMenuToggle');
    const closeButton = document.getElementById('sidebarClose');
    const backdrop = document.getElementById('sidebarBackdrop');
    const themeToggle = document.getElementById('themeToggle');
    const sidebarVisibilityToggle = document.getElementById('sidebarVisibilityToggle');
    const fullscreenToggle = document.getElementById('fullscreenToggle');
    const profileToggle = document.getElementById('profileMenuToggle');
    const profileMenu = document.getElementById('profileMenu');
    const dashboardUiStatus = document.getElementById('dashboardUiStatus');
    const dashboardShell = document.querySelector('.analytics-shell');
    const navigationLinks = document.querySelectorAll('.analytics-nav a');
    const academicTermSelect = document.getElementById('academicTermSelect');
    const academicTermToggle = document.getElementById('academicTermToggle');

    const scrollPositionKey = 'analyticsDashboardScrollPosition';
    const dashboardSections = () => Array.from(document.querySelectorAll('#analyticsMain > section'));
    const sectionKey = section => section.id || section.getAttribute('aria-label') || section.getAttribute('aria-labelledby') || '';

    /**
     * Remembers the section at the top of the screen and how far it is scrolled, so the page that loads for the new
     * academic year can open at the same section instead of at the top.
     */
    const rememberScrollPosition = () => {
        const section = dashboardSections().find(candidate => candidate.getBoundingClientRect().bottom > 100);

        try {
            sessionStorage.setItem(scrollPositionKey, JSON.stringify({
                section: section ? sectionKey(section) : '',
                offset: section ? section.getBoundingClientRect().top : 0,
                scrollY: window.scrollY,
                savedAt: Date.now(),
            }));
        } catch (error) {
            // Storage can be unavailable (private mode); the page then opens at the top as before.
        }
    };

    /**
     * Scrolls back to the remembered section, at the same distance from the top of the screen. When that section is
     * not on the new page (e.g. no CWSN results that year), it falls back to the same scroll position.
     * A saved position older than a minute is ignored, so it never applies to an unrelated later visit.
     */
    const restoreScrollPosition = saved => {
        const section = saved.section ? dashboardSections().find(candidate => sectionKey(candidate) === saved.section) : null;
        const top = section ? section.getBoundingClientRect().top + window.scrollY - saved.offset : saved.scrollY;

        window.scrollTo({ top: Math.max(top, 0), behavior: 'instant' });
    };

    try {
        const savedScrollPosition = JSON.parse(sessionStorage.getItem(scrollPositionKey) || 'null');

        sessionStorage.removeItem(scrollPositionKey);

        if (savedScrollPosition && Date.now() - savedScrollPosition.savedAt < 60000) {
            let userHasScrolled = false;
            const markUserScroll = () => {
                userHasScrolled = true;
            };

            if ('scrollRestoration' in history) {
                history.scrollRestoration = 'manual';
            }

            requestAnimationFrame(() => restoreScrollPosition(savedScrollPosition));
            ['wheel', 'touchstart', 'keydown'].forEach(eventName => window.addEventListener(eventName, markUserScroll, { once: true, passive: true }));
            window.addEventListener('load', () => {
                if (!userHasScrolled) {
                    restoreScrollPosition(savedScrollPosition);
                }
            }, { once: true });
        }
    } catch (error) {
        // Storage unavailable or unreadable: keep the browser's default scroll.
    }

    academicTermSelect?.addEventListener('change', () => {
        rememberScrollPosition();
        academicTermSelect.form?.requestSubmit();
    });
    academicTermToggle?.addEventListener('click', () => {
        if (!academicTermSelect || academicTermSelect.disabled) {
            return;
        }

        if (typeof academicTermSelect.showPicker === 'function') {
            academicTermSelect.showPicker();
            return;
        }

        academicTermSelect.focus();
        academicTermSelect.click();
    });

    const classMetricSelect = document.getElementById('classMetricSelect');
    const classGroupSelect = document.getElementById('classGroupSelect');
    const classSortSelect = document.getElementById('classSortSelect');
    const classTestSelect = document.getElementById('classTestSelect');
    const classCountSelect = document.getElementById('classCountSelect');
    const studentToppers = document.getElementById('studentToppers');
    const trendCategorySelect = document.getElementById('trendCategorySelect');
    const trendTestSelect = document.getElementById('trendTestSelect');
    const testTrendChart = document.getElementById('testTrendChart');
    const testTrendNote = document.getElementById('testTrendNote');
    const benchmarkTestSelect = document.getElementById('benchmarkTestSelect');
    const benchmarkAgeSelect = document.getElementById('benchmarkAgeSelect');
    const benchmarkResults = document.getElementById('benchmarkResults');

    const analyticsDashboardData = window.analyticsDashboardData || {};
    const fitnessSkillTests = analyticsDashboardData.fitnessTests || {};
    const cwsnFitnessTests = analyticsDashboardData.cwsnFitnessTests || {};
    const healthGroups = analyticsDashboardData.healthGroups || {};
    const healthTermLabels = analyticsDashboardData.healthTermLabels || {};
    
    /* fitness Indicator */
    const nationalHealthPercentages = (analyticsDashboardData.nationalHealthPercentages || []).map(Number);
    const nationalHealthSampleSize = Number(analyticsDashboardData.nationalHealthSampleSize || 0);

    console.log('nationalHealthPercentages', nationalHealthPercentages)
    console.log('nationalHealthSampleSize', nationalHealthSampleSize)

    const healthChartContent = document.querySelector('.health-chart-content');
    const healthNationalCurve = document.getElementById('healthNationalCurve');
    const healthNationalLegend = document.getElementById('healthNationalLegend');
    const classPerformanceChart = document.getElementById('classPerformanceChart');
    let activeHealthBar;
    let healthTooltip;
    let healthTooltipTitle;
    let healthTooltipTerm;
    let healthTooltipPercentage;
    let healthTooltipCounts = {};
    let healthChartScaleMaximum = 100;
    let healthChartHasResults = false;
    let activeNationalHealthPoint;
    let nationalHealthTooltip;
    let nationalHealthTooltipTitle;
    let nationalHealthTooltipContext;
    let nationalHealthTooltipPercentage;
    let nationalHealthTooltipSampleSize;
    let activeClassPerformanceSeries;
    let classPerformanceTooltip;
    let classPerformanceTooltipTitle;
    let classPerformanceTooltipContext;
    let classPerformanceTooltipPercentageLabel;
    let classPerformanceTooltipPercentage;
    let classPerformanceTooltipLevelLabel;
    let classPerformanceTooltipLevel;
    let classPerformanceTooltipChangeRow;
    let classPerformanceTooltipCoverage;
    let classPerformanceTooltipChangeLabel;
    let classPerformanceTooltipChange;
    let classPerformanceTooltipBreakdown;
    const classPerformanceTargetLevels = {
        health: ['N', 'Healthy Fitness Zone'],
        fitness: ['L5', 'L6', 'L7', 'HFZ'],
    };
    const describeRequiredTests = required => (required ? `${required} fitness ${Number(required) === 1 ? 'test' : 'tests'} + BMI` : 'BMI + fitness tests');

    const parseClassPerformanceCounts = rawCounts => {
        try {
            const counts = JSON.parse(rawCounts || '{}');

            return counts && typeof counts === 'object' ? counts : {};
        } catch (error) {
            return {};
        }
    };

    const formatClassPerformanceChange = change => {
        if (change > 0) {
            return { text: `▲ ${change.toFixed(1)}`, className: 'is-up' };
        }

        if (change < 0) {
            return { text: `▼ ${Math.abs(change).toFixed(1)}`, className: 'is-down' };
        }

        return { text: '● 0.0', className: 'is-flat' };
    };

    if (healthChartContent) {
        healthTooltip = document.createElement('div');
        healthTooltip.className = 'health-chart-tooltip';
        healthTooltip.id = 'healthChartTooltip';
        healthTooltip.setAttribute('role', 'tooltip');
        healthTooltip.setAttribute('aria-hidden', 'true');
        healthTooltipTitle = document.createElement('strong');
        healthTooltipTitle.className = 'health-chart-tooltip-title';
        healthTooltipTerm = document.createElement('span');
        healthTooltipTerm.className = 'health-chart-tooltip-term';
        const percentageRow = document.createElement('div');
        percentageRow.className = 'health-chart-tooltip-row health-chart-tooltip-percentage';
        const percentageLabel = document.createElement('span');
        percentageLabel.textContent = 'Health rate';
        healthTooltipPercentage = document.createElement('strong');
        percentageRow.append(percentageLabel, healthTooltipPercentage);
        const counts = document.createElement('div');
        counts.className = 'health-chart-tooltip-counts';

        [['all', 'All students'], ['normal', 'Normal students'], ['cwsn', 'CWSN students']].forEach(([group, label]) => {
            const row = document.createElement('div');
            row.className = 'health-chart-tooltip-row';
            const groupLabel = document.createElement('span');
            groupLabel.textContent = label;
            const count = document.createElement('strong');
            row.append(groupLabel, count);
            counts.append(row);
            healthTooltipCounts[group] = count;
        });

        healthTooltip.append(healthTooltipTitle, healthTooltipTerm, percentageRow, counts);
        document.body.append(healthTooltip);
    }

    if (healthNationalCurve) {
        nationalHealthTooltip = document.createElement('div');
        nationalHealthTooltip.className = 'health-chart-tooltip';
        nationalHealthTooltip.id = 'healthNationalTooltip';
        nationalHealthTooltip.setAttribute('role', 'tooltip');
        nationalHealthTooltip.setAttribute('aria-hidden', 'true');
        nationalHealthTooltipTitle = document.createElement('strong');
        nationalHealthTooltipTitle.className = 'health-chart-tooltip-title';
        nationalHealthTooltipContext = document.createElement('span');
        nationalHealthTooltipContext.className = 'health-chart-tooltip-term';

        const percentageRow = document.createElement('div');
        percentageRow.className = 'health-chart-tooltip-row health-chart-tooltip-percentage';
        const percentageLabel = document.createElement('span');
        percentageLabel.textContent = 'National percentage';
        nationalHealthTooltipPercentage = document.createElement('strong');
        percentageRow.append(percentageLabel, nationalHealthTooltipPercentage);

        const sampleSizeRow = document.createElement('div');
        sampleSizeRow.className = 'health-chart-tooltip-counts';
        const sampleSizeDetail = document.createElement('div');
        sampleSizeDetail.className = 'health-chart-tooltip-row';
        const sampleSizeLabel = document.createElement('span');
        sampleSizeLabel.textContent = 'National results';
        nationalHealthTooltipSampleSize = document.createElement('strong');
        sampleSizeDetail.append(sampleSizeLabel, nationalHealthTooltipSampleSize);
        sampleSizeRow.append(sampleSizeDetail);

        nationalHealthTooltip.append(
            nationalHealthTooltipTitle,
            nationalHealthTooltipContext,
            percentageRow,
            sampleSizeRow
        );
        document.body.append(nationalHealthTooltip);
    }

    if (classPerformanceChart) {
        classPerformanceTooltip = document.createElement('div');
        classPerformanceTooltip.className = 'health-chart-tooltip';
        classPerformanceTooltip.id = 'classPerformanceTooltip';
        classPerformanceTooltip.setAttribute('role', 'tooltip');
        classPerformanceTooltip.setAttribute('aria-hidden', 'true');
        classPerformanceTooltipTitle = document.createElement('strong');
        classPerformanceTooltipTitle.className = 'health-chart-tooltip-title';
        classPerformanceTooltipContext = document.createElement('span');
        classPerformanceTooltipContext.className = 'health-chart-tooltip-term';

        const percentageRow = document.createElement('div');
        percentageRow.className = 'health-chart-tooltip-row health-chart-tooltip-percentage';
        classPerformanceTooltipPercentageLabel = document.createElement('span');
        classPerformanceTooltipPercentage = document.createElement('strong');
        percentageRow.append(classPerformanceTooltipPercentageLabel, classPerformanceTooltipPercentage);

        const levelRow = document.createElement('div');
        levelRow.className = 'health-chart-tooltip-counts';
        const levelDetail = document.createElement('div');
        levelDetail.className = 'health-chart-tooltip-row';
        classPerformanceTooltipLevelLabel = document.createElement('span');
        classPerformanceTooltipLevel = document.createElement('strong');
        levelDetail.append(classPerformanceTooltipLevelLabel, classPerformanceTooltipLevel);
        classPerformanceTooltipChangeRow = document.createElement('div');
        classPerformanceTooltipChangeRow.className = 'health-chart-tooltip-row';
        classPerformanceTooltipChangeLabel = document.createElement('span');
        classPerformanceTooltipChange = document.createElement('strong');
        classPerformanceTooltipChangeRow.append(classPerformanceTooltipChangeLabel, classPerformanceTooltipChange);
        levelRow.append(levelDetail, classPerformanceTooltipChangeRow);

        classPerformanceTooltipBreakdown = document.createElement('div');
        classPerformanceTooltipBreakdown.className = 'class-performance-breakdown';
        classPerformanceTooltipCoverage = document.createElement('div');
        classPerformanceTooltipCoverage.className = 'health-chart-tooltip-counts class-performance-coverage';

        classPerformanceTooltip.append(
            classPerformanceTooltipTitle,
            classPerformanceTooltipContext,
            percentageRow,
            levelRow,
            classPerformanceTooltipCoverage,
            classPerformanceTooltipBreakdown
        );
        document.body.append(classPerformanceTooltip);
    }

    const hideHealthTooltip = () => {
        if (!healthTooltip) {
            return;
        }

        healthTooltip.classList.remove('is-visible');
        healthTooltip.setAttribute('aria-hidden', 'true');
        activeHealthBar = null;
    };

    const positionTooltip = (tooltip, x, y) => {
        const tooltipBounds = tooltip.getBoundingClientRect();
        const left = Math.max(8, Math.min(x, window.innerWidth - tooltipBounds.width - 8));
        const top = y + tooltipBounds.height + 8 > window.innerHeight
            ? Math.max(8, y - tooltipBounds.height - 12)
            : Math.max(8, y);

        tooltip.style.left = `${left}px`;
        tooltip.style.top = `${top}px`;
    };

    const hideNationalHealthTooltip = () => {
        if (!nationalHealthTooltip) {
            return;
        }

        nationalHealthTooltip.classList.remove('is-visible');
        nationalHealthTooltip.setAttribute('aria-hidden', 'true');
        activeNationalHealthPoint = null;
    };

    const showNationalHealthTooltip = (point, event) => {
        if (!nationalHealthTooltip) {
            return;
        }

        const percentage = Number(point.dataset.percentage).toFixed(1);
        const category = point.dataset.category;

        nationalHealthTooltipTitle.textContent = category;
        nationalHealthTooltipContext.textContent = 'National health distribution';
        nationalHealthTooltipPercentage.textContent = `${percentage}%`;
        nationalHealthTooltipSampleSize.textContent = nationalHealthSampleSize.toLocaleString();
        activeNationalHealthPoint = point;
        nationalHealthTooltip.setAttribute('aria-hidden', 'false');
        nationalHealthTooltip.classList.add('is-visible');

        const bounds = point.getBoundingClientRect();
        const x = Number.isFinite(event?.clientX) ? event.clientX + 14 : bounds.right + 10;
        const y = Number.isFinite(event?.clientY) ? event.clientY + 14 : bounds.top;

        positionTooltip(nationalHealthTooltip, x, y);
    };

    const showHealthTooltip = (bar, event) => {
        if (!healthTooltip || !healthChartContent) {
            return;
        }

        const categoryRows = Array.from(healthChartContent.querySelectorAll('.health-category'));
        const categoryRow = bar.closest('.health-category');
        const categoryIndex = categoryRows.indexOf(categoryRow);

        if (categoryIndex < 0) {
            return;
        }

        const period = bar.dataset.healthPeriod;
        const countKey = `${period}_count`;
        const termLabel = healthTermLabels[period] || (period === 'previous' ? 'Previous term' : 'Current term');
        const categoryLabel = categoryRow.querySelector('.health-category-label').textContent.trim();
        const groupCounts = {
            all: healthGroups.all?.[categoryIndex]?.[countKey] ?? 0,
            normal: healthGroups.normal?.[categoryIndex]?.[countKey] ?? 0,
            cwsn: healthGroups.cwsn?.[categoryIndex]?.[countKey] ?? 0,
        };
        const percentage = bar.querySelector('.health-bar-value').textContent;

        healthTooltipTitle.textContent = categoryLabel;
        healthTooltipTerm.textContent = termLabel;
        healthTooltipPercentage.textContent = percentage;

        Object.entries(groupCounts).forEach(([group, count]) => {
            healthTooltipCounts[group].textContent = Number(count).toLocaleString();
        });

        activeHealthBar = bar;
        healthTooltip.setAttribute('aria-hidden', 'false');
        healthTooltip.classList.add('is-visible');

        const bounds = bar.getBoundingClientRect();
        const x = Number.isFinite(event?.clientX) ? event.clientX + 14 : bounds.right + 10;
        const y = Number.isFinite(event?.clientY) ? event.clientY + 14 : bounds.top;

        positionTooltip(healthTooltip, x, y);
    };

    const hideClassPerformanceTooltip = () => {
        if (!classPerformanceTooltip) {
            return;
        }

        classPerformanceTooltip.classList.remove('is-visible');
        classPerformanceTooltip.setAttribute('aria-hidden', 'true');
        activeClassPerformanceSeries = null;
    };

    const classMinimumStudents = { normal: 10, cwsn: 3 };
    const isSmallClassSample = (group, value, students) => value !== null
        && students !== null
        && students < (classMinimumStudents[group] ?? classMinimumStudents.normal);

    const roundToTenth = value => Math.round(value * 10) / 10;
    const getClassTestName = test => Array.from(classTestSelect?.options ?? [])
        .find(option => option.value === String(test))?.textContent.trim() ?? '';
    const sumCounts = counts => Object.values(counts).reduce((total, count) => total + Number(count), 0);

    /**
     * What one class bar shows for the chosen indicator, fitness test and counting mode: its rate,
     * students tested, students at a good level, level counts and term change.
     */
    const getClassBarStats = (bar, metric, test = 'all', countBy = 'results') => {
        const empty = { value: null, students: null, goodStudents: null, counts: {}, change: null, level: '—' };

        if (!bar) {
            return empty;
        }

        const readNumber = key => {
            const raw = bar.dataset[key];

            return raw === undefined || raw === '' ? null : Number(raw);
        };
        const targetLevels = classPerformanceTargetLevels[metric] ?? [];
        let counts;
        let students;
        let goodStudents;
        let change;
        let studentsChange;
        const toNumberOrNull = raw => (raw === null || raw === undefined || raw === '' ? null : Number(raw));

        if (metric === 'fitness' && test !== 'all') {
            const entry = parseClassPerformanceCounts(bar.dataset.fitnessTests)[test];

            if (!entry) {
                return empty;
            }

            counts = entry.counts || {};
            students = Number((countBy === 'students' ? entry.complete_students : entry.students) ?? 0);
            goodStudents = Number(entry.fit_students ?? 0);
            change = toNumberOrNull(entry.change);
            studentsChange = toNumberOrNull(entry.students_change);
        } else {
            counts = parseClassPerformanceCounts(bar.dataset[`${metric}Counts`]);
            students = countBy === 'students' ? readNumber('completeStudents') : readNumber(`${metric}Students`);
            goodStudents = readNumber(metric === 'health' ? 'healthyStudents' : 'fitStudents');
            change = readNumber(`${metric}Change`);
            studentsChange = readNumber(metric === 'health' ? 'healthyStudentsChange' : 'fitStudentsChange');
        }

        const total = sumCounts(counts);

        if (total === 0) {
            return empty;
        }

        const targetTotal = targetLevels.reduce((sum, level) => sum + Number(counts[level] ?? 0), 0);
        const level = Object.entries(counts).reduce((best, entry) => (best === null || Number(entry[1]) > Number(best[1]) ? entry : best), null)?.[0] ?? '—';
        const byStudents = countBy === 'students';
        const value = byStudents
            ? (students ? roundToTenth((goodStudents / students) * 100) : null)
            : roundToTenth((targetTotal / total) * 100);

        return {
            value,
            students,
            goodStudents,
            counts,
            targetTotal,
            total,
            change: byStudents ? studentsChange : change,
            level,
            coverage: {
                enrolled: readNumber('enrolledStudents'),
                tested: readNumber('testedStudents'),
                complete: readNumber('completeStudents'),
                required: readNumber('requiredTests'),
            },
        };
    };

    const showClassPerformanceTooltip = (series, event) => {
        const bar = series.querySelector('.class-performance-bar');

        if (!classPerformanceTooltip || !bar) {
            return;
        }

        const metric = classMetricSelect.value;
        const countBy = classCountSelect?.value || 'results';
        const test = classTestSelect?.value || 'all';
        const stats = getClassBarStats(bar, metric, test, countBy);
        const value = stats.value;

        if (value === null) {
            return;
        }

        const className = series.dataset.className;
        const groupLabel = series.dataset.group === 'cwsn' ? 'CWSN' : 'Normal';
        const testName = metric === 'fitness' && test !== 'all' ? getClassTestName(test) || '' : '';
        const rateLabel = countBy === 'students'
            ? (metric === 'health' ? 'Healthy students' : (testName ? 'Students at L5–L7' : 'Fit students'))
            : (metric === 'health' ? 'Healthy BMI results' : 'Results at L5–L7');
        const levelLabel = metric === 'health' ? 'Health category' : 'Fitness level';
        const level = stats.level;
        const percentage = countBy === 'students'
            ? `${stats.goodStudents} of ${stats.students} (${value.toFixed(1)}%)`
            : `${value.toFixed(1)}%`;

        classPerformanceTooltipTitle.textContent = className;
        const students = stats.students;
        const studentText = students === null
            ? ''
            : ` · ${students} ${students === 1 ? 'student' : 'students'}`;
        const smallText = isSmallClassSample(series.dataset.group, value, students) ? ' · too few to rank' : '';
        classPerformanceTooltipContext.textContent = `${groupLabel}${testName ? ` · ${testName}` : ''}${studentText}${smallText}`;
        classPerformanceTooltipPercentageLabel.textContent = rateLabel;
        classPerformanceTooltipPercentage.textContent = percentage;
        classPerformanceTooltipLevelLabel.textContent = levelLabel;
        classPerformanceTooltipLevel.textContent = level;

        const previousTerm = classPerformanceChart?.dataset.previousTerm || '';
        classPerformanceTooltipChangeRow.hidden = stats.change === null || previousTerm === '';

        if (!classPerformanceTooltipChangeRow.hidden) {
            const change = formatClassPerformanceChange(stats.change);
            classPerformanceTooltipChangeLabel.textContent = `Change vs ${previousTerm}`;
            classPerformanceTooltipChange.textContent = `${change.text} pts`;
            classPerformanceTooltipChange.className = `class-performance-change-value ${change.className}`;
        }

        const coverage = stats.coverage;
        const coverageRows = [];
        const addCoverageRow = (label, text) => {
            const line = document.createElement('div');
            line.className = 'health-chart-tooltip-row';
            const labelElement = document.createElement('span');
            labelElement.textContent = label;
            const valueElement = document.createElement('strong');
            valueElement.textContent = text;
            line.append(labelElement, valueElement);
            coverageRows.push(line);
        };

        if (coverage.enrolled) {
            addCoverageRow('Tested', `${coverage.tested ?? 0} of ${coverage.enrolled} students`);
            addCoverageRow(`Completed ${describeRequiredTests(coverage.required)}`, `${coverage.complete ?? 0} of ${coverage.enrolled}`);
        }

        classPerformanceTooltipCoverage.hidden = coverageRows.length === 0;
        classPerformanceTooltipCoverage.replaceChildren(...coverageRows);

        const countEntries = Object.entries(stats.counts);
        const countTotal = countEntries.reduce((total, [, count]) => total + Number(count), 0);
        const breakdownRows = countEntries.map(([countLevel, count]) => {
            const row = document.createElement('div');
            row.className = 'class-performance-breakdown-row';
            row.classList.toggle('is-target', classPerformanceTargetLevels[metric].includes(countLevel));
            const name = document.createElement('span');
            name.textContent = countLevel;
            const track = document.createElement('i');
            const fill = document.createElement('b');
            fill.style.width = `${countTotal > 0 ? (Number(count) / countTotal) * 100 : 0}%`;
            track.append(fill);
            const amount = document.createElement('strong');
            amount.textContent = `${count} (${countTotal > 0 ? ((Number(count) / countTotal) * 100).toFixed(1) : '0.0'}%)`;
            row.append(name, track, amount);

            return row;
        });

        classPerformanceTooltipBreakdown.hidden = breakdownRows.length === 0;
        classPerformanceTooltipBreakdown.replaceChildren(...breakdownRows);

        bar.setAttribute('aria-label', `${className}, ${groupLabel}, ${rateLabel} ${percentage}, ${levelLabel} ${level}`);
        activeClassPerformanceSeries = series;
        classPerformanceTooltip.setAttribute('aria-hidden', 'false');
        classPerformanceTooltip.classList.add('is-visible');

        const bounds = series.getBoundingClientRect();
        const x = Number.isFinite(event?.clientX) ? event.clientX + 14 : bounds.right + 10;
        const y = Number.isFinite(event?.clientY) ? event.clientY + 14 : bounds.top;

        positionTooltip(classPerformanceTooltip, x, y);
    };

    const computeDynamicScale = (values, hasResults) => {
        const maximumPercentage = values.reduce((maximum, value) => Math.max(maximum, value), 0);
        const scaleMaximum = hasResults
            ? Math.min(100, Math.ceil((maximumPercentage + 10) / 10) * 10)
            : 100;
        const axisTickValues = [];

        for (let value = scaleMaximum; value >= 0; value -= 10) {
            axisTickValues.push(value);
        }

        return { scaleMaximum, axisTickValues };
    };

    const buildSmoothCurvePath = points => {
        let pathData = `M ${points[0].x} ${points[0].y}`;

        for (let index = 0; index < points.length - 1; index++) {
            const previous = points[Math.max(0, index - 1)];
            const current = points[index];
            const next = points[index + 1];
            const following = points[Math.min(points.length - 1, index + 2)];
            const controlOne = {
                x: current.x + ((next.x - previous.x) * 0.4) / 6,
                y: current.y + ((next.y - previous.y) * 0.4) / 6,
            };
            const controlTwo = {
                x: next.x - ((following.x - current.x) * 0.4) / 6,
                y: next.y - ((following.y - current.y) * 0.4) / 6,
            };

            pathData += ` C ${controlOne.x} ${controlOne.y}, ${controlTwo.x} ${controlTwo.y}, ${next.x} ${next.y}`;
        }

        return pathData;
    };

    const renderNationalHealthCurve = (chartContent, scaleMaximum, hasResults) => {
        if (!healthNationalCurve || !chartContent) {
            return;
        }

        const categoryRows = Array.from(chartContent.querySelectorAll('.health-category'))
            .filter(row => !row.hidden);
        const hasNationalData = hasResults
            && nationalHealthSampleSize > 0
            && nationalHealthPercentages.length === 4
            && nationalHealthPercentages.every(Number.isFinite)
            && categoryRows.length === 4;

        if (!hasNationalData) {
            healthNationalCurve.replaceChildren();
            healthNationalCurve.toggleAttribute('hidden', true);

            if (healthNationalLegend) {
                healthNationalLegend.hidden = true;
            }

            return;
        }

        healthNationalCurve.toggleAttribute('hidden', false);

        if (healthNationalLegend) {
            healthNationalLegend.hidden = false;
        }

        const curveBounds = healthNationalCurve.getBoundingClientRect();
        const width = curveBounds.width;
        const height = curveBounds.height;

        if (width <= 0 || height <= 0) {
            healthNationalCurve.toggleAttribute('hidden', true);

            if (healthNationalLegend) {
                healthNationalLegend.hidden = true;
            }

            return;
        }

        healthNationalCurve.setAttribute('viewBox', `0 0 ${width} ${height}`);
        const points = categoryRows.map((row, index) => {
            const categoryBounds = row.getBoundingClientRect();

            return {
                category: row.querySelector('.health-category-label').textContent.trim(),
                percentage: nationalHealthPercentages[index],
                x: categoryBounds.left + categoryBounds.width / 2 - curveBounds.left,
                y: height - (nationalHealthPercentages[index] / scaleMaximum) * height,
            };
        });
        const curvePath = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        curvePath.setAttribute('d', buildSmoothCurvePath(points));
        const nationalPoints = points.map(point => {
            const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
            circle.setAttribute('class', 'health-national-point');
            circle.setAttribute('cx', String(point.x));
            circle.setAttribute('cy', String(point.y));
            circle.setAttribute('r', '5');
            circle.setAttribute('fill', '#009d40');
            circle.setAttribute('stroke', '#ffcc00');
            circle.setAttribute('stroke-width', '2');
            circle.setAttribute('role', 'img');
            circle.setAttribute('tabindex', '0');
            circle.setAttribute('aria-describedby', 'healthNationalTooltip');
            circle.setAttribute('aria-label', `National ${point.category}: ${point.percentage.toFixed(1)}%`);
            circle.dataset.category = point.category;
            circle.dataset.percentage = String(point.percentage);

            return circle;
        });

        healthNationalCurve.replaceChildren(curvePath, ...nationalPoints);
    };

    /**
     * Writes a graph's plain-language reading at the end of its footer, after the panel's "how to read" note,
     * and is called again whenever the graph redraws, so the reading follows the filters.
     * **Text** between double asterisks is shown in bold; it is built as elements, never as HTML.
     * Example: setGraphInterpretation(panel, '**63.5%** of health results are in the healthy BMI range.').
     */
    const setGraphInterpretation = (panel, text) => {
        if (!panel) {
            return;
        }

        let line = panel.querySelector(':scope > [data-graph-interpretation]');

        if (!line) {
            line = document.createElement('div');
            line.className = 'panel-insight graph-interpretation';
            line.dataset.graphInterpretation = '';
            line.setAttribute('aria-live', 'polite');
            panel.append(line);
        }

        const icon = document.createElement('span');
        const body = document.createElement('span');

        icon.className = 'insight-check';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = 'i';
        String(text || '').split(/(\*\*[^*]+\*\*)/).filter(Boolean).forEach(part => {
            if (part.startsWith('**') && part.endsWith('**')) {
                const figure = document.createElement('strong');

                figure.textContent = part.slice(2, -2);
                body.append(figure);
            } else {
                body.append(document.createTextNode(part));
            }
        });

        line.replaceChildren(icon, body);
        line.hidden = !text;
    };

    const formatPercent = value => `${Number(value || 0).toFixed(1)}%`;

    /**
     * Compares two percentages in words, for joining before the older figure.
     * Example: describeChange(63.5, 55.2) → 'up **8.3 points** from'.
     */
    const describeChange = (current, previous) => {
        const difference = Math.round((Number(current) - Number(previous)) * 10) / 10;

        if (Math.abs(difference) < 0.1) {
            return 'the same as';
        }

        return `${difference > 0 ? 'up' : 'down'} **${Math.abs(difference).toFixed(1)} points** from`;
    };

    const studentGroupWords = { all: 'all students', normal: 'normal students', cwsn: 'CWSN students' };

    /**
     * Health indicator: the healthy share this term, its change since last term, the largest group outside the
     * healthy range and, when available, the national healthy share.
     */
    const interpretHealthChart = (group, categories, hasResults, hasNationalData) => {
        const panel = document.querySelector('.health-panel');
        const groupWords = studentGroupWords[group] || 'all students';

        if (!hasResults || categories.length === 0) {
            setGraphInterpretation(panel, `No health results are recorded for ${groupWords} in this academic year yet.`);

            return;
        }

        const healthy = categories.find(category => category.label === 'Healthy') || categories[1] || categories[0];
        const others = categories.filter(category => category !== healthy);
        const concern = others.reduce((largest, category) => (Number(category.current) > Number(largest.current) ? category : largest), others[0]);
        const hasPrevious = categories.some(category => Number(category.previous_count) > 0);
        const currentTerm = healthTermLabels.current || 'the current term';
        const previousTerm = healthTermLabels.previous || 'the previous term';
        let text = `**${formatPercent(healthy.current)}** of health results for ${groupWords} are in the healthy BMI range in ${currentTerm}`;

        if (hasPrevious) {
            text += `, ${describeChange(healthy.current, healthy.previous)} **${formatPercent(healthy.previous)}** in ${previousTerm}`;
        }

        text += '.';

        if (concern && Number(concern.current) > 0) {
            text += ` The largest group outside the healthy range is **${concern.label}** at **${formatPercent(concern.current)}**.`;
        }

        if (hasNationalData && group === 'all') {
            text += ` Nationally, **${formatPercent(nationalHealthPercentages[1])}** are healthy.`;
        }

        setGraphInterpretation(panel, text);
    };

    const updateHealthChart = group => {
        const categories = healthGroups[group] || healthGroups.all || [];
        const chartContent = document.querySelector('.health-chart-content');
        const chartGrid = chartContent?.querySelector('.health-chart-grid');
        let emptyState = chartContent?.querySelector('[data-health-empty]');

        if (!chartContent) {
            return;
        }

        if (!emptyState) {
            emptyState = document.createElement('p');
            emptyState.className = 'fitness-test-note health-chart-empty';
            emptyState.dataset.healthEmpty = '';
            chartContent.append(emptyState);
        }

        const hasResults = categories.some(category => category.previous_count > 0 || category.current_count > 0);
        const hasNationalData = nationalHealthSampleSize > 0
            && nationalHealthPercentages.length === 4
            && nationalHealthPercentages.every(Number.isFinite);
        const healthValues = categories.flatMap(category => [Number(category.previous), Number(category.current)]);
        const { scaleMaximum, axisTickValues } = computeDynamicScale(
            hasNationalData ? [...healthValues, ...nationalHealthPercentages] : healthValues,
            hasResults
        );
        interpretHealthChart(group, categories, hasResults, hasNationalData);
        healthChartScaleMaximum = scaleMaximum;
        healthChartHasResults = hasResults;
        const chartAxis = chartContent.parentElement?.querySelector('.chart-axis');
        const categoryRows = document.querySelectorAll('.health-category');

        chartAxis?.replaceChildren(...axisTickValues.map(value => {
            const label = document.createElement('span');
            label.textContent = `${value}%`;

            return label;
        }));
        chartGrid?.style.setProperty('--health-grid-step', `${100 / (axisTickValues.length - 1)}%`);

        emptyState.hidden = hasResults;
        emptyState.textContent = group === 'all'
            ? 'No health test results are available for this academic year.'
            : `No ${group === 'cwsn' ? 'CWSN' : 'normal-student'} health results are available for this academic year.`;
        chartGrid?.toggleAttribute('hidden', !hasResults);

        categoryRows.forEach((row, index) => {
            const category = categories[index];
            row.hidden = !hasResults;

            if (!hasResults || !category) {
                return;
            }

            const previousBar = row.querySelector('.health-bar--previous');
            const currentBar = row.querySelector('.health-bar--current');
            const previousPercentage = Number(category.previous).toFixed(1);
            const currentPercentage = Number(category.current).toFixed(1);
            const categoryLabel = row.querySelector('.health-category-label').textContent.trim();
            const previousCounts = {
                all: healthGroups.all?.[index]?.previous_count ?? category.previous_count,
                normal: healthGroups.normal?.[index]?.previous_count ?? 0,
                cwsn: healthGroups.cwsn?.[index]?.previous_count ?? 0,
            };
            const currentCounts = {
                all: healthGroups.all?.[index]?.current_count ?? category.current_count,
                normal: healthGroups.normal?.[index]?.current_count ?? 0,
                cwsn: healthGroups.cwsn?.[index]?.current_count ?? 0,
            };

            if (previousBar) {
                previousBar.style.setProperty('--bar-height', `${Number(category.previous) / scaleMaximum * 100}%`);
                previousBar.querySelector('.health-bar-value').textContent = `${previousPercentage}%`;
                previousBar.setAttribute('aria-label', `${healthTermLabels.previous || 'Previous term'}, ${categoryLabel}: ${previousPercentage}%; all students ${Number(previousCounts.all).toLocaleString()}, normal students ${Number(previousCounts.normal).toLocaleString()}, CWSN students ${Number(previousCounts.cwsn).toLocaleString()}`);
            }

            currentBar.style.setProperty('--bar-height', `${Number(category.current) / scaleMaximum * 100}%`);
            currentBar.querySelector('.health-bar-value').textContent = `${currentPercentage}%`;
            currentBar.setAttribute('aria-label', `${healthTermLabels.current || 'Current term'}, ${categoryLabel}: ${currentPercentage}%; all students ${Number(currentCounts.all).toLocaleString()}, normal students ${Number(currentCounts.normal).toLocaleString()}, CWSN students ${Number(currentCounts.cwsn).toLocaleString()}`);
        });

        renderNationalHealthCurve(chartContent, scaleMaximum, hasResults);
    };

    /**
     * Skill level distribution (normal students: L1–L7) and CWSN fitness zone by skill (NI / AFZ / HFZ):
     * the good and weak shares over the skills shown, plus the strongest skill and the one that needs most work.
     * Counts come from each skill row's data attributes, so the reading matches the bars exactly.
     */
    const interpretSkillPanel = (panel, skill) => {
        if (!panel) {
            return;
        }

        const isCwsn = panel.hasAttribute('data-cwsn-skill-panel');
        const goodWords = isCwsn ? 'in the Healthy Fitness Zone (HFZ)' : 'at the good levels L5–L7';
        const weakWords = isCwsn ? 'in Needs Improvement (NI)' : 'at the lowest levels L1–L2';
        const skills = Array.from(panel.querySelectorAll('.fitness-skill-category'))
            .filter(row => skill === 'all' || row.dataset.fitnessSkill === skill)
            .map(row => {
                const good = Number(isCwsn ? row.dataset.hfzCount : row.dataset.highCount) || 0;
                const weak = Number(isCwsn ? row.dataset.niCount : row.dataset.lowCount) || 0;
                const middle = Number(isCwsn ? row.dataset.afzCount : row.dataset.middleCount) || 0;

                return { name: row.querySelector('.skill-name')?.textContent.trim() || '', good, weak, total: good + weak + middle };
            })
            .filter(entry => entry.total > 0)
            .map(entry => ({ ...entry, rate: (entry.good / entry.total) * 100 }));

        if (skills.length === 0) {
            setGraphInterpretation(panel, `No ${isCwsn ? 'benchmarked CWSN' : 'normal-student'} fitness results are available for this selection yet.`);

            return;
        }

        const good = skills.reduce((sum, entry) => sum + entry.good, 0);
        const weak = skills.reduce((sum, entry) => sum + entry.weak, 0);
        const total = skills.reduce((sum, entry) => sum + entry.total, 0);
        const resultsWords = isCwsn ? 'CWSN fitness results' : 'normal-student fitness results';
        let text = skills.length === 1
            ? `In **${skills[0].name}**, **${formatPercent((good / total) * 100)}** of ${resultsWords} are ${goodWords} and **${formatPercent((weak / total) * 100)}** are ${weakWords}.`
            : `Across all skills, **${formatPercent((good / total) * 100)}** of ${resultsWords} are ${goodWords} and **${formatPercent((weak / total) * 100)}** are ${weakWords}.`;

        if (skills.length > 1) {
            const ranked = [...skills].sort((first, second) => second.rate - first.rate);
            const strongest = ranked[0];
            const weakest = ranked[ranked.length - 1];

            text += ` Strongest skill: **${strongest.name}** (**${formatPercent(strongest.rate)}**). Needs the most work: **${weakest.name}** (**${formatPercent(weakest.rate)}**).`;
        }

        setGraphInterpretation(panel, text);
    };

    const updateFitnessChart = (skill, panel = document.querySelector('[data-fitness-skill-panel]')) => {
        const categoryButtons = panel?.querySelectorAll('.fitness-skill-category') || [];
        const activeCategory = panel?.querySelector('.fitness-skill-category[aria-expanded="true"]');

        categoryButtons.forEach(button => {
            button.hidden = skill !== 'all' && button.dataset.fitnessSkill !== skill;
        });

        if (activeCategory && skill !== 'all' && activeCategory.dataset.fitnessSkill !== skill) {
            panel.querySelector('[data-skill-details]').hidden = true;
            categoryButtons.forEach(button => button.setAttribute('aria-expanded', 'false'));
        }

        interpretSkillPanel(panel, skill);
    };

    document.querySelectorAll('[data-chart-filter]').forEach(filter => {
        const toggle = filter.querySelector('[data-chart-filter-toggle]');
        const menu = filter.querySelector('[data-chart-filter-menu]');
        const options = menu.querySelectorAll('[data-filter-option]');
        const label = filter.querySelector('[data-chart-filter-label]');

        const setOpen = isOpen => {
            menu.hidden = !isOpen;
            toggle.setAttribute('aria-expanded', String(isOpen));
        };

        toggle.addEventListener('click', () => {
            const isOpening = menu.hidden;
            setOpen(isOpening);

            if (isOpening) {
                menu.querySelector('[aria-pressed="true"]')?.focus();
            }
        });

        options.forEach(option => {
            option.addEventListener('click', () => {
                const selectedFilter = option.dataset.filterOption;

                options.forEach(filterOption => {
                    filterOption.setAttribute('aria-pressed', String(filterOption === option));
                });
                label.textContent = option.textContent.trim();

                if (filter.dataset.chartFilter === 'health') {
                    updateHealthChart(selectedFilter);
                } else if (filter.dataset.chartFilter === 'fitness' || filter.dataset.chartFilter === 'cwsn-skills') {
                    updateFitnessChart(selectedFilter, filter.closest('[data-fitness-skill-panel]'));
                } else if (filter.dataset.chartFilter === 'fitness-levels') {
                    updateFitnessLevelChart(selectedFilter);
                    loadFitnessNationalData(selectedFilter);
                } else if (filter.dataset.chartFilter === 'cwsn-indicator') {
                    loadCwsnIndicatorData(selectedFilter, option.textContent.trim());
                }

                setOpen(false);
                toggle.focus();
            });
        });

        document.addEventListener('click', event => {
            if (!filter.contains(event.target)) {
                setOpen(false);
            }
        });

        menu.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                setOpen(false);
                toggle.focus();
            }
        });
    });

    updateHealthChart('all');
    document.querySelectorAll('[data-fitness-skill-panel]').forEach(panel => updateFitnessChart('all', panel));

    window.addEventListener('resize', () => {
        if (healthChartContent) {
            renderNationalHealthCurve(healthChartContent, healthChartScaleMaximum, healthChartHasResults);
        }
    }, { passive: true });

    const fitnessLevelData = analyticsDashboardData.fitnessLevels || {};
    const fitnessLevelNames = ['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'];
    const fitnessLevelContent = document.querySelector('.fitness-level-chart-content');
    const fitnessNationalCurve = document.getElementById('fitnessNationalCurve');
    const fitnessNationalLegend = document.getElementById('fitnessNationalLegend');
    const fitnessNationalStatus = document.getElementById('fitnessNationalStatus');
    const fitnessNationalUrl = analyticsDashboardData.nationalFitnessUrl || null;

    console.log('fitnessNationalUrl', fitnessNationalUrl)

    const fitnessAcademicYear = analyticsDashboardData.academicYear || '';
    const fitnessLevelState = {
        skill: 'all',
        scaleMaximum: 100,
        hasResults: false,
        percentages: { previous: [], current: [] },
        counts: { previous: [], current: [] },
        national: null,
    };
    let fitnessNationalRequestId = 0;
    let fitnessLevelTooltip;
    let fitnessLevelTooltipTitle;
    let fitnessLevelTooltipTerm;
    let fitnessLevelTooltipPercentage;
    let fitnessLevelTooltipCount;
    let activeFitnessLevelTarget = null;

    const fitnessTermLabel = period => fitnessLevelData[`${period}_term`]
        || (period === 'previous' ? 'Previous term' : 'Current term');

    const fitnessLevelCounts = (period, skill) => {
        const periodCounts = fitnessLevelData.counts?.[period] || {};
        const skills = skill === 'all' ? Object.keys(periodCounts) : [skill];

        return fitnessLevelNames.map(level => skills.reduce(
            (total, skillName) => total + Number(periodCounts[skillName]?.[level] || 0),
            0
        ));
    };

    const toLevelPercentages = counts => {
        const total = counts.reduce((sum, count) => sum + count, 0);

        return counts.map(count => (total > 0 ? Math.round((count / total) * 1000) / 10 : 0));
    };

    const setFitnessNationalStatus = message => {
        if (!fitnessNationalStatus) {
            return;
        }

        fitnessNationalStatus.textContent = message || '';
        fitnessNationalStatus.hidden = !message;
    };

    const hasFitnessNationalData = () => {
        const national = fitnessLevelState.national;

        return Boolean(national)
            && national.skill === fitnessLevelState.skill
            && national.sampleSize > 0
            && national.percentages.length === fitnessLevelNames.length
            && national.percentages.every(Number.isFinite);
    };

    const renderFitnessNationalCurve = () => {
        if (!fitnessNationalCurve || !fitnessLevelContent) {
            return;
        }

        const columns = Array.from(fitnessLevelContent.querySelectorAll('.fitness-level-column'))
            .filter(column => !column.hidden);
        const hideCurve = () => {
            fitnessNationalCurve.replaceChildren();
            fitnessNationalCurve.toggleAttribute('hidden', true);

            if (fitnessNationalLegend) {
                fitnessNationalLegend.hidden = true;
            }
        };

        if (!fitnessLevelState.hasResults || !hasFitnessNationalData() || columns.length !== fitnessLevelNames.length) {
            hideCurve();

            return;
        }

        fitnessNationalCurve.toggleAttribute('hidden', false);

        if (fitnessNationalLegend) {
            fitnessNationalLegend.hidden = false;
        }

        const curveBounds = fitnessNationalCurve.getBoundingClientRect();
        const width = curveBounds.width;
        const height = curveBounds.height;

        if (width <= 0 || height <= 0) {
            hideCurve();

            return;
        }

        const nationalPercentages = fitnessLevelState.national.percentages;
        fitnessNationalCurve.setAttribute('viewBox', `0 0 ${width} ${height}`);
        const points = columns.map((column, index) => {
            const columnBounds = column.getBoundingClientRect();

            return {
                level: fitnessLevelNames[index],
                percentage: nationalPercentages[index],
                x: columnBounds.left + columnBounds.width / 2 - curveBounds.left,
                y: height - (nationalPercentages[index] / fitnessLevelState.scaleMaximum) * height,
            };
        });
        const curvePath = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        curvePath.setAttribute('d', buildSmoothCurvePath(points));
        const nationalPoints = points.map(point => {
            const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
            circle.setAttribute('class', 'health-national-point');
            circle.setAttribute('cx', String(point.x));
            circle.setAttribute('cy', String(point.y));
            circle.setAttribute('r', '5');
            circle.setAttribute('fill', '#009d40');
            circle.setAttribute('stroke', '#ffcc00');
            circle.setAttribute('stroke-width', '2');
            circle.setAttribute('role', 'img');
            circle.setAttribute('tabindex', '0');
            circle.setAttribute('aria-describedby', 'fitnessLevelTooltip');
            circle.setAttribute('aria-label', `National ${point.level}: ${point.percentage.toFixed(1)}%`);
            circle.dataset.level = point.level;
            circle.dataset.percentage = String(point.percentage);

            return circle;
        });

        fitnessNationalCurve.replaceChildren(curvePath, ...nationalPoints);
    };

    /**
     * Level distribution: the share of results at L5–L7 this term, its change since last term, the most common
     * level and, once loaded, the national share at L5–L7.
     */
    const interpretFitnessLevelChart = (skill, previousCounts, currentCounts) => {
        const panel = document.querySelector('.fitness-level-panel');
        const sum = values => values.reduce((total, value) => total + value, 0);
        const currentTotal = sum(currentCounts);
        const previousTotal = sum(previousCounts);
        const resultsWords = skill === 'all' ? 'normal-student fitness results' : `${skill} results`;

        if (currentTotal === 0 && previousTotal === 0) {
            setGraphInterpretation(panel, `No ${resultsWords} are available for this academic year yet.`);

            return;
        }

        if (currentTotal === 0) {
            setGraphInterpretation(panel, `No ${resultsWords} are recorded in ${fitnessTermLabel('current')} yet; the bars show ${fitnessTermLabel('previous')} only.`);

            return;
        }

        const currentGood = (sum(currentCounts.slice(4)) / currentTotal) * 100;
        const mostCommonIndex = currentCounts.indexOf(Math.max(...currentCounts));
        let text = `**${formatPercent(currentGood)}** of ${resultsWords} are at the good levels L5–L7 in ${fitnessTermLabel('current')}`;

        if (previousTotal > 0) {
            const previousGood = (sum(previousCounts.slice(4)) / previousTotal) * 100;

            text += `, ${describeChange(currentGood, previousGood)} **${formatPercent(previousGood)}** in ${fitnessTermLabel('previous')}`;
        }

        text += `. The most common level is **${fitnessLevelNames[mostCommonIndex]}** (**${formatPercent((currentCounts[mostCommonIndex] / currentTotal) * 100)}** of results).`;

        if (hasFitnessNationalData()) {
            const nationalGood = sum((fitnessLevelState.national.percentages || []).slice(4).map(Number));

            text += ` Nationally, **${formatPercent(nationalGood)}** are at L5–L7.`;
        }

        setGraphInterpretation(panel, text);
    };

    const updateFitnessLevelChart = skill => {
        if (!fitnessLevelContent) {
            return;
        }

        const previousCounts = fitnessLevelCounts('previous', skill);
        const currentCounts = fitnessLevelCounts('current', skill);
        const previousPercentages = toLevelPercentages(previousCounts);
        const currentPercentages = toLevelPercentages(currentCounts);
        const hasResults = [...previousCounts, ...currentCounts].some(count => count > 0);

        fitnessLevelState.skill = skill;
        fitnessLevelState.hasResults = hasResults;
        fitnessLevelState.percentages = { previous: previousPercentages, current: currentPercentages };
        fitnessLevelState.counts = { previous: previousCounts, current: currentCounts };
        interpretFitnessLevelChart(skill, previousCounts, currentCounts);

        const nationalValues = hasFitnessNationalData() ? fitnessLevelState.national.percentages : [];
        const { scaleMaximum, axisTickValues } = computeDynamicScale(
            [...previousPercentages, ...currentPercentages, ...nationalValues],
            hasResults
        );
        fitnessLevelState.scaleMaximum = scaleMaximum;

        const chartAxis = fitnessLevelContent.parentElement?.querySelector('.chart-axis');
        const chartGrid = fitnessLevelContent.querySelector('.health-chart-grid');
        const emptyState = fitnessLevelContent.querySelector('[data-fitness-level-empty]');

        chartAxis?.replaceChildren(...axisTickValues.map(value => {
            const label = document.createElement('span');
            label.textContent = `${value}%`;

            return label;
        }));
        chartGrid?.style.setProperty('--health-grid-step', `${100 / (axisTickValues.length - 1)}%`);
        chartGrid?.toggleAttribute('hidden', !hasResults);

        if (emptyState) {
            emptyState.hidden = hasResults;
            emptyState.textContent = skill === 'all'
                ? 'No fitness test results are available for this academic year.'
                : `No ${skill} results are available for this academic year.`;
        }

        fitnessLevelContent.querySelectorAll('.fitness-level-column').forEach((column, index) => {
            column.hidden = !hasResults;

            column.querySelectorAll('[data-fitness-period]').forEach(bar => {
                const period = bar.dataset.fitnessPeriod;
                const percentage = fitnessLevelState.percentages[period][index] || 0;
                const count = fitnessLevelState.counts[period][index] || 0;
                const percentageText = `${percentage.toFixed(1)}%`;

                bar.style.setProperty('--bar-height', `${(percentage / scaleMaximum) * 100}%`);
                bar.setAttribute('aria-label', `${fitnessTermLabel(period)}, ${fitnessLevelNames[index]}: ${percentageText}, ${count.toLocaleString()} results`);
            });
        });

        renderFitnessNationalCurve();
    };

    const loadFitnessNationalData = async skill => {
        if (!fitnessLevelContent || !fitnessNationalUrl || !fitnessAcademicYear || !fitnessLevelData.skills?.length) {
            return;
        }

        const requestId = ++fitnessNationalRequestId;
        const params = new URLSearchParams({ academic_year: fitnessAcademicYear });

        if (skill !== 'all') {
            params.set('skill', skill);
        }

        fitnessLevelState.national = null;
        renderFitnessNationalCurve();
        setFitnessNationalStatus('Loading national data…');

        try {
            const response = await fetch(`${fitnessNationalUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            console.log(response);

            if (!response.ok) {
                throw new Error(`National fitness data returned HTTP ${response.status}`);
            }

            const result = await response.json();

            if (requestId !== fitnessNationalRequestId) {
                return;
            }

            fitnessLevelState.national = {
                skill,
                percentages: Array.isArray(result.percentages) ? result.percentages.map(Number) : [],
                sampleSize: Number(result.sample_size || 0),
            };
            setFitnessNationalStatus(hasFitnessNationalData() ? '' : 'National data is not available for this selection.');
            updateFitnessLevelChart(fitnessLevelState.skill);
        } catch (error) {
            if (requestId !== fitnessNationalRequestId) {
                return;
            }

            console.error('Failed to load national fitness data:', error);
            setFitnessNationalStatus('National data could not be loaded.');
        }
    };

    if (fitnessLevelContent) {
        fitnessLevelTooltip = document.createElement('div');
        fitnessLevelTooltip.className = 'health-chart-tooltip';
        fitnessLevelTooltip.id = 'fitnessLevelTooltip';
        fitnessLevelTooltip.setAttribute('role', 'tooltip');
        fitnessLevelTooltip.setAttribute('aria-hidden', 'true');
        fitnessLevelTooltipTitle = document.createElement('strong');
        fitnessLevelTooltipTitle.className = 'health-chart-tooltip-title';
        fitnessLevelTooltipTerm = document.createElement('span');
        fitnessLevelTooltipTerm.className = 'health-chart-tooltip-term';
        const percentageRow = document.createElement('div');
        percentageRow.className = 'health-chart-tooltip-row health-chart-tooltip-percentage';
        const percentageLabel = document.createElement('span');
        percentageLabel.textContent = 'Share of results';
        fitnessLevelTooltipPercentage = document.createElement('strong');
        percentageRow.append(percentageLabel, fitnessLevelTooltipPercentage);
        const countRows = document.createElement('div');
        countRows.className = 'health-chart-tooltip-counts';
        const countRow = document.createElement('div');
        countRow.className = 'health-chart-tooltip-row';
        const countLabel = document.createElement('span');
        countLabel.textContent = 'Results';
        fitnessLevelTooltipCount = document.createElement('strong');
        countRow.append(countLabel, fitnessLevelTooltipCount);
        countRows.append(countRow);
        fitnessLevelTooltip.append(fitnessLevelTooltipTitle, fitnessLevelTooltipTerm, percentageRow, countRows);
        document.body.append(fitnessLevelTooltip);

        const hideFitnessLevelTooltip = () => {
            fitnessLevelTooltip.classList.remove('is-visible');
            fitnessLevelTooltip.setAttribute('aria-hidden', 'true');
            activeFitnessLevelTarget = null;
        };

        const getFitnessLevelTarget = target => (target instanceof Element
            ? target.closest('.fitness-level-chart-content .health-bar, #fitnessNationalCurve .health-national-point')
            : null);

        const showFitnessLevelTooltip = (target, event) => {
            const skillLabel = fitnessLevelState.skill === 'all' ? 'All skills' : fitnessLevelState.skill;

            if (target.classList.contains('health-national-point')) {
                fitnessLevelTooltipTitle.textContent = `${target.dataset.level} · ${skillLabel}`;
                fitnessLevelTooltipTerm.textContent = `National (${fitnessAcademicYear})`;
                fitnessLevelTooltipPercentage.textContent = `${Number(target.dataset.percentage).toFixed(1)}%`;
                fitnessLevelTooltipCount.textContent = `${Number(fitnessLevelState.national?.sampleSize || 0).toLocaleString()} total`;
            } else {
                const column = target.closest('.fitness-level-column');
                const columns = Array.from(fitnessLevelContent.querySelectorAll('.fitness-level-column'));
                const index = columns.indexOf(column);
                const period = target.dataset.fitnessPeriod;

                if (index < 0 || !period) {
                    return;
                }

                fitnessLevelTooltipTitle.textContent = `${fitnessLevelNames[index]} · ${skillLabel}`;
                fitnessLevelTooltipTerm.textContent = fitnessTermLabel(period);
                fitnessLevelTooltipPercentage.textContent = `${(fitnessLevelState.percentages[period][index] || 0).toFixed(1)}%`;
                fitnessLevelTooltipCount.textContent = Number(fitnessLevelState.counts[period][index] || 0).toLocaleString();
            }

            activeFitnessLevelTarget = target;
            fitnessLevelTooltip.setAttribute('aria-hidden', 'false');
            fitnessLevelTooltip.classList.add('is-visible');

            const bounds = target.getBoundingClientRect();
            const x = Number.isFinite(event?.clientX) ? event.clientX + 14 : bounds.right + 10;
            const y = Number.isFinite(event?.clientY) ? event.clientY + 14 : bounds.top;

            positionTooltip(fitnessLevelTooltip, x, y);
        };

        fitnessLevelContent.addEventListener('pointerover', event => {
            const target = getFitnessLevelTarget(event.target);

            if (target) {
                showFitnessLevelTooltip(target, event);
            }
        });

        fitnessLevelContent.addEventListener('pointermove', event => {
            if (activeFitnessLevelTarget && getFitnessLevelTarget(event.target) === activeFitnessLevelTarget) {
                positionTooltip(fitnessLevelTooltip, event.clientX + 14, event.clientY + 14);
            }
        });

        fitnessLevelContent.addEventListener('pointerout', event => {
            const target = getFitnessLevelTarget(event.target);

            if (target && target === activeFitnessLevelTarget && !target.contains(event.relatedTarget)) {
                hideFitnessLevelTooltip();
            }
        });

        fitnessLevelContent.addEventListener('focusin', event => {
            const target = getFitnessLevelTarget(event.target);

            if (target) {
                showFitnessLevelTooltip(target);
            }
        });

        fitnessLevelContent.addEventListener('focusout', event => {
            const target = getFitnessLevelTarget(event.target);

            if (target && target === activeFitnessLevelTarget) {
                hideFitnessLevelTooltip();
            }
        });

        fitnessLevelContent.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                hideFitnessLevelTooltip();
            }
        });

        window.addEventListener('scroll', hideFitnessLevelTooltip, { passive: true });
        window.addEventListener('resize', renderFitnessNationalCurve, { passive: true });

        updateFitnessLevelChart('all');
        loadFitnessNationalData('all');
    }

    const cwsnIndicatorPanel = document.querySelector('[data-cwsn-indicator-panel]');
    const cwsnIndicatorContent = cwsnIndicatorPanel?.querySelector('[data-cwsn-indicator-content]');
    const cwsnIndicatorAxis = cwsnIndicatorPanel?.querySelector('[data-cwsn-indicator-axis]');
    const cwsnIndicatorCurve = cwsnIndicatorPanel?.querySelector('[data-cwsn-indicator-national-curve]');
    const cwsnIndicatorNationalLegend = cwsnIndicatorPanel?.querySelector('[data-cwsn-indicator-national-legend]');
    const cwsnIndicatorStatus = cwsnIndicatorPanel?.querySelector('[data-cwsn-indicator-status]');
    const cwsnIndicatorEmpty = cwsnIndicatorPanel?.querySelector('[data-cwsn-indicator-empty]');
    const cwsnIndicatorUrl = analyticsDashboardData.cwsnFitnessUrl || null;
    const cwsnIndicatorTermId = analyticsDashboardData.cwsnFitnessTermId || null;
    const cwsnIndicatorNationalUrl = analyticsDashboardData.cwsnNationalFitnessUrl || null;

    const cwsnIndicatorAcademicYear = analyticsDashboardData.academicYear || '';
    const cwsnIndicatorZoneNames = {
        NI: 'Needs Improvement',
        AFZ: 'Adopted Fitness Zone',
        HFZ: 'Healthy Fitness Zone',
        'Not Calculated': 'Not Calculated',
    };
    const cwsnIndicatorState = {
        testLabel: 'All Tests (Combined)',
        categories: [],
        periods: {},
        national: null,
        nationalSummary: null,
        schoolMessage: '',
        nationalMessage: '',
        scaleMaximum: 100,
        hasResults: false,
    };
    let cwsnIndicatorRequestId = 0;
    let cwsnIndicatorNationalRequestId = 0;
    let cwsnIndicatorTooltip;
    let activeCwsnIndicatorTarget = null;

    const setCwsnIndicatorStatus = message => {
        if (cwsnIndicatorStatus) {
            cwsnIndicatorStatus.textContent = message || '';
            cwsnIndicatorStatus.hidden = !message;
        }
    };

    const cwsnIndicatorSummaryValues = summary => cwsnIndicatorState.categories.map(category => ({
        percentage: Number(summary?.categories?.[category]?.percentage || 0),
        count: Number(summary?.categories?.[category]?.count || 0),
    }));

    const renderCwsnIndicatorCurve = () => {
        if (!cwsnIndicatorCurve || !cwsnIndicatorContent) {
            return;
        }

        const columns = Array.from(cwsnIndicatorContent.querySelectorAll('.cwsn-indicator-column'));
        const national = cwsnIndicatorState.national;
        const hideCurve = () => {
            cwsnIndicatorCurve.replaceChildren();
            cwsnIndicatorCurve.toggleAttribute('hidden', true);

            if (cwsnIndicatorNationalLegend) {
                cwsnIndicatorNationalLegend.hidden = true;
            }
        };

        if (!cwsnIndicatorState.hasResults || !national || columns.length === 0) {
            hideCurve();

            return;
        }

        cwsnIndicatorCurve.toggleAttribute('hidden', false);

        const curveBounds = cwsnIndicatorCurve.getBoundingClientRect();
        const width = curveBounds.width;
        const height = curveBounds.height;

        if (width <= 0 || height <= 0) {
            hideCurve();

            return;
        }

        if (cwsnIndicatorNationalLegend) {
            cwsnIndicatorNationalLegend.hidden = false;
        }

        cwsnIndicatorCurve.setAttribute('viewBox', `0 0 ${width} ${height}`);
        const points = columns.map((column, index) => {
            const columnBounds = column.getBoundingClientRect();
            const value = national[index];

            return {
                index,
                category: cwsnIndicatorState.categories[index],
                percentage: value.percentage,
                x: columnBounds.left + columnBounds.width / 2 - curveBounds.left,
                y: height - (value.percentage / cwsnIndicatorState.scaleMaximum) * height,
            };
        });
        const curvePath = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        curvePath.setAttribute('d', buildSmoothCurvePath(points));
        const nationalPoints = points.map(point => {
            const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
            circle.setAttribute('class', 'health-national-point');
            circle.setAttribute('cx', String(point.x));
            circle.setAttribute('cy', String(point.y));
            circle.setAttribute('r', '5');
            circle.setAttribute('fill', '#0a87cd');
            circle.setAttribute('stroke', '#ffcc00');
            circle.setAttribute('stroke-width', '2');
            circle.setAttribute('role', 'img');
            circle.setAttribute('tabindex', '0');
            circle.setAttribute('aria-label', `National ${point.category}: ${point.percentage.toFixed(1)}%`);
            circle.dataset.cwsnPeriod = 'national';
            circle.dataset.cwsnIndex = String(point.index);

            return circle;
        });

        cwsnIndicatorCurve.replaceChildren(curvePath, ...nationalPoints);
    };

    /**
     * CWSN fitness indicator: for the selected test, the share in the Healthy Fitness Zone this term, its change
     * since last term, the share that Needs Improvement and, once loaded, the national HFZ share.
     */
    const interpretCwsnIndicatorChart = () => {
        const panel = document.querySelector('.cwsn-indicator-panel');
        const { categories, periods, national, hasResults, testLabel } = cwsnIndicatorState;
        const hfzIndex = categories.indexOf('HFZ');
        const niIndex = categories.indexOf('NI');
        const current = periods.current || [];
        const previous = periods.previous || [];
        const total = values => values.reduce((sum, value) => sum + Number(value?.count || 0), 0);

        if (!hasResults || hfzIndex === -1) {
            setGraphInterpretation(panel, `No CWSN fitness results are available for ${testLabel} in this academic year yet.`);

            return;
        }

        if (total(current) === 0) {
            setGraphInterpretation(panel, `No CWSN results for **${testLabel}** are recorded this term yet; the bars show the previous term only.`);

            return;
        }

        const hfz = current[hfzIndex]?.percentage || 0;
        let text = `For **${testLabel}**, **${formatPercent(hfz)}** of CWSN results are in the Healthy Fitness Zone (HFZ) this term`;

        if (total(previous) > 0) {
            text += `, ${describeChange(hfz, previous[hfzIndex]?.percentage || 0)} **${formatPercent(previous[hfzIndex]?.percentage || 0)}** last term`;
        }

        text += '.';

        if (niIndex !== -1) {
            text += ` **${formatPercent(current[niIndex]?.percentage || 0)}** are in Needs Improvement (NI).`;
        }

        if (national && national[hfzIndex]) {
            text += ` Nationally, **${formatPercent(national[hfzIndex].percentage)}** are in HFZ.`;
        }

        setGraphInterpretation(panel, text);
    };

    const renderCwsnIndicatorChart = () => {
        if (!cwsnIndicatorContent) {
            return;
        }

        interpretCwsnIndicatorChart();

        const { categories, periods, national, hasResults } = cwsnIndicatorState;
        const values = [
            ...Object.values(periods).flat().map(value => value.percentage),
            ...(national || []).map(value => value.percentage),
        ];
        const { scaleMaximum, axisTickValues } = computeDynamicScale(values, hasResults);
        const chartGrid = cwsnIndicatorContent.querySelector('.health-chart-grid');

        cwsnIndicatorState.scaleMaximum = scaleMaximum;
        cwsnIndicatorAxis?.replaceChildren(...axisTickValues.map(value => {
            const label = document.createElement('span');
            label.textContent = `${value}%`;

            return label;
        }));
        chartGrid?.style.setProperty('--health-grid-step', `${100 / (axisTickValues.length - 1)}%`);
        chartGrid?.toggleAttribute('hidden', !hasResults);
        cwsnIndicatorContent.style.setProperty('--cwsn-indicator-columns', String(Math.max(categories.length, 1)));
        cwsnIndicatorContent.querySelectorAll('.cwsn-indicator-column').forEach(column => column.remove());

        if (cwsnIndicatorEmpty) {
            cwsnIndicatorEmpty.hidden = hasResults;
        }

        if (hasResults) {
            const columns = categories.map((category, index) => {
                const column = document.createElement('div');
                const bars = document.createElement('div');
                const label = document.createElement('span');

                column.className = `cwsn-indicator-column cwsn-indicator-column--${String(category).toLowerCase().replace(/[^a-z0-9]+/g, '-')}`;
                bars.className = 'health-bars';

                ['previous', 'current'].forEach(period => {
                    const value = periods[period]?.[index];

                    if (!value) {
                        return;
                    }

                    const bar = document.createElement('span');
                    const termLabel = period === 'previous' ? 'Previous Term' : 'Current Term';

                    bar.className = `health-bar health-bar--${period} cwsn-indicator-bar`;
                    bar.setAttribute('role', 'img');
                    bar.setAttribute('tabindex', '0');
                    bar.setAttribute('aria-label', `${termLabel}, ${category}: ${value.percentage.toFixed(1)}%, ${value.count.toLocaleString()} results`);
                    bar.dataset.cwsnPeriod = period;
                    bar.dataset.cwsnIndex = String(index);
                    bar.style.setProperty('--bar-height', `${(value.percentage / scaleMaximum) * 100}%`);
                    bars.append(bar);
                });

                label.className = 'health-category-label';
                label.textContent = category;
                column.append(bars, label);

                return column;
            });

            cwsnIndicatorContent.append(...columns);
        }

        renderCwsnIndicatorCurve();
    };

    const updateCwsnIndicatorStatus = () => {
        setCwsnIndicatorStatus([cwsnIndicatorState.schoolMessage, cwsnIndicatorState.nationalMessage].filter(Boolean).join(' '));
    };

    const applyCwsnIndicatorNational = () => {
        const summary = cwsnIndicatorState.nationalSummary;

        cwsnIndicatorState.national = summary?.categories && cwsnIndicatorState.categories.length > 0
            ? cwsnIndicatorSummaryValues(summary)
            : null;
    };

    const loadCwsnIndicatorSchoolData = async testId => {
        const requestId = ++cwsnIndicatorRequestId;

        cwsnIndicatorState.schoolMessage = 'Loading CWSN fitness results…';
        updateCwsnIndicatorStatus();

        try {
            const params = new URLSearchParams({ term_id: String(cwsnIndicatorTermId), test_id: String(testId), national: '0' });
            const response = await fetch(`${cwsnIndicatorUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`CWSN fitness API returned HTTP ${response.status}`);
            }

            const result = await response.json();

            if (requestId !== cwsnIndicatorRequestId) {
                return;
            }

            if (
                String(result.test_id) !== String(testId)
                || !Array.isArray(result.categories)
                || !result.current?.categories
                || !result.previous?.categories
            ) {
                throw new Error('CWSN fitness API returned an invalid response');
            }

            cwsnIndicatorState.categories = result.categories;
            cwsnIndicatorState.periods = {
                current: cwsnIndicatorSummaryValues(result.current),
                ...(result.previous.term_id ? { previous: cwsnIndicatorSummaryValues(result.previous) } : {}),
            };
            cwsnIndicatorState.hasResults = Number(result.current.total_results || 0) > 0
                || Number(result.previous.total_results || 0) > 0;
            cwsnIndicatorState.schoolMessage = Number(result.current.total_results || 0) > 0
                ? ''
                : 'No CWSN results are available for this selection in the current term.';
            applyCwsnIndicatorNational();
            renderCwsnIndicatorChart();
            updateCwsnIndicatorStatus();
        } catch (error) {
            if (requestId !== cwsnIndicatorRequestId) {
                return;
            }

            console.error('Failed to load CWSN fitness analytics:', error);
            cwsnIndicatorState.schoolMessage = 'Unable to load CWSN fitness results.';
            updateCwsnIndicatorStatus();
        }
    };

    const loadCwsnIndicatorNationalData = async testId => {
        const requestId = ++cwsnIndicatorNationalRequestId;

        cwsnIndicatorState.nationalSummary = null;
        cwsnIndicatorState.national = null;
        renderCwsnIndicatorChart();

        if (!cwsnIndicatorNationalUrl || !cwsnIndicatorAcademicYear) {
            return;
        }

        cwsnIndicatorState.nationalMessage = 'Loading national data…';
        updateCwsnIndicatorStatus();

        try {
            const params = new URLSearchParams({ academic_year: cwsnIndicatorAcademicYear, test_id: String(testId) });
            const response = await fetch(`${cwsnIndicatorNationalUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`National CWSN fitness data returned HTTP ${response.status}`);
            }

            const result = await response.json();

            if (requestId !== cwsnIndicatorNationalRequestId) {
                return;
            }

            cwsnIndicatorState.nationalSummary = result.national?.categories ? result.national : null;
            cwsnIndicatorState.nationalMessage = result.national_error
                || (cwsnIndicatorState.nationalSummary ? '' : 'National data is not available for this selection.');
            applyCwsnIndicatorNational();
            renderCwsnIndicatorChart();
            updateCwsnIndicatorStatus();
        } catch (error) {
            if (requestId !== cwsnIndicatorNationalRequestId) {
                return;
            }

            console.error('Failed to load national CWSN fitness data:', error);
            cwsnIndicatorState.nationalMessage = 'National data could not be loaded.';
            updateCwsnIndicatorStatus();
        }
    };

    const loadCwsnIndicatorData = (testId, testLabel) => {
        if (!cwsnIndicatorContent) {
            return;
        }

        if (!cwsnIndicatorUrl || !cwsnIndicatorTermId) {
            setCwsnIndicatorStatus('CWSN fitness results are not available for this academic year.');

            return;
        }

        cwsnIndicatorState.testLabel = testLabel || 'All Tests (Combined)';
        cwsnIndicatorState.schoolMessage = '';
        cwsnIndicatorState.nationalMessage = '';
        loadCwsnIndicatorSchoolData(testId);
        loadCwsnIndicatorNationalData(testId);
    };

    if (cwsnIndicatorContent) {
        cwsnIndicatorTooltip = document.createElement('div');
        cwsnIndicatorTooltip.className = 'health-chart-tooltip';
        cwsnIndicatorTooltip.setAttribute('role', 'tooltip');
        cwsnIndicatorTooltip.setAttribute('aria-hidden', 'true');
        document.body.append(cwsnIndicatorTooltip);

        const hideCwsnIndicatorTooltip = () => {
            cwsnIndicatorTooltip.classList.remove('is-visible');
            cwsnIndicatorTooltip.setAttribute('aria-hidden', 'true');
            activeCwsnIndicatorTarget = null;
        };

        const getCwsnIndicatorTarget = target => (target instanceof Element
            ? target.closest('.cwsn-indicator-bar, .health-national-point')
            : null);

        const showCwsnIndicatorTooltip = (target, event) => {
            const period = target.dataset.cwsnPeriod;
            const index = Number(target.dataset.cwsnIndex);
            const category = cwsnIndicatorState.categories[index];
            const value = period === 'national'
                ? cwsnIndicatorState.national?.[index]
                : cwsnIndicatorState.periods[period]?.[index];

            if (!category || !value) {
                return;
            }

            const title = document.createElement('strong');
            const term = document.createElement('span');
            const counts = document.createElement('div');
            const periodLabels = { previous: 'Previous Term', current: 'Current Term', national: 'National' };

            title.className = 'health-chart-tooltip-title';
            title.textContent = `${category} · ${cwsnIndicatorZoneNames[category] || category}`;
            term.className = 'health-chart-tooltip-term';
            term.textContent = `${periodLabels[period]} · ${cwsnIndicatorState.testLabel}`;
            counts.className = 'health-chart-tooltip-counts';

            [['Share of results', `${value.percentage.toFixed(1)}%`], ['Results', value.count.toLocaleString()]].forEach(([labelText, valueText]) => {
                const row = document.createElement('div');
                const label = document.createElement('span');
                const strong = document.createElement('strong');

                row.className = 'health-chart-tooltip-row';
                label.textContent = labelText;
                strong.textContent = valueText;
                row.append(label, strong);
                counts.append(row);
            });

            cwsnIndicatorTooltip.replaceChildren(title, term, counts);
            cwsnIndicatorTooltip.setAttribute('aria-hidden', 'false');
            cwsnIndicatorTooltip.classList.add('is-visible');
            activeCwsnIndicatorTarget = target;

            const bounds = target.getBoundingClientRect();
            const x = Number.isFinite(event?.clientX) ? event.clientX + 14 : bounds.right + 10;
            const y = Number.isFinite(event?.clientY) ? event.clientY + 14 : bounds.top;

            positionTooltip(cwsnIndicatorTooltip, x, y);
        };

        cwsnIndicatorContent.addEventListener('pointerover', event => {
            const target = getCwsnIndicatorTarget(event.target);

            if (target) {
                showCwsnIndicatorTooltip(target, event);
            }
        });

        cwsnIndicatorContent.addEventListener('pointermove', event => {
            if (activeCwsnIndicatorTarget && getCwsnIndicatorTarget(event.target) === activeCwsnIndicatorTarget) {
                positionTooltip(cwsnIndicatorTooltip, event.clientX + 14, event.clientY + 14);
            }
        });

        cwsnIndicatorContent.addEventListener('pointerout', event => {
            const target = getCwsnIndicatorTarget(event.target);

            if (target && target === activeCwsnIndicatorTarget && !target.contains(event.relatedTarget)) {
                hideCwsnIndicatorTooltip();
            }
        });

        cwsnIndicatorContent.addEventListener('focusin', event => {
            const target = getCwsnIndicatorTarget(event.target);

            if (target) {
                showCwsnIndicatorTooltip(target);
            }
        });

        cwsnIndicatorContent.addEventListener('focusout', event => {
            if (getCwsnIndicatorTarget(event.target) === activeCwsnIndicatorTarget) {
                hideCwsnIndicatorTooltip();
            }
        });

        cwsnIndicatorContent.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                hideCwsnIndicatorTooltip();
            }
        });

        window.addEventListener('scroll', hideCwsnIndicatorTooltip, { passive: true });
        window.addEventListener('resize', renderCwsnIndicatorCurve, { passive: true });

        loadCwsnIndicatorData('all', 'All Tests (Combined)');
    }

    if (healthChartContent && healthTooltip) {
        const getHealthBar = target => target instanceof Element ? target.closest('.health-bar') : null;

        healthChartContent.addEventListener('pointerover', event => {
            const bar = getHealthBar(event.target);

            if (bar) {
                showHealthTooltip(bar, event);
            }
        });

        healthChartContent.addEventListener('pointermove', event => {
            if (activeHealthBar && getHealthBar(event.target) === activeHealthBar) {
                positionTooltip(healthTooltip, event.clientX + 14, event.clientY + 14);
            }
        });

        healthChartContent.addEventListener('pointerout', event => {
            const bar = getHealthBar(event.target);

            if (bar && bar === activeHealthBar && !bar.contains(event.relatedTarget)) {
                hideHealthTooltip();
            }
        });

        healthChartContent.addEventListener('focusin', event => {
            const bar = getHealthBar(event.target);

            if (bar) {
                showHealthTooltip(bar);
            }
        });

        healthChartContent.addEventListener('focusout', event => {
            const bar = getHealthBar(event.target);

            if (bar && bar === activeHealthBar && !bar.contains(event.relatedTarget)) {
                hideHealthTooltip();
            }
        });

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                hideHealthTooltip();
            }
        });

        window.addEventListener('scroll', hideHealthTooltip, { passive: true });
    }

    if (healthNationalCurve && nationalHealthTooltip) {
        const getNationalPoint = target => target instanceof Element ? target.closest('.health-national-point') : null;

        healthNationalCurve.addEventListener('pointerover', event => {
            const point = getNationalPoint(event.target);

            if (point) {
                showNationalHealthTooltip(point, event);
            }
        });

        healthNationalCurve.addEventListener('pointermove', event => {
            if (activeNationalHealthPoint && getNationalPoint(event.target) === activeNationalHealthPoint) {
                positionTooltip(nationalHealthTooltip, event.clientX + 14, event.clientY + 14);
            }
        });

        healthNationalCurve.addEventListener('pointerout', event => {
            const point = getNationalPoint(event.target);

            if (point && point === activeNationalHealthPoint && !point.contains(event.relatedTarget)) {
                hideNationalHealthTooltip();
            }
        });

        healthNationalCurve.addEventListener('focusin', event => {
            const point = getNationalPoint(event.target);

            if (point) {
                showNationalHealthTooltip(point);
            }
        });

        healthNationalCurve.addEventListener('focusout', event => {
            const point = getNationalPoint(event.target);

            if (point && point === activeNationalHealthPoint && !point.contains(event.relatedTarget)) {
                hideNationalHealthTooltip();
            }
        });

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                hideNationalHealthTooltip();
            }
        });
        window.addEventListener('scroll', hideNationalHealthTooltip, { passive: true });
    }

    document.querySelectorAll('[data-fitness-skill-panel]').forEach(panel => {
        const categoryButtons = panel.querySelectorAll('.fitness-skill-category');
        const details = panel.querySelector('[data-skill-details]');
        const detailTitle = details.querySelector('[data-skill-detail-title]');
        const testList = details.querySelector('[data-fitness-test-list]');
        const closeButton = details.querySelector('[data-close-skill-details]');
        const detailSummary = details.querySelector('[data-skill-detail-summary]');
        const isCwsnPanel = panel.matches('[data-cwsn-skill-panel]');
        const distribution = isCwsnPanel
            ? {
                keys: ['NI', 'AFZ', 'HFZ'],
                labels: { NI: 'NI (Needs Improvement)', AFZ: 'AFZ (Adopted Fitness Zone)', HFZ: 'HFZ (Healthy Fitness Zone)' },
                counts: test => test.outcome_counts,
                shares: test => test.outcomes,
                colourClass: key => `zone-${key.toLowerCase()}`,
                description: 'zone',
            }
            : {
                keys: ['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'],
                counts: test => test.level_counts,
                shares: test => test.levels,
                colourClass: key => `fitness-test-level--${key.toLowerCase()}`,
                description: 'level',
            };
        const levelTooltip = document.createElement('div');
        let activeCategoryButton;

        levelTooltip.className = 'health-chart-tooltip';
        levelTooltip.setAttribute('role', 'tooltip');
        levelTooltip.setAttribute('aria-hidden', 'true');
        document.body.append(levelTooltip);

        const hideLevelTooltip = () => {
            levelTooltip.classList.remove('is-visible');
            levelTooltip.setAttribute('aria-hidden', 'true');
        };

        const showLevelTooltip = (testName, level, count, share, event) => {
            const title = document.createElement('strong');
            const counts = document.createElement('div');
            const row = document.createElement('div');
            const label = document.createElement('span');
            const value = document.createElement('strong');

            title.className = 'health-chart-tooltip-title';
            title.textContent = testName;
            counts.className = 'health-chart-tooltip-counts';
            row.className = 'health-chart-tooltip-row';
            label.textContent = level;
            value.textContent = `${Number(count || 0).toLocaleString()} results (${Number(share || 0).toFixed(1)}%)`;
            row.append(label, value);
            counts.append(row);
            levelTooltip.replaceChildren(title, counts);
            levelTooltip.setAttribute('aria-hidden', 'false');
            levelTooltip.classList.add('is-visible');
            positionTooltip(levelTooltip, event.clientX + 14, event.clientY + 14);
        };

        const hasLevelDistribution = test => {
            const counts = distribution.counts(test);

            return Boolean(counts) && typeof counts === 'object';
        };

        const buildLevelTrack = test => {
            const track = document.createElement('div');
            const testCounts = distribution.counts(test);
            const testShares = distribution.shares(test) || {};
            const levelSummary = distribution.keys
                .map(level => `${level} ${Number(testCounts[level] || 0).toLocaleString()}`)
                .join(', ');

            track.className = 'fitness-test-track fitness-test-track--levels';
            track.setAttribute('role', 'img');
            track.setAttribute('aria-label', `${test.name} results by ${distribution.description}: ${levelSummary}`);

            distribution.keys.forEach(level => {
                const count = Number(testCounts[level] || 0);
                const share = Number(testShares[level] || 0);

                if (count <= 0) {
                    return;
                }

                const segment = document.createElement('span');

                segment.className = `fitness-test-level ${distribution.colourClass(level)}`;
                segment.style.width = `${share}%`;
                segment.addEventListener('pointerenter', event => showLevelTooltip(test.name, distribution.labels?.[level] || level, count, share, event));
                segment.addEventListener('pointermove', event => positionTooltip(levelTooltip, event.clientX + 14, event.clientY + 14));
                segment.addEventListener('pointerleave', hideLevelTooltip);
                track.append(segment);
            });

            return track;
        };

        const buildLevelLegend = () => {
            const legend = document.createElement('div');

            legend.className = 'fitness-chart-legend fitness-test-level-legend';
            distribution.keys.forEach(level => {
                const item = document.createElement('span');
                const swatch = document.createElement('i');

                swatch.className = `fitness-dot ${distribution.colourClass(level)}`;
                item.append(swatch, distribution.labels?.[level] || level);
                legend.append(item);
            });

            return legend;
        };

        window.addEventListener('scroll', hideLevelTooltip, { passive: true });

        const closeDetails = () => {
            hideLevelTooltip();
            details.hidden = true;
            categoryButtons.forEach(button => button.setAttribute('aria-expanded', 'false'));
        };

        categoryButtons.forEach(button => {
            button.addEventListener('click', () => {
                if (button === activeCategoryButton && !details.hidden) {
                    closeDetails();

                    return;
                }

                const testData = panel.matches('.cwsn-skills-panel') ? cwsnFitnessTests : fitnessSkillTests;
                const tests = testData[button.dataset.fitnessSkill] || [];
                const skillName = button.querySelector('span').textContent.trim();
                const testRows = tests.map(test => {
                    const row = document.createElement('div');
                    const name = document.createElement('span');
                    const score = document.createElement('strong');
                    const sampleSize = document.createElement('small');
                    const track = document.createElement('div');
                    const progress = document.createElement('span');

                    row.className = 'fitness-test-row';
                    name.className = 'fitness-test-name';
                    name.textContent = test.name;
                    const hasOnlyUnbenchmarkedResults = isCwsnPanel
                        && Number(test.sample_size || 0) === 0
                        && Number(test.not_benchmarked || 0) > 0;

                    score.className = 'fitness-test-score';
                    score.textContent = hasOnlyUnbenchmarkedResults ? '—' : `${test.percentage}%`;
                    sampleSize.className = 'fitness-test-sample';
                    
                    // const sampleText = test.student_count === undefined
                    //     ? `n=${test.sample_size}`
                    //     : `${Number(test.sample_size).toLocaleString()} results | ${Number(test.student_count).toLocaleString()} students`;
                    
                    const sampleText = test.student_count === undefined
                        ? `n=${test.sample_size}`
                        : `${Number(test.sample_size).toLocaleString()} results`;
                    

                    sampleSize.textContent = sampleText;
                    score.append(sampleSize);
                    if (hasLevelDistribution(test)) {
                        row.append(name, score, buildLevelTrack(test));
                    } else {
                        track.className = 'fitness-test-track';
                        track.setAttribute('role', 'img');
                        track.setAttribute('aria-label', `${test.name}: ${test.percentage}% in the target zone, based on ${sampleText}`);
                        progress.style.width = `${test.percentage}%`;
                        track.append(progress);
                        row.append(name, score, track);
                    }

                    if (isCwsnPanel) {
                        if (Number(test.not_benchmarked || 0) > 0) {
                            const extra = document.createElement('small');
                            extra.className = 'fitness-test-extra';
                            extra.textContent = `Not benchmarked: ${Number(test.not_benchmarked).toLocaleString()} results — VO2 max needs BMI`;
                            row.append(extra);
                        }

                        return row;
                    }

                    const notIncluded = [
                        [test.not_benchmarked, 'N.A.'],
                        [test.below_range, 'L0'],
                        [test.above_range, 'L8'],
                    ].filter(([count]) => Number(count) > 0)
                        .map(([count, level]) => `${Number(count).toLocaleString()} ${level}`);

                    if (notIncluded.length > 0) {
                        const extra = document.createElement('small');
                        extra.className = 'fitness-test-extra';
                        extra.textContent = `Not included (outside benchmark range): ${notIncluded.join(' · ')}`;
                        row.append(extra);
                    }

                    return row;
                });

                categoryButtons.forEach(categoryButton => {
                    categoryButton.setAttribute('aria-expanded', String(categoryButton === button));
                });

                detailTitle.textContent = `${skillName} test results`;

                if (detailSummary && isCwsnPanel) {
                    const zoneText = distribution.keys
                        .map(zone => `${zone} ${Number(button.dataset[`${zone.toLowerCase()}Count`] || 0).toLocaleString()}`)
                        .join(' · ');

                    const notBenchmarked = Number(button.dataset.notBenchmarked || 0);
                    const notBenchmarkedText = notBenchmarked > 0
                        ? ` · not benchmarked: ${notBenchmarked.toLocaleString()} (VO2 max needs BMI)`
                        : '';

                    detailSummary.textContent = `${skillName}: ${Number(button.dataset.resultCount || 0).toLocaleString()} benchmarked results · ${zoneText}${notBenchmarkedText}`;
                    detailSummary.hidden = false;
                } else if (detailSummary) {
                    const notIncluded = [
                        [button.dataset.notBenchmarked, 'N.A.'],
                        [button.dataset.belowRange, 'L0'],
                        [button.dataset.aboveRange, 'L8'],
                    ].filter(([count]) => Number(count) > 0)
                        .map(([count, level]) => `${Number(count).toLocaleString()} ${level}`);
                        
                    const resultText = `${Number(button.dataset.resultCount || 0).toLocaleString()} results (L1–L7) · ${Number(button.dataset.studentCount || 0).toLocaleString()} students`;

                    detailSummary.textContent = notIncluded.length > 0
                        ? `${skillName}: ${resultText} · not included: ${notIncluded.join(' · ')}`
                        : `${skillName}: ${resultText}`;
                    detailSummary.hidden = false;
                }

                if (tests.some(hasLevelDistribution)) {
                    testRows.unshift(buildLevelLegend());
                }

                hideLevelTooltip();
                testList.replaceChildren(...testRows);
                details.hidden = false;
                activeCategoryButton = button;
            });
        });

        closeButton.addEventListener('click', () => {
            closeDetails();
            activeCategoryButton?.focus();
        });
    });

    const setupSkillCategoryTooltip = (categoryPanel, tooltipId, totalLabel, addSummaryRows) => {
        if (!categoryPanel) {
            return;
        }

        const categoryTooltip = document.createElement('div');
        categoryTooltip.className = 'health-chart-tooltip';
        categoryTooltip.id = tooltipId;
        categoryTooltip.setAttribute('role', 'tooltip');
        categoryTooltip.setAttribute('aria-hidden', 'true');
        document.body.append(categoryTooltip);

        const addTooltipRow = (parent, label, value) => {
            const row = document.createElement('div');
            const rowLabel = document.createElement('span');
            const rowValue = document.createElement('strong');

            row.className = 'health-chart-tooltip-row';
            rowLabel.textContent = label;
            rowValue.textContent = value;
            row.append(rowLabel, rowValue);
            parent.append(row);
        };

        let activeTooltipSegment = null;

        const getHoveredSegment = (button, event) => {
            const segment = event?.target?.closest?.('.skill-track i[data-range]');

            return segment && button.contains(segment) ? segment : null;
        };

        const showCategoryTooltip = (button, event) => {
            const title = document.createElement('strong');
            const counts = document.createElement('div');
            const formatCount = value => Number(value || 0).toLocaleString();
            const segment = getHoveredSegment(button, event);

            activeTooltipSegment = segment;
            title.className = 'health-chart-tooltip-title';
            title.textContent = button.querySelector('.skill-name')?.textContent.trim() || '';
            counts.className = 'health-chart-tooltip-counts';

            if (segment) {
                addTooltipRow(counts, segment.dataset.range, formatCount(segment.dataset.rangeCount));
                addTooltipRow(counts, 'Share of results', `${Number(segment.dataset.rangeShare || 0).toFixed(1)}%`);
                addTooltipRow(counts, totalLabel, formatCount(button.dataset.resultCount));
                renderCategoryTooltip(title, counts, button, event);

                return;
            }

            addSummaryRows(counts, button, addTooltipRow, formatCount);
            renderCategoryTooltip(title, counts, button, event);
        };

        const renderCategoryTooltip = (title, counts, button, event) => {
            categoryTooltip.replaceChildren(title, counts);
            categoryTooltip.setAttribute('aria-hidden', 'false');
            categoryTooltip.classList.add('is-visible');

            const bounds = button.getBoundingClientRect();
            const x = Number.isFinite(event?.clientX) ? event.clientX + 14 : bounds.right - 160;
            const y = Number.isFinite(event?.clientY) ? event.clientY + 14 : bounds.bottom + 6;

            positionTooltip(categoryTooltip, x, y);
        };

        const hideCategoryTooltip = () => {
            activeTooltipSegment = null;
            categoryTooltip.classList.remove('is-visible');
            categoryTooltip.setAttribute('aria-hidden', 'true');
        };

        categoryPanel.querySelectorAll('.fitness-skill-category[data-result-count]').forEach(button => {
            button.addEventListener('pointerenter', event => showCategoryTooltip(button, event));
            button.addEventListener('pointermove', event => {
                if (categoryTooltip.classList.contains('is-visible') && getHoveredSegment(button, event) !== activeTooltipSegment) {
                    showCategoryTooltip(button, event);

                    return;
                }

                positionTooltip(categoryTooltip, event.clientX + 14, event.clientY + 14);
            });
            button.addEventListener('pointerleave', hideCategoryTooltip);
            button.addEventListener('focus', () => showCategoryTooltip(button));
            button.addEventListener('blur', hideCategoryTooltip);
            button.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    hideCategoryTooltip();
                }
            });
        });

        window.addEventListener('scroll', hideCategoryTooltip, { passive: true });
    };

    setupSkillCategoryTooltip(
        document.getElementById('fitness'),
        'fitnessCategoryTooltip',
        'Total results (L1–L7)',
        (counts, button, addTooltipRow, formatCount) => {
            addTooltipRow(counts, 'L1–L2', formatCount(button.dataset.lowCount));
            addTooltipRow(counts, 'L3–L4', formatCount(button.dataset.middleCount));
            addTooltipRow(counts, 'L5–L7', formatCount(button.dataset.highCount));
            addTooltipRow(counts, 'Total results (L1–L7)', formatCount(button.dataset.resultCount));
            addTooltipRow(counts, 'Students', formatCount(button.dataset.studentCount));

            [
                [button.dataset.notBenchmarked, 'N.A.'],
                [button.dataset.belowRange, 'L0'],
                [button.dataset.aboveRange, 'L8'],
            ].filter(([count]) => Number(count) > 0).forEach(([count, level]) => {
                addTooltipRow(counts, `Not included: ${level}`, formatCount(count));
            });
        }
    );

    const cwsnDisabilityRows = document.querySelectorAll('[data-cwsn-profile] [data-disability-category], [data-completion-donut] [data-disability-category]');

    if (cwsnDisabilityRows.length > 0) {
        const disabilityTooltip = document.createElement('div');
        disabilityTooltip.className = 'health-chart-tooltip';
        disabilityTooltip.id = 'cwsnDisabilityTooltip';
        disabilityTooltip.setAttribute('role', 'tooltip');
        disabilityTooltip.setAttribute('aria-hidden', 'true');
        document.body.append(disabilityTooltip);

        const hideDisabilityTooltip = () => {
            disabilityTooltip.classList.remove('is-visible');
            disabilityTooltip.setAttribute('aria-hidden', 'true');
        };

        const showDisabilityTooltip = (row, event) => {
            const title = document.createElement('strong');
            const term = document.createElement('span');
            const counts = document.createElement('div');
            let types = [];

            try {
                types = JSON.parse(row.dataset.disabilityTypes || '[]');
            } catch {
                types = [];
            }

            title.className = 'health-chart-tooltip-title';
            title.textContent = row.dataset.disabilityCategory || '';
            term.className = 'health-chart-tooltip-term';
            term.textContent = `${Number(row.dataset.disabilityCount || 0).toLocaleString()} ${Number(row.dataset.disabilityCount) === 1 ? 'student' : 'students'}${row.dataset.disabilityShare ? ` · ${row.dataset.disabilityShare}%` : ''}`;
            counts.className = 'health-chart-tooltip-counts';

            types.forEach(type => {
                const typeRow = document.createElement('div');
                const label = document.createElement('span');
                const value = document.createElement('strong');

                typeRow.className = 'health-chart-tooltip-row';
                label.textContent = type.name;
                value.textContent = Number(type.count || 0).toLocaleString();
                typeRow.append(label, value);
                counts.append(typeRow);
            });

            disabilityTooltip.replaceChildren(title, term, counts);
            disabilityTooltip.setAttribute('aria-hidden', 'false');
            disabilityTooltip.classList.add('is-visible');

            const bounds = row.getBoundingClientRect();
            const x = Number.isFinite(event?.clientX) ? event.clientX + 14 : bounds.right - 160;
            const y = Number.isFinite(event?.clientY) ? event.clientY + 14 : bounds.bottom + 6;

            positionTooltip(disabilityTooltip, x, y);
        };

        cwsnDisabilityRows.forEach(row => {
            row.addEventListener('pointerenter', event => showDisabilityTooltip(row, event));
            row.addEventListener('pointermove', event => positionTooltip(disabilityTooltip, event.clientX + 14, event.clientY + 14));
            row.addEventListener('pointerleave', hideDisabilityTooltip);
            row.addEventListener('focus', () => showDisabilityTooltip(row));
            row.addEventListener('blur', hideDisabilityTooltip);
            row.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    hideDisabilityTooltip();
                }
            });
        });

        window.addEventListener('scroll', hideDisabilityTooltip, { passive: true });
    }

    setupSkillCategoryTooltip(
        document.querySelector('[data-cwsn-skill-panel]'),
        'cwsnCategoryTooltip',
        'Benchmarked results',
        (counts, button, addTooltipRow, formatCount) => {
            addTooltipRow(counts, 'NI', formatCount(button.dataset.niCount));
            addTooltipRow(counts, 'AFZ', formatCount(button.dataset.afzCount));
            addTooltipRow(counts, 'HFZ', formatCount(button.dataset.hfzCount));
            addTooltipRow(counts, 'Benchmarked results', formatCount(button.dataset.resultCount));

            if (Number(button.dataset.notBenchmarked) > 0) {
                addTooltipRow(counts, 'Not benchmarked (VO2 max needs BMI)', formatCount(button.dataset.notBenchmarked));
            }
        }
    );

    if (trendCategorySelect && trendTestSelect && testTrendChart && testTrendNote) {
        const updateTestTrend = () => {
            const tests = fitnessSkillTests[trendCategorySelect.value] || [];
            const selectedTest = tests.find(test => test.name === trendTestSelect.value) || tests[0];

            if (!selectedTest) {
                testTrendChart.replaceChildren();
                testTrendNote.textContent = 'No test results are available for this category in the selected academic year.';
                setGraphInterpretation(testTrendChart.closest('.panel'), '');

                return;
            }

            const termRows = selectedTest.terms.map(term => {
                const row = document.createElement('div');
                const label = document.createElement('span');
                const track = document.createElement('div');
                const progress = document.createElement('span');
                const percentage = document.createElement('strong');
                const sample = document.createElement('span');

                row.className = 'test-trend-row';
                row.setAttribute('role', 'listitem');
                label.className = 'test-trend-term';
                label.textContent = term.label;
                track.className = 'test-trend-track';
                track.setAttribute('role', 'img');
                track.setAttribute('aria-label', `${term.label}: ${term.percentage}% in target zone, ${term.sample_size} results`);
                progress.style.width = `${term.percentage}%`;
                track.append(progress);
                percentage.className = 'test-trend-value';
                percentage.textContent = `${term.percentage}%`;
                sample.className = 'test-trend-sample';
                sample.textContent = `n=${term.sample_size}`;
                row.append(label, track, percentage, sample);

                return row;
            });

            testTrendChart.replaceChildren(...termRows);

            const latestTerm = selectedTest.terms[selectedTest.terms.length - 1];
            const firstTerm = selectedTest.terms[0];
            let trendText = latestTerm
                ? `In **${latestTerm.label}**, **${formatPercent(latestTerm.percentage)}** of ${selectedTest.name} results are in the target zone`
                : '';

            if (latestTerm && firstTerm && firstTerm !== latestTerm) {
                trendText += `, ${describeChange(latestTerm.percentage, firstTerm.percentage)} **${formatPercent(firstTerm.percentage)}** in ${firstTerm.label}`;
            }

            setGraphInterpretation(testTrendChart.closest('.panel'), trendText ? `${trendText}.` : '');
            testTrendNote.textContent = `${selectedTest.name} · target-zone share by term; sample counts vary by term.`;
        };

        const updateTrendTestOptions = () => {
            const tests = fitnessSkillTests[trendCategorySelect.value] || [];
            const options = tests.map(test => {
                const option = document.createElement('option');
                option.value = test.name;
                option.textContent = test.name;

                return option;
            });

            if (options.length === 0) {
                const option = document.createElement('option');
                option.textContent = 'No tests available';
                option.value = '';
                options.push(option);
            }

            trendTestSelect.replaceChildren(...options);
            updateTestTrend();
        };

        trendCategorySelect.addEventListener('change', updateTrendTestOptions);
        trendTestSelect.addEventListener('change', updateTestTrend);
        updateTrendTestOptions();
    }

    if (benchmarkTestSelect && benchmarkAgeSelect && benchmarkResults) {
        const updateBenchmarkResults = () => {
            const ageGroup = benchmarkAgeSelect.value;
            const testResults = analyticsDashboardData.benchmarkAttainment?.[ageGroup]?.[benchmarkTestSelect.value] || [];
            const resultRows = testResults.map(result => {
                const row = document.createElement('div');
                const heading = document.createElement('div');
                const gender = document.createElement('span');
                const summary = document.createElement('strong');
                const track = document.createElement('div');
                const progress = document.createElement('span');

                row.className = 'benchmark-result-row';
                row.setAttribute('role', 'listitem');
                heading.className = 'benchmark-result-heading';
                gender.textContent = result.gender;
                summary.textContent = `${result.percentage}%`;
                const sampleSize = document.createElement('small');
                sampleSize.textContent = `n=${result.sampleSize}`;
                summary.append(sampleSize);
                heading.append(gender, summary);
                track.className = `benchmark-result-track benchmark-result-track--${result.gender.toLowerCase()}`;
                track.setAttribute('role', 'img');
                track.setAttribute('aria-label', `${result.gender}, age ${ageGroup}: ${result.percentage}% meeting benchmark, ${result.sampleSize} results`);
                progress.style.width = `${result.percentage}%`;
                track.append(progress);
                row.append(heading, track);

                return row;
            });

            benchmarkResults.replaceChildren(...resultRows);
        };

        benchmarkTestSelect.addEventListener('change', updateBenchmarkResults);
        benchmarkAgeSelect.addEventListener('change', updateBenchmarkResults);
        updateBenchmarkResults();
    }

    if (classMetricSelect && classGroupSelect && classPerformanceChart) {
        const performanceChart = classPerformanceChart;
        const performanceRows = Array.from(performanceChart.querySelectorAll('.class-bars-row'));
        const availableGroups = (performanceChart.dataset.groups || 'normal,cwsn').split(',').filter(Boolean);
        const averageLegendItems = document.querySelectorAll('[data-class-average-legend]');
        const groupLabels = { normal: 'Normal students', cwsn: 'CWSN students' };
        const classSmallNote = document.getElementById('classPerformanceSmallNote');
        const classPerformanceTitle = document.getElementById('classPerformanceTitle');
        const classPerformanceSubtitle = document.getElementById('classPerformanceSubtitle');
        const classPerformanceHeadings = {
            fitness: {
                title: 'Fitness results at L5–L7',
                subtitle: '% of each class\'s fitness results at L5–L7 (HFZ for CWSN)',
            },
            health: {
                title: 'Healthy BMI results',
                subtitle: '% of each class\'s BMI results that are normal (HFZ for CWSN)',
            },
        };

        const testFilterLabel = classTestSelect?.closest('.performance-filter');

        const describeClassChart = (metric, test, countBy, testName) => {
            if (metric === 'health') {
                return countBy === 'students'
                    ? { title: 'Students with a healthy BMI', subtitle: '% of students whose latest BMI is normal (HFZ for CWSN)' }
                    : classPerformanceHeadings.health;
            }

            if (test !== 'all') {
                return countBy === 'students'
                    ? { title: `Students at L5–L7 in ${testName}`, subtitle: `% of students whose ${testName} result is at L5–L7` }
                    : { title: `${testName} results at L5–L7`, subtitle: `% of each class's ${testName} results at L5–L7 (HFZ for CWSN)` };
            }

            return countBy === 'students'
                ? { title: 'Fit students', subtitle: '% of students with at least half their fitness results at L5–L7' }
                : classPerformanceHeadings.fitness;
        };

        const updateClassPerformance = () => {
            hideClassPerformanceTooltip();

            const metric = classMetricSelect.value;
            const countBy = classCountSelect?.value || 'results';
            const test = metric === 'fitness' ? classTestSelect?.value || 'all' : 'all';
            const testName = test === 'all' ? '' : getClassTestName(test) || 'this test';
            const averageTotals = {};
            const selectedGroup = classGroupSelect.value;
            const sortOrder = classSortSelect?.value || 'class';
            const shownGroups = availableGroups.filter(group => selectedGroup === 'all' || selectedGroup === group);
            const rateLabel = describeClassChart(metric, test, countBy, testName).title;
            const visibleRows = [];
            const heading = describeClassChart(metric, test, countBy, testName);

            if (testFilterLabel) {
                testFilterLabel.hidden = metric !== 'fitness' || (classTestSelect?.options.length ?? 0) <= 1;
            }

            if (classPerformanceTitle) {
                classPerformanceTitle.textContent = heading.title;
            }

            if (classPerformanceSubtitle) {
                classPerformanceSubtitle.textContent = heading.subtitle;
            }
            const smallLabels = [];

            performanceRows.forEach(row => {
                const values = {};
                const smallGroups = {};

                row.querySelectorAll('[data-group]').forEach(element => {
                    element.hidden = !shownGroups.includes(element.dataset.group);
                });

                shownGroups.forEach(group => {
                    const series = row.querySelector(`.class-performance-series[data-group="${group}"]`);
                    const bar = series?.querySelector('.class-performance-bar');
                    const valueCell = row.querySelector(`.class-bars-value[data-group="${group}"]`);
                    const stats = getClassBarStats(bar, metric, test, countBy);
                    const value = stats.value;
                    const students = stats.students;
                    const isSmall = isSmallClassSample(group, value, students);

                    if (value !== null) {
                        averageTotals[group] ??= { good: 0, total: 0 };
                        averageTotals[group].good += countBy === 'students' ? stats.goodStudents : stats.targetTotal;
                        averageTotals[group].total += countBy === 'students' ? stats.students : stats.total;
                    }

                    values[group] = value;
                    smallGroups[group] = isSmall;

                    if (isSmall) {
                        smallLabels.push(`${series.dataset.className} (${students}${shownGroups.length > 1 ? ` ${group === 'cwsn' ? 'CWSN' : 'normal'}` : ''})`);
                    }

                    if (!bar || !valueCell) {
                        return;
                    }

                    series.classList.toggle('is-small-sample', isSmall);
                    valueCell.classList.toggle('is-small-sample', isSmall);

                    const valueLabel = valueCell.querySelector('.class-performance-level');
                    const changeLabel = valueCell.querySelector('.class-performance-change');
                    const change = value === null || stats.change === null
                        ? { text: '', className: '' }
                        : formatClassPerformanceChange(stats.change);

                    bar.style.width = `${value ?? 0}%`;
                    bar.tabIndex = value === null ? -1 : 0;
                    bar.setAttribute('aria-label', `${series.dataset.className}, ${groupLabels[group]}, ${rateLabel} ${value === null ? 'no results' : `${value.toFixed(1)}%`}`);
                    valueLabel.textContent = value === null ? 'No results' : `${value.toFixed(1)}%`;
                    valueLabel.classList.toggle('is-empty', value === null);
                    changeLabel.textContent = change.text;
                    changeLabel.className = `class-performance-change ${change.className}`.trim();
                });

                const hasResults = shownGroups.some(group => values[group] !== null);
                row.hidden = !hasResults;

                if (hasResults) {
                    const rankedGroup = shownGroups.find(group => values[group] !== null && !smallGroups[group]);
                    const score = rankedGroup === undefined ? null : values[rankedGroup];
                    visibleRows.push({ row, score, index: Number(row.dataset.classIndex) });
                }
            });

            if (sortOrder === 'best') {
                visibleRows.sort((first, second) => {
                    if ((first.score === null) !== (second.score === null)) {
                        return first.score === null ? 1 : -1;
                    }

                    return (second.score ?? 0) - (first.score ?? 0) || first.index - second.index;
                });
            } else {
                visibleRows.sort((first, second) => first.index - second.index);
            }

            visibleRows.forEach(({ row, score }, position) => {
                const rank = row.querySelector('.class-bars-rank');
                row.style.order = String(position);

                if (rank) {
                    rank.hidden = sortOrder !== 'best' || position > 2 || score === null;
                    rank.textContent = `#${position + 1}`;
                }
            });

            if (classSmallNote) {
                const onlyGroup = shownGroups.length === 1 ? shownGroups[0] : null;
                const minimumText = onlyGroup
                    ? `under ${classMinimumStudents[onlyGroup]} students`
                    : `under ${classMinimumStudents.normal} students; ${classMinimumStudents.cwsn} for CWSN`;
                classSmallNote.hidden = smallLabels.length === 0;
                classSmallNote.textContent = smallLabels.length === 0
                    ? ''
                    : `Not ranked (${minimumText}): ${smallLabels.join(', ')}`;
            }

            const shownAverages = new Set();
            const computedAverages = Object.fromEntries(Object.entries(averageTotals)
                .filter(([, totals]) => totals.total > 0)
                .map(([group, totals]) => [group, roundToTenth((totals.good / totals.total) * 100)]));

            performanceChart.querySelectorAll('[data-average-group]').forEach(line => {
                const group = line.dataset.averageGroup;
                const average = computedAverages[group];
                const isShown = shownGroups.includes(group) && average !== null && average !== undefined && Number.isFinite(Number(average));
                line.hidden = !isShown;

                if (isShown) {
                    line.style.left = `${Number(average)}%`;
                    shownAverages.add(group);
                }
            });

            averageLegendItems.forEach(item => {
                const group = item.dataset.classAverageLegend;
                const average = computedAverages[group];
                const valueLabel = item.querySelector('[data-class-average-value]');
                item.hidden = !shownAverages.has(group);

                if (valueLabel && shownAverages.has(group)) {
                    valueLabel.textContent = `${Number(average).toFixed(1)}%`;
                }
            });

            performanceChart.setAttribute('aria-label', `${metric === 'health' ? 'Healthy BMI results' : 'Fitness results at L5–L7'} by class${sortOrder === 'best' ? ', best first' : ''}`);


            const rankedClasses = visibleRows
                .filter(entry => entry.score !== null)
                .map(entry => ({
                    name: entry.row.querySelector('.class-performance-series')?.dataset.className || '',
                    score: entry.score,
                }));
            const averageText = shownGroups
                .filter(group => computedAverages[group] !== undefined)
                .map(group => `**${formatPercent(computedAverages[group])}**${shownGroups.length > 1 ? ` for ${group === 'cwsn' ? 'CWSN students' : 'normal students'}` : ''}`)
                .join(' and ');
            let classText = '';

            if (averageText) {
                classText = `School average for ${heading.title}: ${averageText}.`;
            }

            if (rankedClasses.length > 1) {
                const ordered = [...rankedClasses].sort((first, second) => second.score - first.score);
                const highest = ordered[0];
                const lowest = ordered[ordered.length - 1];

                classText += ` **${highest.name}** is highest at **${formatPercent(highest.score)}** and **${lowest.name}** is lowest at **${formatPercent(lowest.score)}**.`;
            } else if (rankedClasses.length === 1) {
                classText += ` Only **${rankedClasses[0].name}** has enough students to compare.`;
            }

            setGraphInterpretation(performanceChart.closest('.class-performance-view') || performanceChart.closest('.panel'), classText.trim() || 'No class has enough results to compare yet.');
        };

        const topClassesMore = document.getElementById('topClassesMore');
        const topClassesTable = document.getElementById('topClassesTable');
        const topClassesTableBody = document.getElementById('topClassesTableBody');
        const topClassesNote = document.getElementById('topClassesNote');
        const topClassIndicators = ['health', 'fitness'];
        let topClassesExpanded = false;

        /**
         * One class's rate for an indicator over the shown student groups, worked out exactly like the class bars:
         * the share of its health results with a healthy BMI, or of its fitness results at L5–L7 (HFZ for CWSN).
         * Example: 40 of 120 fitness results at L5–L7 from 32 students → { rate: 33.3, good: 40, total: 120, students: 32 }.
         */
        const getTopClassRate = (row, indicator, groups) => {
            let good = 0;
            let total = 0;
            let students = 0;

            groups.forEach(group => {
                const bar = row.querySelector(`.class-performance-series[data-group="${group}"] .class-performance-bar`);
                const stats = getClassBarStats(bar, indicator);

                if (stats.value === null) {
                    return;
                }

                good += stats.targetTotal;
                total += stats.total;
                students += stats.students ?? 0;
            });

            return total > 0 ? { rate: roundToTenth((good / total) * 100), good, total, students } : null;
        };

        /**
         * Ranks the classes that have enough students on one indicator: rank = 1 + the number of ranked classes
         * with a higher rate, so equal rates share a rank (80, 75, 75, 70 → 1, 2, 2, 4).
         */
        const rankTopClasses = (classes, indicator) => {
            const rankedRates = classes
                .filter(classRow => classRow[indicator]?.isRanked)
                .map(classRow => classRow[indicator].rate);

            classes.forEach(classRow => {
                const entry = classRow[indicator];

                if (entry?.isRanked) {
                    entry.rank = 1 + rankedRates.filter(rate => rate > entry.rate).length;
                }
            });
        };

        /**
         * Shows the top 3 classes in health and in fitness, and (after "View all classes") every class with both ranks.
         * Classes with fewer students tested than the class bars' minimum (10, or 3 for CWSN only) are not ranked.
         */
        const renderTopClasses = () => {
            if (!topClassesTableBody) {
                return;
            }

            const selectedGroup = classGroupSelect.value;
            const groups = availableGroups.filter(group => selectedGroup === 'all' || selectedGroup === group);
            const minimumStudents = selectedGroup === 'cwsn' ? classMinimumStudents.cwsn : classMinimumStudents.normal;
            const makeElement = (tag, className, text) => {
                const element = document.createElement(tag);
                element.className = className;

                if (text !== undefined) {
                    element.textContent = text;
                }

                return element;
            };
            const classes = performanceRows
                .map(row => {
                    const classRow = {
                        name: row.querySelector('.class-performance-series')?.dataset.className ?? '',
                        index: Number(row.dataset.classIndex),
                    };

                    topClassIndicators.forEach(indicator => {
                        const result = getTopClassRate(row, indicator, groups);
                        classRow[indicator] = result === null
                            ? null
                            : { ...result, isRanked: result.students >= minimumStudents, rank: null };
                    });

                    return classRow;
                })
                .filter(classRow => classRow.health !== null || classRow.fitness !== null);

            topClassIndicators.forEach(indicator => {
                rankTopClasses(classes, indicator);

                const section = document.querySelector(`[data-top-indicator="${indicator}"]`);
                const podium = section?.querySelector('.top-classes-podium');
                const empty = section?.querySelector('[data-top-empty]');
                const cards = classes
                    .filter(classRow => classRow[indicator]?.isRanked)
                    .sort((first, second) => second[indicator].rate - first[indicator].rate || first.index - second.index)
                    .slice(0, 3)
                    .map((classRow, position) => {
                        const entry = classRow[indicator];
                        const card = makeElement('li', `top-classes-card${position === 0 ? ' is-first' : ''}`);
                        const ring = makeElement('span', 'top-classes-ring');
                        ring.style.setProperty('--share', `${entry.rate}%`);
                        ring.append(makeElement('span', 'top-classes-ring-value', `${Math.round(entry.rate)}%`));
                        card.title = `${entry.rate.toFixed(1)}% · ${entry.students} ${entry.students === 1 ? 'student' : 'students'} tested`;
                        const title = makeElement('span', 'top-classes-card-title');
                        title.append(
                            makeElement('span', 'top-classes-rank is-podium', `#${entry.rank}`),
                            makeElement('span', 'top-classes-name', classRow.name)
                        );
                        card.append(
                            ring,
                            title,
                            makeElement('span', 'top-classes-card-total', `${entry.good} of ${entry.total} results`)
                        );

                        return card;
                    });

                podium?.replaceChildren(...cards);

                if (empty) {
                    empty.hidden = cards.length > 0;
                }
            });

            const tableRows = [...classes]
                .sort((first, second) => first.index - second.index)
                .map(classRow => {
                    const tableRow = document.createElement('tr');
                    const nameCell = makeElement('th', '', classRow.name);
                    nameCell.scope = 'row';
                    tableRow.append(nameCell);

                    topClassIndicators.forEach(indicator => {
                        const entry = classRow[indicator];
                        const rateCell = makeElement('td', '', entry === null ? '—' : `${entry.rate.toFixed(1)}%`);
                        const rankCell = makeElement(
                            'td',
                            `top-classes-table-rank${entry !== null && !entry.isRanked ? ' is-unranked' : ''}`,
                            entry === null ? '—' : (entry.isRanked ? `#${entry.rank}` : '–')
                        );

                        if (entry !== null) {
                            rateCell.title = `${entry.good} of ${entry.total} results · ${entry.students} ${entry.students === 1 ? 'student' : 'students'} tested`;
                        }

                        tableRow.append(rateCell, rankCell);
                    });

                    return tableRow;
                });

            topClassesTableBody.replaceChildren(...tableRows);

            const hasClasses = classes.length > 0;
            const hasUnranked = classes.some(classRow => topClassIndicators.some(indicator => classRow[indicator] !== null && !classRow[indicator].isRanked));

            if (topClassesTable) {
                topClassesTable.hidden = !topClassesExpanded || !hasClasses;
            }

            if (topClassesMore) {
                topClassesMore.hidden = !hasClasses;
                topClassesMore.textContent = topClassesExpanded ? 'Show top 3 only' : `View all ${classes.length} classes`;
                topClassesMore.setAttribute('aria-expanded', String(topClassesExpanded));
            }

            if (topClassesNote) {
                topClassesNote.hidden = !topClassesExpanded || !hasUnranked;
                topClassesNote.textContent = `– Not ranked: fewer than ${minimumStudents} students tested.`;
            }
        };

        topClassesMore?.addEventListener('click', () => {
            topClassesExpanded = !topClassesExpanded;
            renderTopClasses();
        });

        const classPerformanceSplit = document.getElementById('classPerformanceSplit');
        document.querySelectorAll('[data-class-view-button]').forEach(button => {
            button.addEventListener('click', () => {
                hideClassPerformanceTooltip();
                classPerformanceSplit?.setAttribute('data-class-view', button.dataset.classViewButton);
                document.querySelectorAll('[data-class-view-button]').forEach(otherButton => {
                    otherButton.setAttribute('aria-pressed', String(otherButton === button));
                });
            });
        });

        if (classPerformanceTooltip) {
            const getPerformanceSeries = target => target instanceof Element
                ? target.closest('.class-performance-series')
                : null;

            performanceChart.addEventListener('pointerover', event => {
                const series = getPerformanceSeries(event.target);

                if (series) {
                    showClassPerformanceTooltip(series, event);
                }
            });

            performanceChart.addEventListener('pointermove', event => {
                if (activeClassPerformanceSeries && getPerformanceSeries(event.target) === activeClassPerformanceSeries) {
                    positionTooltip(classPerformanceTooltip, event.clientX + 14, event.clientY + 14);
                }
            });

            performanceChart.addEventListener('pointerout', event => {
                const series = getPerformanceSeries(event.target);

                if (series && series === activeClassPerformanceSeries && !series.contains(event.relatedTarget)) {
                    hideClassPerformanceTooltip();
                }
            });

            performanceChart.addEventListener('focusin', event => {
                const series = getPerformanceSeries(event.target);

                if (series) {
                    showClassPerformanceTooltip(series);
                }
            });

            performanceChart.addEventListener('focusout', event => {
                const series = getPerformanceSeries(event.target);

                if (series && series === activeClassPerformanceSeries && !series.contains(event.relatedTarget)) {
                    hideClassPerformanceTooltip();
                }
            });

            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    hideClassPerformanceTooltip();
                }
            });
            window.addEventListener('scroll', hideClassPerformanceTooltip, { passive: true });
        }

        classMetricSelect.addEventListener('change', updateClassPerformance);
        classGroupSelect.addEventListener('change', () => {
            updateClassPerformance();
            renderTopClasses();
        });
        classSortSelect?.addEventListener('change', updateClassPerformance);
        classTestSelect?.addEventListener('change', updateClassPerformance);
        classCountSelect?.addEventListener('change', updateClassPerformance);
        updateClassPerformance();
        renderTopClasses();
    }

    if (studentToppers) {
        const topperTabs = Array.from(studentToppers.querySelectorAll('[data-topper-tab]'));
        const topperGroupSelect = document.getElementById('topperGroupSelect');

        /**
         * Shows the School or Each class list, for the selected student group only.
         */
        const showToppers = (view) => {
            const group = topperGroupSelect?.value;

            topperTabs.forEach(tab => {
                const isActive = tab.dataset.topperTab === view;

                tab.classList.toggle('is-active', isActive);
                tab.setAttribute('aria-selected', String(isActive));
                tab.tabIndex = isActive ? 0 : -1;
            });

            studentToppers.querySelectorAll('[data-topper-view]').forEach(panel => {
                panel.hidden = panel.dataset.topperView !== view;
            });

            if (group) {
                studentToppers.querySelectorAll('[data-topper-group]').forEach(groupList => {
                    groupList.hidden = groupList.dataset.topperGroup !== group;
                });
            }
        };
        const activeTopperView = () => topperTabs.find(tab => tab.classList.contains('is-active'))?.dataset.topperTab ?? 'school';

        topperTabs.forEach((tab, index) => {
            tab.addEventListener('click', () => showToppers(tab.dataset.topperTab));
            tab.addEventListener('keydown', event => {
                if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') {
                    return;
                }

                const nextTab = topperTabs[(index + (event.key === 'ArrowRight' ? 1 : -1) + topperTabs.length) % topperTabs.length];

                showToppers(nextTab.dataset.topperTab);
                nextTab.focus();
            });
        });
        topperGroupSelect?.addEventListener('change', () => showToppers(activeTopperView()));
    }

    const geoMap = document.getElementById('geoMap');
    const geography = analyticsDashboardData.geography;

    if (geoMap && geography?.available) {
        const geoCanvas = document.getElementById('geoMapCanvas');
        const geoTooltip = document.getElementById('geoMapTooltip');
        const geoLegend = document.getElementById('geoMapLegend');
        const geoSummary = document.getElementById('geoMapSummary');
        const geoList = document.getElementById('geoMapList');
        const geoNote = document.getElementById('geoMapNote');
        const geoSubtitle = document.getElementById('geoMapSubtitle');
        const geoSchoolTooltip = document.getElementById('geoMapSchoolTooltip');
        const geoToggleButtons = Array.from(geoMap.querySelectorAll('[data-geo-indicator]'));
        const svgNamespace = 'http://www.w3.org/2000/svg';
        const geoIndicators = {
            health: {
                subtitle: 'Healthy BMI results by state, across CISCE and GoForFit schools',
                results: '==healthy BMI== results',
                rateLabel: '==healthy BMI==',
                breakdown: (positive, total) => `**${positive}** of the **${total}** recorded BMI results are healthy`,
            },
            fitness: {
                subtitle: 'Fitness results in the L5–L7 range by state, across CISCE and GoForFit schools',
                results: 'fitness results in the ==L5–L7== range',
                rateLabel: 'in the ==L5–L7== range',
                breakdown: (positive, total) => `**${positive}** of the **${total}** recorded fitness results are in the L5–L7 range`,
            },
        };
        const geoState = { indicator: 'health', stateCode: null };
        let geoPaths = [];

        /**
         * The colour of a rate step. The steps are CSS variables (--geo-step-1 … --geo-step-5) that follow the
         * selected indicator (navy for health, orange for fitness, as in the GoForFit logo) and the theme.
         */
        const geoStepColour = band => `var(--geo-step-${band + 1})`;

        const geoElement = (tag, className, text) => {
            const element = document.createElement(tag);

            if (className) {
                element.className = className;
            }

            if (text !== undefined) {
                element.textContent = text;
            }

            return element;
        };
        const formatCount = value => Number(value || 0).toLocaleString();

        /**
         * Text with **figures** in bold and the ==indicator term== highlighted, built as elements (never as HTML).
         * Example: '**145,731** of **459,322** ==healthy BMI== results'.
         */
        const geoRichText = (tag, className, text) => {
            const element = geoElement(tag, className);

            text.split(/(\*\*[^*]+\*\*|==[^=]+==)/).filter(Boolean).forEach(part => {
                if (part.startsWith('**')) {
                    element.appendChild(geoElement('b', 'geo-map-figure', part.slice(2, -2)));
                } else if (part.startsWith('==')) {
                    element.appendChild(geoElement('span', 'geo-map-term', part.slice(2, -2)));
                } else {
                    element.appendChild(document.createTextNode(part));
                }
            });

            return element;
        };
        const schoolsRich = count => `**${formatCount(count)}** ${count === 1 ? 'school' : 'schools'}`;
        const schoolsText = count => `${formatCount(count)} ${count === 1 ? 'school' : 'schools'}`;
        const geoData = () => geography.indicators[geoState.indicator];
        const geoStatesByCode = () => Object.fromEntries(geoData().states.map(state => [state.code, state]));
        const geoBandLabels = () => {
            const bands = geography.bands;

            return [
                `Below ${bands[0]}%`,
                ...bands.slice(0, -1).map((bound, index) => `${bound}–${bands[index + 1]}%`),
                `${bands[bands.length - 1]}% or more`,
            ];
        };
        const tooFewText = areas => areas
            .map(area => `${area.name} (${schoolsText(area.schools)})`)
            .join(', ');

        /**
         * Colours every state by its rate step; states below the minimums are hatched and states without results stay grey.
         */
        const paintGeoMap = () => {
            const states = geoStatesByCode();

            geoPaths.forEach(path => {
                const state = states[path.id];

                path.classList.toggle('is-empty', !state);
                path.classList.toggle('is-few', Boolean(state && !state.enough));
                path.classList.toggle('is-own', path.id === geography.school_state);
                path.classList.toggle('is-selected', path.id === geoState.stateCode);
                path.style.fill = state?.enough ? geoStepColour(state.band) : (state ? 'url(#geoMapFew)' : '');

                if (path.id === geography.school_state || path.id === geoState.stateCode) {
                    path.parentNode.appendChild(path);
                }
            });
        };

        const renderGeoLegend = () => {
            const items = geoBandLabels().map((label, index) => [label, `background:${geoStepColour(index)}`, '']);

            items.push(['Too few results', '', 'is-few'], ['No results', '', 'is-empty']);
            geoLegend.replaceChildren(...items.map(([label, style, modifier]) => {
                const item = geoElement('li');
                const swatch = geoElement('span', `geo-map-swatch ${modifier}`.trim());

                swatch.setAttribute('style', style);
                swatch.setAttribute('aria-hidden', 'true');
                item.append(swatch, label);

                return item;
            }));

            if (geography.school_state) {
                const ownItem = geoElement('li');
                const marker = geoElement('span', 'geo-map-swatch is-own');

                marker.setAttribute('aria-hidden', 'true');
                ownItem.append(marker, 'Your state');
                geoLegend.appendChild(ownItem);
            }
        };

        const geoRateBlock = (area, label) => {
            const block = geoElement('div', 'geo-map-summary-figure');

            block.append(
                geoElement('span', 'geo-map-summary-label', label),
                geoElement('strong', '', area.percentage === null || area.percentage === undefined ? '–' : `${area.percentage.toFixed(1)}%`),
                geoRichText('span', 'geo-map-summary-meta', area.positive === null
                    ? `Too few results · **${formatCount(area.total)}** results · from ${schoolsRich(area.schools)}`
                    : `${geoIndicators[geoState.indicator].breakdown(formatCount(area.positive), formatCount(area.total))} · from ${schoolsRich(area.schools)}`)
            );

            if (area.percentage !== null && area.percentage !== undefined) {
                block.querySelector('strong').appendChild(geoRichText('small', 'geo-map-summary-rate-label', ` ${geoIndicators[geoState.indicator].rateLabel}`));
            }

            return block;
        };

        /**
         * One school of a district: its name and rate, with a bar for the rate.
         */
        const geoSchoolItem = (district, position) => {
            const [positive, total, schoolName] = district.school_results[position];
            const isOwn = position === district.own_school;
            const rate = total > 0 ? positive / total * 100 : 0;
            const item = geoElement('li', isOwn ? 'geo-map-school is-own' : 'geo-map-school');
            const name = geoElement('span', 'geo-map-school-name', schoolName);
            const bar = geoElement('span', 'geo-map-school-bar');
            const fill = geoElement('i');

            if (isOwn) {
                name.appendChild(geoElement('span', 'geo-map-own-badge', 'Your school'));
            }

            fill.style.width = `${rate}%`;
            bar.appendChild(fill);
            bar.setAttribute('aria-hidden', 'true');
            item.append(
                geoElement('span', 'geo-map-school-rank', String(position + 1)),
                name,
                bar,
                geoElement('span', 'geo-map-school-rate', `${rate.toFixed(1)}%`)
            );

            return item;
        };

        /**
         * The schools of a district for the hover card: the best few, plus the viewing school when it is further down.
         */
        const geoSchoolPreview = (district, limit = 8) => {
            const positions = district.school_results.map((result, position) => position).slice(0, limit);

            if (district.own_school !== null && district.own_school >= limit) {
                positions.push(district.own_school);
            }

            return positions;
        };

        const geoRow = (area, rank, interactive, districtIndex = null) => {
            const item = geoElement('li');
            const hasSchools = districtIndex !== null && (area.school_results?.length ?? 0) > 0;
            const row = geoElement(interactive || hasSchools ? 'button' : 'div', 'geo-map-row');
            const name = geoElement('span', 'geo-map-row-name', area.name);
            const bar = geoElement('span', 'geo-map-row-bar');
            const fill = geoElement('i');
            const rateText = `${area.percentage.toFixed(1)}%`;
            const resultsText = `${rateText}, ${formatCount(area.positive)} of ${formatCount(area.total)} results`;

            fill.style.width = `${area.percentage}%`;
            fill.style.background = geoStepColour(area.band);
            bar.appendChild(fill);
            bar.setAttribute('aria-hidden', 'true');

            if (area.code && area.code === geography.school_state) {
                item.classList.add('is-own');
                name.appendChild(geoElement('span', 'geo-map-own-badge', 'Your state'));
            }

            if (hasSchools && area.own_school !== null) {
                item.classList.add('is-own');
                name.appendChild(geoElement('span', 'geo-map-own-badge', 'Your district'));
            }

            row.append(
                geoElement('span', 'geo-map-row-rank', String(rank)),
                name,
                bar,
                geoElement('span', 'geo-map-row-value', rateText),
                geoRichText('span', 'geo-map-row-meta', schoolsRich(area.schools))
            );

            if (interactive) {
                row.type = 'button';
                row.dataset.geoState = area.code;
                row.setAttribute('aria-label', `${area.name}: ${resultsText}, ${schoolsText(area.schools)}. Show districts.`);
            }

            item.appendChild(row);

            if (hasSchools) {
                const schoolList = geoElement('ol', 'geo-map-schools');

                schoolList.id = `geoMapSchools${districtIndex}`;
                schoolList.hidden = true;
                schoolList.replaceChildren(...area.school_results.map((result, position) => geoSchoolItem(area, position)));
                row.type = 'button';
                row.dataset.geoDistrict = String(districtIndex);
                row.setAttribute('aria-expanded', 'false');
                row.setAttribute('aria-controls', schoolList.id);
                row.setAttribute('aria-label', `${area.name}: ${resultsText}, ${schoolsText(area.schools)}. Show schools.`);
                item.appendChild(schoolList);
            }

            return item;
        };

        /**
         * Shows the national figure and the ranked states, or, with a state selected, that state and its districts.
         */
        const renderGeoList = () => {
            const data = geoData();
            const selectedState = geoState.stateCode ? geoStatesByCode()[geoState.stateCode] : null;
            const areas = selectedState ? selectedState.districts : data.states;
            const rated = areas.filter(area => area.enough);
            const tooFew = areas.filter(area => !area.enough);
            const notes = [];

            if (selectedState) {
                const back = geoElement('button', 'geo-map-back', '← All states');

                back.type = 'button';
                back.addEventListener('click', () => selectGeoState(null));
                geoSummary.replaceChildren(back, geoRateBlock(selectedState, `${selectedState.name} · ${areas.length} ${areas.length === 1 ? 'district' : 'districts'}`));
            } else {
                geoSummary.replaceChildren(geoRateBlock(data.national, `National · ${data.national.states} states`));
            }

            hideGeoSchoolTooltip();

            if (selectedState) {
                geoList.replaceChildren(...areas.map((area, index) => geoRow(area, index + 1, false, index)));
            } else {
                geoList.replaceChildren(...rated.map((area, index) => geoRow(area, index + 1, true)));

                if (rated.length === 0) {
                    geoList.appendChild(geoElement('li', 'geo-map-empty', 'No state has enough results for a rate.'));
                }

                if (tooFew.length > 0) {
                    notes.push(`Too few results: ${tooFewText(tooFew)}.`);
                }
            }


            if (!selectedState && data.unmapped.schools > 0) {
                notes.push(`${schoolsText(data.unmapped.schools)} with no recognised state count only in the national figure.`);
            }

            if (!selectedState && rated.length > 0) {
                notes.push('Select a state to see its districts.');
            }

            if (selectedState && areas.some(area => area.school_results.length > 0)) {
                notes.push('Hover over a district to see its schools, or select it to list them all.');
            }

            geoNote.textContent = notes.join(' ');

            const geoWords = geoState.indicator === 'health'
                ? { results: 'health results', rate: 'show a healthy BMI' }
                : { results: 'fitness results', rate: 'are in the L5–L7 range' };
            const comparable = areas.filter(area => area.enough && area.percentage !== null && area.percentage !== undefined);
            const ordered = [...comparable].sort((first, second) => second.percentage - first.percentage);
            const place = selectedState ? 'district' : 'state';
            let geoText = selectedState
                ? `In **${selectedState.name}**, **${formatPercent(selectedState.percentage)}** of ${geoWords.results} ${geoWords.rate}.`
                : `Nationally, **${formatPercent(data.national.percentage)}** of ${geoWords.results} ${geoWords.rate}.`;

            if (ordered.length > 1) {
                geoText += ` The highest ${place} is **${ordered[0].name}** (**${formatPercent(ordered[0].percentage)}**) and the lowest is **${ordered[ordered.length - 1].name}** (**${formatPercent(ordered[ordered.length - 1].percentage)}**), of ${ordered.length} ${place}s with enough results.`;
            } else if (ordered.length === 1) {
                geoText += ` Only **${ordered[0].name}** has enough results to compare.`;
            }

            if (selectedState && (selectedState.percentage === null || selectedState.percentage === undefined)) {
                geoText = `**${selectedState.name}** has too few results for a reliable rate yet.`;
            }

            setGraphInterpretation(geoMap, geoText);
        };

        const renderGeoMap = () => {
            geoMap.dataset.geoIndicator = geoState.indicator;
            geoSubtitle.textContent = geoIndicators[geoState.indicator].subtitle;
            paintGeoMap();
            renderGeoLegend();
            renderGeoList();
        };

        const selectGeoState = code => {
            geoState.stateCode = code && geoStatesByCode()[code] ? code : null;
            renderGeoMap();
        };

        const hideGeoTooltip = () => {
            geoTooltip.hidden = true;
        };

        let highlightedGeoPath = null;

        /**
         * Highlights one state (or none) and redraws the own, selected and hovered states last,
         * so their borders sit above the neighbouring states' borders.
         */
        const highlightGeoPath = hoveredPath => {
            if ((hoveredPath ?? null) === highlightedGeoPath) {
                return;
            }

            highlightedGeoPath = hoveredPath ?? null;
            geoPaths.forEach(path => path.classList.toggle('is-hovered', path === hoveredPath));
            [
                geoPaths.find(path => path.classList.contains('is-own')),
                geoPaths.find(path => path.classList.contains('is-selected')),
                hoveredPath,
            ].forEach(path => path?.parentNode?.appendChild(path));
        };

        const showGeoTooltip = (path, event) => {
            const state = geoStatesByCode()[path.id];
            const figure = geoCanvas.parentElement.getBoundingClientRect();
            const lines = [geoElement('strong', '', state?.name ?? geography.state_names?.[path.id] ?? path.getAttribute('name') ?? '')];

            if (!state) {
                lines.push(geoElement('span', '', 'No results'));
            } else if (!state.enough) {
                lines.push(geoRichText('span', '', `Too few results · ${schoolsRich(state.schools)}`));
            } else {
                const rate = geoElement('b', 'geo-map-tooltip-rate', `${state.percentage.toFixed(1)}%`);

                rate.appendChild(geoRichText('small', '', ` ${geoIndicators[geoState.indicator].rateLabel}`));
                lines.push(
                    rate,
                    geoRichText('span', '', geoIndicators[geoState.indicator].breakdown(formatCount(state.positive), formatCount(state.total))),
                    geoRichText('span', '', `from ${schoolsRich(state.schools)}`)
                );
            }

            if (path.id === geography.school_state) {
                lines.push(geoElement('span', 'geo-map-own-badge', 'Your state'));
            }

            geoTooltip.replaceChildren(...lines);
            geoTooltip.style.setProperty('--geo-tooltip-stripe', state?.enough ? geoStepColour(state.band) : 'var(--geo-empty)');
            geoTooltip.hidden = false;

            const left = Math.min(Math.max(event.clientX - figure.left + 14, 0), figure.width - geoTooltip.offsetWidth);
            const top = Math.max(event.clientY - figure.top - geoTooltip.offsetHeight - 10, 0);

            geoTooltip.style.left = `${Math.max(left, 0)}px`;
            geoTooltip.style.top = `${top}px`;
        };

        geoToggleButtons.forEach(button => {
            button.addEventListener('click', () => {
                geoState.indicator = button.dataset.geoIndicator;
                geoToggleButtons.forEach(toggle => toggle.setAttribute('aria-pressed', String(toggle === button)));
                selectGeoState(geoState.stateCode);
            });
        });

        const geoDistrictOf = row => {
            const selectedState = geoState.stateCode ? geoStatesByCode()[geoState.stateCode] : null;

            return selectedState?.districts[Number(row.dataset.geoDistrict)] ?? null;
        };

        /**
         * Shows the hover card of a district's schools beside its row: to the left of the list on wide screens, below the row on narrow ones.
         */
        const showGeoSchoolTooltip = row => {
            const district = geoDistrictOf(row);

            if (!district) {
                return;
            }

            const positions = geoSchoolPreview(district);
            const list = geoElement('ol', 'geo-map-schools');
            const hiddenCount = district.school_results.length - positions.length;
            const side = geoSchoolTooltip.parentElement.getBoundingClientRect();
            const rowBox = row.getBoundingClientRect();

            list.replaceChildren(...positions.map(position => geoSchoolItem(district, position)));
            geoSchoolTooltip.replaceChildren(
                geoElement('strong', '', `${district.name} · ${schoolsText(district.schools)}`),
                geoRichText('span', 'geo-map-school-tooltip-meta', `**${district.percentage.toFixed(1)}%** ${geoIndicators[geoState.indicator].rateLabel} · ${geoIndicators[geoState.indicator].breakdown(formatCount(district.positive), formatCount(district.total))}`),
                list
            );

            if (hiddenCount > 0) {
                geoSchoolTooltip.appendChild(geoElement('span', 'geo-map-school-tooltip-meta', `+${hiddenCount} more · select the district to list them all`));
            }

            geoSchoolTooltip.style.setProperty('--geo-tooltip-stripe', geoStepColour(district.band));
            geoSchoolTooltip.hidden = false;

            if (window.matchMedia('(max-width: 900px)').matches) {
                geoSchoolTooltip.style.top = `${rowBox.bottom - side.top + 4}px`;
            } else {
                geoSchoolTooltip.style.top = `${Math.max(rowBox.top - side.top, 0)}px`;
            }
        };

        const hideGeoSchoolTooltip = () => {
            geoSchoolTooltip.hidden = true;
        };

        geoList.addEventListener('click', event => {
            const stateRow = event.target.closest('[data-geo-state]');
            const districtRow = event.target.closest('[data-geo-district]');

            if (stateRow) {
                selectGeoState(stateRow.dataset.geoState);
            } else if (districtRow) {
                const schoolList = document.getElementById(districtRow.getAttribute('aria-controls'));
                const isExpanded = districtRow.getAttribute('aria-expanded') === 'true';

                districtRow.setAttribute('aria-expanded', String(!isExpanded));
                schoolList.hidden = isExpanded;
                hideGeoSchoolTooltip();
            }
        });
        geoList.addEventListener('mouseover', event => {
            const row = event.target.closest('[data-geo-state]');
            const districtRow = event.target.closest('[data-geo-district]');

            highlightGeoPath(geoPaths.find(path => path.id === row?.dataset.geoState));

            if (districtRow && districtRow.getAttribute('aria-expanded') !== 'true') {
                showGeoSchoolTooltip(districtRow);
            } else {
                hideGeoSchoolTooltip();
            }
        });
        geoList.addEventListener('focusin', event => {
            const districtRow = event.target.closest('[data-geo-district]');

            if (districtRow && districtRow.getAttribute('aria-expanded') !== 'true') {
                showGeoSchoolTooltip(districtRow);
            }
        });
        geoList.addEventListener('focusout', hideGeoSchoolTooltip);
        geoList.addEventListener('mouseleave', () => {
            highlightGeoPath(null);
            hideGeoSchoolTooltip();
        });
        geoList.parentElement.addEventListener('scroll', hideGeoSchoolTooltip);
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                hideGeoSchoolTooltip();
            }
        });

        /**
         * Loads the India map drawing, removes its unused point layers, adds the hatch pattern and the "your state" marker.
         */
        fetch(analyticsDashboardData.indiaMapUrl)
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Map request failed with ${response.status}`);
                }

                return response.text();
            })
            .then(markup => {
                geoCanvas.innerHTML = markup;

                const svg = geoCanvas.querySelector('svg');

                if (!svg) {
                    throw new Error('The map file has no drawing.');
                }

                const labelPoints = svg.querySelector('#label_points');
                const ownPoint = geography.school_state ? labelPoints?.querySelector(`[id="${geography.school_state}"]`) : null;
                const defs = document.createElementNS(svgNamespace, 'defs');
                const pattern = document.createElementNS(svgNamespace, 'pattern');
                const patternBackground = document.createElementNS(svgNamespace, 'rect');
                const patternLine = document.createElementNS(svgNamespace, 'line');

                svg.removeAttribute('width');
                svg.removeAttribute('height');
                svg.setAttribute('viewBox', '0 0 1000 1000');
                svg.classList.add('geo-map-svg');
                svg.querySelector('#points')?.remove();

                Object.entries({ id: 'geoMapFew', width: 6, height: 6, patternUnits: 'userSpaceOnUse', patternTransform: 'rotate(45)' })
                    .forEach(([name, value]) => pattern.setAttribute(name, value));
                Object.entries({ width: 6, height: 6, class: 'geo-map-few-background' }).forEach(([name, value]) => patternBackground.setAttribute(name, value));
                Object.entries({ x1: 0, y1: 0, x2: 0, y2: 6, class: 'geo-map-few-line' }).forEach(([name, value]) => patternLine.setAttribute(name, value));
                pattern.append(patternBackground, patternLine);
                defs.appendChild(pattern);
                svg.prepend(defs);

                if (ownPoint) {
                    const marker = document.createElementNS(svgNamespace, 'g');
                    const ring = document.createElementNS(svgNamespace, 'circle');
                    const dot = document.createElementNS(svgNamespace, 'circle');

                    marker.setAttribute('class', 'geo-map-own-marker');
                    [[ring, 10], [dot, 4]].forEach(([circle, radius]) => {
                        circle.setAttribute('cx', ownPoint.getAttribute('cx'));
                        circle.setAttribute('cy', ownPoint.getAttribute('cy'));
                        circle.setAttribute('r', String(radius));
                        marker.appendChild(circle);
                    });
                    svg.appendChild(marker);
                }

                labelPoints?.remove();
                geoPaths = Array.from(svg.querySelectorAll('#features path'));
                geoPaths.forEach(path => {
                    path.addEventListener('pointerenter', () => highlightGeoPath(path));
                    path.addEventListener('pointermove', event => showGeoTooltip(path, event));
                    path.addEventListener('pointerleave', () => {
                        highlightGeoPath(null);
                        hideGeoTooltip();
                    });
                    path.addEventListener('click', event => {
                        selectGeoState(geoState.stateCode === path.id ? null : path.id);
                        showGeoTooltip(path, event);
                    });
                });
                paintGeoMap();
            })
            .catch(error => {
                console.error('Could not load the India map:', error);
                geoCanvas.replaceChildren(geoElement('p', 'geo-map-error', 'The map could not be loaded; the list beside it still shows every state.'));
            });

        renderGeoMap();
    }

    const sidebarMenuGroups = Array.from(document.querySelectorAll('.sidebar-navigation .nav-group'));

    sidebarMenuGroups.forEach(group => {
        group.addEventListener('toggle', () => {
            if (!group.open) {
                return;
            }

            sidebarMenuGroups.forEach(otherGroup => {
                if (otherGroup !== group && otherGroup.open) {
                    otherGroup.open = false;
                }
            });
        });
    });

    if (themeToggle) {
        const isDark = document.body.dataset.theme === 'dark';
        const label = isDark ? 'Switch to light theme' : 'Switch to dark theme';

        themeToggle.setAttribute('aria-pressed', String(isDark));
        themeToggle.setAttribute('aria-label', label);
        themeToggle.setAttribute('title', label);

        themeToggle.addEventListener('click', () => {
            const isDark = document.body.dataset.theme !== 'dark';
            const theme = isDark ? 'dark' : 'light';
            const label = isDark ? 'Switch to light theme' : 'Switch to dark theme';

            localStorage.setItem('analyticsDashboardTheme', theme);
            document.body.dataset.theme = theme;
            themeToggle.setAttribute('aria-pressed', String(isDark));
            themeToggle.setAttribute('aria-label', label);
            themeToggle.setAttribute('title', label);
        });
    }

    if (sidebarVisibilityToggle && dashboardShell) {
        const updateSidebarVisibility = isVisible => {
            const label = isVisible ? 'Hide sidebar' : 'Show sidebar';

            dashboardShell.classList.toggle('sidebar-hidden', !isVisible);
            sidebarVisibilityToggle.setAttribute('aria-expanded', String(isVisible));
            sidebarVisibilityToggle.setAttribute('aria-label', label);
            sidebarVisibilityToggle.setAttribute('title', label);
        };

        updateSidebarVisibility(!dashboardShell.classList.contains('sidebar-hidden'));
        sidebarVisibilityToggle.addEventListener('click', () => {
            updateSidebarVisibility(sidebarVisibilityToggle.getAttribute('aria-expanded') !== 'true');
        });
    }

    if (fullscreenToggle && dashboardShell && dashboardUiStatus) {
        const showFullscreenError = message => {
            dashboardUiStatus.textContent = message;
            dashboardUiStatus.hidden = false;
        };

        const updateFullscreenToggle = () => {
            const isFullscreen = document.fullscreenElement === dashboardShell;
            const label = isFullscreen ? 'Exit full screen' : 'Enter full screen';

            fullscreenToggle.classList.toggle('is-active', isFullscreen);
            fullscreenToggle.setAttribute('aria-pressed', String(isFullscreen));
            fullscreenToggle.setAttribute('aria-label', label);
            fullscreenToggle.setAttribute('title', label);
        };

        fullscreenToggle.addEventListener('click', () => {
            dashboardUiStatus.hidden = true;

            if (document.fullscreenElement === dashboardShell) {
                if (typeof document.exitFullscreen !== 'function') {
                    showFullscreenError('Full-screen mode could not be closed in this browser.');

                    return;
                }

                document.exitFullscreen().catch(() => {
                    showFullscreenError('Could not exit full-screen mode.');
                });

                return;
            }

            if (typeof dashboardShell.requestFullscreen !== 'function') {
                showFullscreenError('Full-screen mode is not available in this browser.');

                return;
            }

            dashboardShell.requestFullscreen().catch(() => {
                showFullscreenError('Could not enter full-screen mode.');
            });
        });

        document.addEventListener('fullscreenchange', () => {
            dashboardUiStatus.hidden = true;
            updateFullscreenToggle();
        });

        updateFullscreenToggle();
    }

    const setProfileMenuOpen = isOpen => {
        if (!profileToggle || !profileMenu) {
            return;
        }

        profileMenu.hidden = !isOpen;
        profileToggle.setAttribute('aria-expanded', String(isOpen));
    };

    if (profileToggle && profileMenu) {
        profileToggle.addEventListener('click', () => {
            setProfileMenuOpen(profileToggle.getAttribute('aria-expanded') !== 'true');
        });

        document.addEventListener('click', event => {
            if (!profileMenu.contains(event.target) && !profileToggle.contains(event.target)) {
                setProfileMenuOpen(false);
            }
        });
    }

    if (!sidebar || !menuToggle || !closeButton || !backdrop) {
        return;
    }

    const closeSidebar = () => {
        sidebar.classList.remove('is-open');
        backdrop.classList.remove('is-visible');
        menuToggle.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('analytics-menu-open');
    };

    const openSidebar = () => {
        sidebar.classList.add('is-open');
        backdrop.classList.add('is-visible');
        menuToggle.setAttribute('aria-expanded', 'true');
        document.body.classList.add('analytics-menu-open');
    };

    menuToggle.addEventListener('click', openSidebar);
    closeButton.addEventListener('click', closeSidebar);
    backdrop.addEventListener('click', closeSidebar);
    navigationLinks.forEach(link => link.addEventListener('click', closeSidebar));

    const schoolComparison = document.querySelector('[data-school-comparison]');

    if (schoolComparison) {
        const comparisonCards = schoolComparison.querySelectorAll('[data-comparison-card]');
        const rankingNote = schoolComparison.querySelector('[data-ranking-note]');
        const rankedAtLabel = schoolComparison.querySelector('[data-ranked-at]');
        const comparisonState = new Map();
        const formatRate = value => `${Number(value).toFixed(1)}%`;
        const formatCount = value => Number(value || 0).toLocaleString();
        const formatDate = value => new Date(value).toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
        const ordinal = value => {
            const lastTwo = value % 100;
            const suffix = lastTwo >= 11 && lastTwo <= 13 ? 'th' : ({ 1: 'st', 2: 'nd', 3: 'rd' }[value % 10] || 'th');

            return `${value.toLocaleString()}${suffix}`;
        };
        const schoolsWord = count => `${count.toLocaleString()} ${count === 1 ? 'school' : 'schools'}`;

        const rankingTooltip = document.createElement('div');
        rankingTooltip.className = 'health-chart-tooltip ranking-tooltip';
        rankingTooltip.id = 'rankingTooltip';
        rankingTooltip.setAttribute('role', 'tooltip');
        rankingTooltip.setAttribute('aria-hidden', 'true');
        document.body.append(rankingTooltip);

        const cardInfo = card => {
            const percentage = card.dataset.schoolPercentage === '' ? null : Number(card.dataset.schoolPercentage);
            let about = [];

            try {
                about = JSON.parse(card.dataset.about || '[]');
            } catch {
                about = [];
            }

            return {
                title: card.dataset.indicatorTitle || '',
                unit: card.dataset.unit || 'results',
                positiveWord: card.dataset.positiveWord || 'positive',
                about,
                percentage,
                positive: Number(card.dataset.schoolPositive) || 0,
                results: Number(card.dataset.schoolResults) || 0,
                ...(comparisonState.get(card) || {}),
            };
        };

        const tooltipContent = (card, target) => {
            const info = cardInfo(card);
            const national = info.national || null;
            const tip = target.dataset.comparisonTip;

            if (tip === 'about') {
                return { title: `What is counted: ${info.title}`, lines: info.about };
            }

            if (tip === 'school') {
                return {
                    title: 'Your school',
                    lines: info.percentage === null
                        ? [`Your school has no ${info.unit} this academic year.`]
                        : [
                            `${formatCount(info.positive)} of your school's ${formatCount(info.results)} ${info.unit} this year are ${info.positiveWord}.`,
                            `${formatCount(info.positive)} ÷ ${formatCount(info.results)} × 100 = ${formatRate(info.percentage)}`,
                        ],
                };
            }

            if (tip === 'national') {
                if (!national) {
                    return { title: 'Nationwide', lines: ['The nationwide rate is not available right now.'] };
                }

                if (info.nationalSource === 'cisce') {
                    return {
                        title: 'Nationwide (CISCE schools only for now)',
                        lines: [
                            `${formatRate(national.percentage)} of ${formatCount(national.sample_size)} ${info.unit} of CISCE schools are ${info.positiveWord}.`,
                            'GoForFit schools are added once the first nightly ranking has run.',
                        ],
                    };
                }

                return {
                    title: 'Nationwide',
                    lines: [
                        `Across ${schoolsWord(Number(national.schools) || 0)} nationwide, ${formatCount(national.positive)} of ${formatCount(national.sample_size)} ${info.unit} are ${info.positiveWord}.`,
                        `${formatCount(national.positive)} ÷ ${formatCount(national.sample_size)} × 100 = ${formatRate(national.percentage)}`,
                        'Every school\'s results are added together, so bigger schools count more.',
                    ],
                };
            }

            if (tip === 'scale') {
                const lines = [
                    info.percentage === null
                        ? `Your school: no ${info.unit} this year.`
                        : `Your school (blue bar): ${formatRate(info.percentage)} of ${info.unit} ${info.positiveWord}.`,
                    national
                        ? `Nationwide (dark line): ${formatRate(national.percentage)} of ${info.unit} ${info.positiveWord}.`
                        : 'Nationwide: not available right now.',
                ];

                if (info.percentage !== null && national) {
                    const difference = Math.round((info.percentage - Number(national.percentage)) * 10) / 10;

                    lines.push(difference === 0
                        ? 'Your school is the same as the nationwide rate.'
                        : `Your school is ${Math.abs(difference).toFixed(1)} points ${difference > 0 ? 'above' : 'below'} the nationwide rate.`);
                }

                return { title: info.title, lines };
            }

            if (tip === 'gap') {
                if (info.percentage === null || !national) {
                    return { title: 'Difference', lines: ['There is nothing to compare yet.'] };
                }

                const difference = Math.round((info.percentage - Number(national.percentage)) * 10) / 10;

                return {
                    title: 'Difference',
                    lines: [
                        'Your school\'s rate minus the nationwide rate:',
                        `${formatRate(info.percentage)} − ${formatRate(national.percentage)} = ${difference > 0 ? '+' : ''}${difference.toFixed(1)} points`,
                    ],
                };
            }

            if (tip === 'minimum') {
                return {
                    title: 'Why your school is not ranked yet',
                    lines: [
                        `A school needs at least ${formatCount(info.minimum)} ${info.unit} to be ranked. Your school has ${formatCount(target.dataset.rankResults)}.`,
                        'With only a few results, one good or bad day could put a school at the top or bottom, so small schools are not ranked yet.',
                        'Ranks are updated every night.',
                    ],
                };
            }

            if (tip === 'rank') {
                const rank = Number(target.dataset.rank) || 0;
                const total = Number(target.dataset.rankTotal) || 0;
                const where = target.dataset.rankWhere;

                return {
                    title: target.dataset.rankLabel || 'Rank',
                    lines: rank
                        ? [
                            `Your school is ${ordinal(rank)} of ${schoolsWord(total)} ${where}.`,
                            `Schools are ordered by their rate of ${info.unit} ${info.positiveWord}, highest first. Only schools with at least ${formatCount(info.minimum)} ${info.unit} are ranked.`,
                            'Schools with the same rate share a rank.',
                        ]
                        : [target.dataset.rankReason || 'No rank is available here.'],
                };
            }

            return null;
        };

        const hideRankingTooltip = () => {
            rankingTooltip.classList.remove('is-visible');
            rankingTooltip.setAttribute('aria-hidden', 'true');
        };

        const showRankingTooltip = (target, event) => {
            const card = target.closest('[data-comparison-card]');
            const content = card ? tooltipContent(card, target) : null;

            if (!content) {
                return;
            }

            const title = document.createElement('strong');
            const body = document.createElement('div');
            title.className = 'health-chart-tooltip-title';
            title.textContent = content.title;
            body.className = 'ranking-tooltip-lines';

            content.lines.forEach(line => {
                const paragraph = document.createElement('p');
                paragraph.textContent = line;
                body.append(paragraph);
            });

            rankingTooltip.replaceChildren(title, body);
            rankingTooltip.setAttribute('aria-hidden', 'false');
            rankingTooltip.classList.add('is-visible');

            const bounds = target.getBoundingClientRect();
            const x = Number.isFinite(event?.clientX) ? event.clientX + 14 : bounds.left;
            const y = Number.isFinite(event?.clientY) ? event.clientY + 14 : bounds.bottom + 6;

            positionTooltip(rankingTooltip, x, y);
        };

        schoolComparison.addEventListener('pointerover', event => {
            const target = event.target.closest('[data-comparison-tip]');

            if (target && !target.contains(event.relatedTarget)) {
                showRankingTooltip(target, event);
            }
        });
        schoolComparison.addEventListener('pointermove', event => {
            if (event.target.closest('[data-comparison-tip]') && rankingTooltip.classList.contains('is-visible')) {
                positionTooltip(rankingTooltip, event.clientX + 14, event.clientY + 14);
            }
        });
        schoolComparison.addEventListener('pointerout', event => {
            const target = event.target.closest('[data-comparison-tip]');

            if (target && !target.contains(event.relatedTarget)) {
                hideRankingTooltip();
            }
        });
        schoolComparison.addEventListener('focusin', event => {
            const target = event.target.closest('[data-comparison-tip]');

            if (target) {
                showRankingTooltip(target);
            }
        });
        schoolComparison.addEventListener('focusout', hideRankingTooltip);
        schoolComparison.addEventListener('click', event => {
            const target = event.target.closest('.comparison-info');

            if (target) {
                showRankingTooltip(target);
            }
        });
        schoolComparison.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                hideRankingTooltip();
            }
        });

        const tipElement = (tagName, className, tip, data = {}) => {
            const element = document.createElement(tagName);
            element.className = className;
            element.tabIndex = 0;
            element.dataset.comparisonTip = tip;
            element.setAttribute('aria-describedby', 'rankingTooltip');
            Object.entries(data).forEach(([key, value]) => {
                element.dataset[key] = value;
            });

            return element;
        };

        const renderRankMessage = (card, message) => {
            const rows = card.querySelector('[data-ranking-rows]');

            if (!rows) {
                return;
            }

            const text = document.createElement('small');
            text.className = 'scorecard-muted';
            text.textContent = message;
            rows.replaceChildren(text);
        };

        const renderRankRows = (card, ranking, minimumResults) => {
            const rows = card.querySelector('[data-ranking-rows]');
            const info = cardInfo(card);

            if (!rows) {
                return;
            }

            const results = ranking ? Number(ranking.results) || 0 : info.results;

            if (!ranking || (ranking.national.rank === null && results < minimumResults)) {
                const progress = tipElement('div', 'scorecard-cell scorecard-progress', 'minimum', { rankResults: String(results) });
                const label = document.createElement('span');
                const track = document.createElement('span');
                const fill = document.createElement('span');
                const count = document.createElement('small');

                label.className = 'scorecard-rank-label';
                label.textContent = 'Not ranked yet';
                track.className = 'scorecard-progress-track';
                track.setAttribute('role', 'img');
                track.setAttribute('aria-label', `${results} of ${minimumResults} results needed to be ranked`);
                fill.style.setProperty('--progress', `${minimumResults > 0 ? Math.min(100, (results / minimumResults) * 100) : 0}%`);
                track.append(fill);
                count.textContent = `${formatCount(results)} of ${formatCount(minimumResults)} results needed`;
                progress.append(label, track, count);
                rows.replaceChildren(progress);

                return;
            }

            const scopeRow = (scope, label, where) => {
                const scopeRanking = ranking[scope] || { rank: null, total_schools: 0 };
                const rank = Number(scopeRanking.rank) || null;
                const totalSchools = Number(scopeRanking.total_schools) || 0;
                const scopeLabel = scopeRanking.name ? `${label} · ${scopeRanking.name}` : label;

                return {
                    rank,
                    totalSchools,
                    data: {
                        rankLabel: scopeLabel,
                        rank: rank ? String(rank) : '',
                        rankTotal: String(totalSchools),
                        rankWhere: scope === 'national' ? where : `${where} ${scopeRanking.name}`,
                        rankReason: scope !== 'national' && !scopeRanking.name
                            ? `Your school has no ${label.toLowerCase()} recorded, so it has no ${label.toLowerCase()} rank.`
                            : 'No rank is available here.',
                    },
                };
            };

            const national = scopeRow('national', 'National', 'nationwide');
            const nationalElement = tipElement('div', 'scorecard-cell scorecard-rank', 'rank', national.data);
            const nationalValue = document.createElement('strong');
            const nationalWhere = document.createElement('small');

            nationalValue.textContent = national.rank ? `${ordinal(national.rank)} of ${schoolsWord(national.totalSchools)}` : 'Not available';
            nationalWhere.textContent = 'nationwide';
            nationalElement.append(nationalValue, nationalWhere);

            const local = document.createElement('div');
            local.className = 'scorecard-rank-local';

            [['regional', 'Region', 'in region'], ['zonal', 'Zone', 'in zone']].forEach(([scope, label, where]) => {
                const scopeRank = scopeRow(scope, label, where);
                const element = tipElement('span', 'scorecard-rank-chip', 'rank', scopeRank.data);

                element.textContent = scopeRank.rank
                    ? `${ordinal(scopeRank.rank)} of ${scopeRank.totalSchools.toLocaleString()} ${where}`
                    : `No ${label.toLowerCase()} rank`;
                local.append(element);
            });

            rows.replaceChildren(nationalElement, local);
        };

        const renderNationalRate = (card, nationalRate, nationalSource) => {
            const value = card.querySelector('[data-national-value]');
            const sample = card.querySelector('[data-national-sample]');
            const marker = card.querySelector('[data-national-marker]');
            const scale = card.querySelector('[data-comparison-scale]');
            const gap = card.querySelector('[data-comparison-gap]');
            const gapNote = card.querySelector('[data-comparison-gap-note]');
            const info = cardInfo(card);
            const schoolText = info.percentage === null ? 'Your school has no results' : `Your school ${formatRate(info.percentage)}`;

            comparisonState.set(card, { ...(comparisonState.get(card) || {}), national: nationalRate, nationalSource });
            gap.classList.remove('is-above', 'is-below');

            if (!nationalRate) {
                value.textContent = 'N/A';
                sample.textContent = 'Not available right now';
                marker.hidden = true;
                scale.setAttribute('aria-label', `${schoolText}; nationwide rate not available`);
                gap.textContent = '—';
                gapNote.textContent = info.percentage === null ? 'No results this year' : 'Nationwide not available';

                return;
            }

            const nationalPercentage = Number(nationalRate.percentage);
            value.textContent = formatRate(nationalPercentage);
            sample.textContent = nationalSource === 'cisce'
                ? `${formatCount(nationalRate.sample_size)} results · CISCE only`
                : `${formatCount(nationalRate.sample_size)} results`;
            marker.style.setProperty('--national-rate', `${Math.min(100, Math.max(0, nationalPercentage))}%`);
            marker.hidden = false;
            scale.setAttribute('aria-label', `${schoolText}; nationwide ${formatRate(nationalPercentage)}`);

            if (info.percentage === null) {
                gap.textContent = '—';
                gapNote.textContent = 'No results this year';

                return;
            }

            const difference = Math.round((info.percentage - nationalPercentage) * 10) / 10;
            gap.classList.toggle('is-above', difference > 0);
            gap.classList.toggle('is-below', difference < 0);
            gap.textContent = difference === 0
                ? '0.0 pts'
                : `${difference > 0 ? '▲' : '▼'} ${Math.abs(difference).toFixed(1)} pts`;
            gapNote.textContent = difference === 0
                ? 'same as nationwide'
                : `${difference > 0 ? 'above' : 'below'} nationwide`;
        };

        const loadSchoolComparison = async () => {
            if (!analyticsDashboardData.nationalComparisonUrl || !analyticsDashboardData.academicYear) {
                comparisonCards.forEach(card => {
                    renderNationalRate(card, null, null);
                    renderRankMessage(card, 'Not available right now');
                });

                return;
            }

            try {
                const params = new URLSearchParams({ academic_year: analyticsDashboardData.academicYear });
                const response = await fetch(`${analyticsDashboardData.nationalComparisonUrl}?${params.toString()}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error(`National comparison returned HTTP ${response.status}`);
                }

                const result = await response.json();
                const minimumResults = result.minimum_results || {};

                comparisonCards.forEach(card => {
                    const key = card.dataset.comparisonCard;
                    const minimum = Number(minimumResults[key]) || 0;

                    comparisonState.set(card, { ...(comparisonState.get(card) || {}), minimum });
                    renderNationalRate(card, result.national?.[key] || null, result.national_source);

                    if (result.rankings) {
                        renderRankRows(card, result.rankings[key] || null, minimum);
                    } else {
                        renderRankMessage(card, 'Ranks appear after the first nightly ranking');
                    }
                });

                if (result.ranked_at) {
                    if (rankedAtLabel) {
                        rankedAtLabel.textContent = `Ranks updated ${formatDate(result.ranked_at)}`;
                    }

                    if (rankingNote) {
                        rankingNote.textContent = 'Ranks are updated every night. Hover over any value to see how it is worked out.';
                    }
                } else if (rankingNote) {
                    rankingNote.textContent = 'Ranks will appear after the first nightly ranking. Until then, the nationwide rate covers CISCE schools only. Hover over any value to see how it is worked out.';
                }
            } catch (error) {
                console.error(error);
                comparisonCards.forEach(card => {
                    renderNationalRate(card, null, null);
                    renderRankMessage(card, 'Not available right now');
                });
            }
        };

        loadSchoolComparison();
    }

    /**
     * Class detail: one class at a time, for the chosen gender and student group. The class tabs, the four
     * figures, the fitness level donut, the BMI category bars and the toppers are redrawn from
     * window.analyticsDashboardData.classDetails whenever a tab or filter changes.
     */
    const classDetailPanel = document.querySelector('[data-class-detail]');
    const classDetailData = analyticsDashboardData.classDetails || null;

    if (classDetailPanel && classDetailData && classDetailData.groups) {
        const classDetailTabs = classDetailPanel.querySelector('[data-class-detail-tabs]');
        const classDetailBody = classDetailPanel.querySelector('#classDetailBody');
        const classDetailGroups = (classDetailPanel.dataset.groups || '').split(',').filter(group => classDetailData.groups[group]);
        const classDetailState = { group: classDetailGroups[0], gender: 'all', className: null };
        const levelLabels = { L1: 'L1', L2: 'L2', L3: 'L3', L4: 'L4', L5: 'L5', L6: 'L6', L7: 'L7', NI: 'Needs improvement', AFZ: 'Average fitness zone', HFZ: 'Healthy fitness zone' };
        const genderWords = { all: 'students', boys: 'boys', girls: 'girls' };
        const svgNamespace = 'http://www.w3.org/2000/svg';
        const studentWord = count => (Number(count) === 1 ? 'student' : 'students');
        const setText = (selector, text) => {
            const element = classDetailPanel.querySelector(selector);

            if (element) {
                element.textContent = text;
            }
        };

        const classDetailClasses = () => classDetailData.groups[classDetailState.group]?.classes || [];

        const renderClassDetailTabs = () => {
            const classes = classDetailClasses();

            if (!classes.some(item => item.class_name === classDetailState.className)) {
                classDetailState.className = classes[0]?.class_name ?? null;
            }

            classDetailTabs.replaceChildren(...classes.map((item, index) => {
                const tab = document.createElement('button');
                const isSelected = item.class_name === classDetailState.className;

                tab.type = 'button';
                tab.className = 'class-detail-tab';
                tab.id = `classDetailTab${index}`;
                tab.setAttribute('role', 'tab');
                tab.setAttribute('aria-selected', String(isSelected));
                tab.setAttribute('aria-controls', 'classDetailBody');
                tab.tabIndex = isSelected ? 0 : -1;
                tab.dataset.className = item.class_name;
                tab.textContent = item.class_name;

                if (isSelected) {
                    classDetailBody.setAttribute('aria-labelledby', tab.id);
                }

                return tab;
            }));
        };

        const renderClassDetailDonut = (stats, goodLabel) => {
            const slicesGroup = classDetailPanel.querySelector('[data-class-detail-slices]');
            const legend = classDetailPanel.querySelector('[data-class-detail-legend]');
            const donut = classDetailPanel.querySelector('[data-class-detail-donut]');
            const total = Number(stats.fitness_students) || 0;
            const levels = Object.entries(stats.levels || {});
            const shown = levels.filter(([, count]) => Number(count) > 0);
            let offset = 0;

            slicesGroup.replaceChildren(...shown.map(([level, count]) => {
                const share = (Number(count) / total) * 100;
                const length = Math.max(0, share - (shown.length > 1 ? 0.8 : 0));
                const slice = document.createElementNS(svgNamespace, 'circle');

                slice.setAttribute('class', `class-detail-donut-slice class-detail-level--${level.toLowerCase()}`);
                slice.setAttribute('tabindex', '0');
                slice.setAttribute('aria-label', `${levelLabels[level] || level}: ${count} ${studentWord(count)}, ${formatPercent(share)}`);
                slice.dataset.classDetailTip = levelLabels[level] && levelLabels[level] !== level ? `${level} · ${levelLabels[level]}` : level;
                slice.dataset.count = String(count);
                slice.dataset.total = String(total);
                slice.dataset.share = String(share);
                slice.dataset.kind = 'level';
                slice.setAttribute('cx', '21');
                slice.setAttribute('cy', '21');
                slice.setAttribute('r', '15.915');
                slice.setAttribute('stroke-dasharray', `${length} ${100 - length}`);
                slice.setAttribute('stroke-dashoffset', String(25 - offset));
                offset += share;

                return slice;
            }));

            setText('[data-class-detail-donut-total]', stats.fit === null ? '–' : formatPercent(stats.fit));
            setText('[data-class-detail-donut-caption]', `at ${goodLabel}`);
            donut.setAttribute('aria-label', total === 0
                ? 'No fitness results'
                : `${formatPercent(stats.fit)} of ${total} ${studentWord(total)} at ${goodLabel}. ${shown.map(([level, count]) => `${levelLabels[level] || level}: ${count}`).join(', ')}`);

            const legendHeader = document.createElement('li');
            const headerName = document.createElement('span');
            const headerCount = document.createElement('b');
            const headerShare = document.createElement('small');

            legendHeader.className = 'class-detail-legend-header';
            legendHeader.setAttribute('aria-hidden', 'true');
            headerName.textContent = stats.scale === 'cwsn' ? 'Zone' : 'Level';
            headerCount.textContent = 'Students';
            headerShare.textContent = '% of class';
            legendHeader.append(headerName, headerCount, headerShare);

            legend.replaceChildren(legendHeader, ...levels.map(([level, count]) => {
                const item = document.createElement('li');
                const swatch = document.createElement('i');
                const name = document.createElement('span');
                const value = document.createElement('b');
                const share = document.createElement('small');

                swatch.className = `class-detail-swatch class-detail-level--${level.toLowerCase()}`;
                name.textContent = level;
                name.title = levelLabels[level] || level;
                value.textContent = String(count);
                share.textContent = total === 0 ? '–' : formatPercent((Number(count) / total) * 100);
                item.append(swatch, name, value, share);

                return item;
            }));
        };

        /**
         * BMI categories: bars against a student-count axis whose top is a round number just above the largest
         * category, with gridlines at each step so the bars can be read and compared.
         */
        const renderClassDetailBmi = stats => {
            const bars = classDetailPanel.querySelector('[data-class-detail-bmi]');
            const labels = classDetailPanel.querySelector('[data-class-detail-bmi-labels]');
            const axis = classDetailPanel.querySelector('[data-class-detail-bmi-axis]');
            const gridlines = classDetailPanel.querySelector('[data-class-detail-bmi-gridlines]');
            const entries = Object.entries(stats.bmi || {});
            const total = Number(stats.bmi_students) || 0;
            const largest = Math.max(...entries.map(([, count]) => Number(count)), 0);
            const roughStep = Math.max(1, largest / 4);
            const magnitude = 10 ** Math.floor(Math.log10(roughStep));
            const step = [1, 2, 5, 10].map(multiple => multiple * magnitude).find(candidate => candidate >= roughStep) || roughStep;
            const axisMax = Math.max(step, Math.ceil(largest / step) * step);
            const ticks = [];

            for (let tick = 0; tick <= axisMax + step / 2; tick += step) {
                ticks.push(Math.round(tick));
            }

            const tickPosition = value => `${(value / axisMax) * 100}%`;

            axis.replaceChildren(...ticks.map(tick => {
                const label = document.createElement('span');

                label.textContent = String(tick);
                label.style.bottom = tickPosition(tick);

                return label;
            }));

            gridlines.replaceChildren(...ticks.map(tick => {
                const line = document.createElement('i');

                line.style.bottom = tickPosition(tick);
                line.classList.toggle('is-base', tick === 0);

                return line;
            }));

            bars.replaceChildren(...entries.map(([category, count]) => {
                const share = total === 0 ? 0 : (Number(count) / total) * 100;
                const column = document.createElement('div');
                const value = document.createElement('b');
                const bar = document.createElement('i');

                column.className = `class-detail-bmi-column class-detail-bmi--${category.toLowerCase()}`;
                value.textContent = total === 0 ? '–' : formatPercent(share);
                value.style.bottom = `calc(${tickPosition(Number(count))} + 4px)`;
                bar.style.height = Number(count) === 0 ? '0' : `max(3px, ${tickPosition(Number(count))})`;
                bar.tabIndex = 0;
                bar.setAttribute('role', 'img');
                bar.setAttribute('aria-label', `${category}: ${count} ${studentWord(count)}, ${formatPercent(share)}`);
                bar.dataset.classDetailTip = category;
                bar.dataset.count = String(count);
                bar.dataset.total = String(total);
                bar.dataset.share = String(share);
                bar.dataset.kind = 'bmi';
                column.append(bar, value);

                return column;
            }));

            labels.replaceChildren(...entries.map(([category]) => {
                const label = document.createElement('div');
                const name = document.createElement('span');

                label.className = 'class-detail-bmi-label';
                name.textContent = category;
                label.append(name);

                return label;
            }));
        };

        const renderClassDetailToppers = (stats, goodLabel) => {
            const list = classDetailPanel.querySelector('[data-class-detail-toppers]');
            const empty = classDetailPanel.querySelector('[data-class-detail-toppers-empty]');
            const toppers = stats.toppers || [];
            const who = genderWords[classDetailState.gender];
            const groupWord = classDetailState.group === 'cwsn' ? 'CWSN' : 'normal';

            list.replaceChildren(...toppers.map(student => {
                const item = document.createElement('li');
                const rank = document.createElement('span');
                const name = document.createElement('span');
                const nameText = document.createElement('span');
                const bar = document.createElement('span');
                const fill = document.createElement('span');
                const level = document.createElement('strong');
                const levelKey = String(student.level || '').toLowerCase();

                item.className = `class-detail-topper${student.rank === 1 ? ' is-first' : ''}${levelKey ? ` class-detail-level--${levelKey}` : ''}`;
                rank.className = 'class-detail-topper-rank';
                rank.setAttribute('aria-label', `Rank ${student.rank}`);
                rank.textContent = String(student.rank);
                name.className = 'class-detail-topper-name';
                nameText.textContent = student.name;
                name.append(nameText);

                if (student.healthy === true) {
                    const badge = document.createElement('span');

                    badge.className = 'student-topper-badge';
                    badge.title = 'Latest BMI result is in the healthy range';
                    badge.textContent = 'Healthy BMI';
                    name.append(badge);
                }

                bar.className = 'class-detail-topper-bar';
                bar.setAttribute('role', 'img');

                // CLASS TOPPERS BY PERCENTILE (21-12-2026): regular students carry an average percentile and its
                // per-test breakdown; CWSN students keep their share of results in the healthy fitness zone.
                if (typeof student.percentile === 'number') {
                    const breakdown = (student.tests || [])
                        .map(test => `${test.name}: ${test.score}, ${test.level}, percentile ${Number(test.percentile).toFixed(1)}`)
                        .join('\n');

                    bar.setAttribute('aria-label', `Average percentile ${student.percentile.toFixed(1)}`);
                    bar.title = `Average percentile ${student.percentile.toFixed(1)}${breakdown ? `\n${breakdown}` : ''}`;
                    fill.style.width = `${student.percentile}%`;
                    level.title = 'Level of the student\'s average percentile';
                } else {
                    bar.setAttribute('aria-label', `${student.good_results} of ${student.results} fitness results at ${goodLabel} (${formatPercent(student.fitness)})`);
                    bar.title = `${student.good_results} of ${student.results} results at ${goodLabel}`;
                    fill.style.width = `${student.fitness}%`;
                    level.title = 'Middle level of the student\'s fitness results';
                }

                bar.append(fill);
                level.textContent = student.level || '–';

                // CLASS TOPPERS BY PERCENTILE (21-12-2026): the figure beside the bar, the average percentile
                // (or, for CWSN students, the share of results in the healthy fitness zone)
                const value = document.createElement('span');

                value.className = 'class-detail-topper-value';
                value.textContent = typeof student.percentile === 'number'
                    ? student.percentile.toFixed(1)
                    : formatPercent(student.fitness);
                value.setAttribute('aria-hidden', 'true');
                item.append(rank, name, bar, value, level);

                return item;
            }));

            // CLASS TOPPERS BY PERCENTILE (21-12-2026): regular students are ranked by average percentile
            const byPercentile = classDetailState.group !== 'cwsn';

            setText('[data-class-detail-toppers-note]', byPercentile
                ? `Top ${groupWord} ${who} by average fitness percentile in ${classDetailState.className}`
                : `Top ${groupWord} ${who} by fitness level in ${classDetailState.className}`);
            empty.hidden = toppers.length > 0;
            empty.textContent = byPercentile
                ? `No ${who} in this class have results for all their class's fitness tests yet.`
                : `No ${who} in this class have ${classDetailData.minimum_results || 3} or more fitness results yet.`;
        };

        const classDetailWho = () => `${classDetailState.group === 'cwsn' ? 'CWSN ' : ''}${genderWords[classDetailState.gender]}`;

        /**
         * Fitness levels (or CWSN fitness zones) card: the share at the good levels, the most common level and,
         * for L1–L7, how many students are at the two lowest levels.
         */
        const interpretClassDetailLevels = (stats, isCwsnScale) => {
            const card = classDetailPanel.querySelector('[data-class-detail-donut]')?.closest('.class-detail-card');
            const who = classDetailWho();
            const className = classDetailState.className;
            const total = Number(stats.fitness_students) || 0;
            const levels = stats.levels || {};

            if (total === 0) {
                setGraphInterpretation(card, `No ${who} in ${className} have fitness results yet.`);

                return;
            }

            const count = level => Number(levels[level]) || 0;
            const share = value => formatPercent((value / total) * 100);

            if (isCwsnScale) {
                const others = [
                    count('AFZ') > 0 ? `${count('AFZ')} ${count('AFZ') === 1 ? 'is' : 'are'} average` : '',
                    count('NI') > 0 ? `**${count('NI')}** ${count('NI') === 1 ? 'needs' : 'need'} improvement` : '',
                ].filter(Boolean);

                setGraphInterpretation(card, `**${count('HFZ')} of ${total}** ${who} (${share(count('HFZ'))}) ${count('HFZ') === 1 ? 'is' : 'are'} in the healthy fitness zone.${others.length ? ` ${others.join(' and ')}.` : ''}`);

                return;
            }

            const [commonLevel, commonCount] = Object.entries(levels)
                .reduce((largest, entry) => (Number(entry[1]) > Number(largest[1]) ? entry : largest), ['', 0]);
            const lowest = count('L1') + count('L2');
            const fitStudents = Number(stats.fit_students) || 0;
            const isClearMostCommon = Object.values(levels).filter(value => Number(value) === Number(commonCount)).length === 1;
            const details = [
                isClearMostCommon ? `Most are at **${commonLevel}** (${commonCount} ${studentWord(commonCount)})` : '',
                lowest > 0 ? `**${lowest}** ${lowest === 1 ? 'is' : 'are'} in the L1–L2 range and ${lowest === 1 ? 'needs' : 'need'} extra support` : '',
            ].filter(Boolean);
            const detailText = details.join(', and ');

            setGraphInterpretation(card, `**${fitStudents} of ${total}** ${who} (${share(fitStudents)}) ${fitStudents === 1 ? 'is' : 'are'} fit, in the L5–L7 range.${detailText ? ` ${detailText}.` : ''}`);
        };

        /**
         * BMI categories card: the healthy share in the latest term and the largest group outside the healthy range.
         */
        const interpretClassDetailBmi = stats => {
            const card = classDetailPanel.querySelector('[data-class-detail-bmi]')?.closest('.class-detail-card');
            const who = classDetailWho();
            const className = classDetailState.className;
            const total = Number(stats.bmi_students) || 0;

            if (total === 0) {
                setGraphInterpretation(card, `No ${who} in ${className} have a BMI result yet.`);

                return;
            }

            const healthy = Number(stats.bmi?.Healthy) || 0;
            const [concern, concernCount] = Object.entries(stats.bmi || {})
                .filter(([category]) => category !== 'Healthy')
                .reduce((largest, entry) => (Number(entry[1]) > Number(largest[1]) ? entry : largest), ['', 0]);
            const text = `**${healthy} of ${total}** ${who} (${formatPercent((healthy / total) * 100)}) ${healthy === 1 ? 'has' : 'have'} a healthy weight for their height.`;

            setGraphInterpretation(card, Number(concernCount) > 0
                ? `${text} The biggest concern: **${concernCount}** ${Number(concernCount) === 1 ? 'is' : 'are'} ${concern.toLowerCase()} (${formatPercent((Number(concernCount) / total) * 100)}).`
                : `${text} No one is outside the healthy range.`);
        };

        const renderClassDetail = () => {
            hideClassDetailTooltip();
            const groupData = classDetailData.groups[classDetailState.group] || {};
            const classData = classDetailClasses().find(item => item.class_name === classDetailState.className);
            const stats = classData?.genders?.[classDetailState.gender] || null;
            const isCwsnScale = stats?.scale === 'cwsn';
            const goodLabel = isCwsnScale ? 'HFZ' : 'L5–L7';
            const schoolFit = groupData.school?.[classDetailState.gender] ?? null;
            const empty = { students: 0, scale: 'levels', levels: {}, fitness_students: 0, fit_students: 0, fit: null, bmi: {}, bmi_students: 0, healthy: null, healthy_students: 0, toppers: [], eligible: 0 };
            const shownStats = stats || empty;
            const gap = shownStats.fit === null || schoolFit === null ? null : Math.round((Number(shownStats.fit) - Number(schoolFit)) * 10) / 10;
            const gapElement = classDetailPanel.querySelector('[data-class-detail-stat="gap"]');

            setText('[data-class-detail-stat="students"]', String(shownStats.students));
            setText('[data-class-detail-note="students"]', `${classDetailState.group === 'cwsn' ? 'CWSN' : 'normal'} ${genderWords[classDetailState.gender]} in ${classDetailState.className}`);
            setText('[data-class-detail-label="fit"]', isCwsnScale ? 'In HFZ' : 'Fit (L5–L7)');
            setText('#classDetailLevelsTitle', isCwsnScale ? 'Fitness zones (CWSN)' : 'Fitness levels');
            setText('[data-class-detail-stat="fit"]', shownStats.fit === null ? '–' : formatPercent(shownStats.fit));
            setText('[data-class-detail-note="fit"]', `${shownStats.fit_students} of ${shownStats.fitness_students} ${genderWords[classDetailState.gender]}`);
            setText('[data-class-detail-stat="healthy"]', shownStats.healthy === null ? '–' : formatPercent(shownStats.healthy));
            setText('[data-class-detail-note="healthy"]', `${shownStats.healthy_students} of ${shownStats.bmi_students} ${genderWords[classDetailState.gender]}`);
            gapElement.textContent = gap === null ? '–' : `${gap > 0 ? '+' : gap < 0 ? '−' : ''}${Math.abs(gap).toFixed(1)}`;
            gapElement.classList.toggle('is-up', gap !== null && gap >= 0.1);
            gapElement.classList.toggle('is-down', gap !== null && gap <= -0.1);
            setText('[data-class-detail-note="gap"]', schoolFit === null ? 'No school figure yet' : `points vs school fit rate (${formatPercent(schoolFit)})`);

            renderClassDetailDonut(shownStats, goodLabel);
            renderClassDetailBmi(shownStats);
            interpretClassDetailLevels(shownStats, isCwsnScale);
            interpretClassDetailBmi(shownStats);
            renderClassDetailToppers(shownStats, goodLabel);
        };

        const classDetailTooltip = document.createElement('div');
        const classDetailTooltipTitle = document.createElement('strong');
        const classDetailTooltipTerm = document.createElement('span');
        const classDetailTooltipShare = document.createElement('div');
        const classDetailTooltipCounts = document.createElement('div');
        let activeClassDetailTarget = null;

        classDetailTooltip.className = 'health-chart-tooltip class-detail-tooltip';
        classDetailTooltip.id = 'classDetailTooltip';
        classDetailTooltip.setAttribute('role', 'tooltip');
        classDetailTooltip.setAttribute('aria-hidden', 'true');
        classDetailTooltipTitle.className = 'health-chart-tooltip-title';
        classDetailTooltipTerm.className = 'health-chart-tooltip-term';
        classDetailTooltipShare.className = 'health-chart-tooltip-row health-chart-tooltip-percentage';
        classDetailTooltipCounts.className = 'health-chart-tooltip-counts';
        classDetailTooltip.append(classDetailTooltipTitle, classDetailTooltipTerm, classDetailTooltipShare, classDetailTooltipCounts);
        document.body.append(classDetailTooltip);

        const tooltipRow = (label, value) => {
            const row = document.createElement('div');
            const name = document.createElement('span');
            const figure = document.createElement('strong');

            row.className = 'health-chart-tooltip-row';
            name.textContent = label;
            figure.textContent = value;
            row.append(name, figure);

            return row;
        };

        const getClassDetailTarget = target => (target instanceof Element ? target.closest('[data-class-detail-tip]') : null);

        const hideClassDetailTooltip = () => {
            classDetailTooltip.classList.remove('is-visible');
            classDetailTooltip.setAttribute('aria-hidden', 'true');
            activeClassDetailTarget?.classList.remove('is-active');
            activeClassDetailTarget = null;
        };

        const showClassDetailTooltip = (target, event) => {
            const count = Number(target.dataset.count) || 0;
            const total = Number(target.dataset.total) || 0;
            const isLevel = target.dataset.kind === 'level';
            const groupWord = classDetailState.group === 'cwsn' ? 'CWSN' : 'Normal';
            const genderWord = { all: 'all students', boys: 'boys', girls: 'girls' }[classDetailState.gender];
            const shareLabel = document.createElement('span');
            const shareValue = document.createElement('strong');

            activeClassDetailTarget?.classList.remove('is-active');
            activeClassDetailTarget = target;
            target.classList.add('is-active');
            classDetailTooltipTitle.textContent = `${target.dataset.classDetailTip} · ${classDetailState.className}`;
            classDetailTooltipTerm.textContent = `${groupWord} · ${genderWord}${isLevel ? '' : ' · latest term'}`;
            shareLabel.textContent = 'Share of students';
            shareValue.textContent = formatPercent(target.dataset.share);
            classDetailTooltipShare.replaceChildren(shareLabel, shareValue);
            classDetailTooltipCounts.replaceChildren(
                tooltipRow(isLevel ? 'Students at this level' : 'Students in this category', count.toLocaleString()),
                tooltipRow(isLevel ? 'Students with fitness results' : 'Students with a BMI result', total.toLocaleString())
            );
            classDetailTooltip.setAttribute('aria-hidden', 'false');
            classDetailTooltip.classList.add('is-visible');

            const bounds = target.getBoundingClientRect();
            const x = Number.isFinite(event?.clientX) ? event.clientX + 14 : bounds.right + 10;
            const y = Number.isFinite(event?.clientY) ? event.clientY + 14 : bounds.top;

            positionTooltip(classDetailTooltip, x, y);
        };

        classDetailPanel.addEventListener('pointerover', event => {
            const target = getClassDetailTarget(event.target);

            if (target) {
                showClassDetailTooltip(target, event);
            }
        });

        classDetailPanel.addEventListener('pointermove', event => {
            if (activeClassDetailTarget && getClassDetailTarget(event.target) === activeClassDetailTarget) {
                positionTooltip(classDetailTooltip, event.clientX + 14, event.clientY + 14);
            }
        });

        classDetailPanel.addEventListener('pointerout', event => {
            const target = getClassDetailTarget(event.target);

            if (target && target === activeClassDetailTarget && !target.contains(event.relatedTarget)) {
                hideClassDetailTooltip();
            }
        });

        classDetailPanel.addEventListener('focusin', event => {
            const target = getClassDetailTarget(event.target);

            if (target) {
                showClassDetailTooltip(target);
            }
        });

        classDetailPanel.addEventListener('focusout', event => {
            if (getClassDetailTarget(event.target) === activeClassDetailTarget) {
                hideClassDetailTooltip();
            }
        });

        window.addEventListener('scroll', hideClassDetailTooltip, { passive: true });

        classDetailTabs.addEventListener('click', event => {
            const tab = event.target instanceof Element ? event.target.closest('.class-detail-tab') : null;

            if (tab) {
                classDetailState.className = tab.dataset.className;
                renderClassDetailTabs();
                renderClassDetail();
            }
        });

        classDetailTabs.addEventListener('keydown', event => {
            const tabs = Array.from(classDetailTabs.querySelectorAll('.class-detail-tab'));
            const currentIndex = tabs.findIndex(tab => tab.getAttribute('aria-selected') === 'true');
            const nextIndex = {
                ArrowRight: currentIndex + 1,
                ArrowLeft: currentIndex - 1,
                Home: 0,
                End: tabs.length - 1,
            }[event.key];

            if (nextIndex === undefined || tabs.length === 0) {
                return;
            }

            event.preventDefault();
            classDetailState.className = tabs[(nextIndex + tabs.length) % tabs.length].dataset.className;
            renderClassDetailTabs();
            renderClassDetail();
            classDetailTabs.querySelector('[aria-selected="true"]')?.focus();
        });

        classDetailPanel.querySelectorAll('[data-class-detail-gender], [data-class-detail-group]').forEach(button => {
            button.addEventListener('click', () => {
                const isGender = button.hasAttribute('data-class-detail-gender');
                const selector = isGender ? '[data-class-detail-gender]' : '[data-class-detail-group]';

                if (isGender) {
                    classDetailState.gender = button.dataset.classDetailGender;
                } else {
                    classDetailState.group = button.dataset.classDetailGroup;
                    renderClassDetailTabs();
                }

                classDetailPanel.querySelectorAll(selector).forEach(other => {
                    other.setAttribute('aria-pressed', String(other === button));
                });
                renderClassDetail();
            });
        });

        renderClassDetailTabs();
        renderClassDetail();
    }

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            const profileMenuWasOpen = profileToggle && profileToggle.getAttribute('aria-expanded') === 'true';

            closeSidebar();
            setProfileMenuOpen(false);

            if (profileMenuWasOpen) {
                profileToggle.focus();
            }
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 980) {
            closeSidebar();
        }
    });
});

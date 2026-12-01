<div class="card shadow p-2" style="height:400px;">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="ttl">CWSN Fitness Indicator</span>
        <select id="cwsnTestFilter" class="form-select form-select-sm" style="width: 240px;" aria-label="Select CWSN fitness test or all tests">
            <option value="all" selected>All Tests (Combined)</option>
            @foreach ($cwsnFitnessTests as $test)
                <option value="{{ $test->id }}">{{ $test->skill_name }}</option>
            @endforeach
        </select>
    </div>
    
    <div id="cwsnFitnessStatus" class="small text-muted px-2 pt-2" role="status"></div>
    
    <div class="card-body p-2" style="min-height:0;">
        <canvas id="cwsnFitnessChart"></canvas>
    </div>
</div>

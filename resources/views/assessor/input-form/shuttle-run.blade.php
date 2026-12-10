@extends('layouts.icsce-master-app')
@section('title', 'Goforfit | ' . $title)
@section('content')
<style>
    .hide{
        pointer-events: none;   
        opacity: 0.6;    
        cursor: not-allowed;
    }
</style>
<audio id="whistleSound" src="{{ asset('assets/audio/whistle.mp3') }}" preload="auto"></audio>
<div class="container">
	<div class="t-mrg2 mb-5 pb-5">
		<div class="all-chaptr-cards mb-4" style="margin: 0;">
			<div class="row">
				<x:back-button title="{{$title}}" >
					<x-slot name="actionsOutside">	
				    </x-slot>
				</x:back-button>
			</div>
		</div>

        {{-- get student list componet --}}

        @php
        $type = "fitnessTest";
        @endphp

        <x-get-student-list :classes="$classes" :type="$type" :title="$title"  />
        
        
        <form class="row" method="POST" name="saveshuttelRunRecord" id="save_shuttle_run" action="">
            {{method_field('post')}}
            @csrf
                
            <input type="hidden" name="skillReportId" value="{{ $skillReportId }}">
            <input type="hidden" name="TestTypeMasterID" value="{{ $TestTypeMasterID }}">
            <input type="hidden" id="SchoolId" name="SchoolId" value="{{ $SchoolId }}">
            <input type="hidden" id="selected_student_id" name="student_id">
            <input type="hidden" id="total_milisecond_id" name="total_miliseconds">
            
            <h2 class="mb-3 text-center">{{$title}} Score</h2>
            <div class="card border-0 bg-light col-12 p-2 d-flex flex-column align-items-center justify-content-center text-center">
                <div class="row g-0 border rounded bg-white w-100 py-2 mb-3 align-items-center">
                    <div class="col-4 text-center">
                        <div class="small">Trial 1 (mm:ss.ms)</div>
                        <div id="trial_1_score" class="fs-5">00:00.00</div>
                    </div>
                    <div class="col-4 text-center">
                        <div class="small">Trial 2 (mm:ss.ms)</div>
                        <div id="trial_2_score" class="fs-5">00:00.00</div>
                    </div>
                    <div class="col-4 text-center">
                        <div class="small">Best Time (mm:ss.ms)</div>
                        <span id="best_time_score" class="badge border border-success text-success bg-light fs-5">00:00.00</span>
                    </div>
                </div>

                <div id="timer_display" class="mb-3 fw-bold text-dark" style="font-family: monospace; font-size: 1.5rem;">00:00.00</div>

                <!-- Timer Action Controller -->
                <div class="w-100 d-flex justify-content-center">
                    <button type="button" id="startBtn" class="btn btn-success text-light py-2 w-100 d-flex justify-content-center align-items-center" style="gap: 10px;">
                        <i class="bi bi-stopwatch fs-4"></i><span style="color: #fff;">Start Trial 1</span>
                    </button>
                </div>
            </div>
        
            {{-- footer for submit and reset button --}}
            @php
                $id = "shuttelRun";
            @endphp
            <x-reset-submit-btn :id="$id"/>
            {{-- footer close --}}	
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
const saveBtn = document.getElementById('submit_shuttelRun');

    window.onload = function() {
        saveBtn.classList.add("hide");

    }
$(document).ready(function() {
    $('#save_shuttle_run').on('submit', function(e) {
        e.preventDefault();

        const studentId = document.getElementById('selected_student_id').value;
        const trial1Time = document.getElementById('trial_1_score').textContent.trim();
        const trial2Time = document.getElementById('trial_2_score').textContent.trim();

        if (!studentId) {
            handleResponseMessages('warning', 'Select Student', 'Please select the student.');
            return;
        }

        if (trial1Time === '00:00.00' || trial2Time === '00:00.00') {
            handleResponseMessages('warning', 'Trials Incomplete', 'Please complete both trials before saving.');
            return;
        }

        submitLoader();
        $.ajax({
            url: '{{ route("shuttle.run.submit") }}',
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                Swal.close();
                $('#save_shuttle_run')[0].reset();
                handleResponseMessages('success', '', response.message, {
                    confirmText: 'OK',
                    onConfirm: function() {
                        location.reload();
                    }
                });
            },
            error: function(xhr) {
                Swal.close();

                const errors = xhr.responseJSON?.errors;
                const message = errors
                    ? Object.values(errors).flat().join('\n')
                    : xhr.responseJSON?.message || 'Unable to save the shuttle run result.';

                Swal.fire({
                    title: 'Error!',
                    text: message,
                    icon: 'error'
                });
            }
        });
    });
});

(() => {
    const form = document.getElementById('save_shuttle_run');
    const timerDisplay = document.getElementById('timer_display');
    const trialScoreDisplays = [
        document.getElementById('trial_1_score'),
        document.getElementById('trial_2_score')
    ];
    const bestTimeDisplay = document.getElementById('best_time_score');
    const totalMillisecondsInput = document.getElementById('total_milisecond_id');
    const startButton = document.getElementById('startBtn');
    const whistleSound = document.getElementById('whistleSound');
    const trialTimes = [];

    let timerInterval = null;
    let startTime = null;
    let elapsedMilliseconds = 0;
    let completedTrials = 0;
    let isRunning = false;

    function roundedCentiseconds(milliseconds) {
        return Math.round(milliseconds / 10);
    }

    function formatTime(milliseconds) {
        const totalCentiseconds = roundedCentiseconds(milliseconds);
        const minutes = Math.floor(totalCentiseconds / 6000);
        const seconds = Math.floor(totalCentiseconds / 100) % 60;
        const centiseconds = totalCentiseconds % 100;

        return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}.${String(centiseconds).padStart(2, '0')}`;
    }

    function updateTimerDisplay(milliseconds) {
        timerDisplay.textContent = formatTime(milliseconds);
    }

    function stopTimer() {
        if (timerInterval !== null) {
            window.clearInterval(timerInterval);
            timerInterval = null;
        }

        isRunning = false;
        elapsedMilliseconds = Math.round(performance.now() - startTime);
        updateTimerDisplay(elapsedMilliseconds);
        trialTimes[completedTrials] = elapsedMilliseconds;
        trialScoreDisplays[completedTrials].textContent = formatTime(elapsedMilliseconds);

        const bestTime = Math.min(...trialTimes);
        bestTimeDisplay.textContent = formatTime(bestTime);
        totalMillisecondsInput.value = String(bestTime);

        completedTrials++;
        startButton.classList.remove('btn-danger');
        startButton.classList.add('btn-success');
        startButton.innerHTML = completedTrials < trialScoreDisplays.length
            ? '<i class="bi bi-stopwatch fs-4"></i><span>Start Trial 2</span>'
            : '<i class="bi bi-check-circle fs-4"></i><span>Trials Completed</span>';

        if(completedTrials == trialScoreDisplays.length){
            saveBtn.classList.remove("hide");
        }
    }

    function startTimer() {
        if (completedTrials >= trialScoreDisplays.length) {
            return;
        }

        isRunning = true;
        timerDisplay.textContent = '00:00.00';
        startTime = performance.now();
        startButton.classList.remove('btn-success');
        startButton.classList.add('btn-danger');
        startButton.innerHTML = '<i class="bi bi-stopwatch fs-4"></i><span>Stop Timer</span>';

        whistleSound.currentTime = 0;
        whistleSound.play().catch(error => {
            console.error('Error playing sound:', error);
        });

        timerInterval = window.setInterval(() => {
            elapsedMilliseconds = Math.floor(performance.now() - startTime);
            updateTimerDisplay(elapsedMilliseconds);
        }, 10);
    }

    startButton.addEventListener('click', () => {
        if (isRunning) {
            stopTimer();
            return;
        }

        startTimer();
    });

    form.addEventListener('reset', () => {
        if (timerInterval !== null) {
            window.clearInterval(timerInterval);
            timerInterval = null;
        }

        whistleSound.pause();
        whistleSound.currentTime = 0;
        isRunning = false;
        startTime = null;
        elapsedMilliseconds = 0;
        completedTrials = 0;
        trialTimes.length = 0;
        totalMillisecondsInput.value = '';
        timerDisplay.textContent = '00:00.00';
        trialScoreDisplays.forEach(display => {
            display.textContent = '00:00.00';
        });
        bestTimeDisplay.textContent = '00:00.00';
        startButton.innerHTML = '<i class="bi bi-stopwatch fs-4"></i><span style="color: #fff;">Start Timer</span>';
        startButton.classList.remove('btn-danger');
        startButton.classList.add('btn-success');
    });
})();
</script>
@endpush
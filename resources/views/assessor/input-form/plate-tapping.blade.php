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

        <x-get-student-list :classes="$classes" :type="$type" :title="$title"   />
        
        
        <form class="row" method="POST" name="savePlateTappingRecord" id="save_plate_tapping_record_id" action="">
            {{method_field('post')}}
            @csrf
                
            <input type="hidden" name="skillReportId" value="{{ $skillReportId }}">
            <input type="hidden" name="TestTypeMasterID" value="{{ $TestTypeMasterID }}">
            <input type="hidden" id="SchoolId" name="SchoolId" value="{{ $SchoolId }}">
            <input type="hidden" id="selected_student_id" name="student_id">
            <input type="hidden" id="total_milisecond_id" name="total_miliseconds">
    
    
            <div class="col-12">
                <div class="form">
                    <h2 class="mb-3 mt-4 text-center">{{$title}} Score</h2>
                    <div class="input-group input-group__2 mb-3">
                        <span class="form-control">
                            <label for="minuteId" class="form-label">min</label>
                            <input type="number" name="minute" class="form-control form-control-lg" id="minuteId" placeholder="00" disabled>
                        </span>
                        <span class="form-control">
                            <label for="secondId" class="form-label">sec</label>
                            <input type="number" name="second" class="form-control form-control-lg" id="secondId" placeholder="00" disabled>
                        </span>
                        <span class="form-control">
                            <label for="milisecondId" class="form-label">msec</label>
                            <input type="number" name="mili_second" class="form-control form-control-lg" id="milisecondId" placeholder="00" disabled>
                        </span>
                    </div>
                    <div class="actions">
                        <a href="#a"  id="startTimerBtn" class="btn btn-success py-2 w-100 d-flex justify-content-center mb-3" style="gap: 10px;">
                        <i class="bi bi-stopwatch"></i><span id="timerLabel">Start Timer</span>
                        </a>
                        
                        @if(Auth::user()->id == '995')
                            <!--<button type="button" id="start-exercise-btn" class="btn btn-warning py-2 w-100 d-flex justify-content-center" 
                        onclick="redirectToPython()" style="color: white; font-weight: bold;"> Switch to AI </button>-->
                        
						
						@if($title != 'Bow Hand Holding')
						
                        <button type="button" id="start-exercise-btn" class="btn btn-warning py-2 w-100 d-flex justify-content-center"  onclick="openAIScreen()" style="color: white; font-weight: bold;"> Switch to AI </button>
						
						@endif
                        
                        
                        
                        
                        @endif
                    </div>
                </div>
            </div>
    
        {{-- footer for submit and reset button --}}
        @php
            $id = "plateTapping";
        @endphp
        <x-reset-submit-btn :id="$id"/>
        {{-- footer close --}}	
        </form>	
    </div>
</div>

<script>
    const saveBtn = document.getElementById("submit_plateTapping");
    window.onload = function() {
        saveBtn.classList.add("hide");

    }
$(document).ready(function() {


    
    $('#save_plate_tapping_record_id').submit(function(e) {
        e.preventDefault(); // prevent default form submission
        const studentId = document.getElementById('selected_student_id').value;
        
        if (!studentId) {
            handleResponseMessages( 'warning',  'Select Student', "Please select the student");
            return;
        }

        if(milisecondInput.value<1){
            handleResponseMessages( 'warning',  'Start Test', "Please Start Test");
            return;
        }        
        submitLoader();
        $.ajax({
            url: '{{ route("plate.tapping.record.submit") }}',
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
				Swal.close();
                $('#save_plate_tapping_record_id')[0].reset();                
                handleResponseMessages( 'success',  '', response.message, {
                    confirmText: 'OK',
                    onConfirm: function () {
                        location.reload();
                    }
                });		
            },

            error: function(xhr) {
                Swal.close();
                let errors = xhr.responseJSON.errors;
                let errorHtml = '<ul>';
                $.each(errors, function(key, value) {
                    errorHtml += '<li>' + value[0] + '</li>';
                });
                errorHtml += '</ul>';
                $('#response').html('<div style="color:red;">' + errorHtml + '</div>');
				
				Swal.fire({
					title: "error!",
					text: response.message,
					icon: "error"
					});
				
            }
        });
    });
});
</script>


<script>
    let minute = 0;
    let second = 0;
    let milisecond = 0;
    let interval = null;
    let isRunning = false;
	
    const minuteInput = document.getElementById('minuteId');
    const secondInput = document.getElementById('secondId');
    const milisecondInput = document.getElementById('milisecondId');
    const startTimerBtn = document.getElementById('startTimerBtn');
    const timerLabel = document.getElementById('timerLabel');

    function updateDisplay() {
        minuteInput.value = String(minute).padStart(2, '0');
        secondInput.value = String(second).padStart(2, '0');
        milisecondInput.value = String(milisecond).padStart(3, '0');
    }

    function startTimer() {
        interval = setInterval(() => {
            milisecond += 10;

            if (milisecond >= 1000) {
                milisecond = 0;
                second++;
            }

            if (second >= 60) {
                second = 0;
                minute++;
            }

            updateDisplay();
        }, 10);

        isRunning = true;
        timerLabel.textContent = "STOP Timer";
    }

    function stopTimer() {
        clearInterval(interval);
        isRunning = false;
        startTimerBtn.classList.add("hide");
        saveBtn.classList.remove("hide");


        timerLabel.textContent = "Start Timer";
		
		// 👉 Calculate total time in milliseconds
		const totalMilliseconds = (minute * 60 * 1000) + (second * 1000) + milisecond;
		
		// 👉 Optional: store in a hidden input if submitting to Laravel
        document.getElementById('total_milisecond_id').value = totalMilliseconds;
    }
	
    startTimerBtn.addEventListener('click', function (e) {
        e.preventDefault();
        if (isRunning) {
            stopTimer();
        } else {
            startTimer();
        }
    });
</script>

<script>
	window.addEventListener("message", (event) => {
		// Security check: only accept from your company domain
		if (!event.origin.includes("goforfit.in")) return;

		const data = event.data;

		// Check if the message is from our AI sync
		if (data.type === "AI_SYNC_DATA") {
			console.log("Plate Tapping data received:", data);

			// Fill the input fields by ID
			if (document.getElementById('minuteId')) document.getElementById('minuteId').value = data.min;
			if (document.getElementById('secondId')) document.getElementById('secondId').value = data.sec;
			if (document.getElementById('milisecondId')) document.getElementById('milisecondId').value = data.msec;
			
			// Fill the hidden total milliseconds input
			if (document.getElementById('total_milisecond_id')) {
				document.getElementById('total_milisecond_id').value = data.totalMs;
			}

			// Reveal and Enable the Save button
			const saveBtn = document.getElementById("submit_plateTapping");
			if (saveBtn) {
				saveBtn.classList.remove("hide");
				saveBtn.style.pointerEvents = "auto";
				saveBtn.style.opacity = "1";
			}

			alert("AI Results Received! Data updated in the form.");
		}
	}, false);

</script>




@endsection
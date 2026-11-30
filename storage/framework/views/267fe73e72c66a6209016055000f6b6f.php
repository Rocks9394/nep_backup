
<?php $__env->startSection('title', 'Goforfit | ' . $title); ?>
<?php $__env->startSection('content'); ?>
<style>
    .hide{
        pointer-events: none;   
        opacity: 0.6;    
        cursor: not-allowed;
    }
</style>
<div class="all-chaptr-cards">
    <div class="container">
        <div class="t-mrg2 mb-5 pb-5">
            <div class="row">
                <div class="col-12">
                    <div class="heading-rw mt-0 mt-md-1 mb-0 p-0">
                    <?php if(auth()->guard('web')->check()): ?>
                    
                        <a href="javascript:history.back()" class="back-button">
                            <span class="arrow"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-left-short" viewBox="0 0 16 16">
                                    <path fill-rule="evenodd" d="M12 8a.5.5 0 0 1-.5.5H5.707l2.147 2.146a.5.5 0 0 1-.708.708l-3-3a.5.5 0 0 1 0-.708l3-3a.5.5 0 1 1 .708.708L5.707 7.5H11.5a.5.5 0 0 1 .5.5" />
                                </svg></span> 
                        </a>

                    <?php elseif(auth()->guard('sstudent')->check()): ?>

                        <a href="javascript:history.back()" class="back-button">
                            <span class="arrow"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-left-short" viewBox="0 0 16 16">
                                    <path fill-rule="evenodd" d="M12 8a.5.5 0 0 1-.5.5H5.707l2.147 2.146a.5.5 0 0 1-.708.708l-3-3a.5.5 0 0 1 0-.708l3-3a.5.5 0 1 1 .708.708L5.707 7.5H11.5a.5.5 0 0 1 .5.5" />
                                </svg></span> 
                        </a>
                    
                    <?php endif; ?>

                    
                        <h1 class="ml-md-4 mb-0"><?php echo e($title); ?></h1> 
                    </div>
                </div>
            </div>

            

            <?php
            $type = "fitnessTest";
            ?>

            <?php if (isset($component)) { $__componentOriginal706b9c8089ffebef5e30baabfe74952f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal706b9c8089ffebef5e30baabfe74952f = $attributes; } ?>
<?php $component = App\View\Components\GetStudentList::resolve(['classes' => $classes,'type' => $type,'title' => $title] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('get-student-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\GetStudentList::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal706b9c8089ffebef5e30baabfe74952f)): ?>
<?php $attributes = $__attributesOriginal706b9c8089ffebef5e30baabfe74952f; ?>
<?php unset($__attributesOriginal706b9c8089ffebef5e30baabfe74952f); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal706b9c8089ffebef5e30baabfe74952f)): ?>
<?php $component = $__componentOriginal706b9c8089ffebef5e30baabfe74952f; ?>
<?php unset($__componentOriginal706b9c8089ffebef5e30baabfe74952f); ?>
<?php endif; ?>
            
            
            <form class="row" method="POST" name="savePlateTappingRecord" id="save_plate_tapping_record_id" action="">
                <?php echo e(method_field('post')); ?>

                <?php echo csrf_field(); ?>
                    
            <input type="hidden" name="skillReportId" value="<?php echo e($skillReportId); ?>">
            <input type="hidden" name="TestTypeMasterID" value="<?php echo e($TestTypeMasterID); ?>">
            <input type="hidden" id="SchoolId" name="SchoolId" value="<?php echo e($SchoolId); ?>">
            <input type="hidden" id="selected_student_id" name="student_id">
            <input type="hidden" id="total_milisecond_id" name="total_miliseconds">
        
        
                <div class="col-12">
                    <div class="form">
                        <h2 class="mb-3 mt-4 text-center"><?php echo e($title); ?> Score</h2>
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
							
							<?php if(Auth::user()->id == '995'): ?>
								<!--<button type="button" id="start-exercise-btn" class="btn btn-warning py-2 w-100 d-flex justify-content-center" 
							onclick="redirectToPython()" style="color: white; font-weight: bold;"> Switch to AI </button>-->
							
							<button type="button" id="start-exercise-btn" class="btn btn-warning py-2 w-100 d-flex justify-content-center"  onclick="openAIScreen()" style="color: white; font-weight: bold;"> Switch to AI </button>
							
							
							
							
							<?php endif; ?>
                        </div>
                    </div>
                </div>
        
            
            <?php
                $id = "plateTapping";
            ?>
            <?php if (isset($component)) { $__componentOriginal975df13486653b2536d4cf28028237a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal975df13486653b2536d4cf28028237a0 = $attributes; } ?>
<?php $component = App\View\Components\ResetSubmitBtn::resolve(['id' => $id] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reset-submit-btn'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\ResetSubmitBtn::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal975df13486653b2536d4cf28028237a0)): ?>
<?php $attributes = $__attributesOriginal975df13486653b2536d4cf28028237a0; ?>
<?php unset($__attributesOriginal975df13486653b2536d4cf28028237a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal975df13486653b2536d4cf28028237a0)): ?>
<?php $component = $__componentOriginal975df13486653b2536d4cf28028237a0; ?>
<?php unset($__componentOriginal975df13486653b2536d4cf28028237a0); ?>
<?php endif; ?>
            	
        </form>	
            
        </div>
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
            url: '<?php echo e(route("plate.tapping.record.submit")); ?>',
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




<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.icsce-master-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/assessor/input-form/plate-tapping.blade.php ENDPATH**/ ?>
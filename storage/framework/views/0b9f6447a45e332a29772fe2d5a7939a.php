<?php $__env->startSection('title', 'Goforfit | ' . $title); ?>
<?php $__env->startSection('content'); ?>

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
				<?php if (isset($component)) { $__componentOriginal5c84f04e4e4c3f6b2afa5416a6776687 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5c84f04e4e4c3f6b2afa5416a6776687 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.back-button','data' => ['title' => ''.e($title).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('back-button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => ''.e($title).'']); ?>
					 <?php $__env->slot('actionsOutside', null, []); ?> 	
				     <?php $__env->endSlot(); ?>
				 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5c84f04e4e4c3f6b2afa5416a6776687)): ?>
<?php $attributes = $__attributesOriginal5c84f04e4e4c3f6b2afa5416a6776687; ?>
<?php unset($__attributesOriginal5c84f04e4e4c3f6b2afa5416a6776687); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5c84f04e4e4c3f6b2afa5416a6776687)): ?>
<?php $component = $__componentOriginal5c84f04e4e4c3f6b2afa5416a6776687; ?>
<?php unset($__componentOriginal5c84f04e4e4c3f6b2afa5416a6776687); ?>
<?php endif; ?>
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
    
        <form class="row" method="POST" name="saveFlamingoRecord" id="save_partial_curl_up_record_id" action="">
                <?php echo e(method_field('post')); ?>

                <?php echo csrf_field(); ?>
                
                <input type="hidden" name="skillReportId" value="<?php echo e($skillReportId); ?>">
                <input type="hidden" name="TestTypeMasterID" value="<?php echo e($TestTypeMasterID); ?>">
                <input type="hidden" id="SchoolId" name="SchoolId" value="<?php echo e($SchoolId); ?>">
                <input type="hidden" id="selected_student_id" name="student_id">
                
                <div class="col-12"> 
                    <div class="form mb-4">
                        <h2 class="mb-3 mt-4 text-center">Enter <?php echo e($title); ?> Score</h2>
                        <div class="input-group mb-3 text-center">
                            <span class="form-control single-input">
                                <label for="count_total_number_id" class="form-label">Counts</label>
                                <input type="text" name="count_total_number" class="form-control form-control-lg text-center" id="count_total_number_id" placeholder="00">
                            </span>
                        </div>
                        <div  id="timer" class="mt-0 mb-3 text-center">00:00:00</div>
                        <div class="actions">
                        <a href="javascript:void(0)" id="startBtn" class="btn btn-success py-2 w-100 d-flex justify-content-center mb-3" style="gap: 10px;"><i class="bi bi-stopwatch"></i><span>Start Timer</span></a>
                        
                        <?php if(Auth::user()->id == '995'): ?>
                            <!--<button type="button" id="start-exercise-btn" class="btn btn-warning py-2 w-100 d-flex justify-content-center" 
                        onclick="redirectToPython()" style="color: white; font-weight: bold;"> Switch to AI </button>-->
                        
						<?php if($title != "Medicine Ball Throw"): ?>
                            <button type="button" id="start-exercise-btn" class="btn btn-warning py-2 w-100 d-flex justify-content-center" 
                            onclick="openFastAPIScreen()" style="color: white; font-weight: bold;"> Switch to AI </button>
							
					    <?php endif; ?>		
							
							
							
                        <?php endif; ?>
                        </div>
                    </div>
                </div>
                        
                
                <?php
                    $id = "strength";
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


<script>
    const saveBtn = document.getElementById("submit_strength");
    let timerInterval;
    const countInput = document.getElementById("count_total_number_id");
    const timerDisplay = document.getElementById("timer");
    const startBtn = document.getElementById("startBtn");

     window.onload = function() {
        saveBtn.classList.add("hide");

    }
document.addEventListener("DOMContentLoaded", function () {
    let timeLeft = 30000; // 30 seconds in milliseconds
    const resetBtn = document.getElementById("reset_strength");
    countInput.disabled = true;

    function startTimer() {
        clearInterval(timerInterval);
        startBtn.innerHTML = "Test is Running!";
        startBtn.classList.add("hide");

        let endTime = Date.now() + 30000; // current time + 30 sec

        timerInterval = setInterval(() => {
            let msLeft = endTime - Date.now();
            if (msLeft <= 0) {
                clearInterval(timerInterval);
                updateTimerDisplay(0);
                countInput.disabled = false;                
                startBtn.textContent = "Test Completed!";
                saveBtn.classList.remove("hide");
            } else {
                updateTimerDisplay(msLeft);
            }
        }, 10); // update every 10ms for smooth milliseconds
    }
    startBtn.addEventListener("click", startTimer);
    saveBtn.classList.add("hide");

    updateTimerDisplay(timeLeft);
});

    function updateTimerDisplay(ms) {
        let totalSeconds = Math.floor(ms / 1000);
        let milliseconds = ms % 1000;
        let mins = String(Math.floor(totalSeconds / 60)).padStart(2, '0');
        let secs = String(totalSeconds % 60).padStart(2, '0');
        let millis = String(milliseconds).padStart(3, '0');
        timerDisplay.textContent = `00:${secs}:${millis}`;
    }
</script>


<script>
$(document).ready(function() {
    $('#save_partial_curl_up_record_id').submit(function(e) {
        e.preventDefault();
        const studentId = document.getElementById('selected_student_id').value;
        const curlUpCount = document.getElementById('count_total_number_id')?.value;

        if (!studentId) {
            handleResponseMessages( 'warning',  'Add Student', 'Please select the student');
            return;
        }
        if (curlUpCount === null || curlUpCount === undefined || curlUpCount === ""){
            handleResponseMessages( 'warning',  'Add curl-up count', 'Please add curl-up count');
            return;
        }
        submitLoader();
        $.ajax({
            url: '<?php echo e(route("partial.curl.up.record.submit")); ?>', // or your route URL
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
				Swal.close();
				$('#save_partial_curl_up_record_id')[0].reset();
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

document.getElementById("count_total_number_id").addEventListener("input", function (e) {
    let value = e.target.value;
    value = value.replace(/[^0-9]/g, '');    
    let match = value.match(/^(\d{0,3})?$/);
    if (match) {
        value = match[0];
    } else {
        value = value.slice(0, -1); 
    }
    
    if (value && parseFloat(value) < 0) {
        value = '';
    }
    e.target.value = value;
});
</script>

<script>
window.addEventListener("message", (event) => {
    // 1. Security check: only accept from your company domain
    if (!event.origin.includes("goforfit.in")) return;

    const data = event.data;

    // 2. Check if the message is from our AI sync
    if (data && data.type === "AI_SYNC_DATA") {
        console.log("Wingspan AI data received:", data);

        // Extract wingspan value (handles both wingspanScore and direct scalar)
        const score = data.wingspanScore || data.wingspan || data.value;

        // 3. Fill the Wingspan input field using ID: wingspan_height_id
        const inputElem = document.getElementById('count_total_number_id');
        if (score && inputElem) {
            inputElem.value = score;
        }

        // 4. Reveal and Enable the Save / Submit button if hidden
        const saveBtn = document.getElementById("submit_strength") || document.querySelector('button[type="submit"]');
        if (saveBtn) {
            saveBtn.classList.remove("hide");
            saveBtn.style.pointerEvents = "auto";
            saveBtn.style.opacity = "1";
        }

        alert("AI Results Received! Test updated to " + score + " Count");
    }
}, false);

</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.icsce-master-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/nep/resources/views/assessor/input-form/strength.blade.php ENDPATH**/ ?>
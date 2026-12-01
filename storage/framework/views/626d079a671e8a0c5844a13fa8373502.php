<?php $__env->startSection('title', 'Goforfit | ' . $title); ?>
<?php $__env->startSection('content'); ?>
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
            
        <form class="row" method="POST" name="saveModifiedCurlUpRecord" id="save_modified_curl_up_id" action="">
            <?php echo e(method_field('post')); ?>

            <?php echo csrf_field(); ?>	
            
            
                        <input type="hidden" name="skillReportId" value="<?php echo e($skillReportId); ?>">
                        <input type="hidden" name="TestTypeMasterID" value="<?php echo e($TestTypeMasterID); ?>">
                        <input type="hidden" id="SchoolId" name="SchoolId" value="<?php echo e($SchoolId); ?>">
                        <input type="hidden" id="selected_student_id" name="student_id">
            
            <div class="col-12">
                <div class="form mb-4">
                    <h3 class="mb-3 mt-4 text-center">Enter Modified Curl Up Score</h3>
                    <div class="input-group mb-3 text-center">
                        <span class="form-control single-input">
                            <label for="pushUpCount" class="form-label">Counts</label>
                            <input type="text" name="total_modified_curl_up" class="form-control form-control-lg text-center" id="ModifiedcurlUpCount" placeholder="00">
                        </span>
                    </div>
                    <div id="timer" class="mt-0 mb-3 text-center">00:00:00</div>
                    
                    <div class="actions">
					<a  id="startPauseBtn" href="#a" class="btn btn-success py-2 w-100 d-flex justify-content-center mb-3" style="gap: 10px;"><i class="bi bi-stopwatch"></i><span>Start Timer</span></a>
					
					<?php if(Auth::user()->id == '995'): ?>
						<!--<button type="button" id="start-exercise-btn" class="btn btn-warning py-2 w-100 d-flex justify-content-center " onclick="redirectToPython()" style="color: white; font-weight: bold;"> Switch to AI </button>-->
					
					<button type="button" id="start-exercise-btn" class="btn btn-warning py-2 w-100 d-flex justify-content-center" 
					onclick="openFastAPIScreen()" style="color: white; font-weight: bold;"> Switch to AI </button>
					<?php endif; ?>
					
					</div>
            
            </div>
            </div> 

            
            <?php
                $id = "modified_curlup";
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
    let startTime = 0;
    let elapsed = 0;
    let timerInterval = null;
    let running = false;

    const display = document.getElementById("timer");
    const curlUpInput = document.getElementById("ModifiedcurlUpCount");
    const startPauseBtn = document.getElementById("startPauseBtn");

    function updateTimer() {
        const now = Date.now();
        let time = now - startTime + elapsed;

        let minutes = Math.floor(time / 60000);
        let seconds = Math.floor((time % 60000) / 1000);
        let milliseconds = Math.floor((time % 1000) / 10);

        minutes = minutes < 10 ? '0' + minutes : minutes;
        seconds = seconds < 10 ? '0' + seconds : seconds;
        milliseconds = milliseconds < 10 ? '0' + milliseconds : milliseconds;

        display.innerHTML = `${minutes}:${seconds}:${milliseconds}`;
    }

    startPauseBtn.addEventListener("click", function () {
        if (!running) {
            // Start or Resume
            startTime = Date.now();
            timerInterval = setInterval(updateTimer, 10);
            startPauseBtn.textContent = "Pause Timer";
            running = true;
        } else {
            // Pause
            clearInterval(timerInterval);
            elapsed += Date.now() - startTime;
            startPauseBtn.textContent = "Start Timer";
            running = false;
        }
    });

</script>

<script>
$(document).ready(function() {
    $('#save_modified_curl_up_id').submit(async function(e) { 
        e.preventDefault(); // prevent default form submission

        const studentId = document.getElementById('selected_student_id').value;
        const ModifiedcurlUp = curlUpInput.value;

        if(!studentId){

            handleResponseMessages( 'warning',  'Select Student', 'Please select the student');
            return;
        }
        
        if (ModifiedcurlUp === "") {
            handleResponseMessages( 'warning',  'Modified Curl up empty', 'Please enter the modified curl up count');
            return;
        }
        
        await Swal.fire({
            title: 'Confirm Submission',
            text: `You did ${ModifiedcurlUp} curl-up in ${display.innerHTML}!`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, submit',
            cancelButtonText: 'Cancel'
            }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Please wait...',
                    text: 'Processing your request',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

            $.ajax({
                url: '<?php echo e(route("modified.curl.up.record.submit")); ?>', // or your route URL
                method: 'POST',
                data: $(this).serialize(),
                success: function(response) {
                    
                    $('#save_modified_curl_up_id')[0].reset();
                    handleResponseMessages( 'success',  '', response.message, {
                        confirmText: 'OK',
                        onConfirm: function () {
                            location.reload();
                        }
                    }); 
                        
                    },
                    error: function(xhr) {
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
            }else{
                return;
            }
        });
        
    });
});


document.getElementById("ModifiedcurlUpCount").addEventListener("input", function (e) {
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
	console.log("data detail:", data);

    // 2. Check if the message is from our AI sync
    if (data && data.type === "AI_SYNC_DATA") {
        console.log("Modified Curl Up AI data received:", data);

        // Extract modified curl up value (handles both modified curl up and direct scalar)
        const score = data.reps || data.value;

        // 3. Fill the modified push up input field using ID: ModifiedcurlUpCount
        const inputElem = document.getElementById('ModifiedcurlUpCount');
        if (score && inputElem) {
            inputElem.value = score;
        }

        // 4. Reveal and Enable the Save / Submit button if hidden
        const saveBtn = document.getElementById("submit_modified_curlup") || document.querySelector('button[type="submit"]');
        if (saveBtn) {
            saveBtn.classList.remove("hide");
            saveBtn.style.pointerEvents = "auto";
            saveBtn.style.opacity = "1";
        }

        alert("AI Results Received! Modified Curl Up updated to " + score + " count");
    }
}, false);

</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.icsce-master-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/nep/resources/views/assessor/input-form/modified-curl-up.blade.php ENDPATH**/ ?>
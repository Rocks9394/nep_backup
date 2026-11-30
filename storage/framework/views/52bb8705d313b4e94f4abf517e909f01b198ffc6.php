
<?php $__env->startSection('title', 'Goforfit | ' . $title); ?>
<?php $__env->startSection('content'); ?>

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
                            </svg></span> </a>

                    <?php elseif(auth()->guard('sstudent')->check()): ?>

                    <a href="javascript:history.back()" class="back-button">
                        <span class="arrow"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-left-short" viewBox="0 0 16 16">
                                <path fill-rule="evenodd" d="M12 8a.5.5 0 0 1-.5.5H5.707l2.147 2.146a.5.5 0 0 1-.708.708l-3-3a.5.5 0 0 1 0-.708l3-3a.5.5 0 1 1 .708.708L5.707 7.5H11.5a.5.5 0 0 1 .5.5" />
                            </svg></span> </a>
                    <?php endif; ?>

                        <h1 class="ml-md-4 mb-0"><?php echo e($title); ?></h1>
                    </div>
                </div>
            </div>
            
            
            <?php
            $type = "fitnessTest";
            ?>

          
			
			<?php if (isset($component)) { $__componentOriginala79132a0eb0555395f0871f42920999627f369c7 = $component; } ?>
<?php $component = $__env->getContainer()->make(App\View\Components\GetStudentList::class, ['classes' => $classes,'type' => $type,'title' => $title]); ?>
<?php $component->withName('get-student-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala79132a0eb0555395f0871f42920999627f369c7)): ?>
<?php $component = $__componentOriginala79132a0eb0555395f0871f42920999627f369c7; ?>
<?php unset($__componentOriginala79132a0eb0555395f0871f42920999627f369c7); ?>
<?php endif; ?>
            
        <form class="row" method="POST" name="saveModifiedPushUpRecord" id="save_modified_push_up_id" action="">
            <?php echo e(method_field('post')); ?>

            <?php echo csrf_field(); ?>	
            
            
                        <input type="hidden" name="skillReportId" value="<?php echo e($skillReportId); ?>">
                        <input type="hidden" name="TestTypeMasterID" value="<?php echo e($TestTypeMasterID); ?>">
                        <input type="hidden" id="SchoolId" name="SchoolId" value="<?php echo e($SchoolId); ?>">
                        <input type="hidden" id="selected_student_id" name="student_id">
            
            <div class="col-12">
                <div class="form mb-4">
                    <h3 class="mb-3 mt-4 text-center">Enter Modified Push Ups Score</h3>
                    <div class="input-group mb-3 text-center">
                        <span class="form-control single-input">
                            <label for="pushUpCount" class="form-label">Counts</label>
                            <input type="text" name="total_modified_push_up" class="form-control form-control-lg text-center" id="ModifiedpushUpCount" placeholder="00">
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
                $id = "modified_pushups";
            ?>
            <?php if (isset($component)) { $__componentOriginal13ae91a68310e77ac9eb18b0d1e273979f9627eb = $component; } ?>
<?php $component = $__env->getContainer()->make(App\View\Components\ResetSubmitBtn::class, ['id' => $id]); ?>
<?php $component->withName('reset-submit-btn'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal13ae91a68310e77ac9eb18b0d1e273979f9627eb)): ?>
<?php $component = $__componentOriginal13ae91a68310e77ac9eb18b0d1e273979f9627eb; ?>
<?php unset($__componentOriginal13ae91a68310e77ac9eb18b0d1e273979f9627eb); ?>
<?php endif; ?>
            

        </form>
            
        </div>
    </div>
</div>

<script>
    let startTime = 0;
    let elapsed = 0;
    let timerInterval = null;
    let running = false;

    const display = document.getElementById("timer");
    const pushUpInput = document.getElementById("ModifiedpushUpCount");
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
    $('#save_modified_push_up_id').submit(async function(e) { 
        e.preventDefault(); // prevent default form submission

        const studentId = document.getElementById('selected_student_id').value;
        const ModifiedpushUps = pushUpInput.value;

        if(!studentId){

            handleResponseMessages( 'warning',  'Select Student', 'Please select the student');
            return;
        }
        
        if (ModifiedpushUps === "") {
            handleResponseMessages( 'warning',  'Modified Push up empty', 'Please enter the modified push ups count');
            return;
        }
        
        await Swal.fire({
            title: 'Confirm Submission',
            text: `You did ${ModifiedpushUps} push-ups in ${display.innerHTML}!`,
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
                url: '<?php echo e(route("modified.push.up.record.submit")); ?>', // or your route URL
                method: 'POST',
                data: $(this).serialize(),
                success: function(response) {
                    
                    $('#save_modified_push_up_id')[0].reset();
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


document.getElementById("ModifiedpushUpCount").addEventListener("input", function (e) {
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
        console.log("Modified PushUp AI data received:", data);

        // Extract modified curl up value (handles both modified push up and direct scalar)
        const score = data.reps || data.value;

        // 3. Fill the modified push up input field using ID: ModifiedpushUpCount
        const inputElem = document.getElementById('ModifiedpushUpCount');
        if (score && inputElem) {
            inputElem.value = score;
        }

        // 4. Reveal and Enable the Save / Submit button if hidden
        const saveBtn = document.getElementById("submit_modified_pushups") || document.querySelector('button[type="submit"]');
        if (saveBtn) {
            saveBtn.classList.remove("hide");
            saveBtn.style.pointerEvents = "auto";
            saveBtn.style.opacity = "1";
        }

        alert("AI Results Received! Modified Push Up updated to " + score + " count");
    }
}, false);

</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.icsce-master-app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /var/www/nep/resources/views/assessor/modified-push-ups.blade.php ENDPATH**/ ?>
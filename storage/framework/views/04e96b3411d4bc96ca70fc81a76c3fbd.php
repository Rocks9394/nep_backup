

<?php $__env->startSection('cwsnform'); ?>

<?php $__env->startPush('cwsn-style'); ?>
<style>
    /* Theme Buttons */
    .theme-btn-group .btn-outline-theme {
        color: #292775;
        border-color: #292775;
    }

    .theme-btn-group .btn-outline-theme:hover,
    .theme-btn-group .btn-outline-theme.active {
        color: #fff !important;
        background: #292775 !important;
        border-color: #292775 !important;
    }

    /* Assessment Buttons */
    .assessment-btn {
        border-width: 2px;
        border-radius: 8px;
        padding: 1.7rem;
        transition: all .2s ease-in-out;
    }

    .assessment-btn small {
        color: #6c757d;
        transition: color .2s;
    }

    .btn-danger small,
    .btn-success small {
        color: #fff !important;
    }

    /* Submit Button overrides if needed */
    #btn-submit,
    button[type="submit"] {
        background: #FF8000 !important;
        border-color: #FF8000 !important;
        color: #fff !important;
    }

    .custom-hover-btn small {
        color: #6c757d; 
        transition: color 0.2s ease; 
    }

    .custom-hover-btn:hover small {
        color: #ffffff;
    }
</style>

<?php $__env->stopPush(); ?>

<form method="POST" name="<?php echo e($TestTypeId); ?>" id="<?php echo e($TestTypeId); ?>" action="javascript:void(0);">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="skillReportId" value="<?php echo e($skillReportId); ?>">
    <input type="hidden" name="TestTypeMasterID" value="<?php echo e($TestTypeMasterID); ?>">
     <input type="hidden" id="SchoolId" name="SchoolId" value="<?php echo e($SchoolId); ?>">
    <input type="hidden" name="student_id" id="selected_student_id">

    <!-- Backend score payload field -->
    <input type="hidden" name="reverse_curlup" id="reverse_curlup" value="">
    <input type="hidden" name="weight_used" id="weight_used" value="0.5kg">

    <!-- Weight Selector Component -->
   
    <div class="row shadow-sm mb-4 border-0">
      
    </div>
   

    <!-- Pass/Fail Actions -->
    <div class="mb-2 mt-2">
        <div class="row">
            <div class="col-6">
                <button type="button" id="btn-fail" class="btn btn-outline-danger btn-block d-flex flex-column justify-content-center align-items-center assessment-btn custom-hover-btn"> 
                    FAIL <small>Incorrect / Dropped</small>
                </button>
            </div>
            <div class="col-6">
                <button type="button" id="btn-pass" class="btn btn-outline-success btn-block d-flex flex-column justify-content-center align-items-center assessment-btn custom-hover-btn">
                    PASS <small>Held 2 Seconds</small>
                </button>
            </div>
        </div>
    </div>
	
	<button type="button" id="start-exercise-btn" class="btn btn-warning py-2 w-100 d-flex justify-content-center"  onclick="openFastAPIScreen()" style="color: white; font-weight: bold;">  Switch to AI </button>

    <?php if (isset($component)) { $__componentOriginal975df13486653b2536d4cf28028237a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal975df13486653b2536d4cf28028237a0 = $attributes; } ?>
<?php $component = App\View\Components\ResetSubmitBtn::resolve(['id' => $TestTypeId] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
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

<script>
document.addEventListener("DOMContentLoaded", function () {
   
    const formName = <?php echo json_encode($TestTypeId, 15, 512) ?>;
    const form = document.getElementById(formName);
    if (!form) return;

    const btnFail = document.getElementById("btn-fail");
    const btnPass = document.getElementById("btn-pass");
    const scoreInput = document.getElementById("reverse_curlup");
    const weightInput = document.getElementById("weight_used");

    // Capture component submit element accurately
    const submitBtn = form.querySelector('button[type="submit"]') || document.getElementById("btn-submit");

    if (submitBtn) {
        submitBtn.disabled = true;
    }

    function enableSubmit() {
        if (submitBtn) {
            submitBtn.disabled = false;
        }
    }

    function selectFail() {
        scoreInput.value = 0;

        btnFail.classList.remove("btn-outline-danger");
        btnFail.classList.add("btn-danger");

        btnPass.classList.remove("btn-success");
        btnPass.classList.add("btn-outline-success");

        enableSubmit();
    }

    function selectPass() {
        scoreInput.value = 1;

        btnPass.classList.remove("btn-outline-success");
        btnPass.classList.add("btn-success");

        btnFail.classList.remove("btn-danger");
        btnFail.classList.add("btn-outline-danger");

        enableSubmit();
    }

    btnFail.addEventListener("click", selectFail);
    btnPass.addEventListener("click", selectPass);

    document.querySelectorAll('input[name="weight_selector"]').forEach(function (radio) {
        radio.addEventListener("change", function () {
            weightInput.value = this.value;
            document.querySelectorAll('.theme-btn-group .btn').forEach(btn => btn.classList.remove('active'));
            this.closest('label').classList.add('active');
        });
    });

    
    
    $(`#${formName}`).submit(function(e) {
        e.preventDefault();

        const studentId = document.getElementById('selected_student_id').value;
        const scoreVal = scoreInput.value;

        if (!studentId) {
            if (typeof handleResponseMessages === 'function') {
                handleResponseMessages('info', 'Select Student', 'Please select a student first');
            } else {
                alert('Please select a student first');
            }
            return;
        }

        if (scoreVal === '') {
            if (typeof handleResponseMessages === 'function') {
                handleResponseMessages('info', 'Assessment Missing', 'Please evaluate performance by checking Pass or Fail.');
            } else {
                alert('Please select Pass or Fail before submitting.');
            }
            return;
        }

        let route = '<?php echo e(route("cwsn.types.submit")); ?>';
        let formData =  $(this).serialize();
        SubmitForm(formName, formData, route);
    });

});


</script>


<!---change the detail----->


<script>
var dynamic_id = "submit_<?php echo e($TestTypeId); ?>";
console.log("dynamic_id", dynamic_id);
var  titleDynamic = "<?php echo e($title); ?>";

window.addEventListener("message", (event) => {
    // 1. Security check: only accept from your company domain
    if (!event.origin.includes("goforfit.in")) return;

    const data = event.data;
	
	console.log("----check the logs value by bhawani---");
	console.log(data);

    // 2. Check if the message is from our AI sync
    if (data && data.type === "AI_SYNC_DATA") {
        console.log("Wingspan AI data received:", data);

        // Extract wingspan value (handles both wingspanScore and direct scalar)
        const score = data.reverseCurlScore;

        // 3. Fill the Wingspan input field using ID: wingspan_height_id
        /*const inputElem = document.getElementById('wingspan_height_id');
        if (score && inputElem) {
            inputElem.value = score;
        }*/
		
		// 3. Fill the Isometric span field using ID: stopwatch_display
		const inputElem = document.getElementById('pushUpCount');

		if (score && inputElem) {
		  inputElem.value = score;
		}

        // 4. Reveal and Enable the Save / Submit button if hidden
        const saveBtn = document.getElementById(dynamic_id) || document.querySelector('button[type="submit"]');
        if (saveBtn) {
            saveBtn.classList.remove("hide");
            saveBtn.style.pointerEvents = "auto";
            saveBtn.style.opacity = "1";
        }
		
		
	    alert("AI Results Received! Reverse Curl Up updated to " + score + "count");
		
    }
}, false);

</script>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('assessor.cwsn.index', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/assessor/cwsn/forms/reverse_curl.blade.php ENDPATH**/ ?>
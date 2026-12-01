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

        <form method="POST" name="saveWingSpanRecord" id="save_wingspan_record_id" action="">
            <?php echo e(method_field('post')); ?>

            <?php echo csrf_field(); ?>
                
                
            <input type="hidden" name="skillReportId" value="<?php echo e($skillReportId); ?>">
            <input type="hidden" name="TestTypeMasterID" value="<?php echo e($TestTypeMasterID); ?>">
            <input type="hidden" id="SchoolId" name="SchoolId" value="<?php echo e($SchoolId); ?>">
            <input type="hidden" id="selected_student_id" name="student_id">
            <input type="hidden" id="testtype" name="testtype" value="wingspan">
            <div class="row">
                <div class="col-12">
                    <div class="form">
                        <h2 class="mb-3 mt-4 text-center">Enter WingSpan Score   </h2>
                        <div class="input-group input-group__2 mb-3">
                            <span class="form-control">
                                <label for="AGE_GENDER_ID" class="form-label">Age/Gender</label>
                        
                                <input type="text" class="form-control form-control-lg no-cursor" id="AGE_GENDER_ID" placeholder="" disabled="">
                            </span>
                            <span class="form-control">
                                <label for="wingspan_height" class="form-label">WinSpan(cm)</label>
                                <input type="text" name="wingspan_height" required class="form-control form-control-lg" id="wingspan_height_id" placeholder="--">
                            </span>
                            
                        </div>


                        <button type="button" id="start-exercise-btn" class="btn btn-warning py-2 w-100 d-flex justify-content-center"  onclick="openFastAPIScreen()" style="color: white; font-weight: bold;">  Switch to AI 
                        </button>

                    </div>
                </div>

            </div>


            
            <?php
                $id = "wingspan";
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
$(document).ready(function() {
    $('#save_wingspan_record_id').submit(function(e) {
        e.preventDefault(); 

        const studentId = document.getElementById('selected_student_id').value;
        if (!studentId) {
            handleResponseMessages( 'warning',  'Add Student', 'Please select the student');
            return;
        }
        submitLoader();
        $.ajax({
            url: '<?php echo e(route("wingspan.record.submit")); ?>', 
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
				Swal.close();
	       		$('#save_wingspan_record_id')[0].reset();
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


// height inputs restrictions
/*
document.getElementById("heightInput").addEventListener("input", function (e) {

    let value = e.target.value;

    value = value.replace(/[^0-9.]/g, '');

    const parts = value.split('.');
    if (parts.length > 2) {
        value = parts[0] + '.' + parts[1];
    }

    let match = value.match(/^(\d{0,3})(\.(\d{0,2})?)?$/);
    if (match) {
        value = match[0];
    } else {
        value = value.slice(0, -1); 
    }

    if (value && parseFloat(value) <= 0) {
        value = '';
        Swal.fire({
            title: '',
            text: 'Height can\'t be 0',
            icon: 'warning'
        });
    }

    e.target.value = value;
});

// weight inputs restrictions

document.getElementById("weightInput").addEventListener("input", function (e) {
    let value = e.target.value;

    value = value.replace(/[^0-9.]/g, '');

    const parts = value.split('.');
    if (parts.length > 2) {
        value = parts[0] + '.' + parts[1];
    }

    let match = value.match(/^(\d{0,3})(\.(\d{0,2})?)?$/);
    if (match) {
        value = match[0];
    } else {
        value = value.slice(0, -1); 
    }
    
    if (value && parseFloat(value) <= 0) {
        value = '';
        Swal.fire({
            title: '',
            text: 'Weight can\'t be 0',
            icon: 'warning'
        });
    }
    e.target.value = value;
});
*/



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
        const inputElem = document.getElementById('wingspan_height_id');
        if (score && inputElem) {
            inputElem.value = score;
        }

        // 4. Reveal and Enable the Save / Submit button if hidden
        const saveBtn = document.getElementById("submit_wingspan") || document.querySelector('button[type="submit"]');
        if (saveBtn) {
            saveBtn.classList.remove("hide");
            saveBtn.style.pointerEvents = "auto";
            saveBtn.style.opacity = "1";
        }

        alert("AI Results Received! Wingspan updated to " + score + " cm");
    }
}, false);

</script>




<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.icsce-master-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/nep/resources/views/assessor/input-form/wingspan.blade.php ENDPATH**/ ?>
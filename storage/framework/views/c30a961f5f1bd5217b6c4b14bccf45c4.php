
<?php $__env->startSection('cwsnform'); ?>

<style>
/* Custom styling overrides to make standard radio listings look like professional select cards */
.style-radio-card {
    border-radius: 10px;
    border: 1.5px solid #deebd5;
    transition: all 0.2s ease-in-out;
    cursor: pointer;
}
.style-radio-card input[type="radio"] {
    transform: scale(1.2);
    vertical-align: middle;
}

.list-group-item {
  padding: 0.75rem 1rem !important;
}

h4.text-uppercase {
    color: #292775 !important;
}

h4.text-uppercase {
    color: #292775 !important;
}

</style>


<h2 class="text-center mb-3"><?php echo e($title); ?> Score</h2>
<form method="POST" name="saveApleyRecord" name="<?php echo e($TestTypeId); ?>" id="<?php echo e($TestTypeId); ?>" action="javascript:void(0);">
    <?php echo e(method_field('post')); ?>

    <?php echo csrf_field(); ?>
    
    <!-- Core Assessment Meta Tags -->
    <input type="hidden" name="skillReportId" value="<?php echo e($skillReportId); ?>" id="skillReportId">
    <input type="hidden" name="TestTypeMasterID" value="<?php echo e($TestTypeMasterID); ?>">
    <input type="hidden" name="SchoolId" id="SchoolId" value="<?php echo e($SchoolId); ?>">
    <input type="hidden" name="student_id" id="selected_student_id">
    
    <!-- Dynamic Outputs -->
    <input type="hidden" name="result" id="result" value="0" readonly>
    <input type="hidden" name="aplay_test" id="aplay_test" value="">

    <div class="row ">
        <!-- ==================== Left ARM PROGRESSION ==================== -->
        <div class="col-12 col-md-6 px-2 mb-3">
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-body p-0">
                    <h4 class="font-weight-bold text-success text-center mb-1 text-uppercase" style="font-size: 1.1rem;">Left Arm Reach</h4>
                    <p class="small text-muted text-center mb-1">Reaching towards Right side landmarks</p>
                    
                    <div class="d-flex flex-column gap-2">                       
                                               
                        <label class="list-group-item pr-3">
                            <input type="radio" name="left_apley_level" value="3" onchange="syncApleyPayload()">
                            <strong class="ml-2">Score 3:</strong> Touches superior medial angle of opposite scapula
                        </label>
                        <label class="list-group-item pr-3">
                            <input type="radio" name="left_apley_level" value="2" onchange="syncApleyPayload()">
                            <strong class="ml-2">Score 2:</strong> Touches the top of the head
                        </label>
                         <label class="list-group-item pr-3">
                            <input type="radio" name="left_apley_level" value="1" onchange="syncApleyPayload()">
                            <strong class="ml-2">Score 1:</strong> Touches the mouth cleanly
                        </label>
                        <label class="list-group-item pr-3">
                            <input type="radio" name="left_apley_level" value="0" onchange="syncApleyPayload()" checked>
                            <strong class="ml-2">Score 0:</strong> Unable to touch the mouth
                        </label>
                    </div>
                </div>
            </div>
        </div>
        <!-- ==================== Right ARM PROGRESSION ==================== -->
        <div class="col-12 col-md-6 px-2 mb-3">
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-body p-0">
                    <h4 class="font-weight-bold text-primary text-center mb-1 text-uppercase" style="font-size: 1.1rem;">Right Arm Reach</h4>
                    <p class="small text-muted text-center mb-1">Reaching towards Left side landmarks</p>
                    
                    <div class="d-flex flex-column gap-2">
                        <label class="list-group-item pr-3">
                            <input type="radio" name="right_apley_level" value="3" onchange="syncApleyPayload()">
                            <strong class="ml-2">Score 3:</strong> Touches superior medial angle of opposite scapula
                        </label>
                        <label class="list-group-item pr-3">
                            <input type="radio" name="right_apley_level" value="2" onchange="syncApleyPayload()">
                            <strong class="ml-2">Score 2:</strong> Touches the top of the head
                        </label>
                        <label class="list-group-item pr-3">
                            <input type="radio" name="right_apley_level" value="1" onchange="syncApleyPayload()">
                            <strong class="ml-2">Score 1:</strong> Touches the mouth cleanly
                        </label>
                        <label class="list-group-item pr-3">
                            <input type="radio" name="right_apley_level" value="0" onchange="syncApleyPayload()" checked>
                            <strong class="ml-2">Score 0:</strong> Unable to touch the mouth
                        </label>
                    </div>
                </div>
            </div>
        </div>        
    </div>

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

const formName = <?php echo json_encode($TestTypeId, 15, 512) ?>;

function syncApleyPayload() {
    let rightVal = document.querySelector('input[name="right_apley_level"]:checked')?.value || '0';
    let leftVal = document.querySelector('input[name="left_apley_level"]:checked')?.value || '0';

    document.getElementById('aplay_test').value = `L: ${leftVal} | R: ${rightVal}`;
    document.getElementById('result').value = parseInt(leftVal) + parseInt(rightVal);
}



$(document).ready(function() {
    syncApleyPayload();

    $(document).ready(function() {

        $(`#${formName}`).submit(function(e) {
            e.preventDefault();

            const studentId = document.getElementById('selected_student_id').value;
            if(!studentId){
                handleResponseMessages( 'warning',  'Select Student', 'Please select the student');
                return;
            }
            
            const aplay_test_result = $('input[name="aplay_test"]').val();

            if (aplay_test_result === '' || aplay_test_result === null || undefined === aplay_test_result) {
                handleResponseMessages('info', '', 'Please enter position of the student');
                return;
            }

            let route = '<?php echo e(route("cwsn.types.submit")); ?>';
            let formData =  $(this).serialize();
            SubmitForm(formName, formData, route);
            document.getElementById('live_status_badge').textContent = `Level 1, Shuttle 0`;
        });
    });
});
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('assessor.cwsn.index', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/assessor/cwsn/forms/apleytest.blade.php ENDPATH**/ ?>
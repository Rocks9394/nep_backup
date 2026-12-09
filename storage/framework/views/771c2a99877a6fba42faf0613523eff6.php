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
        
        
        <form class="row" method="POST" name="saveshuttelRunRecord" id="save_shuttle_run" action="">
            <?php echo e(method_field('post')); ?>

            <?php echo csrf_field(); ?>
                
            <input type="hidden" name="skillReportId" value="<?php echo e($skillReportId); ?>">
            <input type="hidden" name="TestTypeMasterID" value="<?php echo e($TestTypeMasterID); ?>">
            <input type="hidden" id="SchoolId" name="SchoolId" value="<?php echo e($SchoolId); ?>">
            <input type="hidden" id="selected_student_id" name="student_id">
            <input type="hidden" id="total_milisecond_id" name="total_miliseconds">
            
            <h2 class="mb-3 text-center"><?php echo e($title); ?> Score</h2>
            <div class="card border-0 bg-light col-12 p-2 d-flex flex-column align-items-center justify-content-center text-center">       
        
                <!-- Timer Display (mm:ss:SS) -->
                <div id="timer_display" class="mb-3 fw-bold text-dark" style="font-family: monospace; font-size: 1.5rem;">00:00:00</div>

                <div class="counter-container d-flex justify-content-center align-items-center w-100 mb-3">
                    <div class="d-flex align-items-center justify-content-center" style="max-width: 280px; width: 100%;">
                        <button type="button" id="minus_btn" onclick="changeLap(-1)" class="btn btn-secondary d-flex align-items-center justify-content-center fw-bold fs-3 user-select-none" style="width: 55px; height: 45px; font-size: 20px;">-</button>

                        <input type="number" id="laps_completed" name="laps_completed" value="0" min="0" class="form-control text-center mx-3 fw-bolder fs-3 bg-light" readonly>

                        <button type="button" id="plus_btn" onclick="changeLap(1)" class="btn btn-primary d-flex align-items-center justify-content-center fw-bold fs-3 user-select-none" style="width: 55px; height: 45px; font-size: 20px;">+</button>
                    </div>
                </div>
                
                <div class="badge bg-light text-dark p-2 border mb-4" style="font-size: 14px;">
                    Current State: <span class="fw-bold text-indigo" id="live_status_badge">Ready to Start</span>
                </div>

                <!-- Timer Action Controller -->
                <div class="w-100 d-flex justify-content-center">
                    <a href="javascript:void(0)" id="startBtn" class="btn btn-success text-light py-2 w-100 d-flex justify-content-center align-items-center" style="gap: 10px;">
                        <i class="bi bi-stopwatch fs-4"></i><span style="color: #fff;">Start Test</span>
                    </a>
                </div>
            </div>
        
            
            <?php
                $id = "shuttelRun";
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

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.icsce-master-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/nep/resources/views/assessor/input-form/shuttle-run.blade.php ENDPATH**/ ?>
<?php $__env->startSection('title', 'Goforfit | ' . $title); ?>
<?php $__env->startSection('content'); ?>


<style type="text/css">
p.card-text {
        font-size: 29px;
    text-align: center;
    margin-top: 20px;
}

h5.card-title {
    text-align: center;
    margin-top: 23px;
}

.table thead th {
    border-bottom: 0px;
    background-color: #434386;
    color: #fff;
}

.students_count {
    display: flex;
    justify-content: center;
    column-gap: 15px;
    margin-top: 16px;
}

.students_count p{
   font-weight: 500;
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

    <div class="row senior_card mt-4 mb-5">
      <div class="col-6 col-md-6 col-lg-4 mb-3" class="getactive"> 
            <div class="card" style="aspect-ratio:0">
              <div class="card-body p-0">
                <h5 class="card-title mt-3">Total Students</h5>
                <p class="card-text mt-2" style="font-weight:600;"><?php echo e($SchoolData['students']->count()); ?></p>

                <div class="students_count">
                      <p ><?php echo e($SchoolData['students']->where('gender', 'Male')->count()); ?> Boys</p>
                      /
                      <p ><?php echo e($SchoolData['students']->where('gender', 'Female')->count()); ?> Girls</p>
                  </div>
              </div>
            
            </div>   
        </div>

        <div class="col-6 col-md-6 col-lg-4 mb-3" class="getactive"> 
            <div class="card" style="aspect-ratio:0">
              <div class="card-body p-0">
                <h5 class="card-title mt-3">Active Sessions</h5>
                <p class="card-text mt-2" style="font-weight:600;"><?php echo e($SchoolData['activeSession']->count()); ?></p>
                <div class="students_count">
                      <p ><?php echo e($SchoolData['activeSession']->count() * 40); ?> Minutes</p>
                  </div>
              </div>
            </div>   
        </div>
      
      <div class="col-12 col-md-12 col-lg-4 mb-3" class="getactive"> 
          <div class="card" style="aspect-ratio:0">
              <div class="card-body p-0"> 
                <h5 class="card-title mt-3">P.E. And Activities</h5>
                <p class="card-text mt-2" style="font-weight:600;"><?php echo e($PEActivityCount->count()); ?></p> 
                <div class="students_count">
          <?php if($PEActivityCount->groupBy('skill_area_id')->count() > 0): ?>
            <p><?php echo e($PEActivityCount->groupBy('skill_area_id')->count()); ?> Fundamental Movement Skill</p>  
          <?php endif; ?>

                    <?php if( $schoolSportsCount > 0): ?> 
                        /<p> <?php echo e($schoolSportsCount); ?> Sports</p> 
                    <?php endif; ?> 
                    
                    

          <?php if($PEActivityCount->where('skill_area_id', '6')->groupBy('skill_sports_id')->count() > 0): ?>
            /<p> <?php echo e($PEActivityCount->where('skill_area_id', '6')->groupBy('skill_sports_id')->count()); ?> Recreational Activities</p>
          <?php endif; ?> 
                </div>
              </div>
        </div>   
      </div>
      <div class="col-12 col-md-12 col-lg-12 mb-1" class="getactive"> 
        <div class="responsive mb-4">
          <table class="table table-bordered mt-3">
            <thead>
              <tr>
                  <th scope="col">Class</th>
                  <th scope="col">Section</th>
                  <th scope="col">Students</th>
                  <th scope="col">Boys</th>
                  <th scope="col">Girls</th>
                  <th scope="col">Active Session</th>
                  <th scope="col">Active Minutes</th>
              </tr>
            </thead>
            <tbody>

              <?php $__currentLoopData = $classData; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $classKey => $data): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <tr>
                <th scope="row"><?php echo e($data['class']); ?> </th>
                <td><?php echo e($data['section']); ?> </td>
                <td><?php echo e($data['total_students']); ?></td>        
                <td><?php echo e($data['total_boys']); ?></td>
                <td><?php echo e($data['total_girls']); ?></td>
                <td><?php echo e($SchoolData['activeSession']->where('custom_class_id',  $data['custom_class_id'])->count()); ?></td>
                <td><?php echo e($SchoolData['activeSession']->where('custom_class_id',  $data['custom_class_id'])->count() * 40); ?></td>              
              </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              
            </tbody>
          </table>
        </div>
      </div>

      <div class="col-12 col-md-12 col-lg-6 mb-1"> 
          <h5 class="card-title mt-0 mb-3">Active Trainers</h5>
                <table class="table table-bordered mb-4">
                  <thead>
                    <tr>
                      <th scope="col">Name</th>
                      <th scope="col">Session</th>
                      <th scope="col">Days</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php $__currentLoopData = $trainerActivities; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $trainerId => $data): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                      <td><?php echo e($data['TrainerName']); ?></td>
                      <td><?php echo e($data['total_activities']); ?></td>
                      <td><?php echo e($data['days_active']); ?></td> 
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  </tbody>
                </table>
      </div>
    
    
    

      <div class="col-12 col-md-12 col-lg-6 mb-1" class="getactive" style="overflow:auto"> 
        <h5 class="card-title mt-0 mb-3">Latest Activites</h5>
        <table class="table table-bordered">
          <thead>
            <tr>
              <th scope="col" style="width:100px;">Date</th>
              <th scope="col">Activity</th>
              <th scope="col">Trainer Name</th>
              <th scope="col"> Class </th>
              <th scope="col"> Section </th>
              <th scope="col">Period</th>
            </tr>
          </thead>
            <tbody>		  
    
            <?php
              use Carbon\Carbon;
            ?>

              <?php if($latestActivity->isEmpty()): ?>
                  <tr>
                      <td colspan="6" class="text-center">No latest activity</td>
                  </tr>
              <?php else: ?>
                  <?php $__currentLoopData = $latestActivity; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <tr>
                          <td><?php echo e(Carbon::parse($val->date)->format('d-m-Y')); ?></td>
                          <td><?php echo e($val->activity_title); ?></td>
                          <td><?php echo e($val->submitted_by_name); ?></td>
                          <td><?php echo e($val->class_by_name); ?> </td>
                          <td><?php echo Helper::customSection($val->custom_class_id); ?> </td>
                          <td><?php echo e($val->period); ?></td>
                      </tr>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              <?php endif; ?>


          </tbody>
        </table>  
      </div> 
    </div>
  </div> 
</div>




<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.filldart-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/nep/resources/views/school/dashboard.blade.php ENDPATH**/ ?>
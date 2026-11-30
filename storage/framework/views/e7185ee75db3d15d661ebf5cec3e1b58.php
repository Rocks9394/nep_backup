
<?php $__env->startSection('title', 'Goforfit | ' . $title); ?>
<?php $__env->startSection('content'); ?>



<div class="">
   <div class="all-chaptr-cards">
      <?php if($errors->any()): ?>
      <div class="alert alert-info">
         <ul>
            <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li><?php echo e($error); ?></li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
         </ul>
      </div>
      <?php endif; ?>
      
      <div class="container">
         <div class="t-mrg2">
            <div class="container-fluid">

                 <?php if(session('success')): ?>
                      <div class="alert alert-info" style="text-align:center;">
                         <?php echo e(session('success')); ?>

                      </div>
                    <?php endif; ?>


               <div class="row">

                  <div class="col-12 col-md-8 col-lg">
                     <div class="heading-rw mt-0 mt-md-1 mb-0 p-0">
                        <a href="<?php echo e(route('filldart.dashboard')); ?>" class="back-button">
                           <span class="arrow">
                              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-left-short" viewBox="0 0 16 16">
                                 <path fill-rule="evenodd" d="M12 8a.5.5 0 0 1-.5.5H5.707l2.147 2.146a.5.5 0 0 1-.708.708l-3-3a.5.5 0 0 1 0-.708l3-3a.5.5 0 1 1 .708.708L5.707 7.5H11.5a.5.5 0 0 1 .5.5" />
                              </svg>
                           </span>
                        </a>
                     
                        <h1 class="ml-md-4 mb-0"><?php echo e($title); ?></h1>
                     </div>
                  </div>

                    <div class="col-12 col-md-4 col-lg-2 mb-0 mt-3 mt-md-0">
                        <div class="form-group mb-3 select-class">
                            <input type="hidden" name="school_id" id="school_id" value="<?php echo e($school->id); ?>">

                            <select class="form-control mx-0 w-100" name="skill_area" id="skill_area_select" onchange="getSKillList(this.value)">
                               <option value="0">Sports for all</option>
                                <?php $__currentLoopData = $skills; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($val->id); ?>"><?php echo e($val->name); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                    </div>  


                    <div class="col-12">
                     <form method="POST" action="<?php echo e(route('mapping.sports.update', $school->id)); ?>">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('PUT'); ?>
                        <table class="table table-bordered mt-3" id="sports_table">
                           <thead>
                              <tr>
                                 <th>#</th>
                                 <th>Sport Name</th>
                                 <th>Category</th>                                 
                                 <th>Select</th>
                              </tr>
                           </thead>
                           <tbody>
                              <?php $__currentLoopData = $sports; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $sport): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                              <?php
                                 $mappedSports = $school->sports->pluck('id')->toArray();
                                 $alwaysChecked = ['19', '20', '21'];

                                 $isChecked = in_array($sport->id, $mappedSports) || in_array($sport->id, $alwaysChecked) ? 'checked' : '';
                              ?>
                              <tr>
                                 <td><?php echo e($index + 1); ?></td>
                                 <td><?php echo e($sport->name); ?></td>
                                 <td><?php echo e($sport->category ?? 'N/A'); ?></td>
                                 <td class="text-center"> <input type="checkbox" name="sports[]" value="<?php echo e($sport->id); ?>"
                                    <?php echo e($isChecked); ?>>
                                 </td>
                              </tr>
                              
                              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                           </tbody>
                        </table>
                        <div class="form-group mt-3 text-end float-right">
                           <button type="submit" name="filldata" id="activity_fillter" value="filldatasubmit" class="btn btn-primary">
                           <i class="fa fa-filter" aria-hidden="true"></i> Map Sports
                           </button>
                        </div>
                     </form>
                  </div>
               </div>
            </div>
         </div>
      </div>
   </div>
</div>


<script>

   const mappedSports = <?php echo json_encode($school->sports->pluck('id'), 15, 512) ?>;

   function getSKillList(skillId){

      if (!skillId) {
         $('#sports_table tbody').html('');
         return;
      }

      $.ajax({
        url: "<?php echo e(route('mapping.sports')); ?>", 
        method: 'GET',
        data: {
            skill_id: skillId,
            _token: '<?php echo e(csrf_token()); ?>' 
        },
        success: function(response) {

            $('#sports_table tbody').html(response.html);

        },
        error: function(err) {
            console.error("Error fetching sports:", err);
        }
      });

   }
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.filldart-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/school/map-sports.blade.php ENDPATH**/ ?>
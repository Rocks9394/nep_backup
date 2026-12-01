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
							<div class="form-group mb-3 select-class">
                           <input type="hidden" name="school_id" id="school_id" value="<?php echo e($school->id); ?>">

                           <select class="form-control mx-0 w-100" name="skill_area" id="skill_area_select" onchange="getSKillList(this.value)">
                              <option value="0">Sports for all</option>
                              <?php $__currentLoopData = $skills; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                              <option value="<?php echo e($val->id); ?>"><?php echo e($val->name); ?></option>
                              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                           </select>
                     </div>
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
      
      <?php if($errors->any()): ?>
      <div class="alert alert-info">
         <ul>
            <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li><?php echo e($error); ?></li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
         </ul>
      </div>
      <?php endif; ?>
      <?php if(session('success')): ?>
         <div class="alert alert-info" style="text-align:center;">
            <?php echo e(session('success')); ?>

         </div>
      <?php endif; ?>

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
            <div class="form-group mt-3 text-end float-end">
               <button type="submit" name="filldata" id="activity_fillter" value="filldatasubmit" class="btn btn-primary">
               <i class="fa fa-filter" aria-hidden="true"></i> Map Sports
               </button>
            </div>
         </form>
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
<?php echo $__env->make('layouts.filldart-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/nep/resources/views/school/map-sports.blade.php ENDPATH**/ ?>
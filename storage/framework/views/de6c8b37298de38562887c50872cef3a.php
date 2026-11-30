
<?php $__env->startSection('title','Status'); ?>
<?php $__env->startSection('content'); ?>
<style>
#center {
  margin-left: auto;
  margin-right: auto;
  width:150%;
  height:130%;
}
.add-act-btn-div{ margin-top:24px; }
</style>
<div class="wrapper">
	<div class="container">
   

    <div id="content">
      
      
		 <form method="get" action="<?php echo e(route('userstatus')); ?>" id="add-activity">

                <?php echo csrf_field(); ?>

<br>
                <div class="row">

                    <div class="col-md-12">
                        <div class="row">
										<div class="col-md-3 offset-md-2">
											
											<label class="">Region</label>
											<select id="region" name="region" aria-required="true" 
											class="form-control " value="<?php echo e(old('region')); ?>">
											<option value="" >Choose Region</option> 
											
												<?php $__currentLoopData = $regions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $region): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>{
												<option value="<?php echo e($region->id); ?>" ><?php echo e($region->name); ?></option>                              
												<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
											</select>
											
											
											
										
										</div>
										
										<div class="col-md-3">
											
											<label class="">Subject</label>
											<select id="subject" name="subject" aria-required="true" 
											class="form-control " value="<?php echo e(old('subject')); ?>">
											<option value="" >Choose Subject</option> 
											
												<?php $__currentLoopData = $subjects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $subject): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
												<option value="<?php echo e($subject->name); ?>" ><?php echo e($subject->name); ?></option>                              
												<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
											</select>
											
											
										</div>
										
										<div class="col-md-3">
										 
											<div class="action-btns add-act-btn-div">
											<button type="submit" name="search" value="search" class="add-act-link btn btn-md btn-primary add-act-btn">Search</button>
											</div>
										
										</div>
						</div>
							
							
						
					</div>
				</div>
				
		 </form>
		 <div class="clearfix"><br><br></div>
		  <div class="row">

                    <div class="col-md-12" >
					<div class="table-responsive"> 
					<table class="table table-bordered "   id="center">
						<thead>
							<tr>
								<th scope="col">RO</th>
								<th scope="col">Name Of Teacher</th>
								<th scope="col">School Name</th>
								<th scope="col">Subject Name</th>
								<th scope="col">User Info</th>
								<th scope="col">Class/Subject/Chapter</th>
								<th scope="col">Activity Created</th>
								<th scope="col">Comment</th>
								
							</tr>
						</thead>
						
						<tbody>
						    <?php $__currentLoopData = $status; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $st): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
							<tr>
							
								<th scope="row"><?php echo e($st->regionname); ?></th>
								<td><?php echo e($st->name); ?></td>
								
								<td><?php echo e($st->school_name); ?> </td>
								
								<td><?php if(!empty($st->subjectname)): ?>
								<?php echo e($st->subjectname); ?>

								<?php else: ?>
									---
								<?php endif; ?>
								</td>
								
								<td><?php echo e($st->phone); ?>

								<br>
								<?php echo e($st->email); ?></td>
								
								
									<td>
									<?php if(!empty($st->actid)): ?>
								
									<?php $__currentLoopData = $academics; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $academic): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
										<?php if($st->actid  ==  $academic->act_id ): ?>
								
											<?php echo e($academic->clsname); ?>/<?php echo e($academic->subjectname); ?>/<?php echo e($academic->chaptername); ?>

									
										
										
							    
										<?php endif; ?>
									<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
									<?php endif; ?>
								</td>
								
								
								<td>
								<?php if(!empty($st->title)): ?>
								<a href="<?php echo e(route('actconcepts', $st->actid)); ?>" target="_blank"><?php echo e($st->title); ?></a>
								<?php else: ?>
								<span style="color:red">Yet to submit</span>
								<?php endif; ?>
								</td>
								
								<td>
									<?php if(!empty($st->actid)): ?>
								
									<?php $__currentLoopData = $academics; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $academic): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
										<?php if($st->actid  ==  $academic->activity_id ): ?>
											<?php echo strip_tags("$academic->comment"); ?>
											
									
										
										
							    
										<?php endif; ?>
									<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
									<?php endif; ?>
								</td>
								
							
							</tr>
							<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
						
						</tbody>
					 </table>
					</div>
					</div>
		  </div>
		   <div class="d-flex justify-content-center"><?php echo e($status->appends(request()->input())->links()); ?></div>
	</div>
  </div>
</div>
					
					
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/status.blade.php ENDPATH**/ ?>
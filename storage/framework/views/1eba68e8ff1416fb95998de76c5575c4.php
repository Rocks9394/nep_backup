
<?php $__env->startSection('title','Status'); ?>
<?php $__env->startSection('content'); ?>
<style>
#center {
  margin-left: auto;
  margin-right: auto;
  width:80%;
  height:100%;
}
.add-act-btn-div{ margin-top:24px; }
</style>

<div class="wrapper">
	<div class="container">
   

    <div id="content">
      
      
		 <form method="get" action="<?php echo e(route('activitysummary')); ?>" id="add-activity">

                <?php echo csrf_field(); ?>

<br>
                

                    <div class="col-md-12">
                        <div class="row">
						
						
						
						<?php
									$aclasses ='<option value="">Select Class</option>';
									if(!empty($classes)){								
											foreach($classes as $cls){	
												$aclasses.= '<option value="'.$cls->id.'" ';
												if(!empty($_GET['aclass'])){
													if($cls->id == $_GET['aclass']){ $aclasses.= ' selected'; $aclsname = $cls->name; }
												} 
												$aclasses.= ' >'.$cls->name.'</option>';
											} 
									}
									
									$asubjects ='<option value="">Subject</option>';
									if(!empty($subjects)){								
										foreach($subjects as $cls){	
											$asubjects.= '<option value="'.$cls->id.'" ';
											if(!empty($_GET['subject'])){
												if($cls->id == $_GET['subject']){ $asubjects.= ' selected'; $asubjectname = $cls->name; }
											} 
											$asubjects.= ' >'.$cls->name.'</option>'; 								
										} 
									}
									
									$achapters ='<option value="">Chapter</option>';
									if(!empty($chapters)){								
										foreach($chapters as $cls){	
											$achapters.= '<option value="'.$cls->id.'" ';
											if(!empty($_GET['chapter'])){
												if($cls->id == $_GET['chapter']){ $achapters.= ' selected'; $achaptername = $cls->name; }
											} 
											$achapters.= ' >'.$cls->name.'</option>'; 								
										} 
									}
									
									
								?>
								
								
						
										<div class="col-md-3 offset-md-1">
											
											
											<select class="form-control selctopt clsopt <?php $__errorArgs = ['aclass'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" name="aclass" id="id_class0" onchange="getsubjects(0,this.value)">
												<?=$aclasses?>
											</select>
										
										</div>
										
										<div class="col-md-3">
											
											<select class="form-control selctopt" id="id_subject0" name="subject" onchange="getchapters(0,this.value)" >
												<?=$asubjects?>
											</select>
											
											
										</div>
										
										<div class="col-md-3">
											
											<select class="form-control selctopt" id="id_chapter0" name="chapter" onchange="getconcepts(0,this.value)" >
												<?=$achapters?>
											</select>	
											
										</div>
										
										<div class="col-md-2">
										 
											
											<button type="submit" name="search" value="search" class="add-act-link btn btn-md btn-primary  add-act-btn">Search</button>
											
										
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
								<th scope="col">Class</th>
								<th scope="col">Subject</th>
								<th scope="col">Chapter</th>
								<th scope="col">Concept</th>
								<th scope="col">Activity Details</th>
								<th scope="col">Activity Created By</th>
							</tr>
						</thead>
						
						<tbody>
						     <?php $__currentLoopData = $activities; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $act): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
							<tr>
							
								<th scope="row"><?php echo e($act->clsname); ?></th>
								<td><?php echo e($act->subjectname); ?></td>
								
								<td><?php echo e($act->chaptername); ?> </td>
								
								<td><?php echo e($act->chaptername); ?></td>
								
								<td>
								<?php if(!empty($act->title)): ?>
								<a href="<?php echo e(route('actconcepts', $act->act_id)); ?>" target="_blank"><?php echo e($act->title); ?></a>
								<?php else: ?>
								<span style="color:red">Yet to submit</span>
								<?php endif; ?>
								</td>
								
								<td>
								<?php if(!empty($act->user_id)): ?>
									<?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
										<?php if( $user->uid  ==  $act->user_id ): ?>
								
											<?php echo e($user->name); ?><br>
											<?php echo e($user->email); ?><br>
											<?php echo e($user->phone); ?>

									
										
										
							    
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
		   <div class="d-flex justify-content-center"><?php echo e($activities->appends(request()->input())->links()); ?></div>
		   
	</div>
  </div>
</div>
					
					
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/activitysummary.blade.php ENDPATH**/ ?>
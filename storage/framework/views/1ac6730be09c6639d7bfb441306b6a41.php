
<?php $__env->startSection('title', 'Goforfit - Update Chapter'); ?>
<?php $__env->startSection('content'); ?>
<div class="content-wrapper" id="chapter-main">
    <section class="content-header">
		<div class="container-fluid">
			<div class="row mb-2">
				<div class="col-sm-12">
					<a class="" href="<?php echo e(route('admin.chapters.index')); ?>"> <i class="fas fa-long-arrow-alt-left"></i> Back </a>     
				</div>
			</div>  
 		</div>
    </section>


    <section class="content">
		<div class="container-fluid">
        <div class="row">          
          <div class="col-md-12">           
            <div class="card card-primary">
				<div class="card-header">
					<h3 class="card-title">Update Chapter</h3>
				</div> 
				
				<form method="POST" action="<?php echo e(route('admin.chapters.update', $chapters->id)); ?>" enctype="multipart/form-data">
					<?php echo csrf_field(); ?>
                    <?php echo method_field('PATCH'); ?>
					
					<div class="card-body">
						<?php if(session('success')): ?>
							<div class="alert alert-success alert-dismissible fade show" role="alert">
								<button type="button" class="close" data-dismiss="alert" aria-label="Close">
									<span aria-hidden="true">&times;</span>
								</button>
								<?php echo e(session('success')); ?>

							</div>
						<?php endif; ?>
						
						<?php if($errors->any()): ?>
							<div class="alert alert-danger alert-dismissible fade show" role="alert">
								<button type="button" class="close" data-dismiss="alert" aria-label="Close">
									<span aria-hidden="true">&times;</span>
								</button>
									<?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
										<div><?php echo e($error); ?></div>
									<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
							</div>
					   <?php endif; ?>		
					   
						
						<div class="row">          
							<div class="col-md-6"> 
								<div class="form-group">
									<label>Class*</label>  
									<select class="form-control selctopt <?php $__errorArgs = ['class_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" name="class_id" id="id_class0" onchange="getsubjects(0,this.value)">
										<option value="">Select Class</option>
										<?php if(!empty($classes)){                
											foreach($classes as $cls){ ?>
												<option value="<?php echo e($cls->id); ?>" <?=$cls->id == $chapters->class_id ? ' selected="selected"' : '';?>><?=$cls->name;?></option>                
										<?php 	} } ?> 
									</select>
								</div>
							</div>
							
							<div class="col-md-6">
								<div class="form-group">
									<label>Subject*</label>
									<select name="subject_id" id="id_subject0" class="form-control <?php $__errorArgs = ['subject_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?> ">
									<option value="">Select Subject</option>
									<?php 
										if(!empty($subjects)){               
											foreach($subjects as $cls){  ?>
												<option value="<?php echo e($cls->id); ?>" <?=$cls->id == $chapters->subject_id ? ' selected="selected"' : '';?>  > <?=$cls->name;?></option>                
									<?php } } ?>  
									</select>
								</div>
							</div>
						</div>
						
						<div class="callout add-chapters" id="add-chapters-div">
						<div class="row">          
							<div class="col-md-12"> 
								<div class="form-group">
									<label>Chapter*</label>
									<input type="text" name="name" class="form-control <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" placeholder="Enter Chapter" value="<?php echo e($chapters->name); ?>">
								</div>
							</div>
						</div>
						
						<div class="row">          
							<div class="col-md-6">
								<div class="form-group">
									<label>Upload Image*</label>            
									<input type="file" name="image" class="form-control <?php $__errorArgs = ['image'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
									<?php if(Illuminate\Support\Str::contains( $chapters->image,'storage/app/public/uploads')): ?>
										<img src="<?php echo e($chapters->image); ?>" width="100" height="100">
									<?php elseif(!empty($chapters->image)): ?>
									  <img src="<?php echo e(asset('public/uploads').'/'.$chapters->image); ?>" alt="image" width="100" height="100">
									  <?php else: ?>
									  <img src="<?php echo e(asset('public/uploads').'/images.jpg'); ?>" alt="image" width="75"> 
									<?php endif; ?> 
								</div>
							</div>
							<div class="col-md-6"> 
								<div class="form-group">
									<label>External Video Link URL(Youtube)</label>               
									<input type="text" name="url" class="form-control" placeholder="Enter URL" value="<?php echo e($chapters->url); ?>">
								</div>
							</div>
						</div>
							
							
							<div class="row">          
							<div class="col-md-6">
								<div class="form-group">
									<label>Upload PDF*</label>            
									<input type="file" name="file" class="form-control <?php $__errorArgs = ['file'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
									<?php if(Illuminate\Support\Str::contains( $chapters->file,'storage/app/public/uploads')): ?>
										<a href="<?php echo e($chapters->file); ?>" target="_blank"><span style="color:blue;">Download PDF<span></a>
									<?php elseif(!empty($chapters->file)): ?>
									  <a href="<?php echo e(asset('public/uploads').'/'.$chapters->file); ?>"><span style="color:blue;">Download PDF<span></a>
									  <?php else: ?>
									  <img src="<?php echo e(asset('public/uploads').'/images.jpg'); ?>" alt="image" width="75"> 
									<?php endif; ?> 
								</div>
							</div>
							<div class="col-md-6"> 
								<div class="form-group">
									<label>External PDF Link(Any Source)</label>               
									<input type="text" name="link" class="form-control" placeholder="Enter PDF Link" value="<?php echo e($chapters->link); ?>">
								</div>
							</div>
						</div>
                       
						<div class="row">          
							<div class="col-md-12">
							<div class="form-group">							
								<label>Learning Outcomes*</label>
								<textarea id="learning_outcomes" class="form-control mytextarea <?php $__errorArgs = ['learning_outcomes'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" name="learning_outcomes" placeholder="Enter Learning Outcomes"><?php echo e($chapters->learning_outcomes); ?></textarea>
								</div>
							</div>
						</div>
						
						<div class="row">          
							<div class="col-md-12"> 
							<div class="form-group">							
								<label>Description*</label>
								<textarea id="description" class="form-control mytextarea <?php $__errorArgs = ['description'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" name="description" placeholder="Description"><?php echo e($chapters->description); ?></textarea>
							</div>
							</div>
						</div>
					  
						  
			
				       
						<div class="row">          
							<div class="col-md-6">
							<div class="form-group">
								<label>Chapter Order*</label>
								<select name="order" id="order" class="form-control <?php $__errorArgs = ['order'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" style="width:120px !important;">
								<option value="">Select</option>
									<?php for($i=1;$i<=20;$i++){ ?>
										<option value="<?=$i?>" <?=($chapters->order==$i ? 'selected="selected"' : '' )?> ><?=$i?></option>
									<?php } ?>
								</select>
							</div> 
							</div>
						  
						  <div class="col-md-6">
							<div class="form-group">
								<label>Status </label><br>
								<div class="form-check form-check-radio form-check-inline">
									<label class="form-check-label">
										<input class="form-check-input" type="radio" name="status" id="inlineRadio1" value="1"  <?=$chapters->status=="1" ? "checked" : "" ?> >Active
										<span class="circle">
											<span class="check"></span>
										</span>
									</label>
								</div>
								<div class="form-check form-check-radio form-check-inline">
									<label class="form-check-label">
									<input class="form-check-input" type="radio" name="status" id="inlineRadio2" value="0" <?=$chapters->status=="0" ? "checked" : "" ?> > Inactive
									<span class="circle">
										<span class="check"></span>
									</span>
								  </label>
								</div>  
							</div>	
						  </div>
							
							
                        </div>
						
						</div>
					</div>
					
					<div class="card-footer">
					  <button type="submit" class="btn btn-sm btn-primary">Submit</button>
					</div>
					
				</form>
            </div>
          </div>
        </div>
		</div>
    </section>


	<script>
        
    </script>
	<style>
	.ck-editor__editable {
		min-height: 150px;
	}
	</style>

</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/admin/chapters/edit.blade.php ENDPATH**/ ?>
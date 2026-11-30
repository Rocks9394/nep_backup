
<?php $__env->startSection('title', 'Goforfit - Add Subject'); ?>
<?php $__env->startSection('content'); ?>
<div class="content-wrapper" id="subject-main">
    <section class="content-header">
		<div class="container-fluid">
			<div class="row mb-2">
				<div class="col-sm-12">
					<a class="" href="<?php echo e(route('admin.subjects.index')); ?>"> <i class="fas fa-long-arrow-alt-left"></i> Back </a>     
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
					<h3 class="card-title">Add Subject</h3>
				</div> 
				
				<form method="POST" action="<?php echo e(route('admin.subjects.store')); ?>" enctype="multipart/form-data">
					<?php echo csrf_field(); ?>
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
							<div class="col-md-12">
								<div class="form-group">                  
								  <label for="exampleInputEmail1">Subject</label>
								  <input type="text" name="name" class="form-control" id="name" placeholder="Enter Subject" value="<?php echo e(old('name')); ?>">
								</div>               
							</div>
						</div>
						
						<div class="form-check form-check-radio form-check-inline">
							<label class="form-check-label">
								<input class="form-check-input" checked="checked" type="radio" name="status" id="inlineRadio1" value="1">Active
								<span class="circle">
									<span class="check"></span>
								</span>
							</label>
						</div>
						<div class="form-check form-check-radio form-check-inline">
							<label class="form-check-label">
							<input class="form-check-input" type="radio" name="status" id="inlineRadio2" value="0"> Inactive
							<span class="circle">
								<span class="check"></span>
							</span>
						  </label>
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

</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/admin/subjects/create.blade.php ENDPATH**/ ?>

<?php $__env->startSection('title', 'Goforfit - Update Class'); ?>
<?php $__env->startSection('content'); ?>
<div class="content-wrapper" id="class-main">  
    <section class="content-header">
      <div class="container-fluid">
		<div class="row mb-2">
			<div class="col-sm-12">       
				<a class="" href="<?php echo e(route('admin.classes.index')); ?>"> <i class="fas fa-long-arrow-alt-left"></i> Back </a>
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
                <h3 class="card-title">Update Class</h3>
              </div>             
              <form method="POST" action="<?php echo e(route('admin.classes.update', $class->id)); ?>" enctype="multipart/form-data">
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
							  <label for="exampleInputEmail1">Class</label>
							  <input type="text" name="name" class="form-control" id="name" value="<?php echo e($class->name); ?>" placeholder="Enter Class">
							</div>               
						  </div>
						  
						 
						</div>                         
							
                         <div class="form-check form-check-radio form-check-inline">
                              <label class="form-check-label">
                              <input class="form-check-input" checked="checked" type="radio" name="status" id="inlineRadio1" value="1" <?=$class->status=="1" ? "checked" : "" ?>>Active
                              <span class="circle">
                                <span class="check"></span>
                              </span>
                              </label>
                            </div>
                            <div class="form-check form-check-radio form-check-inline">
                              <label class="form-check-label">
                              <input class="form-check-input" type="radio" name="status" id="inlineRadio2" value="0" <?=$class->status=="0" ? "checked" : "" ?>> Inactive
                              <span class="circle">
                                <span class="check"></span>
                              </span>
                              </label>
                            </div>      
                        </div>
                <!-- /.card-body -->
                <div class="card-footer">
                  <button type="submit" class="btn btn-sm btn-primary"><?=!empty($class->id) ? "Update" : "Insert" ?></button>
                </div>
              </form>
            </div>
          </div>
        </div>
        <!-- /.row -->
      </div><!-- /.container-fluid -->
    </section>
    
    <!-- /.content -->
  </div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/admin/classes/edit.blade.php ENDPATH**/ ?>

<?php $__env->startSection('title', 'Goforfit - Edit Skill'); ?>

<?php $__env->startSection('content'); ?>

<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
				<div class="col-sm-12">
					<a class="" href="<?php echo e(route('admin.skills.index')); ?>"> <i class="fas fa-long-arrow-alt-left"></i> Back </a>     
				</div>
			</div>   
        </div>
     
    </section>

	
	<section class="content">
      <div class="container-fluid">
        <div class="row">
          
          <div class="col-md-12">
            <!-- general form elements -->
            <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Update Skill Area</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
			  
              <form method="POST" action="<?php echo e(route('admin.skills.update',$skill->id)); ?>" >
			 
			          <?php echo csrf_field(); ?>
					      <?php echo method_field('PATCH'); ?>
                <div class="card-body">


                <?php if(session('status')): ?>
                            <div class="alert alert-success">
                                <?php echo e(session('msg')); ?>

                            </div>
                <?php endif; ?>


                <?php if($errors->any()): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                          <span aria-hidden="true">&times;</span>
                        </button>
                        <ul>
                            <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>

                        
                        
                    </div>
                <?php endif; ?>

					
                 
				        
                     <div class="form-group">                  
							  <label for="exampleInputEmail1">skill area</label>
							  <input type="text" name="name" class="form-control" id="name" value="<?php echo e($skill->name); ?>" placeholder="Enter Subject">
					</div>
                   
                
                </div>
                
				 </div>
				 
				 <div class="col-md-12">
							<div class="form-group">                  
							  <label for="exampleInputEmail1">Classes</label>							
								<?php if(!empty($classes)): ?> 
								 <select class="form-control multicls" id="class" name="class[]" multiple="multiple">
									<?php $__currentLoopData = $classes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cls): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
									 <option value="<?php echo e($cls->id); ?>" <?php echo (in_array($cls->id, $clsskill) ? 'selected="selected"' : '');?>><?php echo e($cls->name); ?></option>
									<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
								 </select>
								<?php endif; ?>
								<p style="color:blue;">Note:You can add multiple classes by pressing CTRL key</p>
							</div>
				</div>
				 
				 
               
				 
				  
                </div>
               
              </div>
               
			
                <div class="card-footer">
                  <button type="submit" class="btn btn-primary btn-sm">Submit</button>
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
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/admin/skills/edit.blade.php ENDPATH**/ ?>
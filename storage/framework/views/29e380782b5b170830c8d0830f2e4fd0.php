
<?php $__env->startSection('title', 'Create Sport-skill - Goforfit'); ?>

<?php $__env->startSection('content'); ?>
<style>
	label:not(.form-check-label):not(.custom-file-label) {
    font-weight: 700 !important;
}
 input.larger {
        transform: scale(1);
        margin: 6px; 
      }
</style>
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          
          </div>
		 <div class="row mb-2">  
          <div class="col-sm-6">
           
          </div>
        </div>
      </div><!-- /.container-fluid -->
    </section>

    <!-- Main content -->
    
	<section class="content">
      <div class="container-fluid">
        <div class="row">
          
          <div class="col-md-12">
            <!-- general form elements -->
			 
            <div class="card bg-secondary text-white">
              <div class="card-header">
                <h3 class="card-title">Add Class</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method="POST" action="<?php echo e(route('admin.sportskills.store')); ?>" >
			          <?php echo csrf_field(); ?>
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
                   
                    <label for="exampleInputEmail1">Class</label>
                     <select class="form-control" id="class" name="class" >
					
                      <?php $__currentLoopData = $classes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $class): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      
                     
                      <option value="<?php echo e($class->id); ?>"><?php echo e($class->name); ?></option>
                      
                      
                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        
                    </select>
                   
                
						</div>
                
				</div>
				 </div>
                <!-- /.card-body -->
				<div class="card bg-secondary text-white">
				<div class="card-header">
                <h3 class="card-title">Add Sports</h3>
				</div>
					<div class="card-body">


               

                 
				        <div class="form-group">
                   
                    <label for="exampleInputEmail1" class="checkbox-inline">Sport</label>
					<?php $__currentLoopData = $sports; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sport): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <input type="checkbox" name="sport[]" class="larger" id="sport" value="<?php echo e($sport->id); ?>"><?php echo e($sport->name); ?>

					<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                   
                
						</div>
                
					</div>
				</div>
				
				<div class="card bg-secondary text-white">
				<div class="card-header">
                <h3 class="card-title">Add Skills</h3>
				</div>
					<div class="card-body">


               

                 
				        <div class="form-group">
                   
                    <label for="exampleInputEmail1" class="checkbox-inline" >Skills</label>
					<?php $__currentLoopData = $skills; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $skill): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
					
                    <input type="checkbox" name="skill[]" class="larger" id="sport" value="<?php echo e($skill->id); ?>"><?php echo e($skill->name); ?>

                   
					<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
						</div>
                
					</div>
				</div>

                <div class="card-footer">
                  <button type="submit" class="btn btn-primary btn-sm">Submit</button>
                </div>
              </form>
           
           
            

          </div>
          
        </div>
        <!-- /.row -->
      </div><!-- /.container-fluid -->
    </section>
	
    <!-- /.content -->
  </div>


<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/admin/sportskills/create.blade.php ENDPATH**/ ?>
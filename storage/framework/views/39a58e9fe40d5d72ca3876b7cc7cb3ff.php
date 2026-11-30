
<?php $__env->startSection('title', 'upload - Goforfit'); ?>

<?php $__env->startSection('content'); ?>
<style>
.mb-3{ margin-bottom: 0 !important; margin-right: 10px; }
.btn-sm{ padding: .375rem .75rem; }
.rtside{ float:right; }
</style>
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          
          <div class="col-sm-6">
           
          </div>
        </div>
      </div><!-- /.container-fluid -->
    </section>
	
    <!-- Main content -->
    <section class="content">

      <!-- Default box -->
      <div class="card">
        <div class="card-header">
		<h3 class="card-title">Import School</h3>
        </div>
		<div class="card-body">
					<?php if(session('status')): ?>
                        <div class="alert alert-success">
                            <?php echo e(session('status')); ?>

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
            <form action="<?php echo e(route('admin.schoolimport')); ?>" method="POST" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
				<div class="col-md-6">
											<div class="form-group">
											<label>Chain Options</label>
											<select id="chainopts" name="chainopts" aria-required="true" 
											class="form-control <?php $__errorArgs = ['chainopts'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('chainopts')); ?>">
											<option value="">Select Chain</option>
											<?php $__currentLoopData = $chainopts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $chain): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
											<option value="<?php echo e($chain->id); ?>"><?php echo e($chain->chainname); ?></option>                              
											<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
											</select>
											<?php echo $errors->first("chainopts", "<span class='text-danger'>:message</span>"); ?>

											</div>
										
									</div>
				<div class="col-md-6">
					<div class="form-group">
                <input type="file" name="file" class="form-control">
                <br>
				</div>
				</div>
                <button class="btn btn-success">Import Bulk Data</button>
                
            </form>
			<P style="color:blue;">Please download the excel format to upload school details accordingly<a href=" <?php echo e(asset('resources/images/school.xlsx')); ?>" target="_blank">
		<button class="btn btn-primary">Download</button></a>  </P>     
		</div>
         
        <!-- /.card-body -->
      </div>
      <!-- /.card -->

    </section>
    <!-- /.content -->
	
  </div>


<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/admin/schools/upload.blade.php ENDPATH**/ ?>
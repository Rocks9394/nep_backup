<?php $__env->startSection('title', 'Goforfit Admin-All tags Class'); ?>
<?php $__env->startSection('content'); ?>
<style>
.mb-3{ margin-bottom: 0 !important; margin-right: 10px; }
.btn-sm{ padding: .375rem .75rem; }
.rtside{ float:right; }
</style>
<div class="content-wrapper">
  <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-12">
            <a class="" href=""> <i class="fas fa-long-arrow-alt-left"></i> Back </a>     
           
          </div>
    </div>  
      
    <div class="row mb-2">  
          <div class="col-sm-12">
            <ol class="breadcrumb float-sm-right">
                <div class="pull-right">
                    
                </div>              
            </ol>
          </div>
      
          <div class="col-sm-12">
            <ol class="breadcrumb float-sm-left">               
              <li class="breadcrumb-item"><a href="<?php echo e(route('admin.dashboard')); ?>">Home</a></li>
             
            </ol>
          </div>      
        </div>
      </div><!-- /.container-fluid -->
    </section>
 
    <section class="content">
      <div class="container-fluid">
        <div class="row">          
          <div class="col-md-12">          
            <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Import Chapter</h3>
              </div>
              
              <form action="chapimport" method="POST" enctype="multipart/form-data">
                 <?php echo csrf_field(); ?>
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
unset($__errorArgs, $__bag); ?>" required  name="class_id" id="id_class0" onchange="getsubjects(0,this.value)">
											<option value="">Select Class</option>
											<?php if(!empty($classes)){                
												foreach($classes as $cls){ ?>
													<option value="<?php echo e($cls->id); ?>" <?php echo e(old('class_id')==$cls->id ? 'selected':''); ?>><?=$cls->name;?></option>                
											<?php 	} } ?> 
										</select>
									</div>
								</div>
								
								<div class="col-md-6">
									<div class="form-group">
										<label>Subject*</label>
										<select name="subject_id" id="id_subject0" required class="form-control <?php $__errorArgs = ['subject_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?> " onchange="getchapters(0,this.value)">
										<option value="">Select Subject</option>
										<?php 
											if(!empty($subjects)){               
												foreach($subjects as $cls){  ?>
													<option value="<?php echo e($cls->id); ?>" <?php echo e(old('subject_id')==$cls->id ? 'selected' : ''); ?> > <?=$cls->name;?></option>                
										<?php } } ?>  
										</select>
									</div>
								</div>
							   <div class="col-md-6">
									<div class="form-group">
									  <input type="file" name="file" required class="form-control" accept=".xlsx, .xls, .csv"/>
							        </div>
								</div>
							</div>
                        </div>
                    <div class="card-footer">
                      <button class="btn btn-primary btn-sm">Import Chapter</button> 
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
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/admin/activitiesupload/chapter.blade.php ENDPATH**/ ?>
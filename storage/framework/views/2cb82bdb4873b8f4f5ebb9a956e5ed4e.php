
<?php $__env->startSection('title', 'School - Goforfit'); ?>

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
			<div class="row">
				<div class="col-12">
					<h1 class="act-header">Schools</h1>					
					 <a href="<?php echo e(route('admin.schools.create')); ?>" class="create-btn"> <input type="submit" value="Add" class="btn btn-sm btn-success "></a>
				</div>
			</div>
		</div>
    </section>
	
    <!-- Main content -->
    <section class="content">
		<div class="container-fluid">
			<div class="row">
			<div class="col-md-12">
			<div class="card">
			
				<div class="card-header filter-head">  
					<div class="row">
						<div class="col-md-12">					
							<form class="form-inline fltr-row " type="get" action="<?php echo e(route('admin.schools.index')); ?>">				
								
								

							   <?php if(!empty($_GET['name'])){ $name = $_GET['name'];}else{ $name='';  } ?> 
								
								<div class="fltr-srch form-group">                	 
										<input type="search" name="name" value="<?=$name?>" id="name" class="form-control  fltr-txt-bx <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"  placeholder="Search School" width="180px">
										
										<button type="submit" class="btn btn-primary btn-sm" name="search" value="search"><i class="fa fa-search" aria-hidden="true"></i></button>
								</div>
									
							</form>
						</div>
					</div>
				</div>
		
          <div class="row"> 
					<div class="col-12 div-count">
						<div class="fltr-count">Schools: <span class="no-counts"><?php echo e($count); ?><span></div>
					</div>
				</div>
		  
		 
		
        <div class="card-body table-responsive p-0">
         <table class="table table-striped projects table-grid grid-5">
              <thead>
                  <tr class="thead-dark">
                    <th scope="col">#</th>
                    <th scope="col">School Name/Chain/Board</th>
					 <th scope="col">Principal Details</th>
					 <th scope="col">Address Details</th>
                   
                    <th scope="col">Action</th>
                  </tr>
              </thead>
              <tbody>
              <?php $i=0; ?>
                <?php $__currentLoopData = $schools; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $school): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <tr>
                    <th scope="row"><?php echo e(++$i); ?></th>
                    <td>
					<?php echo e($school->school_name); ?><br>
					<?php echo e($school->region); ?> <br>
					<?php echo e($school->board); ?><br>
					<?php echo e($school->chain); ?>        
                    </td>
					<td>
					<?php echo e($school->school_principal); ?><br>
						<?php echo e($school->principal_phone); ?><br>
							<?php echo e($school->school_email); ?>

					 </td>
					 <td>
					 <?php echo e($school->state); ?><br>
						 <?php echo e($school->district); ?><br>
						 <?php echo e($school->address); ?><br>
							 <?php echo e($school->pincode); ?>

					 </td>
                     
                              
                   
                       
                   <td>  
           <a class="btn btn-info btn-xs edit-btn" href="<?php echo e(route('admin.schools.edit',$school->id)); ?>"> <i class="fas fa-pencil-alt"></i></a>
           
            <form action="<?php echo e(route('admin.schools.destroy',$school->id)); ?>" method="POST">
              <?php echo csrf_field(); ?>
              <?php echo method_field('DELETE'); ?>
             <button  class="btn btn-danger btn-xs delete-btn"  type="submit" onclick="return confirm('Do you want to delete ?')"><i class="fa fa-trash" aria-hidden="true"></i>&nbsp;</button>
             </form> </td>
                 
				  
				     
                  </tr>
				  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </tbody>
          </table>

        <div class="d-flex justify-content-center">
      
        <?php echo e($schools->links()); ?>

       
        </div>    
        <!-- /.card-body -->
      </div>
      <!-- /.card -->

    </section>
    <!-- /.content -->
	
  </div>


<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/admin/schools/index.blade.php ENDPATH**/ ?>
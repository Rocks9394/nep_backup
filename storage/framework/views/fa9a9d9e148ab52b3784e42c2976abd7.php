
<?php $__env->startSection('title', 'Goforfit Admin-All concepts Activity'); ?>
<?php $__env->startSection('content'); ?>
<style>
.mb-3{ margin-bottom: 0 !important; margin-right: 10px; }
.btn-sm{ padding: .375rem .75rem; }
.rtside{ float:right; }
.w-5, h-5{
	display:none !important;
}
</style>
<div class="content-wrapper">
        
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1><?php echo e($title); ?></h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="<?php echo e(route('admin.dashboard')); ?>">Home</a></li>
              <li class="breadcrumb-item active"aria-current="page"><?php echo e($title); ?></li>
            </ol>
          </div>
        </div>
      </div><!-- /.container-fluid -->
    </section>
    <?php if($message = Session::get('success')): ?>
        <div class="alert alert-success">
            <p><?php echo e($message); ?></p>
        </div>
    <?php endif; ?>

    <!-- Main content -->
    <section class="content">
     <div class="container-fluid">
        <div class="row">
          <div class="col-md-12">
      <div class="card">
        <div class="card-header">
        <div class="row">
        <div class="col-md-2">
         <a href="<?php echo e(route('admin.bulkconcepts.create')); ?>"> <input type="submit" value="Create New <?php echo e($title); ?>" class="btn btn-sm btn-success float-left"> </a>
          <br>
        </div>
        <div class="col-md-10">
        
          </div> 
          </div>
        </div>       
        <div class="card-body table-responsive p-0">              
          <table class="table table-striped projects">
              <thead>
                  <tr class="thead-dark">
                    <th scope="col">#</th>
                    <th scope="col">Class</th>
                    <th scope="col">Subject</th>
                    <th scope="col">Chapter</th>
                    <th scope="col">Concept</th>
                    <th scope="col">Image</th>
                    <th scope="col">Status</th>
                    <th scope="col">Action</th>
                    <th></th>
                  </tr>
              </thead>
              <tbody>
                <?php $i=0; ?>
               <?php $__currentLoopData = $concepts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cls): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?> 
                  <tr>
					 <th scope="row"><?php echo e(++$i); ?></th>                    
					 <td style="width:200px;">
					  <?php $__currentLoopData = $classes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cl): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
						<?php if($cl->id == $cls->class_id): ?>
						<?php echo e($cl->name); ?>

						<?php endif; ?>
					   <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></td>  
						<td style="width:200px;"><?php echo e($cls->sbj); ?></td>                    
						<td style="width:200px;"><?php echo e($cls->chp); ?></td>                    
						<td style="width:200px;"><?php echo e($cls->con); ?></td>  
						<td>
						<?php if(!empty($cls->img)): ?>
					     <img src="<?php echo e(asset('public/uploads').'/'.$cls->img); ?>" width="100" height="100">
						<?php else: ?>
					     <img src="<?php echo e(asset('public/uploads').'/images.jpg'); ?>" width="75" height="75">
					   <?php endif; ?>               
					   </td> 
					 <td><?=(!empty($cls->status)&& $cls->status==1 ? 'Active' : 'In Active');?></td>
					 <td class="form-check form-check-radio form-check-inline">
					  <a style="display: inline !important;" class="btn btn-info btn-xs" href="<?php echo e(route('admin.bulkconcepts.edit',$cls->id)); ?>"> <i class="fas fa-pencil-alt"></i></a>
					   &nbsp;&nbsp;
					  <form action="<?php echo e(route('admin.bulkconcepts.destroy',$cls->id)); ?>" method="POST">
						  <?php echo csrf_field(); ?>
						  <?php echo method_field('DELETE'); ?>
					   <button  style="display: inline !important;"class="btn btn-danger btn-xs" type="submit"><i class="fa fa-trash" aria-hidden="true" onclick="return confirm('Do you want to delete ?')"></i></button>
					 </form>
					</td>  
                   <td></td>  
                </tr>
               <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </tbody>
            </table>
		   <div class="d-flex justify-content-center">
           <?php echo e($concepts->links()); ?>

         </div>
         </div>
      </div>
        </div>
      </div>
      </div>
    </section>
    
  </div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/admin/bulkconcepts/index.blade.php ENDPATH**/ ?>
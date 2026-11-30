
<?php $__env->startSection('title', 'Class-Skills - Goforfit'); ?>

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
		
          <div class="card-tools">
			  <a href="<?php echo e(route('admin.clsskill')); ?>"> <input type="submit" value="Add New Class-Skill" class="btn btn-success float-right"> </a>
          </div>
		  
		  
        </div>
		
        <div class="card-body table-responsive p-0">
         <table class="table table-striped projects">
              <thead>
                  <tr class="thead-dark">
                    <th scope="col">#</th>
                    <th scope="col">Skill Area</th>
                   
                    <th scope="col">Class</th>
                  </tr>
              </thead>
              <tbody>
              <?php $i=0; ?>
                 <?php $__currentLoopData = $skills; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $skill): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <tr>
                    <th scope="row"><?php echo e(++$i); ?></th>
                    <td>
                        
                      <?php echo e($skill->name); ?>

                              
                      </td>
                       
                     <td style="width:120px;display:inline-flex !important;">  
            &nbsp;<a style="display: inline !important;" class="btn btn-info btn-xs" href="<?php echo e(route('admin.skills.edit',$skill->id)); ?>"> <i class="fas fa-pencil-alt"></i></a>
            &nbsp;&nbsp;
            <form action="<?php echo e(route('admin.skills.destroy',$skill->id)); ?>" method="POST">
              <?php echo csrf_field(); ?>
              <?php echo method_field('DELETE'); ?>
             <button  style="display: inline !important;" class="btn btn-danger btn-xs" type="submit" onclick="return confirm('Do you want to delete ?')"><i class="fa fa-trash" aria-hidden="true"></i>&nbsp;</button>
             </form> </td>        
                      
                  </tr>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
 
              </tbody>
          </table>

        <div class="d-flex justify-content-center">
       
        </div>    
        <!-- /.card-body -->
      </div>
      <!-- /.card -->

    </section>
    <!-- /.content -->
	
  </div>


<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/admin/skills/clsskill-index.blade.php ENDPATH**/ ?>
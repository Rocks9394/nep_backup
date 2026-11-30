
<?php $__env->startSection('title', 'User - Goforfit'); ?>

<?php $__env->startSection('content'); ?>

<div class="content-wrapper" id="class-main">
    <!-- Content Header (Page header) -->
  <section class="content-header">
		<div class="container-fluid">
			<div class="row">
				<div class="col-md-2">
					<h1 class="act-header">All Users</h1>					
					 <a href="<?php echo e(route('admin.users.create')); ?>" class="create-btn"> <input type="submit" value="Add" class="btn btn-sm btn-success "></a>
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
							<form class="form-inline fltr-row " type="get" action="<?php echo e(route('admin.users.index')); ?>">				
								
								

							   <?php if(!empty($_GET['name'])){ $name = $_GET['name'];}else{ $name='';  } ?> 
								
								<div class="fltr-srch form-group">                	 
										<input type="search" name="name" value="<?=$name?>" id="name" class="form-control  fltr-txt-bx <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"  placeholder="Search User" width="180px">
										
										<button type="submit" class="btn btn-primary btn-sm" name="search" value="search"><i class="fa fa-search" aria-hidden="true"></i></button>
								</div>
									
							</form>
						</div>
					</div>
				</div>
				
				<div class="row"> 
					<div class="col-12 div-count">
						<div class="fltr-count">Users: <span class="no-counts"><?php echo e($count); ?><span></div>
					</div>
				</div>
        <div class="card-body table-responsive p-0 user-info">
					<table class="table table-striped projects table-grid grid-6">
              <thead>
                  <tr class="thead-dark">
                      <th>
                          #
                      </th>
                      <th>
                          Name
                      </th>
                      
                      <th class="text-left">
                          Email
                      </th>
					  <th>
                         Phone
                      </th>
                      
                      <th class="text-left">
                          State/District
                      </th>
					  
					  <th class ="text-right">
                          Action
                      </th>
					  
                      
                  </tr>
              </thead>
              <tbody>
              <?php $i=0; ?>
                 
				<?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
				<?php if(!empty($user)): ?>
                  <tr>
                      <td>
                          <?php echo e(++$i); ?>

                      </td>
                      <td>
					  <?php echo e($user->name); ?>

                      </td>
					  <td>
                        <?php echo e($user->email); ?> 
                      </td>
					   <td>
                          <?php echo e($user->phone); ?>  
                      </td>
					  <td>
                          <?php echo e($user->state); ?> /  <?php echo e($user->district); ?> 
                      </td>
                      
                      
                      <td>
                          
                          <a class="btn btn-info btn-xs edit-btn" title="Update" href="<?php echo e(route('admin.users.edit', $user->id)); ?>"><i class="fas fa-pencil-alt"></i></a>
                              
                           
						  
						 
                          <form action="<?php echo e(route('admin.users.destroy', $user->id)); ?>" method="post">
							<?php echo csrf_field(); ?>
							<?php echo method_field('DELETE'); ?>
						 <button  class="btn btn-danger btn-xs delete-btn" type="submit" title="Delete" onclick="return confirm('Do you want to delete ?')" ><i class="fa fa-trash" aria-hidden="true" ></i></button>
						</form>
						
                      </td>
					 
                  </tr>
                  <?php endif; ?>
				<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  
                  
              </tbody>
          </table>
		  <div class="d-flex justify-content-center"><?php echo e($users->appends(request()->input())->links()); ?></div>
        </div>
        <!-- /.card-body -->
      </div>
      <!-- /.card -->

    </section>
    <!-- /.content -->
  </div>

       <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script type="text/javascript">
function getroleChange(userid,roleid)
{
	
	$('select').on('change', function (e) {
	
    var optionSelected = $("option:selected", this);
    var role_id = this.value;
	var uid = userid;
    $.ajax({
            url: "<?php echo e(route('admin.userrole')); ?>",
            type: "post",
            data: { "id":role_id,"userid":uid,"_token": "<?php echo e(csrf_token()); ?>"} ,
            success: function (response) {
               console.log(response);
              return false;
            },
        });
});
	
	
}

/*





    $('.role').change(function(){
		alert('test');
        var role_id = this.val();
		console.log(role_id);
       $.ajax({
            url: "<?php echo e(route('admin.userrole')); ?>",
            type: "post",
            data: { "id":role_id,"_token": "<?php echo e(csrf_token()); ?>"} ,
            success: function (response) {
               console.log(response);
              return false;
            },
        });
    });
	*/
	</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/admin/users/index.blade.php ENDPATH**/ ?>
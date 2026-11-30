
<?php $__env->startSection('title', 'Edit School - Goforfit'); ?>

<?php $__env->startSection('content'); ?>

<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          
          </div>
		 <div class="row mb-2">  
          <div class="col-sm-6">
           <a class="" href="<?php echo e(route('admin.schools.index')); ?>"> <i class="fas fa-long-arrow-alt-left"></i> Back </a>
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
            <div class="card card-primary">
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
              <div class="card-header">
                <h3 class="card-title">Edit School</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method="POST" action="<?php echo e(route('admin.schools.update',$school->id)); ?>" >
			          <?php echo csrf_field(); ?>
					  <?php echo method_field('PATCH'); ?>
                <div class="card-body">					   
					   <div class="row">


                


									<div class="col-md-6">
										
											<div class="form-group">
											<label>School Name</label>
											<input id="" name="schoolname" type="text" placeholder="School Name"
                                             class="form-control <?php $__errorArgs = ['schoolname'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e($school->school_name); ?>">
											<?php echo $errors->first("schoolname", "<span class='text-danger'>:message</span>"); ?>

											</div>
										
									</div>
									
									<div class="col-md-6">
											<div class="form-group">
											<label>Principal Name</label>
											<input id="" name="principalname" type="text" placeholder="principal Name"
                                            class="form-control <?php $__errorArgs = ['principalname'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e($school->school_principal); ?>">
											<?php echo $errors->first("principalname", "<span class='text-danger'>:message</span>"); ?>

											</div>
										
									</div>
									
									<div class="col-md-6">
											<div class="form-group">
											<label>School EmailId</label>
											<input id="" name="email" type="text" placeholder="School Email"
                                            class="form-control <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e($school->school_email); ?>">
											<?php echo $errors->first("email", "<span class='text-danger'>:message</span>"); ?>

											</div>
										
									</div>
									
									<div class="col-md-6">
											<div class="form-group">
											<label>School Principal Phone</label>
											<input id="" name="phone" type="text" placeholder="School Principal Phone"
                                            class="form-control <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e($school->principal_phone); ?>">
											<?php echo $errors->first("phone", "<span class='text-danger'>:message</span>"); ?>

											</div>
										
									</div>
									
									
									<div class="col-md-6">
											<div class="form-group">
											<label>State</label>
											<select id="state" name="state" aria-required="true" 
											class="form-control <?php $__errorArgs = ['state'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('state')); ?>">
											<?php
										foreach($states as $st){
                               
											if(strtolower(trim($st->name)) == strtolower(trim($school->state)))
											{
											$ksel= 'selected';
 
											} else {
											$ksel = '';
                                  
											} 
											?>  
                                

										<option value="<?php echo e($st->id); ?>" <?=$ksel?>><?php echo e($st->name); ?></option>                              
										<?php } ?>
											</select>
											<?php echo $errors->first("state", "<span class='text-danger'>:message</span>"); ?>

											</div>
										
									</div>
									
									<div class="col-md-6">
											<div class="form-group">
											<label>District</label>
											<select id="district" name="district" aria-required="true" 
											class="form-control <?php $__errorArgs = ['district'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('district')); ?>">
											 <?php
												foreach($districts as $dst){
                                
                                
												if(strtolower(trim($dst->name)) == strtolower(trim($school->district)))
													{
													$sel= 'selected';
                                
                                 
													} else {
													$sel = '';
                                  
													} 
											?>  
                                 
											<option value="<?php echo e($dst->id); ?>" <?=$sel?>><?php echo e($dst->name); ?></option>                              
											<?php  } ?>
											</select>
											<?php echo $errors->first("district", "<span class='text-danger'>:message</span>"); ?>

											</div>
										
									</div>
									
									<div class="col-md-6">
											<div class="form-group">
											<label>City</label>
											<input id="" name="city" type="text" placeholder="City"
                                            class="form-control <?php $__errorArgs = ['city'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e($school->city); ?>">
											<?php echo $errors->first("City", "<span class='text-danger'>:message</span>"); ?>

											</div>
										
									</div>
									
									<div class="col-md-6">
											<div class="form-group">
											<label>pincode</label>
											<input id="" name="pincode" type="text" placeholder="pincode"
                                            class="form-control <?php $__errorArgs = ['pincode'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e($school->pincode); ?>">
											<?php echo $errors->first("pincode", "<span class='text-danger'>:message</span>"); ?>

											</div>
										
									</div>
									
									<div class="col-md-6">
											<div class="form-group">
											<label>Address</label>
											<input id="" name="address" type="text" placeholder="Address"
                                            class="form-control <?php $__errorArgs = ['address'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e($school->address); ?>">
											<?php echo $errors->first("address", "<span class='text-danger'>:message</span>"); ?>

											</div>
										
									</div>
									
									<div class="col-md-6">
											<div class="form-group">
											<label>Region</label>
											<select id="region" name="region" aria-required="true" 
											class="form-control <?php $__errorArgs = ['region'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('region')); ?>">
											 <?php
												foreach($regions as $region){
                                
                                
												if(strtolower(trim($region->name)) == strtolower(trim($school->region)))
													{
													$sel= 'selected';
                                
                                 
													} else {
													$sel = '';
                                  
													} 
											?>  
                                 
											<option value="<?php echo e($region->id); ?>" <?=$sel?>><?php echo e($region->name); ?></option>                              
											<?php  } ?>
											</select>
											
											<?php echo $errors->first("region", "<span class='text-danger'>:message</span>"); ?>

											</div>
										
									</div>
									
									<div class="col-md-6">
											<div class="form-group">
											<label>Zone Name</label>
											<input id="" name="zonename" type="text" placeholder="zonename"
                                            class="form-control <?php $__errorArgs = ['zonename'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value=" <?php echo e($school->zonename); ?>">
											<?php echo $errors->first("zonename", "<span class='text-danger'>:message</span>"); ?>

											</div>
										
									</div>
									
									<div class="col-md-6">
											<div class="form-group">
											<label>Board</label>
											<select id="board" name="board" aria-required="true"
											class="form-control <?php $__errorArgs = ['board'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" value="<?php echo e(old('board')); ?>">
											<option value="">Select Board</option>
											<?php
										foreach($boards as $board){
                                
                                
										if(strtolower(trim($board->boardname)) == strtolower(trim($school->board)))
											{
												$sel= 'selected';
                                
                                 
											} else {
											$sel = '';
                                  
													} 
											?>  
                                 
                                <option value="<?php echo e($board->id); ?>" <?=$sel?>><?php echo e($board->boardname); ?></option>                              
                              <?php  } ?>
											</select>
											<?php echo $errors->first("board", "<span class='text-danger'>:message</span>"); ?>

											</div>
										
									</div>
									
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
                                           <?php
										foreach($chainopts as $chainopt){
                                
                                
										if(strtolower(trim($chainopt->chainname)) == strtolower(trim($school->chain)))
											{
												$sel= 'selected';
                                
                                 
											} else {
											$sel = '';
                                  
													} 
											?>  
                                 
                                <option value="<?php echo e($chainopt->id); ?>" <?=$sel?>><?php echo e($chainopt->chainname); ?></option>                              
                              <?php  } ?>
											</select>
											<?php echo $errors->first("chainopts", "<span class='text-danger'>:message</span>"); ?>

											</div>
										
									</div>
                
                <!-- /.card-body -->

                <div class="card-footer">
                  <button type="submit" class="btn btn-primary btn-sm">Submit</button>
                </div>
				
				</div>
                
			</div>
              </form>
            </div>
           
            

          </div>
          
        </div>
        <!-- /.row -->
      </div>
	  </div>
    </section>
	
    <!-- /.content -->
  </div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script type="text/javascript">
    $('#state').change(function(){
        state_id = $('#state').val();
        $.ajax({
            url: "<?php echo e(route('admin.school-district')); ?>",
            type: "post",
            data: { "id":state_id,"_token": "<?php echo e(csrf_token()); ?>"} ,
            success: function (response) {
               console.log(response);
               $('#district').html(response);
            },
        });
    });
	</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/admin/schools/edit.blade.php ENDPATH**/ ?>
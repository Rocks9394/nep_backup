
<?php $__env->startSection('title', 'Sports/Skills - Goforfit'); ?>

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
           <a class="" href="<?php echo e(route('admin.sports.index')); ?>"> <i class="fas fa-long-arrow-alt-left"></i> Back </a>     
          </div>
        </div>
      </div><!-- /.container-fluid -->
    </section>
	
    
	 <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        <!-- SELECT2 EXAMPLE -->
        <div class="card card-primary">
          <div class="card-header">
            <h3 class="card-title">Add Class-Sports/Skill</h3>

            <div class="card-tools">
              <button type="button" class="btn btn-tool" data-card-widget="collapse">
                <i class="fas fa-minus"></i>
              </button>
              <button type="button" class="btn btn-tool" data-card-widget="remove">
                <i class="fas fa-times"></i>
              </button>
            </div>
          </div>
          <!-- /.card-header -->
		  <form method="POST" action="<?php echo e(route('admin.sports.update',$sport->id)); ?>" >
			          <?php echo csrf_field(); ?>
					      <?php echo method_field('PATCH'); ?>
          <div class="card-body">
		   
			  <?php echo csrf_field(); ?>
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
			<div class="col-md-12">
                <div class="form-group">
                  <label for="exampleInputEmail1">skill/sport</label>
                    <input type="text" id="sport" name="sport" value="<?php echo e($sport->name); ?>" class="form-control" id="sport" placeholder="Update skill/sport name">
				 
				  
                     
				  
                </div>
               
              </div>
			  
			  
		<div class="row">
			<div class="col-md-6">
				<div class="form-group">
				<label for="exampleInputEmail1">Class</label>
				<select class="form-control" id="class" name="class[]" multiple="multiple" style="height:100px !important;">
				<?php $__currentLoopData = $classes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $class): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
				<option value="<?php echo e($class->id); ?>" <?php echo(in_array($class->id,$classskill) ? 'selected="selected"' : '');?>><?php echo e($class->name); ?></option>
				<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
				</select> 
				</div>
			</div>
			
		<div class="col-md-6">
			<div class="form-group">
			<label for="exampleInputEmail1">Skillarea</label>
			<select class="form-control" id="skill" name="skill[]" multiple="multiple" style="height:100px !important;">
			<?php $__currentLoopData = $skills; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $skill): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
			<option value="<?php echo e($skill->id); ?>" <?php echo(in_array($skill->id,$clssklarea) ? 'selected="selected"' : '');?> ><?php echo e($skill->name); ?></option>
			<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
			</select>
			</div>
		</div>
		
		</div>


             <!--<div class="input_fields_wrap">
		<button class="btn btn-success add-more" id="add_field_button"><i class="fa fa-plus-circle">Add More Fields</i></button>
    
	
		</div>-->
		   <div class="card-footer">
                  <button type="submit" class="btn btn-primary btn-sm">Submit</button>
                </div>
		  </form>
          
        </div>
       
    </section>
    <!-- /.content -->
 
  </div>
  </div>

	<script>
	$(document).ready(function() {
    var max_fields      = 10;
    var wrapper         = $(".input_fields_wrap"); 
    var add_button      = $("#add_field_button"); 
   
    var x = 1;
	
	
   $(add_button).click(function(e){ 
        e.preventDefault();
        if(x < max_fields){
	
		    
 $(wrapper).append('<div><div class="row"><div class="col-md-6">'
+'<div class="form-group"><label for="exampleInputEmail1">Class</label><select class="form-control" id="class" name="class[]">'
+'<?php $__currentLoopData = $classes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $class): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($class->id); ?>"><?php echo e($class->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select> </div></div>'
+'<div class="col-md-6"><div class="form-group"><label for="exampleInputEmail1">Skillarea</label>'
+'<select class="form-control" id="skill" name="skill[]">'
+'<?php $__currentLoopData = $skills; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $skill): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($skill->id); ?>"><?php echo e($skill->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div></div><a href="#" class="remove_field">Remove</a></div></div>');
     x++; 
	  }
    });
   
    $(wrapper).on("click",".remove_field", function(e){
       
		e.preventDefault(); 
		$(this).parent('div').remove(); 
		x--;
    })
});
	
	</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/admin/sports/edit.blade.php ENDPATH**/ ?>
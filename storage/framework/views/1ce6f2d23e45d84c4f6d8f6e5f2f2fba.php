
<?php $__env->startSection('title', 'Goforfit - Edit Technique'); ?>

<?php $__env->startSection('content'); ?>

<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
				<div class="col-sm-12">
					<a class="" href="<?php echo e(route('admin.techniques.index')); ?>"> <i class="fas fa-long-arrow-alt-left"></i> Back </a>     
				</div>
			</div>  
      </div><!-- /.container-fluid -->
    </section>

  
	<section class="content">
      <div class="container-fluid">
        <div class="row">
          
          <div class="col-md-12">
            <!-- general form elements -->
            <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Update Techniques</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method="POST" action="<?php echo e(route('admin.techniques.update',$tech->id)); ?>" >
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
                   
                    <label for="exampleInputEmail1">Technique</label>
                    <input type="text" value="<?php echo e($tech->name); ?>" id="tech" name="tech"  class="form-control" id="tech" placeholder="Update Technique name">
                   
                
                </div>
                
				 </div>
				 
<div class="row p-2">
<div class="col-md-4">
<div class="form-group">
<label for="exampleInputEmail1">Class</label>
<select class="form-control" id="class" name="class[]" multiple="multiple" style="height:260px !important;">
<?php $__currentLoopData = $classes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $class): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($class->id); ?>" <?php echo(in_array($class->id,$classskill) ? 'selected="selected"' : '');?>><?php echo e($class->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</select>
 </div>
 </div>
 
<div class="col-md-4">
<div class="form-group">
<label for="exampleInputEmail1">Skillarea</label>
<select class="form-control" id="skill" name="skill[]" multiple="multiple" style="height:100px !important;">
<?php $__currentLoopData = $skills; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $skill): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($skill->id); ?>" <?php echo(in_array($skill->id,$clssklarea) ? 'selected="selected"' : '');?>><?php echo e($skill->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</select>
</div>
</div>

<div class="col-md-4">
<div class="form-group"><label for="exampleInputEmail1">Sports/Skills</label>
<select class="form-control" id="sport" name="sport[]" multiple="multiple" style="height:250px !important;">
<?php $__currentLoopData = $sports; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sport): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?> 
<option value="<?php echo e($sport->id); ?>" <?php echo(in_array($sport->id,$clssports) ? 'selected="selected"' : '');?>><?php echo e($sport->name); ?></option>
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
          <!-- /.card-body -->
          
     
        <!-- /.card -->

        
      <!-- /.container-fluid -->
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
	
		     
$(wrapper).append('<div><div class="row"><div class="col-md-4">'
+'<div class="form-group"><label for="exampleInputEmail1">Class</label><select class="form-control" id="class" name="class[]">'
+'<?php $__currentLoopData = $classes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $class): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($class->id); ?>"><?php echo e($class->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select> </div></div>'
+'<div class="col-md-4"><div class="form-group"><label for="exampleInputEmail1">Skillarea</label>'
+'<select class="form-control" id="skill" name="skill[]">'
+'<?php $__currentLoopData = $skills; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $skill): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($skill->id); ?>"><?php echo e($skill->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div></div>'
+'<div class="col-md-4"><div class="form-group"><label for="exampleInputEmail1">Sports/Skills</label>'
+'<select class="form-control" id="sport" name="sport[]" ><?php $__currentLoopData = $sports; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sport): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?> <option value="<?php echo e($sport->id); ?>"><?php echo e($sport->name); ?></option>'
+'<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div></div>'
+'<a href="#" class="remove_field">Remove</a></div></div>'); 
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
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/admin/techniques/edit.blade.php ENDPATH**/ ?>
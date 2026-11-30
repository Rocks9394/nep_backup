
<?php $__env->startSection('title', 'Goforfit - Add Concept'); ?>
<?php $__env->startSection('content'); ?>
<div class="content-wrapper" id="concept-main">
    <section class="content-header">
		<div class="container-fluid">
			<div class="row mb-2">
				<div class="col-sm-12">
					<a class="" href="<?php echo e(route('admin.concepts.index')); ?>"> <i class="fas fa-long-arrow-alt-left"></i> Back </a>     
				</div>
			</div>  
 		</div>
    </section>

    <section class="content">
		<div class="container-fluid">
        <div class="row">          
          <div class="col-md-12">           
            <div class="card card-primary">
				<div class="card-header">
					<h3 class="card-title">Add Concept</h3>
				</div> 
				
				<form method="POST" action="<?php echo e(route('admin.concepts.store')); ?>" enctype="multipart/form-data">
					<?php echo csrf_field(); ?>
					<div class="card-body">
						<?php if(session('success')): ?>
							<div class="alert alert-success alert-dismissible fade show" role="alert">
								<button type="button" class="close" data-dismiss="alert" aria-label="Close">
									<span aria-hidden="true">&times;</span>
								</button>
								<?php echo e(session('success')); ?>

							</div>
						<?php endif; ?>
						
						<?php if($errors->any()): ?>
							<div class="alert alert-danger alert-dismissible fade show" role="alert">
								<button type="button" class="close" data-dismiss="alert" aria-label="Close">
									<span aria-hidden="true">&times;</span>
								</button>
									<?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
										<div><?php echo e($error); ?></div>
									<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
							</div>
					   <?php endif; ?>		
					   
						
						<div class="row">          
							<div class="col-md-4"> 
								<div class="form-group">
									<label>Class*</label>  
									<select class="form-control selctopt <?php $__errorArgs = ['class_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" name="class_id" id="id_class0" onchange="getsubjects(0,this.value)">
										<option value="">Select Class</option>
										<?php if(!empty($classes)){                
											foreach($classes as $cls){ ?>
												<option value="<?php echo e($cls->id); ?>" <?php echo e(old('class_id')==$cls->id ? 'selected':''); ?>><?=$cls->name;?></option>                
										<?php 	} } ?> 
									</select>
								</div>
							</div>
							
							<div class="col-md-4">
								<div class="form-group">
									<label>Subject*</label>
									<select name="subject_id" id="id_subject0" class="form-control <?php $__errorArgs = ['subject_id'];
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
							
							
							<div class="col-md-4">
								<div class="form-group">
									<label>Chapter*</label>
									<select name="chapter_id" id="id_chapter0" class="form-control <?php $__errorArgs = ['subject_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?> ">
									<option value="">Select Chapter</option>
									<?php 
										if(!empty($chapters)){               
											foreach($chapters as $cls){  ?>
												<option value="<?php echo e($cls->id); ?>" <?php echo e(old('chapter_id')==$cls->id ? 'selected':''); ?> > <?=$cls->name;?></option>                
									<?php } } ?>  
									</select>
								</div>
							</div>
						</div>
						
					<div class="add_more_concepts">					
					  <div class="col-md-1">
					    <div class="form-group">						
						 <div class="controls">
						   <button class="btn btn-success add_concept" type="button"><i class="fa fa-plus-circle" aria-hidden="true"></i></button>
						 </div>
					    </div>
					  </div>
						
					 <div class="callout add-concepts" id="add_concepts_div">
						<div class="row">          
							<div class="col-md-12"> 
								<div class="form-group">
									<label>Concept*</label>
									<input type="text" name="name[0]" class="form-control <?php $__errorArgs = ['name[0]'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" placeholder="Enter Concept" value="<?php echo e(old('name[0]')); ?>" id="concept-input">
								</div>
							</div>
						</div>
						
						<div class="row">          
							<div class="col-md-6">
								<div class="form-group">
									<label>Upload Image*</label>            
									<input type="file" name="image[0]" class="form-control <?php $__errorArgs = ['image[0]'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
								</div>
							</div>
							<div class="col-md-6"> 
								<div class="form-group">
									<label>External Video Link URL(Youtube)</label>               
									<input type="text" name="url[0]" class="form-control" placeholder="Enter URL" value="<?php echo e(old('url[0]')); ?>">
								</div>
							</div>
						</div>
							
                       
						<div class="row">          
							<div class="col-md-12">
							<div class="form-group">							
								<label>Learning Objectives*</label>
								<textarea id="learning_outcomes" name="learning_outcomes[0]" class="form-control mytextarea <?php $__errorArgs = ['learning_outcomes[0]'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"  placeholder="Enter Learning Objectives"><?php echo e(old('learning_outcomes[0]')); ?></textarea>
								</div>
							</div>
						</div>
						
						<div class="row">          
							<div class="col-md-12"> 
							<div class="form-group">							
								<label>Learning Outcomes*</label>
								<textarea id="description" name="description[0]" class="form-control mytextarea <?php $__errorArgs = ['description[0]'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"  placeholder="learning_outcomes"><?php echo e(old('description[0]')); ?></textarea>
							</div>
							</div>
						</div>
						
						<div class="row">          
						  <div class="col-md-6">
							<div class="form-group">
								<label>Concept Order*</label>
								<select name="order[0]" id="order" class="form-control <?php $__errorArgs = ['order[0]'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" style="width:120px !important;">
								<option value="">Select</option>
									<?php for($i=1;$i<=20;$i++){ ?>
									  <option value="<?=$i?>"  <?php echo e(old('order[0]')== $i ? 'selected' : ''); ?> ><?=$i?></option>
									<?php } ?>
								</select>
							</div> 
						   </div>
						  
						  <div class="col-md-6">
							<div class="form-group">
								<label>Status </label><br>
								<div class="form-check form-check-radio form-check-inline">
									<label class="form-check-label">
										<input class="form-check-input" checked="checked" type="radio" name="status[0]" id="inlineRadio1" value="1">Active
										<span class="circle">
											<span class="check"></span>
										</span>
									</label>
								</div>
								<div class="form-check form-check-radio form-check-inline">
									<label class="form-check-label">
									<input class="form-check-input" type="radio" name="status[0]" id="inlineRadio2" value="0"> Inactive
									<span class="circle">
										<span class="check"></span>
									</span>
								  </label>
								</div>  
							</div>	
						  </div>							
                        </div>
					  </div>
					 </div> 					 
					</div>
					<div class="card-footer">
					  <button type="submit" class="btn btn-sm btn-primary">Submit</button>
					</div>					
				</form>
             </div>
           </div>
        </div>
		</div>
    </section>
    <script>
	  $(document).ready(function(){    
		var conc = 1; 
		$(".add_concept").click(function(){ 
		    //alert('kk');add_more_concepts chp
			$(".add_more_concepts").append('<div class="callout add-concepts" id="add_concepts_div'+conc+'"><div class="form-group"><button class="btn btn-danger remove removeconcp rem" id="'+conc+'" type="button"><i class="fa fa-minus-circle" aria-hidden="true"></i></button></div><div class="row"><div class="col-md-11"><div class="form-group"><label>Concept*</label><input type="text" name="name['+conc+']" class="form-control <?php $__errorArgs = ["name'+conc+'"];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" placeholder="Enter Concept" value="<?php echo e(old("name'+conc+'")); ?>"></div></div></div><div class="row"><div class="col-md-6"><div class="form-group"><label>Upload Image*</label><input type="file" name="image['+conc+']" class="form-control <?php $__errorArgs = ["image'+conc+'"];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"></div></div><div class="col-md-6"><div class="form-group"><label>External Video Link URL(Youtube)</label><input type="text" name="url['+conc+']" class="form-control" placeholder="Enter URL" value="<?php echo e(old("url'+conc+'")); ?>"></div></div></div><div class="row"><div class="col-md-12"><div class="form-group"><label>Learning Objectives*</label><textarea id="learning_outcomes'+conc+'" name="learning_outcomes['+conc+']" class="form-control mytextarea <?php $__errorArgs = ["learning_outcomes'+conc+'"];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" placeholder="Enter Learning Objectives"><?php echo e(old("learning_outcomes'+conc+'")); ?></textarea></div></div></div><div class="row"><div class="col-md-12"><div class="form-group"><label>Learning Outcomes*</label><textarea id="description'+conc+'" name="description['+conc+']" class="form-control mytextarea <?php $__errorArgs = ["description'+conc+'"];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" placeholder="Learning Outcomes*'+conc+'"><?php echo e(old("description'+conc+'")); ?></textarea></div></div></div><div class="row"><div class="col-md-6"><div class="form-group"><label>Chapter Order*</label><select name="order['+conc+']" id="order" class="form-control <?php $__errorArgs = ["order'+conc+'"];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" style="width:120px !important;"><option value="">Select</option><?php for($i=1;$i<=20;$i++){ ?><option value="<?=$i?>"  <?php echo e(old("order'+conc+'")== $i ? "selected" : ''); ?> ><?=$i?></option><?php } ?></select></div></div><div class="col-md-6"><div class="form-group"><label>Status </label><br><div class="form-check form-check-radio form-check-inline"><label class="form-check-label"><input class="form-check-input" checked="checked" type="radio" name="status['+conc+']" id="inlineRadio1" value="1">Active<span class="circle"><span class="check"></span></span></label></div><div class="form-check form-check-radio form-check-inline"><label class="form-check-label"><input class="form-check-input" type="radio" name="status['+conc+']" id="inlineRadio2" value="0"> Inactive <span class="circle"><span class="check"></span></span></label></div></div></div></div></div>');
		
 			 ClassicEditor.create(document.querySelector('#learning_outcomes'+conc+''));
	         ClassicEditor.create(document.querySelector('#description'+conc+''));			
			
			 conc++; 	
		});

	   $('.add_more_concepts').on('click','.removeconcp', function(e){
		e.preventDefault();
		   //alert('kk');
		   var button_id = $(this).attr("id");
		    //alert(button_id);
			$("#add_concepts_div"+button_id+"").remove();
		});   
	  });         
	</script>
	 <script src="https://cdn.jsdelivr.net/jquery.validation/1.16.0/jquery.validate.min.js"></script>
     <script src="https://cdn.jsdelivr.net/jquery.validation/1.16.0/additional-methods.min.js"></script>
	 <script>
	
	
	 $("#concept-input").on('input', function() {
		 if($(this).val().length>120){
				alert('you have crossed the input limit ');
		 }
	 });
	 </script>
	 
	
	
	<style>
	.ck-editor__editable {
		min-height: 150px;
	}
  </style>

</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/admin/concepts/create.blade.php ENDPATH**/ ?>
@extends('admin.layouts.app')
@section('title', 'Goforfit - Add Concept')
@section('content')
<div class="content-wrapper" id="concept-main">
    <section class="content-header">
		<div class="container-fluid">
			<div class="row mb-2">
				<div class="col-sm-12">
					<a class="" href="{{ route('admin.concepts.index') }}"> <i class="fas fa-long-arrow-alt-left"></i> Back </a>     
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
				
				<form method="POST" action="{{ route('admin.concepts.store') }}" enctype="multipart/form-data">
					@csrf
					<div class="card-body">
						@if(session('success'))
							<div class="alert alert-success alert-dismissible fade show" role="alert">
								<button type="button" class="close" data-bs-dismiss="alert" aria-label="Close">
									<span aria-hidden="true">&times;</span>
								</button>
								{{ session('success') }}
							</div>
						@endif
						
						@if ($errors->any())
							<div class="alert alert-danger alert-dismissible fade show" role="alert">
								<button type="button" class="close" data-bs-dismiss="alert" aria-label="Close">
									<span aria-hidden="true">&times;</span>
								</button>
									@foreach ($errors->all() as $error)
										<div>{{ $error }}</div>
									@endforeach
							</div>
					   @endif		
					   
						
						<div class="row">          
							<div class="col-md-4"> 
								<div class="form-group">
									<label>Class*</label>  
									<select class="form-control selctopt @error('class_id') is-invalid @enderror" name="class_id" id="id_class0" onchange="getsubjects(0,this.value)">
										<option value="">Select Class</option>
										<?php if(!empty($classes)){                
											foreach($classes as $cls){ ?>
												<option value="{{ $cls->id }}" {{ old('class_id')==$cls->id ? 'selected':'' }}><?=$cls->name;?></option>                
										<?php 	} } ?> 
									</select>
								</div>
							</div>
							
							<div class="col-md-4">
								<div class="form-group">
									<label>Subject*</label>
									<select name="subject_id" id="id_subject0" class="form-control @error('subject_id') is-invalid @enderror " onchange="getchapters(0,this.value)">
									<option value="">Select Subject</option>
									<?php 
										if(!empty($subjects)){               
											foreach($subjects as $cls){  ?>
												<option value="{{ $cls->id }}" {{ old('subject_id')==$cls->id ? 'selected' : '' }} > <?=$cls->name;?></option>                
									<?php } } ?>  
									</select>
								</div>
							</div>
							
							
							<div class="col-md-4">
								<div class="form-group">
									<label>Chapter*</label>
									<select name="chapter_id" id="id_chapter0" class="form-control @error('subject_id') is-invalid @enderror ">
									<option value="">Select Chapter</option>
									<?php 
										if(!empty($chapters)){               
											foreach($chapters as $cls){  ?>
												<option value="{{ $cls->id }}" {{ old('chapter_id')==$cls->id ? 'selected':'' }} > <?=$cls->name;?></option>                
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
									<input type="text" name="name[0]" class="form-control @error('name[0]') is-invalid @enderror" placeholder="Enter Concept" value="{{ old('name[0]')}}" id="concept-input">
								</div>
							</div>
						</div>
						
						<div class="row">          
							<div class="col-md-6">
								<div class="form-group">
									<label>Upload Image*</label>            
									<input type="file" name="image[0]" class="form-control @error('image[0]') is-invalid @enderror">
								</div>
							</div>
							<div class="col-md-6"> 
								<div class="form-group">
									<label>External Video Link URL(Youtube)</label>               
									<input type="text" name="url[0]" class="form-control" placeholder="Enter URL" value="{{ old('url[0]') }}">
								</div>
							</div>
						</div>
							
                       
						<div class="row">          
							<div class="col-md-12">
							<div class="form-group">							
								<label>Learning Objectives*</label>
								<textarea id="learning_outcomes" name="learning_outcomes[0]" class="form-control mytextarea @error('learning_outcomes[0]') is-invalid @enderror"  placeholder="Enter Learning Objectives">{{ old('learning_outcomes[0]') }}</textarea>
								</div>
							</div>
						</div>
						
						<div class="row">          
							<div class="col-md-12"> 
							<div class="form-group">							
								<label>Learning Outcomes*</label>
								<textarea id="description" name="description[0]" class="form-control mytextarea @error('description[0]') is-invalid @enderror"  placeholder="learning_outcomes">{{ old('description[0]') }}</textarea>
							</div>
							</div>
						</div>
						
						<div class="row">          
						  <div class="col-md-6">
							<div class="form-group">
								<label>Concept Order*</label>
								<select name="order[0]" id="order" class="form-control @error('order[0]') is-invalid @enderror" style="width:120px !important;">
								<option value="">Select</option>
									<?php for($i=1;$i<=20;$i++){ ?>
									  <option value="<?=$i?>"  {{ old('order[0]')== $i ? 'selected' : '' }} ><?=$i?></option>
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
			$(".add_more_concepts").append('<div class="callout add-concepts" id="add_concepts_div'+conc+'"><div class="form-group"><button class="btn btn-danger remove removeconcp rem" id="'+conc+'" type="button"><i class="fa fa-minus-circle" aria-hidden="true"></i></button></div><div class="row"><div class="col-md-11"><div class="form-group"><label>Concept*</label><input type="text" name="name['+conc+']" class="form-control @error("name'+conc+'") is-invalid @enderror" placeholder="Enter Concept" value="{{ old("name'+conc+'") }}"></div></div></div><div class="row"><div class="col-md-6"><div class="form-group"><label>Upload Image*</label><input type="file" name="image['+conc+']" class="form-control @error("image'+conc+'") is-invalid @enderror"></div></div><div class="col-md-6"><div class="form-group"><label>External Video Link URL(Youtube)</label><input type="text" name="url['+conc+']" class="form-control" placeholder="Enter URL" value="{{ old("url'+conc+'") }}"></div></div></div><div class="row"><div class="col-md-12"><div class="form-group"><label>Learning Objectives*</label><textarea id="learning_outcomes'+conc+'" name="learning_outcomes['+conc+']" class="form-control mytextarea @error("learning_outcomes'+conc+'") is-invalid @enderror" placeholder="Enter Learning Objectives">{{ old("learning_outcomes'+conc+'") }}</textarea></div></div></div><div class="row"><div class="col-md-12"><div class="form-group"><label>Learning Outcomes*</label><textarea id="description'+conc+'" name="description['+conc+']" class="form-control mytextarea @error("description'+conc+'") is-invalid @enderror" placeholder="Learning Outcomes*'+conc+'">{{ old("description'+conc+'") }}</textarea></div></div></div><div class="row"><div class="col-md-6"><div class="form-group"><label>Chapter Order*</label><select name="order['+conc+']" id="order" class="form-control @error("order'+conc+'") is-invalid @enderror" style="width:120px !important;"><option value="">Select</option><?php for($i=1;$i<=20;$i++){ ?><option value="<?=$i?>"  {{ old("order'+conc+'")== $i ? "selected" : '' }} ><?=$i?></option><?php } ?></select></div></div><div class="col-md-6"><div class="form-group"><label>Status </label><br><div class="form-check form-check-radio form-check-inline"><label class="form-check-label"><input class="form-check-input" checked="checked" type="radio" name="status['+conc+']" id="inlineRadio1" value="1">Active<span class="circle"><span class="check"></span></span></label></div><div class="form-check form-check-radio form-check-inline"><label class="form-check-label"><input class="form-check-input" type="radio" name="status['+conc+']" id="inlineRadio2" value="0"> Inactive <span class="circle"><span class="check"></span></span></label></div></div></div></div></div>');
		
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
@endsection
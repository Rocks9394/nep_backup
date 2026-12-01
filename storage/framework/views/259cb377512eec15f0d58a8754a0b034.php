<?php $__env->startSection('title', 'Goforfit | ' . $title); ?>
<?php $__env->startSection('content'); ?>
<div class="pg-yallow-color">
    <div class="container">
        <div class="navbar-expand-lg">
            <div id="fillter" class="" role="group" aria-label="Basic example">
            </div>
        </div>
    </div>
</div>

<div id="skill_report1">
    <div class="container">
        <div class="t-mrg2">
            <div class="all-chaptr-cards filter-bx">
                <div class="row">
                    <div class="col">
                        <a href="#a" onclick="history.back()" class="back-button">
                            <span class="arrow"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-left-short" viewBox="0 0 16 16"> <path fill-rule="evenodd" d="M12 8a.5.5 0 0 1-.5.5H5.707l2.147 2.146a.5.5 0 0 1-.708.708l-3-3a.5.5 0 0 1 0-.708l3-3a.5.5 0 1 1 .708.708L5.707 7.5H11.5a.5.5 0 0 1 .5.5" /></svg></span>
                        </a>
                        <div class="heading-rw mt-0" > <h1><?php echo e($title); ?> </h1></div>
                    </div>
                </div>
                <?php $__currentLoopData = $studentsDetails; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $details): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="student-info">
                    <div class="row">
                        <div class="col-12 col-lg-12 col-xl">
                            <span class="lb">Name:</span><span><?php echo e($details->student_name ?? 'N.A'); ?></span>
                        </div>
                        <div class="col-6 col-lg-3 col-xl">
                            <span class="lb">Class:</span><span><?php echo e(\App\Helpers\Helper::className($details->class_id)); ?> <?php echo e($details->section_id); ?></span>
                        </div>
                        <div class="col-6 col-lg-3 col-xl">
                            <span class="lb">Roll No:</span><span><?php echo e($details->rollno ?? 'N.A'); ?></span>
                        </div>
                        <div class="col-6 col-lg-3 col-xl">
                            <span class="lb">DOB:</span><span><?php echo e($details->dob ?? 'N.A'); ?></span>
                        </div>
                        <div class="col-6 col-lg-3 col-xl">
                            <span class="lb">Gender:</span><span><?php echo e($details->gender ?? 'N.A'); ?></span>
                        </div>
                    </div>
                </div>    
            </div>
     
            <div class="">                   
                <div class="row mt-4">               
                    <div class="col-12">
                        <div class="row activity_cards mb-5">
                            <?php  $activityTitlesDisplayed = [];  ?>

                            <?php $__currentLoopData = $details->StudentReport->chunk(4); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $recordsChunk): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                                <?php $__currentLoopData = $recordsChunk; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $records): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                                    <?php  $activityTitle = $records['skillArea']['name'] ?? 'N.A' ; ?>

                                    <?php if(!in_array($activityTitle, $activityTitlesDisplayed)): ?>
                                        <div class="col-12"> <h2><?php echo e($records['skillArea']['name'] ?? 'N.A'); ?></h2> </div>
                                        <?php $activityTitlesDisplayed[] = $activityTitle; ?>
                                    <?php endif; ?>

                                     <?php  
                                     switch ($records['level']) {
                                         case '1':
                                             $level = 'Beginning';
                                             break;
                                     
                                         case '2':
                                             $level = 'Learning';
                                             break;
                                     
                                         case '3':
                                             $level = 'Progressing';
                                             break;
                                     
                                         case '4':
                                             $level = 'Developing';
                                             break;
                                     
                                         case '5':
                                             $level = 'Desired';
                                             break;

                                         case '6':
                                             $level = 'Proficient';
                                             break;

                                         case '7':
                                             $level = 'Exemplary';
                                             break;

                                         default:
                                             $level = 'Absent';
                                             break;
                                     }
                                     
                                     ?>

                                    <div class="col-12 col-md-6 col-lg-4 col-xl-3">
                                        <div class="card mb-4 mt-2">
                                            <div class="activity-img" onclick="modelContent(<?php echo e($records->activity->id); ?>, '<?php echo e($records->skillArea->name); ?>',  '<?php echo e($records->sport->name); ?>', '<?php echo e($records->technique->name); ?>', '<?php echo e(\App\Helpers\Helper::className($details->class_id)); ?>-<?php echo e($details->section_id); ?>', true)">

                                                <div class="rating">
                                                    <div class="stars"> 
                                                        <?php for ($i=0; $i < $records['level'] ; $i++) {  ?>
                                                          <!-- <span>&#9733;</span> -->
                                                          <span><img alt="star" src="<?php echo e('public/change-activities/star_fill-o.svg'); ?>" class="img-fluid"></span>
                                                          <?php } ?>
                                                          
                                                        <?php for ($i=0 ; $i < 7-$records['level'] ; $i++ ) { ?>
                                                            <!-- <span>&#9734;</span> -->
                                                            <span><img alt="star" src="<?php echo e('public/change-activities/star_border-o.svg'); ?>" class="img-fluid"></span>
                                                        <?php } ?>
                                                    </div>
                                                </div>

                                                <div class="class">
                                                    <div class="date col py-1"><?php echo date("d-m-Y", strtotime($records->date) ) ?></div>
                                                    <div class="prd col py-1">Period <?php echo e($records->period); ?></div>
                                                </div>

                                                <?php 
                                                if($records->activity->image == ''){
                                                    $imagepath = 'public/change-activities/default_activity_img.svg';
                                                } else {
                                                    if(str_starts_with($records->activity->image, 'https')){
                                                        $imagepath = $records->activity->image;
                                                    }else{
                                                        $file = 'public/uploads/'.$records->activity->image;
                                                        if (file_exists($file)) {                                                        
                                                            $imagepath = 'public/uploads/'.$records->activity->image;
                                                        } else {
                                                           $imagepath = 'public/change-activities/default_activity_img.svg';
                                                        }
                                                    }
                                                } 
                                                ?>
                                                <div class="img_overlay"></div>
                                                <img class="card-img-top" src="<?php echo e($imagepath); ?>" alt="Card image cap">
                                            </div>
                                            
                                            <div class="card-body">
                                                <h5 class="card-title"><?php echo e($records->activity->title ?? 'N.A'); ?></h5> 
                                                <p class="card-text"><strong>Skill/Sports</strong> <?php echo e($records->sport->name ?? 'N.A'); ?></p>
                                                <p class="card-text"><strong>Technique</strong>  <?php echo e($records->technique->name ?? 'N.A'); ?> </p>
                                                <p class="card-text"><strong>Level-<?php echo e($records->level); ?></strong> <?php echo e($level); ?></p>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    </div>                
                </div>
            </div></hr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</div>



  <!-- The Modal -->
  <div class="modal" id="activityDetailId">
    <div class="modal-dialog modal-lg modal-xl modal-dialog-scrollable">
      <div class="modal-content">
      
        <!-- Modal Header -->
        <div class="modal-header">
            <!-- <h2>Activity Info</h2> -->
            <h3 class="modal-title" id="model-title-id"></h3>
        </div>
        
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
		<div id="modal-image-id"></div>
      
        <!-- Modal body -->
        <div class="modal-body pt-0 pb-4 px-4 mt-3">
        
        <div class="activity-details mb-4">
        <div class="act__video">
         <iframe id="youtubeurl_id" src="https://www.youtube.com/embed/QUTYxwTsbiM?si=KHp-2Z1yYZFHCzJS" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
         </div>
          <div class="img-act">
           <img id="modal-image" src="" alt="Activity Image" class="img-fluid mb-3">
         </div>
        <div class="f-row">
		<p id="is-activity-happend"></p>
        <div class="std-info mb-4">
			
            <p>Class: <span id="model-cls-sec-id"></span></p>
            <p>Skill Area: <span id="model-skill-area-id">Skill Area</span></p>
            <p>Skill/ Sports: <span id="model-sports-id">Sports</span></p>
            <p>Techniques: <span id="model-technique-id">Sudden Change of direction</span></p>
        </div>
		
		<div class="break-line pt-3 pb-2 my-3" id="learning_outcomes_parent_id">
         <h4>Learning Outcomes</h4> 
         <p id="learning_outcomes_id" class="l-cum"></p>
		</div>
         </div>
         
        </div>
		<div class="description break-line" id="model-description-parent_id">
         <h4>Description</h4>
         <p id="model-description-id" class="des-txt"></p>
         </div>
		 
		<div class="break-line pt-3 pb-2 my-3" id="change_it_parent_id"><h4>Variation</h4>	<p id="change_it_id"></p></div>
		
		<div class="break-line pt-3 pb-2 my-3" id="coaching_parent_id"><h4>Coaching/Teaching Tips</h4>	<p id="coaching_id"></p></div>
		
		<div class="break-line pt-3 pb-2 my-3" id="equipment_parent_id"><h4>Equipment</h4>	<p id="equipment_id"></p></div>

        
        </div>
		
       
      </div>
    </div>
  </div>
  <!-- End The Model -->


<script>
  function modelContent(ActivityId, skillarea, sports, technique, ClassSectionName, TickMark=true) 
  { 			   
	
        jQuery.ajax({
            url: "<?php echo e(route('lession.plan.details')); ?>",
            data: {
                "activiy_id": ActivityId,
                "_token": "<?php echo e(csrf_token()); ?>"
            },
            type: 'GET',
            success: function(response) 
            {
				
			
                $.each(response.activityDetail, function(key, val) 
                {
						
       

                        $("#modal-image").attr("src", val.final_image);

                        //jQuery('#student_id').append(content);
                        $("#model-title-id").html(val.title.toUpperCase());   
						
						if(val.description && val.description.length > 0)
						{
						  $("#model-description-parent_id").show();	
                          $("#model-description-id").html(val.description);
                        }else
						{
						 $("#model-description-parent_id").hide();
						}
						
						
					    if(val.learning_outcomes && val.learning_outcomes.length > 0)
						{	
						  $("#learning_outcomes_parent_id").show();	
                          $("#learning_outcomes_id").html(val.learning_outcomes);
						}else
						{
							$("#learning_outcomes_parent_id").hide();
						}
						
						if(val.change_it && val.change_it.length > 0)
						{
						 $("#change_it_parent_id").show();
                         $("#change_it_id").html(val.change_it);	
						}
						else
						{
						  $("#change_it_parent_id").hide();
						}
						
						
						if (val.coaching && val.coaching.length > 0) 
						{
						 $("#coaching_parent_id").show();
                         $("#coaching_id").html(val.coaching);
						}
						else
						{
						 $("#coaching_parent_id").hide();
						}
						
						if (val.equipment && val.equipment.length > 0) 
						{
						 $("#equipment_parent_id").show();
                         $("#equipment_id").html(val.equipment);
						}
						else
						{
						 $("#equipment_parent_id").hide();
						}
						

                        
						
						
                        $("#youtubeurl_id").attr("src",val.url);
						$('#activityDetailId').modal('show');
						$('#model-skill-area-id').html(skillarea);
						$('#model-sports-id').html(sports);
						$('#model-technique-id').html(technique);
						$('#model-cls-sec-id').html(ClassSectionName);
						if(TickMark == 'active-completed')
						 $('#is-activity-happend').addClass(TickMark).html('<span>Completed</span>');
					    else 
						 $('#is-activity-happend').addClass('').text('');
					
						
						var src = $("#youtubeurl_id").attr('src');
						if (src && src.length > 0) 
						{
						 $(".img-act").hide();
						 $(".act__video").show();
						}else
						{
						 $(".act__video").hide();
						 $(".img-act").show();
						}
						
                });


            }
        });
	  
  }
</script>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.filldart-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/nep/resources/views/parent/dailytracker.blade.php ENDPATH**/ ?>
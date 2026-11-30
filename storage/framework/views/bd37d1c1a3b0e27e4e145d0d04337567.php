<?php $__env->startSection('title', 'Goforfit | ' . $title); ?>
<?php $__env->startSection('content'); ?>


<div class="container all-chaptr-cards mt-5">
   <div class="row">
      <div class="col-12">
         <a href="#a" onclick="history.back()" class="back-button">
            <span class="arrow">
               <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-left-short" viewBox="0 0 16 16">
                  <path fill-rule="evenodd" d="M12 8a.5.5 0 0 1-.5.5H5.707l2.147 2.146a.5.5 0 0 1-.708.708l-3-3a.5.5 0 0 1 0-.708l3-3a.5.5 0 1 1 .708.708L5.707 7.5H11.5a.5.5 0 0 1 .5.5" />
               </svg>
            </span>
         </a>
         <div class="heading-rw mt-0 mb-0">
            <h1><?php echo e($title); ?></h1>
         </div>
      </div>
   </div>

<div class="row" id="skill_report1">
    <div class="col-12">
        <?php $__currentLoopData = $studentsDetails; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $details): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="container-fluid1">
            <div class="row mt-5 ">
               <div class="col-12">
                  <div class=" student-info">
                     <div class="container-fluid">
                        <div class="row">
                           <div class="col-12 col-md-4 col-lg">
                              <span class="lb">Name:</span><span><?php echo e($details->student_name); ?></span>
                           </div>
                           <div class="col-6 col-md-4 col-lg">
                              <span class="lb">Class:</span><span><?php echo e(\App\Helpers\Helper::className($details->class_id)); ?>  <?php echo e($details->section_id); ?></span>
                           </div>
                           <div class="col-6 col-md-4 col-lg-2">
                              <span class="lb">Roll No:</span><span><?php echo e($details->rollno); ?></span>
                           </div>
                           <div class="col-6 col-md-4 col-lg-2">
                              <span class="lb">DOB:</span><span><?php echo e($details->dob); ?></span>
                           </div>
                           <div class="col-6 col-md-4 col-lg-2">
                              <span class="lb">Gender:</span><span><?php echo e($details->gender); ?></span>
                           </div>
                        </div>
                     </div>
                  </div>
               </div>
            </div>




           
            <div class="row mt-4">            
                <!-- <div class="col-12">
                    <h1 style="text-indent: 0pt;text-align: center; margin-bottom: 30px;" class="report-heading">Skill Report </h1>
                </div> -->

                <div class="col-12 student-report">
                    <div class="grid">
                    <table cellspacing="0" cellpadding="0" class="tbl">
                       <tr class="s3">
                          <th width="220px;">Skill Area</th>
                          <th width="190px;">Skill / Sports</th>
                          <th width="120px;">Technique</th>
                          <th>Activity</th>
                          <th colspan="7" width="130px;">Rating</th>
                          <th width="140px;">Level</th>
                       </tr>

                        <?php
                            $activityTitlesDisplayed = [];
                        ?>

                        <?php $__currentLoopData = $details['StudentReport']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $records): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>


                            <?php 
                                $activityTitle = $records['activity']['title']  ?? 'N.A.';
                            ?>

                            <?php if(!in_array($activityTitle, $activityTitlesDisplayed)): ?>

                           <tr>
                              
                              <td >
                                 <p class="s4">
                                    <?php echo e($records['skillArea']['name'] ?? 'N.A'); ?>

                                 </p>
                              </td>
                              <td>
                                 <p class="s4">
                                    <?php echo e($records['sport']['name'] ?? 'N.A'); ?>

                                 </p>
                              </td>
                              <td>
                                 <p class="s4">
                                    <?php echo e($records['technique']['name'] ?? 'N.A.'); ?>

                                 </p>
                              </td>
                              <td>
                                 <p class="s4">
                                    <?php echo e($records['activity']['title'] ?? 'N.A'); ?>

                                 </p>
                              </td>
                              <?php for ($i=0; $i < $records['level'] ; $i++) {  ?>
                              <td class="star">
                                 <p class="s5">&#9733;</p>
                              </td>
                              <?php } ?>
                              <?php for ($i=0 ; $i < 7-$records['level'] ; $i++ ) { ?>
                              <td class="star">
                                 <p class="s5">&#9734;</p>
                              </td>
                              <?php } ?>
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
                              <td style="width:12pt;border-top-style:solid;border-top-width:1pt;border-top-color:#eeedf4;border-bottom-style:solid;border-bottom-width:1pt;border-bottom-color:#eeedf4; padding-top:2px; padding-bottom:6px; padding-left: 15px;">
                                 
                                 <?php
                                    $data = json_decode($records, true);
                                    $description = $data['level']['description']  ?? 'N.A';
                                 ?>

                                 <p class="s4" data-bs-toggle="tooltip" data-bs-placement="bottom" data-delay='{"show":"3000", "hide":"3000"}' title="<?php echo e($description); ?>" style="padding-top: 3pt;padding-right: 2pt;text-indent: 0pt;text-align: left;">       
                                    <?php echo e($level); ?>

                                 </p>

                              </td>
                           </tr>

                            <?php 
                                $activityTitlesDisplayed[] = $activityTitle;
                            ?>

                        <?php endif; ?>

                       <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </table>
                    </div>
                </div>
            </div>
            

             
        </div>
    </div>
    </hr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>


    <button class="btn btn-link collapsed mt-4" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree"> Rubric Descriptions </button>
    <div id="collapseThree" class="collapse" aria-labelledby="headingThree" data-bs-parent="#accordion">
       <div class="card-body">
          <table class="table table-bordered mt-4">
             <thead>
                <tr>
                   <th scope="col">Level</th>
                   <th scope="col">Level Name</th>
                   <th scope="col">Description</th>
                </tr>
             </thead>
             <tbody>
                <?php $__currentLoopData = $levels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $level): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                   <td>L-<?php echo e($level->level_value); ?> </td>
                   <td> <?php echo e($level->level_name); ?> </td>
                   <td> <?php echo e($level->description); ?> </td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>              
             </tbody>
          </table>
       </div>
    </div>
 
</div>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.filldart-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/nep/resources/views/parent/skillreport.blade.php ENDPATH**/ ?>
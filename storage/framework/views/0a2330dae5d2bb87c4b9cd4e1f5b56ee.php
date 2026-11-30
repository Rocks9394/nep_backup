


<div style="font-family: Arial, Helvetica, sans-serif; font-size:12px;" >
   <br>
   <br>
   <br>
   <br>
   <br>
   


   <?php
   $classSection = \App\Helpers\Helper::ClassSectionName($studentInfo->custom_class_id);
   ?>

   <!-- Student Info Start -->
   <table style="width: 100%; border:1px solid #000;" cellpadding="3" cellspacing="3">
      <tr>
         <td><span>Name: </span><?php echo e($studentInfo->student_name); ?></td>
         <td><span>Class: </span><?php echo e($classSection->name.'-'.$classSection->section); ?></td>
      </tr>
      <tr>
         <td><span>User ID: </span><?php echo e($studentInfo->user_id); ?></td>
         <td><span>Gender:</span><?php echo e($studentInfo->gender); ?></td>
         <td><span>DOB: </span><?php echo e($studentInfo->dob); ?></td>
      </tr>
      <tr>
         <td><span>School: </span><?php echo e($studentInfo->school_name); ?></td>
      </tr>
   </table>

   <!-- Student Info End -->
   <br>
   <!-- <br> -->
   <h1 style="font-size: 20px;">FMS Development Report</h1>
   
	<?php if($ReportDetail1->isNotEmpty()): ?>
   <table cellpadding="3" cellspacing="3" style="width: 100%; border-top:1px solid #000; border-left:1px solid #000; border-right:1px solid #000;">
      <tr>
         <th width="50px" style="text-align: left;">P1</th>
         <th width="80%" style="text-align: left;"><?php echo e($ReportDetail1[0]->skill_name); ?></th>
         <th width="70px">Term 1</th>
         <th width="70px">Term 2</th>
      </tr>

     <?php $__currentLoopData = $ReportDetail1; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <tr>
         <td><?php echo e($val->skill_type_name); ?></td>
         <td><?php echo e($val->description); ?></td>
         <td style="text-align: center;"><?php if($val->skill_type_value == 'Y'): ?>
			 <img src="data:image/png;base64,<?php echo e(base64_encode(file_get_contents(public_path('assets/imgs/check.png')))); ?>" alt="Check" />
            <?php endif; ?>
         </td>
         <td style="text-align: center;"><?php if($val->skill_type_value2 == 'Y'): ?>
			 <img src="data:image/png;base64,<?php echo e(base64_encode(file_get_contents(public_path('assets/imgs/check.png')))); ?>" alt="Check" />
            <?php endif; ?></td>
      </tr>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

   </table>
   
   
   <?php else: ?>
    <p>No data available for: Running.</p>
<?php endif; ?>


<?php if($ReportDetail2->isNotEmpty()): ?>
   <table cellpadding="3" cellspacing="3" style="width: 100%; border-top:1px solid #000; border-left:1px solid #000; border-right:1px solid #000;">

      <tr>
         <th width="50px" style="text-align: left;">P2</th>
         <th width="80%" style="text-align: left;"><?php echo e($ReportDetail2[0]->skill_name); ?></th>
         <th width="70px">Term 1</th>
         <th width="70px">Term 2</th>
      </tr>

      <?php $__currentLoopData = $ReportDetail2; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key2 => $val2): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <tr>
         <td><?php echo e($val2->skill_type_name); ?></td>
         <td><?php echo e($val2->description); ?></td>
		 
		
         <td style="text-align: center;"><?php if($val2->skill_type_value == 'Y'): ?>  <img src="data:image/png;base64,<?php echo e(base64_encode(file_get_contents(public_path('assets/imgs/check.png')))); ?>" alt="Check" />
            <?php endif; ?>
         </td>
         <td style="text-align: center;"><?php if($val2->skill_type_value2 == 'Y'): ?>  <img src="data:image/png;base64,<?php echo e(base64_encode(file_get_contents(public_path('assets/imgs/check.png')))); ?>" alt="Check" />
            <?php endif; ?></td>
      </tr>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

   </table>
<?php else: ?>
     <p>No data available for: Hopping.</p>
<?php endif; ?>


<?php if($ReportDetail3->isNotEmpty()): ?>
   <table cellpadding="3" cellspacing="3" style="width: 100%; border-top:1px solid #000; border-left:1px solid #000; border-right:1px solid #000;">

      <tr>
         <th width="50px" style="text-align: left;">P3</th>
         <th width="80%" style="text-align: left;"><?php echo e($ReportDetail3[0]->skill_name); ?></th>
         <th width="70px">Term 1</th>
         <th width="70px">Term 2</th>
      </tr>


      <?php $__currentLoopData = $ReportDetail3; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key3 => $val3): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <tr>
         <td><?php echo e($val3->skill_type_name); ?></td>
         <td><?php echo e($val3->description); ?></td>
         <td style="text-align: center;"><?php if($val3->skill_type_value == 'Y'): ?>  <img src="data:image/png;base64,<?php echo e(base64_encode(file_get_contents(public_path('assets/imgs/check.png')))); ?>" alt="Check" />
            <?php endif; ?>
         </td>
         <td style="text-align: center;"><?php if($val3->skill_type_value2 == 'Y'): ?>  <img src="data:image/png;base64,<?php echo e(base64_encode(file_get_contents(public_path('assets/imgs/check.png')))); ?>" alt="Check" />
            <?php endif; ?></td>
      </tr>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

   </table>
<?php else: ?>
    <p>No data available for: Jumping & Landing.</p>
<?php endif; ?>


<?php if($ReportDetail4->isNotEmpty()): ?>
   <table cellpadding="3" cellspacing="3" style="width: 100%; border:1px solid #000;">

      <tr>
         <th width="50px" style="text-align: left;">P4</th>
         <th width="80%" style="text-align: left;"><?php echo e($ReportDetail4[0]->skill_name); ?></th>
         <th width="70px">Term 1</th>
         <th width="70px">Term 2</th>
      </tr>

      <?php $__currentLoopData = $ReportDetail4; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key4 => $val4): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <tr>
         <td><?php echo e($val4->skill_type_name); ?></td>
         <td><?php echo e($val4->description); ?></td>
         <td style="text-align: center;"><?php if($val4->skill_type_value == 'Y'): ?>  <img src="data:image/png;base64,<?php echo e(base64_encode(file_get_contents(public_path('assets/imgs/check.png')))); ?>" alt="Check" />
            <?php endif; ?>
         </td>
         <td style="text-align: center;"><?php if($val4->skill_type_value2 == 'Y'): ?>  <img src="data:image/png;base64,<?php echo e(base64_encode(file_get_contents(public_path('assets/imgs/check.png')))); ?>" alt="Check" />
            <?php endif; ?></td>
      </tr>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

   </table>
   <?php else: ?>
    <p>No data available for: One-Foot Balance.</p>
<?php endif; ?>
</div><?php /**PATH /var/www/staging-nep/resources/views/school/fms-report-pdf.blade.php ENDPATH**/ ?>
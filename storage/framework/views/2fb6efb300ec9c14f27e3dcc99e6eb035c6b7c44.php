<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5">
  <title>Metronic · Dashboard (Dark/Light)</title>
  <!-- Font Awesome 6 (free) -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <!-- Google Font (Inter) -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">

  <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/backend/css/style.css')); ?>">
  
  <?php echo $__env->yieldPushContent('dashboard-style'); ?>  

</head>
<body>
  <!-- overlay for mobile -->
  <div class="overlay" id="overlay"></div>

  <!-- SIDEBAR -->
  <?php echo $__env->make('layouts.backend.sidebar', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>


  <!-- MAIN -->
  <div class="main">
    <!-- topbar -->
      <?php echo $__env->make('layouts.backend.topbar', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>


    <!-- KPI cards -->
      <?php echo $__env->yieldContent('content'); ?>

  </div>

  <script src="<?php echo e(asset('assets/backend/js/dashboard.js')); ?>"></script>

  <?php echo $__env->yieldPushContent('dashboard-script'); ?>


</body>
</html><?php /**PATH /var/www/nep/resources/views/layouts/backend/dashboard_layout.blade.php ENDPATH**/ ?>
<!doctype html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="twitter:card" value="summary">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <meta name="msapplication-TileImage" content="<?php echo e(asset('resources/images/edutok-fav.ico')); ?>" />
    <title><?php echo $__env->yieldContent('title'); ?></title>
    <link rel="icon" href="<?php echo e(asset('favicon.ico')); ?>" sizes="32x32" />
    
    <link rel="stylesheet" href="<?php echo e(asset('resources/css/bootstrap.min.css')); ?>">

    <link href="<?php echo e(asset('resources/css/style.css')); ?>" rel="stylesheet" media="all">
    <link rel="stylesheet" href="<?php echo e(asset('resources/css/custom-style.css')); ?>">

    <link href="<?php echo e(asset('resources/css/print.css')); ?>" rel="stylesheet" media="print">

    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <script src="<?php echo e(asset('resources/js/jquery.min.js')); ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?php echo e(asset('resources/js/bootstrap.bundle.min.js')); ?>"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.8/js/select2.min.js" defer></script>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script> 
    <style>
        #top-admin-nav {
            padding: 0px 10px;
        }

        #top-admin-nav .nav-link,
        #top-admin-nav .navbar-nav .nav-link:hover {
            text-transform: uppercase;
            font-weight: 200;
            font-size: 10px;
        }
        .avtar>a {
            display: flex;
            justify-content: center;
            align-items: center;
            color: #333 !important;
            gap: 10px;
        }

    </style>
     
    <link rel="stylesheet" href="<?php echo e(asset('assets/css/customstyle.css')); ?>" type="text/css"> 
    <link rel="stylesheet" href="<?php echo e(asset('assets/css/take-test-root.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('assets/css/take-test-style.css')); ?>">
    <link href="<?php echo e(asset('resources/css/responsive.css')); ?>" rel="stylesheet" media="screen">

</head>

<body oncopy="return false" oncut="return false" class="<?php echo e(last(request()->segments())); ?>  common-inner-cls" >

<nav class="navbar navbar-light top_nav_bar px-0 general">
    <div class="container d-flex justify-content-between w-100">
         <!-- Left Logo -->
        <div class="ms-5 ml-sm-0">
            <?php  $SchoolDetails = \App\Helpers\Helper::GetSchoolDetails();  ?>

            <?php if(!empty($SchoolDetails)): ?>
                <?php if($SchoolDetails->logo): ?>
                    <?php if(auth()->guard('sstudent')->check()): ?>
                    <a href="<?php echo e(route('student.dashboard')); ?>"></a>
                        <img src="<?php echo e(asset('assets/uploads/logos/' . $SchoolDetails->logo)); ?>" style="height:42px; padding:0;">
                    </a>
                    <?php else: ?>
                    <a href="<?php echo e(route('filldart.dashboard')); ?>">
                        <img src="<?php echo e(asset('assets/uploads/logos/' . $SchoolDetails->logo)); ?>" style="height:42px; padding:0;">
                    </a>
                    <?php endif; ?>
                <?php else: ?>
                    <p>School: <?php echo e($SchoolDetails->school_name); ?> <?php if($SchoolDetails->school_code): ?>| <?php echo e($SchoolDetails->school_code); ?><?php endif; ?></p>
                <?php endif; ?>
            <?php endif; ?>   
        
        </div>
        <!-- Mid-Logo -->
        <?php if(auth()->guard('sstudent')->check()): ?>
            <a class="navbar-brand logo d-md-block d-none" href="<?php echo e(route('student.dashboard')); ?>">
                <img src="<?php echo e(asset('resources/images/gofor-fit-logo.png')); ?>" class="d-inline-block align-top" alt="student">
            </a>
        <?php else: ?>
            <a class="navbar-brand logo d-md-block d-none" href="<?php echo e(route('filldart.dashboard')); ?>">
                <img src="<?php echo e(asset('resources/images/gofor-fit-logo.png')); ?>" class="d-inline-block align-top" alt="others">
            </a>
        <?php endif; ?>
        <!-- Right Side DropDown -->
        <div class="btn-group">
            <div class="user-cred order-md-12">
                <ul class="navbar-nav">

                    

                    <?php if(auth()->guard('web')->guest() && auth()->guard('sstudent')->guest()): ?>
                        <li class="nav-item l_area me-2">
                            <a class="nav-link user-login" href="<?php echo e(route('login')); ?>"><?php echo e(__('Login')); ?></a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item dropdown avtar">
                            <a id="navbarDropdown" class="nav-link dropdown-toggle" href="<?php echo e(route('filldart.dashboard')); ?>" role="button"  data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                            <?php if(auth()->guard('web')->check() && Auth::user()->profile_picture): ?>
                                <img src="<?php echo e(asset('assets/uploads/profilePictures/users/' .Auth::user()->profile_picture)); ?>" class="d-inline-block align-top" height="32" width="32" alt="avtar" style="border-radius: 50%;">
                            <?php elseif(auth()->guard('sstudent')->check() && Auth::guard('sstudent')->user()->profile_picture): ?>
                                <img src="<?php echo e(asset('assets/uploads/profilePictures/student/' .Auth::guard('sstudent')->user()->profile_picture)); ?>" class="d-inline-block align-top" height="32" width="32" alt="avtar" style="border-radius: 50%;">
                            <?php else: ?>
                                <img src="<?php echo e(asset('assets/imgs/icard/boy.png')); ?>" class="d-inline-block align-top" height="32" alt="avtar">
                            <?php endif; ?>  
                                <span class="d-md-block d-none">
                                    <?php if(auth()->guard('web')->check()): ?>                                        
                                        <?php echo e(Auth::user()->name); ?>

                                    <?php elseif(auth()->guard('sstudent')->check()): ?>
                                        <?php echo e(Auth::guard('sstudent')->user()->student_name); ?>

                                    <?php endif; ?>
                                </span>
                            </a>
                            <div class="dropdown-menu user-menu mt-2" aria-labelledby="navbarDropdown">
                                <?php if(auth()->guard('web')->check()): ?>
                                    <?php if(Auth::user()->role_id == '4'): ?>
                                        <a class="dropdown-item" href="<?php echo e(route('update.profile')); ?>"> <?php echo e(__('School Profile')); ?> </a>
                                        <?php if(Auth::user()->role_id == '4' && Auth::user()->id == '974'): ?>
                                            <a class="dropdown-item" href="<?php echo e(route('password.change')); ?>"> <?php echo e(__('Change Password')); ?> </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                    <a class="dropdown-item" href="<?php echo e(url('editprofile')); ?>">
                                        <?php echo e(__('Edit Profile')); ?>

                                    </a>
                                    <?php endif; ?>
                                <?php elseif(auth()->guard('sstudent')->check()): ?>
                                    <a class="dropdown-item" href="<?php echo e(route('student.profile')); ?>">
                                        <?php echo e(__('Edit Profile')); ?>

                                    </a>
                                <?php endif; ?>
                                <a class="dropdown-item last_child" href="<?php echo e(route('logout')); ?>" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                    <?php echo e(__('Logout')); ?>

                                </a>
                                <form id="logout-form" action="<?php echo e(route('logout')); ?>" method="POST" class="d-none">
                                    <?php echo csrf_field(); ?>
                                </form>
                            </div>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

    </div>
</nav>


<!-- Header -->

<!-- Header end -->
<!-- Content section -->
<?php echo $__env->yieldContent('content'); ?>
<!-- Content section end-->
<!-- Footer -->

<?php echo $__env->make('layouts.icsce-master-footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body>

</html><?php /**PATH /var/www/nep/resources/views/layouts/icsce-master-app.blade.php ENDPATH**/ ?>
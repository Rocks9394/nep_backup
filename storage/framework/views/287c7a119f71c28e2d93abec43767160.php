<?php $__env->startPush('style-css'); ?>
<style>
    .box,
    .box:hover,
    .box:focus,
    .box:visited {
        text-decoration: none;
    }

    .sidebar {
        width: 150px;
        min-width: 150px;
        height: 88%;
        overflow-y: auto;
        background: #f8f9fa;
        border-right: 1px solid #e5e5e5;
    }

    .sidebar::-webkit-scrollbar {
        width: 5px;
    }

    .sidebar::-webkit-scrollbar-thumb {
        background: #ccc;
        border-radius: 10px;
    }

    .mobile-sidebar-overlay,
    .mobile-sidebar-header {
        display: none;
    }

    @media (max-width: 768px) {
        .sidebar {
            position: fixed !important;
            top: 0;
            left: 0;
            width: 290px !important;
            min-width: 290px !important;
            height: 100dvh !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #ffffff;
            border: 0;
            transform: translateX(-105%);
            transition: transform .28s ease;
            z-index: 1200;
            overflow-y: auto;
            box-shadow: 10px 0 30px rgba(0,0,0,.18);
        }

        .sidebar.mobile-open {
            transform: translateX(0);
        }

        .mobile-sidebar-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 64px;
            padding: 0 16px 0 20px;
            background: #434386;
            color: #ffffff;
            position: sticky;
            top: 0;
            z-index: 2;
        }

        .mobile-sidebar-header span {
            font-size: 17px;
            font-weight: 600;
            letter-spacing: .2px;
        }

        .mobile-sidebar-close {
            width: 40px;
            height: 40px;
            border: 0;
            border-radius: 9px;
            background: rgba(255,255,255,.14);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            cursor: pointer;
        }

        .mobile-menu-content {
            padding: 2px;
        }

        .sidebar .d-flex {
            width: 100%;
            display: flex !important;
            flex-direction: column !important;
            align-items: stretch !important;
            text-align: left !important;
        }

        .sidebar .d-flex > div {
            width: 100%;
        }

        .sidebar .box {
            width: 100%;
            display: flex !important;
            align-items: center;
            justify-content: flex-start !important;
            gap: 16px;
            min-height: 25px;
            padding: 4px 5px;
            margin: 0 0 4px;
            border-radius: 8px;
            text-decoration: none;
            text-align: left !important;
            transition: background 0.2s ease;
        }

        .sidebar .box:hover,
        .sidebar .box:active {
            background: #f5f5f5;
        }

        .sidebar .box > div {
            width: 42px !important;
            height: 30px !important;
            min-width: 42px !important;
            display: flex !important;
            align-items: center;
            justify-content: center;
            background: transparent !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
        }

        .sidebar .box img {
            width: 32px !important;
            height: 32px !important;
            max-width: 32px !important;
            max-height: 32px !important;
            object-fit: contain;
            background: transparent !important;
            box-shadow: none !important;
            border: none !important;
        }

        .sidebar .box span {
            display: block;
            margin: 0 !important;
            padding: 0 !important;
            color: #2f3542;
            font-size: 14px;
            font-weight: 500;
            line-height: 1.4;
            text-align: left !important;
        }

        .mobile-sidebar-overlay {
            display: block;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.45);
            opacity: 0;
            visibility: hidden;
            transition: opacity .28s ease, visibility .28s ease;
            z-index: 1190;
        }

        .mobile-sidebar-overlay.active {
            opacity: 1;
            visibility: visible;
        }
    }
</style>
<?php $__env->stopPush(); ?>

<div class="mobile-sidebar-overlay" id="mobileSidebarOverlay"></div>

<div class="col-auto sidebar pt-4 pb-4 h-100">
    <div class="mobile-sidebar-header">
        <span>Menu</span>
        <button type="button" class="mobile-sidebar-close" id="mobileSidebarClose" aria-label="Close menu">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <div class="mobile-menu-content">
        <div class="d-flex flex-column justify-content-md-center text-center">

            <?php if((Auth::user()->role_id == '3' && $hasSchools) && (Auth::user()->role_id == '3' && $getActiveTerm)): ?>

                <!-- A. PLANNING & LEARNING -->
                <div>
                    <a href="<?php echo e(route('learn.sports')); ?>" class="box"><div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/Learn-Sports.svg')); ?>"></div><span>Learn Sports</span></a>
                </div>

                <div>
                    <a href="<?php echo e(route('activity.according.to.class')); ?>" class="box"><div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/activities.svg')); ?>"></div><span>Activity Planner</span></a>
                </div>

                <div>
                    <a href="<?php echo e(route('test.videos')); ?>" class="box">
                        <div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/test-demo.svg')); ?>"></div>
                        <span>Battery of Tests</span>
                    </a>
                </div>

                <div>
                    <a href="<?php echo e(route('admin.manual')); ?>" target="_blank" class="box">
                        <div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/trainer-manual2.svg')); ?>"></div>
                        <span>Training Manual</span>
                    </a>
                </div>

                <div>
                    <a href="<?php echo e(route('getactive')); ?>" class="box">
                        <div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/Get-Active.svg')); ?>"></div>
                        <span>Get Active</span>
                    </a>
                </div>

                <!-- B. EXECUTION -->
                <div>
                    <a href="<?php echo e(route('map.sports')); ?>" class="box"><div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/MAP-Students.svg')); ?>"></div><span>Map Students</span></a>
                </div>

                <div>
                    <a href="<?php echo e(route('all-test')); ?>" class="box"><div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/taketest.svg')); ?>"></div><span>Take Test</span></a>
                </div>

                <div data-id="<?php echo e(Auth::user()->role_id); ?>">
                    <a href="<?php echo e(route('fill.dart')); ?>" class="box"><div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/Dart.svg')); ?>"></div><span>Fill DART</span></a>
                </div>

                <!-- C. REPORTS & MONITORING -->
                <div>
                    <a href="<?php echo e(route('viewschooldart')); ?>" data-id="" class="box"><div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/viewDart.svg')); ?>"></div><span>View DART</span></a>
                </div>

                <div>
                    <a href="<?php echo e(route('lowerclasstestsummary')); ?>" class="box"><div>
                        <img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/lc_test-status.svg')); ?>"></div><span>Test Summary <br> (Upto Class-3)</span></a>
                </div>

                <div>
                    <a href="<?php echo e(route('higherclasstestsummary')); ?>" class="box"><div>
                        <img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/hc_test-status.svg')); ?>"></div><span>
                        Test Summary <br> (Class-4 & Above)</span></a>
                </div>

                <div>
                    <a href="<?php echo e(route ('trainer.cwsn.status')); ?>" class="box"><div>
                        <img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/hc_test-status.svg')); ?>"></div><span>CWSN Summary <br> (Class-5 & Above)</span></a>
                </div>
            <?php elseif(Auth::user()->role_id == '4'): ?>

                <!-- School Dashboard -->
                <!-- A. SETTING UP -->
                <div>
                    <a href="<?php echo e(route('schoolDashboard')); ?>" class="box"><div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/Dashboard.svg')); ?>"></div><span>Dashboard</span></a>
                </div>

                <div>
                    <a href="<?php echo e(route('managestudent')); ?>" class="box"><div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/manage-stds.svg')); ?>"></div><span>Manage Students</span></a>
                </div>

                <div>
                    <a href="<?php echo e(route('mapping.trainer')); ?>" class="box"><div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/MAP-Students.svg')); ?>"></div><span>Manage Trainers</span></a>
                </div>

                <div>
                    <a href="<?php echo e(route('mapping.sports')); ?>" class="box"><div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/mapSports.svg')); ?>"></div><span>Map Sports</span></a>
                </div>

                <div>
                    <a href="<?php echo e(route('students-sports-mapping')); ?>" class="box"><div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/activities.svg')); ?>"></div><span>Students Sport Mapping</span></a>
                </div>

                <div>
                    <a href="<?php echo e(route('view.school.admin')); ?>" class="box"><div>
                        <img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/manage-stds.svg')); ?>"></div><span> Delegate Portal Access </span></a>
                </div>

                <!-- B. PLANNING & LEARNING -->
                <div>
                    <a href="<?php echo e(route('learn.sports')); ?>" class="box"><div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/Learn-Sports.svg')); ?>"></div><span>Learn Sports</span></a>
                </div>

                <div>
                    <a href="<?php echo e(route('activity.according.to.class')); ?>" class="box"><div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/activities.svg')); ?>"></div><span>Activity Planner</span></a>
                </div>

                <div>
                    <a href="<?php echo e(route('test.videos')); ?>" class="box">
                        <div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/test-demo.svg')); ?>"></div>
                        <span>Battery of Tests</span>
                    </a>
                </div>

                <div>
                    <a href="<?php echo e(route('admin.manual')); ?>" target="_blank" class="box">
                        <div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/trainer-manual2.svg')); ?>"></div>
                        <span>Training Manual</span>
                    </a>
                </div>

                <div>
                    <a href="<?php echo e(route('getactive')); ?>" class="box">
                        <div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/Get-Active.svg')); ?>"></div>
                        <span>Get Active</span>
                    </a>
                </div>

                <!-- C. EXECUTION & DATA ENTRY -->
                <div>
                    <a href="<?php echo e(route('upload.test.data')); ?>" class="box"><div>
                        <img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/taketest.svg')); ?>"></div><span>Upload Test Data</span></a>
                </div>

                <!-- D. MONITORING & REPORTS -->
                <div>
                    <a href="<?php echo e(route('viewschooldart')); ?>" class="box"><div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/viewDart.svg')); ?>" ></div><span>View DART</span></a>
                </div>

                <div>
                    <a href="<?php echo e(route('fitness.report')); ?>" class="box"><div>
                        <img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/fa.svg')); ?>"></div><span>Assessment Reports</span></a>
                </div>

                <!-- On Development Phase -->
                <?php if(Auth::user()->id == 974 || Auth::user()->id == 995): ?>
                    <div id="activity_gallary">
                        <a href="<?php echo e(route('activity.gallary')); ?>" class="box"><div>
                            <img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/age-report.svg')); ?>"></div><span>Activity Gallery</span></a>
                    </div>
                    <div>
                        <a href="<?php echo e(route('skill.reports')); ?>" class="box"><div>
                            <img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/skills-report.svg')); ?>"></div><span>Skill Report</span></a>
                    </div>
                <?php endif; ?>

                <div>
                    <a href="<?php echo e(route ('lowerclasstestsummary')); ?>" class="box"><div>
                        <img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/lc_test-status.svg')); ?>"></div><span>Test Summary <br> (Upto Class-3)</span></a>
                </div>

                <div>
                    <a href="<?php echo e(route ('higherclasstestsummary')); ?>" class="box"><div>
                        <img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/hc_test-status.svg')); ?>"></div><span>
                        Test Summary <br> (Class-4 & Above)</span></a>
                </div>

                <div>
                    <a href="<?php echo e(route ('trainer.cwsn.status')); ?>" class="box"><div>
                        <img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/hc_test-status.svg')); ?>"></div><span>CWSN Summary <br> (Class-5 & Above)</span></a>
                </div>

                

            <?php else: ?>
                <div>
                    <a href="<?php echo e(route('members.details')); ?>" class="box">
                        <div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/top-performers.svg')); ?>"></div>
                        <span>Members Details</span>
                    </a>
                </div>
                <div>
                    <a href="<?php echo e(route('learn.sports')); ?>" class="box">
                        <div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/Learn-Sports.svg')); ?>"></div>
                        <span>Learn Sports</span>
                    </a>
                </div>
                <div>
                    <a href="<?php echo e(route('getactive')); ?>" class="box">
                        <div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/Get-Active.svg')); ?>"></div>
                        <span>Get Active</span>
                    </a>
                </div>
                <div>
                    <a href="<?php echo e(route('test.videos')); ?>" class="box">
                        <div><img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/test-demo.svg')); ?>"></div>
                        <span>Battery of Tests</span>
                    </a>
                </div>

            <?php endif; ?>

            
            <?php if(Auth::user()->role_id == '8'): ?>
                <?php $__empty_1 = true; $__currentLoopData = $dashboardModules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $module): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div>
                        <a href="<?php echo e(route($module->route_name)); ?>" class="box"><div>
                            <img class="img-fluid" alt="<?php echo e($module->name); ?>" src="<?php echo e(asset('uploads/icons/'.$module->icon)); ?>"></div><span><?php echo e($module->name); ?> </span></a>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <div class="alert alert-warning text-center mt-4 fixed-bottom">
                        <h6>No Modules Assigned</h6>
                        <p>Please contact your school administration to have your modules assigned.</p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php /**PATH /var/www/nep/resources/views/fill-darts/layouts/sidebar.blade.php ENDPATH**/ ?>
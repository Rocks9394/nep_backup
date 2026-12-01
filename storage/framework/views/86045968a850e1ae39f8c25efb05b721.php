 
<?php $__env->startSection('title', $title); ?>
<?php $__env->startSection('content'); ?>

<style>
    html, body {
        height: 100%;
        margin: 0;
        overflow: hidden;
    }
    .box,
    .box:hover,
    .box:focus,
    .box:visited {
        text-decoration: none;
    }
	.stat-card {
        border-radius: 6px;
        padding: 5px 10px;
        color: #fff;
        height: 100px;
        display: flex;
        align-items: center;
    }
    .stat-content {
        width: 70%;
    }
    .stat-card.green { background: #039a48; }
    .stat-card.yellow { background: #ffcb08; }
    .stat-card.blue { background: #007ec6; }
    .stat-card.red { background: #ec0000; }
    .student-breakdown {
        display: block;
        color: #fff;
        font-size: 14px;
        line-height: 1.1;
    }

    .stat-content h3 {
        font-size: 32px;
        font-weight: 700;
        margin: 0;
        color: #fff;
    }

    .stat-content p {        
        color: #fff;
        font-size: 1rem;
        text-transform: uppercase;
        margin: 5px 0 0;
    }
    .stat-icon i {
        font-size: 60px;
        opacity: 0.4;
        transition: transform 0.3s ease, opacity 0.3s ease;
    }
    .stat-icon {
        width: 30%;
        display: flex;
        justify-content: center;
        align-items: center; 
    }
    .stat-card:hover .stat-icon i {
        transform: scale(1.1);
        opacity: 0.7;
    }

    .counter {
        font-size: 2.4rem;
        font-weight: 700;
        margin-top: 10px;
    }
    .stat-card:hover {
        transform: scale(1.05);
    }
    .container-fluid {
        height: 100vh;
        display: flex;
        flex-direction: column;
    }

    .container-fluid > .row {
        flex: 1;
        overflow: hidden;
    }
    .sidebar {
        width: 150px;
        min-width: 150px;
        height: 88%;
        overflow-y: auto;
        background: #f8f9fa;
        border-right: 1px solid #e5e5e5;
    }
    .main-content {
        height: 88%;
        overflow-y: auto;
    }
    .sidebar::-webkit-scrollbar {
        width: 5px;
    }

    .sidebar::-webkit-scrollbar-thumb {
        background: #ccc;
        border-radius: 10px;
    }
    .card-text { font-size: 29px; text-align: center; margin-top: 20px; }
    .card-title { text-align: center; margin-top: 23px; }
    .table thead th { background:#434386; color:#fff; border-bottom:0; }
    .students_count { display:flex; justify-content:center; gap:15px; margin-top:16px; }
    .students_count p { font-weight:500; }

	.card-title {
		font-size: 1rem;
		text-transform: uppercase;
	}

    .btn.btn-sm{
        color: #2a1808 !important;
    }

    .btn.btn-sm:hover{
        color: #ff7800 !important;
    }
    

	.counter {
		font-size: 2.5rem;
		font-weight: 700;
	}

    .card {
        padding: 15px;
        margin-bottom: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .ttl{
        font-size: 16px;
        font-weight: 600;
        color: #333
    }

    #mapChart {
        width: 100%;     /* or any width you want */
        height: 360px;
        position: relative;
        overflow: hidden; 
    }
    #mapTooltip{
        position: absolute;
        display: none;
        background: #fff;
        border: 1px solid #ccc;
        padding: 10px 12px;
        border-radius: 6px;
        font-size: 13px;
        box-shadow: 0 2px 2px rgba(0,0,0,0.05);
        pointer-events: none;
        z-index: 1000;
    }
    #indiaMap {
        width: 100%;
        height: 100%;
    }
    #indiaMap svg {
        width: 100%;
        height: 100%;
        display: block;
        object-fit: contain;
    }

    #indiaMap svg path {
        transition: fill 0.3s ease;
        cursor: pointer;
    }

    .map-legend {
        position: absolute;
        bottom: 20px;
        right: 10px;
        background: #fff;
        padding: 2px 5px;
        border-radius: 6px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
        z-index: 1 !important;
        min-width: 120px;
    }

    .legend-item {
        display: flex;
        align-items: center;
        margin-bottom: 1px;
        font-size: 11px;

    }

    .legend-item:last-child {
        margin-bottom: 0;
    }

    .legend-item span {
        width: 10px;
        height: 10px;
        display: inline-block;
        margin-right: 5px;
        border-radius: 2px;
    }
   .loader-overlay {
        position: absolute;
        top: 40%;
        left: 50%;
        transform: translateX(-50%);
        display: flex;
        flex-direction: column;
        align-items: center;
        z-index: 1 !important;
        pointer-events: none;
    }

    .loader-overlay .pulse {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        position: relative;
        margin-bottom: 8px;
    }

    .loader-overlay .pulse::before,
    .loader-overlay .pulse::after {
        content: "";
        position: absolute;
        inset: 0;
        border-radius: 50%;
        border: 6px solid #000;
        animation: pulseRing 1.2s ease-out infinite;
    }

    .loader-overlay .pulse::after {
        animation-delay: 0.8s;
        opacity: 0.5;
    }

    @keyframes pulseRing {
        0% { transform: scale(0.3); opacity: 0.9; }
        100% { transform: scale(1.2); opacity: 0; }
    }

    .loader-overlay p {
        margin: 0;
        font-weight: 500;
        font-size: 14px;
        color: #333;
    }
	.marquee-container {
		width: 100%;
		overflow: hidden;
		background: #f5f5f5;
		padding: 10px 0;
		font-weight: 500;
		background-color: #ff8000;
		color: #fff;
		padding: 4px;
	}

	.marquee {
		display: inline-block;
		white-space: nowrap;
		animation: scroll-left 15s linear infinite;
		
	}

	.marquee span {
		display: inline-block;
		padding-left: 100%;
	}
    .select-terms{
        height: 35px;
        margin-left: 10px;
    }
    .term-select{
        border-color: var(--org-color);
        height: 100%;
        padding: 2px;
        border-radius:5px;
        color: var(--org-color);
    }

	/* Animation */
	@keyframes scroll-left {
		0% {
			transform: translateX(0%);
		}
		100% {
			transform: translateX(-100%);
		}
	}

	/* Pause on hover */
	.marquee-container:hover .marquee {
		animation-play-state: paused;
	}

	@media only screen and (max-width: 768px) {
		.map-legend {
			display: none;
		}
	}
    .highcharts-credits{
        pointer-events: none;
    }


    /* =========================================================
       MOBILE NAVIGATION - 768px AND BELOW
    ========================================================= */
    .mobile-topbar,
    .mobile-sidebar-overlay,
    .mobile-sidebar-header,
    .mobile-bottom-nav {
        display: none;
    }

    @media (max-width: 768px) {

        html, body {
            height: auto;
            min-height: 100%;
            overflow-x: hidden;
            overflow-y: auto;
        }

        /* Top controls: hamburger + term in one aligned row */
        .mobile-topbar {
            display: flex;
            align-items: center;
            gap: 14px;
            width: 100%;
            height: 64px;
            padding: 10px 14px;
            background: #ffffff;
            border-bottom: 1px solid #ececec;
            position: sticky;
            top: 0;
            z-index: 0;
            justify-content: space-between;
        }

        .mobile-menu-toggle {
            width: 42px;
            height: 42px;
            min-width: 42px;
            border: 0;
            border-radius: 10px;
            background: #434386;
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            cursor: pointer;
            box-shadow: 0 3px 10px rgba(67,67,134,.22);
        }

        .mobile-term-wrapper {
            width: 50%;
            margin-left: auto;  
        }

        .mobile-term-select {
            width: 100%;
            height: 42px;
            border: 1px solid var(--org-color);
            border-radius: 8px;
            background: #ffffff;
            color: var(--org-color);
            padding: 0 12px;
            font-size: 14px;
            font-weight: 500;
            outline: none;
        }

        /* Hide desktop term selector on mobile */
        .main-content .select-terms {
            display: none;
        }

        /* Main layout */
        .container-fluid {
            height: auto;
            min-height: calc(100vh - 64px);
            display: block;
        }

        .container-fluid > .row {
            display: block;
            overflow: visible;
        }

        .main-content {
            width: 100% !important;
            height: auto;
            min-height: calc(100vh - 64px);
            overflow: visible;
            /*padding: 15px 15px 92px !important;*/
        }

        /* Drawer */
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

        /* Existing sidebar items become clean horizontal rows */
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

        /* Overlay */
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

        /* Bottom navigation */
        .mobile-bottom-nav {
            display: flex;
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            height: 70px;
            background: #ffffff;
            border-top: 1px solid #e9e9e9;
            box-shadow: 0 -4px 16px rgba(0,0,0,.09);
            z-index: 1100;
            padding-bottom: env(safe-area-inset-bottom);
        }

        .bottom-nav-item {
            position: relative;
            flex: 1;
            min-width: 0;
            height: 70px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0px;
            padding: 5px 2px;
            color: #666;
            text-decoration: none;
            font-size: 9px;
            font-weight: 500;
            line-height: 1.0;
            text-align: center;
        }

        .bottom-nav-item span {
		    font-size: 12px;
		}

        .bottom-nav-item img {
            width: 50px;
            height: 50px;
            object-fit: contain;
        }

        .bottom-nav-item.active {
            color: #434386;
            font-weight: 700;
        }

        .bottom-nav-item.active::before {
            content: "";
            position: absolute;
            top: 0;
            width: 28px;
            height: 3px;
            border-radius: 0 0 5px 5px;
            background: #434386;
        }

        /* Dashboard cards */

        .main-content{
        	padding-top: 0px !important;
        }

        .stat-card.blue { margin-right: -11px !important; }
        .stat-card.green { margin-left: -11px !important; }
        .stat-card.yellow {  margin-right: -11px !important; }
        .stat-card.red { margin-left: -11px !important; }


        .stat-card {
            height: 90px;
        }

        .stat-content h3 {
            font-size: 24px;
        }

        .stat-content p {
            font-size: 12px;
            margin-top: 3px;
        }

        .stat-icon i {
            font-size: 40px;
        }

        #skillFilter {
            width: 140px !important;
            margin-left: 0 !important;
        }
    }

</style>

<?php if(Auth::user()->role_id == '4'): ?>
	<div class="marquee-container">
		<div class="marquee">
		<span><strong>Important Notice: </strong>Please check the highlighted students in the Manage Student module and update their details.</span>
		</div>
	</div>
<?php elseif(Auth::user()->role_id == '3'): ?>
	<div class="marquee-container">
		<div class="marquee">
		<span><strong>Important Notice: </strong>Kindly update your profile details (email, mobile number, and date of birth) in the Edit Profile section. If all details are already updated, please ignore this notice.</span>
		</div>
	</div>
<?php endif; ?>


<?php if(session('show_profile_update_popup')): ?>
	<script>
		document.addEventListener("DOMContentLoaded", function() {
			Swal.fire({
				title: 'Profile Update Required',
				text: 'Kindly update your profile.',
				icon: 'warning',
				confirmButtonText: 'Update Now',
				cancelButtonText: 'Skip',
				showCancelButton: true,
				allowOutsideClick: false
			}).then((result) => {
				if (result.isConfirmed) {
					window.location.href = "<?php echo e(session('profile_update_route')); ?>";
				}
			});
		});
	</script>
<?php endif; ?>

<!-- MOBILE TOP BAR -->
<div class="mobile-topbar">
    <button type="button" class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Open menu">
        <i class="fas fa-bars"></i>
    </button>

    <div class="mobile-term-wrapper">
        <select name="term_id" id="mobileTerm" class="mobile-term-select">
            <?php $__currentLoopData = $terms; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $term): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($term->academic_year); ?>|<?php echo e($term->id); ?>"
                    <?php echo e($selectedTerm == $term->id ? 'selected' : ''); ?>>
                    <?php echo e($term->academic_year); ?> | <?php echo e($term->term_name); ?>

                </option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </div>
</div>

<div class="mobile-sidebar-overlay" id="mobileSidebarOverlay"></div>

<div class="container-fluid">
    <div class="row">

        <!-- SIDEBAR -->
        <div class="col-auto sidebar pt-4 pb-4">
            <div class="mobile-sidebar-header">
                <span>Menu</span>
                <button type="button" class="mobile-sidebar-close" id="mobileSidebarClose" aria-label="Close menu">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="mobile-menu-content">
                <div class="d-flex flex-column justify-content-md-center text-center">
            
                <?php  $getActiveTerm = \App\Helpers\Helper::getActiveTerm();  ?>

                    
	                    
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
					<?php endif; ?>

					<!-- School Dashboard -->
                    <?php if(Auth::user()->role_id == '4'): ?>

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
                                <a  href="<?php echo e(route('activity.gallary')); ?>"  class="box" ><div>
                                <img class="img-fluid" alt="" src="<?php echo e(asset('uploads/icons/age-report.svg')); ?>"></div><span>Activity Gallery</span></a>
                            </div>
                           <div>
                                <a  href="<?php echo e(route('skill.reports')); ?>"  class="box" ><div>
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

                     
					    <!-- Future Development Phase -->
						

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



        <!-- MAIN DASHBOARD -->
        <div class="col pt-3 pb-4 mb-5 main-content">
            <div class="row mb-3">
                <div class="col">
                    
                </div>
                <div class="col-auto">
                    <div class="select-terms">
                        <select name="term" id="term" class="term-select">
                            <?php $__currentLoopData = $terms; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $term): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($term->academic_year); ?>|<?php echo e($term->id); ?>"
                                    <?php echo e($selectedTerm == $term->id ? 'selected' : ''); ?>>
                                    <?php echo e($term->academic_year); ?> | <?php echo e($term->term_name); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                </div>
            </div>
            <!-- CHARTS -->
			<div class="row g-3 mb-4">
				<div class="col-lg-3 col-6">
					<div class="stat-card blue">
                        <div class="stat-content">
                            <p>Registered Students</p>
                            <h3 class="counter" data-target="<?php echo e($totalStudents); ?>">0</h3>
                            <small class="student-breakdown">Normal: <?php echo e($normalStudents); ?> | CWSN: <?php echo e($cwsnStudents); ?></small>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>                    
                </div>
                <div class="col-lg-3 col-6">
					<div class="stat-card green">
                        <div class="stat-content">                       
                            <p>Completed</p>
                            <h3 class="counter" data-target="<?php echo e($totalCompleted); ?>">0</h3>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                    </div>                    
                </div>  
				<div class="col-lg-3 col-6">
					<div class="stat-card yellow">
                        <div class="stat-content">
                            <p>In Progress</p>
                            <h3 class="counter" data-target="<?php echo e($totalOngoing); ?>">0</h3>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-hourglass-half"></i>
                        </div>
                    </div>                    
                </div>
				<div class="col-lg-3 col-6">
					<div class="stat-card red">
                        <div class="stat-content">
                            <p>Not Started</p>
                            <h3 class="counter" data-target="<?php echo e($totalYetToStart); ?>">0</h3>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-hourglass-start"></i>
                        </div>
                    </div>                    
                </div>                
				              
			</div>


            <div class="row g-3 mb-4">                
			    <div class="col-12 col-md-6">
                    <div class="card shadow p-2" style="height:400px;">
                        <div class="card-header ttl">Health Indicator</div>
                        <div class="card-body p-2">
                            <canvas id="healthSummaryChart"></canvas>
                        </div>
                    </div>
                </div>
                <?php if($hasNormalStudents): ?>
				<div class="col-12 col-md-6">
                  <div class="card shadow p-2" style="height:400px;">   
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span class="ttl">Fitness Indicator</span>

                        <select id="skillFilter" class="form-select form-select-sm" style="width: 180px; margin-left:120px;">
                            <option value="">All Skills (Combined)</option>
                            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $skill): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($skill); ?>"><?php echo e($skill); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="card-body p-2">
                        <canvas id="skillLevelChart"></canvas>
                    </div>
                  </div>
                </div>

                <?php elseif($hasCwsnStudents): ?>
                <div class="col-12 col-md-6">
                    <?php echo $__env->make('fill-darts.cwsn-fitness-indicator-card', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
                <?php endif; ?>

            </div>


            <?php if($hasNormalStudents && count($categories) > 0): ?>
                <div class="row g-3 mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div id="skillChart" style="height: 500px;"></div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if($hasCwsnStudents): ?>
            <div class="row g-3 mb-4">
                <div class="col-12 <?php echo e($hasNormalStudents ? 'col-md-6' : ''); ?>">
                    <div class="card shadow p-2" style="height:<?php echo e($hasNormalStudents ? '400px' : '500px'); ?>;">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span class="ttl">CWSN Skill Analysis</span>
                            <button
                                id="cwsnSkillAnalysisViewAll"
                                type="button"
                                class="btn btn-sm btn-outline-primary"
                                style="display:none;"
                                data-toggle="modal"
                                data-target="#cwsnSkillAnalysisModal"
                                aria-controls="cwsnSkillAnalysisModal"
                            >View all</button>
                        </div>
                        <div id="cwsnSkillAnalysisStatus" class="small text-muted px-2 pt-2" role="status"></div>
                        <div class="card-body p-2" style="display:flex; flex-direction:column; min-height:0; overflow:hidden;">
                            <div id="cwsnSkillAnalysisScroll" style="flex:1 1 auto; max-height:<?php echo e($hasNormalStudents ? '252px' : '374px'); ?>; min-height:0; overflow-y:auto;">
                                <div id="cwsnSkillAnalysisChartContainer" style="position:relative; min-height:252px;">
                                    <canvas id="cwsnSkillAnalysisChart" aria-label="CWSN skill analysis by test and fitness zone"></canvas>
                                </div>
                            </div>

                            
                            <div id="cwsnSkillAnalysisAxisFooter" aria-hidden="true" style="flex:none; margin-top:auto; display:none; justify-content:space-between; background:#fff; color:#666; font-size:12px; line-height:34px;">
                                <span>0%</span>
                                <span>20%</span>
                                <span>40%</span>
                                <span>60%</span>
                                <span>80%</span>
                                <span>100%</span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php if($hasNormalStudents): ?>
                    <div class="col-12 col-md-6">
                        <?php echo $__env->make('fill-darts.cwsn-fitness-indicator-card', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="modal fade" id="cwsnSkillAnalysisModal" tabindex="-1" role="dialog" aria-labelledby="cwsnSkillAnalysisModalTitle" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="cwsnSkillAnalysisModalTitle">CWSN Skill Analysis - All Tests</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div style="height:60vh; min-height:280px; max-height:600px; display:flex; flex-direction:column; overflow:hidden;">
                                <div id="cwsnSkillAnalysisModalScroll" style="flex:1; min-height:0; overflow-y:auto;">
                                    <div id="cwsnSkillAnalysisModalChartContainer" style="position:relative; min-height:252px;">
                                        <canvas id="cwsnSkillAnalysisModalChart" aria-label="CWSN skill analysis for all tests"></canvas>
                                    </div>
                                </div>
                                <div id="cwsnSkillAnalysisModalAxisFooter" aria-hidden="true" style="flex:none; margin-top:auto; display:none; justify-content:space-between; background:#fff; color:#666; font-size:12px; line-height:20px;">
                                    <span>0%</span>
                                    <span>20%</span>
                                    <span>40%</span>
                                    <span>60%</span>
                                    <span>80%</span>
                                    <span>100%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            

            <?php endif; ?>


            

            <!-- <div class="row g-3 mb-4">
                <div class="col-md-12">
                    <div class="card">
                        <div id="spiderChart" style="height: 500px;"></div>
                    </div>
                </div>
            </div> -->

			<!-- contry status  -->
			<div class="row g-3 mb-4 position-relative" id="loaderRow">
                <div class="loader-overlay">
                    <div class="pulse"></div>
                </div>

                <!-- Cards -->
                <div class="col-md-6">
                    <div class="card">
                        <div id="dd" style="height: 400px;"></div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card">
                        <h5 class="card-title text-center mt-2 mb-3 text-dark">State-wise Health Map</h5>
                        <div id="mapChart">
                            <div id="indiaMap">
                                <?php echo file_get_contents(public_path('assets/uploads/map.svg')); ?>

                            </div>
                            <div class="map-legend mt-3"></div>
                            <div id="mapTooltip"></div>
                        </div>
                    </div>
                </div> 
            </div>

        </div>

    </div>
</div>


<?php if(Auth::user()->role_id == '3' && $hasSchools && $getActiveTerm): ?>
<div class="mobile-bottom-nav">
    <a href="<?php echo e(route('fill.dart')); ?>" class="bottom-nav-item <?php echo e(request()->routeIs('fill.dart') ? 'active' : ''); ?>">
        <img src="<?php echo e(asset('uploads/icons/Dart.svg')); ?>" alt="Fill DART">
        <span>Fill DART</span>
    </a>

    <a href="<?php echo e(route('map.sports')); ?>" class="bottom-nav-item <?php echo e(request()->routeIs('map.sports') ? 'active' : ''); ?>">
        <img src="<?php echo e(asset('uploads/icons/MAP-Students.svg')); ?>" alt="Map Students">
        <span>Map Student</span>
    </a>

    <a href="<?php echo e(route('all-test')); ?>" class="bottom-nav-item <?php echo e(request()->routeIs('all-test') ? 'active' : ''); ?>">
        <img src="<?php echo e(asset('uploads/icons/taketest.svg')); ?>" alt="Take Test">
        <span>Take Test</span>
    </a>

    <a href="<?php echo e(route('activity.according.to.class')); ?>" class="bottom-nav-item <?php echo e(request()->routeIs('activity.according.to.class') ? 'active' : ''); ?>">
        <img src="<?php echo e(asset('uploads/icons/activities.svg')); ?>" alt="Activity Planner">
        <span>Activity</span>
    </a>
</div>
<?php endif; ?>


<?php if(!$hasSchools && Auth::user()->role_id == 3): ?>
  <div class="alert alert-warning text-center mt-4 fixed-bottom" >
    <h4>No School Assigned</h4>
    <p>Please contact your school administrator to activate your account.</p>
  </div>
  	

<?php endif; ?>


<!-- School Selection Modal -->
<?php if($hasSchools): ?>

    <?php if(Auth::user()->role_id == 3 && !Session::get('SelectSchoolId')): ?>
	<div class="modal fade" id="exampleModal" tabindex="-1" data-backdrop='static' role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered model-md" role="document">
		    <div class="modal-content">
		      <div class="modal-header">
		        <h5 class="modal-title" id="exampleModalLabel">Choose your school</h5>
		      </div>  
			  
		     <div class="modal-body">
			   <form method="get" name="trainer_select_school" id="trainer_select_school_id" action="<?php echo e(route('filldart.dashboard')); ?>">
					<select name="select_school_id" required class="form-select form-select-lg form-control mx-0 w-100" aria-label=".form-select-lg example">
						<option value="">Select </option>
						  <?php $__currentLoopData = $SchoolTrainers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
							<option value="<?php echo e($val->id); ?>"><?php echo e($val->school_name); ?></option>
						  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
					</select>
					<div class="modal-footer p-0 mt-4 border-0">
						<div class="col-auto p-0">
							<button type="submit" class="btn btn-primary px-4">Save</button>
						</div>
					</div>
				</form>
		      </div>	
		  </div>
		</div>
	</div>

	<script>
	$(window).on('load', function() {
		$('#exampleModal').modal('show');
	});  

    </script>
  <?php endif; ?>
<?php endif; ?>


<!-- Highcharts core -->
<!-- <script src="https://code.highcharts.com/highcharts.js"></script>
<script src="https://code.highcharts.com/modules/exporting.js"></script>
<script src="https://code.highcharts.com/modules/export-data.js"></script>
<script src="https://code.highcharts.com/modules/accessibility.js"></script>
<script src="https://code.highcharts.com/highcharts-more.js"></script>
<script src="https://code.highcharts.com/modules/packed-bubble.js"></script>
<script src="https://code.highcharts.com/modules/no-data-to-display.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script> -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script src="https://code.highcharts.com/highcharts.js"></script>
<script src="https://code.highcharts.com/modules/accessibility.js"></script>
<script src="https://code.highcharts.com/modules/exporting.js"></script>
<script src="https://code.highcharts.com/modules/export-data.js"></script>
<script src="https://code.highcharts.com/highcharts-more.js"></script>
<script src="https://code.highcharts.com/modules/packed-bubble.js"></script>
<script src="https://code.highcharts.com/modules/no-data-to-display.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0"></script>

<script>

    document.addEventListener('DOMContentLoaded', function () {
        const termSelects = document.querySelectorAll('#term, #mobileTerm');

        termSelects.forEach(function(termSelect) {
            if (!termSelect) return;

            termSelect.addEventListener('change', function () {
                const selectedValue = this.value;
                const url = new URL(window.location.href);

                url.searchParams.set('term_id', selectedValue);
                window.location.href = url.toString();
            });
        });

        const menuToggle = document.getElementById('mobileMenuToggle');
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.getElementById('mobileSidebarOverlay');
        const closeButton = document.getElementById('mobileSidebarClose');

        function openSidebar() {
            if (!sidebar || !overlay) return;
            sidebar.classList.add('mobile-open');
            overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeSidebar() {
            if (!sidebar || !overlay) return;
            sidebar.classList.remove('mobile-open');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }

        if (menuToggle) menuToggle.addEventListener('click', openSidebar);
        if (closeButton) closeButton.addEventListener('click', closeSidebar);
        if (overlay) overlay.addEventListener('click', closeSidebar);

        document.querySelectorAll('.sidebar .box').forEach(function(item) {
            item.addEventListener('click', closeSidebar);
        });

        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                closeSidebar();
            }
        });
    });

    document.addEventListener('DOMContentLoaded', function() {
        // counter 
		const counters = document.querySelectorAll('.counter');
		counters.forEach(counter => {
			const updateCount = () => {
				const target = +counter.getAttribute('data-target');
				const count = +counter.innerText.replace(/,/g, '');
				const increment = Math.ceil(target / 100);

				if (count < target) {
					const newCount = count + increment;
					counter.innerText = newCount.toLocaleString();
					setTimeout(updateCount, 20);
				} else {
					counter.innerText = target.toLocaleString();
				}
			};
			updateCount();
		});
        // --- Skill Levels Chart in % with count tooltips ---
        
        const skillCategories = <?php echo json_encode($categories, 15, 512) ?>;
        const skillSeries     = <?php echo json_encode($chartSeries, 15, 512) ?>;
        const levelNames = <?php echo json_encode($levelNames, 15, 512) ?>;
        const matrix = <?php echo json_encode($matrix, 15, 512) ?>; 
        const nationalFitnessApiUrl = <?php echo json_encode(route('api.national-fitness-data'), 15, 512) ?>;
        const cwsnFitnessApiUrl = <?php echo json_encode(route('api.cwsn-fitness-analytics'), 15, 512) ?>;
        const schoolIndicatorRankingsApiUrl = <?php echo json_encode(route('api.school-indicator-rankings'), 15, 512) ?>;
        const academicYear = <?php echo json_encode($academicYear, 15, 512) ?>;
        const selectedTermId = <?php echo json_encode($selectedTerm, 15, 512) ?>;
        const categories = <?php echo json_encode($categories, 15, 512) ?>;
        const levelColors = <?php echo json_encode($levelColors, 15, 512) ?>;
        const hasNormalStudents = <?php echo json_encode($hasNormalStudents, 15, 512) ?>;
        const hasCwsnStudents = <?php echo json_encode($hasCwsnStudents, 15, 512) ?>;

        let chart;
        let nationalFitnessResponse = null;
        let nationalFitnessRequestId = 0;

        function getData(selectedSkill = '') {
            const result = {};

            Object.keys(matrix).forEach(termId => {
                let dataObjects;

                if (!selectedSkill) {
                    // total per level across all skills
                    const totalPerLevel = levelNames.map(level => {
                        let total = 0;
                        categories.forEach(skill => {
                            total += (matrix[termId]?.[skill]?.[level] || 0);
                        });
                        return total;
                    });

                    const totalAll = totalPerLevel.reduce((a,b) => a+b, 0);

                    dataObjects = totalPerLevel.map(val => ({
                        percent: totalAll ? ((val / totalAll) * 100).toFixed(1) : 0,
                        count: val
                    }));

                } else {
                    const skillData = levelNames.map(level =>
                        matrix[termId]?.[selectedSkill]?.[level] || 0
                    );

                    const skillTotal = skillData.reduce((a,b) => a+b, 0);

                    dataObjects = skillData.map(val => ({
                        percent: skillTotal ? ((val / skillTotal) * 100).toFixed(1) : 0,
                        count: val
                    }));
                }

                result[termId] = dataObjects;
            });

            return result;
        }

        function getNationalFitnessData(selectedSkill = '') {
            if (
                !nationalFitnessResponse ||
                nationalFitnessResponse.academic_year !== academicYear ||
                (nationalFitnessResponse.skill || '') !== selectedSkill ||
                !nationalFitnessResponse.total_results
            ) return null;

            return levelNames.map(level =>
                Number(nationalFitnessResponse.levels[level]?.percentage || 0)
            );
        }

        function renderChart(selectedSkill = '') {
            const dataByTerm = getData(selectedSkill);
            const ctx = document.getElementById('skillLevelChart');

            const termKeys = Object.keys(dataByTerm).sort((a, b) => a - b);
            const termLabels = termKeys.map((key, index) =>
                index === termKeys.length - 1 ? 'Current Term' : 'Previous Term'
            );

            const datasets = termKeys.map((termId, index) => {
                const dataObjects = dataByTerm[termId];

                return {
                    label: termLabels[index],
                    data: dataObjects.map(d => parseFloat(d.percent)),
                    counts: dataObjects.map(d => d.count),
                    backgroundColor: levelNames.map(l => {
                        const base = levelColors[l] || '#000';
                        return index === termKeys.length - 1 ? base : base + '88';
                    })
                };
            });
            const nationalPercentages = getNationalFitnessData(selectedSkill);
            if (nationalPercentages) {
                datasets.push({
                    label: 'National',
                    type: 'line',
                    data: nationalPercentages,
                    borderColor: '#141352',
                    backgroundColor: '#141352',
                    borderWidth: 3,
                    fill: false,
                    tension: 0.4,
                    pointStyle: 'circle',
                    pointBorderColor: '#ffc300',
                    pointRadius: 5,
                    order: -1
                });
            }

            if (chart) {
                chart.data.labels = levelNames;
                chart.data.datasets = datasets;
                chart.update();
                return;
            }

            chart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: levelNames,
                    datasets: datasets
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            stacked: false,
                            title: { display: true, text: 'Levels (L1 - L7)' },
                            grid: { display: false }
                        },
                        y: {
                            beginAtZero: true,
                            title: { display: true, text: 'Students (%)' },
                            ticks: {
                                callback: val => val + '%'
                            },
                            grid: { display: false }
                        }
                    },
                    plugins: {
                        legend: { display: true },
                        tooltip: {
                            callbacks: {
                                title: function(context) {
                                    return context[0].dataset.label;
                                },

                                label: function(context) {
                                    const label = context.label;
                                    const percent = context.parsed.y;
                                    if (context.dataset.type === 'line') {
                                        return `${label}: ${percent}%`;
                                    }
                                    const count = context.dataset.counts?.[context.dataIndex];

                                    return `${label}: ${count} Students (${percent}%)`;
                                }
                            }
                        }
                    }
                }
            });
        }

        async function loadNationalFitnessData(selectedSkill = '') {
            const requestId = ++nationalFitnessRequestId;
            const params = new URLSearchParams({ academic_year: academicYear });
            nationalFitnessResponse = null;
            renderChart(selectedSkill);

            if (selectedSkill) {
                params.set('skill', selectedSkill);
            }

            try {
                const response = await fetch(`${nationalFitnessApiUrl}?${params.toString()}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin'
                });
                if (!response.ok) {
                    throw new Error(`National fitness API returned HTTP ${response.status}`);
                }

                const result = await response.json();
                if (requestId !== nationalFitnessRequestId) {
                    return;
                }
                if (
                    result.academic_year !== academicYear ||
                    (result.skill || '') !== selectedSkill ||
                    !result.levels
                ) {
                    throw new Error('National fitness API returned an invalid response');
                }

                if (!result.total_results) {
                    console.warn('No national fitness results found for this selection.', {
                        academicYear,
                        selectedSkill
                    });
                    return;
                }

                nationalFitnessResponse = result;
                renderChart(selectedSkill);
            } catch (error) {
                if (requestId !== nationalFitnessRequestId) {
                    return;
                }

                console.error('Failed to load national fitness data:', error);
            }
        }

        if (hasNormalStudents) {
            document.getElementById('skillFilter').addEventListener('change', function () {
                loadNationalFitnessData(this.value);
            });
            loadNationalFitnessData();
        }


        /* CWSN Graph for CWSN Repesentation */
        const cwsnSkillAnalysis = <?php echo json_encode($cwsnSkillAnalysis, 15, 512) ?>;
        const cwsnSkillAnalysisCanvas = document.getElementById('cwsnSkillAnalysisChart');
        const cwsnSkillAnalysisStatus = document.getElementById('cwsnSkillAnalysisStatus');
        const cwsnSkillAnalysisChartContainer = document.getElementById('cwsnSkillAnalysisChartContainer');
        const cwsnSkillAnalysisScroll = document.getElementById('cwsnSkillAnalysisScroll');
        const cwsnSkillAnalysisAxisFooter = document.getElementById('cwsnSkillAnalysisAxisFooter');
        const cwsnSkillAnalysisViewAll = document.getElementById('cwsnSkillAnalysisViewAll');
        const cwsnSkillAnalysisModal = document.getElementById('cwsnSkillAnalysisModal');
        const cwsnSkillAnalysisModalCanvas = document.getElementById('cwsnSkillAnalysisModalChart');
        const cwsnSkillAnalysisModalChartContainer = document.getElementById('cwsnSkillAnalysisModalChartContainer');
        const cwsnSkillAnalysisModalScroll = document.getElementById('cwsnSkillAnalysisModalScroll');
        const cwsnSkillAnalysisModalAxisFooter = document.getElementById('cwsnSkillAnalysisModalAxisFooter');
        const cwsnSkillOutcomeColors = {
            NI: '#ec0000',
            AFZ: '#efdf00',
            HFZ: '#039a48'
        };
        function renderCwsnSkillAnalysisChart(canvas, scrollContainer, chartContainer, axisFooter, labels, datasets) {
            chartContainer.style.height = `${Math.max(252, labels.length * 42)}px`;
            axisFooter.style.display = 'flex';

            const axisFooterPlugin = {
                id: 'cwsnSkillAxisFooter',
                afterLayout(chart) {
                    const scrollbarWidth = scrollContainer.offsetWidth - scrollContainer.clientWidth;
                    axisFooter.style.marginLeft = `${chart.chartArea.left}px`;
                    axisFooter.style.marginRight =
                        `${chart.width - chart.chartArea.right + scrollbarWidth}px`;
                }
            };

            return new Chart(canvas, {
                type: 'bar',
                data: { labels, datasets },
                plugins: [ChartDataLabels, axisFooterPlugin],
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            beginAtZero: true,
                            max: 100,
                            stacked: true,
                            title: { display: false, text: 'Students (%)' },
                            ticks: { display: false, stepSize: 20 },
                            grid: { display: false }
                        },
                        y: {
                            stacked: true,
                            grid: { display: false }
                        }
                    },
                    plugins: {
                        legend: { display: false, position: 'bottom' },
                        tooltip: {
                            callbacks: {
                                label(context) {
                                    if (context.dataset.label === 'No records') {
                                        return `${context.label}: No test records`;
                                    }

                                    const count = context.dataset.counts[context.dataIndex];
                                    return `${context.dataset.label}: ${count} Students (${context.parsed.x}%)`;
                                }
                            }
                        },
                        datalabels: {
                            anchor: 'center',
                            align: 'center',
                            color: '#fff',
                            font: { weight: 'bold', size: 10 },
                            display: context =>
                                context.dataset.data[context.dataIndex] >= 30,
                            formatter: (value, context) => context.dataset.label
                        }
                    }
                }
            });
        }

        if (
            cwsnSkillAnalysisCanvas &&
            cwsnSkillAnalysisStatus &&
            cwsnSkillAnalysisChartContainer &&
            cwsnSkillAnalysisScroll &&
            cwsnSkillAnalysisAxisFooter &&
            cwsnSkillAnalysisViewAll &&
            cwsnSkillAnalysisModal &&
            cwsnSkillAnalysisModalCanvas &&
            cwsnSkillAnalysisModalChartContainer &&
            cwsnSkillAnalysisModalScroll &&
            cwsnSkillAnalysisModalAxisFooter &&
            cwsnSkillAnalysis.labels.length > 0
        ) {
            const cwsnSkillAnalysisSourceDatasets = Object.entries(cwsnSkillAnalysis.datasets);
            const cwsnSkillAnalysisIndexesWithResults = cwsnSkillAnalysis.labels
                .map((_, index) => index)
                .filter(index => cwsnSkillAnalysisSourceDatasets.some(([, summary]) => summary.counts[index] > 0));
            const showTestsWithoutResults = !hasNormalStudents;
            const cwsnSkillAnalysisIndexesToShow = showTestsWithoutResults
                ? cwsnSkillAnalysis.labels
                    .map((_, index) => index)
                    .sort((firstIndex, secondIndex) => {
                        const firstHasRecords = Number(cwsnSkillAnalysis.recordCounts[firstIndex] || 0) > 0;
                        const secondHasRecords = Number(cwsnSkillAnalysis.recordCounts[secondIndex] || 0) > 0;

                        return Number(secondHasRecords) - Number(firstHasRecords);
                    })
                : cwsnSkillAnalysisIndexesWithResults;
            const visibleTestLimit = showTestsWithoutResults ? 9 : 6;

            if (cwsnSkillAnalysisIndexesToShow.length === 0) {
                cwsnSkillAnalysisStatus.textContent = 'No valid CWSN fitness results are available for this school and term.';
            } else {
                const buildCwsnSkillDatasets = indexes => {
                    const datasets = cwsnSkillAnalysisSourceDatasets.map(([outcome, summary]) => ({
                        label: outcome,
                        data: indexes.map(index => summary.percentages[index]),
                        counts: indexes.map(index => summary.counts[index]),
                        backgroundColor: cwsnSkillOutcomeColors[outcome]
                    }));

                    if (showTestsWithoutResults) {
                        datasets.push({
                            label: 'No records',
                            data: indexes.map(index =>
                                Number(cwsnSkillAnalysis.recordCounts[index] || 0) === 0 ? 100 : 0
                            ),
                            counts: indexes.map(() => 0),
                            backgroundColor: '#b8bec7'
                        });
                    }

                    return datasets;
                };
                const cwsnSkillAnalysisLabelsToShow = cwsnSkillAnalysisIndexesToShow
                    .map(index => cwsnSkillAnalysis.labels[index]);
                const cwsnSkillDatasets = buildCwsnSkillDatasets(cwsnSkillAnalysisIndexesToShow);
                const hasMoreCwsnSkillAnalysisTests =
                    cwsnSkillAnalysisIndexesToShow.length > visibleTestLimit;

                cwsnSkillAnalysisStatus.textContent = '';
                if (hasMoreCwsnSkillAnalysisTests) {
                    cwsnSkillAnalysisViewAll.textContent =
                        `View all (${cwsnSkillAnalysisIndexesToShow.length})`;
                    cwsnSkillAnalysisViewAll.style.display = 'inline-block';
                } else {
                    cwsnSkillAnalysisViewAll.style.display = 'none';
                }

                renderCwsnSkillAnalysisChart(
                    cwsnSkillAnalysisCanvas,
                    cwsnSkillAnalysisScroll,
                    cwsnSkillAnalysisChartContainer,
                    cwsnSkillAnalysisAxisFooter,
                    cwsnSkillAnalysisLabelsToShow,
                    cwsnSkillDatasets
                );

                if (hasMoreCwsnSkillAnalysisTests) {
                    let cwsnSkillAnalysisModalChart;

                    $(cwsnSkillAnalysisModal).on('shown.bs.modal', function () {
                        if (!cwsnSkillAnalysisModalChart) {
                            cwsnSkillAnalysisModalChart = renderCwsnSkillAnalysisChart(
                                cwsnSkillAnalysisModalCanvas,
                                cwsnSkillAnalysisModalScroll,
                                cwsnSkillAnalysisModalChartContainer,
                                cwsnSkillAnalysisModalAxisFooter,
                                cwsnSkillAnalysisIndexesToShow
                                    .map(index => cwsnSkillAnalysis.labels[index]),
                                buildCwsnSkillDatasets(cwsnSkillAnalysisIndexesToShow)
                            );
                        } else {
                            cwsnSkillAnalysisModalChart.resize();
                        }
                    });
                }
            }
        } else if (cwsnSkillAnalysisStatus) {
            cwsnSkillAnalysisStatus.textContent = 'No benchmark-supported CWSN fitness tests are configured.';
        }

        const cwsnTestFilter = document.getElementById('cwsnTestFilter');
        const cwsnFitnessStatus = document.getElementById('cwsnFitnessStatus');
        const cwsnFitnessCanvas = document.getElementById('cwsnFitnessChart');
        let cwsnFitnessChart;
        let cwsnFitnessRequestId = 0;

        function renderCwsnFitnessChart(result) {
            const labels = result.categories;
            const termSummaries = [
                { label: 'Previous Term', summary: result.previous, shade: 'light' },
                { label: 'Current Term', summary: result.current, shade: 'dark' },
                ...(result.national
                    ? [{ label: 'National', summary: result.national, line: true }]
                    : [])
            ];
            const colors = {
                NI: { light: '#f4c7ca', dark: '#e86d75' },
                AFZ: { light: '#ffe6ad', dark: '#f4bd49' },
                HFZ: { light: '#b8e3c5', dark: '#55ae73' },
                'Not Calculated': { light: '#d9dce1', dark: '#8b929d' }
            };
            const datasets = termSummaries.map(({ label, summary, shade, line }) => ({
                label,
                type: line ? 'line' : 'bar',
                data: labels.map(category => Number(summary.categories[category]?.percentage || 0)),
                counts: labels.map(category => Number(summary.categories[category]?.count || 0)),
                backgroundColor: line
                    ? '#141352'
                    : labels.map(category => colors[category][shade]),
                borderColor: line ? '#141352' : undefined,
                borderWidth: line ? 3 : undefined,
                pointStyle: line ? 'circle' : undefined,
                pointBorderColor: line ? '#ffc300' : undefined,
                pointRadius: line ? 5 : undefined,
                fill: false,
                tension: line ? 0.4 : undefined,
                order: line ? -1 : 1
            }));

            if (cwsnFitnessChart) {
                cwsnFitnessChart.data.labels = labels;
                cwsnFitnessChart.data.datasets = datasets;
                cwsnFitnessChart.update();
                return;
            }

            cwsnFitnessChart = new Chart(cwsnFitnessCanvas, {
                type: 'bar',
                data: { labels, datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            title: { display: true, text: 'CWSN fitness outcome' },
                            grid: { display: false }
                        },
                        y: {
                            beginAtZero: true,
                            title: { display: true, text: 'Students (%)' },
                            ticks: { callback: value => `${value}%` },
                            grid: { display: false }
                        }
                    },
                    plugins: {
                        legend: { display: true },
                        tooltip: {
                            callbacks: {
                                label(context) {
                                    const count = context.dataset.counts[context.dataIndex];
                                    return `${context.label}: ${count} Students (${context.parsed.y}%)`;
                                }
                            }
                        }
                    }
                }
            });
        }

        async function loadCwsnFitnessAnalytics() {
            const testId = cwsnTestFilter.value;
            if (!testId) {
                cwsnFitnessStatus.textContent = 'No benchmark-supported CWSN fitness tests are configured.';
                return;
            }

            const requestId = ++cwsnFitnessRequestId;
            cwsnFitnessStatus.textContent = 'Loading CWSN fitness results...';

            try {
                const params = new URLSearchParams({
                    term_id: String(selectedTermId),
                    test_id: testId
                });
                const response = await fetch(`${cwsnFitnessApiUrl}?${params.toString()}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin'
                });
                if (!response.ok) {
                    throw new Error(`CWSN fitness API returned HTTP ${response.status}`);
                }

                const result = await response.json();
                if (requestId !== cwsnFitnessRequestId) {
                    return;
                }
                if (
                    String(result.test_id) !== String(testId) ||
                    !Array.isArray(result.categories) ||
                    !result.current?.categories ||
                    !result.previous?.categories ||
                    (!result.national && !result.national_error) ||
                    (result.national && !result.national.categories)
                ) {
                    throw new Error('CWSN fitness API returned an invalid response');
                }

                renderCwsnFitnessChart(result);
                const statusMessages = [];
                if (result.national_error) {
                    statusMessages.push(result.national_error);
                }
                if (!result.current.total_results) {
                    statusMessages.push('No valid CWSN results are available for this selection in the selected term.');
                }
                cwsnFitnessStatus.textContent = statusMessages.join(' ');
            } catch (error) {
                if (requestId !== cwsnFitnessRequestId) {
                    return;
                }

                console.error('Failed to load CWSN fitness analytics:', error);
                cwsnFitnessStatus.textContent = 'Unable to load CWSN fitness analytics.';
            }
        }

        if (cwsnTestFilter && cwsnFitnessStatus && cwsnFitnessCanvas) {
            cwsnTestFilter.addEventListener('change', loadCwsnFitnessAnalytics);
            loadCwsnFitnessAnalytics();
        }

        const schoolIndicatorRankingsStatus = document.getElementById('schoolIndicatorRankingsStatus');
        const schoolIndicatorRankingsBody = document.getElementById('schoolIndicatorRankingsBody');
        let schoolIndicatorRankingsRequestId = 0;

        function renderSchoolIndicatorRankings(rankings) {
            const rankingGroups = [];

            if (hasNormalStudents) {
                rankingGroups.push(
                    { label: 'Health Indicator - Normal students', data: rankings.health.normal },
                    { label: 'Fitness Indicator', data: rankings.fitness.normal }
                );
            }

            if (hasCwsnStudents) {
                rankingGroups.push(
                    { label: 'Health Indicator - CWSN students', data: rankings.health.cwsn },
                    { label: 'CWSN Fitness Indicator', data: rankings.cwsn_fitness.cwsn }
                );
            }

            const skillFilter = document.getElementById('skillFilter');
            const cwsnSelectedTest = cwsnTestFilter?.selectedOptions[0]?.textContent?.trim();
            if (hasNormalStudents && skillFilter?.value) {
                rankingGroups.find(group => group.label === 'Fitness Indicator').label =
                    `Fitness Indicator - ${skillFilter.selectedOptions[0].textContent.trim()}`;
            }
            if (hasCwsnStudents && cwsnSelectedTest && cwsnTestFilter.value !== 'all') {
                rankingGroups.find(group => group.label === 'CWSN Fitness Indicator').label =
                    `CWSN Fitness Indicator - ${cwsnSelectedTest}`;
            }

            const scopes = [
                ['national', 'National'],
                ['regional', 'Regional'],
                ['zonal', 'Zonal']
            ];
            schoolIndicatorRankingsBody.replaceChildren();

            rankingGroups.forEach(group => {
                scopes.forEach(([scopeKey, scopeLabel]) => {
                    const ranking = group.data[scopeKey];
                    const row = document.createElement('tr');
                    const indicatorCell = document.createElement('td');
                    const scopeCell = document.createElement('td');
                    const rankCell = document.createElement('td');
                    const percentageCell = document.createElement('td');

                    indicatorCell.textContent = group.label;
                    scopeCell.textContent = ranking.location
                        ? `${scopeLabel} - ${ranking.location}`
                        : scopeLabel;
                    if (ranking.rank !== null) {
                        rankCell.textContent = `#${ranking.rank} of ${ranking.total_schools} schools`;
                    } else if (scopeKey !== 'national' && !ranking.location) {
                        rankCell.textContent = `Unavailable - school ${scopeKey} is not configured`;
                    } else {
                        rankCell.textContent = 'Unavailable - no comparable results';
                    }

                    percentageCell.textContent = ranking.positive_percentage === null
                        ? '—'
                        : `${ranking.positive_percentage}% (${ranking.positive_count}/${ranking.total_results})`;

                    row.append(indicatorCell, scopeCell, rankCell, percentageCell);
                    schoolIndicatorRankingsBody.appendChild(row);
                });
            });

            schoolIndicatorRankingsStatus.textContent = '';
        }

        async function loadSchoolIndicatorRankings() {
            if (!schoolIndicatorRankingsStatus || !schoolIndicatorRankingsBody) {
                return;
            }

            const requestId = ++schoolIndicatorRankingsRequestId;
            schoolIndicatorRankingsStatus.textContent = 'Loading school rankings...';
            const params = new URLSearchParams({
                term_id: String(selectedTermId),
                cwsn_test_id: cwsnTestFilter?.value || 'all'
            });
            const skillFilter = document.getElementById('skillFilter');
            if (skillFilter?.value) {
                params.set('skill', skillFilter.value);
            }

            try {
                const response = await fetch(`${schoolIndicatorRankingsApiUrl}?${params.toString()}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin'
                });
                if (requestId !== schoolIndicatorRankingsRequestId) {
                    return;
                }
                if (!response.ok) {
                    throw new Error(`School ranking API returned HTTP ${response.status}`);
                }

                const result = await response.json();
                if (requestId !== schoolIndicatorRankingsRequestId) {
                    return;
                }
                if (
                    Number(result.term_id) !== Number(selectedTermId) ||
                    !result.rankings?.health?.normal ||
                    !result.rankings?.health?.cwsn ||
                    !result.rankings?.fitness?.normal ||
                    !result.rankings?.cwsn_fitness?.cwsn
                ) {
                    throw new Error('School ranking API returned an invalid response');
                }

                renderSchoolIndicatorRankings(result.rankings);
            } catch (error) {
                if (requestId !== schoolIndicatorRankingsRequestId) {
                    return;
                }

                console.error('Failed to load school indicator rankings:', error);
                schoolIndicatorRankingsStatus.textContent = 'Unable to load school rankings.';
            }
        }

        if (schoolIndicatorRankingsStatus && schoolIndicatorRankingsBody) {
            document.getElementById('skillFilter')?.addEventListener('change', loadSchoolIndicatorRankings);
            cwsnTestFilter?.addEventListener('change', loadSchoolIndicatorRankings);
            loadSchoolIndicatorRankings();
        }



		// api data in high chart 
        const stateCodeMap = {
            "Andhra Pradesh": "INAP",
            "Arunachal Pradesh": "INAR",
            "Assam": "INAS",
            "Bihar": "INBR",
            "Chhattisgarh": "INCT",
            "Goa": "INGA",
            "Gujarat": "INGJ",
            "Haryana": "INHR",
            "Himachal Pradesh": "INHP",
            "Jharkhand": "INJH",
            "Karnataka": "INKA",
            "Kerala": "INKL",
            "Madhya Pradesh": "INMP",
            "Maharashtra": "INMH",
            "Manipur": "INMN",
            "Meghalaya": "INML",
            "Mizoram": "INMZ",
            "Nagaland": "INNL",
            "Odisha": "INOR",
            "Punjab": "INPB",
            "Rajasthan": "INRJ",
            "Sikkim": "INSK",
            "Tamil Nadu": "INTN",
            "Telangana": "INTG",
            "Tripura": "INTR",
            "Uttar Pradesh": "INUP",
            "Uttarakhand": "INUT",
            "West Bengal": "INWB",
            "Delhi": "INDL",
            "Andaman and Nicobar Islands": "INAN",
            "Chandigarh": "INCH",
            "Dadra and Nagar Haveli": "INDH",
            "Daman and Diu": "INDD",
            "Jammu and Kashmir": "INJK",
            "Ladakh": "INLA",
            "Lakshadweep": "INLD",
            "Puducherry": "INPY"
        };
        const stateData = {};
        
        const tooltip = document.getElementById("mapTooltip");
		if (!tooltip) return;
       
        const FitnessMapUrl = "https://nep.goforfit.in/api/states-fitness-data";
        const localStorageKey = "FitnessMapData";

        // Try to get data from localStorage first
        let FitnessMap = JSON.parse(localStorage.getItem(localStorageKey)) || [];

        if (FitnessMap.length) {
            buildOverallHealthChart(FitnessMap);
            buildIndiaMap(FitnessMap);
            renderIndiaMap();
            renderPieChart();
            document.getElementsByClassName('loader-overlay')[0].style.display = 'none';
        } else {
            fetch(FitnessMapUrl, {
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(response => {
                if (!response.ok) throw new Error(`API response not OK: ${response.status}`);
                return response.json();
            })
            .then(result => {
                document.getElementsByClassName('loader-overlay')[0].style.display = 'none';
                FitnessMap = result?.stateData ?? result?.data?.stateData ?? [];

                if (!FitnessMap.length) {
                    document.getElementById('dd').innerHTML = 'No data available';
                } else {
                    // Save in localStorage
                    localStorage.setItem(localStorageKey, JSON.stringify(FitnessMap));

                    buildOverallHealthChart(FitnessMap);
                    buildIndiaMap(FitnessMap);
                    renderIndiaMap();
                    renderPieChart();
                }
            })
            .catch(error => {
                console.error("Could not load mapdata API:", error);
            });
        }

        function buildOverallHealthChart(FitnessMap) {
            const overallHealthData = { UW:0, N:0, OW:0, OB:0 };
            FitnessMap.forEach(state => {
                overallHealthData.UW += parseInt(state.UW) || 0;
                overallHealthData.N  += parseInt(state.N)  || 0;
                overallHealthData.OW += parseInt(state.OW) || 0;
                overallHealthData.OB += parseInt(state.OB) || 0;
            });

            const healthCategories = ['UW','N','OW','OB'];
            const pieData = healthCategories.map(cat => ({
                name: cat,
                y: overallHealthData[cat],
                color: { UW:'#a3d55f', N:'#00953b', OW:'#ffaa62', OB:'#fe4a5d' }[cat]
            }));
        }
        // health pie chart country     
        
        function renderPieChart(){
            if (document.getElementById('dd')) {
                try {
                    const healthCategories = ['UW', 'N', 'OW', 'OB'];

                    const overallHealthData = { UW: 0, N: 0, OW: 0, OB: 0 };
                    FitnessMap.forEach(state => {
                        overallHealthData.UW += parseInt(state.UW) || 0;
                        overallHealthData.N  += parseInt(state.N)  || 0;
                        overallHealthData.OW += parseInt(state.OW) || 0;
                        overallHealthData.OB += parseInt(state.OB) || 0;
                    });

                    const pieData = healthCategories.map(cat => ({
                        name: cat,
                        y: overallHealthData[cat],
                        color: (() => {
                            // Set your colors for each category
                            const colors = { UW:'#6bc04b', N:'#039a48', OW:'#ffcb08', OB:'#ec0000' };
                            return colors[cat] || '#ccc';
                        })()
                    }));

                    // Render pie chart
                    Highcharts.chart('dd', {
                        
                        chart: {
							type: 'pie',
							height: 380,
                            backgroundColor: '#ffffff',
                            plotBackgroundColor: '#ffffff',
							zooming: {
								type: 'xy'
							},
							panning: {
								enabled: true,
								type: 'xy'
							},
							panKey: 'shift'
						},
						title: { 
                            text: 'National Health Indicator',
                            style: {
                                color: '#000000'
                            }
                         },
						tooltip: {
							pointFormat: '{series.name}: <b>{point.percentage:.1f}%</b>'
						},
						plotOptions: {
							pie: {
								allowPointSelect: true,
								cursor: 'pointer',
								dataLabels: [{
									enabled: true,
									distance: 20
								}, 
								{
									enabled: true,
									distance: -40,
									format: '{point.percentage:.1f}%',
									style: {
									fontSize: '1.2em',
									textOutline: 'none',
									opacity: 0.7
									},
									filter: {
									operator: '>',
									property: 'percentage',
									value: 10
									}
								}]
							}
						},
                        series: [{
                            name: 'Students',
                            colorByPoint: true,
                            data: pieData
                        }]
                    });

                } catch (error) {
                    console.error('Overall Health Pie Chart Error:', error);
                    document.getElementById('dd').innerHTML = '<div class="map-error">Error loading overall health pie chart</div>';
                }
            }
        }
        

        // India Map with multiple fallback options

        function buildIndiaMap(FitnessMap){
            FitnessMap.forEach(item => {
                let stateName = item.name;

                const code = stateCodeMap[stateName];

                if (code) {
                    stateData[code] = item;
                }
            });
        }      
              
        function renderIndiaMap(){
            const colors = { 
                UW:'#6bc04b', 
                N:'#039a48', 
                OW:'#ffcb08', 
                OB:'#ec0000' 
            };
            generateLegend();
            document.querySelectorAll("#indiaMap svg path").forEach(path => {
                const code = path.id;
                const data = stateData[code];

                function getDominantColor(data) {
                    if (!data) return '#bbb';

                    const UW = Number(data.UW) || 0;
                    const N  = Number(data.N)  || 0;
                    const OW = Number(data.OW) || 0;
                    const OB = Number(data.OB) || 0;

                    const total = UW + N + OW + OB;
                    if (!total) return '#bbb';

                    const percents = {
                        UW: UW / total,
                        N:  N  / total,
                        OW: OW / total,
                        OB: OB / total
                    };

                    // Find highest percentage category
                    let dominantKey = Object.keys(percents).reduce((a, b) => 
                        percents[a] > percents[b] ? a : b
                    );

                    return colors[dominantKey] + 'CC';
                }

                const baseColor = getDominantColor(data);
                path.dataset.baseColor = baseColor;
                path.style.fill = baseColor;

                path.addEventListener("mouseenter", function () {
                    tooltip.style.display = "block";
                    this.style.fill = baseColor.replace(/CC$/, 'FF');

                    if (!data) {
                        tooltip.innerHTML = `<strong>No data</strong>`;
                    } else {
                        const UW = Number(data.UW) || 0;
                        const N  = Number(data.N)  || 0;
                        const OW = Number(data.OW) || 0;
                        const OB = Number(data.OB) || 0;

                        const total = UW + N + OW + OB;

                        function formatPercent(value) {
                            if (!total) return 'No data';
                            return ((value / total) * 100).toFixed(1) + '%';
                        }

                        tooltip.innerHTML = `
                            <strong>${data.name}</strong><br>
                            UW: ${formatPercent(UW)}<br>
                            N: ${formatPercent(N)}<br>
                            OW: ${formatPercent(OW)}<br>
                            OB: ${formatPercent(OB)}
                        `;
                    }
                });

                path.addEventListener("mousemove", function (e) {
                    const container = document.getElementById("mapChart");
                    const rect = container.getBoundingClientRect();
                    tooltip.style.left = (e.clientX - rect.left + 10) + "px";
                    tooltip.style.top = (e.clientY - rect.top - 40) + "px";
                });

                path.addEventListener("mouseleave", function () {
                    this.style.fill = this.dataset.baseColor;
                    tooltip.style.display = "none";
                });
            });
            function generateLegend() {
                const legendContainer = document.querySelector('.map-legend');
                if (!legendContainer) return;

                const colors = { 
                    UW:'#6bc04b', 
                    N:'#039a48', 
                    OW:'#ffcb08', 
                    OB:'#ec0000' 
                };

                legendContainer.innerHTML = '';

                const labels = {
                    UW: 'UW (Underweight)',
                    N:  'N (Normal)',
                    OW: 'OW (Overweight)',
                    OB: 'OB (Obese)'
                };

                Object.keys(colors).forEach(key => {
                    const item = document.createElement('div');
                    item.className = 'legend-item';

                    item.innerHTML = `
                        <span style="background:${colors[key]}"></span> 
                        ${labels[key]}
                    `;

                    legendContainer.appendChild(item);
                });
            }
        }        

        // School Skill Chart
        const currentTermId = <?php echo json_encode($selectedTerm, 15, 512) ?>;                
        const currentTermSeries = skillSeries.filter(s => s.name.startsWith(`Term ${currentTermId} -`));


        if (document.getElementById('skillChart')) {

            try {

                const chartContainer = document.getElementById('skillChart');
                const isMobile = window.innerWidth <= 767;
                if (isMobile) {
                    chartContainer.innerHTML = '';
                    chartContainer.style.height = 'auto';
                    chartContainer.style.minHeight = '0';
                    const mobileTitle = document.createElement('div');
                    mobileTitle.innerHTML = 'Skill Analysis';
                    mobileTitle.style.width = '100%';
                    mobileTitle.style.textAlign = 'center';
                    mobileTitle.style.fontSize = '18px';
                    mobileTitle.style.fontWeight = '500';
                    mobileTitle.style.color = '#000000';
                    mobileTitle.style.marginBottom = '15px';
                    chartContainer.appendChild(mobileTitle);

                    skillCategories.forEach(function (skillName, skillIndex) {
                        const skillWrapper = document.createElement('div');
                        skillWrapper.className = 'mobile-skill-wrapper';
                        skillWrapper.style.width = '100%';
                        skillWrapper.style.marginBottom = '10px';
                        const skillTitle = document.createElement('div');
                        skillTitle.className = 'mobile-skill-name';
                        skillTitle.innerHTML = skillName;
                        skillTitle.style.width = '100%';
                        skillTitle.style.fontSize = '13px';
                        skillTitle.style.fontWeight = '500';
                        skillTitle.style.color = '#000000';
                        skillTitle.style.marginBottom = '2px';
                        skillTitle.style.textAlign = 'center';
                        const barContainer = document.createElement('div');
                        barContainer.className = 'mobile-skill-bar';
                        barContainer.style.width = '100%';
                        barContainer.style.height = '55px';
                        skillWrapper.appendChild(skillTitle);
                        skillWrapper.appendChild(barContainer);

                        chartContainer.appendChild(skillWrapper);
                        const skillSeries = currentTermSeries.map(function (series) {
                            return {
                                name: series.name,
                                data: [series.data[skillIndex]]
                            };
                        });

                        Highcharts.chart(barContainer, {
                            chart: {
                                type: 'bar',
                                backgroundColor: '#ffffff',
                                height: 55,
                                margin: [0, 0, 0, 0],
                                spacing: [0, 0, 0, 0]
                            },
                            title: {
                                text: null
                            },
                            credits: {
                                enabled: false
                            },
                            exporting: {
                                enabled: false
                            },
                            accessibility: {
                                enabled: false
                            },
                            xAxis: {
                                categories: [''],
                                visible: false
                            },
                            yAxis: {
                                min: 0,
                                max: 100,
                                visible: false,
                                title: {
                                    text: null
                                },
                                gridLineWidth: 0
                            },
                            legend: {
                                enabled: false
                            },
                            tooltip: {
                                formatter: function () {
                                    return `
                                        <b>${skillName}</b><br>
                                        ${this.series.name}:
                                        ${this.y} (${Math.round(this.percentage)}%)
                                    `;
                                }
                            },
                            plotOptions: {
                                series: {
                                    stacking: 'percent',
                                    pointPadding: 0,
                                    groupPadding: 0,
                                    borderWidth: 1,
                                    pointWidth: 32,
                                    dataLabels: {
                                        enabled: true,
                                        formatter: function () {
                                            const level = this.series.name.split(' - ')[1] || this.series.name;
                                            return `${level} (${Math.round(this.percentage)}%)`;
                                        },
                                        style: {
                                            textOutline: 'none',
                                            fontSize: '9px',
                                            fontWeight: '500'
                                        }
                                    },
                                    states: {
                                        inactive: {
                                            opacity: 1
                                        },
                                        hover: {
                                            enabled: false
                                        }
                                    },
                                    point: {
                                        events: {
                                            mouseOver: function () {
                                                const chart = this.series.chart;
                                                chart.series.forEach(function (s) {
                                                    s.group.attr({
                                                        opacity:
                                                            s.index ===
                                                            this.series.index
                                                                ? 1
                                                                : 0.2
                                                    }, this);
                                                }, this);
                                            }
                                        }
                                    },
                                    events: {
                                        mouseOut: function () {
                                            this.chart.series.forEach(function (s) {
                                                s.group.attr({
                                                    opacity: 1
                                                });
                                            });
                                        }
                                    }
                                }
                            },
                            series: skillSeries
                        });
                    });
                } else {
                    Highcharts.chart('skillChart', {
                        chart: {
                            type: 'bar',
                            backgroundColor: '#ffffff',
                            plotBackgroundColor: '#ffffff'
                        },
                        title: {
                            text: 'Skill Analysis',
                            style: {
                                color: '#000000'
                            }
                        },
                        xAxis: {
                            categories: skillCategories,
                            labels: {
                                style: {
                                    fontSize: '13px',
                                    fontWeight: '500',
                                    color: '#000000'
                                }
                            },
                            lineWidth: 0,
                            gridLineWidth: 0
                        },
                        yAxis: {
                            min: 0,
                            labels: {
                                formatter: function () {
                                    return Math.round(this.value);
                                }
                            },
                            gridLineWidth: 0,
                            title: {
                                text: null
                            }
                        },
                        legend: {
                            enabled: false
                        },
                        plotOptions: {
                            series: {
                                stacking: 'percent',
                                pointPadding: 0,
                                groupPadding: 0,
                                borderWidth: 1,
                                dataLabels: {
                                    enabled: true,
                                    formatter: function () {
                                        const level = this.series.name.split(' - ')[1] || this.series.name;
                                        return `${level} (${Math.round(this.percentage)}%)`;
                                    },
                                    style: {
                                        textOutline: 'none',
                                        fontSize: '12px'
                                    }
                                },
                                states: {
                                    inactive: {
                                        opacity: 1
                                    }
                                },
                                point: {
                                    events: {
                                        mouseOver: function () {
                                            const chart = this.series.chart;
                                            chart.series.forEach(function (s) {
                                                s.group.attr({
                                                    opacity:
                                                        s.index ===
                                                        this.series.index
                                                            ? 1
                                                            : 0.2
                                                }, this);
                                            }, this);
                                        }
                                    }
                                },
                                events: {
                                    mouseOut: function () {
                                        this.chart.series.forEach(function (s) {
                                            s.group.attr({
                                                opacity: 1
                                            });
                                        });
                                    }
                                }
                            }
                        },
                        tooltip: {
                            formatter: function () {
                                return `Students: ${this.y} (${Math.round(this.percentage)}%)`;
                            }
                        },
                        series: currentTermSeries
                    });
                }
            } catch (error) {
                console.error('Skill Chart Error:', error);
                document.getElementById('skillChart').innerHTML =
                    '<div class="map-error">Error loading skill chart</div>';
            }
        }

        // School Spider Chart
        const levelCategories = ['L1', 'L2', 'L3', 'L4', 'L5', 'L6', 'L7'];
        function transformData(skillCategories, currentTermSeries) {
            const levelCount = currentTermSeries.length;

            return skillCategories.map((skill, skillIndex) => {
                return {
                    name: skill,
                    data: currentTermSeries.map(level => level.data[skillIndex])
                };
            });
        }
        const transformedSeries = transformData(skillCategories, currentTermSeries);
        if (document.getElementById('spiderChart')) {
            try {
                Highcharts.chart('spiderChart', {
                    chart: {
                        polar: true,
                        type: 'line',
                    },
                    title: {
                        text: 'Skill Analysis',
                        style: {
                            fontSize: '18px',
                            fontWeight: 'bold',
                        }
                    },
                    pane: {
                        size: '90%'
                    },
                    xAxis: {
                        categories: skillCategories,
                        tickmarkPlacement: 'on',
                        lineWidth: 0,
                        labels: {
                            style: {
                                fontSize: '13px',
                                color: '#555'
                            }
                        }
                    },
                    yAxis: {
                        min: 0,
                        // max: 100,
                        tickAmount: 6,
                        gridLineInterpolation: 'polygon',
                        lineWidth: 0,
                        labels: {
                            formatter: function() {
                                return this.value;
                            },
                            style: {
                                fontSize: '11px',
                                color: '#666'
                            }
                        }
                    },
                    legend: {
                        enabled: true,
                        itemStyle: {
                            fontSize: '12px',
                            color: '#333'
                        },
                        labelFormatter: function() {
                            const level = this.name.split(' - ')[1] || this.name;
                            return level;
                        }
                    },
                    plotOptions: {
                        series: {
                            // stacking: null,
                            stacking: 'percent',
                            fillOpacity: 0.25,
                            lineWidth: 2,
                            marker: {
                                radius: 5
                            },
                            dataLabels: {
                                enabled: true,
                                formatter: function() {
                                //    return this.y;
                                    let level = this.series.name.split(' - ').pop();
                                    return `${level} (${Math.round(this.percentage)}%)`;
                                },
                                style: {
                                    fontSize: '11px',
                                    textOutline: 'none',
                                    color: '#222'
                                }
                            },
                            pointPlacement: 'on'
                        }
                    },
                    tooltip: {
                        shared: true,
                        backgroundColor: '#fff',
                        borderColor: '#999',
                        borderRadius: 5,
                        style: {
                            color: '#000'
                        },
                        pointFormatter: function() {
                            let level = this.series.name.split(' - ').pop();
                //             return `<span style="color:${this.color}">\u25CF</span>${level}: ${this.y}<br/>`;
                            return `<span style="color:${this.color}">\u25CF</span>${level}: ${this.y} (${Math.round(this.percentage)}%)<br/>`;
                        }
                    },
                    series: currentTermSeries
                });
            } catch (error) {
                console.error('Skill Chart Error:', error);
                document.getElementById('spiderChart').innerHTML = '<div class="map-error">Error loading skill chart</div>';
            }
        }

        // School Health bar chart with bell curve 

        const healthData      = <?php echo json_encode($healthData, 15, 512) ?>;  
        const healthBreakdown = <?php echo json_encode($healthBreakdown, 15, 512) ?>;
        const nationalPercent = getNationalPercentage(FitnessMap); 
        function getNationalPercentage(FitnessMap) {
            const overallHealthData = { UW: 0, N: 0, OW: 0, OB: 0 };
            FitnessMap.forEach(state => {
                overallHealthData.UW += parseInt(state.UW) || 0;
                overallHealthData.N  += parseInt(state.N)  || 0;
                overallHealthData.OW += parseInt(state.OW) || 0;
                overallHealthData.OB += parseInt(state.OB) || 0;
            });

            const totalNational = Object.values(overallHealthData).reduce((a, b) => a + b, 0);

            const nationalPercent = ['UW', 'N', 'OW', 'OB'].map(cat => {
                return totalNational > 0
                    ? ((overallHealthData[cat] / totalNational) * 100).toFixed(1)
                    : 0;
            });

            return nationalPercent;
        }
        const termKeys = Object.keys(healthData).filter(key => key !== 'labels');
        const termPercent = {};
        termKeys.forEach(termKey => {
            const total = healthData[termKey].reduce((a,b) => a + b, 0);
            termPercent[termKey] = healthData[termKey].map(val =>
                total ? (val / total * 100).toFixed(1) : 0
            );
        });

        const colorsLight = ['#b1dea1', '#82fcb9', '#ffe380', '#ff8080'];
        const colorsDark  = ['#6bc04b', '#039a48', '#ffcb08', '#ec0000'];
        
        const datasets = [
            {
                label: 'Previous Term',
                data: termPercent[termKeys[1]],
                backgroundColor: colorsLight,
                rawCounts: healthData[termKeys[1]],
                rawBreakdown: healthBreakdown[termKeys[1]],
                order: 1
            },
            {
                label: 'Current Term',
                data: termPercent[termKeys[0]],
                backgroundColor: colorsDark,
                rawCounts: healthData[termKeys[0]],
                rawBreakdown: healthBreakdown[termKeys[0]],
                order: 5
            }
        ];

        const drawLineOnTopPlugin = {
            id: 'drawLineOnTop',
            afterDatasetsDraw(chart) {
                chart.data.datasets.forEach((dataset, index) => {
                    if (dataset.type === 'line') {
                        chart.getDatasetMeta(index).controller.draw();
                    }
                });
            }
        };

        // Bell curve dataset remains unchanged
        const bellCurveDataset = {
            label: 'National',
            data: nationalPercent,
            type: 'line',              
            borderColor: '#141352',
            backgroundColor: '#141352',    
            borderWidth: 3,
            fill: false,
            tension: 0.4,              
            pointStyle: 'circle',
            pointBorderColor: '#ffc300',
            pointRadius: 5,
            pointBackgroundColor: '#141352',
            order: 10
        };

        const allDatasets = [...datasets, bellCurveDataset];

        new Chart(document.getElementById('healthSummaryChart'), {
            type: 'bar',
            data: {
                labels: healthData.labels, 
                datasets: allDatasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: true },
                    tooltip: {
                        callbacks: {
                            title: function (context) {
                                return context[0].dataset.label;
                            },

                            label: function (context) {
                                const label = context.label;
                                const percent = context.parsed.y;
                                if (context.dataset.type === 'line') {
                                    return `${label}: ${percent}%`;
                                }
                                const count = context.dataset.rawCounts?.[context.dataIndex];
                                const breakdown = context.dataset.rawBreakdown?.[label] || {};
                                const tooltipLines = [
                                    `${label}: ${count} Students (${percent}%)`,
                                    `Normal: ${breakdown.normal || 0}, CWSN: ${breakdown.cwsn || 0}`
                                ];
                                if (breakdown.other) {
                                    tooltipLines.push(`Unclassified: ${breakdown.other}`);
                                }

                                return tooltipLines;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            display: false
                        },
                        ticks: {
                            callback: function(value) { return value + '%'; }
                        }
                    },
                    x: {
                        stacked: false,
                        grid: {
                            display: false
                        }
                    }
                },
                datasets: {
                    bar: {
                        order: 1
                    },
                    line: {
                        order: 10
                    }
                }
            },
            plugins: [drawLineOnTopPlugin]
        });     
        
    });
</script>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.filldart-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/nep/resources/views/fill-darts/dashboard-new.blade.php ENDPATH**/ ?>
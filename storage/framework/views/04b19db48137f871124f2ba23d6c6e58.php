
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

<div class="">
    <div class="all-chaptr-cards">


     



        <!-- Success message -->
        <div class="container">
            <div class="t-mrg2">
                <div class="all-chaptr-cards filter-bx">
                    <div class="row">
                        <div class="col">
                            <a href="<?php echo e(route('filldart.dashboard')); ?>"  class="back-button">
                                <span class="arrow"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-left-short" viewBox="0 0 16 16">
                                        <path fill-rule="evenodd" d="M12 8a.5.5 0 0 1-.5.5H5.707l2.147 2.146a.5.5 0 0 1-.708.708l-3-3a.5.5 0 0 1 0-.708l3-3a.5.5 0 1 1 .708.708L5.707 7.5H11.5a.5.5 0 0 1 .5.5" />
                                    </svg></span>
                                <!-- <span class="back-txt">Back</span> -->
                            </a>
                            <div class="heading-rw mb-4 mt-0">
                                <h1><?php echo e($title); ?></h1>
                            </div>
                        </div>
                    </div>

                    
                

				<?php echo $data; ?>



                </div>
            </div>
        </div>

    </div>
</div>
</div>




<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.filldart-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/fill-darts/paris-medals1.blade.php ENDPATH**/ ?>
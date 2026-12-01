<?php $__env->startSection('title', 'Goforfit | ' . $title); ?>


<?php $__env->startPush('style-css'); ?>
<style>
    .video_player { height: 400px; display: block; aspect-ratio: 16 / 9; }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<body class="inr-pg">

   <div class="">
      <nav aria-label="breadcrumb">
         <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo e(route('learn.sports')); ?>" > Sports</a></li>
            <li class="breadcrumb-item"><a href="<?php echo e(route('sports.videos', ['sport_id' => $topic_details->sport_id])); ?>"><?php echo e($topic_details->sport_name); ?></a></li> 
            <li class="breadcrumb-item active" aria-current="page"><?php echo e($topic_details->topic); ?></li>
         </ol>
      </nav>
      <div class="container-fluid">
         <div class="concepts-area">
            <div class="row">
               <div class="col-lg-4 col-xl-3 d-none d-sm-none d-md-none d-lg-block">
                  <div class="chapter-menu ms-0 ml-lg-2">
                    <nav id="sidebar">

                        <div class="sidebar-header"> <h1><?php echo e($topic_details->sport_name); ?></h1> </div>

                        <ul class="list-unstyled components">
                            <?php $__currentLoopData = $chapters_details; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $details): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php if( $key === $topic_details->chapter): ?>                                    
                                    <li class="active">
                                        <a href="#chapter-<?php echo e($loop->index); ?>" data-bs-toggle="collapse" data-bs-target="#chapter-<?php echo e($loop->index); ?>" aria-expanded="true" aria-controls="chapter-<?php echo e($loop->index); ?>" class="dropdown-toggle">
                                            <span class="chptr-nm"><?php echo e($key); ?></span> <p><?php echo e($details['chapter_name']); ?></p>
                                        </a>

                                        <ul class="collapse show list-unstyled" id="chapter-<?php echo e($loop->index); ?>">
                                            <?php $__currentLoopData = $details['chapterVideos']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $video): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <?php if($video->topic == $topic_details->topic): ?>
                                                    <li class="active"><a href="#"><?php echo e($video->topic); ?></a></li>
                                                <?php else: ?>
                                                    <li><a href="<?php echo e(route('topics.videos', ['sport_id' =>$video->sport_id ,'topic_id' => $video->id])); ?>" ><?php echo e($video->topic); ?></a></li>
                                                <?php endif; ?>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </ul>
                                    </li>
                                <?php else: ?>
                                    <li>
                                        <a href="#chapter-<?php echo e($loop->index); ?>" data-bs-toggle="collapse" data-bs-target="#chapter-<?php echo e($loop->index); ?>" aria-expanded="false" aria-controls="chapter-<?php echo e($loop->index); ?>" class="dropdown-toggle">
                                            <span class="chptr-nm"><?php echo e($key); ?></span>
                                            <p><?php echo e($details['chapter_name']); ?></p>
                                        </a>

                                        <ul class="collapse list-unstyled" id="chapter-<?php echo e($loop->index); ?>">
                                            <?php $__currentLoopData = $details['chapterVideos']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $video): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <li><a href="<?php echo e(route('topics.videos', ['sport_id' =>$video->sport_id ,'topic_id' => $video->id])); ?>" ><?php echo e($video->topic); ?></a></li>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </ul>
                                    </li>
                                <?php endif; ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>                       
                    </nav>
                  </div>
               </div>




               <a href="concepts.html" class="back-btn">
                  <img src="images/back-arrow.png" alt="">
                  <span class="back-to-chptr">
                     <svg width="24" height="24" xmlns="http://www.w3.org/2000/svg" fill-rule="evenodd" clip-rule="evenodd">
                        <path d="M2.117 12l7.527 6.235-.644.765-9-7.521 9-7.479.645.764-7.529 6.236h21.884v1h-21.883z"></path>
                     </svg>
                     Back to Concepts
                  </span>
               </a>


               <div class="col-xs-12 col-lg-8 col-xl-9">
                  <div class="row">
                     <div class="col">
                        <div class="mt-3 activity-rw heading-rw">
                           <h2><?php echo e($topic_details->topic); ?></h2>
                        </div>
                     </div>
                  </div>

                  <div class="activity-dv">
                    <div class="col-12 col-md-4 col-lg-3 getactive">
                        <div class="mb-4">             
                            <?php
                                $videoUrl = $topic_details->video_url;
                                if (str_contains($videoUrl, 'youtube.com/watch?v=')) {
                                    $videoId = substr($videoUrl, strpos($videoUrl, 'v=') + 2);
                                    $videoUrl = "https://www.youtube.com/embed/" . $videoId;
                                }
                            ?>
                            <iframe class="video_player" src="<?php echo e($videoUrl); ?>" frameborder="0" allowfullscreen></iframe>
                            <div class="card-body"><?php echo e($topic_details->topic); ?></div>
                        </div>   
                    </div>

                    <p>Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.
                        Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Excepteur sint occaecat cupidatat proident, sunt in culpa qui officia deserunt mollit anim id est laborum. Duis
                        aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur.
                    </p>

                  </div>
               </div>
            </div>
         </div>
      </div>
   </div>
</body>
</html>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.filldart-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/nep/resources/views/fill-darts/learn-sports/details.blade.php ENDPATH**/ ?>
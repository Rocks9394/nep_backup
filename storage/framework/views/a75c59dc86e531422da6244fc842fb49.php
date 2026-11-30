
<?php $__env->startSection('title', 'Skills - Goforfit'); ?>

<?php $__env->startSection('content'); ?>

<div class="content-wrapper">
    <section class="content-header">
		<div class="container-fluid">
			<div class="row">
				<div class="col-md-2">
					<h1 class="act-header">Skills</h1>					
					 <a href="<?php echo e(route('admin.skills.create')); ?>" class="create-btn"> <input type="submit" value="Add" class="btn btn-sm btn-success "></a>
				</div>
				<div class="col-md-10">
					
				</div>
			</div>
		</div>
    </section>
	
   
    <section class="content">
  <div class="container-fluid">
	<div class="row">
	  <div class="col-md-12">
      <div class="card"> 
	  
		<div class="card-header filter-head">  
		  <div class="row"> 
				<div class="col-md-12">
				</div>
		  </div>
		</div>
			
         
		  
		  <div class="row"> 
			<div class="col-12 div-count">
				<div class="fltr-count">SkillAreas Found: <span class="no-counts"><span></div>
			</div>
        </div>	
		
        <div class="card-body table-responsive p-0">
         <table class="table table-striped projects table-grid">
              <thead>
                  <tr class="thead-dark">
                    <th scope="col">#</th>
                    <th scope="col">Skill Area</th>
					 <th scope="col">Class</th>
                   
                    <th scope="col">Action</th>
                  </tr>
              </thead>
              <tbody>
              <?php $i=0; ?>
                 <?php $__currentLoopData = $skills; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $skill): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <tr>
                    <th scope="row"><?php echo e(++$i); ?></th>
                    <td>
                        
                      <?php echo e($skill->name); ?>

                              
                      </td>
					   <td>
                        
                      <span class="tag">
					  <?php
						$classes = array_unique(explode(",", $skill->cls));
						if(!empty($classes)){
							foreach($classes as $clss){
								if(!empty($clss)){
									
									$clss = (int) $clss;
									
									echo '<span class="tag">'.$classarr[$clss]["name"].'</span>';
								}
							}
						}
						?>
					  </span>
                              
                      </td>
                       
                   <td>  
            <a  class="btn btn-info btn-xs edit-btn" href="<?php echo e(route('admin.skills.edit',$skill->id)); ?>"> <i class="fas fa-pencil-alt"></i></a>
           <?php /*
            <form action="{{ route('admin.skills.destroy',$skill->id) }}" method="POST">
              @csrf
              @method('DELETE')
             <button  class="btn btn-danger btn-xs delete-btn" type="submit" onclick="return confirm('Do you want to delete ?')"><i class="fa fa-trash" aria-hidden="true"></i>&nbsp;</button>
             </form> */ ?>
			 
			 </td>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
				  
				     
                  </tr>
              </tbody>
          </table>

        <div class="d-flex justify-content-center"></div>
       </div>
      </div>
     </div>
    </div>
   </div>
  </section>  
	
  </div>


<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/admin/skills/index.blade.php ENDPATH**/ ?>
<?php $__env->startSection('title', 'Goforfit | ' . $title); ?>
<?php $__env->startSection('content'); ?>



<style>
    #timer {
      font-size: 30px;
      font-weight: bold;
    }

    #startBtn {
      padding: 10px 20px;
      font-size: 16px;
      cursor: pointer;
      margin-top: 10px;
    }

    #startBtn.paused {
      background-color: red;
      color: white;
      border: none;
      border-radius: 10px;
    }

    #aftertimeUPsId,
    #disqualifiedMsg {
      margin-top: 15px;
      font-size: 20px;
      display: none;
    }

    #aftertimeUPsId {
      color: green;
    }

    #disqualifiedMsg {
      color: red;
      font-weight: bold;
    }
    .hide{
        pointer-events: none;   
        opacity: 0.6;    
        cursor: not-allowed;
    }
  </style>

    <!-- Audio element for the whistle sound -->
    <audio id="whistleSound" src="<?php echo e(asset('assets/audio/whistle.mp3')); ?>"></audio>

<div class="container">
	<div class="t-mrg2 mb-5 pb-5">
		<div class="all-chaptr-cards mb-4" style="margin: 0;">
			<div class="row">
				<?php if (isset($component)) { $__componentOriginal5c84f04e4e4c3f6b2afa5416a6776687 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5c84f04e4e4c3f6b2afa5416a6776687 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.back-button','data' => ['title' => ''.e($title).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('back-button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => ''.e($title).'']); ?>
					 <?php $__env->slot('actionsOutside', null, []); ?> 	
				     <?php $__env->endSlot(); ?>
				 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5c84f04e4e4c3f6b2afa5416a6776687)): ?>
<?php $attributes = $__attributesOriginal5c84f04e4e4c3f6b2afa5416a6776687; ?>
<?php unset($__attributesOriginal5c84f04e4e4c3f6b2afa5416a6776687); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5c84f04e4e4c3f6b2afa5416a6776687)): ?>
<?php $component = $__componentOriginal5c84f04e4e4c3f6b2afa5416a6776687; ?>
<?php unset($__componentOriginal5c84f04e4e4c3f6b2afa5416a6776687); ?>
<?php endif; ?>
			</div>
		</div>
      
        

        <?php
        $type = "fitnessTest";
        ?>

        <?php if (isset($component)) { $__componentOriginal706b9c8089ffebef5e30baabfe74952f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal706b9c8089ffebef5e30baabfe74952f = $attributes; } ?>
<?php $component = App\View\Components\GetStudentList::resolve(['classes' => $classes,'type' => $type,'title' => $title] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('get-student-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\GetStudentList::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal706b9c8089ffebef5e30baabfe74952f)): ?>
<?php $attributes = $__attributesOriginal706b9c8089ffebef5e30baabfe74952f; ?>
<?php unset($__attributesOriginal706b9c8089ffebef5e30baabfe74952f); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal706b9c8089ffebef5e30baabfe74952f)): ?>
<?php $component = $__componentOriginal706b9c8089ffebef5e30baabfe74952f; ?>
<?php unset($__componentOriginal706b9c8089ffebef5e30baabfe74952f); ?>
<?php endif; ?>

        <form class="row" method="POST" name="saveFlamingoRecord" id="save_flamingo_record_id" action="">
          <?php echo e(method_field('post')); ?>

          <?php echo csrf_field(); ?>
        
            <input type="hidden" name="skillReportId" value="<?php echo e($skillReportId); ?>" id="skillReportId">
            <input type="hidden" name="TestTypeMasterID" value="<?php echo e($TestTypeMasterID); ?>">
            <input type="hidden" id="SchoolId" name="SchoolId" value="<?php echo e($SchoolId); ?>">
            <input type="hidden" id="selected_student_id" name="student_id">
            

              <input type="hidden" id="timetaken" name="timetaken">
                      <div class="col-12">
                          <div class="form mb-4">                   
                              <h2 class="mb-3 mt-4 text-center">Flamingo Balance Test Score</h2>
                              <div class="input-group mb-3 text-center">
                                  <span class="form-control single-input">
                                      <label for="pauseCount" class="form-label">Counts</label>
                                      <input type="number" id="pauseCount" name="total_number" class="form-control form-control-lg text-center" value="00" readonly>
                    <input type="hidden" id="disquaId" name="is_disqualify" class="form-control form-control-lg text-center" value="">
                                  </span>
                                  
                              </div>
                
                <div id="disqualifiedMsg" class="text-center mb-3">Disqualified!</div>
                
                              <div id="timer" class="mt-0 mb-3 text-center">00:00:00</div>
                <div class="actions">
                  <a href="javascript:void(0)" id="startBtn" class="btn btn-success py-2 w-100 d-flex justify-content-center mb-3 " style="gap: 10px;">
                    <i class="bi bi-stopwatch"></i><span>Start Timer</span>
                  </a>
				  
				  <?php if(Auth::user()->id == '995'): ?>
				 <!-- <button type="button" id="start-exercise-btn" class="btn btn-warning py-2 w-100 d-flex justify-content-center" 
			onclick="redirectToPython()" style="color: white; font-weight: bold;"> Switch to AI </button> -->
			
			<button type="button" id="start-exercise-btn" class="btn btn-warning py-2 w-100 d-flex justify-content-center" 
			onclick="openAIScreen()" style="color: white; font-weight: bold;"> Switch to AI </button>
				  <?php endif; ?>
                  
                  
                </div>
                
                          </div>
                      </div>
          
          
          <?php
              $id = "flamingo";
          ?>
          <?php if (isset($component)) { $__componentOriginal975df13486653b2536d4cf28028237a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal975df13486653b2536d4cf28028237a0 = $attributes; } ?>
<?php $component = App\View\Components\ResetSubmitBtn::resolve(['id' => $id] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reset-submit-btn'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\ResetSubmitBtn::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal975df13486653b2536d4cf28028237a0)): ?>
<?php $attributes = $__attributesOriginal975df13486653b2536d4cf28028237a0; ?>
<?php unset($__attributesOriginal975df13486653b2536d4cf28028237a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal975df13486653b2536d4cf28028237a0)): ?>
<?php $component = $__componentOriginal975df13486653b2536d4cf28028237a0; ?>
<?php unset($__componentOriginal975df13486653b2536d4cf28028237a0); ?>
<?php endif; ?>				
      </form>	
      
  </div>
</div>

<script>
  const saveBtn = document.getElementById("submit_flamingo");
    window.onload = function() {
        saveBtn.classList.add("hide");

    }
</script>

<script>
  let timer = null;
  let elapsed = 0;
  let pauseCount = 0;
  const totalTime = 60000; // 60 seconds
  const disqualifyLimit = 30000; // 30 seconds
  const display = document.getElementById("timer");
  const startBtn = document.getElementById("startBtn");
  const pauseCountInput = document.getElementById("pauseCount");
  const disqualifiedMsg = document.getElementById("disqualifiedMsg");
  let isDisqualify = document.getElementById("disquaId");
  let lastStartTime = null;

  function updateTimerDisplay(time) {
    let minutes = Math.floor(time / 60000);
    let seconds = Math.floor((time % 60000) / 1000);
    let milliseconds = Math.floor((time % 1000) / 10);

    minutes = minutes < 10 ? '0' + minutes : minutes;
    seconds = seconds < 10 ? '0' + seconds : seconds;
    milliseconds = milliseconds < 10 ? '0' + milliseconds : milliseconds;

    display.innerHTML = `${minutes}:${seconds}:${milliseconds}`;

  }

  startBtn.addEventListener("click", () => {
    // If disqualified, don't allow to start again
    if (isDisqualify.value === 'Yes') return;

    if (timer === null) {
      // Start or resume
      startBtn.innerHTML = '<i class="bi bi-stopwatch"></i><span>Pause Timer</span>';
      startBtn.classList.add("paused");
      lastStartTime = Date.now();

      timer = setInterval(() => {
        const now = Date.now();
        elapsed += now - lastStartTime;
        lastStartTime = now;

        if (elapsed >= totalTime) {
          saveBtn.classList.remove("hide");
          updateTimerDisplay(totalTime);
          clearInterval(timer);
          timer = null;
          startBtn.disabled = true;
          startBtn.innerHTML = '<i class="bi bi-stopwatch"></i><span>Time\'s up</span>';
          startBtn.classList.add("paused");
          isDisqualify.value = 'No';
          return;
        }

        updateTimerDisplay(elapsed);
      }, 10);
    } else {
      // Pause timer
      clearInterval(timer);
      timer = null;
      pauseCount++;
      pauseCountInput.value = pauseCount;
      startBtn.innerHTML = '<i class="bi bi-stopwatch"></i><span>Continue</span>';  
      startBtn.classList.remove("paused");

      // Disqualify check
      if ((elapsed <= disqualifyLimit && pauseCount > 14) || (elapsed <= totalTime && pauseCount > 26) ) {
        saveBtn.classList.remove("hide");
        isDisqualify.value = 'Yes';
        disqualifiedMsg.style.display = "block";
        // timeUpDiv.style.display = "none";
        startBtn.disabled = true;
      }
    }
  });

</script>


<script>
        // Get the button and audio elements
        const button = document.getElementById('startBtn');
        const whistleSound = document.getElementById('whistleSound');

        // Add click event listener to the button
        button.addEventListener('click', () => {
            whistleSound.play().catch(error => {
                console.error('Error playing sound:', error);
            });
        });
</script>



<script>
$(document).ready(function() {
    $('#save_flamingo_record_id').submit(function(e) {
        e.preventDefault(); 
        $('#timetaken').val($('#timer').text());
        
        const studentId = document.getElementById('selected_student_id').value;
        if (!studentId) {
            handleResponseMessages( 'warning',  'Add Student', 'Please select the student');
            return;
        }

        if (elapsed === 0) {
           handleResponseMessages( 'warning',  'Start Timer', 'Please start timer');
           return;
        }
        submitLoader();
        $.ajax({
            url: '<?php echo e(route("flamingo.record.submit")); ?>', // or your route URL
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
              Swal.close();
              $('#save_flamingo_record_id')[0].reset();	
                      handleResponseMessages( 'success',  '', response.message, {
                          confirmText: 'OK',
                          onConfirm: function () {
                              location.reload();
                          }
                      }); 		
                  },
            error: function(xhr) {
              Swal.close();
              let errors = xhr.responseJSON.errors;
              let errorHtml = '<ul>';
              $.each(errors, function(key, value) {
                  errorHtml += '<li>' + value[0] + '</li>';
              });
              errorHtml += '</ul>';
              $('#response').html('<div style="color:red;">' + errorHtml + '</div>');
				
				Swal.fire({
					title: "error!",
					text: response.message,
					icon: "error"
					});
				
            }
        });
    });
});
</script>




<script>

window.addEventListener("message", (event) => {
    const data = event.data;
    if (data.type === "AI_SYNC_DATA") {
        // Set the Counts (Fouls)
        document.getElementById('pauseCount').value = data.fouls;
        // Set the Timer
        document.getElementById('timer').innerText = data.formattedTime;
        // Enable Save button
        elapsed = 60000; // Set this so validation passes
        document.getElementById('submit_flamingo').classList.remove('hide');
    }
});


</script>

</body>
</html>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.icsce-master-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/nep/resources/views/assessor/input-form/flamingo.blade.php ENDPATH**/ ?>
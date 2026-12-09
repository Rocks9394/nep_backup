<?php $__env->startSection('title', 'Goforfit | ' . $title); ?>
<?php $__env->startSection('content'); ?>



<style>
  .preview-img {
    max-width: 100px;
    height: auto;
  }
</style>

<div class="container">
	<div class="t-mrg2 mb-5 pb-5">

		<div class="all-chaptr-cards" style="margin: 0;">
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
		<div class="col">
			<?php if(session('success')): ?>
				<script>
					Swal.fire({
						title: `<?php echo e(session('success')); ?>`,
						icon: "success",
						draggable: true
						});
				</script>
			<?php endif; ?>

			<?php if($errors->any()): ?>
				<div class="alert alert-danger alert-dismissible fade show" role="alert" id="error-alert">
					<ul>
						<?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
							<li><?php echo e($error); ?></li>
						<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
					</ul>
					<button type="button" class="close" data-bs-dismiss="alert">&times;</button>
				</div>
			<?php endif; ?>
		</div>
		<div class="row">
			<div class="col-12">               
				<div class="all-chaptr-cards1 filter-bx1 from__bx mt-4">

					<form id="schoolSelfRegistrationForm" method="post" action="<?php echo e(route('school.profile.update', $schoolData->id)); ?>" enctype="multipart/form-data">
						<?php echo csrf_field(); ?>
						<?php echo method_field('PUT'); ?>
						
						<h2>School Details</h2> 
						<!-- School Code (readonly) -->
						<div class="row">
							<div class="form-group col-md-3">
								<label for="schoolCode">School Code (U-DISE Code) </label>
								<input type="text" class="form-control" id="schoolCode" name="school_code"
									value="<?php echo e($schoolData->school_code); ?>" readonly>
							</div>
							<div class="form-group col-md-9">
								<label for="schoolName">School Name </label>
								<input type="text" class="form-control <?php $__errorArgs = ['schoolName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" 
									id="schoolName" name="school_name" value="<?php echo e(old('school_name', $schoolData->school_name)); ?>" readonly>
								<?php $__errorArgs = ['schoolName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
									<div class="invalid-feedback"><?php echo e($message); ?></div>
								<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
							</div>
						</div>
						<!-- Region, State, District, City -->
						
						<!-- Region -->
						<div class="row">
							<div class="form-group col-md-3">
								<label for="selectRegion">Region </label>
								<select id="selectRegion" name="region" class="form-control <?php $__errorArgs = ['region'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
									<option value="">Select...</option>
									<?php $__currentLoopData = $regions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $region): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
										<option value="<?php echo e($region->name); ?>"
											<?php echo e((old('region') ?? $schoolData->region) == $region->name ? 'selected' : ''); ?>>
											<?php echo e($region->name); ?>

										</option>
									<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
								</select>
								<?php $__errorArgs = ['region'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="invalid-feedback"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
							</div>

							<!-- State -->
							<div class="form-group col-md-3">
								<label for="selectState">State </label>
								<select id="selectState" name="state" class="form-control <?php $__errorArgs = ['state'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
									<option value="">Choose...</option>
									<?php $__currentLoopData = $states; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $state): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
										<option value="<?php echo e($state->id ?? ''); ?>|<?php echo e($state->name); ?>"
											<?php echo e((old('state') ?? $schoolData->state) == $state->name ? 'selected' : ''); ?>>
											<?php echo e($state->name); ?>

										</option>
									<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
								</select>
								<?php $__errorArgs = ['state'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="invalid-feedback"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
							</div>

							<div class="form-group col-md-3">
								<label for="selectDistrict">District <span style="color: red; font-weight: bold;">*</span></label>
								<select id="selectDistrict" name="district" class="form-control <?php $__errorArgs = ['district'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
									<option value="" <?php echo e((old('district') ?? $schoolData->district ?? '') == '' ? 'selected' : ''); ?>>Select</option>
									<?php $__currentLoopData = $districts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $district): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
										<option value="<?php echo e($district->id ?? ''); ?>"
											<?php echo e((old('district') ?? $schoolData->district) == $district->name ? 'selected' : ''); ?>>
											<?php echo e($district->name); ?>

										</option>
									<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
								</select>
								<?php $__errorArgs = ['district'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
									<div class="invalid-feedback"><?php echo e($message); ?></div>
								<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
							</div>

							<!-- City -->
							<div class="form-group col-md-3">
								<label for="city">City </label>
								<input type="text" class="form-control <?php $__errorArgs = ['city'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
									id="city" name="city" value="<?php echo e(old('city', $schoolData->city)); ?>">
								<?php $__errorArgs = ['city'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="invalid-feedback"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
							</div>
						</div>

						<!-- Address -->
						<div class="form-group">
							<label for="schoolAddress">School Address <span class="text-danger">*</span></label>
							<textarea id="schoolAddress" name="school_address" rows="2"  class="form-control <?php $__errorArgs = ['school_address'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"><?php echo e(old('school_address') ?? $schoolData->s_address ?? 'N.A.'); ?></textarea>
							<?php $__errorArgs = ['school_address'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
								<div class="invalid-feedback"><?php echo e($message); ?></div>
							<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
						</div>

						<!-- School Contact-->
						<div class="row">
							<div class="form-group col-md-5">
								<label for="schoolEmail">Email <span class="text-danger">*</span></label>
								<input type="email" class="form-control <?php $__errorArgs = ['schoolEmail'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" id="schoolEmail" name="school_email" value="<?php echo e(old('schoolEmail') ?? $schoolData->s_email ?? ''); ?>" required>
								<?php $__errorArgs = ['school_email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
									<div class="invalid-feedback"><?php echo e($message); ?></div>
								<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
							</div>

							<div class="form-group col-md-4">
								<label for="schoolPhone">School Contact Number <span class="text-danger">*</span></label>
								<input type="text" class="form-control <?php $__errorArgs = ['mobile'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"  id="schoolPhone" name="school_phone" value="<?php echo e(old('school_phone') ?? $schoolData->s_contact ?? ''); ?>">
								<?php $__errorArgs = ['school_phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
									<div class="invalid-feedback"><?php echo e($message); ?></div>
								<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
							</div>

							<div class="form-group col-md-3">
							<label for="schoolShift">Shift <span class="text-danger">*</span></label>
							<select name="school_shift" id="schoolShift" class="form-control <?php $__errorArgs = ['schoolShift'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
								<option value="">Select</option>
								<option value="Morning" <?php echo e((old('schoolShift') ?? $schoolData->shift ?? '') == 'Morning' ? 'selected' : ''); ?>>Morning</option>
								<option value="Evening" <?php echo e((old('schoolShift') ?? $schoolData->shift ?? '') == 'Evening' ? 'selected' : ''); ?>>Evening</option>
							</select>
							<?php $__errorArgs = ['schoolShift'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
								<div class="invalid-feedback"><?php echo e($message); ?></div>
							<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
						</div>

						</div>
						<!-- Website & Logo -->
						<div class="form-group">
							<div class="row align-items-end">
								<div class="col-md-6">
									<label for="schoolWebsite">School Website Address</label>
									<input type="text" class="form-control <?php $__errorArgs = ['website'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" id="schoolWebsite" name="school_url" value="<?php echo e($schoolData->school_url); ?>">
									<?php $__errorArgs = ['school_url'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> 
										<div class="invalid-feedback"><?php echo e($message); ?></div> 
									<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
								</div>

								<div class="col-md-4">
									<label for="imageUpload">Upload Logo</label>
									<input class="form-control <?php $__errorArgs = ['school_logo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" type="file" accept=".jpg,.jpeg,.png" id="imageUpload" name="school_logo" onchange="previewImage(event)">
									<?php $__errorArgs = ['school_logo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
										<div class="invalid-feedback"><?php echo e($message); ?></div>
									<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
								</div>


								<div class="col-md-2">
									<?php if($schoolData->logo): ?>
										<img src="<?php echo e(asset('assets/uploads/logos/' . $schoolData->logo)); ?>" id="imagePreview" class="preview-img img-thumbnail" />
									<?php else: ?> .
										<img id="imagePreview" class="preview-img img-thumbnail d-none" />
									<?php endif; ?>
								</div>					           
							</div>
						</div>

						
						<h2 class="mt-4">Academic Year Details</h2>
								
						<?php
							[$startYear, $endYear] = explode('-', $academicYear);
							$nextAcademicYear = ($startYear + 1) . '-' . ($endYear + 1);
							$academicStart = "$startYear-04-01";
							$academicEnd   = "$endYear-03-31";
						?>

						<div class="row">
							<div class="form-group col-md-4">
								<label>Academic Year</label>
								<select id="academic_year" name="academic_year" class="form-control">
									<option value="<?php echo e($academicYear); ?>"><?php echo e($academicYear); ?></option>
									<option value="<?php echo e($nextAcademicYear); ?>"><?php echo e($nextAcademicYear); ?></option>
								</select>
							</div>

							<div class="form-group col-md-4">
								<label>Start Date</label>
								<input type="date" name="academic_year_start" id="academic_year_start" class="form-control" value="<?php echo e(\Carbon\Carbon::parse($terms[0]->academic_year_start)->format('Y-m-d')); ?>">
							</div>

							<div class="form-group col-md-4">
								<label>End Date</label>
								<input type="date" name="academic_year_end" id="academic_year_end" class="form-control" value="<?php echo e(\Carbon\Carbon::parse($terms[0]->academic_year_end)->format('Y-m-d')); ?>">
							</div>
						</div>

						<h5 class="mt-4">Terms Details</h5>

						<div id="existing-terms" class="current-year-terms">
						<?php $__currentLoopData = $terms ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $term): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
							<div class="row existing-term-row" data-last="<?php echo e($loop->last); ?>">
								<div class="form-group col-md-4">
									<label>Term Name</label>
									<input type="text" name="terms[<?php echo e($index); ?>][term_name]" class="form-control" value="<?php echo e($term->term_name); ?>" readonly>
								</div>
								<div class="form-group col-md-4">
									<label>Start Date</label>
									<input type="date" name="terms[<?php echo e($index); ?>][start_date]" class="form-control" value="<?php echo e(\Carbon\Carbon::parse($term->term_start_date)->format('Y-m-d')); ?>">

								</div>
								<div class="form-group col-md-4">
									<label>End Date</label>
									<input type="date" name="terms[<?php echo e($index); ?>][end_date]" class="form-control existing-end-date" 
										value="<?php echo e(\Carbon\Carbon::parse($term->term_end_date)->format('Y-m-d')); ?>"
										<?php echo e(!$loop->last ? 'readonly' : ''); ?>>
								</div>
							</div>
						<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
						</div>
						<div id="terms-wrapper"></div>


						

						<h5 class="mt-4">School Admin Details</h5>

					    <div class="row">
							<div class="form-group col-md-3">
								<label for="principalName">Principal/HM <span class="text-danger">*</span></label>
								<input type="text" class="form-control <?php $__errorArgs = ['principalName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" 
									id="principalName" name="principalName" value="<?php echo e(old('principalName') ?? $schoolData->p_name ?? ''); ?>">
								<?php $__errorArgs = ['principalName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
									<div class="invalid-feedback"><?php echo e($message); ?></div>
								<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>	
							</div>

							<div class="form-group col-md-3">
								<label for="principalEmail">Email <span class="text-danger">*</span></label>
								<input type="email" class="form-control <?php $__errorArgs = ['principalEmail'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"  id="principalEmail" name="principalEmail" value="<?php echo e(old('principalEmail') ?? $schoolData->p_email ?? ''); ?>" required>
								<?php $__errorArgs = ['principalEmail'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="invalid-feedback"><?php echo e($message); ?></div>
								<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
							</div>
							<div class="col-md-2">
								<label for="principalContact">Principal Contact Number</label>
								<input type="text" class="form-control <?php $__errorArgs = ['principal_contact'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"  id="principalContact" name="principal_contact"    value="<?php echo e(old('p_contact') ?? $schoolData->p_contact ?? ''); ?> ">
								<?php $__errorArgs = ['principal_contact'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> 
									<div class="invalid-feedback"><?php echo e($message); ?></div> 
								<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
							</div>
							<div class="form-group col-md-2">
								<label for="gender">Gender <span class="text-danger">*</span></label>
								<select name="gender" id="gender" class="form-control <?php $__errorArgs = ['gender'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
									<option value="3">Select</option>
									<option value="Male" <?php echo e($schoolData->p_gender == 'Male' ? 'selected' : ''); ?>>Male</option>
									<option value="Female" <?php echo e($schoolData->p_gender == 'Female' ? 'selected' : ''); ?>>Female</option>
									<option value="TransGender" <?php echo e($schoolData->p_gender == 'TransGender' ? 'selected' : ''); ?>>TransGender</option>
								</select>
								<?php $__errorArgs = ['gender'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
									<div class="invalid-feedback"><?php echo e($message); ?></div>
								<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
							</div>
							
							<div class="form-group col-md-2">
								<label for="schoolAdminDesignation">Designation <span class="text-danger">*</span></label>
								<select name="schoolAdminDesignation" id="schoolAdminDesignation" 
										class="form-control <?php $__errorArgs = ['schoolAdminDesignation'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
									<option value="0">Select</option>
									<option value="HM" <?php echo e($schoolData->p_designation == 'HM' ? 'selected' : ''); ?>>HM</option>
									<option value="Principal" <?php echo e($schoolData->p_designation == 'Principal' ? 'selected' : ''); ?>>Principal</option>
								</select>
								<?php $__errorArgs = ['schoolAdminDesignation'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
									<div class="invalid-feedback"><?php echo e($message); ?></div>
								<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
							</div>
						</div>

						<div class="form-group">
							<div class="row">							

								<div class="form-group col-md-4">
									<label for="profilePicture">Profile Picture <span class="text-info small">(Allowed: JPG, JPEG, PNG, WEBP | Max: 1 MB)</span></label>
									<input class="form-control <?php $__errorArgs = ['profile_picture'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" type="file" accept=".jpg,.jpeg,.png" id="profilePicture" name="profilePicture" onchange="previewImage(event); validateFile(this, 300);">
									<span class="img-error text-danger"></span>
									<?php $__errorArgs = ['profile_picture'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
										<div class="invalid-feedback"><?php echo e($message); ?></div>
									<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
								</div>

								<div class="form-group col-md-2" style="text-align:center">
									<?php if($schoolData->profile_picture): ?>
										<img src="<?php echo e(asset('assets/uploads/profilePictures/users/' . $schoolData->profile_picture)); ?>" id="profilePicturePreview" class="preview-img img-thumbnail" />
									<?php else: ?> .
										<img id="profilePicturePreview" class="preview-img img-thumbnail d-none" />
									<?php endif; ?>
								</div>

								<div class="form-group col-md-4">
									<label for="principalSign">Upload Signature <span class="text-info small">(Allowed: JPG, JPEG, PNG, WEBP | Max: 300 KB)</span></label>
									<input class="form-control <?php $__errorArgs = ['principal_signature'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" type="file" accept=".jpg,.jpeg,.png" id="principalSign" name="principal_signature" onchange="previewImage(event); validateFile(this, 300);">
									<span class="img-error text-danger"></span>
									<?php $__errorArgs = ['principal_signature'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
										<div class="invalid-feedback"><?php echo e($message); ?></div>
									<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
								</div>

								<div class="form-group col-md-2" style="text-align:center">
									<?php if($schoolData->signature): ?>
										<img src="<?php echo e(asset('assets/uploads/signatures/' . $schoolData->signature)); ?>" id="signaturePreview" class="preview-img img-thumbnail" />
									<?php else: ?> .
										<img id="signaturePreview" class="preview-img img-thumbnail d-none" />
									<?php endif; ?>
								</div>
							</div>
						</div>
						
						<h5 class="mt-4">P.E. Head Details</h5>
						<div class="form-group">
							<div class="row align-items-end">
								<div class="col-md-2">
									<label for="hodName">HOD Name <span class="text-danger">*</span></label>
									<input type="text" class="form-control <?php $__errorArgs = ['hodName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" 
										id="hodName" name="hodName" value="<?php echo e($hod['name'] ?? ''); ?>">
									<?php $__errorArgs = ['hodName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
										<div class="invalid-feedback"><?php echo e($message); ?></div>
									<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>	
								</div>

								<div class="col-md-3">
									<label for="hodEmail">Email </label>
									<input type="email" class="form-control <?php $__errorArgs = ['hodEmail'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
										id="hodEmail" name="hodEmail" value="<?php echo e($hod['email'] ?? ''); ?>">
									<?php $__errorArgs = ['hodEmail'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
										<div class="invalid-feedback"><?php echo e($message); ?></div>
									<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
								</div>

								<div class="col-md-2">
									<label for="hodContact">HOD Contact</label>
									<input type="text" class="form-control <?php $__errorArgs = ['hodContact'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
										id="hodContact" name="hodContact" value="<?php echo e($hod['contact'] ?? ''); ?>">
									<?php $__errorArgs = ['hodContact'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
										<div class="invalid-feedback"><?php echo e($message); ?></div>
									<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
								</div>

								<div class="col-md-3">
									<label for="hodSignature">PE Signature <span class="text-info small">(Allowed: JPG, JPEG, PNG, WEBP | Max: 300 KB)</span></label>
									<input class="form-control <?php $__errorArgs = ['hod_signature'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
										type="file" accept=".jpg,.jpeg,.png"
										id="hodSignature" name="hod_signature"
										onchange="previewImage(event); validateFile(this, 300);">
									<span class="img-error text-danger"></span>
									<?php $__errorArgs = ['hod_signature'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
										<div class="invalid-feedback"><?php echo e($message); ?></div>
									<?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
								</div>

								<div class="col-md-2 d-flex justify-content-center">
									<?php if($schoolData->hod_sign): ?>
										<img src="<?php echo e(asset('assets/uploads/hod-signatures/' . $schoolData->hod_sign)); ?>"
											id="hodsignaturePreview"
											class="preview-img img-thumbnail"
											style="max-height: 80px;">
									<?php else: ?>
										<img id="hodsignaturePreview"
											class="preview-img img-thumbnail d-none"
											style="max-height: 80px;">
									<?php endif; ?>
								</div>

							</div>					
						</div>


						<!-- Submit Buttons -->
						<div class="d-flex justify-content-end mt-5">
							<a type="button" class="btn btn-secondary me-2" href="<?php echo e(route('filldart.dashboard')); ?>">Cancel</a>
							<button type="submit" class="btn btn-primary">Update Profile</button>
						</div>
					</form>

				</div>
			</div>
		</div>
    </div>
</div>


<script>
	function previewImage(event) {
		const input = event.target;
		if(event.target.id == 'imageUpload'){
			var preview = document.getElementById('imagePreview');
		}

		if(event.target.id == 'principalSign'){
			var preview = document.getElementById('signaturePreview');
		}
		if(event.target.id == 'profilePicture'){
			var preview = document.getElementById('profilePicturePreview');		
		} 
		
		if(event.target.id == 'hodSignature'){
			var preview = document.getElementById('hodsignaturePreview')			
		}    

		if (input.files && input.files[0]) {
		const reader = new FileReader();
		reader.onload = function (e) {
			preview.src = e.target.result;
			preview.classList.remove('d-none');
		};
		reader.readAsDataURL(input.files[0]);
		}
	}

	$('#selectState').on('change', function() {
        const stateId = $(this).val();
        const selectDistrict = $('#selectDistrict');
        selectDistrict.empty().append('<option value="">Select District</option>');

        if (stateId) {
            $.ajax({
                type: 'POST',
                url: "<?php echo e(route('school.getDistrict')); ?>",
                data: {
                    stateId: stateId,
                    _token: "<?php echo e(csrf_token()); ?>"
                },
                dataType: 'json',

                success: function(response) {
                    $.each(response, function(index, city) {
                        selectDistrict.append(
                            $('<option>', {
                                value: city.id,
                                text: city.name
                            })
                        );
                    });
                },

                error: function(xhr, status, error) {
                    console.error("AJAX Error:", xhr.responseText);
                    $('#message').text('Error loading districts!');
                }
            });
        }
    });
	
	</script>
	<script>

	const maxTerms = 4;
	const wrapper = document.getElementById('terms-wrapper');
	const academicYearSelect = document.getElementById('academic_year');

	document.addEventListener('DOMContentLoaded', function () {

		academicYearSelect.addEventListener('change', function () {
			clearNewTerms();
			const { start, end } = getAcademicDates();
			document.getElementById('academic_year_start').value = formatDate(start);
    		document.getElementById('academic_year_end').value = formatDate(end);

			if (this.value === "<?php echo e($academicYear); ?>") {
				const { start, end } = getAcademicDates();			
				hideExistingTerms(false);
				<?php if(count($terms ?? [])): ?>
				const lastEnd = new Date("<?php echo e(\Carbon\Carbon::parse($terms->last()->term_end_date)->format('Y-m-d')); ?>");

				if (lastEnd < end) {
					const nextStart = new Date(lastEnd);
					nextStart.setDate(nextStart.getDate() + 1);
					const existingCount = document.querySelectorAll('.existing-term-row').length;
					createTermRow(existingCount + 1, nextStart, end, true, true);
				}
				<?php endif; ?>
				document.querySelectorAll('.term-row .lbh').forEach(label => {
					label.classList.add('d-none');	
				});
			} else {
				hideExistingTerms(true);
				const existingCount = document.querySelectorAll('.existing-term-row').length;
				createTermRow(existingCount + 1, start, end, true, true);
				document.querySelectorAll('.term-row .lbh').forEach(label => {
					label.classList.remove('d-none');	
				});
			}
		});
	});

	function getAcademicDates() {
		const [s, e] = academicYearSelect.value.split('-');
		return {
			start: new Date(`${s}-04-01`),
			end: new Date(`${e}-03-31`)
		};
	}

	function formatDate(date) {
		return date.toISOString().split('T')[0];
	}

	function clearNewTerms() {
		wrapper.innerHTML = '';
	}

	function hideExistingTerms(hide) {
		document.querySelectorAll('.current-year-terms').forEach(el => {
			el.style.display = hide ? 'none' : 'block';
		});
	}

	function createTermRow(index, startDate, endDate, editableStart, editableEnd) {
		const { end } = getAcademicDates();
		const row = document.createElement('div');
		row.className = 'row term-row';
		row.dataset.index = index;

		row.innerHTML = `
			<div class="form-group col-md-4">
				<label class="lbh d-none">Term Name</label>				
				<input type="text" class="form-control term-name"
					name="terms[${index}][term_name]" readonly>
			</div>
			<div class="form-group col-md-4">
				<label class="lbh d-none">Strat Date</label>
				<input type="date" class="form-control start-date"
					name="terms[${index}][start_date]"
					value="${formatDate(startDate)}"
					${editableStart ? '' : 'readonly'}>
			</div>
			<div class="form-group col-md-4">
				<label class="lbh d-none">End Date</label>
				<input type="date" class="form-control end-date"
					name="terms[${index}][end_date]"
					max="${formatDate(end)}"
					${editableEnd ? '' : 'readonly'}>
			</div>
		`;
		wrapper.appendChild(row);
	}
	// update newly created term name for new academic year 

	function updateTermName(row) {
		const index = parseInt(row.dataset.index);
		const start = new Date(row.querySelector('.start-date').value);
		const endInput = row.querySelector('.end-date');
		if (!endInput.value) return;

		const end = new Date(endInput.value);
		const { start: acadStart, end: acadEnd } = getAcademicDates();

		const isFullTerm =
			start.getTime() === acadStart.getTime() &&
			end.getTime() === acadEnd.getTime();

		row.querySelector('.term-name').value = isFullTerm
			? 'Full-Term'
			: `Term-${index}`;
	}
	// update existing term name  

	function updateExistingTermNames() {
		const existingRows = document.querySelectorAll('.existing-term-row');

		if (!existingRows.length) return;

		const firstRow = existingRows[0];
		const nameInput = firstRow.querySelector('input[name*="[term_name]"]');

		// Check if it's Full-Term
		if (nameInput.value === 'Full-Term') {
			existingRows.forEach((row, index) => {
				const input = row.querySelector('input[name*="[term_name]"]');
				input.value = `Term-${index + 1}`;
			});
		}
	}

	document.addEventListener('change', function (e) {
		if (!e.target.classList.contains('existing-end-date')) return;
		updateExistingTermNames();
		const endInput = e.target;
		const row = endInput.closest('.existing-term-row');
		const startDate = new Date(row.querySelector('input[type="date"]').value);
		const endDate = new Date(endInput.value);
		const { end: academicEnd } = getAcademicDates();

		if (endDate < startDate) {
			Swal.fire({
				icon: 'info',
				title: 'Oops!',
				text: "Term End date can't be less than start date",
				allowOutsideClick: false,
				confirmButtonText: 'OK'
			});
			endInput.value = formatDate(startDate);
			return;
		}

		if (endDate > academicEnd) {
			Swal.fire({
				icon: 'info',
				title: 'Oops!',
				text: "Term End date can't be greater than Academic Year end date",
				allowOutsideClick: false,
				confirmButtonText: 'OK'
			});
			endInput.value = formatDate(academicEnd);
			return;
		}

		clearNewTerms();

		if (endDate.getTime() >= academicEnd.getTime()) return;

		const nextStart = new Date(endDate);
		nextStart.setDate(nextStart.getDate() + 1);
		const existingCount = document.querySelectorAll('.existing-term-row').length;
		createTermRow(existingCount + 1, nextStart, academicEnd, true, true);
	});

	wrapper.addEventListener('change', function (e) {
		if (!e.target.classList.contains('end-date')) return;

		const row = e.target.closest('.term-row');
		const index = parseInt(row.dataset.index);
		const startDate = new Date(row.querySelector('.start-date').value);
		const endDate = new Date(e.target.value);
		const { end: academicEnd } = getAcademicDates();

		if (endDate < startDate) {
			Swal.fire({
				icon: 'info',
				title: 'Oops!',
				text: "Term End date can't be less than start date",
				allowOutsideClick: false,
				confirmButtonText: 'OK'
			});
			e.target.value = '';
			return;
		}

		if (endDate > academicEnd) {
			Swal.fire({
				icon: 'info',
				title: 'Oops!',
				text: "Term End date can't be greater than Academic Year end date",
				allowOutsideClick: false,
				confirmButtonText: 'OK'
			});
			e.target.value = '';
			return;
		}

		updateTermName(row);

		document.querySelectorAll('.term-row').forEach(r => {
			if (parseInt(r.dataset.index) > index) r.remove();
		});



		if (index >= maxTerms || endDate.getTime() === academicEnd.getTime()) return;

		const nextStart = new Date(endDate);
		nextStart.setDate(nextStart.getDate() + 1);
		createTermRow(index + 1, nextStart, academicEnd, false, true);
	});

	
	<?php if(count($terms ?? [])): ?>
		const lastEnd = new Date("<?php echo e(\Carbon\Carbon::parse($terms->last()->term_end_date)->format('Y-m-d')); ?>");
		const { end } = getAcademicDates();

		if (lastEnd < end) {
			const nextStart = new Date(lastEnd);
			nextStart.setDate(nextStart.getDate() + 1);
			const existingCount = document.querySelectorAll('.existing-term-row').length;
			createTermRow(existingCount + 1, nextStart, end, true, true);
		}
	<?php endif; ?>
	
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.filldart-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\nep_backup\resources\views/school/profile/index.blade.php ENDPATH**/ ?>
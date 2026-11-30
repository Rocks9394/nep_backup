
<?php $__env->startSection('content'); ?>

<div class="container">
    <div class="t-mrg my-5">
         <div class="cred-bx text-center">
            <img src="<?php echo e(asset('resources/images/gofor-fit-logo.png')); ?>" height="40" class="d-inline-block align-top mb-2" alt="">
        </div>
        <div class="row">
            <div class="col-12">               
                <div class="all-chaptr-cards filter-bx mt-4">

                    <form id="schoolSelfRegistrationForm" method="post" action="<?php echo e(route('register.school')); ?>">
                        <?php echo csrf_field(); ?>
                        <h5 class="card-title text-center mb-0"><?php echo e($title); ?></h5>

                        <!-- Section: School Details -->
                        <div class="row mt-1">
                            <div class="col-12">
                                <h5 class="mt-0">School Details</h5>
                            </div>
                        </div>

                        <!-- Join Type -->
                        <div class="form-row ml-0">
                            <label>Wants to Join through</label>
                            <div class="form-group col-sm-4 col-md-auto">
                                <div class="form-check pl-2 mx-4">
                                    <input class="form-check-input" type="radio" name="joinType" id="joinByBoard" value="Board" checked required>
                                    <label class="form-check-label" for="joinByBoard"> Board </label>
                                </div>
                            </div>
                            <div class="form-group col-sm-4 col-md-auto my-0">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="joinType" id="joinByChain" value="SchoolChain" >
                                    <label class="form-check-label" for="joinByChain"> School Chain </label>
                                </div>
                            </div>
                        </div>

                        <!-- Board and Code -->
                        <div class="form-row">
                            <!-- Board Dropdown -->

                            


                            <div class="form-group col-md-6" id="boardContainer">
                                <label for="selectBoard">Select Board <span class="text-danger">*</span></label>
                                <select id="selectBoard" name="board" class="form-control <?php $__errorArgs = ['board'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                                    <option value="">Select...</option> <!-- Empty value triggers validation -->
                                    <?php $__currentLoopData = $board_list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $board): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($board->id); ?>" <?php echo e(old('board') == $board->id ? 'selected' : ''); ?>>
                                            <?php echo e($board->boardname); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                                <?php $__errorArgs = ['board'];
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

                           

                            <!-- Chain Dropdown (Initially hidden) -->
                            <div class="form-group col-md-6 d-none" id="chainContainer">
                                <label for="selectByChain">Select School Chain <span class="text-danger">*</span></label>
                                <select id="selectByChain" name="schoolChain" class="form-control">
                                    <option selected>Select...</option>
                                    <option value="DAV">DAV</option>
                                    <option value="DelhiPublicSchool">Delhi Public School</option>
                                </select>
                            </div>

                
                            <!-- School Type -->
                            <div class="form-group col-md-3">
                                <label for="ddlSchoolType">School Type *</label>
                                <select name="ddlSchoolType" id="ddlSchoolType" class="form-control <?php $__errorArgs = ['ddlSchoolType'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                                    <option value="0">Select</option>
                                    <option value="1" <?php echo e(old('ddlSchoolType') == '1' ? 'selected' : ''); ?>>Indian School</option>
                                    <option value="2" <?php echo e(old('ddlSchoolType') == '2' ? 'selected' : ''); ?>>Foreign School</option>
                                </select>
                                <?php $__errorArgs = ['ddlSchoolType'];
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
                                <label for="schoolCode" data-toggle="tooltip" title="U-DISE code stands for UNIFIED DISTRICT INFORMATION SYSTEM for EDUCATION"> School Code ( U-DISE Code ) <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control <?php $__errorArgs = ['schoolCode'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" id="schoolCode"  name="schoolCode" value="<?php echo e(old('schoolCode')); ?>" placeholder="Enter U-DISE code">

                                <?php $__errorArgs = ['schoolCode'];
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

                        <!-- Zone, Region, State, City -->
                        <div class="form-row">
                            
                            <!-- <div class="form-group col-md-3">
                                <label for="selectZone">Zone *</label>
                                <select id="selectZone" name="zone" class="form-control">
                                    <option selected>Choose...</option>
                                    <option>...</option>
                                </select>
                            </div> --> 

                            <div class="form-group col-md-3">
                                <label for="selectRegion">Region <span class="text-danger">*</span></label>
                                <select id="selectRegion" name="region" class="form-control <?php $__errorArgs = ['region'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                                    <option value="">Select...</option>
                                    <?php $__currentLoopData = $regions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $list): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($list->id); ?>" <?php echo e(old('region') == $list->id ? 'selected' : ''); ?>>
                                            <?php echo e($list->name); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                                <?php $__errorArgs = ['region'];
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
                                <label for="selectState">State <span class="text-danger">*</span></label>
                                <select id="selectState" name="state" class="form-control <?php $__errorArgs = ['state'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                                    <option value="">Choose...</option>
                                    <?php $__currentLoopData = $states; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $list): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($list->id); ?>" <?php echo e(old('state') == $list->id ? 'selected' : ''); ?>>
                                            <?php echo e($list->name); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                                <?php $__errorArgs = ['state'];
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


                            <div class="form-group col-sm-6 col-md-6 col-lg-3">
                                <label for="selectDistrict">District <span class="text-danger">*</span></label>
                                <select id="selectDistrict" name="district" class="form-control <?php $__errorArgs = ['district'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                                    <option value="">Select</option>
                                    <?php if(old('district')): ?>
                                        <option value="<?php echo e(old('district')); ?>" selected><?php echo e(old('district_name') ?? 'Previously selected'); ?></option>
                                    <?php endif; ?>
                                    <!-- Dynamic district options should be appended via JavaScript/AJAX -->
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


                            <div class="form-group col-sm-6 col-md-6 col-lg-3">
                                <label for="selectCity">City <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?php $__errorArgs = ['city'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" id="city" name="city" placeholder="" value="<?php echo e(old('city')); ?>">
                                <?php $__errorArgs = ['city'];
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

                        <!-- School Name & Shift -->
                        <div class="form-row">
                
                            <!-- School Name -->
                            <div class="form-group col-md-9">
                                <label for="schoolName">School Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?php $__errorArgs = ['schoolName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" id="schoolName" name="schoolName" value="<?php echo e(old('schoolName')); ?>">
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

                            <div class="form-group col-md-3">
                                <label for="schoolShift">Shift <span class="text-danger">*</span></label>
                                <select name="schoolShift" id="schoolShift" class="form-control <?php $__errorArgs = ['schoolShift'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                                    <option value="">Select</option> 
                                    <option value="1" <?php echo e(old('schoolShift') == '1' ? 'selected' : ''); ?>>Morning</option>
                                    <option value="2" <?php echo e(old('schoolShift') == '2' ? 'selected' : ''); ?>>Evening</option>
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

                        <!-- Email & Mobile -->
                        <div class="form-row">
                          
                            <!-- Email -->
                            <div class="form-group col-md-9">
                                <label for="schoolEmail">Email *</label>
                                <input type="schoolEmail" class="form-control <?php $__errorArgs = ['schoolEmail'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" id="schoolEmail" name="schoolEmail" value="<?php echo e(old('schoolEmail')); ?>">
                                <?php $__errorArgs = ['schoolEmail'];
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
                                <label for="schoolPhone">School Mobile Number *</label>
                                <input type="text" class="form-control <?php $__errorArgs = ['mobile'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" id="schoolPhone" name="mobile" value="<?php echo e(old('mobile')); ?>">
                                <?php $__errorArgs = ['mobile'];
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

                        <!-- Address -->


                        <div class="form-group ">
                            <label for="schoolAddress">School Address <span style="color: red; font-weight: bold;" >*</span></label>
                            <textarea id="schoolAddress" name="address" rows="2" class="form-control  <?php $__errorArgs = ['address'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"><?php echo e(old('address')); ?></textarea>
                            <?php $__errorArgs = ['address'];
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


                        <!-- Website -->
                        <div class="form-group">
                            <label for="schoolWebsite">School Website Address </label>
                            <input type="schoolWebsite" class="form-control " id="schoolWebsite" name="website" value="<?php echo e(old('website')); ?>">
                            <?php $__errorArgs = ['website'];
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

                        <!-- Description -->
                        <div class="form-group">
                            <label for="schoolDescription">School Description</label>
                            <textarea id="schoolDescription" name="description" rows="2" class="form-control"><?php echo e(old('description')); ?></textarea>
                        </div>

                        <!-- Section: School Admin Details -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <h5 class="mt-4">School Admin Details</h5>
                            </div>
                        </div>

                        <!-- Principal, Designation, Gender -->
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label for="principalName">HM/Principal <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?php $__errorArgs = ['principalName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" id="principalName" name="principalName" value="<?php echo e(old('principalName')); ?>">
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

                            <div class="form-group col-md-4">
                                <label for="principalEmail">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control <?php $__errorArgs = ['principalEmail'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" id="principalEmail" 
                                    name="principalEmail" placeholder="sc_bosh@gmail.com" value="<?php echo e(old('principalEmail')); ?>">
                                <?php $__errorArgs = ['principalEmail'];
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
                                <label for="designation">Designation <span class="text-danger">*</span></label>
                                <select name="schoolAdminDesignation" id="schoolAdminDesignation" class="form-control <?php $__errorArgs = ['schoolAdminDesignation'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                                    <option value="2">Select</option>
                                    <option value="0" <?php echo e(old('schoolAdminDesignation') == '0' ? 'selected' : ''); ?> >HM</option>
                                    <option value="1" <?php echo e(old('schoolAdminDesignation') == '1' ? 'selected' : ''); ?>>Principal</option>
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

                                    <option value="0" <?php echo e(old('gender') == '0' ? 'selected' : ''); ?> >Male</option>
                                    <option value="1" <?php echo e(old('gender') == '1' ? 'selected' : ''); ?>>Female</option>
                                    <option value="2" <?php echo e(old('gender') == '0' ? 'selected' : ''); ?> >TransGender</option>

                    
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
                        </div>

                        <!-- Consent -->

                        <div class=" mb-0">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="marketingConsent" name="marketingConsent">
                                <label class="form-check-label <?php $__errorArgs = ['marketingConsent'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" for="marketingConsent">
                                    I agree to receive newsletters, or marketing and promotional content. <span class="text-danger">*</span>
                                </label>
                                 <?php $__errorArgs = ['marketingConsent'];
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

                        <!-- Submit -->
                        <div class="d-flex justify-content-end">
                            <a type="button" class="btn btn-sm btn-secondary mr-2" href="<?php echo e(route('login')); ?>"><span>Cancel</span></a>
                            <button type="submit" class="btn btn-sm btn-primary"><span>Submit</span></button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>


<script>
    document.addEventListener('DOMContentLoaded', function () {
        const joinByBoard = document.getElementById('joinByBoard');
        const joinByChain = document.getElementById('joinByChain');

        const boardContainer = document.getElementById('boardContainer');
        const chainContainer = document.getElementById('chainContainer');

        function toggleDropdowns() {
            if (joinByBoard.checked) {
                boardContainer.classList.remove('d-none');
                chainContainer.classList.add('d-none');
            } else if (joinByChain.checked) {
                boardContainer.classList.add('d-none');
                chainContainer.classList.remove('d-none');
            }
        }

        joinByBoard.addEventListener('change', toggleDropdowns);
        joinByChain.addEventListener('change', toggleDropdowns);
    });



    $(document).ready(function() {
        $('#registrationSuccessModal').modal('show');

        var oldState = '<?php echo e(old("state")); ?>';
        var oldDistrict = '<?php echo e(old("district")); ?>';

        if (oldState) {
            $('#selectState').val(oldState); 

            $.ajax({
                type: 'POST',
                url: "<?php echo e(route('getDistrict')); ?>",
                data: {
                    stateId: oldState,
                    _token: "<?php echo e(csrf_token()); ?>"
                },
                dataType: 'json',
                success: function(response) {
                    $('#selectDistrict').empty().append('<option>Select</option>');
                    
                    $.each(response, function (key, value) {
                        $('#selectDistrict').append('<option value="' + value.id + '">' + value.name + '</option>');
                    });

                    if (oldDistrict) {
                        $('#selectDistrict').val(oldDistrict);
                    }
                },

            });
        }

        $('#selectState').on('change', function() {
            const stateId = $(this).val();
            const selectDistrict = $('#selectDistrict');
            selectDistrict.empty().append('<option value="">Select District</option>');

            if (stateId) {
                $.ajax({
                    type: 'POST',
                    url: "<?php echo e(route('getDistrict')); ?>",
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
    });
</script>



<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.filldart-login-app-header', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/staging-nep/resources/views/auth/self_registration/school.blade.php ENDPATH**/ ?>
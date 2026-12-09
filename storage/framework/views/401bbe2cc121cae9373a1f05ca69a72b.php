<?php $__env->startSection('title', 'Goforfit | ' . $title); ?>

<?php $__env->startSection('content'); ?>

<style>
    
    #campSchoolSearchResults {
        max-height: 250px;
        overflow-y: auto;
        border: 1px solid #dee2e6;
        border-radius: 5px;
        background: #fff;
        position: relative;
        z-index: 1000;
    }

    #campSchoolSearchResults .list-group-item {
        cursor: pointer;
        padding: 10px 14px;
        border-left: 0;
        border-right: 0;
    }

    #campSchoolSearchResults .list-group-item:hover {
        background-color: #f1f5f9;
    }

    #campStudentSearchResults {
        max-height: 280px;
        overflow-y: auto;
        z-index: 1000;
    }

    .camp-student-loader {
        display: none;
    }
    .camp-details {
    background: #fff;
    border: 1px solid #e5e9f0;
    border-radius: 12px;
    padding: 22px 25px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0, 0, 0, 0.04);
}

.camp-details-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 16px;
    border-bottom: 1px solid #edf0f4;
    margin-bottom: 18px;
}

.camp-details-header h5 {
    color: #172b4d;
    font-weight: 600;
    margin-top: 5px;
}

.camp-section-label {
    color: #f58220;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.2px;
}

.camp-header-icon {
    font-size: 25px;
    color: #f58220;
    background: #fff4e9;
    padding: 12px;
    border-radius: 10px;
}

.camp-name-box {
    background: #f5f8fc;
    border-left: 4px solid #f58220;
    border-radius: 7px;
    padding: 15px 18px;
}

.camp-name-box h4 {
    color: #172b4d;
    font-size: 20px;
    font-weight: 600;
    margin: 5px 0 0;
}

.camp-info-item {
    display: flex;
    align-items: center;
    gap: 13px;
    height: 100%;
    min-height: 65px;
    padding: 10px 12px;
    border: 1px solid #edf0f4;
    border-radius: 8px;
    background: #fff;
}

.camp-info-icon {
    min-width: 38px;
    height: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #fff4e9;
    color: #f58220;
    border-radius: 8px;
    font-size: 15px;
}

.camp-detail-label {
    color: #8490a3;
    font-size: 12px;
    font-weight: 500;
    margin-bottom: 4px;
}

.camp-detail-value {
    color: #26364b;
    font-size: 14px;
    font-weight: 600;
    overflow-wrap: anywhere;
}

.camp-description-box {
    background: #f8fafc;
    border-radius: 8px;
    padding: 13px 15px;
    border: 1px solid #edf0f4;
}

@media (max-width: 576px) {
    .camp-details {
        padding: 16px;
    }

    .camp-name-box h4 {
        font-size: 17px;
    }
}
</style>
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
                        <div>
                        </div>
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

        <div class="container-fluid registration-container">
            <div class="registration-card">
                <!-- Camp Details -->
                <div class="camp-details">
                    <div class="camp-name-box">
                        <span class="camp-detail-label">Camp Name</span>
                        <h4><?php echo e($camp->camp_name); ?></h4>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-6 mb-3">
                            <div class="camp-info-item">
                                <div class="camp-info-icon"><i class="fa fa-map-marker-alt"></i></div>
                                <div>
                                    <div class="camp-detail-label">Camp Venue</div>
                                    <div class="camp-detail-value"><?php echo e($camp->venue ?? 'N/A'); ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <div class="camp-info-item">
                                <div class="camp-info-icon"><i class="fa fa-calendar-alt"></i></div>
                                <div>
                                    <div class="camp-detail-label">Camp Duration</div>
                                    <div class="camp-detail-value">
                                        <?php echo e(\Carbon\Carbon::parse($camp->start_date)->format('d M Y')); ?>

                                        <span class="mx-1">to</span>
                                        <?php echo e(\Carbon\Carbon::parse($camp->end_date)->format('d M Y')); ?>

                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <div class="camp-info-item">
                                <div class="camp-info-icon"><i class="fa fa-user"></i></div>
                                <div>
                                    <div class="camp-detail-label">Camp Coordinator</div>
                                    <div class="camp-detail-value"><?php echo e($camp->coordinator_name ?? 'N/A'); ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <div class="camp-info-item">
                                <div class="camp-info-icon"><i class="fa fa-phone"></i></div>
                                <div>
                                    <div class="camp-detail-label">Coordinator Mobile</div>
                                    <div class="camp-detail-value"><?php echo e($camp->phone ?? 'N/A'); ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <div class="camp-info-item">
                                <div class="camp-info-icon"><i class="fa fa-envelope"></i></div>
                                <div>
                                    <div class="camp-detail-label">Coordinator Email</div>
                                    <div class="camp-detail-value"><?php echo e($camp->email_id ?? 'N/A'); ?></div>
                                </div>
                            </div>
                        </div>

                        <?php if($camp->description): ?>
                            <div class="col-md-12 mb-2">
                                <div class="camp-description-box">
                                    <div class="camp-detail-label">Camp Description</div>
                                    <div class="camp-detail-value"><?php echo e($camp->description); ?></div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Student Registration -->
                <div class="registration-form">
                    <h5 class="section-title">Student Registration</h5>

                    <form action="javascript:void(0);" id="CampStudentRegistrationForm">
                        <?php echo csrf_field(); ?>

                        <input type="hidden" name="camp_id" value="<?php echo e($camp->id); ?>">
                        <input type="hidden" name="school_id" id="campSelectedSchoolId">
                        <input type="hidden" name="selected_student_id" id="campSelectedStudentId">
                        <input type="hidden" name="status" value="active">
                        <input type="hidden" name="className" value="active">

                        <!-- School Selection -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">School Details</h5>
                            </div>

                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="campSchoolSearch">Select School <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="campSchoolSearch" placeholder="Search by School Name or School Code / UDISE" autocomplete="off">
                                    <small class="form-text text-muted">Enter at least 2 characters to search.</small>
                                    <span id="camp_school_error" class="text-danger"></span>
                                    <div id="campSchoolSearchResults" class="list-group mt-2" style="display:none;"></div>
                                </div>

                                <div id="campSelectedSchoolDetails" class="alert alert-success mt-3 mb-0" style="display:none;">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong>Selected School:</strong>
                                            <span id="campSelectedSchoolName"></span>
                                            <div class="small mt-1">
                                                Code: <span id="campSelectedSchoolCode"></span> |
                                                State: <span id="campSelectedSchoolState"></span> |
                                                District: <span id="campSelectedSchoolDistrict"></span> |
                                                City: <span id="campSelectedSchoolCity"></span>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-primary" id="campRemoveSelectedSchool">Change School</button>
                                    </div>
                                </div>

                                <div id="campStudentSearchSection" class="mt-4" style="display:none;">
                                    <label for="campStudentSearch">Search Student</label>
                                    <input type="text" class="form-control" id="campStudentSearch"
                                           placeholder="Search by name, admission number or email" autocomplete="off">
                                    <small class="form-text text-muted">Enter at least 2 characters to search in this school.</small>
                                    <div id="campStudentSearchResults" class="list-group mt-2" style="display:none;"></div>
                                </div>
                            </div>
                        </div>

                        <div id="campSelectedStudentDetails" class="alert alert-info" style="display:none;"></div>
                        <div id="campStudentLoader" class="camp-student-loader text-center my-4">
                            <span class="spinner-border spinner-border-sm text-primary" role="status"></span>
                            Loading student details...
                        </div>

                        <div id="campStudentRegistrationFields" style="display:none;">
                        <!-- Student Fields -->
                        <h5 class="section-title">Student Details</h5>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="campStudentName">Student Name <span class="text-danger">*</span></label>
                                    <input class="form-control" id="campStudentName" type="text" name="student_name" placeholder="Enter Name">
                                    <span id="camp_student_name_error" class="text-danger"></span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="campStudentGender">Gender <span class="text-danger">*</span></label>
                                    <select class="form-select" name="gender" id="campStudentGender">
                                        <option value="">Select Gender</option>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                    </select>
                                    <span id="camp_gender_error" class="text-danger"></span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="campStudentDob">Date of Birth <span class="text-danger">*</span></label>
                                    <input class="form-control" id="campStudentDob" name="dob" type="date">
                                    <span id="camp_dob_error" class="text-danger"></span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="campStudentEmail">Email</label>
                                    <input class="form-control" id="campStudentEmail" name="email" type="email" placeholder="Enter Email">
                                    <span id="camp_email_error" class="text-danger"></span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="campStudentClass">Class <span class="text-danger">*</span></label>
                                    <select class="form-select" name="class" id="campStudentClass" disabled>
                                        <option value="">Select School First</option>
                                    </select>
                                    <span id="camp_class_error" class="text-danger"></span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="campStudentSection">Section</label>
                                    <select class="form-select" name="section" id="campStudentSection" disabled>
                                        <option value="">Select Section</option>
                                    </select>
                                    <span id="camp_section_error" class="text-danger"></span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="campStudentRollno">Roll Number</label>
                                    <input class="form-control" id="campStudentRollno" name="rollno" type="text" placeholder="Roll Number">
                                    <span id="camp_rollno_error" class="text-danger"></span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="campStudentSchoolCode">School Code</label>
                                    <input class="form-control" id="campStudentSchoolCode" type="text" name="school_code" readonly placeholder="Select School First">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="campStudentRegistration">Student Registration</label>
                                    <input class="form-control" id="campStudentRegistration" name="student_uid" type="text" placeholder="Enter Registration No.">
                                    <span id="camp_student_uid_error" class="text-danger"></span>
                                </div>
                            </div>

                            <div class="col-md-4 registerstudent">
                                <div class="mb-3">
                                    <label for="campStudentUserId">Student User ID</label>
                                    <input class="form-control" id="campStudentUserId" name="studentuid" type="text" readonly>
                                    <span id="camp_studentuid_error" class="text-danger"></span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="campStudentPwd">Children with Special Needs</label>
                                    <select id="campStudentPwd" name="is_pwd_add" class="form-select">
                                        <option value="0">No</option>
                                        <option value="1">Yes</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- PWD Details -->
                        <div id="campStudentPwdSection" style="display:none;">
                            <div class="row col-md-12 pwd">
                                <div class="pwd col-md-12">
                                    <label for="campStudentPwdContainer"></label>
                                    <div class="row mx-3" id="campStudentPwdContainer"></div>
                                </div>
                            </div>
                            <div id="campStudentSelectedPwdTypes" class="d-flex flex-wrap pwd px-3"></div>
                            <span id="camp_pwd_types_error" class="text-danger"></span>
                        </div>

                        <!-- Anthropometric Details -->
                        <div id="campStudentCategory7" class="mt-3" style="display:none;">
                            <h6 class="fw-bold">Additional Information</h6>

                            <?php $__currentLoopData = $anthropometricData; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type => $values): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                                <div class="mt-3">

                                    <span style="font-weight:bold;
                                        color:<?php echo e($type == 'height' ? '#6c5ce7' : '#fab005'); ?>;
                                        font-size:smaller;">

                                        <?php echo e(ucfirst($type) == 'Height' ? 'Height Measurement' : 'Amputation Details'); ?>


                                    </span><br>

                                    <?php $__currentLoopData = $values; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>

                                        <div class="form-check form-check-inline">
                                            <input
                                                class="form-check-input"
                                                type="radio"
                                                name="<?php echo e($type); ?>_measurement_add"
                                                id="<?php echo e($type); ?>_add_<?php echo e($item->id); ?>"
                                                value="<?php echo e($item->id); ?>">

                                            <label class="form-check-label"
                                                for="<?php echo e($type); ?>_add_<?php echo e($item->id); ?>">
                                                <?php echo e($item->anthropometric_value); ?>

                                            </label>
                                        </div>

                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                                </div>

                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>

                        <div class="mt-4 text-end">
                        </div>
                        </div>
                        <div id="campStudentSubmitActions" class="mt-4 text-end" style="display:none;">
                            <button type="submit" class="btn btn-primary px-4" id="campStudentSubmitBtn">Submit Registration</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add New School Modal -->
<div class="modal fade" id="addSchoolModal" tabindex="-1" role="dialog" aria-labelledby="addSchoolModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="addSchoolModalLabel">Add New School</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="AddNewSchoolForm">
                <?php echo csrf_field(); ?>

                <div class="modal-body">
                    <div id="addSchoolError" class="alert alert-danger" style="display:none;"></div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="new_school_name">School Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="school_name" id="new_school_name" maxlength="255" placeholder="Enter School Name" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="new_school_code">School Code / UDISE <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="school_code" id="new_school_code" maxlength="50" placeholder="Enter School Code / UDISE" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="new_school_principal">Principal Name</label>
                                <input type="text" class="form-control" name="school_principal" id="new_school_principal" maxlength="255" placeholder="Enter Principal Name">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="new_school_email">Email ID</label>
                                <input type="email" class="form-control" name="school_email" id="new_school_email" maxlength="255" placeholder="Enter Email ID">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="new_school_region">Region</label>
                                <input type="text" class="form-control" name="region" id="new_school_region" placeholder="Enter Region">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="new_school_zone">Zone</label>
                                <input type="text" class="form-control" name="zonename" id="new_school_zone" placeholder="Enter Zone">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="new_school_state">State</label>
                                <input type="text" class="form-control" name="state" id="new_school_state" placeholder="Enter State">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="new_school_district">District</label>
                                <input type="text" class="form-control" name="district" id="new_school_district" placeholder="Enter District">
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="mb-0">
                                <label for="new_school_address">Address</label>
                                <textarea class="form-control" name="address" id="new_school_address" rows="2" maxlength="255" placeholder="Enter School Address"></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveNewSchoolBtn">
                        <i class="fa fa-save"></i> Save School
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

    <script>
    $(document).ready(function () {

        let schoolSearchRequest = null;

        const schoolSearchUrl = "<?php echo e(route('fitness.camp.search-schools')); ?>";
        const studentSearchUrl = "<?php echo e(route('fitness.camp.search-students')); ?>";
        const studentDetailsUrl = "<?php echo e(url('fitness-camp/student')); ?>";
        const registerStudentUrl = "<?php echo e(route('fitness.camp.register-student')); ?>";
        const addSchoolUrl = "<?php echo e(route('fitness.camp.add-school')); ?>";
        const schoolClassesUrl = "<?php echo e(url('fitness-camp/school-classes')); ?>";
        const schoolSectionsUrl = "<?php echo e(url('fitness-camp/school-sections')); ?>";
        const campPwdData = <?php echo json_encode($pwdDetails, 15, 512) ?>;
        let selectedSchoolCode = '';
        let selectedCampPwdTypes = [];

        function showCampAlert(icon, title, text) {
            Swal.fire({
                icon: icon,
                title: title,
                text: text,
                allowOutsideClick: false
            });
        }

        function resetClassAndSection() {
            $('#campStudentClass').html('<option value="">Select School First</option>').prop('disabled', true);
            $('#campStudentSection').html('<option value="">Select Section</option>').prop('disabled', true);
        }

        function resetCampPwdTypes() {
            selectedCampPwdTypes = [];
            $('input[name="pwdTypesForAdd[]"]').prop('checked', false);
            $('#campStudentSelectedPwdTypes').empty();
            $('#camp_pwd_types_error').text('');
        }

        function toggleCategory7Div() {
            let addSelected = $('input[name="pwdTypesForAdd[]"]:checked')
                .filter(function () {
                    return $(this).data('cat') == 15;
                }).length > 0;
            $('#campStudentCategory7').toggle(addSelected);
        }

        function renderSelectedCampPwdTypes() {
            const container = $('#campStudentSelectedPwdTypes').empty();

            selectedCampPwdTypes.forEach(function (item) {
                const typeOnly = item.split('|')[0];
                const badge = $('<span class="badge text-bg-info m-1 p-2"></span>')
                    .css({fontSize: '12px', fontWeight: 400})
                    .text(typeOnly);

                $('<span class="remove-camp-pwd-type"></span>')
                    .attr('data-type', item)
                    .css({cursor: 'pointer', marginLeft: '8px'})
                    .html('&times;')
                    .appendTo(badge);

                container.append(badge);
            });
        }

        function renderCampPwdTypes() {
            const container = $('#campStudentPwdContainer').empty();
            const categories = [...new Map(campPwdData.map(function (item) {
                return [item.pwd_cat_id, item.disability_category];
            })).entries()];
            const colors = ['#ff6b6b', '#4ecdc4', '#ffa94d', '#6c5ce7', '#45b7d1', '#96c93d', '#f06595', '#20c997', '#fab005'];

            for (let i = 0; i < categories.length; i += 3) {
                const column = $('<div class="col-md-4"></div>');
                categories.slice(i, i + 3).forEach(function (category, index) {
                    const categoryBox = $('<div class="category-box mb-3"></div>');
                    $('<label class="m-0"></label>')
                        .css({fontWeight: 'bold', color: colors[(i + index) % colors.length]})
                        .text(category[1])
                        .appendTo(categoryBox);

                    const typeList = $('<div class="type-list px-1"></div>');
                    campPwdData.filter(function (item) {
                        return String(item.pwd_cat_id) === String(category[0]);
                    }).forEach(function (type) {
                        const label = $('<label class="m-0 d-block"></label>');
                        $('<input>', {
                            type: 'checkbox',
                            name: 'pwdTypesForAdd[]',
                            value: type.disability_type + '|' + type.id,
                            'data-cat': type.id
                        }).css({width: '13px', height: '13px'}).appendTo(label);
                        label.append(document.createTextNode(' ' + type.disability_type));
                        typeList.append($('<div></div>').append(label));
                    });
                    categoryBox.append(typeList);
                    column.append(categoryBox);
                });
                container.append(column);
            }
        }

        renderCampPwdTypes();

        function selectSchool(school) {
            selectedSchoolCode = school.school_code || '';
            $('#campSelectedSchoolId').val(school.id);
            $('#campSchoolSearch').val(school.school_name);
            $('#campStudentSchoolCode').val(school.school_code || '');

            $('#campSelectedSchoolName').text(school.school_name);
            $('#campSelectedSchoolCode').text(school.school_code || 'N/A');
            $('#campSelectedSchoolState').text(school.state || 'N/A');
            $('#campSelectedSchoolDistrict').text(school.district || 'N/A');
            $('#campSelectedSchoolCity').text(school.city || 'N/A');

            $('#campSelectedSchoolDetails').show();
            $('#campSchoolSearchResults').hide().empty();
            $('#camp_school_error').text('');
            $('#campStudentSearchSection').show();
            $('#campStudentSearch').val('').focus();
            $('#campSelectedStudentDetails').hide().empty();
            $('#campSelectedStudentId').val('');
            $('#campStudentSubmitActions').hide();
            $('#campStudentRegistrationFields').hide();
            loadSchoolClasses(school.id);
        }

        function loadSchoolClasses(schoolId) {
            resetClassAndSection();

            $('#campStudentClass').html('<option value="">Loading Classes...</option>');

            $.ajax({
                url: schoolClassesUrl + '/' + schoolId,
                type: 'GET',
                dataType: 'json',
                success: function (response) {
                    let options = '<option value="">Select Class</option>';

                    if (response.status && response.classes.length > 0) {
                        $.each(response.classes, function (index, item) {
                            options += '<option value="' + item.custom_class_id + '">' +
                                $('<div>').text(item.classname).html() + '</option>';
                        });

                        $('#campStudentClass').html(options).prop('disabled', false);
                    } else {
                        $('#campStudentClass').html('<option value="">No Classes Available</option>').prop('disabled', true);
                    }
                },
                error: function () {
                    $('#campStudentClass').html('<option value="">Unable to load classes</option>').prop('disabled', true);
                }
            });
        }

        // School Search
        let schoolSearchTimer;

        $('#campSchoolSearch').on('input', function () {
            clearTimeout(schoolSearchTimer);

            let search = $(this).val().trim();
            let results = $('#campSchoolSearchResults');

            results.empty().hide();

            if (search.length < 2) {
                return;
            }

            schoolSearchTimer = setTimeout(function () {
                $.ajax({
                    url: "<?php echo e(route('fitness.camp.search-schools')); ?>",
                    type: "GET",
                    data: { search: search },
                    dataType: "json",
                    success: function (response) {
                        results.empty();

                        if (response.status && response.schools.length > 0) {
                            $.each(response.schools, function (index, school) {
                                let option = $('<button>', {
                                    type: 'button',
                                    class: 'list-group-item list-group-item-action camp-school-option'
                                });

                                option.text(school.school_name + ' (' + (school.school_code || 'No Code') + ')');
                                option.data('school', school);

                                results.append(option);
                            });
                        } else {
                            results.html('<div class="list-group-item text-muted">No school found.</div>').show();
                        }

                        results.append(
                            $('<button>', {
                                type: 'button',
                                class: 'list-group-item list-group-item-action text-primary camp-add-school-option'
                            }).html('<i class="fa fa-plus me-1"></i> Add a new school')
                        );
                        results.show();
                    },
                    error: function (xhr) {
                        console.log('School search error:', xhr.responseText);
                    }
                });
            }, 300);
        });

        $(document).on('click', '.camp-school-option', function () {
            selectSchool($(this).data('school'));
        });

        $(document).on('click', '.camp-add-school-option', function () {
            window.bootstrap.Modal.getOrCreateInstance(document.getElementById('addSchoolModal')).show();
        });

        // Change Selected School
        $('#campRemoveSelectedSchool').on('click', function () {
            selectedSchoolCode = '';
            $('#campSelectedSchoolId').val('');
            $('#campSchoolSearch').val('').focus();
            $('#campStudentSchoolCode').val('');
            $('#campSelectedSchoolDetails').hide();
            $('#campStudentSearchSection').hide();
            $('#campStudentSearchResults').empty().hide();
            $('#campSelectedStudentDetails').hide().empty();
            $('#campSelectedStudentId').val('');
            $('#campStudentSubmitActions').hide();
            $('#campStudentRegistrationFields').hide();
            resetClassAndSection();
        });

        let studentSearchTimer;

        $('#campStudentSearch').on('input', function () {
            clearTimeout(studentSearchTimer);

            const search = $(this).val().trim();
            const results = $('#campStudentSearchResults');
            const schoolId = $('#campSelectedSchoolId').val();

            results.empty().hide();
            if (!schoolId || search.length < 2) {
                return;
            }

            studentSearchTimer = setTimeout(function () {
                $.ajax({
                    url: studentSearchUrl,
                    type: 'GET',
                    data: { school_id: schoolId, search: search },
                    dataType: 'json',
                    success: function (response) {
                        if (response.status && response.students.length) {
                            $.each(response.students, function (index, student) {
                                const option = $('<button>', {
                                    type: 'button',
                                    class: 'list-group-item list-group-item-action camp-student-option'
                                });
                                option.data('student-id', student.id);
                                option.html(
                                    $('<div>').text(student.student_name).html() +
                                    '<small class="d-block text-muted">' +
                                    'Class: ' + $('<div>').text(student.class_name || 'N/A').html() +
                                    ' | Section: ' + $('<div>').text(student.section || 'N/A').html() +
                                    ' | Roll Number: ' + $('<div>').text(student.rollno || 'N/A').html() +
                                    ' | Admission Number: ' + $('<div>').text(student.student_uid || 'N/A').html() +
                                    '</small>'
                                );
                                results.append(option);
                            });
                        } else {
                            results.append('<div class="list-group-item text-muted">No student found in this school.</div>');
                        }

                        results.append(
                            $('<button>', {
                                type: 'button',
                                class: 'list-group-item list-group-item-action text-primary camp-add-student-option'
                            }).html('<i class="fa fa-plus me-1"></i> Add a new student')
                        ).show();
                    },
                    error: function () {
                        results.html('<div class="list-group-item text-danger">Unable to search students.</div>').show();
                    }
                });
            }, 300);
        });

        $(document).on('click', '.camp-student-option', function () {
            const studentId = $(this).data('student-id');
            $('#campStudentSearchResults').hide().empty();
            $('#campStudentLoader').show();
            $('#campSelectedStudentDetails').hide().empty();
            $('#campStudentRegistrationFields').hide();

            $.getJSON(studentDetailsUrl + '/' + studentId)
                .done(function (response) {
                    const student = response.student;
                    $('#campSelectedStudentId').val(student.id);
                    $('#campSelectedStudentDetails').html(
                        '<strong>Selected Student:</strong> ' +
                        $('<div>').text(student.student_name).html() +
                        '<div class="small mt-2">Class: ' + $('<div>').text(student.class_name || 'N/A').html() +
                        ' | Section: ' + $('<div>').text(student.section || 'N/A').html() +
                        ' | Roll Number: ' + $('<div>').text(student.rollno || 'N/A').html() +
                        ' | Admission Number: ' + $('<div>').text(student.student_uid || 'N/A').html() +
                        ' | Email: ' + $('<div>').text(student.email_id || 'N/A').html() + '</div>'
                    ).show();
                    $('#campStudentSubmitActions').show();
                })
                .fail(function () {
                    $('#campSelectedStudentDetails').html('<span class="text-danger">Unable to load student details.</span>').show();
                })
                .always(function () {
                    $('#campStudentLoader').hide();
                });
        });

        $(document).on('click', '.camp-add-student-option', function () {
            $('#campStudentSearchResults').hide().empty();
            $('#campSelectedStudentId').val('');
            $('#campSelectedStudentDetails').hide().empty();
            $('#campStudentRegistrationFields').show();
            $('#campStudentSubmitActions').show();
            $('#campStudentName').focus();
        });

        // Load Sections When Class Changes
        $('#campStudentClass').on('change', function () {
            const schoolId = $('#campSelectedSchoolId').val();
            const classId = $(this).val();

            $('#campStudentSection').html('<option value="">Select Section</option>').prop('disabled', true);

            if (!schoolId || !classId) {
                return;
            }

            $('#campStudentSection').html('<option value="">Loading Sections...</option>');

            $.ajax({
                url: schoolSectionsUrl + '/' + schoolId + '/' + classId,
                type: 'GET',
                dataType: 'json',
                success: function (response) {
                    let options = '<option value="">Select Section</option>';

                    if (response.status && response.sections.length > 0) {
                        $.each(response.sections, function (index, section) {
                            options += '<option value="' + $('<div>').text(section).html() + '">' + $('<div>').text(section).html() + '</option>';
                        });

                        $('#campStudentSection').html(options).prop('disabled', false);
                    } else {
                        $('#campStudentSection').html('<option value="">No Sections Available</option>').prop('disabled', true);
                    }
                },
                error: function () {
                    $('#campStudentSection').html('<option value="">Unable to load sections</option>').prop('disabled', true);
                }
            });
        });

        $(document).on('keyup', '#campStudentRegistration', function() {
            $('.registerstudent').css('display', 'block');
            var school_code = selectedSchoolCode;
            if ($(this).val() !== '') {
                $('#campStudentUserId').val(school_code + $(this).val());
            } else {
                $('.registerstudent').css('display', 'none');
            }
        });

        $('#campStudentPwd').on('change', function () {
            const enabled = $(this).val() === '1';
            $('#campStudentPwdSection').toggle(enabled);
            if (!enabled) {
                resetCampPwdTypes();
                toggleCategory7Div();
            }
        });
        $('#campStudentPwd').trigger('change');

        $(document).on('change', 'input[name="pwdTypesForAdd[]"]', function () {
            $('#camp_pwd_types_error').text('');
            $('input[name="pwdTypesForAdd[]"]').not(this).prop('checked', false);
            selectedCampPwdTypes = [];

            if ($(this).is(':checked')) {
                selectedCampPwdTypes.push($(this).val());
            }
            toggleCategory7Div();
            renderSelectedCampPwdTypes();
        });

        $(document).on('click', '.remove-camp-pwd-type', function () {
            const type = $(this).data('type');

            selectedCampPwdTypes = selectedCampPwdTypes.filter(function (item) {
                return item !== type;
            });
            $('input[name="pwdTypesForAdd[]"][value="' + type + '"]').prop('checked', false);
            toggleCategory7Div();
            renderSelectedCampPwdTypes();
        });

        // Add New School
        $('#AddNewSchoolForm').on('submit', function (e) {
            e.preventDefault();

            $('#addSchoolError').hide().empty();
            $('#saveNewSchoolBtn').prop('disabled', true).text('Saving...');

            $.ajax({
                url: addSchoolUrl,
                type: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                success: function (response) {
                    if (response.status) {
                        $('#AddNewSchoolForm')[0].reset();
                        window.bootstrap.Modal.getOrCreateInstance(document.getElementById('addSchoolModal')).hide();

                        selectSchool(response.school);

                        $('#campSchoolSearch').val(response.school.school_name);

                        showCampAlert('success', 'Success', response.message || 'School added successfully.');
                    } else {
                        $('#addSchoolError').text(response.message || 'Unable to add school.').show();
                    }
                },
                error: function (xhr) {
                    let message = 'Something went wrong. Please try again.';

                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        message = Object.values(xhr.responseJSON.errors).flat().join('\n');
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }

                    $('#addSchoolError').text(message).show();
                },
                complete: function () {
                    $('#saveNewSchoolBtn').prop('disabled', false).html('<i class="fa fa-save"></i> Save School');
                }
            });
        });

        // Validate School Before Student Form Submit
        $('#CampStudentRegistrationForm').on('submit', function (e) {
            e.preventDefault();

            if (!$('#campSelectedSchoolId').val()) {
                $('#camp_school_error').text('Please search and select a school first.');
                $('html, body').animate({
                    scrollTop: $('#campSchoolSearch').offset().top - 100
                }, 400);
                return false;
            }

            if (!$('#campSelectedStudentId').val() && !$('#campStudentName').val().trim()) {
                $('#camp_student_name_error').text('Please select a student or add student details.');
                return false;
            }

            const button = $('#campStudentSubmitBtn');
            button.prop('disabled', true).text('Submitting...');
            $.ajax({
                    url: registerStudentUrl,
                    type: 'POST',
                    data: $('#CampStudentRegistrationForm').serialize(),
                    dataType: 'json',
                    success: function (response) {
                        if (response.status !== true) {
                            const message = response.errors
                                ? Object.values(response.errors).flat().join('\n')
                                : (response.message || 'Unable to register student.');
                            showCampAlert('error', 'Error', message);
                            button.prop('disabled', false).text('Submit Registration');
                            return;
                        }

                        showCampAlert('success', 'Success', response.message);
                        $('#campStudentSearch').val('').focus();
                        $('#campStudentSearchResults').empty().hide();
                        $('#campSelectedStudentId').val('');
                        $('#campSelectedStudentDetails').hide().empty();
                        $('#campStudentRegistrationFields').hide();
                        $('#campStudentSubmitActions').hide();
                        $('#campStudentName, #campStudentDob, #campStudentEmail, #campStudentRollno, #campStudentRegistration, #campStudentUserId').val('');
                        $('#campStudentGender, #campStudentClass, #campStudentSection').val('');
                        $('#campStudentPwd').val('0').trigger('change');
                        button.prop('disabled', false).text('Submit Registration').removeClass('btn-success').addClass('btn-primary');
                    },
                    error: function (xhr) {
                        let message = 'Unable to register student. Please try again.';
                        if (xhr.responseJSON && xhr.responseJSON.errors) {
                            message = Object.values(xhr.responseJSON.errors).flat().join('\n');
                        } else if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        showCampAlert('error', 'Error', message);
                        button.prop('disabled', false).text('Submit Registration');
                    }
                });
            return false;
        });

        // Close search results on outside click
        $(document).on('click', function (e) {
            if (!$(e.target).closest('#campSchoolSearch, #campSchoolSearchResults').length) {
                $('#campSchoolSearchResults').hide();
            }
        });

    });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.filldart-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/nep/resources/views/school/student-camp-registration.blade.php ENDPATH**/ ?>
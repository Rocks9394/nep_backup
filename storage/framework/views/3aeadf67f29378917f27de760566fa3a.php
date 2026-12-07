 <?php $__env->startSection('title', $title); ?> <?php $__env->startSection('content'); ?>
<style type="text/css">
   .header-container {
       display: flex;
       align-content: center;
       align-items: center;
       margin-top: 22px;
   }
   .btn-custom-off{
        background-color: #888888 !important;
        color: white;
   }
   .toggle-group .toggle-off{
        padding: 3px 8px 0 15px !important;
    }
    .toggle-group .toggle-on{
        padding: 3px 15px 0 8px !important;
    }
    .btn-group-toggle .btn {
        background: #e9e9e9;
        color: #292775;
        border: 1px solid #ccc;
    }

    .btn-group-toggle .btn.active {
        color: #fff !important;
        background-color: #292775;
        border-color: #292775;
    }
    .btn-group-toggle .btn:focus-within {
        outline-offset: 2px;
    }
    .btn i {
        font-size: 1rem !important;
    }

    @media (max-width: 575.98px) {
        .school-admin-toggle {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-start !important;
            width: 100%;
        }

        .school-admin-toggle > .btn {
            flex: 1 1 auto;
            justify-content: center;
            white-space: nowrap;
        }
    }


</style>
<link href="https://cdn.jsdelivr.net/npm/bootstrap5-toggle@5.1.1/css/bootstrap5-toggle.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap5-toggle@5.1.1/js/bootstrap5-toggle.jquery.min.js"></script>

<div class="container ">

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
                     <?php $__env->slot('actionsOutside', null, []); ?> 
                        <div >
                            <!-- action buttons  -->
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
        <div class="header-container1 justify-content-center">
                <div class="row">
                    <div class="col-12">
                        <div class="row">
                            <!-- <div class="col">
                                <h3 class="m-0">Registered With School</h3>
                            </div> -->
                            <div class="col-12 col-auto">
                                <!-- Toggle Buttons -->
                                <div class="btn-group btn-group-toggle justify-content-end p-0 mt-4 school-admin-toggle">
                                    <label class="btn btn-secondary btn-sm d-flex align-items-center active" style="gap:5px;">
                                        <input class="visually-hidden" type="radio" name="options" id="option1" autocomplete="off" checked>
                                        <span class="d-inline d-sm-none"><i class="fa-solid fa-check"></i> Registered</span>
                                        <span class="d-none d-sm-block"><i class="fa-solid fa-check"></i> Registered With School</span>
                                    </label>

                                    <!-- Export Button -->
                                    <button id="enableExportBtn" type="button" class="btn btn-secondary btn-sm d-flex align-items-center" style="gap:5px; display:none;">
                                        <span class="d-inline d-sm-none"><i class="fa-solid fa-download"></i> Download</span>
                                        <span class="d-none d-sm-block trainer-action-btn">
                                            <i class="fa-solid fa-download"></i> Download Credentials
                                        </span>
                                    </button>
                                    
                                    <label class="btn btn-secondary btn-sm d-flex align-items-center" style="gap:5px;">
                                        <input class="visually-hidden" type="radio" name="options" id="option2" autocomplete="off">
                                        <span class="d-inline d-sm-none"><i class="fa-solid fa-plus"></i> Add Admin</span>
                                        <span class="d-none d-sm-block"><i class="fa-solid fa-plus"></i> Add School Admin</span>
                                    </label>
                                </div>

                            </div>
                            
                        </div>
                    
                    </div>
                    <div id="schoolUsersList" class="col-12" style="display: none;">
                        <div id="mapped_trainer_table_container" style="margin-top: 15px;">
                            <div class="responsive">
                                <table class="table table-bordered m-0">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Admin ID</th>
                                            <th width="150px;">Name</th>
                                            <th>Designation</th>
                                            <th>Email</th>
                                            <th>Phone</th>
                                            <th>Assigned Module</th>
                                            <th>Status</th>
                                            <th width="90px;">Action</th>
                                        </tr>
                                    </thead>
                                    <?php if(count($schoolUsers)): ?>
                                        <tbody>
                                            <?php $count = 1 ;?>
                                            <?php $__currentLoopData = $schoolUsers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $users): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <tr data-userid="<?php echo e($users->id); ?>">
                                                <td><?php echo e($count++); ?></td>
                                                <td><?php echo e($users->self_registrationId ?? 'N/A'); ?></td>
                                                <td><?php echo e($users->name); ?></td>
                                                <td><?php echo e($users->position); ?></td>
                                                <td><?php echo e($users->email); ?></td>
                                                <td><?php echo e($users->phone); ?></td>
                                                <td>
                                                    <?php $__currentLoopData = explode(',', $users->module_names); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $module): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                        <span class="badge text-light m-1" style="background:#563d7c; font-size: 13px;  font-weight: 500;"><?php echo e(trim($module)); ?></span>
                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                </td>

                                                <!-- <td><?php echo e($users->dob ?? ''); ?></td> -->
                                                

                                                <td>
                                                    <input 
                                                        type="checkbox"
                                                        class="trainer-action-btn tr-action"
                                                        data-toggle="toggle"
                                                        data-onlabel="&nbsp;Active"
                                                        data-offlabel="&nbsp;Inactive"
                                                        data-onstyle="success"
                                                        data-offstyle="custom-off"
                                                        data-width="80"
                                                        data-height="20"
                                                        data-size="small"
                                                        <?php echo e($users->status == 'Active' ? 'checked' : ''); ?>

                                                        data-users-id="<?php echo e($users->id); ?>"
                                                    >
                                                </td>
                                                <td>
                                                    <a href="#" 
                                                    data-users-id="<?php echo e($users->id); ?>"
                                                    data-action="edit"
                                                    class="trainer-action-btn ">
                                                    Edit
                                                    </a>|<a href="#" 
                                                    data-users-id="<?php echo e($users->id); ?>"  
                                                    data-action="delete"
                                                    class="trainer-action-btn ">
                                                    Delete
                                                    </a>
                                                </td>

                                            </tr>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </tbody>
                                    <?php else: ?>
                                    <tbody>
                                        <tr><th colspan="8">No associated users found for this school.</th></tr>
                                    </tbody>
                                    <?php endif; ?>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div id="schoolUsersForm" class="col-12 mt-3" style="display: none;">
                            <div class="bg-white p-3 p-md-4 rounded">
                                <?php echo $__env->make('school.admin.add-school-admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            </div>
                        </div>
                    </div>
                </div>
    </div>
</div>

<!-- Edit viewer's detail modal -->

<div class="modal fade" id="viewerModal" tabindex="-1" aria-hidden="true" width=100>
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header d-flex justify-content-center">
        <h5 class="modal-title">Edit School Admin details</h5>
        <!-- Proper close button -->
        <button type="button" class="close btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php echo $__env->make('school.admin.edit-school-admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
      </div>
    </div>
  </div>
</div>





<link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>

<script>
    let ignoreChange = false;

    $(document).ready(function () {

        function toggleSections() {
            $('.school-admin-toggle input[name="options"]').each(function () {
                $(this).closest('label').toggleClass('active', this.checked);
            });

            if ($('#option2').is(':checked')) {
                $('#schoolUsersForm').show();
                $('#schoolUsersList').hide();
                $('#enableExportBtn').hide();
            } else {
                $('#schoolUsersForm').hide();
                $('#schoolUsersList').show();
                $('#schoolUsersList').addClass('trainer-action-btn');

                $('#enableExportBtn').css('display', 'inline-flex');
            }
        }
        $('.school-admin-toggle input[name="options"]').on('change', function () {
            toggleSections();
        });

        toggleSections();

        $('#enableExportBtn').on('click', function () {

            $('#option1').prop('checked', true);
            $('#option2').prop('checked', false);

            toggleSections();
            let schoolUserIds = [];

            $('#schoolUsersList tbody tr').each(function () {
                let userid = $(this).data('userid');
                if (userid) {
                    schoolUserIds.push(userid);
                }
            });

            if (schoolUserIds.length === 0) {
                alert('No users to export!');
                return;
            }

            $.ajax({
                url: "<?php echo e(route('export.school.admin')); ?>",
                type: "POST",
                data: {
                    school_user_ids: schoolUserIds,
                    export_type: 'excel'
                },
                headers: {
                    'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>'
                },
                xhrFields: {
                    responseType: 'blob'
                },
                success: function (blob) {

                    const url = window.URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = 'school-admins.xlsx';

                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    window.URL.revokeObjectURL(url);
                },
                error: function (xhr) {
                    console.error(xhr);
                    alert('Error generating Excel');
                }
            });
        });

    });




    $(document).ready(function() {
        $('.trainer-action-btn').click(function(e) {
            e.preventDefault();

            let id = $(this).data('users-id');
            let action = $(this).data('action');

            if (!id || !action) return;
            
            checkAction(id, action);

        });
    });


    $(document).on('change', '.tr-action', function(e) {
        if (ignoreChange) return;
        
        e.preventDefault();

        let $checkbox = $(this);
        let id = $checkbox.data('users-id');
        let action = $checkbox.prop('checked') ? 'activate' : 'deactivate';

        checkAction(id, action, $checkbox);

    });
    const schoolUsers = <?php echo json_encode($schoolUsers, 15, 512) ?>;
    function checkAction(id, action, $checkbox = null){
        let actionText = '';

        switch (action) {
            case 'activate': actionText = 'activate School Admin'; break;
            case 'deactivate': actionText = 'deactivate School Admin'; break;
            case 'delete': actionText = 'delete School Admin'; break;
            case 'edit': actionText = 'edit School Admin details'; break;
            default: actionText = 'perform this action'; break;
        }

        Swal.fire({
            title: 'Are you sure?',
            text: `Do you really want to ${actionText}?`,
            icon: 'warning',
            showCancelButton: true,
            allowOutsideClick: false,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: 'rgba(112, 112, 112, 1)',
            confirmButtonText: 'Yes, proceed!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                if(action == 'edit'){
                    const user = schoolUsers.find(u => u.id === id);
                    if (!user) {
                        alert("User not found");
                        return;
                    }
                    $('#viewerModal').modal({
                        backdrop: 'static',
                        keyboard: false
                    });
                    $('#viewerModal').find('#viewerId').val(id);
                    $('#viewerModal').find('#uid').val(user.userid);
                    $('#viewerModal').find('#trainerName').val(user.name);
                    $('#viewerModal').find('#gender').val(user.gender);
                    $('#viewerModal').find('#designation').val(user.position);
                    $('#viewerModal').find('#trainerEmail').val(user.email);
                    $('#viewerModal').find('#qualification').val(user.qualification);
                    $('#viewerModal').find('#number').val(user.phone);
                    $('#viewerModal').find('#dob').val(user.dob);
                    $('input[name="module_access[]"]').prop('checked', false);

                    if(user.module_names) {
                        const modulesArray = user.module_names.split(',').map(m => m.trim());

                        modulesArray.forEach(moduleName => {
                            $('input[name="module_access[]"]').each(function() {
                                const labelText = $(this).siblings('label').text().trim();
                                if(labelText === moduleName) {
                                    $(this).prop('checked', true);
                                }
                            });
                        });
                    }
                    $('#viewerModal').modal('show');
                }else{               
                    updateUserStatus(id, action);
                }
            }else{
                if ($checkbox) {
                    ignoreChange = true;

                    $checkbox.bootstrapToggle($checkbox.prop('checked') ? 'off' : 'on');
                    setTimeout(() => { ignoreChange = false; }, 50);
                }
                console.log("cancel event");
                return;
            }
        });

    }

    function updateUserStatus(id, action){
        $.ajax({
            url: "<?php echo e(route('admin.action')); ?>",
            type: 'POST',
            data: {
                _token: "<?php echo e(csrf_token()); ?>",
                users_id: id,
                action: action
            },
            success: function(response) {
                if(response.success) {
                    Swal.fire('Success', response.message, 'success').then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Error', response.message, 'error');
                }
            },
            error: function(xhr) {
                Swal.fire('Error', 'Something went wrong', 'error');
            }
        });
    }

</script>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.filldart-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/nep/resources/views/school/admin/view-school-admin.blade.php ENDPATH**/ ?>
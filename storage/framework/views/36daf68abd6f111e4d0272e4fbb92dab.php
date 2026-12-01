 
<?php $__env->startSection('title', $title); ?> 
<?php $__env->startSection('content'); ?>
<style>
    #filter-section{
        width: 100px !important;
    }
</style>
<div class="container">
    <div class="t-mrg2">

        <div class="all-chaptr-cards" style="margin:0px;">
        <!-- Success message -->
        <div>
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
        
        <div class="container-fluid p-0 mb-5">
            <?php if (isset($component)) { $__componentOriginal6e8a8d23a0b36e9ac664f3102a2fa4e4 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal6e8a8d23a0b36e9ac664f3102a2fa4e4 = $attributes; } ?>
<?php $component = App\View\Components\DataListingComponent::resolve(['id' => 'students-sports-mapping-table','headers' => ['Class','Section','Roll No.','Student Name', 'Sport','Mapped By','Mapped Date'],'columns' => [
                    ['data' => 'display_classname', 'name' => 'display_classname'],
                    ['data' => 'section_id', 'name' => 'section_id'],
                    ['data' => 'rollno', 'name' => 'rollno'],
                    ['data' => 'student_name', 'name' => 'student_name'],
                    ['data' => 'sport_name', 'name' => 'sport_name'],
                    ['data' => 'submitted_by', 'name' => 'submitted_by'],
                    ['data' => 'mapped_on', 'name' => 'mapped_on'],
                ],'ajaxUrl' => ''.e(route('students-sports-mapping')).'','exportButtonText' => 'Bulk Action','pageLength' => 100,'enableClassFilter' => false,'enableClassSectionFilter' => true,'enableTestStatusFilter' => true,'exportButtons' => [
                    [   
                        'type' => 'custom', 'text' => 'Students Sport Mapping', 'action' => 'ExportStudentSportsMapping'
                    ]
                ],'enableExportButtons' => false,'enableLengthMenu' => true,'enableSchoolTermsFilter' => false,'enableStudentCategoryFilter' => false,'enableStatusFilter' => false,'selectedStatus' => 'active','searchPlaceholder' => 'Students Name'] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('data-listing-component'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\DataListingComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['enable-sports-filter' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false)]); ?>
             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal6e8a8d23a0b36e9ac664f3102a2fa4e4)): ?>
<?php $attributes = $__attributesOriginal6e8a8d23a0b36e9ac664f3102a2fa4e4; ?>
<?php unset($__attributesOriginal6e8a8d23a0b36e9ac664f3102a2fa4e4); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal6e8a8d23a0b36e9ac664f3102a2fa4e4)): ?>
<?php $component = $__componentOriginal6e8a8d23a0b36e9ac664f3102a2fa4e4; ?>
<?php unset($__componentOriginal6e8a8d23a0b36e9ac664f3102a2fa4e4); ?>
<?php endif; ?>
        </div>

    </div>
</div>
</div>


<script>
 function ExportStudentSportsMapping(e, dt, node, config, selectedIds) {

    if (!selectedIds || selectedIds.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'No students selected!',
            text: 'Please select at least one student to export.',
            confirmButtonColor: '#3085d6'
        });
        return;
    }
    Swal.fire({
        title: 'Export Selected?',
        text: `You are exporting ${selectedIds.length} student(s). Continue?`,
        icon: 'info',
        showCancelButton: true,
        confirmButtonText: 'Yes, export!',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#3085d6'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                icon: 'info',
                title: 'Exporting...',
                text: 'Preparing your Excel file...',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                url: "<?php echo e(route('expoort.students-sports-mapping')); ?>",
                type: 'POST',
                contentType: "application/json",
                data: JSON.stringify({
                    _token: "<?php echo e(csrf_token()); ?>",
                    student_ids: selectedIds
                }),            
                xhrFields: { responseType: 'blob' },

                success: function (response, status, xhr) {
                    Swal.close();

                    let filename = "student_sports_mapping.xlsx";
                    const disposition = xhr.getResponseHeader('Content-Disposition');
                    if (disposition && disposition.indexOf('attachment') !== -1) {
                        const filenameRegex = /filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/;
                        const matches = filenameRegex.exec(disposition);
                        if (matches != null && matches[1]) filename = matches[1].replace(/['"]/g, '');
                    }
                    
                    const url = window.URL.createObjectURL(response);
                    const link = document.createElement('a');
                    link.href = url;
                    link.setAttribute('download', filename);
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);

                    Swal.fire({
                        icon: 'success',
                        title: 'Export Complete!',
                        text: 'Your selected data has been exported successfully.',
                        confirmButtonColor: '#3085d6'
                    });

                },
                error: function (xhr) {
                    Swal.close();
                    let msg = 'Something went wrong. Please try again.';
                    if (xhr.status === 419) msg = 'Session expired. Please refresh the page.';
                    Swal.fire({
                        icon: 'error',
                        title: 'Export Failed!',
                        text: msg,
                        confirmButtonColor: '#d33'
                    });
                }
            });
        }
    });
}
</script>



<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.filldart-app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/nep/resources/views/school/modules/students-sports-mapping.blade.php ENDPATH**/ ?>
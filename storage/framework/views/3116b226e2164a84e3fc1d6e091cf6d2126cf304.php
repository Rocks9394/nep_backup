<?php $__env->startSection('title', 'Goforfit | ' . $title); ?>
<?php $__env->startSection('content'); ?>
<div class="container">
	<div class="t-mrg2 mb-5 pb-5">

		<div class="all-chaptr-cards mb-4" style="margin: 0;">
			<div class="row">
				<?php if (isset($component)) { $__componentOriginalc254754b9d5db91d5165876f9d051922ca0066f4 = $component; } ?>
<?php $component = $__env->getContainer()->make(Illuminate\View\AnonymousComponent::class, ['view' => 'components.back-button','data' => ['title' => ''.e($title).'']]); ?>
<?php $component->withName('back-button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php $component->withAttributes(['title' => ''.e($title).'']); ?>
					 <?php $__env->slot('actionsOutside', null, []); ?> 
				        <div>
                            <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#campRegistrationModal">Camp Registration</button>
				        					        
				        </div>
				     <?php $__env->endSlot(); ?>
				 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalc254754b9d5db91d5165876f9d051922ca0066f4)): ?>
<?php $component = $__componentOriginalc254754b9d5db91d5165876f9d051922ca0066f4; ?>
<?php unset($__componentOriginalc254754b9d5db91d5165876f9d051922ca0066f4); ?>
<?php endif; ?>
			</div>
		</div>        
        <table id="campDetailsTable" class="table table-bordered tbl-style display mb-4" style="width:100%">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Camp Name</th>
                    <th>Camp Venue</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Coordinator Name</th>
                    <th>Mobile Number</th>
                    <th>Email ID</th>
                    <th>Description</th>
                    <th>Registered Students</th>
                    <th>Action</th>
                    
                </tr>
            </thead>
        </table>

	</div>
</div>
<!-- camp registration modal  -->


<div class="modal fade" id="campRegistrationModal" tabindex="-1" role="dialog" aria-labelledby="campRegistrationModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="campRegistrationModalLabel">Camp Registration</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form id="campRegistrationForm">
                <?php echo csrf_field(); ?>

                <div class="modal-body">
                    <div class="form-row">

                        <div class="form-group col-md-6">
                            <label for="camp_name">Camp Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="camp_name" name="camp_name" required maxlength="255">
                        </div>

                        <div class="form-group col-md-6">
                            <label for="camp_venue">Camp Venue <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="camp_venue" name="camp_venue" required maxlength="255">
                        </div>

                        <div class="form-group col-md-6">
                            <label for="start_date">Camp Start Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="start_date" name="start_date" required>
                        </div>

                        <div class="form-group col-md-6">
                            <label for="end_date">Camp End Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="end_date" name="end_date" required>
                        </div>

                        <div class="form-group col-md-6">
                            <label for="coordinator_name">Camp Coordinator Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="coordinator_name" name="coordinator_name" required maxlength="255">
                        </div>

                        <div class="form-group col-md-6">
                            <label for="mobile_number">Mobile Number <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" id="mobile_number" name="mobile_number" required maxlength="10" pattern="[0-9]{10}" inputmode="numeric" title="Enter a valid 10-digit mobile number">
                        </div>

                        <div class="form-group col-md-6">
                            <label for="email">Email ID <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" required maxlength="255">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="description">Camp Description</label>
                            <input type="text" class="form-control" id="description" name="description" required maxlength="255">
                        </div>

                    </div>

                    <div id="campFormErrors" class="alert alert-danger d-none"></div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveCampBtn">Save Camp</button>
                </div>
            </form>

        </div>
    </div>
</div>

<!-- share registration link modal  -->

<div class="modal fade" id="shareCampModal" tabindex="-1" role="dialog" aria-labelledby="shareCampModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="shareCampModalLabel">Share Camp Registration</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body text-center">

                <h6 id="shareCampName" class="font-weight-bold mb-3"></h6>

                <div class="form-group text-left">
                    <label>Student Registration Link</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="campRegistrationLink" readonly>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-primary" id="copyCampLink">
                                <i class="fas fa-copy"></i> Copy
                            </button>
                        </div>
                    </div>
                </div>

                <div class="row text-center mt-4">

                    <div class="col-6 mb-3">
                        <button type="button" class="btn btn-success btn-block" id="shareWhatsApp">
                            <i class="fa-brands fa-whatsapp"></i> WhatsApp
                        </button>
                    </div>

                    <div class="col-6 mb-3">
                        <button type="button" class="btn btn-primary btn-block" id="downloadCampQR">
                            <i class="fas fa-download"></i> Download QR
                        </button>
                    </div>

                </div>

                <div class="mt-3">
                    <h6>Scan QR Code to Register</h6>
                    <div id="campQRCode" class="d-flex justify-content-center p-3"></div>
                    <small class="text-muted">Scan this QR code to open the student registration form.</small>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>

        </div>
    </div>
</div>


<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    
    $(document).ready(function () {
        $('#campDetailsTable').DataTable({
           info: true,
            processing: true,
            serverSide: true,
            searchable: true,
            pageLength: 100,
            lengthMenu: [[100, 200, 300, -1], [100, 200, 300 , "All"]],
            dom: `<"top"lf><"filter-right"B>rt<"bottom"ip><"clear">`,  
            ajax: {
                url: "<?php echo e(route('fitness.camp')); ?>",
                type: 'GET',
                data: function(d) { 
                    
                },
                beforeSend: function() {
                    Swal.fire({
                        icon:'info',
                        title: 'Loading...',
                        text: 'Please wait while we fetch the data',
                        allowOutsideClick: false,
                        didOpen: () => { Swal.showLoading(); }
                    });
                },
                complete: function() {
                    Swal.close();
                }
            },  

            order: [ [1, 'asc'] ],

            columns: [
                {
                    data: null,
                    name: 'serial_no',
                    orderable: false,
                    searchable: false,
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                { data: 'camp_name', name: 'camp_name', defaultContent: '-' },
                { data: 'venue', name: 'venue', defaultContent: '-' },
                {
                    data: 'start_date',
                    name: 'start_date',
                    render: function (data) {
                        return data ? data.substring(0, 10) : '-';
                    }
                },
                {
                    data: 'end_date',
                    name: 'end_date',
                    render: function (data) {
                        return data ? data.substring(0, 10) : '-';
                    }
                },
                { data: 'coordinator_name', name: 'coordinator_name', defaultContent: '-' },
                { data: 'phone', name: 'phone', defaultContent: '-' },
                { data: 'email_id', name: 'email_id', defaultContent: '-' },
                { data: 'description', name: 'description', defaultContent: '-' },
                {
                    data: 'registered_students',
                    name: 'registered_students',
                    className: 'text-center',
                    searchable: false,
                    render: function (data) {
                        return data ?? 0;
                    }
                },                
                {
                    data: 'registration_token',
                    name: 'registration_token',
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: function (token, type, row) {
                        if (!token) {
                            return '-';
                        }

                        return `
                            <button type="button" class="btn btn-sm btn-primary share-camp-link"
                                data-token="${token}"
                                data-name="${$('<div>').text(row.camp_name || '').html()}"
                                data-venue="${$('<div>').text(row.venue || 'N/A').html()}"
                                data-start-date="${$('<div>').text(row.start_date || '').html()}"
                                data-end-date="${$('<div>').text(row.end_date || '').html()}">
                                <i class="fa fa-share-alt"></i> Share
                            </button>
                        `;
                    }
                }

            ],
            buttons: [{
                extend: 'collection',
                text: 'Export',
                className: 'exportButton itm-list',
                buttons: [
                    {
                        extend: 'excel',
                        title: 'Export',
                        exportOptions: { columns: ':visible:not(.noExport)' },
                        filename: function () { return getTimestamp(); },
                    },
                ],
            }],
            initComplete: function () {
            $   ('.dt-search input[type="search"]').attr('placeholder', 'Camp Name | Venue');
            },

            language: {
                emptyTable: "No fitness camps registered yet.",
                processing: "Loading camps..."
            }
        });
    });

    $(document).ready(function () {

        // End date must be on or after start date.
        $('#start_date').on('change', function () {
            $('#end_date').attr('min', $(this).val());

            if ($('#end_date').val() &&
                $('#end_date').val() < $(this).val()) {
                $('#end_date').val('');
            }
        });

        
        $('#campRegistrationForm').on('submit', function (e) {
            e.preventDefault();

            const form = this;
            const $button = $('#saveCampBtn');
            const $errors = $('#campFormErrors');

            $errors.addClass('d-none').empty();

            // Browser validation
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            // Additional date validation
            if ($('#end_date').val() < $('#start_date').val()) {
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Date',
                    text: 'Camp end date must be on or after start date.',
                    allowOutsideClick: false
                });
                return;
            }

            $button.prop('disabled', true).text('Saving...');

            $.ajax({
                url: "<?php echo e(route('register.camp')); ?>",
                type: "POST",
                data: $(form).serialize(),
                dataType: "json",

                success: function (response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: response.message || 'Camp registered successfully.',
                            allowOutsideClick: false,
                            confirmButtonText: 'OK'
                        }).then(() => {
                            form.reset();
                            $('#end_date').removeAttr('min');
                            $('#campRegistrationModal').modal('hide');
                        });

                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Failed!',
                            text: response.message || 'Unable to register camp.',
                            allowOutsideClick: false
                        });
                    }
                },

                error: function (xhr) {
                    let message = 'Something went wrong. Please try again.';

                    if (xhr.status === 422) {
                        const errors = xhr.responseJSON?.errors;

                        if (errors) {
                            message = Object.values(errors)
                                .flat()
                                .join('\n');
                        } else {
                            message = xhr.responseJSON?.message || message;
                        }
                    } else if (xhr.responseJSON?.message) {
                        message = xhr.responseJSON.message;
                    }

                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: message,
                        confirmButtonText: 'OK'
                    });
                },

                complete: function () {
                    $button.prop('disabled', false).text('Save Camp');
                }
            });
        });

    });

    //Share camp link
    let currentCampDetails = {};

    $(document).on('click', '.share-camp-link', function () {

        const token = $(this).attr('data-token');
        const campName = $(this).attr('data-name');
        currentCampDetails = {
            name: campName,
            venue: $(this).attr('data-venue') || 'N/A',
            startDate: $(this).attr('data-start-date') || 'N/A',
            endDate: $(this).attr('data-end-date') || 'N/A'
        };

        const registrationLink = "<?php echo e(url('fitness-camp/student-registeration')); ?>/" + encodeURIComponent(token);

        $('#shareCampName').text(campName);
        $('#campRegistrationLink').val(registrationLink);

        // Generate QR Code
        $('#campQRCode').empty();

        new QRCode(document.getElementById('campQRCode'), {
            text: registrationLink,
            width: 200,
            height: 200,
            colorDark: '#000000',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.H
        });

        $('#shareCampModal').modal('show');
    });


    // Copy Registration Link
    $('#copyCampLink').on('click', async function () {

        const link = $('#campRegistrationLink').val();

        try {
            await navigator.clipboard.writeText(link);

            Swal.fire({
                icon: 'success',
                title: 'Copied!',
                text: 'Registration link copied successfully.',
                timer: 1500,
                showConfirmButton: false
            });

        } catch (error) {

            const input = document.getElementById('campRegistrationLink');
            input.select();
            document.execCommand('copy');

            Swal.fire({
                icon: 'success',
                title: 'Copied!',
                text: 'Registration link copied successfully.',
                timer: 1500,
                showConfirmButton: false
            });
        }
    });


    // Share on WhatsApp
    $('#shareWhatsApp').on('click', async function () {

        const link = $('#campRegistrationLink').val();
        const campName = $('#shareCampName').text();

        const message = `Registration is now open for ${campName}.

Students can register using this link:
${link}

The QR code is attached for quick access.`;
        const qrContainer = document.getElementById('campQRCode');
        const qrCanvas = qrContainer.querySelector('canvas');

        if (qrCanvas && navigator.share && navigator.canShare) {
            try {
                const blob = await new Promise(function (resolve) {
                    qrCanvas.toBlob(resolve, 'image/png');
                });

                if (!blob) {
                    throw new Error('Unable to create QR image.');
                }

                const qrFile = new File([blob], 'fitness-camp-registration-qr.png', {
                    type: 'image/png'
                });

                if (navigator.canShare({files: [qrFile]})) {
                    await navigator.share({
                        title: campName + ' Registration',
                        text: message,
                        files: [qrFile]
                    });
                    return;
                }
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }
            }
        }

        window.open('https://wa.me/?text=' + encodeURIComponent(message), '_blank');
        Swal.fire({
            icon: 'info',
            title: 'Link shared',
            text: 'This browser cannot attach the QR image to WhatsApp. Use Download QR to share the image separately.',
            allowOutsideClick: false,
            confirmButtonText: 'OK'
        });
    });


    // Download QR Code
    $('#downloadCampQR').on('click', function () {

        const qrContainer = document.getElementById('campQRCode');
        const qrCanvas = qrContainer.querySelector('canvas');
        const qrImage = qrContainer.querySelector('img');

        if (!qrCanvas && !qrImage) {
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'QR Code is not generated yet.',
                allowOutsideClick: false
            });
            return;
        }

        const cardCanvas = document.createElement('canvas');
        const context = cardCanvas.getContext('2d');
        const width = 900;
        const height = 1120;
        const padding = 70;
        const qrSize = 560;
        const qrSource = qrCanvas || qrImage;

        cardCanvas.width = width;
        cardCanvas.height = height;
        context.fillStyle = '#f6f8fc';
        context.fillRect(0, 0, width, height);
        context.fillStyle = '#172b4d';
        context.fillRect(0, 0, width, 210);

        context.textAlign = 'center';
        context.fillStyle = '#ffffff';
        context.font = 'bold 42px Arial';
        context.fillText('Fitness Camp Student Registration', width / 2, 78);
        context.font = 'bold 34px Arial';
        context.fillText(currentCampDetails.name || 'Camp Registration', width / 2, 145);

        context.fillStyle = '#ffffff';
        context.fillRect((width - qrSize) / 2, 255, qrSize, qrSize);
        context.drawImage(qrSource, (width - qrSize) / 2, 255, qrSize, qrSize);

        context.textAlign = 'left';
        context.fillStyle = '#26364b';
        context.font = 'bold 28px Arial';
        context.fillText('Venue', padding, 900);
        context.font = '26px Arial';
        context.fillText(currentCampDetails.venue || 'N/A', padding, 940);
        context.font = 'bold 28px Arial';
        context.fillText('Dates', padding, 995);
        context.font = '26px Arial';
        context.fillText(
            formatCampDate(currentCampDetails.startDate) + ' - ' + formatCampDate(currentCampDetails.endDate),
            padding,
            1035
        );
        context.textAlign = 'center';
        context.fillStyle = '#8490a3';
        context.font = '22px Arial';
        context.fillText('Scan the QR code to register', width / 2, 1090);

        const link = document.createElement('a');
        link.href = cardCanvas.toDataURL('image/png');
        link.download = (currentCampDetails.name || 'Fitness_Camp').replace(/[^a-z0-9]+/gi, '_') + '_QR.png';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    });

    function formatCampDate(value) {
        if (!value || value === 'N/A') {
            return 'N/A';
        }

        const date = new Date(value);
        return Number.isNaN(date.getTime())
            ? value
            : date.toLocaleDateString('en-IN', {
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            });
    }




</script>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.filldart-app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /var/www/nep/resources/views/school/camp.blade.php ENDPATH**/ ?>
<div class="card border-0 shadow-sm mx-auto">
    <div class="card-body d-flex align-items-center justify-content-between gap-3 flex-wrap p-4">
        <div class="text-primary flex-shrink-0">
            <i class="fa-solid fa-school fa-4x" aria-hidden="true" style="color: #434386"></i>
        </div>
        <div class="flex-grow-1">
            <h2 class="mb-2">Welcome {{ Auth::user()->name }}!</h2>
            <h3 class="mb-2">Request School Mapping</h3>
            <p class="text-muted mb-0">Select your school or share your Reg. ID <b>({{ Auth::user()->self_registrationId }})</b> with school for trainer mapping.</p>
            <div id="trainerSchoolMappingFeedback" class="d-none text-danger" role="alert"></div>
        </div>
        <button type="button" class="btn btn-primary px-4 flex-shrink-0" id="trainerSchoolMappingCheckButton">
            Request Mapping
        </button>
        <button type="button" class="btn btn-secondary px-4 flex-shrink-0" id="trainerSchoolMappingStatus">
            Request Status
        </button>
    </div>
</div>
<!-- school mapping modal  -->
<div class="modal fade" id="trainerSchoolMappingModal" tabindex="-1" aria-labelledby="trainerSchoolMappingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-white">
                <div>
                    <h5 class="modal-title fw-bold" id="trainerSchoolMappingModalLabel"><i class="fa-solid fa-school me-2 text-primary"></i>Select a School</h5>
                    <p class="text-muted small mb-0 mt-1">Search and select your school to send a mapping request.</p>
                </div>
                <button type="button" class="btn-close btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="trainerSchoolMappingForm">
                <div class="modal-body p-4">
                    <div id="trainerSchoolMappingModalFeedback" class="alert alert-danger d-none" role="alert"></div>
                    <input type="hidden" name="school_id" id="trainerSchoolMappingSchoolId">
                    <div>
                        <label for="trainerSchoolSearch" class="form-label fw-semibold">Search for your school</label>
                        <div class="d-flex align-items-center gap-2">
                            <div class="flex-grow-1">
                                <div class="input-group">
                                    <span class="input-group-text bg-white p-3"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                                    <input type="search" class="form-control" id="trainerSchoolSearch" autocomplete="off" placeholder="Enter school name or code">
                                </div>
                                <div id="trainerSchoolSearchResults" class="list-group mt-1" style="display:none;max-height:220px;overflow-y:auto;overscroll-behavior:contain;"></div>
                            </div>
                        </div>
                    </div>
                    <div id="trainerSelectedSchool" class="alert alert-info mt-3 d-none mb-0"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn trainer-mapping-cancel-btn" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success px-4" id="trainerSchoolMappingSubmitButton" disabled><i class="fa-solid fa-paper-plane me-2"></i>Send Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="trainerSchoolMappingStatusModal" tabindex="-1" aria-labelledby="trainerSchoolMappingStatusModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="trainerSchoolMappingStatusModalLabel">School Mapping Request Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="trainerSchoolMappingStatusLoading" class="text-center py-4 d-none">
                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                    <span class="ms-2">Loading requests...</span>
                </div>
                <div id="trainerSchoolMappingStatusFeedback" class="alert alert-danger d-none" role="alert"></div>
                <div id="trainerSchoolMappingRequestsTable" class="table-responsive d-none">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">School</th>
                                <th scope="col">Requested On</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody id="trainerSchoolMappingRequests"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(function () {
        const checkUrl = @json(route('guest.trainer.check-data'));
        const mappingUrl = @json(route('guest.trainer.school-mapping'));
        const requestsUrl = @json(route('guest.trainer.school-mapping.requests'));
        const schoolSearchUrl = @json(route('fitness.camp.search-schools'));
        const csrfToken = $('meta[name="csrf-token"]').attr('content');
        const modalElement = document.getElementById('trainerSchoolMappingModal');
        const statusModalElement = document.getElementById('trainerSchoolMappingStatusModal');
        let schoolSearchTimer;

        function renderMappingRequests(requests) {
            const rows = $('#trainerSchoolMappingRequests').empty();

            if (!requests.length) {
                rows.append(
                    $('<tr>').append(
                        $('<td>', { colspan: 3, class: 'text-center text-muted py-4' }).text('No school mapping requests found.')
                    )
                );
                return;
            }

            requests.forEach(function (request) {
                const badgeClass = request.status === 'Mapped' ? 'bg-success' : 'bg-warning text-dark';
                const row = $('<tr>');

                row.append($('<td>').text(request.school_name));
                row.append($('<td>').text(request.requested_at || 'N/A'));
                row.append(
                    $('<td>').append(
                        $('<span>', { class: 'badge ' + badgeClass }).text(request.status)
                    )
                );
                rows.append(row);
            });
        }

        function showFeedback(element, message, type) {
            element
                .removeClass('d-none alert-danger alert-success alert-warning')
                .addClass('alert-' + type)
                .text(message);
        }

        function showRequestError(element, xhr) {
            const response = xhr.responseJSON || {};

            if (response.profile_url) {
                element
                    .removeClass('d-none alert alert-danger alert-success alert-warning')
                    .addClass('text-danger')
                    .empty()
                    .append(document.createTextNode('Please complete your '));

                $('<a>', {
                    href: response.profile_url,
                    class: 'text-danger fw-bold'
                }).text('Profile').appendTo(element);

                element.append(document.createTextNode(' to request school mapping.'));
                return;
            }

            showFeedback(element, response.message || 'Unable to complete your request. Please try again.', 'danger');
        }

        function clearSchoolSelection() {
            $('#trainerSchoolMappingSchoolId').val('');
            $('#trainerSelectedSchool').addClass('d-none').empty();
            $('#trainerSchoolMappingSubmitButton').prop('disabled', true);
        }

        function renderSchoolResults(schools) {
            const results = $('#trainerSchoolSearchResults').empty();

            if (!schools.length) {
                results.append($('<div class="list-group-item text-muted"></div>').text('No schools found.'));
                results.show();
                return;
            }

            schools.forEach(function (school) {
                const option = $('<button type="button" class="list-group-item list-group-item-action text-dark"></button>');
                option.text(school.school_name + (school.school_code ? ' (' + school.school_code + ')' : ''));
                option.on('click', function () {
                    $('#trainerSchoolMappingSchoolId').val(school.id);
                    $('#trainerSchoolSearch').val(school.school_name);
                    $('#trainerSelectedSchool').text('Selected school: ' + school.school_name).removeClass('d-none');
                    $('#trainerSchoolSearchResults').empty().hide();
                    $('#trainerSchoolMappingSubmitButton').prop('disabled', false);
                });
                results.append(option);
            });

            results.show();
        }

        $('#trainerSchoolMappingCheckButton').on('click', function () {
            const button = $(this).prop('disabled', true);
            const feedback = $('#trainerSchoolMappingFeedback').addClass('d-none').empty();

            $.ajax({
                url: checkUrl,
                type: 'POST',
                dataType: 'json',
                data: { _token: csrfToken }
            })
                .done(function () {
                    $('#trainerSchoolMappingModalFeedback').addClass('d-none').empty();
                    window.bootstrap.Modal.getOrCreateInstance(modalElement).show();
                    $('#trainerSchoolSearch').trigger('focus');
                })
                .fail(function (xhr) {
                    showRequestError(feedback, xhr);
                })
                .always(function () {
                    button.prop('disabled', false);
                });
        });

        $('#trainerSchoolMappingStatus').on('click', function () {
            const button = $(this).prop('disabled', true);
            const loading = $('#trainerSchoolMappingStatusLoading').removeClass('d-none');
            const feedback = $('#trainerSchoolMappingStatusFeedback').addClass('d-none').empty();
            $('#trainerSchoolMappingRequestsTable').addClass('d-none');
            window.bootstrap.Modal.getOrCreateInstance(statusModalElement).show();

            $.getJSON(requestsUrl)
                .done(function (response) {
                    renderMappingRequests(response.requests || []);
                    $('#trainerSchoolMappingRequestsTable').removeClass('d-none');
                })
                .fail(function (xhr) {
                    showFeedback(feedback, xhr.responseJSON?.message || 'Unable to load mapping requests.', 'danger');
                })
                .always(function () {
                    loading.addClass('d-none');
                    button.prop('disabled', false);
                });
        });

        $('#trainerSchoolSearch').on('input', function () {
            clearTimeout(schoolSearchTimer);
            clearSchoolSelection();

            const search = $(this).val().trim();
            const results = $('#trainerSchoolSearchResults').empty().hide();

            if (search.length < 2) {
                return;
            }

            schoolSearchTimer = setTimeout(function () {
                $.getJSON(schoolSearchUrl, { search: search })
                    .done(function (response) {
                        renderSchoolResults(response.schools || []);
                    })
                    .fail(function () {
                        showFeedback($('#trainerSchoolMappingModalFeedback'), 'Unable to search schools. Please try again.', 'danger');
                    });
            }, 300);
        });

        $('#trainerSchoolMappingForm').on('submit', function (event) {
            event.preventDefault();

            const submitButton = $('#trainerSchoolMappingSubmitButton').prop('disabled', true);
            const feedback = $('#trainerSchoolMappingModalFeedback').addClass('d-none').empty();

            $.ajax({
                url: mappingUrl,
                type: 'POST',
                dataType: 'json',
                data: {
                    _token: csrfToken,
                    school_id: $('#trainerSchoolMappingSchoolId').val()
                }
            })
                .done(function (response) {
                    window.bootstrap.Modal.getOrCreateInstance(modalElement).hide();
                Swal.fire({
                    icon: 'success',
                    title: 'Request Submitted',
                    text: response.message
                });
                })
                .fail(function (xhr) {
                    showRequestError(feedback, xhr);
                    submitButton.prop('disabled', false);
                });
        });

        $(modalElement).on('hidden.bs.modal', function () {
            clearTimeout(schoolSearchTimer);
            $('#trainerSchoolSearch').val('');
            $('#trainerSchoolSearchResults').empty().hide();
            $('#trainerSchoolMappingModalFeedback').addClass('d-none').empty();
            clearSchoolSelection();
        });
    });
</script>
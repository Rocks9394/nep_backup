
@extends('layouts.filldart-app')

@section('title', $title)

@section('content')

<style>
        html, body {
        height: 100%;
        overflow: hidden;
    }

    .guest-page-wrapper {
        height: calc(100vh - 70px);
        overflow: hidden;
    }

    .guest-page-wrapper > .row {
        height: 100%;
        flex-wrap: nowrap;
    }

    .guest-page-wrapper > .row > * {
        min-height: 0;
    }

    .guest-page-wrapper .main-content {
        height: 100%;
        min-height: 0;
        overflow-y: auto;
        overflow-x: hidden;
        padding-bottom: 30px;
        scrollbar-width: thin;
        scrollbar-color: #c5cbd5 transparent;
    }

    .guest-page-wrapper .main-content::-webkit-scrollbar {
        width: 6px;
    }

    .guest-page-wrapper .main-content::-webkit-scrollbar-thumb {
        background: #c5cbd5;
        border-radius: 10px;
    }

    .guest-page-wrapper .main-content::-webkit-scrollbar-track {
        background: transparent;
    }
    .guest-dashboard-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 25px;
    }

    .guest-dashboard-header h3 {
        font-size: 24px;
        font-weight: 700;
        color: #172b4d;
        margin: 0;
    }

    .guest-dashboard-header small {
        display: block;
        margin-top: 5px;
        color: #7b8794;
    }

    .guest-add-student-btn {
        border-radius: 8px;
        padding: 10px 18px;
        font-weight: 600;
        white-space: nowrap;
    }

    .guest-add-student-btn:hover {
        background: #0875b3;
        border-color: #0875b3;
    }

    .guest-student-card {
        position: relative;
        height: 100%;
        min-height: 205px;
        padding: 22px;
        border: 1px solid #e5edf5;
        border-radius: 16px;
        background: #ffffff;
        box-shadow: 0 4px 18px rgba(23, 43, 77, 0.07);
        transition: all 0.25s ease;
        overflow: hidden;
    }

    .guest-student-card::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 5px;
        background: linear-gradient(90deg, #292775, #292775);
    }

    .guest-student-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 25px rgba(23, 43, 77, 0.12);
        border-color: #b8d9f1;
    }

    .guest-student-card h5 {
        font-size: 19px;
        font-weight: 700;
        color: #292775;
        margin: 0 0 8px;
        line-height: 1.4;
        overflow-wrap: anywhere;
        padding-right: 75px;
    }

    .guest-student-remove-btn {
        position: absolute;
        top: 13px;
        right: 13px;
        z-index: 1;
    }

    .guest-student-school {
        font-size: 14px;
        font-weight: 600;
        color: #292775;
        margin-bottom: 18px;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .guest-student-details {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }

    .guest-student-detail {
        padding: 11px 8px;
        background: #f5f9fc;
        border-radius: 10px;
        text-align: center;
        min-width: 0;
    }

    .guest-student-detail span {
        display: block;
        font-size: 11px;
        color: #7b8794;
        margin-bottom: 5px;
        font-weight: 500;
    }

    .guest-student-detail strong {
        display: block;
        font-size: 14px;
        color: #172b4d;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .guest-student-carousel {
        position: relative;
        display: flex;
        align-items: center;
        gap: 14px;
        width: 100%;
    }

    .guest-student-slider {
        display: flex;
        flex: 1;
        min-width: 0;
        gap: 18px;
        overflow-x: auto;
        scroll-behavior: smooth;
        scroll-snap-type: x mandatory;
        scrollbar-width: none;
        padding: 8px 3px 18px;
        -webkit-overflow-scrolling: touch;
    }

    .guest-student-slider::-webkit-scrollbar {
        display: none;
    }

    .guest-student-slide {
        flex: 0 0 100%;
        min-width: 0;
        scroll-snap-align: start;
    }

    @media (min-width: 1200px) {
        .guest-student-slide {
            flex-basis: calc((100% - 36px) / 3);
        }
    }

    @media (min-width: 768px) and (max-width: 1199px) {
        .guest-student-slide {
            flex-basis: calc((100% - 18px) / 2);
        }
    }

    .guest-student-controls {
        display: flex;
        justify-content: center;
        gap: 9px;
        flex-shrink: 0;
    }

    .guest-student-controls .btn {
        width: 42px;
        height: 42px;
        padding: 0;
        display: flex;
        justify-content: center;
        align-items: center;
        border-radius: 50%;
        border: 1px solid #dce5ed;
        color: #292775;
        background: #ffffff;
        transition: all 0.2s ease;
    }

    .guest-student-controls .btn:hover:not(:disabled) {
        background: #292775;
        color: #ffffff;
        border-color: #292775;
    }

    .guest-student-controls .btn:disabled {
        opacity: 0.35;
        cursor: not-allowed;
        background: #ffffff;
    }

    .guest-empty-state {
        padding: 45px 20px;
        text-align: center;
        background: #ffffff;
        border: 1px dashed #dce5ed;
        border-radius: 14px;
    }

    .guest-empty-state i {
        font-size: 40px;
        color: #aab7c4;
        margin-bottom: 15px;
    }

    .guest-empty-state h5 {
        color: #172b4d;
        font-weight: 600;
    }

    .guest-empty-state p {
        color: #7b8794;
        margin-bottom: 0;
    }

    @media (max-width: 767px) {
        .guest-dashboard-header {
            align-items: center;
        }

        .guest-dashboard-header h3 {
            font-size: 20px;
        }

        .guest-dashboard-header small {
            font-size: 12px;
        }

        .guest-add-student-btn {
            padding: 9px 12px;
            font-size: 13px;
        }

        .guest-student-carousel {
            gap: 8px;
        }

        .guest-student-controls {
            gap: 5px;
        }

        .guest-student-controls .btn {
            width: 34px;
            height: 34px;
        }

        .guest-student-card {
            padding: 18px;
        }
    }

    @media (max-width: 400px) {
        .guest-student-detail {
            padding: 9px 5px;
        }

        .guest-student-detail strong {
            font-size: 12px;
        }

        .guest-student-detail span {
            font-size: 10px;
        }
    }
</style>

<div class="container-fluid guest-page-wrapper">
    <div class="row">
        @include('fill-darts.layouts.sidebar')

        <div class="col pt-3 pb-4 mb-5 main-content ">
            <div class="guest-dashboard-header">
                <div>
                    <h3>Member Details</h3>
                    <small>Manage your members' information.</small>
                </div>
                <button type="button" class="btn btn-primary guest-add-student-btn" data-bs-toggle="modal" data-bs-target="#guestAddStudentModal">
                    <i class="fa-solid fa-plus me-1"></i>
                    Add Member
                </button>
            </div>

            @if($guestStudents->count() > 3)
                <div class="guest-student-carousel">
                    <button type="button" class="btn guest-slider-btn" id="guestStudentPrevious" aria-label="Previous student" disabled>
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>

                    <div class="guest-student-slider" id="guestStudentSlider" role="region" aria-label="Student cards" tabindex="0">
                        @foreach($guestStudents as $student)
                            <div class="guest-student-slide">
                                <article class="guest-student-card" onclick="showStudent({{ $student->id }});" data-student-id="{{ $student->id }}">
                                    <button type="button" class="btn guest-student-remove-btn" data-student-id="{{ $student->id }}" aria-label="Remove {{ $student->student_name }}">
                                        <i class="fa-solid fa-xmark text-danger" aria-hidden="true"></i>
                                    </button>
                                    <h5><i class="fa-solid fa-user-graduate me-2" style="color:#292775;"></i>{{ $student->student_name }}</h5>
                                    <div class="guest-student-school"><i class="fa-solid fa-school me-1"></i>{{ $student->school_name }} ({{ $student->school_code }})</div>
                                    <div class="guest-student-details">
                                        <div class="guest-student-detail">
                                            <span>CLASS</span>
                                            <strong>{{ $student->class_name ?: 'N/A' }}</strong>
                                        </div>
                                        <div class="guest-student-detail">
                                            <span>SECTION</span>
                                            <strong>{{ $student->section ?: 'N/A' }}</strong>
                                        </div>
                                        <div class="guest-student-detail">
                                            <span>ROLL NO.</span>
                                            <strong>{{ $student->rollno ?: 'N/A' }}</strong>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" class="btn guest-slider-btn" id="guestStudentNext" aria-label="Next student">
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>
                </div>
            @else
                <div class="row g-3">
                    @forelse($guestStudents as $student)
                        <div class="col-12 col-md-6 col-xl-4">
                            <article class="guest-student-card" onclick="showStudent({{ $student->id }});" data-student-id="{{ $student->id }}">
                                <button type="button" class="btn guest-student-remove-btn" data-student-id="{{ $student->id }}" aria-label="Remove {{ $student->student_name }}">
                                    <i class="fa-solid fa-xmark text-danger" aria-hidden="true"></i>
                                </button>
                                <h5><i class="fa-solid fa-user-graduate me-2" style="color:#292775;"></i>{{ $student->student_name }}</h5>
                                <div class="guest-student-school"><i class="fa-solid fa-school me-1"></i>{{ $student->school_name }} ({{ $student->school_code }})</div>
                                <div class="guest-student-details">
                                    <div class="guest-student-detail">
                                        <span>CLASS</span>
                                        <strong>{{ $student->class_name ?: 'N/A' }}</strong>
                                    </div>
                                    <div class="guest-student-detail">
                                        <span>SECTION</span>
                                        <strong>{{ $student->section ?: 'N/A' }}</strong>
                                    </div>
                                    <div class="guest-student-detail">
                                        <span>ROLL NO.</span>
                                        <strong>{{ $student->rollno ?: 'N/A' }}</strong>
                                    </div>
                                </div>
                            </article>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="guest-empty-state">
                                <i class="fa-solid fa-user-graduate d-block"></i>
                                <h5>No Members Added Yet</h5>
                                <p>Click on Add Member to add your member.</p>
                            </div>
                        </div>
                    @endforelse
                </div>
            @endif

            @include('fill-darts.layouts.additional-fitness')

        </div>
    </div>
</div>

<div class="modal fade" id="guestAddStudentModal" tabindex="-1" aria-labelledby="guestAddStudentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="guestAddStudentModalLabel">Add Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div id="guestAddStudentError" class="alert alert-danger" role="alert" style="display:none;"></div>

                <form id="guestStudentLookupForm">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label for="guestStudentUserId" class="form-label">User ID</label>
                            <input type="text" class="form-control" id="guestStudentUserId"
                                name="user_id" maxlength="100" placeholder="Enter User Id" autocomplete="off" required>
                        </div>

                        <div class="col-md-5">
                            <label for="guestStudentDob" class="form-label">Date of Birth</label>
                            <input type="date" class="form-control" id="guestStudentDob"
                                name="dob" required>
                        </div>

                        <div class="col-md-2">
                            <button type="submit" class="btn btn-outline-primary w-100"
                                    id="guestSearchStudent">
                                Search
                            </button>
                        </div>
                    </div>
                </form>

                <div id="guestStudentDetails" class="alert alert-info mt-3 mb-0" role="status" style="display:none;">
                    <p class="mb-2">Please verify these details before adding this member:</p>
                    <h6 class="mb-2" id="guestStudentName"></h6>
                    <div><strong>School:</strong> <span id="guestStudentSchool"></span></div>
                    <div><strong>Class:</strong> <span id="guestStudentClass"></span></div>
                    <div><strong>Section:</strong> <span id="guestStudentSection"></span></div>
                    <div><strong>Roll No.:</strong> <span id="guestStudentRollNo"></span></div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="guestConfirmAddStudent" disabled>Confirm and Add Member</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(function () {
        const studentSlider = document.getElementById('guestStudentSlider');

        if (studentSlider) {
            const previousButton = document.getElementById('guestStudentPrevious');
            const nextButton = document.getElementById('guestStudentNext');

            function updateStudentSliderButtons() {
                const maxScrollLeft = studentSlider.scrollWidth - studentSlider.clientWidth;
                previousButton.disabled = studentSlider.scrollLeft <= 2;
                nextButton.disabled = studentSlider.scrollLeft >= maxScrollLeft - 2;
            }

            function slideStudents(direction) {
                const firstSlide = studentSlider.querySelector('.guest-student-slide');

                if (!firstSlide) {
                    return;
                }

                const slideWidth = firstSlide.getBoundingClientRect().width;
                const sliderGap = parseFloat(getComputedStyle(studentSlider).gap) || 0;

                studentSlider.scrollBy({
                    left: direction * (slideWidth + sliderGap),
                    behavior: 'smooth'
                });
            }

            previousButton.addEventListener('click', function () {
                slideStudents(-1);
            });

            nextButton.addEventListener('click', function () {
                slideStudents(1);
            });

            studentSlider.addEventListener('scroll', updateStudentSliderButtons);
            window.addEventListener('resize', updateStudentSliderButtons);

            updateStudentSliderButtons();
        }

        const studentSearchUrl = @json(route('guest.student.search'));
        const mappingUrl = @json(route('guest.student.mapping'));
        const unmappingUrl = @json(route('guest.student.mapping.remove', ['studentId' => '__STUDENT_ID__']));

        let selectedStudent = null;

        function showSearchError(message) {
            $('#guestAddStudentError').text(message).show();
        }

        function resetStudentSelection() {
            selectedStudent = null;
            $('#guestStudentDetails').hide();
            $('#guestConfirmAddStudent').prop('disabled', true);
        }

        $('#guestStudentLookupForm').on('submit', function (event) {
            event.preventDefault();
            resetStudentSelection();
            $('#guestAddStudentError').hide().empty();

            const button = $('#guestSearchStudent').prop('disabled', true);

            $.ajax({
                url: studentSearchUrl,
                type: 'POST',
                dataType: 'json',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    user_id: $('#guestStudentUserId').val().trim(),
                    dob: $('#guestStudentDob').val()
                }
            })
                .done(function (response) {
                    selectedStudent = response.student;
                    $('#guestStudentName').text(selectedStudent.student_name);
                    $('#guestStudentSchool').text(
                        selectedStudent.school_name + (selectedStudent.school_code ? ' (' + selectedStudent.school_code + ')' : '')
                    );
                    $('#guestStudentClass').text(selectedStudent.class_name || 'N/A');
                    $('#guestStudentSection').text(selectedStudent.section || 'N/A');
                    $('#guestStudentRollNo').text(selectedStudent.rollno || 'N/A');
                    $('#guestStudentDetails').show();
                    $('#guestConfirmAddStudent').prop('disabled', false);
                })
                .fail(function (xhr) {
                    const message = xhr.responseJSON?.message || 'Unable to search for this student. Please try again.';
                    showSearchError(message);
                })
                .always(function () {
                    button.prop('disabled', false);
                });
        });

        $('#guestStudentUserId, #guestStudentDob').on('input change', function () {
            resetStudentSelection();
            $('#guestAddStudentError').hide().empty();
        });

        $('#guestConfirmAddStudent').on('click', function () {
            if (!selectedStudent) {
                return;
            }

            const button = $(this).prop('disabled', true);
            $('#guestAddStudentError').hide().empty();

            $.ajax({
                url: mappingUrl,
                type: 'POST',
                dataType: 'json',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    student_id: selectedStudent.id,
                    user_id: $('#guestStudentUserId').val().trim(),
                    dob: $('#guestStudentDob').val()
                }
            })
                .done(function () {
                    window.location.reload();
                })
                .fail(function (xhr) {
                    const message = xhr.responseJSON?.message || 'Unable to add this student. Please try again.';
                    showSearchError(message);
                    button.prop('disabled', false);
                });
        });

        $('.guest-student-remove-btn').on('click', function (event) {
            event.stopPropagation();
            const button = $(this);
            const studentId = button.data('student-id');

            Swal.fire({
                title: 'Are you sure?',
                text: 'Are you sure you want to remove this member?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                allowOutsideClick: false,
                confirmButtonText: 'Yes, remove it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {

                if (!result.isConfirmed) {
                    return;
                }

                button.prop('disabled', true);

                $.ajax({
                    url: unmappingUrl.replace('__STUDENT_ID__', studentId),
                    type: 'DELETE',
                    dataType: 'json',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content')
                    }
                })
                .done(function () {
                    Swal.fire({
                        title: 'Removed!',
                        text: 'Member has been removed successfully.',
                        icon: 'success',
                        allowOutsideClick: false,
                        showConfirmButton: true
                    }).then(() => {
                        window.location.reload();
                    });
                })
                .fail(function (xhr) {
                    const message = xhr.responseJSON?.message ||
                        'Unable to remove this member. Please try again.';

                    Swal.fire({
                        title: 'Error!',
                        text: message,
                        icon: 'error',
                        confirmButtonColor: '#d33'
                    });

                    button.prop('disabled', false);
                });
            });
        });

        $('#guestAddStudentModal').on('hidden.bs.modal', function () {
            resetStudentSelection();
            $('#guestAddStudentError').hide().empty();
            $('#guestStudentLookupForm')[0].reset();
        });
    });

    function showStudent(studentId) {
        alert(studentId);
    }
</script>

@endsection
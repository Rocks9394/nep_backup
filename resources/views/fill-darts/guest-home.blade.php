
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

    .guest-search-results {
        max-height: 250px;
        overflow-y: auto;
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
                    <h3>My Children</h3>
                    <small>Manage your children's information</small>
                </div>
                <button type="button" class="btn btn-primary guest-add-student-btn" data-bs-toggle="modal" data-bs-target="#guestAddStudentModal">
                    <i class="fa-solid fa-plus me-1"></i>
                    Add Student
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
                                <h5>No Students Added Yet</h5>
                                <p>Click on Add Student to add your child.</p>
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
                <h5 class="modal-title" id="guestAddStudentModalLabel">Add Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div id="guestAddStudentError" class="alert alert-danger" role="alert" style="display:none;"></div>

                <div id="guestSchoolSearchWrap">
                    <label for="guestSchoolSearch" class="form-label">Search School</label>
                    <input type="search" class="form-control" id="guestSchoolSearch" placeholder="Search by school name or school code" autocomplete="off">
                    <small class="form-text text-muted">Enter at least 2 characters.</small>
                    <div id="guestSchoolSearchResults" class="list-group guest-search-results mt-2" style="display:none;"></div>
                </div>

                <div id="guestSelectedSchool" class="alert alert-success" style="display:none;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <strong>Selected School:</strong>
                            <span id="guestSelectedSchoolName"></span>
                            <div class="small mt-1">Code: <span id="guestSelectedSchoolCode"></span></div>
                        </div>
                        <button type="button" class="btn btn-sm btn-info" id="guestChangeSchool">Change</button>
                    </div>
                </div>

                <div id="guestStudentSearchWrap" class="mt-4" style="display:none;">
                    <label for="guestStudentSearch" class="form-label">Search Student</label>
                    <input type="search" class="form-control" id="guestStudentSearch" placeholder="Search by student name" autocomplete="off">
                    <small class="form-text text-muted">Enter at least 2 characters.</small>
                    <div id="guestStudentSearchResults" class="list-group guest-search-results mt-2" style="display:none;"></div>
                </div>

                <div id="guestSelectedStudent" class="alert alert-info mt-3 mb-0" style="display:none;"></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="guestConfirmAddStudent" disabled>Add Student</button>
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

        const schoolSearchUrl = @json(route('fitness.camp.search-schools'));
        const studentSearchUrl = @json(route('fitness.camp.search-students'));
        const mappingUrl = @json(route('guest.student.mapping'));

        let selectedSchool = null;
        let selectedStudent = null;
        let schoolSearchTimer;
        let studentSearchTimer;

        function showSearchError(message) {
            $('#guestAddStudentError').text(message).show();
        }

        function resetStudentSelection() {
            selectedStudent = null;
            $('#guestStudentSearch').val('');
            $('#guestStudentSearchResults').empty().hide();
            $('#guestSelectedStudent').empty().hide();
            $('#guestConfirmAddStudent').prop('disabled', true);
        }

        function renderSchoolResults(schools) {
            const results = $('#guestSchoolSearchResults').empty();

            if (schools.length === 0) {
                results.append($('<div class="list-group-item text-muted"></div>').text('No schools found.'));
                results.show();
                return;
            }

            schools.forEach(function (school) {
                const button = $('<button type="button" class="list-group-item list-group-item-action"></button>');

                button.text(school.school_name + (school.school_code ? ' (' + school.school_code + ')' : ''));

                button.on('click', function () {
                    selectedSchool = school;
                    $('#guestSelectedSchoolName').text(school.school_name);
                    $('#guestSelectedSchoolCode').text(school.school_code || 'N/A');
                    $('#guestSchoolSearchWrap').hide();
                    $('#guestSchoolSearchResults').empty().hide();
                    $('#guestSelectedSchool').show();
                    $('#guestStudentSearchWrap').show();
                    resetStudentSelection();
                    $('#guestStudentSearch').trigger('focus');
                });

                results.append(button);
            });

            results.show();
        }

        function renderStudentResults(students) {
            const results = $('#guestStudentSearchResults').empty();

            if (students.length === 0) {
                results.append($('<div class="list-group-item text-muted"></div>').text('No students found.'));
                results.show();
                return;
            }

            students.forEach(function (student) {
                const button = $('<button type="button" class="list-group-item list-group-item-action"></button>');

                button.text(
                    student.student_name + ' | ' + (student.class_name || 'N/A') +
                    ' | Section ' + (student.section || 'N/A') +
                    ' | Roll No. ' + (student.rollno || 'N/A')
                );

                button.on('click', function () {
                    selectedStudent = student;
                    $('#guestSelectedStudent').text('Selected: ' + student.student_name).show();
                    $('#guestStudentSearchResults').empty().hide();
                    $('#guestConfirmAddStudent').prop('disabled', false);
                });

                results.append(button);
            });

            results.show();
        }

        $('#guestSchoolSearch').on('input', function () {
            clearTimeout(schoolSearchTimer);

            const search = $(this).val().trim();
            const results = $('#guestSchoolSearchResults').empty().hide();

            if (search.length < 2) {
                return;
            }

            schoolSearchTimer = setTimeout(function () {
                $.getJSON(schoolSearchUrl, { search: search })
                    .done(function (response) {
                        renderSchoolResults(response.schools || []);
                    })
                    .fail(function () {
                        showSearchError('Unable to search schools. Please try again.');
                    });
            }, 300);
        });

        $('#guestStudentSearch').on('input', function () {
            clearTimeout(studentSearchTimer);

            const search = $(this).val().trim();
            const results = $('#guestStudentSearchResults').empty().hide();

            selectedStudent = null;
            $('#guestSelectedStudent').empty().hide();
            $('#guestConfirmAddStudent').prop('disabled', true);

            if (!selectedSchool || search.length < 2) {
                return;
            }

            studentSearchTimer = setTimeout(function () {
                $.getJSON(studentSearchUrl, {
                    school_id: selectedSchool.id,
                    search: search
                })
                    .done(function (response) {
                        renderStudentResults(response.students || []);
                    })
                    .fail(function () {
                        showSearchError('Unable to search students. Please try again.');
                    });
            }, 300);
        });

        $('#guestChangeSchool').on('click', function () {
            selectedSchool = null;
            resetStudentSelection();
            $('#guestSelectedSchool').hide();
            $('#guestStudentSearchWrap').hide();
            $('#guestSchoolSearch').val('').trigger('focus');
            $('#guestSchoolSearchWrap').show();
        });

        $('#guestConfirmAddStudent').on('click', function () {
            if (!selectedSchool || !selectedStudent) {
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
                    school_id: selectedSchool.id,
                    student_id: selectedStudent.id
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

        $('#guestAddStudentModal').on('hidden.bs.modal', function () {
            selectedSchool = null;
            resetStudentSelection();
            $('#guestAddStudentError').hide().empty();
            $('#guestSchoolSearch').val('');
            $('#guestSchoolSearchResults').empty().hide();
            $('#guestSelectedSchool').hide();
            $('#guestSchoolSearchWrap').show();
            $('#guestStudentSearchWrap').hide();
        });
    });

    function showStudent(studentId) {
        alert(studentId);
    }
</script>

@endsection
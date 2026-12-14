@extends('layouts.filldart-app') 
@section('title', $title)
@section('content')

<style>
    .guest-dashboard-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 24px;
    }

    .guest-student-card {
        height: 100%;
        padding: 20px;
        border: 1px solid #e5e9f0;
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 3px 12px rgba(0, 0, 0, 0.04);
    }

    .guest-student-card h5 {
        margin-bottom: 14px;
        color: #172b4d;
        font-weight: 600;
    }

    .guest-student-card p {
        margin-bottom: 6px;
        color: #526176;
    }

    .guest-search-results {
        max-height: 250px;
        overflow-y: auto;
    }

    @media (max-width: 576px) {
        .guest-dashboard-header {
            align-items: flex-start;
        }
    }
</style>

<div class="container-fluid">
    <div class="row">
        @include('fill-darts.layouts.sidebar')

        <div class="col pt-3 pb-4 mb-5 main-content">
            <div class="guest-dashboard-header">
                <h3 class="mb-0">My Childs</h3>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#guestAddStudentModal">
                    Add Student
                </button>
            </div>

            <div class="row g-3">
                @forelse($guestStudents as $student)
                    <div class="col-12 col-md-6 col-xl-4">
                        <article class="guest-student-card" data-student-id="{{ $student->id }}">
                            <h5>{{ $student->student_name }}</h5>
                            <h3>{{ $student->school_name }} ({{ $student->school_code }})</h3>
                            <p><strong>Class:</strong> {{ $student->class_name ?: 'N/A' }}</p>
                            <p><strong>Section:</strong> {{ $student->section ?: 'N/A' }}</p>
                            <p><strong>Roll No.:</strong> {{ $student->rollno ?: 'N/A' }}</p>
                        </article>
                    </div>
                @empty
                    <div class="col-12">
                        <p class="text-muted">No students added yet.</p>
                    </div>
                @endforelse
            </div>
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
                    <input type="search" class="form-control" id="guestSchoolSearch"
                           placeholder="Search by school name or school code" autocomplete="off">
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
                        <button type="button" class="btn btn-sm btn-outline-primary" id="guestChangeSchool">Change</button>
                    </div>
                </div>

                <div id="guestStudentSearchWrap" class="mt-4" style="display:none;">
                    <label for="guestStudentSearch" class="form-label">Search Student</label>
                    <input type="search" class="form-control" id="guestStudentSearch"
                           placeholder="Search by student name" autocomplete="off">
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
                    $('#guestSelectedStudent')
                        .text('Selected: ' + student.student_name)
                        .show();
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
</script>

@endsection
<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GuestControllerTest extends TestCase
{
    public function test_guest_can_map_a_student_from_the_selected_school(): void
    {
        $this->createGuestStudentSchema();
        $this->createStudent(14, 8);
        $this->actingAs($this->user(52, 10), 'web');

        $response = $this->postJson(route('guest.student.mapping'), [
            'school_id' => 8,
            'student_id' => 14,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('guest_student_mapping', [
            'guest_id' => 52,
            'student_id' => 14,
        ]);
    }

    public function test_guest_cannot_map_a_student_from_a_different_school(): void
    {
        $this->createGuestStudentSchema();
        $this->createStudent(14, 9);
        $this->actingAs($this->user(52, 10), 'web');

        $response = $this->postJson(route('guest.student.mapping'), [
            'school_id' => 8,
            'student_id' => 14,
        ]);

        $response->assertNotFound();

        $this->assertDatabaseMissing('guest_student_mapping', [
            'guest_id' => 52,
            'student_id' => 14,
        ]);
    }

    public function test_guest_home_shows_the_guest_mapped_students(): void
    {
        $this->createGuestStudentSchema();
        $this->createStudent(14, 8);
        DB::table('guest_student_mapping')->insert([
            'guest_id' => 52,
            'student_id' => 14,
        ]);
        $this->actingAs($this->user(52, 10), 'web');

        $response = $this->get(route('guest.home'));

        $response
            ->assertOk()
            ->assertSee('Aarav Patel')
            ->assertSee('Grade 5')
            ->assertSee('Section A')
            ->assertSee('Roll No. 12');
    }

    public function test_non_guest_role_cannot_map_a_student(): void
    {
        $this->actingAs($this->user(52, 3), 'web');

        $response = $this->postJson(route('guest.student.mapping'), [
            'school_id' => 8,
            'student_id' => 14,
        ]);

        $response->assertForbidden();
    }

    public function test_trainer_with_complete_profile_can_start_a_school_mapping_request(): void
    {
        $this->createTrainerSchoolMappingSchema();
        $this->createCompleteTrainerProfile(52);
        $this->actingAs($this->trainerUser(), 'web');

        $response = $this->postJson(route('guest.trainer.check-data'));

        $response
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_trainer_with_incomplete_profile_is_told_to_complete_the_missing_data(): void
    {
        $this->createTrainerSchoolMappingSchema();
        $this->createCompleteTrainerProfile(52, ['dob' => null]);
        $this->actingAs($this->trainerUser(), 'web');

        $response = $this->postJson(route('guest.trainer.check-data'));

        $response
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Please complete your Profile to request school mapping.')
            ->assertJsonPath('profile_url', route('editprofile'));
    }

    public function test_non_trainer_cannot_check_trainer_profile_data(): void
    {
        $this->actingAs($this->user(52, 10), 'web');

        $response = $this->postJson(route('guest.trainer.check-data'));

        $response->assertForbidden();
    }

    public function test_complete_trainer_can_submit_a_pending_school_mapping_request(): void
    {
        $this->createTrainerSchoolMappingSchema();
        $this->createCompleteTrainerProfile(52);
        DB::table('schools')->insert(['id' => 8]);
        $this->actingAs($this->trainerUser(), 'web');

        $response = $this->postJson(route('guest.trainer.school-mapping'), [
            'school_id' => 8,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Your school mapping request has been submitted successfully.');

        $this->assertDatabaseHas('school_trainers', [
            'trainer_id' => 52,
            'school_id' => 8,
            'status' => 0,
        ]);
    }

    public function test_trainer_cannot_submit_a_mapping_request_with_an_incomplete_profile(): void
    {
        $this->createTrainerSchoolMappingSchema();
        $this->createCompleteTrainerProfile(52, ['dob' => null]);
        DB::table('schools')->insert(['id' => 8]);
        $this->actingAs($this->trainerUser(), 'web');

        $response = $this->postJson(route('guest.trainer.school-mapping'), [
            'school_id' => 8,
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Please complete your Profile to request school mapping.');

        $this->assertDatabaseCount('school_trainers', 0);
    }

    public function test_trainer_cannot_submit_a_mapping_request_for_an_invalid_school(): void
    {
        $this->createTrainerSchoolMappingSchema();
        $this->createCompleteTrainerProfile(52);
        $this->actingAs($this->trainerUser(), 'web');

        $response = $this->postJson(route('guest.trainer.school-mapping'), [
            'school_id' => 8,
        ]);

        $response
            ->assertUnprocessable()
            ->assertInvalid(['school_id']);

        $this->assertDatabaseCount('school_trainers', 0);
    }

    public function test_trainer_cannot_submit_the_same_school_mapping_request_twice(): void
    {
        $this->createTrainerSchoolMappingSchema();
        $this->createCompleteTrainerProfile(52);
        DB::table('schools')->insert(['id' => 8]);
        DB::table('school_trainers')->insert([
            'trainer_id' => 52,
            'school_id' => 8,
            'status' => 0,
        ]);
        $this->actingAs($this->trainerUser(), 'web');

        $response = $this->postJson(route('guest.trainer.school-mapping'), [
            'school_id' => 8,
        ]);

        $response
            ->assertConflict()
            ->assertJsonPath('message', 'Your request to this school has already been submitted.');

        $this->assertDatabaseCount('school_trainers', 1);
    }

    public function test_trainer_sees_only_their_school_mapping_requests_and_statuses(): void
    {
        $this->createTrainerSchoolMappingSchema();
        DB::table('schools')->insert([
            ['id' => 8, 'school_name' => 'North School'],
            ['id' => 9, 'school_name' => 'South School'],
        ]);
        DB::table('school_trainers')->insert([
            [
                'trainer_id' => 52,
                'school_id' => 8,
                'status' => 0,
                'created_at' => '2026-01-03 09:00:00',
                'updated_at' => '2026-01-03 09:00:00',
            ],
            [
                'trainer_id' => 52,
                'school_id' => 9,
                'status' => 1,
                'created_at' => '2026-01-02 09:00:00',
                'updated_at' => '2026-01-02 09:00:00',
            ],
            [
                'trainer_id' => 99,
                'school_id' => 9,
                'status' => 1,
                'created_at' => '2026-01-04 09:00:00',
                'updated_at' => '2026-01-04 09:00:00',
            ],
        ]);
        $this->actingAs($this->trainerUser(), 'web');

        $response = $this->getJson(route('guest.trainer.school-mapping.requests'));

        $response
            ->assertOk()
            ->assertJsonCount(2, 'requests')
            ->assertJsonPath('requests.0.school_name', 'North School')
            ->assertJsonPath('requests.0.status', 'Pending')
            ->assertJsonPath('requests.0.requested_at', '2026-01-03 09:00:00')
            ->assertJsonPath('requests.1.school_name', 'South School')
            ->assertJsonPath('requests.1.status', 'Mapped');
    }

    public function test_non_trainer_cannot_view_trainer_school_mapping_requests(): void
    {
        $this->actingAs($this->user(52, 10), 'web');

        $response = $this->getJson(route('guest.trainer.school-mapping.requests'));

        $response->assertForbidden();
    }

    private function createGuestStudentSchema(): void
    {
        foreach (['guest_student_mapping', 'students', 'custom_classes', 'class', 'schools'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('schools', function (Blueprint $table): void {
            $table->increments('id');
        });

        Schema::create('class', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
        });

        Schema::create('custom_classes', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('class_id');
            $table->string('section')->nullable();
            $table->string('nomenclature')->nullable();
        });

        Schema::create('students', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('school_id');
            $table->unsignedInteger('custom_class_id');
            $table->string('student_name');
            $table->string('rollno')->nullable();
        });

        Schema::create('guest_student_mapping', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('guest_id');
            $table->unsignedInteger('student_id');
        });
    }

    private function createStudent(int $studentId, int $schoolId): void
    {
        DB::table('schools')->insert(['id' => $schoolId]);
        DB::table('class')->insert(['id' => 5, 'name' => 'Grade 5']);
        DB::table('custom_classes')->insert([
            'id' => 6,
            'class_id' => 5,
            'section' => 'A',
        ]);
        DB::table('students')->insert([
            'id' => $studentId,
            'school_id' => $schoolId,
            'custom_class_id' => 6,
            'student_name' => 'Aarav Patel',
            'rollno' => '12',
        ]);
    }

    private function createTrainerSchoolMappingSchema(): void
    {
        foreach (['school_trainers', 'usermetas', 'schools'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('schools', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('school_name')->nullable();
        });

        Schema::create('usermetas', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('gender')->nullable();
            $table->date('dob')->nullable();
            $table->string('qualification')->nullable();
            $table->unsignedInteger('region_id')->nullable();
            $table->unsignedInteger('state_id')->nullable();
            $table->string('district')->nullable();
            $table->string('city')->nullable();
            $table->string('pincode')->nullable();
        });

        Schema::create('school_trainers', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('trainer_id');
            $table->unsignedInteger('school_id');
            $table->unsignedInteger('status');
            $table->timestamps();
            $table->dateTime('mapped_on')->nullable();
        });
    }

    private function createCompleteTrainerProfile(int $userId, array $overrides = []): void
    {
        DB::table('usermetas')->insert(array_merge([
            'user_id' => $userId,
            'gender' => 'Female',
            'dob' => '1990-01-15',
            'qualification' => 'Bachelor of Physical Education',
            'region_id' => 1,
            'state_id' => 2,
            'district' => 'Central',
            'city' => 'City',
            'pincode' => '123456',
        ], $overrides));
    }

    private function trainerUser(): User
    {
        $user = $this->user(52, 3);
        $user->forceFill([
            'name' => 'Trainer Name',
            'email' => 'trainer@example.com',
            'phone' => '9876543210',
        ]);

        return $user;
    }

    private function user(int $id, int $roleId): User
    {
        $user = new User;
        $user->forceFill([
            'id' => $id,
            'role_id' => $roleId,
        ]);

        return $user;
    }
}

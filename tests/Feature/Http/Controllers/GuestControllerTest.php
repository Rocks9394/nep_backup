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

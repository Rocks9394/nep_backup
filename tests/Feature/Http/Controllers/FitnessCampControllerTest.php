<?php

namespace Tests\Feature\Http\Controllers;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FitnessCampControllerTest extends TestCase
{
    public function test_returns_each_school_class_once_when_it_has_multiple_sections(): void
    {
        $this->createSchoolClassRecords();

        $response = $this->getJson(route('fitness.camp.school-classes', ['schoolId' => 7]));

        $response
            ->assertOk()
            ->assertJsonCount(2, 'classes')
            ->assertJsonPath('classes.0.id', 1)
            ->assertJsonPath('classes.0.classname', 'Primary 1')
            ->assertJsonPath('classes.1.id', 2)
            ->assertJsonPath('classes.1.classname', 'Grade 2');
    }

    public function test_returns_sections_with_their_custom_class_ids_for_a_school_class(): void
    {
        $this->createSchoolClassRecords();

        $response = $this->getJson(route('fitness.camp.school-sections', [
            'schoolId' => 7,
            'customClassId' => 1,
        ]));

        $response
            ->assertOk()
            ->assertJsonPath('sections', [
                ['custom_class_id' => 10, 'section' => 'A'],
                ['custom_class_id' => 11, 'section' => 'B'],
            ]);
    }

    public function test_returns_422_when_description_exceeds_255_characters(): void
    {
        $this->withoutMiddleware(PreventRequestForgery::class);

        $response = $this->postJson(route('register.camp'), [
            'camp_name' => 'Fitness Camp',
            'camp_venue' => 'School Ground',
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-02',
            'coordinator_name' => 'Camp Coordinator',
            'mobile_number' => '1234567890',
            'email' => 'coordinator@example.com',
            'description' => str_repeat('a', 256),
        ]);

        $response
            ->assertUnprocessable()
            ->assertInvalid([
                'description' => 'The description field must not be greater than 255 characters.',
            ]);
    }

    public function test_returns_422_when_camp_dates_do_not_match_the_date_input_format(): void
    {
        $this->withoutMiddleware(PreventRequestForgery::class);

        $response = $this->postJson(route('register.camp'), [
            'camp_name' => 'Fitness Camp',
            'camp_venue' => 'School Ground',
            'start_date' => 'tomorrow',
            'end_date' => '2026-01-02',
            'coordinator_name' => 'Camp Coordinator',
            'mobile_number' => '1234567890',
            'email' => 'coordinator@example.com',
        ]);

        $response
            ->assertUnprocessable()
            ->assertInvalid([
                'start_date' => 'Y-m-d',
            ]);
    }

    public function test_returns_422_when_student_registration_number_exceeds_50_characters(): void
    {
        $this->withoutMiddleware(PreventRequestForgery::class);

        $response = $this->postJson(route('fitness.camp.register-student'), [
            'is_pwd_add' => '0',
            'student_uid' => str_repeat('a', 51),
        ]);

        $response
            ->assertUnprocessable()
            ->assertInvalid([
                'student_uid' => 'Registration number cannot exceed 50 characters.',
            ]);
    }

    public function test_returns_422_when_roll_number_is_not_numeric(): void
    {
        $this->withoutMiddleware(PreventRequestForgery::class);

        $response = $this->postJson(route('fitness.camp.register-student'), [
            'is_pwd_add' => '0',
            'rollno' => 'A7',
        ]);

        $response
            ->assertUnprocessable()
            ->assertInvalid([
                'rollno' => 'Roll number must contain between 1 and 4 digits.',
            ]);
    }

    public function test_allows_optional_student_details_to_be_omitted(): void
    {
        $this->withoutMiddleware(PreventRequestForgery::class);

        $response = $this->postJson(route('fitness.camp.register-student'), [
            'is_pwd_add' => '0',
        ]);

        $response
            ->assertUnprocessable()
            ->assertInvalid([
                'camp_id' => 'The camp id field is required.',
                'school_id' => 'The school id field is required.',
            ])
            ->assertValid(['email', 'section', 'rollno']);
    }

    public function test_requires_a_disability_type_when_pwd_is_enabled(): void
    {
        $this->withoutMiddleware(PreventRequestForgery::class);

        $response = $this->postJson(route('fitness.camp.register-student'), [
            'is_pwd_add' => '1',
        ]);

        $response
            ->assertUnprocessable()
            ->assertInvalid([
                'pwdTypesForAdd' => 'Please select at least one disability type.',
            ]);
    }

    public function test_returns_422_when_school_code_exceeds_50_characters(): void
    {
        $this->withoutMiddleware(PreventRequestForgery::class);

        $response = $this->postJson(route('fitness.camp.add-school'), [
            'school_name' => 'Fitness School',
            'school_code' => str_repeat('A', 51),
        ]);

        $response
            ->assertUnprocessable()
            ->assertInvalid([
                'school_code' => 'The school code field must not be greater than 50 characters.',
            ]);
    }

    private function createSchoolClassRecords(): void
    {
        Schema::create('class', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->unsignedInteger('status');
            $table->unsignedInteger('orders');
        });

        Schema::create('custom_classes', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('school_id');
            $table->unsignedInteger('class_id');
            $table->string('section');
            $table->string('nomenclature')->nullable();
        });

        DB::table('class')->insert([
            ['id' => 1, 'name' => 'Grade 1', 'status' => 1, 'orders' => 1],
            ['id' => 2, 'name' => 'Grade 2', 'status' => 1, 'orders' => 2],
            ['id' => 3, 'name' => 'Inactive', 'status' => 0, 'orders' => 3],
        ]);

        DB::table('custom_classes')->insert([
            ['id' => 10, 'school_id' => 7, 'class_id' => 1, 'section' => 'A', 'nomenclature' => 'Primary 1'],
            ['id' => 11, 'school_id' => 7, 'class_id' => 1, 'section' => 'B', 'nomenclature' => 'Primary 1'],
            ['id' => 12, 'school_id' => 7, 'class_id' => 2, 'section' => 'A', 'nomenclature' => null],
            ['id' => 13, 'school_id' => 8, 'class_id' => 1, 'section' => 'C', 'nomenclature' => 'Primary 1'],
            ['id' => 14, 'school_id' => 7, 'class_id' => 3, 'section' => 'A', 'nomenclature' => null],
        ]);
    }
}

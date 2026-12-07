<?php

namespace Tests\Feature\Http\Controllers;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Tests\TestCase;

class FitnessCampControllerTest extends TestCase
{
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
}

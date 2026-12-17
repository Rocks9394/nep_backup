<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GuestStudentMappingRemovalTest extends TestCase
{
    public function test_guest_can_remove_their_child_mapping(): void
    {
        $this->createGuestStudentMappingSchema();
        DB::table('guest_student_mapping')->insert([
            'guest_id' => 52,
            'student_id' => 14,
        ]);
        $this->actingAs($this->user(52, 10), 'web');

        $response = $this->deleteJson(route('guest.student.mapping.remove', ['studentId' => 14]));

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Child removed successfully.');
        $this->assertDatabaseMissing('guest_student_mapping', [
            'guest_id' => 52,
            'student_id' => 14,
        ]);
    }

    public function test_guest_cannot_remove_another_guests_child_mapping(): void
    {
        $this->createGuestStudentMappingSchema();
        DB::table('guest_student_mapping')->insert([
            'guest_id' => 99,
            'student_id' => 14,
        ]);
        $this->actingAs($this->user(52, 10), 'web');

        $response = $this->deleteJson(route('guest.student.mapping.remove', ['studentId' => 14]));

        $response->assertNotFound();
        $this->assertDatabaseHas('guest_student_mapping', [
            'guest_id' => 99,
            'student_id' => 14,
        ]);
    }

    public function test_non_guest_cannot_remove_a_child_mapping(): void
    {
        $this->createGuestStudentMappingSchema();
        DB::table('guest_student_mapping')->insert([
            'guest_id' => 52,
            'student_id' => 14,
        ]);
        $this->actingAs($this->user(52, 3), 'web');

        $response = $this->deleteJson(route('guest.student.mapping.remove', ['studentId' => 14]));

        $response->assertForbidden();
        $this->assertDatabaseHas('guest_student_mapping', [
            'guest_id' => 52,
            'student_id' => 14,
        ]);
    }

    private function createGuestStudentMappingSchema(): void
    {
        Schema::dropIfExists('guest_student_mapping');
        Schema::create('guest_student_mapping', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('guest_id');
            $table->unsignedInteger('student_id');
        });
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

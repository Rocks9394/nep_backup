<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use App\Notifications\TrainerSchoolMappingStatusChanged;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchoolRecordControllerTest extends TestCase
{
    public function test_school_mapping_a_trainer_notifies_the_trainer(): void
    {
        $this->createTrainerMappingSchema();
        $schoolUser = $this->createUser(10, 'School Admin', 4);
        $trainer = $this->createUser(20, 'Trainer One', 3);
        $this->createSchoolReference($schoolUser->id);
        DB::table('school_trainers')->insert($this->mappingRecord($trainer->id, 0));
        Notification::fake();
        $this->actingAs($schoolUser, 'web');

        $response = $this->postJson(route('trainer.map'), ['trainer_id' => $trainer->id]);

        $response->assertOk()->assertJsonPath('message', 'Trainer mapped successfully!');
        $this->assertDatabaseHas('school_trainers', [
            'trainer_id' => $trainer->id,
            'school_id' => 5,
            'status' => 1,
        ]);
        Notification::assertSentTo(
            $trainer,
            TrainerSchoolMappingStatusChanged::class,
            fn (TrainerSchoolMappingStatusChanged $notification): bool => $notification->toDatabase($trainer) === [
                'message' => 'You have been mapped to North School.',
                'school_id' => 5,
                'school_name' => 'North School',
                'status' => 'mapped',
            ],
        );
    }

    public function test_mapping_an_already_mapped_trainer_does_not_send_a_duplicate_notification(): void
    {
        $this->createTrainerMappingSchema();
        $schoolUser = $this->createUser(10, 'School Admin', 4);
        $trainer = $this->createUser(20, 'Trainer One', 3);
        $this->createSchoolReference($schoolUser->id);
        DB::table('school_trainers')->insert($this->mappingRecord($trainer->id, 1));
        Notification::fake();
        $this->actingAs($schoolUser, 'web');

        $response = $this->postJson(route('trainer.map'), ['trainer_id' => $trainer->id]);

        $response->assertOk()->assertJsonPath('message', 'Trainer is already mapped to this school.');
        Notification::assertNotSentTo($trainer, TrainerSchoolMappingStatusChanged::class);
    }

    public function test_school_unmapping_a_trainer_notifies_the_trainer(): void
    {
        $this->createTrainerMappingSchema();
        $schoolUser = $this->createUser(10, 'School Admin', 4);
        $trainer = $this->createUser(20, 'Trainer One', 3);
        $this->createSchoolReference($schoolUser->id);
        DB::table('school_trainers')->insert($this->mappingRecord($trainer->id, 1));
        Notification::fake();
        $this->actingAs($schoolUser, 'web');

        $response = $this->postJson(route('trainer.unmap'), ['trainer_id' => $trainer->id]);

        $response->assertOk()->assertJsonPath('message', 'Trainer unmapped successfully!');
        $this->assertDatabaseHas('school_trainers', [
            'trainer_id' => $trainer->id,
            'school_id' => 5,
            'status' => 0,
        ]);
        Notification::assertSentTo(
            $trainer,
            TrainerSchoolMappingStatusChanged::class,
            fn (TrainerSchoolMappingStatusChanged $notification): bool => $notification->toDatabase($trainer)['status'] === 'unmapped',
        );
    }

    public function test_school_removing_a_trainer_notifies_the_trainer(): void
    {
        $this->createTrainerMappingSchema();
        $schoolUser = $this->createUser(10, 'School Admin', 4);
        $trainer = $this->createUser(20, 'Trainer One', 3);
        $this->createSchoolReference($schoolUser->id);
        DB::table('school_trainers')->insert($this->mappingRecord($trainer->id, 1));
        Notification::fake();
        $this->actingAs($schoolUser, 'web');

        $response = $this->postJson(route('remove.trainer'), ['trainer_id' => $trainer->id]);

        $response->assertOk()->assertJsonPath('message', 'Trainer Removed successfully!');
        $this->assertDatabaseMissing('school_trainers', [
            'trainer_id' => $trainer->id,
            'school_id' => 5,
        ]);
        Notification::assertSentTo(
            $trainer,
            TrainerSchoolMappingStatusChanged::class,
            fn (TrainerSchoolMappingStatusChanged $notification): bool => $notification->toDatabase($trainer)['status'] === 'unmapped',
        );
    }

    private function createTrainerMappingSchema(): void
    {
        foreach (['notifications', 'school_trainers', 'school_reference', 'schools', 'users'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('self_registrationId')->nullable();
            $table->unsignedInteger('role_id');
            $table->timestamps();
        });
        Schema::create('schools', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('school_name');
        });
        Schema::create('school_reference', function (Blueprint $table): void {
            $table->unsignedInteger('school_user_id');
            $table->unsignedInteger('school_id');
            $table->unsignedInteger('status');
        });
        Schema::create('school_trainers', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('trainer_id');
            $table->unsignedInteger('school_id');
            $table->unsignedInteger('status');
            $table->timestamp('mapped_on')->nullable();
            $table->timestamp('unmapped_on')->nullable();
            $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        DB::table('schools')->insert(['id' => 5, 'school_name' => 'North School']);
    }

    private function createUser(int $id, string $name, int $roleId): User
    {
        $user = new User;
        $user->forceFill([
            'id' => $id,
            'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).'@example.test',
            'phone' => '1234567890',
            'role_id' => $roleId,
        ]);
        $user->save();

        return $user;
    }

    private function createSchoolReference(int $schoolUserId): void
    {
        DB::table('school_reference')->insert([
            'school_user_id' => $schoolUserId,
            'school_id' => 5,
            'status' => 1,
        ]);
    }

    private function mappingRecord(int $trainerId, int $status): array
    {
        return [
            'trainer_id' => $trainerId,
            'school_id' => 5,
            'status' => $status,
            'mapped_on' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}

<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Sstudent;
use App\Models\User;
use App\Notifications\ReportReadyNotification;
use App\Notifications\TrainerSchoolMappingRequested;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class GuestTrainerSchoolMappingNotificationTest extends TestCase
{
    public function test_mapping_request_creates_mapping_and_notifies_active_school_user(): void
    {
        $this->createMappingNotificationSchema();
        $trainer = $this->createUser(10, 'Trainer One', 3);
        $schoolUser = $this->createUser(20, 'School Admin', 4);
        $this->createTrainerProfile($trainer->id);
        DB::table('schools')->insert(['id' => 5, 'school_name' => 'North School']);
        DB::table('school_reference')->insert([
            'school_user_id' => $schoolUser->id,
            'school_id' => 5,
            'status' => 1,
        ]);
        Notification::fake();
        $this->actingAs($trainer, 'web');

        $response = $this->postJson(route('guest.trainer.school-mapping'), ['school_id' => 5]);

        $response->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseHas('school_trainers', [
            'trainer_id' => $trainer->id,
            'school_id' => 5,
            'status' => 0,
        ]);
        Notification::assertSentTo(
            $schoolUser,
            TrainerSchoolMappingRequested::class,
            fn (TrainerSchoolMappingRequested $notification): bool => $notification->toDatabase($schoolUser) === [
                'message' => 'Trainer One requested to map with your school.',
                'trainer_id' => 10,
                'trainer_name' => 'Trainer One',
                'school_id' => 5,
            ],
        );
    }

    public function test_user_can_list_and_mark_any_owned_notification_as_read(): void
    {
        $this->createMappingNotificationSchema();
        $user = $this->createUser(20, 'School Admin', 4);
        $otherUser = $this->createUser(21, 'Other User', 3);
        $notificationId = (string) Str::uuid();
        $mappingNotificationId = (string) Str::uuid();
        $otherUserNotificationId = (string) Str::uuid();
        foreach ([
            [
                'id' => $notificationId,
                'type' => ReportReadyNotification::class,
                'notifiable_id' => $user->id,
                'message' => 'Report for Class 4 is ready.',
            ],
            [
                'id' => $mappingNotificationId,
                'type' => TrainerSchoolMappingRequested::class,
                'notifiable_id' => $user->id,
                'message' => 'Trainer One requested to map with your school.',
            ],
            [
                'id' => $otherUserNotificationId,
                'type' => TrainerSchoolMappingRequested::class,
                'notifiable_id' => $otherUser->id,
                'message' => 'Another trainer requested a mapping.',
            ],
        ] as $notification) {
            DB::table('notifications')->insert([
                'id' => $notification['id'],
                'type' => $notification['type'],
                'notifiable_type' => User::class,
                'notifiable_id' => $notification['notifiable_id'],
                'data' => json_encode(['message' => $notification['message']], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->actingAs($user, 'web');

        $this->getJson(route('notifications.unread'))
            ->assertOk()
            ->assertJsonPath('unread_count', 2)
            ->assertJsonFragment(['id' => $notificationId])
            ->assertJsonFragment(['id' => $mappingNotificationId]);
        $this->patchJson(route('notifications.read', [
            'notificationId' => $otherUserNotificationId,
        ]))
            ->assertNotFound();
        $this->patchJson(route('notifications.read', [
            'notificationId' => $notificationId,
        ]))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNotNull(DB::table('notifications')->where('id', $notificationId)->value('read_at'));
    }

    public function test_authenticated_users_of_any_role_can_access_notifications(): void
    {
        $this->createMappingNotificationSchema();
        $trainer = $this->createUser(10, 'Trainer One', 3);
        $this->actingAs($trainer, 'web');

        $this->getJson(route('notifications.unread'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }

    public function test_student_accounts_can_access_their_notifications(): void
    {
        $this->createMappingNotificationSchema();
        $student = new Sstudent;
        $student->forceFill(['id' => 30]);
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => ReportReadyNotification::class,
            'notifiable_type' => Sstudent::class,
            'notifiable_id' => 30,
            'data' => json_encode(['message' => 'A student notification.'], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs($student, 'sstudent');

        $this->getJson(route('notifications.unread'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.message', 'A student notification.');
    }

    private function createMappingNotificationSchema(): void
    {
        foreach (['notifications', 'school_reference', 'school_trainers', 'usermetas', 'schools', 'users'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->unsignedInteger('role_id');
            $table->timestamps();
        });
        Schema::create('usermetas', function (Blueprint $table): void {
            $table->unsignedInteger('user_id');
            $table->string('gender')->nullable();
            $table->string('dob')->nullable();
            $table->string('qualification')->nullable();
            $table->string('region_id')->nullable();
            $table->string('state_id')->nullable();
            $table->string('district')->nullable();
            $table->string('city')->nullable();
            $table->string('pincode')->nullable();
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

    private function createTrainerProfile(int $trainerId): void
    {
        DB::table('usermetas')->insert([
            'user_id' => $trainerId,
            'gender' => 'Other',
            'dob' => '1990-01-01',
            'qualification' => 'Graduate',
            'region_id' => '1',
            'state_id' => '1',
            'district' => 'District',
            'city' => 'City',
            'pincode' => '123456',
        ]);
    }
}

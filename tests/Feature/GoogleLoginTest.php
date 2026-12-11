<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array',
            'logging.default' => 'errorlog',
        ]);
        DB::purge();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone', 100)->nullable();
            $table->string('position')->nullable();
            $table->string('self_registrationId')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('userid')->nullable();
            $table->string('password');
            $table->integer('role_id')->nullable()->default(2);
            $table->integer('status')->default(1);
            $table->string('profile_picture')->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->string('gender', 50)->nullable();
            $table->string('google_id')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('action_type');
            $table->text('ip_address');
            $table->text('user_agent')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function test_registers_and_logs_in_new_google_users_as_role_ten(): void
    {
        $this->mockGoogleUser('new-user@example.com', 'New User', 'google-user-1');

        $response = $this->get(route('google.callback'));

        $response->assertOk()->assertSeeText('welcome Guest');

        $user = DB::table('users')->where('email', 'new-user@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame(10, $user->role_id);
        $this->assertSame(1, $user->status);
        $this->assertSame('google-user-1', $user->google_id);
        $this->assertSame('New User', $user->name);
        $this->assertNotSame('password', $user->password);
        $this->assertAuthenticatedAs(User::find($user->id));
    }

    public function test_allows_existing_role_three_users_to_log_in_with_google(): void
    {
        DB::table('users')->insert([
            'name' => 'Trainer',
            'email' => 'trainer@example.com',
            'password' => Hash::make('password'),
            'role_id' => 3,
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->mockGoogleUser('trainer@example.com', 'Trainer', 'google-trainer');

        $this->get(route('google.callback'))
            ->assertRedirect(route('filldart.dashboard'));

        $this->assertAuthenticatedAs(User::where('email', 'trainer@example.com')->first());
        $this->assertSame(1, DB::table('users')->count());
    }

    public function test_denies_google_login_for_existing_users_with_other_roles(): void
    {
        DB::table('users')->insert([
            'name' => 'Other Role',
            'email' => 'other-role@example.com',
            'password' => Hash::make('password'),
            'role_id' => 4,
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->mockGoogleUser('other-role@example.com', 'Other Role', 'google-user-2');

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('msg', 'Google login is not allowed for this account.');

        $this->assertGuest();
        $this->assertSame(1, DB::table('users')->count());
    }

    public function test_does_not_register_google_user_without_a_valid_email(): void
    {
        $this->mockGoogleUser(null, 'No Email', 'google-user-3');

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('msg', 'Google did not provide a valid email address.');

        $this->assertGuest();
        $this->assertSame(0, DB::table('users')->count());
    }

    private function mockGoogleUser(?string $email, ?string $name, string $googleId): void
    {
        $googleUser = \Mockery::mock(SocialiteUser::class);
        $googleUser->shouldReceive('getEmail')->andReturn($email);
        $googleUser->shouldReceive('getName')->andReturn($name);
        $googleUser->shouldReceive('getId')->andReturn($googleId);

        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);
    }
}

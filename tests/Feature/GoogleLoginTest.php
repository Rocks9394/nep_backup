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

    public function test_redirect_requires_a_google_account_type(): void
    {
        $this->get(route('google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('msg', 'Please select Trainer or Guest before continuing with Google.');
    }

    public function test_login_page_uses_one_role_dropdown_with_guest_option_for_google_login(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<option value="10">Guest</option>', false)
            ->assertDontSee('id="google_role_id"');
    }

    public function test_google_redirect_stores_the_selected_role_for_the_callback(): void
    {
        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('redirect')->once()->andReturn(redirect('/mock-google'));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $this->get(route('google.redirect', ['role_id' => 10]))
            ->assertRedirect('/mock-google')
            ->assertSessionHas('google_login_role_id', 10);
    }

    public function test_selected_guest_role_is_used_to_register_a_new_google_user(): void
    {
        $this->mockGoogleUser('new-user@example.com', 'New User', 'google-user-1');

        $this->withSession(['google_login_role_id' => 10])
            ->get(route('google.callback'))
            ->assertRedirect(route('google.confirm'));

        $this->get(route('google.confirm'))
            ->assertOk()
            ->assertSeeText('Guest')
            ->assertDontSee('name="role_id"');

        $this->assertSame(0, DB::table('users')->count());

        $this->post(route('google.register'))
            ->assertRedirect(route('guest.home'))
            ->assertCookie('user_type', 'Guest');

        $user = DB::table('users')->where('email', 'new-user@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame(10, $user->role_id);
        $this->assertSame(1, $user->status);
        $this->assertSame('google-user-1', $user->google_id);
        $this->assertSame('New User', $user->name);
        $this->assertNotSame('password', $user->password);
        $this->assertAuthenticatedAs(User::find($user->id));
    }

    public function test_selected_trainer_role_is_used_to_register_a_new_google_user(): void
    {
        $this->mockGoogleUser('new-trainer@example.com', 'New Trainer', 'google-trainer-1');

        $this->withSession(['google_login_role_id' => 3])
            ->get(route('google.callback'))
            ->assertRedirect(route('google.confirm'));

        $this->get(route('google.confirm'))
            ->assertOk()
            ->assertSeeText('Trainer')
            ->assertDontSee('name="role_id"');

        $this->post(route('google.register'))
            ->assertRedirect(route('filldart.dashboard'))
            ->assertCookie('user_type', 'Trainer');

        $trainer = DB::table('users')->where('email', 'new-trainer@example.com')->first();

        $this->assertNotNull($trainer);
        $this->assertSame(3, $trainer->role_id);
        $this->assertSame('GFFT'.str_pad((string) $trainer->id, 7, '0', STR_PAD_LEFT), $trainer->self_registrationId);
        $this->assertAuthenticatedAs(User::find($trainer->id));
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

        $this->withSession(['google_login_role_id' => 3])
            ->get(route('google.callback'))
            ->assertRedirect(route('filldart.dashboard'))
            ->assertCookie('user_type', 'Trainer');

        $this->assertAuthenticatedAs(User::where('email', 'trainer@example.com')->first());
        $this->assertSame(1, DB::table('users')->count());
    }

    public function test_denies_google_login_when_existing_user_role_does_not_match_selection(): void
    {
        DB::table('users')->insert([
            'name' => 'Guest',
            'email' => 'guest@example.com',
            'password' => Hash::make('password'),
            'role_id' => 10,
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->mockGoogleUser('guest@example.com', 'Guest', 'google-guest');

        $this->withSession(['google_login_role_id' => 3])
            ->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('msg', 'This email is registered with a different account type. Please select the matching role.');

        $this->get(route('login'))
            ->assertSeeText('This email is registered with a different account type. Please select the matching role.');

        $this->assertGuest();
        $this->assertSame(1, DB::table('users')->count());
    }

    public function test_allows_existing_role_ten_users_to_log_in_with_google(): void
    {
        DB::table('users')->insert([
            'name' => 'Guest',
            'email' => 'guest@example.com',
            'password' => Hash::make('password'),
            'role_id' => 10,
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->mockGoogleUser('guest@example.com', 'Guest', 'google-guest');

        $this->withSession(['google_login_role_id' => 10])
            ->get(route('google.callback'))
            ->assertRedirect(route('guest.home'))
            ->assertCookie('user_type', 'Guest');

        $this->assertAuthenticatedAs(User::where('email', 'guest@example.com')->first());
        $this->assertSame(1, DB::table('users')->count());
    }

    public function test_does_not_register_google_user_without_a_valid_email(): void
    {
        $this->mockGoogleUser(null, 'No Email', 'google-user-3');

        $this->withSession(['google_login_role_id' => 10])
            ->get(route('google.callback'))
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
        $googleUser->shouldReceive('getRaw')->andReturn(['email_verified' => true]);

        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);
    }
}

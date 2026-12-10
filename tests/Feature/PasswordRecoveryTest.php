<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_reset_link_can_change_the_password_only_once(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->get(route('password.request'))->assertInertia(fn (Assert $page) => $page
            ->component('Auth/ForgotPassword'));
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirectToRoute('password.request')->assertSessionHas('status');

        $notification = Notification::sent($user, ResetPassword::class)->sole();
        $link = $notification->toMail($user)->actionUrl;
        $this->get($link)->assertInertia(fn (Assert $page) => $page
            ->component('Auth/ResetPassword')
            ->where('email', $user->email)
            ->where('token', $notification->token));

        $password = 'My-replacement-password1!';
        $credentials = [
            'email' => $user->email,
            'token' => $notification->token,
            'password' => $password,
            'password_confirmation' => $password,
        ];
        $this->post(route('password.update'), $credentials)
            ->assertSessionHasNoErrors()->assertRedirectToRoute('login');
        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')->where('status', __(Password::PasswordReset)));
        $this->assertGuest();
        $this->assertNotSame($user->remember_token, $user->fresh()->remember_token);

        $this->post(route('password.update'), $credentials)->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => $user->email, 'password' => $password])
            ->assertSessionHasNoErrors()->assertRedirectToRoute('profile');
        $this->assertAuthenticatedAs($user);
    }

    public function test_reset_requests_give_the_same_feedback_for_unknown_emails(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => 'unknown@example.com'])
            ->assertRedirectToRoute('password.request')->assertSessionHas('status');
        $status = session('status');
        Notification::assertNothingSent();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirectToRoute('password.request')->assertSessionHas('status', $status);
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_an_expired_link_cannot_change_the_password(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        $this->travel(config('auth.passwords.users.expire') + 1)->minutes();

        $this->post(route('password.update'), [
            'email' => $user->email,
            'token' => $token,
            'password' => 'My-replacement-password1!',
            'password_confirmation' => 'My-replacement-password1!',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}

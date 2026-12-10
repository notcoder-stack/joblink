<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_signs_the_user_in_and_logout_ends_the_session(): void
    {
        $password = 'My-new-job-password1!';
        $this->post(route('register.store'), [
            'name' => 'Sam Lee',
            'email' => 'sam@example.com',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertSessionHasNoErrors()->assertRedirectToRoute('home');

        $user = User::where('email', 'sam@example.com')->sole();
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertAuthenticatedAs($user);
        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
            ->component('Home')->where('auth.user.name', 'Sam Lee')->missing('auth.user.password'));
        $this->get(route('login'))->assertRedirectToRoute('home');

        $this->post(route('logout'))->assertRedirectToRoute('home');
        $this->assertGuest();
    }

    public function test_registration_rejects_a_duplicate_email_and_an_unconfirmed_password(): void
    {
        $user = User::factory()->create();
        $this->post(route('register.store'), [
            'name' => 'Another user',
            'email' => $user->email,
            'password' => 'My-new-job-password1!',
            'password_confirmation' => 'Does-not-match',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_login_checks_credentials_and_honors_remember_me(): void
    {
        $user = User::factory()->create();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => true,
        ])->assertSessionHasNoErrors()->assertRedirectToRoute('profile')
            ->assertCookie(Auth::guard('web')->getRecallerName());
        $this->assertAuthenticatedAs($user);
        $this->get(route('profile'))->assertInertia(fn (Assert $page) => $page
            ->component('Profile')->where('auth.user.email', $user->email));
    }

    public function test_profile_requires_sign_in(): void
    {
        $this->get(route('profile'))->assertRedirectToRoute('login');
    }
}

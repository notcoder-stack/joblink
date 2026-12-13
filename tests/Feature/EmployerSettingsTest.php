<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployerSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_employer_navigation_uses_the_current_company_and_links_to_settings_sections(): void
    {
        $this->get(route('recruiter.home'))->assertOk()->assertDontSee('Account options for');
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('recruiter.dashboard'))->assertOk()->assertSee('Set up company');
        $this->post('/employers/account', [
            'company' => 'Example Studio', 'first_name' => 'Sam', 'last_name' => 'Lee',
        ])->assertRedirect();

        $access = route('recruiter.settings', ['tab' => 'access']);
        $organization = route('recruiter.account', ['return_to' => 'settings']);
        $this->get(route('recruiter.dashboard'))->assertOk()
            ->assertSeeInOrder(['Dashboard', 'Applications', 'Help', 'Notifications', 'Messages',
                'Example Studio', 'Employer settings', 'Company page', 'Users', 'Rate us',
                $user->email, 'Account settings', 'Visit JobLink.ma for job seekers', 'Sign out'])
            ->assertSee(route('home', ['q' => 'Example Studio']))->assertSee($access);
        $this->get(route('recruiter.settings'))->assertOk()->assertSee($organization)
            ->assertSeeInOrder(['Your account', 'Organization', 'Access & permissions']);
        $this->get($organization)->assertOk()->assertSee('Edit employer information');
        $this->get($access)->assertOk()->assertSee($user->name)->assertSee('Manage integration keys');
        $this->actingAs(User::factory()->create())->get($access)->assertOk()
            ->assertDontSee('Example Studio')->assertDontSee($user->email)->assertDontSee('Manage integration keys');
    }

    public function test_profile_rows_save_independently_and_communications_keeps_the_integration_controls(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/employers/account', [
            'company' => 'Example Studio', 'first_name' => 'Sam', 'last_name' => 'Lee',
        ])->assertRedirect();

        $this->get(route('recruiter.settings'))->assertOk()
            ->assertSeeInOrder(['Your employer account', 'Communications', 'Personal info', 'Add role', 'Add hiring responsibilities', 'Language'])
            ->assertDontSee('Generate integration key');
        $this->get(route('recruiter.settings', ['tab' => 'communications']))->assertOk()
            ->assertSee('Application view notifications')->assertSee('Generate integration key');

        $url = route('recruiter.settings.update');
        foreach ([
            'name' => ['first_name' => 'Alex', 'last_name' => 'Lee'],
            'phone' => ['dial_code' => '+212', 'phone' => '612345678'],
            'role' => ['role' => 'Hiring manager'],
            'hiring_responsibilities' => ['hiring_responsibilities' => 'Interviewing applicants'],
            'language' => ['language' => 'English'],
        ] as $field => $values) {
            $this->patch($url, ['field' => $field, 'company' => 'Unexpected'] + $values)
                ->assertSessionHasNoErrors()->assertRedirect(route('recruiter.settings'));
        }
        $this->get(route('recruiter.settings'))->assertOk()->assertSee('Example Studio')->assertSee('Alex Lee')
            ->assertSee('+212 612345678')->assertSee('Hiring manager')->assertSee('Interviewing applicants');
        $this->get(route('recruiter.new'))->assertOk()->assertSee('value="English"', false);
        $this->patch($url, ['field' => 'language', 'language' => ''])->assertSessionHasErrors('language');
        $this->actingAs(User::factory()->create())->patch($url, [
            'field' => 'role', 'role' => 'Director', 'user_id' => $user->id,
        ])->assertNotFound();
        $this->assertDatabaseHas('employer_profiles', ['user_id' => $user->id, 'role' => 'Hiring manager', 'language' => 'English']);
    }

    public function test_changing_the_sign_in_email_requires_the_current_password_and_a_unique_address(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $url = route('recruiter.settings.update');
        $change = ['field' => 'email', 'email' => 'new@example.test', 'current_password' => 'password'];
        $this->actingAs($user)->patch($url, ['current_password' => 'wrong'] + $change)
            ->assertSessionHasErrors('current_password');
        $this->patch($url, ['email' => $other->email] + $change)->assertSessionHasErrors('email');
        $this->assertSame($user->email, $user->fresh()->email);
        $this->patch($url, $change)->assertSessionHasNoErrors()->assertRedirect(route('recruiter.settings'));
        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => $change['email'], 'email_verified_at' => null]);
    }

    public function test_employer_can_view_and_update_their_own_settings(): void
    {
        $user = User::factory()->create();
        $this->get('/employers/settings')->assertRedirect(route('login'));
        $this->actingAs($user)->get('/employers/settings')->assertOk()
            ->assertSee($user->email)->assertSee('Add employer information');

        $this->post('/employers/account', [
            'company' => 'Example Studio', 'first_name' => 'Sam', 'last_name' => 'Lee',
            'dial_code' => '+212', 'phone' => '612345678', 'return_to' => 'settings',
        ])->assertRedirect(route('recruiter.settings'));
        $this->get('/employers/settings')->assertOk()->assertSee('Example Studio')
            ->assertSee('Sam Lee')->assertSee('+212 612345678')->assertSee('Edit employer information');
        $this->actingAs(User::factory()->create())->get('/employers/settings')
            ->assertOk()->assertDontSee('Example Studio')->assertDontSee($user->email);
    }
}

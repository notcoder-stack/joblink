<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployerSettingsTest extends TestCase
{
    use RefreshDatabase;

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

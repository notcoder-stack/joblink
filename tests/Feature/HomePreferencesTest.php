<?php

namespace Tests\Feature;

use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePreferencesTest extends TestCase
{
    use RefreshDatabase;

    private function opening(User $owner, array $details = []): JobPosting
    {
        return JobPosting::forceCreate([
            'user_id' => $owner->id, 'status' => 'published',
            'details' => $details + [
                'title' => 'Designer', 'company' => 'Example', 'location' => 'Rabat', 'country' => 'Morocco',
                'method' => 'Email', 'mobility' => 'On-site', 'resume' => 'Optional', 'openings' => 2,
            ],
        ]);
    }

    public function test_pay_preference_prioritizes_ranges_and_compares_different_pay_periods(): void
    {
        $owner = User::factory()->create();
        $range = $this->opening($owner, ['pay_mode' => 'Range', 'pay' => '1500', 'maximum' => '2200', 'frequency' => 'month']);
        $hourly = $this->opening($owner, ['pay_mode' => 'Exact', 'pay' => '20', 'frequency' => 'hour']);
        $unknown = $this->opening($owner);
        $low = $this->opening($owner, ['pay_mode' => 'Up to', 'pay' => '18000', 'frequency' => 'year']);
        $this->actingAs(User::factory()->create())->patch('/profile/preferences', [
            'minimum_pay' => '2000', 'pay_period' => 'month', 'from' => 'home', 'q' => 'Designer',
        ])->assertRedirect('/?q=Designer');
        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page
            ->where('jobs.data.0.id', $hourly->id)->where('jobs.data.1.id', $range->id)
            ->where('jobs.data.2.id', $unknown->id)->where('jobs.data.3.id', $low->id)
            ->where('jobs.data.0.multiple', true)->where('jobs.data.1.easy_apply', true)
            ->missing('auth.user.minimum_pay')->missing('auth.user.pay_period'));
        $this->patch('/profile/preferences', ['minimum_pay' => '25.50', 'pay_period' => 'hour'])->assertSessionHasNoErrors();
        $this->get('/profile')->assertInertia(fn ($page) => $page->where('preferences.pay_period', 'hour')
            ->where('preferences.minimum_pay', fn ($value) => (float) $value === 25.5));
        $this->patch('/profile/preferences', ['minimum_pay' => null, 'pay_period' => 'month']);
        $this->get('/')->assertInertia(fn ($page) => $page->where('jobs.data.0.id', $low->id)
            ->where('preferences.minimum_pay', null));
    }

    public function test_commutes_are_private_and_remote_preference_filters_published_jobs(): void
    {
        $owner = User::factory()->create();
        $remote = $this->opening($owner, ['mobility' => 'Remote']);
        $near = $this->opening($owner, ['location' => 'Salé', 'mobility' => 'Hybrid']);
        $far = $this->opening($owner);
        $user = User::factory()->create();
        $this->actingAs($user)->patch('/profile/preferences', [
            'city' => 'Salé', 'commute_minutes' => 30, 'relocation' => 'Anywhere', 'remote_preference' => 'local', 'from' => 'home',
        ])->assertRedirect('/');
        $this->from('/')->patch(route('jobs.commute', $near), ['minutes' => 20])->assertRedirect('/');
        $this->patch(route('jobs.commute', $far), ['minutes' => 45])->assertSessionHasNoErrors();
        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->has('jobs.data', 2)
            ->where('jobs.data.0.id', $near->id)->where('jobs.data.0.minutes', 20)
            ->where('preferences.commute_minutes', 30)->where('preferences.city', 'Salé'));
        $this->patch('/profile/preferences', ['commute_minutes' => 60]);
        $this->get('/')->assertInertia(fn ($page) => $page->where('jobs.data.0.id', $far->id));
        $this->patch('/profile/preferences', ['remote_preference' => 'remote']);
        $this->get('/')->assertInertia(fn ($page) => $page->has('jobs.data', 1)->where('jobs.data.0.id', $remote->id));
        $this->patch(route('jobs.commute', $near), ['minutes' => null]);
        $this->assertDatabaseMissing('candidate_commutes', ['user_id' => $user->id, 'job_posting_id' => $near->id]);
        $this->actingAs($owner)->patch('/profile/preferences', ['commute_minutes' => 25]);
        $this->get('/')->assertInertia(fn ($page) => $page->has('jobs.data', 3)->where('jobs.data.1.minutes', null));
    }

    public function test_preferences_reject_invalid_values_and_never_send_salary_or_travel_times_to_recruiters(): void
    {
        $job = $this->opening(User::factory()->create());
        $this->patch(route('jobs.commute', $job), ['minutes' => 20])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->patch('/profile/preferences', [
            'minimum_pay' => -20, 'pay_period' => 'minute', 'remote_preference' => 'invalid', 'commute_minutes' => 1441,
        ])->assertSessionHasErrors(['minimum_pay', 'pay_period', 'commute_minutes', 'remote_preference']);
        $this->patch(route('jobs.commute', $job), ['minutes' => -1])->assertSessionHasErrors('minutes');
        $this->patch('/profile/preferences', ['monthly_pay' => '2500', 'commute_minutes' => 45])->assertSessionHasNoErrors();
        $this->get('/')->assertInertia(fn ($page) => $page->where('preferences.pay_period', 'month')
            ->where('preferences.minimum_pay', fn ($value) => (float) $value === 2500.0));
        $profile = $this->get(route('applications.review', $job))->assertOk()->viewData('profile');
        foreach (['minimum_pay', 'monthly_pay', 'pay_period', 'remote_preference', 'commute_minutes'] as $key) {
            $this->assertArrayNotHasKey($key, $profile);
        }
        $this->from('/')->post(route('my-jobs.update', $job), ['action' => 'save', 'from' => 'home'])->assertRedirect('/');
        $this->get('/')->assertInertia(fn ($page) => $page->where('jobs.data.0.saved', true));
    }
}


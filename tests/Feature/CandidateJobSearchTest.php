<?php

namespace Tests\Feature;

use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CandidateJobSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_search_and_job_details_stay_in_candidate_navigation(): void
    {
        $owner = User::factory()->create();
        $details = [
            'title' => 'Software developer', 'company' => 'Example', 'location' => 'Rabat',
            'country' => 'Morocco', 'mobility' => 'Remote', 'resume' => 'Optional',
            'method' => 'Email', 'application_email' => 'jobs@example.test',
        ];
        foreach ([
            ['Software developer', 'Rabat', 'published'],
            ['Sales associate', 'Rabat', 'published'],
            ['Mobile developer', 'Fes', 'published'],
            ['Draft developer', 'Rabat', 'draft'],
        ] as [$title, $location, $status]) {
            JobPosting::forceCreate([
                'user_id' => $owner->id, 'status' => $status,
                'details' => array_merge($details, compact('title', 'location')),
            ]);
        }

        $filters = ['q' => 'developer', 'location' => 'Rabat'];
        $job = JobPosting::firstOrFail();
        $this->get(route('jobs.index', $filters))->assertRedirect(route('home', $filters));
        $this->get(route('home', $filters))->assertInertia(fn ($page) => $page
            ->component('Home')->where('filters.q', 'developer')->where('filters.location', 'Rabat')
            ->has('jobs.data', 1)->where('jobs.data.0.title', 'Software developer'));
        $this->actingAs($owner)->get(route('jobs.show', [$job, ...$filters]))->assertOk()
            ->assertSee('My profile')->assertSee(route('home', $filters))->assertDontSee('Employer settings');
    }
}

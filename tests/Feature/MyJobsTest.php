<?php

namespace Tests\Feature;

use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MyJobsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_and_job_details_toggle_bookmarks_without_removing_applications(): void
    {
        $owner = User::factory()->create();
        $candidate = User::factory()->create();
        $job = JobPosting::forceCreate(['user_id' => $owner->id, 'status' => 'published', 'details' => [
            'title' => 'Designer', 'company' => 'Example', 'location' => 'Rabat', 'country' => 'Morocco',
            'mobility' => 'Hybrid', 'resume' => 'Optional', 'method' => 'Website', 'website' => 'https://example.com/jobs',
        ]]);
        $url = route('my-jobs.update', $job);
        $home = route('home', ['q' => 'Designer']);
        $details = route('jobs.show', $job);
        $key = ['user_id' => $candidate->id, 'job_posting_id' => $job->id];
        $this->actingAs($candidate)->from($home)->post($url, ['action' => 'save', 'from' => 'home'])
            ->assertRedirect($home);
        $this->get($home)->assertInertia(fn ($page) => $page->where('jobs.data.0.saved', true));
        $this->get($details.'?panel=1')->assertSee('aria-pressed="true"', false)->assertSee('Unsave job');
        $this->actingAs($owner)->get($home)->assertInertia(fn ($page) => $page->where('jobs.data.0.saved', false));
        $this->actingAs($candidate)->from($details)->post($url, ['action' => 'unsave', 'from' => 'job'])
            ->assertRedirect($details);
        $this->get($details)->assertSee('aria-pressed="false"', false)->assertSee('Save job');
        $this->assertDatabaseMissing('candidate_jobs', $key);

        $this->post($url, ['action' => 'apply'])->assertRedirect();
        $this->post($url, ['action' => 'status', 'status' => 'Interviewing'])->assertRedirect();
        $this->from($home)->post($url, ['action' => 'save', 'from' => 'home'])->assertRedirect($home);
        $this->get('/my-jobs')->assertSee('Designer');
        $this->from($home)->post($url, ['action' => 'unsave', 'from' => 'home'])->assertRedirect($home);
        $this->get('/my-jobs')->assertDontSee('Designer');
        $this->get('/my-jobs?tab=interviews')->assertSee('Designer');
        $this->get($home)->assertInertia(fn ($page) => $page->where('jobs.data.0.saved', false));
        $this->assertDatabaseHas('candidate_jobs', $key + ['status' => 'Interviewing', 'bookmarked' => false]);
    }

    public function test_candidate_can_privately_track_a_job_through_its_lifecycle(): void
    {
        $owner = User::factory()->create();
        $candidate = User::factory()->create();
        $job = JobPosting::forceCreate(['user_id' => $owner->id, 'status' => 'published', 'details' => [
            'title' => 'Support engineer', 'company' => 'Example', 'location' => 'Rabat', 'country' => 'Morocco',
            'mobility' => 'Hybrid', 'resume' => 'Required', 'method' => 'Website', 'website' => 'https://example.com/jobs',
        ]]);
        $url = route('my-jobs.update', $job);
        $this->get('/my-jobs')->assertRedirect(route('login'));
        $this->actingAs($candidate)->get(route('jobs.show', $job))->assertSee('Save job')->assertSee('Mark as applied');
        $this->get(route('jobs.show', [$job, 'panel' => 1]))->assertOk()
            ->assertSeeInOrder(['Support engineer', 'Apply on company site', 'Save job', 'Hide job', 'Share job',
                'Job details', 'Pay information not provided', 'Full job description'])
            ->assertSee('href="https://example.com/jobs"', false)
            ->assertSee('data-url="'.route('jobs.show', $job).'"', false);
        $this->post($url, ['action' => 'save'])->assertRedirect('/my-jobs?tab=saved');
        $this->post($url, ['action' => 'save']);
        $this->assertDatabaseCount('candidate_jobs', 1);
        $this->get('/my-jobs')->assertSee('Support engineer');
        $this->actingAs($owner)->get('/my-jobs')->assertDontSee('Support engineer');
        $this->post($url, ['action' => 'archive'])->assertNotFound();
        $this->actingAs($candidate)->post($url, ['action' => 'apply'])->assertRedirect('/my-jobs?tab=applied');
        $this->get('/my-jobs?tab=applied')->assertSee('Update status');
        $this->post($url, ['action' => 'status', 'status' => 'Interviewing'])->assertRedirect('/my-jobs?tab=interviews');
        $this->get('/my-jobs?tab=interviews')->assertSee('Support engineer');
        $this->post($url, ['action' => 'archive'])->assertRedirect('/my-jobs?tab=archived');
        $this->get('/my-jobs?tab=archived')->assertSee('Restore');
        $this->post($url, ['action' => 'restore'])->assertRedirect('/my-jobs?tab=applied');
        $this->post($url, ['action' => 'report', 'reason' => 'Misleading description'])->assertRedirect();
        $this->assertDatabaseHas('job_reports', ['user_id' => $candidate->id, 'job_posting_id' => $job->id]);
        $this->post($url, ['action' => 'withdraw'])->assertRedirect('/my-jobs?tab=archived');
        $this->get('/my-jobs?tab=archived')->assertSee('Withdrawn');
    }
}

<?php

namespace Tests\Feature;

use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MyJobsTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_can_privately_track_a_job_through_its_lifecycle(): void
    {
        $owner = User::factory()->create();
        $candidate = User::factory()->create();
        $job = JobPosting::forceCreate(['user_id' => $owner->id, 'status' => 'published', 'details' => [
            'title' => 'Support engineer', 'company' => 'Example', 'location' => 'Rabat', 'country' => 'Morocco',
            'mobility' => 'Hybrid', 'resume' => 'Required', 'method' => 'Email', 'application_email' => $owner->email,
        ]]);
        $url = route('my-jobs.update', $job);
        $this->get('/my-jobs')->assertRedirect(route('login'));
        $this->actingAs($candidate)->get(route('jobs.show', $job))->assertSee('Save job')->assertSee('Mark as applied');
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

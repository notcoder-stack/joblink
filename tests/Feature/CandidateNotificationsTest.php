<?php

namespace Tests\Feature;

use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CandidateNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidates_receive_and_manage_only_their_own_job_updates(): void
    {
        $owner = User::factory()->create();
        $candidate = User::factory()->create();
        $job = JobPosting::forceCreate(['user_id' => $owner->id, 'status' => 'published',
            'details' => ['title' => 'Developer', 'company' => 'Example']]);
        $this->get('/notifications')->assertRedirect(route('login'));
        $track = route('my-jobs.update', $job);
        $this->actingAs($candidate)->post($track, ['action' => 'apply']);
        $this->post($track, ['action' => 'apply']);
        $this->assertSame(1, $candidate->unreadNotifications()->count());
        $this->get('/notifications?filter=unread')->assertSee('Your application to Example');
        $url = route('candidate.notifications.update', $candidate->notifications()->firstOrFail()->id);
        $this->actingAs($owner)->post($url, ['action' => 'dismiss'])->assertNotFound();
        $this->post(route('recruiter.close', $job))->assertRedirect();
        $this->post(route('recruiter.close', $job))->assertRedirect();
        $this->assertSame(2, $candidate->notifications()->count());
        $this->actingAs($candidate)->post($url, ['action' => 'open'])->assertRedirect('/my-jobs?tab=applied');
        $this->get('/notifications?filter=unread')->assertDontSee('Your application to Example')->assertSee('Example closed the posting');
        $this->post($url, ['action' => 'unread']);
        $this->get('/notifications?filter=unread')->assertSee('Your application to Example');
        $this->post($url, ['action' => 'dismiss']);
        $this->assertSame(1, $candidate->notifications()->count());
    }
}

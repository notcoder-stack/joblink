<?php

namespace Tests\Feature;

use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApplicationViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_external_view_requires_the_posting_owners_key_and_only_notifies_once(): void
    {
        $owner = User::factory()->create();
        $candidate = User::factory()->create();
        $job = JobPosting::forceCreate(['user_id' => $owner->id, 'status' => 'published',
            'details' => ['title' => 'Designer', 'company' => 'Example']]);
        DB::table('employer_profiles')->insert(['user_id' => $owner->id, 'company' => 'Example',
            'first_name' => 'Sam', 'last_name' => 'Lee']);
        $token = $this->actingAs($owner)->post(route('recruiter.key.issue'))->assertOk()->viewData('token');
        $payload = ['job_id' => $job->id, 'candidate_email' => $candidate->email];
        $url = route('application-views.confirm');
        $this->postJson($url, $payload)->assertUnauthorized();
        $this->withToken($token)->postJson($url, $payload)->assertConflict();
        $otherJob = JobPosting::forceCreate(['user_id' => $candidate->id, 'status' => 'published', 'details' => []]);
        $this->postJson($url, ['job_id' => $otherJob->id, 'candidate_email' => $candidate->email])->assertNotFound();
        $this->actingAs($candidate)->post(route('my-jobs.update', $job), ['action' => 'apply']);
        $this->postJson($url, $payload)->assertNoContent();
        $this->postJson($url, $payload)->assertNoContent();
        $this->assertSame(2, $candidate->unreadNotifications()->count());
        $this->get('/notifications')->assertSee('Example viewed your application for Designer.');
        $this->actingAs($owner)->delete(route('recruiter.key.revoke'))->assertRedirect();
        $this->postJson($url, $payload)->assertUnauthorized();
    }
}

<?php

namespace Tests\Feature;

use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DirectApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owners_cannot_apply_to_their_own_postings(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        foreach (['Email', 'Website'] as $method) {
            $job = JobPosting::forceCreate(['user_id' => $owner->id, 'status' => 'published', 'details' => [
                'title' => 'Engineer', 'company' => 'Example', 'location' => 'Rabat', 'country' => 'Morocco',
                'mobility' => 'Hybrid', 'resume' => 'Required', 'method' => $method, 'website' => 'https://example.com/jobs',
            ]]);
            $this->get(route('jobs.show', $job))->assertOk()->assertSee('You cannot apply to your own job posting.')
                ->assertDontSee('Review application')->assertDontSee('Apply on company site')->assertDontSee('Mark as applied');
            if ($method === 'Email') {
                $this->get(route('applications.review', $job))->assertForbidden();
                $this->post(route('applications.submit', $job))->assertForbidden();
                $this->post(route('applications.draft', $job))->assertForbidden();
            }
            $url = route('my-jobs.update', $job);
            $this->post($url, ['action' => 'save'])->assertRedirect();
            $this->post($url, ['action' => 'apply'])->assertForbidden();
            $this->assertDatabaseHas('candidate_jobs', ['job_posting_id' => $job->id, 'applied_at' => null]);
        }
        $this->get(route('my-jobs'))->assertOk()->assertDontSee('Review application')->assertDontSee('Mark as applied');
        $this->assertDatabaseCount('job_applications', 0);
    }

    public function test_candidate_reviews_and_submits_a_private_snapshot_to_the_posting_owner(): void
    {
        Mail::fake();
        Storage::fake('local');
        $owner = User::factory()->create();
        $candidate = User::factory()->create(['resume_path' => 'resumes/cv.pdf', 'resume_name' => 'My CV.pdf', 'job_titles' => ['Engineer']]);
        Storage::disk('local')->put($candidate->resume_path, 'original CV');
        $job = JobPosting::forceCreate(['user_id' => $owner->id, 'status' => 'published', 'details' => [
            'method' => 'Email', 'title' => 'Engineer', 'company' => 'Example', 'location' => 'Rabat', 'resume' => 'Required',
        ]]);
        $url = route('applications.review', $job);
        $this->get($url)->assertRedirect(route('login'));
        $review = $this->actingAs($candidate)->get($url)->assertOk()->assertSee('My CV.pdf');
        $review->assertSee('aria-label="Account options"', false)
            ->assertSee('Employers / Post Job')
            ->assertDontSee('aria-current="page"', false);
        $data = ['version' => $review->viewData('version')];
        $response = $this->post($url, $data);
        $this->post($url, $data)->assertRedirect();
        $this->assertDatabaseCount('job_applications', 1);
        $application = JobApplication::firstOrFail();
        $receipt = route('applications.submitted', $application);
        $response->assertRedirect($receipt);
        $this->get($url)->assertRedirect($receipt);
        $this->get($receipt)->assertOk()->assertSee('Your application has been submitted!')
            ->assertSee($candidate->email)->assertSee(route('my-jobs', ['tab' => 'applied']));
        Mail::assertSent(\App\Mail\ApplicationConfirmation::class, fn ($mail) => $mail->hasTo($candidate->email));
        Mail::assertSentCount(1);
        $feedback = route('applications.feedback', $application);
        $this->post($feedback, ['ease' => 'invalid'])->assertSessionHasErrors('ease');
        $this->post($feedback, ['ease' => 'Easy'])->assertRedirect($receipt);
        $this->get($receipt)->assertSee('Thanks for your feedback!');
        $this->assertSame('Easy', $application->fresh()->ease);
        Storage::disk('local')->delete($candidate->resume_path);
        $this->get(route('applications.resume', $application))->assertNotFound();
        $this->post(route('applications.decide', $application), ['decision' => 'Refused'])->assertNotFound();
        $this->actingAs($owner)->get(route('applications.inbox'))->assertSee('1 new');
        $this->get($receipt)->assertNotFound();
        $this->post($feedback, ['ease' => 'Neutral'])->assertNotFound();
        $alerts = route('applications.inbox', ['filter' => 'unread']);
        $this->get(route('recruiter.dashboard'))->assertOk()->assertSee($alerts)->assertSee('1 new');
        $this->get($alerts)->assertOk()->assertSee('New applications')->assertSee($candidate->name);
        $this->get(route('applications.show', $application))->assertSee($candidate->email)->assertSee('Engineer');
        $this->get($alerts)->assertOk()->assertSee('No new applications.')->assertDontSee($candidate->name);
        $this->get(route('applications.resume', $application))->assertStreamedContent('original CV');
        $this->post(route('applications.decide', $application), ['decision' => 'Accepted'])->assertRedirect();
        $this->assertSame('Accepted', $application->fresh()->decision);
        $this->assertStringContainsString('accepted', $candidate->notifications()->firstOrFail()->data['message']);
    }

    public function test_private_draft_can_be_resumed_and_submitted_without_overwriting_the_profile(): void
    {
        Storage::fake('local');
        Mail::fake();
        $owner = User::factory()->create();
        $candidate = User::factory()->create(['city' => 'Rabat']);
        $job = JobPosting::forceCreate(['user_id' => $owner->id, 'status' => 'published', 'details' => [
            'method' => 'Email', 'title' => 'Designer', 'company' => 'Example', 'location' => 'Salé',
            'resume' => 'Required', 'screening' => 'When can you start?',
        ]]);
        $url = route('applications.review', $job);
        $version = $this->actingAs($candidate)->get($url)->assertOk()->assertSee('Preparing review')
            ->assertSee('Save and close')->assertSee('When can you start?')->viewData('version');
        $this->post($url, ['version' => $version, 'answers' => 'Now'])->assertSessionHasErrors('resume');
        $draft = route('applications.draft', $job);
        $this->post($draft, ['version' => $version, 'city' => 'Salé', 'name' => 'Test Applicant',
            'resume' => UploadedFile::fake()->createWithContent('custom.pdf', '%PDF-1.7 test'),
        ])->assertRedirect(route('my-jobs'));
        $this->get(route('my-jobs'))->assertOk()->assertSee('Continue application')->assertSee($url);
        $pdf = route('applications.draft-resume', $job);
        $this->get($pdf.'?preview=1')->assertStreamedContent('%PDF-1.7 test');
        $this->assertDatabaseCount('job_applications', 0);
        Mail::assertNothingSent();
        $this->actingAs($owner)->get($pdf)->assertNotFound();
        $this->get(route('my-jobs'))->assertDontSee('Continue application');
        $this->actingAs($candidate)->post($draft, ['version' => $version])->assertSessionHasErrors('profile');
        $review = $this->get($url)->assertOk()->assertSee('Test Applicant')->assertSee('custom.pdf');
        $version = $review->viewData('version');
        $this->post($url, ['version' => $version])->assertSessionHasErrors('answers');
        $oldPath = \App\Models\ApplicationDraft::firstOrFail()->resume_path;
        $this->post($draft, ['version' => $version, 'resume' => UploadedFile::fake()->create('bad.txt', 1, 'text/plain')])
            ->assertSessionHasErrors('resume');
        Storage::disk('local')->assertExists($oldPath);
        $this->post($draft, ['version' => $version, 'answers' => 'Next week',
            'resume' => UploadedFile::fake()->createWithContent('updated.pdf', '%PDF-1.7 replacement'),
        ])->assertRedirect();
        Storage::disk('local')->assertMissing($oldPath);
        $review = $this->get($url)->assertOk()->assertSee('Next week')->assertSee('updated.pdf');
        $this->post($url, ['version' => $review->viewData('version'), 'answers' => 'Next week',
            'email' => 'other@example.com'])->assertRedirect();
        $application = JobApplication::firstOrFail();
        $this->assertSame('Salé', $application->profile['city']);
        $this->assertSame($candidate->email, $application->profile['email']);
        $this->assertSame('Next week', $application->answers);
        $this->assertSame('Rabat', $candidate->fresh()->city);
        $this->assertNull($candidate->fresh()->resume_path);
        $this->assertDatabaseCount('application_drafts', 0);
        $this->get($pdf)->assertNotFound();
        $this->actingAs($owner)->get(route('applications.resume', $application))->assertStreamedContent('%PDF-1.7 replacement');
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileDocumentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_preferences_persist_independently_and_private_values_are_only_on_the_owner_profile(): void
    {
        $this->actingAs(User::factory()->create());
        $this->patch('/profile/preferences', ['job_titles' => ['Web developer'], 'monthly_pay' => 2000])
            ->assertSessionHasNoErrors();
        $this->patch('/profile/preferences', ['available_now' => true])->assertSessionHasNoErrors();
        $this->get('/profile')->assertInertia(fn (Assert $page) => $page
            ->where('preferences.job_titles.0', 'Web developer')->where('preferences.available_now', true)
            ->missing('auth.user.job_titles'));
        $this->patch('/profile/preferences', ['job_types' => ['Unknown']])->assertSessionHasErrors('job_types.0');
        $this->actingAs(User::factory()->create())->get('/profile')->assertInertia(fn (Assert $page) => $page
            ->where('preferences.job_titles', null));
    }

    public function test_resumes_can_be_replaced_and_only_downloaded_by_the_owner(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->post('/profile/resume', [
            'resume' => UploadedFile::fake()->createWithContent(
                'large-cv.pdf',
                "%PDF-1.4\n".str_repeat('x', 3 * 1024 * 1024),
            ),
        ])->assertSessionHasNoErrors();
        $this->post('/profile/resume', [
            'resume' => UploadedFile::fake()->createWithContent(
                'oversized-cv.pdf',
                "%PDF-1.4\n".str_repeat('x', 6 * 1024 * 1024),
            ),
        ])->assertSessionHasErrors('resume');
        foreach (['first', 'second'] as $content) {
            $this->post('/profile/resume', ['resume' => UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n".$content)])
                ->assertSessionHasNoErrors()->assertRedirectToRoute('profile');
        }
        $this->assertCount(1, Storage::disk('local')->allFiles('resumes'));
        $this->actingAs($user->refresh())->get('/profile/resume')->assertDownload('resume.pdf');
        $this->post('/profile/resume', ['resume' => UploadedFile::fake()->create('note.txt', 1, 'text/plain')])
            ->assertSessionHasErrors('resume');
        $this->actingAs(User::factory()->create())->get('/profile/resume')->assertNotFound();
        $this->delete('/profile/resume')->assertRedirectToRoute('profile');
        $this->actingAs($user->refresh())->get('/profile/resume')->assertDownload('resume.pdf');
        $this->delete('/profile/resume')->assertRedirectToRoute('profile');
        $this->assertNull($user->refresh()->getAttribute('resume_path'));
        $this->assertCount(0, Storage::disk('local')->allFiles('resumes'));
        $this->get('/profile/resume')->assertNotFound();
    }
}

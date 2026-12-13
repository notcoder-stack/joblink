<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_signed_in_members_can_read_or_manage_reviews(): void
    {
        $this->get('/rate-us')->assertRedirect(route('login'));
        $this->post('/rate-us')->assertRedirect(route('login'));
        $this->delete('/rate-us/app')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->get('/rate-us')->assertOk()
            ->assertInertia(fn ($page) => $page->component('RateUs')
                ->where('total', 0)->where('average', null)->has('myReviews', 0));
        $this->get('/my-jobs')->assertSee(route('reviews.index'));
        $this->get('/employers/dashboard')->assertSee(route('reviews.index'))->assertDontSee('Contact us');
    }

    public function test_reviews_have_separate_topics_and_only_the_author_can_change_their_own(): void
    {
        $author = User::factory()->create(['name' => 'Sam Example']);
        $reader = User::factory()->create();
        $app = ['topic' => 'app', 'rating' => 4, 'comment' => 'The search filters helped me.'];
        $posting = ['topic' => 'posting', 'rating' => 3, 'comment' => 'The posting form was clear.'];

        $this->actingAs($author)->post('/rate-us', $app + ['user_id' => $reader->id])->assertRedirect('/rate-us');
        $this->post('/rate-us', $posting)->assertRedirect('/rate-us');
        $this->get('/rate-us')->assertInertia(fn ($page) => $page
            ->has('myReviews', 2)->where('average', 3.5)->where('total', 2));
        $this->actingAs($reader)->get('/rate-us?topic=posting')->assertInertia(fn ($page) => $page
            ->has('myReviews', 0)->has('reviews.data', 1)
            ->where('reviews.data.0.author', 'Sam')->where('reviews.data.0.mine', false)
            ->where('reviews.data.0.comment', $posting['comment'])
            ->missing('reviews.data.0.email')->missing('reviews.data.0.user_id')
            ->where('topic', 'posting')->where('total', 1));
        $this->post('/rate-us', ['topic' => 'app', 'rating' => 5, 'comment' => 'Simple to use', 'user_id' => $author->id]);
        $this->assertDatabaseCount('reviews', 3);
        $this->delete('/rate-us/app', ['user_id' => $author->id])->assertRedirect('/rate-us');
        $this->assertDatabaseHas('reviews', $app + ['user_id' => $author->id]);
        $this->assertDatabaseMissing('reviews', ['user_id' => $reader->id]);

        $this->actingAs($author)->post('/rate-us', ['rating' => 5, 'comment' => 'Updated'] + $app)
            ->assertRedirect('/rate-us');
        $this->assertDatabaseCount('reviews', 2);
        $this->assertDatabaseHas('reviews', ['user_id' => $author->id, 'comment' => 'Updated', 'rating' => 5]);
        $this->delete('/rate-us/posting')->assertRedirect('/rate-us');
        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_reviews_require_a_known_topic_valid_stars_and_nonempty_text(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/rate-us', ['topic' => 'other', 'rating' => 6, 'comment' => '   '])
            ->assertSessionHasErrors(['topic', 'rating', 'comment']);
        $this->post('/rate-us', ['topic' => 'app', 'rating' => 0, 'comment' => str_repeat('x', 1501)])
            ->assertSessionHasErrors(['rating', 'comment']);
        $this->get('/rate-us?topic=other')->assertNotFound();
        $this->delete('/rate-us/other')->assertNotFound();
        $this->assertDatabaseCount('reviews', 0);
    }
}


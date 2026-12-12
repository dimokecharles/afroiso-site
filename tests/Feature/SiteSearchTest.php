<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Post;
use App\Models\Publication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSearchTest extends TestCase
{
    use RefreshDatabase;

    private function course(array $extra = []): Course
    {
        return Course::create($extra + ['title' => 'ISO 14001 Environmental Management', 'slug' => 'iso-14001', 'code' => 'ISO 14001:2015', 'category' => 'Environment', 'summary' => 'Control your effect on the environment.', 'fee' => 500, 'delivery' => 'E-learning', 'is_published' => true]);
    }

    public function test_the_search_page_opens_and_is_linked_from_the_menu(): void
    {
        $this->get('/')->assertOk()->assertSee(route('search'), false);
        $this->get('/search')->assertOk()->assertSee('Type a course name')->assertSee('noindex', false);
    }

    public function test_it_finds_courses_publications_articles_and_pages(): void
    {
        $this->course();
        Publication::create(['type' => 'book', 'title' => 'Environmental Auditing Handbook', 'description' => 'A guide.', 'price' => 20, 'is_published' => true, 'sort_order' => 1]);
        Post::create(['title' => 'Why environmental policy matters', 'slug' => 'why-policy', 'excerpt' => 'About policy.', 'body' => 'Text.', 'author' => 'AfroISO', 'is_published' => true, 'published_at' => now()->subDay()]);

        $this->get('/search?q=environmental')->assertOk()
            ->assertSee('ISO 14001 Environmental Management')
            ->assertSee('Environmental Auditing Handbook')
            ->assertSee('Why environmental policy matters');
        $this->get('/search?q=certificate')->assertOk()->assertSee('Verify a certificate');
    }

    public function test_every_word_must_match_and_unpublished_items_stay_hidden(): void
    {
        $this->course();
        $this->course(['title' => 'Hidden environmental course', 'slug' => 'hidden', 'is_published' => false]);

        $this->get('/search?q=iso+environment')->assertOk()->assertSee('ISO 14001 Environmental Management')->assertDontSee('Hidden environmental course');
        $this->get('/search?q=iso+zebra')->assertOk()->assertSee('Nothing matched');
    }

    public function test_short_terms_and_wildcards_are_handled(): void
    {
        $this->course();

        $this->get('/search?q=a')->assertOk()->assertSee('at least two letters');
        $this->get('/search?q=%25%25')->assertOk()->assertSee('Nothing matched')->assertDontSee('ISO 14001 Environmental Management');
        $this->get('/search?q='.urlencode('<script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }
}

<?php

namespace Tests\Feature;

use App\Mail\StudentNotice;
use App\Models\Course;
use App\Models\Post;
use App\Models\Subscriber;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SiteExtrasTest extends TestCase
{
    use RefreshDatabase;

    public function test_courses_page_filters_by_category(): void
    {
        Course::create(['title' => 'Quality Foundations', 'slug' => 'quality', 'category' => 'Quality management', 'delivery' => 'E-learning', 'is_published' => true]);
        Course::create(['title' => 'Food Safety Basics', 'slug' => 'food', 'category' => 'Food safety', 'delivery' => 'E-learning', 'is_published' => true]);
        Course::create(['title' => 'Uncategorised Course', 'slug' => 'other', 'delivery' => 'E-learning', 'is_published' => true]);

        $this->get('/courses')->assertOk()->assertSee('class="chips"', false)->assertSee('category=quality-management', false)->assertSee('Quality Foundations')->assertSee('Food Safety Basics')->assertSee('Uncategorised Course');
        $this->get('/courses?category=quality-management')->assertOk()->assertSee('Quality Foundations')->assertDontSee('Food Safety Basics')->assertDontSee('Uncategorised Course');
        $this->get('/courses?category=does-not-exist')->assertOk()->assertSee('Quality Foundations')->assertSee('Food Safety Basics');
    }

    public function test_one_category_shows_no_filter(): void
    {
        Course::create(['title' => 'Quality Foundations', 'slug' => 'quality', 'category' => 'Quality management', 'delivery' => 'E-learning', 'is_published' => true]);

        $this->get('/courses')->assertOk()->assertDontSee('class="chips"', false);
    }

    public function test_staff_write_articles_and_only_published_ones_are_public(): void
    {
        $editor = User::factory()->create(['role' => 'content']);

        $this->get('/')->assertOk()->assertDontSee('Latest articles')->assertDontSee('href="'.route('blog.index').'"', false);
        $this->get('/blog')->assertOk()->assertSee('Our first articles will be published here soon.');

        $this->actingAs($editor, 'web')->post('/admin/posts', ['title' => 'What is ISO 9001?', 'body' => "## The short answer\n\nA standard for quality management.\n\n- One\n- Two", 'author' => 'T. Moyo', 'is_published' => 1])->assertRedirect('/admin/posts');
        $this->actingAs($editor, 'web')->post('/admin/posts', ['title' => 'A draft about audits', 'body' => 'Not ready.'])->assertRedirect('/admin/posts');
        $this->actingAs($editor, 'web')->post('/admin/posts', ['title' => 'Coming next year', 'body' => 'Later.', 'is_published' => 1, 'published_at' => now()->addMonth()->toDateString()])->assertRedirect('/admin/posts');
        $this->actingAs($editor, 'web')->post('/admin/posts', ['title' => 'What is ISO 9001?', 'body' => 'Same link.'])->assertSessionHasErrors('slug');
        $this->actingAs($editor, 'web')->get('/admin/posts')->assertOk()->assertSee('Published')->assertSee('Draft')->assertSee('Scheduled');

        // Staff can preview a draft; the public cannot.
        $this->actingAs($editor, 'web')->get('/blog/a-draft-about-audits')->assertOk()->assertSee('Only staff who are signed in can see this article.');
        auth()->logout();
        $this->get('/blog/a-draft-about-audits')->assertNotFound();
        $this->get('/blog/coming-next-year')->assertNotFound();

        $post = Post::where('slug', 'what-is-iso-9001')->first();
        $this->assertTrue($post->isLive());
        $this->get('/blog')->assertOk()->assertSee('What is ISO 9001?')->assertSee('T. Moyo')->assertDontSee('A draft about audits')->assertDontSee('Coming next year');
        $this->get('/blog/what-is-iso-9001')->assertOk()->assertSee('<h2>The short answer</h2>', false)->assertSee('<li>One</li>', false)->assertSee('"@type":"Article"', false);
        $this->get('/')->assertOk()->assertSee('Latest articles')->assertSee('What is ISO 9001?');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/blog/what-is-iso-9001')->assertDontSee('a-draft-about-audits');

        $this->actingAs($editor, 'web')->put('/admin/posts/'.$post->id, ['title' => 'What is ISO 9001?', 'slug' => 'what-is-iso-9001', 'body' => 'Shorter.'])->assertRedirect('/admin/posts');
        $this->assertFalse($post->fresh()->is_published);
        $this->actingAs($editor, 'web')->delete('/admin/posts/'.$post->id)->assertRedirect('/admin/posts');
        $this->assertSame(2, Post::count());
        $this->actingAs(User::factory()->create(['role' => 'sales']), 'web')->get('/admin/posts')->assertStatus(403);
    }

    public function test_visitors_join_and_leave_the_news_list(): void
    {
        Mail::fake();

        $this->get('/')->assertOk()->assertSee('AfroISO news by email');
        $this->post('/newsletter', ['email' => 'Rudo@Example.com'])->assertRedirect();
        $subscriber = Subscriber::first();
        $this->assertSame('rudo@example.com', $subscriber->email);
        Mail::assertSent(StudentNotice::class, fn ($mail) => $mail->hasTo('rudo@example.com') && $mail->linkUrl === route('newsletter.unsubscribe', $subscriber));

        // A second request for the same address changes nothing and sends nothing more.
        $this->post('/newsletter', ['email' => 'rudo@example.com'])->assertRedirect()->assertSessionHas('subscribed');
        $this->assertSame(1, Subscriber::count());
        Mail::assertSent(StudentNotice::class, 1);

        $this->post('/newsletter', ['email' => 'not-an-email'])->assertSessionHasErrorsIn('newsletter', ['email']);
        $this->post('/newsletter', ['email' => 'bot@example.com', 'website' => 'http://spam.example'])->assertRedirect();
        $this->assertSame(1, Subscriber::count());

        // Opening the link does not unsubscribe; pressing the button does.
        $this->get('/newsletter/unsubscribe/'.$subscriber->token)->assertOk()->assertSee('Leave the news list?');
        $this->assertTrue($subscriber->fresh()->isActive());
        $this->post('/newsletter/unsubscribe/'.$subscriber->token)->assertRedirect();
        $this->assertFalse($subscriber->fresh()->isActive());
        $this->get('/newsletter/unsubscribe/'.$subscriber->token)->assertOk()->assertSee('You have left the news list');
        $this->get('/newsletter/unsubscribe/wrong')->assertNotFound();

        $this->post('/newsletter', ['email' => 'rudo@example.com'])->assertRedirect();
        $this->assertTrue($subscriber->fresh()->isActive());
        Mail::assertSent(StudentNotice::class, 2);
    }

    public function test_staff_see_and_download_the_news_list(): void
    {
        Subscriber::create(['email' => 'on@example.com', 'token' => 'token-one']);
        $gone = Subscriber::create(['email' => 'gone@example.com', 'token' => 'token-two', 'unsubscribed_at' => now()]);
        $sales = User::factory()->create(['role' => 'sales']);

        $this->actingAs($sales, 'web')->get('/admin/subscribers')->assertOk()->assertSee('on@example.com')->assertSee('1 on the list, 1 unsubscribed');
        $csv = $this->actingAs($sales, 'web')->get('/admin/subscribers/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('on@example.com', $csv);
        $this->assertStringNotContainsString('gone@example.com', $csv);
        $this->actingAs($sales, 'web')->delete('/admin/subscribers/'.$gone->id)->assertRedirect('/admin/subscribers');
        $this->assertSame(1, Subscriber::count());
        $this->actingAs(User::factory()->create(['role' => 'content']), 'web')->get('/admin/subscribers')->assertStatus(403);
    }

    public function test_published_testimonials_show_on_the_homepage(): void
    {
        $this->get('/')->assertOk()->assertDontSee('What our clients and learners say');

        $editor = User::factory()->create(['role' => 'content']);
        $this->actingAs($editor, 'web')->post('/admin/testimonials', ['name' => 'Farai Dube', 'role' => 'Quality Manager, Mukwa Packaging', 'quote' => 'The course was clear and practical.', 'is_published' => 1])->assertRedirect('/admin/testimonials');
        $this->actingAs($editor, 'web')->post('/admin/testimonials', ['name' => 'Hidden Person', 'quote' => 'Not approved yet.'])->assertRedirect('/admin/testimonials');
        $this->actingAs($editor, 'web')->post('/admin/testimonials', ['name' => 'No Quote'])->assertSessionHasErrors('quote');
        $this->actingAs($editor, 'web')->get('/admin/testimonials')->assertOk()->assertSee('Farai Dube')->assertSee('Hidden Person');
        auth()->logout();

        $this->get('/')->assertOk()->assertSee('What our clients and learners say')->assertSee('The course was clear and practical.')->assertSee('Quality Manager, Mukwa Packaging')->assertDontSee('Not approved yet.');

        $this->actingAs($editor, 'web')->delete('/admin/testimonials/'.Testimonial::first()->id)->assertRedirect('/admin/testimonials');
        $this->assertSame(1, Testimonial::count());
    }

    public function test_cookie_notice_is_on_public_pages(): void
    {
        $this->get('/')->assertOk()->assertSee('id="cookie-banner"', false)->assertSee('Necessary only');
        $this->get('/contact')->assertOk()->assertSee('id="cookie-banner"', false);
    }

    public function test_the_blog_is_kept_out_of_search_until_it_has_an_article(): void
    {
        $this->get('/blog')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);

        Post::create(['title' => 'First article', 'slug' => 'first-article', 'excerpt' => 'x', 'body' => 'x', 'author' => 'AfroISO', 'is_published' => true, 'published_at' => now()->subDay()]);
        $this->get('/blog')->assertOk()->assertSee('<meta name="robots" content="index, follow">', false);
    }

    public function test_the_internal_auditor_course_appears_on_the_home_cards_and_in_the_footer(): void
    {
        Course::create(['title' => 'Internal Auditor', 'slug' => 'internal-auditor', 'code' => 'Internal Auditor', 'category' => 'Auditing', 'summary' => 'Auditor training.', 'fee' => 250, 'delivery' => 'E-learning', 'is_published' => true]);

        $this->get('/')->assertOk()->assertSee('card__title">Internal Auditor', false)->assertSee('/courses/internal-auditor', false);
    }
}

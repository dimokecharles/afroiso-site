<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SiteText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteTextCoverageTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        return User::factory()->create(['role' => 'content']);
    }

    private function save(string $key, string $value): void
    {
        $this->actingAs($this->editor())->put('/admin/texts/'.$key, ['value' => $value])->assertRedirect('/admin/texts');
    }

    public function test_the_new_pieces_of_text_are_listed_for_editing(): void
    {
        $this->actingAs($this->editor())->get('/admin/texts')
            ->assertOk()
            ->assertSee('Contacts: phone number')
            ->assertSee('Notice bar at the top of every page')
            ->assertSee('Footer: short description of AfroISO')
            ->assertSee('Social link: Facebook page address')
            ->assertSee('first paragraph');
    }

    public function test_contact_details_changed_in_the_admin_show_across_the_website(): void
    {
        $this->save('contact.phone', '+263 77 123 4567');
        $this->save('contact.email', 'hello@example.org');
        $this->save('contact.address', '5 New Road, Bulawayo');
        $this->save('contact.whatsapp', '+263 77 123 4567');
        auth()->logout();

        $this->get('/contact')->assertOk()
            ->assertSee('+263 77 123 4567')
            ->assertSee('tel:+263771234567', false)
            ->assertSee('hello@example.org')
            ->assertSee('5 New Road, Bulawayo')
            ->assertSee('data-number="263771234567"', false)
            ->assertDontSee('+263 718 781 215');
        $this->get('/')->assertSee('hello@example.org')->assertSee('5 New Road, Bulawayo');
    }

    public function test_a_wrong_email_or_social_link_is_refused(): void
    {
        $editor = $this->editor();
        $this->actingAs($editor)->put('/admin/texts/contact.email', ['value' => 'not an email'])->assertSessionHasErrors('value');
        $this->actingAs($editor)->put('/admin/texts/social.facebook', ['value' => 'facebook'])->assertSessionHasErrors('value');
        $this->assertNull(SiteText::custom('contact.email'));
        $this->assertNull(SiteText::custom('social.facebook'));
    }

    public function test_social_icons_only_show_once_they_have_a_link(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Follow us')->assertDontSee('fa-facebook', false);

        $this->save('social.facebook', 'https://www.facebook.com/afroiso');
        auth()->logout();
        $this->get('/')->assertSee('Follow us')->assertSee('href="https://www.facebook.com/afroiso"', false)->assertDontSee('fa-linkedin', false);
    }

    public function test_the_notice_bar_shows_only_when_there_is_a_notice(): void
    {
        $this->get('/')->assertDontSee('site-notice', false);

        $this->save('site.notice', 'Offices closed on 25 December.');
        auth()->logout();
        $this->get('/courses')->assertSee('Offices closed on 25 December.')->assertSee('site-notice', false);
    }

    public function test_the_footer_and_about_page_wording_can_be_changed(): void
    {
        $this->save('footer.blurb', 'A new footer line.');
        $this->save('about.intro', 'A new about introduction.');
        $this->save('about.who_1', 'First new paragraph.');
        $this->save('about.who_2', 'Second new paragraph.');
        auth()->logout();

        $this->get('/about')->assertOk()->assertSee('A new footer line.')->assertSee('A new about introduction.')->assertSee('First new paragraph.')->assertSee('Second new paragraph.');
    }

    public function test_the_profile_menu_at_the_top_right_has_the_account_links_and_log_out(): void
    {
        $person = User::factory()->create(['role' => 'sales', 'name' => 'Tendai Moyo', 'email' => 'tendai@example.org']);

        $this->actingAs($person)->get('/admin')->assertOk()
            ->assertSee('class="usermenu"', false)
            ->assertSee('tendai@example.org')
            ->assertSee('/admin/account', false)
            ->assertSee('/admin/two-factor', false)
            ->assertSee('Log out');
    }
}

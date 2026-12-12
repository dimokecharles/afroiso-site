<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AuthController;
use App\Models\LoginEvent;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'a-long-test-password';

    private function staff(string $role = 'sales', array $extra = []): User
    {
        return User::factory()->create(['role' => $role, 'password' => self::PASSWORD] + $extra);
    }

    /** A person with two-step login already set up. Returns the person and the plain recovery codes. */
    private function withTwoFactor(string $role = 'admin'): array
    {
        $secret = Totp::generateSecret();
        $codes = ['abcde-fghij', 'klmno-pqrst'];
        $person = $this->staff($role);
        $person->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => array_map([AuthController::class, 'hashRecoveryCode'], $codes),
        ])->save();

        return [$person, $secret, $codes];
    }

    public function test_successful_and_failed_logins_are_recorded_and_last_login_is_shown(): void
    {
        $person = $this->staff('sales', ['email' => 'sales@example.com']);

        $this->post('/admin/login', ['email' => 'sales@example.com', 'password' => 'wrong password'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => 'nobody@example.com', 'password' => 'wrong password'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => 'sales@example.com', 'password' => self::PASSWORD])->assertRedirect('/admin');
        $this->post('/admin/logout')->assertRedirect('/admin/login');

        $this->assertSame(['failed', 'failed', 'success', 'logout'], LoginEvent::orderBy('id')->pluck('result')->all());
        $this->assertSame($person->id, LoginEvent::where('result', 'failed')->orderBy('id')->first()->user_id);
        $this->assertNull(LoginEvent::where('email', 'nobody@example.com')->first()->user_id);
        $this->assertNotNull($person->fresh()->last_login_at);

        $admin = $this->staff('admin');
        $this->actingAs($admin)->get('/admin/staff')->assertOk()->assertSee('Last login')->assertSee('Never');
        $this->actingAs($admin)->get('/admin/logins')->assertOk()->assertSee('Wrong email or password')->assertSee('sales@example.com');
        $this->actingAs($admin)->get('/admin/logins?result=success')->assertOk()->assertDontSee('nobody@example.com');
    }

    public function test_a_switched_off_login_cannot_sign_in(): void
    {
        $this->staff('sales', ['email' => 'off@example.com', 'is_active' => false]);

        $this->post('/admin/login', ['email' => 'off@example.com', 'password' => self::PASSWORD])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_new_login_must_choose_its_own_password_before_anything_else(): void
    {
        $admin = $this->staff('admin');
        $this->actingAs($admin)->post('/admin/staff', ['name' => 'New Person', 'email' => 'new@example.com', 'role' => 'sales', 'is_active' => '1', 'password' => 'starting-password-1'])->assertRedirect('/admin/staff');
        $this->assertTrue(User::where('email', 'new@example.com')->firstOrFail()->must_change_password);

        auth()->logout();
        $this->post('/admin/login', ['email' => 'new@example.com', 'password' => 'starting-password-1'])->assertRedirect('/admin');
        $this->get('/admin/contacts')->assertRedirect('/admin/account');
        $this->get('/admin/account')->assertOk();

        $this->put('/admin/account', ['current_password' => 'starting-password-1', 'password' => 'starting-password-1', 'password_confirmation' => 'starting-password-1'])->assertSessionHasErrors('password');
        $this->put('/admin/account', ['current_password' => 'starting-password-1', 'password' => 'my-own-new-password', 'password_confirmation' => 'my-own-new-password'])->assertRedirect('/admin/account');

        $this->assertFalse(User::where('email', 'new@example.com')->firstOrFail()->must_change_password);
        $this->get('/admin/contacts')->assertOk();
    }

    public function test_a_password_set_for_someone_else_is_only_a_starting_password(): void
    {
        $admin = $this->staff('admin');
        $other = $this->staff('sales');
        $body = fn (User $person, string $password) => ['name' => $person->name, 'email' => $person->email, 'role' => $person->role, 'is_active' => '1', 'password' => $password];

        $this->actingAs($admin)->put('/admin/staff/'.$other->id, $body($other, 'reset-by-the-admin-1'))->assertRedirect('/admin/staff');
        $this->assertTrue($other->fresh()->must_change_password);

        $this->actingAs($admin)->put('/admin/staff/'.$admin->id, $body($admin, 'my-own-new-password'))->assertRedirect('/admin/staff');
        $this->assertFalse($admin->fresh()->must_change_password);
    }

    public function test_staff_can_change_their_own_name(): void
    {
        $person = $this->staff('sales', ['name' => 'Administrator']);

        $this->actingAs($person)->put('/admin/account/profile', ['name' => '  Tendai   Moyo '])->assertRedirect('/admin/account');
        $this->assertSame('Tendai Moyo', $person->fresh()->name);
        $this->actingAs($person)->put('/admin/account/profile', ['name' => ''])->assertSessionHasErrors('name');
    }

    public function test_administrator_and_finance_must_set_up_two_step_login_before_anything_else(): void
    {
        config(['afroiso.require_two_factor' => true]);

        foreach (['admin', 'finance'] as $role) {
            $this->actingAs($this->staff($role))->get('/admin/contacts')->assertRedirect('/admin/two-factor');
            $this->actingAs($this->staff($role))->get('/admin/two-factor')->assertOk()->assertSee('Set up an authenticator app');
        }

        foreach (['sales', 'content', 'facilitator'] as $role) {
            $this->actingAs($this->staff($role))->get('/admin/account')->assertOk();
        }
        $this->actingAs($this->staff('sales'))->get('/admin/contacts')->assertOk();
    }

    public function test_setting_up_two_step_login_needs_a_correct_code_and_shows_recovery_codes_once(): void
    {
        $person = $this->staff('finance');
        $this->actingAs($person)->get('/admin/two-factor')->assertOk()->assertSee('<svg', false)->assertSee('class="twofa-qr"', false)->assertDontSee('<?xml', false);
        $secret = session('two_factor.pending_secret');

        $this->post('/admin/two-factor', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertFalse($person->fresh()->hasTwoFactor());

        $this->post('/admin/two-factor', ['code' => Totp::code($secret, Totp::currentStep())])->assertRedirect('/admin/two-factor');
        $person = $person->fresh();
        $this->assertTrue($person->hasTwoFactor());
        $this->assertSame($secret, $person->two_factor_secret);
        $this->assertCount(8, (array) $person->two_factor_recovery_codes);

        $page = $this->get('/admin/two-factor')->assertOk()->assertSee('Your recovery codes');
        $this->get('/admin/two-factor')->assertOk()->assertDontSee('Your recovery codes');
        $this->assertStringNotContainsString($secret, $person->getRawOriginal('two_factor_secret'));
        $this->assertNotNull($page);
    }

    public function test_a_person_with_two_step_login_needs_the_code_to_sign_in(): void
    {
        [$person, $secret] = $this->withTwoFactor();

        $this->post('/admin/login', ['email' => $person->email, 'password' => self::PASSWORD])->assertRedirect('/admin/two-factor-challenge');
        $this->assertGuest();
        $this->get('/admin/two-factor-challenge')->assertOk()->assertSee('Two-step login');
        $this->get('/admin')->assertRedirect('/admin/login');

        $this->post('/admin/two-factor-challenge', ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertSame(1, LoginEvent::where('result', 'code_failed')->count());

        $this->post('/admin/two-factor-challenge', ['code' => Totp::code($secret, Totp::currentStep())])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($person);
        $this->assertSame(1, LoginEvent::where('result', 'success')->count());
        $this->assertNotNull($person->fresh()->last_login_at);
    }

    public function test_a_used_code_cannot_be_used_again(): void
    {
        [$person, $secret] = $this->withTwoFactor();
        $code = Totp::code($secret, Totp::currentStep());

        $this->post('/admin/login', ['email' => $person->email, 'password' => self::PASSWORD]);
        $this->post('/admin/two-factor-challenge', ['code' => $code])->assertRedirect('/admin');
        $this->post('/admin/logout');

        $this->post('/admin/login', ['email' => $person->email, 'password' => self::PASSWORD]);
        $this->post('/admin/two-factor-challenge', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_recovery_code_works_once(): void
    {
        [$person, , $codes] = $this->withTwoFactor();

        $this->post('/admin/login', ['email' => $person->email, 'password' => self::PASSWORD]);
        $this->post('/admin/two-factor-challenge', ['recovery_code' => strtoupper($codes[0])])->assertRedirect('/admin');
        $this->assertCount(1, (array) $person->fresh()->two_factor_recovery_codes);
        $this->post('/admin/logout');

        $this->post('/admin/login', ['email' => $person->email, 'password' => self::PASSWORD]);
        $this->post('/admin/two-factor-challenge', ['recovery_code' => $codes[0]])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_too_many_wrong_codes_send_the_person_back_to_the_password(): void
    {
        [$person] = $this->withTwoFactor();
        $this->post('/admin/login', ['email' => $person->email, 'password' => self::PASSWORD]);

        foreach (range(1, 4) as $try) {
            $this->post('/admin/two-factor-challenge', ['code' => '111111'])->assertSessionHasErrors('code');
        }
        $this->post('/admin/two-factor-challenge', ['code' => '111111'])->assertRedirect('/admin/login');
        $this->get('/admin/two-factor-challenge')->assertRedirect('/admin/login');
    }

    public function test_the_challenge_cannot_be_reached_without_the_password_first(): void
    {
        $this->get('/admin/two-factor-challenge')->assertRedirect('/admin/login');
        $this->post('/admin/two-factor-challenge', ['code' => '123456'])->assertRedirect('/admin/login');
    }

    public function test_a_switched_off_login_cannot_finish_the_challenge(): void
    {
        [$person, $secret] = $this->withTwoFactor();
        $this->post('/admin/login', ['email' => $person->email, 'password' => self::PASSWORD]);
        $person->update(['is_active' => false]);

        $this->post('/admin/two-factor-challenge', ['code' => Totp::code($secret, Totp::currentStep())])->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_required_roles_cannot_turn_two_step_login_off_but_others_can(): void
    {
        config(['afroiso.require_two_factor' => true]);
        [$admin] = $this->withTwoFactor('admin');
        $this->actingAs($admin)->delete('/admin/two-factor', ['password' => self::PASSWORD])->assertForbidden();
        $this->assertTrue($admin->fresh()->hasTwoFactor());

        [$sales] = $this->withTwoFactor('sales');
        $this->actingAs($sales)->delete('/admin/two-factor', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->actingAs($sales)->delete('/admin/two-factor', ['password' => self::PASSWORD])->assertRedirect('/admin/two-factor');
        $this->assertFalse($sales->fresh()->hasTwoFactor());
    }

    public function test_new_recovery_codes_replace_the_old_ones(): void
    {
        [$person, , $codes] = $this->withTwoFactor();

        $this->actingAs($person)->post('/admin/two-factor/recovery-codes', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->actingAs($person)->post('/admin/two-factor/recovery-codes', ['password' => self::PASSWORD])->assertRedirect('/admin/two-factor');

        $stored = (array) $person->fresh()->two_factor_recovery_codes;
        $this->assertCount(8, $stored);
        $this->assertNotContains(AuthController::hashRecoveryCode($codes[0]), $stored);
    }

    public function test_an_administrator_can_reset_someone_elses_two_step_login(): void
    {
        $admin = $this->staff('admin');
        [$finance] = $this->withTwoFactor('finance');

        $this->actingAs($admin)->get('/admin/staff/'.$finance->id.'/edit')->assertOk()->assertSee('Reset two-step login');
        $this->actingAs($admin)->post('/admin/staff/'.$finance->id.'/reset-two-factor')->assertRedirect();
        $this->assertFalse($finance->fresh()->hasTwoFactor());

        $this->actingAs($this->staff('finance'))->post('/admin/staff/'.$finance->id.'/reset-two-factor')->assertForbidden();
    }

    public function test_the_shared_administrator_login_is_flagged_until_it_is_switched_off(): void
    {
        config(['afroiso.admin_email' => 'admin@afroisoconsultants.org']);
        $shared = $this->staff('admin', ['email' => 'admin@afroisoconsultants.org']);

        $this->actingAs($shared)->get('/admin/staff')->assertOk()->assertSee('The shared login');

        $named = $this->staff('admin', ['email' => 'jo@example.com']);
        $shared->update(['is_active' => false]);
        $this->actingAs($named)->get('/admin/staff')->assertOk()->assertDontSee('The shared login');
    }

    public function test_the_console_command_resets_two_step_login(): void
    {
        [$person] = $this->withTwoFactor();

        $this->artisan('staff:reset-two-factor', ['email' => 'nobody@example.com'])->assertFailed();
        $this->artisan('staff:reset-two-factor', ['email' => $person->email])->assertSuccessful();
        $this->assertFalse($person->fresh()->hasTwoFactor());
    }
}

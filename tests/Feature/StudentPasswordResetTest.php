<?php

namespace Tests\Feature;

use App\Mail\StudentPasswordReset;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class StudentPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->student = Student::create(['name' => 'Tendai Ncube', 'email' => 'tendai@example.com', 'password' => 'old-password-1']);
        $this->student->activate();
    }

    public function test_student_gets_a_link_and_chooses_a_new_password(): void
    {
        $this->get('/student/login')->assertOk()->assertSee('/student/forgot-password', false);
        $this->get('/student/forgot-password')->assertOk()->assertSee('Email me a link');
        $this->post('/student/forgot-password', ['email' => 'Tendai@Example.com'])->assertRedirect()->assertSessionHas('status');

        $url = null;
        Mail::assertSent(StudentPasswordReset::class, function ($mail) use (&$url) {
            $url = $mail->url;

            return $mail->hasTo('tendai@example.com');
        });
        $this->assertStringContainsString('/student/reset-password/', $url);
        $this->assertStringNotContainsString('tendai', $url);
        $token = basename(parse_url($url, PHP_URL_PATH));

        $this->get($url)->assertOk()->assertSee('Choose a new password');
        $this->post('/student/reset-password', ['token' => $token, 'email' => 'tendai@example.com', 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->post('/student/reset-password', ['token' => $token, 'email' => 'someone@example.com', 'password' => 'new-password-2', 'password_confirmation' => 'new-password-2'])->assertSessionHasErrors('email');
        $this->post('/student/reset-password', ['token' => $token, 'email' => 'tendai@example.com', 'password' => 'new-password-2', 'password_confirmation' => 'new-password-2'])
            ->assertRedirect('/student/login')->assertSessionHas('status');

        $this->post('/student/login', ['email' => 'tendai@example.com', 'password' => 'old-password-1'])->assertSessionHasErrors('email');
        $this->post('/student/login', ['email' => 'tendai@example.com', 'password' => 'new-password-2'])->assertRedirect('/student');

        // The link works once.
        $this->post('/student/reset-password', ['token' => $token, 'email' => 'tendai@example.com', 'password' => 'third-password-3', 'password_confirmation' => 'third-password-3'])->assertSessionHasErrors('email');
    }

    public function test_unknown_address_gets_the_same_answer_and_no_email(): void
    {
        $this->post('/student/forgot-password', ['email' => 'nobody@example.com'])->assertRedirect()->assertSessionHas('status');
        Mail::assertNothingSent();
    }

    public function test_only_one_link_a_minute_for_an_account(): void
    {
        $this->post('/student/forgot-password', ['email' => 'tendai@example.com']);
        $this->post('/student/forgot-password', ['email' => 'tendai@example.com'])->assertSessionHas('status');
        Mail::assertSent(StudentPasswordReset::class, 1);
    }

    public function test_wrong_or_expired_link_is_refused(): void
    {
        $this->post('/student/reset-password', ['token' => 'made-up', 'email' => 'tendai@example.com', 'password' => 'new-password-2', 'password_confirmation' => 'new-password-2'])->assertSessionHasErrors('email');

        $token = Password::broker('students')->createToken($this->student);
        $this->travel(61)->minutes();
        $this->post('/student/reset-password', ['token' => $token, 'email' => 'tendai@example.com', 'password' => 'new-password-2', 'password_confirmation' => 'new-password-2'])->assertSessionHasErrors('email');
        $this->post('/student/login', ['email' => 'tendai@example.com', 'password' => 'old-password-1'])->assertRedirect('/student');
    }
}

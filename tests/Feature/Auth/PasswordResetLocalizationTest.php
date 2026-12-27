<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_locale_is_indonesian(): void
    {
        $this->assertSame('id', app()->getLocale());
    }

    public function test_forgot_password_page_is_indonesian(): void
    {
        $response = $this->get(route('password.request'));

        $response->assertOk();
        $response->assertSee('Lupa Password');
        $response->assertSee('Kirim Tautan Reset Password');
        $response->assertSee('action="'.route('password.email').'"', false);
        $response->assertSee('name="email"', false);
        $response->assertSee('name="_token"', false);
    }

    public function test_reset_password_page_is_indonesian(): void
    {
        $response = $this->get(route('password.reset', ['token' => 'token-abc', 'email' => 'budi@example.com']));

        $response->assertOk();
        $response->assertSee('Atur Ulang Kata Sandi');
        $response->assertSee('Simpan Kata Sandi Baru');
        $response->assertSee('name="token" value="token-abc"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('name="password_confirmation"', false);
        $response->assertSee('value="budi@example.com"', false);
    }

    public function test_reset_link_status_message_is_indonesian(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status', 'Tautan atur ulang kata sandi telah kami kirimkan ke email Anda. Silakan periksa kotak masuk atau folder spam.');
    }

    public function test_unknown_email_and_validation_messages_are_indonesian(): void
    {
        $this->post(route('password.email'), ['email' => 'tidak-ada@example.com'])
            ->assertSessionHasErrors(['email' => 'Kami tidak dapat menemukan akun dengan alamat email tersebut.']);

        $this->post(route('password.email'), ['email' => ''])
            ->assertSessionHasErrors(['email' => 'Email wajib diisi.']);
    }

    public function test_reset_email_notification_content_is_indonesian(): void
    {
        $user = new User(['name' => 'Budi', 'email' => 'budi@example.com']);
        $expire = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        $mail = (new ResetPassword('token-abc'))->toMail($user);

        $this->assertSame('Atur Ulang Kata Sandi Anda', $mail->subject);
        $this->assertSame('Atur Ulang Kata Sandi', $mail->actionText);
        $this->assertContains('Anda menerima email ini karena kami menerima permintaan atur ulang kata sandi untuk akun Anda.', $mail->introLines);
        $this->assertContains("Tautan atur ulang kata sandi ini akan kedaluwarsa dalam {$expire} menit.", $mail->outroLines);
        $this->assertContains('Jika Anda tidak meminta atur ulang kata sandi, abaikan email ini dan tidak ada tindakan lain yang diperlukan.', $mail->outroLines);

        // Teks hardcoded pada view email bawaan Laravel (greeting, salutation, subcopy, footer).
        $this->assertSame('Halo!', __('Hello!'));
        $this->assertSame('Salam,', __('Regards,'));
        $this->assertSame('Seluruh hak cipta dilindungi.', __('All rights reserved.'));
        $this->assertStringStartsWith(
            'Jika Anda kesulitan mengeklik tombol "Atur Ulang Kata Sandi", salin dan tempel URL di bawah ini',
            __("If you're having trouble clicking the \":actionText\" button, copy and paste the URL below\ninto your web browser:", ['actionText' => 'Atur Ulang Kata Sandi'])
        );
    }
}

<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $userName,
        public string $otpCode,
        public int $validMinutes = 5
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kode Verifikasi OTP Login - SV Event UNS',
        );
    }

    public function content(): Content
    {
        $html = <<<HTML
        <div style="font-family: Arial, sans-serif; max-width: 480px; margin: 0 auto; padding: 24px; border: 1px solid #e5e7eb; border-radius: 8px;">
            <h2 style="color: #1e3a8a; margin-top: 0;">Verifikasi Login SV Event UNS</h2>
            <p>Halo <strong>{$this->userName}</strong>,</p>
            <p>Gunakan kode One-Time Password (OTP) berikut untuk menyelesaikan proses masuk ke akun Anda:</p>
            <div style="background: #f3f4f6; padding: 16px; text-align: center; border-radius: 6px; margin: 20px 0;">
                <span style="font-size: 28px; font-weight: bold; letter-spacing: 6px; color: #111827;">{$this->otpCode}</span>
            </div>
            <p style="color: #dc2626; font-size: 13px;">Kode ini hanya berlaku selama <strong>{$this->validMinutes} menit</strong> dan hanya dapat digunakan <strong>satu kali</strong>.</p>
            <p style="color: #6b7280; font-size: 12px;">Jika Anda tidak merasa melakukan percobaan login, segera ganti kata sandi akun Anda.</p>
        </div>
        HTML;

        return new Content(
            htmlString: $html,
        );
    }
}

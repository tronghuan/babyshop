<?php

namespace App\Mail;

use App\Models\BabyProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BabyBirthdayMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public BabyProfile $baby, public ?string $couponCode = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: '🎂 Chúc mừng sinh nhật bé ' . $this->baby->name . ' — Babyshop');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.baby-birthday');
    }
}

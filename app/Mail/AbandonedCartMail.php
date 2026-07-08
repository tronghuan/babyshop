<?php

namespace App\Mail;

use App\Models\Cart;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AbandonedCartMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Cart $cart, public string $customerName = 'bạn')
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Bạn còn sản phẩm trong giỏ hàng 🛒 — Babyshop');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.abandoned-cart');
    }
}

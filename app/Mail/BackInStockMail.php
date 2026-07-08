<?php

namespace App\Mail;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BackInStockMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Product $product, public ?ProductVariant $variant = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: '🎉 ' . $this->product->name . ' đã có hàng trở lại — Babyshop');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.back-in-stock');
    }
}

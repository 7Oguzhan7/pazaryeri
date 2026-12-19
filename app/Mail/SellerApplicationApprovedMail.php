<?php

namespace App\Mail;

use App\Models\Seller;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SellerApplicationApprovedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public Seller $seller,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "TıklaAl Satıcı Başvurunuz Onaylandı — {$this->seller->store_name}",
        );
    }

    public function content(): Content
    {
        $this->seller->loadMissing('user');

        return new Content(
            view: 'emails.seller-application-approved',
            with: [
                'seller' => $this->seller,
            ],
        );
    }
}

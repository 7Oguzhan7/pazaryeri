<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderConfirmedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public Order $order,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "TıklaAl Sipariş Onayı — #{$this->order->order_number}",
        );
    }

    public function content(): Content
    {
        $this->order->loadMissing(['user', 'subOrders.seller', 'subOrders.items']);

        return new Content(
            view: 'emails.order-confirmed',
            with: [
                'order' => $this->order,
            ],
        );
    }
}

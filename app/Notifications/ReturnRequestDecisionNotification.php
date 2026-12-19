<?php

namespace App\Notifications;

use App\Enums\ReturnStatus;
use App\Models\OrderReturn;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReturnRequestDecisionNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly OrderReturn $orderReturn,
        public readonly ReturnStatus $decision,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->orderReturn->loadMissing(['orderItem.subOrder.order', 'orderItem.subOrder.seller']);

        $item = $this->orderReturn->orderItem;
        $subOrder = $item->subOrder;
        $orderNumber = $subOrder->order->order_number;
        $sellerName = $subOrder->seller->store_name;
        $decisionLabel = $this->decision->label();

        $mail = (new MailMessage)
            ->subject("TıklaAl İade Talebi Sonucu — {$item->product_name} ({$decisionLabel})")
            ->greeting('Merhaba '.($notifiable->name ?? 'Değerli Müşterimiz').',')
            ->line("**{$sellerName}** mağazasından aldığınız **{$item->product_name}** ürünü için oluşturduğunuz iade talebi **{$decisionLabel}** olarak sonuçlandırıldı.");

        if ($this->decision === ReturnStatus::Approved) {
            $mail->line("İade tutarı: **{$this->orderReturn->refund_amount} TL**");
        }

        if ($this->orderReturn->seller_note) {
            $mail->line("Satıcı Notu: “{$this->orderReturn->seller_note}”");
        }

        return $mail
            ->action('Sipariş ve İade Detayını Gör', route('account.orders.show', ['order' => $orderNumber]))
            ->line('TıklaAl Müşteri Deneyimi Ekibi');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->orderReturn->loadMissing(['orderItem.subOrder.order', 'orderItem.subOrder.seller']);

        $item = $this->orderReturn->orderItem;
        $subOrder = $item->subOrder;
        $orderNumber = $subOrder->order->order_number;
        $sellerName = $subOrder->seller->store_name;
        $decisionLabel = $this->decision->label();

        $message = "{$sellerName} mağazası, “{$item->product_name}” ürünü için açtığınız iade talebini “{$decisionLabel}” olarak yanıtladı.";
        if ($this->orderReturn->seller_note) {
            $message .= " Not: {$this->orderReturn->seller_note}";
        }

        return [
            'kind' => 'return_decision',
            'title' => "İade Talebi {$decisionLabel}",
            'message' => $message,
            'order_number' => $orderNumber,
            'sub_order_number' => $subOrder->sub_order_number,
            'seller_name' => $sellerName,
            'product_name' => $item->product_name,
            'status' => $this->decision->value,
            'status_label' => $decisionLabel,
            'refund_amount' => (string) $this->orderReturn->refund_amount,
            'seller_note' => $this->orderReturn->seller_note,
            'action_url' => route('account.orders.show', ['order' => $orderNumber], absolute: false),
        ];
    }
}

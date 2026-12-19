<?php

namespace App\Notifications;

use App\Enums\SubOrderStatus;
use App\Models\SubOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubOrderStatusChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly SubOrder $subOrder,
        public readonly SubOrderStatus $previousStatus,
        public readonly SubOrderStatus $newStatus,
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
        $this->subOrder->loadMissing(['order', 'seller']);

        $orderNumber = $this->subOrder->order->order_number;
        $sellerName = $this->subOrder->seller->store_name;
        $newLabel = $this->newStatus->label();

        $mail = (new MailMessage)
            ->subject("TıklaAl Sipariş Durumu Güncellendi — #{$this->subOrder->sub_order_number} ({$newLabel})")
            ->greeting('Merhaba '.($notifiable->name ?? 'Değerli Müşterimiz').',')
            ->line("**{$sellerName}** mağazasından verdiğiniz **#{$this->subOrder->sub_order_number}** numaralı alt siparişinizin durumu **{$newLabel}** olarak güncellendi.");

        if ($this->newStatus === SubOrderStatus::Shipped && $this->subOrder->tracking_number) {
            $cargo = $this->subOrder->cargo_company ?: 'Kargo Firması';
            $mail->line("🚚 **Kargo Bilgisi:** {$cargo} — Takip No: **{$this->subOrder->tracking_number}**");
        }

        if ($this->newStatus === SubOrderStatus::Delivered) {
            $mail->line('Ürününüzden memnun kaldıysanız ürün sayfasından değerlendirme ve puan bırakabilir veya 14 gün içinde kolay iade talebi oluşturabilirsiniz.');
        }

        return $mail
            ->action('Sipariş Detayını Görüntüle', route('account.orders.show', ['order' => $orderNumber]))
            ->line('TıklaAl’ı tercih ettiğiniz için teşekkür ederiz.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->subOrder->loadMissing(['order', 'seller']);

        $orderNumber = $this->subOrder->order->order_number;
        $sellerName = $this->subOrder->seller->store_name;
        $newLabel = $this->newStatus->label();

        $message = "{$sellerName} mağazasına ait #{$this->subOrder->sub_order_number} paketinizin durumu “{$newLabel}” olarak güncellendi.";

        if ($this->newStatus === SubOrderStatus::Shipped && $this->subOrder->tracking_number) {
            $cargo = $this->subOrder->cargo_company ?: 'Kargo';
            $message .= " ({$cargo} Takip No: {$this->subOrder->tracking_number})";
        }

        return [
            'kind' => 'sub_order_status',
            'title' => "Sipariş Durumu: {$newLabel}",
            'message' => $message,
            'order_number' => $orderNumber,
            'sub_order_number' => $this->subOrder->sub_order_number,
            'seller_name' => $sellerName,
            'previous_status' => $this->previousStatus->value,
            'status' => $this->newStatus->value,
            'status_label' => $newLabel,
            'cargo_company' => $this->subOrder->cargo_company,
            'tracking_number' => $this->subOrder->tracking_number,
            'action_url' => route('account.orders.show', ['order' => $orderNumber], absolute: false),
        ];
    }
}

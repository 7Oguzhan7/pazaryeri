<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FavoriteProductPriceDroppedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Product $product,
        public readonly string $oldPrice,
        public readonly string $newPrice,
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
        $url = route('products.show', $this->product->slug);

        return (new MailMessage)
            ->subject("Fiyat Düştü! {$this->product->name}")
            ->greeting("Merhaba {$notifiable->name},")
            ->line("Favorilerinize eklediğiniz \"{$this->product->name}\" ürününün fiyatı düştü!")
            ->line("Eski fiyat: {$this->oldPrice} TL → Yeni fiyat: {$this->newPrice} TL")
            ->action('Ürünü Hemen İncele', $url)
            ->line('Stoklar tükenmeden avantajlı fiyattan yararlanabilirsiniz.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'price_drop',
            'title' => 'Favori Ürününüzde Fiyat Düştü!',
            'message' => "\"{$this->product->name}\" ürünü {$this->oldPrice} TL yerine artık {$this->newPrice} TL.",
            'product_id' => $this->product->id,
            'product_slug' => $this->product->slug,
            'old_price' => $this->oldPrice,
            'new_price' => $this->newPrice,
            'url' => route('products.show', $this->product->slug),
        ];
    }
}

<?php

namespace App\Enums;

enum SubOrderStatus: string
{
    case PendingApproval = 'onay_bekliyor';
    case Preparing = 'hazirlaniyor';
    case Shipped = 'kargoya_verildi';
    case Delivered = 'teslim_edildi';
    case Cancelled = 'iptal';
    case Returned = 'iade';

    public function label(): string
    {
        return match ($this) {
            self::PendingApproval => 'Onay Bekliyor',
            self::Preparing => 'Hazırlanıyor',
            self::Shipped => 'Kargoya Verildi',
            self::Delivered => 'Teslim Edildi',
            self::Cancelled => 'İptal Edildi',
            self::Returned => 'İade Edildi',
        };
    }

    /**
     * Allowed state transitions for the sub-order lifecycle state machine.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PendingApproval => [self::Preparing, self::Cancelled],
            self::Preparing => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered],
            self::Delivered => [self::Returned],
            self::Cancelled, self::Returned => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * Transitions a seller can directly trigger from the seller order management screen
     * (Returned is triggered only via approving a customer return request).
     *
     * @return list<array{value: string, label: string, requiresCargo: bool}>
     */
    public function sellerActionOptions(): array
    {
        $options = [];

        foreach ($this->allowedTransitions() as $next) {
            if ($next === self::Returned) {
                continue;
            }

            $options[] = [
                'value' => $next->value,
                'label' => $next->label(),
                'requiresCargo' => $next === self::Shipped,
            ];
        }

        return $options;
    }
}

<?php

namespace Tests\Unit;

use App\Enums\ReturnStatus;
use App\Enums\SubOrderStatus;
use PHPUnit\Framework\TestCase;

class SubOrderStatusTest extends TestCase
{
    public function test_valid_sub_order_status_transitions_are_allowed(): void
    {
        $this->assertTrue(SubOrderStatus::PendingApproval->canTransitionTo(SubOrderStatus::Preparing));
        $this->assertTrue(SubOrderStatus::PendingApproval->canTransitionTo(SubOrderStatus::Cancelled));

        $this->assertTrue(SubOrderStatus::Preparing->canTransitionTo(SubOrderStatus::Shipped));
        $this->assertTrue(SubOrderStatus::Preparing->canTransitionTo(SubOrderStatus::Cancelled));

        $this->assertTrue(SubOrderStatus::Shipped->canTransitionTo(SubOrderStatus::Delivered));
        $this->assertTrue(SubOrderStatus::Delivered->canTransitionTo(SubOrderStatus::Returned));
    }

    public function test_invalid_sub_order_status_transitions_are_blocked(): void
    {
        // PDF'deki açık örnek: Teslim edildi -> Hazırlanıyor engellenir
        $this->assertFalse(SubOrderStatus::Delivered->canTransitionTo(SubOrderStatus::Preparing));
        $this->assertFalse(SubOrderStatus::Delivered->canTransitionTo(SubOrderStatus::PendingApproval));
        $this->assertFalse(SubOrderStatus::Delivered->canTransitionTo(SubOrderStatus::Shipped));
        $this->assertFalse(SubOrderStatus::Delivered->canTransitionTo(SubOrderStatus::Cancelled));

        // Adım atlama ve geriye dönüş engelleri
        $this->assertFalse(SubOrderStatus::PendingApproval->canTransitionTo(SubOrderStatus::Shipped));
        $this->assertFalse(SubOrderStatus::PendingApproval->canTransitionTo(SubOrderStatus::Delivered));
        $this->assertFalse(SubOrderStatus::Shipped->canTransitionTo(SubOrderStatus::Preparing));
        $this->assertFalse(SubOrderStatus::Shipped->canTransitionTo(SubOrderStatus::Cancelled));

        // Sonlandırılmış durumlardan çıkış engeli
        $this->assertFalse(SubOrderStatus::Cancelled->canTransitionTo(SubOrderStatus::Preparing));
        $this->assertFalse(SubOrderStatus::Returned->canTransitionTo(SubOrderStatus::Preparing));
    }

    public function test_return_status_transitions_are_strictly_controlled(): void
    {
        $this->assertTrue(ReturnStatus::Requested->canTransitionTo(ReturnStatus::Approved));
        $this->assertTrue(ReturnStatus::Requested->canTransitionTo(ReturnStatus::Rejected));
        $this->assertTrue(ReturnStatus::Approved->canTransitionTo(ReturnStatus::Completed));

        $this->assertFalse(ReturnStatus::Approved->canTransitionTo(ReturnStatus::Rejected));
        $this->assertFalse(ReturnStatus::Rejected->canTransitionTo(ReturnStatus::Approved));
        $this->assertFalse(ReturnStatus::Completed->canTransitionTo(ReturnStatus::Requested));
    }
}

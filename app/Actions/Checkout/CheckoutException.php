<?php

namespace App\Actions\Checkout;

use RuntimeException;

class CheckoutException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $reasonCode = 'checkout_error',
    ) {
        parent::__construct($message);
    }
}

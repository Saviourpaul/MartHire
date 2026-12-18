<?php

namespace App\Services\Billing;

use RuntimeException;

/** A Polar API call that failed; `status` is the HTTP status Polar returned. */
class PolarRequestFailed extends RuntimeException
{
    public function __construct(string $message, public readonly int $status, public readonly ?string $detail = null)
    {
        parent::__construct($message);
    }

    /** 402: the card was declined or the bank wants the customer to verify the charge. */
    public function isPaymentProblem(): bool
    {
        return $this->status === 402;
    }
}

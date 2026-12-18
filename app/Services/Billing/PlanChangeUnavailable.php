<?php

namespace App\Services\Billing;

use RuntimeException;

/** A plan change that cannot be made; the message is safe to show to the customer. */
class PlanChangeUnavailable extends RuntimeException {}

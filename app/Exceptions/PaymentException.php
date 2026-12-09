<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * A payment rule refused the action (over the balance, cancelled booking, ...).
 */
class PaymentException extends BusinessRuleException {}

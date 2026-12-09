<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A business rule refused an action. The message is plain English and safe to show to staff.
 */
class BusinessRuleException extends RuntimeException {}

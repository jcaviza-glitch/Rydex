<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * A maintenance rule refused the action (bike on rent, pick-up today, already closed, ...).
 */
class MaintenanceException extends BusinessRuleException {}

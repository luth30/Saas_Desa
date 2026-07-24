<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised by ReportService::updateStatus() when an attempted status
 * transition is not permitted by the Report state machine.
 *
 * Allowed transitions:
 *   - pending      -> in_progress
 *   - pending      -> rejected
 *   - in_progress  -> resolved
 *   - in_progress  -> rejected
 *   - rejected     -> pending
 *   - resolved     -> (terminal)
 */
class InvalidStatusTransitionException extends RuntimeException
{
    public static function forTransition(string $from, string $to): self
    {
        return new self("Cannot transition report status from '{$from}' to '{$to}'.");
    }
}

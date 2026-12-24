<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FrontendUsers\Tests\Fixtures;

use Illuminate\Support\Facades\Log;

/**
 * A class that writes a log line, which `tests/Unit/ArchitectureTest.php` forbids
 * in `src/`.
 *
 * It exists so the rule's control has a known violation to see, and is never
 * loaded by the add-on.
 */
final class LogViolation
{
    /**
     * Log a value, which the architecture rule must be able to see.
     */
    public function write(string $value): void
    {
        Log::info($value);
    }
}

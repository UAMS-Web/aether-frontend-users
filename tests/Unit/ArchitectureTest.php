<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Log;
use Psr\Log\LoggerInterface;
use UAMSWeb\Aether\FrontendUsers\Registration\ReportUnsafeMemberDefaults;
use UAMSWeb\Aether\FrontendUsers\Registration\StripUnsafeMemberRoles;
use UAMSWeb\Aether\FrontendUsers\Tests\Fixtures\ArchViolation;
use UAMSWeb\Aether\FrontendUsers\Tests\Fixtures\LogViolation;

/**
 * The add-on's code ships no debugging or process-ending call, and writes no
 * log line outside the registration report.
 *
 * `arch()` is static and reads direct references only: a class name built in a
 * string or reached by dynamic dispatch is not seen, and a passing rule says
 * nothing about behavior. A rule to keep `src/` out of the host site's `App\`
 * namespace is not here: the matcher did not report a reference to a class in
 * that namespace in this package, so such a rule could not fail.
 *
 * @command  vendor/bin/pest tests/Unit/ArchitectureTest.php
 */
arch('the add-on ships no debugging or process-ending call')
    ->expect('UAMSWeb\Aether\FrontendUsers')
    ->not->toUse(['dd', 'dump', 'var_dump', 'print_r', 'ray', 'die', 'exit', 'eval'])
    ->ignoring('UAMSWeb\Aether\FrontendUsers\Tests');

// Control for the call rule: the matcher sees a debugging call where one is made
arch('the call check sees a debugging call where one is made')
    ->expect(ArchViolation::class)
    ->toUse('var_dump');

// The add-on handles reset tokens and passwords, so it writes no log line outside the
// two registration classes, which log role and group handles only (asserted in
// RegistrationRoleGuardTest): a line the rest never writes cannot carry either value
arch('the add-on writes no log line outside the registration report')
    ->expect('UAMSWeb\Aether\FrontendUsers')
    ->not->toUse([Log::class, LoggerInterface::class, 'logger', 'info'])
    ->ignoring([
        'UAMSWeb\Aether\FrontendUsers\Tests',
        StripUnsafeMemberRoles::class,
        ReportUnsafeMemberDefaults::class,
    ]);

// The registration classes log through the injected logger, never the facade or helpers
arch('the registration report logs only through the injected logger')
    ->expect([StripUnsafeMemberRoles::class, ReportUnsafeMemberDefaults::class])
    ->not->toUse([Log::class, 'logger', 'info']);

// Control for the log rule: the matcher sees the Log facade where it is used
arch('the log check sees the Log facade where it is used')
    ->expect(LogViolation::class)
    ->toUse(Log::class);

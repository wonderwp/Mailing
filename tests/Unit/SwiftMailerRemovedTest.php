<?php

declare(strict_types=1);

namespace WonderWp\Component\Mailing\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * D5 / MAIL-007: SwiftMailerMailer could never send an email (its setters never
 * filled the SwiftMailer message's required fields) and depended on an
 * abandoned, undeclared library with a known CVE in its default transport.
 * No real caller was found in the sandbox or in the Wonderful projects.
 */
class SwiftMailerRemovedTest extends TestCase
{
    public function testSwiftMailerMailerClassNoLongerExists(): void
    {
        $this->assertFalse(class_exists('WonderWp\Component\Mailing\Gateways\SwiftMailerMailer', false));
        $this->assertFalse(is_file(dirname(__DIR__, 2) . '/src/Gateways/SwiftMailerMailer.php'));
    }
}

<?php

declare(strict_types=1);

namespace WonderWp\Component\Mailing\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\Mailing\Gateways\FakeMailer;

/**
 * MAIL-001: setBcc()/addBccs() used to add their addresses as visible Cc
 * copies instead of hidden Bcc ones.
 */
class AbstractMailerRecipientsTest extends TestCase
{
    public function testSetBccKeepsAddressesHidden(): void
    {
        $mailer = new FakeMailer();

        $mailer->setBcc(['a@example.com', ['b@example.com', 'B']]);

        $this->assertSame(['a@example.com', 'b@example.com'], array_keys($mailer->getBcc()));
        $this->assertSame([], $mailer->getCc());
    }

    public function testAddBccsKeepsAddressesHidden(): void
    {
        $mailer = new FakeMailer();

        $mailer->addBccs(['a@example.com', ['b@example.com', 'B']]);

        $this->assertSame(['a@example.com', 'b@example.com'], array_keys($mailer->getBcc()));
        $this->assertSame([], $mailer->getCc());
    }
}

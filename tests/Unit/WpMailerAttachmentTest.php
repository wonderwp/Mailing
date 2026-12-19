<?php

declare(strict_types=1);

namespace WonderWp\Component\Mailing\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\Mailing\WpMailer;

/**
 * D4: addAttachment() used to be a no-op in every mailer, so an email left
 * without its attachment and no error. wp_mail()'s 5th argument accepts a
 * path list, or a path keyed by a custom filename.
 */
class WpMailerAttachmentTest extends TestCase
{
    protected function setUp(): void
    {
        wwp_test_reset_wordpress_stubs();
    }

    public function testAttachmentPathIsPassedToWpMail(): void
    {
        $mailer = new WpMailer();
        $mailer->addTo('team@example.com')->setSubject('s')->setBody('b');
        $mailer->addAttachment('/tmp/invoice.pdf');

        $mailer->send();

        $this->assertSame(['/tmp/invoice.pdf'], $GLOBALS['wwp_test_wp_mail_calls'][0]['attachments']);
    }

    public function testCustomFilenameIsUsedAsTheArrayKey(): void
    {
        $mailer = new WpMailer();
        $mailer->addTo('team@example.com')->setSubject('s')->setBody('b');
        $mailer->addAttachment('/tmp/a1b2c3.pdf', 'invoice.pdf');

        $mailer->send();

        $this->assertSame(
            ['invoice.pdf' => '/tmp/a1b2c3.pdf'],
            $GLOBALS['wwp_test_wp_mail_calls'][0]['attachments']
        );
    }

    public function testResetClearsAttachments(): void
    {
        $mailer = new WpMailer();
        $mailer->addAttachment('/tmp/invoice.pdf');

        $mailer->reset();
        $mailer->addTo('team@example.com')->setSubject('s')->setBody('b');
        $mailer->send();

        $this->assertSame([], $GLOBALS['wwp_test_wp_mail_calls'][0]['attachments']);
    }
}

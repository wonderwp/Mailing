<?php

declare(strict_types=1);

namespace WonderWp\Component\Mailing\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\Mailing\WpMailer;

/**
 * D2 + MAIL-003 + MAIL-004 + D3: display names are left to WordPress/PHPMailer
 * to encode, headers are recomputed from the current state on every call
 * instead of being accumulated, and the HTML format is either declared
 * (setIsHtml()) or guessed only from the very start of the body.
 */
class WpMailerTest extends TestCase
{
    protected function setUp(): void
    {
        wwp_test_reset_wordpress_stubs();
    }

    // --- D2: display names and body are no longer mangled ---

    public function testDisplayNameIsNotHtmlEscapedOrPreEncoded(): void
    {
        $mailer = new WpMailer();
        $mailer->setFrom('sender@example.com', "O'Brien & Co");

        $headers = $mailer->prepareHeaders();

        $this->assertStringContainsString("From: O'Brien & Co <sender@example.com>", $headers);
        $this->assertStringNotContainsString('&amp;', $headers);
        $this->assertStringNotContainsString('&#039;', $headers);
        $this->assertStringNotContainsString('=?UTF-8?B?', $headers);
    }

    public function testNameWithCommaIsQuotedSoItIsNotReadAsTwoAddresses(): void
    {
        $mailer = new WpMailer();
        $mailer->addCc('cc@example.com', 'Smith, John');

        $headers = $mailer->prepareHeaders();

        $this->assertStringContainsString('Cc: "Smith, John" <cc@example.com>', $headers);
    }

    public function testBodyDoesNotDoubleLeadingDots(): void
    {
        $mailer = new WpMailer();
        $mailer->setBody("line one\n.5 km to go");

        $this->assertSame("line one\n.5 km to go", $mailer->getBody());
    }

    public function testHtmlContentTypeUsesUpperCaseUtf8CharsetAndNoDuplicateMimeVersion(): void
    {
        $mailer = new WpMailer();
        $mailer->setBody('<html><body>Hi</body></html>');

        $headers = $mailer->prepareHeaders();

        $this->assertStringContainsString('Content-Type: text/html; charset=UTF-8', $headers);
        $this->assertStringNotContainsString('charset=utf8', $headers);
        $this->assertSame(0, substr_count($headers, 'Mime-Version'));
    }

    // --- MAIL-003: HTML is declared, or guessed only at the very start of the body ---

    public function testTagInTheMiddleOfTheBodyIsNotTreatedAsHtml(): void
    {
        $mailer = new WpMailer();
        $mailer->setBody("Message: <body><a href='https://evil.example'>x</a>");

        $this->assertStringNotContainsString('text/html', $mailer->prepareHeaders());
    }

    public function testBodyStartingWithDoctypeIsTreatedAsHtml(): void
    {
        $mailer = new WpMailer();
        $mailer->setBody("  <!DOCTYPE html><html><body>Hi</body></html>");

        $this->assertStringContainsString('Content-Type: text/html; charset=UTF-8', $mailer->prepareHeaders());
    }

    public function testSetIsHtmlTrueForcesHtmlEvenForAPlainBody(): void
    {
        $mailer = new WpMailer();
        $mailer->setBody('plain')->setIsHtml(true);

        $this->assertStringContainsString('text/html', $mailer->prepareHeaders());
    }

    public function testSetIsHtmlFalseForcesPlainTextEvenForAnHtmlBody(): void
    {
        $mailer = new WpMailer();
        $mailer->setBody('<html><body>x</body></html>')->setIsHtml(false);

        $this->assertStringNotContainsString('text/html', $mailer->prepareHeaders());
    }

    // --- D3 / MAIL-004: setReplyTo() chains, getFrom()/getReplyTo() reflect what was set ---

    public function testSetReplyToReturnsTheMailerSoItCanBeChained(): void
    {
        $mailer = new WpMailer();

        $returned = $mailer->setReplyTo('help@example.com', 'Help desk');

        $this->assertSame($mailer, $returned);
        $this->assertSame(['help@example.com', 'Help desk'], $mailer->getReplyTo());
    }

    public function testGetFromReflectsSetFrom(): void
    {
        $mailer = new WpMailer();
        $mailer->setFrom('from@example.com', 'From Name');

        $this->assertSame(['from@example.com', 'From Name'], $mailer->getFrom());
    }

    // --- MAIL-004: headers are recomputed from scratch on every call ---

    public function testPrepareHeadersDoesNotAccumulateOnRepeatedCalls(): void
    {
        $mailer = new WpMailer();
        $mailer->addCc('cc@example.com');

        $first  = $mailer->prepareHeaders();
        $second = $mailer->prepareHeaders();

        $this->assertSame($first, $second);
        $this->assertSame(1, substr_count($first, 'Cc:'));
    }

    public function testReusedMailerDoesNotCarryTheFirstEmailHtmlFormatToTheSecond(): void
    {
        $mailer = new WpMailer();
        $mailer->setBody('<html><body>x</body></html>');
        $this->assertStringContainsString('text/html', $mailer->prepareHeaders());

        $mailer->setBody('plain text');
        $this->assertStringNotContainsString('text/html', $mailer->prepareHeaders());
    }

    public function testResetClearsReplyToAltBodyAndIsHtml(): void
    {
        $mailer = new WpMailer();
        $mailer->setReplyTo('r@example.com')->setAltBody('alt')->setIsHtml(true);

        $mailer->reset();

        $this->assertSame([], $mailer->getReplyTo());
        $this->assertNull($mailer->getAltBody());
        $this->assertStringNotContainsString('text/html', $mailer->prepareHeaders());
    }

    // --- bug (h): the wp_mail_failed listener must not leak past a failed send ---

    public function testErrorListenerIsRemovedEvenWhenSendingThrows(): void
    {
        $mailer = new WpMailer();
        $mailer->addTo('team@example.com')->setSubject('s')->setBody('b');

        $GLOBALS['wwp_test_wp_mail_throw'] = true;
        $result = $mailer->send();
        unset($GLOBALS['wwp_test_wp_mail_throw']);

        $this->assertSame(500, $result->getCode());
        $this->assertFalse(has_action('wp_mail_failed'));
    }

    // --- D3: the alternative text body is really sent to PHPMailer ---

    public function testAltBodyIsSentToPhpMailer(): void
    {
        $mailer = new WpMailer();
        $mailer->addTo('team@example.com')->setSubject('s')
            ->setBody('<html><body>Hi</body></html>')
            ->setAltBody('Hi (plain)');

        $mailer->send();

        $this->assertSame('Hi (plain)', $GLOBALS['wwp_test_last_phpmailer']->AltBody);
        $this->assertFalse(has_action('phpmailer_init'));
    }

    public function testNoAltBodyRegistersNoPhpMailerHook(): void
    {
        $mailer = new WpMailer();
        $mailer->addTo('team@example.com')->setSubject('s')->setBody('plain');

        $mailer->send();

        $this->assertSame('', $GLOBALS['wwp_test_last_phpmailer']->AltBody);
    }
}

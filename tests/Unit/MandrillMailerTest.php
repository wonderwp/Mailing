<?php

declare(strict_types=1);

namespace WonderWp\Component\Mailing\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\Mailing\Gateways\MandrillMailer;
use WonderWp\Component\Mailing\MailerInterface;

class MandrillMailerTest extends TestCase
{
    protected function fillMailer(MailerInterface $mailer): MailerInterface
    {
        $mailer->setBody('test message');
        $mailer->setSubject('test subject');
        $mailer->addTo('recipient@test.com', 'Recipient Name');
        $mailer->setFrom('sender@test.com', 'Sender Name');

        return $mailer;
    }

    public function testComputePayLoadShouldComputePayloadCorrectly(): void
    {
        $apiKey = 'fakemandrillapikey';
        $mailer = new MandrillMailer($apiKey);
        $this->fillMailer($mailer);
        $opts = [];

        $payload = $mailer->computeJsonPayload($opts);

        $this->assertArrayHasKey('message', $payload);
        // Plain text body (no leading HTML tag, no setIsHtml(true)): goes to "text", not "html".
        $this->assertNull($payload['message']['html']);
        $this->assertEquals($mailer->getBody(), $payload['message']['text']);
        $this->assertEquals($mailer->getSubject(), $payload['message']['subject']);
        $this->assertEquals($mailer->getFrom()[0], $payload['message']['from_email']);
        $this->assertEquals($mailer->getFrom()[1], $payload['message']['from_name']);
        $to = $mailer->getTo();
        $this->assertEquals(reset($to)[0], $payload['message']['to'][0]['email']);
    }

    public function testCorrectEncodingRecursiveShouldCorrectEncoding(): void
    {
        $mailer = new MandrillMailer('fakemandrillapikey');
        $mailer->setFrom('testmail@test.com', iconv('UTF-8', 'ISO-8859-1', 'Tést name'));

        $opts = [];
        $payload = $mailer->computeJsonPayload($opts);

        self::callMethod($mailer, 'correctEncodingRecursive', [&$payload]);
        $wrongEncoding = mb_detect_encoding($mailer->getFrom()[1], 'UTF-8', true);
        $rightEncoding = mb_detect_encoding($payload['message']['from_name'], 'UTF-8', true);
        $this->assertNotEquals($wrongEncoding, $rightEncoding);
    }

    // --- MAIL-005: the Mandrill API key must not leak through the payload or a debug dump ---

    public function testPayloadDoesNotCarryApiKey(): void
    {
        $mailer = new MandrillMailer('md-secret-key');
        $this->fillMailer($mailer);

        $payload = $mailer->computeJsonPayload([]);

        // Mandrill::call() adds the key itself at the real HTTP call: this public payload never has it.
        $this->assertArrayNotHasKey('key', $payload);
    }

    public function testDebugOutputHidesApiKey(): void
    {
        $mailer = new MandrillMailer('md-secret-key');

        $dump = print_r($mailer, true);

        $this->assertStringNotContainsString('md-secret-key', $dump);
    }

    // --- MAIL-003: the body format is declared or guessed only at the start of the body ---

    public function testTemplateIsOnlyDetectedAtTheStartOfTheBody(): void
    {
        $mailer = new MandrillMailer('fakemandrillapikey');
        $this->fillMailer($mailer);
        $mailer->setBody('<p>Voir template::x</p>');

        $payload = $mailer->computeJsonPayload([]);

        $this->assertArrayNotHasKey('template_name', $payload);
        $this->assertStringContainsString('template::x', $payload['message']['text'] ?? $payload['message']['html']);
    }

    public function testTemplateAtStartOfBodySelectsTheTemplate(): void
    {
        $mailer = new MandrillMailer('fakemandrillapikey');
        $this->fillMailer($mailer);
        $mailer->setBody('template::welcome');

        $payload = $mailer->computeJsonPayload([]);

        $this->assertSame('welcome', $payload['template_name']);
    }

    public function testHtmlBodyFillsHtmlNotText(): void
    {
        $mailer = new MandrillMailer('fakemandrillapikey');
        $this->fillMailer($mailer);
        $mailer->setBody('<!doctype html><html><body>Hi</body></html>')->setAltBody('Hi (plain)');

        $payload = $mailer->computeJsonPayload([]);

        $this->assertSame('<!doctype html><html><body>Hi</body></html>', $payload['message']['html']);
        $this->assertSame('Hi (plain)', $payload['message']['text']);
    }

    // --- MAIL-007: copies are actually sent, the reply-to name is kept ---

    public function testCopiesAreSent(): void
    {
        $mailer = new MandrillMailer('fakemandrillapikey');
        $this->fillMailer($mailer);
        $mailer->addCc('cc@example.com', 'Cc Name');
        $mailer->addBcc('bcc@example.com');

        $payload = $mailer->computeJsonPayload([]);

        $types = array_column($payload['message']['to'], 'type', 'email');
        $this->assertSame('cc', $types['cc@example.com']);
        $this->assertSame('bcc', $types['bcc@example.com']);
    }

    public function testReplyToKeepsTheName(): void
    {
        $mailer = new MandrillMailer('fakemandrillapikey');
        $this->fillMailer($mailer);
        $mailer->setReplyTo('help@example.com', 'Help desk');

        $payload = $mailer->computeJsonPayload([]);

        $this->assertStringContainsString('Help desk', $payload['message']['headers']['Reply-To']);
        $this->assertStringContainsString('help@example.com', $payload['message']['headers']['Reply-To']);
    }

    // --- MAIL-008: tracking is off by default, query strings are stripped ---

    public function testTrackingIsOffByDefault(): void
    {
        $mailer = new MandrillMailer('fakemandrillapikey');
        $this->fillMailer($mailer);

        $payload = $mailer->computeJsonPayload([]);

        $this->assertFalse($payload['message']['track_opens']);
        $this->assertFalse($payload['message']['track_clicks']);
        $this->assertTrue($payload['message']['url_strip_qs']);
    }

    public function testTrackingCanBeReEnabledPerEmail(): void
    {
        $mailer = new MandrillMailer('fakemandrillapikey');
        $this->fillMailer($mailer);

        $payload = $mailer->computeJsonPayload(['message' => ['track_clicks' => true]]);

        $this->assertTrue($payload['message']['track_clicks']);
    }

    public static function callMethod(object $obj, string $name, array $args): mixed
    {
        $class = new \ReflectionClass($obj);
        $method = $class->getMethod($name);

        return $method->invokeArgs($obj, $args);
    }
}

<?php

declare(strict_types=1);

namespace WonderWp\Component\Mailing\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\Mailing\Exception\MailerDeliveryException;
use WonderWp\Component\Mailing\Gateways\FakeMailer;
use WonderWp\Component\Mailing\Result\EmailResult;

/**
 * MAIL-002 / D6: send() returns a result that a project can be tempted to
 * answer an Ajax/REST request with. Serialized as-is, it used to carry the
 * raw provider response and the full failed email (recipients, subject,
 * body) in its error details.
 */
class EmailResultTest extends TestCase
{
    public function testJsonContainsOnlyCodeDataAndMsgKey(): void
    {
        $error = new MailerDeliveryException('m', 500, null, [
            (object)['error_data' => ['to' => 'secret@client.example']],
        ]);
        $result = new EmailResult(500, '', ['res' => [['email' => 'secret@client.example']]], [], $error, new FakeMailer());

        $json = json_encode($result);

        $this->assertSame(['code', 'data', 'msgKey'], array_keys(json_decode($json, true)));
        $this->assertStringNotContainsString('secret@client.example', $json);
    }

    public function testExceptionJsonKeepsOnlyScalarDetails(): void
    {
        $exception = new MailerDeliveryException('m', 500, null, [
            (object)['to' => 'x@client.example'],
            'detail',
        ]);

        $json = json_encode($exception);

        $this->assertSame(['detail'], json_decode($json, true)['details']);
        $this->assertStringNotContainsString('client.example', $json);
    }
}

<?php

declare(strict_types=1);

namespace UseZend\Tests;

use UseZend\ZendException;

final class ResourcesTest extends TestCase
{
    public function testMessagesSendSnakeCasesBodyButNotTemplateParams(): void
    {
        $this->http->respond(201, ['id' => 'm1', 'status' => 'queued', 'estimated_cost' => 0.03]);

        $result = $this->zend->messages->send([
            'to' => '+233201234567',
            'templateId' => 'welcome',
            'templateParams' => ['firstName' => 'Ama', 'order_no' => 7],
            'preferredChannels' => ['whatsapp', 'sms'],
            'fallbackEnabled' => true,
            'senderId' => 'MyBrand',
        ]);

        self::assertSame(['id' => 'm1', 'status' => 'queued', 'estimatedCost' => 0.03], $result);
        self::assertSame('POST', $this->http->last()['method']);
        self::assertSame('https://api.test/messages', $this->http->last()['url']);
        self::assertSame('application/json', $this->http->last()['headers']['Content-Type']);
        self::assertSame([
            'to' => '+233201234567',
            'template_id' => 'welcome',
            'template_params' => ['firstName' => 'Ama', 'order_no' => 7],
            'preferred_channels' => ['whatsapp', 'sms'],
            'fallback_enabled' => true,
            'sender_id' => 'MyBrand',
        ], $this->http->lastJson());
    }

    public function testEmptyTemplateParamsEncodeAsObject(): void
    {
        $this->zend->messages->send(['to' => '+233201234567', 'templateId' => 't', 'templateParams' => []]);

        self::assertStringContainsString('"template_params":{}', (string) $this->http->last()['body']);
    }

    public function testMessagesSendBulk(): void
    {
        $this->zend->messages->sendBulk([
            'messages' => [
                ['to' => '+233201234567', 'body' => 'Hi', 'templateParams' => ['codeValue' => '1']],
            ],
            'webhookUrl' => 'https://x.test/hook',
        ]);

        self::assertSame('https://api.test/messages/bulk', $this->http->last()['url']);
        self::assertSame([
            'messages' => [['to' => '+233201234567', 'body' => 'Hi', 'template_params' => ['codeValue' => '1']]],
            'webhook_url' => 'https://x.test/hook',
        ], $this->http->lastJson());
    }

    public function testMessagesGetListCancelRetry(): void
    {
        $this->zend->messages->get('a/b');
        self::assertSame(['GET', 'https://api.test/messages/a%2Fb'], [$this->http->last()['method'], $this->http->last()['url']]);
        self::assertNull($this->http->last()['body']);

        $this->zend->messages->list(['limit' => 10, 'offset' => 20]);
        self::assertSame('https://api.test/messages?limit=10&offset=20', $this->http->last()['url']);

        $this->zend->messages->list();
        self::assertSame('https://api.test/messages', $this->http->last()['url']);

        $this->zend->messages->cancel('m1');
        self::assertSame(['PUT', 'https://api.test/messages/m1/cancel'], [$this->http->last()['method'], $this->http->last()['url']]);

        $this->zend->messages->retry('m1');
        self::assertSame(['PUT', 'https://api.test/messages/m1/retry'], [$this->http->last()['method'], $this->http->last()['url']]);
    }

    public function testEmailsSendEncodesAttachmentContentAndPath(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'zend');
        file_put_contents($file, "%PDF-from-disk");

        try {
            $this->zend->emails->send([
                'from' => 'you@example.com',
                'to' => 'user@example.com',
                'subject' => 'Invoice',
                'html' => '<p>Hi</p>',
                'attachments' => [
                    ['filename' => 'a.pdf', 'content' => "\x00binary\xff", 'contentType' => 'application/pdf'],
                    ['filename' => 'b.pdf', 'path' => $file],
                ],
            ]);
        } finally {
            unlink($file);
        }

        self::assertSame('https://api.test/email/send', $this->http->last()['url']);
        self::assertSame([
            ['filename' => 'a.pdf', 'content' => base64_encode("\x00binary\xff"), 'content_type' => 'application/pdf'],
            ['filename' => 'b.pdf', 'content' => base64_encode('%PDF-from-disk')],
        ], $this->http->lastJson()['attachments']);
    }

    public function testEmailsSendCcAndBcc(): void
    {
        $this->http->respond(201, ['id' => 'e1', 'cc' => ['c@y.test', 'd@y.test'], 'bcc' => ['e@y.test']]);

        $email = $this->zend->emails->send([
            'from' => 'a@x.test',
            'to' => 'b@y.test',
            'cc' => ['c@y.test', 'd@y.test'],
            'bcc' => 'e@y.test',
            'subject' => 's',
            'html' => 'h',
        ]);

        self::assertSame(['c@y.test', 'd@y.test'], $this->http->lastJson()['cc']);
        self::assertSame('e@y.test', $this->http->lastJson()['bcc']);
        self::assertSame(['c@y.test', 'd@y.test'], $email['cc']);
    }

    public function testEmailAttachmentWithoutContentFails(): void
    {
        $this->expectException(ZendException::class);
        $this->zend->emails->send(['from' => 'a@x.test', 'to' => 'b@x.test', 'subject' => 's', 'html' => 'h', 'attachments' => [['filename' => 'x']]]);
    }

    public function testEmailsGetAndList(): void
    {
        $this->http->respond(200, [['_id' => 'e1', 'delivered_at' => 'now']]);
        self::assertSame([['id' => 'e1', 'deliveredAt' => 'now']], $this->zend->emails->list(['limit' => 5]));
        self::assertSame('https://api.test/email/messages?limit=5', $this->http->last()['url']);

        $this->zend->emails->get('e1');
        self::assertSame('https://api.test/email/messages/e1', $this->http->last()['url']);
    }

    public function testVoiceSendGetList(): void
    {
        $this->http->respond(201, ['batch_id' => 'b1', 'recipients' => 1, 'message_ids' => ['m1'], 'status' => 'queued']);

        $result = $this->zend->voice->send([
            'recipients' => ['+233201234567'],
            'text' => 'Your order has shipped.',
            'callbackUrl' => 'https://x.test/voice',
            'fallback' => ['sms' => true, 'smsText' => 'Shipped', 'senderId' => 'MyBrand'],
        ]);

        self::assertSame('b1', $result['batchId']);
        self::assertSame(['m1'], $result['messageIds']);
        self::assertSame([
            'recipients' => ['+233201234567'],
            'text' => 'Your order has shipped.',
            'callback_url' => 'https://x.test/voice',
            'fallback' => ['sms' => true, 'sms_text' => 'Shipped', 'sender_id' => 'MyBrand'],
        ], $this->http->lastJson());

        $this->zend->voice->get('b1');
        self::assertSame('https://api.test/voice/b1', $this->http->last()['url']);

        $this->zend->voice->list(['limit' => 2]);
        self::assertSame('https://api.test/voice?limit=2', $this->http->last()['url']);
    }

    public function testVoiceUploadSendsMultipart(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'zend') . '.mp3';
        file_put_contents($file, 'ID3-audio-bytes');
        $this->http->respond(201, ['url' => 'https://cdn.test/a.mp3']);

        try {
            $result = $this->zend->voice->upload($file);
        } finally {
            unlink($file);
        }

        self::assertSame(['url' => 'https://cdn.test/a.mp3'], $result);
        $req = $this->http->last();
        self::assertSame('https://api.test/voice/upload', $req['url']);
        self::assertMatchesRegularExpression('#^multipart/form-data; boundary=(\S+)$#', $req['headers']['Content-Type']);
        preg_match('#boundary=(\S+)$#', $req['headers']['Content-Type'], $m);
        self::assertSame(
            "--{$m[1]}\r\n"
            . 'Content-Disposition: form-data; name="file"; filename="' . basename($file) . "\"\r\n"
            . "Content-Type: audio/mpeg\r\n\r\n"
            . "ID3-audio-bytes\r\n"
            . "--{$m[1]}--\r\n",
            $req['body'],
        );
    }

    public function testVoiceUploadMissingFileFails(): void
    {
        $this->expectException(ZendException::class);
        $this->zend->voice->upload('/nope/missing.mp3');
    }

    public function testTemplatesListAndGet(): void
    {
        $this->zend->templates->list(['category' => 'transactional', 'status' => 'active', 'limit' => 20]);
        self::assertSame('https://api.test/templates?category=transactional&status=active&limit=20', $this->http->last()['url']);

        $this->http->respond(200, ['_id' => 't1', 'is_whatsapp_approved' => true, 'channel_variants' => [['media_url' => 'u']]]);
        self::assertSame(
            ['id' => 't1', 'isWhatsappApproved' => true, 'channelVariants' => [['mediaUrl' => 'u']]],
            $this->zend->templates->get('welcome'),
        );
        self::assertSame('https://api.test/templates/welcome', $this->http->last()['url']);
    }
}

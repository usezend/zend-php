<?php

declare(strict_types=1);

namespace UseZend\Tests;

use UseZend\Http\TimeoutException;
use UseZend\Http\TransportException;
use UseZend\Zend;
use UseZend\ZendException;

final class ZendTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('ZEND_API_KEY');
        putenv('ZEND_BASE_URL');
    }

    public function testRequiresAnApiKey(): void
    {
        putenv('ZEND_API_KEY');
        $this->expectException(ZendException::class);
        $this->expectExceptionMessage('API key is required');
        new Zend();
    }

    public function testReadsKeyAndBaseUrlFromEnvironment(): void
    {
        putenv('ZEND_API_KEY=sent_env_key');
        putenv('ZEND_BASE_URL=https://staging.test/');
        $http = new FakeTransport();
        (new Zend(null, ['transport' => $http]))->templates->list();

        self::assertSame('https://staging.test/templates', $http->last()['url']);
        self::assertSame('sent_env_key', $http->last()['headers']['X-API-Key']);
    }

    public function testDefaultsBaseUrlAndTimeout(): void
    {
        putenv('ZEND_BASE_URL');
        $http = new FakeTransport();
        (new Zend('k', ['transport' => $http]))->templates->list();

        self::assertSame('https://api.tryzend.com/templates', $http->last()['url']);
        self::assertSame(30.0, $http->last()['timeout']);
    }

    public function testSendsAuthAndUserAgentAndCustomHeaders(): void
    {
        $http = new FakeTransport();
        (new Zend('k', ['transport' => $http, 'timeout' => 5, 'headers' => ['X-Trace' => 'abc']]))->templates->list();

        $headers = $http->last()['headers'];
        self::assertSame('k', $headers['X-API-Key']);
        self::assertSame('application/json', $headers['Accept']);
        self::assertSame('usezend-php/' . Zend::VERSION, $headers['User-Agent']);
        self::assertSame('abc', $headers['X-Trace']);
        self::assertSame(5.0, $http->last()['timeout']);
    }

    public function testApiErrorBecomesZendException(): void
    {
        $this->http->respond(400, ['message' => ['to must be a phone number', 'body is required'], 'error' => 'Bad Request', 'statusCode' => 400]);

        try {
            $this->zend->messages->send(['to' => 'x']);
            self::fail('expected exception');
        } catch (ZendException $e) {
            self::assertSame('to must be a phone number, body is required', $e->getMessage());
            self::assertSame('Bad Request', $e->getName());
            self::assertSame(400, $e->getStatusCode());
        }
    }

    public function testErrorWithStringMessageAndCode(): void
    {
        $this->http->respond(402, ['message' => 'Insufficient balance', 'code' => 'insufficient_funds']);

        try {
            $this->zend->messages->send(['to' => '+233201234567', 'body' => 'hi']);
            self::fail('expected exception');
        } catch (ZendException $e) {
            self::assertSame('Insufficient balance', $e->getMessage());
            self::assertSame('api_error', $e->getName());
            self::assertSame('insufficient_funds', $e->getErrorCode());
        }
    }

    public function testNonJsonErrorUsesRawBody(): void
    {
        $this->http->respond(502, raw: 'Bad Gateway');

        $this->expectExceptionObject(new ZendException('Bad Gateway'));
        $this->zend->templates->list();
    }

    public function testTimeoutBecomesZendException(): void
    {
        $this->http->fail(new TimeoutException('Operation timed out'));

        try {
            $this->zend->templates->list();
            self::fail('expected exception');
        } catch (ZendException $e) {
            self::assertSame('timeout', $e->getName());
            self::assertNull($e->getStatusCode());
            self::assertStringContainsString('timed out after 30s', $e->getMessage());
        }
    }

    public function testTransportFailureBecomesZendException(): void
    {
        $this->http->fail(new TransportException('Could not resolve host'));

        try {
            $this->zend->templates->list();
            self::fail('expected exception');
        } catch (ZendException $e) {
            self::assertSame('application_error', $e->getName());
            self::assertSame('Could not resolve host', $e->getMessage());
        }
    }

    public function testResponsesAreNormalisedAndCamelCased(): void
    {
        $this->http->respond(200, ['_id' => 'abc', '__v' => 0, 'channel_used' => 'sms', 'delivery_attempts' => [['_id' => 'd1', 'attempted_at' => 'now']]]);

        self::assertSame(
            ['id' => 'abc', 'channelUsed' => 'sms', 'deliveryAttempts' => [['id' => 'd1', 'attemptedAt' => 'now']]],
            $this->zend->messages->get('abc'),
        );
    }
}

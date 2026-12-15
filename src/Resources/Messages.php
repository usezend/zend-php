<?php

declare(strict_types=1);

namespace UseZend\Resources;

use UseZend\Http\HttpClient;
use UseZend\ZendException;

/**
 * Send and manage SMS/WhatsApp messages.
 *
 * @phpstan-type SendMessageParams array{
 *     to: string,
 *     body?: string,
 *     preferredChannels?: list<'sms'|'whatsapp'>,
 *     templateId?: string,
 *     templateParams?: array<string, mixed>,
 *     senderId?: string,
 *     scheduledFor?: string,
 *     fallbackEnabled?: bool,
 *     webhookUrl?: string,
 *     priority?: 'low'|'normal'|'high'|'urgent',
 *     deliveryPriority?: 'cost'|'speed'|'reliability',
 * }
 * @phpstan-type BulkMessageParams array{
 *     messages: list<array{to: string, body: string, templateParams?: array<string, mixed>, campaignId?: string}>,
 *     preferredChannels?: list<'sms'|'whatsapp'>,
 *     templateId?: string,
 *     fallbackEnabled?: bool,
 *     deliveryPriority?: 'cost'|'speed'|'reliability',
 *     webhookUrl?: string,
 *     senderId?: string,
 * }
 */
final class Messages
{
    private const PASS_THROUGH = ['templateParams'];

    public function __construct(private readonly HttpClient $client)
    {
    }

    /**
     * Queue a message. Returns `['id', 'status', 'estimatedCost'?, 'message'?]`.
     *
     * @param SendMessageParams $params
     * @return array<string, mixed>
     * @throws ZendException
     */
    public function send(array $params): array
    {
        return $this->client->request('POST', '/messages', ['body' => $params, 'passThrough' => self::PASS_THROUGH]);
    }

    /**
     * Queue messages to many recipients in one call.
     *
     * @param BulkMessageParams $params
     * @return array<string, mixed>
     * @throws ZendException
     */
    public function sendBulk(array $params): array
    {
        return $this->client->request('POST', '/messages/bulk', ['body' => $params, 'passThrough' => self::PASS_THROUGH]);
    }

    /**
     * @return array<string, mixed>
     * @throws ZendException
     */
    public function get(string $id): array
    {
        return $this->client->request('GET', '/messages/' . rawurlencode($id));
    }

    /**
     * Returns `['messages' => [...], 'total', 'page'?, 'pages'?]`.
     *
     * @param array{limit?: int, offset?: int} $params
     * @return array<string, mixed>
     * @throws ZendException
     */
    public function list(array $params = []): array
    {
        return $this->client->request('GET', '/messages', ['query' => $params]);
    }

    /**
     * @return array<string, mixed>
     * @throws ZendException
     */
    public function cancel(string $id): array
    {
        return $this->client->request('PUT', '/messages/' . rawurlencode($id) . '/cancel');
    }

    /**
     * @return array<string, mixed>
     * @throws ZendException
     */
    public function retry(string $id): array
    {
        return $this->client->request('PUT', '/messages/' . rawurlencode($id) . '/retry');
    }
}

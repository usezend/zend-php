<?php

declare(strict_types=1);

namespace UseZend\Resources;

use UseZend\Http\HttpClient;
use UseZend\ZendException;

/**
 * Send and fetch emails.
 *
 * @phpstan-type EmailAttachment array{filename: string, content?: string, path?: string, contentType?: string}
 * @phpstan-type SendEmailParams array{
 *     from: string,
 *     to: string,
 *     cc?: string|list<string>,
 *     bcc?: string|list<string>,
 *     subject: string,
 *     html: string,
 *     text?: string,
 *     attachments?: list<EmailAttachment>,
 * }
 */
final class Emails
{
    public function __construct(private readonly HttpClient $client)
    {
    }

    /**
     * Send an email. Each attachment takes either `content` (the raw file
     * bytes) or `path` (a local file to read); the SDK base64-encodes it. At
     * most 10 attachments, 7 MB total, and 50 recipients across `to`, `cc` and
     * `bcc` (enforced server-side).
     *
     * @param SendEmailParams $params
     * @return array<string, mixed>
     * @throws ZendException
     */
    public function send(array $params): array
    {
        if (!empty($params['attachments'])) {
            $params['attachments'] = array_map(self::encodeAttachment(...), $params['attachments']);
        }
        return $this->client->request('POST', '/email/send', ['body' => $params]);
    }

    /**
     * @return array<string, mixed>
     * @throws ZendException
     */
    public function get(string $id): array
    {
        return $this->client->request('GET', '/email/messages/' . rawurlencode($id));
    }

    /**
     * Returns a list of emails.
     *
     * @param array{limit?: int, offset?: int} $params
     * @return list<array<string, mixed>>
     * @throws ZendException
     */
    public function list(array $params = []): array
    {
        /** @var list<array<string, mixed>> */
        return $this->client->request('GET', '/email/messages', ['query' => $params]);
    }

    /**
     * @param EmailAttachment $attachment
     * @return array{filename: string, content: string, contentType?: string}
     */
    private static function encodeAttachment(array $attachment): array
    {
        if (isset($attachment['path'])) {
            $bytes = @file_get_contents($attachment['path']);
            if ($bytes === false) {
                throw new ZendException(sprintf('Could not read attachment file "%s"', $attachment['path']));
            }
        } elseif (isset($attachment['content'])) {
            $bytes = $attachment['content'];
        } else {
            throw new ZendException(sprintf('Attachment "%s" needs either `content` or `path`', $attachment['filename']));
        }

        $out = ['filename' => $attachment['filename'], 'content' => base64_encode($bytes)];
        if (isset($attachment['contentType'])) {
            $out['contentType'] = $attachment['contentType'];
        }
        return $out;
    }
}

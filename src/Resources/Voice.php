<?php

declare(strict_types=1);

namespace UseZend\Resources;

use UseZend\Http\HttpClient;
use UseZend\ZendException;

/**
 * Send voice calls and manage voice batches.
 *
 * @phpstan-type SendVoiceParams array{
 *     recipients: list<string>,
 *     text?: string,
 *     voiceUrl?: string,
 *     voice?: 'female'|'male',
 *     retry?: bool,
 *     callbackUrl?: string,
 *     fallback?: array{sms: bool, smsText?: string, senderId?: string},
 * }
 */
final class Voice
{
    public function __construct(private readonly HttpClient $client)
    {
    }

    /**
     * Submit a voice batch (text-to-speech or a hosted audio URL). Returns
     * `['batchId', 'recipients', 'messageIds', 'status', 'creditsReserved'?]`.
     *
     * @param SendVoiceParams $params
     * @return array<string, mixed>
     * @throws ZendException
     */
    public function send(array $params): array
    {
        return $this->client->request('POST', '/voice/send', ['body' => $params]);
    }

    /**
     * A batch plus its per-recipient results: `['batch' => [...], 'recipients' => [...]]`.
     *
     * @return array<string, mixed>
     * @throws ZendException
     */
    public function get(string $batchId): array
    {
        return $this->client->request('GET', '/voice/' . rawurlencode($batchId));
    }

    /**
     * Returns `['batches' => [...], 'total', 'page'?, 'limit'?]`.
     *
     * @param array{limit?: int, offset?: int} $params
     * @return array<string, mixed>
     * @throws ZendException
     */
    public function list(array $params = []): array
    {
        return $this->client->request('GET', '/voice', ['query' => $params]);
    }

    /**
     * Upload a local audio file (MP3/WAV) and get back its hosted URL to pass
     * as `voiceUrl`. Returns `['url' => '...']`.
     *
     * @param string      $path     Path to the audio file.
     * @param string|null $filename Name sent to the server; defaults to the file's basename.
     * @return array<string, mixed>
     * @throws ZendException
     */
    public function upload(string $path, ?string $filename = null): array
    {
        $contents = @file_get_contents($path);
        if ($contents === false) {
            throw new ZendException(sprintf('Could not read audio file "%s"', $path));
        }
        $filename ??= basename($path);

        return $this->client->request('POST', '/voice/upload', [
            'multipart' => [
                'field' => 'file',
                'filename' => $filename,
                'contents' => $contents,
                'contentType' => self::audioType($filename),
            ],
        ]);
    }

    private static function audioType(string $filename): string
    {
        return match (strtolower(pathinfo($filename, PATHINFO_EXTENSION))) {
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'ogg' => 'audio/ogg',
            'm4a' => 'audio/mp4',
            default => 'application/octet-stream',
        };
    }
}

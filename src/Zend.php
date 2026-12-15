<?php

declare(strict_types=1);

namespace UseZend;

use UseZend\Http\CurlTransport;
use UseZend\Http\HttpClient;
use UseZend\Http\Transport;
use UseZend\Resources\Emails;
use UseZend\Resources\Messages;
use UseZend\Resources\Templates;
use UseZend\Resources\Voice;

/**
 * The Zend API client.
 *
 *     $zend = new \UseZend\Zend('sent_live_...');
 *     $sms = $zend->messages->send(['to' => '+233201234567', 'body' => 'Hello!']);
 */
final class Zend
{
    public const VERSION = '0.1.0';
    public const DEFAULT_BASE_URL = 'https://api.tryzend.com';
    public const DEFAULT_TIMEOUT = 30.0;

    /** Send and manage SMS/WhatsApp messages. */
    public readonly Messages $messages;
    /** Send and fetch emails. */
    public readonly Emails $emails;
    /** Send voice calls and manage voice batches. */
    public readonly Voice $voice;
    /** List and fetch templates (read-only). */
    public readonly Templates $templates;

    /**
     * @param string|null $apiKey  Falls back to the ZEND_API_KEY environment variable.
     * @param array{
     *     baseUrl?: string,
     *     timeout?: float|int,
     *     headers?: array<string, string>,
     *     transport?: Transport,
     * } $options baseUrl falls back to ZEND_BASE_URL, then https://api.tryzend.com.
     *            timeout is in seconds (default 30).
     *
     * @throws ZendException when no API key is given or set in the environment
     */
    public function __construct(?string $apiKey = null, array $options = [])
    {
        $key = $apiKey ?? self::env('ZEND_API_KEY');
        if ($key === null || $key === '') {
            throw new ZendException(
                'Zend: an API key is required. Pass it to `new Zend($apiKey)` or set the ZEND_API_KEY environment variable.',
            );
        }

        $client = new HttpClient(
            $options['transport'] ?? new CurlTransport(),
            $key,
            $options['baseUrl'] ?? self::env('ZEND_BASE_URL') ?? self::DEFAULT_BASE_URL,
            (float) ($options['timeout'] ?? self::DEFAULT_TIMEOUT),
            $options['headers'] ?? [],
        );

        $this->messages = new Messages($client);
        $this->emails = new Emails($client);
        $this->voice = new Voice($client);
        $this->templates = new Templates($client);
    }

    private static function env(string $name): ?string
    {
        $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);
        return is_string($value) && $value !== '' ? $value : null;
    }
}

<?php

declare(strict_types=1);

namespace UseZend\Http;

use UseZend\Zend;
use UseZend\ZendException;

/** @internal */
final class HttpClient
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        private readonly Transport $transport,
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly float $timeout,
        private readonly array $headers = [],
    ) {
    }

    /**
     * @param array{
     *     query?: array<string, scalar|null>,
     *     body?: array<string, mixed>,
     *     passThrough?: list<string>,
     *     multipart?: array{field: string, filename: string, contents: string, contentType?: string},
     * } $options
     *
     * @return array<mixed>
     *
     * @throws ZendException
     */
    public function request(string $method, string $path, array $options = []): array
    {
        // Custom headers may override the defaults.
        $headers = array_merge([
            'X-API-Key' => $this->apiKey,
            'Accept' => 'application/json',
            'User-Agent' => 'usezend-php/' . Zend::VERSION,
        ], $this->headers);

        $body = null;
        if (isset($options['multipart'])) {
            $boundary = 'zend-' . bin2hex(random_bytes(12));
            $headers['Content-Type'] = 'multipart/form-data; boundary=' . $boundary;
            $body = self::multipartBody($boundary, $options['multipart']);
        } elseif (isset($options['body'])) {
            $headers['Content-Type'] = 'application/json';
            $body = json_encode(
                Casing::toSnake($options['body'], $options['passThrough'] ?? []),
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
            );
        }

        try {
            $response = $this->transport->send($method, $this->buildUrl($path, $options['query'] ?? []), $headers, $body, $this->timeout);
        } catch (TimeoutException $e) {
            throw new ZendException(sprintf('Request timed out after %ss', $this->timeout), 'timeout', previous: $e);
        } catch (TransportException $e) {
            throw new ZendException($e->getMessage(), 'application_error', previous: $e);
        }

        $json = null;
        if ($response->body !== '') {
            try {
                $json = json_decode($response->body, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                $json = null;
            }
        }

        if ($response->statusCode < 200 || $response->statusCode >= 300) {
            throw self::apiError($response, $json);
        }

        $data = Casing::toCamel(Casing::normalize($json));
        return is_array($data) ? $data : [];
    }

    private static function apiError(Response $response, mixed $json): ZendException
    {
        $message = null;
        $name = 'api_error';
        $code = null;
        if (is_array($json)) {
            $raw = $json['message'] ?? null;
            if (is_array($raw)) {
                $message = implode(', ', array_map('strval', $raw));
            } elseif (is_string($raw) && $raw !== '') {
                $message = $raw;
            }
            if (is_string($json['error'] ?? null) && $json['error'] !== '') {
                $name = $json['error'];
                $message ??= $json['error'];
            }
            if (is_string($json['code'] ?? null)) {
                $code = $json['code'];
            }
        }
        $message ??= $response->body !== '' ? $response->body : ($response->reasonPhrase !== '' ? $response->reasonPhrase : 'Request failed');

        return new ZendException($message, $name, $response->statusCode, $code);
    }

    /**
     * @param array<string, scalar|null> $query
     */
    private function buildUrl(string $path, array $query): string
    {
        $url = rtrim($this->baseUrl, '/') . $path;
        $query = array_filter($query, static fn ($v) => $v !== null);
        if ($query !== []) {
            $query = array_map(static fn ($v) => is_bool($v) ? ($v ? 'true' : 'false') : (string) $v, $query);
            $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }
        return $url;
    }

    /**
     * @param array{field: string, filename: string, contents: string, contentType?: string} $part
     */
    private static function multipartBody(string $boundary, array $part): string
    {
        $filename = str_replace(['"', "\r", "\n"], ['%22', '', ''], $part['filename']);
        return '--' . $boundary . "\r\n"
            . 'Content-Disposition: form-data; name="' . $part['field'] . '"; filename="' . $filename . '"' . "\r\n"
            . 'Content-Type: ' . ($part['contentType'] ?? 'application/octet-stream') . "\r\n\r\n"
            . $part['contents'] . "\r\n"
            . '--' . $boundary . "--\r\n";
    }
}

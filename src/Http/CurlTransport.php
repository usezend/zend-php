<?php

declare(strict_types=1);

namespace UseZend\Http;

/** Default transport, built on ext-curl. */
final class CurlTransport implements Transport
{
    public function send(string $method, string $url, array $headers, ?string $body, float $timeout): Response
    {
        if ($method === '') {
            throw new TransportException('HTTP method is required');
        }
        $ch = curl_init($url);
        if ($ch === false) {
            throw new TransportException('Could not initialise curl');
        }

        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }
        // Stop curl from adding "Expect: 100-continue" to larger bodies.
        $headerLines[] = 'Expect:';

        $reason = '';
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT_MS => (int) round($timeout * 1000),
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$reason): int {
                if (preg_match('#^HTTP/\S+\s+\d{3}\s*(.*)$#', trim($line), $m) === 1) {
                    $reason = $m[1];
                }
                return strlen($line);
            },
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $result = curl_exec($ch);
        if ($result === false) {
            $errno = curl_errno($ch);
            $error = curl_error($ch);
            if ($errno === CURLE_OPERATION_TIMEDOUT) {
                throw new TimeoutException($error);
            }
            throw new TransportException($error !== '' ? $error : 'Request failed');
        }

        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        return new Response($status, (string) $result, $reason);
    }
}

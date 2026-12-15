<?php

declare(strict_types=1);

namespace UseZend\Http;

/**
 * Sends a single HTTP request. The default is CurlTransport; supply your own
 * (via the "transport" option) for proxies, custom TLS, or tests.
 */
interface Transport
{
    /**
     * @param array<string, string> $headers
     *
     * @throws TransportException on network failure
     * @throws TimeoutException   when the request exceeds $timeout seconds
     */
    public function send(string $method, string $url, array $headers, ?string $body, float $timeout): Response;
}

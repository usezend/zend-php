<?php

declare(strict_types=1);

namespace UseZend\Tests;

use UseZend\Http\Response;
use UseZend\Http\Transport;

/** Records each request and replays queued responses (or throws queued exceptions). */
final class FakeTransport implements Transport
{
    /** @var list<array{method: string, url: string, headers: array<string, string>, body: ?string, timeout: float}> */
    public array $requests = [];

    /** @var list<Response|\Throwable> */
    private array $queue = [];

    public function respond(int $status, mixed $json = null, ?string $raw = null): self
    {
        $this->queue[] = new Response($status, $raw ?? ($json === null ? '' : (string) json_encode($json)));
        return $this;
    }

    public function fail(\Throwable $e): self
    {
        $this->queue[] = $e;
        return $this;
    }

    public function send(string $method, string $url, array $headers, ?string $body, float $timeout): Response
    {
        $this->requests[] = compact('method', 'url', 'headers', 'body', 'timeout');
        $next = array_shift($this->queue) ?? new Response(200, '{}');
        if ($next instanceof \Throwable) {
            throw $next;
        }
        return $next;
    }

    /** @return array{method: string, url: string, headers: array<string, string>, body: ?string, timeout: float} */
    public function last(): array
    {
        return $this->requests[count($this->requests) - 1];
    }

    /** @return array<mixed> */
    public function lastJson(): array
    {
        return json_decode((string) $this->last()['body'], true);
    }
}

<?php

declare(strict_types=1);

namespace UseZend\Resources;

use UseZend\Http\HttpClient;
use UseZend\ZendException;

/** List and fetch message templates (read-only). */
final class Templates
{
    public function __construct(private readonly HttpClient $client)
    {
    }

    /**
     * Returns `['templates' => [...], 'total']`.
     *
     * @param array{category?: string, status?: string, limit?: int, offset?: int} $params
     * @return array<string, mixed>
     * @throws ZendException
     */
    public function list(array $params = []): array
    {
        return $this->client->request('GET', '/templates', ['query' => $params]);
    }

    /**
     * @return array<string, mixed>
     * @throws ZendException
     */
    public function get(string $id): array
    {
        return $this->client->request('GET', '/templates/' . rawurlencode($id));
    }
}

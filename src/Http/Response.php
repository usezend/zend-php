<?php

declare(strict_types=1);

namespace UseZend\Http;

final class Response
{
    public function __construct(
        public readonly int $statusCode,
        public readonly string $body,
        public readonly string $reasonPhrase = '',
    ) {
    }
}

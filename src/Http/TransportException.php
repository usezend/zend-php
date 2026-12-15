<?php

declare(strict_types=1);

namespace UseZend\Http;

/** A network-level failure (DNS, connection refused, TLS, ...). */
class TransportException extends \RuntimeException
{
}

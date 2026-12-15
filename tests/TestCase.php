<?php

declare(strict_types=1);

namespace UseZend\Tests;

use UseZend\Zend;

abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    protected FakeTransport $http;
    protected Zend $zend;

    protected function setUp(): void
    {
        $this->http = new FakeTransport();
        $this->zend = new Zend('sent_test_key', ['baseUrl' => 'https://api.test', 'transport' => $this->http]);
    }
}

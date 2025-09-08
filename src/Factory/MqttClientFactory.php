<?php

namespace Mattia\MqttBundle\Factory;

use Mattia\MqttBundle\Adapter\PhpMqttClientAdapter;
use Mattia\MqttBundle\Contract\MqttClientInterface;
use Psr\Log\LoggerInterface;

class MqttClientFactory
{
    private LoggerInterface|null $logger;

    public function __construct(LoggerInterface|null $logger = null)
    {
        $this->logger = $logger;
    }

    /**
     * Create and connect an MQTT client with the given configuration.
     */
    /**
     * @param array<string, mixed> $config
     */
    public function createClient(array $config): MqttClientInterface
    {
        return new PhpMqttClientAdapter($config, $this->logger, true);
    }

    /**
     * Create an MQTT client without connecting.
     */
    /**
     * @param array<string, mixed> $config
     */
    public function createClientWithoutConnecting(array $config): MqttClientInterface
    {
        return new PhpMqttClientAdapter($config, $this->logger, false);
    }
}

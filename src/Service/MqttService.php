<?php

namespace Mattia\MqttBundle\Service;

use Mattia\MqttBundle\Contract\MqttClientInterface;
use Mattia\MqttBundle\Factory\MqttClientFactory;
use Psr\Log\LoggerInterface;

class MqttService
{
    private MqttClientInterface|null $client = null;
    /** @var array<string, mixed> */
    private array $config;
    private MqttClientFactory $clientFactory;
    private LoggerInterface|null $logger;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(array $config, MqttClientFactory $clientFactory, LoggerInterface|null $logger = null)
    {
        $this->config = $config;
        $this->clientFactory = $clientFactory;
        $this->logger = $logger;
    }

    public function getClient(): MqttClientInterface
    {
        if (null === $this->client) {
            $this->client = $this->clientFactory->createClient($this->config);
        }

        return $this->client;
    }

    /**
     * Get current TLS configuration for debugging.
     */
    /**
     * @return array<string, mixed>
     */
    public function getTlsConfiguration(): array
    {
        return [
            'use_tls' => $this->config['use_tls'] ?? false,
            'tls_verify_peer' => $this->config['tls_verify_peer'] ?? true,
            'tls_verify_peer_name' => $this->config['tls_verify_peer_name'] ?? true,
            'tls_self_signed_allowed' => $this->config['tls_self_signed_allowed'] ?? false,
            'tls_ca_file' => $this->config['tls_ca_file'] ?? null,
            'tls_ca_path' => $this->config['tls_ca_path'] ?? null,
            'tls_client_cert_file' => $this->config['tls_client_cert_file'] ?? null,
            'tls_client_cert_key_file' => $this->config['tls_client_cert_key_file'] ?? null,
            'tls_client_cert_key_passphrase' => $this->config['tls_client_cert_key_passphrase'] ?? null,
        ];
    }

    /**
     * Publish a message to a topic.
     */
    public function publish(string $topic, string $message, int $qos = 0, bool $retain = false): void
    {
        $client = $this->getClient();

        if ($this->logger) {
            $this->logger->debug('Publishing MQTT message', [
                'topic' => $topic,
                'message_length' => \strlen($message),
                'qos' => $qos,
                'retain' => $retain,
            ]);
        }

        try {
            $client->publish($topic, $message, $qos, $retain);

            if ($this->logger) {
                $this->logger->info('MQTT message published successfully', [
                    'topic' => $topic,
                    'qos' => $qos,
                ]);
            }
        } catch (\Exception $e) {
            if ($this->logger) {
                $this->logger->error('Failed to publish MQTT message', [
                    'topic' => $topic,
                    'error' => $e->getMessage(),
                    'code' => $e->getCode(),
                ]);
            }
            throw $e;
        }
    }

    /**
     * Subscribe to a topic.
     */
    public function subscribe(string $topic, int $qos = 0, callable|null $callback = null): void
    {
        $client = $this->getClient();

        if ($this->logger) {
            $this->logger->debug('Subscribing to MQTT topic', [
                'topic' => $topic,
                'qos' => $qos,
            ]);
        }

        try {
            $client->subscribe($topic, function (string $topic, string $message, bool $retained) use ($callback): void {
                if ($this->logger) {
                    $this->logger->debug('Received MQTT message', [
                        'topic' => $topic,
                        'message_length' => \strlen($message),
                        'retained' => $retained,
                    ]);
                }

                if ($callback) {
                    $callback($topic, $message, $retained);
                }
            }, $qos);

            if ($this->logger) {
                $this->logger->info('Successfully subscribed to MQTT topic', [
                    'topic' => $topic,
                    'qos' => $qos,
                ]);
            }
        } catch (\Exception $e) {
            if ($this->logger) {
                $this->logger->error('Failed to subscribe to MQTT topic', [
                    'topic' => $topic,
                    'error' => $e->getMessage(),
                    'code' => $e->getCode(),
                ]);
            }
            throw $e;
        }
    }

    /**
     * Unsubscribe from a topic.
     */
    public function unsubscribe(string $topic): void
    {
        $client = $this->getClient();

        try {
            $client->unsubscribe($topic);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Check if client is connected.
     */
    public function isConnected(): bool
    {
        if (null === $this->client) {
            return false;
        }

        return $this->client->isConnected();
    }

    /**
     * Disconnect from MQTT broker.
     */
    public function disconnect(): void
    {
        if (null === $this->client) {
            return;
        }

        try {
            $this->client->disconnect();
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Publish JSON data.
     */
    /**
     * @param array<string, mixed> $data
     */
    public function publishJson(string $topic, array $data, int $qos = 0, bool $retain = false): void
    {
        $jsonMessage = json_encode($data, \JSON_THROW_ON_ERROR);
        $this->publish($topic, $jsonMessage, $qos, $retain);
    }

    /**
     * Subscribe with JSON message handling.
     */
    public function subscribeJson(string $topic, int $qos = 0, callable|null $callback = null): void
    {
        $this->subscribe($topic, $qos, function (string $topic, string $message, bool $retained) use ($callback): void {
            try {
                $data = json_decode($message, true, 512, \JSON_THROW_ON_ERROR);
                if ($callback) {
                    $callback($topic, $data, $retained);
                }
            } catch (\JsonException $e) {
                if ($this->logger) {
                    $this->logger->warning('Failed to decode JSON message', [
                        'topic' => $topic,
                        'message' => $message,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        });
    }
}

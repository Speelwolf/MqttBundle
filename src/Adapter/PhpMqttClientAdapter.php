<?php

namespace Mattia\MqttBundle\Adapter;

use Mattia\MqttBundle\Contract\MqttClientInterface;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\Exceptions\ConnectingToBrokerFailedException;
use PhpMqtt\Client\Exceptions\DataTransferException;
use PhpMqtt\Client\MqttClient;
use Psr\Log\LoggerInterface;

class PhpMqttClientAdapter implements MqttClientInterface
{
    private MqttClient $client;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        array $config,
        private LoggerInterface|null $logger = null,
        bool $connect = true,
    ) {
        $this->client = $this->createClient($config, $connect);
    }

    public function getClientId(): string
    {
        return $this->client->getClientId();
    }

    public function isConnected(): bool
    {
        return $this->client->isConnected();
    }

    public function publish(string $topic, string $message, int $qos = 0, bool $retain = false): void
    {
        try {
            $this->client->publish($topic, $message, $qos, $retain);
        } catch (DataTransferException $e) {
            throw new \Exception($e->getMessage(), $e->getCode(), $e);
        }
    }

    public function subscribe(string $topic, callable $callback, int $qos = 0): void
    {
        try {
            $this->client->subscribe($topic, $callback, $qos);
        } catch (DataTransferException $e) {
            throw new \Exception($e->getMessage(), $e->getCode(), $e);
        }
    }

    public function unsubscribe(string $topic): void
    {
        try {
            $this->client->unsubscribe($topic);
        } catch (DataTransferException $e) {
            throw new \Exception($e->getMessage(), $e->getCode(), $e);
        }
    }

    public function disconnect(): void
    {
        try {
            $this->client->disconnect();
        } catch (DataTransferException $e) {
            throw new \Exception($e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Create and configure the PhpMqtt client.
     *
     * @param array<string, mixed> $config
     */
    private function createClient(array $config, bool $connect): MqttClient
    {
        $host = $config['host'];
        $port = $config['port'];
        $clientId = $config['client_id'];
        $username = $config['username'];
        $password = $config['password'];

        $client = new MqttClient($host, $port, $clientId);

        if ($connect) {
            $connectionSettings = (new ConnectionSettings())
                ->setConnectTimeout($config['connect_timeout'])
                ->setUseTls($config['use_tls']);

            // Configure TLS settings if TLS is enabled
            if ($config['use_tls']) {
                $connectionSettings = $this->configureTlsSettings($connectionSettings, $config);
            }

            if ($username && $password) {
                $connectionSettings = $connectionSettings->setUsername($username)->setPassword($password);
            }

            try {
                $client->connect($connectionSettings);
            } catch (ConnectingToBrokerFailedException $e) {
                if ($this->logger) {
                    $this->logger->error('MQTT connection failed', [
                        'error' => $e->getMessage(),
                        'code' => $e->getCode(),
                        'tls_enabled' => $config['use_tls'],
                    ]);
                }
                throw $e;
            }
        }

        return $client;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function configureTlsSettings(ConnectionSettings $connectionSettings, array $config): ConnectionSettings
    {
        $connectionSettings = $connectionSettings->setTlsVerifyPeer($config['tls_verify_peer']);
        $connectionSettings = $connectionSettings->setTlsVerifyPeerName($config['tls_verify_peer_name']);
        $connectionSettings = $connectionSettings->setTlsSelfSignedAllowed($config['tls_self_signed_allowed']);

        // Certificate Authority settings
        if ($this->hasValidTlsConfig($config, 'tls_ca_file')) {
            $connectionSettings = $connectionSettings->setTlsCertificateAuthorityFile($config['tls_ca_file']);
        }

        if ($this->hasValidTlsConfig($config, 'tls_ca_path')) {
            $connectionSettings = $connectionSettings->setTlsCertificateAuthorityPath($config['tls_ca_path']);
        }

        // Client certificate settings
        if ($this->hasValidTlsConfig($config, 'tls_client_cert_file')) {
            $connectionSettings = $connectionSettings->setTlsClientCertificateFile($config['tls_client_cert_file']);
        }

        if ($this->hasValidTlsConfig($config, 'tls_client_cert_key_file')) {
            $connectionSettings = $connectionSettings->setTlsClientCertificateKeyFile($config['tls_client_cert_key_file']);
        }

        if ($this->hasValidTlsConfig($config, 'tls_client_cert_key_passphrase')) {
            $connectionSettings = $connectionSettings->setTlsClientCertificateKeyPassphrase($config['tls_client_cert_key_passphrase']);
        }

        // Log TLS configuration for debugging
        if ($this->logger) {
            $this->logger->info('TLS Configuration', [
                'verify_peer' => $connectionSettings->shouldTlsVerifyPeer(),
                'verify_peer_name' => $connectionSettings->shouldTlsVerifyPeerName(),
                'self_signed_allowed' => $connectionSettings->isTlsSelfSignedAllowed(),
                'ca_file' => $connectionSettings->getTlsCertificateAuthorityFile(),
                'ca_path' => $connectionSettings->getTlsCertificateAuthorityPath(),
                'client_cert' => $connectionSettings->getTlsClientCertificateFile(),
                'client_key' => $connectionSettings->getTlsClientCertificateKeyFile(),
            ]);
        }

        return $connectionSettings;
    }

    /**
     * Check if a TLS configuration value is valid (not null, not empty string, not just whitespace).
     *
     * @param array<string, mixed> $config
     */
    private function hasValidTlsConfig(array $config, string $key): bool
    {
        $value = $config[$key];

        return null !== $value && trim($value) !== '';
    }
}

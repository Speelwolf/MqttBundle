<?php

namespace Mattia\MqttBundle\Tests\DependencyInjection;

use Mattia\MqttBundle\DependencyInjection\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;

class ConfigurationTest extends TestCase
{
    public function testDefaultConfiguration(): void
    {
        $configuration = new Configuration();
        $processor = new Processor();

        $config = $processor->processConfiguration($configuration, []);

        $this->assertArrayHasKey('mqtt', $config);
        $this->assertEquals('localhost', $config['mqtt']['host']);
        $this->assertEquals(1883, $config['mqtt']['port']);
        $this->assertEquals('symfony_mqtt_client', $config['mqtt']['client_id']);
        $this->assertNull($config['mqtt']['username']);
        $this->assertNull($config['mqtt']['password']);
        $this->assertFalse($config['mqtt']['use_tls']);
        $this->assertTrue($config['mqtt']['tls_verify_peer']);
        $this->assertTrue($config['mqtt']['tls_verify_peer_name']);
        $this->assertFalse($config['mqtt']['tls_self_signed_allowed']);
        $this->assertNull($config['mqtt']['tls_ca_file']);
        $this->assertNull($config['mqtt']['tls_ca_path']);
        $this->assertNull($config['mqtt']['tls_client_cert_file']);
        $this->assertNull($config['mqtt']['tls_client_cert_key_file']);
        $this->assertNull($config['mqtt']['tls_client_cert_key_passphrase']);
        $this->assertEquals(10, $config['mqtt']['connect_timeout']);
    }

    public function testCustomConfiguration(): void
    {
        $configuration = new Configuration();
        $processor = new Processor();

        $customConfig = [
            'mattia_mqtt' => [
                'mqtt' => [
                    'host' => 'mqtt.example.com',
                    'port' => 8883,
                    'client_id' => 'custom_client',
                    'username' => 'test_user',
                    'password' => 'test_pass',
                    'use_tls' => true,
                    'connect_timeout' => 30,
                ],
            ],
        ];

        $config = $processor->processConfiguration($configuration, $customConfig);

        $this->assertEquals('mqtt.example.com', $config['mqtt']['host']);
        $this->assertEquals(8883, $config['mqtt']['port']);
        $this->assertEquals('custom_client', $config['mqtt']['client_id']);
        $this->assertEquals('test_user', $config['mqtt']['username']);
        $this->assertEquals('test_pass', $config['mqtt']['password']);
        $this->assertTrue($config['mqtt']['use_tls']);
        $this->assertEquals(30, $config['mqtt']['connect_timeout']);
    }

    public function testTlsConfiguration(): void
    {
        $configuration = new Configuration();
        $processor = new Processor();

        $tlsConfig = [
            'mattia_mqtt' => [
                'mqtt' => [
                    'use_tls' => true,
                    'tls_verify_peer' => false,
                    'tls_verify_peer_name' => false,
                    'tls_self_signed_allowed' => true,
                    'tls_ca_file' => '/path/to/ca.pem',
                    'tls_ca_path' => '/path/to/ca/',
                    'tls_client_cert_file' => '/path/to/client.pem',
                    'tls_client_cert_key_file' => '/path/to/client.key',
                    'tls_client_cert_key_passphrase' => 'secret',
                ],
            ],
        ];

        $config = $processor->processConfiguration($configuration, $tlsConfig);

        $this->assertTrue($config['mqtt']['use_tls']);
        $this->assertFalse($config['mqtt']['tls_verify_peer']);
        $this->assertFalse($config['mqtt']['tls_verify_peer_name']);
        $this->assertTrue($config['mqtt']['tls_self_signed_allowed']);
        $this->assertEquals('/path/to/ca.pem', $config['mqtt']['tls_ca_file']);
        $this->assertEquals('/path/to/ca/', $config['mqtt']['tls_ca_path']);
        $this->assertEquals('/path/to/client.pem', $config['mqtt']['tls_client_cert_file']);
        $this->assertEquals('/path/to/client.key', $config['mqtt']['tls_client_cert_key_file']);
        $this->assertEquals('secret', $config['mqtt']['tls_client_cert_key_passphrase']);
    }

    public function testPartialConfiguration(): void
    {
        $configuration = new Configuration();
        $processor = new Processor();

        $partialConfig = [
            'mattia_mqtt' => [
                'mqtt' => [
                    'host' => 'custom.host.com',
                    'use_tls' => true,
                ],
            ],
        ];

        $config = $processor->processConfiguration($configuration, $partialConfig);

        $this->assertEquals('custom.host.com', $config['mqtt']['host']);
        $this->assertEquals(1883, $config['mqtt']['port']);
        $this->assertEquals('symfony_mqtt_client', $config['mqtt']['client_id']);
        $this->assertTrue($config['mqtt']['use_tls']);
        $this->assertTrue($config['mqtt']['tls_verify_peer']);
        $this->assertTrue($config['mqtt']['tls_verify_peer_name']);
        $this->assertFalse($config['mqtt']['tls_self_signed_allowed']);
        $this->assertNull($config['mqtt']['tls_ca_file']);
        $this->assertNull($config['mqtt']['tls_ca_path']);
        $this->assertNull($config['mqtt']['tls_client_cert_file']);
        $this->assertNull($config['mqtt']['tls_client_cert_key_file']);
        $this->assertNull($config['mqtt']['tls_client_cert_key_passphrase']);
        $this->assertEquals(10, $config['mqtt']['connect_timeout']);
    }

    public function testEmptyConfiguration(): void
    {
        $configuration = new Configuration();
        $processor = new Processor();

        $config = $processor->processConfiguration($configuration, []);

        $this->assertArrayHasKey('mqtt', $config);
        $this->assertEquals('localhost', $config['mqtt']['host']);
        $this->assertEquals(1883, $config['mqtt']['port']);
        $this->assertEquals('symfony_mqtt_client', $config['mqtt']['client_id']);
        $this->assertNull($config['mqtt']['username']);
        $this->assertNull($config['mqtt']['password']);
        $this->assertFalse($config['mqtt']['use_tls']);
        $this->assertTrue($config['mqtt']['tls_verify_peer']);
        $this->assertTrue($config['mqtt']['tls_verify_peer_name']);
        $this->assertFalse($config['mqtt']['tls_self_signed_allowed']);
        $this->assertNull($config['mqtt']['tls_ca_file']);
        $this->assertNull($config['mqtt']['tls_ca_path']);
        $this->assertNull($config['mqtt']['tls_client_cert_file']);
        $this->assertNull($config['mqtt']['tls_client_cert_key_file']);
        $this->assertNull($config['mqtt']['tls_client_cert_key_passphrase']);
        $this->assertEquals(10, $config['mqtt']['connect_timeout']);
    }

    public function testMultipleConfigurations(): void
    {
        $configuration = new Configuration();
        $processor = new Processor();

        $config1 = [
            'mqtt' => [
                'host' => 'mqtt1.example.com',
                'port' => 1883,
                'username' => 'user1',
            ],
        ];

        $config2 = [
            'mqtt' => [
                'host' => 'mqtt2.example.com',
                'password' => 'pass2',
                'use_tls' => true,
            ],
        ];

        $config = $processor->processConfiguration($configuration, [$config1, $config2]);

        $this->assertEquals('mqtt2.example.com', $config['mqtt']['host']);
        $this->assertEquals(1883, $config['mqtt']['port']);
        $this->assertEquals('user1', $config['mqtt']['username']);
        $this->assertEquals('pass2', $config['mqtt']['password']);
        $this->assertTrue($config['mqtt']['use_tls']);
    }

    public function testInvalidPortType(): void
    {
        $configuration = new Configuration();
        $processor = new Processor();

        $invalidConfig = [
            'mattia_mqtt' => [
                'mqtt' => [
                    'port' => 'invalid_port',
                ],
            ],
        ];

        $this->expectException(\Symfony\Component\Config\Definition\Exception\InvalidTypeException::class);
        $processor->processConfiguration($configuration, $invalidConfig);
    }

    public function testInvalidBooleanType(): void
    {
        $configuration = new Configuration();
        $processor = new Processor();

        $invalidConfig = [
            'mattia_mqtt' => [
                'mqtt' => [
                    'use_tls' => 'invalid_boolean',
                ],
            ],
        ];

        $this->expectException(\Symfony\Component\Config\Definition\Exception\InvalidTypeException::class);
        $processor->processConfiguration($configuration, $invalidConfig);
    }

    public function testInvalidIntegerType(): void
    {
        $configuration = new Configuration();
        $processor = new Processor();

        $invalidConfig = [
            'mattia_mqtt' => [
                'mqtt' => [
                    'connect_timeout' => 'invalid_timeout',
                ],
            ],
        ];

        $this->expectException(\Symfony\Component\Config\Definition\Exception\InvalidTypeException::class);
        $processor->processConfiguration($configuration, $invalidConfig);
    }
}

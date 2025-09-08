<?php

namespace Mattia\MqttBundle\Tests\DependencyInjection;

use Mattia\MqttBundle\DependencyInjection\MattiaMqttExtension;
use Mattia\MqttBundle\Service\MqttService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

class MattiaMqttExtensionTest extends TestCase
{
    private MattiaMqttExtension $extension;
    private ContainerBuilder $container;

    protected function setUp(): void
    {
        $this->extension = new MattiaMqttExtension();
        $this->container = new ContainerBuilder();
    }

    public function testLoadWithDefaultConfiguration(): void
    {
        $this->extension->load([], $this->container);

        $this->assertTrue($this->container->hasDefinition(MqttService::class));

        $definition = $this->container->getDefinition(MqttService::class);
        $this->assertTrue($definition->isPublic());

        $arguments = $definition->getArguments();
        $this->assertCount(3, $arguments);

        $this->assertIsArray($arguments[0]);
        $this->assertEquals('localhost', $arguments[0]['host']);
        $this->assertEquals(1883, $arguments[0]['port']);
        $this->assertEquals('symfony_mqtt_client', $arguments[0]['client_id']);
        $this->assertNull($arguments[0]['username']);
        $this->assertNull($arguments[0]['password']);
        $this->assertFalse($arguments[0]['use_tls']);

        $this->assertInstanceOf(Reference::class, $arguments[1]);
        $this->assertEquals('Mattia\MqttBundle\Factory\MqttClientFactory', $arguments[1]->__toString());

        $this->assertInstanceOf(Reference::class, $arguments[2]);
        $this->assertEquals('monolog.logger.mqtt', $arguments[2]->__toString());
    }

    public function testLoadWithCustomConfiguration(): void
    {
        $config = [
            'mqtt' => [
                'host' => 'mqtt.example.com',
                'port' => 8883,
                'client_id' => 'custom_client',
                'username' => 'test_user',
                'password' => 'test_pass',
                'use_tls' => true,
                'tls_verify_peer' => false,
                'tls_verify_peer_name' => false,
                'tls_self_signed_allowed' => true,
                'tls_ca_file' => '/path/to/ca.pem',
                'tls_ca_path' => '/path/to/ca/',
                'tls_client_cert_file' => '/path/to/client.pem',
                'tls_client_cert_key_file' => '/path/to/client.key',
                'tls_client_cert_key_passphrase' => 'secret',
                'connect_timeout' => 30,
            ],
        ];

        $this->extension->load([$config], $this->container);

        $this->assertTrue($this->container->hasDefinition(MqttService::class));

        $definition = $this->container->getDefinition(MqttService::class);
        $arguments = $definition->getArguments();

        $this->assertEquals('mqtt.example.com', $arguments[0]['host']);
        $this->assertEquals(8883, $arguments[0]['port']);
        $this->assertEquals('custom_client', $arguments[0]['client_id']);
        $this->assertEquals('test_user', $arguments[0]['username']);
        $this->assertEquals('test_pass', $arguments[0]['password']);
        $this->assertTrue($arguments[0]['use_tls']);
        $this->assertFalse($arguments[0]['tls_verify_peer']);
        $this->assertFalse($arguments[0]['tls_verify_peer_name']);
        $this->assertTrue($arguments[0]['tls_self_signed_allowed']);
        $this->assertEquals('/path/to/ca.pem', $arguments[0]['tls_ca_file']);
        $this->assertEquals('/path/to/ca/', $arguments[0]['tls_ca_path']);
        $this->assertEquals('/path/to/client.pem', $arguments[0]['tls_client_cert_file']);
        $this->assertEquals('/path/to/client.key', $arguments[0]['tls_client_cert_key_file']);
        $this->assertEquals('secret', $arguments[0]['tls_client_cert_key_passphrase']);
        $this->assertEquals(30, $arguments[0]['connect_timeout']);
    }

    public function testLoadWithMultipleConfigs(): void
    {
        $config1 = [
            'mqtt' => [
                'host' => 'mqtt1.example.com',
                'port' => 1883,
            ],
        ];

        $config2 = [
            'mqtt' => [
                'host' => 'mqtt2.example.com',
                'username' => 'user',
            ],
        ];

        $this->extension->load([$config1, $config2], $this->container);

        $definition = $this->container->getDefinition(MqttService::class);
        $arguments = $definition->getArguments();

        $this->assertEquals('mqtt2.example.com', $arguments[0]['host']);
        $this->assertEquals(1883, $arguments[0]['port']);
        $this->assertEquals('user', $arguments[0]['username']);
    }

    public function testLoadWithPartialConfiguration(): void
    {
        $config = [
            'mqtt' => [
                'host' => 'custom.host.com',
                'use_tls' => true,
            ],
        ];

        $this->extension->load([$config], $this->container);

        $definition = $this->container->getDefinition(MqttService::class);
        $arguments = $definition->getArguments();

        $this->assertEquals('custom.host.com', $arguments[0]['host']);
        $this->assertEquals(1883, $arguments[0]['port']);
        $this->assertEquals('symfony_mqtt_client', $arguments[0]['client_id']);
        $this->assertTrue($arguments[0]['use_tls']);
        $this->assertTrue($arguments[0]['tls_verify_peer']);
    }

    public function testLoadWithEmptyConfiguration(): void
    {
        $this->extension->load([], $this->container);

        $definition = $this->container->getDefinition(MqttService::class);
        $arguments = $definition->getArguments();

        $this->assertEquals('localhost', $arguments[0]['host']);
        $this->assertEquals(1883, $arguments[0]['port']);
        $this->assertEquals('symfony_mqtt_client', $arguments[0]['client_id']);
        $this->assertNull($arguments[0]['username']);
        $this->assertNull($arguments[0]['password']);
        $this->assertFalse($arguments[0]['use_tls']);
        $this->assertTrue($arguments[0]['tls_verify_peer']);
        $this->assertTrue($arguments[0]['tls_verify_peer_name']);
        $this->assertFalse($arguments[0]['tls_self_signed_allowed']);
        $this->assertNull($arguments[0]['tls_ca_file']);
        $this->assertNull($arguments[0]['tls_ca_path']);
        $this->assertNull($arguments[0]['tls_client_cert_file']);
        $this->assertNull($arguments[0]['tls_client_cert_key_file']);
        $this->assertNull($arguments[0]['tls_client_cert_key_passphrase']);
        $this->assertEquals(10, $arguments[0]['connect_timeout']);
    }

    public function testGetAlias(): void
    {
        $this->assertEquals('mattia_mqtt', $this->extension->getAlias());
    }

    public function testLoadWithTlsConfiguration(): void
    {
        $config = [
            'mqtt' => [
                'use_tls' => true,
                'tls_verify_peer' => false,
                'tls_verify_peer_name' => false,
                'tls_self_signed_allowed' => true,
                'tls_ca_file' => '/custom/ca.pem',
                'tls_ca_path' => '/custom/ca/',
                'tls_client_cert_file' => '/custom/client.pem',
                'tls_client_cert_key_file' => '/custom/client.key',
                'tls_client_cert_key_passphrase' => 'custom_secret',
            ],
        ];

        $this->extension->load([$config], $this->container);

        $definition = $this->container->getDefinition(MqttService::class);
        $arguments = $definition->getArguments();

        $this->assertTrue($arguments[0]['use_tls']);
        $this->assertFalse($arguments[0]['tls_verify_peer']);
        $this->assertFalse($arguments[0]['tls_verify_peer_name']);
        $this->assertTrue($arguments[0]['tls_self_signed_allowed']);
        $this->assertEquals('/custom/ca.pem', $arguments[0]['tls_ca_file']);
        $this->assertEquals('/custom/ca/', $arguments[0]['tls_ca_path']);
        $this->assertEquals('/custom/client.pem', $arguments[0]['tls_client_cert_file']);
        $this->assertEquals('/custom/client.key', $arguments[0]['tls_client_cert_key_file']);
        $this->assertEquals('custom_secret', $arguments[0]['tls_client_cert_key_passphrase']);
    }

    public function testServiceDefinitionIsPublic(): void
    {
        $this->extension->load([], $this->container);

        $definition = $this->container->getDefinition(MqttService::class);
        $this->assertTrue($definition->isPublic());
    }

    public function testLoggerReferenceUsesIgnoreOnInvalidReference(): void
    {
        $this->extension->load([], $this->container);

        $definition = $this->container->getDefinition(MqttService::class);
        $arguments = $definition->getArguments();

        $factoryReference = $arguments[1];
        $this->assertInstanceOf(Reference::class, $factoryReference);

        $this->assertEquals('Mattia\MqttBundle\Factory\MqttClientFactory', $factoryReference->__toString());

        $factoryDefinition = $this->container->getDefinition('Mattia\MqttBundle\Factory\MqttClientFactory');
        $factoryArguments = $factoryDefinition->getArguments();
        $loggerReference = $factoryArguments[0];
        $this->assertInstanceOf(Reference::class, $loggerReference);
        $this->assertEquals('monolog.logger.mqtt', $loggerReference->__toString());
    }
}

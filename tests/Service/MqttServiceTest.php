<?php

namespace Mattia\MqttBundle\Tests\Service;

use Mattia\MqttBundle\Contract\MqttClientInterface;
use Mattia\MqttBundle\Factory\MqttClientFactory;
use Mattia\MqttBundle\Service\MqttService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class MqttServiceTest extends TestCase
{
    /** @var MockObject&MqttClientInterface */
    private MockObject $mockClient;
    /** @var MockObject&MqttClientFactory */
    private MockObject $mockFactory;
    /** @var array<string, mixed> */
    private array $config;

    protected function setUp(): void
    {
        $this->mockClient = $this->createMock(MqttClientInterface::class);
        $this->mockFactory = $this->createMock(MqttClientFactory::class);

        $this->config = [
            'host' => 'localhost',
            'port' => 1883,
            'client_id' => 'test_client',
            'username' => 'test_user',
            'password' => 'test_pass',
            'use_tls' => false,
            'connect_timeout' => 10,
        ];
    }

    /**
     * @param array<string, mixed>|null $config
     */
    private function createMqttServiceWithMockedClient(array|null $config = null): MqttService
    {
        $config = $config ?? $this->config;

        $this->mockFactory
            ->expects($this->any())
            ->method('createClient')
            ->with($config)
            ->willReturn($this->mockClient);

        return new MqttService($config, $this->mockFactory);
    }

    public function testConstructorWithBasicConfig(): void
    {
        $service = $this->createMqttServiceWithMockedClient();

        $this->assertInstanceOf(MqttService::class, $service);
    }

    public function testConstructorWithTlsConfig(): void
    {
        $tlsConfig = array_merge($this->config, [
            'use_tls' => true,
            'tls_verify_peer' => true,
            'tls_verify_peer_name' => true,
            'tls_self_signed_allowed' => false,
            'tls_ca_file' => '/path/to/ca.pem',
            'tls_ca_path' => '/path/to/ca/',
            'tls_client_cert_file' => '/path/to/client.pem',
            'tls_client_cert_key_file' => '/path/to/client.key',
            'tls_client_cert_key_passphrase' => 'secret',
        ]);

        $service = $this->createMqttServiceWithMockedClient($tlsConfig);

        $this->assertInstanceOf(MqttService::class, $service);
    }

    public function testGetTlsConfiguration(): void
    {
        $tlsConfig = [
            'use_tls' => true,
            'tls_verify_peer' => false,
            'tls_verify_peer_name' => false,
            'tls_self_signed_allowed' => true,
            'tls_ca_file' => '/path/to/ca.pem',
            'tls_ca_path' => '/path/to/ca/',
            'tls_client_cert_file' => '/path/to/client.pem',
            'tls_client_cert_key_file' => '/path/to/client.key',
            'tls_client_cert_key_passphrase' => 'secret',
        ];

        $service = $this->createMqttServiceWithMockedClient(array_merge($this->config, $tlsConfig));

        $result = $service->getTlsConfiguration();

        $this->assertEquals($tlsConfig, $result);
    }

    public function testGetTlsConfigurationWithDefaults(): void
    {
        $service = $this->createMqttServiceWithMockedClient();

        $result = $service->getTlsConfiguration();

        $expected = [
            'use_tls' => false,
            'tls_verify_peer' => true,
            'tls_verify_peer_name' => true,
            'tls_self_signed_allowed' => false,
            'tls_ca_file' => null,
            'tls_ca_path' => null,
            'tls_client_cert_file' => null,
            'tls_client_cert_key_file' => null,
            'tls_client_cert_key_passphrase' => null,
        ];

        $this->assertEquals($expected, $result);
    }

    public function testPublishSuccess(): void
    {
        $this->mockClient
            ->expects($this->once())
            ->method('publish')
            ->with('test/topic', 'test message', 0, false);

        $service = $this->createMqttServiceWithMockedClient();
        $service->publish('test/topic', 'test message');
    }

    public function testPublishWithQosAndRetain(): void
    {
        $this->mockClient
            ->expects($this->once())
            ->method('publish')
            ->with('test/topic', 'test message', 1, true);

        $service = $this->createMqttServiceWithMockedClient();
        $service->publish('test/topic', 'test message', 1, true);
    }

    public function testPublishFailure(): void
    {
        $exception = new \Exception('Publish failed', 0);

        $this->mockClient
            ->expects($this->once())
            ->method('publish')
            ->willThrowException($exception);

        $service = $this->createMqttServiceWithMockedClient();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Publish failed');

        $service->publish('test/topic', 'test message');
    }

    public function testSubscribeSuccess(): void
    {
        $callback = function ($topic, $message, $retained): void {};

        $this->mockClient
            ->expects($this->once())
            ->method('subscribe')
            ->with('test/topic', $this->callback('is_callable'), 0);

        $service = $this->createMqttServiceWithMockedClient();
        $service->subscribe('test/topic', 0, $callback);
    }

    public function testSubscribeWithCallback(): void
    {
        $callbackCalled = false;
        $callback = function ($topic, $message, $retained) use (&$callbackCalled): void {
            $callbackCalled = true;
            $this->assertEquals('test/topic', $topic);
            $this->assertEquals('test message', $message);
            $this->assertFalse($retained);
        };

        $this->mockClient
            ->expects($this->once())
            ->method('subscribe')
            ->with('test/topic', $this->callback('is_callable'), 1)
            ->willReturnCallback(function ($topic, $callback, $qos): void {
                $callback('test/topic', 'test message', false);
            });

        $service = $this->createMqttServiceWithMockedClient();
        $service->subscribe('test/topic', 1, $callback);

        $this->assertTrue($callbackCalled);
    }

    public function testSubscribeFailure(): void
    {
        $exception = new \Exception('Subscribe failed', 0);

        $this->mockClient
            ->expects($this->once())
            ->method('subscribe')
            ->willThrowException($exception);

        $service = $this->createMqttServiceWithMockedClient();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Subscribe failed');

        $service->subscribe('test/topic');
    }

    public function testUnsubscribeSuccess(): void
    {
        $this->mockClient
            ->expects($this->once())
            ->method('unsubscribe')
            ->with('test/topic');

        $service = $this->createMqttServiceWithMockedClient();
        $service->unsubscribe('test/topic');
    }

    public function testUnsubscribeFailure(): void
    {
        $exception = new \Exception('Unsubscribe failed', 0);

        $this->mockClient
            ->expects($this->once())
            ->method('unsubscribe')
            ->willThrowException($exception);

        $service = $this->createMqttServiceWithMockedClient();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Unsubscribe failed');

        $service->unsubscribe('test/topic');
    }

    public function testIsConnected(): void
    {
        $this->mockClient
            ->expects($this->once())
            ->method('isConnected')
            ->willReturn(true);

        $service = $this->createMqttServiceWithMockedClient();
        $service->getClient();

        $this->assertTrue($service->isConnected());
    }

    public function testIsNotConnected(): void
    {
        $this->mockClient
            ->expects($this->once())
            ->method('isConnected')
            ->willReturn(false);

        $service = $this->createMqttServiceWithMockedClient();
        $service->getClient();

        $this->assertFalse($service->isConnected());
    }

    public function testDisconnectSuccess(): void
    {
        $this->mockClient
            ->expects($this->once())
            ->method('disconnect');

        $service = $this->createMqttServiceWithMockedClient();
        $service->getClient();
        $service->disconnect();
    }

    public function testDisconnectFailure(): void
    {
        $exception = new \Exception('Disconnect failed', 0);

        $this->mockClient
            ->expects($this->once())
            ->method('disconnect')
            ->willThrowException($exception);

        $service = $this->createMqttServiceWithMockedClient();
        $service->getClient();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Disconnect failed');

        $service->disconnect();
    }

    public function testGetClient(): void
    {
        $service = $this->createMqttServiceWithMockedClient();

        $this->assertSame($this->mockClient, $service->getClient());
    }

    public function testPublishJsonSuccess(): void
    {
        $data = ['key' => 'value', 'number' => 123];
        $expectedJson = json_encode($data, \JSON_THROW_ON_ERROR);

        $this->mockClient
            ->expects($this->once())
            ->method('publish')
            ->with('test/topic', $expectedJson, 0, false);

        $service = $this->createMqttServiceWithMockedClient();
        $service->publishJson('test/topic', $data);
    }

    public function testPublishJsonWithQosAndRetain(): void
    {
        $data = ['key' => 'value'];
        $expectedJson = json_encode($data, \JSON_THROW_ON_ERROR);

        $this->mockClient
            ->expects($this->once())
            ->method('publish')
            ->with('test/topic', $expectedJson, 1, true);

        $service = $this->createMqttServiceWithMockedClient();
        $service->publishJson('test/topic', $data, 1, true);
    }

    public function testPublishJsonWithInvalidData(): void
    {
        $data = [];
        $data['self'] = &$data;

        $service = $this->createMqttServiceWithMockedClient();

        $this->expectException(\JsonException::class);
        $service->publishJson('test/topic', $data);
    }

    public function testSubscribeJsonSuccess(): void
    {
        $callbackCalled = false;
        $callback = function ($topic, $data, $retained) use (&$callbackCalled): void {
            $callbackCalled = true;
            $this->assertEquals('test/topic', $topic);
            $this->assertEquals(['key' => 'value'], $data);
            $this->assertFalse($retained);
        };

        $this->mockClient
            ->expects($this->once())
            ->method('subscribe')
            ->with('test/topic', $this->callback('is_callable'), 0)
            ->willReturnCallback(function ($topic, $callback, $qos): void {
                $callback('test/topic', json_encode(['key' => 'value']), false);
            });

        $service = $this->createMqttServiceWithMockedClient();
        $service->subscribeJson('test/topic', 0, $callback);

        $this->assertTrue($callbackCalled);
    }

    public function testSubscribeJsonWithInvalidJson(): void
    {
        $this->mockClient
            ->expects($this->once())
            ->method('subscribe')
            ->with('test/topic', $this->callback('is_callable'), 0)
            ->willReturnCallback(function ($topic, $callback, $qos): void {
                $callback('test/topic', 'invalid json', false);
            });

        $service = $this->createMqttServiceWithMockedClient();
        $service->subscribeJson('test/topic');
    }

    public function testSubscribeJsonWithoutCallback(): void
    {
        $this->mockClient
            ->expects($this->once())
            ->method('subscribe')
            ->with('test/topic', $this->callback('is_callable'), 0)
            ->willReturnCallback(function ($topic, $callback, $qos): void {
                $callback('test/topic', json_encode(['key' => 'value']), false);
            });

        $service = $this->createMqttServiceWithMockedClient();

        $service->subscribeJson('test/topic');
    }
}

<?php

namespace Mattia\MqttBundle\Tests\Integration;

use Mattia\MqttBundle\MattiaMqttBundle;
use Mattia\MqttBundle\Service\MqttService;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\BundleInterface;
use Symfony\Component\HttpKernel\Kernel;

class BundleIntegrationTest extends TestCase
{
    /** @var callable|null */
    private $originalExceptionHandler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalExceptionHandler = set_exception_handler(null);
    }

    protected function tearDown(): void
    {
        if (null !== $this->originalExceptionHandler) {
            set_exception_handler($this->originalExceptionHandler);
        } else {
            restore_exception_handler();
        }

        parent::tearDown();
    }

    public function testBundleCanBeInstantiated(): void
    {
        $bundle = new MattiaMqttBundle();

        $this->assertInstanceOf(MattiaMqttBundle::class, $bundle);
        $this->assertInstanceOf(BundleInterface::class, $bundle);
    }

    public function testBundleName(): void
    {
        $bundle = new MattiaMqttBundle();

        $this->assertEquals('MattiaMqttBundle', $bundle->getName());
    }

    public function testBundlePath(): void
    {
        $bundle = new MattiaMqttBundle();

        $this->assertDirectoryExists($bundle->getPath());
    }

    public function testBundleNamespace(): void
    {
        $bundle = new MattiaMqttBundle();

        $this->assertEquals('Mattia\MqttBundle', $bundle->getNamespace());
    }

    public function testBundleContainerExtension(): void
    {
        $bundle = new MattiaMqttBundle();

        $this->assertInstanceOf(
            \Mattia\MqttBundle\DependencyInjection\MattiaMqttExtension::class,
            $bundle->getContainerExtension(),
        );
    }

    public function testBundleWithKernel(): void
    {
        $kernel = new TestKernel([
            'mattia_mqtt' => [
                'mqtt' => [
                    'host' => 'test.invalid',
                    'port' => 1883,
                    'client_id' => 'test_client',
                ],
            ],
        ]);
        $bundle = new MattiaMqttBundle();

        $kernel->addBundle($bundle);
        $kernel->boot();

        try {
            $container = $kernel->getContainer();

            $this->assertTrue($container->has(MqttService::class));

            $mqttService = $container->get(MqttService::class);
            $this->assertInstanceOf(MqttService::class, $mqttService);

            $this->assertFalse($mqttService->isConnected());
        } finally {
            $kernel->shutdown();
        }
    }

    public function testBundleWithCustomConfiguration(): void
    {
        $kernel = new TestKernel([
            'mattia_mqtt' => [
                'mqtt' => [
                    'host' => 'test.invalid',
                    'port' => 8883,
                    'client_id' => 'integration_test_client',
                    'username' => 'test_user',
                    'password' => 'test_password',
                    'use_tls' => true,
                    'connect_timeout' => 30,
                ],
            ],
        ]);

        $bundle = new MattiaMqttBundle();
        $kernel->addBundle($bundle);
        $kernel->boot();

        try {
            $container = $kernel->getContainer();

            $this->assertTrue($container->has(MqttService::class));

            $mqttService = $container->get(MqttService::class);
            $this->assertInstanceOf(MqttService::class, $mqttService);

            $tlsConfig = $mqttService->getTlsConfiguration();
            $this->assertTrue($tlsConfig['use_tls'], 'TLS should be enabled in custom configuration');

            $this->assertFalse($mqttService->isConnected());
        } finally {
            $kernel->shutdown();
        }
    }

    public function testBundleWithMinimalConfiguration(): void
    {
        $kernel = new TestKernel([]);

        $bundle = new MattiaMqttBundle();
        $kernel->addBundle($bundle);
        $kernel->boot();

        try {
            $container = $kernel->getContainer();

            $this->assertTrue($container->has(MqttService::class));

            $mqttService = $container->get(MqttService::class);
            $this->assertInstanceOf(MqttService::class, $mqttService);

            $tlsConfig = $mqttService->getTlsConfiguration();
            $this->assertFalse($tlsConfig['use_tls']);

            $this->assertFalse($mqttService->isConnected());
        } finally {
            $kernel->shutdown();
        }
    }
}

class TestKernel extends Kernel
{
    /** @var array<string, mixed> */
    private array $configs = [];
    /** @var array<BundleInterface> */
    private array $additionalBundles = [];

    /**
     * @param array<string, mixed> $configs
     */
    public function __construct(array $configs = [])
    {
        parent::__construct('test', true);
        $this->configs = $configs;
    }

    public function addBundle(BundleInterface $bundle): void
    {
        $this->additionalBundles[] = $bundle;
    }

    /**
     * @return array<BundleInterface>
     */
    public function registerBundles(): array
    {
        return array_merge([
            new FrameworkBundle(),
        ], $this->additionalBundles);
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(function (ContainerBuilder $container): void {
            $container->loadFromExtension('framework', [
                'secret' => 'test_secret',
                'test' => true,
            ]);

            $container->register('logger', 'Psr\Log\NullLogger');

            if (!empty($this->configs)) {
                foreach ($this->configs as $extension => $config) {
                    $container->loadFromExtension($extension, $config);
                }
            }
        });
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir().'/mattia_mqtt_bundle_test_cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/mattia_mqtt_bundle_test_logs';
    }

    public function shutdown(): void
    {
        parent::shutdown();

        $cacheDir = $this->getCacheDir();
        $logDir = $this->getLogDir();

        if (is_dir($cacheDir)) {
            $this->removeDirectory($cacheDir);
        }

        if (is_dir($logDir)) {
            $this->removeDirectory($logDir);
        }
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir.\DIRECTORY_SEPARATOR.$file;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}

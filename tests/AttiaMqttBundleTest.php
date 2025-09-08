<?php

namespace Attia\MqttBundle\Tests;

use Attia\MqttBundle\AttiaMqttBundle;
use Attia\MqttBundle\DependencyInjection\AttiaMqttExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\BundleInterface;

class AttiaMqttBundleTest extends TestCase
{
    public function testBundleImplementsBundleInterface(): void
    {
        $bundle = new AttiaMqttBundle();

        $this->assertInstanceOf(BundleInterface::class, $bundle);
    }

    public function testBundleName(): void
    {
        $bundle = new AttiaMqttBundle();

        $this->assertEquals('AttiaMqttBundle', $bundle->getName());
    }

    public function testBundleNamespace(): void
    {
        $bundle = new AttiaMqttBundle();

        $this->assertEquals('Attia\MqttBundle', $bundle->getNamespace());
    }

    public function testBundlePath(): void
    {
        $bundle = new AttiaMqttBundle();

        $path = $bundle->getPath();

        $this->assertDirectoryExists($path);
        $this->assertStringEndsWith('MqttBundle', $path);
    }

    public function testBundleContainerExtension(): void
    {
        $bundle = new AttiaMqttBundle();

        $extension = $bundle->getContainerExtension();

        $this->assertInstanceOf(AttiaMqttExtension::class, $extension);
    }

    public function testBundleContainerExtensionAlias(): void
    {
        $bundle = new AttiaMqttBundle();

        $extension = $bundle->getContainerExtension();

        $this->assertNotNull($extension);
        $this->assertEquals('attia_mqtt', $extension->getAlias());
    }

    public function testBundleBuild(): void
    {
        $bundle = new AttiaMqttBundle();
        $container = new ContainerBuilder();

        $bundle->build($container);

        $this->addToAssertionCount(1);
    }

    public function testBundleBoot(): void
    {
        $bundle = new AttiaMqttBundle();

        $bundle->boot();

        $this->addToAssertionCount(1);
    }

    public function testBundleShutdown(): void
    {
        $bundle = new AttiaMqttBundle();

        $bundle->shutdown();

        $this->addToAssertionCount(1);
    }

    public function testBundleParentClass(): void
    {
        $bundle = new AttiaMqttBundle();

        $this->assertInstanceOf(\Symfony\Component\HttpKernel\Bundle\Bundle::class, $bundle);
    }
}

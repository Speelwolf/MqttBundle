<?php

namespace Mattia\MqttBundle\Tests;

use Mattia\MqttBundle\DependencyInjection\MattiaMqttExtension;
use Mattia\MqttBundle\MattiaMqttBundle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\BundleInterface;

class MattiaMqttBundleTest extends TestCase
{
    public function testBundleImplementsBundleInterface(): void
    {
        $bundle = new MattiaMqttBundle();

        $this->assertInstanceOf(BundleInterface::class, $bundle);
    }

    public function testBundleName(): void
    {
        $bundle = new MattiaMqttBundle();

        $this->assertEquals('MattiaMqttBundle', $bundle->getName());
    }

    public function testBundleNamespace(): void
    {
        $bundle = new MattiaMqttBundle();

        $this->assertEquals('Mattia\MqttBundle', $bundle->getNamespace());
    }

    public function testBundlePath(): void
    {
        $bundle = new MattiaMqttBundle();

        $path = $bundle->getPath();

        $this->assertDirectoryExists($path);
        $this->assertStringEndsWith('MqttBundle', $path);
    }

    public function testBundleContainerExtension(): void
    {
        $bundle = new MattiaMqttBundle();

        $extension = $bundle->getContainerExtension();

        $this->assertInstanceOf(MattiaMqttExtension::class, $extension);
    }

    public function testBundleContainerExtensionAlias(): void
    {
        $bundle = new MattiaMqttBundle();

        $extension = $bundle->getContainerExtension();

        $this->assertNotNull($extension);
        $this->assertEquals('mattia_mqtt', $extension->getAlias());
    }

    public function testBundleBuild(): void
    {
        $bundle = new MattiaMqttBundle();
        $container = new ContainerBuilder();

        $bundle->build($container);

        $this->addToAssertionCount(1);
    }

    public function testBundleBoot(): void
    {
        $bundle = new MattiaMqttBundle();

        $bundle->boot();

        $this->addToAssertionCount(1);
    }

    public function testBundleShutdown(): void
    {
        $bundle = new MattiaMqttBundle();

        $bundle->shutdown();

        $this->addToAssertionCount(1);
    }

    public function testBundleParentClass(): void
    {
        $bundle = new MattiaMqttBundle();

        $this->assertInstanceOf(\Symfony\Component\HttpKernel\Bundle\Bundle::class, $bundle);
    }
}

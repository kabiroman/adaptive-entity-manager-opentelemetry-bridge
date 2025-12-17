<?php

declare(strict_types=1);

namespace Kabiroman\AdaptiveEntityManagerOpenTelemetryBridge\Tests\Unit\DependencyInjection;

use Kabiroman\AdaptiveEntityManagerOpenTelemetryBridge\DependencyInjection\AdaptiveEntityManagerOpenTelemetryBridgeExtension;
use Kabiroman\AdaptiveEntityManagerOpenTelemetryBridge\EventSubscriber\EntityPersistenceTracingSubscriber;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class ExtensionTest extends TestCase
{
    public function testLoadSetsEnabledParameter(): void
    {
        $container = new ContainerBuilder();
        $extension = new AdaptiveEntityManagerOpenTelemetryBridgeExtension();

        $extension->load([['enabled' => false]], $container);

        $this->assertFalse($container->getParameter('adaptive_entity_manager_opentelemetry_bridge.enabled'));
    }

    public function testLoadSetsManagerNamespacesParameter(): void
    {
        $namespaces = ['sales' => 'App\\Domain\\Sales\\'];
        $container = new ContainerBuilder();
        $extension = new AdaptiveEntityManagerOpenTelemetryBridgeExtension();

        $extension->load([['manager_namespaces' => $namespaces]], $container);

        $this->assertSame($namespaces, $container->getParameter('adaptive_entity_manager_opentelemetry_bridge.manager_namespaces'));
    }

    public function testServicesFileIsLoaded(): void
    {
        $container = new ContainerBuilder();
        $extension = new AdaptiveEntityManagerOpenTelemetryBridgeExtension();

        $extension->load([[]], $container);

        $this->assertTrue($container->hasDefinition(EntityPersistenceTracingSubscriber::class));
    }

    public function testExtensionAlias(): void
    {
        $extension = new AdaptiveEntityManagerOpenTelemetryBridgeExtension();

        $this->assertSame('adaptive_entity_manager_open_telemetry_bridge', $extension->getAlias());
    }

    public function testLoadWithDefaultConfiguration(): void
    {
        $container = new ContainerBuilder();
        $extension = new AdaptiveEntityManagerOpenTelemetryBridgeExtension();

        $extension->load([[]], $container);

        $this->assertTrue($container->getParameter('adaptive_entity_manager_opentelemetry_bridge.enabled'));
        $this->assertSame([], $container->getParameter('adaptive_entity_manager_opentelemetry_bridge.manager_namespaces'));
    }
}


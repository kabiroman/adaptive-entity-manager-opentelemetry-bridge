<?php

declare(strict_types=1);

namespace Kabiroman\AdaptiveEntityManagerOpenTelemetryBridge\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

class AdaptiveEntityManagerOpenTelemetryBridgeExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $container->setParameter('adaptive_entity_manager_opentelemetry_bridge.enabled', $config['enabled']);
        $container->setParameter('adaptive_entity_manager_opentelemetry_bridge.manager_namespaces', $config['manager_namespaces']);

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');
    }
}

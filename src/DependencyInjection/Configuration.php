<?php

declare(strict_types=1);

namespace Kabiroman\AdaptiveEntityManagerOpenTelemetryBridge\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('adaptive_entity_manager_opentelemetry_bridge');
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->booleanNode('enabled')->defaultTrue()->end()
                ->arrayNode('manager_namespaces')
                    ->validate()
                        ->ifTrue(fn (array $namespaces): bool => (bool) array_filter(
                            $namespaces,
                            static fn (string $namespace): bool => trim($namespace, '\\') === ''
                        ))
                        ->thenInvalid('Manager namespaces cannot be empty or contain only backslashes.')
                    ->end()
                    ->scalarPrototype()->end()
                    ->defaultValue([])
                ->end()
            ->end();

        return $treeBuilder;
    }
}

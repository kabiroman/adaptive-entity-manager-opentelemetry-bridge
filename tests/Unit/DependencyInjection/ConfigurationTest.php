<?php

declare(strict_types=1);

namespace Kabiroman\AdaptiveEntityManagerOpenTelemetryBridge\Tests\Unit\DependencyInjection;

use Kabiroman\AdaptiveEntityManagerOpenTelemetryBridge\DependencyInjection\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

class ConfigurationTest extends TestCase
{
    private function process(array $configs): array
    {
        $processor = new Processor();

        return $processor->processConfiguration(new Configuration(), $configs);
    }

    public function testDefaultValues(): void
    {
        $config = $this->process([[]]);

        $this->assertTrue($config['enabled']);
        $this->assertSame([], $config['manager_namespaces']);
    }

    public function testValidNamespaceConfiguration(): void
    {
        $value = [
            'sales' => 'App\\Domain\\Sales\\',
            'legacy' => 'App\\Domain\\Legacy\\',
        ];

        $config = $this->process([['manager_namespaces' => $value]]);

        $this->assertSame($value, $config['manager_namespaces']);
    }

    public function testMultipleManagerNamespaces(): void
    {
        $value = [
            'sales' => 'App\\Domain\\Sales\\',
            'legacy' => 'App\\Domain\\Legacy\\',
            'other' => 'App\\Domain\\Other\\',
        ];

        $config = $this->process([['manager_namespaces' => $value]]);

        $this->assertSame($value, $config['manager_namespaces']);
    }

    public function testEmptyNamespaceThrowsException(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process([['manager_namespaces' => ['sales' => '\\', 'empty' => '']]]);
    }

    public function testEnabledCanBeDisabled(): void
    {
        $config = $this->process([['enabled' => false]]);

        $this->assertFalse($config['enabled']);
    }
}


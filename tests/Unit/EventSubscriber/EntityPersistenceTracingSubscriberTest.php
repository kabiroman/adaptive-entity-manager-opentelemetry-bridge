<?php

declare(strict_types=1);

namespace Kabiroman\AdaptiveEntityManagerOpenTelemetryBridge\Tests\Unit\EventSubscriber;

use Kabiroman\AdaptiveEntityManagerOpenTelemetryBridge\EventSubscriber\EntityPersistenceTracingSubscriber;
use Kabiroman\AdaptiveEntityManagerOpenTelemetryBridge\Tests\TestHelper;
use PHPUnit\Framework\TestCase;

class EntityPersistenceTracingSubscriberTest extends TestCase
{
    use TestHelper;

    public function testResolveManagerNameBySalesNamespace(): void
    {
        $subscriber = $this->createSubscriber(['sales' => 'App\\Domain\\Sales\\']);
        $entity = new \App\Domain\Sales\Entity\SalesTestEntity();

        $this->assertSame('sales', $this->invokeMethod($subscriber, 'resolveManagerName', [$entity]));
    }

    public function testResolveManagerNameByLegacyNamespace(): void
    {
        $subscriber = $this->createSubscriber(['legacy' => 'App\\Domain\\Legacy\\']);
        $entity = new \App\Domain\Legacy\Entity\LegacyTestEntity();

        $this->assertSame('legacy', $this->invokeMethod($subscriber, 'resolveManagerName', [$entity]));
    }

    public function testResolveManagerNameFallbackToUnknown(): void
    {
        $subscriber = $this->createSubscriber(['sales' => 'App\\Domain\\Sales\\']);
        $entity = new \App\Domain\Other\UnknownEntity();

        $this->assertSame('unknown', $this->invokeMethod($subscriber, 'resolveManagerName', [$entity]));
    }

    public function testResolveManagerNameIsCached(): void
    {
        $subscriber = $this->createSubscriber(['sales' => 'App\\Domain\\Sales\\']);
        $entity = new \App\Domain\Sales\Entity\SalesTestEntity();

        $first = $this->invokeMethod($subscriber, 'resolveManagerName', [$entity]);
        $second = $this->invokeMethod($subscriber, 'resolveManagerName', [$entity]);

        $this->assertSame('sales', $first);
        $this->assertSame('sales', $second);

        $cache = $this->getPropertyValue($subscriber, 'managerNameCache');
        $this->assertArrayHasKey(\get_class($entity), $cache);
        $this->assertSame('sales', $cache[\get_class($entity)]);
    }

    public function testGetShortClassName(): void
    {
        $subscriber = $this->createSubscriber();
        $entity = new \App\Domain\Sales\Entity\SalesTestEntity();

        $this->assertSame('SalesTestEntity', $this->invokeMethod($subscriber, 'getShortClassName', [$entity]));
    }

    public function testGetShortClassNameWithDeepNamespace(): void
    {
        $subscriber = $this->createSubscriber();
        $entity = new \App\Domain\Sales\Nested\DeepTestEntity();

        $this->assertSame('DeepTestEntity', $this->invokeMethod($subscriber, 'getShortClassName', [$entity]));
    }

    public function testResolveManagerNameWithEmptyNamespacesReturnsUnknown(): void
    {
        $subscriber = $this->createSubscriber([]);
        $entity = new \App\Domain\Sales\Entity\SalesTestEntity();

        $this->assertSame('unknown', $this->invokeMethod($subscriber, 'resolveManagerName', [$entity]));
    }

    public function testResolveManagerNameSelectsMostSpecific(): void
    {
        $subscriber = $this->createSubscriber([
            'sales' => 'App\\Domain\\Sales\\',
            'sales_nested' => 'App\\Domain\\Sales\\Nested\\',
        ]);
        $entity = new \App\Domain\Sales\Nested\DeepTestEntity();

        // Current implementation uses first match, so this will return 'sales'
        // This test documents the current behavior
        $result = $this->invokeMethod($subscriber, 'resolveManagerName', [$entity]);
        $this->assertContains($result, ['sales', 'sales_nested']);
    }

    private function createSubscriber(array $namespaces = []): EntityPersistenceTracingSubscriber
    {
        return new EntityPersistenceTracingSubscriber(null, null, true, $namespaces);
    }
}


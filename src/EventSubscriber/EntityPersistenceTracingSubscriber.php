<?php

declare(strict_types=1);

namespace Kabiroman\AdaptiveEntityManagerOpenTelemetryBridge\EventSubscriber;

use Kabiroman\AdaptiveEntityManagerBundle\Event\PrePersistEntityEvent;
use Kabiroman\AdaptiveEntityManagerBundle\Event\PostPersistEntityEvent;
use Kabiroman\AdaptiveEntityManagerBundle\Event\PreUpdateEntityEvent;
use Kabiroman\AdaptiveEntityManagerBundle\Event\PostUpdateEntityEvent;
use Kabiroman\AdaptiveEntityManagerBundle\Event\PreRemoveEntityEvent;
use Kabiroman\AdaptiveEntityManagerBundle\Event\PostRemoveEntityEvent;
use OpenTelemetry\API\Trace\SpanInterface;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\StatusCode;
use OpenTelemetry\API\Trace\TracerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class EntityPersistenceTracingSubscriber implements EventSubscriberInterface
{
    private array $activeSpans = [];
    private array $managerNameCache = [];

    public function __construct(
        private readonly ?TracerInterface $tracer = null,
        private readonly ?LoggerInterface $logger = null,
        private readonly bool $enabled = true,
        private readonly array $managerNamespaces = []
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            PrePersistEntityEvent::class => ['onPrePersist', 100],
            PostPersistEntityEvent::class => ['onPostPersist', 100],
            PreUpdateEntityEvent::class => ['onPreUpdate', 100],
            PostUpdateEntityEvent::class => ['onPostUpdate', 100],
            PreRemoveEntityEvent::class => ['onPreRemove', 100],
            PostRemoveEntityEvent::class => ['onPostRemove', 100],
        ];
    }

    public function onPrePersist(PrePersistEntityEvent $event): void
    {
        if (!$this->enabled || !$this->tracer) {
            return;
        }

        $entity = $event->getEntity();
        $entityClass = $this->getShortClassName($entity);
        $managerName = $this->resolveManagerName($entity);

        $span = $this->tracer->spanBuilder("aem.persist.{$entityClass}")
            ->setSpanKind(SpanKind::KIND_INTERNAL)
            ->startSpan();

        $span->setAttributes([
            'aem.operation' => 'persist',
            'aem.entity.class' => get_class($entity),
            'aem.entity.short_class' => $entityClass,
            'aem.manager' => $managerName,
            'component' => 'adaptive-entity-manager',
        ]);

        $this->activeSpans[spl_object_id($entity)] = $span;
        $span->activate();

        $this->logger?->debug('[AEM-OTEL] Started persist span', [
            'entity' => $entityClass,
            'manager' => $managerName,
        ]);
    }

    public function onPostPersist(PostPersistEntityEvent $event): void
    {
        if (!$this->enabled || !$this->tracer) {
            return;
        }

        $entity = $event->getEntity();
        $objectId = spl_object_id($entity);

        if (!isset($this->activeSpans[$objectId])) {
            return;
        }

        $span = $this->activeSpans[$objectId];

        if (method_exists($entity, 'getId')) {
            $span->setAttribute('aem.entity.id', (string)$entity->getId());
        }

        $span->setStatus(StatusCode::STATUS_OK);
        $span->addEvent('aem.entity.persisted');
        $span->end();

        unset($this->activeSpans[$objectId]);

        $this->logger?->debug('[AEM-OTEL] Completed persist span', [
            'entity' => $this->getShortClassName($entity),
        ]);
    }

    public function onPreUpdate(PreUpdateEntityEvent $event): void
    {
        if (!$this->enabled || !$this->tracer) {
            return;
        }

        $entity = $event->getEntity();
        $entityClass = $this->getShortClassName($entity);
        $managerName = $this->resolveManagerName($entity);

        $span = $this->tracer->spanBuilder("aem.update.{$entityClass}")
            ->setSpanKind(SpanKind::KIND_INTERNAL)
            ->startSpan();

        $span->setAttributes([
            'aem.operation' => 'update',
            'aem.entity.class' => get_class($entity),
            'aem.entity.short_class' => $entityClass,
            'aem.manager' => $managerName,
            'component' => 'adaptive-entity-manager',
        ]);

        if (method_exists($entity, 'getId')) {
            $span->setAttribute('aem.entity.id', (string)$entity->getId());
        }

        if (method_exists($event, 'getChangeSet')) {
            $changeSet = $event->getChangeSet();
            $span->setAttribute('aem.entity.changed_fields', implode(',', array_keys($changeSet)));
            $span->setAttribute('aem.entity.changed_fields_count', count($changeSet));
        }

        $this->activeSpans[spl_object_id($entity)] = $span;
        $span->activate();
    }

    public function onPostUpdate(PostUpdateEntityEvent $event): void
    {
        if (!$this->enabled || !$this->tracer) {
            return;
        }

        $entity = $event->getEntity();
        $objectId = spl_object_id($entity);

        if (!isset($this->activeSpans[$objectId])) {
            return;
        }

        $span = $this->activeSpans[$objectId];
        $span->setStatus(StatusCode::STATUS_OK);
        $span->addEvent('aem.entity.updated');
        $span->end();

        unset($this->activeSpans[$objectId]);
    }

    public function onPreRemove(PreRemoveEntityEvent $event): void
    {
        if (!$this->enabled || !$this->tracer) {
            return;
        }

        $entity = $event->getEntity();
        $entityClass = $this->getShortClassName($entity);
        $managerName = $this->resolveManagerName($entity);

        $span = $this->tracer->spanBuilder("aem.remove.{$entityClass}")
            ->setSpanKind(SpanKind::KIND_INTERNAL)
            ->startSpan();

        $span->setAttributes([
            'aem.operation' => 'remove',
            'aem.entity.class' => get_class($entity),
            'aem.entity.short_class' => $entityClass,
            'aem.manager' => $managerName,
            'component' => 'adaptive-entity-manager',
        ]);

        if (method_exists($entity, 'getId')) {
            $span->setAttribute('aem.entity.id', (string)$entity->getId());
        }

        $this->activeSpans[spl_object_id($entity)] = $span;
        $span->activate();

        $this->logger?->debug('[AEM-OTEL] Started remove span', [
            'entity' => $entityClass,
            'manager' => $managerName,
        ]);
    }

    public function onPostRemove(PostRemoveEntityEvent $event): void
    {
        if (!$this->enabled || !$this->tracer) {
            return;
        }

        $entity = $event->getEntity();
        $objectId = spl_object_id($entity);

        if (!isset($this->activeSpans[$objectId])) {
            return;
        }

        $span = $this->activeSpans[$objectId];
        $span->setStatus(StatusCode::STATUS_OK);
        $span->addEvent('aem.entity.removed');
        $span->end();

        unset($this->activeSpans[$objectId]);
    }

    private function getShortClassName(object $entity): string
    {
        $class = get_class($entity);
        $parts = explode('\\', $class);
        return end($parts);
    }

    public function __destruct()
    {
        foreach ($this->activeSpans as $span) {
            if ($span instanceof SpanInterface) {
                $span->end();
            }
        }
    }

    private function resolveManagerName(object $entity): string
    {
        $entityClass = get_class($entity);

        if (isset($this->managerNameCache[$entityClass])) {
            return $this->managerNameCache[$entityClass];
        }

        foreach ($this->managerNamespaces as $managerName => $namespace) {
            $normalized = trim($namespace, '\\');
            if ($normalized === '') {
                continue;
            }

            $prefix = $normalized . '\\';
            if (str_starts_with($entityClass, $prefix)) {
                return $this->managerNameCache[$entityClass] = $managerName;
            }
        }

        return $this->managerNameCache[$entityClass] = 'unknown';
    }
}

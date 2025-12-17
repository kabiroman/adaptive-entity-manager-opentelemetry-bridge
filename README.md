# Adaptive Entity Manager OpenTelemetry Bridge

Симфони-бандл, который автоматически создает OpenTelemetry спаны для операций `persist`, `update`, `remove` из `kabiroman/adaptive-entity-manager-bundle` и разрешает менеджеры по namespace.

## Installation

```bash
composer require kabiroman/adaptive-entity-manager-opentelemetry-bridge
```

Подключите бандл в `config/bundles.php` и настройте OTLP экспортер/SDK, если его еще нет.

## Configuration

Поддерживаемая структура конфига (`config/packages/adaptive_entity_manager_opentelemetry_bridge.yaml`):

```yaml
adaptive_entity_manager_opentelemetry_bridge:
    enabled: true
    manager_namespaces:
        sales: 'App\Domain\Sales\'
        legacy: 'App\Domain\Legacy\'
```

- `enabled` — включает/отключает трейсинг.
- `manager_namespaces` — ключи используются как имена менеджеров, а значения сравниваются как префиксы класса сущности (чувствительны к namespace).

## Usage

Сервис `EntityPersistenceTracingSubscriber` подписан на события жизненного цикла `AdaptiveEntityManager`. Благодаря автоконфигурации он получает `TracerInterface`, `LoggerInterface` (если они зарегистрированы), флаг `enabled` и `manager_namespaces` из параметров.

### Span naming

Каждый span именуется по шаблону:

```
aem.{operation}.{EntityShortName}
```

Примеры:

- `aem.persist.User`
- `aem.update.Order`
- `aem.remove\Product`

### Span attributes

- `aem.operation`: persist/update/remove
- `aem.entity.class`: Полное имя класса
- `aem.entity.short_class`: Краткое имя класса
- `aem.entity.id`: значение `getId()` (если есть)
- `aem.manager`: определенный по namespace или `unknown`
- `aem.entity.changed_fields` and `aem.entity.changed_fields_count` для update
- `component`: `adaptive-entity-manager`

### Events

- `aem.entity.persisted` — после `persist`
- `aem.entity.updated` — после `update`
- `aem.entity.removed` — после `remove`

## Troubleshooting

### Спаны не появляются в Jaeger/Tempo

1. Убедитесь, что `TracerInterface` зарегистрирован:
   ```bash
   php bin/console debug:container TracerInterface
   ```
2. Проверьте, что подписчик и bundle загружены:
   ```bash
   php bin/console debug:container EntityPersistenceTracingSubscriber
   ```
3. Проверьте, какая конфигурация считывается:
   ```bash
   php bin/console debug:config adaptive_entity_manager_opentelemetry_bridge
   ```
4. Включите debug-логи:
   ```yaml
   monolog:
       handlers:
           main:
               level: debug
   ```

### `aem.manager` всегда `unknown`

Проверьте, что namespace в конфигурации точно совпадает с namespace сущностей:

```yaml
manager_namespaces:
    sales: 'App\Domain\Sales\'  # Должен совпадать с namespace entity
```

- `App\Domain\Sales\Entity\User` ✅
- `App\Entity\Sales\User` ❌ (namespace отличается)

## Jaeger / Tempo / OTLP

Поскольку бандл работает через `OpenTelemetry\API\Trace\TracerInterface`, экспорт и выбор экспортеров происходит вне бандла (например, `OpenTelemetry\SDK`, `OTLP exporter`). Убедитесь, что в вашем приложении зарегистрирован `TracerInterface`.

## Graceful degradation

- Без `TracerInterface` спаны не создаются.
- Если `enabled` = `false`, подписчик ничего не делает.
- Если `manager_namespaces` не подключены, менеджер будет `unknown`.
- Логгер используется только для дебага (пакет работает без него).

## Примеры

Минимальный конфиг:

```yaml
adaptive_entity_manager_opentelemetry_bridge:
    enabled: '%env(bool:OTEL_ENABLED)%'
    manager_namespaces:
        sales: 'App\Domain\Sales\'
```

В Jaeger/Tempo появятся спаны `aem.persist.User` и `aem.update.Order` с атрибутами manager, entity class и id.


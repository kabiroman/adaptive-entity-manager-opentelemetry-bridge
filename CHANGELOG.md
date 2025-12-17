# Changelog

## [1.0.0] - 2025-12-17

### Added
- Initial release of the Adaptive Entity Manager OpenTelemetry Bridge
- `EntityPersistenceTracingSubscriber` with span creation for persist/update/remove operations and graceful degradation
- Configuration + DI extension exposing `enabled` flag and `manager_namespaces`
- Manager namespace resolution with caching

### Features
- Automatic span naming (`aem.{operation}.{EntityShortName}`)
- Span attributes for entity class/id/manager/op fields + changed fields tracking
- Debug logging hooks for span lifecycle


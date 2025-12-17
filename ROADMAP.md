# Roadmap

## v1.0.0 ✅ (Released 2025-12-18)

Initial release with core functionality:

- Entity lifecycle tracing (persist, update, remove operations)
- Manager name resolution by entity namespace
- Graceful degradation when TracerInterface unavailable
- Configuration support with enabled flag and namespace mapping
- Unit tests covering critical logic (18 tests, ~70% coverage)
- Comprehensive documentation

## v1.1.0 🎯 (Planned: Q1 2026)

**Focus: Enhanced Testing & Span Customization**

### Features:
- Span customization hooks for advanced use cases
- Custom span attributes via event listeners
- Span naming strategies (customizable patterns)
- Conditional tracing based on entity type or operation

### Testing:
- Behavior tests with mocked TracerInterface
- Edge case tests for namespace resolution
- Test coverage increase to ~85%
- Mock factories for cleaner test setup

**Estimated effort:** 8-10 hours

## v1.2.0 📅 (Planned: Q2 2026)

**Focus: Integration & Performance**

- Bundle integration tests with Symfony
- Memory leak prevention tests
- Performance benchmarks
- CI/CD pipeline with GitHub Actions
- Coverage reporting (Codecov/Coveralls)
- Test coverage increase to ~95%

**Estimated effort:** 10-12 hours

## Future Ideas

Potential features for v2.0.0 and beyond:

- Doctrine query-level tracing
- Custom span processors
- Sampling strategies
- Advanced distributed tracing features
- Metrics collection (operation count, duration stats)

---

Contributions are welcome! See planned features in [GitHub Issues](https://github.com/kabiroman/adaptive-entity-manager-opentelemetry-bridge/issues) and [Milestones](https://github.com/kabiroman/adaptive-entity-manager-opentelemetry-bridge/milestones).


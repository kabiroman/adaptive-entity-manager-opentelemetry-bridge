<?php

declare(strict_types=1);

namespace Kabiroman\AdaptiveEntityManagerOpenTelemetryBridge;

use Symfony\Component\HttpKernel\Bundle\Bundle;

class AdaptiveEntityManagerOpenTelemetryBridgeBundle extends Bundle
{
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }
}

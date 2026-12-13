<?php

declare(strict_types=1);

namespace FloksLV;

use FrnlLV\StateStore;
use KloksLV\CapabilityRegistry;

final class ComponentRegistry
{
    /** @var array<string, array{view: string, capability: ?string}> */
    private array $components = [];

    public function __construct(
        private readonly StateStore $state,
        private readonly CapabilityRegistry $capabilities
    ) {
    }

    public function register(string $name, string $view, ?string $capability = null): void
    {
        $this->components[$name] = [
            'view' => $view,
            'capability' => $capability,
        ];
    }

    public function dispatch(string $name, array $payload = []): mixed
    {
        $component = $this->components[$name]
            ?? throw new \InvalidArgumentException("Unknown FloksLV component: {$name}");

        $this->state->set("component.{$name}.last_payload", $payload);

        if ($component['capability'] === null) {
            return null;
        }

        $result = $this->capabilities->invoke($component['capability'], $payload);
        $this->state->set("component.{$name}.last_result", $result);

        return $result;
    }

    /** @return list<string> */
    public function list(): array
    {
        return array_keys($this->components);
    }
}

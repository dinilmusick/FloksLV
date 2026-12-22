<?php

declare(strict_types=1);

namespace FloksLV;

/**
 * Three-tier zero-regex HTTP route dispatcher for Skipo PHP apps:
 * 1) O(1) static hash map  2) bounded hot cache  3) radix prefix / segment bucket.
 */
class FastRouteDispatcher
{
    private array $staticRoutes = [];
    private array $hotCache = [];
    private array $hotCacheSize = [];
    private array $radixRoutes = [];
    private array $segmentRoutes = [];

    public function __construct(private int $maxHotCacheEntries = 512)
    {
        $this->maxHotCacheEntries = max(1, $maxHotCacheEntries);
    }

    public function addRoute(string $method, string $pattern, mixed $handler): self
    {
        $method = strtoupper($method);
        $path = $this->normalize($pattern);

        if (!str_contains($path, '{') && !str_contains($path, ':')) {
            $this->staticRoutes[$method][$path] = $handler;
            return $this;
        }

        $segments = explode('/', trim($path, '/'));
        $params = [];
        foreach ($segments as $i => $seg) {
            if (str_starts_with($seg, '{') && str_ends_with($seg, '}')) {
                $params[$i] = substr($seg, 1, -1);
            } elseif (str_starts_with($seg, ':')) {
                $params[$i] = substr($seg, 1);
            }
        }

        $last = count($segments) - 1;
        if (count($params) === 1 && isset($params[$last])) {
            $prefix = '/' . ($last === 0 ? '' : implode('/', array_slice($segments, 0, $last)) . '/');
            $this->radixRoutes[$method][] = [
                'prefix' => $prefix,
                'len' => strlen($prefix),
                'param' => $params[$last],
                'handler' => $handler,
            ];
            return $this;
        }

        $this->segmentRoutes[$method][count($segments)][] = [
            'segments' => $segments,
            'params' => $params,
            'handler' => $handler,
        ];
        return $this;
    }

    /** @return array{handler: mixed, params: array<string, string>, tier: string}|null */
    public function dispatch(string $method, string $path): ?array
    {
        $method = strtoupper($method);
        $norm = $this->normalize($path);

        if (isset($this->staticRoutes[$method][$norm])) {
            return ['handler' => $this->staticRoutes[$method][$norm], 'params' => [], 'tier' => 'static'];
        }
        if (isset($this->hotCache[$method][$norm])) {
            return $this->hotCache[$method][$norm];
        }

        foreach ($this->radixRoutes[$method] ?? [] as $r) {
            if (strncmp($norm, $r['prefix'], $r['len']) === 0) {
                $rest = substr($norm, $r['len']);
                if ($rest !== '' && !str_contains($rest, '/')) {
                    $m = ['handler' => $r['handler'], 'params' => [$r['param'] => $rest], 'tier' => 'radix'];
                    return $this->cache($method, $norm, $m);
                }
            }
        }

        $segs = $norm === '/' ? [] : explode('/', trim($norm, '/'));
        foreach ($this->segmentRoutes[$method][count($segs)] ?? [] as $r) {
            $p = [];
            $ok = true;
            foreach ($r['segments'] as $i => $exp) {
                if (isset($r['params'][$i])) {
                    $p[$r['params'][$i]] = $segs[$i];
                } elseif ($exp !== $segs[$i]) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                return $this->cache($method, $norm, ['handler' => $r['handler'], 'params' => $p, 'tier' => 'segment']);
            }
        }
        return null;
    }

    private function cache(string $method, string $path, array $match): array
    {
        if (($this->hotCacheSize[$method] ?? 0) >= $this->maxHotCacheEntries) {
            $this->hotCache[$method] = [];
            $this->hotCacheSize[$method] = 0;
        }
        $cached = $match;
        $cached['tier'] = 'cache';
        $this->hotCache[$method][$path] = $cached;
        $this->hotCacheSize[$method] = ($this->hotCacheSize[$method] ?? 0) + 1;
        return $match;
    }

    private function normalize(string $path): string
    {
        $q = strpos($path, '?');
        if ($q !== false) {
            $path = substr($path, 0, $q);
        }
        if ($path === '' || $path === '/') {
            return '/';
        }
        if ($path[0] !== '/') {
            $path = '/' . $path;
        }
        return (strlen($path) > 1 && str_ends_with($path, '/')) ? rtrim($path, '/') : $path;
    }
}

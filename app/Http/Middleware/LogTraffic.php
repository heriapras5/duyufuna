<?php

namespace App\Http\Middleware;

use App\Models\Traffic;
use App\Services\TrafficContextResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogTraffic
{
    public function __construct(private TrafficContextResolver $resolver)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!$this->shouldLog($request, $response)) {
            return $response;
        }

        try {
            $this->record($request);
        } catch (\Throwable $e) {
            report($e);
        }

        return $response;
    }

    protected function shouldLog(Request $request, Response $response): bool
    {
        if (!$request->isMethod('GET')) {
            return false;
        }

        if ($response->getStatusCode() >= 400) {
            return false;
        }

        if (str_starts_with($request->path(), 'admin')) {
            return false;
        }

        if (str_starts_with($request->path(), 'login') || $request->path() === 'up' || $request->path() === 'sitemap.xml') {
            return false;
        }

        if ($request->is('robots.txt')) {
            return false;
        }

        return true;
    }

    protected function record(Request $request): void
    {
        $route = $request->route();

        if (!$route) {
            return;
        }

        $routeName = $route->getName() ?? $request->path();

        $context = $route->getName()
            ? $this->resolver->resolveRoute($route->getName(), $route->parameters())
            : $this->resolver->resolveUrl($request->fullUrl());

        $userAgent = $request->userAgent() ?? '';
        $device = 'Desktop';
        if (preg_match('/Mobile|Android|iPhone|iPod/i', $userAgent)) {
            $device = 'Mobile';
        } elseif (preg_match('/iPad|Tablet/i', $userAgent)) {
            $device = 'Tablet';
        }

        $last = Traffic::where('ip', $request->ip())
            ->where('url', $request->fullUrl())
            ->where('created_at', '>', now()->subSeconds(20))
            ->latest()
            ->first();

        if ($last) {
            return;
        }

        Traffic::create([
            'route_name' => $routeName,
            'menu' => $context['menu'],
            'category' => $context['category'],
            'service' => $context['service'],
            'item' => $context['item'],
            'url' => $request->fullUrl(),
            'referrer' => $request->headers->get('referer'),
            'ip' => $request->ip(),
            'user_agent' => $userAgent,
            'device' => $device,
            'is_lead' => false,
        ]);
    }
}

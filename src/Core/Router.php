<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var list<array{method: string, pattern: string, regex: string, handler: array{0: class-string, 1: string}|callable}> */
    private array $routes = [];

    /**
     * @param array{0: class-string, 1: string}|callable $handler
     */
    public function get(string $pattern, array|callable $handler): self
    {
        return $this->add('GET', $pattern, $handler);
    }

    /**
     * @param array{0: class-string, 1: string}|callable $handler
     */
    public function post(string $pattern, array|callable $handler): self
    {
        return $this->add('POST', $pattern, $handler);
    }

    /**
     * @param array{0: class-string, 1: string}|callable $handler
     */
    public function put(string $pattern, array|callable $handler): self
    {
        return $this->add('PUT', $pattern, $handler);
    }

    /**
     * @param array{0: class-string, 1: string}|callable $handler
     */
    public function patch(string $pattern, array|callable $handler): self
    {
        return $this->add('PATCH', $pattern, $handler);
    }

    /**
     * @param array{0: class-string, 1: string}|callable $handler
     */
    public function delete(string $pattern, array|callable $handler): self
    {
        return $this->add('DELETE', $pattern, $handler);
    }

    /**
     * @param array{0: class-string, 1: string}|callable $handler
     */
    private function add(string $method, string $pattern, array|callable $handler): self
    {
        $normalized = '/' . trim($pattern, '/');
        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }

        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $normalized);
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $normalized,
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
        ];

        return $this;
    }

    public function dispatch(Request $request): Response
    {
        $isWebhook = str_starts_with($request->path(), '/webhooks/');
        if (!$isWebhook && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $token = (string) ($request->input('_csrf') ?? $request->header('x-csrf-token') ?? '');
            if (!Csrf::verify($token)) {
                if ($request->isAjax()) {
                    return Response::json(['error' => 'Jeton CSRF invalide ou expiré.'], 419);
                }
                return Response::html(View::render('errors/404', [
                    'title' => 'Session expirée',
                    'code' => 419,
                    'message' => 'Votre session ou jeton de sécurité a expiré. Veuillez actualiser la page.',
                ]), 419);
            }
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method()) {
                continue;
            }

            if (preg_match($route['regex'], $request->path(), $matches) !== 1) {
                continue;
            }

            $params = array_filter($matches, static fn ($key): bool => is_string($key), ARRAY_FILTER_USE_KEY);
            $request->setParams($params);

            $handler = $route['handler'];
            if (is_array($handler)) {
                [$class, $action] = $handler;
                $controller = new $class();
                $result = $controller->{$action}($request);
            } else {
                $result = $handler($request);
            }

            if ($result instanceof Response) {
                return $result;
            }

            return Response::html((string) $result);
        }

        if ($request->isAjax()) {
            return Response::json(['error' => 'Ressource introuvable.'], 404);
        }

        return Response::html(View::render('errors/404', [
            'title' => 'Page introuvable',
            'code' => 404,
            'message' => 'La page demandée n’existe pas ou a été déplacée.',
        ]), 404);
    }
}

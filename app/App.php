<?php

class App
{
    protected $defaultController = 'Home';
    protected $defaultAction = 'show';
    protected $controller = 'Home';
    protected $action = 'show';
    protected $params = [];

    /**
     * App constructor: xử lý URL, nạp controller, gọi action
     */
    public function __construct()
    {
        $segments = $this->urlProcess();
        $controllerClass = $this->resolveControllerClass($segments[0] ?? null);

        if (isset($segments[0])) {
            unset($segments[0]);
        }

        $this->controller = new $controllerClass();
        $this->action = $this->resolveAction($this->controller, $segments[1] ?? null);

        if (isset($segments[1])) {
            unset($segments[1]);
        }

        $this->params = $segments ? array_values($segments) : [];
        call_user_func_array([$this->controller, $this->action], $this->params);
    }

    /**
     * Tách URL thành mảng các phần để xử lý controller/action/params
     * @return array
     */
    public function urlProcess()
    {
        $url = isset($_GET['url']) ? $_GET['url'] : ($this->defaultController . '/' . $this->defaultAction);
        $sanitizedUrl = filter_var(trim((string)$url, '/'), FILTER_SANITIZE_URL);
        $segments = explode('/', $sanitizedUrl);

        return array_values(array_filter($segments, static function ($segment) {
            return $segment !== '';
        }));
    }

    /**
     * Resolve controller class through Composer autoload.
     * @param string|null $requestedController
     * @return string
     */
    protected function resolveControllerClass($requestedController)
    {
        if ($requestedController === null || $requestedController === '') {
            if ($this->isControllerClass($this->defaultController)) {
                return $this->defaultController;
            }

            $this->abort(500, sprintf('Default controller "%s" is not available.', $this->defaultController));
        }

        if (!$this->isIdentifier($requestedController)) {
            $this->abort(404, 'Invalid controller requested.');
        }

        $candidates = array_values(array_unique([$requestedController, ucfirst($requestedController)]));
        foreach ($candidates as $candidate) {
            if ($this->isControllerClass($candidate)) {
                return $candidate;
            }
        }

        $this->abort(404, sprintf('Controller "%s" was not found.', $requestedController));
    }

    /**
     * Resolve the target action and fail loudly when it is missing.
     * @param object $controller
     * @param string|null $requestedAction
     * @return string
     */
    protected function resolveAction($controller, $requestedAction)
    {
        if ($requestedAction === null || $requestedAction === '') {
            if ($this->isCallableAction($controller, $this->defaultAction)) {
                return $this->defaultAction;
            }

            $this->abort(500, sprintf(
                'Default action "%s" is not available on controller "%s".',
                $this->defaultAction,
                get_class($controller)
            ));
        }

        if (!$this->isIdentifier($requestedAction)) {
            $this->abort(404, 'Invalid action requested.');
        }

        if (!$this->isCallableAction($controller, $requestedAction)) {
            $this->abort(404, sprintf(
                'Action "%s" was not found on controller "%s".',
                $requestedAction,
                get_class($controller)
            ));
        }

        return $requestedAction;
    }

    /**
     * @param string $controllerClass
     * @return bool
     */
    protected function isControllerClass($controllerClass)
    {
        return class_exists($controllerClass) && is_subclass_of($controllerClass, 'Controller', true);
    }

    /**
     * @param object $controller
     * @param string $action
     * @return bool
     */
    protected function isCallableAction($controller, $action)
    {
        return method_exists($controller, $action) && is_callable([$controller, $action]);
    }

    /**
     * @param string $value
     * @return bool
     */
    protected function isIdentifier($value)
    {
        return is_string($value) && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $value) === 1;
    }

    /**
     * @param int $statusCode
     * @param string $message
     * @return never
     */
    protected function abort($statusCode, $message)
    {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: text/plain; charset=UTF-8');
        }

        exit($message);
    }
}

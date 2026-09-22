<?php
/**
 * NEXUS商城 - 基础控制器
 *
 * 所有控制器的父类，提供统一的JSON响应方法
 * 统一响应格式: {code: 0/1, msg: '', data: {}}
 */

class BaseController
{
    protected function jsonSuccess($data = null, string $msg = 'success'): void
    {
        $this->outputJson(0, $msg, $data);
    }

    protected function jsonError(string $msg = 'error', int $code = 1, $data = null): void
    {
        $this->outputJson($code, $msg, $data);
    }

    private function outputJson(int $code, string $msg, $data): void
    {
        while (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'code' => $code,
            'msg'  => $msg,
            'data' => $data,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function input(string $key, $default = null)
    {
        if (isset($_POST[$key])) {
            return $_POST[$key];
        }
        if (isset($_GET[$key])) {
            return $_GET[$key];
        }
        $json = $this->getJsonInput();
        if ($json !== null && isset($json[$key])) {
            return $json[$key];
        }
        return $default;
    }

    protected function allInput(): array
    {
        $json = $this->getJsonInput();
        return array_merge($_GET, $_POST, $json ?: []);
    }

    protected function getJsonInput(): ?array
    {
        static $json = false;
        if ($json === false) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw, true);
            $json = is_array($decoded) ? $decoded : null;
        }
        return $json;
    }

    protected function getPageParams(): array
    {
        $configFile = dirname(__DIR__, 3) . '/config/config.php';
        $config = is_file($configFile) ? require $configFile : [];
        $defaultSize = $config['page']['default_size'] ?? 20;
        $maxSize = $config['page']['max_size'] ?? 100;

        $page = max(1, (int)($this->input('page', 1)));
        $pageSize = max(1, min((int)($this->input('page_size', $defaultSize)), $maxSize));

        return [$page, $pageSize];
    }
}

if (!class_exists('BaseController')) {
    class_alias('BaseController', 'BaseController');
}

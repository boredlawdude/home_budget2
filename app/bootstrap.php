<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

// Load .env
$_envFile = APP_ROOT . '/.env';
if (file_exists($_envFile)) {
    $_env = parse_ini_file($_envFile);
    if (is_array($_env)) {
        foreach ($_env as $_k => $_v) {
            $_ENV[$_k] = $_v;
        }
    }
}

if (!defined('APP_NAME')) {
    define('APP_NAME', $_ENV['APP_NAME'] ?? 'HomeBalance');
}

if (!defined('BASE_PATH')) {
    $_appUrl = rtrim($_ENV['APP_URL'] ?? '', '/');
    $_parsed = parse_url($_appUrl);
    define('BASE_PATH', rtrim($_parsed['path'] ?? '', '/'));
}

if (!function_exists('request_host')) {
    function request_host(): string
    {
        $host = (string)($_SERVER['HTTP_HOST'] ?? '');
        if ($host === '') {
            return '';
        }

        $host = strtolower(trim($host));
        $host = preg_replace('/:\\d+$/', '', $host) ?? $host;
        return $host;
    }
}

if (!function_exists('db_name_from_host_map')) {
    function db_name_from_host_map(string $host): string
    {
        $mapRaw = trim((string)($_ENV['DB_HOST_MAP'] ?? ''));
        if ($host === '' || $mapRaw === '') {
            return '';
        }

        foreach (explode(',', $mapRaw) as $pair) {
            $parts = explode(':', trim($pair), 2);
            if (count($parts) !== 2) {
                continue;
            }

            $mapHost = strtolower(trim($parts[0]));
            $mapDb   = trim($parts[1]);
            if ($mapHost !== '' && $mapDb !== '' && $mapHost === $host) {
                return $mapDb;
            }
        }

        return '';
    }
}

if (!function_exists('resolve_db_name')) {
    function resolve_db_name(): string
    {
        $defaultDb = trim((string)($_ENV['DB_NAME'] ?? ''));
        $mode = strtolower(trim((string)($_ENV['DB_TENANCY_MODE'] ?? 'single')));
        if ($mode !== 'host') {
            return $defaultDb;
        }

        $host = request_host();
        if ($host === '') {
            return $defaultDb;
        }

        $mappedDb = db_name_from_host_map($host);
        if ($mappedDb !== '') {
            return $mappedDb;
        }

        $baseDomain = strtolower(trim((string)($_ENV['DB_TENANCY_BASE_DOMAIN'] ?? '')));
        if ($baseDomain !== '') {
            $suffix = '.' . $baseDomain;
            if (!str_ends_with($host, $suffix)) {
                return $defaultDb;
            }
            $tenantPart = substr($host, 0, -strlen($suffix));
        } else {
            $tenantPart = explode('.', $host, 2)[0] ?? '';
        }

        $tenantKey = strtolower(trim((string)$tenantPart));
        $tenantKey = preg_replace('/[^a-z0-9_]/', '_', $tenantKey) ?? '';
        $tenantKey = trim($tenantKey, '_');
        if ($tenantKey === '') {
            return $defaultDb;
        }

        $prefix = trim((string)($_ENV['DB_NAME_PREFIX'] ?? 'household_budget_'));
        if ($prefix === '') {
            $prefix = 'household_budget_';
        }

        return $prefix . $tenantKey;
    }
}

if (!function_exists('db')) {
    function db(): PDO
    {
        static $connections = [];

        $dbName = resolve_db_name();
        if ($dbName === '') {
            throw new RuntimeException('Database name is not configured. Set DB_NAME in .env.');
        }

        if (!isset($connections[$dbName])) {
            $connections[$dbName] = new PDO(
                'mysql:host=' . ($_ENV['DB_HOST'] ?? '127.0.0.1')
                . ';dbname=' . $dbName
                . ';charset=utf8mb4',
                $_ENV['DB_USER'] ?? '',
                $_ENV['DB_PASS'] ?? '',
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        }

        return $connections[$dbName];
    }
}

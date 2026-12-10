<?php
declare(strict_types=1);

/**
 * Conexão PDO com o banco MySQL do sistema.
 * As credenciais ficam em config/config.php (ignorado pelo Git).
 */

date_default_timezone_set('America/Sao_Paulo');

$configPath = __DIR__ . '/../config/config.php';

if (!is_file($configPath)) {
    http_response_code(500);
    exit('Configuração ausente. Copie config/config.exemplo.php para config/config.php e ajuste os dados do banco.');
}

$config = require $configPath;

if (!is_array($config) || !isset($config['db'])) {
    http_response_code(500);
    exit('Configuração inválida. Verifique o arquivo config/config.php.');
}

$dbConfig = $config['db'];
$dsn = sprintf(
    'mysql:host=%s;dbname=%s;charset=%s',
    $dbConfig['host'] ?? '127.0.0.1',
    $dbConfig['name'] ?? 'controle',
    $dbConfig['charset'] ?? 'utf8mb4'
);

try {
    $pdo = new PDO(
        $dsn,
        $dbConfig['user'] ?? 'root',
        $dbConfig['pass'] ?? '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $erro) {
    error_log('Erro ao conectar ao banco: ' . $erro->getMessage());
    http_response_code(500);
    exit('Não foi possível conectar ao banco de dados. Verifique se o MySQL está ativo e se o banco "controle" foi criado.');
}

$appConfig = $config['app'] ?? [];

if (!defined('APP_URL')) {
    define('APP_URL', rtrim((string) ($appConfig['url'] ?? 'http://localhost/controle'), '/'));
}

if (!defined('APP_AMBIENTE')) {
    define('APP_AMBIENTE', (string) ($appConfig['ambiente'] ?? 'producao'));
}

<?php
/**
 * Conexão PDO com o MySQL do XAMPP.
 *
 * As credenciais podem ser sobrescritas por variáveis de ambiente, evitando
 * deixar senhas reais versionadas. Os valores padrão servem para o XAMPP local.
 *
 * Uso: $pdo = db();
 */

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'sistema_chamados');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Prepared statements reais no servidor -> bloqueia SQL Injection.
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 5,
        ]);

        return $pdo;
    } catch (PDOException $e) {
        // Detalhes só no log; o usuário nunca vê credenciais nem stack trace.
        error_log('[sistema-chamados] Falha na conexão: ' . $e->getMessage());
        http_response_code(500);
        exit('Erro interno. Tente novamente mais tarde.');
    }
}

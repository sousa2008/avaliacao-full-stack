<?php
/**
 * Controle de acesso (autenticação e RBAC).
 *
 * Regra de ouro: o perfil é lido SEMPRE da sessão — nunca de $_POST ou $_GET.
 */

require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/../config/database.php';

const SESSION_IDLE_LIMIT = 1800; // 30 minutos de inatividade
const LOGIN_MAX_ATTEMPTS = 5;    // tentativas por janela
const LOGIN_WINDOW_MINUTES = 15;

function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function isAdmin(): bool
{
    return isLoggedIn() && ($_SESSION['perfil'] ?? '') === 'admin';
}

/**
 * Destrói a sessão e o cookie de sessão (logout e expiração).
 */
function destroySession(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]
        );
    }

    session_destroy();
}

/**
 * Bloqueia visitantes e aplica expiração por inatividade.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        redirect('login.php');
    }

    $agora = time();
    $ultima = (int) ($_SESSION['last_activity'] ?? $agora);

    if (($agora - $ultima) > SESSION_IDLE_LIMIT) {
        destroySession();
        redirect('login.php?expirado=1');
    }

    $_SESSION['last_activity'] = $agora;
}

/**
 * Exige perfil administrador. Responde 403 quando autenticado sem permissão.
 */
function requireAdmin(): void
{
    requireLogin();

    if (!isAdmin()) {
        http_response_code(403);
        exit('Acesso negado. Esta área é restrita a administradores.');
    }
}

/**
 * IP do cliente. Usa apenas REMOTE_ADDR para não confiar em cabeçalhos
 * forjáveis (X-Forwarded-For) em ambiente local.
 */
function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
}

/**
 * Quantidade de falhas recentes para e-mail + IP.
 */
function login_attempts_exceeded(string $email, string $ip): bool
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE email = :email AND ip = :ip AND attempted_at >= :desde'
    );
    $stmt->execute([
        ':email' => mb_strtolower($email, 'UTF-8'),
        ':ip'    => $ip,
        ':desde' => date('Y-m-d H:i:s', time() - (LOGIN_WINDOW_MINUTES * 60)),
    ]);

    return (int) $stmt->fetchColumn() >= LOGIN_MAX_ATTEMPTS;
}

function record_failed_login(string $email, string $ip): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO login_attempts (email, ip, attempted_at) VALUES (:email, :ip, NOW())'
        );
        $stmt->execute([
            ':email' => mb_strtolower(mb_substr($email, 0, 150), 'UTF-8'),
            ':ip'    => $ip,
        ]);

        // Limpeza opportunista de registros antigos.
        db()->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
    } catch (Throwable $e) {
        error_log('[sistema-chamados] Falha ao registrar tentativa: ' . $e->getMessage());
    }
}

function clear_login_attempts(string $email, string $ip): void
{
    try {
        $stmt = db()->prepare('DELETE FROM login_attempts WHERE email = :email AND ip = :ip');
        $stmt->execute([
            ':email' => mb_strtolower($email, 'UTF-8'),
            ':ip'    => $ip,
        ]);
    } catch (Throwable $e) {
        error_log('[sistema-chamados] Falha ao limpar tentativas: ' . $e->getMessage());
    }
}

/**
 * Finaliza o login: regenera o ID, grava dados mínimos e zera o token CSRF.
 */
function establish_session(array $usuario): void
{
    session_regenerate_id(true);

    $_SESSION['user_id']       = (int) $usuario['id'];
    $_SESSION['nome']          = (string) $usuario['nome'];
    $_SESSION['email']         = (string) $usuario['email'];
    $_SESSION['perfil']        = (string) $usuario['perfil'];
    $_SESSION['last_activity'] = time();

    // Token novo para a nova sessão autenticada.
    unset($_SESSION['csrf_token']);
}

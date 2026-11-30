<?php
/**
 * Sessão segura + proteção CSRF.
 *
 * Este arquivo é o bootstrap de sessão da aplicação: todo arquivo que
 * precise de $_SESSION deve incluir bootstrap.php (ou csrf.php).
 */

if (session_status() === PHP_SESSION_NONE) {
    // Cookie apenas via HTTP, modo estrito (impede IDs de sessão não gerados
    // pelo servidor) e sem exposição do ID para JavaScript.
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('SISTEMA_CHAMADOS');
    session_start();
}

/**
 * Retorna o token CSRF da sessão, gerando-o na primeira chamada.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Campo hidden pronto para uso dentro de <form method="post">.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

/**
 * Valida o token recebido no POST. Encerra a requisição com 403 se inválido.
 * Deve ser chamado no topo de todo processamento de formulário.
 */
function verify_csrf(): void
{
    $enviado = $_POST['csrf_token'] ?? '';

    if (!is_string($enviado) || $enviado === '' || !hash_equals(csrf_token(), $enviado)) {
        http_response_code(403);
        exit('Requisição inválida (CSRF). Recarregue a página e tente novamente.');
    }
}

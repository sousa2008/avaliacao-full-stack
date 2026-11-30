<?php
/**
 * Logout — RS08.
 *
 * Exige POST + CSRF para evitar logout forçado por terceiros (CSRF).
 */

require_once __DIR__ . '/includes/bootstrap.php';

exigir_post();
verify_csrf();

if (isLoggedIn()) {
    audit('logout', 'usuario', (int) $_SESSION['user_id'], 'Sessão encerrada');
}

destroySession();
redirect('login.php?saiu=1');

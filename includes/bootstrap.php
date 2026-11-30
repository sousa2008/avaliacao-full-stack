<?php
/**
 * Bootstrap comum da aplicação.
 *
 * Todo arquivo público inclui este arquivo antes de qualquer saída, para
 * garantir timezone, sessão, conexão, helpers, auditoria e RBAC disponíveis.
 */

date_default_timezone_set('America/Sao_Paulo');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/audit.php';
require_once __DIR__ . '/auth.php';

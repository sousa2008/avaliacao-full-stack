<?php
/**
 * Cabeçalho HTML compartilhado (head + abertura do body).
 * Defina $pageTitle e, opcionalmente, $bodyClass antes do include.
 */

require_once __DIR__ . '/bootstrap.php';

$pageTitle = $pageTitle ?? 'Sistema de Chamados';
$bodyClass = $bodyClass ?? 'app-body';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title><?= e($pageTitle) ?> · Central de Chamados</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body class="<?= e($bodyClass) ?>">

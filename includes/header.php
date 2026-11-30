<?php
/**
 * Layout autenticado: navbar superior, mensagens flash e abertura do <main>.
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/icons.php';

$pageTitle     = $pageTitle ?? 'Painel';
$flashMessages = get_flash();
$paginaAtual   = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');

$tiposFlash = [
    'success' => 'success',
    'danger'  => 'danger',
    'warning' => 'warning',
    'info'    => 'info',
];
?>
<?php require __DIR__ . '/head.php'; ?>

<nav class="navbar navbar-expand-lg app-navbar sticky-top">
    <div class="container app-container">
        <a class="navbar-brand brand" href="index.php" aria-label="Central de Chamados — início">
            <span class="brand-mark"><?= icon('ticket', 'brand-icon') ?></span>
            <span class="brand-text">
                <strong>Central de Chamados</strong>
                <small>Suporte técnico interno</small>
            </span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse"
                data-bs-target="#navbarMain" aria-controls="navbarMain"
                aria-expanded="false" aria-label="Alternar navegação">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav app-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?= $paginaAtual === 'index.php' ? 'active' : '' ?>" href="index.php">
                        <?= icon('inbox') ?> Painel
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $paginaAtual === 'criar_chamado.php' ? 'active' : '' ?>" href="criar_chamado.php">
                        <?= icon('plus') ?> Novo chamado
                    </a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-3 user-area">
                <div class="user-chip">
                    <span class="avatar avatar-sm"><?= e(iniciais($_SESSION['nome'] ?? 'Usuário')) ?></span>
                    <span class="user-meta">
                        <span class="user-name"><?= e($_SESSION['nome'] ?? 'Usuário') ?></span>
                        <span class="user-role"><?= isAdmin() ? 'Administrador' : 'Funcionário' ?></span>
                    </span>
                </div>

                <form action="logout.php" method="post" class="m-0">
                    <?= csrf_field() ?>
                    <button class="btn btn-icon btn-soft" type="submit"
                            title="Encerrar sessão" aria-label="Sair do sistema">
                        <?= icon('logout') ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>

<main class="container app-container app-main">
    <?php foreach ($flashMessages as $msg): ?>
        <?php $tipo = $tiposFlash[$msg['tipo']] ?? 'info'; ?>
        <div class="alert alert-<?= e($tipo) ?> alert-dismissible fade show app-alert" role="alert">
            <?= icon($tipo === 'success' ? 'check' : ($tipo === 'danger' ? 'alert' : 'shield')) ?>
            <span><?= e($msg['mensagem']) ?></span>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endforeach; ?>

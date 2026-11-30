<?php
/**
 * Página de erro amigável, sem vazar detalhes internos.
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/icons.php';

/**
 * Encerra a requisição com o status HTTP indicado e uma tela padronizada.
 */
function abortar(int $codigo, string $mensagem, ?string $titulo = null): void
{
    http_response_code($codigo);

    $titulo    = $titulo ?? ($codigo === 404 ? 'Não encontrado' : 'Acesso negado');
    $pageTitle = $titulo;
    $bodyClass = 'app-body';

    require __DIR__ . '/head.php';
    ?>
    <main class="container app-container app-main d-flex align-items-center justify-content-center">
        <section class="panel w-100" style="max-width: 560px;">
            <div class="empty-state py-5">
                <div class="empty-icon"><?= icon($codigo === 404 ? 'search' : 'shield') ?></div>
                <div class="eyebrow mb-2">Erro <?= (int) $codigo ?></div>
                <h1 class="page-title mb-2"><?= e($titulo) ?></h1>
                <p class="mb-4"><?= e($mensagem) ?></p>
                <a class="btn btn-brand" href="<?= isLoggedIn() ? 'index.php' : 'login.php' ?>">
                    <?= icon('arrow-left') ?> <?= isLoggedIn() ? 'Voltar ao painel' : 'Ir para o login' ?>
                </a>
            </div>
        </section>
    </main>
    <?php
    require __DIR__ . '/footer.php';
    exit;
}

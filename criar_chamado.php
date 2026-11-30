<?php
/**
 * Abertura de chamado — RF03 / RF04 / RS09.
 *
 * O autor é SEMPRE o usuário da sessão e o status inicial é fixado no
 * servidor como 'pendente'. Campos enviados no POST são apenas dados.
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/errors.php';

requireLogin();

$categorias = ['hardware', 'software', 'rede', 'outros'];
$prioridades = ['baixa', 'media', 'alta'];

$dados = [
    'titulo'     => '',
    'descricao'  => '',
    'categoria'  => 'hardware',
    'prioridade' => 'media',
];
$erros = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $dados['titulo']     = trim(campo_post('titulo'));
    $dados['descricao']  = trim(campo_post('descricao'));
    $dados['categoria']  = campo_post('categoria');
    $dados['prioridade'] = campo_post('prioridade');

    $tamanhoTitulo = mb_strlen($dados['titulo'], 'UTF-8');
    $tamanhoDesc   = mb_strlen($dados['descricao'], 'UTF-8');

    if ($tamanhoTitulo < 5 || $tamanhoTitulo > 150) {
        $erros['titulo'] = 'O título deve ter entre 5 e 150 caracteres.';
    }

    if ($tamanhoDesc < 10 || $tamanhoDesc > 5000) {
        $erros['descricao'] = 'A descrição deve ter entre 10 e 5000 caracteres.';
    }

    if (!in_array($dados['categoria'], $categorias, true)) {
        $erros['categoria'] = 'Selecione uma categoria válida.';
    }

    if (!in_array($dados['prioridade'], $prioridades, true)) {
        $erros['prioridade'] = 'Selecione uma prioridade válida.';
    }

    if (!$erros) {
        $stmt = db()->prepare(
            "INSERT INTO tickets (user_id, titulo, descricao, categoria, prioridade, status)
             VALUES (:user_id, :titulo, :descricao, :categoria, :prioridade, 'pendente')"
        );

        $stmt->execute([
            ':user_id'    => (int) $_SESSION['user_id'],
            ':titulo'     => $dados['titulo'],
            ':descricao'  => $dados['descricao'],
            ':categoria'  => $dados['categoria'],
            ':prioridade' => $dados['prioridade'],
        ]);

        $novoId = (int) db()->lastInsertId();
        audit('chamado_criado', 'ticket', $novoId, 'Chamado aberto: ' . $dados['titulo']);

        flash('success', 'Chamado aberto com sucesso. Acompanhe o atendimento pelo painel.');
        redirect('chamado.php?id=' . $novoId);
    }
}

$pageTitle = 'Novo chamado';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <a class="eyebrow text-decoration-none" href="index.php"><?= icon('arrow-left', 'icon icon-sm') ?> Voltar ao painel</a>
        <h1 class="page-title">Abrir novo chamado</h1>
        <p class="page-subtitle">Descreva o problema com o máximo de detalhes para agilizar o atendimento.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <section class="panel">
            <div class="panel-head">
                <h2 class="section-title">Informações do chamado</h2>
                <span class="status-pill status-pendente">Status inicial: Pendente</span>
            </div>

            <div class="panel-body">
                <?php if ($erros): ?>
                    <div class="alert alert-danger app-alert" role="alert">
                        <?= icon('alert') ?><span>Revise os campos destacados antes de enviar.</span>
                    </div>
                <?php endif; ?>

                <form method="post" action="criar_chamado.php" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label" for="titulo">Título</label>
                        <input class="form-control<?= isset($erros['titulo']) ? ' is-invalid' : '' ?>"
                               type="text" id="titulo" name="titulo" maxlength="150"
                               value="<?= e($dados['titulo']) ?>"
                               placeholder="Ex.: Impressora do 2º andar não imprime" required autofocus>
                        <?php if (isset($erros['titulo'])): ?>
                            <div class="form-error"><?= e($erros['titulo']) ?></div>
                        <?php else: ?>
                            <div class="form-hint">Resuma o problema em uma frase objetiva.</div>
                        <?php endif; ?>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="categoria">Categoria</label>
                            <select class="form-select<?= isset($erros['categoria']) ? ' is-invalid' : '' ?>"
                                    id="categoria" name="categoria" required>
                                <?php foreach ($categorias as $c): ?>
                                    <option value="<?= e($c) ?>" <?= $dados['categoria'] === $c ? 'selected' : '' ?>>
                                        <?= e(categoria_label($c)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($erros['categoria'])): ?>
                                <div class="form-error"><?= e($erros['categoria']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label" for="prioridade">Prioridade</label>
                            <select class="form-select<?= isset($erros['prioridade']) ? ' is-invalid' : '' ?>"
                                    id="prioridade" name="prioridade" required>
                                <?php foreach ($prioridades as $p): ?>
                                    <option value="<?= e($p) ?>" <?= $dados['prioridade'] === $p ? 'selected' : '' ?>>
                                        <?= e(prioridade_label($p)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($erros['prioridade'])): ?>
                                <div class="form-error"><?= e($erros['prioridade']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="descricao">Descrição do problema</label>
                        <textarea class="form-control<?= isset($erros['descricao']) ? ' is-invalid' : '' ?>"
                                  id="descricao" name="descricao" maxlength="5000" rows="7"
                                  placeholder="O que aconteceu? Desde quando? Já tentou alguma solução?"
                                  required><?= e($dados['descricao']) ?></textarea>
                        <?php if (isset($erros['descricao'])): ?>
                            <div class="form-error"><?= e($erros['descricao']) ?></div>
                        <?php else: ?>
                            <div class="form-hint">Entre 10 e 5000 caracteres. Evite incluir senhas ou dados sensíveis.</div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-brand" type="submit"><?= icon('send') ?> Abrir chamado</button>
                        <a class="btn btn-soft" href="index.php">Cancelar</a>
                    </div>
                </form>
            </div>
        </section>
    </div>

    <div class="col-lg-4">
        <div class="sidebar-stack">
            <section class="panel">
                <div class="panel-head">
                    <h2 class="section-title">Como funciona</h2>
                </div>
                <div class="panel-body">
                    <div class="timeline" aria-hidden="true">
                        <div class="timeline-step current">
                            <span class="timeline-dot"><?= icon('clock') ?></span>
                            Pendente
                        </div>
                        <div class="timeline-step">
                            <span class="timeline-dot"><?= icon('progress') ?></span>
                            Em atendimento
                        </div>
                        <div class="timeline-step">
                            <span class="timeline-dot"><?= icon('check') ?></span>
                            Resolvido
                        </div>
                    </div>

                    <p class="muted small mt-3 mb-0">
                        Todo chamado nasce como <strong>Pendente</strong>. Enquanto estiver nesse status,
                        você pode editar ou excluir o registro. Depois, apenas o administrador altera o status.
                    </p>
                </div>
            </section>

            <div class="sidebar-note">
                <?= icon('shield') ?>
                <span>O chamado fica vinculado automaticamente à sua conta. Você só verá os seus próprios registros.</span>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

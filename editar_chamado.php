<?php
/**
 * Edição de chamado — RF04 / RS06.
 *
 * Somente o funcionário dono e com status 'pendente' pode editar.
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/errors.php';

requireLogin();

$id = id_valido(($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? campo_post('id') : campo_get('id'));
if ($id === null) {
    abortar(404, 'O chamado informado não existe.', 'Chamado não encontrado');
}

$stmt = db()->prepare('SELECT * FROM tickets WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    abortar(404, 'O chamado informado não existe ou foi removido.', 'Chamado não encontrado');
}

if (isAdmin()) {
    abortar(403, 'Administradores alteram o chamado pela tela de gerenciamento.', 'Acesso negado');
}

if ((int) $ticket['user_id'] !== (int) $_SESSION['user_id']) {
    abortar(403, 'Você só pode editar os chamados abertos por você.', 'Acesso negado');
}

if ($ticket['status'] !== 'pendente') {
    abortar(403, 'Este chamado já está em atendimento e não pode mais ser editado.', 'Edição bloqueada');
}

$categorias  = ['hardware', 'software', 'rede', 'outros'];
$prioridades = ['baixa', 'media', 'alta'];

$dados = [
    'titulo'     => (string) $ticket['titulo'],
    'descricao'  => (string) $ticket['descricao'],
    'categoria'  => (string) $ticket['categoria'],
    'prioridade' => (string) $ticket['prioridade'],
];
$erros = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $dados = [
        'titulo'     => trim(campo_post('titulo')),
        'descricao'  => trim(campo_post('descricao')),
        'categoria'  => campo_post('categoria'),
        'prioridade' => campo_post('prioridade'),
    ];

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
        // Defesa em profundidade: a query repete as condições de autorização.
        $stmt = db()->prepare(
            "UPDATE tickets
             SET titulo = :titulo, descricao = :descricao,
                 categoria = :categoria, prioridade = :prioridade
             WHERE id = :id AND user_id = :user_id AND status = 'pendente'"
        );
        $stmt->execute([
            ':titulo'     => $dados['titulo'],
            ':descricao'  => $dados['descricao'],
            ':categoria'  => $dados['categoria'],
            ':prioridade' => $dados['prioridade'],
            ':id'         => $id,
            ':user_id'    => (int) $_SESSION['user_id'],
        ]);

        audit('chamado_editado', 'ticket', $id, 'Chamado atualizado pelo autor');

        flash('success', 'Chamado atualizado com sucesso.');
        redirect('chamado.php?id=' . $id);
    }
}

$pageTitle = 'Editar chamado';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <a class="eyebrow text-decoration-none" href="chamado.php?id=<?= (int) $ticket['id'] ?>">
            <?= icon('arrow-left', 'icon icon-sm') ?> Voltar ao chamado
        </a>
        <h1 class="page-title">Editar chamado #<?= str_pad((string) $ticket['id'], 4, '0', STR_PAD_LEFT) ?></h1>
        <p class="page-subtitle">A edição é permitida apenas enquanto o status for pendente.</p>
    </div>
    <?= status_badge($ticket['status']) ?>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <section class="panel">
            <div class="panel-head">
                <h2 class="section-title">Dados do chamado</h2>
                <span class="cat-badge">Aberto em <?= e(data_br($ticket['created_at'], false)) ?></span>
            </div>

            <div class="panel-body">
                <?php if ($erros): ?>
                    <div class="alert alert-danger app-alert" role="alert">
                        <?= icon('alert') ?><span>Revise os campos destacados antes de salvar.</span>
                    </div>
                <?php endif; ?>

                <form method="post" action="editar_chamado.php" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $ticket['id'] ?>">

                    <div class="mb-3">
                        <label class="form-label" for="titulo">Título</label>
                        <input class="form-control<?= isset($erros['titulo']) ? ' is-invalid' : '' ?>"
                               type="text" id="titulo" name="titulo" maxlength="150"
                               value="<?= e($dados['titulo']) ?>" required autofocus>
                        <?php if (isset($erros['titulo'])): ?>
                            <div class="form-error"><?= e($erros['titulo']) ?></div>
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
                                  required><?= e($dados['descricao']) ?></textarea>
                        <?php if (isset($erros['descricao'])): ?>
                            <div class="form-error"><?= e($erros['descricao']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-brand" type="submit"><?= icon('check') ?> Salvar alterações</button>
                        <a class="btn btn-soft" href="chamado.php?id=<?= (int) $ticket['id'] ?>">Cancelar</a>
                    </div>
                </form>
            </div>
        </section>
    </div>

    <div class="col-lg-4">
        <div class="sidebar-stack">
            <div class="sidebar-note warning">
                <?= icon('lock') ?>
                <span>
                    A edição só é permitida enquanto o chamado está <strong>pendente</strong>.
                    Depois que o administrador inicia o atendimento, o registro fica somente para consulta.
                </span>
            </div>

            <div class="sidebar-note">
                <?= icon('shield') ?>
                <span>
                    O servidor valida a propriedade do chamado e o status novamente no momento de salvar,
                    mesmo que a tela seja manipulada.
                </span>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

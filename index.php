<?php
/**
 * Painel de acompanhamento — RF05.
 *
 * Funcionário: vê somente os próprios chamados.
 * Administrador: vê todos, com identificação do autor.
 * Os filtros são aplicados SEMPRE junto da restrição de propriedade no SQL.
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';

requireLogin();

$statusValidos    = ['pendente', 'em_atendimento', 'resolvido'];
$categoriaValidas = ['hardware', 'software', 'rede', 'outros'];

$statusFiltro    = in_array(campo_get('status'), $statusValidos, true) ? campo_get('status') : '';
$categoriaFiltro = in_array(campo_get('categoria'), $categoriaValidas, true) ? campo_get('categoria') : '';
$busca           = mb_substr(trim(campo_get('q')), 0, 100, 'UTF-8');

$escopo   = isAdmin() ? '' : ' WHERE user_id = :uid ';
$params   = [];
if (!isAdmin()) {
    $params[':uid'] = (int) $_SESSION['user_id'];
}

// Indicadores calculados no banco, respeitando o escopo do perfil.
$stmt = db()->prepare("SELECT status, COUNT(*) AS total FROM tickets{$escopo} GROUP BY status");
$stmt->execute($params);

$totais = ['pendente' => 0, 'em_atendimento' => 0, 'resolvido' => 0];
foreach ($stmt->fetchAll() as $linha) {
    if (isset($totais[$linha['status']])) {
        $totais[$linha['status']] = (int) $linha['total'];
    }
}
$totalGeral = array_sum($totais);

// Listagem com filtros opcionais.
$where  = [];
$params = [];

if (!isAdmin()) {
    $where[] = 't.user_id = :uid';
    $params[':uid'] = (int) $_SESSION['user_id'];
}

if ($statusFiltro !== '') {
    $where[] = 't.status = :status';
    $params[':status'] = $statusFiltro;
}

if ($categoriaFiltro !== '') {
    $where[] = 't.categoria = :categoria';
    $params[':categoria'] = $categoriaFiltro;
}

if ($busca !== '') {
    $where[] = '(t.titulo LIKE :busca_titulo OR t.descricao LIKE :busca_descricao)';
    $params[':busca_titulo']     = '%' . $busca . '%';
    $params[':busca_descricao']  = '%' . $busca . '%';
}

$sql = 'SELECT t.id, t.titulo, t.categoria, t.prioridade, t.status, t.created_at,
               u.nome AS autor_nome, u.email AS autor_email
        FROM tickets t
        INNER JOIN users u ON u.id = t.user_id';

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= " ORDER BY FIELD(t.status, 'pendente', 'em_atendimento', 'resolvido'),
                   FIELD(t.prioridade, 'alta', 'media', 'baixa'),
                   t.created_at DESC
          LIMIT 100";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$chamados = $stmt->fetchAll();

$hora    = (int) date('G');
$saudacao = $hora < 12 ? 'Bom dia' : ($hora < 18 ? 'Boa tarde' : 'Boa noite');
$primeiroNome = explode(' ', trim((string) ($_SESSION['nome'] ?? 'Usuário')))[0];
$temFiltro = $statusFiltro !== '' || $categoriaFiltro !== '' || $busca !== '';

$pageTitle = isAdmin() ? 'Painel administrativo' : 'Meus chamados';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <div class="eyebrow"><?= icon('spark', 'icon icon-sm') ?> Painel de acompanhamento</div>
        <h1 class="page-title"><?= e($saudacao) ?>, <?= e($primeiroNome) ?></h1>
        <p class="page-subtitle">
            <?php if (isAdmin()): ?>
                Visão geral de todos os chamados da empresa. Você pode alterar status e responder.
            <?php else: ?>
                Acompanhe seus chamados e o retorno do time de suporte.
            <?php endif; ?>
        </p>
    </div>

    <a href="criar_chamado.php" class="btn btn-brand">
        <?= icon('plus') ?> Novo chamado
    </a>
</div>

<div class="stat-grid">
    <a class="stat-card" href="index.php?status=pendente">
        <span class="stat-icon ic-pendente"><?= icon('clock') ?></span>
        <span class="stat-info">
            <span class="stat-label">Pendentes</span>
            <span class="stat-value"><?= (int) $totais['pendente'] ?></span>
            <span class="stat-foot"><?= isAdmin() ? 'aguardando triagem' : 'nos seus chamados' ?></span>
        </span>
    </a>

    <a class="stat-card" href="index.php?status=em_atendimento">
        <span class="stat-icon ic-andamento"><?= icon('progress') ?></span>
        <span class="stat-info">
            <span class="stat-label">Em atendimento</span>
            <span class="stat-value"><?= (int) $totais['em_atendimento'] ?></span>
            <span class="stat-foot"><?= isAdmin() ? 'em análise técnica' : 'sendo tratados' ?></span>
        </span>
    </a>

    <a class="stat-card" href="index.php?status=resolvido">
        <span class="stat-icon ic-resolvido"><?= icon('check') ?></span>
        <span class="stat-info">
            <span class="stat-label">Resolvidos</span>
            <span class="stat-value"><?= (int) $totais['resolvido'] ?></span>
            <span class="stat-foot"><?= isAdmin() ? 'concluídos' : 'finalizados' ?></span>
        </span>
    </a>
</div>

<form class="filter-bar" method="get" action="index.php" role="search">
    <div class="filter-grid">
        <div class="filter-search">
            <?= icon('search') ?>
            <label class="visually-hidden" for="q">Buscar chamados</label>
            <input class="form-control" type="search" id="q" name="q" maxlength="100"
                   value="<?= e($busca) ?>" placeholder="Buscar por título ou descrição…">
        </div>

        <div>
            <label class="visually-hidden" for="filtro-status">Status</label>
            <select class="form-select" id="filtro-status" name="status">
                <option value="">Todos os status</option>
                <?php foreach ($statusValidos as $s): ?>
                    <option value="<?= e($s) ?>" <?= $statusFiltro === $s ? 'selected' : '' ?>>
                        <?= e(status_label($s)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="visually-hidden" for="filtro-categoria">Categoria</label>
            <select class="form-select" id="filtro-categoria" name="categoria">
                <option value="">Todas as categorias</option>
                <?php foreach ($categoriaValidas as $c): ?>
                    <option value="<?= e($c) ?>" <?= $categoriaFiltro === $c ? 'selected' : '' ?>>
                        <?= e(categoria_label($c)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="d-flex gap-2">
            <button class="btn btn-brand flex-grow-1" type="submit"><?= icon('filter') ?> Filtrar</button>
            <?php if ($temFiltro): ?>
                <a class="btn btn-soft" href="index.php" title="Limpar filtros" aria-label="Limpar filtros">
                    <?= icon('close') ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
</form>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2 class="section-title"><?= isAdmin() ? 'Todos os chamados' : 'Seus chamados' ?></h2>
            <span class="muted small">
                <?= count($chamados) ?> <?= count($chamados) === 1 ? 'registro exibido' : 'registros exibidos' ?>
                <?= $temFiltro ? 'com os filtros atuais' : '' ?>
            </span>
        </div>
        <span class="cat-badge"><?= (int) $totalGeral ?> no total</span>
    </div>

    <?php if (!$chamados): ?>
        <div class="empty-state">
            <div class="empty-icon"><?= icon('inbox') ?></div>
            <h3><?= $temFiltro ? 'Nenhum chamado encontrado' : 'Nenhum chamado por aqui' ?></h3>
            <p>
                <?= $temFiltro
                    ? 'Ajuste ou limpe os filtros para ver outros registros.'
                    : 'Quando um chamado for aberto, ele aparecerá nesta lista.' ?>
            </p>
            <?php if ($temFiltro): ?>
                <a href="index.php" class="btn btn-soft btn-sm">Limpar filtros</a>
            <?php else: ?>
                <a href="criar_chamado.php" class="btn btn-brand btn-sm"><?= icon('plus') ?> Abrir chamado</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table data-table align-middle">
                <thead>
                    <tr>
                        <th scope="col">Chamado</th>
                        <?php if (isAdmin()): ?><th scope="col">Autor</th><?php endif; ?>
                        <th scope="col">Prioridade</th>
                        <th scope="col">Status</th>
                        <th scope="col">Abertura</th>
                        <th scope="col" class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($chamados as $t): ?>
                        <tr>
                            <td>
                                <div class="ticket-cell">
                                    <span class="ticket-dot"><?= icon('ticket') ?></span>
                                    <div>
                                        <a class="ticket-title" href="chamado.php?id=<?= (int) $t['id'] ?>">
                                            <?= e($t['titulo']) ?>
                                        </a>
                                        <div class="ticket-sub">
                                            #<?= str_pad((string) $t['id'], 4, '0', STR_PAD_LEFT) ?>
                                            · <?= e(categoria_label($t['categoria'])) ?>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <?php if (isAdmin()): ?>
                                <td>
                                    <div class="author-cell">
                                        <span class="avatar avatar-sm"><?= e(iniciais($t['autor_nome'])) ?></span>
                                        <span>
                                            <span class="author-name d-block"><?= e($t['autor_nome']) ?></span>
                                            <span class="author-mail"><?= e($t['autor_email']) ?></span>
                                        </span>
                                    </div>
                                </td>
                            <?php endif; ?>

                            <td><?= prioridade_badge($t['prioridade']) ?></td>
                            <td><?= status_badge($t['status']) ?></td>
                            <td class="text-nowrap muted"><?= e(data_br($t['created_at'])) ?></td>
                            <td>
                                <div class="d-flex justify-content-end gap-1">
                                    <a class="btn btn-icon btn-soft" href="chamado.php?id=<?= (int) $t['id'] ?>"
                                       title="Ver detalhes" aria-label="Ver chamado <?= e($t['titulo']) ?>">
                                        <?= icon('eye') ?>
                                    </a>

                                    <?php if (!isAdmin() && $t['status'] === 'pendente'): ?>
                                        <a class="btn btn-icon btn-soft" href="editar_chamado.php?id=<?= (int) $t['id'] ?>"
                                           title="Editar chamado" aria-label="Editar chamado <?= e($t['titulo']) ?>">
                                            <?= icon('edit') ?>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (isAdmin() || $t['status'] === 'pendente'): ?>
                                        <form method="post" action="excluir_chamado.php" class="m-0"
                                              onsubmit="return confirm('Excluir definitivamente este chamado?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                            <button class="btn btn-icon btn-soft text-danger" type="submit"
                                                    title="Excluir chamado" aria-label="Excluir chamado <?= e($t['titulo']) ?>">
                                                <?= icon('trash') ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

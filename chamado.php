<?php
/**
 * Detalhe do chamado — RF03 / RF04 / RF05 / RS06 (anti-IDOR).
 *
 * Funcionário só acessa os próprios chamados. Administrador acessa todos.
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/errors.php';

requireLogin();

$id = id_valido(campo_get('id'));
if ($id === null) {
    abortar(404, 'O chamado informado não existe.', 'Chamado não encontrado');
}

$stmt = db()->prepare(
    'SELECT t.*, u.nome AS autor_nome, u.email AS autor_email
     FROM tickets t
     INNER JOIN users u ON u.id = t.user_id
     WHERE t.id = :id
     LIMIT 1'
);
$stmt->execute([':id' => $id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    abortar(404, 'O chamado informado não existe ou foi removido.', 'Chamado não encontrado');
}

$proprio = (int) $ticket['user_id'] === (int) $_SESSION['user_id'];

// RS06 — funcionário não pode visualizar registro de terceiros via troca de ID.
if (!isAdmin() && !$proprio) {
    abortar(403, 'Você só pode visualizar os chamados abertos por você.', 'Acesso negado');
}

$ordemStatus = ['pendente' => 0, 'em_atendimento' => 1, 'resolvido' => 2];
$posicao     = $ordemStatus[$ticket['status']] ?? 0;

$proximos = [
    'pendente'       => ['em_atendimento' => 'Em atendimento'],
    'em_atendimento' => ['resolvido' => 'Resolvido'],
    'resolvido'      => [],
];
$opcoesStatus = [$ticket['status'] => 'Manter ' . status_label($ticket['status'])]
    + ($proximos[$ticket['status']] ?? []);

$pageTitle = 'Chamado #' . str_pad((string) $ticket['id'], 4, '0', STR_PAD_LEFT);
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <a class="eyebrow text-decoration-none" href="index.php"><?= icon('arrow-left', 'icon icon-sm') ?> Voltar ao painel</a>
        <h1 class="page-title">Chamado #<?= str_pad((string) $ticket['id'], 4, '0', STR_PAD_LEFT) ?></h1>
        <p class="page-subtitle">Detalhes, andamento e resposta do suporte.</p>
    </div>
    <?= status_badge($ticket['status']) ?>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <section class="panel">
            <div class="panel-body p-4">
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <?= prioridade_badge($ticket['prioridade']) ?>
                    <?= categoria_badge($ticket['categoria']) ?>
                    <span class="cat-badge">Aberto em <?= e(data_br($ticket['created_at'], false)) ?></span>
                </div>

                <h2 class="detail-title"><?= e($ticket['titulo']) ?></h2>

                <div class="meta-grid">
                    <span class="meta-item">
                        <?= icon('user') ?>
                        Aberto por <strong><?= e($ticket['autor_nome']) ?></strong>
                    </span>
                    <span class="meta-item">
                        <?= icon('calendar') ?>
                        <?= e(data_br($ticket['created_at'])) ?>
                    </span>
                    <span class="meta-item">
                        <?= icon('progress') ?>
                        Atualizado em <strong><?= e(data_br($ticket['updated_at'])) ?></strong>
                    </span>
                </div>

                <div class="detail-section">
                    <div class="detail-section-label">Descrição do problema</div>
                    <div class="detail-text"><?= e($ticket['descricao']) ?></div>
                </div>

                <div class="detail-section">
                    <div class="detail-section-label">Resposta do suporte</div>
                    <?php if (trim((string) $ticket['resposta']) !== ''): ?>
                        <div class="answer-box">
                            <div class="answer-author">
                                <?= icon('chat', 'icon icon-sm') ?>
                                Equipe de suporte
                                <span class="muted fw-normal">· <?= e(data_br($ticket['updated_at'])) ?></span>
                            </div>
                            <div class="detail-text"><?= e($ticket['resposta']) ?></div>
                        </div>
                    <?php else: ?>
                        <div class="sidebar-note">
                            <?= icon('clock') ?>
                            <span>Ainda não há resposta registrada. O time de suporte responderá após a triagem.</span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="detail-section">
                    <div class="detail-section-label">Fluxo de atendimento</div>
                    <div class="timeline">
                        <?php
                        $etapas = [
                            ['label' => 'Pendente', 'icone' => 'clock'],
                            ['label' => 'Em atendimento', 'icone' => 'progress'],
                            ['label' => 'Resolvido', 'icone' => 'check'],
                        ];
                        foreach ($etapas as $i => $etapa):
                            $classe = $i < $posicao ? 'done' : ($i === $posicao ? 'current' : '');
                        ?>
                            <div class="timeline-step <?= $classe ?>">
                                <span class="timeline-dot"><?= icon($etapa['icone']) ?></span>
                                <?= e($etapa['label']) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="col-lg-4">
        <div class="sidebar-stack">
            <?php if (isAdmin()): ?>
                <section class="panel">
                    <div class="panel-head">
                        <h2 class="section-title">Gerenciar atendimento</h2>
                        <span class="avatar avatar-sm"><?= e(iniciais($ticket['autor_nome'])) ?></span>
                    </div>
                    <div class="panel-body">
                        <form method="post" action="gerenciar_chamado.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $ticket['id'] ?>">

                            <div class="mb-3">
                                <label class="form-label" for="status">Status</label>
                                <select class="form-select" id="status" name="status" required>
                                    <?php foreach ($opcoesStatus as $valor => $rotulo): ?>
                                        <option value="<?= e($valor) ?>"><?= e($rotulo) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-hint">
                                    Fluxo permitido: Pendente → Em atendimento → Resolvido.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="resposta">Resposta ao funcionário</label>
                                <textarea class="form-control" id="resposta" name="resposta" rows="5"
                                          maxlength="5000"
                                          placeholder="Descreva o diagnóstico e a solução aplicada…"><?= e((string) $ticket['resposta']) ?></textarea>
                                <div class="form-hint">Obrigatória ao marcar como resolvido.</div>
                            </div>

                            <button class="btn btn-brand w-100" type="submit">
                                <?= icon('send') ?> Salvar atendimento
                            </button>
                        </form>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-head">
                        <h2 class="section-title">Zona de risco</h2>
                    </div>
                    <div class="panel-body">
                        <p class="muted small mb-3">
                            Excluir remove o chamado definitivamente. A ação fica registrada na auditoria.
                        </p>
                        <form method="post" action="excluir_chamado.php"
                              onsubmit="return confirm('Excluir definitivamente este chamado?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $ticket['id'] ?>">
                            <button class="btn btn-danger-soft w-100" type="submit">
                                <?= icon('trash') ?> Excluir chamado
                            </button>
                        </form>
                    </div>
                </section>

            <?php elseif ($ticket['status'] === 'pendente'): ?>
                <section class="panel">
                    <div class="panel-head">
                        <h2 class="section-title">Ações do chamado</h2>
                    </div>
                    <div class="panel-body">
                        <p class="muted small mb-3">
                            Este chamado ainda está <strong>pendente</strong>. Você pode editar os dados ou excluí-lo.
                        </p>

                        <div class="action-row">
                            <a class="btn btn-brand-soft flex-grow-1" href="editar_chamado.php?id=<?= (int) $ticket['id'] ?>">
                                <?= icon('edit') ?> Editar
                            </a>
                        </div>

                        <form class="mt-2" method="post" action="excluir_chamado.php"
                              onsubmit="return confirm('Excluir definitivamente este chamado?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $ticket['id'] ?>">
                            <button class="btn btn-danger-soft w-100" type="submit">
                                <?= icon('trash') ?> Excluir chamado
                            </button>
                        </form>
                    </div>
                </section>
            <?php else: ?>
                <div class="sidebar-note warning">
                    <?= icon('lock') ?>
                    <span>
                        Este chamado está <strong><?= e(mb_strtolower(status_label($ticket['status']), 'UTF-8')) ?></strong>.
                        Edição e exclusão estão bloqueadas para funcionários neste status.
                    </span>
                </div>
            <?php endif; ?>

            <div class="sidebar-note">
                <?= icon('shield') ?>
                <span>
                    Acesso restrito ao autor e aos administradores. As permissões são verificadas no servidor,
                    não apenas na interface.
                </span>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

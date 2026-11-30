<?php
/**
 * Atualização de status e resposta — RF04 / RS03.
 * Acesso exclusivo do administrador, sempre via POST + CSRF.
 */

require_once __DIR__ . '/includes/bootstrap.php';

requireAdmin();
exigir_post();
verify_csrf();

$id      = id_valido(campo_post('id'));
$status  = campo_post('status');
$resposta = trim(campo_post('resposta'));

$validos = ['pendente', 'em_atendimento', 'resolvido'];

if ($id === null) {
    flash('danger', 'Chamado inválido.');
    redirect('index.php');
}

if (!in_array($status, $validos, true)) {
    flash('danger', 'Status inválido. Use apenas as opções do fluxo.');
    redirect('chamado.php?id=' . $id);
}

$stmt = db()->prepare('SELECT id, user_id, titulo, status, resposta FROM tickets WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    flash('danger', 'Chamado não encontrado.');
    redirect('index.php');
}

// Fluxo: pendente -> em_atendimento -> resolvido (sem retroceder).
$transicoes = [
    'pendente'       => ['em_atendimento'],
    'em_atendimento' => ['resolvido'],
    'resolvido'      => [],
];
$atual = (string) $ticket['status'];

if ($status !== $atual && !in_array($status, $transicoes[$atual] ?? [], true)) {
    flash('danger', 'Transição de status inválida: ' . status_label($atual) . ' → ' . status_label($status) . '.');
    redirect('chamado.php?id=' . $id);
}

if (mb_strlen($resposta, 'UTF-8') > 5000) {
    flash('danger', 'A resposta deve ter no máximo 5000 caracteres.');
    redirect('chamado.php?id=' . $id);
}

if ($status === 'resolvido' && $resposta === '') {
    flash('warning', 'Para marcar o chamado como resolvido, registre a resposta ao funcionário.');
    redirect('chamado.php?id=' . $id);
}

// WHERE com o status lido evita sobrescrever uma alteração concorrente.
$stmt = db()->prepare(
    'UPDATE tickets SET status = :status, resposta = :resposta
     WHERE id = :id AND status = :status_atual'
);
$stmt->execute([
    ':status'       => $status,
    ':resposta'     => $resposta === '' ? null : $resposta,
    ':id'           => $id,
    ':status_atual' => $atual,
]);

if ($status !== $atual && $stmt->rowCount() === 0) {
    flash('warning', 'O chamado foi alterado por outro usuário. Recarregue e tente novamente.');
    redirect('chamado.php?id=' . $id);
}

$detalhe = 'Status: ' . $atual . ' → ' . $status;
if ($resposta !== (string) $ticket['resposta']) {
    $detalhe .= '; resposta atualizada';
}
audit('chamado_gerenciado', 'ticket', $id, $detalhe);

flash('success', 'Atendimento atualizado com sucesso.');
redirect('chamado.php?id=' . $id);

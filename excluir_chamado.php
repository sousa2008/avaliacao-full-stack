<?php
/**
 * Exclusão de chamado — RS06 / RS07.
 *
 * Regras: administrador exclui qualquer chamado; funcionário exclui apenas
 * o próprio chamado enquanto estiver pendente. Exclusão só via POST + CSRF.
 */

require_once __DIR__ . '/includes/bootstrap.php';

requireLogin();
exigir_post();
verify_csrf();

$id = id_valido(campo_post('id'));

if ($id === null) {
    flash('danger', 'Chamado inválido.');
    redirect('index.php');
}

$stmt = db()->prepare('SELECT id, user_id, titulo, status FROM tickets WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    flash('danger', 'Chamado não encontrado.');
    redirect('index.php');
}

$proprio = (int) $ticket['user_id'] === (int) $_SESSION['user_id'];
$podeExcluir = isAdmin() || ($proprio && $ticket['status'] === 'pendente');

if (!$podeExcluir) {
    http_response_code(403);
    exit('Acesso negado. Você não pode excluir este chamado.');
}

if (isAdmin()) {
    $stmt = db()->prepare('DELETE FROM tickets WHERE id = :id');
    $stmt->execute([':id' => $id]);
} else {
    // Condições repetidas na query: defesa em profundidade contra corrida/IDOR.
    $stmt = db()->prepare(
        "DELETE FROM tickets WHERE id = :id AND user_id = :user_id AND status = 'pendente'"
    );
    $stmt->execute([
        ':id'      => $id,
        ':user_id' => (int) $_SESSION['user_id'],
    ]);

    if ($stmt->rowCount() === 0) {
        http_response_code(403);
        exit('Acesso negado. O chamado não está mais pendente.');
    }
}

audit('chamado_excluido', 'ticket', $id, 'Chamado excluído: ' . $ticket['titulo']);

flash('success', 'Chamado excluído com sucesso.');
redirect('index.php');

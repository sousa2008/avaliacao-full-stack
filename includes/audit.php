<?php
/**
 * Registro de auditoria das ações relevantes.
 *
 * A gravação nunca deve derrubar a requisição principal: qualquer falha é
 * apenas registrada no log do PHP.
 */

require_once __DIR__ . '/../config/database.php';

function audit(
    string $acao,
    ?string $entidade = null,
    ?int $entidadeId = null,
    ?string $detalhe = null
): void {
    try {
        $stmt = db()->prepare(
            'INSERT INTO audit_logs (user_id, acao, entidade, entidade_id, detalhe, ip)
             VALUES (:user_id, :acao, :entidade, :entidade_id, :detalhe, :ip)'
        );

        $stmt->execute([
            ':user_id'     => $_SESSION['user_id'] ?? null,
            ':acao'        => mb_substr($acao, 0, 60, 'UTF-8'),
            ':entidade'    => $entidade !== null ? mb_substr($entidade, 0, 40, 'UTF-8') : null,
            ':entidade_id' => $entidadeId,
            ':detalhe'     => $detalhe !== null ? mb_substr($detalhe, 0, 255, 'UTF-8') : null,
            ':ip'          => (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli'),
        ]);
    } catch (Throwable $e) {
        error_log('[sistema-chamados] Falha na auditoria: ' . $e->getMessage());
    }
}

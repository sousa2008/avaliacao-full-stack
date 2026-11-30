<?php
/**
 * Painel visual compartilhado pelas telas de login e cadastro.
 */
require_once __DIR__ . '/icons.php';
?>
<aside class="auth-visual">
    <a class="auth-brand" href="login.php">
        <span class="brand-mark"><?= icon('ticket', 'brand-icon') ?></span>
        <span>
            <strong>Central de Chamados</strong>
            <small>Suporte técnico interno</small>
        </span>
    </a>

    <div class="auth-copy">
        <h1>Suporte organizado,<br>acesso sob controle.</h1>
        <p>Abra chamados, acompanhe o atendimento e mantenha cada informação visível apenas para quem deve vê-la.</p>

        <ul class="auth-features">
            <li>
                <span class="feature-icon"><?= icon('lock') ?></span>
                Senhas protegidas com hashing
            </li>
            <li>
                <span class="feature-icon"><?= icon('shield') ?></span>
                Permissões verificadas no servidor
            </li>
            <li>
                <span class="feature-icon"><?= icon('chat') ?></span>
                Histórico e respostas centralizados
            </li>
        </ul>
    </div>

    <div class="auth-footnote">
        Projeto acadêmico Full Stack · Dados de demonstração fictícios
    </div>
</aside>

<?php
/**
 * Fecha o <main> aberto pelo header, carrega o JS do Bootstrap.
 */
?>
</main>

<footer class="app-footer">
    <div class="container app-container d-flex flex-wrap justify-content-between gap-2">
        <span>Central de Chamados · MVP acadêmico <?= date('Y') ?></span>
        <span class="footer-secure"><?= icon('shield', 'icon icon-sm') ?> Acesso protegido por perfil</span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

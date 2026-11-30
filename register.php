<?php
/**
 * Cadastro público — RF01 / RS09 / RS10.
 *
 * O perfil NUNCA é lido da requisição: todo cadastro público nasce
 * como 'funcionario' no servidor.
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$pageTitle = 'Criar conta';
$bodyClass = 'auth-body';

$nome     = '';
$email    = '';
$erros    = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $nome         = trim(preg_replace('/\s+/u', ' ', campo_post('nome')) ?? '');
    $email        = mb_strtolower(trim(campo_post('email')), 'UTF-8');
    $senha        = campo_post('senha');
    $confirmacao  = campo_post('confirmacao');

    if (mb_strlen($nome, 'UTF-8') < 3 || mb_strlen($nome, 'UTF-8') > 100) {
        $erros['nome'] = 'Informe um nome entre 3 e 100 caracteres.';
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $erros['email'] = 'Informe um e-mail válido com até 150 caracteres.';
    }

    if (strlen($senha) < 8) {
        $erros['senha'] = 'A senha deve ter pelo menos 8 caracteres.';
    } elseif (strlen($senha) > 72) {
        $erros['senha'] = 'A senha deve ter no máximo 72 caracteres.';
    }

    if ($confirmacao !== $senha) {
        $erros['confirmacao'] = 'A confirmação não corresponde à senha.';
    }

    if (!$erros) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);

        if ($stmt->fetch()) {
            $erros['email'] = 'Este e-mail já está cadastrado.';
        } else {
            try {
                $stmt = db()->prepare(
                    'INSERT INTO users (nome, email, password_hash, perfil)
                     VALUES (:nome, :email, :hash, :perfil)'
                );
                $stmt->execute([
                    ':nome'   => $nome,
                    ':email'  => $email,
                    ':hash'   => password_hash($senha, PASSWORD_DEFAULT),
                    // Perfil fixo no servidor — qualquer "perfil=admin" no POST é ignorado.
                    ':perfil' => 'funcionario',
                ]);

                $novoId = (int) db()->lastInsertId();
                audit('cadastro', 'usuario', $novoId, 'Novo funcionário cadastrado: ' . $email);

                redirect('login.php?cadastro=1');
            } catch (PDOException $e) {
                error_log('[sistema-chamados] Cadastro: ' . $e->getMessage());

                if ((string) $e->getCode() === '23000') {
                    $erros['email'] = 'Este e-mail já está cadastrado.';
                } else {
                    $erros['geral'] = 'Não foi possível concluir o cadastro. Tente novamente.';
                }
            }
        }
    }
}
?>
<?php require __DIR__ . '/includes/head.php'; ?>

<main class="auth-main">
    <div class="auth-card">
        <?php require __DIR__ . '/includes/auth_side.php'; ?>

        <section class="auth-form" aria-labelledby="titulo-cadastro">
            <div class="auth-form-inner">
                <div class="auth-mobile-brand">
                    <a class="brand text-decoration-none" href="login.php">
                        <span class="brand-mark"><?= icon('ticket', 'brand-icon') ?></span>
                        <span class="brand-text">
                            <strong>Central de Chamados</strong>
                            <small>Suporte técnico interno</small>
                        </span>
                    </a>
                </div>

                <h2 class="auth-title" id="titulo-cadastro">Criar conta</h2>
                <p class="auth-subtitle">Cadastre-se como funcionário e abra seu primeiro chamado.</p>

                <?php if (!empty($erros['geral'])): ?>
                    <div class="alert alert-danger app-alert" role="alert">
                        <?= icon('alert') ?><span><?= e($erros['geral']) ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" action="register.php" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label" for="nome">Nome completo</label>
                        <div class="input-icon">
                            <?= icon('user') ?>
                            <input class="form-control<?= isset($erros['nome']) ? ' is-invalid' : '' ?>"
                                   type="text" id="nome" name="nome" value="<?= e($nome) ?>"
                                   placeholder="Seu nome" autocomplete="name" maxlength="100" required autofocus>
                        </div>
                        <?php if (isset($erros['nome'])): ?>
                            <div class="form-error"><?= e($erros['nome']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="email">E-mail corporativo</label>
                        <div class="input-icon">
                            <?= icon('mail') ?>
                            <input class="form-control<?= isset($erros['email']) ? ' is-invalid' : '' ?>"
                                   type="email" id="email" name="email" value="<?= e($email) ?>"
                                   placeholder="nome@empresa.com" autocomplete="username" maxlength="150" required>
                        </div>
                        <?php if (isset($erros['email'])): ?>
                            <div class="form-error"><?= e($erros['email']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="row g-2">
                        <div class="col-sm-6 mb-3">
                            <label class="form-label" for="senha">Senha</label>
                            <div class="input-icon">
                                <?= icon('lock') ?>
                                <input class="form-control<?= isset($erros['senha']) ? ' is-invalid' : '' ?>"
                                       type="password" id="senha" name="senha"
                                       placeholder="Mín. 8 caracteres" autocomplete="new-password" required>
                            </div>
                            <?php if (isset($erros['senha'])): ?>
                                <div class="form-error"><?= e($erros['senha']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-sm-6 mb-3">
                            <label class="form-label" for="confirmacao">Confirmar senha</label>
                            <div class="input-icon">
                                <?= icon('lock') ?>
                                <input class="form-control<?= isset($erros['confirmacao']) ? ' is-invalid' : '' ?>"
                                       type="password" id="confirmacao" name="confirmacao"
                                       placeholder="Repita a senha" autocomplete="new-password" required>
                            </div>
                            <?php if (isset($erros['confirmacao'])): ?>
                                <div class="form-error"><?= e($erros['confirmacao']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <p class="form-hint mb-4">
                        <?= icon('shield', 'icon icon-sm') ?>
                        Todo cadastro público recebe o perfil <strong>Funcionário</strong>.
                    </p>

                    <button class="btn btn-brand w-100" type="submit">
                        Criar minha conta <?= icon('arrow-right') ?>
                    </button>
                </form>

                <p class="auth-links text-center mt-3 mb-0">
                    Já possui conta? <a href="login.php">Entrar</a>
                </p>
            </div>
        </section>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

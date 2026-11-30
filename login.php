<?php
/**
 * Autenticação — RF02 / RS01 / RS08.
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$pageTitle = 'Entrar';
$bodyClass = 'auth-body';
$email     = '';
$erro      = '';

// Hash descartável para manter tempo de resposta semelhante quando o e-mail
// não existe (reduz enumeração de usuários).
const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $email = mb_strtolower(trim(campo_post('email')), 'UTF-8');
    $senha = campo_post('senha');
    $ip    = client_ip();

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $senha === '') {
        $erro = 'Informe um e-mail válido e a senha.';
    } elseif (login_attempts_exceeded($email, $ip)) {
        $erro = 'Muitas tentativas inválidas. Aguarde 15 minutos e tente novamente.';
        audit('login_bloqueado', 'usuario', null, 'Bloqueio temporário para ' . $email);
    } else {
        $stmt = db()->prepare(
            'SELECT id, nome, email, password_hash, perfil FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch();

        $hash = $usuario['password_hash'] ?? DUMMY_HASH;
        $senhaOk = password_verify($senha, $hash);

        if ($usuario && $senhaOk) {
            clear_login_attempts($email, $ip);

            // Rehash transparente se o algoritmo padrão mudar.
            if (password_needs_rehash($usuario['password_hash'], PASSWORD_DEFAULT)) {
                $novoHash = password_hash($senha, PASSWORD_DEFAULT);
                $up = db()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
                $up->execute([':hash' => $novoHash, ':id' => $usuario['id']]);
            }

            establish_session($usuario);
            audit('login', 'usuario', (int) $usuario['id'], 'Login realizado');

            redirect('index.php');
        }

        record_failed_login($email, $ip);
        audit('login_falhou', 'usuario', null, 'Credenciais inválidas para ' . $email);
        $erro = 'E-mail ou senha inválidos.';
    }
}

$avisos = [];
if (isset($_GET['saiu'])) {
    $avisos[] = ['success', 'Sessão encerrada com segurança. Até logo!'];
}
if (isset($_GET['expirado'])) {
    $avisos[] = ['warning', 'Sua sessão expirou por inatividade. Entre novamente.'];
}
if (isset($_GET['cadastro'])) {
    $avisos[] = ['success', 'Cadastro realizado! Faça login para abrir seu primeiro chamado.'];
}
?>
<?php require __DIR__ . '/includes/head.php'; ?>

<main class="auth-main">
    <div class="auth-card">
        <?php require __DIR__ . '/includes/auth_side.php'; ?>

        <section class="auth-form" aria-labelledby="titulo-login">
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

                <h2 class="auth-title" id="titulo-login">Bem-vindo de volta</h2>
                <p class="auth-subtitle">Entre com sua conta corporativa para continuar.</p>

                <?php foreach ($avisos as [$tipo, $mensagem]): ?>
                    <div class="alert alert-<?= e($tipo) ?> app-alert" role="alert">
                        <?= icon('check') ?><span><?= e($mensagem) ?></span>
                    </div>
                <?php endforeach; ?>

                <?php if ($erro !== ''): ?>
                    <div class="alert alert-danger app-alert" role="alert">
                        <?= icon('alert') ?><span><?= e($erro) ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" action="login.php" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label" for="email">E-mail</label>
                        <div class="input-icon">
                            <?= icon('mail') ?>
                            <input class="form-control" type="email" id="email" name="email"
                                   value="<?= e($email) ?>" placeholder="nome@empresa.com"
                                   autocomplete="username" maxlength="150" required autofocus>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="senha">Senha</label>
                        <div class="input-icon">
                            <?= icon('lock') ?>
                            <input class="form-control" type="password" id="senha" name="senha"
                                   placeholder="Sua senha" autocomplete="current-password" required>
                        </div>
                    </div>

                    <button class="btn btn-brand w-100" type="submit">
                        Entrar <?= icon('arrow-right') ?>
                    </button>
                </form>

                <div class="auth-divider">ou</div>

                <p class="auth-links text-center mb-3">
                    Ainda não tem conta? <a href="register.php">Criar cadastro</a>
                </p>

                <div class="demo-box">
                    <strong>Acesso de demonstração</strong><br>
                    Admin: <code>roberto@chamados.test</code> / <code>Admin@123</code><br>
                    Funcionário: <code>carlos@chamados.test</code> / <code>Carlos@123</code>
                </div>
            </div>
        </section>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

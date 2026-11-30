<?php
/**
 * Seed de demonstração — executa apenas pela linha de comando.
 *
 * ATENÇÃO: recria as tabelas do banco `sistema_chamados` e apaga os dados
 * existentes. Use somente em ambiente local de desenvolvimento.
 *
 * Uso: php seed.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}

require __DIR__ . '/config/database.php';

echo PHP_EOL . "Central de Chamados — inicialização do banco" . PHP_EOL;
echo str_repeat('=', 52) . PHP_EOL;

try {
    // 1) Cria o banco se ainda não existir (conexão sem dbname).
    $serverDsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
    $server = new PDO($serverDsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $server->exec(sprintf(
        'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
        str_replace('`', '', DB_NAME)
    ));
    echo "[1/3] Banco '" . DB_NAME . "' disponível." . PHP_EOL;

    // 2) Recria a estrutura a partir de sql/schema.sql.
    $pdo = db();

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach (['audit_logs', 'login_attempts', 'tickets', 'users'] as $tabela) {
        $pdo->exec("DROP TABLE IF EXISTS `{$tabela}`");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    $schema = file_get_contents(__DIR__ . '/sql/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('Não foi possível ler sql/schema.sql');
    }

    // Remove comentários de linha antes de dividir por ';'.
    $schema = preg_replace('/^\s*--.*$/m', '', $schema) ?? $schema;

    foreach (explode(';', $schema) as $comando) {
        $comando = trim($comando);
        if ($comando === '' || preg_match('/^(CREATE DATABASE|USE)\b/i', $comando)) {
            continue;
        }
        $pdo->exec($comando);
    }
    echo "[2/3] Tabelas users, tickets, login_attempts e audit_logs criadas." . PHP_EOL;

    // 3) Usuários fictícios (senhas fortes apenas para demonstração local).
    $usuarios = [
        [
            'nome'   => 'Roberto Alves',
            'email'  => 'roberto@chamados.test',
            'senha'  => 'Admin@123',
            'perfil' => 'admin',
        ],
        [
            'nome'   => 'Carlos Pereira',
            'email'  => 'carlos@chamados.test',
            'senha'  => 'Carlos@123',
            'perfil' => 'funcionario',
        ],
        [
            'nome'   => 'Mariana Souza',
            'email'  => 'mariana@chamados.test',
            'senha'  => 'Mariana@123',
            'perfil' => 'funcionario',
        ],
    ];

    $pdo->beginTransaction();

    $inserirUsuario = $pdo->prepare(
        'INSERT INTO users (nome, email, password_hash, perfil) VALUES (:nome, :email, :hash, :perfil)'
    );

    $ids = [];
    foreach ($usuarios as $u) {
        $inserirUsuario->execute([
            ':nome'   => $u['nome'],
            ':email'  => $u['email'],
            ':hash'   => password_hash($u['senha'], PASSWORD_DEFAULT),
            ':perfil' => $u['perfil'],
        ]);
        $ids[$u['email']] = (int) $pdo->lastInsertId();
    }

    // Chamados de exemplo (Carlos e Mariana possuem registros distintos).
    $chamados = [
        [
            'email'      => 'carlos@chamados.test',
            'titulo'     => 'Impressora do 2º andar indisponível',
            'descricao'  => "A impressora HP LaserJet do 2º andar não responde desde a manhã.\nJá reiniciei o equipamento, mas o painel continua exibindo erro de conexão.",
            'categoria'  => 'hardware',
            'prioridade' => 'alta',
            'status'     => 'pendente',
            'resposta'   => null,
            'horas'      => 2,
        ],
        [
            'email'      => 'carlos@chamados.test',
            'titulo'     => 'Falha de conexão com a VPN',
            'descricao'  => 'Ao conectar na VPN corporativa recebo a mensagem "não foi possível estabelecer o túnel". O problema ocorre apenas na rede de casa.',
            'categoria'  => 'rede',
            'prioridade' => 'media',
            'status'     => 'em_atendimento',
            'resposta'   => 'Chamado em análise pelo time de infraestrutura. Solicitamos teste com o cliente VPN atualizado.',
            'horas'      => 26,
        ],
        [
            'email'      => 'carlos@chamados.test',
            'titulo'     => 'Notebook superaquecendo',
            'descricao'  => 'O notebook desliga sozinho após cerca de 30 minutos de uso. As saídas de ar estão quentes e o ventilador faz ruído constante.',
            'categoria'  => 'hardware',
            'prioridade' => 'alta',
            'status'     => 'pendente',
            'resposta'   => null,
            'horas'      => 6,
        ],
        [
            'email'      => 'mariana@chamados.test',
            'titulo'     => 'Instalação do pacote Office',
            'descricao'  => 'Preciso do Microsoft Office instalado na estação de trabalho para finalizar os relatórios mensais.',
            'categoria'  => 'software',
            'prioridade' => 'baixa',
            'status'     => 'resolvido',
            'resposta'   => 'Pacote Office instalado e ativado na estação. Validado com a usuária.',
            'horas'      => 120,
        ],
        [
            'email'      => 'mariana@chamados.test',
            'titulo'     => 'Computador lento ao abrir planilhas',
            'descricao'  => 'A máquina demora vários minutos para abrir planilhas grandes. Já limpei os arquivos temporários sem melhora.',
            'categoria'  => 'software',
            'prioridade' => 'media',
            'status'     => 'pendente',
            'resposta'   => null,
            'horas'      => 4,
        ],
        [
            'email'      => 'mariana@chamados.test',
            'titulo'     => 'Acesso à pasta compartilhada do Financeiro',
            'descricao'  => 'Meu usuário perdeu o acesso à pasta compartilhada do Financeiro após a troca de senha.',
            'categoria'  => 'rede',
            'prioridade' => 'alta',
            'status'     => 'em_atendimento',
            'resposta'   => 'Permissões sendo revisadas pelo administrador de rede.',
            'horas'      => 18,
        ],
    ];

    $inserirChamado = $pdo->prepare(
        'INSERT INTO tickets
            (user_id, titulo, descricao, categoria, prioridade, status, resposta, created_at, updated_at)
         VALUES
            (:user_id, :titulo, :descricao, :categoria, :prioridade, :status, :resposta, :created_at, :updated_at)'
    );

    foreach ($chamados as $c) {
        $criado = date('Y-m-d H:i:s', time() - ($c['horas'] * 3600));
        $atualizado = $c['status'] === 'pendente'
            ? $criado
            : date('Y-m-d H:i:s', time() - max(1, (int) ($c['horas'] / 2)) * 3600);

        $inserirChamado->execute([
            ':user_id'    => $ids[$c['email']],
            ':titulo'     => $c['titulo'],
            ':descricao'  => $c['descricao'],
            ':categoria'  => $c['categoria'],
            ':prioridade' => $c['prioridade'],
            ':status'     => $c['status'],
            ':resposta'   => $c['resposta'],
            ':created_at' => $criado,
            ':updated_at' => $atualizado,
        ]);
    }

    $pdo->commit();

    echo "[3/3] 3 usuários e 6 chamados de exemplo inseridos." . PHP_EOL;
    echo str_repeat('=', 52) . PHP_EOL;
    echo "Credenciais de demonstração (ambiente local):" . PHP_EOL;
    echo "  Administrador : roberto@chamados.test / Admin@123" . PHP_EOL;
    echo "  Funcionário   : carlos@chamados.test  / Carlos@123" . PHP_EOL;
    echo "  Funcionária   : mariana@chamados.test / Mariana@123" . PHP_EOL;
    echo PHP_EOL . "Pronto. Acesse http://localhost/sistema-chamados/" . PHP_EOL;
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, PHP_EOL . 'ERRO: ' . $e->getMessage() . PHP_EOL);
    error_log('[sistema-chamados] Seed falhou: ' . $e->getMessage());
    exit(1);
}

# Relatório de Testes e Auditoria de Segurança

Os testes abaixo foram executados em ambiente local (`http://localhost/sistema-chamados`) via suíte automatizada em `tests/` e validação manual utilizando os usuários criados pelo script `seed.php`:
* **Roberto Alves** (`roberto@chamados.test`) — Perfil: `admin`
* **Carlos Pereira** (`carlos@chamados.test`) — Perfil: `funcionario`
* **Mariana Souza** (`mariana@chamados.test`) — Perfil: `funcionario`

## Checklist de Auditoria (12 Cenários)

| # | Teste | Procedimento Executado | Resultado Esperado | Status |
| :--- | :--- | :--- | :--- | :--- |
| 1 | **Acesso sem autenticação** | Em sessão sem login ativo, acessadas diretamente as rotas `index.php` e `criar_chamado.php`. | Redirecionamento imediato para `login.php` sem exibir dados. | [x] Aprovado |
| 2 | **Credenciais inválidas** | Tentativa de login com `carlos@chamados.test` e senha incorreta. | Autenticação rejeitada com mensagem genérica sem revelar qual campo falhou. | [x] Aprovado |
| 3 | **Armazenamento de senhas** | Consulta `SELECT email, password_hash FROM users` executada diretamente no MySQL. | Todas as senhas armazenadas como hash Bcrypt (`$2y$...`), nenhuma em texto puro. | [x] Aprovado |
| 4 | **Acesso a registros de terceiros (IDOR)** | Logado como `Carlos`, alterada a URL para `editar_chamado.php?id=4` (chamado pertencente à `Mariana`). | Servidor bloqueou a operação com HTTP `403`. | [x] Aprovado |
| 5 | **Escalonamento de privilégios** | No formulário `register.php`, enviado parâmetro `perfil=admin` na requisição `POST`. | Conta criada com sucesso, mas gravada no banco como `funcionario`. | [x] Aprovado |
| 6 | **Acesso administrativo indevido** | Logado como `Carlos` (`funcionario`), enviada requisição `POST` direta para `gerenciar_chamado.php`. | Bloqueio imediato via `requireAdmin()` com HTTP `403`. | [x] Aprovado |
| 7 | **Manipulação de status** | Tentativa de alteração de status por conta de funcionário e tentativa de retrocesso de status pelo admin. | Rejeitado pelo servidor (`gerenciar_chamado.php` exige `admin` e valida a máquina de estados). | [x] Aprovado |
| 8 | **SQL Injection** | Inserido payload `' OR 1=1 --` nos campos de login, busca (`?q=`) e abertura de chamado. | Tratado literalmente como string via PDO Prepared Statements, sem alterar a query. | [x] Aprovado |
| 9 | **Cross-Site Scripting (XSS)** | Aberto chamado contendo `<script>alert('XSS')</script>` no título e na descrição. | Conteúdo escapado via `htmlspecialchars` (`e()`), exibido como texto puro sem execução de script. | [x] Aprovado |
| 10 | **CSRF** | Enviada requisição `POST` de exclusão e logout com token CSRF ausente ou inválido. | Servidor rejeitou ambas as requisições com HTTP `403`. | [x] Aprovado |
| 11 | **Restrição de edição/exclusão** | Logado como `Carlos`, acessado `editar_chamado.php?id=2` (chamado próprio já `em_atendimento`) e tentada exclusão via `POST`. | Operação bloqueada pelo servidor com HTTP `403`. | [x] Aprovado |
| 12 | **Encerramento da sessão** | Acionado o logout (`POST` em `logout.php`) e tentado novo acesso a `index.php` com o cookie anterior. | Sessão destruída e acesso bloqueado, exigindo nova autenticação. | [x] Aprovado |

**Testes Adicionais Validados:**
* Bloqueio temporário após 5 tentativas sucessivas de login inválido (`login_attempts`).
* Registro de trilha de auditoria (`audit_logs`) para eventos de login, falha de autenticação e criação/alteração de chamados.

**Resumo Final:** **12 aprovados** / 0 reprovados / 0 não testados.
# Relatório de Segurança e Justificativas Técnicas

Este documento detalha as contramedidas implementadas no back-end para atender aos requisitos obrigatórios de segurança (`RS01` a `RS10`).

## Por que ocultar botões na interface não é segurança?
Elementos HTML/CSS ocultos no front-end podem ser facilmente reexibidos ou ignorados por qualquer usuário utilizando o DevTools do navegador (`F12`), cURL ou interceptadores de requisição HTTP. Por essa razão, **todas as regras de autenticação, autorização, propriedade de registros e validação de estado são verificadas obrigatoriamente no servidor (PHP + SQL)** antes de qualquer leitura ou alteração no banco de dados.

## Matriz de Implementação (RS01 a RS10)

| ID | Requisito | Implementação no Código |
| :--- | :--- | :--- |
| **RS01** | Proteção de senhas | Senhas armazenadas exclusivamente via `password_hash($senha, PASSWORD_DEFAULT)` em `register.php` e `seed.php`, e validadas com `password_verify()` em `login.php`. |
| **RS02** | Proteção de páginas privadas | Todas as páginas internas chamam `requireLogin()` logo no início da execução (`index.php`, `chamado.php`, `criar_chamado.php`, `editar_chamado.php`, `excluir_chamado.php`), redirecionando usuários não autenticados para `login.php`. |
| **RS03** | Controle de permissões (RBAC) | Rotas administrativas (`gerenciar_chamado.php`) exigem `requireAdmin()`, retornando HTTP `403` para funcionários. No `index.php`, a cláusula `WHERE t.user_id = :uid` é injetada automaticamente quando `!isAdmin()`. |
| **RS04** | Prevenção de SQL Injection | Toda comunicação com o MySQL utiliza **PDO com Prepared Statements** (`prepare()` + `execute()` com parâmetros nomeados) e `PDO::ATTR_EMULATE_PREPARES => false` em `config/database.php`. |
| **RS05** | Prevenção de XSS | Todas as saídas dinâmicas provenientes do banco ou da requisição são escapadas com o helper `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`) antes de serem renderizadas no HTML. |
| **RS06** | Prevenção de IDOR | Em `chamado.php`, `editar_chamado.php` e `excluir_chamado.php`, o servidor compara `(int) $ticket['user_id'] === (int)$_SESSION['user_id']`, bloqueando com HTTP `403` tentativas de acesso ou alteração de chamados de terceiros via manipulação de ID. |
| **RS07** | Proteção contra CSRF | Formulários `POST` (`login.php`, `register.php`, `logout.php`, `criar_chamado.php`, `editar_chamado.php`, `excluir_chamado.php`, `gerenciar_chamado.php`) incluem `csrf_field()` e validam o token via `verify_csrf()` usando `hash_equals()`. |
| **RS08** | Segurança da sessão | Cookies configurados com `HttpOnly` e `SameSite=Lax`; regeneração do ID de sessão (`session_regenerate_id(true)`) após login bem-sucedido e invalidação completa (`destroySession()`) no `logout.php` via `POST`. |
| **RS09** | Validação server-side | Comprimento de strings (`mb_strlen`), formato de e-mail (`filter_var`), listas brancas (`in_array` para categoria, prioridade e status) e regras de transição de estado são validados no PHP independentemente dos atributos HTML. |
| **RS10** | Escalonamento de privilégios | Em `register.php`, qualquer campo `perfil` enviado no `POST` é ignorado; o `INSERT` fixa `':perfil' => 'funcionario'` diretamente no servidor. |

## Controles Adicionais Implementados
* **Defesa em profundidade nas queries:** `editar_chamado.php` e `excluir_chamado.php` repetem `AND user_id = :user_id AND status = 'pendente'` diretamente nas instruções SQL `UPDATE` e `DELETE`.
* **Trilha de auditoria (`audit_logs`) e controle de tentativas (`login_attempts`):** Registro de eventos críticos (cadastro, login, logout, criação, edição, atendimento e exclusão de chamados) e bloqueio temporário após 5 tentativas inválidas de login.
* **Isolamento do `seed.php`:** Execução restrita ao modo CLI (`PHP_SAPI === 'cli'`), retornando HTTP `404` caso acessado pela web.
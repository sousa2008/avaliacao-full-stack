# Registro de Engenharia de Prompts

Documentação dos prompts estruturados utilizados no desenvolvimento incremental da aplicação.

## Etapa 1 — Planejamento e Arquitetura
> Analise os requisitos da atividade fornecida (sistema seguro de chamados em PHP e MySQL com perfis Funcionário e Administrador). Organize um backlog técnico priorizado (MoSCoW), identifique as dependências entre as funcionalidades, proponha uma arquitetura monolítica simples e defina critérios de aceitação. Ainda não escreva código. Apresente as decisões técnicas e suas justificativas.

## Etapa 2 — Modelagem Relacional e Seed Inicial
> Com base nos requisitos e no planejamento aprovado, proponha a modelagem relacional do banco de dados MySQL (`users`, `tickets`, `login_attempts` e `audit_logs`). Justifique os tipos de dados, chaves primárias/estrangeiras e restrições `ENUM`. Gere o script `sql/schema.sql` e o script `seed.php` (executável apenas via CLI) contendo o administrador Roberto e os funcionários Carlos e Mariana com chamados distintos e senhas com `password_hash()`.

## Etapa 3 — Implementação Incremental (Segurança, Autenticação e CRUD)
> Implemente as funcionalidades do backlog aprovado usando PHP 8 + PDO (`ATTR_EMULATE_PREPARES => false`):
> 1. Núcleo de segurança (`config/database.php`, `includes/bootstrap.php`, CSRF com `hash_equals`, helpers de escape HTML e controle de sessão).
> 2. Autenticação (`register.php` forçando `perfil = 'funcionario'` no servidor, `login.php` com `session_regenerate_id(true)` e `logout.php` via POST + CSRF).
> 3. Painel (`index.php`) com contadores dinâmicos escopados por perfil e CRUD completo (`criar_chamado.php`, `chamado.php`, `editar_chamado.php`, `excluir_chamado.php` e `gerenciar_chamado.php`) garantindo proteção anti-IDOR e bloqueio de edição/exclusão fora do status `pendente`.

## Etapa 4 — Auditoria de Segurança e Testes
> Atue como um auditor de segurança de aplicações web. Analise o código local verificando autenticação, autorização RBAC, SQL Injection, XSS, CSRF, IDOR, gerenciamento de sessões e escalonamento de privilégios (`RS01` a `RS10`). Garanta que nenhuma verificação dependa apenas da interface, gere testes automatizados em `tests/` e documente os resultados.
# Planejamento Técnico — Sistema Seguro de Chamados (MVP)

## 1. Escopo e Priorização (MoSCoW)

### Must Have (Obrigatório para o MVP)
* **Autenticação e Cadastro (RF01, RF02):** Registro público forçando perfil `funcionario` (e-mail único), login com `password_verify()`, regeneração de ID de sessão (`RS08`) e logout com destruição completa da sessão.
* **Gestão de Chamados - Funcionário (RF03, RF04):** Abertura de chamados com status inicial `pendente`, listagem restrita aos próprios chamados, edição e exclusão permitidas apenas enquanto o status for `pendente`.
* **Gestão de Chamados - Administrador (RF03, RF04):** Listagem global identificando o autor, alteração de fluxo (`pendente` -> `em_atendimento` -> `resolvido`), registro de resposta técnica e exclusão de qualquer chamado.
* **Painel de Indicadores (RF05):** Contadores dinâmicos (`Pendentes`, `Em atendimento`, `Resolvidos`) filtrados por perfil no back-end.
* **Blindagem de Segurança (RS01 a RS10):** Hashing Bcrypt/Argon2, PDO com Prepared Statements, escape XSS (`htmlspecialchars`), validação de propriedade anti-IDOR, tokens CSRF em formulários `POST`, validação server-side e bloqueio de escalonamento de privilégio.

### Should Have (Desejável se houver tempo)
* Filtro por status e categoria no painel administrativo.

### Could Have (Desafios Adicionais)
* Log de auditoria de ações e bloqueio temporário após tentativas falhas de login.

### Won't Have (Fora do escopo de 120 min)
* Envio de e-mails reais, upload de anexos e recuperação de senha por token externo.

---

## 2. Backlog Técnico Priorizado e Dependências

1. **[BD-01] Modelagem e Seed Inicial** *(Sem dependências)*: Criação das tabelas `users` e `tickets` e script `seed.php` com usuários de teste (`Roberto` admin; `Carlos` e `Mariana` funcionários).
2. **[SEC-01] Núcleo de Segurança e Conexão** *(Depende de BD-01)*: Configuração PDO (`ATTR_EMULATE_PREPARES = false`), helpers de sessão, verificação RBAC, escape HTML e geração/validação de token CSRF.
3. **[AUTH-01] Cadastro, Login e Logout** *(Depende de SEC-01)*: Telas e processamento seguro de registro (`perfil = 'funcionario'` fixo no servidor), autenticação e encerramento de sessão.
4. **[CRUD-01] Painel e Abertura de Chamados** *(Depende de AUTH-01)*: Dashboard com cards dinâmicos e formulário de criação de chamado (`status = 'pendente'`).
5. **[CRUD-02] Edição, Exclusão e Fluxo Administrativo** *(Depende de CRUD-01)*: Regras de propriedade (IDOR) e estado (`pendente`) para funcionários; transição de status e resposta para administradores.
6. **[QA-01] Auditoria e Validação de Segurança** *(Depende de CRUD-02)*: Execução dos 12 testes de intrusão local e documentação final.

---

## 3. Arquitetura Simples (Monolito PHP Estruturado)

A aplicação segue separação clara entre configuração/segurança (`config/`, `includes/`), persistência (`sql/`) e páginas com processamento server-side protegido:

```text
sistema-chamados/
├── config/
│   └── database.php        # Conexão PDO segura com tratamento de exceções
├── includes/
│   ├── auth.php            # Controle de sessão, requireLogin() e requireAdmin()
│   ├── csrf.php            # Geração e validação de tokens CSRF
│   ├── helpers.php         # Função e() para htmlspecialchars e validações
│   └── header.php          # Layout base Bootstrap 5 + Navbar dinâmica
├── sql/
│   └── schema.sql          # DDL das tabelas users e tickets
├── seed.php                # Popula usuários (Carlos, Mariana, Roberto) e chamados
├── index.php               # Painel principal (indicadores + listagem por perfil)
├── login.php               # Autenticação
├── register.php            # Cadastro público de funcionários
├── logout.php              # Encerramento seguro de sessão
├── criar_chamado.php       # Abertura de chamado (Funcionário)
├── editar_chamado.php      # Edição de chamado pendente (Funcionário dono)
├── excluir_chamado.php     # Exclusão via POST + CSRF (Dono pendente ou Admin)
└── gerenciar_chamado.php   # Alteração de status e resposta (Apenas Admin)
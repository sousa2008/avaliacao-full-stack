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
```

### Grafo de dependências

```text
BD-01 ──> SEC-01 ──> AUTH-01 ──> CRUD-01 ──> CRUD-02 ──> QA-01
```

Caminho crítico linear: qualquer atraso em SEC-01 ou AUTH-01 contamina todo o restante.
Por isso essas duas etapas são "timeboxed" (15 min cada) e devem ser fechadas mesmo que
com o mínimo funcional — refinos ficam para o buffer final.

---

## 4. Cronograma de 120 minutos

| Faixa | Etapa | Entregável ao fim da faixa |
|---|---|---|
| 00–15 | BD-01 | `schema.sql` + `seed.php` rodando, 3 usuários e chamados de exemplo |
| 15–30 | SEC-01 | `database.php`, `auth.php`, `csrf.php`, `helpers.php`, `header.php` |
| 30–50 | AUTH-01 | Registro, login e logout funcionando com sessão regenerada |
| 50–75 | CRUD-01 | Dashboard com cards + criação/listagem por perfil |
| 75–100 | CRUD-02 | Edição/exclusão do funcionário, fluxo e resposta do admin |
| 100–115 | QA-01 | Bateria de testes de segurança executada e corrigida |
| 115–120 | Buffer | Ajustes visuais e README/entrega |

Regra de corte: se o relógio passar de 100 min com CRUD-02 incompleto, entrega-se o fluxo
admin sem o "Should Have" (filtros) e sem os "Could Have" (auditoria, bloqueio de login).

---

## 5. Decisões Técnicas e Justificativas

| Decisão | Justificativa |
|---|---|
| Monolito PHP estruturado (sem framework/Composer) | Zero tempo de setup; XAMPP já entrega PHP+MySQL; menos arquivos = menos risco em 120 min. |
| PDO com `ATTR_EMULATE_PREPARES = false` | Prepared statements reais no servidor MySQL, eliminando SQL Injection sem depender de escaping manual. |
| Sessões nativas do PHP + `session_regenerate_id(true)` no login | Evita fixação de sessão com 1 linha de código; não exige biblioteca. |
| Perfil lido **somente** da sessão, nunca do `POST` | Bloqueia escalonamento de privilégio: o `perfil` do cadastro é fixado no servidor como `funcionario`. |
| Autorização no back-end (não só ocultar botões na UI) | Ocultar na tela é cosmético; toda query de funcionário inclui `AND user_id = :id` (anti-IDOR). |
| CSRF: token único por sessão, `hash_equals()` | Simples, cobre todos os `POST`; `hash_equals` evita timing attack. |
| Exclusão apenas via `POST` + CSRF | `GET` para ação destrutiva é vulnerável a `<img src>`; exigir POST elimina o vetor. |
| Escape na saída com `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` | XSS é resolvido no ponto de renderização, cobrindo dados antigos já gravados. |
| Validação duplicada (cliente + servidor, servidor é a verdade) | `required`/`maxlength` no HTML melhora UX; o servidor revalida porque o cliente é burlável. |
| Bootstrap 5 via CDN | UI aceitável em minutos, sem build step nem CSS próprio. |
| `status` como `ENUM` e sem transações complexas | O domínio tem 3 estados fixos; `ENUM` documenta e restringe no próprio banco. |
| Seed via CLI (`php seed.php`) | Reprodutibilidade da avaliação sem depender de importar SQL manualmente. |

---

## 6. Critérios de Aceitação

### AUTH-01 — Cadastro, Login e Logout
- [ ] Cadastro com e-mail já existente retorna erro e **não** cria duplicata (UNIQUE no banco).
- [ ] Enviar `perfil=admin` no POST do cadastro resulta em usuário `funcionario`.
- [ ] Senha é gravada como hash (`password_hash`), nunca em texto puro.
- [ ] Login válido regenera o ID de sessão; credenciais inválidas retornam mensagem genérica.
- [ ] Logout destrói sessão e cookie; acessar `index.php` depois redireciona ao login.

### CRUD-01 — Dashboard e Abertura
- [ ] Sem sessão, qualquer página protegida redireciona para `login.php` (HTTP 302).
- [ ] Funcionário vê apenas seus chamados; admin vê todos com o nome do autor.
- [ ] Cards Pendentes/Em atendimento/Resolvidos batem com a contagem real e respeitam o perfil.
- [ ] Chamado criado nasce com `status = 'pendente'` e autor = usuário da sessão (ignorando `user_id` do POST).
- [ ] Título/descrição vazios são rejeitados no servidor.

### CRUD-02 — Edição, Exclusão e Fluxo Admin
- [ ] Funcionário só edita/exclui chamado próprio **e** com status `pendente`; caso contrário, 403/404.
- [ ] Trocar o `id` na URL por chamado de outro usuário não expõe nem altera dados (IDOR).
- [ ] Admin altera status apenas na ordem `pendente → em_atendimento → resolvido` e grava resposta técnica.
- [ ] Funcionário que tenta acessar `gerenciar_chamado.php` é bloqueado no back-end.
- [ ] Exclusão por `GET` é rejeitada; por `POST` sem token CSRF também.

### QA-01 — Segurança
- [ ] Payload `' OR 1=1 --` em login/campos não autentica nem quebra a query.
- [ ] `<script>alert(1)</script>` em título/resposta é renderizado como texto.
- [ ] Token CSRF de outra sessão é recusado.
- [ ] Nenhuma credencial/erro de PDO vaza na tela (mensagem genérica + log).
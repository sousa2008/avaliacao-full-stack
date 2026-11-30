# Central de Chamados — Sistema Seguro de Suporte Técnico

Aplicação Full Stack desenvolvida em PHP 8 + MySQL (PDO) para gerenciamento interno de chamados de suporte técnico, com controle de acesso baseado em perfis (`funcionario` e `admin`) e proteção contra as principais vulnerabilidades web.

## Funcionalidades

* **Funcionário:** cadastro público, login/logout, abertura de chamados (`status = pendente`), visualização restrita aos próprios registros, edição e exclusão apenas enquanto o chamado estiver `pendente`.
* **Administrador:** visão global de todos os chamados com identificação do autor, filtros por busca/status/categoria, transição controlada de status (`pendente` -> `em_atendimento` -> `resolvido`), registro de resposta técnica e exclusão de chamados.
* **Painel Dinâmico:** indicadores em tempo real (`Pendentes`, `Em atendimento`, `Resolvidos`) calculados no banco conforme o escopo do usuário autenticado.

## Requisitos do Ambiente

* PHP 8.1+ com extensão `pdo_mysql` habilitada (ex.: XAMPP).
* MySQL 8.0+ ou MariaDB 10.4+.

## Instalação e Execução Local

1. Copie o projeto para o diretório do servidor web (ex.: `C:\xampp\htdocs\sistema-chamados`).
2. Inicie os serviços **Apache** e **MySQL** no painel do XAMPP.
3. Confira as credenciais do banco em `config/database.php` (padrão XAMPP: host `127.0.0.1`, usuário `root`, senha vazia, banco `sistema_chamados`).
4. Execute o script de inicialização via linha de comando (bloqueado via navegador por segurança) para criar o banco, as tabelas e os dados de demonstração:
   ```bash
   php seed.php
   ```
5. Acesse no navegador: `http://localhost/sistema-chamados/`

## Credenciais de Demonstração

| Perfil | Nome | E-mail | Senha |
| :--- | :--- | :--- | :--- |
| Administrador | Roberto Alves | `roberto@chamados.test` | `Admin@123` |
| Funcionário | Carlos Pereira | `carlos@chamados.test` | `Carlos@123` |
| Funcionária | Mariana Souza | `mariana@chamados.test` | `Mariana@123` |

## Estrutura do Projeto

```text
sistema-chamados/
├── assets/                 # Estilos CSS e recursos visuais
├── config/                 # Configuração e conexão PDO com o MySQL
├── includes/               # Autenticação, sessão, CSRF, helpers, ícones e layout
├── sql/                    # Script DDL (schema.sql)
├── tests/                  # Testes automatizados de validação e segurança
├── chamado.php             # Visualização detalhada e formulário admin
├── criar_chamado.php       # Abertura de chamado (status inicial pendente)
├── editar_chamado.php      # Edição de chamado pendente pelo autor
├── excluir_chamado.php     # Exclusão protegida por POST + CSRF + RBAC
├── gerenciar_chamado.php   # Atualização de status e resposta (Admin)
├── index.php               # Painel com indicadores e listagem filtrada
├── login.php               # Autenticação com proteção de sessão
├── logout.php              # Encerramento seguro da sessão via POST
├── register.php            # Cadastro público (perfil fixo funcionario)
└── seed.php                # Inicialização CLI do banco e usuários de teste
```
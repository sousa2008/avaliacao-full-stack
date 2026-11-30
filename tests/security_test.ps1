# ============================================================================
# Testes de seguranca (HTTP + banco) - Central de Chamados
# Uso: powershell -ExecutionPolicy Bypass -File tests/security_test.ps1
# Requer: PHP embutido rodando em http://127.0.0.1:8000, MySQL do XAMPP e seed.
# Observacao: o script cria/remove registros de teste; rode `php seed.php` depois.
# ============================================================================

$Base   = "http://127.0.0.1:8000"
$Mysql  = "C:\xampp\mysql\bin\mysql.exe"
$Tmp    = Join-Path $env:TEMP ("sc-testes-" + [guid]::NewGuid().ToString("N"))
$script:Pass = 0
$script:Fail = 0
$script:Results = @()

New-Item -ItemType Directory -Force -Path $Tmp | Out-Null

function Db([string]$sql) {
    $out = & $Mysql -u root --batch --skip-column-names -e "USE sistema_chamados; $sql" 2>&1
    return (($out | ForEach-Object { "$_" }) -join "`n").Trim()
}

function New-Jar([string]$nome) {
    $path = Join-Path $Tmp ($nome + ".jar")
    New-Item -ItemType File -Force -Path $path | Out-Null
    return $path
}

function Get-Url([string]$path) {
    if ($path.StartsWith("http")) { return $path }
    return $Base + $path
}

function Http {
    param(
        [string]$Method = "GET",
        [string]$Path,
        [string]$Jar,
        [string[]]$Fields = @(),
        [string]$Label = "req"
    )

    $out = Join-Path $Tmp ($Label + "-" + [guid]::NewGuid().ToString("N") + ".html")
    $curlArgs = @("-s", "--show-error", "-b", $Jar, "-c", $Jar, "-o", $out,
                  "-w", "%{http_code}|%{redirect_url}")

    if ($Method -eq "POST") {
        $curlArgs += @("-X", "POST")
        if ($Fields.Count -gt 0) {
            $pares = @()
            foreach ($f in $Fields) {
                $idx = $f.IndexOf("=")
                if ($idx -lt 1) { continue }
                $chave = $f.Substring(0, $idx)
                $valor = $f.Substring($idx + 1)
                $pares += ($chave + "=" + [uri]::EscapeDataString($valor))
            }
            $curlArgs += @("--data", ($pares -join "&"))
        }
    }

    $curlArgs += (Get-Url $Path)
    $raw = & curl.exe @curlArgs
    $partes = ("$raw") -split "\|", 2

    $status = 0
    [void][int]::TryParse($partes[0], [ref]$status)

    $body = ""
    if (Test-Path $out) {
        $body = Get-Content $out -Raw -Encoding UTF8 -ErrorAction SilentlyContinue
        if ($null -eq $body) { $body = "" }
    }

    return [pscustomobject]@{
        Status   = $status
        Redirect = if ($partes.Count -gt 1) { $partes[1] } else { "" }
        Body     = $body
        File     = $out
    }
}

function Get-Csrf([string]$html) {
    $m = [regex]::Match($html, 'name="csrf_token" value="([^"]+)"')
    if (-not $m.Success) { throw "Token CSRF nao encontrado na pagina." }
    return $m.Groups[1].Value
}

function Login-User([string]$email, [string]$senha, [string]$nomeJar) {
    $jar = New-Jar $nomeJar
    $r = Http -Path "/login.php" -Jar $jar -Label "login-get"
    $token = Get-Csrf $r.Body
    $r = Http -Method POST -Path "/login.php" -Jar $jar -Label "login-post" -Fields @(
        "csrf_token=$token", "email=$email", "senha=$senha"
    )
    return [pscustomobject]@{ Jar = $jar; Response = $r; Token = $token }
}

function Get-SessionId([string]$Jar) {
    $linha = Get-Content $Jar -ErrorAction SilentlyContinue |
        Where-Object { $_ -match "SISTEMA_CHAMADOS" } | Select-Object -First 1
    if (-not $linha) { return "" }
    return ($linha -split "`t")[-1]
}

function Check([string]$nome, [bool]$ok, [string]$detalhe = "") {
    if ($ok) {
        $script:Pass++
        Write-Host ("PASS  " + $nome) -ForegroundColor Green
    } else {
        $script:Fail++
        Write-Host ("FAIL  " + $nome + $(if ($detalhe) { " -> " + $detalhe } else { "" })) -ForegroundColor Red
    }
    $script:Results += [pscustomobject]@{ Teste = $nome; Ok = $ok; Detalhe = $detalhe }
}

Write-Host ""
Write-Host "=== Central de Chamados - testes de seguranca ===" -ForegroundColor Cyan
Write-Host "Base: $Base"
Write-Host ""

# Prepara dados conhecidos.
$carlosId  = [int](Db "SELECT id FROM users WHERE email='carlos@chamados.test'")
$marianaId = [int](Db "SELECT id FROM users WHERE email='mariana@chamados.test'")
$adminId   = [int](Db "SELECT id FROM users WHERE email='roberto@chamados.test'")

$marianaTicket    = [int](Db "SELECT id FROM tickets WHERE user_id=$marianaId ORDER BY id LIMIT 1")
$carlosPendente   = [int](Db "SELECT id FROM tickets WHERE user_id=$carlosId AND status='pendente' ORDER BY id LIMIT 1")
$carlosAtendimento= [int](Db "SELECT id FROM tickets WHERE user_id=$carlosId AND status='em_atendimento' ORDER BY id LIMIT 1")
$resolvidoId      = [int](Db "SELECT id FROM tickets WHERE status='resolvido' ORDER BY id LIMIT 1")

Db "DELETE FROM login_attempts WHERE email IN ('atacante@chamados.test','bloqueio@chamados.test')" | Out-Null
Db "DELETE FROM users WHERE email='atacante@chamados.test'" | Out-Null

Write-Host "IDs: carlos=$carlosId mariana=$marianaId admin=$adminId | chamadoMariana=$marianaTicket | pendente=$carlosPendente | atendimento=$carlosAtendimento"
Write-Host ""

# ---------------------------------------------------------------------------
# 1. Acesso sem autenticacao
# ---------------------------------------------------------------------------
$anon = New-Jar "anon"
$r = Http -Path "/index.php" -Jar $anon -Label "anon-index"
Check "1. Acesso sem autenticacao - painel bloqueado" `
    ($r.Status -eq 302 -and $r.Redirect -match "login\.php")

$r = Http -Path "/chamado.php?id=$marianaTicket" -Jar $anon -Label "anon-ticket"
Check "1b. Acesso sem autenticacao - chamado bloqueado" `
    ($r.Status -eq 302 -and $r.Redirect -match "login\.php")

# ---------------------------------------------------------------------------
# 2. Credenciais invalidas
# ---------------------------------------------------------------------------
$m = Login-User "mariana@chamados.test" "SenhaErrada@1" "mariana-invalida"
Check "2. Credenciais invalidas sao recusadas" `
    ($m.Response.Status -eq 200 -and $m.Response.Body -match "E-mail ou senha inv")

$r = Http -Path "/index.php" -Jar $m.Jar -Label "invalida-index"
Check "2b. Sessao nao e criada com senha incorreta" `
    ($r.Status -eq 302 -and $r.Redirect -match "login\.php")

# ---------------------------------------------------------------------------
# 3. Armazenamento de senhas
# ---------------------------------------------------------------------------
$hashes = @((Db "SELECT password_hash FROM users") -split "`n" | Where-Object { $_ -ne "" })
$todosBcrypt = ($hashes.Count -ge 3)
foreach ($h in $hashes) {
    if (-not $h.StartsWith('$2y$')) { $todosBcrypt = $false }
}
$semTextoPuro = -not ($hashes -contains "Admin@123" -or $hashes -contains "Carlos@123" -or $hashes -contains "Mariana@123")
Check "3. Senhas armazenadas com password_hash (bcrypt)" ($todosBcrypt -and $semTextoPuro)

# ---------------------------------------------------------------------------
# 4. IDOR - Carlos acessando dados de Mariana
# ---------------------------------------------------------------------------
$c = Login-User "carlos@chamados.test" "Carlos@123" "carlos"
Check "Login do Carlos realizado" `
    ($c.Response.Status -eq 302 -and $c.Response.Redirect -match "index\.php")

$r = Http -Path "/chamado.php?id=$marianaTicket" -Jar $c.Jar -Label "idor-detail"
Check "4. IDOR - Carlos nao acessa chamado de Mariana" ($r.Status -eq 403)

$r = Http -Path "/editar_chamado.php?id=$marianaTicket" -Jar $c.Jar -Label "idor-edit"
Check "4b. IDOR - Carlos nao edita chamado de Mariana" ($r.Status -eq 403)

# ---------------------------------------------------------------------------
# 5. Escalonamento de privilegios no cadastro
# ---------------------------------------------------------------------------
$atacante = New-Jar "atacante"
$r = Http -Path "/register.php" -Jar $atacante -Label "reg-get"
$token = Get-Csrf $r.Body
$r = Http -Method POST -Path "/register.php" -Jar $atacante -Label "reg-post" -Fields @(
    "csrf_token=$token",
    "nome=Usuario Atacante",
    "email=atacante@chamados.test",
    "senha=Atacante@123",
    "confirmacao=Atacante@123",
    "perfil=admin"
)
$perfilAtacante = Db "SELECT perfil FROM users WHERE email='atacante@chamados.test'"
Check "5. Cadastro ignora perfil=admin no POST" `
    ($r.Status -eq 302 -and $perfilAtacante -eq "funcionario") `
    "perfil gravado: $perfilAtacante"

# ---------------------------------------------------------------------------
# 6. Funcionario em rota administrativa
# ---------------------------------------------------------------------------
$r = Http -Path "/gerenciar_chamado.php" -Jar $c.Jar -Label "admin-route"
Check "6. Funcionario bloqueado em rota administrativa" ($r.Status -eq 403)

# ---------------------------------------------------------------------------
# 7. Manipulacao de status por funcionario
# ---------------------------------------------------------------------------
$tokenCarlos = Get-Csrf (Http -Path "/index.php" -Jar $c.Jar -Label "carlos-token").Body
$statusAntes = Db "SELECT status FROM tickets WHERE id=$carlosPendente"
$r = Http -Method POST -Path "/gerenciar_chamado.php" -Jar $c.Jar -Label "status-hack" -Fields @(
    "csrf_token=$tokenCarlos", "id=$carlosPendente", "status=resolvido", "resposta=Hack"
)
$statusDepois = Db "SELECT status FROM tickets WHERE id=$carlosPendente"
Check "7. Funcionario nao altera status (rejeitado no servidor)" `
    ($r.Status -eq 403 -and $statusAntes -eq $statusDepois)

# ---------------------------------------------------------------------------
# 8. SQL Injection
# ---------------------------------------------------------------------------
$sqli = New-Jar "sqli"
$r = Http -Path "/login.php" -Jar $sqli -Label "sqli-get"
$token = Get-Csrf $r.Body
$r = Http -Method POST -Path "/login.php" -Jar $sqli -Label "sqli-post" -Fields @(
    "csrf_token=$token", "email=' OR 1=1 --", "senha=x"
)
Check "8. SQL Injection no login nao autentica" `
    ($r.Status -eq 200 -and $r.Body -match "Informe um e-mail|E-mail ou senha inv" -and $r.Body -notmatch "SQLSTATE|PDOException")

$r = Http -Path "/index.php" -Jar $sqli -Label "sqli-index"
Check "8b. SQL Injection nao cria sessao" `
    ($r.Status -eq 302 -and $r.Redirect -match "login\.php")

$r = Http -Path "/index.php?q=%27%20OR%201%3D1%20--" -Jar $c.Jar -Label "sqli-search"
Check "8c. SQL Injection na busca nao gera erro" `
    ($r.Status -eq 200 -and $r.Body -notmatch "SQLSTATE|PDOException")

# ---------------------------------------------------------------------------
# 9. XSS armazenado
# ---------------------------------------------------------------------------
$payloadTitulo = "<script>alert('xss')</script> Teste XSS"
$payloadDesc   = "<img src=x onerror=alert(1)> Descricao com payload de teste."
$r = Http -Method POST -Path "/criar_chamado.php" -Jar $c.Jar -Label "xss-create" -Fields @(
    "csrf_token=$tokenCarlos", "titulo=$payloadTitulo", "descricao=$payloadDesc",
    "categoria=outros", "prioridade=baixa"
)
$m = [regex]::Match($r.Redirect, 'id=(\d+)')
$xssId = if ($m.Success) { [int]$m.Groups[1].Value } else { 0 }
$r = Http -Path "/chamado.php?id=$xssId" -Jar $c.Jar -Label "xss-view"
$escapou = ($r.Body -notmatch "<script>alert\('xss'\)</script>" -and
            $r.Body -notmatch "<img src=x onerror" -and
            $r.Body -match "&lt;script&gt;")
Check "9. XSS - payload e renderizado como texto" ($xssId -gt 0 -and $r.Status -eq 200 -and $escapou)

# Remove o chamado de teste (funcionario dono + pendente).
$r = Http -Method POST -Path "/excluir_chamado.php" -Jar $c.Jar -Label "xss-delete" -Fields @(
    "csrf_token=$tokenCarlos", "id=$xssId"
)

# ---------------------------------------------------------------------------
# 10. CSRF
# ---------------------------------------------------------------------------
$totalAntes = [int](Db "SELECT COUNT(*) FROM tickets WHERE user_id=$carlosId")
$r = Http -Method POST -Path "/criar_chamado.php" -Jar $c.Jar -Label "csrf-missing" -Fields @(
    "titulo=Sem token CSRF", "descricao=Teste de protecao csrf", "categoria=outros", "prioridade=baixa"
)
$totalDepois = [int](Db "SELECT COUNT(*) FROM tickets WHERE user_id=$carlosId")
Check "10. CSRF - POST sem token e rejeitado" `
    ($r.Status -eq 403 -and $totalAntes -eq $totalDepois)

$admin = Login-User "roberto@chamados.test" "Admin@123" "admin"
$tokenAdmin = Get-Csrf (Http -Path "/index.php" -Jar $admin.Jar -Label "admin-token").Body
$r = Http -Method POST -Path "/criar_chamado.php" -Jar $c.Jar -Label "csrf-cross" -Fields @(
    "csrf_token=$tokenAdmin", "titulo=Token de outra sessao",
    "descricao=Teste de token cruzado entre sessoes", "categoria=outros", "prioridade=baixa"
)
Check "10b. CSRF - token de outra sessao e rejeitado" ($r.Status -eq 403)

# ---------------------------------------------------------------------------
# 11. Restricao de edicao/exclusao por status
# ---------------------------------------------------------------------------
$r = Http -Path "/editar_chamado.php?id=$carlosAtendimento" -Jar $c.Jar -Label "edit-status"
Check "11. Funcionario nao edita chamado em atendimento" ($r.Status -eq 403)

$r = Http -Method POST -Path "/excluir_chamado.php" -Jar $c.Jar -Label "del-status" -Fields @(
    "csrf_token=$tokenCarlos", "id=$carlosAtendimento"
)
$aindaExiste = Db "SELECT COUNT(*) FROM tickets WHERE id=$carlosAtendimento"
Check "11b. Funcionario nao exclui chamado em atendimento" `
    ($r.Status -eq 403 -and $aindaExiste -eq "1")

# ---------------------------------------------------------------------------
# 12. Encerramento de sessao
# ---------------------------------------------------------------------------
$r = Http -Path "/logout.php" -Jar $c.Jar -Label "logout-get"
Check "12. GET em logout e rejeitado (405)" ($r.Status -eq 405)

$r = Http -Method POST -Path "/logout.php" -Jar $c.Jar -Label "logout-post" -Fields @(
    "csrf_token=$tokenCarlos"
)
Check "12b. Logout via POST encerra a sessao" `
    ($r.Status -eq 302 -and $r.Redirect -match "login\.php")

$r = Http -Path "/index.php" -Jar $c.Jar -Label "logout-check"
Check "12c. Apos logout, pagina privada exige novo login" `
    ($r.Status -eq 302 -and $r.Redirect -match "login\.php")

# ---------------------------------------------------------------------------
# Extras: sessao, RBAC admin, fluxo, isolamento, bloqueio e auditoria
# ---------------------------------------------------------------------------
$m = Login-User "mariana@chamados.test" "Mariana@123" "mariana-fixacao-pre"
# Simula fixacao: captura o ID antes e depois do login em um novo jar.
$fix = New-Jar "fixacao"
$r = Http -Path "/login.php" -Jar $fix -Label "fix-get"
$antes = Get-SessionId $fix
$token = Get-Csrf $r.Body
$r = Http -Method POST -Path "/login.php" -Jar $fix -Label "fix-post" -Fields @(
    "csrf_token=$token", "email=mariana@chamados.test", "senha=Mariana@123"
)
$depois = Get-SessionId $fix
Check "Extra: ID de sessao e regenerado no login" `
    ($antes -ne "" -and $depois -ne "" -and $antes -ne $depois)

$r = Http -Path "/index.php" -Jar $m.Jar -Label "mariana-index"
$naoVazou = ($r.Body -notmatch "Impressora do 2" -and $r.Body -notmatch "Notebook superaquecendo")
Check "Extra: funcionaria ve apenas os proprios chamados" ($r.Status -eq 200 -and $naoVazou)

$r = Http -Path "/index.php" -Jar $admin.Jar -Label "admin-index"
$veTodos = ($r.Body -match "Carlos Pereira" -and $r.Body -match "Mariana Souza")
Check "Extra: administrador ve todos e identifica autores" ($r.Status -eq 200 -and $veTodos)

$r = Http -Path "/chamado.php?id=$marianaTicket" -Jar $admin.Jar -Label "admin-view"
Check "Extra: administrador acessa chamado de terceiros" ($r.Status -eq 200)

$r = Http -Method POST -Path "/gerenciar_chamado.php" -Jar $admin.Jar -Label "admin-manage" -Fields @(
    "csrf_token=$tokenAdmin", "id=$carlosPendente", "status=em_atendimento",
    "resposta=Em analise pela equipe de suporte."
)
$novoStatus = Db "SELECT status FROM tickets WHERE id=$carlosPendente"
Check "Extra: administrador altera status (pendente -> em atendimento)" `
    ($r.Status -eq 302 -and $novoStatus -eq "em_atendimento")

$r = Http -Method POST -Path "/gerenciar_chamado.php" -Jar $admin.Jar -Label "admin-invalid-flow" -Fields @(
    "csrf_token=$tokenAdmin", "id=$resolvidoId", "status=pendente", "resposta=tentativa"
)
$statusResolvido = Db "SELECT status FROM tickets WHERE id=$resolvidoId"
$r = Http -Path "/chamado.php?id=$resolvidoId" -Jar $admin.Jar -Label "admin-flow-view"
Check "Extra: transicao invalida de status e recusada" `
    ($r.Status -eq 200 -and $statusResolvido -eq "resolvido" -and $r.Body -match "Transi")

# Bloqueio temporario: 5 falhas + 6a tentativa.
$bloq = New-Jar "bloqueio"
$r = Http -Path "/login.php" -Jar $bloq -Label "bloq-get"
$token = Get-Csrf $r.Body
for ($i = 1; $i -le 5; $i++) {
    $r = Http -Method POST -Path "/login.php" -Jar $bloq -Label "bloq-$i" -Fields @(
        "csrf_token=$token", "email=bloqueio@chamados.test", "senha=errada$i"
    ) | Out-Null
}
$r = Http -Method POST -Path "/login.php" -Jar $bloq -Label "bloq-6" -Fields @(
    "csrf_token=$token", "email=bloqueio@chamados.test", "senha=errada6"
)
Check "Extra: bloqueio apos 5 tentativas invalidas" ($r.Body -match "Muitas tentativas")

$auditoria = [int](Db "SELECT COUNT(*) FROM audit_logs WHERE acao IN ('login','login_falhou','chamado_criado')")
Check "Extra: acoes registradas em audit_logs" ($auditoria -gt 0) "registros: $auditoria"

# ---------------------------------------------------------------------------
# Limpeza dos dados de teste
# ---------------------------------------------------------------------------
Db "DELETE FROM users WHERE email='atacante@chamados.test'" | Out-Null
Db "DELETE FROM login_attempts WHERE email='bloqueio@chamados.test'" | Out-Null

Write-Host ""
Write-Host "=== RESULTADO: $script:Pass aprovados / $script:Fail reprovados ===" -ForegroundColor Cyan
Write-Host ""

Remove-Item -Recurse -Force $Tmp -ErrorAction SilentlyContinue
if ($script:Fail -gt 0) { exit 1 }
exit 0

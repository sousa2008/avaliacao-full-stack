<?php
/**
 * Helpers de escape, mensagens flash, formatação e rótulos do domínio.
 */

/**
 * Escapa texto para renderização segura em HTML/atributos (anti-XSS).
 */
function e(?string $str): string
{
    return htmlspecialchars((string) $str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Registra uma mensagem flash para exibir na próxima requisição.
 * Tipos usuais (classes Bootstrap): success, danger, warning, info.
 */
function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

/**
 * Consome e limpa as mensagens flash (chamado pelo header).
 *
 * @return array<int, array{tipo: string, mensagem: string}>
 */
function get_flash(): array
{
    $mensagens = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $mensagens;
}

/**
 * Redireciona e encerra a requisição. Nunca use URL vinda do usuário aqui.
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Formata data/hora do banco para o padrão brasileiro.
 */
function data_br(?string $data, bool $comHora = true): string
{
    if (!$data) {
        return '—';
    }

    $ts = strtotime($data);
    if ($ts === false) {
        return '—';
    }

    return date($comHora ? 'd/m/Y H:i' : 'd/m/Y', $ts);
}

function status_label(string $status): string
{
    return [
        'pendente'       => 'Pendente',
        'em_atendimento' => 'Em atendimento',
        'resolvido'      => 'Resolvido',
    ][$status] ?? $status;
}

function status_badge(string $status): string
{
    $classe = [
        'pendente'       => 'status-pendente',
        'em_atendimento' => 'status-andamento',
        'resolvido'      => 'status-resolvido',
    ][$status] ?? 'status-pendente';

    return '<span class="status-pill ' . $classe . '">'
        . e(status_label($status)) . '</span>';
}

function prioridade_label(string $prioridade): string
{
    return [
        'baixa' => 'Baixa',
        'media' => 'Média',
        'alta'  => 'Alta',
    ][$prioridade] ?? $prioridade;
}

function prioridade_badge(string $prioridade): string
{
    $classe = [
        'baixa' => 'prio-baixa',
        'media' => 'prio-media',
        'alta'  => 'prio-alta',
    ][$prioridade] ?? 'prio-media';

    return '<span class="prio-badge ' . $classe . '">'
        . e(prioridade_label($prioridade)) . '</span>';
}

function categoria_label(string $categoria): string
{
    return [
        'hardware' => 'Hardware',
        'software' => 'Software',
        'rede'     => 'Rede',
        'outros'   => 'Outros',
    ][$categoria] ?? $categoria;
}

function categoria_badge(string $categoria): string
{
    return '<span class="cat-badge">' . e(categoria_label($categoria)) . '</span>';
}

function perfil_label(string $perfil): string
{
    return $perfil === 'admin' ? 'Administrador' : 'Funcionário';
}

/**
 * Iniciais do nome para o avatar (ex.: "Carlos Pereira" -> "CP").
 */
function iniciais(?string $nome): string
{
    $partes = preg_split('/\s+/', trim((string) $nome)) ?: [];
    $partes = array_values(array_filter($partes));

    if (!$partes) {
        return '?';
    }

    $primeira = mb_substr($partes[0], 0, 1, 'UTF-8');
    $ultima   = count($partes) > 1 ? mb_substr(end($partes), 0, 1, 'UTF-8') : '';

    return mb_strtoupper($primeira . $ultima, 'UTF-8');
}

/**
 * Valida um ID numérico recebido por GET/POST.
 */
function id_valido($valor): ?int
{
    if (is_int($valor)) {
        return $valor > 0 ? $valor : null;
    }

    if (!is_string($valor) || !ctype_digit($valor)) {
        return null;
    }

    $id = (int) $valor;

    return $id > 0 ? $id : null;
}

/**
 * Lê um campo de texto do POST sem aceitar arrays (evita warnings e bypass).
 */
function campo_post(string $chave): string
{
    $valor = $_POST[$chave] ?? '';

    return is_string($valor) ? $valor : '';
}

/**
 * Lê um campo de texto do GET sem aceitar arrays.
 */
function campo_get(string $chave): string
{
    $valor = $_GET[$chave] ?? '';

    return is_string($valor) ? $valor : '';
}

/**
 * Resposta padrão para métodos HTTP não permitidos.
 */
function exigir_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit('Método não permitido.');
    }
}

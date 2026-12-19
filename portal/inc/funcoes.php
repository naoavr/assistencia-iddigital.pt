<?php
declare(strict_types=1);

const SESSAO_MAX_INATIVO = 28800; // 8 horas

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function agora(): string
{
    return date('Y-m-d H:i:s');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verificar(): void
{
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        exit('Pedido inválido (CSRF). Volta atrás, atualiza a página e tenta de novo.');
    }
}

function autenticado(): bool
{
    if (empty($_SESSION['uid'])) {
        return false;
    }
    if (time() - (int) ($_SESSION['ultimo'] ?? 0) > SESSAO_MAX_INATIVO) {
        $_SESSION = [];
        session_destroy();
        return false;
    }
    $_SESSION['ultimo'] = time();
    return true;
}

function exigir_login(): void
{
    if (!autenticado()) {
        redirecionar('login.php');
    }
}

function exigir_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        exit('Método não permitido.');
    }
}

function redirecionar(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(?string $msg = null, string $tipo = 'ok'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'tipo' => $tipo];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function erro_pagina(string $msg, string $voltar = 'index.php'): never
{
    http_response_code(400);
    cabecalho('Erro');
    echo '<header class="pagina-cab"><div><h1>Não foi possível concluir</h1></div></header>'
        . '<div class="aviso aviso-erro" role="alert">' . e($msg) . '</div>'
        . '<p><a class="botao" href="' . e($voltar) . '">Voltar</a></p>';
    rodape();
    exit;
}

function fmt_data(?string $d): string
{
    if (!$d) {
        return '—';
    }
    $t = strtotime($d);
    return $t ? date('d/m/Y H:i', $t) : '—';
}

function duracao_seg(string $inicio, ?string $fim): int
{
    $a = strtotime($inicio) ?: time();
    $b = $fim ? (strtotime($fim) ?: time()) : time();
    return max(0, $b - $a);
}

function fmt_duracao(int $s): string
{
    return sprintf('%d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60));
}

function data_valida(string $d): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
        return false;
    }
    [$a, $m, $dia] = array_map('intval', explode('-', $d));
    return checkdate($m, $dia, $a);
}

function clientes_todos(): array
{
    return db()->query('SELECT id, nome FROM clientes ORDER BY nome COLLATE NOCASE')->fetchAll();
}

function texto_post(string $campo, int $max): string
{
    $v = $_POST[$campo] ?? '';
    if (!is_string($v)) {
        return '';
    }
    return mb_substr(trim($v), 0, $max);
}

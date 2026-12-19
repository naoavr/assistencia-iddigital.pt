<?php
declare(strict_types=1);

/** Ícones de traço simples (SVG inline, sem pedidos externos). */
function icone(string $nome): string
{
    $p = [
        'ligados'   => '<rect x="3" y="4" width="18" height="12" rx="1.5"/><path d="M8 20h8M12 16v4"/>',
        'historico' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'clientes'  => '<circle cx="9" cy="8.5" r="3.2"/><path d="M3.5 19c.6-3.1 2.8-5 5.5-5s4.9 1.9 5.5 5"/><path d="M15.5 5.6a3 3 0 0 1 0 5.8M17.5 14.3c1.6.6 2.7 2.2 3 4.7"/>',
        'externo'   => '<path d="M14 5h5v5M19 5l-8 8"/><path d="M17 14v4.5a.5.5 0 0 1-.5.5h-11a.5.5 0 0 1-.5-.5v-11a.5.5 0 0 1 .5-.5H10"/>',
        'sair'      => '<path d="M14 4h4.5a.5.5 0 0 1 .5.5v15a.5.5 0 0 1-.5.5H14"/><path d="M10 8l-4 4 4 4M6 12h9"/>',
        'atualizar' => '<path d="M19 12a7 7 0 1 1-2.1-5"/><path d="M19 4.5V9h-4.5"/>',
    ][$nome] ?? '';
    return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $p . '</svg>';
}

function cabecalho(string $titulo, string $ativo = '', bool $nav = true): void
{
    $itens = [
        'inicio'    => ['index.php', 'Ligados agora', 'ligados'],
        'historico' => ['historico.php', 'Histórico', 'historico'],
        'clientes'  => ['clientes.php', 'Clientes', 'clientes'],
    ];
    ?>
<!doctype html>
<html lang="pt-PT">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($titulo) ?> · IDDigital Suporte</title>
<link rel="preload" href="assets/fontes/instrument-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/app.css?v=<?= e(VERSAO) ?>">
</head>
<body class="<?= $nav ? 'com-nav' : 'sem-nav' ?>">
<?php if ($nav): ?>
<aside class="lateral">
    <a class="marca" href="index.php">
        <span class="marca-sinal" aria-hidden="true"></span>
        <span class="marca-texto"><span class="marca-nome"><strong>iddigital</strong>.pt</span><span>Suporte remoto</span></span>
    </a>
    <nav class="navegacao" aria-label="Principal">
        <?php foreach ($itens as $chave => [$url, $nome, $ic]): ?>
            <a href="<?= e($url) ?>"<?= $chave === $ativo ? ' class="ativo" aria-current="page"' : '' ?>><?= icone($ic) ?><span><?= e($nome) ?></span></a>
        <?php endforeach; ?>
        <a href="<?= e(MESH_PUBLIC_URL) ?>" target="_blank" rel="noopener" class="externo"><?= icone('externo') ?><span>MeshCentral</span></a>
    </nav>
    <div class="lateral-pe">
        <span class="sessao-utilizador"><?= e((string) ($_SESSION['uid'] ?? '')) ?></span>
        <form method="post" action="logout.php">
            <?= csrf_campo() ?>
            <button type="submit" class="sair" title="Terminar sessão"><?= icone('sair') ?><span>Sair</span></button>
        </form>
    </div>
</aside>
<?php endif; ?>
<main class="conteudo">
<?php
    if ($nav) {
        $remota = versao_remota();
        if ($remota !== null) {
            echo '<div class="aviso aviso-info">Há uma versão nova do portal: <strong>v' . e($remota) . '</strong> (instalada: v'
                . e(VERSAO) . '). Para atualizar, corre <code>suporte-atualizar</code> na VM.</div>';
        }
    }

    $f = flash();
    if ($f) {
        $classe = $f['tipo'] === 'erro' ? 'aviso-erro' : 'aviso-ok';
        echo '<div class="aviso ' . $classe . '" role="status">' . e($f['msg']) . '</div>';
    }
}

function rodape(): void
{
    ?>
<footer class="rodape">IDDigital Suporte v<?= e(VERSAO) ?></footer>
</main>
<script src="assets/app.js?v=<?= e(VERSAO) ?>"></script>
</body>
</html>
<?php
}

/** Versão publicada no GitHub, se for mais recente do que a instalada (escrita pelo suporte-atualizar --verificar). */
function versao_remota(): ?string
{
    $ficheiro = DIR_DADOS . '/versao-remota.txt';
    if (!is_file($ficheiro)) {
        return null;
    }
    $v = trim((string) @file_get_contents($ficheiro, false, null, 0, 32));
    if (!preg_match('/^\d+\.\d+\.\d+$/', $v)) {
        return null;
    }
    return version_compare($v, VERSAO, '>') ? $v : null;
}

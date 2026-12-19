<?php
declare(strict_types=1);

function cabecalho(string $titulo, string $ativo = '', bool $nav = true): void
{
    $itens = [
        'inicio'    => ['index.php', 'Ligados agora'],
        'historico' => ['historico.php', 'Histórico'],
        'clientes'  => ['clientes.php', 'Clientes'],
    ];
    ?>
<!doctype html>
<html lang="pt-PT">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($titulo) ?> · IDDigital Suporte</title>
<link rel="stylesheet" href="assets/app.css?v=<?= e(VERSAO) ?>">
</head>
<body class="<?= $nav ? '' : 'sem-nav' ?>">
<header class="topo">
    <div class="marca">IDDigital <span>Suporte</span></div>
    <?php if ($nav): ?>
    <nav class="menu">
        <?php foreach ($itens as $chave => [$url, $nome]): ?>
            <a href="<?= e($url) ?>" class="<?= $chave === $ativo ? 'ativo' : '' ?>"><?= e($nome) ?></a>
        <?php endforeach; ?>
        <a href="<?= e(MESH_PUBLIC_URL) ?>" target="_blank" rel="noopener">MeshCentral ↗</a>
        <form method="post" action="logout.php" class="sair">
            <?= csrf_campo() ?>
            <button type="submit">Sair</button>
        </form>
    </nav>
    <?php endif; ?>
</header>
<main>
<?php
    if ($nav) {
        $remota = versao_remota();
        if ($remota !== null) {
            echo '<div class="flash atualizacao">Nova versão disponível: <strong>v' . e($remota) . '</strong> (instalada: v'
                . e(VERSAO) . '). Na VM corre <code>suporte-atualizar</code> para atualizar.</div>';
        }
    }

    $f = flash();
    if ($f) {
        echo '<div class="flash ' . e($f['tipo']) . '">' . e($f['msg']) . '</div>';
    }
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

function rodape(): void
{
    ?>
</main>
<footer class="rodape">IDDigital Suporte v<?= e(VERSAO) ?></footer>
<script src="assets/app.js?v=<?= e(VERSAO) ?>"></script>
</body>
</html>
<?php
}

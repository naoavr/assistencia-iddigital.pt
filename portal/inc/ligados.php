<?php
declare(strict_types=1);

/** Linhas da tabela "Ligados agora" (usada em index.php e no refresh de ligados.php). */
function render_ligados(): string
{
    $r = mesh_dispositivos();
    ob_start();

    if (!$r['ok']) {
        echo '<tr><td colspan="6" class="erro">' . e($r['erro']) . '</td></tr>';
        return (string) ob_get_clean();
    }

    $online = array_values(array_filter($r['lista'], fn($d) => $d['online']));
    if (!$online) {
        echo '<tr><td colspan="6" class="vazio">Nenhum PC ligado neste momento. '
            . 'Quando o cliente abrir o IDDigital Suporte, aparece aqui.</td></tr>';
        return (string) ob_get_clean();
    }

    $pdo      = db();
    $clientes = clientes_todos();
    $mapa     = $pdo->query('SELECT node_id, cliente_id FROM dispositivos')->fetchAll(PDO::FETCH_KEY_PAIR);
    $abertas  = [];
    foreach ($pdo->query('SELECT s.node_id, s.id, c.nome FROM sessoes s JOIN clientes c ON c.id = s.cliente_id WHERE s.fim IS NULL') as $s) {
        $abertas[$s['node_id']] = $s;
    }

    foreach ($online as $i => $d) {
        $fid    = 'f-ligar-' . $i;
        $aberta = $abertas[$d['id']] ?? null;
        $pre    = (int) ($mapa[$d['id']] ?? 0);
        ?>
<tr>
    <td><strong><?= e($d['nome']) ?></strong></td>
    <td><?= e($d['utilizador'] ?: '—') ?></td>
    <td><?= e($d['so'] ?: '—') ?></td>
    <td><?= e($d['ip'] ?: '—') ?></td>
    <td>
        <?php if ($aberta): ?>
            <span class="etiqueta">Em curso</span> <?= e($aberta['nome']) ?>
        <?php else: ?>
            <div class="campo-cliente">
                <select name="cliente_id" form="<?= e($fid) ?>">
                    <option value="0">— escolher cliente —</option>
                    <?php foreach ($clientes as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === $pre ? ' selected' : '' ?>><?= e($c['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="novo_cliente" form="<?= e($fid) ?>" placeholder="ou novo cliente" maxlength="200">
            </div>
        <?php endif; ?>
    </td>
    <td class="acoes">
        <?php if ($aberta): ?>
            <a class="botao" href="<?= e(mesh_url_desktop($d['curto'])) ?>" target="_blank" rel="noopener">Abrir</a>
        <?php else: ?>
            <form id="<?= e($fid) ?>" method="post" action="sessao.php" target="_blank" data-ligar>
                <?= csrf_campo() ?>
                <input type="hidden" name="acao" value="iniciar">
                <input type="hidden" name="node_id" value="<?= e($d['id']) ?>">
                <button type="submit" class="botao primario">Ligar</button>
            </form>
        <?php endif; ?>
    </td>
</tr>
        <?php
    }

    return (string) ob_get_clean();
}

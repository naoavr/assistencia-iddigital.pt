<?php
declare(strict_types=1);

require __DIR__ . '/inc/bootstrap.php';
exigir_login();

$fCliente = (int) ($_GET['cliente'] ?? 0);
$fDe      = (string) ($_GET['de'] ?? '');
$fAte     = (string) ($_GET['ate'] ?? '');
$fQ       = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);

$where = [];
$p     = [];
if ($fCliente > 0) {
    $where[] = 's.cliente_id = ?';
    $p[]     = $fCliente;
}
if ($fDe !== '' && data_valida($fDe)) {
    $where[] = 's.inicio >= ?';
    $p[]     = $fDe . ' 00:00:00';
} else {
    $fDe = '';
}
if ($fAte !== '' && data_valida($fAte)) {
    $where[] = 's.inicio <= ?';
    $p[]     = $fAte . ' 23:59:59';
} else {
    $fAte = '';
}
if ($fQ !== '') {
    $where[] = '(s.notas LIKE ? OR s.dispositivo LIKE ? OR s.utilizador LIKE ?)';
    $like    = '%' . $fQ . '%';
    array_push($p, $like, $like, $like);
}

$csv = isset($_GET['csv']);
$sql = 'SELECT s.*, c.nome AS cliente FROM sessoes s JOIN clientes c ON c.id = s.cliente_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY s.inicio DESC'
     . ($csv ? '' : ' LIMIT 1000');
$st = db()->prepare($sql);
$st->execute($p);
$linhas = $st->fetchAll();

if ($csv) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sessoes-suporte-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Início', 'Fim', 'Cliente', 'PC', 'Utilizador', 'Duração (h:mm)', 'Minutos', 'Notas'], ';');
    foreach ($linhas as $l) {
        $seg = duracao_seg($l['inicio'], $l['fim']);
        fputcsv($out, [
            fmt_data($l['inicio']),
            $l['fim'] ? fmt_data($l['fim']) : 'em curso',
            $l['cliente'],
            $l['dispositivo'],
            $l['utilizador'],
            fmt_duracao($seg),
            (string) intdiv($seg, 60),
            $l['notas'],
        ], ';');
    }
    fclose($out);
    exit;
}

$total = 0;
foreach ($linhas as $l) {
    $total += duracao_seg($l['inicio'], $l['fim']);
}
$clientes = clientes_todos();
$qsCsv    = http_build_query(array_filter([
    'cliente' => $fCliente ?: null, 'de' => $fDe ?: null, 'ate' => $fAte ?: null, 'q' => $fQ ?: null,
]) + ['csv' => 1]);

cabecalho('Histórico', 'historico');
?>
<section class="cartao">
    <h1>Histórico de sessões</h1>
    <form method="get" class="filtros">
        <label>Cliente
            <select name="cliente">
                <option value="0">Todos</option>
                <?php foreach ($clientes as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === $fCliente ? ' selected' : '' ?>><?= e($c['nome']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>De <input type="date" name="de" value="<?= e($fDe) ?>"></label>
        <label>Até <input type="date" name="ate" value="<?= e($fAte) ?>"></label>
        <label class="largo">Pesquisa <input type="search" name="q" value="<?= e($fQ) ?>" placeholder="notas, PC ou utilizador"></label>
        <div class="filtros-botoes">
            <button type="submit" class="botao primario">Filtrar</button>
            <a class="botao" href="historico.php">Limpar</a>
            <a class="botao" href="historico.php?<?= e($qsCsv) ?>">Exportar CSV</a>
        </div>
    </form>

    <div class="resumo">
        <span><strong><?= count($linhas) ?></strong> sessões</span>
        <span>Tempo total: <strong><?= e(fmt_duracao($total)) ?></strong></span>
        <?php if (count($linhas) >= 1000): ?><span class="aviso">A mostrar as 1000 mais recentes — o CSV inclui todas.</span><?php endif; ?>
    </div>

    <table class="tabela">
        <thead>
            <tr>
                <th>Início</th>
                <th>Cliente</th>
                <th>PC</th>
                <th>Utilizador</th>
                <th>Duração</th>
                <th class="col-notas">Notas</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$linhas): ?>
            <tr><td colspan="6" class="vazio">Sem sessões para estes filtros.</td></tr>
        <?php endif; ?>
        <?php foreach ($linhas as $l): ?>
            <tr>
                <td><?= e(fmt_data($l['inicio'])) ?></td>
                <td><a href="historico.php?cliente=<?= (int) $l['cliente_id'] ?>"><?= e($l['cliente']) ?></a></td>
                <td><?= e($l['dispositivo']) ?></td>
                <td><?= e($l['utilizador'] ?: '—') ?></td>
                <td><?= e(fmt_duracao(duracao_seg($l['inicio'], $l['fim']))) ?><?= $l['fim'] ? '' : ' <span class="etiqueta">em curso</span>' ?></td>
                <td class="notas"><?= nl2br(e($l['notas'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="ajuda">As gravações das sessões estão no MeshCentral (menu do servidor → Gravações).</p>
</section>
<?php
rodape();

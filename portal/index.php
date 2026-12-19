<?php
declare(strict_types=1);

require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/ligados.php';
exigir_login();

$emCurso = db()->query(
    'SELECT s.*, c.nome AS cliente
       FROM sessoes s
       JOIN clientes c ON c.id = s.cliente_id
      WHERE s.fim IS NULL
      ORDER BY s.inicio'
)->fetchAll();

cabecalho('Ligados agora', 'inicio');
?>
<section class="cartao">
    <div class="cartao-topo">
        <h1>Ligados agora</h1>
        <button type="button" class="botao" id="atualizar-ligados">Atualizar</button>
    </div>
    <p class="ajuda">PCs com o IDDigital Suporte aberto. A lista atualiza sozinha a cada 10 segundos.</p>
    <table class="tabela">
        <thead>
            <tr>
                <th>PC</th>
                <th>Utilizador</th>
                <th>Sistema</th>
                <th>IP</th>
                <th class="col-cliente">Cliente</th>
                <th class="acoes">Ação</th>
            </tr>
        </thead>
        <tbody id="ligados">
            <?= render_ligados() ?>
        </tbody>
    </table>
</section>

<section class="cartao">
    <h1>Sessões em curso</h1>
    <?php if (!$emCurso): ?>
        <p class="vazio">Sem sessões em curso.</p>
    <?php else: ?>
    <table class="tabela">
        <thead>
            <tr>
                <th>Cliente</th>
                <th>PC</th>
                <th>Início</th>
                <th>Decorrido</th>
                <th class="col-notas">Notas da intervenção</th>
                <th class="acoes">Ações</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($emCurso as $s): $fid = 's-' . (int) $s['id']; ?>
            <tr>
                <td><strong><?= e($s['cliente']) ?></strong></td>
                <td><?= e($s['dispositivo']) ?><?= $s['utilizador'] ? '<br><small>' . e($s['utilizador']) . '</small>' : '' ?></td>
                <td><?= e(fmt_data($s['inicio'])) ?></td>
                <td><span data-inicio="<?= (int) strtotime($s['inicio']) ?>"><?= e(fmt_duracao(duracao_seg($s['inicio'], null))) ?></span></td>
                <td><textarea name="notas" form="<?= e($fid) ?>" rows="3" maxlength="10000"><?= e($s['notas']) ?></textarea></td>
                <td class="acoes">
                    <form id="<?= e($fid) ?>" method="post" action="sessao.php" class="pilha">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                        <a class="botao" href="<?= e(mesh_url_desktop(mesh_curto($s['node_id']))) ?>" target="_blank" rel="noopener">Abrir</a>
                        <button type="submit" name="acao" value="notas" class="botao">Guardar notas</button>
                        <button type="submit" name="acao" value="terminar" class="botao perigo" data-confirmar="Terminar esta sessão?">Terminar</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<?php
rodape();

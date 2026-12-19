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
<header class="pagina-cab">
    <div>
        <h1>Ligados agora</h1>
        <p class="pagina-sub">Computadores com o IDDigital Suporte aberto. A lista atualiza sozinha a cada 10 segundos.</p>
    </div>
    <button type="button" class="botao" id="atualizar-ligados"><?= icone('atualizar') ?>Atualizar</button>
</header>

<section class="bloco" aria-labelledby="t-ligados">
    <h2 id="t-ligados" class="sr">Computadores ligados</h2>
    <table class="tabela tabela-ligados">
        <thead>
            <tr>
                <th>Computador</th>
                <th>Utilizador</th>
                <th>Sistema</th>
                <th>IP</th>
                <th class="col-cliente">Cliente</th>
                <th class="acoes"><span class="sr">Ação</span></th>
            </tr>
        </thead>
        <tbody id="ligados">
            <?= render_ligados() ?>
        </tbody>
    </table>
</section>

<section class="bloco-sessoes" aria-labelledby="t-sessoes">
    <h2 id="t-sessoes">Sessões em curso <span class="contador"><?= count($emCurso) ?></span></h2>
    <?php if (!$emCurso): ?>
        <p class="vazio-linha">Sem sessões em curso. Quando carregares em Ligar num computador, a sessão aparece aqui com o tempo a contar.</p>
    <?php else: ?>
    <div class="sessoes">
        <?php foreach ($emCurso as $s): $fid = 's-' . (int) $s['id']; $ini = (int) strtotime($s['inicio']); ?>
        <article class="sessao">
            <div class="sessao-info">
                <h3><?= e($s['cliente']) ?></h3>
                <p><?= e($s['dispositivo']) ?><?= $s['utilizador'] ? ', ' . e($s['utilizador']) : '' ?></p>
            </div>
            <div class="cronometro" title="Tempo decorrido">
                <span class="cronometro-valor" data-inicio="<?= $ini ?>"><?= e(fmt_duracao(duracao_seg($s['inicio'], null))) ?></span>
                <span class="cronometro-desde">desde as <?= e(date('H:i', $ini)) ?></span>
            </div>
            <label class="sessao-notas">
                <span>Notas da intervenção</span>
                <textarea name="notas" form="<?= e($fid) ?>" rows="3" maxlength="10000" placeholder="O que foi feito nesta sessão"><?= e($s['notas']) ?></textarea>
            </label>
            <form id="<?= e($fid) ?>" method="post" action="sessao.php" class="sessao-acoes">
                <?= csrf_campo() ?>
                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                <a class="botao" href="<?= e(mesh_url_desktop(mesh_curto($s['node_id']))) ?>" target="_blank" rel="noopener">Abrir ambiente de trabalho</a>
                <button type="submit" name="acao" value="notas" class="botao">Guardar notas</button>
                <button type="submit" name="acao" value="terminar" class="botao botao-terminar" data-confirmar="Terminar esta sessão? As notas escritas são guardadas.">Terminar sessão</button>
            </form>
        </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>
<?php
rodape();

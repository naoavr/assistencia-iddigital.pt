<?php
declare(strict_types=1);

require __DIR__ . '/inc/bootstrap.php';
exigir_login();

$pdo = db();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verificar();
    $acao = (string) ($_POST['acao'] ?? '');
    $id   = (int) ($_POST['id'] ?? 0);

    if ($acao === 'guardar') {
        $nome     = texto_post('nome', 200);
        $nif      = texto_post('nif', 20);
        $email    = texto_post('email', 200);
        $telefone = texto_post('telefone', 30);
        $notas    = texto_post('notas', 5000);

        if ($nome === '') {
            flash('O nome do cliente é obrigatório.', 'erro');
            redirecionar('clientes.php' . ($id ? '?editar=' . $id : ''));
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('Email inválido.', 'erro');
            redirecionar('clientes.php' . ($id ? '?editar=' . $id : ''));
        }

        if ($id > 0) {
            $pdo->prepare('UPDATE clientes SET nome = ?, nif = ?, email = ?, telefone = ?, notas = ? WHERE id = ?')
                ->execute([$nome, $nif, $email, $telefone, $notas, $id]);
            flash('Cliente atualizado.');
        } else {
            $pdo->prepare('INSERT INTO clientes (nome, nif, email, telefone, notas, criado_em) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$nome, $nif, $email, $telefone, $notas, agora()]);
            flash('Cliente criado.');
        }
        redirecionar('clientes.php');
    }

    if ($acao === 'apagar' && $id > 0) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM sessoes WHERE cliente_id = ?');
        $st->execute([$id]);
        if ((int) $st->fetchColumn() > 0) {
            flash('Não é possível apagar: o cliente tem sessões no histórico.', 'erro');
        } else {
            $pdo->prepare('DELETE FROM clientes WHERE id = ?')->execute([$id]);
            flash('Cliente apagado.');
        }
        redirecionar('clientes.php');
    }

    redirecionar('clientes.php');
}

$editar = null;
if (isset($_GET['editar'])) {
    $st = $pdo->prepare('SELECT * FROM clientes WHERE id = ?');
    $st->execute([(int) $_GET['editar']]);
    $editar = $st->fetch() ?: null;
}

$q     = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$where = '';
$p     = [];
if ($q !== '') {
    $where = 'WHERE c.nome LIKE ? OR c.nif LIKE ? OR c.email LIKE ? OR c.telefone LIKE ?';
    $like  = '%' . $q . '%';
    $p     = [$like, $like, $like, $like];
}
$st = $pdo->prepare(
    "SELECT c.*, COUNT(s.id) AS n_sessoes, MAX(s.inicio) AS ultima
       FROM clientes c
       LEFT JOIN sessoes s ON s.cliente_id = c.id
       $where
      GROUP BY c.id
      ORDER BY c.nome COLLATE NOCASE"
);
$st->execute($p);
$lista = $st->fetchAll();

$v = $editar ?? ['id' => 0, 'nome' => '', 'nif' => '', 'email' => '', 'telefone' => '', 'notas' => ''];

cabecalho('Clientes', 'clientes');
?>
<header class="pagina-cab">
    <div>
        <h1>Clientes</h1>
        <p class="pagina-sub">Os clientes a quem dás assistência. Também podes criar um cliente novo no momento de ligar.</p>
    </div>
</header>

<div class="duas-colunas">
    <section class="bloco bloco-form" aria-labelledby="t-form">
        <h2 id="t-form"><?= $editar ? 'Editar cliente' : 'Novo cliente' ?></h2>
        <form method="post" class="form-cliente">
            <?= csrf_campo() ?>
            <input type="hidden" name="acao" value="guardar">
            <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
            <label>Nome<input type="text" name="nome" value="<?= e($v['nome']) ?>" maxlength="200" required></label>
            <label>NIF<input type="text" name="nif" value="<?= e($v['nif']) ?>" maxlength="20" inputmode="numeric"></label>
            <label>Email<input type="email" name="email" value="<?= e($v['email']) ?>" maxlength="200"></label>
            <label>Telefone<input type="text" name="telefone" value="<?= e($v['telefone']) ?>" maxlength="30" inputmode="tel"></label>
            <label>Notas<textarea name="notas" rows="3" maxlength="5000"><?= e($v['notas']) ?></textarea></label>
            <div class="form-botoes">
                <button type="submit" class="botao botao-primario"><?= $editar ? 'Guardar alterações' : 'Criar cliente' ?></button>
                <?php if ($editar): ?><a class="botao botao-discreto" href="clientes.php">Cancelar</a><?php endif; ?>
            </div>
        </form>
    </section>

    <section class="bloco-lista" aria-labelledby="t-lista">
        <div class="lista-cab">
            <h2 id="t-lista"><?= count($lista) ?> <?= count($lista) === 1 ? 'cliente' : 'clientes' ?></h2>
            <form method="get" class="pesquisa" role="search">
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nome, NIF, email ou telefone" aria-label="Pesquisar clientes">
                <button type="submit" class="botao">Pesquisar</button>
            </form>
        </div>
        <section class="bloco">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Contacto</th>
                        <th class="dir">Sessões</th>
                        <th>Última sessão</th>
                        <th class="acoes"><span class="sr">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$lista): ?>
                    <tr class="linha-estado"><td colspan="5"><div class="estado"><strong><?= $q !== '' ? 'Nenhum cliente encontrado.' : 'Ainda não há clientes.' ?></strong><span><?= $q !== '' ? 'Experimenta outra pesquisa.' : 'Cria o primeiro no formulário ao lado.' ?></span></div></td></tr>
                <?php endif; ?>
                <?php foreach ($lista as $c): ?>
                    <tr<?= $editar && (int) $editar['id'] === (int) $c['id'] ? ' class="selecionada"' : '' ?>>
                        <td><strong><?= e($c['nome']) ?></strong><?= $c['nif'] ? '<br><small class="suave">NIF ' . e($c['nif']) . '</small>' : '' ?></td>
                        <td class="suave"><?= e($c['email'] ?: '') ?><?= $c['email'] && $c['telefone'] ? '<br>' : '' ?><?= e($c['telefone'] ?: '') ?><?= !$c['email'] && !$c['telefone'] ? '—' : '' ?></td>
                        <td class="dir num"><?= (int) $c['n_sessoes'] ?></td>
                        <td class="num suave nowrap"><?= e(fmt_data($c['ultima'])) ?></td>
                        <td class="acoes">
                            <a class="botao botao-pequeno" href="historico.php?cliente=<?= (int) $c['id'] ?>">Histórico</a>
                            <a class="botao botao-pequeno" href="clientes.php?editar=<?= (int) $c['id'] ?>">Editar</a>
                            <?php if ((int) $c['n_sessoes'] === 0): ?>
                            <form method="post" class="inline">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="acao" value="apagar">
                                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                <button type="submit" class="botao botao-pequeno botao-perigo" data-confirmar="Apagar este cliente?">Apagar</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </section>
</div>
<?php
rodape();

<?php
declare(strict_types=1);

require __DIR__ . '/inc/bootstrap.php';
exigir_login();
exigir_post();
csrf_verificar();

$pdo  = db();
$acao = (string) ($_POST['acao'] ?? '');

switch ($acao) {

    case 'iniciar':
        $nodeId = texto_post('node_id', 300);
        if ($nodeId === '') {
            erro_pagina('Dispositivo em falta.');
        }

        // Confirmar no MeshCentral que o dispositivo existe e está ligado
        $r = mesh_dispositivos();
        if (!$r['ok']) {
            erro_pagina($r['erro']);
        }
        $disp = null;
        foreach ($r['lista'] as $d) {
            if ($d['id'] === $nodeId) {
                $disp = $d;
                break;
            }
        }
        if ($disp === null) {
            erro_pagina('O PC já não está ligado ao MeshCentral. Pede ao cliente para abrir de novo o IDDigital Suporte.');
        }

        // Já existe sessão aberta para este PC? Abre-a.
        $st = $pdo->prepare('SELECT id FROM sessoes WHERE node_id = ? AND fim IS NULL LIMIT 1');
        $st->execute([$nodeId]);
        if ($st->fetchColumn()) {
            redirecionar(mesh_url_desktop($disp['curto']));
        }

        $novo      = texto_post('novo_cliente', 200);
        $clienteId = (int) ($_POST['cliente_id'] ?? 0);

        $pdo->beginTransaction();
        try {
            if ($novo !== '') {
                $pdo->prepare('INSERT INTO clientes (nome, criado_em) VALUES (?, ?)')->execute([$novo, agora()]);
                $clienteId = (int) $pdo->lastInsertId();
            } else {
                $st = $pdo->prepare('SELECT id FROM clientes WHERE id = ?');
                $st->execute([$clienteId]);
                if (!$st->fetchColumn()) {
                    $pdo->rollBack();
                    erro_pagina('Escolhe um cliente ou escreve o nome de um cliente novo antes de ligar.');
                }
            }

            $pdo->prepare(
                'INSERT INTO dispositivos (node_id, cliente_id, nome, atualizado_em) VALUES (?, ?, ?, ?)
                 ON CONFLICT(node_id) DO UPDATE SET
                    cliente_id = excluded.cliente_id,
                    nome = excluded.nome,
                    atualizado_em = excluded.atualizado_em'
            )->execute([$nodeId, $clienteId, $disp['nome'], agora()]);

            $pdo->prepare(
                'INSERT INTO sessoes (cliente_id, node_id, dispositivo, utilizador, inicio) VALUES (?, ?, ?, ?, ?)'
            )->execute([$clienteId, $nodeId, $disp['nome'], $disp['utilizador'], agora()]);

            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[suporte] iniciar: ' . $ex->getMessage());
            erro_pagina('Erro ao registar a sessão.');
        }

        redirecionar(mesh_url_desktop($disp['curto']));

    case 'notas':
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE sessoes SET notas = ? WHERE id = ?')
            ->execute([texto_post('notas', 10000), $id]);
        flash('Notas guardadas.');
        redirecionar('index.php');

    case 'terminar':
        $id = (int) ($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT inicio FROM sessoes WHERE id = ? AND fim IS NULL');
        $st->execute([$id]);
        $inicio = $st->fetchColumn();
        if ($inicio === false) {
            flash('Essa sessão já estava terminada.', 'erro');
            redirecionar('index.php');
        }
        $fim = agora();
        $pdo->prepare('UPDATE sessoes SET notas = ?, fim = ? WHERE id = ? AND fim IS NULL')
            ->execute([texto_post('notas', 10000), $fim, $id]);
        flash('Sessão terminada. Duração: ' . fmt_duracao(duracao_seg((string) $inicio, $fim)) . '.');
        redirecionar('index.php');

    default:
        erro_pagina('Ação desconhecida.');
}

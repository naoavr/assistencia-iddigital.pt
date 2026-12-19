<?php
declare(strict_types=1);

/**
 * Executa o meshctrl.js do MeshCentral sem passar pela shell.
 * Devolve ['codigo' => int, 'saida' => string, 'erro' => string].
 */
function meshctrl_executar(array $args): array
{
    $cmd = array_merge([MESH_NODE, MESH_CTRL], $args, [
        '--url', MESH_URL,
        '--loginuser', MESH_USER,
        '--loginpass', MESH_PASS,
    ]);

    $desc = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $proc = proc_open($cmd, $desc, $pipes);
    if (!is_resource($proc)) {
        return ['codigo' => -1, 'saida' => '', 'erro' => 'Não foi possível executar o meshctrl.'];
    }
    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);

    $saida  = '';
    $erro   = '';
    $codigo = -1;
    $inicio = microtime(true);

    while (true) {
        $ler = [$pipes[1], $pipes[2]];
        $w = null;
        $x = null;
        if (@stream_select($ler, $w, $x, 1) === false) {
            break;
        }
        foreach ($ler as $s) {
            $bloco = fread($s, 65536);
            if ($bloco === false) {
                continue;
            }
            if ($s === $pipes[1]) {
                $saida .= $bloco;
            } else {
                $erro .= $bloco;
            }
        }

        $estado = proc_get_status($proc);
        if (!$estado['running']) {
            $codigo = (int) $estado['exitcode'];
            $saida .= (string) stream_get_contents($pipes[1]);
            $erro  .= (string) stream_get_contents($pipes[2]);
            break;
        }
        if (microtime(true) - $inicio > MESH_TIMEOUT) {
            proc_terminate($proc, 9);
            $erro  .= "\nTempo esgotado a contactar o MeshCentral.";
            $codigo = -2;
            break;
        }
    }

    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);

    return ['codigo' => $codigo, 'saida' => $saida, 'erro' => $erro];
}

/**
 * Lista os dispositivos do grupo de assistência pontual.
 * Devolve ['ok' => bool, 'erro' => string, 'lista' => array].
 */
function mesh_dispositivos(): array
{
    $r = meshctrl_executar(['listdevices', '--group', MESH_GRUPO, '--json']);
    $texto = trim($r['saida']);

    $json = json_decode($texto, true);
    if (!is_array($json)) {
        if (stripos($texto, 'no device') !== false) {
            return ['ok' => true, 'erro' => '', 'lista' => []];
        }
        $detalhe = trim($texto . ' ' . trim($r['erro']));
        if ($detalhe === '') {
            $detalhe = 'meshctrl terminou com código ' . $r['codigo'] . ' sem resposta.';
        }
        return ['ok' => false, 'erro' => 'MeshCentral: ' . mb_substr($detalhe, 0, 400), 'lista' => []];
    }

    $lista = [];
    foreach ($json as $d) {
        if (!is_array($d) || empty($d['_id'])) {
            continue;
        }
        $id     = (string) $d['_id'];
        $partes = explode('/', $id);
        $curto  = (string) end($partes);
        $users  = $d['users'] ?? [];

        $lista[] = [
            'id'         => $id,
            'curto'      => $curto,
            'nome'       => (string) ($d['name'] ?? $d['host'] ?? $curto),
            'online'     => (((int) ($d['conn'] ?? 0)) & 1) === 1,
            'utilizador' => is_array($users) ? implode(', ', array_map('strval', $users)) : (string) $users,
            'so'         => (string) ($d['osdesc'] ?? ''),
            'ip'         => (string) ($d['ip'] ?? ''),
        ];
    }

    usort($lista, fn($a, $b) => strcasecmp($a['nome'], $b['nome']));
    return ['ok' => true, 'erro' => '', 'lista' => $lista];
}

function mesh_curto(string $nodeId): string
{
    $partes = explode('/', $nodeId);
    return (string) end($partes);
}

/** URL do ambiente de trabalho remoto de um dispositivo no MeshCentral. */
function mesh_url_desktop(string $curto): string
{
    return MESH_PUBLIC_URL . '/?gotonode=' . rawurlencode($curto) . '&viewmode=11';
}

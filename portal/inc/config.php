<?php
/**
 * IDDigital Suporte — configuração base
 *
 * NÃO edites este ficheiro: é substituído a cada atualização.
 * As credenciais e alterações locais ficam em inc/config.local.php
 * (criado a partir de inc/config.local.exemplo.php, nunca vai para o GitHub).
 */
if (!defined('APP')) {
    http_response_code(403);
    exit;
}

require __DIR__ . '/versao.php';

$configLocal = __DIR__ . '/config.local.php';
if (is_file($configLocal)) {
    require $configLocal;
}
unset($configLocal);

function cfg_padrao(string $nome, mixed $valor): void
{
    if (!defined($nome)) {
        define($nome, $valor);
    }
}

cfg_padrao('TZ', 'Europe/Lisbon');

// Acesso ao portal (definir em config.local.php)
cfg_padrao('ADMIN_USER', 'marco');
cfg_padrao('ADMIN_PASS_HASH', '');

// Dados locais (SQLite + sessões PHP) — pasta bloqueada no nginx
cfg_padrao('DIR_DADOS', __DIR__ . '/../dados');
cfg_padrao('DB_FILE', DIR_DADOS . '/portal.sqlite');

// MeshCentral
cfg_padrao('MESH_NODE', '/usr/bin/node');
cfg_padrao('MESH_CTRL', '/opt/meshcentral/node_modules/meshcentral/meshctrl.js');
cfg_padrao('MESH_URL', 'wss://suporte.iddigital.pt');
cfg_padrao('MESH_PUBLIC_URL', 'https://suporte.iddigital.pt');
cfg_padrao('MESH_USER', 'portal');
cfg_padrao('MESH_PASS', '');
cfg_padrao('MESH_GRUPO', 'Assistência Pontual');
cfg_padrao('MESH_TIMEOUT', 15);

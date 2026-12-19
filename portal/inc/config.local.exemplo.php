<?php
/**
 * IDDigital Suporte — configuração local
 *
 * Copiar para inc/config.local.php e preencher.
 * Este ficheiro (config.local.php) nunca é substituído pelas atualizações
 * e não está no repositório.
 */
if (!defined('APP')) {
    http_response_code(403);
    exit;
}

// Acesso ao portal
// Gerar o hash com: php -r 'echo password_hash("A_TUA_PASSWORD", PASSWORD_DEFAULT), PHP_EOL;'
define('ADMIN_USER', 'marco');
define('ADMIN_PASS_HASH', 'COLOCAR_AQUI_O_HASH');

// Password do utilizador "portal" no MeshCentral
define('MESH_PASS', 'COLOCAR_AQUI_A_PASSWORD_DO_UTILIZADOR_PORTAL');

// Opcionais — só se forem diferentes dos valores por omissão em config.php
// define('MESH_URL', 'wss://suporte.iddigital.pt');
// define('MESH_PUBLIC_URL', 'https://suporte.iddigital.pt');
// define('MESH_USER', 'portal');
// define('MESH_GRUPO', 'Assistência Pontual');

<?php
declare(strict_types=1);

require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/ligados.php';

if (!autenticado()) {
    http_response_code(401);
    exit;
}
csrf_token();
session_write_close(); // não bloquear outros pedidos enquanto o meshctrl corre

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
echo render_ligados();

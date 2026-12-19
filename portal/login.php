<?php
declare(strict_types=1);

require __DIR__ . '/inc/bootstrap.php';

if (autenticado()) {
    redirecionar('index.php');
}

$erro = '';
$ip   = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verificar();
    $pdo = db();
    $pdo->prepare('DELETE FROM login_tentativas WHERE quando < ?')->execute([time() - 900]);
    $st = $pdo->prepare('SELECT COUNT(*) FROM login_tentativas WHERE ip = ?');
    $st->execute([$ip]);

    if ((int) $st->fetchColumn() >= 5) {
        $erro = 'Demasiadas tentativas. Tenta novamente daqui a 15 minutos.';
    } elseif (ADMIN_PASS_HASH === '' || str_starts_with(ADMIN_PASS_HASH, 'COLOCAR')) {
        $erro = 'Portal por configurar: define ADMIN_PASS_HASH em inc/config.local.php.';
    } else {
        $u  = (string) ($_POST['utilizador'] ?? '');
        $pw = (string) ($_POST['password'] ?? '');
        if (hash_equals(ADMIN_USER, $u) && password_verify($pw, ADMIN_PASS_HASH)) {
            session_regenerate_id(true);
            $_SESSION['uid']    = ADMIN_USER;
            $_SESSION['ultimo'] = time();
            $pdo->prepare('DELETE FROM login_tentativas WHERE ip = ?')->execute([$ip]);
            redirecionar('index.php');
        }
        $pdo->prepare('INSERT INTO login_tentativas (ip, quando) VALUES (?, ?)')->execute([$ip, time()]);
        sleep(1);
        $erro = 'Credenciais inválidas.';
    }
}

cabecalho('Entrar', '', false);
?>
<?php
// Imagens próprias em assets/entrar-local/ (não são tocadas pelas atualizações); senão, as de assets/entrar/
$pastaFundos = 'assets/entrar-local';
$fundos = glob(__DIR__ . '/' . $pastaFundos . '/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
if (!$fundos) {
    $pastaFundos = 'assets/entrar';
    $fundos = glob(__DIR__ . '/' . $pastaFundos . '/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
}
sort($fundos);
$primeiro = $fundos ? random_int(0, count($fundos) - 1) : 0;
?>
<div class="entrar">
    <div class="entrar-marca">
        <?php if ($fundos): ?>
        <div class="entrar-fundos" aria-hidden="true">
            <?php foreach ($fundos as $i => $f): ?>
                <img src="<?= e($pastaFundos) ?>/<?= e(rawurlencode(basename($f))) ?>" alt=""<?= $i === $primeiro ? ' class="ativa"' : ' loading="lazy"' ?>>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <span class="marca-sinal" aria-hidden="true"></span>
        <p><span class="marca-nome"><strong>iddigital</strong>.pt</span> Suporte remoto</p>
        <p class="entrar-texto">Portal do técnico: computadores ligados, sessões e histórico de assistência.</p>
    </div>
    <form method="post" class="entrar-form">
        <h1>Entrar</h1>
        <?= csrf_campo() ?>
        <?php if ($erro): ?><p class="aviso aviso-erro" role="alert"><?= e($erro) ?></p><?php endif; ?>
        <label>Utilizador<input type="text" name="utilizador" autocomplete="username" required autofocus></label>
        <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
        <button type="submit" class="botao botao-primario botao-largo">Entrar</button>
    </form>
</div>
<?php
rodape();

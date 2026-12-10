<?php
/* =====================================================================
   Play Space 3.65 — a volta do Zernio depois de conectar um Instagram (o "Conectar o Instagram" do Insta → Contas).
   Confere que é o mesmo gestor que pediu (o código da sessão, de até 30 min), põe a conta no Insta e traz as conversas por trás.
   Depois volta para o Insta, com o resultado.
   ===================================================================== */
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/conversas-lib.php';
function volta(string $msg, bool $ok): void {
  $u = (!empty($GLOBALS['VOLTA_DUDA']) ? '../Duda/#insta&' : '../insta/#') . 'contas=' . ($ok ? 'ok' : 'erro') . '&m=' . rawurlencode($msg);
  if (empty($GLOBALS['VOLTA_DUDA'])) { header('Location: ' . $u); exit; }
  /* 4.29: quem conectou pelo app da Duda volta para ele. O login do app (PSFINANCAS) é SameSite=Strict: a volta direta de outro site pode chegar
     sem ele (no Safari), então esta página daqui leva até o app (o navegador manda o login porque o pedido sai do próprio site) */
  header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store');
  echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Voltando para o app</title>'
    . '<p style="font:600 17px system-ui,sans-serif;text-align:center;margin:40vh 16px 0"><a href="' . htmlspecialchars($u, ENT_QUOTES) . '">Voltar para o app da Duda</a></p>'
    . '<script>location.replace(' . json_encode($u, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) . ')</script></html>';
  exit;
}
set_exception_handler(function (Throwable $e) { registrarErro('[insta zernio] ' . $e->getMessage()); volta($e->getMessage(), false); });
iniciarSessao();
$GLOBALS['PS_INSTA'] = true; $GLOBALS['VOLTA_DUDA'] = (string)($_SESSION['zr_volta'] ?? '') === 'duda';
$u = eu(); if (!$u || $u['papel'] !== 'gestor') volta('Entre no Play Space com o login de gestor e conecte de novo.', false);
$estado = (string)($_GET['e'] ?? ''); $certo = (string)($_SESSION['zr_estado'] ?? ''); $em = (int)($_SESSION['zr_estado_em'] ?? 0);
unset($_SESSION['zr_estado'], $_SESSION['zr_estado_em'], $_SESSION['zr_volta']); session_write_close();
/* (se o Zernio tirar o ?e= do endereço, vale o pedido deste mesmo navegador; a conta ainda precisa estar no Zernio da chave guardada) */
if ($certo === '' || ($estado !== '' && !hash_equals($certo, $estado)) || time() - $em > 1800) volta('A conexão demorou ou veio de outro lugar. Toque em "Conectar o Instagram" de novo.', false);
if (!empty($_GET['error'])) volta('O Instagram não foi conectado (' . mb_substr((string)($_GET['error_description'] ?? $_GET['error']), 0, 120) . ').', false);
cvTabelas();
$id = (string)($_GET['accountId'] ?? '');
if ($id === '') {   /* sem o número da conta: a única conta nova do Instagram no Zernio (ou a do nome que voltou) */
  $usu = ltrim((string)($_GET['username'] ?? ''), '@'); $ja = array_map(fn($x) => (string)$x['id'], zrCfg()['contas']);
  $novas = array_values(array_filter(zrContasZernio(), fn($a) => !in_array($a['id'], $ja, true) && ($usu === '' || strcasecmp($a['usuario'], $usu) === 0)));
  if (count($novas) !== 1) volta('O Instagram foi para o Zernio. Toque em "Usar no Insta" ao lado da conta.', true);
  $id = $novas[0]['id'];
}
$conta = zrUsar($id); zrTrazerDepois($id);
volta('@' . $conta['usuario'] . ' conectada ✓ As conversas estão chegando (leva até 1 minuto).', true);

<?php
/* =====================================================================
   Play Space 3.65 — a volta do Zernio depois de conectar um Instagram (o "Conectar o Instagram" do Insta → Contas).
   Confere que é o mesmo gestor que pediu (o código da sessão, de até 30 min), põe a conta no Insta e traz as conversas por trás.
   Depois volta para o Insta, com o resultado.
   ===================================================================== */
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/conversas-lib.php';
function volta(string $msg, bool $ok): void { header('Location: ../insta/#contas=' . ($ok ? 'ok' : 'erro') . '&m=' . rawurlencode($msg)); exit; }
set_exception_handler(function (Throwable $e) { registrarErro('[insta zernio] ' . $e->getMessage()); volta($e->getMessage(), false); });
iniciarSessao();
$u = eu(); if (!$u || $u['papel'] !== 'gestor') volta('Entre no Play Space com o login de gestor e conecte de novo.', false);
$estado = (string)($_GET['e'] ?? ''); $certo = (string)($_SESSION['zr_estado'] ?? ''); $em = (int)($_SESSION['zr_estado_em'] ?? 0);
unset($_SESSION['zr_estado'], $_SESSION['zr_estado_em']); session_write_close();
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

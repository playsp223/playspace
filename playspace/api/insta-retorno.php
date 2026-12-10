<?php
/* =====================================================================
   Play Space 2.70 — a volta do Instagram depois de liberar a conta (o "endereço de retorno" cadastrado no app da Meta).
   Confere que é o mesmo gestor que pediu (o código da sessão), troca o código pelo acesso de 60 dias, liga o webhook e traz as conversas
   mais recentes. Depois volta para o Insta, com o resultado.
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
set_exception_handler(function (Throwable $e) { registrarErro('[insta retorno] ' . $e->getMessage()); volta($e->getMessage(), false); });
iniciarSessao();
$GLOBALS['PS_INSTA'] = true; $GLOBALS['VOLTA_DUDA'] = (string)($_SESSION['ig_volta'] ?? '') === 'duda';
$u = eu(); if (!$u || $u['papel'] !== 'gestor') volta('Entre no Play Space com o login de gestor e conecte de novo.', false);
$estado = (string)($_GET['state'] ?? ''); $certo = (string)($_SESSION['ig_estado'] ?? ''); $em = (int)($_SESSION['ig_estado_em'] ?? 0);
unset($_SESSION['ig_estado'], $_SESSION['ig_estado_em'], $_SESSION['ig_volta']); session_write_close();
if ($certo === '' || !hash_equals($certo, $estado) || time() - $em > 1800) volta('A liberação demorou ou veio de outro lugar. Toque em "Conectar uma conta do Instagram" de novo.', false);
if (!empty($_GET['error'])) volta('A conta não foi liberada no Instagram (' . mb_substr((string)($_GET['error_description'] ?? $_GET['error_reason'] ?? $_GET['error'] ?? ''), 0, 120) . ').', false);
$codigo = (string)($_GET['code'] ?? ''); if ($codigo === '') volta('O Instagram não mandou o código. Tente conectar de novo.', false);
cvTabelas();
$conta = igConectar($codigo);
$r = ['conversas' => 0, 'novas' => 0]; try { $r = igSincronizar((string)$conta['id'], false, 40); } catch (Throwable $e) { }
volta('@' . $conta['usuario'] . ' conectada · ' . $r['conversas'] . ' conversas trazidas', true);

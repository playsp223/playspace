<?php
/* =====================================================================
   Play Space 4.87 — o documento (PDF e outros) de uma mensagem do WhatsApp, aberto pelo endereço assinado que a conversa traz
   (api/zap-doc.php?i=MENSAGEM&x=PRAZO&s=ASSINATURA; vale umas horas). O arquivo vem do WhatsApp da loja na hora (pela Evolution).
   ===================================================================== */
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/conversas-lib.php';
$txt = function (int $st, string $m) { http_response_code($st); header('Content-Type: text/plain; charset=utf-8'); header('X-Content-Type-Options: nosniff'); echo $m; exit; };
if (isset($_GET['b'])) {   /* 5.06: o arquivo de um botão da conversa (botoes-lib.php) */
  require __DIR__ . '/botoes-lib.php'; $b = (string)$_GET['b']; $x = (int)($_GET['x'] ?? 0);
  if (!preg_match('/^[a-z]+[23]?-[0-9a-f]{20}\.(pdf|jpg|png)$/', $b) || $x < time() || $x > time() + 86400 || !hash_equals(btAssina($b, $x), (string)($_GET['s'] ?? ''))) $txt(403, 'Este link venceu. Feche e abra o botão de novo.');
  $f = btPasta() . '/' . $b; if (!is_file($f)) $txt(404, 'Este arquivo não está mais no sistema.');
  header('Content-Type: ' . ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png'][pathinfo($b, PATHINFO_EXTENSION)]); header('Content-Disposition: inline; filename="' . $b . '"');
  header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, max-age=600'); header('Referrer-Policy: no-referrer'); header('Content-Length: ' . filesize($f)); readfile($f); exit;
}
$i = (int)($_GET['i'] ?? 0); $x = (int)($_GET['x'] ?? 0); $s = (string)($_GET['s'] ?? '');
if ($i < 1 || $x < time() || $x > time() + 86400 || !preg_match('/^[0-9a-f]{32}$/', $s) || !hash_equals(zapDocAssina($i, $x), $s)) $txt(403, 'Este link do documento venceu. Abra a conversa de novo e toque no documento.');
try { $r = zapMidia($i); } catch (Throwable $e) { $txt(404, $e instanceof RuntimeException ? $e->getMessage() : 'Não deu para abrir este documento agora. Veja no celular da loja.'); }
$bin = base64_decode((string)$r['b64'], true); if ($bin === false) $txt(502, 'Não deu para abrir este documento agora. Veja no celular da loja.');
$nome = (string)$r['nome'] !== '' ? (string)$r['nome'] : 'documento';
$junto = in_array($r['mime'], ['application/pdf', 'text/plain', 'image/jpeg', 'image/png', 'image/webp', 'image/gif'], true);
header('Content-Type: ' . $r['mime'] . ($r['mime'] === 'text/plain' ? '; charset=utf-8' : ''));
header('Content-Disposition: ' . ($junto ? 'inline' : 'attachment') . "; filename=\"" . preg_replace('/[^\w .()-]+/', '_', $nome) . "\"; filename*=UTF-8''" . rawurlencode($nome));
header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, max-age=600'); header('Referrer-Policy: no-referrer');
if ($r['mime'] === 'text/plain') header('Content-Security-Policy: sandbox');
header('Content-Length: ' . strlen($bin));
echo $bin;

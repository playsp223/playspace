<?php
/* =====================================================================
   Play Space 4.61 — o cupom do pacote no WhatsApp.
   Pedido do dono (14/12): "Cada loja, a Casa Tom vai ter um WhatsApp, o Morumbi vai ter outro WhatsApp, o Anália vai ter outro ... eles só
   podem ver a sua unidade ... Toda venda que as meninas fizerem de pacote, o cliente recebe uma mensagem no WhatsApp que ele comprou o
   pacote e o cupom ... uma foto de um cupom ... E pedir avaliação para o cliente, um link de avaliação."
   Os números são os do Insta (Evolution API, pelo QR Code). Em Ajustes, cada unidade escolhe o número dela e o link de avaliação. Na venda
   de pacote, a tela desenha o cupom e manda aqui; o servidor confere a venda e manda pelo número da unidade da venda (nunca pelo de outra).
   ===================================================================== */
declare(strict_types=1);
require_once __DIR__ . '/conversas-lib.php';

/* 4.68 (o dono: "vai mandar tipo um pacote com o nome do cliente e a quantidade de horas ... junto com uma mensagem de carinho e ... pedindo
   uma avaliação também do Google"): a mensagem padrão ficou mais carinhosa; os modelos 4 a 8 são os pacotes (caixa de presente, pote de
   bolinhas, caixa de brinquedo, ampulheta e baú). "Deixa desativado por enquanto": na primeira vez com o 4.68 o envio fica desligado. */
const PZ_TEXTO = "Oi, {responsavel}! 💛\nO pacote de {horas} de brincadeira para {crianca} chegou! 🎁\nObrigado pelo carinho e pela confiança na {loja}. As horas ficam guardadas no seu CPF: é só chegar e brincar no dia que quiserem.\n\n⭐ Se puder, deixa uma avaliação pra gente no Google? Leva 1 minutinho e ajuda muito outras famílias a conhecerem a gente:\n{link}\n\nUm abraço e até a próxima brincadeira! 🧸";
const PZ_TEXTO_461 = "Olá, {responsavel}! 🎉\nObrigado por comprar o pacote de {horas} para {crianca} na {loja}.\nO saldo fica guardado no seu CPF: é só chegar e brincar.\n\n⭐ Conta pra gente como foi? Sua avaliação ajuda muito:\n{link}";
const PZ_MODELOS = [1, 2, 3, 4, 5, 6, 7, 8];
function pzCfg(): array {
  $c = cfg('pctzap', null); $c = (is_array($c) ? $c : []) + ['ligado' => false, 'modelo' => 4, 'texto' => PZ_TEXTO, 'unis' => []];
  if (empty($c['v468'])) {   /* uma vez só: desligado, o texto antigo (se ninguém mexeu) vira o novo e o modelo padrão vira a caixa de presente */
    $c['ligado'] = false; if ((string)$c['texto'] === PZ_TEXTO_461) $c['texto'] = PZ_TEXTO; if ((int)$c['modelo'] === 1) $c['modelo'] = 4; $c['v468'] = 1; gravarCfg('pctzap', $c); }
  if (!is_array($c['unis'])) $c['unis'] = []; if (!in_array((int)$c['modelo'], PZ_MODELOS, true)) $c['modelo'] = 4; return $c;
}
function pzTabela(): void {
  static $ok = false; if ($ok) return; $ok = true;
  db()->exec("CREATE TABLE IF NOT EXISTS pacote_zap (id INTEGER PRIMARY KEY, venda_id INTEGER NOT NULL, crianca_id INTEGER, unidade_id INTEGER, conta TEXT NOT NULL DEFAULT '',
    numero TEXT NOT NULL DEFAULT '', quando TEXT NOT NULL, por TEXT NOT NULL DEFAULT '', ok INTEGER NOT NULL DEFAULT 0, erro TEXT NOT NULL DEFAULT '', wa_id TEXT NOT NULL DEFAULT '')");
  db()->exec('CREATE INDEX IF NOT EXISTS pacote_zap_venda ON pacote_zap (venda_id)');
}
/* o que a unidade usa: o número (conta do Insta) e o link de avaliação */
function pzDaUni(array $c, int $uni): array { $x = (array)($c['unis'][(string)$uni] ?? []); return ['conta' => (string)($x['conta'] ?? ''), 'link' => (string)($x['link'] ?? '')]; }
function pzContaDaUni(int $uni): ?array {
  $c = pzCfg(); $d = pzDaUni($c, $uni); if ($d['conta'] === '') return null;
  foreach (zapCfg()['contas'] as $x) if ((string)$x['id'] === $d['conta']) return $x; return null;
}
/* para a tela: ligado e as unidades que já têm número (o resto não tenta mandar) */
function pzResumo(): array {
  $c = pzCfg(); $u = []; foreach ($c['unis'] as $id => $x) if ((string)($x['conta'] ?? '') !== '') $u[] = (int)$id;
  return ['ligado' => !empty($c['ligado']), 'modelo' => (int)$c['modelo'], 'unis' => $u];
}
function pzPublico(): array {
  $c = pzCfg(); $z = zapCfg();
  return ['ligado' => !empty($c['ligado']), 'modelo' => (int)$c['modelo'], 'texto' => (string)$c['texto'], 'textoPadrao' => PZ_TEXTO, 'servidor' => $z['url'] !== '' && $z['chave'] !== '',
    'contas' => array_map(fn($x) => ['id' => (string)$x['id'], 'nome' => (string)$x['nome'], 'numero' => (string)($x['numero'] ?? ''), 'conectado' => (string)($x['conectado_em'] ?? '') !== ''], array_values($z['contas'])),
    'unis' => (object)array_map(fn($x) => ['conta' => (string)($x['conta'] ?? ''), 'link' => (string)($x['link'] ?? '')], $c['unis'])];
}
function pzSalvar(array $in): array {
  $c = pzCfg(); $ids = array_map(fn($x) => (string)$x['id'], zapCfg()['contas']);
  if (array_key_exists('ligado', $in)) $c['ligado'] = !empty($in['ligado']);
  if (isset($in['modelo']) && in_array((int)$in['modelo'], PZ_MODELOS, true)) $c['modelo'] = (int)$in['modelo'];
  if (isset($in['texto'])) { $t = cvTxt(str_replace("\r", '', (string)$in['texto']), 1500); $c['texto'] = $t === '' ? PZ_TEXTO : $t; }
  if (isset($in['unis']) && is_array($in['unis'])) foreach ($in['unis'] as $id => $x) {
    $id = (int)$id; if ($id <= 0 || !is_array($x)) continue;
    $conta = (string)($x['conta'] ?? ''); if ($conta !== '' && !in_array($conta, $ids, true)) throw new RuntimeException('Esse número de WhatsApp não está mais conectado no Insta.');
    $link = trim((string)($x['link'] ?? '')); if ($link !== '' && !preg_match('#^https?://\S+$#i', $link)) throw new RuntimeException('O link de avaliação precisa começar com https://');
    $c['unis'][(string)$id] = ['conta' => $conta, 'link' => mb_substr($link, 0, 400)];
  }
  gravarCfg('pctzap', $c); return $c;
}
/* o texto da mensagem com os dados da venda */
function pzMensagem(string $modelo, array $d): string {
  if ($d['link'] === '') {   // sem link: sai a linha do link e o pedido logo acima dela (o que termina em ":")
    $L = explode("\n", $modelo); $o = [];
    foreach ($L as $l) { if (strpos($l, '{link}') !== false) { while ($o && trim(end($o)) === '') array_pop($o); if ($o && preg_match('/:\s*$/u', end($o))) array_pop($o); $l = trim(str_replace('{link}', '', $l)); if ($l === '') continue; } $o[] = $l; }
    $modelo = implode("\n", $o); }
  $t = strtr($modelo, ['{responsavel}' => $d['responsavel'], '{crianca}' => $d['crianca'], '{pacote}' => $d['pacote'], '{horas}' => $d['horas'], '{loja}' => $d['loja'], '{link}' => $d['link']]);
  return trim((string)preg_replace("/\n{3,}/", "\n\n", $t));
}
function pzHoras(int $min): string { $h = round($min / 60, 1); return str_replace('.', ',', (string)$h) . ($h == 1 ? ' hora' : ' horas'); }
function pzNomeBonito(string $s): string { $s = trim($s); return $s === '' ? '' : mb_convert_case(mb_strtolower($s), MB_CASE_TITLE); }
function pzPrimeiro(string $s): string { $p = preg_split('/\s+/', trim($s)); return pzNomeBonito((string)($p[0] ?? '')); }
function pzLoja(int $uni): string {
  $q = db()->prepare('SELECT nome FROM unidades WHERE id = ?'); $q->execute([$uni]); $n = (string)$q->fetchColumn(); if ($n === '') return 'Play Space';
  return uniEhCasaTom($n) ? 'Casa Tom ' . pzNomeBonito(trim((string)preg_replace('/CASA\s*TO[MN]\b/iu', '', $n))) : 'Play Space ' . pzNomeBonito($n);
}
/* acha a venda do pacote (entre as da venda que a tela acabou de fazer), ainda sem cupom mandado */
function pzVenda(array $ids, int $min): ?array {
  pzTabela(); $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($x) => $x > 0))); if (!$ids) return null;
  $q = db()->prepare('SELECT * FROM vendas WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id'); $q->execute($ids);
  foreach ($q->fetchAll() as $v) {
    if ((int)($v['minutos'] ?? 0) <= 0 || !preg_match('/^\s*pacote\b/iu', (string)($v['servico'] ?? ''))) continue;
    if ($min > 0 && (int)$v['minutos'] !== $min) continue;
    $j = db()->prepare('SELECT 1 FROM pacote_zap WHERE venda_id = ? AND ok = 1'); $j->execute([(int)$v['id']]); if ($j->fetchColumn()) continue;
    return $v;
  }
  return null;
}
/* manda o cupom: a imagem (data URL que a tela desenhou) com a mensagem, pelo número da unidade da venda */
function pzEnviar(array $u, array $in): array {
  $c = pzCfg(); if (empty($c['ligado'])) return ['enviado' => false, 'motivo' => 'desligado'];
  $v = pzVenda((array)($in['vendas'] ?? []), max(0, (int)($in['min'] ?? 0))); if (!$v) return ['enviado' => false, 'motivo' => 'sem_venda'];
  if (substr((string)$v['quando'], 0, 10) !== date('Y-m-d')) return ['enviado' => false, 'motivo' => 'antiga'];
  $cri = crianca((int)$v['crianca_id']); if (!$cri) return ['enviado' => false, 'motivo' => 'sem_cliente'];
  $tel = ''; foreach (['tel', 'tel2'] as $k) { $d = preg_replace('/\D/', '', (string)($cri[$k] ?? '')); if (strlen($d) >= 10) { $tel = numeroLimpo((string)$cri[$k]); break; } }
  if ($tel === '') return ['enviado' => false, 'motivo' => 'sem_telefone'];
  $uni = (int)($v['unidade_id'] ?? 0); $conta = pzContaDaUni($uni);
  if (!$conta) return ['enviado' => false, 'motivo' => 'sem_numero'];
  if ((string)($conta['conectado_em'] ?? '') === '') return ['enviado' => false, 'motivo' => 'desconectado', 'erro' => 'O WhatsApp ' . $conta['nome'] . ' está desconectado. Conecte de novo no Insta → Contas.'];
  $dados = ['responsavel' => pzPrimeiro((string)($cri['resp'] ?? '')) ?: 'tudo bem', 'crianca' => pzPrimeiro((string)$cri['nome']), 'pacote' => mb_strtoupper(trim((string)$v['servico'])),
    'horas' => pzHoras((int)$v['minutos']), 'loja' => pzLoja($uni), 'link' => pzDaUni($c, $uni)['link']];
  if (!empty($in['dados'])) {   // o primeiro passo: o que a tela põe no cupom (a unidade é a da venda, que o servidor decide)
    $q = db()->prepare('SELECT nome FROM unidades WHERE id = ?'); $q->execute([$uni]); $un = (string)$q->fetchColumn();
    return ['enviado' => false, 'desenhar' => true, 'cupom' => ['venda' => (int)$v['id'], 'min' => (int)$v['minutos'], 'crianca' => pzNomeBonito(implode(' ', array_slice(preg_split('/\s+/', trim((string)$cri['nome'])), 0, 2))), 'resp' => $dados['responsavel'],
      'horas' => str_replace('.', ',', (string)round((int)$v['minutos'] / 60, 1)), 'pacote' => $dados['pacote'], 'loja' => $dados['loja'], 'ct' => uniEhCasaTom($un), 'data' => date('d/m/Y'), 'cod' => 'Nº ' . str_pad((string)$v['id'], 5, '0', STR_PAD_LEFT)], 'modelo' => (int)$c['modelo']]; }
  $img = (string)($in['img'] ?? ''); if (!preg_match('#^data:image/(png|jpeg);base64,[A-Za-z0-9+/=]+$#', $img) || strlen($img) > 4500000) $img = '';
  $txt = pzMensagem((string)$c['texto'], $dados);
  $e = zapEvo(zapCfg(), $conta); $wa = ''; $erro = '';
  try { $wa = $img !== '' ? evoEnviarImagem($e, $tel, $img, $txt) : evoEnviar($e, $tel, $txt); } catch (Throwable $x) { $erro = $x->getMessage(); }
  pzTabela();
  db()->prepare('INSERT INTO pacote_zap (venda_id, crianca_id, unidade_id, conta, numero, quando, por, ok, erro, wa_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
    ->execute([(int)$v['id'], (int)$cri['id'], $uni ?: null, (string)$conta['id'], $tel, agora(), (string)($u['nome'] ?? ''), $erro === '' ? 1 : 0, mb_substr($erro, 0, 300), $wa]);
  if ($erro !== '') return ['enviado' => false, 'motivo' => 'erro', 'erro' => $erro];
  registrar('alt', (int)$cri['id'], (string)$cri['nome'], 'Cupom do pacote enviado no WhatsApp ' . $conta['nome'] . ' para ' . $tel);
  return ['enviado' => true, 'para' => $tel, 'numero' => (string)$conta['nome']];
}
/* 4.72 (o dono, no "Mandar um teste": "quando eu colocar Morumbi, você tem que mandar pelo WhatsApp do Morumbi. Quando eu colocar o SDR, tem
   que ser pelo SDR. Se eu colocar a Anália Franco, é a Anália Franco"): o teste escolhe o próprio número (os do Insta → Contas) e sai por ele.
   O nome da loja na mensagem é o da unidade que usa esse número (ou a do mesmo nome); sem unidade (ex.: SDR), "Play Space". */
function pzNorm(string $s): string {
  $s = strtr(mb_strtoupper(trim($s)), ['Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I', 'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ç' => 'C']);
  return (string)preg_replace('/[^A-Z0-9]/', '', (string)preg_replace('/\b(PLAY\s*SPACE|PLAY|WHATSAPP|WPP|ZAP|UNIDADE|LOJA)\b/', '', $s));
}
/* o número com o nome da unidade (só um; a Casa Tom só com número da Casa Tom) */
function pzContaPeloNome(string $nomeUni): string {
  $n = pzNorm($nomeUni); $ct = uniEhCasaTom($nomeUni); if (strlen($n) < 3) return ''; $L = [];
  foreach (zapCfg()['contas'] as $k) { $m = pzNorm((string)$k['nome']); if (strlen($m) >= 3 && uniEhCasaTom((string)$k['nome']) === $ct && ($m === $n || strpos($m, $n) !== false || strpos($n, $m) !== false)) $L[] = (string)$k['id']; }
  return count($L) === 1 ? $L[0] : '';
}
function pzUniDaConta(string $cid): int {
  foreach (pzCfg()['unis'] as $id => $x) if ((string)($x['conta'] ?? '') === $cid) return (int)$id;
  foreach (unidades() as $u) if (pzContaPeloNome((string)$u['nome']) === $cid) return (int)$u['id'];
  return 0;
}
/* o teste de Ajustes: o cupom de exemplo para um número que o gestor digitar, pelo número escolhido */
function pzTeste(array $in): array {
  $c = pzCfg(); $cid = (string)($in['conta'] ?? '');
  if ($cid !== '') { $conta = zapConta(zapCfg(), $cid); $uni = pzUniDaConta($cid); }   /* 4.72: pelo número escolhido */
  else { $uni = (int)($in['uni'] ?? 0); $conta = pzContaDaUni($uni); if (!$conta) throw new RuntimeException('Escolha o WhatsApp desta unidade e salve antes do teste.'); }
  if ((string)($conta['conectado_em'] ?? '') === '') throw new RuntimeException('O WhatsApp ' . $conta['nome'] . ' está desconectado. Conecte de novo no Insta → Contas.');
  $tel = numeroLimpo((string)($in['tel'] ?? '')); if (strlen($tel) < 12) throw new RuntimeException('Digite o celular com DDD para receber o teste.');
  $img = (string)($in['img'] ?? ''); if (!preg_match('#^data:image/(png|jpeg);base64,[A-Za-z0-9+/=]+$#', $img) || strlen($img) > 4500000) $img = '';
  $txt = pzMensagem((string)$c['texto'], ['responsavel' => 'Carla', 'crianca' => 'Maria Clara', 'pacote' => 'PACOTE 10 HORAS', 'horas' => '10 horas', 'loja' => pzLoja($uni), 'link' => pzDaUni($c, $uni)['link']]);
  $e = zapEvo(zapCfg(), $conta);
  $img !== '' ? evoEnviarImagem($e, $tel, $img, "(TESTE)\n" . $txt) : evoEnviar($e, $tel, "(TESTE)\n" . $txt);
  return ['enviado' => true, 'para' => $tel, 'numero' => (string)$conta['nome']];
}

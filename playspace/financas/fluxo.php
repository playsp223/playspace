<?php
/* =====================================================================
   Play Space 4.98 (Finanças): o FLUXO DE CAIXA das festas, dos convites e dos eventos
   A reunião da Renata (financeiro) com o Zé (sistema):
   - "Mostrar no fluxo de caixa os valores recebidos de convites e festas, para que Renata possa conferir os valores de festas recebidos
     na conta bancária."
   - "Eventos proprietários e externos: incluir essas opções para registrar as entradas e saídas dos eventos proprietários e identificar
     os eventos externos, onde também trabalham as extras."
   O que entra no mês (por unidade):
   - Do sistema (só leitura): cada pagamento de festa (a venda ligada a uma festa ou com FESTA no nome), de convite, de evento
     proprietário e de evento externo; e o que foi devolvido (estornos) desses mesmos tipos, como no Controle de caixa.
   - À mão (fin_eventos_mov): as entradas e as saídas de cada evento (proprietário ou externo), com o nome do evento.
   - Das Extras: o que foi pago à extra que trabalhou num evento (sai do evento).
   - Do app da Duda: as despesas lançadas em cada evento (duda_ev_desp), também como saída.
   Cada linha tem o "Conferido no banco" (fin_fluxo_conf, por referência: p:<pagamento>, e:<estorno>:p|d, m:<lançamento>, x:<dia da
   extra>, d:<despesa da Duda>); cada mudança fica em fin_fluxo_hist, com quem e quando. Tirar um lançamento não apaga: fica guardado.
   4.99 (o dono: "preciso que tenha as entradas eventos proprietários, eventos externos, festas, devoluções de adiantamento"): entram
   também as DEVOLUÇÕES DE ADIANTAMENTO: o que voltou por Pix do adiantamento das extras (o "Recebi o Pix" dos Adiantamentos, no dia em
   que voltou; a:<adiantamento>) e o retornado do adiantamento de cada festa (a tela Festas, no dia da festa; r:<festa>).
   5.02 (o dono: "preciso também ter como colocar o valor líquido no sistema pra Duda ver, e ter a entrada no controle de caixa: eventos
   externos, eventos proprietários, festa, bolo; e ver de que forma eu faço a entrada do valor devolvido de adiantamento"; "não é no app da
   Duda: é no financeiro e tem que aparecer pra Duda"): o "+ Entrada" (aqui e no Controle de caixa) lança à mão, em fin_eventos_mov, o que
   NÃO foi vendido no sistema: festa, bolo, evento proprietário, evento externo ou devolução de adiantamento, com o valor (bruto) e, se
   quiser, o valor LÍQUIDO (o que caiu no banco depois das taxas). Festa, bolo e eventos contam no faturamento do app da Duda (o bruto) e no
   "Recebido (líquido)" dela (o líquido; sem ele, o valor); a devolução de adiantamento não é faturamento.
   ===================================================================== */
const FX_TIPOS = ['festa' => 'Festas', 'bolo' => 'Bolo', 'conv' => 'Convites', 'prop' => 'Eventos proprietários', 'ext' => 'Eventos externos', 'dev' => 'Devoluções de adiantamento'];
const FX_FORMAS = ['pix' => 'Pix', 'dinheiro' => 'Dinheiro', 'credito' => 'Crédito', 'debito' => 'Débito', 'link' => 'Link de pagamento', 'transferencia' => 'Transferência', 'boleto' => 'Boleto'];

function fxPreparar(): void {
  static $ok = false; if ($ok) return; $ok = true;
  $db = db();
  $db->exec("CREATE TABLE IF NOT EXISTS fin_fluxo_conf (ref TEXT PRIMARY KEY, conf INTEGER NOT NULL DEFAULT 0, por TEXT NOT NULL DEFAULT '', em TEXT NOT NULL DEFAULT '')");
  $db->exec("CREATE TABLE IF NOT EXISTS fin_fluxo_hist (id INTEGER PRIMARY KEY, ref TEXT NOT NULL, campo TEXT NOT NULL, antes TEXT, depois TEXT, por TEXT NOT NULL DEFAULT '', em TEXT NOT NULL DEFAULT '')");
  $db->exec("CREATE TABLE IF NOT EXISTS fin_eventos_mov (id INTEGER PRIMARY KEY, ev_t TEXT NOT NULL DEFAULT 'prop', evento TEXT NOT NULL DEFAULT '', tipo TEXT NOT NULL DEFAULT 'entrada',
    dia TEXT NOT NULL, unidade_id INTEGER, valor REAL NOT NULL DEFAULT 0, forma TEXT NOT NULL DEFAULT '', descricao TEXT NOT NULL DEFAULT '', por TEXT NOT NULL DEFAULT '', em TEXT NOT NULL DEFAULT '',
    alterado_por TEXT NOT NULL DEFAULT '', alterado_em TEXT NOT NULL DEFAULT '', removido_em TEXT, removido_por TEXT NOT NULL DEFAULT '')");
  $db->exec('CREATE INDEX IF NOT EXISTS fin_eventos_mov_dia ON fin_eventos_mov (dia)');
  $cs = array_column($db->query('PRAGMA table_info(fin_eventos_mov)')->fetchAll(), 'name');   /* 5.02: o valor líquido (o que caiu no banco) */
  try { if (!in_array('liquido', $cs, true)) $db->exec('ALTER TABLE fin_eventos_mov ADD COLUMN liquido REAL'); } catch (Throwable $e) { }
}
/* 5.02: o que se lança à mão. Entrada: os 5 tipos; saída: só dos eventos */
const FX_MOV_TIPOS = ['festa', 'bolo', 'prop', 'ext', 'dev'];
function fxMovTipo($t): string { $t = (string)$t; return in_array($t, FX_MOV_TIPOS, true) ? $t : 'prop'; }
const FX_MOV_ROT = ['festa' => 'Festa', 'bolo' => 'Bolo', 'prop' => 'Evento', 'ext' => 'Evento', 'dev' => 'Devolução de adiantamento'];
/* uma linha lançada à mão, como o Fluxo de caixa e o Controle de caixa mostram */
function fxMovLinha(array $m): array { $v = round((float)$m['valor'], 2); $t = fxMovTipo($m['ev_t']); $sai = (string)$m['tipo'] === 'saida'; $liq = $m['liquido'] ?? null;
  $nome = (string)$m['evento']; $rot = $sai ? 'Saída · ' . $nome : ($t === 'prop' || $t === 'ext' ? 'Entrada · ' . $nome : FX_MOV_ROT[$t] . ($nome !== '' ? ' · ' . $nome : ''));
  return ['ref' => 'm:' . (int)$m['id'], 'id' => (int)$m['id'], 'origem' => 'manual', 'tipo' => $t, 'dia' => (string)$m['dia'], 'h' => '', 'u' => $m['unidade_id'] === null ? null : (int)$m['unidade_id'],
    'ev' => $t === 'prop' || $t === 'ext' ? $nome : '', 'cli' => $t === 'prop' || $t === 'ext' ? '' : $nome, 'nome' => $nome, 'item' => $rot, 'desc' => (string)$m['descricao'], 'forma' => (string)$m['forma'], 'mov' => $sai ? 'saida' : 'entrada',
    'ent' => $sai ? 0.0 : $v, 'sai' => $sai ? $v : 0.0, 'liq' => !$sai && $liq !== null ? round((float)$liq, 2) : null, 'pode' => true, 'por' => (string)$m['por'], 'em' => (string)$m['em']]; }
function fxMes($m): string { $m = (string)$m; if (!preg_match('/^(\d{4})-(\d{2})$/', $m, $x) || (int)$x[2] < 1 || (int)$x[2] > 12) falha('Escolha o mês.'); return $m; }
function fxHist(string $ref, string $campo, $antes, $depois, array $eu): void {
  db()->prepare('INSERT INTO fin_fluxo_hist (ref, campo, antes, depois, por, em) VALUES (?, ?, ?, ?, ?, ?)')->execute([$ref, $campo, $antes === null ? null : (string)$antes, $depois === null ? null : (string)$depois, (string)$eu['nome'], agora()]);
}
/* 5.00: a forma de pagamento escrita na planilha das festas ("PIX", "Cartão de crédito 3x", "Débito") */
function fxFormaTxt(string $t): string {
  $n = flChave($t); foreach (['pix' => 'pix', 'debito' => 'debito', 'credito' => 'credito', 'cartao' => 'credito', 'dinheiro' => 'dinheiro', 'especie' => 'dinheiro', 'link' => 'link', 'transf' => 'transferencia', 'ted' => 'transferencia', 'boleto' => 'boleto'] as $k => $f) if (str_contains($n, $k)) return $f;
  return '';
}
function fxTemTabela(string $t): bool { $q = db()->prepare("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = ?"); $q->execute([$t]); return (bool)$q->fetchColumn(); }

function fxListar(array $in): array {
  fxPreparar(); fzPreparar(); $db = db();
  $mes = fxMes($in['mes'] ?? date('Y-m', agoraTs())); $uni = fzUni($in['u'] ?? null);
  $de = $mes . '-01'; $ate = date('Y-m-t', strtotime($de . ' 12:00:00')); $ini = $de . ' 00:00:00'; $fim = date('Y-m-d', strtotime($ate . ' 12:00:00 +1 day')) . ' 00:00:00';
  $L = [];
  $add = function (array $x) use (&$L) { $L[] = $x + ['ent' => 0.0, 'sai' => 0.0, 'liq' => null, 'ev' => '', 'cli' => '', 'forma' => '', 'h' => '', 'u' => null, 'id' => 0, 'desc' => '', 'pode' => false]; };

  /* 5.00 (a Renata: "festa Morumbi não está subindo, só aparece do Anália"): no Morumbi o Play e a Casa Tom ficam juntos, e o que é pago no
     aparelho da Casa Tom é da Casa Tom Morumbi. A festa é sempre do Play: conta na unidade da própria festa e, sem festa ligada, a Casa Tom
     vira o Play do mesmo lugar (como no app da Duda, onde as festas ficam no Play de cada unidade) */
  $fxCt = []; foreach (uniCasaTomPares() as $pl => $x) $fxCt[(int)$x['ct']] = (int)$pl;
  $fxFestaUni = fn(?int $u): ?int => $u !== null && isset($fxCt[$u]) ? $fxCt[$u] : $u;
  /* do sistema: os pagamentos das festas, dos convites e dos eventos */
  $q = $db->prepare("SELECT p.id pid, p.quando, p.forma f, p.valor val, COALESCE(p.unidade_id, v.unidade_id) u, v.id vid, v.servico s, v.itens, (COALESCE(v.produto_id, 0) > 0) pr, v.alug a, v.minutos m,
      v.auto au, v.voucher vo, COALESCE(v.festa_id, 0) fid, fe.unidade_id fu, c.nome, c.resp, fe.data fdata, fe.tema ftema, (SELECT l.evento FROM evento_lista l WHERE l.conv_venda = v.id LIMIT 1) ev
    FROM pagamentos p JOIN vendas v ON v.id = p.venda_id LEFT JOIN criancas c ON c.id = v.crianca_id LEFT JOIN festas fe ON fe.id = v.festa_id
    WHERE p.quando >= ? AND p.quando < ?
      AND (COALESCE(v.festa_id, 0) > 0 OR v.servico IN (?, ?, ?) OR upper(v.servico) LIKE '%FESTA%') ORDER BY p.quando, p.id");
  $q->execute([$ini, $fim, SERV_EV_EXT, SERV_EV_PROP, SERV_CONVITE]);
  foreach ($q->fetchAll() as $l) {
    $g = grupoDoCaixa($l); $t = ['ev_conv' => 'conv', 'ev_prop' => 'prop', 'ev_ext' => 'ext'][$g] ?? (((int)$l['fid'] > 0 || $g === 'festa') ? 'festa' : '');
    if ($t === '') continue;
    $u = $l['u'] === null ? null : (int)$l['u']; if ($t === 'festa') $u = $l['fu'] !== null ? (int)$l['fu'] : $fxFestaUni($u);   /* 5.00 */
    if ($uni !== null && $u !== $uni) continue;
    $serv = mb_strtoupper(trim((string)$l['s'])); $ev = '';
    if ($t === 'conv') $ev = trim((string)($l['ev'] ?? '')) !== '' ? (string)$l['ev'] : trim(explode(' · ', (string)$l['itens'])[0]);
    elseif ($t !== 'festa') $ev = trim((string)$l['itens']) !== '' ? mb_strtoupper(trim((string)$l['itens'])) : ($t === 'ext' ? 'EVENTO EXTERNO' : 'EVENTO PROPRIETÁRIO');
    $item = $t === 'festa' ? ($serv !== '' ? $serv : 'FESTA') . (!empty($l['fdata']) ? ' · festa de ' . finDataBR((string)$l['fdata']) : '') . (trim((string)($l['ftema'] ?? '')) !== '' ? ' · ' . trim((string)$l['ftema']) : '')
      : ($t === 'conv' ? 'Convite' . ($ev !== '' ? ' · ' . $ev : '') : ($t === 'ext' ? 'Evento externo' : 'Evento proprietário') . ' · ' . $ev);
    $add(['ref' => 'p:' . (int)$l['pid'], 'origem' => 'sistema', 'tipo' => $t, 'dia' => substr((string)$l['quando'], 0, 10), 'h' => substr((string)$l['quando'], 11, 5), 'u' => $u,
      'ev' => $ev, 'item' => $item, 'cli' => trim((string)($l['resp'] ?? '')) ?: trim((string)($l['nome'] ?? '')), 'forma' => (string)$l['f'], 'ent' => round((float)$l['val'], 2)]);
  }
  /* o devolvido (estornos): a venda paga neste mês e cancelada depois continua como entrada do dia em que foi paga; o devolvido sai no dia */
  $GT = ['festa' => 'festa', 'ev_conv' => 'conv', 'ev_prop' => 'prop', 'ev_ext' => 'ext'];
  $q = $db->prepare("SELECT id, quando, pago_em, COALESCE(pago_uni, unidade_id) pu, unidade_id u, forma, valor, grupo, item FROM estornos WHERE grupo IN ('festa', 'ev_conv', 'ev_prop', 'ev_ext')
    AND ((pago_em >= ? AND pago_em < ?) OR (quando >= ? AND quando < ?)) ORDER BY id");
  $q->execute([$ini, $fim, $ini, $fim]);
  foreach ($q->fetchAll() as $e) {
    $t = $GT[(string)$e['grupo']]; $it = trim((string)$e['item']) !== '' ? (string)$e['item'] : FX_TIPOS[$t]; $v = round((float)$e['valor'], 2);
    $ev = $t === 'festa' ? '' : mb_strtoupper(trim(explode(' · ', $it)[0]));
    if ($t === 'festa') { $e['pu'] = $fxFestaUni($e['pu'] === null ? null : (int)$e['pu']); $e['u'] = $fxFestaUni($e['u'] === null ? null : (int)$e['u']); }   /* 5.00 */
    if ((string)$e['pago_em'] >= $ini && (string)$e['pago_em'] < $fim && ($uni === null || (int)$e['pu'] === $uni))
      $add(['ref' => 'e:' . (int)$e['id'] . ':p', 'origem' => 'estorno', 'tipo' => $t, 'dia' => substr((string)$e['pago_em'], 0, 10), 'h' => substr((string)$e['pago_em'], 11, 5), 'u' => $e['pu'] === null ? null : (int)$e['pu'],
        'ev' => $ev, 'item' => $it . ' · cancelada em ' . finDataBR(substr((string)$e['quando'], 0, 10)), 'forma' => (string)$e['forma'], 'ent' => $v]);
    if ((string)$e['quando'] >= $ini && (string)$e['quando'] < $fim && ($uni === null || (int)$e['u'] === $uni))
      $add(['ref' => 'e:' . (int)$e['id'] . ':d', 'origem' => 'estorno', 'tipo' => $t, 'dia' => substr((string)$e['quando'], 0, 10), 'h' => substr((string)$e['quando'], 11, 5), 'u' => $e['u'] === null ? null : (int)$e['u'],
        'ev' => $ev, 'item' => 'Devolvido · ' . $it, 'forma' => (string)$e['forma'], 'sai' => $v]);
  }
  /* à mão: as entradas e as saídas dos eventos */
  $q = $db->prepare('SELECT * FROM fin_eventos_mov WHERE removido_em IS NULL AND dia >= ? AND dia <= ?' . ($uni !== null ? ' AND unidade_id = ' . $uni : '') . ' ORDER BY dia, id');
  $q->execute([$de, $ate]);
  foreach ($q->fetchAll() as $m) $add(fxMovLinha($m));   /* 5.02: festa, bolo, eventos e devolução, com o líquido */
  /* as Extras pagas que trabalharam num evento: saem do evento */
  $q = $db->prepare("SELECT d.*, f.nome FROM fin_freela_dias d JOIN fin_freelas f ON f.id = d.freela_id WHERE d.removido_em IS NULL AND d.evento != '' AND (d.pago = 1 OR d.vt_pago = 1) AND d.dia >= ? AND d.dia <= ?"
    . ($uni !== null ? ' AND d.unidade_id = ' . $uni : '') . ' ORDER BY d.dia, f.nome');
  $q->execute([$de, $ate]);
  foreach ($q->fetchAll() as $d) { [$t, $ev] = array_pad(explode(':', (string)$d['evento'], 2), 2, ''); if (!in_array($t, ['ext', 'prop'], true)) continue;
    $v = round((!empty($d['pago']) ? (float)($d['pago_valor'] ?? 0) : 0) + (!empty($d['vt_pago']) ? (float)$d['vt'] : 0), 2); if ($v <= 0.004) continue;
    $add(['ref' => 'x:' . (int)$d['id'], 'origem' => 'extra', 'tipo' => $t, 'dia' => (string)$d['dia'], 'u' => $d['unidade_id'] === null ? null : (int)$d['unidade_id'], 'ev' => $ev,
      'item' => 'Extra · ' . (string)$d['nome'], 'desc' => (!empty($d['vt_pago']) && (float)$d['vt'] > 0.004 ? 'diária + VT' : 'diária'), 'sai' => $v]); }
  /* 4.99: as devoluções de adiantamento (entradas). O que voltou do adiantamento das extras, no dia em que voltou (por Pix) */
  if (fxTemTabela('fin_freela_fluxo')) {
    $q = $db->prepare('SELECT * FROM fin_freela_fluxo WHERE removido_em IS NULL AND dev_valor > 0.004 AND dev_em >= ? AND dev_em <= ?' . ($uni !== null ? ' AND unidade_id = ' . $uni : '') . ' ORDER BY dev_em, id');
    $q->execute([$de, $ate]);
    foreach ($q->fetchAll() as $f) { $quem = trim((string)$f['gerente']);
      $add(['ref' => 'a:' . (int)$f['id'], 'origem' => 'adiant', 'tipo' => 'dev', 'dia' => substr((string)$f['dev_em'], 0, 10), 'u' => $f['unidade_id'] === null ? null : (int)$f['unidade_id'], 'cli' => $quem,
        'item' => 'Devolução do adiantamento das extras' . ($quem !== '' ? ' · ' . $quem : ''), 'forma' => 'pix', 'ent' => round((float)$f['dev_valor'], 2),
        'desc' => 'adiantamento de ' . finBrl((float)$f['valor']) . ' · ' . finDataBR((string)$f['de']) . ((string)$f['ate'] !== (string)$f['de'] ? ' a ' . finDataBR((string)$f['ate']) : '')]); }
  }
  /* e o retornado do adiantamento de cada festa (o que a equipe devolveu do valor dado para balão e outras despesas), no dia da festa */
  if (fxTemTabela('fin_festas')) {
    $q = $db->prepare("SELECT ff.festa_id, ff.adiant, ff.retornado, fe.data, fe.tema, fe.unidade_id u, c.nome aniv FROM fin_festas ff JOIN festas fe ON fe.id = ff.festa_id LEFT JOIN criancas c ON c.id = fe.crianca_id
      WHERE ff.retornado > 0.004 AND fe.data >= ? AND fe.data <= ? AND COALESCE(fe.origem, '') != 'cancelada'" . ($uni !== null ? ' AND fe.unidade_id = ' . $uni : '') . ' ORDER BY fe.data, fe.id');
    $q->execute([$de, $ate]);
    foreach ($q->fetchAll() as $f) { $tema = trim((string)($f['tema'] ?? ''));
      $add(['ref' => 'r:' . (int)$f['festa_id'], 'origem' => 'festa_adiant', 'tipo' => 'dev', 'dia' => substr((string)$f['data'], 0, 10), 'u' => $f['u'] === null ? null : (int)$f['u'],
        'item' => 'Devolução do adiantamento da festa · festa de ' . finDataBR((string)$f['data']) . ($tema !== '' ? ' · ' . $tema : ''), 'cli' => trim((string)($f['aniv'] ?? '')),
        'ent' => round((float)$f['retornado'], 2), 'desc' => 'adiantamento da festa de ' . finBrl((float)($f['adiant'] ?? 0))]); }
  }
  /* 5.00: as festas que vieram da planilha das festas (3.37: estão no calendário, sem venda no sistema, então não tinham pagamento aqui):
     o valor bruto da festa (com o adicional) no dia da venda escrito na planilha (sem ele, no dia da festa), na unidade da festa */
  if (fxTemTabela('fin_festas_imp')) {
    $q = $db->prepare("SELECT fe.id, fe.data, fe.tema, fe.unidade_id u, c.nome aniv, i.venda, i.vendedora, i.valor_festa, i.bruto, i.adic_bruto, i.forma FROM fin_festas_imp i JOIN festas fe ON fe.id = i.festa_id
      LEFT JOIN criancas c ON c.id = fe.crianca_id WHERE i.sistema = 0 AND COALESCE(fe.origem, '') != 'cancelada' AND NOT EXISTS (SELECT 1 FROM vendas v WHERE v.festa_id = fe.id)
      AND ((i.venda != '' AND i.venda >= ? AND i.venda <= ?) OR (i.venda = '' AND fe.data >= ? AND fe.data <= ?))" . ($uni !== null ? ' AND fe.unidade_id = ' . $uni : '') . ' ORDER BY fe.data, fe.id');
    $q->execute([$de, $ate, $de, $ate]);
    foreach ($q->fetchAll() as $f) { $v = round((float)($f['bruto'] ?? $f['valor_festa'] ?? 0) + (float)($f['adic_bruto'] ?? 0), 2); if ($v <= 0.004) continue;
      $tema = trim((string)($f['tema'] ?? '')); $vend = trim((string)($f['vendedora'] ?? ''));
      $add(['ref' => 'f:' . (int)$f['id'], 'origem' => 'planilha', 'tipo' => 'festa', 'dia' => (string)$f['venda'] !== '' ? (string)$f['venda'] : substr((string)$f['data'], 0, 10), 'u' => $f['u'] === null ? null : (int)$f['u'],
        'item' => 'FESTA · festa de ' . finDataBR((string)$f['data']) . ($tema !== '' ? ' · ' . $tema : ''), 'cli' => trim((string)($f['aniv'] ?? '')), 'forma' => fxFormaTxt((string)$f['forma']), 'ent' => $v,
        'desc' => trim(((float)($f['adic_bruto'] ?? 0) > 0.004 ? 'com o adicional de ' . finBrl((float)$f['adic_bruto']) : '') . ($vend !== '' ? ' · vendida por ' . $vend : ''), ' ·')]); }
  }
  /* as despesas dos eventos lançadas no app da Duda (sem loja: só aparecem com todas as unidades) */
  if ($uni === null && fxTemTabela('duda_ev_desp')) {
    $q = $db->prepare('SELECT * FROM duda_ev_desp WHERE removido_em IS NULL AND criado_em >= ? AND criado_em < ? ORDER BY id'); $q->execute([$ini, $fim]);
    foreach ($q->fetchAll() as $x) { $t = (string)$x['ev_t'] === 'ext' ? 'ext' : 'prop';
      $add(['ref' => 'd:' . (int)$x['id'], 'origem' => 'duda', 'tipo' => $t, 'dia' => substr((string)$x['criado_em'], 0, 10), 'ev' => (string)$x['ev_nome'], 'item' => 'Despesa (app da Duda) · ' . (string)$x['ev_nome'],
        'desc' => (string)$x['descricao'], 'sai' => round((float)$x['valor'], 2)]); }
  }
  /* o conferido no banco */
  $C = []; $refs = array_column($L, 'ref');
  foreach (array_chunk($refs, 400) as $ch) { $q = $db->prepare('SELECT * FROM fin_fluxo_conf WHERE conf = 1 AND ref IN (' . implode(',', array_fill(0, count($ch), '?')) . ')'); $q->execute($ch); foreach ($q->fetchAll() as $c) $C[(string)$c['ref']] = $c; }
  foreach ($L as &$x) { $c = $C[$x['ref']] ?? null; $x['conf'] = (bool)$c; $x['conf_por'] = $c ? (string)$c['por'] : ''; $x['conf_em'] = $c ? (string)$c['em'] : ''; } unset($x);
  usort($L, fn($a, $b) => [$a['dia'], $a['h'] === '' ? '99' : $a['h'], $a['ref']] <=> [$b['dia'], $b['h'] === '' ? '99' : $b['h'], $b['ref']]);

  /* as somas: o mês, cada tipo, cada forma (o que entrou, para bater com o banco) e cada evento (entradas, saídas e o resultado) */
  $T = ['ent' => 0.0, 'sai' => 0.0, 'n' => count($L), 'conf' => 0, 'confV' => 0.0, 'faltaV' => 0.0, 'liq' => 0.0, 'liqBruto' => 0.0, 'liqN' => 0];
  $TP = []; foreach (FX_TIPOS as $k => $n) $TP[$k] = ['t' => $k, 'nome' => $n, 'ent' => 0.0, 'sai' => 0.0, 'n' => 0, 'faltaV' => 0.0];
  $FO = []; $EV = [];
  foreach ($L as $x) { $v = $x['ent'] + $x['sai'];
    $T['ent'] += $x['ent']; $T['sai'] += $x['sai']; if ($x['conf']) { $T['conf']++; $T['confV'] += $v; } else $T['faltaV'] += $v;
    if ($x['liq'] !== null) { $T['liq'] += $x['liq']; $T['liqBruto'] += $x['ent']; $T['liqN']++; }   /* 5.02 */
    $p = &$TP[$x['tipo']]; $p['ent'] += $x['ent']; $p['sai'] += $x['sai']; $p['n']++; if (!$x['conf']) $p['faltaV'] += $v; unset($p);
    if ($x['ent'] > 0.004 && $x['forma'] !== '') { $f = $x['forma']; if (!isset($FO[$f])) $FO[$f] = ['f' => $f, 'nome' => FX_FORMAS[$f] ?? $f, 'ent' => 0.0, 'conf' => 0.0, 'n' => 0]; $FO[$f]['ent'] += $x['ent']; $FO[$f]['n']++; if ($x['conf']) $FO[$f]['conf'] += $x['ent']; }
    if (!in_array($x['tipo'], ['festa', 'bolo', 'dev'], true) && $x['ev'] !== '') { $et = $x['tipo'] === 'ext' ? 'ext' : 'prop'; $k = $et . '|' . evNorm($x['ev']);
      if (!isset($EV[$k])) $EV[$k] = ['k' => $k, 't' => $et, 'nome' => mb_strtoupper($x['ev']), 'ent' => 0.0, 'sai' => 0.0, 'extras' => 0.0, 'n' => 0];
      $EV[$k]['ent'] += $x['ent']; $EV[$k]['sai'] += $x['sai']; if ($x['origem'] === 'extra') $EV[$k]['extras'] += $x['sai']; $EV[$k]['n']++; }
  }
  $r2 = fn(array $a, array $ks) => array_merge($a, array_map(fn($k) => round($a[$k], 2), array_combine($ks, $ks)));
  $T = $r2($T, ['ent', 'sai', 'confV', 'faltaV', 'liq', 'liqBruto']); $T['saldo'] = round($T['ent'] - $T['sai'], 2);
  $TP = array_values(array_map(fn($p) => $r2($p, ['ent', 'sai', 'faltaV']), $TP));
  $FO = array_values(array_map(fn($f) => $r2($f, ['ent', 'conf']), $FO)); usort($FO, fn($a, $b) => $b['ent'] <=> $a['ent']);
  $EV = array_values(array_map(function ($e) use ($r2) { $e = $r2($e, ['ent', 'sai', 'extras']); $e['res'] = round($e['ent'] - $e['sai'], 2); return $e; }, $EV));
  usort($EV, fn($a, $b) => [$a['t'], $a['nome']] <=> [$b['t'], $b['nome']]);
  return ['mes' => $mes, 'u' => $uni, 'linhas' => $L, 'total' => $T, 'tipos' => $TP, 'formas' => $FO, 'eventos' => $EV, 'nomesEv' => fxEventosConhecidos(), 'formasNomes' => FX_FORMAS];
}

/* os nomes de evento já usados ('prop:NOME' / 'ext:NOME'): os lançados aqui, os convites e as vendas de evento do último ano */
function fxEventosConhecidos(): array {
  fxPreparar(); $db = db(); $E = [];
  foreach ($db->query("SELECT ev_t, evento FROM fin_eventos_mov WHERE removido_em IS NULL AND evento != '' ORDER BY id DESC LIMIT 300")->fetchAll() as $m) $E[fxMovTipo($m['ev_t']) . ':' . mb_strtoupper((string)$m['evento'])] = 1;
  if (fxTemTabela('convites')) foreach ($db->query("SELECT nome FROM convites WHERE ativo = 1 ORDER BY id DESC LIMIT 60")->fetchAll() as $c) if (trim((string)$c['nome']) !== '') $E['prop:' . mb_strtoupper(trim((string)$c['nome']))] = 1;
  $q = $db->prepare("SELECT DISTINCT servico s, upper(trim(itens)) n FROM vendas WHERE servico IN (?, ?) AND trim(itens) != '' AND quando >= ? LIMIT 200");
  $q->execute([SERV_EV_PROP, SERV_EV_EXT, date('Y-m-d', strtotime('-1 year', agoraTs())) . ' 00:00:00']);
  foreach ($q->fetchAll() as $v) $E[(eventoDoServico((string)$v['s']) === 'ext' ? 'ext' : 'prop') . ':' . mb_strtoupper((string)$v['n'])] = 1;
  return array_slice(array_keys($E), 0, 200);
}

/* conferido no banco: uma linha ou várias (o dia todo); desmarcar também fica no histórico */
function fxConferir(array $in, array $eu): array {
  fxPreparar(); $db = db(); $conf = !empty($in['conf']) ? 1 : 0; $refs = array_values(array_unique(array_map('strval', (array)($in['refs'] ?? []))));
  if (!$refs) falha('Escolha o que conferir.'); if (count($refs) > 500) falha('No máximo 500 de uma vez.');
  foreach ($refs as $r) if (!preg_match('/^(p|m|x|d|a|r|f):\d+$|^e:\d+:[pd]$/', $r)) falha('Linha inválida.');
  $db->beginTransaction();
  try {
    $get = $db->prepare('SELECT conf FROM fin_fluxo_conf WHERE ref = ?');
    $set = $db->prepare('INSERT INTO fin_fluxo_conf (ref, conf, por, em) VALUES (?, ?, ?, ?) ON CONFLICT(ref) DO UPDATE SET conf = excluded.conf, por = excluded.por, em = excluded.em');
    foreach ($refs as $r) { $get->execute([$r]); $a = (int)($get->fetchColumn() ?: 0); if ($a === $conf) continue; $set->execute([$r, $conf, (string)$eu['nome'], agora()]); fxHist($r, 'conf', $a, $conf, $eu); }
    $db->commit();
  } catch (Throwable $e) { $db->rollBack(); throw $e; }
  return fxListar(['mes' => $in['mes'] ?? date('Y-m', agoraTs()), 'u' => $in['u'] ?? 'todas']);
}

/* a entrada ou a saída de um evento, lançada à mão */
function fxMovSalvar(array $in, array $eu): array {
  fxPreparar(); $db = db(); $id = (int)($in['id'] ?? 0);
  $t = fxMovTipo($in['ev_t'] ?? ''); $ev = maiusculo(mb_substr(trim((string)($in['evento'] ?? '')), 0, 80));
  $tipo = ($in['tipo'] ?? '') === 'saida' ? 'saida' : 'entrada';
  if ($tipo === 'saida' && !in_array($t, ['prop', 'ext'], true)) falha('A saída é só dos eventos (proprietário ou externo).');
  if ($ev === '') falha(['festa' => 'Escreva de quem é a festa (o aniversariante ou o responsável).', 'bolo' => 'Escreva o nome do cliente do bolo.', 'dev' => 'Escreva quem devolveu o adiantamento.'][$t] ?? 'Escreva o nome do evento.');
  $dia = (string)($in['dia'] ?? ''); if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dia, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) falha('Escolha o dia.');
  $v = cxValor($in['valor'] ?? null); if ($v === null || $v <= 0) falha('Escreva o valor (ex.: 350,00).');
  $forma = (string)($in['forma'] ?? ''); if ($forma !== '' && !isset(FX_FORMAS[$forma])) falha('Escolha a forma.');
  $u = fzUni($in['u'] ?? null); $desc = mb_substr(trim((string)preg_replace('/\s+/u', ' ', (string)($in['descricao'] ?? ''))), 0, 200);
  if ($t === 'festa' && $u === null) falha('Escolha a loja da festa (ela entra no Play dessa loja, no app da Duda).');
  $liq = null; if ($tipo === 'entrada' && trim((string)($in['liquido'] ?? '')) !== '') { $liq = cxValor($in['liquido']); if ($liq === null || $liq < 0) falha('Confira o valor líquido (ex.: 330,00).'); if ($liq > $v + 0.004) falha('O líquido (o que caiu no banco) não pode passar do valor.'); $liq = round($liq, 2); }
  $novo = ['ev_t' => $t, 'evento' => $ev, 'tipo' => $tipo, 'dia' => $dia, 'unidade_id' => $u, 'valor' => round($v, 2), 'forma' => $forma, 'descricao' => $desc, 'liquido' => $liq];
  if ($id) {
    $q = $db->prepare('SELECT * FROM fin_eventos_mov WHERE id = ? AND removido_em IS NULL'); $q->execute([$id]); $a = $q->fetch(); if (!$a) falha('Este lançamento não está mais aqui.', 404);
    foreach ($novo as $k => $x) if ((string)($a[$k] ?? '') !== (string)($x ?? '') && !(($k === 'valor' || $k === 'liquido') && $a[$k] !== null && $x !== null && abs((float)$a[$k] - (float)$x) < 0.005)) fxHist('m:' . $id, $k, $a[$k], $x, $eu);
    $db->prepare('UPDATE fin_eventos_mov SET ev_t = ?, evento = ?, tipo = ?, dia = ?, unidade_id = ?, valor = ?, forma = ?, descricao = ?, liquido = ?, alterado_por = ?, alterado_em = ? WHERE id = ?')
      ->execute(array_merge(array_values($novo), [(string)$eu['nome'], agora(), $id]));
  } else {
    $db->prepare('INSERT INTO fin_eventos_mov (ev_t, evento, tipo, dia, unidade_id, valor, forma, descricao, liquido, por, em) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute(array_merge(array_values($novo), [(string)$eu['nome'], agora()]));
    $id = (int)$db->lastInsertId(); fxHist('m:' . $id, 'lancado', null, $tipo . ' ' . number_format($v, 2, ',', '.'), $eu);
  }
  return fxListar(['mes' => $in['mes'] ?? substr($dia, 0, 7), 'u' => $in['u_filtro'] ?? 'todas']) + ['salvo' => $id];
}
function fxMovTirar(array $in, array $eu): array {
  fxPreparar(); $db = db(); $id = (int)($in['id'] ?? 0);
  $q = $db->prepare('SELECT * FROM fin_eventos_mov WHERE id = ? AND removido_em IS NULL'); $q->execute([$id]); if (!$q->fetch()) falha('Este lançamento não está mais aqui.', 404);
  $db->prepare('UPDATE fin_eventos_mov SET removido_em = ?, removido_por = ? WHERE id = ?')->execute([agora(), (string)$eu['nome'], $id]); fxHist('m:' . $id, 'tirado', null, 1, $eu);
  return fxListar(['mes' => $in['mes'] ?? date('Y-m', agoraTs()), 'u' => $in['u_filtro'] ?? 'todas']);
}

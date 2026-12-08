<?php
/* =====================================================================
   Play Space Finanças 2.3 (Play Space 1.62): as Festas, com o lucro real de cada uma
   Pedido do dono: "embaixo do caixa, um Festas: do sistema, a data, quem fez a venda, o valor bruto da festa, a data da festa, a forma de
   pagamento e em quantas vezes foi. E os campos que eu lanço à mão (as meninas não lançam): buffet (varia com a quantidade de crianças),
   salgados e papelaria; o adiantamento da festa (R$ 500, para balão e outras despesas) e o valor retornado (nem sempre gastam tudo).
   No fim, o lucro real. Tudo para digitar, tipo um Excel, mas com a cara do sistema."
   - Do sistema (só leitura): a festa (festas), as vendas ligadas a ela (a festa, o upgrade, o adicional: vendas.festa_id), os pagamentos
     dessas vendas por forma, em quantas vezes no crédito (vendas.parcelas, escolhido na venda da festa) e as crianças que entraram nela.
   - À mão (fin_festas, uma linha por festa; cada mudança em fin_festas_hist): buffet, salgados, papelaria, adiantamento, retornado, as
     vezes (quando a venda não disse) e uma observação.
   - Lucro real = valor bruto − buffet − salgados − papelaria − (adiantamento − retornado).
   ===================================================================== */
const FS_CAMPOS_RS = ['buffet', 'salgados', 'papelaria', 'adiant', 'retornado'];
const FS_SERV_FESTA = ['FESTA DE SEMANA', 'FESTA DE FINAL DE SEMANA'];

function fsPreparar(): void {
  static $ok = false; if ($ok) return; $ok = true;
  $db = db();
  $db->exec("CREATE TABLE IF NOT EXISTS fin_festas (festa_id INTEGER PRIMARY KEY, buffet REAL, salgados REAL, papelaria REAL, adiant REAL, retornado REAL,
    parcelas INTEGER, obs TEXT NOT NULL DEFAULT '', por TEXT NOT NULL DEFAULT '', em TEXT NOT NULL DEFAULT '')");
  $db->exec("CREATE TABLE IF NOT EXISTS fin_festas_hist (id INTEGER PRIMARY KEY, festa_id INTEGER NOT NULL, campo TEXT NOT NULL, antes TEXT, depois TEXT,
    por TEXT NOT NULL DEFAULT '', em TEXT NOT NULL DEFAULT '')");
  /* 3.37: o que veio da planilha de festas, uma linha por festa (chave = a linha da planilha, para reimportar sem duplicar; sistema = 1: a
     festa já estava no sistema, a planilha só trouxe os custos) e os extras de festa (as abas "Extra" da planilha) */
  $db->exec("CREATE TABLE IF NOT EXISTS fin_festas_imp (festa_id INTEGER PRIMARY KEY, chave TEXT NOT NULL UNIQUE, aba TEXT NOT NULL DEFAULT '', linha INTEGER, venda TEXT NOT NULL DEFAULT '',
    vendedora TEXT NOT NULL DEFAULT '', valor_festa REAL, bruto REAL, liquido REAL, adic_bruto REAL, adic_liq REAL, forma TEXT NOT NULL DEFAULT '', bibidi TEXT NOT NULL DEFAULT '',
    adiant_em TEXT NOT NULL DEFAULT '', devol_em TEXT NOT NULL DEFAULT '', sistema INTEGER NOT NULL DEFAULT 0, por TEXT NOT NULL DEFAULT '', em TEXT NOT NULL DEFAULT '')");
  $db->exec("CREATE TABLE IF NOT EXISTS fin_festas_extra (id INTEGER PRIMARY KEY, chave TEXT NOT NULL UNIQUE, uni INTEGER, data TEXT NOT NULL, ref TEXT NOT NULL DEFAULT '',
    valor REAL NOT NULL DEFAULT 0, devolucao REAL NOT NULL DEFAULT 0, reposicao REAL NOT NULL DEFAULT 0, data2 TEXT NOT NULL DEFAULT '', por TEXT NOT NULL DEFAULT '', em TEXT NOT NULL DEFAULT '')");
  /* 3.37: o upgrade da festa da planilha: a data (a planilha não tem) e o valor lançado aqui (quando a planilha não tem ou está errado) */
  $cs = array_column($db->query('PRAGMA table_info(fin_festas)')->fetchAll(), 'name');
  try { if (!in_array('up_valor', $cs, true)) $db->exec('ALTER TABLE fin_festas ADD COLUMN up_valor REAL'); } catch (Throwable $e) { }
  try { if (!in_array('up_em', $cs, true)) $db->exec("ALTER TABLE fin_festas ADD COLUMN up_em TEXT NOT NULL DEFAULT ''"); } catch (Throwable $e) { }
}
function fsMes($m): string {
  $m = (string)$m; if (!preg_match('/^(\d{4})-(\d{2})$/', $m, $x) || (int)$x[2] < 1 || (int)$x[2] > 12) falha('Escolha o mês.');
  return $m;
}
function fsIn(array $ids): string { return implode(',', array_map('intval', $ids)) ?: '0'; }
/* a conta da festa: o que foi gasto do adiantamento e o lucro real */
function fsConta(array $x): array {
  $n = fn($k) => (float)($x[$k] ?? 0);
  $gasto = round($n('adiant') - $n('retornado'), 2);
  $custos = round($n('buffet') + $n('salgados') + $n('papelaria') + $gasto, 2);
  $base = array_key_exists('liquido', $x) && $x['liquido'] !== null ? (float)$x['liquido'] : $n('bruto');   /* 3.37: a festa da planilha: o lucro sobre o recebido (o líquido), como na planilha */
  return ['gasto' => $gasto, 'custos' => $custos, 'lucro' => round($base - $custos, 2)];
}

/* as festas do mês (pela data da festa), com o que vem do sistema e o que foi lançado à mão */
function fsListar(array $in): array {
  fsPreparar(); $db = db();
  $mes = fsMes($in['mes'] ?? date('Y-m', agoraTs())); $de = $mes . '-01'; $ate = date('Y-m-t', strtotime($de . ' 12:00:00'));
  $F = $db->prepare("SELECT f.*, c.nome aniv FROM festas f LEFT JOIN criancas c ON c.id = f.crianca_id WHERE f.data >= ? AND f.data <= ? AND COALESCE(f.origem, '') != 'cancelada' ORDER BY f.data, f.hora, f.id");
  $F->execute([$de, $ate]); $festas = $F->fetchAll();
  $ids = array_map(fn($f) => (int)$f['id'], $festas); $in_ = fsIn($ids);
  $temParc = in_array('parcelas', array_column($db->query('PRAGMA table_info(vendas)')->fetchAll(), 'name'), true);
  $nomes = []; foreach ($db->query('SELECT id, nome FROM usuarios')->fetchAll() as $u) $nomes[(int)$u['id']] = (string)$u['nome'];
  $V = []; foreach ($db->query('SELECT id, festa_id, quando, por, valor, servico, festa_n, qtd, itens' . ($temParc ? ', parcelas' : ', 0 parcelas') . ' FROM vendas WHERE festa_id IN (' . $in_ . ') ORDER BY id')->fetchAll() as $v) $V[(int)$v['festa_id']][] = $v;
  $P = []; foreach ($db->query('SELECT v.festa_id fid, p.forma f, SUM(p.valor) t FROM pagamentos p JOIN vendas v ON v.id = p.venda_id WHERE v.festa_id IN (' . $in_ . ') GROUP BY fid, f')->fetchAll() as $p)
    if ((float)$p['t'] > 0.004) $P[(int)$p['fid']][(string)$p['f']] = round((float)$p['t'], 2);
  $E = []; foreach ($db->query("SELECT festa_id, SUM(papel = 'convidado') c, SUM(papel != 'convidado') a FROM festa_presencas WHERE festa_id IN (" . $in_ . ') GROUP BY festa_id')->fetchAll() as $e) $E[(int)$e['festa_id']] = ['c' => (int)$e['c'], 'a' => (int)$e['a']];
  $M = []; foreach ($db->query('SELECT * FROM fin_festas WHERE festa_id IN (' . $in_ . ')')->fetchAll() as $m) $M[(int)$m['festa_id']] = $m;
  $I = []; foreach ($db->query('SELECT * FROM fin_festas_imp WHERE festa_id IN (' . $in_ . ')')->fetchAll() as $x) $I[(int)$x['festa_id']] = $x;   /* 3.37: o que veio da planilha */
  $uni = isset($in['u']) && $in['u'] !== '' && $in['u'] !== 'todas' ? (int)$in['u'] : null;
  $L = []; $T = ['n' => 0, 'bruto' => 0.0, 'buffet' => 0.0, 'salgados' => 0.0, 'papelaria' => 0.0, 'adiant' => 0.0, 'retornado' => 0.0, 'gasto' => 0.0, 'custos' => 0.0, 'lucro' => 0.0, 'faltam' => 0, 'upgrades' => 0.0, 'upN' => 0];
  foreach ($festas as $f) {
    $id = (int)$f['id']; $vs = $V[$id] ?? []; $m = $M[$id] ?? null; $imp = $I[$id] ?? null; $daPlan = $imp && !$vs;
    if (!$vs && !$m && !$imp) continue;   /* festa sem venda (cancelada) e sem nada lançado: não entra */
    if ($uni !== null && (int)($f['unidade_id'] ?? 0) !== $uni) continue;
    $principal = null; foreach ($vs as $v) if (in_array((string)$v['servico'], FS_SERV_FESTA, true)) { $principal = $v; break; }
    if (!$principal && $vs) $principal = $vs[0];
    $contrat = 0; $extra = 0; $parc = 0; $bruto = 0.0; $vendedoras = [];
    foreach ($vs as $v) { if ((int)$v['festa_n'] > 0) $contrat = (int)$v['festa_n']; if ((string)$v['servico'] === 'ADICIONAL DE FESTA') $extra += (int)$v['qtd'];
      $parc = max($parc, (int)$v['parcelas']); $bruto = round($bruto + (float)$v['valor'], 2); }
    $pago = round(array_sum($P[$id] ?? []), 2);
    $formas = []; foreach ((array)($P[$id] ?? []) as $fm => $val) $formas[] = ['f' => $fm, 'nome' => FORMAS_PAGAMENTO[$fm] ?? $fm, 'v' => $val];
    $man = []; foreach (FS_CAMPOS_RS as $k) $man[$k] = $m && $m[$k] !== null ? round((float)$m[$k], 2) : null;
    $linha = ['id' => $id, 'data' => (string)$f['data'], 'hora' => (string)$f['hora'], 'tema' => (string)$f['tema'], 'dia' => (string)$f['dia'], 'u' => (int)($f['unidade_id'] ?? 0), 'lead' => (string)($f['lead'] ?? ''),   /* 3.91: de onde veio o cliente */
      'aniv' => (string)($f['aniv'] ?? ''), 'venda' => $principal ? substr((string)$principal['quando'], 0, 10) : '', 'vendaHora' => $principal ? substr((string)$principal['quando'], 11, 5) : '',
      'vendedora' => $principal ? ($nomes[(int)$principal['por']] ?? 'Sem nome') : '', 'cancelada' => !$vs && !$daPlan,
      'contratadas' => $contrat, 'extra' => $extra, 'vieram' => $E[$id]['c'] ?? 0, 'bruto' => $bruto, 'pago' => $pago, 'formas' => $formas,
      'parcSis' => $parc, 'parcelas' => $m && $m['parcelas'] !== null ? (int)$m['parcelas'] : null, 'obs' => $m ? (string)$m['obs'] : '',
      'por' => $m ? (string)$m['por'] : '', 'em' => $m ? (string)$m['em'] : ''] + $man;
    /* 3.37: a festa da planilha: o valor da festa (+ o adicional), quem vendeu, quando e como pagou, e o recebido (o líquido), como na planilha */
    $mu = $m && isset($m['up_valor']) ? round((float)$m['up_valor'], 2) : null;   /* o upgrade lançado aqui (na festa da planilha), por cima do "Adicional" da planilha */
    if ($daPlan) { $vf = $imp['valor_festa'] !== null ? (float)$imp['valor_festa'] : (float)($imp['bruto'] ?? 0); $ab = $mu !== null ? $mu : (float)($imp['adic_bruto'] ?? 0);
      $al = $mu === null ? null : ($imp['adic_bruto'] !== null && $imp['adic_liq'] !== null && abs($mu - (float)$imp['adic_bruto']) < 0.005 ? (float)$imp['adic_liq'] : $mu);
      $liq = $mu !== null ? ($imp['liquido'] === null ? null : round((float)$imp['liquido'] + $al, 2)) : ($imp['liquido'] === null && $imp['adic_liq'] === null ? null : round((float)($imp['liquido'] ?? 0) + (float)($imp['adic_liq'] ?? 0), 2));
      $linha = array_merge($linha, ['venda' => (string)$imp['venda'], 'vendedora' => (string)$imp['vendedora'], 'bruto' => round($vf + $ab, 2), 'pago' => round($vf + $ab, 2), 'liquido' => $liq,
        'adicional' => round($ab, 2), 'cobrado' => $imp['bruto'] === null ? null : round((float)$imp['bruto'], 2), 'formaTxt' => (string)$imp['forma'], 'bibidi' => (string)$imp['bibidi'], 'imp' => true]); }
    elseif ($imp) $linha['impCustos'] = true;   /* a festa vendida aqui: a planilha trouxe só os custos */
    /* 3.37 (o dono: "no relatório tem que ter uma opção upgrades e a data do upgrade"): os upgrades da festa. Da festa vendida aqui: o upgrade
       e o adicional vendidos no sistema, com a data da venda. Da festa da planilha: o "Adicional" da planilha (ou o valor lançado aqui), com
       a data que o gestor lança nas Finanças → Festas (a planilha não tem a data) */
    $ups = []; foreach ($vs as $v) if (in_array((string)$v['servico'], ['UPGRADE DE FESTA', 'ADICIONAL DE FESTA'], true))
      $ups[] = ['tipo' => (string)$v['servico'] === 'UPGRADE DE FESTA' ? 'Upgrade' : 'Adicional', 'v' => round((float)$v['valor'], 2), 'em' => substr((string)$v['quando'], 0, 10),
        'txt' => mb_substr(trim(explode(' · ', (string)($v['itens'] ?? ''))[0]), 0, 60), 'por' => $nomes[(int)$v['por']] ?? '', 'de' => 'sistema'];
    if ($daPlan && (float)$linha['adicional'] > 0.004) $ups[] = ['tipo' => 'Upgrade', 'v' => (float)$linha['adicional'], 'em' => (string)($m['up_em'] ?? ''),
      'txt' => $mu !== null ? 'lançado nas Finanças' : 'da planilha', 'por' => (string)$imp['vendedora'], 'de' => 'planilha'];
    $linha['ups'] = $ups; $linha['upgrades'] = round(array_sum(array_column($ups, 'v')), 2); $linha['upValor'] = $mu; $linha['upEm'] = (string)($m['up_em'] ?? '');
    $linha += fsConta($linha);
    $linha['falta'] = $man['buffet'] === null && $man['salgados'] === null && $man['papelaria'] === null;
    $L[] = $linha; $T['n']++; if ($linha['falta']) $T['faltam']++; $T['upgrades'] = round($T['upgrades'] + $linha['upgrades'], 2); $T['upN'] += count($linha['ups']);
    foreach (['bruto', 'gasto', 'custos', 'lucro'] as $k) $T[$k] = round($T[$k] + $linha[$k], 2);
    foreach (FS_CAMPOS_RS as $k) $T[$k] = round($T[$k] + (float)($man[$k] ?? 0), 2);
  }
  return ['mes' => $mes, 'festas' => $L, 'total' => $T, 'nomes' => unidades(), 'extras' => fsExtrasDoMes($mes, $uni)];   /* 3.37: os extras de festa do mês */
}

/* lança (ou tira) um campo à mão de uma festa */
function fsSalvar(array $in, array $eu): array {
  fsPreparar(); $db = db();
  $id = (int)($in['id'] ?? 0); $campo = (string)($in['campo'] ?? '');
  $q = $db->prepare('SELECT id FROM festas WHERE id = ?'); $q->execute([$id]); if (!$q->fetchColumn()) falha('Festa não encontrada.', 404);
  if (!in_array($campo, array_merge(FS_CAMPOS_RS, ['parcelas', 'obs', 'up_valor', 'up_em']), true)) falha('Campo desconhecido.');
  if ($campo === 'up_valor' || $campo === 'up_em') { $q = $db->prepare('SELECT origem FROM festas WHERE id = ?'); $q->execute([$id]);   /* 3.37: só na festa da planilha (a do sistema tem a data da venda) */
    if ((string)$q->fetchColumn() !== 'planilha') falha('O upgrade desta festa vem do sistema, com a data da venda.'); }
  $q = $db->prepare('SELECT * FROM fin_festas WHERE festa_id = ?'); $q->execute([$id]); $m = $q->fetch() ?: null;
  if ($campo === 'obs') $v = mb_substr(trim((string)preg_replace('/\s+/u', ' ', (string)($in['valor'] ?? ''))), 0, 300);
  elseif ($campo === 'up_em') { $v = trim((string)($in['valor'] ?? ''));
    if ($v !== '' && !(preg_match('/^(20\d\d)-(\d\d)-(\d\d)$/', $v, $x) && checkdate((int)$x[2], (int)$x[3], (int)$x[1]))) falha('A data do upgrade não está certa.'); }
  elseif ($campo === 'parcelas') { $t = trim((string)($in['valor'] ?? '')); $v = $t === '' ? null : (int)preg_replace('/\D/', '', $t); if ($v !== null && ($v < 1 || $v > 12)) falha('As vezes vão de 1 a 12.'); }
  else $v = cxValor($in['valor'] ?? null);
  /* o retornado nunca passa do adiantamento (o que voltou do que foi dado) */
  $ad = $campo === 'adiant' ? $v : ($m ? $m['adiant'] : null); $re = $campo === 'retornado' ? $v : ($m ? $m['retornado'] : null);
  if ($re !== null && (float)$re > (float)($ad ?? 0) + 0.004) falha('O valor retornado (' . finBrl($re) . ') passa do adiantamento (' . finBrl((float)($ad ?? 0)) . '). Confira os dois.');
  $antes = $m ? $m[$campo] : null;
  $mudou = $campo === 'obs' || $campo === 'up_em' ? (string)($antes ?? '') !== $v : (($antes === null) !== ($v === null) || ($v !== null && abs((float)$antes - (float)$v) > 0.004));
  if ($mudou) {
    $quem = (string)$eu['nome']; $em = agora();
    if (!$m) $db->prepare('INSERT INTO fin_festas (festa_id) VALUES (?)')->execute([$id]);
    $db->prepare("UPDATE fin_festas SET $campo = ?, por = ?, em = ? WHERE festa_id = ?")->execute([$v, $quem, $em, $id]);
    $db->prepare('INSERT INTO fin_festas_hist (festa_id, campo, antes, depois, por, em) VALUES (?, ?, ?, ?, ?, ?)')->execute([$id, $campo, $antes === null ? null : (string)$antes, $v === null ? null : (string)$v, $quem, $em]);
  }
  $q = $db->prepare('SELECT substr(data, 1, 7) FROM festas WHERE id = ?'); $q->execute([$id]); $mes = (string)$q->fetchColumn();
  $R = fsListar(['mes' => $mes]); $R['festa'] = null; foreach ($R['festas'] as $x) if ($x['id'] === $id) $R['festa'] = $x;
  return $R;
}

/* ---------- 3.37: a planilha das festas ----------
   O dono: "Eu vou te mandar uma planilha agora das festas, eu quero que você importe ela com as datas, já destrinche, já coloque no
   financeiro" · "Aí você já lança elas no calendário, já deixa ela como festa lá, aparecer no sistema". A tela (festas.js) lê o .xlsx e manda
   cada festa já separada: a unidade (pela aba: "Anália Festa", "Morumbi Festa"), a data da venda, quem vendeu, o valor da festa, a data da
   festa, a forma de pagamento, o valor bruto e o líquido, o adicional (bruto e líquido), buffet doces, buffet salgados, papelaria, o
   adiantamento e a devolução (com as datas). Cada festa entra no calendário (festas.origem = 'planilha', sem venda: o caixa não muda) e os
   custos entram na aba Festas. A festa que já estava no sistema (vendida aqui: a mesma unidade e o mesmo dia) não é criada de novo: a
   planilha só traz os custos que faltam. Importar de novo a mesma planilha não duplica (cada linha tem a sua chave); as linhas mudadas são
   atualizadas. As abas "Extra" (os extras de festa de cada semana) vão para fin_festas_extra. Com previa = 1, só conta (não grava nada). */
function fsImportar(array $in, array $eu): array {
  fsPreparar(); $db = db(); $previa = !empty($in['previa']); $quem = mb_substr('Planilha · ' . (string)($eu['nome'] ?? ''), 0, 80); $em = agora();
  $unis = []; foreach (unidades() as $u) if (!empty($u['ativo'])) $unis[(int)$u['id']] = (string)$u['nome'];
  $data = function ($v): string { $v = trim((string)$v); return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $x) && checkdate((int)$x[2], (int)$x[3], (int)$x[1]) ? $v : ''; };
  $num = fn($v) => $v === null || $v === '' || !is_numeric($v) ? null : round((float)$v, 2);
  $txt = fn($v, int $n = 80) => mb_substr(trim((string)preg_replace('/\s+/u', ' ', (string)($v ?? ''))), 0, $n);
  $F = array_values((array)($in['festas'] ?? [])); $X = array_values((array)($in['extras'] ?? []));
  if (count($F) > 3000 || count($X) > 500) falha('A planilha tem linhas demais para uma vez só.');
  $R = ['novas' => 0, 'atualizadas' => 0, 'sistema' => 0, 'canceladas' => 0, 'ignoradas' => 0, 'extras_novos' => 0, 'extras_atual' => 0, 'erros' => [], 'previa' => $previa];
  $vistas = []; $usadas = [];
  if (!$previa) $db->exec('BEGIN IMMEDIATE');
  try {
    foreach ($F as $r) {
      if (!is_array($r)) { $R['ignoradas']++; continue; }
      $u = (int)($r['u'] ?? 0); $dia = $data($r['data'] ?? ''); $ven = $data($r['venda'] ?? ''); $lin = (int)($r['linha'] ?? 0);
      if ($dia === '') { $R['ignoradas']++; continue; }
      if (!isset($unis[$u])) { if (count($R['erros']) < 20) $R['erros'][] = 'Linha ' . $lin . ': a unidade não foi reconhecida'; continue; }
      $vf = $num($r['valor_festa'] ?? null); $vend = mb_strtoupper($txt($r['vendedora'] ?? '', 60));
      $base = $u . '|' . $dia . '|' . $ven . '|' . ($vf === null ? '' : number_format($vf, 2, '.', '')) . '|' . preg_replace('/[^\p{L}\p{N}]+/u', '', $vend);
      $vistas[$base] = ($vistas[$base] ?? 0) + 1; $chave = sha1($base . '#' . $vistas[$base]);
      $campos = ['aba' => $txt($r['aba'] ?? '', 40), 'linha' => $lin, 'venda' => $ven, 'vendedora' => $vend, 'valor_festa' => $vf, 'bruto' => $num($r['bruto'] ?? null), 'liquido' => $num($r['liquido'] ?? null),
        'adic_bruto' => $num($r['adic_bruto'] ?? null), 'adic_liq' => $num($r['adic_liq'] ?? null), 'forma' => $txt($r['forma'] ?? '', 60), 'bibidi' => $txt($r['bibidi'] ?? '', 30),
        'adiant_em' => $data($r['adiant_em'] ?? ''), 'devol_em' => $data($r['devol_em'] ?? ''), 'sistema' => 0];
      $custos = ['buffet' => $num($r['doces'] ?? null), 'salgados' => $num($r['salgados'] ?? null), 'papelaria' => $num($r['papelaria'] ?? null), 'adiant' => $num($r['adiant'] ?? null), 'retornado' => $num($r['devol'] ?? null)];
      $q = $db->prepare('SELECT i.festa_id, i.sistema, f.origem FROM fin_festas_imp i JOIN festas f ON f.id = i.festa_id WHERE i.chave = ?'); $q->execute([$chave]); $ja = $q->fetch(); $q->closeCursor();
      if ($ja) {
        if ((string)$ja['origem'] === 'cancelada') { $R['canceladas']++; continue; }
        $R['atualizadas']++; if (!$previa) fsImpGravar((int)$ja['festa_id'], $chave, ['sistema' => (int)$ja['sistema']] + $campos, $custos, !(int)$ja['sistema'], $quem, $em); continue; }
      /* a festa que já está no sistema (vendida aqui): a mesma unidade e o mesmo dia, e ainda sem planilha */
      $q = $db->prepare("SELECT f.id FROM festas f WHERE f.unidade_id = ? AND f.data = ? AND COALESCE(f.origem, '') = '' AND EXISTS (SELECT 1 FROM vendas v WHERE v.festa_id = f.id AND v.festa_n > 0)
        AND NOT EXISTS (SELECT 1 FROM fin_festas_imp i WHERE i.festa_id = f.id) ORDER BY f.id"); $q->execute([$u, $dia]); $sis = 0;
      foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $fid) if (!isset($usadas[(int)$fid])) { $sis = (int)$fid; break; }
      if ($sis) { $usadas[$sis] = 1; $R['sistema']++; if (!$previa) fsImpGravar($sis, $chave, ['sistema' => 1] + $campos, $custos, false, $quem, $em); continue; }
      $R['novas']++;
      if (!$previa) { $dw = (int)date('w', strtotime($dia . ' 12:00:00'));
        $db->prepare("INSERT INTO festas (crianca_id, unidade_id, data, hora, tema, dia, criado_em, por, mudou_em, origem) VALUES (0, ?, ?, '', '', ?, ?, NULL, ?, 'planilha')")->execute([$u, $dia, $dw === 0 || $dw === 6 ? 'fds' : 'semana', $em, $em]);
        fsImpGravar((int)$db->lastInsertId(), $chave, $campos, $custos, true, $quem, $em); }
    }
    foreach ($X as $r) {
      if (!is_array($r)) continue; $u = (int)($r['u'] ?? 0); $dia = $data($r['data'] ?? ''); $val = $num($r['valor'] ?? null);
      if ($dia === '' || !isset($unis[$u]) || $val === null) continue;
      $ref = $txt($r['ref'] ?? '', 120); $chave = sha1('x|' . $u . '|' . $dia . '|' . mb_strtoupper($ref) . '|' . number_format($val, 2, '.', ''));
      $q = $db->prepare('SELECT id FROM fin_festas_extra WHERE chave = ?'); $q->execute([$chave]); $id = (int)$q->fetchColumn(); $q->closeCursor();
      $vals = [$u, $dia, $ref, $val, $num($r['devolucao'] ?? null) ?? 0.0, $num($r['reposicao'] ?? null) ?? 0.0, $data($r['data2'] ?? ''), $quem, $em];
      if ($id) { $R['extras_atual']++; if (!$previa) $db->prepare('UPDATE fin_festas_extra SET uni = ?, data = ?, ref = ?, valor = ?, devolucao = ?, reposicao = ?, data2 = ?, por = ?, em = ? WHERE id = ?')->execute(array_merge($vals, [$id])); }
      else { $R['extras_novos']++; if (!$previa) $db->prepare('INSERT INTO fin_festas_extra (uni, data, ref, valor, devolucao, reposicao, data2, por, em, chave) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute(array_merge($vals, [$chave])); }
    }
    if (!$previa) $db->exec('COMMIT');
  } catch (Throwable $e) { if (!$previa) { try { $db->exec('ROLLBACK'); } catch (Throwable $e2) { } } throw $e; }
  return $R;
}
/* grava o que veio da planilha numa festa. $sobre = os custos da planilha valem por cima do que estava (a festa da planilha); senão (a festa
   vendida aqui), a planilha só preenche o que está vazio. Cada custo que muda fica no histórico (fin_festas_hist) */
function fsImpGravar(int $fid, string $chave, array $c, array $custos, bool $sobre, string $quem, string $em): void {
  $db = db();
  $db->prepare('INSERT INTO fin_festas_imp (festa_id, chave, aba, linha, venda, vendedora, valor_festa, bruto, liquido, adic_bruto, adic_liq, forma, bibidi, adiant_em, devol_em, sistema, por, em)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON CONFLICT(festa_id) DO UPDATE SET chave = excluded.chave, aba = excluded.aba, linha = excluded.linha, venda = excluded.venda,
    vendedora = excluded.vendedora, valor_festa = excluded.valor_festa, bruto = excluded.bruto, liquido = excluded.liquido, adic_bruto = excluded.adic_bruto, adic_liq = excluded.adic_liq,
    forma = excluded.forma, bibidi = excluded.bibidi, adiant_em = excluded.adiant_em, devol_em = excluded.devol_em, sistema = excluded.sistema, por = excluded.por, em = excluded.em')
    ->execute([$fid, $chave, $c['aba'], $c['linha'], $c['venda'], $c['vendedora'], $c['valor_festa'], $c['bruto'], $c['liquido'], $c['adic_bruto'], $c['adic_liq'], $c['forma'], $c['bibidi'], $c['adiant_em'], $c['devol_em'], (int)$c['sistema'], $quem, $em]);
  $q = $db->prepare('SELECT * FROM fin_festas WHERE festa_id = ?'); $q->execute([$fid]); $m = $q->fetch() ?: null; $q->closeCursor();
  if (!$m) { $db->prepare('INSERT INTO fin_festas (festa_id, por, em) VALUES (?, ?, ?)')->execute([$fid, $quem, $em]); $m = []; }
  foreach ($custos as $k => $v) {
    if ($v === null) continue; $antes = $m[$k] ?? null;
    if ($antes !== null && (!$sobre || abs((float)$antes - $v) < 0.005)) continue;
    $db->prepare("UPDATE fin_festas SET $k = ?, por = ?, em = ? WHERE festa_id = ?")->execute([$v, $quem, $em, $fid]);
    $db->prepare('INSERT INTO fin_festas_hist (festa_id, campo, antes, depois, por, em) VALUES (?, ?, ?, ?, ?, ?)')->execute([$fid, $k, $antes === null ? null : (string)$antes, (string)$v, $quem, $em]);
  }
}
/* os extras de festa do mês (as abas "Extra" da planilha: o valor de cada semana, a devolução e a reposição) */
function fsExtrasDoMes(string $mes, ?int $uni): array {
  fsPreparar(); $q = db()->prepare('SELECT * FROM fin_festas_extra WHERE substr(data, 1, 7) = ?' . ($uni !== null ? ' AND uni = ' . (int)$uni : '') . ' ORDER BY data, id'); $q->execute([$mes]);
  return array_map(fn($x) => ['id' => (int)$x['id'], 'u' => (int)$x['uni'], 'data' => (string)$x['data'], 'ref' => (string)$x['ref'], 'valor' => round((float)$x['valor'], 2), 'devolucao' => round((float)$x['devolucao'], 2),
    'reposicao' => round((float)$x['reposicao'], 2), 'total' => round((float)$x['valor'] - (float)$x['devolucao'] + (float)$x['reposicao'], 2)], $q->fetchAll());
}
/* o ano das festas (o relatório só de festas, com o total): mês a mês pela data da festa, cada unidade, os extras, e o vendido pelo mês da
   venda (como o "Apontamento gráfico" da planilha: a festa vendida em dezembro para janeiro conta em dezembro) */
function fsAno(array $in): array {
  $ano = (string)($in['ano'] ?? date('Y', agoraTs())); if (!preg_match('/^20\d\d$/', $ano)) falha('Escolha o ano.');
  $uni = isset($in['u']) && $in['u'] !== '' && $in['u'] !== 'todas' ? (int)$in['u'] : null;
  $vazio = fn() => ['n' => 0, 'bruto' => 0.0, 'liquido' => 0.0, 'custos' => 0.0, 'lucro' => 0.0, 'extras' => 0.0, 'faltam' => 0];
  $soma = function (array &$a, array $f) { $a['n']++; $a['bruto'] = round($a['bruto'] + (float)$f['bruto'], 2); $a['liquido'] = round($a['liquido'] + (float)($f['liquido'] ?? $f['bruto']), 2);
    $a['custos'] = round($a['custos'] + (float)$f['custos'], 2); $a['lucro'] = round($a['lucro'] + (float)$f['lucro'], 2); if (!empty($f['falta'])) $a['faltam']++; };
  $meses = []; $porU = []; $tot = $vazio(); $vendaMes = []; $nomes = []; $UPS = [];
  for ($k = 0; $k < 24; $k++) {   /* as festas deste ano e do seguinte (a festa do ano que vem vendida este ano conta no vendido pelo mês da venda) */
    $mes = date('Y-m', strtotime($ano . '-01-01 +' . $k . ' month')); $R = fsListar(['mes' => $mes]); if (!$nomes) $nomes = $R['nomes'];
    foreach ($R['festas'] as $f) {
      if ($uni !== null && (int)$f['u'] !== $uni) continue;
      $vm = substr((string)($f['venda'] ?: $f['data']), 0, 7);
      if (substr($vm, 0, 4) === $ano) { $vendaMes[$vm][(int)$f['u']] = round(($vendaMes[$vm][(int)$f['u']] ?? 0) + (float)$f['bruto'] - (float)($f['adicional'] ?? 0), 2);   /* (o valor da festa, sem o adicional, como no Apontamento) */ }
      if (substr($mes, 0, 4) !== $ano) continue;
      foreach ((array)($f['ups'] ?? []) as $x) $UPS[] = $x + ['festa' => (string)$f['data'], 'u' => (int)$f['u'], 'nome' => (string)($f['aniv'] ?: (!empty($f['imp']) ? 'Da planilha' : 'Festa'))];   /* 3.37 */
      if (!isset($meses[$mes])) $meses[$mes] = $vazio() + ['u' => []];
      $soma($meses[$mes], $f); if (!isset($meses[$mes]['u'][(int)$f['u']])) $meses[$mes]['u'][(int)$f['u']] = $vazio(); $soma($meses[$mes]['u'][(int)$f['u']], $f);
      if (!isset($porU[(int)$f['u']])) $porU[(int)$f['u']] = $vazio(); $soma($porU[(int)$f['u']], $f); $soma($tot, $f);
    }
    if (substr($mes, 0, 4) === $ano) foreach ($R['extras'] as $x) { if ($uni !== null && $x['u'] !== $uni) continue;
      if (!isset($meses[$mes])) $meses[$mes] = $vazio() + ['u' => []];
      $meses[$mes]['extras'] = round($meses[$mes]['extras'] + $x['total'], 2); if (!isset($porU[$x['u']])) $porU[$x['u']] = $vazio(); $porU[$x['u']]['extras'] = round($porU[$x['u']]['extras'] + $x['total'], 2);
      $tot['extras'] = round($tot['extras'] + $x['total'], 2); }
  }
  ksort($meses); ksort($vendaMes); ksort($porU);
  return ['ano' => $ano, 'u' => $uni, 'meses' => $meses, 'porU' => $porU, 'total' => $tot, 'vendaMes' => $vendaMes, 'nomes' => $nomes, 'ups' => $UPS, 'upTotal' => round(array_sum(array_column($UPS, 'v')), 2)];
}


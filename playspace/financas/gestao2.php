<?php
/* =====================================================================
   Play Space Finanças 2.1 (Play Space 1.60): mais usabilidade, como num sistema de gestão financeira
   Pedido do dono: "dar mais usabilidade, as informações mais claras, como um sistema de gestão de finanças; registrar fornecedor; e
   uma aba de planilhas: importo uma planilha modelo, o sistema lê, copia tudo o que foi escrito e os próximos campos são alimentados
   direto no sistema (planilha 1, planilha 2, planilha 3), no mesmo visual do sistema; a planilha em si não precisa aparecer".
   - Fornecedores (fin_fornecedores): o cadastro (nome, CNPJ/CPF, contato, telefone, e-mail, Pix, banco, o centro de custo e o grupo de
     costume) ligado à despesa; a ficha mostra quanto foi pago e o que está a pagar.
   - Contas a pagar: a despesa pode ficar "a pagar", com o vencimento; "Pagar" marca o dia e a forma. Repetir todo mês (aluguel, salário).
   - O painel financeiro do mês: receitas, despesas, resultado, o que vence, os maiores fornecedores e os últimos lançamentos.
   - Planilhas (fin_planilhas e fin_planilha_linhas): a tela lê o arquivo (.xlsx), acha o cabeçalho, as colunas e o tipo de cada uma
     (data, valor, número, lista, texto) e manda as linhas; aqui ficam as colunas e as linhas (cada linha com quem lançou e corrigiu).
     O arquivo não fica guardado: o que fica é a planilha dentro do sistema.
   - Nada se perde: tirar marca quem tirou e quando.
   ===================================================================== */
const PL_TIPOS = ['texto', 'data', 'valor', 'numero', 'lista'];

function fl21Preparar(PDO $db): void {
  $db->exec("CREATE TABLE IF NOT EXISTS fin_fornecedores (id INTEGER PRIMARY KEY, nome TEXT NOT NULL, documento TEXT NOT NULL DEFAULT '', contato TEXT NOT NULL DEFAULT '',
    telefone TEXT NOT NULL DEFAULT '', email TEXT NOT NULL DEFAULT '', pix TEXT NOT NULL DEFAULT '', banco TEXT NOT NULL DEFAULT '', centro TEXT NOT NULL DEFAULT '',
    grupo TEXT NOT NULL DEFAULT '', obs TEXT NOT NULL DEFAULT '', criado_por TEXT NOT NULL DEFAULT '', criado_em TEXT NOT NULL DEFAULT '', alterado_por TEXT NOT NULL DEFAULT '',
    alterado_em TEXT NOT NULL DEFAULT '', removido_por TEXT NOT NULL DEFAULT '', removido_em TEXT)");
  $db->exec("CREATE TABLE IF NOT EXISTS fin_planilhas (id INTEGER PRIMARY KEY, nome TEXT NOT NULL, colunas TEXT NOT NULL, arquivo TEXT NOT NULL DEFAULT '',
    criado_por TEXT NOT NULL DEFAULT '', criado_em TEXT NOT NULL DEFAULT '', alterado_por TEXT NOT NULL DEFAULT '', alterado_em TEXT NOT NULL DEFAULT '', removido_por TEXT NOT NULL DEFAULT '', removido_em TEXT)");
  $db->exec("CREATE TABLE IF NOT EXISTS fin_planilha_linhas (id INTEGER PRIMARY KEY, planilha_id INTEGER NOT NULL, dados TEXT NOT NULL, origem TEXT NOT NULL DEFAULT 'manual',
    criado_por TEXT NOT NULL DEFAULT '', criado_em TEXT NOT NULL DEFAULT '', alterado_por TEXT NOT NULL DEFAULT '', alterado_em TEXT NOT NULL DEFAULT '', removido_por TEXT NOT NULL DEFAULT '', removido_em TEXT)");
  $db->exec('CREATE INDEX IF NOT EXISTS fin_pl_linhas_p ON fin_planilha_linhas (planilha_id, removido_em)');
}
/* o mesmo dia, k meses depois (31/01 + 1 mês = 28 ou 29/02) */
function flMaisMeses(string $ymd, int $k): string {
  [$a, $m, $d] = array_map('intval', explode('-', $ymd)); $m += $k; $a += intdiv($m - 1, 12); $m = ($m - 1) % 12 + 1;
  return sprintf('%04d-%02d-%02d', $a, $m, min($d, (int)date('t', mktime(12, 0, 0, $m, 1, $a))));
}
function flHoje(): string { return date('Y-m-d', agoraTs()); }

/* ---------- fornecedores ---------- */
function fnPublico(array $f): array {
  $o = []; foreach (['id', 'nome', 'documento', 'contato', 'telefone', 'email', 'pix', 'banco', 'centro', 'grupo', 'obs', 'criado_por', 'criado_em', 'alterado_por', 'alterado_em'] as $k) $o[$k] = $k === 'id' ? (int)$f[$k] : (string)$f[$k];
  foreach (['n' => 0, 'ano' => 0.0, 'total' => 0.0, 'aberto' => 0.0, 'ult' => ''] as $k => $v) if (array_key_exists($k, $f)) $o[$k] = is_float($v) ? round((float)$f[$k], 2) : (is_int($v) ? (int)$f[$k] : (string)$f[$k]);
  return $o;
}
function fnDoc(string $d): string {
  $n = preg_replace('/\D/', '', $d); if ($n === '') return '';
  if (strlen($n) === 14) return substr($n, 0, 2) . '.' . substr($n, 2, 3) . '.' . substr($n, 5, 3) . '/' . substr($n, 8, 4) . '-' . substr($n, 12);
  if (strlen($n) === 11) return substr($n, 0, 3) . '.' . substr($n, 3, 3) . '.' . substr($n, 6, 3) . '-' . substr($n, 9);
  falha('Confira o CNPJ (14 números) ou o CPF (11 números).');
}
function fnAcha(string $nome): ?int {
  $k = flChave($nome); if ($k === '') return null;
  foreach (db()->query('SELECT id, nome FROM fin_fornecedores WHERE removido_em IS NULL')->fetchAll() as $f) if (flChave((string)$f['nome']) === $k) return (int)$f['id'];
  return null;
}
/* o fornecedor da despesa: o escolhido na lista, ou o nome digitado (achado no cadastro, ou cadastrado agora só com o nome) */
function fnResolve(array $x, array $eu): ?int {
  $id = (int)($x['fornecedor_id'] ?? 0);
  if ($id) { $q = db()->prepare('SELECT id FROM fin_fornecedores WHERE id = ?'); $q->execute([$id]); if ($q->fetchColumn()) return $id; }
  $nome = flTxt($x['fornecedor'] ?? '', 120); if ($nome === '') return null;
  $id = fnAcha($nome); if ($id) return $id;
  db()->prepare('INSERT INTO fin_fornecedores (nome, criado_por, criado_em) VALUES (?, ?, ?)')->execute([$nome, (string)$eu['nome'], agora()]);
  return (int)db()->lastInsertId();
}
function fnListar(array $in): array {
  flPreparar(); $ano = substr(flHoje(), 0, 4); $p = [$ano]; $w = 'f.removido_em IS NULL';
  $b = flTxt($in['busca'] ?? '', 60); if ($b !== '') { $t = '%' . str_replace(['%', '_'], ['', ''], $b) . '%'; $w .= ' AND (f.nome LIKE ? OR f.documento LIKE ? OR f.contato LIKE ? OR f.centro LIKE ?)'; array_push($p, $t, $t, $t, $t); }
  $base = "FROM fin_lanc l WHERE l.fornecedor_id = f.id AND l.removido_em IS NULL AND l.tipo = 'despesa'";
  $q = db()->prepare("SELECT f.*, (SELECT COUNT(*) $base) n, (SELECT COALESCE(SUM(l.valor), 0) $base AND l.situacao != 'aberto' AND substr(l.data, 1, 4) = ?) ano,
      (SELECT COALESCE(SUM(l.valor), 0) $base AND l.situacao != 'aberto') total, (SELECT COALESCE(SUM(l.valor), 0) $base AND l.situacao = 'aberto') aberto, (SELECT COALESCE(MAX(l.data), '') $base) ult
    FROM fin_fornecedores f WHERE $w ORDER BY f.nome COLLATE NOCASE LIMIT 1000");
  $q->execute($p); return ['fornecedores' => array_map('fnPublico', $q->fetchAll()), 'ano' => (int)$ano];
}
function fnVer(array $in): array {
  flPreparar(); $id = (int)($in['id'] ?? 0); $q = db()->prepare('SELECT * FROM fin_fornecedores WHERE id = ?'); $q->execute([$id]); $f = $q->fetch(); if (!$f) falha('Fornecedor não encontrado.', 404);
  $q = db()->prepare(FL_SEL . " WHERE l.fornecedor_id = ? AND l.removido_em IS NULL AND l.tipo = 'despesa' ORDER BY l.data DESC, l.id DESC LIMIT 300"); $q->execute([$id]);
  $t = db()->prepare("SELECT substr(data, 1, 4) a, COALESCE(SUM(CASE WHEN situacao != 'aberto' THEN valor END), 0) pago, COALESCE(SUM(CASE WHEN situacao = 'aberto' THEN valor END), 0) aberto, COUNT(*) n
    FROM fin_lanc WHERE fornecedor_id = ? AND removido_em IS NULL AND tipo = 'despesa' GROUP BY a ORDER BY a DESC"); $t->execute([$id]);
  return ['fornecedor' => fnPublico($f) + ['removido' => $f['removido_em'] !== null], 'despesas' => array_map('flPublico', $q->fetchAll()),
    'anos' => array_map(fn($x) => ['ano' => (int)$x['a'], 'pago' => round((float)$x['pago'], 2), 'aberto' => round((float)$x['aberto'], 2), 'n' => (int)$x['n']], $t->fetchAll())];
}
function fnSalvar(array $in, array $eu): array {
  flPreparar(); $db = db(); $id = (int)($in['id'] ?? 0); $x = (array)($in['fornecedor'] ?? []);
  $nome = flTxt($x['nome'] ?? '', 120); if ($nome === '') falha('Escreva o nome do fornecedor.');
  $outro = fnAcha($nome); if ($outro && $outro !== $id) falha('Já existe um fornecedor com este nome.', 409);
  $em = flTxt($x['email'] ?? '', 120); if ($em !== '' && !filter_var($em, FILTER_VALIDATE_EMAIL)) falha('Confira o e-mail.');
  $L = flListas();
  $r = ['nome' => $nome, 'documento' => fnDoc((string)($x['documento'] ?? '')), 'contato' => flTxt($x['contato'] ?? '', 80), 'telefone' => flTxt($x['telefone'] ?? '', 40), 'email' => mb_strtolower($em),
    'pix' => flTxt($x['pix'] ?? '', 120), 'banco' => flTxt($x['banco'] ?? '', 160), 'centro' => flCanon((string)($x['centro'] ?? ''), $L['centro']), 'grupo' => flCanon((string)($x['grupo'] ?? ''), $L['grupo']), 'obs' => flTxt($x['obs'] ?? '', 500)];
  if ($id) { $q = $db->prepare('SELECT id FROM fin_fornecedores WHERE id = ? AND removido_em IS NULL'); $q->execute([$id]); if (!$q->fetchColumn()) falha('Fornecedor não encontrado.', 404);
    $db->prepare('UPDATE fin_fornecedores SET ' . implode(', ', array_map(fn($c) => "$c = ?", array_keys($r))) . ', alterado_por = ?, alterado_em = ? WHERE id = ?')->execute(array_merge(array_values($r), [(string)$eu['nome'], agora(), $id])); }
  else { $db->prepare('INSERT INTO fin_fornecedores (' . implode(', ', array_keys($r)) . ', criado_por, criado_em) VALUES (' . implode(', ', array_fill(0, count($r), '?')) . ', ?, ?)')->execute(array_merge(array_values($r), [(string)$eu['nome'], agora()])); $id = (int)$db->lastInsertId(); }
  if ($r['centro'] !== '' || $r['grupo'] !== '') flAprende([['tipo' => 'despesa', 'centro' => $r['centro'], 'grupo' => $r['grupo']]]);
  $q = $db->prepare('SELECT * FROM fin_fornecedores WHERE id = ?'); $q->execute([$id]); return ['fornecedor' => fnPublico($q->fetch()), 'listas' => flListas()];
}
function fnRemover(array $in, array $eu): array {
  flPreparar(); $q = db()->prepare('UPDATE fin_fornecedores SET removido_por = ?, removido_em = ? WHERE id = ? AND removido_em IS NULL'); $q->execute([(string)$eu['nome'], agora(), (int)($in['id'] ?? 0)]);
  if (!$q->rowCount()) falha('Fornecedor não encontrado.', 404); return [];
}
/* 3.7 (1.84): os fornecedores das notas fiscais (as notas de fornecedores que o sistema de notas trouxe do Emissor Nacional). Quem ainda não
   está no cadastro entra (o nome, o CNPJ, o telefone, o e-mail e, nas observações, de onde veio); quem já está (pelo CNPJ ou pelo nome) só
   ganha o que faltava (nada do que já estava escrito muda). */
function fnTelImp(string $t): string {
  $n = preg_replace('/\D/', '', $t); if (strlen($n) > 11 && strpos($n, '55') === 0) $n = substr($n, 2);
  if (strlen($n) === 11) return '(' . substr($n, 0, 2) . ') ' . substr($n, 2, 1) . ' ' . substr($n, 3, 4) . '-' . substr($n, 7);
  if (strlen($n) === 10) return '(' . substr($n, 0, 2) . ') ' . substr($n, 2, 4) . '-' . substr($n, 6);
  return flTxt($t, 40);
}
function fnImportar(array $in, array $eu): array {
  flPreparar(); $db = db(); $L = array_slice(is_array($in['lista'] ?? null) ? $in['lista'] : [], 0, 500); $c = ['novos' => 0, 'completos' => 0, 'iguais' => 0];
  $todos = $db->query('SELECT * FROM fin_fornecedores WHERE removido_em IS NULL')->fetchAll();
  foreach ($L as $x) {
    if (!is_array($x)) continue; $nome = flTxt($x['nome'] ?? '', 120); if ($nome === '') continue;
    $dig = preg_replace('/\D/', '', (string)($x['documento'] ?? '')); $doc = strlen($dig) === 14 || strlen($dig) === 11 ? fnDoc($dig) : '';
    $tel = fnTelImp((string)($x['telefone'] ?? '')); $em = mb_strtolower(flTxt($x['email'] ?? '', 120)); if ($em !== '' && !filter_var($em, FILTER_VALIDATE_EMAIL)) $em = '';
    $obs = flTxt($x['obs'] ?? '', 500); $ja = null;
    foreach ($todos as $f) { $fd = preg_replace('/\D/', '', (string)$f['documento']); if (($dig !== '' && $fd === $dig) || flChave((string)$f['nome']) === flChave($nome)) { $ja = $f; break; } }
    if ($ja) {
      $up = []; foreach (['documento' => $doc, 'telefone' => $tel, 'email' => $em, 'obs' => $obs] as $k => $v) if ((string)$ja[$k] === '' && $v !== '') $up[$k] = $v;
      if ($up) { $db->prepare('UPDATE fin_fornecedores SET ' . implode(', ', array_map(fn($k) => "$k = ?", array_keys($up))) . ', alterado_por = ?, alterado_em = ? WHERE id = ?')->execute(array_merge(array_values($up), [(string)$eu['nome'], agora(), (int)$ja['id']])); $c['completos']++; }
      else $c['iguais']++;
      continue;
    }
    $db->prepare('INSERT INTO fin_fornecedores (nome, documento, telefone, email, obs, criado_por, criado_em) VALUES (?, ?, ?, ?, ?, ?, ?)')->execute([$nome, $doc, $tel, $em, $obs, (string)$eu['nome'], agora()]);
    $todos[] = ['id' => (int)$db->lastInsertId(), 'nome' => $nome, 'documento' => $doc, 'telefone' => $tel, 'email' => $em, 'obs' => $obs]; $c['novos']++;
  }
  return $c + fnListar([]);
}
/* a lista curta (para escolher na despesa): o nome e o costume (centro de custo e grupo) */
function fnNomes(): array {
  return array_map(fn($f) => ['id' => (int)$f['id'], 'nome' => (string)$f['nome'], 'centro' => (string)$f['centro'], 'grupo' => (string)$f['grupo']],
    db()->query('SELECT id, nome, centro, grupo FROM fin_fornecedores WHERE removido_em IS NULL ORDER BY nome COLLATE NOCASE LIMIT 2000')->fetchAll());
}

/* ---------- contas a pagar ---------- */
function apSomas(): array {
  $h = flHoje(); $s7 = date('Y-m-d', strtotime($h . ' 12:00:00 +7 days'));
  $q = db()->prepare("SELECT COUNT(*) n, COALESCE(SUM(valor), 0) v, SUM(vencimento < ?) nv, COALESCE(SUM(CASE WHEN vencimento < ? THEN valor END), 0) vv, SUM(vencimento = ?) nh, COALESCE(SUM(CASE WHEN vencimento = ? THEN valor END), 0) vh,
      SUM(vencimento > ? AND vencimento <= ?) ns, COALESCE(SUM(CASE WHEN vencimento > ? AND vencimento <= ? THEN valor END), 0) vs FROM fin_lanc WHERE removido_em IS NULL AND tipo = 'despesa' AND situacao = 'aberto'");
  $q->execute([$h, $h, $h, $h, $h, $s7, $h, $s7]); $r = $q->fetch();
  return ['hoje' => $h, 'total' => ['n' => (int)$r['n'], 'v' => round((float)$r['v'], 2)], 'vencidas' => ['n' => (int)$r['nv'], 'v' => round((float)$r['vv'], 2)],
    'vencemHoje' => ['n' => (int)$r['nh'], 'v' => round((float)$r['vh'], 2)], 'semana' => ['n' => (int)$r['ns'], 'v' => round((float)$r['vs'], 2)]];
}
function apListar(array $in): array {
  flPreparar(); $ver = (string)($in['ver'] ?? 'abertas'); $S = apSomas();
  /* 3.61: "puxar todos os pagamentos, puxar só contas a pagar por data": as a pagar, as pagas ou todas; todas as datas, o mês ou o dia
     (as a pagar e todas, pelo vencimento; as pagas, pelo dia do pagamento) */
  $dia = flData($in['dia'] ?? ''); $mes = $dia === '' && preg_match('/^\d{4}-\d{2}$/', (string)($in['mes'] ?? '')) ? (string)$in['mes'] : '';
  $w = "l.removido_em IS NULL AND l.tipo = 'despesa'"; $a = [];
  if ($ver === 'pagas') { $w .= " AND l.situacao = 'pago' AND l.vencimento != ''"; $d = "COALESCE(NULLIF(l.pago_em, ''), l.data)"; $o = 'l.pago_em DESC, l.id DESC'; }
  elseif ($ver === 'todas') { $w .= " AND (l.situacao = 'aberto' OR l.vencimento != '')"; $d = 'l.vencimento'; $o = "(l.situacao = 'aberto') DESC, l.vencimento, l.id"; }
  else { $ver = 'abertas'; $w .= " AND l.situacao = 'aberto'"; $d = 'l.vencimento'; $o = 'l.vencimento, l.id'; }
  if ($dia !== '') { $w .= " AND $d = ?"; $a[] = $dia; } elseif ($mes !== '') { $w .= " AND substr($d, 1, 7) = ?"; $a[] = $mes; }
  $q = db()->prepare(FL_SEL . " WHERE $w ORDER BY $o LIMIT 3000"); $q->execute($a); $L = array_map('flPublico', $q->fetchAll());
  /* 4.98: o total de cada segmento (centro de custo) das contas da tela, e só as de um segmento ('outro' = fora dos 8) */
  $G = []; foreach (array_merge(array_keys(FL_SEG8), ['']) as $k) $G[$k] = ['seg' => $k === '' ? 'outro' : $k, 'nome' => $k === '' ? 'Outros' : FL_SEG8[$k][0], 'n' => 0, 'v' => 0.0, 'aberto' => 0.0, 'pago' => 0.0];
  foreach ($L as $l) { $g = &$G[$l['seg8']]; $g['n']++; $g['v'] += $l['valor']; $g[$l['situacao'] === 'aberto' ? 'aberto' : 'pago'] += $l['valor']; unset($g); }
  $G = array_values(array_map(fn($g) => ['v' => round($g['v'], 2), 'aberto' => round($g['aberto'], 2), 'pago' => round($g['pago'], 2)] + $g, $G));
  $seg = (string)($in['seg8'] ?? ''); if ($seg !== '' && ($seg === 'outro' || isset(FL_SEG8[$seg]))) $L = array_values(array_filter($L, fn($l) => $l['seg8'] === ($seg === 'outro' ? '' : $seg)));
  return ['somas' => $S, 'ver' => $ver, 'mes' => $mes, 'dia' => $dia, 'linhas' => flComDiv($L), 'lotes' => apLotes(), 'porSeg' => $G, 'seg8' => $seg];
}
/* pagar: o dia e a forma (e o valor, se mudou: juros, desconto) */
function apPagar(array $in, array $eu): array {
  flPreparar(); $db = db(); $id = (int)($in['id'] ?? 0);
  $q = $db->prepare("SELECT * FROM fin_lanc WHERE id = ? AND removido_em IS NULL AND tipo = 'despesa'"); $q->execute([$id]); $l = $q->fetch(); if (!$l) falha('Conta não encontrada.', 404);
  if ((string)$l['situacao'] !== 'aberto') falha('Esta conta já foi paga.', 409);
  $pe = flData($in['pago_em'] ?? '') ?: flHoje(); $fo = (string)($in['forma'] ?? ''); if (!isset(FL_FORMAS_PAG[$fo])) $fo = (string)$l['forma'];
  /* 3.61: as partes da conta dividida entre as empresas, pagas juntas: o valor pago é repartido como a conta (o centavo que sobra fica na última) */
  $P = [[(int)$l['id'], (float)$l['valor']]];
  if (!empty($in['juntas']) && (string)($l['divisao'] ?? '') !== '') { $q = $db->prepare("SELECT id, valor FROM fin_lanc WHERE divisao = ? AND tipo = 'despesa' AND situacao = 'aberto' AND removido_em IS NULL ORDER BY id"); $q->execute([(string)$l['divisao']]);
    $P = array_map(fn($x) => [(int)$x['id'], (float)$x['valor']], $q->fetchAll()) ?: $P; }
  $tot = array_sum(array_column($P, 1));
  $v = array_key_exists('valor', $in) && (string)$in['valor'] !== '' ? flNum($in['valor']) : $tot; if ($v === null || $v < 0.005) falha('Confira o valor pago.');
  $c = (int)round($v * 100); $usado = 0; $n = count($P); $up = $db->prepare("UPDATE fin_lanc SET situacao = 'pago', pago_em = ?, forma = ?, valor = ?, alterado_por = ?, alterado_em = ? WHERE id = ?");
  $db->beginTransaction();
  try { foreach ($P as $k => [$pid, $pv]) { $ci = $k === $n - 1 ? $c - $usado : (int)round($tot > 0 ? $pv / $tot * $c : $c / $n); $usado += $ci; $up->execute([$pe, $fo, round($ci / 100, 2), (string)$eu['nome'], agora(), $pid]); }
    $db->commit(); } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
  $q = $db->prepare(FL_SEL . ' WHERE l.id = ?'); $q->execute([$id]); return ['lanc' => flPublico($q->fetch()), 'pagas' => $n];
}

/* desfazer o pagamento (marcou "pago" sem querer): a conta volta a ser devida, com o vencimento que tinha (ou a data dela) */
function apReabrir(array $in, array $eu): array {
  flPreparar(); $db = db(); $id = (int)($in['id'] ?? 0);
  $q = $db->prepare("SELECT * FROM fin_lanc WHERE id = ? AND removido_em IS NULL AND tipo = 'despesa'"); $q->execute([$id]); $l = $q->fetch(); if (!$l) falha('Conta não encontrada.', 404);
  if ((string)$l['situacao'] === 'aberto') falha('Esta conta já está a pagar.', 409);
  $vc = (string)$l['vencimento'] !== '' ? (string)$l['vencimento'] : (string)$l['data'];
  $db->prepare("UPDATE fin_lanc SET situacao = 'aberto', pago_em = '', vencimento = ?, data = ?, alterado_por = ?, alterado_em = ? WHERE id = ?")->execute([$vc, $vc, (string)$eu['nome'], agora(), $id]);
  $q = $db->prepare(FL_SEL . ' WHERE l.id = ?'); $q->execute([$id]); return ['lanc' => flPublico($q->fetch())];
}

/* 3.62: "dessa importação coloque todas as contas como pagas": as importações (o Excel das contas a pagar e a planilha do sistema
   anterior) que ainda têm conta a pagar; marcar como pagas todas as contas a pagar de uma delas, de uma vez, e o desfazer logo depois */
const AP_ORIGENS = ['planilha_ap' => 'Excel das contas a pagar', 'planilha' => 'Planilha do sistema anterior'];
function apLotes(): array {
  $q = db()->query("SELECT origem, lote, COUNT(*) n, ROUND(SUM(valor), 2) v, MIN(vencimento) de, MAX(vencimento) ate, MAX(criado_em) em FROM fin_lanc
      WHERE removido_em IS NULL AND tipo = 'despesa' AND situacao = 'aberto' AND origem IN ('planilha_ap', 'planilha') AND lote != '' GROUP BY origem, lote ORDER BY em DESC LIMIT 12");
  return array_map(function ($r) { $lo = (string)$r['lote']; $em = preg_match('/^ap(\d{4})(\d\d)(\d\d)(\d\d)(\d\d)(\d\d)/', $lo, $m) ? "$m[1]-$m[2]-$m[3] $m[4]:$m[5]:$m[6]" : (string)$r['em'];
    return ['origem' => (string)$r['origem'], 'nome' => AP_ORIGENS[(string)$r['origem']] ?? 'Importação', 'lote' => $lo, 'n' => (int)$r['n'], 'v' => round((float)$r['v'], 2),
      'de' => (string)$r['de'], 'ate' => (string)$r['ate'], 'em' => $em]; }, $q->fetchAll());
}
function apLoteOk(array $in): array {
  $or = (string)($in['origem'] ?? ''); $lo = (string)($in['lote'] ?? '');
  if (!isset(AP_ORIGENS[$or]) || !preg_match('/^[a-z0-9-]{4,40}$/', $lo)) falha('Importação não encontrada.', 404);
  return [$or, $lo];
}
function apLotePagar(array $in, array $eu): array {
  flPreparar(); $db = db(); [$or, $lo] = apLoteOk($in); $hoje = flHoje(); $hj = ($in['quando'] ?? '') === 'hoje'; $em = agora(); $quem = (string)$eu['nome'];
  $w = "origem = ? AND lote = ? AND tipo = 'despesa' AND situacao = 'aberto' AND removido_em IS NULL";
  $q = $db->prepare("SELECT COUNT(*) n, COALESCE(ROUND(SUM(valor), 2), 0) v FROM fin_lanc WHERE $w"); $q->execute([$or, $lo]); $t = $q->fetch();
  if (!(int)$t['n']) falha('Esta importação não tem mais conta a pagar.', 409);
  /* o dia do pagamento: o vencimento de cada conta (a que vence depois de hoje fica paga hoje), ou hoje para todas */
  $db->prepare("UPDATE fin_lanc SET situacao = 'pago', pago_em = " . ($hj ? '?' : "MIN(COALESCE(NULLIF(vencimento, ''), data), ?)") . ", alterado_por = ?, alterado_em = ? WHERE $w")
     ->execute([$hoje, $quem, $em, $or, $lo]);
  return ['n' => (int)$t['n'], 'v' => round((float)$t['v'], 2), 'origem' => $or, 'lote' => $lo, 'em' => $em];
}
/* o desfazer: só as contas que este "pagar" marcou (o mesmo momento e a mesma pessoa) e que ninguém mexeu depois */
function apLoteDesfazer(array $in, array $eu): array {
  flPreparar(); $db = db(); [$or, $lo] = apLoteOk($in); $em = (string)($in['em'] ?? ''); if (!preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $em)) falha('Nada para desfazer.', 409);
  $u = $db->prepare("UPDATE fin_lanc SET situacao = 'aberto', pago_em = '', alterado_por = ?, alterado_em = ? WHERE origem = ? AND lote = ? AND tipo = 'despesa' AND situacao = 'pago'
      AND removido_em IS NULL AND alterado_em = ? AND alterado_por = ?");
  $u->execute([(string)$eu['nome'], agora(), $or, $lo, $em, (string)$eu['nome']]);
  return ['n' => $u->rowCount()];
}

/* 3.64 (o dono: "coloque a opção lá, zerar ... o botão zerar, para mim zerar tudo"): zerar as contas a pagar, para lançar tudo de novo.
   Só a conta principal, com a senha. Saem as contas de Contas a pagar → Todas (as a pagar e as pagas com vencimento), ou só as a pagar.
   Saem como as outras tiradas (com quem e quando; nada é apagado de vez). A chave ganha "zer:" na frente: a mesma planilha anexada de
   novo entra como conta nova. O Desfazer devolve tudo. Antes, a cópia do banco inteiro. Os outros lançamentos das Finanças não mudam. */
function apZerarW(bool $so): string { return "removido_em IS NULL AND tipo = 'despesa' AND " . ($so ? "situacao = 'aberto'" : "(situacao = 'aberto' OR vencimento != '')"); }
function apZerarConta(bool $so): array {
  $r = db()->query('SELECT COUNT(*) n, COALESCE(ROUND(SUM(valor), 2), 0) v FROM fin_lanc WHERE ' . apZerarW($so))->fetch();
  return ['n' => (int)$r['n'], 'v' => round((float)$r['v'], 2)];
}
function apZerarPrevia(): array { flPreparar(); return ['todas' => apZerarConta(false), 'abertas' => apZerarConta(true), 'ultima' => cfg('ap_zerado', null)]; }
function apZerar(array $in, array $eu): array {
  flPreparar(); $db = db(); $so = ($in['quais'] ?? '') === 'abertas'; $t = apZerarConta($so);
  if (!$t['n']) falha($so ? 'Não há contas a pagar para zerar.' : 'Não há contas para zerar.', 409);
  $copia = copiarBanco('Nada foi tirado.'); $em = agora(); $quem = (string)$eu['nome'];
  $u = $db->prepare("UPDATE fin_lanc SET removido_em = ?, removido_por = ?, chave = 'zer:' || chave WHERE " . apZerarW($so)); $u->execute([$em, $quem]);
  $n = $u->rowCount();
  gravarCfg('ap_zerado', ['em' => $em, 'por' => $quem, 'n' => $n, 'v' => $t['v'], 'so_abertas' => $so, 'copia' => $copia]);
  return ['n' => $n, 'v' => $t['v'], 'em' => $em];
}
function apZerarDesfazer(array $in, array $eu): array {
  flPreparar(); $db = db(); $em = (string)($in['em'] ?? ''); $z = cfg('ap_zerado', null);
  if (!preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $em) || !is_array($z) || ($z['em'] ?? '') !== $em || !empty($z['desfeito_em'])) falha('Nada para desfazer.', 409);
  $u = $db->prepare("UPDATE fin_lanc SET removido_em = NULL, removido_por = '', chave = substr(chave, 5) WHERE removido_em = ? AND removido_por = ? AND tipo = 'despesa' AND chave LIKE 'zer:%'");
  $u->execute([$em, (string)$z['por']]);
  gravarCfg('ap_zerado', $z + ['desfeito_em' => agora(), 'desfeito_por' => (string)$eu['nome']]);
  return ['n' => $u->rowCount()];
}

/* 3.61: as contas a pagar pelo Excel ("anexar Excel e atualizar os dados"). A planilha atualiza as contas que já estão no sistema
   (pelo código PS-123 da planilha baixada daqui, ou pela mesma conta: o fornecedor, a descrição e o dia) e lança as que faltam.
   Nunca desfaz um pagamento; com previa, só conta o que vai mudar (a tela mostra antes de gravar). 3.62: com "substituir", o que veio
   de um Excel anterior e não está nesta planilha sai; com "pagas", todas as contas da planilha ficam pagas. */
function apBrl(float $v): string { return 'R$ ' . number_format($v, 2, ',', '.'); }
function apBr(string $d): string { return $d === '' ? '—' : substr($d, 8, 2) . '/' . substr($d, 5, 2) . '/' . substr($d, 0, 4); }
function apImportar(array $in, array $eu): array {
  flPreparar(); $db = db(); $previa = !empty($in['previa']); $X = $in['linhas'] ?? null; $todasPagas = !empty($in['pagas']); $subst = !empty($in['substituir']);
  if (!is_array($X) || !$X) falha('A planilha não tem nenhuma conta.');
  if (count($X) > 3000) falha('A planilha tem mais de 3.000 contas. Mande em partes.');
  $L = flListas(); $hoje = flHoje(); $quem = (string)$eu['nome']; $lote = 'ap' . date('YmdHis', agoraTs()) . '-' . bin2hex(random_bytes(2));
  $o = ['previa' => $previa, 'novas' => [], 'nNovas' => 0, 'atualizadas' => [], 'nAtual' => 0, 'nPagas' => 0, 'iguais' => 0, 'tiradas' => 0, 'conflitos' => [], 'erros' => [], 'nErros' => 0, 'fornNovos' => 0,
    'pagas' => $todasPagas, 'substituir' => $subst, 'anteriores' => 0, 'saem' => [], 'nSaem' => 0, 'vSaem' => 0.0, 'saiu' => 0];
  $erro = function (int $n, string $t) use (&$o) { $o['nErros']++; if (count($o['erros']) < 200) $o['erros'][] = ['l' => $n, 'txt' => $t]; };
  $aviso = function (int $n, string $d, string $t) use (&$o) { if (count($o['conflitos']) < 200) $o['conflitos'][] = ['l' => $n, 'desc' => $d, 'txt' => $t]; };
  $daLista = fn(string $v, string $k) => in_array($c = flCanon($v, $L[$k]), $L[$k], true) ? $c : '';
  $porId = $db->prepare(FL_SEL . " WHERE l.id = ? AND l.tipo = 'despesa'");
  $porChave = $db->prepare(FL_SEL . " WHERE l.chave = ? AND l.tipo = 'despesa' ORDER BY (l.removido_em IS NULL) DESC, l.id DESC LIMIT 1");
  $parec = $db->prepare(FL_SEL . " WHERE l.removido_em IS NULL AND l.tipo = 'despesa' AND (l.vencimento = ? OR l.data = ?) ORDER BY l.id");
  $fornG = $db->prepare('SELECT grupo, centro FROM fin_fornecedores WHERE id = ?');
  $ins = $db->prepare('INSERT INTO fin_lanc (' . implode(', ', FL_CAMPOS) . ", chave, origem, lote, criado_por, criado_em) VALUES (" . implode(', ', array_fill(0, count(FL_CAMPOS), '?')) . ", ?, 'planilha_ap', ?, ?, ?)");
  $usados = []; $vezes = []; $fornN = []; $boas = [];
  $db->beginTransaction();
  try {
    foreach (array_values($X) as $i => $x) {
      $x = is_array($x) ? $x : []; $n = (int)($x['l'] ?? 0) ?: $i + 2;
      $v = flNum($x['valor'] ?? null); if ($v === null || abs($v) < 0.005) { $erro($n, 'sem o valor'); continue; } $v = round(abs($v), 2);
      if ($v > 99999999) { $erro($n, 'valor alto demais'); continue; }
      $forn = flTxt($x['forn'] ?? '', 120); $descDada = flTxt($x['desc'] ?? '', 160); $desc = $descDada !== '' ? $descDada : $forn; $nome = $forn !== '' && $descDada !== '' && flChave($forn) !== flChave($descDada) ? "$forn · $descDada" : $desc;
      $venc = flData($x['venc'] ?? ''); $pago = flData($x['pago'] ?? ''); $sit = (string)($x['sit'] ?? ''); if ($pago !== '') $sit = 'pago'; if ($sit !== 'pago' && $sit !== 'aberto') $sit = '';
      if ($todasPagas) $sit = 'pago';   /* 3.62: "Todas estão pagas" (o dia: o "pago em" da planilha, ou o vencimento; a que vence depois de hoje, hoje) */
      $ref = $venc !== '' ? $venc : $pago; $cod = (int)($x['cod'] ?? 0);
      if (!$cod && $desc === '') { $erro($n, 'sem a descrição nem o fornecedor'); continue; }
      if (!$cod && $ref === '') { $erro($n, 'sem o vencimento (a data)'); continue; }
      $fil = flTxt($x['filial'] ?? ''); $seg = flTxt($x['segmento'] ?? ''); $f = $fil === '' ? '' : $daLista($fil, 'filial'); $s = $seg === '' ? '' : $daLista($seg, 'segmento');
      $gr = flTxt($x['grupo'] ?? ''); $g = $gr === '' ? '' : $daLista($gr, 'grupo'); $c = flCanon((string)($x['centro'] ?? ''), $L['centro']);
      $fo = (string)($x['forma'] ?? ''); if (!isset(FL_FORMAS_PAG[$fo])) $fo = ''; $obs = flTxt($x['obs'] ?? '', 300);
      /* a mesma conta: pelo código; senão pela chave (o fornecedor, a descrição e o dia; a 2ª igual na planilha é outra conta); senão a parecida já lançada */
      $kb = 'cap-' . substr(sha1(flChave($forn) . '|' . flChave($desc) . '|' . $ref), 0, 16); $vezes[$kb] = ($vezes[$kb] ?? 0) + 1; $chave = $kb . '-' . $vezes[$kb];
      $m = null; $como = '';
      if ($cod) { $porId->execute([$cod]); $m = $porId->fetch() ?: null; if (!$m) { $erro($n, "o código PS-$cod não é de uma conta do sistema"); continue; } $como = 'cod'; }
      else { $porChave->execute([$chave]); $m = $porChave->fetch() ?: null; if ($m) $como = 'chave'; }
      /* 3.64: a conta zerada (o código PS- de uma planilha baixada antes de zerar) entra como conta nova */
      if ($m && $m['removido_em'] !== null && strncmp((string)$m['chave'], 'zer:', 4) === 0) { $m = null; $cod = 0; $como = '';
        if ($desc === '') { $erro($n, 'sem a descrição nem o fornecedor'); continue; } if ($ref === '') { $erro($n, 'sem o vencimento (a data)'); continue; } }
      if ($m && $m['removido_em'] !== null) { $o['tiradas']++; continue; }
      if ($m && isset($usados[(int)$m['id']])) { $erro($n, 'a mesma conta (PS-' . (int)$m['id'] . ') aparece duas vezes na planilha'); continue; }
      if (!$m) { $parec->execute([$ref, $ref]);
        foreach ($parec->fetchAll() as $p) { if (isset($usados[(int)$p['id']])) continue;
          $mf = $forn !== '' && flChave((string)$p['fornecedor']) === flChave($forn); $md = flChave((string)$p['descricao']) === flChave($desc);
          if ((abs((float)$p['valor'] - $v) < 0.005 && ($mf || $md)) || ($mf && $md && $descDada !== '')) { $m = $p; $como = 'parecida'; break; } } }
      if ($m) {
        /* ---- a conta que já está no sistema: só o que a planilha traz e está diferente ---- */
        $id = (int)$m['id']; $usados[$id] = 1; $U = []; $mud = []; $dv = (string)$m['divisao'] !== ''; $nome = $nome !== '' ? $nome : ((string)$m['fornecedor'] ?: (string)$m['descricao']);
        if (abs((float)$m['valor'] - $v) >= 0.005) {
          if ($dv && !$cod) $aviso($n, $nome, 'a conta está dividida entre as empresas: o valor fica como está (mude no sistema, ou use a planilha baixada daqui, com uma linha por parte)');
          else { $U['valor'] = $v; $mud[] = 'valor ' . apBrl((float)$m['valor']) . ' → ' . apBrl($v); } }
        if ($descDada !== '' && $descDada !== (string)$m['descricao']) { $U['descricao'] = $descDada; $mud[] = 'descrição “' . $descDada . '”'; }
        if ($forn !== '' && flChave($forn) !== flChave((string)$m['fornecedor'])) { $U['fornecedor_id'] = $forn; $mud[] = 'fornecedor ' . ((string)$m['fornecedor'] !== '' ? (string)$m['fornecedor'] . ' → ' : '') . $forn; }
        if ($venc !== '' && $venc !== (string)$m['vencimento']) { $U['vencimento'] = $venc; $U['data'] = $venc; $mud[] = 'vencimento ' . apBr((string)$m['vencimento']) . ' → ' . apBr($venc); }
        if (!$dv) { if ($f !== '' && $f !== (string)$m['filial']) { $U['filial'] = $f; $mud[] = 'empresa ' . $f; } if ($s !== '' && $s !== (string)$m['segmento']) { $U['segmento'] = $s; $mud[] = 'segmento ' . $s; } }
        elseif (($f !== '' && $f !== (string)$m['filial']) || ($s !== '' && $s !== (string)$m['segmento'])) { if ($cod) { if ($f !== '' && $f !== (string)$m['filial']) { $U['filial'] = $f; $mud[] = 'empresa ' . $f; } if ($s !== '' && $s !== (string)$m['segmento']) { $U['segmento'] = $s; $mud[] = 'segmento ' . $s; } } }
        if ($g !== '' && $g !== (string)$m['grupo']) { $U['grupo'] = $g; $mud[] = 'grupo ' . $g; }
        if ($c !== '' && $c !== (string)$m['centro']) { $U['centro'] = $c; $mud[] = 'centro de custo ' . $c; }
        if ($fo !== '' && $fo !== (string)$m['forma']) { $U['forma'] = $fo; $mud[] = 'forma ' . FL_FORMAS_PAG[$fo]; }
        if ($obs !== '' && $obs !== (string)$m['obs']) { $U['obs'] = $obs; $mud[] = 'observações'; }
        if ($sit === 'pago' && (string)$m['situacao'] === 'aberto') { $pe = $pago !== '' ? $pago : min($venc !== '' ? $venc : ((string)$m['vencimento'] ?: (string)$m['data']), $hoje);
          $U['situacao'] = 'pago'; $U['pago_em'] = $pe; $mud[] = 'paga em ' . apBr($pe) . ($dv && !$cod ? ' (com as outras partes da conta dividida)' : ''); $o['nPagas']++; }
        elseif ($sit === 'aberto' && (string)$m['situacao'] === 'pago') $aviso($n, $nome, 'na planilha está a pagar, mas no sistema já está paga: continua paga (para desfazer, abra a conta no sistema)');
        elseif ($sit === 'pago' && $pago !== '' && $pago !== (string)$m['pago_em']) { $U['pago_em'] = $pago; $mud[] = 'pago em ' . apBr((string)$m['pago_em']) . ' → ' . apBr($pago);
          if ((string)$m['vencimento'] === '' && $venc === '') $U['data'] = $pago; }
        if (!$U) { $o['iguais']++; if (!$previa && $como === 'parecida' && (string)$m['chave'] === '') $db->prepare('UPDATE fin_lanc SET chave = ? WHERE id = ?')->execute([$chave, $id]); continue; }
        $o['nAtual']++; if (count($o['atualizadas']) < 300) $o['atualizadas'][] = ['l' => $n, 'id' => $id, 'desc' => $nome, 'mud' => $mud];
        if ($previa) continue;
        if (isset($U['fornecedor_id'])) $U['fornecedor_id'] = fnResolve(['fornecedor' => $U['fornecedor_id']], $eu);
        if ($como === 'parecida' && (string)$m['chave'] === '') $U['chave'] = $chave;
        $db->prepare('UPDATE fin_lanc SET ' . implode(', ', array_map(fn($k) => "$k = ?", array_keys($U))) . ', alterado_por = ?, alterado_em = ? WHERE id = ?')->execute(array_merge(array_values($U), [$quem, agora(), $id]));
        /* 3.62: a conta dividida paga pela planilha (sem o código de cada parte): as outras partes ficam pagas junto */
        if (isset($U['situacao']) && $dv && !$cod) $db->prepare("UPDATE fin_lanc SET situacao = 'pago', pago_em = ?, alterado_por = ?, alterado_em = ? WHERE divisao = ? AND id != ? AND tipo = 'despesa' AND situacao = 'aberto' AND removido_em IS NULL")
          ->execute([$U['pago_em'], $quem, agora(), (string)$m['divisao'], $id]);
        $boas[] = ['tipo' => 'despesa', 'centro' => $U['centro'] ?? ''];
        continue;
      }
      /* ---- a conta nova ---- */
      if ($cod) { $erro($n, "o código PS-$cod não é de uma conta do sistema"); continue; }
      if ($fil !== '' && $f === '') $aviso($n, $nome, "a empresa “{$fil}” não está na lista do sistema: a conta entra sem empresa");
      $fid = $forn !== '' ? fnAcha($forn) : null; $F = null;
      if ($fid) { $fornG->execute([$fid]); $F = $fornG->fetch() ?: null; } elseif ($forn !== '' && !isset($fornN[flChave($forn)])) { $fornN[flChave($forn)] = 1; $o['fornNovos']++; }
      if ($g === '' && $F) $g = $daLista((string)$F['grupo'], 'grupo');
      if ($g === '') $g = in_array('Custo Fixo', $L['grupo'], true) ? 'Custo Fixo' : (string)($L['grupo'][0] ?? 'Custo Fixo');
      if ($c === '' && $F) $c = flCanon((string)$F['centro'], $L['centro']);
      $st = $sit === 'pago' ? 'pago' : 'aberto';
      $r = flLinha(['data' => $ref, 'valor' => $v, 'filial' => $f, 'segmento' => $s, 'descricao' => $desc, 'grupo' => $g, 'centro' => $c, 'forma' => $fo, 'obs' => $obs, 'situacao' => $st,
        'vencimento' => $venc !== '' ? $venc : $ref, 'pago_em' => $pago !== '' ? $pago : min($ref, $hoje)], 'despesa', $L);
      if (isset($r['erro'])) { $erro($n, mb_strtolower(rtrim($r['erro'], '.'))); continue; }
      $o['nNovas']++; if (count($o['novas']) < 300) $o['novas'][] = ['l' => $n, 'desc' => $desc, 'forn' => $forn !== $desc ? $forn : '', 'venc' => $r['vencimento'], 'valor' => $v, 'sit' => $st];
      if ($previa) continue;
      $r['fornecedor_id'] = $forn !== '' ? fnResolve(['fornecedor' => $forn], $eu) : null;
      $ins->execute(array_merge(array_map(fn($k) => $r[$k], FL_CAMPOS), [$chave, $lote, $quem, agora()])); $usados[(int)$db->lastInsertId()] = 1; $boas[] = $r;
    }
    /* 3.62: "a planilha que eu mandar tem que substituir essa": as contas que vieram de um Excel anterior e não estão nesta planilha saem
       do sistema (ficam registradas como tiradas e podem voltar numa planilha depois); as lançadas à mão e as divididas entre as empresas
       não mudam. As que continuam passam a ser desta importação. */
    $q = $db->prepare(FL_SEL . " WHERE l.origem = 'planilha_ap' AND l.lote != ? AND l.removido_em IS NULL AND l.tipo = 'despesa' AND l.divisao = '' ORDER BY l.vencimento, l.id"); $q->execute([$lote]);
    $sai = []; $fica = [];
    foreach ($q->fetchAll() as $r) { $o['anteriores']++; $rid = (int)$r['id']; if (isset($usados[$rid])) { $fica[] = $rid; continue; }
      $sai[] = $rid; $o['nSaem']++; $o['vSaem'] = round($o['vSaem'] + (float)$r['valor'], 2); $fn = (string)$r['fornecedor']; $ds = (string)$r['descricao'];
      if (count($o['saem']) < 300) $o['saem'][] = ['id' => $rid, 'desc' => $fn !== '' && flChave($fn) !== flChave($ds) ? "$fn · $ds" : $ds, 'venc' => (string)$r['vencimento'], 'valor' => round((float)$r['valor'], 2), 'sit' => (string)$r['situacao']]; }
    if (!$previa) {
      foreach (array_chunk($fica, 400) as $c) $db->prepare('UPDATE fin_lanc SET lote = ? WHERE id IN (' . implode(', ', array_fill(0, count($c), '?')) . ')')->execute(array_merge([$lote], $c));
      if ($subst) foreach (array_chunk($sai, 400) as $c) { $u = $db->prepare("UPDATE fin_lanc SET removido_em = ?, removido_por = ?, chave = '' WHERE removido_em IS NULL AND id IN (" . implode(', ', array_fill(0, count($c), '?')) . ')');
        $u->execute(array_merge([agora(), $quem], $c)); $o['saiu'] += $u->rowCount(); }
    }
    if ($previa) $db->rollBack(); else $db->commit();
  } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
  if (!$previa && $boas) flAprende($boas);
  return $o;
}

/* ---------- o painel financeiro do mês ---------- */
function flPainel(array $in): array {
  flPreparar(); $db = db(); $mes = preg_match('/^\d{4}-\d{2}$/', (string)($in['mes'] ?? '')) ? (string)$in['mes'] : substr(flHoje(), 0, 7);
  $ant = substr(flMaisMeses($mes . '-01', -1), 0, 7);
  $soma = function (string $m) use ($db) {
    $q = $db->prepare("SELECT tipo, (tipo = 'despesa' AND (grupo = ? OR segmento = ? OR filial = ?)) inv, COALESCE(SUM(valor), 0) v, COUNT(*) n FROM fin_lanc WHERE removido_em IS NULL AND substr(data, 1, 7) = ? GROUP BY tipo, inv");
    $q->execute([FL_INVEST, FL_INVEST, FL_INVEST, $m]); $o = ['receita' => 0.0, 'despesa' => 0.0, 'inv' => 0.0, 'recebimento' => 0.0, 'rede' => 0.0, 'n' => 0];
    foreach ($q->fetchAll() as $r) { $k = $r['tipo'] === 'despesa' && (int)$r['inv'] ? 'inv' : (string)$r['tipo']; if (isset($o[$k])) $o[$k] = round($o[$k] + (float)$r['v'], 2); $o['n'] += (int)$r['n']; }
    $o['resultado'] = round($o['receita'] - $o['despesa'], 2); return $o; };
  $q = $db->prepare("SELECT CAST(substr(data, 9, 2) AS INTEGER) d, tipo, COALESCE(SUM(valor), 0) v FROM fin_lanc WHERE removido_em IS NULL AND substr(data, 1, 7) = ? AND tipo IN ('receita', 'despesa')
      AND NOT (tipo = 'despesa' AND (grupo = ? OR segmento = ? OR filial = ?)) GROUP BY d, tipo"); $q->execute([$mes, FL_INVEST, FL_INVEST, FL_INVEST]);
  $dias = []; foreach ($q->fetchAll() as $r) $dias[] = [(int)$r['d'], (string)$r['tipo'], round((float)$r['v'], 2)];
  $S = apSomas(); $s7 = date('Y-m-d', strtotime($S['hoje'] . ' 12:00:00 +7 days'));
  $q = $db->prepare(FL_SEL . " WHERE l.removido_em IS NULL AND l.tipo = 'despesa' AND l.situacao = 'aberto' AND l.vencimento <= ? ORDER BY l.vencimento, l.id LIMIT 8"); $q->execute([$s7]); $prox = flComDiv(array_map('flPublico', $q->fetchAll()));
  $q = $db->prepare("SELECT COALESCE(f.nome, 'Sem fornecedor') nome, l.fornecedor_id id, ROUND(SUM(l.valor), 2) v, COUNT(*) n FROM fin_lanc l LEFT JOIN fin_fornecedores f ON f.id = l.fornecedor_id
      WHERE l.removido_em IS NULL AND l.tipo = 'despesa' AND substr(l.data, 1, 7) = ? AND l.fornecedor_id IS NOT NULL GROUP BY l.fornecedor_id ORDER BY v DESC LIMIT 6"); $q->execute([$mes]);
  $forn = array_map(fn($r) => ['id' => (int)$r['id'], 'nome' => (string)$r['nome'], 'v' => (float)$r['v'], 'n' => (int)$r['n']], $q->fetchAll());
  $q = $db->prepare("SELECT CASE WHEN centro = '' THEN 'Sem centro de custo' ELSE centro END c, ROUND(SUM(valor), 2) v FROM fin_lanc WHERE removido_em IS NULL AND tipo = 'despesa' AND substr(data, 1, 7) = ?
      AND NOT (grupo = ? OR segmento = ? OR filial = ?) GROUP BY c ORDER BY v DESC LIMIT 6"); $q->execute([$mes, FL_INVEST, FL_INVEST, FL_INVEST]);
  $cen = array_map(fn($r) => ['nome' => (string)$r['c'], 'v' => (float)$r['v']], $q->fetchAll());
  $q = $db->query(FL_SEL . " WHERE l.removido_em IS NULL AND l.origem = 'manual' ORDER BY CASE WHEN l.alterado_em > l.criado_em THEN l.alterado_em ELSE l.criado_em END DESC, l.id DESC LIMIT 6"); $ult = array_map('flPublico', $q->fetchAll());
  return ['mes' => $mes, 'atual' => $soma($mes), 'anterior' => $soma($ant), 'dias' => $dias, 'apagar' => $S, 'proximas' => $prox, 'fornecedores' => $forn, 'centros' => $cen, 'ultimos' => $ult];
}

/* ---------- planilhas ---------- */
function plColunas($cols): array {
  if (!is_array($cols) || !$cols) falha('A planilha precisa de pelo menos uma coluna.'); if (count($cols) > 40) falha('No máximo 40 colunas.');
  $o = []; $ids = [];
  foreach (array_values($cols) as $c) { $c = (array)$c; $id = (string)($c['id'] ?? ''); if (!preg_match('/^c\d{1,4}$/', $id) || isset($ids[$id])) falha('Coluna inválida.'); $ids[$id] = 1;
    $nome = flTxt($c['nome'] ?? '', 60); if ($nome === '') falha('Dê um nome a cada coluna.'); $tipo = in_array($c['tipo'] ?? '', PL_TIPOS, true) ? (string)$c['tipo'] : 'texto';
    $op = []; if ($tipo === 'lista') foreach ((array)($c['opcoes'] ?? []) as $v) { $v = flTxt($v, 60); if ($v !== '' && !in_array($v, $op, true) && count($op) < 80) $op[] = $v; }
    $o[] = ['id' => $id, 'nome' => $nome, 'tipo' => $tipo, 'opcoes' => $op, 'oculta' => !empty($c['oculta'])]; }
  return $o;
}
/* uma data em "2026-11-14" ou "14/11/2026" */
function plData($v): string { $s = trim((string)$v); if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $s, $m)) $s = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]); return flData($s); }
/* os valores de uma linha, conferidos coluna a coluna; devolve [dados, erro] (a linha vazia é um erro) */
function plDados(array $cols, $x): array {
  $x = is_array($x) ? $x : []; $o = [];
  foreach ($cols as $c) { $v = $x[$c['id']] ?? null; if ($v === null || (is_string($v) && trim($v) === '')) continue;
    if ($c['tipo'] === 'data') { $d = plData($v); if ($d === '') return [null, 'Confira a data em "' . $c['nome'] . '".']; $o[$c['id']] = $d; }
    elseif ($c['tipo'] === 'valor' || $c['tipo'] === 'numero') { $n = flNum($v); if ($n === null) return [null, 'Confira o número em "' . $c['nome'] . '".']; $o[$c['id']] = round($n, $c['tipo'] === 'valor' ? 2 : 4); }
    else $o[$c['id']] = flTxt(is_bool($v) ? ($v ? 'Sim' : 'Não') : $v, 500); }
  return $o ? [$o, null] : [null, 'A linha está vazia.'];
}
/* os valores novos das colunas de lista entram nas opções (para escolher na próxima vez) */
function plAprende(array &$cols, array $linhas): bool {
  $mudou = false; foreach ($cols as &$c) { if ($c['tipo'] !== 'lista') continue; foreach ($linhas as $l) { $v = $l[$c['id']] ?? ''; if ($v !== '' && !in_array($v, $c['opcoes'], true) && count($c['opcoes']) < 80) { $c['opcoes'][] = $v; $mudou = true; } } } unset($c);
  return $mudou;
}
function plPega(int $id): array {
  flPreparar(); $q = db()->prepare('SELECT * FROM fin_planilhas WHERE id = ? AND removido_em IS NULL'); $q->execute([$id]); $p = $q->fetch(); if (!$p) falha('Planilha não encontrada.', 404);
  $p['colunas'] = json_decode((string)$p['colunas'], true) ?: []; return $p;
}
function plPublico(array $p, ?int $n = null): array {
  return ['id' => (int)$p['id'], 'nome' => (string)$p['nome'], 'colunas' => $p['colunas'], 'arquivo' => (string)$p['arquivo'], 'criado_por' => (string)$p['criado_por'], 'criado_em' => (string)$p['criado_em'],
    'alterado_por' => (string)$p['alterado_por'], 'alterado_em' => (string)$p['alterado_em']] + ($n === null ? [] : ['n' => $n]);
}
function plListar(): array {
  flPreparar(); $L = db()->query("SELECT p.*, (SELECT COUNT(*) FROM fin_planilha_linhas l WHERE l.planilha_id = p.id AND l.removido_em IS NULL) n,
      (SELECT MAX(CASE WHEN l.alterado_em > l.criado_em THEN l.alterado_em ELSE l.criado_em END) FROM fin_planilha_linhas l WHERE l.planilha_id = p.id) ult FROM fin_planilhas p WHERE p.removido_em IS NULL ORDER BY p.id")->fetchAll();
  return ['planilhas' => array_map(function ($p) { $n = (int)$p['n']; $u = (string)($p['ult'] ?? ''); $p['colunas'] = json_decode((string)$p['colunas'], true) ?: []; return plPublico($p, $n) + ['ult' => max($u, (string)$p['alterado_em'], (string)$p['criado_em'])]; }, $L)];
}
function plInserir(int $pid, array &$cols, array $linhas, string $origem, array $eu): array {
  $db = db(); $ok = 0; $erros = []; $boas = [];
  $ins = $db->prepare('INSERT INTO fin_planilha_linhas (planilha_id, dados, origem, criado_por, criado_em) VALUES (?, ?, ?, ?, ?)');
  $db->beginTransaction();
  try { foreach ($linhas as $i => $x) { [$d, $e] = plDados($cols, $x); if ($e) { if (count($erros) < 20) $erros[] = ['linha' => (int)((is_array($x) ? ($x['_l'] ?? 0) : 0) ?: $i + 1), 'erro' => $e]; continue; }
      $ins->execute([$pid, json_encode($d, JSON_UNESCAPED_UNICODE), $origem, (string)$eu['nome'], agora()]); $ok++; $boas[] = $d; }
    if (plAprende($cols, $boas)) $db->prepare('UPDATE fin_planilhas SET colunas = ? WHERE id = ?')->execute([json_encode($cols, JSON_UNESCAPED_UNICODE), $pid]);
    $db->commit(); }
  catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
  return ['entrou' => $ok, 'erros' => count($linhas) - $ok, 'exemplos' => $erros];
}
function plCriar(array $in, array $eu): array {
  flPreparar(); $db = db(); $cols = plColunas($in['colunas'] ?? []); $linhas = (array)($in['linhas'] ?? []); if (count($linhas) > 2000) falha('Mande no máximo 2000 linhas por vez.');
  $nome = flTxt($in['nome'] ?? '', 80); if ($nome === '') { $n = (int)$db->query('SELECT COUNT(*) FROM fin_planilhas')->fetchColumn(); $nome = 'Planilha ' . ($n + 1); }
  $db->prepare('INSERT INTO fin_planilhas (nome, colunas, arquivo, criado_por, criado_em) VALUES (?, ?, ?, ?, ?)')->execute([$nome, json_encode($cols, JSON_UNESCAPED_UNICODE), flTxt($in['arquivo'] ?? '', 160), (string)$eu['nome'], agora()]);
  $id = (int)$db->lastInsertId(); $r = plInserir($id, $cols, $linhas, 'importada', $eu);
  return ['planilha' => plPublico(plPega($id))] + $r;
}
function plLinhasAdd(array $in, array $eu): array {
  $p = plPega((int)($in['id'] ?? 0)); $linhas = (array)($in['linhas'] ?? []); if (count($linhas) > 2000) falha('Mande no máximo 2000 linhas por vez.');
  $cols = $p['colunas']; return plInserir((int)$p['id'], $cols, $linhas, 'importada', $eu);
}
function plVer(array $in): array {
  $p = plPega((int)($in['id'] ?? 0));
  $q = db()->prepare('SELECT id, dados, origem, criado_por, criado_em, alterado_por, alterado_em FROM fin_planilha_linhas WHERE planilha_id = ? AND removido_em IS NULL ORDER BY id LIMIT 20000'); $q->execute([(int)$p['id']]);
  $L = array_map(fn($l) => ['id' => (int)$l['id'], 'd' => json_decode((string)$l['dados'], true) ?: (object)[], 'origem' => (string)$l['origem'], 'criado_por' => (string)$l['criado_por'], 'criado_em' => (string)$l['criado_em'],
    'alterado_por' => (string)$l['alterado_por'], 'alterado_em' => (string)$l['alterado_em']], $q->fetchAll());
  return ['planilha' => plPublico($p, count($L)), 'linhas' => $L];
}
function plLinhaSalvar(array $in, array $eu): array {
  $p = plPega((int)($in['planilha_id'] ?? 0)); $db = db(); $cols = $p['colunas']; [$d, $e] = plDados($cols, $in['dados'] ?? []); if ($e) falha($e);
  $id = (int)($in['id'] ?? 0);
  if ($id) { $q = $db->prepare('UPDATE fin_planilha_linhas SET dados = ?, alterado_por = ?, alterado_em = ? WHERE id = ? AND planilha_id = ? AND removido_em IS NULL'); $q->execute([json_encode($d, JSON_UNESCAPED_UNICODE), (string)$eu['nome'], agora(), $id, (int)$p['id']]);
    if (!$q->rowCount()) falha('Linha não encontrada.', 404); }
  else { $db->prepare("INSERT INTO fin_planilha_linhas (planilha_id, dados, origem, criado_por, criado_em) VALUES (?, ?, 'manual', ?, ?)")->execute([(int)$p['id'], json_encode($d, JSON_UNESCAPED_UNICODE), (string)$eu['nome'], agora()]); $id = (int)$db->lastInsertId(); }
  if (plAprende($cols, [$d])) $db->prepare('UPDATE fin_planilhas SET colunas = ? WHERE id = ?')->execute([json_encode($cols, JSON_UNESCAPED_UNICODE), (int)$p['id']]);
  $q = $db->prepare('SELECT * FROM fin_planilha_linhas WHERE id = ?'); $q->execute([$id]); $l = $q->fetch();
  return ['linha' => ['id' => $id, 'd' => json_decode((string)$l['dados'], true), 'origem' => (string)$l['origem'], 'criado_por' => (string)$l['criado_por'], 'criado_em' => (string)$l['criado_em'], 'alterado_por' => (string)$l['alterado_por'], 'alterado_em' => (string)$l['alterado_em']], 'colunas' => $cols];
}
function plLinhaRemover(array $in, array $eu): array {
  $p = plPega((int)($in['planilha_id'] ?? 0)); $q = db()->prepare('UPDATE fin_planilha_linhas SET removido_por = ?, removido_em = ? WHERE id = ? AND planilha_id = ? AND removido_em IS NULL');
  $q->execute([(string)$eu['nome'], agora(), (int)($in['id'] ?? 0), (int)$p['id']]); if (!$q->rowCount()) falha('Linha não encontrada.', 404); return [];
}
/* o nome e as colunas (renomear, mudar o tipo, pôr uma coluna nova, esconder); o que já foi lançado continua guardado */
function plSalvar(array $in, array $eu): array {
  $p = plPega((int)($in['id'] ?? 0)); $nome = array_key_exists('nome', $in) ? flTxt($in['nome'], 80) : (string)$p['nome']; if ($nome === '') falha('Dê um nome à planilha.');
  $cols = array_key_exists('colunas', $in) ? plColunas($in['colunas']) : $p['colunas'];
  db()->prepare('UPDATE fin_planilhas SET nome = ?, colunas = ?, alterado_por = ?, alterado_em = ? WHERE id = ?')->execute([$nome, json_encode($cols, JSON_UNESCAPED_UNICODE), (string)$eu['nome'], agora(), (int)$p['id']]);
  return ['planilha' => plPublico(plPega((int)$p['id']))];
}
function plRemover(array $in, array $eu): array {
  $p = plPega((int)($in['id'] ?? 0)); db()->prepare('UPDATE fin_planilhas SET removido_por = ?, removido_em = ? WHERE id = ?')->execute([(string)$eu['nome'], agora(), (int)$p['id']]); return [];
}

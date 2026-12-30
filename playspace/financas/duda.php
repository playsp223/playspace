<?php
/* =====================================================================
   Play Space 4.03: o Relatório Duda (o app da dona: playspace2.com.br/Duda)
   Pedido do dono: "um sistema de finanças para a Duda ... ela é a dona e tem que visualizar as informações do negócio ... o relatório
   que você me mandou, extrair exatamente ele, mês a mês ... e um PDF destrinchado com cada produto vendido, um gráfico com lucro e prejuízo".
   - Os números: os lançamentos das Finanças (a planilha do financeiro importada), as mesmas contas do relatório "Resultado e risco de cada
     unidade": as Festas ficam no Play, como na planilha (4.31; antes iam para Eventos Proprietário); o Escritório entra meio a meio no Play Morumbi e no Play Anália Franco;
     o Investimento fica fora; fixo e variável são os do Grupo (Custo Fixo; o resto é variável).
   - O PDF do relatório: as 4 páginas (o resultado e o risco, mês a mês, o risco de cada unidade, os números).
   - O PDF destrinchado: o mesmo, mais o lucro ou prejuízo de toda a Play Space mês a mês, cada item vendido (da planilha), cada produto
     vendido no sistema da loja (as vendas do Play Space), para onde foi o dinheiro e cada unidade mês a mês.
   O app (a pasta Duda) entra com o login das Finanças e pede estes números à API das Finanças (duda_dados e duda_pdf).
   4.05 (o dono: "não quero que importe esse histórico para o financeiro; importa para a Duda e que ele receba atualizações diárias,
   igual o sistema financeiro"): a planilha do financeiro fica só no app da Duda (a tabela duda_lanc, não entra nas Finanças). Depois
   do último dia da planilha, os números vêm sozinhos, todo dia: o faturamento das lojas (Play e Casa Tom) e dos eventos vem das vendas
   do sistema (cada unidade, cada tipo: recreação, pacote, produto, festa, carrinho); o custo vem das contas das Finanças (as despesas e
   as contas a pagar); o faturamento de fora das lojas (bolo, convites...) vem dos lançamentos das Finanças.
   ===================================================================== */

const DUDA_ORDEM = ['Play Morumbi', 'Play Anália Franco', 'Casa Tom Morumbi', 'Casa Tom Anália Franco', 'Evento Externo', 'Eventos Proprietário', 'Bolo', 'Play Lab'];
const DUDA_RISCO = ['baixo' => ['Baixo', '3F8F5E', 'DDEFE3'], 'medio' => ['Médio', 'A86A0A', 'FBECC8'], 'alto' => ['Alto', 'B8402A', 'F9D9D0'], 'pouco' => ['Pouco movimento', '6B655E', 'F4EDE2']];

/* a festa: o item com "festa" no faturamento do Play; o segmento Festas e o centro de custo "Festa…" do Play nas despesas */
function dudaFesta(string $t, string $s, string $d, string $c): bool {
  if ($s === 'Festas') return true;
  if ($s !== 'Play') return false;
  return $t === 'receita' ? mb_stripos($d, 'festa') !== false : strpos(mb_strtolower(trim($c)), 'festa') === 0;
}
function dudaUnidade(string $f, string $s, string $t, string $d, string $c): string {
  /* 4.23: "***" ou "-" na planilha é célula vazia (ex.: um investimento sem segmento virava a unidade "***") */
  if (preg_match('/^[\s*\-–—.]*$/u', $f)) $f = ''; if (preg_match('/^[\s*\-–—.]*$/u', $s)) $s = '';
  [$f, $s] = flLojaNorm($f, $s);   /* 5.00: a empresa "Casa Tom Morumbi" com o segmento Play é a Casa Tom Morumbi */
  /* 4.31 (o dono: "faz tudo igual à planilha ... se na planilha tiver, coloca dentro; se não, tira ... a festa entra para o faturamento do Play,
     mas num campo separado: festas representa tantos por cento do faturamento do Play"): as festas ficam no Play, como na planilha (o segmento
     Festas de uma unidade entra no Play dela). O app e o PDF mostram à parte quanto delas está dentro do Play (dudaModelo: festas.play). */
  if ($s === 'Festas' && in_array($f, FL_UNIDADES, true)) return 'Play ' . $f;
  if (in_array($s, FL_COM_LOCAL, true) && in_array($f, FL_UNIDADES, true)) return $s . ' ' . $f;
  return $s !== '' ? $s : ($f !== '' ? $f : 'Sem local');
}
/* as contas de um pedaço (uma unidade num mês, ou no período): o resultado, a margem, o ponto de equilíbrio e a folga antes do vermelho */
function dudaMed(float $fat, float $cf, float $cv): array {
  $desp = $cf + $cv; $res = $fat - $desp; $mc = $fat - $cv;
  return ['fat' => round($fat, 2), 'fixo' => round($cf, 2), 'var' => round($cv, 2), 'desp' => round($desp, 2), 'res' => round($res, 2), 'tem' => abs($fat) > 0.004 || abs($desp) > 0.004,
    'margem' => $fat > 0.004 ? $res / $fat : null, 'pe' => $fat > 0.004 && $mc > 0.004 ? $cf / ($mc / $fat) : null, 'folga' => $mc > 0.004 ? $res / $mc : null];
}
function dudaRisco(?float $folga, int $verm, float $fat, float $lim): string {
  if ($fat < $lim) return 'pouco';
  if ($folga === null || $folga < 0.10 || $verm >= 6) return 'alto';
  if ($folga < 0.25 || $verm >= 3) return 'medio';
  return 'baixo';
}
function dudaPeriodo(array $meses, int $mes): string {
  if ($mes) return FL_MESES[$mes - 1];
  if (!$meses) return 'sem lançamentos';
  $a = FL_MESES[$meses[0] - 1]; $b = FL_MESES[end($meses) - 1];
  return $a === $b ? $a : "$a a $b";
}
/* ---------- 4.05: a base da Duda (a planilha do financeiro, só aqui) e o que vem do sistema depois dela ---------- */
const DUDA_ITEM = ['recreacao' => 'Recreação', 'pacotes' => 'Pacote', 'produtos' => 'Prod', 'festa' => 'Festa', 'carrinhos' => 'Carrinho de bb', 'outros' => 'Outros'];
const DUDA_LOJA_SEG = ['Play', 'Casa Tom', 'Festas'];   /* o faturamento destes segmentos vem das vendas do sistema (não dos lançamentos) */
function dudaPreparar(): void {
  static $ok = false; if ($ok) return; $ok = true; flPreparar(); $db = db();
  $db->exec("CREATE TABLE IF NOT EXISTS duda_lanc (id INTEGER PRIMARY KEY, lote TEXT NOT NULL, tipo TEXT NOT NULL, data TEXT NOT NULL, descricao TEXT NOT NULL DEFAULT '',
    filial TEXT NOT NULL DEFAULT '', segmento TEXT NOT NULL DEFAULT '', grupo TEXT NOT NULL DEFAULT '', centro TEXT NOT NULL DEFAULT '', valor REAL NOT NULL DEFAULT 0,
    qtd_criancas INTEGER NOT NULL DEFAULT 0, qtd_vendas INTEGER NOT NULL DEFAULT 0, criado_por TEXT NOT NULL DEFAULT '', criado_em TEXT NOT NULL DEFAULT '',
    removido_por TEXT NOT NULL DEFAULT '', removido_em TEXT)");
  $db->exec('CREATE INDEX IF NOT EXISTS duda_lanc_ld ON duda_lanc (lote, data)');
  /* 4.23: os recebimentos e a Rede da planilha (a forma, a data após o fechamento) e a observação de cada linha */
  $cs = array_column($db->query('PRAGMA table_info(duda_lanc)')->fetchAll(), 'name');
  foreach (['forma', 'obs', 'data_fech'] as $c) if (!in_array($c, $cs, true)) { try { $db->exec("ALTER TABLE duda_lanc ADD COLUMN $c TEXT NOT NULL DEFAULT ''"); } catch (Throwable $e) { } }
}
/* 4.25 (o dono: "por que não entrou o que faturou na planilha? subiu as despesas, mas não subiu o que faturou ... o sistema da Duda atualiza
   diariamente igual o sistema da Play, só que tem que colocar a planilha também, que é o histórico"): o faturamento das lojas (Play, Casa Tom,
   Festas) vinha só das vendas do sistema, e o das Finanças ficava de fora (para não contar duas vezes). Só que a planilha do financeiro
   importada nas Finanças traz o faturamento de antes do sistema: até o último dia dela, ele entra; depois, as vendas do sistema. */
function dudaFinFim(): string {
  static $f = null; if ($f !== null) return $f;
  $q = db()->prepare("SELECT MAX(data) FROM fin_lanc WHERE removido_em IS NULL AND origem = 'planilha' AND tipo = 'receita' AND segmento IN (" . implode(', ', array_fill(0, count(DUDA_LOJA_SEG), '?')) . ')');
  $q->execute(DUDA_LOJA_SEG); return $f = (string)($q->fetchColumn() ?: '');
}
/* a planilha que vale (o lote, o primeiro e o último dia, quantas linhas, o arquivo, quem anexou e quando); [] = sem planilha */
function dudaBase(): array { $b = cfg('duda_base'); return is_array($b) && !empty($b['lote']) && !empty($b['fim']) ? $b : []; }
/* a unidade do sistema: a filial e o segmento ("Casa Tom Anália" = Anália Franco, Casa Tom; "Morumbi" = Morumbi, Play) */
function dudaUniLoja(string $nome): array {
  $n = flChave($nome); $seg = str_contains($n, 'casa tom') ? 'Casa Tom' : 'Play';
  return [str_contains($n, 'morumbi') ? 'Morumbi' : (str_contains($n, 'analia') ? 'Anália Franco' : flTxt($nome)), $seg];
}
/* as linhas do ano (no formato do flRel): a planilha até o último dia dela; depois, as vendas do sistema e as contas das Finanças */
function dudaRel(int $ano): array {
  dudaPreparar(); $db = db(); $B = dudaBase(); $de = "$ano-01-01"; $ate = "$ano-12-31"; $G = [];
  $fim = $B ? (string)$B['fim'] : '';
  $sel = "SELECT tipo, CAST(substr(data, 6, 2) AS INTEGER) m, CAST(substr(data, 9, 2) AS INTEGER) dia, filial, segmento, CASE WHEN tipo = 'receita' THEN descricao ELSE '' END d, grupo, centro,
      ROUND(SUM(valor), 2) v, COUNT(*) n, SUM(qtd_vendas) qv, SUM(qtd_criancas) qc FROM %s WHERE removido_em IS NULL AND tipo IN ('receita', 'despesa') AND data >= ? AND data <= ?%s
      GROUP BY tipo, m, dia, filial, segmento, d, grupo, centro";
  $poe = function (array $l) use (&$G) { $G[] = [(string)$l['tipo'], (int)$l['m'], (string)$l['filial'], (string)$l['segmento'], (string)$l['d'], (string)$l['grupo'], (string)$l['centro'], '',
    round((float)$l['v'], 2), (int)$l['n'], (int)$l['qv'], (int)$l['qc'], (int)($l['dia'] ?? 0)]; };
  /* 4.31 ("faz tudo igual à planilha"): a despesa sem data na planilha (as compras do cartão no fim) fica fora, como no resumo da planilha;
     com a data posta na planilha e a planilha anexada de novo, ela entra */
  if ($B && $de <= $fim) { $q = $db->prepare(sprintf($sel, 'duda_lanc', " AND lote = ? AND obs NOT LIKE '%%sem data na planilha%%'")); $q->execute([$de, min($ate, $fim), (string)$B['lote']]); foreach ($q->fetchAll() as $l) $poe($l); }
  $vivo = $B ? date('Y-m-d', strtotime($fim . ' 12:00:00 +1 day')) : $de; $vde = max($de, $vivo);
  if ($vde <= $ate) {
    /* as contas das Finanças (o custo) e o faturamento de fora das lojas */
    $hf = dudaFinFim(); $hist = $hf !== '' && $hf >= $vde ? min($hf, $ate) : '';   /* 4.25: o faturamento das lojas da planilha das Finanças até o último dia dela */
    $q = $db->prepare(sprintf($sel, 'fin_lanc', '')); $q->execute([$vde, $ate]);
    foreach ($q->fetchAll() as $l) if ((string)$l['tipo'] === 'despesa' || !in_array((string)$l['segmento'], DUDA_LOJA_SEG, true)
      || ($hist !== '' && sprintf('%04d-%02d-%02d', $ano, (int)$l['m'], (int)$l['dia']) <= $hist)) $poe($l);
    $sde = $hist !== '' ? date('Y-m-d', strtotime($hist . ' 12:00:00 +1 day')) : $vde;
    if ($sde <= $ate) foreach (dudaVendas($sde, $ano) as $l) $poe($l);   /* as vendas do sistema: cada unidade, cada tipo (o evento à parte) */
    foreach (dudaManuais($vde, $ate) as $x) { if ($x['t'] === 'festa' && $x['data'] < $sde) continue;   /* 5.02: o lançado no financeiro (a festa, como as vendas das lojas) */
      $poe(['tipo' => 'receita', 'm' => (int)substr($x['data'], 5, 2), 'dia' => (int)substr($x['data'], 8, 2), 'filial' => $x['filial'], 'segmento' => $x['segmento'], 'd' => $x['descricao'], 'grupo' => '', 'centro' => '',
        'v' => $x['valor'], 'n' => 1, 'qv' => 1, 'qc' => 0]); }
  }
  /* os anos: os da planilha e os do sistema depois dela */
  $A = [];
  if ($B) { $q = $db->prepare("SELECT DISTINCT CAST(substr(data, 1, 4) AS INTEGER) a FROM duda_lanc WHERE lote = ? AND removido_em IS NULL"); $q->execute([(string)$B['lote']]); foreach ($q->fetchAll() as $r) $A[(int)$r['a']] = 1; }
  $q = $db->prepare("SELECT DISTINCT CAST(substr(data, 1, 4) AS INTEGER) a FROM fin_lanc WHERE removido_em IS NULL AND tipo IN ('receita', 'despesa') AND data >= ?"); $q->execute([$B ? $vivo : '0000']); foreach ($q->fetchAll() as $r) $A[(int)$r['a']] = 1;
  $q = $db->prepare("SELECT DISTINCT CAST(substr(quando, 1, 4) AS INTEGER) a FROM vendas WHERE quando >= ? AND servico != ?"); $q->execute([$B ? $vivo . ' 00:00:00' : '0000', SERV_IMPORTADO]); foreach ($q->fetchAll() as $r) $A[(int)$r['a']] = 1;
  $anos = array_keys($A); rsort($anos);
  return ['ano' => $ano, 'g' => $G, 'anos' => $anos ?: [(int)date('Y')], 'base' => $B ? ['de' => (string)$B['de'], 'fim' => $fim, 'n' => (int)$B['n'], 'arquivo' => (string)($B['arquivo'] ?? ''),
    'por' => (string)($B['por'] ?? ''), 'em' => (string)($B['em'] ?? ''), 'nrec' => isset($B['nrec']) ? (int)$B['nrec'] : null, 'nrede' => isset($B['nrede']) ? (int)$B['nrede'] : null] : null, 'vivo' => $B ? $vivo : '',
    'fin' => dudaFinFim() > ($B ? $fim : '') ? dudaFinFim() : ''];
}
/* 5.02 (o dono: "preciso também ter como colocar o valor líquido no sistema pra Duda ver"; "não é no app da Duda: é no financeiro e tem que
   aparecer pra Duda"): as entradas lançadas à mão no financeiro (Fluxo de caixa e Controle de caixa, "+ Entrada"; fin_eventos_mov). A festa
   (no Play da loja dela), o bolo e os eventos contam no faturamento (o valor) e no recebido (o líquido; sem ele, o valor). A devolução de
   adiantamento não é faturamento. Como as vendas do sistema, só depois da planilha da Duda */
function dudaManuais(string $de, string $ate): array {
  if ($de > $ate || !function_exists('fxPreparar')) return []; fxPreparar(); $db = db();
  $nomes = []; foreach ($db->query('SELECT id, nome FROM unidades')->fetchAll() as $u) $nomes[(int)$u['id']] = (string)$u['nome'];
  $q = $db->prepare("SELECT * FROM fin_eventos_mov WHERE removido_em IS NULL AND tipo = 'entrada' AND ev_t IN ('festa', 'bolo', 'prop', 'ext') AND dia >= ? AND dia <= ? ORDER BY dia, id"); $q->execute([$de, $ate]);
  $L = [];
  foreach ($q->fetchAll() as $m) { $t = (string)$m['ev_t'];
    if ($t === 'ext') [$f, $sg, $d] = ['Evento Externo', 'Evento Externo', 'Evento'];
    elseif ($t === 'prop') [$f, $sg, $d] = ['Eventos Proprietário', 'Eventos Proprietário', 'Evento'];
    elseif ($t === 'bolo') [$f, $sg, $d] = ['Bolo', 'Bolo', 'Bolo'];
    else { [$f] = dudaUniLoja($nomes[(int)($m['unidade_id'] ?? 0)] ?? ''); $sg = 'Play'; $d = 'Festa'; }
    $v = round((float)$m['valor'], 2); $lq = $m['liquido'] !== null ? round((float)$m['liquido'], 2) : null; $nome = (string)$m['evento'];
    $L[] = ['t' => $t, 'data' => (string)$m['dia'], 'descricao' => $d, 'filial' => $f, 'segmento' => $sg, 'grupo' => '', 'centro' => '', 'valor' => $v, 'liq' => $lq, 'qv' => 1, 'qc' => 0,
      'forma' => (string)$m['forma'], 'obs' => 'lançado no financeiro' . ($nome !== '' ? ' · ' . $nome : '') . ($lq !== null ? ' · líquido ' . finBrl($lq) : ''), 'data_fech' => '', 'nome' => $nome,
      'u' => $m['unidade_id'] === null ? null : (int)$m['unidade_id']]; }
  return $L;
}
/* 4.23: as vendas do sistema de um dia em diante (até o fim do ano), somadas por dia, unidade e tipo (recreação, pacote, produto, festa...) */
function dudaVendas(string $vde, int $ano): array {
  $db = db();
  $nomes = []; foreach ($db->query('SELECT id, nome FROM unidades ORDER BY id')->fetchAll() as $u) $nomes[(int)$u['id']] = (string)$u['nome'];
  $q = $db->prepare("SELECT COALESCE(unidade_id, 0) u, CAST(substr(quando, 6, 2) AS INTEGER) mes, CAST(substr(quando, 9, 2) AS INTEGER) dia, servico s, (COALESCE(produto_id, 0) > 0) pr, alug a, minutos mi, auto au, voucher vo,
      COUNT(*) n, SUM(valor > 0.004 AND auto = 0) nr, COALESCE(SUM(valor), 0) v FROM vendas WHERE quando >= ? AND quando < ? AND servico != ?
      GROUP BY u, mes, dia, s, pr, a, (minutos > 0), auto, (voucher != ''), (CASE WHEN minutos > 0 THEN minutos ELSE 0 END)");
  $q->execute([$vde . ' 00:00:00', ($ano + 1) . '-01-01 00:00:00', SERV_IMPORTADO]); $S = [];
  foreach ($q->fetchAll() as $l) { $v = round((float)$l['v'], 2); if (abs($v) < 0.005) continue;
    $g = grupoDoCaixa(['s' => (string)$l['s'], 'pr' => (int)$l['pr'], 'a' => (string)$l['a'], 'm' => (int)$l['mi'], 'au' => (int)$l['au'], 'vo' => (string)$l['vo']]);
    if ($g === 'ev_ext') { $f = $sg = 'Evento Externo'; $d = 'Evento'; }
    elseif ($g === 'ev_prop') { $f = $sg = 'Eventos Proprietário'; $d = 'Evento'; }
    elseif ($g === 'ev_conv') { $f = $sg = 'Eventos Proprietário'; $d = 'Convite'; }   /* 4.58; 4.69 (o dono: "aquele convite do Mickey e da Minnie ... vai aparecer como eventos proprietários") */
    else { $u = (int)$l['u']; [$f, $sg] = dudaUniLoja($nomes[$u] ?? ($nomes ? reset($nomes) : '')); $d = DUDA_ITEM[$g] ?? 'Outros'; }
    $k = (int)$l['mes'] . '|' . (int)$l['dia'] . '|' . $f . '|' . $sg . '|' . $d; if (!isset($S[$k])) $S[$k] = ['tipo' => 'receita', 'm' => (int)$l['mes'], 'dia' => (int)$l['dia'], 'filial' => $f, 'segmento' => $sg, 'd' => $d, 'grupo' => '', 'centro' => '', 'v' => 0.0, 'n' => 0, 'qv' => 0, 'qc' => 0];
    $S[$k]['v'] += $v; $S[$k]['n'] += (int)$l['n']; $S[$k]['qv'] += (int)$l['nr']; }
  return array_values($S);
}
/* anexar a planilha (em partes de até 1.000 linhas; o fim troca a planilha anterior por esta) */
function dudaImportar(array $in, array $eu): array {
  dudaPreparar(); $db = db(); $lote = (string)($in['lote'] ?? ''); if (!preg_match('/^dl-[a-z0-9]{4,40}$/', $lote)) falha('Lote inválido.');
  $tipo = (string)($in['tipo'] ?? ''); if (!in_array($tipo, ['receita', 'despesa', 'recebimento', 'rede'], true)) falha('Tipo inválido.');   /* 4.23: os recebimentos e a Rede também */
  $linhas = (array)($in['linhas'] ?? []); if (count($linhas) > 1000) falha('Mande em partes de até 1.000 linhas.');
  $L = flListas(); $ok = 0; $erros = 0; $quem = (string)$eu['nome']; $em = agora();
  $ins = $db->prepare('INSERT INTO duda_lanc (lote, tipo, data, descricao, filial, segmento, grupo, centro, valor, qtd_criancas, qtd_vendas, criado_por, criado_em, forma, obs, data_fech) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
  $db->beginTransaction();
  try { foreach ($linhas as $x) { $r = flLinha(is_array($x) ? $x : [], $tipo, $L); if (isset($r['erro'])) { $erros++; continue; }
      $ins->execute([$lote, $tipo, $r['data'], $r['descricao'], $r['filial'], $r['segmento'], $r['grupo'], $r['centro'], $r['valor'], $r['qtd_criancas'], $r['qtd_vendas'], $quem, $em,
        (string)($r['forma'] ?? ''), (string)($r['obs'] ?? ''), (string)($r['data_fech'] ?? '')]); $ok++; }
    $db->commit(); } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
  return ['ok' => $ok, 'erros' => $erros];
}
function dudaImportarFim(array $in, array $eu): array {
  dudaPreparar(); $db = db(); $lote = (string)($in['lote'] ?? ''); if (!preg_match('/^dl-[a-z0-9]{4,40}$/', $lote)) falha('Lote inválido.');
  $q = $db->prepare("SELECT MIN(data) de, MAX(data) fim, COUNT(*) n, SUM(tipo = 'receita') nr, SUM(tipo = 'despesa') nd FROM duda_lanc WHERE lote = ? AND removido_em IS NULL AND tipo IN ('receita', 'despesa')"); $q->execute([$lote]); $r = $q->fetch();
  if (!$r || !(int)$r['n']) falha('Nada chegou desta planilha. Tente de novo.');
  $q = $db->prepare("SELECT MAX(data) rfim, SUM(tipo = 'recebimento') nrec, SUM(tipo = 'rede') nrede FROM duda_lanc WHERE lote = ? AND removido_em IS NULL AND tipo IN ('recebimento', 'rede')"); $q->execute([$lote]); $rr = $q->fetch() ?: [];
  $db->prepare('UPDATE duda_lanc SET removido_por = ?, removido_em = ? WHERE lote != ? AND removido_em IS NULL')->execute([(string)$eu['nome'] . ' (planilha nova)', agora(), $lote]);
  $B = ['lote' => $lote, 'de' => (string)$r['de'], 'fim' => (string)$r['fim'], 'n' => (int)$r['n'], 'nr' => (int)$r['nr'], 'nd' => (int)$r['nd'],
    'rfim' => (string)($rr['rfim'] ?? ''), 'nrec' => (int)($rr['nrec'] ?? 0), 'nrede' => (int)($rr['nrede'] ?? 0),
    'arquivo' => mb_substr(flTxt($in['arquivo'] ?? ''), 0, 120), 'por' => (string)$eu['nome'], 'em' => agora()];
  $db->prepare("INSERT OR REPLACE INTO config (chave, valor) VALUES ('duda_base', ?)")->execute([json_encode($B, JSON_UNESCAPED_UNICODE)]);
  /* 4.25: as contas prontas da planilha (os lucros, o bruto x líquido, as metas) vão com ela; a planilha sem essas abas apaga as antigas */
  $R = dudaResumoLimpo($in['resumo'] ?? null);
  if ($R) $db->prepare("INSERT OR REPLACE INTO config (chave, valor) VALUES ('duda_resumo', ?)")->execute([json_encode(['lote' => $lote, 'R' => $R], JSON_UNESCAPED_UNICODE)]);
  else $db->prepare("DELETE FROM config WHERE chave = 'duda_resumo'")->execute();
  return ['base' => $B, 'resumo' => (bool)$R];
}
/* 4.25 (o dono: "importe os lucros também, e as informações que temos lá, da planilha; isso tem que estar num menu em cima"): as contas
   prontas da planilha, lidas no aparelho no anexar: a aba "Bruto x Líquido" (o faturamento bruto e o líquido, o fluxo de caixa, as
   despesas e o lucro ou prejuízo bruto e líquido de cada unidade, mês a mês) e a aba "Margem de Faturamento" (as despesas fixas e
   variáveis, as despesas previstas e as metas de lucro). Ficam como estão na planilha; aqui só se limpa o formato e o tamanho. */
function dudaNum($v): ?float { return (is_int($v) || is_float($v)) && is_finite((float)$v) ? round((float)$v, 6) : null; }
function dudaRot($v, int $n): string { return is_string($v) ? mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags($v))), 0, $n) : ''; }
function dudaResumoLimpo($r): ?array {
  if (!is_array($r)) return null;
  $bxl = [];
  foreach (array_slice(array_values((array)($r['bxl'] ?? [])), 0, 12) as $b) { if (!is_array($b)) continue;
    $c = []; foreach (array_slice(array_values((array)($b['c'] ?? [])), 0, 40) as $x) { $x = is_array($x) ? array_values($x) : []; $c[] = [dudaRot($x[0] ?? '', 60), dudaRot($x[1] ?? '', 30)]; }
    if (!$c) continue; $m = [];
    foreach ((array)($b['m'] ?? []) as $k => $v) { $k = (string)$k; if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $k) || count($m) >= 36 || !is_array($v)) continue; $v = array_values($v);
      $m[$k] = array_map(fn($i) => dudaNum($v[$i] ?? null), array_keys($c)); }
    if ($m) $bxl[] = ['t' => dudaRot($b['t'] ?? '', 80), 'c' => $c, 'm' => $m]; }
  $mg = [];
  foreach (array_slice(array_values((array)($r['margem'] ?? [])), 0, 80) as $b) { if (!is_array($b)) continue; $t = dudaRot($b['t'] ?? '', 80);
    if (isset($b['v'])) { $v = dudaNum($b['v']); if ($v !== null) $mg[] = ['t' => $t, 'v' => $v]; continue; }
    $c = array_map(fn($x) => dudaRot($x, 40), array_slice(array_values((array)($b['c'] ?? [])), 0, 14)); if (!$c) continue; $l = [];
    foreach (array_slice(array_values((array)($b['l'] ?? [])), 0, 40) as $x) { $x = is_array($x) ? array_values($x) : []; $v = is_array($x[1] ?? null) ? array_values($x[1]) : [];
      $l[] = [dudaRot($x[0] ?? '', 60), array_map(fn($i) => dudaNum($v[$i] ?? null), array_keys($c))]; }
    if ($l) $mg[] = ['t' => $t, 'c' => $c, 'l' => $l]; }
  if (!$bxl && !$mg) return null;
  $R = ['bxl' => $bxl, 'margem' => $mg, 'formula' => !empty($r['formula'])];
  return strlen((string)json_encode($R)) <= 600000 ? $R : null;
}
function dudaPlanilha(): array {
  $B = dudaBase(); $p = cfg('duda_resumo');
  if (!$B || !is_array($p) || (string)($p['lote'] ?? '') !== (string)$B['lote'] || !is_array($p['R'] ?? null)) return ['planilha' => null];
  return ['planilha' => ['R' => $p['R'], 'arquivo' => (string)($B['arquivo'] ?? ''), 'por' => (string)($B['por'] ?? ''), 'em' => (string)($B['em'] ?? '')]];
}
/* o modelo: ano (e o mês: 0 = o ano todo; com o mês, os números grandes são do mês e os gráficos vão de janeiro até ele) */
function dudaModelo(array $in): array {
  $ano = (int)($in['ano'] ?? date('Y')); if ($ano < 2000 || $ano > 2100) falha('Escolha o ano.');
  $mes = (int)($in['mes'] ?? 0); if ($mes < 0 || $mes > 12) $mes = 0;
  $R = dudaRel($ano);   /* 4.05: a planilha da Duda e, depois dela, o sistema */
  $so = array_values(array_filter((array)($in['unidades'] ?? []), 'is_string'));   /* 4.23: as unidades escolhidas no app ([] = todas) */
  $vale = fn(string $u) => !in_array($u, DUDA_FORA, true) && (!$so || in_array($u, $so, true));
  $V = []; $inv = array_fill(1, 12, 0.0); $esc = []; $FE = ['receita' => 0.0, 'despesa' => 0.0]; $FP = []; $IT = []; $DS = []; $temMes = [];
  $soma = function (string $u, int $m, string $k, float $v) use (&$V) { if (!isset($V[$u][$m])) $V[$u][$m] = ['fat' => 0.0, 'fixo' => 0.0, 'var' => 0.0]; $V[$u][$m][$k] += $v; };
  foreach ($R['g'] as [$t, $m, $f, $s, $d, $g, $c, $fo, $v, $n, $qv, $qc]) {
    if ($m < 1 || $m > 12 || ($t !== 'receita' && $t !== 'despesa')) continue;
    $temMes[$m] = true; if ($mes && $m > $mes) continue;
    $foco = !$mes || $m === $mes;
    $u = dudaUnidade($f, $s, $t, $d, $c);
    $inv1 = $t === 'despesa' && ($g === FL_INVEST || $s === FL_INVEST || $f === FL_INVEST);
    if (!$inv1 && !$vale($u) && !($u === 'Escritório' && $t === 'despesa' && ($vale('Play Morumbi') || $vale('Play Anália Franco')))) continue;
    if ($inv1 && $so && !in_array($u, $so, true)) continue;
    if ($foco && in_array($f, FL_UNIDADES, true) && dudaFesta($t, $s, $d, $c)) { $FE[$t] += $v; if ($t === 'receita') $FP[$u] = ($FP[$u] ?? 0.0) + $v; }   /* 4.31: as festas de cada Play */
    if ($t === 'receita') {
      $soma($u, $m, 'fat', $v);
      if ($foco) { $nm = $d !== '' ? $d : 'Sem sub item'; $k = $u . '|' . $nm; if (!isset($IT[$k])) $IT[$k] = ['u' => $u, 'item' => $nm, 'v' => 0.0, 'qv' => 0, 'qc' => 0, 'n' => 0];
        $IT[$k]['v'] += $v; $IT[$k]['qv'] += $qv; $IT[$k]['qc'] += $qc; $IT[$k]['n'] += $n; }
      continue;
    }
    if ($g === FL_INVEST || $s === FL_INVEST || $f === FL_INVEST) { $inv[$m] += $v; continue; }
    $k = $g === 'Custo Fixo' ? 'fixo' : 'var';
    if ($u === 'Escritório') { $esc[$m] = ($esc[$m] ?? 0) + $v; foreach (['Play Morumbi', 'Play Anália Franco'] as $pp) if ($vale($pp)) $soma($pp, $m, $k, $v / 2); }
    else $soma($u, $m, $k, $v);
    if ($foco) { $cc = trim($c) !== '' ? trim($c) : 'Sem centro de custo'; $kk = $u . '|' . $cc . '|' . $k; if (!isset($DS[$kk])) $DS[$kk] = ['u' => $u, 'centro' => $cc, 'tipo' => $k, 'v' => 0.0, 'n' => 0];
      $DS[$kk]['v'] += $v; $DS[$kk]['n'] += $n; }
  }
  $meses = []; for ($m = 1; $m <= ($mes ?: 12); $m++) { foreach ($V as $x) if (isset($x[$m])) { $meses[] = $m; break; } }
  if ($mes && !in_array($mes, $meses, true)) { $meses[] = $mes; sort($meses); }
  $foco = $mes ? [$mes] : $meses;
  $ord = array_keys($V); usort($ord, function ($a, $b) { $ia = array_search($a, DUDA_ORDEM, true); $ib = array_search($b, DUDA_ORDEM, true); $ia = $ia === false ? 99 : $ia; $ib = $ib === false ? 99 : $ib; return $ia <=> $ib ?: strcmp($a, $b); });
  $lim = count($foco) === 1 ? 1000.0 : 5000.0; $U = [];
  foreach ($ord as $u) {
    $M = []; foreach ($meses as $m) { $x = $V[$u][$m] ?? ['fat' => 0.0, 'fixo' => 0.0, 'var' => 0.0]; $M[$m] = dudaMed($x['fat'], $x['fixo'], $x['var']); }
    $s = ['fat' => 0.0, 'fixo' => 0.0, 'var' => 0.0]; foreach ($foco as $m) foreach ($s as $k => $_) $s[$k] += $V[$u][$m][$k] ?? 0.0;
    $A = dudaMed($s['fat'], $s['fixo'], $s['var']);
    $ativos = array_values(array_filter($meses, fn($m) => $M[$m]['tem'])); if (!$ativos) continue;
    $A['vermelhos'] = count(array_filter($ativos, fn($m) => $M[$m]['res'] < -0.004)); $A['verdes'] = count(array_filter($ativos, fn($m) => $M[$m]['res'] > 0.004)); $A['ativos'] = count($ativos);
    $af = count(array_filter($foco, fn($m) => isset($M[$m]) && $M[$m]['tem']));
    $A['pe_mes'] = $A['pe'] !== null && $af ? $A['pe'] / $af : null; $A['fat_mes'] = $af ? $A['fat'] / $af : 0.0;
    $A['risco'] = dudaRisco($A['folga'], $A['vermelhos'], $A['fat'], $lim);
    $U[] = ['u' => $u, 'M' => $M, 'A' => $A];
  }
  $tot = ['fat' => 0.0, 'fixo' => 0.0, 'var' => 0.0]; foreach ($U as $x) foreach ($tot as $k => $_) $tot[$k] += $x['A'][$k];
  $T = dudaMed($tot['fat'], $tot['fixo'], $tot['var']); $TM = [];
  foreach ($meses as $m) { $s = ['fat' => 0.0, 'fixo' => 0.0, 'var' => 0.0]; foreach ($U as $x) foreach ($s as $k => $_) $s[$k] += $x['M'][$m][$k]; $TM[$m] = dudaMed($s['fat'], $s['fixo'], $s['var']); }
  $T['vermelhos'] = count(array_filter($meses, fn($m) => $TM[$m]['tem'] && $TM[$m]['res'] < -0.004)); $T['verdes'] = count(array_filter($meses, fn($m) => $TM[$m]['res'] > 0.004));
  $T['inv'] = round(array_sum(array_map(fn($m) => $inv[$m], $foco)), 2);
  $IT = array_values($IT); foreach ($IT as &$x) $x['v'] = round($x['v'], 2); unset($x); usort($IT, fn($a, $b) => $b['v'] <=> $a['v']);
  $DS = array_values($DS); foreach ($DS as &$x) $x['v'] = round($x['v'], 2); unset($x); usort($DS, fn($a, $b) => $b['v'] <=> $a['v']);
  $escF = 0.0; $escM = []; foreach ($foco as $m) if (!empty($esc[$m])) { $escF += $esc[$m]; $escM[] = $m; }
  /* 4.31: as festas dentro de cada Play (e dos dois juntos): o valor e quanto são do faturamento do Play */
  $PL = []; $pv = 0.0; $pf = 0.0;
  foreach ($U as $x) if (in_array($x['u'], ['Play Morumbi', 'Play Anália Franco'], true)) { $v = $FP[$x['u']] ?? 0.0; $pv += $v; $pf += $x['A']['fat'];
    $PL[] = ['u' => $x['u'], 'v' => round($v, 2), 'fat' => $x['A']['fat'], 'pct' => $x['A']['fat'] > 0.004 ? $v / $x['A']['fat'] : null]; }
  $FPT = $PL ? ['v' => round($pv, 2), 'fat' => round($pf, 2), 'pct' => $pf > 0.004 ? $pv / $pf : null, 'u' => $PL] : null;
  return ['ano' => $ano, 'mes' => $mes, 'meses' => $meses, 'foco' => $foco, 'periodo' => dudaPeriodo($meses, $mes), 'U' => $U, 'T' => $T, 'TM' => $TM,
    'itens' => $IT, 'despesas' => $DS, 'festas' => ['receita' => round($FE['receita'], 2), 'despesa' => round($FE['despesa'], 2), 'play' => $FPT], 'escritorio' => ['v' => round($escF, 2), 'meses' => $escM],
    'anos' => $R['anos'], 'comDados' => array_keys($temMes), 'gerado' => agora(), 'base' => $R['base'], 'vivo' => $R['vivo'], 'fin' => $R['fin'], 'so' => $so];
}
/* 4.31: a frase das festas no PDF: dentro do Play, como na planilha, com quanto são do faturamento de cada Play */
function dudaFestasPdf(array $X): array {
  $P = $X['festas']['play'] ?? null;
  if (!$P || abs((float)$P['v']) < 0.005) return [['Festas', true], [': ficam dentro do Play, como na planilha. Não tem festa nas unidades e no período escolhidos.']];
  $us = array_map(fn($x) => $x['u'] . ' ' . DudaPdf::brl($x['v']) . ($x['pct'] !== null ? ' (' . DudaPdf::pct($x['pct']) . ' do faturamento dele)' : ''), array_values(array_filter($P['u'], fn($x) => abs((float)$x['v']) >= 0.005)));
  return [['Festas', true], [': ficam dentro do Play, como na planilha, e aparecem à parte: ' . DudaPdf::brl($P['v']) . ($P['pct'] !== null ? ', ' . DudaPdf::pct($P['pct']) . ' do faturamento do Play' : '')
    . (count($P['u']) > 1 && $us ? ' (' . implode('; ', $us) . ')' : '') . '. É o item "Festa" do Play; os custos das festas também ficam no Play.']];
}
/* a tela do app: o modelo (sem a lista inteira das despesas; os itens, os 40 primeiros) */
/* de onde vêm os números (a frase do PDF e do app) */
function dudaFonte(array $X): string {
  $B = $X['base'] ?? null; $br = fn($d) => date('d/m/Y', strtotime($d . ' 12:00:00'));
  if (!$B && !empty($X['fin'])) return 'Até ' . $br($X['fin']) . ', o faturamento das lojas é o da planilha do financeiro (importada nas Finanças). Depois, vem sozinho das vendas do sistema, todo dia; o custo vem das contas das Finanças.';
  if (!$B) return 'Os números vêm sozinhos do sistema: o faturamento das vendas de cada unidade e o custo das contas das Finanças.';
  return 'Até ' . $br($B['fim']) . ', os números são da planilha do financeiro (anexada no app da Duda). Depois, vêm sozinhos do sistema, todo dia: o faturamento das vendas de cada unidade e o custo das contas das Finanças.';
}
function dudaDados(array $in): array {
  $X = dudaModelo($in); $X['nItens'] = count($X['itens']); $X['itens'] = array_slice($X['itens'], 0, 40); unset($X['despesas']);
  return $X;
}

/* ---------- 4.23: o cubo do ano e as linhas de cada número ----------
   O dono: "importe todos os dados ... separe o Play e a Casa Tom, cada um com o Morumbi e o Anália; quero ver cada um, todos juntos, e se eu
   quiser selecionar dois, eu seleciono ... tudo tem que ser destrinchável ... se eu clicar no lucro, eu tenho que ver o que foi vendido em
   pacote, avulso, produto ... se eu clicar em despesa, eu quero ver o que foi de despesa ... tem duas coisas com faturamento menorzinho,
   pode tirar" (o Bolo e o Play Lab).
   - O cubo: o ano somado por mês, dia, unidade e item (o faturamento), centro de custo e fixo/variável/investimento (as despesas) e forma
     (os recebimentos líquidos). O app escolhe as unidades, o mês e a semana sem voltar ao servidor.
   - As linhas: cada lançamento de um número (da planilha, das Finanças ou das vendas do sistema), com a data, a descrição e a observação.
   - As festas: as do sistema (Finanças → Festas), com o lucro real de cada uma. */
const DUDA_FORA = [];   /* 4.31: o Bolo e o Play Lab voltaram ("faz tudo igual à planilha"): a planilha conta os dois no total */
const DUDA_FORMAS = ['pix' => 'Pix', 'dinheiro' => 'Dinheiro', 'credito' => 'Crédito', 'debito' => 'Débito', 'link' => 'Link de pagamento'];
/* 0 = custo variável, 1 = custo fixo, 2 = investimento (à parte) */
function dudaKind(string $f, string $s, string $g): int { return ($g === FL_INVEST || $s === FL_INVEST || $f === FL_INVEST) ? 2 : ($g === 'Custo Fixo' ? 1 : 0); }
/* o último dia dos recebimentos da planilha (depois dele, os das Finanças) */
function dudaRFim(array $B): string {
  if (!$B) return '';
  if (isset($B['rfim'])) return (string)$B['rfim'];
  $q = db()->prepare("SELECT MAX(data) FROM duda_lanc WHERE lote = ? AND removido_em IS NULL AND tipo IN ('recebimento', 'rede')"); $q->execute([(string)$B['lote']]);
  return (string)($q->fetchColumn() ?: '');
}
function dudaCubo(array $in): array {
  $ano = (int)($in['ano'] ?? date('Y')); if ($ano < 2000 || $ano > 2100) falha('Escolha o ano.');
  $R = dudaRel($ano); $db = db(); $B = dudaBase();
  $U = []; $I = []; $C = []; $ix = function (array &$T, string $k): int { if (!isset($T[$k])) $T[$k] = count($T); return $T[$k]; };
  $F = []; $X = []; $tem = [];
  foreach ($R['g'] as $l) {
    [$t, $m, $f, $s, $d, $g, $c] = $l; $v = (float)$l[8]; $n = (int)$l[9]; $qv = (int)$l[10]; $qc = (int)$l[11]; $dia = (int)($l[12] ?? 0);
    if ($m < 1 || $m > 12) continue; $u = dudaUnidade($f, $s, $t, $d, $c);
    if ($t === 'receita') { if (in_array($u, DUDA_FORA, true)) continue; $tem[$m] = 1; $F[] = [$m, $dia, $ix($U, $u), $ix($I, $d !== '' ? $d : 'Sem sub item'), $v, $qv, $qc, $n]; continue; }
    if ($t !== 'despesa') continue;
    $k = dudaKind($f, $s, $g); if ($k !== 2 && in_array($u, DUDA_FORA, true)) continue; $tem[$m] = 1;
    $cc = trim($c) !== '' ? trim($c) : 'Sem centro de custo';
    if ($k === 2) $X[] = [$m, $dia, $ix($U, in_array($u, ['', 'Investimento', 'Sem local'], true) ? 'Investimento' : $u), $ix($C, $cc), 2, $v, $n, 0];
    elseif ($u === 'Escritório') { $h = round($v / 2, 2); foreach (['Play Morumbi' => $h, 'Play Anália Franco' => round($v - $h, 2)] as $pp => $vv) $X[] = [$m, $dia, $ix($U, $pp), $ix($C, $cc), $k, $vv, $n, 1]; }   /* meio a meio (4.23: a segunda metade é o que sobra, para a soma bater no centavo) */
    else $X[] = [$m, $dia, $ix($U, $u), $ix($C, $cc), $k, $v, $n, 0];
  }
  /* os recebimentos (o líquido, por forma) e a Rede: a planilha até o último dia dela; depois, as Finanças */
  $RC = []; $RD = []; $FO = array_keys(DUDA_FORMAS); $rfim = dudaRFim($B); $de = "$ano-01-01"; $ate = "$ano-12-31";
  $sel = "SELECT tipo, CAST(substr(data, 6, 2) AS INTEGER) m, CAST(substr(data, 9, 2) AS INTEGER) dia, data_fech df, filial, segmento, forma, ROUND(SUM(valor), 2) v, COUNT(*) n
    FROM %s WHERE removido_em IS NULL AND tipo IN ('recebimento', 'rede') AND data >= ? AND data <= ?%s GROUP BY tipo, m, dia, df, filial, segmento, forma";
  $poe = function (array $l) use (&$RC, &$RD, &$U, &$FO, $ix, $ano) {
    $m = (int)$l['m']; $v = round((float)$l['v'], 2); if ($m < 1 || $m > 12 || abs($v) < 0.005) return;
    if ((string)$l['tipo'] === 'rede') { $RD[] = [$m, (int)$l['dia'], (string)$l['filial'], $v]; return; }
    $u = dudaUnidade((string)$l['filial'], (string)$l['segmento'], 'recebimento', '', ''); if (in_array($u, DUDA_FORA, true)) return;
    $df = (string)$l['df']; $ya = (int)substr($df, 0, 4);
    $mf = $df === '' ? $m : ($ya === $ano ? (int)substr($df, 5, 2) : ($ya < $ano ? 0 : 13));   /* o mês da venda (a data após o fechamento) */
    $fo = (string)$l['forma']; $fi = array_search($fo, $FO, true); if ($fi === false) { $FO[] = $fo; $fi = count($FO) - 1; }
    $RC[] = [$m, (int)$l['dia'], $mf, $ix($U, $u), $fi, $v, (int)$l['n']]; };
  if ($B && $rfim !== '' && $de <= $rfim) { $q = $db->prepare(sprintf($sel, 'duda_lanc', ' AND lote = ?')); $q->execute([$de, min($ate, $rfim), (string)$B['lote']]); foreach ($q->fetchAll() as $l) $poe($l); }
  $rde = $rfim !== '' ? max($de, date('Y-m-d', strtotime($rfim . ' 12:00:00 +1 day'))) : $de;
  if ($rde <= $ate) { $q = $db->prepare(sprintf($sel, 'fin_lanc', '')); $q->execute([$rde, $ate]); foreach ($q->fetchAll() as $l) $poe($l);
    foreach (dudaManuais(max($rde, (string)($R['vivo'] ?: $rde)), $ate) as $x)   /* 5.02: o líquido do lançado no financeiro (sem ele, o valor) */
      $poe(['tipo' => 'recebimento', 'm' => (int)substr($x['data'], 5, 2), 'dia' => (int)substr($x['data'], 8, 2), 'df' => '', 'filial' => $x['filial'], 'segmento' => $x['segmento'], 'forma' => $x['forma'] !== '' ? $x['forma'] : 'outra',
        'v' => $x['liq'] ?? $x['valor'], 'n' => 1]); }
  $nomes = fn(array $T) => array_map('strval', array_keys($T));
  return ['ano' => $ano, 'anos' => $R['anos'], 'base' => $R['base'], 'vivo' => $R['vivo'], 'fin' => $R['fin'], 'rfim' => $rfim, 'gerado' => agora(),
    'U' => $nomes($U), 'I' => $nomes($I), 'C' => $nomes($C), 'fo' => $FO, 'FO' => array_map(fn($f) => DUDA_FORMAS[$f] ?? (FL_FORMAS[$f] ?? (FX_FORMAS[$f] ?? ($f === 'outra' ? 'Outra forma' : $f))), $FO),
    'F' => $F, 'X' => $X, 'R' => $RC, 'RD' => $RD, 'tem' => array_map('intval', array_keys($tem)), 'fora' => DUDA_FORA];
}
/* as linhas de um número: o tipo, as unidades, os meses, os dias (a semana) e o item, o centro de custo, o fixo/variável ou a forma */
function dudaLinhas(array $in): array {
  $ano = (int)($in['ano'] ?? 0); if ($ano < 2000 || $ano > 2100) falha('Escolha o ano.');
  $tipo = (string)($in['tipo'] ?? ''); if (!in_array($tipo, ['receita', 'despesa', 'recebimento', 'rede'], true)) falha('Tipo inválido.');
  dudaPreparar(); $db = db(); $B = dudaBase();
  $so = array_values(array_filter((array)($in['unidades'] ?? []), 'is_string'));
  $meses = array_values(array_unique(array_filter(array_map('intval', (array)($in['meses'] ?? [])), fn($m) => $m >= 1 && $m <= 12)));
  $d1 = max(1, (int)($in['d1'] ?? 1)); $d2 = min(31, (int)($in['d2'] ?? 31) ?: 31);
  $item = array_key_exists('item', $in) && $in['item'] !== null ? (string)$in['item'] : null; $centro = array_key_exists('centro', $in) && $in['centro'] !== null ? (string)$in['centro'] : null;
  $k = array_key_exists('k', $in) && $in['k'] !== null && $in['k'] !== '' ? (int)$in['k'] : null; $forma = array_key_exists('forma', $in) && $in['forma'] !== null ? (string)$in['forma'] : null;
  $filial = array_key_exists('filial', $in) && $in['filial'] !== null ? (string)$in['filial'] : null; $mf = array_key_exists('mf', $in) && $in['mf'] !== null ? (int)$in['mf'] : null;
  $mi = $meses ? min($meses) : 1; $ma = $meses ? max($meses) : 12; $de = sprintf('%04d-%02d-01', $ano, $mi); $ate = date('Y-m-t', strtotime(sprintf('%04d-%02d-01 12:00:00', $ano, $ma)));
  if ($mf !== null) { $de = "$ano-01-01"; $ate = ($ano + 1) . '-03-31'; }   /* o recebido de um mês de venda chega até uns meses depois */
  $okU = fn(string $u) => !in_array($u, DUDA_FORA, true) && (!$so || in_array($u, $so, true));
  $okD = function (string $d) use ($meses, $d1, $d2, $mf) { if ($mf !== null) return true; $m = (int)substr($d, 5, 2); $x = (int)substr($d, 8, 2); return (!$meses || in_array($m, $meses, true)) && $x >= $d1 && $x <= $d2; };
  $cols = 'data, descricao, filial, segmento, grupo, centro, valor, qtd_vendas qv, qtd_criancas qc, forma, obs, data_fech';
  $src = [];
  if ($tipo === 'receita' || $tipo === 'despesa') {
    $fim = $B ? (string)$B['fim'] : ''; $vivo = $B ? date('Y-m-d', strtotime($fim . ' 12:00:00 +1 day')) : $de;
    if ($B && $de <= $fim) { $q = $db->prepare("SELECT $cols FROM duda_lanc WHERE lote = ? AND removido_em IS NULL AND tipo = ? AND data >= ? AND data <= ? AND obs NOT LIKE '%sem data na planilha%' ORDER BY data, id");   /* 4.31: sem as despesas sem data (como no resumo da planilha) */
      $q->execute([(string)$B['lote'], $tipo, $de, min($ate, $fim)]); foreach ($q->fetchAll() as $l) $src[] = [$l, 'planilha']; }
    $vde = max($de, $vivo);
    if ($vde <= $ate) {
      $q = $db->prepare("SELECT $cols FROM fin_lanc WHERE removido_em IS NULL AND tipo = ? AND data >= ? AND data <= ? ORDER BY data, id"); $q->execute([$tipo, $vde, $ate]);
      $hf = dudaFinFim(); $hist = $hf !== '' && $hf >= $vde ? $hf : '';   /* 4.25: o faturamento das lojas da planilha das Finanças até o último dia dela */
      foreach ($q->fetchAll() as $l) if ($tipo === 'despesa' || !in_array((string)$l['segmento'], DUDA_LOJA_SEG, true)) $src[] = [$l, 'finanças'];
        elseif ($hist !== '' && (string)$l['data'] <= $hist) $src[] = [$l, 'planilha (Finanças)'];
      $sde = $hist !== '' ? max($vde, date('Y-m-d', strtotime($hist . ' 12:00:00 +1 day'))) : $vde;
      if ($tipo === 'receita' && $sde <= $ate) foreach (dudaVendas($sde, $ano) as $x) { $dt = sprintf('%04d-%02d-%02d', $ano, $x['m'], $x['dia']); if ($dt > $ate) continue;
        $src[] = [['data' => $dt, 'descricao' => $x['d'], 'filial' => $x['filial'], 'segmento' => $x['segmento'], 'grupo' => '', 'centro' => '', 'valor' => round($x['v'], 2), 'qv' => $x['qv'], 'qc' => 0,
          'forma' => '', 'obs' => $x['n'] . ' ' . ($x['n'] === 1 ? 'venda' : 'vendas') . ' no sistema', 'data_fech' => ''], 'sistema']; }
      if ($tipo === 'receita') foreach (dudaManuais($vde, $ate) as $x) if ($x['t'] !== 'festa' || $x['data'] >= $sde) $src[] = [$x, 'lançado no financeiro'];   /* 5.02 */
    }
  } else {
    $rfim = dudaRFim($B);
    if ($B && $rfim !== '' && $de <= $rfim) { $q = $db->prepare("SELECT $cols FROM duda_lanc WHERE lote = ? AND removido_em IS NULL AND tipo = ? AND data >= ? AND data <= ? ORDER BY data, id");
      $q->execute([(string)$B['lote'], $tipo, $de, min($ate, $rfim)]); foreach ($q->fetchAll() as $l) $src[] = [$l, 'planilha']; }
    $rde = $rfim !== '' ? max($de, date('Y-m-d', strtotime($rfim . ' 12:00:00 +1 day'))) : $de;
    if ($rde <= $ate) { $q = $db->prepare("SELECT $cols FROM fin_lanc WHERE removido_em IS NULL AND tipo = ? AND data >= ? AND data <= ? ORDER BY data, id"); $q->execute([$tipo, $rde, $ate]);
      foreach ($q->fetchAll() as $l) $src[] = [$l, 'finanças'];
      if ($tipo === 'recebimento') { $vv = $B ? date('Y-m-d', strtotime((string)$B['fim'] . ' 12:00:00 +1 day')) : $rde;   /* 5.02: o líquido do lançado no financeiro */
        foreach (dudaManuais(max($rde, $vv), $ate) as $x) $src[] = [array_merge($x, ['valor' => $x['liq'] ?? $x['valor'], 'forma' => $x['forma'] !== '' ? $x['forma'] : 'outra',
          'obs' => $x['liq'] !== null ? 'valor ' . finBrl($x['valor']) . ' · líquido (o que caiu no banco)' . ($x['nome'] !== '' ? ' · ' . $x['nome'] : '') : 'sem o líquido: entrou o valor' . ($x['nome'] !== '' ? ' · ' . $x['nome'] : '')]), 'lançado no financeiro']; } }
  }
  $L = []; $tot = 0.0;
  foreach ($src as [$l, $fonte]) {
    $dt = (string)$l['data']; if (!$okD($dt)) continue;
    $f = (string)$l['filial']; $s = (string)$l['segmento']; $d = (string)$l['descricao']; $g = (string)$l['grupo']; $c = trim((string)$l['centro']); $v = round((float)$l['valor'], 2);
    $nota = (string)$l['obs']; $onde = '';
    if ($tipo === 'rede') { if ($filial !== null && $f !== $filial) continue; if ($so && !array_filter($so, fn($u) => str_ends_with($u, $f))) continue; $onde = $f; }
    else {
      $u = dudaUnidade($f, $s, $tipo, $tipo === 'receita' ? $d : '', $c);
      if ($tipo === 'receita') { if (!$okU($u)) continue; if ($item !== null && ($d !== '' ? $d : 'Sem sub item') !== $item) continue; $onde = $u; }
      elseif ($tipo === 'despesa') {
        $kk = dudaKind($f, $s, $g); if ($k !== null && $kk !== $k) continue; if ($centro !== null && ($c !== '' ? $c : 'Sem centro de custo') !== $centro) continue;
        if ($kk === 2) { $ui = in_array($u, ['', 'Investimento', 'Sem local'], true) ? 'Investimento' : $u; if ($so && !in_array($ui, $so, true)) continue; $onde = $ui; }
        elseif ($u === 'Escritório') { $ps = array_values(array_filter(['Play Morumbi', 'Play Anália Franco'], $okU)); if (!$ps) continue;
          if (count($ps) === 1) { $h = round($v / 2, 2); $v = $ps[0] === 'Play Morumbi' ? $h : round($v - $h, 2); $onde = $ps[0] . ' (metade do Escritório)'; } else $onde = 'Escritório (meio a meio)'; }
        else { if (!$okU($u)) continue; $onde = $u; }
      } else {
        if (!$okU($u)) continue; if ($forma !== null && (string)$l['forma'] !== $forma) continue;
        if ($mf !== null) { $df = (string)$l['data_fech'] ?: $dt; if ((int)substr($df, 0, 4) !== $ano || (int)substr($df, 5, 2) !== $mf) continue; }
        $onde = $u; $d = DUDA_FORMAS[(string)$l['forma']] ?? (FX_FORMAS[(string)$l['forma']] ?? ((string)$l['forma'] === 'outra' ? 'Outra forma' : (string)$l['forma']));
        if ((string)$l['data_fech'] !== '' && (string)$l['data_fech'] !== $dt) $nota = trim('venda de ' . date('d/m/Y', strtotime((string)$l['data_fech'] . ' 12:00:00')) . ($nota !== '' ? ' · ' . $nota : ''));
      }
    }
    $L[] = [$dt, $d, $onde, $tipo === 'despesa' ? ($c !== '' ? $c : 'Sem centro de custo') : '', $v, (int)$l['qv'], (int)$l['qc'], $nota, $fonte, $tipo === 'despesa' ? $g : ''];
    $tot += $v;
  }
  $n = count($L); usort($L, fn($a, $b) => strcmp($a[0], $b[0]) ?: $b[4] <=> $a[4]);
  return ['linhas' => array_slice($L, 0, 3000), 'n' => $n, 'total' => round($tot, 2), 'cortou' => $n > 3000];
}
/* as festas do ano no sistema (Finanças → Festas): a data, a unidade, o valor, os custos e o lucro real de cada uma */
function dudaFestas(array $in): array {
  $ano = (int)($in['ano'] ?? 0); if ($ano < 2000 || $ano > 2100) falha('Escolha o ano.');
  if (!function_exists('fsListar')) return ['festas' => [], 'tem' => false];
  $nomes = []; foreach (unidades() as $u) $nomes[(int)$u['id']] = (string)$u['nome'];
  $L = []; $ate = (int)date('Y') === $ano ? (int)date('n') + 3 : 12;
  for ($m = 1; $m <= min(12, $ate); $m++) {
    $r = fsListar(['mes' => sprintf('%04d-%02d', $ano, $m)]);
    foreach ($r['festas'] as $f) { if (!empty($f['cancelada'])) continue;
      [$fi, $sg] = dudaUniLoja($nomes[(int)$f['u']] ?? ''); $uni = in_array($fi, FL_UNIDADES, true) ? $sg . ' ' . $fi : ($nomes[(int)$f['u']] ?? '');
      $L[] = ['data' => (string)$f['data'], 'hora' => (string)$f['hora'], 'tema' => (string)$f['tema'], 'aniv' => (string)$f['aniv'], 'u' => $uni, 'bruto' => (float)$f['bruto'],
        'liquido' => isset($f['liquido']) && $f['liquido'] !== null ? (float)$f['liquido'] : null, 'buffet' => $f['buffet'], 'salgados' => $f['salgados'], 'papelaria' => $f['papelaria'],
        'adiant' => $f['adiant'], 'retornado' => $f['retornado'], 'gasto' => (float)$f['gasto'], 'custos' => (float)$f['custos'], 'lucro' => (float)$f['lucro'], 'falta' => (bool)$f['falta'],
        'upgrades' => (float)($f['upgrades'] ?? 0), 'vendedora' => (string)$f['vendedora'], 'contratadas' => (int)$f['contratadas'], 'vieram' => (int)$f['vieram'],
        'formas' => array_map(fn($x) => ['nome' => (string)$x['nome'], 'v' => (float)$x['v']], (array)($f['formas'] ?? [])), 'formaTxt' => (string)($f['formaTxt'] ?? ''), 'imp' => !empty($f['imp'])]; }
  }
  return ['festas' => $L, 'tem' => true];
}

/* ---------- 4.69: os eventos. O dono: "no site da Duda tem que aparecer eventos proprietários e eventos externos faturado ... aquele convite
   do Mickey e da Minnie ... vai aparecer como eventos proprietários ... vai ter as despesas. Eu quero que você coloque um campo para as despesas
   desse evento. Porém, por enquanto a gente não lançou ainda". Cada evento do ano, com o que faturou e de onde veio:
   - o evento com convite (a lista de convidados: FESTA DO MICKEY, FESTA K-POP) é proprietário. Faturou a planilha do evento (o que os pais pagaram
     fora do sistema, a coluna do valor da planilha importada) mais os convites vendidos no sistema (o botão Convite);
   - o evento da tabela do gestor (EVENTO PROPRIETÁRIO e EVENTO EXTERNO no atendimento), pelo nome dele, no ano da venda;
   - o mesmo nome no mesmo ano e do mesmo tipo é um evento só. A entrada de R$ 0 na porta não é venda.
   As despesas do evento são lançadas aqui, no app da Duda (descrição e valor; tirar não apaga). Ficam só nesta tela: não mexem no relatório
   (o que for lançado nas Finanças continua entrando no relatório como sempre) ---------- */
function dudaEvPreparar(): void {
  static $ok = false; if ($ok) return; $ok = true; $db = db();
  $db->exec("CREATE TABLE IF NOT EXISTS duda_ev_desp (id INTEGER PRIMARY KEY AUTOINCREMENT, ev TEXT NOT NULL, ev_t TEXT NOT NULL DEFAULT 'prop', ev_nome TEXT NOT NULL DEFAULT '',
    ev_ano INTEGER NOT NULL DEFAULT 0, descricao TEXT NOT NULL DEFAULT '', valor REAL NOT NULL DEFAULT 0, criado_em TEXT NOT NULL, criado_por TEXT NOT NULL DEFAULT '',
    removido_em TEXT, removido_por TEXT NOT NULL DEFAULT '')");
  $db->exec('CREATE INDEX IF NOT EXISTS duda_ev_desp_ev ON duda_ev_desp (ev_ano, ev)');
}
function dudaEvChave(int $ano, string $t, string $nome): string { return $ano . '|' . ($t === 'ext' ? 'ext' : 'prop') . '|' . evNorm($nome); }
function dudaEventos(array $in): array {
  $ano = (int)($in['ano'] ?? 0); if ($ano < 2000 || $ano > 2100) falha('Escolha o ano.');
  dudaEvPreparar(); $db = db(); $E = [];
  $nomes = []; foreach ($db->query('SELECT id, nome FROM unidades ORDER BY id')->fetchAll() as $u) $nomes[(int)$u['id']] = (string)$u['nome'];
  $uniTxt = function (?int $u) use ($nomes): string { if ($u === null || !isset($nomes[$u])) return ''; [$fi, $sg] = dudaUniLoja($nomes[$u]); return in_array($fi, FL_UNIDADES, true) ? $sg . ' ' . $fi : $nomes[$u]; };
  $ev = function (int $a, string $t, string $nome, string $data, ?int $u) use (&$E, $uniTxt, $ano): ?string {
    if ($a !== $ano) return null; $k = dudaEvChave($a, $t, $nome);
    if (!isset($E[$k])) $E[$k] = ['k' => $k, 't' => $t, 'nome' => $nome, 'data' => $data, 'ate' => $data, 'u' => [], 'fora' => ['v' => 0.0, 'n' => 0, 'liq' => 0.0, 'nl' => 0], 'conv' => ['v' => 0.0, 'n' => 0], 'vend' => ['v' => 0.0, 'n' => 0], 'cx' => ['v' => 0.0, 'n' => 0, 'liq' => 0.0, 'nl' => 0], 'desp' => []];
    if ($data !== '' && ($E[$k]['data'] === '' || $data < $E[$k]['data'])) $E[$k]['data'] = $data; if ($data > $E[$k]['ate']) $E[$k]['ate'] = $data;
    $ut = $uniTxt($u); if ($ut !== '' && !in_array($ut, $E[$k]['u'], true)) $E[$k]['u'][] = $ut; return $k; };
  /* os eventos com convite: o dia da festa (sem data: o dia da primeira venda; nem isso: o ano de hoje, para lançar as despesas antes) */
  $CV = []; foreach ($db->query('SELECT * FROM convites ORDER BY ativo DESC, id DESC')->fetchAll() as $c) { $n = evNorm((string)$c['nome']); if (!isset($CV[$n])) $CV[$n] = $c; }
  $tot = "upper(trim(crianca)) IN ('SOMA', 'SOMAS', 'TOTAL', 'TOTAIS', 'SUBTOTAL', 'SUB TOTAL', 'TOTAL GERAL') AND trim(cpf) = '' AND trim(resp) = ''";
  $L = $db->query("SELECT evento, unidade_id u, COUNT(*) n, COALESCE(SUM(bruto), 0) v, SUM(liquido IS NOT NULL) nl, COALESCE(SUM(liquido), 0) liq, MIN(criado_em) c0
    FROM evento_lista WHERE ativo = 1 AND conv_venda IS NULL AND NOT ($tot) GROUP BY evento, unidade_id")->fetchAll();
  $V = $db->prepare("SELECT v.id, v.itens, v.valor, v.quando, v.unidade_id vu, l.evento, l.unidade_id lu FROM vendas v LEFT JOIN evento_lista l ON l.conv_venda = v.id WHERE v.servico = ? AND v.valor > 0.004");
  $V->execute([SERV_CONVITE]); $V = $V->fetchAll();
  $diaDe = function (string $nome, string $outra) use ($CV): string { $c = $CV[evNorm($nome)] ?? null; return $c && (string)($c['data'] ?? '') !== '' ? (string)$c['data'] : substr($outra, 0, 10); };
  $uniDe = function (string $nome, $u) use ($CV): ?int { $c = $CV[evNorm($nome)] ?? null; return $c && $c['unidade_id'] !== null ? (int)$c['unidade_id'] : ($u !== null ? (int)$u : null); };
  foreach ($L as $l) { $nome = (string)$l['evento']; $d = $diaDe($nome, (string)$l['c0']); $k = $ev((int)substr($d, 0, 4), 'prop', $nome, $d, $uniDe($nome, $l['u'])); if (!$k) continue;
    $E[$k]['fora']['v'] = round($E[$k]['fora']['v'] + (float)$l['v'], 2); $E[$k]['fora']['n'] += (int)$l['n']; $E[$k]['fora']['liq'] = round($E[$k]['fora']['liq'] + (float)$l['liq'], 2); $E[$k]['fora']['nl'] += (int)$l['nl']; }
  foreach ($V as $l) { $nome = (string)($l['evento'] ?? '') !== '' ? (string)$l['evento'] : trim(explode(' · ', (string)$l['itens'])[0]); if ($nome === '') $nome = 'CONVITE';
    $d = $diaDe($nome, (string)$l['quando']); $k = $ev((int)substr($d, 0, 4), 'prop', $nome, $d, $uniDe($nome, $l['lu'] ?? $l['vu'])); if (!$k) continue;
    $E[$k]['conv']['v'] = round($E[$k]['conv']['v'] + (float)$l['valor'], 2); $E[$k]['conv']['n']++; }
  foreach ($CV as $c) if ((int)$c['ativo'] === 1) { $d = (string)($c['data'] ?? ''); $a = $d !== '' ? (int)substr($d, 0, 4) : (int)date('Y');
    if (!isset($E[dudaEvChave($a, 'prop', (string)$c['nome'])])) $ev($a, 'prop', (string)$c['nome'], $d, $c['unidade_id'] !== null ? (int)$c['unidade_id'] : null); }
  /* os eventos da tabela do gestor (vendidos no atendimento), no ano da venda */
  $q = $db->prepare("SELECT servico s, itens, unidade_id u, valor, quando FROM vendas WHERE servico IN (?, ?) AND valor > 0.004 AND quando >= ? AND quando < ? ORDER BY quando");
  $q->execute([SERV_EV_PROP, SERV_EV_EXT, $ano . '-01-01 00:00:00', ($ano + 1) . '-01-01 00:00:00']);
  foreach ($q->fetchAll() as $l) { $t = eventoDoServico((string)$l['s']) === 'ext' ? 'ext' : 'prop'; $nome = trim((string)$l['itens']) !== '' ? mb_strtoupper(trim((string)$l['itens'])) : ($t === 'ext' ? 'EVENTO EXTERNO' : 'EVENTO PROPRIETÁRIO');
    $k = $ev($ano, $t, $nome, substr((string)$l['quando'], 0, 10), $l['u'] !== null ? (int)$l['u'] : null); if (!$k) continue;
    $E[$k]['vend']['v'] = round($E[$k]['vend']['v'] + (float)$l['valor'], 2); $E[$k]['vend']['n']++; }
  /* 5.02: as entradas dos eventos lançadas no financeiro (Fluxo de caixa e Controle de caixa), com o líquido */
  foreach (dudaManuais('2000-01-01', '2100-12-31') as $x) { if ($x['t'] !== 'prop' && $x['t'] !== 'ext') continue;
    $nome = $x['nome'] !== '' ? mb_strtoupper($x['nome']) : ($x['t'] === 'ext' ? 'EVENTO EXTERNO' : 'EVENTO PROPRIETÁRIO'); $d = $x['t'] === 'prop' ? $diaDe($nome, $x['data']) : $x['data'];   /* o evento com convite: o ano da festa */
    $k = $ev((int)substr($d, 0, 4), $x['t'], $nome, $d, $x['u']); if (!$k) continue;
    $E[$k]['cx']['v'] = round($E[$k]['cx']['v'] + $x['valor'], 2); $E[$k]['cx']['n']++; if ($x['liq'] !== null) { $E[$k]['cx']['liq'] = round($E[$k]['cx']['liq'] + $x['liq'], 2); $E[$k]['cx']['nl']++; } }
  /* as despesas lançadas aqui (o evento que só tem despesa também aparece) */
  $q = $db->prepare('SELECT * FROM duda_ev_desp WHERE ev_ano = ? AND removido_em IS NULL ORDER BY id'); $q->execute([$ano]);
  foreach ($q->fetchAll() as $x) { $k = (string)$x['ev']; if (!isset($E[$k])) $ev($ano, (string)$x['ev_t'] === 'ext' ? 'ext' : 'prop', (string)$x['ev_nome'], '', null); if (!isset($E[$k])) continue;
    $E[$k]['desp'][] = ['id' => (int)$x['id'], 'd' => (string)$x['descricao'], 'v' => round((float)$x['valor'], 2), 'em' => (string)$x['criado_em'], 'por' => (string)$x['criado_por']]; }
  $out = [];
  foreach ($E as $e) { $e['fat'] = round($e['fora']['v'] + $e['conv']['v'] + $e['vend']['v'] + $e['cx']['v'], 2); $e['despT'] = round(array_sum(array_column($e['desp'], 'v')), 2);
    $e['res'] = round($e['fat'] - $e['despT'], 2); $e['u'] = implode(' e ', $e['u']); $e['m'] = $e['data'] !== '' ? (int)substr($e['data'], 5, 2) : 0;
    $e['cv'] = isset($CV[evNorm($e['nome'])]) || $e['fora']['n'] > 0 || $e['conv']['n'] > 0; $out[] = $e; }
  usort($out, fn($a, $b) => [$a['t'] === 'ext' ? 1 : 0, $a['data'] === '' ? 1 : 0, $b['data'], $a['nome']] <=> [$b['t'] === 'ext' ? 1 : 0, $b['data'] === '' ? 1 : 0, $a['data'], $b['nome']]);
  return ['ano' => $ano, 'eventos' => $out];
}
function dudaEvDespLancar(array $in, array $eu): array {
  dudaEvPreparar(); $ano = (int)($in['ano'] ?? 0); if ($ano < 2000 || $ano > 2100) falha('Escolha o ano.');
  $t = ($in['t'] ?? '') === 'ext' ? 'ext' : 'prop'; $nome = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($in['nome'] ?? ''))), 0, 80); if ($nome === '') falha('Qual é o evento?');
  $d = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)($in['d'] ?? '')))), 0, 80); if ($d === '') falha('Escreva qual é a despesa (ex.: decoração).');
  $v = round((float)($in['v'] ?? 0), 2); if (!is_finite($v) || $v <= 0 || $v > 1000000) falha('Qual é o valor da despesa?');
  $k = dudaEvChave($ano, $t, $nome);
  db()->prepare('INSERT INTO duda_ev_desp (ev, ev_t, ev_nome, ev_ano, descricao, valor, criado_em, criado_por) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute([$k, $t, $nome, $ano, $d, $v, agora(), primeiroNome((string)$eu['nome'])]);
  try { registrar('alt', null, 'Eventos', 'Despesa do evento ' . $nome . ' pelo app da Duda: ' . $d . ' · ' . dinheiro($v) . ' · por ' . primeiroNome((string)$eu['nome']), null, null); } catch (Throwable $e) { }
  return dudaEventos(['ano' => $ano]) + ['k' => $k];
}
function dudaEvDespTirar(array $in, array $eu): array {
  dudaEvPreparar(); $id = (int)($in['id'] ?? 0); $q = db()->prepare('SELECT * FROM duda_ev_desp WHERE id = ? AND removido_em IS NULL'); $q->execute([$id]); $x = $q->fetch(); $q->closeCursor();
  if (!$x) falha('Esta despesa já saiu.');
  db()->prepare('UPDATE duda_ev_desp SET removido_em = ?, removido_por = ? WHERE id = ? AND removido_em IS NULL')->execute([agora(), primeiroNome((string)$eu['nome']), $id]);
  try { registrar('alt', null, 'Eventos', 'Despesa do evento ' . $x['ev_nome'] . ' tirada pelo app da Duda: ' . $x['descricao'] . ' · ' . dinheiro((float)$x['valor']) . ' · por ' . primeiroNome((string)$eu['nome']), null, null); } catch (Throwable $e) { }
  return dudaEventos(['ano' => (int)$x['ev_ano']]) + ['k' => (string)$x['ev']];
}

/* ---------- o PDF: a mesma cara do relatório (o fundo creme, a logo do castelo, os cartões, o verde e o vermelho) ---------- */
final class DudaPdf {
  const BG = 'FAF3E9'; const CARD = 'FFFBF4'; const INK = '3B3B3B'; const INK2 = '6B655E'; const INK3 = 'A39B91'; const LINE = 'E5DDD2'; const SOFT = 'F4EDE2';
  const OK = '3F8F5E'; const OKBG = 'DDEFE3'; const BAD = 'B8402A'; const BADBG = 'F9D9D0'; const WARNBG = 'FBECC8'; const ALERTA = 'C98A1B'; const BRAND = 'E25B3F';
  const AB = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
  public $p; public $M = 36.85; public $W; public $y = 0; private $n = 0; private $sub; private $per; private $rod;
  function __construct(string $sub, string $per, string $rod) { $this->p = new PdfSimples(); $this->W = PdfSimples::W - 2 * $this->M; $this->sub = $sub; $this->per = $per; $this->rod = $rod; }

  static function num(float $v, int $d = 2): string { return number_format(abs($v), $d, ',', '.'); }
  static function brl(float $v): string { return ($v < -0.004 ? '– ' : '') . 'R$ ' . self::num($v); }
  static function curto(float $v, bool $sinal = false): string { $a = abs($v); $s = $v < -0.004 ? '–' : ($sinal && $v > 0.004 ? '+' : '');
    if ($a >= 1e6) return $s . self::num($a / 1e6, 2) . ' mi'; if ($a >= 1e3) return $s . self::num($a / 1e3, $a < 1e5 ? 1 : 0) . ' mil'; return $s . self::num($a, 0); }
  static function mil(float $v): string { return ($v < -0.004 ? '–' : ($v > 0.004 ? '+' : '')) . self::num(abs($v) / 1000, 1); }
  static function pct(?float $v): string { return $v === null ? '—' : ($v < 0 ? '–' : '') . self::num(abs($v) * 100, 1) . '%'; }
  static function corDe(float $v): string { return $v > 0.004 ? self::OK : ($v < -0.004 ? self::BAD : self::INK); }

  /* a página nova: o fundo, a logo, "Play Space", o assunto e o período (o número da página entra no fim) */
  function nova(): void {
    if ($this->n++) $this->p->pagina(); $p = $this->p; $M = $this->M; $W = $this->W; $y = 32;
    $p->ret(0, 0, PdfSimples::W, PdfSimples::H, self::BG);
    $p->castelo($M, $y, 33);
    $p->texto($M + 41, $y + 15, 'Play Space', 14.5, true, self::INK); $p->texto($M + 41, $y + 27, $this->sub, 7.9, false, self::INK2);
    $p->texto($M + $W, $y + 14, $this->per, 8.3, true, self::INK2, 'D');
    $p->ret($M, $y + 41, $W, 1.5, self::BRAND);
    $this->y = $y + 54;
  }
  function cabe(float $h): bool { if ($this->y + $h > PdfSimples::H - 40) { $this->nova(); return true; } return false; }
  function h1(string $t, float $tam = 17) { $this->p->texto($this->M, $this->y + $tam * 0.78, $t, $tam, true, self::INK); $this->y += $tam + 7; }
  function h3(string $t, float $antes = 8) { $this->y += $antes; $this->p->texto($this->M, $this->y + 10, $t, 10, true, self::INK); $this->y += 16; }
  function lead(array $S, float $tam = 8.3) { $this->y += $this->rico($this->M, $this->y + 9, $this->W, $S, $tam, 11.6) + 4; }

  /* a pílula (o risco, o resultado): devolve a largura; al 'D' = (x) é a ponta direita */
  function pilLarg(string $t, float $tam, bool $tri = false): float { return $this->p->larg($t, $tam, true) + 11 + ($tri ? $tam * 0.85 + 3 : 0); }
  function pil(float $x, float $base, string $t, string $fg, string $bg, float $tam = 7.2, string $al = 'E', int $tri = 0): float {
    $w = $this->pilLarg($t, $tam, $tri !== 0); if ($al === 'D') $x -= $w; $h = $tam + 5;
    $this->p->ret($x, $base - $tam * 0.78 - 2.6, $w, $h, $bg, $h / 2); $tx = $x + 5.5;
    if ($tri) { $this->tri($tx + $tam * 0.42, $base - $tam * 0.36, $tri > 0, $fg, $tam * 0.85); $tx += $tam * 0.85 + 3; }
    $this->p->texto($tx, $base, $t, $tam, true, $fg); return $w;
  }
  function risco(float $x, float $base, string $r, float $tam = 7.2, string $al = 'E'): float { [$t, $fg, $bg] = DUDA_RISCO[$r]; return $this->pil($x, $base, $t, $fg, $bg, $tam, $al); }
  function tri(float $cx, float $cy, bool $cima, string $cor, float $s) { $h = $s * 0.8;
    $this->p->poligono($cima ? [[$cx - $s / 2, $cy + $h / 2], [$cx + $s / 2, $cy + $h / 2], [$cx, $cy - $h / 2]] : [[$cx - $s / 2, $cy - $h / 2], [$cx + $s / 2, $cy - $h / 2], [$cx, $cy + $h / 2]], $cor); }

  /* o texto corrido com partes em negrito e em cor, e as pílulas no meio: [texto, negrito, cor] ou ['risco' => r] ou ['tri' => +1|-1, 'cor' => ]. Devolve a altura */
  function rico(float $x, float $y, float $w, array $S, float $tam = 8.3, float $lh = 11.6, bool $desenha = true): float {
    $p = $this->p; $T = [];
    foreach ($S as $s) {
      if (isset($s['risco'])) { $T[] = ['risco' => $s['risco'], 'w' => $this->pilLarg(DUDA_RISCO[$s['risco']][0], $tam * 0.88)]; continue; }
      if (isset($s['tri'])) { $T[] = ['tri' => $s['tri'], 'cor' => $s['cor'], 'w' => $tam * 0.8]; continue; }
      $t = (string)($s[0] ?? ''); $b = !empty($s[1]); $c = $s[2] ?? self::INK2;
      foreach (preg_split('/(\s+)/u', $t, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $w0) {
        if (trim($w0) === '') { $T[] = ['sp' => 1]; continue; }
        $T[] = ['t' => $w0, 'b' => $b, 'c' => $c, 'w' => $p->larg($w0, $tam, $b)];
      }
    }
    $cx = $x; $cy = $y; $sp = $p->larg(' ', $tam); $pend = false; $n = 1;
    foreach ($T as $k) {
      if (isset($k['sp'])) { $pend = true; continue; }
      $add = $pend && $cx > $x ? $sp : 0;
      if ($cx > $x && $cx + $add + $k['w'] > $x + $w) { $cx = $x; $cy += $lh; $n++; $add = 0; }
      $cx += $add; $pend = false;
      if (!$desenha) {}
      elseif (isset($k['risco'])) $this->risco($cx, $cy, $k['risco'], $tam * 0.88);
      elseif (isset($k['tri'])) $this->tri($cx + $k['w'] / 2, $cy - $tam * 0.33, $k['tri'] > 0, $k['cor'], $k['w']);
      else $p->texto($cx, $cy, $k['t'], $tam, $k['b'], $k['c']);
      $cx += $k['w'];
    }
    return $n * $lh;
  }
  /* a altura que o texto corrido vai ocupar (para a caixa) */
  function ricoAlt(float $w, array $S, float $tam = 8.3, float $lh = 11.6): float { return $this->rico(0, 0, $w, $S, $tam, $lh, false); }

  /* os números grandes */
  function kpis(array $L, float $h = 52) {
    $p = $this->p; $g = 6; $n = count($L); $cw = ($this->W - ($n - 1) * $g) / $n; $y = $this->y;
    foreach ($L as $i => $k) { [$r, $v, $s, $c] = $k + ['', '', '', self::INK]; $x = $this->M + $i * ($cw + $g);
      $p->ret($x, $y, $cw, $h, self::CARD, 9, self::LINE);
      $p->textoEsp($x + 9, $y + 13, mb_strtoupper($r), 6.2, true, self::INK3, 0.5);
      $tam = 11.8; while ($tam > 8 && $p->larg($v, $tam, true) > $cw - 16) $tam -= 0.5; $p->texto($x + 9, $y + 28.5, $v, $tam, true, $c);
      foreach (array_slice($p->quebra($s, $cw - 16, 6.9), 0, 2) as $j => $l) $p->texto($x + 9, $y + 39 + $j * 8.4, $l, 6.9, false, self::INK2); }
    $this->y += $h + 8;
  }
  /* a tabela num cartão: cols = [[título (\n = 2 linhas), fração, 'E'|'D'|'C']]; a célula: texto ou ['t', 'b', 'c', 'risco', 'fundo'];
     tot: a linha do total (no fundo); op: tam, lh, hh (a altura do cabeçalho). Passa de página repetindo o cabeçalho */
  function tabela(array $cols, array $linhas, ?array $tot = null, array $op = []) {
    $p = $this->p; $M = $this->M; $W = $this->W; $tam = $op['tam'] ?? 7.7; $lh = $op['lh'] ?? 18.5; $pad = $op['pad'] ?? 6; $hh = $op['hh'] ?? (array_filter($cols, fn($c) => strpos($c[0], "\n") !== false) ? 24 : 19);
    $xs = []; $x = $M; foreach ($cols as $c) { $w = $c[1] * $W; $xs[] = [$x, $w, $c[2] ?? 'E']; $x += $w; }
    $L = $linhas; if ($tot) $L[] = ['__tot' => $tot]; $i = 0; $N = count($L);
    while ($i < $N) {
      $cab = $this->y + $hh + $lh > PdfSimples::H - 40; if ($cab) $this->nova();
      $cabem = max(1, (int)floor((PdfSimples::H - 40 - $this->y - $hh - 4) / $lh)); $pedaco = array_slice($L, $i, $cabem);
      $h = $hh + count($pedaco) * $lh + 2; $y0 = $this->y;
      $p->ret($M, $y0, $W, $h, self::CARD, 9, self::LINE);
      foreach ($cols as $k => $c) { [$x, $w, $al] = $xs[$k]; $tx = $al === 'D' ? $x + $w - $pad : ($al === 'C' ? $x + $w / 2 : $x + $pad + 1); $ls = explode("\n", $c[0]);
        foreach ($ls as $j => $l) $p->textoEsp($tx, $y0 + ($hh - count($ls) * 8) / 2 + 6.5 + $j * 8, mb_strtoupper($l), 6.1, true, self::INK3, 0.4, $al); }
      $p->linha($M, $y0 + $hh, $M + $W, $y0 + $hh, self::LINE, 0.7); $yy = $y0 + $hh;
      foreach ($pedaco as $j => $R) {
        $ehTot = isset($R['__tot']); if ($ehTot) { $R = $R['__tot']; $p->ret($M + 0.6, $yy, $W - 1.2, $lh + 1.4, self::SOFT, 0); }
        elseif (!empty($op['fundo'][$i + $j])) $p->ret($M + 0.6, $yy, $W - 1.2, $lh, $op['fundo'][$i + $j], 0);
        elseif ($j) $p->linha($M + 6, $yy, $M + $W - 6, $yy, 'EFE8DE', 0.5);
        foreach ($R as $k => $c) { if (!isset($xs[$k])) break; [$x, $w, $al] = $xs[$k]; $base = $yy + $lh / 2 + $tam * 0.36;
          if (is_array($c) && isset($c['risco'])) { $this->risco($al === 'D' ? $x + $w - 6 : $x + 6, $base, $c['risco'], $tam * 0.88, $al === 'D' ? 'D' : 'E'); continue; }
          $t = is_array($c) ? (string)($c['t'] ?? '') : (string)$c; $b = $ehTot || (is_array($c) && !empty($c['b'])); $cor = is_array($c) && isset($c['c']) ? $c['c'] : self::INK;
          $t = $p->corta($t, $w - 2 * $pad + 1, $tam, $b); $tx = $al === 'D' ? $x + $w - $pad : ($al === 'C' ? $x + $w / 2 : $x + $pad + 1); $p->texto($tx, $base, $t, $tam, $b, $cor, $al); }
        $yy += $lh;
      }
      $this->y = $y0 + $h + 6; $i += count($pedaco);
    }
  }
  /* a caixa de texto ("Como ler o risco", "Como foi feito"): os parágrafos (cada um, partes do texto rico); com marcador = lista */
  function caixa(string $tit, array $pars, bool $lista = false, float $tam = 7.9) {
    $p = $this->p; $M = $this->M; $W = $this->W; $iw = $W - 22 - ($lista ? 10 : 0); $hs = [];
    foreach ($pars as $S) $hs[] = $this->ricoAlt($iw, $S, $tam, 10.8);
    $h = 26 + array_sum($hs) + 4 * count($pars); $this->cabe($h + 6); $y = $this->y;
    $p->ret($M, $y, $W, $h, self::CARD, 9, self::LINE); $p->texto($M + 11, $y + 17, $tit, 9.6, true, self::INK); $yy = $y + 24;
    foreach ($pars as $k => $S) { if ($lista) $p->circulo($M + 14, $yy + 5.5, 1.6, self::INK); $this->rico($M + 11 + ($lista ? 10 : 0), $yy + 8, $iw, $S, $tam, 10.8); $yy += $hs[$k] + 4; }
    $this->y = $y + $h + 8;
  }

  /* o resultado de cada mês: a barra sobe verde ou desce vermelha, com o valor (em mil) */
  function barrasRes(float $x, float $y, float $w, float $h, array $M, array $meses, float $topo, float $fundo, string $fmt = 'mil') {
    $p = $this->p; $pt = 11; $pb = 20; $ph = $h - $pt - $pb; $n = max(1, count($meses)); $cw = $w / $n; $bw = min(17, $cw * 0.58);
    $topo = max($topo, 0.0); $fundo = min($fundo, 0.0); $amp = max(1.0, $topo - $fundo); $Y = fn($v) => $y + $pt + $ph * ($topo - $v) / $amp; $z = $Y(0);
    $p->linha($x, $z, $x + $w, $z, self::INK3, 0.75);
    foreach ($meses as $i => $m) { $cx = $x + $cw * $i + $cw / 2; $x0 = $cx - $bw / 2; $c = $M[$m] ?? null;
      $p->texto($cx, $y + $h - 3, self::AB[$m - 1], 6.7, false, self::INK3, 'C');
      if (!$c || !$c['tem']) { $p->texto($cx, $z - 3, '–', 6.7, false, self::INK3, 'C'); continue; }
      $v = $c['res']; $hh = max(1.2, abs($Y($v) - $z)); $r = min(2.6, $bw / 2, $hh); $cor = $v > 0.004 ? self::OK : ($v < -0.004 ? self::BAD : self::INK3);
      $t = $fmt === 'mil' ? self::mil($v) : self::curto($v, true);
      if ($v >= 0) { $p->ret($x0, $z - $hh, $bw, $hh, $cor, $r); if ($hh > $r) $p->ret($x0, $z - min($r, $hh), $bw, min($r, $hh), $cor); $p->texto($cx, $z - $hh - 2.6, $t, 5.8, true, self::INK, 'C'); }
      else { $p->ret($x0, $z, $bw, $hh, $cor, $r); if ($hh > $r) $p->ret($x0, $z, $bw, min($r, $hh), $cor); $p->texto($cx, $z + $hh + 7, $t, 5.8, true, self::INK, 'C'); }
    }
  }
  /* o painel de uma unidade: o nome, o resultado na pílula, os meses no verde e no vermelho, o gráfico */
  function painel(float $x, float $y, float $w, float $hg, array $u, array $meses, float $topo, float $fundo): float {
    $p = $this->p; $A = $u['A']; $res = $A['res']; $H = 34 + $hg; $cor = $res > 0.004 ? self::OK : ($res < -0.004 ? self::BAD : self::LINE);
    $p->ret($x, $y, $w, $H, $cor, 9); $p->ret($x, $y + 3, $w, $H - 3, self::CARD, 9); $p->ret($x, $y + 3, $w, 8, self::CARD);
    $pw = $res > 0.004 || $res < -0.004 ? $this->pil($x + $w - 8, $y + 17, self::brl($res), $res > 0.004 ? self::OK : self::BAD, $res > 0.004 ? self::OKBG : self::BADBG, 7.2, 'D', $res > 0.004 ? 1 : -1) : 0;
    $p->texto($x + 9, $y + 17, $p->corta($u['u'], $w - 22 - $pw, 9, true), 9, true, self::INK);
    $s = $A['verdes'] . ' ' . ($A['verdes'] === 1 ? 'mês' : 'meses') . ' no verde · ' . $A['vermelhos'] . ' no vermelho' . ($A['margem'] !== null ? ' · margem ' . self::pct($A['margem']) : '');
    $p->texto($x + 9, $y + 28, $s, 6.9, false, self::INK2);
    $this->barrasRes($x + 6, $y + 32, $w - 12, $hg, $u['M'], $meses, $topo, $fundo);
    return $H;
  }
  /* a folga de cada mês, com as faixas do risco ao fundo */
  function barrasFolga(float $x, float $y, float $w, float $h, array $M, array $meses) {
    $p = $this->p; $TOP = 0.8; $BOT = -0.6; $pt = 10; $pb = 22; $ph = $h - $pt - $pb; $n = max(1, count($meses)); $cw = $w / $n; $bw = min(15, $cw * 0.55);
    $Y = fn($v) => $y + $pt + $ph * ($TOP - max($BOT, min($TOP, $v))) / ($TOP - $BOT); $z = $Y(0);
    $p->ret($x, $Y($TOP), $w, $Y(0.25) - $Y($TOP), 'E7F2EA'); $p->ret($x, $Y(0.25), $w, $Y(0.10) - $Y(0.25), 'FBF0D6'); $p->ret($x, $Y(0.10), $w, $Y($BOT) - $Y(0.10), 'F9E3DC');
    $p->linha($x, $z, $x + $w, $z, self::INK3, 0.75);
    foreach ($meses as $i => $m) { $cx = $x + $cw * $i + $cw / 2; $x0 = $cx - $bw / 2; $c = $M[$m] ?? null;
      $p->texto($cx, $y + $h - 3, self::AB[$m - 1], 6.7, false, self::INK3, 'C');
      if (!$c || !$c['tem']) continue;
      $f = $c['folga']; $real = $f; if ($f === null) $f = $BOT;
      $cor = $f >= 0.25 ? self::OK : ($f >= 0.10 ? self::ALERTA : self::BAD);
      [$t, $b] = $f >= 0 ? [$Y($f), $z] : [$z, $Y($f)]; $hh = max(1.2, $b - $t);
      $p->ret($x0, $t, $bw, $hh, $cor, 1.5);
      $rot = $real === null ? '×' : (abs($real) < 10 ? ($real > 0 ? '+' : '') . self::pct($real) : '');
      $p->texto($cx, $f >= 0 ? $t - 2.6 : $b + 7, $rot, 5.6, true, self::INK, 'C');
    }
  }
  /* o arquivo: o número das páginas lá em cima e o rodapé */
  function pdf(string $titulo): string {
    $M = $this->M; $W = $this->W; $rod = $this->rod; $g = date('d/m/Y \à\s H:i', agoraTs());
    $this->p->rodape(function ($p, $i, $n) use ($M, $W, $rod, $g) {
      $p->texto($M + $W, 32 + 25, 'página ' . $i . ' de ' . $n, 7.2, false, self::INK3, 'D');
      $p->texto($M, PdfSimples::H - 20, 'Play Space · ' . $rod . ' · gerado em ' . $g, 6.8, false, self::INK3);
    });
    return $this->p->pdf($titulo);
  }
}

/* as escalas dos gráficos: o maior e o menor resultado do grupo */
function dudaEscala(array $G, array $meses): array { $vs = [0.0]; foreach ($G as $x) foreach ($meses as $m) if (!empty($x['M'][$m]['tem'])) $vs[] = $x['M'][$m]['res']; return [max($vs), min($vs)]; }

function dudaPdf(array $in): array {
  $X = dudaModelo($in); $dest = ($in['tipo'] ?? '') === 'destrinchado';
  $U = $X['U']; $T = $X['T']; $TM = $X['TM']; $meses = $X['meses']; $mes = $X['mes']; $ano = $X['ano'];
  $per = $ano . ' · ' . ($mes ? FL_MESES[$mes - 1] : $X['periodo']) . ($X['so'] ? ' · ' . implode(' + ', $X['so']) : '');   /* 4.23: as unidades escolhidas no app */
  $sub = $dest ? 'Relatório Duda · destrinchado' : 'Relatório Duda · resultado e risco das unidades';
  $D = new DudaPdf($sub, $per, $dest ? 'Relatório Duda destrinchado' : 'Relatório Duda'); $p = $D->p; $M = $D->M; $W = $D->W;
  $K = DudaPdf::class; $noPer = $mes ? 'em ' . FL_MESES[$mes - 1] : 'de ' . $X['periodo'];
  $nv = count(array_filter($U, fn($x) => $x['A']['res'] > 0.004)); $nr = count(array_filter($U, fn($x) => $x['A']['res'] < -0.004));
  $nM = count($meses);

  /* ---------- 1: o resultado e o risco de cada unidade ---------- */
  $D->nova();
  $D->h1('Resultado e risco de cada unidade');
  $D->lead([['O faturamento menos as despesas de cada unidade' . ($mes ? ' em ' . FL_MESES[$mes - 1] . ' (os meses no vermelho contam de janeiro até ' . FL_MESES[$mes - 1] . ')' : ', mês a mês') . '. '], ['Verde', true, DudaPdf::OK], [': ganhou mais do que gastou. '], ['Vermelho', true, DudaPdf::BAD], [': gastou mais do que ganhou.']]);
  $D->kpis([['Faturamento', DudaPdf::brl($T['fat']), $noPer], ['Despesas', DudaPdf::brl($T['desp']), 'custo fixo ' . DudaPdf::curto($T['fixo']) . ' · variável ' . DudaPdf::curto($T['var'])],
    ['Resultado', DudaPdf::brl($T['res']), 'margem ' . DudaPdf::pct($T['margem']), DudaPdf::corDe($T['res'])], ['Folga antes do vermelho', DudaPdf::pct($T['folga']), 'de toda a Play Space']]);
  $D->y += 1; $D->rico($M, $D->y + 9, $W, [[$mes ? 'No mês: ' : 'No ano: ', false, DudaPdf::INK], ['tri' => 1, 'cor' => DudaPdf::OK], [' ' . $nv . ' ' . ($nv === 1 ? 'unidade' : 'unidades') . ' no verde', true, DudaPdf::OK], [' · ', false, DudaPdf::INK], ['tri' => -1, 'cor' => DudaPdf::BAD], [' ' . $nr . ' no vermelho', true, DudaPdf::BAD]], 9); $D->y += 18;
  $L = []; foreach ($U as $x) { $A = $x['A'];
    $L[] = [['t' => $x['u'], 'b' => true], DudaPdf::brl($A['fat']), DudaPdf::brl($A['desp']), ['t' => DudaPdf::brl($A['res']), 'b' => true, 'c' => DudaPdf::corDe($A['res'])], DudaPdf::pct($A['margem']),
      $A['vermelhos'] . ' de ' . $A['ativos'], $A['risco'] !== 'pouco' ? DudaPdf::pct($A['folga']) : '—', ['risco' => $A['risco']]]; }
  $D->tabela([['Unidade', 0.19, 'E'], ['Faturamento', 0.14, 'D'], ['Despesas', 0.14, 'D'], ['Resultado', 0.14, 'D'], ['Margem', 0.07, 'D'], ["Meses no\nvermelho", 0.085, 'D'], ['Folga', 0.07, 'D'], ['Risco', 0.165, 'E']],
    $L, ['Toda a Play Space', DudaPdf::brl($T['fat']), DudaPdf::brl($T['desp']), ['t' => DudaPdf::brl($T['res']), 'c' => DudaPdf::corDe($T['res'])], DudaPdf::pct($T['margem']), $T['vermelhos'] . ' de ' . $nM, DudaPdf::pct($T['folga']), '']);
  $D->caixa('Como ler o risco', [
    [['Folga antes do vermelho', true, DudaPdf::INK], [' (a margem de segurança): quanto o faturamento pode cair e a unidade ainda não fica no vermelho. As despesas fixas (aluguel, salários…) continuam; as variáveis caem junto com a venda. Ex.: folga de 30% = pode vender 30% menos e ainda empata.', false, DudaPdf::INK]],
    [['risco' => 'baixo'], [' folga acima de 25% e no máximo 2 meses no vermelho. ', false, DudaPdf::INK], ['risco' => 'medio'], [' folga de 10% a 25%, ou 3 a 5 meses no vermelho. ', false, DudaPdf::INK], ['risco' => 'alto'], [' folga abaixo de 10% (ou gasta mais do que vende), ou 6 meses ou mais no vermelho.', false, DudaPdf::INK]],
    [['O investimento (' . DudaPdf::brl($T['inv']) . ') fica fora. O Escritório entra dividido meio a meio entre Play Morumbi e Play Anália Franco.']],
    dudaFestasPdf($X)]);

  /* ---------- (destrinchado) o lucro ou o prejuízo de toda a Play Space, mês a mês ---------- */
  if ($dest) {
    $D->nova(); $D->h1('Lucro ou prejuízo, mês a mês');
    $D->lead([['Toda a Play Space junta: o faturamento menos as despesas de cada mês (sem o investimento). A barra '], ['verde', true, DudaPdf::OK], [' é lucro; a '], ['vermelha', true, DudaPdf::BAD], [', prejuízo. O número é o resultado do mês em reais.']]);
    $vs = [0.0]; foreach ($meses as $m) $vs[] = $TM[$m]['res']; $h = 190; $y0 = $D->y;
    $p->ret($M, $y0, $W, $h + 46, DudaPdf::CARD, 9, DudaPdf::LINE);
    $pw = $D->pil($M + $W - 10, $y0 + 18, ($mes ? 'Até ' . FL_MESES[$mes - 1] . ': ' : 'No período: ') . DudaPdf::brl(array_sum(array_map(fn($m) => $TM[$m]['res'], $meses))), $T['res'] >= 0 ? DudaPdf::OK : DudaPdf::BAD, $T['res'] >= 0 ? DudaPdf::OKBG : DudaPdf::BADBG, 7.6, 'D');
    $p->texto($M + 12, $y0 + 18, 'Toda a Play Space', 10, true, DudaPdf::INK);
    $p->texto($M + 12, $y0 + 30, $T['verdes'] . ' ' . ($T['verdes'] === 1 ? 'mês' : 'meses') . ' com lucro · ' . $T['vermelhos'] . ' com prejuízo', 7.2, false, DudaPdf::INK2);
    $D->barrasRes($M + 10, $y0 + 40, $W - 20, $h, $TM, $meses, max($vs), min($vs), 'curto');
    $D->y = $y0 + $h + 54;
    $L = []; $fat = $desp = $res = 0.0;
    foreach ($meses as $m) { $c = $TM[$m]; $fat += $c['fat']; $desp += $c['desp']; $res += $c['res'];
      $L[] = [['t' => ucfirst(FL_MESES[$m - 1]), 'b' => true], DudaPdf::brl($c['fat']), DudaPdf::brl($c['fixo']), DudaPdf::brl($c['var']), ['t' => DudaPdf::brl($c['res']), 'b' => true, 'c' => DudaPdf::corDe($c['res'])], DudaPdf::pct($c['margem']),
        ['t' => $c['res'] > 0.004 ? 'lucro' : ($c['res'] < -0.004 ? 'prejuízo' : '–'), 'b' => true, 'c' => DudaPdf::corDe($c['res'])]]; }
    $mg = $fat > 0.004 ? $res / $fat : null;
    $D->tabela([['Mês', 0.15, 'E'], ['Faturamento', 0.17, 'D'], ['Custo fixo', 0.16, 'D'], ['Variável', 0.15, 'D'], ['Resultado', 0.17, 'D'], ['Margem', 0.1, 'D'], ['', 0.1, 'D']], $L,
      [$mes ? 'Até ' . FL_MESES[$mes - 1] : 'No período', DudaPdf::brl($fat), DudaPdf::brl(array_sum(array_map(fn($m) => $TM[$m]['fixo'], $meses))), DudaPdf::brl(array_sum(array_map(fn($m) => $TM[$m]['var'], $meses))), ['t' => DudaPdf::brl($res), 'c' => DudaPdf::corDe($res)], DudaPdf::pct($mg), ''], ['lh' => 17]);
  }

  /* ---------- 2: mês a mês, no verde ou no vermelho ---------- */
  $D->nova(); $D->h1('Mês a mês: no verde ou no vermelho', 15);
  $D->lead([['A barra sobe '], ['verde', true, DudaPdf::OK], [' no mês em que a unidade ganhou mais do que gastou e desce '], ['vermelha', true, DudaPdf::BAD], [' quando gastou mais. O número em cima ou embaixo da barra é o resultado do mês, '], ['em mil reais', true, DudaPdf::INK], [' (ex.: +80,1 = R$ 80,1 mil). O Play, a Casa Tom, os Eventos e as outras têm cada um a sua escala (compare as duas de cada grupo).']]);
  $GP = array_values(array_filter($U, fn($x) => strpos($x['u'], 'Play ') === 0 && $x['u'] !== 'Play Lab')); $GC = array_values(array_filter($U, fn($x) => strpos($x['u'], 'Casa Tom') === 0));
  $GE = array_values(array_filter($U, fn($x) => in_array($x['u'], ['Evento Externo', 'Eventos Proprietário'], true)));
  $GO = array_values(array_filter($U, fn($x) => !in_array($x, $GP, true) && !in_array($x, $GC, true) && !in_array($x, $GE, true)));
  foreach ([['Play', $GP, 78], ['Casa Tom', $GC, 78], ['Eventos', $GE, 72], [$GO && count($GO) <= 2 ? implode(' e ', array_column($GO, 'u')) : 'As outras', $GO, 60]] as [$tit, $G, $hg]) {
    if (!$G) continue; [$tp, $fu] = dudaEscala($G, $meses); $cw = ($W - 6) / 2;
    $D->cabe(16 + 34 + $hg + 8); $D->h3($tit, 4);
    foreach (array_chunk($G, 2) as $par) { $D->cabe(34 + $hg + 6); $hh = 0; foreach ($par as $i => $x) $hh = max($hh, $D->painel($M + $i * ($cw + 6), $D->y, $cw, $hg, $x, $meses, $tp, $fu)); $D->y += $hh + 6; }
  }

  /* ---------- 3: o risco de cada unidade ---------- */
  $D->nova(); $D->h1('O risco de cada unidade', 15);
  $D->lead([['A folga antes do vermelho ' . ($mes ? 'em ' . FL_MESES[$mes - 1] : 'no período') . '. Quanto maior a barra, mais a venda pode cair sem dar prejuízo.']]);
  $LR = array_values(array_filter($U, fn($x) => $x['A']['risco'] !== 'pouco'));
  if ($LR) {
    $rh = 21; $gh = $rh * count($LR) + 16; $y0 = $D->y; $p->ret($M, $y0, $W, $gh + 40, DudaPdf::CARD, 9, DudaPdf::LINE);
    $lw = 112; $gx = $M + 10 + $lw; $gw = $W - 20 - $lw - 50; $LO = -0.3; $HI = 1.0; $X0 = fn($v) => $gx + $gw * (max($LO, min($HI, $v)) - $LO) / ($HI - $LO); $yb = $y0 + 10;
    $p->ret($X0($LO), $yb, $X0(0.10) - $X0($LO), $gh - 16, 'F9E3DC'); $p->ret($X0(0.10), $yb, $X0(0.25) - $X0(0.10), $gh - 16, 'FBF0D6'); $p->ret($X0(0.25), $yb, $X0($HI) - $X0(0.25), $gh - 16, 'E7F2EA');
    foreach ([[0, '0%'], [0.10, '10%'], [0.25, '25%'], [0.5, '50%'], [1.0, '100%']] as [$v, $t]) $p->texto($X0($v), $yb + $gh - 5, $t, 6.8, false, DudaPdf::INK2, 'C');
    $p->linha($X0(0), $yb, $X0(0), $yb + $gh - 16, DudaPdf::INK3, 0.75);
    foreach ($LR as $i => $x) { $A = $x['A']; $f = $A['folga']; $yy = $yb + $i * $rh + 3; $cor = ['baixo' => DudaPdf::OK, 'medio' => DudaPdf::ALERTA, 'alto' => DudaPdf::BAD][$A['risco']];
      $p->texto($M + 12, $yy + 10.5, $p->corta($x['u'], $lw - 8, 7.9, true), 7.9, true, DudaPdf::INK);
      if ($f === null) { $p->ret($X0($LO), $yy + 2, $X0(0) - $X0($LO), 12, DudaPdf::BAD, 2.5); $p->texto($X0(0) + 5, $yy + 11, 'gastou mais do que vendeu', 7.4, true, DudaPdf::INK); }
      else { $a = min($X0(0), $X0($f)); $b = max($X0(0), $X0($f)); $p->ret($a, $yy + 2, max(2, $b - $a), 12, $cor, 2.5); $p->texto($b + 5, $yy + 11, DudaPdf::pct($f) . ($f > $HI ? '+' : ''), 7.4, true, DudaPdf::INK); } }
    $ly = $y0 + $gh + 28; $lx = $M + 12;
    foreach ([[DudaPdf::OK, 'Risco baixo (acima de 25%)'], [DudaPdf::ALERTA, 'Risco médio (10% a 25%)'], [DudaPdf::BAD, 'Risco alto (abaixo de 10%)']] as [$c, $t]) { $p->ret($lx, $ly - 6.5, 7, 7, $c, 1.5); $p->texto($lx + 10, $ly, $t, 7.1, false, DudaPdf::INK2); $lx += $p->larg($t, 7.1) + 26; }
    $D->y = $y0 + $gh + 48;
  }
  $PR = array_merge($GP, $GC);
  if ($PR) {
    $D->h3('A folga mês a mês', 4);
    $D->lead([['Em cada mês, quanto a venda podia ter caído antes de ficar no vermelho. Abaixo do zero, o mês já ficou no vermelho; × = as despesas variáveis passaram da venda.']], 7.9);
    $cw = ($W - 6) / 2; $hg = 86;
    foreach (array_chunk($PR, 2) as $par) { $D->cabe(58 + $hg); $hh = 0;
      foreach ($par as $i => $x) { $A = $x['A']; $x0 = $M + $i * ($cw + 6); $y0 = $D->y;
        $S = [['Para empatar, precisa vender em média '], [$A['pe_mes'] ? DudaPdf::brl($A['pe_mes']) : '—', true, DudaPdf::INK], [' por mês. Vendeu em média '], [DudaPdf::brl($A['fat_mes']), true, DudaPdf::INK], ['.']];
        $hs = $D->ricoAlt($cw - 18, $S, 7, 9.4); $H = 26 + $hs + $hg + 4;
        $p->ret($x0, $y0, $cw, $H, DudaPdf::CARD, 9, DudaPdf::LINE);
        $pw = $D->risco($x0 + $cw - 9, $y0 + 16, $A['risco'], 7, 'D');
        $p->texto($x0 + 9, $y0 + 16, $p->corta($x['u'], $cw - 24 - $pw, 9, true), 9, true, DudaPdf::INK);
        $D->rico($x0 + 9, $y0 + 28, $cw - 18, $S, 7, 9.4);
        $D->barrasFolga($x0 + 7, $y0 + 24 + $hs, $cw - 14, $hg, $x['M'], $meses);
        $hh = max($hh, $H); }
      $D->y += $hh + 6; }
  }

  /* ---------- 4: os números ---------- */
  $D->nova(); $D->h1('Os números', 15);
  $wm = $nM ? (1 - 0.16 - 0.08) / $nM : 0.1; $cols = [['Unidade', 0.16, 'E']]; foreach ($meses as $m) $cols[] = [DudaPdf::AB[$m - 1], $wm, 'D']; $cols[] = [$mes ? 'Até ' . DudaPdf::AB[$mes - 1] : 'Ano', 0.08, 'D'];
  $lin = function (string $nome, array $MM, float $ano) use ($meses) { $r = [['t' => $nome, 'b' => true]];
    foreach ($meses as $m) $r[] = !empty($MM[$m]['tem']) ? ['t' => DudaPdf::curto($MM[$m]['res'], true), 'c' => DudaPdf::corDe($MM[$m]['res'])] : ['t' => '–', 'c' => DudaPdf::INK3];
    $r[] = ['t' => DudaPdf::curto($ano, true), 'b' => true, 'c' => DudaPdf::corDe($ano)]; return $r; };
  $D->h3('Resultado de cada mês (faturamento – despesas)', 0);
  $somaAno = fn(array $MM) => array_sum(array_map(fn($m) => $MM[$m]['res'] ?? 0, $meses));
  $D->tabela($cols, array_map(fn($x) => $lin($x['u'], $x['M'], $somaAno($x['M'])), $U), $lin('Toda a Play Space', $TM, $somaAno($TM)), ['tam' => 6.2, 'lh' => 16, 'hh' => 17, 'pad' => 3]);
  if ($PR) {
    $D->h3('Folga antes do vermelho, mês a mês', 2);
    $D->tabela($cols, array_map(function ($x) use ($meses) { $r = [['t' => $x['u'], 'b' => true]];
      foreach ($meses as $m) { $c = $x['M'][$m]; $r[] = !$c['tem'] ? ['t' => '–', 'c' => DudaPdf::INK3] : ($c['folga'] === null ? '×' : DudaPdf::pct($c['folga'])); }
      $r[] = ['t' => DudaPdf::pct($x['A']['folga']), 'b' => true]; return $r; }, $PR), null, ['tam' => 6.2, 'lh' => 16, 'hh' => 17, 'pad' => 3]);
  }
  $esc = $X['escritorio']; $escTxt = $esc['v'] > 0.004 ? ' (' . DudaPdf::brl($esc['v']) . ', em ' . implode(' e ', array_map(fn($m) => FL_MESES[$m - 1], $esc['meses'])) . ')' : '';
  $D->caixa('Como foi feito', [
    [[dudaFonte($X) . ' O faturamento e as despesas ' . $noPer . ' de ' . $ano . '; os meses sem números ficam de fora.']],
    dudaFestasPdf($X),
    [['Unidade', true], [': como na planilha: Play e Casa Tom de cada lugar; o Escritório' . $escTxt . ' entra dividido meio a meio entre Play Morumbi e Play Anália Franco. Evento Externo, Eventos Proprietário, Bolo e Play Lab ficam separados. As despesas sem data na planilha ficam fora, como no resumo dela.']],
    [['O '], ['investimento', true], [' (' . DudaPdf::brl($T['inv']) . ') fica fora das despesas. As contas a pagar que ainda vão vencer também ficam fora: aqui é só o que já aconteceu.']],
    [['Folga', true], [' = resultado ÷ (faturamento – despesas variáveis). '], ['Para empatar', true], [' (ponto de equilíbrio) = despesas fixas ÷ (1 – despesas variáveis ÷ faturamento). Fixo e variável são os da coluna Grupo (Custo Fixo; o resto é variável).']]], true);

  /* ---------- (destrinchado) cada item vendido, cada produto da loja, para onde foi o dinheiro, cada unidade mês a mês ---------- */
  if ($dest) {
    $D->nova(); $D->h1('O que foi vendido', 15);
    $D->lead([['Cada item do faturamento (da planilha do financeiro e das vendas do sistema), em cada unidade, ' . $noPer . '. A % é a parte do faturamento da unidade.']]);
    $porU = []; foreach ($X['itens'] as $it) $porU[$it['u']][] = $it;
    $ordem = array_column($U, 'u'); foreach (array_keys($porU) as $u) if (!in_array($u, $ordem, true)) $ordem[] = $u;
    foreach ($ordem as $u) { if (empty($porU[$u])) continue; $tu = array_sum(array_column($porU[$u], 'v')); $temQ = array_sum(array_column($porU[$u], 'qv')) > 0;
      $D->cabe(16 + 19 + 18.5 * min(3, count($porU[$u]))); $D->h3($u . ' · ' . DudaPdf::brl($tu), 2);
      $D->tabela([['Item vendido', 0.46, 'E'], ['Quantidade', 0.14, 'D'], ['Valor', 0.22, 'D'], ['% da unidade', 0.18, 'D']],
        array_map(fn($it) => [$it['item'], $temQ && $it['qv'] ? number_format($it['qv'], 0, ',', '.') : '–', ['t' => DudaPdf::brl($it['v']), 'b' => true], DudaPdf::pct($tu > 0.004 ? $it['v'] / $tu : null)], $porU[$u]),
        ['Total', $temQ ? number_format(array_sum(array_column($porU[$u], 'qv')), 0, ',', '.') : '', DudaPdf::brl($tu), '100%'], ['lh' => 16.5, 'tam' => 7.4]); }

    /* os produtos do sistema da loja (as vendas do Play Space no mesmo período) */
    $de = sprintf('%04d-%02d-01', $ano, $meses ? ($mes ?: $meses[0]) : 1); $ultimo = $mes ?: ($meses ? end($meses) : 12);
    $ate = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $ano, $ultimo))); if ($ate > date('Y-m-d')) $ate = date('Y-m-d'); if ($ate < $de) $ate = $de;
    $RS = null; try { $RS = finResumo(['de' => $de, 'ate' => $ate]); } catch (Throwable $e) { $RS = null; }
    $IT = $RS ? array_values(array_filter((array)$RS['itens'], fn($x) => (float)$x['v'] > 0.004 || (int)$x['q'] > 0)) : [];
    if ($IT) {
      $D->nova(); $D->h1('Cada produto vendido no sistema da loja', 15);
      $D->lead([['As vendas do Play Space (o sistema das unidades), de ' . date('d/m/Y', strtotime($de)) . ' a ' . date('d/m/Y', strtotime($ate)) . ': cada produto, pacote e serviço, quantos e o valor. É o que foi lançado nas vendas da loja; a planilha do financeiro pode trazer números um pouco diferentes (o que entrou por fora do sistema).']]);
      $nomeU = []; foreach ((array)($RS['unidades'] ?? []) as $x) $nomeU[(int)$x['id']] = (string)$x['nome'];
      $GN = ['recreacao' => 'Recreação', 'pacotes' => 'Pacotes', 'festa' => 'Festa', 'produtos' => 'Produtos', 'carrinhos' => 'Carrinhos', 'outros' => 'Outros'];
      $porU = []; foreach ($IT as $x) $porU[(int)$x['u']][] = $x;
      foreach ($porU as $u => $L) { usort($L, fn($a, $b) => (array_search($a['g'], array_keys($GN), true) <=> array_search($b['g'], array_keys($GN), true)) ?: ($b['v'] <=> $a['v']));
        $tu = array_sum(array_column($L, 'v')); $D->cabe(16 + 19 + 18.5 * min(3, count($L))); $D->h3(($nomeU[$u] ?? 'Sem unidade') . ' · ' . DudaPdf::brl($tu) . ' · ' . number_format(array_sum(array_column($L, 'q')), 0, ',', '.') . ' vendidos', 2);
        $D->tabela([['Produto', 0.44, 'E'], ['Tipo', 0.16, 'E'], ['Quantos', 0.12, 'D'], ['Valor', 0.16, 'D'], ['% da unidade', 0.12, 'D']],
          array_map(fn($x) => [(string)$x['n'], $GN[$x['g']] ?? 'Outros', number_format((int)$x['q'], 0, ',', '.'), ['t' => DudaPdf::brl((float)$x['v']), 'b' => true], DudaPdf::pct($tu > 0.004 ? (float)$x['v'] / $tu : null)], $L),
          ['Total', '', number_format(array_sum(array_column($L, 'q')), 0, ',', '.'), DudaPdf::brl($tu), '100%'], ['lh' => 16.5, 'tam' => 7.4]); }
    }

    /* para onde foi o dinheiro: as despesas por centro de custo (fixo e variável), em cada unidade */
    $D->nova(); $D->h1('Para onde foi o dinheiro', 15);
    $D->lead([['As despesas ' . $noPer . ' por centro de custo, em cada unidade (o Escritório aparece separado; no relatório ele entra meio a meio no Play Morumbi e no Play Anália Franco). Sem o investimento.']]);
    $porC = []; foreach ($X['despesas'] as $d0) { $k = $d0['centro'] . '|' . $d0['tipo']; if (!isset($porC[$k])) $porC[$k] = ['centro' => $d0['centro'], 'tipo' => $d0['tipo'], 'v' => 0.0]; $porC[$k]['v'] += $d0['v']; }
    usort($porC, fn($a, $b) => $b['v'] <=> $a['v']); $td = array_sum(array_column($porC, 'v'));
    if ($porC) { $D->h3('Toda a Play Space · ' . DudaPdf::brl($td), 0);
      $D->tabela([['Centro de custo', 0.46, 'E'], ['Tipo', 0.16, 'E'], ['Valor', 0.22, 'D'], ['% das despesas', 0.16, 'D']],
        array_map(fn($c) => [$c['centro'], $c['tipo'] === 'fixo' ? 'Fixo' : 'Variável', ['t' => DudaPdf::brl($c['v']), 'b' => true], DudaPdf::pct($td > 0.004 ? $c['v'] / $td : null)], array_slice($porC, 0, 25)),
        ['Total' . (count($porC) > 25 ? ' (os 25 maiores acima)' : ''), '', DudaPdf::brl($td), '100%'], ['lh' => 16, 'tam' => 7.3]); }
    $porU = []; foreach ($X['despesas'] as $d0) $porU[$d0['u']][] = $d0;
    $ordem = array_column($U, 'u'); foreach (array_keys($porU) as $u) if (!in_array($u, $ordem, true)) $ordem[] = $u;
    foreach ($ordem as $u) { if (empty($porU[$u])) continue; $L = $porU[$u]; $tu = array_sum(array_column($L, 'v'));
      $D->cabe(16 + 19 + 18 * min(3, count($L))); $D->h3($u . ' · ' . DudaPdf::brl($tu), 2);
      $D->tabela([['Centro de custo', 0.46, 'E'], ['Tipo', 0.16, 'E'], ['Valor', 0.22, 'D'], ['% da unidade', 0.16, 'D']],
        array_map(fn($c) => [$c['centro'], $c['tipo'] === 'fixo' ? 'Fixo' : 'Variável', ['t' => DudaPdf::brl($c['v']), 'b' => true], DudaPdf::pct($tu > 0.004 ? $c['v'] / $tu : null)], $L),
        ['Total', '', DudaPdf::brl($tu), '100%'], ['lh' => 16, 'tam' => 7.3]); }

    /* cada unidade, mês a mês */
    $D->nova(); $D->h1('Cada unidade, mês a mês', 15);
    $D->lead([['O faturamento, as despesas (fixas e variáveis), o resultado, a margem e a folga de cada mês, unidade por unidade.']]);
    foreach ($U as $x) { $A = $x['A']; $D->cabe(16 + 19 + 16 * (count($meses) + 1)); $D->h3($x['u'], 2);
      $L = []; foreach ($meses as $m) { $c = $x['M'][$m]; if (!$c['tem']) { $L[] = [ucfirst(FL_MESES[$m - 1]), ['t' => '–', 'c' => DudaPdf::INK3], '', '', '', '', '']; continue; }
        $L[] = [ucfirst(FL_MESES[$m - 1]), DudaPdf::brl($c['fat']), DudaPdf::brl($c['fixo']), DudaPdf::brl($c['var']), ['t' => DudaPdf::brl($c['res']), 'b' => true, 'c' => DudaPdf::corDe($c['res'])], DudaPdf::pct($c['margem']), $c['folga'] === null ? '×' : DudaPdf::pct($c['folga'])]; }
      $s = ['fat' => 0.0, 'fixo' => 0.0, 'var' => 0.0]; foreach ($meses as $m) foreach ($s as $k => $_) $s[$k] += $x['M'][$m][$k]; $Z = dudaMed($s['fat'], $s['fixo'], $s['var']);
      $D->tabela([['Mês', 0.14, 'E'], ['Faturamento', 0.17, 'D'], ['Custo fixo', 0.16, 'D'], ['Variável', 0.15, 'D'], ['Resultado', 0.17, 'D'], ['Margem', 0.1, 'D'], ['Folga', 0.11, 'D']], $L,
        [$mes ? 'Até ' . FL_MESES[$mes - 1] : 'No período', DudaPdf::brl($Z['fat']), DudaPdf::brl($Z['fixo']), DudaPdf::brl($Z['var']), ['t' => DudaPdf::brl($Z['res']), 'c' => DudaPdf::corDe($Z['res'])], DudaPdf::pct($Z['margem']), DudaPdf::pct($Z['folga'])], ['lh' => 15.5, 'tam' => 7.2]); }
  }

  $nome = 'relatorio-duda-' . ($dest ? 'destrinchado-' : '') . $ano . ($mes ? '-' . str_pad((string)$mes, 2, '0', STR_PAD_LEFT) : '') . '.pdf';
  return [$D->pdf('Play Space · ' . ($dest ? 'Relatório Duda destrinchado' : 'Relatório Duda') . ' ' . $per), $nome];
}
function dudaPdfSaida(array $in): void { [$pdf, $nome] = dudaPdf($in); pbSaida($pdf, $nome); }

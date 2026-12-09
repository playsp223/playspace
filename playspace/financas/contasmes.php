<?php
/* =====================================================================
   Play Space 4.04: "Gerar as contas do mês" (nas Contas a pagar)
   Pedido do dono: "faz o botão que gera as contas do mês".
   - As contas que se repetem todo mês (o aluguel, a luz, a internet, o contador...) entram no mês escolhido como contas a pagar,
     no mesmo dia do mês passado e com o valor do mês passado (o boleto pode mudar: a tela mostra para conferir e mudar o valor).
   - Qual conta se repete: a do mês passado que também veio no mês anterior (Custo Fixo), ou que veio uma vez em cada um dos
     três meses anteriores (Custo variável), ou que já entrou como "conta do mês" (por este botão ou pelo Excel das contas).
   - Ficam de fora: as parcelas (1/3, 2/3...), o investimento e o que não é de todo mês (festa, Uber, acerto, reembolso, rescisão,
     férias, 13º).
   - Não repete: a conta que já está no mês escolhido (a mesma descrição, a mesma empresa e o mesmo segmento) aparece como "já está".
   - Nada se perde: as contas geradas ficam com a origem "contas_mes" e um lote; o Desfazer (logo depois) tira só as que ainda
     estão a pagar e ninguém mudou.
   ===================================================================== */
const CM_FORA = ['festa', 'diversas', 'uber', 'acerto', 'reembolso', 'rescis', 'ferias', 'decimo terceiro'];
const CM_MESES = ['janeiro', 'fevereiro', 'marco', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
const CM_MESES_TXT = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

/* o texto para comparar: sem acento, sem número, sem o nome do mês e sem a parcela ("Aluguel nov/2026" = "Aluguel dezembro") */
function cmNorm(string $s): string {
  $s = mb_strtolower(flChave($s));
  $s = (string)preg_replace('/parc(ela)?\.?\s*\d+\s*\/\s*\d+/u', ' ', $s);
  $s = (string)preg_replace('/\b(' . implode('|', CM_MESES) . '|jan|fev|mar|abr|mai|jun|jul|ago|set|out|nov|dez)\b/u', ' ', $s);
  $s = (string)preg_replace('/\d+/u', ' ', $s);
  $s = (string)preg_replace('/[^a-z ]+/u', ' ', $s);
  return trim((string)preg_replace('/\s+/u', ' ', $s));
}
function cmChave(array $l): string { return cmNorm((string)$l['descricao']) . '|' . flChave((string)$l['filial']) . '|' . flChave((string)$l['segmento']); }
function cmMes(string $ym, int $k): string { $n = (int)substr($ym, 0, 4) * 12 + (int)substr($ym, 5, 2) - 1 + $k; return sprintf('%04d-%02d', intdiv($n, 12), $n % 12 + 1); }
/* a descrição no mês seguinte: "11/2026" vira "12/2026", "novembro" vira "dezembro", "nov/26" vira "dez/26" (e "dezembro 2026" vira "janeiro 2027").
   A abreviação (nov, dez...) só muda quando vem com o ano, para não mexer em palavras como "set" ou "mar". */
function cmAvanca(string $t, int $k): string {
  $t = (string)preg_replace_callback('/(?<![\d\/])(0?[1-9]|1[0-2])\/(20\d\d|\d\d)\b/u', function ($m) use ($k) {
    $mm = (int)$m[1] + $k; $aa = (int)$m[2]; $curto = strlen($m[2]) === 2; while ($mm > 12) { $mm -= 12; $aa++; } if ($curto) $aa %= 100;
    return sprintf(strlen($m[1]) === 2 || $mm >= 10 ? '%02d' : '%d', $mm) . '/' . ($curto ? sprintf('%02d', $aa) : $aa); }, $t);
  $abrev = array_map(fn($x) => substr($x, 0, 3), CM_MESES);
  return (string)preg_replace_callback('/\b(janeiro|fevereiro|março|marco|abril|maio|junho|julho|agosto|setembro|outubro|novembro|dezembro|jan|fev|mar|abr|mai|jun|jul|ago|set|out|nov|dez)\b(\s*(?:\/|-|de)?\s*)((?:20)?\d\d\b)?/iu', function ($m) use ($k, $abrev) {
    $w = $m[1]; $n = mb_strtolower($w); $sep = $m[2] ?? ''; $ano = $m[3] ?? '';
    $i = array_search($n === 'março' ? 'marco' : $n, CM_MESES, true); $curto = false;
    if ($i === false) { $i = array_search($n, $abrev, true); $curto = true; if ($ano === '') return $m[0]; }
    if ($i === false) return $m[0];
    $novo = CM_MESES_TXT[($i + $k) % 12]; if ($curto) $novo = mb_substr($novo, 0, 3);
    if (mb_strtoupper($w) === $w && mb_strlen($w) > 1) $novo = mb_strtoupper($novo);
    elseif (mb_substr($w, 0, 1) === mb_strtoupper(mb_substr($w, 0, 1))) $novo = mb_strtoupper(mb_substr($novo, 0, 1)) . mb_substr($novo, 1);
    if ($ano !== '') { $a = (int)$ano + intdiv($i + $k, 12); $ano = strlen($ano) === 2 ? sprintf('%02d', $a % 100) : (string)$a; }
    return $novo . $sep . $ano; }, $t);
}
function cmForaDoMes(array $l): bool {
  $d = (string)$l['descricao'] . ' ' . (string)$l['obs'];
  if (preg_match('/parc(ela)?\.?\s*\d+\s*\/\s*\d+/iu', $d)) return true;
  if (preg_match('/\b13\s*[ºo°]|\bd[eé]cimo\s+terceiro/iu', $d)) return true;
  $n = cmNorm((string)$l['descricao']); foreach (CM_FORA as $p) if (str_contains($n, $p)) return true;
  foreach (['grupo', 'segmento', 'filial'] as $c) if ((string)$l[$c] === FL_INVEST) return true;
  return false;
}
function cmEhDoMes(array $l): bool { return (string)$l['origem'] === 'contas_mes' || preg_match('/^\s*conta do m[eê]s/iu', (string)$l['obs']); }

/* a prévia: as contas do mês escolhido (e as que já estão nele) */
function cmPropostas(string $alvo): array {
  flPreparar(); $db = db();
  $P1 = cmMes($alvo, -1); $P2 = cmMes($alvo, -2); $P3 = cmMes($alvo, -3);
  $q = $db->prepare(FL_SEL . " WHERE l.removido_em IS NULL AND l.tipo = 'despesa' AND substr(l.data, 1, 7) IN (?, ?, ?, ?) ORDER BY l.data, l.id");
  $q->execute([$P3, $P2, $P1, $alvo]);
  $G = [];
  foreach ($q->fetchAll() as $l) { $m = substr((string)$l['data'], 0, 7); $G[cmChave($l)][$m][] = $l; }
  $L = []; $ja = 0; $vJa = 0.0;
  foreach ($G as $k => $pm) {
    $ult = $pm[$P1] ?? []; if (!$ult) continue;
    $boas = array_values(array_filter($ult, fn($l) => !cmForaDoMes($l))); if (!$boas) continue;
    $fixa = (string)$boas[0]['grupo'] === 'Custo Fixo' && !empty($pm[$P2]);
    $todo = count($ult) === 1 && count($pm[$P2] ?? []) === 1 && count($pm[$P3] ?? []) === 1;
    $marcada = (bool)array_filter($boas, 'cmEhDoMes');
    if (!$fixa && !$todo && !$marcada) continue;
    $existe = count($pm[$alvo] ?? []);
    foreach ($boas as $i => $l) {
      $base = (string)$l['vencimento'] !== '' ? (string)$l['vencimento'] : (string)$l['data'];
      $fim = (int)date('t', mktime(12, 0, 0, (int)substr($alvo, 5, 2), 1, (int)substr($alvo, 0, 4))); $venc = $alvo . '-' . sprintf('%02d', min(max(1, (int)substr($base, 8, 2)), $fim));
      $x = ['k' => 'c' . (int)$l['id'], 'de' => (int)$l['id'], 'venc' => $venc, 'fornecedor_id' => (int)($l['fornecedor_id'] ?? 0), 'forn' => (string)($l['fornecedor'] ?? ''),
        'desc' => cmAvanca((string)$l['descricao'], 1), 'valor' => round((float)$l['valor'], 2), 'filial' => (string)$l['filial'], 'segmento' => (string)$l['segmento'],
        'grupo' => (string)$l['grupo'], 'centro' => (string)$l['centro'], 'forma' => (string)$l['forma'], 'divisao' => (string)$l['divisao'],
        'antes' => (string)$l['situacao'] === 'aberto' ? 'a pagar' : 'paga', 'ja' => $i < $existe];
      if ($x['ja']) { $ja++; $vJa += $x['valor']; }
      $L[] = $x;
    }
  }
  usort($L, fn($a, $b) => [$a['ja'], $a['venc'], $a['desc']] <=> [$b['ja'], $b['venc'], $b['desc']]);
  $novas = array_values(array_filter($L, fn($x) => !$x['ja']));
  return ['mes' => $alvo, 'de' => $P1, 'linhas' => $L, 'n' => count($novas), 'v' => round(array_sum(array_column($novas, 'valor')), 2), 'ja' => $ja, 'vJa' => round($vJa, 2)];
}
function cmAlvo(array $in): string {
  $m = (string)($in['mes'] ?? ''); if (!preg_match('/^(\d{4})-(\d{2})$/', $m, $x) || (int)$x[2] < 1 || (int)$x[2] > 12 || (int)$x[1] < 2000 || (int)$x[1] > 2100) falha('Escolha o mês.');
  return $m;
}
function cmPrevia(array $in): array { return cmPropostas(cmAlvo($in)); }

/* lança as escolhidas (o valor pode ter mudado na tela) */
function cmGerar(array $in, array $eu): array {
  $alvo = cmAlvo($in); $P = cmPropostas($alvo); $db = db();
  $quer = array_flip(array_map('strval', (array)($in['ks'] ?? []))); $val = (array)($in['valores'] ?? []);
  $escolhidas = array_values(array_filter($P['linhas'], fn($x) => !$x['ja'] && isset($quer[$x['k']])));
  if (!$escolhidas) falha('Escolha pelo menos uma conta.');
  if (count($escolhidas) > 500) falha('São contas demais de uma vez.');
  $quem = (string)$eu['nome']; $em = agora(); $lote = 'm' . $alvo . '-' . bin2hex(random_bytes(4));
  $mesTxt = CM_MESES_TXT[(int)substr($P['de'], 5, 2) - 1];
  /* a conta dividida entre as empresas: as partes escolhidas continuam juntas (uma divisão nova) */
  $nDiv = []; foreach ($escolhidas as $x) if ($x['divisao'] !== '') $nDiv[$x['divisao']] = ($nDiv[$x['divisao']] ?? 0) + 1;
  $novaDiv = []; foreach ($nDiv as $d => $n) if ($n > 1) $novaDiv[$d] = 'd' . bin2hex(random_bytes(6));
  $ins = $db->prepare('INSERT INTO fin_lanc (' . implode(', ', FL_CAMPOS) . ", divisao, chave, origem, lote, criado_por, criado_em) VALUES (" . implode(', ', array_fill(0, count(FL_CAMPOS), '?')) . ", ?, '', 'contas_mes', ?, ?, ?)");
  $db->beginTransaction(); $n = 0; $v = 0.0;
  try {
    foreach ($escolhidas as $x) {
      $vl = array_key_exists($x['k'], $val) ? flNum($val[$x['k']]) : $x['valor'];
      if ($vl === null || $vl < 0.005) continue; if ($vl > 99999999) falha('Valor alto demais em "' . $x['desc'] . '".');
      $obs = 'Conta do mês: valor de ' . $mesTxt . ', confira o boleto';
      $r = ['tipo' => 'despesa', 'data' => $x['venc'], 'descricao' => mb_substr($x['desc'], 0, 160), 'filial' => $x['filial'], 'segmento' => $x['segmento'], 'grupo' => $x['grupo'],
        'centro' => $x['centro'], 'forma' => $x['forma'], 'qtd_criancas' => 0, 'qtd_vendas' => 0, 'valor' => round($vl, 2), 'obs' => $obs, 'data_fech' => '',
        'fornecedor_id' => $x['fornecedor_id'] ?: null, 'situacao' => 'aberto', 'vencimento' => $x['venc'], 'pago_em' => ''];
      $ins->execute(array_merge(array_map(fn($c) => $r[$c], FL_CAMPOS), [$novaDiv[$x['divisao']] ?? '', $lote, $quem, $em]));
      $n++; $v += round($vl, 2);
    }
    $db->commit();
  } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
  if (!$n) falha('Nenhuma conta com valor para lançar.');
  return ['n' => $n, 'v' => round($v, 2), 'lote' => $lote, 'em' => $em, 'mes' => $alvo];
}
/* o Desfazer: tira as contas deste lote que ainda estão a pagar e que ninguém mudou */
function cmDesfazer(array $in, array $eu): array {
  flPreparar(); $lote = (string)($in['lote'] ?? ''); if (!preg_match('/^m\d{4}-\d{2}-[0-9a-f]{8}$/', $lote)) falha('Lote inválido.');
  $q = db()->prepare("UPDATE fin_lanc SET removido_por = ?, removido_em = ? WHERE origem = 'contas_mes' AND lote = ? AND situacao = 'aberto' AND alterado_em = '' AND removido_em IS NULL");
  $q->execute([(string)$eu['nome'] . ' (desfez as contas do mês)', agora(), $lote]);
  return ['n' => $q->rowCount()];
}

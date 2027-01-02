<?php
/* =====================================================================
   Play Space 5.03 — a campanha pelo WhatsApp da Duda.
   Pedido do dono (31/12): "preciso que você faça mais um campo lá, que é esse é o WhatsApp da Duda, mais um QR Code de WhatsApp para
   escanear ... A gente tirou uma lista dos 80 clientes que compraram nos últimos 30 dias pacote e acabaram. E eu escolhi a arte que você
   fez, número 1. E eu queria já colocar um botão dentro lá do mandar 10 leads. Aí ele me mostra para quem ele está mandando e já dispara a
   mensagem com a foto."
   - Quem entra (a mesma conta da lista de 27/12, "compraram horas e estão com 1 hora ou menos"): as crianças do mesmo responsável juntas
     (pelo CPF; sem CPF, pelo telefone), o saldo de todas somado em 1 hora ou menos, e pelo menos um pacote de horas comprado nos últimos
     30 dias (pago; não conta cortesia, voucher, produto, evento nem as horas que vieram do sistema anterior).
   - Um telefone recebe uma vez só por campanha (duas famílias com o mesmo telefone: uma mensagem). Quem já recebeu não volta para a lista.
   - Sai pelo WhatsApp da Duda (o número do Insta com "Duda" no nome), um de cada vez: a tela espera uns segundos entre um e outro.
   - O número que não tem WhatsApp sai da lista; um erro do servidor do WhatsApp para o envio e a pessoa continua na fila.
   Play Space 5.05 (o dono, 02/01): "quando eu te mandar uma planilha, um exemplo dos 80 clientes, você divida ela e eu só clico um botão e
   eu consigo fazer os 10 disparos do dia ... Ontem eu não disparei, então ele precisa ficar vermelhinho."
   - A fila pode vir de uma planilha (campanha_lista), na ordem dela, no lugar da lista automática. A lista trocada fica guardada (ativo = 0).
   - Os dias não ficam gravados: o dia que passou vale pelo que saiu nele (nada = "não disparou"); o que falta é dividido de 10 em 10 a
     partir de hoje. Dia perdido não soma com o de hoje: a fila anda um dia.
   ===================================================================== */
declare(strict_types=1);
require_once __DIR__ . '/conversas-lib.php';

const CAMP_LIM_MIN = 60;    /* o saldo da família: 1 hora ou menos */
const CAMP_DIAS = 30;       /* comprou pacote nos últimos 30 dias */
const CAMP_LOTE = 10;       /* "mandar 10 leads" */
const CAMPANHAS = [
  'colar' => ['titulo' => 'Colar da Dudinha', 'img' => 'campanha/colar-dudinha-1.jpg', 'arquivo' => 'Play Space - colar da Dudinha.jpg', 'inicio' => '2027-01-01',   /* 5.05: o primeiro dia dos disparos */
    'texto' => "Oi, {responsavel}! 💛\nAqui é da Play Space. A Dudinha separou *um presente para {crianca}*: um colar para retirar aqui na recepção. 🎁\nTem chave com coroa, chave com coração e cerejinha, e {crianca} escolhe o preferido.\nÉ só passar na Play Space e falar que veio buscar o colar da Dudinha. Esperamos vocês! ✨"],
];
function campDe(string $k): array { if (!isset(CAMPANHAS[$k])) throw new RuntimeException('Campanha não encontrada.'); return ['id' => $k] + CAMPANHAS[$k]; }
function campTabela(): void {
  static $ok = false; if ($ok) return; $ok = true;
  db()->exec("CREATE TABLE IF NOT EXISTS campanha_envios (id INTEGER PRIMARY KEY, campanha TEXT NOT NULL, tel TEXT NOT NULL, chave TEXT NOT NULL DEFAULT '', crianca_id INTEGER,
    resp TEXT NOT NULL DEFAULT '', conta TEXT NOT NULL DEFAULT '', estado TEXT NOT NULL DEFAULT 'mandando', erro TEXT NOT NULL DEFAULT '', tentativas INTEGER NOT NULL DEFAULT 0,
    quando TEXT NOT NULL, por TEXT NOT NULL DEFAULT '', conversa_id INTEGER)");
  db()->exec('CREATE UNIQUE INDEX IF NOT EXISTS campanha_envios_tel ON campanha_envios (campanha, tel)');
  db()->exec("CREATE TABLE IF NOT EXISTS campanha_lista (id INTEGER PRIMARY KEY, campanha TEXT NOT NULL, lote INTEGER NOT NULL, ordem INTEGER NOT NULL, tel TEXT NOT NULL, resp TEXT NOT NULL DEFAULT '',
    criancas TEXT NOT NULL DEFAULT '[]', crianca_id INTEGER, ativo INTEGER NOT NULL DEFAULT 1, criado_em TEXT NOT NULL, por TEXT NOT NULL DEFAULT '')");   /* 5.05 */
  db()->exec('CREATE INDEX IF NOT EXISTS campanha_lista_camp ON campanha_lista (campanha, ativo, ordem)');
}
/* 5.05: de onde vem a fila ('auto' ou 'planilha'), o primeiro dia dos disparos e o dia em que a fila acabou */
function campAjuste(string $k): array { $c = cfg('camp_' . $k, null); return (is_array($c) ? $c : []) + ['fonte' => 'auto', 'inicio' => (string)(CAMPANHAS[$k]['inicio'] ?? date('Y-m-d', agoraTs())), 'fim' => '', 'arquivo' => '', 'total' => 0, 'em' => '', 'por' => '']; }
/* o mesmo telefone com ou sem o 9: o DDD e os 8 últimos números */
function campTelChave(string $tel): string { return substr($tel, 2, 2) . substr($tel, -8); }
/* a fila da planilha, na ordem dela */
function campDaPlanilha(string $k): array {
  campTabela(); $q = db()->prepare('SELECT * FROM campanha_lista WHERE campanha = ? AND ativo = 1 ORDER BY ordem, id'); $q->execute([$k]);
  return array_map(function ($r) { $cr = json_decode((string)$r['criancas'], true); $cr = is_array($cr) ? $cr : [];
    return ['k' => 'pl:' . (int)$r['id'], 'tel' => (string)$r['tel'], 'resp' => (string)$r['resp'], 'nomeResp' => campNome((string)$r['resp']), 'criancas' => $cr, 'crianca_id' => $r['crianca_id'] === null ? null : (int)$r['crianca_id'],
      'nomeCri' => (string)($cr[0] ?? $r['resp']), 'saldo' => null, 'ult' => '']; }, $q->fetchAll());
}
/* o WhatsApp da Duda: o número do Insta com "Duda" no nome */
function campConta(): ?array { foreach (zapCfg()['contas'] as $c) if (preg_match('/\bduda\b/iu', (string)$c['nome'])) return $c; return null; }
function campTel(string $t): string {
  $d = ltrim((string)preg_replace('/\D/', '', $t), '0'); if (strlen($d) === 10 || strlen($d) === 11) $d = '55' . $d;
  return preg_match('/^55\d{10,11}$/', $d) ? $d : '';
}
function campNome(string $s): string { $p = preg_split('/\s+/', trim($s)); $n = (string)($p[0] ?? ''); return $n === '' ? '' : mb_convert_case(mb_strtolower($n), MB_CASE_TITLE); }
function campJunta(array $L): string { $L = array_values($L); $n = count($L); return $n <= 1 ? (string)($L[0] ?? '') : implode(', ', array_slice($L, 0, -1)) . ' e ' . $L[$n - 1]; }
/* o pacote de horas como no caixa e na lista de 27/12 */
function campEhPacote(array $v): bool {
  $n = mb_strtoupper(trim((string)($v['servico'] ?? '')));
  if ($n === SERV_IMPORTADO || preg_match('/MICKEY|MINNIE|MINIE|K-?POP|CAF[EÉ] DA MANH/u', $n) || eventoDoServico($n) !== '') return false;
  return (int)$v['minutos'] > 0 && (float)$v['valor'] > 0 && empty($v['auto']) && (string)($v['voucher'] ?? '') === '' && (int)($v['produto_id'] ?? 0) <= 0 && ($n === '' || preg_match('/^PACOTE\b/u', $n));
}
/* a mensagem com os nomes (duas crianças: "Alice e Pedro escolhem") */
function campMensagem(array $camp, string $resp, array $criancas): string {
  $cr = campJunta($criancas); $t = (string)$camp['texto'];
  if (count($criancas) > 1) $t = str_replace('{crianca} escolhe ', '{crianca} escolhem ', $t);
  if ($cr === '') { $cr = 'vocês'; $t = str_replace(['para {crianca}*', '{crianca} escolhem ', '{crianca} escolhe '], ['para vocês*', 'vocês escolhem ', 'vocês escolhem '], $t); }
  $t = strtr($t, ['{responsavel}' => $resp !== '' ? $resp : '', '{crianca}' => $cr]);
  return trim((string)preg_replace(['/^Oi, ! /u', '/^Oi, !/u'], ['Oi! ', 'Oi!'], $t));
}
/* todos que entram agora, na ordem da fila: quem nunca foi tentado, quem acabou as horas (0 ou menos) e o pacote mais recente primeiro */
function campTodos(): array {
  $db = db(); $ini = date('Y-m-d', strtotime('-' . CAMP_DIAS . ' days')) . ' 00:00:00';
  $ult = []; $q = $db->prepare('SELECT crianca_id, servico, minutos, valor, auto, voucher, produto_id, quando FROM vendas WHERE minutos > 0 AND valor > 0 AND quando >= ?'); $q->execute([$ini]);
  foreach ($q->fetchAll() as $v) if (campEhPacote($v)) { $c = (int)$v['crianca_id']; if (!isset($ult[$c]) || (string)$v['quando'] > $ult[$c]) $ult[$c] = (string)$v['quando']; }
  if (!$ult) return [];
  $fam = []; $dig = fn($s) => (string)preg_replace('/\D/', '', (string)$s);
  foreach ($db->query("SELECT id, nome, resp, tel, tel2, cpf, doc_tipo, pacote_min, usado_min FROM criancas WHERE ativo = 1 AND lote != 'balcao' ORDER BY nome, id") as $c) {
    $cpf = (string)($c['doc_tipo'] ?? 'cpf') !== 'rne' ? $dig($c['cpf']) : ''; $t = $dig($c['tel']);
    $k = strlen($cpf) === 11 ? 'cpf:' . $cpf : (strlen($t) >= 10 ? 'tel:' . $t : 'id:' . (int)$c['id']);
    $fam[$k][] = $c;
  }
  $L = [];
  foreach ($fam as $k => $C) {
    $u = ''; foreach ($C as $c) if (isset($ult[(int)$c['id']]) && $ult[(int)$c['id']] > $u) $u = $ult[(int)$c['id']]; if ($u === '') continue;
    $tot = 0; $saldo = 0; foreach ($C as $c) { $tot += (int)$c['pacote_min']; $saldo += (int)$c['pacote_min'] - (int)$c['usado_min']; }
    if ($tot <= 0 || $saldo > CAMP_LIM_MIN) continue;
    $tel = ''; foreach (['tel', 'tel2'] as $f) { foreach ($C as $c) if (($tel = campTel((string)($c[$f] ?? ''))) !== '') break 2; }
    $resp = ''; foreach ($C as $c) if (trim((string)$c['resp']) !== '') { $resp = trim((string)$c['resp']); break; }
    $kids = []; foreach ($C as $c) { $n = campNome((string)$c['nome']); if ($n !== '' && !in_array($n, $kids, true)) $kids[] = $n; }
    $L[] = ['k' => $k, 'tel' => $tel, 'resp' => mb_convert_case(mb_strtolower($resp), MB_CASE_TITLE), 'nomeResp' => campNome($resp), 'criancas' => $kids, 'crianca_id' => (int)$C[0]['id'], 'nomeCri' => (string)$C[0]['nome'], 'saldo' => $saldo, 'ult' => substr($u, 0, 10)];
  }
  usort($L, fn($a, $b) => [$a['saldo'] > 0, $b['ult'], $a['k']] <=> [$b['saldo'] > 0, $a['ult'], $b['k']]);
  return $L;
}
/* a fila da campanha: sem quem já recebeu (ou está recebendo), sem telefone repetido; quem deu erro uma vez vai para o fim */
function campFila(string $camp): array {
  campTabela(); $env = [];
  $q = db()->prepare('SELECT tel, estado, tentativas, erro FROM campanha_envios WHERE campanha = ?'); $q->execute([$camp]);
  foreach ($q->fetchAll() as $r) { $c = campTelChave((string)$r['tel']); if (!isset($env[$c]) || (string)$env[$c]['estado'] === 'erro') $env[$c] = $r; }
  $fila = []; $erro1 = []; $vistos = []; $semTel = 0;
  foreach (campAjuste($camp)['fonte'] === 'planilha' ? campDaPlanilha($camp) : campTodos() as $l) {
    if ($l['tel'] === '') { $semTel++; continue; }
    $c = campTelChave($l['tel']); if (isset($vistos[$c])) continue; $vistos[$c] = 1;
    $e = $env[$c] ?? null;
    if ($e && ((string)$e['estado'] !== 'erro' || (int)$e['tentativas'] >= 2)) continue;
    if ($e) { $l['tel'] = (string)$e['tel']; $l['tentou'] = (string)$e['erro']; $erro1[] = $l; } else $fila[] = $l;
  }
  return ['fila' => array_merge($fila, $erro1), 'semTel' => $semTel];
}
/* 5.05: quantos foram num dia (o número sem WhatsApp também conta: foi a vez dele) */
function campDoDia(string $k, string $dia): int {
  campTabela(); $q = db()->prepare("SELECT COUNT(*) FROM campanha_envios WHERE campanha = ? AND substr(quando, 1, 10) = ? AND (estado IN ('ok', 'mandando') OR tentativas >= 2)"); $q->execute([$k, $dia]); return (int)$q->fetchColumn();
}
/* 5.05: os dias da campanha. Os que passaram (foi, foi uma parte, não disparou), hoje e os próximos, de 10 em 10 */
function campDias(string $k, int $naFila): array {
  $aj = campAjuste($k); $hoje = date('Y-m-d', agoraTs()); $mais = fn(string $d, int $n) => date('Y-m-d', strtotime($d . ' 12:00:00 ' . ($n < 0 ? '-' : '+') . abs($n) . ' days'));
  $ini = (string)$aj['inicio']; $fim = (string)$aj['fim']; $L = []; $perdidos = 0; $d = max($ini, $mais($hoje, -60));
  for (; $d < $hoje; $d = $mais($d, 1)) {
    if ($fim !== '' && $d > $fim) break;
    $n = campDoDia($k, $d); $st = $n >= CAMP_LOTE || ($n > 0 && $d === $fim) ? 'ok' : ($n > 0 ? 'parte' : 'perdeu'); if ($st === 'perdeu') $perdidos++;
    $L[] = ['dia' => $d, 'estado' => $st, 'n' => $n];
  }
  $ontem = $L ? $L[count($L) - 1] : null; $atrasado = $naFila > 0 && $ontem && $ontem['dia'] === $mais($hoje, -1) && $ontem['estado'] === 'perdeu';
  $feitos = campDoDia($k, $hoje); $falta = $ini > $hoje ? 0 : min($naFila, max(0, CAMP_LOTE - $feitos));
  if ($ini <= $hoje && ($feitos > 0 || $falta > 0)) $L[] = ['dia' => $hoje, 'estado' => $falta > 0 ? 'hoje' : 'ok', 'n' => $falta > 0 ? $feitos + $falta : $feitos];
  $resta = $naFila - $falta; $d = max($mais($hoje, 1), $ini); $prox = 0; $ultimo = $falta > 0 ? $hoje : '';
  while ($resta > 0) { $n = min(CAMP_LOTE, $resta); if ($prox < 60) $L[] = ['dia' => $d, 'estado' => 'vem', 'n' => $n]; $ultimo = $d; $resta -= $n; $prox++; $d = $mais($d, 1); }
  return ['dias' => $L, 'perdidos' => $perdidos, 'atrasado' => $atrasado && $falta > 0, 'ultimo' => $ultimo, 'hoje' => ['dia' => $hoje, 'feitos' => $feitos, 'falta' => $falta, 'comeca' => $ini > $hoje ? $ini : '']];
}
/* 5.05: depois de cada envio: a fila acabou hoje; ou ela tinha acabado e entrou gente nova (os dias voltam a contar de hoje) */
function campMarcaDia(string $k): void {
  $aj = campAjuste($k); $hoje = date('Y-m-d', agoraTs()); $antes = $aj;
  if ((string)$aj['fim'] !== '' && (string)$aj['fim'] < $hoje) { $aj['inicio'] = $hoje; $aj['fim'] = ''; }
  $aj['fim'] = campFila($k)['fila'] ? '' : $hoje;
  if ($aj !== $antes) gravarCfg('camp_' . $k, $aj);
}
/* 5.05: a planilha. $gravar = false só confere e conta. Uma linha por telefone (os filhos de linhas com o mesmo telefone ficam juntos);
   o que a planilha não diz (o nome do responsável ou da criança) vem do cadastro com o mesmo telefone */
function campPlanilha(string $k, array $in, array $u, bool $gravar): array {
  campDe($k); campTabela(); $db = db(); $hoje = date('Y-m-d', agoraTs());
  $linhas = is_array($in['linhas'] ?? null) ? array_values($in['linhas']) : []; if (!$linhas) throw new RuntimeException('Não achei clientes nessa planilha.');
  if (count($linhas) > 2000) throw new RuntimeException('Essa planilha tem linhas demais. Mande até 2.000 de cada vez.');
  $ini = (string)($in['inicio'] ?? ''); if (!preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $ini, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) throw new RuntimeException('Confira o primeiro dia dos disparos.');
  if ($ini < date('Y-m-d', agoraTs() - 31 * 86400) || $ini > date('Y-m-d', agoraTs() + 92 * 86400)) throw new RuntimeException('O primeiro dia fica entre 1 mês atrás e 3 meses para a frente.');
  $G = []; $semTel = 0; $rep = 0;
  foreach ($linhas as $l) {
    $tel = campTel(is_scalar($l['tel'] ?? '') ? (string)($l['tel'] ?? '') : ''); if ($tel === '') { $semTel++; continue; }
    $c = campTelChave($tel); $resp = mb_substr(trim((string)preg_replace('/\s+/u', ' ', is_scalar($l['resp'] ?? '') ? (string)($l['resp'] ?? '') : '')), 0, 80);
    if (isset($G[$c])) $rep++; else $G[$c] = ['tel' => $tel, 'resp' => '', 'criancas' => [], 'crianca_id' => null];
    if ($G[$c]['resp'] === '' && $resp !== '') $G[$c]['resp'] = mb_convert_case(mb_strtolower($resp), MB_CASE_TITLE);
    foreach (is_array($l['criancas'] ?? null) ? $l['criancas'] : [] as $n) { $n = is_scalar($n) ? mb_substr(campNome((string)$n), 0, 40) : ''; if ($n !== '' && !in_array($n, $G[$c]['criancas'], true) && count($G[$c]['criancas']) < 8) $G[$c]['criancas'][] = $n; }
  }
  if (!$G) throw new RuntimeException('Nenhum telefone com DDD nessa planilha. Confira a coluna do telefone.');
  $cad = [];
  foreach ($db->query("SELECT id, nome, resp, tel, tel2 FROM criancas WHERE ativo = 1 AND lote != 'balcao' ORDER BY id") as $x) foreach (array_unique(array_filter([campTel((string)$x['tel']), campTel((string)($x['tel2'] ?? ''))])) as $t) { $c = campTelChave($t); if (isset($G[$c])) $cad[$c][] = $x; }
  foreach ($G as $c => &$g) { $C = $cad[$c] ?? []; if (!$C) continue;
    $g['crianca_id'] = (int)$C[0]['id'];
    foreach ($C as $x) if ($g['criancas'] && campNome((string)$x['nome']) === $g['criancas'][0]) { $g['crianca_id'] = (int)$x['id']; break; }
    if ($g['resp'] === '') $g['resp'] = mb_convert_case(mb_strtolower(trim((string)$C[0]['resp'])), MB_CASE_TITLE);
    if (!$g['criancas']) foreach ($C as $x) { $n = campNome((string)$x['nome']); if ($n !== '' && !in_array($n, $g['criancas'], true)) $g['criancas'][] = $n; }
  } unset($g);
  $q = $db->prepare("SELECT tel FROM campanha_envios WHERE campanha = ? AND (estado != 'erro' OR tentativas >= 2)"); $q->execute([$k]); $foi = []; foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $t) $foi[campTelChave((string)$t)] = 1;
  $ja = count(array_intersect_key($G, $foi)); $nova = count($G) - $ja; if ($nova <= 0) throw new RuntimeException('Todos dessa planilha já receberam esta campanha.');
  $r = ['total' => count($G), 'naFila' => $nova, 'jaReceberam' => $ja, 'semTelefone' => $semTel, 'repetidos' => $rep, 'grupos' => (int)ceil($nova / CAMP_LOTE), 'ultimoGrupo' => $nova % CAMP_LOTE ?: CAMP_LOTE, 'lote' => CAMP_LOTE,
    'sai' => campAjuste($k)['fonte'] === 'planilha' ? count(campFila($k)['fila']) : 0];
  if (!$gravar) return $r;
  $arq = mb_substr(trim((string)preg_replace('/[\x00-\x1F]+/u', ' ', is_scalar($in['arquivo'] ?? '') ? (string)($in['arquivo'] ?? '') : '')), 0, 80); $por = (string)($u['nome'] ?? '');
  $db->beginTransaction();
  try {
    $q = $db->prepare('SELECT COALESCE(MAX(lote), 0) + 1 FROM campanha_lista WHERE campanha = ?'); $q->execute([$k]); $lote = (int)$q->fetchColumn();
    $db->prepare('UPDATE campanha_lista SET ativo = 0 WHERE campanha = ? AND ativo = 1')->execute([$k]);
    $ins = $db->prepare('INSERT INTO campanha_lista (campanha, lote, ordem, tel, resp, criancas, crianca_id, criado_em, por) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'); $o = 0;
    foreach ($G as $g) $ins->execute([$k, $lote, ++$o, $g['tel'], $g['resp'], json_encode($g['criancas'], JSON_UNESCAPED_UNICODE), $g['crianca_id'], agora(), $por]);
    gravarCfg('camp_' . $k, ['fonte' => 'planilha', 'inicio' => $ini, 'fim' => '', 'arquivo' => $arq, 'total' => count($G), 'em' => agora(), 'por' => $por]);
    $db->commit();
  } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
  return $r;
}
/* 5.05: de volta para a lista automática (a planilha sai da fila e fica guardada) */
function campAuto(string $k): void {
  campDe($k); campTabela(); db()->prepare('UPDATE campanha_lista SET ativo = 0 WHERE campanha = ? AND ativo = 1')->execute([$k]);
  gravarCfg('camp_' . $k, ['fonte' => 'auto', 'arquivo' => '', 'total' => 0, 'em' => agora(), 'fim' => ''] + campAjuste($k));
}
function campContagem(string $camp): array {
  campTabela(); $q = db()->prepare("SELECT SUM(estado = 'ok'), SUM(estado = 'mandando'), SUM(estado = 'erro' AND tentativas >= 2) FROM campanha_envios WHERE campanha = ?"); $q->execute([$camp]); $r = $q->fetch(PDO::FETCH_NUM);
  return ['enviados' => (int)$r[0] + (int)$r[1], 'naoDeu' => (int)$r[2]];
}
function campContaPublica(?array $c): ?array { return $c ? ['id' => (string)$c['id'], 'nome' => (string)$c['nome'], 'numero' => (string)($c['numero'] ?? ''), 'conectado' => (string)($c['conectado_em'] ?? '') !== ''] : null; }
/* o resumo da campanha e os próximos 10, com a mensagem de cada um */
function campResumo(string $k): array {
  $camp = campDe($k); $f = campFila($k); $n = campContagem($k); $aj = campAjuste($k); $pl = $aj['fonte'] === 'planilha';
  $prox = array_map(fn($l) => ['k' => $l['k'], 'tel' => $l['tel'], 'resp' => $l['resp'], 'criancas' => $l['criancas'], 'saldo' => $l['saldo'], 'ult' => $l['ult'], 'tentou' => (string)($l['tentou'] ?? ''),
    'mensagem' => campMensagem($camp, $l['nomeResp'], $l['criancas'])], array_slice($f['fila'], 0, CAMP_LOTE));
  return ['campanha' => ['id' => $k, 'titulo' => $camp['titulo'], 'img' => $camp['img'], 'texto' => $camp['texto']], 'regra' => $pl ? '' : 'Compraram pacote de horas nos últimos ' . CAMP_DIAS . ' dias e estão com 1 hora ou menos',
    'planilha' => $pl ? ['arquivo' => (string)$aj['arquivo'], 'total' => (int)$aj['total'], 'em' => (string)$aj['em'], 'por' => (string)$aj['por']] : null, 'inicio' => (string)$aj['inicio'], 'agenda' => campDias($k, count($f['fila'])),
    'faltam' => count($f['fila']), 'enviados' => $n['enviados'], 'naoDeu' => $n['naoDeu'], 'semTelefone' => $f['semTel'], 'lote' => CAMP_LOTE, 'proximos' => $prox, 'conta' => campContaPublica(campConta())];
}
function campImagem(array $camp): string {
  $f = dirname(__DIR__) . '/insta/' . $camp['img']; $b = is_file($f) ? (string)file_get_contents($f) : '';
  if (strlen($b) < 1000) throw new RuntimeException('A arte da campanha não está no servidor (insta/' . $camp['img'] . ').');
  return 'data:image/jpeg;base64,' . base64_encode($b);
}
function campContaPronta(): array {
  $c = campConta(); if (!$c) throw new RuntimeException('Ligue o WhatsApp da Duda primeiro (o QR Code logo acima).');
  if ((string)($c['conectado_em'] ?? '') === '') throw new RuntimeException('O WhatsApp da Duda está desconectado. Leia o QR Code de novo.');
  return $c;
}
/* manda para um lead da fila (a tela chama um de cada vez). "pulou": já recebeu ou saiu da lista; "parar": o problema é do WhatsApp da Duda */
function campEnviar(string $k, string $chave, string $tel, array $u, bool $extra = false): array {
  $camp = campDe($k); $conta = campContaPronta(); campTabela(); $db = db();
  if (!$extra && campDoDia($k, date('Y-m-d', agoraTs())) >= CAMP_LOTE) return ['enviado' => false, 'parar' => true, 'erro' => 'Os ' . CAMP_LOTE . ' de hoje já foram.'];   /* 5.05: dois aparelhos ao mesmo tempo não passam dos 10 */
  $l = null; foreach (campFila($k)['fila'] as $x) if ($x['k'] === $chave) { $l = $x; break; }
  if (!$l || ($tel !== '' && $l['tel'] !== $tel)) return ['enviado' => false, 'pulou' => true, 'motivo' => 'Já recebeu ou saiu da lista.'];
  $img = campImagem($camp); $msg = campMensagem($camp, $l['nomeResp'], $l['criancas']);
  $q = $db->prepare('SELECT * FROM campanha_envios WHERE campanha = ? AND tel = ?'); $q->execute([$k, $l['tel']]); $antes = $q->fetch() ?: null;
  if ($antes) { $up = $db->prepare("UPDATE campanha_envios SET estado = 'mandando', quando = ?, por = ? WHERE id = ? AND estado = 'erro'"); $up->execute([agora(), (string)($u['nome'] ?? ''), (int)$antes['id']]);
    if ($up->rowCount() !== 1) return ['enviado' => false, 'pulou' => true, 'motivo' => 'Já está sendo mandado.']; }
  else { try { $db->prepare('INSERT INTO campanha_envios (campanha, tel, chave, crianca_id, resp, conta, estado, quando, por) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
      ->execute([$k, $l['tel'], $l['k'], $l['crianca_id'], $l['resp'], (string)$conta['id'], 'mandando', agora(), (string)($u['nome'] ?? '')]); }
    catch (PDOException $e) { return ['enviado' => false, 'pulou' => true, 'motivo' => 'Já está sendo mandado.']; } }
  try { $r = cvEnviarImagem(0, (string)$conta['id'], $l['tel'], $img, $msg, (string)$camp['arquivo']); }
  catch (Throwable $e) {
    $m = $e->getMessage();
    if (preg_match('/não tem WhatsApp|WhatsApp do cliente/u', $m)) {   /* o número da pessoa: sai da fila */
      $db->prepare("UPDATE campanha_envios SET estado = 'erro', erro = ?, tentativas = 2 WHERE campanha = ? AND tel = ?")->execute([mb_substr($m, 0, 300), $k, $l['tel']]); campMarcaDia($k);
      return ['enviado' => false, 'erro' => $m]; }
    if ($antes) $db->prepare("UPDATE campanha_envios SET estado = 'erro' WHERE id = ?")->execute([(int)$antes['id']]);   /* o WhatsApp da Duda: a pessoa volta como estava */
    else $db->prepare("DELETE FROM campanha_envios WHERE campanha = ? AND tel = ? AND estado = 'mandando'")->execute([$k, $l['tel']]);
    if (preg_match('/desconectad/u', $m)) $m = 'O WhatsApp da Duda está desconectado. Leia o QR Code de novo (no alto desta tela) e mande o resto depois.';
    return ['enviado' => false, 'parar' => true, 'erro' => $m];
  }
  $db->prepare("UPDATE campanha_envios SET estado = 'ok', erro = '', tentativas = tentativas + 1, conversa_id = ?, conta = ? WHERE campanha = ? AND tel = ?")->execute([(int)$r['conversa'] ?: null, (string)$conta['id'], $k, $l['tel']]);
  campMarcaDia($k);
  registrar('alt', $l['crianca_id'], $l['nomeCri'], 'Campanha ' . $camp['titulo'] . ' enviada no WhatsApp ' . $conta['nome'] . ' para ' . $l['tel']);
  return ['enviado' => true, 'conversa' => (int)$r['conversa']];
}
/* o teste: a mesma arte e a mesma mensagem (com nomes de exemplo) para um celular digitado; não entra na lista */
function campTeste(string $k, string $tel): array {
  $camp = campDe($k); $conta = campContaPronta(); $t = campTel($tel); if ($t === '') throw new RuntimeException('Digite o celular com DDD para receber o teste.');
  $r = cvEnviarImagem(0, (string)$conta['id'], $t, campImagem($camp), "(TESTE)\n" . campMensagem($camp, 'Carla', ['Maria']), (string)$camp['arquivo']);
  return ['enviado' => true, 'para' => $t, 'conversa' => (int)$r['conversa']];
}

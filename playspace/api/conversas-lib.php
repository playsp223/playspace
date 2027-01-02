<?php
/* =====================================================================
   Play Space 2.70 — Insta: as conversas do Instagram e do WhatsApp da loja num lugar só, para o gestor ver (4.43: o Instagram também se
   responde daqui, veja cvEnviar; o WhatsApp continua só para ver, a equipe responde no celular, como sempre). Pedido do dono: "um módulo tipo notas ... fazer um traqueamento com o Instagram,
   de maneira com que eu conecte a minha conta e eu consiga visualizar as mensagens e receba notificação ... e também já a parte de conectar
   o WhatsApp para que a gente visualize também o WhatsApp".
   - Instagram: a API oficial da Meta (Instagram API com o login do Instagram). O gestor cria o app na Meta (grátis), põe aqui o ID e a chave
     secreta do app e conecta cada conta profissional pelo botão (o Instagram pergunta se libera). As mensagens chegam pelo webhook, na hora,
     e por uma conferência de tempos em tempos (a lista de conversas da API, com as mensagens mais novas de cada uma).
   - WhatsApp: pela Evolution API (como o WhatsApp Web: lê o QR Code no celular da loja), num servidor à parte. Cada número da loja é uma
     instância; o webhook traz cada mensagem (do cliente e da loja) e, ao conectar, as conversas antigas.
   - Aviso no celular do gestor (os mesmos avisos dos pedidos de autorização): quando um cliente começa uma conversa (a primeira mensagem,
     ou a primeira depois de um dia sem falar). Não apita a cada mensagem.
   Os segredos (a chave do app, os acessos das contas, a chave da Evolution) ficam no banco do Play Space, fora do site; a tela só vê o fim.
   ===================================================================== */
declare(strict_types=1);
require_once __DIR__ . '/whats-lib.php';

const IG_GRAPH = 'https://graph.instagram.com/v23.0';
const IG_TOKEN = 'https://api.instagram.com/oauth/access_token';
const IG_AUTORIZA = 'https://www.instagram.com/oauth/authorize';
const IG_ESCOPO = 'instagram_business_basic,instagram_business_manage_messages';
const CV_UM_DIA = 86400;
const CV_PADRAO = ['avisos' => true];

/* ---------- as tabelas ---------- */
function cvTabelas(): void {
  static $ok = false; if ($ok) return; $ok = true; $db = db();
  $db->exec("CREATE TABLE IF NOT EXISTS cv_conversas (id INTEGER PRIMARY KEY, canal TEXT NOT NULL, conta TEXT NOT NULL, contato TEXT NOT NULL, nome TEXT NOT NULL DEFAULT '',
    usuario TEXT NOT NULL DEFAULT '', foto TEXT NOT NULL DEFAULT '', tel TEXT NOT NULL DEFAULT '', ps_id INTEGER, ultima TEXT NOT NULL DEFAULT '', ultima_de TEXT NOT NULL DEFAULT '',
    ultima_em TEXT, nao_lidas INTEGER NOT NULL DEFAULT 0, cliente_em TEXT, loja_em TEXT, criado_em TEXT NOT NULL, ext TEXT NOT NULL DEFAULT '', UNIQUE (canal, conta, contato))");
  $db->exec('CREATE INDEX IF NOT EXISTS cv_conversas_ultima ON cv_conversas (ultima_em)');
  $db->exec("CREATE TABLE IF NOT EXISTS cv_mensagens (id INTEGER PRIMARY KEY, conversa_id INTEGER NOT NULL, ext_id TEXT NOT NULL, de TEXT NOT NULL, texto TEXT NOT NULL DEFAULT '',
    tipo TEXT NOT NULL DEFAULT 'texto', midia TEXT NOT NULL DEFAULT '', quando TEXT NOT NULL, UNIQUE (conversa_id, ext_id))");
  $db->exec('CREATE INDEX IF NOT EXISTS cv_mensagens_conversa ON cv_mensagens (conversa_id, quando)');
  $db->exec('CREATE INDEX IF NOT EXISTS cv_mensagens_quando ON cv_mensagens (quando)');   /* 4.31: o painel procura pelo período */
  /* 4.87: o "@lid" do cliente no WhatsApp (o endereço novo, sem o número): a resposta dada no celular da loja às vezes só vem com ele */
  $tem = false; foreach ($db->query('PRAGMA table_info(cv_conversas)')->fetchAll() as $c) if ((string)$c['name'] === 'lid') $tem = true;
  if (!$tem) { try { $db->exec("ALTER TABLE cv_conversas ADD COLUMN lid TEXT NOT NULL DEFAULT ''"); } catch (Throwable $e) { } }
  $db->exec('CREATE INDEX IF NOT EXISTS cv_conversas_lid ON cv_conversas (lid)');
  /* 4.90: a lixeirinha. A mensagem apagada não sai da tabela (a conferência do WhatsApp não traz de volta): fica marcada e vai para
     Excluídas, de onde volta. "apagada_todos" = apagada também no WhatsApp do cliente; "mudou_em" avisa as outras telas abertas */
  $cm = array_map(fn($c) => (string)$c['name'], $db->query('PRAGMA table_info(cv_mensagens)')->fetchAll());
  foreach (['apagada_em' => 'TEXT', 'apagada_por' => "TEXT NOT NULL DEFAULT ''", 'apagada_todos' => 'INTEGER NOT NULL DEFAULT 0', 'mudou_em' => 'TEXT'] as $col => $tipo)
    if (!in_array($col, $cm, true)) { try { $db->exec("ALTER TABLE cv_mensagens ADD COLUMN $col $tipo"); } catch (Throwable $e) { } }
  $db->exec('CREATE INDEX IF NOT EXISTS cv_mensagens_apagada ON cv_mensagens (apagada_em)');
  $db->exec('CREATE INDEX IF NOT EXISTS cv_mensagens_mudou ON cv_mensagens (mudou_em)');
  /* 4.91: "Resolvida" (a conversa sai de "Esperando resposta" sem a loja responder; volta sozinha quando o cliente escreve de novo),
     quando a conversa começou (a aba Novas) e "mudou_em" da conversa (as outras telas abertas veem o Resolvida) */
  $cc = array_map(fn($c) => (string)$c['name'], $db->query('PRAGMA table_info(cv_conversas)')->fetchAll()); $novaPrim = !in_array('primeira_em', $cc, true);
  foreach (['resolvida_em' => 'TEXT', 'resolvida_por' => "TEXT NOT NULL DEFAULT ''", 'primeira_em' => 'TEXT', 'mudou_em' => 'TEXT'] as $col => $tipo)
    if (!in_array($col, $cc, true)) { try { $db->exec("ALTER TABLE cv_conversas ADD COLUMN $col $tipo"); } catch (Throwable $e) { } }
  if ($novaPrim) { try { $db->exec('UPDATE cv_conversas SET primeira_em = (SELECT MIN(m.quando) FROM cv_mensagens m WHERE m.conversa_id = cv_conversas.id) WHERE primeira_em IS NULL'); } catch (Throwable $e) { } }
  $db->exec('CREATE INDEX IF NOT EXISTS cv_conversas_mudou ON cv_conversas (mudou_em)');
}
/* 4.91: a última vez que a loja cuidou da conversa: a última resposta ou o "Resolvida" ('' = nunca) */
function cvVez(array $c): string { return max((string)($c['loja_em'] ?? ''), (string)($c['resolvida_em'] ?? '')); }
function cvSem(array $c): bool { return $c['cliente_em'] !== null && cvVez($c) < (string)$c['cliente_em']; }
const CV_VEZ_SQL = "MAX(COALESCE(%sloja_em, ''), COALESCE(%sresolvida_em, ''))";
/* marcar (ou desfazer) o Resolvida; resolver também marca como lida */
function cvResolver(int $id, bool $desfaz, array $u): array {
  $db = db(); $q = $db->prepare('SELECT * FROM cv_conversas WHERE id = ?'); $q->execute([$id]); $c = $q->fetch(); if (!$c) falha('Conversa não encontrada.', 404);
  if ($desfaz) $db->prepare("UPDATE cv_conversas SET resolvida_em = NULL, resolvida_por = '', mudou_em = ? WHERE id = ?")->execute([agora(), $id]);
  else $db->prepare('UPDATE cv_conversas SET resolvida_em = ?, resolvida_por = ?, nao_lidas = 0, mudou_em = ? WHERE id = ?')->execute([agora(), primeiroNome((string)$u['nome']), agora(), $id]);
  $q->execute([$id]); return cvComEspera([$q->fetch()])[0];
}
function cvCfg(): array { $c = cfg('conversas', null); return (is_array($c) ? $c : []) + CV_PADRAO; }
function cvTxt(string $s, int $max): string { $s = trim((string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s)); return mb_substr($s, 0, $max); }
function cvQuando(int $ts): string { return date('Y-m-d H:i:s', $ts); }
/* 4.67: um "nome" só de números não é nome (a Evolution põe o número do contato no lugar do nome quando não sabe) */
function cvNomeOk(string $n): string { $n = trim($n); return preg_match('/^[\d\s+().@-]*$/', $n) ? '' : $n; }
function cvTsDe($v): int {   /* a hora vinda de fora: segundos, milissegundos ou texto ISO */
  if (is_numeric($v)) { $n = (int)$v; return $n > 20000000000 ? intdiv($n, 1000) : $n; }
  $t = strtotime((string)$v); return $t ?: agoraTs();
}

/* ---------- guardar uma mensagem (de onde vier) ----------
   $m: ext (id da mensagem lá fora), de ('cliente' | 'loja'), texto, tipo (texto, foto, video, audio, arquivo, figurinha, outro), midia (endereço),
   ts (a hora, em segundos). $info: nome, usuario, foto, tel do contato. $aovivo: chegou agora (conta como não lida e pode avisar); a
   importação do histórico não avisa nem marca. Devolve o id da conversa (ou 0 se a mensagem já estava guardada). */
$GLOBALS['CV_AVISOS'] = [];
function cvGuardar(string $canal, string $conta, string $contato, array $m, array $info = [], bool $aovivo = true): int {
  cvTabelas(); $db = db(); $contato = cvTxt($contato, 120); if ($contato === '') return 0;
  $q = $db->prepare('SELECT * FROM cv_conversas WHERE canal = ? AND conta = ? AND contato = ?'); $q->execute([$canal, $conta, $contato]); $cv = $q->fetch();
  $nome = cvNomeOk(cvTxt((string)($info['nome'] ?? ''), 120)); $usu = cvTxt((string)($info['usuario'] ?? ''), 80); $foto = cvTxt((string)($info['foto'] ?? ''), 900); $tel = preg_replace('/\D/', '', (string)($info['tel'] ?? ''));
  if (!$cv) {
    /* o WhatsApp de um cliente do Play Space (pelo telefone do cadastro): o nome do cadastro no lugar do nome do perfil */
    $ps = null; if ($canal === 'wa' && $tel !== '') { try { $c = criancaPorTelefone($tel); if ($c) { $ps = (int)$c['id']; $nome = (string)($c['resp'] ?: $c['nome']); } } catch (Throwable $e) { } }
    $db->prepare('INSERT OR IGNORE INTO cv_conversas (canal, conta, contato, nome, usuario, foto, tel, ps_id, criado_em) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute([$canal, $conta, $contato, $nome, $usu, $foto, $tel, $ps, agora()]);
    $q->execute([$canal, $conta, $contato]); $cv = $q->fetch(); if (!$cv) return 0;
  } else {
    $trocaNome = $nome !== '' && $nome !== $cv['nome'] && (cvNomeOk((string)$cv['nome']) === '' || (($m['de'] ?? '') === 'cliente' && $cv['ps_id'] === null));   /* (o nome do cadastro do Play Space fica) */
    if ($trocaNome || ($usu !== '' && $usu !== $cv['usuario']) || ($foto !== '' && $foto !== $cv['foto']))
      $db->prepare('UPDATE cv_conversas SET nome = ?, usuario = ?, foto = ? WHERE id = ?')->execute([$trocaNome ? $nome : $cv['nome'], $usu !== '' ? $usu : $cv['usuario'], $foto !== '' ? $foto : $cv['foto'], (int)$cv['id']]);
  }
  $de = ($m['de'] ?? '') === 'loja' ? 'loja' : 'cliente'; $ts = (int)($m['ts'] ?? agoraTs()); $quando = cvQuando($ts);
  $texto = cvTxt((string)($m['texto'] ?? ''), 4000); $tipo = preg_match('/^(texto|foto|video|audio|arquivo|figurinha|outro)$/', (string)($m['tipo'] ?? '')) ? (string)$m['tipo'] : 'texto';
  if ($texto === '' && $tipo === 'texto') $tipo = 'outro';
  $ext = cvTxt((string)($m['ext'] ?? ''), 200); if ($ext === '') $ext = 'h' . substr(sha1($de . '|' . $texto . '|' . $ts), 0, 24);
  if ($de === 'loja') {   /* 4.43: a resposta mandada pelo Insta ("env:" + o número de lá) volta pela conferência ou pelo webhook: é a mesma */
    if (strncmp($ext, 'env:', 4) === 0) { $e = $db->prepare('SELECT 1 FROM cv_mensagens WHERE conversa_id = ? AND ext_id = ?'); $e->execute([(int)$cv['id'], substr($ext, 4)]); if ($e->fetchColumn()) return 0; }
    else {
      $e = $db->prepare("SELECT id FROM cv_mensagens WHERE conversa_id = ? AND de = 'loja' AND ext_id LIKE 'env:%' AND (ext_id = ? OR (texto = ? AND quando BETWEEN ? AND ?)) ORDER BY ext_id = ? DESC, id LIMIT 1");
      $e->execute([(int)$cv['id'], 'env:' . $ext, $texto, cvQuando($ts - 900), cvQuando($ts + 900), 'env:' . $ext]); $x = $e->fetchColumn();
      if ($x) { $db->prepare('UPDATE OR IGNORE cv_mensagens SET ext_id = ? WHERE id = ?')->execute([$ext, (int)$x]); return 0; }
    }
  }
  $ins = $db->prepare('INSERT OR IGNORE INTO cv_mensagens (conversa_id, ext_id, de, texto, tipo, midia, quando) VALUES (?, ?, ?, ?, ?, ?, ?)');
  $ins->execute([(int)$cv['id'], $ext, $de, $texto, $tipo, cvTxt((string)($m['midia'] ?? ''), 900), $quando]);
  if ($ins->rowCount() < 1) {   /* 4.87: já estava guardada sem dar para ler (a mensagem de empresa, como a do Uber): agora com o texto */
    if ($texto !== '' || $tipo !== 'outro') { $u = $db->prepare("UPDATE cv_mensagens SET texto = ?, tipo = ? WHERE conversa_id = ? AND ext_id = ? AND tipo = 'outro' AND texto = ''"); $u->execute([$texto, $tipo, (int)$cv['id'], $ext]); if ($u->rowCount() > 0) cvRefazResumo((int)$cv['id']); }
    return 0;
  }
  $resumo = $texto !== '' ? $texto : CV_RESUMO[$tipo];
  $sets = []; $vals = [];
  if (($cv['primeira_em'] ?? null) === null || $quando < (string)$cv['primeira_em']) { $sets[] = 'primeira_em = ?'; $vals[] = $quando; }   /* 4.91 */
  if ($cv['ultima_em'] === null || $quando >= (string)$cv['ultima_em']) { $sets[] = 'ultima = ?'; $vals[] = mb_substr($resumo, 0, 300); $sets[] = 'ultima_de = ?'; $vals[] = $de; $sets[] = 'ultima_em = ?'; $vals[] = $quando; }
  if ($de === 'cliente') {
    if ($cv['cliente_em'] === null || $quando > (string)$cv['cliente_em']) { $sets[] = 'cliente_em = ?'; $vals[] = $quando; }
    if ($aovivo) { $sets[] = 'nao_lidas = nao_lidas + 1';
      /* 5.06: a Resolvida some da lista; a mensagem escrita antes do check, mas que só chegou depois dele, traz a conversa de volta (ninguém a viu) */
      if (($cv['resolvida_em'] ?? null) !== null && $quando <= (string)$cv['resolvida_em']) { $sets[] = 'resolvida_em = NULL'; $sets[] = "resolvida_por = ''"; }
      /* o aviso: conversa nova (nunca falou) ou a primeira mensagem depois de um dia sem falar; só da mensagem que acabou de chegar (até 2 h) */
      $antes = $cv['cliente_em'] === null ? 0 : (int)strtotime((string)$cv['cliente_em']);
      if ((!$antes || $ts - $antes >= CV_UM_DIA) && agoraTs() - $ts < 7200) $GLOBALS['CV_AVISOS'][] = ['id' => (int)$cv['id'], 'nova' => !$antes, 'resumo' => $resumo];
    }
  } elseif ($cv['loja_em'] === null || $quando > (string)$cv['loja_em']) { $sets[] = 'loja_em = ?'; $vals[] = $quando; }
  if ($sets) { $vals[] = (int)$cv['id']; $db->prepare('UPDATE cv_conversas SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals); }
  return (int)$cv['id'];
}
const CV_RESUMO = ['texto' => 'Mensagem', 'foto' => '📷 Foto', 'video' => '🎬 Vídeo', 'audio' => '🎤 Áudio', 'arquivo' => '📎 Arquivo', 'figurinha' => 'Figurinha', 'outro' => 'Mensagem'];
/* 4.87: a linha da conversa refeita pelas mensagens guardadas (a última, quando o cliente falou e quando a loja respondeu) */
function cvRefazResumo(int $id, int $maisNaoLidas = 0): void {
  $db = db(); $u = $db->prepare('SELECT de, texto, tipo, quando FROM cv_mensagens WHERE conversa_id = ? AND apagada_em IS NULL ORDER BY quando DESC, id DESC LIMIT 1'); $u->execute([$id]); $x = $u->fetch();
  $q = $db->prepare("SELECT MAX(CASE WHEN de = 'cliente' THEN quando END), MAX(CASE WHEN de = 'loja' THEN quando END), MIN(quando) FROM cv_mensagens WHERE conversa_id = ? AND apagada_em IS NULL"); $q->execute([$id]); $mx = $q->fetch(PDO::FETCH_NUM) ?: [null, null, null];
  $resumo = $x ? ((string)$x['texto'] !== '' ? (string)$x['texto'] : (CV_RESUMO[(string)$x['tipo']] ?? 'Mensagem')) : '';
  $db->prepare('UPDATE cv_conversas SET ultima = ?, ultima_de = ?, ultima_em = ?, cliente_em = ?, loja_em = ?, primeira_em = COALESCE(?, primeira_em), nao_lidas = nao_lidas + ? WHERE id = ?')
    ->execute([mb_substr($resumo, 0, 300), $x ? (string)$x['de'] : '', $x ? (string)$x['quando'] : null, $mx[0], $mx[1], $mx[2], $maisNaoLidas, $id]);
}
/* depois da resposta (quem pediu não espera): solta a trava de escrita do Play Space antes (a conferência pode levar uns segundos) */
function cvDepois(callable $f): void {
  require_once __DIR__ . '/push-lib.php';
  pushDepois(function () use ($f) { if (isset($GLOBALS['_trava'])) { @flock($GLOBALS['_trava'], LOCK_UN); @fclose($GLOBALS['_trava']); unset($GLOBALS['_trava']); } $f(); });
}
/* os avisos juntados neste pedido saem depois da resposta */
function cvAvisarDepois(): void {
  if (!$GLOBALS['CV_AVISOS'] || !empty($GLOBALS['CV_AVISOS_MARCADO'])) return; $GLOBALS['CV_AVISOS_MARCADO'] = true;
  cvDepois(function () { $L = $GLOBALS['CV_AVISOS']; $GLOBALS['CV_AVISOS'] = []; foreach ($L as $a) cvAvisar($a); });
}
function cvAvisar(array $a): array {
  if (empty(cvCfg()['avisos'])) return ['ok' => 0];
  require_once __DIR__ . '/push-lib.php';
  $q = db()->prepare('SELECT * FROM cv_conversas WHERE id = ?'); $q->execute([$a['id']]); $cv = $q->fetch(); if (!$cv) return ['ok' => 0];
  $L = array_values(array_filter(db()->query('SELECT i.*, u.papel FROM push_inscricoes i JOIN usuarios u ON u.id = i.usuario_id AND u.ativo = 1 ORDER BY i.id')->fetchAll(), fn($i) => (string)$i['papel'] === 'gestor'));
  if (!$L) return ['ok' => 0];
  $quem = cvNome($cv); $onde = cvContaNome((string)$cv['canal'], (string)$cv['conta']);
  $t = ($cv['canal'] === 'ig' ? 'Instagram' : 'WhatsApp') . ($onde !== '' ? ' · ' . $onde : '') . ($a['nova'] ? ' · conversa nova' : ' · voltou a falar');
  return pushMandar($L, fn($i) => ['t' => $t, 'b' => mb_substr($quem . ': ' . $a['resumo'], 0, 180), 'tag' => 'cv-' . (int)$cv['id'], 'url' => './insta/#c=' . (int)$cv['id']]);
}
function cvNome(array $cv): string {
  if (cvNomeOk((string)$cv['nome']) !== '') return (string)$cv['nome'];
  if ($cv['usuario'] !== '') return '@' . $cv['usuario'];
  $t = (string)$cv['tel']; if (strlen($t) >= 12 && substr($t, 0, 2) === '55') { $d = substr($t, 2); return '(' . substr($d, 0, 2) . ') ' . (strlen($d) === 11 ? substr($d, 2, 1) . ' ' . substr($d, 3, 4) . '-' . substr($d, 7) : substr($d, 2, 4) . '-' . substr($d, 6)); }
  return $t !== '' ? '+' . $t : 'Cliente';
}
function cvContaNome(string $canal, string $conta): string {
  if ($canal === 'ig') { foreach (array_merge(igCfg()['contas'], zrCfg()['contas']) as $c) if ((string)$c['id'] === $conta) return '@' . $c['usuario']; return ''; }
  foreach (zapCfg()['contas'] as $c) if ((string)$c['id'] === $conta) return (string)$c['nome']; return '';
}
function cvPublica(array $c): array {
  return ['id' => (int)$c['id'], 'canal' => (string)$c['canal'], 'conta' => (string)$c['conta'], 'nome' => cvNome($c), 'usuario' => (string)$c['usuario'], 'foto' => (string)$c['foto'],
    'tel' => (string)$c['tel'], 'cliente' => $c['ps_id'] !== null, 'ultima' => (string)$c['ultima'], 'ultimaDe' => (string)$c['ultima_de'], 'em' => (string)($c['ultima_em'] ?? $c['criado_em']),
    'naoLidas' => (int)$c['nao_lidas'], 'semResposta' => cvSem($c),
    /* 4.91: o Resolvida (enquanto o cliente não escreve de novo), se o cliente já escreveu e quando a conversa começou (a aba Novas) */
    'resolvida' => ($c['resolvida_em'] ?? null) !== null && ($c['cliente_em'] === null || (string)$c['resolvida_em'] >= (string)$c['cliente_em']), 'resolvidaPor' => (string)($c['resolvida_por'] ?? ''), 'resolvidaEm' => (string)($c['resolvida_em'] ?? ''),
    'falou' => $c['cliente_em'] !== null, 'inicio' => (string)($c['primeira_em'] ?? $c['criado_em'])];
}
/* 4.40 (o dono: "tem um aguardando 1 hora. Eu quero visualizar quem que é. Eu quero que ele mostre em vermelho, que ele tá aguardando
   1 hora"): desde quando o cliente espera resposta = a primeira mensagem dele depois da última resposta da loja ('' quando a loja já
   respondeu). A tela conta o tempo a partir daqui: vermelho com 1 hora ou mais, amarelo antes. */
function cvComEspera(array $rows): array {
  $sem = 'cvSem';   /* 4.91: o Resolvida conta como cuidada */
  $ids = []; foreach ($rows as $c) if ($sem($c)) $ids[] = (int)$c['id'];
  $desde = [];
  foreach (array_chunk($ids, 300) as $parte) {
    $ph = implode(',', array_fill(0, count($parte), '?'));
    $q = db()->prepare("SELECT m.conversa_id, MIN(m.quando) FROM cv_mensagens m JOIN cv_conversas c ON c.id = m.conversa_id WHERE m.conversa_id IN ($ph) AND m.de = 'cliente' AND m.apagada_em IS NULL AND m.quando > " . sprintf(CV_VEZ_SQL, 'c.', 'c.') . " GROUP BY m.conversa_id");
    $q->execute($parte); foreach ($q->fetchAll(PDO::FETCH_NUM) as $x) $desde[(int)$x[0]] = (string)$x[1];
  }
  return array_map(fn($c) => cvPublica($c) + ['aguarda' => $sem($c) ? ($desde[(int)$c['id']] ?? (string)$c['cliente_em']) : ''], $rows);
}
/* 4.40: quem está aguardando resposta agora (o cliente escreveu nos últimos 7 dias e a loja ainda não respondeu), quem espera há mais
   tempo primeiro. Não depende do período do Painel: quem chamou ontem à noite e ainda espera aparece no "Hoje" também. */
function cvAguardandoAgora(string $canal, string $conta = ''): array {   /* 4.65: $conta = um número só (a aba WhatsApp do gestor) */
  cvTabelas(); $p = [cvQuando(agoraTs() - 7 * 86400)]; if ($canal !== '') $p[] = $canal; if ($conta !== '') $p[] = $conta;
  $q = db()->prepare("SELECT * FROM cv_conversas WHERE cliente_em IS NOT NULL AND " . sprintf(CV_VEZ_SQL, '', '') . " < cliente_em AND cliente_em >= ?" . ($canal !== '' ? ' AND canal = ?' : '') . ($conta !== '' ? ' AND conta = ?' : '') . ' ORDER BY cliente_em DESC LIMIT 300');
  $q->execute($p);
  $L = cvComEspera($q->fetchAll()); usort($L, fn($a, $b) => strcmp($a['aguarda'], $b['aguarda']));
  return $L;
}

/* 4.31 (o dono: "quando eu conectar, aparecer quem me chamou, tempo de resposta, quantas pessoas chamaram no Instagram, quantas não
   foram respondidas, quantas foram respondidas, e umas bolinhas ... vermelha, verde, amarelo"): o painel do período (hoje, 7 ou 30 dias).
   Uma chamada começa quando o cliente escreve (a primeira vez ou depois de uma resposta da loja) e termina na próxima mensagem da loja.
   Entra no painel quem escreveu no período. A bolinha da pessoa: verde = a última chamada foi respondida; amarela = esperando há menos de
   1 hora; vermelha = esperando há 1 hora ou mais. O tempo de resposta é a média das chamadas respondidas (do cliente escrever até a loja
   responder). As mensagens de até 7 dias antes do período entram só para saber quando a chamada começou. */
function cvPainel(string $per, string $canal, string $conta = ''): array {   /* 4.65: $conta = um número só */
  cvTabelas(); $db = db(); $agora = agoraTs();
  $ini = $per === 'hoje' ? (int)strtotime(date('Y-m-d 00:00:00', $agora)) : $agora - (int)$per * 86400;
  $pq = [cvQuando($ini)]; if ($canal !== '') $pq[] = $canal; if ($conta !== '') $pq[] = $conta;
  $q = $db->prepare("SELECT DISTINCT m.conversa_id FROM cv_mensagens m JOIN cv_conversas c ON c.id = m.conversa_id WHERE m.de = 'cliente' AND m.apagada_em IS NULL AND m.quando >= ?" . ($canal !== '' ? ' AND c.canal = ?' : '') . ($conta !== '' ? ' AND c.conta = ?' : ''));
  $q->execute($pq); $ids = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
  $P = []; $tempos = [];
  foreach (array_chunk($ids, 300) as $parte) {
    $ph = implode(',', array_fill(0, count($parte), '?'));
    $m = $db->prepare("SELECT conversa_id, de, quando FROM cv_mensagens WHERE conversa_id IN ($ph) AND apagada_em IS NULL AND quando >= ? ORDER BY conversa_id, quando, id"); $m->execute(array_merge($parte, [cvQuando($ini - 7 * 86400)]));
    $por = []; foreach ($m->fetchAll() as $x) $por[(int)$x['conversa_id']][] = $x;
    $c = $db->prepare("SELECT * FROM cv_conversas WHERE id IN ($ph)"); $c->execute($parte); $cv = []; foreach ($c->fetchAll() as $x) $cv[(int)$x['id']] = $x;
    foreach ($por as $id => $L) {
      if (!isset($cv[$id])) continue;
      /* 4.91: o Resolvida fecha a chamada como uma resposta, mas não entra no tempo de resposta */
      if (($cv[$id]['resolvida_em'] ?? null) !== null) { $L[] = ['de' => 'res', 'quando' => (string)$cv[$id]['resolvida_em']]; usort($L, fn($a, $b) => strcmp((string)$a['quando'], (string)$b['quando'])); }
      $B = []; $b = null;
      foreach ($L as $x) { $t = (int)strtotime((string)$x['quando']);
        if ($x['de'] === 'cliente') { if ($b) $b['ult'] = $t; else $b = ['ini' => $t, 'ult' => $t, 'resp' => null]; }
        elseif ($b) { $b['resp'] = $t; $b['res'] = $x['de'] === 'res'; $B[] = $b; $b = null; } }
      if ($b) $B[] = $b;
      $B = array_values(array_filter($B, fn($x) => $x['ult'] >= $ini)); if (!$B) continue;
      $resp = null; foreach ($B as $x) if ($x['resp'] !== null && empty($x['res'])) { $tempos[] = $x['resp'] - $x['ini']; $resp = $x['resp'] - $x['ini']; }
      $u = $B[count($B) - 1]; $espera = $u['resp'] === null ? max(0, $agora - $u['ini']) : null;
      $P[] = cvPublica($cv[$id]) + ['status' => $espera === null ? (!empty($u['res']) ? 'resolvida' : 'ok') : ($espera >= 3600 ? 'atraso' : 'espera'), 'espera' => $espera, 'resposta' => $resp, 'chamou' => cvQuando($u['ult']), 'chamadas' => count($B)];
    }
  }
  $ordem = ['atraso' => 0, 'espera' => 1, 'ok' => 2, 'resolvida' => 2];
  usort($P, fn($a, $b) => $ordem[$a['status']] <=> $ordem[$b['status']] ?: ($a['status'] !== 'ok' ? $b['espera'] <=> $a['espera'] : strcmp($b['chamou'], $a['chamou'])));
  $n = fn($st) => count(array_filter($P, fn($x) => in_array($x['status'], $st, true)));
  sort($tempos); $k = count($tempos);
  return ['periodo' => $per, 'canal' => $canal, 'de' => cvQuando($ini), 'agora' => cvQuando($agora), 'aguardando' => cvAguardandoAgora($canal, $conta),
    'total' => ['chamaram' => count($P), 'respondidas' => $n(['ok']), 'resolvidas' => $n(['resolvida']), 'semResposta' => $n(['espera', 'atraso']), 'atrasadas' => $n(['atraso']),
      'tempoMedio' => $k ? (int)round(array_sum($tempos) / $k) : null, 'tempoMeio' => $k ? (int)$tempos[intdiv($k, 2)] : null, 'respostas' => $k],
    'pessoas' => array_slice($P, 0, 400)];
}

/* 4.65 (o dono: "uma aba que só vai aparecer para o gestor ... um íconezinho de WhatsApp, onde eu vou conseguir visualizar os 4 números,
   Anália, Morumbi, Casatom e SDR ... as 4 conversas juntas e lá em cima ... as métricas, quantos clientes estão sem responder em cada
   unidade, clientes respondidos"): cada número do WhatsApp (os do Insta → Contas), na ordem Anália, Morumbi, Casa Tom, SDR (o resto
   depois), com as contas do período e as conversas dele: quem aguarda resposta primeiro (quem espera há mais tempo no alto), depois as
   mais recentes. "Sem resposta" é agora (o cliente escreveu nos últimos 7 dias e a loja não respondeu), como no Painel do Insta */
function cvOrdemZap(string $nome): int {
  $n = mb_strtolower($nome);
  foreach (['casa ?to[mn]' => 2, '\\bsdr\\b' => 3, 'an[aá]lia' => 0, 'morumbi' => 1, '\\bduda\\b' => 4] as $r => $i) if (preg_match('/' . $r . '/u', $n)) return $i;   /* (a Casa Tom primeiro: "Casa Tom Morumbi" é da Casa Tom) */
  return 9;
}
function cvQuadroZap(string $per): array {
  cvTabelas(); $db = db(); $C = array_values(zapCfg()['contas']);
  usort($C, fn($a, $b) => cvOrdemZap((string)$a['nome']) <=> cvOrdemZap((string)$b['nome']) ?: strcmp((string)$a['nome'], (string)$b['nome']));
  $Q = [];
  foreach ($C as $x) { $id = (string)$x['id']; $p = cvPainel($per, 'wa', $id);
    $ag = $p['aguardando']; $hora = cvQuando(agoraTs() - 3600);
    $q = $db->prepare("SELECT * FROM cv_conversas WHERE canal = 'wa' AND conta = ? ORDER BY COALESCE(ultima_em, criado_em) DESC, id DESC LIMIT 80"); $q->execute([$id]);
    $vistos = array_flip(array_map(fn($c) => (int)$c['id'], $ag)); $resto = array_values(array_filter(cvComEspera($q->fetchAll()), fn($c) => !isset($vistos[(int)$c['id']]) && !$c['resolvida']));   /* 5.06: sem as resolvidas */
    $Q[] = ['id' => $id, 'nome' => (string)$x['nome'], 'numero' => (string)($x['numero'] ?? ''), 'conectado' => (string)($x['conectado_em'] ?? '') !== '', 'erro' => (string)($x['erro'] ?? ''),
      'semResposta' => count($ag), 'atrasadas' => count(array_filter($ag, fn($c) => $c['aguarda'] !== '' && $c['aguarda'] <= $hora)),
      'chamaram' => (int)$p['total']['chamaram'], 'respondidas' => (int)$p['total']['respondidas'], 'resolvidas' => (int)$p['total']['resolvidas'], 'tempoMedio' => $p['total']['tempoMedio'],
      'conversas' => array_slice(array_merge($ag, $resto), 0, 80)];
  }
  return ['periodo' => $per, 'agora' => agora(), 'numeros' => $Q, 'servidor' => zapCfg()['url'] !== ''];
}

/* ==========================================================
   INSTAGRAM (a API oficial)
   ========================================================== */
function igCfg(): array {
  $c = cfg('insta', null); $c = (is_array($c) ? $c : []) + ['app_id' => '', 'segredo' => '', 'verificar' => '', 'contas' => [], 'graph' => '', 'token_url' => '', 'autoriza' => ''];
  if ($c['verificar'] === '') { $c['verificar'] = bin2hex(random_bytes(10)); gravarCfg('insta', $c); }
  if (!is_array($c['contas'])) $c['contas'] = [];
  return $c;
}
function igGravar(array $c): void { gravarCfg('insta', $c); }
function igGraph(array $c): string { return rtrim($c['graph'] !== '' ? $c['graph'] : IG_GRAPH, '/'); }   /* (o endereço muda só nos testes) */
function igRetornoUrl(): string { return urlBase() . '/api/insta-retorno.php'; }
function igWebhookUrl(): string { return urlBase() . '/api/insta-webhook.php'; }
function igPublico(array $c): array {
  return ['appId' => $c['app_id'], 'temSegredo' => $c['segredo'] !== '', 'segredo' => mascara((string)$c['segredo']), 'retorno' => igRetornoUrl(), 'webhook' => igWebhookUrl(), 'verificar' => $c['verificar'],
    'contas' => array_map(fn($x) => ['id' => (string)$x['id'], 'usuario' => (string)$x['usuario'], 'nome' => (string)($x['nome'] ?? ''), 'foto' => (string)($x['foto'] ?? ''),
      'conectadoEm' => (string)($x['conectado_em'] ?? ''), 'sincronizadoEm' => (string)($x['sync_em'] ?? ''), 'webhookEm' => (string)($x['webhook_em'] ?? ''),
      'expira' => (string)($x['expira'] ?? ''), 'erro' => (string)($x['erro'] ?? '')], array_values($c['contas']))];
}
/* uma chamada à Meta: GET com os parâmetros na URL, ou POST de formulário */
function igHttp(string $metodo, string $url, array $campos = [], int $tempo = 20): array {
  $ch = curl_init($metodo === 'GET' && $campos ? $url . (strpos($url, '?') === false ? '?' : '&') . http_build_query($campos) : $url);
  $op = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $tempo, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_HTTPHEADER => ['Accept: application/json']];
  if ($metodo !== 'GET') { $op[CURLOPT_POST] = true; $op[CURLOPT_POSTFIELDS] = http_build_query($campos); }
  curl_setopt_array($ch, $op); $r = curl_exec($ch);
  if ($r === false) { $e = curl_error($ch); curl_close($ch); throw new RuntimeException('Não consegui falar com o Instagram (' . $e . ').'); }
  $st = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_close($ch); $j = json_decode((string)$r, true);
  return [$st, is_array($j) ? $j : [], (string)$r];
}
function igErro(array $j, int $st): string {
  $m = (string)($j['error']['message'] ?? $j['error_message'] ?? $j['error']['error_user_msg'] ?? '');
  return 'O Instagram respondeu com erro ' . $st . ($m !== '' ? ': ' . mb_substr($m, 0, 240) : '.');
}
function igGet(array $c, string $caminho, array $campos, string $token): array {
  [$st, $j] = igHttp('GET', igGraph($c) . '/' . ltrim($caminho, '/'), $campos + ['access_token' => $token]);
  if ($st >= 400) throw new RuntimeException(igErro($j, $st));
  return $j;
}
function igAutorizarUrl(array $c, string $estado): string {
  return ($c['autoriza'] !== '' ? $c['autoriza'] : IG_AUTORIZA) . '?' . http_build_query(['client_id' => $c['app_id'], 'redirect_uri' => igRetornoUrl(), 'response_type' => 'code', 'scope' => IG_ESCOPO, 'state' => $estado, 'enable_fb_login' => 0, 'force_reauth' => 1]);
}
/* o código da volta do Instagram vira o acesso da conta (o curto, trocado pelo de 60 dias) e a conta entra na lista */
function igConectar(string $codigo): array {
  $c = igCfg(); if ($c['app_id'] === '' || $c['segredo'] === '') throw new RuntimeException('Falta o ID e a chave secreta do app da Meta (Insta → Contas).');
  [$st, $j] = igHttp('POST', $c['token_url'] !== '' ? $c['token_url'] : IG_TOKEN, ['client_id' => $c['app_id'], 'client_secret' => $c['segredo'], 'grant_type' => 'authorization_code', 'redirect_uri' => igRetornoUrl(), 'code' => preg_replace('/#_$/', '', $codigo)]);
  $d = isset($j['data'][0]) ? $j['data'][0] : $j; $curto = (string)($d['access_token'] ?? '');
  if ($st >= 400 || $curto === '') throw new RuntimeException(igErro($j, $st));
  [$st, $l] = igHttp('GET', preg_replace('~/v[0-9.]+$~', '', igGraph($c)) . '/access_token', ['grant_type' => 'ig_exchange_token', 'client_secret' => $c['segredo'], 'access_token' => $curto]);
  $token = (string)($l['access_token'] ?? ''); if ($st >= 400 || $token === '') throw new RuntimeException(igErro($l, $st));
  $p = igGet($c, 'me', ['fields' => 'id,user_id,username,name,profile_picture_url'], $token);
  $id = (string)($p['user_id'] ?? $p['id'] ?? ''); if ($id === '') throw new RuntimeException('O Instagram não mandou o número da conta.');
  $conta = ['id' => $id, 'app_id' => (string)($p['id'] ?? ''), 'usuario' => (string)($p['username'] ?? ''), 'nome' => (string)($p['name'] ?? ''), 'foto' => (string)($p['profile_picture_url'] ?? ''),
    'token' => $token, 'expira' => date('Y-m-d H:i:s', agoraTs() + (int)($l['expires_in'] ?? 5184000)), 'conectado_em' => agora(), 'sync_em' => '', 'sync_ts' => 0, 'erro' => ''];
  /* a conta passa a mandar as mensagens para o nosso webhook */
  try { [$st, $r] = igHttp('POST', igGraph($c) . '/me/subscribed_apps', ['subscribed_fields' => 'messages,messaging_seen', 'access_token' => $token]); if ($st >= 400) $conta['erro'] = 'Webhook: ' . igErro($r, $st); } catch (Throwable $e) { $conta['erro'] = $e->getMessage(); }
  $c = igCfg(); $c['contas'] = array_values(array_filter($c['contas'], fn($x) => (string)$x['id'] !== $id)); $c['contas'][] = $conta; igGravar($c);
  return $conta;
}
/* o acesso dura 60 dias: renova quando faltam menos de 15 (a renovação vale mais 60) */
function igRenovar(array &$conta, array $c): void {
  if (strtotime((string)($conta['expira'] ?? '')) > agoraTs() + 15 * CV_UM_DIA) return;
  [$st, $j] = igHttp('GET', preg_replace('~/v[0-9.]+$~', '', igGraph($c)) . '/refresh_access_token', ['grant_type' => 'ig_refresh_token', 'access_token' => $conta['token']]);
  if ($st < 400 && !empty($j['access_token'])) { $conta['token'] = (string)$j['access_token']; $conta['expira'] = date('Y-m-d H:i:s', agoraTs() + (int)($j['expires_in'] ?? 5184000)); }
}
/* uma mensagem da API (da conversa) no formato de guardar */
function igMsg(array $x, array $conta): ?array {
  $de = (string)($x['from']['id'] ?? ''); if ($de === '') return null;
  $daLoja = in_array($de, [(string)$conta['id'], (string)($conta['app_id'] ?? '')], true) || ((string)($x['from']['username'] ?? '') !== '' && (string)$x['from']['username'] === (string)$conta['usuario']);
  $outro = $daLoja ? (array)($x['to']['data'][0] ?? []) : (array)$x['from'];
  $tipo = 'texto'; $midia = '';
  foreach ((array)($x['attachments']['data'] ?? []) as $a) { $tipo = isset($a['video_data']) ? 'video' : (isset($a['image_data']) ? 'foto' : (isset($a['file_url']) ? 'arquivo' : 'outro')); $midia = (string)($a['image_data']['url'] ?? $a['video_data']['url'] ?? $a['file_url'] ?? ''); break; }
  if (!empty($x['story'])) { $tipo = $tipo === 'texto' && (string)($x['message'] ?? '') !== '' ? 'texto' : 'outro'; }
  return ['contato' => (string)($outro['id'] ?? ''), 'usuario' => (string)($outro['username'] ?? ''),
    'm' => ['ext' => (string)($x['id'] ?? ''), 'de' => $daLoja ? 'loja' : 'cliente', 'texto' => (string)($x['message'] ?? '') . (!empty($x['story']) && (string)($x['message'] ?? '') === '' ? 'Respondeu ao story' : ''), 'tipo' => $tipo, 'midia' => $midia, 'ts' => cvTsDe($x['created_time'] ?? '')]];
}
/* a conferência: as conversas que mudaram desde a última vez, com as mensagens mais novas de cada uma (a API dá as 20 últimas) */
function igSincronizar(string $id, bool $aovivo = true, int $max = 25): array {
  $c = igCfg(); $k = null; foreach ($c['contas'] as $i => $x) if ((string)$x['id'] === $id) $k = $i; if ($k === null) throw new RuntimeException('Conta do Instagram não encontrada.');
  $conta = $c['contas'][$k]; $desde = (int)($conta['sync_ts'] ?? 0); $novas = 0; $vistas = 0; $maior = $desde; $erro = '';
  try {
    igRenovar($conta, $c);
    $L = igGet($c, 'me/conversations', ['platform' => 'instagram', 'fields' => 'id,updated_time', 'limit' => $max], $conta['token']);
    foreach ((array)($L['data'] ?? []) as $cvs) {
      $up = cvTsDe($cvs['updated_time'] ?? 0); if ($desde && $up <= $desde) continue; $maior = max($maior, $up); $vistas++;
      $d = igGet($c, (string)$cvs['id'], ['fields' => 'participants,messages.limit(20){id,created_time,from,to,message,attachments,story}'], $conta['token']);
      $msgs = (array)($d['messages']['data'] ?? []);
      if ($msgs && !isset($msgs[0]['from'])) { $todas = []; foreach (array_slice($msgs, 0, 20) as $mm) $todas[] = igGet($c, (string)$mm['id'], ['fields' => 'id,created_time,from,to,message,attachments,story'], $conta['token']); $msgs = $todas; }   /* (a API sem os campos juntos: uma a uma) */
      $part = []; foreach ((array)($d['participants']['data'] ?? []) as $p) if ((string)($p['id'] ?? '') !== (string)$conta['id'] && (string)($p['username'] ?? '') !== (string)$conta['usuario']) $part = $p;
      foreach (array_reverse($msgs) as $mm) {
        $g = igMsg((array)$mm, $conta); if (!$g || $g['contato'] === '') continue;
        $info = ['usuario' => $g['usuario'] !== '' ? $g['usuario'] : (string)($part['username'] ?? '')];
        if (cvGuardar('ig', $id, $g['contato'], $g['m'], $info, $aovivo && $desde > 0)) $novas++;
      }
    }
  } catch (Throwable $e) { $erro = $e->getMessage(); }
  $c = igCfg(); foreach ($c['contas'] as $i => $x) if ((string)$x['id'] === $id) { $c['contas'][$i]['token'] = $conta['token']; $c['contas'][$i]['expira'] = $conta['expira'];
    if ($erro === '') { $c['contas'][$i]['sync_ts'] = $maior; $c['contas'][$i]['sync_em'] = agora(); } $c['contas'][$i]['erro'] = $erro; }
  igGravar($c); cvAvisarDepois();
  if ($erro !== '') throw new RuntimeException($erro);
  return ['conversas' => $vistas, 'novas' => $novas];
}
/* o nome do cliente do Instagram (quando o webhook só traz o número dele) */
function igPerfilContato(array $c, array $conta, string $igsid): array {
  try { $p = igGet($c, $igsid, ['fields' => 'name,username,profile_pic'], $conta['token']); return ['nome' => (string)($p['name'] ?? ''), 'usuario' => (string)($p['username'] ?? ''), 'foto' => (string)($p['profile_pic'] ?? '')]; }
  catch (Throwable $e) { return []; }
}
/* o webhook: cada mensagem que chega ou sai pela conta (is_echo = mandada pela loja) */
function igWebhook(array $j): int {
  $c = igCfg(); $n = 0;
  foreach ((array)($j['entry'] ?? []) as $e) {
    $dono = (string)($e['id'] ?? ''); $conta = null; foreach ($c['contas'] as $x) if ((string)$x['id'] === $dono || (string)($x['app_id'] ?? '') === $dono) $conta = $x;
    if (!$conta) continue;
    foreach ((array)($e['messaging'] ?? []) as $ev) {
      $msg = $ev['message'] ?? null; if (!is_array($msg) || !empty($msg['is_deleted'])) continue;
      $eco = !empty($msg['is_echo']); $outro = (string)($eco ? ($ev['recipient']['id'] ?? '') : ($ev['sender']['id'] ?? '')); if ($outro === '' || $outro === (string)$conta['id']) continue;
      $tipo = 'texto'; $midia = ''; foreach ((array)($msg['attachments'] ?? []) as $a) { $t = (string)($a['type'] ?? ''); $tipo = ['image' => 'foto', 'video' => 'video', 'audio' => 'audio', 'file' => 'arquivo', 'sticker' => 'figurinha'][$t] ?? 'outro'; $midia = (string)($a['payload']['url'] ?? ''); if ($tipo === 'outro' && $midia !== '' && !igLinkDePost($midia)) $tipo = 'foto'; break; }   /* 4.93: o story e o post compartilhado */
      $info = []; $q = db()->prepare("SELECT nome, usuario FROM cv_conversas WHERE canal = 'ig' AND conta = ? AND contato = ?"); cvTabelas(); $q->execute([(string)$conta['id'], $outro]); $ja = $q->fetch();
      if (!$ja || ($ja['nome'] === '' && $ja['usuario'] === '')) $info = igPerfilContato($c, $conta, $outro);
      $texto = (string)($msg['text'] ?? ''); if ($texto === '' && isset($msg['reply_to']['story'])) $texto = 'Respondeu ao story';
      if (cvGuardar('ig', (string)$conta['id'], $outro, ['ext' => (string)($msg['mid'] ?? ''), 'de' => $eco ? 'loja' : 'cliente', 'texto' => $texto, 'tipo' => $tipo, 'midia' => $midia, 'ts' => cvTsDe($ev['timestamp'] ?? agoraTs())], $info, true)) $n++;
    }
    $c2 = igCfg(); foreach ($c2['contas'] as $i => $x) if ((string)$x['id'] === (string)$conta['id']) $c2['contas'][$i]['webhook_em'] = agora(); igGravar($c2);
  }
  cvAvisarDepois();
  return $n;
}

/* ==========================================================
   WHATSAPP (pela Evolution API, lendo o QR Code)
   ========================================================== */
function zapCfg(): array { $c = cfg('zap', null); $c = (is_array($c) ? $c : []) + ['url' => '', 'chave' => '', 'contas' => []]; if (!is_array($c['contas'])) $c['contas'] = []; return $c; }
function zapGravar(array $c): void { gravarCfg('zap', $c); }
function zapConta(array $z, string $id): array { foreach ($z['contas'] as $x) if ((string)$x['id'] === $id) return $x; throw new RuntimeException('Número de WhatsApp não encontrado.'); }
function zapEvo(array $z, array $conta): array { return ['url' => $z['url'], 'chave' => $z['chave'], 'instancia' => (string)$conta['instancia']]; }
function zapAtualiza(string $id, array $campos): void { $z = zapCfg(); foreach ($z['contas'] as $i => $x) if ((string)$x['id'] === $id) $z['contas'][$i] = $campos + $x; zapGravar($z); }
function zapPublico(array $z): array {
  return ['url' => $z['url'], 'temChave' => $z['chave'] !== '', 'chave' => mascara((string)$z['chave']),
    'contas' => array_map(fn($x) => ['id' => (string)$x['id'], 'nome' => (string)$x['nome'], 'numero' => (string)($x['numero'] ?? ''), 'conectadoEm' => (string)($x['conectado_em'] ?? ''),
      'ultima' => (string)($x['ultima'] ?? ''), 'historicoEm' => (string)($x['hist_em'] ?? ''), 'erro' => (string)($x['erro'] ?? '')], array_values($z['contas']))];
}
function zapWebhookUrl(array $conta): string { return urlBase() . '/api/insta-zap.php?c=' . rawurlencode((string)$conta['id']) . '&t=' . $conta['token']; }
/* um número novo: a instância na Evolution (com o histórico), o webhook e o QR Code */
function zapNovo(string $nome): array {
  $z = zapCfg(); if ($z['url'] === '' || $z['chave'] === '') throw new RuntimeException('Primeiro o endereço e a chave do servidor do WhatsApp (Evolution API).');
  $nome = cvTxt($nome, 40); if (mb_strlen($nome) < 2) throw new RuntimeException('Dê um nome para este número (ex.: Morumbi).');
  $slug = trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nome) ?: 'numero')), '-') ?: 'numero';
  $id = $slug; $n = 2; while (array_filter($z['contas'], fn($x) => (string)$x['id'] === $id)) $id = $slug . '-' . $n++;
  $conta = ['id' => $id, 'nome' => $nome, 'instancia' => 'playspace-insta-' . $id, 'token' => bin2hex(random_bytes(12)), 'numero' => '', 'conectado_em' => '', 'ultima' => '', 'hist_em' => '', 'erro' => ''];
  $e = zapEvo($z, $conta);
  [$st, $j, $raw] = http('POST', evoBase($e) . '/instance/create', evoCab($e), ['instanceName' => $conta['instancia'], 'qrcode' => true, 'integration' => 'WHATSAPP-BAILEYS', 'groupsIgnore' => true,
    'syncFullHistory' => true, 'readMessages' => false, 'readStatus' => false, 'alwaysOnline' => false, 'rejectCall' => false]);
  if ($st === 401 || $st === 403) throw new RuntimeException('O servidor do WhatsApp recusou a chave (apikey). Confira a chave.');
  if ($st >= 400 && !preg_match('/already|já existe|in use/i', (string)$raw)) throw new RuntimeException('O servidor do WhatsApp não criou o número: ' . msgErro($j, $raw, $st));
  $z['contas'][] = $conta; zapGravar($z);
  zapWebhookLigar($z, $conta);
  return $conta;
}
function zapWebhookLigar(array $z, array $conta): void {
  $e = zapEvo($z, $conta); $ev = ['MESSAGES_UPSERT', 'MESSAGES_SET', 'CONNECTION_UPDATE', 'CONTACTS_UPSERT', 'CONTACTS_UPDATE'];   /* 4.67: e CONTACTS_UPDATE (o nome e a foto) */
  [$st, $j, $raw] = http('POST', evoBase($e) . '/webhook/set/' . rawurlencode($e['instancia']), evoCab($e), ['webhook' => ['enabled' => true, 'url' => zapWebhookUrl($conta), 'webhookByEvents' => false, 'webhookBase64' => false, 'events' => $ev]]);
  if ($st >= 400) [$st, $j, $raw] = http('POST', evoBase($e) . '/webhook/set/' . rawurlencode($e['instancia']), evoCab($e), ['url' => zapWebhookUrl($conta), 'enabled' => true, 'webhook_by_events' => false, 'events' => $ev]);
  if ($st >= 400) throw new RuntimeException('Não consegui ligar o aviso das mensagens no servidor do WhatsApp: ' . msgErro($j, $raw, $st));
  zapAtualiza((string)$conta['id'], ['wh' => 2]);
}
/* o QR Code (ou "conectado"); conectado pela primeira vez: guarda o número e traz o histórico */
function zapQr(string $id): array {
  $z = zapCfg(); $conta = zapConta($z, $id); $e = zapEvo($z, $conta);
  $r = evoQr($e);
  if ($r['estado'] === 'conectado') {
    $i = evoInfo($e); $primeira = (string)($conta['conectado_em'] ?? '') === '';
    zapAtualiza($id, ['conectado_em' => $conta['conectado_em'] ?: agora(), 'numero' => (string)($i['numero'] ?? $conta['numero'] ?? ''), 'erro' => '']);
    if ($primeira || (string)($conta['hist_em'] ?? '') === '') { cvDepois(function () use ($id) { try { zapHistorico($id); } catch (Throwable $e) { zapAtualiza($id, ['erro' => $e->getMessage()]); } }); }
  }
  return $r;
}
function zapEstado(string $id): string {
  $z = zapCfg(); $conta = zapConta($z, $id); $r = evoEstado(zapEvo($z, $conta));
  if ($r['estado'] !== 'conectado' && (string)($conta['conectado_em'] ?? '') !== '') zapAtualiza($id, ['conectado_em' => '']);
  return $r['estado'];
}
function zapSair(string $id): void {
  $z = zapCfg(); $conta = zapConta($z, $id); try { evoSair(zapEvo($z, $conta)); } catch (Throwable $e) { }
  $z['contas'] = array_values(array_filter($z['contas'], fn($x) => (string)$x['id'] !== $id)); zapGravar($z);
}
/* 4.87 (o dono: "o Uber mandou uma mensagem e ela não consegue visualizar lá. Ela tem que conseguir visualizar todas as mensagens, seja
   áudio, seja imagem, seja o telefone que respondeu"): a mensagem de empresa (com botões, lista ou modelo, como a do Uber), o contato, a
   localização, a enquete, o evento e o pedido viram texto; o que vem embrulhado (de ver uma vez, mandada pelo celular, temporária) é aberto.
   O que ainda for desconhecido: o texto que tiver dentro. Reação, apagar e editar não são mensagens (ficam de fora, como antes). */
const ZAP_EMBRULHO = ['ephemeralMessage', 'viewOnceMessage', 'viewOnceMessageV2', 'viewOnceMessageV2Extension', 'documentWithCaptionMessage', 'deviceSentMessage',
  'botInvokeMessage', 'groupMentionedMessage', 'lottieStickerMessage', 'associatedChildMessage', 'statusMentionMessage'];
const ZAP_NAO_MOSTRA = ['protocolMessage', 'reactionMessage', 'encReactionMessage', 'pollUpdateMessage', 'keepInChatMessage', 'pinInChatMessage', 'encCommentMessage',
  'messageHistoryBundle', 'stickerSyncRmrMessage', 'secretEncryptedMessage', 'encEventResponseMessage', 'eventResponseMessage'];
function zapDesembrulha(array $msg): array {
  for ($i = 0; $i < 6; $i++) { $achou = false;
    foreach (ZAP_EMBRULHO as $emb) if (isset($msg[$emb]['message']) && is_array($msg[$emb]['message'])) { $msg = $msg[$emb]['message']; $achou = true; break; }
    if (!$achou) break; }
  return $msg;
}
function zapJunta(...$p): string {   /* as partes do texto, uma por linha, sem repetir nem linha vazia */
  $o = []; $po = function ($x) use (&$o, &$po) { if (is_array($x)) { foreach ($x as $y) $po($y); return; } if (!is_scalar($x)) return; $x = trim((string)$x); if ($x !== '' && !in_array($x, $o, true)) $o[] = $x; };
  foreach ($p as $x) $po($x); return implode("\n", $o);
}
function zapBotoes($L): array {   /* os botões da mensagem de empresa (no máximo 6): o nome, o endereço e o código para copiar */
  $o = [];
  foreach (is_array($L) ? $L : [] as $b) { if (!is_array($b)) continue;
    $p = isset($b['buttonParamsJson']) ? json_decode((string)$b['buttonParamsJson'], true) : null; $p = is_array($p) ? $p : [];
    $t = trim((string)($b['buttonText']['displayText'] ?? $b['quickReplyButton']['displayText'] ?? $b['urlButton']['displayText'] ?? $b['callButton']['displayText'] ?? $p['display_text'] ?? $p['title'] ?? $b['title'] ?? ''));
    $u = trim((string)($b['urlButton']['url'] ?? $p['url'] ?? '')); $cod = trim((string)($p['copy_code'] ?? '')); $tel = trim((string)($b['callButton']['phoneNumber'] ?? $p['phone_number'] ?? ''));
    $x = $t . ($cod !== '' ? ': ' . $cod : '') . ($tel !== '' ? ': ' . $tel : '') . ($u !== '' && preg_match('#^https?://#i', $u) ? ' (' . $u . ')' : '');
    if (trim($x) !== '') $o[] = '▸ ' . trim($x); if (count($o) >= 6) break; }
  return $o;
}
function zapVcardTel(string $v): string { return preg_match('/TEL[^:\n]*:([+\d][\d ()+-]{6,})/i', $v, $m) ? trim($m[1]) : ''; }
function zapAchaTexto($d, array &$o, int $prof = 0): void {   /* o texto de dentro de uma mensagem que não se conhece */
  if (!is_array($d) || $prof > 6 || count($o) >= 6) return;
  foreach ($d as $k => $v) {
    if (is_string($v) && in_array((string)$k, ['text', 'contentText', 'hydratedContentText', 'hydratedTitleText', 'hydratedFooterText', 'footerText', 'caption', 'title', 'description',
      'displayText', 'selectedDisplayText', 'displayName', 'name', 'address', 'body', 'conversation', 'fileName'], true)) { $v = trim($v); if ($v !== '' && mb_strlen($v) < 3000 && !in_array($v, $o, true)) $o[] = $v; }
    elseif (is_array($v) && !in_array((string)$k, ['contextInfo', 'messageContextInfo', 'jpegThumbnail', 'thumbnail', 'senderKeyDistributionMessage'], true)) zapAchaTexto($v, $o, $prof + 1);
    if (count($o) >= 6) return; }
}
/* o que a mensagem é (texto, foto, áudio...) e o texto dela */
function zapConteudo(array $msg): array {
  if (isset($msg['imageMessage'])) return [zapJunta($msg['imageMessage']['caption'] ?? ''), 'foto'];
  if (isset($msg['videoMessage'])) return [zapJunta($msg['videoMessage']['caption'] ?? ''), 'video'];
  if (isset($msg['ptvMessage'])) return [zapJunta($msg['ptvMessage']['caption'] ?? ''), 'video'];   /* (o vídeo redondinho) */
  if (isset($msg['audioMessage'])) return ['', 'audio'];
  if (isset($msg['stickerMessage'])) return ['', 'figurinha'];
  if (isset($msg['documentMessage'])) { $d = $msg['documentMessage']; return [zapJunta($d['fileName'] ?? $d['title'] ?? '', $d['caption'] ?? ''), 'arquivo']; }
  if (isset($msg['conversation']) && is_string($msg['conversation'])) return [zapJunta($msg['conversation']), 'texto'];
  if (isset($msg['extendedTextMessage'])) return [zapJunta($msg['extendedTextMessage']['text'] ?? ''), 'texto'];
  foreach ([['buttonsResponseMessage', 'selectedDisplayText'], ['templateButtonReplyMessage', 'selectedDisplayText'], ['listResponseMessage', 'title']] as [$a, $b])
    if (isset($msg[$a])) return [zapJunta($msg[$a][$b] ?? '', $msg[$a]['description'] ?? ''), 'texto'];
  if (isset($msg['interactiveResponseMessage'])) return [zapJunta($msg['interactiveResponseMessage']['body']['text'] ?? ''), 'texto'];
  if (isset($msg['templateMessage'])) { $t = (array)$msg['templateMessage']; $h = $t['hydratedTemplate'] ?? $t['hydratedFourRowTemplate'] ?? null;
    if (is_array($h)) return [zapJunta($h['hydratedTitleText'] ?? '', $h['hydratedContentText'] ?? '', $h['hydratedFooterText'] ?? '', zapBotoes($h['hydratedButtons'] ?? [])), 'texto'];
    if (isset($t['interactiveMessageTemplate']) && is_array($t['interactiveMessageTemplate'])) $msg = ['interactiveMessage' => $t['interactiveMessageTemplate']]; }
  if (isset($msg['interactiveMessage'])) { $i = (array)$msg['interactiveMessage'];
    $cards = []; foreach ((array)($i['carouselMessage']['cards'] ?? []) as $c) if (is_array($c)) $cards[] = zapJunta($c['header']['title'] ?? '', $c['body']['text'] ?? '', zapBotoes($c['nativeFlowMessage']['buttons'] ?? []));
    return [zapJunta($i['header']['title'] ?? '', $i['header']['subtitle'] ?? '', $i['body']['text'] ?? '', $cards, $i['footer']['text'] ?? '', zapBotoes($i['nativeFlowMessage']['buttons'] ?? [])), 'texto']; }
  if (isset($msg['buttonsMessage'])) { $b = (array)$msg['buttonsMessage']; return [zapJunta($b['text'] ?? '', $b['contentText'] ?? '', $b['footerText'] ?? '', zapBotoes($b['buttons'] ?? [])), 'texto']; }
  if (isset($msg['listMessage'])) { $l = (array)$msg['listMessage']; $r = [];
    foreach ((array)($l['sections'] ?? []) as $se) foreach ((array)($se['rows'] ?? []) as $row) if (is_array($row) && count($r) < 8) $r[] = '▸ ' . trim((string)($row['title'] ?? '') . ' ' . (string)($row['description'] ?? ''));
    return [zapJunta($l['title'] ?? '', $l['description'] ?? '', $r, $l['footerText'] ?? ''), 'texto']; }
  if (isset($msg['contactMessage'])) { $c = (array)$msg['contactMessage']; return [zapJunta('👤 Contato: ' . trim((string)($c['displayName'] ?? '')), zapVcardTel((string)($c['vcard'] ?? ''))), 'texto']; }
  if (isset($msg['contactsArrayMessage'])) { $r = []; foreach ((array)($msg['contactsArrayMessage']['contacts'] ?? []) as $c) if (is_array($c)) $r[] = trim((string)($c['displayName'] ?? '') . ' ' . zapVcardTel((string)($c['vcard'] ?? '')));
    return [zapJunta('👤 Contatos', $r), 'texto']; }
  foreach (['locationMessage' => '📍 Localização', 'liveLocationMessage' => '📍 Localização em tempo real'] as $k => $nm) if (isset($msg[$k])) { $l = (array)$msg[$k];
    $lat = $l['degreesLatitude'] ?? null; $lng = $l['degreesLongitude'] ?? null;
    return [zapJunta($nm, $l['name'] ?? '', $l['address'] ?? '', $l['caption'] ?? '', is_numeric($lat) && is_numeric($lng) ? 'https://maps.google.com/?q=' . round((float)$lat, 6) . ',' . round((float)$lng, 6) : ''), 'texto']; }
  foreach (['pollCreationMessage', 'pollCreationMessageV2', 'pollCreationMessageV3', 'pollCreationMessageV4'] as $k) if (isset($msg[$k])) { $p = (array)$msg[$k]; $r = [];
    foreach ((array)($p['options'] ?? []) as $op) if (is_array($op)) $r[] = '▸ ' . trim((string)($op['optionName'] ?? '')); return [zapJunta('📊 Enquete: ' . trim((string)($p['name'] ?? '')), $r), 'texto']; }
  if (isset($msg['eventMessage'])) { $v = (array)$msg['eventMessage']; return [zapJunta('📅 Evento: ' . trim((string)($v['name'] ?? '')), $v['description'] ?? '', $v['location']['name'] ?? ''), 'texto']; }
  if (isset($msg['orderMessage'])) { $v = (array)$msg['orderMessage']; return [zapJunta('🛒 Pedido' . (!empty($v['itemCount']) ? ' · ' . (int)$v['itemCount'] . ' item(ns)' : ''), $v['orderTitle'] ?? '', $v['message'] ?? ''), 'texto']; }
  if (isset($msg['productMessage'])) { $v = (array)($msg['productMessage']['product'] ?? []); return [zapJunta('🛍️ Produto: ' . trim((string)($v['title'] ?? '')), $v['description'] ?? '', $msg['productMessage']['body'] ?? ''), 'texto']; }
  if (isset($msg['groupInviteMessage'])) { $v = (array)$msg['groupInviteMessage']; return [zapJunta('👥 Convite para o grupo ' . trim((string)($v['groupName'] ?? '')), $v['caption'] ?? ''), 'texto']; }
  foreach (['requestPaymentMessage', 'sendPaymentMessage'] as $k) if (isset($msg[$k])) { $o = []; zapAchaTexto($msg[$k], $o); return [zapJunta('💲 Pagamento', $o), 'texto']; }
  if (isset($msg['callLogMesssage']) || isset($msg['callLogMessage']) || isset($msg['bcallMessage'])) return ['📞 Ligação', 'texto'];
  $o = []; zapAchaTexto($msg, $o); return [zapJunta($o), $o ? 'texto' : 'outro'];
}
/* uma mensagem do WhatsApp (o formato da Evolution/Baileys) no formato de guardar; grupos e status ficam de fora */
function zapMsg(array $m): ?array {
  $k = (array)($m['key'] ?? []); $jid = (string)($k['remoteJid'] ?? $m['remoteJid'] ?? '');
  if ($jid === '' || strpos($jid, '@g.us') !== false || strpos($jid, 'status@') !== false || strpos($jid, '@newsletter') !== false || strpos($jid, '@broadcast') !== false) return null;
  $alt = (string)($k['remoteJidAlt'] ?? $k['senderPn'] ?? $k['senderLid'] ?? '');
  $tel = strpos($jid, '@lid') !== false ? (strpos($alt, '@s.whatsapp.net') !== false ? preg_replace('/\D/', '', explode('@', $alt)[0]) : '') : preg_replace('/\D/', '', explode('@', $jid)[0]);
  $lid = strpos($jid, '@lid') !== false ? $jid : (strpos($alt, '@lid') !== false ? $alt : '');   /* 4.87 */
  $contato = $tel !== '' ? $tel : $jid; if ($tel !== '' && strlen($tel) < 10) return null;
  $msg = zapDesembrulha((array)($m['message'] ?? []));
  foreach (ZAP_NAO_MOSTRA as $x) if (isset($msg[$x])) return null;
  [$texto, $tipo] = zapConteudo($msg);
  if ($texto === '' && $tipo === 'outro' && !array_diff(array_keys($msg), ['messageContextInfo', 'senderKeyDistributionMessage'])) return null;
  $de = !empty($k['fromMe']) ? 'loja' : 'cliente';
  return ['contato' => $contato, 'tel' => $tel, 'lid' => $lid, 'nome' => $de === 'cliente' ? (string)($m['pushName'] ?? '') : '',
    'm' => ['ext' => (string)($k['id'] ?? ''), 'de' => $de, 'texto' => $texto, 'tipo' => $tipo, 'midia' => '', 'ts' => cvTsDe($m['messageTimestamp'] ?? agoraTs())]];
}
/* 4.87: o mesmo cliente pode vir pelo número ou pelo "@lid" (o endereço novo do WhatsApp, que não mostra o número). A resposta dada no
   celular da loja às vezes vem só com o @lid: vai para a conversa do número (a que já conhece os dois), e não para uma conversa separada.
   Quando o @lid e o número aparecem juntos, a conversa separada que tiver nascido antes é juntada na do número. */
function zapGuardar(string $conta, array $g, array $info, bool $aovivo): int {
  cvTabelas(); $db = db(); $contato = (string)$g['contato']; $lid = (string)($g['lid'] ?? ''); $info['tel'] = (string)$g['tel'];
  if ($lid !== '' && (string)$g['tel'] === '') {
    $q = $db->prepare("SELECT contato, tel FROM cv_conversas WHERE canal = 'wa' AND conta = ? AND lid = ? AND contato <> ? ORDER BY id LIMIT 1"); $q->execute([$conta, $lid, $lid]);
    if ($x = $q->fetch()) { $contato = (string)$x['contato']; $info['tel'] = (string)$x['tel']; }
  }
  $id = cvGuardar('wa', $conta, $contato, $g['m'], $info, $aovivo);
  if ($lid !== '' && (string)$g['tel'] !== '') zapLigarLid($conta, $lid, (string)$g['tel']);
  return $id;
}
function zapLigarLid(string $conta, string $lid, string $tel): void {
  $db = db(); $q = $db->prepare("SELECT * FROM cv_conversas WHERE canal = 'wa' AND conta = ? AND contato = ?");
  $q->execute([$conta, $tel]); $p = $q->fetch(); if (!$p) return;
  if ((string)$p['lid'] !== $lid) $db->prepare('UPDATE cv_conversas SET lid = ? WHERE id = ?')->execute([$lid, (int)$p['id']]);
  $q->execute([$conta, $lid]); $l = $q->fetch(); if ($l && (int)$l['id'] !== (int)$p['id']) cvJuntar($l, $p);
}
/* a conversa repetida (a do @lid) entra na do número: as mensagens passam (as que já estavam lá não duplicam) e a linha é refeita */
function cvJuntar(array $l, array $p): void {
  $db = db(); $de = (int)$l['id']; $para = (int)$p['id'];
  $db->prepare('UPDATE OR IGNORE cv_mensagens SET conversa_id = ? WHERE conversa_id = ?')->execute([$para, $de]);
  $db->prepare('DELETE FROM cv_mensagens WHERE conversa_id = ?')->execute([$de]);   /* (só as repetidas: o mesmo número de mensagem já está na conversa do número) */
  $db->prepare("DELETE FROM cv_mensagens WHERE conversa_id = ? AND de = 'loja' AND ext_id NOT LIKE 'env:%' AND ('env:' || ext_id) IN (SELECT ext_id FROM cv_mensagens WHERE conversa_id = ?)")->execute([$para, $para]);
  $db->prepare('DELETE FROM cv_conversas WHERE id = ?')->execute([$de]);
  if (cvNomeOk((string)$p['nome']) === '' && cvNomeOk((string)$l['nome']) !== '') $db->prepare('UPDATE cv_conversas SET nome = ? WHERE id = ?')->execute([(string)$l['nome'], $para]);
  if ((string)$p['foto'] === '' && (string)$l['foto'] !== '') $db->prepare('UPDATE cv_conversas SET foto = ? WHERE id = ?')->execute([(string)$l['foto'], $para]);
  cvRefazResumo($para, (int)$l['nao_lidas']);
}
/* as mensagens de um pedaço de JSON da Evolution (uma, uma lista, ou dentro de "messages"/"records") */
function zapColher($d, array &$o, int $prof = 0): void {
  if (!is_array($d) || $prof > 4 || count($o) > 3000) return;
  if (isset($d['key']) && is_array($d['key']) && (isset($d['message']) || isset($d['messageTimestamp']))) { $o[] = $d; return; }
  foreach ($d as $v) if (is_array($v)) zapColher($v, $o, $prof + 1);
}
/* 4.87: as mensagens lidas, primeiro as que trazem o número junto com o @lid (assim a resposta que só tem o @lid já acha a conversa) */
function zapOrdem(array $L): array {
  $o = []; foreach ($L as $m) { $g = is_array($m) ? zapMsg($m) : null; if ($g) $o[] = $g; }
  usort($o, fn($a, $b) => [(string)$a['tel'] === '' ? 1 : 0, $a['m']['ts']] <=> [(string)$b['tel'] === '' ? 1 : 0, $b['m']['ts']]);
  return $o;
}
/* o webhook de um número: as mensagens (ao vivo ou o lote do histórico) e a conexão */
function zapWebhook(array $conta, array $j): int {
  $ev = strtolower(str_replace('_', '.', (string)($j['event'] ?? ''))); $n = 0;
  if (strpos($ev, 'connection') !== false) {
    $s = (string)($j['data']['state'] ?? $j['data']['status'] ?? '');
    if ($s === 'open') { $primeira = (string)($conta['conectado_em'] ?? '') === ''; zapAtualiza((string)$conta['id'], ['conectado_em' => $conta['conectado_em'] ?: agora(), 'erro' => '']);
      if ($primeira && (string)($conta['hist_em'] ?? '') === '') { $id = (string)$conta['id']; cvDepois(function () use ($id) { try { zapHistorico($id); } catch (Throwable $e) { zapAtualiza($id, ['erro' => $e->getMessage()]); } }); } }
    elseif ($s === 'close') zapAtualiza((string)$conta['id'], ['conectado_em' => '']);
    return 0;
  }
  if (strpos($ev, 'contacts') !== false) {   /* os nomes e as fotos dos contatos (o nome da agenda do celular da loja ou o do perfil) */
    zapContatosAplicar((string)$conta['id'], (array)(isset($j['data'][0]) ? $j['data'] : [$j['data'] ?? []]));
    return 0;
  }
  if (strpos($ev, 'messages') === false && !isset($j['data']['key'])) return 0;
  $aovivo = strpos($ev, 'messages.set') === false; $L = []; zapColher($j['data'] ?? [], $L);
  foreach (zapOrdem($L) as $g) { if (zapGuardar((string)$conta['id'], $g, ['nome' => $g['nome']], $aovivo && agoraTs() - $g['m']['ts'] < 7200)) $n++; }
  if ($n) zapAtualiza((string)$conta['id'], ['ultima' => agora()]);
  cvAvisarDepois();
  return $n;
}
/* o histórico: as conversas mais recentes do número, com as últimas mensagens de cada uma (não avisa nem marca como não lida) */
function zapHistorico(string $id, int $chats = 60, int $porChat = 40): array {
  $z = zapCfg(); $conta = zapConta($z, $id); $e = zapEvo($z, $conta); $nC = 0; $nM = 0;
  [$st, $j, $raw] = http('POST', evoBase($e) . '/chat/findChats/' . rawurlencode($e['instancia']), evoCab($e), new stdClass(), 60);
  if ($st >= 400) throw new RuntimeException('O servidor do WhatsApp não deu as conversas: ' . msgErro($j, $raw, $st));
  $C = isset($j[0]) ? $j : (array)($j['chats'] ?? $j['records'] ?? []);
  usort($C, fn($a, $b) => cvTsDe($b['updatedAt'] ?? $b['lastMessage']['messageTimestamp'] ?? 0) <=> cvTsDe($a['updatedAt'] ?? $a['lastMessage']['messageTimestamp'] ?? 0));
  foreach (array_slice($C, 0, $chats) as $ch) {
    $jid = (string)($ch['remoteJid'] ?? $ch['id'] ?? ''); if ($jid === '' || strpos($jid, '@g.us') !== false || strpos($jid, '@broadcast') !== false || strpos($jid, 'status@') !== false) continue;
    [$st, $r] = http('POST', evoBase($e) . '/chat/findMessages/' . rawurlencode($e['instancia']), evoCab($e), ['where' => ['key' => ['remoteJid' => $jid]], 'limit' => $porChat, 'page' => 1, 'offset' => $porChat], 60);
    if ($st >= 400) continue; $L = []; zapColher($r, $L); $nC++;
    $nm = cvTxt((string)($ch['pushName'] ?? $ch['name'] ?? ''), 120);
    foreach (zapOrdem(array_slice($L, 0, $porChat)) as $g) { if (zapGuardar($id, $g, ['nome' => $g['nome'] !== '' ? $g['nome'] : $nm, 'foto' => (string)($ch['profilePicUrl'] ?? '')], false)) $nM++; }
  }
  zapAtualiza($id, ['hist_em' => agora(), 'erro' => '']);
  return ['conversas' => $nC, 'mensagens' => $nM];
}
/* 4.67: os nomes e as fotos dos contatos nas conversas de um número. Casa pelo endereço do contato no WhatsApp (o número ou o "@lid",
   o endereço novo do WhatsApp que não mostra o número) e pelo telefone. O nome do cadastro do Play Space fica; nome só de números não entra. */
function zapContatosAplicar(string $conta, array $L): int {
  cvTabelas(); $db = db(); $por = [];
  foreach ($L as $ct) { if (!is_array($ct)) continue; $jid = (string)($ct['remoteJid'] ?? $ct['id'] ?? ''); if ($jid === '' || strpos($jid, '@g.us') !== false) continue;
    $nm = cvNomeOk(cvTxt((string)($ct['pushName'] ?? $ct['name'] ?? $ct['verifiedName'] ?? ''), 120)); $ft = cvTxt((string)($ct['profilePicUrl'] ?? $ct['profilePictureUrl'] ?? ''), 900);
    if ($nm === '' && $ft === '') continue; $v = ['n' => $nm, 'f' => $ft];
    $por[$jid] = $v; if (strpos($jid, '@s.whatsapp.net') !== false) { $d = preg_replace('/\D/', '', explode('@', $jid)[0]); if ($d !== '') $por[$d] = $v; } }
  if (!$por) return 0;
  $q = $db->prepare("SELECT id, contato, tel, nome, foto, ps_id FROM cv_conversas WHERE canal = 'wa' AND conta = ?"); $q->execute([$conta]);
  $up = $db->prepare('UPDATE cv_conversas SET nome = ?, foto = ? WHERE id = ?'); $n = 0;
  foreach ($q->fetchAll() as $c) {
    $v = $por[(string)$c['contato']] ?? ((string)$c['tel'] !== '' ? ($por[(string)$c['tel']] ?? null) : null); if (!$v) continue;
    $nome = $c['ps_id'] === null && $v['n'] !== '' ? $v['n'] : (cvNomeOk((string)$c['nome']) === '' && $v['n'] !== '' ? $v['n'] : (string)$c['nome']);
    $foto = $v['f'] !== '' ? $v['f'] : (string)$c['foto'];
    if ($nome !== (string)$c['nome'] || $foto !== (string)$c['foto']) { $up->execute([$nome, $foto, (int)$c['id']]); $n++; }
  }
  return $n;
}
/* busca na Evolution todos os contatos do número (com o nome e a foto) */
function zapContatos(string $id): int {
  $z = zapCfg(); $conta = zapConta($z, $id); $e = zapEvo($z, $conta);
  [$st, $j] = http('POST', evoBase($e) . '/chat/findContacts/' . rawurlencode($e['instancia']), evoCab($e), ['where' => new stdClass()], 60);
  if ($st >= 400 || !is_array($j)) return 0;
  return zapContatosAplicar($id, isset($j[0]) ? $j : (array)($j['contacts'] ?? $j['records'] ?? []));
}
/* de tempos em tempos (no máximo a cada 10 minutos, depois da resposta, sem atrasar ninguém): liga o aviso dos contatos nos números que
   conectaram antes da 4.67 e atualiza os nomes e as fotos */
function zapMarca(): array {   /* 4.67: o que a aba WhatsApp compara a cada 3 s: a última mensagem guardada e o estado dos números */
  $est = implode('|', array_map(fn($x) => (string)$x['id'] . ':' . ((string)($x['conectado_em'] ?? '') !== '' ? 1 : 0) . ':' . (string)($x['erro'] ?? ''), zapCfg()['contas']));
  $est .= '|' . (string)db()->query('SELECT MAX(mudou_em) FROM cv_mensagens')->fetchColumn();   /* 4.90: e a lixeirinha (apagou ou voltou uma mensagem) */
  $est .= '|' . (string)db()->query('SELECT MAX(mudou_em) FROM cv_conversas')->fetchColumn();   /* 4.91: e o Resolvida */
  return ['marca' => (int)db()->query('SELECT MAX(id) FROM cv_mensagens')->fetchColumn(), 'numeros' => substr(sha1($est), 0, 12)];
}
function zapManutencaoDepois(): void {
  if (!zapCfg()['contas'] || !aCada('zap_manut', 600)) return;
  cvDepois(function () { $z = zapCfg();
    foreach ($z['contas'] as $x) { if ((string)($x['conectado_em'] ?? '') === '') continue;
      try { if ((int)($x['wh'] ?? 0) < 2) zapWebhookLigar($z, $x); } catch (Throwable $e) { }
      try { zapContatos((string)$x['id']); } catch (Throwable $e) { } } });
}
/* 4.67: responder pelo WhatsApp da loja (a Evolution manda pelo número conectado); devolve o número da mensagem lá */
function zapEnviar(array $cv, string $texto): string {
  $z = zapCfg(); $conta = zapConta($z, (string)$cv['conta']); $e = zapEvo($z, $conta);
  $para = (string)$cv['tel'] !== '' ? (string)$cv['tel'] : (string)$cv['contato'];
  [$st, $j, $raw] = http('POST', evoBase($e) . '/message/sendText/' . rawurlencode($e['instancia']), evoCab($e), ['number' => $para, 'text' => $texto], 40);
  if ($st === 401 || $st === 403) throw new RuntimeException('O servidor do WhatsApp recusou a chave (apikey). Confira em Insta → Contas.');
  if ($st >= 400) {
    $det = is_array($j) ? ($j['response']['message'] ?? null) : null;   /* (a Evolution explica em response.message, às vezes numa lista) */
    $det = is_array($det) ? implode(' ', array_map(fn($x) => is_string($x) ? $x : (string)json_encode($x, JSON_UNESCAPED_UNICODE), $det)) : (string)$det;
    $m = trim($det) !== '' ? cvTxt($det, 200) : msgErro($j, $raw, $st);
    if (preg_match('/"exists"\s*:\s*false|exists.{0,4}false|not.?exists/i', (string)$raw)) throw new RuntimeException('Este número não tem WhatsApp.');
    if (preg_match('/connection closed|not connected|connection lost|desconect/i', $m . ' ' . (string)$raw)) throw new RuntimeException('O WhatsApp de ' . (string)$conta['nome'] . ' está desconectado. Ligue de novo no Insta → Contas.');
    throw new RuntimeException('O WhatsApp não mandou a mensagem: ' . $m);
  }
  return (string)($j['key']['id'] ?? $j['message']['key']['id'] ?? '');
}
/* 4.88: o erro da Evolution em palavras (o mesmo do zapEnviar) */
function zapFalha(int $st, $j, $raw, array $conta, string $oque): void {
  if ($st === 401 || $st === 403) throw new RuntimeException('O servidor do WhatsApp recusou a chave (apikey). Confira em Insta → Contas.');
  $det = is_array($j) ? ($j['response']['message'] ?? null) : null;
  $det = is_array($det) ? implode(' ', array_map(fn($x) => is_string($x) ? $x : (string)json_encode($x, JSON_UNESCAPED_UNICODE), $det)) : (string)$det;
  $m = trim($det) !== '' ? cvTxt($det, 200) : msgErro($j, $raw, $st);
  if (preg_match('/"exists"\s*:\s*false|exists.{0,4}false|not.?exists/i', (string)$raw)) throw new RuntimeException('Este número não tem WhatsApp.');
  if (preg_match('/connection closed|not connected|connection lost|desconect/i', $m . ' ' . (string)$raw)) throw new RuntimeException('O WhatsApp de ' . (string)$conta['nome'] . ' está desconectado. Ligue de novo no Insta → Contas.');
  throw new RuntimeException('O WhatsApp não mandou ' . $oque . ': ' . $m);
}
/* 4.88: os números da loja conectados agora (para escolher por qual o convite ou o cupom sai) */
function zapNumerosLigados(): array { $L = []; foreach (zapCfg()['contas'] as $c) if ((string)($c['conectado_em'] ?? '') !== '') $L[] = ['id' => (string)$c['id'], 'nome' => (string)$c['nome']]; return $L; }
/* 4.88 (o dono: "em cima de cada cliente no painel da Duda ... gerar cupom. Ele já gera com os dados do cliente ... já puxa o telefone, já
   puxa o nome" e "já carregar esse convite no WhatsApp do cliente, seja baixado, app baixado ou navegador"): a imagem (o convite da festa ou o
   cupom mágico, desenhados na tela) sai pelo WhatsApp da loja com a mensagem embaixo. Numa conversa ($id), pelo número dela; sem conversa, pelo
   número escolhido ($contaId) para o telefone digitado (a conversa daquele telefone nesse número, se já existe, ou uma nova). Fica guardada na
   conversa como foto da loja. A mesma chave não manda duas vezes (a internet que cai na volta) */
function cvImagemOk(string $img): array {
  if (!preg_match('#^data:(image/(?:jpeg|png));base64,([A-Za-z0-9+/=]+)$#', $img, $m)) throw new RuntimeException('A imagem não chegou inteira. Gere de novo e tente outra vez.');
  $bin = base64_decode($m[2], true); if ($bin === false || strlen($bin) < 200) throw new RuntimeException('A imagem não chegou inteira. Gere de novo e tente outra vez.');
  if (strlen($bin) > 6 * 1024 * 1024) throw new RuntimeException('A imagem ficou grande demais para o WhatsApp.');
  $i = @getimagesizefromstring($bin); if (!$i || !in_array((string)$i['mime'], ['image/jpeg', 'image/png'], true)) throw new RuntimeException('A imagem não chegou inteira. Gere de novo e tente outra vez.');
  return [(string)$i['mime'], $m[2]];
}
function cvEnviarImagem(int $id, string $contaId, string $tel, string $img, string $legenda, string $arq, string $chave = ''): array {
  cvTabelas(); $db = db(); [$mime, $b64] = cvImagemOk($img);
  $legenda = cvTxt(str_replace("\r\n", "\n", $legenda), 1000);
  $arq = trim((string)preg_replace('/[^A-Za-z0-9 ._-]+/', '', $arq)); if ($arq === '') $arq = 'Play Space.' . ($mime === 'image/png' ? 'png' : 'jpg');
  $cv = null;
  if ($id > 0) { $q = $db->prepare('SELECT * FROM cv_conversas WHERE id = ?'); $q->execute([$id]); $cv = $q->fetch() ?: null;
    if (!$cv) throw new RuntimeException('Conversa não encontrada.'); if ((string)$cv['canal'] !== 'wa') throw new RuntimeException('O convite e o cupom saem pelo WhatsApp.');
    $contaId = (string)$cv['conta']; $para = (string)$cv['tel'] !== '' ? (string)$cv['tel'] : (string)$cv['contato']; }
  else {
    $d = (string)preg_replace('/\D/', '', $tel); if (strlen($d) === 10 || strlen($d) === 11) $d = '55' . $d;
    if (!preg_match('/^55\d{10,11}$/', $d)) throw new RuntimeException('Confira o WhatsApp do cliente: o DDD e o número.');
    $para = $d; $q = $db->prepare("SELECT * FROM cv_conversas WHERE canal = 'wa' AND conta = ? AND tel <> '' AND substr(tel, -8) = ? ORDER BY COALESCE(ultima_em, criado_em) DESC LIMIT 1"); $q->execute([$contaId, substr($d, -8)]); $cv = $q->fetch() ?: null;
  }
  $z = zapCfg(); $conta = null; foreach ($z['contas'] as $c) if ((string)$c['id'] === $contaId) $conta = $c;
  if (!$conta) throw new RuntimeException($id > 0 ? 'Este número saiu do Insta. Ligue de novo em Insta → Contas.' : 'Escolha por qual WhatsApp da loja vai sair.');
  if ((string)($conta['conectado_em'] ?? '') === '') throw new RuntimeException('O WhatsApp de ' . (string)$conta['nome'] . ' está desconectado. Ligue de novo em Insta → Contas.');
  $arqK = preg_match('/^[A-Za-z0-9-]{8,64}$/', $chave) ? pastaDados() . '/zap-env-' . $chave : '';
  if ($arqK !== '' && is_file($arqK)) { $q = $db->prepare('SELECT conversa_id FROM cv_mensagens WHERE id = ?'); $q->execute([(int)@file_get_contents($arqK)]); $cid = (int)$q->fetchColumn();
    if ($cid) return ['conversa' => $cid, 'conta' => (string)$conta['nome'], 'ja' => true]; }
  $e = zapEvo($z, $conta); $url = evoBase($e) . '/message/sendMedia/' . rawurlencode($e['instancia']);
  [$st, $j, $raw] = http('POST', $url, evoCab($e), ['number' => $para, 'mediatype' => 'image', 'mimetype' => $mime, 'caption' => $legenda, 'media' => $b64, 'fileName' => $arq], 90);
  if ($st >= 400 && preg_match('/mediaMessage/i', (string)$raw)) [$st, $j, $raw] = http('POST', $url, evoCab($e), ['number' => $para, 'mediaMessage' => ['mediatype' => 'image', 'caption' => $legenda, 'media' => $b64, 'fileName' => $arq]], 90);
  if ($st >= 400) zapFalha($st, $j, $raw, $conta, 'a imagem');
  $k = is_array($j) ? (array)($j['key'] ?? $j['message']['key'] ?? []) : []; $mid = (string)($k['id'] ?? '');
  if ($cv) { $contato = (string)$cv['contato']; $telC = (string)$cv['tel']; }
  else { $jid = (string)($k['remoteJid'] ?? ''); $t = strpos($jid, '@s.whatsapp.net') !== false ? (string)preg_replace('/\D/', '', explode('@', $jid)[0]) : '';
    $telC = strlen($t) >= 12 ? $t : $para; $contato = $telC; }
  $ext = 'env:' . ($mid !== '' ? $mid : ($arqK !== '' ? $chave : bin2hex(random_bytes(12))));
  cvGuardar('wa', $contaId, $contato, ['ext' => $ext, 'de' => 'loja', 'texto' => $legenda, 'tipo' => 'foto', 'ts' => agoraTs()], ['tel' => $telC], false);
  $q = $db->prepare("SELECT id FROM cv_conversas WHERE canal = 'wa' AND conta = ? AND contato = ?"); $q->execute([$contaId, $contato]); $cid = (int)$q->fetchColumn();
  if ($cid) $db->prepare('UPDATE cv_conversas SET nao_lidas = 0 WHERE id = ?')->execute([$cid]);
  zapAtualiza($contaId, ['ultima' => agora()]);
  if ($arqK !== '' && $cid) { $q = $db->prepare('SELECT id FROM cv_mensagens WHERE conversa_id = ? AND ext_id IN (?, ?) ORDER BY id DESC LIMIT 1'); $q->execute([$cid, $ext, substr($ext, 4)]); $mx = (int)$q->fetchColumn(); if ($mx) @file_put_contents($arqK, (string)$mx); }
  return ['conversa' => $cid, 'conta' => (string)$conta['nome'], 'ja' => false];
}
/* 4.67: a foto, a figurinha, o áudio ou o vídeo de uma mensagem do WhatsApp (a Evolution baixa do WhatsApp e devolve em base64).
   4.87: e o documento (PDF e outros). O tipo do arquivo só passa se for um dos conhecidos (um arquivo de página da internet não abre aqui) */
const ZAP_MIME_OK = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'audio/mp4', 'audio/mpeg', 'audio/ogg', 'audio/aac', 'audio/webm', 'audio/wav', 'audio/x-m4a',
  'video/mp4', 'video/3gpp', 'video/quicktime', 'video/webm', 'application/pdf', 'text/plain'];
function zapMidia(int $msgId): array {
  cvTabelas(); $q = db()->prepare("SELECT m.ext_id, m.tipo, m.texto, c.conta, c.canal FROM cv_mensagens m JOIN cv_conversas c ON c.id = m.conversa_id WHERE m.id = ?"); $q->execute([$msgId]); $x = $q->fetch();
  if (!$x || (string)$x['canal'] !== 'wa') throw new RuntimeException('Mensagem não encontrada.');
  $tipo = (string)$x['tipo'];
  if (!in_array($tipo, ['foto', 'figurinha', 'audio', 'video', 'arquivo'], true)) throw new RuntimeException('Esta mensagem não tem foto, áudio, vídeo nem documento.');
  $ext = (string)$x['ext_id']; if (strncmp($ext, 'env:', 4) === 0) $ext = substr($ext, 4);
  if ($ext === '' || $ext[0] === 'h' && strlen($ext) === 25) throw new RuntimeException('Esta mídia não está mais no WhatsApp. Veja no celular da loja.');
  $z = zapCfg(); $conta = zapConta($z, (string)$x['conta']); $e = zapEvo($z, $conta);
  @ini_set('memory_limit', '256M');
  [$st, $j, $raw] = http('POST', evoBase($e) . '/chat/getBase64FromMediaMessage/' . rawurlencode($e['instancia']), evoCab($e), ['message' => ['key' => ['id' => $ext]], 'convertToMp4' => $tipo === 'audio'], 60);
  unset($raw);
  if ($st >= 400 || !is_array($j) || (string)($j['base64'] ?? '') === '') throw new RuntimeException('Não deu para abrir esta mídia agora. Veja no celular da loja.');
  $b = (string)$j['base64']; if (strlen($b) > 14000000) throw new RuntimeException('Arquivo grande demais para abrir aqui. Veja no celular da loja.');
  $mime = strtolower(trim(explode(';', (string)($j['mimetype'] ?? ''))[0]));
  $padrao = ['foto' => 'image/jpeg', 'figurinha' => 'image/webp', 'audio' => 'audio/mp4', 'video' => 'video/mp4', 'arquivo' => 'application/octet-stream'][$tipo];
  if (!in_array($mime, ZAP_MIME_OK, true) || ($tipo !== 'arquivo' && strpos($mime, ['foto' => 'image/', 'figurinha' => 'image/', 'audio' => 'audio/', 'video' => 'video/'][$tipo]) !== 0)) $mime = $padrao;
  $nome = trim(explode("\n", (string)$x['texto'])[0]); $nome = trim((string)preg_replace('/[^\w .,()-]+/u', '', (string)($j['fileName'] ?? $nome)));
  return ['mime' => $mime, 'b64' => $b, 'nome' => mb_substr($nome, 0, 90)];
}

/* 4.93 (o dono, com o print do Insta: "no Insta e Whats por dentro do sistema não consigo ver foto que enviam"): a foto, o vídeo e o story do
   Instagram passam pelo servidor. O link que vem do Instagram vence em pouco tempo (o do story, em 24 h) e o navegador às vezes nem abre: o servidor
   baixa, pede um link novo ao Zernio quando o velho venceu e guarda uma cópia na primeira vez que alguém abre (depois abre sempre daqui) */
const IG_MIDIA_MAX = 14000000;
const IG_MIME_OK = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/heic', 'video/mp4', 'video/quicktime', 'video/webm', 'audio/mp4', 'audio/mpeg', 'audio/aac', 'audio/ogg', 'audio/wav', 'audio/x-m4a'];
function igLinkDePost(string $u): bool { return (bool)preg_match('~^https://(www\.)?instagram\.com/~i', $u); }   /* o reel ou o post compartilhado: abre no Instagram */
function igMidia(int $msgId): array {
  cvTabelas(); $db = db();
  $q = $db->prepare("SELECT m.ext_id, m.midia, c.conta, c.canal, c.ext AS cid FROM cv_mensagens m JOIN cv_conversas c ON c.id = m.conversa_id WHERE m.id = ?"); $q->execute([$msgId]); $x = $q->fetch();
  if (!$x || (string)$x['canal'] !== 'ig') throw new RuntimeException('Mensagem não encontrada.');
  $u = (string)$x['midia'];
  if ($u === '' || igLinkDePost($u)) throw new RuntimeException('Esta mensagem não tem foto nem vídeo para abrir aqui.');
  $pasta = pastaDados() . '/insta-midia'; $arq = $pasta . '/' . $msgId;
  if (is_file($arq . '.bin') && is_file($arq . '.tipo')) {   /* (já aberta antes: a cópia guardada) */
    $b = (string)@file_get_contents($arq . '.bin'); $t = trim((string)@file_get_contents($arq . '.tipo'));
    if ($b !== '' && in_array($t, IG_MIME_OK, true)) return ['mime' => $t, 'b64' => base64_encode($b)];
  }
  @ini_set('memory_limit', '256M');
  $r = igBaixar($u);
  $ext = (string)$x['ext_id']; if (strncmp($ext, 'env:', 4) === 0) $ext = substr($ext, 4);
  if (!$r && (string)$x['cid'] !== '' && $ext !== '' && (string)zrCfg()['chave'] !== '') {   /* o link venceu: o Zernio busca um novo no Instagram */
    try {
      $j = zrGet('inbox/conversations/' . rawurlencode((string)$x['cid']) . '/messages/' . rawurlencode($ext) . '/attachments/0', ['accountId' => (string)$x['conta'], 'format' => 'json'], null, 30);
      $novo = igAcharLink($j);
      if ($novo !== '' && $novo !== $u) { $r = igBaixar($novo); if ($r) $db->prepare('UPDATE cv_mensagens SET midia = ? WHERE id = ?')->execute([cvTxt($novo, 900), $msgId]); }
    } catch (Throwable $e) { }
  }
  if (!$r) throw new RuntimeException('Esta foto ou vídeo já saiu do Instagram (o story some em 24 h). Veja no celular da loja.');
  if (strlen($r[1]) <= 9000000) { if (!is_dir($pasta)) @mkdir($pasta, 0775, true); if (@file_put_contents($arq . '.bin', $r[1]) !== false) @file_put_contents($arq . '.tipo', $r[0]); }
  return ['mime' => $r[0], 'b64' => base64_encode($r[1])];
}
/* o link novo na resposta do Zernio (o "url" de cima ou de dentro) */
function igAcharLink($j, int $fundo = 0): string {
  if (!is_array($j) || $fundo > 3) return '';
  foreach (['url', 'mediaUrl', 'media_url', 'refreshedUrl', 'src'] as $k) if (is_string($j[$k] ?? null) && preg_match('~^https://~i', $j[$k])) return $j[$k];
  foreach (['attachment', 'data', 'result', 'payload'] as $k) if (is_array($j[$k] ?? null)) { $r = igAcharLink($j[$k], $fundo + 1); if ($r !== '') return $r; }
  return '';
}
/* baixa a foto ou o vídeo (só https, num endereço de internet; segue até 5 redirecionamentos conferindo cada um); null = não deu */
function igBaixar(string $u): ?array {
  for ($i = 0; $i < 6; $i++) {
    $p = parse_url($u); $h = strtolower((string)($p['host'] ?? ''));
    if (strtolower((string)($p['scheme'] ?? '')) !== 'https' || $h === '' || $h === 'localhost' || filter_var(trim($h, '[]'), FILTER_VALIDATE_IP) || !preg_match('/\.[a-z]{2,}$/', $h)) return null;
    $buf = ''; $grande = false; $ch = curl_init($u);
    curl_setopt_array($ch, [CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 45, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; PlaySpace)',
      CURLOPT_HTTPHEADER => ['Accept: image/*,video/*,audio/*;q=0.9,*/*;q=0.5'],
      CURLOPT_WRITEFUNCTION => function ($c, $d) use (&$buf, &$grande) { $buf .= $d; if (strlen($buf) > IG_MIDIA_MAX) { $grande = true; return 0; } return strlen($d); }]);
    $ok = curl_exec($ch); $st = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); $prox = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    $t = strtolower(trim(explode(';', (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE))[0])); curl_close($ch);
    if ($grande) throw new RuntimeException('Arquivo grande demais para abrir aqui. Veja no celular da loja.');
    if ($st >= 300 && $st < 400 && $prox !== '') { $u = $prox; continue; }
    if (!$ok || $st >= 400 || $buf === '') return null;
    if (!in_array($t, IG_MIME_OK, true)) $t = igMimeDosBytes($buf);
    return $t === '' ? null : [$t, $buf];
  }
  return null;
}
/* o tipo pelo começo do arquivo (quando o Instagram não diz ou diz errado) */
function igMimeDosBytes(string $b): string {
  if (strncmp($b, "\xFF\xD8\xFF", 3) === 0) return 'image/jpeg';
  if (strncmp($b, "\x89PNG", 4) === 0) return 'image/png';
  if (strncmp($b, 'GIF8', 4) === 0) return 'image/gif';
  if (strncmp($b, 'RIFF', 4) === 0 && substr($b, 8, 4) === 'WEBP') return 'image/webp';
  if (substr($b, 4, 4) === 'ftyp') return preg_match('/^(heic|heix|mif1|msf1)/', substr($b, 8, 4)) ? 'image/heic' : (substr($b, 8, 2) === 'qt' ? 'video/quicktime' : 'video/mp4');
  if (strncmp($b, "\x1A\x45\xDF\xA3", 4) === 0) return 'video/webm';
  return '';
}

/* 4.87: o documento do WhatsApp abre por um endereço do próprio servidor, assinado e com prazo (no iPhone o PDF abre no leitor do aparelho) */
function zapDocChave(): string {
  $f = pastaDados() . '/zap-doc.chave'; $k = trim((string)@file_get_contents($f)); if (strlen($k) >= 32) return $k;
  $h = @fopen($f, 'x'); if ($h) { $k = bin2hex(random_bytes(32)); fwrite($h, $k); fclose($h); return $k; }
  usleep(100000); return trim((string)@file_get_contents($f));
}
function zapDocAssina(int $id, int $ate): string { return substr(hash_hmac('sha256', 'zap-doc|' . $id . '|' . $ate, zapDocChave()), 0, 32); }
function zapDocUrl(int $id): string { $ate = (intdiv(time(), 3600) + 13) * 3600; return 'api/zap-doc.php?i=' . $id . '&x=' . $ate . '&s=' . zapDocAssina($id, $ate); }
/* 4.87 (o dono: "dia de princesa? Tem que ter um botãozinho lá também ... ela clica em dia de princesa e já manda o PDF pro pai ter ciência
   do que tem no dia de princesa"): os PDFs para mandar ao cliente ficam na pasta tabelas/ do site, com a lista e os nomes em
   tabelas/tabelas.json (vêm com a atualização, como o resto). A Duda manda de dentro da conversa, pelo WhatsApp da loja: sai como
   documento PDF, com o nome e a legenda. */
function tabelasPasta(): string { return dirname(__DIR__) . '/tabelas'; }
function tabelasLista(): array {
  $j = json_decode((string)@file_get_contents(tabelasPasta() . '/tabelas.json'), true); $L = [];
  foreach (is_array($j) ? $j : [] as $x) {
    if (!is_array($x)) continue; $a = (string)($x['arq'] ?? '');
    if (!preg_match('/^[a-z0-9][a-z0-9-]{0,80}\.pdf$/', $a) || !is_file(tabelasPasta() . '/' . $a)) continue;
    $nome = cvTxt((string)($x['nome'] ?? ''), 80); if ($nome === '') $nome = $a;
    $envio = trim(preg_replace('/[^\w .,()-]+/u', '', (string)($x['envio'] ?? '')) ?? ''); if ($envio === '' || !preg_match('/\.pdf$/i', $envio)) $envio = 'Play Space - ' . $a;
    $L[] = ['arq' => $a, 'nome' => $nome, 'desc' => cvTxt((string)($x['desc'] ?? ''), 160), 'envio' => mb_substr($envio, 0, 90),
      'cor' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string)($x['cor'] ?? '')) ? (string)$x['cor'] : '#FFB8A3', 'paginas' => max(1, (int)($x['paginas'] ?? 1)), 'tam' => (int)filesize(tabelasPasta() . '/' . $a),
      'legenda' => cvTxt((string)($x['legenda'] ?? ''), 300) ?: $nome];
  }
  return $L;
}
function zapEnviarTabela(int $id, string $arq, string $chave = ''): array {
  cvTabelas(); $db = db(); $q = $db->prepare('SELECT * FROM cv_conversas WHERE id = ?'); $q->execute([$id]); $cv = $q->fetch();
  if (!$cv || (string)$cv['canal'] !== 'wa') throw new RuntimeException('Conversa do WhatsApp não encontrada.');
  $r = cvPodeResponder($cv); if (empty($r['pode'])) throw new RuntimeException((string)$r['motivo']);
  $t = null; if (strncmp($arq, 'botao:', 6) === 0) $t = btTabela(substr($arq, 6)); else foreach (tabelasLista() as $x) if ($x['arq'] === $arq) $t = $x;   /* 5.06: e o PDF dos botões (botoes-lib.php) */
  if (!$t) throw new RuntimeException('Esta tabela não está mais no sistema. Feche e abra as tabelas de novo.');
  $pega = function (string $onde, array $par) use ($db) { $m = $db->prepare('SELECT id, de, texto, tipo, midia, quando FROM cv_mensagens WHERE ' . $onde . ' ORDER BY id DESC LIMIT 1'); $m->execute($par); $x = $m->fetch();
    return $x ? ['id' => (int)$x['id'], 'de' => (string)$x['de'], 'texto' => (string)$x['texto'], 'tipo' => (string)$x['tipo'], 'midia' => (string)$x['midia'], 'em' => (string)$x['quando']] : null; };
  /* (o mesmo envio tentado de novo, com a mesma chave, depois de a internet cair na volta: não sai duas vezes) */
  $arqK = preg_match('/^[A-Za-z0-9-]{8,64}$/', $chave) ? pastaDados() . '/zap-env-' . $chave : '';
  if ($arqK !== '' && is_file($arqK) && ($ja = $pega('id = ? AND conversa_id = ?', [(int)@file_get_contents($arqK), $id]))) return $ja;
  @ini_set('memory_limit', '256M'); @set_time_limit(180);
  $pdf = @file_get_contents($t['caminho'] ?? tabelasPasta() . '/' . $arq); if ($pdf === false || strncmp($pdf, '%PDF', 4) !== 0) throw new RuntimeException('Não deu para abrir o PDF desta tabela.');
  $b64 = base64_encode($pdf); unset($pdf);
  $z = zapCfg(); $conta = zapConta($z, (string)$cv['conta']); $e = zapEvo($z, $conta);
  $para = (string)$cv['tel'] !== '' ? (string)$cv['tel'] : (string)$cv['contato'];
  $url = evoBase($e) . '/message/sendMedia/' . rawurlencode($e['instancia']);
  [$st, $j, $raw] = http('POST', $url, evoCab($e), ['number' => $para, 'mediatype' => 'document', 'mimetype' => 'application/pdf', 'caption' => $t['legenda'], 'media' => $b64, 'fileName' => $t['envio']], 150);
  $sem = fn($raw, $m = '') => preg_match('/"exists"\s*:\s*false|exists.{0,4}false|not.?exists/i', (string)$raw) ? 'Este número não tem WhatsApp.'
    : (preg_match('/connection closed|not connected|connection lost|desconect/i', $m . ' ' . (string)$raw) ? 'O WhatsApp de ' . (string)$conta['nome'] . ' está desconectado. Ligue de novo no Insta → Contas.' : '');
  if ($st >= 400 && $st !== 401 && $st !== 403 && $sem($raw) === '')   /* (a Evolution antiga pede o arquivo dentro de "mediaMessage") */
    [$st, $j, $raw] = http('POST', $url, evoCab($e), ['number' => $para, 'mediaMessage' => ['mediatype' => 'document', 'fileName' => $t['envio'], 'caption' => $t['legenda'], 'media' => $b64]], 150);
  unset($b64);
  if ($st === 401 || $st === 403) throw new RuntimeException('O servidor do WhatsApp recusou a chave (apikey). Confira em Insta → Contas.');
  if ($st >= 400) {
    $det = is_array($j) ? ($j['response']['message'] ?? null) : null;
    $det = is_array($det) ? implode(' ', array_map(fn($x) => is_string($x) ? $x : (string)json_encode($x, JSON_UNESCAPED_UNICODE), $det)) : (string)$det;
    $m = trim($det) !== '' ? cvTxt($det, 200) : msgErro($j, $raw, $st);
    if (($s = $sem($raw, $m)) !== '') throw new RuntimeException($s);
    throw new RuntimeException('O WhatsApp não mandou a tabela: ' . $m);
  }
  $mid = (string)($j['key']['id'] ?? $j['message']['key']['id'] ?? '');
  $ext = 'env:' . ($mid !== '' ? $mid : ($arqK !== '' ? $chave : bin2hex(random_bytes(12))));
  cvGuardar('wa', (string)$cv['conta'], (string)$cv['contato'], ['ext' => $ext, 'de' => 'loja', 'texto' => '📎 ' . $t['nome'] . ' (PDF)', 'tipo' => 'arquivo', 'ts' => agoraTs()], [], false);
  $db->prepare('UPDATE cv_conversas SET nao_lidas = 0 WHERE id = ?')->execute([$id]); zapAtualiza((string)$cv['conta'], ['ultima' => agora()]);
  $x = $pega('conversa_id = ? AND ext_id IN (?, ?)', [$id, $ext, substr($ext, 4)]);
  if ($x && $arqK !== '') @file_put_contents($arqK, (string)$x['id']);
  if ($x) $x['doc'] = zapDocUrl((int)$x['id']);
  return $x ?: ['id' => 0, 'de' => 'loja', 'texto' => '📎 ' . $t['nome'] . ' (PDF)', 'tipo' => 'arquivo', 'midia' => '', 'em' => agora()];
}

/* 4.90 (o dono: "eu quero um botão de lixeirinha caso elas queiram excluir algum tipo de mensagem. E ele vai ficar numa aba excluídos";
   depois, com o print da conversa: "eu quero uma lixeirinha no cantinho para me poder excluir a mensagem quando for preciso").
   Apagar não tira a mensagem da tabela: ela fica marcada (some da conversa, do resumo, da espera e do Painel) e vai para Excluídas, de
   onde volta. A mensagem que a loja mandou pelo WhatsApp também pode ser apagada para todos (some do WhatsApp do cliente; lá fica
   "Mensagem apagada"), como no celular: só nos 2 primeiros dias, e só quando o número da mensagem veio do WhatsApp. */
const CV_APAGAR_TODOS = 172800;
function cvMsgAcha(int $id): array {
  cvTabelas(); $q = db()->prepare('SELECT m.*, c.canal, c.conta, c.contato, c.tel, c.nome AS cv_nome FROM cv_mensagens m JOIN cv_conversas c ON c.id = m.conversa_id WHERE m.id = ?');
  $q->execute([$id]); $x = $q->fetch(); if (!$x) throw new RuntimeException('Esta mensagem não está mais na conversa. Abra a conversa de novo.'); return $x;
}
/* o número da mensagem no WhatsApp ('' quando não dá para saber: o envio que não devolveu o número fica com um número nosso) */
function cvExtWa(string $ext): string {
  if (strncmp($ext, 'env:', 4) === 0) { $x = substr($ext, 4); return preg_match('/^[0-9A-Z]{8,80}$/', $x) ? $x : ''; }   /* (o número do WhatsApp é em maiúsculas; o nosso, não) */
  return preg_match('/^[A-Za-z0-9]{8,80}$/', $ext) && !preg_match('/^h[0-9a-f]{24}$/', $ext) ? $ext : '';   /* ("h" + 24: o número que o sistema inventa quando a mensagem veio sem) */
}
function cvPodeTodos(array $m): bool {
  return (string)$m['canal'] === 'wa' && (string)$m['de'] === 'loja' && empty($m['apagada_todos']) && cvExtWa((string)$m['ext_id']) !== ''
    && agoraTs() - (int)strtotime((string)$m['quando']) < CV_APAGAR_TODOS;
}
function cvMsgApagar(int $id, bool $todos, string $por): array {
  $m = cvMsgAcha($id); $db = db();
  if ($m['apagada_em'] !== null && (!$todos || !empty($m['apagada_todos']))) return $m;   /* (tocou duas vezes) */
  if ($todos) {
    if ((string)$m['canal'] !== 'wa' || (string)$m['de'] !== 'loja') throw new RuntimeException('Só dá para apagar para todos o que a loja mandou pelo WhatsApp. Esta sai só daqui.');
    if (agoraTs() - (int)strtotime((string)$m['quando']) >= CV_APAGAR_TODOS) throw new RuntimeException('Já passou de 2 dias: o WhatsApp não deixa mais apagar para o cliente. Dá para tirar só daqui.');
    $mid = cvExtWa((string)$m['ext_id']);
    if ($mid === '') throw new RuntimeException('O WhatsApp não devolveu o número desta mensagem, então não dá para apagar para o cliente daqui. Tire só daqui e apague no celular da loja.');
    $z = zapCfg(); $conta = zapConta($z, (string)$m['conta']); $e = zapEvo($z, $conta);
    $jid = (string)$m['tel'] !== '' ? (string)$m['tel'] . '@s.whatsapp.net' : (strpos((string)$m['contato'], '@') !== false ? (string)$m['contato'] : (string)$m['contato'] . '@s.whatsapp.net');
    [$st, $j, $raw] = http('DELETE', evoBase($e) . '/chat/deleteMessageForEveryone/' . rawurlencode($e['instancia']), evoCab($e), ['id' => $mid, 'remoteJid' => $jid, 'fromMe' => true], 40);
    if ($st === 401 || $st === 403) throw new RuntimeException('O servidor do WhatsApp recusou a chave (apikey). Confira em Insta → Contas.');
    if ($st >= 400) {
      $det = is_array($j) ? ($j['response']['message'] ?? null) : null;
      $det = is_array($det) ? implode(' ', array_map(fn($x) => is_string($x) ? $x : (string)json_encode($x, JSON_UNESCAPED_UNICODE), $det)) : (string)$det;
      $msg = trim($det) !== '' ? cvTxt($det, 200) : msgErro($j, $raw, $st);
      if (preg_match('/connection closed|not connected|connection lost|desconect/i', $msg . ' ' . (string)$raw)) throw new RuntimeException('O WhatsApp de ' . (string)$conta['nome'] . ' está desconectado. Ligue de novo no Insta → Contas.');
      throw new RuntimeException('O WhatsApp não apagou a mensagem: ' . $msg);
    }
  }
  $db->prepare('UPDATE cv_mensagens SET apagada_em = COALESCE(apagada_em, ?), apagada_por = ?, apagada_todos = MAX(apagada_todos, ?), mudou_em = ? WHERE id = ?')
    ->execute([agora(), cvTxt($por, 80), $todos ? 1 : 0, agora(), $id]);
  cvRefazResumo((int)$m['conversa_id']);
  return cvMsgAcha($id);
}
function cvMsgVoltar(int $id): array {
  $m = cvMsgAcha($id);
  if ($m['apagada_em'] !== null) { db()->prepare("UPDATE cv_mensagens SET apagada_em = NULL, apagada_por = '', mudou_em = ? WHERE id = ?")->execute([agora(), $id]); cvRefazResumo((int)$m['conversa_id']); }
  return cvMsgAcha($id);
}
/* 5.06 (o dono: "opção de selecionar mensagem para esconder a mensagem marcada igual no wpp"): várias de uma vez, só daqui (o WhatsApp do
   cliente não muda). Vão para Excluídas; devolve as que mudaram, para o "Desfazer" trazer de volta só elas */
function cvMsgEsconder(int $cv, array $ids, bool $volta, string $por): array {
  cvTabelas(); $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', $ids), fn($i) => $i > 0))), 0, 400); if (!$ids) throw new RuntimeException('Marque pelo menos uma mensagem.');
  $ph = implode(',', array_fill(0, count($ids), '?')); $db = db();
  $q = $db->prepare("SELECT id FROM cv_mensagens WHERE conversa_id = ? AND id IN ($ph) AND apagada_em IS " . ($volta ? 'NOT NULL' : 'NULL')); $q->execute([$cv, ...$ids]); $ok = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
  if ($ok) { $ph = implode(',', array_fill(0, count($ok), '?'));
    $db->prepare("UPDATE cv_mensagens SET apagada_em = ?, apagada_por = ?, mudou_em = ? WHERE id IN ($ph)")->execute([$volta ? null : agora(), $volta ? '' : cvTxt($por, 80), agora(), ...$ok]); cvRefazResumo($cv); }
  return $ok;
}
/* a aba Excluídas: as mensagens apagadas (as mais novas primeiro), com a conversa de cada uma */
function cvExcluidas(string $canal = ''): array {
  cvTabelas(); $db = db(); $p = []; $w = 'm.apagada_em IS NOT NULL'; if ($canal !== '') { $w .= ' AND c.canal = ?'; $p[] = $canal; }
  $q = $db->prepare("SELECT m.id, m.conversa_id, m.de, m.texto, m.tipo, m.quando, m.apagada_em, m.apagada_por, m.apagada_todos FROM cv_mensagens m JOIN cv_conversas c ON c.id = m.conversa_id WHERE $w ORDER BY m.apagada_em DESC, m.id DESC LIMIT 300");
  $q->execute($p); $L = $q->fetchAll(); $ids = array_values(array_unique(array_map(fn($x) => (int)$x['conversa_id'], $L))); $cv = [];
  foreach (array_chunk($ids, 300) as $parte) { $ph = implode(',', array_fill(0, count($parte), '?')); $c = $db->prepare("SELECT * FROM cv_conversas WHERE id IN ($ph)"); $c->execute($parte); foreach ($c->fetchAll() as $x) $cv[(int)$x['id']] = cvPublica($x) + ['contaNome' => cvContaNome((string)$x['canal'], (string)$x['conta'])]; }
  return array_values(array_filter(array_map(fn($x) => isset($cv[(int)$x['conversa_id']]) ? ['id' => (int)$x['id'], 'de' => (string)$x['de'], 'texto' => (string)$x['texto'], 'tipo' => (string)$x['tipo'], 'em' => (string)$x['quando'],
    'apagadaEm' => (string)$x['apagada_em'], 'por' => (string)$x['apagada_por'], 'todos' => (int)$x['apagada_todos'] === 1, 'cv' => $cv[(int)$x['conversa_id']]] : null, $L)));
}
function cvExclConta(): array {   /* quantas em Excluídas, por canal (o número no botão) */
  cvTabelas(); $r = ['wa' => 0, 'ig' => 0];
  foreach (db()->query('SELECT c.canal, COUNT(*) FROM cv_mensagens m JOIN cv_conversas c ON c.id = m.conversa_id WHERE m.apagada_em IS NOT NULL GROUP BY c.canal')->fetchAll(PDO::FETCH_NUM) as $x) $r[(string)$x[0]] = (int)$x[1];
  return $r;
}

/* 4.87: a conferência do WhatsApp (o que o aviso da Evolution não trouxe). O dono: "se eu respondo por fora do sistema, no WhatsApp, ele não
   conta como respondido, ele tem que contar". A cada 90 s (só enquanto alguém olha as conversas, depois da resposta, sem atrasar ninguém):
   as últimas mensagens que a loja mandou (pelo sistema ou pelo celular) e as últimas que chegaram, em cada número conectado. A resposta
   dada no celular entra na conversa e ela deixa de estar sem resposta. Abrir uma conversa confere também as últimas dela. */
function zapBuscar(array $e, $onde, int $quantas): array {
  [$st, $r] = http('POST', evoBase($e) . '/chat/findMessages/' . rawurlencode($e['instancia']), evoCab($e), ['where' => $onde, 'limit' => $quantas, 'page' => 1, 'offset' => $quantas], 25);
  if ($st >= 400) return []; $L = []; zapColher($r, $L); return array_slice($L, 0, $quantas);
}
function zapConferir(string $id, int $quantas = 25): int {
  $z = zapCfg(); $conta = zapConta($z, $id); $e = zapEvo($z, $conta); $n = 0;
  $L = array_merge(zapBuscar($e, ['key' => ['fromMe' => true]], $quantas), zapBuscar($e, new stdClass(), $quantas));
  foreach (zapOrdem($L) as $g) if (zapGuardar($id, $g, ['nome' => $g['nome']], agoraTs() - $g['m']['ts'] < 7200)) $n++;
  if ($n) zapAtualiza($id, ['ultima' => agora()]);
  return $n;
}
function zapConferirConversa(array $cv): int {
  $z = zapCfg(); $conta = zapConta($z, (string)$cv['conta']); $e = zapEvo($z, $conta); $n = 0; $J = [];
  if ((string)$cv['tel'] !== '') $J[] = $cv['tel'] . '@s.whatsapp.net';
  if (strpos((string)$cv['contato'], '@') !== false) $J[] = (string)$cv['contato'];
  if ((string)($cv['lid'] ?? '') !== '') $J[] = (string)$cv['lid'];
  $L = []; foreach (array_unique($J) as $jid) $L = array_merge($L, zapBuscar($e, ['key' => ['remoteJid' => $jid]], 30));
  foreach (zapOrdem($L) as $g) if (zapGuardar((string)$cv['conta'], $g, ['nome' => $g['nome']], false)) $n++;
  return $n;
}
function zapConferirDepois(int $cvId = 0): void {
  try { $z = zapCfg(); if (!$z['contas'] || $z['url'] === '') return; } catch (Throwable $e) { return; }
  $todas = aCada('zap_conf', 90); $uma = $cvId > 0 && aCada('zap_cv_' . ($cvId % 40), 40);
  if (!$todas && !$uma) return;
  $GLOBALS['CV_AVISOS_MARCADO'] = true;   /* (os avisos saem aqui mesmo, no fim) */
  cvDepois(function () use ($todas, $uma, $cvId) {
    $tf = @fopen(pastaDados() . '/zap-conf.trava', 'c'); if ($tf && !@flock($tf, LOCK_EX | LOCK_NB)) return;
    @set_time_limit(120);
    if ($uma) { try { $q = db()->prepare('SELECT * FROM cv_conversas WHERE id = ?'); $q->execute([$cvId]); $c = $q->fetch(); if ($c && (string)$c['canal'] === 'wa') zapConferirConversa($c); } catch (Throwable $e) { } }
    if ($todas) foreach (zapCfg()['contas'] as $x) { if ((string)($x['conectado_em'] ?? '') === '') continue; try { zapConferir((string)$x['id']); } catch (Throwable $e) { } }
    foreach ($GLOBALS['CV_AVISOS'] as $a) cvAvisar($a); $GLOBALS['CV_AVISOS'] = [];
    if ($tf) { @flock($tf, LOCK_UN); @fclose($tf); } });
}

/* ==========================================================
   INSTAGRAM PELO ZERNIO (3.65, o jeito fácil). Pedido do dono: "de uma maneira simples ... eu consiga conectar o Instagram, que apareça
   as conversas". O gestor cola a chave do Zernio uma vez (zernio.com → API Keys); depois toca em "Usar no Insta" (a conta que já está no
   Zernio) ou em "Conectar o Instagram" (o login é na página do Zernio/Instagram e volta no insta-zernio.php). As conversas e as mensagens
   vêm da caixa de entrada do Zernio, na conferência de tempos em tempos (a mesma do Instagram oficial). A chave fica no banco, fora do site.
   ========================================================== */
const ZR_BASE = 'https://zernio.com/api/v1';
function zrCfg(): array {
  $c = cfg('insta_zernio', null); $c = (is_array($c) ? $c : []) + ['chave' => '', 'contas' => [], 'base' => ''];
  if (!is_array($c['contas'])) $c['contas'] = [];
  return $c;
}
function zrGravar(array $c): void { gravarCfg('insta_zernio', $c); }
function zrRetornoUrl(string $estado): string { return urlBase() . '/api/insta-zernio.php?e=' . $estado; }
function zrPublico(array $c): array {
  return ['temChave' => $c['chave'] !== '', 'chave' => mascara((string)$c['chave']),
    'contas' => array_map(fn($x) => ['id' => (string)$x['id'], 'usuario' => (string)$x['usuario'], 'nome' => (string)($x['nome'] ?? ''), 'foto' => (string)($x['foto'] ?? ''),
      'conectadoEm' => (string)($x['conectado_em'] ?? ''), 'sincronizadoEm' => (string)($x['sync_em'] ?? ''), 'erro' => (string)($x['erro'] ?? ''),
      'historico' => ['ok' => !empty($x['hist_ok']), 'n' => (int)($x['hist_n'] ?? 0)]], array_values($c['contas']))];   /* 4.40: as conversas antigas */
}
/* uma pergunta ao Zernio (GET, com a chave guardada ou a que está sendo conferida) */
function zrGet(string $caminho, array $q = [], ?string $chave = null, int $tempo = 25): array {
  $c = zrCfg(); $k = $chave ?? (string)$c['chave']; if ($k === '') throw new RuntimeException('Falta a chave do Zernio (Insta → Contas).');
  $url = rtrim($c['base'] !== '' ? (string)$c['base'] : ZR_BASE, '/') . '/' . ltrim($caminho, '/') . ($q ? '?' . http_build_query($q) : '');   /* (o endereço muda só nos testes) */
  try { [$st, $j, $raw] = http('GET', $url, ['Authorization: Bearer ' . $k], null, $tempo); }
  catch (Throwable $e) { throw new RuntimeException('Não consegui falar com o Zernio. Tente de novo em instantes.'); }
  if ($st === 401) throw new RuntimeException('O Zernio recusou a chave. No Zernio, crie uma chave nova (API Keys) e cole aqui de novo.');
  if ($st >= 400) throw new RuntimeException('O Zernio respondeu com erro ' . $st . ': ' . mb_substr(msgErro($j, $raw, $st), 0, 200));
  return is_array($j) ? $j : [];
}
/* 4.43: mandar ao Zernio (POST com JSON). Erro: a mensagem do Zernio, com o código HTTP no código da exceção (404: a conversa sumiu de lá) */
function zrPost(string $caminho, array $corpo, string $idem = '', int $tempo = 30): array {
  $c = zrCfg(); $k = (string)$c['chave']; if ($k === '') throw new RuntimeException('Falta a chave do Zernio (Insta → Contas).');
  $url = rtrim($c['base'] !== '' ? (string)$c['base'] : ZR_BASE, '/') . '/' . ltrim($caminho, '/');
  $cab = ['Authorization: Bearer ' . $k]; if ($idem !== '') $cab[] = 'Idempotency-Key: ' . $idem;   /* (a mesma resposta mandada duas vezes sai uma só) */
  try { [$st, $j, $raw] = http('POST', $url, $cab, $corpo, $tempo); }
  catch (Throwable $e) { throw new RuntimeException('Não consegui falar com o Zernio. Confira se a resposta apareceu na conversa antes de mandar de novo.'); }
  if ($st === 401) throw new RuntimeException('O Zernio recusou a chave. No Zernio, crie uma chave nova (API Keys) e cole aqui de novo.', 401);
  /* 4.93 (o print: "This API key has read-only permission"): a chave guardada é só de leitura, e responder precisa de uma de leitura e escrita */
  if ($st === 403 && preg_match('/read-?only|read only|permission: ?read|account_read_only/i', $raw)) throw new RuntimeException('A chave do Zernio guardada aqui é só de leitura, por isso a resposta não saiu. No zernio.com, em API Keys, crie uma chave de leitura e escrita (Read & Write) e cole em Insta → Contas.', 403);
  if ($st >= 400) throw new RuntimeException('O Instagram não aceitou a resposta (' . $st . '): ' . mb_substr(msgErro($j, $raw, $st), 0, 220), $st);
  return is_array($j) ? $j : [];
}
/* 4.43: o número da conversa no Zernio fica guardado na conversa (ext), para responder */
function zrGuardaConversa(string $conta, string $contato, string $cid): void {
  if ($contato === '' || $cid === '') return; cvTabelas();
  db()->prepare("UPDATE cv_conversas SET ext = ? WHERE canal = 'ig' AND conta = ? AND contato = ? AND ext <> ?")->execute([$cid, $conta, $contato, $cid]);
}
/* a lista de dentro da resposta (o Zernio põe em "accounts", "data", "messages"...) */
function zrLista(array $j, array $chaves): array {
  if (isset($j[0])) return array_values($j);
  foreach ($chaves as $k) if (isset($j[$k]) && is_array($j[$k])) return array_values($j[$k]);
  return [];
}
/* as contas do Instagram que estão no Zernio */
function zrContasZernio(?string $chave = null): array {
  $o = [];
  foreach (zrLista(zrGet('accounts', ['platform' => 'instagram'], $chave), ['accounts', 'data']) as $a) {
    if (!is_array($a) || strtolower((string)($a['platform'] ?? '')) !== 'instagram') continue;
    $id = (string)($a['_id'] ?? $a['id'] ?? $a['accountId'] ?? ''); if ($id === '') continue;
    $o[] = ['id' => $id, 'usuario' => ltrim((string)($a['username'] ?? ''), '@'), 'nome' => (string)($a['displayName'] ?? $a['name'] ?? ''),
      'foto' => (string)($a['profilePicture'] ?? $a['profilePictureUrl'] ?? $a['avatar'] ?? ''), 'ativa' => !array_key_exists('isActive', $a) || !empty($a['isActive'])];
  }
  return $o;
}
/* o endereço do "Conectar o Instagram" (no primeiro perfil do Zernio, o principal) */
function zrConectarUrl(string $estado): string {
  $P = zrLista(zrGet('profiles'), ['profiles', 'data']); $perfil = (string)($P[0]['_id'] ?? $P[0]['id'] ?? '');
  if ($perfil === '') throw new RuntimeException('O Zernio ainda não tem nenhum perfil. Entre no zernio.com, crie um perfil e tente de novo.');
  $j = zrGet('connect/instagram', ['profileId' => $perfil, 'redirect_url' => zrRetornoUrl($estado)]);
  $u = (string)($j['authUrl'] ?? $j['url'] ?? ''); if (!preg_match('~^https?://~i', $u)) throw new RuntimeException('O Zernio não mandou o endereço para conectar. Tente de novo.');
  return $u;
}
/* a conta do Zernio passa a aparecer no Insta (as conversas chegam por trás, com zrTrazerDepois) */
function zrUsar(string $id): array {
  $achada = null; foreach (zrContasZernio() as $a) if ($a['id'] === $id) $achada = $a;
  if (!$achada) throw new RuntimeException('Esta conta do Instagram não está no seu Zernio.');
  $c = zrCfg(); $ja = []; foreach ($c['contas'] as $x) if ((string)$x['id'] === $id) $ja = $x;
  $conta = ['id' => $id, 'usuario' => $achada['usuario'], 'nome' => $achada['nome'], 'foto' => $achada['foto'], 'conectado_em' => (string)($ja['conectado_em'] ?? '') ?: agora(),
    'sync_em' => (string)($ja['sync_em'] ?? ''), 'sync_ts' => (int)($ja['sync_ts'] ?? 0), 'erro' => ''];
  $c['contas'] = array_values(array_filter($c['contas'], fn($x) => (string)$x['id'] !== $id)); $c['contas'][] = $conta; zrGravar($c);
  return $conta;
}
function zrSair(string $id): void {
  $c = zrCfg(); $antes = count($c['contas']); $c['contas'] = array_values(array_filter($c['contas'], fn($x) => (string)$x['id'] !== $id));
  if (count($c['contas']) === $antes) throw new RuntimeException('Conta não encontrada.'); zrGravar($c);
}
/* as primeiras conversas, depois da resposta (quem tocou não espera); a mesma trava da conferência */
function zrTrazerDepois(string $id): void {
  cvDepois(function () use ($id) {
    $tf = @fopen(pastaDados() . '/insta-sinc.trava', 'c'); if ($tf) @flock($tf, LOCK_EX);
    try { zrSincronizar($id, false, 30); } catch (Throwable $e) { }
    try { zrHistorico($id, 25); } catch (Throwable $e) { }   /* 4.40: e as antigas (continua nas próximas conferências) */
    if ($tf) { @flock($tf, LOCK_UN); @fclose($tf); }
  });
}
/* uma mensagem do Zernio no formato de guardar ($part: o cliente da conversa) */
function zrMsg(array $m, string $part): ?array {
  if (!empty($m['isDeleted'])) return null;
  $dir = strtolower((string)($m['direction'] ?? '')); $quem = (string)($m['senderId'] ?? (is_array($m['sender'] ?? null) ? ($m['sender']['id'] ?? '') : ''));
  $daLoja = $dir !== '' ? $dir === 'outgoing' : ($part !== '' && $quem !== '' && $quem !== $part);
  $tipo = 'texto'; $midia = '';
  foreach ((array)($m['attachments'] ?? []) as $a) {
    if (!is_array($a)) continue; $t = strtolower((string)($a['type'] ?? $a['mimeType'] ?? ''));
    $tipo = preg_match('/image|photo|gif/', $t) ? 'foto' : (preg_match('/video|reel/', $t) ? 'video' : (preg_match('/audio/', $t) ? 'audio' : (preg_match('/sticker/', $t) ? 'figurinha' : (preg_match('/file|document|pdf/', $t) ? 'arquivo' : 'outro'))));
    $midia = (string)($a['url'] ?? (is_array($a['payload'] ?? null) ? ($a['payload']['url'] ?? '') : ''));
    /* 4.93: o story que marcou a loja e o post compartilhado chegam como "share", com a imagem do story ou do post: viram foto (o servidor descobre se é vídeo) */
    if ($tipo === 'outro' && $midia !== '' && !igLinkDePost($midia)) $tipo = 'foto';
    break;
  }
  if ($tipo === 'texto' && is_array($m['storyReply'] ?? null) && preg_match('~^https://~i', (string)($m['storyReply']['storyUrl'] ?? ''))) { $tipo = 'foto'; $midia = (string)$m['storyReply']['storyUrl']; }   /* 4.93: a resposta a um story mostra o story */
  $texto = is_string($m['message'] ?? null) ? $m['message'] : (is_string($m['text'] ?? null) ? $m['text'] : '');
  if ($texto === '' && !empty($m['isStoryMention'])) $texto = 'Marcou a loja no story';
  if ($texto === '' && (!empty($m['isStoryReply']) || !empty($m['storyReply']))) $texto = 'Respondeu ao story';
  $contato = $daLoja ? $part : ($part !== '' ? $part : $quem);
  return ['contato' => $contato, 'm' => ['ext' => (string)($m['id'] ?? $m['_id'] ?? ''), 'de' => $daLoja ? 'loja' : 'cliente', 'texto' => $texto, 'tipo' => $tipo, 'midia' => $midia,
    'ts' => cvTsDe($m['createdAt'] ?? $m['createdTime'] ?? $m['timestamp'] ?? agoraTs())]];
}
/* a conferência: as conversas que mudaram desde a última vez, com as mensagens mais novas de cada uma */
function zrSincronizar(string $id, bool $aovivo = true, int $max = 50, int $porConversa = 30): array {
  $c = zrCfg(); $conta = null; foreach ($c['contas'] as $x) if ((string)$x['id'] === $id) $conta = $x;
  if (!$conta) throw new RuntimeException('Conta do Instagram não encontrada.');
  $desde = (int)($conta['sync_ts'] ?? 0); $maior = $desde; $vistas = 0; $novas = 0; $erro = '';
  try {
    $C = zrLista(zrGet('inbox/conversations', ['accountId' => $id, 'platform' => 'instagram', 'limit' => max(1, min(100, $max))]), ['data', 'conversations']);
    foreach ($C as $cv) {
      if (!is_array($cv)) continue; $cid = (string)($cv['id'] ?? $cv['_id'] ?? ''); if ($cid === '') continue;
      if (isset($cv['accountId']) && (string)$cv['accountId'] !== $id) continue;
      $up = cvTsDe($cv['updatedTime'] ?? $cv['updatedAt'] ?? 0); if ($desde && $up < $desde) continue;
      $maior = max($maior, $up); $vistas++;
      $part = (string)($cv['participantId'] ?? '');
      $info = ['nome' => (string)($cv['participantName'] ?? ''), 'usuario' => ltrim((string)($cv['participantUsername'] ?? ''), '@'),
        'foto' => (string)($cv['participantPicture'] ?? $cv['participantProfilePic'] ?? $cv['participantAvatar'] ?? '')];
      $M = zrLista(zrGet('inbox/conversations/' . rawurlencode($cid) . '/messages', ['accountId' => $id, 'limit' => $porConversa, 'sortOrder' => 'desc']), ['messages', 'data']);
      $M = array_values(array_filter($M, 'is_array'));
      usort($M, fn($a, $b) => cvTsDe($a['createdAt'] ?? 0) <=> cvTsDe($b['createdAt'] ?? 0));   /* (da mais antiga para a mais nova) */
      foreach ($M as $mm) {
        $g = zrMsg($mm, $part); if (!$g || $g['contato'] === '') continue;
        if (cvGuardar('ig', $id, $g['contato'], $g['m'], $info, $aovivo && $desde > 0)) $novas++;
      }
      zrGuardaConversa($id, $part, $cid);   /* 4.43: para responder daqui */
    }
  } catch (Throwable $e) { $erro = $e->getMessage(); }
  $c = zrCfg(); foreach ($c['contas'] as $i => $x) if ((string)$x['id'] === $id) {
    if ($erro === '') { $c['contas'][$i]['sync_ts'] = $maior; $c['contas'][$i]['sync_em'] = agora(); } $c['contas'][$i]['erro'] = $erro; }
  zrGravar($c); cvAvisarDepois();
  if ($erro !== '') throw new RuntimeException($erro);
  return ['conversas' => $vistas, 'novas' => $novas];
}

/* 4.40 (o dono: "puxe as conversas também no Instagram ... que tava no Instagram, que tem no Instagram"): as conversas antigas.
   A conferência de sempre olha só a primeira página da caixa de entrada do Zernio (as conversas mais novas). Aqui o Insta anda página
   por página (da conversa mais nova para a mais antiga) e traz as últimas mensagens de cada uma, sem aviso no celular e sem marcar como
   não lida. Cada vez anda no máximo uns 20 segundos e guarda onde parou (a página e a posição nela); a próxima conferência (a cada
   minuto, com alguém usando o Play Space ou o Insta) continua dali, até o fim da lista ou até 600 conversas. A conversa que já está
   aqui em dia não é pedida de novo. Se o Zernio falhar 30 vezes seguidas (uma meia hora), para (a conferência de sempre continua). */
const ZR_HIST_MAX = 600;
function zrHistorico(string $id, int $segundos = 20): array {
  $conta = null; foreach (zrCfg()['contas'] as $x) if ((string)$x['id'] === $id) $conta = $x;
  if (!$conta) throw new RuntimeException('Conta do Instagram não encontrada.');
  if (!empty($conta['hist_ok'])) return ['ok' => true, 'conversas' => (int)($conta['hist_n'] ?? 0), 'novas' => 0];
  if (function_exists('set_time_limit')) @set_time_limit($segundos + 90);
  $fim = microtime(true) + $segundos; $cursor = (string)($conta['hist_cursor'] ?? ''); $pos = (int)($conta['hist_pos'] ?? 0); $n = (int)($conta['hist_n'] ?? 0);
  $novas = 0; $ok = false; $erro = '';
  $q = db()->prepare("SELECT ultima_em FROM cv_conversas WHERE canal = 'ig' AND conta = ? AND contato = ?");
  try {
    while (microtime(true) < $fim) {
      $p = ['accountId' => $id, 'platform' => 'instagram', 'limit' => 50]; if ($cursor !== '') $p['cursor'] = $cursor;
      $j = zrGet('inbox/conversations', $p); $C = array_values(array_filter(zrLista($j, ['data', 'conversations']), 'is_array'));
      for ($k = $pos; $k < count($C); $k++) {
        if ($n >= ZR_HIST_MAX) { $ok = true; break 2; }
        if (microtime(true) >= $fim) { $pos = $k; break 2; }
        $cv = $C[$k]; $cid = (string)($cv['id'] ?? $cv['_id'] ?? ''); if ($cid === '' || (isset($cv['accountId']) && (string)$cv['accountId'] !== $id)) continue;
        $n++; $part = (string)($cv['participantId'] ?? ''); $up = cvTsDe($cv['updatedTime'] ?? $cv['updatedAt'] ?? 0); zrGuardaConversa($id, $part, $cid);   /* 4.43 */
        if ($part !== '' && $up > 0) { $q->execute([$id, $part]); $u = $q->fetchColumn(); if (is_string($u) && $u !== '' && (int)strtotime($u) >= $up - 120) continue; }   /* (já está em dia) */
        $info = ['nome' => (string)($cv['participantName'] ?? ''), 'usuario' => ltrim((string)($cv['participantUsername'] ?? ''), '@'),
          'foto' => (string)($cv['participantPicture'] ?? $cv['participantProfilePic'] ?? $cv['participantAvatar'] ?? '')];
        $M = array_values(array_filter(zrLista(zrGet('inbox/conversations/' . rawurlencode($cid) . '/messages', ['accountId' => $id, 'limit' => 25, 'sortOrder' => 'desc']), ['messages', 'data']), 'is_array'));
        usort($M, fn($a, $b) => cvTsDe($a['createdAt'] ?? 0) <=> cvTsDe($b['createdAt'] ?? 0));
        foreach ($M as $mm) { $g = zrMsg($mm, $part); if ($g && $g['contato'] !== '' && cvGuardar('ig', $id, $g['contato'], $g['m'], $info, false)) $novas++; }
      }
      $pg = is_array($j['pagination'] ?? null) ? $j['pagination'] : $j; $prox = (string)($pg['nextCursor'] ?? $pg['cursor'] ?? '');
      $mais = array_key_exists('hasMore', $pg) ? !empty($pg['hasMore']) : $prox !== '';
      if (!$C || !$mais || $prox === '' || $prox === $cursor) { $ok = true; break; }
      $cursor = $prox; $pos = 0;
    }
  } catch (Throwable $e) { $erro = $e->getMessage(); }
  $c = zrCfg(); foreach ($c['contas'] as $i => $x) if ((string)$x['id'] === $id) {
    $f = $erro !== '' ? (int)($x['hist_falhas'] ?? 0) + 1 : 0;
    $c['contas'][$i] = ['hist_cursor' => $cursor, 'hist_pos' => $pos, 'hist_n' => $n, 'hist_ok' => $ok || $f >= 30, 'hist_falhas' => $f, 'hist_erro' => $erro, 'hist_em' => agora()] + $x; }
  zrGravar($c);
  return ['ok' => $ok, 'conversas' => $n, 'novas' => $novas, 'erro' => $erro];
}

/* ==========================================================
   4.43: RESPONDER NO INSTAGRAM PELO INSTA. Pedido do dono: "o Instagram eu não tô conseguindo responder por lá, eu tenho que conseguir
   responder". A resposta sai pela conta da loja: pelo Zernio (a caixa de entrada dele manda) ou pela API oficial (me/messages).
   A regra do Instagram: a loja responde à vontade até 24 h depois da última mensagem do cliente; depois disso, até 7 dias, com a marca
   de atendimento humano (HUMAN_AGENT); passou de 7 dias, só pelo app do Instagram. 4.67: o WhatsApp responde daqui também (pela Evolution).
   A resposta fica guardada com "env:" + o número de lá; quando ela volta pela conferência ou pelo webhook, é a mesma (cvGuardar).
   ========================================================== */
const CV_HUMANO = 23 * 3600;   /* (a partir daqui manda com a marca de atendimento humano: um pouco antes das 24 h, por segurança) */
function cvViaIg(string $conta): ?array {
  foreach (zrCfg()['contas'] as $x) if ((string)$x['id'] === $conta) return ['tipo' => 'zr', 'usuario' => (string)$x['usuario'], 'conta' => $x];
  foreach (igCfg()['contas'] as $x) if ((string)$x['id'] === $conta) return ['tipo' => 'ig', 'usuario' => (string)$x['usuario'], 'conta' => $x];
  return null;
}
/* pode responder esta conversa daqui? (a tela mostra a caixa de resposta ou o motivo) */
function cvPodeResponder(array $cv): array {
  if ((string)$cv['canal'] === 'wa') {   /* 4.67: o WhatsApp responde daqui também, pelo número da loja (sem prazo, como no celular) */
    $x = null; foreach (zapCfg()['contas'] as $c) if ((string)$c['id'] === (string)$cv['conta']) $x = $c;
    if (!$x) return ['pode' => false, 'motivo' => 'Este número saiu do Insta. Ligue de novo em Insta → Contas para responder daqui.'];
    if ((string)($x['conectado_em'] ?? '') === '') return ['pode' => false, 'motivo' => 'O WhatsApp de ' . (string)$x['nome'] . ' está desconectado. Ligue de novo em Insta → Contas para responder daqui.'];
    return ['pode' => true, 'conta' => (string)$x['nome'], 'ate' => ''];
  }
  if ((string)$cv['canal'] !== 'ig') return ['pode' => false, 'motivo' => 'Só para ver.'];
  $via = cvViaIg((string)$cv['conta']);
  if (!$via) return ['pode' => false, 'motivo' => 'Esta conta do Instagram saiu do Insta. Ligue de novo em Contas para responder daqui.'];
  if ($cv['cliente_em'] === null) return ['pode' => false, 'motivo' => 'O cliente ainda não escreveu nesta conversa. Pela regra do Instagram, a loja só responde quem mandou mensagem.'];
  $t = (int)strtotime((string)$cv['cliente_em']); $ha = agoraTs() - $t;
  if ($ha > 7 * CV_UM_DIA) return ['pode' => false, 'motivo' => 'Faz mais de 7 dias que o cliente escreveu. Pela regra do Instagram, agora só dá para responder pelo app do Instagram.'];
  return ['pode' => true, 'conta' => $via['usuario'] !== '' ? '@' . $via['usuario'] : '', 'ate' => $ha > CV_HUMANO ? cvQuando($t + 7 * CV_UM_DIA) : ''];
}
/* o número da conversa no Zernio: o guardado ou, se não tem, procurado na caixa de entrada (pelo cliente) */
function zrConversaId(array $cv, bool $procurar = false): string {
  if (!$procurar && (string)$cv['ext'] !== '') return (string)$cv['ext'];
  $id = (string)$cv['conta']; $cursor = '';
  for ($i = 0; $i < 10; $i++) {
    $p = ['accountId' => $id, 'platform' => 'instagram', 'limit' => 100]; if ($cursor !== '') $p['cursor'] = $cursor;
    $j = zrGet('inbox/conversations', $p);
    foreach (zrLista($j, ['data', 'conversations']) as $x) {
      if (!is_array($x) || (string)($x['participantId'] ?? '') !== (string)$cv['contato']) continue;
      $cid = (string)($x['id'] ?? $x['_id'] ?? ''); if ($cid !== '') { zrGuardaConversa($id, (string)$cv['contato'], $cid); return $cid; }
    }
    $pg = is_array($j['pagination'] ?? null) ? $j['pagination'] : $j; $prox = (string)($pg['nextCursor'] ?? $pg['cursor'] ?? '');
    $mais = array_key_exists('hasMore', $pg) ? !empty($pg['hasMore']) : $prox !== '';
    if (!$mais || $prox === '' || $prox === $cursor) break; $cursor = $prox;
  }
  throw new RuntimeException('Não achei esta conversa no Zernio. Responda pelo app do Instagram desta vez.');
}
/* pela API oficial: devolve o número da mensagem */
function igEnviar(array $conta, string $contato, string $texto, bool $humano): string {
  $c = igCfg(); $campos = ['recipient' => json_encode(['id' => $contato]), 'message' => json_encode(['text' => $texto], JSON_UNESCAPED_UNICODE), 'access_token' => (string)$conta['token']];
  if ($humano) { $campos['messaging_type'] = 'MESSAGE_TAG'; $campos['tag'] = 'HUMAN_AGENT'; }
  [$st, $j] = igHttp('POST', igGraph($c) . '/me/messages', $campos, 30);
  if ($st >= 400) throw new RuntimeException('O Instagram não aceitou a resposta. ' . igErro($j, $st));
  return (string)($j['message_id'] ?? '');
}
/* mandar a resposta e guardar na conversa; devolve a mensagem guardada (como a tela mostra) */
function cvEnviar(int $id, string $texto, string $chave = ''): array {
  cvTabelas(); $db = db(); $q = $db->prepare('SELECT * FROM cv_conversas WHERE id = ?'); $q->execute([$id]); $cv = $q->fetch();
  if (!$cv) throw new RuntimeException('Conversa não encontrada.');
  $texto = cvTxt(str_replace("\r\n", "\n", $texto), 4000);
  if ($texto === '') throw new RuntimeException('Escreva a resposta antes de enviar.');
  $r = cvPodeResponder($cv); if (empty($r['pode'])) throw new RuntimeException((string)$r['motivo']);
  if ((string)$cv['canal'] === 'wa') {   /* 4.67 */
    $pega = function (string $onde, array $par) use ($db) { $m = $db->prepare('SELECT id, de, texto, tipo, midia, quando FROM cv_mensagens WHERE ' . $onde . ' ORDER BY id DESC LIMIT 1'); $m->execute($par); $x = $m->fetch();
      return $x ? ['id' => (int)$x['id'], 'de' => (string)$x['de'], 'texto' => (string)$x['texto'], 'tipo' => (string)$x['tipo'], 'midia' => (string)$x['midia'], 'em' => (string)$x['quando']] : null; };
    /* (a mesma mensagem tentada de novo, com a mesma chave, depois de a internet cair na volta: não sai duas vezes) */
    $arqK = preg_match('/^[A-Za-z0-9-]{8,64}$/', $chave) ? pastaDados() . '/zap-env-' . $chave : '';
    if ($arqK !== '' && is_file($arqK) && ($ja = $pega('id = ? AND conversa_id = ?', [(int)@file_get_contents($arqK), $id]))) return $ja;
    $mid = zapEnviar($cv, $texto); $ext = 'env:' . ($mid !== '' ? $mid : ($arqK !== '' ? $chave : bin2hex(random_bytes(12))));
    cvGuardar('wa', (string)$cv['conta'], (string)$cv['contato'], ['ext' => $ext, 'de' => 'loja', 'texto' => $texto, 'tipo' => 'texto', 'ts' => agoraTs()], [], false);
    $db->prepare('UPDATE cv_conversas SET nao_lidas = 0 WHERE id = ?')->execute([$id]); zapAtualiza((string)$cv['conta'], ['ultima' => agora()]);
    $x = $pega('conversa_id = ? AND ext_id IN (?, ?)', [$id, $ext, substr($ext, 4)]);
    if ($x && $arqK !== '') { @file_put_contents($arqK, (string)$x['id']);
      if (aCada('zap_env_limpa', 86400)) foreach (glob(pastaDados() . '/zap-env-*') ?: [] as $f) if (@filemtime($f) < time() - 86400) @unlink($f); }
    return $x ?: ['id' => 0, 'de' => 'loja', 'texto' => $texto, 'tipo' => 'texto', 'midia' => '', 'em' => agora()];
  }
  if (strlen($texto) > 1000) throw new RuntimeException('A resposta ficou grande demais para o Instagram. Divida em duas mensagens.');
  $via = cvViaIg((string)$cv['conta']); $humano = agoraTs() - (int)strtotime((string)$cv['cliente_em']) > CV_HUMANO;
  $chave = preg_match('/^[A-Za-z0-9-]{8,64}$/', $chave) ? $chave : bin2hex(random_bytes(12));
  if ($via['tipo'] === 'zr') {
    $corpo = ['accountId' => (string)$cv['conta'], 'message' => $texto]; if ($humano) $corpo['messageTag'] = 'HUMAN_AGENT';
    $ja = (string)$cv['ext'] !== ''; $cid = zrConversaId($cv);
    try { $j = zrPost('inbox/conversations/' . rawurlencode($cid) . '/messages', $corpo, $chave); }
    catch (RuntimeException $e) { if ($e->getCode() !== 404 || !$ja) throw $e;   /* (o número guardado não vale mais: procura de novo, uma vez) */
      $cid = zrConversaId($cv, true); $j = zrPost('inbox/conversations/' . rawurlencode($cid) . '/messages', $corpo, $chave . '-2'); }
    $d = is_array($j['data'] ?? null) ? $j['data'] : $j; $mid = (string)($d['messageId'] ?? $d['id'] ?? $d['_id'] ?? '');
  } else $mid = igEnviar($via['conta'], (string)$cv['contato'], $texto, $humano);
  $ext = 'env:' . ($mid !== '' ? $mid : $chave);
  cvGuardar('ig', (string)$cv['conta'], (string)$cv['contato'], ['ext' => $ext, 'de' => 'loja', 'texto' => $texto, 'tipo' => 'texto', 'ts' => agoraTs()], [], false);
  $db->prepare('UPDATE cv_conversas SET nao_lidas = 0 WHERE id = ?')->execute([$id]);
  $m = $db->prepare('SELECT id, de, texto, tipo, midia, quando FROM cv_mensagens WHERE conversa_id = ? AND ext_id IN (?, ?) ORDER BY id DESC LIMIT 1'); $m->execute([$id, $ext, substr($ext, 4)]); $x = $m->fetch();
  return $x ? ['id' => (int)$x['id'], 'de' => (string)$x['de'], 'texto' => (string)$x['texto'], 'tipo' => (string)$x['tipo'], 'midia' => (string)$x['midia'], 'em' => (string)$x['quando']]
    : ['id' => 0, 'de' => 'loja', 'texto' => $texto, 'tipo' => 'texto', 'midia' => '', 'em' => agora()];
}

/* ==========================================================
   A conferência de tempos em tempos (o Instagram, para o que o webhook não trouxe): roda depois da resposta de quem estiver usando
   o Play Space ou o Insta, no máximo a cada 3 minutos, e não atrasa ninguém
   ========================================================== */
function cvSincronizarDepois(): void {
  try { $c = cfg('insta', null); $z = cfg('insta_zernio', null); if ((!is_array($c) || empty($c['contas'])) && (!is_array($z) || empty($z['contas']))) return; } catch (Throwable $e) { return; }
  $GLOBALS['CV_AVISOS_MARCADO'] = true;   /* (os avisos saem aqui mesmo, no fim) */
  cvDepois(function () { $tf = @fopen(pastaDados() . '/insta-sinc.trava', 'c'); if ($tf && !@flock($tf, LOCK_EX | LOCK_NB)) return;   /* 3.11 */
    foreach (igCfg()['contas'] as $x) { try { igSincronizar((string)$x['id']); } catch (Throwable $e) { } }
    foreach (zrCfg()['contas'] as $x) { try { zrSincronizar((string)$x['id']); } catch (Throwable $e) { } }   /* 3.65 */
    foreach (zrCfg()['contas'] as $x) if (empty($x['hist_ok'])) { try { zrHistorico((string)$x['id']); } catch (Throwable $e) { } }   /* 4.40: as conversas antigas, um pedaço por vez */
    foreach ($GLOBALS['CV_AVISOS'] as $a) cvAvisar($a); $GLOBALS['CV_AVISOS'] = []; });
}
/* ---------- 3.87: a Agenda (a mesma do CRM da Sophi): compromissos e postagens, guardados aqui para todos os gestores verem a mesma ----------
   Cada item é uma linha (id escolhido pela tela: c... compromisso, p... postagem) com os dados em JSON. "rev" sobe a cada mudança:
   a tela compara com a sua marca para saber se outro aparelho mexeu. Apagar só marca apagado_em (fica guardado). */
const AG_CORES = ['rosa', 'pessego', 'amarelo', 'verde', 'azul', 'menta', 'lavanda'];
const AG_ICONES = ['estrela', 'telefone', 'conversa', 'local', 'casa', 'camera', 'pessoas', 'dinheiro', 'nota', 'livro', 'cafe', 'coracao'];
const AG_REPETIR = ['nao', 'diario', 'uteis', 'semanal', 'mensal'];
const AG_LEMBRETE = ['nao', '0', '15', '60'];
const AG_STATUS = ['ideia', 'roteiro', 'gravado', 'editado', 'agendado', 'postado'];
const AG_TIPOS = ['Reels', 'Carrossel', 'Stories', 'Foto', 'Live', 'Vídeo longo'];
const AG_REDES = ['Instagram', 'TikTok', 'YouTube', 'Facebook'];
const AG_MAX = 5000;
function agTabelas(): void {
  static $ok = false; if ($ok) return; $ok = true;
  db()->exec("CREATE TABLE IF NOT EXISTS ag_itens (id TEXT PRIMARY KEY, tipo TEXT NOT NULL, dados TEXT NOT NULL, rev INTEGER NOT NULL DEFAULT 0, por TEXT NOT NULL DEFAULT '',
    criado_em TEXT NOT NULL, atualizado_em TEXT NOT NULL, apagado_em TEXT)");
}
function agS($v): string { return is_scalar($v) ? (string)$v : ''; }
function agMarca(): int { agTabelas(); return (int)db()->query('SELECT COALESCE(MAX(rev), 0) FROM ag_itens')->fetchColumn(); }
function agDia($v): string { $v = agS($v); return preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $v, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? $v : ''; }
function agHora($v): string { $v = agS($v); return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? $v : ''; }
function agUm($v, array $ok, string $padrao): string { $v = agS($v); return in_array($v, $ok, true) ? $v : $padrao; }
function agLinha($v, int $max): string { return cvTxt((string)preg_replace('/\s+/u', ' ', agS($v)), $max); }
function agDias($v): object {   /* {"2026-12-08": true, ...}: só datas de verdade, no máximo os 400 dias mais novos */
  $o = []; if (is_array($v) || is_object($v)) foreach ((array)$v as $k => $x) { $k = agDia($k); if ($k !== '' && $x) $o[$k] = true; }
  krsort($o); return (object)array_slice($o, 0, 400, true);
}
function agLimpa(array $x, string $tipo): array {   /* o que vem da tela passa por aqui: cada campo só com o que pode ter */
  if ($tipo === 'comp') {
    $dia = agDia($x['dia'] ?? ''); if ($dia === '') throw new RuntimeException('Escolha o dia do compromisso.');
    return ['titulo' => agLinha($x['titulo'] ?? '', 120) ?: 'Compromisso', 'dia' => $dia, 'hora' => agHora($x['hora'] ?? ''),
      'cor' => agUm($x['cor'] ?? '', AG_CORES, 'lavanda'), 'icone' => agUm($x['icone'] ?? '', AG_ICONES, 'estrela'), 'repetir' => agUm($x['repetir'] ?? '', AG_REPETIR, 'nao'),
      'lembrete' => agUm($x['lembrete'] ?? '', AG_LEMBRETE, 'nao'), 'obs' => agLinha($x['obs'] ?? '', 200), 'feitos' => agDias($x['feitos'] ?? []), 'pulados' => agDias($x['pulados'] ?? [])];
  }
  $q = agS($x['quando'] ?? ''); if (!preg_match('/^(\d{4}-\d\d-\d\d)T(\d\d:\d\d)$/', $q, $m) || agDia($m[1]) === '' || agHora($m[2]) === '') $q = '';
  return ['titulo' => agLinha($x['titulo'] ?? '', 120) ?: 'Postagem', 'tipo' => agUm($x['tipo'] ?? '', AG_TIPOS, 'Reels'), 'rede' => agUm($x['rede'] ?? '', AG_REDES, 'Instagram'),
    'quando' => $q, 'status' => agUm($x['status'] ?? '', AG_STATUS, 'ideia'), 'antes' => agUm($x['antes'] ?? '', AG_STATUS, ''),
    'legenda' => cvTxt(agS($x['legenda'] ?? ''), 2200), 'obs' => cvTxt(agS($x['obs'] ?? ''), 500)];
}
function agPublico(array $x): array {
  $d = json_decode((string)$x['dados'], true); if (!is_array($d)) $d = [];
  if ($x['tipo'] === 'comp') { $d['feitos'] = (object)($d['feitos'] ?? []); $d['pulados'] = (object)($d['pulados'] ?? []); }
  return ['id' => (string)$x['id']] + $d;
}
function agLista(): array {
  agTabelas(); $r = ['comps' => [], 'posts' => []];
  foreach (db()->query('SELECT id, tipo, dados FROM ag_itens WHERE apagado_em IS NULL ORDER BY criado_em, id') as $x) $r[$x['tipo'] === 'comp' ? 'comps' : 'posts'][] = agPublico($x);
  return $r;
}
function agAchar(string $id): ?array { agTabelas(); $q = db()->prepare('SELECT * FROM ag_itens WHERE id = ?'); $q->execute([$id]); $x = $q->fetch(); return $x ?: null; }
function agGravar(string $id, string $tipo, array $dados, string $por): array {
  agTabelas(); $db = db(); $j = (string)json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); $agora = agora();
  $db->beginTransaction();
  try {
    $x = agAchar($id);
    if ($x && $x['apagado_em'] !== null) throw new RuntimeException('Este item foi apagado em outro aparelho.');
    if ($x && $x['tipo'] !== $tipo) throw new RuntimeException('Item inválido.');
    if (!$x && (int)$db->query('SELECT COUNT(*) FROM ag_itens WHERE apagado_em IS NULL')->fetchColumn() >= AG_MAX) throw new RuntimeException('A agenda está cheia (5.000 itens). Apague os antigos.');
    $rev = (int)$db->query('SELECT COALESCE(MAX(rev), 0) FROM ag_itens')->fetchColumn() + 1;
    if ($x) $db->prepare('UPDATE ag_itens SET dados = ?, rev = ?, por = ?, atualizado_em = ? WHERE id = ?')->execute([$j, $rev, $por, $agora, $id]);
    else $db->prepare('INSERT INTO ag_itens (id, tipo, dados, rev, por, criado_em, atualizado_em) VALUES (?, ?, ?, ?, ?, ?, ?)')->execute([$id, $tipo, $j, $rev, $por, $agora, $agora]);
    $db->commit();
  } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
  return ['item' => agPublico(['id' => $id, 'tipo' => $tipo, 'dados' => $j]), 'ag' => $rev];
}

/* ==========================================================
   5.04 (o dono: "toda vez que tiver mais de 2 mensagens sem responder, eu quero uma notificação no WhatsApp do gestor ... meu e da
   Duda ... que tem clientes aguardando resposta a X tempo. Isso se o cliente ficar 1 hora sem responder. Aí você lista na notificação
   ... e quando eu clicar ele sobe só eles"): o aviso no WhatsApp dos gestores. Quando mais de N clientes (2) esperam resposta no WhatsApp
   da loja há M minutos ou mais (60), sai uma mensagem pelo WhatsApp da loja para os celulares do gestor, com a lista (nome, número da
   loja, há quanto tempo) e o link que abre só eles. Não repete à toa: de novo só quando entra alguém novo na lista (com 20 min de folga)
   ou depois de "repetir" minutos com eles ainda esperando. Só no horário escolhido. Quem confere: as telas do Play Space (o api.php, de
   3 em 3 min), o Insta aberto e o webhook do WhatsApp (a cada mensagem), no máximo uma vez por minuto.
   ========================================================== */
const ZA_PADRAO = ['ligado' => false, 'numeros' => [], 'mais_de' => 2, 'minutos' => 60, 'repetir' => 60, 'de' => '08:00', 'ate' => '22:00', 'por' => '', 'link' => ''];
const ZA_FOLGA = 1200;   /* entre um aviso e outro, mesmo com gente nova na lista */
function zaCfg(): array { $c = cfg('zap_alerta', null); $c = (is_array($c) ? $c : []) + ZA_PADRAO; if (!is_array($c['numeros'])) $c['numeros'] = []; return $c; }
function zaEstado(): array { $e = cfg('zap_alerta_estado', null); return (is_array($e) ? $e : []) + ['em' => '', 'tentou_em' => '', 'chaves' => [], 'n' => 0, 'para' => 0, 'erro' => '', 'erro_em' => '', 'teste_em' => '']; }
/* o celular digitado: só os números, com o 55 do Brasil na frente ('' = não serve) */
function zaTel(string $t): string {
  $d = (string)preg_replace('/\D/', '', $t); if (strlen($d) >= 12 && substr($d, 0, 2) === '55') return strlen($d) <= 13 ? $d : '';
  return strlen($d) === 10 || strlen($d) === 11 ? '55' . $d : '';
}
function zaFim(string $t): string { $d = (string)preg_replace('/\D/', '', $t); return strlen($d) >= 8 ? substr($d, -8) : ''; }   /* (os 8 últimos: o 9 da frente às vezes falta no WhatsApp) */
function zaDur(int $s): string {
  $m = max(1, (int)round($s / 60)); if ($m < 60) return $m . ' min';
  $h = intdiv($m, 60); $r = $m % 60; if ($h < 24) return $h . ' h' . ($r ? ' ' . $r . ' min' : '');
  $d = intdiv($h, 24); return $d . ($d === 1 ? ' dia' : ' dias');
}
function zaTempo(int $min): string { return $min === 60 ? '1 hora' : ($min % 60 === 0 ? ($min / 60) . ' horas' : zaDur($min * 60)); }
function zaNoHorario(array $c): bool {
  $h = date('H:i', agoraTs()); $de = (string)$c['de']; $ate = (string)$c['ate'];
  if ($de === $ate) return true;
  return $de < $ate ? ($h >= $de && $h < $ate) : ($h >= $de || $h < $ate);   /* (das 20:00 às 02:00 passa da meia-noite) */
}
/* quem espera resposta no WhatsApp da loja há "minutos" ou mais, quem espera há mais tempo primeiro. Ficam de fora as conversas com os
   próprios celulares do aviso (a resposta "ok" do gestor ao aviso) e com os números da loja entre si */
function zaFora(array $c): array {   /* (os 8 últimos números dos celulares do aviso e dos números da loja) */
  $fora = []; foreach ($c['numeros'] as $n) { $f = zaFim((string)$n['tel']); if ($f !== '') $fora[$f] = 1; }
  foreach (zapCfg()['contas'] as $x) { $f = zaFim((string)($x['numero'] ?? '')); if ($f !== '') $fora[$f] = 1; }
  return $fora;
}
function zaEsperando(array $c): array {
  $fora = zaFora($c);
  $limite = cvQuando(agoraTs() - max(1, (int)$c['minutos']) * 60);
  return array_values(array_filter(cvAguardandoAgora('wa'), fn($x) => $x['aguarda'] !== '' && $x['aguarda'] <= $limite && !isset($fora[zaFim((string)$x['tel'])])));
}
function zaLink(array $c, array $n): string {
  $base = rtrim((string)$c['link'] !== '' ? (string)$c['link'] : urlBase(), '/');
  return ((string)($n['abre'] ?? '') === 'duda') ? $base . '/Duda/#zap-espera' : $base . '/insta/?espera=1';
}
function zaTexto(array $c, array $L, array $n, bool $teste): string {
  $tempo = zaTempo((int)$c['minutos']); $agora = agoraTs(); $k = count($L);
  $linhas = [];
  foreach (array_slice($L, 0, 15) as $i => $x) {
    $onde = cvContaNome('wa', (string)$x['conta']);
    $linhas[] = ($i + 1) . '. ' . $x['nome'] . ($onde !== '' ? ' · ' . $onde : '') . ' · há ' . zaDur(max(0, $agora - (int)strtotime((string)$x['aguarda'])));
  }
  if ($k > 15) $linhas[] = '… e mais ' . ($k - 15) . '.';
  $t = $teste ? "🔔 *Teste do aviso do Play Space*\n" . 'Este celular vai receber o aviso quando houver mais de ' . (int)$c['mais_de'] . ' ' . ((int)$c['mais_de'] === 1 ? 'cliente' : 'clientes') . ' esperando resposta no WhatsApp da loja há ' . $tempo . " ou mais.\n\n" : '';
  if ($k) $t .= ($teste ? 'Agora: ' : "⏰ *Clientes esperando resposta*\n") . ($k === 1 ? '1 cliente está' : $k . ' clientes estão') . ' há ' . $tempo . " ou mais sem resposta no WhatsApp da loja:\n\n" . implode("\n", $linhas) . "\n\n👉 Toque para ver só eles:\n" . zaLink($c, $n);
  else $t .= 'Agora ninguém está esperando há ' . $tempo . " ou mais. 👍\n\nO link do aviso abre aqui:\n" . zaLink($c, $n);
  return $t;
}
/* os números da loja que podem mandar para este celular, na ordem: o escolhido, depois os outros ligados (Anália, Morumbi, Casa Tom, SDR...).
   Nunca o próprio celular de quem recebe (a mensagem para si mesmo não apita) */
function zaRemetentes(array $c, string $tel): array {
  $L = array_values(array_filter(zapCfg()['contas'], fn($x) => (string)($x['conectado_em'] ?? '') !== '' && zaFim((string)($x['numero'] ?? '')) !== zaFim($tel)));
  usort($L, fn($a, $b) => ((string)$b['id'] === (string)$c['por']) <=> ((string)$a['id'] === (string)$c['por']) ?: cvOrdemZap((string)$a['nome']) <=> cvOrdemZap((string)$b['nome']) ?: strcmp((string)$a['nome'], (string)$b['nome']));
  return $L;
}
function zaMandar(array $conta, string $tel, string $texto): void {
  $z = zapCfg(); $e = zapEvo($z, $conta);
  [$st, $j, $raw] = http('POST', evoBase($e) . '/message/sendText/' . rawurlencode($e['instancia']), evoCab($e), ['number' => $tel, 'text' => $texto], 40);
  if ($st >= 400 || $st === 0) zapFalha($st, $j, $raw, $conta, 'o aviso');
}
/* manda para todos os celulares do aviso; devolve quantos receberam e os erros, em palavras */
function zaEnviarTodos(array $c, array $L, bool $teste): array {
  $ok = 0; $erros = []; $por = [];
  foreach ($c['numeros'] as $n) {
    $nome = (string)$n['nome'] !== '' ? (string)$n['nome'] : (string)$n['tel']; $R = zaRemetentes($c, (string)$n['tel']);
    if (!$R) { $erros[] = $nome . ': nenhum número da loja está ligado para mandar o aviso.'; continue; }
    /* se o número da loja está desconectado, tenta pelo próximo (até 3); "este número não tem WhatsApp" é do celular: não adianta outro */
    $falha = '';
    foreach (array_slice($R, 0, 3) as $conta) {
      try { zaMandar($conta, (string)$n['tel'], zaTexto($c, $L, $n, $teste)); $ok++; $por[] = (string)$conta['nome']; $falha = ''; break; }
      catch (Throwable $e) { $falha = $e->getMessage(); if (strpos($falha, 'não tem WhatsApp') !== false || strpos($falha, 'apikey') !== false) break; }
    }
    if ($falha !== '') $erros[] = $nome . ': ' . $falha;
  }
  return ['ok' => $ok, 'erros' => $erros, 'por' => array_values(array_unique($por))];
}
/* a conferência: manda o aviso se for a hora (uma de cada vez: a trava num arquivo) */
function zaConferir(): array {
  $c = zaCfg(); if (empty($c['ligado']) || !$c['numeros']) return ['mandou' => false, 'motivo' => 'desligado'];
  if (!zaNoHorario($c)) return ['mandou' => false, 'motivo' => 'fora do horário'];
  $f = @fopen(pastaDados() . '/zap-alerta.trava', 'c'); if (!$f || !flock($f, LOCK_EX | LOCK_NB)) return ['mandou' => false, 'motivo' => 'ocupado'];
  try {
    $L = zaEsperando($c); $e = zaEstado(); $agora = agoraTs();
    if (count($L) <= (int)$c['mais_de']) return ['mandou' => false, 'motivo' => 'poucos', 'esperando' => count($L)];
    $chaves = array_map(fn($x) => $x['id'] . '|' . $x['aguarda'], $L);
    $desde = $e['em'] !== '' ? $agora - (int)strtotime((string)$e['em']) : PHP_INT_MAX;
    $novos = array_diff($chaves, (array)$e['chaves']);
    $rep = (int)$c['repetir'];
    $hora = $e['em'] === '' || ($novos && $desde >= ZA_FOLGA) || ($rep > 0 && $desde >= $rep * 60);
    /* depois de uma falha (o número da loja desconectado), tenta de novo só daqui a 10 min */
    if ($hora && $e['erro'] !== '' && $e['tentou_em'] !== '' && $e['tentou_em'] > $e['em'] && $agora - (int)strtotime((string)$e['tentou_em']) < 600) return ['mandou' => false, 'motivo' => 'esperando para tentar de novo', 'esperando' => count($L)];
    if (!$hora) return ['mandou' => false, 'motivo' => 'já avisado', 'esperando' => count($L)];
    $r = zaEnviarTodos($c, $L, false);
    $e['tentou_em'] = agora(); $e['erro'] = $r['erros'] ? implode(' ', $r['erros']) : ''; $e['erro_em'] = $r['erros'] ? agora() : $e['erro_em'];
    if ($r['ok']) { $e['em'] = agora(); $e['chaves'] = $chaves; $e['n'] = count($L); $e['para'] = $r['ok']; }
    gravarCfg('zap_alerta_estado', $e);
    return ['mandou' => $r['ok'] > 0, 'para' => $r['ok'], 'esperando' => count($L), 'erros' => $r['erros']];
  } finally { flock($f, LOCK_UN); fclose($f); }
}
/* depois da resposta, no máximo uma vez por minuto, e só com o aviso ligado */
function zaDepois(): void {
  $c = cfg('zap_alerta', null); if (!is_array($c) || empty($c['ligado']) || empty($c['numeros'])) return;
  if (!aCada('zap_alerta', 60)) return;
  cvDepois(function () { try { cvTabelas(); zaConferir(); } catch (Throwable $e) { registrarErro('[aviso zap] ' . $e->getMessage()); } });
}
/* o que a tela de Avisos mostra (só o gestor) */
function zaPublico(): array {
  $c = zaCfg(); $e = zaEstado(); $L = [];
  try { $L = zaEsperando($c); } catch (Throwable $x) { }
  return ['ligado' => !empty($c['ligado']), 'numeros' => array_map(fn($n) => ['nome' => (string)$n['nome'], 'tel' => (string)$n['tel'], 'abre' => (string)($n['abre'] ?? 'ps')], $c['numeros']),
    'maisDe' => (int)$c['mais_de'], 'minutos' => (int)$c['minutos'], 'repetir' => (int)$c['repetir'], 'de' => (string)$c['de'], 'ate' => (string)$c['ate'], 'por' => (string)$c['por'],
    'lojas' => zapNumerosLigados(), 'esperandoAgora' => count($L), 'fora' => array_map('strval', array_keys(zaFora($c))), 'noHorario' => zaNoHorario($c),
    'ultimo' => ['em' => (string)$e['em'], 'n' => (int)$e['n'], 'para' => (int)$e['para'], 'erro' => (string)$e['erro'], 'erroEm' => (string)$e['erro_em'], 'testeEm' => (string)$e['teste_em']]];
}
function zaGravar(array $in): array {
  $c = zaCfg();
  $hm = fn($v, $p) => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)$v) ? (string)$v : $p;
  $N = [];
  foreach (array_slice(is_array($in['numeros'] ?? null) ? $in['numeros'] : [], 0, 6) as $n) {
    if (!is_array($n)) continue; $nome = cvTxt((string)($n['nome'] ?? ''), 30); $bruto = trim((string)($n['tel'] ?? ''));
    if ($nome === '' && $bruto === '') continue;
    $tel = zaTel($bruto); if ($tel === '') throw new RuntimeException('Confira o celular' . ($nome !== '' ? ' de ' . $nome : '') . ': o DDD e o número, como (11) 9 8765-4321.');
    foreach ($N as $x) if (zaFim($x['tel']) === zaFim($tel)) throw new RuntimeException('O celular ' . $bruto . ' está duas vezes.');
    $N[] = ['nome' => $nome, 'tel' => $tel, 'abre' => (string)($n['abre'] ?? '') === 'duda' ? 'duda' : 'ps'];
  }
  $ligado = !empty($in['ligado']);
  if ($ligado && !$N) throw new RuntimeException('Ponha pelo menos um celular para receber o aviso.');
  $por = (string)($in['por'] ?? ''); if ($por !== '') { $ok = false; foreach (zapCfg()['contas'] as $x) if ((string)$x['id'] === $por) $ok = true; if (!$ok) $por = ''; }
  $c = ['ligado' => $ligado, 'numeros' => $N, 'mais_de' => max(0, min(50, (int)($in['maisDe'] ?? 2))), 'minutos' => max(10, min(720, (int)($in['minutos'] ?? 60))),
    'repetir' => (int)($in['repetir'] ?? 60) <= 0 ? 0 : max(15, min(720, (int)$in['repetir'])), 'de' => $hm($in['de'] ?? '', '08:00'), 'ate' => $hm($in['ate'] ?? '', '22:00'), 'por' => $por,
    'link' => urlBase()];   /* (o endereço de quem salvou: o mesmo que abre no celular) */
  gravarCfg('zap_alerta', $c);
  return zaPublico();
}
/* "Mandar um teste": a lista de agora (ou o aviso de que ninguém espera) para todos os celulares, fora do horário também */
function zaTeste(): array {
  $c = zaCfg(); if (!$c['numeros']) throw new RuntimeException('Ponha um celular e toque em Salvar antes do teste.');
  $r = zaEnviarTodos($c, zaEsperando($c), true);
  $e = zaEstado(); $e['teste_em'] = agora(); gravarCfg('zap_alerta_estado', $e);
  if (!$r['ok']) throw new RuntimeException($r['erros'] ? implode(' ', $r['erros']) : 'O teste não saiu.');
  return ['para' => $r['ok'], 'erros' => $r['erros'], 'por' => $r['por'], 'aviso' => zaPublico()];
}

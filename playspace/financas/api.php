<?php
/* =====================================================================
   Play Space Finanças — a API (POST JSON com "acao"; a resposta é JSON)
   Pedido do dono: um /financas com login próprio (como no Notas), com o que é crítico e delicado do negócio: o faturamento, as crianças
   de cada unidade, os cancelamentos (com o nome da atendente), os descontos e os pacotes vendidos.
   - Os números saem do próprio banco do Play Space (o mesmo arquivo SQLite), só lendo: nada aqui muda uma venda, um pagamento ou um cadastro.
   - O login é só das Finanças (tabela fin_usuarios): a equipe do Play Space não entra aqui. Quem cria o primeiro acesso (a conta principal)
     prova que é o dono com o usuário de gestor do Play Space, uma vez; depois a conta principal cria e tira o acesso dos outros.
   ===================================================================== */
declare(strict_types=1);
require __DIR__ . '/../api/lib.php';
require __DIR__ . '/resumo.php';   // 1.54: os números, o PDF e o e-mail do resumo
require __DIR__ . '/gestao.php';   // 2.0: os lançamentos do financeiro (receitas, despesas, recebimentos), o relatório e o PDF dele
require __DIR__ . '/gestao2.php';   /* 2.1: fornecedores, contas a pagar, o painel financeiro e as planilhas */
require __DIR__ . '/caixa.php';   /* 2.2: o controle de caixa (o caixa do dia conferido com a Rede) */
require __DIR__ . '/festas.php';   /* 2.3: as festas, com o lucro real de cada uma */
require __DIR__ . '/pdfbonito.php';   /* 2.6: a moldura dos relatórios bonitos (a logo, o ursinho, os gráficos) */
require __DIR__ . '/freelas.php';   /* 2.6: os freelancers */
require __DIR__ . '/relatorios.php';   /* 2.6: os relatórios do caixa e das festas */
require __DIR__ . '/comissoes.php';   /* 2.8: as comissões das vendedoras */
require __DIR__ . '/clientes.php';   /* 3.0: o relatório por cliente */
require __DIR__ . '/comprovantes.php';   /* 3.0: o comprovante das despesas */
require __DIR__ . '/adiant.php';   /* 4.3: o adiantamento por unidade */
require __DIR__ . '/duda.php';   /* Play Space 4.03: o Relatório Duda (o app da dona, a pasta Duda) */
require __DIR__ . '/contasmes.php';   /* Play Space 4.04: gerar as contas do mês (nas Contas a pagar) */
require __DIR__ . '/fluxo.php';   /* Play Space 4.98: o Fluxo de caixa das festas, dos convites e dos eventos */
set_exception_handler(function (Throwable $e) { registrarErro('[financas] ' . $e->getMessage() . ' @' . basename($e->getFile()) . ':' . $e->getLine()); falha('Algo deu errado. Tente de novo em instantes.', 500); });
const FIN_VERSAO = '5.5';

$in = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
  $bruto = file_get_contents('php://input') ?: '';
  /* 2.4: o PDF da Rede (anexado no Controle de caixa) pode passar disso: até 12 MB, só para ele */
  if (strlen($bruto) > (preg_match('/^\{\s*"acao"\s*:\s*"(cx_pdf|cp_anexar|duda_zap_enviar)"/', $bruto) ? 12 * 1024 * 1024 : 200000)) falha('Envio grande demais.', 413);   /* 3.0: e o comprovante da despesa */
  $in = json_decode($bruto, true); if (!is_array($in)) $in = [];
} else falha('Use a tela das Finanças.', 405);
$acao = (string)($in['acao'] ?? '');
// a tela manda o cabeçalho X-Fin: um formulário de outro site não consegue (proteção contra CSRF)
if (($_SERVER['HTTP_X_FIN'] ?? '') !== '1') falha('Pedido sem o cabeçalho do app.', 403);

// a sessão das Finanças é outra (outro nome, só na pasta /financas): entrar no Play Space não entra aqui, e vice-versa
function finSessao(): void {
  $dir = pastaDados() . '/sessoes';
  if (!is_dir($dir)) @mkdir($dir, 0700, true);
  if (is_dir($dir) && is_writable($dir)) session_save_path($dir);
  ini_set('session.gc_maxlifetime', '43200'); ini_set('session.use_strict_mode', '1'); ini_set('session.use_only_cookies', '1');
  $caminho = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/financas/api.php'), '/') . '/';
  session_name('PSFINANCAS');
  session_set_cookie_params(['lifetime' => 43200, 'path' => $caminho, 'secure' => https(), 'httponly' => true, 'samesite' => 'Strict']);
  session_start();
}
finSessao();
$db = db();
$db->exec("CREATE TABLE IF NOT EXISTS fin_usuarios (id INTEGER PRIMARY KEY, nome TEXT NOT NULL, login TEXT NOT NULL UNIQUE COLLATE NOCASE, senha TEXT NOT NULL, criado_em TEXT NOT NULL, ultimo_login TEXT)");
$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');

// "José", "jose" e " JOSÉ " são o mesmo login
/* 2.02: o login das Finanças pode ter espaço ("julia alves"; antes o espaço virava ponto, "julia.alves"). As regras são as da Play Space
   (loginDe, no lib.php). Quem já tem o login com ponto entra também digitando com espaço */
function finLogin($v): string { return loginDe($v); }
function finAchar(string $l): ?array {
  foreach (array_unique([$l, str_replace(' ', '.', $l)]) as $x) { $q = db()->prepare('SELECT * FROM fin_usuarios WHERE login = ?'); $q->execute([$x]); $u = $q->fetch(); if ($u) return $u; }
  return null;
}
function finNome($v): string { return mb_substr(trim((string)preg_replace('/\s+/u', ' ', (string)$v)), 0, 80); }
function finPrincipal(): ?array { return db()->query('SELECT * FROM fin_usuarios ORDER BY id LIMIT 1')->fetch() ?: null; }
function finEu(): ?array { $id = (int)($_SESSION['fin_uid'] ?? 0); if (!$id) return null; $q = db()->prepare('SELECT * FROM fin_usuarios WHERE id = ?'); $q->execute([$id]); $u = $q->fetch() ?: null;
  if ($u && (int)($u['sessao'] ?? 0) !== (int)($_SESSION['fin_sv'] ?? 0)) return null;   /* 2.60: a senha foi trocada depois que esta sessão entrou */
  return $u; }
function finSessaoMarca(int $id): void { $q = db()->prepare('SELECT sessao FROM fin_usuarios WHERE id = ?'); $q->execute([$id]); $_SESSION['fin_sv'] = (int)$q->fetchColumn(); }
function finSessaoNova(int $id): void { db()->prepare('UPDATE fin_usuarios SET sessao = sessao + 1 WHERE id = ?')->execute([$id]); if ((int)($_SESSION['fin_uid'] ?? 0) === $id) finSessaoMarca($id); }   /* 2.60: trocar a senha tira dos outros computadores */
function finOut(array $u): array { $p = finPrincipal(); return ['id' => (int)$u['id'], 'nome' => (string)$u['nome'], 'login' => (string)$u['login'], 'principal' => $p && (int)$p['id'] === (int)$u['id'], 'ultimoLogin' => $u['ultimo_login']]; }
// 8 tentativas erradas em 15 minutos (de qualquer login, deste aparelho) bloqueiam um pouco
function finBloqueado(string $ip): void {
  $q = db()->prepare("SELECT COUNT(*) FROM tentativas WHERE login = 'financas' AND ip = ? AND quando > ?"); $q->execute([$ip, time() - 900]);
  if ((int)$q->fetchColumn() >= 8) falha('Muitas tentativas erradas. Espere 15 minutos e tente de novo.', 429);
}
function finErrou(string $ip): void { db()->prepare("INSERT INTO tentativas (login, ip, quando) VALUES ('financas', ?, ?)")->execute([$ip, time()]); usleep(400000); }
// o dono prova quem é com o usuário de gestor do Play Space (para criar o primeiro acesso e para a senha esquecida)
function finGestorConfere(array $in, string $ip): array {
  $l = trim((string)($in['gestor_login'] ?? '')); $s = (string)($in['gestor_senha'] ?? '');
  if ($l === '' || $s === '') falha('Digite o usuário e a senha de gestor do Play Space.');
  $lm = mb_strtolower($l); $q = db()->prepare('SELECT COUNT(*) FROM tentativas WHERE login = ? AND quando > ?'); $q->execute([$lm, time() - 900]);   // (a mesma trava do login do Play Space)
  if ((int)$q->fetchColumn() >= 8) falha('Muitas tentativas com esse usuário. Espere 15 minutos e tente de novo.', 429);
  $q = db()->prepare("SELECT * FROM usuarios WHERE login IN (?, ?, ?) AND ativo = 1 ORDER BY (login = ?) DESC LIMIT 1"); $q->execute([$l, $lm, loginDe($l), $l]); $g = $q->fetch();   /* 2.02: "Camila" e "julia  alves" também */
  if (!$g || !password_verify($s, (string)$g['senha'])) { db()->prepare('INSERT INTO tentativas (login, ip, quando) VALUES (?, ?, ?)')->execute([$lm, $ip, time()]); finErrou($ip); falha('Usuário ou senha do Play Space incorretos.', 401); }
  if ((string)$g['papel'] !== 'gestor') { finErrou($ip); falha('Só um usuário de gestor do Play Space pode fazer isso.', 403); }
  return $g;
}
function finEntrou(array $u): void {
  session_regenerate_id(true); $_SESSION['fin_uid'] = (int)$u['id']; finSessaoMarca((int)$u['id']);
  db()->prepare('UPDATE fin_usuarios SET ultimo_login = ? WHERE id = ?')->execute([agora(), (int)$u['id']]);
  db()->prepare("DELETE FROM tentativas WHERE login = 'financas' AND ip = ?")->execute([(string)($_SERVER['REMOTE_ADDR'] ?? '')]);
}

/* ---------- sem login ---------- */
if ($acao === 'estado') {
  $eu = finEu();
  $psv = json_decode((string)@file_get_contents(__DIR__ . '/../versao.json'), true);   /* 2.5: a versão instalada, para a página velha se renovar */
  responder(['versao' => FIN_VERSAO, 'ps' => is_array($psv) ? (string)($psv['versao'] ?? '') : '', 'temConta' => (bool)finPrincipal(), 'usuario' => $eu ? finOut($eu) : null, 'unidades' => $eu ? unidades() : []]);
}
if ($acao === 'criar_conta') {
  finBloqueado($ip);
  if (finPrincipal()) falha('O acesso às Finanças já foi criado. Entre com o seu login e a senha.', 409);
  $gDono = finGestorConfere($in, $ip);
  $nome = finNome($in['nome'] ?? ''); if ($nome === '') falha('Escreva o seu nome.');
  $login = finLogin($in['login'] ?? '') ?: finLogin(explode(' ', $nome)[0] ?? ''); if (strlen($login) < 3) falha('O login precisa ter pelo menos 3 letras (ex.: jose).');
  $senha = (string)($in['senha'] ?? ''); if (strlen($senha) < 6) falha('A senha precisa ter pelo menos 6 caracteres.');
  $db->prepare('INSERT INTO fin_usuarios (nome, login, senha, criado_em) VALUES (?, ?, ?, ?)')->execute([$nome, $login, password_hash($senha, PASSWORD_DEFAULT), agora()]);
  $db->prepare("INSERT OR REPLACE INTO config (chave, valor) VALUES ('fin_dono', ?)")->execute([(string)(int)$gDono['id']]);   // 1.49: o gestor que criou: só ele recupera a senha
  $q = $db->prepare('SELECT * FROM fin_usuarios WHERE login = ?'); $q->execute([$login]); $u = $q->fetch();
  finEntrou($u); responder(['usuario' => finOut($u)]);
}
if ($acao === 'entrar') {
  finBloqueado($ip);
  if (!finPrincipal()) falha('O acesso às Finanças ainda não foi criado.', 404);
  $login = finLogin($in['login'] ?? ''); if ($login === '') falha('Digite o seu login.');
  $u = finAchar($login);   /* 2.02: com espaço (ou o login antigo, com ponto) */
  if (!$u || !password_verify((string)($in['senha'] ?? ''), (string)$u['senha'])) { finErrou($ip); falha('Login ou senha incorretos.', 401); }
  finEntrou($u); responder(['usuario' => finOut($u)]);
}
if ($acao === 'redefinir') { // esqueceu a senha: o dono prova quem é com o usuário de gestor do Play Space e escolhe a senha nova
  finBloqueado($ip); $p = finPrincipal(); if (!$p) falha('O acesso às Finanças ainda não foi criado.', 404);
  $g = finGestorConfere($in, $ip);
  // 1.49 (auditoria): só o mesmo usuário de gestor que criou o acesso às Finanças troca a senha por aqui (outro gestor, como a gestora da
  // loja, não entra nas Finanças trocando a senha do dono)
  $qd = $db->query("SELECT valor FROM config WHERE chave = 'fin_dono'"); $dono = (int)$qd->fetchColumn(); $qd->closeCursor();
  if ($dono && $dono !== (int)$g['id']) { finErrou($ip); falha('Só o usuário de gestor que criou o acesso às Finanças troca a senha por aqui.', 403); }
  if (!$dono) $db->prepare("INSERT OR REPLACE INTO config (chave, valor) VALUES ('fin_dono', ?)")->execute([(string)(int)$g['id']]);
  $senha = (string)($in['senha'] ?? ''); if (strlen($senha) < 6) falha('A senha nova precisa ter pelo menos 6 caracteres.');
  $alvo = $p; $lg = finLogin($in['login'] ?? '');
  if ($lg !== '') { $alvo = finAchar($lg); if (!$alvo) falha('Não existe acesso com esse login.', 404); }
  $db->prepare('UPDATE fin_usuarios SET senha = ? WHERE id = ?')->execute([password_hash($senha, PASSWORD_DEFAULT), (int)$alvo['id']]); finSessaoNova((int)$alvo['id']);
  finEntrou($alvo); responder(['usuario' => finOut($alvo)]);
}
if ($acao === 'sair') { $_SESSION = []; session_destroy(); responder(); }

/* Play Space 4.08 (o dono: "só o gestor pode ter acesso a esse aplicativo. No caso, a Duda e o José. São os 2 usuários liberados"): o app
   da Duda entra com o login de gestor do Play Space que tem a chave "Abre o app da Duda" (na Equipe). O login das Finanças não abre mais o
   app da Duda, e o login da Duda não abre as Finanças. A cada pedido confere de novo: continua gestor, com a chave, ativo e com a mesma senha */
function dudaEu(): ?array {
  $id = (int)($_SESSION['duda_uid'] ?? 0); if (!$id) return null;
  $q = db()->prepare('SELECT id, nome, login, papel, sessao, duda FROM usuarios WHERE id = ? AND ativo = 1'); $q->execute([$id]); $u = $q->fetch() ?: null;
  if (!$u || (string)$u['papel'] !== 'gestor' || (int)$u['duda'] !== 1 || (int)$u['sessao'] !== (int)($_SESSION['duda_sv'] ?? -1)) return null;
  return ['id' => (int)$u['id'], 'nome' => (string)$u['nome'], 'login' => (string)$u['login']];
}
if ($acao === 'duda_estado') { $psv = json_decode((string)@file_get_contents(__DIR__ . '/../versao.json'), true); responder(['usuario' => dudaEu(), 'ps' => is_array($psv) ? (string)($psv['versao'] ?? '') : '']); }
if ($acao === 'duda_entrar') {
  finBloqueado($ip);
  $l = mb_strtolower(trim((string)($in['login'] ?? ''))); if ($l === '') falha('Digite o seu login.');
  $q = $db->prepare('SELECT * FROM usuarios WHERE login IN (?, ?) AND ativo = 1 ORDER BY (login = ?) DESC LIMIT 1'); $q->execute([$l, loginDe($l), $l]); $u = $q->fetch() ?: null;
  if (!$u || !password_verify((string)($in['senha'] ?? ''), (string)$u['senha'])) { finErrou($ip); falha('Login ou senha incorretos.', 401); }
  if ((string)$u['papel'] !== 'gestor' || (int)($u['duda'] ?? 0) !== 1) falha('Este login ainda não abre o app da Duda. No Play Space, em Ajustes → Equipe, abra esta pessoa: o papel tem de ser Gestor e a chave "Abre o app da Duda" ligada (2 pessoas no máximo).', 403);
  session_regenerate_id(true); $_SESSION['duda_uid'] = (int)$u['id']; $_SESSION['duda_sv'] = (int)$u['sessao'];
  responder(['usuario' => dudaEu()]);
}
if ($acao === 'duda_sair') { unset($_SESSION['duda_uid'], $_SESSION['duda_sv']); responder(); }
/* 4.15 (o dono: "atualizar o da Duda pelo da Duda"): o bilhete para o atualizar.php (a sessão da Duda não chega lá). Uso único, 2 minutos */
if ($acao === 'duda_atualizar') {
  $de = dudaEu(); if (!$de) { unset($_SESSION['duda_uid'], $_SESSION['duda_sv']); falha('Entre de novo para continuar.', 401); }
  $b = bin2hex(random_bytes(24)); $f = pastaDados() . '/atualizar-bilhete.json';
  if (@file_put_contents($f, json_encode(['h' => hash('sha256', $b), 'id' => (int)$de['id'], 'ate' => time() + 120]), LOCK_EX) === false) falha('Não deu para preparar a atualização agora. Tente de novo.', 500);
  @chmod($f, 0600); responder(['bilhete' => $b]);
}
/* 4.29 (o dono: "puxa o módulo Insta para dentro desse sistema"): o bilhete para o Insta abrir dentro do app da Duda (a sessão da Duda é a
   das Finanças e não chega na pasta /api). Só a Duda logada pede; vale 2 minutos e uma vez só */
if ($acao === 'duda_insta') {
  $de = dudaEu(); if (!$de) { unset($_SESSION['duda_uid'], $_SESSION['duda_sv']); falha('Entre de novo para continuar.', 401); }
  $b = bin2hex(random_bytes(24)); $f = pastaDados() . '/insta-bilhete.json';
  if (@file_put_contents($f, json_encode(['h' => hash('sha256', $b), 'id' => (int)$de['id'], 'ate' => time() + 120]), LOCK_EX) === false) falha('Não deu para abrir o Instagram agora. Tente de novo.', 500);
  @chmod($f, 0600); responder(['bilhete' => $b]);
}
/* 4.37 (o dono: "no site da Duda, eu preciso que você também coloque a opção de cupom mágico. Tanto a varinha, tanto cupom mágico"): quem
   abre o app da Duda (gestor com a chave) cria, vê e cancela o cupom mágico por lá. É o mesmo cupom do sistema (vale na recepção) */
if (in_array($acao, ['duda_cmag_lista', 'duda_cmag_criar', 'duda_cmag_cancelar'], true)) {
  $de = dudaEu(); if (!$de) { unset($_SESSION['duda_uid'], $_SESSION['duda_sv']); falha('Entre de novo para continuar.', 401); }
  $q = $db->prepare('SELECT * FROM usuarios WHERE id = ?'); $q->execute([(int)$de['id']]); $du = $q->fetch(); if (!$du) falha('Entre de novo para continuar.', 401);
  if ($acao === 'duda_cmag_lista') responder(['cupons' => cmagListaCompras()]);   /* 4.70: com o que a família comprou depois do cupom */
  if ($acao === 'duda_cmag_criar') responder(['cupom' => cmagCriar($in, $du)]);
  responder(['cupom' => cmagCancelar((int)($in['id'] ?? 0), $du)]);
}
/* 4.41 (o dono: "Coloca no app da Duda opção dela criar pacote e também ver os pacotes que estão criados ... coloca um ícone pacote"): a
   Duda (gestor com a chave) vê a tabela de pacotes de horas do Play Space e cria pacote novo. É a mesma tabela do sistema (Ajustes →
   Pacotes): o pacote novo já aparece no atendimento das meninas. Mudar ou apagar um pacote continua no Play Space. */
/* 4.42 (o dono: "no da Duda, eu quero visualizar, tipo, um número verde ... embaixo de cada unidade. Quantas crianças que eu tenho no Anália
   e quantas crianças que eu tenho no Morumbi"): as crianças no espaço agora em cada lugar (o Play e a Casa Tom do lugar juntos, pela unidade
   em que a criança entrou) e quantas passaram hoje, uma vez cada (quem saiu hoje e quem está lá). Sem as crianças de exemplo */
if ($acao === 'duda_criancas') {
  if (!dudaEu()) { unset($_SESSION['duda_uid'], $_SESSION['duda_sv']); falha('Entre de novo para continuar.', 401); }
  $db = db(); $d0 = substr(agora(), 0, 10) . ' 00:00:00'; $lug = []; $L = [];
  foreach ($db->query('SELECT id, nome, ativo FROM unidades ORDER BY ativo DESC, id')->fetchAll() as $u) {
    $l = uniLocal((string)$u['nome']); if ($l === '') continue; $lug[(int)$u['id']] = $l; if (empty($u['ativo'])) continue;
    $ct = uniEhCasaTom((string)$u['nome']); $nm = $ct ? trim((string)preg_replace('/^\s*CASA\s*TO[MN]\b/iu', '', (string)$u['nome'])) : (string)$u['nome'];
    $nm = mb_convert_case(mb_strtolower(trim($nm), 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    if (!isset($L[$l])) $L[$l] = ['l' => $l, 'nome' => $nm, 'agora' => 0, 'festa' => 0, 'hoje' => 0, 'ct' => $ct]; elseif ($L[$l]['ct'] && !$ct) { $L[$l]['nome'] = $nm; $L[$l]['ct'] = false; } }
  $so1 = count($L) === 1 ? array_key_first($L) : null; $sem = 0; $hoje = [];
  $onde = function ($u) use ($lug, $L, $so1) { $l = $lug[(int)$u] ?? null; return $l !== null && isset($L[$l]) ? $l : $so1; };
  foreach ($db->query("SELECT id, COALESCE(unidade_id, 0) u, COALESCE(festa_id, 0) f FROM criancas WHERE ativo = 1 AND entrou IS NOT NULL AND entrou >= '$d0'")->fetchAll() as $c) {
    if (ehExemplo((int)$c['id'])) continue; $l = $onde($c['u']); if ($l === null) { $sem++; continue; }
    $L[$l]['agora']++; if ((int)$c['f'] > 0) $L[$l]['festa']++; $hoje[$l][(int)$c['id']] = 1; }
  $q = $db->prepare('SELECT crianca_id c, COALESCE(unidade_id, 0) u FROM visitas WHERE saiu >= ?'); $q->execute([$d0]);
  foreach ($q->fetchAll() as $v) { if (ehExemplo((int)$v['c'])) continue; $l = $onde($v['u']); if ($l !== null) $hoje[$l][(int)$v['c']] = 1; }
  foreach ($hoje as $l => $ids) $L[$l]['hoje'] = count($ids);
  $L = array_values(array_map(function ($x) { unset($x['ct']); return $x; }, $L)); usort($L, fn($a, $b) => [$a['l'] !== 'MORUMBI', $a['nome']] <=> [$b['l'] !== 'MORUMBI', $b['nome']]);
  responder(['agora' => agora(), 'lugares' => $L, 'sem' => $sem]);
}
if (in_array($acao, ['duda_pacotes', 'duda_pacote_criar'], true)) {
  $de = dudaEu(); if (!$de) { unset($_SESSION['duda_uid'], $_SESSION['duda_sv']); falha('Entre de novo para continuar.', 401); }
  $pub = fn(array $P) => array_map(fn($p) => ['h' => (int)$p['h'], 'v' => (float)$p['v'], 'tipo' => tipoPacote($p), 'nome' => (string)($p['nome'] ?? ''), 'com' => (string)($p['com'] ?? ''), 'parc' => (int)($p['parc'] ?? 1)], array_values((array)$P));
  if ($acao === 'duda_pacotes') responder(['pacotes' => $pub(regraDoBanco()['pacotes'] ?? [])]);
  $h = (int)($in['h'] ?? 0); $v = round((float)($in['v'] ?? 0), 2);
  if ($h < 1 || $h > 500) falha('Quantas horas tem o pacote? De 1 a 500.');
  if ($v <= 0 || $v > 100000) falha('Qual é o valor do pacote?');
  $tipo = ($in['tipo'] ?? '') === 'produto' ? 'produto' : 'seco';
  $nome = mb_substr(maiusculo(trim(preg_replace('/\s+/u', ' ', (string)($in['nome'] ?? '')))), 0, 40); $com = $tipo === 'produto' ? mb_substr(maiusculo(trim((string)($in['com'] ?? ''))), 0, 60) : '';
  $parc = (int)($in['parc'] ?? 1); if (!in_array($parc, [1, 2, 3, 4, 5, 6, 8, 10, 12], true)) $parc = 1;
  $x = ['h' => $h, 'v' => $v, 'tipo' => $tipo]; if ($nome !== '') $x['nome'] = $nome; if ($com !== '') $x['com'] = $com; if ($parc > 1) $x['parc'] = $parc;
  $g = cfg('regra', null); $g = is_array($g) ? $g : []; $P = array_values(array_filter((array)($g['pacotes'] ?? []), 'is_array'));
  if ($P == PACOTES_DE_EXEMPLO) $P = [];
  foreach ($P as $p) if (chavePacote($p) === chavePacote($x)) falha('Já existe um pacote igual a este: mesmo tempo, valor, tipo e nome.');
  $P[] = $x; usort($P, fn($a, $b) => strcmp(chavePacote($a), chavePacote($b)));
  $g['pacotes'] = $P; unset($g['festa'], $g['vendedoras'], $g['vend_uni']); gravarCfg('regra', $g);
  $txt = 'Pacote ' . ($tipo === 'produto' ? 'com produto' : 'só as horas') . ' de ' . $h . ' h por ' . dinheiro($v) . ($nome !== '' ? ' (' . $nome . ')' : '');
  try { registrar('alt', null, 'Pacotes', 'Pacote novo pelo app da Duda: ' . $txt . ' · por ' . primeiroNome((string)$de['nome']), null, null); } catch (Throwable $e) { }
  responder(['pacotes' => $pub($P), 'novo' => $pub([$x])[0]]);
}
/* 4.88 (o dono: "no painel da Duda, ao lado do cupom mágico, pode colocar gerar convite, que lá ela tem a opção de mandar o convite do
   evento do K-pop, que é o que tem no sistema da Play"): as festas com convite do Play Space (Ajustes → Convites das festas), as que ainda
   vão acontecer ou estão sem data, para a Duda desenhar o convite e mandar ao cliente. Só lê: a venda continua na recepção (botão Convite) */
if ($acao === 'duda_convites') {
  if (!dudaEu()) { unset($_SESSION['duda_uid'], $_SESSION['duda_sv']); falha('Entre de novo para continuar.', 401); }
  responder(['convites' => convitesAbertos()]);
}
/* 4.88 (o dono: "tem que estar fácil para ela enviar esse convite e já carregar esse convite no WhatsApp do cliente, seja baixado, app baixado
   ou navegador"): com o telefone do cliente, o convite sai direto pelo WhatsApp da loja (o número conectado no Insta), com a
   imagem e a mensagem: não depende do WhatsApp do aparelho da Duda. A conversa aparece no WhatsApp do Insta, como as outras */
if (in_array($acao, ['duda_zap_numeros', 'duda_zap_enviar'], true)) {
  if (!dudaEu()) { unset($_SESSION['duda_uid'], $_SESSION['duda_sv']); falha('Entre de novo para continuar.', 401); }
  require_once __DIR__ . '/../api/conversas-lib.php'; cvTabelas(); session_write_close();
  if ($acao === 'duda_zap_numeros') responder(['numeros' => zapNumerosLigados()]);
  try { $r = cvEnviarImagem(0, (string)($in['conta'] ?? ''), (string)($in['tel'] ?? ''), (string)($in['imagem'] ?? ''), (string)($in['legenda'] ?? ''), (string)($in['arquivo'] ?? ''), (string)($in['chave'] ?? '')); }
  catch (RuntimeException $e) { falha($e->getMessage()); }
  responder(['conta' => $r['conta'], 'conversa' => $r['conversa']]);
}
if (in_array($acao, ['duda_eventos', 'duda_ev_desp', 'duda_ev_desp_tirar'], true)) {   /* 4.69: os eventos faturados e as despesas de cada evento */
  $de = dudaEu(); if (!$de) { unset($_SESSION['duda_uid'], $_SESSION['duda_sv']); falha('Entre de novo para continuar.', 401); }
  if ($acao === 'duda_eventos') responder(dudaEventos($in));
  if ($acao === 'duda_ev_desp') responder(dudaEvDespLancar($in, $de));
  responder(dudaEvDespTirar($in, $de));
}
if (in_array($acao, ['duda_dados', 'duda_pdf', 'duda_importar', 'duda_importar_fim', 'duda_cubo', 'duda_linhas', 'duda_festas', 'duda_planilha'], true)) {
  $de = dudaEu(); if (!$de) { unset($_SESSION['duda_uid'], $_SESSION['duda_sv']); falha('Entre de novo para continuar.', 401); }
  if ($acao === 'duda_dados') responder(dudaDados($in));
  if ($acao === 'duda_pdf') dudaPdfSaida($in);
  if ($acao === 'duda_importar') responder(dudaImportar($in, $de));   /* 4.05: a planilha só no app da Duda */
  if ($acao === 'duda_cubo') responder(dudaCubo($in));   /* 4.23: o ano para o app filtrar as unidades e abrir cada número */
  if ($acao === 'duda_linhas') responder(dudaLinhas($in));   /* 4.23: cada lançamento de um número */
  if ($acao === 'duda_festas') responder(dudaFestas($in));   /* 4.23: as festas do sistema */
  if ($acao === 'duda_planilha') responder(dudaPlanilha());   /* 4.25: os lucros e as contas prontas da planilha */
  responder(dudaImportarFim($in, $de));
}

/* ---------- daqui para baixo, só com login ---------- */
$eu = finEu();
if (!$eu) { $_SESSION = []; @session_destroy(); falha('Entre de novo para continuar.', 401); }
$ehPrincipal = (int)(finPrincipal()['id'] ?? 0) === (int)$eu['id'];
/* 2.49: o Notas (dentro das Finanças) entra sem pedir o login: a conta principal entra como o gestor do Notas, os outros como a equipe */
if ($acao === 'notas_ponte') { session_write_close(); responder(['token' => notasPonteBilhete((int)$eu['id'], (string)$eu['nome'], $ehPrincipal, 'fin')]); }
try { if (finEmailDevido()) finEmailAuto(); } catch (Throwable $e) { registrarErro('e-mail do resumo do dia: ' . $e->getMessage()); }   // 1.54
function soPrincipal(bool $eh): void { if (!$eh) falha('Só a conta principal mexe nos acessos.', 403); }

if ($acao === 'trocar_senha') {
  if (!password_verify((string)($in['atual'] ?? ''), (string)$eu['senha'])) { finErrou($ip); falha('A senha atual não confere.', 401); }
  $s = (string)($in['senha'] ?? ''); if (strlen($s) < 6) falha('A senha nova precisa ter pelo menos 6 caracteres.');
  $db->prepare('UPDATE fin_usuarios SET senha = ? WHERE id = ?')->execute([password_hash($s, PASSWORD_DEFAULT), (int)$eu['id']]); finSessaoNova((int)$eu['id']); responder();
}
if ($acao === 'usuarios') { soPrincipal($ehPrincipal); responder(['usuarios' => array_map('finOut', $db->query('SELECT * FROM fin_usuarios ORDER BY id')->fetchAll())]); }
if ($acao === 'usuario_criar') {
  soPrincipal($ehPrincipal);
  $nome = finNome($in['nome'] ?? ''); if ($nome === '') falha('Escreva o nome da pessoa.');
  $login = finLogin($in['login'] ?? ''); if (strlen($login) < 3) falha('O login precisa ter pelo menos 3 letras.');
  $s = (string)($in['senha'] ?? ''); if (strlen($s) < 6) falha('A senha precisa ter pelo menos 6 caracteres.');
  if (finAchar($login)) falha('Já existe um acesso com o login "' . $login . '". Escolha outro.', 409);
  $db->prepare('INSERT INTO fin_usuarios (nome, login, senha, criado_em) VALUES (?, ?, ?, ?)')->execute([$nome, $login, password_hash($s, PASSWORD_DEFAULT), agora()]);
  responder(['login' => $login]);
}
if ($acao === 'usuario_senha') {
  soPrincipal($ehPrincipal); $s = (string)($in['senha'] ?? ''); if (strlen($s) < 6) falha('A senha precisa ter pelo menos 6 caracteres.');
  $q = $db->prepare('UPDATE fin_usuarios SET senha = ? WHERE id = ?'); $q->execute([password_hash($s, PASSWORD_DEFAULT), (int)($in['id'] ?? 0)]);
  if (!$q->rowCount()) falha('Acesso não encontrado.', 404); finSessaoNova((int)($in['id'] ?? 0)); responder();
}
/* 4.7 (1.97): começar as Finanças do zero (o dono, antes da implantação: "quero todo o financeiro limpo"). Só a conta principal, com a senha
   dela de novo. Sai o movimento (as mesmas tabelas que o Começar do zero do Play Space apaga); com a marcação, os fornecedores e os
   freelancers cadastrados também. Ficam os acessos, as regras das comissões e o que está nos ajustes (metas, valores, e-mails); o Notas não é
   mexido. Antes de apagar, o banco inteiro é copiado (Ajustes do Play Space → Cópias). */
function finZerarResumo(PDO $db): array {
  $n = fn(string $t) => tabelaExiste($t) ? (int)$db->query("SELECT COUNT(*) FROM $t")->fetchColumn() : 0;
  return ['lancamentos' => $n('fin_lanc'), 'comprovantes' => $n('fin_comprovantes'), 'caixa' => $n('fin_caixa') + $n('fin_caixa_ajustes') + $n('fin_caixa_rel'), 'festas' => $n('fin_festas'),
    'freela_dias' => $n('fin_freela_dias') + $n('fin_freela_fluxo'), 'planilhas' => $n('fin_planilhas'), 'adiant' => $n('fin_adiant'), 'movimento' => finMovimento(), 'fornecedores' => $n('fin_fornecedores'), 'freelas' => $n('fin_freelas')];
}
if ($acao === 'fin_zerar_previa') { soPrincipal($ehPrincipal); responder(['agora' => finZerarResumo($db), 'ultima' => cfg('fin_zerado', null)]); }
if ($acao === 'fin_zerar') {
  soPrincipal($ehPrincipal);
  if (!password_verify((string)($in['senha'] ?? ''), (string)$eu['senha'])) { finErrou($ip); usleep(400000); falha('A senha não confere. Nada foi apagado.', 403); }   /* 3.64: 403 (o 401 tirava da sessão) */
  $forn = !empty($in['fornecedores']); $frel = !empty($in['freelas']); $antes = finZerarResumo($db);
  $copia = copiarBanco('Nada foi apagado.');
  $db->beginTransaction();
  try {
    foreach (TABELAS_FIN_MOV as $t) if (tabelaExiste($t)) $db->exec("DELETE FROM $t");
    if ($forn && tabelaExiste('fin_fornecedores')) $db->exec('DELETE FROM fin_fornecedores');
    if ($frel && tabelaExiste('fin_freelas')) $db->exec('DELETE FROM fin_freelas');
    $db->commit();
  } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
  gravarCfg('fin_zerado', ['em' => agora(), 'por' => (string)$eu['nome'], 'fornecedores' => $forn, 'freelas' => $frel, 'copia' => $copia, 'antes' => $antes]);
  responder(['agora' => finZerarResumo($db), 'antes' => $antes]);
}
if ($acao === 'usuario_remover') {
  soPrincipal($ehPrincipal); $id = (int)($in['id'] ?? 0); if ($id === (int)$eu['id']) falha('A conta principal não pode tirar o próprio acesso.', 409);
  $q = $db->prepare('DELETE FROM fin_usuarios WHERE id = ?'); $q->execute([$id]); if (!$q->rowCount()) falha('Acesso não encontrado.', 404); responder();
}

/* ---------- os números de um período ---------- */
// de/ate: os dias (AAAA-MM-DD), inclusive os dois. A unidade é a do aparelho em que a coisa aconteceu (a venda, o pagamento, a visita, o
// cancelamento); o que não tem unidade (o iDFace, os exemplos, o que é de antes das unidades) vai à parte (unidade 0).
// Faturado = o que foi vendido no período, já com o desconto (as horas trazidas do sistema anterior não entram: não são venda).
// Recebido = os pagamentos do período, por forma, menos o que foi devolvido no período. Em aberto = o que foi vendido no período e ainda
// não foi pago (a recreação de quem está no espaço, o que ficou para a saída ou para a devolução do carrinho).
/* 3.8 (1.85): o pulso das Finanças. Muda quando muda algo que as Finanças mostram: o movimento do sistema (vendas, pagamentos, cancelamentos,
   notas, trocas de pagamento, festas, visitas, o registro do dia) e tudo das Finanças (as tabelas fin_: lançamentos, fornecedores, caixa,
   festas, freelancers, comissões, planilhas). Leve: a quantidade, o último número e a última mudança de cada tabela. */
function finPulso(): string {
  $db = db(); $s = [];
  $T = $db->query("SELECT name FROM sqlite_master WHERE type = 'table' AND (name IN ('registros', 'vendas', 'pagamentos', 'cancelamentos', 'pedidos', 'trocas_pag', 'festas', 'festa_presencas', 'visitas') OR (name LIKE 'fin\_%' ESCAPE '\\' AND name <> 'fin_usuarios')) ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
  foreach ($T as $t) {
    $c = array_column($db->query('PRAGMA table_info("' . str_replace('"', '', $t) . '")')->fetchAll(), 'name');
    $x = ['COUNT(*)', 'COALESCE(MAX(rowid), 0)']; foreach (['alterado_em', 'removido_em', 'em', 'feito_em', 'visto_em'] as $k) if (in_array($k, $c, true)) $x[] = "COALESCE(MAX($k), '')";
    $s[] = $t . ':' . implode(':', $db->query('SELECT ' . implode(" || ':' || ", $x) . ' FROM "' . str_replace('"', '', $t) . '"')->fetch(PDO::FETCH_NUM));
  }
  return md5(implode('|', $s));
}
if ($acao === 'pulso') { session_write_close(); responder(['p' => cacheCurto('finpulso', 2.5, 'finPulso')]); }   /* 2.66: uma conta para todas as telas das Finanças; gravou, sai */
if ($acao === 'meta') responder(['meta' => metaDoDia(null)]);   /* 3.4 (1.80): a meta do dia, para a comemoração */
if ($acao === 'resumo') responder(finResumo($in));
// 1.54: o resumo do dia (ou do período) em PDF, e o resumo do dia por e-mail
if ($acao === 'pdf') finPdfSaida($in);
if ($acao === 'email_ver') responder(['email' => finEmailPublico()]);
if ($acao === 'email_salvar') responder(['email' => finEmailSalvar($in)]);
if ($acao === 'email_enviar') {
  $c = finEmailCfg(); $dia = (string)($in['dia'] ?? date('Y-m-d'));
  if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dia, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1]) || $dia > date('Y-m-d')) falha('Escolha o dia.');
  $r = finEmailMandar($dia, $c['para']); $c['res'] = $r['ok'] ? 'ok' : $r['erro']; $c['quando'] = date('Y-m-d H:i:s'); $d = finDominio($c); if ($d !== '') $c['dominio'] = $d; finEmailGuarda($c);
  if (!$r['ok']) falha($r['erro'], 502); responder(['email' => finEmailPublico(), 'enviado' => $r]);
}

/* ---------- 2.0: a gestão financeira: os lançamentos do financeiro (no lugar da planilha), o relatório e o PDF dele ---------- */
if ($acao === 'fl_listas') { flPreparar(); responder(['listas' => flListas(), 'importacoes' => flImportacoes(), 'fornecedores' => fnNomes(), 'apagar' => apSomas()]); }
if ($acao === 'fl_listas_salvar') responder(['listas' => flListasSalvar($in)]);
if ($acao === 'fl_listar') { $r_ = flListar($in); if (($in['tipo'] ?? '') === 'despesa') { $cp_ = cpDeVarios(array_column($r_['linhas'], 'id')); foreach ($r_['linhas'] as &$x_) $x_['comp'] = $cp_[$x_['id']] ?? null; unset($x_); } responder($r_); }
if ($acao === 'fl_salvar') responder(flSalvar($in, $eu));
if ($acao === 'fl_remover') responder(flRemover($in, $eu));
if ($acao === 'fl_exportar') responder(flExportar($in));
if ($acao === 'fl_importar') responder(flImportar($in, $eu));
if ($acao === 'fl_importar_fim') responder(flImportarFim($in));
if ($acao === 'fl_rel') responder(flRel($in));
if ($acao === 'fl_pdf') flPdfSaida($in);
/* Play Space 4.03: o Relatório Duda (playspace2.com.br/Duda). 4.08: as ações dele ficam lá em cima, com o login do gestor com a chave */
/* ---------- 2.2: o controle de caixa: o que passou no caixa no dia (crédito, débito, Pix) e o valor da Rede, conferidos ---------- */
if ($acao === 'cx_dia') responder(cxDia($in));
if ($acao === 'cx_destrinchar') responder(cxDestrinchar($in));   /* 5.3 */
if ($acao === 'cx_salvar') responder(cxSalvar($in, $eu));
/* 2.4: o PDF da Rede (lido e preenchido sozinho), baixar o PDF anexado e consertar o caixa */
if ($acao === 'cx_pdf') responder(cxPdf($in, $eu));
if ($acao === 'cx_pdf_ver') cxPdfVer($in);
if ($acao === 'cx_ajuste') responder(cxAjuste($in, $eu));
if ($acao === 'cx_ajuste_tirar') responder(cxAjusteTirar($in, $eu));
/* ---------- 2.3: as festas: o que vem do sistema e o que o dono lança (buffet, salgados, papelaria, adiantamento, retornado) → o lucro real ---------- */
if ($acao === 'fs_listar') responder(fsListar($in));
if ($acao === 'fs_salvar') responder(fsSalvar($in, $eu));
if ($acao === 'fs_importar') responder(fsImportar($in, $eu));   /* 3.37: a planilha das festas */
if ($acao === 'fs_ano') responder(fsAno($in));   /* 3.37: o ano das festas */
/* ---------- 2.6: os freelancers (os dias trabalhados, o combinado, o VT, o que foi pago) e os relatórios bonitos em PDF ---------- */
if ($acao === 'fz_listar') responder(fzListar($in));
if ($acao === 'fz_freela_salvar') responder(fzFreelaSalvar($in, $eu));
if ($acao === 'fz_lancar') responder(fzLancar($in, $eu));
if ($acao === 'fz_dia_salvar') responder(fzDiaSalvar($in, $eu));
if ($acao === 'fz_pagar') responder(fzPagar($in, $eu));
if ($acao === 'fz_dia_tirar') responder(fzDiaTirar($in, $eu));
/* 3.0: o relatório por cliente (o nome do cliente, o pacote e o produto, discriminados) */
if ($acao === 'vc_listar') responder(vcListar($in));
if ($acao === 'vc_pdf') { $de_ = vcDia($in['de'] ?? '', date('Y-m-d')); $ate_ = vcDia($in['ate'] ?? '', $de_); pbSaida(vcPdf($in), 'play-space-vendas-por-cliente-' . $de_ . ($ate_ !== $de_ ? '-a-' . $ate_ : '') . '.pdf'); }
if ($acao === 'fz_valores_salvar') responder(fzValoresSalvar($in, $eu));   /* 3.0: a diária de semana e a de fim de semana */
if ($acao === 'ad_listar') responder(adListar($in));   /* 4.3: o adiantamento por unidade */
if ($acao === 'ad_salvar') responder(adSalvar($in, $eu));
if ($acao === 'ad_tirar') responder(adTirar($in, $eu));
if ($acao === 'ff_salvar') responder(ffSalvar($in, $eu));   /* 2.9: o fluxo de caixa dos freelancers */
if ($acao === 'ff_devolver') responder(ffDevolver($in, $eu));
if ($acao === 'ff_tirar') responder(ffTirar($in, $eu));
if ($acao === 'ff_candidatos') responder(ffCandidatos($in));   /* 4.98: as Extras: quem foi pago com o adiantamento */
if ($acao === 'ff_discriminar') responder(ffDiscriminar($in, $eu));
if ($acao === 'ff_lote') responder(ffLote($in, $eu));   /* 4.98: o adiantamento de cada loja de uma vez */
if ($acao === 'fz_adiant_padrao') responder(fzAdiantPadraoSalvar($in, $eu));   /* 4.98: o valor que vai para cada loja (R$ 480) */
/* ---------- Play Space 4.98: o Fluxo de caixa (festas, convites e eventos; o conferido no banco) ---------- */
if ($acao === 'fx_listar') responder(fxListar($in));
if ($acao === 'fx_conferir') responder(fxConferir($in, $eu));
if ($acao === 'fx_mov_salvar') responder(fxMovSalvar($in, $eu));
if ($acao === 'fx_mov_tirar') responder(fxMovTirar($in, $eu));
if ($acao === 'fz_pdf') pbSaida(fzPdf($in), 'play-space-extras-' . fzMes($in['mes'] ?? '') . '.pdf');   /* 4.98: os Freelancers viraram as Extras */
if ($acao === 'fs_pdf') pbSaida(fsPdf($in), 'play-space-festas-' . fsMes($in['mes'] ?? '') . '.pdf');
if ($acao === 'fs_pdf_ano') pbSaida(fsPdfAno($in), 'play-space-festas-' . preg_replace('/\D/', '', (string)($in['ano'] ?? '')) . '.pdf');   /* 3.37: o relatório só de festas do ano, com o total */
if ($acao === 'cx_rel_pdf') { $de_ = cxDiaOk($in['de'] ?? ''); $ate_ = cxDiaOk($in['ate'] ?? $de_); pbSaida(cxRelPdf($in), 'play-space-caixa-' . ($de_ === $ate_ ? $de_ : $de_ . '-a-' . $ate_) . '.pdf'); }
/* ---------- 2.8: as comissões (o bônus das vendedoras: quem vendeu cada pacote e cada produto, pelas regras que o financeiro edita) ---------- */
if ($acao === 'cm_listar') responder(cmListar($in));
if ($acao === 'cm_regras_salvar') responder(cmRegrasSalvar($in, $eu));
if ($acao === 'cm_vendedoras_salvar') responder(cmVendedorasSalvar($in, $eu));
if ($acao === 'cm_pdf') { $P_ = cmPeriodo($in['per'] ?? ''); pbSaida(cmPdf($in), 'play-space-comissoes-' . $P_['per'] . '.pdf'); }
/* ---------- 2.1: fornecedores, contas a pagar, o painel financeiro e as planilhas ---------- */
if ($acao === 'fn_listar') responder(fnListar($in));
if ($acao === 'fn_nomes') { flPreparar(); responder(['fornecedores' => fnNomes()]); }
if ($acao === 'fn_ver') responder(fnVer($in));
if ($acao === 'fn_salvar') responder(fnSalvar($in, $eu));
if ($acao === 'fn_importar') responder(fnImportar($in, $eu));   /* 3.7: os fornecedores das notas fiscais */
if ($acao === 'fn_remover') responder(fnRemover($in, $eu));
if ($acao === 'ap_listar') { $r_ = apListar($in); $cp_ = cpDeVarios(array_column($r_['linhas'], 'id')); foreach ($r_['linhas'] as &$x_) $x_['comp'] = $cp_[$x_['id']] ?? null; unset($x_); responder($r_); }
/* 3.0: o comprovante das despesas (anexar, conferir o valor, ver, baixar) */
if ($acao === 'cp_anexar') responder(cpAnexar($in, $eu));
if ($acao === 'cp_conferir') responder(cpConferir($in, $eu));
if ($acao === 'cp_ver') responder(cpVer($in));
if ($acao === 'cp_baixar') cpBaixar($in);
if ($acao === 'ap_pagar') responder(apPagar($in, $eu));
if ($acao === 'ap_reabrir') responder(apReabrir($in, $eu));
if ($acao === 'ap_importar') responder(apImportar($in, $eu));   /* 3.61: as contas a pagar pelo Excel (a prévia e o atualizar) */
if ($acao === 'ap_lote_pagar') responder(apLotePagar($in, $eu));   /* 3.62: todas as contas a pagar de uma importação, pagas de uma vez */
if ($acao === 'ap_lote_desfazer') responder(apLoteDesfazer($in, $eu));
/* 3.64: zerar as contas a pagar (só a conta principal; com a senha de novo). A senha errada responde 403 (o 401 tiraria a pessoa da sessão) */
/* 3.85 (o dono: "no sistema da Renata ... tem que aparecer no perfil dela"): qualquer acesso das Finanças zera (com a própria senha, a cópia e o desfazer) */
if ($acao === 'ap_zerar_previa') responder(apZerarPrevia());
if ($acao === 'ap_zerar') {
  if (!password_verify((string)($in['senha'] ?? ''), (string)$eu['senha'])) { finErrou($ip); usleep(400000); falha('A senha não confere. Nada foi tirado.', 403); }
  responder(apZerar($in, $eu));
}
if ($acao === 'ap_zerar_desfazer') responder(apZerarDesfazer($in, $eu));
if ($acao === 'ap_mes_previa') responder(cmPrevia($in));
if ($acao === 'ap_mes_gerar') responder(cmGerar($in, $eu));
if ($acao === 'ap_mes_desfazer') responder(cmDesfazer($in, $eu));
if ($acao === 'fl_painel') responder(flPainel($in));
if ($acao === 'pl_listar') responder(plListar());
if ($acao === 'pl_criar') responder(plCriar($in, $eu));
if ($acao === 'pl_linhas_add') responder(plLinhasAdd($in, $eu));
if ($acao === 'pl_ver') responder(plVer($in));
if ($acao === 'pl_linha_salvar') responder(plLinhaSalvar($in, $eu));
if ($acao === 'pl_linha_remover') responder(plLinhaRemover($in, $eu));
if ($acao === 'pl_salvar') responder(plSalvar($in, $eu));
if ($acao === 'pl_remover') responder(plRemover($in, $eu));

falha('Ação desconhecida.', 404);

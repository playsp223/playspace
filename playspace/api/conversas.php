<?php
/* =====================================================================
   Play Space 2.70 — a API do Insta (a página /insta): as conversas do Instagram e do WhatsApp para o gestor ver, e a ligação das contas.
   4.43: e a resposta no Instagram ("enviar"); 4.67: e no WhatsApp, a marca de mudança ("zap_marca") e as fotos e áudios ("zap_midia").
   POST JSON com "acao", com o cabeçalho X-Play (como a tela do Play Space) e o login de gestor do Play Space.
   ===================================================================== */
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/conversas-lib.php';
require __DIR__ . '/botoes-lib.php';
set_exception_handler(function (Throwable $e) { registrarErro('[insta] ' . $e->getMessage() . ' @' . basename($e->getFile()) . ':' . $e->getLine()); if ($e instanceof RuntimeException) falha($e->getMessage(), 400); falha('Algo deu errado. Tente de novo em instantes.', 500); });

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') falha('Use a tela do Insta.', 405);
$bruto = file_get_contents('php://input') ?: ''; if (strlen($bruto) > (preg_match('/^\{\s*"acao"\s*:\s*"zap_enviar_img"/', $bruto) ? 12 * 1024 * 1024 : (preg_match('/^\{\s*"acao"\s*:\s*"(?:camp_planilha|botao_parte)"/', $bruto) ? 1024 * 1024 : 200000))) falha('Envio grande demais.', 413);   /* 4.88: a imagem do convite */
$in = json_decode($bruto, true); if (!is_array($in)) $in = [];
if (($_SERVER['HTTP_X_PLAY'] ?? '') !== '1') falha('Pedido sem o cabeçalho do app.', 403);
$acao = (string)($in['acao'] ?? '');
iniciarSessao();
$GLOBALS['PS_INSTA'] = true;
/* 4.29: o Insta dentro do app da Duda. O app pede o bilhete às Finanças e o Insta troca aqui pelo login do Play Space, só para o Insta
   (quem já está no Play Space como gestor continua como está) */
if ($acao === 'duda_bilhete') {
  $f = pastaDados() . '/insta-bilhete.json'; $j = json_decode((string)@file_get_contents($f), true); @unlink($f);
  $b = (string)($in['bilhete'] ?? '');
  if (!is_array($j) || !preg_match('/^[0-9a-f]{48}$/', $b) || !hash_equals((string)($j['h'] ?? ''), hash('sha256', $b)) || (int)($j['ate'] ?? 0) < time()) falha('Volte ao relatório e toque em Instagram de novo.', 401);
  $q = db()->prepare('SELECT id, papel, duda FROM usuarios WHERE id = ? AND ativo = 1'); $q->execute([(int)($j['id'] ?? 0)]); $x = $q->fetch();
  if (!$x || (string)$x['papel'] !== 'gestor' || (int)$x['duda'] !== 1) falha('Este login não abre mais o app da Duda.', 403);
  $ja = eu();
  if (!$ja || (string)$ja['papel'] !== 'gestor') { session_regenerate_id(true); $_SESSION['uid'] = (int)$x['id']; sessaoMarca((int)$x['id']); $_SESSION['uni0'] = 0; $_SESSION['so_insta'] = 1; }
  responder();
}
$u = exigir(['gestor']);
if (!in_array($acao, ['ig_conectar', 'zr_conectar'], true)) session_write_close();
cvTabelas(); $db = db();

$lista = function (string $onde = '', array $p = [], int $lim = 400) use ($db): array {
  $q = $db->prepare('SELECT * FROM cv_conversas' . ($onde !== '' ? ' WHERE ' . $onde : '') . ' ORDER BY COALESCE(ultima_em, criado_em) DESC, id DESC LIMIT ' . $lim); $q->execute($p);
  return cvComEspera($q->fetchAll());   /* 4.40: com desde quando cada um aguarda resposta */
};
$contas = fn() => ['insta' => igPublico(igCfg()), 'zap' => zapPublico(zapCfg()), 'zernio' => zrPublico(zrCfg())];

switch ($acao) {
  case 'dados': {   /* tudo de uma vez: as conversas, as contas e os avisos; o Instagram é conferido por trás (no máximo a cada minuto) */
    if (aCada('cv_ig_tela', 60)) cvSincronizarDepois();
    zapConferirDepois();   /* 4.87: e o WhatsApp (a resposta dada no celular), no máximo a cada 90 s */
    zaDepois();   /* 5.04: e o aviso no WhatsApp dos gestores */
    $q = $db->query('SELECT MAX(id) FROM cv_mensagens'); $ult = (int)$q->fetchColumn();
    $zc = zaCfg(); responder(['esperaMin' => (int)$zc['minutos'], 'esperaFora' => array_map('strval', array_keys(zaFora($zc))), 'conversas' => $lista(), 'contas' => $contas(), 'avisos' => !empty(cvCfg()['avisos']), 'marca' => $ult, 'agora' => agora(), 'eu' => (string)$u['nome'], 'agenda' => agLista(), 'ag' => agMarca(), 'excl' => cvExclConta(), 'cupom' => podeCupom($u) || (int)($u['duda'] ?? 0) === 1]);   /* 4.91: e se cria o cupom mágico */
  }
  case 'novidades': {   /* o que mudou desde a última olhada (a tela pergunta a cada 12 s) */
    if (aCada('cv_ig_tela', 60)) cvSincronizarDepois();
    zapConferirDepois((int)($in['aberta'] ?? 0));   /* 4.87 (e a conversa aberta na tela) */
    zaDepois();   /* 5.04 */
    $marca = (int)($in['marca'] ?? 0); $q = $db->query('SELECT MAX(id) FROM cv_mensagens'); $ult = (int)$q->fetchColumn();
    /* 4.90: e as conversas em que alguém apagou ou trouxe de volta uma mensagem desde a última olhada (a tela manda a hora do servidor que recebeu) */
    $desde = preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', (string)($in['desde'] ?? '')) ? (string)$in['desde'] : ''; $mud = false;
    if ($desde !== '') { $x = $db->prepare('SELECT 1 FROM cv_mensagens WHERE mudou_em >= ? LIMIT 1'); $x->execute([$desde]); $mud = (bool)$x->fetchColumn();
      $x = $db->prepare('SELECT 1 FROM cv_conversas WHERE mudou_em >= ? LIMIT 1'); $x->execute([$desde]); $mud = $mud || (bool)$x->fetchColumn(); }   /* 4.91: e o Resolvida */
    if ($ult <= $marca && !$mud) responder(['marca' => $ult, 'conversas' => [], 'ag' => agMarca(), 'agora' => agora(), 'excl' => cvExclConta()]);   /* 3.87: e a marca da Agenda */
    responder(['marca' => $ult, 'agora' => agora(), 'conversas' => $lista('id IN (SELECT DISTINCT conversa_id FROM cv_mensagens WHERE id > ?' . ($mud ? ' OR mudou_em >= ?' : '') . ')' . ($mud ? ' OR mudou_em >= ?' : ''), $mud ? [$marca, $desde, $desde] : [$marca], 200), 'ag' => agMarca(), 'excl' => cvExclConta()]);
  }
  case 'painel': {   /* 4.31: quem chamou no período, quem foi respondido e em quanto tempo (as bolinhas) */
    $per = (string)($in['periodo'] ?? 'hoje'); if (!in_array($per, ['hoje', '7', '30'], true)) $per = 'hoje';
    $canal = (string)($in['canal'] ?? ''); if (!in_array($canal, ['ig', 'wa'], true)) $canal = '';
    responder(['painel' => cvPainel($per, $canal)]);
  }
  case 'zap_quadro': {   /* 4.65: a aba WhatsApp do gestor no Play Space: os números lado a lado, com as contas e as conversas de cada um */
    $per = (string)($in['periodo'] ?? 'hoje'); if (!in_array($per, ['hoje', '7', '30'], true)) $per = 'hoje';
    zapManutencaoDepois(); zapConferirDepois(); responder(['quadro' => cvQuadroZap($per)] + zapMarca());   /* (com a marca: a pergunta de 3 s compara com ela) */
  }
  case 'zap_marca': {   /* 4.67: a aba WhatsApp pergunta a cada 3 s se mudou algo (barato: o número da última mensagem e o estado dos números) */
    zapManutencaoDepois(); zapConferirDepois((int)($in['aberta'] ?? 0)); responder(zapMarca() + ['agora' => agora()]);
  }
  case 'zap_midia': { responder(zapMidia((int)($in['id'] ?? 0))); }   /* 4.67: a foto, o áudio ou o vídeo de uma mensagem do WhatsApp */
  case 'ig_midia': { responder(igMidia((int)($in['id'] ?? 0))); }   /* 4.93: a foto, o vídeo ou o story de uma mensagem do Instagram (pelo servidor, com cópia guardada) */
  case 'conversa': {   /* as mensagens de uma conversa (as 400 mais novas); abrir marca como lida */
    $id = (int)($in['id'] ?? 0); $q = $db->prepare('SELECT * FROM cv_conversas WHERE id = ?'); $q->execute([$id]); $c = $q->fetch(); if (!$c) falha('Conversa não encontrada.', 404);
    $antes = (int)($in['antes'] ?? 0); if ((string)$c['canal'] === 'wa' && !$antes) zapConferirDepois($id);   /* 4.87: as últimas dela no WhatsApp (o que o celular respondeu) */
    $m = $db->prepare('SELECT id, de, texto, tipo, midia, quando, ext_id, apagada_todos FROM cv_mensagens WHERE conversa_id = ? AND apagada_em IS NULL' . ($antes ? ' AND id < ?' : '') . ' ORDER BY quando DESC, id DESC LIMIT 400'); $m->execute($antes ? [$id, $antes] : [$id]);
    /* 4.90: sem as apagadas; "todos" = a lixeirinha pode apagar também no WhatsApp do cliente; "apCli" = já apagada lá (e trazida de volta só aqui) */
    $M = array_reverse(array_map(fn($x) => ['id' => (int)$x['id'], 'de' => (string)$x['de'], 'texto' => (string)$x['texto'], 'tipo' => (string)$x['tipo'], 'midia' => (string)$x['midia'], 'em' => (string)$x['quando']]
      + ((string)$c['canal'] === 'wa' && (string)$x['de'] === 'loja' ? ['todos' => cvPodeTodos($x + ['canal' => 'wa'])] : []) + ((int)$x['apagada_todos'] === 1 ? ['apCli' => true] : []), $m->fetchAll()));
    if ((string)$c['canal'] === 'wa') foreach ($M as $i => $x) if ($x['tipo'] === 'arquivo') $M[$i]['doc'] = zapDocUrl($x['id']);   /* 4.87: o documento abre num toque */
    if ((int)$c['nao_lidas'] > 0 && empty($in['naoMarcar'])) { $db->prepare('UPDATE cv_conversas SET nao_lidas = 0 WHERE id = ?')->execute([$id]); $c['nao_lidas'] = 0; }
    $ps = null; if ($c['ps_id'] !== null) { $k = $db->prepare('SELECT id, nome, resp FROM criancas WHERE id = ?'); $k->execute([(int)$c['ps_id']]); $x = $k->fetch(); if ($x) $ps = ['id' => (int)$x['id'], 'nome' => (string)$x['nome'], 'resp' => (string)$x['resp']]; }
    responder(['conversa' => array_merge(cvComEspera([$c])[0], ['conta' => cvContaNome((string)$c['canal'], (string)$c['conta']), 'contaId' => (string)$c['conta'], 'cadastro' => $ps, 'resp' => cvPodeResponder($c)]), 'mensagens' => $M, 'mais' => count($M) >= 400]);
  }
  case 'enviar': {   /* 4.43: responder no Instagram daqui; 4.67: e no WhatsApp */
    $id = (int)($in['id'] ?? 0); $m = cvEnviar($id, (string)($in['texto'] ?? ''), (string)($in['chave'] ?? ''));
    $q = $db->prepare('SELECT * FROM cv_conversas WHERE id = ?'); $q->execute([$id]); $c = $q->fetch();
    responder(['mensagem' => $m, 'linha' => cvComEspera([$c])[0], 'resp' => cvPodeResponder($c)]);
  }
  /* 4.90: a lixeirinha (apagar daqui ou para todos), Excluídas e trazer de volta */
  case 'msg_apagar': case 'msg_voltar': {
    $mid = (int)($in['id'] ?? 0); $x = $acao === 'msg_apagar' ? cvMsgApagar($mid, !empty($in['todos']), (string)$u['nome']) : cvMsgVoltar($mid);
    $q = $db->prepare('SELECT * FROM cv_conversas WHERE id = ?'); $q->execute([(int)$x['conversa_id']]); $c = $q->fetch();
    responder(['linha' => $c ? cvComEspera([$c])[0] : null, 'todos' => (int)$x['apagada_todos'] === 1, 'excl' => cvExclConta()]);
  }
  case 'excluidas': { $canal = (string)($in['canal'] ?? ''); responder(['excluidas' => cvExcluidas(in_array($canal, ['ig', 'wa'], true) ? $canal : ''), 'excl' => cvExclConta()]); }
  /* 4.87: os PDFs para mandar ao cliente (o Dia de Princesa) e o envio de um deles pelo WhatsApp da loja, de dentro da conversa */
  case 'tabelas': responder(['tabelas' => tabelasLista()]);
  case 'zap_tabela': {
    $id = (int)($in['id'] ?? 0); $m = zapEnviarTabela($id, (string)($in['arq'] ?? ''), (string)($in['chave'] ?? ''));
    $q = $db->prepare('SELECT * FROM cv_conversas WHERE id = ?'); $q->execute([$id]); $c = $q->fetch();
    responder(['mensagem' => $m, 'linha' => cvComEspera([$c])[0], 'resp' => cvPodeResponder($c)]);
  }
  /* 4.88 (o dono: "coloca do lado desse dia de princesa o convite do K-pop ... ela seleciona K-pop e já manda automaticamente na conversa"):
     as festas com convite (as do botão Convite da recepção) e a imagem do convite, desenhada na tela, saindo pelo WhatsApp da loja na conversa */
  case 'festas_convite': { responder(['convites' => convitesAbertos()]); }
  case 'zap_enviar_img': case 'zap_botao': {   /* 5.06: e o arquivo de um botão (programação, K-pop, atividades, catálogo) */
    $id = (int)($in['id'] ?? 0); $q = $db->prepare('SELECT * FROM cv_conversas WHERE id = ?'); $q->execute([$id]); $c0 = $q->fetch();
    if (!$c0) falha('Conversa não encontrada.', 404); $pr = cvPodeResponder($c0); if (empty($pr['pode'])) falha((string)$pr['motivo']);
    $img = (string)($in['imagem'] ?? ''); $leg = (string)($in['legenda'] ?? ''); $nomeArq = (string)($in['arquivo'] ?? '');
    if ($acao === 'zap_botao') {
      $bq = btQual($in['qual'] ?? ''); $b = btLer($bq); if (!$b) falha('Este botão ainda não tem arquivo.');
      if ((string)$b['em'] !== (string)($in['em'] ?? '')) falha('O arquivo deste botão acabou de ser trocado. Feche e abra de novo para conferir.');
      if (substr((string)$b['arq'], -4) === '.pdf') { $m = zapEnviarTabela($id, 'botao:' . $bq, (string)($in['chave'] ?? '')); $q->execute([$id]); $c = $q->fetch(); responder(['mensagem' => $m, 'linha' => cvComEspera([$c])[0], 'resp' => cvPodeResponder($c)]); }
      $img = 'data:image/' . (substr((string)$b['arq'], -4) === '.png' ? 'png' : 'jpeg') . ';base64,' . base64_encode((string)file_get_contents(btPasta() . '/' . $b['arq'])); $leg = (string)$b['texto']; $nomeArq = btNomeEnvio($bq, $b);
    }
    $r = cvEnviarImagem($id, '', '', $img, $leg, $nomeArq, (string)($in['chave'] ?? ''));
    $q->execute([$r['conversa']]); $c = $q->fetch();
    $m = $db->prepare('SELECT id, de, texto, tipo, midia, quando FROM cv_mensagens WHERE conversa_id = ? ORDER BY id DESC LIMIT 1'); $m->execute([(int)$r['conversa']]); $x = $m->fetch();
    responder(['linha' => $c ? cvComEspera([$c])[0] : null, 'conta' => $r['conta'], 'ja' => !empty($r['ja']), 'resp' => $c ? cvPodeResponder($c) : null,
      'mensagem' => $x ? ['id' => (int)$x['id'], 'de' => (string)$x['de'], 'texto' => (string)$x['texto'], 'tipo' => (string)$x['tipo'], 'midia' => (string)$x['midia'], 'em' => (string)$x['quando']] : null]);
  }
  /* 5.06: os botões com arquivo: ver, subir em partes e salvar (arquivo, mensagem e mês) */
  case 'botoes': responder(['botoes' => btLista(), 'agora' => agora()]);
  case 'botao_parte': responder(['pos' => btParte((string)($in['up'] ?? ''), (int)($in['pos'] ?? -1), (string)($in['dados'] ?? ''))]);
  case 'botao_salvar': responder(['botao' => btSalvar(btQual($in['qual'] ?? ''), $in, (string)$u['nome'])]);
  case 'msg_esconder': {   /* 5.06: as mensagens marcadas somem só daqui (voltar = o Desfazer) */
    $id = (int)($in['id'] ?? 0); $ids = cvMsgEsconder($id, is_array($in['ids'] ?? null) ? $in['ids'] : [], !empty($in['voltar']), (string)$u['nome']);
    $q = $db->prepare('SELECT * FROM cv_conversas WHERE id = ?'); $q->execute([$id]); $c = $q->fetch();
    responder(['ids' => $ids, 'linha' => $c ? cvComEspera([$c])[0] : null, 'excl' => cvExclConta()]);
  }
  /* 4.91 (o dono: "coloca o cupom mágico ao lado de tabela no wpp"): o Cupom mágico na conversa do WhatsApp. Cria o cupom (o mesmo da recepção
     e do app da Duda, com o telefone da conversa) e a tela desenha o bilhete e manda pela conversa (zap_enviar_img). Só quem cria cupom:
     quem tem a chave do cupom mágico ou o login do app da Duda */
  case 'cupom_criar': {
    if (!podeCupom($u) && (int)($u['duda'] ?? 0) !== 1) falha('Só quem tem a chave do cupom mágico cria cupons.', 403);
    $id = (int)($in['id'] ?? 0); $q = $db->prepare('SELECT * FROM cv_conversas WHERE id = ?'); $q->execute([$id]); $c0 = $q->fetch();
    if (!$c0) falha('Conversa não encontrada.', 404); if ((string)$c0['canal'] !== 'wa') falha('O cupom mágico sai pelo WhatsApp.');
    $pr = cvPodeResponder($c0); if (empty($pr['pode'])) falha((string)$pr['motivo']);
    responder(['cupom' => cmagCriar(['para' => (string)($in['para'] ?? ''), 'tel' => (string)$c0['tel'], 'msg' => (string)($in['msg'] ?? ''), 'min' => (int)($in['min'] ?? 0), 'dias' => (int)($in['dias'] ?? 90)], $u)]);
  }
  /* 4.91 (o dono: "quero opção de marcar a conversa como resolvido, coloca um check ao lado"): o check ao lado da conversa que espera
     resposta. Ela sai de "Esperando resposta" sem precisar responder e volta sozinha quando o cliente escrever de novo; dá para desfazer */
  case 'resolver': { responder(['linha' => cvResolver((int)($in['id'] ?? 0), !empty($in['desfazer']), $u), 'agora' => agora()]); }
  case 'lida': {   /* marcar como lida ou não lida */
    $id = (int)($in['id'] ?? 0); $db->prepare('UPDATE cv_conversas SET nao_lidas = ? WHERE id = ?')->execute([!empty($in['naoLida']) ? 1 : 0, $id]); responder();
  }
  /* 5.04: o aviso no WhatsApp dos gestores (clientes esperando resposta há 1 hora): ver, salvar e mandar um teste */
  case 'za_ver': responder(['aviso' => zaPublico()]);
  case 'za_gravar': responder(['aviso' => zaGravar($in)]);
  case 'za_teste': responder(zaTeste());
  case 'avisos': { $c = cvCfg(); $c['avisos'] = !empty($in['ligar']); gravarCfg('conversas', $c); responder(['avisos' => $c['avisos']]); }
  case 'aviso_teste': {   /* um aviso de teste nos celulares do gestor, como o de uma conversa nova */
    require_once __DIR__ . '/push-lib.php';
    $q = $db->prepare('SELECT * FROM push_inscricoes WHERE usuario_id = ? ORDER BY id'); $q->execute([(int)$u['id']]); $L = $q->fetchAll();
    if (!$L) falha('Este login ainda não tem os avisos ligados em nenhum aparelho. Toque em "Ativar avisos neste aparelho".');
    $r = pushMandar($L, fn($i) => ['t' => 'Instagram · conversa nova', 'b' => 'Teste: é assim que chega o aviso quando um cliente começa a conversar.', 'tag' => 'cv-teste', 'url' => './insta/']);
    responder(['enviados' => $r['ok'], 'erros' => $r['erro']]);
  }

  /* ---------- 3.87: a Agenda (a mesma do CRM da Sophi) ---------- */
  case 'agenda': responder(['agenda' => agLista(), 'ag' => agMarca()]);
  case 'ag_salvar': {   /* criar ou mudar um compromisso ou uma postagem */
    $x = $in['item'] ?? null; if (!is_array($x)) falha('Item inválido.');
    $id = agS($x['id'] ?? ''); $tipo = agS($x['tipo'] ?? '');
    if (!preg_match('/^[cp][a-z0-9]{6,24}$/', $id) || !in_array($tipo, ['comp', 'post'], true) || $id[0] !== ($tipo === 'comp' ? 'c' : 'p')) falha('Item inválido.');
    responder(agGravar($id, $tipo, agLimpa($x, $tipo), (string)$u['nome']));
  }
  case 'ag_marcar': {   /* o check: o servidor junta com o que já está guardado (dois aparelhos marcando ao mesmo tempo não se atropelam) */
    $x = agAchar(agS($in['id'] ?? '')); if (!$x || $x['apagado_em'] !== null) falha('Este item foi apagado em outro aparelho.', 404);
    $d = agPublico($x); unset($d['id']); $feito = !empty($in['feito']); $tipo = (string)$x['tipo'];
    if ($tipo === 'comp') { $dia = agDia($in['dia'] ?? ''); if ($dia === '') falha('Dia inválido.'); $f = (array)$d['feitos']; if ($feito) $f[$dia] = true; else unset($f[$dia]); $d['feitos'] = $f; }
    elseif ($feito) { if (($d['status'] ?? '') !== 'postado') { $d['antes'] = $d['status'] ?? 'ideia'; $d['status'] = 'postado'; } }
    elseif (($d['status'] ?? '') === 'postado') $d['status'] = in_array($d['antes'] ?? '', ['ideia', 'roteiro', 'gravado', 'editado', 'agendado'], true) ? $d['antes'] : 'agendado';
    responder(agGravar((string)$x['id'], $tipo, agLimpa($d, $tipo), (string)$u['nome']));
  }
  case 'ag_pular': {   /* compromisso que repete: tirar só um dia */
    $x = agAchar(agS($in['id'] ?? '')); if (!$x || $x['apagado_em'] !== null || $x['tipo'] !== 'comp') falha('Compromisso não encontrado.', 404);
    $dia = agDia($in['dia'] ?? ''); if ($dia === '') falha('Dia inválido.');
    $d = agPublico($x); unset($d['id']); $p = (array)$d['pulados']; $p[$dia] = true; $d['pulados'] = $p;
    responder(agGravar((string)$x['id'], 'comp', agLimpa($d, 'comp'), (string)$u['nome']));
  }
  case 'ag_apagar': {   /* apagar fica guardado: só some da agenda */
    $x = agAchar(agS($in['id'] ?? '')); if (!$x) falha('Item não encontrado.', 404);
    if ($x['apagado_em'] === null) $db->prepare('UPDATE ag_itens SET apagado_em = ?, por = ?, atualizado_em = ?, rev = (SELECT COALESCE(MAX(rev), 0) + 1 FROM ag_itens) WHERE id = ?')->execute([agora(), (string)$u['nome'], agora(), (string)$x['id']]);
    responder(['ag' => agMarca()]);
  }

  /* ---------- Instagram ---------- */
  case 'ig_salvar': {   /* o ID e a chave secreta do app da Meta (a chave só muda quando vem preenchida) */
    $c = igCfg(); $id = preg_replace('/\D/', '', (string)($in['appId'] ?? ''));
    if ($id === '' || strlen($id) < 8) falha('O ID do app do Instagram tem só números (Meta for Developers → o app → Instagram → Configuração da API).');
    $c['app_id'] = $id; $seg = trim((string)($in['segredo'] ?? '')); if ($seg !== '') { if (!preg_match('/^[a-f0-9]{20,64}$/i', $seg)) falha('A chave secreta do app tem letras de a a f e números (32 no total). Copie de novo.'); $c['segredo'] = $seg; }
    if ($c['segredo'] === '') falha('Falta a chave secreta do app.');
    igGravar($c); responder(['contas' => $contas()]);
  }
  case 'ig_conectar': {   /* o endereço do Instagram para liberar a conta (volta no insta-retorno.php) */
    $c = igCfg(); if ($c['app_id'] === '' || $c['segredo'] === '') falha('Primeiro o ID e a chave secreta do app (passo 2).');
    $e = bin2hex(random_bytes(16)); $_SESSION['ig_estado'] = $e; $_SESSION['ig_estado_em'] = time(); $_SESSION['ig_volta'] = !empty($in['duda']) ? 'duda' : ''; session_write_close();
    responder(['url' => igAutorizarUrl($c, $e)]);
  }
  case 'ig_sincronizar': { $r = igSincronizar((string)($in['conta'] ?? '')); responder(['resultado' => $r, 'contas' => $contas()]); }
  case 'ig_sair': {   /* desliga a conta (as conversas guardadas ficam) */
    $id = (string)($in['conta'] ?? ''); $c = igCfg(); $antes = count($c['contas']); $c['contas'] = array_values(array_filter($c['contas'], fn($x) => (string)$x['id'] !== $id));
    if (count($c['contas']) === $antes) falha('Conta não encontrada.', 404); igGravar($c); responder(['contas' => $contas()]);
  }

  /* ---------- Instagram pelo Zernio (3.65, o jeito fácil) ---------- */
  case 'zr_salvar': {   /* a chave do Zernio: confere na hora (a lista das contas) antes de guardar */
    $k = trim((string)($in['chave'] ?? ''));
    if (!preg_match('/^sk_[A-Za-z0-9]{16,200}$/', $k)) falha('A chave do Zernio começa com sk_ (no Zernio: API Keys). Copie de novo, inteira.');
    $L = zrContasZernio($k); $c = zrCfg(); $c['chave'] = $k; zrGravar($c);
    responder(['zernio' => $L, 'contas' => $contas()]);
  }
  case 'zr_contas': { responder(['zernio' => zrContasZernio(), 'contas' => $contas()]); }   /* as contas do Instagram que estão no Zernio */
  case 'zr_usar': {   /* "Usar no Insta": a conta passa a aparecer; as conversas chegam por trás */
    $conta = zrUsar((string)($in['conta'] ?? '')); zrTrazerDepois((string)$conta['id']);
    responder(['conta' => ['id' => (string)$conta['id'], 'usuario' => (string)$conta['usuario']], 'contas' => $contas()]);
  }
  case 'zr_conectar': {   /* o endereço do Zernio para conectar um Instagram (volta no insta-zernio.php) */
    if (zrCfg()['chave'] === '') falha('Primeiro cole a chave do Zernio.');
    $e = bin2hex(random_bytes(16)); $_SESSION['zr_estado'] = $e; $_SESSION['zr_estado_em'] = time(); $_SESSION['zr_volta'] = !empty($in['duda']) ? 'duda' : ''; session_write_close();
    responder(['url' => zrConectarUrl($e)]);
  }
  case 'zr_sincronizar': { $r = zrSincronizar((string)($in['conta'] ?? '')); responder(['resultado' => $r, 'contas' => $contas()]); }
  case 'zr_sair': { zrSair((string)($in['conta'] ?? '')); responder(['contas' => $contas()]); }   /* sai do Insta (continua no Zernio; as conversas guardadas ficam) */

  /* ---------- WhatsApp ---------- */
  case 'zap_salvar': {   /* o servidor da Evolution API: o endereço e a chave (apikey) */
    $z = zapCfg(); $url = rtrim(trim((string)($in['url'] ?? '')), '/');
    if (!preg_match('~^https?://[^\s/]+(:\d+)?(/[^\s]*)?$~i', $url)) falha('O endereço do servidor começa com http:// ou https:// (ex.: https://whats.minhaloja.com.br).');
    $z['url'] = $url; $k = trim((string)($in['chave'] ?? '')); if ($k !== '') $z['chave'] = mb_substr($k, 0, 200);
    if ($z['chave'] === '') falha('Falta a chave (apikey) do servidor do WhatsApp.');
    [$st, $j, $raw] = http('GET', rtrim($url, '/') . '/instance/fetchInstances', ['apikey: ' . $z['chave']], null, 15);
    if ($st === 401 || $st === 403) falha('O servidor respondeu, mas recusou a chave (apikey). Confira a chave.');
    if ($st >= 400 && $st !== 404) falha('O servidor do WhatsApp respondeu com erro ' . $st . '. Confira o endereço.');
    zapGravar($z); responder(['contas' => $contas()]);
  }
  case 'zap_novo': { $c = zapNovo((string)($in['nome'] ?? '')); $r = zapQr((string)$c['id']); responder(['conta' => (string)$c['id'], 'qr' => $r, 'contas' => $contas()]); }
  /* 5.03: a campanha pelo WhatsApp da Duda (o colar da Dudinha): o resumo com os próximos 10, mandar para um de cada vez, e o teste */
  case 'camp_leads': { require_once __DIR__ . '/campanha-lib.php'; responder(campResumo((string)($in['campanha'] ?? 'colar'))); }
  case 'camp_enviar': { require_once __DIR__ . '/campanha-lib.php'; responder(campEnviar((string)($in['campanha'] ?? 'colar'), (string)($in['k'] ?? ''), (string)($in['tel'] ?? ''), $u, !empty($in['extra']))); }
  /* 5.05: a fila pela planilha (conferir, gravar) e a volta para a lista automática */
  case 'camp_planilha': { require_once __DIR__ . '/campanha-lib.php'; $k = (string)($in['campanha'] ?? 'colar'); $r = campPlanilha($k, $in, $u, !empty($in['gravar'])); responder(['planilha' => $r] + (!empty($in['gravar']) ? ['camp' => campResumo($k)] : [])); }
  case 'camp_auto': { require_once __DIR__ . '/campanha-lib.php'; $k = (string)($in['campanha'] ?? 'colar'); campAuto($k); responder(['camp' => campResumo($k)]); }
  case 'camp_teste': { require_once __DIR__ . '/campanha-lib.php'; responder(campTeste((string)($in['campanha'] ?? 'colar'), (string)($in['tel'] ?? ''))); }
  case 'zap_qr': { $id = (string)($in['conta'] ?? ''); $r = zapQr($id); responder(['qr' => $r, 'contas' => $contas()]); }
  case 'zap_estado': { $id = (string)($in['conta'] ?? ''); $e = zapEstado($id); responder(['estado' => $e, 'contas' => $contas()]); }
  case 'zap_historico': { $id = (string)($in['conta'] ?? ''); $r = zapHistorico($id); responder(['resultado' => $r, 'contas' => $contas()]); }
  case 'zap_sair': { zapSair((string)($in['conta'] ?? '')); responder(['contas' => $contas()]); }
}
falha('Ação desconhecida.', 400);

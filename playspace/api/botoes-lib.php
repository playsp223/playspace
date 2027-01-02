<?php
/* =====================================================================
   Play Space 5.06 — os botões com arquivo na conversa do WhatsApp (o dono: "no wpp do sistema da Duda quero upload programação do mês,
   informativo evento K-pop e botão, PDF com todas as dudinhas e botão das atividades, botão catálogo"). Cada botão guarda um arquivo
   (PDF ou imagem) e a mensagem que vai junto; o gestor sobe e troca pela própria tela. Os arquivos ficam na pasta de dados (fora do site)
   e só saem pelo endereço assinado. Trocar não apaga o arquivo anterior da pasta.
   ===================================================================== */
declare(strict_types=1);
const BT_BOTOES = ['programacao' => 'Programação do mês', 'kpop' => 'Informativo K-pop', 'kpop2' => 'Informativo K-pop', 'kpop3' => 'Informativo K-pop', /* 5.07: o K-pop guarda até 3 artes */ 'atividades' => 'Atividades', 'catalogo' => 'Catálogo'];
const BT_MAX = 15 * 1024 * 1024;
const BT_MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
function btPasta(): string { $p = pastaDados() . '/botoes'; if (!is_dir($p)) { @mkdir($p, 0700, true); @file_put_contents($p . '/index.html', ''); @file_put_contents($p . '/.htaccess', "Require all denied\n"); } return $p; }
function btQual($q): string { $q = (string)$q; if (!isset(BT_BOTOES[$q])) throw new RuntimeException('Botão não encontrado. Atualize a tela.'); return $q; }
/* o que está guardado num botão (null = ainda sem arquivo) */
function btLer(string $q): ?array {
  $c = cfg('cv_botoes', null); $x = is_array($c) ? ($c[$q] ?? null) : null;
  if (!is_array($x) || !preg_match('/^[a-z]+[23]?-[0-9a-f]{20}\.(pdf|jpg|png)$/', (string)($x['arq'] ?? '')) || !is_file(btPasta() . '/' . $x['arq'])) return null;
  return $x;
}
function btTitulo(string $q, array $x): string { return $q === 'programacao' && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string)($x['mes'] ?? '')) ? 'Programação de ' . BT_MESES[(int)substr($x['mes'], 5) - 1] : BT_BOTOES[$q]; }
function btAssina(string $arq, int $ate): string { return substr(hash_hmac('sha256', 'zap-botao|' . $arq . '|' . $ate, zapDocChave()), 0, 32); }
function btPublico(string $q): array {
  $x = btLer($q); $r = ['qual' => $q, 'nome' => BT_BOTOES[$q], 'tem' => $x !== null]; if (!$x) return $r;
  $ate = (intdiv(time(), 3600) + 13) * 3600;
  return $r + ['titulo' => btTitulo($q, $x), 'arq' => (string)$x['arq'], 'pdf' => substr((string)$x['arq'], -4) === '.pdf', 'original' => (string)$x['original'], 'tam' => (int)filesize(btPasta() . '/' . $x['arq']), 'texto' => (string)$x['texto'],
    'mes' => (string)($x['mes'] ?? ''), 'velho' => $q === 'programacao' && (string)($x['mes'] ?? '') < substr(agora(), 0, 7), 'em' => (string)$x['em'], 'por' => (string)$x['por'],
    'url' => 'api/zap-doc.php?b=' . $x['arq'] . '&x=' . $ate . '&s=' . btAssina((string)$x['arq'], $ate)];
}
function btLista(): array { return array_map('btPublico', array_keys(BT_BOTOES)); }
/* o arquivo chega em partes pequenas (a hospedagem não precisa aceitar envio grande); repetir uma parte não estraga */
function btParteArq(string $up): string { if (!preg_match('/^[A-Za-z0-9-]{8,64}$/', $up)) throw new RuntimeException('O envio do arquivo se perdeu. Escolha o arquivo de novo.'); return btPasta() . '/envio-' . $up . '.part'; }
function btParte(string $up, int $pos, string $b64): int {
  $f = btParteArq($up); $bin = base64_decode($b64, true); if ($bin === false || $bin === '') throw new RuntimeException('Uma parte do arquivo não chegou inteira. Tente de novo.');
  if ($pos === 0) foreach (glob(btPasta() . '/envio-*.part') ?: [] as $v) if ((int)@filemtime($v) < time() - 86400) @unlink($v);   /* (envios que ficaram pela metade) */
  if ($pos < 0 || $pos + strlen($bin) > BT_MAX) throw new RuntimeException('O arquivo passa de 15 MB. Salve uma versão menor e tente de novo.');
  if ($pos > (is_file($f) ? (int)filesize($f) : 0)) throw new RuntimeException('O envio do arquivo se perdeu. Escolha o arquivo de novo.');
  $h = @fopen($f, 'c+b'); if (!$h) throw new RuntimeException('Não deu para guardar o arquivo no servidor.');
  ftruncate($h, $pos); fseek($h, $pos); $n = fwrite($h, $bin); fclose($h); if ($n !== strlen($bin)) throw new RuntimeException('Não deu para guardar o arquivo no servidor.');
  clearstatcache(); return $pos + $n;
}
function btSalvar(string $q, array $in, string $por): array {
  $x = btLer($q); $up = (string)($in['up'] ?? '');
  $mes = (string)($in['mes'] ?? ''); if ($q === 'programacao') { if (!preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $mes)) throw new RuntimeException('Escolha o mês da programação.'); } else $mes = '';
  $texto = cvTxt(str_replace("\r\n", "\n", (string)($in['texto'] ?? '')), 1000);
  if ($up !== '') {
    $f = btParteArq($up); if (!is_file($f) || (int)filesize($f) !== (int)($in['tam'] ?? -1)) throw new RuntimeException('O arquivo não chegou inteiro. Tente de novo.');
    $ini = (string)file_get_contents($f, false, null, 0, 5); $ext = '';
    if (strncmp($ini, '%PDF', 4) === 0) $ext = 'pdf';
    else { $i = @getimagesize($f); $ext = $i ? (['image/jpeg' => 'jpg', 'image/png' => 'png'][(string)$i['mime']] ?? '') : ''; if ($ext !== '' && filesize($f) > 6 * 1024 * 1024) { @unlink($f); throw new RuntimeException('A imagem ficou grande demais para o WhatsApp.'); } }
    if ($ext === '') { @unlink($f); throw new RuntimeException('Este arquivo não serve. Use um PDF ou uma imagem (JPG ou PNG).'); }
    $arq = $q . '-' . bin2hex(random_bytes(10)) . '.' . $ext; if (!@rename($f, btPasta() . '/' . $arq)) throw new RuntimeException('Não deu para guardar o arquivo no servidor.');
    $x = ['arq' => $arq, 'original' => cvTxt((string)($in['original'] ?? ''), 120)];
  } elseif (!$x) throw new RuntimeException('Escolha o arquivo.');
  $c = cfg('cv_botoes', null); if (!is_array($c)) $c = [];
  $c[$q] = ['texto' => $texto, 'mes' => $mes, 'em' => agora(), 'por' => primeiroNome($por)] + $x; gravarCfg('cv_botoes', $c);
  return btPublico($q);
}
/* o nome do arquivo no WhatsApp do cliente, sem acento (vale para o PDF e para a imagem) */
function btNomeEnvio(string $q, array $x): string { return 'Play Space - ' . strtr(btTitulo($q, $x), ['ã' => 'a', 'ç' => 'c', 'á' => 'a', 'é' => 'e', 'ó' => 'o', 'ê' => 'e']) . '.' . pathinfo((string)$x['arq'], PATHINFO_EXTENSION); }
/* o PDF de um botão no formato das tabelas (zapEnviarTabela manda) */
function btTabela(string $q): ?array {
  $x = btLer($q); if (!$x) return null; $t = btTitulo($q, $x);
  return ['nome' => $t, 'legenda' => (string)$x['texto'] !== '' ? (string)$x['texto'] : $t, 'envio' => btNomeEnvio($q, $x), 'caminho' => btPasta() . '/' . $x['arq']];
}

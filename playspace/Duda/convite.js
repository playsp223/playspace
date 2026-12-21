/* Play Space 4.88: o desenho do convite das festas (as festas do botão Convite do Play Space), usado pelo app da Duda (Gerar convite, no
   alto) e pelo WhatsApp do Insta (o botão Convite em cada cliente). Escrito à mão (não é gerado pelo build). O dono: "no painel da Duda,
   ao lado do cupom mágico, pode colocar gerar convite, que lá ela tem a opção de mandar o convite do evento do K-pop, que é o que tem
   no sistema da Play". A festa K-pop fica no palco de luzes, com os lightsticks; as outras festas em tons pastéis, com balões (sem
   bandeirinhas e sem personagens). 1080 × 1350, o retrato do WhatsApp e do Instagram */
window.CONVITE = (function () {
'use strict';
const cvtTempo = m => m === 30 ? '30 minutos' : m % 60 ? Math.floor(m / 60) + (m >= 120 ? ' horas' : ' hora') + ' e meia' : m / 60 + (m === 60 ? ' hora' : ' horas');
let FONTES = null;
const CVT_DIAS = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
const CVT_MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
const cvtKpop = x => /K[\s-]?POP/i.test(String(x && x.nome || ''));
const cvtTit = t => String(t || '').replace(/\s+/g, ' ').trim().toLocaleLowerCase('pt-BR').split(' ').map((w, i) => i && /^(d[aeo]s?|e|com|n[ao]s?)$/.test(w) ? w : w.charAt(0).toLocaleUpperCase('pt-BR') + w.slice(1)).join(' ');
const cvtNome = x => /^(FESTA|EVENTO)\b/i.test(String(x.nome || '').trim()) ? cvtTit(x.nome) : 'Evento ' + cvtTit(x.nome);
const cvtLugar = x => { const n = String(x.uniNome || '').trim(); if (!n) return 'Play Space'; return /CASA\s*TO[MN]\b/i.test(n) ? cvtTit(n.replace(/CASA\s*TO[MN]\b/i, 'CASA TOM')) : 'Play Space ' + cvtTit(n.replace(/^PLAY\s*SPACE\s*/i, '')); };
const cvtDia = (x, curto) => { if (!x.data) return 'Data a confirmar'; const [a, m, d] = x.data.split('-').map(Number), w = CVT_DIAS[new Date(a, m - 1, d).getDay()];
  return curto ? w.split('-')[0] + ', ' + String(d).padStart(2, '0') + '/' + String(m).padStart(2, '0') : w.charAt(0).toUpperCase() + w.slice(1) + ', ' + d + ' de ' + CVT_MESES[m - 1]; };
const cvtH = h => { const [a, b] = String(h).split(':'); return +a + 'h' + (b && b !== '00' ? b : ''); };
const cvtHora = x => x.ini && x.fim ? 'das ' + cvtH(x.ini) + ' às ' + cvtH(x.fim) : cvtTempo(+x.min || 120) + ' de recreação';
const cvtBrl = v => 'R$ ' + (Math.abs(v - Math.round(v)) < 0.005 ? Math.round(v).toLocaleString('pt-BR') : (+v).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
const cvtTemValor = x => !!x && (+x.v > 0 || +x.v2 > 0);
const cvtPrecoTxt = x => [+x.v > 0 ? 'Convite ' + cvtBrl(+x.v) : '', +x.v2 > 0 ? (+x.v > 0 ? 'duplo' : 'Convite duplo') + ' (2 crianças) ' + cvtBrl(+x.v2) : ''].filter(Boolean).join(' · ');
const cvtTexto = x => { const k = cvtKpop(x);
  return [k ? '💜🎤 Convite Play Space 🎤💜' : '🎉 Convite Play Space 🎉', x.para ? 'Um convite especial para ' + x.para + '!' : 'Um convite especial para você!', '✨ ' + cvtNome(x) + ' ✨',
    '📅 ' + cvtDia(x) + ' · ' + cvtHora(x), '📍 ' + cvtLugar(x), x.valor && cvtTemValor(x) ? '🎟️ ' + cvtPrecoTxt(x) : '', x.msg || '', 'Garanta o seu convite na recepção do Play Space.'].filter(Boolean).join('\n'); };
const cvtArq = (x, ext) => ('Convite ' + cvtNome(x) + (x.para ? ' ' + x.para : '')).normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^A-Za-z0-9 ]+/g, ' ').replace(/\s+/g, ' ').trim() + '.' + ext;
function cvtFontes() {
  if (!FONTES) FONTES = new Promise(ok => { const l = document.createElement('link'); l.rel = 'stylesheet'; l.href = 'https://fonts.googleapis.com/css2?family=Fredoka:wght@600;700&family=Poppins:wght@700;800&family=Nunito:wght@700&display=swap';
    const carrega = () => Promise.all(['700 80px Fredoka', '600 40px Fredoka', '800 40px Poppins', '700 40px Poppins', '700 30px Nunito'].map(f => document.fonts.load(f).catch(() => null))).then(ok, ok);
    l.onload = carrega; l.onerror = () => ok(); setTimeout(ok, 6000); document.head.appendChild(l); });
  return FONTES;
}

/* ---- o desenho: 1080 × 1350 (o retrato do WhatsApp e do Instagram) ---- */
function cvtRR(g, x, y, w, h, r) { g.beginPath(); g.moveTo(x + r, y); g.arcTo(x + w, y, x + w, y + h, r); g.arcTo(x + w, y + h, x, y + h, r); g.arcTo(x, y + h, x, y, r); g.arcTo(x, y, x + w, y, r); g.closePath(); }
function cvtCoracao(g, cx, cy, r) { g.beginPath(); g.moveTo(cx, cy + r * .9); g.bezierCurveTo(cx - r * 1.5, cy - r * .1, cx - r * .75, cy - r * 1.25, cx, cy - r * .45); g.bezierCurveTo(cx + r * .75, cy - r * 1.25, cx + r * 1.5, cy - r * .1, cx, cy + r * .9); g.closePath(); }
function cvtEstrela(g, cx, cy, r, ri, n) { g.beginPath(); for (let i = 0; i < n * 2; i++) { const a = -Math.PI / 2 + i * Math.PI / n, q = i % 2 ? ri : r; g.lineTo(cx + Math.cos(a) * q, cy + Math.sin(a) * q); } g.closePath(); }
function cvtBrilho(g, cx, cy, r, cor) { g.save(); g.fillStyle = cor; g.beginPath(); g.moveTo(cx, cy - r); g.quadraticCurveTo(cx, cy, cx + r, cy); g.quadraticCurveTo(cx, cy, cx, cy + r); g.quadraticCurveTo(cx, cy, cx - r, cy); g.quadraticCurveTo(cx, cy, cx, cy - r); g.fill(); g.restore(); }
function cvtCaber(g, t, peso, max, larg, fam) { let s = max; g.font = `${peso} ${s}px ${fam}`; while (s > 14 && g.measureText(t).width > larg) { s -= 2; g.font = `${peso} ${s}px ${fam}`; } return s; }
function cvtEsp(g, t, x, y, esp) { const L = [...t], w = L.reduce((s, c) => s + g.measureText(c).width, 0) + esp * (L.length - 1); let p = x - w / 2; const al = g.textAlign; g.textAlign = 'left'; for (const c of L) { g.fillText(c, p, y); p += g.measureText(c).width + esp; } g.textAlign = al; return w; }
function cvtCastelo(g, cx, base, s, cor, luz) {   /* o castelo do Play Space (o mesmo desenho do cupom mágico) */
  g.save(); g.translate(cx, base); g.scale(s, s); g.fillStyle = cor;
  g.fillRect(-100, -70, 200, 70); for (let i = -100; i < 100; i += 25) g.fillRect(i, -82, 14, 12);
  g.fillRect(-112, -122, 46, 122); g.fillRect(66, -122, 46, 122);
  for (const x of [-89, 89]) { g.beginPath(); g.moveTo(x - 31, -122); g.lineTo(x, -178); g.lineTo(x + 31, -122); g.closePath(); g.fill(); g.fillRect(x - 1.5, -200, 3, 24); }
  g.fillRect(-34, -152, 68, 152); g.beginPath(); g.moveTo(-45, -152); g.lineTo(0, -226); g.lineTo(45, -152); g.closePath(); g.fill(); g.fillRect(-1.5, -250, 3, 26);
  g.fillStyle = luz; g.beginPath(); g.moveTo(-19, 0); g.lineTo(-19, -34); g.arc(0, -34, 19, Math.PI, 0); g.lineTo(19, 0); g.closePath(); g.fill();
  g.restore();
}
const CVT_ICS = { dia: ['M7 3v3M17 3v3M4 9h16', 'M6 5h12a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z'], hora: ['M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z', 'M12 7.5V12l3 2'],
  onde: ['M12 21s-6.5-5.8-6.5-11a6.5 6.5 0 0 1 13 0c0 5.2-6.5 11-6.5 11z', 'M12 7.6a2.4 2.4 0 1 0 0 4.8 2.4 2.4 0 0 0 0-4.8z'] };
function cvtIcone(g, k, cx, cy, tam, cor) { g.save(); g.translate(cx - tam / 2, cy - tam / 2); g.scale(tam / 24, tam / 24); g.strokeStyle = cor; g.lineWidth = 2.1; g.lineCap = g.lineJoin = 'round'; for (const d of CVT_ICS[k]) g.stroke(new Path2D(d)); g.restore(); }
function cvtLightstick(g, x, y, ang, s, cabeca, cor, rnd) {   /* o bastão de luz dos shows de K-pop: o cabo e a cabeça acesa (coração ou estrela) */
  g.save(); g.translate(x, y); g.rotate(ang); g.scale(s, s);
  const cb = g.createLinearGradient(-14, 0, 14, 0); cb.addColorStop(0, '#2A1446'); cb.addColorStop(.5, '#5B3A86'); cb.addColorStop(1, '#2A1446');
  g.fillStyle = cb; cvtRR(g, -15, 0, 30, 190, 14); g.fill(); g.fillStyle = 'rgba(255,255,255,.55)'; g.fillRect(-15, 34, 30, 6); g.fillRect(-15, 52, 30, 3);
  g.fillStyle = '#E9DDF8'; cvtRR(g, -24, -14, 48, 22, 9); g.fill();
  g.shadowColor = cor; g.shadowBlur = 60; g.fillStyle = cor;
  if (cabeca === 'c') cvtCoracao(g, 0, -62, 56); else cvtEstrela(g, 0, -66, 62, 28, 5); g.fill();
  g.shadowBlur = 0; const lz = g.createRadialGradient(-12, -78, 4, 0, -64, 60); lz.addColorStop(0, 'rgba(255,255,255,.95)'); lz.addColorStop(.45, 'rgba(255,255,255,.35)'); lz.addColorStop(1, 'rgba(255,255,255,0)');
  g.fillStyle = lz; if (cabeca === 'c') cvtCoracao(g, 0, -62, 56); else cvtEstrela(g, 0, -66, 62, 28, 5); g.fill();
  for (let i = 0; i < 5; i++) cvtBrilho(g, (rnd() - .5) * 170, -70 + (rnd() - .5) * 150, 8 + rnd() * 9, 'rgba(255,255,255,.9)');
  g.restore();
}
function cvtBalao(g, x, y, r, cor, ang) {
  g.save(); g.translate(x, y); g.rotate(ang);
  g.strokeStyle = 'rgba(120,90,140,.45)'; g.lineWidth = 2.5; g.beginPath(); g.moveTo(0, r * 1.18); g.bezierCurveTo(14, r * 1.6, -14, r * 2.1, 6, r * 2.7); g.stroke();
  const gr = g.createRadialGradient(-r * .35, -r * .45, r * .1, 0, 0, r * 1.2); gr.addColorStop(0, 'rgba(255,255,255,.85)'); gr.addColorStop(.25, cor); gr.addColorStop(1, cor);
  g.fillStyle = gr; g.beginPath(); g.ellipse(0, 0, r, r * 1.18, 0, 0, Math.PI * 2); g.fill();
  g.beginPath(); g.moveTo(-8, r * 1.16); g.lineTo(8, r * 1.16); g.lineTo(0, r * 1.3); g.closePath(); g.fill();
  g.restore();
}
function cvtDesenha(x) {
  const W = 1080, H = 1350, cv = document.createElement('canvas'); cv.width = W; cv.height = H; const g = cv.getContext('2d'), K = cvtKpop(x);
  let sem = 11; for (const ch of String(x.id) + (x.para || '') + x.nome) sem = (sem * 31 + ch.charCodeAt(0)) >>> 0; const rnd = () => ((sem = (sem * 1103515245 + 12345) >>> 0) / 4294967296);
  const P = K ? { fundo: ['#12062A', '#2F0C57', '#6A1670'], txt: '#FFFFFF', txt2: 'rgba(255,255,255,.82)', a1: '#FF5DB1', a2: '#59D9FF', a3: '#B68CFF', borda: 'rgba(255,255,255,.28)', card: 'rgba(255,255,255,.1)', cardB: 'rgba(255,255,255,.26)' }
    : { fundo: ['#FFF5F8', '#FBE9F1', '#EEE3FA'], txt: '#3A1F4A', txt2: 'rgba(58,31,74,.78)', a1: '#E0628F', a2: '#8E67D2', a3: '#D9A441', borda: 'rgba(142,103,210,.4)', card: 'rgba(255,255,255,.82)', cardB: 'rgba(142,103,210,.3)' };
  const fu = g.createLinearGradient(0, 0, 0, H); fu.addColorStop(0, P.fundo[0]); fu.addColorStop(.55, P.fundo[1]); fu.addColorStop(1, P.fundo[2]); g.fillStyle = fu; g.fillRect(0, 0, W, H);
  if (K) {   /* o palco: os feixes de luz, os brilhos coloridos e as estrelas */
    for (const [ox, dx, cor] of [[160, 520, P.a1], [400, 160, P.a2], [540, 0, P.a3], [680, -160, P.a2], [920, -520, P.a1]]) {
      const fx = g.createLinearGradient(0, 0, 0, 980); fx.addColorStop(0, cor); fx.addColorStop(1, 'rgba(0,0,0,0)');
      g.save(); g.globalAlpha = .16; g.fillStyle = fx; g.beginPath(); g.moveTo(ox - 16, -10); g.lineTo(ox + 16, -10); g.lineTo(ox + dx + 170, 980); g.lineTo(ox + dx - 170, 980); g.closePath(); g.fill(); g.restore(); }
    for (const [cx, cy, r, cor] of [[170, 1040, 420, 'rgba(255,93,177,.28)'], [930, 760, 380, 'rgba(89,217,255,.2)'], [540, 360, 460, 'rgba(182,140,255,.2)']]) {
      const rg = g.createRadialGradient(cx, cy, 0, cx, cy, r); rg.addColorStop(0, cor); rg.addColorStop(1, 'rgba(0,0,0,0)'); g.fillStyle = rg; g.fillRect(0, 0, W, H); }
    for (let i = 0; i < 90; i++) { g.fillStyle = `rgba(255,255,255,${(.25 + rnd() * .6).toFixed(2)})`; g.beginPath(); g.arc(rnd() * W, rnd() * H, .8 + rnd() * 2.4, 0, Math.PI * 2); g.fill(); }
    for (let i = 0; i < 9; i++) { const cx = 60 + rnd() * (W - 120), cy = 70 + rnd() * (H - 140); if (cx > 150 && cx < 930 && cy > 150 && cy < 1180) continue; cvtCoracao(g, cx, cy, 10 + rnd() * 10); g.fillStyle = rnd() < .5 ? P.a1 : P.a3; g.globalAlpha = .75; g.fill(); g.globalAlpha = 1; }
  } else {   /* tons pastéis: bolinhas de confete e brilhos */
    for (const [cx, cy, r, cor] of [[160, 220, 360, 'rgba(224,98,143,.14)'], [940, 1150, 420, 'rgba(142,103,210,.16)'], [900, 260, 300, 'rgba(217,164,65,.12)']]) {
      const rg = g.createRadialGradient(cx, cy, 0, cx, cy, r); rg.addColorStop(0, cor); rg.addColorStop(1, 'rgba(255,255,255,0)'); g.fillStyle = rg; g.fillRect(0, 0, W, H); }
    const CF = [P.a1, P.a2, P.a3, '#7CC4B8'];
    for (let i = 0; i < 70; i++) { const cx = rnd() * W, cy = rnd() * H; if (cx > 120 && cx < 960 && cy > 520 && cy < 1180) continue; g.fillStyle = CF[i % 4]; g.globalAlpha = .35 + rnd() * .4; g.save(); g.translate(cx, cy); g.rotate(rnd() * 3); if (i % 3) g.fillRect(-7, -3, 14, 6); else { g.beginPath(); g.arc(0, 0, 4.5, 0, Math.PI * 2); g.fill(); } g.restore(); g.globalAlpha = 1; }
  }
  g.strokeStyle = P.borda; g.lineWidth = 3; cvtRR(g, 30, 30, W - 60, H - 60, 44); g.stroke();
  g.strokeStyle = K ? 'rgba(255,93,177,.35)' : 'rgba(217,164,65,.45)'; g.lineWidth = 1.5; cvtRR(g, 44, 44, W - 88, H - 88, 34); g.stroke();
  /* os cantos de cima: os lightsticks (K-pop) ou os balões */
  if (K) { cvtLightstick(g, 150, 330, .42, .9, 'c', P.a1, rnd); cvtLightstick(g, 930, 330, -.42, .9, 'e', P.a2, rnd); }
  else { cvtBalao(g, 135, 175, 56, 'rgba(224,98,143,.85)', -.18); cvtBalao(g, 220, 250, 42, 'rgba(142,103,210,.8)', .1); cvtBalao(g, 945, 175, 56, 'rgba(217,164,65,.85)', .18); cvtBalao(g, 860, 250, 42, 'rgba(124,196,184,.85)', -.1); }
  g.textAlign = 'center'; g.textBaseline = 'alphabetic';
  /* o selo do alto */
  g.font = '700 30px Poppins, Nunito, sans-serif'; const sl = 'CONVITE ESPECIAL', slw = [...sl].reduce((s, c) => s + g.measureText(c).width, 0) + 6 * (sl.length - 1) + 76;
  g.fillStyle = K ? 'rgba(255,255,255,.12)' : 'rgba(255,255,255,.75)'; cvtRR(g, W / 2 - slw / 2, 78, slw, 60, 30); g.fill(); g.strokeStyle = K ? P.a1 : P.a3; g.lineWidth = 2.5; g.stroke();
  g.fillStyle = K ? '#FFE3F3' : P.txt; cvtEsp(g, sl, W / 2, 119, 6);
  cvtBrilho(g, W / 2 - slw / 2 - 26, 108, 13, K ? P.a2 : P.a3); cvtBrilho(g, W / 2 + slw / 2 + 26, 108, 13, K ? P.a2 : P.a3);
  /* as medidas antes de desenhar: o que tiver (para quem, o valor, o recado) fica no meio do espaço livre */
  const nm = String(x.nome || '').replace(/\s+/g, ' ').trim().toLocaleUpperCase('pt-BR'), mt = nm.match(/^((?:FESTA|EVENTO)(?:\s+(?:D[AEO]S?|NA|NO))?)\s+(.+)$/);
  const pq = mt ? mt[1] : '', gd = mt ? mt[2] : nm, gs = cvtCaber(g, gd, 700, gd.length > 9 ? 170 : 210, 700, 'Fredoka, Poppins, sans-serif');
  const L = [['dia', cvtDia(x)], ['hora', cvtHora(x).replace(/^./, c => c.toUpperCase())], ['onde', cvtLugar(x)]], RH = 90, ch = RH * L.length + 32;
  const tem$ = x.valor && cvtTemValor(x), msg = x.msg ? '“' + x.msg + '”' : '', ms = msg ? cvtCaber(g, msg, 700, 38, W - 220, 'Nunito, sans-serif') : 0;
  const alt = (x.para ? 52 : 0) + (pq ? 66 : 0) + gs * .86 + 34 + 36 + ch + (tem$ ? 136 : 0) + (ms ? 36 + ms : 0), ALTO = 168, BAIXO = 1150;
  let y = ALTO + Math.max(0, (BAIXO - ALTO - alt) * .45);
  if (x.para) { const t = 'para ' + cvtTit(x.para); g.fillStyle = K ? '#FFD6EE' : P.a1; cvtCaber(g, t, 600, 56, 600, 'Fredoka, Nunito, sans-serif'); g.fillText(t, W / 2, y + 40); y += 52; }
  /* o nome da festa: a primeira palavra pequena (FESTA, FESTA DO...) e o resto grande, em neon no K-pop */
  if (pq) { g.font = '700 48px Fredoka, Poppins, sans-serif'; g.fillStyle = K ? P.a3 : P.a2; cvtEsp(g, pq, W / 2, y + 56, 12); y += 66; }
  g.font = `700 ${gs}px Fredoka, Poppins, sans-serif`; const gy = y + gs * .86;
  if (K) {
    g.save(); g.shadowColor = P.a1; g.shadowBlur = 46; g.fillStyle = P.a1; g.fillText(gd, W / 2, gy); g.shadowBlur = 18; g.shadowColor = '#FFFFFF'; g.fillText(gd, W / 2, gy); g.restore();
    const tg = g.createLinearGradient(0, gy - gs * .8, 0, gy); tg.addColorStop(0, '#FFFFFF'); tg.addColorStop(.55, '#FFE1F2'); tg.addColorStop(1, '#FFB3DD'); g.fillStyle = tg; g.fillText(gd, W / 2, gy);
    g.lineWidth = 3; g.strokeStyle = 'rgba(255,255,255,.9)'; g.strokeText(gd, W / 2, gy);
  } else {
    g.fillStyle = 'rgba(217,164,65,.55)'; g.fillText(gd, W / 2, gy + 7);
    const tg = g.createLinearGradient(0, gy - gs * .8, 0, gy); tg.addColorStop(0, '#8E67D2'); tg.addColorStop(1, '#E0628F'); g.fillStyle = tg; g.fillText(gd, W / 2, gy);
  }
  y = gy + 34; if (K) { for (const [dx, cor] of [[-200, P.a2], [0, P.a1], [200, P.a3]]) cvtBrilho(g, W / 2 + dx, y, 14, cor); }
  else { g.fillStyle = P.a3; cvtEstrela(g, W / 2, y, 15, 6.5, 5); g.fill(); g.fillStyle = P.a1; cvtCoracao(g, W / 2 - 60, y + 2, 10); g.fill(); cvtCoracao(g, W / 2 + 60, y + 2, 10); g.fill(); }
  /* o cartão com o dia, o horário e o lugar */
  const cx0 = 130, cw = W - 260, cy0 = y + 36;
  g.save(); if (K) { g.shadowColor = 'rgba(255,93,177,.35)'; g.shadowBlur = 40; } else { g.shadowColor = 'rgba(142,103,210,.18)'; g.shadowBlur = 30; g.shadowOffsetY = 10; }
  g.fillStyle = P.card; cvtRR(g, cx0, cy0, cw, ch, 36); g.fill(); g.restore(); g.strokeStyle = P.cardB; g.lineWidth = 2; cvtRR(g, cx0, cy0, cw, ch, 36); g.stroke();
  L.forEach(([k, t], i) => { const ry = cy0 + 16 + i * RH + RH / 2, cor = [P.a1, P.a2, P.a3][i];
    if (i) { g.strokeStyle = P.cardB; g.lineWidth = 1.5; g.beginPath(); g.moveTo(cx0 + 36, ry - RH / 2); g.lineTo(cx0 + cw - 36, ry - RH / 2); g.stroke(); }
    g.fillStyle = cor; g.beginPath(); g.arc(cx0 + 72, ry, 32, 0, Math.PI * 2); g.fill(); cvtIcone(g, k, cx0 + 72, ry, 36, '#FFFFFF');
    g.textAlign = 'left'; g.fillStyle = P.txt; cvtCaber(g, t, 700, 42, cw - 156, 'Poppins, Nunito, sans-serif'); g.fillText(t, cx0 + 124, ry + 14); g.textAlign = 'center'; });
  y = cy0 + ch;
  /* o valor: um bilhetinho para cada (1 criança e o duplo) */
  if (tem$) {
    const T = [+x.v > 0 ? ['1 criança', cvtBrl(+x.v)] : null, +x.v2 > 0 ? ['Duplo · 2 crianças', cvtBrl(+x.v2)] : null].filter(Boolean), tw = T.length > 1 ? 380 : 440, gap = 28, tot = T.length * tw + (T.length - 1) * gap, ty = y + 28;
    T.forEach(([r, v], i) => { const tx = W / 2 - tot / 2 + i * (tw + gap);
      const bg = g.createLinearGradient(tx, 0, tx + tw, 0); if (K) { bg.addColorStop(0, i ? '#5C2FB0' : '#C2358D'); bg.addColorStop(1, i ? '#3A86D9' : '#8A3FD0'); } else { bg.addColorStop(0, i ? '#F3E9FB' : '#FFF3D9'); bg.addColorStop(1, i ? '#E6D8F8' : '#FBE6B8'); }
      g.save(); g.shadowColor = K ? 'rgba(0,0,0,.35)' : 'rgba(150,110,60,.18)'; g.shadowBlur = 20; g.shadowOffsetY = 6; g.fillStyle = bg; cvtRR(g, tx, ty, tw, 108, 26); g.fill(); g.restore();
      g.save(); g.setLineDash([7, 7]); g.strokeStyle = K ? 'rgba(255,255,255,.45)' : 'rgba(142,103,210,.4)'; g.lineWidth = 2; cvtRR(g, tx + 9, ty + 9, tw - 18, 90, 19); g.stroke(); g.restore();
      g.fillStyle = K ? 'rgba(255,255,255,.88)' : P.txt2; g.font = '700 26px Nunito, sans-serif'; g.fillText(r, tx + tw / 2, ty + 42);
      g.fillStyle = K ? '#FFFFFF' : P.txt; g.font = '800 44px Poppins, Nunito, sans-serif'; g.fillText(v, tx + tw / 2, ty + 88); });
    y = ty + 108;
  }
  /* o recado */
  if (ms) { g.fillStyle = K ? '#FFE3F3' : P.a1; g.font = `700 ${ms}px Nunito, sans-serif`; g.fillText(msg, W / 2, y + 26 + ms); y += 36 + ms; }
  /* o pé: onde garantir e o castelo do Play Space */
  g.fillStyle = P.txt2; g.font = '700 31px Nunito, sans-serif'; g.fillText('Garanta o seu convite na recepção do Play Space', W / 2, Math.max(y + 50, H - 150));
  g.font = '800 40px Poppins, Nunito, sans-serif'; const pw = [...'PLAY SPACE'].reduce((s, c) => s + g.measureText(c).width, 0) + 8 * 9, bx = W / 2 - (pw + 66) / 2;
  cvtCastelo(g, bx + 26, H - 86, .2, K ? '#FFFFFF' : P.a2, K ? P.fundo[1] : '#FFFFFF');
  g.fillStyle = K ? '#FFFFFF' : P.txt; g.textAlign = 'left'; let q = bx + 66; for (const c of 'PLAY SPACE') { g.fillText(c, q, H - 88); q += g.measureText(c).width + 8; } g.textAlign = 'center';
  return cv;
}

/* desenha depois de as letras chegarem; devolve o canvas */
async function desenhar(x) { await cvtFontes(); return cvtDesenha(x); }
return { desenhar, fontes: cvtFontes, kpop: cvtKpop, tit: cvtTit, nome: cvtNome, lugar: cvtLugar, dia: cvtDia, hora: cvtHora, brl: cvtBrl, temValor: cvtTemValor, preco: cvtPrecoTxt, texto: cvtTexto, arquivo: cvtArq, meses: CVT_MESES };
})();

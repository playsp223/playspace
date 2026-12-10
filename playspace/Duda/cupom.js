/* Gerado por tools/build_playspace.py a partir de src/playspace.html: o desenho do cupom mágico, o mesmo do Play Space. Não edite aqui. */
window.CUPOM_DESENHO = (function () {
'use strict';
const MAI = t => String(t == null ? '' : t).replace(/\s+/g, ' ').trim().toLocaleUpperCase('pt-BR');
const primeiro = n => String(n || '').trim().split(' ')[0];
const cmagTempo = m => m === 30 ? '30 minutos' : m % 60 ? Math.floor(m / 60) + (m >= 120 ? ' horas' : ' hora') + ' e meia' : m / 60 + (m === 60 ? ' hora' : ' horas');
const cmagData = s => s ? s.slice(8, 10) + '/' + s.slice(5, 7) + '/' + s.slice(0, 4) : '';
/* (4.37: daqui até o @cupom-desenho-fim, o build copia para o app da Duda: playspace/Duda/cupom.js) */
/* ---- o desenho: o bilhete dourado (1600 × 720), recortado (4.32: sem o céu roxo em volta). 4.31 (o dono: "quero um cupom mais rico,
   mais mágico, mais dourado ... umas bordas arredondadas ... algo incrível"): o ouro com relevo (claro em cima, mais escuro embaixo, o brilho
   de metal), o desenho fino de nota de dinheiro ao fundo, a moldura de pérolas com arabescos nos cantos, os cantos bem arredondados, o título
   em letra de convite, a fita roxa com o tempo, a varinha com a estrela e o pó de fada, o selo dourado com o castelo no canhoto e o código
   numa placa escura com letras de ouro ---- */
function cmagCastelo(g, cx, base, s, cor, luz) {
  g.save(); g.translate(cx, base); g.scale(s, s); g.fillStyle = cor;
  g.fillRect(-100, -70, 200, 70); for (let i = -100; i < 100; i += 25) g.fillRect(i, -82, 14, 12);
  g.fillRect(-112, -122, 46, 122); g.fillRect(66, -122, 46, 122);
  for (const x of [-89, 89]) { g.beginPath(); g.moveTo(x - 31, -122); g.lineTo(x, -178); g.lineTo(x + 31, -122); g.closePath(); g.fill(); g.fillRect(x - 1.5, -200, 3, 24); g.beginPath(); g.moveTo(x + 1.5, -200); g.lineTo(x + 22, -193); g.lineTo(x + 1.5, -186); g.closePath(); g.fill(); }
  g.fillRect(-34, -152, 68, 152); g.beginPath(); g.moveTo(-45, -152); g.lineTo(0, -226); g.lineTo(45, -152); g.closePath(); g.fill();
  g.fillRect(-1.5, -256, 3, 32); g.beginPath(); g.moveTo(1.5, -256); g.lineTo(30, -247); g.lineTo(1.5, -238); g.closePath(); g.fill();
  g.fillStyle = luz; g.beginPath(); g.moveTo(-19, 0); g.lineTo(-19, -34); g.arc(0, -34, 19, Math.PI, 0); g.lineTo(19, 0); g.closePath(); g.fill();
  for (const [x, y] of [[-89, -96], [89, -96], [0, -112]]) { g.beginPath(); g.moveTo(x - 7, y + 12); g.lineTo(x - 7, y); g.arc(x, y, 7, Math.PI, 0); g.lineTo(x + 7, y + 12); g.closePath(); g.fill(); }
  g.restore();
}
function cmagBilhete(x) {
  const W = 1600, H = 720, SX = 1140, R = 66, N = 46, cv = document.createElement('canvas'); cv.width = W; cv.height = H; const g = cv.getContext('2d'), cx = SX / 2, sx = (SX + W) / 2;
  const TINTA = '#3d2204', TINTA2 = '#5a3306', ROXO = '#4a1a80', ROXO2 = '#250a45';
  let semente = 7; for (const ch of x.codigo || '') semente = (semente * 31 + ch.charCodeAt(0)) >>> 0; const rnd = () => ((semente = (semente * 1103515245 + 12345) >>> 0) / 4294967296);
  const forma = () => { g.beginPath(); g.moveTo(R, 0); g.lineTo(SX - N, 0); g.arc(SX, 0, N, Math.PI, 0, true); g.lineTo(W - R, 0); g.quadraticCurveTo(W, 0, W, R); g.lineTo(W, H - R); g.quadraticCurveTo(W, H, W - R, H); g.lineTo(SX + N, H); g.arc(SX, H, N, 0, Math.PI, true); g.lineTo(R, H); g.quadraticCurveTo(0, H, 0, H - R); g.lineTo(0, R); g.quadraticCurveTo(0, 0, R, 0); g.closePath(); };
  const caber = (t, f, max, px) => { let k = px; do { g.font = f.replace('#', k); if (g.measureText(t).width <= max) break; k -= 2; } while (k > 12); return k; };
  const espacado = (t, x0, y, ls) => { const L = [...t], w = L.reduce((s, ch) => s + g.measureText(ch).width, 0) + ls * (L.length - 1); let p = x0 - w / 2; g.textAlign = 'left'; for (const ch of L) { g.fillText(ch, p, y); p += g.measureText(ch).width + ls; } g.textAlign = 'center'; };
  const brilho = (bx, by, r, cor, luz) => { g.save(); if (luz) { g.shadowColor = luz; g.shadowBlur = r * 1.6; } g.beginPath(); g.moveTo(bx, by - r); g.quadraticCurveTo(bx, by, bx + r, by); g.quadraticCurveTo(bx, by, bx, by + r); g.quadraticCurveTo(bx, by, bx - r, by); g.quadraticCurveTo(bx, by, bx, by - r); g.fillStyle = cor; g.fill(); g.restore(); };
  const quadro = (x0, y0, x1, y1, r) => { g.beginPath(); g.moveTo(x0 + r, y0); g.arcTo(x1, y0, x1, y1, r); g.arcTo(x1, y1, x0, y1, r); g.arcTo(x0, y1, x0, y0, r); g.arcTo(x0, y0, x1, y0, r); g.closePath(); };
  const ouro = (y0, y1) => { const t = g.createLinearGradient(0, y0, 0, y1); [[0, '#fff6cf'], [0.38, '#f6d677'], [0.55, '#d39a2c'], [0.78, '#f8e08f'], [1, '#c48a22']].forEach(([o, c]) => t.addColorStop(o, c)); return t; };
  const estrela = (X, Y, r, fill, stroke, lw) => { g.beginPath(); for (let i = 0; i < 10; i++) { const a = -Math.PI / 2 + i * Math.PI / 5, rr = i % 2 ? r * 0.46 : r; g.lineTo(X + rr * Math.cos(a), Y + rr * Math.sin(a)); } g.closePath(); g.fillStyle = fill; g.fill(); if (stroke) { g.strokeStyle = stroke; g.lineWidth = lw || 3; g.lineJoin = 'round'; g.stroke(); } };
  /* o arabesco do canto (desenhado no canto de cima, à esquerda; sx/sy viram para os outros cantos) */
  const voluta = (X, Y, ex, ey, s) => { g.save(); g.translate(X, Y); g.scale(ex * s, ey * s); g.strokeStyle = TINTA; g.lineWidth = 3.4 / s; g.lineCap = 'round'; g.lineJoin = 'round';
    g.beginPath(); g.moveTo(6, 92); g.bezierCurveTo(6, 40, 40, 6, 92, 6); g.stroke();
    g.beginPath(); g.moveTo(92, 6); g.bezierCurveTo(124, 6, 132, 34, 112, 40); g.bezierCurveTo(98, 44, 94, 28, 106, 26); g.stroke();
    g.beginPath(); g.moveTo(6, 92); g.bezierCurveTo(6, 124, 34, 132, 40, 112); g.bezierCurveTo(44, 98, 28, 94, 26, 106); g.stroke();
    g.beginPath(); g.moveTo(22, 58); g.bezierCurveTo(26, 36, 36, 26, 58, 22); g.stroke();
    g.fillStyle = TINTA; g.beginPath(); g.moveTo(34, 20); g.lineTo(40, 34); g.lineTo(34, 48); g.lineTo(28, 34); g.closePath(); g.save(); g.translate(0, 0); g.restore();
    g.beginPath(); g.arc(30, 30, 6, 0, Math.PI * 2); g.fill(); g.restore(); };
  /* o desenho fino de nota de dinheiro (rosetas) */
  const roseta = (ox, oy, r0, amp, n, k, ach) => { for (let j = 0; j < k; j++) { g.beginPath(); for (let i = 0; i <= 900; i++) { const t = i / 900 * Math.PI * 2, r = r0 + amp * Math.sin(n * t + j * Math.PI * 2 / k); const px = ox + r * Math.cos(t), py = oy + r * Math.sin(t) * ach; if (i) g.lineTo(px, py); else g.moveTo(px, py); } g.stroke(); } };

  g.save(); forma(); g.clip();
  /* 1. o ouro: metal na diagonal, com volume (claro em cima, mais fundo embaixo) */
  const lg = g.createLinearGradient(0, 0, W, H); [[0, '#7c4b0b'], [0.1, '#bf8420'], [0.24, '#f4d272'], [0.36, '#fff4c6'], [0.48, '#efc456'], [0.6, '#b9801c'], [0.74, '#f6d987'], [0.88, '#e0ad44'], [1, '#8a560d']].forEach(([o, c]) => lg.addColorStop(o, c)); g.fillStyle = lg; g.fillRect(0, 0, W, H);
  const vg = g.createLinearGradient(0, 0, 0, H); vg.addColorStop(0, 'rgba(255,251,228,.42)'); vg.addColorStop(0.42, 'rgba(255,251,228,0)'); vg.addColorStop(0.75, 'rgba(110,62,6,.06)'); vg.addColorStop(1, 'rgba(96,52,4,.32)'); g.fillStyle = vg; g.fillRect(0, 0, W, H);
  /* 2. a luz atrás do título e os raios */
  const hg = g.createRadialGradient(cx, 220, 20, cx, 220, 560); hg.addColorStop(0, 'rgba(255,253,236,.75)'); hg.addColorStop(0.45, 'rgba(255,246,200,.22)'); hg.addColorStop(1, 'rgba(255,246,200,0)'); g.fillStyle = hg; g.fillRect(0, 0, SX, H);
  g.save(); g.translate(cx, 220); for (let i = 0; i < 48; i++) { g.rotate(Math.PI / 24); if (i % 2) continue; g.beginPath(); g.moveTo(0, 0); g.lineTo(1300, -46); g.lineTo(1300, 46); g.closePath(); g.fillStyle = 'rgba(255,250,228,.09)'; g.fill(); } g.restore();
  /* 3. o desenho fino de nota de dinheiro */
  g.save(); g.lineWidth = 1; g.strokeStyle = 'rgba(112,66,8,.075)'; roseta(cx, 360, 318, 18, 26, 22, 0.56); roseta(cx, 360, 448, 14, 34, 18, 0.62);
  g.strokeStyle = 'rgba(112,66,8,.11)'; roseta(sx, 222, 150, 10, 20, 16, 1); g.restore();
  /* 4. o brilho do metal: pontinhos claros e escuros, e as faixas de luz */
  for (let i = 0; i < 2600; i++) { const px = rnd() * W, py = rnd() * H, cl = rnd() < 0.55; g.fillStyle = cl ? `rgba(255,252,232,${0.12 + rnd() * 0.3})` : `rgba(100,58,6,${0.05 + rnd() * 0.12})`; g.fillRect(px, py, 1.6 + rnd() * 1.6, 1.6 + rnd() * 1.6); }
  for (const [x0, w, a] of [[250, 120, 0.2], [420, 34, 0.16], [990, 160, 0.12], [1430, 80, 0.2]]) { g.beginPath(); g.moveTo(x0, 0); g.lineTo(x0 + w, 0); g.lineTo(x0 + w - 380, H); g.lineTo(x0 - 380, H); g.closePath(); g.fillStyle = `rgba(255,255,255,${a})`; g.fill(); }
  /* 5. as molduras: a linha grossa, as pérolas, a linha fina e os arabescos */
  const moldura = (x0, x1, s) => { g.strokeStyle = TINTA; g.lineWidth = 4.5; quadro(x0 + 24, 24, x1 - 24, H - 24, 44); g.stroke();
    g.save(); g.setLineDash([0, 15]); g.lineCap = 'round'; g.lineWidth = 6.5; g.strokeStyle = 'rgba(61,34,4,.82)'; quadro(x0 + 35, 35, x1 - 35, H - 35, 36); g.stroke(); g.restore();
    g.lineWidth = 1.6; g.strokeStyle = TINTA; quadro(x0 + 46, 46, x1 - 46, H - 46, 28); g.stroke();
    voluta(x0 + 54, 54, 1, 1, s); voluta(x1 - 54, 54, -1, 1, s); voluta(x0 + 54, H - 54, 1, -1, s); voluta(x1 - 54, H - 54, -1, -1, s); };
  moldura(0, SX, 0.82); moldura(SX, W, 0.5);
  /* 6. o picote entre o bilhete e o canhoto */
  g.save(); g.setLineDash([0, 22]); g.lineCap = 'round'; g.lineWidth = 9; g.strokeStyle = 'rgba(61,34,4,.6)'; g.beginPath(); g.moveTo(SX, N + 20); g.lineTo(SX, H - N - 16); g.stroke(); g.restore();

  /* ===== o bilhete ===== */
  g.textAlign = 'center'; g.textBaseline = 'alphabetic';
  g.fillStyle = TINTA2; g.font = '700 30px Cinzel, Georgia, serif'; espacado('PLAY SPACE', cx, 112, 13);
  estrela(cx - 190, 101, 11, TINTA2); estrela(cx + 190, 101, 11, TINTA2);
  /* o pó de fada atrás do título (uma curva de pontinhos que saem da varinha) */
  { const P = [[1006, 158], [820, 92], [380, 120], [190, 230]], pt = t => { const u = 1 - t; return [0, 1].map(k => u * u * u * P[0][k] + 3 * u * u * t * P[1][k] + 3 * u * t * t * P[2][k] + t * t * t * P[3][k]); };
    g.save(); g.shadowColor = 'rgba(255,255,236,.95)'; g.shadowBlur = 12;
    for (let i = 0; i < 70; i++) { const t = i / 70, [px, py] = pt(t), r = 6.5 * (1 - t) + 1.4, dx = (rnd() - 0.5) * 26 * (0.3 + t), dy = (rnd() - 0.5) * 26 * (0.3 + t); g.globalAlpha = 0.95 - t * 0.55; g.beginPath(); g.arc(px + dx, py + dy, r * (0.5 + rnd() * 0.6), 0, Math.PI * 2); g.fillStyle = '#fffdf0'; g.fill(); }
    g.globalAlpha = 1; g.restore();
    for (const t of [0.12, 0.3, 0.52, 0.74]) { const [px, py] = pt(t); brilho(px, py + 4, 15 - t * 10, '#fffdf0', 'rgba(255,255,230,.95)'); } }
  /* o título: letra de convite, com relevo (a luz embaixo, a sombra, o degradê escuro) */
  const tit = 'Cupom Mágico', ft = caber(tit, '400 #px "Great Vibes", "Brush Script MT", cursive', 780, 168);
  g.save(); g.shadowColor = 'rgba(60,30,0,.35)'; g.shadowBlur = 14; g.shadowOffsetY = 6; g.fillStyle = 'rgba(255,248,214,.95)'; g.fillText(tit, cx, 276 + 4); g.restore();
  const tg = g.createLinearGradient(0, 276 - ft * 0.75, 0, 276 + ft * 0.2); tg.addColorStop(0, '#8a5310'); tg.addColorStop(0.55, '#4a2704'); tg.addColorStop(1, '#2c1502'); g.fillStyle = tg; g.fillText(tit, cx, 276);
  /* a varinha com a estrela */
  { const [ax, ay, bx, by] = [1072, 262, 1006, 158]; g.save(); g.lineCap = 'round'; g.strokeStyle = TINTA; g.lineWidth = 11; g.beginPath(); g.moveTo(ax, ay); g.lineTo(bx, by); g.stroke();
    g.strokeStyle = '#f9e3a0'; g.lineWidth = 3; g.beginPath(); g.moveTo(ax - 3, ay - 2); g.lineTo(bx + 4, by + 8); g.stroke();
    for (const t of [0.16, 0.26]) { const px = ax + (bx - ax) * t, py = ay + (by - ay) * t; g.strokeStyle = '#fff4c6'; g.lineWidth = 4; g.beginPath(); g.moveTo(px - 8, py + 5); g.lineTo(px + 8, py - 5); g.stroke(); }
    g.shadowColor = 'rgba(255,250,215,1)'; g.shadowBlur = 26; estrela(bx, by, 30, ouro(by - 30, by + 30), TINTA, 3.5); g.restore();
    for (const [dx, dy, r] of [[-44, -26, 11], [30, -40, 9], [42, 10, 7], [-14, -52, 6]]) brilho(bx + dx, by + dy, r, '#fffdf0', 'rgba(255,255,230,.95)'); }
  /* o enfeite embaixo do título */
  g.strokeStyle = TINTA2; g.lineWidth = 2.5; g.beginPath(); g.moveTo(cx - 290, 322); g.lineTo(cx - 34, 322); g.moveTo(cx + 34, 322); g.lineTo(cx + 290, 322); g.stroke();
  for (const d of [-290, 290]) { g.fillStyle = TINTA2; g.beginPath(); g.arc(cx + d, 322, 4.5, 0, Math.PI * 2); g.fill(); }
  estrela(cx, 322, 17, TINTA2);
  /* a fita roxa com o tempo */
  { const y = 398, h = 78, l1 = 'Vale ' + cmagTempo(x.min) + ' de brincadeira grátis'; const fs = caber(l1, '700 #px "Zilla Slab", Georgia, serif', 740, 46); const w = Math.min(860, g.measureText(l1).width + 120), x0 = cx - w / 2, x1 = cx + w / 2, b = 18, p = 72, f = 26;
    g.fillStyle = ROXO2; for (const s of [-1, 1]) { const e = s < 0 ? x0 : x1; g.beginPath(); g.moveTo(e - s * 6, y - h / 2 + b); g.lineTo(e + s * p, y - h / 2 + b); g.lineTo(e + s * (p - f), y + b); g.lineTo(e + s * p, y + h / 2 + b); g.lineTo(e - s * 6, y + h / 2 + b); g.closePath(); g.fill(); }
    g.fillStyle = '#14041f'; for (const s of [-1, 1]) { const e = s < 0 ? x0 : x1; g.beginPath(); g.moveTo(e, y + h / 2); g.lineTo(e + s * 26, y + h / 2); g.lineTo(e + s * 26, y + h / 2 + b); g.closePath(); g.fill(); }
    g.save(); g.shadowColor = 'rgba(40,10,60,.45)'; g.shadowBlur = 16; g.shadowOffsetY = 6; const rg = g.createLinearGradient(0, y - h / 2, 0, y + h / 2); rg.addColorStop(0, '#6d34b3'); rg.addColorStop(0.45, ROXO); rg.addColorStop(1, '#2e0d57'); g.fillStyle = rg; g.fillRect(x0, y - h / 2, w, h); g.restore();
    g.fillStyle = 'rgba(255,255,255,.12)'; g.fillRect(x0, y - h / 2, w, h * 0.42);
    g.strokeStyle = '#f2cd68'; g.lineWidth = 2.5; for (const yy of [y - h / 2 + 8, y + h / 2 - 8]) { g.beginPath(); g.moveTo(x0 + 6, yy); g.lineTo(x1 - 6, yy); g.stroke(); }
    g.font = `700 ${fs}px "Zilla Slab", Georgia, serif`; g.fillStyle = 'rgba(20,4,32,.55)'; g.fillText(l1, cx, y + fs * 0.36 + 3); g.fillStyle = ouro(y - fs * 0.5, y + fs * 0.4); g.fillText(l1, cx, y + fs * 0.36); }
  /* para quem, o recado e o prazo */
  const nm = 'Para ' + MAI(x.para); caber(nm, '700 #px Cinzel, Georgia, serif', 900, 44); g.fillStyle = TINTA; g.fillText(nm, cx, 494);
  if (x.msg) { g.font = 'italic 700 30px "Zilla Slab", Georgia, serif'; g.fillStyle = TINTA2; const P = String(x.msg).split(/\s+/), L = []; let t = ''; for (const p of P) { const n = t ? t + ' ' + p : p; if (g.measureText(n).width > 900 && t) { L.push(t); t = p; } else t = n; } if (t) L.push(t);
    L.slice(0, 2).forEach((s, i) => g.fillText(i === 1 && L.length > 2 ? s + '…' : s, cx, 550 + i * 38)); }
  else { g.strokeStyle = TINTA2; g.lineWidth = 2; g.beginPath(); g.moveTo(cx - 150, 560); g.lineTo(cx - 40, 560); g.moveTo(cx + 40, 560); g.lineTo(cx + 150, 560); g.stroke(); for (const d of [-22, 0, 22]) estrela(cx + d, 560, d ? 7 : 11, TINTA2); }   /* sem recado: um enfeite no lugar */
  caber('x', '800 #px Nunito', 1, 21); g.font = '800 21px Nunito, Arial, sans-serif'; g.fillStyle = TINTA; g.fillText((x.vale_ate ? 'Válido até ' + cmagData(x.vale_ate) : 'Sem prazo de validade') + '  ·  vale uma entrada  ·  mostre o código na recepção', cx, 652);
  for (const [bx, by, br] of [[110, 150, 15], [140, 560, 12], [1030, 560, 14], [214, 330, 9], [930, 330, 9]]) brilho(bx, by, br, '#fffdf0', 'rgba(255,255,230,.9)');

  /* ===== o canhoto: o selo dourado com o castelo e o código ===== */
  { const X = sx, Y = 222, r = 120, n = 28;
    g.save(); g.shadowColor = 'rgba(70,36,2,.45)'; g.shadowBlur = 18; g.shadowOffsetY = 8; g.beginPath(); g.arc(X, Y, r - 8, 0, Math.PI * 2); for (let i = 0; i < n; i++) { const a = i / n * Math.PI * 2; g.moveTo(X + (r - 8) * Math.cos(a) + 13, Y + (r - 8) * Math.sin(a)); g.arc(X + (r - 8) * Math.cos(a), Y + (r - 8) * Math.sin(a), 13, 0, Math.PI * 2); }
    const sg = g.createRadialGradient(X - r * 0.35, Y - r * 0.4, 8, X, Y, r); sg.addColorStop(0, '#fff6cf'); sg.addColorStop(0.35, '#f2ca5e'); sg.addColorStop(0.75, '#c48719'); sg.addColorStop(1, '#8c570e'); g.fillStyle = sg; g.fill(); g.restore();
    g.strokeStyle = TINTA; g.lineWidth = 3; g.beginPath(); g.arc(X, Y, r - 20, 0, Math.PI * 2); g.stroke(); g.lineWidth = 1.4; g.beginPath(); g.arc(X, Y, r - 26, 0, Math.PI * 2); g.stroke();
    g.lineWidth = 3; g.beginPath(); g.arc(X, Y, r - 62, 0, Math.PI * 2); g.stroke();
    const ig = g.createRadialGradient(X - 20, Y - 26, 4, X, Y, r - 62); ig.addColorStop(0, '#fbe39a'); ig.addColorStop(1, '#d9a23a'); g.fillStyle = ig; g.beginPath(); g.arc(X, Y, r - 64, 0, Math.PI * 2); g.fill();
    /* o texto em volta do selo */
    g.font = '700 17px Cinzel, Georgia, serif'; g.fillStyle = TINTA; g.textBaseline = 'middle'; const T = [...'USO ÚNICO • VALE UMA ENTRADA • PLAY SPACE • '], ws = T.map(ch => g.measureText(ch).width), extra = (Math.PI * 2 * (r - 44) - ws.reduce((a, b) => a + b, 0)) / T.length;
    g.save(); g.translate(X, Y); let a = -Math.PI / 2 - (ws[0] + extra) / 2 / (r - 44) * 0; for (let i = 0; i < T.length; i++) { const w = ws[i] + extra; a += w / 2 / (r - 44); g.save(); g.rotate(a + Math.PI / 2); g.fillText(T[i], 0, -(r - 44)); g.restore(); a += w / 2 / (r - 44); } g.restore(); g.textBaseline = 'alphabetic';
    cmagCastelo(g, X, Y + 42, 0.33, TINTA, '#fff1bd'); }
  g.fillStyle = TINTA2; g.font = '700 23px Cinzel, Georgia, serif'; espacado('SEU CÓDIGO', sx, 400, 7);
  { const x0 = sx - 182, x1 = sx + 182, y0 = 420, y1 = 508; g.save(); g.shadowColor = 'rgba(50,25,0,.45)'; g.shadowBlur = 16; g.shadowOffsetY = 6; const pg = g.createLinearGradient(0, y0, 0, y1); pg.addColorStop(0, '#4a2a0a'); pg.addColorStop(1, '#1f0f02'); g.fillStyle = pg; quadro(x0, y0, x1, y1, 22); g.fill(); g.restore();
    g.strokeStyle = '#f2cd68'; g.lineWidth = 3; quadro(x0 + 6, y0 + 6, x1 - 6, y1 - 6, 17); g.stroke();
    const fc = caber(x.codigo, '800 #px Poppins, Arial, sans-serif', 318, 44); g.textBaseline = 'middle'; g.fillStyle = ouro((y0 + y1) / 2 - fc * 0.45, (y0 + y1) / 2 + fc * 0.45); g.fillText(x.codigo, sx, (y0 + y1) / 2 + 2); g.textBaseline = 'alphabetic'; }
  g.fillStyle = TINTA2; g.font = '800 22px Nunito, Arial, sans-serif'; g.fillText('Mostre na recepção', sx, 556);
  g.font = 'italic 700 24px "Zilla Slab", Georgia, serif'; g.fillText('com carinho, ' + primeiro(x.criado_por || ''), sx, 600);
  g.restore();
  /* a borda com relevo: a luz por dentro e o contorno escuro por fora */
  g.save(); forma(); g.clip(); g.strokeStyle = 'rgba(255,247,206,.75)'; g.lineWidth = 12; forma(); g.stroke(); g.restore();
  g.save(); forma(); g.strokeStyle = '#6e3f06'; g.lineWidth = 5; g.stroke(); g.restore();
  return cv;
}
async function cmagComposto(x, transp, pastel) {   /* 4.32 (o dono: "consigo mandar ele já recortado? ... eu não quero essas bordas"): só o bilhete, sem o céu roxo em volta.
     transp: o recorte com o fundo transparente (a prévia na tela). Sem ele, o que vai para o cliente: o WhatsApp troca o transparente por preto
     (Android e computador) ou branco (iPhone), então o lado de fora dos cantos arredondados é branco, como um bilhete recortado no papel */
  try { await Promise.all(['400 100px "Great Vibes"', '700 40px Cinzel', '700 50px "Zilla Slab"', 'italic 700 30px "Zilla Slab"', '800 40px Poppins', '800 40px Nunito', '700 22px Nunito'].map(f => document.fonts.load(f))); } catch (e) { }
  const b = cmagBilhete(x); if (pastel) cmagPastel(b); return transp ? b : cmagNoBranco(b);
}
/* 4.37 (o dono, no app da Duda: "mude dourado, achei dourado muito pá. Coloca um dourado mais pastel, algo que combine com a estética
   dela"): o mesmo bilhete em tons pastel. O ouro fica mais claro e mais suave (champanhe) e a fita roxa vira rosa-framboesa, a cor da
   Duda; o que é escuro (as letras, a moldura, a placa do código) quase não muda, para ler bem */
function cmagPastel(cv) { const g = cv.getContext('2d'), D = g.getImageData(0, 0, cv.width, cv.height), p = D.data;
  const canal = (a, b, t) => { if (t < 0) t += 1; if (t > 1) t -= 1; return t < 1 / 6 ? a + (b - a) * 6 * t : t < 1 / 2 ? b : t < 2 / 3 ? a + (b - a) * (2 / 3 - t) * 6 : a; };
  for (let i = 0; i < p.length; i += 4) { if (!p[i + 3]) continue; const r = p[i] / 255, v = p[i + 1] / 255, b = p[i + 2] / 255, mx = Math.max(r, v, b), mn = Math.min(r, v, b), dd = mx - mn;
    let h = 0, sa = 0, l = (mx + mn) / 2; if (dd > 1e-6) { sa = l > 0.5 ? dd / (2 - mx - mn) : dd / (mx + mn); h = (mx === r ? (v - b) / dd + (v < b ? 6 : 0) : mx === v ? (b - r) / dd + 2 : (r - v) / dd + 4) / 6; }
    if (h > 0.64 && h < 0.86 && sa > 0.12) { h = 0.96; sa *= 0.95; if (l < 0.6) l += (0.45 - l) * 0.35; }   /* o roxo da fita vira rosa-framboesa */
    const k = l < 0.28 ? 0 : l > 0.6 ? 1 : (l - 0.28) / 0.32; sa *= 0.9 - 0.3 * k; l += (1 - l) * 0.32 * k;
    if (sa < 1e-6) { p[i] = p[i + 1] = p[i + 2] = Math.round(l * 255); continue; } const q = l < 0.5 ? l * (1 + sa) : l + sa - l * sa, a = 2 * l - q;
    p[i] = Math.round(canal(a, q, h + 1 / 3) * 255); p[i + 1] = Math.round(canal(a, q, h) * 255); p[i + 2] = Math.round(canal(a, q, h - 1 / 3) * 255); }
  g.putImageData(D, 0, 0); return cv; }
function cmagNoBranco(b) { const M = 10, cv = document.createElement('canvas'); cv.width = b.width + 2 * M; cv.height = b.height + 2 * M; const g = cv.getContext('2d');
  g.fillStyle = '#ffffff'; g.fillRect(0, 0, cv.width, cv.height); g.drawImage(b, M, M); return cv; }
return { composto: cmagComposto, noBranco: cmagNoBranco, pastel: cmagPastel };
})();

/* Play Space 3.61 (Finanças): quatro pedidos do dono (04/12) para as contas a pagar.
   - "Anexar Excel" (Contas a pagar): a planilha das contas atualiza o sistema. Vale a planilha baixada aqui ("Baixar em Excel", com o
     código de cada conta) ou uma qualquer com as colunas de costume (vencimento, fornecedor, descrição, valor, situação, empresa...).
     A conta que já está no sistema é atualizada (o valor, o vencimento, paga...); a nova entra; nada é duplicado nem apagado. Antes de
     gravar, a prévia mostra o que vai mudar, linha a linha.
   - "Dividir entre as empresas": uma conta paga por mais de uma empresa (Morumbi, Anália Franco, Escritório...), cada parte com o seu
     segmento e o seu valor (ou a %). Cada parte vira uma conta (o relatório e o custo de cada empresa contam certo); pagar paga as partes
     juntas; o comprovante é um só para a conta inteira.
   - O comprovante com um toque: "📎 Anexar comprovante" na própria linha da lista (sem abrir a conta) e na folha de Pagar.
   - "Custos por empresa": o custo de cada empresa e dos seus segmentos (Play, Casa Tom, Festas...), com os centros de custo.
   Usa o que gestao.js, gestao2.js e comprovantes.js já têm ($, $$, esc, brl, api, aviso, kpi, gFolha, lerXlsx, gXlsx, GS...). */
'use strict';
Object.assign(GS, { cusAno: GHOJE.getFullYear(), cusMes: GHOJE.getMonth() + 1, cus: null, cusC: null });
/* o número escrito do jeito brasileiro (R$ 1.234,56), ou o número do Excel */
const gNumBR = v => {
  if (typeof v === 'number') return isFinite(v) ? v : null;
  let s = String(v == null ? '' : v).replace(/R\$|\s| /g, ''); if (!s) return null;
  const neg = /^-/.test(s) || /^\(.*\)$/.test(s); s = s.replace(/[()-]/g, ''); if (!/^[\d.,]+$/.test(s)) return null;
  if (s.includes(',')) s = s.replace(/\./g, '').replace(',', '.'); else if ((s.match(/\./g) || []).length > 1) s = s.replace(/\./g, '');
  const n = parseFloat(s); return isFinite(n) ? (neg ? -n : n) : null;
};

/* ---------- o comprovante com um toque, na linha da lista ---------- */
document.addEventListener('click', e => { const b = e.target.closest && e.target.closest('[data-cprap]'); if (!b) return; e.preventDefault(); e.stopPropagation(); cpRapido(b); }, true);
document.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.closest && e.target.closest('[data-cprap]')) e.stopPropagation(); }, true);   /* o Enter no botão não abre a conta */
function cpRapido(b) {
  const id = +b.dataset.cprap; let i = document.getElementById('cp-rapido-arq');
  if (!i) { i = document.createElement('input'); i.type = 'file'; i.id = 'cp-rapido-arq'; i.accept = 'image/*,application/pdf'; i.hidden = true; document.body.appendChild(i); }
  i.value = '';
  i.onchange = async () => { const f = i.files && i.files[0]; if (!f) return; const rot = b.innerHTML; b.disabled = true; b.textContent = 'Enviando…';
    try { const c = await cpEnviar(id, f); aviso(c.sit === 'confere' ? 'Comprovante anexado ✓ o valor confere' : 'Comprovante anexado ✓ abra a conta para conferir o valor'); gDepois(); }
    catch (x) { aviso(x.message); b.disabled = false; b.innerHTML = rot; } };
  i.click();
}
/* depois de anexar ou conferir um comprovante (na conta aberta ou na folha de Pagar), a lista de trás já mostra */
gComprovanteMudou = () => { try { GS.dados = null; GS.pagar = null; if (typeof ABAS_GESTAO !== 'undefined' && ABAS_GESTAO.includes(ABA)) gDepois(); } catch (e) { /* sem a lista */ } };

/* ---------- dividir a conta entre as empresas ---------- */
const GDIV_PADRAO = ['Morumbi', 'Anália Franco'];
function gDivChip(l) {
  if (!l || !l.div || l.div.length < 2) return '';
  const tot = l.div.reduce((t, p) => t + p.valor, 0), i = l.div.findIndex(p => p.id === l.id);
  return `<span class="g-divchip" title="${esc(l.div.map(p => `${gLocal(p.filial, p.segmento)}: ${brl(p.valor)}`).join(' · '))}">÷ Dividida${i >= 0 ? ` · parte ${i + 1} de ${l.div.length}` : ''} · total ${brl(tot)}</span>`;
}
function gDivBloco(l) {
  if (l && l.div && l.div.length > 1) { const tot = l.div.reduce((t, p) => t + p.valor, 0);
    return `<div class="g-c g-larg"><div class="g-rec-box g-div-info"><b>÷ Conta dividida entre as empresas</b><span class="sub">Cada parte é uma conta, com a sua empresa e o seu valor. A conta inteira é de ${brl(tot)}.</span>
      <ul class="g-div-ul">${l.div.map(p => `<li${p.id === l.id ? ' class="eu"' : ''}><span>${esc(gLocal(p.filial, p.segmento))}${p.id === l.id ? ' <small>(esta)</small>' : ''}</span><b class="num">${brl(p.valor)}</b><small>${p.situacao === 'aberto' ? 'a pagar' : 'paga'}</small></li>`).join('')}</ul>
      <label class="chk" style="margin:0"><input type="checkbox" id="g-divtodas"> Ao tocar em "Tirar", tirar também as outras partes</label></div></div>`; }
  if (l && l.divisao) return '';
  return `<div class="g-c g-larg"><div class="g-rec-box g-div-box"><label class="g-switch"><input type="checkbox" id="g-dividir"><i></i><b>Dividir entre as empresas</b><span class="sub">uma conta paga por mais de uma empresa (ex.: metade Morumbi, metade Anália)</span></label>
    <div class="g-div" hidden><div class="g-div-cab"><span>Empresa</span><span>Segmento</span><span>Valor (R$)</span><span>%</span><span></span></div><div class="g-div-l"></div>
      <div class="g-div-ac"><button type="button" class="btn btn-ghost g-mini" data-gdv="mais">+ Outra empresa</button><button type="button" class="btn btn-ghost g-mini" data-gdv="igual">Dividir igual</button><span class="g-div-soma" aria-live="polite"></span></div></div></div></div>`;
}
/* liga o "Dividir": as partes (empresa, segmento, valor e %), a soma conferida com o valor da conta; devolve as partes (ou null) */
function gDivLigar(f) {
  const sw = $('#g-dividir', f); if (!sw) return null;
  const box = $('.g-div', f), lista = $('.g-div-l', f), soma = $('.g-div-soma', f), vt = $('#g-valor', f), L = GS.listas || {};
  const total = () => Math.round((gNumBR(vt.value) || 0) * 100) / 100, P = () => $$('.g-div-p', lista);
  const opc = (lista0, sel, vazio) => gOpcoes(!sel || (lista0 || []).includes(sel) ? lista0 : (lista0 || []).concat([sel]), sel, vazio);
  const conta = () => { const t = total(); let s = 0;
    P().forEach(p => { const v = gNumBR($('[data-dvv]', p).value) || 0, pc = $('[data-dvp]', p); s += v; if (document.activeElement !== pc) pc.value = t > 0 && v > 0 ? (v / t * 100).toLocaleString('pt-BR', { maximumFractionDigits: 2 }) : ''; });
    s = Math.round(s * 100) / 100; const d = Math.round((t - s) * 100) / 100; soma.className = 'g-div-soma ' + (t && Math.abs(d) < 0.005 ? 'ok' : 'falta');
    soma.textContent = !t ? 'Escreva o valor da conta' : Math.abs(d) < 0.005 ? `✓ As partes somam ${brl(s)}` : d > 0 ? `Falta dividir ${brl(d)}` : `Passou ${brl(-d)} do valor da conta`;
    $$('[data-dvx]', lista).forEach(b => { b.hidden = P().length <= 2; }); };
  const igual = () => { const t = total(), ps = P(), n = ps.length; if (!t || !n) { conta(); return; } const c = Math.round(t * 100), b = Math.floor(c / n);
    ps.forEach((p, i) => { $('[data-dvv]', p).value = gValor((b + (i === n - 1 ? c - b * n : 0)) / 100); }); conta(); };
  const liga = () => P().forEach(p => { const vv = $('[data-dvv]', p), pc = $('[data-dvp]', p);
    vv.oninput = conta; pc.oninput = () => { const t = total(), x = gNumBR(pc.value); if (t && x != null) vv.value = gValor(Math.round(t * x) / 100); conta(); };
    $('[data-dvx]', p).onclick = () => { p.remove(); conta(); }; });
  const add = (fi, sg) => { lista.insertAdjacentHTML('beforeend', `<div class="g-div-p"><select class="inp" data-dvf aria-label="Empresa">${opc(L.filial, fi, '— empresa —')}</select><select class="inp" data-dvs aria-label="Segmento">${opc(L.segmento, sg, '— segmento —')}</select><input class="inp" data-dvv inputmode="decimal" placeholder="0,00" aria-label="Valor desta parte"><input class="inp" data-dvp inputmode="decimal" placeholder="%" aria-label="Porcentagem desta parte"><button type="button" class="link g-div-x" data-dvx aria-label="Tirar esta parte" title="Tirar esta parte">✕</button></div>`); liga(); };
  const segAgora = () => ($('#g-seg', f) || {}).value || '';
  sw.onchange = () => { box.hidden = !sw.checked; ['g-filial', 'g-seg'].forEach(id => { const c = $('#' + id, f); if (c && c.closest('.g-c')) c.closest('.g-c').hidden = sw.checked; });
    if (sw.checked && !P().length) { GDIV_PADRAO.forEach(fi => add(fi, segAgora() || 'Play')); igual(); } else conta(); };
  $('[data-gdv="mais"]', f).onclick = () => { const vs = P().map(p => $('[data-dvv]', p).value), eram = vs.every(v => v === vs[0]); add('', segAgora()); if (eram) igual(); else conta(); };
  $('[data-gdv="igual"]', f).onclick = igual;
  let tAnt = total();
  vt.addEventListener('input', () => { const t = total(); if (sw.checked && P().length) { const ps = P(), vazias = ps.every(p => !(gNumBR($('[data-dvv]', p).value) > 0));
      if (!tAnt || vazias) igual(); else { const c = Math.round(t * 100); let usado = 0; ps.forEach((p, i) => { const v0 = gNumBR($('[data-dvv]', p).value) || 0, ci = i === ps.length - 1 ? c - usado : Math.round(v0 / tAnt * c); usado += ci; $('[data-dvv]', p).value = gValor(ci / 100); }); conta(); } }
    tAnt = t; });
  return { partes: () => { if (!sw.checked) return null;
    const ps = P().map(p => ({ filial: $('[data-dvf]', p).value, segmento: $('[data-dvs]', p).value, valor: Math.round((gNumBR($('[data-dvv]', p).value) || 0) * 100) / 100 }));
    if (ps.length < 2) throw new Error('Para dividir, escolha pelo menos duas empresas.');
    if (ps.some(p => !p.filial)) throw new Error('Escolha a empresa de cada parte.');
    if (ps.some(p => !(p.valor > 0))) throw new Error('Escreva o valor de cada parte.');
    const t = total(), s = Math.round(ps.reduce((a, p) => a + p.valor, 0) * 100) / 100;
    if (Math.abs(s - t) > 0.009) throw new Error(`As partes somam ${brl(s)}, mas a conta é de ${brl(t)}. Toque em "Dividir igual" ou acerte os valores.`);
    return ps; } };
}

/* ---------- Contas a pagar: Anexar Excel (atualizar as contas pela planilha) e Baixar em Excel ---------- */
/* as colunas que a planilha pode ter (o começo do título, sem acento; a primeira que bate fica) */
const AP_CAB = { cod: ['codigo', 'cod'], venc: ['venc', 'data de venc', 'data venc', 'dt venc', 'dt. venc'],
  pago: ['pago em', 'paga em', 'data de pag', 'data do pag', 'data pag', 'dt pag', 'dt. pag', 'data pgto', 'dt pgto', 'data da baixa', 'baixa em', 'quitado em', 'quitada em'],
  sit: ['situacao', 'status', 'pago', 'paga', 'quitad'], data: ['data', 'dt', 'dia'], forn: ['fornecedor', 'favorecido', 'credor', 'beneficiario', 'empresa fornec'],
  desc: ['descricao', 'historico', 'conta', 'referente', 'despesa', 'item', 'detalhe'], valor: ['valor', 'total', 'r$', 'vlr', 'vl'], forma: ['forma', 'meio', 'tipo de pag', 'modo de pag'],
  emp: ['empresa', 'unidade', 'loja', 'local', 'filial'], seg: ['segmento', 'sub segmento', 'subsegmento', 'sub-segmento'], grupo: ['grupo', 'tipo'], centro: ['centro', 'categoria', 'plano de conta'],
  obs: ['obs', 'observ'], parc: ['parcela', 'parc'] };
const apForma = v => { const n = gNorm(v); if (!n) return ''; return /pix/.test(n) ? 'pix' : /boleto/.test(n) ? 'boleto' : /transf|\bted\b|\bdoc\b/.test(n) ? 'transferencia' : /dinheiro|especie/.test(n) ? 'dinheiro'
  : /debito aut|deb\.? aut|automatic/.test(n) ? 'debito_auto' : /cart|credito/.test(n) ? 'cartao' : /link/.test(n) ? 'link' : ''; };
const apDia = x => gSerial(x) || gDataTxt(x) || (typeof x === 'string' && /^\s*\d{4}-\d{2}-\d{2}/.test(x) && gValida(x.trim().slice(0, 10)) ? x.trim().slice(0, 10) : '');
/* a empresa escrita na planilha: "Morumbi", "Anália", "Casa Tom Morumbi", "Escritório"... */
function apEmp(txt, seg) {
  const n = gNorm(txt); if (!n) return { filial: '', segmento: seg };
  const fi = n.includes('morumbi') ? 'Morumbi' : n.includes('analia') ? 'Anália Franco' : txt, un = fi !== txt;
  return { filial: fi, segmento: seg || (n.includes('casa tom') ? 'Casa Tom' : un && n.includes('play') ? 'Play' : '') };
}
async function apLerExcel(arq) {
  const X = await lerXlsx(await arq.arrayBuffer());
  for (const fo of X.folhas) {
    const rows = await X.lerFolha(fo), c = gCab(rows, AP_CAB, ['valor']); if (!c) continue; const m = c.m;
    if (m.venc == null && m.data == null && m.pago == null) continue; if (m.desc == null && m.forn == null) continue;
    const L = [];
    for (let r = c.r + 1; r < rows.length; r++) { const R = rows[r] || [], g = k => m[k] == null ? null : R[m[k]];
      const v = gNumBR(g('valor')), desc = gTxt(g('desc')), forn = gTxt(g('forn')), cod = (/^\s*PS-(\d+)\s*$/i.exec(gTxt(g('cod'))) || [])[1] || '';
      if (v == null && !desc && !forn && !cod) continue;
      if (!cod && /^(total|soma|subtotal)\b/.test(gNorm(desc || forn))) continue;   /* a linha do total, no fim */
      const venc = apDia(g('venc')) || (m.venc == null ? apDia(g('data')) : ''); let pago = apDia(g('pago')), sit = ''; const sx = g('sit');
      if (sx === true) sit = 'pago'; else if (sx === false) sit = 'aberto'; else if (apDia(sx)) { sit = 'pago'; pago = pago || apDia(sx); }
      else { const n = gNorm(sx); if (n) sit = /^(a pagar|aberto|aberta|em aberto|pendente|nao|n$|vencid|a vencer|previst|agendad|devido)/.test(n) ? 'aberto' : /^(pag|quit|sim|s$|ok|baix|liquid|x$|✓)/.test(n) ? 'pago' : ''; }
      const E = apEmp(gTxt(g('emp')), gTxt(g('seg'))), parc = gTxt(g('parc'));
      L.push({ l: r + 1, cod, venc, pago, sit, forn, desc, valor: v == null ? null : Math.abs(v), forma: apForma(g('forma')), filial: E.filial, segmento: E.segmento,
        grupo: gTxt(g('grupo')), centro: gTxt(g('centro')), obs: gJunta(gTxt(g('obs')), parc ? 'parcela ' + parc : '') });
    }
    return { folha: fo.nome, linhas: L };
  }
  throw new Error('Não achei as colunas das contas nesta planilha. Ela precisa ter pelo menos o valor, a data (o vencimento) e a descrição ou o fornecedor. Dica: toque em "Baixar em Excel" para ver o modelo.');
}
function apImportarExcel() {
  let i = document.getElementById('ap-excel-arq');
  if (!i) { i = document.createElement('input'); i.type = 'file'; i.id = 'ap-excel-arq'; i.accept = '.xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'; i.hidden = true; document.body.appendChild(i); }
  i.value = '';
  i.onchange = async () => { const arq = i.files && i.files[0]; if (!arq) return; aviso('Lendo a planilha…'); let P, R;
    try { P = await apLerExcel(arq); if (!P.linhas.length) throw new Error('A planilha não tem nenhuma conta (as linhas estão vazias).');
      if (P.linhas.length > 3000) throw new Error('A planilha tem mais de 3.000 contas. Mande em partes.');
      R = await api('ap_importar', { linhas: P.linhas, previa: true }); }
    catch (e) { aviso(e.message); return; }
    apPrevia(arq.name, P, R); };
  i.click();
}
function apPrevia(nome, P, R) {
  const n = (x, um, varios) => `${int(x)} ${x === 1 ? um : varios}`;
  const lista = (L, fn) => `<ul class="ap-imp-l">${L.slice(0, 80).map(fn).join('')}${L.length > 80 ? `<li class="sub">… e mais ${int(L.length - 80)}</li>` : ''}</ul>`;
  const nada = !R.nNovas && !R.nAtual;
  const corpo = `<p class="sub" style="margin:0 0 10px">📎 <b>${esc(nome)}</b>${P.folha ? ` · aba “${esc(P.folha)}”` : ''} · ${n(P.linhas.length, 'linha lida', 'linhas lidas')}. ${nada ? 'Tudo o que está na planilha já está igual no sistema.' : 'Confira o que vai mudar e toque em <b>Atualizar as contas</b>.'}</p>
    <div class="grade g-mini-kpi ap-imp-k">${kpi('Novas', int(R.nNovas), R.fornNovos ? `${n(R.fornNovos, 'fornecedor novo', 'fornecedores novos')}` : 'entram como contas')}${kpi('Atualizadas', int(R.nAtual), R.nPagas ? `${n(R.nPagas, 'marcada como paga', 'marcadas como pagas')}` : 'valor, vencimento…')}${kpi('Iguais', int(R.iguais), 'já estavam certas')}${R.nErros ? kpi('Ficam de fora', int(R.nErros), 'com erro (veja abaixo)', 'alerta') : ''}</div>
    ${R.atualizadas.length ? `<h4 class="ap-imp-t">O que muda</h4>${lista(R.atualizadas, x => `<li><b>${esc(x.desc)}</b><small>linha ${x.l}</small><span>${x.mud.map(esc).join(' · ')}</span></li>`)}` : ''}
    ${R.novas.length ? `<h4 class="ap-imp-t">Contas novas</h4>${lista(R.novas, x => `<li><b>${esc(x.desc)}</b><small>linha ${x.l}</small><span>${[x.forn, x.venc ? 'vence ' + dataBR(x.venc) : '', brl(x.valor), x.sit === 'pago' ? 'paga' : 'a pagar'].filter(Boolean).map(esc).join(' · ')}</span></li>`)}` : ''}
    ${R.conflitos.length ? `<h4 class="ap-imp-t">Avisos</h4>${lista(R.conflitos, x => `<li><b>${esc(x.desc)}</b><small>linha ${x.l}</small><span>${esc(x.txt)}</span></li>`)}` : ''}
    ${R.erros.length ? `<h4 class="ap-imp-t ruim">Ficam de fora</h4>${lista(R.erros, x => `<li><small>linha ${x.l}</small><span>${esc(x.txt)}</span></li>`)}` : ''}
    ${R.tiradas ? `<p class="sub" style="margin:10px 0 0">${n(R.tiradas, 'conta que foi tirada do sistema continua tirada', 'contas que foram tiradas do sistema continuam tiradas')}.</p>` : ''}
    <p class="sub" style="margin:10px 0 0">Nada é apagado: a conta que não está na planilha continua como está. Uma conta paga no sistema não volta a ser devida pela planilha.</p>`;
  gFolha('Atualizar as contas pelo Excel', corpo, { ok: nada ? 'Fechar' : 'Atualizar as contas', fazer: async () => { if (nada) return;
    const r = await api('ap_importar', { linhas: P.linhas, previa: false });
    aviso([r.nNovas ? n(r.nNovas, 'conta nova', 'contas novas') : '', r.nAtual ? n(r.nAtual, 'conta atualizada', 'contas atualizadas') : ''].filter(Boolean).join(' · ') + ' ✓'); gDepois(); } });
}
function apBaixarExcel() {
  const P = GS.pagar; if (!P) { aviso('Espere a lista carregar.'); return; } const pagas = GS.pagarVer === 'pagas';
  const linhas = P.linhas.map(l => ['PS-' + l.id, l.vencimento || l.data, l.fornecedor, l.descricao, l.valor, l.situacao === 'aberto' ? 'A pagar' : 'Paga', l.situacao === 'aberto' ? '' : (l.pago_em || ''),
    GFPAG[l.forma] || '', l.filial, l.segmento, l.grupo, l.centro, l.obs]);
  gBaixa(gXlsx([{ nome: pagas ? 'Contas pagas' : GS.pagarVer === 'todas' ? 'Contas' : 'Contas a pagar', cols: [['Código', 10, 'txt'], ['Vencimento', 12, 'data'], ['Fornecedor', 24, 'txt'], ['Descrição', 32, 'txt'], ['Valor', 14, 'brl'], ['Situação', 10, 'txt'], ['Pago em', 12, 'data'],
    ['Forma', 18, 'txt'], ['Empresa', 18, 'txt'], ['Segmento', 14, 'txt'], ['Grupo', 14, 'txt'], ['Centro de custo', 18, 'txt'], ['Observações', 30, 'txt']], linhas }]),
    `contas-${pagas ? 'pagas' : GS.pagarVer === 'todas' ? 'todas' : 'a-pagar'}-${{ mes: GS.mes, dia: GS.pagarDia, tudo: 'ate-' + gHoje() }[apPer()]}.xlsx`);
  aviso('Planilha baixada ✓ Mude o que precisar e toque em "Anexar Excel" para atualizar');
}

/* ---------- 3.61: "puxar todos os pagamentos, puxar só contas a pagar por data" ----------
   A vista: as a pagar, as pagas ou todas (as duas juntas). As datas: todas, o mês ou o dia (a pagar e todas: pelo vencimento; pagas: pelo dia do pagamento). */
GS.pagarPer = 'tudo'; GS.pagarDia = '';
const apPer = () => GS.pagarPer || 'tudo';
function apPedido() { const q = GS.pagarVer === 'pagas' || GS.pagarVer === 'todas' ? { ver: GS.pagarVer } : {}, p = apPer(); if (p === 'dia') q.dia = GS.pagarDia || gHoje(); else if (p === 'mes') q.mes = GS.mes; return q; }
const apPerTxt = () => { const p = apPer(); return p === 'dia' ? `no dia ${dataBR(GS.pagarDia || gHoje())}` : p === 'mes' ? `em ${gMesNome(GS.mes).toLowerCase()}` : ''; };
function apFiltroPer() {
  const pagas = GS.pagarVer === 'pagas', p = apPer(), b = (k, t) => `<button class="chip ${p === k ? 'on' : ''}" data-gpper="${k}">${t}</button>`;
  return `<span class="ap-per-sep" aria-hidden="true"></span>${b('tudo', 'Todas as datas')}${b('mes', 'Por mês')}${b('dia', 'Por dia')}
    ${p === 'mes' ? gMesNav().replace(/^<div class="chips">|<\/div>$/g, '') : p === 'dia' ? `<input type="date" class="ap-dia" id="ap-dia" value="${GS.pagarDia || gHoje()}" aria-label="Escolha o dia">` : ''}
    ${p === 'tudo' ? '' : `<span class="sub ap-per-txt">${pagas ? 'pelo dia do pagamento' : 'pelo vencimento'}</span>`}`;
}
function apVazio(pagas) {
  const p = apPer(), t = apPerTxt();
  if (pagas) return p === 'tudo' ? 'Nenhuma conta paga ainda.' : `Nenhuma conta paga ${t}.`;
  if (GS.pagarVer === 'todas') return p === 'tudo' ? 'Nenhuma conta lançada.' : `Nenhuma conta que vence ${t}.`;
  return p === 'tudo' ? 'Nenhuma conta a pagar. Lance as contas (aluguel, luz, fornecedores) com o vencimento para não esquecer nenhuma.' : `Nenhuma conta a pagar que vence ${t}.`;
}
/* na vista "Todas": depois das a pagar, as pagas (e o total pago no rodapé) */
function apPagasJuntas(P, linha) {
  if (GS.pagarVer !== 'todas') return ''; const L = P.linhas.filter(l => l.situacao !== 'aberto'); if (!L.length) return '';
  return `<tr class="g-dia ap-pagas"><td colspan="8"><b>Pagas</b><span>${int(L.length)} · pago ${brl(L.reduce((t, l) => t + l.valor, 0))}</span></td></tr>` + L.map(linha).join('');
}
function apTotPago(P) {
  if (GS.pagarVer !== 'todas') return ''; const v = P.linhas.filter(l => l.situacao !== 'aberto').reduce((t, l) => t + l.valor, 0);
  return `<tr><td colspan="6">Total pago${apPer() === 'tudo' ? '' : ' ' + esc(apPerTxt())}</td><td class="v">${brl(v)}</td><td></td></tr>`;
}
function apLigarPer() {
  $$('[data-gpper]').forEach(b => b.onclick = () => { GS.pagarPer = b.dataset.gpper; if (!GS.pagarDia) GS.pagarDia = gHoje(); GS.pagar = null; gestaoDesenhar('pagar'); });
  const d = $('#ap-dia'); if (d) d.onchange = () => { if (!d.value || d.value === GS.pagarDia) return; GS.pagarDia = d.value; GS.pagar = null; gestaoDesenhar('pagar'); };
}

/* ---------- Custos por empresa: o custo de cada empresa e dos seus segmentos ---------- */
const gEmpresa = f => { const n = gNorm(f); return n.includes('morumbi') ? 'Morumbi' : n.includes('analia') ? 'Anália Franco' : f; };
function gCusAgrupa(R, mes) {
  const E = {}, IV = {}; let tot = 0, inv = 0;
  for (const [t, m, f, s, , g, c, , v] of R.g) {
    if (t !== 'despesa' || (mes && m !== mes)) continue;
    if (g === 'Investimento' || s === 'Investimento' || f === 'Investimento') { inv += v; const k = c || 'Sem centro de custo'; IV[k] = (IV[k] || 0) + v; continue; }
    const e = (f ? gEmpresa(f) : '') || 'Sem empresa', sub = s || (gNorm(f).includes('casa tom') ? 'Casa Tom' : '') || 'Sem segmento';
    const x = E[e] || (E[e] = { nome: e, v: 0, seg: {}, grupo: {} }), y = x.seg[sub] || (x.seg[sub] = { nome: sub, v: 0, cen: {} }), ck = c || 'Sem centro de custo', gk = g || 'Sem grupo';
    x.v += v; y.v += v; tot += v; y.cen[ck] = (y.cen[ck] || 0) + v; x.grupo[gk] = (x.grupo[gk] || 0) + v;
  }
  const ord = o => Object.values(o).sort((a, b) => b.v - a.v), par = o => Object.entries(o).sort((a, b) => b[1] - a[1]);
  return { emp: ord(E).map(x => ({ ...x, seg: ord(x.seg).map(y => ({ ...y, cen: par(y.cen) })), grupo: par(x.grupo) })), tot, inv, invL: par(IV) };
}
const gCusPer = () => GS.cusMes ? gMesNome(`${GS.cusAno}-${String(GS.cusMes).padStart(2, '0')}`) : 'Ano de ' + GS.cusAno;
async function carregarCustos() {
  const n = ++GS.n, ano = GS.cusAno; try { const r = await api('fl_rel', { ano }); if (n !== GS.n) return; GS.cus = r; } catch (e) { aviso(e.message); return; }
  if (ABA === 'custos') gestaoDesenhar('custos');
}
function telaCustos() {
  const ano = GS.cusAno, mes = GS.cusMes, R = GS.cus && GS.cus.ano === ano ? GS.cus : null, anos = R ? R.anos : [ano], per = gCusPer();
  const cab = `<div class="topo"><div><h1>Custos por empresa</h1><div class="sub">${esc(per)} · o custo de cada empresa e dos seus segmentos (as despesas do período, pagas e a pagar)</div></div>
      <div class="lista-acoes"><button class="btn btn-ghost" data-gcx>Exportar Excel</button></div></div>
    <div class="filtros"><div class="chips"><select class="chip on" id="g-cus-ano" aria-label="Ano">${[...new Set(anos.concat([GHOJE.getFullYear(), ano]))].sort((a, b) => b - a).map(a => `<option${a === ano ? ' selected' : ''}>${a}</option>`).join('')}</select>
      <button class="chip ${!mes ? 'on' : ''}" data-gcm="0">Ano todo</button>${GMESES.map((m, i) => `<button class="chip ${mes === i + 1 ? 'on' : ''}" data-gcm="${i + 1}">${m.slice(0, 3)}</button>`).join('')}</div></div>`;
  if (!R) return cab + '<div class="vazio">Carregando…</div>';
  const C = gCusAgrupa(R, mes); GS.cusC = C;
  if (!C.emp.length && !(C.inv > 0.004)) return cab + `<div class="cartao"><div class="vazio">Nenhuma despesa em ${esc(per.toLowerCase())}.<br>As despesas e as contas a pagar lançadas (com a empresa e o segmento) aparecem aqui, somadas por empresa.</div></div>`;
  const mx = C.emp.length ? C.emp[0].v : 1, M = C.emp[0];
  const kp = `<div class="grade">${kpi('Custo total', brl(C.tot), `${int(C.emp.length)} ${C.emp.length === 1 ? 'empresa' : 'empresas'} · sem o investimento`)}${M ? kpi('Maior custo', esc(M.nome), `${brl(M.v)} · ${gPct(M.v, C.tot)} do total`) : ''}${kpi('Investimento (à parte)', brl(C.inv), C.inv > 0.004 ? 'não entra no custo das empresas' : 'nada no período')}</div>`;
  const barras = `<div class="cartao"><h2>Quanto custa cada empresa</h2><p class="expl">As despesas de cada empresa no período (sem o investimento). Toque numa empresa para ir até ela.</p><div class="g-barras">${C.emp.map((x, i) => `<div class="g-b" data-gce="${i}" style="cursor:pointer"><span class="g-bn" title="${esc(x.nome)}">${esc(x.nome)}</span><span class="g-bt"><i style="width:${Math.max(0.5, x.v / mx * 100)}%;background:${GCOR.desp}"></i></span><span class="g-bv num">${brl(x.v)} <small class="cus-pct">${gPct(x.v, C.tot)}</small></span></div>`).join('')}</div></div>`;
  const cards = `<div class="cus-grade">${C.emp.map((x, i) => { const ms = x.seg.length ? x.seg[0].v : 1;
    return `<div class="cartao cus-emp" id="cus-e${i}"><div class="cus-cab"><div><h2>${esc(x.nome)}</h2><p class="expl">${gPct(x.v, C.tot)} do custo total · ${x.grupo.map(([g, v]) => `${esc(g)} ${brl(v)}`).join(' · ')}</p></div><b class="cus-tot num">${brl(x.v)}</b></div>
      <div class="cus-segs">${x.seg.map(y => `<details class="cus-seg"><summary><span class="g-bn">${esc(y.nome)}</span><span class="g-bt"><i style="width:${Math.max(0.5, y.v / ms * 100)}%;background:${GCOR.desp}"></i></span><span class="g-bv num">${brl(y.v)}</span><small class="cus-pct">${gPct(y.v, x.v)}</small></summary>
        <div class="cus-cen">${y.cen.map(([c, v]) => `<div><span>${esc(c)}</span><b class="num">${brl(v)}</b></div>`).join('')}</div></details>`).join('')}</div>
      <p class="sub cus-dica">Toque num segmento para ver os centros de custo.</p></div>`; }).join('')}
    ${C.inv > 0.004 ? `<div class="cartao cus-emp cus-inv"><div class="cus-cab"><div><h2>Investimento</h2><p class="expl">À parte: não entra no custo das empresas.</p></div><b class="cus-tot num">${brl(C.inv)}</b></div><div class="cus-cen">${C.invL.map(([c, v]) => `<div><span>${esc(c)}</span><b class="num">${brl(v)}</b></div>`).join('')}</div></div>` : ''}</div>`;
  const segs = []; C.emp.forEach(x => x.seg.forEach(y => { const s = segs.find(z => z.nome === y.nome); if (s) s.v += y.v; else segs.push({ nome: y.nome, v: y.v }); })); segs.sort((a, b) => b.v - a.v);
  const tab = C.emp.length ? `<div class="cartao"><h2>Empresa × segmento</h2><p class="expl">O custo de cada empresa em cada segmento, para comparar.</p><div class="rolar"><table class="g-lanc cus-tab"><thead><tr><th>Empresa</th>${segs.map(s => `<th class="v">${esc(s.nome)}</th>`).join('')}<th class="v">Total</th></tr></thead>
    <tbody>${C.emp.map(x => `<tr><td><b>${esc(x.nome)}</b></td>${segs.map(s => { const y = x.seg.find(z => z.nome === s.nome); return `<td class="v">${y ? brl(y.v) : '—'}</td>`; }).join('')}<td class="v"><b>${brl(x.v)}</b></td></tr>`).join('')}</tbody>
    <tfoot><tr><td>Total</td>${segs.map(s => `<td class="v">${brl(s.v)}</td>`).join('')}<td class="v">${brl(C.tot)}</td></tr></tfoot></table></div></div>` : '';
  return cab + kp + barras + cards + tab;
}
function ligarCustos() {
  const a = $('#g-cus-ano'); if (a) a.onchange = () => { GS.cusAno = +a.value; gestaoDesenhar('custos'); };
  $$('[data-gcm]').forEach(b => b.onclick = () => { GS.cusMes = +b.dataset.gcm; gestaoDesenhar('custos'); });
  $$('[data-gce]').forEach(b => b.onclick = () => { const c = $('#cus-e' + b.dataset.gce); if (c) c.scrollIntoView({ behavior: 'smooth', block: 'start' }); });
  $$('[data-gcx]').forEach(b => b.onclick = () => custosExcel());
}
function custosExcel() {
  const C = GS.cusC; if (!C) { aviso('Espere carregar.'); return; } const per = gCusPer(), nome = per.toLowerCase().replace(/^ano de /, '').replace(/ de /, '-').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  const cen = []; C.emp.forEach(x => x.seg.forEach(y => y.cen.forEach(([c, v]) => cen.push([x.nome, y.nome, c, v]))));
  C.invL.forEach(([c, v]) => cen.push(['Investimento (à parte)', '', c, v]));
  gBaixa(gXlsx([
    { nome: 'Por empresa', cols: [['Empresa', 24, 'txt'], ['Custo', 16, 'brl'], ['% do total', 11, 'pct']], linhas: C.emp.map(x => [x.nome, x.v, C.tot > 0 ? x.v / C.tot : null]).concat(C.inv > 0.004 ? [['Investimento (à parte)', C.inv, null]] : []), total: ['Total (sem o investimento)', C.tot, C.tot > 0 ? 1 : null] },
    { nome: 'Empresa e segmento', cols: [['Empresa', 24, 'txt'], ['Segmento', 18, 'txt'], ['Custo', 16, 'brl'], ['% da empresa', 13, 'pct']], linhas: C.emp.flatMap(x => x.seg.map(y => [x.nome, y.nome, y.v, x.v > 0 ? y.v / x.v : null])) },
    { nome: 'Centros de custo', cols: [['Empresa', 24, 'txt'], ['Segmento', 18, 'txt'], ['Centro de custo', 24, 'txt'], ['Custo', 16, 'brl']], linhas: cen }]), `custos-por-empresa-${nome}.xlsx`);
}

/* Play Space Finanças 2.3 (Play Space 1.62): as Festas, com o lucro real de cada uma (logo abaixo do Controle de caixa).
   Pedido do dono: do sistema, a data da venda, quem vendeu, o valor bruto, a data da festa, a forma de pagamento e em quantas vezes; à mão
   (o dono lança, a equipe não): buffet, salgados, papelaria, o adiantamento (R$ 500 para balão e outras despesas) e o que retornou dele.
   No fim de cada linha, o lucro real. Digita como numa planilha (Enter desce, Tab vai para o lado), com a cara do sistema.
   Usa o que a tela das Finanças já tem: $, $$, esc, brl, int, dataBR, api, aviso, kpi, corUni, nomeUni, UNIS, cxNum, cxFmt, gXlsx, gBaixa. */
'use strict';
const FS = { mes: '', u: 'todas', busca: '', d: null, n: 0 };
const FS_MAO = [['buffet', 'Buffet'], ['salgados', 'Salgados'], ['papelaria', 'Papelaria'], ['adiant', 'Adiantamento'], ['retornado', 'Retornado']];
const FS_SEM = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];
/* 3.91: de onde veio o cliente da festa (o que a equipe marcou ao vender a festa) */
const FS_LEADS = { 'TRÁFEGO PAGO': 'Tráfego pago', INSTAGRAM: 'Instagram', GOOGLE: 'Google', 'INDICAÇÃO': 'Indicação', 'CLIENTE ANTIGO': 'Cliente antigo', 'PASSOU NA LOJA': 'Passou na loja', OUTRO: 'Outro' };
const fsLeadBase = s => String(s || '').split(':')[0].trim();
const fsLeadTxt = s => { const t = String(s || '').trim(); if (!t) return ''; const b = fsLeadBase(t), r = t.slice(b.length).replace(/^\s*:\s*/, ''); return (FS_LEADS[b] || b) + (r ? ': ' + r : ''); };
try { const g = JSON.parse(localStorage.getItem('psfin-festas') || 'null'); if (g && /^\d{4}-\d{2}$/.test(g.mes || '')) FS.mes = g.mes; if (g && g.u) FS.u = g.u; } catch (e) { /* sem o guardado */ }
if (!FS.mes) { const h = new Date(); FS.mes = `${h.getFullYear()}-${String(h.getMonth() + 1).padStart(2, '0')}`; }
const fsGuarda = () => { try { localStorage.setItem('psfin-festas', JSON.stringify({ mes: FS.mes, u: FS.u })); } catch (e) { /* sem espaço */ } };
const fsMesNome = ym => { const [a, m] = ym.split('-'); return ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'][+m - 1] + ' de ' + a; };
const fsNorm = s => String(s || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
/* as festas que aparecem: a unidade escolhida e a busca (aniversariante, tema ou quem vendeu) */
function fsLinhas() {
  const D = FS.d; if (!D) return [];
  const b = fsNorm(FS.busca).trim();
  return D.festas.filter(f => (FS.u === 'todas' || +f.u === +FS.u) && (!b || fsNorm(f.aniv + ' ' + f.tema + ' ' + f.vendedora + ' ' + fsLeadTxt(f.lead)).includes(b)));
}
/* a conta da linha com o que está digitado (mesmo antes de salvar) */
function fsConta(f) {
  const n = k => +f[k] || 0, gasto = Math.round((n('adiant') - n('retornado')) * 100) / 100, custos = Math.round((n('buffet') + n('salgados') + n('papelaria') + gasto) * 100) / 100;
  return { gasto, custos, lucro: Math.round(((f.liquido != null ? n('liquido') : n('bruto')) - custos) * 100) / 100 };   /* 3.37: a festa da planilha: o lucro sobre o recebido (o líquido) */
}

function festasDesenhar() {
  const t = $('#tela'); if (!t) return;
  const unis = UNIS.filter(x => x.ativo).map(x => x.id);
  t.innerHTML = `<div class="fs-tela"><div class="topo"><div><h1>Festas</h1><div class="sub">O lucro real de cada festa: o que veio do sistema e o que você lança</div></div>
      <div class="lista-acoes"><button class="btn btn-ghost" id="fs-imp" title="Trazer as festas da planilha (Excel): entram no calendário e aqui, com os custos">Importar planilha</button><button class="btn btn-ghost" id="fs-pdf">${PDF_IC} PDF do mês</button><button class="btn btn-ghost" id="fs-pdf-ano" title="O relatório só de festas do ano, com o total">${PDF_IC} PDF do ano</button><button class="btn btn-ghost" id="fs-excel">Exportar Excel</button></div></div>
    <div class="filtros"><div class="chips"><button class="chip" data-fsmes="-1" aria-label="Mês anterior">‹</button><b class="g-mes">${esc(fsMesNome(FS.mes))}</b><button class="chip" data-fsmes="1" aria-label="Mês seguinte">›</button>
      ${unis.length > 1 ? `<button class="chip ${FS.u === 'todas' ? 'on' : ''}" data-fsu="todas">Todas as unidades</button>${unis.map(u => `<button class="chip ${String(FS.u) === String(u) ? 'on' : ''}" data-fsu="${u}"><i style="background:${corUni(u)}"></i>${esc(nomeUni(u))}</button>`).join('')}` : ''}
      <input class="chip g-busca" id="fs-busca" type="search" placeholder="Buscar aniversariante…" value="${esc(FS.busca)}" aria-label="Buscar festa"></div></div>
    <div id="fs-corpo">${FS.d && FS.d.mes === FS.mes ? fsCorpo() : '<div class="vazio">Carregando as festas…</div>'}</div></div>`;
  $$('[data-fsmes]').forEach(b => b.onclick = () => { const [a, m] = FS.mes.split('-').map(Number), d = new Date(a, m - 1 + +b.dataset.fsmes, 1); FS.mes = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`; fsGuarda(); festasDesenhar(); });
  $$('[data-fsu]').forEach(b => b.onclick = () => { FS.u = b.dataset.fsu === 'todas' ? 'todas' : +b.dataset.fsu; fsGuarda(); festasDesenhar(); });
  const bu = $('#fs-busca'); bu.oninput = () => { FS.busca = bu.value; const c = $('#fs-corpo'); if (c && FS.d) { c.innerHTML = fsCorpo(); fsLigar(); } };
  $('#fs-excel').onclick = fsExcel; $('#fs-imp').onclick = fsImportar;   /* 3.37 */
  $('#fs-pdf-ano').onclick = e => pdfBaixar(e.currentTarget, { acao: 'fs_pdf_ano', ano: FS.mes.slice(0, 4), u: FS.u }, `play-space-festas-${FS.mes.slice(0, 4)}.pdf`);   /* 3.37: o ano das festas, com o total */
  $('#fs-pdf').onclick = e => pdfBaixar(e.currentTarget, { acao: 'fs_pdf', mes: FS.mes, u: FS.u }, `play-space-festas-${FS.mes}.pdf`);   /* 2.6: o PDF bonito do mês */
  if (FS.d && FS.d.mes === FS.mes) fsLigar(); else fsCarregar();
}
async function fsCarregar() {
  const n = ++FS.n, mes = FS.mes, c = $('#fs-corpo'); if (c) c.classList.add('carregando');
  try { const r = await api('fs_listar', { mes }); if (n !== FS.n || ABA !== 'festas') return; FS.d = r; }
  catch (e) { if (n === FS.n) { aviso(e.message); const c2 = $('#fs-corpo'); if (c2) { c2.classList.remove('carregando'); c2.innerHTML = `<div class="vazio">${esc(e.message)}</div>`; } } return; }
  if (FS.mes === mes) festasDesenhar();
}
function fsKpis(L) {
  const s = k => Math.round(L.reduce((t, f) => t + (k === 'gasto' || k === 'custos' || k === 'lucro' ? fsConta(f)[k] : +f[k] || 0), 0) * 100) / 100;
  const bruto = s('bruto'), custos = s('custos'), lucro = s('lucro'), faltam = L.filter(f => f.falta).length;
  return `${kpi('Festas no mês', int(L.length), L.length ? (faltam ? `<b>${int(faltam)}</b> sem os custos lançados` : 'todas com os custos lançados') : 'nenhuma festa')}
    ${kpi('Valor bruto', brl(bruto), 'o que as festas venderam')}
    ${kpi('Custos', brl(custos), 'buffet, salgados, papelaria e o gasto do adiantamento')}
    ${kpi('Lucro real', brl(lucro), bruto > 0.004 ? `margem de ${(lucro / bruto * 100).toLocaleString('pt-BR', { maximumFractionDigits: 1 })}%` : '', lucro < -0.004 ? 'alerta' : 'lucro')}`;
}
/* 4.2 (1.89): a tabela arrumada: 9 colunas que cabem na tela (antes eram 12 e a última ficava cortada). A festa (nome, dia e hora, unidade
   e tema), a venda (a data, quem vendeu, as crianças e a forma de pagamento, sem repetir o valor), o valor bruto, os 5 campos que o dono
   lança (um bloco com fundo próprio, todos iguais) e o lucro real (com a margem e o gasto do adiantamento embaixo). */
const fsMargem = (lucro, bruto) => bruto > 0.004 ? 'margem de ' + (lucro / bruto * 100).toLocaleString('pt-BR', { maximumFractionDigits: 1 }) + '%' : '';
function fsCorpo() {
  const L = fsLinhas();
  if (!FS.d.festas.length) return `<div class="grade fs-kpis" id="fs-kpis">${fsKpis([])}</div><div class="cartao"><div class="vazio">Nenhuma festa em ${esc(fsMesNome(FS.mes).toLowerCase())}.</div></div>`;
  const mao = (f, k, ph) => `<input class="fs-in num" data-fsc="${k}" inputmode="decimal" autocomplete="off" placeholder="${ph || '0,00'}" value="${esc(cxFmt(f[k]))}" aria-label="${esc(FS_MAO.find(x => x[0] === k)[1])} · festa de ${esc(f.aniv)}">`;
  const varias = UNIS.filter(u => u.ativo).length > 1;
  const linha = f => { const x = new Date(f.data + 'T12:00:00'), kids = f.contratadas + f.extra, c = fsConta(f);
    const credito = f.formas.some(p => p.f === 'credito');
    const vezes = credito ? (f.parcSis ? `<span class="fs-vezes">${f.parcSis}x</span>` : `<select class="fs-vz" data-fsc="parcelas" aria-label="Em quantas vezes no crédito · festa de ${esc(f.aniv)}" title="Em quantas vezes foi no crédito (a venda não disse)"><option value="">?x</option>${[1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12].map(n => `<option value="${n}" ${f.parcelas === n ? 'selected' : ''}>${n}x</option>`).join('')}</select>`) : '';
    const pag = f.formas.length ? f.formas.map(p => `<span class="fs-forma">${esc(p.nome)}${p.f === 'credito' ? ' ' + vezes : ''}${f.formas.length > 1 ? ` <span class="num">${brl(p.v)}</span>` : ''}</span>`).join('') : f.formaTxt ? `<span class="fs-forma">${esc(f.formaTxt)}</span>` : `<span class="fs-forma vazia">${f.imp ? 'sem a forma na planilha' : 'sem pagamento'}</span>`;   /* 3.37 */
    return `<tr data-fs="${f.id}" class="${f.cancelada ? 'fs-canc' : ''}">
      <td class="fs-fixa"><div class="fs-nome"><b>${esc(f.aniv || (f.imp ? 'Festa da planilha' : 'Festa'))}</b>${f.imp ? ' <span class="selo fs-plan" title="Trazida da planilha de festas">planilha</span>' : ''}</div>
        <small class="fs-dia">${FS_SEM[x.getDay()]} ${dataBR(f.data).slice(0, 5)}${f.hora ? ' · ' + esc(f.hora) : ''}${f.cancelada ? ' <span class="selo ruim">venda cancelada</span>' : f.falta ? ' <span class="selo aviso">falta lançar</span>' : ''}</small>
        <small>${varias ? `<i class="uni-dot" style="background:${corUni(f.u)}"></i>${esc(nomeUni(f.u))}` : ''}${f.tema ? `${varias ? ' · ' : ''}<em>${esc(f.tema)}</em>` : ''}</small></td>
      <td class="fs-venda">${f.venda ? `<small>vendida ${dataBR(f.venda).slice(0, 5)} por <b>${esc(f.vendedora)}</b></small>` : '<small>—</small>'}${f.lead ? `<small class="fs-lead">veio de <b>${esc(fsLeadTxt(f.lead))}</b></small>` : ''}
        <small>${kids ? `${int(kids)} ${kids === 1 ? 'criança' : 'crianças'}${f.extra ? ` (${int(f.contratadas)} + ${int(f.extra)})` : ''} · vieram ${int(f.vieram)}` : f.imp ? `da planilha${f.bibidi ? ' · Bibidi: ' + esc(f.bibidi) : ''}` : 'sem crianças'}</small><div class="fs-pags">${pag}</div></td>
      <td class="v fs-bruto"><b>${brl(f.bruto)}</b>${f.bruto - f.pago > 0.004 ? `<small class="fs-aberto">a receber ${brl(f.bruto - f.pago)}</small>` : ''}${f.liquido != null ? `<small title="O que entrou depois das taxas (na planilha: o valor líquido mais o adicional líquido)">líquido ${brl(f.liquido)}</small>` : ''}${fsUpsMini(f)}</td>
      <td class="fs-m">${mao(f, 'buffet')}<small class="fs-porc" data-fsporc>${kids && +f.buffet > 0 ? brl(f.buffet / kids) + '/criança' : ''}</small></td>
      <td class="fs-m">${mao(f, 'salgados')}</td><td class="fs-m">${mao(f, 'papelaria')}</td>
      <td class="fs-m">${mao(f, 'adiant', 'ex.: 500')}</td><td class="fs-m fs-m-fim">${mao(f, 'retornado')}</td>
      <td class="v fs-lucro ${c.lucro < -0.004 ? 'neg' : ''}"><b data-fslucro class="${c.lucro < -0.004 ? 'neg' : ''}">${brl(c.lucro)}</b><small data-fsmarg>${fsMargem(c.lucro, +f.bruto || 0)}</small><small class="fs-gasto">gasto do adiant. <span data-fsgasto>${brl(c.gasto)}</span></small></td></tr>`; };
  return `<div class="grade fs-kpis" id="fs-kpis">${fsKpis(L)}</div>
    <section class="cartao fs-cartao"><div class="rolar fs-rolar"><table class="fs-tab">
      <colgroup><col class="fs-c-festa"><col class="fs-c-venda"><col class="fs-c-bruto">${FS_MAO.map(() => '<col class="fs-c-m">').join('')}<col class="fs-c-lucro"></colgroup>
      <thead><tr class="fs-grupos"><th class="fs-fixa"></th><th colspan="2" class="fs-g-sis">Do sistema</th><th colspan="5" class="fs-g-mao">Você lança</th><th class="fs-g-res">Resultado</th></tr>
        <tr><th class="fs-fixa">Festa</th><th>Venda</th><th class="v">Valor bruto</th>${FS_MAO.map(([, n], k) => `<th class="v fs-m-th${k === FS_MAO.length - 1 ? ' fs-m-fim' : ''}">${n}</th>`).join('')}<th class="v fs-lucro-th">Lucro real</th></tr></thead>
      <tbody>${L.length ? L.map(linha).join('') : '<tr><td colspan="9"><div class="vazio">Nenhuma festa com essa busca.</div></td></tr>'}</tbody>
      <tfoot id="fs-tot">${fsTotal(L)}</tfoot></table></div>
      <p class="fs-expl"><b>Lucro real</b> = valor bruto − buffet − salgados − papelaria − gasto do adiantamento (adiantamento − retornado). Na festa da planilha, o lucro sai do recebido (o líquido), como na planilha. Enter desce para a festa de baixo; o valor fica salvo ao sair do campo.</p></section>${fsLeads(L)}${fsUpgrades()}${fsExtras()}`;
}
/* 3.91: de onde vieram as festas do mês (quantas, a parte de cada uma e o valor bruto) */
function fsLeads(L) {
  if (!L.length) return ''; const G = {};
  L.forEach(f => { const k = f.lead ? fsLeadBase(f.lead) : f.imp ? '_plan' : '_nao'; const g = G[k] || (G[k] = { n: 0, v: 0 }); g.n++; g.v += +f.bruto || 0; });
  const nome = k => k === '_plan' ? 'Da planilha (sem a origem)' : k === '_nao' ? 'Não informado' : FS_LEADS[k] || k;
  const R = Object.entries(G).sort((a, b) => b[1].n - a[1].n || b[1].v - a[1].v), top = R[0][1].n;
  return `<section class="cartao fs-leads" id="fs-leads"><h3>De onde vieram as festas</h3><p class="sub" style="margin:0 0 8px">O que a equipe marcou ao vender cada festa: tráfego pago, cliente antigo, indicação e as outras opções.</p>
    <div class="rolar"><table class="tab fs-ld-tab"><thead><tr><th>De onde veio</th><th class="v">Festas</th><th class="v">%</th><th class="v">Valor bruto</th></tr></thead>
    <tbody>${R.map(([k, g]) => `<tr class="${k.startsWith('_') ? 'fs-ld-sem' : ''}"><td><b>${esc(nome(k))}</b><span class="fs-ld-bar" aria-hidden="true"><i style="width:${Math.max(4, Math.round(g.n * 100 / top))}%"></i></span></td><td class="v">${int(g.n)}</td><td class="v">${Math.round(g.n * 100 / L.length)}%</td><td class="v">${brl(Math.round(g.v * 100) / 100)}</td></tr>`).join('')}</tbody></table></div></section>`;
}
function fsTotal(L) {
  const s = k => Math.round(L.reduce((t, f) => t + (k === 'gasto' || k === 'lucro' ? fsConta(f)[k] : +f[k] || 0), 0) * 100) / 100, kids = L.reduce((t, f) => t + f.contratadas + f.extra, 0);
  return `<tr><td class="fs-fixa">Total · ${int(L.length)} ${L.length === 1 ? 'festa' : 'festas'}</td><td><small>${int(kids)} ${kids === 1 ? 'criança' : 'crianças'}</small></td><td class="v">${brl(s('bruto'))}</td>
    ${FS_MAO.map(([k], i) => `<td class="v fs-m${i === FS_MAO.length - 1 ? ' fs-m-fim' : ''}">${brl(s(k))}</td>`).join('')}<td class="v fs-lucro ${s('lucro') < -0.004 ? 'neg' : ''}"><b>${brl(s('lucro'))}</b><small>${fsMargem(s('lucro'), s('bruto'))}</small></td></tr>`;
}
/* a linha, o total e os números de cima, com o que está digitado */
function fsPinta(tr) {
  const f = FS.d.festas.find(x => x.id === +tr.dataset.fs); if (!f) return;
  const v = {}; let ruim = false;
  $$('input[data-fsc]', tr).forEach(i => { const n = cxNum(i.value); i.classList.toggle('cx-ruim', Number.isNaN(n)); if (Number.isNaN(n)) ruim = true; v[i.dataset.fsc] = Number.isNaN(n) ? f[i.dataset.fsc] : n; });
  const x = { ...f, ...v }, c = fsConta(x), kids = f.contratadas + f.extra;
  const re = $('input[data-fsc="retornado"]', tr); if (re && (+x.retornado || 0) > (+x.adiant || 0) + 0.004) { re.classList.add('cx-ruim'); re.title = 'O retornado passa do adiantamento'; } else if (re) re.title = '';
  $('[data-fsgasto]', tr).textContent = brl(c.gasto);
  const lc = $('[data-fslucro]', tr), neg = c.lucro < -0.004; lc.textContent = brl(c.lucro); lc.classList.toggle('neg', neg); lc.closest('td').classList.toggle('neg', neg);
  const mg = $('[data-fsmarg]', tr); if (mg) mg.textContent = fsMargem(c.lucro, +x.bruto || 0);
  const pc = $('[data-fsporc]', tr); if (pc) pc.textContent = kids && +x.buffet > 0 ? brl(x.buffet / kids) + '/criança' : '';
  const L = fsLinhas().map(y => y.id === f.id ? x : y);
  $('#fs-tot').innerHTML = fsTotal(L); $('#fs-kpis').innerHTML = fsKpis(L);
  return ruim;
}
/* tocar no campo seleciona o que está nele (para digitar por cima). Na hora (não depois): selecionar depois apagava a 1ª tecla de quem
   digita rápido ("300" virava "00"); e o soltar do clique não desfaz a seleção */
function fsSeleciona(inp) {
  inp.addEventListener('focus', () => { try { inp.select(); } catch (e) { /* sem seleção */ } inp.dataset.sel = '1'; });
  inp.addEventListener('mouseup', e => { if (inp.dataset.sel === '1') { e.preventDefault(); inp.dataset.sel = ''; } });
  inp.addEventListener('keydown', () => { inp.dataset.sel = ''; });
}
function fsLigar() {
  $$('.fs-tab tbody tr[data-fs]').forEach(tr => {
    $$('input[data-fsc]', tr).forEach(inp => {
      inp.addEventListener('input', () => fsPinta(tr));
      fsSeleciona(inp);
      inp.addEventListener('change', () => fsGuardar(tr, inp));
      inp.addEventListener('keydown', e => {   /* como numa planilha: Enter (ou ↓) desce, Shift+Enter (ou ↑) sobe, na mesma coluna */
        const desce = (e.key === 'Enter' && !e.shiftKey) || e.key === 'ArrowDown', sobe = (e.key === 'Enter' && e.shiftKey) || e.key === 'ArrowUp';
        if (!desce && !sobe) return; e.preventDefault();
        const linhas = $$('.fs-tab tbody tr[data-fs]'), i = linhas.indexOf(tr), alvo = linhas[i + (desce ? 1 : -1)];
        const prox = alvo && $(`input[data-fsc="${inp.dataset.fsc}"]`, alvo); if (prox) prox.focus(); else inp.blur();
      });
    });
    const vz = $('select[data-fsc="parcelas"]', tr); if (vz) vz.addEventListener('change', () => fsGuardar(tr, vz));
  });
  fsUpLigar();   /* 3.37: os upgrades */
}
async function fsGuardar(tr, el) {
  const id = +tr.dataset.fs, campo = el.dataset.fsc, f = FS.d.festas.find(x => x.id === id); if (!f) return;
  let valor = el.value;
  if (el.tagName === 'INPUT') { const n = cxNum(el.value); if (Number.isNaN(n)) { aviso('Digite o valor em reais, ex.: 1.225,50'); return; } valor = n; el.value = cxFmt(n); }
  tr.classList.add('fs-salvando');
  try {
    const r = await api('fs_salvar', { id, campo, valor });
    const novo = r.festa; if (novo) { const i = FS.d.festas.findIndex(x => x.id === id); if (i >= 0) FS.d.festas[i] = novo; }
    fsPinta(tr);
    const sel = $('.fs-fixa .selo.aviso', tr); if (sel && novo && !novo.falta) sel.remove();   /* (4.2: o selo fica ao lado do nome) */
    tr.classList.remove('fs-salvando'); tr.classList.add('fs-salvo'); setTimeout(() => tr.classList.remove('fs-salvo'), 900);
  } catch (e) {
    tr.classList.remove('fs-salvando'); aviso(e.message);
    if (el.tagName === 'INPUT') el.value = cxFmt(f[campo]); else el.value = f.parcelas || '';
    fsPinta(tr);
  }
}
function fsExcel() {
  const L = fsLinhas(); if (!L.length) { aviso('Nenhuma festa para exportar.'); return; }
  const pag = f => f.formas.map(p => p.nome + (p.f === 'credito' && (f.parcSis || f.parcelas) ? ' ' + (f.parcSis || f.parcelas) + 'x' : '') + ' ' + brl(p.v)).join(' + ');
  const linhas = L.map(f => { const c = fsConta(f); return [f.data, f.aniv || (f.imp ? 'Festa da planilha' : ''), f.tema, nomeUni(f.u), f.venda || '', f.vendedora, f.contratadas + f.extra, f.vieram, f.bruto, pag(f),
    f.buffet, f.salgados, f.papelaria, f.adiant, f.retornado, c.gasto, c.lucro, f.upgrades || 0, fsUps(f).map(x => x.em ? dataBR(x.em) : 'sem data').join(' + '), fsLeadTxt(f.lead)]; });   /* 3.91: de onde veio */   /* 3.37: o upgrade e a data */
  const soma = i => Math.round(linhas.reduce((t, l) => t + (+l[i] || 0), 0) * 100) / 100;
  gBaixa(gXlsx([{ nome: 'Festas', cols: [['Data da festa', 13, 'data'], ['Aniversariante', 26, 'txt'], ['Tema', 20, 'txt'], ['Unidade', 16, 'txt'], ['Data da venda', 13, 'data'], ['Vendido por', 18, 'txt'],
    ['Crianças', 10, 'int'], ['Vieram', 9, 'int'], ['Valor bruto', 14, 'brl'], ['Pagamento', 34, 'txt'], ['Buffet', 12, 'brl'], ['Salgados', 12, 'brl'], ['Papelaria', 12, 'brl'], ['Adiantamento', 14, 'brl'],
    ['Retornado', 12, 'brl'], ['Gasto do adiant.', 15, 'brl'], ['Lucro real', 14, 'brl'], ['Upgrade', 12, 'brl'], ['Data do upgrade', 16, 'txt'], ['De onde veio', 20, 'txt']], linhas,
    total: ['Total', '', '', '', '', '', soma(6), soma(7), soma(8), '', soma(10), soma(11), soma(12), soma(13), soma(14), soma(15), soma(16), soma(17), '', ''] }]), `play-space-festas-${FS.mes}.xlsx`);
  aviso('Planilha baixada ✓');
}

/* ---------- 3.37: os extras de festa do mês (as abas "Extra" da planilha) ---------- */
function fsExtras() {
  const X = ((FS.d && FS.d.extras) || []).filter(x => FS.u === 'todas' || String(x.u) === String(FS.u)); if (!X.length) return '';
  const t = Math.round(X.reduce((s, x) => s + x.total, 0) * 100) / 100, varias = UNIS.filter(u => u.ativo).length > 1;
  return `<section class="cartao fs-extras"><h3>Extras de festa do mês <span class="num">${brl(t)}</span></h3><p class="sub" style="margin:0 0 8px">O que foi dado a mais para as festas de cada semana (as abas "Extra" da planilha), menos a devolução. Sai do lucro do mês.</p>
    <div class="rolar"><table class="tab"><thead><tr><th>Data</th>${varias ? '<th>Unidade</th>' : ''}<th>Referência</th><th class="v">Valor</th><th class="v">Devolução</th><th class="v">Reposição</th><th class="v">Gasto</th></tr></thead>
    <tbody>${X.map(x => `<tr><td>${dataBR(x.data)}</td>${varias ? `<td><i class="uni-dot" style="background:${corUni(x.u)}"></i>${esc(nomeUni(x.u))}</td>` : ''}<td>${esc(x.ref)}</td><td class="v">${brl(x.valor)}</td><td class="v">${brl(x.devolucao)}</td><td class="v">${brl(x.reposicao)}</td><td class="v"><b>${brl(x.total)}</b></td></tr>`).join('')}</tbody></table></div></section>`;
}
/* ---------- 3.37 (o dono: "Eu vou te mandar uma planilha agora das festas, eu quero que você importe ela com as datas, já destrinche, já
   coloque no financeiro" · "já lança elas no calendário"): a planilha das festas (Excel) ----------
   Lida aqui mesmo (lerXlsx). As abas de festa de cada unidade ("Anália Festa", "Morumbi Festa": a unidade sai do nome da aba) e as abas
   "Extra". Em cada aba, o cabeçalho é achado pelos nomes das colunas (Data, Vendedor, Valor da festa, Data da festa, Forma de PG, valor bruto,
   Valor líquido, Adicional bruto e líquido, Buffet Doces, Buffet Salgados, Papelaria, Adiantamento e o valor, Devolução e o valor). Antes de
   gravar, a prévia (quantas festas novas, quantas já estavam no sistema, quantas já tinham vindo); importar de novo não duplica. */
const fsNormX = s => fsNorm(s == null ? '' : String(s)).replace(/\s+/g, ' ').trim();   /* (o fsNorm de cima, sem espaço sobrando) */
const fsDiaX = v => { if (typeof v === 'number') return gSerial(v); const t = String(v == null ? '' : v).trim(); if (/^\d{4}-\d{2}-\d{2}/.test(t)) return t.slice(0, 10);
  const m = t.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/); return m ? `${m[3]}-${m[2].padStart(2, '0')}-${m[1].padStart(2, '0')}` : ''; };
const fsNumX = v => { if (typeof v === 'number' && isFinite(v)) return Math.round(v * 100) / 100; if (typeof v === 'string' && v.trim()) { const n = cxNum(v); return Number.isNaN(n) ? null : n; } return null; };
function fsUniDaAba(nome) {
  const n = fsNormX(nome), lugar = ['analia', 'morumbi'].find(k => n.includes(k)); if (!lugar) return 0;
  const u = UNIS.find(x => x.ativo && fsNormX(x.nome).includes(lugar) && !/casa ?to[mn]/.test(fsNormX(x.nome))); return u ? u.id : 0;
}
function fsLerFestas(folhas) {
  const festas = [], extras = [], avisos = [];
  for (const { nome, rows } of folhas) {
    const n = fsNormX(nome), u = fsUniDaAba(nome);
    if (n.startsWith('extra')) {
      if (!u) { avisos.push(`A aba "${nome}" não diz a unidade (Anália ou Morumbi): ficou de fora.`); continue; }
      const hr = rows.findIndex(r => (r || []).some(c => fsNormX(c) === 'referencia')); if (hr < 0) continue;
      const cab = (rows[hr] || []).map(fsNorm), ci = (k, de = 0) => { for (let i = de; i < cab.length; i++) if (cab[i] === k) return i; return -1; };
      const cd = ci('data'), cr = ci('referencia'), cv = ci('valor'), cdv = ci('devolucao'), crp = ci('reposicao'), cd2 = cd >= 0 ? ci('data', cd + 1) : -1;
      rows.slice(hr + 1).forEach(r => { r = r || []; const d = fsDiaX(r[cd]), v = fsNumX(r[cv]); if (!d || v == null) return;
        extras.push({ u, data: d, ref: String(r[cr] == null ? '' : r[cr]).trim(), valor: v, devolucao: cdv >= 0 ? fsNumX(r[cdv]) : null, reposicao: crp >= 0 ? fsNumX(r[crp]) : null, data2: cd2 >= 0 ? fsDiaX(r[cd2]) : '' }); });
      continue;
    }
    const hr = rows.findIndex(r => (r || []).some(c => fsNormX(c) === 'data da festa')); if (hr < 0) continue;
    if (!u) { avisos.push(`A aba "${nome}" não diz a unidade (Anália ou Morumbi): ficou de fora.`); continue; }
    const col = {};
    (rows[hr] || []).map(fsNorm).forEach((c, i) => {
      if (c === 'data' && col.venda == null) col.venda = i; else if (c.startsWith('vendedor')) col.vendedora = i; else if (c === 'valor da festa') col.valor_festa = i; else if (c === 'data da festa') col.data = i;
      else if (c.startsWith('bib')) col.bibidi = i; else if (c.startsWith('forma')) col.forma = i; else if (c === 'valor bruto') col.bruto = i; else if (c === 'valor liquido') col.liquido = i;
      else if (c === 'adicional bruto') col.adic_bruto = i; else if (c === 'adicional liquido') col.adic_liq = i; else if (c === 'buffet doces') col.doces = i; else if (c === 'buffet salgados') col.salgados = i;
      else if (c === 'papelaria') col.papelaria = i; else if (c === 'adiantamento') { col.adiant_em = i; col.adiant = i + 1; } else if (c === 'devolucao') { col.devol_em = i; col.devol = i + 1; } });
    rows.slice(hr + 1).forEach((r, k) => { r = r || []; const g = key => col[key] == null ? null : r[col[key]], d = fsDiaX(g('data')); if (!d) return;
      const bib = g('bibidi'); festas.push({ u, aba: nome, linha: hr + k + 2, data: d, venda: fsDiaX(g('venda')), vendedora: String(g('vendedora') == null ? '' : g('vendedora')).trim(), valor_festa: fsNumX(g('valor_festa')),
        bruto: fsNumX(g('bruto')), liquido: fsNumX(g('liquido')), adic_bruto: fsNumX(g('adic_bruto')), adic_liq: fsNumX(g('adic_liq')), forma: String(g('forma') == null ? '' : g('forma')).trim(),
        bibidi: bib == null || bib === '' ? '' : bib === 1 ? 'sim' : String(bib), doces: fsNumX(g('doces')), salgados: fsNumX(g('salgados')), papelaria: fsNumX(g('papelaria')),
        adiant_em: fsDiaX(g('adiant_em')), adiant: fsNumX(g('adiant')), devol_em: fsDiaX(g('devol_em')), devol: fsNumX(g('devol')) }); });
  }
  return { festas, extras, avisos };
}
function fsImportar() {
  let LIDO = null;
  const f = gFolha('Importar a planilha das festas', `<p class="sub" style="margin:0 0 10px">Escolha a planilha das festas (Excel). Cada aba de festa (a da Anália, a do Morumbi) entra com as datas, quem vendeu, os valores e os custos: as festas aparecem no calendário do sistema e aqui. Antes de gravar, você vê o que vai entrar. Importar de novo a mesma planilha não duplica.</p>
    <input class="inp g-arq" type="file" id="fs-arq" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"><div id="fs-prev" class="pl-prev"></div>`, {
    ok: 'Importar as festas',
    fazer: async () => { if (!LIDO) throw new Error('Escolha a planilha das festas.'); if (!LIDO.festas.length && !LIDO.extras.length) throw new Error('Não achei festas nessa planilha.');
      const r = await api('fs_importar', { festas: LIDO.festas, extras: LIDO.extras });
      aviso(`Planilha importada ✓ ${r.novas} ${r.novas === 1 ? 'festa nova' : 'festas novas'} no calendário${r.sistema ? `, ${r.sistema} que já ${r.sistema === 1 ? 'estava' : 'estavam'} no sistema` : ''}${r.atualizadas ? `, ${r.atualizadas} ${r.atualizadas === 1 ? 'atualizada' : 'atualizadas'}` : ''}`);
      FS.d = null; festasDesenhar(); } });
  const arq = $('#fs-arq', f), prev = $('#fs-prev', f);
  arq.onchange = async () => { LIDO = null; prev.innerHTML = '<div class="vazio">Lendo a planilha…</div>'; const a = arq.files && arq.files[0]; if (!a) { prev.innerHTML = ''; return; }
    try {
      const X = await lerXlsx(await a.arrayBuffer()), folhas = []; for (const fl of X.folhas) folhas.push({ nome: fl.nome, rows: await X.lerFolha(fl) });
      const L = fsLerFestas(folhas); if (!L.festas.length && !L.extras.length) throw new Error('Não achei festas nessa planilha (as abas precisam ter a coluna "Data da festa").');
      const r = await api('fs_importar', { previa: 1, festas: L.festas, extras: L.extras }); LIDO = L;
      const porU = {}; L.festas.forEach(x => { const k = x.u; porU[k] = porU[k] || { n: 0, v: 0, de: x.data, ate: x.data }; porU[k].n++; porU[k].v += (x.valor_festa || 0) + (x.adic_bruto || 0); if (x.data < porU[k].de) porU[k].de = x.data; if (x.data > porU[k].ate) porU[k].ate = x.data; });
      prev.innerHTML = `<div class="fs-prev-u">${Object.entries(porU).map(([u, x]) => `<div><i class="uni-dot" style="background:${corUni(+u)}"></i><b>${esc(nomeUni(+u))}</b> · ${int(x.n)} ${x.n === 1 ? 'festa' : 'festas'} · ${brl(Math.round(x.v * 100) / 100)}<small> · de ${dataBR(x.de)} a ${dataBR(x.ate)}</small></div>`).join('')}</div>
        <p class="sub" style="margin:8px 0 0"><b>${int(r.novas)}</b> ${r.novas === 1 ? 'festa nova vai' : 'festas novas vão'} para o calendário${r.sistema ? ` · <b>${int(r.sistema)}</b> já ${r.sistema === 1 ? 'estava' : 'estavam'} no sistema (só os custos entram)` : ''}${r.atualizadas ? ` · <b>${int(r.atualizadas)}</b> já ${r.atualizadas === 1 ? 'tinha vindo' : 'tinham vindo'} (são atualizadas)` : ''}${r.canceladas ? ` · ${int(r.canceladas)} ${r.canceladas === 1 ? 'cancelada fica' : 'canceladas ficam'} de fora` : ''}${L.extras.length ? ` · ${int(L.extras.length)} ${L.extras.length === 1 ? 'extra' : 'extras'} de festa` : ''}.</p>
        ${[...L.avisos, ...(r.erros || [])].map(t => `<p class="erro" style="margin:6px 0 0">${esc(t)}</p>`).join('')}`;
    } catch (e) { LIDO = null; prev.innerHTML = `<p class="erro" style="margin:0">${esc(e.message)}</p>`; } };
}

/* ---------- 3.37 (o dono: "no relatório tem que ter uma opção upgrades e a data do upgrade. É porque no outro sistema eu acho que não tem.
   Ou se tiver, pode colocar. No caso, da planilha"): os upgrades do mês ----------
   Da festa vendida aqui: o upgrade e o adicional vendidos no sistema, com a data da venda (só para ver). Da festa da planilha: o "Adicional"
   da planilha é o upgrade, mas a planilha não tem a data: você lança a data do upgrade (e acerta o valor, se precisar). Uma festa da planilha
   sem upgrade ganha um pelo "Lançar upgrade". Tudo vai para o PDF do mês, o do ano e o Excel. */
const fsUps = f => Array.isArray(f.ups) ? f.ups : [];
const fsUpsMini = f => fsUps(f).map(x => `<small class="fs-up-mini">${x.tipo === 'Adicional' ? 'adicional' : 'upgrade'} ${brl(x.v)}${x.em ? ' em ' + dataBR(x.em).slice(0, 5) : ' · sem data'}</small>`).join('');
function fsUpgrades() {
  const L = fsLinhas(), varias = UNIS.filter(u => u.ativo).length > 1, R = [];
  L.forEach(f => { const us = fsUps(f);
    if (f.imp) { if (us.length || FS.upNovo === f.id) R.push([f, us.find(x => x.de === 'planilha') || { tipo: 'Upgrade', v: null, em: f.upEm || '', txt: '', por: f.vendedora, de: 'planilha' }]); }
    else us.forEach(x => R.push([f, x])); });
  const sem = L.filter(f => f.imp && !fsUps(f).length && FS.upNovo !== f.id);
  if (!R.length && !sem.length) return '';
  const t = Math.round(R.reduce((s, [, x]) => s + (+x.v || 0), 0) * 100) / 100, semData = R.filter(([, x]) => +x.v > 0 && !x.em).length;
  const nome = f => esc(f.aniv || (f.imp ? 'Festa da planilha' : 'Festa'));
  return `<section class="cartao fs-ups" id="fs-ups"><h3>Upgrades do mês <span class="num">${brl(t)}</span></h3><p class="sub" style="margin:0 0 8px">Os upgrades das festas e a data de cada um. Os vendidos no sistema já vêm com a data. Na festa da planilha, o upgrade é o "Adicional" da planilha, que não tem a data: lance a data aqui.${semData ? ` <b class="fs-up-falta">${semData} sem a data.</b>` : ''}</p>
    ${R.length ? `<div class="rolar"><table class="tab fs-up-tab"><thead><tr><th>Festa</th>${varias ? '<th>Unidade</th>' : ''}<th>Upgrade</th><th>Vendido por</th><th class="v">Valor</th><th>Data do upgrade</th></tr></thead>
    <tbody>${R.map(([f, x]) => { const pl = x.de === 'planilha';
      return `<tr data-fsup="${f.id}"><td><b>${FS_SEM[new Date(f.data + 'T12:00:00').getDay()]} ${dataBR(f.data).slice(0, 5)}</b> · ${nome(f)}</td>${varias ? `<td><i class="uni-dot" style="background:${corUni(f.u)}"></i>${esc(nomeUni(f.u))}</td>` : ''}
        <td>${esc(x.tipo)}${x.txt ? ` <small>${esc(x.txt)}</small>` : ''}</td><td>${esc(x.por || '—')}</td>
        <td class="v">${pl ? `<input class="fs-in num fs-up-v" data-fsupc="up_valor" inputmode="decimal" autocomplete="off" placeholder="0,00" value="${esc(cxFmt(x.v))}" aria-label="Valor do upgrade · festa de ${dataBR(f.data)}">` : `<b>${brl(x.v)}</b>`}</td>
        <td>${pl ? `<input class="fs-in fs-up-d" type="date" id="fs-up-d-${f.id}" data-fsupc="up_em" min="2020-01-01" max="2099-12-31" value="${esc(x.em || '')}" aria-label="Data do upgrade · festa de ${dataBR(f.data)}">${x.em ? '' : ' <small class="fs-up-falta">sem data</small>'}` : `<b>${dataBR(x.em)}</b> <small>do sistema</small>`}</td></tr>`; }).join('')}</tbody></table></div>` : ''}
    ${sem.length ? `<div class="fs-up-nova"><select class="fs-in" id="fs-up-nova" aria-label="Lançar upgrade numa festa da planilha"><option value="">+ Lançar upgrade numa festa da planilha…</option>${sem.map(f => `<option value="${f.id}">${dataBR(f.data).slice(0, 5)} · ${nome(f)}${varias ? ' · ' + esc(nomeUni(f.u)) : ''}${f.vendedora ? ' · ' + esc(f.vendedora) : ''}</option>`).join('')}</select></div>` : ''}</section>`;
}
function fsUpLigar() {
  $$('#fs-ups [data-fsupc="up_valor"]').forEach(inp => { fsSeleciona(inp); inp.addEventListener('change', () => fsUpGuardar(inp));
    inp.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); const d = $('[data-fsupc="up_em"]', inp.closest('tr')); if (d) d.focus(); } }); });
  $$('#fs-ups [data-fsupc="up_em"]').forEach(inp => { inp.dataset.antes = inp.value;   /* a data: salva quando fica completa (o ano de 2020 em diante) ou ao sair do campo; enquanto digita o ano, ainda não */
    const vai = () => { if (inp.value !== inp.dataset.antes && !inp.dataset.indo) { inp.dataset.indo = '1'; fsUpGuardar(inp); } };
    inp.addEventListener('change', () => { if (/^20[2-9]\d-\d\d-\d\d$/.test(inp.value)) vai(); });
    inp.addEventListener('blur', vai);
    inp.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); inp.blur(); } }); });
  const nv = $('#fs-up-nova'); if (nv) nv.onchange = () => { const id = +nv.value; if (!id) return; FS.upNovo = id; fsRedesenha(`#fs-ups tr[data-fsup="${id}"] [data-fsupc="up_valor"]`); };
}
/* redesenha o corpo (os números de cima, a tabela e os upgrades) e volta o cursor para o campo */
function fsRedesenha(foco) { const c = $('#fs-corpo'); if (!c || !FS.d) return; c.innerHTML = fsCorpo(); fsLigar(); if (!foco) return;
  let n = 0; const tenta = () => { const el = $(foco); if (el) el.focus(); else if (n++ < 14) setTimeout(tenta, 50); }; tenta(); }   /* (o botão da data nasce logo depois: o calendário das Finanças) */
async function fsUpGuardar(inp) {
  const tr = inp.closest('tr'), id = +tr.dataset.fsup, campo = inp.dataset.fsupc; let valor = inp.value;
  if (campo === 'up_valor') { const n = cxNum(valor); if (Number.isNaN(n)) { aviso('Digite o valor em reais, ex.: 300,00'); return; } valor = n; }
  else if (valor && !/^20\d\d-\d\d-\d\d$/.test(valor)) { aviso('A data do upgrade não está certa.'); return; }
  tr.classList.add('fs-salvando');
  try {
    const r = await api('fs_salvar', { id, campo, valor });
    if (r.festa) { const i = FS.d.festas.findIndex(x => x.id === id); if (i >= 0) FS.d.festas[i] = r.festa; }
    const a = document.activeElement, ta = a && a.closest ? a.closest('#fs-ups tr[data-fsup]') : null, qual = !ta ? '' : a.dataset.fsupc ? `[data-fsupc="${a.dataset.fsupc}"]` : a.classList.contains('dp-campo') ? '.dp-campo' : '';
    fsRedesenha(ta && qual ? `#fs-ups tr[data-fsup="${ta.dataset.fsup}"] ${qual}` : null);   /* o cursor fica onde estava (no valor ou no botão da data) */
    const tr2 = $(`#fs-ups tr[data-fsup="${id}"]`); if (tr2) { tr2.classList.add('fs-salvo'); setTimeout(() => tr2.classList.remove('fs-salvo'), 900); }
  } catch (e) { tr.classList.remove('fs-salvando'); aviso(e.message); }
}


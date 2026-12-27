/* Play Space 4.98 (Finanças): o FLUXO DE CAIXA das festas, dos convites e dos eventos (fluxo.php).
   A reunião da Renata (financeiro) com o Zé (sistema): mostrar os valores recebidos de festas e convites, para a Renata conferir com a
   conta do banco; e registrar as entradas e as saídas dos eventos proprietários e dos externos (onde também trabalham as extras).
   - Do sistema: cada pagamento (festa, convite, evento) e o devolvido. À mão: a entrada ou a saída de um evento. Das Extras: o que foi
     pago à extra de um evento. Do app da Duda: as despesas dos eventos.
   - Cada linha tem "Conferido no banco" (e o dia todo de uma vez); o que falta conferir fica à vista. */
'use strict';
const FX = { mes: '', u: 'todas', tipo: '', falta: false, busca: '', d: null, n: 0 };
try { const g = JSON.parse(localStorage.getItem('psfin-fluxo') || 'null'); if (g && /^\d{4}-\d{2}$/.test(g.mes || '')) FX.mes = g.mes; if (g && g.u) FX.u = g.u; if (g && g.tipo) FX.tipo = g.tipo; FX.falta = !!(g && g.falta); } catch (e) { /* sem o guardado */ }
if (!FX.mes) { const h = new Date(); FX.mes = `${h.getFullYear()}-${String(h.getMonth() + 1).padStart(2, '0')}`; }
const fxGuarda = () => { try { localStorage.setItem('psfin-fluxo', JSON.stringify({ mes: FX.mes, u: FX.u, tipo: FX.tipo, falta: FX.falta })); } catch (e) { /* sem espaço */ } };
const FX_TIPOS = { festa: 'Festas', conv: 'Convites', prop: 'Eventos proprietários', ext: 'Eventos externos', dev: 'Devoluções de adiantamento' };
const FX_UM = { festa: 'Festa', conv: 'Convite', prop: 'Evento proprietário', ext: 'Evento externo', dev: 'Devolução de adiantamento' };
const FX_ORIGEM = { sistema: 'do sistema', estorno: 'do sistema', manual: 'lançado aqui', extra: 'das Extras', duda: 'do app da Duda', adiant: 'dos Adiantamentos das Extras', festa_adiant: 'da tela Festas', planilha: 'da planilha das festas' };
const fxForma = f => (FX.d && FX.d.formasNomes && FX.d.formasNomes[f]) || (f ? f : '—');

function fluxoDesenhar() {
  const t = $('#tela'); if (!t) return;
  const unis = UNIS.filter(x => x.ativo).map(x => x.id);
  t.innerHTML = `<div class="fx-tela"><div class="topo"><div><h1>Fluxo de caixa</h1><div class="sub">Festas, convites, eventos e devoluções de adiantamento: o que entrou e o que saiu, para conferir com a conta do banco</div></div>
      <div class="lista-acoes"><button class="btn btn-ghost" id="fx-excel">Exportar Excel</button><button class="btn btn-ghost" id="fx-saida">+ Saída de evento</button><button class="btn btn-brand" id="fx-entrada">+ Entrada de evento</button></div></div>
    <div class="filtros"><div class="chips"><button class="chip" data-fxmes="-1" aria-label="Mês anterior">‹</button><b class="g-mes">${esc(fsMesNome(FX.mes))}</b><button class="chip" data-fxmes="1" aria-label="Mês seguinte">›</button>
      ${unis.length > 1 ? `<button class="chip ${FX.u === 'todas' ? 'on' : ''}" data-fxu="todas">Todas as unidades</button>${unis.map(u => `<button class="chip ${String(FX.u) === String(u) ? 'on' : ''}" data-fxu="${u}"><i style="background:${corUni(u)}"></i>${esc(nomeUni(u))}</button>`).join('')}` : ''}</div>
      <div class="chips fx-tipos"><button class="chip ${!FX.tipo ? 'on' : ''}" data-fxt="">Tudo</button>${Object.entries(FX_TIPOS).map(([k, n]) => `<button class="chip fx-c-${k} ${FX.tipo === k ? 'on' : ''}" data-fxt="${k}"><i></i>${n}</button>`).join('')}
        <button class="chip ${FX.falta ? 'on' : ''}" data-fxfalta aria-pressed="${FX.falta}">Só o que falta conferir</button><input class="chip g-busca" id="fx-busca" type="search" placeholder="Buscar cliente, evento…" value="${esc(FX.busca)}" aria-label="Buscar"></div></div>
    <div id="fx-corpo">${FX.d && FX.d.mes === FX.mes ? fxCorpo() : '<div class="vazio">Carregando o fluxo de caixa…</div>'}</div></div>`;
  $$('[data-fxmes]').forEach(b => b.onclick = () => { const [a, m] = FX.mes.split('-').map(Number), d = new Date(a, m - 1 + +b.dataset.fxmes, 1); FX.mes = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`; fxGuarda(); FX.d = null; fluxoDesenhar(); });
  $$('[data-fxu]').forEach(b => b.onclick = () => { FX.u = b.dataset.fxu === 'todas' ? 'todas' : +b.dataset.fxu; fxGuarda(); FX.d = null; fluxoDesenhar(); });
  $$('[data-fxt]').forEach(b => b.onclick = () => { FX.tipo = b.dataset.fxt; fxGuarda(); fluxoDesenhar(); });
  $('[data-fxfalta]').onclick = () => { FX.falta = !FX.falta; fxGuarda(); fluxoDesenhar(); };
  const bu = $('#fx-busca'); bu.oninput = () => { FX.busca = bu.value; fxRedesenha(); };
  $('#fx-entrada').onclick = () => fxMovFolha(null, 'entrada'); $('#fx-saida').onclick = () => fxMovFolha(null, 'saida'); $('#fx-excel').onclick = fxExcel;
  if (FX.d && FX.d.mes === FX.mes) fxLigar(); else fxCarregar();
}
function fxRedesenha() { const c = $('#fx-corpo'); if (c && FX.d) { c.innerHTML = fxCorpo(); fxLigar(); } }
async function fxCarregar() {
  const n = ++FX.n, mes = FX.mes, c = $('#fx-corpo'); if (c) c.classList.add('carregando');
  try { const r = await api('fx_listar', { mes, u: FX.u }); if (n !== FX.n || ABA !== 'fluxo') return; FX.d = r; }
  catch (e) { if (n === FX.n) { aviso(e.message); const c2 = $('#fx-corpo'); if (c2) { c2.classList.remove('carregando'); c2.innerHTML = `<div class="vazio">${esc(e.message)}</div>`; } } return; }
  if (FX.mes === mes) fluxoDesenhar();
}
/* as linhas que aparecem: o tipo, o que falta conferir e a busca */
function fxLinhas() {
  const b = fsNorm(FX.busca).trim();
  return FX.d.linhas.filter(x => (!FX.tipo || x.tipo === FX.tipo) && (!FX.falta || !x.conf) && (!b || fsNorm(`${x.item} ${x.cli} ${x.ev} ${x.desc}`).includes(b)));
}
function fxCorpo() {
  const D = FX.d, T = D.total, L = fxLinhas();
  const kp = `<div class="grade fs-kpis">${kpi('Entrou', brl(T.ent), `${int(D.linhas.filter(x => x.ent > 0.004).length)} recebimentos e entradas`, 'lucro')}${kpi('Saiu', brl(T.sai), 'eventos, extras e devolvido')}
    ${kpi('Saldo do mês', brl(T.saldo), 'o que entrou menos o que saiu', T.saldo < -0.004 ? 'alerta' : '')}${kpi('Falta conferir', brl(T.faltaV), T.n ? `${int(T.conf)} de ${int(T.n)} linhas conferidas no banco` : 'nada no mês', T.faltaV > 0.004 ? 'devido' : '')}</div>`;
  const tipos = `<div class="fx-tps">${D.tipos.map(p => `<button class="fx-tp fx-c-${p.t} ${FX.tipo === p.t ? 'on' : ''}" data-fxt2="${p.t}"><span><i></i><b>${esc(p.nome)}</b></span><span class="num">${brl(p.ent)}</span>
    <small>${p.n ? `${int(p.n)} ${p.n === 1 ? 'linha' : 'linhas'}${p.sai > 0.004 ? ` · saiu ${brl(p.sai)}` : ''}${p.faltaV > 0.004 ? ` · falta conferir ${brl(p.faltaV)}` : ' · tudo conferido ✓'}` : 'nada no mês'}</small></button>`).join('')}</div>`;
  const formas = D.formas.length ? `<div class="cartao fx-formas"><h3>Por forma de pagamento <small>· o que entrou, para bater com o banco</small></h3><div class="fx-fl">${D.formas.map(f => `<div class="fx-f"><b>${esc(f.nome)}</b><span class="num">${brl(f.ent)}</span><small>${f.conf >= f.ent - 0.004 ? 'conferido ✓' : `conferido ${brl(f.conf)} · falta ${brl(f.ent - f.conf)}`}</small></div>`).join('')}</div></div>` : '';
  const evs = D.eventos.filter(e => !FX.tipo || FX.tipo === e.t || (FX.tipo === 'conv' && e.t === 'prop'));
  const eventos = evs.length ? `<div class="cartao fx-evs"><h3>Eventos do mês <small>· entradas, saídas e o resultado de cada um</small></h3><div class="rolar"><table class="fz-tab fx-evt"><thead><tr><th>Evento</th><th class="v">Entrou</th><th class="v">Saiu</th><th class="v">Extras</th><th class="v">Resultado</th></tr></thead><tbody>
    ${evs.map(e => `<tr><td><span class="fx-t fx-c-${e.t}"><i></i>${e.t === 'ext' ? 'Externo' : 'Proprietário'}</span> <b>${esc(e.nome)}</b></td><td class="v">${brl(e.ent)}</td><td class="v">${brl(e.sai)}</td><td class="v">${e.extras > 0.004 ? brl(e.extras) : '—'}</td><td class="v"><b class="${e.res < -0.004 ? 'fx-neg' : 'fx-pos'}">${brl(e.res)}</b></td></tr>`).join('')}</tbody></table></div></div>` : '';
  let corpo;
  if (!L.length) corpo = `<div class="vazio">${D.linhas.length ? 'Nada com esses filtros.' : `Nenhum recebimento de festa, convite ou evento em ${esc(fsMesNome(FX.mes).toLowerCase())}.`}</div>`;
  else { const dias = []; L.forEach(x => { let d = dias.find(y => y.dia === x.dia); if (!d) { d = { dia: x.dia, L: [] }; dias.push(d); } d.L.push(x); });
    corpo = `<div class="rolar"><table class="fz-tab fx-tab"><thead><tr><th>Hora</th><th>Tipo</th><th>O quê</th><th>Forma</th><th class="v">Entrou</th><th class="v">Saiu</th><th>No banco</th><th></th></tr></thead><tbody>
      ${dias.map(d => { const w = new Date(d.dia + 'T12:00:00'), e = d.L.reduce((t, x) => t + x.ent, 0), s = d.L.reduce((t, x) => t + x.sai, 0), falta = d.L.filter(x => !x.conf);
        return `<tr class="g-dia fx-dia"><td colspan="8"><b>${FZ_SEM[w.getDay()]} ${esc(dataBR(d.dia))}</b><span>entrou ${brl(e)}${s > 0.004 ? ` · saiu ${brl(s)}` : ''}</span>${falta.length ? `<button class="link" data-fxdia="${d.dia}">Conferir o dia (${falta.length})</button>` : '<span class="fx-ok">dia conferido ✓</span>'}</td></tr>` + d.L.map(fxLinha).join(''); }).join('')}</tbody>
      <tfoot><tr><td colspan="4">Total ${FX.tipo || FX.falta || FX.busca ? 'do que aparece' : 'do mês'} · ${int(L.length)} ${L.length === 1 ? 'linha' : 'linhas'}</td><td class="v">${brl(L.reduce((t, x) => t + x.ent, 0))}</td><td class="v">${brl(L.reduce((t, x) => t + x.sai, 0))}</td><td colspan="2"></td></tr></tfoot></table></div>`; }
  return `${kp}${tipos}${formas}${eventos}<div class="cartao">${corpo}</div>
    <p class="fs-expl"><b>Do sistema:</b> cada pagamento de festa, convite e evento, e o que foi devolvido. <b>Lançado aqui:</b> as entradas e as saídas dos eventos (toque em <b>+ Entrada</b> ou <b>+ Saída de evento</b>). <b>Das Extras:</b> o que foi pago à extra que trabalhou num evento. <b>Devoluções de adiantamento:</b> o que voltou por Pix do adiantamento das extras (no dia do "Recebi o Pix") e o retornado do adiantamento de cada festa (no dia da festa). Marque <b>No banco</b> quando conferir o valor na conta.</p>`;
}
function fxLinha(x) {
  const uni = x.u ? nomeUni(x.u) : '', sub = [x.cli, x.desc, uni, FX_ORIGEM[x.origem] || ''].filter(Boolean).map(esc).join(' · ');
  return `<tr data-fxr="${esc(x.ref)}" class="${x.conf ? 'fx-conf' : ''}"><td class="fz-dia">${esc(x.h || '—')}</td><td><span class="fx-t fx-c-${x.tipo}"><i></i>${esc(FX_UM[x.tipo])}</span></td>
    <td class="fx-it"><b>${esc(x.item)}</b>${sub ? `<small>${sub}</small>` : ''}</td><td>${esc(x.forma ? fxForma(x.forma) : '—')}</td>
    <td class="v">${x.ent > 0.004 ? `<b class="fx-pos">${brl(x.ent)}</b>` : ''}</td><td class="v">${x.sai > 0.004 ? `<b class="fx-neg">${brl(x.sai)}</b>` : ''}</td>
    <td><button class="fz-tg ${x.conf ? 'sim' : ''}" data-fxconf aria-pressed="${x.conf}" title="${x.conf ? `Conferido por ${esc(x.conf_por)} em ${esc(quandoBR(x.conf_em))}. Toque para desmarcar` : 'Toque quando conferir no banco'}">${x.conf ? '✓ Conferido' : 'Conferir'}</button></td>
    <td class="fz-x">${x.pode ? `<button class="link fx-ed" data-fxedit="${x.id}">Editar</button><button class="link" data-fxtira="${x.id}" aria-label="Tirar">×</button>` : ''}</td></tr>`;
}
function fxLigar() {
  $$('[data-fxt2]').forEach(b => b.onclick = () => { FX.tipo = FX.tipo === b.dataset.fxt2 ? '' : b.dataset.fxt2; fxGuarda(); fluxoDesenhar(); });
  const conferir = async (refs, conf, el) => { if (el) el.disabled = true; try { FX.d = await api('fx_conferir', { refs, conf: conf ? 1 : 0, mes: FX.mes, u: FX.u }); fxRedesenha(); aviso(conf ? (refs.length > 1 ? `${refs.length} conferidas ✓` : 'Conferido ✓') : 'Desmarcado'); } catch (e) { aviso(e.message); if (el) el.disabled = false; } };
  $$('tr[data-fxr] [data-fxconf]').forEach(b => b.onclick = () => conferir([b.closest('tr').dataset.fxr], b.getAttribute('aria-pressed') !== 'true', b));
  $$('[data-fxdia]').forEach(b => b.onclick = () => conferir(fxLinhas().filter(x => x.dia === b.dataset.fxdia && !x.conf).map(x => x.ref), true, b));
  const acha = id => FX.d.linhas.find(x => x.origem === 'manual' && x.id === +id);
  $$('[data-fxedit]').forEach(b => b.onclick = () => fxMovFolha(acha(b.dataset.fxedit)));
  $$('[data-fxtira]').forEach(b => b.onclick = () => { const x = acha(b.dataset.fxtira); if (!x) return;
    folha('Tirar este lançamento?', `<p class="dica"><b>${esc(x.item)}</b> · ${dataBR(x.dia)} · ${brl(x.ent || x.sai)}. Sai do fluxo de caixa; fica guardado quem tirou.</p>`, 'Tirar', async () => {
      FX.d = await api('fx_mov_tirar', { id: x.id, mes: FX.mes, u_filtro: FX.u }); fxRedesenha(); aviso('Tirado ✓'); }); });
}
/* a entrada ou a saída de um evento: proprietário ou externo, o nome, o dia, a loja, o valor, a forma e o que foi */
function fxMovFolha(x, tipoIni) {
  const hoje = fzHoje(), v = x ? { t: x.tipo, ev: x.ev, mov: x.mov, dia: x.dia, u: x.u, valor: x.ent || x.sai, forma: x.forma, desc: x.desc } : { t: FX.tipo === 'ext' ? 'ext' : 'prop', ev: '', mov: tipoIni || 'entrada', dia: hoje.slice(0, 7) === FX.mes ? hoje : FX.mes + '-01', u: FX.u === 'todas' ? null : +FX.u, valor: null, forma: 'pix', desc: '' };
  let t = v.t, mov = v.mov; const unis = UNIS.filter(u => u.ativo || u.id === v.u), nomes = (FX.d && FX.d.nomesEv) || [];
  const dl = () => nomes.filter(n => n.startsWith(t + ':')).map(n => `<option value="${esc(n.slice(t.length + 1))}"></option>`).join('');
  const f = folha(x ? 'Corrigir lançamento do evento' : mov === 'saida' ? 'Saída de evento' : 'Entrada de evento', `<div class="fz-form">
      <div class="fz-c"><span class="lbl">Evento</span><div class="chips fz-onde" role="radiogroup"><button type="button" class="chip ${t === 'prop' ? 'on' : ''}" data-fxmt="prop">Evento proprietário</button><button type="button" class="chip ${t === 'ext' ? 'on' : ''}" data-fxmt="ext">Evento externo</button></div>
        <input class="inp" id="fxm-ev" list="fxm-dl" autocomplete="off" maxlength="80" placeholder="Nome do evento" value="${esc(v.ev)}"><datalist id="fxm-dl">${dl()}</datalist></div>
      <div class="fz-c"><span class="lbl">É</span><div class="g-seg2" role="group"><button type="button" class="${mov === 'entrada' ? 'on' : ''}" data-fxmm="entrada">Entrada (entrou dinheiro)</button><button type="button" class="${mov === 'saida' ? 'on' : ''}" data-fxmm="saida">Saída (gasto)</button></div></div>
      <div class="fz-2"><label class="fz-c"><span class="lbl">Valor (R$)</span><input class="inp" id="fxm-v" inputmode="decimal" autocomplete="off" value="${v.valor != null ? esc(cxFmt(v.valor)) : ''}" placeholder="0,00"></label>
        <label class="fz-c"><span class="lbl">Dia</span><input class="inp" type="date" id="fxm-d" value="${esc(v.dia)}"></label></div>
      <div class="fz-2"><label class="fz-c"><span class="lbl">Forma</span><select class="inp" id="fxm-f"><option value="">—</option>${Object.entries((FX.d && FX.d.formasNomes) || {}).map(([k, n]) => `<option value="${k}" ${v.forma === k ? 'selected' : ''}>${esc(n)}</option>`).join('')}</select></label>
        ${unis.length > 1 ? `<label class="fz-c"><span class="lbl">Loja</span><select class="inp" id="fxm-u"><option value="">— (sem loja)</option>${unis.map(u => `<option value="${u.id}" ${v.u === u.id ? 'selected' : ''}>${esc(u.nome)}</option>`).join('')}</select></label>` : ''}</div>
      <label class="fz-c"><span class="lbl">O que foi</span><input class="inp" id="fxm-desc" autocomplete="off" maxlength="200" value="${esc(v.desc)}" placeholder="ex.: ingressos vendidos no local, decoração, buffet"></label></div>`, x ? 'Salvar' : 'Lançar', async () => {
    const n = cxNum($('#fxm-v').value); if (Number.isNaN(n) || !(n > 0)) throw new Error('Escreva o valor (ex.: 350,00).'); if (!$('#fxm-ev').value.trim()) throw new Error('Escreva o nome do evento.');
    const u = $('#fxm-u');
    FX.d = await api('fx_mov_salvar', { id: x ? x.id : 0, ev_t: t, evento: $('#fxm-ev').value, tipo: mov, valor: n, dia: $('#fxm-d').value, forma: $('#fxm-f').value, u: u ? u.value : '', descricao: $('#fxm-desc').value, mes: FX.mes, u_filtro: FX.u });
    fxRedesenha(); aviso(x ? 'Salvo ✓' : mov === 'saida' ? 'Saída lançada ✓' : 'Entrada lançada ✓'); });
  $$('[data-fxmt]').forEach(b => b.onclick = () => { t = b.dataset.fxmt; $$('[data-fxmt]').forEach(y => y.classList.toggle('on', y === b)); $('#fxm-dl').innerHTML = dl(); });
  $$('[data-fxmm]').forEach(b => b.onclick = () => { mov = b.dataset.fxmm; $$('[data-fxmm]').forEach(y => y.classList.toggle('on', y === b)); });
  fsSeleciona($('#fxm-v'));
  return f;
}
function fxExcel() {
  const L = fxLinhas(); if (!L.length) { aviso('Nada para exportar.'); return; }
  const linhas = L.map(x => [x.dia, x.h, FX_UM[x.tipo], x.ev, x.item, x.cli, x.desc, x.u ? nomeUni(x.u) : '', x.forma ? fxForma(x.forma) : '', x.ent || '', x.sai || '', x.conf ? 'sim' : 'não', x.conf_por, FX_ORIGEM[x.origem] || '']);
  const soma = i => Math.round(linhas.reduce((t, l) => t + (+l[i] || 0), 0) * 100) / 100;
  const ev = FX.d.eventos.map(e => [e.t === 'ext' ? 'Evento externo' : 'Evento proprietário', e.nome, e.ent, e.sai, e.extras, e.res]);
  gBaixa(gXlsx([{ nome: 'Fluxo de caixa', cols: [['Dia', 12, 'data'], ['Hora', 7, 'txt'], ['Tipo', 18, 'txt'], ['Evento', 22, 'txt'], ['O quê', 34, 'txt'], ['Cliente', 22, 'txt'], ['Obs', 22, 'txt'], ['Unidade', 16, 'txt'], ['Forma', 14, 'txt'], ['Entrou', 13, 'brl'], ['Saiu', 13, 'brl'], ['Conferido no banco', 10, 'txt'], ['Conferido por', 16, 'txt'], ['De onde', 16, 'txt']], linhas,
      total: ['Total', '', '', '', '', '', '', '', '', soma(9), soma(10), '', '', ''] },
    { nome: 'Eventos', cols: [['Tipo', 20, 'txt'], ['Evento', 30, 'txt'], ['Entrou', 13, 'brl'], ['Saiu', 13, 'brl'], ['Extras', 13, 'brl'], ['Resultado', 13, 'brl']], linhas: ev }]), `play-space-fluxo-de-caixa-${FX.mes}.xlsx`);
  aviso('Planilha baixada ✓');
}

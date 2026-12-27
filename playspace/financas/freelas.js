/* Play Space Finanças 2.6 (Play Space 1.65): os Freelancers (logo abaixo das Festas).
   Pedido do dono: o nome, os dias que trabalhou, o valor combinado, se foi pago (e quanto), se o vale-transporte foi pago e o pagamento
   total; às vezes o freelancer trabalha o mês inteiro. Cada freelancer num cartão com os dias do mês; lançar os dias é tocar no calendário;
   "Pagar o que falta" paga o mês de uma vez. Digita como numa planilha (o valor fica salvo ao sair do campo). E o PDF bonito do mês.
   Também aqui: pdfBaixar (o download dos PDFs bonitos, usado pelo caixa e pelas festas).
   Play Space 4.98 (a reunião da Renata, do financeiro, com o Zé, do sistema): os Freelancers viram as EXTRAS. O cadastro aceita a
   funcionária da Play (da lista da equipe) e a pessoa de fora; cada dia diz onde ela trabalhou (na loja ou num evento externo ou
   proprietário). O antigo "Fluxo de caixa" daqui vira ADIANTAMENTOS: o dinheiro entregue a uma pessoa (R$ 480 para cada loja, dá para
   mudar); depois, "Discriminar" diz quais extras foram pagas com aquele valor, e o que sobrou volta por Pix. */
'use strict';
const FZ = { mes: '', u: 'todas', busca: '', d: null, n: 0, vista: 'freelas' };   /* vista (2.9): 'freelas' ou 'fluxo' (o fluxo de caixa) */
try { const g = JSON.parse(localStorage.getItem('psfin-freelas') || 'null'); if (g && /^\d{4}-\d{2}$/.test(g.mes || '')) FZ.mes = g.mes; if (g && g.u) FZ.u = g.u; if (g && g.vista === 'fluxo') FZ.vista = 'fluxo'; } catch (e) { /* sem o guardado */ }
if (!FZ.mes) { const h = new Date(); FZ.mes = `${h.getFullYear()}-${String(h.getMonth() + 1).padStart(2, '0')}`; }
const fzGuarda = () => { try { localStorage.setItem('psfin-freelas', JSON.stringify({ mes: FZ.mes, u: FZ.u, vista: FZ.vista })); } catch (e) { /* sem espaço */ } };
const FZ_SEM = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];
const fzIniciais = n => String(n || '?').trim().split(/\s+/).filter(Boolean).slice(0, 2).map(p => p[0]).join('').toUpperCase();
const fzHoje = () => { const h = new Date(); return `${h.getFullYear()}-${String(h.getMonth() + 1).padStart(2, '0')}-${String(h.getDate()).padStart(2, '0')}`; };

/* o download de um PDF bonito (o caixa, as festas, os freelancers) */
async function pdfBaixar(b, dados, nome) {
  const rot = b ? b.innerHTML : ''; if (b) { b.disabled = true; b.innerHTML = 'Gerando o PDF…'; }
  try { let r; try { r = await fetch('api.php', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-Fin': '1' }, body: JSON.stringify(dados) }); } catch (e) { throw new Error('Sem conexão com o servidor. Confira a internet e tente de novo.'); }
    if (!r.ok || !/pdf/.test(r.headers.get('Content-Type') || '')) { let j = {}; try { j = await r.json(); } catch (e) { /* sem JSON */ } throw new Error(j.erro || 'Não deu para gerar o PDF.'); }
    gBaixa(await r.blob(), nome); aviso('PDF baixado ✓'); }
  catch (e) { aviso(e.message); } finally { if (b) { b.disabled = false; b.innerHTML = rot; } }
}
const PDF_IC = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/></svg>';

/* os freelancers que aparecem: os que trabalharam no mês (na unidade escolhida) e, embaixo, os outros ativos (para lançar); com a busca */
function fzLinhas() {
  const D = FZ.d; if (!D) return { com: [], sem: [] }; const b = fsNorm(FZ.busca).trim();
  const L = D.freelas.filter(f => !b || fsNorm(f.nome + ' ' + f.funcao).includes(b));
  return { com: L.filter(f => f.dias.length), sem: L.filter(f => !f.dias.length && f.ativo) };
}
function freelasDesenhar() {
  const t = $('#tela'); if (!t) return;
  const unis = UNIS.filter(x => x.ativo).map(x => x.id);
  t.innerHTML = `<div class="fz-tela"><div class="topo"><div><h1>Extras</h1><div class="sub">Quem trabalhou de extra (funcionária ou de fora), os dias, o combinado, o VT, o que já foi pago e os adiantamentos</div></div>
      <div class="lista-acoes"><button class="btn btn-ghost" id="fz-pdf">${PDF_IC} PDF do mês</button>${FZ.vista === 'fluxo' ? '<button class="btn btn-brand" id="ff-novo">+ Adiantamento</button>' : '<button class="btn btn-ghost" id="fz-excel">Exportar Excel</button><button class="btn btn-ghost" id="fz-novo">+ Extra</button><button class="btn btn-brand" id="fz-lancar">Lançar dias</button>'}</div></div>
    <div class="chips fz-vistas" role="tablist" aria-label="Extras"><button class="chip ${FZ.vista !== 'fluxo' ? 'on' : ''}" role="tab" aria-selected="${FZ.vista !== 'fluxo'}" data-fzvista="freelas">Extras</button><button class="chip ${FZ.vista === 'fluxo' ? 'on' : ''}" role="tab" aria-selected="${FZ.vista === 'fluxo'}" data-fzvista="fluxo">Adiantamentos${FZ.d && FZ.d.fluxoTot && FZ.d.fluxoTot.abertos ? ` <b class="ff-n">${FZ.d.fluxoTot.abertos}</b>` : ''}</button></div>
    <div class="filtros"><div class="chips"><button class="chip" data-fzmes="-1" aria-label="Mês anterior">‹</button><b class="g-mes">${esc(fsMesNome(FZ.mes))}</b><button class="chip" data-fzmes="1" aria-label="Mês seguinte">›</button>
      ${unis.length > 1 ? `<button class="chip ${FZ.u === 'todas' ? 'on' : ''}" data-fzu="todas">Todas as unidades</button>${unis.map(u => `<button class="chip ${String(FZ.u) === String(u) ? 'on' : ''}" data-fzu="${u}"><i style="background:${corUni(u)}"></i>${esc(nomeUni(u))}</button>`).join('')}` : ''}
      <input class="chip g-busca" id="fz-busca" type="search" placeholder="Buscar extra…" value="${esc(FZ.busca)}" aria-label="Buscar extra"></div></div>
    <div id="fz-corpo">${FZ.d && FZ.d.mes === FZ.mes ? fzCorpo() : '<div class="vazio">Carregando as extras…</div>'}</div></div>`;
  $$('[data-fzmes]').forEach(b => b.onclick = () => { const [a, m] = FZ.mes.split('-').map(Number), d = new Date(a, m - 1 + +b.dataset.fzmes, 1); FZ.mes = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`; fzGuarda(); freelasDesenhar(); });
  $$('[data-fzu]').forEach(b => b.onclick = () => { FZ.u = b.dataset.fzu === 'todas' ? 'todas' : +b.dataset.fzu; fzGuarda(); FZ.d = null; freelasDesenhar(); });
  const bu = $('#fz-busca'); bu.oninput = () => { FZ.busca = bu.value; fzRedesenha(); };
  const on = (id, fn) => { const b = $(id); if (b) b.onclick = fn; };
  on('#fz-novo', () => fzFreelaFolha(null)); on('#fz-lancar', () => fzLancarFolha(null)); on('#fz-excel', fzExcel); on('#ff-novo', () => ffFolha(null));
  $('#fz-pdf').onclick = e => pdfBaixar(e.currentTarget, { acao: 'fz_pdf', mes: FZ.mes, u: FZ.u }, `play-space-extras-${FZ.mes}.pdf`);
  if (FZ.d && FZ.d.mes === FZ.mes) fzLigar(); else fzCarregar();
}
function fzRedesenha() { const c = $('#fz-corpo'); if (c && FZ.d) { c.innerHTML = fzCorpo(); fzLigar(); } }
async function fzCarregar() {
  const n = ++FZ.n, mes = FZ.mes, c = $('#fz-corpo'); if (c) c.classList.add('carregando');
  try { const r = await api('fz_listar', { mes, u: FZ.u }); if (n !== FZ.n || ABA !== 'freelas') return; FZ.d = r; }
  catch (e) { if (n === FZ.n) { aviso(e.message); const c2 = $('#fz-corpo'); if (c2) { c2.classList.remove('carregando'); c2.innerHTML = `<div class="vazio">${esc(e.message)}</div>`; } } return; }
  if (FZ.mes === mes) freelasDesenhar();
}
function fzKpis() {
  const T = FZ.d.total;
  return `${kpi('Total do mês', brl(T.devido), T.dias ? `${int(T.dias)} ${T.dias === 1 ? 'dia' : 'dias'} · diárias ${brl(T.combinado)} + VT ${brl(T.vt)}` : 'nenhum dia lançado')}
    ${kpi('Pago', brl(T.totalPago), T.dias ? `${int(T.diasPagos)} de ${int(T.dias)} diárias · ${int(T.vtPagos)} de ${int(T.comVt)} VT` : '', 'lucro')}
    ${kpi('Falta pagar', brl(T.falta), T.falta > 0.004 ? 'diárias e VT em aberto' : 'nada em aberto', T.falta > 0.004 ? 'alerta' : '')}
    ${kpi('Extras', int(T.freelas), T.freelas ? 'trabalharam no mês' : 'ninguém lançado ainda')}`;
}
function fzRegra() { const V = FZ.d.valores || { semana: 90, fds: 120 }; return `<div class="fz-regra"><span>Diária da extra: <b>semana ${brl(V.semana)}</b> · <b>fim de semana ${brl(V.fds)}</b></span><button class="link" id="fz-valores">Mudar</button></div>`; }
function fzValoresFolha() {
  const V = FZ.d.valores || { semana: 90, fds: 120 };
  folha('Diária da extra', `<div class="fz-form"><p class="dica">A diária que vem preenchida quando você lança os dias: de segunda a sexta, a de semana; sábado e domingo, a de fim de semana. Os dias já lançados não mudam. A extra com diária fixa no cadastro continua com a dela.</p>
    <div class="fz-2"><label class="fz-c"><span class="lbl">Semana · seg a sex (R$)</span><input class="inp" id="fzv-s" inputmode="decimal" autocomplete="off" value="${esc(cxFmt(V.semana))}"></label><label class="fz-c"><span class="lbl">Fim de semana · sáb e dom (R$)</span><input class="inp" id="fzv-f" inputmode="decimal" autocomplete="off" value="${esc(cxFmt(V.fds))}"></label></div></div>`, 'Salvar', async () => {
    const s = cxNum($('#fzv-s').value), f = cxNum($('#fzv-f').value); if (Number.isNaN(s) || !(s > 0) || Number.isNaN(f) || !(f > 0)) throw new Error('Escreva as duas diárias (ex.: 90,00 e 120,00).');
    FZ.d = await api('fz_valores_salvar', { semana: s, fds: f, mes: FZ.mes, u_filtro: FZ.u }); fzRedesenha(); aviso('Diárias salvas ✓');
  });
}
function fzCorpo() {
  if (FZ.vista === 'fluxo') return ffCorpo();   /* 2.9: o fluxo de caixa */
  const { com, sem } = fzLinhas();
  const vazio = !com.length ? `<div class="cartao"><div class="vazio">${FZ.d.freelas.length ? `Nenhum dia de extra em ${esc(fsMesNome(FZ.mes).toLowerCase())}${FZ.busca ? ' com essa busca' : ''}. Toque em <b>Lançar dias</b>.` : 'Nenhuma extra cadastrada. Toque em <b>+ Extra</b> (funcionária da Play ou pessoa de fora) e depois em <b>Lançar dias</b>.'}</div></div>` : '';
  return `${ffAviso()}${fzRegra()}<div class="grade fs-kpis" id="fz-kpis">${fzKpis()}</div>${vazio}${com.map(fzCartao).join('')}
    ${sem.length ? `<section class="cartao fz-sem"><h3>Sem dias em ${esc(fsMesNome(FZ.mes).toLowerCase())}</h3><div class="fz-sem-l">${sem.map(f => `<span class="fz-sem-i"><b>${esc(f.nome)}</b>${f.tipo === 'funcionaria' ? '<em class="fz-tipo">funcionária</em>' : ''}${f.funcao ? `<small>${esc(f.funcao)}</small>` : ''}<button class="link" data-fzlanca="${f.id}">Lançar dias</button><button class="link" data-fzedit="${f.id}">Editar</button></span>`).join('')}</div></section>` : ''}
    <p class="fs-expl"><b>Total pago</b> = a diária paga + o VT pago. <b>Falta</b> = o que ainda não foi pago (a diária e o VT). Escreva o valor pago se foi diferente do combinado; o valor fica salvo ao sair do campo. <b>Pago com</b> diz se o pagamento saiu de um adiantamento (o da loja nesses dias, sozinho) ou foi pago direto.</p>`;
}
function fzResumo(f) {
  const t = f.tot;
  return `<span class="fz-n"><small>Dias</small><b>${int(t.dias)}</b></span><span class="fz-n"><small>Total</small><b>${brl(t.devido)}</b></span><span class="fz-n ok"><small>Pago</small><b>${brl(t.totalPago)}</b></span>
    ${t.falta > 0.004 ? `<span class="fz-n falta"><small>Falta pagar</small><b>${brl(t.falta)}</b></span>` : '<span class="fz-n ok tudo"><small>Situação</small><b>Tudo pago ✓</b></span>'}`;
}
/* 4.98: o evento de um dia ('ext:NOME', 'prop:NOME' ou '') escrito para gente */
const fzEvTxt = e => { const [t, n] = String(e || '').split(/:(.*)/s); return t === 'ext' ? `Evento externo · ${n}` : t === 'prop' ? `Evento proprietário · ${n}` : ''; };
const fzEvCls = e => String(e || '').startsWith('ext:') ? 'ext' : String(e || '').startsWith('prop:') ? 'prop' : 'loja';
/* 4.98: de onde saiu o pagamento do dia: '' (sozinho: o adiantamento da loja nesses dias), 'direto' ou 'f:<id>' */
function fzPagoComOpcoes(d) {
  const F = (FZ.d && FZ.d.fluxos) || [];
  const auto = d.pago_com === '' && d.adiant ? `Adiantamento de ${d.adiant.quem} (sozinho, pela data)` : 'Sozinho: pela data e loja';
  return `<option value="" ${d.pago_com === '' ? 'selected' : ''}>${esc(auto)}</option><option value="direto" ${d.pago_com === 'direto' ? 'selected' : ''}>Pago direto (sem adiantamento)</option>`
    + F.map(x => `<option value="f:${x.id}" ${d.pago_com === 'f:' + x.id ? 'selected' : ''}>Adiantamento de ${esc(x.gerente)} · ${esc(x.u ? nomeUni(x.u) : 'todas')} · ${esc(ffDias(x))}</option>`).join('');
}
function fzCartao(f) {
  const info = [f.tipo === 'funcionaria' ? 'funcionária da Play' : 'de fora', f.funcao, f.tel, f.pix ? 'Pix ' + f.pix : ''].filter(Boolean).map(esc).join(' · ');
  const unis = UNIS.filter(x => x.ativo || f.dias.some(d => +d.u === x.id));
  const linha = d => { const x = new Date(d.dia + 'T12:00:00');
    return `<tr data-fzd="${d.id}" class="${d.falta > 0.004 ? 'fz-aberto' : ''}">
      <td class="fz-dia"><b>${FZ_SEM[x.getDay()]} ${dataBR(d.dia).slice(0, 5)}</b></td>
      <td>${unis.length > 1 ? `<select class="fz-uni" data-fzc="u" aria-label="Unidade · ${dataBR(d.dia)}"><option value="">—</option>${unis.map(u => `<option value="${u.id}" ${+d.u === u.id ? 'selected' : ''}>${esc(u.nome)}</option>`).join('')}</select>` : esc(nomeUni(d.u || 0))}
        <button type="button" class="fz-ev ${fzEvCls(d.evento)}" data-fzev title="Onde trabalhou: toque para mudar">${d.evento ? esc(fzEvTxt(d.evento)) : 'Na loja'}</button></td>
      <td class="v"><input class="fz-in num" data-fzc="combinado" inputmode="decimal" autocomplete="off" value="${esc(cxFmt(d.combinado))}" aria-label="Combinado · ${dataBR(d.dia)}"></td>
      <td class="v"><input class="fz-in num" data-fzc="vt" inputmode="decimal" autocomplete="off" placeholder="—" value="${d.vt ? esc(cxFmt(d.vt)) : ''}" aria-label="Vale-transporte · ${dataBR(d.dia)}"></td>
      <td class="fz-pg"><button class="fz-tg ${d.pago ? 'sim' : ''}" data-fztg="pago" aria-pressed="${d.pago}" title="${d.pago ? 'Pago em ' + dataBR(d.pago_em) + '. Toque para desmarcar' : 'Toque quando pagar a diária'}">${d.pago ? '✓ Paga' : 'Não paga'}</button>
        <input class="fz-in num fz-pv" data-fzc="pago_valor" inputmode="decimal" autocomplete="off" placeholder="valor pago" value="${d.pago ? esc(cxFmt(d.pago_valor)) : ''}" aria-label="Valor pago · ${dataBR(d.dia)}">${d.pago && Math.abs(d.dif) > 0.004 ? `<small class="fz-dif">${d.dif < 0 ? brl(-d.dif) + ' a menos' : brl(d.dif) + ' a mais'}</small>` : ''}
        ${d.pago || d.vt_pago ? `<label class="fz-pcom"><small>Pago com</small><select data-fzc="pago_com" aria-label="Pago com · ${dataBR(d.dia)}">${fzPagoComOpcoes(d)}</select></label>` : ''}</td>
      <td class="fz-pg">${d.vt > 0.004 ? `<button class="fz-tg ${d.vt_pago ? 'sim' : ''}" data-fztg="vt_pago" aria-pressed="${d.vt_pago}" title="${d.vt_pago ? 'VT pago em ' + dataBR(d.vt_pago_em) : 'Toque quando pagar o VT'}">${d.vt_pago ? '✓ Pago' : 'Não pago'}</button>` : '<span class="sub">—</span>'}</td>
      <td class="v"><b data-fzt="pago">${brl(d.totalPago)}</b></td>
      <td class="v fz-falta"><b data-fzt="falta">${d.falta > 0.004 ? brl(d.falta) : '—'}</b></td>
      <td class="fz-x"><button class="link" data-fztira aria-label="Tirar o dia ${dataBR(d.dia)}" title="Tirar este dia (lançado por engano)">×</button></td></tr>`; };
  const t = f.tot;
  return `<section class="cartao fz-cartao" data-fzf="${f.id}">
    <div class="fz-cab"><span class="fz-av">${esc(fzIniciais(f.nome))}</span><div class="fz-quem"><b>${esc(f.nome)}</b>${f.tipo === 'funcionaria' ? '<em class="fz-tipo">funcionária</em>' : ''}${info ? `<small>${info}</small>` : ''}${f.diaria != null ? `<small>Combinado: ${brl(f.diaria)} a diária${f.vt ? ' + ' + brl(f.vt) + ' de VT' : ''}</small>` : ''}</div>
      <div class="fz-res" data-fzres>${fzResumo(f)}</div></div>
    <div class="fz-acoes"><button class="btn btn-ghost" data-fzlanca="${f.id}">+ Lançar dias</button>${t.falta > 0.004 ? `<button class="btn btn-brand" data-fzpaga="${f.id}">Pagar o que falta · ${brl(t.falta)}</button>` : ''}<button class="link" data-fzedit="${f.id}">Editar</button></div>
    <div class="rolar"><table class="fz-tab"><thead><tr><th>Dia</th><th>Onde</th><th class="v">Combinado</th><th class="v">VT</th><th>Diária paga</th><th>VT pago</th><th class="v">Total pago</th><th class="v">Falta</th><th></th></tr></thead>
      <tbody>${f.dias.map(linha).join('')}</tbody>
      <tfoot><tr data-fztot><td>Total · ${int(t.dias)} ${t.dias === 1 ? 'dia' : 'dias'}</td><td></td><td class="v">${brl(t.combinado)}</td><td class="v">${brl(t.vt)}</td><td>${int(t.diasPagos)} de ${int(t.dias)} pagas</td><td>${t.comVt ? `${int(t.vtPagos)} de ${int(t.comVt)}` : ''}</td><td class="v">${brl(t.totalPago)}</td><td class="v fz-falta">${t.falta > 0.004 ? brl(t.falta) : '—'}</td><td></td></tr></tfoot></table></div></section>`;
}
function fzLigar() {
  $$('[data-fzvista]').forEach(b => b.onclick = () => { FZ.vista = b.dataset.fzvista === 'fluxo' ? 'fluxo' : 'freelas'; fzGuarda(); freelasDesenhar(); window.scrollTo(0, 0); });
  ffLigar(); { const b = $('#fz-valores'); if (b) b.onclick = fzValoresFolha; }   /* 3.0 */
  $$('[data-fzlanca]').forEach(b => b.onclick = () => fzLancarFolha(+b.dataset.fzlanca));
  $$('[data-fzedit]').forEach(b => b.onclick = () => fzFreelaFolha(FZ.d.freelas.find(f => f.id === +b.dataset.fzedit)));
  $$('[data-fzpaga]').forEach(b => b.onclick = () => fzPagarFolha(FZ.d.freelas.find(f => f.id === +b.dataset.fzpaga)));
  $$('tr[data-fzd]').forEach(tr => {
    $$('input[data-fzc]', tr).forEach(inp => {
      fsSeleciona(inp);
      inp.addEventListener('input', () => inp.classList.toggle('cx-ruim', Number.isNaN(cxNum(inp.value))));
      inp.addEventListener('change', () => fzGuardar(tr, inp));
      inp.addEventListener('keydown', e => {   /* como numa planilha: Enter (ou ↓) desce, Shift+Enter (ou ↑) sobe, na mesma coluna e no mesmo cartão */
        const desce = (e.key === 'Enter' && !e.shiftKey) || e.key === 'ArrowDown', sobe = (e.key === 'Enter' && e.shiftKey) || e.key === 'ArrowUp';
        if (!desce && !sobe) return; e.preventDefault();
        const linhas = $$('tr[data-fzd]', tr.closest('tbody')), i = linhas.indexOf(tr), alvo = linhas[i + (desce ? 1 : -1)];
        const prox = alvo && $(`input[data-fzc="${inp.dataset.fzc}"]`, alvo); if (prox) prox.focus(); else inp.blur();
      });
    });
    $$('select[data-fzc]', tr).forEach(su => su.onchange = () => fzGuardar(tr, su));   /* 4.98: a unidade e o "pago com" */
    const ev = $('[data-fzev]', tr); if (ev) ev.onclick = () => fzEventoFolha(+tr.dataset.fzd);
    $$('[data-fztg]', tr).forEach(b => b.onclick = () => fzGuardar(tr, b));
    const x = $('[data-fztira]', tr); if (x) x.onclick = () => fzTirar(+tr.dataset.fzd);
  });
}
async function fzGuardar(tr, el) {
  const id = +tr.dataset.fzd, campo = el.dataset.fzc || el.dataset.fztg; let valor;
  if (el.dataset.fztg) valor = el.getAttribute('aria-pressed') === 'true' ? 0 : 1;
  else if (el.tagName === 'SELECT') valor = el.value;
  else { const n = cxNum(el.value); if (Number.isNaN(n)) { aviso('Digite o valor em reais, ex.: 150,00'); return; } valor = n; }
  tr.classList.add('fs-salvando');
  const foco = document.activeElement && document.activeElement.closest('tr[data-fzd]') ? { id: document.activeElement.closest('tr[data-fzd]').dataset.fzd, c: document.activeElement.dataset.fzc } : null;
  try { FZ.d = await api('fz_dia_salvar', { id, campo, valor, u_filtro: FZ.u }); fzRedesenha();
    const n = $(`tr[data-fzd="${id}"]`); if (n) { n.classList.add('fs-salvo'); setTimeout(() => n.classList.remove('fs-salvo'), 900); }
    if (foco && foco.c) { const a = $(`tr[data-fzd="${foco.id}"] [data-fzc="${foco.c}"]`); if (a) a.focus(); } }
  catch (e) { tr.classList.remove('fs-salvando'); aviso(e.message); fzRedesenha(); }
}
function fzTirar(id) {
  let f = null, d = null; for (const x of FZ.d.freelas) { const y = x.dias.find(z => z.id === id); if (y) { f = x; d = y; } } if (!d) return;
  folha('Tirar este dia?', `<p class="dica">O dia <b>${dataBR(d.dia)}</b> de <b>${esc(f.nome)}</b> sai da conta (${brl(d.devido)}). Fica guardado que você tirou. Use só para o dia lançado por engano.</p>`, 'Tirar o dia', async () => {
    FZ.d = await api('fz_dia_tirar', { id, u_filtro: FZ.u }); fzRedesenha(); aviso('Dia tirado ✓'); });
}
/* 4.98: onde a extra trabalhou: na loja, num evento externo ou num evento proprietário (com o nome) */
function fzOndeHtml(ev, pre) {
  const [t, n] = String(ev || '').split(/:(.*)/s), tt = t === 'ext' || t === 'prop' ? t : '';
  const nomes = ((FZ.d && FZ.d.eventos) || []);
  return `<div class="fz-c"><span class="lbl">Onde trabalhou</span><div class="chips fz-onde" role="radiogroup">${[['', 'Na loja'], ['ext', 'Evento externo'], ['prop', 'Evento proprietário']].map(([k, r]) => `<button type="button" class="chip ${tt === k ? 'on' : ''}" role="radio" aria-checked="${tt === k}" data-${pre}t="${k}">${r}</button>`).join('')}</div>
    <input class="inp" id="${pre}-evn" autocomplete="off" maxlength="60" list="${pre}-evl" placeholder="Nome do evento (ex.: aniversário no clube)" value="${esc(tt ? n || '' : '')}" ${tt ? '' : 'hidden'}>
    <datalist id="${pre}-evl">${nomes.map(x => { const [a, b] = x.split(/:(.*)/s); return `<option value="${esc(b || '')}" data-t="${a}"></option>`; }).join('')}</datalist></div>`;
}
function fzOndeLiga(pre) {
  const on0 = $(`[data-${pre}t].on`); let t = on0 ? on0.dataset[pre + 't'] : '';
  $$(`[data-${pre}t]`).forEach(b => b.onclick = () => { t = b.dataset[pre + 't']; $$(`[data-${pre}t]`).forEach(x => { x.classList.toggle('on', x === b); x.setAttribute('aria-checked', x === b); }); const i = $(`#${pre}-evn`); i.hidden = !t; if (t) i.focus(); });
  return () => { if (!t) return ''; const n = $(`#${pre}-evn`).value.trim(); if (!n) throw new Error(t === 'ext' ? 'Escreva o nome do evento externo.' : 'Escreva o nome do evento proprietário.'); return { t, nome: n }; };
}
function fzEventoFolha(id) {
  let f = null, d = null; for (const x of FZ.d.freelas) { const y = x.dias.find(z => z.id === id); if (y) { f = x; d = y; } } if (!d) return;
  folha('Onde trabalhou', `<div class="fz-form"><p class="dica"><b>${esc(f.nome)}</b> · ${dataBR(d.dia)}</p>${fzOndeHtml(d.evento, 'fze')}
    <p class="dica">O que for pago à extra de um evento aparece como saída desse evento no <b>Fluxo de caixa</b>.</p></div>`, 'Salvar', async () => {
    const e = pega(); FZ.d = await api('fz_dia_salvar', { id, campo: 'evento', valor: e ? `${e.t}:${e.nome}` : '', u_filtro: FZ.u }); fzRedesenha(); aviso('Salvo ✓'); });
  const pega = fzOndeLiga('fze');
}
/* o cadastro (novo ou editar) */
function fzFreelaFolha(f) {
  const v = f || { nome: '', tel: '', pix: '', funcao: '', diaria: null, vt: null, obs: '', ativo: true, tipo: 'fora', usuario_id: null };
  const eq = (FZ.d && FZ.d.equipe) || []; let tipo = v.tipo === 'funcionaria' ? 'funcionaria' : 'fora';
  folha(f ? 'Editar a extra' : 'Nova extra', `<div class="fz-form">
      <div class="fz-c"><span class="lbl">Quem é</span><div class="chips fz-onde" role="radiogroup"><button type="button" class="chip ${tipo === 'fora' ? 'on' : ''}" role="radio" aria-checked="${tipo === 'fora'}" data-fzft="fora">Pessoa de fora</button><button type="button" class="chip ${tipo === 'funcionaria' ? 'on' : ''}" role="radio" aria-checked="${tipo === 'funcionaria'}" data-fzft="funcionaria">Funcionária da Play</button></div></div>
      <label class="fz-c" id="fzf-eq-c" ${tipo === 'funcionaria' ? '' : 'hidden'}><span class="lbl">Funcionária (da equipe da Play)</span><select class="inp" id="fzf-eq"><option value="">Escolha…</option>${eq.map(u => `<option value="${u.id}" ${+v.usuario_id === u.id ? 'selected' : ''}>${esc(u.nome)}</option>`).join('')}</select></label>
      <label class="fz-c"><span class="lbl">Nome</span><input class="inp" id="fzf-nome" autocomplete="off" maxlength="80" value="${esc(v.nome)}" placeholder="Nome completo"></label>
      <div class="fz-2"><label class="fz-c"><span class="lbl">Telefone</span><input class="inp" id="fzf-tel" inputmode="tel" autocomplete="off" maxlength="40" value="${esc(v.tel)}" placeholder="(11) 9 ..."></label>
        <label class="fz-c"><span class="lbl">Função</span><input class="inp" id="fzf-funcao" autocomplete="off" maxlength="60" value="${esc(v.funcao)}" placeholder="ex.: recreadora, garçom"></label></div>
      <label class="fz-c"><span class="lbl">Chave Pix</span><input class="inp" id="fzf-pix" autocomplete="off" maxlength="120" value="${esc(v.pix)}" placeholder="para pagar"></label>
      <div class="fz-2"><label class="fz-c"><span class="lbl">Diária fixa (R$) · opcional</span><input class="inp" id="fzf-diaria" inputmode="decimal" autocomplete="off" value="${v.diaria != null ? esc(cxFmt(v.diaria)) : ''}" placeholder="vazio: semana ${esc(cxFmt(((FZ.d && FZ.d.valores) || { semana: 90 }).semana))} · fds ${esc(cxFmt(((FZ.d && FZ.d.valores) || { fds: 120 }).fds))}"></label>
        <label class="fz-c"><span class="lbl">Vale-transporte por dia (R$)</span><input class="inp" id="fzf-vt" inputmode="decimal" autocomplete="off" value="${v.vt != null ? esc(cxFmt(v.vt)) : ''}" placeholder="ex.: 20,00"></label></div>
      <label class="fz-c"><span class="lbl">Observação</span><input class="inp" id="fzf-obs" autocomplete="off" maxlength="300" value="${esc(v.obs)}" placeholder="opcional"></label>
      ${f ? `<label class="fz-chk"><input type="checkbox" id="fzf-ativo" ${v.ativo ? 'checked' : ''}> Ativa (aparece para lançar os dias)</label>` : ''}
      <p class="dica">Sem diária fixa, a extra usa a regra: <b>semana ${brl(((FZ.d && FZ.d.valores) || { semana: 90 }).semana)}</b> e <b>fim de semana ${brl(((FZ.d && FZ.d.valores) || { fds: 120 }).fds)}</b>. A diária e o VT vêm preenchidos quando você lança os dias (e dá para mudar em cada dia).</p></div>`, f ? 'Salvar' : 'Cadastrar', async () => {
    const num = id => { const n = cxNum($(id).value); if (Number.isNaN(n)) throw new Error('Confira o valor em reais (ex.: 150,00).'); return n; };
    if (tipo === 'funcionaria' && !$('#fzf-eq').value) throw new Error('Escolha a funcionária na lista da equipe.');
    const r = await api('fz_freela_salvar', { id: f ? f.id : 0, tipo, usuario_id: tipo === 'funcionaria' ? +$('#fzf-eq').value : null, nome: $('#fzf-nome').value, tel: $('#fzf-tel').value, funcao: $('#fzf-funcao').value, pix: $('#fzf-pix').value, diaria: num('#fzf-diaria'), vt: num('#fzf-vt'), obs: $('#fzf-obs').value, ...(f ? { ativo: $('#fzf-ativo').checked } : {}), mes: FZ.mes, u: FZ.u });
    FZ.d = r; fzRedesenha(); aviso(f ? 'Extra salva ✓' : 'Extra cadastrada ✓');
    if (!f) setTimeout(() => fzLancarFolha(r.id), 250);
  });
  /* 4.98: funcionária ou de fora; a funcionária escolhida preenche o nome */
  $$('[data-fzft]').forEach(b => b.onclick = () => { tipo = b.dataset.fzft; $$('[data-fzft]').forEach(x => { x.classList.toggle('on', x === b); x.setAttribute('aria-checked', x === b); }); $('#fzf-eq-c').hidden = tipo !== 'funcionaria'; });
  $('#fzf-eq').onchange = e => { const u = eq.find(x => x.id === +e.target.value); const n = $('#fzf-nome'); if (u && (!n.value.trim() || eq.some(x => x.nome === n.value.trim().toUpperCase()))) n.value = u.nome; };
}
/* lançar os dias: o freelancer, o calendário do mês (tocar nos dias), a unidade, o combinado e o VT */
function fzLancarFolha(fid) {
  const ativos = FZ.d ? FZ.d.freelas.filter(f => f.ativo) : []; if (!ativos.length) { aviso('Cadastre a extra primeiro (+ Extra).'); fzFreelaFolha(null); return; }
  const sel = new Set(); let f = ativos.find(x => x.id === fid) || (ativos.length === 1 ? ativos[0] : null);
  const [a, m] = FZ.mes.split('-').map(Number), ult = new Date(a, m, 0).getDate(), pri = new Date(a, m - 1, 1).getDay();
  const ja = () => new Set(f ? f.dias.map(d => d.dia) : []);
  const unis = UNIS.filter(x => x.ativo);
  const cal = () => { const J = ja(); let h = FZ_SEM.map(s => `<span class="fz-cs">${s}</span>`).join('') + '<span></span>'.repeat(pri);
    for (let d = 1; d <= ult; d++) { const iso = `${FZ.mes}-${String(d).padStart(2, '0')}`, dow = new Date(a, m - 1, d).getDay();
      h += `<button type="button" class="fz-cd ${sel.has(iso) ? 'on' : ''} ${J.has(iso) ? 'ja' : ''} ${dow % 6 === 0 ? 'fds' : ''}" data-fzcd="${iso}" ${J.has(iso) ? 'disabled title="Já lançado"' : ''} aria-pressed="${sel.has(iso)}">${d}</button>`; }
    return h; };
  const V = (FZ.d && FZ.d.valores) || { semana: 90, fds: 120 }, fdsDe = iso => { const w = new Date(iso + 'T12:00:00').getDay(); return w === 0 || w === 6; };
  const diaria = (fx, k) => fx && fx.diaria != null ? fx.diaria : V[k];   /* 3.0: a diária fixa da extra, ou a de semana / fim de semana */
  const conta = () => { const cs = cxNum($('#fzl-comb').value), cf = cxNum($('#fzl-fds').value), v = cxNum($('#fzl-vt').value) || 0, n = sel.size, nf = [...sel].filter(fdsDe).length, c = (n - nf) * cs + nf * cf;
    return n && !Number.isNaN(cs) && !Number.isNaN(cf) ? `<b>${n} ${n === 1 ? 'dia' : 'dias'}</b>${nf ? ` (${nf} de fim de semana)` : ''} · ${brl(c)} de diárias${v ? ' + ' + brl(n * v) + ' de VT' : ''} = <b>${brl(c + n * v)}</b>` : n ? `<b>${n} ${n === 1 ? 'dia' : 'dias'}</b>` : 'Toque nos dias que ela trabalhou.'; };
  folha('Lançar os dias trabalhados', `<div class="fz-form">
      <label class="fz-c"><span class="lbl">Extra</span><select class="inp" id="fzl-f">${f ? '' : '<option value="">Escolha…</option>'}${ativos.map(x => `<option value="${x.id}" ${f && f.id === x.id ? 'selected' : ''}>${esc(x.nome)}</option>`).join('')}</select></label>
      <div class="fz-cal-c"><div class="fz-cal-t"><b>${esc(fsMesNome(FZ.mes))}</b><span class="fz-atalhos"><button type="button" class="link" data-fzat="uteis">Seg a sex</button><button type="button" class="link" data-fzat="fds">Sáb e dom</button><button type="button" class="link" data-fzat="todos">Todos</button><button type="button" class="link" data-fzat="limpa">Limpar</button></span></div>
        <div class="fz-cal" id="fzl-cal">${cal()}</div></div>
      ${unis.length > 1 ? `<label class="fz-c"><span class="lbl">Unidade</span><select class="inp" id="fzl-u">${unis.map(u => `<option value="${u.id}" ${String(FZ.u) === String(u.id) ? 'selected' : ''}>${esc(u.nome)}</option>`).join('')}</select></label>` : ''}
      ${fzOndeHtml('', 'fzl')}
      <div class="fz-2"><label class="fz-c"><span class="lbl">Diária de semana · seg a sex (R$)</span><input class="inp" id="fzl-comb" inputmode="decimal" autocomplete="off" value="${esc(cxFmt(diaria(f, 'semana')))}" placeholder="ex.: 90,00"></label>
        <label class="fz-c"><span class="lbl">Diária de fim de semana · sáb e dom (R$)</span><input class="inp" id="fzl-fds" inputmode="decimal" autocomplete="off" value="${esc(cxFmt(diaria(f, 'fds')))}" placeholder="ex.: 120,00"></label></div>
      <div class="fz-2"><label class="fz-c"><span class="lbl">Vale-transporte por dia (R$)</span><input class="inp" id="fzl-vt" inputmode="decimal" autocomplete="off" value="${f && f.vt != null ? esc(cxFmt(f.vt)) : ''}" placeholder="—"></label></div>
      <p class="fz-conta" id="fzl-conta">${'Toque nos dias que ela trabalhou.'}</p></div>`, 'Lançar', async () => {
    if (!f) throw new Error('Escolha a extra.'); if (!sel.size) throw new Error('Toque nos dias que ela trabalhou.');
    const evento = onde();
    const c = cxNum($('#fzl-comb').value), cf = cxNum($('#fzl-fds').value), v = cxNum($('#fzl-vt').value); if (Number.isNaN(c) || c === null || Number.isNaN(cf) || cf === null) throw new Error('Escreva a diária de semana e a de fim de semana.'); if (Number.isNaN(v)) throw new Error('Confira o valor do vale-transporte.');
    const u = $('#fzl-u') ? $('#fzl-u').value : (unis[0] ? unis[0].id : '');
    const r = await api('fz_lancar', { freela: f.id, datas: [...sel].sort(), u, semana: c, fds: cf, vt: v || 0, evento, mes: FZ.mes, u_filtro: FZ.u });
    FZ.d = r; fzRedesenha(); aviso(`${r.lancados} ${r.lancados === 1 ? 'dia lançado' : 'dias lançados'} ✓${r.pulados && r.pulados.length ? ` · ${r.pulados.length} já estava${r.pulados.length === 1 ? '' : 'm'} lançado${r.pulados.length === 1 ? '' : 's'}` : ''}`);
  });
  const onde = fzOndeLiga('fzl');   /* 4.98 */
  const pinta = () => { $('#fzl-cal').innerHTML = cal(); ligaCal(); $('#fzl-conta').innerHTML = conta(); };
  const ligaCal = () => $$('[data-fzcd]').forEach(b => b.onclick = () => { const d = b.dataset.fzcd; if (sel.has(d)) sel.delete(d); else sel.add(d); pinta(); });
  ligaCal();
  $$('[data-fzat]').forEach(b => b.onclick = () => { const J = ja(), k = b.dataset.fzat; if (k === 'limpa') sel.clear(); else for (let d = 1; d <= ult; d++) { const iso = `${FZ.mes}-${String(d).padStart(2, '0')}`, dow = new Date(a, m - 1, d).getDay(); if (J.has(iso)) continue; if (k === 'todos' || (k === 'uteis' && dow % 6 !== 0) || (k === 'fds' && dow % 6 === 0)) sel.add(iso); } pinta(); });
  $('#fzl-f').onchange = e => { f = ativos.find(x => x.id === +e.target.value) || null; sel.clear(); if (f) { $('#fzl-comb').value = cxFmt(diaria(f, 'semana')); $('#fzl-fds').value = cxFmt(diaria(f, 'fds')); $('#fzl-vt').value = f.vt != null ? cxFmt(f.vt) : ''; } pinta(); };
  ['#fzl-comb', '#fzl-fds', '#fzl-vt'].forEach(s => { const i = $(s); fsSeleciona(i); i.oninput = () => { $('#fzl-conta').innerHTML = conta(); }; });
}
/* pagar o que falta do mês: a data do pagamento e se o VT vai junto */
function fzPagarFolha(f) {
  if (!f) return; const t = f.tot, diar = f.dias.filter(d => !d.pago), vts = f.dias.filter(d => d.vt > 0.004 && !d.vt_pago);
  const sd = diar.reduce((s, d) => s + d.combinado, 0), sv = vts.reduce((s, d) => s + d.vt, 0);
  folha('Pagar o que falta', `<p class="dica"><b>${esc(f.nome)}</b> · ${esc(fsMesNome(FZ.mes))}</p>
    <div class="fz-pagar"><div><span>${int(diar.length)} ${diar.length === 1 ? 'diária' : 'diárias'} (pelo combinado)</span><b>${brl(sd)}</b></div>
      ${vts.length ? `<label class="fz-chk"><input type="checkbox" id="fzp-vt" checked> Vale-transporte de ${int(vts.length)} ${vts.length === 1 ? 'dia' : 'dias'}<b>${brl(sv)}</b></label>` : ''}
      <div class="tot"><span>Total a pagar</span><b id="fzp-tot">${brl(sd + sv)}</b></div></div>
    <label class="fz-c"><span class="lbl">Data do pagamento</span><input class="inp" type="date" id="fzp-data" value="${fzHoje()}" max="${fzHoje()}"></label>
    <label class="fz-c"><span class="lbl">Pago com</span><select class="inp" id="fzp-com">${fzPagoComOpcoes({ pago_com: '', adiant: null })}</select></label>
    ${f.pix ? `<p class="dica">Chave Pix: <b>${esc(f.pix)}</b></p>` : ''}
    <p class="dica">Se pagou um valor diferente num dia, escreva no campo <b>valor pago</b> daquele dia.</p>`, 'Marcar como pago', async () => {
    const vt = $('#fzp-vt') ? $('#fzp-vt').checked : true;
    const r = await api('fz_pagar', { freela: f.id, mes: FZ.mes, u: FZ.u, data: $('#fzp-data').value || fzHoje(), vt, pago_com: $('#fzp-com').value });
    FZ.d = r; fzRedesenha(); aviso(`Pago ✓ · ${brl(r.valor)}`);
  });
  const ch = $('#fzp-vt'); if (ch) ch.onchange = () => { $('#fzp-tot').textContent = brl(sd + (ch.checked ? sv : 0)); };
}
function fzExcel() {
  const { com } = fzLinhas(); if (!com.length) { aviso('Nenhum dia para exportar.'); return; }
  const pcom = d => !(d.pago || d.vt_pago) ? '' : d.adiant ? 'Adiantamento de ' + d.adiant.quem : 'Direto';
  const dias = []; com.forEach(f => f.dias.forEach(d => dias.push([f.nome, f.funcao, d.dia, nomeUni(d.u || 0), d.evento ? fzEvTxt(d.evento) : 'Na loja', d.combinado, d.vt, d.pago ? 'sim' : 'não', d.pago ? d.pago_valor : '', d.pago_em || '', d.vt > 0.004 ? (d.vt_pago ? 'sim' : 'não') : '', pcom(d), d.totalPago, d.falta])));
  const res = com.map(f => [f.nome, f.tipo === 'funcionaria' ? 'Funcionária' : 'De fora', f.funcao, f.tel, f.pix, f.tot.dias, f.tot.combinado, f.tot.vt, f.tot.devido, f.tot.totalPago, f.tot.falta]);
  const soma = (L, i) => Math.round(L.reduce((t, l) => t + (+l[i] || 0), 0) * 100) / 100;
  gBaixa(gXlsx([{ nome: 'Resumo', cols: [['Extra', 26, 'txt'], ['Quem é', 13, 'txt'], ['Função', 16, 'txt'], ['Telefone', 16, 'txt'], ['Chave Pix', 22, 'txt'], ['Dias', 8, 'int'], ['Diárias', 13, 'brl'], ['VT', 11, 'brl'], ['Total', 13, 'brl'], ['Pago', 13, 'brl'], ['Falta pagar', 13, 'brl']], linhas: res,
      total: ['Total', '', '', '', '', soma(res, 5), soma(res, 6), soma(res, 7), soma(res, 8), soma(res, 9), soma(res, 10)] },
    { nome: 'Dias', cols: [['Extra', 26, 'txt'], ['Função', 16, 'txt'], ['Dia', 12, 'data'], ['Unidade', 16, 'txt'], ['Onde trabalhou', 26, 'txt'], ['Combinado', 12, 'brl'], ['VT', 10, 'brl'], ['Diária paga', 11, 'txt'], ['Valor pago', 12, 'brl'], ['Pago em', 12, 'data'], ['VT pago', 9, 'txt'], ['Pago com', 24, 'txt'], ['Total pago', 12, 'brl'], ['Falta', 11, 'brl']], linhas: dias,
      total: ['Total', '', '', '', '', soma(dias, 5), soma(dias, 6), '', soma(dias, 8), '', '', '', soma(dias, 12), soma(dias, 13)] }]), `play-space-extras-${FZ.mes}.xlsx`);
  aviso('Planilha baixada ✓');
}

/* ---------- 2.9 (Play Space 1.68): o Fluxo de caixa (o dinheiro entregue ao gerente para pagar os freelancers) ----------
   Pedido do dono: o valor que ela passa ao gerente para o fim de semana; conforme os freelancers são marcados como pagos, o valor vai
   sendo debitado; fica o que o gerente precisa devolver por Pix. Fica só aqui, nos Freelancers (não entra no resto das Finanças).
   4.98: vira os ADIANTAMENTOS das extras: o adiantamento é de uma pessoa (quem recebeu o dinheiro), o valor de cada loja vem preenchido
   (R$ 480) e "Discriminar" marca quais extras foram pagas com ele (ou pagas direto). */
const ffDias = f => { const a = new Date(f.de + 'T12:00:00'), b = new Date(f.ate + 'T12:00:00'); return f.de === f.ate ? `${FZ_SEM[a.getDay()]} ${dataBR(f.de).slice(0, 5)}` : `${FZ_SEM[a.getDay()]} ${dataBR(f.de).slice(0, 5)} a ${FZ_SEM[b.getDay()]} ${dataBR(f.ate).slice(0, 5)}`; };
const ffSituacao = f => f.acertado ? { cls: 'ok', rot: 'Voltou por Pix', v: brl(f.devolvido) } : f.saldo >= 0 ? { cls: 'falta', rot: 'Sobra (volta por Pix)', v: brl(f.saldo) } : { cls: 'falta', rot: 'Pagou a mais', v: brl(-f.saldo) };
function ffAviso() {
  const F = (FZ.d && FZ.d.fluxos || []).filter(f => !f.acertado); if (!F.length) return '';
  return `<button class="ff-aviso" data-fzvista="fluxo">${F.map(f => { const s = ffSituacao(f); return `<span><b>Adiantamento</b> · ${esc(f.gerente)}${f.u ? ' · ' + esc(nomeUni(f.u)) : ''} · ${esc(ffDias(f))}: ${brl(f.valor)}, pago às extras ${brl(f.usado)} · <b>${esc(s.rot.toLowerCase())} ${s.v}</b></span>`; }).join('')}<em>Ver ›</em></button>`;
}
function ffCorpo() {
  const F = FZ.d.fluxos || [], T = FZ.d.fluxoTot || { valor: 0, usado: 0, aDevolver: 0, devolvido: 0, aMais: 0, abertos: 0 };
  const kpis = `${kpi('Adiantado', brl(T.valor), F.length ? `${int(F.length)} ${F.length === 1 ? 'adiantamento' : 'adiantamentos'} no mês` : 'nada lançado no mês')}
    ${kpi('Pago às extras', brl(T.usado), 'o que saiu dos adiantamentos')}
    ${kpi('Sobra (volta por Pix)', brl(T.aDevolver), T.aMais > 0.004 ? `e ${brl(T.aMais)} pago a mais` : T.aDevolver > 0.004 ? 'quem recebeu devolve por Pix' : 'nada a voltar', T.aDevolver > 0.004 || T.aMais > 0.004 ? 'alerta' : '')}
    ${kpi('Voltou por Pix', brl(T.devolvido), 'os adiantamentos já acertados', 'lucro')}`;
  const pad = FZ.d.adiantPadrao || 480;
  return `<div class="fz-regra"><span>Valor enviado por loja: <b>${brl(pad)}</b></span><button class="link" id="ff-padrao">Mudar</button></div><div class="grade fs-kpis">${kpis}</div>${F.length ? F.map(ffCartao).join('') : `<div class="cartao"><div class="vazio">Nenhum adiantamento em ${esc(fsMesNome(FZ.mes).toLowerCase())}. Toque em <b>+ Adiantamento</b> para lançar o dinheiro entregue (ex.: ${brl(pad)} para cada loja).</div></div>`}
    <p class="fs-expl"><b>Como funciona:</b> lance o adiantamento: quem recebeu o dinheiro, a loja e os dias. Depois toque em <b>Discriminar</b> e marque quais extras foram pagas com esse valor (e quanto). Sem discriminar, o pagamento marcado na aba <b>Extras</b> nesses dias, na loja do adiantamento, sai dele sozinho. O que sobra volta por Pix.</p>`;
}
function ffCartao(f) {
  const s = ffSituacao(f), pct = f.valor > 0 ? Math.min(100, Math.round(f.usado / f.valor * 100)) : 0;
  const linhas = f.pagos.map(p => `<tr><td class="fz-dia"><b>${FZ_SEM[new Date(p.dia + 'T12:00:00').getDay()]} ${esc(dataBR(p.dia).slice(0, 5))}</b></td><td>${esc(p.nome)}${p.evento ? ` <span class="fz-ev ${fzEvCls(p.evento)}">${esc(fzEvTxt(p.evento))}</span>` : ''}${p.marcado ? '' : ' <small class="sub" title="Entrou sozinho, pela data e pela loja">· pela data</small>'}</td><td class="v">${p.diaria > 0.004 ? brl(p.diaria) : '—'}</td><td class="v">${p.vt > 0.004 ? brl(p.vt) : '—'}</td><td class="v"><b>${brl(p.total)}</b></td></tr>`).join('');
  return `<section class="cartao fz-cartao ff-cartao" data-ffid="${f.id}">
    <div class="fz-cab"><span class="fz-av ff-av">R$</span><div class="fz-quem"><b>Adiantamento a ${esc(f.gerente)}</b><small>${esc(ffDias(f))} · ${f.u ? esc(nomeUni(f.u)) : 'todas as lojas'}${f.obs ? ' · ' + esc(f.obs) : ''}</small><small>Lançado por ${esc(f.por)}</small></div>
      <div class="fz-res"><span class="fz-n"><small>Adiantado</small><b>${brl(f.valor)}</b></span><span class="fz-n"><small>Pago às extras</small><b>${brl(f.usado)}</b></span><span class="fz-n ${s.cls}"><small>${s.rot}</small><b>${s.v}</b></span></div></div>
    <div class="ff-barra" role="img" aria-label="Usado ${pct}% do adiantamento"><i style="width:${pct}%"></i></div><div class="ff-barra-t">${pct}% do adiantamento já foi pago às extras</div>
    <div class="fz-acoes">${f.acertado ? `<span class="ff-ok">✓ Voltou ${brl(f.devolvido)} por Pix em ${esc(dataBR(f.dev_em))}${f.dev_por ? ' · ' + esc(f.dev_por) : ''}${Math.abs(f.dif) > 0.004 ? ` · <b class="ff-dif">${f.dif < 0 ? brl(-f.dif) + ' a menos' : brl(f.dif) + ' a mais'} do que faltava</b>` : ''}</span><button class="link" data-ffdesfaz="${f.id}">Desfazer</button>`
      : `<button class="btn btn-ghost" data-ffdisc="${f.id}">Discriminar quem foi paga</button><button class="btn btn-brand" data-ffpix="${f.id}">Recebi o Pix${f.saldo > 0.004 ? ' · ' + brl(f.saldo) : ''}</button>`}<button class="link" data-ffedit="${f.id}">Editar</button><button class="link" data-fftira="${f.id}">Tirar</button></div>
    ${f.pagos.length ? `<div class="rolar"><table class="fz-tab ff-tab"><thead><tr><th>Dia</th><th>Extra</th><th class="v">Diária paga</th><th class="v">VT pago</th><th class="v">Total</th></tr></thead><tbody>${linhas}</tbody>
      <tfoot><tr><td>Pago · ${int(f.pagos.length)} ${f.pagos.length === 1 ? 'pagamento' : 'pagamentos'}</td><td></td><td class="v">${brl(f.pagoDiarias)}</td><td class="v">${brl(f.pagoVt)}</td><td class="v">${brl(f.usado)}</td></tr></tfoot></table></div>`
      : '<p class="fs-expl">Ninguém foi paga com este adiantamento ainda. Toque em <b>Discriminar quem foi paga</b> e marque as extras pagas com ele.</p>'}</section>`;
}
function ffFimDeSemana() {
  const h = new Date(), d = h.getDay(), sab = new Date(h); if (d !== 0 && d !== 6) sab.setDate(h.getDate() + (6 - d));
  const dom = new Date(sab); if (sab.getDay() === 6) dom.setDate(sab.getDate() + 1);
  const iso = x => `${x.getFullYear()}-${String(x.getMonth() + 1).padStart(2, '0')}-${String(x.getDate()).padStart(2, '0')}`; return [iso(sab), iso(dom)];
}
function ffFolha(f) {
  const pad = (FZ.d && FZ.d.adiantPadrao) || 480;
  const [s1, s2] = ffFimDeSemana(), v = f || { valor: pad, gerente: '', de: s1, ate: s2, u: FZ.u === 'todas' ? null : +FZ.u, obs: '' };
  const unis = UNIS.filter(x => x.ativo || x.id === v.u);
  const cada = !f && unis.length > 1;   /* 4.98: o adiantamento de cada loja de uma vez (os mesmos dias) */
  folha(f ? 'Editar o adiantamento' : 'Adiantamento', `<div class="fz-form">
      <p class="dica">O dinheiro entregue a uma pessoa para pagar as extras nesses dias. Depois, em <b>Discriminar</b>, marque quais extras foram pagas com ele; o que sobrar volta por Pix.</p>
      ${cada ? `<div class="chips fz-onde" role="radiogroup"><button type="button" class="chip on" role="radio" aria-checked="true" data-ffm="uma">Uma loja</button><button type="button" class="chip" role="radio" aria-checked="false" data-ffm="cada">Cada loja (${brl(pad)} cada)</button></div>` : ''}
      <div id="ff-uma"><div class="fz-2"><label class="fz-c"><span class="lbl">Valor (R$)</span><input class="inp" id="ff-valor" inputmode="decimal" autocomplete="off" value="${v.valor != null ? esc(cxFmt(v.valor)) : ''}" placeholder="ex.: ${esc(cxFmt(pad))}"></label>
        <label class="fz-c"><span class="lbl">Para quem (quem recebeu o dinheiro)</span><input class="inp" id="ff-ger" autocomplete="off" maxlength="60" value="${esc(v.gerente)}" placeholder="Nome"></label></div>
      ${unis.length > 1 ? `<label class="fz-c"><span class="lbl">Loja</span><select class="inp" id="ff-u"><option value="">Todas as lojas</option>${unis.map(u => `<option value="${u.id}" ${v.u === u.id ? 'selected' : ''}>${esc(u.nome)}</option>`).join('')}</select></label>` : ''}</div>
      ${cada ? `<div id="ff-cada" hidden><div class="ff-lote">${unis.map(u => `<div class="ffl-l" data-ffl="${u.id}"><label class="ffl-u"><input type="checkbox" checked aria-label="${esc(u.nome)}"><b>${esc(u.nome)}</b></label><div class="ffl-c"><input class="inp" data-fflq autocomplete="off" maxlength="60" placeholder="Quem recebeu" aria-label="Quem recebeu · ${esc(u.nome)}"><span class="ffl-v"><small>R$</small><input class="inp num" data-fflv inputmode="decimal" autocomplete="off" value="${esc(cxFmt(pad))}" aria-label="Valor · ${esc(u.nome)}"></span></div></div>`).join('')}</div></div>` : ''}
      <div class="fz-2"><label class="fz-c"><span class="lbl">Do dia</span><input class="inp" type="date" id="ff-de" value="${esc(v.de)}"></label><label class="fz-c"><span class="lbl">Até o dia</span><input class="inp" type="date" id="ff-ate" value="${esc(v.ate)}"></label></div>
      <label class="fz-c"><span class="lbl">Observação</span><input class="inp" id="ff-obs" autocomplete="off" maxlength="200" value="${esc(v.obs)}" placeholder="opcional"></label></div>`, f ? 'Salvar' : 'Lançar o adiantamento', async () => {
    if (modo === 'cada') {
      const lojas = $$('[data-ffl]').filter(tr => $('input[type=checkbox]', tr).checked).map(tr => ({ u: +tr.dataset.ffl, quem: $('[data-fflq]', tr).value, valor: cxNum($('[data-fflv]', tr).value) }));
      if (!lojas.length) throw new Error('Marque as lojas.'); if (lojas.some(x => Number.isNaN(x.valor) || !(x.valor > 0))) throw new Error('Confira o valor de cada loja (ex.: 480,00).'); if (lojas.some(x => x.quem.trim().length < 2)) throw new Error('Escreva quem recebeu o dinheiro em cada loja.');
      const r = await api('ff_lote', { lojas, de: $('#ff-de').value, ate: $('#ff-ate').value, obs: $('#ff-obs').value, mes: FZ.mes, u_filtro: FZ.u });
      FZ.d = r; FZ.vista = 'fluxo'; fzGuarda(); freelasDesenhar(); aviso(`${r.lancados} adiantamentos lançados ✓`); return;
    }
    const n = cxNum($('#ff-valor').value); if (Number.isNaN(n) || !(n > 0)) throw new Error('Escreva o valor do adiantamento (ex.: 480,00).');
    const u = $('#ff-u'); const r = await api('ff_salvar', { id: f ? f.id : 0, valor: n, gerente: $('#ff-ger').value, de: $('#ff-de').value, ate: $('#ff-ate').value, u: u ? u.value : '', obs: $('#ff-obs').value, mes: FZ.mes, u_filtro: FZ.u });
    FZ.d = r; FZ.vista = 'fluxo'; fzGuarda(); freelasDesenhar(); aviso(f ? 'Adiantamento salvo ✓' : 'Adiantamento lançado ✓');
  });
  let modo = 'uma';
  $$('[data-ffm]').forEach(b => b.onclick = () => { modo = b.dataset.ffm; $$('[data-ffm]').forEach(x => { x.classList.toggle('on', x === b); x.setAttribute('aria-checked', x === b); }); $('#ff-uma').hidden = modo === 'cada'; $('#ff-cada').hidden = modo !== 'cada'; });
}
/* 4.98: o valor que vai para cada loja (vem preenchido no adiantamento) */
function ffPadraoFolha() {
  folha('Valor enviado por loja', `<div class="fz-form"><p class="dica">O valor que vem preenchido em cada adiantamento novo. Os adiantamentos já lançados não mudam.</p>
    <label class="fz-c"><span class="lbl">Valor por loja (R$)</span><input class="inp" id="ffp-v" inputmode="decimal" autocomplete="off" value="${esc(cxFmt((FZ.d && FZ.d.adiantPadrao) || 480))}"></label></div>`, 'Salvar', async () => {
    const n = cxNum($('#ffp-v').value); if (Number.isNaN(n) || !(n > 0)) throw new Error('Escreva o valor (ex.: 480,00).');
    FZ.d = await api('fz_adiant_padrao', { valor: n, mes: FZ.mes, u_filtro: FZ.u }); fzRedesenha(); aviso('Valor salvo ✓'); });
}
/* 4.98: discriminar quais extras foram pagas com o adiantamento: cada dia nos dias do adiantamento (e na loja dele) e os já marcados com
   ele. Este adiantamento / Pago direto / Não pago, o valor pago e se o VT foi junto. A conta de baixo mostra quanto sobra */
async function ffDiscFolha(f) {
  let R; try { R = await api('ff_candidatos', { id: f.id }); } catch (e) { aviso(e.message); return; }
  const D = R.dias; if (!D.length) { aviso('Nenhuma extra lançada nesses dias e nessa loja. Lance os dias na aba Extras primeiro.'); return; }
  const linha = d => { const x = new Date(d.dia + 'T12:00:00'), v = d.pago ? d.pago_valor : d.combinado;
    return `<div class="ffd-l" data-ffdd="${d.id}"><div class="ffd-q"><span class="sub">${FZ_SEM[x.getDay()]} ${esc(dataBR(d.dia).slice(0, 5))}</span> <b>${esc(d.nome)}</b>${d.evento ? ` <span class="fz-ev ${fzEvCls(d.evento)}">${esc(fzEvTxt(d.evento))}</span>` : ''}${d.outro ? ' <small class="sub">· estava em outro adiantamento</small>' : ''}</div>
      <div class="ffd-c"><select class="fz-uni" data-ffde aria-label="Pago com · ${esc(d.nome)}"><option value="adiant" ${d.estado === 'adiant' ? 'selected' : ''}>Este adiantamento</option><option value="direto" ${d.estado === 'direto' ? 'selected' : ''}>${d.outro ? 'Outro / direto' : 'Pago direto'}</option><option value="nao" ${d.estado === 'nao' ? 'selected' : ''}>Não pago</option></select>
      <label class="ffd-v"><span class="sub">diária R$</span><input class="fz-in num" data-ffdv inputmode="decimal" autocomplete="off" value="${esc(cxFmt(v))}" aria-label="Diária paga · ${esc(d.nome)}"></label>
      ${d.vt > 0.004 ? `<label class="fz-chk"><input type="checkbox" data-ffdt ${d.vt_pago || d.estado === 'nao' ? 'checked' : ''}> VT ${brl(d.vt)}</label>` : ''}</div></div>`; };
  folha('Quem foi paga com o adiantamento', `<div class="fz-form"><p class="dica">Adiantamento a <b>${esc(f.gerente)}</b>: <b>${brl(f.valor)}</b> · ${esc(ffDias(f))} · ${f.u ? esc(nomeUni(f.u)) : 'todas as lojas'}</p>
    <div class="ff-disc">${D.map(linha).join('')}</div>
    <p class="fz-conta" id="ffd-conta"></p></div>`, 'Salvar', async () => {
    const dias = $$('[data-ffdd]').map(tr => { const n = cxNum($('[data-ffdv]', tr).value); if (Number.isNaN(n)) throw new Error('Confira os valores (ex.: 90,00).'); const t = $('[data-ffdt]', tr); return { id: +tr.dataset.ffdd, estado: $('[data-ffde]', tr).value, valor: n, vt: t ? t.checked : false }; });
    const r = await api('ff_discriminar', { id: f.id, dias, mes: FZ.mes, u_filtro: FZ.u }); FZ.d = r; fzRedesenha(); aviso(r.mudou ? `Discriminado ✓ · ${r.mudou} ${r.mudou === 1 ? 'dia mudou' : 'dias mudaram'}` : 'Nada mudou'); });
  const conta = () => { let s = 0, n = 0; $$('[data-ffdd]').forEach(tr => { if ($('[data-ffde]', tr).value !== 'adiant') return; const v = cxNum($('[data-ffdv]', tr).value), t = $('[data-ffdt]', tr), d = D.find(x => x.id === +tr.dataset.ffdd);
      s += (Number.isNaN(v) ? 0 : v || 0) + (t && t.checked ? d.vt : 0); n++; });
    const sobra = Math.round((f.valor - s) * 100) / 100;
    $('#ffd-conta').innerHTML = `<b>${n} ${n === 1 ? 'extra paga' : 'extras pagas'}</b> com este adiantamento: <b>${brl(s)}</b> de ${brl(f.valor)} · ${sobra >= 0 ? `sobra <b>${brl(sobra)}</b> (volta por Pix)` : `<b class="ff-dif">${brl(-sobra)} a mais</b> do que o adiantamento`}`; };
  $$('[data-ffdd] select, [data-ffdd] input').forEach(i => { i.addEventListener('input', conta); i.addEventListener('change', conta); if (i.matches('[data-ffdv]')) fsSeleciona(i); });
  conta();
}
function ffPixFolha(f) {
  folha('Recebi o Pix', `<div class="fz-form"><p class="dica">Adiantamento a <b>${esc(f.gerente)}</b>: ${brl(f.valor)} · pago às extras: ${brl(f.usado)} · ${f.saldo >= 0 ? `sobra <b>${brl(f.saldo)}</b>` : `pagou <b>${brl(-f.saldo)}</b> a mais`}.</p>
      <div class="fz-2"><label class="fz-c"><span class="lbl">Quanto voltou (R$)</span><input class="inp" id="ff-dv" inputmode="decimal" autocomplete="off" value="${esc(cxFmt(Math.max(0, f.saldo)))}"></label>
        <label class="fz-c"><span class="lbl">Quando</span><input class="inp" type="date" id="ff-dd" value="${esc(fzHoje())}"></label></div></div>`, 'Recebi', async () => {
    const n = cxNum($('#ff-dv').value); if (Number.isNaN(n) || n < 0) throw new Error('Escreva quanto voltou (pode ser 0,00).');
    FZ.d = await api('ff_devolver', { id: f.id, valor: n, data: $('#ff-dd').value, mes: FZ.mes, u_filtro: FZ.u }); fzRedesenha(); aviso('Acertado ✓');
  });
}
function ffLigar() {
  const acha = id => (FZ.d.fluxos || []).find(f => f.id === +id);
  $$('[data-ffpix]').forEach(b => b.onclick = () => ffPixFolha(acha(b.dataset.ffpix)));
  $$('[data-ffedit]').forEach(b => b.onclick = () => ffFolha(acha(b.dataset.ffedit)));
  $$('[data-ffdisc]').forEach(b => b.onclick = () => ffDiscFolha(acha(b.dataset.ffdisc)));   /* 4.98 */
  { const b = $('#ff-padrao'); if (b) b.onclick = ffPadraoFolha; }
  $$('[data-ffdesfaz]').forEach(b => b.onclick = async () => { try { FZ.d = await api('ff_devolver', { id: +b.dataset.ffdesfaz, desfazer: 1, mes: FZ.mes, u_filtro: FZ.u }); fzRedesenha(); aviso('Desfeito ✓'); } catch (e) { aviso(e.message); } });
  $$('[data-fftira]').forEach(b => b.onclick = () => { const f = acha(b.dataset.fftira); folha('Tirar o adiantamento', `<p class="dica">Tirar o adiantamento de <b>${brl(f.valor)}</b> a <b>${esc(f.gerente)}</b> (${esc(ffDias(f))})? Use se foi lançado por engano: os pagamentos das extras continuam como estão. Fica guardado quem tirou.</p>`, 'Tirar',
    async () => { FZ.d = await api('ff_tirar', { id: f.id, mes: FZ.mes, u_filtro: FZ.u }); fzRedesenha(); aviso('Adiantamento tirado ✓'); }); });
}

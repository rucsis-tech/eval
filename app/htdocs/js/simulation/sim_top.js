/**
 * P4 的中確率シミュレーション
 * 出走馬行は sim_top.tpl（Smarty / $race_uma_list）で生成。本ファイルは買い方・券種・確率表示切替・計算。
 */
(function () {
    'use strict';

// TOP と同じ localStorage（evm_top_race_marks_v1：raceCode → 馬番 → 印）
const MARK_STORAGE_KEY = 'evm_top_race_marks_v1';
const MARK_CYCLE = ['', '◉', '◎', '◯', '▲', '☆', '△', '×', '消'];
const MARK_SET = new Set(MARK_CYCLE);
const simBoot = window.SIM_PAGE || {};
if (simBoot.preparing) {
  return;
}
const simLocked = !!simBoot.locked;
const currentRaceCode = String(
  simBoot.currentRaceCode || new URLSearchParams(window.location.search).get('rc') || ''
).trim();

function readMarkStore(){
  try {
    const raw = localStorage.getItem(MARK_STORAGE_KEY);
    if (!raw) return {};
    const parsed = JSON.parse(raw);
    return parsed && typeof parsed === 'object' ? parsed : {};
  } catch (e) {
    return {};
  }
}

function applyMkSpan(mk, mark){
  if (!mk) return;
  if (!mark) {
    mk.textContent = '−';
    mk.classList.add('none');
    return;
  }
  mk.textContent = mark;
  mk.classList.remove('none');
}

function restoreRaceMarksFromStorage(){
  if (!currentRaceCode || !selBody) return;
  const raceMarks = readMarkStore()[currentRaceCode];
  if (!raceMarks || typeof raceMarks !== 'object') return;
  selBody.querySelectorAll('tr[data-umaban]').forEach(tr => {
    const uma = tr.dataset.umaban;
    if (!uma || !Object.prototype.hasOwnProperty.call(raceMarks, uma)) return;
    const m = raceMarks[uma];
    if (!MARK_SET.has(m)) return;
    applyMkSpan(tr.querySelector('.mk'), m);
  });
}

let HORSES = [];
let byNum = {};

const selHead = document.getElementById('selHead');
const selBody = document.getElementById('selBody');

/** Harville 用：tr の data-win-pct（PHP／Smarty で出力）のみ参照 */
function winPctFromTr(tr){
  const raw = tr?.dataset?.winPct;
  if (raw == null || raw === '') return null;
  const n = parseFloat(String(raw));
  return Number.isFinite(n) ? n : null;
}

function refreshHorseIndex(){
  HORSES = [];
  byNum = {};
  selBody.querySelectorAll('tr[data-umaban]').forEach(tr => {
    const num = parseInt(tr.dataset.umaban, 10);
    const mk = tr.querySelector('.mk');
    let mark = '';
    if(mk && !mk.classList.contains('none')){
      const t = mk.textContent.trim();
      mark = (t === '−' || t === '') ? '' : t;
    }
    const h = {
      num,
      waku: parseInt(tr.querySelector('.waku')?.textContent, 10) || 0,
      name: tr.querySelector('.name')?.childNodes[0]?.textContent?.trim() || '',
      winPct: winPctFromTr(tr),
      mark,
    };
    HORSES.push(h);
    byNum[num] = h;
  });
}

function probWinNum(h){
  return h?.winPct ?? null;
}

/** 勝利／複勝の表示は Smarty 済み。JS は表示切替のみ */
function updateProbModeView(){
  selBody.querySelectorAll('tr[data-umaban]').forEach(tr => {
    const winEl = tr.querySelector('.prob-win');
    const fukuEl = tr.querySelector('.prob-fuku');
    if (winEl) winEl.hidden = (probMode !== 'win');
    if (fukuEl) fukuEl.hidden = (probMode !== 'fuku');
  });
  refreshHorseIndex();
}

// 券種ごとの買い方（※人気順は全券種共通の時短オプションとして付与）
const KINDS = {
  umaren:  {label:'馬連',  n:2, ordered:false, methods:['人気順','流し','ボックス','フォーメーション']},
  umatan:  {label:'馬単',  n:2, ordered:true,  methods:['人気順','軸1着流し','軸2着流し','ボックス','フォーメーション']},
  wide:    {label:'ワイド', n:2, ordered:false, methods:['人気順','軸1頭流し','軸2頭流し','ボックス','フォーメーション']},
  sanfuku: {label:'3連複', n:3, ordered:false, methods:['人気順','軸1頭流し','軸2頭流し','ボックス','フォーメーション']},
  santan:  {label:'3連単', n:3, ordered:true,  methods:['人気順','ボックス','フォーメーション']},
};

let kind = 'wide';
let method = '軸1頭流し';
let probMode = 'win';   // 'win' | 'fuku'（テーブル表示のみ切替）
let ninkiN = 10;

// ---- 選択列の構成を決める ----
function colsFor(kind, method){
  const k = KINDS[kind];
  if(method === '人気順') return [];                     // 人気順は自動選択（上位N頭）
  if(method === 'ボックス') return [{key:'sel', label:'選択', type:'check'}];
  if(method === 'フォーメーション'){
    if(kind === 'umatan') return [{key:'f1',label:'1着',type:'check'},{key:'f2',label:'2着',type:'check'}];
    if(kind === 'santan') return [{key:'f1',label:'1着',type:'check'},{key:'f2',label:'2着',type:'check'},{key:'f3',label:'3着',type:'check'}];
    if(k.n === 2) return [{key:'f1',label:'1頭目',type:'check'},{key:'f2',label:'2頭目',type:'check'}];
    return [{key:'f1',label:'1頭目',type:'check'},{key:'f2',label:'2頭目',type:'check'},{key:'f3',label:'3頭目',type:'check'}];
  }
  if(method === '軸2頭流し') return [{key:'axis',label:'軸馬',type:'check',max:2},{key:'aite',label:'相手',type:'check'}];
  // 流し／軸1着流し／軸2着流し／軸1頭流し
  return [{key:'axis',label:'軸馬',type:'radio'},{key:'aite',label:'相手',type:'check'}];
}

// ---- 買い方に応じた選択列（馬行は Smarty 済み） ----
function renderTable(){
  selHead.querySelectorAll('.sel-head-pick').forEach(el => el.remove());
  selBody.querySelectorAll('.sel-pick').forEach(td => td.remove());
  if (simLocked) {
    updateNote();
    updateCount();
    return;
  }
  const cols = colsFor(kind, method);
  cols.forEach(c => {
    const th = document.createElement('th');
    th.className = 'sel-head-pick';
    th.style.width = (cols.length >= 3 ? '44' : '52') + 'px';
    th.textContent = c.label;
    selHead.appendChild(th);
  });
  selBody.querySelectorAll('tr[data-umaban]').forEach(tr => {
    tr.querySelectorAll('.sel-pick').forEach(td => td.remove());
    const num = tr.dataset.umaban;
    cols.forEach(c => {
      const td = document.createElement('td');
      td.className = 'sel-pick';
      const t = c.type === 'radio' ? 'radio' : 'checkbox';
      const name = c.type === 'radio' ? `name="${c.key}"` : '';
      const maxAttr = c.max ? ` data-max="${c.max}"` : '';
      td.innerHTML = `<input class="pick" type="${t}" ${name} data-key="${c.key}" data-num="${num}"${maxAttr}>`;
      tr.appendChild(td);
    });
  });
  selBody.querySelectorAll('.pick').forEach(el => el.addEventListener('change', onPick));
  updateProbModeView();
  updateNote();
  updateCount();
}

function onPick(e){
  const el = e.target;
  // 軸2頭流し：軸チェックは最大2つ
  if(el.dataset.max){
    const same = selBody.querySelectorAll(`.pick[data-key="${el.dataset.key}"]:checked`);
    if(same.length > +el.dataset.max){ el.checked = false; }
  }
  updateCount();
}

function picked(key){
  return Array.from(selBody.querySelectorAll(`.pick[data-key="${key}"]:checked`)).map(el => +el.dataset.num);
}

// ---- 買い目生成 ----
function combos(){
  const k = KINDS[kind];
  if(method === '人気順') return []; // 人気順は選択不要（現在オッズの人気順リストを直接表示）
  if(method === 'ボックス'){
    const s = picked('sel');
    return k.ordered ? perms(s, k.n) : sets(s, k.n);
  }
  if(method === 'フォーメーション'){
    const g = [picked('f1'), picked('f2'), picked('f3')].slice(0, k.n);
    if(g.some(x => !x.length)) return [];
    let out = [];
    const walk = (i, acc) => {
      if(i === g.length){ out.push([...acc]); return; }
      for(const n of g[i]){ if(!acc.includes(n)){ acc.push(n); walk(i+1, acc); acc.pop(); } }
    };
    walk(0, []);
    if(!k.ordered){ // 順不同券種は組み合わせを集合で重複排除
      const seen = new Set();
      out = out.filter(c => { const key = [...c].sort((a,b)=>a-b).join('-'); if(seen.has(key)) return false; seen.add(key); return true; });
    }
    return out;
  }
  // 流し系
  const axis = picked('axis'), aite = picked('aite').filter(n => !axis.includes(n));
  if(!axis.length || !aite.length) return [];
  if(method === '軸2頭流し'){
    if(axis.length < 2) return [];
    if(k.n === 3) return aite.map(p => [axis[0], axis[1], p]);          // 3連複：軸2頭＋相手1頭
    return aite.flatMap(p => [[axis[0], p], [axis[1], p]]);             // ワイド：各軸×相手
  }
  const a = axis[0];
  if(k.n === 3) return sets(aite, 2).map(pr => [a, ...pr]);             // 3連複軸1頭：軸＋相手2頭
  if(kind === 'umatan' && method === '軸2着流し') return aite.map(p => [p, a]);
  return aite.map(p => [a, p]);                                          // 馬連/ワイド流し・馬単軸1着
}
function sets(arr, n){
  const out = [];
  const walk = (start, acc) => {
    if(acc.length === n){ out.push([...acc]); return; }
    for(let i = start; i < arr.length; i++){ acc.push(arr[i]); walk(i+1, acc); acc.pop(); }
  };
  walk(0, []); return out;
}
function perms(arr, n){
  const out = [];
  const walk = acc => {
    if(acc.length === n){ out.push([...acc]); return; }
    for(const x of arr){ if(!acc.includes(x)){ acc.push(x); walk(acc); acc.pop(); } }
  };
  walk([]); return out;
}

// ---- 組み合わせ的中確率・期待値（PHP calc_prob_* をキー lookup） ----
const CALC_PROB = (() => {
  const raw = simBoot.calcProb;
  if (!raw || typeof raw !== 'object') {
    return { umaren: {}, wide: {}, umatan: {}, sanrenpuku: {}, sanrentan: {} };
  }
  return {
    umaren: raw.umaren && typeof raw.umaren === 'object' ? raw.umaren : {},
    wide: raw.wide && typeof raw.wide === 'object' ? raw.wide : {},
    umatan: raw.umatan && typeof raw.umatan === 'object' ? raw.umatan : {},
    sanrenpuku: raw.sanrenpuku && typeof raw.sanrenpuku === 'object' ? raw.sanrenpuku : {},
    sanrentan: raw.sanrentan && typeof raw.sanrentan === 'object' ? raw.sanrentan : {},
  };
})();

function calcProbTableForKind(k){
  if (k === 'wide') return CALC_PROB.wide;
  if (k === 'umaren') return CALC_PROB.umaren;
  if (k === 'umatan') return CALC_PROB.umatan;
  if (k === 'sanfuku') return CALC_PROB.sanrenpuku;
  if (k === 'santan') return CALC_PROB.sanrentan;
  return {};
}

/** API／PHP と同じキー（馬連・ワイド・3連複は昇順、馬単・3連単は着順） */
function comboLookupKey(k, c){
  const ordered = KINDS[k].ordered;
  const nums = c.map(n => parseInt(n, 10));
  if (ordered) return nums.join('-');
  return [...nums].sort((a, b) => a - b).join('-');
}

function clampDisplayNum(n){
  const x = Number(n);
  if (!Number.isFinite(x)) return null;
  return Math.max(0, x);
}

function lookupComboRow(c){
  const table = calcProbTableForKind(kind);
  const key = comboLookupKey(kind, c);
  const row = table[key];
  if (!row || typeof row !== 'object') return null;
  return row;
}

function rowFromCombo(c){
  const row = lookupComboRow(c);
  if (!row) {
    return { c, prob: null, kitai: null, ninkijun: null };
  }
  return {
    c,
    prob: row.prob,
    kitai: row.kitai,
    ninkijun: row.ninkijun != null ? Number(row.ninkijun) : null,
  };
}

function comboFromLookupKey(k, key){
  const ordered = KINDS[k].ordered;
  const parts = String(key).split('-').map(s => parseInt(s, 10)).filter(n => Number.isFinite(n));
  if (parts.length !== KINDS[k].n) return null;
  if (!ordered) parts.sort((a, b) => a - b);
  return parts;
}

function formatProbCell(prob){
  const p = clampDisplayNum(prob);
  if (p === null) return { text: 'ー', hi: false };
  return { text: p.toFixed(1) + '%', hi: p >= 5 };
}

function formatKitaiCell(kitai){
  const v = clampDisplayNum(kitai);
  if (v === null) return { text: 'ー', hi: false };
  const text = Math.abs(v - Math.round(v)) < 1e-6 ? String(Math.round(v)) : v.toFixed(1);
  return { text: text + '%', hi: v >= 100 };
}

// ---- 表示更新 ----
const ptCount = document.getElementById('ptCount');
const calcBtn = document.getElementById('calcBtn');
const resultSec = document.getElementById('resultSec');
function updateCount(){
  const n = combos().length;
  ptCount.textContent = n + '点';
  ptCount.classList.toggle('zero', n === 0);
  calcBtn.classList.toggle('disabled', n === 0);
  resultSec.hidden = true; // 条件が変わったら結果は再計算まで非表示
}
function updateNote(){
  const notes = {
    '人気順':'現在オッズを取得し、この券種の人気順に組み合わせ・的中確率・期待値を表示します（オッズは5分毎更新）。表示点数は上で選択。',
    '流し':'軸馬1頭（ラジオ）を選び、相手（チェック）との全組み合わせを購入します。',
    '軸1着流し':'軸馬が1着固定。相手が2着の全組み合わせです。',
    '軸2着流し':'軸馬が2着固定。相手が1着の全組み合わせです。',
    '軸1頭流し':'軸馬1頭＋相手から2頭の全組み合わせです。',
    '軸2頭流し': kind === 'wide' ? '軸馬2頭（チェック・最大2）それぞれと相手の組み合わせです。' : '軸馬2頭（チェック・最大2）＋相手1頭の組み合わせです。',
    'ボックス':'選択した馬の全組み合わせを購入します。',
    'フォーメーション':'着順（または頭数枠）ごとに馬を選び、その全組み合わせを購入します。',
  };
  document.getElementById('selNote').textContent =
    '※ ' + (notes[method] || '') + ' 印はTOPの出馬表で入力した予想印です。馬名右の数値はEvalの' + (probMode === 'win' ? '勝利確率' : '複勝確率') + '。';
  document.getElementById('methodNote').textContent = KINDS[kind].label + 'を選択中';
}

// ---- 結果描画 ----
const resHead = document.getElementById('resHead');
const resBody = document.getElementById('resBody');
const resCount = document.getElementById('resCount');
function renderResHead(withRank){
  resHead.innerHTML =
    (withRank ? '<th style="width:38px">人気</th>' : '')
    + '<th style="width:70px">予想印</th><th>組み合わせ</th><th style="width:74px">的中確率</th><th style="width:60px">期待値</th>';
}
function rowHTML(r, rank){
  const sep = KINDS[kind].ordered ? ' → ' : ' − ';
  const mk = r.c.map(n => (byNum[n] && byNum[n].mark) || '無').join(KINDS[kind].ordered ? '→' : '−');
  const hitCell = formatProbCell(r.prob);
  const evCell = formatKitaiCell(r.kitai);
  return `<tr>
    ${rank ? `<td class="rank">${rank}</td>` : ''}
    <td class="marks">${mk}</td>
    <td class="combo">${r.c.join(sep)}</td>
    <td class="hit${hitCell.hi ? ' hi' : ''}">${hitCell.text}</td>
    <td class="ev${evCell.hi ? ' hi' : ''}">${evCell.text}</td></tr>`;
}
calcBtn.addEventListener('click', () => {
  if (simLocked) return;
  const cs = combos();
  if(!cs.length) return;
  const rows = cs.map(c => rowFromCombo(c)).sort((a, b) => {
    const pb = clampDisplayNum(a.prob);
    const pa = clampDisplayNum(b.prob);
    return (pa ?? -1) - (pb ?? -1);
  });
  const CAP = 60;
  renderResHead(false);
  resBody.innerHTML = rows.slice(0, CAP).map(r => rowHTML(r)).join('');
  resCount.textContent = rows.length + '点' + (rows.length > CAP ? `（上位${CAP}点を表示）` : '');
  resultSec.hidden = false;
  resultSec.scrollIntoView({behavior:'smooth', block:'start'});
});

// ---- 人気順ビュー：現在オッズの人気順に組み合わせ＋的中確率＋期待値を表示 ----
function renderNinki(){
  if (simLocked) return;
  const table = calcProbTableForKind(kind);
  const rows = Object.keys(table)
    .map(key => {
      const c = comboFromLookupKey(kind, key);
      if (!c) return null;
      const r = rowFromCombo(c);
      return { ...r, ninkijun: r.ninkijun != null && Number.isFinite(r.ninkijun) ? r.ninkijun : 999999 };
    })
    .filter(Boolean)
    .sort((a, b) => a.ninkijun - b.ninkijun)
    .slice(0, ninkiN);
  renderResHead(true);
  resBody.innerHTML = rows.map((r, i) => rowHTML(r, i + 1)).join('');
  resCount.textContent = `${KINDS[kind].label} 人気上位${ninkiN}点（オッズ人気順）`;
  resultSec.hidden = false;
}

// ---- 券種・買い方・モード切替 ----
const methodChips = document.getElementById('methodChips');
const ninkiRow = document.getElementById('ninkiRow');
function renderMethods(){
  methodChips.innerHTML = KINDS[kind].methods.map(m =>
    `<button class="chip${m === method ? ' on' : ''}" data-m="${m}">${m}</button>`).join('');
  methodChips.querySelectorAll('.chip').forEach(b => b.addEventListener('click', () => {
    method = b.dataset.m; renderMethods(); renderAll();
  }));
  ninkiRow.hidden = (method !== '人気順');
}
document.querySelectorAll('#kindChips .chip').forEach(b => b.addEventListener('click', () => {
  kind = b.dataset.kind;
  document.querySelectorAll('#kindChips .chip').forEach(x => x.classList.toggle('on', x === b));
  if(!KINDS[kind].methods.includes(method)) method = KINDS[kind].methods[1] || KINDS[kind].methods[0];
  renderMethods(); renderAll();
}));
ninkiRow.querySelectorAll('.chip').forEach(b => b.addEventListener('click', () => {
  ninkiN = +b.dataset.n;
  ninkiRow.querySelectorAll('.chip').forEach(x => x.classList.toggle('on', x === b));
  if(method === '人気順') renderNinki();
}));
const modeWin = document.getElementById('modeWin');
const modeFuku = document.getElementById('modeFuku');
[modeWin, modeFuku].forEach(b => b.addEventListener('click', () => {
  probMode = (b === modeWin) ? 'win' : 'fuku';
  modeWin.classList.toggle('on', probMode === 'win');
  modeFuku.classList.toggle('on', probMode === 'fuku');
  updateProbModeView();
  updateNote();
}));

// ---- 全体描画：人気順は選択UIを畳んで人気順リストを直接表示 ----
const selWrap = document.getElementById('selWrap');
const countBar = document.getElementById('countBar');
const modeRow = document.getElementById('modeRow');
function renderAll(){
  const ninki = (method === '人気順');
  selWrap.hidden = ninki;
  countBar.hidden = ninki;
  modeRow.hidden = ninki;
  if(ninki){ updateNote(); renderNinki(); }
  else { renderTable(); resultSec.hidden = true; }
}

restoreRaceMarksFromStorage();
refreshHorseIndex();
renderMethods();
renderAll();
})();

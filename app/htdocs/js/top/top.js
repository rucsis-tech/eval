/**
 * P1 TOP（UI 挙動）
 * 出馬表・結果・配当の HTML は index.tpl（Smarty）で生成。本ファイルはタブ／ソート／印など。
 * 公開前ビュー（#preView）表示時は #probTable が無いため LIVE 用 UI は初期化しない。
 */
(function initTopLiveProbUi() {
const topPageBoot = window.TOP_PAGE || {};
if (!topPageBoot.showLiveProbBody) {
  return;
}
const probTable = document.getElementById('probTable');
if (!probTable) {
  return;
}
const probLocked = !!topPageBoot.probLocked;

// 勝利確率／複勝確率タブの表示切替（モック動作）
  const tabWin  = document.getElementById('tab-win');
  const tabFuku = document.getElementById('tab-fuku');
  const thProb  = document.getElementById('th-prob');
  const thEv    = document.getElementById('th-ev');
  let cells     = document.querySelectorAll('#probTable tbody td.rate');

  // 現在の表示モードとソート状態
  let curMode = 'win';
  let sortCol = 'num';    // 'num' | 'mark' | 'prob' | 'ev'（デフォルトは馬番順）
  let sortDir = 'desc';   // 'desc'＝各列の自然順（馬番1→・印◉→・確率高→）／'asc'＝その反転

  const thMark = document.getElementById('th-mark');
  const thNum  = document.getElementById('th-num');

  function headerHTML(){
    // アクティブ列＝濃い▼/▲、非アクティブ列＝薄い▼を常時表示（ソート可能の視覚的示唆）
    const ar = col => sortCol === col
      ? '<span class="sort">' + (sortDir === 'desc' ? '▼' : '▲') + '</span>'
      : '<span class="sort idle">▼</span>';
    thNum.innerHTML  = '馬番' + ar('num');
    thMark.innerHTML = '印' + ar('mark');
    if (!probLocked) {
      thProb.innerHTML = (curMode === 'win' ? '勝利確率' : '複勝確率') + ar('prob');
      thEv.innerHTML = (curMode === 'win' ? '単勝期待値' : '複勝期待値')
        + ar('ev')
        + '<span class="th-live"><span class="live-dot"></span>LIVE</span>';
    }
  }

  // 印の優先順位：◉8＞◎7＞◯6＞▲5＞☆4＞△3＞×2＞無印1＞消0
  // （無印は「判断なし」なので、能動的に切った消より上に置く）
  const MARK_CYCLE = ['','◉','◎','◯','▲','☆','△','×','消'];
  const markPrio = m => m === '消' ? 0 : m === '' ? 1 : 9 - MARK_CYCLE.indexOf(m);

  function sortRows(){
    const tbody = probTable.querySelector('tbody');
    const trs = Array.from(tbody.querySelectorAll('tr'));
    const probKey = tr => {
      const raw = tr.querySelectorAll('td.rate')[0].dataset[curMode] || '';
      const n = parseFloat(raw);
      return Number.isFinite(n) ? n : -Infinity;
    };
    const key = tr => {
      if(sortCol === 'num')  return -parseInt(tr.querySelector('.waku').textContent, 10); // ▼（自然順）＝馬番1→16
      if(sortCol === 'mark') return markPrio(tr.querySelector('.mark-btn').dataset.mark || '');
      const tds = tr.querySelectorAll('td.rate');
      const td = (sortCol === 'prob') ? tds[0] : tds[1];
      const raw = td.dataset[curMode] || '';
      const n = parseFloat(raw);
      return Number.isFinite(n) ? n : -Infinity; // レンジ値は下限で比較（欠損は末尾）
    };
    trs.sort((a,b) => {
      const d = sortDir === 'desc' ? key(b)-key(a) : key(a)-key(b);
      return d || probKey(b)-probKey(a); // 同値（同印）内は確率降順で安定
    });
    trs.forEach(tr => tbody.appendChild(tr));
  }

  function applyProbDiffIcon(td, mode) {
    td.querySelectorAll('.diff').forEach(el => el.remove());
    const diff = mode === 'win' ? td.getAttribute('data-dw') : td.getAttribute('data-df');
    if (diff === 'up') td.insertAdjacentHTML('beforeend', '<i class="diff up">▲</i>');
    else if (diff === 'down') td.insertAdjacentHTML('beforeend', '<i class="diff down">▼</i>');
  }

  function switchMode(mode){
    if (probLocked) return;
    curMode = mode;
    if(mode === 'win'){ tabWin.classList.add('on'); tabFuku.classList.remove('on'); }
    else{ tabFuku.classList.add('on'); tabWin.classList.remove('on'); }
    cells.forEach(td => {
      const isEv = td.classList.contains('ev');
      const raw = td.dataset[mode === 'win' ? 'win' : 'fuku'] || '';
      if (isEv) {
        td.textContent = (raw === '−' || raw === '-') ? '−' : (/%$/.test(raw) ? raw : raw + '%');
        // 妙味チップ: 単勝=data-hw、複勝=data-hf（100%超のみ）
        td.classList.remove('hi','mid','range');
        if(mode === 'win'){
          if(td.dataset.hw === '1') td.classList.add('hi');
        }else{
          if(td.dataset.hf === '1') td.classList.add('hi');
        }
      } else {
        td.textContent = (raw === '−' || raw === '-') ? '−' : raw;
        // 好走確率強調: 勝利(単勝) ≥ 8% data-pw、複勝 ≥ 30% data-pf
        td.classList.remove('hi');
        const pw = td.getAttribute('data-pw');
        const pf = td.getAttribute('data-pf');
        if(mode === 'win'){
          if(pw === '1') td.classList.add('hi');
        }else{
          if(pf === '1') td.classList.add('hi');
        }
        applyProbDiffIcon(td, mode);
      }
    });
    headerHTML(); sortRows();
  }
  tabWin.addEventListener('click',  e => { e.preventDefault(); switchMode('win');  });
  tabFuku.addEventListener('click', e => { e.preventDefault(); switchMode('fuku'); });
  switchMode('win');

  const probSortLockHint = document.getElementById('probSortLockHint');
  function hideProbSortLockHint(){
    if (!probSortLockHint) return;
    probSortLockHint.classList.add('hidden');
    probSortLockHint.setAttribute('hidden', '');
  }
  function isProbSortHintVisible(){
    return probSortLockHint && !probSortLockHint.classList.contains('hidden');
  }
  function toggleProbSortLockHint(anchor){
    if (!probSortLockHint || !anchor) return;
    if (isProbSortHintVisible()) {
      hideProbSortLockHint();
      return;
    }
    const body = anchor.closest('.prob-body');
    if (!body || !probTable) return;
    const br = body.getBoundingClientRect();
    const tr = anchor.closest('tr');
    const hr = (tr || anchor).getBoundingClientRect();
    probSortLockHint.style.top = (hr.bottom - br.top + 6) + 'px';
    probSortLockHint.classList.remove('hidden');
    probSortLockHint.removeAttribute('hidden');
  }

  // 見出しタップでソート（同列タップで昇順⇄降順を切替）
  function toggleSort(col){
    if(sortCol === col){ sortDir = (sortDir === 'desc') ? 'asc' : 'desc'; }
    else{ sortCol = col; sortDir = 'desc'; }
    headerHTML(); sortRows();
  }
  if (probLocked) {
    thProb.addEventListener('click', () => toggleProbSortLockHint(thProb));
    thEv.addEventListener('click', () => toggleProbSortLockHint(thEv));
    if (probSortLockHint) {
      probSortLockHint.addEventListener('click', e => {
        e.preventDefault();
        hideProbSortLockHint();
      });
    }
  } else {
    thProb.classList.add('sortable'); thEv.classList.add('sortable');
    thProb.addEventListener('click', () => toggleSort('prob'));
    thEv.addEventListener('click',  () => toggleSort('ev'));
  }
  thMark.classList.add('sortable');
  thMark.addEventListener('click', () => toggleSort('mark'));
  thNum.classList.add('sortable');
  thNum.addEventListener('click', () => toggleSort('num'));

  // ===== 予想印：タップ順送り／長押しピッカー（localStorage：raceCode + 馬番） =====
  // 印ソート中でも入力直後に行を並べ替えない（指の下で行が動くのを防ぐ。再ソートは見出しタップで）
  const MARK_STORAGE_KEY = 'evm_top_race_marks_v1';
  const currentRaceCode = String(topPageBoot.currentRaceCode || '').trim();
  const validMark = m => MARK_CYCLE.includes(m);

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
  function writeMarkStore(store){
    try {
      localStorage.setItem(MARK_STORAGE_KEY, JSON.stringify(store));
    } catch (e) {}
  }
  function rowUmaban(tr){
    const waku = tr && tr.querySelector('.waku');
    if (!waku) return '';
    const n = parseInt(waku.textContent.trim(), 10);
    return Number.isFinite(n) && n > 0 ? String(n) : '';
  }
  function persistMarkForRow(tr, mark){
    if (!currentRaceCode || !tr) return;
    const uma = rowUmaban(tr);
    if (!uma) return;
    const store = readMarkStore();
    if (!store[currentRaceCode]) store[currentRaceCode] = {};
    if (!mark) delete store[currentRaceCode][uma];
    else store[currentRaceCode][uma] = mark;
    if (Object.keys(store[currentRaceCode]).length === 0) delete store[currentRaceCode];
    writeMarkStore(store);
  }
  function restoreMarksFromStorage(){
    if (!currentRaceCode) return;
    const raceMarks = readMarkStore()[currentRaceCode];
    if (!raceMarks || typeof raceMarks !== 'object') return;
    probTable.querySelectorAll('tbody tr').forEach(tr => {
      const uma = rowUmaban(tr);
      if (!uma || !Object.prototype.hasOwnProperty.call(raceMarks, uma)) return;
      const m = raceMarks[uma];
      if (!validMark(m)) return;
      const btn = tr.querySelector('.mark-btn');
      if (btn) applyMark(btn, m, { persist: false });
    });
  }

  function applyMark(btn, m, options){
    const persist = !options || options.persist !== false;
    btn.dataset.mark = m;
    btn.textContent = m;
    btn.closest('tr').classList.toggle('h-del', m === '消');
    if (persist) persistMarkForRow(btn.closest('tr'), m);
  }
  function setMark(btn, m){
    applyMark(btn, m);
  }
  const msOverlay = document.getElementById('markSheetOverlay');
  const msTitle   = document.getElementById('msTitle');
  let pickerTarget = null, lpTimer = null, lpFired = false;
  function openMarkSheet(btn){
    pickerTarget = btn;
    const name = btn.closest('tr').querySelector('td.name').firstChild.textContent.trim();
    msTitle.innerHTML = '<b>' + name + '</b>の印を選択';
    document.querySelectorAll('#msGrid button').forEach(b =>
      b.classList.toggle('on', (b.dataset.mark || '') === (btn.dataset.mark || '')));
    msOverlay.classList.remove('hidden');
  }
  document.querySelectorAll('#probTable .mark-btn').forEach(btn => {
    btn.addEventListener('contextmenu', e => e.preventDefault());
    btn.addEventListener('pointerdown', () => {
      lpFired = false;
      lpTimer = setTimeout(() => { lpFired = true; openMarkSheet(btn); }, 450);
    });
    ['pointerup','pointerleave','pointercancel'].forEach(ev =>
      btn.addEventListener(ev, () => clearTimeout(lpTimer)));
    btn.addEventListener('click', e => {
      e.preventDefault();
      if(lpFired){ lpFired = false; return; } // 長押し後のclickは無視
      const i = MARK_CYCLE.indexOf(btn.dataset.mark || '');
      setMark(btn, MARK_CYCLE[(i + 1) % MARK_CYCLE.length]);
    });
  });
  document.querySelectorAll('#msGrid button').forEach(b =>
    b.addEventListener('click', () => {
      if(pickerTarget) setMark(pickerTarget, b.dataset.mark || '');
      msOverlay.classList.add('hidden');
    }));
  msOverlay.addEventListener('click', e => { if(e.target === msOverlay) msOverlay.classList.add('hidden'); });

  restoreMarksFromStorage();

  // 結果ビューへ印を同期（馬名キー・表示専用）
  function syncResultMarks(){
    const map = {};
    document.querySelectorAll('#probTable tbody tr').forEach(tr => {
      map[tr.querySelector('td.name').firstChild.textContent.trim()] =
        tr.querySelector('.mark-btn').dataset.mark || '';
    });
    document.querySelectorAll('#viewResult .result-t tbody tr').forEach(tr => {
      const m = map[tr.querySelector('td.name').textContent.trim()] ?? '';
      const sp = tr.querySelector('.r-mark');
      sp.dataset.mark = m;
      sp.textContent = m || '−';
      tr.classList.toggle('h-del', m === '消');
    });
  }

  // 出馬表／結果・払戻し ビュー切替（結果は取得後のみ有効）
  const tabShutsuba = document.getElementById('tab-shutsuba');
  const tabResult   = document.getElementById('tab-result');
  const subTabs     = document.getElementById('subTabs');
  const viewShutsuba= document.getElementById('viewShutsuba');
  const viewResult  = document.getElementById('viewResult');
  const raceUnlockFbtn = document.getElementById('raceUnlockFbtn');
  function showView(v){
    const isRes = (v === 'result');
    tabShutsuba.classList.toggle('on', !isRes);
    tabResult.classList.toggle('on', isRes);
    // 勝利確率／複勝確率は出馬表内のみ機能：結果表示中は減光＋タップ不可
    // ※旧実装の hidden 属性は .mode-btns の display:flex（author CSS）に負けて効かないため class 制御に変更
    subTabs.classList.toggle('disabled', isRes);
    viewShutsuba.hidden = isRes;
    viewResult.hidden = !isRes;
    if (raceUnlockFbtn) raceUnlockFbtn.hidden = isRes;
    const raceUnlockOptsOverlay = document.getElementById('raceUnlockOptsOverlay');
    if (raceUnlockOptsOverlay && isRes) {
      raceUnlockOptsOverlay.classList.add('hidden');
      raceUnlockOptsOverlay.setAttribute('aria-hidden', 'true');
    }
    ['raceUnlockTicketConfirmOverlay', 'raceUnlockPointConfirmOverlay'].forEach(id => {
      const ov = document.getElementById(id);
      if (ov && isRes) {
        ov.classList.add('hidden');
        ov.setAttribute('aria-hidden', 'true');
      }
    });
    if(isRes){
      syncResultMarks(); // 出馬表で入力した予想印を結果ビューに反映
    }
  }
  tabShutsuba.addEventListener('click', e => { e.preventDefault(); showView('shutsuba'); });
  // ※モック確認用：結果・払戻しタップでレース状態も「結果確定」に同期
  //   実装時は結果取得前タップ不可（disabled）のまま
  tabResult.addEventListener('click', e => {
    e.preventDefault();
    if (tabResult.classList.contains('disabled')) return;
    stateIdx = 3; applyState(stateIdx);
    showView('result');
  });

  // 暫定／最終ステータス（モック：バッジタップで切替。実装時はサーバ側状態で固定）
  // 暫定＝初期データ／最終＝発走約30分前にオッズ取得→好走確率を補正し期待値を再計算
  const statusBadge = document.getElementById('statusBadge');
  const statusNote  = document.getElementById('statusNote');
  // レースは「暫定 → 最終 → 発売締切 → 結果確定」の4状態を持つステートマシン
  // 期待値のLIVE更新（5分毎オッズ取得）は 暫定〜締切前 の間のみ稼働
  // ※モック：確率バッジのタップで4状態をローテーション。実装時はサーバ側状態で固定
  const evBadge = document.getElementById('evBadge');
  const evNote  = document.getElementById('evNote');
  const simBtn  = document.getElementById('simBtn');
  const states = [
    { key:'provisional', // 〜発走約30分前（確率バッジは出さない。予告文言のみ）
      prob:{cls:'prov', txt:'', note:'発走約30分前に最終補正されます'},
      ev:{cls:'live', txt:'<span class="live-dot"></span>期待値 LIVE', note:'10:25時点・5分毎更新'},
      tableCls:'provisional',
      btn:{cls:'', txt:'的中確率シミュレーションをする ▶'} },
    { key:'final', // 30分前〜発売締切（2026-10-01確定：好走確率は発走約30分前の最終補正で確定し、以降は変動しない。注記は確定時刻）
      prob:{cls:'final', txt:'確率 最終', note:'10:40確定'},
      ev:{cls:'live', txt:'<span class="live-dot"></span>期待値 LIVE', note:'10:55時点・発走まで5分毎更新'},
      tableCls:'',
      btn:{cls:'', txt:'的中確率シミュレーションをする ▶'} },
    { key:'closed', // 発売締切〜結果確定：数値は最終取得値で凍結
      prob:{cls:'final', txt:'確率 最終', note:'10:40確定'},
      ev:{cls:'closed', txt:'発売締切', note:'最終取得値・11:08時点'},
      tableCls:'closed',
      btn:{cls:'closed', txt:'発売締切（結果待ち）'} },
    { key:'result', // 結果確定後：答え合わせモードへ
      prob:{cls:'final', txt:'確率 最終', note:'10:40確定'},
      ev:{cls:'result', txt:'結果確定', note:''},
      tableCls:'closed',
      btn:{cls:'result', txt:'結果・払戻しを見る ▶'} },
  ];
  let stateIdx = 1; // 初期表示は「最終」
  function applyState(i){
    const st = states[i];
    statusBadge.className = 'status-badge ' + st.prob.cls;
    statusBadge.textContent = st.prob.txt;
    statusBadge.style.display = st.prob.txt ? '' : 'none'; // 補正前はバッジ自体を出さない
    statusNote.textContent = st.prob.note;
    evBadge.className = 'status-badge ' + st.ev.cls;
    evBadge.innerHTML = st.ev.txt;
    evNote.textContent = st.ev.note;
    probTable.className = 'prob-t' + (st.tableCls ? ' ' + st.tableCls : '');
    simBtn.className = 'btn-sim' + (st.btn.cls ? ' ' + st.btn.cls : '');
    simBtn.textContent = st.btn.txt;
    // 結果・払戻しタブは「結果確定」状態でのみ有効
    const isResult = (st.key === 'result');
    const wasDisabled = tabResult.classList.contains('disabled');
    tabResult.classList.toggle('disabled', !isResult);
    const note = document.getElementById('resultNote');
    if(isResult){
      // 取得後：注記を非表示にし「結果・払戻し」1行を縦中央に。テキストは色付きで有効を明示
      // NEWバッジは付けない（到着の合図は1回きりのフラッシュのみ）
      tabResult.classList.add('ready');
      note.hidden = true;
      if(wasDisabled){
        tabResult.classList.remove('flash');
        void tabResult.offsetWidth; // reflow でアニメ再発火
        tabResult.classList.add('flash');
      }
    }else{
      // 取得前：グレー無効＋理由注記
      tabResult.classList.remove('ready');
      note.hidden = false;
      showView('shutsuba');
    }
    simBtn.onclick = isResult ? (e => { e.preventDefault(); showView('result'); }) : null;
    // 更新ボタンは期待値LIVE中（補正前〜最終）のみ表示。締切・結果確定後は凍結のため非表示
    document.getElementById('evRefresh').style.display = (st.ev.cls === 'live') ? '' : 'none';
  }
  const topPage = window.TOP_PAGE || {};
  const serverResultOpen = !!topPage.resultOpen;
  const tabMode = Number(topPage.tabMode) || 0;
  const TAB_SHUTUBA = 1;

  if (serverResultOpen) {
    stateIdx = 3;
  }
  applyState(stateIdx);
  if (serverResultOpen && tabMode !== TAB_SHUTUBA) {
    showView('result');
  }

  // 初期表示：馬番順（1→16・▼）で並べる ※probTable定義後に実行すること
  headerHTML(); sortRows();
  if (serverResultOpen && tabMode !== TAB_SHUTUBA) {
    syncResultMarks();
  }

  statusBadge.addEventListener('click', () => {
    stateIdx = (stateIdx + 1) % states.length;
    applyState(stateIdx);
  });
  // モック確認用：補正前はバッジが無いため、確率の注記タップでも状態ローテできるようにする
  statusNote.style.cursor = 'pointer';
  statusNote.addEventListener('click', () => {
    stateIdx = (stateIdx + 1) % states.length;
    applyState(stateIdx);
  });

  // 手動更新（モック）：⟳タップで最新オッズ取得を再現。
  // 並び順・スクロール位置は維持し、変化した期待値セルだけフラッシュ（5-3原則）
  const evRefresh = document.getElementById('evRefresh');
  evRefresh.addEventListener('click', () => {
    if (probLocked) return;
    evRefresh.classList.add('spin');
    setTimeout(() => evRefresh.classList.remove('spin'), 650);
    const targets = ['ダノンデサイル', 'ジャンタルマンタル'];
    const deltas = [4, -3];
    document.querySelectorAll('#probTable tbody tr').forEach(tr => {
      const name = tr.querySelector('td.name').firstChild.textContent.trim();
      const idx = targets.indexOf(name);
      if(idx < 0) return;
      const td = tr.querySelectorAll('td.rate')[1];
      const next = parseFloat(td.dataset.win) + deltas[idx];
      td.dataset.win = next + '%';
      if(curMode === 'win') td.textContent = next + '%';
      td.classList.remove('flash'); void td.offsetWidth; td.classList.add('flash');
    });
    evNote.textContent = '11:00時点・発走まで5分毎更新';
    evRefresh.classList.remove('avail'); // 取得直後は消灯（実装時は新データ検知で再点灯）
  });

  // 会員状態別CTA（モック確認用スイッチ。実装時はログイン状態で出し分け）
  const ctaPanels = { guest:document.getElementById('cta-guest'), free:document.getElementById('cta-free'), subsc:document.getElementById('cta-subsc') };
  document.querySelectorAll('.demo-switch button[data-state]').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.demo-switch button[data-state]').forEach(b => b.classList.remove('on'));
      btn.classList.add('on');
      Object.entries(ctaPanels).forEach(([k, el]) => { el.hidden = (k !== btn.dataset.state); });
      // 非ログイン時のみライム追従バナーを表示（連動デモ）
      const rb = document.getElementById('regBanner');
      if(rb) rb.classList.toggle('hidden', btn.dataset.state !== 'guest');
    });
  });

  // モック確認用：A2HSバナー再表示（common.js の A2HS 制御をリセット）
  const a2hsReset = document.getElementById('a2hsReset');
  if (a2hsReset) {
    a2hsReset.addEventListener('click', () => {
      try {
        localStorage.removeItem('evm_a2hs_dismissed_at');
        localStorage.removeItem('evm_a2hs_installed');
      } catch (e) {}
      const a2hs = document.getElementById('a2hs');
      if (a2hs) a2hs.hidden = false;
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  // モック確認用：キャンペーンモーダル再生（本体は js/partials/modal.js）
  const modalReplay = document.getElementById('modalReplay');
  if (modalReplay && window.EvmCampaignModal) {
    const demoStateToModal = { guest: 'guest', free: 'free', subsc: 'premium' };
    modalReplay.addEventListener('click', () => {
      const st = document.querySelector('.demo-switch button[data-state].on')?.dataset.state || 'guest';
      window.EvmCampaignModal.openWithAudience(demoStateToModal[st] || 'guest');
    });
  }

  // ナビ「的中実績」バッジ：本日の的中数（実装時はサーバ値。的中確定でリアルタイム加算し、増えた時だけ1回ポップ）
  // モック：25秒後に1件増えた想定でポップを再現
  setTimeout(() => {
    const hb = document.querySelector('.gnav a.hit .hit-badge');
    if(!hb) return;
    hb.textContent = String(+hb.textContent + 1);
    hb.classList.remove('pop'); void hb.offsetWidth; hb.classList.add('pop');
    hb.closest('a').setAttribute('aria-label', '的中実績（本日' + hb.textContent + 'レース的中）');
  }, 25000);

  // 解放追従ボタン：regBanner の実高さ＋隙間を --evm-fbtn-reg-stack に反映（非表示時は 0）
  (function initRaceUnlockFbtnStack() {
    const regBanner = document.getElementById('regBanner');
    const unlockFbtn = document.getElementById('raceUnlockFbtn');
    if (!unlockFbtn) return;
    const root = document.documentElement;
    const GAP_PX = 8;
    const mqPc = window.matchMedia('(min-width:1024px)');

    function syncRaceUnlockFbtnStack() {
      const basePx = mqPc.matches ? 24 : 92;
      root.style.setProperty('--evm-fbtn-base-bottom', basePx + 'px');
      let stackPx = 0;
      if (regBanner && !regBanner.classList.contains('hidden')) {
        const h = regBanner.getBoundingClientRect().height;
        if (h > 0) stackPx = Math.ceil(h) + GAP_PX;
      }
      root.style.setProperty('--evm-fbtn-reg-stack', stackPx + 'px');
    }

    syncRaceUnlockFbtnStack();
    mqPc.addEventListener('change', syncRaceUnlockFbtnStack);
    window.addEventListener('resize', syncRaceUnlockFbtnStack);
    if (regBanner) {
      if (typeof ResizeObserver !== 'undefined') {
        const ro = new ResizeObserver(syncRaceUnlockFbtnStack);
        ro.observe(regBanner);
      }
      const mo = new MutationObserver(syncRaceUnlockFbtnStack);
      mo.observe(regBanner, { attributes: true, attributeFilter: ['class'] });
    }
    window.addEventListener('load', syncRaceUnlockFbtnStack);
  })();

  // 解放方法シート（t2）／チケット・ポイント確認シート
  (function initRaceUnlockSheets() {
    const unlockFbtn = document.getElementById('raceUnlockFbtn');
    const optsOverlay = document.getElementById('raceUnlockOptsOverlay');
    const ticketConfirmOverlay = document.getElementById('raceUnlockTicketConfirmOverlay');
    const pointConfirmOverlay = document.getElementById('raceUnlockPointConfirmOverlay');
    if (!optsOverlay) return;

    const raceLabelOpts = document.getElementById('raceUnlockOptsRace');
    const raceLabelTicketConfirm = document.getElementById('raceUnlockConfirmRace');
    const raceLabelPointConfirm = document.getElementById('raceUnlockPointConfirmRace');
    const optsCloseBtn = document.getElementById('raceUnlockOptsClose');
    const ticketOpenBtn = document.getElementById('raceUnlockTicketOpenConfirm');
    const pointOpenBtn = document.getElementById('raceUnlockPointOpenConfirm');
    const ticketCancelBtn = document.getElementById('raceUnlockTicketConfirmCancel');
    const pointCancelBtn = document.getElementById('raceUnlockPointConfirmCancel');

    function currentRaceLabel() {
      const head = document.querySelector('.prob-body .race-info > b');
      const fromDom = head && head.textContent.trim();
      if (fromDom) return fromDom;
      return (topPageBoot.raceUnlockLabel || '').trim() || '—';
    }

    function syncRaceLabels() {
      const label = currentRaceLabel();
      if (raceLabelOpts) raceLabelOpts.textContent = label;
      if (raceLabelTicketConfirm) raceLabelTicketConfirm.textContent = label;
      if (raceLabelPointConfirm) raceLabelPointConfirm.textContent = label;
    }

    function closeAllConfirmSheets() {
      [ticketConfirmOverlay, pointConfirmOverlay].forEach(ov => {
        if (!ov) return;
        ov.classList.add('hidden');
        ov.setAttribute('aria-hidden', 'true');
      });
    }

    function openOptsSheet() {
      syncRaceLabels();
      closeAllConfirmSheets();
      optsOverlay.classList.remove('hidden');
      optsOverlay.setAttribute('aria-hidden', 'false');
    }

    function closeOptsSheet() {
      optsOverlay.classList.add('hidden');
      optsOverlay.setAttribute('aria-hidden', 'true');
    }

    function openConfirmSheet(overlay) {
      syncRaceLabels();
      closeOptsSheet();
      closeAllConfirmSheets();
      if (!overlay) return;
      overlay.classList.remove('hidden');
      overlay.setAttribute('aria-hidden', 'false');
    }

    function closeConfirmSheet(overlay) {
      if (!overlay) return;
      overlay.classList.add('hidden');
      overlay.setAttribute('aria-hidden', 'true');
    }

    function wireConfirmOverlay(overlay, cancelBtn) {
      if (cancelBtn) cancelBtn.addEventListener('click', () => closeConfirmSheet(overlay));
      if (overlay) {
        overlay.addEventListener('click', e => {
          if (e.target === overlay) closeConfirmSheet(overlay);
        });
      }
    }

    if (unlockFbtn) {
      unlockFbtn.addEventListener('click', openOptsSheet);
      unlockFbtn.addEventListener('keydown', e => {
        if (e.key !== 'Enter' && e.key !== ' ') return;
        e.preventDefault();
        openOptsSheet();
      });
    }
    if (optsCloseBtn) optsCloseBtn.addEventListener('click', closeOptsSheet);
    optsOverlay.addEventListener('click', e => {
      if (e.target === optsOverlay) closeOptsSheet();
    });
    if (ticketOpenBtn) {
      ticketOpenBtn.addEventListener('click', () => openConfirmSheet(ticketConfirmOverlay));
    }
    if (pointOpenBtn) {
      pointOpenBtn.addEventListener('click', () => openConfirmSheet(pointConfirmOverlay));
    }
    wireConfirmOverlay(ticketConfirmOverlay, ticketCancelBtn);
    wireConfirmOverlay(pointConfirmOverlay, pointCancelBtn);

    const subLink = document.getElementById('raceUnlockSubLink');
    if (subLink) {
      subLink.addEventListener('click', e => {
        if (subLink.getAttribute('href') === '#') e.preventDefault();
      });
    }

  })();

})();

/* =========================================================
   TOP：アンバサダー枠（2026-10-01）
   実装時：AMBASSADORS はアンバサダーページ（P21）と同じデータ（管理画面で登録・表示順どおり）
   ========================================================= */
function mockIcon(kind, c1, c2, txt){
  let inner = '';
  if(kind === 'person'){
    inner = `<circle cx="50" cy="41" r="17" fill="${c2}"/><ellipse cx="50" cy="96" rx="33" ry="27" fill="${c2}"/>`;
  }else if(kind === 'mono'){
    inner = `<text x="50" y="50" dy=".36em" text-anchor="middle" font-family="Helvetica,Arial,sans-serif" font-weight="900" font-size="${txt.length > 1 ? 34 : 46}" fill="${c2}">${txt}</text>`;
  }else if(kind === 'stripes'){
    inner = [0,1,2,3,4,5].map(i => `<rect x="${-40 + i * 26}" y="-20" width="12" height="160" fill="${c2}" transform="rotate(30 50 50)"/>`).join('');
  }else if(kind === 'target'){
    inner = `<circle cx="50" cy="50" r="30" fill="none" stroke="${c2}" stroke-width="7"/><circle cx="50" cy="50" r="15" fill="none" stroke="${c2}" stroke-width="7"/><circle cx="50" cy="50" r="4" fill="${c2}"/>`;
  }else if(kind === 'shoe'){
    inner = `<path d="M30 30 v18 a20 20 0 0 0 40 0 v-18" fill="none" stroke="${c2}" stroke-width="10" stroke-linecap="round"/><circle cx="34" cy="42" r="2.6" fill="${c1}"/><circle cx="66" cy="42" r="2.6" fill="${c1}"/>`;
  }else if(kind === 'logo'){
    inner = `<path d="M50 18 L80 50 L50 82 L20 50 Z" fill="${c2}"/><path d="M50 34 L66 50 L50 66 L34 50 Z" fill="${c1}"/>`;
  }
  const bg = kind === 'person'
    ? `<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="${c1}"/><stop offset="1" stop-color="${txt || c1}"/></linearGradient></defs><rect width="100" height="100" fill="url(#g)"/>`
    : `<rect width="100" height="100" fill="${c1}"/>`;
  return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">${bg}${inner}</svg>`);
}

const AMB_OFFICIAL_ICON = mockIcon('logo', '#0d2b52', '#00c98d');
const AMBASSADORS = [
  {name:'うまログ太郎',     x:'umalog_taro',      tags:['中央競馬','穴馬'],         desc:'人気薄の激走パターンを毎週分析。Evalの確率と人気の“ズレ”から狙える穴馬をポストしています。',  icon:mockIcon('person', '#ff9a5a', '#fff3e6', '#e0485e')},
  {name:'Kei｜地方競馬',    x:'kei_chiho',        tags:['地方競馬','ナイター'],     desc:'南関東を中心に地方競馬を毎日チェック。平日の買い目の組み立て方を発信中。',                      icon:mockIcon('mono',   '#14233d', '#5fb4ff', 'K')},
  {name:'血統メモ',         x:'kettou_memo',      tags:['血統','中央競馬'],         desc:'血統×コース適性の視点から、確率上位馬の“裏付け”を解説します。',                                  icon:mockIcon('stripes','#2b1d3f', '#a77bff')},
  {name:'みお🐴',           x:'mio_keiba',        tags:['パドック','初心者向け'],   desc:'競馬歴2年。パドック写真と一緒に、初心者目線でEvalの使い方を紹介しています。',                  icon:mockIcon('person', '#ffd1dc', '#ffffff', '#ff8fb1')},
  {name:'WIN5職人',         x:'win5_shokunin',    tags:['WIN5'],                    desc:'毎週日曜はWIN5一本勝負。点数を抑えた買い方と、シミュレーションの活用例をポスト。',                icon:mockIcon('target', '#0f2a22', '#c8f31d')},
  {name:'データ馬場',       x:'data_baba',        tags:['データ分析','回収率'],     desc:'馬場状態と確率の関係を数字で検証。長期の回収率レポートを月1回まとめています。',                  icon:mockIcon('mono',   '#f3f5f8', '#0b0c10', 'DB')},
  {name:'ナイター大井',     x:'night_ooi',        tags:['地方競馬','ナイター'],     desc:'仕事帰りの大井ナイター専門。発走前の最終確率チェックをリアルタイムで共有。',                      icon:mockIcon('shoe',   '#101a3a', '#f0c44a')},
  {name:'さくら｜一口馬主', x:'sakura_hitokuchi', tags:['一口馬主','POG'],          desc:'出資馬の応援が中心。新馬戦・未勝利戦の確率の見方をやさしく解説しています。',                    icon:mockIcon('person', '#7fd6c2', '#f4fffb', '#2f8f9d')},
  {name:'ハル@回収率重視の三連単フォーメーション研究所', x:'haru_roi_sanrentan_lab', tags:['回収率','3連単','データ分析'], desc:'3連単フォーメーションの点数配分を研究。的中率より回収率を重視した組み方を発信。', icon:mockIcon('mono',   '#e6394f', '#ffffff', 'H')},
  {name:'ゆうき｜POG',      x:'yuki_pog',         tags:['POG','血統'],              desc:'2歳馬の評価とPOG指名馬の追跡。デビュー前後の確率推移をまとめています。',                        icon:mockIcon('person', '#5b8def', '#eaf1ff', '#283a8f')}
];
(function renderAmbStrip(){
  const PC_MAX = 5; // PC右サイドに出す人数
  const esc = s => String(s).replace(/[&<>"]/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[m]));
  const page = '/pages/ambassadors';
  const items = AMBASSADORS.map((a, i) => `
    <li${i >= PC_MAX ? ' class="pc-off"' : ''}><a href="${page}#amb-${encodeURIComponent(a.x)}" title="${esc(a.name)}">
      <span class="av"><img src="${a.icon}" alt="" loading="lazy"></span>
      <span class="nm">${esc(a.name)}</span>
      <span class="tg">${esc((a.tags || [])[0] || '')}</span>
    </a></li>`).join('');
  const rest = Math.max(0, AMBASSADORS.length - PC_MAX);
  const more = `<li class="more"><a href="${page}"><span class="av">›</span><span class="nm" data-sp="一覧" data-pc="${rest ? `他${rest}名を見る ›` : '一覧を見る ›'}"></span></a></li>`;
  const ul = document.getElementById('ambStrip');
  ul.innerHTML = items + more;
  const lbl = ul.querySelector('.more .nm');
  const mq = window.matchMedia('(min-width:1024px)');
  const setLbl = () => lbl.textContent = mq.matches ? lbl.dataset.pc : lbl.dataset.sp;
  setLbl();
  mq.addEventListener('change', setLbl);
})();

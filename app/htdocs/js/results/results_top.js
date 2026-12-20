/**
 * P5 的中実績（日別パネル・レース行は Smarty 描画）
 */
(function () {
  'use strict';

  const TYPE_LABEL = { uma: '馬連', utan: '馬単', sanpuku: '3連複', santan: '3連単' };
  const AREA_LABEL = { jra: '中央', local: '地方' };
  const pageCfg = window.RESULTS_PAGE || {};
  const NOW_LABEL = pageCfg.nowLabel || '';
  const NEW_WINDOW_MIN = pageCfg.newWindowMin || 180;

  let scope = 'total';

  function nowMinutes() {
    const m = /^(\d{1,2}):(\d{2})$/.exec(NOW_LABEL);
    if (!m) return null;
    return parseInt(m[1], 10) * 60 + parseInt(m[2], 10);
  }

  function toMin(t) {
    const m = /^(\d{1,2}):(\d{2})$/.exec(t || '');
    if (!m) return 0;
    return parseInt(m[1], 10) * 60 + parseInt(m[2], 10);
  }

  function activePanel() {
    return document.querySelector('.results-day-panel:not([hidden])');
  }

  function parseStats(panel) {
    try {
      return JSON.parse(panel.dataset.stats || '{}');
    } catch (e) {
      return {};
    }
  }

  function renderStats(panel) {
    const statsMap = parseStats(panel);
    const st = statsMap[scope] || { n: 0, sched: 0, pair: 0, trio: 0, man: 0, pct_pair: 0, pct_trio: 0 };
    const isToday = panel.dataset.isToday === '1';
    const displayDate = panel.dataset.displayDate || '';
    const scopeName = scope === 'total' ? '総合' : scope === 'jra' ? '中央' : '地方';
    const n = st.n || 0;
    const sched = st.sched || 0;

    document.getElementById('sumTitle').textContent = `${displayDate}の${scopeName}サマリー`;
    document.getElementById('sumState').innerHTML = isToday
      ? `<span class="live-mk">開催中</span><span>${NOW_LABEL} 更新</span>
         <span class="rf-btn glow" id="rfBtn" title="手動更新（新データがある時のみ点灯）">
           <svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v5h-5"/></svg>
         </span>`
      : '<span>確定</span>';

    const rf = document.getElementById('rfBtn');
    if (rf && !rf.dataset.bound) {
      rf.dataset.bound = '1';
      rf.addEventListener('click', () => {
        rf.classList.add('spin');
        rf.classList.remove('glow');
        setTimeout(() => rf.classList.remove('spin'), 650);
      });
    }

    const grid = document.getElementById('statGrid');
    if (!sched) {
      grid.innerHTML =
        `<div class="stat" style="grid-column:1/-1;"><p class="s-name">${scope === 'jra' ? '中央' : scope === 'local' ? '地方' : ''}開催なし</p>
          <p class="s-sub">この日の${scope === 'jra' ? '中央競馬の' : ''}的中データはありません</p></div>`;
      return;
    }

    const denom = isToday ? `<small>/消化${n}R</small>` : `<small>/${n}R</small>`;
    const bestYen = st.best_yen;
    const bestHot = bestYen && bestYen >= 50000;
    grid.innerHTML = `
      <div class="stat"><p class="s-name">馬連・馬単 的中</p>
        <p class="s-rate">${st.pair}${denom}</p>
        <p class="s-sub">的中率 ${st.pct_pair}%${isToday ? `（掲載${sched}R）` : ''}</p></div>
      <div class="stat"><p class="s-name">3連複・3連単 的中</p>
        <p class="s-rate">${st.trio}${denom}</p>
        <p class="s-sub">的中率 ${st.pct_trio}%</p></div>
      <div class="stat"><p class="s-name">${isToday ? 'ここまでの' : ''}最高払戻</p>
        <p class="s-rate${bestHot ? ' hot' : ''}">${bestYen ? bestYen.toLocaleString() : '−'}<small>${bestYen ? '円' : ''}</small></p>
        <p class="s-sub">${bestYen ? `${st.best_type}・${st.best_race}` : '的中待ち'}</p></div>
      <div class="stat"><p class="s-name">万馬券的中（1万円以上）</p>
        <p class="s-rate${st.man ? ' hot' : ''}">${st.man}<small>本</small></p>
        <p class="s-sub">100円あたり払戻1万円以上</p></div>`;
  }

  function applyScopeAndNew(panel) {
    if (!panel) return;
    const nowMin = nowMinutes();
    const isToday = panel.dataset.isToday === '1';

    panel.querySelectorAll('li[data-area]').forEach((li) => {
      const showArea = scope === 'total' || li.dataset.area === scope;
      li.hidden = !showArea;
      const areaEl = li.querySelector('.rr-area');
      if (areaEl) {
        areaEl.hidden = scope !== 'total';
      }

      if (isToday && nowMin !== null) {
        const hasso = li.dataset.hasso || '';
        const diff = nowMin - toMin(hasso);
        const nw = li.querySelector('.rr-new');
        if (nw) {
          const showNew = diff >= 0 && diff <= NEW_WINDOW_MIN;
          nw.hidden = !showNew;
        }
      }
    });

    const visibleRows = [...panel.querySelectorAll('li[data-area]')].filter((li) => !li.hidden);
    const empty = panel.querySelector('.results-empty');
    if (empty) {
      empty.hidden = visibleRows.length > 0;
    }
  }

  function renderListMeta(panel) {
    const displayDate = panel.dataset.displayDate || '';
    const isToday = panel.dataset.isToday === '1';
    document.getElementById('listTitle').textContent = `${displayDate}の的中レース`;
    document.getElementById('listNote').innerHTML = isToday
      ? '※ 本日の的中はレース確定ごとに反映されます（発走から約3時間は<b style="color:#00c98d;">NEW</b>表示）。<b style="color:#ff6b7d;">的中</b>＝全的中レース／<b style="color:#e8b52a;">万馬券</b>＝払戻1万円以上（100円あたり。該当の配当は赤地で表示）。⟳は新データがある時のみ点灯します。レース行タップでその場に結果（1〜3着・Eval確率順位・払戻）を表示します。'
      : '※ 過去日の実績は全レース終了後に確定済みで、以後変動しません。<b style="color:#ff6b7d;">的中</b>＝全的中レース／<b style="color:#e8b52a;">万馬券</b>＝払戻1万円以上（100円あたり。該当の配当は赤地で表示）。レース行タップでその場に結果を表示、フッターから該当日の確定ランキングへ移動できます。';
  }

  function refresh() {
    const panel = activePanel();
    if (!panel) return;
    renderStats(panel);
    applyScopeAndNew(panel);
    renderListMeta(panel);
  }

  /* ===== 結果ハーフモーダル（1〜3着は PHP が data-finish に載せた DB 値） ===== */
  function parseFinishAnchor(a) {
    try {
      return JSON.parse(a.dataset.finish || '{}');
    } catch (e) {
      return {};
    }
  }

  function sheetNoteFromFinish(fin) {
    const inTop6 = fin.filter((f) => f.ev > 0 && f.ev <= 6).length;
    if (inTop6 >= 3) {
      return '<b>1〜3着すべてEval好走確率上位6頭内</b>。4券種すべて的中しました。';
    }
    if (inTop6 >= 2) {
      return '<b>1・2着がEval好走確率上位6頭内</b>。馬連・馬単が的中しました。';
    }
    return '的中レースの結果です。詳細はTOPの結果・払戻しをご確認ください。';
  }

  function payFromAnchor(a) {
    const pay = {};
    a.querySelectorAll('.rr-chip[data-pay-key]').forEach((chip) => {
      pay[chip.dataset.payKey] = parseInt(chip.dataset.payYen, 10) || 0;
    });
    return pay;
  }

  function openSheet(panel, a) {
    const displayDate = panel.dataset.displayDate || '';
    const place = a.dataset.racePlace;
    const rno = a.dataset.raceNum;
    const name = a.dataset.raceName;
    const time = a.dataset.raceHasso;
    const pay = payFromAnchor(a);
    const finishPack = parseFinishAnchor(a);
    const fin = Array.isArray(finishPack.fin) ? finishPack.fin : [];
    const chips = Object.keys(TYPE_LABEL).filter((t) => pay[t]).map((t) =>
      `<span class="rr-chip${pay[t] >= 10000 ? ' man' : ''}"><span class="k">${TYPE_LABEL[t]}</span>${pay[t].toLocaleString()}円</span>`
    ).join('');
    const topHref = a.dataset.hrefTop || '/';

    const finBlock = fin.length
      ? `<ul class="sh-fin">${fin.map((f) => `
      <li>
        <span class="pos-b p${f.pos}">${f.pos}</span>
        <span class="sh-umaban">${f.umaban}</span>
        <span class="sh-horse">${f.name}</span>
        <span class="sh-ev${f.ev > 0 && f.ev <= 6 ? '' : ' out'}">Eval ${f.ev}位</span>
        <span class="sh-pop">${f.pop > 0 ? `${f.pop}番人気` : '−'}</span>
      </li>`).join('')}
    </ul>
    <p class="sh-note">${sheetNoteFromFinish(fin)}</p>`
      : '<p class="sh-note">着順データはまだ取得できません（レース確定前、または DB 未反映の可能性があります）。</p>';

    document.getElementById('sheet').innerHTML = `
    <div class="grip"></div>
    <div class="sh-head">
      <span class="sh-race">${place}${rno}R</span>
      <span class="sh-name">${name}</span>
      <span class="sh-time">${displayDate} ${time}発走</span>
      <span class="sh-close" id="shClose">✕</span>
    </div>
    <p class="sh-sec">レース結果（1〜3着）</p>
    ${finBlock}
    <p class="sh-sec">的中と払戻（各100円）</p>
    <span class="rr-types">${chips}</span>
    <a class="sh-cta" href="${topHref}">このレースの結果・払戻しをすべて見る <span class="ar">›</span></a>`;
    document.getElementById('sheetOv').classList.add('show');
    document.getElementById('shClose').addEventListener('click', closeSheet);
  }

  function closeSheet() {
    document.getElementById('sheetOv').classList.remove('show');
  }

  document.getElementById('sheetOv').addEventListener('click', (e) => {
    if (e.target === e.currentTarget) closeSheet();
  });

  document.querySelectorAll('.c-tabs a[data-scope]').forEach((t) => t.addEventListener('click', (e) => {
    e.preventDefault();
    if (t.style.pointerEvents === 'none') return;
    scope = t.dataset.scope;
    document.querySelectorAll('.c-tabs a[data-scope]').forEach((x) => x.classList.toggle('on', x === t));
    refresh();
  }));

  const dateNav = document.getElementById('dateNav');
  if (dateNav) {
    dateNav.addEventListener('click', (e) => {
      const chip = e.target.closest('.date-chip');
      if (!chip) return;
      e.preventDefault();
      const code = chip.dataset.kaisaiDay;
      dateNav.querySelectorAll('.date-chip').forEach((c) => c.classList.toggle('on', c === chip));
      document.querySelectorAll('.results-day-panel').forEach((p) => {
        p.hidden = p.dataset.kaisaiDay !== code;
      });
      refresh();
      if (chip) {
        dateNav.scrollLeft = (chip.offsetLeft - dateNav.offsetLeft) + chip.offsetWidth - dateNav.clientWidth + 12;
      }
    });
  }

  document.querySelectorAll('.results-day-panel').forEach((panel) => {
    panel.addEventListener('click', (e) => {
      const a = e.target.closest('.race-row');
      if (!a) return;
      e.preventDefault();
      openSheet(panel, a);
    });
  });

  refresh();
})();
{* P14/P15/P16 トピックス・速報・お知らせ一覧 *}
{extends file="layout/base.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/topics/topics.css">
{/block}

{block name="content"}
    <div class="pc-wrap pc-topics" data-initial-tab="{$topics_tab|escape}">

    <!-- ===== 一覧ビュー ===== -->
    <div id="listView">
        <div class="page-head">
            <h1 id="pageTitle">トピックス</h1>
            <span class="en" id="pageEn">TOPICS</span>
        </div>
        <div class="c-tabs">
            <a href="#" class="on" data-tab="topics">トピックス</a>
            <a href="#" data-tab="flash">速報</a>
            <a href="#" data-tab="info">お知らせ</a>
        </div>

    <!-- トピックス：カテゴリ絞り込み＋記事カード -->
        <!-- トピックス：カテゴリ絞り込み＋記事カード -->
          <div id="tabTopics">
            <div class="cat-row" id="catRow">
              <button type="button" class="cat-chip on" data-c="すべて">すべて</button>
              <button type="button" class="cat-chip" data-c="WIN5攻略">WIN5攻略</button>
              <button type="button" class="cat-chip" data-c="危険な人気馬">危険な人気馬</button>
              <button type="button" class="cat-chip" data-c="ラップ分析">ラップ分析</button>
              <button type="button" class="cat-chip" data-c="馬具情報">馬具情報</button>
              <button type="button" class="cat-chip" data-c="コラム">コラム</button>
              <button type="button" class="cat-chip" data-c="ニュース">ニュース</button>
            </div>
            <ul class="card-list" id="topicsList">

            {foreach $TopicsInfos as $items}
                <li class="card">
                    <a href="/topics/topics_detail?id={$items["id"]}">
                        {*
                        <div class="thumb th-navy">
                            WIN5
                            <br>
                            確率構成
                        </div>
                        *}
                        <div class="thumb">
                            <img src="{$items["hero_image"]}" alt="{$items["hero_image_alt"]}" width="100%">
                        </div>
                        <div class="body">
                            <h3>{$items["title"]|escape}</h3>
                            <div class="meta">
                                <span class="b-cat">{$items["category"]}</span>{$items["start_at"]|date_format:'Y-m-d H:i'}
                                <span class="b-new">NEW</span>
                                {* <span class="like">♡ 34</span> *}
                            </div>
                        </div>
                    </a>
                </li>
            {/foreach}

            </ul>
            <!--<a href="#" class="read-more">もっと見る ▼</a>-->
          </div>

    <!-- 速報：画像なし・日付グルーピング -->
        <div id="tabFlash" hidden>

           {foreach $NewsInfos as $items name="news_loop"}
           {if $smarty.foreach.news_loop.iteration <= 2}
            <div class="f-date">{$items["display_date"]}</div>
                <ul class="f-list">
                    {foreach $items["info"] as $key => $value}
                    <li>
                        <a href="/?rc={$value->title|substr:0:16}" class="f-item">
                            <span class="f-type hit">的中</span><!--情報に場合はclass に info、win5など-->
                            <span class="f-txt">{$value->content}</span>
                            <span class="f-time">{$value->start_at|date_format:'H:i'}</span>
                        </a>
                    </li>
                    {/foreach}
                </ul>
            {/if}
            {/foreach}
            <!--<a href="#" class="read-more">もっと見る ▼</a>-->

        </div>


    <!-- お知らせ：テキスト中心・重要ピン留め -->
        <div id="tabInfo" hidden>

            {*重要時のピン止め最優先おしらせがあった場合}
                {*
                <a class="n-pinned" href="/topics/info_detail?id=101">
                    <div class="np-head">
                        <span class="np-lbl">重要</span>
                        <span class="np-title">【7/28未明】システムメンテナンスのお知らせ（1:00〜5:00は全機能停止）</span>
                    </div>
                    <p class="np-date">2026-07-21</p>
                </a>
                *}
    
            <ul class="info-list">
                {foreach $Infos as $items}
                    <li>
                        <a href="/topics/info_detail?id={$items->id}">
                            <span class="n-lbl"></span><!--機能/News/Info-->
                            <span class="i-txt">{$items->title}</span>
                            <span class="date">{$items->start_at|date_format:'m/d'}</span>
                       </a>
                    </li>
                {/foreach}
            </ul>
            <!--<a href="#" class="read-more">もっと見る ▼</a>-->
        </div>

    </div>
{/block}

{block name="scripts"}
    <!--<script src="/js/topics/topics_common.js"></script>-->
    <!--<script src="/js/topics/topics_top.js"></script>-->
    <script>
    /* タブ切替とカテゴリ絞り込み。topics_top.js から抜き出し。EvmTopics には依存しない。 */
    (function () {
        'use strict';

        var TAB_META = {
            topics: ['トピックス', 'TOPICS'],
            flash: ['速報', 'FLASH'],
            info: ['お知らせ', 'INFORMATION']
        };

        var wrap = document.querySelector('.pc-wrap.pc-topics[data-initial-tab]');
        if (!wrap) return;

        var curTab = wrap.getAttribute('data-initial-tab') || 'topics';
        if (!TAB_META[curTab]) curTab = 'topics';
        var curCat = 'すべて';
        var topicsList = document.getElementById('topicsList');
        var allCards = topicsList ? Array.prototype.slice.call(topicsList.querySelectorAll('.card')) : [];

        function setTab(tab) {
            if (!TAB_META[tab]) tab = 'topics';
            curTab = tab;
            document.querySelectorAll('.c-tabs a').forEach(function (x) {
                x.classList.toggle('on', x.dataset.tab === tab);
            });
            var tabTopics = document.getElementById('tabTopics');
            var tabFlash = document.getElementById('tabFlash');
            var tabInfo = document.getElementById('tabInfo');
            if (tabTopics) tabTopics.hidden = tab !== 'topics';
            if (tabFlash) tabFlash.hidden = tab !== 'flash';
            if (tabInfo) tabInfo.hidden = tab !== 'info';
            var meta = TAB_META[tab];
            var pageTitle = document.getElementById('pageTitle');
            var pageEn = document.getElementById('pageEn');
            if (pageTitle && meta) pageTitle.textContent = meta[0];
            if (pageEn && meta) pageEn.textContent = meta[1];
        }

        function cardCat(card) {
            var catEl = card.querySelector('.b-cat');
            return catEl ? catEl.textContent.trim() : '';
        }

        function setCat(cat) {
            curCat = cat || 'すべて';
            document.querySelectorAll('#catRow .cat-chip').forEach(function (b) {
                b.classList.toggle('on', b.dataset.c === curCat);
            });
            if (!topicsList) return;
            topicsList.innerHTML = '';
            allCards.forEach(function (card) {
                if (curCat === 'すべて' || cardCat(card) === curCat) {
                    topicsList.appendChild(card);
                }
            });
        }

        document.querySelectorAll('.c-tabs a').forEach(function (t) {
            t.addEventListener('click', function (e) {
                e.preventDefault();
                setTab(t.dataset.tab);
            });
        });

        document.querySelectorAll('#catRow .cat-chip').forEach(function (b) {
            b.addEventListener('click', function () {
                setCat(b.dataset.c);
            });
        });

        setTab(curTab);
        setCat(curCat);
    })();
    </script>

{/block}

{* P6 本日の好走確率ランキング *}
{extends file="layout/base.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/ranking/eval_ranking.css?v=20261222a">
{/block}

{block name="content"}
    <div class="pc-wrap pc-ranking pc-grid">

        <div class="g-full">
            <div class="page-head">
                <h1>本日の好走確率ランキング</h1>
                <span class="en">TODAY'S PROBABILITY RANKING</span>
                <p class="lead">本日の全出走馬を好走確率順に掲載するデイリーページ。発走後も馬は残り、着順が流れ込みます（答え合わせ表）。行タップで出馬表（発走後は結果・払戻し）へ移動できます。</p>
            </div>

            <div class="day-nav" id="dayNav">
                {foreach from=$kaisai_date_list item=tab}
                    <button type="button"
                            class="dn-tab{if $tab.is_active} on{/if}"
                            data-date-code="{$tab.date_code|escape}">
                        {$tab.display_date|escape}{$tab.date_suffix|escape}
                    </button>
                {/foreach}
            </div>

            <div class="filter">
                <div class="f-row"><span class="f-lbl">対象</span>
                    <button type="button" class="chip on" data-area="all">すべて</button>
                    <button type="button" class="chip" data-area="jra">中央</button>
                    <button type="button" class="chip is-off" data-area="local" disabled>地方</button>
                </div>
                <div class="f-row"><span class="f-lbl">指標</span>
                    <button type="button" class="chip on" data-mode="win">勝利確率</button>
                    <button type="button" class="chip" data-mode="fuku">複勝確率</button>
                </div>
            </div>
        </div>

        {foreach from=$ranking_days item=day}
        <div class="rk-day-panel"{if !$day.is_active} hidden{/if}
             data-date-code="{$day.date_code|escape}">
            <div class="g-side">
                <div class="day-sum">
                    <span class="ds-lbl">
                        {if $day.is_archive}<span class="fixed">確定</span>{$day.display_date|escape}の成績{else}本日ここまでの成績{/if}
                        （掲載{$day.stats.total|escape}頭中・終了{$day.stats.finished|escape}頭）
                    </span>
                    <span class="ds-item"><span class="ds-dot d1">1</span>{$day.stats.c1|escape}</span>
                    <span class="ds-item"><span class="ds-dot d2">2</span>{$day.stats.c2|escape}</span>
                    <span class="ds-item"><span class="ds-dot d3">3</span>{$day.stats.c3|escape}</span>
                    <span class="ds-rate">3着内率 {$day.stats.rate|escape}%<small>終了分</small></span>
                </div>
                <p class="sum-note"{if $day.is_archive} hidden{/if}>※ 圏内は発走前の確率変動で入れ替わることがあります（NEW＝新規ランクイン）。成績は<b>各レースの発走時点で圏内だった馬</b>のみで集計し、発走後に遡って変動しません。</p>
                <p class="arc-open"{if !$day.is_archive} hidden{/if}>✓ 過去のランキングは確定版として全公開中（会員登録不要で全て見られます）</p>
                {if $day.is_today}
                    <p class="update-note rk-day-update"><span class="live-dot"></span>15:15時点　<span class="lg-fin">最終</span>＝発走約30分前の最終補正で確定</p>
                {elseif $day.is_archive}
                    <p class="update-note rk-day-update">確定版：全レース終了時の最終確率・結果・期待値で凍結（以後更新されません）</p>
                {/if}
            </div>

            <div class="g-main rk-lists">
                {foreach from=$day.list_variants item=variant}
                <ul class="rk-list"
                    data-mode="{$variant.mode|escape}"
                    data-area="{$variant.area|escape}"
                    {if !$variant.is_default}hidden{/if}>
                    {if $variant.rows|@count > 0}
                        {foreach from=$variant.rows item=row}
                            {include file="ranking/eval_ranking_row.tpl" list_mode=$variant.mode}
                        {/foreach}
                    {elseif !$day.has_prob_data && !$day.is_archive}
                        <li class="rk-empty">好走確率は開催前日18:00ごろに公開予定です</li>
                    {else}
                        <li class="rk-empty">この条件の掲載データはありません</li>
                    {/if}
                </ul>
                {/foreach}
                {* <p class="rk-note">{$day.note|escape}</p> *}

                {if $day.cta}
                <div class="rk-cta {$day.cta.cls|escape}">
                    <p class="c-lead">{$day.cta.lead nofilter}</p>
                    <p class="c-sub">{$day.cta.sub|escape}</p>
                    <a class="c-btn" href="{$day.cta.href|escape}">{$day.cta.btn|escape}</a>
                </div>
                {/if}
            </div>
        </div>
        {/foreach}

    </div>
{/block}

{block name="scripts"}
    <script src="/js/ranking/eval_ranking.js?v=20261224"></script>
{/block}
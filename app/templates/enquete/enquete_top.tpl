{* P9 アンケート一覧（$EnqueteList を Smarty 描画。回答数・回答済み・画像は未連携） *}
{extends file="layout/base.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/enquete/enquete.css">
{/block}

{block name="content"}
    <div class="pc-wrap pc-survey">

        <div class="page-head">
            <h1>アンケート</h1>
            <span class="en">SURVEY</span>
            <p class="lead">回答すると<b>🎁ポイント</b>がもらえます。あなたの声がEval MODEを育てます。</p>
        </div>
        <div class="c-tabs">
            <a href="#" class="on" data-tab="open">開催中</a>
            <a href="#" data-tab="closed">終了・結果</a>
        </div>

        {assign var=open_count value=0}
        {assign var=closed_count value=0}
        {foreach from=$EnqueteList|default:[] item=enc}
            {if $enc->status|default:'' == 'open' && ($enc->qq_end|default:0) == 0}
                {assign var=open_count value=$open_count+1}
            {elseif $enc->status|default:'' == 'closing' || ($enc->qq_end|default:0) == 1}
                {assign var=closed_count value=$closed_count+1}
            {/if}
        {/foreach}

        <div class="sv-list" id="svListOpen">
            {foreach from=$EnqueteList|default:[] item=enc}
                {if $enc->status|default:'' == 'open' && ($enc->qq_end|default:0) == 0}
            <a class="sv-card" href="/enquete/enquete_detail?id={$enc->id|escape:url}">
                <div class="sv-head">
                    <span class="sv-title">{$enc->title|escape}</span>
                    <span class="sv-pt">🎁{$enc->score|default:0|escape}pt</span>
                </div>
                <div class="sv-meta">
                    <span class="st new">未回答</span>
                    {if $enc->end_text|default:'' != ''}
                    <span>{$enc->end_text|escape}まで</span>
                    {/if}
                </div>
            </a>
                {/if}
            {/foreach}
            {if $open_count == 0}
            <p class="sv-empty" style="padding:20px 12px;font-size:12px;color:var(--text-sub);">開催中のアンケートはありません。</p>
            {/if}
        </div>

        <div class="sv-list" id="svListClosed" hidden>
            {foreach from=$EnqueteList|default:[] item=enc}
                {if $enc->status|default:'' == 'closing' || ($enc->qq_end|default:0) == 1}
            <div class="sv-card">
                <div class="sv-head">
                    <span class="sv-title">{$enc->title|escape}</span>
                    <span class="sv-pt">🎁{$enc->score|default:0|escape}pt</span>
                </div>
                <div class="sv-meta">
                    {if ($enc->publish|default:0) == 1}
                    <span class="st result">結果を見る</span>
                    {else}
                    <span class="st end">終了</span>
                    {/if}
                    {if $enc->end_text|default:'' != ''}
                    <span>{$enc->end_text|escape} 終了</span>
                    {/if}
                </div>
            </div>
                {/if}
            {/foreach}
            {if $closed_count == 0}
            <p class="sv-empty" style="padding:20px 12px;font-size:12px;color:var(--text-sub);">終了したアンケートはありません。</p>
            {/if}
        </div>

    </div>
{/block}

{block name="scripts"}
    <script src="/js/enquete/enquete_top.js?v=20261208"></script>
{/block}
{* P4 的中確率シミュレーション *}
{extends file="layout/base.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/simulation/sim_top.css?v=20261224c">
{/block}

{block name="content"}
    {assign var=sim_date_tab_status_labels value=[
        'none'=>'未公開','entry'=>'特別登録','card'=>'出馬表',
        'prov'=>'確率公開','prob'=>'確率公開','live'=>'開催中','done'=>'結果'
    ]}
    {* WIN5：URL の ?rc= の先頭8桁（YYYYMMDD）のみ code= で渡す。rc 無しはクエリなし *}
    {assign var=sim_win5_href value='/simulation/sim_win5'}
    {assign var=query_rc value=$smarty.get.rc|default:''}
    {if $query_rc|strlen >= 8}
        {assign var=win5_day_code value=$query_rc|truncate:8:''}
        {assign var=sim_win5_href value='/simulation/sim_win5?code='|cat:$win5_day_code}
    {/if}
    <div class="pc-wrap pc-sim pc-grid">

        <div class="g-full">
            <div class="page-head">
                <h1>的中確率シミュレーション</h1>
                <span class="en">HIT PROBABILITY SIMULATOR</span>
            </div>
        </div>

        <div class="g-main">
            <div class="selector">
                <div class="tabs date d4">
                {foreach from=$kaisai_date_list item=tab}
                    {assign var=tab_st_key value=$tab['status_key']|default:'none'}
                    {if $tab_st_key == 'prov'}
                        {assign var=tab_st_css value='prob'}
                    {else}
                        {assign var=tab_st_css value=$tab_st_key}
                    {/if}
                    {assign var=tab_st_label value=$sim_date_tab_status_labels[$tab_st_key]|default:''}
                    <a href="{$tab['href']|escape:'html'}"
                       class="{if $tab['is_current']}on {/if}{if $tab['is_next_week']|default:false}next {/if}{if $tab_st_key == 'none'}off{/if}">
                        {$tab['display_date']|escape}
                        <span class="st s-{$tab_st_css|escape}">{$tab_st_label|escape}</span>
                    </a>
                {/foreach}
                </div>
                <div class="tabs venue">
                {foreach from=$kaisai_place_list item=venue}
                    <a href="{$venue['href']|escape:'html'}"{if $venue['class']} class="{$venue['class']|escape}"{/if}>{$venue['label']|escape}</a>
                {/foreach}
                </div>
                <div class="tabs race">
                {foreach from=$race_tab_list item=rtab}
                    <a href="{$rtab['href']|escape:'html'}"{if $rtab['class']} class="{$rtab['class']|escape}"{/if}>{$rtab['label']|escape}</a>
                {/foreach}
                </div>
                <div class="race-info">
                    {if $race_joho['jyo_name']}
                        <b>{$race_joho['jyo_name']|escape}{$race_joho['race_bango']|escape}R</b>
                    {else}
                        <b>{$race_joho['race_bango']|escape}R</b>
                    {/if}
                    <b>{$race_joho['kyosomei']|escape}</b>
                    {$race_joho['course_label']|escape}
                    {if $race_joho['going']}
                        <span class="going">{$race_joho['going']|escape}</span>
                    {/if}
                    {if $race_joho['hasso']}
                        <span class="time">発走 {$race_joho['hasso']|escape}</span>
                    {/if}
                </div>
                {if $sim_show_lock|default:false}
                    {* ロックダイアログ *}
                    <div class="acc-card" id="accCard">
                        <span class="ai" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>
                        <b>{$sim_lock_label|escape}</b>
                        <p>的中確率シミュレーションは、確率を見られるレース（無料公開・解放済み・サブスク）だけで使えます。</p>
                        <a class="go" id="accGo" href="{$sim_acc_go_href|escape:'html'}"><span>このレースの好走確率・期待値を見る{if $sim_acc_go_sub|default:'' != ''}<small>{$sim_acc_go_sub|escape}</small>{/if}</span><span>›</span></a>
                    </div>
                {/if}
            </div>

            {if $sim_show_preparing|default:false}
                <p class="sim-preparing">データは準備中です</p>
            {else}
            {if $show_win5_link|default:false}
                <a class="btn-win5" id="win5Top" href="{$sim_win5_href|escape:'html'}"{if $win5_show_top|default:false}{else} hidden{/if}>
                    <span class="w5b">WIN5</span>的中確率算出 ▶<small>{if $win5_deadline_hasso|default:'' != ''}開催当日{$win5_deadline_hasso|escape} {else}開催当日--:-- {/if}販売締切</small>
                </a>
            {/if}

            <div class="sub-title{if $sim_show_lock|default:false} lk-dim{/if}"><h2>券種</h2><span class="en">BET TYPE</span></div>
            <div class="chip-row" id="kindChips">
                <button type="button" class="chip" data-kind="umaren">馬連</button>
                <button type="button" class="chip" data-kind="umatan">馬単</button>
                <button type="button" class="chip on" data-kind="wide">ワイド</button>
                <button type="button" class="chip" data-kind="sanfuku">3連複</button>
                <button type="button" class="chip" data-kind="santan">3連単</button>
            </div>

            <div class="sub-title{if $sim_show_lock|default:false} lk-dim{/if}"><h2>買い方</h2><span class="en">METHOD</span><span class="note" id="methodNote"></span></div>
            <div class="chip-row" id="methodChips"></div>
            <div class="ninki-row" id="ninkiRow" hidden>
                <span class="lb">表示：人気上位</span>
                <button type="button" class="chip" data-n="5">5点</button>
                <button type="button" class="chip on" data-n="10">10点</button>
                <button type="button" class="chip" data-n="20">20点</button>
                <button type="button" class="chip" data-n="30">30点</button>
            </div>

            <div class="mode-row" id="modeRow">
                <span class="lb">表示：</span>
                <button type="button" class="btn-mode on" id="modeWin">勝利確率</button>
                <button type="button" class="btn-mode" id="modeFuku">複勝確率</button>
            </div>

            <div class="sel-wrap" id="selWrap">
                <table class="sel-t" id="selTable">
                    <thead>
                        <tr id="selHead">
                            <th style="width:26px">枠</th>
                            <th style="width:30px">番</th>
                            <th style="width:30px">印</th>
                            <th>馬名</th>
                        </tr>
                    </thead>
                    <tbody id="selBody">
                        {foreach from=$race_uma_list item=uma name=simUma}
                            {if $uma['umaban']|default:0 > 0}
                                <tr data-umaban="{$uma['umaban']|escape}"{if $has_license|default:false && $uma['tansho_b_disp']|default:'' != ''} data-win-pct="{$uma['tansho_b_disp']|escape}"{/if}>
                                    <td><span class="waku w{$uma['wakuban']|default:0|escape}">{$uma['wakuban']|escape}</span></td>
                                    <td style="font-weight:800">{$uma['umaban']|escape}</td>
                                    <td><span class="mk none">−</span></td>
                                    <td class="name">{$uma['bamei']|default:''|escape}
                                        {if $has_license|default:false}
                                            {assign var=sim_win_disp value=$uma['tansho_b_disp']|default:''}
                                            {assign var=sim_fuku_disp value=$uma['fukusho_b_disp']|default:''}
                                            <span class="prob prob-win{if $uma['prob_hi_win']|default:false} hi{/if}">{if $sim_win_disp == ''}ー{else}{$sim_win_disp|escape}%{/if}</span><span class="prob prob-fuku{if $uma['prob_hi_fuku']|default:false} hi{/if}" hidden>{if $sim_fuku_disp == ''}ー{else}{$sim_fuku_disp|escape}%{/if}</span>
                                        {/if}
                                    </td>
                                </tr>
                            {/if}
                        {/foreach}
                    </tbody>
                </table>
            </div>
            <p class="sel-note" id="selNote"></p>
            {/if}{* !$sim_show_preparing *}
        </div>

        {if !$sim_show_preparing|default:false}
        <div class="g-side">
            <div class="count-bar" id="countBar">
                <span class="lb">選択中の買い目</span>
                <span class="pts zero" id="ptCount">0点</span>
                <button type="button" class="btn-calc disabled" id="calcBtn">的中確率を確認 ▶</button>
            </div>
        </div>
        {/if}

        <div class="g-full g-after">
            {if !$sim_show_preparing|default:false}
            <div id="resultSec" hidden>
                <div class="sub-title"><h2>的中確率・期待値</h2><span class="en">RESULT</span><span class="note" id="resCount"></span></div>
                <table class="res-t">
                    <thead>
                        <tr id="resHead"></tr>
                    </thead>
                    <tbody id="resBody"></tbody>
                </table>
                <p class="res-note">※ 的中確率はEvalの勝利確率から算出した参考値（<b>計算時点の確率</b>に基づきます。好走確率は発走約30分前に最終補正され確定するため、確定後の再計算をおすすめします）。期待値は現在オッズ（5分毎更新）に基づくLIVE値（赤＝100%超）。実装時は30〜50件超でページ分割も可。</p>
            </div>
            {/if}

            <div class="btm-btns">
                {* <a class="ghost" href="#">買い目を保存して投票を続ける</a>
                <a class="primary" href="#">金額入力へ ▶</a> *}
                {if $show_win5_link|default:false && !$sim_show_preparing|default:false}
                <a class="plain" id="win5Btm" href="{$sim_win5_href|escape:'html'}"{if $win5_show_bottom|default:false}{else} hidden{/if}>WIN5 的中確率算出</a>
                {/if}
                <a class="plain" href="/">TOPへ戻る</a>
            </div>
        </div>

    </div>
{/block}

{block name="scripts"}
    <script>
    window.SIM_PAGE = {
      currentRaceCode: '{$current_raceCode|default:''|escape:'javascript'}',
      locked: {if $sim_show_lock|default:false}true{else}false{/if},
      preparing: {if $sim_show_preparing|default:false}true{else}false{/if}{if !$sim_show_lock|default:false && !$sim_show_preparing|default:false},
      calcProb: {$sim_calc_prob_json|raw}{/if}
    };
    </script>
    <script src="/js/simulation/sim_top.js?v=20261224d"></script>
{/block}

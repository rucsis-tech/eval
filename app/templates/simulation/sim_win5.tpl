{* P4a WIN5 的中確率算出（対象: $win5_list / 描画: $win5_races） *}
{extends file="layout/base.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/simulation/sim_win5.css?v=20261225">
{/block}

{block name="content"}
    <div class="pc-wrap pc-win5 pc-grid">

        <div class="g-full">
            <div class="page-head">
                <span class="w5b">WIN5</span>
                <h1>的中確率算出</h1>
                <span class="en">WIN5 SIMULATOR</span>
            </div>
        </div>

        <div class="g-left">
            {if $win5_deadline_hasso|default:'' != ''}
                <div class="deadline"><span style="white-space:nowrap">締切 {$win5_deadline_hasso|escape}</span><small>（1レース目の発走5分前まで）・対象5レースの1着馬をすべて的中で払戻</small></div>
            {else}
                <div class="deadline"><span style="white-space:nowrap">締切 14:50</span><small>（1レース目の発走前まで）・対象5レースの1着馬をすべて的中で払戻</small></div>
            {/if}
            <div class="w5-notice"><i class="ic">i</i>
                <p>WIN5は発売締切の時点で、後半のレースがまだ最終補正（各レース発走約30分前）を迎えていません。そのため<b>全5レースとも最終補正前の勝率（前日公開値）で計算</b>します。最終確定した確率ではない点にご注意ください。</p>
            </div>
            <div class="stepper" id="stepper"></div>
        </div>

        <div class="g-main">
            <div id="raceView"{if $win5_race_count|default:0 == 0} hidden{/if}>
                <div id="racePanels">
                    {foreach from=$win5_races item=wr name=win5loop}
                        {assign var=rj value=$wr.race_joho}
                        <div class="race-panel" data-race-idx="{$smarty.foreach.win5loop.index}" data-race-code="{$wr.race_code|default:''|escape:'html'}"{if $smarty.foreach.win5loop.index != 0} hidden{/if}>
                            <div class="race-info">
                                {if $rj.jyo_name|default:'' != ''}
                                    <b>{$rj.jyo_name|escape}{$rj.race_bango|escape}R</b>
                                {else}
                                    <b>{$rj.race_bango|escape}R</b>
                                {/if}
                                <b>{$rj.kyosomei|escape}</b>
                                {$rj.course_label|escape}
                                {if $rj.going|default:'' != '' && $rj.going != '情報なし'}
                                    <span class="going">{$rj.going|escape}</span>
                                {/if}
                                {if $rj.hasso|default:'' != ''}
                                    <span class="time">発走 {$rj.hasso|escape}</span>
                                {/if}
                            </div>
                            <div class="status-row">
                                <span class="status-badge pre">確率 最終補正前</span>
                            </div>
                            {if !$win5_can_view_horse_probs|default:false}
                                <div class="w5-free">
                                    <b>無料会員は、馬ごとの勝利確率・期待値を伏せて表示します</b>
                                    <span>馬を選ぶと、選んだ組み合わせの<b>WIN5 的中確率（トータル）</b>だけ表示されます。</span>
                                    {* <a href="/settle/settle_subsc">サブスクなら馬ごとの確率も見られる ›</a> *}
                                </div>
                            {/if}
                            <div class="sel-wrap">
                                <table class="sel-t">
                                    <thead>
                                        <tr>
                                            <th style="width:34px">馬番</th>
                                            <th style="width:30px">印</th>
                                            <th>馬名（騎手）</th>
                                            <th style="width:64px">{if $win5_can_view_horse_probs|default:false}勝利確率{else}勝利確率<span class="th-lk">会員限定</span>{/if}</th>
                                            <th style="width:66px">{if $win5_can_view_horse_probs|default:false}単勝期待値{else}単勝期待値<span class="th-lk">会員限定</span>{/if}</th>
                                            <th style="width:44px">選択</th>
                                        </tr>
                                    </thead>
                                    <tbody class="sel-body">
                                        {foreach from=$wr.uma_list item=uma}
                                            {if $uma['umaban']|default:0 > 0}
                                                <tr data-umaban="{$uma['umaban']|escape}"{if $win5_can_view_horse_probs|default:false && $uma['win_a_pct']|default:'' != ''} data-win="{$uma['win_a_pct']|escape}"{/if}>
                                                    <td><span class="waku w{$uma['wakuban']|default:0|escape}">{$uma['umaban']|escape}</span></td>
                                                    <td><span class="mk none">−</span></td>
                                                    <td class="name">{$uma['bamei']|default:''|escape}<small>{$uma['kishumei_ryakusho']|default:''|escape}</small></td>
                                                    {if $win5_can_view_horse_probs|default:false}
                                                        <td class="rate win{if $uma['prob_hi_win']|default:false} hi{/if}">{if $uma['win_a_disp']|default:'' == ''}−{else}{$uma['win_a_disp']|escape}%{/if}</td>
                                                        <td class="rate ev{if $uma['ev_hi_win']|default:false} hi{/if}">{if $uma['tan_kitai_a_disp']|default:'' == ''}−{else}{$uma['tan_kitai_a_disp']|escape}%{/if}</td>
                                                    {else}
                                                        <td><span class="w5lk" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span></td>
                                                        <td><span class="w5lk" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span></td>
                                                    {/if}
                                                    <td><input class="pick" type="checkbox" data-num="{$uma['umaban']|escape}"></td>
                                                </tr>
                                            {/if}
                                        {/foreach}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    {/foreach}
                </div>
                <p class="sel-note">※ 1レースにつき1頭以上選択してください。印はTOPの出馬表で入力した予想印。妙味＝単勝期待値100%超。</p>
                <div class="nav-btns">
                    <a class="ghost" href="#" id="prevBtn">◀ 前のレース</a>
                    <a class="primary" href="#" id="nextBtn">次のレースへ ▶</a>
                </div>
            </div>

            {if $win5_race_count|default:0 == 0}
                <p class="sel-note">本日の WIN5 対象レースがありません。</p>
            {/if}

            <div id="sumView" hidden>
                <div class="sum-list" id="sumList"></div>
                <div class="sum-total">
                    <span class="lb">組数</span><span class="val" id="sumPts">−</span>
                </div>
                <div class="sum-hit{if !$win5_can_view_horse_probs|default:false} sum-hit--locked{/if}">
                    <p class="lb">WIN5 的中確率</p>
                    <p class="val" id="sumHit">−</p>
                    <p class="sub" id="sumHitSub"{if !$win5_can_view_horse_probs|default:false} hidden{/if}>各レースで選択した馬の勝利確率の合計を5レース分掛け合わせた参考値です（<b style="color:var(--text)">全レース最終補正前の勝率で計算</b>。各レースの好走確率は発走約30分前に最終補正されるため、最終確定値とは異なる場合があります）。<br>レース行をタップすると選び直せます。</p>
                </div>
                <div class="btm-btns">
                    <a class="plain" href="/simulation/sim_top">単レースのシミュレーションへ</a>
                    <a class="plain" href="/">TOPへ戻る</a>
                </div>
            </div>
        </div>

    </div>
{/block}

{block name="scripts"}
    <script type="application/json" id="win5StepperMeta">{$win5_stepper_meta_json|default:'[]' nofilter}</script>
    <script>
    window.WIN5_PAGE = {
      canViewProbs: {if $win5_can_view_horse_probs|default:false}true{else}false{/if}
    };
    </script>
    <script src="/js/simulation/sim_win5.js?v=20261225b"></script>
{/block}
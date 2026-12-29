{* P1 TOP（確率テーブル） *}
{extends file="layout/base.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/top/top.css?v=20261226a">
    <style>
      .goods {
            background: var(--bg-card);
            padding: 8px 12px 12px;
            display: grid;
            gap: 6px;
        }
        .goods a {
            display: flex;
            align-items: center;
            gap: 8px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--bg-sunken);
            padding: 8px 12px;
            text-decoration: none;
        }
        .goods .g-title {
            flex: 1;
            min-width: 0;
            font-size: 12.5px;
            font-weight: 800;
            color: #fff;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
        }
        .goods .g-title .new {
            color: var(--sig);
            font-size: 9px;
            font-weight: 900;
            margin-left: 4px;
        }
}
</style>
{/block}

{block name="content"}
    {* 場コード → 競馬場名（発走間近バー） *}
    {assign var=place_names value=[
        '01'=>'札幌','02'=>'函館','03'=>'福島','04'=>'新潟','05'=>'東京',
        '06'=>'中山','07'=>'中京','08'=>'京都','09'=>'阪神','10'=>'小倉',
        '30'=>'門別','35'=>'盛岡','36'=>'水沢','42'=>'浦和','43'=>'船橋',
        '44'=>'大井','45'=>'川崎','46'=>'金沢','47'=>'笠松','48'=>'名古屋',
        '50'=>'園田','51'=>'姫路','54'=>'高知','55'=>'佐賀'
    ]}
    {* 日付タブ状態ラベル（status_key。PHP の prov＝確率公開／CSS は s-prob） *}
    {assign var=date_tab_status_labels value=[
        'none'=>'未公開','entry'=>'特別登録','card'=>'出馬表',
        'prov'=>'確率公開','prob'=>'確率公開','live'=>'開催中','done'=>'結果'
    ]}
        <div class="pc-body">
        <!-- ===== 確率テーブル（TOPの主役／レイヤー1） ===== -->
        <section class="pc-main">
            <div class="sec-title">
                <h2>Probability</h2><span class="en">全出走確率データ</span>
                <a class="guide" href="/pages/guide"><span class="g-mark">🔰</span>初めての方</a>
                <a class="right" href="/schedule/schedule">開催日程 ▶</a>
            </div>
            <div class="prob">
                <div class="prob-nav"><!-- PC：左のレース選択列（追従） -->
                    {* 表示中の日付タブ列に当週の日が無いとき（$is_now_week=false）：当週に戻る *}
                    {assign var=view_ymd value=$current_date|default:''}
                    {assign var=show_back_bar value=!($is_now_week|default:true)}
                    <div class="back-bar" id="backBar" data-ymd="{$view_ymd|escape:'html'}"{if !$show_back_bar} hidden{/if}>
                        <span><b></b> の結果を表示中</span>
                        <a href="/">当週に戻る ›</a>
                    </div>
                    <!-- 日付タブ（?rc= でページ遷移・4日表示） -->
                    <div class="tabs date d4">
                    {foreach from=$kaisai_date_list|default:[] item=tab}
                        {assign var=tab_st_key value=$tab['status_key']|default:'none'}
                        {if $tab_st_key == 'prov'}
                            {assign var=tab_st_css value='prob'}
                        {else}
                            {assign var=tab_st_css value=$tab_st_key}
                        {/if}
                        {if $tab['status_label']|default:'' != ''}
                            {assign var=tab_st_label value=$tab['status_label']}
                        {else}
                            {assign var=tab_st_label value=$date_tab_status_labels[$tab_st_key]|default:''}
                        {/if}
                        <a href="{$tab['href']|escape:'html'}"
                           class="{if $tab['is_current']}on {/if}{if $tab['is_next_week']|default:false}next {/if}{if $tab_st_key == 'none'}off{/if}">
                            {$tab['display_date']|escape}
                            <span class="st s-{$tab_st_css|escape}">{$tab_st_label|escape}</span>
                        </a>
                    {/foreach}
                    </div>
                    <!-- 開催場タブ（?rc= でページ遷移・中央→地方の順） -->
                    <div class="tabs venue">
                    {foreach from=$kaisai_place_list item=venue}
                        <a href="{$venue['href']|escape:'html'}"{if $venue['class']} class="{$venue['class']|escape}"{/if}>{$venue['label']|escape}</a>
                    {/foreach}
                    </div>
                    <!-- レース番号（?rc= でページ遷移） -->
                    <div class="tabs race">
                    {foreach from=$race_tab_list item=rtab}
                        <a href="{$rtab['href']|escape:'html'}"{if $rtab['class']} class="{$rtab['class']|escape}"{/if}>{$rtab['label']|escape}</a>
                    {/foreach}
                    </div>
                    <!-- 発走時間の近いレース（スリムバー・$hasso_near_list 最大3件） -->
                    {if $hasso_near_list|default:[]|@count > 0}
                    <div class="nextbar">
                        <span class="lbl">発走間近</span>
                        <div class="nb-list">
                            {foreach from=$hasso_near_list item=near name=nearloop}
                                {assign var=rc value=$near.race_code|default:''}
                                {assign var=rc_base value=$rc|truncate:14:''}
                                {assign var=rb value=($rc|replace:$rc_base:'')+0}
                                {assign var=pc value=$near.place_code|string_format:"%02d"}
                                {assign var=venue value=$place_names[$pc]|default:''}
                                {assign var=ht value=$near.hasso_jikoku|default:''|truncate:5:''}
                                <a href="/?rc={$rc|escape:'url'}"{if $smarty.foreach.nearloop.first} class="soon"{/if}>
                                    <b>{$venue|escape}{$rb|escape}R</b><span class="t">{$ht|escape}</span>
                                </a>
                            {/foreach}
                        </div>
                    </div>
                    {/if}
                </div><!-- /prob-nav -->

                {* レース情報がない場合の表示 *}
                {if empty($race_joho) }
                    <div class="prob-body no-data">
                        <p class="prob-note">※ レース番号を選択してください</p>
                    </div>
                {else}
                    <div class="prob-body{if $show_live_prob_body|default:false} prob-body--unlock-fbtn{/if}">

                        {* --- 公開前ビュー（未公開／特別登録／出馬表確定・好走確率未公開） --- *}
                        {if $show_pre_view|default:false}
                            <div class="pre-view" id="preView">
                                <div class="pv-card">
                                    <div class="pv-h">
                                        {if $pre_view_tag|default:'none' == 'none'}
                                            <span class="pv-tag none">未公開</span>
                                            <span class="pv-t">このレースの情報はまだ公開されていません</span>
                                        {elseif $pre_view_is_entry|default:false}
                                            <span class="pv-tag entry">特別登録</span>
                                            <span class="pv-t">特別登録馬（特別レースのみ）</span>
                                        {else}
                                            <span class="pv-tag card">出馬表</span>
                                            <span class="pv-t">出走馬（好走確率は前日公開）</span>
                                        {/if}
                                    </div>
                                    {if $pre_view_tag|default:'none' == 'none'}
                                        <p class="pv-d">特別レースの<b>特別登録馬は前週の日曜 夕方ごろ</b>、全レースの<b>出馬表は木曜16時ごろ</b>（月曜開催分は金曜）、<b>好走確率は前日18時ごろ</b>に公開されます（時刻は目安）。</p>
                                    {elseif $pre_view_is_entry|default:false}
                                        <p class="pv-d">特別レースの<b>登録馬</b>を先行表示しています。登録頭数がフルゲートを超える場合は除外・抽選があり、<b>出走馬は木曜16時ごろ</b>、<b>馬番・枠順は前日10時ごろ</b>に確定します。好走確率・期待値は公開まで「−」で表示します。</p>
                                    {else}
                                        <p class="pv-d">出走馬が確定しました。<b>馬番・枠順は前日10時ごろ</b>、<b>好走確率・期待値は前日18時ごろ</b>に公開されます。好走確率・期待値は公開まで「−」で表示します。</p>
                                    {/if}
                                    {* 公開段階ステップ（$pre_view_steps_cur 1〜4 ＝ 下の4マスと同番号） *}
                                    {assign var=pv_cur value=$pre_view_steps_cur|default:0}
                                    <div class="pv-steps">
                                        <span class="{if $pv_cur > 1}done{elseif $pv_cur == 1}cur{/if}">特別登録<small>前週日曜</small></span>
                                        <span class="{if $pv_cur > 2}done{elseif $pv_cur == 2}cur{/if}">出馬表<small>木曜16時</small></span>
                                        <span class="{if $pv_cur > 3}done{elseif $pv_cur == 3}cur{/if}">確率公開<small>前日18時</small></span>
                                        <span class="{if $pv_cur > 4}done{elseif $pv_cur == 4}cur{/if}">開催・結果<small>当日</small></span>
                                    </div>
                                </div>

                                {* 未公開以外：レース見出し＋簡易表（馬番は−固定・確率/期待値は−） *}
                                {if $pre_view_tag|default:'none' != 'none' && $pre_view_count|default:0 > 0}
                                    <div class="pv-race">
                                        {if $race_joho['jyo_name']}
                                            <b>{$race_joho['jyo_name']|escape}{$race_joho['race_bango']|escape}R</b>
                                        {else}
                                            <b>{$race_joho['race_bango']|escape}R</b>
                                        {/if}
                                        <b>{$race_joho['kyosomei']|escape}</b>
                                        <span class="cnt">{if $pre_view_is_entry|default:false}登録 {$pre_view_count|escape}頭{else}出走 {$pre_view_count|escape}頭{/if}</span>
                                    </div>
                                    <table class="pv-t">
                                        <thead>
                                            <tr>
                                                <th style="width:34px">馬番</th>
                                                <th>馬名（性齢・斤量）</th>
                                                <th style="width:70px">勝利確率</th>
                                                <th style="width:70px">単勝期待値</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {foreach from=$pre_view_horses item=uma}
                                            <tr>
                                                <td class="no">−</td>
                                                <td class="name">{$uma['bamei']|default:''|escape}<small>{$uma['seibetsu']|default:''|escape}{$uma['barei']|default:''|escape}{if $uma['juryo']|default:'' != ''}・{$uma['juryo']|escape}kg{/if}</small></td>
                                                <td class="dash">−</td>
                                                <td class="dash">−</td>
                                            </tr>
                                            {/foreach}
                                        </tbody>
                                    </table>
                                    <p class="pv-note">※ 表示は{if $pre_view_is_entry|default:false}登録順{else}五十音順{/if}（馬番確定後は馬番順）。好走確率は前日18時ごろ公開・発走約30分前に最終補正。</p>
                                {/if}
                            </div>
                        {/if}

                        {* --- 通常ビュー（好走確率公開後／結果）--- *}
                        {if $show_live_prob_body|default:false}
                            {assign var=initial_result_view value=false}
                            {if $result_open|default:false && $tab_mode|default:0 != 1}
                                {assign var=initial_result_view value=true}
                            {/if}

                            {* 無料会員・未解放レース想定（has_license が falseなら 確率・期待値はロック） *}
                            {assign var=prob_locked value=true}
                            {if $has_license}
                                {assign var=prob_locked value=false}
                            {/if}

                            {* 確率・期待値のロックは確定前のみ有効 *}
                            {assign var=prob_locked_effective value=($prob_locked && !($result_open|default:false))}
                            <div class="view-switch">
                                <a href="#" id="tab-shutsuba"{if !$initial_result_view} class="on"{/if}>出馬表</a>
                                <a href="#" id="tab-result"
                                {if $initial_result_view} class="on ready"
                                {elseif !($result_open|default:false)} class="disabled"
                                {elseif $result_open|default:false} class="ready"
                                {/if}>
                                結果・払戻し<span class="t-note" id="resultNote"{if $result_open|default:false} hidden{/if}>レース後に反映</span></a>
                                <span class="mode-btns{if $prob_locked_effective} disabled{/if}" id="subTabs">
                                    <a class="btn-mode on" href="#" id="tab-win">勝利確率</a><a class="btn-mode" href="#" id="tab-fuku">複勝確率</a>
                                </span>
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
                            <div class="race-info status-row" style="padding-top:0; display: none;">
                                <span class="status-badge final" id="statusBadge">確率 最終</span>
                                <span class="status-note" id="statusNote">10:40確定</span>
                                <span class="status-badge live" id="evBadge"><span class="live-dot"></span>期待値 LIVE</span>
                                <span class="status-note" id="evNote">10:55時点・発走まで5分毎更新</span>
                                <button class="rf-btn avail" id="evRefresh" title="最新のオッズ・期待値に更新"><svg viewBox="0 0 24 24"><path d="M23 4v6h-6"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg></button>
                            </div>

                            <div id="viewShutsuba"{if $initial_result_view} hidden{/if}>
                                {capture name=lock_icon}<svg class="l" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>{/capture}
                                <table class="prob-t{if $prob_locked_effective} prob-locked{/if}" id="probTable">
                                    <thead>
                                        <tr>
                                            <th style="width:34px" id="th-num">馬番<span class="sort">▼</span></th>
                                            <th style="width:34px" id="th-mark">印<span class="sort idle">▼</span></th>
                                            <th>馬名（騎手）</th>
                                            {if $prob_locked_effective}
                                                <th style="width:78px" id="th-prob" class="sort-locked">
                                                    <span class="thl">勝利確率{$smarty.capture.lock_icon}</span>
                                                    <small>並べ替え不可</small>
                                                </th>
                                                <th style="width:78px" id="th-ev" class="sort-locked">
                                                    <span class="thl">単勝期待値{$smarty.capture.lock_icon}</span>
                                                    <small>並べ替え不可</small>
                                                </th>
                                            {else}
                                                <th style="width:78px" id="th-prob">勝利確率<span class="sort idle">▼</span></th>
                                                <th style="width:78px" id="th-ev">単勝期待値<span class="sort idle">▼</span><span class="th-live"><span class="live-dot"></span>LIVE</span></th>
                                            {/if}
                                        </tr>
                                    </thead>
                                    <tbody id="probTableBody">
                                        {* 通常出馬表：出走馬のみ（特別登録 umaban0 は preView 側） *}
                                        {foreach from=$race_uma_list item=uma}
                                            {if ($uma['umaban']|default:0)+0 > 0}
                                                {assign var=mark_v value=$uma['mark']|default:''}
                                                <tr>
                                                    <td><span class="waku w{$uma['wakuban']|default:0|escape}">{$uma['umaban']|escape}</span></td>
                                                    <td class="mark-td"><button type="button" class="mark-btn" data-mark="{$mark_v|escape:'html'}">{$mark_v|escape}</button></td>
                                                    <td class="name">{$uma['bamei']|default:''|escape}<small>{$uma['seibetsu']|default:''|escape}{$uma['barei']|default:''|escape}{if $uma['kishumei_ryakusho']|default:''}／{$uma['kishumei_ryakusho']|escape}{/if}</small></td>

                                                    {* 確率・期待値の表示 *}
                                                    {if $prob_locked_effective}
                                                        {* 確定前かつ閲覧制限時はロック表示（確定後は prob_locked_effective=false） *}
                                                        <td class="rate locked">
                                                            <span class="lk"><span class="bl">00.0%</span>{$smarty.capture.lock_icon}</span>
                                                        </td>
                                                        <td class="rate ev locked">
                                                            <span class="lk"><span class="bl">000%</span>{$smarty.capture.lock_icon}</span>
                                                        </td>
                                                    {else}
                                                        {* 通常表示（BaseData: tansho_b / fukusho_b / tan_kitai_b / fuku_kitai_b をそのまま表示） *}
                                                        {assign var=win_v value=$uma['tansho_b_disp']|default:''}
                                                        {assign var=fuku_v value=$uma['fukusho_b_disp']|default:''}
                                                        {assign var=ev_win_v value=$uma['tan_kitai_b']|default:''}
                                                        {assign var=ev_fuku_v value=$uma['fuku_kitai_b']|default:''}
                                                        {assign var=prob_hi_win value=$uma['prob_hi_win']|default:false}
                                                        {assign var=prob_hi_fuku value=$uma['prob_hi_fuku']|default:false}
                                                        {assign var=diff_win value=$uma['prob_diff_win']|default:''}
                                                        {assign var=diff_fuku value=$uma['prob_diff_fuku']|default:''}
                                                        {assign var=ev_hi_win value=$uma['ev_hi_win']|default:false}
                                                        {assign var=ev_hi_fuku value=$uma['ev_hi_fuku']|default:false}
                                                        {* data-pw/pf・data-dw/df → top.js タブで好走確率の強調と▲▼ *}
                                                        <td class="rate{if $prob_hi_win} hi{/if}"
                                                            data-win="{if $win_v === ''}−{else}{$win_v|escape}%{/if}"
                                                            data-fuku="{if $fuku_v === ''}−{else}{$fuku_v|escape}%{/if}"
                                                            data-pw="{if $prob_hi_win}1{else}0{/if}"
                                                            data-pf="{if $prob_hi_fuku}1{else}0{/if}"
                                                            data-dw="{$diff_win|escape}"
                                                            data-df="{$diff_fuku|escape}">
                                                            {if $win_v === ''}−{else}{$win_v|escape}%{/if}
                                                            {if $diff_win == 'up'}<i class="diff up">▲</i>
                                                            {elseif $diff_win == 'down'}<i class="diff down">▼</i>
                                                            {/if}
                                                        </td>
                                                        {* data-hw/hf → top.js のタブ切替で .hi（妙味チップ） *}
                                                        <td class="rate ev{if $ev_hi_win} hi{/if}"
                                                            data-win="{if $ev_win_v === ''}−{else}{$ev_win_v|escape}%{/if}"
                                                            data-fuku="{if $ev_fuku_v === ''}−{else}{$ev_fuku_v|escape}%{/if}"
                                                            data-hw="{if $ev_hi_win}1{else}0{/if}"
                                                            data-hf="{if $ev_hi_fuku}1{else}0{/if}">
                                                            {if $ev_win_v === ''}−{else}{$ev_win_v|escape}%{/if}</td>
                                                    {/if}
                                                </tr>
                                            {/if}
                                        {/foreach}
                                    </tbody>
                                </table>
                                <div class="prob-sort-hint hidden" id="probSortLockHint" hidden role="status">
                                    ロック中は<b>勝利確率・期待値で並べ替えできません</b>。解放すると使えます
                                </div>
                                <p class="prob-note">※ 好走確率は前日公開の値から、<b style="color:var(--text)">発走約30分前にオッズを取り込んで最終補正され確定</b>します（「最終」横の時刻＝確定時刻／▲▼は公開時の値からの変動）。的中実績・ランキングの集計は最終（確定）の値を使用。期待値は発走まで5分毎に更新（複勝期待値は単一値）。100%を超える期待値に妙味表示。印＝あなたの予想印（タップで順送り・長押しで一覧から選択）。</p>

                                {* P4 sim_top へ: 表示中レース $current_raceCode があれば ?rc=に設定（フローティングボタンと同じ） *}
                                {assign var=sim_top_href value='/simulation/sim_top'}
                                {if $current_raceCode != ''}
                                    {assign var=sim_top_href value='/simulation/sim_top?rc='|cat:($current_raceCode|escape:'url')}
                                {/if}
                                <a class="btn-sim" href="{$sim_top_href|escape:'html'}" id="simBtn">的中確率シミュレーションをする ▶</a>

                                {* 閲覧権・解放モック t1：追従ボタン（出馬表タブ内／regBanner 上に固定。仮：常時表示） *}
                                {if $has_license == false}
                                    <div class="fbtn" id="raceUnlockFbtn" role="button" tabindex="0">
                                        <span class="fi" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>
                                        <span class="ft">
                                            <b>このレースの好走確率・期待値を見る</b>
                                            <small>無料チケット 残り2枚／{$need_points|default:100}pt／サブスク</small>
                                        </span>
                                       <span class="fc" aria-hidden="true">›</span>
                                    </div>
                                {/if}
                            </div><!-- /viewShutsuba -->

                            <!-- ===== 結果・払戻しビュー（結果取得後のみ機能） ===== -->
                            <div id="viewResult"{if !$initial_result_view} hidden{/if}>
                                <table class="prob-t result-t">
                                    <thead>
                                        <tr>
                                            <th style="width:34px">着順</th>
                                            <th style="width:34px">馬番</th>
                                            <th style="width:34px">印</th>
                                            <th>馬名</th>
                                            <th style="width:34px">人気</th>
                                            <th style="width:40px">確率<br>順位</th>
                                            <th style="width:52px">単勝<br>期待値</th>
                                            <th style="width:52px">複勝<br>期待値</th>
                                        </tr>
                                    </thead>
                                    <tbody id="resultTableBody">
                                    {foreach from=$race_uma_list_by_chakujun item=uma}
                                        {if $uma['chakujun']|default:'00' != '00' && $uma['chakujun']|default:'' != ''}

                                            {* 着順は2桁文字（01等）も +0 で1〜（モック: 頭0なし・1〜3着は c1〜c3） *}
                                            {assign var=cj value=($uma['chakujun']|default:0)+0}
                                            {assign var=pr_raw value=$uma['probRank']|default:''} {* 確率順位 *}
                                            {assign var=pr_num value=($pr_raw|default:0)+0}
                                            {assign var=ev_win_v value=$uma['tan_kitai_b']|default:''} {* 単勝期待値 *}
                                            {assign var=ev_fuku_v value=$uma['fuku_kitai_b']|default:''} {* 複勝期待値 *}
                                                <tr>
                                                    <td><span class="chaku{if $cj >= 1 && $cj <= 3} c{$cj|escape}{/if}">{$cj|escape}</span></td>
                                                    <td><span class="waku w{$uma['wakuban']|default:0|escape}">{$uma['umaban']|escape}</span></td>
                                                    <td><span class="r-mark" data-mark="">−</span></td>
                                                    <td class="name">{$uma['bamei']|default:''|escape}</td>
                                                    {assign var=nk value=($uma['ninki']|default:0)+0}
                                                    <td>{if $nk > 0}{$nk|escape}{else}−{/if}</td>
                                                    <td>{if $pr_raw === ''}−{elseif $pr_num >= 1 && $pr_num <= 5}<span class="prank p{$pr_num|escape}">{$pr_num|escape}</span>{elseif $pr_num > 0}{$pr_num|escape}{else}−{/if}</td>
                                                    <td class="rate{if $uma['ev_hi_win']|default:false} hi{/if}">{if $ev_win_v === ''}−{else}{$ev_win_v|escape}%{/if}</td>
                                                    <td class="rate{if $uma['ev_hi_fuku']|default:false} hi{/if}">{if $ev_fuku_v === ''}−{else}{$ev_fuku_v|escape}%{/if}</td>
                                                </tr>
                                        {/if}
                                    {/foreach}
                                    </tbody>
                                </table>
                                <p class="prob-note">※ 人気＝最終単勝人気／確率順位＝Eval好走確率の順位／印＝出馬表で入力したあなたの予想印。期待値は確定オッズに基づく最終値。</p>

                                <div class="payout">
                                    <div class="p-head">配当</div>
                                    <table>
                                        <tbody id="payoutTableBody">
                                        {foreach from=$payout_rows item=prow}
                                        <tr>
                                            <td class="k">{$prow.kind|escape}</td>
                                            <td class="c">{foreach from=$prow.combo_lines item=cline name=pc}{if $cline|substr:0:1 !== '0'}{$cline|escape}{if !$smarty.foreach.pc.last}<br>{/if}{/if}{/foreach}</td>
                                            <td class="y">{foreach from=$prow.yen_lines item=yline name=py}{if $yline != '0円'}{$yline|escape}{if !$smarty.foreach.py.last}<br>{/if}{/if}{/foreach}</td>
                                        </tr>
                                        {/foreach}
                                        </tbody>
                                    </table>
                                </div>

                            </div><!-- /viewResult -->
                        {/if}{* /show_live_prob_body *}
                    </div><!-- /prob-body -->
                {/if}

            </div>
        </section>

        <div class="pc-side"><!-- PC：右サイドカラム -->

        <!-- ===== 本日の攻略情報（圧縮版／詳細・一覧は攻略ツールページへ） ===== -->
        <section>
            <div class="sec-title"><h2>本日の攻略情報</h2><span class="en">TODAY'S PICKS</span><span class="right">一覧 ▶</span></div>
            <div class="goods">
                <a href="/tools/tools_top">
                    <span class="g-title">🐎 地方競馬好走確率{*<span class="new">NEW</span>*}</span>
                    <span class="g-price">500pt</span>
                </a>

                {*
                <a href="/tools/tools_detail">
                    <span class="g-title">🐎 本日の推奨馬リスト<span class="new">NEW</span></span>
                    <span class="g-price">500pt</span>
                </a>
                <a href="/tools/tools_detail">
                    <span class="g-title">⚠️ 本日の前走不利情報<span class="new">NEW</span></span>
                    <span class="g-price">300pt</span>
                </a>
                <a href="/tools/tools_detail">
                    <span class="g-title">📈 本日のラップ分析情報<span class="new">NEW</span></span>
                    <span class="g-price">300pt</span>
                </a>
                *}
            </div>
        </section>

        <!-- ===== アンバサダー（2026-10-01）：アイコン＋名前の横スクロール。タップでアンバサダーページの該当者の位置へ ===== -->
        <section class="amb-top">
            <div class="sec-title"><h2>アンバサダー</h2><span class="en">AMBASSADOR</span><span class="right">一覧 ▶</span>
            <ul class="amb-strip" id="ambStrip" style="display: none;"></ul>
        </section>

        {include file="partials/topics_module.tpl"}




        <!-- ===== 会員状態別CTA（実装時はログイン状態で出し分け／以下はモック確認用切替付き） ===== -->
        {*
        <div class="demo-switch">
            <span class="d-lbl">モック確認用：</span>
            <button class="on" data-state="guest">非ログイン</button>
            <button data-state="free">無料会員</button>
            <button data-state="subsc">サブスク会員</button>
            <button id="a2hsReset">ホーム追加バナー再表示</button>
            <button id="modalReplay">モーダル再生（選択中の状態）</button>
        </div>
        *}
        <div class="member-cta">
            <!-- 非ログイン：無料登録に一本化 -->
            {if empty($Smarty->Member->uid)}
                <div class="panel cta-guest" id="cta-guest">
                    <p class="lead">全出走馬の好走確率と<br><span style="white-space:nowrap">リアルタイム期待値（LIVE期待値）</span><br><b>無料登録</b>ですべて見られます</p>
                   <p class="sub">メールアドレスだけ・30秒で完了</p>
                <a class="btn" href="/auth/entry">今すぐ無料登録 ▶</a>
                <a class="login" href="/auth/login">アカウントをお持ちの方はログイン ▶</a>
                </div>
            {else}
                {if $member_type != "subsc"}
                    <!-- 無料会員：サブスク訴求 -->
                    <div class="panel cta-free" id="cta-free" hidden>
                        <span class="offer">初月無料</span>
                        <p class="lead">今日の<b>最終確率とLIVE期待値</b>、<br>全レース分を見逃していませんか？</p>
                        <p class="price">サブスクなら全レース・全機能が使い放題　<b>月額2,980円</b><small>（税込・価格は仮）</small></p>
                        <a class="btn" href="/settle/settle_subsc">初月無料でサブスクを始める ▶</a>
                        <a class="pt-link" href="/settle/settle_point">ポイント購入はこちら（攻略情報の単品購入に）</a>
                    </div>
                {else}
                    <!-- サブスク会員：ポイント導線のみ -->
                    <div class="panel cta-subsc" id="cta-subsc" hidden>
                        <span class="p-coin">P</span>
                        <p class="txt"><b>本日の攻略情報</b>はポイントで単品購入できます（残高 7,777pt）</p>
                        <a class="btn" href="/settle/settle_point">ポイント購入 ▶</a>
                    </div>
                {/if}
            {/if}
        </div>
        </div><!-- /pc-side -->
        </div><!-- /pc-body -->

    {* 解放方法の選択シート　ロック解除の追従バナー（id="raceUnlockFbtn"）から遷移してくる。未解放レースのみ表示 *}
    {if $has_license == false}

        {if $show_live_prob_body|default:false && !empty($race_joho)}
            <div class="race-unlock-opts-overlay hidden" id="raceUnlockOptsOverlay" aria-hidden="true">
                <div class="race-unlock-opts-sheet" role="dialog" aria-labelledby="raceUnlockOptsTitle">
                    <div class="grab" aria-hidden="true"></div>
                    <button type="button" class="race-unlock-opts-x" id="raceUnlockOptsClose" aria-label="閉じる">×</button>
                    <h3 id="raceUnlockOptsTitle"><b id="raceUnlockOptsRace">{if $race_joho['jyo_name']}{$race_joho['jyo_name']|escape}{$race_joho['race_bango']|escape}R{else}{$race_joho['race_bango']|escape}R{/if}</b> の好走確率・期待値を見る<small>解放すると、確率・期待値・シミュレーションが使えます</small></h3>

                    {* 解放方法：チケット／pt は確認シートへ。本解放は確認シートの POST（rc + unlock_method + unlock_confirm） *}
                    <div class="opt tk off">
                    {* <div class="opt tk"> *}
                        <span class="oi" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8a2 2 0 0 0 2-2h14a2 2 0 0 0 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 0-2 2H5a2 2 0 0 0-2-2v-2a2 2 0 0 0 0-4z"/><path d="M14 6v12" stroke-dasharray="2 2"/></svg></span>
                        <span class="ot"><b>無料チケットで解放</b><small>本日の残り <b>2枚</b>（毎日0時に付与）</small></span>
                        {* <span class="ot"><b>無料チケットで解放</b><small>本日の残り <b>0枚</b>（毎日0時に付与）</small></span> *}
                        <button type="button" class="ob" id="raceUnlockTicketOpenConfirm">1枚使う</button>
                        {* <button type="button" class="ob" disabled>1枚使う</button> *}
                    </div>
                    {if (!empty($Smarty->Member->uid))}
                        <div class="opt pt {if $need_points > ($Smarty->Member->gift_point + $Smarty->Member->premium_point)}off{/if}">
                    {else}
                        <div class="opt pt off">
                    {/if}
                        <span class="oi" aria-hidden="true">P</span>
                        <span class="ot"><b>{$need_points|number_format}ptで解放</b><small>保有 {if (!empty($Smarty->Member->uid))}{($Smarty->Member->gift_point + $Smarty->Member->premium_point)|number_format}{else}- {/if}pt</small></span>
                        <button type="button" class="ob" id="raceUnlockPointOpenConfirm">{$need_points|number_format}pt</button>
                    </div>
                    <div class="opt sub off">
                        <span class="oi" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"><path d="M3 8l4.5 4L12 5l4.5 7L21 8l-2 11H5z"/></svg></span>
                        <span class="ot"><b>サブスクなら全レース見放題</b><small>チケット・ポイント不要／初月無料</small></span>
                        <a class="ob race-unlock-opts-sub-link" href="#" id="raceUnlockSubLink">初月無料</a>
                    </div>
                    <p class="unote">解放したレースは<b>結果確定まで</b>見られ、シミュレーションも使えます。</p>
                </div>
            </div>

            {* チケット解放・確認シート *}
            <div class="race-unlock-confirm-overlay hidden" id="raceUnlockTicketConfirmOverlay" aria-hidden="true">
                <div class="race-unlock-confirm-sheet" role="dialog" aria-labelledby="raceUnlockTicketConfirmTitle">
                    <div class="grab" aria-hidden="true"></div>
                    <h3 id="raceUnlockTicketConfirmTitle">無料チケットを1枚使って<br><b id="raceUnlockConfirmRace">{if $race_joho['jyo_name']}{$race_joho['jyo_name']|escape}{$race_joho['race_bango']|escape}R{else}{$race_joho['race_bango']|escape}R{/if}</b> を解放しますか？</h3>
                    <div class="kv">
                        <div><span>チケット</span><b>残り *枚 → <em>*枚</em></b></div>
                        <div><span>見られる期間</span><b>このレースの結果確定まで</b></div>
                        <div><span>見られるもの</span><b>勝利確率・複勝確率・期待値（LIVE）・シミュレーション</b></div>
                    </div>
                    <form class="race-unlock-confirm-form" id="raceUnlockTicketConfirmForm" method="post" action="{if $current_raceCode|default:'' != ''}?rc={$current_raceCode|escape:'url'}{else}/{/if}">
                        <input type="hidden" name="rc" value="{$current_raceCode|default:''|escape:'html'}">
                        <input type="hidden" name="unlock_method" value="ticket">
                        <input type="hidden" name="unlock_confirm" value="1">
                        <button type="submit" class="go">解放する</button>
                    </form>
                    <button type="button" class="no" id="raceUnlockTicketConfirmCancel">やめる</button>
                    <p class="sn2">チケットは毎日0時に付与され、翌日には持ち越せません。<br>解放したレースは「解放済」として表示されます。</p>
                </div>
            </div>

            {* ポイント解放・確認シート *}
            <div class="race-unlock-confirm-overlay hidden" id="raceUnlockPointConfirmOverlay" aria-hidden="true">
                <div class="race-unlock-confirm-sheet race-unlock-confirm-sheet--point" role="dialog" aria-labelledby="raceUnlockPointConfirmTitle">
                    <div class="grab" aria-hidden="true"></div>
                    <h3 id="raceUnlockPointConfirmTitle">{$need_points|number_format}ptを使って<br><b id="raceUnlockPointConfirmRace">{if $race_joho['jyo_name']}{$race_joho['jyo_name']|escape}{$race_joho['race_bango']|escape}R{else}{$race_joho['race_bango']|escape}R{/if}</b> を解放しますか？</h3>
                    <div class="kv">
                        <div><span>ポイント</span><b>{if (!empty($Smarty->Member->uid))}{($Smarty->Member->gift_point + $Smarty->Member->premium_point)|number_format}{else}- {/if}pt → <em>{if (!empty($Smarty->Member->uid))}{(($Smarty->Member->gift_point + $Smarty->Member->premium_point) - $need_points)|number_format}{else}- {/if}pt</em></b></div>
                        <div><span>見られる期間</span><b>このレースの結果確定まで</b></div>
                        <div><span>見られるもの</span><b>勝利確率・複勝確率・期待値（LIVE）・シミュレーション</b></div>
                    </div>
                    <form class="race-unlock-confirm-form" id="raceUnlockPointConfirmForm" method="post" action="_buy">
                        <input type="hidden" name="rc" value="{$current_raceCode|default:''|escape:'html'}">
                        <input type="hidden" name="unlock_method" value="point">
                        <input type="hidden" name="unlock_confirm" value="1">
                        <button type="submit" class="go">解放する</button>
                    </form>
                    <button type="button" class="no" id="raceUnlockPointConfirmCancel">やめる</button>
                    <p class="sn2">解放したレースは「解放済」として表示されます。</p>
                </div>
            </div>
        {/if}

    {/if} 

    <!-- 予想印ピッカー（印セルの長押しで表示） -->
        <div class="mark-sheet-overlay hidden" id="markSheetOverlay">
            <div class="mark-sheet">
                <p class="ms-title" id="msTitle"></p>
                <div class="ms-grid" id="msGrid">
                    <button data-mark="◉">◉</button>
                    <button data-mark="◎">◎</button>
                    <button data-mark="◯">◯</button>
                    <button data-mark="▲">▲</button>
                    <button data-mark="☆">☆</button>
                    <button data-mark="△">△</button>
                    <button data-mark="×">×</button>
                    <button data-mark="消">消</button>
                    <button data-mark="" class="clear">クリア</button>
                </div>
            </div>
        </div>

{/block}

{block name="scripts"}
    <script>
    window.TOP_PAGE = {
      resultOpen: {if $result_open|default:false}true{else}false{/if},
      tabMode: {$tab_mode|default:0},
      probLocked: {if $prob_locked_effective|default:false}true{else}false{/if},
      showLiveProbBody: {if $show_live_prob_body|default:false}true{else}false{/if},
      currentRaceCode: '{$current_raceCode|default:''|escape:'javascript'}'
    };
    </script>
    {if $show_back_bar|default:false}
    <script>
    (function () {
      var bar = document.getElementById('backBar');
      if (!bar || bar.hidden) return;
      var ymd = bar.getAttribute('data-ymd') || '';
      if (ymd.length !== 8) return;
      var w = ['日', '月', '火', '水', '木', '金', '土'];
      var y = +ymd.slice(0, 4), m = +ymd.slice(4, 6), d = +ymd.slice(6, 8);
      var el = bar.querySelector('b');
      if (el) el.textContent = m + '/' + d + '(' + w[new Date(y, m - 1, d).getDay()] + ')';
    })();
    </script>
    {/if}
    <script src="/js/top/top.js?v=20261218a"></script>
{/block}

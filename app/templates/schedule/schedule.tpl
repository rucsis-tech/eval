{* P18 開催日程（$kaisai_week_info / $schedule_list＝日付Ymd→[場…, win5_on]。場名は place→place_names） *}
{extends file="layout/base.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/schedule/schedule.css">
{/block}

{block name="content"}
    {assign var=cm value=$current_month+0}
    {assign var=cy value=$current_year+0}
    {if $cm <= 1}
        {assign var=prev_y value=$cy-1}
        {assign var=prev_m value=12}
    {else}
        {assign var=prev_y value=$cy}
        {assign var=prev_m value=$cm-1}
    {/if}
    {if $cm >= 12}
        {assign var=next_y value=$cy+1}
        {assign var=next_m value=1}
    {else}
        {assign var=next_y value=$cy}
        {assign var=next_m value=$cm+1}
    {/if}
    {if $prev_m < 10}{assign var=prev_ms value="0{$prev_m}"}{else}{assign var=prev_ms value=$prev_m}{/if}
    {if $next_m < 10}{assign var=next_ms value="0{$next_m}"}{else}{assign var=next_ms value=$next_m}{/if}
    {assign var=prev_ym value="{$prev_y}{$prev_ms}"}
    {assign var=next_ym value="{$next_y}{$next_ms}"}
    {* 場コード（レースコード日付8桁の次の2桁）→競馬場名 *}
    {assign var=place_names value=[
        '01'=>'札幌','02'=>'函館','03'=>'福島','04'=>'新潟','05'=>'東京',
        '06'=>'中山','07'=>'中京','08'=>'京都','09'=>'阪神','10'=>'小倉',
        '30'=>'門別','35'=>'盛岡','36'=>'水沢','42'=>'浦和','43'=>'船橋',
        '44'=>'大井','45'=>'川崎','46'=>'金沢','47'=>'笠松','48'=>'名古屋',
        '50'=>'園田','51'=>'姫路','54'=>'高知','55'=>'佐賀'
    ]}

    <div class="pc-wrap pc-schedule">

        <div class="page-head">
            <h1>開催日程</h1>
            <span class="en">RACE CALENDAR</span>
            <p class="lead">中央の開催予定です。日付をタップすると<b>その日の確率テーブル（TOP）</b>へ移動します。</p>
        </div>

        <div class="month-nav">
            <a href="/schedule/schedule?ym={$prev_ym|escape:'url'}" aria-label="前の月">‹</a>
            <span class="m">{$cy|escape}年{$cm|escape}月</span>
            <a href="/schedule/schedule?ym={$next_ym|escape:'url'}" aria-label="次の月">›</a>
            <a href="/schedule/schedule" class="today-btn">本日へ</a>
        </div>

        {assign var=week_n value=0}
        {foreach from=$kaisai_week_info|default:[] item=wd_count}
            {if $wd_count|@count > 0}{assign var=week_n value=$week_n+1}{/if}
        {/foreach}
        {if $week_n % 2 == 0}
            {assign var=left_count value=$week_n/2}
        {else}
            {assign var=left_count value=($week_n+1)/2}
        {/if}

        <div class="wk-grid">
            {if $week_n > 0}
            <div class="wk-col">
            {assign var=wi value=0}
            {foreach from=$kaisai_week_info|default:[] item=week_days name=weekloop}
            {if $week_days|@count > 0}
                {assign var=wi value=$wi+1}
                {if $wi == $left_count+1}</div><div class="wk-col">{/if}
                {assign var=wf value=$week_days[0]|split:'-'}
                {assign var=wl value=$week_days[$week_days|@count-1]|split:'-'}
                {assign var=wf_md value=$wf[1]|cat:'/'|cat:$wf[2]}
                {assign var=wl_md value=$wl[1]|cat:'/'|cat:$wl[2]}
                <div class="week-block">
                <div class="week-label">
                    {if $wi == 1}今週{elseif $wi == 2}来週{else}週{/if}
                    （{$wf_md|escape}〜{$wl_md|escape}）
                </div>
                <ul class="day-list">
                    {foreach from=$week_days item=day}
                    {assign var=dp value=$day|split:'-'}
                    {assign var=day_num value=$dp[2]+0}
                    {assign var=day_md value=$dp[1]|cat:'/'|cat:$dp[2]}
                    {assign var=day_ymd value=$dp[0]|cat:$dp[1]|cat:$dp[2]}
                    {assign var=day_slots value=null}
                    {if isset($schedule_list[$day_ymd])}
                        {assign var=day_slots value=$schedule_list[$day_ymd]}
                    {elseif isset($schedule_list[$day_ymd+0])}
                        {assign var=day_slots value=$schedule_list[$day_ymd+0]}
                    {/if}
                    {assign var=win5_day value=0}
                    {if $day_slots !== null && isset($day_slots.win5_on)}
                        {assign var=win5_day value=$day_slots.win5_on+0}
                    {/if}
                    {assign var=top_href value='/'}
                    {assign var=has_venue_rows value=false}
                    {if $day_slots !== null}
                        {foreach from=$day_slots item=venue key=slot_key name=slotloop}
                            {if $slot_key !== 'win5_on' && $venue.race_code|default:'' != ''}
                                {if !$has_venue_rows}
                                    {assign var=has_venue_rows value=true}
                                    {assign var=top_href value='/?rc='|cat:($venue.race_code|escape:'url')}
                                {/if}
                            {/if}
                        {/foreach}
                    {/if}
                    <li>
                        <a class="day-card" href="{$top_href|escape:'html'}"
                           data-day="{$day|escape}" title="タップで{$day_md|escape}の確率テーブルへ">
                            <span class="d-date">
                                <span class="d-num">{$day_num|escape}</span><br>
                                <span class="d-dow"></span>
                            </span>
                            <span class="d-body">
                                {if $has_venue_rows}
                                {assign var=has_jra value=false}
                                {assign var=has_local value=false}
                                {foreach from=$day_slots item=venue key=slot_key}
                                    {if $slot_key !== 'win5_on'}
                                    {assign var=pc_scan value=$venue.place|default:''}
                                    {if $pc_scan+0 >= 30}
                                        {assign var=has_local value=true}
                                    {else}
                                        {assign var=has_jra value=true}
                                    {/if}
                                    {/if}
                                {/foreach}
                                <span class="d-row">
                                    {if $has_jra}
                                        <span class="d-tag jra">中央</span>
                                    {/if}
                                    {if $has_local}
                                        <span class="d-tag loc">地方</span>
                                    {/if}
                                    {foreach from=$day_slots item=venue key=slot_key}
                                        {if $slot_key !== 'win5_on'}
                                        {assign var=pc value=$venue.place|default:''}
                                        {assign var=venue_name value=$place_names[$pc]|default:''}
                                        {assign var=gname value=$venue.grade_race_name|default:''}
                                        <span class="d-course">
                                            {$venue_name|escape}
                                            {if $gname != ''}<span class="g">{$gname|escape}</span>{/if}
                                        </span>
                                        {/if}
                                    {/foreach}
                                    {if $win5_day == 1}
                                        <span class="win5-mk">WIN5</span>
                                    {/if}
                                </span>
                                {else}
                                <span class="d-row">
                                    <span class="d-none">開催あり（詳細はTOPで確認）</span>
                                </span>
                                {/if}
                            </span>
                            <span class="d-chev">›</span>
                        </a>
                    </li>
                    {/foreach}
                </ul>
                </div>
            {/if}
            {/foreach}
            </div>
            {else}
            <p class="note" style="padding:20px 14px;">この月の開催予定はまだ登録されていません。</p>
            {/if}
        </div>

        <p class="note">※ 開催日程は主催者発表に基づき更新されます（代替開催・中止は速報でお知らせ）。
        <!--🌙＝ナイター開催。--><b>WIN5</b>マークの日は中央でWIN5が発売され、<b>WIN5的中確率シミュレーション</b>が利用できます。
        過去日をタップすると結果・払戻し（確定）を表示します。</p>

    </div>
{/block}

{block name="scripts"}
    <script src="/js/schedule/schedule.js?v=20261210"></script>
{/block}
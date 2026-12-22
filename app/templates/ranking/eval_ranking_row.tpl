{* 好走確率ランキング 1行（locked 時は順位のみ表示・値は data-* に保持して JS の再ソート用） *}
<li class="rk-item"
    data-area="{$row.area|escape}"
    data-win="{$row.sort_win|escape}"
    data-fuku="{$row.sort_fuku|escape}"
    data-bamei="{$row.bamei|escape}"
    data-kishumei="{$row.kishumei|escape}"
    data-place-name="{$row.place_name|escape}"
    data-race-no="{$row.race_no|escape}"
    data-chakujun="{$row.chakujun|escape}"
    data-hasso-disp="{$row.hasso_disp|escape}"
    data-href="{$row.href|escape}"
    data-tansho-disp="{$row.tansho_b_disp|escape}"
    data-fukusho-disp="{$row.fukusho_b_disp|escape}"
    data-ev-disp="{$row.ev_disp|escape}"
    data-ev-hi="{if $row.ev_hi}1{else}0{/if}"
    data-prob-win-mid="{if $row.prob_win_mid}1{else}0{/if}"
    data-prob-fuku-mid="{if $row.prob_fuku_mid}1{else}0{/if}"
    data-is-final="{if $row.is_final}1{else}0{/if}"
    data-has-result="{if $row.has_result}1{else}0{/if}"
    >
    <a class="rk-row{if $row.locked} locked{/if}"
       {if $row.locked} data-lockmsg="{$row.lock_msg|escape}"{/if}
       href="{if $row.locked}#{else}{$row.href|escape}{/if}"
       title="{if $row.locked}無料登録で4位以下を表示{else}タップで{$row.place_name|escape}{$row.race_no}Rの{if $row.has_result}結果・払戻し{else}出馬表{/if}へ{/if}">
        <span class="rk-rankcol">
            <span class="rk-no{if $row.rank <= 3} r{$row.rank}{/if}">{$row.rank}</span>
        </span>
        {if !$row.locked}
        <span class="rk-body">
            <span class="rk-name">{$row.bamei|escape}<small>{$row.kishumei|escape}</small></span>
            <span class="rk-race">
                <span class="lc">{if $row.area == 'jra'}中央{else}地方{/if}</span>
                <b>{$row.place_name|escape}{$row.race_no}R</b>
                {if isset($row.chakujun) && $row.chakujun > 0}
                    <span class="pos-b{if $row.chakujun <= 3} p{$row.chakujun}{/if}">{$row.chakujun}着</span>
                {/if}
                {if $row.hasso_disp|default:''}
                    <span class="rc-t">発走 {$row.hasso_disp|escape}</span>
                {/if}
            </span>
        </span>
        <span class="rk-prob">
            <span class="v{if $row.prob_win_mid} mid{/if}" data-prob-kind="win">{$row.tansho_b_disp|escape}%</span>
            <span class="v{if $row.prob_fuku_mid} mid{/if}" data-prob-kind="fuku" hidden>{$row.fukusho_b_disp|escape}%</span>
            <span class="u" data-prob-label="win">
                {if $row.is_final}<span class="st-fin">最終</span>{else}勝利確率{/if}
            </span>
            <span class="u" data-prob-label="fuku" hidden>複勝確率</span>
        </span>
        <span class="rk-ev">
            <span class="v{if $row.ev_hi} hi{/if}">{$row.ev_disp|escape}%</span>
            {if $row.ev_hi}<span class="myomi">妙味</span>{else}<span class="u">単勝期待値</span>{/if}
        </span>
        <span class="rk-go">›</span>
        {/if}
    </a>
</li>
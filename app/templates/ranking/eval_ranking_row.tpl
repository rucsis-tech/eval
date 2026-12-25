{* 好走確率ランキング 1行（locked は順位のみ・実データは PHP で除去済み） *}
<li class="rk-item">
    <a class="rk-row{if $row.locked} locked{/if}"
       {if $row.locked} data-lockmsg="{$row.lock_msg|escape}"{/if}
       href="{if $row.locked}#{else}{$row.href|escape}{/if}"
       title="{if $row.locked}{$row.lock_msg|escape}{else}タップで{$row.place_name|escape}{$row.race_no}Rの{if $row.has_result}結果・払戻し{else}出馬表{/if}へ{/if}">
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
            {if $list_mode|default:'win' == 'fuku'}
            <span class="v{if $row.prob_fuku_mid} mid{/if}">{$row.fukusho_b_disp|escape}%</span>
            <span class="u">複勝確率</span>
            {else}
            <span class="v{if $row.prob_win_mid} mid{/if}">{$row.tansho_b_disp|escape}%</span>
            <span class="u">
                {if $row.is_final}<span class="st-fin">最終</span>{else}勝利確率{/if}
            </span>
            {/if}
        </span>
        <span class="rk-ev">
            <span class="v{if $row.ev_hi} hi{/if}">{$row.ev_disp|escape}%</span>
            {if $row.ev_hi}<span class="myomi">妙味</span>{else}<span class="u">単勝期待値</span>{/if}
        </span>
        <span class="rk-go">›</span>
        {/if}
    </a>
</li>
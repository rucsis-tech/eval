{* 的中実績 1レース行（的中券種チップ付き） *}
<li data-area="{$race.area|escape}"
    data-row-key="{$race.row_key|escape}"
    data-hasso="{$race.race_hasso_disp|escape}">
    <a class="race-row{if $race.is_man} is-man{/if}"
       href="#"
       data-race-code="{$race.race_code|escape}"
       data-race-name="{$race.race_name|escape}"
       data-race-place="{$race.race_place|escape}"
       data-race-num="{$race.race_num|escape}"
       data-race-hasso="{$race.race_hasso_disp|escape}"
       data-finish="{$race.finish_json|escape}"
       data-href-top="{$race.href|escape}"
       title="タップで{$race.race_place|escape}{$race.race_num}Rの結果を表示">
        <span class="rr-badges col">
            <span class="rb rb-hit" style="--d:{$race.badge_d|escape}s">的中</span>
            {if $race.is_man}
            <span class="rb rb-man" style="--d:{$race.badge_d_man|escape}s">万馬券</span>
            {/if}
        </span>
        <span class="rr-body">
            <span class="rr-head">
                <span class="rr-area">{if $race.area == 'jra'}中央{else}地方{/if}</span>
                <span class="rr-race">{$race.race_place|escape}{$race.race_num}R</span>
                <span class="rr-new" hidden>NEW</span>
                <span class="rr-name">{$race.race_name|escape}</span>
                <span class="rr-time">{$race.race_hasso_disp|escape}発走</span>
                <span class="rr-chev">›</span>
            </span>
            <span class="rr-types">
                {foreach from=$race.pay_chips item=chip}
                <span class="rr-chip{if $chip.is_man} man{/if}" data-pay-key="{$chip.key|escape}" data-pay-yen="{$chip.pay|escape}"><span class="k">{$chip.label|escape}</span>{$chip.pay_disp|escape}円</span>
                {/foreach}
            </span>
        </span>
    </a>
</li>
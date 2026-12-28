{* サイド CTA（購入シートと同様 Smarty で出し分け。data-buy は確認シートを開く） *}
{assign var=pt_all value=$need_point_local.ALL}

{if $local_can_view}
    {if $price_type == 'freebie' && !empty($is_login)}
        <p class="cta-note">無料で閲覧できます。</p>
    {elseif $member_type == 'subsc' && $price_type != 'freebie'}
        <p class="cta-note">サブスク会員のため追加料金なしで閲覧できます。</p>
    {/if}
{elseif empty($is_login)}
    {assign var=guest_cta_label value='すすむ'}
    {if $price_type == 'freebie'}{assign var=guest_cta_label value='閲覧する'}{/if}
    <a class="cta-main lime" href="/auth/entry">無料登録して{$guest_cta_label} ›</a>
    <a class="cta-sub" href="/auth/login">アカウントをお持ちの方は<b>ログイン</b></a>
{elseif $price_type == 'subsc'}
    <a class="cta-main subsc" href="/settle/settle_subsc">サブスクのプランを見る ›</a>
    <p class="cta-note">プラン加入で対象商品がすべて見放題になります。</p>
{elseif $price_type == 'freebie'}
    <a class="cta-main lime" href="/auth/login">ログインして閲覧する ›</a>
{else}
    {if $user_point < $pt_all}
        {* <a class="cta-main green" href="/settle/settle_point">ポイントが足りません — ポイント購入へ ›</a> *}
        <a class="cta-main green" href="#" style="pointer-events: none; cursor: default;">ポイントが足りません</a>
        <p class="cta-note">保有 {$user_point|number_format}pt ／ 必要 {$pt_all|number_format}pt</p>
    {else}
        <button type="button" class="cta-main pt" data-buy="all">全場まとめて {$pt_all|number_format}ptで購入</button>
        <p class="cta-note" style="margin-top:12px;">開催場ごとに購入</p>
        <div class="cta-venue-btns">
            {foreach $place_list as $idx => $pl}
                {assign var=venue_pt value=$need_point_local[$pl.place_name]}
                {if $place_license_list[$idx]|default:false}
                    <span class="pb-owned cta-venue-owned">{$pl.place_name|escape} 購入済み</span>
                {elseif $user_point < $venue_pt}
                    <a class="cta-main pt cta-venue-buy" href="/settle/settle_point">{$pl.place_name|escape} {$venue_pt|number_format}pt</a>
                {else}
                    <button type="button" class="cta-main pt cta-venue-buy" data-buy="v{$idx}">{$pl.place_name|escape} {$venue_pt|number_format}pt</button>
                {/if}
            {/foreach}
        </div>
        {if $price_type == 'subfree'}
            {*<a class="cta-sub" href="/settle/settle_subsc"><b>サブスク会員なら無料</b>で見放題 ›</a>*}
            <p class="cta-sub"><b>サブスク会員なら無料</b>で見放題 ›</p>
        {/if}
        <p class="cta-note">保有ポイント {$user_point|number_format}pt</p>
    {/if}
{/if}
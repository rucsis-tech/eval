{* 購入確認ボトムシート（残高は Smarty。POST → 同画面へリダイレクトで完結／TOP 解放と同趣旨） *}

{assign var=pt_all value=$need_point_local.ALL}
{assign var=after_all value=$user_point-$pt_all}

{* A: 全場まとめて購入 *}
<div class="sheet-panel" id="sheetConfirmAll" data-sheet-panel="confirm-all" data-price="{$pt_all|escape}" hidden>
    <div class="grip"></div>
    <div class="sh-head">
        <span class="sh-title">購入内容の確認</span>
        <button type="button" class="sh-close" data-close aria-label="閉じる">✕</button>
    </div>
    <div class="sh-item">
        <span>
            <span class="si-name">{$tool_product.tool_title_display|escape}【全場】</span><br>
            <span class="si-cat">{$tool_product.tool_label|escape}</span>
        </span>
        <span class="si-price">{$pt_all|number_format}pt</span>
    </div>
    <div class="sh-bal">
        <span>保有ポイント</span>
        <b>{$user_point|number_format}pt → {$after_all|number_format}pt</b>
    </div>
    <p class="sh-terms">情報商品の性質上、<b style="color:#f2f4f8;">購入後の返金はできません</b>。サブスク会員になると全場を無料で閲覧できます。</p>
    {if $user_point >= $pt_all}
        <form method="post" action="/tools/tools_buy" class="sh-buy-form">
            <input type="hidden" name="tool_type" value="{$tool_type|escape}">
            <input type="hidden" name="tool_id" value="{$tool_id|escape}">
            <input type="hidden" name="buy_scope" value="ALL">
            <input type="hidden" name="venue" value="{$current_venue_idx|default:0}">
            <input type="hidden" name="r" value="{$current_race_number|default:1}">
            <input type="hidden" name="rc" value="{$current_race_code|escape}">
            <button type="submit" class="sh-cta">{$pt_all|number_format}ptで購入する</button>
        </form>
    {else}
        {* <a class="sh-cta" href="/settle/settle_point">ポイントが足りません — 購入へ</a> *}
        <a class="sh-cta" href="" style="pointer-events: none; cursor: default;">ポイントが足りません</a>
    {/if}
    <a class="sh-cancel" href="#" data-close>キャンセル</a>
</div>

{* B: 開催場ごと購入（場数分パネル。data-buy="v{$idx}" と対応） *}
{foreach $place_list as $idx => $pl}
    {assign var=venue_pt value=$need_point_local[$pl.place_name]}
    {assign var=after_venue value=$user_point-$venue_pt}
    <div class="sheet-panel" id="sheetConfirmVenue{$idx}" data-sheet-panel="confirm-venue" data-venue-idx="{$idx}" data-place-code="{$pl.place_code|escape}" data-price="{$venue_pt|escape}" hidden>
        <div class="grip"></div>
        <div class="sh-head">
            <span class="sh-title">購入内容の確認</span>
            <button type="button" class="sh-close" data-close aria-label="閉じる">✕</button>
        </div>
        <div class="sh-item">
            <span>
                <span class="si-name">{$tool_product.tool_title_display|escape}【{$pl.place_name|escape}】</span><br>
                <span class="si-cat">{$tool_product.tool_label|escape}</span>
            </span>
            <span class="si-price">{$venue_pt|number_format}pt</span>
        </div>
        <div class="sh-bal">
            <span>保有ポイント</span>
            <b>{$user_point|number_format}pt → {$after_venue|number_format}pt</b>
        </div>
        <p class="sh-terms">情報商品の性質上、<b style="color:#f2f4f8;">購入後の返金はできません</b>。サブスク会員になると全場を無料で閲覧できます。</p>
        {if $user_point >= $venue_pt}
            <form method="post" action="/tools/tools_buy" class="sh-buy-form">
                <input type="hidden" name="tool_type" value="{$tool_type|escape}">
                <input type="hidden" name="tool_id" value="{$tool_id|escape}">
                <input type="hidden" name="buy_scope" value="{$pl.place_code|escape}">
                <input type="hidden" name="venue" value="{$current_venue_idx|default:0}">
                <input type="hidden" name="r" value="{$current_race_number|default:1}">
                <input type="hidden" name="rc" value="{$current_race_code|escape}">
                <button type="submit" class="sh-cta">{$venue_pt|number_format}ptで購入する</button>
            </form>
        {else}
            {* <a class="sh-cta" href="/settle/settle_point">ポイントが足りません — 購入へ</a> *}
            <a class="sh-cta" href="" style="pointer-events: none; cursor: default;">ポイントが足りません</a>
        {/if}
        <a class="sh-cancel" href="#" data-close>キャンセル</a>
    </div>
{/foreach}
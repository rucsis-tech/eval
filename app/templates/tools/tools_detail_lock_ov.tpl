{* 地方好走確率・表ロック（CTA と同じ出し分け。data-buy は購入確認シート） *}
{assign var=pt_all value=$need_point_local.ALL}
{assign var=cur_place_name value=$local_race_data_rc_betsu[$current_race_code]['place_name']}
{assign var=venue_pt value=$need_point_local[$cur_place_name]|default:0}

<span class="l-ico">
  <svg viewBox="0 0 24 24">
    <rect x="5" y="11" width="14" height="9" rx="2"></rect>
    <path d="M8 11V7a4 4 0 0 1 8 0v4"></path>
  </svg>
</span>

{if empty($is_login)}
    {assign var=guest_cta_label value='すすむ'}
    {if $price_type == 'freebie'}{assign var=guest_cta_label value='閲覧する'}{/if}
    <p class="l-msg">閲覧には無料登録が必要です</p>
    <div class="l-btns">
      <a class="lime" href="/auth/entry">無料登録して{$guest_cta_label}</a>
    </div>
    <p class="l-sub">アカウントをお持ちの方は <a href="/auth/login">ログイン</a></p>
{elseif $price_type == 'subsc'}
    <p class="l-msg">プラン加入で対象商品がすべて見放題になります</p>
    <div class="l-btns">
      <a class="sub" href="/settle/settle_subsc">サブスクのプランを見る</a>
    </div>
{elseif $price_type == 'freebie'}
    <p class="l-msg">ログインすると閲覧できます</p>
    <div class="l-btns">
      <a class="lime" href="/auth/login">ログインして閲覧する</a>
    </div>
{else}
    {if $user_point < $pt_all}
        <p class="l-msg">ポイントが足りません</p>
        <p class="l-sub">保有 {$user_point|number_format}pt ／ 全場まとめて {$pt_all|number_format}pt</p>
        <div class="l-btns">
          <a class="pt" href="/settle/settle_point">ポイント購入へ</a>
        </div>
    {else}
        <p class="l-msg">全場まとめて {$pt_all|number_format}pt、または開催場ごとに購入すると確率を閲覧できます</p>
        <div class="l-btns">
          <button type="button" class="pt" data-buy="all">全場 {$pt_all|number_format}pt</button>
          {if $place_license_list[$current_venue_idx]|default:false}
          {elseif $user_point < $venue_pt}
            <a class="pt" href="/settle/settle_point">{$cur_place_name|escape} {$venue_pt|number_format}pt</a>
          {else}
            <button type="button" class="pt" data-buy="v{$current_venue_idx}">{$cur_place_name|escape} {$venue_pt|number_format}pt</button>
          {/if}
        </div>
        {if $price_type == 'subfree'}
            {*<p class="l-sub"><a href="/settle/settle_subsc"><b>サブスク会員なら無料</b>で見放題</a></p>*}
            <p class="l-sub"><b>サブスク会員なら無料</b>で見放題</p>
        {/if}
        <p class="l-sub">保有ポイント {$user_point|number_format}pt</p>
    {/if}
{/if}
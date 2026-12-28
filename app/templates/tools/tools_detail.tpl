{* P3 商品詳細 — コンテンツ形式は PHP が content_tpl で指定（今回: local = ①地方 好走確率） *}
{extends file="layout/base.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/tools/tools_detail.css?v=20261228">
    <style>
    .lc-races {
      display: grid;
      grid-template-columns: repeat(6,1fr);
      gap: 4px;
      padding: 2px 12px 10px;
      background: var(--bg-card);
    }
    @media (min-width: 1024px) {
      .lc-races {
        grid-template-columns: repeat(12,1fr);
      }
    }
    </style>
{/block}

{block name="content"}
    {* 保有pt（ヘッダーと同じ gift + premium）。子 include（CTA・ロック・購入シート）も共有 *}
    {if !empty($is_login)}
        {assign var=user_point value=($Smarty->Member->gift_point|default:0)+($Smarty->Member->premium_point|default:0)}
    {else}
        {assign var=user_point value=0}
    {/if}
    <div class="pc-wrap pc-item pc-grid"
         id="toolsDetailRoot"
         data-tool-type="{$tool_type|escape}"
         data-tool-id="{$tool_id|escape}"
         data-content-tpl="{$content_tpl|escape}"
         data-member-type="{$member_type|escape}"
         data-price-type="{$price_type|escape}"
         data-venue="{$local_venue_idx}"
         data-race-bango="{$local_race_bango}"
         data-user-point="{$user_point}"
         data-is-login="{if $is_login}1{else}0{/if}">

        <div class="g-full">
            <div class="back-bar"><a href="/tools/tools_top"><span class="ar">‹</span> おすすめ攻略ツール一覧へ</a></div>
        </div>

        <div class="g-main">
          {if !empty($local_race_data_rc_betsu)}
            {* 商品ヘッダー・価格帯・出馬表は Smarty + DB *}
            <div class="prod-head">
            <span class="p-cat" id="catLabel">{$tool_product['tool_label']}</span>
            <span class="p-new" id="prodNew" {if $tool_product['is_new'] == false}hidden{/if}>NEW</span>
            <h1 id="prodName">{$tool_product['tool_title_display']}</h1>
            <div class="p-meta" id="prodMeta">
              <span>
                提供：
                <b>{$tool_product['ambassador_name']}</b>
              </span>
              <span>
                公開：
                <b>{$tool_product['start_at']}</b>
              </span>
              <span>
                対象：
                <b>{$tool_product['tool_taisho_text']}</b>
              </span>
            </div>
          </div>
          {assign var=pb_pt_all value=$need_point_local.ALL}
          <div class="price-band" id="priceBand">
            <div>
              <p class="pb-label">価格</p>
              {if $price_type == 'freebie'}
                <p class="pb-price free">無料<small>（要ログイン）</small></p>
              {elseif $price_type == 'subsc'}
                <p class="pb-price free" style="font-size:14px;">サブスク会員限定</p>
              {elseif $price_type == 'subfree'}
                <div class="pb-pair">
                  <p class="pb-price subfree">サブスク会員 無料</p>
                  <span class="pb-or">／それ以外</span>
                  <p class="pb-price">{$pb_pt_all|number_format}<small>pt</small></p>
                </div>
                <p class="pb-label" style="margin-top:2px;">開催場ごと
                  {foreach $place_list as $pl name="pb_venues"}
                    {$pl.place_name|escape} {$need_point_local[$pl.place_name]|number_format}pt{if !$smarty.foreach.pb_venues.last}　{/if}
                  {/foreach}
                </p>
              {else}
                <p class="pb-price">{$pb_pt_all|number_format}<small>pt</small></p>
              {/if}
            </div>
            {if empty($is_login)}
            {elseif $local_can_view && $price_type == 'freebie'}
              <span class="pb-owned">閲覧できます</span>
            {elseif $local_can_view && $member_type == 'subsc' && ($price_type == 'subfree' || $price_type == 'subsc')}
              <span class="pb-owned">サブスクで閲覧中</span>
            {elseif !empty($is_login)}
              <span class="pb-bal">保有ポイント <b>{$user_point|number_format}pt</b></span>
            {/if}
          </div>
          <p class="desc" id="prodDesc">
            Evalの好走確率を<b>地方競馬</b>でも。開催全場・全レースの<b>勝利確率</b>と<b>複勝確率</b>を掲載します。
            地方は<b>前日公開値（オッズによる最終補正なし）</b>で、期待値はありません。
          </p>

            <div class="desc-points">
                <p class="dp-t">この商品でわかること</p>
                <ul id="prodPoints">
                    <li>全場・全レースの勝利確率／複勝確率</li>
                    <li>開催場ごと、または全場まとめて購入</li>
                    <li>サブスク会員は追加料金なしで閲覧</li>
                </ul>
            </div>

            <div class="sec-title">
                <h2 id="ctTitle">{$tool_product['tool_title']}</h2>
                <span class="en">CONTENTS</span>
                <span class="fresh" id="ctFresh">{$tool_product['start_at']} 公開（補正なし）</span>
            </div>

        {*実際のDBからのデータに置き換え*}
          <div id="contentArea">
            <div class="lc-wrap">
              <div class="lc-venues">
                {foreach $local_venue_tab_list as $key => $venue_tab name="venue_tabs"}
                    {assign var=venue_can_view value=$place_license_list[$key]|default:false}
                    {if $price_type == 'subfree' && $member_type == 'subsc'}
                        {assign var=venue_can_view value=true}
                    {elseif $price_type == 'freebie' && !empty($is_login)}
                        {assign var=venue_can_view value=true}
                    {/if}
                    <a href="{$venue_tab.href|escape:'html'}"{if $venue_tab['is_current']} class="on"{/if}>
                      {$venue_tab.place_name|escape}
                      {* ナイター: 開催データに区分が無いため is_night は未表示（将来 DB 化時に place_list へ） *}
                      {if !$venue_can_view} <span class="lk" aria-hidden="true">🔒</span>{/if}
                    </a>
                {/foreach}
              </div>
              <div class="lc-races">
                {foreach $local_race_tab_list as $rtab}
                    <a href="{$rtab.href|escape:'html'}"{if $rtab['is_current']} class="on"{/if}>
                      {$rtab.race_number|escape}R
                      <small>{$rtab.hasso_jikoku|escape}</small>
                    </a>
                {/foreach}
              </div>
              <div class="lc-head">
                <b>{$local_race_data_rc_betsu[$current_race_code]['place_name']}{$local_race_data_rc_betsu[$current_race_code]['race_number']}R</b>
                <b>{$local_race_data_rc_betsu[$current_race_code]['race_name']}</b>
                {$local_race_data_rc_betsu[$current_race_code]['track_kyori']}・{$local_race_data_rc_betsu[$current_race_code]['tosu']}頭
                <span class="nocorr">補正なし</span>
                <span class="tm">発走 {$local_race_data_rc_betsu[$current_race_code]['hasso_jikoku']}</span>
              </div>
              <div class="lock-wrap">
                {if !$local_can_view}
                  <div class="blurable">
                {/if}
                  <table class="lc-t{if !$local_can_view} lc-t-locked{/if}"{if !$local_can_view} data-locked="1"{/if}>
                    <thead>
                      <tr>
                        <th style="width:44px" data-sort="num">
                          馬番
                          <span class="s">▼</span>
                        </th>
                        <th>馬名（騎手）</th>
                        {if $local_can_view}
                        <th style="width:78px" data-sort="win">
                          勝利確率
                          <span class="s idle">▼</span>
                        </th>
                        <th style="width:78px" data-sort="place">
                          複勝確率
                          <span class="s idle">▼</span>
                        </th>
                        {else}
                        <th style="width:78px" class="lc-th-masked" data-sort="win">
                          勝利確率
                          <span class="s idle">▼</span>
                        </th>
                        <th style="width:78px" class="lc-th-masked" data-sort="place">
                          複勝確率
                          <span class="s idle">▼</span>
                        </th>
                        {/if}
                      </tr>
                    </thead>
                    <tbody>
                      {foreach $local_uma_datas as $item}
                      <tr>
                        <td>
                          <span class="waku w{$item->display_waku|default:1}">{$item->umaban}</span>
                        </td>
                        <td class="name">
                          {$item->name}
                          <small>{$item->jockey}</small>
                        </td>
                        {if $local_can_view}
                            <td class="v{if $item->hi_win} hi{/if}">{$item->prob_tan_display}%</td>
                            <td class="v{if $item->hi_place} hi{/if}">{$item->prob_place_display}%</td>
                        {else}
                            <td class="v lc-prob-masked" aria-hidden="true">―</td>
                            <td class="v lc-prob-masked" aria-hidden="true">―</td>
                        {/if}
                      </tr>
                      {/foreach}
                    </tbody>
                  </table>
                {if !$local_can_view}
                  </div>
                  <div class="lock-ov">
                    {include file="tools/tools_detail_lock_ov.tpl"}
                  </div>
                {/if}
              </div>

              <p class="ct-note">
                ※ 地方競馬の好走確率は
                <b>前日公開値（オッズによる最終補正なし）</b>
                です。期待値・シミュレーションには対応していません。赤字＝勝利確率の上位3頭／複勝確率50%以上。見出しタップで並べ替え。
              </p>
            </div>
          </div>
        </div>
        <div class="g-side">
            <div class="cta-wrap" id="ctaWrap">
                {include file="tools/tools_detail_cta.tpl"}
            </div>
        </div>

        <div class="g-full g-after">
            <p class="note" id="footNote">※ 情報商品の性質上、<b>購入後の返金はできません</b>。地方競馬の確率は前日公開値（補正なし）です。日付ものの商品は当日レース終了まで閲覧できます。</p>

            {* 購入シート：確認（全場＋場別）は tpl。POST 購入後は同 URL へリダイレクト *}
            <div class="sheet-ov" id="sheetOv" aria-hidden="true">
                <div class="sheet" id="sheet">
                    {include file="tools/tools_detail_purchase_sheets.tpl"}
                </div>
            </div>
        </div>
      {else}
        <div class="g-main">
          <div class="prod-head">
            <p>データがありません</p>
          </div>
        </div>
      {/if}

    </div>
{/block}

{block name="scripts"}
    <script src="/js/tools/tools_detail.js?v=20261228"></script>
{/block}
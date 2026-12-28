{* P3 商品詳細 — コンテンツ形式は PHP が content_tpl で指定（今回: local = ①地方 好走確率） *}
{extends file="layout/base.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/tools/tools_detail.css">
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
            {* 商品ヘッダー・説明は JS のモック商品データで描画（本番は Smarty + DB） *}
            <div class="prod-head">
            <span class="p-cat" id="_catLabel">{$tool_product['tool_label']}</span>
            <span class="p-new" id="_prodNew" {if $tool_product['is_new'] == false}hidden{/if}>NEW</span>
            <h1 id="_prodName">{$tool_product['tool_title_display']}</h1>
            <div class="p-meta" id="_prodMeta">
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
          <div class="price-band" id="_priceBand">
            <div>
              <p class="pb-label">価格</p>
              <div class="pb-pair">
                <p class="pb-price subfree">サブスク会員 無料</p>
                <span class="pb-or">／それ以外</span>
                <p class="pb-price">
                {$need_point_local['ALL']}<small>pt</small>
                </p>
              </div>
              <p class="pb-label" style="margin-top:2px;">開催場ごと：
                {foreach $need_point_local as $key => $value}
                    {if $key != 'ALL'} {$key} {$value}pt　{/if}
                {/foreach}
              </p>
            </div>
          </div>
          <p class="desc" id="_prodDesc">
            Evalの好走確率を<b>地方競馬</b>でも。開催全場・全レースの<b>勝利確率</b>と<b>複勝確率</b>を掲載します。
            地方は<b>前日公開値（オッズによる最終補正なし）</b>で、期待値はありません。
          </p>

            <div class="desc-points">
                <p class="dp-t">この商品でわかること</p>
                <ul id="_prodPoints">
                    <li>全場・全レースの勝利確率／複勝確率</li>
                    <li>開催場ごと、または全場まとめて購入</li>
                    <li>サブスク会員は追加料金なしで閲覧</li>
                </ul>
            </div>

            <div class="sec-title">
                <h2 id="_ctTitle">{$tool_product['tool_title']}</h2>
                <span class="en">CONTENTS</span>
                <span class="fresh" id="_ctFresh">{$tool_product['start_at']} 公開（補正なし）</span>
            </div>

        {*実際のDBからのデータに置き換え*}
          <div id="_contentArea">
            <div class="lc-wrap">
              <div class="lc-venues">
                {foreach $place_list as $key => $value name="place_list"}
                    <a href="/tools/tools_detail?tool_type={$tool_type}&amp;tool_id={$tool_id}&amp;venue={$key}&amp;r={$current_race_number}" {if $smarty.foreach.place_list.first}class="on"{/if}>
                      {$value['place_name']}
                      {if $value['is_night']} <span class="nt" title="ナイター">🌙</span> {/if}
                    </a>
                {/foreach}
              </div>
              <div class="lc-races">
                {foreach $local_race_data_rc_betsu as $key => $value name="local_race_datas"}
                    {if $value['kaisai_code'] == $current_kaisai_code}
                    <a href="/tools/tools_detail?tool_type={$tool_type}&amp;tool_id={$tool_id}&amp;venue={$value['place']}&amp;r={$value['race_number']}" {if $smarty.foreach.local_race_datas.first}class="on"{/if}>
                      {$value['race_number']}R
                      <small>
                        {$value['hasso_jikoku']}
                        {if $value['is_locked']} <span class="lk">🔒</span> {/if}
                      </small>
                    </a>
                    {/if}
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
              {if $has_license == true}
                <div class="_blurable">{*隠すときはblurableを有効にする*}
              {else}
                <div class="blurable">
              {/if}
                  <table class="lc-t lc-t-locked" data-locked="1">
                    <thead>
                      <tr>
                        <th style="width:44px" data-sort="num">
                          馬番
                          <span class="s">▼</span>
                        </th>
                        <th>馬名（騎手）</th>
                        <th style="width:78px" class="lc-th-masked">勝利確率</th>
                        <th style="width:78px" class="lc-th-masked">複勝確率</th>
                      </tr>
                    </thead>
                    <tbody>
                      {foreach $local_uma_datas as $item}
                      <tr>
                        <td>
                          <span class="waku w1">{$item->umaban}</span>
                        </td>
                        <td class="name">
                          {$item->name}
                          <small>{$item->jockey}</small>
                        </td>
                        {if $has_license == true}
                            <td class="v _lc-prob-masked" aria-hidden="true">{$item->tansho / 10}%</td>
                            {if $local_race_data_rc_betsu[$current_race_code]['tosu'] < 8}
                              <td class="v _lc-prob-masked" aria-hidden="true">{$item->nichaku / 10}%</td>
                            {else}
                              <td class="v _lc-prob-masked" aria-hidden="true">{$item->sanchaku / 10}%</td>
                            {/if}
                        {else}
                            <td class="v lc-prob-masked" aria-hidden="true">―</td>
                            <td class="v lc-prob-masked" aria-hidden="true">―</td>
                        {/if}
                      </tr>
                      {/foreach}
                    </tbody>
                  </table>
                </div>
              {if $has_license == true}{*隠すときはhiddenを無効にする*}
                <div class="lock-ov" hidden>
              {else}
                <div class="lock-ov">
              {/if}
                  <span class="l-ico">
                    <svg viewBox="0 0 24 24">
                      <rect x="5" y="11" width="14" height="9" rx="2"></rect>
                      <path d="M8 11V7a4 4 0 0 1 8 0v4"></path>
                    </svg>
                  </span>
                  <p class="l-msg">閲覧には無料登録が必要です</p>
                  <div class="l-btns">
                    <a class="lime" href="/auth/entry">無料登録して続ける</a>
                  </div>
                </div>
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
            <div class="cta-wrap" id="ctaWrap"></div>
        </div>

        <div class="g-full g-after">
            <p class="note" id="footNote"></p>

            {* 購入シート（pt / 場別購入は将来。freebie モックでは未使用） *}
            <div class="sheet-ov" id="sheetOv">
                <div class="sheet" id="sheet"></div>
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
    <script src="/js/tools/tools_detail.js"></script>
{/block}
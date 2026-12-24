{* P8 マイページ *}
{extends file="layout/base.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/mypage/mypage.css">
    <style>
      .set-row {
          display: flex;
          align-items: center;
          gap: 10px;
          padding: 12px 14px;
          border-bottom: 1px solid var(--line);
          font-size: 12px;
          font-weight: 700;
          color: var(--text);
          text-decoration: none;
          cursor: pointer;
          -webkit-tap-highlight-color: transparent;
      }

      .s-link-btn {
        margin-left: auto;
        font-size: 9.5px;
        font-weight: 900;
        color: var(--text-sub);
        border: 1px solid var(--line);
        border-radius: 9px;
        padding: 2px 9px;
        flex: 0 0 auto;
        cursor: pointer;
      }
    </style>
{/block}

{block name="content"}
    <div class="pc-wrap pc-mypage w-narrow">

    <!-- ページ見出し -->
    <div class="page-head">
    <h1>マイページ</h1>
    <span class="en">MY PAGE</span>
    </div>

    {*
    <!-- モック確認用（実装対象外） -->
    <div class="mock-ctrl">
    <span class="m-lbl">モック確認用：</span>
    <a href="#" data-st="guest">非会員</a>
    <a href="#" data-st="free" class="on">無料会員</a>
    <a href="#" data-st="sub_full">フル会員</a>
    <a href="#" data-st="sub_chuo">中央限定会員</a>
    <a href="#" data-st="amb">アンバサダー</a>
    </div>
    *}

    <!-- 会員ビュー -->
    <div id="memberView"></div>
    <div class="acct-card">
        <span class="avatar"></span>
        <div>
          <p class="a-name">eval_user</p>
          <p class="a-mail">User ID: {$Smarty->Member->uid}</p>
        </div>
        <span class="a-badge free">無料会員</span>
    </div>

    {*
    <!-- 非会員ビュー -->
    <div class="guest-view" id="guestView" hidden>
    <div class="g-ico">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
    </div>
    <p class="g-t">マイページの利用には<br>ログインが必要です</p>
    <p class="g-d">無料登録すると、全出走馬の好走確率とリアルタイム期待値（LIVE期待値）が見られます。登録は30秒で完了します。</p>
    <a class="g-reg" href="/auth/entry">無料ではじめる ›</a>
    <a class="g-login" href="/auth/login">ログイン</a>
    </div>
    *}

    {*
    <!-- アンバサダー：月別報酬の詳細シート -->
    <div class="sheet-bg" id="paySheet" hidden>
    <div class="sheet">
    <div class="sh-h"><span class="sh-t" id="psTitle"></span><span class="sh-x" id="psClose">×</span></div>
    <table class="kv" id="psBody"></table>
    <p class="sh-n">※ 報酬はあなたの紹介コードを利用して課金したユーザーの、当月のサブスク決済（新規＝初回・継続＝2回目以降）とポイント購入が対象です。返金があった決済は対象外。締日・支払日・最低振込額は契約内容によります（表示は仮）。</p>
    </div>
    </div>
    *}


    <div class="sec-title"><h2>ポイント</h2><span class="en">POINT</span>{*<a class="more">履歴をすべて見る ›</a>*}</div>
      <div class="pt-band">
        <span class="p-coin">P</span>
        <div>
          <p class="b-name">保有ポイント</p>
          <p class="b-num">{$Smarty->Member->gift_point + $Smarty->Member->premium_point}<small> pt</small></p>
          {*<p class="b-exp">有効期限が近いポイント：<b>500pt</b>（8/31まで）</p>*}
        </div>
        {*<a class="b-buy" href="/settle/settle_point">ポイント購入 ›</a>*}
      </div>

    <div class="sec-title"><h2>購入済み攻略ツール</h2><span class="en">MY TOOLS</span>{*<a class="more">一覧 ›</a>*}</div>
      <ul class="tool-list">
        
        {*foreach from=$Smarty->Member->tools_list item=tool*}
        {*
          <li><a class="tool-row" href="/tools/tools_detail?id={$tool.id}">
            <span class="t-ico">{$tool.ico}</span>
            <span><span class="t-name">{$tool.name}</span><br><span class="t-sub">{$tool.sub}</span></span>
            <span class="t-chev">›</span>
          </a></li>
       *}
      {*foreach*}
      </ul>

    <div class="sec-title"><h2>登録情報・連携</h2><span class="en">ACCOUNT</span></div>
      <ul class="set-list">
        <li><a class="set-row">ニックネーム{$auth}<span class="s-sub">eval_user</span>{*<span class="s-chev">›</span>*}</a></li>
        {*<li><a class="set-row">誕生日<span class="s-sub">未登録（登録で毎年ボーナスpt）</span><span class="s-chev">›</span></a></li>*}
          <li class="set-row">メールアドレス
            <span class="s-sub">
                {$Smarty->Member->email}
            </span>
            {if $auth=='MAIL'}
                <span class="s-linked">ログイン中</span>
            {elseif $is_Mail == 1}
                <span class="s-linked">連携済み</span>
            {else}
                <a href="/auth/link?type=link&prv=mail">
                    <span class="s-link-btn">連携する</span>
                </a>
            {/if}
          </li>
          <li class="set-row">
            <span class="sns-badge line">L</span>LINE
            {if $auth=='LINE'}
                <span class="s-linked">ログイン中</span>
            {elseif $is_LINE == 1}
                <span class="s-linked">連携済み</span>
            {else}
                <span class="s-link-btn">
                  <a href="/auth/link?type=link&prv=line" style="text-decoration: none; color: inherit;">連携する</a>
                </span>
            {/if}
          </li>
          <li class="set-row">
            <span class="sns-badge google">G</span>Google
            {if $auth=='GOOGLE'}
                <span class="s-linked">ログイン中</span>
            {elseif $is_Google == 1}
                <span class="s-linked">連携済み</span>
            {else}
                <span class="s-link-btn">
                  <a href="/auth/link?type=link&prv=google" style="text-decoration: none; color: inherit;">連携する</a>
                </span>
            {/if}
          </li>
          <li class="set-row">
            <span class="sns-badge x">𝕏</span>X
            {if $auth=='X'}
                <span class="s-linked">ログイン中</span>
            {elseif $is_X == 1}
                <span class="s-linked">連携済み</span>
            {else}
                <span class="s-link-btn">
                  <a href="/auth/link?type=link&prv=x" style="text-decoration: none; color: inherit;">連携する</a>
                </span>
            {/if}
          </li>
      </ul>
    
      <div class="sec-title"><h2>通知設定</h2><span class="en">NOTIFICATION</span></div>
      <ul class="set-list">
          <li class="set-row">お得なキャンペーン情報（メール）<span id="nCampaign" class="tgl {if $nCampaign}on{/if}" data-tgl></span></li>
          <li class="set-row">重賞・注目レースのお知らせ（メール）<span id="nRace" class="tgl {if $nRace}on{/if}" data-tgl></span></li>
          <li class="set-row">ポイント有効期限のお知らせ（メール）<span id="nPoint" class="tgl {if $nPoint}on{/if}" data-tgl></span></li>
      </ul>
      <p class="set-note">※ プッシュ通知はアプリ版（第2段階）で提供予定です。重要なお知らせ（契約・決済関連）は設定に関わらず送信されます。</p>
    
      <div class="sec-title"><h2>サポート</h2><span class="en">SUPPORT</span></div>
      <ul class="set-list">
        <li><a class="set-row" href="/pages/guide">初めての方ガイド<span class="s-chev only">›</span></a></li>
        {*<li><a class="set-row" href="/pages/faq">ヘルプ・お問い合わせ<span class="s-chev only">›</span></a></li>*}
        <li><a class="set-row" href="/pages/rules">利用規約<span class="s-chev only">›</span></a></li>
        <li><a class="set-row" href="/pages/privacy">プライバシーポリシー<span class="s-chev only">›</span></a></li>
        {*<li><a class="set-row" href="/pages/rules">資金決済法に基づく表示<span class="s-chev only">›</span></a></li>*}
        <li><a class="set-row" href="/pages/commercial_law">特定商取引法に基づく表示<span class="s-chev only">›</span></a></li>
        <li><a class="set-row" href="/pages/company">運営会社<span class="s-chev only">›</span></a></li>
      </ul>
    
      <div class="out-wrap">
        <a class="logout-btn" href="/auth/logout">ログアウト</a>
        <a class="quit-link">退会手続きについて</a>
      </div>


{/block}

{block name="scripts"}
    {*<script src="/js/mypage/mypage.js"></script>*}
    <script src="/js/cms/post.js"></script>
{literal}
    <script>
        function distributeOnOff(event) {
            let id = event.target.getAttribute('id');
            let classList = event.target.classList;
            let data = {}
            if (event.target.classList.contains("on")) {
                event.target.classList.remove('on')
                data[id] = 0
            } else {
                event.target.classList.add('on')
                data[id] = 1
            }
            postJsonRequest('_update', data, true).then(response => {
                if (response.status != 'OK') alert(response.message)
            }).catch(error => {
                console.log(error)
                if (error.error) alert(error.error)
            })
        }

        document.getElementById("nCampaign").addEventListener("click", distributeOnOff);
        document.getElementById("nRace").addEventListener("click", distributeOnOff);
        document.getElementById("nPoint").addEventListener("click", distributeOnOff);

    </script>
{/literal}
{/block}

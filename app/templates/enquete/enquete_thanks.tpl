{* P9 アンケート回答後（バリエーションは thanks_variant で tpl 出し分け） *}
{extends file="layout/base.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/enquete/enquete.css">
{/block}

{block name="content"}
    <div class="pc-wrap pc-survey">

        <div id="thanksView">
        <div class="tk-wrap">
            <div class="tk-card">
                <div class="tk-check">✓</div>
                <p class="tk-title">回答ありがとうございました！</p>
                {if $thanks_variant == 'pr'}
                    <p class="tk-sub">ポイントを付与しました。あわせてこちらもチェック！</p>
                {elseif $thanks_variant == 'high' || $thanks_variant == 'low'}
                    <p class="tk-sub">ポイントを付与しました。</p>
                {else}
                    <p class="tk-sub">ポイントを付与しました。引き続きEval MODEをお楽しみください。</p>
                {/if}
                {* 付与ptは仮固定（回答処理実装時に変数化） *}
                <span class="tk-pt">🎁 <span>100</span>pt 獲得</span>
            </div>
        </div>

        {if $thanks_variant == 'pr'}
        <div class="pr-slot">
            <span class="pr-tag">PR</span>
            <a class="pr-banner" href="#">
                <p class="pb-main">オッズパーク新規登録で<br><b>最大3,000円分</b>プレゼント中</p>
                <span class="pb-btn">詳しく見る ▶</span>
            </a>
        </div>
        {/if}

        {if $thanks_variant == 'high'}
        <div class="lead-card">
            <p class="stars">★★★★★</p>
            <p class="lc-main">Eval MODEを気に入っていただけたなら、<br>ストアレビューで応援をお願いします！</p>
            <p class="lc-sub">30秒で完了します（レビュー後に🎁20ptプレゼント）</p>
            <a class="lc-btn" href="#">ストアでレビューを書く ▶</a>
        </div>
        {/if}

        {if $thanks_variant == 'low'}
        <div class="lead-card alt">
            <p class="lc-main">貴重なご意見をありがとうございます。<br>いただいた内容はサービス改善に活用します。</p>
            <p class="lc-sub">お困りの点は、お問い合わせから直接ご連絡いただけます</p>
            <a class="lc-btn" href="/inquiry/form">改善要望・お問い合わせ ▶</a>
        </div>
        {/if}

        <div class="tk-btns">
            <a class="ghost" href="/enquete/enquete_top">アンケート一覧へ戻る</a>
            <a class="plain" href="/">TOPへ戻る</a>
        </div>

        {if $thanks_variant == 'pr'}
            <p class="mock-note">※モック注記：パターン②＝サンクス＋PR枠。枠は高さ可変で、バナー・カード・動画など任意のPRクリエイティブを差し替え可能。</p>
        {elseif $thanks_variant == 'high' || $thanks_variant == 'low'}
            <p class="mock-note">※モック注記：パターン③＝サンクス＋誘導動線。Q1の回答（5・4／3以下）で表示を出し分け。高評価者のみストアレビューへ誘導し、低評価者は改善ヒアリングに接続（レビュー低評価の抑制）。PR案件にも同枠を利用可。</p>
        {else}
            <p class="mock-note">※モック注記：パターン①＝サンクスのみ。</p>
        {/if}
        </div>

    </div>
{/block}
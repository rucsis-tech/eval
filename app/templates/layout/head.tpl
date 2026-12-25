<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
{if $is_top|default:false}
  <title>Eval Mode｜全出走馬の好走確率と期待値を可視化</title>
{else}
  <title>{$title|escape}｜Eval Mode</title>
{/if}
<link rel="stylesheet" href="/css/common.css?v=20261225">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<meta name="theme-color" content="#0b0c10">
{* OGP *}
<meta property="og:site_name" content="Eval Mode">
<meta property="og:type" content="website">
<meta property="og:locale" content="ja_JP">
<meta property="og:url" content="{$title_url|default:$home_url|escape:'html'}">
{if $is_top|default:false}
  <meta property="og:title" content="Eval Mode｜全出走馬の好走確率と期待値を可視化">
{else}
  <meta property="og:title" content="{$title|escape}｜Eval Mode">
{/if}
<meta property="og:description" content="すべての馬券ファンの予想の土台に。全出走馬の勝利確率・複勝確率と、オッズから計算するリアルタイム期待値を配信。買い目の的中確率シミュレーションも使えます。">
<meta property="og:image" content="https://eval-mode.com/ogp.png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Eval Mode｜全出走馬の好走確率と期待値を可視化">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@master_eval">
<meta name="description" content="すべての馬券ファンの予想の土台に。全出走馬の勝利確率・複勝確率と、オッズから計算するリアルタイム期待値を配信。買い目の的中確率シミュレーションも使えます。">
{literal}
<script async src="https://www.googletagmanager.com/gtm.js?id=GTM-TK4Q4ZB6"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
</script>
{/literal}

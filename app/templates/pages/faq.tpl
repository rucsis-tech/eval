{* S5 よくある質問（フォーカスレイアウト・本文は faq.js で生成） *}
{extends file="layout/base_focus.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/pages/static.css">
    <link rel="stylesheet" href="/css/pages/faq.css?v=20261222">
{/block}

{block name="content"}
        <div class="page-head">
            <h1>よくある質問</h1>
            <p class="meta">FAQ</p>
        </div>

        <div id="faqContent"></div>
{/block}

{block name="scripts"}
    <script src="/js/pages/faq.js?v=20261222"></script>
{/block}
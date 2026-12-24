{* P17a お知らせ詳細 *}
{extends file="layout/base.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/topics/topics.css">
{/block}

{block name="content"}
    <div class="pc-wrap pc-topics" data-notice-id="{$notice_id|escape}">

        <div id="detailView">
            <div class="back-row">
                <a href="/topics/topics_top?tab=info">◀ お知らせ一覧へ戻る</a>
            </div>
            <div class="art" id="artWrap">
                {if !empty($Infos)}
                    <div class="a-meta">
                      <span class="n-lbl"></span><!-- 機能・New・重要を表示 -->
                      <span>{$Infos[0]->start_at|date_format:"Y-m-d"}</span>
                    </div>
                    <h1 class="a-title">{$Infos[0]->title}</h1>
                    <div class="a-body">
                        <p>{$Infos[0]->content}</p>
                    </div>
                {else}
                    <div class="a-body">
                        <p>お知らせはありません</p>
                    </div>
                {/if}
              </div>
        </div>
    </div>
{/block}

{block name="scripts"}
    <script src="/js/topics/topics_common.js"></script>
{/block}

{* P17 トピックス記事詳細 *}
{extends file="layout/base.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/topics/topics.css">
{/block}

{block name="content"}
    <div class="pc-wrap pc-topics" data-article-id="{$article_id|escape}">

        <div id="detailView">
            <div class="back-row"><a href="/topics/topics_top">◀ 一覧へ戻る</a></div>
            <div class="art" id="artWrap"></div>
            <div id="relWrap"></div>

            {if !empty($TopicsInfos)}
            <div class="art" id="artWrap">
            <div class="a-meta">
              <span class="b-cat">{$TopicsInfos["category"]}</span>
              <span>{$TopicsInfos["start_at"]|date_format:"Y-m-d H:i"}</span>
            </div>
            <h1 class="a-title">{$TopicsInfos["title"]}</h1>
            {*<div class="a-hero th-navy">{$TopicsInfos["image_id"]}</div>*}
            <div class="a-hero">
              <img src="{$TopicsInfos["hero_image"]}" alt="{$TopicsInfos["hero_image_alt"]}" width="100%">
              <p>{$TopicsInfos["hero_image_description"]}</p>
            </div>
            <div class="a-body">
              <p>{$TopicsInfos["content"]}</p>
            </div>
            <div class="a-actions">
              {*
              <button type="button" class="a-like" id="likeBtn">
                ♡ いいね 
                <span id="likeN">34</span>
              </button>
              *}
              <a href="https://x.com/intent/tweet?url=https://eval-mode.com/topics/topics_detail?id={$TopicsInfos["id"]}" target="_blank" rel="noopener noreferrer" class="x-share-btn a-share">𝕏 シェア</a>
            </div>
            {*
            <div class="a-tool">
              <div class="t-head">この記事に関連する攻略ツール</div>
              <a href="/tools/tools_detail?id=t303">
                <span class="g-ico">📈</span>
                <span class="g-title">WIN5 的中確率算出（シミュレーション）</span>
                <span class="g-price">無料</span>
              </a>
            </div>
          </div>
          <div id="relWrap">
            <div class="rel-head">関連記事</div>
            <ul class="card-list">
              <li class="card">
                <a href="/topics/topics_detail?id=2">
                  <div class="thumb th-red">
                    危険な
                    <br>
                    人気馬
                  </div>
                  <div class="body">
                    <h3>【東京11R／危険な人気馬】想定1人気も複勝率26.7%止まり 確率が示す“過剰人気”の根拠とは</h3>
                    <div class="meta">
                      <span class="b-cat">危険な人気馬</span>
                      2026-07-21 17:30
                      <span class="like">♡ 21</span>
                    </div>
                  </div>
                </a>
              </li>
              <li class="card">
                <a href="/topics/topics_detail?id=3">
                  <div class="body">
                    <h3>期待値100%超は「買えば勝てる」ではない 妙味チップの正しい読み方</h3>
                    <div class="meta">
                      <span class="b-cat">コラム</span>
                      2026-07-20 12:00
                      <span class="like">♡ 58</span>
                    </div>
                  </div>
                </a>
              </li>
            </ul>
          </div>
        </div>
        *}
        {else}
        <div class="art" id="artWrap">
            <div class="a-body">データが存在しません。</div>
        </div>
        {/if}
    </div>


    </div>


    </div>
{/block}

{block name="scripts"}
    <!--<script src="/js/topics/topics_common.js"></script>-->
    <!--<script src="/js/topics/topics_detail.js"></script>-->
{/block}

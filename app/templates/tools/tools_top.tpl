{* P2 おすすめ攻略ツール *}
{extends file="layout/base.tpl"}

{block name="extra_css"}
    <link rel="stylesheet" href="/css/tools/tools_top.css">
{/block}

{block name="content"}
    <div class="pc-wrap pc-tools pc-grid">

        <div class="g-full">
            <div class="page-head">
                <h1>おすすめ攻略ツール</h1>
                <span class="en">STRATEGY TOOLS</span>
            </div>
        </div>

        <div class="g-left">
            <div class="concept">
                <p class="lead">Eval Modeが配信する<b>全出走馬の好走確率</b>は、どんな予想法にも使える<b>すべての予想の土台</b>です。攻略ツールは、Eval Modeの確率と組み合わせて使える分析・予想です。ご自身のスタンスに合わせてご活用ください。</p>
            </div>
        </div>

        <div class="g-main">
            <div id="genreSections">
            <section>
                <div class="sec-title">
                    <h2>地方競馬 好走確率</h2>
                    <span class="rel-tag">先行配信</span>
                    <span class="cat-desc">補正なし・勝利／複勝確率</span>
                </div>

                <div class="goods">
                {foreach $tools_list as $tools}
                <a href="tools_detail?tool_type={$tools["tool_genre"]}&tool_id={$tools["kaisai_code"]}" {if $tools["is_open"] == false}style="pointer-events: none; opacity: 0.5;"{/if}>
                        <span class="g-ico g-navy">{if $tools["tool_icon"] == "night"}🌙{else}🏇{/if}</span>
                      <span class="g-body">
                      <span class="g-title">
                      {$tools["tool_title"]}
                      {if $tools["is_new"] == true}<span class="new">NEW</span>{/if}
                        </span>
                    <span class="g-desc">{$tools["tool_text"]}</span>
                  </span>
                  <span class="g-price subfree">
                    <b>{$tools["extra_text"]}</b>
                    <small>／{$tools["need_point"]}pt</small>
                  </span>
                </a>
                {/foreach}
            </div>

            </section>

            <section>
                <div class="sec-title"><h2>アンバサダー</h2><span class="en">AMBASSADOR</span></div>
                <div class="amb-intro">
                    <div class="amb-card">
                        <span class="amb-av"><img src="data:image/svg+xml;charset=utf-8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%20100%20100%22%3E%3Crect%20width%3D%22100%22%20height%3D%22100%22%20fill%3D%22%230d2b52%22%2F%3E%3Cpath%20d%3D%22M50%2018%20L80%2050%20L50%2082%20L20%2050%20Z%22%20fill%3D%22%2300c98d%22%2F%3E%3Cpath%20d%3D%22M50%2034%20L66%2050%20L50%2066%20L34%2050%20Z%22%20fill%3D%22%230d2b52%22%2F%3E%3C%2Fsvg%3E" alt="Eval" id="ambOfficialIcon"></span>
                        <div class="body">
                            <div class="head">
                                <span class="who">Eval</span>
                                <span class="xid">@master_eval</span>
                                <span class="badge-a">公式アンバサダー</span>
                            </div>
                            <p class="txt">確率で競馬を捉えるEvalの公式アカウント。パドック気配、穴馬の視点、的中報告まで、レース当日のリアルタイムな思考をXで発信中。</p>
                            <a class="follow" href="https://x.com/master_eval" target="_blank" rel="noopener">𝕏 フォローして最新ポストを見る ↗</a>
                        </div>
                    </div>
                    {* <a class="amb-entry" href="/pages/ambassadors">
                        <span class="stackav" id="ambStack"></span>
                        <span class="t"><b>アンバサダー一覧を見る</b><small id="ambCount"></small></span>
                        <span class="go">›</span>
                    </a> *}
                </div>
            </section>

            <div class="coexist">
                <p>Eval Modeは、他の予想法や予想サービスを置き換えるものではありません。<b>あらゆる予想の「土台」となるマスターデータ</b>として、お使いの手法と組み合わせてご活用ください。</p>
            </div>
        </div>

    </div>
{/block}

{block name="scripts"}
    <!--<script src="/js/tools/tools_top.js"></script>-->
{/block}

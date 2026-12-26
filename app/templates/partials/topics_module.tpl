{* TOP内トピックス／速報／お知らせモジュール（P1 モック #topicsModule 準拠） *}
<section id="topicsModule">
    <div class="sec-title"><h2>トピックス</h2><span class="en">TOPICS</span></div>
    <div class="c-tabs" data-evm-tabs="topics">
        <a class="on" href="#" data-tab="topics">トピックス</a>
        <a href="#" data-tab="flash">速報</a>
        <a href="#" data-tab="info">お知らせ</a>
    </div>
    <ul class="card-list" id="list-topics">
        {foreach from=$TopicsInfos item=topics_item name=topics_list}
            {if $smarty.foreach.topics_list.iteration <= 5}
                <li class="card"><a href="/topics/topics_detail?id={$topics_item["id"]}">
                    {*<div class="thumb th-navy">WIN5<br>確率構成</div>*}
                    <div class="thumb"><img src="{$topics_item["hero_image"]}" alt="{$topics_item["hero_image_alt"]}" width="100%"></div>
                    <div class="body">
                        <h3>{$topics_item["title"]}</h3>
                    <div class="meta">{$topics_item["start_at"]|date_format:'Y-m-d H:i'} <span class="b-new">NEW</span>{*<span class="like">♡ {$topics_item["good"]}</span>*}</div>
                    </div>
                </a></li>
            {/if}
        {/foreach}

        {*
        <li class="card"><a href="/topics/topics_detail?id=2">
            <div class="thumb th-red">危険な<br>人気馬</div>
            <div class="body">
                <h3>【東京11R／危険な人気馬】想定1人気も複勝率26.7%止まり 確率が示す“過剰人気”の根拠とは</h3>
                <div class="meta"><span class="badge b-pt">300pt</span>2026-07-13 17:30 <span class="b-new">NEW</span><span class="like">♡ 21</span></div>
            </div>
        </a></li>
        <li class="card"><a href="/topics/topics_detail?id=4">
            <div class="thumb th-green">ラップ<br>推奨</div>
            <div class="body">
                <h3>【ラップ推奨／ユリス】前半3F想定から導く展開利 本日の該当馬を開催別に一覧公開</h3>
                <div class="meta"><span class="badge b-pt">300pt</span>2026-07-13 12:00<span class="like">♡ 18</span></div>
            </div>
        </a></li>
        <li class="card"><a href="/topics/topics_detail?id=6">
            <div class="thumb th-gray">馬具<br>情報</div>
            <div class="body">
                <h3>【本日の馬具情報】初ブリンカー・チークピーシズ変更馬まとめ 確率上昇シグナルの見方も解説</h3>
                <div class="meta"><span class="badge b-free">無料</span>2026-07-12 17:00<span class="like">♡ 45</span></div>
            </div>
        </a></li>
        *}
    </ul>

    <ul class="info-list" id="list-flash" hidden>
        {foreach from=$NewsInfos item=news_item name=sokuhou}
                {if $smarty.foreach.sokuhou.iteration <= 5}
                    <li><a href="/?rc={$news_item->title|substr:0:16}"><span class="i-txt">{$news_item->content}</span><span class="date">{$news_item->start_at}</span></a></li>
                {/if}
        {/foreach}
    </ul>

    <ul class="info-list" id="list-info" hidden>
        {foreach from=$Infos item=info_item name=info_list}
            {if $smarty.foreach.info_list.iteration <= 5}
                <li><a href="/topics/info_detail?id={$info_item->id}"><span class="i-txt">{$info_item->title}</span><span class="date">{$info_item->start_at|date_format:'Y-m-d'}</span></a></li>
            {/if}
        {/foreach}
        {*
        <li><a href="/topics/info_detail?id=103"><span class="i-txt">【News】地方競馬（門別・高知・大井）の確率提供を開始しました</span><span class="date">07/10</span></a></li>
        <li><a href="/topics/info_detail?id=104"><span class="i-txt">【Info】ポイントの有効期限にご注意ください</span><span class="date">07/01</span></a></li>
        <li><a href="/topics/info_detail?id=105"><span class="i-txt">【お知らせ】アプリのプッシュ通知設定について</span><span class="date">06/24</span></a></li>
        *}
    </ul>

    <a class="read-more" href="/topics/topics_top" id="readMore">Read More...</a>
</section>

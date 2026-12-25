{* PC上部帯：ホーム画面追加・速報・アンケート（TOP モック .pc-top 準拠） *}
{if $show_pc_top|default:false}
<div class="pc-top">
    {*
    <div class="a2hs" id="a2hs" hidden role="link" tabindex="0">
        <span class="a-ico"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></span>
        <span class="a-txt">
            <span class="a-t">ホーム画面に追加</span><br>
            <span class="a-d">確率テーブルへアプリのようにワンタップで。<b>追加のしかた →</b></span>
        </span>
        <span class="a-btn">追加する</span>
        <span class="a-x" id="a2hsClose" aria-label="閉じる">×</span>
    </div>
    *}
    <div class="flash">
        <span class="lbl">速報</span>
        <div class="ticker" id="ticker">
            {foreach from=$NewsInfos item=news_item name=sokuhou}
                {if $smarty.foreach.sokuhou.iteration <= 5}
                    <a class="{if $smarty.foreach.sokuhou.first}show{/if}" href="/?rc={$news_item->title|substr:0:16}">{$news_item->content}</a>
                {/if}
            {/foreach}
        </div>
        <a class="more" href="#" id="flashMore">一覧 ▶</a>
    </div>

    {* <div class="surveybar">
        <span class="lbl">アンケート</span>
        <a class="q" href="/simulation/sim_win5">Q. 今週のWIN5、Eval確率上位で構成するなら何点まで買う？</a>
        <a class="ans-btn" href="/enquete/enquete_top">回答<small>🎁50pt</small></a>
        <a class="more" href="/enquete/enquete_top">一覧 ▶</a>
    </div> *}
</div>
{/if}

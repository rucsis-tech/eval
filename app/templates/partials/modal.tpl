{* キャンペーンモーダル（暫定: #modalSlides は空・modal_data.js で投入。本番: $campaign_modals を foreach で描画） *}
<div class="modal-overlay hidden" id="campaignModal" data-audience="{$campaign_modal_audience|default:'guest'|escape:'html'}">
    <div class="modal">
        <span class="m-count" id="mCount" hidden></span>
        <span class="m-close" id="modalClose">×</span>
        <div class="modal-slides" id="modalSlides"></div>
        <div class="m-foot">
            <a class="m-btn" href="#" id="mCta"></a>
            <a class="m-skip" href="#" id="modalSkip">閉じる</a>
            <div class="m-dots" id="mDots"></div>
        </div>
    </div>
</div>
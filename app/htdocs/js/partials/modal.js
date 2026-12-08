/**
 * Eval MODE - partials/modal.js
 * キャンペーン告知モーダル（複数枚・連続表示）。
 * 暫定: modal_data.js でスライド生成。本番: modal.tpl の Smarty 描画を優先。
 */
(function () {
    'use strict';

    let overlay = null;
    let slidesContainer = null;
    let slides = [];
    let mIdx = 0;
    let bound = false;

    function slideHtml(m, hidden) {
        const vis = hidden ? ' hidden' : '';
        return (
            `<div class="modal-slide${vis}" data-modal-id="${escapeAttr(m.id)}"` +
            ` data-cta="${escapeAttr(m.cta)}" data-href="${escapeAttr(m.href)}">` +
            `<div class="m-visual ${escapeAttr(m.visual)}">` +
            '<div><span class="m-lbl">' +
            escapeHtml(m.lbl) +
            '</span><h2>' +
            m.title +
            '</h2><p>' +
            escapeHtml(m.desc) +
            '</p></div></div></div>'
        );
    }

    function syncCtaFromSlide() {
        const cta = document.getElementById('mCta');
        const slide = slides[mIdx];
        if (!cta || !slide) return;
        cta.textContent = slide.dataset.cta || '';
        cta.href = slide.dataset.href || '#';
    }

    function escapeHtml(s) {
        return String(s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function escapeAttr(s) {
        return escapeHtml(s).replace(/'/g, '&#39;');
    }

    function collectSlides() {
        slides = slidesContainer
            ? Array.from(slidesContainer.querySelectorAll('.modal-slide'))
            : [];
    }

    function updateChrome() {
        const multi = slides.length > 1;
        const last = mIdx === slides.length - 1;
        const cnt = document.getElementById('mCount');
        if (cnt) {
            cnt.hidden = !multi;
            cnt.textContent = 'お知らせ ' + (mIdx + 1) + ' / ' + slides.length;
        }
        const dots = document.getElementById('mDots');
        if (dots) {
            dots.innerHTML = multi
                ? slides.map((_, i) => `<i class="${i === mIdx ? 'on' : ''}"></i>`).join('')
                : '';
        }
        const skip = document.getElementById('modalSkip');
        if (skip) {
            skip.textContent = multi && !last ? '閉じて次のお知らせへ' : '閉じる';
        }
    }

    function showSlide(index) {
        if (!slides.length) {
            overlay.classList.add('hidden');
            return;
        }
        mIdx = Math.max(0, Math.min(index, slides.length - 1));
        slides.forEach((el, i) => {
            el.classList.toggle('hidden', i !== mIdx);
        });
        syncCtaFromSlide();
        updateChrome();
        overlay.classList.remove('hidden');
    }

    function closeModal() {
        if (mIdx < slides.length - 1) {
            showSlide(mIdx + 1);
        } else {
            overlay.classList.add('hidden');
        }
    }

    function setSlidesFromData(items) {
        if (!slidesContainer) return;
        if (!items || !items.length) {
            slidesContainer.innerHTML = '';
            collectSlides();
            overlay.classList.add('hidden');
            return;
        }
        slidesContainer.innerHTML = items
            .map((m, i) => slideHtml(m, i !== 0))
            .join('');
        collectSlides();
        showSlide(0);
    }

    function openModal() {
        if (!slides.length) {
            overlay.classList.add('hidden');
            return;
        }
        showSlide(0);
    }

    /** 暫定：TOP モック再生（modal_data.js）用 */
    function openWithAudience(audience) {
        if (window.EvmCampaignModalMock && typeof window.EvmCampaignModalMock.resolveList === 'function') {
            setSlidesFromData(window.EvmCampaignModalMock.resolveList(audience || 'guest'));
        } else {
            openModal();
        }
    }

    function bindEvents() {
        if (bound) return;
        bound = true;
        document.getElementById('modalClose').addEventListener('click', closeModal);
        document.getElementById('modalSkip').addEventListener('click', e => {
            e.preventDefault();
            closeModal();
        });
        overlay.addEventListener('click', e => {
            if (e.target === overlay) closeModal();
        });
    }

    function defaultAudience() {
        return overlay?.dataset.audience || 'guest';
    }

    function init() {
        overlay = document.getElementById('campaignModal');
        slidesContainer = document.getElementById('modalSlides');
        if (!overlay || !slidesContainer) return;
        bindEvents();
        collectSlides();
        if (slides.length) {
            showSlide(0);
            return;
        }
        if (window.EvmCampaignModalMock && typeof window.EvmCampaignModalMock.resolveList === 'function') {
            setSlidesFromData(window.EvmCampaignModalMock.resolveList(defaultAudience()));
            return;
        }
        overlay.classList.add('hidden');
    }

    window.EvmCampaignModal = {
        open: openModal,
        openWithAudience,
        setSlidesFromData,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
// Contract: <div class="swiper" data-risyn-slider='{ Swiper options }'><div class="swiper-wrapper"><div class="swiper-slide">…
(() => {
    const init = (element) => {
        if (element.swiper) return;
        const prevEl = element.querySelector('.swiper-button-prev');
        const nextEl = element.querySelector('.swiper-button-next');
        new Swiper(element, {
            spaceBetween: 16,
            watchOverflow: true,
            ...(prevEl && nextEl ? { navigation: { prevEl, nextEl } } : {}),
            ...JSON.parse(element.dataset.risynSlider || '{}'),
        });
    };
    document.querySelectorAll('[data-risyn-slider]').forEach(init);
})();

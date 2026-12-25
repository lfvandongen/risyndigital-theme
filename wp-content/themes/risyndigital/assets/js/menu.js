// Mobile menu: open, close and submenus.
document.addEventListener('DOMContentLoaded', () => {
    const drawer = document.getElementById('menu-drawer');
    const trigger = document.querySelector('[aria-controls="menu-drawer"]');
    if (!drawer || !trigger) {
        return;
    }
    const duration = matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 200;
    let timer;

    const open = () => {
        clearTimeout(timer);
        drawer.showModal();
        drawer.getBoundingClientRect();
        drawer.classList.add('is-open');
        trigger.setAttribute('aria-expanded', 'true');
    };

    const close = () => {
        drawer.classList.remove('is-open');
        timer = setTimeout(() => drawer.close(), duration);
    };

    const setState = (item, state) => {
        item.classList.toggle('is-open', state);
        item.querySelector(':scope > .submenu-toggle').setAttribute('aria-expanded', state);
    };

    // Folds a submenu open or closed from its current height, so a double click never jumps.
    const toggle = (item) => {
        const menu = item.querySelector(':scope > .sub-menu');
        const state = item.querySelector(':scope > .submenu-toggle').getAttribute('aria-expanded') !== 'true';
        const from = menu.offsetHeight;
        menu.getAnimations().forEach((animation) => animation.cancel());
        setState(item, true);
        const animation = menu.animate({ height: [`${from}px`, `${state ? menu.scrollHeight : 0}px`] }, { duration, easing: 'ease-out' });
        item.querySelector(':scope > .submenu-toggle').setAttribute('aria-expanded', state);
        animation.onfinish = () => setState(item, state);
    };

    // The branch of the current page is already open.
    drawer.querySelectorAll('.current-menu-ancestor').forEach((item) => setState(item, true));

    trigger.addEventListener('click', open);
    drawer.addEventListener('cancel', (event) => {
        event.preventDefault();
        close();
    });
    drawer.addEventListener('close', () => {
        drawer.classList.remove('is-open');
        trigger.setAttribute('aria-expanded', 'false');
    });

    drawer.addEventListener('click', (event) => {
        const link = event.target.closest('a');
        const button = event.target.closest('.submenu-toggle');
        const parent = link && link.getAttribute('href') === '#' && link.parentElement.querySelector(':scope > .submenu-toggle');

        if (button || parent) {
            event.preventDefault();
            toggle((button || parent).parentElement);
        } else if (event.target === drawer || event.target.closest('.drawer-close') || link?.hash) {
            close();
        }
    });

    // Close when the screen becomes wide enough for the normal menu.
    addEventListener('resize', () => {
        if (drawer.open && !trigger.getClientRects().length) {
            drawer.close();
        }
    });
});

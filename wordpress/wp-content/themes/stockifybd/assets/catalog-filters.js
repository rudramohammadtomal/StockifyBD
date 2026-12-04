(() => {
    const panel = document.querySelector('.filter-panel');
    const sheet = document.querySelector('.filter-sheet');
    if (!panel || !sheet) return;
    const content = panel.querySelector('.filter-content');
    const trigger = panel.querySelector('summary');
    const close = content.querySelector('[data-close-filters]');
    const mobile = window.matchMedia('(max-width: 760px)');

    function syncLayout() {
        if (sheet.open) sheet.close();
        panel.open = !mobile.matches;
        if (mobile.matches && typeof sheet.showModal === 'function') {
            trigger.setAttribute('aria-haspopup', 'dialog');
        } else {
            trigger.removeAttribute('aria-haspopup');
        }
    }
    trigger.addEventListener('click', event => {
        if (!mobile.matches || typeof sheet.showModal !== 'function') return;
        event.preventDefault();
        sheet.append(content);
        sheet.showModal();
        document.documentElement.classList.add('filters-open');
        close.focus();
    });
    close.addEventListener('click', () => sheet.close());
    sheet.addEventListener('click', event => {
        if (event.target === sheet) sheet.close();
    });
    sheet.addEventListener('close', () => {
        panel.append(content);
        content.querySelector('form').reset();
        document.documentElement.classList.remove('filters-open');
        trigger.focus({preventScroll: true});
    });
    mobile.addEventListener('change', syncLayout);
    syncLayout();
})();

(() => {
    const batches = document.querySelectorAll('.sbd-home-batch[data-batch]');
    if (!batches.length || !window.IntersectionObserver) return;
    const observer = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            const batch = entry.target;
            observer.unobserve(batch);
            load(batch);
        }
    }, {rootMargin: '650px 0px'});
    async function load(batch) {
        try {
            const response = await fetch(batch.dataset.batch, {credentials: 'same-origin'});
            if (!response.ok) throw Error('Batch request failed');
            const result = await response.json();
            if (!result.success || typeof result.data !== 'string') throw Error('Incomplete product batch');
            // Keep the focused link usable when a keyboard shopper reaches an unfinished batch.
            if (batch.contains(document.activeElement)) {
                const onBlur = () => queueMicrotask(() => {
                    if (batch.contains(document.activeElement)) return;
                    batch.removeEventListener('focusout', onBlur);
                    replace(batch, result.data);
                });
                batch.addEventListener('focusout', onBlur);
            } else {
                replace(batch, result.data);
            }
        } catch {
            if (batch.querySelector('.sbd-retry')) return;
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.className = 'button sbd-retry';
            retry.textContent = 'Load product details';
            retry.addEventListener('click', () => { retry.remove(); load(batch); });
            batch.append(retry);
        }
    }
    function replace(batch, html) {
        batch.innerHTML = html;
        batch.removeAttribute('data-batch');
    }
    for (const batch of batches) observer.observe(batch);
})();

(() => {
    const form = document.querySelector('.quick-search');
    if (form) {
        const input = form.querySelector('[name=s]'), list = form.querySelector('.suggestions');
        const status = form.querySelector('[role=status]');
        let timer, request, current = -1;
        function close() {
            clearTimeout(timer);
            request?.abort();
            current = -1;
            list.hidden = true;
            input.setAttribute('aria-expanded','false');
            input.removeAttribute('aria-activedescendant');
        }
        function option(name, url, item) {
            const row = document.createElement('a');
            row.href = url; row.id = 'sbd-option-'+list.children.length;
            row.setAttribute('role','option'); row.tabIndex = -1;
            if (item?.image) {
                const img = new Image(40,40);
                img.alt = ''; img.src = item.image; row.append(img);
            }
            const label = document.createElement('span'); label.textContent = name; row.append(label);
            if (item?.price) {
                const price = document.createElement('small'); price.textContent = item.price; row.append(price);
            }
            list.append(row);
        }
        function queue() {
            close();
            const q = input.value.trim();
            if (q.length < 2 || q.length > 80) return;
            timer = setTimeout(async () => {
                const controller = new AbortController(); request = controller;
                const url = new URL(form.dataset.suggest);
                url.searchParams.set('q',q);
                try {
                    const resp = await fetch(url,{signal:controller.signal,credentials:'omit'});
                    if (!resp.ok) return;
                    const items = await resp.json();
                    if (controller.signal.aborted || input.value.trim() !== q || document.activeElement !== input) return;
                    list.replaceChildren();
                    for (const item of items) option(item.name,item.url,item);
                    const all = new URL(form.action);
                    all.search = new URLSearchParams(new FormData(form));
                    option('See all results for “'+q+'”',all.href);
                    list.lastChild.className='all-results';
                    status.textContent = items.length+' product suggestions';
                    list.hidden=false; input.setAttribute('aria-expanded','true');
                } catch { /* The standard search form stays available. */ }
            },200);
        }
        input.addEventListener('input',e=>{ if (!e.isComposing) queue(); });
        input.addEventListener('compositionend',queue);
        input.addEventListener('focus',queue);
        input.addEventListener('keydown',e=>{
            if (e.key==='Escape') { close(); return; }
            if (list.hidden) return;
            const rows=[...list.children];
            if (e.key==='Enter' && current>=0) { e.preventDefault(); rows[current].click(); }
            if (!['ArrowDown','ArrowUp'].includes(e.key)) return;
            e.preventDefault();
            current=e.key==='ArrowDown'?(current+1)%rows.length:(current<=0?rows.length-1:current-1);
            rows.forEach((r,i)=>r.setAttribute('aria-selected',String(i===current)));
            input.setAttribute('aria-activedescendant',rows[current].id);
            rows[current].scrollIntoView({block:'nearest'});
        });
        form.addEventListener('focusout',e=>{ if (!form.contains(e.relatedTarget)) close(); });
        list.addEventListener('mousedown',e=>e.preventDefault());
        document.addEventListener('pointerdown',e=>{ if (!form.contains(e.target)) close(); });
    }
    document.querySelectorAll('.browse-menu').forEach(menu=>{
        document.addEventListener('pointerdown',e=>{ if (menu.open && !menu.contains(e.target)) menu.open=false; });
        menu.addEventListener('keydown',e=>{ if (e.key==='Escape') { menu.open=false; menu.querySelector('summary').focus(); } });
    });

    const cart=document.querySelector('.cart-link');
    let countRequest;
    async function syncCart() {
        if (!cart) return;
        const badge=cart.querySelector('.cart-quantity');
        if (!badge) return;
        countRequest?.abort();
        const controller=new AbortController(); countRequest=controller;
        try {
            const resp=await fetch(cart.dataset.count,{cache:'no-store',signal:controller.signal});
            if (!resp.ok) return;
            const {count}=await resp.json();
            if (!Number.isFinite(count)) return;
            badge.textContent=count; badge.setAttribute('aria-label',count+' item'+(count===1?'':'s'));
        } catch {}
    }
    window.addEventListener('pageshow',e=>{ if (e.persisted) syncCart(); });
    document.addEventListener('visibilitychange',()=>{ if (!document.hidden && (document.cookie.includes('woocommerce_items_in_cart=') || Number(cart?.querySelector('.cart-quantity')?.textContent)>0)) syncCart(); });
    if (window.jQuery) jQuery(document.body).on('updated_wc_div removed_from_cart',syncCart);

    // The browser owns history traversal; a per-entry fallback also handles reloads with cache disabled.
    if (location.hash || document.body.matches('.woocommerce-cart,.woocommerce-checkout,.woocommerce-account') || !history.replaceState) return;
    const saved=history.state?.sbdScroll;
    const kind=performance.getEntriesByType('navigation')[0]?.type;
    let interacted=false;
    for (const event of ['wheel','touchstart','pointerdown','keydown']) addEventListener(event,()=>{interacted=true;},{once:true,passive:true});
    window.addEventListener('pagehide',()=>{
        try { history.replaceState({...history.state,sbdScroll:[scrollX,scrollY]},''); } catch {}
    });
    window.addEventListener('pageshow',e=>{
        if (e.persisted || interacted || !Array.isArray(saved) || !['reload','back_forward'].includes(kind)) return;
        requestAnimationFrame(()=>{ if (!interacted) window.scrollTo({left:saved[0],top:saved[1],behavior:'instant'}); });
    });
})();

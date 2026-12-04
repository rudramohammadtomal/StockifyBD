(() => {
  function exchange(token) {
    if (document.body.dataset.guest !== '1') return;
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = document.body.dataset.exchange;
    for (const [name, value] of Object.entries({intent:'exchange', access:token})) {
      const input = document.createElement('input');
      Object.assign(input, {type:'hidden', name, value});
      form.append(input);
    }
    document.body.append(form);
    form.submit();
  }
  function openFragment() {
    const fragment = location.hash.slice(1);
    if (!fragment.startsWith('t=')) return;
    history.replaceState(null, '', location.pathname + location.search);
    if (/^t=[a-f0-9]{64}$/.test(fragment)) exchange(fragment.slice(2));
  }
  window.addEventListener('hashchange', openFragment);
  // The issued link can point at the same page as the issuing POST.
  const issued = document.getElementById('open-private');
  if (issued) issued.addEventListener('click', event => {
    event.preventDefault();
    exchange(issued.hash.slice(3));
  });
  openFragment();
  const copy = document.getElementById('copy');
  if (copy && navigator.clipboard) {
    copy.hidden = false;
    copy.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(document.getElementById('parcel-code').textContent);
        copy.textContent = copy.dataset.copied;
      } catch {
        const range = document.createRange();
        range.selectNodeContents(document.getElementById('parcel-code'));
        window.getSelection().removeAllRanges();
        window.getSelection().addRange(range);
      }
    });
  }
  const refresh = document.querySelector('[data-refresh]');
  if (refresh) refresh.addEventListener('click', () => { refresh.textContent = refresh.dataset.loading; });
})();

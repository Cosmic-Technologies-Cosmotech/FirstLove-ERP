const names = ['leader_id', 'bacenta_leader_id', 'member_id', 'service_id', 'ministry', 'bacenta_id', 'bacenta_a', 'bacenta_b'];
document.querySelectorAll('select').forEach((select, index) => {
    if (!names.includes(select.name) || select.multiple || select.disabled) return;
    const remote = select.dataset.memberSearch;
    const wrapper = document.createElement('div');
    wrapper.className = 'fl-picker';
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'fl-picker-trigger';
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-expanded', 'false');
    const panel = document.createElement('div');
    panel.className = 'fl-picker-panel';
    panel.hidden = true;
    panel.id = 'picker-panel-' + index;
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-label', 'Search options');
    trigger.setAttribute('aria-controls', panel.id);
    const input = document.createElement('input');
    input.type = 'search';
    input.placeholder = remote ? 'Search name or phone…' : 'Search options…';
    input.setAttribute('aria-label', input.placeholder);
    input.autocomplete = 'off';
    const list = document.createElement('div');
    list.className = 'fl-picker-results';
    const status = document.createElement('p');
    status.className = 'fl-picker-status';
    status.setAttribute('role', 'status');
    panel.append(input, list, status);
    select.after(wrapper);
    wrapper.append(trigger, panel);
    // Keep native form validation and submitted values.
    select.classList.add('fl-native-select');
    select.tabIndex = -1;
    const label = select.id && document.querySelector('label[for="' + CSS.escape(select.id) + '"]');
    if (label) {
        label.id ||= 'picker-label-' + index;
        trigger.setAttribute('aria-labelledby', label.id + ' picker-value-' + index);
    }
    trigger.id = 'picker-value-' + index;
    let timer, controller, version = 0;
    const sync = () => { trigger.textContent = select.selectedOptions[0]?.textContent || 'Choose an option'; };
    const close = (focus = false) => {
        panel.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        clearTimeout(timer);
        controller?.abort();
        version++;
        if (focus) trigger.focus();
    };
    const choose = (row) => {
        let option = [...select.options].find(option => option.value === String(row.id));
        if (!option) { option = new Option(row.text, String(row.id)); select.add(option); }
        select.value = String(row.id);
        select.dispatchEvent(new Event('change', { bubbles: true }));
        close(true);
    };
    const render = (rows) => {
        list.replaceChildren();
        rows.forEach(row => {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = row.text;
            button.className = String(row.id) === select.value ? 'is-selected' : '';
            button.addEventListener('click', () => choose(row));
            list.append(button);
        });
    };
    const search = async () => {
        const current = ++version;
        controller?.abort();
        if (!remote) {
            const rows = [...select.options].filter(option => !option.disabled && option.textContent.toLocaleLowerCase().includes(input.value.toLocaleLowerCase()))
                .map(option => ({ id: option.value, text: option.textContent }));
            render(rows);
            status.textContent = rows.length ? rows.length + ' options' : 'No matching options.';
            return;
        }
        controller = new AbortController();
        list.replaceChildren();
        status.textContent = 'Searching members…';
        try {
            const url = new URL(remote, location.origin);
            url.searchParams.set('q', input.value.trim());
            const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!response.ok) throw new Error('Search unavailable');
            const data = await response.json();
            if (current !== version || panel.hidden) return;
            render([{ id: '', text: 'No leader assigned' }, ...data.results]);
            status.textContent = data.more ? 'Showing 20 matches. Keep typing to narrow your search.' : (data.results.length ? data.results.length + ' members found' : 'No matching members.');
        } catch (error) {
            if (error.name !== 'AbortError' && current === version) status.textContent = 'Search could not load. Type again to retry.';
        }
    };
    trigger.addEventListener('click', () => {
        if (!panel.hidden) return close();
        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        input.value = '';
        input.focus();
        search();
    });
    input.addEventListener('input', () => {
        clearTimeout(timer);
        controller?.abort();
        version++;
        list.replaceChildren();
        status.textContent = 'Searching…';
        timer = setTimeout(search, remote ? 250 : 0);
    });
    panel.addEventListener('keydown', event => {
        if (event.key === 'Escape') { event.preventDefault(); close(true); }
        if (['ArrowDown', 'ArrowUp'].includes(event.key)) {
            event.preventDefault();
            const targets = [input, ...list.querySelectorAll('button')];
            const next = (targets.indexOf(document.activeElement) + (event.key === 'ArrowDown' ? 1 : -1) + targets.length) % targets.length;
            targets[next].focus();
        }
        if (event.key === 'Enter' && event.target === input) event.preventDefault();
    });
    wrapper.addEventListener('focusout', () => setTimeout(() => { if (!wrapper.contains(document.activeElement)) close(); }, 0));
    document.addEventListener('click', event => { if (!wrapper.contains(event.target)) close(); });
    select.addEventListener('change', sync);
    select.addEventListener('invalid', event => { event.preventDefault(); trigger.focus(); trigger.click(); status.textContent = 'Please choose an option.'; });
    select.form?.addEventListener('reset', () => setTimeout(sync));
    window.addEventListener('pageshow', sync);
    sync();
});

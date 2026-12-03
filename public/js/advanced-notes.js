(() => {
    const root = document.getElementById('advanced-notes');
    const api = root.dataset.api;
    const notesApi = root.dataset.notesApi;
    const user = document.querySelector('meta[name="notes-user"]').content;
    const el = id => document.getElementById(id);
    let selected = null;
    let password = '';

    async function request(path = '', options = {}) {
        const response = await fetch((options.notes ? notesApi : api) + path, {
            method: options.method || 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Notes-User': user,
                ...((options.password ?? password) ? { 'X-Note-Password-Encoded': encodeURIComponent(options.password ?? password) } : {}),
            },
            ...(options.body ? { body: JSON.stringify(options.body) } : {}),
        });
        if (!response.ok) {
            let message = 'The request failed. Please try again.';
            try {
                const data = await response.json();
                message = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || message);
            } catch (_) { /* Keep the generic error. */ }
            throw new Error(message);
        }
        return response.status === 204 ? null : response.json();
    }

    // Never leave a local copy when making a previously private note protected or shared.
    async function clearOfflineCopy(noteId) {
        const db = await new Promise((resolve, reject) => {
            const open = indexedDB.open('notesapp-hung', 1);
            open.onupgradeneeded = () => open.result.createObjectStore('workspaces');
            open.onsuccess = () => resolve(open.result);
            open.onerror = () => reject(open.error);
        });
        try {
            await new Promise((resolve, reject) => {
                const tx = db.transaction('workspaces', 'readwrite');
                const store = tx.objectStore('workspaces');
                const read = store.get(user);
                let pending = false;
                read.onsuccess = () => {
                    const state = read.result;
                    if (!state) return;
                    pending = (state.queue || []).some(change => String(change.id) === String(noteId));
                    if (pending) { tx.abort(); return; }
                    state.notes = (state.notes || []).filter(note => String(note.id) !== String(noteId));
                    store.put(state, user);
                };
                tx.oncomplete = () => resolve();
                tx.onerror = () => reject(tx.error || new Error('Could not update offline data.'));
                tx.onabort = () => reject(pending ? new Error('Sync pending changes for this note before changing its security settings.') : (tx.error || new Error('Could not update offline data.')));
            });
        } finally { db.close(); }
    }

    function message(text, error = false) {
        const box = el('advanced-message');
        box.textContent = text;
        box.className = `alert ${error ? 'alert-danger' : 'alert-success'}`;
    }

    async function action(callback) {
        try { await callback(); } catch (error) { message(error.message, true); }
    }

    function makeButton(text, callback, css = 'btn btn-sm btn-outline-primary') {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = css;
        button.textContent = text;
        button.addEventListener('click', () => action(callback));
        return button;
    }

    function renderList(id, items, owner) {
        const list = el(id);
        list.replaceChildren();
        if (owner) {
            el('owned-count').textContent = items.length;
            if (!items.length) {
                const empty = document.createElement('p');
                empty.className = 'my-notes-empty';
                empty.textContent = 'No notes yet. Create one above to get started.';
                list.append(empty);
                return;
            }
            items.forEach(item => {
                const button = makeButton('', () => choose(item, true), 'my-note-item');
                button.dataset.noteId = item.id;
                const icon = document.createElement('span');
                icon.className = 'my-note-icon';
                icon.setAttribute('aria-hidden', 'true');
                icon.textContent = item.locked ? '🔒' : '▤';
                const info = document.createElement('span');
                info.className = 'my-note-info';
                const title = document.createElement('span');
                title.className = 'my-note-title';
                title.textContent = item.title || `Note #${item.id}`;
                const detail = document.createElement('span');
                detail.className = 'my-note-detail';
                detail.textContent = item.locked ? 'Password protected' : 'Personal note';
                const arrow = document.createElement('span');
                arrow.className = 'my-note-arrow';
                arrow.setAttribute('aria-hidden', 'true');
                arrow.textContent = '›';
                info.append(title, detail);
                button.append(icon, info, arrow);
                list.append(button);
            });
            updateOwnedSelection();
            return;
        }
        if (!items.length) { list.textContent = 'No notes yet.'; return; }
        items.forEach(item => {
            const row = document.createElement('div');
            row.className = 'list-group-item px-0';
            const title = `${item.locked ? '🔒 ' : ''}${item.title || `Note #${item.id}`}`;
            row.append(makeButton(title, () => choose(item, owner), 'btn btn-link text-start p-0'));
            if (!owner) {
                const detail = document.createElement('small');
                detail.className = 'd-block text-muted';
                const time = new Date(item.shared_at.replace(' ', 'T'));
                detail.textContent = `${item.owner_name} (${item.owner_email}) · ${item.permission === 'edit' ? 'Can edit' : 'Read only'} · ${isNaN(time) ? item.shared_at : time.toLocaleString()}`;
                row.append(detail);
            }
            list.append(row);
        });
    }

    function updateOwnedSelection() {
        el('owned-list').querySelectorAll('.my-note-item').forEach(button => {
            const active = selected && selected.owner && String(selected.id) === button.dataset.noteId;
            button.classList.toggle('is-active', Boolean(active));
            button.setAttribute('aria-pressed', String(Boolean(active)));
        });
    }

    async function refreshLists() {
        const [owned, shared] = await Promise.all([request('', { notes: true }), request('/shared')]);
        renderList('owned-list', owned, true);
        renderList('shared-list', shared, false);
    }

    async function choose(item, owner) {
        selected = { ...item, owner };
        updateOwnedSelection();
        password = '';
        el('current-password').value = '';
        el('password-form').reset();
        el('share-form').reset();
        el('note-placeholder').hidden = true;
        el('note-panel').hidden = false;
        el('note-details').hidden = true;
        el('note-heading').textContent = item.locked ? `🔒 Note #${item.id}` : (item.title || `Note #${item.id}`);
        el('note-meta').textContent = owner ? 'Your note' : `Shared by ${item.owner_name} · ${item.permission === 'edit' ? 'Can edit' : 'Read only'}`;
        el('unlock-form').hidden = !item.locked;
        if (!item.locked) await openNote();
    }

    async function openNote() {
        const note = await request(`/${selected.id}`, { notes: true });
        selected.revision = note.revision;
        el('note-heading').textContent = note.title;
        el('edit-title').value = note.title;
        el('edit-content').value = note.content || '';
        const writable = selected.owner || selected.permission === 'edit';
        el('edit-title').disabled = !writable;
        el('edit-content').disabled = !writable;
        el('save-note').hidden = !writable;
        el('owner-controls').hidden = !selected.owner;
        el('remove-password').hidden = !selected.locked;
        el('current-confirm-row').hidden = !selected.locked;
        el('confirm-current-password').value = '';
        el('unlock-form').hidden = true;
        el('note-details').hidden = false;
        if (selected.owner) await refreshShares();
    }

    async function refreshShares() {
        const shares = await request(`/${selected.id}/shares`);
        const list = el('share-list');
        list.replaceChildren();
        if (!shares.length) { list.textContent = 'Not shared yet.'; return; }
        shares.forEach(share => {
            const row = document.createElement('div');
            row.className = 'd-flex align-items-center justify-content-between gap-2 mb-2';
            const label = document.createElement('span');
            label.textContent = `${share.email} · ${share.permission === 'edit' ? 'Can edit' : 'Read only'}`;
            row.append(label, makeButton('Revoke', async () => {
                if (!confirm(`Remove ${share.email}'s access?`)) return;
                await request(`/${selected.id}/shares/${share.id}`, { method: 'DELETE' });
                await refreshShares();
                message('Access revoked.');
            }, 'btn btn-sm btn-outline-danger'));
            list.append(row);
        });
    }

    el('note-create').addEventListener('submit', event => {
        event.preventDefault();
        action(async () => {
            await request('', { notes: true, method: 'POST', body: { title: el('new-title').value, content: el('new-content').value } });
            event.target.reset();
            await refreshLists();
            message('Note created. Select it from My notes.');
        });
    });
    el('unlock-form').addEventListener('submit', event => {
        event.preventDefault();
        action(async () => { password = el('current-password').value; await openNote(); el('current-password').value = ''; });
    });
    el('note-edit').addEventListener('submit', event => {
        event.preventDefault();
        action(async () => {
            const saved = await request(`/${selected.id}`, { notes: true, method: 'PATCH', body: { title: el('edit-title').value, content: el('edit-content').value, base_revision: selected.revision } });
            selected.revision = saved.revision;
            el('note-heading').textContent = el('edit-title').value;
            await refreshLists();
            message('Changes saved.');
        });
    });
    el('password-form').addEventListener('submit', event => {
        event.preventDefault();
        action(async () => {
            const newPassword = el('new-password').value;
            await clearOfflineCopy(selected.id);
            await request(`/${selected.id}/password`, { method: 'PUT', password: selected.locked ? el('confirm-current-password').value : '', body: { password: newPassword, password_confirmation: el('confirm-password').value } });
            password = newPassword;
            selected.locked = true;
            event.target.reset();
            el('remove-password').hidden = false;
            el('current-confirm-row').hidden = false;
            await refreshLists();
            message('Note password updated.');
        });
    });
    el('remove-password').addEventListener('click', () => action(async () => {
        if (!confirm('Remove password protection from this note?')) return;
        await request(`/${selected.id}/password`, { method: 'DELETE', password: el('confirm-current-password').value });
        password = '';
        selected.locked = false;
        el('remove-password').hidden = true;
        el('current-confirm-row').hidden = true;
        el('confirm-current-password').value = '';
        await refreshLists();
        message('Password protection removed.');
    }));
    el('share-form').addEventListener('submit', event => {
        event.preventDefault();
        action(async () => {
            const emails = el('share-emails').value.split(',').map(email => email.trim()).filter(Boolean);
            await clearOfflineCopy(selected.id);
            await request(`/${selected.id}/shares`, { method: 'PUT', body: { emails, permission: el('share-permission').value } });
            event.target.reset();
            await refreshShares();
            message('Sharing permissions saved.');
        });
    });
    el('delete-note').addEventListener('click', () => action(async () => {
        if (!confirm('Delete this note?')) return;
        await request(`/${selected.id}`, { method: 'DELETE' });
        selected = null;
        password = '';
        el('note-panel').hidden = true;
        el('note-placeholder').hidden = false;
        await refreshLists();
        message('Note deleted.');
    }));
    action(refreshLists);
})();

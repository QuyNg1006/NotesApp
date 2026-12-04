// Only non-sensitive appearance preferences are stored in this tab for offline use.
(() => {
    const root = document.documentElement;
    const user = document.querySelector('meta[name="notes-user"]')?.content;
    try {
        if (user) {
            sessionStorage.setItem('notes-preferences', JSON.stringify({user, theme: root.dataset.bsTheme, font: root.dataset.noteFont, color: root.dataset.noteColor}));
        } else {
            const p = JSON.parse(sessionStorage.getItem('notes-preferences') || 'null');
            if (!p || p.user !== sessionStorage.getItem('notes-user')) return;
            if (['light','dark'].includes(p.theme)) root.dataset.bsTheme = p.theme;
            if (['small','medium','large'].includes(p.font)) root.dataset.noteFont = p.font;
            if (['default','yellow','blue','green','pink'].includes(p.color)) root.dataset.noteColor = p.color;
        }
    } catch { /* Server-rendered preferences remain usable when storage is unavailable. */ }
})();

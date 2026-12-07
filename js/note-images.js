(() => {
    const root = document.getElementById('team4all-root');
    const overlay = document.getElementById('team4all-note-image-overlay');
    if (!root || !overlay) return;
    const base = `${window.OC?.webroot || ''}/apps/team4all/note/images`;
    const token = () => window.OC?.requestToken || document.head?.dataset?.requesttoken || '';
    const states = new WeakMap();
    const editors = [...root.querySelectorAll('.team4all-notes__editor')];
    const fullImage = overlay.querySelector('img');
    const overlayMessage = overlay.querySelector('[role="status"]');
    const removeButton = overlay.querySelector('[data-note-image-remove]');
    let opened = null;
    const length = text => Array.from(text).length;
    const slice = (text, start, end) => Array.from(text).slice(start, end).join('');
    const anchor = (text, offset, order = 0) => ({offset, order, before:slice(text, Math.max(0, offset - 64), offset), after:slice(text, offset, offset + 64)});
    // Offsets are Unicode characters, not UTF-16 code units. Context also tolerates
    // changes made through Contacts/CardDAV without putting image markers in NOTE.
    const positionIn = (position, text) => {
        if (!position) return length(text);
        const offset = Math.min(position.offset, length(text));
        const before = position.before || '', after = position.after || '';
        if (slice(text, Math.max(0, offset - length(before)), offset) === before && slice(text, offset, offset + length(after)) === after) return offset;
        for (const [needle, advance] of [[before + after, length(before)], [before, length(before)], [after, 0]]) {
            if (!needle) continue;
            const matches = []; let start = 0, index;
            while ((index = text.indexOf(needle, start)) !== -1) { matches.push(length(text.slice(0, index)) + advance); start = index + 1; }
            if (matches.length) return matches.reduce((best, value) => Math.abs(value - offset) < Math.abs(best - offset) ? value : best);
        }
        return offset;
    };
    const read = node => {
        let text = ''; const positions = [];
        const visit = parent => {
            for (const child of parent.childNodes) {
                if (child.nodeType === Node.TEXT_NODE) text += child.data;
                else if (child.nodeType === Node.ELEMENT_NODE) {
                    if (child.dataset.noteImageId) positions.push({id:child.dataset.noteImageId, offset:length(text)});
                    else if (child.tagName === 'BR') text += '\n';
                    else {
                        if (['DIV','P'].includes(child.tagName) && text && !text.endsWith('\n')) text += '\n';
                        visit(child);
                    }
                }
            }
        };
        visit(node); return {text, positions};
    };
    const caret = editor => {
        const selection = getSelection();
        if (!selection?.rangeCount || !editor.contains(selection.anchorNode)) return null;
        const range = selection.getRangeAt(0).cloneRange(); range.selectNodeContents(editor); range.setEnd(selection.anchorNode, selection.anchorOffset);
        return length(read(range.cloneContents()).text);
    };
    const setCaret = (editor, offset) => {
        let remaining = offset;
        const walker = document.createTreeWalker(editor, NodeFilter.SHOW_TEXT);
        let node;
        while ((node = walker.nextNode())) {
            if (node.parentElement.closest('[data-note-image-id]')) continue;
            if (length(node.data) >= remaining) {
                const range = document.createRange(); range.setStart(node, slice(node.data, 0, remaining).length); range.collapse(true);
                getSelection().removeAllRanges(); getSelection().addRange(range); return;
            }
            remaining -= length(node.data);
        }
        const range = document.createRange(); range.selectNodeContents(editor); range.collapse(false);
        getSelection().removeAllRanges(); getSelection().addRange(range);
    };
    const request = async (url, options = {}) => {
        const response = await fetch(url, {...options, headers:{requesttoken:token(), ...options.headers}});
        const payload = await response.json().catch(() => null);
        if (!response.ok) throw new Error(payload?.message || 'Die Notizbilder konnten nicht geladen oder gespeichert werden.');
        return payload;
    };
    const sameContact = (a, b) => a && b && a.uid === b.uid && a.addressBookId === b.addressBookId;
    const isCurrent = (editor, state) => states.get(editor) === state;
    const persistPositions = (state, value) => request(`${base}/positions`, {method:'POST', headers:{'Content-Type':'application/json'},
        body:JSON.stringify({uid:state.uid, addressBookId:Number(state.addressBookId), note:value.text, positions:value.positions})});
    const close = () => overlay.close();
    overlay.querySelector('[data-note-image-close]').addEventListener('click', close);
    overlay.addEventListener('click', event => { if (event.target === overlay) close(); });
    overlay.addEventListener('keydown', event => {
        if (event.key === 'Escape') { event.preventDefault(); event.stopPropagation(); close(); }
    });
    overlay.addEventListener('close', () => {
        fullImage.removeAttribute('src');
        if (opened?.button.isConnected) opened.button.focus({preventScroll:true});
        opened = null;
    });
    fullImage.addEventListener('load', () => { overlayMessage.textContent = ''; });
    fullImage.addEventListener('error', () => { overlayMessage.textContent = 'Das Bild konnte nicht geladen werden.'; });
    const open = (image, button, editor, state) => {
        opened = {image, button, editor, state};
        removeButton.hidden = !state.canEdit; removeButton.disabled = false;
        overlayMessage.textContent = 'Bild wird geladen …'; fullImage.src = image.url; overlay.showModal();
    };
    removeButton.addEventListener('click', async () => {
        const target = opened;
        if (!target || !target.state.canEdit || !window.confirm('Dieses Bild aus der Notiz entfernen?')) return;
        removeButton.disabled = true;
        try {
            await request(`${base}/${encodeURIComponent(target.image.id)}`, {method:'DELETE'});
            if (opened === target) close();
            refreshContact(target.state);
        } catch (error) {
            if (opened === target) { overlayMessage.textContent = error.message; removeButton.disabled = false; }
        }
    });
    const remember = (editor, state) => {
        const value = read(editor);
        for (const [order, position] of value.positions.entries()) {
            const image = state.images.find(image => image.id === position.id);
            if (image) image.position = anchor(value.text, position.offset, order);
        }
        return value;
    };
    const render = (editor, state, text, keepCaret = true) => {
        const cursor = keepCaret ? caret(editor) : null;
        const selection = getSelection();
        const afterId = keepCaret && selection?.anchorNode === editor
            ? editor.childNodes[selection.anchorOffset - 1]?.dataset?.noteImageId : null;
        const fragment = document.createDocumentFragment(); let start = 0;
        const images = state.images.map((image, index) => ({image, offset:positionIn(image.position, text), order:image.position?.order ?? index}));
        images.sort((a,b) => a.offset - b.offset || a.order - b.order);
        for (const {image, offset} of images) {
            fragment.append(document.createTextNode(slice(text, start, offset))); start = offset;
            const button = document.createElement('button'); button.type = 'button'; button.className = 'team4all-note-image__open';
            button.contentEditable = 'false'; button.dataset.noteImageId = image.id; button.setAttribute('aria-label', 'Notizbild vergrößern');
            const thumbnail = document.createElement('img'); thumbnail.src = image.thumbnailUrl; thumbnail.alt = 'Notizbild'; thumbnail.draggable = false;
            button.append(thumbnail); button.addEventListener('click', () => open(image, button, editor, state)); fragment.append(button);
        }
        fragment.append(document.createTextNode(slice(text, start))); editor.replaceChildren(fragment);
        if (cursor !== null) {
            const after = afterId ? [...editor.querySelectorAll('[data-note-image-id]')].find(button => button.dataset.noteImageId === afterId) : null;
            if (after) { const range = document.createRange(); range.setStartAfter(after); range.collapse(true); selection.removeAllRanges(); selection.addRange(range); }
            else setCaret(editor, Math.min(cursor, length(text)));
        }
    };
    const load = async (editor, state, message = '') => {
        const revision = ++state.revision;
        try {
            const result = await request(`${base}?${new URLSearchParams({uid:state.uid, addressBookId:state.addressBookId})}`);
            if (!isCurrent(editor, state) || state.revision !== revision) return;
            const current = remember(editor, state);
            const existing = new Map(state.images.map(image => [image.id, image.position]));
            state.images = (result.images || []).map(image => ({...image, position:existing.has(image.id) ? existing.get(image.id) : image.position}));
            state.canEdit = result.canEdit === true; state.loaded = true;
            editor.contentEditable = state.canEdit ? 'true' : 'false';
            render(editor, state, current.text); state.status.textContent = message;
        } catch (error) { if (isCurrent(editor, state) && state.revision === revision) state.status.textContent = error.message; }
    };
    const refreshContact = (target, message = '') => {
        for (const editor of editors) { const state = states.get(editor); if (sameContact(state, target)) void load(editor, state, message); }
    };
    const contextChanged = editor => {
        const panel = document.getElementById(`${editor.id}-images`); if (!panel) return;
        const text = editor.value;
        const state = {uid:editor.dataset.noteUid || '', addressBookId:editor.dataset.noteAddressBookId || '',
            status:panel.querySelector('[role="status"]'), images:[], canEdit:false, loaded:false, pending:false, revision:0};
        states.set(editor, state); editor.textContent = text; editor.contentEditable = 'false'; editor.scrollTop = 0;
        state.status.textContent = ''; panel.hidden = !state.uid || !Number(state.addressBookId);
        if (!panel.hidden) void load(editor, state);
    };
    root.addEventListener('team4all:note-context', event => contextChanged(event.target));
    for (const editor of editors) {
        // Preserve the existing plain-note value API, confirmation, Escape and CardDAV save path.
        Object.defineProperty(editor, 'value', {get:() => read(editor).text, set:text => {
            const state = states.get(editor);
            if (!state) { editor.textContent = text || ''; return; }
            remember(editor, state); render(editor, state, text || '', false);
        }});
        editor.team4allNote = {snapshot:() => {
            const state = states.get(editor), value = remember(editor, state);
            return {persist:async () => {
                if (!value.positions.length) return;
                try {
                    await persistPositions(state, value);
                } catch (error) { if (isCurrent(editor, state)) state.status.textContent = error.message; throw error; }
            }};
        }};
        contextChanged(editor);
        editor.addEventListener('beforeinput', event => {
            if (['insertParagraph','insertLineBreak'].includes(event.inputType)) {
                event.preventDefault(); document.execCommand('insertText', false, '\n');
            } else if (event.inputType.startsWith('format')) event.preventDefault();
        });
        editor.addEventListener('drop', event => event.preventDefault());
        editor.addEventListener('input', () => {
            const state = states.get(editor); if (!state) return;
            const value = remember(editor, state);
            if (value.positions.length !== state.images.length || value.positions.some(p => !state.images.some(i => i.id === p.id))) {
                render(editor, state, value.text);
                state.status.textContent = 'Bilder können in der vergrößerten Ansicht entfernt werden.';
            }
        });
        editor.addEventListener('paste', async event => {
            let files = [...(event.clipboardData?.items || [])].filter(item => item.kind === 'file' && item.type.startsWith('image/')).map(item => item.getAsFile()).filter(Boolean);
            if (!files.length) files = [...(event.clipboardData?.files || [])].filter(file => file.type.startsWith('image/'));
            event.preventDefault(); const state = states.get(editor);
            if (!state?.uid) return;
            if (!state.loaded || !state.canEdit || state.pending) {
                state.status.textContent = state.pending ? 'Ein Bild wird noch gespeichert.' : (!state.loaded ? 'Notizbilder werden noch geladen. Bitte danach erneut einfügen.' : 'Keine Berechtigung zum Bearbeiten der Notiz.'); return;
            }
            if (!files.length) { document.execCommand('insertText', false, event.clipboardData?.getData('text/plain') || ''); return; }
            state.pending = true;
            const text = editor.value, offset = caret(editor) ?? length(text);
            const placements = read(editor).positions;
            let insertionIndex = placements.length;
            const selection = getSelection();
            if (selection?.rangeCount && editor.contains(selection.anchorNode)) {
                const prefix = selection.getRangeAt(0).cloneRange(); prefix.selectNodeContents(editor); prefix.setEnd(selection.anchorNode, selection.anchorOffset);
                insertionIndex = read(prefix.cloneContents()).positions.length;
            }
            let saved = 0, failure = '';
            try {
                for (const file of files) {
                    if (file.size > 12 * 1024 * 1024) throw new Error('Ein Bild darf höchstens 12 MB groß sein.');
                    if (isCurrent(editor, state)) state.status.textContent = 'Bild wird als JPG gespeichert …';
                    const body = new FormData();
                    for (const [key,value] of Object.entries({uid:state.uid, addressBookId:state.addressBookId, note:text, offset, order:state.images.length + saved})) body.append(key, value);
                    body.append('image', file, 'Zwischenablage');
                    const result = await request(base, {method:'POST', body}); saved++;
                    placements.splice(insertionIndex + saved - 1, 0, {id:result.image.id, offset});
                    if (isCurrent(editor, state)) {
                        const value = remember(editor, state);
                        state.images.push(result.image);
                        for (const image of state.images) {
                            image.position = anchor(value.text, positionIn(image.position, value.text), placements.findIndex(p => p.id === image.id));
                        }
                        render(editor, state, value.text);
                        await persistPositions(state, read(editor));
                        if (document.activeElement === editor) {
                            const button = [...editor.querySelectorAll('[data-note-image-id]')].find(button => button.dataset.noteImageId === result.image.id);
                            if (button) { const range = document.createRange(); range.setStartAfter(button); range.collapse(true); getSelection().removeAllRanges(); getSelection().addRange(range); }
                        }
                    } else await persistPositions(state, {text, positions:placements});
                }
            } catch (error) { failure = error.message; }
            finally { state.pending = false; refreshContact(state, [saved ? `${saved === 1 ? 'Bild' : `${saved} Bilder`} gespeichert.` : '', failure].filter(Boolean).join(' ')); }
        });
    }
})();

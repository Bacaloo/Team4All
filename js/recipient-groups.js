(function () {
    'use strict';
    const root = document.getElementById('team4all-root');
    if (!root) return;
    const base = root.dataset.recipientGroupsUrl;
    let chosen = [],
        token = '',
        hooks = {},
        groupCache = [];
    const el = (tag, text, cls) => {
        const n = document.createElement(tag);
        if (text !== undefined) n.textContent = text;
        if (cls) n.className = cls;
        return n;
    };
    const request = async (path = '', data = null) => {
        const response = await fetch(
            base + path,
            data
                ? {
                      method: 'POST',
                      headers: {
                          'Content-Type': 'application/json',
                          requesttoken:
                              window.OC?.requestToken ||
                              document.head?.dataset?.requesttoken ||
                              '',
                      },
                      body: JSON.stringify(data),
                  }
                : {
                      headers: {
                          requesttoken:
                              window.OC?.requestToken ||
                              document.head?.dataset?.requesttoken ||
                              '',
                      },
                  },
        );
        const payload = await response.json();
        if (!response.ok)
            throw new Error(payload.message || 'Anfrage fehlgeschlagen.');
        return payload;
    };
    const error = (e) => window.alert(e.message || String(e));
    const button = (text, fn) => {
        const b = el('button', text);
        b.type = 'button';
        b.addEventListener('click', async (event) => {
            event.stopPropagation();
            b.disabled = true;
            try {
                await fn();
            } catch (e) {
                error(e);
            } finally {
                b.disabled = false;
            }
        });
        return b;
    };
    const modal = (title) => {
        const d = el('dialog', undefined, 'team4all-recipient-modal');
        const header = el('header');
        header.append(
            el('h2', title),
            button('Schließen', () => d.close()),
        );
        const content = el(
            'div',
            undefined,
            'team4all-recipient-modal__content',
        );
        d.append(header, content);
        d.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') e.stopPropagation();
        });
        d.addEventListener('close', () => d.remove(), { once: true });
        document.body.append(d);
        d.showModal();
        return { d, content };
    };
    const loadGroups = async () => {
        const p = await request();
        groupCache = p.groups || [];
        return groupCache;
    };
    const chooser = (groups, pick, placeholder = 'Gruppe suchen …') => {
        const wrap = el('div', undefined, 'team4all-recipient-picker'),
            input = el('input'),
            list = el('div');
        input.type = 'search';
        input.placeholder = placeholder;
        input.setAttribute('aria-label', placeholder);
        list.hidden = true;
        input.addEventListener('input', () => {
            list.replaceChildren();
            const q = input.value.trim().toLocaleLowerCase();
            list.hidden = !q;
            groups
                .filter((g) => g.name.toLocaleLowerCase().includes(q))
                .slice(0, 30)
                .forEach((g) =>
                    list.append(
                        button(g.name, async () => {
                            await pick(g);
                            input.value = '';
                            list.hidden = true;
                        }),
                    ),
                );
        });
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                const g = groups.find(
                    (g) =>
                        g.name.toLocaleLowerCase() ===
                        input.value.trim().toLocaleLowerCase(),
                );
                if (g) {
                    Promise.resolve(pick(g)).catch(error);
                    input.value = '';
                    list.hidden = true;
                }
            }
        });
        wrap.append(input, list);
        return { wrap, input };
    };
    const renderChosen = () => {
        const box = document.getElementById('team4all-mail-recipient-groups');
        if (!box) return;
        box.replaceChildren();
        const chips = el('div', undefined, 'team4all-recipient-chips');
        chosen.forEach((g) => {
            const b = button(g.name + ' ×', () => {
                chosen = chosen.filter((x) => Number(x.id) !== Number(g.id));
                renderChosen();
            });
            b.title = 'Gruppe aus den Empfängern entfernen';
            chips.append(b);
        });
        box.append(
            chips,
            chooser(
                groupCache,
                (g) => {
                    if (!chosen.some((x) => Number(x.id) === Number(g.id)))
                        chosen.push(g);
                    renderChosen();
                },
                'Team4All-Gruppe als Empfänger hinzufügen …',
            ).wrap,
        );
        if (chosen.length)
            box.append(
                el(
                    'small',
                    'Gruppenversand: eine separate Mail je Kontakt. Zusätzliche Adressen unter An; Text und Anrede gelten für alle Empfänger.',
                ),
            );
        ['cc', 'bcc'].forEach((k) => {
            const f = document.getElementById('team4all-mail-reply-' + k);
            if (f) f.disabled = chosen.length > 0;
        });
    };
    const contact = async (editor, uid) => {
        if (!editor?.container || !uid) return;
        let box = editor.container.querySelector('.team4all-own-groups');
        if (!box) {
            box = el('section', undefined, 'team4all-own-groups team4all-details__field--full');
            const fields = editor.container.querySelector('.team4all-details__grid');
            (fields || editor.container).append(box);
        }
        box.dataset.uid = uid;
        box.replaceChildren(
            el('strong', 'Team4All-Gruppen'),
            el('small', 'Wird geladen …'),
        );
        try {
            const p = await request('?contactUid=' + encodeURIComponent(uid));
            if (box.dataset.uid !== uid) return;
            box.replaceChildren(el('strong', 'Team4All-Gruppen'));
            const chips = el('div', undefined, 'team4all-recipient-chips');
            (p.memberships || []).forEach((g) =>
                chips.append(
                    button(g.name + ' ×', async () => {
                        await request('/member', {
                            id: Number(g.id),
                            contactUid: uid,
                            add: false,
                        });
                        await contact(editor, uid);
                    }),
                ),
            );
            const pick = async (g) => {
                await request('/member', {
                    id: Number(g.id),
                    contactUid: uid,
                    add: true,
                });
                await contact(editor, uid);
            };
            const c = chooser(p.groups || [], pick);
            box.append(
                chips,
                c.wrap,
                button('Neue Gruppe anlegen und zuordnen', async () => {
                    const name = c.input.value.trim();
                    if (!name)
                        throw new Error('Bitte einen Gruppennamen eingeben.');
                    const r = await request('', { name });
                    await pick(r.group);
                }),
            );
        } catch (e) {
            if (box.dataset.uid === uid)
                box.replaceChildren(
                    el('strong', 'Team4All-Gruppen'),
                    el('small', e.message),
                );
        }
    };
    const manager = async () => {
        const { d, content } = modal('Team4All-Kontaktgruppen');
        const top = el('div', undefined, 'team4all-recipient-actions'),
            select = el('select'),
            name = el('input'),
            detail = el('div');
        select.setAttribute('aria-label', 'Team4All-Gruppe');
        name.placeholder = 'Gruppenname';
        name.setAttribute('aria-label', 'Gruppenname');
        let current = 0,
            selectionRevision = 0;
        name.disabled = true;
        select.disabled = true;
        const reload = async (id) => {
            const groups = await loadGroups();
            select.replaceChildren(el('option', 'Neue Gruppe …'));
            select.firstChild.value = '';
            groups.forEach((g) => {
                const o = el('option', g.name);
                o.value = g.id;
                select.append(o);
            });
            select.value = id ? String(id) : '';
            await show();
        };
        const show = async () => {
            const revisionAtStart = ++selectionRevision;
            current = Number(select.value) || 0;
            detail.replaceChildren();
            name.value =
                groupCache.find((g) => Number(g.id) === current)?.name || '';
            if (!current) return;
            const p = await request('/members?id=' + current);
            if (!d.open || revisionAtStart !== selectionRevision) return;
            detail.append(
                button('Mail an diese Gruppe schreiben', async () => {
                    d.close();
                    await hooks.compose([p.group]);
                }),
            );
            const search = el('input');
            search.type = 'search';
            search.placeholder = 'Kontakt hinzufügen: Name oder Mailadresse';
            search.setAttribute('aria-label', 'Mitglied suchen');
            const results = el('div');
            let revision = 0,
                timer;
            search.addEventListener('input', () => {
                clearTimeout(timer);
                const mine = ++revision;
                timer = setTimeout(async () => {
                    try {
                        const r = await request(
                            '/contacts?query=' +
                                encodeURIComponent(search.value),
                        );
                        if (mine !== revision || !d.open) return;
                        results.replaceChildren();
                        (r.contacts || [])
                            .filter(
                                (c) => !p.members.some((m) => m.uid === c.uid),
                            )
                            .forEach((c) =>
                                results.append(
                                    button(
                                        c.name +
                                            (c.email
                                                ? ' · ' + c.email
                                                : ' · ohne Mailadresse'),
                                        async () => {
                                            await request('/member', {
                                                id: Number(p.group.id),
                                                contactUid: c.uid,
                                                add: true,
                                            });
                                            await show();
                                        },
                                    ),
                                ),
                            );
                    } catch (e) {
                        results.textContent = e.message;
                    }
                }, 200);
            });
            detail.append(
                el('p', p.members.length + ' Mitglieder'),
                search,
                results,
            );
            p.members.forEach((m) => {
                const row = el('div', undefined, 'team4all-recipient-member');
                row.append(
                    el(
                        'span',
                        m.name + ' · ' + (m.email || 'ohne Mailadresse'),
                    ),
                    button('Entfernen', async () => {
                        await request('/member', {
                            id: Number(p.group.id),
                            contactUid: m.uid,
                            add: false,
                        });
                        await show();
                    }),
                );
                detail.append(row);
            });
        };
        select.addEventListener('change', () => show().catch(error));
        top.append(
            select,
            name,
            button('Speichern', async () => {
                const p = await request('', { id: current, name: name.value });
                await reload(p.group.id);
            }),
            button('Gruppe löschen', async () => {
                if (!current) return;
                if (
                    !window.confirm(
                        'Gruppe und ihre Zugehörigkeiten löschen? Kontakte und Versandnachweise bleiben erhalten.',
                    )
                )
                    return;
                await request('/delete', { id: current });
                await reload(0);
            }),
        );
        content.append(top, detail);
        await reload(0);
        name.disabled = false;
        select.disabled = false;
    };
    const stateLabels = {
        scheduled: 'terminiert',
        cancelling: 'Wird zurückgenommen',
        deleting: 'Löschung läuft',
        delete_failed: 'Löschung nicht abgeschlossen – erneut löschen',
        cancelled: 'zurückgenommen',
        queued: 'Wartet',
        sending: 'Wird versendet / Ausgang noch unbestätigt',
        submitted: 'An Mailserver übergeben',
        failed: 'Fehlgeschlagen',
        uncertain: 'Ausgang unklar – vor erneutem Versand prüfen',
        ready: 'Versand läuft',
        processing: 'Versand läuft',
        recovering: 'Versand wird nach Unterbrechung geprüft',
        complete: 'Abgeschlossen',
        preparing: 'Vorbereitung läuft',
        blocked: 'Vorbereitung angehalten',
    };
    const recipientTable = (rows) => {
        const t = el('table');
        const h = el('tr');
        ['Kontakt', 'Adresse', 'Status', 'Zeit / Hinweis'].forEach((v) =>
            h.append(el('th', v)),
        );
        t.append(h);
        rows.forEach((r) => {
            const tr = el('tr');
            [
                r.contact_name ?? r.name,
                r.email || '—',
                stateLabels[r.state] || r.state || 'Einzelmail',
                [
                    r.attempted_at
                        ? new Date(
                              Number(r.attempted_at) * 1000,
                          ).toLocaleString()
                        : '',
                    r.error || '',
                ]
                    .filter(Boolean)
                    .join(' · '),
            ].forEach((v) => tr.append(el('td', v)));
            t.append(tr);
        });
        return t;
    };
    const prepare = async (additional, scheduledAt = '') => {
        if (!chosen.length) return null;
        if (
            ['cc', 'bcc'].some((k) =>
                document
                    .getElementById('team4all-mail-reply-' + k)
                    ?.value.trim(),
            )
        )
            throw new Error(
                'Bei Gruppenversand zusätzliche Empfänger bitte unter An eintragen; Cc und Bcc leeren.',
            );
        const ids = chosen.map((g) => Number(g.id));
        const p = await request('/preview', {
            groupIds: JSON.stringify(ids),
            additional,
        });
        if (!p.recipients.length)
            throw new Error(
                'Die ausgewählten Gruppen haben keine verwendbaren Mailadressen.',
            );
        return new Promise((resolve) => {
            const { d, content } = modal('Gruppenversand prüfen');
            if (scheduledAt) content.append(el('p', 'Geplanter Versand: ' + new Date(scheduledAt).toLocaleString()));
            content.append(
                el(
                    'p',
                    p.recipients.length +
                        ' Kontakte erhalten jeweils eine eigene Mail. ' +
                        p.skipped.length +
                        ' Kontakte ohne Mailadresse werden übersprungen.',
                ),
                recipientTable(p.recipients),
            );
            if (p.sharedAddresses.length)
                content.append(
                    el(
                        'p',
                        'Gemeinsam verwendete Adressen: ' +
                            p.sharedAddresses.join(', '),
                    ),
                );
            if (p.skipped.length)
                content.append(
                    el(
                        'p',
                        'Ohne Mailadresse: ' +
                            p.skipped.map((c) => c.name).join(', '),
                    ),
                );
            let accepted = false;
            content.append(
                button(p.recipients.length + (scheduledAt ? ' Einzelmails einplanen' : ' Einzelmails senden'), () => {
                    accepted = true;
                    d.close();
                    resolve({ ids, fingerprint: p.fingerprint, token });
                }),
            );
            d.addEventListener(
                'close',
                () => {
                    if (!accepted) resolve(false);
                },
                { once: true },
            );
        });
    };
    const report = async (id) => {
        const { d, content } = modal('Versandnachweis');
        let timer,
            working = false;
        const render = async () => {
            const p = await request('/dispatch?id=' + id);
            if (!d.open) return;
            hooks.dispatchUpdated?.(p);
            content.replaceChildren(
                el(
                    'p',
                    (p.snapshot.subject || p.snapshot.groups.map((g) => g.name).join(', ')) +
                        ' · ' +
                        (stateLabels[p.state] || p.state),
                ),
                recipientTable(p.items),
            );
            if (p.due_at) content.append(el('p', 'Geplanter Versand: ' + new Date(Number(p.due_at) * 1000).toLocaleString() + ' · Prüfung alle fünf Minuten.'));
            if (p.canDelete) content.append(button('Unversendete Mail vollständig löschen', async () => {
                if (!window.confirm('Unversendete Mail samt Versandauftrag, Einzelmails und Archivdateien vollständig löschen?')) return;
                clearTimeout(timer);
                const result = await request('/dispatch/delete', { id: Number(id) });
                d.close();
                hooks.dispatchDeleted?.(result);
            }));
            else if (p.deleteBlockReason) content.append(el('p', 'Löschen nicht möglich: ' + p.deleteBlockReason));
            if (p.canCancel) content.append(button('Geplanten Versand zurücknehmen', async () => {
                if (!window.confirm('Geplanten Versand zurücknehmen? Die archivierte Mail bleibt erhalten.')) return;
                await request('/cancel', { id: Number(id) });
                await render();
            }));
            if (p.snapshot.skipped.length)
                content.append(
                    el(
                        'p',
                        'Ohne Mailadresse übersprungen: ' +
                            p.snapshot.skipped.map((c) => c.name).join(', '),
                    ),
                );
            content.append(
                el(
                    'small',
                    'Die Empfänger wurden beim Versand festgehalten. Der vollständige Nachweis liegt zusätzlich als .versand.txt und .versand.json neben der Hauptmail.',
                ),
            );
            if (p.canProcess && p.items.some((r) => r.state === 'failed'))
                content.append(
                    button(
                        p.snapshot.mode === 'message' ? 'Fehlgeschlagene Mail erneut senden' : 'Nur fehlgeschlagene Einzelmails erneut senden',
                        async () => {
                            await request('/process', {
                                id: Number(id),
                                retryFailed: true,
                            });
                            await render();
                        },
                    ),
                );
            if (p.canProcess && p.state === 'ready' && !working) {
                working = true;
                try {
                    await request('/process', { id: Number(id) });
                } finally {
                    working = false;
                }
            }
            if (
                d.open &&
                ['ready', 'scheduled', 'processing', 'recovering', 'preparing', 'cancelling', 'deleting'].includes(
                    p.state,
                )
            )
                timer = setTimeout(() => render().catch(error), p.state === 'scheduled' ? 10000 : 1500);
        };
        d.addEventListener('close', () => clearTimeout(timer), { once: true });
        await render();
    };
    const recent = async () => {
        const { content } = modal('Versandnachweise');
        const p = await request('/dispatches');
        if (!p.dispatches.length)
            content.append(el('p', 'Noch keine Versandaufträge vorhanden.'));
        p.dispatches.forEach((d) =>
            content.append(
                button(
                    new Date(Number(d.created_at) * 1000).toLocaleString() +
                        ' · ' +
                        (d.subject || d.groups.join(', ')) +
                        (d.due_at ? ' · geplant: ' + new Date(Number(d.due_at) * 1000).toLocaleString() : '') +
                        ' · ' +
                        (stateLabels[d.state] || d.state),
                    () => report(d.id),
                ),
            ),
        );
    };
    document
        .getElementById('team4all-recipient-groups-open')
        ?.addEventListener('click', () => manager().catch(error));
    document
        .getElementById('team4all-dispatches-open')
        ?.addEventListener('click', () => recent().catch(error));
    window.Team4AllRecipients = {
        contact,
        prepare,
        report,
        selected: () => chosen.length,
        snapshot: () => chosen.map((g) => Number(g.id)),
        init: (h) => {
            hooks = h;
        },
        reset: (groups) => {
            chosen = groups || [];
            token = window.crypto.randomUUID().replaceAll('-', '');
            renderChosen();
            loadGroups()
                .then(renderChosen)
                .catch(() => {});
        },
    };
})();

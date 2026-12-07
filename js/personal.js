(function () {
    const root = document.getElementById('team4all-personal-settings');
    const form = document.getElementById('team4all-mail-account-form');
    const submitButton = document.getElementById('team4all-mail-account-submit');

    if (!root || !form || !submitButton) {
        return;
    }

    const decodeAccount = (encoded) => {
        try {
            const bytes = Uint8Array.from(window.atob(encoded), (character) => character.charCodeAt(0));
            return JSON.parse(new TextDecoder('utf-8').decode(bytes));
        } catch (error) {
            return {};
        }
    };

    const setValue = (id, value) => {
        const field = document.getElementById(id);
        if (field) {
            field.value = value == null ? '' : String(value);
        }
    };

    const setChecked = (id, value) => {
        const field = document.getElementById(id);
        if (field) {
            field.checked = Boolean(value);
        }
    };

    const setSubmitMode = (editing) => {
        submitButton.textContent = editing
            ? submitButton.dataset.editLabel || 'Mailkonto andern'
            : submitButton.dataset.saveLabel || 'Mailkonto speichern';
    };

    const loadAccount = (account) => {
        setValue('team4all-imap-account-id', account.id || 0);
        setValue('team4all-imap-label', account.label || '');
        setValue('team4all-imap-host', account.host || '');
        setValue('team4all-imap-port', account.port || 993);
        setValue('team4all-imap-encryption', account.encryption || 'ssl');
        setValue('team4all-imap-username', account.username || '');
        setValue('team4all-imap-password', '');
        setValue('team4all-imap-mailbox', account.mailbox || 'INBOX');
        setChecked('team4all-imap-active', account.active);
        setValue('team4all-email-address', account.emailAddress || '');
        setValue('team4all-sender-name', account.senderName || '');
        setValue('team4all-smtp-host', account.smtpHost || '');
        setValue('team4all-smtp-port', account.smtpPort || 587);
        setValue('team4all-smtp-encryption', account.smtpEncryption || 'tls');
        setValue('team4all-smtp-username', account.smtpUsername || '');
        setValue('team4all-smtp-password', '');
        setChecked('team4all-smtp-active', account.smtpActive);
        setSubmitMode(true);
        form.scrollIntoView({ block: 'start', behavior: 'smooth' });
    };

    root.querySelectorAll('.team4all-mail-account-row').forEach((row) => {
        const activate = (event) => {
            if (event.target && event.target.closest('form,button,a,input,select,textarea')) {
                return;
            }
            loadAccount(decodeAccount(row.dataset.team4allMailAccount || ''));
        };

        row.addEventListener('click', activate);
        row.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' && event.key !== ' ') {
                return;
            }
            event.preventDefault();
            activate(event);
        });
    });

    form.addEventListener('reset', () => {
        window.setTimeout(() => {
            setValue('team4all-imap-account-id', 0);
            setChecked('team4all-imap-active', true);
            setChecked('team4all-smtp-active', false);
            setSubmitMode(false);
        }, 0);
    });
})();

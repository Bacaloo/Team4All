(function () {
    const root = document.getElementById('team4all-root');
    if (!root) {
        return;
    }

    root.dataset.initialized = 'true';

    // Nextcloud owns favicon and touch-icon generation, including theming.

    const search = document.getElementById('team4all-contact-search');
    const contactList = root.querySelector('.team4all-contact-list');
    const contactRefreshButton = document.getElementById('team4all-contact-refresh');
    const contactClearSelectionButton = document.getElementById('team4all-contact-clear-selection');
    const filterChips = Array.from(root.querySelectorAll('.team4all-filter-chip'));
    const getRequestToken = () => (
        window.OC?.requestToken
        || document.head?.dataset?.requesttoken
        || ''
    );
    const noteSaveUrl = `${window.OC?.webroot || ''}/apps/team4all/note`;
    const contactSaveUrl = `${window.OC?.webroot || ''}/apps/team4all/contact`;
    const contactFetchUrl = `${window.OC?.webroot || ''}/apps/team4all/contact/fetch`;
    const contactMetaUrl = `${window.OC?.webroot || ''}/apps/team4all/contact-meta`;
    const contactListRefreshUrl = window.location.href;
    const groupMoveUrl = root.dataset.team4allGroupMoveUrl || '';
    const teamLeaderUrl = root.dataset.team4allTeamLeaderUrl || '';
    const groupDeleteUrl = root.dataset.team4allGroupDeleteUrl || '';
    const groupVCardUrl = root.dataset.team4allGroupVcardUrl || '';
    const contactMoveUrl = root.dataset.team4allContactMoveUrl || '';
    const contactMergeUrl = root.dataset.team4allContactMergeUrl || '';
    const contactVCardUrl = root.dataset.team4allContactVcardUrl || '';
    const contactDeleteUrl = root.dataset.team4allContactDeleteUrl || '';
    const contactEmailAppendUrl = root.dataset.team4allContactEmailAppendUrl || '';
    const documentAssignUrl = root.dataset.team4allDocumentAssignUrl || '';
    const documentPrivateUrl = root.dataset.team4allDocumentPrivateUrl || '';
    const documentCopyUrl = root.dataset.team4allDocumentCopyUrl || '';
    const documentDeleteUrl = root.dataset.team4allDocumentDeleteUrl || '';
    const documentImportUrl = root.dataset.team4allDocumentImportUrl || '';
    const unassignedDocumentsUrl = root.dataset.team4allUnassignedDocumentsUrl || '';
    const documentSearchUrl = root.dataset.team4allDocumentSearchUrl || '';
    const documentTemplateListUrl = root.dataset.team4allDocumentTemplateListUrl || '';
    const documentTemplateCreateUrl = root.dataset.team4allDocumentTemplateCreateUrl || '';
    const imapAccountsUrl = root.dataset.team4allImapAccountsUrl || '';
    const imapMessagesUrl = root.dataset.team4allImapMessagesUrl || '';
    const mailContactSuggestionsUrl = root.dataset.team4allMailContactSuggestionsUrl || '';
    const imapArchiveUrl = root.dataset.team4allImapArchiveUrl || '';
    const imapMoveUrl = root.dataset.team4allImapMoveUrl || '';
    const imapDeleteUrl = root.dataset.team4allImapDeleteUrl || '';
    const mailAssignUrl = root.dataset.team4allMailAssignUrl || '';
    const contactMailsUrl = root.dataset.team4allContactMailsUrl || '';
    const unassignedMailsUrl = root.dataset.team4allUnassignedMailsUrl || '';
    const mailOpenUrl = root.dataset.team4allMailOpenUrl || '';
    const mailOpenWithAttachmentsUrl = root.dataset.team4allMailOpenWithAttachmentsUrl || '';
    const mailOriginalUrl = root.dataset.team4allMailOriginalUrl || '';
    const mailPreviewUrl = root.dataset.team4allMailPreviewUrl || '';
    const mailAttachmentsUrl = root.dataset.team4allMailAttachmentsUrl || '';
    const mailAttachmentsExportUrl = root.dataset.team4allMailAttachmentsExportUrl || '';
    const mailComposeDraftUrl = root.dataset.team4allMailComposeDraftUrl || '';
    const mailReplyDraftUrl = root.dataset.team4allMailReplyDraftUrl || '';
    const mailReplySendUrl = root.dataset.team4allMailReplySendUrl || '';
    const mailRetryUrl = root.dataset.team4allMailRetryUrl || '';
    const mailArchivedDeleteUrl = root.dataset.team4allMailArchivedDeleteUrl || '';
    const trashListUrl = root.dataset.team4allTrashListUrl || '';
    const trashRestoreUrl = root.dataset.team4allTrashRestoreUrl || '';
    const collectionUrl = root.dataset.team4allCollectionUrl || '';
    const collectionDocumentUrl = root.dataset.team4allCollectionDocumentUrl || '';
    const collectionMailUrl = root.dataset.team4allCollectionMailUrl || '';
    const collectionContactUrl = root.dataset.team4allCollectionContactUrl || '';
    const collectionRemoveUrl = root.dataset.team4allCollectionRemoveUrl || '';
    const collectionClearUrl = root.dataset.team4allCollectionClearUrl || '';
    const collectionReminderUrl = root.dataset.team4allCollectionReminderUrl || '';
    const collectionPreparationUrl = root.dataset.team4allCollectionPreparationUrl || '';
    const collectionPreparationProcessUrl = root.dataset.team4allCollectionPreparationProcessUrl || '';
    const collectionPreparationStatusUrl = root.dataset.team4allCollectionPreparationStatusUrl || '';
    const collectionPreparationCancelUrl = root.dataset.team4allCollectionPreparationCancelUrl || '';
    const userTimeZone = (root.dataset.team4allUserTimeZone || '').trim();
    const dateTimeFormatOptions = (options = {}) => {
        if (userTimeZone === '') {
            return options;
        }

        return {
            ...options,
            timeZone: userTimeZone,
        };
    };
    const groupMenu = document.getElementById('team4all-group-menu');
    const groupMenuTeamLeaderButton = document.getElementById('team4all-group-menu-teamleader');
    const groupMoveDialog = document.getElementById('team4all-group-move-dialog');
    const groupMoveDialogTitle = document.getElementById('team4all-group-move-dialog-title');
    const groupMoveDialogLabel = document.getElementById('team4all-group-move-dialog-label');
    const groupMoveTarget = document.getElementById('team4all-group-move-target');
    const groupMoveCancelButton = groupMoveDialog ? groupMoveDialog.querySelector('[data-team4all-group-dialog-action="cancel"]') : null;
    const groupMoveConfirmButton = groupMoveDialog ? groupMoveDialog.querySelector('[data-team4all-group-dialog-action="confirm"]') : null;
    const contactMergeDialog = document.getElementById('team4all-contact-merge-dialog');
    const contactMergeDialogLabel = document.getElementById('team4all-contact-merge-dialog-label');
    const contactMergeSearch = document.getElementById('team4all-contact-merge-search');
    const contactMergeResults = document.getElementById('team4all-contact-merge-results');
    const contactMergeSelection = document.getElementById('team4all-contact-merge-selection');
    const contactMergeConfirmButton = document.getElementById('team4all-contact-merge-confirm');
    const documentDialog = document.getElementById('team4all-document-dialog');
    const documentDialogTitle = document.getElementById('team4all-document-dialog-title');
    const documentDialogLabel = document.getElementById('team4all-document-dialog-label');
    const documentDialogSearch = document.getElementById('team4all-document-dialog-search');
    const documentDialogSecondarySearch = document.getElementById('team4all-document-dialog-secondary-search');
    const documentDialogFileName = document.getElementById('team4all-document-dialog-file-name');
    const documentDialogSubject = document.getElementById('team4all-document-dialog-subject');
    const documentDialogNote = document.getElementById('team4all-document-dialog-note');
    const documentDialogDate = document.getElementById('team4all-document-dialog-date');
    const documentDialogResults = document.getElementById('team4all-document-dialog-results');
    const documentDialogSecondaryResults = document.getElementById('team4all-document-dialog-secondary-results');
    const documentDialogSelection = document.getElementById('team4all-document-dialog-selection');
    const documentDialogSecondarySelection = document.getElementById('team4all-document-dialog-secondary-selection');
    const documentDialogConfirmButton = document.getElementById('team4all-document-dialog-confirm');
    const documentDialogPrivateButton = document.getElementById('team4all-document-dialog-private');
    const documentDialogCollectButton = document.getElementById('team4all-document-dialog-collect');
    const documentImportDialog = document.getElementById('team4all-document-import-dialog');
    const documentImportMessage = document.getElementById('team4all-document-import-message');
    const documentImportSource = document.getElementById('team4all-document-import-source');
    const documentImportDate = document.getElementById('team4all-document-import-date');
    const documentImportLocalSection = document.getElementById('team4all-document-import-local-section');
    const documentImportLocalFile = document.getElementById('team4all-document-import-local-file');
    const documentImportLocalLabel = document.getElementById('team4all-document-import-local-label');
    const documentImportNextcloudSection = document.getElementById('team4all-document-import-nextcloud-section');
    const documentImportNextcloudPath = document.getElementById('team4all-document-import-nextcloud-path');
    const documentImportNextcloudPicker = document.getElementById('team4all-document-import-nextcloud-picker');
    const documentImportUnit = document.getElementById('team4all-document-import-unit');
    const documentImportTopic = document.getElementById('team4all-document-import-topic');
    const documentImportSearch = document.getElementById('team4all-document-import-search');
    const documentImportResults = document.getElementById('team4all-document-import-results');
    const documentImportSelection = document.getElementById('team4all-document-import-selection');
    const documentImportSendMail = document.getElementById('team4all-document-import-send-mail');
    const documentImportMailSection = document.getElementById('team4all-document-import-mail-section');
    const documentImportMailRecipient = document.getElementById('team4all-document-import-mail-recipient');
    const documentImportMailSubject = document.getElementById('team4all-document-import-mail-subject');
    const documentImportMailBody = document.getElementById('team4all-document-import-mail-body');
    const documentImportConfirmButton = document.getElementById('team4all-document-import-confirm');
    const templateDialog = document.getElementById('team4all-template-dialog');
    const templateDialogMessage = document.getElementById('team4all-template-dialog-message');
    const templateDialogSelect = document.getElementById('team4all-template-dialog-select');
    const templateDialogName = document.getElementById('team4all-template-dialog-name');
    const templateDialogTopic = document.getElementById('team4all-template-dialog-topic');
    const templateDialogUnit = document.getElementById('team4all-template-dialog-unit');
    const templateDialogReference = document.getElementById('team4all-template-dialog-reference');
    const templateDialogParams = document.getElementById('team4all-template-dialog-params');
    const templateDialogConfirmButton = document.getElementById('team4all-template-dialog-confirm');
    const trashDialog = document.getElementById('team4all-trash-dialog');
    const trashDialogList = document.getElementById('team4all-trash-list');
    const trashDialogMessage = document.getElementById('team4all-trash-message');
    const mailDialog = document.getElementById('team4all-mail-dialog');
    const mailDialogTitle = document.getElementById('team4all-mail-dialog-title');
    const mailDialogLabel = document.getElementById('team4all-mail-dialog-label');
    const mailDialogMessage = document.getElementById('team4all-mail-dialog-message');
    const mailDialogOpenButton = document.getElementById('team4all-mail-dialog-open');
    const mailDialogOriginalButton = document.getElementById('team4all-mail-dialog-original');
    const mailDialogAttachmentsButton = document.getElementById('team4all-mail-dialog-attachments');
    const mailDialogCollectButton = document.getElementById('team4all-mail-dialog-collect');
    const mailDialogReplyButton = document.getElementById('team4all-mail-dialog-reply');
    const mailDialogForwardButton = document.getElementById('team4all-mail-dialog-forward');
    const mailDialogRetryButton = document.getElementById('team4all-mail-dialog-retry');
    const mailDialogMoveButton = document.getElementById('team4all-mail-dialog-move');
    const mailDialogArchivedDeleteButton = document.getElementById('team4all-mail-dialog-archived-delete');
    const mailDialogDeleteButton = document.getElementById('team4all-mail-dialog-delete');
    const mailDialogMoveSection = document.getElementById('team4all-mail-dialog-move-section');
    const mailDialogMoveTarget = document.getElementById('team4all-mail-dialog-move-target');
    const mailDialogSubject = document.getElementById('team4all-mail-dialog-subject');
    const mailDialogNote = document.getElementById('team4all-mail-dialog-note');
    const mailDialogFrom = document.getElementById('team4all-mail-dialog-from');
    const mailDialogDate = document.getElementById('team4all-mail-dialog-date');
    const mailDialogSearch = document.getElementById('team4all-mail-dialog-search');
    const mailDialogSecondarySearch = document.getElementById('team4all-mail-dialog-secondary-search');
    const mailDialogResults = document.getElementById('team4all-mail-dialog-results');
    const mailDialogSecondaryResults = document.getElementById('team4all-mail-dialog-secondary-results');
    const mailDialogSelection = document.getElementById('team4all-mail-dialog-selection');
    const mailDialogSecondarySelection = document.getElementById('team4all-mail-dialog-secondary-selection');
    const mailDialogPrivate = document.getElementById('team4all-mail-dialog-private');
    const mailDialogConfirmButton = document.getElementById('team4all-mail-dialog-confirm');
    const mailAttachmentDialog = document.getElementById('team4all-mail-attachment-dialog');
    const mailAttachmentLabel = document.getElementById('team4all-mail-attachment-label');
    const mailAttachmentMessage = document.getElementById('team4all-mail-attachment-message');
    const mailAttachmentTarget = document.getElementById('team4all-mail-attachment-target');
    const mailAttachmentList = document.getElementById('team4all-mail-attachment-list');
    const mailAttachmentConfirmButton = document.getElementById('team4all-mail-attachment-confirm');
    const mailComposeOpenButton = document.getElementById('team4all-mail-compose-open');
    const mailReplyDialog = document.getElementById('team4all-mail-reply-dialog');
    const mailReplyTitle = document.getElementById('team4all-mail-reply-title');
    const mailReplyMessage = document.getElementById('team4all-mail-reply-message');
    const mailReplySender = document.getElementById('team4all-mail-reply-sender');
    const mailReplyTo = document.getElementById('team4all-mail-reply-to');
    const mailReplyCc = document.getElementById('team4all-mail-reply-cc');
    const mailReplyBcc = document.getElementById('team4all-mail-reply-bcc');
    const mailReplySubject = document.getElementById('team4all-mail-reply-subject');
    const mailReplyTextBlock = document.getElementById('team4all-mail-reply-textblock');
    const mailReplyEditor = document.getElementById('team4all-mail-reply-editor');
    const mailReplyBody = document.getElementById('team4all-mail-reply-body');
    const mailReplyAttachmentFiles = document.getElementById('team4all-mail-reply-attachment-files');
    const mailReplyAttachmentsList = document.getElementById('team4all-mail-reply-attachments');
    const mailReplySendButton = document.getElementById('team4all-mail-reply-send');
    const mailPriority = document.getElementById('team4all-mail-priority');
    const mailScheduleDetails = document.getElementById('team4all-mail-schedule');
    const mailScheduleSummary = document.getElementById('team4all-mail-schedule-summary');
    const mailScheduledAt = document.getElementById('team4all-mail-scheduled-at');
    const scheduleTimezone = document.getElementById('team4all-mail-schedule-timezone');
    if (scheduleTimezone) scheduleTimezone.textContent = `Zeitzone: ${Intl.DateTimeFormat().resolvedOptions().timeZone}.`;
    const localMinute = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}T${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`;
    const updateMailSchedule = () => {
        if (mailScheduledAt) mailScheduledAt.min = localMinute(new Date((Math.floor(Date.now() / 60000) + 1) * 60000));
        if (mailScheduleSummary) mailScheduleSummary.textContent = mailScheduledAt?.value
            ? new Date(mailScheduledAt.value).toLocaleString('de-DE', {dateStyle: 'short', timeStyle: 'short'}) : '';
        if (mailReplySendButton) mailReplySendButton.textContent = mailScheduledAt?.value ? 'Versand planen und archivieren' : 'Senden und archivieren';
    };
    mailScheduledAt?.addEventListener('focus', updateMailSchedule);
    mailScheduledAt?.addEventListener('input', updateMailSchedule);
    updateMailSchedule();
    const selectedMailSchedule = () => {
        if (!mailScheduledAt) return '';
        if (mailScheduledAt.validity.badInput) throw new Error('Bitte Datum und Uhrzeit vollständig angeben.');
        if (!mailScheduledAt.value) return '';
        const date = new Date(mailScheduledAt.value);
        if (!Number.isFinite(date.getTime()) || localMinute(date) !== mailScheduledAt.value || date.getTime() <= Date.now()) {
            throw new Error('Bitte einen gültigen Versandtermin in der Zukunft wählen.');
        }
        return date.toISOString();
    };


    const notesEmpty = document.getElementById('team4all-notes-empty');
    const notesSingle = document.getElementById('team4all-notes-single');
    const notesSingleTitle = document.getElementById('team4all-notes-single-title');
    const notesSingleContent = document.getElementById('team4all-notes-single-content');
    const notesSplit = document.getElementById('team4all-notes-split');
    const notesLeaderTitle = document.getElementById('team4all-notes-leader-title');
    const notesLeaderContent = document.getElementById('team4all-notes-leader-content');
    const notesMemberSection = document.getElementById('team4all-notes-member-section');
    const notesMemberTitle = document.getElementById('team4all-notes-member-title');
    const notesMemberContent = document.getElementById('team4all-notes-member-content');
    const documentsEmpty = document.getElementById('team4all-documents-empty');
    const documentsEmptyTitle = document.getElementById('team4all-documents-empty-title');
    const documentsEmptyCopy = document.getElementById('team4all-documents-empty-copy');
    const documentsList = document.getElementById('team4all-documents-list');
    const documentsSearch = document.getElementById('team4all-documents-search');
    const documentsShowUnassignedButton = document.getElementById('team4all-documents-show-unassigned');
    const documentsUnassignedCount = document.getElementById('team4all-documents-unassigned-count');
    const documentsPanel = document.getElementById('team4all-documents');
    const mailsPanel = document.getElementById('team4all-mails');
    const mailsList = document.getElementById('team4all-mails-list');
    const mailsEmpty = document.getElementById('team4all-mails-empty');
    const mailsEmptyTitle = document.getElementById('team4all-mails-empty-title');
    const mailsEmptyCopy = document.getElementById('team4all-mails-empty-copy');
    const mailsMessage = document.getElementById('team4all-mails-message');
    const mailsCount = document.getElementById('team4all-mails-count');
    const mailsShowUnassignedButton = document.getElementById('team4all-mails-show-unassigned');
    const mailsSearch = document.getElementById('team4all-mails-search');
    const imapAccountSelect = document.getElementById('team4all-imap-account-select');
    const imapRefreshButton = document.getElementById('team4all-imap-refresh');
    const collectionOpenButton = document.getElementById('team4all-collection-open');
    const collectionCount = document.getElementById('team4all-collection-count');
    const collectionDrawer = document.getElementById('team4all-collection-drawer');
    const collectionSummary = document.getElementById('team4all-collection-summary');
    const collectionReminder = document.getElementById('team4all-collection-reminder');
    const collectionMessage = document.getElementById('team4all-collection-message');
    const collectionEmpty = document.getElementById('team4all-collection-empty');
    const collectionList = document.getElementById('team4all-collection-list');
    const collectionClearButton = document.getElementById('team4all-collection-clear');
    const collectionComposeButton = document.getElementById('team4all-collection-compose');
    const contactCollectButton = document.getElementById('team4all-contact-collect');
    const mailReplyAddCollectionButton = document.getElementById('team4all-mail-reply-add-collection');
    const mailReplyCollectionCount = document.getElementById('team4all-mail-reply-collection-count');
    const collectionProgressDialog = document.getElementById('team4all-collection-progress-dialog');
    const collectionProgress = document.getElementById('team4all-collection-progress');
    const collectionProgressLabel = document.getElementById('team4all-collection-progress-label');
    const collectionProgressDetail = document.getElementById('team4all-collection-progress-detail');

    const detailsEmpty = document.getElementById('team4all-details-empty');
    const detailsSingle = document.getElementById('team4all-details-single');
    const detailsSingleEditor = document.getElementById('team4all-details-single-editor');
    const detailsSingleTitle = document.getElementById('team4all-details-single-title');
    const detailsSingleCompany = document.getElementById('team4all-details-single-company');
    const detailsSingleAddressOrigin = document.getElementById('team4all-details-single-address-origin');

    const detailEditors = {
        single: {
            container: detailsSingleEditor,
            title: detailsSingleTitle,
            company: detailsSingleCompany,
            addressOrigin: detailsSingleAddressOrigin,
            fields: {
                anrede: document.getElementById('team4all-details-single-anrede'),
                briefanrede: document.getElementById('team4all-details-single-briefanrede'),
                prefix: document.getElementById('team4all-details-single-prefix'),
                firstName: document.getElementById('team4all-details-single-first-name'),
                lastName: document.getElementById('team4all-details-single-last-name'),
                streetAddress: document.getElementById('team4all-details-single-street-address'),
                postalCode: document.getElementById('team4all-details-single-postal-code'),
                locality: document.getElementById('team4all-details-single-locality'),
                addresses: document.getElementById('team4all-details-single-addresses'),
                telephones: document.getElementById('team4all-details-single-telephones'),
                emails: document.getElementById('team4all-details-single-emails'),
                contactGroups: document.getElementById('team4all-details-single-contact-groups'),
            },
        },
    };

    const setVisible = (element, visible) => {
        if (!element) {
            return;
        }

        element.hidden = !visible;
        element.style.display = visible ? '' : 'none';
    };

    const setContent = (element, value, fallback) => {
        if (!element) {
            return;
        }

        if ('value' in element) {
            element.value = value && value.trim() !== '' ? value : '';
            element.placeholder = fallback;
            return;
        }

        element.textContent = value && value.trim() !== '' ? value : fallback;
    };

    const getEventElement = (target) => {
        if (target instanceof Element) {
            return target;
        }

        if (target instanceof Node && target.parentElement instanceof Element) {
            return target.parentElement;
        }

        return null;
    };

    const activeFilterGroups = new Set();
    let activeGroupMenuState = null;
    let currentDocuments = [];
    let currentDocumentListKind = '';
    let currentMails = [];
    let currentMailListKind = '';
    let activeMailContactUid = '';
    let activeMailContactUids = [];
    let activeMailDialogState = null;
    let mailDialogSavePending = false;
    let mailSaveProgress = null;
    let activeMailContactSuggestionRequestId = 0;
    let activeMailAttachmentDialogState = null;
    let activeMailReplyState = null;
    let activeMailReplyAttachments = [];
    let activeExpandedMailPreviewItem = null;
    let imapAccounts = [];
    const imapMessagePageSize = 50;
    let imapMessagesOffset = 0;
    let imapMessageTotal = 0;
    let imapMailboxTotal = 0;
    let imapMailboxTotalKnown = false;
    let imapMessagesHasMore = false;
    let imapMessagesLoading = false;
    let activeImapMessagesRequestId = 0;
    let activeImapQuery = '';
    let imapSearchReloadTimeout = null;
    let pendingImapMessagesReset = false;
    let activeTemplateObject = '';
    let activeTemplateObjectSourceUid = '';
    let activeDocumentDialogState = null;
    let activeDocumentImportState = null;
    let activeDocumentImportFile = null;
    let activeTemplateList = [];
    let activeMergeDialogState = null;
    let activeTrashEntries = [];
    let activeDocumentSearchRequestId = 0;
    let activeDocumentSearchController = null;
    let activeMailSearchRequestId = 0;
    const mailSearchPreviewCache = new Map();
    let activeContactOptionSearchRequestId = 0;
    let contactSearchReloadTimeout = null;
    let contactLoadMoreInProgress = false;
    const contactPageSize = 100;
    const knownDocumentContactOptions = new Map();
    const knownContactTriggers = new Map();
    const contactOptionSearches = new Map();
    let collectionItems = [];
    let collectionReminderDue = false;
    let activeCollectionPreparationToken = '';
    let collectionPreparationCancelRequested = false;
    let collectionPreparationInBackground = false;

    const decodeDataValue = (value) => {
        if (!value) {
            return '';
        }

        try {
            const binary = atob(value);
            const bytes = Uint8Array.from(binary, (character) => character.charCodeAt(0));

            if (typeof TextDecoder !== 'undefined') {
                return new TextDecoder('utf-8').decode(bytes);
            }

            let decoded = '';
            bytes.forEach((byte) => {
                decoded += `%${byte.toString(16).padStart(2, '0')}`;
            });

            return decodeURIComponent(decoded);
        } catch (error) {
            return value;
        }
    };

    const splitMultilineValue = (value) => value.split(/\r\n|\r|\n/).map((entry) => entry.trim()).filter((entry) => entry !== '');

    const normalizeEmailAddress = (value) => {
        const candidate = String(value || '').trim();
        if (candidate === '') {
            return '';
        }
        const angleMatch = candidate.match(/<([^<>@\s]+@[^<>@\s]+)>/);
        const normalized = (angleMatch ? angleMatch[1] : candidate)
            .replace(/^mailto:/i, '')
            .trim()
            .toLowerCase();
        const emailMatch = normalized.match(/[a-z0-9.!#$%&'*+/=?^_`{|}~-]+@[a-z0-9.-]+\.[a-z]{2,}/i);
        return emailMatch ? emailMatch[0].toLowerCase() : '';
    };

    const emailAddressesFromText = (value) => splitMultilineValue(String(value || ''))
        .flatMap((entry) => entry.split(/[;,]/).map((part) => normalizeEmailAddress(part)))
        .filter((entry) => entry !== '');

    const firstEmailFromText = (value) => splitMultilineValue(value)
        .flatMap((entry) => entry.split(/[;,]/).map((part) => normalizeEmailAddress(part)))
        .find((entry) => entry !== '') || '';

    const parseJsonResponse = async (response, fallbackMessage = 'Serverantwort konnte nicht gelesen werden.') => {
        const text = await response.text();
        if (text.trim() === '') {
            return null;
        }

        try {
            return JSON.parse(text);
        } catch (error) {
            const plainText = text
                .replace(/<script[\s\S]*?<\/script>/gi, ' ')
                .replace(/<style[\s\S]*?<\/style>/gi, ' ')
                .replace(/<[^>]+>/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();
            const detail = plainText !== '' ? plainText.slice(0, 500) : text.slice(0, 200);
            throw new Error(`${fallbackMessage} (${response.status}). ${detail}`);
        }
    };

    const formatFileSize = (size) => {
        const bytes = Number(size || 0);
        if (!Number.isFinite(bytes) || bytes <= 0) {
            return '0 KB';
        }
        if (bytes < 1024 * 1024) {
            return `${(bytes / 1024).toFixed(1).replace('.', ',')} KB`;
        }
        return `${(bytes / 1024 / 1024).toFixed(1).replace('.', ',')} MB`;
    };

    const movableAddressBooks = (() => {
        const encoded = root.dataset.team4allMovableAddressBooks || '';
        if (!encoded) {
            return [];
        }

        try {
            const parsed = JSON.parse(decodeDataValue(encoded));
            return Array.isArray(parsed) ? parsed : [];
        } catch (error) {
            return [];
        }
    })();

    let unassignedDocuments = (() => {
        const encoded = root.dataset.team4allUnassignedDocuments || '';
        if (!encoded) {
            return [];
        }

        try {
            const parsed = JSON.parse(decodeDataValue(encoded));
            return Array.isArray(parsed) ? parsed : [];
        } catch (error) {
            return [];
        }
    })();
    const unassignedDocumentPageSize = 100;
    let unassignedDocumentTotal = Number.parseInt(root.dataset.team4allUnassignedDocumentTotal || `${unassignedDocuments.length}`, 10);
    if (!Number.isFinite(unassignedDocumentTotal) || unassignedDocumentTotal < unassignedDocuments.length) {
        unassignedDocumentTotal = unassignedDocuments.length;
    }
    let unassignedDocumentsOffset = unassignedDocuments.length;
    let unassignedDocumentsHasMore = unassignedDocumentsOffset < unassignedDocumentTotal;
    let unassignedDocumentsLoading = false;
    let unassignedMails = (() => {
        const encoded = root.dataset.team4allUnassignedMails || '';
        if (!encoded) {
            return [];
        }

        try {
            const parsed = JSON.parse(decodeDataValue(encoded));
            return Array.isArray(parsed) ? parsed : [];
        } catch (error) {
            return [];
        }
    })();
    let unassignedMailTotal = Number.parseInt(root.dataset.team4allUnassignedMailTotal || `${unassignedMails.length}`, 10);
    if (!Number.isFinite(unassignedMailTotal) || unassignedMailTotal < unassignedMails.length) {
        unassignedMailTotal = unassignedMails.length;
    }

    const readContactGroups = (element) => {
        if (!element) {
            return [];
        }

        const encoded = element.getAttribute('data-team4all-contact-groups') || '';
        if (encoded === '') {
            return [];
        }

        try {
            const parsed = JSON.parse(decodeDataValue(encoded));
            if (!Array.isArray(parsed)) {
                return [];
            }

            return parsed
                .filter((value) => typeof value === 'string')
                .map((value) => value.trim().toLowerCase())
                .filter((value) => value !== '');
        } catch (error) {
            return [];
        }
    };

    const readDocuments = (element) => {
        if (!element) {
            return [];
        }

        const encoded = element.getAttribute('data-team4all-documents') || '';
        if (encoded === '') {
            return [];
        }

        try {
            const parsed = JSON.parse(decodeDataValue(encoded));
            return Array.isArray(parsed) ? parsed : [];
        } catch (error) {
            return [];
        }
    };

    const normalizeDocumentContactOption = (option) => {
        const uid = (option?.uid || '').trim();
        if (uid === '') {
            return null;
        }

        const title = (option?.title || '').trim();
        const company = (option?.company || '').trim();
        const emails = (option?.emails || '').trim();
        const label = (option?.label || '').trim()
            || (company !== '' && title !== '' && company.toLowerCase() !== title.toLowerCase()
                ? `${title} (${company})`
                : (title || company || uid));
        const searchText = [
            option?.searchText || '',
            label,
            title,
            company,
            emails,
            uid,
        ].join(' ').trim();

        return {
            uid,
            uri: (option?.uri || '').trim(),
            addressBookId: (option?.addressBookId || '').trim(),
            title,
            company,
            email: (option?.email || firstEmailFromText(emails)).trim(),
            emails,
            isMember: Boolean(option?.isMember),
            searchText,
            label,
        };
    };

    const rememberDocumentContactOption = (option) => {
        const normalized = normalizeDocumentContactOption(option);
        if (!normalized) {
            return null;
        }

        knownDocumentContactOptions.set(normalized.uid, {
            ...knownDocumentContactOptions.get(normalized.uid),
            ...normalized,
        });

        return knownDocumentContactOptions.get(normalized.uid);
    };

    const getActiveDetailContactOption = () => {
        const editor = detailEditors.single;
        const contactUid = (editor?.container?.dataset?.contactUid || '').trim();
        if (contactUid === '') {
            return null;
        }

        let originalValue = {};
        try {
            originalValue = JSON.parse(editor.container.dataset.originalValue || '{}');
        } catch (error) {
            originalValue = {};
        }

        const title = (editor.title?.textContent || '').trim();
        const company = (editor.company?.textContent || '')
            .trim()
            .replace(/^\(|\)$/g, '')
            .trim();

        return rememberDocumentContactOption({
            uid: contactUid,
            uri: editor.container.dataset.contactUri || '',
            addressBookId: editor.container.dataset.contactAddressBookId || '',
            title,
            company,
            briefanrede: originalValue.briefanrede || '',
            emails: originalValue.emails || '',
            searchText: [title, company, originalValue.emails || '', contactUid].join(' '),
            isMember: false,
        });
    };

    const updateMailComposeButtonState = () => {
        if (!mailComposeOpenButton) {
            return;
        }

        const hasActiveContact = (detailEditors.single?.container?.dataset?.contactUid || '').trim() !== '';
        mailComposeOpenButton.disabled = !hasActiveContact;
        mailComposeOpenButton.title = hasActiveContact
            ? 'Neue Mail schreiben'
            : 'Neue Mail schreiben: bitte zuerst einen Kontakt auswählen';
        mailComposeOpenButton.setAttribute(
            'aria-label',
            hasActiveContact ? 'Neue Mail schreiben' : 'Neue Mail schreiben: bitte zuerst einen Kontakt auswählen'
        );
    };

    const buildDocumentContactOptions = (sourceRoot = root, includeKnownOptions = true) => {
        const seen = new Set();
        const optionGroups = [];

        const addOptionFromTrigger = (trigger, config = {}) => {
            const {
                uidAttributes = [],
                uriAttributes = [],
                addressBookIdAttributes = [],
                titleAttributes = [],
                companyAttributes = [],
                emailAttributes = [],
                isMember = false,
                targetGroup = null,
            } = config;

            const uid = uidAttributes
                .map((attribute) => trigger.getAttribute(attribute) || '')
                .find((value) => value.trim() !== '')?.trim() || '';
            if (uid === '' || seen.has(uid)) {
                return;
            }

            const uri = uriAttributes
                .map((attribute) => trigger.getAttribute(attribute) || '')
                .find((value) => value.trim() !== '')?.trim() || '';
            const addressBookId = addressBookIdAttributes
                .map((attribute) => trigger.getAttribute(attribute) || '')
                .find((value) => value.trim() !== '')?.trim() || '';
            const title = titleAttributes
                .map((attribute) => trigger.getAttribute(attribute) || '')
                .find((value) => value.trim() !== '')?.trim() || '';
            const company = companyAttributes
                .map((attribute) => trigger.getAttribute(attribute) || '')
                .find((value) => value.trim() !== '')?.trim() || '';
            const emails = emailAttributes
                .map((attribute) => decodeDataValue(trigger.getAttribute(attribute) || ''))
                .find((value) => value.trim() !== '')?.trim() || '';
            const searchText = (trigger.getAttribute('data-team4all-contact-search') || '').trim();

            const option = rememberDocumentContactOption({
                uid,
                uri,
                addressBookId,
                title,
                company,
                email: firstEmailFromText(emails),
                emails,
                isMember,
                searchText,
                label: company !== '' && title !== '' && company.toLowerCase() !== title.toLowerCase()
                    ? `${title} (${company})`
                    : (title || company || uid),
            });
            if (!option) {
                return;
            }

            seen.add(uid);
            // Keep the group context for contacts found only in a dialog search.
            knownContactTriggers.set(uid, trigger);
            if (targetGroup) {
                targetGroup.push(option);
                return;
            }

            optionGroups.push([option]);
        };

        Array.from(sourceRoot.querySelectorAll('.team4all-contact-group')).forEach((group) => {
            const leaderTrigger = group.querySelector('.team4all-contact-group__header.team4all-contact-trigger');
            const memberTriggers = Array.from(group.querySelectorAll('.team4all-contact-item.team4all-contact-trigger'));
            const optionGroup = [];

            if (leaderTrigger) {
                addOptionFromTrigger(leaderTrigger, {
                    uidAttributes: ['data-team4all-leader-detail-uid', 'data-team4all-detail-uid', 'data-team4all-leader-uid'],
                    uriAttributes: ['data-team4all-leader-detail-uri', 'data-team4all-detail-uri', 'data-team4all-leader-uri'],
                    addressBookIdAttributes: ['data-team4all-leader-detail-address-book-id', 'data-team4all-detail-address-book-id', 'data-team4all-leader-address-book-id'],
                    titleAttributes: ['data-team4all-leader-detail-title', 'data-team4all-detail-title', 'data-team4all-leader-title'],
                    companyAttributes: ['data-team4all-detail-company', 'data-team4all-group-company'],
                    emailAttributes: ['data-team4all-leader-detail-emails', 'data-team4all-detail-emails'],
                    isMember: false,
                    targetGroup: optionGroup,
                });
            }

            memberTriggers.forEach((trigger) => {
                addOptionFromTrigger(trigger, {
                    uidAttributes: ['data-team4all-detail-uid', 'data-team4all-note-uid'],
                    uriAttributes: ['data-team4all-detail-uri', 'data-team4all-note-uri'],
                    addressBookIdAttributes: ['data-team4all-detail-address-book-id', 'data-team4all-note-address-book-id'],
                    titleAttributes: ['data-team4all-detail-title', 'data-team4all-note-title'],
                    companyAttributes: ['data-team4all-detail-company', 'data-team4all-group-company'],
                    emailAttributes: ['data-team4all-detail-emails'],
                    isMember: !!leaderTrigger,
                    targetGroup: optionGroup,
                });
            });

            if (optionGroup.length > 0) {
                optionGroups.push(optionGroup);
            }
        });

        if (includeKnownOptions) {
            const activeOption = getActiveDetailContactOption();
            if (activeOption && !seen.has(activeOption.uid)) {
                seen.add(activeOption.uid);
                optionGroups.unshift([activeOption]);
            }

            knownDocumentContactOptions.forEach((option) => {
                if (seen.has(option.uid)) {
                    return;
                }

                seen.add(option.uid);
                optionGroups.push([option]);
            });
        }

        return optionGroups;
    };

    const getDocumentContactOptionsForQuery = (queryValue = '') => {
        const query = queryValue.trim().toLowerCase();
        const matchesQuery = (option) => (
            query === ''
            || option.label.toLowerCase().includes(query)
            || option.searchText.toLowerCase().includes(query)
            || option.company.toLowerCase().includes(query)
        );

        return buildDocumentContactOptions().flatMap((groupOptions) => {
            if (query === '') {
                return groupOptions;
            }

            const matchingOptions = groupOptions.filter(matchesQuery);
            if (matchingOptions.length === 0) {
                return [];
            }

            const leaderOption = groupOptions.find((option) => !option.isMember) || null;
            const hasMatchingMember = matchingOptions.some((option) => option.isMember);

            if (leaderOption && hasMatchingMember && !matchingOptions.some((option) => option.uid === leaderOption.uid)) {
                return [leaderOption, ...matchingOptions];
            }

            return matchingOptions;
        });
    };

    const findDocumentContactOption = (uid) => {
        const resolvedUid = typeof uid === 'string' ? uid.trim() : '';
        if (resolvedUid === '') {
            return null;
        }

        return buildDocumentContactOptions()
            .flat()
            .find((option) => option.uid === resolvedUid) || null;
    };

    const findDocumentContactOptionByEmail = (emailValue = '') => {
        const targetEmail = normalizeEmailAddress(emailValue);
        if (targetEmail === '') {
            return null;
        }

        return buildDocumentContactOptions(root, true)
            .flat()
            .find((option) => {
                const optionEmails = new Set([
                    normalizeEmailAddress(option.email || ''),
                    ...emailAddressesFromText(option.emails || ''),
                ].filter((entry) => entry !== ''));
                return optionEmails.has(targetEmail);
            }) || null;
    };

    const findDocumentContactOptionForMailEntry = (mailEntry) => {
        const candidates = emailAddressesFromText(mailEntry?.from || '');
        for (const email of candidates) {
            const option = findDocumentContactOptionByEmail(email);
            if (option) {
                return option;
            }
        }

        return null;
    };

    const loadMailContactSuggestions = async (mailEntry) => {
        const senderEmails = emailAddressesFromText(mailEntry?.from || '');
        if (senderEmails.length === 0 || mailContactSuggestionsUrl === '') {
            return;
        }

        const requestId = ++activeMailContactSuggestionRequestId;
        const mailKey = getMailKey(mailEntry);
        try {
            const url = new URL(mailContactSuggestionsUrl, window.location.origin);
            url.searchParams.set('emails', JSON.stringify(senderEmails));
            const response = await fetch(url.toString(), {
                headers: { Accept: 'application/json', requesttoken: getRequestToken() },
            });
            const payload = await response.json().catch(() => null);
            if (!response.ok || !payload?.found || !Array.isArray(payload.contacts)) {
                return;
            }

            const contacts = payload.contacts
                .map((contact) => {
                    const option = rememberDocumentContactOption(contact);
                    if (!option) {
                        return null;
                    }
                    return {
                        option,
                        matchedEmails: Array.isArray(contact?.matchedEmails)
                            ? contact.matchedEmails.map(normalizeEmailAddress).filter((email) => email !== '')
                            : [],
                    };
                })
                .filter((entry) => entry !== null);
            if (requestId !== activeMailContactSuggestionRequestId
                || !activeMailDialogState
                || mailDialogSavePending
                || getMailKey(activeMailDialogState.mailEntry || {}) !== mailKey) {
                return;
            }

            const suggestions = [];
            const suggestedUids = new Set();
            senderEmails.forEach((senderEmail) => {
                const normalizedSenderEmail = normalizeEmailAddress(senderEmail);
                const matches = contacts.filter((entry) => entry.matchedEmails.includes(normalizedSenderEmail));
                if (matches.length !== 1 || suggestedUids.has(matches[0].option.uid)) {
                    return;
                }
                suggestedUids.add(matches[0].option.uid);
                suggestions.push(matches[0].option);
            });

            const selectedPrimaryUid = (activeMailDialogState.selectedContactUid || '').trim();
            const selectedSecondaryUid = (activeMailDialogState.selectedSecondaryContactUid || '').trim();
            const primaryIsUntouched = selectedPrimaryUid === '' && (mailDialogSearch?.value.trim() || '') === '';
            if (primaryIsUntouched && suggestions.length > 0) {
                selectMailDialogOption(suggestions[0].uid, suggestions[0].label, 'primary');
                activeMailDialogState.senderEmailMatchedContactUid = suggestions[0].uid;
            }

            const effectivePrimaryUid = (activeMailDialogState.selectedContactUid || '').trim();
            const secondarySuggestion = suggestions.find((option) => option.uid !== effectivePrimaryUid) || null;
            const secondaryIsUntouched = selectedSecondaryUid === '' && (mailDialogSecondarySearch?.value.trim() || '') === '';
            if (secondaryIsUntouched && secondarySuggestion) {
                selectMailDialogOption(secondarySuggestion.uid, secondarySuggestion.label, 'secondary');
            }

            if (suggestions.length === 0 && contacts.length > 0 && primaryIsUntouched) {
                if (mailDialogSearch) {
                    mailDialogSearch.value = senderEmails[0];
                }
                renderMailDialogResults('primary');
            }
        } catch (error) {
            console.error(error);
        }
    };

    const getActiveDocumentContactOption = () => {
        const activeUid = (detailEditors.single?.container?.dataset?.contactUid || '').trim();
        if (activeUid === '') {
            return null;
        }

        return findDocumentContactOption(activeUid);
    };

    const getParenthesizedSuffix = (value) => {
        const match = typeof value === 'string' ? value.trim().match(/(\([^()]+\))\s*$/) : null;
        return match ? match[1] : '';
    };

    const getShortUidAssignmentLabel = (value) => {
        const normalizedValue = typeof value === 'string'
            ? value.trim().replace(/^\(|\)$/g, '')
            : '';
        if (normalizedValue === '') {
            return '';
        }

        const prefixMatch = normalizedValue.match(/^([A-ZÄÖÜ]{2,10}-\d+)/u)
            || normalizedValue.match(/^([A-ZÄÖÜ]{2,10})(?:[^A-ZÄÖÜ0-9]|$)/u);
        if (prefixMatch) {
            return `(${prefixMatch[1]})`;
        }

        return '';
    };

    const getDocumentAssignmentLabel = (documentEntry) => {
        const contactUid = typeof documentEntry?.contactUid === 'string' ? documentEntry.contactUid.trim() : '';
        const secondaryContactUid = typeof documentEntry?.secondaryContactUid === 'string' ? documentEntry.secondaryContactUid.trim() : '';
        const formatAssignment = (uid) => {
            if (uid === '' || uid === '__unassigned__') {
                return '';
            }

            const assignedContactOption = findDocumentContactOption(uid);
            const labelSuffix = getParenthesizedSuffix(assignedContactOption?.label || '')
                || getParenthesizedSuffix(assignedContactOption?.title || '')
                || getParenthesizedSuffix(assignedContactOption?.company || '');
            if (labelSuffix !== '') {
                return labelSuffix;
            }

            return getShortUidAssignmentLabel(assignedContactOption?.company || '')
                || getShortUidAssignmentLabel(assignedContactOption?.title || '')
                || getShortUidAssignmentLabel(assignedContactOption?.label || '')
                || getShortUidAssignmentLabel(uid);
        };

        return [formatAssignment(contactUid), formatAssignment(secondaryContactUid)]
            .filter((value, index, values) => value !== '' && values.indexOf(value) === index)
            .join(' / ');
    };

    const updateUnassignedDocumentCount = (visible) => {
        if (!documentsUnassignedCount) {
            return;
        }

        documentsUnassignedCount.textContent = `(${unassignedDocumentTotal})`;
        documentsUnassignedCount.hidden = !visible;
    };

    const setUnassignedDocumentTotal = (total) => {
        const resolvedTotal = Number.parseInt(`${total}`, 10);
        if (!Number.isFinite(resolvedTotal) || resolvedTotal < 0) {
            return;
        }

        unassignedDocumentTotal = resolvedTotal;
        unassignedDocumentsHasMore = unassignedDocumentsOffset < unassignedDocumentTotal;
        updateUnassignedDocumentCount(currentDocumentListKind === 'unassigned');
    };

    const adjustUnassignedDocumentTotal = (delta) => {
        const resolvedDelta = Number.parseInt(`${delta}`, 10);
        if (!Number.isFinite(resolvedDelta) || resolvedDelta === 0) {
            return;
        }

        setUnassignedDocumentTotal(Math.max(0, unassignedDocumentTotal + resolvedDelta));
    };

    const updateMailCount = () => {
        if (!mailsCount) {
            return;
        }
        if (currentMailListKind === 'unassigned') {
            mailsCount.textContent = `(${unassignedMailTotal})`;
            mailsCount.hidden = false;
            return;
        }
        if (currentMailListKind === 'imap' && imapMailboxTotalKnown) {
            mailsCount.textContent = `(${imapMailboxTotal})`;
            mailsCount.hidden = false;
            return;
        }
        mailsCount.hidden = true;
    };

    const showMailMessage = (message = '', isError = false) => {
        if (!mailsMessage) {
            return;
        }
        mailsMessage.hidden = message === '';
        mailsMessage.textContent = message;
        mailsMessage.dataset.state = isError ? 'error' : 'info';
    };

    const hideGroupMenu = () => {
        if (!groupMenu) {
            return;
        }

        groupMenu.hidden = true;
        groupMenu.style.display = 'none';
        groupMenu.style.left = '';
        groupMenu.style.top = '';
        groupMenu.style.transformOrigin = '';
    };

    const closeMoveDialog = () => {
        if (!groupMoveDialog) {
            return;
        }

        groupMoveDialog.hidden = true;
        groupMoveDialog.style.display = 'none';
    };

    const closeDocumentDialog = () => {
        if (!documentDialog) {
            return;
        }

        documentDialog.hidden = true;
        documentDialog.style.display = 'none';
        activeDocumentDialogState = null;

        if (documentDialogSearch) {
            documentDialogSearch.value = '';
        }
        if (documentDialogSecondarySearch) {
            documentDialogSecondarySearch.value = '';
        }
        if (documentDialogFileName) {
            documentDialogFileName.value = '';
        }
        if (documentDialogSubject) {
            documentDialogSubject.value = '';
        }
        if (documentDialogDate) {
            documentDialogDate.value = '';
        }

        if (documentDialogSelection) {
            documentDialogSelection.textContent = 'Keine Karten-UID ausgewählt';
        }
        if (documentDialogSecondarySelection) {
            documentDialogSecondarySelection.textContent = 'Keine sekundäre Karten-UID ausgewählt';
        }

        if (documentDialogConfirmButton) {
            documentDialogConfirmButton.disabled = true;
        }
        if (documentDialogPrivateButton) {
            documentDialogPrivateButton.disabled = false;
            documentDialogPrivateButton.setAttribute('aria-pressed', 'false');
            documentDialogPrivateButton.textContent = 'Privat markieren';
        }

        if (documentDialogResults) {
            documentDialogResults.replaceChildren();
            documentDialogResults.hidden = true;
        }
        if (documentDialogSecondaryResults) {
            documentDialogSecondaryResults.replaceChildren();
            documentDialogSecondaryResults.hidden = true;
        }
    };

    const closeMailDialog = (afterSave = false) => {
        if (!mailDialog || (mailDialogSavePending && !afterSave)) {
            return;
        }

        mailDialog.hidden = true;
        mailDialog.style.display = 'none';
        activeMailDialogState = null;

        [mailDialogSubject, mailDialogFrom, mailDialogDate, mailDialogSearch, mailDialogSecondarySearch].forEach((field) => {
            if (field) {
                field.value = '';
            }
        });
        if (mailDialogMessage) {
            mailDialogMessage.hidden = true;
            mailDialogMessage.textContent = '';
        }
        if (mailDialogCollectButton) {
            mailDialogCollectButton.hidden = true;
            mailDialogCollectButton.disabled = true;
            mailDialogCollectButton.title = '';
        }
        if (mailDialogSelection) {
            mailDialogSelection.textContent = 'Keine Karten-UID ausgewählt';
        }
        if (mailDialogSecondarySelection) {
            mailDialogSecondarySelection.textContent = 'Keine sekundäre Karten-UID ausgewählt';
        }
        if (mailDialogPrivate) {
            mailDialogPrivate.disabled = false;
            mailDialogPrivate.setAttribute('aria-pressed', 'false');
            mailDialogPrivate.textContent = 'Privat markieren';
        }
        if (mailDialogConfirmButton) {
            mailDialogConfirmButton.disabled = true;
        }
        [mailDialogResults, mailDialogSecondaryResults].forEach((element) => {
            if (element) {
                element.replaceChildren();
                element.hidden = true;
            }
        });
    };

    const closeMailAttachmentDialog = () => {
        if (!mailAttachmentDialog) {
            return;
        }

        mailAttachmentDialog.hidden = true;
        mailAttachmentDialog.style.display = 'none';
        activeMailAttachmentDialogState = null;
        if (mailAttachmentList) {
            mailAttachmentList.replaceChildren();
        }
        if (mailAttachmentMessage) {
            mailAttachmentMessage.hidden = true;
            mailAttachmentMessage.textContent = '';
        }
        if (mailAttachmentConfirmButton) {
            mailAttachmentConfirmButton.disabled = true;
        }
    };

    let mailReplyBaseline = null;
    const mailReplySnapshot = () => JSON.stringify([
        ...[mailReplySender, mailReplyTo, mailReplyCc, mailReplyBcc, mailReplySubject, mailReplyBody, mailScheduledAt, mailPriority].map(field => field?.value || ''),
        mailReplyEditor?.innerHTML || '',
        activeMailReplyAttachments.map(attachment => attachment.key),
        window.Team4AllRecipients?.snapshot() || [],
    ]);
    const hasMailReplyChanges = () => mailReplyDialog && !mailReplyDialog.hidden
        && mailReplyBaseline !== null && mailReplySnapshot() !== mailReplyBaseline;
    const requestCloseMailReplyDialog = () => {
        if (hasMailReplyChanges() && !window.confirm('Mailentwurf verwerfen? Ihre Eingaben und Anhänge gehen dabei verloren.')) return;
        closeMailReplyDialog();
    };
    window.addEventListener('beforeunload', event => {
        if (hasMailReplyChanges()) { event.preventDefault(); event.returnValue = ''; }
    });

    const closeMailReplyDialog = () => {
        if (!mailReplyDialog) {
            return;
        }

        if (activeCollectionPreparationToken !== '') {
            void cancelCollectionPreparation().catch((error) => console.error(error));
        }
        recipientSearches.forEach(search => search.hide());
        window.Team4AllRecipients?.reset();
        mailReplyBaseline = null;
        if (mailReplyEditor) mailReplyEditor.replaceChildren();
        mailReplyDialog.hidden = true;
        mailReplyDialog.style.display = 'none';
        activeMailReplyState = null;
        [mailReplyTo, mailReplyCc, mailReplyBcc, mailReplySubject, mailReplyBody, mailScheduledAt].forEach((field) => {
            if (field) {
                field.value = '';
            }
        });
        if (mailPriority) mailPriority.value = 'normal';
        if (mailScheduleDetails) mailScheduleDetails.open = false;
        updateMailSchedule();
        [mailReplySender, mailReplyTextBlock].forEach((field) => {
            if (field) {
                field.replaceChildren();
            }
        });
        if (mailReplyMessage) {
            mailReplyMessage.hidden = true;
            mailReplyMessage.textContent = '';
            mailReplyMessage.removeAttribute('data-state');
        }
        resetMailReplyAttachments();
        if (mailReplySendButton) {
            mailReplySendButton.disabled = false;
        }
    };

    const closeDocumentImportDialog = () => {
        if (!documentImportDialog) {
            return;
        }

        documentImportDialog.hidden = true;
        documentImportDialog.style.display = 'none';
        activeDocumentImportState = null;

        if (documentImportMessage) {
            documentImportMessage.hidden = true;
            documentImportMessage.textContent = '';
        }
        if (documentImportSource) {
            documentImportSource.value = 'local';
        }
        if (documentImportDate) {
            documentImportDate.value = '';
        }
        if (documentImportLocalFile) {
            documentImportLocalFile.value = '';
        }
        activeDocumentImportFile = null;
        if (documentImportLocalLabel) {
            documentImportLocalLabel.textContent = 'Datei auswählen oder hier ablegen';
        }
        if (documentImportNextcloudPath) {
            documentImportNextcloudPath.value = '';
        }
        if (documentImportUnit) {
            documentImportUnit.value = '';
        }
        if (documentImportTopic) {
            documentImportTopic.value = '';
        }
        if (documentImportSendMail) {
            documentImportSendMail.checked = false;
        }
        if (documentImportMailRecipient) {
            documentImportMailRecipient.value = '';
        }
        if (documentImportMailSubject) {
            documentImportMailSubject.value = '';
        }
        if (documentImportMailBody) {
            documentImportMailBody.value = '';
        }
        if (documentImportMailSection) {
            documentImportMailSection.hidden = true;
        }
        if (documentImportSearch) {
            documentImportSearch.value = '';
        }
        if (documentImportSelection) {
            documentImportSelection.textContent = 'Keine Karten-UID ausgewählt';
        }
        if (documentImportResults) {
            documentImportResults.replaceChildren();
            documentImportResults.hidden = true;
        }
        if (documentImportConfirmButton) {
            documentImportConfirmButton.disabled = true;
        }
        if (documentImportLocalSection) {
            documentImportLocalSection.hidden = false;
            documentImportLocalSection.classList.remove('team4all-document-import__dropzone--dragover');
        }
        if (documentImportNextcloudSection) {
            documentImportNextcloudSection.hidden = true;
        }
    };

    const closeTemplateDialog = () => {
        if (!templateDialog) {
            return;
        }

        templateDialog.hidden = true;
        templateDialog.style.display = 'none';
        activeTemplateList = [];

        if (templateDialogMessage) {
            templateDialogMessage.hidden = true;
            templateDialogMessage.textContent = '';
        }
        if (templateDialogSelect) {
            templateDialogSelect.replaceChildren();
        }
        if (templateDialogName) {
            templateDialogName.value = '';
        }
        if (templateDialogTopic) {
            templateDialogTopic.value = '';
        }
        if (templateDialogUnit) {
            templateDialogUnit.value = '';
        }
        if (templateDialogReference) {
            templateDialogReference.value = '';
        }
        if (templateDialogParams) {
            templateDialogParams.value = '';
        }
        if (templateDialogConfirmButton) {
            templateDialogConfirmButton.disabled = false;
        }
    };

    const readTemplateParameters = () => {
        if (!templateDialogParams) {
            return {};
        }

        const parameters = {};
        templateDialogParams.value.split(/\r\n|\r|\n/).forEach((line) => {
            const trimmedLine = line.trim();
            if (trimmedLine === '' || trimmedLine.startsWith('#')) {
                return;
            }

            const separatorIndex = trimmedLine.indexOf('=');
            if (separatorIndex <= 0) {
                return;
            }

            const key = trimmedLine.slice(0, separatorIndex).trim();
            const value = trimmedLine.slice(separatorIndex + 1).trim();
            if (key === '') {
                return;
            }

            parameters[key] = value;
        });

        return parameters;
    };

    const syncTemplateParameterIntoParametersField = (keyName, parameterValue) => {
        if (!templateDialogParams) {
            return;
        }

        const resolvedKeyName = (keyName || '').trim().toLowerCase();
        if (resolvedKeyName === '') {
            return;
        }

        const resolvedValue = (parameterValue || '').trim();
        const sourceLines = templateDialogParams.value.split(/\r\n|\r|\n/);
        const nextLines = sourceLines.filter((line) => {
            const trimmedLine = line.trim();
            if (trimmedLine === '') {
                return true;
            }

            const separatorIndex = trimmedLine.indexOf('=');
            if (separatorIndex <= 0) {
                return true;
            }

            const key = trimmedLine.slice(0, separatorIndex).trim().toLowerCase();
            return key !== resolvedKeyName;
        });

        while (nextLines.length > 0 && nextLines[nextLines.length - 1].trim() === '') {
            nextLines.pop();
        }

        if (resolvedValue !== '') {
            nextLines.push(`${resolvedKeyName}=${resolvedValue}`);
        }

        templateDialogParams.value = nextLines.join('\n');
    };

    const extractFileExtension = (fileName) => {
        const value = (fileName || '').trim();
        const dotIndex = value.lastIndexOf('.');
        if (dotIndex <= 0 || dotIndex === value.length - 1) {
            return '';
        }

        return value.slice(dotIndex + 1).toLowerCase();
    };

    const generateUuidV4 = () => {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }

        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (char) => {
            const randomValue = Math.floor(Math.random() * 16);
            const value = char === 'x' ? randomValue : ((randomValue & 0x3) | 0x8);
            return value.toString(16);
        });
    };

    const updateGeneratedTemplateFileName = () => {
        if (!templateDialogName || !templateDialogSelect) {
            return;
        }

        const selectedTemplateName = (templateDialogSelect.value || '').trim();
        const extension = extractFileExtension(selectedTemplateName) || 'docx';
        templateDialogName.value = `${generateUuidV4()}.${extension}`;
    };

    const getActiveTemplateObjectValue = () => {
        const editor = detailEditors.single;
        const currentValues = editor ? readDetailEditorValues(editor) : {};
        const contactUid = editor?.container?.dataset?.contactUid || '';
        if (activeTemplateObjectSourceUid !== '' && activeTemplateObjectSourceUid === contactUid) {
            return currentValues?.lastName || '';
        }

        return activeTemplateObject;
    };

    const buildTemplateDefaultParameters = () => {
        const editor = detailEditors.single;
        const currentValues = editor ? readDetailEditorValues(editor) : {};
        const contactUid = editor?.container?.dataset?.contactUid || '';
        const templateObject = getActiveTemplateObjectValue();
        const detailTitle = (editor?.title?.textContent || '').trim();
        const detailCompany = (editor?.company?.textContent || '').replace(/[()]/g, '').trim();
        const firstEmail = (currentValues?.emails || '').split(/\r\n|\r|\n/).map((value) => value.trim()).find((value) => value !== '') || '';
        const firstPhone = (currentValues?.telephones || '').split(/\r\n|\r|\n/).map((value) => value.trim()).find((value) => value !== '') || '';
        const formattedDate = new Intl.DateTimeFormat('de-DE', dateTimeFormatOptions({
            day: '2-digit',
            month: 'long',
            year: 'numeric',
        })).format(new Date());

        const defaults = {
            datum: formattedDate,
            brieftrenner: '[[NeuerBrief]]',
            serienbrieftrenner: '[[NeuerBrief]]',
            epost_trenner: '[[NeuerBrief]]',
            kontakt_uid: contactUid,
            anrede: currentValues?.anrede || '',
            briefanrede: currentValues?.briefanrede || '',
            titel: currentValues?.prefix || '',
            vorname: currentValues?.firstName || '',
            nachname: currentValues?.lastName || '',
            name: detailTitle,
            firma: detailCompany,
            objekt: templateObject,
            strasse: currentValues?.streetAddress || '',
            plz: currentValues?.postalCode || '',
            ort: currentValues?.locality || '',
            telefon: firstPhone,
            email: firstEmail,
        };

        return Object.entries(defaults)
            .filter(([, value]) => typeof value === 'string' && value.trim() !== '')
            .map(([key, value]) => `${key}=${value}`)
            .join('\n');
    };

    const buildTemplateRouteCandidates = (primaryUrl, pathSuffixes) => {
        const webroot = (window.OC?.webroot || '').trim();
        const prefixes = ['', '/index.php'];
        const fallbackCandidates = [];

        prefixes.forEach((prefix) => {
            pathSuffixes.forEach((suffix) => {
                if (typeof window.OC?.generateUrl === 'function') {
                    try {
                        fallbackCandidates.push(window.OC.generateUrl(suffix));
                    } catch (error) {
                        // Fall back to explicit webroot prefixes below.
                    }
                }
                fallbackCandidates.push(`${webroot}${prefix}${suffix}`);
            });
        });

        return Array.from(new Set(
            [primaryUrl, ...fallbackCandidates]
                .map((value) => (value || '').trim())
                .filter((value) => value !== '')
        ));
    };

    const loadDocumentTemplates = async () => {
        const candidates = buildTemplateRouteCandidates(documentTemplateListUrl, [
            '/apps/team4all/document/templates',
            '/apps/team4all/document/template/list',
        ]);
        if (candidates.length === 0) {
            return [];
        }

        let lastStatus = 0;
        for (const url of candidates) {
            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    requesttoken: getRequestToken(),
                },
            });

            if (response.ok) {
                const payload = await response.json();
                return Array.isArray(payload?.templates) ? payload.templates : [];
            }

            lastStatus = response.status;
            if (response.status !== 404) {
                break;
            }
        }

        throw new Error(`Loading templates failed with status ${lastStatus}`);
    };

    const renderTemplateOptions = () => {
        if (!templateDialogSelect) {
            return;
        }

        templateDialogSelect.replaceChildren();
        if (activeTemplateList.length === 0) {
            const option = document.createElement('option');
            option.value = '';
            option.textContent = 'Keine Vorlage verfügbar';
            templateDialogSelect.appendChild(option);
            if (templateDialogConfirmButton) {
                templateDialogConfirmButton.disabled = true;
            }
            if (templateDialogName) {
                templateDialogName.value = '';
            }
            return;
        }

        activeTemplateList.forEach((templateEntry) => {
            const option = document.createElement('option');
            option.value = (templateEntry?.fileName || '').toString();
            option.textContent = (templateEntry?.label || templateEntry?.fileName || 'Vorlage').toString();
            templateDialogSelect.appendChild(option);
        });

        if (templateDialogConfirmButton) {
            templateDialogConfirmButton.disabled = false;
        }
        updateGeneratedTemplateFileName();
    };

    const openTemplateDialog = async () => {
        if (!templateDialog || !templateDialogSelect || !templateDialogParams) {
            return;
        }

        if (templateDialogMessage) {
            templateDialogMessage.hidden = true;
            templateDialogMessage.textContent = '';
        }
        if (templateDialogConfirmButton) {
            templateDialogConfirmButton.disabled = true;
        }

        templateDialog.hidden = false;
        templateDialog.style.display = 'flex';
        templateDialogSelect.replaceChildren();
        activeTemplateList = [];
        templateDialogParams.value = buildTemplateDefaultParameters();

        try {
            activeTemplateList = await loadDocumentTemplates();
            renderTemplateOptions();
        } catch (error) {
            if (templateDialogMessage) {
                templateDialogMessage.hidden = false;
                templateDialogMessage.textContent = `Vorlagen konnten nicht geladen werden: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`;
            }
        }
    };

    const createDocumentFromTemplate = async () => {
        if (!templateDialogSelect) {
            return;
        }

        const templateFileName = (templateDialogSelect.value || '').trim();
        if (templateFileName === '') {
            throw new Error('Bitte eine Vorlage auswählen.');
        }

        if (templateDialogConfirmButton) {
            templateDialogConfirmButton.disabled = true;
        }

        const candidates = buildTemplateRouteCandidates(documentTemplateCreateUrl, [
            '/apps/team4all/document/template/create',
        ]);
        if (candidates.length === 0) {
            throw new Error('Template create route is not configured.');
        }

        const templateParameters = readTemplateParameters();
        const templateObject = getActiveTemplateObjectValue();
        templateParameters.objekt = templateObject;
        templateParameters.Objekt = templateObject;
        const templateTopic = (templateDialogTopic?.value || '').trim();
        templateParameters.thema = templateTopic;
        templateParameters.Thema = templateTopic;
        const templateUnit = (templateDialogUnit?.value || '').trim();
        templateParameters.einheit = templateUnit;
        templateParameters.Einheit = templateUnit;
        const templateReference = (templateDialogReference?.value || '').trim();
        if (templateReference !== '') {
            templateParameters.ihr_zeichen = templateReference;
            templateParameters.ihrzeichen = templateReference;
            templateParameters['Ihr Zeichen'] = templateReference;
        }

        const requestBody = new URLSearchParams({
            templateFileName,
            parametersJson: JSON.stringify(templateParameters),
        }).toString();

        let payload = null;
        let lastStatus = 0;
        for (const url of candidates) {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    requesttoken: getRequestToken(),
                },
                body: requestBody,
            });
            if (response.ok) {
                payload = await response.json();
                break;
            }

            lastStatus = response.status;
            if (response.status !== 404) {
                throw new Error(`Creating document from template failed with status ${response.status}`);
            }
        }
        if (!payload) {
            throw new Error(`Creating document from template failed with status ${lastStatus || 404}`);
        }

        if (!payload?.created) {
            throw new Error(payload?.message || 'Dokument konnte nicht aus Vorlage erstellt werden.');
        }

        if (payload?.document && typeof payload.document === 'object') {
            if ((payload.document?.contactUid || '') === '__unassigned__') {
                upsertUnassignedDocument(payload.document);
            }
            currentDocuments = [
                payload.document,
                ...currentDocuments.filter((documentEntry) => getDocumentKey(documentEntry) !== getDocumentKey(payload.document || {})),
            ];
            showDocuments(currentDocuments, {
                listKind: currentDocumentListKind === 'unassigned' ? 'unassigned' : 'assigned',
            });
        }

        const openUrl = typeof payload?.openUrl === 'string' ? payload.openUrl.trim() : '';
        if (openUrl !== '') {
            window.open(openUrl, '_blank', 'noopener,noreferrer');
        }

        closeTemplateDialog();
        void refreshContactList().catch((error) => {
            console.error(error);
        });
    };

    const closeMergeDialog = () => {
        if (!contactMergeDialog) {
            return;
        }

        contactMergeDialog.hidden = true;
        contactMergeDialog.style.display = 'none';
        activeMergeDialogState = null;

        if (contactMergeSearch) {
            contactMergeSearch.value = '';
        }
        if (contactMergeSelection) {
            contactMergeSelection.textContent = 'Kein Zielkontakt ausgewählt';
        }
        if (contactMergeConfirmButton) {
            contactMergeConfirmButton.disabled = true;
        }
        if (contactMergeResults) {
            contactMergeResults.replaceChildren();
            contactMergeResults.hidden = true;
        }
    };

    const closeTrashDialog = () => {
        if (!trashDialog) {
            return;
        }

        trashDialog.hidden = true;
        trashDialog.style.display = 'none';
        activeTrashEntries = [];

        if (trashDialogList) {
            trashDialogList.replaceChildren();
        }
        if (trashDialogMessage) {
            trashDialogMessage.hidden = true;
            trashDialogMessage.textContent = '';
        }
    };

    const formatTrashDate = (value) => {
        const rawValue = (value || '').trim();
        if (rawValue === '') {
            return 'n/a';
        }

        const date = new Date(rawValue);
        if (Number.isNaN(date.getTime())) {
            return rawValue;
        }

        return date.toLocaleString('de-DE', dateTimeFormatOptions({
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
        }));
    };

    const formatTrashAction = (value) => {
        const action = (value || '').trim().toLowerCase();
        const labels = {
            group_delete: 'Gruppenlöschung',
            contact_delete: 'Kontaktlöschung',
            contact_update: 'Kontaktänderung',
            note_update: 'Notizänderung',
            merge_source_delete: 'Zusammenführen (Quelle gelöscht)',
            document_assignment_change: 'Dokumentzuordnung geändert',
            contact_move_delete_source: 'Kontakt verschoben (Quelle gelöscht)',
            group_move_contact_delete_source: 'Gruppe verschoben (Quelle gelöscht)',
            contact_move_update: 'Kontaktverschiebung (Kontakt geändert)',
            group_move_contact_update: 'Gruppenverschiebung (Kontakt geändert)',
        };

        if (labels[action]) {
            return labels[action];
        }

        if (action === '') {
            return 'n/a';
        }

        return action.replaceAll('_', ' ');
    };

    const renderTrashDialogEntries = () => {
        if (!trashDialogList) {
            return;
        }

        trashDialogList.replaceChildren();
        if (activeTrashEntries.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'team4all-document-dialog__selection';
            empty.textContent = 'Keine eigenen Papierkorb-Einträge vorhanden.';
            trashDialogList.appendChild(empty);
            return;
        }

        activeTrashEntries.forEach((entry) => {
            const item = document.createElement('div');
            item.className = 'team4all-trash-list__item';

            const meta = document.createElement('div');
            meta.className = 'team4all-trash-list__meta';

            const title = document.createElement('div');
            title.className = 'team4all-trash-list__title';
            title.textContent = (entry?.displayName || entry?.contactUid || 'Kontakt').toString();

            const subtitle = document.createElement('div');
            subtitle.className = 'team4all-trash-list__subtitle';
            subtitle.textContent = `Aktion: ${formatTrashAction((entry?.action || '').toString())} | Gespeichert: ${formatTrashDate((entry?.createdAt || '').toString())} | Ablauf: ${formatTrashDate((entry?.restoreUntilAt || '').toString())}`;

            meta.append(title, subtitle);

            const restoreButton = document.createElement('button');
            restoreButton.type = 'button';
            restoreButton.className = 'team4all-trash-list__button';
            restoreButton.dataset.team4allTrashEntryId = String(entry?.id || 0);
            restoreButton.textContent = 'Wiederherstellen';

            item.append(meta, restoreButton);
            trashDialogList.appendChild(item);
        });
    };

    const updateDocumentDialogPrivateButton = () => {
        if (!documentDialogPrivateButton || !activeDocumentDialogState) {
            return;
        }

        const isPrivate = Boolean(activeDocumentDialogState.documentEntry?.private);
        documentDialogPrivateButton.setAttribute('aria-pressed', isPrivate ? 'true' : 'false');
        documentDialogPrivateButton.textContent = isPrivate ? 'Privat entfernen' : 'Privat markieren';
        documentDialogPrivateButton.title = isPrivate
            ? 'Privat-Markierung entfernen'
            : 'Nur für mich und Admins sichtbar machen';
    };

    const loadOwnTrashEntries = async () => {
        if (!trashListUrl) {
            return;
        }

        const response = await fetch(`${trashListUrl}?limit=100`, {
            method: 'GET',
            headers: {
                requesttoken: getRequestToken(),
            },
        });

        if (!response.ok) {
            throw new Error(`Loading trash entries failed with status ${response.status}`);
        }

        const payload = await response.json();
        activeTrashEntries = Array.isArray(payload?.entries) ? payload.entries : [];
        renderTrashDialogEntries();
    };

    const openTrashDialog = async () => {
        if (!trashDialog || !trashDialogList) {
            return;
        }

        if (trashDialogMessage) {
            trashDialogMessage.hidden = true;
            trashDialogMessage.textContent = '';
        }
        activeTrashEntries = [];
        renderTrashDialogEntries();

        trashDialog.hidden = false;
        trashDialog.style.display = 'flex';

        try {
            await loadOwnTrashEntries();
        } catch (error) {
            console.error(error);
            if (trashDialogMessage) {
                trashDialogMessage.hidden = false;
                trashDialogMessage.textContent = `Papierkorb konnte nicht geladen werden: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`;
            }
        }
    };

    const restoreOwnTrashEntry = async (entryId) => {
        const resolvedEntryId = String(entryId || '').trim();
        if (resolvedEntryId === '' || !trashRestoreUrl) {
            return;
        }

        const response = await fetch(trashRestoreUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                requesttoken: getRequestToken(),
            },
            body: new URLSearchParams({
                trashEntryId: resolvedEntryId,
            }).toString(),
        });

        if (!response.ok) {
            throw new Error(`Restoring trash entry failed with status ${response.status}`);
        }

        const payload = await response.json();
        if (!payload?.restored) {
            throw new Error(payload?.message || 'Wiederherstellung wurde abgelehnt.');
        }

        if (trashDialogMessage) {
            trashDialogMessage.hidden = false;
            trashDialogMessage.textContent = payload?.message || 'Kontakt wurde wiederhergestellt.';
        }

        await loadOwnTrashEntries();
        await refreshContactList();
    };

    const updateDocumentDialogConfirmState = () => {
        if (!documentDialogConfirmButton || !activeDocumentDialogState) {
            return;
        }

        const hasSelectedContact = (activeDocumentDialogState.selectedContactUid || '').trim() !== '';
        const originalContactUid = activeDocumentDialogState.originalContactUid || '';
        const hasContactChange = hasSelectedContact
            && activeDocumentDialogState.selectedContactUid !== originalContactUid;
        const selectedSecondaryContactUid = (activeDocumentDialogState.selectedSecondaryContactUid || '').trim();
        const originalSecondaryContactUid = activeDocumentDialogState.originalSecondaryContactUid || '';
        const hasPrimaryAssignment = (activeDocumentDialogState.selectedContactUid || originalContactUid || '').trim() !== '';
        const hasSecondaryContactChange = hasPrimaryAssignment && selectedSecondaryContactUid !== originalSecondaryContactUid;
        const currentSubject = documentDialogSubject ? documentDialogSubject.value : '';
        const originalSubject = activeDocumentDialogState.originalSubject || '';
        const hasSubjectChange = currentSubject.trim() !== originalSubject.trim();
        const currentNote = documentDialogNote ? documentDialogNote.value : '';
        const originalNote = activeDocumentDialogState.originalNote || '';
        const hasNoteChange = currentNote.trim() !== originalNote.trim();
        const currentDate = documentDialogDate ? documentDialogDate.value : '';
        const originalDate = activeDocumentDialogState.originalDocumentDate || '';
        const hasDateChange = currentDate.trim() !== originalDate.trim();

        documentDialogConfirmButton.disabled = !(hasContactChange || hasSecondaryContactChange || hasSubjectChange || hasNoteChange || hasDateChange);
    };

    const renderDocumentDialogResults = (target = 'primary') => {
        const resultsElement = target === 'secondary' ? documentDialogSecondaryResults : documentDialogResults;
        const searchElement = target === 'secondary' ? documentDialogSecondarySearch : documentDialogSearch;
        if (!resultsElement || !searchElement) {
            return;
        }

        resultsElement.replaceChildren();

        const query = searchElement.value.trim();
        const options = getDocumentContactOptionsForQuery(query);

        if (options.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'team4all-document-dialog__selection';
            const normalizedQuery = query.toLowerCase();
            const shouldReload = query.length >= 2 && !contactOptionSearches.has(normalizedQuery);
            empty.textContent = shouldReload ? 'Kontakte werden geladen...' : 'Keine passende Karten-UID gefunden';
            resultsElement.appendChild(empty);
            resultsElement.hidden = false;
            if (shouldReload) {
                requestContactOptionsReload(query, () => {
                    if (!activeDocumentDialogState || searchElement.value.trim() !== query) {
                        return;
                    }

                    renderDocumentDialogResults(target);
                });
            }
            return;
        }

        options.forEach((option) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'team4all-document-dialog__result';
            if (option.isMember) {
                button.classList.add('team4all-document-dialog__result--member');
            }
            button.dataset.team4allDocumentUid = option.uid;
            button.dataset.team4allDocumentLabel = option.label;
            button.dataset.team4allDocumentTarget = target;

            const name = document.createElement('span');
            name.className = 'team4all-document-dialog__result-label';
            name.textContent = option.label;
            button.appendChild(name);

            resultsElement.appendChild(button);
        });

        resultsElement.hidden = false;
    };

    const selectDocumentDialogOption = (uid, label, target = 'primary') => {
        if (!activeDocumentDialogState) {
            return;
        }

        if (target === 'secondary') {
            activeDocumentDialogState.selectedSecondaryContactUid = uid;
            activeDocumentDialogState.selectedSecondaryContactLabel = label;

            if (documentDialogSecondarySelection) {
                documentDialogSecondarySelection.textContent = label || 'Keine sekundäre Karten-UID ausgewählt';
            }

            if (documentDialogSecondarySearch) {
                documentDialogSecondarySearch.value = label;
            }

            if (documentDialogSecondaryResults) {
                documentDialogSecondaryResults.hidden = true;
            }
        } else {
            activeDocumentDialogState.selectedContactUid = uid;
            activeDocumentDialogState.selectedContactLabel = label;

            if (documentDialogSelection) {
                documentDialogSelection.textContent = label;
            }

            if (documentDialogSearch) {
                documentDialogSearch.value = label;
            }

            if (documentDialogResults) {
                documentDialogResults.hidden = true;
            }
        }

        if (documentDialogConfirmButton) {
            updateDocumentDialogConfirmState();
        }
    };

    const updateMailDialogConfirmState = () => {
        if (!mailDialogConfirmButton || !activeMailDialogState) {
            return;
        }

        if (mailDialogSavePending) {
            mailDialogConfirmButton.disabled = true;
            return;
        }

        const mailEntry = activeMailDialogState.mailEntry || {};
        const isImap = activeMailDialogState.listKind === 'imap';
        const selectedContactUid = (activeMailDialogState.selectedContactUid || '').trim();
        const selectedSecondaryContactUid = (activeMailDialogState.selectedSecondaryContactUid || '').trim();
        const originalContactUid = activeMailDialogState.originalContactUid || '';
        const originalSecondaryContactUid = activeMailDialogState.originalSecondaryContactUid || '';
        const originalPrivate = Boolean(mailEntry?.private);
        const nextPrivate = Boolean(activeMailDialogState.selectedPrivate);
        const originalSubject = activeMailDialogState.originalSubject || '';
        const nextSubject = mailDialogSubject ? mailDialogSubject.value.trim() : '';
        const originalNote = activeMailDialogState.originalNote || '';
        const nextNote = mailDialogNote ? mailDialogNote.value.trim() : '';
        const hasChanges = (selectedContactUid !== '' && selectedContactUid !== originalContactUid)
            || selectedSecondaryContactUid !== originalSecondaryContactUid
            || nextPrivate !== originalPrivate
            || nextSubject !== originalSubject
            || nextNote !== originalNote;
        const hasAssignedContact = selectedContactUid !== '' || originalContactUid !== '';

        mailDialogConfirmButton.disabled = isImap
            ? selectedContactUid === ''
            : !(hasAssignedContact || hasChanges);
    };

    const updateMailDialogPrivateButton = () => {
        if (!mailDialogPrivate || !activeMailDialogState) {
            return;
        }

        const isPrivate = Boolean(activeMailDialogState.selectedPrivate);
        mailDialogPrivate.setAttribute('aria-pressed', isPrivate ? 'true' : 'false');
        mailDialogPrivate.textContent = isPrivate ? 'Privat entfernen' : 'Privat markieren';
        mailDialogPrivate.title = isPrivate
            ? 'Privat-Markierung entfernen'
            : 'Nur für mich und Admins sichtbar machen';
    };

    const renderMailDialogResults = (target = 'primary') => {
        const resultsElement = target === 'secondary' ? mailDialogSecondaryResults : mailDialogResults;
        const searchElement = target === 'secondary' ? mailDialogSecondarySearch : mailDialogSearch;
        if (!resultsElement || !searchElement) {
            return;
        }

        resultsElement.replaceChildren();

        const query = searchElement.value.trim();
        const options = getDocumentContactOptionsForQuery(query);

        if (options.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'team4all-document-dialog__selection';
            const normalizedQuery = query.toLowerCase();
            const shouldReload = query.length >= 2 && !contactOptionSearches.has(normalizedQuery);
            empty.textContent = shouldReload ? 'Kontakte werden geladen...' : 'Keine passende Karten-UID gefunden';
            resultsElement.appendChild(empty);
            resultsElement.hidden = false;
            if (shouldReload) {
                requestContactOptionsReload(query, () => {
                    if (!activeMailDialogState || searchElement.value.trim() !== query) {
                        return;
                    }

                    renderMailDialogResults(target);
                });
            }
            return;
        }

        options.forEach((option) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'team4all-document-dialog__result';
            if (option.isMember) {
                button.classList.add('team4all-document-dialog__result--member');
            }
            button.dataset.team4allMailUid = option.uid;
            button.dataset.team4allMailLabel = option.label;
            button.dataset.team4allMailTarget = target;

            const name = document.createElement('span');
            name.className = 'team4all-document-dialog__result-label';
            name.textContent = option.label;
            button.appendChild(name);

            resultsElement.appendChild(button);
        });

        resultsElement.hidden = false;
    };

    const selectMailDialogOption = (uid, label, target = 'primary') => {
        if (!activeMailDialogState) {
            return;
        }

        if (target === 'secondary') {
            activeMailDialogState.selectedSecondaryContactUid = uid;
            activeMailDialogState.selectedSecondaryContactLabel = label;
            if (mailDialogSecondarySelection) {
                mailDialogSecondarySelection.textContent = label || 'Keine sekundäre Karten-UID ausgewählt';
            }
            if (mailDialogSecondarySearch) {
                mailDialogSecondarySearch.value = label;
            }
            if (mailDialogSecondaryResults) {
                mailDialogSecondaryResults.hidden = true;
            }
        } else {
            activeMailDialogState.selectedContactUid = uid;
            activeMailDialogState.selectedContactLabel = label;
            if (mailDialogSelection) {
                mailDialogSelection.textContent = label || 'Keine Karten-UID ausgewählt';
            }
            if (mailDialogSearch) {
                mailDialogSearch.value = label;
            }
            if (mailDialogResults) {
                mailDialogResults.hidden = true;
            }
        }

        updateMailDialogConfirmState();
    };

    const syncDocumentImportSource = () => {
        const source = (documentImportSource?.value || 'local').trim();
        if (documentImportLocalSection) {
            documentImportLocalSection.hidden = source !== 'local';
        }
        if (documentImportNextcloudSection) {
            documentImportNextcloudSection.hidden = source !== 'nextcloud';
        }
        updateDocumentImportConfirmState();
    };

    const setActiveDocumentImportFile = (file) => {
        activeDocumentImportFile = file instanceof File ? file : null;
        if (documentImportLocalLabel) {
            documentImportLocalLabel.textContent = activeDocumentImportFile
                ? activeDocumentImportFile.name
                : 'Datei auswählen oder hier ablegen';
        }
        updateDocumentImportConfirmState();
    };

    const syncDocumentImportMailSection = () => {
        const enabled = !!documentImportSendMail?.checked;
        if (documentImportMailSection) {
            documentImportMailSection.hidden = !enabled;
        }
        if (documentImportConfirmButton) {
            documentImportConfirmButton.textContent = enabled ? 'Einfügen und senden' : 'Einfügen';
        }
        updateDocumentImportConfirmState();
    };

    const fillDocumentImportMailDefaults = (option = null) => {
        const resolvedOption = option || (activeDocumentImportState?.selectedContactUid ? findDocumentContactOption(activeDocumentImportState.selectedContactUid) : null);
        const email = resolvedOption?.email || firstEmailFromText(resolvedOption?.emails || '');
        if (documentImportMailRecipient && email !== '' && documentImportMailRecipient.value.trim() === '') {
            documentImportMailRecipient.value = email;
        }
        if (documentImportMailSubject && documentImportMailSubject.value.trim() === '') {
            const topic = (documentImportTopic?.value || '').trim();
            documentImportMailSubject.value = topic !== '' ? topic : 'Anschreiben';
        }
        if (documentImportMailBody && documentImportMailBody.value.trim() === '') {
            documentImportMailBody.value = 'im Anhang erhalten Sie ein Anschreiben für Ihre Unterlagen und gegebenenfalls zur weiteren Veranlassung.\n\nViele Grüße';
        }
    };

    const updateDocumentImportConfirmState = () => {
        if (!documentImportConfirmButton) {
            return;
        }

        const source = (documentImportSource?.value || 'local').trim();
        const hasLocalFile = activeDocumentImportFile instanceof File
            || !!(documentImportLocalFile?.files && documentImportLocalFile.files.length > 0);
        const hasNextcloudPath = (documentImportNextcloudPath?.value || '').trim() !== '';
        const hasDocument = source === 'nextcloud' ? hasNextcloudPath : hasLocalFile;
        const hasDocumentDate = (documentImportDate?.value || '').trim() !== '';
        const wantsMail = !!documentImportSendMail?.checked;
        const hasManualMailRecipient = (documentImportMailRecipient?.value || '').trim() !== '';
        const mayUsePdfMetadata = wantsMail && hasDocument;
        documentImportConfirmButton.disabled = !hasDocument || !hasDocumentDate || (wantsMail && !hasManualMailRecipient && !mayUsePdfMetadata);
    };

    const renderDocumentImportResults = () => {
        if (!documentImportResults || !documentImportSearch) {
            return;
        }

        documentImportResults.replaceChildren();

        const query = documentImportSearch.value.trim();
        const options = getDocumentContactOptionsForQuery(query);

        if (options.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'team4all-document-dialog__selection';
            const normalizedQuery = query.toLowerCase();
            const shouldReload = query.length >= 2 && !contactOptionSearches.has(normalizedQuery);
            empty.textContent = shouldReload ? 'Kontakte werden geladen...' : 'Keine passende Karten-UID gefunden';
            documentImportResults.appendChild(empty);
            documentImportResults.hidden = false;
            if (shouldReload) {
                requestContactOptionsReload(query, () => {
                    if (!activeDocumentImportState || documentImportSearch.value.trim() !== query) {
                        return;
                    }

                    renderDocumentImportResults();
                });
            }
            return;
        }

        options.forEach((option) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'team4all-document-dialog__result';
            if (option.isMember) {
                button.classList.add('team4all-document-dialog__result--member');
            }
            button.dataset.team4allDocumentImportUid = option.uid;
            button.dataset.team4allDocumentImportLabel = option.label;

            const name = document.createElement('span');
            name.className = 'team4all-document-dialog__result-label';
            name.textContent = option.label;
            button.appendChild(name);

            documentImportResults.appendChild(button);
        });

        documentImportResults.hidden = false;
    };

    const selectDocumentImportOption = (uid, label) => {
        if (!activeDocumentImportState) {
            return;
        }

        activeDocumentImportState.selectedContactUid = uid;
        activeDocumentImportState.selectedContactLabel = label;
        const option = findDocumentContactOption(uid);

        if (documentImportSelection) {
            documentImportSelection.textContent = label || 'Keine Karten-UID ausgewählt';
        }
        if (documentImportSearch) {
            documentImportSearch.value = label || '';
        }
        if (documentImportResults) {
            documentImportResults.hidden = true;
        }
        fillDocumentImportMailDefaults(option);
        updateDocumentImportConfirmState();
    };

    const openDocumentImportDialog = () => {
        if (!documentImportDialog || !documentImportSource) {
            return;
        }

        const activeContactOption = getActiveDocumentContactOption();
        activeDocumentImportState = {
            selectedContactUid: activeContactOption?.uid || '',
            selectedContactLabel: activeContactOption?.label || '',
        };

        if (documentImportMessage) {
            documentImportMessage.hidden = true;
            documentImportMessage.textContent = '';
        }
        documentImportSource.value = 'local';
        if (documentImportDate) {
            documentImportDate.value = formatDocumentDateInput(new Date().toISOString());
        }
        if (documentImportLocalFile) {
            documentImportLocalFile.value = '';
        }
        setActiveDocumentImportFile(null);
        if (documentImportNextcloudPath) {
            documentImportNextcloudPath.value = '';
        }
        if (documentImportUnit) {
            documentImportUnit.value = '';
        }
        if (documentImportTopic) {
            documentImportTopic.value = '';
        }
        if (documentImportSendMail) {
            documentImportSendMail.checked = false;
        }
        if (documentImportMailRecipient) {
            documentImportMailRecipient.value = '';
        }
        if (documentImportMailSubject) {
            documentImportMailSubject.value = '';
        }
        if (documentImportMailBody) {
            documentImportMailBody.value = '';
        }
        if (documentImportMailSection) {
            documentImportMailSection.hidden = true;
        }
        if (documentImportSearch) {
            documentImportSearch.value = activeContactOption?.label || '';
        }
        if (documentImportSelection) {
            documentImportSelection.textContent = activeContactOption?.label || 'Keine Karten-UID ausgewählt';
        }
        if (documentImportResults) {
            documentImportResults.replaceChildren();
            documentImportResults.hidden = true;
        }

        syncDocumentImportSource();
        fillDocumentImportMailDefaults(activeContactOption);
        documentImportDialog.hidden = false;
        documentImportDialog.style.display = 'flex';
        documentImportLocalFile?.focus();
    };

    const openDocumentImportFilePicker = () => {
        if (!documentImportNextcloudPath) {
            return;
        }

        const normalizePickedPath = (selection) => {
            const picked = Array.isArray(selection) ? (selection[0] || null) : selection;
            if (typeof picked === 'string') {
                return picked;
            }
            if (picked && typeof picked === 'object') {
                return (picked.path || picked.filePath || picked.filename || picked.name || '').toString();
            }

            return '';
        };
        const dialogs = window.OC?.dialogs;
        const filepicker = dialogs?.filepicker;
        if (typeof filepicker !== 'function') {
            if (documentImportMessage) {
                documentImportMessage.hidden = false;
                documentImportMessage.textContent = 'Der Nextcloud-Dateiauswahldialog ist nicht verfügbar. Bitte den Pfad manuell eintragen.';
            }
            documentImportNextcloudPath.focus();
            return;
        }

        try {
            filepicker.call(
                dialogs,
                'Nextcloud-Datei auswählen',
                (selection) => {
                    const selectedPath = normalizePickedPath(selection);
                    documentImportNextcloudPath.value = selectedPath;
                    updateDocumentImportConfirmState();
                },
                false,
                undefined,
                true,
                dialogs.FILEPICKER_TYPE_CHOOSE,
                '',
                { allowDirectoryChooser: false }
            );
        } catch (error) {
            console.error(error);
            if (documentImportMessage) {
                documentImportMessage.hidden = false;
                documentImportMessage.textContent = 'Der Nextcloud-Dateiauswahldialog konnte nicht geöffnet werden.';
            }
        }
    };

    const importDocument = async () => {
        if (!activeDocumentImportState || !documentImportUrl) {
            return;
        }

        if (documentImportConfirmButton) {
            documentImportConfirmButton.disabled = true;
        }
        if (documentImportMessage) {
            documentImportMessage.hidden = true;
            documentImportMessage.textContent = '';
        }

        const source = (documentImportSource?.value || 'local').trim();
        const formData = new FormData();
        formData.append('source', source);
        formData.append('documentCreatedAt', documentImportDate?.value || '');
        formData.append('contactUid', (activeDocumentImportState.selectedContactUid || '').trim());
        formData.append('unit', documentImportUnit?.value || '');
        formData.append('subject', documentImportTopic?.value || '');
        formData.append('sendMail', documentImportSendMail?.checked ? '1' : '0');
        formData.append('recipientEmail', documentImportMailRecipient?.value || '');
        formData.append('mailSubject', documentImportMailSubject?.value || '');
        formData.append('mailBody', documentImportMailBody?.value || '');

        if (source === 'nextcloud') {
            formData.append('nextcloudPath', documentImportNextcloudPath?.value || '');
        } else {
            const file = activeDocumentImportFile || (documentImportLocalFile?.files ? documentImportLocalFile.files[0] : null);
            if (!file) {
                throw new Error('Bitte eine lokale Datei auswählen.');
            }
            formData.append('documentFile', file);
        }

        const candidates = buildTemplateRouteCandidates(documentImportUrl, [
            '/apps/team4all/document/import',
        ]);
        if (candidates.length === 0) {
            throw new Error('Document import route is not configured.');
        }

        let payload = null;
        let lastStatus = 0;
        let lastMessage = '';
        const attemptedImports = [];
        for (const url of candidates) {
            attemptedImports.push(url);
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    requesttoken: getRequestToken(),
                },
                body: formData,
            });

            if (response.ok) {
                payload = await response.json();
                break;
            }

            lastStatus = response.status;
            try {
                const errorPayload = await response.json();
                lastMessage = errorPayload?.message || lastMessage;
            } catch (error) {
                // Keep the HTTP status message.
            }
            if (response.status !== 404) {
                throw new Error(lastMessage || `Importing document failed with status ${response.status}`);
            }
        }
        if (!payload) {
            const tried = attemptedImports.length > 0 ? `; URLs: ${attemptedImports.join(', ')}` : '';
            throw new Error(lastMessage || `Importing document failed with status ${lastStatus || 404}${tried}`);
        }

        if (!payload?.created) {
            throw new Error(payload?.message || 'Dokument konnte nicht eingefügt werden.');
        }

        const importedDocuments = Array.isArray(payload?.documents)
            ? payload.documents.filter((documentEntry) => documentEntry && typeof documentEntry === 'object')
            : (payload?.document && typeof payload.document === 'object' ? [payload.document] : []);
        if (importedDocuments.length > 0) {
            const activeUid = (detailEditors.single?.container?.dataset?.contactUid || '').trim();
            const visibleDocuments = importedDocuments.filter((importedDocument) => {
                if ((importedDocument?.contactUid || '') === '__unassigned__') {
                    upsertUnassignedDocument(importedDocument);
                }

                const belongsToVisibleContact = (importedDocument?.contactUid || '').trim() === activeUid;
                const belongsToUnassignedList = currentDocumentListKind === 'unassigned' && (importedDocument?.contactUid || '') === '__unassigned__';
                return belongsToVisibleContact || belongsToUnassignedList;
            });

            if (visibleDocuments.length > 0) {
                const visibleKeys = new Set(visibleDocuments.map((documentEntry) => getDocumentKey(documentEntry)));
                currentDocuments = [
                    ...visibleDocuments,
                    ...currentDocuments.filter((documentEntry) => !visibleKeys.has(getDocumentKey(documentEntry))),
                ];
                showDocuments(currentDocuments, {
                    listKind: currentDocumentListKind === 'unassigned' ? 'unassigned' : 'assigned',
                });
            } else {
                showDocuments(importedDocuments, {
                    listKind: importedDocuments.some((importedDocument) => (importedDocument?.contactUid || '') === '__unassigned__') ? 'unassigned' : 'assigned',
                });
            }
        }

        closeDocumentImportDialog();
        if (payload?.message && (payload?.sent === true || payload?.sent === false)) {
            window.alert(payload.message);
        }
        await refreshContactList();
    };

    const updateMergeDialogConfirmState = () => {
        if (!contactMergeConfirmButton || !activeMergeDialogState) {
            return;
        }

        contactMergeConfirmButton.disabled = !activeMergeDialogState.selectedTarget;
    };

    const renderMergeDialogResults = () => {
        if (!contactMergeResults || !contactMergeSearch || !activeMergeDialogState) {
            return;
        }

        contactMergeResults.replaceChildren();

        const query = contactMergeSearch.value.trim().toLowerCase();
        const matchesQuery = (option) => (
            query === ''
            || option.label.toLowerCase().includes(query)
            || option.searchText.toLowerCase().includes(query)
            || option.company.toLowerCase().includes(query)
        );

        const options = activeMergeDialogState.options.filter(matchesQuery);
        if (options.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'team4all-document-dialog__selection';
            empty.textContent = 'Kein passender Zielkontakt gefunden';
            contactMergeResults.appendChild(empty);
            contactMergeResults.hidden = false;
            return;
        }

        options.forEach((option) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'team4all-document-dialog__result';
            if (option.isMember) {
                button.classList.add('team4all-document-dialog__result--member');
            }
            button.dataset.team4allMergeUid = option.uid || '';
            button.dataset.team4allMergeUri = option.uri || '';
            button.dataset.team4allMergeAddressBookId = option.addressBookId || '';
            button.dataset.team4allMergeLabel = option.label || '';

            const name = document.createElement('span');
            name.className = 'team4all-document-dialog__result-label';
            name.textContent = option.label;
            button.appendChild(name);

            contactMergeResults.appendChild(button);
        });

        contactMergeResults.hidden = false;
    };

    const selectMergeDialogOption = (option) => {
        if (!activeMergeDialogState) {
            return;
        }

        activeMergeDialogState.selectedTarget = {
            uid: option.uid || '',
            uri: option.uri || '',
            addressBookId: option.addressBookId || '',
            label: option.label || '',
        };

        if (contactMergeSelection) {
            contactMergeSelection.textContent = option.label || '';
        }
        if (contactMergeSearch) {
            contactMergeSearch.value = option.label || '';
        }
        if (contactMergeResults) {
            contactMergeResults.hidden = true;
        }

        updateMergeDialogConfirmState();
    };

    const openMergeDialog = () => {
        if (!activeGroupMenuState || !contactMergeDialog || !contactMergeSearch || !contactMergeResults) {
            return;
        }

        const sourceUid = (activeGroupMenuState.uid || '').trim();
        if (sourceUid === '') {
            window.alert('Der Quellkontakt besitzt keine Karten-UID und kann nicht zusammengeführt werden.');
            return;
        }

        const options = buildDocumentContactOptions()
            .flat()
            .filter((option) => {
                const optionUid = (option.uid || '').trim();
                const optionUri = (option.uri || '').trim();
                const optionAddressBookId = String(option.addressBookId || '').trim();
                const sourceUri = String(activeGroupMenuState.uri || '').trim();
                const sourceAddressBookId = String(activeGroupMenuState.addressBookId || '').trim();

                if (optionUid === '' || optionUid === sourceUid) {
                    return false;
                }

                return !(optionUri !== '' && sourceUri !== '' && optionUri === sourceUri && optionAddressBookId === sourceAddressBookId);
            });

        if (options.length === 0) {
            window.alert('Es wurde kein anderer Zielkontakt gefunden.');
            return;
        }

        activeMergeDialogState = {
            source: {
                uid: sourceUid,
                uri: String(activeGroupMenuState.uri || ''),
                addressBookId: String(activeGroupMenuState.addressBookId || ''),
                label: String(activeGroupMenuState.title || activeGroupMenuState.company || sourceUid),
            },
            options,
            selectedTarget: null,
        };

        if (contactMergeDialogLabel) {
            contactMergeDialogLabel.textContent = `Quelle: ${activeMergeDialogState.source.label}`;
        }
        if (contactMergeSelection) {
            contactMergeSelection.textContent = 'Kein Zielkontakt ausgewählt';
        }
        if (contactMergeSearch) {
            contactMergeSearch.value = '';
        }
        updateMergeDialogConfirmState();
        renderMergeDialogResults();

        contactMergeDialog.hidden = false;
        contactMergeDialog.style.display = 'flex';
        contactMergeSearch.focus();
    };

    const mergeContact = async () => {
        if (!activeMergeDialogState || !activeMergeDialogState.selectedTarget) {
            return;
        }

        const source = activeMergeDialogState.source;
        const target = activeMergeDialogState.selectedTarget;
        const mergePayload = {
            sourceUid: source.uid || '',
            sourceUri: source.uri || '',
            sourceAddressBookId: source.addressBookId || '',
            targetUid: target.uid || '',
            targetUri: target.uri || '',
            targetAddressBookId: target.addressBookId || '',
        };

        const preferredUrl = contactMergeUrl || contactMoveUrl;
        if (!preferredUrl) {
            return;
        }

        let response = await fetch(preferredUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                requesttoken: getRequestToken(),
            },
            body: new URLSearchParams(mergePayload).toString(),
        });

        if (response.status === 404 && contactMoveUrl && preferredUrl !== contactMoveUrl) {
            response = await fetch(contactMoveUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    requesttoken: getRequestToken(),
                },
                body: new URLSearchParams({
                    mode: 'merge',
                    ...mergePayload,
                }).toString(),
            });
        }

        if (!response.ok) {
            throw new Error(`Merging contacts failed with status ${response.status}`);
        }

        const result = await response.json();
        if (!result?.merged) {
            throw new Error(result?.message || 'Merging contacts was rejected by the backend.');
        }

        closeMergeDialog();
        await refreshContactList();
    };

    const openDocumentDialog = (documentEntry) => {
        if (!documentDialog || !documentDialogSearch || !documentDialogLabel || !documentDialogTitle) {
            return;
        }

        const assignedContactUid = (documentEntry?.contactUid || '').trim();
        const hasAssignedContact = assignedContactUid !== '' && assignedContactUid !== '__unassigned__';
        const assignedContactOption = hasAssignedContact ? findDocumentContactOption(assignedContactUid) : null;
        const assignedContactLabel = assignedContactOption?.label || (hasAssignedContact ? assignedContactUid : '');
        const secondaryContactUid = (documentEntry?.secondaryContactUid || '').trim();
        const hasSecondaryContact = secondaryContactUid !== '' && secondaryContactUid !== '__unassigned__';
        const secondaryContactOption = hasSecondaryContact ? findDocumentContactOption(secondaryContactUid) : null;
        const secondaryContactLabel = secondaryContactOption?.label || (hasSecondaryContact ? secondaryContactUid : '');

        activeDocumentDialogState = {
            documentEntry,
            originalContactUid: hasAssignedContact ? assignedContactUid : '',
            selectedContactUid: hasAssignedContact ? assignedContactUid : '',
            selectedContactLabel: assignedContactLabel,
            originalSecondaryContactUid: hasSecondaryContact ? secondaryContactUid : '',
            selectedSecondaryContactUid: hasSecondaryContact ? secondaryContactUid : '',
            selectedSecondaryContactLabel: secondaryContactLabel,
            originalSubject: (documentEntry?.subjectValue || '').trim(),
            originalNote: (documentEntry?.note || '').trim(),
            originalDocumentDate: formatDocumentDateInput(documentEntry?.documentCreatedAt),
        };

        documentDialogTitle.textContent = 'Dokument verwalten';
        documentDialogLabel.textContent = (documentEntry?.subject || documentEntry?.fileName || 'Dokument').trim() || 'Dokument';
        documentDialogSearch.value = assignedContactLabel;
        if (documentDialogFileName) {
            documentDialogFileName.value = (documentEntry?.fileName || '').trim();
        }
        if (documentDialogSecondarySearch) {
            documentDialogSecondarySearch.value = secondaryContactLabel;
        }
        if (documentDialogSubject) {
            documentDialogSubject.value = activeDocumentDialogState.originalSubject || '';
        }
        if (documentDialogNote) {
            documentDialogNote.value = activeDocumentDialogState.originalNote || '';
        }
        if (documentDialogDate) {
            documentDialogDate.value = activeDocumentDialogState.originalDocumentDate || '';
        }
        if (documentDialogCollectButton) {
            const canCollect = hasAssignedContact && ((documentEntry?.storagePath || '').trim() !== '');
            documentDialogCollectButton.hidden = !canCollect;
            documentDialogCollectButton.disabled = !canCollect;
        }
        if (documentDialogSelection) {
            documentDialogSelection.textContent = assignedContactLabel || 'Keine Karten-UID ausgewählt';
        }
        if (documentDialogSecondarySelection) {
            documentDialogSecondarySelection.textContent = secondaryContactLabel || 'Keine sekundäre Karten-UID ausgewählt';
        }
        updateDocumentDialogConfirmState();
        updateDocumentDialogPrivateButton();

        if (assignedContactLabel !== '' && documentDialogResults) {
            documentDialogResults.hidden = true;
        } else {
            renderDocumentDialogResults();
        }
        if (secondaryContactLabel !== '' && documentDialogSecondaryResults) {
            documentDialogSecondaryResults.hidden = true;
        } else {
            renderDocumentDialogResults('secondary');
        }
        documentDialog.hidden = false;
        documentDialog.style.display = 'flex';
        documentDialogSearch.focus();
    };

    const assignDocument = async () => {
        if (!activeDocumentDialogState || !documentAssignUrl) {
            return;
        }

        const activeDocumentKey = getDocumentKey(activeDocumentDialogState.documentEntry || {});
        const fileName = (activeDocumentDialogState.documentEntry?.fileName || '').trim();
        const sourceStoragePath = (activeDocumentDialogState.documentEntry?.storagePath || '').trim();
        const contactUid = (activeDocumentDialogState.selectedContactUid || '').trim();
        const secondaryContactUid = (activeDocumentDialogState.selectedSecondaryContactUid || '').trim();
        const sourceContactUid = (activeDocumentDialogState.documentEntry?.contactUid || '').trim();
        const subject = documentDialogSubject ? documentDialogSubject.value : '';
        const note = documentDialogNote ? documentDialogNote.value : '';
        const documentCreatedAt = documentDialogDate ? documentDialogDate.value : '';
        const contactChanged = contactUid !== '' && contactUid !== (activeDocumentDialogState.originalContactUid || '');
        const secondaryContactChanged = secondaryContactUid !== (activeDocumentDialogState.originalSecondaryContactUid || '');
        const subjectChanged = subject.trim() !== (activeDocumentDialogState.originalSubject || '').trim();
        const noteChanged = note.trim() !== (activeDocumentDialogState.originalNote || '').trim();
        const dateChanged = documentCreatedAt.trim() !== (activeDocumentDialogState.originalDocumentDate || '').trim();
        if (fileName === '' || (!contactChanged && !secondaryContactChanged && !subjectChanged && !noteChanged && !dateChanged)) {
            return;
        }

        const response = await fetch(documentAssignUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                requesttoken: getRequestToken(),
            },
            body: new URLSearchParams({
                fileName,
                contactUid,
                secondaryContactUid,
                sourceContactUid,
                sourceStoragePath,
                subject,
                note,
                documentCreatedAt,
            }).toString(),
        });

        if (!response.ok) {
            throw new Error(`Assigning document failed with status ${response.status}`);
        }

        const result = await response.json();
        if (!result?.assigned) {
            throw new Error(result?.message || 'Assigning document was rejected by the backend.');
        }

        if (sourceContactUid === '__unassigned__' && contactUid !== '') {
            removeUnassignedDocumentByKey(activeDocumentKey);
            currentDocuments = currentDocuments.filter((documentEntry) => getDocumentKey(documentEntry) !== activeDocumentKey);
            if (currentDocuments.length > 0) {
                showDocuments(currentDocuments, { listKind: 'unassigned' });
            } else {
                showEmptyDocuments(
                    'Keine nicht zugeordneten Dokumente vorhanden',
                    'Ohne ausgewählten Kontakt werden hier alle nicht zugeordneten Dokumente angezeigt.',
                    {
                        listKind: 'unassigned',
                        showUnassignedCount: true,
                    }
                );
            }
        } else {
            currentDocuments = currentDocuments.map((documentEntry) => {
                if (getDocumentKey(documentEntry) !== activeDocumentKey) {
                    return documentEntry;
                }

                const nextSubjectValue = subject.trim();
                const nextDocumentCreatedAt = normalizeDocumentCreatedAtInput(documentCreatedAt, documentEntry?.documentCreatedAt);
                return {
                    ...documentEntry,
                    subjectValue: nextSubjectValue,
                    subject: nextSubjectValue !== '' ? nextSubjectValue : (documentEntry?.fileName || ''),
                    note: note.trim(),
                    documentCreatedAt: nextDocumentCreatedAt,
                    contactUid: contactUid !== '' ? contactUid : (documentEntry?.contactUid || ''),
                    secondaryContactUid,
                };
            });
            if (sourceContactUid === '__unassigned__') {
                unassignedDocuments = unassignedDocuments.map((documentEntry) => {
                    if (getDocumentKey(documentEntry) !== activeDocumentKey) {
                        return documentEntry;
                    }

                    const nextSubjectValue = subject.trim();
                    const nextDocumentCreatedAt = normalizeDocumentCreatedAtInput(documentCreatedAt, documentEntry?.documentCreatedAt);
                    return {
                        ...documentEntry,
                        subjectValue: nextSubjectValue,
                        subject: nextSubjectValue !== '' ? nextSubjectValue : (documentEntry?.fileName || ''),
                        note: note.trim(),
                        documentCreatedAt: nextDocumentCreatedAt,
                        secondaryContactUid,
                    };
                });
            }
            showDocuments(currentDocuments, {
                listKind: sourceContactUid === '__unassigned__' ? 'unassigned' : 'assigned',
            });
        }

        closeDocumentDialog();
        await refreshContactList();
    };

    const updateDocumentEntryPrivateState = (documentKey, contactUid, privateState) => {
        const updateEntry = (documentEntry) => {
            if (
                getDocumentKey(documentEntry) !== documentKey
                || (documentEntry?.contactUid || '') !== contactUid
            ) {
                return documentEntry;
            }

            return {
                ...documentEntry,
                private: privateState,
            };
        };

        currentDocuments = currentDocuments.map(updateEntry);
        unassignedDocuments = unassignedDocuments.map(updateEntry);
    };

    const setDocumentPrivate = async () => {
        if (!activeDocumentDialogState || !documentPrivateUrl) {
            return;
        }

        const documentKey = getDocumentKey(activeDocumentDialogState.documentEntry || {});
        const fileName = (activeDocumentDialogState.documentEntry?.fileName || '').trim();
        const sourceStoragePath = (activeDocumentDialogState.documentEntry?.storagePath || '').trim();
        const sourceContactUid = (activeDocumentDialogState.documentEntry?.contactUid || '').trim();
        const nextPrivateState = !Boolean(activeDocumentDialogState.documentEntry?.private);
        if (fileName === '') {
            return;
        }

        if (documentDialogPrivateButton) {
            documentDialogPrivateButton.disabled = true;
        }

        try {
            const response = await fetch(documentPrivateUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    requesttoken: getRequestToken(),
                },
                body: new URLSearchParams({
                    fileName,
                    sourceContactUid,
                    sourceStoragePath,
                    private: nextPrivateState ? '1' : '0',
                }).toString(),
            });

            const result = await response.json().catch(() => null);
            if (!response.ok) {
                throw new Error(result?.message || `Updating private flag failed with status ${response.status}`);
            }

            if (!result?.updated) {
                throw new Error(result?.message || 'Privat-Markierung wurde abgelehnt.');
            }

            const resolvedPrivateState = Boolean(result.private);
            activeDocumentDialogState.documentEntry = {
                ...activeDocumentDialogState.documentEntry,
                private: resolvedPrivateState,
            };
            updateDocumentEntryPrivateState(documentKey, sourceContactUid, resolvedPrivateState);
            showDocuments(currentDocuments, {
                listKind: currentDocumentListKind === 'unassigned' ? 'unassigned' : 'assigned',
            });
            updateDocumentDialogPrivateButton();

            await refreshContactList();
        } finally {
            if (documentDialogPrivateButton) {
                documentDialogPrivateButton.disabled = false;
            }
        }
    };

    const copyDocument = async () => {
        if (!activeDocumentDialogState || !documentCopyUrl) {
            return;
        }

        const fileName = (activeDocumentDialogState.documentEntry?.fileName || '').trim();
        const sourceStoragePath = (activeDocumentDialogState.documentEntry?.storagePath || '').trim();
        const sourceContactUid = (activeDocumentDialogState.documentEntry?.contactUid || '').trim();
        if (fileName === '') {
            return;
        }

        const response = await fetch(documentCopyUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                requesttoken: getRequestToken(),
            },
            body: new URLSearchParams({
                fileName,
                sourceContactUid,
                sourceStoragePath,
            }).toString(),
        });

        const result = await response.json().catch(() => null);
        if (!response.ok) {
            throw new Error(result?.message || `Kopieren fehlgeschlagen mit Status ${response.status}`);
        }
        if (!result?.created || !result?.document) {
            throw new Error(result?.message || 'Kopie wurde vom Backend abgelehnt.');
        }

        const copiedDocument = result.document;
        const copiedDocumentKey = getDocumentKey(copiedDocument);
        if ((copiedDocument?.contactUid || '') === '__unassigned__') {
            upsertUnassignedDocument(copiedDocument);
        }
        currentDocuments = [
            copiedDocument,
            ...currentDocuments.filter((documentEntry) => getDocumentKey(documentEntry) !== copiedDocumentKey),
        ];
        showDocuments(currentDocuments, {
            listKind: currentDocumentListKind === 'unassigned' ? 'unassigned' : 'assigned',
        });

        await refreshContactList();
        openDocumentDialog(copiedDocument);
    };

    const deleteDocumentPermanently = async () => {
        if (!activeDocumentDialogState || !documentDeleteUrl) {
            return;
        }

        const documentKey = getDocumentKey(activeDocumentDialogState.documentEntry || {});
        const fileName = (activeDocumentDialogState.documentEntry?.fileName || '').trim();
        const storagePath = (activeDocumentDialogState.documentEntry?.storagePath || '').trim();
        if (fileName === '') {
            return;
        }

        const confirmed = window.confirm(
            'Soll diese Datei wirklich vollständig gelöscht werden?\n\n'
            + 'Die Datei wird aus "Dokumente" und allen Datenbankzuordnungen unwiderruflich entfernt.'
        );
        if (!confirmed) {
            return;
        }

        const candidates = buildTemplateRouteCandidates(documentDeleteUrl, [
            '/apps/team4all/document/delete',
        ]);
        if (candidates.length === 0) {
            throw new Error('Document delete route is not configured.');
        }

        const requestBody = new URLSearchParams({ fileName, storagePath }).toString();
        let result = null;
        let lastStatus = 0;

        for (const url of candidates) {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    requesttoken: getRequestToken(),
                },
                body: requestBody,
            });
            if (response.ok) {
                result = await response.json();
                break;
            }

            lastStatus = response.status;
            if (response.status !== 404) {
                throw new Error(`Deleting document failed with status ${response.status}`);
            }
        }

        if (!result) {
            throw new Error(`Deleting document failed with status ${lastStatus || 404}`);
        }

        if (!result?.deleted) {
            throw new Error(result?.message || 'Deleting document was rejected by the backend.');
        }

        removeUnassignedDocumentByKey(documentKey);
        currentDocuments = currentDocuments.filter((documentEntry) => getDocumentKey(documentEntry) !== documentKey);
        const wasUnassignedDocumentList = currentDocumentListKind === 'unassigned';
        if (currentDocuments.length > 0) {
            showDocuments(currentDocuments, {
                listKind: wasUnassignedDocumentList ? 'unassigned' : 'assigned',
            });
        } else {
            showEmptyDocuments(
                wasUnassignedDocumentList ? 'Keine nicht zugeordneten Dokumente vorhanden' : 'Keine Dokumente vorhanden',
                wasUnassignedDocumentList
                    ? 'Ohne ausgewählten Kontakt werden hier alle nicht zugeordneten Dokumente angezeigt.'
                    : 'Zu der aktuellen Auswahl wurden keine Dokumente gefunden.',
                {
                    listKind: wasUnassignedDocumentList ? 'unassigned' : 'assigned',
                    showUnassignedCount: wasUnassignedDocumentList,
                }
            );
        }

        closeDocumentDialog();
        await refreshContactList();
    };

    const positionContextMenuInViewport = (menu, positionX, positionY) => {
        const viewportWidth = Math.max(0, window.innerWidth || document.documentElement.clientWidth || 0);
        const viewportHeight = Math.max(0, window.innerHeight || document.documentElement.clientHeight || 0);
        const margin = 8;
        const menuRect = menu.getBoundingClientRect();
        const opensUpward = positionY > viewportHeight / 2;
        let left = positionX;
        let top = opensUpward ? positionY - menuRect.height : positionY;

        if (left + menuRect.width + margin > viewportWidth) {
            left = positionX - menuRect.width;
        }
        left = Math.max(margin, Math.min(left, viewportWidth - menuRect.width - margin));
        top = Math.max(margin, Math.min(top, viewportHeight - menuRect.height - margin));

        menu.style.left = `${left}px`;
        menu.style.top = `${top}px`;
        menu.style.transformOrigin = opensUpward ? 'bottom left' : 'top left';
    };

    const openGroupMenu = (state, positionX, positionY) => {
        if (!groupMenu) {
            return;
        }

        activeGroupMenuState = state;
        if (groupMenuTeamLeaderButton) {
            const canSetLeader = state.kind === 'member' && state.company !== '';
            const canClearLeader = state.kind === 'leader' && state.leaderManual === true;
            groupMenuTeamLeaderButton.hidden = !canSetLeader && !canClearLeader;
            groupMenuTeamLeaderButton.textContent = canClearLeader
                ? 'Manuelle Leader-Zuordnung aufheben'
                : 'Als Teamleader festlegen';
        }
        groupMenu.hidden = false;
        groupMenu.style.display = 'flex';
        positionContextMenuInViewport(groupMenu, positionX, positionY);
    };

    const openMoveDialog = () => {
        if (!groupMoveDialog || !groupMoveTarget || !activeGroupMenuState) {
            return;
        }

        const currentAddressBookId = String(activeGroupMenuState.addressBookId || '');
        const options = movableAddressBooks.filter((addressBook) => String(addressBook.id || '') !== currentAddressBookId);

        groupMoveTarget.replaceChildren();

        options.forEach((addressBook) => {
            const option = document.createElement('option');
            option.value = String(addressBook.id || '');
            option.textContent = addressBook.label || addressBook.id || '';
            groupMoveTarget.appendChild(option);
        });

        if (groupMoveDialogLabel) {
            groupMoveDialogLabel.textContent = activeGroupMenuState.company || '';
        }
        if (groupMoveDialogTitle) {
            groupMoveDialogTitle.textContent = activeGroupMenuState.kind === 'member'
                ? 'Kontakt verschieben'
                : 'Teamleader verschieben';
        }

        if (options.length === 0) {
            const option = document.createElement('option');
            option.value = '';
            option.textContent = 'Kein anderes Adressbuch verfuegbar';
            groupMoveTarget.appendChild(option);
        }

        if (groupMoveConfirmButton) {
            groupMoveConfirmButton.disabled = options.length === 0;
        }

        groupMoveDialog.hidden = false;
        groupMoveDialog.style.display = 'flex';
    };

    const downloadGroupVCard = () => {
        if (!activeGroupMenuState || !groupVCardUrl) {
            return;
        }

        const url = new URL(groupVCardUrl, window.location.origin);
        url.searchParams.set('company', activeGroupMenuState.company || '');
        window.location.assign(url.toString());
    };

    const downloadContactVCard = () => {
        if (!activeGroupMenuState || !contactVCardUrl) {
            return;
        }

        const url = new URL(contactVCardUrl, window.location.origin);
        url.searchParams.set('uid', activeGroupMenuState.uid || '');
        url.searchParams.set('uri', activeGroupMenuState.uri || '');
        url.searchParams.set('addressBookId', activeGroupMenuState.addressBookId || '');
        window.location.assign(url.toString());
    };

    const updateManualTeamLeader = async () => {
        if (!activeGroupMenuState || !teamLeaderUrl) {
            return;
        }

        const clearAssignment = activeGroupMenuState.kind === 'leader' && activeGroupMenuState.leaderManual === true;
        const label = (activeGroupMenuState.title || activeGroupMenuState.uid || 'Kontakt').trim();
        const company = (activeGroupMenuState.company || '').trim();
        const confirmed = window.confirm(clearAssignment
            ? `Die manuelle Teamleader-Zuordnung für „${company}“ aufheben?`
            : `„${label}“ als Teamleader für „${company}“ festlegen?`);
        if (!confirmed) {
            return;
        }

        await saveDetailEditor(detailEditors.single);
        const response = await fetch(teamLeaderUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                requesttoken: getRequestToken(),
            },
            body: new URLSearchParams({
                company,
                uid: activeGroupMenuState.uid || '',
                uri: activeGroupMenuState.uri || '',
                addressBookId: activeGroupMenuState.addressBookId || '',
                mode: clearAssignment ? 'clear' : 'set',
            }).toString(),
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok || !result?.saved) {
            throw new Error(result?.message || `Teamleader konnte nicht gespeichert werden (HTTP ${response.status}).`);
        }

        activeGroupMenuState = null;
        hideGroupMenu();
        await refreshContactList(true);
    };

    const moveGroup = async () => {
        if (!activeGroupMenuState || !groupMoveTarget || !groupMoveUrl) {
            return;
        }

        const targetAddressBookId = (groupMoveTarget.value || '').trim();
        if (targetAddressBookId === '') {
            closeMoveDialog();
            return;
        }

        await saveDetailEditor(detailEditors.single);

        const body = new URLSearchParams({
            company: activeGroupMenuState.company || '',
            targetAddressBookId,
        });

        const response = await fetch(groupMoveUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                requesttoken: getRequestToken(),
            },
            body: body.toString(),
        });

        if (!response.ok) {
            throw new Error(`Moving group failed with status ${response.status}`);
        }

        const result = await response.json();
        if (!result?.moved) {
            throw new Error('Moving group was rejected by the backend.');
        }

        closeMoveDialog();
        hideGroupMenu();
        await refreshContactList();
    };

    const moveContact = async () => {
        if (!activeGroupMenuState || !groupMoveTarget || !contactMoveUrl) {
            return;
        }

        const targetAddressBookId = (groupMoveTarget.value || '').trim();
        if (targetAddressBookId === '') {
            closeMoveDialog();
            return;
        }

        await saveDetailEditor(detailEditors.single);

        const body = new URLSearchParams({
            company: activeGroupMenuState.company || '',
            uid: activeGroupMenuState.uid || '',
            uri: activeGroupMenuState.uri || '',
            addressBookId: activeGroupMenuState.addressBookId || '',
            targetAddressBookId,
        });

        const response = await fetch(contactMoveUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                requesttoken: getRequestToken(),
            },
            body: body.toString(),
        });

        if (!response.ok) {
            throw new Error(`Moving contact failed with status ${response.status}`);
        }

        const result = await response.json();
        if (!result?.moved) {
            throw new Error('Moving contact was rejected by the backend.');
        }

        closeMoveDialog();
        hideGroupMenu();
        await refreshContactList();
    };

    const deleteContact = async () => {
        if (!activeGroupMenuState || (!contactDeleteUrl && !groupDeleteUrl && !contactMoveUrl)) {
            return;
        }

        const isLeaderDelete = activeGroupMenuState.kind === 'leader';
        const label = (activeGroupMenuState.title || activeGroupMenuState.company || activeGroupMenuState.uid || 'Kontakt').trim();
        const confirmText = isLeaderDelete
            ? `Teamleader und alle Mitglieder wirklich löschen?\n\n${label}`
            : `Kontakt wirklich löschen?\n\n${label}`;
        const confirmed = window.confirm(confirmText);
        if (!confirmed) {
            return;
        }

        await saveDetailEditor(detailEditors.single);

        const payload = {
            company: activeGroupMenuState.company || '',
            uid: activeGroupMenuState.uid || '',
            uri: activeGroupMenuState.uri || '',
            addressBookId: activeGroupMenuState.addressBookId || '',
        };

        const preferredUrl = isLeaderDelete
            ? (groupDeleteUrl || contactMoveUrl)
            : (contactDeleteUrl || contactMoveUrl);
        const initialBody = (() => {
            if (preferredUrl !== contactMoveUrl) {
                return payload;
            }

            return isLeaderDelete
                ? { mode: 'group-delete', ...payload }
                : { mode: 'delete', ...payload };
        })();

        let response = await fetch(preferredUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                requesttoken: getRequestToken(),
            },
            body: new URLSearchParams(initialBody).toString(),
        });

        if (response.status === 404 && contactMoveUrl && preferredUrl !== contactMoveUrl) {
            const fallbackPayload = isLeaderDelete
                ? { mode: 'group-delete', ...payload }
                : { mode: 'delete', ...payload };
            response = await fetch(contactMoveUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    requesttoken: getRequestToken(),
                },
                body: new URLSearchParams(fallbackPayload).toString(),
            });
        }

        if (!response.ok) {
            let message = `Deleting contact failed with status ${response.status}`;
            try {
                const failedPayload = await response.json();
                if (failedPayload?.message) {
                    message = failedPayload.message;
                }
            } catch (error) {
                console.error(error);
            }
            throw new Error(message);
        }

        const result = await response.json();
        if (!result?.deleted) {
            throw new Error(result?.message || 'Deleting contact was rejected by the backend.');
        }

        hideGroupMenu();
        showEmptyDetails();
        showEmptyNotes();
        await refreshContactList();
    };

    const readTriggerDetailData = (trigger, prefix = 'data-team4all-detail') => ({
        title: trigger.getAttribute(`${prefix}-title`) || '',
        company: trigger.getAttribute(`${prefix}-company`) || '',
        contactUid: trigger.getAttribute(`${prefix}-uid`) || '',
        uri: trigger.getAttribute(`${prefix}-uri`) || '',
        addressBookId: trigger.getAttribute(`${prefix}-address-book-id`) || '',
        prefix: decodeDataValue(trigger.getAttribute(`${prefix}-prefix`) || ''),
        firstName: decodeDataValue(trigger.getAttribute(`${prefix}-first-name`) || ''),
        lastName: decodeDataValue(trigger.getAttribute(`${prefix}-last-name`) || ''),
        addressType: trigger.getAttribute(`${prefix}-address-type`) || 'work',
        streetAddress: decodeDataValue(trigger.getAttribute(`${prefix}-street-address`) || ''),
        postalCode: decodeDataValue(trigger.getAttribute(`${prefix}-postal-code`) || ''),
        locality: decodeDataValue(trigger.getAttribute(`${prefix}-locality`) || ''),
        addresses: (() => {
            const encoded = trigger.getAttribute(`${prefix}-addresses`) || '';

            if (encoded === '') {
                return [];
            }

            try {
                const parsed = JSON.parse(decodeDataValue(encoded));
                return Array.isArray(parsed) ? parsed : [];
            } catch (error) {
                return [];
            }
        })(),
        telephones: decodeDataValue(trigger.getAttribute(`${prefix}-telephones`) || ''),
        telephoneEntries: (() => {
            const encoded = trigger.getAttribute(`${prefix}-telephone-entries`) || '';

            if (encoded === '') {
                return [];
            }

            try {
                const parsed = JSON.parse(decodeDataValue(encoded));
                return Array.isArray(parsed) ? parsed : [];
            } catch (error) {
                return [];
            }
        })(),
        emails: decodeDataValue(trigger.getAttribute(`${prefix}-emails`) || ''),
        contactGroups: (() => {
            const encoded = trigger.getAttribute(`${prefix}-contact-groups`) || '';

            if (encoded === '') {
                return [];
            }

            try {
                const parsed = JSON.parse(decodeDataValue(encoded));
                return Array.isArray(parsed) ? parsed : [];
            } catch (error) {
                return [];
            }
        })(),
    });

    const showEmptyNotes = () => {
        [notesSingleContent, notesLeaderContent, notesMemberContent].forEach(clearNoteEditorState);
        setVisible(notesEmpty, true);
        setVisible(notesSingle, false);
        setVisible(notesSplit, false);
    };

    const showEmptyDocuments = (
        title = 'Keine Dokumente ausgewählt',
        copy = 'Bitte links einen Kontakt oder Gruppenleader anklicken.',
        options = {}
    ) => {
        if (typeof options.listKind === 'string') {
            currentDocumentListKind = options.listKind;
        }

        setVisible(documentsEmpty, true);
        setVisible(documentsList, false);
        updateUnassignedDocumentCount(options.showUnassignedCount === true);
        setContent(documentsEmptyTitle, title, title);
        setContent(documentsEmptyCopy, copy, copy);

        if (documentsList) {
            documentsList.replaceChildren();
        }
    };

    const assignNoteEditorState = (element, uid, uri, addressBookId, value) => {
        if (!element) {
            return;
        }

        element.dataset.noteUid = uid || '';
        element.dataset.noteUri = uri || '';
        element.dataset.noteAddressBookId = addressBookId || '';
        element.dataset.originalValue = value || '';
        element.dataset.saving = 'false';
        element.dispatchEvent(new CustomEvent('team4all:note-context', { bubbles: true }));
    };

    const clearNoteEditorState = (element) => {
        if (!element) {
            return;
        }

        element.dataset.noteUid = '';
        element.dataset.noteUri = '';
        element.dataset.noteAddressBookId = '';
        element.dataset.originalValue = '';
        element.dataset.saving = 'false';
        element.value = '';
        element.dispatchEvent(new CustomEvent('team4all:note-context', { bubbles: true }));
    };

    const saveEditorNote = async (element) => {
        if (!element) {
            return;
        }

        const uid = element.dataset.noteUid || '';
        const uri = element.dataset.noteUri || '';
        const addressBookId = element.dataset.noteAddressBookId || '';
        const originalValue = element.dataset.originalValue || '';
        const currentValue = element.value || '';

        if ((uid === '' && uri === '') || currentValue === originalValue || element.dataset.saving === 'true') {
            return;
        }

        const confirmed = window.confirm('Änderungen an der Notiz speichern?');
        if (!confirmed) {
            element.value = originalValue;
            return;
        }

        element.dataset.saving = 'true';
        const noteSnapshot = element.team4allNote?.snapshot();
        const sameNote = () => element.dataset.noteUid === uid && element.dataset.noteAddressBookId === addressBookId;

        try {
            // Save bounded image anchors before the plain vCard text. If text saving fails,
            // anchors can still be resolved against the unchanged note using their context.
            await noteSnapshot?.persist();
            const body = new URLSearchParams({
                uid,
                uri,
                addressBookId,
                note: currentValue,
            });

            const response = await fetch(noteSaveUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    requesttoken: getRequestToken(),
                },
                body: body.toString(),
            });

            if (!response.ok) {
                throw new Error(`Saving note failed with status ${response.status}`);
            }

            if (sameNote()) element.dataset.originalValue = currentValue;
        } catch (error) {
            console.error(error);
            if (sameNote()) element.value = originalValue;
            window.alert('Die Notiz konnte nicht gespeichert werden. Bitte erneut versuchen.');
        } finally {
            if (sameNote()) element.dataset.saving = 'false';
        }
    };

    const registerNoteEditor = (element) => {
        if (!element) {
            return;
        }

        element.addEventListener('blur', () => {
            void saveEditorNote(element);
        });

        element.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') {
                return;
            }

            event.preventDefault();
            element.value = element.dataset.originalValue || '';
            element.blur();
        });
    };

    const assignDetailEditorState = (editor, data) => {
        if (!editor?.container) {
            return;
        }

        editor.container.dataset.contactUri = data.uri || '';
        editor.container.dataset.contactUid = data.contactUid || '';
        editor.container.dataset.contactAddressBookId = data.addressBookId || '';
        editor.container.dataset.originalValue = JSON.stringify({
            anrede: data.anrede || '',
            briefanrede: data.briefanrede || '',
            prefix: data.prefix || '',
            firstName: data.firstName || '',
            lastName: data.lastName || '',
            addressType: data.addressType || 'work',
            streetAddress: data.streetAddress || '',
            postalCode: data.postalCode || '',
            locality: data.locality || '',
            addresses: data.addresses || [],
            telephones: data.telephones || '',
            telephoneEntries: data.telephoneEntries || [],
            emails: data.emails || '',
            contactGroups: data.contactGroups || [],
        });
        editor.container.dataset.saving = 'false';
        editor.container.dataset.dirty = 'false';
        if (editor === detailEditors.single && contactCollectButton) {
            contactCollectButton.disabled = (data.contactUid || '').trim() === '' && (data.uri || '').trim() === '';
        }

        rememberDocumentContactOption({
            uid: data.contactUid || '',
            uri: data.uri || '',
            addressBookId: data.addressBookId || '',
            title: data.title || '',
            company: data.company || '',
            emails: data.emails || '',
            searchText: [
                data.title || '',
                data.company || '',
                data.firstName || '',
                data.lastName || '',
                data.emails || '',
                data.contactUid || '',
            ].join(' '),
            isMember: false,
        });
        updateMailComposeButtonState();
    };

    const clearDetailEditorState = (editor) => {
        if (!editor?.container) {
            return;
        }

        editor.container.dataset.contactUri = '';
        editor.container.dataset.contactUid = '';
        editor.container.dataset.contactAddressBookId = '';
        editor.container.dataset.originalValue = '';
        editor.container.dataset.saving = 'false';
        editor.container.dataset.dirty = 'false';
        if (editor === detailEditors.single && contactCollectButton) {
            contactCollectButton.disabled = true;
        }
        ['anrede', 'briefanrede', 'prefix', 'firstName', 'lastName', 'streetAddress', 'postalCode', 'locality'].forEach((fieldName) => {
            const field = editor.fields[fieldName];
            if (field && 'value' in field) {
                field.value = '';
            }
        });
        renderTelephoneEntries(editor.fields.telephones, []);
        renderMailLinks(editor.fields.emails, []);
        renderContactGroups(editor.fields.contactGroups, []);
        renderAddresses(editor.fields.addresses, [], 'work');
        setContent(editor.addressOrigin, '', '');
        updateMailComposeButtonState();
    };

    const buildMailHref = (email) => `${window.OC?.webroot || ''}/apps/mail/compose?to=${encodeURIComponent(email)}`;

    const renderTelephoneEntries = (element, entries) => {
        if (!element) {
            return;
        }

        element.replaceChildren();

        if (!entries.length) {
            const empty = document.createElement('span');
            empty.className = 'team4all-details__link-empty';
            empty.textContent = 'Keine Telefonnummer vorhanden.';
            element.appendChild(empty);
            return;
        }

        entries.forEach((entry) => {
            const row = document.createElement('div');
            row.className = 'team4all-details__telephone-entry';

            const label = document.createElement('span');
            label.className = 'team4all-details__telephone-label';
            label.textContent = entry.label || 'Telefon';

            const link = document.createElement('a');
            link.className = 'team4all-details__link';
            link.textContent = entry.value || '';
            link.href = `tel:${entry.value || ''}`;

            row.append(label, link);
            element.appendChild(row);
        });
    };

    const renderMailLinks = (element, values) => {
        if (!element) {
            return;
        }

        element.replaceChildren();

        if (!values.length) {
            const empty = document.createElement('span');
            empty.className = 'team4all-details__link-empty';
            empty.textContent = 'Keine E-Mail-Adresse vorhanden.';
            element.appendChild(empty);
            return;
        }

        values.forEach((value) => {
            const link = document.createElement('a');
            link.className = 'team4all-details__link';
            link.textContent = value;
            link.href = buildMailHref(value);
            link.dataset.mailto = `mailto:${value}`;
            element.appendChild(link);
        });
    };

    const renderContactGroups = (element, values) => {
        if (!element) {
            return;
        }

        element.replaceChildren();

        if (!values.length) {
            const empty = document.createElement('span');
            empty.className = 'team4all-details__link-empty';
            empty.textContent = 'Keine weitere Kontaktgruppe vorhanden.';
            element.appendChild(empty);
            return;
        }

        values.forEach((value) => {
            const item = document.createElement('span');
            item.className = 'team4all-details__group';
            item.textContent = value;
            element.appendChild(item);
        });
    };

    const formatAddressOrigin = (addressType) => {
        const normalized = (addressType || '').trim().toLowerCase();
        const label = normalized === 'home'
            ? 'Privat'
            : normalized === 'other'
                ? 'Andere'
                : 'Arbeit';

        return `Anschrift (${label})`;
    };

    const renderAddresses = (element, addresses, currentType) => {
        if (!element) {
            return;
        }

        element.replaceChildren();

        const visibleAddresses = Array.isArray(addresses) ? addresses.filter((address) => {
            return (address.streetAddress || '').trim() !== ''
                || (address.postalCode || '').trim() !== ''
                || (address.locality || '').trim() !== '';
        }) : [];

        if (visibleAddresses.length <= 1) {
            element.hidden = true;
            return;
        }

        element.hidden = false;

        visibleAddresses.forEach((address) => {
            const row = document.createElement('div');
            row.className = 'team4all-details__address-entry';

            if ((address.type || 'work') === (currentType || 'work')) {
                row.classList.add('team4all-details__address-entry--current');
            }

            const label = document.createElement('span');
            label.className = 'team4all-details__address-label';
            label.textContent = address.label || 'Anschrift';

            const value = document.createElement('span');
            value.className = 'team4all-details__address-value';
            value.textContent = [address.streetAddress || '', address.postalCode || '', address.locality || '']
                .filter((part) => part.trim() !== '')
                .join(', ');

            row.append(label, value);
            element.appendChild(row);
        });
    };

    const fetchContactByIdentity = async ({ uid = '', uri = '', addressBookId = '' }) => {
        if (!uid && !uri) {
            return null;
        }

        const query = new URLSearchParams();
        if (uid) {
            query.set('uid', uid);
        }
        if (uri) {
            query.set('uri', uri);
        }
        if (addressBookId) {
            query.set('addressBookId', addressBookId);
        }

        const response = await fetch(`${contactFetchUrl}?${query.toString()}`, {
            method: 'GET',
            headers: {
                requesttoken: getRequestToken(),
            },
        });

        if (!response.ok) {
            throw new Error(`Fetching contact failed with status ${response.status}`);
        }

        const payload = await response.json();
        if (!payload?.found || !payload.contact) {
            return null;
        }

        return {
            title: payload.contact.name || '',
            company: payload.contact.companyDisplay || payload.contact.company || '',
            contactUid: payload.contact.uid || uid || '',
            uri: payload.contact.uri || '',
            addressBookId: String(payload.contact.addressBookId || addressBookId || ''),
            prefix: payload.contact.prefix || '',
            firstName: payload.contact.firstName || '',
            lastName: payload.contact.lastName || '',
            addressType: payload.contact.addressType || 'work',
            streetAddress: payload.contact.streetAddress || '',
            postalCode: payload.contact.postalCode || '',
            locality: payload.contact.locality || '',
            addresses: Array.isArray(payload.contact.addresses) ? payload.contact.addresses : [],
            telephones: payload.contact.telephones || '',
            telephoneEntries: Array.isArray(payload.contact.telephoneEntries) ? payload.contact.telephoneEntries : [],
            emails: payload.contact.emails || '',
            contactGroups: Array.isArray(payload.contact.contactGroups) ? payload.contact.contactGroups : [],
            note: payload.contact.note || '',
        };
    };

    const fetchContactMeta = async (contactUid) => {
        if (!contactUid) {
            return {
                anrede: '',
                briefanrede: '',
            };
        }

        const response = await fetch(`${contactMetaUrl}?contactUid=${encodeURIComponent(contactUid)}`, {
            method: 'GET',
            headers: {
                requesttoken: getRequestToken(),
            },
        });

        if (!response.ok) {
            throw new Error(`Fetching contact meta failed with status ${response.status}`);
        }

        const payload = await response.json();

        return {
            anrede: payload?.meta?.anrede || '',
            briefanrede: payload?.meta?.briefanrede || '',
        };
    };

    const buildDetailTitle = (title, company) => {
        const trimmedTitle = (title || '').trim();
        const trimmedCompany = (company || '').trim();

        if (trimmedTitle === '') {
            return {
                title: '',
                company: trimmedCompany,
            };
        }

        if (trimmedCompany === '') {
            return {
                title: trimmedTitle,
                company: '',
            };
        }

        return {
            title: trimmedTitle,
            company: ` (${trimmedCompany})`,
        };
    };

    const populateDetailEditor = (editor, title, data) => {
        if (!editor) {
            return;
        }

        const detailTitle = buildDetailTitle(title, data.company);
        setContent(editor.title, detailTitle.title, 'Kontaktdaten');
        setContent(editor.company, detailTitle.company, '');
        editor.fields.anrede.value = data.anrede || '';
        editor.fields.briefanrede.value = data.briefanrede || '';
        editor.fields.prefix.value = data.prefix || '';
        editor.fields.firstName.value = data.firstName || '';
        editor.fields.lastName.value = data.lastName || '';
        editor.fields.streetAddress.value = data.streetAddress || '';
        editor.fields.postalCode.value = data.postalCode || '';
        editor.fields.locality.value = data.locality || '';
        renderAddresses(editor.fields.addresses, data.addresses || [], data.addressType);
        renderTelephoneEntries(editor.fields.telephones, data.telephoneEntries || []);
        renderMailLinks(editor.fields.emails, splitMultilineValue(data.emails || ''));
        renderContactGroups(editor.fields.contactGroups, data.contactGroups || []);
        setContent(editor.addressOrigin, formatAddressOrigin(data.addressType), 'Herkunft der Anschrift');
        assignDetailEditorState(editor, data);
        void window.Team4AllRecipients?.contact(editor, data.contactUid || '');
    };

    const readDetailEditorValues = (editor) => ({
        anrede: editor.fields.anrede.value || '',
        briefanrede: editor.fields.briefanrede.value || '',
        prefix: editor.fields.prefix.value || '',
        firstName: editor.fields.firstName.value || '',
        lastName: editor.fields.lastName.value || '',
        streetAddress: editor.fields.streetAddress.value || '',
        postalCode: editor.fields.postalCode.value || '',
        locality: editor.fields.locality.value || '',
        addressType: JSON.parse(editor.container.dataset.originalValue || '{}').addressType || 'work',
        addresses: JSON.parse(editor.container.dataset.originalValue || '{}').addresses || [],
        telephones: JSON.parse(editor.container.dataset.originalValue || '{}').telephones || '',
        telephoneEntries: JSON.parse(editor.container.dataset.originalValue || '{}').telephoneEntries || [],
        emails: JSON.parse(editor.container.dataset.originalValue || '{}').emails || '',
        contactGroups: JSON.parse(editor.container.dataset.originalValue || '{}').contactGroups || [],
    });

    const restoreDetailEditorValues = (editor, values) => {
        editor.fields.anrede.value = values.anrede || '';
        editor.fields.briefanrede.value = values.briefanrede || '';
        editor.fields.prefix.value = values.prefix || '';
        editor.fields.firstName.value = values.firstName || '';
        editor.fields.lastName.value = values.lastName || '';
        editor.fields.streetAddress.value = values.streetAddress || '';
        editor.fields.postalCode.value = values.postalCode || '';
        editor.fields.locality.value = values.locality || '';
        renderAddresses(editor.fields.addresses, values.addresses || [], values.addressType);
        renderTelephoneEntries(editor.fields.telephones, values.telephoneEntries || []);
        renderMailLinks(editor.fields.emails, splitMultilineValue(values.emails || ''));
        renderContactGroups(editor.fields.contactGroups, values.contactGroups || []);
        setContent(editor.addressOrigin, formatAddressOrigin(values.addressType), 'Herkunft der Anschrift');
    };

    const saveDetailEditor = async (editor) => {
        if (!editor?.container) {
            return;
        }

        const uri = editor.container.dataset.contactUri || '';
        const contactUid = editor.container.dataset.contactUid || '';
        const addressBookId = editor.container.dataset.contactAddressBookId || '';
        const originalValue = editor.container.dataset.originalValue || '';
        const currentValue = JSON.stringify(readDetailEditorValues(editor));

        if (
            (contactUid === '' && uri === '')
            || editor.container.dataset.dirty !== 'true'
            || currentValue === originalValue
            || editor.container.dataset.saving === 'true'
        ) {
            return;
        }

        const confirmed = window.confirm('Änderungen an den Kontaktdaten speichern?');
        if (!confirmed) {
            restoreDetailEditorValues(editor, JSON.parse(originalValue || '{}'));
            editor.container.dataset.dirty = 'false';
            return;
        }

        editor.container.dataset.saving = 'true';

        try {
            const values = readDetailEditorValues(editor);
            const contactBody = new URLSearchParams({
                uid: contactUid,
                uri,
                addressBookId,
                prefix: values.prefix,
                firstName: values.firstName,
                lastName: values.lastName,
                addressType: values.addressType,
                streetAddress: values.streetAddress,
                postalCode: values.postalCode,
                locality: values.locality,
                telephones: values.telephones,
                emails: values.emails,
            });

            const contactResponse = await fetch(contactSaveUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    requesttoken: getRequestToken(),
                },
                body: contactBody.toString(),
            });

            if (!contactResponse.ok) {
                throw new Error(`Saving contact failed with status ${contactResponse.status}`);
            }

            if (contactUid !== '') {
                const metaBody = new URLSearchParams({
                    contactUid,
                    anrede: values.anrede,
                    briefanrede: values.briefanrede,
                });

                const metaResponse = await fetch(contactMetaUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        requesttoken: getRequestToken(),
                    },
                    body: metaBody.toString(),
                });

                if (!metaResponse.ok) {
                    throw new Error(`Saving contact meta failed with status ${metaResponse.status}`);
                }
            }

            editor.container.dataset.originalValue = JSON.stringify(values);
            editor.container.dataset.dirty = 'false';
        } catch (error) {
            console.error(error);
            restoreDetailEditorValues(editor, JSON.parse(originalValue || '{}'));
            editor.container.dataset.dirty = 'false';
        } finally {
            editor.container.dataset.saving = 'false';
        }
    };

    const registerDetailEditor = (editor) => {
        if (!editor?.container) {
            return;
        }

        Object.values(editor.fields).forEach((field) => {
            if (!field || !('addEventListener' in field) || !('value' in field)) {
                return;
            }

            field.addEventListener('keydown', (event) => {
                if (event.key !== 'Escape') {
                    return;
                }

                event.preventDefault();
                restoreDetailEditorValues(editor, JSON.parse(editor.container.dataset.originalValue || '{}'));
                editor.container.dataset.dirty = 'false';
                field.blur();
            });

            field.addEventListener('input', () => {
                editor.container.dataset.dirty = 'true';
            });

            field.addEventListener('change', () => {
                editor.container.dataset.dirty = 'true';
            });
        });

        editor.container.addEventListener('focusout', () => {
            window.setTimeout(() => {
                if (editor.container.contains(document.activeElement)) {
                    return;
                }

                void saveDetailEditor(editor);
            }, 0);
        });

        window.addEventListener('blur', () => {
            void saveDetailEditor(editor);
        });

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') {
                void saveDetailEditor(editor);
            }
        });
    };

    const showEmptyDetails = () => {
        setVisible(detailsEmpty, true);
        setVisible(detailsSingle, false);
        clearDetailEditorState(detailEditors.single);
    };

    const showSingleDetails = (title, data) => {
        setVisible(detailsEmpty, false);
        setVisible(detailsSingle, true);
        populateDetailEditor(detailEditors.single, title, data);
    };

    const showSingleNote = (title, uid, uri, addressBookId, content) => {
        setVisible(notesEmpty, false);
        setVisible(notesSingle, true);
        setVisible(notesSplit, false);
        setContent(notesSingleTitle, title, 'Notiz');
        setContent(notesSingleContent, content, 'Keine Notiz vorhanden.');
        assignNoteEditorState(notesSingleContent, uid, uri, addressBookId, content);
        clearNoteEditorState(notesLeaderContent);
        clearNoteEditorState(notesMemberContent);
    };

    const showLeaderNote = (leaderTitle, leaderUid, leaderUri, leaderAddressBookId, leaderContent) => {
        setVisible(notesEmpty, false);
        setVisible(notesSingle, false);
        setVisible(notesSplit, true);
        setVisible(notesMemberSection, false);
        setContent(notesLeaderTitle, leaderTitle, 'Leader');
        setContent(notesLeaderContent, leaderContent, 'Keine Notiz vorhanden.');
        assignNoteEditorState(notesLeaderContent, leaderUid, leaderUri, leaderAddressBookId, leaderContent);
        setContent(notesMemberTitle, '', '');
        clearNoteEditorState(notesMemberContent);
    };

    const showMemberNote = (leaderTitle, leaderUid, leaderUri, leaderAddressBookId, leaderContent, memberTitle, memberUid, memberUri, memberAddressBookId, memberContent) => {
        setVisible(notesEmpty, false);
        setVisible(notesSingle, false);
        setVisible(notesSplit, true);
        setVisible(notesMemberSection, true);
        setContent(notesLeaderTitle, leaderTitle, 'Leader');
        setContent(notesLeaderContent, leaderContent, 'Keine Notiz vorhanden.');
        assignNoteEditorState(notesLeaderContent, leaderUid, leaderUri, leaderAddressBookId, leaderContent);
        setContent(notesMemberTitle, memberTitle, 'Notiz');
        setContent(notesMemberContent, memberContent, 'Keine Notiz vorhanden.');
        assignNoteEditorState(notesMemberContent, memberUid, memberUri, memberAddressBookId, memberContent);
    };

    const buildDocumentSearchHaystack = (documentEntry) => [
        documentEntry?.fileName,
        documentEntry?.storagePath,
        documentEntry?.subject,
        documentEntry?.subjectValue,
        documentEntry?.contactUid,
        documentEntry?.secondaryContactUid,
        getDocumentAssignmentLabel(documentEntry),
        documentEntry?.note,
        documentEntry?.notes,
        documentEntry?.notiz,
    ]
        .filter((value) => typeof value === 'string')
        .map((value) => value.toLowerCase())
        .join(' ');

    const buildDocumentFileNameHaystack = (documentEntry) => [
        documentEntry?.fileName,
        documentEntry?.storagePath,
    ]
        .filter((value) => typeof value === 'string')
        .map((value) => value.toLowerCase())
        .join(' ');

    const favoritesUrl = root.dataset.team4allFavoritesUrl || '';
    const favoriteKeys = new Set();
    const pendingFavoriteKeys = new Set();
    const favoriteFilters = { document: false, mail: false };
    let favoritesLoaded = false;
    let favoritesLoading = false;
    let favoriteRevision = 0;
    let unassignedFavoriteMailsLoading = false;
    const favoriteFilterButtons = {
        document: document.getElementById('team4all-document-favorites-filter'),
        mail: document.getElementById('team4all-mail-favorites-filter'),
    };

    const updateFavoriteButton = (button, active, filter = false) => {
        button.textContent = active ? '★' : '☆';
        button.classList.toggle('team4all-favorite--active', active);
        button.setAttribute('aria-pressed', String(active));
        const label = filter
            ? (active ? 'Favoritenfilter ein – alle anzeigen' : 'Favoritenfilter aus – nur Favoriten anzeigen')
            : (active ? 'Favorit entfernen' : 'Als Favorit markieren');
        button.setAttribute('aria-label', label);
        button.title = label;
    };

    const refreshFavoriteView = () => {
        root.querySelectorAll('[data-team4all-favorite-key]').forEach((button) => {
            const key = button.dataset.team4allFavoriteKey;
            updateFavoriteButton(button, favoriteKeys.has(key));
            button.disabled = !key || !favoritesLoaded || pendingFavoriteKeys.has(key);
        });
        applyDocumentsSearch();
        applyMailsSearch({ loadBodyPreviews: false });
        window.requestAnimationFrame(maybeLoadMoreUnassignedDocumentsOnScroll);
        window.requestAnimationFrame(maybeLoadMoreImapMessagesOnScroll);
    };

    const loadFavorites = async () => {
        if (!favoritesUrl || favoritesLoading || pendingFavoriteKeys.size > 0) {
            return;
        }
        favoritesLoading = true;
        const revision = favoriteRevision;
        try {
            const response = await fetch(favoritesUrl, { cache: 'no-store', headers: { Accept: 'application/json', requesttoken: getRequestToken() } });
            const payload = await response.json();
            if (!response.ok || !Array.isArray(payload.keys)) {
                throw new Error(payload.message || 'Favoriten konnten nicht geladen werden.');
            }
            // A refresh started before a click must not overwrite the saved state.
            if (revision !== favoriteRevision) {
                return;
            }
            const changed = !favoritesLoaded || payload.keys.length !== favoriteKeys.size || payload.keys.some((key) => !favoriteKeys.has(key));
            favoriteKeys.clear();
            payload.keys.forEach((key) => favoriteKeys.add(key));
            favoritesLoaded = true;
            if (changed) {
                refreshFavoriteView();
            }
        } catch (error) {
            console.error(error);
            if (!favoritesLoaded) {
                showMailMessage('Favoriten konnten nicht geladen werden. Erneuter Versuch folgt.', true);
            }
        } finally {
            favoritesLoading = false;
        }
    };

    const createFavoriteButton = (entry) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'team4all-favorite team4all-favorite--item';
        const key = entry?.favoriteKey || '';
        button.dataset.team4allFavoriteKey = key;
        updateFavoriteButton(button, favoriteKeys.has(key));
        button.disabled = !key || !favoritesLoaded || pendingFavoriteKeys.has(key);
        button.addEventListener('dblclick', (event) => event.stopPropagation());
        button.addEventListener('click', async (event) => {
            event.preventDefault();
            event.stopPropagation();
            if (pendingFavoriteKeys.has(key)) {
                return;
            }
            const favorite = !favoriteKeys.has(key);
            pendingFavoriteKeys.add(key);
            favoriteRevision += 1;
            button.disabled = true;
            try {
                const response = await fetch(favoritesUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', requesttoken: getRequestToken() },
                    body: new URLSearchParams({ key, favorite: favorite ? '1' : '0' }).toString(),
                });
                const payload = await response.json();
                if (!response.ok || payload.favorite !== favorite) {
                    throw new Error(payload.message || 'Favorit konnte nicht gespeichert werden.');
                }
                favorite ? favoriteKeys.add(key) : favoriteKeys.delete(key);
            } catch (error) {
                window.alert(error instanceof Error ? error.message : 'Favorit konnte nicht gespeichert werden.');
            } finally {
                pendingFavoriteKeys.delete(key);
                favoriteRevision += 1;
                refreshFavoriteView();
            }
        });
        return button;
    };

    // Always narrow existing, access-checked lists. Favorites never load content by key.
    const matchesFavoriteFilter = (item, type) => !favoriteFilters[type]
        || favoriteKeys.has(item.querySelector('[data-team4all-favorite-key]')?.dataset.team4allFavoriteKey);

    const loadRemainingUnassignedFavoriteMails = async () => {
        if (unassignedFavoriteMailsLoading || !unassignedMailsUrl) {
            return;
        }
        unassignedFavoriteMailsLoading = true;
        try {
            let offset = unassignedMails.length;
            while (favoriteFilters.mail && currentMailListKind === 'unassigned' && offset < unassignedMailTotal) {
                const url = new URL(unassignedMailsUrl, window.location.origin);
                url.searchParams.set('offset', String(offset));
                url.searchParams.set('limit', '100');
                const response = await fetch(url, { headers: { Accept: 'application/json', requesttoken: getRequestToken() } });
                const payload = await response.json();
                if (!response.ok || !payload.found) {
                    throw new Error('Weitere Mails konnten nicht geladen werden.');
                }
                const nextOffset = Number(payload.nextOffset);
                if (nextOffset <= offset) {
                    break;
                }
                offset = nextOffset;
                unassignedMailTotal = Number(payload.total);
                const entries = new Map(unassignedMails.map((entry) => [getMailKey(entry), entry]));
                (payload.mails || []).forEach((entry) => entries.set(getMailKey(entry), entry));
                unassignedMails = Array.from(entries.values());
                if (currentMailListKind === 'unassigned') {
                    renderMails(unassignedMails, 'unassigned');
                }
                if (!payload.hasMore) {
                    break;
                }
            }
        } catch (error) {
            showMailMessage(error.message, true);
        } finally {
            unassignedFavoriteMailsLoading = false;
        }
    };

    const getDocumentKey = (documentEntry) => {
        const storagePath = (documentEntry?.storagePath || '').trim();
        if (storagePath !== '') {
            return `path:${storagePath}`;
        }

        return `name:${(documentEntry?.contactUid || '').trim()}:${(documentEntry?.fileName || '').trim()}`;
    };

    const getDocumentSortNote = (documentEntry) => {
        if (typeof documentEntry?.subjectValue === 'string') {
            return documentEntry.subjectValue.trim();
        }

        return typeof documentEntry?.subject === 'string' ? documentEntry.subject.trim() : '';
    };

    const compareDateTimesDescending = (leftValue, rightValue) => {
        const leftTimestamp = typeof leftValue === 'string' ? Date.parse(leftValue) : Number.NaN;
        const rightTimestamp = typeof rightValue === 'string' ? Date.parse(rightValue) : Number.NaN;
        const hasLeftTimestamp = Number.isFinite(leftTimestamp);
        const hasRightTimestamp = Number.isFinite(rightTimestamp);

        if (hasLeftTimestamp && hasRightTimestamp && leftTimestamp !== rightTimestamp) {
            return rightTimestamp - leftTimestamp;
        }
        if (hasLeftTimestamp !== hasRightTimestamp) {
            return hasLeftTimestamp ? -1 : 1;
        }

        const leftText = typeof leftValue === 'string' ? leftValue : '';
        const rightText = typeof rightValue === 'string' ? rightValue : '';
        return rightText.localeCompare(leftText);
    };

    const compareDocuments = (left, right) => {
        const leftDate = typeof left?.documentCreatedAt === 'string' ? left.documentCreatedAt : '';
        const rightDate = typeof right?.documentCreatedAt === 'string' ? right.documentCreatedAt : '';
        const dateComparison = compareDateTimesDescending(leftDate, rightDate);
        if (dateComparison !== 0) {
            return dateComparison;
        }

        const noteComparison = getDocumentSortNote(left).localeCompare(getDocumentSortNote(right), undefined, { sensitivity: 'base' });
        if (noteComparison !== 0) {
            return noteComparison;
        }

        const leftFileName = typeof left?.fileName === 'string' ? left.fileName.trim() : '';
        const rightFileName = typeof right?.fileName === 'string' ? right.fileName.trim() : '';
        return leftFileName.localeCompare(rightFileName, undefined, { sensitivity: 'base' });
    };

    const isUnassignedDocument = (documentEntry) => {
        const contactUid = (documentEntry?.contactUid || '').trim();
        return contactUid === '' || contactUid === '__unassigned__';
    };

    const upsertUnassignedDocument = (documentEntry) => {
        if (!isUnassignedDocument(documentEntry)) {
            return;
        }

        const documentKey = getDocumentKey(documentEntry);
        const exists = unassignedDocuments.some((existingDocument) => getDocumentKey(existingDocument) === documentKey);
        unassignedDocuments = [
            documentEntry,
            ...unassignedDocuments.filter((existingDocument) => getDocumentKey(existingDocument) !== documentKey),
        ];
        unassignedDocumentsOffset = Math.max(unassignedDocumentsOffset, unassignedDocuments.length);
        unassignedDocumentsHasMore = unassignedDocumentsOffset < unassignedDocumentTotal;

        if (!exists) {
            adjustUnassignedDocumentTotal(1);
        }
    };

    const removeUnassignedDocumentByKey = (documentKey) => {
        const beforeCount = unassignedDocuments.length;
        unassignedDocuments = unassignedDocuments.filter((documentEntry) => getDocumentKey(documentEntry) !== documentKey);
        const removedCount = beforeCount - unassignedDocuments.length;
        if (removedCount <= 0) {
            return;
        }

        unassignedDocumentsOffset = Math.max(0, unassignedDocumentsOffset - removedCount);
        adjustUnassignedDocumentTotal(-removedCount);
    };

    const collectKnownDocuments = () => {
        const documentsByKey = new Map();
        const addDocument = (documentEntry) => {
            if (!documentEntry || typeof documentEntry !== 'object') {
                return;
            }

            const documentKey = getDocumentKey(documentEntry);
            if (documentKey === 'name::' || documentsByKey.has(documentKey)) {
                return;
            }

            documentsByKey.set(documentKey, documentEntry);
        };

        unassignedDocuments.forEach(addDocument);
        root.querySelectorAll('[data-team4all-documents]').forEach((element) => {
            readDocuments(element).forEach(addDocument);
        });

        return Array.from(documentsByKey.values()).sort(compareDocuments);
    };

    const mergeDocumentLists = (...documentLists) => {
        const documentsByKey = new Map();

        documentLists.flat().forEach((documentEntry) => {
            if (!documentEntry || typeof documentEntry !== 'object') {
                return;
            }

            const documentKey = getDocumentKey(documentEntry);
            if (documentKey === 'name::') {
                return;
            }

            documentsByKey.set(documentKey, documentEntry);
        });

        return Array.from(documentsByKey.values()).sort(compareDocuments);
    };

    const formatDocumentDate = (value) => {
        if (typeof value !== 'string' || value.trim() === '') {
            return '';
        }

        const date = new Date(value);
        if (Number.isNaN(date.getTime())) {
            return '';
        }

        const parts = new Intl.DateTimeFormat('de-DE', dateTimeFormatOptions({
            day: '2-digit',
            month: '2-digit',
            year: '2-digit',
        })).formatToParts(date).reduce((result, part) => {
            result[part.type] = part.value;
            return result;
        }, {});

        return `${parts.day || ''}.${parts.month || ''}.${parts.year || ''}`;
    };

    const formatMailTime = (value) => {
        if (typeof value !== 'string' || value.trim() === '') {
            return '';
        }

        const date = new Date(value);
        if (Number.isNaN(date.getTime())) {
            return '';
        }

        return new Intl.DateTimeFormat('de-DE', dateTimeFormatOptions({
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
        })).format(date);
    };

    const formatDocumentDateInput = (value) => {
        if (typeof value !== 'string' || value.trim() === '') {
            return '';
        }

        const date = new Date(value);
        if (Number.isNaN(date.getTime())) {
            return '';
        }

        const parts = new Intl.DateTimeFormat('en-CA', dateTimeFormatOptions({
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
        })).formatToParts(date).reduce((result, part) => {
            result[part.type] = part.value;
            return result;
        }, {});

        return `${parts.year || ''}-${parts.month || ''}-${parts.day || ''}`;
    };

    const normalizeDocumentCreatedAtInput = (value, fallback) => {
        if (typeof value !== 'string' || value.trim() === '') {
            return typeof fallback === 'string' ? fallback : '';
        }

        return `${value.trim()}T00:00:00+00:00`;
    };

    const applyDocumentsSearch = () => {
        if (!documentsList) {
            return;
        }

        const rawQuery = documentsSearch ? documentsSearch.value.trim() : '';
        const query = rawQuery.toLowerCase();
        if (currentDocumentListKind === 'unassigned' && query !== '') {
            const documents = collectKnownDocuments().filter((documentEntry) => {
                const haystack = isUnassignedDocument(documentEntry)
                    ? buildDocumentSearchHaystack(documentEntry)
                    : buildDocumentFileNameHaystack(documentEntry);

                return haystack.includes(query);
            });

            renderDocumentSearchResults(documents, 'Suche in der Dokumentdatenbank läuft...');
            void loadDocumentReferenceSearch(rawQuery, documents);
            return;
        }

        activeDocumentSearchRequestId += 1;
        if (activeDocumentSearchController) {
            activeDocumentSearchController.abort();
            activeDocumentSearchController = null;
        }

        if (currentDocuments.length === 0) {
            showEmptyDocuments('Keine Dokumente vorhanden', 'Zu der aktuellen Auswahl wurden keine Dokumente gefunden.', {
                showUnassignedCount: currentDocumentListKind === 'unassigned',
            });
            return;
        }

        renderDocuments(currentDocuments);

        const items = Array.from(documentsList.querySelectorAll('.team4all-document-list__item'));
        let visibleCount = 0;

        items.forEach((item) => {
            const haystack = (item.dataset.team4allDocumentSearch || '').toLowerCase();
            const visible = (query === '' || haystack.includes(query)) && matchesFavoriteFilter(item, 'document');
            setVisible(item, visible);
            if (visible) {
                visibleCount += 1;
            }
        });

        if (visibleCount === 0) {
            setVisible(documentsEmpty, true);
            setVisible(documentsList, false);
            setContent(documentsEmptyTitle, favoriteFilters.document ? 'Keine Favoriten gefunden' : 'Keine Dokumente gefunden');
            setContent(documentsEmptyCopy, 'In der aktuellen Ansicht wurde kein Treffer gefunden.');
            return;
        }

        setVisible(documentsEmpty, false);
        setVisible(documentsList, true);
        updateUnassignedDocumentCount(currentDocumentListKind === 'unassigned');
    };

    const maybeLoadMoreUnassignedDocumentsOnScroll = () => {
        if (
            !documentsPanel
            || currentDocumentListKind !== 'unassigned'
            || !unassignedDocumentsHasMore
            || unassignedDocumentsLoading
            || (documentsSearch && documentsSearch.value.trim() !== '')
        ) {
            return;
        }

        const remainingScroll = documentsPanel.scrollHeight - documentsPanel.scrollTop - documentsPanel.clientHeight;
        if (remainingScroll <= 120) {
            void loadMoreUnassignedDocuments();
        }
    };

    const appendUnassignedDocumentsLoadMoreControl = () => {
        if (
            currentDocumentListKind !== 'unassigned'
            || !unassignedDocumentsHasMore
            || (documentsSearch && documentsSearch.value.trim() !== '')
        ) {
            return;
        }

        const item = document.createElement('li');
        item.className = 'team4all-document-list__load-more';
        item.dataset.team4allUnassignedDocumentsLoadMore = 'true';
        item.setAttribute('aria-live', 'polite');

        const label = document.createElement('span');
        label.textContent = 'Weitere Dokumente werden geladen...';

        item.appendChild(label);
        documentsList.appendChild(item);
    };

    const renderDocuments = (documents) => {
        documentsList.replaceChildren();

        documents.forEach((documentEntry) => {
            const item = document.createElement('li');
            item.className = 'team4all-document-list__item';
            item.dataset.team4allDocumentSearch = buildDocumentSearchHaystack(documentEntry);

            const bulletButton = document.createElement('button');
            bulletButton.type = 'button';
            bulletButton.className = 'team4all-document-list__bullet';
            bulletButton.setAttribute('aria-label', 'Dokument verwalten');
            bulletButton.dataset.team4allDocumentManage = 'true';
            bulletButton.dataset.team4allDocumentEntry = JSON.stringify(documentEntry || {});
            const controls = document.createElement('span');
            controls.className = 'team4all-document-list__controls';
            controls.append(bulletButton, createFavoriteButton(documentEntry));
            item.appendChild(controls);

            const dateLabel = document.createElement('span');
            dateLabel.className = 'team4all-document-list__date';
            dateLabel.textContent = formatDocumentDate(documentEntry?.documentCreatedAt);
            item.appendChild(dateLabel);

            const label = document.createElement('span');
            label.className = 'team4all-document-list__label';
            label.textContent = (documentEntry?.subject || documentEntry?.fileName || 'Ohne Betreff').trim() || 'Ohne Betreff';
            if (documentEntry?.private) {
                const privateMarker = document.createElement('span');
                privateMarker.className = 'team4all-document-list__private';
                privateMarker.textContent = '●';
                privateMarker.title = 'Privates Dokument';
                privateMarker.setAttribute('aria-label', 'Privates Dokument');
                label.prepend(privateMarker, ' ');
            }
            const openUrl = typeof documentEntry?.openUrl === 'string' ? documentEntry.openUrl.trim() : '';
            if (openUrl !== '') {
                item.dataset.team4allDocumentOpenUrl = openUrl;
                item.title = 'Doppelklick: im konfigurierten Office-Editor öffnen';
            }
            item.appendChild(label);

            const assignmentLabel = getDocumentAssignmentLabel(documentEntry);
            if (assignmentLabel !== '') {
                const assignment = document.createElement('span');
                assignment.className = 'team4all-document-list__assignment';
                assignment.textContent = assignmentLabel;
                assignment.title = `Zugeordnet zu ${assignmentLabel}`;
                item.appendChild(assignment);
            }

            documentsList.appendChild(item);
        });

        appendUnassignedDocumentsLoadMoreControl();
        window.requestAnimationFrame(maybeLoadMoreUnassignedDocumentsOnScroll);
    };

    const loadMoreUnassignedDocuments = async () => {
        if (!unassignedDocumentsHasMore || unassignedDocumentsLoading || unassignedDocumentsUrl === '') {
            return;
        }

        unassignedDocumentsLoading = true;
        renderDocuments(currentDocuments);

        try {
            const url = new URL(unassignedDocumentsUrl, window.location.origin);
            url.searchParams.set('offset', `${unassignedDocumentsOffset}`);
            url.searchParams.set('limit', `${unassignedDocumentPageSize}`);

            const response = await fetch(url.toString(), {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                    requesttoken: getRequestToken(),
                },
            });

            if (!response.ok) {
                throw new Error(`Loading unassigned documents failed with status ${response.status}`);
            }

            const payload = await response.json();
            const loadedDocuments = Array.isArray(payload?.documents) ? payload.documents : [];
            const documentsByKey = new Map();
            unassignedDocuments.forEach((documentEntry) => {
                documentsByKey.set(getDocumentKey(documentEntry), documentEntry);
            });
            loadedDocuments.forEach((documentEntry) => {
                documentsByKey.set(getDocumentKey(documentEntry), documentEntry);
            });

            unassignedDocuments = Array.from(documentsByKey.values()).sort(compareDocuments);
            unassignedDocumentsOffset = Number.isFinite(Number(payload?.nextOffset))
                ? Math.max(unassignedDocumentsOffset, Number(payload.nextOffset))
                : unassignedDocumentsOffset + loadedDocuments.length;
            setUnassignedDocumentTotal(payload?.total ?? unassignedDocumentTotal);
            unassignedDocumentsHasMore = Boolean(payload?.hasMore) && unassignedDocumentsOffset < unassignedDocumentTotal;
            if (currentDocumentListKind === 'unassigned') {
                showDocuments(unassignedDocuments, { listKind: 'unassigned' });
            }
        } catch (error) {
            console.error(error);
        } finally {
            unassignedDocumentsLoading = false;
            if (currentDocumentListKind === 'unassigned' && (!documentsSearch || documentsSearch.value.trim() === '')) {
                showDocuments(unassignedDocuments, { listKind: 'unassigned' });
            }
        }
    };

    const renderDocumentSearchResults = (documents, emptyCopy = 'In der Dokumentdatenbank wurde kein passender Dateiname gefunden.') => {
        const visibleDocuments = Array.isArray(documents)
            ? documents.filter((entry) => !favoriteFilters.document || favoriteKeys.has(entry.favoriteKey)).sort(compareDocuments) : [];
        if (visibleDocuments.length === 0) {
            showEmptyDocuments('Keine Dokumente gefunden', emptyCopy, {
                listKind: 'unassigned',
                showUnassignedCount: true,
            });
            return;
        }

        renderDocuments(visibleDocuments);
        setVisible(documentsEmpty, false);
        setVisible(documentsList, true);
        updateUnassignedDocumentCount(true);
    };

    const loadDocumentReferenceSearch = async (query, localDocuments) => {
        const normalizedQuery = typeof query === 'string' ? query.trim() : '';
        if (documentSearchUrl === '' || normalizedQuery.length < 3) {
            return;
        }

        activeDocumentSearchRequestId += 1;
        const requestId = activeDocumentSearchRequestId;
        if (activeDocumentSearchController) {
            activeDocumentSearchController.abort();
        }
        activeDocumentSearchController = new AbortController();

        try {
            const url = new URL(documentSearchUrl, window.location.origin);
            url.searchParams.set('query', normalizedQuery);
            const response = await fetch(url.toString(), {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                    requesttoken: getRequestToken(),
                },
                signal: activeDocumentSearchController.signal,
            });

            if (!response.ok) {
                throw new Error(`Document search failed with status ${response.status}`);
            }

            const payload = await response.json();
            if (
                requestId !== activeDocumentSearchRequestId
                || currentDocumentListKind !== 'unassigned'
                || !documentsSearch
                || documentsSearch.value.trim() !== normalizedQuery
            ) {
                return;
            }

            const remoteDocuments = Array.isArray(payload?.documents) ? payload.documents : [];
            renderDocumentSearchResults(mergeDocumentLists(localDocuments, remoteDocuments));
        } catch (error) {
            if (error?.name === 'AbortError') {
                return;
            }

            console.error(error);
            renderDocumentSearchResults(localDocuments);
        }
    };

    const showDocuments = (documents, options = {}) => {
        if (!documentsList) {
            return;
        }

        currentDocumentListKind = typeof options.listKind === 'string' ? options.listKind : 'assigned';
        currentDocuments = Array.isArray(documents) ? [...documents].sort(compareDocuments) : [];
        updateUnassignedDocumentCount(currentDocumentListKind === 'unassigned');

        if (currentDocuments.length === 0) {
            showEmptyDocuments('Keine Dokumente vorhanden', 'Zu der aktuellen Auswahl wurden keine Dokumente gefunden.', {
                showUnassignedCount: currentDocumentListKind === 'unassigned',
            });
            return;
        }

        renderDocuments(currentDocuments);

        applyDocumentsSearch();
        window.requestAnimationFrame(maybeLoadMoreUnassignedDocumentsOnScroll);
    };

    const showUnassignedDocuments = (event) => {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }

        if (documentsSearch) {
            documentsSearch.value = '';
        }

        if (unassignedDocuments.length > 0) {
            showDocuments(unassignedDocuments, { listKind: 'unassigned' });
            window.requestAnimationFrame(maybeLoadMoreUnassignedDocumentsOnScroll);
            return;
        }

        showEmptyDocuments(
            'Keine nicht zugeordneten Dokumente vorhanden',
            'Ohne ausgewählten Kontakt werden hier alle nicht zugeordneten Dokumente angezeigt.',
            {
                listKind: 'unassigned',
                showUnassignedCount: true,
            }
        );
        currentDocuments = [];
    };

    const getMailKey = (mailEntry) => {
        const storagePath = (mailEntry?.storagePath || '').trim();
        if (storagePath !== '') {
            return `path:${storagePath}`;
        }
        return `imap:${mailEntry?.accountId || ''}:${mailEntry?.uid || ''}`;
    };

    const adjustImapPaginationAfterRemoval = () => {
        if (currentMailListKind !== 'imap') {
            return;
        }

        const hadMore = imapMessagesHasMore;
        imapMessagesOffset = Math.max(currentMails.length, imapMessagesOffset - 1);
        imapMessageTotal = Math.max(currentMails.length, imapMessageTotal - 1);
        imapMailboxTotal = Math.max(0, imapMailboxTotal - 1);
        imapMessagesHasMore = hadMore && imapMessagesOffset < imapMessageTotal;
    };

    const compareMails = (left, right) => {
        const leftDate = typeof left?.mailDate === 'string' ? left.mailDate : (typeof left?.date === 'string' ? left.date : '');
        const rightDate = typeof right?.mailDate === 'string' ? right.mailDate : (typeof right?.date === 'string' ? right.date : '');
        return compareDateTimesDescending(leftDate, rightDate)
            || (left?.subject || '').localeCompare(right?.subject || '', undefined, { sensitivity: 'base' });
    };

    const buildMailSearchHaystack = (mailEntry, bodyPreview = '') => [
        mailEntry?.subject,
        mailEntry?.note,
        mailEntry?.from,
        mailEntry?.to,
        mailEntry?.cc,
        mailEntry?.bcc,
        mailEntry?.preview,
        bodyPreview,
        mailEntry?.fileName,
        mailEntry?.storagePath,
        mailEntry?.messageId,
        mailEntry?.deliveryError,
    ]
        .filter((value) => typeof value === 'string')
        .map((value) => value.toLowerCase())
        .join(' ');

    const getMailSearchPreviewCacheKey = (mailEntry) => {
        const storagePath = (mailEntry?.storagePath || '').trim();
        if (storagePath !== '') {
            return `path:${storagePath}`;
        }

        return getMailKey(mailEntry);
    };

    const getMailSearchBodyPreview = (mailEntry) => mailSearchPreviewCache.get(getMailSearchPreviewCacheKey(mailEntry)) || '';

    const fetchMailSearchBodyPreview = async (mailEntry) => {
        const storagePath = (mailEntry?.storagePath || '').trim();
        const cacheKey = getMailSearchPreviewCacheKey(mailEntry);
        if (storagePath === '' || mailPreviewUrl === '' || mailSearchPreviewCache.has(cacheKey)) {
            return;
        }

        try {
            const url = new URL(mailPreviewUrl, window.location.origin);
            url.searchParams.set('storagePath', storagePath);
            url.searchParams.set('lines', '500');
            const response = await fetch(url.toString(), {
                headers: {
                    Accept: 'application/json',
                    requesttoken: getRequestToken(),
                },
            });
            const payload = await response.json().catch(() => null);
            const preview = response.ok ? (payload?.preview || payload?.message || '') : '';
            mailSearchPreviewCache.set(cacheKey, `${preview || ''}`);
        } catch (error) {
            console.error(error);
            mailSearchPreviewCache.set(cacheKey, '');
        }
    };

    const updateRenderedMailSearchHaystack = (mailEntry) => {
        const key = getMailKey(mailEntry);
        Array.from(mailsList?.querySelectorAll('.team4all-mail-list__item') || []).forEach((item) => {
            if ((item.dataset.team4allMailKey || '') !== key) {
                return;
            }

            let entry = mailEntry;
            try {
                entry = JSON.parse(item.dataset.team4allMailEntry || '{}');
            } catch (error) {
                entry = mailEntry;
            }
            item.dataset.team4allMailSearch = buildMailSearchHaystack(entry, getMailSearchBodyPreview(entry));
        });
    };

    const loadMailSearchBodyPreviews = async (query, requestId) => {
        if (query.trim().length < 3 || mailPreviewUrl === '') {
            return;
        }

        const candidates = currentMails.filter((mailEntry) => {
            const storagePath = (mailEntry?.storagePath || '').trim();
            const cacheKey = getMailSearchPreviewCacheKey(mailEntry);
            if (storagePath === '' || mailSearchPreviewCache.has(cacheKey)) {
                return false;
            }

            return !buildMailSearchHaystack(mailEntry).includes(query);
        });
        if (candidates.length === 0) {
            return;
        }

        await Promise.all(candidates.map(async (mailEntry) => {
            await fetchMailSearchBodyPreview(mailEntry);
            updateRenderedMailSearchHaystack(mailEntry);
        }));

        if (requestId !== activeMailSearchRequestId || (mailsSearch?.value.trim().toLowerCase() || '') !== query) {
            return;
        }

        applyMailsSearch({ loadBodyPreviews: false, preserveRequestId: true });
    };

    const showEmptyMails = (title, copy) => {
        setVisible(mailsList, false);
        setVisible(mailsEmpty, true);
        if (mailsEmptyTitle) {
            mailsEmptyTitle.textContent = title;
        }
        if (mailsEmptyCopy) {
            mailsEmptyCopy.textContent = copy;
        }
    };

    const applyMailsSearch = (options = {}) => {
        if (!mailsList) {
            return;
        }

        const rawQuery = mailsSearch ? mailsSearch.value.trim() : '';
        const query = rawQuery.toLowerCase();
        const requestId = options.preserveRequestId === true ? activeMailSearchRequestId : ++activeMailSearchRequestId;

        if (currentMails.length === 0) {
            showEmptyMails(
                currentMailListKind === 'imap' ? 'Keine IMAP-Mails gefunden' : 'Keine Mails vorhanden',
                currentMailListKind === 'imap'
                    ? 'Der IMAP-Speicher enthält keine lesbaren Nachrichten.'
                    : 'Zu der aktuellen Auswahl wurden keine Mails gefunden.'
            );
            return;
        }

        const items = Array.from(mailsList.querySelectorAll('.team4all-mail-list__item'));
        let visibleCount = 0;

        items.forEach((item) => {
            const haystack = (item.dataset.team4allMailSearch || '').toLowerCase();
            const matchesSearch = (currentMailListKind === 'imap' && activeImapQuery === rawQuery) || query === '' || haystack.includes(query);
            const visible = matchesSearch && matchesFavoriteFilter(item, 'mail');
            setVisible(item, visible);
            if (visible) {
                visibleCount += 1;
            }
        });

        if (visibleCount === 0) {
            showEmptyMails(favoriteFilters.mail ? 'Keine Favoriten gefunden' : 'Keine Mails gefunden', 'In der aktuellen Ansicht wurde kein Treffer gefunden.');
        } else {
            setVisible(mailsEmpty, false);
            setVisible(mailsList, true);
        }

        if (query !== '' && options.loadBodyPreviews !== false) {
            void loadMailSearchBodyPreviews(query, requestId);
        }
    };

    const openMailDialog = (mailEntry, listKind = currentMailListKind || 'archive') => {
        if (mailDialogSavePending || !mailDialog || !mailDialogTitle || !mailDialogSearch || !mailDialogLabel) {
            return;
        }

        const isImap = listKind === 'imap';
        const contactUid = (mailEntry?.contactUid || '').trim();
        const hasContact = contactUid !== '' && contactUid !== '__unassigned__';
        const contactOption = hasContact ? findDocumentContactOption(contactUid) : null;
        const contactLabel = contactOption?.label || '';
        const secondaryContactUid = (mailEntry?.secondaryContactUid || '').trim();
        const hasSecondaryContact = secondaryContactUid !== '' && secondaryContactUid !== '__unassigned__';
        const secondaryContactOption = hasSecondaryContact ? findDocumentContactOption(secondaryContactUid) : null;
        const secondaryContactLabel = secondaryContactOption?.label || '';
        const mailAddressContactOption = isImap && !hasContact ? findDocumentContactOptionForMailEntry(mailEntry) : null;
        const senderEmail = emailAddressesFromText(mailEntry?.from || '')[0] || '';
        const defaultContactUid = mailAddressContactOption?.uid || '';
        const defaultContactOption = mailAddressContactOption || (defaultContactUid !== '' ? findDocumentContactOption(defaultContactUid) : null);
        const resolvedContactUid = hasContact ? contactUid : defaultContactUid;
        const resolvedContactLabel = contactLabel || defaultContactOption?.label || '';
        const subjectText = (mailEntry?.subject || 'Ohne Betreff').trim() || 'Ohne Betreff';

        activeMailDialogState = {
            mailEntry,
            listKind,
            originalContactUid: hasContact ? contactUid : '',
            selectedContactUid: resolvedContactUid,
            selectedContactLabel: resolvedContactLabel,
            originalSecondaryContactUid: hasSecondaryContact ? secondaryContactUid : '',
            selectedSecondaryContactUid: hasSecondaryContact ? secondaryContactUid : '',
            selectedSecondaryContactLabel: secondaryContactLabel,
            senderEmail,
            senderEmailMatchedContactUid: mailAddressContactOption?.uid || '',
            originalSubject: subjectText,
            originalNote: (mailEntry?.note || '').trim(),
            selectedPrivate: Boolean(mailEntry?.private),
        };

        mailDialogTitle.textContent = isImap ? 'IMAP-Mail zuordnen' : 'Mail verwalten';
        mailDialogLabel.textContent = subjectText;
        if (mailDialogSubject) {
            mailDialogSubject.value = subjectText;
        }
        if (mailDialogNote) {
            mailDialogNote.value = activeMailDialogState.originalNote;
        }
        if (mailDialogFrom) {
            mailDialogFrom.value = (mailEntry?.from || '').trim();
        }
        if (mailDialogDate) {
            mailDialogDate.value = formatDocumentDate(mailEntry?.mailDate || mailEntry?.date || '');
        }
        mailDialogSearch.value = resolvedContactLabel;
        if (mailDialogSecondarySearch) {
            mailDialogSecondarySearch.value = secondaryContactLabel;
        }
        if (mailDialogSelection) {
            mailDialogSelection.textContent = resolvedContactLabel || 'Keine Karten-UID ausgewählt';
        }
        if (mailDialogSecondarySelection) {
            mailDialogSecondarySelection.textContent = secondaryContactLabel || 'Keine sekundäre Karten-UID ausgewählt';
        }
        updateMailDialogPrivateButton();
        if (mailDialogMessage) {
            mailDialogMessage.hidden = true;
            mailDialogMessage.textContent = '';
        }
        if (mailDialogCollectButton) {
            const canCollect = !isImap && hasContact && ((mailEntry?.storagePath || '').trim() !== '');
            mailDialogCollectButton.hidden = !canCollect;
            mailDialogCollectButton.disabled = !canCollect;
            mailDialogCollectButton.title = isImap ? 'Bitte die Mail zuerst einem Kontakt zuordnen und archivieren.' : '';
        }
        if (mailDialogOpenButton) {
            const canOpen = !isImap && !Boolean(mailEntry?.private) && (((mailEntry?.openUrl || '').trim() !== '') || ((mailEntry?.storagePath || '').trim() !== ''));
            mailDialogOpenButton.hidden = !canOpen;
            mailDialogOpenButton.disabled = !canOpen;
        }
        if (mailDialogOriginalButton) {
            const canOpenOriginal = !isImap && !Boolean(mailEntry?.private) && (((mailEntry?.originalUrl || '').trim() !== '') || ((mailEntry?.storagePath || '').trim() !== ''));
            mailDialogOriginalButton.hidden = !canOpenOriginal;
            mailDialogOriginalButton.disabled = !canOpenOriginal;
        }
        if (mailDialogAttachmentsButton) {
            const canExportAttachments = !isImap && !Boolean(mailEntry?.private) && ((mailEntry?.storagePath || '').trim() !== '') && mailAttachmentsUrl !== '' && mailAttachmentsExportUrl !== '';
            mailDialogAttachmentsButton.hidden = !canExportAttachments;
            mailDialogAttachmentsButton.disabled = !canExportAttachments;
        }
        if (mailDialogReplyButton) {
            const canReply = !isImap && (mailEntry?.direction || 'incoming') !== 'outgoing' && ((mailEntry?.storagePath || '').trim() !== '');
            mailDialogReplyButton.hidden = !canReply;
            mailDialogReplyButton.disabled = !canReply;
        }
        if (mailDialogForwardButton) {
            const canForward = !isImap && ((mailEntry?.storagePath || '').trim() !== '');
            mailDialogForwardButton.hidden = !canForward;
            mailDialogForwardButton.disabled = !canForward;
        }
        if (mailDialogRetryButton) {
            const canRetry = !isImap && mailEntry?.direction === 'outgoing' && ((mailEntry?.storagePath || '').trim() !== '') && mailRetryUrl !== '';
            mailDialogRetryButton.hidden = !canRetry;
            mailDialogRetryButton.disabled = !canRetry;
        }
        if (mailDialogArchivedDeleteButton) {
            const canDeleteArchived = !isImap && ((mailEntry?.storagePath || '').trim() !== '')
                && (!mailEntry?.dispatchId || mailEntry.canDeleteDispatch);
            mailDialogArchivedDeleteButton.textContent = mailEntry?.dispatchId ? 'Unversendete Mail vollständig löschen' : 'Archivierte Mail löschen';
            mailDialogArchivedDeleteButton.hidden = !canDeleteArchived;
            mailDialogArchivedDeleteButton.disabled = !canDeleteArchived;
        }
        if (mailDialogDeleteButton) {
            mailDialogDeleteButton.hidden = !isImap;
            mailDialogDeleteButton.disabled = !isImap;
        }
        populateMailMoveTargets(mailEntry, isImap);

        updateMailDialogConfirmState();
        if (resolvedContactLabel !== '' && mailDialogResults) {
            mailDialogResults.hidden = true;
        } else {
            renderMailDialogResults();
        }
        if (secondaryContactLabel !== '' && mailDialogSecondaryResults) {
            mailDialogSecondaryResults.hidden = true;
        } else {
            renderMailDialogResults('secondary');
        }
        void resolveMailDialogAssignedContactLabel(resolvedContactUid, 'primary');
        void resolveMailDialogAssignedContactLabel(hasSecondaryContact ? secondaryContactUid : '', 'secondary');

        mailDialog.hidden = false;
        mailDialog.style.display = 'flex';
        mailDialogSearch.focus();
        void loadMailContactSuggestions(mailEntry);
    };

    const populateMailMoveTargets = (mailEntry, isImap) => {
        if (!mailDialogMoveSection || !mailDialogMoveTarget || !mailDialogMoveButton) {
            return;
        }

        const sourceAccountId = String(mailEntry?.accountId || imapAccountSelect?.value || '').trim();
        const targetAccounts = (Array.isArray(imapAccounts) ? imapAccounts : [])
            .filter((account) => String(account?.id || '').trim() !== '')
            .filter((account) => String(account.id) !== sourceAccountId);

        mailDialogMoveTarget.replaceChildren();
        targetAccounts.forEach((account) => {
            const option = document.createElement('option');
            option.value = String(account.id || '');
            const label = account.label || account.username || account.host || `Konto ${account.id}`;
            const mailbox = account.mailbox || 'INBOX';
            option.textContent = `${label} (${mailbox})`;
            mailDialogMoveTarget.appendChild(option);
        });

        const canMove = isImap && targetAccounts.length > 0 && imapMoveUrl !== '';
        mailDialogMoveSection.hidden = !isImap;
        mailDialogMoveButton.hidden = !isImap;
        mailDialogMoveButton.disabled = !canMove;
        mailDialogMoveButton.title = canMove
            ? 'Mail in ein anderes IMAP-Postfach verschieben'
            : 'Kein anderes Zielpostfach eingerichtet';
    };

    const resolveMailDialogAssignedContactLabel = async (uid, target = 'primary') => {
        const contactUid = (uid || '').trim();
        if (contactUid === '' || contactUid === '__unassigned__') {
            return;
        }
        const existingOption = findDocumentContactOption(contactUid);
        if (existingOption?.label) {
            return;
        }

        const contact = await fetchContactByIdentity({ uid: contactUid });
        if (!contact) {
            return;
        }

        const option = rememberDocumentContactOption({
            uid: contact.contactUid || contactUid,
            uri: contact.uri || '',
            addressBookId: contact.addressBookId || '',
            title: contact.title || '',
            company: contact.company || '',
            emails: contact.emails || '',
            searchText: [contact.title || '', contact.company || '', contact.emails || '', contact.contactUid || contactUid].join(' '),
        });
        const label = option?.label || contact.title || contact.company || '';
        if (!activeMailDialogState || label === '') {
            return;
        }

        if (target === 'secondary') {
            if ((activeMailDialogState.selectedSecondaryContactUid || '').trim() !== contactUid) {
                return;
            }
            activeMailDialogState.selectedSecondaryContactLabel = label;
            if (mailDialogSecondarySearch) {
                mailDialogSecondarySearch.value = label;
            }
            if (mailDialogSecondarySelection) {
                mailDialogSecondarySelection.textContent = label;
            }
            if (mailDialogSecondaryResults) {
                mailDialogSecondaryResults.hidden = true;
            }
            return;
        }

        if ((activeMailDialogState.selectedContactUid || '').trim() !== contactUid) {
            return;
        }
        activeMailDialogState.selectedContactLabel = label;
        if (mailDialogSearch) {
            mailDialogSearch.value = label;
        }
        if (mailDialogSelection) {
            mailDialogSelection.textContent = label;
        }
        if (mailDialogResults) {
            mailDialogResults.hidden = true;
        }
    };

    const openMailPreview = (mailEntry) => {
        const openUrl = (mailEntry?.openUrl || '').trim();
        if (openUrl !== '') {
            window.open(openUrl, '_blank', 'noopener');
            return;
        }
        if (mailOpenUrl !== '' && mailEntry?.storagePath) {
            const url = new URL(mailOpenUrl, window.location.origin);
            url.searchParams.set('storagePath', mailEntry.storagePath);
            window.open(url.toString(), '_blank', 'noopener');
        }
    };

    const openOriginalMail = (mailEntry) => {
        const originalUrl = (mailEntry?.originalUrl || '').trim();
        if (originalUrl !== '') {
            window.open(originalUrl, '_blank', 'noopener');
            return;
        }
        if (mailOriginalUrl !== '' && mailEntry?.storagePath) {
            const url = new URL(mailOriginalUrl, window.location.origin);
            url.searchParams.set('storagePath', mailEntry.storagePath);
            window.open(url.toString(), '_blank', 'noopener');
        }
    };

    const setMailAttachmentMessage = (message, state = '') => {
        if (!mailAttachmentMessage) {
            return;
        }
        mailAttachmentMessage.textContent = message;
        mailAttachmentMessage.hidden = message === '';
        if (state !== '') {
            mailAttachmentMessage.dataset.state = state;
        } else {
            mailAttachmentMessage.removeAttribute('data-state');
        }
    };

    const updateMailAttachmentConfirmState = () => {
        if (!mailAttachmentConfirmButton || !mailAttachmentList) {
            return;
        }
        const hasSelection = mailAttachmentList.querySelectorAll('input[type="checkbox"]:checked').length > 0;
        const targetPath = (mailAttachmentTarget?.value || '').trim();
        mailAttachmentConfirmButton.disabled = !hasSelection || targetPath === '';
    };

    const renderMailAttachmentList = (attachments) => {
        if (!mailAttachmentList) {
            return;
        }
        mailAttachmentList.replaceChildren();
        attachments.forEach((attachment) => {
            const item = document.createElement('li');
            item.className = 'team4all-mail-attachment-dialog__item';

            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.checked = true;
            checkbox.dataset.team4allMailAttachmentIndex = String(attachment.index);
            item.appendChild(checkbox);

            const name = document.createElement('span');
            name.className = 'team4all-mail-attachment-dialog__name';
            name.textContent = attachment.filename || 'Anhang';
            name.title = attachment.filename || 'Anhang';
            item.appendChild(name);

            const size = document.createElement('span');
            size.className = 'team4all-mail-attachment-dialog__size';
            size.textContent = formatFileSize(attachment.size);
            item.appendChild(size);

            mailAttachmentList.appendChild(item);
        });
        updateMailAttachmentConfirmState();
    };

    const openMailAttachmentDialog = async (mailEntry) => {
        if (!mailAttachmentDialog || mailAttachmentsUrl === '') {
            return;
        }
        const storagePath = (mailEntry?.storagePath || '').trim();
        if (storagePath === '') {
            throw new Error('Für diese Mail ist kein Speicherpfad hinterlegt.');
        }

        activeMailAttachmentDialogState = { mailEntry, attachments: [] };
        if (mailAttachmentLabel) {
            mailAttachmentLabel.textContent = (mailEntry?.subject || 'Ohne Betreff').trim() || 'Ohne Betreff';
        }
        if (mailAttachmentTarget && mailAttachmentTarget.value.trim() === '') {
            mailAttachmentTarget.value = 'Team4All/Downloads';
        }
        if (mailAttachmentList) {
            mailAttachmentList.replaceChildren();
        }
        setMailAttachmentMessage('Anhänge werden gelesen...');
        updateMailAttachmentConfirmState();
        mailAttachmentDialog.hidden = false;
        mailAttachmentDialog.style.display = 'flex';

        const url = new URL(mailAttachmentsUrl, window.location.origin);
        url.searchParams.set('storagePath', storagePath);
        const response = await fetch(url.toString(), { headers: { Accept: 'application/json', requesttoken: getRequestToken() } });
        const payload = await parseJsonResponse(response, 'Anhangliste konnte nicht gelesen werden');
        if (!response.ok || !payload?.found) {
            throw new Error(payload?.message || `Anhänge konnten nicht gelesen werden (${response.status}).`);
        }

        const attachments = Array.isArray(payload.attachments) ? payload.attachments : [];
        activeMailAttachmentDialogState.attachments = attachments;
        renderMailAttachmentList(attachments);
        setMailAttachmentMessage(attachments.length > 0 ? '' : (payload.message || 'Diese Mail enthält keine Anhänge.'), attachments.length > 0 ? '' : 'warning');
    };

    const exportSelectedMailAttachments = async () => {
        if (!activeMailAttachmentDialogState || !mailAttachmentList || mailAttachmentsExportUrl === '') {
            return;
        }
        const mailEntry = activeMailAttachmentDialogState.mailEntry || {};
        const storagePath = (mailEntry?.storagePath || '').trim();
        const indexes = Array.from(mailAttachmentList.querySelectorAll('input[type="checkbox"]:checked'))
            .map((checkbox) => Number(checkbox.dataset.team4allMailAttachmentIndex))
            .filter((index) => Number.isInteger(index) && index >= 0);
        const targetPath = (mailAttachmentTarget?.value || '').trim();
        if (storagePath === '' || indexes.length === 0 || targetPath === '') {
            updateMailAttachmentConfirmState();
            return;
        }

        if (mailAttachmentConfirmButton) {
            mailAttachmentConfirmButton.disabled = true;
        }
        setMailAttachmentMessage('Anhänge werden bereitgestellt...');
        const response = await fetch(mailAttachmentsExportUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                requesttoken: getRequestToken(),
            },
            body: new URLSearchParams({
                storagePath,
                indexes: JSON.stringify(indexes),
                targetPath,
            }).toString(),
        });
        const payload = await parseJsonResponse(response, 'Anhangbereitstellung lieferte keine JSON-Antwort');
        if (!response.ok || !payload?.exported) {
            throw new Error(payload?.message || `Anhänge konnten nicht bereitgestellt werden (${response.status}).`);
        }

        const paths = Array.isArray(payload.paths) ? payload.paths : [];
        setMailAttachmentMessage(`${payload.count || paths.length} Anhang/Anhänge bereitgestellt: ${paths.join(', ')}`, 'success');
        updateMailAttachmentConfirmState();
    };

    const setMailReplyMessage = (message, state = '') => {
        if (!mailReplyMessage) {
            return;
        }
        mailReplyMessage.textContent = message;
        mailReplyMessage.hidden = message === '';
        if (state !== '') {
            mailReplyMessage.dataset.state = state;
        } else {
            mailReplyMessage.removeAttribute('data-state');
        }
    };

    const renderMailReplyAttachments = () => {
        if (!mailReplyAttachmentsList) {
            return;
        }
        mailReplyAttachmentsList.replaceChildren();
        activeMailReplyAttachments.forEach((attachment, index) => {
            const item = document.createElement('li');
            item.className = 'team4all-mail-reply-dialog__attachment';

            const label = document.createElement('span');
            const attachmentName = attachment.label || attachment.name || attachment.path || attachment.file?.name || 'Anhang';
            const attachmentSize = attachment.file instanceof File
                ? attachment.file.size
                : Number(attachment.size || 0);
            label.textContent = attachmentSize > 0
                ? `${attachmentName} (${formatFileSize(attachmentSize)})`
                : attachmentName;
            item.appendChild(label);

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.className = 'team4all-group-dialog__button team4all-group-dialog__button--secondary';
            removeButton.dataset.team4allMailReplyAttachmentRemove = String(index);
            removeButton.textContent = 'Entfernen';
            item.appendChild(removeButton);

            mailReplyAttachmentsList.appendChild(item);
        });
        mailReplyAttachmentsList.hidden = activeMailReplyAttachments.length === 0;
    };

    const resetMailReplyAttachments = () => {
        activeMailReplyAttachments = [];
        if (mailReplyAttachmentFiles) {
            mailReplyAttachmentFiles.value = '';
        }
        renderMailReplyAttachments();
    };

    const validateMailReplyAttachments = () => {
        if (activeMailReplyAttachments.length > 20) {
            throw new Error('Es können höchstens 20 Dateien angehängt werden.');
        }
        const knownTotalBytes = activeMailReplyAttachments.reduce((total, attachment) => {
            const size = attachment.file instanceof File
                ? attachment.file.size
                : Number(attachment.size || 0);
            return total + (Number.isFinite(size) && size > 0 ? size : 0);
        }, 0);
        if (knownTotalBytes > 25 * 1024 * 1024) {
            throw new Error(`Die Anhänge sind insgesamt ${formatFileSize(knownTotalBytes)} groß. Zulässig sind höchstens 25 MB.`);
        }
    };

    const addMailReplyUploadAttachments = (files) => {
        Array.from(files || []).forEach((file) => {
            if (!(file instanceof File)) {
                return;
            }
            const duplicateKey = `upload:${file.name}:${file.size}:${file.lastModified}`;
            if (activeMailReplyAttachments.some((attachment) => attachment.key === duplicateKey)) {
                return;
            }
            activeMailReplyAttachments.push({
                type: 'upload',
                key: duplicateKey,
                file,
                label: file.name,
            });
        });
        renderMailReplyAttachments();
    };

    const normalizePickedFilePath = (selection) => {
        if (typeof selection === 'string') {
            return selection;
        }
        if (selection && typeof selection === 'object') {
            return (selection.path || selection.filePath || selection.filename || selection.name || '').toString();
        }

        return '';
    };

    const addMailReplyNextcloudAttachments = (selection) => {
        const selections = Array.isArray(selection) ? selection : [selection];
        selections.forEach((entry) => {
            const path = normalizePickedFilePath(entry).trim();
            if (path === '') {
                return;
            }
            const key = `nextcloud:${path}`;
            if (activeMailReplyAttachments.some((attachment) => attachment.key === key)) {
                return;
            }
            activeMailReplyAttachments.push({
                type: 'nextcloud',
                key,
                path,
                label: path.split('/').filter(Boolean).pop() || path,
            });
        });
        renderMailReplyAttachments();
    };

    const openMailReplyAttachmentFilePicker = () => {
        const dialogs = window.OC?.dialogs;
        const filepicker = dialogs?.filepicker;
        if (typeof filepicker !== 'function') {
            setMailReplyMessage('Der Nextcloud-Dateiauswahldialog ist nicht verfügbar.', 'warning');
            return;
        }

        try {
            filepicker.call(
                dialogs,
                'Nextcloud-Dateien als Anhang auswählen',
                addMailReplyNextcloudAttachments,
                true,
                undefined,
                true,
                dialogs.FILEPICKER_TYPE_CHOOSE,
                '',
                { allowDirectoryChooser: false }
            );
        } catch (error) {
            console.error(error);
            setMailReplyMessage('Der Nextcloud-Dateiauswahldialog konnte nicht geöffnet werden.', 'error');
        }
    };

    const populateMailReplySelect = (accounts, selectedId = 0) => {
        if (!mailReplySender) {
            return;
        }
        mailReplySender.replaceChildren();
        if (!Array.isArray(accounts) || accounts.length === 0) {
            const option = document.createElement('option');
            option.value = '';
            option.textContent = 'Kein SMTP-Konto eingerichtet';
            mailReplySender.appendChild(option);
            return;
        }
        accounts.forEach((account) => {
            const option = document.createElement('option');
            option.value = String(account?.id || '');
            option.textContent = `${account?.label || account?.emailAddress || 'Mailkonto'} (${account?.emailAddress || 'ohne Adresse'})`;
            mailReplySender.appendChild(option);
        });
        if (selectedId > 0) {
            mailReplySender.value = String(selectedId);
        }
    };

    const populateMailTextBlocks = (blocks) => {
        if (!mailReplyTextBlock) {
            return;
        }
        mailReplyTextBlock.replaceChildren();
        const empty = document.createElement('option');
        empty.value = '';
        empty.textContent = Array.isArray(blocks) && blocks.length > 0 ? 'Textbaustein wählen' : 'Keine Textbausteine vorhanden';
        mailReplyTextBlock.appendChild(empty);
        (Array.isArray(blocks) ? blocks : []).forEach((block) => {
            const option = document.createElement('option');
            option.value = String(block?.id || '');
            option.textContent = block?.title || 'Textbaustein';
            option.dataset.content = block?.content || '';
            mailReplyTextBlock.appendChild(option);
        });
    };

    const appendEmailToContact = async (contactOption, email) => {
        if (contactEmailAppendUrl === '') {
            throw new Error('Kontakt-Mailadresse kann nicht ergänzt werden: Route fehlt.');
        }

        const targetEmail = normalizeEmailAddress(email);
        const targetContactUid = (contactOption?.uid || '').trim();
        if (targetContactUid === '' || targetEmail === '') {
            throw new Error('Kontakt oder Empfänger-Mailadresse fehlt.');
        }

        const response = await fetch(contactEmailAppendUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                requesttoken: getRequestToken(),
            },
            body: new URLSearchParams({
                uid: targetContactUid,
                uri: contactOption?.uri || '',
                addressBookId: contactOption?.addressBookId || '',
                email: targetEmail,
            }).toString(),
        });
        const payload = await parseJsonResponse(response, 'Kontakt-Mailadresse konnte nicht ergänzt werden');
        if (!response.ok || (!payload?.saved && !payload?.alreadyExists)) {
            throw new Error(payload?.message || `Kontakt-Mailadresse konnte nicht ergänzt werden (${response.status}).`);
        }

        const updatedOption = rememberDocumentContactOption({
            ...(contactOption || {}),
            uid: targetContactUid,
            emails: [...emailAddressesFromText(contactOption?.emails || ''), targetEmail].join('\n'),
            email: contactOption?.email || targetEmail,
            label: contactOption?.label || targetContactUid,
        });

        const activeUid = (detailEditors.single?.container?.dataset?.contactUid || '').trim();
        if (activeUid === targetContactUid && detailEditors.single?.container) {
            let originalValue = {};
            try {
                originalValue = JSON.parse(detailEditors.single.container.dataset.originalValue || '{}');
            } catch (error) {
                originalValue = {};
            }
            const mergedEmails = [...emailAddressesFromText(originalValue.emails || ''), targetEmail].join('\n');
            detailEditors.single.container.dataset.originalValue = JSON.stringify({
                ...originalValue,
                emails: mergedEmails,
            });
            renderMailLinks(detailEditors.single.fields.emails, splitMultilineValue(mergedEmails));
        }

        return updatedOption;
    };

    const htmlSnippetToPlainText = (html) => {
        const source = (html || '').toString();
        if (source === '') {
            return '';
        }
        const withLineBreaks = source
            .replace(/<br\s*\/?>/gi, '\n')
            .replace(/<\/(p|div|li|h[1-6])>/gi, '\n')
            .replace(/<li[^>]*>/gi, '- ');
        if (typeof window.DOMParser === 'function') {
            const documentFragment = new window.DOMParser().parseFromString(withLineBreaks, 'text/html');
            return (documentFragment.body.textContent || '').replace(/\u00a0/g, ' ').replace(/\n{3,}/g, '\n\n').trim();
        }
        const textarea = document.createElement('textarea');
        textarea.innerHTML = withLineBreaks.replace(/<[^>]+>/g, '');
        return textarea.value.replace(/\u00a0/g, ' ').replace(/\n{3,}/g, '\n\n').trim();
    };

    const escapeReplyHtml = (value) => String(value || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const plainTextToReplyHtml = (value) => {
        const lines = String(value || '').replace(/\r\n|\r/g, '\n').split('\n');
        const html = [];
        let quoteLines = [];
        const flushQuote = () => {
            if (quoteLines.length === 0) {
                return;
            }
            html.push(`<blockquote>${quoteLines.map((line) => line === '' ? '<div><br></div>' : `<div>${escapeReplyHtml(line)}</div>`).join('')}</blockquote>`);
            quoteLines = [];
        };

        lines.forEach((line) => {
            if (line.startsWith('>')) {
                quoteLines.push(line.replace(/^>\s?/, ''));
                return;
            }
            flushQuote();
            html.push(line === '' ? '<div><br></div>' : `<div>${escapeReplyHtml(line)}</div>`);
        });
        flushQuote();

        return html.join('') || '<div><br></div>';
    };

    const getCurrentDetailBriefanrede = (contactUid = '') => {
        const editor = detailEditors.single;
        if (!editor?.container || (editor.container.dataset.contactUid || '').trim() !== (contactUid || '').trim()) {
            return '';
        }
        if (editor.fields?.briefanrede && 'value' in editor.fields.briefanrede) {
            const value = (editor.fields.briefanrede.value || '').trim();
            if (value !== '') {
                return value;
            }
        }
        try {
            return (JSON.parse(editor.container.dataset.originalValue || '{}')?.briefanrede || '').trim();
        } catch (error) {
            return '';
        }
    };

    const resolveBriefanredeForContact = async (contactUid = '') => {
        const uid = (contactUid || '').trim();
        if (uid === '' || uid === '__unassigned__') {
            return '';
        }
        const activeBriefanrede = getCurrentDetailBriefanrede(uid);
        if (activeBriefanrede !== '') {
            return activeBriefanrede;
        }
        try {
            const meta = await fetchContactMeta(uid);
            return (meta?.briefanrede || '').trim();
        } catch (error) {
            console.error(error);
            return '';
        }
    };

    const buildMailReplyEditorHtml = (briefanrede = '', followingHtml = '') => {
        const greeting = (briefanrede || '').trim();
        const suffix = (followingHtml || '').trim();
        if (greeting === '') {
            return suffix || '<div><br></div>';
        }

        return `<div>${escapeReplyHtml(greeting)}</div><div><br></div><div data-team4all-mail-cursor="true"><br></div>${suffix}`;
    };

    const placeMailReplyCursorAtStart = () => {
        if (!mailReplyEditor) {
            return;
        }
        const cursorNode = mailReplyEditor.querySelector('[data-team4all-mail-cursor="true"]');
        const range = document.createRange();
        const targetNode = cursorNode || mailReplyEditor;
        range.setStart(targetNode, 0);
        range.collapse(true);

        try {
            mailReplyEditor.focus({ preventScroll: true });
        } catch (error) {
            mailReplyEditor.focus();
        }

        const selection = window.getSelection();
        selection?.removeAllRanges();
        selection?.addRange(range);

        // contenteditable can retain the typing format from the previously
        // opened draft even after its HTML has been replaced.
        if (typeof document.queryCommandState === 'function' && document.queryCommandState('bold')) {
            document.execCommand('bold', false, null);
        }
    };

    const allowedReplyColors = new Map([
        ['#111827', '#111827'],
        ['rgb(17, 24, 39)', '#111827'],
        ['#b91c1c', '#b91c1c'],
        ['rgb(185, 28, 28)', '#b91c1c'],
        ['#1d4ed8', '#1d4ed8'],
        ['rgb(29, 78, 216)', '#1d4ed8'],
        ['#ca8a04', '#ca8a04'],
        ['rgb(202, 138, 4)', '#ca8a04'],
    ]);

    const normalizeReplyColor = (value) => {
        const color = String(value || '').trim().toLowerCase();
        return allowedReplyColors.get(color) || '';
    };

    const sanitizeReplyHtmlSource = (source) => {
        const container = document.createElement('template');
        container.innerHTML = String(source || '');
        const serialize = (node) => {
            if (node.nodeType === Node.TEXT_NODE) {
                return escapeReplyHtml(node.textContent || '');
            }
            if (node.nodeType !== Node.ELEMENT_NODE) {
                return '';
            }

            const tag = node.tagName.toLowerCase();
            if (['head', 'script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template'].includes(tag)) {
                return '';
            }
            if (tag === 'img') {
                const src = node.getAttribute('src') || '';
                const alt = escapeReplyHtml(node.getAttribute('alt') || '');
                return /^data:image\/(?:png|jpeg|gif|webp);base64,[A-Za-z0-9+/=\r\n]+$/.test(src)
                    ? `<img src="${escapeReplyHtml(src)}" alt="${alt}" style="max-width:100%;height:auto">`
                    : alt;
            }
            const children = Array.from(node.childNodes).map(serialize).join('');
            if (tag === 'br') {
                return '<br>';
            }
            if (['b', 'strong', 'i', 'em', 'u', 'ul', 'ol', 'li', 'blockquote', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th'].includes(tag)) {
                return `<${tag}>${children}</${tag}>`;
            }
            if (tag === 'div' || tag === 'p' || /^h[1-6]$/.test(tag)) {
                // Paragraphs carry spacing; divs also represent single lines in
                // existing messages and must not acquire paragraph margins.
                return `<${tag}>${children || '<br>'}</${tag}>`;
            }
            if (tag === 'span' || tag === 'font') {
                const color = normalizeReplyColor(node.getAttribute('color') || node.style?.color || '');
                let formatted = children;
                const weight = node.style?.fontWeight || '';
                if (weight === 'bold' || Number.parseInt(weight, 10) >= 600) formatted = `<strong>${formatted}</strong>`;
                if (node.style?.fontStyle === 'italic') formatted = `<em>${formatted}</em>`;
                return color !== '' ? `<span style="color:${color}">${formatted}</span>` : formatted;
            }
            return children;
        };

        return Array.from(container.content.childNodes).map(serialize).join('');
    };

    const replyHtmlSource = (source) => /<[a-z][\s\S]*>/i.test(String(source || ''))
        ? sanitizeReplyHtmlSource(source)
        : plainTextToReplyHtml(source);

    const syncMailReplyPlainBody = () => {
        if (!mailReplyBody || !mailReplyEditor) {
            return;
        }
        mailReplyBody.value = (mailReplyEditor.innerText || '').replace(/\u00a0/g, ' ').trim();
    };

    const expandMailReplyEditor = () => {
        if (!mailReplyEditor) {
            return;
        }
        const field = mailReplyEditor.closest('.team4all-mail-reply-dialog__field');
        if (field instanceof HTMLElement) {
            field.style.width = '100%';
            field.style.maxWidth = 'none';
            field.style.alignItems = 'stretch';
        }
        mailReplyEditor.style.display = 'block';
        mailReplyEditor.style.width = '100%';
        mailReplyEditor.style.minWidth = '100%';
        mailReplyEditor.style.maxWidth = 'none';
        mailReplyEditor.style.minHeight = '300px';
        mailReplyEditor.style.resize = 'none';
        mailReplyEditor.style.boxSizing = 'border-box';
    };

    const insertHtmlIntoMailReplyEditor = (html) => {
        if (!mailReplyEditor) {
            return;
        }
        mailReplyEditor.focus();
        document.execCommand('insertHTML', false, sanitizeReplyHtmlSource(html));
        syncMailReplyPlainBody();
    };

    const applyMailReplyFormat = (format, color = '') => {
        if (!mailReplyEditor) {
            return;
        }
        mailReplyEditor.focus();
        if (format === 'bold') {
            document.execCommand('bold');
        } else if (format === 'italic') {
            document.execCommand('italic');
        } else if (format === 'underline') {
            document.execCommand('underline');
        } else if (format === 'unordered-list') {
            document.execCommand('insertUnorderedList');
        } else if (format === 'ordered-list') {
            document.execCommand('insertOrderedList');
        } else if (format === 'color' && normalizeReplyColor(color) !== '') {
            document.execCommand('foreColor', false, normalizeReplyColor(color));
        }
        syncMailReplyPlainBody();
    };

    const recipientSearches = [];
    const recipientToken = (input) => {
        const value = input.value;
        const caret = input.selectionStart ?? value.length;
        let quoted = false, angle = false, start = 0, end = value.length;
        for (let i = 0; i < value.length; i++) {
            if (value[i] === '"' && (i === 0 || value[i - 1] !== '\\')) quoted = !quoted;
            if (!quoted && value[i] === '<') angle = true;
            if (!quoted && value[i] === '>') angle = false;
            if (!quoted && !angle && /[,;\n]/.test(value[i])) {
                if (i < caret) start = i + 1;
                else { end = i; break; }
            }
        }
        return { start, end, query: value.slice(start, end).trim() };
    };

    [mailReplyTo, mailReplyCc, mailReplyBcc].filter(Boolean).forEach((input) => {
        const popup = document.createElement('div');
        popup.className = 'team4all-mail-recipient__popup';
        popup.hidden = true;
        const list = document.createElement('div');
        list.id = `${input.id}-options`;
        list.setAttribute('role', 'listbox');
        list.setAttribute('aria-label', 'Passende Mailadressen');
        const status = document.createElement('div');
        status.className = 'team4all-mail-recipient__status';
        status.setAttribute('role', 'status');
        const more = document.createElement('button');
        more.type = 'button'; more.textContent = 'Weitere Treffer laden'; more.hidden = true;
        popup.append(list, status, more);
        input.parentElement.append(popup);
        let timer = null, controller = null, revision = 0, contacts = [], choices = [], selected = -1, nextOffset = 0;
        const hide = () => {
            clearTimeout(timer); controller?.abort(); revision++;
            popup.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
        };
        recipientSearches.push({ hide });
        const select = (choice) => {
            const token = recipientToken(input);
            const prefix = input.value.slice(0, token.start);
            const suffix = input.value.slice(token.end);
            const inserted = `${prefix && !/\s$/.test(prefix) ? ' ' : ''}${choice.email}${suffix ? '' : '; '}`;
            input.value = prefix + inserted + suffix;
            input.focus();
            input.setSelectionRange(prefix.length + inserted.length, prefix.length + inserted.length);
            input.dispatchEvent(new Event('input', { bubbles: true }));
            hide();
        };
        const highlight = (index) => {
            selected = index;
            Array.from(list.children).forEach((button, i) => button.setAttribute('aria-selected', String(i === index)));
            const button = list.children[index];
            if (button) {
                input.setAttribute('aria-activedescendant', button.id);
                button.scrollIntoView?.({ block: 'nearest' });
            }
        };
        const render = () => {
            const token = recipientToken(input);
            const words = token.query.toLocaleLowerCase().split(/\s+/).filter(Boolean);
            const existing = new Set(emailAddressesFromText(input.value.slice(0, token.start) + ';' + input.value.slice(token.end)).map(email => email.toLowerCase()));
            const seen = new Set(); choices = [];
            contacts.forEach(contact => {
                const emails = emailAddressesFromText(contact.emails || '');
                emails.forEach(email => {
                    const haystack = [contact.name, contact.firstName, contact.lastName, email].join(' ').toLocaleLowerCase();
                    if (!words.every(word => haystack.includes(word))) return;
                    const key = `${contact.uid}:${email.toLowerCase()}`;
                    if (!existing.has(email.toLowerCase()) && !seen.has(key)) {
                        seen.add(key); choices.push({ name: contact.name || `${contact.firstName || ''} ${contact.lastName || ''}`.trim(), email });
                    }
                });
            });
            choices.sort((a, b) => a.name.localeCompare(b.name) || a.email.localeCompare(b.email));
            list.replaceChildren(); selected = -1; input.removeAttribute('aria-activedescendant');
            choices.forEach((choice, index) => {
                const button = document.createElement('button');
                button.type = 'button'; button.tabIndex = -1; button.id = `${list.id}-${index}`;
                button.className = 'team4all-mail-recipient__option';
                button.setAttribute('role', 'option'); button.setAttribute('aria-selected', 'false');
                const name = document.createElement('span'); name.textContent = choice.name;
                const address = document.createElement('small'); address.textContent = choice.email;
                button.append(name, address);
                button.addEventListener('mousedown', event => event.preventDefault());
                button.addEventListener('click', () => select(choice));
                list.append(button);
            });
        };
        const load = async (append = false) => {
            if (recipientToken(input).query === '') { hide(); return; }
            if (append && more.getAttribute('aria-busy') === 'true') return;
            controller?.abort(); controller = new AbortController();
            const current = ++revision;
            const token = recipientToken(input);
            popup.hidden = false; input.setAttribute('aria-expanded', 'true');
            status.textContent = 'Kontakte werden gesucht …';
            more.setAttribute('aria-busy', 'true');
            if (!append) more.hidden = true;
            try {
                const url = new URL(root.dataset.team4allMailRecipientsUrl, window.location.origin);
                url.searchParams.set('query', token.query);
                url.searchParams.set('offset', String(append ? nextOffset : 0));
                const response = await fetch(url.toString(), { signal: controller.signal, headers: { Accept: 'application/json', requesttoken: getRequestToken() } });
                if (!response.ok) throw new Error('recipient search failed');
                const payload = await response.json();
                if (current !== revision || document.activeElement !== input && !popup.contains(document.activeElement)) return;
                contacts = append ? [...contacts, ...(payload.contacts || [])] : (payload.contacts || []);
                nextOffset = Number(payload.nextOffset) || 0;
                render(); more.hidden = !payload.hasMore; more.setAttribute('aria-busy', 'false');
                status.textContent = choices.length ? '' : 'Keine passenden Mailadressen gefunden.';
            } catch (error) {
                if (current !== revision || error?.name === 'AbortError') return;
                more.setAttribute('aria-busy', 'false');
                status.textContent = 'Kontaktsuche nicht verfügbar. Adressen können direkt eingegeben werden.';
            }
        };
        const schedule = () => {
            if (recipientToken(input).query === '') { hide(); return; }
            clearTimeout(timer); controller?.abort(); revision++;
            render(); more.hidden = true;
            popup.hidden = false; input.setAttribute('aria-expanded', 'true');
            status.textContent = 'Kontakte werden gesucht …';
            timer = setTimeout(() => { void load(); }, 150);
        };
        input.addEventListener('input', schedule);
        input.addEventListener('focus', schedule);
        input.addEventListener('click', schedule);
        input.addEventListener('keyup', event => {
            if (['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) schedule();
        });
        input.addEventListener('keydown', event => {
            if (popup.hidden) return;
            if (event.key === 'Escape') { event.preventDefault(); event.stopPropagation(); hide(); }
            else if (['ArrowDown', 'ArrowUp'].includes(event.key) && choices.length) {
                event.preventDefault(); highlight((selected + (event.key === 'ArrowDown' ? 1 : -1) + choices.length) % choices.length);
            } else if (event.key === 'Enter' && selected >= 0) {
                event.preventDefault(); select(choices[selected]);
            }
        });
        input.parentElement.addEventListener('focusout', event => {
            if (!input.parentElement.contains(event.relatedTarget)) hide();
        });
        more.addEventListener('click', () => { void load(true); });
    });

    const openMailReplyDialog = async (mailEntry, mode = 'reply') => {
        if (!mailReplyDialog || mailReplyDraftUrl === '') {
            return;
        }
        const storagePath = (mailEntry?.storagePath || '').trim();
        if (storagePath === '') {
            window.alert('Für diese Mail ist kein Speicherpfad hinterlegt.');
            return;
        }

        closeMailDialog();
        mailReplyDialog.hidden = false;
        mailReplyDialog.style.display = 'flex';
        setMailReplyMessage('Entwurf wird geladen...');
        if (mailReplySendButton) {
            mailReplySendButton.disabled = true;
        }

        const url = new URL(mailReplyDraftUrl, window.location.origin);
        url.searchParams.set('storagePath', storagePath);
        url.searchParams.set('mode', mode);
        const response = await fetch(url.toString(), { headers: { Accept: 'application/json', requesttoken: getRequestToken() } });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.found) {
            const draftLabel = mode === 'forward' ? 'Weiterleitungsentwurf' : 'Antwortentwurf';
            throw new Error(payload?.message || `${draftLabel} konnte nicht geladen werden (${response.status}).`);
        }

        const draft = payload.draft || {};
        const briefanrede = mode === 'forward' ? '' : await resolveBriefanredeForContact(draft.contactUid || '');
        activeMailReplyState = {
            originalMail: mailEntry,
            draft,
            mode,
        };
        if (mailReplyTitle) {
            mailReplyTitle.textContent = mode === 'forward' ? 'Mail weiterleiten' : 'Mail beantworten';
        }
        populateMailReplySelect(payload.accounts || [], Number(draft.smtpAccountId || 0));
        populateMailTextBlocks(payload.textBlocks || []);
        if (mailReplyTo) {
            mailReplyTo.value = draft.to || '';
        }
        if (mailReplyCc) {
            mailReplyCc.value = draft.cc || '';
        }
        if (mailReplyBcc) {
            mailReplyBcc.value = draft.bcc || '';
        }
        if (mailReplySubject) {
            mailReplySubject.value = draft.subject || '';
        }
        resetMailReplyAttachments();
        if (mode === 'forward') {
            activeMailReplyAttachments = (Array.isArray(draft.forwardAttachments) ? draft.forwardAttachments : []).map((attachment) => ({
                key: `forward:${storagePath}:${attachment.index}`,
                type: 'forward',
                index: Number(attachment.index),
                name: attachment.filename || 'Anhang',
                size: Number(attachment.size || 0),
            }));
            renderMailReplyAttachments();
        }
        if (mailReplyEditor) {
            expandMailReplyEditor();
            mailReplyEditor.innerHTML = buildMailReplyEditorHtml(briefanrede, draft.bodyHtml ? sanitizeReplyHtmlSource(draft.bodyHtml) : plainTextToReplyHtml(draft.body || ''));
            syncMailReplyPlainBody();
            placeMailReplyCursorAtStart();
        } else if (mailReplyBody) {
            mailReplyBody.value = briefanrede !== '' ? `${briefanrede}\n\n\n${draft.body || ''}` : (draft.body || '');
            mailReplyBody.focus();
            const position = briefanrede !== '' ? briefanrede.length + 3 : 0;
            mailReplyBody.setSelectionRange(position, position);
        }
        setMailReplyMessage('');
        window.Team4AllRecipients?.reset();
        mailReplyBaseline = mailReplySnapshot();
        if (mailReplySendButton) {
            mailReplySendButton.disabled = false;
        }
    };

    const openNewMailDialog = async ({ attachCollection = false, recipientGroups = [] } = {}) => {
        if (!mailReplyDialog || mailComposeDraftUrl === '') {
            return;
        }

        const activeContact = getActiveDetailContactOption();
        const contactUid = (activeContact?.uid || '').trim();
        if (contactUid === '' && !recipientGroups.length) {
			if (attachCollection) {
				throw new Error('Bitte zuerst den Empfängerkontakt auswählen.');
			}
            return;
        }
        const recipient = recipientGroups.length ? '' : (activeContact?.email || firstEmailFromText(activeContact?.emails || ''));
        const contactHadEmail = recipientGroups.length > 0 || recipient !== '';
        const briefanrede = recipientGroups.length ? '' : await resolveBriefanredeForContact(contactUid);

        closeMailDialog();
        mailReplyDialog.hidden = false;
        mailReplyDialog.style.display = 'flex';
        setMailReplyMessage('Entwurf wird geladen...');
        if (mailReplySendButton) {
            mailReplySendButton.disabled = true;
        }

        const url = new URL(mailComposeDraftUrl, window.location.origin);
        if (contactUid !== '') {
            url.searchParams.set('contactUid', contactUid);
        }
        const response = await fetch(url.toString(), { headers: { Accept: 'application/json', requesttoken: getRequestToken() } });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.found) {
            throw new Error(payload?.message || `Mailentwurf konnte nicht geladen werden (${response.status}).`);
        }

        const draft = {
            ...(payload.draft || {}),
            to: recipient || payload.draft?.to || '',
            contactUid,
            secondaryContactUid: '',
            private: false,
            composeContactHadEmail: contactHadEmail,
            composeContactOption: activeContact,
        };
        activeMailReplyState = {
            originalMail: null,
            draft,
            mode: 'compose',
        };
        if (mailReplyTitle) {
            mailReplyTitle.textContent = 'Mail schreiben';
        }
        populateMailReplySelect(payload.accounts || [], Number(draft.smtpAccountId || 0));
        populateMailTextBlocks(payload.textBlocks || []);
        if (mailReplyTo) {
            mailReplyTo.value = draft.to || '';
        }
        if (mailReplyCc) {
            mailReplyCc.value = '';
        }
        if (mailReplyBcc) {
            mailReplyBcc.value = '';
        }
        if (mailReplySubject) {
            mailReplySubject.value = '';
        }
        resetMailReplyAttachments();
        if (mailReplyEditor) {
            expandMailReplyEditor();
            mailReplyEditor.innerHTML = buildMailReplyEditorHtml(briefanrede, '');
            syncMailReplyPlainBody();
            placeMailReplyCursorAtStart();
        } else if (mailReplyBody) {
            mailReplyBody.value = briefanrede !== '' ? `${briefanrede}\n\n\n` : '';
            mailReplyBody.focus();
            const position = briefanrede !== '' ? briefanrede.length + 3 : 0;
            mailReplyBody.setSelectionRange(position, position);
        }
        setMailReplyMessage(
            contactHadEmail
                ? ''
                : 'Der ausgewählte Kontakt hat noch keine Mailadresse. Bitte Empfänger eintragen; beim Senden wird diese Adresse dem Kontakt zugeordnet.',
            contactHadEmail ? '' : 'warning'
        );
        window.Team4AllRecipients?.reset(recipientGroups);
        mailReplyBaseline = mailReplySnapshot();
        if (mailReplySendButton) {
            mailReplySendButton.disabled = false;
        }
        if (attachCollection) {
            await prepareCollectionForMail();
        }
    };

    window.Team4AllRecipients?.init({
        compose: recipientGroups => openNewMailDialog({ recipientGroups }),
        dispatchDeleted: payload => removeDeletedDispatch(payload),
        dispatchUpdated: dispatch => {
            currentMails.forEach(mail => {
                if (Number(mail.dispatchId) !== Number(dispatch.id)) return;
                const item = dispatch.items.find(entry => entry.storage_path === mail.storagePath);
                mail.dispatchState = dispatch.state;
                mail.scheduledAt = dispatch.due_at;
                mail.canDeleteDispatch = dispatch.canDelete;
                mail.deliveryStatus = ['scheduled', 'cancelled', 'deleting', 'delete_failed'].includes(dispatch.state) ? dispatch.state : item ? item.state : (dispatch.state !== 'complete' ? 'queued'
                    : dispatch.items.every(entry => entry.state === 'submitted') ? 'submitted' : 'partial');
            });
            renderMails(currentMails, currentMailListKind);
        },
    });

    const insertSelectedMailTextBlock = () => {
        if (!mailReplyTextBlock || (!mailReplyBody && !mailReplyEditor)) {
            return;
        }
        const option = mailReplyTextBlock.selectedOptions[0];
        const content = option?.dataset?.content || '';
        if (content === '') {
            return;
        }
        if (mailReplyEditor) {
            insertHtmlIntoMailReplyEditor(replyHtmlSource(content));
            return;
        }
        const start = mailReplyBody.selectionStart || 0;
        const end = mailReplyBody.selectionEnd || 0;
        const prefix = mailReplyBody.value.slice(0, start);
        const suffix = mailReplyBody.value.slice(end);
        const insertion = htmlSnippetToPlainText(content);
        if (insertion === '') {
            return;
        }
        mailReplyBody.value = `${prefix}${insertion}${suffix}`;
        const nextPosition = prefix.length + insertion.length;
        mailReplyBody.focus();
        mailReplyBody.setSelectionRange(nextPosition, nextPosition);
    };

    const submitMailReply = async () => {
        if (!activeMailReplyState || mailReplySendUrl === '') {
            return;
        }
        const scheduledAt = selectedMailSchedule();
        validateMailReplyAttachments();
        if (mailReplySendButton) {
            mailReplySendButton.disabled = true;
        }
        setMailReplyMessage(scheduledAt ? 'Versandtermin wird gespeichert...' : 'Mail wird gesendet...');
        const draft = activeMailReplyState.draft || {};
        const groupPlan = await window.Team4AllRecipients?.prepare(mailReplyTo?.value || '', scheduledAt);
        if (groupPlan === false) { mailReplySendButton.disabled = false; setMailReplyMessage('Versand abgebrochen.'); return; }
        if (!groupPlan && activeMailReplyState.mode === 'compose' && !draft.composeContactHadEmail) {
            const recipientEmail = emailAddressesFromText(mailReplyTo ? mailReplyTo.value : '')[0] || '';
            if (recipientEmail === '') {
                throw new Error('Bitte eine Empfänger-Mailadresse eintragen. Sie wird dem ausgewählten Kontakt zugeordnet.');
            }
            setMailReplyMessage('Empfängeradresse wird beim Kontakt ergänzt...');
            const updatedOption = await appendEmailToContact(draft.composeContactOption || {}, recipientEmail);
            draft.composeContactHadEmail = true;
            draft.composeContactOption = updatedOption || draft.composeContactOption;
        }
        setMailReplyMessage(scheduledAt ? 'Versandtermin wird gespeichert...' : 'Mail wird gesendet...');
        syncMailReplyPlainBody();
        const bodyHtml = mailReplyEditor ? sanitizeReplyHtmlSource(mailReplyEditor.innerHTML) : '';
        const formData = new FormData();
        formData.append('replyToStoragePath', draft.storagePath || '');
        formData.append('smtpAccountId', mailReplySender ? mailReplySender.value : '');
        formData.append('to', mailReplyTo ? mailReplyTo.value : '');
        formData.append('cc', mailReplyCc ? mailReplyCc.value : '');
        formData.append('bcc', mailReplyBcc ? mailReplyBcc.value : '');
        formData.append('subject', mailReplySubject ? mailReplySubject.value : '');
        formData.append('body', mailReplyBody ? mailReplyBody.value : '');
        formData.append('bodyHtml', bodyHtml);
        formData.append('inReplyTo', draft.inReplyTo || '');
        formData.append('referencesHeader', draft.referencesHeader || '');
        formData.append('contactUid', draft.contactUid || '');
        formData.append('secondaryContactUid', draft.secondaryContactUid || '');
        formData.append('private', draft.private ? '1' : '0');
        formData.append('scheduledAt', scheduledAt);
        formData.append('priority', mailPriority?.value || 'normal');
        if (scheduledAt && !groupPlan) {
            activeMailReplyState.dispatchToken ||= crypto.randomUUID();
            formData.append('dispatchToken', activeMailReplyState.dispatchToken);
        }
        if (groupPlan) { formData.append('recipientGroupIds', JSON.stringify(groupPlan.ids)); formData.append('recipientFingerprint', groupPlan.fingerprint); formData.append('dispatchToken', groupPlan.token); }
        formData.append('mailAttachmentPaths', JSON.stringify(activeMailReplyAttachments
            .filter((attachment) => attachment.type === 'nextcloud' && attachment.path)
            .map((attachment) => attachment.path)));
        formData.append('forwardAttachmentIndexes', JSON.stringify(activeMailReplyAttachments
            .filter((attachment) => attachment.type === 'forward' && Number.isInteger(attachment.index) && attachment.index >= 0)
            .map((attachment) => attachment.index)));
        formData.append('collectionPreparationSelections', JSON.stringify(activeMailReplyAttachments
            .filter((attachment) => attachment.type === 'collection' && attachment.token && Number.isInteger(attachment.index))
            .map((attachment) => ({ token: attachment.token, index: attachment.index }))));
        activeMailReplyAttachments
            .filter((attachment) => attachment.type === 'upload' && attachment.file instanceof File)
            .forEach((attachment) => {
                formData.append('mailAttachmentFiles[]', attachment.file, attachment.file.name);
            });
        const response = await fetch(mailReplySendUrl, {
            method: 'POST',
            headers: {
                requesttoken: getRequestToken(),
            },
            body: formData,
        });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.created) {
            const label = activeMailReplyState.mode === 'compose'
                ? 'Mail'
                : (activeMailReplyState.mode === 'forward' ? 'Weiterleitung' : 'Antwort');
            throw new Error(payload?.message || `${label} konnte nicht archiviert werden (${response.status}).`);
        }
        if (payload.mail) {
            currentMails = [payload.mail, ...currentMails.filter((entry) => getMailKey(entry) !== getMailKey(payload.mail))];
            if (currentMailListKind === 'unassigned' && payload.mail.contactUid === '__unassigned__') {
                unassignedMails = [payload.mail, ...unassignedMails];
                unassignedMailTotal += 1;
            }
            renderMails(currentMails, currentMailListKind);
        }
        if (payload.dispatchId) {
            closeMailReplyDialog();
            await window.Team4AllRecipients?.report(payload.dispatchId);
            return;
        }
        if (!payload.sent) {
            setMailReplyMessage(payload.message || 'Die Mail wurde archiviert, konnte aber nicht versendet werden.', 'error');
            if (mailReplySendButton) {
                mailReplySendButton.disabled = false;
            }
            return;
        }
        closeMailReplyDialog();
    };

    const retryMailDelivery = async (mailEntry) => {
        if (mailRetryUrl === '') {
            return;
        }
        const storagePath = (mailEntry?.storagePath || '').trim();
        if (storagePath === '') {
            throw new Error('Für diese Mail ist kein Speicherpfad hinterlegt.');
        }
        const response = await fetch(mailRetryUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                requesttoken: getRequestToken(),
            },
            body: new URLSearchParams({ storagePath }).toString(),
        });
        const payload = await response.json().catch(() => null);
        if (payload?.mail) {
            if (payload.created) {
                currentMails = [payload.mail, ...currentMails.filter((entry) => getMailKey(entry) !== getMailKey(payload.mail))];
                if (currentMailListKind === 'unassigned' && payload.mail.contactUid === '__unassigned__') {
                    unassignedMails = [payload.mail, ...unassignedMails.filter((entry) => getMailKey(entry) !== getMailKey(payload.mail))];
                    unassignedMailTotal += 1;
                }
            } else {
                updateMailCollections(payload.mail);
            }
            renderMails(currentMails, currentMailListKind);
        }
        if (!response.ok || !payload?.sent || (payload?.duplicated && !payload?.created)) {
            throw new Error(payload?.message || `Erneutes Senden fehlgeschlagen (${response.status}).`);
        }
    };

    const updateMailCollections = (mailEntry) => {
        if (!mailEntry || typeof mailEntry !== 'object') {
            return;
        }

        const mailKey = getMailKey(mailEntry);
        const updateEntry = (entry) => getMailKey(entry) === mailKey ? { ...entry, ...mailEntry } : entry;
        currentMails = currentMails.map(updateEntry);
        unassignedMails = unassignedMails.map(updateEntry);
    };

    const removeDeletedDispatch = payload => {
        const matching = [...currentMails, ...unassignedMails].filter(mail => Number(mail.dispatchId) === Number(payload.dispatchId));
        matching.forEach(removeMailFromCollections);
        if (Number(activeMailDialogState?.mailEntry?.dispatchId) === Number(payload.dispatchId)) closeMailDialog();
        renderMails(currentMails, currentMailListKind);
        void loadCollectionBasket().catch(console.error);
        void loadFavorites().catch(console.error);
    };

    const removeMailFromCollections = (mailEntry) => {
        const mailKey = getMailKey(mailEntry);
        const beforeUnassignedCount = unassignedMails.length;
        currentMails = currentMails.filter((entry) => getMailKey(entry) !== mailKey);
        unassignedMails = unassignedMails.filter((entry) => getMailKey(entry) !== mailKey);
        if (beforeUnassignedCount !== unassignedMails.length && unassignedMailTotal > 0) {
            unassignedMailTotal = Math.max(0, unassignedMailTotal - (beforeUnassignedCount - unassignedMails.length));
        }
    };

    const appendSenderEmailToPrimaryContactIfNeeded = async (contactUid) => {
        if (!activeMailDialogState || contactEmailAppendUrl === '') {
            return;
        }
        if (activeMailDialogState.listKind !== 'imap') {
            return;
        }

        const senderEmail = normalizeEmailAddress(activeMailDialogState.senderEmail || '');
        const targetContactUid = (contactUid || '').trim();
        if (
            senderEmail === ''
            || targetContactUid === ''
            || targetContactUid === '__unassigned__'
            || (activeMailDialogState.senderEmailMatchedContactUid || '').trim() !== ''
        ) {
            return;
        }

        await appendEmailToContact(findDocumentContactOption(targetContactUid) || { uid: targetContactUid }, senderEmail);
    };

    const assignExistingMail = async () => {
        if (!activeMailDialogState || mailAssignUrl === '') {
            return null;
        }

        const mailEntry = activeMailDialogState.mailEntry || {};
        const storagePath = (mailEntry?.storagePath || '').trim();
        if (storagePath === '') {
            throw new Error('Für diese Mail ist kein Speicherpfad hinterlegt.');
        }

        const contactUid = (activeMailDialogState.selectedContactUid || '').trim();
        const secondaryContactUid = (activeMailDialogState.selectedSecondaryContactUid || '').trim();
        const subject = mailDialogSubject ? mailDialogSubject.value : '';
        const note = mailDialogNote ? mailDialogNote.value : '';
        const response = await fetch(mailAssignUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                requesttoken: getRequestToken(),
            },
            body: new URLSearchParams({
                storagePath,
                contactUid,
                secondaryContactUid,
                subject,
                note,
                private: activeMailDialogState.selectedPrivate ? '1' : '0',
            }).toString(),
        });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.assigned) {
            throw new Error(payload?.message || `Mail-Zuordnung fehlgeschlagen (${response.status}).`);
        }

        const assignedMail = payload.mail || {
            ...mailEntry,
            contactUid: contactUid !== '' ? contactUid : '__unassigned__',
            secondaryContactUid,
            subject: subject.trim() || (mailEntry?.subject || 'Ohne Betreff'),
            note: note.trim(),
            private: Boolean(activeMailDialogState.selectedPrivate),
        };
        updateMailCollections(assignedMail);
        if ((mailEntry?.contactUid || '') === '__unassigned__' && contactUid !== '') {
            removeMailFromCollections(mailEntry);
        }
        renderMails(currentMails, currentMailListKind);
        return assignedMail;
    };

    const activateAssignedMailContact = async (contactUid) => {
        if (contactUid === '' || contactUid === '__unassigned__') {
            return;
        }

        try {
            const findTrigger = (source) => Array.from(source.querySelectorAll('.team4all-contact-trigger'))
                .find((trigger) => trigger.getAttribute('data-team4all-detail-uid') === contactUid);
            let trigger = findTrigger(root) || knownContactTriggers.get(contactUid);
            // Resolve contacts outside the loaded list by UID in one request.
            // The server retains the ordinary team and document context.
            if (!trigger) {
                const url = buildContactListRefreshUrl(0, { search: '', includeFilters: false });
                url.searchParams.delete('team4allContactSearch');
                url.searchParams.delete('team4allContactGroups');
                url.searchParams.set('team4allContactUid', contactUid);
                const response = await fetch(url.toString(), {
                    cache: 'no-store',
                    headers: { requesttoken: getRequestToken(), 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!response.ok) {
                    throw new Error('Die Kontaktliste konnte nicht geladen werden.');
                }
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                trigger = findTrigger(page);
                if (!trigger) {
                    throw new Error('Der zugeordnete Kontakt ist nicht mehr verfügbar.');
                }
            }
            await activateTrigger(trigger);
        } catch (error) {
            console.error(error);
            window.alert(`Die Mail wurde gespeichert, aber die Kontaktansicht konnte nicht geöffnet werden: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
        }
    };

    const setMailDialogSavePending = (pending, isImap = false) => {
        mailDialogSavePending = pending;
        mailDialog?.setAttribute('aria-busy', String(pending));
        if (mailDialog) mailDialog.inert = pending;
        if (pending) {
            mailDialogConfirmButton.disabled = true;
            mailSaveProgress = document.createElement('dialog');
            mailSaveProgress.id = 'team4all-mail-save-progress';
            mailSaveProgress.className = 'team4all-mail-save-progress';
            mailSaveProgress.setAttribute('aria-labelledby', 'team4all-mail-save-progress-title');
            mailSaveProgress.setAttribute('aria-describedby', 'team4all-mail-save-progress-copy');
            mailSaveProgress.setAttribute('aria-modal', 'true');
            mailSaveProgress.tabIndex = -1;
            const surface = document.createElement('div');
            surface.className = 'team4all-mail-save-progress__surface';
            const spinner = document.createElement('span');
            spinner.className = 'team4all-mail-save-progress__spinner';
            spinner.setAttribute('aria-hidden', 'true');
            const title = document.createElement('strong');
            title.id = 'team4all-mail-save-progress-title';
            title.setAttribute('role', 'status');
            title.textContent = isImap ? 'Mail wird übernommen …' : 'Mail-Zuordnung wird gespeichert …';
            const copy = document.createElement('p');
            copy.id = 'team4all-mail-save-progress-copy';
            copy.textContent = 'Bitte warten. Bei großen Mails und Anhängen kann dies etwas dauern.';
            surface.append(spinner, title, copy);
            mailSaveProgress.append(surface);
            // Escape must not suggest a server-side cancellation that did not occur.
            mailSaveProgress.addEventListener('cancel', event => event.preventDefault());
            document.body.append(mailSaveProgress);
            if (typeof mailSaveProgress.showModal === 'function') mailSaveProgress.showModal();
            else mailSaveProgress.setAttribute('open', '');
            mailSaveProgress.focus();
        } else {
            if (mailSaveProgress?.open && typeof mailSaveProgress.close === 'function') mailSaveProgress.close();
            mailSaveProgress?.remove();
            mailSaveProgress = null;
            updateMailDialogConfirmState();
            if (mailDialog && !mailDialog.hidden) mailDialogConfirmButton?.focus();
        }
    };

    // Also reject queued/programmatic clicks and keyboard handlers behind the modal.
    document.addEventListener('click', event => {
        if (!mailDialogSavePending) return;
        event.preventDefault();
        event.stopImmediatePropagation();
    }, true);
    document.addEventListener('keydown', event => {
        if (!mailDialogSavePending || event.ctrlKey || event.metaKey) return;
        event.preventDefault();
        event.stopImmediatePropagation();
    }, true);

    const confirmMailDialog = async () => {
        if (!activeMailDialogState || mailDialogSavePending) return;

        const mailEntry = activeMailDialogState.mailEntry || {};
        const contactUid = (activeMailDialogState.selectedContactUid || '').trim();
        const secondaryContactUid = (activeMailDialogState.selectedSecondaryContactUid || '').trim();
        const isImap = activeMailDialogState.listKind === 'imap';
        try {
            // Set synchronously, before the first await: one confirmation, one request.
            setMailDialogSavePending(true, isImap);
            if (isImap) {
                await archiveImapMail(mailEntry, {
                    contactUid,
                    secondaryContactUid,
                    private: Boolean(activeMailDialogState.selectedPrivate),
                    subject: mailDialogSubject ? mailDialogSubject.value : '',
                    note: mailDialogNote ? mailDialogNote.value : '',
                    reloadContact: false,
                });
                try {
                    await appendSenderEmailToPrimaryContactIfNeeded(contactUid);
                } catch (error) {
                    window.alert(`Mail wurde archiviert, aber die Absenderadresse konnte nicht am Kontakt gespeichert werden: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
                }
            } else {
                await assignExistingMail();
            }
            closeMailDialog(true);
            await activateAssignedMailContact(contactUid);
            if (!isImap) void refreshContactList().catch(console.error);
        } finally {
            setMailDialogSavePending(false);
        }
    };

    const appendImapMessagesLoadMoreControl = () => {
        if (currentMailListKind !== 'imap' || !imapMessagesHasMore) {
            return;
        }

        const item = document.createElement('li');
        item.className = 'team4all-document-list__load-more';
        item.setAttribute('aria-live', 'polite');

        const label = document.createElement('span');
        label.textContent = activeImapQuery !== ''
            ? 'Weitere IMAP-Treffer werden geladen...'
            : 'Weitere Mails werden geladen...';

        item.appendChild(label);
        mailsList.appendChild(item);
    };

    const renderMails = (mails, listKind = currentMailListKind || 'archive') => {
        if (!mailsList) {
            return;
        }
        currentMailListKind = listKind;
        const dispatches = new Set();
        currentMails = (Array.isArray(mails) ? [...mails].sort(compareMails) : []).filter(mail => {
            if (!mail.dispatchId) return true;
            if (dispatches.has(mail.dispatchId)) return false;
            dispatches.add(mail.dispatchId); return true;
        });
        updateMailCount();

        if (currentMails.length === 0) {
            const hasActiveImapSearch = currentMailListKind === 'imap'
                && ((activeImapQuery || '').trim() !== '' || (mailsSearch?.value.trim() || '') !== '');
            setVisible(mailsList, false);
            setVisible(mailsEmpty, true);
            if (mailsEmptyTitle) {
                mailsEmptyTitle.textContent = hasActiveImapSearch
                    ? 'Keine Mails gefunden'
                    : (currentMailListKind === 'imap' ? 'Keine IMAP-Mails gefunden' : 'Keine Mails vorhanden');
            }
            if (mailsEmptyCopy) {
                mailsEmptyCopy.textContent = hasActiveImapSearch
                    ? 'Im ausgewählten IMAP-Postfach wurde kein Treffer gefunden.'
                    : (
                        currentMailListKind === 'imap'
                            ? 'Der IMAP-Speicher enthält keine lesbaren Nachrichten.'
                            : 'Zu der aktuellen Auswahl wurden keine Mails gefunden.'
                    );
            }
            return;
        }

        mailsList.replaceChildren();
        activeExpandedMailPreviewItem = null;
        currentMails.forEach((mailEntry) => {
            const item = document.createElement('li');
            item.className = 'team4all-document-list__item team4all-mail-list__item';
            if (mailEntry?.direction === 'outgoing') {
                item.classList.add('team4all-mail-list__item--outgoing');
            }
            if (mailEntry?.deliveryStatus === 'failed') {
                item.classList.add('team4all-mail-list__item--delivery-failed');
            }
            item.dataset.team4allMailKey = getMailKey(mailEntry);
            item.dataset.team4allMailEntry = JSON.stringify(mailEntry || {});
            item.dataset.team4allMailPreview = buildMailPreview(mailEntry);
            item.dataset.team4allMailExpandedPreview = item.dataset.team4allMailPreview;
            item.dataset.team4allMailSearch = buildMailSearchHaystack(mailEntry, getMailSearchBodyPreview(mailEntry));
            const openUrl = typeof mailEntry?.openUrl === 'string' ? mailEntry.openUrl.trim() : '';
            if (openUrl !== '' && currentMailListKind !== 'imap') {
                item.dataset.team4allMailOpenUrl = openUrl;
            }

            const bulletButton = document.createElement('button');
            bulletButton.type = 'button';
            bulletButton.className = 'team4all-document-list__bullet';
            bulletButton.setAttribute('aria-label', 'Mail verwalten');
            bulletButton.dataset.team4allMailManage = 'true';
            bulletButton.dataset.team4allMailEntry = JSON.stringify(mailEntry || {});
            const controls = document.createElement('span');
            controls.className = 'team4all-document-list__controls';
            controls.append(bulletButton, createFavoriteButton(mailEntry));
            item.appendChild(controls);

            const date = document.createElement('span');
            date.className = 'team4all-document-list__date team4all-mail-list__date';
            const mailDate = mailEntry?.mailDate || mailEntry?.date || '';
            date.textContent = formatDocumentDate(mailDate);
            const mailTime = formatMailTime(mailDate);
            if (mailTime !== '') {
                date.append(document.createElement('br'), document.createTextNode(mailTime));
            }
            item.appendChild(date);

            const main = document.createElement('span');
            main.className = 'team4all-document-list__label team4all-mail-list__main';
            const subject = document.createElement('strong');
            subject.textContent = (mailEntry?.subject || 'Ohne Betreff').trim() || 'Ohne Betreff';
            const from = document.createElement('small');
            from.textContent = mailEntry?.from ? `Von: ${mailEntry.from}` : '';
            main.append(subject, from);
            if (mailEntry.dispatchId && window.Team4AllRecipients) {
                const receipt = document.createElement('button'); receipt.type = 'button'; receipt.textContent = 'Versandnachweis';
                receipt.addEventListener('click', event => { event.stopPropagation(); void window.Team4AllRecipients.report(mailEntry.dispatchId).catch(error => window.alert(error.message)); });
                main.append(receipt);
            }
            item.appendChild(main);

            if (mailEntry?.deliveryStatus === 'failed') {
                const failedMarker = document.createElement('span');
                failedMarker.className = 'team4all-mail-list__delivery-marker';
                failedMarker.textContent = '●';
                failedMarker.title = mailEntry?.deliveryError || 'Ausgehende Mail konnte nicht versendet werden';
                item.appendChild(failedMarker);
            } else if (mailEntry?.direction === 'outgoing' && mailEntry?.deliveryStatus === 'submitted' && mailEntry?.deliveryError) {
                item.title = `An SMTP übergeben: ${mailEntry.deliveryError}`;
            }
            if (mailEntry?.private) {
                const privateMarker = document.createElement('span');
                privateMarker.className = 'team4all-document-list__private';
                privateMarker.textContent = '●';
                privateMarker.title = 'Private Mail';
                privateMarker.setAttribute('aria-label', 'Private Mail');
                item.appendChild(privateMarker);
            }

            const actions = document.createElement('span');
            actions.className = 'team4all-document-list__assignment team4all-mail-list__actions';
            if (currentMailListKind === 'imap') {
                actions.textContent = 'IMAP';
            } else if (mailEntry?.dispatchId && ['scheduled', 'queued', 'sending', 'uncertain', 'partial', 'blocked', 'cancelled', 'deleting', 'delete_failed'].includes(mailEntry.deliveryStatus)) {
                actions.textContent = { scheduled: 'terminiert', deleting: 'Löschung läuft', delete_failed: 'Löschung wiederholen', queued: 'wartet', sending: 'Versand läuft', uncertain: 'Ausgang unklar', partial: 'Nachweis prüfen', blocked: 'angehalten', cancelled: 'zurückgenommen' }[mailEntry.deliveryStatus];
            } else if (mailEntry?.direction === 'outgoing' && mailEntry?.deliveryStatus === 'failed') {
                actions.textContent = 'Fehler';
            } else if (mailEntry?.direction === 'outgoing' && mailEntry?.deliveryStatus === 'submitted') {
                actions.textContent = 'eingeliefert';
            } else if (mailEntry?.direction === 'outgoing') {
                actions.textContent = 'gesendet';
            } else {
                actions.textContent = mailEntry?.sourceType === 'imap' ? 'IMAP' : 'Datei';
            }
            if (mailEntry.deliveryStatus === 'scheduled' && mailEntry.scheduledAt) {
                actions.title = 'Versandtermin: ' + new Date(Number(mailEntry.scheduledAt) * 1000).toLocaleString();
            }
            if (mailEntry.canDeleteDispatch && currentMailListKind !== 'imap') {
                const remove = document.createElement('button');
                remove.type = 'button'; remove.textContent = 'löschen';
                remove.title = 'Unversendete Mail einschließlich Versandauftrag vollständig löschen';
                remove.addEventListener('click', event => {
                    event.stopPropagation();
                    void deleteArchivedMail(mailEntry).catch(error => window.alert(error.message));
                });
                actions.append(document.createElement('br'), remove);
            }
            item.appendChild(actions);
            mailsList.appendChild(item);
        });

        appendImapMessagesLoadMoreControl();
        applyMailsSearch();
        if (favoriteFilters.mail && currentMailListKind === 'unassigned') {
            void loadRemainingUnassignedFavoriteMails();
        }
        if (currentMailListKind === 'imap') {
            window.requestAnimationFrame(maybeLoadMoreImapMessagesOnScroll);
        }
    };

    const buildMailPreview = (mailEntry) => {
        const lines = [
            mailEntry?.subject ? `Betreff: ${mailEntry.subject}` : '',
            mailEntry?.from ? `Von: ${mailEntry.from}` : '',
            mailEntry?.to ? `An: ${mailEntry.to}` : '',
            (mailEntry?.mailDate || mailEntry?.date) ? `Datum: ${formatDocumentDate(mailEntry.mailDate || mailEntry.date)}` : '',
            mailEntry?.deliveryStatus === 'failed' ? `Versandfehler: ${mailEntry.deliveryError || 'Unbekannter Fehler'}` : '',
            mailEntry?.deliveryStatus === 'submitted' ? `SMTP: ${mailEntry.deliveryError || 'an Mailserver übergeben'}` : '',
            mailEntry?.sourceType ? `Quelle: ${mailEntry.sourceType === 'imap' ? 'IMAP' : 'Dateispeicher'}` : '',
            '',
            mailEntry?.preview || '',
        ].filter((line, index) => line !== '' || index === 6);
        const preview = lines.join('\n').trim();
        return preview.length > 4500 ? `${preview.slice(0, 4500)}\n\n...` : preview;
    };

    const buildExpandedMailPreview = (headerPreview, bodyPreview) => {
        const body = (bodyPreview || '').trim();
        if (body === '') {
            return `${headerPreview}\n\nKein lesbarer Mailtext gefunden.`.trim();
        }

        return `${headerPreview}\n\n${body}`.trim();
    };

    const clearExpandedMailPreview = (exceptItem = null) => {
        if (activeExpandedMailPreviewItem && activeExpandedMailPreviewItem !== exceptItem) {
            activeExpandedMailPreviewItem.classList.remove('team4all-mail-list__item--expanded');
        }
        if (exceptItem === null) {
            activeExpandedMailPreviewItem = null;
        }
    };

    const showExpandedMailPreview = async (item) => {
        if (!item || item.closest('[data-team4all-mail-manage="true"]')) {
            return;
        }

        const headerPreview = (item.dataset.team4allMailPreview || '').trim();
        clearExpandedMailPreview(item);
        activeExpandedMailPreviewItem = item;
        item.classList.add('team4all-mail-list__item--expanded');

        const cachedBody = item.dataset.team4allMailBodyPreview || '';
        if (cachedBody !== '') {
            item.dataset.team4allMailExpandedPreview = buildExpandedMailPreview(headerPreview, cachedBody);
            return;
        }

        const rawEntry = item.dataset.team4allMailEntry || '{}';
        let mailEntry = {};
        try {
            mailEntry = JSON.parse(rawEntry);
        } catch (error) {
            mailEntry = {};
        }

        const localPreview = (mailEntry?.preview || '').trim();
        if (localPreview !== '') {
            item.dataset.team4allMailBodyPreview = localPreview;
            item.dataset.team4allMailExpandedPreview = buildExpandedMailPreview(headerPreview, localPreview);
            mailSearchPreviewCache.set(getMailSearchPreviewCacheKey(mailEntry), localPreview);
            item.dataset.team4allMailSearch = buildMailSearchHaystack(mailEntry, localPreview);
            return;
        }

        const storagePath = (mailEntry?.storagePath || '').trim();
        if (storagePath === '' || mailPreviewUrl === '') {
            item.dataset.team4allMailExpandedPreview = buildExpandedMailPreview(headerPreview, '');
            return;
        }

        item.dataset.team4allMailExpandedPreview = `${headerPreview}\n\nMailinhalt wird geladen...`.trim();
        try {
            const url = new URL(mailPreviewUrl, window.location.origin);
            url.searchParams.set('storagePath', storagePath);
            url.searchParams.set('lines', '20');
            const response = await fetch(url.toString(), { headers: { Accept: 'application/json', requesttoken: getRequestToken() } });
            const payload = await response.json();
            const bodyPreview = (payload?.preview || payload?.message || '').trim();
            item.dataset.team4allMailBodyPreview = bodyPreview !== '' ? bodyPreview : 'Kein lesbarer Mailtext gefunden.';
            item.dataset.team4allMailExpandedPreview = buildExpandedMailPreview(headerPreview, item.dataset.team4allMailBodyPreview);
            mailSearchPreviewCache.set(getMailSearchPreviewCacheKey(mailEntry), item.dataset.team4allMailBodyPreview);
            item.dataset.team4allMailSearch = buildMailSearchHaystack(mailEntry, item.dataset.team4allMailBodyPreview);
        } catch (error) {
            console.error(error);
            item.dataset.team4allMailBodyPreview = 'Mailinhalt konnte nicht geladen werden.';
            item.dataset.team4allMailExpandedPreview = buildExpandedMailPreview(headerPreview, item.dataset.team4allMailBodyPreview);
        }
    };

    const loadImapAccounts = async () => {
        if (!imapAccountSelect || imapAccountsUrl === '') {
            return;
        }
        try {
            const response = await fetch(imapAccountsUrl, { headers: { Accept: 'application/json', requesttoken: getRequestToken() } });
            const payload = await response.json();
            imapAccounts = Array.isArray(payload?.accounts) ? payload.accounts : [];
            imapAccountSelect.replaceChildren();
            if (imapAccounts.length === 0) {
                const option = document.createElement('option');
                option.value = '';
                option.textContent = 'Kein IMAP-Speicher';
                imapAccountSelect.appendChild(option);
                return;
            }
            imapAccounts.forEach((account) => {
                const option = document.createElement('option');
                option.value = `${account.id || ''}`;
                option.textContent = account.label || account.username || account.host || `Konto ${account.id}`;
                imapAccountSelect.appendChild(option);
            });
        } catch (error) {
            console.error(error);
            showMailMessage('IMAP-Konten konnten nicht geladen werden.', true);
        }
    };

    const loadImapMessages = async (reset = true) => {
        const accountId = imapAccountSelect?.value || '';
        if (accountId === '' || imapMessagesUrl === '') {
            showMailMessage('Bitte zuerst in den persönlichen Einstellungen einen IMAP-Speicher anlegen.', true);
            return;
        }
        if (imapMessagesLoading) {
            if (reset) {
                pendingImapMessagesReset = true;
            }
            return;
        }
        if (reset) {
            activeImapMessagesRequestId += 1;
            pendingImapMessagesReset = false;
            imapMessagesOffset = 0;
            imapMessageTotal = 0;
            imapMailboxTotal = 0;
            imapMailboxTotalKnown = false;
            imapMessagesHasMore = false;
            renderMails([], 'imap');
        } else if (!imapMessagesHasMore) {
            return;
        }

        const requestId = activeImapMessagesRequestId;
        const offset = reset ? 0 : imapMessagesOffset;
        const query = mailsSearch ? mailsSearch.value.trim() : '';
        imapMessagesLoading = true;
        showMailMessage(query !== ''
            ? (reset ? 'IMAP-Suche läuft...' : 'Weitere IMAP-Treffer werden geladen...')
            : (reset ? 'IMAP wird aktualisiert...' : 'Weitere IMAP-Mails werden geladen...'));
        if (imapRefreshButton && reset) {
            imapRefreshButton.disabled = true;
        }
        try {
            const url = new URL(imapMessagesUrl, window.location.origin);
            url.searchParams.set('accountId', accountId);
            url.searchParams.set('offset', `${offset}`);
            url.searchParams.set('limit', `${imapMessagePageSize}`);
            if (query !== '') {
                url.searchParams.set('query', query);
            }
            const response = await fetch(url.toString(), { headers: { Accept: 'application/json', requesttoken: getRequestToken() } });
            const payload = await response.json();
            if (!response.ok || !payload?.found) {
                throw new Error(payload?.message || `IMAP-Aktualisierung fehlgeschlagen (${response.status})`);
            }
            if (requestId !== activeImapMessagesRequestId || (imapAccountSelect?.value || '') !== accountId || (mailsSearch?.value.trim() || '') !== query) {
                return;
            }

            const loadedMessages = Array.isArray(payload.messages) ? payload.messages : [];
            const messagesByKey = new Map();
            (reset ? [] : currentMails).forEach((mailEntry) => {
                messagesByKey.set(getMailKey(mailEntry), mailEntry);
            });
            loadedMessages.forEach((mailEntry) => {
                messagesByKey.set(getMailKey(mailEntry), mailEntry);
            });

            imapMessagesOffset = Number.isFinite(Number(payload?.nextOffset))
                ? Math.max(offset, Number(payload.nextOffset))
                : offset + loadedMessages.length;
            imapMessageTotal = Number.isFinite(Number(payload?.total))
                ? Math.max(loadedMessages.length, Number(payload.total))
                : imapMessagesOffset;
            imapMailboxTotal = Number.isFinite(Number(payload?.mailboxTotal))
                ? Math.max(0, Number(payload.mailboxTotal))
                : imapMessageTotal;
            imapMailboxTotalKnown = true;
            imapMessagesHasMore = Boolean(payload?.hasMore) && imapMessagesOffset < imapMessageTotal;
            activeImapQuery = query;
            renderMails(Array.from(messagesByKey.values()), 'imap');
            showMailMessage('');
        } catch (error) {
            console.error(error);
            showMailMessage(error instanceof Error ? error.message : 'IMAP-Aktualisierung fehlgeschlagen.', true);
        } finally {
            if (requestId === activeImapMessagesRequestId) {
                imapMessagesLoading = false;
            }
            if (imapRefreshButton && reset) {
                imapRefreshButton.disabled = false;
            }
            if (requestId === activeImapMessagesRequestId && pendingImapMessagesReset) {
                pendingImapMessagesReset = false;
                window.setTimeout(() => {
                    void loadImapMessages(true);
                }, 0);
            }
        }
    };

    const maybeLoadMoreImapMessagesOnScroll = () => {
        if (!mailsPanel || currentMailListKind !== 'imap' || !imapMessagesHasMore || imapMessagesLoading) {
            return;
        }

        const remainingScroll = mailsPanel.scrollHeight - mailsPanel.scrollTop - mailsPanel.clientHeight;
        if (remainingScroll <= 120) {
            void loadImapMessages(false);
        }
    };

    const normalizeMailContactUids = (contactUids) => Array.from(new Set(
        (Array.isArray(contactUids) ? contactUids : [contactUids])
            .map((contactUid) => typeof contactUid === 'string' ? contactUid.trim() : '')
            .filter((contactUid) => contactUid !== '')
    ));

    const getMailReloadContactUids = (...assignedContactUids) => {
        const assignedUids = normalizeMailContactUids(assignedContactUids);
        return assignedUids.some((contactUid) => activeMailContactUids.includes(contactUid))
            ? [...activeMailContactUids]
            : assignedUids;
    };

    const loadContactMails = async (contactUids) => {
        const requestedContactUids = normalizeMailContactUids(contactUids);
        activeMailContactUids = requestedContactUids;
        activeMailContactUid = requestedContactUids[0] || '';
        if (activeMailContactUid === '' || contactMailsUrl === '') {
            renderMails([], 'archive');
            return;
        }
        const requestKey = JSON.stringify(requestedContactUids);
        try {
            const url = new URL(contactMailsUrl, window.location.origin);
            url.searchParams.set('contactUid', activeMailContactUid);
            url.searchParams.set('contactUids', requestKey);
            const response = await fetch(url.toString(), { headers: { Accept: 'application/json', requesttoken: getRequestToken() } });
            const payload = await response.json();
            if (JSON.stringify(activeMailContactUids) !== requestKey) {
                return;
            }
            renderMails(Array.isArray(payload?.mails) ? payload.mails : [], 'archive');
        } catch (error) {
            console.error(error);
            if (JSON.stringify(activeMailContactUids) === requestKey) {
                renderMails([], 'archive');
            }
        }
    };

    const showUnassignedMails = async (event = null) => {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        if (unassignedMails.length > 0) {
            renderMails(unassignedMails, 'unassigned');
            return;
        }
        if (unassignedMailsUrl === '') {
            renderMails([], 'unassigned');
            return;
        }
        try {
            const response = await fetch(unassignedMailsUrl, { headers: { Accept: 'application/json', requesttoken: getRequestToken() } });
            const payload = await response.json();
            unassignedMails = Array.isArray(payload?.mails) ? payload.mails : [];
            unassignedMailTotal = Number.isFinite(Number(payload?.total)) ? Number(payload.total) : unassignedMails.length;
            renderMails(unassignedMails, 'unassigned');
        } catch (error) {
            console.error(error);
            renderMails([], 'unassigned');
        }
    };

    const archiveImapMail = async (mailEntry, options = {}) => {
        const contactUid = (options.contactUid || activeMailContactUid || (detailEditors.single?.container?.dataset?.contactUid || '')).trim();
        if (contactUid === '') {
            window.alert('Bitte zuerst links einen Kontakt auswählen.');
            return null;
        }
        const body = new URLSearchParams({
            accountId: `${mailEntry?.accountId || imapAccountSelect?.value || ''}`,
            uid: `${mailEntry?.uid || ''}`,
            contactUid,
            secondaryContactUid: `${options.secondaryContactUid || ''}`,
            subject: options.subject || '',
            note: options.note || '',
            private: Boolean(options.private) ? '1' : '0',
        });
        const response = await fetch(imapArchiveUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                requesttoken: getRequestToken(),
            },
            body: body.toString(),
        });
        const payload = await parseJsonResponse(response, 'IMAP-Archivierung lieferte keine JSON-Antwort');
        if (!response.ok || !payload?.created) {
            throw new Error(payload?.message || 'Mail konnte nicht archiviert werden.');
        }
        if (payload?.sourceMovedToTrash === false) {
            window.alert(payload?.message || 'Die Mail wurde archiviert, verbleibt aber im Herkunftspostfach.');
        } else {
            currentMails = currentMails.filter((entry) => getMailKey(entry) !== getMailKey(mailEntry));
            adjustImapPaginationAfterRemoval();
            renderMails(currentMails, currentMailListKind);
        }
        if (options.reloadContact !== false) {
            await loadContactMails(getMailReloadContactUids(contactUid, options.secondaryContactUid));
        }
        return payload.mail || null;
    };

    const deleteImapMail = async (mailEntry) => {
        if (!window.confirm('Diese Mail wirklich in den Papierkorb des IMAP-Postfachs verschieben?')) {
            return;
        }
        const body = new URLSearchParams({
            accountId: `${mailEntry?.accountId || imapAccountSelect?.value || ''}`,
            uid: `${mailEntry?.uid || ''}`,
        });
        const response = await fetch(imapDeleteUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                requesttoken: getRequestToken(),
            },
            body: body.toString(),
        });
        const payload = await parseJsonResponse(response, 'Die Papierkorb-Aktion lieferte keine JSON-Antwort');
        if (!response.ok || !payload?.deleted) {
            throw new Error(payload?.message || 'Die Mail konnte nicht in den Papierkorb verschoben werden.');
        }
        currentMails = currentMails.filter((entry) => getMailKey(entry) !== getMailKey(mailEntry));
        adjustImapPaginationAfterRemoval();
        renderMails(currentMails, currentMailListKind);
    };

    const moveImapMail = async (mailEntry) => {
        if (!mailDialogMoveTarget || imapMoveUrl === '') {
            throw new Error('IMAP-Verschiebung ist nicht verfügbar.');
        }
        const sourceAccountId = `${mailEntry?.accountId || imapAccountSelect?.value || ''}`.trim();
        const targetAccountId = (mailDialogMoveTarget.value || '').trim();
        const targetLabel = mailDialogMoveTarget.selectedOptions[0]?.textContent || 'das Zielpostfach';
        if (sourceAccountId === '' || targetAccountId === '' || `${mailEntry?.uid || ''}`.trim() === '') {
            throw new Error('Quellpostfach, Zielpostfach oder Mail-UID fehlt.');
        }
        if (!window.confirm(`Diese Mail wirklich nach "${targetLabel}" verschieben?`)) {
            return;
        }

        const response = await fetch(imapMoveUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                requesttoken: getRequestToken(),
            },
            body: new URLSearchParams({
                sourceAccountId,
                targetAccountId,
                uid: `${mailEntry.uid || ''}`,
            }).toString(),
        });
        const payload = await parseJsonResponse(response, 'IMAP-Verschiebung lieferte keine JSON-Antwort');
        if (!response.ok || !payload?.moved) {
            throw new Error(payload?.message || 'Mail konnte nicht verschoben werden.');
        }

        currentMails = currentMails.filter((entry) => getMailKey(entry) !== getMailKey(mailEntry));
        adjustImapPaginationAfterRemoval();
        renderMails(currentMails, currentMailListKind);
        showMailMessage(`Mail wurde nach "${targetLabel}" verschoben.`);
    };

    const deleteArchivedMail = async (mailEntry) => {
        const candidates = buildTemplateRouteCandidates(mailArchivedDeleteUrl, [
            '/apps/team4all/mail/archive/delete',
        ]);
        if (candidates.length === 0) {
            throw new Error('Der Löschendpunkt für archivierte Mails ist nicht verfügbar.');
        }
        const confirmation = mailEntry?.dispatchId
            ? 'Diese unversendete Mail samt Versandauftrag, zugehörigen Einzelmails und Archivdateien vollständig löschen? Sie wird dann nicht mehr versandt.'
            : 'Diese archivierte Mail wirklich aus dem Team4All-Dateispeicher löschen?';
        if (!window.confirm(confirmation)) {
            return false;
        }
        const storagePath = (mailEntry?.storagePath || '').trim();
        if (storagePath === '') {
            throw new Error('Für diese Mail ist kein Speicherpfad hinterlegt.');
        }

        const requestBody = new URLSearchParams({ storagePath }).toString();
        let payload = null;
        let lastStatus = 0;
        let lastMessage = '';
        for (const url of candidates) {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    requesttoken: getRequestToken(),
                },
                body: requestBody,
            });
            let responsePayload = null;
            try {
                responsePayload = await parseJsonResponse(response, 'Archiv-Löschung lieferte keine JSON-Antwort');
            } catch (error) {
                lastStatus = response.status;
                lastMessage = error instanceof Error ? error.message : 'Archiv-Löschung lieferte keine JSON-Antwort.';
                if (response.status === 404) {
                    continue;
                }
                break;
            }
            if (response.ok && responsePayload?.deleted) {
                payload = responsePayload;
                break;
            }

            lastStatus = response.status;
            lastMessage = responsePayload?.message || '';
            if (response.status !== 404) {
                break;
            }
        }

        if (!payload?.deleted) {
            throw new Error(lastMessage || `Archivierte Mail konnte nicht gelöscht werden (${lastStatus || 404}).`);
        }
        if (payload.dispatchId) removeDeletedDispatch(payload);
        else removeMailFromCollections(mailEntry);
        renderMails(currentMails, currentMailListKind);
        return true;
    };

    const applySearch = () => {
        if (!search) {
            return;
        }

        const query = search.value.trim().toLowerCase();
        const groups = Array.from(root.querySelectorAll('.team4all-contact-group'));
        const hasActiveGroupFilters = activeFilterGroups.size > 0;

        groups.forEach((group) => {
            const leaderItem = group.querySelector('.team4all-contact-group__header[data-team4all-contact-search]');
            const memberItems = Array.from(group.querySelectorAll('.team4all-contact-item[data-team4all-contact-search]'));
            const leaderMatches = leaderItem
                ? (
                    (query === '' || ((leaderItem.getAttribute('data-team4all-contact-search') || '').toLowerCase().includes(query)))
                    && (
                        !hasActiveGroupFilters
                        || readContactGroups(leaderItem).some((groupName) => activeFilterGroups.has(groupName))
                    )
                )
                : false;
            let hasVisibleItems = false;
            let hasVisibleMembers = false;

            memberItems.forEach((item) => {
                const haystack = (item.getAttribute('data-team4all-contact-search') || '').toLowerCase();
                const visible = (query === '' || haystack.includes(query))
                    && (
                        !hasActiveGroupFilters
                        || readContactGroups(item).some((groupName) => activeFilterGroups.has(groupName))
                    );
                setVisible(item, visible);

                if (visible) {
                    hasVisibleItems = true;
                    hasVisibleMembers = true;
                }
            });

            if (leaderItem) {
                const showLeader = leaderMatches || hasVisibleMembers || (query === '' && !hasActiveGroupFilters);
                setVisible(leaderItem, showLeader);
                if (showLeader) {
                    hasVisibleItems = true;
                }
            }

            const placeholder = group.querySelector('.team4all-contact-placeholder');
            if (placeholder) {
                setVisible(placeholder, query === '' && !hasActiveGroupFilters);
                if (query === '' && !hasActiveGroupFilters) {
                    hasVisibleItems = true;
                }
            }

            setVisible(group, hasVisibleItems);
        });
    };

    const buildContactListRefreshUrl = (offset = 0, config = {}) => {
        const refreshUrl = new URL(contactListRefreshUrl, window.location.origin);
        refreshUrl.searchParams.set('team4allRefresh', String(Date.now()));
        refreshUrl.searchParams.set('team4allContactsOffset', `${Math.max(0, Number(offset) || 0)}`);
        refreshUrl.searchParams.set('team4allContactsLimit', `${contactPageSize}`);
        const searchValue = typeof config.search === 'string'
            ? config.search.trim()
            : (search ? search.value.trim() : '');
        if (searchValue !== '') {
            refreshUrl.searchParams.set('team4allContactSearch', searchValue);
        }
        if (config.includeFilters !== false && activeFilterGroups.size > 0) {
            refreshUrl.searchParams.set('team4allContactGroups', Array.from(activeFilterGroups).join(','));
        }

        return refreshUrl;
    };

    function getContactLoadMoreTrigger() {
        return contactList ? contactList.querySelector('[data-team4all-contacts-load-more]') : null;
    }

    function maybeLoadMoreContactsOnScroll() {
        if (!contactList || contactLoadMoreInProgress) {
            return;
        }

        const trigger = getContactLoadMoreTrigger();
        if (!trigger) {
            return;
        }

        const remainingScroll = contactList.scrollHeight - contactList.scrollTop - contactList.clientHeight;
        if (remainingScroll <= 80) {
            void loadMoreContacts(trigger);
        }
    }

    const applyRefreshedContactList = (refreshedContactList, append = false) => {
        if (!append) {
            contactList.replaceChildren(...Array.from(refreshedContactList.childNodes).map((node) => node.cloneNode(true)));
            applySearch();
            window.requestAnimationFrame(maybeLoadMoreContactsOnScroll);
            return;
        }

        const currentGroups = contactList.querySelector('.team4all-contact-groups');
        const refreshedGroups = refreshedContactList.querySelector('.team4all-contact-groups');
        if (!currentGroups || !refreshedGroups) {
            contactList.replaceChildren(...Array.from(refreshedContactList.childNodes).map((node) => node.cloneNode(true)));
            applySearch();
            window.requestAnimationFrame(maybeLoadMoreContactsOnScroll);
            return;
        }

        const contactIdentity = (trigger) => {
            if (!(trigger instanceof Element)) {
                return '';
            }
            const uid = (trigger.getAttribute('data-team4all-detail-uid') || '').trim();
            const uri = (trigger.getAttribute('data-team4all-detail-uri') || '').trim();
            const addressBookId = (trigger.getAttribute('data-team4all-detail-address-book-id') || '').trim();
            return `${addressBookId}\u0000${uri !== '' ? `uri:${uri}` : `uid:${uid}`}`;
        };
        const syncMemberModes = (group) => {
            const hasLeader = group.querySelector(':scope > .team4all-contact-trigger--header') !== null;
            const items = group.querySelector(':scope > .team4all-contact-items');
            if (!items) {
                return;
            }
            items.classList.toggle('team4all-contact-items--indented', hasLeader);
            items.querySelectorAll(':scope > li > .team4all-contact-trigger').forEach((trigger) => {
                trigger.setAttribute('data-team4all-note-mode', hasLeader ? 'member' : 'single');
                trigger.setAttribute('data-team4all-detail-mode', hasLeader ? 'member' : 'single');
            });
        };
        const mergeCompanyGroup = (currentGroup, incomingGroup) => {
            const currentHeader = currentGroup.querySelector(':scope > .team4all-contact-group__header');
            const incomingHeader = incomingGroup.querySelector(':scope > .team4all-contact-group__header');
            const currentLeader = currentHeader?.matches('.team4all-contact-trigger--header') === true;
            const incomingLeader = incomingHeader?.matches('.team4all-contact-trigger--header') === true;
            const incomingManualLeader = incomingHeader?.getAttribute('data-team4all-leader-manual') === '1';
            const currentManualLeader = currentHeader?.getAttribute('data-team4all-leader-manual') === '1';
            if (incomingHeader && ((!currentLeader && incomingLeader) || (incomingManualLeader && !currentManualLeader))) {
                currentHeader?.replaceWith(incomingHeader.cloneNode(true));
            }

            let currentItems = currentGroup.querySelector(':scope > .team4all-contact-items');
            const incomingItems = incomingGroup.querySelector(':scope > .team4all-contact-items');
            if (incomingItems) {
                if (!currentItems) {
                    currentItems = incomingItems.cloneNode(false);
                    currentGroup.appendChild(currentItems);
                }
                const knownContacts = new Set(Array.from(currentItems.querySelectorAll(':scope > li > .team4all-contact-trigger')).map(contactIdentity));
                incomingItems.querySelectorAll(':scope > li').forEach((item) => {
                    const identity = contactIdentity(item.querySelector(':scope > .team4all-contact-trigger'));
                    if (identity === '' || knownContacts.has(identity)) {
                        return;
                    }
                    knownContacts.add(identity);
                    currentItems.appendChild(item.cloneNode(true));
                });
            }
            syncMemberModes(currentGroup);
        };

        contactList.querySelector('.team4all-contact-list__load-more')?.remove();
        Array.from(refreshedGroups.children).forEach((node) => {
            const incomingGroup = node.cloneNode(true);
            const companyKey = incomingGroup.getAttribute('data-team4all-company-key') || '';
            const currentGroup = companyKey === ''
                ? null
                : Array.from(currentGroups.children).find((candidate) => candidate.getAttribute('data-team4all-company-key') === companyKey);
            if (currentGroup) {
                mergeCompanyGroup(currentGroup, incomingGroup);
                return;
            }
            currentGroups.appendChild(incomingGroup);
        });

        const nextLoadMore = refreshedContactList.querySelector('.team4all-contact-list__load-more');
        if (nextLoadMore) {
            contactList.appendChild(nextLoadMore.cloneNode(true));
        }

        applySearch();
        window.requestAnimationFrame(maybeLoadMoreContactsOnScroll);
    };

    const fetchContactListPage = async (offset = 0, append = false) => {
        const refreshUrl = buildContactListRefreshUrl(offset);

        const response = await fetch(refreshUrl.toString(), {
            method: 'GET',
            cache: 'no-store',
            headers: {
                requesttoken: getRequestToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) {
            throw new Error(`Refreshing contact list failed with status ${response.status}`);
        }

        const html = await response.text();
        const parser = new DOMParser();
        const documentFragment = parser.parseFromString(html, 'text/html');
        const refreshedContactList = documentFragment.querySelector('.team4all-contact-list');

        if (!refreshedContactList) {
            throw new Error('Refreshing contact list failed because no contact list was returned.');
        }

        applyRefreshedContactList(refreshedContactList, append);
    };

    const fetchContactOptionsForQuery = async (query) => {
        const normalizedQuery = (query || '').trim();
        const searchKey = normalizedQuery.toLowerCase();
        if (searchKey.length < 2) {
            return false;
        }

        if (contactOptionSearches.has(searchKey)) {
            return contactOptionSearches.get(searchKey);
        }

        const searchPromise = (async () => {
            const knownCountBefore = knownDocumentContactOptions.size;
            const refreshUrl = buildContactListRefreshUrl(0, {
                search: normalizedQuery,
                includeFilters: false,
            });

            const response = await fetch(refreshUrl.toString(), {
                method: 'GET',
                cache: 'no-store',
                headers: {
                    requesttoken: getRequestToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error(`Refreshing contact options failed with status ${response.status}`);
            }

            const html = await response.text();
            const parser = new DOMParser();
            const documentFragment = parser.parseFromString(html, 'text/html');
            const refreshedContactList = documentFragment.querySelector('.team4all-contact-list');

            if (!refreshedContactList) {
                throw new Error('Refreshing contact options failed because no contact list was returned.');
            }

            buildDocumentContactOptions(refreshedContactList, false);
            return knownDocumentContactOptions.size > knownCountBefore;
        })();

        contactOptionSearches.set(searchKey, searchPromise);

        try {
            return await searchPromise;
        } catch (error) {
            contactOptionSearches.delete(searchKey);
            throw error;
        }
    };

    const requestContactOptionsReload = (query, callback) => {
        const normalizedQuery = (query || '').trim();
        if (normalizedQuery.length < 2) {
            return;
        }

        const requestId = ++activeContactOptionSearchRequestId;
        void fetchContactOptionsForQuery(normalizedQuery).then((hasNewOptions) => {
            if (requestId !== activeContactOptionSearchRequestId) {
                return;
            }

            callback(Boolean(hasNewOptions));
        }).catch((error) => {
            console.error(error);
        });
    };

    const scheduleContactListReload = () => {
        if (contactSearchReloadTimeout !== null) {
            window.clearTimeout(contactSearchReloadTimeout);
        }

        contactSearchReloadTimeout = window.setTimeout(() => {
            contactSearchReloadTimeout = null;
            void refreshContactList(false);
        }, 300);
    };

    const refreshContactList = async (showManualRefreshState = false) => {
        if (!contactList) {
            return;
        }

        if (contactRefreshButton) {
            contactRefreshButton.disabled = true;
        }

        if (showManualRefreshState) {
            contactList.replaceChildren();
        }

        try {
            await fetchContactListPage(0, false);
        } catch (error) {
            console.error(error);
        } finally {
            if (contactRefreshButton) {
                contactRefreshButton.disabled = false;
            }
        }
    };

    const handleManualRefresh = (event) => {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }

        void refreshContactList(true);
    };

    const loadMoreContacts = async (triggerOrEvent = null) => {
        let trigger = triggerOrEvent instanceof Element ? triggerOrEvent : null;
        if (triggerOrEvent && typeof triggerOrEvent.preventDefault === 'function') {
            triggerOrEvent.preventDefault();
            triggerOrEvent.stopPropagation();
            trigger = getEventElement(triggerOrEvent.target)?.closest('[data-team4all-contacts-load-more]') || null;
        }

        if (!trigger || contactLoadMoreInProgress) {
            return;
        }

        const offset = Number(trigger?.getAttribute('data-team4all-contacts-next-offset') || 0);
        if (!Number.isFinite(offset) || offset < 0) {
            return;
        }

        contactLoadMoreInProgress = true;
        trigger.setAttribute('data-team4all-contacts-loading', 'true');

        try {
            await fetchContactListPage(offset, true);
        } catch (error) {
            console.error(error);
            trigger.removeAttribute('data-team4all-contacts-loading');
        } finally {
            contactLoadMoreInProgress = false;
        }
    };

    const clearContactSelection = async (event) => {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }

        await saveDetailEditor(detailEditors.single);

        if (search) {
            search.value = '';
        }

        activeFilterGroups.clear();
        filterChips.forEach((filterChip) => {
            filterChip.setAttribute('aria-pressed', 'false');
        });
        applySearch();
        scheduleContactListReload();

        currentDocuments = [];
        activeGroupMenuState = null;
        activeTemplateObject = '';
        activeTemplateObjectSourceUid = '';
        hideGroupMenu();
        showEmptyDetails();
        showEmptyNotes();
        showEmptyDocuments(
            'Keine Dokumente ausgewählt',
            'Bitte links einen Kontakt oder Gruppenleader anklicken.',
            { listKind: '' }
        );
        activeMailContactUid = '';
        activeMailContactUids = [];
        renderMails([], '');
    };

    if (contactRefreshButton) {
        contactRefreshButton.addEventListener('click', handleManualRefresh);
    }

    if (contactClearSelectionButton) {
        contactClearSelectionButton.addEventListener('click', (event) => {
            void clearContactSelection(event);
        });
    }

    if (documentsShowUnassignedButton) {
        documentsShowUnassignedButton.addEventListener('click', showUnassignedDocuments);
    }

    if (mailsShowUnassignedButton) {
        mailsShowUnassignedButton.addEventListener('click', (event) => {
            void showUnassignedMails(event);
        });
    }

    if (imapRefreshButton) {
        imapRefreshButton.addEventListener('click', () => {
            void loadImapMessages();
        });
    }

    if (imapAccountSelect) {
        imapAccountSelect.addEventListener('change', () => {
            if (mailsSearch) {
                mailsSearch.value = '';
            }
            activeImapQuery = '';
            void loadImapMessages(true);
        });
    }

    const activateTrigger = async (trigger) => {
        await saveDetailEditor(detailEditors.single);

        const noteMode = trigger.getAttribute('data-team4all-note-mode') || 'single';
        let detailData = readTriggerDetailData(trigger);
        let noteData = {
            title: trigger.getAttribute('data-team4all-note-title') || '',
            uid: trigger.getAttribute('data-team4all-note-uid') || '',
            uri: trigger.getAttribute('data-team4all-note-uri') || '',
            addressBookId: trigger.getAttribute('data-team4all-note-address-book-id') || '',
            content: decodeDataValue(trigger.getAttribute('data-team4all-note-content') || ''),
        };
        let leaderData = {
            title: trigger.getAttribute('data-team4all-leader-title') || '',
            uid: trigger.getAttribute('data-team4all-leader-uid') || '',
            uri: trigger.getAttribute('data-team4all-leader-uri') || '',
            addressBookId: trigger.getAttribute('data-team4all-leader-address-book-id') || '',
            content: decodeDataValue(trigger.getAttribute('data-team4all-leader-content') || ''),
            lastName: decodeDataValue(trigger.getAttribute('data-team4all-leader-detail-last-name') || ''),
        };

        try {
            const freshDetail = await fetchContactByIdentity({
                uid: noteData.uid,
                uri: detailData.uri,
                addressBookId: detailData.addressBookId || noteData.addressBookId,
            });
            if (freshDetail !== null) {
                const meta = await fetchContactMeta(freshDetail.contactUid || detailData.contactUid || noteData.uid);
                detailData = freshDetail;
                detailData.anrede = meta.anrede;
                detailData.briefanrede = meta.briefanrede;
                noteData = {
                    title: freshDetail.title,
                    uid: freshDetail.contactUid || trigger.getAttribute('data-team4all-note-uid') || '',
                    uri: freshDetail.uri,
                    addressBookId: freshDetail.addressBookId || noteData.addressBookId,
                    content: freshDetail.note,
                };
            }

            if (noteMode === 'member' || noteMode === 'leader') {
                const freshLeader = await fetchContactByIdentity({
                    uid: leaderData.uid,
                    uri: leaderData.uri || noteData.uri,
                    addressBookId: leaderData.addressBookId || noteData.addressBookId,
                });
                if (freshLeader !== null) {
                    const leaderDetailData = readTriggerDetailData(trigger, 'data-team4all-leader-detail');
                    const leaderMeta = await fetchContactMeta(freshLeader.contactUid || leaderDetailData.contactUid || leaderData.uid);
                    leaderData = {
                        title: freshLeader.title,
                        uid: freshLeader.contactUid || leaderData.uid,
                        uri: freshLeader.uri,
                        addressBookId: freshLeader.addressBookId || leaderData.addressBookId,
                        content: freshLeader.note,
                        lastName: freshLeader.lastName || leaderData.lastName || '',
                    };
                    freshLeader.anrede = leaderMeta.anrede;
                    freshLeader.briefanrede = leaderMeta.briefanrede;

                    if (noteMode === 'leader') {
                        detailData = freshLeader;
                        noteData = {
                            title: freshLeader.title,
                            uid: freshLeader.contactUid,
                            uri: freshLeader.uri,
                            addressBookId: freshLeader.addressBookId,
                            content: freshLeader.note,
                        };
                    }
                }
            }
        } catch (error) {
            console.error(error);
        }

        activeTemplateObject = (leaderData.lastName || '').trim();
        activeTemplateObjectSourceUid = (leaderData.uid || '').trim();
        showSingleDetails(detailData.title || trigger.getAttribute('data-team4all-detail-title') || '', detailData);
        showDocuments(readDocuments(trigger));
        const selectedMailContactUid = detailData.contactUid || noteData.uid || '';
        const mailContactUids = noteMode === 'leader'
            ? normalizeMailContactUids([
                selectedMailContactUid,
                ...Array.from(
                    trigger.closest('.team4all-contact-group')?.querySelectorAll('.team4all-contact-trigger[data-team4all-detail-uid]') || []
                ).map((contactTrigger) => contactTrigger.getAttribute('data-team4all-detail-uid') || ''),
            ])
            : [selectedMailContactUid];
        void loadContactMails(mailContactUids);

        if (noteMode === 'leader') {
            showLeaderNote(
                leaderData.title || noteData.title,
                leaderData.uid || noteData.uid,
                leaderData.uri || noteData.uri,
                leaderData.addressBookId || noteData.addressBookId,
                leaderData.content || noteData.content
            );
            return;
        }

        if (noteMode === 'member') {
            showMemberNote(
                leaderData.title,
                leaderData.uid,
                leaderData.uri,
                leaderData.addressBookId,
                leaderData.content,
                noteData.title,
                noteData.uid,
                noteData.uri,
                noteData.addressBookId,
                noteData.content
            );
            return;
        }

        showSingleNote(
            noteData.title,
            noteData.uid,
            noteData.uri,
            noteData.addressBookId,
            noteData.content
        );
    };

    const setCollectionMessage = (message, state = '') => {
        if (!collectionMessage) {
            return;
        }
        collectionMessage.textContent = message;
        collectionMessage.hidden = message === '';
        state !== '' ? collectionMessage.setAttribute('data-state', state) : collectionMessage.removeAttribute('data-state');
    };

    const collectionTypeLabel = (type) => ({ document: 'Dokument', mail: 'Archivierte E-Mail', contact: 'Kontakt' }[type] || 'Eintrag');
    const collectionTypeIcon = (type) => ({ document: '📄', mail: '✉', contact: '👤' }[type] || '•');

    const renderCollectionBasket = () => {
        const count = collectionItems.length;
        if (collectionCount) {
            collectionCount.textContent = String(count);
            collectionCount.hidden = count === 0;
        }
        if (collectionSummary) {
            collectionSummary.textContent = count === 1 ? '1 Eintrag' : `${count} Einträge`;
        }
        if (collectionClearButton) {
            collectionClearButton.disabled = count === 0;
        }
        if (collectionComposeButton) {
            collectionComposeButton.disabled = count === 0;
        }
        if (mailReplyAddCollectionButton) {
            mailReplyAddCollectionButton.disabled = count === 0;
        }
        if (mailReplyCollectionCount) {
            mailReplyCollectionCount.textContent = String(count);
        }
        setVisible(collectionReminder, count > 0 && collectionReminderDue);
        setVisible(collectionEmpty, count === 0);
        setVisible(collectionList, count > 0);
        if (!collectionList) {
            return;
        }
        collectionList.replaceChildren();
        collectionItems.forEach((item) => {
            const row = document.createElement('li');
            row.className = 'team4all-collection-list__item';
            const icon = document.createElement('span');
            icon.className = 'team4all-collection-list__icon';
            icon.textContent = collectionTypeIcon(item?.type);
            icon.setAttribute('aria-hidden', 'true');
            const content = document.createElement('span');
            content.className = 'team4all-collection-list__content';
            const title = document.createElement('strong');
            title.textContent = item?.displayName || 'Ohne Bezeichnung';
            const meta = document.createElement('small');
            meta.textContent = `${collectionTypeLabel(item?.type)} · ${item?.outputType || 'Original'}`;
            content.append(title, meta);
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'team4all-group-dialog__button team4all-group-dialog__button--secondary';
            remove.dataset.team4allCollectionRemove = String(item?.id || '');
            remove.textContent = 'Entfernen';
            row.append(icon, content, remove);
            collectionList.appendChild(row);
        });
    };

    const openCollectionDrawer = () => {
        if (!collectionDrawer) {
            return;
        }
        collectionDrawer.hidden = false;
        collectionDrawer.style.display = 'block';
        collectionDrawer.setAttribute('aria-hidden', 'false');
        document.body.classList.add('team4all-collection-visible');
    };

    const closeCollectionDrawer = () => {
        if (!collectionDrawer) {
            return;
        }
        collectionDrawer.hidden = true;
        collectionDrawer.style.display = 'none';
        collectionDrawer.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('team4all-collection-visible');
    };

    const loadCollectionBasket = async ({ open = false } = {}) => {
        if (collectionUrl === '') {
            return;
        }
        const response = await fetch(collectionUrl, { headers: { Accept: 'application/json', requesttoken: getRequestToken() } });
        const payload = await parseJsonResponse(response, 'Sammelkorb konnte nicht geladen werden');
        if (!response.ok) {
            throw new Error(payload?.message || `Sammelkorb konnte nicht geladen werden (${response.status}).`);
        }
        collectionItems = Array.isArray(payload?.items) ? payload.items : [];
        collectionReminderDue = Boolean(payload?.reminderDue);
        renderCollectionBasket();
        if (open || collectionReminderDue) {
            openCollectionDrawer();
        }
    };

    const postCollectionAction = async (url, values) => {
        if (url === '') {
            throw new Error('Die Sammelkorb-Route ist nicht verfügbar.');
        }
        const response = await fetch(url, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', requesttoken: getRequestToken() },
            body: new URLSearchParams(values).toString(),
        });
        const payload = await parseJsonResponse(response, 'Sammelkorb-Aktion lieferte keine JSON-Antwort');
        if (!response.ok) {
            throw new Error(payload?.message || `Sammelkorb-Aktion fehlgeschlagen (${response.status}).`);
        }
        return payload || {};
    };

    const addActiveDocumentToCollection = async () => {
        const storagePath = (activeDocumentDialogState?.documentEntry?.storagePath || '').trim();
        if (storagePath === '') {
            throw new Error('Nur bereits zugeordnete Team4All-Dokumente können gesammelt werden.');
        }
        const payload = await postCollectionAction(collectionDocumentUrl, { storagePath });
        await loadCollectionBasket();
        setCollectionMessage(payload?.message || 'Dokument wurde in den Sammelkorb gelegt.', payload?.added === false ? 'warning' : 'success');
        openCollectionDrawer();
    };

    const addActiveMailToCollection = async () => {
        if (activeMailDialogState?.listKind === 'imap') {
            throw new Error('Bitte die IMAP-Mail zuerst gezielt einem Kontakt zuordnen und archivieren.');
        }
        const storagePath = (activeMailDialogState?.mailEntry?.storagePath || '').trim();
        if (storagePath === '') {
            throw new Error('Nur archivierte und zugeordnete Team4All-Mails können gesammelt werden.');
        }
        const payload = await postCollectionAction(collectionMailUrl, { storagePath });
        await loadCollectionBasket();
        setCollectionMessage(payload?.message || 'Mail wurde in den Sammelkorb gelegt.', payload?.added === false ? 'warning' : 'success');
        openCollectionDrawer();
    };

    const addActiveContactToCollection = async () => {
        const uid = (detailsSingleEditor?.dataset?.contactUid || '').trim();
        const uri = (detailsSingleEditor?.dataset?.contactUri || '').trim();
        const addressBookId = (detailsSingleEditor?.dataset?.contactAddressBookId || '0').trim();
        if (uid === '' && uri === '') {
            throw new Error('Bitte zuerst einen Kontakt auswählen.');
        }
        const payload = await postCollectionAction(collectionContactUrl, { uid, uri, addressBookId });
        await loadCollectionBasket();
        setCollectionMessage(payload?.message || 'Kontakt wurde als VCF in den Sammelkorb gelegt.', payload?.added === false ? 'warning' : 'success');
        openCollectionDrawer();
    };

    const removeCollectionItem = async (id) => {
        await postCollectionAction(collectionRemoveUrl, { id: String(id) });
        await loadCollectionBasket();
    };

    const clearCollectionBasket = async () => {
        if (collectionItems.length === 0 || !window.confirm('Den gesamten Sammelkorb wirklich leeren?')) {
            return;
        }
        await postCollectionAction(collectionClearUrl, {});
        collectionReminderDue = false;
        await loadCollectionBasket();
        setCollectionMessage('Der Sammelkorb wurde geleert.', 'success');
    };

    const snoozeCollectionReminder = async () => {
        await postCollectionAction(collectionReminderUrl, {});
        collectionReminderDue = false;
        renderCollectionBasket();
    };

    const showCollectionProgress = (payload = {}) => {
        const percent = Number(payload?.percent || 0);
        if (collectionProgress) {
            collectionProgress.value = percent;
            collectionProgress.textContent = `${percent} %`;
        }
        if (collectionProgressLabel) {
            collectionProgressLabel.textContent = payload?.status === 'completed'
                ? 'Bereitstellung abgeschlossen'
                : 'Dokumente und Mails werden vorbereitet …';
        }
        if (collectionProgressDetail) {
            const current = (payload?.currentLabel || '').trim();
            collectionProgressDetail.textContent = current !== ''
                ? `${payload?.completed || 0} von ${payload?.total || 0}: ${current}`
                : `${payload?.completed || 0} von ${payload?.total || 0}`;
        }
        if (collectionProgressDialog && !collectionPreparationInBackground) {
            collectionProgressDialog.hidden = false;
            collectionProgressDialog.style.display = 'flex';
        }
    };

    const hideCollectionProgress = () => {
        if (!collectionProgressDialog) {
            return;
        }
        collectionProgressDialog.hidden = true;
        collectionProgressDialog.style.display = 'none';
    };

    const prepareCollectionForMail = async () => {
        if (!activeMailReplyState) {
            throw new Error('Bitte zuerst eine neue Mail, Antwort oder Weiterleitung öffnen.');
        }
        if (collectionItems.length === 0) {
            throw new Error('Der Sammelkorb ist leer.');
        }
        if (activeMailReplyAttachments.some((attachment) => attachment.type === 'collection')) {
            throw new Error('Der Sammelkorb wurde diesem Entwurf bereits hinzugefügt.');
        }
        collectionPreparationCancelRequested = false;
        collectionPreparationInBackground = false;
        let payload = await postCollectionAction(collectionPreparationUrl, {});
        activeCollectionPreparationToken = (payload?.token || '').trim();
        if (activeCollectionPreparationToken === '') {
            throw new Error('Die Bereitstellung konnte nicht gestartet werden.');
        }
        if (mailReplySendButton) {
            mailReplySendButton.disabled = true;
        }
        showCollectionProgress(payload);

        while (payload?.status === 'processing' && !collectionPreparationCancelRequested) {
            payload = await postCollectionAction(collectionPreparationProcessUrl, { token: activeCollectionPreparationToken });
            showCollectionProgress(payload);
        }
        if (collectionPreparationCancelRequested || payload?.status === 'cancelled') {
            hideCollectionProgress();
            activeCollectionPreparationToken = '';
            if (mailReplySendButton) {
                mailReplySendButton.disabled = false;
            }
            return;
        }
        if (payload?.status !== 'completed') {
            if (mailReplySendButton) {
                mailReplySendButton.disabled = false;
            }
            throw new Error(payload?.message || 'Die Bereitstellung wurde nicht abgeschlossen.');
        }

        (Array.isArray(payload?.outputs) ? payload.outputs : []).forEach((output, index) => {
            activeMailReplyAttachments.push({
                type: 'collection',
                key: `collection:${activeCollectionPreparationToken}:${index}`,
                token: activeCollectionPreparationToken,
                index,
                label: output?.fileName || 'Sammelkorb-Anhang',
                size: Number(output?.size || 0),
            });
        });
        renderMailReplyAttachments();
        hideCollectionProgress();
        const warnings = Array.isArray(payload?.warnings) ? payload.warnings.filter(Boolean) : [];
        setMailReplyMessage(
            warnings.length > 0
                ? `Sammelkorb wurde angehängt. Hinweise: ${warnings.join(' · ')}`
                : 'Sammelkorb wurde als Anhang bereitgestellt.',
            warnings.length > 0 ? 'warning' : 'success'
        );
        activeCollectionPreparationToken = '';
        collectionPreparationInBackground = false;
        if (mailReplySendButton) {
            mailReplySendButton.disabled = false;
        }
    };

    const cancelCollectionPreparation = async () => {
        collectionPreparationCancelRequested = true;
        collectionPreparationInBackground = false;
        const token = activeCollectionPreparationToken;
        hideCollectionProgress();
        if (token !== '' && collectionPreparationCancelUrl !== '') {
            await postCollectionAction(collectionPreparationCancelUrl, { token });
        }
        activeCollectionPreparationToken = '';
        if (mailReplySendButton) {
            mailReplySendButton.disabled = false;
        }
    };

    root.addEventListener('mousedown', (event) => {
        const eventElement = event.target instanceof Element ? event.target : null;
        if (eventElement?.closest('[data-team4all-mail-reply-format], [data-team4all-mail-reply-color]')) {
            event.preventDefault();
        }
    });

    root.addEventListener('click', (event) => {
        const eventElement = getEventElement(event.target);
        const collectionAction = eventElement ? eventElement.closest('[data-team4all-collection-action]') : null;
        const collectionRemove = eventElement ? eventElement.closest('[data-team4all-collection-remove]') : null;
        if (collectionRemove) {
            event.preventDefault();
            void removeCollectionItem(collectionRemove.getAttribute('data-team4all-collection-remove') || '0').catch((error) => {
                setCollectionMessage(error instanceof Error ? error.message : 'Eintrag konnte nicht entfernt werden.', 'error');
            });
            return;
        }
        if (collectionAction) {
            event.preventDefault();
            const action = collectionAction.getAttribute('data-team4all-collection-action') || '';
            if (action === 'close') {
                closeCollectionDrawer();
            } else if (action === 'clear') {
                void clearCollectionBasket().catch((error) => setCollectionMessage(error instanceof Error ? error.message : 'Sammelkorb konnte nicht geleert werden.', 'error'));
            } else if (action === 'snooze') {
                void snoozeCollectionReminder().catch((error) => setCollectionMessage(error instanceof Error ? error.message : 'Erinnerung konnte nicht verschoben werden.', 'error'));
            } else if (action === 'compose') {
                closeCollectionDrawer();
                void openNewMailDialog({ attachCollection: true }).catch((error) => {
                    if (mailReplySendButton) {
                        mailReplySendButton.disabled = false;
                    }
                    window.alert(`Mailentwurf konnte nicht geöffnet oder der Sammelkorb nicht angehängt werden: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
                });
            }
            return;
        }
        if (eventElement?.closest('#team4all-collection-open')) {
            event.preventDefault();
            setCollectionMessage('');
            void loadCollectionBasket({ open: true }).catch((error) => {
                setCollectionMessage(error instanceof Error ? error.message : 'Sammelkorb konnte nicht geladen werden.', 'error');
                openCollectionDrawer();
            });
            return;
        }
        if (eventElement?.closest('#team4all-contact-collect')) {
            event.preventDefault();
            void addActiveContactToCollection().catch((error) => window.alert(error instanceof Error ? error.message : 'Kontakt konnte nicht gesammelt werden.'));
            return;
        }
        const templateOpenTrigger = eventElement ? eventElement.closest('#team4all-document-template-open') : null;
        if (templateOpenTrigger) {
            event.preventDefault();
            void openTemplateDialog();
            return;
        }

        const documentImportOpenTrigger = eventElement ? eventElement.closest('#team4all-document-import-open') : null;
        if (documentImportOpenTrigger) {
            event.preventDefault();
            openDocumentImportDialog();
            return;
        }

        const documentsShowUnassignedTrigger = eventElement ? eventElement.closest('#team4all-documents-show-unassigned') : null;
        if (documentsShowUnassignedTrigger) {
            showUnassignedDocuments(event);
            return;
        }

        const mailsShowUnassignedTrigger = eventElement ? eventElement.closest('#team4all-mails-show-unassigned') : null;
        if (mailsShowUnassignedTrigger) {
            void showUnassignedMails(event);
            return;
        }

        const mailComposeTrigger = eventElement ? eventElement.closest('#team4all-mail-compose-open') : null;
        if (mailComposeTrigger) {
            event.preventDefault();
            void openNewMailDialog().catch((error) => {
                console.error(error);
                window.alert(`Mailentwurf konnte nicht geöffnet werden: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
                closeMailReplyDialog();
            });
            return;
        }

        const mailManageTrigger = eventElement ? eventElement.closest('[data-team4all-mail-manage="true"]') : null;
        if (mailManageTrigger) {
            event.preventDefault();
            const rawEntry = mailManageTrigger.getAttribute('data-team4all-mail-entry') || '{}';
            try {
                openMailDialog(JSON.parse(rawEntry), currentMailListKind || 'archive');
            } catch (error) {
                console.error(error);
            }
            return;
        }

        const mailDialogAction = eventElement ? eventElement.closest('[data-team4all-mail-dialog-action]') : null;
        if (mailDialogAction) {
            event.preventDefault();
            const action = mailDialogAction.getAttribute('data-team4all-mail-dialog-action') || '';

            if (action === 'cancel') {
                closeMailDialog();
            } else if (action === 'collect') {
                void addActiveMailToCollection().catch((error) => window.alert(error instanceof Error ? error.message : 'Mail konnte nicht gesammelt werden.'));
            } else if (action === 'open' && activeMailDialogState) {
                openMailPreview(activeMailDialogState.mailEntry || {});
            } else if (action === 'original' && activeMailDialogState) {
                openOriginalMail(activeMailDialogState.mailEntry || {});
            } else if (action === 'attachments' && activeMailDialogState) {
                void openMailAttachmentDialog(activeMailDialogState.mailEntry || {}).catch((error) => {
                    console.error(error);
                    if (mailAttachmentDialog) {
                        mailAttachmentDialog.hidden = false;
                        mailAttachmentDialog.style.display = 'flex';
                    }
                    setMailAttachmentMessage(error instanceof Error ? error.message : 'Anhänge konnten nicht gelesen werden.', 'error');
                });
            } else if (action === 'reply' && activeMailDialogState) {
                void openMailReplyDialog(activeMailDialogState.mailEntry || {}).catch((error) => {
                    console.error(error);
                    window.alert(`Antwortentwurf konnte nicht geöffnet werden: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
                    closeMailReplyDialog();
                });
            } else if (action === 'forward' && activeMailDialogState) {
                void openMailReplyDialog(activeMailDialogState.mailEntry || {}, 'forward').catch((error) => {
                    console.error(error);
                    window.alert(`Weiterleitungsentwurf konnte nicht geöffnet werden: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
                    closeMailReplyDialog();
                });
            } else if (action === 'retry' && activeMailDialogState) {
                if (!window.confirm('Diese Mail wirklich erneut an die ursprünglichen Empfänger versenden?')) {
                    return;
                }
                if (mailDialogRetryButton) {
                    mailDialogRetryButton.disabled = true;
                }
                void retryMailDelivery(activeMailDialogState.mailEntry || {}).then(() => {
                    closeMailDialog();
                }).catch((error) => {
                    console.error(error);
                    if (mailDialogRetryButton) {
                        mailDialogRetryButton.disabled = false;
                    }
                    if (mailDialogMessage) {
                        mailDialogMessage.hidden = false;
                        mailDialogMessage.textContent = error instanceof Error ? error.message : 'Erneutes Senden fehlgeschlagen.';
                    } else {
                        window.alert(`Erneutes Senden fehlgeschlagen: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
                    }
                });
            } else if (action === 'private' && activeMailDialogState) {
                activeMailDialogState.selectedPrivate = !Boolean(activeMailDialogState.selectedPrivate);
                updateMailDialogPrivateButton();
                updateMailDialogConfirmState();
            } else if (action === 'move' && activeMailDialogState) {
                void moveImapMail(activeMailDialogState.mailEntry || {}).then(() => {
                    closeMailDialog();
                }).catch((error) => {
                    console.error(error);
                    if (mailDialogMessage) {
                        mailDialogMessage.hidden = false;
                        mailDialogMessage.textContent = error instanceof Error ? error.message : 'IMAP-Verschiebung fehlgeschlagen.';
                    } else {
                        window.alert(`IMAP-Verschiebung fehlgeschlagen: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
                    }
                });
            } else if (action === 'delete' && activeMailDialogState) {
                void deleteImapMail(activeMailDialogState.mailEntry || {}).then(() => {
                    removeMailFromCollections(activeMailDialogState?.mailEntry || {});
                    renderMails(currentMails, currentMailListKind);
                    closeMailDialog();
                }).catch((error) => {
                    window.alert(`Verschieben in den Papierkorb fehlgeschlagen: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
                });
            } else if (action === 'delete-archived' && activeMailDialogState) {
                void deleteArchivedMail(activeMailDialogState.mailEntry || {}).then((deleted) => {
                    if (deleted) {
                        closeMailDialog();
                    }
                }).catch((error) => {
                    window.alert(`Archiv-Löschung fehlgeschlagen: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
                });
            } else if (action === 'confirm') {
                void confirmMailDialog().catch((error) => {
                    console.error(error);
                    if (mailDialogMessage) {
                        mailDialogMessage.hidden = false;
                        mailDialogMessage.textContent = error instanceof Error ? error.message : 'Mail-Zuordnung fehlgeschlagen.';
                    } else {
                        window.alert(`Mail-Zuordnung fehlgeschlagen: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
                    }
                });
            }
            return;
        }

        const mailReplyAction = eventElement ? eventElement.closest('[data-team4all-mail-reply-action]') : null;
        const mailReplyFormat = eventElement ? eventElement.closest('[data-team4all-mail-reply-format], [data-team4all-mail-reply-color]') : null;
        if (mailReplyFormat) {
            event.preventDefault();
            const format = mailReplyFormat.getAttribute('data-team4all-mail-reply-format') || '';
            const color = mailReplyFormat.getAttribute('data-team4all-mail-reply-color') || '';
            applyMailReplyFormat(color !== '' ? 'color' : format, color);
            return;
        }
        if (mailReplyAction) {
            event.preventDefault();
            const action = mailReplyAction.getAttribute('data-team4all-mail-reply-action') || '';
            if (action === 'cancel') {
                requestCloseMailReplyDialog();
            } else if (action === 'insert-textblock') {
                insertSelectedMailTextBlock();
            } else if (action === 'add-upload-attachment') {
                mailReplyAttachmentFiles?.click();
            } else if (action === 'add-nextcloud-attachment') {
                openMailReplyAttachmentFilePicker();
            } else if (action === 'add-collection') {
                void prepareCollectionForMail().catch((error) => {
                    hideCollectionProgress();
                    activeCollectionPreparationToken = '';
                    if (mailReplySendButton) {
                        mailReplySendButton.disabled = false;
                    }
                    setMailReplyMessage(error instanceof Error ? error.message : 'Sammelkorb konnte nicht bereitgestellt werden.', 'error');
                });
            } else if (action === 'send') {
                void submitMailReply().catch((error) => {
                    console.error(error);
                    setMailReplyMessage(error instanceof Error ? error.message : 'Mailversand fehlgeschlagen.', 'error');
                    if (mailReplySendButton) {
                        mailReplySendButton.disabled = false;
                    }
                });
            }
            return;
        }

        const collectionProgressAction = eventElement ? eventElement.closest('[data-team4all-collection-progress-action]') : null;
        if (collectionProgressAction) {
            event.preventDefault();
            const action = collectionProgressAction.getAttribute('data-team4all-collection-progress-action') || '';
            if (action === 'background') {
                collectionPreparationInBackground = true;
                hideCollectionProgress();
            } else if (action === 'cancel') {
                void cancelCollectionPreparation().catch((error) => setMailReplyMessage(error instanceof Error ? error.message : 'Abbruch fehlgeschlagen.', 'error'));
            }
            return;
        }

        const mailAttachmentRemove = eventElement ? eventElement.closest('[data-team4all-mail-reply-attachment-remove]') : null;
        if (mailAttachmentRemove) {
            event.preventDefault();
            const index = Number(mailAttachmentRemove.getAttribute('data-team4all-mail-reply-attachment-remove') || '-1');
            if (index >= 0) {
                activeMailReplyAttachments.splice(index, 1);
                renderMailReplyAttachments();
            }
            return;
        }

        const mailOption = eventElement ? eventElement.closest('[data-team4all-mail-uid]') : null;
        if (mailOption) {
            event.preventDefault();
            selectMailDialogOption(
                mailOption.getAttribute('data-team4all-mail-uid') || '',
                mailOption.getAttribute('data-team4all-mail-label') || '',
                mailOption.getAttribute('data-team4all-mail-target') || 'primary'
            );
            return;
        }

        const mailPreviewItem = eventElement ? eventElement.closest('.team4all-mail-list__item') : null;
        if (mailPreviewItem && !eventElement.closest('button')) {
            event.preventDefault();
            void showExpandedMailPreview(mailPreviewItem);
            return;
        }

        const unassignedDocumentsLoadMoreTrigger = eventElement ? eventElement.closest('[data-team4all-unassigned-documents-load-more]') : null;
        if (unassignedDocumentsLoadMoreTrigger) {
            event.preventDefault();
            void loadMoreUnassignedDocuments();
            return;
        }

        const trashOpenTrigger = eventElement ? eventElement.closest('#team4all-trash-open') : null;
        if (trashOpenTrigger) {
            event.preventDefault();
            void openTrashDialog();
            return;
        }

        const refreshTrigger = eventElement ? eventElement.closest('#team4all-contact-refresh') : null;
        if (refreshTrigger) {
            handleManualRefresh(event);
            return;
        }

        const contactsLoadMoreTrigger = eventElement ? eventElement.closest('[data-team4all-contacts-load-more]') : null;
        if (contactsLoadMoreTrigger) {
            void loadMoreContacts(event);
            return;
        }

        const clearSelectionTrigger = eventElement ? eventElement.closest('#team4all-contact-clear-selection') : null;
        if (clearSelectionTrigger) {
            void clearContactSelection(event);
            return;
        }

        const menuAction = eventElement ? eventElement.closest('[data-team4all-group-action]') : null;
        if (menuAction) {
            event.preventDefault();
            const action = menuAction.getAttribute('data-team4all-group-action') || '';
            hideGroupMenu();

            if (action === 'move') {
                openMoveDialog();
            } else if (action === 'teamleader') {
                void updateManualTeamLeader().catch((error) => {
                    console.error(error);
                    window.alert(`Teamleader konnte nicht geändert werden: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
                });
            } else if (action === 'merge') {
                openMergeDialog();
            } else if (action === 'delete') {
                void deleteContact().catch((error) => {
                    console.error(error);
                    window.alert(`Löschen fehlgeschlagen: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
                });
            } else if (action === 'vcard') {
                if (activeGroupMenuState?.kind === 'member') {
                    downloadContactVCard();
                } else {
                    downloadGroupVCard();
                }
            }
            return;
        }

        const dialogAction = eventElement ? eventElement.closest('[data-team4all-group-dialog-action]') : null;
        if (dialogAction) {
            event.preventDefault();
            const action = dialogAction.getAttribute('data-team4all-group-dialog-action') || '';

            if (action === 'cancel') {
                closeMoveDialog();
            } else if (action === 'confirm') {
                const moveAction = activeGroupMenuState?.kind === 'member' ? moveContact : moveGroup;
                void moveAction().catch((error) => {
                    console.error(error);
                    closeMoveDialog();
                });
            }
            return;
        }

        const mergeDialogAction = eventElement ? eventElement.closest('[data-team4all-contact-merge-action]') : null;
        if (mergeDialogAction) {
            event.preventDefault();
            const action = mergeDialogAction.getAttribute('data-team4all-contact-merge-action') || '';

            if (action === 'cancel') {
                closeMergeDialog();
            } else if (action === 'confirm') {
                void mergeContact().catch((error) => {
                    console.error(error);
                    window.alert(`Zusammenführen fehlgeschlagen: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
                });
            }
            return;
        }

        const mailAttachmentAction = eventElement ? eventElement.closest('[data-team4all-mail-attachment-action]') : null;
        if (mailAttachmentAction) {
            event.preventDefault();
            const action = mailAttachmentAction.getAttribute('data-team4all-mail-attachment-action') || '';
            if (action === 'cancel') {
                closeMailAttachmentDialog();
            } else if (action === 'confirm') {
                void exportSelectedMailAttachments().catch((error) => {
                    console.error(error);
                    setMailAttachmentMessage(error instanceof Error ? error.message : 'Anhänge konnten nicht bereitgestellt werden.', 'error');
                    updateMailAttachmentConfirmState();
                });
            }
            return;
        }

        const documentDialogAction = eventElement ? eventElement.closest('[data-team4all-document-dialog-action]') : null;
        if (documentDialogAction) {
            event.preventDefault();
            const action = documentDialogAction.getAttribute('data-team4all-document-dialog-action') || '';

            if (action === 'cancel') {
                closeDocumentDialog();
            } else if (action === 'collect') {
                void addActiveDocumentToCollection().catch((error) => window.alert(error instanceof Error ? error.message : 'Dokument konnte nicht gesammelt werden.'));
            } else if (action === 'delete') {
                void deleteDocumentPermanently().catch((error) => {
                    console.error(error);
                    window.alert(`Löschen fehlgeschlagen: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
                });
            } else if (action === 'private') {
                void setDocumentPrivate().catch((error) => {
                    console.error(error);
                    if (documentDialogPrivateButton) {
                        documentDialogPrivateButton.disabled = false;
                    }
                    window.alert(`Privat-Markierung fehlgeschlagen: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
                });
            } else if (action === 'copy') {
                void copyDocument().catch((error) => {
                    console.error(error);
                    window.alert(`Kopieren fehlgeschlagen: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
                });
            } else if (action === 'confirm') {
                void assignDocument().catch((error) => {
                    console.error(error);
                    window.alert(`Zuordnung fehlgeschlagen: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`);
                });
            }
            return;
        }

        const templateDialogAction = eventElement ? eventElement.closest('[data-team4all-template-dialog-action]') : null;
        if (templateDialogAction) {
            event.preventDefault();
            const action = templateDialogAction.getAttribute('data-team4all-template-dialog-action') || '';

            if (action === 'cancel') {
                closeTemplateDialog();
            } else if (action === 'confirm') {
                void createDocumentFromTemplate().catch((error) => {
                    console.error(error);
                    if (templateDialogMessage) {
                        templateDialogMessage.hidden = false;
                        templateDialogMessage.textContent = `Dokumenterstellung fehlgeschlagen: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`;
                    }
                    if (templateDialogConfirmButton) {
                        templateDialogConfirmButton.disabled = false;
                    }
                });
            }
            return;
        }

        const documentImportAction = eventElement ? eventElement.closest('[data-team4all-document-import-action]') : null;
        if (documentImportAction) {
            event.preventDefault();
            const action = documentImportAction.getAttribute('data-team4all-document-import-action') || '';

            if (action === 'cancel') {
                closeDocumentImportDialog();
            } else if (action === 'confirm') {
                void importDocument().catch((error) => {
                    console.error(error);
                    if (documentImportMessage) {
                        documentImportMessage.hidden = false;
                        documentImportMessage.textContent = `Dokumentimport fehlgeschlagen: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`;
                    }
                    updateDocumentImportConfirmState();
                });
            }
            return;
        }

        const documentImportPickerTrigger = eventElement ? eventElement.closest('#team4all-document-import-nextcloud-picker') : null;
        if (documentImportPickerTrigger) {
            event.preventDefault();
            openDocumentImportFilePicker();
            return;
        }

        const documentOption = eventElement ? eventElement.closest('[data-team4all-document-uid]') : null;
        if (documentOption) {
            event.preventDefault();
            selectDocumentDialogOption(
                documentOption.getAttribute('data-team4all-document-uid') || '',
                documentOption.getAttribute('data-team4all-document-label') || '',
                documentOption.getAttribute('data-team4all-document-target') || 'primary'
            );
            return;
        }

        const documentImportOption = eventElement ? eventElement.closest('[data-team4all-document-import-uid]') : null;
        if (documentImportOption) {
            event.preventDefault();
            selectDocumentImportOption(
                documentImportOption.getAttribute('data-team4all-document-import-uid') || '',
                documentImportOption.getAttribute('data-team4all-document-import-label') || ''
            );
            return;
        }

        const mergeOption = eventElement ? eventElement.closest('[data-team4all-merge-uid]') : null;
        if (mergeOption) {
            event.preventDefault();
            selectMergeDialogOption({
                uid: mergeOption.getAttribute('data-team4all-merge-uid') || '',
                uri: mergeOption.getAttribute('data-team4all-merge-uri') || '',
                addressBookId: mergeOption.getAttribute('data-team4all-merge-address-book-id') || '',
                label: mergeOption.getAttribute('data-team4all-merge-label') || '',
            });
            return;
        }

        const documentManageTrigger = eventElement ? eventElement.closest('[data-team4all-document-manage="true"]') : null;
        if (documentManageTrigger) {
            event.preventDefault();
            const rawEntry = documentManageTrigger.getAttribute('data-team4all-document-entry') || '{}';
            try {
                openDocumentDialog(JSON.parse(rawEntry));
            } catch (error) {
                console.error(error);
            }
            return;
        }

        const trashDialogAction = eventElement ? eventElement.closest('[data-team4all-trash-action]') : null;
        if (trashDialogAction) {
            event.preventDefault();
            const action = trashDialogAction.getAttribute('data-team4all-trash-action') || '';
            if (action === 'close') {
                closeTrashDialog();
            }
            return;
        }

        const trashRestoreTrigger = eventElement ? eventElement.closest('[data-team4all-trash-entry-id]') : null;
        if (trashRestoreTrigger) {
            event.preventDefault();
            const entryId = trashRestoreTrigger.getAttribute('data-team4all-trash-entry-id') || '';
            void restoreOwnTrashEntry(entryId).catch((error) => {
                console.error(error);
                if (trashDialogMessage) {
                    trashDialogMessage.hidden = false;
                    trashDialogMessage.textContent = `Wiederherstellung fehlgeschlagen: ${error instanceof Error ? error.message : 'Unbekannter Fehler'}`;
                }
            });
            return;
        }

        const filterChip = eventElement ? eventElement.closest('.team4all-filter-chip') : null;
        if (filterChip) {
            const filterGroup = (filterChip.getAttribute('data-team4all-filter-group') || '').trim().toLowerCase();
            if (filterGroup !== '') {
                if (activeFilterGroups.has(filterGroup)) {
                    activeFilterGroups.delete(filterGroup);
                    filterChip.setAttribute('aria-pressed', 'false');
                } else {
                    activeFilterGroups.add(filterGroup);
                    filterChip.setAttribute('aria-pressed', 'true');
                }

                applySearch();
                scheduleContactListReload();
            }
            return;
        }

        hideGroupMenu();

        if (groupMoveDialog && !groupMoveDialog.hidden) {
            const insideDialog = eventElement ? eventElement.closest('.team4all-group-dialog__surface') : null;
            if (!insideDialog) {
                closeMoveDialog();
            }
        }

        if (contactMergeDialog && !contactMergeDialog.hidden) {
            const insideMergeDialog = eventElement ? eventElement.closest('#team4all-contact-merge-dialog .team4all-group-dialog__surface') : null;
            if (!insideMergeDialog) {
                closeMergeDialog();
            }
        }

        if (documentDialog && !documentDialog.hidden) {
            const insideDocumentDialog = eventElement ? eventElement.closest('.team4all-document-dialog__surface') : null;
            const insideDocumentSearch = eventElement ? eventElement.closest('.team4all-document-dialog__results') : null;
            if (!insideDocumentDialog && !insideDocumentSearch) {
                closeDocumentDialog();
            }
        }

        if (mailDialog && !mailDialog.hidden) {
            const insideMailDialog = eventElement ? eventElement.closest('#team4all-mail-dialog .team4all-group-dialog__surface') : null;
            const insideMailSearch = eventElement ? eventElement.closest('#team4all-mail-dialog .team4all-document-dialog__results') : null;
            if (!insideMailDialog && !insideMailSearch) {
                closeMailDialog();
            }
        }

        // A backdrop click must never discard a mail being composed.

        if (trashDialog && !trashDialog.hidden) {
            const insideTrashDialog = eventElement ? eventElement.closest('#team4all-trash-dialog .team4all-group-dialog__surface') : null;
            if (!insideTrashDialog) {
                closeTrashDialog();
            }
        }

        if (templateDialog && !templateDialog.hidden) {
            const insideTemplateDialog = eventElement ? eventElement.closest('#team4all-template-dialog .team4all-group-dialog__surface') : null;
            if (!insideTemplateDialog) {
                closeTemplateDialog();
            }
        }

        if (documentImportDialog && !documentImportDialog.hidden) {
            const insideDocumentImportDialog = eventElement ? eventElement.closest('#team4all-document-import-dialog .team4all-group-dialog__surface') : null;
            const insideDocumentImportSearch = eventElement ? eventElement.closest('#team4all-document-import-dialog .team4all-document-dialog__results') : null;
            if (!insideDocumentImportDialog && !insideDocumentImportSearch) {
                closeDocumentImportDialog();
            }
        }

        const trigger = eventElement ? eventElement.closest('.team4all-contact-trigger') : null;
        if (!trigger) {
            return;
        }

        void activateTrigger(trigger);
    });

    root.addEventListener('keydown', (event) => {
        const eventElement = getEventElement(event.target);
        const trigger = eventElement ? eventElement.closest('.team4all-contact-trigger') : null;
        if (!trigger || (event.key !== 'Enter' && event.key !== ' ')) {
            return;
        }

        event.preventDefault();
        void activateTrigger(trigger);
    });

    if (documentsList) {
        documentsList.addEventListener('dblclick', (event) => {
            const eventElement = getEventElement(event.target);
            if (eventElement && eventElement.closest('[data-team4all-document-manage="true"]')) {
                return;
            }
            const item = eventElement ? eventElement.closest('.team4all-document-list__item') : null;
            if (!item) {
                return;
            }

            const openUrl = (item.dataset.team4allDocumentOpenUrl || '').trim();
            if (openUrl === '') {
                return;
            }

            window.open(openUrl, '_blank', 'noopener,noreferrer');
        });
    }

    if (mailsList) {
        let mailClickSequence = null;
        const mailMultiClickMaximumGapMilliseconds = 1000;
        const openMailPreviewWindow = (url) => {
            const previewWindow = window.open(url, '_blank');
            if (previewWindow) {
                previewWindow.opener = null;
                return;
            }
            window.location.assign(url);
        };
        const navigateMailClickSequence = (sequence, url) => {
            openMailPreviewWindow(url);
            if (mailClickSequence === sequence) {
                mailClickSequence = null;
            }
        };

        mailsList.addEventListener('click', (event) => {
            const eventElement = getEventElement(event.target);
            if (eventElement && eventElement.closest('button')) {
                return;
            }
            const item = eventElement ? eventElement.closest('.team4all-mail-list__item[data-team4all-mail-open-url]') : null;
            if (!item || mailOpenWithAttachmentsUrl === '') {
                return;
            }
            const openUrl = (item.dataset.team4allMailOpenUrl || '').trim();
            if (openUrl === '') {
                return;
            }
            let mailEntry = {};
            try {
                mailEntry = JSON.parse(item.dataset.team4allMailEntry || '{}');
            } catch (error) {
                console.error(error);
            }
            const storagePath = (mailEntry?.storagePath || '').trim();
            if (storagePath === '') {
                return;
            }

            const clickedAt = performance.now();
            const continuesSequence = mailClickSequence
                && mailClickSequence.item === item
                && clickedAt - mailClickSequence.lastClickAt <= mailMultiClickMaximumGapMilliseconds;
            if (!continuesSequence) {
                if (mailClickSequence?.timer) {
                    window.clearTimeout(mailClickSequence.timer);
                    navigateMailClickSequence(mailClickSequence, mailClickSequence.openUrl);
                }
                mailClickSequence = {
                    item,
                    count: 1,
                    lastClickAt: clickedAt,
                    openUrl,
                    timer: null,
                };
                return;
            }

            mailClickSequence.count += 1;
            mailClickSequence.lastClickAt = clickedAt;
            event.preventDefault();

            if (mailClickSequence.count === 2) {
                const sequence = mailClickSequence;
                sequence.timer = window.setTimeout(
                    () => navigateMailClickSequence(sequence, sequence.openUrl),
                    mailMultiClickMaximumGapMilliseconds,
                );
                return;
            }

            if (mailClickSequence.timer) {
                window.clearTimeout(mailClickSequence.timer);
            }
            const url = new URL(mailOpenWithAttachmentsUrl, window.location.origin);
            url.searchParams.set('storagePath', storagePath);
            navigateMailClickSequence(mailClickSequence, url.toString());
        });
    }

    if (documentsSearch) {
        documentsSearch.addEventListener('input', () => {
            applyDocumentsSearch();
        });
        documentsSearch.addEventListener('change', () => {
            applyDocumentsSearch();
        });
        documentsSearch.addEventListener('search', () => {
            applyDocumentsSearch();
        });
        documentsSearch.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
            }
        });
    }

    const scheduleMailSearch = () => {
        if (currentMailListKind !== 'imap') {
            applyMailsSearch();
            return;
        }

        window.clearTimeout(imapSearchReloadTimeout);
        imapSearchReloadTimeout = window.setTimeout(() => {
            imapSearchReloadTimeout = null;
            void loadImapMessages(true);
        }, 350);
    };

    const runMailSearch = () => {
        if (currentMailListKind !== 'imap') {
            applyMailsSearch();
            return;
        }

        window.clearTimeout(imapSearchReloadTimeout);
        imapSearchReloadTimeout = null;
        void loadImapMessages(true);
    };

    if (mailsSearch) {
        mailsSearch.addEventListener('input', () => {
            scheduleMailSearch();
        });
        mailsSearch.addEventListener('change', () => {
            runMailSearch();
        });
        mailsSearch.addEventListener('search', () => {
            runMailSearch();
        });
        mailsSearch.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                runMailSearch();
            }
        });
    }

    if (contactMergeSearch) {
        contactMergeSearch.addEventListener('input', () => {
            if (!activeMergeDialogState) {
                return;
            }

            activeMergeDialogState.selectedTarget = null;
            if (contactMergeSelection) {
                contactMergeSelection.textContent = 'Kein Zielkontakt ausgewählt';
            }
            updateMergeDialogConfirmState();
            renderMergeDialogResults();
        });

        contactMergeSearch.addEventListener('focus', () => {
            if (activeMergeDialogState) {
                renderMergeDialogResults();
            }
        });

        contactMergeSearch.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
            }
        });
    }

    if (documentDialogSearch) {
        documentDialogSearch.addEventListener('input', () => {
            if (!activeDocumentDialogState) {
                return;
            }

            activeDocumentDialogState.selectedContactUid = '';
            activeDocumentDialogState.selectedContactLabel = '';
            if (documentDialogSelection) {
                documentDialogSelection.textContent = 'Keine Karten-UID ausgewählt';
            }
            updateDocumentDialogConfirmState();
            renderDocumentDialogResults();
        });

        documentDialogSearch.addEventListener('focus', () => {
            if (activeDocumentDialogState) {
                renderDocumentDialogResults();
            }
        });
    }

    if (documentDialogSecondarySearch) {
        documentDialogSecondarySearch.addEventListener('input', () => {
            if (!activeDocumentDialogState) {
                return;
            }

            activeDocumentDialogState.selectedSecondaryContactUid = '';
            activeDocumentDialogState.selectedSecondaryContactLabel = '';
            if (documentDialogSecondarySelection) {
                documentDialogSecondarySelection.textContent = 'Keine sekundäre Karten-UID ausgewählt';
            }
            updateDocumentDialogConfirmState();
            renderDocumentDialogResults('secondary');
        });

        documentDialogSecondarySearch.addEventListener('focus', () => {
            if (activeDocumentDialogState) {
                renderDocumentDialogResults('secondary');
            }
        });
    }

    if (documentDialogSubject) {
        documentDialogSubject.addEventListener('input', () => {
            updateDocumentDialogConfirmState();
        });
    }

    if (documentDialogNote) {
        documentDialogNote.addEventListener('input', () => {
            updateDocumentDialogConfirmState();
        });
    }

    if (documentDialogDate) {
        documentDialogDate.addEventListener('input', () => {
            updateDocumentDialogConfirmState();
        });
    }

    if (mailDialogSearch) {
        mailDialogSearch.addEventListener('input', () => {
            if (!activeMailDialogState) {
                return;
            }

            activeMailDialogState.selectedContactUid = '';
            activeMailDialogState.selectedContactLabel = '';
            if (mailDialogSelection) {
                mailDialogSelection.textContent = 'Keine Karten-UID ausgewählt';
            }
            updateMailDialogConfirmState();
            renderMailDialogResults();
        });

        mailDialogSearch.addEventListener('focus', () => {
            if (activeMailDialogState) {
                renderMailDialogResults();
            }
        });
    }

    if (mailDialogSecondarySearch) {
        mailDialogSecondarySearch.addEventListener('input', () => {
            if (!activeMailDialogState) {
                return;
            }

            activeMailDialogState.selectedSecondaryContactUid = '';
            activeMailDialogState.selectedSecondaryContactLabel = '';
            if (mailDialogSecondarySelection) {
                mailDialogSecondarySelection.textContent = 'Keine sekundäre Karten-UID ausgewählt';
            }
            updateMailDialogConfirmState();
            renderMailDialogResults('secondary');
        });

        mailDialogSecondarySearch.addEventListener('focus', () => {
            if (activeMailDialogState) {
                renderMailDialogResults('secondary');
            }
        });
    }

    if (mailDialogSubject) {
        mailDialogSubject.addEventListener('input', () => {
            updateMailDialogConfirmState();
        });
    }

    if (mailDialogNote) {
        mailDialogNote.addEventListener('input', () => {
            updateMailDialogConfirmState();
        });
    }

    if (mailAttachmentList) {
        mailAttachmentList.addEventListener('change', () => {
            updateMailAttachmentConfirmState();
        });
    }

    if (mailAttachmentTarget) {
        mailAttachmentTarget.addEventListener('input', () => {
            updateMailAttachmentConfirmState();
        });
    }

    if (mailReplyEditor) {
        mailReplyEditor.addEventListener('paste', event => {
            const html = event.clipboardData?.getData('text/html') || '';
            if (html === '') return; // Plain-text paste keeps the browser's line breaks.
            event.preventDefault();
            // Import structure instead of foreign page styles. The same sanitizer
            // is used again when sending and when loading a reply/forward.
            insertHtmlIntoMailReplyEditor(html);
        });
        mailReplyEditor.addEventListener('input', () => {
            syncMailReplyPlainBody();
        });
    }

    if (mailReplyAttachmentFiles) {
        mailReplyAttachmentFiles.addEventListener('change', () => {
            addMailReplyUploadAttachments(mailReplyAttachmentFiles.files || []);
            mailReplyAttachmentFiles.value = '';
        });
    }

    if (documentImportSource) {
        documentImportSource.addEventListener('change', () => {
            syncDocumentImportSource();
        });
    }

    if (documentImportDate) {
        documentImportDate.addEventListener('change', () => {
            updateDocumentImportConfirmState();
        });
    }

    if (documentImportLocalFile) {
        documentImportLocalFile.addEventListener('change', () => {
            setActiveDocumentImportFile(documentImportLocalFile.files ? documentImportLocalFile.files[0] : null);
        });
    }

    if (documentImportLocalSection) {
        ['dragenter', 'dragover'].forEach((eventName) => {
            documentImportLocalSection.addEventListener(eventName, (event) => {
                event.preventDefault();
                event.stopPropagation();
                documentImportLocalSection.classList.add('team4all-document-import__dropzone--dragover');
            });
        });

        ['dragleave', 'dragend'].forEach((eventName) => {
            documentImportLocalSection.addEventListener(eventName, (event) => {
                event.preventDefault();
                event.stopPropagation();
                documentImportLocalSection.classList.remove('team4all-document-import__dropzone--dragover');
            });
        });

        documentImportLocalSection.addEventListener('drop', (event) => {
            event.preventDefault();
            event.stopPropagation();
            documentImportLocalSection.classList.remove('team4all-document-import__dropzone--dragover');
            const file = event.dataTransfer?.files ? event.dataTransfer.files[0] : null;
            if (file) {
                if (documentImportSource) {
                    documentImportSource.value = 'local';
                    syncDocumentImportSource();
                }
                if (documentImportLocalFile) {
                    documentImportLocalFile.value = '';
                }
                setActiveDocumentImportFile(file);
            }
        });
    }

    if (documentImportNextcloudPath) {
        documentImportNextcloudPath.addEventListener('input', () => {
            updateDocumentImportConfirmState();
        });
    }

    if (documentImportSendMail) {
        documentImportSendMail.addEventListener('change', () => {
            if (documentImportSendMail.checked) {
                fillDocumentImportMailDefaults();
            }
            syncDocumentImportMailSection();
        });
    }

    [documentImportMailRecipient, documentImportMailSubject, documentImportMailBody].forEach((field) => {
        if (field) {
            field.addEventListener('input', () => {
                updateDocumentImportConfirmState();
            });
        }
    });

    if (documentImportTopic) {
        documentImportTopic.addEventListener('input', () => {
            if (documentImportMailSubject && documentImportMailSubject.value.trim() === '') {
                documentImportMailSubject.value = documentImportTopic.value.trim();
            }
        });
    }

    if (documentImportSearch) {
        documentImportSearch.addEventListener('input', () => {
            if (!activeDocumentImportState) {
                return;
            }

            activeDocumentImportState.selectedContactUid = '';
            activeDocumentImportState.selectedContactLabel = '';
            if (documentImportSelection) {
                documentImportSelection.textContent = 'Keine Karten-UID ausgewählt';
            }
            renderDocumentImportResults();
        });

        documentImportSearch.addEventListener('focus', () => {
            if (activeDocumentImportState) {
                renderDocumentImportResults();
            }
        });
    }

    root.addEventListener('contextmenu', (event) => {
        const eventElement = getEventElement(event.target);
        const trigger = eventElement ? eventElement.closest('.team4all-contact-trigger[data-team4all-context-kind]') : null;
        if (!trigger) {
            hideGroupMenu();
            return;
        }

        event.preventDefault();

        openGroupMenu({
            kind: trigger.getAttribute('data-team4all-context-kind') || 'leader',
            company: trigger.getAttribute('data-team4all-group-company') || '',
            title: trigger.getAttribute('data-team4all-detail-title') || trigger.getAttribute('data-team4all-note-title') || '',
            uid: trigger.getAttribute('data-team4all-detail-uid') || '',
            uri: trigger.getAttribute('data-team4all-detail-uri') || '',
            addressBookId: trigger.getAttribute('data-team4all-detail-address-book-id') || '',
            leaderManual: trigger.getAttribute('data-team4all-leader-manual') === '1',
        }, event.clientX, event.clientY);
    });

    if (groupMoveDialog) {
        groupMoveDialog.addEventListener('click', (event) => {
            if (event.target === groupMoveDialog) {
                closeMoveDialog();
            }
        });
    }

    if (contactMergeDialog) {
        contactMergeDialog.addEventListener('click', (event) => {
            if (event.target === contactMergeDialog) {
                closeMergeDialog();
            }
        });
    }

    if (trashDialog) {
        trashDialog.addEventListener('click', (event) => {
            if (event.target === trashDialog) {
                closeTrashDialog();
            }
        });
    }

    if (templateDialog) {
        templateDialog.addEventListener('click', (event) => {
            if (event.target === templateDialog) {
                closeTemplateDialog();
            }
        });
    }

    if (documentImportDialog) {
        documentImportDialog.addEventListener('click', (event) => {
            if (event.target === documentImportDialog) {
                closeDocumentImportDialog();
            }
        });
    }

    if (templateDialogSelect) {
        templateDialogSelect.addEventListener('change', () => {
            updateGeneratedTemplateFileName();
        });
    }

    if (templateDialogTopic) {
        templateDialogTopic.addEventListener('input', () => {
            syncTemplateParameterIntoParametersField('thema', templateDialogTopic.value || '');
        });
    }

    if (templateDialogUnit) {
        templateDialogUnit.addEventListener('input', () => {
            syncTemplateParameterIntoParametersField('einheit', templateDialogUnit.value || '');
        });
    }

    if (templateDialogReference) {
        templateDialogReference.addEventListener('input', () => {
            syncTemplateParameterIntoParametersField('ihr_zeichen', templateDialogReference.value || '');
        });
    }

    if (groupMoveCancelButton) {
        groupMoveCancelButton.addEventListener('click', (event) => {
            event.preventDefault();
            closeMoveDialog();
        });
    }

    if (groupMoveConfirmButton) {
        groupMoveConfirmButton.addEventListener('click', (event) => {
            event.preventDefault();
            const moveAction = activeGroupMenuState?.kind === 'member' ? moveContact : moveGroup;
            void moveAction().catch((error) => {
                console.error(error);
                closeMoveDialog();
            });
        });
    }

    const closeTopmostOverlay = () => {
        const isOpen = (element) => Boolean(element && !element.hidden && element.style.display !== 'none');

        if (isOpen(collectionProgressDialog)) {
            collectionPreparationInBackground = true;
            hideCollectionProgress();
            return true;
        }

        const overlays = [
            [mailAttachmentDialog, closeMailAttachmentDialog],
            [mailReplyDialog, requestCloseMailReplyDialog],
            [mailDialog, closeMailDialog],
            [documentImportDialog, closeDocumentImportDialog],
            [templateDialog, closeTemplateDialog],
            [trashDialog, closeTrashDialog],
            [documentDialog, closeDocumentDialog],
            [contactMergeDialog, closeMergeDialog],
            [groupMoveDialog, closeMoveDialog],
            [collectionDrawer, closeCollectionDrawer],
        ];
        const openOverlay = overlays.find(([element]) => isOpen(element));
        if (!openOverlay) {
            return false;
        }

        openOverlay[1]();
        return true;
    };

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        if (closeTopmostOverlay()) {
            event.preventDefault();
            event.stopPropagation();
            return;
        }

        hideGroupMenu();
    });

    if (search) {
        search.addEventListener('input', () => {
            applySearch();
            scheduleContactListReload();
        });
        search.addEventListener('change', () => {
            applySearch();
            scheduleContactListReload();
        });
        search.addEventListener('search', () => {
            applySearch();
            scheduleContactListReload();
        });
        applySearch();
    }

    if (contactList) {
        contactList.addEventListener('scroll', maybeLoadMoreContactsOnScroll, { passive: true });
        window.requestAnimationFrame(maybeLoadMoreContactsOnScroll);
    }

    if (documentsPanel) {
        documentsPanel.addEventListener('scroll', maybeLoadMoreUnassignedDocumentsOnScroll, { passive: true });
        window.requestAnimationFrame(maybeLoadMoreUnassignedDocumentsOnScroll);
    }

    if (mailsPanel) {
        mailsPanel.addEventListener('scroll', maybeLoadMoreImapMessagesOnScroll, { passive: true });
        window.requestAnimationFrame(maybeLoadMoreImapMessagesOnScroll);
    }

    Object.entries(favoriteFilterButtons).forEach(([type, button]) => {
        button?.addEventListener('click', () => {
            favoriteFilters[type] = !favoriteFilters[type];
            updateFavoriteButton(button, favoriteFilters[type], true);
            refreshFavoriteView();
            if (type === 'mail' && favoriteFilters.mail && currentMailListKind === 'unassigned') {
                void loadRemainingUnassignedFavoriteMails();
            }
        });
    });
    void loadFavorites();
    window.setInterval(() => {
        if (document.visibilityState !== 'hidden') {
            void loadFavorites();
        }
    }, 30000);

    showEmptyDetails();
    showEmptyNotes();
    showUnassignedDocuments();
    renderMails(unassignedMails, 'unassigned');
    void loadImapAccounts();
    registerNoteEditor(notesSingleContent);
    registerNoteEditor(notesLeaderContent);
    registerNoteEditor(notesMemberContent);
    registerDetailEditor(detailEditors.single);
    updateMailComposeButtonState();
    renderCollectionBasket();
    void loadCollectionBasket().catch((error) => console.error(error));

    window.setInterval(() => {
        if (document.visibilityState === 'hidden') {
            return;
        }

        void refreshContactList();
    }, 30000);
})();

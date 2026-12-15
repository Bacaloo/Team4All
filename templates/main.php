<?php

declare(strict_types=1);

script('team4all', ['note-images', 'recipient-groups', 'main']);
style('team4all', 'main');

$urlGenerator = \OCP\Server::get(\OCP\IURLGenerator::class);
$contactRefreshIconUrl = image_path('core', 'actions/change.svg');
$contactClearIconUrl = image_path('core', 'actions/close.svg');
$trashIconUrl = image_path('core', 'actions/delete.svg');
$frontendFilterGroups = $_['frontendFilterGroups'] ?? [];
$movableAddressBooks = $_['movableAddressBooks'] ?? [];
$unassignedDocuments = $_['unassignedDocuments'] ?? [];
$unassignedDocumentTotal = (int)($_['unassignedDocumentTotal'] ?? count($unassignedDocuments));
$unassignedMails = $_['unassignedMails'] ?? [];
$unassignedMailTotal = (int)($_['unassignedMailTotal'] ?? count($unassignedMails));
$userTimeZone = (string)($_['userTimeZone'] ?? '');
$isAdmin = (bool)($_['isAdmin'] ?? false);
?>
<div
    id="team4all-root"
    data-recipient-groups-url="<?= p($urlGenerator->linkToRoute('team4all.recipientGroup.index')) ?>"
    class="team4all-root"
    data-team4all-favorites-url="<?= p($urlGenerator->linkToRoute('team4all.favorite.index')) ?>"
    data-team4all-group-move-url="<?= p($urlGenerator->linkToRoute('team4all.page.moveGroup')) ?>"
    data-team4all-team-leader-url="<?= p($urlGenerator->linkToRoute('team4all.page.setTeamLeader')) ?>"
    data-team4all-group-delete-url="<?= p($urlGenerator->linkToRoute('team4all.page.deleteGroup')) ?>"
    data-team4all-group-vcard-url="<?= p($urlGenerator->linkToRoute('team4all.page.downloadGroupVCard')) ?>"
    data-team4all-contact-move-url="<?= p($urlGenerator->linkToRoute('team4all.page.moveContact')) ?>"
    data-team4all-contact-merge-url="<?= p($urlGenerator->linkToRoute('team4all.page.mergeContact')) ?>"
    data-team4all-contact-vcard-url="<?= p($urlGenerator->linkToRoute('team4all.page.downloadContactVCard')) ?>"
    data-team4all-contact-delete-url="<?= p($urlGenerator->linkToRoute('team4all.page.deleteContact')) ?>"
    data-team4all-contact-email-append-url="<?= p($urlGenerator->linkToRoute('team4all.page.appendContactEmail')) ?>"
    data-team4all-document-assign-url="<?= p($urlGenerator->linkToRoute('team4all.page.assignDocument')) ?>"
    data-team4all-document-private-url="<?= p($urlGenerator->linkToRoute('team4all.page.setDocumentPrivate')) ?>"
    data-team4all-document-copy-url="<?= p($urlGenerator->linkToRoute('team4all.page.copyDocument')) ?>"
    data-team4all-document-delete-url="<?= p($urlGenerator->linkToRoute('team4all.page.deleteDocumentPermanently')) ?>"
    data-team4all-document-import-url="<?= p($urlGenerator->linkToRoute('team4all.page.importDocument')) ?>"
    data-team4all-unassigned-documents-url="<?= p($urlGenerator->linkToRoute('team4all.page.listUnassignedDocuments')) ?>"
    data-team4all-document-search-url="<?= p($urlGenerator->linkToRoute('team4all.page.searchDocuments')) ?>"
    data-team4all-document-template-list-url="<?= p($urlGenerator->linkToRoute('team4all.page.listDocumentTemplates')) ?>"
    data-team4all-document-template-create-url="<?= p($urlGenerator->linkToRoute('team4all.page.createDocumentFromTemplate')) ?>"
    data-team4all-imap-accounts-url="<?= p($urlGenerator->linkToRoute('team4all.page.listImapAccounts')) ?>"
    data-team4all-imap-messages-url="<?= p($urlGenerator->linkToRoute('team4all.page.listImapMessages')) ?>"
    data-team4all-mail-contact-suggestions-url="<?= p($urlGenerator->linkToRoute('team4all.page.suggestMailContacts')) ?>"
    data-team4all-imap-archive-url="<?= p($urlGenerator->linkToRoute('team4all.page.archiveImapMessage')) ?>"
    data-team4all-imap-move-url="<?= p($urlGenerator->linkToRoute('team4all.page.moveImapMessage')) ?>"
    data-team4all-imap-delete-url="<?= p($urlGenerator->linkToRoute('team4all.page.deleteImapMessage')) ?>"
    data-team4all-mail-assign-url="<?= p($urlGenerator->linkToRoute('team4all.page.assignMail')) ?>"
    data-team4all-contact-mails-url="<?= p($urlGenerator->linkToRoute('team4all.page.listContactMails')) ?>"
    data-team4all-unassigned-mails-url="<?= p($urlGenerator->linkToRoute('team4all.page.listUnassignedMails')) ?>"
    data-team4all-mail-open-url="<?= p($urlGenerator->linkToRoute('team4all.page.openMail')) ?>"
    data-team4all-mail-open-with-attachments-url="<?= p($urlGenerator->linkToRoute('team4all.page.openMailWithAttachments')) ?>"
    data-team4all-mail-original-url="<?= p($urlGenerator->linkToRoute('team4all.page.openOriginalMail')) ?>"
    data-team4all-mail-preview-url="<?= p($urlGenerator->linkToRoute('team4all.page.previewMail')) ?>"
    data-team4all-mail-attachments-url="<?= p($urlGenerator->linkToRoute('team4all.page.listMailAttachments')) ?>"
    data-team4all-mail-attachments-export-url="<?= p($urlGenerator->linkToRoute('team4all.page.exportMailAttachments')) ?>"
    data-team4all-mail-recipients-url="<?= p($urlGenerator->linkToRoute('team4all.page.searchMailRecipients')) ?>"
    data-team4all-mail-compose-draft-url="<?= p($urlGenerator->linkToRoute('team4all.page.prepareNewMail')) ?>"
    data-team4all-mail-reply-draft-url="<?= p($urlGenerator->linkToRoute('team4all.page.prepareMailReply')) ?>"
    data-team4all-mail-reply-send-url="<?= p($urlGenerator->linkToRoute('team4all.page.sendMailReply')) ?>"
    data-team4all-mail-retry-url="<?= p($urlGenerator->linkToRoute('team4all.page.retryMailDelivery')) ?>"
    data-team4all-mail-archived-delete-url="<?= p($urlGenerator->linkToRoute('team4all.page.deleteArchivedMail')) ?>"
    data-team4all-trash-list-url="<?= p($urlGenerator->linkToRoute('team4all.page.listOwnTrashEntries')) ?>"
    data-team4all-trash-restore-url="<?= p($urlGenerator->linkToRoute('team4all.page.restoreOwnTrashEntry')) ?>"
    data-team4all-collection-url="<?= p($urlGenerator->linkToRoute('team4all.collection.index')) ?>"
    data-team4all-collection-document-url="<?= p($urlGenerator->linkToRoute('team4all.collection.addDocument')) ?>"
    data-team4all-collection-mail-url="<?= p($urlGenerator->linkToRoute('team4all.collection.addMail')) ?>"
    data-team4all-collection-contact-url="<?= p($urlGenerator->linkToRoute('team4all.collection.addContact')) ?>"
    data-team4all-collection-remove-url="<?= p($urlGenerator->linkToRoute('team4all.collection.remove')) ?>"
    data-team4all-collection-clear-url="<?= p($urlGenerator->linkToRoute('team4all.collection.clear')) ?>"
    data-team4all-collection-reminder-url="<?= p($urlGenerator->linkToRoute('team4all.collection.snoozeReminder')) ?>"
    data-team4all-collection-preparation-url="<?= p($urlGenerator->linkToRoute('team4all.collection.startPreparation')) ?>"
    data-team4all-collection-preparation-process-url="<?= p($urlGenerator->linkToRoute('team4all.collection.processPreparation')) ?>"
    data-team4all-collection-preparation-status-url="<?= p($urlGenerator->linkToRoute('team4all.collection.preparationStatus')) ?>"
    data-team4all-collection-preparation-cancel-url="<?= p($urlGenerator->linkToRoute('team4all.collection.cancelPreparation')) ?>"
    data-team4all-user-time-zone="<?= p($userTimeZone) ?>"
    data-team4all-is-admin="<?= p($isAdmin ? '1' : '0') ?>"
    data-team4all-movable-address-books="<?= p(base64_encode(json_encode($movableAddressBooks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
    data-team4all-unassigned-documents="<?= p(base64_encode(json_encode($unassignedDocuments, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
    data-team4all-unassigned-document-total="<?= p((string)$unassignedDocumentTotal) ?>"
    data-team4all-unassigned-mails="<?= p(base64_encode(json_encode($unassignedMails, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
    data-team4all-unassigned-mail-total="<?= p((string)$unassignedMailTotal) ?>"
    style="--team4all-contact-refresh-icon:url('<?= p($contactRefreshIconUrl) ?>');--team4all-contact-clear-icon:url('<?= p($contactClearIconUrl) ?>');--team4all-trash-icon:url('<?= p($trashIconUrl) ?>');display:grid;grid-template-columns:20% repeat(3,minmax(0,1fr));grid-template-rows:auto minmax(0,1fr);gap:12px;padding:8px 12px 12px;min-height:calc(100vh - 50px);width:100%;max-width:none;box-sizing:border-box;align-items:stretch;align-content:stretch;"
>
    <section
        class="team4all-toolbar"
        aria-label="Kontaktsuche"
        style="grid-column:1 / -1;display:flex;align-items:center;justify-content:stretch;gap:16px;padding:10px 20px;border:1px solid rgba(15,23,42,.14);border-radius:20px;background:#fff;box-shadow:0 12px 30px rgba(15,23,42,.10);box-sizing:border-box;width:100%;"
    >
        <div class="team4all-toolbar__content">
            <?php if ($frontendFilterGroups !== []): ?>
                <div class="team4all-toolbar__filters" aria-label="Kontaktgruppenfilter">
                    <?php foreach ($frontendFilterGroups as $filterGroup): ?>
                        <button
                            type="button"
                            class="team4all-filter-chip"
                            data-team4all-filter-group="<?= p(mb_strtolower((string)$filterGroup)) ?>"
                            aria-pressed="false"
                        >
                            <?= p((string)$filterGroup) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <label class="team4all-search">
                <span class="team4all-search__icon" aria-hidden="true"></span>
                <input id="team4all-contact-search" type="search" placeholder="Kontakte suchen" autocomplete="off" aria-label="Kontakte suchen" />
            </label>
            <button
                type="button"
                id="team4all-trash-open"
                class="team4all-toolbar__action team4all-toolbar__action--icon"
                aria-label="Papierkorb öffnen"
                title="Papierkorb öffnen"
            ></button>
            <button type="button" id="team4all-recipient-groups-open">Team4All-Gruppen</button>
            <button type="button" id="team4all-dispatches-open">Versandnachweise</button>
            <button type="button" id="team4all-collection-open" class="team4all-collection-open" aria-label="Sammelkorb öffnen" title="Sammelkorb öffnen">
                <span aria-hidden="true">🧺</span>
                <span>Sammelkorb</span>
                <span id="team4all-collection-count" class="team4all-collection-count">0</span>
            </button>
        </div>
    </section>

    <aside
        class="team4all-sidebar"
        aria-label="Kontaktebereich"
        style="display:flex;flex-direction:column;gap:12px;height:100%;min-height:0;padding:14px 16px 16px;border:1px solid rgba(15,23,42,.14);border-radius:20px;background:#fff;box-shadow:0 12px 30px rgba(15,23,42,.10);box-sizing:border-box;"
    >
        <div class="team4all-sidebar__header">
            <h2>Kontakte</h2>
            <button
                type="button"
                id="team4all-contact-refresh"
                class="team4all-sidebar__refresh"
                aria-label="Kontakte neu laden"
                title="Kontakte neu laden"
            ></button>
        </div>
		<?php
			$team4AllGroups = $_['team4AllGroups'] ?? [];
			$team4AllContactTotal = (int)($_['team4AllContactTotal'] ?? 0);
			$team4AllContactNextOffset = (int)($_['team4AllContactNextOffset'] ?? count($team4AllGroups));
			$team4AllContactHasMore = (bool)($_['team4AllContactHasMore'] ?? false);
		?>
		<div class="team4all-contact-list">
			<?php if ($team4AllGroups === []): ?>
				<div class="team4all-contact-placeholder">
					<strong>Keine Kontakte gefunden</strong>
					<span>Fuer die Kontaktgruppe <code>Team4All</code> wurden noch keine Kontakte gefunden.</span>
				</div>
			<?php else: ?>
				<ul class="team4all-contact-groups">
					<?php foreach ($team4AllGroups as $entry): ?>
						<?php if ($entry['type'] === 'person' && $entry['person'] !== null): ?>
							<li class="team4all-contact-group team4all-contact-group--person">
								<span
									role="button"
									tabindex="0"
									class="team4all-contact-item team4all-contact-item--single team4all-contact-trigger team4all-contact-trigger--text"
									data-team4all-contact-search="<?= p(mb_strtolower($entry['person']['searchText'])) ?>"
									data-team4all-contact-groups="<?= p(base64_encode(json_encode($entry['person']['contactGroups'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
									data-team4all-note-mode="single"
									data-team4all-note-title="<?= p($entry['person']['name']) ?>"
									data-team4all-note-uid="<?= p($entry['person']['uid']) ?>"
									data-team4all-note-uri="<?= p($entry['person']['uri']) ?>"
									data-team4all-note-address-book-id="<?= p((string)$entry['person']['addressBookId']) ?>"
									data-team4all-note-content="<?= p(base64_encode($entry['person']['note'])) ?>"
									data-team4all-detail-mode="single"
									data-team4all-detail-title="<?= p($entry['person']['name']) ?>"
									data-team4all-detail-company="<?= p($entry['person']['companyDisplay'] ?? $entry['person']['company']) ?>"
									data-team4all-detail-uid="<?= p($entry['person']['uid']) ?>"
									data-team4all-detail-uri="<?= p($entry['person']['uri']) ?>"
									data-team4all-detail-address-book-id="<?= p((string)$entry['person']['addressBookId']) ?>"
									data-team4all-detail-prefix="<?= p(base64_encode($entry['person']['prefix'])) ?>"
									data-team4all-detail-first-name="<?= p(base64_encode($entry['person']['firstName'])) ?>"
									data-team4all-detail-last-name="<?= p(base64_encode($entry['person']['lastName'])) ?>"
									data-team4all-detail-address-type="<?= p($entry['person']['addressType']) ?>"
									data-team4all-detail-street-address="<?= p(base64_encode($entry['person']['streetAddress'])) ?>"
									data-team4all-detail-postal-code="<?= p(base64_encode($entry['person']['postalCode'])) ?>"
									data-team4all-detail-locality="<?= p(base64_encode($entry['person']['locality'])) ?>"
									data-team4all-detail-addresses="<?= p(base64_encode(json_encode($entry['person']['addresses'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
									data-team4all-detail-telephones="<?= p(base64_encode($entry['person']['telephones'])) ?>"
									data-team4all-detail-telephone-entries="<?= p(base64_encode(json_encode($entry['person']['telephoneEntries'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
									data-team4all-detail-emails="<?= p(base64_encode($entry['person']['emails'])) ?>"
									data-team4all-detail-contact-groups="<?= p(base64_encode(json_encode($entry['person']['contactGroups'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
									data-team4all-documents="<?= p(base64_encode(json_encode($entry['person']['documents'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
								>
									<strong><?= p($entry['person']['name']) ?></strong>
								</span>
							</li>
							<?php continue; ?>
						<?php endif; ?>
						<li class="team4all-contact-group" data-team4all-company-key="<?= p((string)($entry['companyKey'] ?? '')) ?>">
							<?php if ($entry['leader'] !== null): ?>
								<button
									type="button"
									class="team4all-contact-group__header team4all-contact-trigger team4all-contact-trigger--header"
									data-team4all-context-kind="leader"
									data-team4all-contact-search="<?= p(mb_strtolower($entry['leader']['searchText'])) ?>"
									data-team4all-contact-groups="<?= p(base64_encode(json_encode($entry['leader']['contactGroups'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
									data-team4all-group-company="<?= p($entry['company']) ?>"
									data-team4all-leader-manual="<?= p(($entry['leaderIsManual'] ?? false) ? '1' : '0') ?>"
									data-team4all-note-mode="leader"
									data-team4all-note-title="<?= p($entry['leader']['name']) ?>"
									data-team4all-note-uid="<?= p($entry['leader']['uid']) ?>"
									data-team4all-note-uri="<?= p($entry['leader']['uri']) ?>"
									data-team4all-note-address-book-id="<?= p((string)$entry['leader']['addressBookId']) ?>"
									data-team4all-note-content="<?= p(base64_encode($entry['leader']['note'])) ?>"
									data-team4all-leader-title="<?= p($entry['leader']['name']) ?>"
									data-team4all-leader-uid="<?= p($entry['leader']['uid']) ?>"
									data-team4all-leader-uri="<?= p($entry['leader']['uri']) ?>"
									data-team4all-leader-address-book-id="<?= p((string)$entry['leader']['addressBookId']) ?>"
									data-team4all-leader-content="<?= p(base64_encode($entry['leader']['note'])) ?>"
									data-team4all-detail-mode="leader"
									data-team4all-detail-title="<?= p($entry['leader']['name']) ?>"
									data-team4all-detail-company="<?= p($entry['leader']['companyDisplay'] ?? $entry['leader']['company']) ?>"
									data-team4all-detail-uid="<?= p($entry['leader']['uid']) ?>"
									data-team4all-detail-uri="<?= p($entry['leader']['uri']) ?>"
									data-team4all-detail-address-book-id="<?= p((string)$entry['leader']['addressBookId']) ?>"
									data-team4all-detail-prefix="<?= p(base64_encode($entry['leader']['prefix'])) ?>"
									data-team4all-detail-first-name="<?= p(base64_encode($entry['leader']['firstName'])) ?>"
									data-team4all-detail-last-name="<?= p(base64_encode($entry['leader']['lastName'])) ?>"
									data-team4all-detail-address-type="<?= p($entry['leader']['addressType']) ?>"
									data-team4all-detail-street-address="<?= p(base64_encode($entry['leader']['streetAddress'])) ?>"
									data-team4all-detail-postal-code="<?= p(base64_encode($entry['leader']['postalCode'])) ?>"
									data-team4all-detail-locality="<?= p(base64_encode($entry['leader']['locality'])) ?>"
									data-team4all-detail-addresses="<?= p(base64_encode(json_encode($entry['leader']['addresses'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
									data-team4all-detail-telephones="<?= p(base64_encode($entry['leader']['telephones'])) ?>"
									data-team4all-detail-telephone-entries="<?= p(base64_encode(json_encode($entry['leader']['telephoneEntries'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
									data-team4all-detail-emails="<?= p(base64_encode($entry['leader']['emails'])) ?>"
									data-team4all-detail-contact-groups="<?= p(base64_encode(json_encode($entry['leader']['contactGroups'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
									data-team4all-leader-detail-title="<?= p($entry['leader']['name']) ?>"
									data-team4all-leader-detail-uid="<?= p($entry['leader']['uid']) ?>"
									data-team4all-leader-detail-uri="<?= p($entry['leader']['uri']) ?>"
									data-team4all-leader-detail-address-book-id="<?= p((string)$entry['leader']['addressBookId']) ?>"
									data-team4all-leader-detail-prefix="<?= p(base64_encode($entry['leader']['prefix'])) ?>"
									data-team4all-leader-detail-first-name="<?= p(base64_encode($entry['leader']['firstName'])) ?>"
									data-team4all-leader-detail-last-name="<?= p(base64_encode($entry['leader']['lastName'])) ?>"
									data-team4all-leader-detail-address-type="<?= p($entry['leader']['addressType']) ?>"
									data-team4all-leader-detail-street-address="<?= p(base64_encode($entry['leader']['streetAddress'])) ?>"
									data-team4all-leader-detail-postal-code="<?= p(base64_encode($entry['leader']['postalCode'])) ?>"
									data-team4all-leader-detail-locality="<?= p(base64_encode($entry['leader']['locality'])) ?>"
									data-team4all-leader-detail-addresses="<?= p(base64_encode(json_encode($entry['leader']['addresses'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
									data-team4all-leader-detail-telephones="<?= p(base64_encode($entry['leader']['telephones'])) ?>"
									data-team4all-leader-detail-telephone-entries="<?= p(base64_encode(json_encode($entry['leader']['telephoneEntries'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
									data-team4all-leader-detail-emails="<?= p(base64_encode($entry['leader']['emails'])) ?>"
									data-team4all-leader-detail-contact-groups="<?= p(base64_encode(json_encode($entry['leader']['contactGroups'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
									data-team4all-documents="<?= p(base64_encode(json_encode($entry['documents'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
								>
									<span class="team4all-contact-group__title">
										<strong><?= p($entry['company'] !== '' ? $entry['company'] : $entry['leader']['name']) ?></strong>
										<?php if (($entry['company'] ?? '') !== '' && trim((string)$entry['leader']['name']) !== '' && mb_strtolower(trim((string)$entry['leader']['name'])) !== mb_strtolower(trim((string)$entry['company']))): ?>
											<span class="team4all-contact-group__leader-name"><?= p($entry['leader']['name']) ?></span>
										<?php endif; ?>
										<?php if (($entry['leaderIsManual'] ?? false) === true): ?>
											<span class="team4all-contact-group__leader-badge">manuell zugeordnet</span>
										<?php endif; ?>
									</span>
								</button>
							<?php else: ?>
								<div class="team4all-contact-group__header">
									<strong><?= p($entry['company']) ?></strong>
								</div>
							<?php endif; ?>
							<?php if ($entry['members'] !== []): ?>
								<ul class="team4all-contact-items team4all-contact-items--indented">
									<?php foreach ($entry['members'] as $member): ?>
										<li>
											<span
											role="button"
											tabindex="0"
											class="team4all-contact-item team4all-contact-trigger team4all-contact-trigger--text"
											data-team4all-context-kind="member"
											data-team4all-group-company="<?= p($entry['company']) ?>"
											data-team4all-contact-search="<?= p(mb_strtolower($member['searchText'])) ?>"
											data-team4all-contact-groups="<?= p(base64_encode(json_encode($member['contactGroups'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
											data-team4all-note-mode="<?= p($entry['leader'] !== null ? 'member' : 'single') ?>"
											data-team4all-note-title="<?= p($member['name']) ?>"
												data-team4all-note-uid="<?= p($member['uid']) ?>"
											data-team4all-note-uri="<?= p($member['uri']) ?>"
											data-team4all-note-address-book-id="<?= p((string)$member['addressBookId']) ?>"
											data-team4all-note-content="<?= p(base64_encode($member['note'])) ?>"
											data-team4all-detail-mode="<?= p($entry['leader'] !== null ? 'member' : 'single') ?>"
											data-team4all-detail-title="<?= p($member['name']) ?>"
											data-team4all-detail-company="<?= p($member['companyDisplay'] ?? $member['company']) ?>"
											data-team4all-detail-uid="<?= p($member['uid']) ?>"
											data-team4all-detail-uri="<?= p($member['uri']) ?>"
											data-team4all-detail-address-book-id="<?= p((string)$member['addressBookId']) ?>"
											data-team4all-detail-prefix="<?= p(base64_encode($member['prefix'])) ?>"
											data-team4all-detail-first-name="<?= p(base64_encode($member['firstName'])) ?>"
											data-team4all-detail-last-name="<?= p(base64_encode($member['lastName'])) ?>"
											data-team4all-detail-address-type="<?= p($member['addressType']) ?>"
											data-team4all-detail-street-address="<?= p(base64_encode($member['streetAddress'])) ?>"
											data-team4all-detail-postal-code="<?= p(base64_encode($member['postalCode'])) ?>"
											data-team4all-detail-locality="<?= p(base64_encode($member['locality'])) ?>"
											data-team4all-detail-addresses="<?= p(base64_encode(json_encode($member['addresses'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
											data-team4all-detail-telephones="<?= p(base64_encode($member['telephones'])) ?>"
											data-team4all-detail-telephone-entries="<?= p(base64_encode(json_encode($member['telephoneEntries'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
											data-team4all-detail-emails="<?= p(base64_encode($member['emails'])) ?>"
											data-team4all-detail-contact-groups="<?= p(base64_encode(json_encode($member['contactGroups'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
											data-team4all-documents="<?= p(base64_encode(json_encode($member['documents'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
											<?php if ($entry['leader'] !== null): ?>
												data-team4all-leader-title="<?= p($entry['leader']['name']) ?>"
												data-team4all-leader-uid="<?= p($entry['leader']['uid']) ?>"
												data-team4all-leader-uri="<?= p($entry['leader']['uri']) ?>"
												data-team4all-leader-address-book-id="<?= p((string)$entry['leader']['addressBookId']) ?>"
												data-team4all-leader-content="<?= p(base64_encode($entry['leader']['note'])) ?>"
												data-team4all-leader-detail-title="<?= p($entry['leader']['name']) ?>"
												data-team4all-leader-detail-uid="<?= p($entry['leader']['uid']) ?>"
												data-team4all-leader-detail-uri="<?= p($entry['leader']['uri']) ?>"
												data-team4all-leader-detail-address-book-id="<?= p((string)$entry['leader']['addressBookId']) ?>"
												data-team4all-leader-detail-prefix="<?= p(base64_encode($entry['leader']['prefix'])) ?>"
												data-team4all-leader-detail-first-name="<?= p(base64_encode($entry['leader']['firstName'])) ?>"
												data-team4all-leader-detail-last-name="<?= p(base64_encode($entry['leader']['lastName'])) ?>"
												data-team4all-leader-detail-address-type="<?= p($entry['leader']['addressType']) ?>"
												data-team4all-leader-detail-street-address="<?= p(base64_encode($entry['leader']['streetAddress'])) ?>"
												data-team4all-leader-detail-postal-code="<?= p(base64_encode($entry['leader']['postalCode'])) ?>"
												data-team4all-leader-detail-locality="<?= p(base64_encode($entry['leader']['locality'])) ?>"
												data-team4all-leader-detail-addresses="<?= p(base64_encode(json_encode($entry['leader']['addresses'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
												data-team4all-leader-detail-telephones="<?= p(base64_encode($entry['leader']['telephones'])) ?>"
												data-team4all-leader-detail-telephone-entries="<?= p(base64_encode(json_encode($entry['leader']['telephoneEntries'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
												data-team4all-leader-detail-emails="<?= p(base64_encode($entry['leader']['emails'])) ?>"
												data-team4all-leader-detail-contact-groups="<?= p(base64_encode(json_encode($entry['leader']['contactGroups'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')) ?>"
											<?php endif; ?>
										>
											<strong><?= p($member['name']) ?></strong>
											</span>
										</li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php if ($team4AllContactHasMore): ?>
					<div
						class="team4all-contact-list__load-more"
						data-team4all-contacts-load-more="true"
						data-team4all-contacts-next-offset="<?= p((string)$team4AllContactNextOffset) ?>"
						aria-live="polite"
					>
						<span>Weitere Kontakte werden geladen...</span>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
    </aside>

	<div id="team4all-group-menu" class="team4all-group-menu" hidden>
		<button type="button" id="team4all-group-menu-teamleader" class="team4all-group-menu__action" data-team4all-group-action="teamleader">Als Teamleader festlegen</button>
		<button type="button" class="team4all-group-menu__action" data-team4all-group-action="move">Verschieben</button>
		<button type="button" class="team4all-group-menu__action" data-team4all-group-action="merge">Zusammenführen</button>
		<button type="button" class="team4all-group-menu__action" data-team4all-group-action="delete">Löschen</button>
		<button type="button" class="team4all-group-menu__action" data-team4all-group-action="vcard">vCard</button>
	</div>

	<div id="team4all-group-move-dialog" class="team4all-group-dialog" hidden>
		<div class="team4all-group-dialog__surface">
			<h3 id="team4all-group-move-dialog-title">Kontakt verschieben</h3>
			<p id="team4all-group-move-dialog-label" class="team4all-group-dialog__label"></p>
			<label class="team4all-group-dialog__field">
				<span>Zieladressbuch</span>
				<select id="team4all-group-move-target"></select>
			</label>
			<div class="team4all-group-dialog__actions">
				<button type="button" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-group-dialog-action="cancel">Abbrechen</button>
				<button type="button" class="team4all-group-dialog__button" data-team4all-group-dialog-action="confirm">Verschieben</button>
			</div>
		</div>
	</div>

	<div id="team4all-contact-merge-dialog" class="team4all-group-dialog" hidden>
		<div class="team4all-group-dialog__surface team4all-document-dialog__surface">
			<h3 id="team4all-contact-merge-dialog-title">Kontakt zusammenführen</h3>
			<p id="team4all-contact-merge-dialog-label" class="team4all-group-dialog__label"></p>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Zielkontakt suchen</span>
					<div class="team4all-document-dialog__search">
						<input
							id="team4all-contact-merge-search"
							type="search"
							class="team4all-details__input"
							placeholder="Kontakt suchen"
							autocomplete="off"
							aria-label="Zielkontakt für Zusammenführung suchen"
						/>
						<div id="team4all-contact-merge-results" class="team4all-document-dialog__results" hidden></div>
					</div>
				</label>
				<div id="team4all-contact-merge-selection" class="team4all-document-dialog__selection">Kein Zielkontakt ausgewählt</div>
			</div>
			<div class="team4all-group-dialog__actions">
				<button type="button" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-contact-merge-action="cancel">Abbrechen</button>
				<button type="button" id="team4all-contact-merge-confirm" class="team4all-group-dialog__button" data-team4all-contact-merge-action="confirm" disabled>Zusammenführen</button>
			</div>
		</div>
	</div>

	<div id="team4all-document-dialog" class="team4all-group-dialog" hidden>
		<div class="team4all-group-dialog__surface team4all-document-dialog__surface">
			<h3 id="team4all-document-dialog-title">Dokument verwalten</h3>
			<p id="team4all-document-dialog-label" class="team4all-group-dialog__label"></p>
			<div class="team4all-document-dialog__section team4all-document-dialog__button-row">
				<button type="button" id="team4all-document-dialog-collect" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-document-dialog-action="collect">In Sammelkorb</button>
				<button type="button" id="team4all-document-dialog-private" class="team4all-group-dialog__button team4all-group-dialog__button--secondary team4all-document-dialog__private-button" data-team4all-document-dialog-action="private" aria-pressed="false">Privat markieren</button>
				<button type="button" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-document-dialog-action="copy">Kopie erstellen</button>
				<button type="button" class="team4all-group-dialog__button team4all-group-dialog__button--danger team4all-document-dialog__delete-button" data-team4all-document-dialog-action="delete">Datei vollständig löschen</button>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Dateiname</span>
					<input
						id="team4all-document-dialog-file-name"
						type="text"
						class="team4all-details__input"
						readonly
						aria-label="Dateiname"
					/>
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Betreff/Inhalt</span>
					<input
						id="team4all-document-dialog-subject"
						type="text"
						class="team4all-details__input"
						placeholder="Betreff"
						autocomplete="off"
						aria-label="Dokument-Betreff"
					/>
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Notiz</span>
					<textarea
						id="team4all-document-dialog-note"
						class="team4all-details__input"
						rows="3"
						placeholder="Notiz zum Dokument"
						aria-label="Notiz zum Dokument"
					></textarea>
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Datum</span>
					<input
						id="team4all-document-dialog-date"
						type="date"
						class="team4all-details__input"
						aria-label="Dokumentdatum"
					/>
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Kontakt per Karten-UID zuordnen</span>
					<div class="team4all-document-dialog__search">
						<input
							id="team4all-document-dialog-search"
							type="search"
							class="team4all-details__input"
							placeholder="Kontakt suchen"
							autocomplete="off"
							aria-label="Kontakt für Dokumentzuordnung suchen"
						/>
						<div id="team4all-document-dialog-results" class="team4all-document-dialog__results" hidden></div>
					</div>
				</label>
				<div id="team4all-document-dialog-selection" class="team4all-document-dialog__selection">Keine Karten-UID ausgewählt</div>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Sekundäre Kontaktzuordnung</span>
					<div class="team4all-document-dialog__search">
						<input
							id="team4all-document-dialog-secondary-search"
							type="search"
							class="team4all-details__input"
							placeholder="Kontakt suchen"
							autocomplete="off"
							aria-label="Sekundären Kontakt für Dokumentzuordnung suchen"
						/>
						<div id="team4all-document-dialog-secondary-results" class="team4all-document-dialog__results" hidden></div>
					</div>
				</label>
				<div id="team4all-document-dialog-secondary-selection" class="team4all-document-dialog__selection">Keine sekundäre Karten-UID ausgewählt</div>
			</div>
			<div class="team4all-group-dialog__actions">
				<button type="button" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-document-dialog-action="cancel">Zurück</button>
				<button type="button" id="team4all-document-dialog-confirm" class="team4all-group-dialog__button" data-team4all-document-dialog-action="confirm" disabled>OK</button>
			</div>
		</div>
	</div>

	<div id="team4all-document-import-dialog" class="team4all-group-dialog" hidden>
		<div class="team4all-group-dialog__surface team4all-document-dialog__surface">
			<h3>Dokument einfügen</h3>
			<p class="team4all-group-dialog__label">Die Datei wird in den Team4All-Dokumentordner kopiert und nach den Team4All-Regeln benannt.</p>
			<div id="team4all-document-import-message" class="team4all-document-dialog__selection" hidden></div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Quelle</span>
					<select id="team4all-document-import-source" class="team4all-details__input">
						<option value="local">Lokale Datei</option>
						<option value="nextcloud">Nextcloud-Datei</option>
					</select>
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Speicherdatum</span>
					<input
						id="team4all-document-import-date"
						type="date"
						class="team4all-details__input"
						required
						aria-label="Speicherdatum des eingefügten Dokuments"
					/>
				</label>
			</div>
			<div id="team4all-document-import-local-section" class="team4all-document-dialog__section team4all-document-import__dropzone">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Datei</span>
					<input
						id="team4all-document-import-local-file"
						type="file"
						class="team4all-details__input"
						aria-label="Lokale Datei auswählen"
					/>
				</label>
				<div id="team4all-document-import-local-label" class="team4all-document-dialog__selection">Datei auswählen oder hier ablegen</div>
			</div>
			<div id="team4all-document-import-nextcloud-section" class="team4all-document-dialog__section" hidden>
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Nextcloud-Pfad</span>
					<div class="team4all-document-dialog__search">
						<input
							id="team4all-document-import-nextcloud-path"
							type="text"
							class="team4all-details__input"
							placeholder="/Pfad/zur/Datei.pdf"
							autocomplete="off"
							aria-label="Nextcloud-Dateipfad"
						/>
						<button type="button" id="team4all-document-import-nextcloud-picker" class="team4all-group-dialog__button team4all-group-dialog__button--secondary">Auswählen</button>
					</div>
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Einheit</span>
					<input
						id="team4all-document-import-unit"
						type="text"
						class="team4all-details__input"
						placeholder="z. B. Einheit 01"
						autocomplete="off"
						aria-label="Einheit für das eingefügte Dokument"
					/>
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Thema</span>
					<input
						id="team4all-document-import-topic"
						type="text"
						class="team4all-details__input"
						placeholder="z. B. Betriebskostenabrechnung"
						autocomplete="off"
						aria-label="Thema für das eingefügte Dokument"
					/>
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Kontakt per Karten-UID verknüpfen</span>
					<div class="team4all-document-dialog__search">
						<input
							id="team4all-document-import-search"
							type="search"
							class="team4all-details__input"
							placeholder="Kontakt suchen"
							autocomplete="off"
							aria-label="Kontakt für eingefügtes Dokument suchen"
						/>
						<div id="team4all-document-import-results" class="team4all-document-dialog__results" hidden></div>
					</div>
				</label>
				<div id="team4all-document-import-selection" class="team4all-document-dialog__selection">Keine Karten-UID ausgewählt</div>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-document-dialog__checkbox">
					<input id="team4all-document-import-send-mail" type="checkbox" />
					<span>Nach dem Import per Mail senden</span>
				</label>
			</div>
			<div id="team4all-document-import-mail-section" class="team4all-document-dialog__section" hidden>
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Empfänger-Mailadresse</span>
					<input
						id="team4all-document-import-mail-recipient"
						type="email"
						class="team4all-details__input"
						placeholder="name@example.org"
						autocomplete="email"
						aria-label="Empfänger-Mailadresse für den Versand"
					/>
				</label>
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Mail-Betreff</span>
					<input
						id="team4all-document-import-mail-subject"
						type="text"
						class="team4all-details__input"
						placeholder="Anschreiben"
						autocomplete="off"
						aria-label="Betreff für den Mailversand"
					/>
				</label>
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Mail-Text</span>
					<textarea
						id="team4all-document-import-mail-body"
						class="team4all-details__textarea"
						rows="6"
						aria-label="Text für den Mailversand"
					></textarea>
				</label>
			</div>
			<div class="team4all-group-dialog__actions">
				<button type="button" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-document-import-action="cancel">Zurück</button>
				<button type="button" id="team4all-document-import-confirm" class="team4all-group-dialog__button" data-team4all-document-import-action="confirm" disabled>Einfügen</button>
			</div>
		</div>
	</div>

	<div id="team4all-mail-dialog" class="team4all-group-dialog" hidden>
		<div class="team4all-group-dialog__surface team4all-document-dialog__surface">
			<h3 id="team4all-mail-dialog-title">Mail verwalten</h3>
			<p id="team4all-mail-dialog-label" class="team4all-group-dialog__label"></p>
			<div class="team4all-document-dialog__section team4all-document-dialog__button-row">
				<button type="button" id="team4all-mail-dialog-collect" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-mail-dialog-action="collect">In Sammelkorb</button>
				<button type="button" id="team4all-mail-dialog-private" class="team4all-group-dialog__button team4all-group-dialog__button--secondary team4all-document-dialog__private-button" data-team4all-mail-dialog-action="private" aria-pressed="false">Privat markieren</button>
				<button type="button" id="team4all-mail-dialog-open" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-mail-dialog-action="open">Vorschau öffnen</button>
				<button type="button" id="team4all-mail-dialog-original" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-mail-dialog-action="original">Original öffnen</button>
				<button type="button" id="team4all-mail-dialog-attachments" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-mail-dialog-action="attachments">Anhänge bereitstellen</button>
				<button type="button" id="team4all-mail-dialog-reply" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-mail-dialog-action="reply">Antworten</button>
				<button type="button" id="team4all-mail-dialog-forward" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-mail-dialog-action="forward">Weiterleiten</button>
				<button type="button" id="team4all-mail-dialog-retry" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-mail-dialog-action="retry">Erneuter Versand</button>
				<button type="button" id="team4all-mail-dialog-move" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-mail-dialog-action="move">Verschieben</button>
				<button type="button" id="team4all-mail-dialog-archived-delete" class="team4all-group-dialog__button team4all-group-dialog__button--danger" data-team4all-mail-dialog-action="delete-archived">Mail löschen</button>
				<button type="button" id="team4all-mail-dialog-delete" class="team4all-group-dialog__button team4all-group-dialog__button--danger" data-team4all-mail-dialog-action="delete">In Papierkorb verschieben</button>
			</div>
			<div id="team4all-mail-dialog-message" class="team4all-document-dialog__selection" hidden></div>
			<div id="team4all-mail-dialog-move-section" class="team4all-document-dialog__section" hidden>
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Zielpostfach</span>
					<select id="team4all-mail-dialog-move-target" class="team4all-details__input" aria-label="Zielpostfach für IMAP-Verschiebung"></select>
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Betreff</span>
					<input id="team4all-mail-dialog-subject" type="text" class="team4all-details__input" autocomplete="off" aria-label="Mail-Betreff fürs Archiv" />
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Notiz</span>
					<textarea
						id="team4all-mail-dialog-note"
						class="team4all-details__input"
						rows="3"
						placeholder="Notiz zur Mail"
						aria-label="Notiz zur Mail"
					></textarea>
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Von</span>
					<input id="team4all-mail-dialog-from" type="text" class="team4all-details__input" readonly aria-label="Mail-Absender" />
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Datum</span>
					<input id="team4all-mail-dialog-date" type="text" class="team4all-details__input" readonly aria-label="Mail-Datum" />
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Kontakt per Karten-UID zuordnen</span>
					<div class="team4all-document-dialog__search">
						<input
							id="team4all-mail-dialog-search"
							type="search"
							class="team4all-details__input"
							placeholder="Kontakt suchen"
							autocomplete="off"
							aria-label="Kontakt für Mailzuordnung suchen"
						/>
						<div id="team4all-mail-dialog-results" class="team4all-document-dialog__results" hidden></div>
					</div>
				</label>
				<div id="team4all-mail-dialog-selection" class="team4all-document-dialog__selection">Keine Karten-UID ausgewählt</div>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Sekundäre Kontaktzuordnung</span>
					<div class="team4all-document-dialog__search">
						<input
							id="team4all-mail-dialog-secondary-search"
							type="search"
							class="team4all-details__input"
							placeholder="Kontakt suchen"
							autocomplete="off"
							aria-label="Sekundären Kontakt für Mailzuordnung suchen"
						/>
						<div id="team4all-mail-dialog-secondary-results" class="team4all-document-dialog__results" hidden></div>
					</div>
				</label>
				<div id="team4all-mail-dialog-secondary-selection" class="team4all-document-dialog__selection">Keine sekundäre Karten-UID ausgewählt</div>
			</div>
			<div class="team4all-group-dialog__actions">
				<button type="button" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-mail-dialog-action="cancel">Zurück</button>
				<button type="button" id="team4all-mail-dialog-confirm" class="team4all-group-dialog__button" data-team4all-mail-dialog-action="confirm" disabled>OK</button>
			</div>
		</div>
	</div>

	<div id="team4all-mail-attachment-dialog" class="team4all-group-dialog" hidden>
		<div class="team4all-group-dialog__surface team4all-document-dialog__surface">
			<h3>Mailanhänge bereitstellen</h3>
			<p id="team4all-mail-attachment-label" class="team4all-group-dialog__label"></p>
			<div id="team4all-mail-attachment-message" class="team4all-document-dialog__selection" hidden></div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Zielordner in Nextcloud</span>
					<input id="team4all-mail-attachment-target" type="text" class="team4all-details__input" value="Team4All/Downloads" autocomplete="off" />
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<ul id="team4all-mail-attachment-list" class="team4all-mail-attachment-dialog__list"></ul>
			</div>
			<div class="team4all-group-dialog__actions">
				<button type="button" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-mail-attachment-action="cancel">Zurück</button>
				<button type="button" id="team4all-mail-attachment-confirm" class="team4all-group-dialog__button" data-team4all-mail-attachment-action="confirm" disabled>Bereitstellen</button>
			</div>
		</div>
	</div>

	<div id="team4all-mail-reply-dialog" class="team4all-group-dialog" hidden>
		<div class="team4all-group-dialog__surface team4all-document-dialog__surface team4all-mail-reply-dialog__surface">
			<h3 id="team4all-mail-reply-title">Mail beantworten</h3>
			<div id="team4all-mail-reply-message" class="team4all-document-dialog__selection" hidden></div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Absender</span>
					<select id="team4all-mail-reply-sender" class="team4all-details__input"></select>
				</label>
			</div>

			<div class="team4all-document-dialog__section team4all-mail-reply-dialog__grid">
				<div class="team4all-group-dialog__field team4all-document-dialog__field team4all-mail-recipient">
					<label for="team4all-mail-reply-to">An</label>
					<input id="team4all-mail-reply-to" type="text" class="team4all-details__input" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="team4all-mail-reply-to-options" />
					<div id="team4all-mail-recipient-groups"></div>
				</div>
				<div class="team4all-group-dialog__field team4all-document-dialog__field team4all-mail-recipient">
					<label for="team4all-mail-reply-cc">Cc</label>
					<input id="team4all-mail-reply-cc" type="text" class="team4all-details__input" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="team4all-mail-reply-cc-options" />
				</div>
				<div class="team4all-group-dialog__field team4all-document-dialog__field team4all-mail-recipient">
					<label for="team4all-mail-reply-bcc">Bcc</label>
					<input id="team4all-mail-reply-bcc" type="text" class="team4all-details__input" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="team4all-mail-reply-bcc-options" />
				</div>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Betreff</span>
					<input id="team4all-mail-reply-subject" type="text" class="team4all-details__input" autocomplete="off" />
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<div class="team4all-group-dialog__field team4all-document-dialog__field team4all-mail-reply-dialog__field">
					<span id="team4all-mail-reply-editor-label">Nachricht</span>
					<div class="team4all-mail-reply-dialog__toolbar" aria-label="Text formatieren">
						<button type="button" class="team4all-mail-reply-dialog__tool" data-team4all-mail-reply-format="bold" title="Fett"><strong>B</strong></button>
						<button type="button" class="team4all-mail-reply-dialog__tool" data-team4all-mail-reply-format="italic" title="Kursiv"><em>I</em></button>
						<button type="button" class="team4all-mail-reply-dialog__tool" data-team4all-mail-reply-format="underline" title="Unterstrichen"><u>U</u></button>
						<button type="button" class="team4all-mail-reply-dialog__tool" data-team4all-mail-reply-format="unordered-list" title="Unsortierte Liste">•</button>
						<button type="button" class="team4all-mail-reply-dialog__tool" data-team4all-mail-reply-format="ordered-list" title="Sortierte Liste">1.</button>
						<button type="button" class="team4all-mail-reply-dialog__swatch team4all-mail-reply-dialog__swatch--black" data-team4all-mail-reply-color="#111827" title="Schwarz"></button>
						<button type="button" class="team4all-mail-reply-dialog__swatch team4all-mail-reply-dialog__swatch--red" data-team4all-mail-reply-color="#b91c1c" title="Rot"></button>
						<button type="button" class="team4all-mail-reply-dialog__swatch team4all-mail-reply-dialog__swatch--blue" data-team4all-mail-reply-color="#1d4ed8" title="Blau"></button>
						<button type="button" class="team4all-mail-reply-dialog__swatch team4all-mail-reply-dialog__swatch--yellow" data-team4all-mail-reply-color="#ca8a04" title="Gelb"></button>
					</div>
					<div id="team4all-mail-reply-editor" class="team4all-details__textarea team4all-mail-reply-dialog__body team4all-mail-reply-dialog__editor" contenteditable="true" role="textbox" aria-labelledby="team4all-mail-reply-editor-label" aria-multiline="true"></div>
					<textarea id="team4all-mail-reply-body" class="team4all-mail-reply-dialog__plain" hidden></textarea>
				</div>
			</div>
			<div class="team4all-document-dialog__section team4all-mail-reply-dialog__grid">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Textbaustein</span>
					<select id="team4all-mail-reply-textblock" class="team4all-details__input"></select>
				</label>
				<div class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>&nbsp;</span>
					<button type="button" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-mail-reply-action="insert-textblock">Einfügen</button>
				</div>
			</div>
			<div class="team4all-document-dialog__section">
				<div class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Anhänge</span>
					<div class="team4all-mail-reply-dialog__attachments-toolbar">
						<button type="button" id="team4all-mail-reply-add-collection" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-mail-reply-action="add-collection">Sammelkorb anhängen (<span id="team4all-mail-reply-collection-count">0</span>)</button>
						<button type="button" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-mail-reply-action="add-upload-attachment">Datei hochladen</button>
						<button type="button" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-mail-reply-action="add-nextcloud-attachment">Aus Nextcloud wählen</button>
						<input id="team4all-mail-reply-attachment-files" type="file" multiple hidden>
					</div>
					<ul id="team4all-mail-reply-attachments" class="team4all-mail-reply-dialog__attachments" hidden></ul>
				</div>
			</div>
			<div class="team4all-document-dialog__section team4all-mail-send-options">
				<div class="team4all-group-dialog__field team4all-document-dialog__field">
					<span id="team4all-mail-schedule-label">Versandtermin</span>
					<details id="team4all-mail-schedule" class="team4all-mail-schedule">
						<summary aria-label="Versandtermin ein- oder ausklappen"><span id="team4all-mail-schedule-summary"></span></summary>
						<label class="team4all-group-dialog__field" for="team4all-mail-scheduled-at">
							<span>Datum und Uhrzeit (optional)</span>
							<input id="team4all-mail-scheduled-at" type="datetime-local" step="60" class="team4all-details__input" aria-describedby="team4all-mail-schedule-hint" />
						</label>
						<small id="team4all-mail-schedule-hint">Leer = sofort. Geplante Mails werden alle fünf Minuten auf Fälligkeit geprüft und auch nach dem Abmelden versandt. <span id="team4all-mail-schedule-timezone"></span></small>
					</details>
				</div>
				<label class="team4all-group-dialog__field team4all-document-dialog__field" for="team4all-mail-priority">
					<span>Dringlichkeit</span>
					<select id="team4all-mail-priority" class="team4all-details__input">
						<option value="normal">Normal</option>
						<option value="high">Hoch</option>
						<option value="low">Niedrig</option>
					</select>
				</label>
			</div>
			<div class="team4all-group-dialog__actions">
				<button type="button" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-mail-reply-action="cancel">Zurück</button>
				<button type="button" id="team4all-mail-reply-send" class="team4all-group-dialog__button" data-team4all-mail-reply-action="send">Senden und archivieren</button>
			</div>
		</div>
	</div>

	<div id="team4all-collection-progress-dialog" class="team4all-group-dialog" hidden>
		<div class="team4all-group-dialog__surface team4all-collection-progress__surface" role="dialog" aria-modal="true" aria-labelledby="team4all-collection-progress-title">
			<h3 id="team4all-collection-progress-title">Sammelkorb wird bereitgestellt</h3>
			<p id="team4all-collection-progress-label">Vorbereitung wird gestartet …</p>
			<progress id="team4all-collection-progress" max="100" value="0">0 %</progress>
			<p id="team4all-collection-progress-detail" class="team4all-group-dialog__label"></p>
			<div class="team4all-group-dialog__actions">
				<button type="button" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-collection-progress-action="background">Im Hintergrund fortsetzen</button>
				<button type="button" class="team4all-group-dialog__button team4all-group-dialog__button--danger" data-team4all-collection-progress-action="cancel">Abbrechen</button>
			</div>
		</div>
	</div>

	<div id="team4all-template-dialog" class="team4all-group-dialog" hidden>
		<div class="team4all-group-dialog__surface team4all-document-dialog__surface">
			<h3>Neues Dokument aus Vorlage</h3>
			<p class="team4all-group-dialog__label">Vorlagen liegen im Ordner <code>Dokumente/Vorlagen</code>.</p>
			<div id="team4all-template-dialog-message" class="team4all-document-dialog__selection" hidden></div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Vorlage</span>
					<select id="team4all-template-dialog-select" class="team4all-details__input"></select>
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Einheit</span>
					<input
						id="team4all-template-dialog-unit"
						type="text"
						class="team4all-details__input"
						placeholder="z. B. Vertrieb"
						autocomplete="off"
						aria-label="Einheit für das neue Dokument"
					/>
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Ihr Zeichen</span>
					<input
						id="team4all-template-dialog-reference"
						type="text"
						class="team4all-details__input"
						placeholder="z. B. AZ-2026-04-25"
						autocomplete="off"
						aria-label="Ihr Zeichen für das neue Dokument"
					/>
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Thema</span>
					<input
						id="team4all-template-dialog-topic"
						type="text"
						class="team4all-details__input"
						placeholder="Ihr Schreiben vom ..."
						autocomplete="off"
						aria-label="Thema für das neue Dokument"
					/>
				</label>
			</div>
			<div class="team4all-document-dialog__section">
				<label class="team4all-group-dialog__field team4all-document-dialog__field">
					<span>Parameter (ein Eintrag pro Zeile: <code>schluessel=wert</code>)</span>
					<textarea
						id="team4all-template-dialog-params"
						class="team4all-notes__content"
						placeholder="firma=Beispiel GmbH&#10;objekt=Musterstraße 1&#10;ansprechpartner=Max Mustermann"
						spellcheck="true"
					></textarea>
				</label>
			</div>
			<div class="team4all-group-dialog__actions">
				<button type="button" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-template-dialog-action="cancel">Zurück</button>
				<button type="button" id="team4all-template-dialog-confirm" class="team4all-group-dialog__button" data-team4all-template-dialog-action="confirm">Erstellen</button>
			</div>
		</div>
	</div>

	<div id="team4all-trash-dialog" class="team4all-group-dialog" hidden>
		<div class="team4all-group-dialog__surface team4all-document-dialog__surface">
			<h3>Papierkorb</h3>
			<p class="team4all-group-dialog__label">Eigene Kontakt-Änderungen und Löschungen der letzten 30 Tage.</p>
			<div id="team4all-trash-message" class="team4all-document-dialog__selection" hidden></div>
			<div id="team4all-trash-list" class="team4all-trash-list"></div>
			<div class="team4all-group-dialog__actions">
				<button type="button" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-trash-action="close">Schließen</button>
			</div>
		</div>
	</div>

    <main class="team4all-main" aria-label="Arbeitsbereich" style="padding:0;min-width:0;height:100%;min-height:0;">
        <div
            class="team4all-main__panel"
            style="height:100%;min-height:0;width:100%;box-sizing:border-box;padding:10px 14px 14px;border:1px solid rgba(15,23,42,.14);border-radius:20px;background:#fff;box-shadow:0 12px 30px rgba(15,23,42,.10);"
        >
            <header class="team4all-main__panel-header team4all-main__panel-header--compact">
                <h2>Kontaktdaten</h2>
                <button
                    type="button"
                    id="team4all-contact-clear-selection"
                    class="team4all-main__panel-clear"
                    aria-label="Kontaktauswahl löschen"
                    title="Kontaktauswahl löschen"
                ></button>
            </header>
            <div id="team4all-details" class="team4all-details" data-mode="empty">
                <div id="team4all-details-empty" class="team4all-contact-placeholder">
                    <strong>Keine Kontaktdaten ausgewählt</strong>
                    <span>Bitte links einen Kontakt oder Gruppenleader anklicken.</span>
                </div>
                <div id="team4all-details-single" class="team4all-details__single" hidden>
                    <section
                        id="team4all-details-single-editor"
                        class="team4all-details__section"
                        data-team4all-contact-editor="true"
                    >
                        <h3 class="team4all-details__title">
                            <span id="team4all-details-single-title" class="team4all-details__title-name"></span>
                            <span id="team4all-details-single-company" class="team4all-details__title-company"></span>
                        </h3>
                        <div class="team4all-details__actions">
                            <button type="button" id="team4all-contact-collect" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" disabled>Als VCF in Sammelkorb</button>
                        </div>
                        <div class="team4all-details__grid">
                            <label class="team4all-details__field team4all-details__field--full">
                                <span>Anrede</span>
                                <input id="team4all-details-single-anrede" type="text" class="team4all-details__input" />
                            </label>
                            <label class="team4all-details__field team4all-details__field--full">
                                <span>Briefanrede</span>
                                <input id="team4all-details-single-briefanrede" type="text" class="team4all-details__input" />
                            </label>
                            <label class="team4all-details__field team4all-details__field--full">
                                <span>Titel</span>
                                <input id="team4all-details-single-prefix" type="text" class="team4all-details__input" />
                            </label>
                            <label class="team4all-details__field team4all-details__field--full">
                                <span>Vorname</span>
                                <input id="team4all-details-single-first-name" type="text" class="team4all-details__input" />
                            </label>
                            <label class="team4all-details__field team4all-details__field--full">
                                <span>Nachname</span>
                                <input id="team4all-details-single-last-name" type="text" class="team4all-details__input" />
                            </label>
                            <label class="team4all-details__field team4all-details__field--full">
                                <p id="team4all-details-single-address-origin" class="team4all-details__subtitle"></p>
                                <div id="team4all-details-single-addresses" class="team4all-details__addresses"></div>
                                <span>Straße &amp; Hausnummer</span>
                                <input id="team4all-details-single-street-address" type="text" class="team4all-details__input" spellcheck="true" />
                            </label>
                            <label class="team4all-details__field team4all-details__field--full">
                                <span>PLZ</span>
                                <div class="team4all-details__inline-row">
                                    <input id="team4all-details-single-postal-code" type="text" class="team4all-details__input team4all-details__input--postal" />
                                    <input id="team4all-details-single-locality" type="text" class="team4all-details__input" aria-label="Ort" />
                                </div>
                            </label>
                            <div class="team4all-details__field team4all-details__field--full">
                                <span>Telefonkontakte</span>
                                <div id="team4all-details-single-telephones" class="team4all-details__links"></div>
                            </div>
                            <div class="team4all-details__field team4all-details__field--full">
                                <span>Mailkontakte</span>
                                <div id="team4all-details-single-emails" class="team4all-details__links"></div>
                            </div>
                            <div class="team4all-details__field team4all-details__field--full">
                                <span>Kontaktgruppen</span>
                                <div id="team4all-details-single-contact-groups" class="team4all-details__links"></div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </main>

    <section
        class="team4all-main"
        aria-label="Arbeitsbereich Spalte 3"
        style="padding:0;min-width:0;height:100%;min-height:0;"
    >
        <div class="team4all-main__split-panels">
            <section class="team4all-main__panel team4all-main__panel--split">
                <header class="team4all-main__panel-header">
                    <h2>Mails <span id="team4all-mails-count" class="team4all-documents-count" hidden></span></h2>
                    <div class="team4all-main__panel-menu" aria-label="Mail-Menü">
                        <button type="button" id="team4all-mail-favorites-filter" class="team4all-favorite" aria-label="Favoritenfilter aus – nur Favoriten anzeigen" aria-pressed="false" title="Favoritenfilter aus – nur Favoriten anzeigen">☆</button>
                        <button type="button" id="team4all-mails-show-unassigned" class="team4all-main__panel-clear" aria-label="Nicht zugeordnete Mails anzeigen" title="Nicht zugeordnete Mails anzeigen"></button>
                        <button
                            type="button"
                            id="team4all-mail-compose-open"
                            class="team4all-main__panel-menu-button team4all-main__panel-menu-button--active"
                            aria-label="Neue Mail schreiben"
                            title="Neue Mail schreiben"
                            disabled
                        ></button>
                    </div>
                </header>
                <div id="team4all-mails" class="team4all-main__panel-body">
                    <div class="team4all-panel-controls">
                        <div class="team4all-mails-toolbar">
                            <select id="team4all-imap-account-select" aria-label="IMAP-Speicher"></select>
                            <button type="button" id="team4all-imap-refresh" class="button">aktualisieren</button>
                        </div>
                        <div class="team4all-mails-search">
                            <input
                                id="team4all-mails-search"
                                type="search"
                                placeholder="In Absender, Empfänger, Betreff und Inhalt suchen"
                                autocomplete="off"
                                aria-label="Mails in Absender, Empfänger, Betreff und Inhalt suchen"
                            />
                        </div>
                    </div>
                    <p id="team4all-mails-message" class="team4all-mail-message" hidden></p>
                    <div id="team4all-mails-empty" class="team4all-contact-placeholder">
                        <strong id="team4all-mails-empty-title">Keine Mail ausgewählt</strong>
                        <span id="team4all-mails-empty-copy">Bitte links einen Kontakt auswählen oder aktualisieren.</span>
                    </div>
                    <ul id="team4all-mails-list" class="team4all-mail-list" hidden></ul>
                </div>
            </section>
            <section class="team4all-main__panel team4all-main__panel--split">
                <header class="team4all-main__panel-header">
                    <h2>Dokumente <span id="team4all-documents-unassigned-count" class="team4all-documents-count" hidden></span></h2>
                    <div class="team4all-main__panel-menu" aria-label="Dokument-Menü">
                        <button type="button" id="team4all-document-favorites-filter" class="team4all-favorite" aria-label="Favoritenfilter aus – nur Favoriten anzeigen" aria-pressed="false" title="Favoritenfilter aus – nur Favoriten anzeigen">☆</button>
                        <button
                            type="button"
                            id="team4all-documents-show-unassigned"
                            class="team4all-main__panel-clear"
                            aria-label="Nicht zugeordnete Dokumente anzeigen"
                            title="Nicht zugeordnete Dokumente anzeigen"
                        ></button>
                        <button
                            type="button"
                            id="team4all-document-template-open"
                            class="team4all-main__panel-menu-button team4all-main__panel-menu-button--active"
                            aria-label="Neues Dokument aus Vorlage"
                            title="Neues Dokument aus Vorlage"
                        ></button>
                        <button
                            type="button"
                            id="team4all-document-import-open"
                            class="team4all-main__panel-menu-button team4all-main__panel-menu-button--active team4all-main__panel-menu-button--import"
                            aria-label="Dokument einfügen"
                            title="Dokument einfügen"
                        ></button>
                    </div>
                </header>
                <div id="team4all-documents" class="team4all-main__panel-body">
                    <div class="team4all-panel-controls">
                        <div class="team4all-documents-search">
                            <input
                                id="team4all-documents-search"
                                type="search"
                                placeholder="In Dateiname und Notiz suchen"
                                autocomplete="off"
                                aria-label="Dokumente in Dateiname und Notiz suchen"
                            />
                        </div>
                    </div>
                    <div id="team4all-documents-empty" class="team4all-contact-placeholder">
                        <strong id="team4all-documents-empty-title">Keine nicht zugeordneten Dokumente vorhanden</strong>
                        <span id="team4all-documents-empty-copy">Ohne ausgewählten Kontakt werden hier alle nicht zugeordneten Dokumente angezeigt.</span>
                    </div>
                    <ul id="team4all-documents-list" class="team4all-document-list" hidden></ul>
                </div>
            </section>
        </div>
    </section>

    <section
        class="team4all-main"
        aria-label="Arbeitsbereich Spalte 4"
        style="padding:0;min-width:0;height:100%;min-height:0;"
    >
        <div
            class="team4all-main__panel"
            style="height:100%;min-height:0;width:100%;box-sizing:border-box;padding:10px 14px 14px;border:1px solid rgba(15,23,42,.14);border-radius:20px;background:#fff;box-shadow:0 12px 30px rgba(15,23,42,.10);"
        >
            <h2>Notizen</h2>
            <div id="team4all-notes" class="team4all-notes" data-mode="empty">
                <div id="team4all-notes-empty" class="team4all-contact-placeholder">
                    <strong>Keine Notiz ausgewählt</strong>
                    <span>Bitte links einen Kontakt oder Gruppenleader anklicken.</span>
                </div>
                <div id="team4all-notes-single" class="team4all-notes__single" hidden>
                    <h3 id="team4all-notes-single-title" class="team4all-notes__title"></h3>
                    <div id="team4all-notes-single-content" class="team4all-notes__content team4all-notes__editor" contenteditable="false" role="textbox" aria-multiline="true" aria-label="Notiz" spellcheck="true"></div>
                    <div id="team4all-notes-single-content-images" class="team4all-note-images" hidden>
                        <div role="status" aria-live="polite"></div>
                    </div>
                </div>
                <div id="team4all-notes-split" class="team4all-notes__split" hidden>
                    <section class="team4all-notes__section">
                        <h3 id="team4all-notes-leader-title" class="team4all-notes__title"></h3>
                        <div id="team4all-notes-leader-content" class="team4all-notes__content team4all-notes__editor" contenteditable="false" role="textbox" aria-multiline="true" aria-label="Notiz" spellcheck="true"></div>
                    <div id="team4all-notes-leader-content-images" class="team4all-note-images" hidden>
                        <div role="status" aria-live="polite"></div>
                    </div>
                    </section>
                    <section id="team4all-notes-member-section" class="team4all-notes__section">
                        <h3 id="team4all-notes-member-title" class="team4all-notes__title"></h3>
                        <div id="team4all-notes-member-content" class="team4all-notes__content team4all-notes__editor" contenteditable="false" role="textbox" aria-multiline="true" aria-label="Notiz" spellcheck="true"></div>
                    <div id="team4all-notes-member-content-images" class="team4all-note-images" hidden>
                        <div role="status" aria-live="polite"></div>
                    </div>
                    </section>
                </div>
            </div>
        </div>
    </section>

    <dialog id="team4all-note-image-overlay" class="team4all-note-image-overlay" aria-label="Notizbild">
        <header><span>Notizbild</span><div><button type="button" data-note-image-remove hidden>Entfernen</button><button type="button" data-note-image-close aria-label="Bild schließen">Schließen</button></div></header>
        <div class="team4all-note-image-overlay__canvas"><img alt="Vergrößertes Notizbild"></div>
        <div role="status" aria-live="polite"></div>
    </dialog>

    <div id="team4all-collection-drawer" class="team4all-collection-drawer" hidden aria-hidden="true">
        <button type="button" class="team4all-collection-drawer__backdrop" data-team4all-collection-action="close" aria-label="Sammelkorb schließen"></button>
        <aside class="team4all-collection-drawer__panel" aria-label="Sammelkorb">
            <header class="team4all-collection-drawer__header">
                <div>
                    <h2>Sammelkorb</h2>
                    <p id="team4all-collection-summary">Keine Einträge</p>
                </div>
                <button type="button" class="team4all-collection-drawer__close" data-team4all-collection-action="close" aria-label="Schließen">×</button>
            </header>
            <div id="team4all-collection-reminder" class="team4all-collection-reminder" hidden>
                <strong>Der Sammelkorb ist schon länger gefüllt.</strong>
                <span>Möchtest du die Einträge prüfen oder den Korb leeren?</span>
                <button type="button" class="team4all-group-dialog__button team4all-group-dialog__button--secondary" data-team4all-collection-action="snooze">Später erinnern</button>
            </div>
            <p id="team4all-collection-message" class="team4all-mail-message" hidden></p>
            <div id="team4all-collection-empty" class="team4all-contact-placeholder">
                <strong>Der Sammelkorb ist leer</strong>
                <span>Füge bereits in Team4All vorhandene Dokumente, archivierte Mails oder Kontakte hinzu.</span>
            </div>
            <ul id="team4all-collection-list" class="team4all-collection-list" hidden></ul>
            <footer class="team4all-collection-drawer__footer">
                <button type="button" id="team4all-collection-clear" class="team4all-group-dialog__button team4all-group-dialog__button--danger" data-team4all-collection-action="clear" disabled>Sammelkorb leeren</button>
                <button type="button" id="team4all-collection-compose" class="team4all-group-dialog__button" data-team4all-collection-action="compose" disabled>Neue Mail mit Sammelkorb</button>
            </footer>
        </aside>
    </div>
</div>

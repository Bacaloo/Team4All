<?php

declare(strict_types=1);

namespace OCA\Team4All\Settings;

use OCA\Team4All\Service\AddressBookSelectionService;
use OCA\Team4All\Service\ContactGroupCatalogService;
use OCA\Team4All\Service\ContactGroupFilterService;
use OCA\Team4All\Service\ContactTrashService;
use OCA\Team4All\Service\DocumentAutoObjectAssignmentStatusService;
use OCA\Team4All\Service\DocumentReferenceSyncService;
use OCA\Team4All\Service\DocumentSyncStatusService;
use OCA\Team4All\Service\ExternalPolicyService;
use OCA\Team4All\Service\MailSettingsService;
use OCA\Team4All\Service\ReorganizationStatusService;
use OCA\Team4All\Service\TeamAddressBookCatalogService;
use OCA\Team4All\Service\UserDateTimeService;
use OCA\Team4All\Service\ViewCacheService;
use OCA\Team4All\Service\Work4AllContactMigrationReviewService;
use OCP\App\IAppManager;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\Settings\ISettings;

class AdminSettings implements ISettings {
	public function __construct(
		private TeamAddressBookCatalogService $teamAddressBookCatalogService,
		private AddressBookSelectionService $addressBookSelectionService,
		private ContactGroupCatalogService $contactGroupCatalogService,
		private ContactGroupFilterService $contactGroupFilterService,
		private ContactTrashService $contactTrashService,
		private DocumentAutoObjectAssignmentStatusService $documentAutoObjectAssignmentStatusService,
		private DocumentReferenceSyncService $documentReferenceSyncService,
		private DocumentSyncStatusService $documentSyncStatusService,
		private ExternalPolicyService $externalPolicyService,
		private MailSettingsService $mailSettingsService,
		private ReorganizationStatusService $reorganizationStatusService,
		private UserDateTimeService $userDateTimeService,
		private ViewCacheService $viewCacheService,
		private Work4AllContactMigrationReviewService $work4AllContactMigrationReviewService,
		private IAppManager $appManager,
		private IRequest $request,
		private IL10N $l10n,
		private IURLGenerator $urlGenerator,
	) {
	}

	public function getForm(): TemplateResponse {
		$addressBooksByUser = $this->teamAddressBookCatalogService->getSharedAddressBookOptionsForTeamByUser();
		$selectedAddressBookIdsByUser = [];
		$defaultAddressBookIdsByUser = [];
		$documentOverview = $this->documentReferenceSyncService->getOverview();
		$performanceMetrics = $this->viewCacheService->getIndexPerformanceMetrics();
		$contactTrashEntries = $this->contactTrashService->getActiveEntries(100);
		$bcontrolStatus = $this->externalPolicyService->getStatus();
		$reorganizationStatus = $this->reorganizationStatusService->getStatus();
		$documentSyncPendingQueuedAt = $this->documentSyncStatusService->getPendingQueuedAt();
		$documentSyncLastFailedAt = $this->documentSyncStatusService->getLastFailedAt();
		$documentAutoObjectAssignmentStatus = $this->documentAutoObjectAssignmentStatusService->getStatus();
		$documentOcrObjectAssignmentStatus = $this->documentAutoObjectAssignmentStatusService->getOcrStatus();
		$showUnassignedDocuments = $this->request->getParam('showUnassignedDocuments') === '1';
		$documentFileSearchQuery = trim((string)$this->request->getParam('documentFileSearch', ''));
		$documentFileSearch = $documentFileSearchQuery !== ''
			? $this->documentReferenceSyncService->searchFilesByNameInDocumentsFolder($documentFileSearchQuery)
			: null;
		$work4AllMigrationFilters = [
			'reviewStatus' => trim((string)$this->request->getParam('w4aReviewStatus', 'open')),
			'matchStatus' => trim((string)$this->request->getParam('w4aMatchStatus', 'all')),
			'sourceType' => trim((string)$this->request->getParam('w4aSourceType', 'all')),
			'query' => trim((string)$this->request->getParam('w4aQuery', '')),
			'offset' => max(0, (int)$this->request->getParam('w4aOffset', '0')),
		];
		$work4AllVCardSearchBridgeId = max(0, (int)$this->request->getParam('w4aUidSearchBridgeId', '0'));
		$work4AllVCardSearchQuery = trim((string)$this->request->getParam('w4aUidSearchQuery', ''));
		$work4AllContactMigrationSummary = $this->work4AllContactMigrationReviewService->getSummary();
		$work4AllContactMigrationPage = $this->work4AllContactMigrationReviewService->getPage($work4AllMigrationFilters);
		$work4AllVCardSearchResults = $work4AllVCardSearchBridgeId > 0 && $work4AllVCardSearchQuery !== ''
			? $this->work4AllContactMigrationReviewService->searchCards($work4AllVCardSearchQuery)
			: [];
		$work4AllSuggestedVCardSearch = $this->buildWork4AllSuggestedVCardSearch($work4AllContactMigrationPage, $work4AllVCardSearchBridgeId);

		foreach ($addressBooksByUser as $userEntry) {
			$userUid = trim((string)($userEntry['uid'] ?? ''));
			if ($userUid === '') {
				continue;
			}

			$selectedAddressBookIdsByUser[$userUid] = $this->addressBookSelectionService->getSelectedAddressBookIds($userUid);
			$defaultAddressBookIdsByUser[$userUid] = $this->addressBookSelectionService->getDefaultAddressBookId($userUid);
		}

		return new TemplateResponse('team4all', 'admin', [
			'addressBooksByUser' => $addressBooksByUser,
			'selectedAddressBookIdsByUser' => $selectedAddressBookIdsByUser,
			'defaultAddressBookIdsByUser' => $defaultAddressBookIdsByUser,
			'availableContactGroups' => $this->contactGroupCatalogService->getAvailableContactGroupsForTeam(),
			'selectedFrontendFilterGroups' => $this->contactGroupFilterService->getSelectedFrontendFilterGroups(),
			'work4AllContactMigrationSummary' => $work4AllContactMigrationSummary,
			'work4AllContactMigrationPage' => $work4AllContactMigrationPage,
			'work4AllContactMigrationMessage' => $this->buildWork4AllContactMigrationMessage(),
			'work4AllVCardSearchBridgeId' => $work4AllVCardSearchBridgeId,
			'work4AllVCardSearchQuery' => $work4AllVCardSearchQuery,
			'work4AllVCardSearchResults' => $work4AllVCardSearchResults,
			'work4AllSuggestedVCardSearch' => $work4AllSuggestedVCardSearch,
			'documentReferenceFiles' => $showUnassignedDocuments ? $this->documentReferenceSyncService->getUnassignedFileNames() : [],
			'documentFileSearchQuery' => $documentFileSearchQuery,
			'documentFileSearch' => $documentFileSearch,
			'documentReferenceTotal' => $documentOverview['total'],
			'documentReferenceUnassigned' => $documentOverview['unassigned'],
			'showUnassignedDocuments' => $showUnassignedDocuments,
			'documentSyncUrl' => $this->urlGenerator->linkToRoute('team4all.adminSettings.syncDocumentReferences'),
			'documentSyncMessage' => $this->buildDocumentSyncMessage(),
			'documentAutoObjectAssignmentMessage' => $this->buildDocumentAutoObjectAssignmentMessage(),
			'documentOcrObjectAssignmentMessage' => $this->buildDocumentOcrObjectAssignmentMessage(),
			'documentSyncLastCompletedAtLabel' => $this->userDateTimeService->formatTimestamp($this->documentSyncStatusService->getLastCompletedAt()),
			'documentSyncLastFileTotal' => $this->documentSyncStatusService->getLastFileTotal(),
			'documentSyncLastFolderTotal' => $this->documentSyncStatusService->getLastFolderTotal(),
			'documentSyncLastFolderPath' => $this->documentSyncStatusService->getLastFolderPath(),
			'documentSyncLastFailedAtLabel' => $this->userDateTimeService->formatTimestamp($documentSyncLastFailedAt),
			'documentSyncLastFailureMessage' => $this->documentSyncStatusService->getLastFailureMessage(),
			'documentSyncFailed' => $documentSyncLastFailedAt !== null,
			'documentSyncPending' => $documentSyncPendingQueuedAt !== null,
			'documentSyncPendingQueuedAtLabel' => $this->userDateTimeService->formatTimestamp($documentSyncPendingQueuedAt),
			'documentSyncExpectedStartLabel' => $documentSyncPendingQueuedAt !== null ? 'beim nächsten Background-Job-Lauf' : 'n/a',
			'documentAutoObjectAssignmentPending' => $documentAutoObjectAssignmentStatus['pendingQueuedAt'] !== null,
			'documentAutoObjectAssignmentPendingQueuedAtLabel' => $this->userDateTimeService->formatTimestamp($documentAutoObjectAssignmentStatus['pendingQueuedAt']),
			'documentAutoObjectAssignmentRunning' => (bool)$documentAutoObjectAssignmentStatus['running'],
			'documentAutoObjectAssignmentLastStartedAtLabel' => $this->userDateTimeService->formatTimestamp($documentAutoObjectAssignmentStatus['lastStartedAt']),
			'documentAutoObjectAssignmentLastCompletedAtLabel' => $this->userDateTimeService->formatTimestamp($documentAutoObjectAssignmentStatus['lastCompletedAt']),
			'documentAutoObjectAssignmentLastFinishedAtLabel' => $this->userDateTimeService->formatTimestamp($documentAutoObjectAssignmentStatus['lastFinishedAt']),
			'documentAutoObjectAssignmentLastFailedAtLabel' => $this->userDateTimeService->formatTimestamp($documentAutoObjectAssignmentStatus['lastFailedAt']),
			'documentAutoObjectAssignmentLastFailureMessage' => $documentAutoObjectAssignmentStatus['lastFailureMessage'],
			'documentAutoObjectAssignmentLastResult' => $documentAutoObjectAssignmentStatus['lastResult'],
			'documentOcrObjectAssignmentPending' => $documentOcrObjectAssignmentStatus['pendingQueuedAt'] !== null,
			'documentOcrObjectAssignmentPendingQueuedAtLabel' => $this->userDateTimeService->formatTimestamp($documentOcrObjectAssignmentStatus['pendingQueuedAt']),
			'documentOcrObjectAssignmentRunning' => (bool)$documentOcrObjectAssignmentStatus['running'],
			'documentOcrObjectAssignmentLastStartedAtLabel' => $this->userDateTimeService->formatTimestamp($documentOcrObjectAssignmentStatus['lastStartedAt']),
			'documentOcrObjectAssignmentLastFinishedAtLabel' => $this->userDateTimeService->formatTimestamp($documentOcrObjectAssignmentStatus['lastFinishedAt']),
			'documentOcrObjectAssignmentLastFailedAtLabel' => $this->userDateTimeService->formatTimestamp($documentOcrObjectAssignmentStatus['lastFailedAt']),
			'documentOcrObjectAssignmentLastFailureMessage' => $documentOcrObjectAssignmentStatus['lastFailureMessage'],
			'documentOcrObjectAssignmentLastResult' => $documentOcrObjectAssignmentStatus['lastResult'],
			'performanceMetrics' => $performanceMetrics,
			'performanceMetricsLastUpdatedAtLabel' => $this->userDateTimeService->formatTimestamp($performanceMetrics['lastUpdatedAt'] ?? null),
			'performanceMetricsResetMessage' => $this->buildPerformanceMetricsResetMessage(),
			'contactTrashEntries' => $this->formatContactTrashEntries($contactTrashEntries),
			'contactTrashRetentionDays' => $this->contactTrashService->getRetentionDays(),
			'contactTrashMessage' => $this->buildContactTrashMessage(),
			'bcontrolConfig' => $this->externalPolicyService->getConfig(),
			'bcontrolStatus' => $bcontrolStatus,
			'bcontrolCachedAtLabel' => $this->userDateTimeService->formatTimestamp((int)($bcontrolStatus['cachedAt'] ?? 0)),
			'bcontrolValidUntilLabel' => $this->userDateTimeService->formatDateTimeString(is_string($bcontrolStatus['validUntil'] ?? null) ? $bcontrolStatus['validUntil'] : null),
			'bcontrolMessage' => $this->buildBControlMessage(),
			'mailConfig' => $this->mailSettingsService->getConfig(),
			'mailConfigMessage' => $this->buildMailConfigMessage(),
			'reorganizationLastStartedAtLabel' => $this->userDateTimeService->formatTimestamp($reorganizationStatus['lastStartedAt']),
			'reorganizationLastCompletedAtLabel' => $this->userDateTimeService->formatTimestamp($reorganizationStatus['lastCompletedAt']),
			'reorganizationLastFailedAtLabel' => $this->userDateTimeService->formatTimestamp($reorganizationStatus['lastFailedAt']),
			'reorganizationLastFailureMessage' => $reorganizationStatus['lastFailureMessage'],
			'reorganizationLastSummary' => $reorganizationStatus['lastSummary'],
			'reorganizationNextScheduledAtLabel' => $this->userDateTimeService->formatTimestamp($reorganizationStatus['nextScheduledAt']),
			'showUnassignedDocumentsUrl' => $this->urlGenerator->getAbsoluteURL('/settings/admin/team4all?showUnassignedDocuments=1'),
			'userTimeZone' => $this->userDateTimeService->getCurrentUserTimeZoneName(),
			'pageTitle' => $this->l10n->t('Nutzbare Adressbücher'),
			'saveUrl' => $this->urlGenerator->linkToRoute('team4all.adminSettings.save'),
			'appVersion' => $this->appManager->getAppVersion('team4all'),
		]);
	}

	public function getSection(): string {
		return 'team4all';
	}

	public function getPriority(): int {
		return 10;
	}

	private function buildDocumentSyncMessage(): ?string {
		if ($this->request->getParam('t4aDocumentSyncQueued') === '1') {
			return 'Dokumentabgleich wurde als Hintergrundjob vorgemerkt.';
		}

		if ($this->request->getParam('t4aDocumentSync') !== '1') {
			return null;
		}

		$added = (int)$this->request->getParam('t4aDocumentSyncAdded', '0');
		$deleted = (int)$this->request->getParam('t4aDocumentSyncDeleted', '0');
		$total = (int)$this->request->getParam('t4aDocumentSyncTotal', '0');

		return sprintf(
			'Dokumentabgleich abgeschlossen: %d ergänzt, %d gelöscht, %d Einträge im Verzeichnis.',
			$added,
			$deleted,
			$total
		);
	}

	private function buildWork4AllContactMigrationMessage(): ?string {
		$result = trim((string)$this->request->getParam('t4aW4aMigrationResult', ''));
		if ($result === '') {
			return null;
		}

		$message = trim((string)$this->request->getParam('t4aW4aMigrationMessage', ''));
		if ($message !== '') {
			return $message;
		}

		return $result === 'success'
			? 'Prüfschritt wurde gespeichert.'
			: 'Prüfschritt konnte nicht gespeichert werden.';
	}

	private function buildMailConfigMessage(): ?string {
		$result = trim((string)$this->request->getParam('t4aMailConfigResult', ''));
		if ($result === '') {
			return null;
		}

		$message = trim((string)$this->request->getParam('t4aMailConfigMessage', ''));
		if ($message !== '') {
			return $message;
		}

		return $result === 'saved'
			? 'Mail-Einstellungen wurden gespeichert.'
			: 'Mail-Einstellungen konnten nicht gespeichert werden.';
	}

	/**
	 * @param array<string,mixed> $page
	 * @return array{bridgeId:int,query:string,results:list<array<string,mixed>>}
	 */
	private function buildWork4AllSuggestedVCardSearch(array $page, int $activeManualSearchBridgeId): array {
		$rows = is_array($page['rows'] ?? null) ? $page['rows'] : [];
		$row = is_array($rows[0] ?? null) ? $rows[0] : null;
		if ($row === null) {
			return [
				'bridgeId' => 0,
				'query' => '',
				'results' => [],
			];
		}

		$bridgeId = (int)($row['id'] ?? 0);
		if ($bridgeId <= 0 || $bridgeId === $activeManualSearchBridgeId) {
			return [
				'bridgeId' => $bridgeId,
				'query' => '',
				'results' => [],
			];
		}

		$query = $this->work4AllContactMigrationReviewService->buildSuggestedCardSearchQuery($row);
		return [
			'bridgeId' => $bridgeId,
			'query' => $query,
			'results' => $query !== '' ? $this->work4AllContactMigrationReviewService->searchCards($query, 5) : [],
		];
	}

	private function buildDocumentAutoObjectAssignmentMessage(): ?string {
		if ($this->request->getParam('t4aDocumentAutoObjectQueued') === '1') {
			return 'Automatische Objektzuordnung wurde als Background-Job vorgemerkt.';
		}

		$result = trim((string)$this->request->getParam('t4aDocumentAutoObjectAssign', ''));
		if ($result === '') {
			return null;
		}

		$message = trim((string)$this->request->getParam('t4aDocumentAutoObjectMessage', ''));
		if ($result !== '1') {
			return $message !== '' ? $message : 'Automatische Objektzuordnung konnte nicht gestartet werden.';
		}

		$processed = (int)$this->request->getParam('t4aDocumentAutoObjectProcessed', '0');
		$assigned = (int)$this->request->getParam('t4aDocumentAutoObjectAssigned', '0');
		$unsupported = (int)$this->request->getParam('t4aDocumentAutoObjectUnsupported', '0');
		$noUnit = (int)$this->request->getParam('t4aDocumentAutoObjectNoUnit', '0');
		$noObject = (int)$this->request->getParam('t4aDocumentAutoObjectNoObject', '0');
		$readFailed = (int)$this->request->getParam('t4aDocumentAutoObjectReadFailed', '0');
		$missingFile = (int)$this->request->getParam('t4aDocumentAutoObjectMissingFile', '0');

		return sprintf(
			'Automatische Objektzuordnung abgeschlossen: %d geprüft, %d zugeordnet, %d ohne erkannte Einheit, %d ohne passendes Objekt, %d nicht lesbar, %d Datei nicht gefunden, %d anderer Dateityp.',
			$processed,
			$assigned,
			$noUnit,
			$noObject,
			$readFailed,
			$missingFile,
			$unsupported
		);
	}

	private function buildDocumentOcrObjectAssignmentMessage(): ?string {
		if ($this->request->getParam('t4aDocumentOcrObjectQueued') === '1') {
			return 'OCR-Batch-Zuordnung wurde als Background-Job vorgemerkt.';
		}

		return null;
	}

	private function buildPerformanceMetricsResetMessage(): ?string {
		if ($this->request->getParam('t4aPerformanceMetricsReset') !== '1') {
			return null;
		}

		return 'Performance-Metriken wurden zurückgesetzt.';
	}

	private function buildContactTrashMessage(): ?string {
		$result = trim((string)$this->request->getParam('t4aTrashResult', ''));
		$message = trim((string)$this->request->getParam('t4aTrashMessage', ''));
		if ($result === '' || $message === '') {
			return null;
		}

		return $message;
	}

	private function buildBControlMessage(): ?string {
		$result = trim((string)$this->request->getParam('t4aBControlResult', ''));
		if ($result === 'refreshed') {
			return 'BControl-Richtlinie wurde erfolgreich abgerufen.';
		}
		if ($result === 'saved') {
			return trim((string)$this->request->getParam('t4aBControlMessage', 'BControl-Konfiguration wurde gespeichert.'));
		}
		if ($result === 'error') {
			return trim((string)$this->request->getParam('t4aBControlMessage', 'BControl-Richtlinie konnte nicht abgerufen werden.'));
		}

		return null;
	}

	/**
	 * @param list<array<string, mixed>> $entries
	 * @return list<array<string, mixed>>
	 */
	private function formatContactTrashEntries(array $entries): array {
		return array_map(function (array $entry): array {
			$entry['createdAtLabel'] = $this->userDateTimeService->formatDateTimeString(
				is_string($entry['createdAt'] ?? null) ? $entry['createdAt'] : null
			);
			$entry['restoreUntilAtLabel'] = $this->userDateTimeService->formatDateTimeString(
				is_string($entry['restoreUntilAt'] ?? null) ? $entry['restoreUntilAt'] : null
			);

			return $entry;
		}, $entries);
	}
}

<?php

declare(strict_types=1);

namespace OCA\Team4All\Controller;

use OCA\Team4All\AppInfo\Application;
use OCA\Team4All\BackgroundJob\DocumentAutoObjectAssignmentQueuedJob;
use OCA\Team4All\BackgroundJob\DocumentOcrObjectAssignmentBatchJob;
use OCA\Team4All\BackgroundJob\DocumentReferenceQueuedSyncJob;
use OCA\Team4All\Service\AddressBookSelectionService;
use OCA\Team4All\Service\ContactGroupFilterService;
use OCA\Team4All\Service\ContactTrashService;
use OCA\Team4All\Service\DocumentAutoObjectAssignmentStatusService;
use OCA\Team4All\Service\DocumentSyncStatusService;
use OCA\Team4All\Service\ExternalPolicyService;
use OCA\Team4All\Service\MailSettingsService;
use OCA\Team4All\Service\ViewCacheService;
use OCA\Team4All\Service\Work4AllContactMigrationReviewService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\AdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\RedirectResponse;
use OCP\BackgroundJob\IJobList;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUserSession;

class AdminSettingsController extends Controller {
	public function __construct(
		IRequest $request,
		private AddressBookSelectionService $addressBookSelectionService,
		private ContactGroupFilterService $contactGroupFilterService,
		private ContactTrashService $contactTrashService,
		private DocumentAutoObjectAssignmentStatusService $documentAutoObjectAssignmentStatusService,
		private DocumentSyncStatusService $documentSyncStatusService,
		private ExternalPolicyService $externalPolicyService,
		private MailSettingsService $mailSettingsService,
		private ViewCacheService $viewCacheService,
		private Work4AllContactMigrationReviewService $work4AllContactMigrationReviewService,
		private IJobList $jobList,
		private IURLGenerator $urlGenerator,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * @param array<string, array<int, string>|string>|null $addressBookIds
	 * @param array<string, string>|null $defaultAddressBookId
	 * @param array<int, string>|null $teamUserUids
	 * @param array<int, string>|string|null $frontendFilterGroups
	 */
	#[AdminRequired]
	#[NoCSRFRequired]
	public function save(
		array|null $addressBookIds = null,
		array|null $defaultAddressBookId = null,
		array|null $teamUserUids = null,
		array|string|null $frontendFilterGroups = null,
		string $adminAction = '',
		string $trashEntryId = '0',
		string $bcontrolMasterUrl = '',
		string $bcontrolInstanceId = '',
		string $bcontrolApiToken = '',
		string $bcontrolPublicKey = '',
		string $bcontrolCacheTtl = '86400',
		string $bcontrolLicenseJson = '',
		string $mailSenderAddress = '',
		string $w4aBridgeId = '0',
		string $w4aVcardUid = '',
		string $w4aVcardUri = '',
		string $w4aAddressbookId = '',
		string $w4aAddressbookDisplayName = '',
	): RedirectResponse {
		if ($adminAction === 'syncDocumentReferences') {
			return $this->buildSyncRedirectResponse();
		}
		if ($adminAction === 'assignUnassignedDocumentsByObject') {
			return $this->buildAutoObjectAssignmentRedirectResponse();
		}
		if ($adminAction === 'assignUnassignedPdfDocumentsByOcr') {
			return $this->buildOcrObjectAssignmentRedirectResponse();
		}
		if ($adminAction === 'resetPerformanceMetrics') {
			return $this->buildResetPerformanceMetricsRedirectResponse();
		}
		if ($adminAction === 'restoreTrashEntry') {
			return $this->buildRestoreTrashEntryRedirectResponse((int)$trashEntryId);
		}
		if ($adminAction === 'refreshBControlPolicy') {
			return $this->buildBControlRefreshRedirectResponse();
		}
		if ($adminAction === 'saveBControlConfig') {
			return $this->buildBControlSaveConfigRedirectResponse($bcontrolMasterUrl, $bcontrolInstanceId, $bcontrolApiToken, $bcontrolPublicKey, $bcontrolCacheTtl, $bcontrolLicenseJson);
		}
		if ($adminAction === 'saveMailConfig') {
			return $this->buildMailConfigRedirectResponse($mailSenderAddress);
		}
		if ($adminAction === 'confirmWork4AllCandidate') {
			$saved = $this->work4AllContactMigrationReviewService->confirmCandidate((int)$w4aBridgeId, [
				'vcardUid' => $w4aVcardUid,
				'vcardUri' => $w4aVcardUri,
				'addressbookId' => $w4aAddressbookId,
				'addressbookDisplayName' => $w4aAddressbookDisplayName,
			], $this->getCurrentUserUid());
			return $this->buildWork4AllMigrationRedirectResponse($saved, $saved ? 'Kandidat wurde bestätigt.' : 'Kandidat konnte nicht bestätigt werden.', 'manually_matched');
		}
		if ($adminAction === 'confirmWork4AllManualUid') {
			$saved = $this->work4AllContactMigrationReviewService->confirmManualVCardUid((int)$w4aBridgeId, $w4aVcardUid, $this->getCurrentUserUid());
			$completedReviewStatus = $saved ? $this->work4AllContactMigrationReviewService->getReviewStatus((int)$w4aBridgeId) : null;
			return $this->buildWork4AllMigrationRedirectResponse($saved, $saved ? 'UID wurde übernommen.' : 'UID wurde weder als vCard noch als reservierte UID gefunden oder konnte nicht gespeichert werden.', $completedReviewStatus);
		}
		if ($adminAction === 'markWork4AllHistorical') {
			$saved = $this->work4AllContactMigrationReviewService->markHistoricalWithoutVCard((int)$w4aBridgeId, $this->getCurrentUserUid());
			return $this->buildWork4AllMigrationRedirectResponse($saved, $saved ? 'Kontakt wurde als historisch ohne vCard markiert.' : 'Kontakt konnte nicht markiert werden.', 'historical_without_vcard');
		}
		if ($adminAction === 'ignoreWork4AllContact') {
			$saved = $this->work4AllContactMigrationReviewService->markIgnored((int)$w4aBridgeId, $this->getCurrentUserUid());
			return $this->buildWork4AllMigrationRedirectResponse($saved, $saved ? 'Kontakt wurde fuer die Migration ignoriert.' : 'Kontakt konnte nicht ignoriert werden.', 'ignored');
		}
		if ($adminAction === 'reserveGeneratedWork4AllVCardUid') {
			try {
				$vcardUid = $this->work4AllContactMigrationReviewService->reserveGeneratedVCardUid((int)$w4aBridgeId, $this->getCurrentUserUid());
				return $this->buildWork4AllMigrationRedirectResponse($vcardUid !== null, $vcardUid !== null ? 'Freie vCard-UID wurde reserviert: ' . $vcardUid : 'Freie vCard-UID konnte nicht reserviert werden.', 'uid_reserved');
			} catch (\Throwable $throwable) {
				return $this->buildWork4AllMigrationRedirectResponse(false, $throwable->getMessage());
			}
		}

		foreach ($teamUserUids ?? [] as $userUid) {
			if (!is_string($userUid) || trim($userUid) === '') {
				continue;
			}

			$selected = [];
			$selectedRaw = $addressBookIds[$userUid] ?? null;
			if (is_array($selectedRaw)) {
				$selected = array_values(array_filter($selectedRaw, static fn(mixed $value): bool => is_string($value)));
			} elseif (is_string($selectedRaw) && trim($selectedRaw) !== '') {
				$selected = [trim($selectedRaw)];
			}

			$this->addressBookSelectionService->saveSelectedAddressBookIdsForUser($userUid, $selected);
			$this->addressBookSelectionService->saveDefaultAddressBookIdForUser(
				$userUid,
				is_string($defaultAddressBookId[$userUid] ?? null) ? (string)$defaultAddressBookId[$userUid] : '',
			);
		}

		$selectedFrontendFilterGroups = [];
		if (is_array($frontendFilterGroups)) {
			$selectedFrontendFilterGroups = array_values(array_filter($frontendFilterGroups, static fn(mixed $value): bool => is_string($value)));
		} elseif (is_string($frontendFilterGroups) && trim($frontendFilterGroups) !== '') {
			$selectedFrontendFilterGroups = [trim($frontendFilterGroups)];
		}

		$this->contactGroupFilterService->saveSelectedFrontendFilterGroups($selectedFrontendFilterGroups);

		$target = $this->request->getHeader('Referer');
		if (!is_string($target) || trim($target) === '') {
			$target = $this->urlGenerator->getAbsoluteURL('/settings/admin/team4all');
		}

		return new RedirectResponse($target);
	}

	#[AdminRequired]
	#[NoCSRFRequired]
	public function syncDocumentReferences(): RedirectResponse {
		return $this->buildSyncRedirectResponse();
	}

	private function buildSyncRedirectResponse(): RedirectResponse {
		$jobArgument = ['manual' => true];
		if (!$this->jobList->has(DocumentReferenceQueuedSyncJob::class, $jobArgument)) {
			$this->jobList->add(DocumentReferenceQueuedSyncJob::class, $jobArgument);
		}
		$this->documentSyncStatusService->markQueued();

		$target = $this->request->getHeader('Referer');
		if (!is_string($target) || trim($target) === '') {
			$target = $this->urlGenerator->getAbsoluteURL('/settings/admin/team4all');
		}

		$separator = str_contains($target, '?') ? '&' : '?';
		$target .= $separator . http_build_query([
			't4aDocumentSyncQueued' => '1',
		]);

		return new RedirectResponse($target);
	}

	private function buildAutoObjectAssignmentRedirectResponse(): RedirectResponse {
		$jobArgument = ['manual' => true];
		if (!$this->jobList->has(DocumentAutoObjectAssignmentQueuedJob::class, $jobArgument)) {
			$this->jobList->add(DocumentAutoObjectAssignmentQueuedJob::class, $jobArgument);
		}
		$this->documentAutoObjectAssignmentStatusService->markQueued();

		$target = $this->request->getHeader('Referer');
		if (!is_string($target) || trim($target) === '') {
			$target = $this->urlGenerator->getAbsoluteURL('/settings/admin/team4all');
		}

		$separator = str_contains($target, '?') ? '&' : '?';
		$target .= $separator . http_build_query([
			't4aDocumentAutoObjectQueued' => '1',
		]);

		return new RedirectResponse($target);
	}

	private function buildOcrObjectAssignmentRedirectResponse(): RedirectResponse {
		$jobArgument = ['manual' => true, 'limit' => 25];
		if (!$this->jobList->has(DocumentOcrObjectAssignmentBatchJob::class, $jobArgument)) {
			$this->jobList->add(DocumentOcrObjectAssignmentBatchJob::class, $jobArgument);
		}
		$this->documentAutoObjectAssignmentStatusService->markOcrQueued();

		$target = $this->request->getHeader('Referer');
		if (!is_string($target) || trim($target) === '') {
			$target = $this->urlGenerator->getAbsoluteURL('/settings/admin/team4all');
		}

		$separator = str_contains($target, '?') ? '&' : '?';
		$target .= $separator . http_build_query([
			't4aDocumentOcrObjectQueued' => '1',
		]);

		return new RedirectResponse($target);
	}

	private function buildResetPerformanceMetricsRedirectResponse(): RedirectResponse {
		$this->viewCacheService->resetIndexPerformanceMetrics();

		$target = $this->request->getHeader('Referer');
		if (!is_string($target) || trim($target) === '') {
			$target = $this->urlGenerator->getAbsoluteURL('/settings/admin/team4all');
		}

		$separator = str_contains($target, '?') ? '&' : '?';
		$target .= $separator . http_build_query([
			't4aPerformanceMetricsReset' => '1',
		]);

		return new RedirectResponse($target);
	}

	private function buildRestoreTrashEntryRedirectResponse(int $trashEntryId): RedirectResponse {
		$result = $this->contactTrashService->restoreEntry($trashEntryId);

		$target = $this->request->getHeader('Referer');
		if (!is_string($target) || trim($target) === '') {
			$target = $this->urlGenerator->getAbsoluteURL('/settings/admin/team4all');
		}

		$separator = str_contains($target, '?') ? '&' : '?';
		$target .= $separator . http_build_query([
			't4aTrashResult' => $result['restored'] ? 'restored' : 'error',
			't4aTrashMessage' => (string)($result['message'] ?? ''),
		]);

		return new RedirectResponse($target);
	}

	private function buildBControlRefreshRedirectResponse(): RedirectResponse {
		$refreshed = $this->externalPolicyService->refreshPolicy();
		$status = $this->externalPolicyService->getStatus();

		$target = $this->request->getHeader('Referer');
		if (!is_string($target) || trim($target) === '') {
			$target = $this->urlGenerator->getAbsoluteURL('/settings/admin/team4all');
		}

		$separator = str_contains($target, '?') ? '&' : '?';
		$target .= $separator . http_build_query([
			't4aBControlResult' => $refreshed ? 'refreshed' : 'error',
			't4aBControlMessage' => $refreshed ? '' : (string)($status['lastError'] ?? 'BControl-Richtlinie konnte nicht abgerufen werden.'),
		]);

		return new RedirectResponse($target);
	}

	private function buildBControlSaveConfigRedirectResponse(
		string $masterUrl,
		string $instanceId,
		string $apiToken,
		string $publicKey,
		string $cacheTtl,
		string $licenseJson,
	): RedirectResponse {
		try {
			if (trim($licenseJson) !== '') {
				$this->externalPolicyService->importLicense($licenseJson);
			} else {
				$this->externalPolicyService->saveConfig([
					'masterUrl' => $masterUrl,
					'instanceId' => $instanceId,
					'apiToken' => $apiToken,
					'publicKey' => $publicKey,
					'cacheTtl' => (int)$cacheTtl,
				]);
			}
			return $this->buildBControlMessageRedirectResponse('saved', 'BControl-Konfiguration wurde gespeichert.');
		} catch (\Throwable $throwable) {
			return $this->buildBControlMessageRedirectResponse('error', $throwable->getMessage());
		}
	}

	private function buildBControlMessageRedirectResponse(string $result, string $message): RedirectResponse {
		$target = $this->request->getHeader('Referer');
		if (!is_string($target) || trim($target) === '') {
			$target = $this->urlGenerator->getAbsoluteURL('/settings/admin/team4all');
		}

		$separator = str_contains($target, '?') ? '&' : '?';
		$target .= $separator . http_build_query([
			't4aBControlResult' => $result,
			't4aBControlMessage' => $message,
		]);

		return new RedirectResponse($target);
	}

	private function buildMailConfigRedirectResponse(string $senderAddress): RedirectResponse {
		try {
			$this->mailSettingsService->saveConfig($senderAddress);
			return $this->buildMailConfigMessageRedirectResponse('saved', 'Mail-Einstellungen wurden gespeichert.');
		} catch (\Throwable $throwable) {
			return $this->buildMailConfigMessageRedirectResponse('error', $throwable->getMessage());
		}
	}

	private function buildMailConfigMessageRedirectResponse(string $result, string $message): RedirectResponse {
		$target = $this->request->getHeader('Referer');
		if (!is_string($target) || trim($target) === '') {
			$target = $this->urlGenerator->getAbsoluteURL('/settings/admin/team4all');
		}

		$separator = str_contains($target, '?') ? '&' : '?';
		$target .= $separator . http_build_query([
			't4aMailConfigResult' => $result,
			't4aMailConfigMessage' => $message,
		]);

		return new RedirectResponse($target);
	}

	private function buildWork4AllMigrationRedirectResponse(bool $success, string $message, ?string $completedReviewStatus = null): RedirectResponse {
		$target = $this->urlGenerator->getAbsoluteURL('/settings/admin/team4all');
		$filters = [
			'reviewStatus' => trim((string)$this->request->getParam('w4aReviewStatus', 'open')),
			'matchStatus' => trim((string)$this->request->getParam('w4aMatchStatus', 'all')),
			'sourceType' => trim((string)$this->request->getParam('w4aSourceType', 'all')),
			'query' => trim((string)$this->request->getParam('w4aQuery', '')),
			'offset' => max(0, (int)$this->request->getParam('w4aOffset', '0')),
		];
		$targetOffset = $this->work4AllContactMigrationReviewService->getOffsetAfterReviewAction($filters, $completedReviewStatus, $success);
		$target .= '?' . http_build_query([
			'w4aReviewStatus' => $filters['reviewStatus'],
			'w4aMatchStatus' => $filters['matchStatus'],
			'w4aSourceType' => $filters['sourceType'],
			'w4aQuery' => $filters['query'],
			'w4aOffset' => $targetOffset,
			't4aW4aMigrationResult' => $success ? 'success' : 'error',
			't4aW4aMigrationMessage' => $message,
		]);

		return new RedirectResponse($target);
	}

	private function getCurrentUserUid(): string {
		$user = $this->userSession->getUser();
		return $user !== null ? $user->getUID() : '';
	}
}

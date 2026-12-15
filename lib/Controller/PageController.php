<?php

declare(strict_types=1);

namespace OCA\Team4All\Controller;

use OCA\Team4All\Service\AppAccessService;
use OCA\Team4All\Service\ContactGroupFilterService;
use OCA\Team4All\Service\ContactGroupProvisioningService;
use OCA\Team4All\Service\ContactDistributionService;
use OCA\Team4All\Service\ContactMetaService;
use OCA\Team4All\Service\ContactTrashService;
use OCA\Team4All\Service\CollectionPreparationService;
use OCA\Team4All\Service\DocumentReferenceService;
use OCA\Team4All\Service\DocumentReferenceSyncService;
use OCA\Team4All\Service\DocumentTemplateService;
use OCA\Team4All\Service\GroupProvisioningService;
use OCA\Team4All\Service\ImapAccountService;
use OCA\Team4All\Service\ImapMailService;
use OCA\Team4All\Service\MailDocumentImportService;
use OCA\Team4All\Service\MailReferenceService;
use OCA\Team4All\Service\MailReplyService;
use OCA\Team4All\Service\UserDateTimeService;
use OCA\Team4All\Service\ViewCacheService;
use OCP\App\IAppManager;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\RedirectResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;
use Psr\Log\LoggerInterface;
use Throwable;

class PageController extends Controller {
	private const UNASSIGNED_DOCUMENT_PAGE_SIZE = 100;
	private const UNASSIGNED_MAIL_PAGE_SIZE = 100;
	private const CONTACT_PAGE_SIZE = 100;

	private const REQUIRED_APPS = [
		'calendar' => 'Calendar',
		'circles' => 'Teams',
		'files' => 'Files',
		'files_pdfviewer' => 'PDF viewer',
		'files_sharing' => 'File sharing',
		'groupfolders' => 'Team folders',
		'mail' => 'Mail',
		'tasks' => 'Tasks',
		'onlyoffice' => 'ONLYOFFICE',
	];

	public function __construct(
		string $appName,
		IRequest $request,
		private IAppManager $appManager,
		private AppAccessService $appAccessService,
		private ContactGroupFilterService $contactGroupFilterService,
		private ContactGroupProvisioningService $contactGroupProvisioningService,
		private ContactDistributionService $contactDistributionService,
		private ContactMetaService $contactMetaService,
		private ContactTrashService $contactTrashService,
		private CollectionPreparationService $collectionPreparationService,
		private DocumentReferenceService $documentReferenceService,
		private DocumentTemplateService $documentTemplateService,
		private GroupProvisioningService $groupProvisioningService,
		private ImapAccountService $imapAccountService,
		private ImapMailService $imapMailService,
		private MailDocumentImportService $mailDocumentImportService,
		private MailReferenceService $mailReferenceService,
		private MailReplyService $mailReplyService,
		private \OCA\Team4All\Service\MailDispatchService $mailDispatchService,
		private UserDateTimeService $userDateTimeService,
		private ViewCacheService $viewCacheService,
		private LoggerInterface $logger,
	) {
		parent::__construct($appName, $request);
	}

	#[NoCSRFRequired]
	#[NoAdminRequired]
	public function index(
		string $team4allContactsOffset = '0',
		string $team4allContactsLimit = '100',
		string $team4allContactSearch = '',
		string $team4allContactGroups = '',
		string $team4allContactUid = '',
	): TemplateResponse {
		$indexStartedAt = microtime(true);

		if (!$this->appAccessService->canCurrentUserAccess()) {
			$response = new TemplateResponse($this->appName, 'access_denied');
			$response->setStatus(Http::STATUS_FORBIDDEN);

			return $response;
		}

		$missingApps = $this->getMissingRequiredApps();
		if ($missingApps !== []) {
			return new TemplateResponse($this->appName, 'contacts_missing', [
				'missingApps' => $missingApps,
			]);
		}

		$currentUser = $this->groupProvisioningService->getCurrentUser();
		$currentUserUid = $currentUser?->getUID() ?? '';
		$contactOffset = max(0, (int)$team4allContactsOffset);
		$contactLimit = max(1, min(self::CONTACT_PAGE_SIZE, (int)$team4allContactsLimit));
		$contactSearch = mb_strtolower(trim($team4allContactSearch));
		$contactFilterGroups = $this->parseContactFilterGroups($team4allContactGroups);
		$contactUid = trim($team4allContactUid);
		$canUseIndexCache = $contactOffset === 0 && $contactSearch === '' && $contactFilterGroups === [] && $contactUid === '';
		if ($currentUserUid !== '' && $canUseIndexCache) {
			$cachedPayload = $this->viewCacheService->getIndexPayload($currentUserUid);
			if (
				is_array($cachedPayload)
				&& array_key_exists('unassignedDocumentTotal', $cachedPayload)
				&& array_key_exists('team4AllContactTotal', $cachedPayload)
			) {
				$this->logger->info('Team4All index cache hit.', [
					'userUid' => $currentUserUid,
					'durationMs' => $this->durationMs($indexStartedAt),
					'groupCount' => count((array)($cachedPayload['team4AllGroups'] ?? [])),
					'unassignedDocumentCount' => (int)($cachedPayload['unassignedDocumentTotal'] ?? 0),
				]);
				$cachedPayload['userTimeZone'] = $this->userDateTimeService->getCurrentUserTimeZoneName();
				$cachedPayload['isAdmin'] = $currentUser !== null && $this->appAccessService->isUserAdmin($currentUser);
				$this->viewCacheService->recordIndexRequestPerformance(
					true,
					$this->durationMs($indexStartedAt),
					0,
					false,
					0,
				);
				return new TemplateResponse($this->appName, 'main', $cachedPayload);
			}
		}

		$buildStartedAt = microtime(true);
		$this->groupProvisioningService->ensureTeam4AllGroup();
		$this->contactGroupProvisioningService->ensureTeam4AllContactGroup();

		$contactPageResult = $this->contactGroupProvisioningService->getTeam4AllContactGroupsPage(
			$contactOffset,
			$contactLimit,
			$contactSearch,
			$contactFilterGroups,
			$contactUid,
		);
		$contactPage = $contactPageResult['groups'];
		$contactTotal = (int)$contactPageResult['total'];
		$contactNextOffset = (int)$contactPageResult['nextOffset'];
		$team4AllGroups = $this->attachDocumentsToGroupEntries($contactPage);

		$payload = [
			'team4AllGroups' => $team4AllGroups,
			'team4AllGroupCount' => count($team4AllGroups),
			'team4AllContactTotal' => $contactTotal,
			'team4AllContactOffset' => $contactOffset,
			'team4AllContactLimit' => $contactLimit,
			'team4AllContactNextOffset' => $contactNextOffset,
			'team4AllContactHasMore' => $contactNextOffset < $contactTotal,
			'team4AllContactSearch' => $contactSearch,
			'team4AllContactFilterGroups' => $contactFilterGroups,
			'frontendFilterGroups' => $this->contactGroupFilterService->getSelectedFrontendFilterGroups(),
			'movableAddressBooks' => $this->contactGroupProvisioningService->getMovableAddressBookOptions(),
			'unassignedDocuments' => $this->documentReferenceService->getUnassignedDocumentPage(self::UNASSIGNED_DOCUMENT_PAGE_SIZE, 0),
			'unassignedDocumentTotal' => $this->documentReferenceService->countVisibleUnassignedDocuments(),
			'unassignedMails' => $this->mailReferenceService->getUnassignedMailPage(self::UNASSIGNED_MAIL_PAGE_SIZE, 0),
			'unassignedMailTotal' => $this->mailReferenceService->countVisibleUnassignedMails(),
			'userTimeZone' => $this->userDateTimeService->getCurrentUserTimeZoneName(),
			'isAdmin' => $currentUser !== null && $this->appAccessService->isUserAdmin($currentUser),
		];

		if ($currentUserUid !== '' && $canUseIndexCache) {
			$this->viewCacheService->setIndexPayload($currentUserUid, $payload);
		}

		$this->logger->info('Team4All index cache miss and rebuild.', [
			'userUid' => $currentUserUid,
			'totalDurationMs' => $this->durationMs($indexStartedAt),
			'buildDurationMs' => $this->durationMs($buildStartedAt),
			'groupCount' => count($team4AllGroups),
			'contactTotal' => $contactTotal,
			'contactOffset' => $contactOffset,
			'unassignedDocumentCount' => (int)($payload['unassignedDocumentTotal'] ?? 0),
		]);
		$this->viewCacheService->recordIndexRequestPerformance(
			false,
			$this->durationMs($indexStartedAt),
			$this->durationMs($buildStartedAt),
			false,
			0,
		);

		return new TemplateResponse($this->appName, 'main', $payload);
	}

	#[NoAdminRequired]
	public function assignDocument(
		string $fileName = '',
		string $contactUid = '',
		string $secondaryContactUid = '',
		string $sourceContactUid = '',
		string $subject = '',
		string $documentCreatedAt = '',
		string $sourceStoragePath = '',
		?string $note = null,
	): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_ASSIGN)) {
			return new JSONResponse([
				'assigned' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$assigned = $this->documentReferenceService->assignDocumentToContactUid($fileName, $contactUid, $sourceContactUid, $subject, $documentCreatedAt, $sourceStoragePath, $secondaryContactUid, $note);
		if ($assigned) {
			$this->captureDocumentAssignmentSnapshot($sourceContactUid, [
				'fileName' => trim($fileName),
				'targetContactUid' => trim($contactUid),
				'secondaryContactUid' => trim($secondaryContactUid),
			]);
			$this->captureDocumentAssignmentSnapshot($contactUid, [
				'fileName' => trim($fileName),
				'sourceContactUid' => trim($sourceContactUid),
				'secondaryContactUid' => trim($secondaryContactUid),
			]);
			$this->captureDocumentAssignmentSnapshot($secondaryContactUid, [
				'fileName' => trim($fileName),
				'sourceContactUid' => trim($sourceContactUid),
				'targetContactUid' => trim($contactUid),
			]);
			$this->invalidateViewCacheForCurrentUser();
		}

		return new JSONResponse([
			'assigned' => $assigned,
			'message' => $assigned ? '' : 'Dokument konnte nicht zugeordnet werden.',
		], $assigned ? Http::STATUS_OK : Http::STATUS_BAD_REQUEST);
	}

	#[NoAdminRequired]
	public function setDocumentPrivate(string $fileName = '', string $sourceContactUid = '', string $private = '0', string $sourceStoragePath = ''): JSONResponse {
		try {
			if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_ASSIGN)) {
				return new JSONResponse([
					'updated' => false,
					'message' => 'Access denied.',
				], Http::STATUS_FORBIDDEN);
			}

			$result = $this->documentReferenceService->setDocumentPrivateFlag(
				$fileName,
				$sourceContactUid,
				in_array(strtolower(trim($private)), ['1', 'true', 'yes', 'on'], true),
				$sourceStoragePath,
			);
			if ((bool)($result['updated'] ?? false)) {
				$this->viewCacheService->bumpDocumentPrivacyRevision();
				$this->invalidateViewCacheForCurrentUser();
			}

			return new JSONResponse([
				'updated' => (bool)($result['updated'] ?? false),
				'private' => (bool)($result['private'] ?? false),
				'message' => (bool)($result['updated'] ?? false) ? '' : 'Privat-Markierung konnte nicht geändert werden.',
			], (bool)($result['updated'] ?? false) ? Http::STATUS_OK : Http::STATUS_BAD_REQUEST);
		} catch (Throwable $exception) {
			$this->logger->error('Team4All private document flag update failed.', [
				'exception' => $exception,
				'fileName' => trim($fileName),
				'sourceContactUid' => trim($sourceContactUid),
			]);

			return new JSONResponse([
				'updated' => false,
				'private' => false,
				'message' => $exception->getMessage(),
			], Http::STATUS_INTERNAL_SERVER_ERROR);
		}
	}

	#[NoAdminRequired]
	public function copyDocument(string $fileName = '', string $sourceContactUid = '', string $sourceStoragePath = ''): JSONResponse {
		try {
			if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_ASSIGN)) {
				return new JSONResponse([
					'created' => false,
					'message' => 'Access denied.',
				], Http::STATUS_FORBIDDEN);
			}

			$result = $this->documentReferenceService->copyDocument($fileName, $sourceContactUid, $sourceStoragePath);
			if (!(bool)($result['created'] ?? false)) {
				return new JSONResponse($result, Http::STATUS_BAD_REQUEST);
			}

			$this->invalidateViewCacheForCurrentUser();

			return new JSONResponse($result, Http::STATUS_OK);
		} catch (Throwable $exception) {
			$this->logger->error('Team4All document copy failed.', [
				'exception' => $exception,
				'fileName' => trim($fileName),
				'sourceContactUid' => trim($sourceContactUid),
				'sourceStoragePath' => trim($sourceStoragePath),
			]);

			return new JSONResponse([
				'created' => false,
				'message' => $exception->getMessage(),
			], Http::STATUS_INTERNAL_SERVER_ERROR);
		}
	}

	private function captureDocumentAssignmentSnapshot(string $contactUid, array $context): void {
		$contactUid = trim($contactUid);
		if ($contactUid === '' || $contactUid === DocumentReferenceSyncService::UNASSIGNED_CONTACT_UID) {
			return;
		}

		try {
			$this->contactTrashService->captureContactSnapshot($contactUid, '', 0, 'document_assignment_change', $context);
		} catch (Throwable $exception) {
			$this->logger->warning('Team4All document assignment snapshot failed.', [
				'exception' => $exception,
				'contactUid' => $contactUid,
				'context' => $context,
			]);
		}
	}

	#[NoAdminRequired]
	public function deleteDocumentPermanently(string $fileName = '', string $storagePath = ''): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_DELETE)) {
			return new JSONResponse([
				'deleted' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$result = $this->documentReferenceService->deleteDocumentCompletely($fileName, $storagePath);
		if ((bool)($result['deleted'] ?? false)) {
			$this->invalidateViewCacheForCurrentUser();
			return new JSONResponse([
				'deleted' => true,
				'deletedFile' => (bool)($result['deletedFile'] ?? false),
				'removedReferences' => (int)($result['removedReferences'] ?? 0),
				'message' => '',
			], Http::STATUS_OK);
		}

		return new JSONResponse([
			'deleted' => false,
			'deletedFile' => false,
			'removedReferences' => 0,
			'message' => 'Dokument wurde nicht gefunden.',
		], Http::STATUS_NOT_FOUND);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function listUnassignedDocuments(string $offset = '0', string $limit = '100'): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'found' => false,
				'message' => 'Access denied.',
				'documents' => [],
				'total' => 0,
			], Http::STATUS_FORBIDDEN);
		}

		$resolvedLimit = max(1, min(self::UNASSIGNED_DOCUMENT_PAGE_SIZE, (int)$limit));
		$resolvedOffset = max(0, (int)$offset);
		$documents = $this->documentReferenceService->getUnassignedDocumentPage($resolvedLimit, $resolvedOffset);
		$total = $this->documentReferenceService->countVisibleUnassignedDocuments();
		$nextOffset = $resolvedOffset + count($documents);

		return new JSONResponse([
			'found' => true,
			'documents' => $documents,
			'total' => $total,
			'offset' => $resolvedOffset,
			'limit' => $resolvedLimit,
			'nextOffset' => $nextOffset,
			'hasMore' => $nextOffset < $total,
		], Http::STATUS_OK);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function searchDocuments(string $query = ''): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'found' => false,
				'message' => 'Access denied.',
				'documents' => [],
			], Http::STATUS_FORBIDDEN);
		}

		return new JSONResponse([
			'found' => true,
			'documents' => $this->documentReferenceService->searchDocumentsByFileName($query),
		], Http::STATUS_OK);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function openDocument(string $fileName = '', string $contactUid = '', string $storagePath = ''): RedirectResponse|JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'opened' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$openUrl = $this->documentReferenceService->resolveDocumentOpenUrl($fileName, $contactUid, $storagePath);
		if ($openUrl === '') {
			return new JSONResponse([
				'opened' => false,
				'message' => 'Dokument wurde nicht gefunden.',
			], Http::STATUS_NOT_FOUND);
		}

		return new RedirectResponse($openUrl);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function listImapAccounts(): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'found' => false,
				'message' => 'Access denied.',
				'accounts' => [],
			], Http::STATUS_FORBIDDEN);
		}

		return new JSONResponse([
			'found' => true,
			'accounts' => $this->imapAccountService->listForCurrentUser(),
		], Http::STATUS_OK);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function listImapMessages(string $accountId = '0', string $limit = '50', string $offset = '0', string $query = ''): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'found' => false,
				'message' => 'Access denied.',
				'messages' => [],
				'total' => 0,
				'mailboxTotal' => 0,
			], Http::STATUS_FORBIDDEN);
		}

		$result = $this->imapMailService->listMessages((int)$accountId, (int)$limit, (int)$offset, $query);
		return new JSONResponse($result, (bool)($result['found'] ?? false) ? Http::STATUS_OK : Http::STATUS_BAD_REQUEST);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function searchMailRecipients(string $query = '', int $offset = 0): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse(['contacts' => [], 'message' => 'Access denied.'], Http::STATUS_FORBIDDEN);
		}
		return new JSONResponse($this->contactGroupProvisioningService->searchMailRecipients($query, $offset));
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function suggestMailContacts(string $emails = '[]'): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'found' => false,
				'message' => 'Access denied.',
				'contacts' => [],
			], Http::STATUS_FORBIDDEN);
		}

		$decoded = json_decode($emails, true);
		$emailAddresses = is_array($decoded)
			? array_slice(array_values(array_filter($decoded, 'is_string')), 0, 20)
			: [];
		$contacts = array_map(static function (array $contact): array {
			$title = trim((string)($contact['name'] ?? ''));
			$company = trim((string)($contact['companyDisplay'] ?? $contact['company'] ?? ''));
			return [
				'uid' => trim((string)($contact['uid'] ?? '')),
				'uri' => trim((string)($contact['uri'] ?? '')),
				'addressBookId' => (string)($contact['addressBookId'] ?? ''),
				'title' => $title,
				'company' => $company,
				'email' => trim((string)($contact['email'] ?? '')),
				'emails' => trim((string)($contact['emails'] ?? '')),
				'searchText' => trim((string)($contact['searchText'] ?? '')),
				'matchedEmails' => array_values(array_filter(
					is_array($contact['matchedEmails'] ?? null) ? $contact['matchedEmails'] : [],
					'is_string',
				)),
			];
		}, $this->contactGroupProvisioningService->findTeam4AllContactsByEmailAddresses($emailAddresses));

		return new JSONResponse([
			'found' => true,
			'contacts' => $contacts,
		], Http::STATUS_OK);
	}

	#[NoAdminRequired]
	public function archiveImapMessage(string $accountId = '0', string $uid = '', string $contactUid = '', string $secondaryContactUid = '', string $subject = '', string $private = '0', string $note = ''): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_ASSIGN)) {
			return new JSONResponse([
				'created' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$result = $this->imapMailService->archiveMessage(
			(int)$accountId,
			$uid,
			$contactUid,
			$secondaryContactUid,
			$subject,
			in_array(strtolower(trim($private)), ['1', 'true', 'yes', 'on'], true),
			$note,
		);
		if ((bool)($result['created'] ?? false)) {
			$this->invalidateViewCacheForCurrentUser();
		}

		return new JSONResponse($result, (bool)($result['created'] ?? false) ? Http::STATUS_OK : Http::STATUS_BAD_REQUEST);
	}

	#[NoAdminRequired]
	public function deleteImapMessage(string $accountId = '0', string $uid = ''): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_DELETE)) {
			return new JSONResponse([
				'deleted' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$result = $this->imapMailService->deleteMessage((int)$accountId, $uid);
		return new JSONResponse($result, (bool)($result['deleted'] ?? false) ? Http::STATUS_OK : Http::STATUS_BAD_REQUEST);
	}

	#[NoAdminRequired]
	public function moveImapMessage(string $sourceAccountId = '0', string $targetAccountId = '0', string $uid = ''): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_ASSIGN)) {
			return new JSONResponse([
				'moved' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$result = $this->imapMailService->moveMessage((int)$sourceAccountId, (int)$targetAccountId, $uid);
		return new JSONResponse($result, (bool)($result['moved'] ?? false) ? Http::STATUS_OK : Http::STATUS_BAD_REQUEST);
	}

	#[NoAdminRequired]
	public function assignMail(string $storagePath = '', string $contactUid = '', string $secondaryContactUid = '', string $subject = '', string $private = '0', ?string $note = null): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_ASSIGN)) {
			return new JSONResponse([
				'assigned' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$result = $this->mailReferenceService->assignMailReference(
			$storagePath,
			$contactUid,
			$secondaryContactUid,
			$subject,
			in_array(strtolower(trim($private)), ['1', 'true', 'yes', 'on'], true),
			$note,
		);
		if ((bool)($result['assigned'] ?? false)) {
			$this->invalidateViewCacheForCurrentUser();
		}

		return new JSONResponse($result, (bool)($result['assigned'] ?? false) ? Http::STATUS_OK : Http::STATUS_BAD_REQUEST);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function listContactMails(string $contactUid = '', string $contactUids = '[]'): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'found' => false,
				'message' => 'Access denied.',
				'mails' => [],
			], Http::STATUS_FORBIDDEN);
		}

		$decodedContactUids = json_decode($contactUids, true);
		$requestedContactUids = array_slice(array_values(array_unique(array_filter(
			array_map(
				static fn(mixed $uid): string => is_string($uid) ? trim($uid) : '',
				array_merge([$contactUid], is_array($decodedContactUids) ? $decodedContactUids : []),
			),
			static fn(string $uid): bool => $uid !== '',
		))), 0, 1000);

		return new JSONResponse([
			'found' => true,
			'mails' => $this->mailReferenceService->getMailsForContactUids($requestedContactUids),
		], Http::STATUS_OK);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function listUnassignedMails(string $offset = '0', string $limit = '100'): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'found' => false,
				'message' => 'Access denied.',
				'mails' => [],
				'total' => 0,
			], Http::STATUS_FORBIDDEN);
		}

		$resolvedLimit = max(1, min(self::UNASSIGNED_MAIL_PAGE_SIZE, (int)$limit));
		$resolvedOffset = max(0, (int)$offset);
		$mails = $this->mailReferenceService->getUnassignedMailPage($resolvedLimit, $resolvedOffset);
		$total = $this->mailReferenceService->countVisibleUnassignedMails();
		$nextOffset = $resolvedOffset + count($mails);

		return new JSONResponse([
			'found' => true,
			'mails' => $mails,
			'total' => $total,
			'offset' => $resolvedOffset,
			'limit' => $resolvedLimit,
			'nextOffset' => $nextOffset,
			'hasMore' => $nextOffset < $total,
		], Http::STATUS_OK);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function openMail(string $storagePath = ''): RedirectResponse|JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'opened' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$openUrl = $this->mailReferenceService->resolveMailOpenUrl($storagePath);
		if ($openUrl === '') {
			return new JSONResponse([
				'opened' => false,
				'message' => 'Mail wurde nicht gefunden.',
			], Http::STATUS_NOT_FOUND);
		}

		return new RedirectResponse($openUrl);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function openMailWithAttachments(string $storagePath = ''): DataDisplayResponse|JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'opened' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		try {
			$preview = $this->collectionPreparationService->buildMailPreviewWithAttachments($storagePath);
			if (!is_array($preview)) {
				return new JSONResponse([
					'opened' => false,
					'message' => 'Mail wurde nicht gefunden.',
				], Http::STATUS_NOT_FOUND);
			}

			$fileName = trim((string)($preview['fileName'] ?? 'Mail.pdf')) ?: 'Mail.pdf';
			return new DataDisplayResponse((string)$preview['content'], Http::STATUS_OK, [
				'Content-Type' => 'application/pdf',
				'Content-Disposition' => "inline; filename*=UTF-8''" . rawurlencode($fileName),
				'Cache-Control' => 'private, no-store',
				'X-Content-Type-Options' => 'nosniff',
			]);
		} catch (Throwable $exception) {
			$this->logger->error('Team4All mail preview with attachments failed.', [
				'exception' => $exception,
				'storagePath' => trim($storagePath),
			]);
			return new JSONResponse([
				'opened' => false,
				'message' => 'Die Mailanhänge konnten nicht für die PDF-Vorschau aufbereitet werden.',
			], Http::STATUS_INTERNAL_SERVER_ERROR);
		}
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function openOriginalMail(string $storagePath = ''): TemplateResponse|JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'opened' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$view = $this->mailReferenceService->buildOriginalMailView($storagePath);
		if ($view === null) {
			return new JSONResponse([
				'opened' => false,
				'message' => 'Mail wurde nicht gefunden.',
			], Http::STATUS_NOT_FOUND);
		}

		return new TemplateResponse($this->appName, 'mail_original', $view, 'blank');
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function previewMail(string $storagePath = '', string $lines = '20'): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'found' => false,
				'message' => 'Access denied.',
				'preview' => '',
			], Http::STATUS_FORBIDDEN);
		}

		$result = $this->mailReferenceService->buildMailPreviewSnippet($storagePath, (int)$lines);
		return new JSONResponse($result, (bool)($result['found'] ?? false) ? Http::STATUS_OK : Http::STATUS_NOT_FOUND);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function downloadMailAttachment(string $storagePath = '', string $index = '0'): DataDownloadResponse|JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'download' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$attachment = $this->mailReferenceService->buildMailAttachmentDownload($storagePath, (int)$index);
		if ($attachment === null) {
			return new JSONResponse([
				'download' => false,
				'message' => 'Anhang wurde nicht gefunden.',
			], Http::STATUS_NOT_FOUND);
		}

		return new DataDownloadResponse(
			$attachment['content'],
			$attachment['filename'],
			$attachment['mimeType'],
		);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function listMailAttachments(string $storagePath = ''): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'found' => false,
				'attachments' => [],
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$result = $this->mailReferenceService->listMailAttachments($storagePath);
		return new JSONResponse($result, (bool)($result['found'] ?? false) ? Http::STATUS_OK : Http::STATUS_NOT_FOUND);
	}

	#[NoAdminRequired]
	public function exportMailAttachments(string $storagePath = '', string $indexes = '[]', string $targetPath = ''): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'exported' => false,
				'count' => 0,
				'paths' => [],
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$decodedIndexes = json_decode($indexes, true);
		$selectedIndexes = is_array($decodedIndexes) ? array_map('intval', $decodedIndexes) : [];
		$result = $this->mailReferenceService->exportMailAttachmentsToFolder($storagePath, $selectedIndexes, $targetPath);
		return new JSONResponse($result, (bool)($result['exported'] ?? false) ? Http::STATUS_OK : Http::STATUS_BAD_REQUEST);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function prepareNewMail(string $contactUid = '', string $secondaryContactUid = ''): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'found' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		return new JSONResponse($this->mailReplyService->buildNewDraft($contactUid, $secondaryContactUid));
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function prepareMailReply(string $storagePath = '', string $mode = 'reply'): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'found' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$result = strtolower(trim($mode)) === 'forward'
			? $this->mailReplyService->buildForwardDraft($storagePath)
			: $this->mailReplyService->buildDraft($storagePath);
		return new JSONResponse($result, (bool)($result['found'] ?? false) ? Http::STATUS_OK : Http::STATUS_NOT_FOUND);
	}

	#[NoAdminRequired]
	public function sendMailReply(
		string $replyToStoragePath = '',
		string $smtpAccountId = '0',
		string $to = '',
		string $cc = '',
		string $bcc = '',
		string $subject = '',
		string $body = '',
		string $bodyHtml = '',
		string $inReplyTo = '',
		string $referencesHeader = '',
		string $contactUid = '',
		string $secondaryContactUid = '',
		string $private = '0',
		string $mailAttachmentPaths = '',
		string $forwardAttachmentIndexes = '',
		string $collectionPreparationSelections = '',
		string $recipientGroupIds = '[]',
		string $recipientFingerprint = '',
		string $dispatchToken = '',
		string $scheduledAt = '',
		string $priority = 'normal',
	): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_ASSIGN)) {
			return new JSONResponse([
				'sent' => false,
				'created' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		try {
			MailReplyService::validatePriority($priority);
		} catch (\RuntimeException $e) {
			return new JSONResponse(['created' => false, 'message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}

		$groupIds=json_decode($recipientGroupIds,true);
		if (is_array($groupIds) && $groupIds!==[]) {
			try {
				if (trim($cc)!=='' || trim($bcc)!=='') {throw new \RuntimeException('Bei Gruppenversand bitte zusätzliche Empfänger unter An eintragen. Jede Person erhält eine eigene Mail.');}
				$result=$this->mailDispatchService->create($groupIds,$to,$recipientFingerprint,$dispatchToken,[
					'priority'=>$priority,'smtpAccountId'=>(int)$smtpAccountId,'subject'=>$subject,'body'=>$body,'bodyHtml'=>$bodyHtml,'private'=>in_array($private,['1','true'],true),
				],$this->collectMailAttachments($mailAttachmentPaths,$replyToStoragePath,$forwardAttachmentIndexes,$collectionPreparationSelections),$scheduledAt);
				$this->invalidateViewCacheForCurrentUser();return new JSONResponse($result);
			} catch (\RuntimeException $e) {return new JSONResponse(['created'=>false,'message'=>$e->getMessage()],400);}
		}

		if ($scheduledAt !== '') {
			try {
				$draft = compact('priority', 'replyToStoragePath', 'smtpAccountId', 'to', 'cc', 'bcc', 'subject', 'body', 'bodyHtml', 'inReplyTo', 'referencesHeader', 'contactUid', 'secondaryContactUid');
				$draft['private'] = in_array(strtolower(trim($private)), ['1', 'true', 'yes', 'on'], true);
				$result = $this->mailDispatchService->scheduleMessage($dispatchToken, $draft,
					$this->collectMailAttachments($mailAttachmentPaths, $replyToStoragePath, $forwardAttachmentIndexes, $collectionPreparationSelections), $scheduledAt);
				$this->invalidateViewCacheForCurrentUser();
				return new JSONResponse($result);
			} catch (\RuntimeException $e) {
				return new JSONResponse(['created' => false, 'message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
			}
		}

		$result = $this->mailReplyService->sendReply(
			$replyToStoragePath,
			(int)$smtpAccountId,
			$to,
			$cc,
			$bcc,
			$subject,
			$body,
			$bodyHtml,
			$inReplyTo,
			$referencesHeader,
			$contactUid,
			$secondaryContactUid,
			in_array(strtolower(trim($private)), ['1', 'true', 'yes', 'on'], true),
			$this->collectMailAttachments($mailAttachmentPaths, $replyToStoragePath, $forwardAttachmentIndexes, $collectionPreparationSelections),
			null,
			$priority,
		);
		if ((bool)($result['created'] ?? false)) {
			$this->invalidateViewCacheForCurrentUser();
		}

		return new JSONResponse($result, (bool)($result['created'] ?? false) ? Http::STATUS_OK : Http::STATUS_BAD_REQUEST);
	}

	/**
	 * @return list<array<string,mixed>>
	 */
	private function collectMailAttachments(string $mailAttachmentPaths, string $forwardStoragePath = '', string $forwardAttachmentIndexes = '', string $collectionPreparationSelections = ''): array {
		$attachments = [];
		$pathPayload = trim($mailAttachmentPaths);
		if ($pathPayload !== '') {
			try {
				$decoded = json_decode($pathPayload, true, 512, JSON_THROW_ON_ERROR);
			} catch (Throwable) {
				$decoded = [$pathPayload];
			}
			if (!is_array($decoded)) {
				$decoded = [$pathPayload];
			}
			foreach ($decoded as $path) {
				$path = trim((string)$path);
				if ($path !== '') {
					$attachments[] = ['path' => $path];
				}
			}
		}

		$decodedIndexes = json_decode($forwardAttachmentIndexes, true);
		if (is_array($decodedIndexes) && trim($forwardStoragePath) !== '') {
			$indexes = array_values(array_unique(array_map(
				'intval',
				array_filter($decodedIndexes, static fn($index): bool => is_int($index) || (is_string($index) && ctype_digit($index))),
			)));
			foreach ($indexes as $index) {
				$attachment = $this->mailReferenceService->buildMailAttachmentDownload($forwardStoragePath, $index);
				if (is_array($attachment)) {
					$attachment['fileName'] = (string)($attachment['filename'] ?? 'Anhang');
					$attachments[] = $attachment;
				}
			}
		}

		$decodedSelections = json_decode($collectionPreparationSelections, true);
		if (is_array($decodedSelections)) {
			array_push($attachments, ...$this->collectionPreparationService->resolveAttachmentsForOwner($decodedSelections));
		}

		foreach ($this->normalizeUploadedFiles($this->request->getUploadedFile('mailAttachmentFiles')) as $uploadedFile) {
			$tmpName = (string)($uploadedFile['tmp_name'] ?? '');
			$error = (int)($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE);
			if ($error === UPLOAD_ERR_NO_FILE) {
				continue;
			}
			if ($error !== UPLOAD_ERR_OK || $tmpName === '' || !is_uploaded_file($tmpName)) {
				throw new \RuntimeException('Mindestens ein lokaler Anhang konnte nicht gelesen werden.');
			}
			$content = file_get_contents($tmpName);
			if (!is_string($content) || $content === '') {
				throw new \RuntimeException('Mindestens ein lokaler Anhang konnte nicht gelesen werden.');
			}
			$attachments[] = [
				'content' => $content,
				'fileName' => (string)($uploadedFile['name'] ?? 'Anhang'),
				'mimeType' => (string)($uploadedFile['type'] ?? 'application/octet-stream'),
			];
		}

		return $attachments;
	}

	/**
	 * @param mixed $uploadedFiles
	 * @return list<array<string,mixed>>
	 */
	private function normalizeUploadedFiles(mixed $uploadedFiles): array {
		if (!is_array($uploadedFiles)) {
			return [];
		}
		if (isset($uploadedFiles['name']) && is_array($uploadedFiles['name'])) {
			$files = [];
			foreach ($uploadedFiles['name'] as $index => $name) {
				$files[] = [
					'name' => $name,
					'type' => is_array($uploadedFiles['type'] ?? null) ? ($uploadedFiles['type'][$index] ?? '') : '',
					'tmp_name' => is_array($uploadedFiles['tmp_name'] ?? null) ? ($uploadedFiles['tmp_name'][$index] ?? '') : '',
					'error' => is_array($uploadedFiles['error'] ?? null) ? ($uploadedFiles['error'][$index] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE,
					'size' => is_array($uploadedFiles['size'] ?? null) ? ($uploadedFiles['size'][$index] ?? 0) : 0,
				];
			}

			return $files;
		}
		if (isset($uploadedFiles['name'])) {
			return [$uploadedFiles];
		}

		return array_values(array_filter($uploadedFiles, static fn($file): bool => is_array($file)));
	}

	#[NoAdminRequired]
	public function retryMailDelivery(string $storagePath = ''): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_ASSIGN)) {
			return new JSONResponse([
				'sent' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$result = $this->mailReplyService->retry($storagePath);
		if (is_array($result['mail'] ?? null)) {
			$this->invalidateViewCacheForCurrentUser();
		}

		return new JSONResponse($result, (bool)($result['sent'] ?? false) ? Http::STATUS_OK : Http::STATUS_BAD_REQUEST);
	}

	#[NoAdminRequired]
	public function deleteArchivedMail(string $storagePath = ''): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_DELETE)) {
			return new JSONResponse([
				'deleted' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$reference = $this->mailReferenceService->findVisibleMailReferenceByStoragePath($storagePath);
		try {
			$result = $reference?->getDispatchId()
				? $this->mailDispatchService->deleteUnsent((int)$reference->getDispatchId())
				: $this->mailReferenceService->deleteArchivedMail($storagePath);
		} catch (\RuntimeException $e) {
			return new JSONResponse(['deleted' => false, 'message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}
		if ((bool)($result['deleted'] ?? false)) {
			$this->invalidateViewCacheForCurrentUser();
			return new JSONResponse($result, Http::STATUS_OK);
		}

		return new JSONResponse($result, Http::STATUS_BAD_REQUEST);
	}

	#[NoAdminRequired]
	public function listDocumentTemplates(): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_ASSIGN)) {
			return new JSONResponse([
				'found' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		return new JSONResponse([
			'found' => true,
			'templates' => $this->documentTemplateService->listTemplates(),
		], Http::STATUS_OK);
	}

	#[NoAdminRequired]
	public function createDocumentFromTemplate(
		string $templateFileName = '',
		string $documentName = '',
		string $parametersJson = '',
	): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_ASSIGN)) {
			return new JSONResponse([
				'created' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$parameters = [];
		$rawParametersJson = trim($parametersJson);
		if ($rawParametersJson !== '') {
			try {
				$decoded = json_decode($rawParametersJson, true, 512, JSON_THROW_ON_ERROR);
				if (is_array($decoded)) {
					$parameters = $decoded;
				}
			} catch (Throwable) {
				$parameters = [];
			}
		}

		$result = $this->documentTemplateService->createDocumentFromTemplate(
			$templateFileName,
			$documentName,
			$parameters,
		);
		if (!(bool)($result['created'] ?? false)) {
			return new JSONResponse($result, Http::STATUS_BAD_REQUEST);
		}

		$this->invalidateViewCacheForCurrentUser();

		return new JSONResponse($result, Http::STATUS_OK);
	}

	#[NoAdminRequired]
	public function importDocument(
		string $source = 'local',
		string $nextcloudPath = '',
		string $documentCreatedAt = '',
		string $contactUid = '',
		string $unit = '',
		string $subject = '',
		string $sendMail = '0',
		string $recipientEmail = '',
		string $mailSubject = '',
		string $mailBody = '',
	): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_ASSIGN)) {
			return new JSONResponse([
				'created' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		try {
			$source = strtolower(trim($source));
			$shouldSendMail = in_array(strtolower(trim($sendMail)), ['1', 'true', 'yes', 'on'], true);
			if ($source === 'nextcloud') {
				$result = $shouldSendMail
					? $this->mailDocumentImportService->importAndSendFromUserPath($nextcloudPath, $contactUid, $unit, $subject, $recipientEmail, $mailSubject, $mailBody, $documentCreatedAt)
					: $this->documentReferenceService->importDocumentFromUserPath($nextcloudPath, $contactUid, $unit, $subject, $documentCreatedAt);
			} else {
				$uploadedFile = $this->request->getUploadedFile('documentFile');
				$tmpName = is_array($uploadedFile) ? (string)($uploadedFile['tmp_name'] ?? '') : '';
				$originalFileName = is_array($uploadedFile) ? (string)($uploadedFile['name'] ?? '') : '';
				$error = is_array($uploadedFile) ? (int)($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
				if ($error !== UPLOAD_ERR_OK || $tmpName === '' || !is_uploaded_file($tmpName)) {
					return new JSONResponse([
						'created' => false,
						'message' => 'Bitte eine lokale Datei auswählen.',
					], Http::STATUS_BAD_REQUEST);
				}

				$content = file_get_contents($tmpName);
				if (!is_string($content)) {
					return new JSONResponse([
						'created' => false,
						'message' => 'Die lokale Datei konnte nicht gelesen werden.',
					], Http::STATUS_BAD_REQUEST);
				}

				$result = $shouldSendMail
					? $this->mailDocumentImportService->importAndSendContent($content, $originalFileName, $contactUid, $unit, $subject, $recipientEmail, $mailSubject, $mailBody, $documentCreatedAt)
					: $this->documentReferenceService->importDocumentContent($content, $originalFileName, $contactUid, $unit, $subject, $documentCreatedAt);
			}

			if (!(bool)($result['created'] ?? false)) {
				return new JSONResponse($result, Http::STATUS_BAD_REQUEST);
			}

			$this->invalidateViewCacheForCurrentUser();

			return new JSONResponse($result, Http::STATUS_OK);
		} catch (Throwable $exception) {
			$this->logger->error('Team4All document import failed.', [
				'exception' => $exception,
				'source' => trim($source),
				'nextcloudPath' => trim($nextcloudPath),
			]);

			return new JSONResponse([
				'created' => false,
				'message' => $exception->getMessage(),
			], Http::STATUS_INTERNAL_SERVER_ERROR);
		}
	}

	#[NoAdminRequired]
	public function updateNote(string $uri = '', string $note = '', string $uid = '', string $addressBookId = '0'): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_EDIT)) {
			return new JSONResponse([
				'saved' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$saved = $this->contactGroupProvisioningService->updateContactNoteByUri($uri, $note, $uid, (int)$addressBookId);
		if ($saved) {
			$this->invalidateViewCacheForCurrentUser();
		}

		return new JSONResponse([
			'saved' => $saved,
		], $saved ? Http::STATUS_OK : Http::STATUS_BAD_REQUEST);
	}

	#[NoAdminRequired]
	public function fetchContact(string $uid = '', string $uri = '', string $addressBookId = '0'): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'found' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$resolvedAddressBookId = (int)$addressBookId;
		$contact = $uid !== ''
			? $this->contactGroupProvisioningService->getContactByUid($uid, $resolvedAddressBookId)
			: $this->contactGroupProvisioningService->getContactByUri($uri, $resolvedAddressBookId);
		if ($contact === null) {
			return new JSONResponse([
				'found' => false,
			], Http::STATUS_NOT_FOUND);
		}

		return new JSONResponse([
			'found' => true,
			'contact' => $contact,
		]);
	}

	#[NoAdminRequired]
	public function updateContact(
		string $uri = '',
		string $prefix = '',
		string $firstName = '',
		string $lastName = '',
		string $addressType = 'work',
		string $streetAddress = '',
		string $postalCode = '',
		string $locality = '',
		string $telephones = '',
		string $emails = '',
		string $uid = '',
		string $addressBookId = '0',
	): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_EDIT)) {
			return new JSONResponse([
				'saved' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$saved = $this->contactGroupProvisioningService->updateContactDetailsByUri(
			$uri,
			$prefix,
			$firstName,
			$lastName,
			$addressType,
			$streetAddress,
			$postalCode,
			$locality,
			$telephones,
			$emails,
			$uid,
			(int)$addressBookId,
		);
		if ($saved) {
			if (trim($uid) !== '') {
				try {
					$this->contactDistributionService->distributeContactNow($uid, (int)$addressBookId);
				} catch (Throwable $exception) {
					$this->logger->warning('Team4All contact distribution after update failed.', [
						'exception' => $exception,
						'contactUid' => trim($uid),
					]);
				}
			}
			$this->invalidateViewCacheForCurrentUser();
		}

		return new JSONResponse([
			'saved' => $saved,
		], $saved ? Http::STATUS_OK : Http::STATUS_BAD_REQUEST);
	}

	#[NoAdminRequired]
	public function appendContactEmail(string $uid = '', string $uri = '', string $addressBookId = '0', string $email = ''): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_EDIT)) {
			return new JSONResponse([
				'saved' => false,
				'alreadyExists' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$result = $this->contactGroupProvisioningService->appendEmailToContactByIdentity(
			trim($uid),
			trim($uri),
			(int)$addressBookId,
			trim($email),
		);
		if ((bool)($result['saved'] ?? false)) {
			if (trim($uid) !== '') {
				try {
					$this->contactDistributionService->distributeContactNow($uid, (int)$addressBookId);
				} catch (Throwable $exception) {
					$this->logger->warning('Team4All contact distribution after email append failed.', [
						'exception' => $exception,
						'contactUid' => trim($uid),
					]);
				}
			}
			$this->invalidateViewCacheForCurrentUser();
		}

		return new JSONResponse(
			$result,
			((bool)($result['saved'] ?? false) || (bool)($result['alreadyExists'] ?? false)) ? Http::STATUS_OK : Http::STATUS_BAD_REQUEST
		);
	}

	#[NoAdminRequired]
	public function moveGroup(string $company = '', string $targetAddressBookId = '0'): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_GROUPS_MOVE)) {
			return new JSONResponse([
				'moved' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$moved = $this->contactGroupProvisioningService->moveGroupToAddressBook(
			$company,
			(int)$targetAddressBookId,
		);
		if ($moved) {
			$this->invalidateViewCacheForCurrentUser();
		}

		return new JSONResponse([
			'moved' => $moved,
		], $moved ? Http::STATUS_OK : Http::STATUS_BAD_REQUEST);
	}

	#[NoAdminRequired]
	public function setTeamLeader(
		string $company = '',
		string $uid = '',
		string $uri = '',
		string $addressBookId = '0',
		string $mode = 'set',
	): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_EDIT)) {
			return new JSONResponse(['saved' => false, 'removed' => false, 'message' => 'Access denied.'], Http::STATUS_FORBIDDEN);
		}

		$result = strtolower(trim($mode)) === 'clear'
			? $this->contactGroupProvisioningService->clearManualTeamLeader($company)
			: $this->contactGroupProvisioningService->setManualTeamLeader($company, $uid, $uri, (int)$addressBookId);
		if ((bool)($result['saved'] ?? false)) {
			$this->invalidateViewCacheForCurrentUser();
		}

		return new JSONResponse($result, (bool)($result['saved'] ?? false) ? Http::STATUS_OK : Http::STATUS_BAD_REQUEST);
	}

	#[NoAdminRequired]
	public function moveContact(
		string $company = '',
		string $uid = '',
		string $uri = '',
		string $addressBookId = '0',
		string $targetAddressBookId = '0',
		string $mode = '',
		string $sourceUid = '',
		string $sourceUri = '',
		string $sourceAddressBookId = '0',
		string $targetUid = '',
		string $targetUri = '',
		string $mergeTargetAddressBookId = '0',
	): JSONResponse {
		$requiredScope = AppAccessService::SCOPE_GROUPS_MOVE;
		if ($mode === 'delete' || $mode === 'group-delete') {
			$requiredScope = AppAccessService::SCOPE_CONTACTS_DELETE;
		} elseif ($mode === 'merge' || $sourceUid !== '' || $targetUid !== '') {
			$requiredScope = AppAccessService::SCOPE_CONTACTS_EDIT;
		}

		if (!$this->appAccessService->canCurrentUserAccess($requiredScope)) {
			return new JSONResponse([
				'moved' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		if ($mode === 'delete') {
			return $this->handleDeleteContact($uid, $uri, $addressBookId);
		}
		if ($mode === 'group-delete') {
			return $this->handleDeleteGroup($company, $uid, $uri, $addressBookId);
		}

		if ($mode === 'merge' || $sourceUid !== '' || $targetUid !== '') {
			return $this->handleMergeContact(
				$sourceUid,
				$sourceUri,
				$sourceAddressBookId,
				$targetUid,
				$targetUri,
				$mergeTargetAddressBookId !== '0' ? $mergeTargetAddressBookId : $targetAddressBookId,
			);
		}

		$moved = $this->contactGroupProvisioningService->moveContactWithinGroup(
			$company,
			$uid,
			$uri,
			(int)$addressBookId,
			(int)$targetAddressBookId,
		);
		if ($moved) {
			$this->invalidateViewCacheForCurrentUser();
		}

		return new JSONResponse([
			'moved' => $moved,
		], $moved ? Http::STATUS_OK : Http::STATUS_BAD_REQUEST);
	}

	#[NoAdminRequired]
	public function mergeContact(
		string $sourceUid = '',
		string $sourceUri = '',
		string $sourceAddressBookId = '0',
		string $targetUid = '',
		string $targetUri = '',
		string $targetAddressBookId = '0',
	): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_EDIT)) {
			return new JSONResponse([
				'merged' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		return $this->handleMergeContact(
			$sourceUid,
			$sourceUri,
			$sourceAddressBookId,
			$targetUid,
			$targetUri,
			$targetAddressBookId,
		);
	}

	#[NoAdminRequired]
	public function deleteContact(
		string $uid = '',
		string $uri = '',
		string $addressBookId = '0',
	): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_DELETE)) {
			return new JSONResponse([
				'deleted' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		return $this->handleDeleteContact($uid, $uri, $addressBookId);
	}

	#[NoAdminRequired]
	public function deleteGroup(
		string $company = '',
		string $uid = '',
		string $uri = '',
		string $addressBookId = '0',
	): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_DELETE)) {
			return new JSONResponse([
				'deleted' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		return $this->handleDeleteGroup($company, $uid, $uri, $addressBookId);
	}

	private function handleDeleteContact(string $uid = '', string $uri = '', string $addressBookId = '0'): JSONResponse {
		$groupDeleteResult = $this->contactGroupProvisioningService->deleteGroupWithMembers(
			'',
			$uid,
			$uri,
			(int)$addressBookId,
		);
		if ((bool)($groupDeleteResult['deleted'] ?? false)) {
			$this->cleanupDeletedContactData(
				is_array($groupDeleteResult['deletedContactUids'] ?? null) ? $groupDeleteResult['deletedContactUids'] : []
			);
			$this->invalidateViewCacheForCurrentUser();

			return new JSONResponse([
				'deleted' => true,
				'deletedCount' => (int)($groupDeleteResult['deletedCount'] ?? 0),
			], Http::STATUS_OK);
		}

		$deleted = $this->contactGroupProvisioningService->deleteContact($uid, $uri, (int)$addressBookId);
		if (!$deleted) {
			return new JSONResponse([
				'deleted' => false,
				'message' => 'Kontakt konnte nicht gelöscht werden.',
			], Http::STATUS_BAD_REQUEST);
		}

		$this->cleanupDeletedContactData([trim($uid)]);

		$this->invalidateViewCacheForCurrentUser();

		return new JSONResponse([
			'deleted' => true,
		], Http::STATUS_OK);
	}

	private function handleDeleteGroup(
		string $company = '',
		string $uid = '',
		string $uri = '',
		string $addressBookId = '0',
	): JSONResponse {
		$result = $this->contactGroupProvisioningService->deleteGroupWithMembers(
			$company,
			$uid,
			$uri,
			(int)$addressBookId,
		);
		if (!(bool)($result['deleted'] ?? false)) {
			return new JSONResponse([
				'deleted' => false,
				'message' => (string)($result['message'] ?? 'Teamleader und Mitglieder konnten nicht gelöscht werden.'),
			], Http::STATUS_BAD_REQUEST);
		}

		$this->cleanupDeletedContactData(
			is_array($result['deletedContactUids'] ?? null) ? $result['deletedContactUids'] : []
		);

		$this->invalidateViewCacheForCurrentUser();

		return new JSONResponse([
			'deleted' => true,
			'deletedCount' => (int)($result['deletedCount'] ?? 0),
		], Http::STATUS_OK);
	}

	/**
	 * @param list<string> $contactUids
	 */
	private function cleanupDeletedContactData(array $contactUids): void {
		foreach ($contactUids as $contactUid) {
			$resolvedUid = trim((string)$contactUid);
			if ($resolvedUid === '') {
				continue;
			}

			try {
				$this->contactMetaService->deleteMetaByContactUid($resolvedUid);
			} catch (Throwable $exception) {
				$this->logger->warning('Team4All delete cleanup failed while removing contact meta.', [
					'exception' => $exception,
					'contactUid' => $resolvedUid,
				]);
			}

			try {
				$this->documentReferenceService->unassignDocumentsFromContactUid($resolvedUid);
			} catch (Throwable $exception) {
				$this->logger->warning('Team4All delete cleanup failed while unassigning documents.', [
					'exception' => $exception,
					'contactUid' => $resolvedUid,
				]);
			}
		}
	}

	private function handleMergeContact(
		string $sourceUid,
		string $sourceUri,
		string $sourceAddressBookId,
		string $targetUid,
		string $targetUri,
		string $targetAddressBookId,
	): JSONResponse {
		$merged = $this->contactGroupProvisioningService->mergeContacts(
			$sourceUid,
			$sourceUri,
			(int)$sourceAddressBookId,
			$targetUid,
			$targetUri,
			(int)$targetAddressBookId,
		);
		if (!$merged) {
			return new JSONResponse([
				'merged' => false,
				'message' => 'Kontakte konnten nicht zusammengeführt werden.',
			], Http::STATUS_BAD_REQUEST);
		}

		$mergedMeta = $this->contactMetaService->mergeMetaByContactUids($sourceUid, $targetUid);
		$mergedDocuments = $this->documentReferenceService->mergeDocumentsToContactUid($sourceUid, $targetUid);
		$mergedMails = $this->mailReferenceService->mergeMailsToContactUid($sourceUid, $targetUid);
		$this->invalidateViewCacheForCurrentUser();

		return new JSONResponse([
			'merged' => true,
			'meta' => $mergedMeta,
			'documents' => $mergedDocuments,
			'mails' => $mergedMails,
		], Http::STATUS_OK);
	}

	#[NoAdminRequired]
	public function listOwnTrashEntries(string $limit = '100'): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'found' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$resolvedLimit = max(1, min(250, (int)$limit));
		return new JSONResponse([
			'found' => true,
			'entries' => $this->contactTrashService->getActiveEntriesForCurrentUser($resolvedLimit),
		], Http::STATUS_OK);
	}

	#[NoAdminRequired]
	public function restoreOwnTrashEntry(string $trashEntryId = '0'): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_TRASH_RESTORE)) {
			return new JSONResponse([
				'restored' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$result = $this->contactTrashService->restoreEntryForCurrentUser((int)$trashEntryId);
		if ($result['restored']) {
			$this->invalidateViewCacheForCurrentUser();
		}

		return new JSONResponse($result, $result['restored'] ? Http::STATUS_OK : Http::STATUS_BAD_REQUEST);
	}

	private function invalidateViewCacheForCurrentUser(): void {
		$currentUser = $this->groupProvisioningService->getCurrentUser();
		$currentUserUid = $currentUser?->getUID() ?? '';
		if ($currentUserUid === '') {
			return;
		}

		$this->viewCacheService->invalidateUser($currentUserUid);
	}

	private function durationMs(float $startedAt): int {
		return (int)round((microtime(true) - $startedAt) * 1000);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function downloadGroupVCard(string $company = ''): DataDownloadResponse|JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'download' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$vCardDownload = $this->contactGroupProvisioningService->buildGroupVCardDownload($company);
		if ($vCardDownload === null) {
			return new JSONResponse([
				'download' => false,
			], Http::STATUS_NOT_FOUND);
		}

		return new DataDownloadResponse(
			$vCardDownload['content'],
			$vCardDownload['filename'],
			'text/vcard; charset=utf-8',
		);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function downloadContactVCard(
		string $uid = '',
		string $uri = '',
		string $addressBookId = '0',
	): DataDownloadResponse|JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse([
				'download' => false,
				'message' => 'Access denied.',
			], Http::STATUS_FORBIDDEN);
		}

		$vCardDownload = $this->contactGroupProvisioningService->buildContactVCardDownload(
			$uid,
			$uri,
			(int)$addressBookId,
		);
		if ($vCardDownload === null) {
			return new JSONResponse([
				'download' => false,
			], Http::STATUS_NOT_FOUND);
		}

		return new DataDownloadResponse(
			$vCardDownload['content'],
			$vCardDownload['filename'],
			'text/vcard; charset=utf-8',
		);
	}

	/**
	 * @return list<array{id: string, name: string}>
	 */
	private function getMissingRequiredApps(): array {
		$missingApps = [];

		foreach (self::REQUIRED_APPS as $appId => $appName) {
			if (!$this->appManager->isEnabledForAnyone($appId)) {
				$missingApps[] = [
					'id' => $appId,
					'name' => $appName,
				];
			}
		}

		return $missingApps;
	}

	/**
	 * @return list<string>
	 */
	private function parseContactFilterGroups(string $value): array {
		$groups = array_map(
			static fn(string $group): string => mb_strtolower(trim($group)),
			preg_split('/\\|/', $value) ?: []
		);

		return array_values(array_unique(array_filter($groups, static fn(string $group): bool => $group !== '')));
	}

	/**
	 * @param list<array<string, mixed>> $groupEntries
	 * @param list<string> $filterGroups
	 * @return list<array<string, mixed>>
	 */
	private function filterContactGroupEntries(array $groupEntries, string $search, array $filterGroups): array {
		$search = mb_strtolower(trim($search));
		if ($search === '' && $filterGroups === []) {
			return $groupEntries;
		}

		$filteredEntries = [];
		foreach ($groupEntries as $entry) {
			if (($entry['type'] ?? '') === 'person' && is_array($entry['person'] ?? null)) {
				if ($this->contactMatchesFilter($entry['person'], $search, $filterGroups)) {
					$filteredEntries[] = $entry;
				}
				continue;
			}

			$nextEntry = $entry;
			$leader = is_array($entry['leader'] ?? null) ? $entry['leader'] : null;
			$leaderMatches = $leader !== null && $this->contactMatchesFilter($leader, $search, $filterGroups);
			$members = [];
			foreach (($entry['members'] ?? []) as $member) {
				if (is_array($member) && $this->contactMatchesFilter($member, $search, $filterGroups)) {
					$members[] = $member;
				}
			}

			if (!$leaderMatches && $members === []) {
				continue;
			}

			$nextEntry['leader'] = $leaderMatches || $members !== [] ? $leader : null;
			$nextEntry['members'] = $members;
			$filteredEntries[] = $nextEntry;
		}

		return $filteredEntries;
	}

	/**
	 * @param array<string, mixed> $contact
	 * @param list<string> $filterGroups
	 */
	private function contactMatchesFilter(array $contact, string $search, array $filterGroups): bool {
		if ($search !== '') {
			$searchText = mb_strtolower((string)($contact['searchText'] ?? ''));
			if (!str_contains($searchText, $search)) {
				return false;
			}
		}

		if ($filterGroups === []) {
			return true;
		}

		$contactGroups = array_map(
			static fn(string $group): string => mb_strtolower(trim($group)),
			array_filter((array)($contact['contactGroups'] ?? []), static fn(mixed $group): bool => is_string($group))
		);

		return array_intersect($filterGroups, $contactGroups) !== [];
	}

	/**
	 * @param list<array<string, mixed>> $groupEntries
	 */
	private function countContactsInGroupEntries(array $groupEntries): int {
		$count = 0;
		foreach ($groupEntries as $entry) {
			$count += $this->countContactsInGroupEntry($entry);
		}

		return $count;
	}

	/**
	 * @param array<string, mixed> $entry
	 */
	private function countContactsInGroupEntry(array $entry): int {
		if (($entry['type'] ?? '') === 'person' && is_array($entry['person'] ?? null)) {
			return 1;
		}

		return (is_array($entry['leader'] ?? null) ? 1 : 0)
			+ count(array_filter((array)($entry['members'] ?? []), static fn(mixed $member): bool => is_array($member)));
	}

	/**
	 * @param list<array<string, mixed>> $groupEntries
	 * @return list<array<string, mixed>>
	 */
	private function sliceContactGroupEntries(array $groupEntries, int $offset, int $limit): array {
		$offset = max(0, $offset);
		$limit = max(1, $limit);
		$seen = 0;
		$included = 0;
		$page = [];

		foreach ($groupEntries as $entry) {
			$entryCount = $this->countContactsInGroupEntry($entry);
			if ($entryCount <= 0) {
				continue;
			}

			if ($seen + $entryCount <= $offset) {
				$seen += $entryCount;
				continue;
			}

			if ($included >= $limit) {
				break;
			}

			$page[] = $entry;
			$included += $entryCount;
			$seen += $entryCount;
		}

		return $page;
	}

	/**
	 * @param list<array<string, mixed>> $groupEntries
	 * @return list<array<string, mixed>>
	 */
	private function attachDocumentsToGroupEntries(array $groupEntries): array {
		$documentsByContactUid = $this->documentReferenceService->getDocumentsByContactUids(
			$this->collectDocumentContactUids($groupEntries)
		);

		foreach ($groupEntries as &$entry) {
			if (($entry['type'] ?? '') === 'person' && is_array($entry['person'] ?? null)) {
				$personUid = trim((string)($entry['person']['uid'] ?? ''));
				$entry['person']['documents'] = $documentsByContactUid[$personUid] ?? [];
				continue;
			}

			$leaderDocuments = [];
			if (is_array($entry['leader'] ?? null)) {
				$leaderUid = trim((string)($entry['leader']['uid'] ?? ''));
				$leaderDocuments = $documentsByContactUid[$leaderUid] ?? [];
				$entry['leader']['documents'] = $leaderDocuments;
			}

			$groupDocuments = $leaderDocuments;
			$members = is_array($entry['members'] ?? null) ? $entry['members'] : [];
			foreach ($members as &$member) {
				if (!is_array($member)) {
					continue;
				}

				$memberUid = trim((string)($member['uid'] ?? ''));
				$memberDocuments = $documentsByContactUid[$memberUid] ?? [];
				$member['documents'] = $memberDocuments;
				$groupDocuments = $this->mergeDocuments($groupDocuments, $memberDocuments);
			}
			unset($member);

			$entry['members'] = $members;
			$entry['documents'] = $groupDocuments;
		}
		unset($entry);

		return $groupEntries;
	}

	/**
	 * @param list<array<string, mixed>> $groupEntries
	 * @return list<string>
	 */
	private function collectDocumentContactUids(array $groupEntries): array {
		$contactUids = [];

		foreach ($groupEntries as $entry) {
			if (($entry['type'] ?? '') === 'person' && is_array($entry['person'] ?? null)) {
				$uid = trim((string)($entry['person']['uid'] ?? ''));
				if ($uid !== '') {
					$contactUids[] = $uid;
				}
				continue;
			}

			if (is_array($entry['leader'] ?? null)) {
				$uid = trim((string)($entry['leader']['uid'] ?? ''));
				if ($uid !== '') {
					$contactUids[] = $uid;
				}
			}

			foreach (($entry['members'] ?? []) as $member) {
				if (!is_array($member)) {
					continue;
				}

				$uid = trim((string)($member['uid'] ?? ''));
				if ($uid !== '') {
					$contactUids[] = $uid;
				}
			}
		}

		return array_values(array_unique($contactUids));
	}

	/**
	 * @param list<array{contactUid:string,fileName:string,subject:string,subjectValue:string,documentCreatedAt:?string,openUrl:?string}> $documents
	 * @param list<array{contactUid:string,fileName:string,subject:string,subjectValue:string,documentCreatedAt:?string,openUrl:?string}> $additionalDocuments
	 * @return list<array{contactUid:string,fileName:string,subject:string,subjectValue:string,documentCreatedAt:?string,openUrl:?string}>
	 */
	private function mergeDocuments(array $documents, array $additionalDocuments): array {
		$seen = [];
		$merged = [];

		foreach (array_merge($documents, $additionalDocuments) as $document) {
			$key = ($document['contactUid'] ?? '') . '|' . ($document['fileName'] ?? '');
			if ($key === '|' || isset($seen[$key])) {
				continue;
			}

			$seen[$key] = true;
			$merged[] = $document;
		}

		usort($merged, static function (array $left, array $right): int {
			return strcmp((string)($right['documentCreatedAt'] ?? ''), (string)($left['documentCreatedAt'] ?? ''))
				?: strcmp((string)($left['subjectValue'] ?? $left['subject'] ?? ''), (string)($right['subjectValue'] ?? $right['subject'] ?? ''))
				?: strcmp((string)($left['fileName'] ?? ''), (string)($right['fileName'] ?? ''));
		});

		return $merged;
	}
}

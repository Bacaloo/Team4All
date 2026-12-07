<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use OCA\Team4All\Db\DocumentReference;
use OCA\Team4All\Db\DocumentReferenceMapper;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\IURLGenerator;
use OCP\IUserSession;
use Throwable;

class DocumentReferenceService {
	public function __construct(
		private DocumentReferenceMapper $documentReferenceMapper,
		private TeamFolderProvisioningService $teamFolderProvisioningService,
		private IURLGenerator $urlGenerator,
		private AppAccessService $appAccessService,
		private IRootFolder $rootFolder,
		private IUserSession $userSession,
	) {
	}

	/**
	 * @param list<string> $contactUids
	 * @return array<string, list<array{contactUid:string,secondaryContactUid:string,fileName:string,storagePath:string,subject:string,subjectValue:string,note:string,documentCreatedAt:?string,openUrl:?string,private:bool}>>
	 */
	public function getDocumentsByContactUids(array $contactUids): array {
		$documentsByContactUid = [];
		$requestedContactUids = array_flip(array_values(array_filter(array_map('trim', $contactUids), static fn(string $uid): bool => $uid !== '')));
		$documentReferences = $this->filterVisibleDocumentReferences($this->documentReferenceMapper->findByContactUids($contactUids));
		$this->sortDocumentReferences($documentReferences);

		foreach ($documentReferences as $documentReference) {
			$payload = $this->toPayload($documentReference);
			foreach ($this->getAssignedContactUids($documentReference) as $contactUid) {
				if ($contactUid === '' || !isset($requestedContactUids[$contactUid])) {
					continue;
				}

				$documentsByContactUid[$contactUid] ??= [];
				$documentsByContactUid[$contactUid][] = $payload;
			}
		}

		return $documentsByContactUid;
	}

	/**
	 * @return list<array{contactUid:string,secondaryContactUid:string,fileName:string,storagePath:string,subject:string,subjectValue:string,note:string,documentCreatedAt:?string,openUrl:?string,private:bool}>
	 */
	public function getUnassignedDocuments(): array {
		$documentReferences = $this->filterVisibleDocumentReferences($this->documentReferenceMapper->findUnassigned());
		$this->sortDocumentReferences($documentReferences);

		return array_map(
			fn(DocumentReference $documentReference): array => $this->toPayload($documentReference),
			$documentReferences
		);
	}

	/**
	 * @return list<array{contactUid:string,secondaryContactUid:string,fileName:string,storagePath:string,subject:string,subjectValue:string,note:string,documentCreatedAt:?string,openUrl:?string,private:bool}>
	 */
	public function getUnassignedDocumentPage(int $limit = 100, int $offset = 0): array {
		$documentReferences = $this->documentReferenceMapper->findVisibleUnassignedPage(
			$limit,
			$offset,
			$this->getCurrentUserUid(),
			$this->isCurrentUserAdmin(),
		);

		return array_map(
			fn(DocumentReference $documentReference): array => $this->toPayload($documentReference),
			$documentReferences
		);
	}

	public function countVisibleUnassignedDocuments(): int {
		return $this->documentReferenceMapper->countVisibleUnassigned(
			$this->getCurrentUserUid(),
			$this->isCurrentUserAdmin(),
		);
	}

	/**
	 * Returns an assigned document for the current user without exposing arbitrary
	 * Nextcloud files to the collection basket.
	 *
	 * @return array{fileName:string,mimeType:string,content:string}|null
	 */
	public function readVisibleDocumentForCollection(string $storagePath): ?array {
		$storagePath = $this->normalizeStoragePath($storagePath);
		$documentReference = $storagePath !== ''
			? $this->documentReferenceMapper->findOneByStoragePath($storagePath)
			: null;
		if (
			!$documentReference instanceof DocumentReference
			|| trim($documentReference->getContactUid()) === DocumentReferenceSyncService::UNASSIGNED_CONTACT_UID
			|| !$this->canCurrentUserSeeDocument($documentReference)
		) {
			return null;
		}

		$documentsFolder = $this->teamFolderProvisioningService->getDocumentsFolderForUserContext();
		if (!$documentsFolder instanceof Folder) {
			return null;
		}
		$file = $this->findDocumentFile($documentsFolder, $documentReference);
		if (!$file instanceof File) {
			return null;
		}

		try {
			return [
				'fileName' => $file->getName(),
				'mimeType' => $file->getMimeType(),
				'content' => (string)$file->getContent(),
			];
		} catch (Throwable) {
			return null;
		}
	}

	/**
	 * @return list<array{contactUid:string,secondaryContactUid:string,fileName:string,storagePath:string,subject:string,subjectValue:string,note:string,documentCreatedAt:?string,openUrl:?string,private:bool}>
	 */
	public function searchDocumentsByFileName(string $query): array {
		$query = trim($query);
		if (mb_strlen($query) < 3) {
			return [];
		}

		$documentReferences = $this->filterVisibleDocumentReferences(
			$this->documentReferenceMapper->findByFileNameOrStoragePathSearch($query)
		);
		$this->sortDocumentReferences($documentReferences);

		return array_map(
			fn(DocumentReference $documentReference): array => $this->toPayload($documentReference),
			$documentReferences
		);
	}

	public function assignDocumentToContactUid(
		string $fileName,
		string $contactUid = '',
		string $sourceContactUid = '',
		?string $subject = null,
		?string $documentCreatedAt = null,
		string $sourceStoragePath = '',
		string $secondaryContactUid = '',
		?string $note = null,
	): bool {
		$fileName = trim($fileName);
		$contactUid = trim($contactUid);
		$sourceContactUid = trim($sourceContactUid);
		$secondaryContactUid = trim($secondaryContactUid);
		$sourceStoragePath = $this->normalizeStoragePath($sourceStoragePath);
		if ($fileName === '') {
			return false;
		}

		$documentReference = ($sourceStoragePath !== '' && $sourceContactUid !== '')
			? $this->documentReferenceMapper->findOneByStoragePathAndContactUid($sourceStoragePath, $sourceContactUid)
			: null;
		if (!$documentReference instanceof DocumentReference) {
			$documentReference = $sourceStoragePath !== ''
				? $this->documentReferenceMapper->findOneByStoragePath($sourceStoragePath)
				: null;
		}
		if (!$documentReference instanceof DocumentReference) {
			$documentReference = $sourceContactUid !== ''
				? $this->documentReferenceMapper->findOneByFileNameAndContactUid($fileName, $sourceContactUid)
				: null;
		}
		if (!$documentReference instanceof DocumentReference) {
			$documentReference = $this->documentReferenceMapper->findOneByFileName($fileName);
		}
		if (!$documentReference instanceof DocumentReference) {
			return false;
		}

		$hasChanges = false;
		$manualDocumentCreatedAt = $this->parseDocumentDate($documentCreatedAt);
		$resolvedDocumentCreatedAt = $manualDocumentCreatedAt ?? $this->resolveDocumentCreatedAt($documentReference);
		$resolvedSecondaryContactUid = $this->normalizeSecondaryContactUid($contactUid !== '' ? $contactUid : $documentReference->getContactUid(), $secondaryContactUid);

		if ($contactUid !== '' && $documentReference->getContactUid() !== $contactUid) {
			$targetDocument = $sourceStoragePath !== ''
				? $this->documentReferenceMapper->findOneByStoragePathAndContactUid($sourceStoragePath, $contactUid)
				: null;
			if (!$targetDocument instanceof DocumentReference && $sourceStoragePath === '') {
				$targetDocument = $this->documentReferenceMapper->findOneByFileNameAndContactUid($fileName, $contactUid);
			}
			if (
				$targetDocument instanceof DocumentReference
				&& (int)($targetDocument->getId() ?? 0) !== (int)($documentReference->getId() ?? 0)
			) {
				$targetChanged = false;
				if ($subject !== null) {
					$subject = trim($subject);
					if (trim((string)$targetDocument->getSubject()) !== $subject) {
						$targetDocument->setSubject($subject !== '' ? $subject : null);
						$targetChanged = true;
					}
				} elseif (trim((string)$targetDocument->getSubject()) === '' && trim((string)$documentReference->getSubject()) !== '') {
					$targetDocument->setSubject($documentReference->getSubject());
					$targetChanged = true;
				}
				if ($note !== null) {
					$note = trim($note);
					if (trim((string)$targetDocument->getNote()) !== $note) {
						$targetDocument->setNote($note !== '' ? $note : null);
						$targetChanged = true;
					}
				} elseif (trim((string)$targetDocument->getNote()) === '' && trim((string)$documentReference->getNote()) !== '') {
					$targetDocument->setNote($documentReference->getNote());
					$targetChanged = true;
				}

				if ($manualDocumentCreatedAt instanceof DateTimeInterface) {
					if ($this->formatDateTime($targetDocument->getDocumentCreatedAt()) !== $this->formatDateTime($manualDocumentCreatedAt)) {
						$targetDocument->setDocumentCreatedAt($this->toMutableDateTime($manualDocumentCreatedAt));
						$targetChanged = true;
					}
				} elseif ($targetDocument->getDocumentCreatedAt() === null && $resolvedDocumentCreatedAt instanceof DateTimeInterface) {
					$targetDocument->setDocumentCreatedAt($this->toMutableDateTime($resolvedDocumentCreatedAt));
					$targetChanged = true;
				}
				$sourceStoragePath = $this->resolveStoragePath($documentReference);
				if ($sourceStoragePath !== $this->resolveStoragePath($targetDocument)) {
					$targetDocument->setStoragePath($sourceStoragePath);
					$targetChanged = true;
				}
				if ($this->moveDocumentToDateFolder($targetDocument, $targetDocument->getDocumentCreatedAt())) {
					$targetChanged = true;
				}
				if (trim((string)$targetDocument->getSecondaryContactUid()) !== $resolvedSecondaryContactUid) {
					$targetDocument->setSecondaryContactUid($resolvedSecondaryContactUid !== '' ? $resolvedSecondaryContactUid : null);
					$targetChanged = true;
				}

				if ($targetChanged) {
					$this->documentReferenceMapper->update($targetDocument);
				}
				$this->documentReferenceMapper->delete($documentReference);

				return true;
			}

			$documentReference->setContactUid($contactUid);
			$hasChanges = true;
		}

		if (trim((string)$documentReference->getSecondaryContactUid()) !== $resolvedSecondaryContactUid) {
			$documentReference->setSecondaryContactUid($resolvedSecondaryContactUid !== '' ? $resolvedSecondaryContactUid : null);
			$hasChanges = true;
		}

		if ($subject !== null) {
			$subject = trim($subject);
			$existingSubject = trim((string)$documentReference->getSubject());
			if ($existingSubject !== $subject) {
				$documentReference->setSubject($subject !== '' ? $subject : null);
				$hasChanges = true;
			}
		}
		if ($note !== null) {
			$note = trim($note);
			if (trim((string)$documentReference->getNote()) !== $note) {
				$documentReference->setNote($note !== '' ? $note : null);
				$hasChanges = true;
			}
		}

		if (
			$resolvedDocumentCreatedAt instanceof DateTimeInterface
			&& $this->formatDateTime($documentReference->getDocumentCreatedAt()) !== $this->formatDateTime($resolvedDocumentCreatedAt)
		) {
			$documentReference->setDocumentCreatedAt($this->toMutableDateTime($resolvedDocumentCreatedAt));
			$hasChanges = true;
		}
		if ($this->moveDocumentToDateFolder($documentReference, $documentReference->getDocumentCreatedAt())) {
			$hasChanges = true;
		}

		if ($hasChanges) {
			$this->documentReferenceMapper->update($documentReference);
		}

		return true;
	}

	/**
	 * @return array{created:bool,document?:array{contactUid:string,fileName:string,storagePath:string,subject:string,subjectValue:string,note:string,documentCreatedAt:?string,openUrl:?string,private:bool},openUrl?:string,message:string}
	 */
	public function importDocumentContent(string $content, string $originalFileName, string $contactUid = '', string $unit = '', string $subject = '', string $documentCreatedAt = ''): array {
		$originalFileName = trim($originalFileName);
		if ($originalFileName === '') {
			return [
				'created' => false,
				'message' => 'Es wurde keine Datei übergeben.',
			];
		}

		$requestedDocumentDate = trim($documentCreatedAt);
		$documentDate = $requestedDocumentDate !== ''
			? $this->parseDocumentDate($requestedDocumentDate)
			: $this->toMutableDateTime(new DateTimeImmutable('now', new DateTimeZone('UTC')));
		if (
			!($documentDate instanceof DateTime)
			|| ($requestedDocumentDate !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedDocumentDate) || $documentDate->format('Y-m-d') !== $requestedDocumentDate))
		) {
			return [
				'created' => false,
				'message' => 'Bitte ein gültiges Speicherdatum auswählen.',
			];
		}

		$documentsFolder = $this->teamFolderProvisioningService->getDocumentsFolderForUserContext();
		if (!$documentsFolder instanceof Folder) {
			return [
				'created' => false,
				'message' => 'Der Team4All-Dokumentordner konnte nicht geöffnet werden.',
			];
		}

		$fileName = $this->buildUniqueImportedFileName($documentsFolder, $originalFileName);
		if ($fileName === '') {
			return [
				'created' => false,
				'message' => 'Der neue Dateiname konnte nicht erzeugt werden.',
			];
		}

		try {
			$documentsFolder->newFile($fileName, $content);
		} catch (Throwable) {
			return [
				'created' => false,
				'message' => 'Die Datei konnte nicht in den Dokumentordner kopiert werden.',
			];
		}

		$reference = new DocumentReference();
		$reference->setContactUid($this->normalizeImportedContactUid($contactUid));
		$reference->setFileName($fileName);
		$reference->setStoragePath($fileName);
		$reference->setSubject($this->buildImportedDocumentSubject($unit, $subject, $originalFileName));
		$reference->setDocumentCreatedAt($this->toMutableDateTime($documentDate));
		$this->moveDocumentToDateFolder($reference, $documentDate);
		$reference = $this->documentReferenceMapper->insert($reference);

		return [
			'created' => true,
			'document' => $this->toPayload($reference),
			'openUrl' => $this->buildDeferredOpenUrl($reference),
			'message' => '',
		];
	}

	/**
	 * @return array{created:bool,document?:array{contactUid:string,fileName:string,storagePath:string,subject:string,subjectValue:string,note:string,documentCreatedAt:?string,openUrl:?string,private:bool},openUrl?:string,message:string}
	 */
	public function importDocumentFromUserPath(string $sourcePath, string $contactUid = '', string $unit = '', string $subject = '', string $documentCreatedAt = ''): array {
		$sourcePath = $this->normalizeUserFilePath($sourcePath);
		if ($sourcePath === '') {
			return [
				'created' => false,
				'message' => 'Bitte eine Nextcloud-Datei auswählen.',
			];
		}

		$user = $this->userSession->getUser();
		if ($user === null) {
			return [
				'created' => false,
				'message' => 'Es ist kein Nextcloud-Benutzer angemeldet.',
			];
		}

		try {
			$userFolder = $this->rootFolder->getUserFolder($user->getUID());
			$sourceNode = $userFolder->get($sourcePath);
		} catch (Throwable) {
			return [
				'created' => false,
				'message' => 'Die Nextcloud-Datei wurde nicht gefunden.',
			];
		}

		if (!$sourceNode instanceof File) {
			return [
				'created' => false,
				'message' => 'Der gewählte Nextcloud-Pfad ist keine Datei.',
			];
		}

		try {
			$content = $sourceNode->getContent();
		} catch (Throwable) {
			return [
				'created' => false,
				'message' => 'Die Nextcloud-Datei konnte nicht gelesen werden.',
			];
		}

		return $this->importDocumentContent((string)$content, $sourceNode->getName(), $contactUid, $unit, $subject, $documentCreatedAt);
	}

	/**
	 * @return array{created:bool,document?:array{contactUid:string,secondaryContactUid:string,fileName:string,storagePath:string,subject:string,subjectValue:string,note:string,documentCreatedAt:?string,openUrl:?string,private:bool},openUrl?:string,message:string}
	 */
	public function copyDocument(string $fileName, string $sourceContactUid = '', string $sourceStoragePath = ''): array {
		$fileName = trim($fileName);
		$sourceContactUid = trim($sourceContactUid);
		$sourceStoragePath = $this->normalizeStoragePath($sourceStoragePath);
		if ($fileName === '') {
			return [
				'created' => false,
				'message' => 'Es wurde kein Dokument übergeben.',
			];
		}

		$sourceReference = ($sourceStoragePath !== '' && $sourceContactUid !== '')
			? $this->documentReferenceMapper->findOneByStoragePathAndContactUid($sourceStoragePath, $sourceContactUid)
			: null;
		if (!$sourceReference instanceof DocumentReference) {
			$sourceReference = $sourceStoragePath !== ''
				? $this->documentReferenceMapper->findOneByStoragePath($sourceStoragePath)
				: null;
		}
		if (!$sourceReference instanceof DocumentReference) {
			$sourceReference = $sourceContactUid !== ''
				? $this->documentReferenceMapper->findOneByFileNameAndContactUid($fileName, $sourceContactUid)
				: null;
		}
		if (!$sourceReference instanceof DocumentReference) {
			$sourceReference = $this->documentReferenceMapper->findOneByFileName($fileName);
		}
		if (!$sourceReference instanceof DocumentReference || !$this->canCurrentUserSeeDocument($sourceReference)) {
			return [
				'created' => false,
				'message' => 'Dokument wurde nicht gefunden.',
			];
		}

		$documentsFolder = $this->teamFolderProvisioningService->getDocumentsFolderForUserContext();
		if (!$documentsFolder instanceof Folder) {
			return [
				'created' => false,
				'message' => 'Der Team4All-Dokumentordner konnte nicht geöffnet werden.',
			];
		}

		$sourceFile = $this->findDocumentFile($documentsFolder, $sourceReference);
		if (!$sourceFile instanceof File) {
			return [
				'created' => false,
				'message' => 'Die Quelldatei wurde nicht gefunden.',
			];
		}

		$copyFileName = $this->buildUniqueImportedFileName($documentsFolder, $fileName);
		if ($copyFileName === '') {
			return [
				'created' => false,
				'message' => 'Der Dateiname für die Kopie konnte nicht erzeugt werden.',
			];
		}

		try {
			$documentsFolder->newFile($copyFileName, (string)$sourceFile->getContent());
		} catch (Throwable) {
			return [
				'created' => false,
				'message' => 'Die Datei konnte nicht kopiert werden.',
			];
		}

		// A copy is a newly created document. Its date and archive location must
		// reflect the copy operation, while the source keeps its original date.
		$documentDate = new DateTimeImmutable('now', new DateTimeZone('UTC'));

		$copyReference = new DocumentReference();
		$copyReference->setContactUid(trim($sourceReference->getContactUid()) !== '' ? $sourceReference->getContactUid() : DocumentReferenceSyncService::UNASSIGNED_CONTACT_UID);
		$copyReference->setSecondaryContactUid($this->normalizeSecondaryContactUid($copyReference->getContactUid(), (string)$sourceReference->getSecondaryContactUid()) ?: null);
		$copyReference->setFileName($copyFileName);
		$copyReference->setStoragePath($copyFileName);
		$copyReference->setSubject($this->buildCopiedDocumentSubject($sourceReference));
		$copyReference->setNote($sourceReference->getNote());
		$copyReference->setDocumentCreatedAt($this->toMutableDateTime($documentDate));
		if ($sourceReference->getPrivateFlag()) {
			$copyReference->setPrivateFlag(1);
			$copyReference->setPrivateOwnerUid($this->getCurrentUserUid() ?: $sourceReference->getPrivateOwnerUid());
		}
		$this->moveDocumentToDateFolder($copyReference, $documentDate);
		$copyReference = $this->documentReferenceMapper->insert($copyReference);

		return [
			'created' => true,
			'document' => $this->toPayload($copyReference),
			'openUrl' => $this->buildDeferredOpenUrl($copyReference),
			'message' => '',
		];
	}

	/**
	 * @return array{updated:bool,private:bool}
	 */
	public function setDocumentPrivateFlag(string $fileName, string $sourceContactUid, bool $private, string $sourceStoragePath = ''): array {
		$fileName = trim($fileName);
		$sourceContactUid = trim($sourceContactUid);
		$sourceStoragePath = $this->normalizeStoragePath($sourceStoragePath);
		if ($fileName === '') {
			return [
				'updated' => false,
				'private' => false,
			];
		}

		$documentReference = ($sourceStoragePath !== '' && $sourceContactUid !== '')
			? $this->documentReferenceMapper->findOneByStoragePathAndContactUid($sourceStoragePath, $sourceContactUid)
			: null;
		if (!$documentReference instanceof DocumentReference) {
			$documentReference = $sourceStoragePath !== ''
				? $this->documentReferenceMapper->findOneByStoragePath($sourceStoragePath)
				: null;
		}
		if (!$documentReference instanceof DocumentReference) {
			$documentReference = $sourceContactUid !== ''
				? $this->documentReferenceMapper->findOneByFileNameAndContactUid($fileName, $sourceContactUid)
				: null;
		}
		if (!$documentReference instanceof DocumentReference) {
			$documentReference = $this->documentReferenceMapper->findOneByFileName($fileName);
		}
		if (!$documentReference instanceof DocumentReference || !$this->canCurrentUserManagePrivateFlag($documentReference)) {
			return [
				'updated' => false,
				'private' => false,
			];
		}

		if ($private) {
			$currentUserUid = $this->getCurrentUserUid();
			if ($currentUserUid === '') {
				return [
					'updated' => false,
					'private' => false,
				];
			}
			$documentReference->setPrivateFlag(1);
			$documentReference->setPrivateOwnerUid($currentUserUid);
		} else {
			$documentReference->setPrivateFlag(0);
			$documentReference->setPrivateOwnerUid(null);
		}

		$this->documentReferenceMapper->update($documentReference);

		return [
			'updated' => true,
			'private' => (bool)$documentReference->getPrivateFlag(),
		];
	}

	public function resolveDocumentOpenUrl(string $fileName, string $contactUid = '', string $storagePath = ''): string {
		$fileName = trim($fileName);
		$contactUid = trim($contactUid);
		$storagePath = $this->normalizeStoragePath($storagePath);
		if ($fileName === '') {
			return '';
		}

		$documentReference = ($storagePath !== '' && $contactUid !== '')
			? $this->documentReferenceMapper->findOneByStoragePathAndContactUid($storagePath, $contactUid)
			: null;
		if (!$documentReference instanceof DocumentReference) {
			$documentReference = $storagePath !== ''
				? $this->documentReferenceMapper->findOneByStoragePath($storagePath)
				: null;
		}
		if (!$documentReference instanceof DocumentReference) {
			$documentReference = $contactUid !== ''
				? $this->documentReferenceMapper->findOneByFileNameAndContactUid($fileName, $contactUid)
				: null;
		}
		if (!$documentReference instanceof DocumentReference) {
			$documentReference = $this->documentReferenceMapper->findOneByFileName($fileName);
		}
		if (!$documentReference instanceof DocumentReference || !$this->canCurrentUserSeeDocument($documentReference)) {
			return '';
		}

		$documentsFolder = $this->teamFolderProvisioningService->getDocumentsFolderForUserContext();
		if (!$documentsFolder instanceof Folder) {
			return '';
		}

		$fileNode = $this->findDocumentFile($documentsFolder, $documentReference);
		if (!$fileNode instanceof File) {
			return '';
		}

		return $this->urlGenerator->getAbsoluteURL('/f/' . rawurlencode((string)$fileNode->getId()));
	}

	/**
	 * @return array{moved:int,mergedDuplicates:int}
	 */
	public function mergeDocumentsToContactUid(string $sourceContactUid, string $targetContactUid): array {
		$sourceContactUid = trim($sourceContactUid);
		$targetContactUid = trim($targetContactUid);
		if ($sourceContactUid === '' || $targetContactUid === '' || $sourceContactUid === $targetContactUid) {
			return [
				'moved' => 0,
				'mergedDuplicates' => 0,
			];
		}

		$sourceDocuments = $this->documentReferenceMapper->findByContactUid($sourceContactUid);
		$moved = 0;
		$mergedDuplicates = 0;

		foreach ($sourceDocuments as $sourceDocument) {
			$fileName = trim($sourceDocument->getFileName());
			if ($fileName === '') {
				continue;
			}

			if (trim((string)$sourceDocument->getSecondaryContactUid()) === $sourceContactUid) {
				$sourceDocument->setSecondaryContactUid($this->normalizeSecondaryContactUid($sourceDocument->getContactUid(), $targetContactUid) ?: null);
				$this->documentReferenceMapper->update($sourceDocument);
				$moved++;
				continue;
			}

			$targetDocument = $this->documentReferenceMapper->findOneByFileNameAndContactUid($fileName, $targetContactUid);
			if ($targetDocument instanceof DocumentReference) {
				$sourceSubject = trim((string)$sourceDocument->getSubject());
				$targetSubject = trim((string)$targetDocument->getSubject());
				if ($targetSubject === '' && $sourceSubject !== '') {
					$targetDocument->setSubject($sourceSubject);
					$this->documentReferenceMapper->update($targetDocument);
				}

				$this->documentReferenceMapper->delete($sourceDocument);
				$mergedDuplicates++;
				continue;
			}

			$sourceDocument->setContactUid($targetContactUid);
			$this->documentReferenceMapper->update($sourceDocument);
			$moved++;
		}

		return [
			'moved' => $moved,
			'mergedDuplicates' => $mergedDuplicates,
		];
	}

	public function unassignDocumentsFromContactUid(string $contactUid): int {
		$contactUid = trim($contactUid);
		if ($contactUid === '') {
			return 0;
		}

		$updated = 0;
		foreach ($this->documentReferenceMapper->findByContactUid($contactUid) as $documentReference) {
			$fileName = trim($documentReference->getFileName());
			if ($fileName === '') {
				continue;
			}

			if (trim((string)$documentReference->getSecondaryContactUid()) === $contactUid) {
				$documentReference->setSecondaryContactUid(null);
				$this->documentReferenceMapper->update($documentReference);
				$updated++;
				continue;
			}

			$unassignedDocument = $this->documentReferenceMapper->findOneByFileNameAndContactUid(
				$fileName,
				DocumentReferenceSyncService::UNASSIGNED_CONTACT_UID,
			);
			if (
				$unassignedDocument instanceof DocumentReference
				&& (int)($unassignedDocument->getId() ?? 0) !== (int)($documentReference->getId() ?? 0)
			) {
				$unassignedSubject = trim((string)$unassignedDocument->getSubject());
				$currentSubject = trim((string)$documentReference->getSubject());
				$shouldUpdateUnassigned = false;
				if ($unassignedSubject === '' && $currentSubject !== '') {
					$unassignedDocument->setSubject($currentSubject);
					$shouldUpdateUnassigned = true;
				}

				if (
					$unassignedDocument->getDocumentCreatedAt() === null
					&& $documentReference->getDocumentCreatedAt() !== null
				) {
					$unassignedDocument->setDocumentCreatedAt($documentReference->getDocumentCreatedAt());
					$shouldUpdateUnassigned = true;
				}

				if ($shouldUpdateUnassigned) {
					$this->documentReferenceMapper->update($unassignedDocument);
				}

				$this->documentReferenceMapper->delete($documentReference);
				$updated++;
				continue;
			}

			$documentReference->setContactUid(DocumentReferenceSyncService::UNASSIGNED_CONTACT_UID);
			$this->documentReferenceMapper->update($documentReference);
			$updated++;
		}

		return $updated;
	}

	/**
	 * @return array{deleted:bool,deletedFile:bool,removedReferences:int}
	 */
	public function deleteDocumentCompletely(string $fileName, string $storagePath = ''): array {
		$fileName = trim($fileName);
		$storagePath = $this->normalizeStoragePath($storagePath);
		if ($fileName === '') {
			return [
				'deleted' => false,
				'deletedFile' => false,
				'removedReferences' => 0,
			];
		}

		$removedReferences = 0;
		$storagePaths = [];
		$references = $storagePath !== ''
			? $this->documentReferenceMapper->findByStoragePath($storagePath)
			: $this->documentReferenceMapper->findByFileName($fileName);
		foreach ($references as $documentReference) {
			$storagePaths[] = $this->resolveStoragePath($documentReference);
			$this->documentReferenceMapper->delete($documentReference);
			$removedReferences++;
		}
		if ($storagePaths === []) {
			$storagePaths[] = $storagePath !== '' ? $storagePath : $fileName;
		}
		$storagePaths = array_values(array_unique(array_filter($storagePaths, static fn(string $path): bool => $path !== '')));

		$deletedFile = false;
		$documentsFolder = $this->teamFolderProvisioningService->getDocumentsFolderForUserContext();
		if ($documentsFolder instanceof Folder) {
			foreach ($storagePaths as $storagePath) {
				try {
					if ($documentsFolder->nodeExists($storagePath)) {
						$fileNode = $documentsFolder->get($storagePath);
						if ($fileNode instanceof File) {
							$fileNode->delete();
							$deletedFile = true;
						}
					}
				} catch (Throwable) {
					$deletedFile = false;
				}
				if ($deletedFile) {
					break;
				}
			}
		}

		return [
			'deleted' => $deletedFile || $removedReferences > 0,
			'deletedFile' => $deletedFile,
			'removedReferences' => $removedReferences,
		];
	}

	/**
	 * @param list<DocumentReference> $documentReferences
	 * @return array<string, array{documentCreatedAt:?DateTime}>
	 */
	private function resolveFileMetadataByDocumentReferences(array $documentReferences): array {
		if ($documentReferences === []) {
			return [];
		}

		$documentsFolder = $this->teamFolderProvisioningService->getDocumentsFolderForUserContext();
		if (!$documentsFolder instanceof Folder) {
			return [];
		}

		$metadataByFileName = [];
		foreach ($documentReferences as $documentReference) {
			$fileName = trim($documentReference->getFileName());
			if ($fileName === '' || array_key_exists($fileName, $metadataByFileName)) {
				continue;
			}

			$fileNode = $this->findDocumentFile($documentsFolder, $documentReference);
			if (!$fileNode instanceof File) {
				continue;
			}

			$metadataByFileName[$fileName] = [
				'documentCreatedAt' => $this->getFileModifiedAt($fileNode),
			];
		}

		return $metadataByFileName;
	}

	private function moveDocumentToDateFolder(DocumentReference $documentReference, ?DateTimeInterface $documentDate): bool {
		if (!$documentDate instanceof DateTimeInterface) {
			return false;
		}

		$fileName = trim($documentReference->getFileName());
		if ($fileName === '') {
			return false;
		}

		$documentsFolder = $this->teamFolderProvisioningService->getDocumentsFolderForUserContext();
		if (!$documentsFolder instanceof Folder) {
			return false;
		}

		$targetDirectory = $documentDate->format('Y') . '/' . $documentDate->format('m');
		$targetPath = $this->normalizeStoragePath($targetDirectory . '/' . $fileName);
		if ($targetPath === '') {
			return false;
		}

		$currentPath = $this->resolveStoragePath($documentReference);
		if ($currentPath === $targetPath) {
			return false;
		}

		$fileNode = $this->findDocumentFile($documentsFolder, $documentReference);
		if (!$fileNode instanceof File) {
			return false;
		}

		$targetFolder = $this->ensureRelativeFolder($documentsFolder, $targetDirectory);
		if (!$targetFolder instanceof Folder) {
			return false;
		}

		try {
			if ($documentsFolder->nodeExists($targetPath)) {
				$existingNode = $documentsFolder->get($targetPath);
				if ($existingNode instanceof File && (int)$existingNode->getId() === (int)$fileNode->getId()) {
					$documentReference->setStoragePath($targetPath);
					return true;
				}

				return false;
			}

			$fileNode->move($documentsFolder->getPath() . '/' . $targetPath);
			$documentReference->setStoragePath($targetPath);
			return true;
		} catch (Throwable) {
			return false;
		}
	}

	private function findDocumentFile(Folder $documentsFolder, DocumentReference $documentReference): ?File {
		foreach (array_unique([$this->resolveStoragePath($documentReference), trim($documentReference->getFileName())]) as $path) {
			$path = $this->normalizeStoragePath($path);
			if ($path === '') {
				continue;
			}

			try {
				if ($documentsFolder->nodeExists($path)) {
					$node = $documentsFolder->get($path);
					if ($node instanceof File) {
						return $node;
					}
				}
			} catch (Throwable) {
				continue;
			}
		}

		return null;
	}

	private function ensureRelativeFolder(Folder $baseFolder, string $relativePath): ?Folder {
		$segments = array_values(array_filter(
			explode('/', $this->normalizeStoragePath($relativePath)),
			static fn(string $segment): bool => $segment !== ''
		));
		$currentFolder = $baseFolder;
		foreach ($segments as $segment) {
			try {
				if ($currentFolder->nodeExists($segment)) {
					$node = $currentFolder->get($segment);
					if (!$node instanceof Folder) {
						return null;
					}
					$currentFolder = $node;
					continue;
				}

				$node = $currentFolder->newFolder($segment);
				if (!$node instanceof Folder) {
					return null;
				}
				$currentFolder = $node;
			} catch (Throwable) {
				return null;
			}
		}

		return $currentFolder;
	}

	private function buildUniqueImportedFileName(Folder $documentsFolder, string $originalFileName): string {
		$extension = $this->extractFileExtension($originalFileName);
		for ($attempt = 0; $attempt < 20; $attempt++) {
			$fileName = $this->generateUuidV4String() . ($extension !== '' ? '.' . $extension : '');
			try {
				if (!$documentsFolder->nodeExists($fileName)) {
					return $fileName;
				}
			} catch (Throwable) {
				return $fileName;
			}
		}

		return '';
	}

	private function extractFileExtension(string $fileName): string {
		$extension = strtolower(trim((string)pathinfo($fileName, PATHINFO_EXTENSION)));
		if (!preg_match('/^[a-z0-9]{1,12}$/', $extension)) {
			return '';
		}

		return $extension;
	}

	private function generateUuidV4String(): string {
		$bytes = random_bytes(16);
		$bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
		$bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

		return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
	}

	private function normalizeImportedContactUid(string $contactUid): string {
		$contactUid = trim($contactUid);
		return $contactUid !== '' ? $contactUid : DocumentReferenceSyncService::UNASSIGNED_CONTACT_UID;
	}

	private function normalizeSecondaryContactUid(string $primaryContactUid, string $secondaryContactUid): string {
		$primaryContactUid = trim($primaryContactUid);
		$secondaryContactUid = trim($secondaryContactUid);
		if (
			$primaryContactUid === ''
			|| $primaryContactUid === DocumentReferenceSyncService::UNASSIGNED_CONTACT_UID
			|| $secondaryContactUid === ''
			|| $secondaryContactUid === DocumentReferenceSyncService::UNASSIGNED_CONTACT_UID
		) {
			return '';
		}

		return $secondaryContactUid !== $primaryContactUid ? $secondaryContactUid : '';
	}

	private function buildImportedDocumentSubject(string $unit, string $subject, string $originalFileName): string {
		$unit = trim($unit);
		$subject = trim($subject);
		if ($unit !== '' && $subject !== '') {
			return $unit . ' - ' . $subject;
		}
		if ($subject !== '') {
			return $subject;
		}
		if ($unit !== '') {
			return $unit;
		}

		return trim($originalFileName);
	}

	private function buildCopiedDocumentSubject(DocumentReference $sourceReference): string {
		$subject = trim((string)$sourceReference->getSubject());
		if ($subject === '') {
			$subject = trim($sourceReference->getFileName());
		}

		return trim($subject . ' (Kopie)');
	}

	private function normalizeUserFilePath(string $path): string {
		$path = $this->normalizeStoragePath($path);
		if (str_starts_with($path, 'files/')) {
			return substr($path, 6);
		}

		return $path;
	}

	/**
	 * @param list<DocumentReference> $documentReferences
	 */
	private function sortDocumentReferences(array &$documentReferences): void {
		usort($documentReferences, function (DocumentReference $left, DocumentReference $right): int {
			return ($right->getDocumentCreatedAt()?->getTimestamp() ?? PHP_INT_MIN) <=> ($left->getDocumentCreatedAt()?->getTimestamp() ?? PHP_INT_MIN)
				?: strcmp((string)$left->getSubject(), (string)$right->getSubject())
				?: strcmp($left->getFileName(), $right->getFileName());
		});
	}

	private function resolveDocumentCreatedAt(DocumentReference $documentReference): ?DateTime {
		if ($documentReference->getDocumentCreatedAt() instanceof DateTimeInterface) {
			return $this->toMutableDateTime($documentReference->getDocumentCreatedAt());
		}

		$fileName = trim($documentReference->getFileName());
		$fileMetadata = $this->resolveFileMetadataByDocumentReferences([$documentReference]);
		$fileDate = $fileMetadata[$fileName]['documentCreatedAt'] ?? null;
		return $fileDate instanceof DateTimeInterface ? $this->toMutableDateTime($fileDate) : null;
	}

	private function resolveStoragePath(DocumentReference $documentReference): string {
		$storagePath = $this->normalizeStoragePath((string)$documentReference->getStoragePath());
		if ($storagePath !== '') {
			return $storagePath;
		}

		return $this->normalizeStoragePath($documentReference->getFileName());
	}

	private function normalizeStoragePath(string $path): string {
		$path = str_replace('\\', '/', trim($path));
		$path = preg_replace('#/+#', '/', $path) ?? $path;
		$path = trim($path, '/');
		if ($path === '') {
			return '';
		}

		$segments = [];
		foreach (explode('/', $path) as $segment) {
			$segment = trim($segment);
			if ($segment === '' || $segment === '.') {
				continue;
			}
			if ($segment === '..') {
				return '';
			}
			$segments[] = $segment;
		}

		return implode('/', $segments);
	}

	private function parseDocumentDate(?string $value): ?DateTime {
		$value = trim((string)$value);
		if ($value === '') {
			return null;
		}

		$date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
		if (!$date instanceof DateTimeImmutable) {
			try {
				$date = new DateTimeImmutable($value, new DateTimeZone('UTC'));
			} catch (Throwable) {
				return null;
			}
		}

		return $this->toMutableDateTime($date);
	}

	private function getFileModifiedAt(File $file): ?DateTime {
		try {
			$timestamp = $file->getMTime();
		} catch (Throwable) {
			return null;
		}

		if (!is_int($timestamp) || $timestamp <= 0) {
			return null;
		}

		return (new DateTime('@' . $timestamp))->setTimezone(new DateTimeZone('UTC'));
	}

	private function toMutableDateTime(DateTimeInterface $date): DateTime {
		return new DateTime($date->format(DATE_ATOM));
	}

	private function formatDateTime(?DateTimeInterface $date): string {
		return $date instanceof DateTimeInterface ? $date->format(DATE_ATOM) : '';
	}

	/**
	 * @param list<DocumentReference> $documentReferences
	 * @return list<DocumentReference>
	 */
	private function filterVisibleDocumentReferences(array $documentReferences): array {
		return array_values(array_filter(
			$documentReferences,
			fn(DocumentReference $documentReference): bool => $this->canCurrentUserSeeDocument($documentReference)
		));
	}

	private function canCurrentUserSeeDocument(DocumentReference $documentReference): bool {
		if (!$documentReference->getPrivateFlag()) {
			return true;
		}

		if ($this->isCurrentUserAdmin()) {
			return true;
		}

		$currentUserUid = $this->getCurrentUserUid();
		$ownerUid = trim((string)$documentReference->getPrivateOwnerUid());

		return $currentUserUid !== '' && $ownerUid !== '' && strcasecmp($currentUserUid, $ownerUid) === 0;
	}

	private function canCurrentUserManagePrivateFlag(DocumentReference $documentReference): bool {
		if (!$documentReference->getPrivateFlag()) {
			return true;
		}

		return $this->canCurrentUserSeeDocument($documentReference);
	}

	private function getCurrentUserUid(): string {
		$user = $this->appAccessService->getCurrentUser();

		return $user !== null ? trim($user->getUID()) : '';
	}

	private function isCurrentUserAdmin(): bool {
		$user = $this->appAccessService->getCurrentUser();

		return $user !== null && $this->appAccessService->isUserAdmin($user);
	}

	/**
	 * @return list<string>
	 */
	private function getAssignedContactUids(DocumentReference $documentReference): array {
		$contactUids = [
			trim($documentReference->getContactUid()),
			trim((string)$documentReference->getSecondaryContactUid()),
		];

		return array_values(array_unique(array_filter($contactUids, static fn(string $contactUid): bool => $contactUid !== '')));
	}

	/**
	 * @return array{contactUid:string,secondaryContactUid:string,fileName:string,storagePath:string,subject:string,subjectValue:string,note:string,documentCreatedAt:?string,openUrl:?string,private:bool}
	 */
	private function toPayload(DocumentReference $documentReference): array {
		$subjectValue = trim((string)$documentReference->getSubject());
		$fileName = trim($documentReference->getFileName());

		return [
			'favoriteKey' => FavoriteService::documentKey($this->resolveStoragePath($documentReference)),
			'contactUid' => $documentReference->getContactUid(),
			'secondaryContactUid' => trim((string)$documentReference->getSecondaryContactUid()),
			'fileName' => $fileName,
			'storagePath' => $this->resolveStoragePath($documentReference),
			'subject' => $subjectValue !== '' ? $subjectValue : $fileName,
			'subjectValue' => $subjectValue,
			'note' => trim((string)$documentReference->getNote()),
			'documentCreatedAt' => $documentReference->getDocumentCreatedAt()?->format(DATE_ATOM),
			'openUrl' => $this->buildDeferredOpenUrl($documentReference),
			'private' => (bool)$documentReference->getPrivateFlag(),
		];
	}

	private function buildDeferredOpenUrl(DocumentReference $documentReference): string {
		$fileName = trim($documentReference->getFileName());
		if ($fileName === '') {
			return '';
		}

		return $this->urlGenerator->linkToRoute('team4all.page.openDocument', [
			'fileName' => $fileName,
			'contactUid' => trim($documentReference->getContactUid()),
			'storagePath' => $this->resolveStoragePath($documentReference),
		]);
	}
}

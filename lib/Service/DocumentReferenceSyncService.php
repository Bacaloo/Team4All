<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use DateTime;
use DateTimeInterface;
use DateTimeZone;
use OCA\Team4All\Db\DocumentReference;
use OCA\Team4All\Db\DocumentReferenceMapper;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\IDBConnection;
use Sabre\VObject\Component\VCard;
use Sabre\VObject\Reader;
use Throwable;

class DocumentReferenceSyncService {
	public const UNASSIGNED_CONTACT_UID = '__unassigned__';

	public function __construct(
		private DocumentReferenceMapper $documentReferenceMapper,
		private TeamFolderProvisioningService $teamFolderProvisioningService,
		private ContactGroupProvisioningService $contactGroupProvisioningService,
		private IDBConnection $db,
	) {
	}

	/**
	 * @return array{available:bool,added:int,deleted:int,total:int,folders:int,message:?string,folderPath:string}
	 */
	public function syncFromDocumentsFolder(): array {
		$documentsFolder = $this->teamFolderProvisioningService->getDocumentsFolderForBackgroundJob();
		if (!$documentsFolder instanceof Folder) {
			$documentsFolder = $this->teamFolderProvisioningService->getDocumentsFolderForUserContext();
		}

		if (!$documentsFolder instanceof Folder) {
			return $this->buildResult(
				false,
				0,
				0,
				0,
				0,
				'Team4All/Dokumente konnte für den Dokumentabgleich nicht aufgelöst werden.'
			);
		}

		$folderPath = $this->safeFolderPath($documentsFolder);
		$scanWarning = $this->refreshFolderFileCache($documentsFolder);
		$folderCount = 0;
		$currentFiles = $this->collectFiles($documentsFolder, '', $folderCount);
		$referenceCount = $this->documentReferenceMapper->countAll();
		$existingReferences = $this->documentReferenceMapper->findAllReferences();
		if ($currentFiles === [] && $referenceCount > 0) {
			return $this->buildResult(
				false,
				0,
				0,
				0,
				0,
				trim('Team4All/Dokumente wurde erreicht, lieferte aber keine Dateien. Bestehende Datensätze wurden nicht geändert. ' . ($scanWarning ?? '')),
				$folderPath
			);
		}

		$referencesByStoragePath = [];
		$referencesByFileNameWithStorage = [];
		$assignedLegacyByFileName = [];
		$unassignedLegacyByFileName = [];
		foreach ($existingReferences as $reference) {
			$fileName = trim($reference->getFileName());
			$storagePath = $this->normalizeStoragePath((string)$reference->getStoragePath());
			if ($storagePath !== '') {
				$referencesByStoragePath[$storagePath] ??= [];
				$referencesByStoragePath[$storagePath][] = $reference;
				if ($fileName !== '') {
					$referencesByFileNameWithStorage[$fileName] ??= [];
					$referencesByFileNameWithStorage[$fileName][] = $reference;
				}
				continue;
			}
			if ($fileName === '') {
				continue;
			}

			if (trim($reference->getContactUid()) === self::UNASSIGNED_CONTACT_UID) {
				$unassignedLegacyByFileName[$fileName] ??= [];
				$unassignedLegacyByFileName[$fileName][] = $reference;
				continue;
			}

			$assignedLegacyByFileName[$fileName] ??= [];
			$assignedLegacyByFileName[$fileName][] = $reference;
		}

		$added = 0;
		$deleted = 0;
		foreach ($currentFiles as $fileEntry) {
			$fileName = $fileEntry['fileName'];
			$storagePath = $fileEntry['storagePath'];
			$matchedReferences = $referencesByStoragePath[$storagePath] ?? [];
			if ($matchedReferences !== []) {
				if (!$this->containsAssignedReference($matchedReferences)) {
					$assignedReference = $this->shiftPreferredAssignedReference($referencesByFileNameWithStorage, $fileName);
					if ($assignedReference instanceof DocumentReference) {
						$this->removeReferenceFromStoragePathMap($referencesByStoragePath, $assignedReference);
						$matchedReferences[] = $assignedReference;
					}
				}
				$deleted += $this->syncMatchedReferences($matchedReferences, $fileEntry, $documentsFolder);
				unset($referencesByStoragePath[$storagePath]);
				$this->removeReferencesFromFileNameMap($referencesByFileNameWithStorage, $fileName, $matchedReferences);
				continue;
			}

			$legacyReference = $this->shiftPreferredReference($referencesByFileNameWithStorage, $fileName)
				?? $this->shiftLegacyReference($assignedLegacyByFileName, $fileName)
				?? $this->shiftLegacyReference($unassignedLegacyByFileName, $fileName);
			if ($legacyReference instanceof DocumentReference) {
				$this->removeReferenceFromStoragePathMap($referencesByStoragePath, $legacyReference);
				if ($documentsFolder instanceof Folder && $this->syncReferenceFileState($legacyReference, $fileEntry, $documentsFolder)) {
					$this->documentReferenceMapper->update($legacyReference);
				}
				continue;
			}

			$reference = new DocumentReference();
			$reference->setContactUid(self::UNASSIGNED_CONTACT_UID);
			$reference->setFileName($fileName);
			$reference->setStoragePath($fileEntry['storagePath']);
			$reference->setSubject(null);
			$reference->setDocumentCreatedAt(null);
			if ($documentsFolder instanceof Folder) {
				$this->syncReferenceFileState($reference, $fileEntry, $documentsFolder);
			}
			$this->documentReferenceMapper->insert($reference);
			$added++;
		}

		foreach ($referencesByStoragePath as $references) {
			foreach ($references as $reference) {
				if (trim($reference->getContactUid()) !== self::UNASSIGNED_CONTACT_UID) {
					continue;
				}
				$this->documentReferenceMapper->delete($reference);
				$deleted++;
			}
		}

		foreach ($unassignedLegacyByFileName as $references) {
			foreach ($references as $reference) {
				$this->documentReferenceMapper->delete($reference);
				$deleted++;
			}
		}

		return $this->buildResult(true, $added, $deleted, count($currentFiles), $folderCount, null, $folderPath);
	}

	/**
	 * @return list<string>
	 */
	public function getUnassignedFileNames(): array {
		return array_map(
			static fn(DocumentReference $reference): string => $reference->getFileName(),
			$this->documentReferenceMapper->findUnassigned()
		);
	}

	/**
	 * @return array{total:int,unassigned:int}
	 */
	public function getOverview(): array {
		return [
			'total' => $this->documentReferenceMapper->countAll(),
			'unassigned' => $this->documentReferenceMapper->countUnassigned(),
		];
	}

	/**
	 * @return array{available:bool,query:string,total:int,limited:bool,folderPath:string,message:?string,results:list<array{fileName:string,storagePath:string,referenced:bool,contactUid:string,contactLabel:string,secondaryContactUid:string,secondaryContactLabel:string,subject:string}>}
	 */
	public function searchFilesByNameInDocumentsFolder(string $query, int $limit = 100): array {
		$query = trim($query);
		$limit = max(1, min(500, $limit));
		if (mb_strlen($query) < 3) {
			return [
				'available' => true,
				'query' => $query,
				'total' => 0,
				'limited' => false,
				'folderPath' => '',
				'message' => $query !== '' ? 'Bitte mindestens 3 Zeichen eingeben.' : null,
				'results' => [],
			];
		}

		$documentsFolder = $this->teamFolderProvisioningService->getDocumentsFolderForUserContext();
		if (!$documentsFolder instanceof Folder) {
			$documentsFolder = $this->teamFolderProvisioningService->getDocumentsFolderForBackgroundJob();
		}

		if (!$documentsFolder instanceof Folder) {
			return [
				'available' => false,
				'query' => $query,
				'total' => 0,
				'limited' => false,
				'folderPath' => '',
				'message' => 'Team4All/Dokumente konnte für die Suche nicht aufgelöst werden.',
				'results' => [],
			];
		}

		$folderPath = $this->safeFolderPath($documentsFolder);
		$scanWarning = $this->refreshFolderFileCache($documentsFolder);
		$folderCount = 0;
		$matchedFiles = [];
		foreach ($this->collectFiles($documentsFolder, '', $folderCount) as $fileEntry) {
			if (mb_stripos($fileEntry['fileName'], $query) === false) {
				continue;
			}

			$matchedFiles[] = $fileEntry;
		}

		$total = count($matchedFiles);
		$limited = $total > $limit;
		$results = [];
		$contactLabelsByUid = [];
		foreach (array_slice($matchedFiles, 0, $limit) as $fileEntry) {
			$reference = $this->documentReferenceMapper->findOneByStoragePath($fileEntry['storagePath']);
			if (!$reference instanceof DocumentReference) {
				$reference = $this->documentReferenceMapper->findOneByFileName($fileEntry['fileName']);
			}

			$contactUid = $reference instanceof DocumentReference ? trim($reference->getContactUid()) : '';
			$secondaryContactUid = $reference instanceof DocumentReference ? trim((string)$reference->getSecondaryContactUid()) : '';
			$results[] = [
				'fileName' => $fileEntry['fileName'],
				'storagePath' => $fileEntry['storagePath'],
				'referenced' => $reference instanceof DocumentReference,
				'contactUid' => $contactUid,
				'contactLabel' => $this->resolveContactLabel($contactUid, $contactLabelsByUid),
				'secondaryContactUid' => $secondaryContactUid,
				'secondaryContactLabel' => $this->resolveContactLabel($secondaryContactUid, $contactLabelsByUid),
				'subject' => $reference instanceof DocumentReference ? trim((string)$reference->getSubject()) : '',
			];
		}

		return [
			'available' => true,
			'query' => $query,
			'total' => $total,
			'limited' => $limited,
			'folderPath' => $folderPath,
			'message' => $scanWarning,
			'results' => $results,
		];
	}

	/**
	 * @param array<string, string> $contactLabelsByUid
	 */
	private function resolveContactLabel(string $contactUid, array &$contactLabelsByUid): string {
		$contactUid = trim($contactUid);
		if ($contactUid === '' || $contactUid === self::UNASSIGNED_CONTACT_UID) {
			return '';
		}

		if (array_key_exists($contactUid, $contactLabelsByUid)) {
			return $contactLabelsByUid[$contactUid];
		}

		$contact = $this->contactGroupProvisioningService->getContactByUid($contactUid);
		$label = is_array($contact) ? trim((string)($contact['name'] ?? $contact['displayName'] ?? '')) : '';
		if ($label === '') {
			$label = $this->resolveContactLabelFromCardDatabase($contactUid);
		}
		$contactLabelsByUid[$contactUid] = $label;

		return $label;
	}

	private function resolveContactLabelFromCardDatabase(string $contactUid): string {
		$contactUid = trim($contactUid);
		if ($contactUid === '') {
			return '';
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('carddata')
			->from('cards')
			->where($qb->expr()->eq('uid', $qb->createNamedParameter($contactUid)))
			->setMaxResults(1);

		try {
			$row = $qb->executeQuery()->fetch();
		} catch (Throwable) {
			return '';
		}

		if (!is_array($row)) {
			return '';
		}

		$cardData = $row['carddata'] ?? '';
		if (is_resource($cardData)) {
			$cardData = stream_get_contents($cardData) ?: '';
		}
		if (!is_string($cardData) || trim($cardData) === '') {
			return '';
		}

		try {
			$vCard = Reader::read($cardData);
		} catch (Throwable) {
			return '';
		}

		if (!$vCard instanceof VCard) {
			return '';
		}

		$formattedName = isset($vCard->FN) ? trim((string)$vCard->FN->getValue()) : '';
		if ($formattedName !== '') {
			return $formattedName;
		}

		if (!isset($vCard->ORG)) {
			return '';
		}

		$organization = $vCard->ORG->getValue();
		$organizationParts = is_array($organization) ? $organization : [$organization];

		return trim(implode(' ', array_filter(array_map(
			static fn(mixed $part): string => trim((string)$part),
			$organizationParts
		))));
	}

	/**
	 * @return list<array{fileName:string,storagePath:string,file:File}>
	 */
	private function collectFiles(Folder $documentsFolder, string $prefix = '', int &$folderCount = 0): array {
		$files = [];

		foreach ($documentsFolder->getDirectoryListing() as $node) {
			$name = trim($node->getName());
			if ($name === '') {
				continue;
			}

			if ($node instanceof Folder) {
				if ($prefix === '' && $name === TeamFolderProvisioningService::TEMPLATES_FOLDER_NAME) {
					continue;
				}
				$folderCount++;
				$childPrefix = $prefix !== '' ? $prefix . '/' . $name : $name;
				$files = array_merge($files, $this->collectFiles($node, $childPrefix, $folderCount));
				continue;
			}

			if (!$node instanceof File) {
				continue;
			}

			$storagePath = $prefix !== '' ? $prefix . '/' . $name : $name;
			$files[] = [
				'fileName' => $name,
				'storagePath' => $storagePath,
				'file' => $node,
			];
		}

		usort($files, static function (array $left, array $right): int {
			return strcasecmp($left['storagePath'], $right['storagePath']);
		});

		return $files;
	}

	/**
	 * @return array{available:bool,added:int,deleted:int,total:int,folders:int,message:?string,folderPath:string}
	 */
	private function buildResult(
		bool $available,
		int $added,
		int $deleted,
		int $total,
		int $folders,
		?string $message = null,
		string $folderPath = '',
	): array {
		return [
			'available' => $available,
			'added' => max(0, $added),
			'deleted' => max(0, $deleted),
			'total' => max(0, $total),
			'folders' => max(0, $folders),
			'message' => $message,
			'folderPath' => $folderPath,
		];
	}

	private function safeFolderPath(Folder $folder): string {
		try {
			return trim($folder->getPath());
		} catch (Throwable) {
			return '';
		}
	}

	private function refreshFolderFileCache(Folder $folder): ?string {
		try {
			$storage = $folder->getStorage();
			$internalPath = trim($folder->getInternalPath(), '/');
		} catch (Throwable $exception) {
			return 'Der Nextcloud-Dateicache konnte vor dem Lesen nicht vorbereitet werden.';
		}

		if (!is_object($storage) || !method_exists($storage, 'getScanner')) {
			return 'Der Storage-Scanner ist für diesen Dokumentordner nicht verfügbar.';
		}

		try {
			$scanner = $storage->getScanner();
		} catch (Throwable) {
			return 'Der Storage-Scanner konnte nicht erzeugt werden.';
		}

		if (!is_object($scanner) || !method_exists($scanner, 'scan')) {
			return 'Der Storage-Scanner unterstützt keinen rekursiven Scan.';
		}

		try {
			$recursiveMode = \OCP\Files\Cache\IScanner::SCAN_RECURSIVE;
			$scanner->scan($internalPath, $recursiveMode);
		} catch (Throwable) {
			return 'Der rekursive Nextcloud-Dateicache-Scan ist fehlgeschlagen.';
		}

		return null;
	}

	/**
	 * @param list<DocumentReference> $matchedReferences
	 * @param array{fileName:string,storagePath:string,file:File} $fileEntry
	 */
	private function syncMatchedReferences(array $matchedReferences, array $fileEntry, ?Folder $documentsFolder): int {
		$deleted = 0;
		$assignedReferences = array_values(array_filter(
			$matchedReferences,
			static fn(DocumentReference $reference): bool => trim($reference->getContactUid()) !== self::UNASSIGNED_CONTACT_UID
		));
		$unassignedReferences = array_values(array_filter(
			$matchedReferences,
			static fn(DocumentReference $reference): bool => trim($reference->getContactUid()) === self::UNASSIGNED_CONTACT_UID
		));

		$referencesToKeep = $assignedReferences !== [] ? $assignedReferences : array_slice($unassignedReferences, 0, 1);
		$referencesToDelete = $assignedReferences !== [] ? $unassignedReferences : array_slice($unassignedReferences, 1);

		foreach ($referencesToKeep as $reference) {
			if ($documentsFolder instanceof Folder && $this->syncReferenceFileState($reference, $fileEntry, $documentsFolder)) {
				$this->documentReferenceMapper->update($reference);
			}
		}

		foreach ($referencesToDelete as $reference) {
			$this->documentReferenceMapper->delete($reference);
			$deleted++;
		}

		return $deleted;
	}

	/**
	 * @param array<string, list<DocumentReference>> $legacyReferencesByFileName
	 */
	private function shiftLegacyReference(array &$legacyReferencesByFileName, string $fileName): ?DocumentReference {
		if (!isset($legacyReferencesByFileName[$fileName]) || $legacyReferencesByFileName[$fileName] === []) {
			return null;
		}

		$reference = array_shift($legacyReferencesByFileName[$fileName]);
		if ($legacyReferencesByFileName[$fileName] === []) {
			unset($legacyReferencesByFileName[$fileName]);
		}

		return $reference instanceof DocumentReference ? $reference : null;
	}

	/**
	 * @param list<DocumentReference> $references
	 */
	private function containsAssignedReference(array $references): bool {
		foreach ($references as $reference) {
			if ($reference instanceof DocumentReference && trim($reference->getContactUid()) !== self::UNASSIGNED_CONTACT_UID) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param array<string, list<DocumentReference>> $referencesByFileName
	 */
	private function shiftPreferredAssignedReference(array &$referencesByFileName, string $fileName): ?DocumentReference {
		if (!isset($referencesByFileName[$fileName]) || $referencesByFileName[$fileName] === []) {
			return null;
		}

		$assignedReferences = array_values(array_filter(
			$referencesByFileName[$fileName],
			static fn(DocumentReference $reference): bool => trim($reference->getContactUid()) !== self::UNASSIGNED_CONTACT_UID
		));
		if ($assignedReferences === []) {
			return null;
		}

		usort(
			$assignedReferences,
			static fn(DocumentReference $left, DocumentReference $right): int => (int)($left->getId() ?? 0) <=> (int)($right->getId() ?? 0)
		);

		$reference = $assignedReferences[0] ?? null;
		if (!$reference instanceof DocumentReference) {
			return null;
		}

		$this->removeReferenceFromFileNameMap($referencesByFileName, $fileName, $reference);
		return $reference;
	}

	/**
	 * @param array<string, list<DocumentReference>> $referencesByFileName
	 */
	private function shiftPreferredReference(array &$referencesByFileName, string $fileName): ?DocumentReference {
		if (!isset($referencesByFileName[$fileName]) || $referencesByFileName[$fileName] === []) {
			return null;
		}

		$references = $referencesByFileName[$fileName];
		usort($references, static function (DocumentReference $left, DocumentReference $right): int {
			$leftUnassigned = trim($left->getContactUid()) === self::UNASSIGNED_CONTACT_UID ? 1 : 0;
			$rightUnassigned = trim($right->getContactUid()) === self::UNASSIGNED_CONTACT_UID ? 1 : 0;
			if ($leftUnassigned !== $rightUnassigned) {
				return $leftUnassigned <=> $rightUnassigned;
			}

			return (int)($left->getId() ?? 0) <=> (int)($right->getId() ?? 0);
		});

		$reference = $references[0] ?? null;
		if (!$reference instanceof DocumentReference) {
			return null;
		}

		$this->removeReferenceFromFileNameMap($referencesByFileName, $fileName, $reference);
		return $reference;
	}

	/**
	 * @param array<string, list<DocumentReference>> $referencesByFileName
	 * @param list<DocumentReference> $references
	 */
	private function removeReferencesFromFileNameMap(array &$referencesByFileName, string $fileName, array $references): void {
		foreach ($references as $reference) {
			if ($reference instanceof DocumentReference) {
				$this->removeReferenceFromFileNameMap($referencesByFileName, $fileName, $reference);
			}
		}
	}

	/**
	 * @param array<string, list<DocumentReference>> $referencesByFileName
	 */
	private function removeReferenceFromFileNameMap(array &$referencesByFileName, string $fileName, DocumentReference $referenceToRemove): void {
		if (!isset($referencesByFileName[$fileName])) {
			return;
		}

		$referencesByFileName[$fileName] = array_values(array_filter(
			$referencesByFileName[$fileName],
			fn(DocumentReference $reference): bool => !$this->referencesAreSame($reference, $referenceToRemove)
		));
		if ($referencesByFileName[$fileName] === []) {
			unset($referencesByFileName[$fileName]);
		}
	}

	/**
	 * @param array<string, list<DocumentReference>> $referencesByStoragePath
	 */
	private function removeReferenceFromStoragePathMap(array &$referencesByStoragePath, DocumentReference $referenceToRemove): void {
		$storagePath = $this->normalizeStoragePath((string)$referenceToRemove->getStoragePath());
		if ($storagePath === '' || !isset($referencesByStoragePath[$storagePath])) {
			return;
		}

		$referencesByStoragePath[$storagePath] = array_values(array_filter(
			$referencesByStoragePath[$storagePath],
			fn(DocumentReference $reference): bool => !$this->referencesAreSame($reference, $referenceToRemove)
		));
		if ($referencesByStoragePath[$storagePath] === []) {
			unset($referencesByStoragePath[$storagePath]);
		}
	}

	private function referencesAreSame(DocumentReference $left, DocumentReference $right): bool {
		$leftId = (int)($left->getId() ?? 0);
		$rightId = (int)($right->getId() ?? 0);
		if ($leftId > 0 && $rightId > 0) {
			return $leftId === $rightId;
		}

		return $left === $right;
	}

	/**
	 * @param array{fileName:string,storagePath:string,file:File} $fileEntry
	 */
	private function syncReferenceFileState(DocumentReference $reference, array $fileEntry, Folder $documentsFolder): bool {
		$changed = $this->syncStoragePath($reference, $fileEntry['storagePath']);

		if (!$reference->getDocumentCreatedAt() instanceof DateTimeInterface) {
			$fileDate = $this->getFileModifiedAt($fileEntry['file']);
			if ($fileDate instanceof DateTimeInterface) {
				$reference->setDocumentCreatedAt($fileDate);
				$changed = true;
			}
		}

		if ($this->moveReferenceFileToDateFolder($reference, $fileEntry['file'], $documentsFolder)) {
			$changed = true;
		}

		return $changed;
	}

	private function syncStoragePath(DocumentReference $reference, string $storagePath): bool {
		$storagePath = $this->normalizeStoragePath($storagePath);
		if ($storagePath === '' || $this->normalizeStoragePath((string)$reference->getStoragePath()) === $storagePath) {
			return false;
		}

		$reference->setStoragePath($storagePath);
		return true;
	}

	private function moveReferenceFileToDateFolder(DocumentReference $reference, File $file, Folder $documentsFolder): bool {
		$documentDate = $reference->getDocumentCreatedAt();
		if (!$documentDate instanceof DateTimeInterface) {
			return false;
		}

		$fileName = trim($reference->getFileName());
		if ($fileName === '') {
			return false;
		}

		$targetDirectory = $documentDate->format('Y') . '/' . $documentDate->format('m');
		$targetPath = $this->normalizeStoragePath($targetDirectory . '/' . $fileName);
		if ($targetPath === '') {
			return false;
		}

		if ($this->normalizeStoragePath((string)$reference->getStoragePath()) === $targetPath) {
			return false;
		}

		if (!$this->ensureRelativeFolder($documentsFolder, $targetDirectory) instanceof Folder) {
			return false;
		}

		try {
			if ($documentsFolder->nodeExists($targetPath)) {
				$existingNode = $documentsFolder->get($targetPath);
				if ($existingNode instanceof File && (int)$existingNode->getId() === (int)$file->getId()) {
					$reference->setStoragePath($targetPath);
					return true;
				}

				return false;
			}

			$file->move($documentsFolder->getPath() . '/' . $targetPath);
			$reference->setStoragePath($targetPath);
			return true;
		} catch (Throwable) {
			return false;
		}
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
}

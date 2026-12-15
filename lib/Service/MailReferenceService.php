<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use OCA\Team4All\Db\MailReference;
use OCA\Team4All\Db\MailReferenceMapper;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\IURLGenerator;
use Throwable;

class MailReferenceService {
	public const UNASSIGNED_CONTACT_UID = '__unassigned__';

	public function __construct(
		private MailReferenceMapper $mailReferenceMapper,
		private TeamFolderProvisioningService $teamFolderProvisioningService,
		private IURLGenerator $urlGenerator,
		private AppAccessService $appAccessService,
		private IRootFolder $rootFolder,
	) {
	}

	/**
	 * @param list<string> $contactUids
	 * @return array<string,list<array<string,mixed>>>
	 */
	public function getMailsByContactUids(array $contactUids): array {
		$mailsByContactUid = [];
		$requestedContactUids = array_flip(array_values(array_filter(array_map('trim', $contactUids), static fn(string $uid): bool => $uid !== '')));
		foreach ($this->filterVisibleMailReferences($this->mailReferenceMapper->findByContactUids($contactUids)) as $mailReference) {
			$payload = $this->toPayload($mailReference, false);
			foreach ([trim($mailReference->getContactUid()), trim((string)$mailReference->getSecondaryContactUid())] as $contactUid) {
				if ($contactUid === '' || !isset($requestedContactUids[$contactUid])) {
					continue;
				}
				$mailsByContactUid[$contactUid] ??= [];
				$mailsByContactUid[$contactUid][] = $payload;
			}
		}

		return $mailsByContactUid;
	}

	/**
	 * @return list<array<string,mixed>>
	 */
	public function getMailsForContactUid(string $contactUid): array {
		return $this->getMailsForContactUids([$contactUid]);
	}

	/**
	 * Returns every visible mail that is assigned to at least one of the given
	 * contacts, regardless of whether the assignment is primary or secondary.
	 *
	 * @param list<string> $contactUids
	 * @return list<array<string,mixed>>
	 */
	public function getMailsForContactUids(array $contactUids): array {
		$contactUids = array_values(array_unique(array_filter(
			array_map('trim', $contactUids),
			static fn(string $uid): bool => $uid !== '',
		)));
		if ($contactUids === []) {
			return [];
		}

		return array_map(
			fn(MailReference $mailReference): array => $this->toPayload($mailReference, false),
			$this->filterVisibleMailReferences($this->mailReferenceMapper->findByContactUids($contactUids)),
		);
	}

	/**
	 * @return list<array<string,mixed>>
	 */
	public function getUnassignedMailPage(int $limit = 100, int $offset = 0): array {
		return array_map(
			fn(MailReference $mailReference): array => $this->toPayload($mailReference, false),
			$this->mailReferenceMapper->findVisibleUnassignedPage($limit, $offset, $this->getCurrentUserUid(), $this->isCurrentUserAdmin()),
		);
	}

	public function countVisibleUnassignedMails(): int {
		return $this->mailReferenceMapper->countVisibleUnassigned($this->getCurrentUserUid(), $this->isCurrentUserAdmin());
	}

	/**
	 * @return array{assigned:bool,mail?:array<string,mixed>,message:string}
	 */
	public function assignMailReference(string $storagePath, string $contactUid, string $secondaryContactUid = '', string $subject = '', bool $private = false, ?string $note = null): array {
		$mailReference = $this->mailReferenceMapper->findOneByStoragePath($this->normalizeStoragePath($storagePath));
		if (!$mailReference instanceof MailReference || !$this->canCurrentUserSeeMail($mailReference)) {
			return [
				'assigned' => false,
				'message' => 'Mail wurde nicht gefunden.',
			];
		}

		$mailReference->setContactUid($this->normalizeImportedContactUid($contactUid));
		$mailReference->setSecondaryContactUid(trim($secondaryContactUid) !== '' ? trim($secondaryContactUid) : null);
		$mailReference->setSubject($this->truncate($subject, 1024));
		if ($note !== null) {
			$note = trim($note);
			$mailReference->setNote($note !== '' ? $note : null);
		}
		$mailReference->setPrivateFlag($private ? 1 : 0);
		$mailReference->setPrivateOwnerUid($private ? ($this->getCurrentUserUid() ?: null) : null);
		$mailReference = $this->mailReferenceMapper->update($mailReference);
		if ($private) {
			$this->deleteMailPreviewPdf($mailReference);
		}

		return [
			'assigned' => true,
			'mail' => $this->toPayload($mailReference),
			'message' => '',
		];
	}

	/**
	 * @param array<string,mixed> $metadata
	 * @return array{created:bool,mail?:array<string,mixed>,message:string}
	 */
	public function importRawMailContent(string $content, array $metadata, string $contactUid = '', bool $private = false, string $secondaryContactUid = '', string $note = ''): array {
		$emailsFolder = $this->teamFolderProvisioningService->getEmailsFolderForUserContext();
		if (!$emailsFolder instanceof Folder) {
			return [
				'created' => false,
				'message' => 'Der Team4All-Mailordner konnte nicht geöffnet werden.',
			];
		}

		$mailDate = $metadata['mailDate'] instanceof DateTimeInterface
			? $this->toMutableDateTime($metadata['mailDate'])
			: new DateTime('now', new DateTimeZone('UTC'));
		$targetDirectory = $mailDate->format('Y') . '/' . $mailDate->format('m');
		$targetFolder = $this->ensureRelativeFolder($emailsFolder, $targetDirectory);
		if (!$targetFolder instanceof Folder) {
			return [
				'created' => false,
				'message' => 'Der Zielordner für die Mail konnte nicht geöffnet werden.',
			];
		}

		$fileName = $this->buildUniqueMailFileName($targetFolder);
		if ($fileName === '') {
			return [
				'created' => false,
				'message' => 'Der neue Mail-Dateiname konnte nicht erzeugt werden.',
			];
		}
		$storagePath = $this->normalizeStoragePath($targetDirectory . '/' . $fileName);

		try {
			$targetFolder->newFile($fileName, $content);
		} catch (Throwable) {
			return [
				'created' => false,
				'message' => 'Die Mail konnte nicht in den Mailordner kopiert werden.',
			];
		}

		$reference = new MailReference();
		$reference->setDispatchId(isset($metadata['dispatchId']) ? (int)$metadata['dispatchId'] : null);
		$reference->setContactUid($this->normalizeImportedContactUid($contactUid));
		$reference->setSecondaryContactUid(trim($secondaryContactUid) !== '' ? trim($secondaryContactUid) : null);
		$reference->setFileName($fileName);
		$reference->setStoragePath($storagePath);
		$reference->setSubject($this->truncate((string)($metadata['subject'] ?? ''), 1024) ?: $fileName);
		$reference->setNote(trim($note) !== '' ? trim($note) : null);
		$reference->setMailFrom($this->truncate((string)($metadata['from'] ?? ''), 4000) ?: null);
		$reference->setMailTo($this->truncate((string)($metadata['to'] ?? ''), 4000) ?: null);
		$reference->setMailDate($mailDate);
		$reference->setMessageId($this->truncate((string)($metadata['messageId'] ?? ''), 1024) ?: null);
		$reference->setDirection($this->normalizeMailDirection((string)($metadata['direction'] ?? 'incoming')));
		$reference->setInReplyTo($this->truncate((string)($metadata['inReplyTo'] ?? ''), 1024) ?: null);
		$reference->setReferencesHeader($this->truncate((string)($metadata['referencesHeader'] ?? ''), 4000) ?: null);
		$reference->setReplyToStoragePath($this->normalizeStoragePath((string)($metadata['replyToStoragePath'] ?? '')) ?: null);
		$reference->setSmtpAccountId(isset($metadata['smtpAccountId']) ? (int)$metadata['smtpAccountId'] : null);
		$reference->setDeliveryStatus($this->normalizeDeliveryStatus((string)($metadata['deliveryStatus'] ?? '')) ?: null);
		$reference->setDeliveryError($this->truncate((string)($metadata['deliveryError'] ?? ''), 4000) ?: null);
		$deliveryAttemptedAt = $metadata['deliveryAttemptedAt'] ?? null;
		$reference->setDeliveryAttemptedAt($deliveryAttemptedAt instanceof DateTimeInterface ? $this->toMutableDateTime($deliveryAttemptedAt) : null);
		$reference->setSourceType($this->truncate((string)($metadata['sourceType'] ?? 'imap'), 32) ?: 'imap');
		$reference->setImapAccountId(isset($metadata['imapAccountId']) ? (int)$metadata['imapAccountId'] : null);
		$reference->setImapUid($this->truncate((string)($metadata['imapUid'] ?? ''), 64) ?: null);
		$reference->setImportedByUid($this->getCurrentUserUid() ?: null);
		$reference->setCreatedAt(new DateTime('now', new DateTimeZone('UTC')));
		if ($private) {
			$reference->setPrivateFlag(1);
			$reference->setPrivateOwnerUid($this->getCurrentUserUid() ?: null);
		}
		$reference = $this->mailReferenceMapper->insert($reference);
		if ($private) {
			$this->deleteMailPreviewPdf($reference);
		}

		return [
			'created' => true,
			'mail' => $this->toPayload($reference, false),
			'message' => '',
		];
	}

	public function getVisibleMailPayload(string $storagePath): ?array
	{
		$reference = $this->findVisibleMailReferenceByStoragePath($storagePath);
		return $reference === null ? null : $this->toPayload($reference, false);
	}

	/** Internal receipt is a separate file and is never part of the outgoing MIME. */
	public function writeDispatchReceipt(
		string $storagePath,
		array $receipt,
	): void {
		$reference = $this->findVisibleMailReferenceByStoragePath($storagePath);
		if ($reference === null) {
			throw new \RuntimeException(
				'Mail für Versandnachweis nicht zugänglich.',
			);
		}
		$folder = $this->teamFolderProvisioningService->getEmailsFolderForUserContext();
		if (!($folder instanceof Folder)) {
			throw new \RuntimeException('Mailordner nicht zugänglich.');
		}
		$stem = preg_replace('/\.eml$/i', '', $storagePath);
		$lines = [
			'Team4All – interner Versandnachweis (nicht Bestandteil der versandten Mail)',
			'Stand: ' . gmdate(DATE_ATOM),
			'Versand: ' . ($receipt['id'] ?? ''),
			'Absender: ' . ($receipt['owner_uid'] ?? ''),
			'Hauptmail: ' . ($receipt['main_path'] ?? ''),
			'',
		];
		if (isset($receipt['due_at'])) {
			$lines[] = 'Geplanter Versand (UTC): ' . gmdate(DATE_ATOM, (int)$receipt['due_at']);
		}
		foreach ($receipt['snapshot']['groups'] ?? [] as $g) {
			$lines[] = 'Gruppe: ' . $g['name'];
		}
		foreach ($receipt['items'] ?? [] as $r) {
			$lines[] = implode(' | ', [
				$r['contact_name'],
				$r['email'],
				$r['state'],
				$r['attempted_at']
					? gmdate(DATE_ATOM, (int) $r['attempted_at'])
					: '',
				$r['error'] ?? '',
			]);
		}
		foreach ($receipt['snapshot']['skipped'] ?? [] as $r) {
			$lines[] = $r['name'] . ' | ohne Mailadresse übersprungen';
		}
		foreach (
			[
				'.versand.json' => json_encode(
					$receipt,
					JSON_PRETTY_PRINT |
						JSON_UNESCAPED_UNICODE |
						JSON_THROW_ON_ERROR,
				),
				'.versand.txt' => implode("\n", $lines) . "\n",
			]
			as $suffix => $content
		) {
			$path = $stem . $suffix;
			if ($folder->nodeExists($path)) {
				$folder->get($path)->putContent($content);
			} else {
				$folder->newFile($path, $content);
			}
		}
	}

	public function resolveMailOpenUrl(string $storagePath): string {
		$storagePath = $this->normalizeStoragePath($storagePath);
		$mailReference = $this->mailReferenceMapper->findOneByStoragePath($storagePath);
		if (!$mailReference instanceof MailReference || !$this->canCurrentUserSeeMail($mailReference)) {
			return '';
		}
		if ($this->isPrivateMail($mailReference)) {
			// A Files link would expose the generated preview through the shared
			// Team4All folder. Keep private mails inside the access-checked view.
			return $this->urlGenerator->getAbsoluteURL('/apps/team4all/mail/original?storagePath=' . rawurlencode($storagePath));
		}

		$emailsFolder = $this->teamFolderProvisioningService->getEmailsFolderForUserContext();
		if (!$emailsFolder instanceof Folder) {
			return '';
		}

		$file = $this->ensureMailPreviewPdf($emailsFolder, $mailReference);
		return $file instanceof File ? $this->urlGenerator->getAbsoluteURL('/f/' . rawurlencode((string)$file->getId())) : '';
	}

	public function resolveOriginalMailOpenUrl(string $storagePath): string {
		$mailReference = $this->mailReferenceMapper->findOneByStoragePath($storagePath);
		if (!$mailReference instanceof MailReference || !$this->canCurrentUserSeeMail($mailReference) || $this->isPrivateMail($mailReference)) {
			return '';
		}

		$emailsFolder = $this->teamFolderProvisioningService->getEmailsFolderForUserContext();
		if (!$emailsFolder instanceof Folder) {
			return '';
		}

		$file = $this->findMailFile($emailsFolder, $mailReference);
		return $file instanceof File ? $this->urlGenerator->getAbsoluteURL('/f/' . rawurlencode((string)$file->getId())) : '';
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public function buildOriginalMailView(string $storagePath): ?array {
		$mailReference = $this->mailReferenceMapper->findOneByStoragePath($this->normalizeStoragePath($storagePath));
		if (!$mailReference instanceof MailReference || !$this->canCurrentUserSeeMail($mailReference)) {
			return null;
		}

		$emailsFolder = $this->teamFolderProvisioningService->getEmailsFolderForUserContext();
		if (!$emailsFolder instanceof Folder) {
			return null;
		}

		$file = $this->findMailFile($emailsFolder, $mailReference);
		if (!$file instanceof File) {
			return null;
		}

		$rawMail = (string)$file->getContent();
		$storagePath = $this->normalizeStoragePath($mailReference->getStoragePath());
		$attachments = [];
		if (!$this->isPrivateMail($mailReference)) {
			foreach ($this->extractMailAttachments($rawMail) as $index => $attachment) {
				$attachments[] = [
					'index' => $index,
					'filename' => $attachment['filename'],
					'mimeType' => $attachment['mimeType'],
					'size' => strlen($attachment['content']),
					'downloadUrl' => $this->urlGenerator->getAbsoluteURL('/apps/team4all/mail/attachment?storagePath=' . rawurlencode($storagePath) . '&index=' . $index),
				];
			}
		}

		return [
			'subject' => trim((string)$mailReference->getSubject()) ?: 'Ohne Betreff',
			'from' => trim((string)$mailReference->getMailFrom()),
			'to' => trim((string)$mailReference->getMailTo()),
			'mailDate' => $mailReference->getMailDate()?->format('d.m.Y H:i') ?? '',
			'body' => $this->extractReadableMailBody($rawMail),
			'attachments' => $attachments,
			'originalFileUrl' => !$this->isPrivateMail($mailReference) ? $this->urlGenerator->getAbsoluteURL('/f/' . rawurlencode((string)$file->getId())) : '',
		];
	}

	/**
	 * @return array{found:bool,preview:string,message:string}
	 */
	public function buildMailPreviewSnippet(string $storagePath, int $lineLimit = 20): array {
		$mailReference = $this->findVisibleMailReferenceByStoragePath($storagePath);
		if (!$mailReference instanceof MailReference) {
			return [
				'found' => false,
				'preview' => '',
				'message' => 'Mail wurde nicht gefunden.',
			];
		}

		$rawMail = $this->readVisibleRawMailContent($mailReference);
		if ($rawMail === '') {
			return [
				'found' => true,
				'preview' => '',
				'message' => 'Kein lesbarer Mailtext gefunden.',
			];
		}

		$preview = $this->limitPreviewLines($this->extractReadableMailBody($rawMail), $lineLimit);
		return [
			'found' => true,
			'preview' => $preview,
			'message' => $preview !== '' ? '' : 'Kein lesbarer Mailtext gefunden.',
		];
	}

	/**
	 * @return array{filename:string,mimeType:string,content:string}|null
	 */
	public function buildMailAttachmentDownload(string $storagePath, int $index): ?array {
		if ($index < 0) {
			return null;
		}

		$mailReference = $this->mailReferenceMapper->findOneByStoragePath($this->normalizeStoragePath($storagePath));
		if (!$mailReference instanceof MailReference || !$this->canCurrentUserSeeMail($mailReference) || $this->isPrivateMail($mailReference)) {
			return null;
		}

		$emailsFolder = $this->teamFolderProvisioningService->getEmailsFolderForUserContext();
		if (!$emailsFolder instanceof Folder) {
			return null;
		}

		$file = $this->findMailFile($emailsFolder, $mailReference);
		if (!$file instanceof File) {
			return null;
		}

		$attachments = $this->extractMailAttachments((string)$file->getContent());
		return $attachments[$index] ?? null;
	}

	/**
	 * @return array{found:bool,attachments:list<array{index:int,filename:string,mimeType:string,size:int}>,message:string}
	 */
	public function listMailAttachments(string $storagePath): array {
		$mailReference = $this->mailReferenceMapper->findOneByStoragePath($this->normalizeStoragePath($storagePath));
		if (!$mailReference instanceof MailReference || !$this->canCurrentUserSeeMail($mailReference) || $this->isPrivateMail($mailReference)) {
			return [
				'found' => false,
				'attachments' => [],
				'message' => 'Mail wurde nicht gefunden oder ist privat markiert.',
			];
		}

		$rawMail = $this->readRawMailContent($mailReference);
		if ($rawMail === '') {
			return [
				'found' => false,
				'attachments' => [],
				'message' => 'Maildatei konnte nicht gelesen werden.',
			];
		}

		$attachments = [];
		foreach ($this->extractMailAttachments($rawMail) as $index => $attachment) {
			$attachments[] = [
				'index' => $index,
				'filename' => $attachment['filename'],
				'mimeType' => $attachment['mimeType'],
				'size' => strlen($attachment['content']),
			];
		}

		return [
			'found' => true,
			'attachments' => $attachments,
			'message' => $attachments !== [] ? '' : 'Diese Mail enthält keine Anhänge.',
		];
	}

	/**
	 * @param list<int> $indexes
	 * @return array{exported:bool,count:int,paths:list<string>,message:string}
	 */
	public function exportMailAttachmentsToFolder(string $storagePath, array $indexes, string $targetPath): array {
		$mailReference = $this->mailReferenceMapper->findOneByStoragePath($this->normalizeStoragePath($storagePath));
		if (!$mailReference instanceof MailReference || !$this->canCurrentUserSeeMail($mailReference) || $this->isPrivateMail($mailReference)) {
			return [
				'exported' => false,
				'count' => 0,
				'paths' => [],
				'message' => 'Mail wurde nicht gefunden oder ist privat markiert.',
			];
		}

		$indexes = array_values(array_unique(array_filter(array_map('intval', $indexes), static fn(int $index): bool => $index >= 0)));
		if ($indexes === []) {
			return [
				'exported' => false,
				'count' => 0,
				'paths' => [],
				'message' => 'Es wurden keine Anhänge ausgewählt.',
			];
		}

		$rawMail = $this->readRawMailContent($mailReference);
		$attachments = $rawMail !== '' ? $this->extractMailAttachments($rawMail) : [];
		if ($attachments === []) {
			return [
				'exported' => false,
				'count' => 0,
				'paths' => [],
				'message' => 'Diese Mail enthält keine Anhänge.',
			];
		}

		$currentUserUid = $this->getCurrentUserUid();
		if ($currentUserUid === '') {
			return [
				'exported' => false,
				'count' => 0,
				'paths' => [],
				'message' => 'Aktueller Benutzer konnte nicht ermittelt werden.',
			];
		}

		$defaultTargetPath = TeamFolderProvisioningService::FOLDER_NAME . '/' . TeamFolderProvisioningService::DOWNLOADS_FOLDER_NAME;
		$targetPath = $this->normalizeStoragePath($targetPath) ?: $defaultTargetPath;
		try {
			if ($targetPath === $defaultTargetPath) {
				$targetFolder = $this->teamFolderProvisioningService->getDownloadsFolderForUserContext();
			} else {
				$userFolder = $this->rootFolder->getUserFolder($currentUserUid);
				$targetFolder = $this->ensureRelativeFolder($userFolder, $targetPath);
			}
		} catch (Throwable) {
			$targetFolder = null;
		}
		if (!$targetFolder instanceof Folder) {
			return [
				'exported' => false,
				'count' => 0,
				'paths' => [],
				'message' => 'Zielordner konnte nicht geöffnet oder angelegt werden.',
			];
		}

		$exportedPaths = [];
		foreach ($indexes as $index) {
			if (!isset($attachments[$index])) {
				continue;
			}
			$attachment = $attachments[$index];
			$fileName = $this->buildUniqueAttachmentFileName($targetFolder, $attachment['filename']);
			try {
				$targetFolder->newFile($fileName, $attachment['content']);
				$exportedPaths[] = $targetPath . '/' . $fileName;
			} catch (Throwable) {
			}
		}

		return [
			'exported' => $exportedPaths !== [],
			'count' => count($exportedPaths),
			'paths' => $exportedPaths,
			'message' => $exportedPaths !== [] ? '' : 'Die ausgewählten Anhänge wurden nicht gefunden.',
		];
	}

	public function findVisibleMailReferenceByStoragePath(string $storagePath): ?MailReference {
		$mailReference = $this->mailReferenceMapper->findOneByStoragePath($this->normalizeStoragePath($storagePath));
		if (!$mailReference instanceof MailReference || !$this->canCurrentUserSeeMail($mailReference)) {
			return null;
		}

		return $mailReference;
	}

	/**
	 * @return array{moved:int,mergedDuplicates:int}
	 */
	public function mergeMailsToContactUid(string $sourceContactUid, string $targetContactUid): array {
		$sourceContactUid = trim($sourceContactUid);
		$targetContactUid = trim($targetContactUid);
		if ($sourceContactUid === '' || $targetContactUid === '' || $sourceContactUid === $targetContactUid) {
			return [
				'moved' => 0,
				'mergedDuplicates' => 0,
			];
		}

		$moved = 0;
		$mergedDuplicates = 0;
		foreach ($this->mailReferenceMapper->findByContactUids([$sourceContactUid]) as $sourceMail) {
			$fileName = trim($sourceMail->getFileName());
			if ($fileName === '') {
				continue;
			}

			if (trim((string)$sourceMail->getSecondaryContactUid()) === $sourceContactUid) {
				$sourceMail->setSecondaryContactUid($this->normalizeSecondaryContactUid($sourceMail->getContactUid(), $targetContactUid) ?: null);
				$this->mailReferenceMapper->update($sourceMail);
				$moved++;
				continue;
			}

			$targetMail = $this->mailReferenceMapper->findOneByFileNameAndContactUid($fileName, $targetContactUid);
			if ($targetMail instanceof MailReference && (int)($targetMail->getId() ?? 0) !== (int)($sourceMail->getId() ?? 0)) {
				$this->mergeMailReferenceMetadata($sourceMail, $targetMail, $sourceContactUid, $targetContactUid);
				$this->mailReferenceMapper->delete($sourceMail);
				$mergedDuplicates++;
				continue;
			}

			$sourceMail->setContactUid($targetContactUid);
			$sourceMail->setSecondaryContactUid($this->normalizeMergedSecondaryContactUid($targetContactUid, (string)$sourceMail->getSecondaryContactUid(), $sourceContactUid, $targetContactUid) ?: null);
			$this->mailReferenceMapper->update($sourceMail);
			$moved++;
		}

		return [
			'moved' => $moved,
			'mergedDuplicates' => $mergedDuplicates,
		];
	}

	public function readVisibleRawMailContent(MailReference $mailReference): string {
		if (!$this->canCurrentUserSeeMail($mailReference)) {
			return '';
		}
		$emailsFolder = $this->teamFolderProvisioningService->getEmailsFolderForUserContext();
		if (!$emailsFolder instanceof Folder) {
			return '';
		}
		$file = $this->findMailFile($emailsFolder, $mailReference);
		if (!$file instanceof File) {
			return '';
		}

		return (string)$file->getContent();
	}

	/**
	 * @return array{fileName:string,pdf:string,attachments:list<array{filename:string,mimeType:string,content:string}>}|null
	 */
	public function buildCollectionMailPackage(string $storagePath): ?array {
		return $this->buildMailPdfPackage($storagePath, true);
	}

	/**
	 * @param list<string> $unavailableAttachmentNames
	 * @return array{fileName:string,pdf:string,attachments:list<array{filename:string,mimeType:string,content:string}>}|null
	 */
	public function buildMailAttachmentPreviewPackage(string $storagePath, array $unavailableAttachmentNames = []): ?array {
		return $this->buildMailPdfPackage($storagePath, false, $unavailableAttachmentNames);
	}

	/**
	 * @param list<string> $unavailableAttachmentNames
	 * @return array{fileName:string,pdf:string,attachments:list<array{filename:string,mimeType:string,content:string}>}|null
	 */
	private function buildMailPdfPackage(string $storagePath, bool $requireAssignedContact, array $unavailableAttachmentNames = []): ?array {
		$mailReference = $this->findVisibleMailReferenceByStoragePath($storagePath);
		if (
			!$mailReference instanceof MailReference
			|| ($requireAssignedContact && trim($mailReference->getContactUid()) === self::UNASSIGNED_CONTACT_UID)
		) {
			return null;
		}
		$rawMail = $this->readVisibleRawMailContent($mailReference);
		if ($rawMail === '') {
			return null;
		}

		$subject = trim((string)$mailReference->getSubject()) ?: 'Mail ohne Betreff';
		return [
			'fileName' => $this->safeCollectionFileName($subject) . '.pdf',
			'pdf' => $this->buildMailPrintPdf(
				$mailReference,
				$this->extractReadableMailBody($rawMail),
				$this->extractMailAttachmentNames($rawMail),
				$unavailableAttachmentNames,
			),
			'attachments' => $this->extractMailAttachments($rawMail),
		];
	}

	private function safeCollectionFileName(string $fileName): string {
		$fileName = trim((string)preg_replace('/[\\x00-\\x1F\\x7F\\\\\/:*?"<>|]+/u', '-', $fileName), " .-\t\n\r\0\x0B");
		return mb_substr($fileName !== '' ? $fileName : 'Mail', 0, 150);
	}

	private function readRawMailContent(MailReference $mailReference): string {
		$emailsFolder = $this->teamFolderProvisioningService->getEmailsFolderForUserContext();
		if (!$emailsFolder instanceof Folder) {
			return '';
		}
		$file = $this->findMailFile($emailsFolder, $mailReference);
		if (!$file instanceof File) {
			return '';
		}

		return (string)$file->getContent();
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public function buildReplyContext(string $storagePath): ?array {
		$mailReference = $this->findVisibleMailReferenceByStoragePath($storagePath);
		if (!$mailReference instanceof MailReference) {
			return null;
		}
		$rawMail = $this->readVisibleRawMailContent($mailReference);
		$headers = $rawMail !== '' ? $this->parseMailPartHeaders($this->mailPartHeaderBlock($rawMail)) : [];
		$messageId = trim((string)$mailReference->getMessageId()) ?: trim($this->mailHeaderValue($headers, 'message-id'));
		$references = trim($this->mailHeaderValue($headers, 'references'));
		$inReplyTo = trim($this->mailHeaderValue($headers, 'in-reply-to'));
		$referenceParts = array_values(array_filter([$references, $inReplyTo, $messageId], static fn(string $value): bool => $value !== ''));
		$subject = trim((string)$mailReference->getSubject()) ?: 'Ohne Betreff';
		if (stripos($subject, 're:') !== 0) {
			$subject = 'Re: ' . $subject;
		}

		$editable = $this->buildEditableMailBody($rawMail);
		return [
			'bodyHtml' => $this->quoteEditableMailBody($this->buildReplyQuotedBody($mailReference, ''), $editable['html']),
			'mail' => $this->toPayload($mailReference),
			'to' => trim((string)$mailReference->getMailFrom()),
			'subject' => $subject,
			'inReplyTo' => $messageId,
			'referencesHeader' => implode(' ', array_unique($referenceParts)),
			'quotedBody' => $this->buildReplyQuotedBody($mailReference, $rawMail),
		];
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public function buildForwardContext(string $storagePath): ?array {
		$mailReference = $this->findVisibleMailReferenceByStoragePath($storagePath);
		if (!$mailReference instanceof MailReference) {
			return null;
		}

		$rawMail = $this->readVisibleRawMailContent($mailReference);
		$subject = trim((string)$mailReference->getSubject()) ?: 'Ohne Betreff';
		if (preg_match('/^(?:wg|fw|fwd)\s*:/i', $subject) !== 1) {
			$subject = 'WG: ' . $subject;
		}
		$attachmentResult = $this->listMailAttachments($storagePath);
		$editable = $this->buildEditableMailBody($rawMail);

		return [
			'mail' => $this->toPayload($mailReference),
			'subject' => $subject,
			'bodyHtml' => $this->quoteEditableMailBody($this->buildForwardedBody($mailReference, ''), $editable['html']),
			'forwardedBody' => $this->buildForwardedBody($mailReference, $rawMail),
			'attachments' => (bool)($attachmentResult['found'] ?? false)
				? array_values(array_filter((array)($attachmentResult['attachments'] ?? []), static fn(array $attachment): bool => !in_array($attachment['index'], $editable['inlineIndexes'], true)))
				: [],
		];
	}

	public function updateMailDeliveryStatus(string $storagePath, string $status, string $error = '', ?DateTimeInterface $attemptedAt = null): ?array {
		$mailReference = $this->findVisibleMailReferenceByStoragePath($storagePath);
		if (!$mailReference instanceof MailReference) {
			return null;
		}

		$mailReference->setDeliveryStatus($this->normalizeDeliveryStatus($status) ?: null);
		$mailReference->setDeliveryError($this->truncate($error, 4000) ?: null);
		$mailReference->setDeliveryAttemptedAt($attemptedAt instanceof DateTimeInterface ? $this->toMutableDateTime($attemptedAt) : new DateTime('now', new DateTimeZone('UTC')));
		$mailReference = $this->mailReferenceMapper->update($mailReference);

		return $this->toPayload($mailReference);
	}

	/**
	 * @return array{deleted:bool,deletedFile:bool,deletedPreview:bool,message:string}
	 */
	public function deleteArchivedMail(string $storagePath): array {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_DELETE)) {
			return [
				'deleted' => false,
				'deletedFile' => false,
				'deletedPreview' => false,
				'message' => 'Access denied.',
			];
		}

		$mailReference = $this->mailReferenceMapper->findOneByStoragePath($this->normalizeStoragePath($storagePath));
		if (!$mailReference instanceof MailReference || !$this->canCurrentUserSeeMail($mailReference)) {
			return [
				'deleted' => false,
				'deletedFile' => false,
				'deletedPreview' => false,
				'message' => 'Archivierte Mail wurde nicht gefunden.',
			];
		}

		if ($mailReference->getDispatchId()) {
			return ['deleted' => false, 'deletedFile' => false, 'deletedPreview' => false,
				'message' => 'Diese Mail gehört zu einem Versandauftrag. Die zusammengehörenden Mails und Versandnachweise bleiben gemeinsam archiviert.'];
		}

		$deletedFile = false;
		$deletedPreview = false;
		$emailsFolder = $this->teamFolderProvisioningService->getEmailsFolderForUserContext();
		if (!$emailsFolder instanceof Folder) {
			return [
				'deleted' => false,
				'deletedFile' => false,
				'deletedPreview' => false,
				'message' => 'Der Team4All-Dateispeicher konnte nicht geöffnet werden.',
			];
		}

		$file = $this->findMailFile($emailsFolder, $mailReference);
		if ($file instanceof File) {
			try {
				$file->delete();
				$deletedFile = true;
			} catch (Throwable) {
				return [
					'deleted' => false,
					'deletedFile' => false,
					'deletedPreview' => false,
					'message' => 'Die archivierte Maildatei konnte nicht gelöscht werden.',
				];
			}
		}

		$previewPath = preg_replace('/\.eml$/i', '.pdf', $mailReference->getStoragePath());
		$previewPath = is_string($previewPath) ? $this->normalizeStoragePath($previewPath) : '';
		if ($previewPath !== '') {
			try {
				if ($emailsFolder->nodeExists($previewPath)) {
					$previewNode = $emailsFolder->get($previewPath);
					if ($previewNode instanceof File) {
						$previewNode->delete();
						$deletedPreview = true;
					}
				}
			} catch (Throwable) {
				$deletedPreview = false;
			}
		}

		$this->mailReferenceMapper->delete($mailReference);

		return [
			'deleted' => true,
			'deletedFile' => $deletedFile,
			'deletedPreview' => $deletedPreview,
			'message' => '',
		];
	}

	/** Delete only files belonging to an already exclusively claimed dispatch.
	 * Keep references until all files are gone, so an interrupted deletion can resume.
	 * @return list<array{storagePath:string,favoriteKey:string}>
	 */
	public function deleteUnsentDispatchFiles(int $id): array {
		$d = $this->mailReferenceMapper->findDispatch($id);
		if (!$d || $d['state'] !== 'deleting' || $d['owner_uid'] !== $this->getCurrentUserUid()
			|| !$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_DELETE)) {
			throw new \RuntimeException('Keine Berechtigung zur Löschung dieses Versandauftrags.');
		}
		$folder = $this->teamFolderProvisioningService->getEmailsFolderForUserContext();
		if (!$folder instanceof Folder) throw new \RuntimeException('Mailordner nicht zugänglich.');
		$references = $this->mailReferenceMapper->findByDispatchId($id);
		$paths = array_merge([$d['main_path']], array_column($d['items'], 'storage_path'));
		$result = [];
		foreach ($references as $reference) {
			if (!$this->canCurrentUserSeeMail($reference)) throw new \RuntimeException('Eine zugehörige Mail ist nicht zugänglich.');
			$paths[] = $reference->getStoragePath();
			$result[] = ['storagePath' => $reference->getStoragePath(), 'favoriteKey' => FavoriteService::mailKey((string)$reference->getMessageId(), $reference->getStoragePath())];
		}
		$files = [];
		foreach (array_unique($paths) as $path) {
			if ($path === '') continue;
			if ($this->normalizeStoragePath($path) !== $path || !preg_match('/\.eml$/i', $path)) throw new \RuntimeException('Ungültiger Mailpfad.');
			$stem = substr($path, 0, -4);
			foreach (['.eml', '.pdf', '.versand.json', '.versand.txt'] as $suffix) {
				if (!$folder->nodeExists($stem . $suffix)) continue;
				$node = $folder->get($stem . $suffix);
				if (!$node instanceof File || !$node->isDeletable()) throw new \RuntimeException('Eine zugehörige Datei kann nicht gelöscht werden.');
				$files[] = $node;
			}
		}
		foreach ($files as $file) $file->delete();
		return $result;
	}

	private function ensureMailPreviewPdf(Folder $emailsFolder, MailReference $mailReference): ?File {
		$mailFile = $this->findMailFile($emailsFolder, $mailReference);
		if (!$mailFile instanceof File) {
			return null;
		}

		$previewPath = preg_replace('/\.eml$/i', '.pdf', $mailReference->getStoragePath());
		$previewPath = is_string($previewPath) && trim($previewPath) !== '' ? $this->normalizeStoragePath($previewPath) : '';
		if ($previewPath === '' || $previewPath === $mailReference->getStoragePath()) {
			return null;
		}

		try {
			if ($emailsFolder->nodeExists($previewPath)) {
				$previewNode = $emailsFolder->get($previewPath);
				if ($previewNode instanceof File) {
					$previewNode->delete();
				}
			}

			$previewFolder = $this->ensureRelativeFolder($emailsFolder, dirname($previewPath));
			if (!$previewFolder instanceof Folder) {
				return null;
			}

			$pdfContent = $this->buildMailPreviewPdf($mailReference, (string)$mailFile->getContent());
			$previewFile = $previewFolder->newFile(basename($previewPath), $pdfContent);
			return $previewFile;
		} catch (Throwable) {
			return null;
		}
	}

	private function deleteMailPreviewPdf(MailReference $mailReference): void {
		$emailsFolder = $this->teamFolderProvisioningService->getEmailsFolderForUserContext();
		if (!$emailsFolder instanceof Folder) {
			return;
		}

		$previewPath = preg_replace('/\.eml$/i', '.pdf', $mailReference->getStoragePath());
		$previewPath = is_string($previewPath) && trim($previewPath) !== '' ? $this->normalizeStoragePath($previewPath) : '';
		if ($previewPath === '' || $previewPath === $mailReference->getStoragePath()) {
			return;
		}

		try {
			if ($emailsFolder->nodeExists($previewPath)) {
				$previewNode = $emailsFolder->get($previewPath);
				if ($previewNode instanceof File) {
					$previewNode->delete();
				}
			}
		} catch (Throwable) {
		}
	}

	private function moveMailToDateFolder(MailReference $mailReference, DateTimeInterface $mailDate): bool {
		$emailsFolder = $this->teamFolderProvisioningService->getEmailsFolderForUserContext();
		if (!$emailsFolder instanceof Folder) {
			return false;
		}
		$targetDirectory = $mailDate->format('Y') . '/' . $mailDate->format('m');
		$targetPath = $this->normalizeStoragePath($targetDirectory . '/' . $mailReference->getFileName());
		$fileNode = $this->findMailFile($emailsFolder, $mailReference);
		if (!$fileNode instanceof File || $targetPath === '') {
			return false;
		}
		$targetFolder = $this->ensureRelativeFolder($emailsFolder, $targetDirectory);
		if (!$targetFolder instanceof Folder) {
			return false;
		}
		try {
			if ($emailsFolder->nodeExists($targetPath)) {
				return false;
			}
			$fileNode->move($emailsFolder->getPath() . '/' . $targetPath);
			$mailReference->setStoragePath($targetPath);
			return true;
		} catch (Throwable) {
			return false;
		}
	}

	private function findMailFile(Folder $emailsFolder, MailReference $mailReference): ?File {
		foreach (array_unique([$mailReference->getStoragePath(), $mailReference->getFileName()]) as $path) {
			$path = $this->normalizeStoragePath($path);
			if ($path === '') {
				continue;
			}
			try {
				if ($emailsFolder->nodeExists($path)) {
					$node = $emailsFolder->get($path);
					if ($node instanceof File) {
						return $node;
					}
				}
			} catch (Throwable) {
			}

			try {
				$absolutePath = $this->normalizeStoragePath($emailsFolder->getPath() . '/' . $path);
				if ($absolutePath !== '') {
					$node = $this->rootFolder->get('/' . $absolutePath);
					if ($node instanceof File) {
						return $node;
					}
				}
			} catch (Throwable) {
			}
		}
		return null;
	}

	private function mergeMailReferenceMetadata(MailReference $sourceMail, MailReference $targetMail, string $sourceContactUid, string $targetContactUid): void {
		$updated = false;
		if (trim((string)$targetMail->getSubject()) === '' && trim((string)$sourceMail->getSubject()) !== '') {
			$targetMail->setSubject($sourceMail->getSubject());
			$updated = true;
		}
		if (trim((string)$targetMail->getStoragePath()) === '' && trim((string)$sourceMail->getStoragePath()) !== '') {
			$targetMail->setStoragePath($sourceMail->getStoragePath());
			$updated = true;
		}
		if (trim((string)$targetMail->getSecondaryContactUid()) === '' && trim((string)$sourceMail->getSecondaryContactUid()) !== '') {
			$targetMail->setSecondaryContactUid($this->normalizeMergedSecondaryContactUid($targetMail->getContactUid(), (string)$sourceMail->getSecondaryContactUid(), $sourceContactUid, $targetContactUid) ?: null);
			$updated = true;
		}
		if ($updated) {
			$this->mailReferenceMapper->update($targetMail);
		}
	}

	private function ensureRelativeFolder(Folder $baseFolder, string $relativePath): ?Folder {
		$currentFolder = $baseFolder;
		foreach (array_filter(explode('/', $this->normalizeStoragePath($relativePath))) as $segment) {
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

	private function buildUniqueAttachmentFileName(Folder $targetFolder, string $fileName): string {
		$fileName = $this->sanitizeAttachmentFileName($fileName);
		$extension = (string)pathinfo($fileName, PATHINFO_EXTENSION);
		$baseName = (string)pathinfo($fileName, PATHINFO_FILENAME);
		$candidate = $fileName;
		for ($counter = 2; $counter < 1000; $counter++) {
			try {
				if (!$targetFolder->nodeExists($candidate)) {
					return $candidate;
				}
			} catch (Throwable) {
				return $candidate;
			}
			$candidate = $baseName . ' (' . $counter . ')' . ($extension !== '' ? '.' . $extension : '');
		}

		return $this->generateUuidV4String() . ($extension !== '' ? '.' . $extension : '');
	}

	private function sanitizeAttachmentFileName(string $fileName): string {
		$fileName = str_replace(['\\', '/', "\0"], ' ', trim($fileName));
		$fileName = preg_replace('/[\x00-\x1F<>:"|?*]+/', '_', $fileName) ?? $fileName;
		$fileName = preg_replace('/\s+/', ' ', $fileName) ?? $fileName;
		$fileName = trim($fileName, " .\t\n\r\0\x0B");
		return $fileName !== '' ? $fileName : 'Anhang';
	}

	private function buildUniqueMailFileName(Folder $emailsFolder): string {
		for ($attempt = 0; $attempt < 20; $attempt++) {
			$fileName = $this->generateUuidV4String() . '.eml';
			try {
				if (!$emailsFolder->nodeExists($fileName)) {
					return $fileName;
				}
			} catch (Throwable) {
				return $fileName;
			}
		}
		return '';
	}

	private function generateUuidV4String(): string {
		$bytes = random_bytes(16);
		$bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
		$bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
		return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
	}

	private function normalizeImportedContactUid(string $contactUid): string {
		$contactUid = trim($contactUid);
		return $contactUid !== '' ? $contactUid : self::UNASSIGNED_CONTACT_UID;
	}

	private function normalizeSecondaryContactUid(string $primaryContactUid, string $secondaryContactUid): string {
		$primaryContactUid = trim($primaryContactUid);
		$secondaryContactUid = trim($secondaryContactUid);
		if (
			$primaryContactUid === ''
			|| $primaryContactUid === self::UNASSIGNED_CONTACT_UID
			|| $secondaryContactUid === ''
			|| $secondaryContactUid === self::UNASSIGNED_CONTACT_UID
		) {
			return '';
		}

		return $secondaryContactUid !== $primaryContactUid ? $secondaryContactUid : '';
	}

	private function normalizeMergedSecondaryContactUid(string $primaryContactUid, string $secondaryContactUid, string $sourceContactUid, string $targetContactUid): string {
		$secondaryContactUid = trim($secondaryContactUid);
		if ($secondaryContactUid === trim($sourceContactUid)) {
			$secondaryContactUid = trim($targetContactUid);
		}

		return $this->normalizeSecondaryContactUid($primaryContactUid, $secondaryContactUid);
	}

	private function normalizeStoragePath(string $path): string {
		$path = preg_replace('#/+#', '/', str_replace('\\', '/', trim($path))) ?? trim($path);
		$path = trim($path, '/');
		if ($path === '' || str_contains($path, '..')) {
			return '';
		}
		return $path;
	}

	private function toMutableDateTime(DateTimeInterface $date): DateTime {
		return new DateTime($date->format(DATE_ATOM));
	}

	private function truncate(string $value, int $maxLength): string {
		return mb_substr(trim($value), 0, $maxLength);
	}

	private function normalizeMailDirection(string $direction): string {
		$direction = strtolower(trim($direction));
		return in_array($direction, ['incoming', 'outgoing'], true) ? $direction : 'incoming';
	}

	private function normalizeDeliveryStatus(string $status): string {
		$status = strtolower(trim($status));
		return in_array($status, ['submitted', 'sent', 'failed', 'queued', 'sending', 'uncertain', 'partial', 'blocked', 'cancelled'], true) ? $status : '';
	}

	private function quoteEditableMailBody(string $prefix, string $html): string {
		return $html === '' ? '' : nl2br(htmlspecialchars($prefix, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '<blockquote>' . $html . '</blockquote>';
	}

	/** @return array{html:string,inlineIndexes:list<int>} */
	private function buildEditableMailBody(string $rawMail): array {
		$html = '';
		$images = [];
		$this->collectEditableMailParts($rawMail, $html, $images);
		$used = [];
		$totalBytes = 0;
		$renderer = new MailHtmlService();
		$html = $renderer->sanitize($html, static function (string $src) use ($images, &$used, &$totalBytes, $renderer): string {
			$content = str_starts_with(strtolower($src), 'cid:')
				? ($images[rawurldecode(substr($src, 4))] ?? '')
				: ($renderer->decodeImage($src)['content'] ?? '');
			if ($content === '') {
				return '';
			}
			$key = hash('sha256', $content);
			if (!isset($used[$key])) {
				$totalBytes += strlen($content);
				if ($totalBytes > MailHtmlService::MAX_IMAGE_BYTES || count($used) >= 20) {
					throw new \RuntimeException('Eingebettete Bilder überschreiten 25 MB oder 20 Dateien.');
				}
				$used[$key] = true;
			}
			return $renderer->imageDataUri($content);
		});
		$inlineIndexes = [];
		foreach ($this->extractMailAttachments($rawMail) as $index => $attachment) {
			if (isset($used[hash('sha256', $attachment['content'])])) {
				$inlineIndexes[] = $index;
			}
		}
		return ['html' => $html, 'inlineIndexes' => $inlineIndexes];
	}

	/** Images without filenames still belong to the HTML body when addressed by CID. */
	private function collectEditableMailParts(string $rawPart, string &$html, array &$images, int $depth = 0): void {
		if ($depth > 8) {
			return;
		}
		[$rawHeaders, $body] = array_pad(preg_split("/\n\n/", str_replace(["\r\n", "\r"], "\n", $rawPart), 2), 2, '');
		$headers = $this->parseMailPartHeaders($rawHeaders);
		$typeHeader = $this->mailHeaderValue($headers, 'content-type');
		$type = $this->mailMimeType($typeHeader);
		if (str_starts_with($type, 'multipart/')) {
			$boundary = $this->mailBoundary($typeHeader);
			if ($boundary !== '') {
				foreach ($this->splitMultipartBody($body, $boundary) as $part) {
					$this->collectEditableMailParts($part, $html, $images, $depth + 1);
				}
			}
		} elseif ($type === 'text/html' && $html === '' && !$this->isAttachmentMailPart(strtolower($typeHeader), strtolower($this->mailHeaderValue($headers, 'content-disposition')))) {
			$html = $this->decodeMailPart($rawHeaders, $body);
		} elseif (str_starts_with($type, 'image/')) {
			$cid = trim($this->mailHeaderValue($headers, 'content-id'), "<> \t");
			if ($cid !== '' && !isset($images[$cid])) {
				$images[$cid] = $this->decodeMailTransferContent($rawHeaders, $body);
			}
		}
	}

	private function buildReplyQuotedBody(MailReference $mailReference, string $rawMail): string {
		$author = trim((string)$mailReference->getMailFrom()) ?: 'Absender';
		$prefix = $author . ' schrieb:';
		if ($rawMail === '') {
			return "\n\n" . $prefix . "\n";
		}
		$body = trim($this->extractReadableMailBody($rawMail));
		if ($body === '') {
			return "\n\n" . $prefix . "\n";
		}
		$quotedLines = array_map(static fn(string $line): string => '> ' . $line, preg_split('/\R/u', $body) ?: []);

		return "\n\n" . $prefix . "\n" . implode("\n", $quotedLines);
	}

	private function buildForwardedBody(MailReference $mailReference, string $rawMail): string {
		$lines = [
			'',
			'',
			'---------- Weitergeleitete Nachricht ----------',
			'Von: ' . (trim((string)$mailReference->getMailFrom()) ?: 'Unbekannt'),
			'Datum: ' . ($mailReference->getMailDate()?->format('d.m.Y H:i') ?? 'Unbekannt'),
			'Betreff: ' . (trim((string)$mailReference->getSubject()) ?: 'Ohne Betreff'),
			'An: ' . (trim((string)$mailReference->getMailTo()) ?: 'Unbekannt'),
			'',
		];
		$body = $rawMail !== '' ? trim($this->extractReadableMailBody($rawMail)) : '';
		if ($body !== '') {
			$lines[] = $body;
		}

		return implode("\n", $lines);
	}

	private function buildMailPreviewPdf(MailReference $mailReference, string $rawMail): string {
		$body = $this->extractReadableMailBody($rawMail);
		if ($body === '') {
			$body = 'Kein lesbarer Mailtext gefunden. Die Originalmail ist als .eml archiviert.';
		}

		return $this->buildMailPrintPdf($mailReference, $body, $this->extractMailAttachmentNames($rawMail));
	}

	private function extractReadableMailBody(string $rawMail): string {
		$rawMail = str_replace(["\r\n", "\r"], "\n", $rawMail);
		return $this->normalizePreviewBody($this->extractReadableMailPart($rawMail));
	}

	private function extractReadableMailPart(string $rawPart, int $depth = 0): string {
		if ($depth > 8) {
			return '';
		}

		[$rawHeaders, $body] = array_pad(preg_split("/\n\n/", str_replace(["\r\n", "\r"], "\n", $rawPart), 2), 2, '');
		$headers = $this->parseMailPartHeaders($rawHeaders);
		$contentTypeHeader = $this->mailHeaderValue($headers, 'content-type') ?: 'text/plain';
		$contentType = strtolower($contentTypeHeader);
		$disposition = strtolower($this->mailHeaderValue($headers, 'content-disposition'));
		if ($this->isAttachmentMailPart($contentType, $disposition)) {
			return '';
		}

		if (str_contains($contentType, 'multipart/')) {
			$boundary = $this->mailBoundary($contentTypeHeader);
			if ($boundary === '') {
				return '';
			}

			$plain = '';
			$html = '';
			foreach ($this->splitMultipartBody($body, $boundary) as $part) {
				$text = $this->extractReadableMailPart($part, $depth + 1);
				if ($text === '') {
					continue;
				}
				$partHeaders = $this->mailPartHeaderBlock($part);
				if (stripos($partHeaders, 'text/html') !== false) {
					$html = $html !== '' ? $html : $text;
					continue;
				}
				if (stripos($partHeaders, 'text/plain') !== false) {
					$plain = $plain !== '' ? $plain : $text;
					continue;
				}
				if ($html === '') {
					$html = $text;
				}
			}

			if (str_contains($contentType, 'multipart/alternative')) {
				return $html !== '' ? $html : $plain;
			}

			return $plain !== '' ? $plain : $html;
		}

		if (!str_contains($contentType, 'text/plain') && !str_contains($contentType, 'text/html')) {
			return '';
		}

		$decoded = $this->decodeMailPart($rawHeaders, $body);
		if (str_contains($contentType, 'text/html')) {
			return $this->htmlMailBodyToText($decoded);
		}

		return $decoded;
	}

	private function htmlMailBodyToText(string $html): string {
		$html = preg_replace('/<!--\[if.*?<!\[endif\]-->/is', '', $html) ?? $html;
		$html = preg_replace('/<head\b[^>]*>.*?<\/head>/is', '', $html) ?? $html;
		$html = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $html) ?? $html;
		$html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? $html;
		$html = preg_replace('/<\s*br\s*\/?>/i', "\n", $html) ?? $html;
		$html = preg_replace('/<\/(p|div|li|tr|h[1-6])\s*>/i', "\n", $html) ?? $html;

		$text = html_entity_decode(trim(strip_tags($html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$text = preg_replace("/[ \t]+/", ' ', $text) ?? $text;
		$text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;
		return trim($text);
	}

	/**
	 * @return array<string,string>
	 */
	private function parseMailPartHeaders(string $rawHeaders): array {
		$headers = [];
		$current = '';
		foreach (preg_split("/\n/", str_replace(["\r\n", "\r"], "\n", $rawHeaders)) ?: [] as $line) {
			if ($line === '') {
				continue;
			}
			if (preg_match('/^\s+/', $line) === 1 && $current !== '') {
				$headers[$current] .= ' ' . trim($line);
				continue;
			}
			$position = strpos($line, ':');
			if ($position === false) {
				continue;
			}
			$current = strtolower(trim(substr($line, 0, $position)));
			$headers[$current] = trim(substr($line, $position + 1));
		}

		return $headers;
	}

	/**
	 * @param array<string,string> $headers
	 */
	private function mailHeaderValue(array $headers, string $name): string {
		return trim($headers[strtolower($name)] ?? '');
	}

	private function mailBoundary(string $contentType): string {
		if (preg_match('/boundary=(?:"([^"]+)"|([^;]+))/i', $contentType, $matches) !== 1) {
			return '';
		}

		return trim((string)(($matches[1] ?? '') !== '' ? $matches[1] : ($matches[2] ?? '')));
	}

	private function isAttachmentMailPart(string $contentType, string $disposition): bool {
		return str_contains($disposition, 'attachment')
			|| preg_match('/(?:^|;)\s*filename\*?\s*=/i', $disposition) === 1
			|| preg_match('/(?:^|;)\s*name\*?\s*=/i', $contentType) === 1;
	}

	/**
	 * @return list<string>
	 */
	private function extractMailAttachmentNames(string $rawMail): array {
		return array_values(array_unique($this->extractMailAttachmentNamesFromPart($rawMail)));
	}

	/**
	 * @return list<array{filename:string,mimeType:string,content:string}>
	 */
	private function extractMailAttachments(string $rawMail): array {
		return $this->extractMailAttachmentsFromPart($rawMail);
	}

	/**
	 * @return list<array{filename:string,mimeType:string,content:string}>
	 */
	private function extractMailAttachmentsFromPart(string $rawPart, int $depth = 0): array {
		if ($depth > 8) {
			return [];
		}

		[$rawHeaders, $body] = array_pad(preg_split("/\n\n/", str_replace(["\r\n", "\r"], "\n", $rawPart), 2), 2, '');
		$headers = $this->parseMailPartHeaders($rawHeaders);
		$contentTypeHeader = $this->mailHeaderValue($headers, 'content-type') ?: 'text/plain';
		$contentType = strtolower($contentTypeHeader);
		$disposition = strtolower($this->mailHeaderValue($headers, 'content-disposition'));
		if (str_contains($contentType, 'multipart/')) {
			$boundary = $this->mailBoundary($contentTypeHeader);
			$attachments = [];
			if ($boundary !== '') {
				foreach ($this->splitMultipartBody($body, $boundary) as $part) {
					array_push($attachments, ...$this->extractMailAttachmentsFromPart($part, $depth + 1));
				}
			}

			return $attachments;
		}

		$filename = $this->mailHeaderParameter($this->mailHeaderValue($headers, 'content-disposition'), 'filename')
			?: $this->mailHeaderParameter($contentTypeHeader, 'name');
		if ($filename === '' || !$this->isAttachmentMailPart($contentType, $disposition)) {
			return [];
		}

		return [[
			'filename' => $filename,
			'mimeType' => $this->mailMimeType($contentTypeHeader),
			'content' => $this->decodeMailTransferContent($rawHeaders, $body),
		]];
	}

	/**
	 * @return list<string>
	 */
	private function extractMailAttachmentNamesFromPart(string $rawPart, int $depth = 0): array {
		if ($depth > 8) {
			return [];
		}

		[$rawHeaders, $body] = array_pad(preg_split("/\n\n/", str_replace(["\r\n", "\r"], "\n", $rawPart), 2), 2, '');
		$headers = $this->parseMailPartHeaders($rawHeaders);
		$contentTypeHeader = $this->mailHeaderValue($headers, 'content-type') ?: 'text/plain';
		$contentType = strtolower($contentTypeHeader);
		$disposition = strtolower($this->mailHeaderValue($headers, 'content-disposition'));
		$names = [];
		$filename = $this->mailHeaderParameter($this->mailHeaderValue($headers, 'content-disposition'), 'filename')
			?: $this->mailHeaderParameter($contentTypeHeader, 'name');
		if ($filename !== '' && $this->isAttachmentMailPart($contentType, $disposition)) {
			$names[] = $filename;
		}

		if (str_contains($contentType, 'multipart/')) {
			$boundary = $this->mailBoundary($contentTypeHeader);
			if ($boundary !== '') {
				foreach ($this->splitMultipartBody($body, $boundary) as $part) {
					array_push($names, ...$this->extractMailAttachmentNamesFromPart($part, $depth + 1));
				}
			}
		}

		return array_values(array_filter($names, static fn(string $name): bool => trim($name) !== ''));
	}

	private function mailHeaderParameter(string $headerValue, string $name): string {
		$headerValue = trim($headerValue);
		if ($headerValue === '') {
			return '';
		}

		$parameters = [];
		foreach (explode(';', $headerValue) as $part) {
			$position = strpos($part, '=');
			if ($position === false) {
				continue;
			}
			$key = strtolower(trim(substr($part, 0, $position)));
			$value = trim(substr($part, $position + 1));
			$parameters[$key] = trim($value, "\"' ");
		}

		foreach ([$name . '*', $name] as $key) {
			$value = $parameters[strtolower($key)] ?? '';
			if ($value !== '') {
				return $this->decodeMimeParameterValue($value);
			}
		}

		return '';
	}

	private function decodeMimeParameterValue(string $value): string {
		$value = trim($value);
		if ($value === '') {
			return '';
		}
		if (preg_match("/^([^']*)'[^']*'(.*)$/", $value, $matches) === 1) {
			$charset = trim((string)$matches[1]);
			$decoded = rawurldecode((string)$matches[2]);
			return $this->convertTextToUtf8($decoded, $charset);
		}

		$decoded = @iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
		return trim(is_string($decoded) && $decoded !== '' ? $decoded : $this->convertTextToUtf8($value, ''));
	}

	/**
	 * @return list<string>
	 */
	private function splitMultipartBody(string $body, string $boundary): array {
		$parts = [];
		foreach (explode('--' . $boundary, $body) as $part) {
			$part = trim($part);
			if ($part === '' || $part === '--' || str_starts_with($part, '--')) {
				continue;
			}
			$parts[] = $part;
		}

		return $parts;
	}

	private function mailPartHeaderBlock(string $rawPart): string {
		[$headers] = array_pad(preg_split("/\n\n/", str_replace(["\r\n", "\r"], "\n", $rawPart), 2), 1, '');
		return (string)$headers;
	}

	private function decodeMailPart(string $headers, string $body): string {
		return $this->convertTextToUtf8($this->decodeMailTransferContent($headers, $body), $this->mailPartCharset($headers));
	}

	private function decodeMailTransferContent(string $headers, string $body): string {
		if (stripos($headers, 'base64') !== false) {
			$decoded = base64_decode(preg_replace('/\s+/', '', $body) ?? $body, true);
			return is_string($decoded) ? $decoded : $body;
		}
		if (stripos($headers, 'quoted-printable') !== false) {
			return quoted_printable_decode($body);
		}

		return $body;
	}

	private function mailMimeType(string $contentType): string {
		$mimeType = strtolower(trim(explode(';', $contentType, 2)[0] ?? ''));
		return $mimeType !== '' ? $mimeType : 'application/octet-stream';
	}

	private function mailPartCharset(string $headers): string {
		if (preg_match('/charset=(?:"([^"]+)"|([^;\s]+))/i', $headers, $matches) !== 1) {
			return '';
		}

		return trim((string)(($matches[1] ?? '') !== '' ? $matches[1] : ($matches[2] ?? '')));
	}

	private function convertTextToUtf8(string $text, string $charset): string {
		$charset = strtoupper(trim($charset, " \t\n\r\0\x0B\"'"));
		if ($charset !== '' && !in_array($charset, ['UTF-8', 'UTF8', 'US-ASCII', 'ASCII'], true)) {
			$converted = function_exists('mb_convert_encoding')
				? @mb_convert_encoding($text, 'UTF-8', $charset)
				: @iconv($charset, 'UTF-8//IGNORE', $text);
			if (is_string($converted) && $converted !== '') {
				return $converted;
			}
		}
		if (function_exists('mb_check_encoding') && mb_check_encoding($text, 'UTF-8')) {
			return $text;
		}

		$converted = function_exists('mb_convert_encoding')
			? @mb_convert_encoding($text, 'UTF-8', 'Windows-1252,ISO-8859-1,ISO-8859-15')
			: @iconv('Windows-1252', 'UTF-8//IGNORE', $text);
		return is_string($converted) && $converted !== '' ? $converted : $text;
	}

	private function normalizePreviewBody(string $body): string {
		$body = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $body);
		$body = preg_replace("/[ \t]+/", ' ', $body) ?? $body;
		$body = $this->stripTechnicalMailPreviewLines($body);
		$body = preg_replace("/\n{4,}/", "\n\n\n", $body) ?? $body;
		return trim(mb_substr($body, 0, 12000));
	}

	private function stripTechnicalMailPreviewLines(string $body): string {
		$lines = [];
		foreach (preg_split("/\n/", $body) ?: [] as $line) {
			$trimmed = trim($line);
			if ($trimmed === '') {
				$lines[] = '';
				continue;
			}
			if (preg_match('/^--[A-Za-z0-9_=+.-]{6,}(--)?$/', $trimmed) === 1) {
				continue;
			}
			if (preg_match('/^(Content-Type|Content-Transfer-Encoding|Content-Disposition|MIME-Version|X-Attachment-Id):/i', $trimmed) === 1) {
				continue;
			}
			if (preg_match('/^(name|filename)\*?=/i', $trimmed) === 1) {
				continue;
			}
			$lines[] = $line;
		}

		return implode("\n", $lines);
	}

	/**
	 * @param list<string> $attachmentNames
	 * @param list<string> $unavailableAttachmentNames
	 */
	private function buildMailPrintPdf(
		MailReference $mailReference,
		string $body,
		array $attachmentNames = [],
		array $unavailableAttachmentNames = [],
	): string {
		$pageWidth = 595.0;
		$pageHeight = 842.0;
		$marginX = 54.0;
		$marginTop = 56.0;
		$marginBottom = 52.0;
		$bodyMaxChars = 92;
		$subject = trim((string)$mailReference->getSubject()) ?: 'Ohne Betreff';
		$mailDate = $mailReference->getMailDate()?->format('d.m.Y H:i') ?? '';
		$sourceType = trim((string)$mailReference->getSourceType());
		$sourceLabel = $sourceType === 'imap' ? 'IMAP' : 'Dateispeicher';
		$pages = [];
		$content = '';
		$y = $pageHeight - $marginTop;

		$newPage = function () use (&$pages, &$content, &$y, $pageHeight, $marginTop): void {
			if ($content !== '') {
				$pages[] = $content;
			}
			$content = '';
			$y = $pageHeight - $marginTop;
		};
		$ensureSpace = function (float $height) use (&$y, $marginBottom, $newPage): void {
			if ($y - $height < $marginBottom) {
				$newPage();
			}
		};
		$drawText = function (string $text, float $x, float $baseline, string $font, float $size, float $gray = 0.0) use (&$content): void {
			$content .= sprintf("%.3F g\nBT /%s %.1F Tf %.3F %.3F Td <%s> Tj ET\n", $gray, $font, $size, $x, $baseline, $this->encodePdfWinAnsiHex($text));
		};
		$drawRule = function (float $baseline, float $gray = 0.82) use (&$content, $marginX, $pageWidth): void {
			$content .= sprintf("q %.3F G 0.7 w %.3F %.3F m %.3F %.3F l S Q\n", $gray, $marginX, $baseline, $pageWidth - $marginX, $baseline);
		};
		$addWrappedText = function (string $text, float $x, float $size, string $font, float $lineHeight, int $maxChars, float $gray = 0.0) use (&$y, $drawText, $ensureSpace): void {
			foreach (preg_split("/\n/", str_replace(["\r\n", "\r"], "\n", $text)) ?: [] as $paragraph) {
				$wrappedLines = $this->wrapPdfLine($paragraph, $maxChars);
				foreach ($wrappedLines as $line) {
					$ensureSpace($lineHeight);
					$drawText($line, $x, $y, $font, $size, $gray);
					$y -= $lineHeight;
				}
			}
		};
		$addMetaRow = function (string $label, string $value) use (&$y, $drawText, $ensureSpace, $marginX): void {
			$value = trim($value);
			if ($value === '') {
				return;
			}
			$wrapped = $this->wrapPdfLine($value, 78);
			foreach ($wrapped as $index => $line) {
				$ensureSpace(14.0);
				if ($index === 0) {
					$drawText($label, $marginX, $y, 'F2', 10.0, 0.28);
				}
				$drawText($line, $marginX + 58.0, $y, 'F1', 10.0, 0.12);
				$y -= 14.0;
			}
		};

		$addWrappedText('Team4All Mailarchiv', $marginX, 9.0, 'F2', 12.0, 90, 0.48);
		$y -= 8.0;
		$addWrappedText($subject, $marginX, 16.0, 'F2', 20.0, 64, 0.0);
		$y -= 5.0;
		$drawRule($y);
		$y -= 18.0;
		$addMetaRow('Von', trim((string)$mailReference->getMailFrom()));
		$addMetaRow('An', trim((string)$mailReference->getMailTo()));
		$addMetaRow('Datum', $mailDate);
		$addMetaRow('Quelle', $sourceLabel);
		if ($attachmentNames !== []) {
			$addMetaRow('Anhänge', implode(', ', $attachmentNames));
		}
		$y -= 5.0;
		$drawRule($y, 0.9);
		$y -= 21.0;
		$drawText('Nachricht', $marginX, $y, 'F2', 11.0, 0.25);
		$y -= 19.0;
		$addWrappedText($body, $marginX, 10.0, 'F1', 14.0, $bodyMaxChars, 0.0);
		if ($unavailableAttachmentNames !== []) {
			$y -= 12.0;
			$ensureSpace(38.0);
			$drawRule($y, 0.9);
			$y -= 21.0;
			$drawText('Nicht darstellbare Anhänge', $marginX, $y, 'F2', 11.0, 0.25);
			$y -= 19.0;
			foreach (array_values(array_unique(array_filter(array_map('trim', $unavailableAttachmentNames)))) as $attachmentName) {
				$addWrappedText(
					$attachmentName . ': Dieser Anhang kann in der PDF nicht dargestellt werden.',
					$marginX,
					10.0,
					'F1',
					14.0,
					$bodyMaxChars,
					0.0,
				);
			}
		}
		$newPage();

		$objects = [];
		$objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
		$kids = [];
		$pageObjectNumbers = [];
		$contentObjectNumbers = [];
		$nextObject = 3;
		foreach ($pages as $index => $_page) {
			$pageObjectNumbers[$index] = $nextObject++;
			$contentObjectNumbers[$index] = $nextObject++;
			$kids[] = $pageObjectNumbers[$index] . ' 0 R';
		}
		$objects[] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($pages) . ' >>';
		foreach ($pages as $index => $pageContent) {
			$objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $pageWidth . ' ' . $pageHeight . '] /Resources << /Font << /F1 << /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >> /F2 << /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >> >> >> /Contents ' . $contentObjectNumbers[$index] . ' 0 R >>';
			$objects[] = '<< /Length ' . strlen($pageContent) . " >>\nstream\n" . $pageContent . "\nendstream";
		}
		$infoNumber = count($objects) + 1;
		$objects[] = '<< /Title (' . $this->escapePdfText($subject) . ') /Creator (Team4All) >>';

		$pdf = "%PDF-1.4\n";
		$offsets = [0];
		foreach ($objects as $number => $object) {
			$offsets[$number + 1] = strlen($pdf);
			$pdf .= ($number + 1) . " 0 obj\n" . $object . "\nendobj\n";
		}
		$xref = strlen($pdf);
		$pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
		for ($i = 1; $i <= count($objects); $i++) {
			$pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
		}
		$pdf .= 'trailer << /Size ' . (count($objects) + 1) . ' /Root 1 0 R /Info ' . $infoNumber . " 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
		return $pdf;
	}

	/**
	 * @return list<string>
	 */
	private function wrapPdfLine(string $line, int $maxChars): array {
		$line = trim($line);
		if ($line === '') {
			return [''];
		}
		return explode("\n", wordwrap($line, $maxChars, "\n", true));
	}

	private function escapePdfText(string $text): string {
		$encoded = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
		$text = is_string($encoded) ? $encoded : preg_replace('/[^\x20-\x7E]/', '?', $text);
		return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string)$text);
	}

	private function encodePdfWinAnsiHex(string $text): string {
		$encoded = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
		if (!is_string($encoded)) {
			$encoded = preg_replace('/[^\x20-\x7E]/', '?', $text) ?? $text;
		}

		return strtoupper(bin2hex($encoded));
	}

	/**
	 * @param list<MailReference> $mailReferences
	 * @return list<MailReference>
	 */
	private function filterVisibleMailReferences(array $mailReferences): array {
		return array_values(array_filter($mailReferences, fn(MailReference $mailReference): bool => $this->canCurrentUserSeeMail($mailReference)));
	}

	private function canCurrentUserSeeMail(MailReference $mailReference): bool {
		if (!$mailReference->getPrivateFlag() || $this->isCurrentUserAdmin()) {
			return true;
		}
		$currentUserUid = $this->getCurrentUserUid();
		$ownerUid = trim((string)$mailReference->getPrivateOwnerUid());
		return $currentUserUid !== '' && $ownerUid !== '' && strcasecmp($currentUserUid, $ownerUid) === 0;
	}

	private function isPrivateMail(MailReference $mailReference): bool {
		return (bool)$mailReference->getPrivateFlag();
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
	 * @return array<string,mixed>
	 */
	private function toPayload(MailReference $mailReference, bool $includePreview = true): array {
		$subject = trim((string)$mailReference->getSubject());
		$dispatch = $mailReference->getDispatchId() ? $this->mailReferenceMapper->findDispatch((int)$mailReference->getDispatchId()) : null;
		$deleteReason = $dispatch ? MailDispatchPolicy::deletionBlockReason($dispatch) : '';
		$canDelete = $dispatch && $deleteReason === '' && $dispatch['owner_uid'] === $this->getCurrentUserUid()
			&& $this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_DELETE);
		return [
			'favoriteKey' => FavoriteService::mailKey((string)$mailReference->getMessageId(), $mailReference->getStoragePath()),
			'contactUid' => $mailReference->getContactUid(),
			'secondaryContactUid' => trim((string)$mailReference->getSecondaryContactUid()),
			'fileName' => $mailReference->getFileName(),
			'storagePath' => $mailReference->getStoragePath(),
			'dispatchId' => $mailReference->getDispatchId(),
			'dispatchState' => $dispatch['state'] ?? null,
			'scheduledAt' => $dispatch['due_at'] ?? null,
			'canDeleteDispatch' => (bool)$canDelete,
			'deleteBlockReason' => $deleteReason,
			'subject' => $subject !== '' ? $subject : $mailReference->getFileName(),
			'note' => trim((string)$mailReference->getNote()),
			'from' => trim((string)$mailReference->getMailFrom()),
			'to' => trim((string)$mailReference->getMailTo()),
			'mailDate' => $mailReference->getMailDate()?->format(DATE_ATOM),
			'direction' => $mailReference->getDirection(),
			'messageId' => trim((string)$mailReference->getMessageId()),
			'inReplyTo' => trim((string)$mailReference->getInReplyTo()),
			'referencesHeader' => trim((string)$mailReference->getReferencesHeader()),
			'replyToStoragePath' => trim((string)$mailReference->getReplyToStoragePath()),
			'smtpAccountId' => (int)($mailReference->getSmtpAccountId() ?? 0),
			'deliveryStatus' => $dispatch ? MailDispatchPolicy::deliveryStatus($dispatch, $mailReference->getStoragePath()) : trim((string)$mailReference->getDeliveryStatus()),
			'deliveryError' => trim((string)$mailReference->getDeliveryError()),
			'deliveryAttemptedAt' => $mailReference->getDeliveryAttemptedAt()?->format(DATE_ATOM),
			'sourceType' => $mailReference->getSourceType(),
			'preview' => $includePreview ? $this->buildMailPreviewText($mailReference) : '',
			'openUrl' => $this->buildDeferredMailOpenUrl($mailReference),
			'originalUrl' => $this->buildDeferredOriginalMailOpenUrl($mailReference),
			'private' => (bool)$mailReference->getPrivateFlag(),
		];
	}

	private function buildDeferredMailOpenUrl(MailReference $mailReference): string {
		$storagePath = $this->normalizeStoragePath($mailReference->getStoragePath());
		if ($storagePath === '') {
			return '';
		}

		return $this->urlGenerator->getAbsoluteURL('/apps/team4all/mail/open?storagePath=' . rawurlencode($storagePath));
	}

	private function buildDeferredOriginalMailOpenUrl(MailReference $mailReference): string {
		$storagePath = $this->normalizeStoragePath($mailReference->getStoragePath());
		if ($storagePath === '') {
			return '';
		}

		return $this->urlGenerator->getAbsoluteURL('/apps/team4all/mail/original?storagePath=' . rawurlencode($storagePath));
	}

	private function buildMailPreviewText(MailReference $mailReference): string {
		$emailsFolder = $this->teamFolderProvisioningService->getEmailsFolderForUserContext();
		if (!$emailsFolder instanceof Folder) {
			return '';
		}
		$file = $this->findMailFile($emailsFolder, $mailReference);
		if (!$file instanceof File) {
			return '';
		}
		try {
			return mb_substr($this->extractReadableMailBody((string)$file->getContent()), 0, 4000);
		} catch (Throwable) {
			return '';
		}
	}

	private function limitPreviewLines(string $body, int $lineLimit): string {
		$lineLimit = max(1, min(60, $lineLimit));
		$lines = [];
		foreach (preg_split("/\n/", trim($body)) ?: [] as $line) {
			$line = trim($line);
			if ($line === '' && (end($lines) === '' || $lines === [])) {
				continue;
			}
			$lines[] = $line;
			if (count($lines) >= $lineLimit) {
				break;
			}
		}

		return trim(mb_substr(implode("\n", $lines), 0, 4000));
	}
}

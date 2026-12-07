<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use DateInterval;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use OCA\Team4All\Db\CollectionItem;
use OCA\Team4All\Db\CollectionItemMapper;
use OCA\Team4All\Db\CollectionState;
use OCA\Team4All\Db\CollectionStateMapper;
use OCA\Team4All\Db\DocumentReference;
use OCA\Team4All\Db\DocumentReferenceMapper;
use OCA\Team4All\Db\MailReference;
use OCA\Team4All\Db\MailReferenceMapper;
use OCP\IUserSession;
use Sabre\VObject\Component\VCard;
use Sabre\VObject\Reader;
use Throwable;

class CollectionBasketService {
	public const TYPE_DOCUMENT = 'document';
	public const TYPE_MAIL = 'mail';
	public const TYPE_CONTACT = 'contact';
	private const FIRST_REMINDER_DAYS = 14;
	private const REPEAT_REMINDER_DAYS = 7;

	public function __construct(
		private CollectionItemMapper $itemMapper,
		private CollectionStateMapper $stateMapper,
		private DocumentReferenceMapper $documentReferenceMapper,
		private MailReferenceMapper $mailReferenceMapper,
		private ContactGroupProvisioningService $contactService,
		private AppAccessService $appAccessService,
		private IUserSession $userSession,
	) {
	}

	/** @return array{items:list<array<string,mixed>>,count:int,reminderDue:bool,oldestAt:?string} */
	public function getBasket(): array {
		$ownerUid = $this->requireOwnerUid();
		$items = $this->itemMapper->findByOwner($ownerUid);
		$oldestAt = $items !== [] ? $items[0]->getCreatedAt() : null;
		return [
			'items' => array_map(fn(CollectionItem $item): array => $this->toPayload($item), $items),
			'count' => count($items),
			'reminderDue' => $items !== [] && $this->isReminderDue($ownerUid, $oldestAt),
			'oldestAt' => $oldestAt?->format(DATE_ATOM),
		];
	}

	/** @return array{added:bool,item:array<string,mixed>,message:string} */
	public function addDocument(string $storagePath): array {
		$ownerUid = $this->requireOwnerUid();
		$storagePath = $this->normalizePath($storagePath);
		$reference = $storagePath !== '' ? $this->documentReferenceMapper->findOneByStoragePath($storagePath) : null;
		if (!$reference instanceof DocumentReference || trim($reference->getContactUid()) === DocumentReferenceSyncService::UNASSIGNED_CONTACT_UID || !$this->canSeePrivate($reference->getPrivateFlag(), (string)$reference->getPrivateOwnerUid(), $ownerUid)) {
			throw new \RuntimeException('Das Dokument ist nicht vorhanden, nicht zugeordnet oder nicht zugänglich.');
		}

		return $this->insertOrReturnExisting(
			$ownerUid,
			self::TYPE_DOCUMENT,
			hash('sha256', self::TYPE_DOCUMENT . "\0" . $storagePath),
			$storagePath,
			$reference->getContactUid(),
			(string)$reference->getSecondaryContactUid(),
			trim((string)$reference->getSubject()) ?: $reference->getFileName(),
			$this->mimeTypeFromFileName($reference->getFileName()),
			null,
		);
	}

	/** @return array{added:bool,item:array<string,mixed>,message:string} */
	public function addMail(string $storagePath): array {
		$ownerUid = $this->requireOwnerUid();
		$storagePath = $this->normalizePath($storagePath);
		$reference = $storagePath !== '' ? $this->mailReferenceMapper->findOneByStoragePath($storagePath) : null;
		if (!$reference instanceof MailReference || trim($reference->getContactUid()) === MailReferenceService::UNASSIGNED_CONTACT_UID || !$this->canSeePrivate($reference->getPrivateFlag(), (string)$reference->getPrivateOwnerUid(), $ownerUid)) {
			throw new \RuntimeException('Nur archivierte und einem Kontakt zugeordnete Team4All-Mails können gesammelt werden.');
		}

		return $this->insertOrReturnExisting(
			$ownerUid,
			self::TYPE_MAIL,
			hash('sha256', self::TYPE_MAIL . "\0" . $storagePath),
			$storagePath,
			$reference->getContactUid(),
			(string)$reference->getSecondaryContactUid(),
			trim((string)$reference->getSubject()) ?: 'Mail ohne Betreff',
			'message/rfc822',
			null,
		);
	}

	/** @return array{added:bool,item:array<string,mixed>,message:string} */
	public function addContact(string $uid, string $uri, int $addressBookId): array {
		$ownerUid = $this->requireOwnerUid();
		$uid = trim($uid);
		$uri = trim($uri);
		$vCard = $this->contactService->buildContactVCardDownload($uid, $uri, $addressBookId);
		if ($vCard === null) {
			throw new \RuntimeException('Der Kontakt wurde nicht gefunden oder ist nicht zugänglich.');
		}
		$sourceKey = hash('sha256', $uid . "\0" . $uri . "\0" . $addressBookId);
		return $this->insertOrReturnExisting(
			$ownerUid,
			self::TYPE_CONTACT,
			$sourceKey,
			null,
			$uid,
			null,
			(string)$vCard['filename'],
			'text/vcard',
			$this->buildRestrictedContactVCard((string)$vCard['content']),
		);
	}

	public function removeItem(int $id): bool {
		$ownerUid = $this->requireOwnerUid();
		$item = $this->itemMapper->findOneByIdAndOwner($id, $ownerUid);
		if (!$item instanceof CollectionItem) {
			return false;
		}
		$this->itemMapper->delete($item);
		if ($this->itemMapper->findByOwner($ownerUid) === []) {
			$this->resetReminderState($ownerUid);
		}
		return true;
	}

	public function clearBasket(): int {
		$ownerUid = $this->requireOwnerUid();
		$count = $this->itemMapper->deleteByOwner($ownerUid);
		$this->resetReminderState($ownerUid);
		return $count;
	}

	public function snoozeReminder(): void {
		$ownerUid = $this->requireOwnerUid();
		$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
		$state = $this->stateMapper->findOneByOwner($ownerUid) ?? new CollectionState();
		$state->setOwnerUid($ownerUid);
		$state->setLastPromptedAt(DateTime::createFromImmutable($now));
		$state->setRemindAfter(DateTime::createFromImmutable($now->add(new DateInterval('P' . self::REPEAT_REMINDER_DAYS . 'D'))));
		$state->getId() === null ? $this->stateMapper->insert($state) : $this->stateMapper->update($state);
	}

	/** @return array{added:bool,item:array<string,mixed>,message:string} */
	private function insertOrReturnExisting(string $ownerUid, string $type, string $sourceKey, ?string $storagePath, ?string $contactUid, ?string $secondaryContactUid, string $displayName, ?string $mimeType, ?string $snapshotContent): array {
		$existing = $this->itemMapper->findOneByOwnerAndSource($ownerUid, $type, $sourceKey);
		if ($existing instanceof CollectionItem) {
			return ['added' => false, 'item' => $this->toPayload($existing), 'message' => 'Der Eintrag befindet sich bereits im Sammelkorb.'];
		}
		$now = new DateTime('now', new DateTimeZone('UTC'));
		$item = new CollectionItem();
		$item->setOwnerUid($ownerUid);
		$item->setItemType($type);
		$item->setSourceKey($sourceKey);
		$item->setSourceStoragePath($storagePath);
		$item->setSourceContactUid($contactUid);
		$item->setSourceSecondaryContactUid($secondaryContactUid !== '' ? $secondaryContactUid : null);
		$item->setDisplayName($displayName);
		$item->setMimeType($mimeType);
		$item->setSnapshotContent($snapshotContent);
		$item->setCreatedAt($now);
		$item->setUpdatedAt(clone $now);
		$item = $this->itemMapper->insert($item);
		return ['added' => true, 'item' => $this->toPayload($item), 'message' => ''];
	}

	private function isReminderDue(string $ownerUid, ?DateTime $oldestAt): bool {
		if (!$oldestAt instanceof DateTime) {
			return false;
		}
		$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
		$state = $this->stateMapper->findOneByOwner($ownerUid);
		if ($state?->getRemindAfter() instanceof DateTime) {
			return $state->getRemindAfter() <= $now;
		}
		return DateTimeImmutable::createFromMutable($oldestAt)->add(new DateInterval('P' . self::FIRST_REMINDER_DAYS . 'D')) <= $now;
	}

	private function resetReminderState(string $ownerUid): void {
		$state = $this->stateMapper->findOneByOwner($ownerUid);
		if ($state instanceof CollectionState) {
			$this->stateMapper->delete($state);
		}
	}

	private function canSeePrivate(int $privateFlag, string $privateOwnerUid, string $ownerUid): bool {
		$user = $this->userSession->getUser();
		return $privateFlag !== 1 || $privateOwnerUid === $ownerUid || ($user !== null && $this->appAccessService->isUserAdmin($user));
	}

	private function requireOwnerUid(): string {
		$uid = trim((string)$this->userSession->getUser()?->getUID());
		if ($uid === '') {
			throw new \RuntimeException('Es ist kein Nextcloud-Benutzer angemeldet.');
		}
		return $uid;
	}

	private function normalizePath(string $path): string {
		return trim(str_replace('\\', '/', $path), '/');
	}

	private function mimeTypeFromFileName(string $fileName): string {
		return match (strtolower(pathinfo($fileName, PATHINFO_EXTENSION))) {
			'pdf' => 'application/pdf',
			'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
			'odt' => 'application/vnd.oasis.opendocument.text',
			'jpg', 'jpeg' => 'image/jpeg',
			'png' => 'image/png',
			default => 'application/octet-stream',
		};
	}

	private function buildRestrictedContactVCard(string $content): string {
		try {
			$source = Reader::read($content);
		} catch (Throwable) {
			throw new \RuntimeException('Die VCF-Daten des Kontakts konnten nicht gelesen werden.');
		}
		if (!$source instanceof VCard) {
			throw new \RuntimeException('Die VCF-Daten des Kontakts sind ungültig.');
		}

		$target = new VCard();
		unset($target->UID, $target->PRODID);
		$this->copyFirstVCardProperty($source, $target, 'FN');
		$this->copyFirstVCardProperty($source, $target, 'N');
		$this->copyFirstVCardProperty($source, $target, 'ADR');
		$this->copyFirstVCardProperty($source, $target, 'EMAIL');

		$telephoneTypes = [];
		foreach ($source->select('TEL') as $telephoneProperty) {
			$value = trim((string)$telephoneProperty->getValue());
			$type = $this->classifyTelephoneProperty($telephoneProperty);
			if ($value === '' || $type === '' || isset($telephoneTypes[$type])) {
				continue;
			}
			$target->add(clone $telephoneProperty);
			$telephoneTypes[$type] = true;
			if (count($telephoneTypes) === 3) {
				break;
			}
		}

		return trim($target->serialize()) . "\r\n";
	}

	private function copyFirstVCardProperty(VCard $source, VCard $target, string $propertyName): void {
		$properties = $source->select($propertyName);
		$property = $properties[0] ?? null;
		if ($property === null) {
			return;
		}
		$target->add(clone $property);
	}

	private function classifyTelephoneProperty(mixed $property): string {
		$typeParts = [];
		if (isset($property['TYPE'])) {
			$typeParts = array_map(
				static fn(string $type): string => strtolower(trim($type)),
				explode(',', (string)$property['TYPE']->getValue()),
			);
		}
		if (in_array('fax', $typeParts, true)) {
			return 'fax';
		}
		if (in_array('cell', $typeParts, true) || in_array('mobile', $typeParts, true)) {
			return 'mobile';
		}
		if (array_intersect($typeParts, ['pager', 'text', 'video', 'car']) !== []) {
			return '';
		}
		return 'landline';
	}

	/** @return array<string,mixed> */
	private function toPayload(CollectionItem $item): array {
		return [
			'id' => (int)$item->getId(),
			'type' => $item->getItemType(),
			'displayName' => $item->getDisplayName(),
			'mimeType' => (string)$item->getMimeType(),
			'storagePath' => (string)$item->getSourceStoragePath(),
			'contactUid' => (string)$item->getSourceContactUid(),
			'secondaryContactUid' => (string)$item->getSourceSecondaryContactUid(),
			'createdAt' => $item->getCreatedAt()?->format(DATE_ATOM),
			'outputType' => $item->getItemType() === self::TYPE_CONTACT ? 'VCF' : 'PDF',
		];
	}
}

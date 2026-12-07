<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use DateInterval;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use OCA\Team4All\Db\ContactMeta;
use OCA\Team4All\Db\ContactMetaMapper;
use OCA\Team4All\Db\ContactTrashEntry;
use OCA\Team4All\Db\ContactTrashEntryMapper;
use OCA\Team4All\Db\DocumentReference;
use OCA\Team4All\Db\DocumentReferenceMapper;
use OCP\IServerContainer;
use OCP\IUser;
use OCP\IUserSession;
use Psr\Container\ContainerExceptionInterface;
use Psr\Log\LoggerInterface;
use Sabre\VObject\Component\VCard;
use Sabre\VObject\Reader;
use Throwable;

class ContactTrashService {
	private const CARD_DAV_BACKEND_CLASS = 'OCA\\DAV\\CardDAV\\CardDavBackend';
	private const RETENTION_DAYS = 30;

	public function __construct(
		private ContactTrashEntryMapper $contactTrashEntryMapper,
		private ContactMetaMapper $contactMetaMapper,
		private DocumentReferenceMapper $documentReferenceMapper,
		private ContactMetaService $contactMetaService,
		private GroupProvisioningService $groupProvisioningService,
		private AddressBookAccessService $addressBookAccessService,
		private IUserSession $userSession,
		private IServerContainer $serverContainer,
		private LoggerInterface $logger,
	) {
	}

	public function getRetentionDays(): int {
		return self::RETENTION_DAYS;
	}

	public function cleanupExpiredEntries(): int {
		return $this->contactTrashEntryMapper->deleteExpired(new DateTime('now', new DateTimeZone('UTC')));
	}

	public function captureContactSnapshot(
		string $contactUid = '',
		string $contactUri = '',
		int $addressBookId = 0,
		string $action = 'update',
		array $context = [],
		?string $knownCardData = null,
	): ?int {
		$contactUid = trim($contactUid);
		$contactUri = trim($contactUri);
		$action = trim($action);
		if (($contactUid === '' && $contactUri === '') || $action === '') {
			return null;
		}

		$resolvedUri = $contactUri;
		$resolvedAddressBookId = $addressBookId;
		$cardData = $knownCardData;
		if ($cardData === null) {
			$cardDavBackend = $this->resolveCardDavBackend();
			if ($cardDavBackend === null) {
				return null;
			}

			$match = $this->findReadableCard($cardDavBackend, $contactUid, $contactUri, $addressBookId);
			if ($match === null || !isset($match['card']['carddata']) || !is_string($match['card']['carddata'])) {
				return null;
			}

			$cardData = $match['card']['carddata'];
			$resolvedUri = trim((string)($match['card']['uri'] ?? $contactUri));
			$resolvedAddressBookId = (int)($match['addressBook']['id'] ?? $addressBookId);
		}

		$capturedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
		$restoreUntil = $capturedAt->add(new DateInterval('P' . self::RETENTION_DAYS . 'D'));
		$vCard = $this->parseVCard($cardData);
		if (!$vCard instanceof VCard || $resolvedUri === '' || $resolvedAddressBookId <= 0) {
			return null;
		}
		$resolvedUid = isset($vCard->UID) ? trim((string)$vCard->UID->getValue()) : $contactUid;

		$snapshot = [
			'action' => $action,
			'capturedAt' => $capturedAt->format(DATE_ATOM),
			'context' => $this->normalizeContext($context),
			'contact' => [
				'uid' => $resolvedUid,
				'uri' => $resolvedUri,
				'addressBookId' => $resolvedAddressBookId,
				'vCard' => trim($cardData),
			],
			'meta' => $this->serializeMetaRows(
				$resolvedUid !== '' ? $this->contactMetaMapper->findByContactUid($resolvedUid) : []
			),
			'documents' => $this->serializeDocumentRows(
				$resolvedUid !== '' ? $this->documentReferenceMapper->findByContactUid($resolvedUid) : []
			),
		];

		try {
			$this->cleanupExpiredEntries();
			$entry = new ContactTrashEntry();
			$entry->setContactUid($resolvedUid);
			$entry->setContactUri($resolvedUri);
			$entry->setAddressBookId(max(0, $resolvedAddressBookId));
			$entry->setAction($action);
			$entry->setCreatedBy($this->resolveCurrentUserUid());
			$entry->setSnapshotJson(json_encode($snapshot, JSON_THROW_ON_ERROR));
			$entry->setCreatedAt(new DateTime($capturedAt->format(DATE_ATOM)));
			$entry->setRestoreUntilAt(new DateTime($restoreUntil->format(DATE_ATOM)));
			$this->contactTrashEntryMapper->insert($entry);

			return $entry->getId();
		} catch (Throwable $exception) {
			$this->logger->warning('Team4All contact trash snapshot could not be saved.', [
				'exception' => $exception,
				'contactUid' => $resolvedUid,
				'contactUri' => $resolvedUri,
				'action' => $action,
			]);
		}

		return null;
	}

	/**
	 * @param list<array<string,mixed>> $contacts
	 */
	public function captureGroupDeleteSnapshot(array $contacts, string $groupLabel = '', array $context = []): ?int {
		$cardDavBackend = $this->resolveCardDavBackend();
		if ($cardDavBackend === null) {
			return null;
		}

		$groupLabel = trim($groupLabel);
		$normalizedContacts = [];
		$seen = [];
		foreach ($contacts as $contact) {
			if (!is_array($contact)) {
				continue;
			}

			$uid = trim((string)($contact['uid'] ?? ''));
			$uri = trim((string)($contact['uri'] ?? ''));
			$addressBookId = (int)($contact['addressBookId'] ?? 0);
			if ($uid === '' && $uri === '') {
				continue;
			}

			$key = $addressBookId . '|' . $uid . '|' . $uri;
			if (isset($seen[$key])) {
				continue;
			}
			$seen[$key] = true;
			$normalizedContacts[] = [
				'uid' => $uid,
				'uri' => $uri,
				'addressBookId' => $addressBookId,
			];
		}

		if ($normalizedContacts === []) {
			return null;
		}

		$groupContacts = [];
		foreach ($normalizedContacts as $contact) {
			$uid = (string)$contact['uid'];
			$uri = (string)$contact['uri'];
			$addressBookId = (int)$contact['addressBookId'];

			$match = $this->findReadableCard($cardDavBackend, $uid, $uri, $addressBookId);
			if ($match === null && $addressBookId > 0) {
				$match = $this->findReadableCard($cardDavBackend, $uid, $uri, 0);
			}
			if ($match === null || !isset($match['card']['carddata']) || !is_string($match['card']['carddata'])) {
				return null;
			}

			$vCard = $match['vCard'];
			$resolvedUid = isset($vCard->UID) ? trim((string)$vCard->UID->getValue()) : $uid;
			$resolvedUri = trim((string)($match['card']['uri'] ?? $uri));
			$resolvedAddressBookId = (int)($match['addressBook']['id'] ?? $addressBookId);
			if ($resolvedUid === '' && $resolvedUri === '') {
				continue;
			}

			$groupContacts[] = [
				'uid' => $resolvedUid,
				'uri' => $resolvedUri,
				'addressBookId' => $resolvedAddressBookId,
				'vCard' => trim((string)$match['card']['carddata']),
				'meta' => $this->serializeMetaRows(
					$resolvedUid !== '' ? $this->contactMetaMapper->findByContactUid($resolvedUid) : []
				),
				'documents' => $this->serializeDocumentRows(
					$resolvedUid !== '' ? $this->documentReferenceMapper->findByContactUid($resolvedUid) : []
				),
			];
		}

		if ($groupContacts === []) {
			return null;
		}

		$capturedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
		$restoreUntil = $capturedAt->add(new DateInterval('P' . self::RETENTION_DAYS . 'D'));
		$leaderUidFromContext = trim((string)($context['leaderUid'] ?? ''));
		$leaderContact = $leaderUidFromContext !== ''
			? $this->findGroupContactByUid($groupContacts, $leaderUidFromContext)
			: null;
		if (!is_array($leaderContact)) {
			$leaderContact = $groupContacts[0];
		}

		$snapshot = [
			'action' => 'group_delete',
			'capturedAt' => $capturedAt->format(DATE_ATOM),
			'context' => $this->normalizeContext($context),
			'group' => [
				'label' => $groupLabel,
				'leaderUid' => trim((string)($leaderContact['uid'] ?? '')),
				'contacts' => $groupContacts,
			],
		];

		try {
			$this->cleanupExpiredEntries();
			$entry = new ContactTrashEntry();
			$entry->setContactUid(trim((string)($leaderContact['uid'] ?? '')));
			$entry->setContactUri(trim((string)($leaderContact['uri'] ?? '')));
			$entry->setAddressBookId((int)($leaderContact['addressBookId'] ?? 0));
			$entry->setAction('group_delete');
			$entry->setCreatedBy($this->resolveCurrentUserUid());
			$entry->setSnapshotJson(json_encode($snapshot, JSON_THROW_ON_ERROR));
			$entry->setCreatedAt(new DateTime($capturedAt->format(DATE_ATOM)));
			$entry->setRestoreUntilAt(new DateTime($restoreUntil->format(DATE_ATOM)));
			$this->contactTrashEntryMapper->insert($entry);

			return $entry->getId();
		} catch (Throwable $exception) {
			$this->logger->warning('Team4All group trash snapshot could not be saved.', [
				'exception' => $exception,
				'groupLabel' => $groupLabel,
			]);
		}

		return null;
	}

	/**
	 * @return list<array{
	 *     id:int,
	 *     action:string,
	 *     contactUid:string,
	 *     contactUri:string,
	 *     addressBookId:int,
	 *     displayName:string,
	 *     createdAt:?string,
	 *     restoreUntilAt:?string
	 * }>
	 */
	public function getActiveEntries(int $limit = 50): array {
		$this->cleanupExpiredEntries();

		return array_map(
			fn(ContactTrashEntry $entry): array => $this->toListPayload($entry),
			$this->contactTrashEntryMapper->findActive($limit)
		);
	}

	/**
	 * @return list<array{
	 *     id:int,
	 *     action:string,
	 *     contactUid:string,
	 *     contactUri:string,
	 *     addressBookId:int,
	 *     displayName:string,
	 *     createdAt:?string,
	 *     restoreUntilAt:?string
	 * }>
	 */
	public function getActiveEntriesForCurrentUser(int $limit = 50): array {
		$this->cleanupExpiredEntries();

		if ($this->groupProvisioningService->isCurrentUserAdmin()) {
			return $this->getActiveEntries($limit);
		}

		$currentUserUid = $this->resolveCurrentUserUid();
		if ($currentUserUid === '') {
			return [];
		}

		$candidateEntries = $this->contactTrashEntryMapper->findActiveByCreatedBy($currentUserUid, max(200, $limit * 4));
		$matchingEntries = array_values(array_filter(
			$candidateEntries,
			static fn(ContactTrashEntry $entry): bool => strcasecmp(trim((string)$entry->getCreatedBy()), $currentUserUid) === 0
		));

		if ($matchingEntries === []) {
			return [];
		}

		return array_map(
			fn(ContactTrashEntry $entry): array => $this->toListPayload($entry),
			array_slice($matchingEntries, 0, $limit)
		);
	}

	/**
	 * @return array{restored:bool,message:string,contactUid:string,entryId:int}
	 */
	public function restoreEntry(int $entryId): array {
		$this->cleanupExpiredEntries();

		$entry = $this->contactTrashEntryMapper->findOneById($entryId);
		if (!$entry instanceof ContactTrashEntry) {
			return [
				'restored' => false,
				'message' => 'Papierkorb-Eintrag nicht gefunden.',
				'contactUid' => '',
				'entryId' => $entryId,
			];
		}

		$restoreUntilAt = $entry->getRestoreUntilAt();
		if (
			$entry->getRestoredAt() instanceof DateTimeInterface
			|| !$restoreUntilAt instanceof DateTimeInterface
			|| $restoreUntilAt < new DateTimeImmutable('now', new DateTimeZone('UTC'))
		) {
			return [
				'restored' => false,
				'message' => 'Papierkorb-Eintrag ist nicht mehr wiederherstellbar.',
				'contactUid' => '',
				'entryId' => $entryId,
			];
		}

		try {
			$snapshot = json_decode($entry->getSnapshotJson(), true, 512, JSON_THROW_ON_ERROR);
		} catch (Throwable $exception) {
			$this->logger->warning('Team4All contact trash snapshot is invalid JSON.', [
				'exception' => $exception,
				'entryId' => $entryId,
			]);
			return [
				'restored' => false,
				'message' => 'Papierkorb-Eintrag ist beschädigt.',
				'contactUid' => '',
				'entryId' => $entryId,
			];
		}

		$groupSnapshot = is_array($snapshot['group'] ?? null) ? $snapshot['group'] : null;
		if (is_array($groupSnapshot)) {
			$restoredGroup = $this->restoreGroupSnapshot($groupSnapshot);
			if (!$restoredGroup['restored']) {
				return [
					'restored' => false,
					'message' => 'Gruppe konnte nicht wiederhergestellt werden.',
					'contactUid' => '',
					'entryId' => $entryId,
				];
			}

			$entry->setRestoredAt(new DateTime('now', new DateTimeZone('UTC')));
			$entry->setRestoredBy($this->resolveCurrentUserUid() ?: null);
			$this->contactTrashEntryMapper->update($entry);

			return [
				'restored' => true,
				'message' => 'Teamleader-Gruppe wurde aus dem Papierkorb wiederhergestellt.',
				'contactUid' => (string)($restoredGroup['leaderUid'] ?? ''),
				'entryId' => $entryId,
			];
		}

		$contactSnapshot = is_array($snapshot['contact'] ?? null) ? $snapshot['contact'] : [];
		$vCardRaw = trim((string)($contactSnapshot['vCard'] ?? ''));
		if ($vCardRaw === '') {
			return [
				'restored' => false,
				'message' => 'Im Papierkorb-Eintrag fehlt die Kontaktkarte.',
				'contactUid' => '',
				'entryId' => $entryId,
			];
		}

		$restoredContact = $this->restoreVCard(
			$vCardRaw,
			trim((string)($contactSnapshot['uri'] ?? '')),
			(int)($contactSnapshot['addressBookId'] ?? 0),
		);
		if ($restoredContact === null) {
			return [
				'restored' => false,
				'message' => 'Kontakt konnte nicht wiederhergestellt werden.',
				'contactUid' => '',
				'entryId' => $entryId,
			];
		}

		$restoredUid = trim((string)($restoredContact['uid'] ?? ''));
		$this->restoreMetaSnapshot($restoredUid, is_array($snapshot['meta'] ?? null) ? $snapshot['meta'] : []);
		$this->restoreDocumentSnapshot($restoredUid, is_array($snapshot['documents'] ?? null) ? $snapshot['documents'] : []);

		$entry->setRestoredAt(new DateTime('now', new DateTimeZone('UTC')));
		$entry->setRestoredBy($this->resolveCurrentUserUid() ?: null);
		$this->contactTrashEntryMapper->update($entry);

		return [
			'restored' => true,
			'message' => 'Kontakt wurde aus dem Papierkorb wiederhergestellt.',
			'contactUid' => $restoredUid,
			'entryId' => $entryId,
		];
	}

	/**
	 * @return array{restored:bool,message:string,contactUid:string,entryId:int}
	 */
	public function restoreEntryForCurrentUser(int $entryId): array {
		if ($this->groupProvisioningService->isCurrentUserAdmin()) {
			return $this->restoreEntry($entryId);
		}

		$currentUserUid = $this->resolveCurrentUserUid();
		if ($currentUserUid === '') {
			return [
				'restored' => false,
				'message' => 'Benutzer konnte nicht ermittelt werden.',
				'contactUid' => '',
				'entryId' => $entryId,
			];
		}

		$entry = $this->contactTrashEntryMapper->findOneById($entryId);
		if (!$entry instanceof ContactTrashEntry) {
			return [
				'restored' => false,
				'message' => 'Papierkorb-Eintrag nicht gefunden.',
				'contactUid' => '',
				'entryId' => $entryId,
			];
		}

		$entryCreatedBy = trim((string)$entry->getCreatedBy());
		if ($entryCreatedBy === '' || strcasecmp($entryCreatedBy, $currentUserUid) !== 0) {
			return [
				'restored' => false,
				'message' => 'Dieser Papierkorb-Eintrag gehört nicht zum aktuellen Benutzer.',
				'contactUid' => '',
				'entryId' => $entryId,
			];
		}

		return $this->restoreEntry($entryId);
	}

	private function resolveCurrentUserUid(): string {
		$currentUser = $this->groupProvisioningService->getCurrentUser();
		if ($currentUser instanceof IUser) {
			$userUid = trim($currentUser->getUID());
			if ($userUid !== '') {
				return $userUid;
			}
		}

		$sessionUser = $this->userSession->getUser();
		if ($sessionUser instanceof IUser) {
			$userUid = trim($sessionUser->getUID());
			if ($userUid !== '') {
				return $userUid;
			}
		}

		return '';
	}

	private function resolveCardDavBackend(): ?object {
		if (!class_exists(self::CARD_DAV_BACKEND_CLASS)) {
			return null;
		}

		try {
			$backend = $this->serverContainer->get(self::CARD_DAV_BACKEND_CLASS);
		} catch (ContainerExceptionInterface) {
			return null;
		}

		return is_object($backend) ? $backend : null;
	}

	/**
	 * @return array{addressBook: array<string,mixed>, card: array<string,mixed>, vCard: VCard}|null
	 */
	private function findReadableCard(object $cardDavBackend, string $uid = '', string $uri = '', int $addressBookId = 0): ?array {
		$addressBooks = $this->addressBookAccessService->getReadableAddressBooksForCurrentUser($cardDavBackend);
		if ($addressBooks === []) {
			return null;
		}

		$uid = trim($uid);
		$uri = trim($uri);

		foreach ($addressBooks as $addressBook) {
			$currentAddressBookId = (int)($addressBook['id'] ?? 0);
			if ($currentAddressBookId <= 0) {
				continue;
			}
			if ($addressBookId > 0 && $currentAddressBookId !== $addressBookId) {
				continue;
			}

			foreach ($cardDavBackend->getCards($currentAddressBookId) as $card) {
				if (!isset($card['carddata']) || !is_string($card['carddata'])) {
					continue;
				}

				$vCard = $this->parseVCard($card['carddata']);
				if (!$vCard instanceof VCard) {
					continue;
				}

				$currentUid = isset($vCard->UID) ? trim((string)$vCard->UID->getValue()) : '';
				$currentUri = trim((string)($card['uri'] ?? ''));

				$matchesUid = $uid !== '' && $currentUid === $uid;
				$matchesUri = $uri !== '' && $currentUri === $uri;

				if ($uid !== '' && $uri !== '' && !$matchesUid && !$matchesUri) {
					continue;
				}
				if ($uid !== '' && $uri === '' && !$matchesUid) {
					continue;
				}
				if ($uri !== '' && $uid === '' && !$matchesUri) {
					continue;
				}
				if ($uid === '' && $uri === '') {
					continue;
				}

				return [
					'addressBook' => $addressBook,
					'card' => $card,
					'vCard' => $vCard,
				];
			}
		}

		return null;
	}

	private function parseVCard(string $cardData): ?VCard {
		try {
			$vCard = Reader::read($cardData);
		} catch (Throwable) {
			return null;
		}

		return $vCard instanceof VCard ? $vCard : null;
	}

	/**
	 * @param array<string,mixed> $context
	 * @return array<string,string|int|float|bool|null>
	 */
	private function normalizeContext(array $context): array {
		$normalized = [];
		foreach ($context as $key => $value) {
			if (!is_string($key) || trim($key) === '') {
				continue;
			}
			if (!is_string($value) && !is_int($value) && !is_float($value) && !is_bool($value) && $value !== null) {
				continue;
			}
			$normalized[$key] = $value;
		}

		return $normalized;
	}

	/**
	 * @param list<ContactMeta> $rows
	 * @return list<array{ncUserId:string,contactUid:string,anrede:?string,briefanrede:?string,createdAt:?string,updatedAt:?string}>
	 */
	private function serializeMetaRows(array $rows): array {
		return array_map(
			static fn(ContactMeta $meta): array => [
				'ncUserId' => $meta->getNcUserId(),
				'contactUid' => $meta->getContactUid(),
				'anrede' => $meta->getAnrede(),
				'briefanrede' => $meta->getBriefanrede(),
				'createdAt' => $meta->getCreatedAt()?->format(DATE_ATOM),
				'updatedAt' => $meta->getUpdatedAt()?->format(DATE_ATOM),
			],
			$rows
		);
	}

	/**
	 * @param list<DocumentReference> $rows
	 * @return list<array{contactUid:string,secondaryContactUid:string,fileName:string,storagePath:?string,subject:?string,documentCreatedAt:?string}>
	 */
	private function serializeDocumentRows(array $rows): array {
		return array_map(
			static fn(DocumentReference $row): array => [
				'contactUid' => $row->getContactUid(),
				'secondaryContactUid' => trim((string)$row->getSecondaryContactUid()),
				'fileName' => $row->getFileName(),
				'storagePath' => $row->getStoragePath(),
				'subject' => $row->getSubject(),
				'documentCreatedAt' => $row->getDocumentCreatedAt()?->format(DATE_ATOM),
			],
			$rows
		);
	}

	/**
	 * @return array{uid:string,uri:string,addressBookId:int}|null
	 */
	private function restoreVCard(string $vCardRaw, string $preferredUri = '', int $preferredAddressBookId = 0): ?array {
		try {
			$cardDavBackend = $this->resolveCardDavBackend();
			if ($cardDavBackend === null || !method_exists($cardDavBackend, 'createCard') || !method_exists($cardDavBackend, 'updateCard')) {
				return null;
			}

			$vCard = $this->parseVCard($vCardRaw);
			if (!$vCard instanceof VCard) {
				return null;
			}

			$uid = isset($vCard->UID) ? trim((string)$vCard->UID->getValue()) : '';
			if ($uid === '') {
				$uid = 'team4all-restored-' . md5($vCardRaw . microtime(true));
				$vCard->add('UID', $uid);
			}

			$serialized = $vCard->serialize();
			$existingMatch = $this->findReadableCard($cardDavBackend, $uid);
			if ($existingMatch !== null) {
				$bookId = (int)($existingMatch['addressBook']['id'] ?? 0);
				$uri = trim((string)($existingMatch['card']['uri'] ?? ''));
				if ($bookId > 0 && $uri !== '') {
					$cardDavBackend->updateCard($bookId, $uri, $serialized);
					return [
						'uid' => $uid,
						'uri' => $uri,
						'addressBookId' => $bookId,
					];
				}
			}

			$addressBooks = $this->addressBookAccessService->getReadableAddressBooksForCurrentUser($cardDavBackend);
			if ($addressBooks === []) {
				return null;
			}

			$targetAddressBookId = 0;
			foreach ($addressBooks as $addressBook) {
				$bookId = (int)($addressBook['id'] ?? 0);
				if ($bookId <= 0) {
					continue;
				}
				if ($preferredAddressBookId > 0 && $bookId === $preferredAddressBookId) {
					$targetAddressBookId = $bookId;
					break;
				}
				if ($targetAddressBookId <= 0) {
					$targetAddressBookId = $bookId;
				}
			}
			if ($targetAddressBookId <= 0) {
				return null;
			}

			$targetUri = $this->buildUniqueUri($cardDavBackend, $targetAddressBookId, $preferredUri, $uid);
			$cardDavBackend->createCard($targetAddressBookId, $targetUri, $serialized);

			return [
				'uid' => $uid,
				'uri' => $targetUri,
				'addressBookId' => $targetAddressBookId,
			];
		} catch (Throwable $exception) {
			$this->logger->warning('Team4All contact trash restore failed while writing CardDAV entry.', [
				'exception' => $exception,
			]);
		}

		return null;
	}

	private function buildUniqueUri(object $cardDavBackend, int $addressBookId, string $preferredUri, string $uid): string {
		$preferredUri = trim($preferredUri);
		if ($preferredUri === '') {
			$safeUid = preg_replace('/[^a-zA-Z0-9\-_.]+/', '-', $uid) ?? 'team4all-restored';
			$safeUid = trim($safeUid, '-');
			$preferredUri = ($safeUid !== '' ? $safeUid : 'team4all-restored') . '.vcf';
		}

		$existingUris = [];
		foreach ($cardDavBackend->getCards($addressBookId) as $card) {
			$uri = trim((string)($card['uri'] ?? ''));
			if ($uri !== '') {
				$existingUris[$uri] = true;
			}
		}

		if (!isset($existingUris[$preferredUri])) {
			return $preferredUri;
		}

		$dotPosition = strrpos($preferredUri, '.');
		$base = $dotPosition === false ? $preferredUri : substr($preferredUri, 0, $dotPosition);
		$extension = $dotPosition === false ? '' : substr($preferredUri, $dotPosition);
		$counter = 2;

		do {
			$candidate = $base . '-' . $counter . $extension;
			$counter++;
		} while (isset($existingUris[$candidate]));

		return $candidate;
	}

	/**
	 * @param array<string,mixed> $groupSnapshot
	 * @return array{restored:bool,leaderUid:string}
	 */
	private function restoreGroupSnapshot(array $groupSnapshot): array {
		$contacts = is_array($groupSnapshot['contacts'] ?? null) ? $groupSnapshot['contacts'] : [];
		if ($contacts === []) {
			return [
				'restored' => false,
				'leaderUid' => '',
			];
		}

		$leaderUid = trim((string)($groupSnapshot['leaderUid'] ?? ''));
		$restoredCount = 0;
		$restoredLeaderUid = '';

		foreach ($contacts as $contactSnapshot) {
			if (!is_array($contactSnapshot)) {
				continue;
			}

			$vCardRaw = trim((string)($contactSnapshot['vCard'] ?? ''));
			if ($vCardRaw === '') {
				continue;
			}

			$restoredContact = $this->restoreVCard(
				$vCardRaw,
				trim((string)($contactSnapshot['uri'] ?? '')),
				(int)($contactSnapshot['addressBookId'] ?? 0),
			);
			if (!is_array($restoredContact)) {
				continue;
			}

			$restoredUid = trim((string)($restoredContact['uid'] ?? ''));
			$this->restoreMetaSnapshot($restoredUid, is_array($contactSnapshot['meta'] ?? null) ? $contactSnapshot['meta'] : []);
			$this->restoreDocumentSnapshot($restoredUid, is_array($contactSnapshot['documents'] ?? null) ? $contactSnapshot['documents'] : []);
			$restoredCount++;

			if ($leaderUid !== '' && $restoredUid === $leaderUid) {
				$restoredLeaderUid = $restoredUid;
			}
			if ($restoredLeaderUid === '' && $restoredCount === 1) {
				$restoredLeaderUid = $restoredUid;
			}
		}

		return [
			'restored' => $restoredCount > 0,
			'leaderUid' => $restoredLeaderUid,
		];
	}

	/**
	 * @param list<array<string,mixed>> $metaRows
	 */
	private function restoreMetaSnapshot(string $restoredUid, array $metaRows): void {
		$restoredUid = trim($restoredUid);
		if ($restoredUid === '' || $metaRows === []) {
			return;
		}

		$selectedRow = null;
		foreach ($metaRows as $metaRow) {
			if (!is_array($metaRow)) {
				continue;
			}

			$anrede = trim((string)($metaRow['anrede'] ?? ''));
			$briefanrede = trim((string)($metaRow['briefanrede'] ?? ''));
			if ($anrede === '' && $briefanrede === '') {
				continue;
			}

			$selectedRow = $metaRow;
			if (trim((string)($metaRow['ncUserId'] ?? '')) === '__shared__') {
				break;
			}
		}

		if (!is_array($selectedRow)) {
			return;
		}

		$this->contactMetaService->saveMetaByContactUid(
			$restoredUid,
			trim((string)($selectedRow['anrede'] ?? '')) ?: null,
			trim((string)($selectedRow['briefanrede'] ?? '')) ?: null,
		);
	}

	/**
	 * @param list<array<string,mixed>> $documentRows
	 */
	private function restoreDocumentSnapshot(string $restoredUid, array $documentRows): void {
		$restoredUid = trim($restoredUid);
		if ($restoredUid === '' || $documentRows === []) {
			return;
		}

		foreach ($documentRows as $documentRow) {
			if (!is_array($documentRow)) {
				continue;
			}

			$fileName = trim((string)($documentRow['fileName'] ?? ''));
			if ($fileName === '') {
				continue;
			}
			$storagePath = trim((string)($documentRow['storagePath'] ?? $fileName));
			$snapshotContactUid = trim((string)($documentRow['contactUid'] ?? ''));
			$snapshotSecondaryContactUid = trim((string)($documentRow['secondaryContactUid'] ?? ''));
			$restoredWasSecondaryContact = $snapshotSecondaryContactUid === $restoredUid && $snapshotContactUid !== $restoredUid;

			$subjectRaw = trim((string)($documentRow['subject'] ?? ''));
			$documentCreatedAtRaw = trim((string)($documentRow['documentCreatedAt'] ?? ''));
			$documentCreatedAt = null;
			if ($documentCreatedAtRaw !== '') {
				try {
					$documentCreatedAt = new DateTime($documentCreatedAtRaw);
				} catch (Throwable) {
					$documentCreatedAt = null;
				}
			}

			$documentReference = $this->documentReferenceMapper->findOneByFileName($fileName);
			if (!$documentReference instanceof DocumentReference) {
				$documentReference = new DocumentReference();
				$documentReference->setFileName($fileName);
				$documentReference->setStoragePath($storagePath);
				$documentReference->setContactUid($restoredWasSecondaryContact && $snapshotContactUid !== '' ? $snapshotContactUid : $restoredUid);
				$documentReference->setSecondaryContactUid($restoredWasSecondaryContact ? $restoredUid : ($snapshotSecondaryContactUid !== '' ? $snapshotSecondaryContactUid : null));
				$documentReference->setSubject($subjectRaw !== '' ? $subjectRaw : null);
				$documentReference->setDocumentCreatedAt($documentCreatedAt);
				$this->documentReferenceMapper->insert($documentReference);
				continue;
			}

			if ($restoredWasSecondaryContact) {
				$documentReference->setSecondaryContactUid($restoredUid);
			} else {
				$documentReference->setContactUid($restoredUid);
				$documentReference->setSecondaryContactUid($snapshotSecondaryContactUid !== '' ? $snapshotSecondaryContactUid : null);
			}
			$documentReference->setStoragePath($storagePath);
			$documentReference->setSubject($subjectRaw !== '' ? $subjectRaw : null);
			$documentReference->setDocumentCreatedAt($documentCreatedAt);
			$this->documentReferenceMapper->update($documentReference);
		}
	}

	/**
	 * @return array{
	 *     id:int,
	 *     action:string,
	 *     contactUid:string,
	 *     contactUri:string,
	 *     addressBookId:int,
	 *     displayName:string,
	 *     createdAt:?string,
	 *     restoreUntilAt:?string
	 * }
	 */
	private function toListPayload(ContactTrashEntry $entry): array {
		$displayName = trim($entry->getContactUid());
		try {
			$snapshot = json_decode($entry->getSnapshotJson(), true, 512, JSON_THROW_ON_ERROR);
		} catch (Throwable) {
			$snapshot = [];
		}

		if (is_array($snapshot['group'] ?? null)) {
			$groupSnapshot = $snapshot['group'];
			$groupLabel = trim((string)($groupSnapshot['label'] ?? ''));
			$groupContacts = is_array($groupSnapshot['contacts'] ?? null) ? $groupSnapshot['contacts'] : [];
			if ($groupLabel !== '') {
				$displayName = 'Gruppe: ' . $groupLabel;
			} elseif ($groupContacts !== []) {
				$displayName = 'Gruppe mit ' . count($groupContacts) . ' Kontakt(en)';
			} elseif ($displayName === '') {
				$displayName = 'Gruppe';
			}
		}

		$vCardRaw = trim((string)($snapshot['contact']['vCard'] ?? ''));
		if ($vCardRaw !== '') {
			$vCard = $this->parseVCard($vCardRaw);
			if ($vCard instanceof VCard) {
				$fn = isset($vCard->FN) ? trim((string)$vCard->FN->getValue()) : '';
				if ($fn !== '') {
					$displayName = $fn;
				}
			}
		}

		return [
			'id' => (int)($entry->getId() ?? 0),
			'action' => $entry->getAction(),
			'contactUid' => $entry->getContactUid(),
			'contactUri' => $entry->getContactUri(),
			'addressBookId' => $entry->getAddressBookId(),
			'displayName' => $displayName,
			'createdAt' => $entry->getCreatedAt()?->format(DATE_ATOM),
			'restoreUntilAt' => $entry->getRestoreUntilAt()?->format(DATE_ATOM),
		];
	}

	/**
	 * @param list<array<string,mixed>> $contacts
	 * @return array<string,mixed>|null
	 */
	private function findGroupContactByUid(array $contacts, string $uid): ?array {
		$uid = trim($uid);
		if ($uid === '') {
			return null;
		}

		foreach ($contacts as $contact) {
			if (!is_array($contact)) {
				continue;
			}

			if (trim((string)($contact['uid'] ?? '')) === $uid) {
				return $contact;
			}
		}

		return null;
	}
}

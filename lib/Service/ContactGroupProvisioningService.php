<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use DateTime;
use DateTimeZone;
use OCA\Team4All\Db\TeamLeaderAssignment;
use OCA\Team4All\Db\TeamLeaderAssignmentMapper;
use OCA\Team4All\Event\ContactMergedEvent;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IServerContainer;
use OCP\IDBConnection;
use OCP\IUser;
use Psr\Container\ContainerExceptionInterface;
use Psr\Log\LoggerInterface;
use Sabre\VObject\Component\VCard;
use Sabre\VObject\Reader;
use Throwable;

class ContactGroupProvisioningService {
	public const CONTACT_GROUP_NAME = 'Team4All';
	private const CARD_DAV_BACKEND_CLASS = 'OCA\\DAV\\CardDAV\\CardDavBackend';
	private const MANAGED_CONTACT_UID_PREFIX = 'team4all-provisioning-';
	private const MANAGED_CONTACT_URI_PREFIX = 'team4all-provisioning-';
	private const GROUP_LEADER_UID_PREFIX = 'team4all-group-leader-';
	private const GROUP_LEADER_URI_PREFIX = 'team4all-group-leader-';
	private const DEFAULT_ADDRESSBOOK_URI = 'contacts';
	private const TEAM4ALL_ADDRESSBOOK_URI = 'team4all';
	private const TEAM4ALL_ADDRESSBOOK_DISPLAY_NAME = 'Team4All';

	public function __construct(
		private GroupProvisioningService $groupProvisioningService,
		private AddressBookAccessService $addressBookAccessService,
		private AddressBookSelectionService $addressBookSelectionService,
		private ContactTrashService $contactTrashService,
		private TeamLeaderAssignmentMapper $teamLeaderAssignmentMapper,
		private IDBConnection $db,
		private IServerContainer $serverContainer,
		private LoggerInterface $logger,
		private IEventDispatcher $eventDispatcher,
	) {
	}

	public function ensureTeam4AllContactGroup(): void {
		try {
			$provisioningUser = $this->groupProvisioningService->getProvisioningUser();
			if (!$provisioningUser instanceof IUser) {
				$this->logger->warning('Skipped Team4All contact group provisioning because no provisioning user could be resolved.');
				return;
			}

			$this->logger->info('Starting Team4All contact group provisioning.', [
				'uid' => $provisioningUser->getUID(),
			]);

			$cardDavBackend = $this->resolveCardDavBackend();
			if ($cardDavBackend === null) {
				$this->logger->warning('Skipped Team4All contact group provisioning because the CardDAV backend could not be resolved.');
				return;
			}

			$principalUri = 'principals/users/' . $provisioningUser->getUID();
			$addressBook = $this->resolveProvisioningAddressBook($cardDavBackend, $principalUri);
			if ($addressBook === null || !isset($addressBook['id'])) {
				$this->logger->warning('Skipped Team4All contact group provisioning because the default contacts address book could not be resolved.', [
					'uid' => $provisioningUser->getUID(),
				]);
				return;
			}

			$this->logger->info('Resolved default contacts address book for Team4All contact group.', [
				'uid' => $provisioningUser->getUID(),
				'addressBookId' => (int)$addressBook['id'],
				'addressBookUri' => (string)($addressBook['uri'] ?? ''),
			]);

			$addressBookId = (int)$addressBook['id'];
			$existingCards = $cardDavBackend->getCards($addressBookId);
			$managedUid = $this->buildManagedContactUid($provisioningUser);
			$managedUri = $this->buildManagedContactUri($provisioningUser);
			$matchingCard = $this->findMatchingCard($existingCards, $provisioningUser, $managedUid);

			$this->logger->info('Evaluated provisioning contact candidate for Team4All contact group.', [
				'uid' => $provisioningUser->getUID(),
				'addressBookId' => $addressBookId,
				'matchedExistingCard' => $matchingCard !== null,
				'matchedCardUri' => $matchingCard['uri'] ?? null,
				'managedCardUri' => $managedUri,
			]);

			if ($matchingCard !== null && $this->cardContainsTeam4AllCategory((string)$matchingCard['carddata'])) {
				$this->logger->info('Verified Team4All provisioning contact in default contacts address book.', [
					'uid' => $provisioningUser->getUID(),
					'addressBookId' => $addressBookId,
					'cardUri' => (string)$matchingCard['uri'],
				]);
				return;
			}

			if ($matchingCard !== null) {
				$vCard = $this->parseVCard($matchingCard['carddata']);
				if ($vCard instanceof VCard) {
					$this->applyManagedContactData($vCard, $provisioningUser, $managedUid);
					$cardDavBackend->updateCard($addressBookId, $matchingCard['uri'], $vCard->serialize());
					$this->logger->info('Updated provisioning contact in default contacts address book with Team4All contact group membership.', [
						'uid' => $provisioningUser->getUID(),
						'addressBookId' => $addressBookId,
						'cardUri' => $matchingCard['uri'],
					]);
					return;
				}
			}

			$vCard = new VCard();
			$this->applyManagedContactData($vCard, $provisioningUser, $managedUid);
			$cardDavBackend->createCard($addressBookId, $managedUri, $vCard->serialize());

			$this->logger->info('Created provisioning contact in default contacts address book with Team4All contact group membership.', [
				'uid' => $provisioningUser->getUID(),
				'addressBookId' => $addressBookId,
				'cardUri' => $managedUri,
			]);
		} catch (Throwable $exception) {
			$this->logger->error('Failed to ensure Team4All contact group.', [
				'exception' => $exception,
			]);
		}
	}

	public function getTeam4AllContactGroups(): array {
		$currentUser = $this->groupProvisioningService->getCurrentUser();
		if (!$currentUser instanceof IUser) {
			return [];
		}

		return $this->getTeam4AllContactGroupsForUser($currentUser);
	}

	/**
	 * Finds Team4All contacts independently of the currently rendered contact page.
	 *
	 * @param list<string> $emailAddresses
	 * @return list<array<string,mixed>>
	 */
	public function findTeam4AllContactsByEmailAddresses(array $emailAddresses): array {
		$currentUser = $this->groupProvisioningService->getCurrentUser();
		if (!$currentUser instanceof IUser) {
			return [];
		}

		$normalizedEmails = [];
		foreach ($emailAddresses as $emailAddress) {
			$emailAddress = mb_strtolower(trim($emailAddress));
			if ($emailAddress !== '' && filter_var($emailAddress, FILTER_VALIDATE_EMAIL) !== false) {
				$normalizedEmails[$emailAddress] = $emailAddress;
			}
		}
		$normalizedEmails = array_values($normalizedEmails);
		if ($normalizedEmails === []) {
			return [];
		}

		$cardDavBackend = $this->resolveCardDavBackend();
		if ($cardDavBackend === null) {
			return [];
		}
		$addressBookIds = $this->extractAddressBookIds(
			$this->addressBookAccessService->getReadableAddressBooksForUser($cardDavBackend, $currentUser)
		);
		if ($addressBookIds === []) {
			return [];
		}

		$cardsTable = $this->buildDbTableName('cards');
		$propertiesTable = $this->buildDbTableName('cards_properties');
		$addressBookPlaceholders = implode(', ', array_fill(0, count($addressBookIds), '?'));
		$emailPlaceholders = implode(', ', array_fill(0, count($normalizedEmails), '?'));
		$sql = <<<SQL
SELECT DISTINCT c.id
FROM {$cardsTable} c
INNER JOIN {$propertiesTable} email_prop
        ON email_prop.cardid = c.id
       AND email_prop.name = ?
WHERE c.addressbookid IN ({$addressBookPlaceholders})
  AND LOWER(email_prop.value) IN ({$emailPlaceholders})
  AND EXISTS (
	SELECT 1
	FROM {$propertiesTable} category_prop
	WHERE category_prop.cardid = c.id
	  AND category_prop.name = ?
	  AND LOWER(category_prop.value) LIKE ?
  )
ORDER BY c.id ASC
SQL;
		$params = [
			'EMAIL',
			...$addressBookIds,
			...$normalizedEmails,
			'CATEGORIES',
			'%' . mb_strtolower(self::CONTACT_GROUP_NAME) . '%',
		];
		$result = $this->db->executeQuery($sql, $params);
		$cardIds = [];
		while ($row = $result->fetch()) {
			$cardId = (int)($row['id'] ?? 0);
			if ($cardId > 0) {
				$cardIds[] = $cardId;
			}
		}

		$contacts = $this->buildContactsFromIndexedCardIds($cardIds);
		$emailOrder = array_flip($normalizedEmails);
		foreach ($contacts as &$contact) {
			$contactEmails = preg_split('/\R/u', (string)($contact['emails'] ?? '')) ?: [];
			$matchedEmails = [];
			foreach ($contactEmails as $contactEmail) {
				$contactEmail = mb_strtolower(trim($contactEmail));
				if (isset($emailOrder[$contactEmail])) {
					$matchedEmails[$contactEmail] = $contactEmail;
				}
			}
			$contact['matchedEmails'] = array_values($matchedEmails);
		}
		unset($contact);

		usort($contacts, static function (array $left, array $right) use ($emailOrder): int {
			$leftEmail = (string)(($left['matchedEmails'] ?? [])[0] ?? '');
			$rightEmail = (string)(($right['matchedEmails'] ?? [])[0] ?? '');
			return ($emailOrder[$leftEmail] ?? PHP_INT_MAX) <=> ($emailOrder[$rightEmail] ?? PHP_INT_MAX)
				?: strcasecmp((string)($left['name'] ?? ''), (string)($right['name'] ?? ''));
		});

		return $contacts;
	}

	/**
	 * @param list<string> $filterGroups
	 * @return array{groups:list<array<string,mixed>>,total:int,nextOffset:int}
	 */
	public function getTeam4AllContactGroupsPage(int $offset, int $limit, string $search = '', array $filterGroups = [], string $contactUid = ''): array {
		$currentUser = $this->groupProvisioningService->getCurrentUser();
		if (!$currentUser instanceof IUser) {
			return [
				'groups' => [],
				'total' => 0,
				'nextOffset' => 0,
			];
		}

		$offset = max(0, $offset);
		$limit = max(1, $limit);
		$search = mb_strtolower(trim($search));
		$filterGroups = array_values(array_unique(array_filter(array_map(
			static fn(string $group): string => mb_strtolower(trim($group)),
			$filterGroups
		), static fn(string $group): bool => $group !== '')));

		try {
			$cardDavBackend = $this->resolveCardDavBackend();
			if ($cardDavBackend === null) {
				return [
					'groups' => [],
					'total' => 0,
					'nextOffset' => $offset,
				];
			}

			$addressBooks = $this->addressBookAccessService->getReadableAddressBooksForUser($cardDavBackend, $currentUser);
			$addressBookIds = $this->extractAddressBookIds($addressBooks);
			if ($addressBookIds === []) {
				return [
					'groups' => [],
					'total' => 0,
					'nextOffset' => $offset,
				];
			}

			$total = $this->countIndexedTeam4AllContacts($addressBookIds, $search, $filterGroups, $contactUid);
			if ($total <= 0) {
				return [
					'groups' => [],
					'total' => 0,
					'nextOffset' => $offset,
				];
			}

			$cardIds = $this->fetchIndexedTeam4AllContactIds($addressBookIds, $offset, $limit, $search, $filterGroups, $contactUid);
			if ($cardIds === []) {
				return [
					'groups' => [],
					'total' => $total,
					'nextOffset' => min($total, $offset + $limit),
				];
			}

			$contacts = $this->buildContactsFromIndexedCardIds($cardIds);
			$currentPrincipalUri = 'principals/users/' . $currentUser->getUID();
			$targetAddressBook = $this->resolveProvisioningAddressBook($cardDavBackend, $currentPrincipalUri);
			if ($targetAddressBook !== null && isset($targetAddressBook['id'])) {
				// Only the current page is known here, so leaders outside this page
				// must not be treated as orphaned and removed from Team4All.
				$this->ensureMissingGroupLeaderContacts(
					$cardDavBackend,
					(int)$targetAddressBook['id'],
					$contacts,
					false,
				);
			}
			$contacts = $this->includeMatchingCompanyContactsForPagedCompanies($contacts, $addressBookIds);
			$contacts = $this->includeManualLeadersForPagedCompanies($contacts, $addressBookIds);

			return [
				'groups' => $this->groupContactsByCompany($contacts),
				'total' => $total,
				'nextOffset' => min($total, $offset + count($cardIds)),
			];
		} catch (Throwable $exception) {
			$this->logger->warning('Indexed Team4All contact paging failed. Falling back to CardDAV scan.', [
				'exception' => $exception,
				'offset' => $offset,
				'limit' => $limit,
				'search' => $search,
				'filterGroups' => $filterGroups,
			]);

			$groups = $this->getTeam4AllContactGroupsForUser($currentUser);
			$filteredGroups = $this->filterContactGroupEntries($groups, $search, $filterGroups);
			if ($contactUid !== '') {
				// Retain the complete group context, just as an ordinary list click does.
				$filteredGroups = array_values(array_filter($filteredGroups, function (array $entry) use ($contactUid): bool {
					$contacts = ($entry['type'] ?? '') === 'person'
						? [$entry['person']]
						: $this->getUniqueContactsForGroupEntry($entry);
					return in_array($contactUid, array_column($contacts, 'uid'), true);
				}));
			}
			$total = $this->countContactsInGroupEntries($filteredGroups);
			$page = $this->sliceContactGroupEntries($filteredGroups, $offset, $limit);

			return [
				'groups' => $page,
				'total' => $total,
				'nextOffset' => min($total, $offset + $this->countContactsInGroupEntries($page)),
			];
		}
	}

	/** @return array{contacts:list<array<string,mixed>>,hasMore:bool,nextOffset:int} */
	public function searchMailRecipients(string $query, int $offset = 0): array {
		$empty = ['contacts' => [], 'hasMore' => false, 'nextOffset' => 0];
		$currentUser = $this->groupProvisioningService->getCurrentUser();
		$backend = $this->resolveCardDavBackend();
		if (!$currentUser instanceof IUser || $backend === null) {
			return $empty;
		}
		$bookIds = $this->extractAddressBookIds($this->addressBookAccessService->getReadableAddressBooksForUser($backend, $currentUser));
		if ($bookIds === []) {
			return $empty;
		}
		[$where, $params] = $this->buildIndexedContactWhereClause($bookIds, '', []);
		$cards = $this->buildDbTableName('cards');
		$properties = $this->buildDbTableName('cards_properties');
		$where .= " AND EXISTS (SELECT 1 FROM {$properties} email WHERE email.cardid = c.id AND email.name = 'EMAIL' AND email.value <> '')";
		// Match each word independently, so both name orders work.
		foreach (preg_split('/\s+/u', mb_substr(trim($query), 0, 200), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
			$where .= " AND EXISTS (SELECT 1 FROM {$properties} term WHERE term.cardid = c.id AND term.name IN ('FN', 'N', 'EMAIL') AND LOWER(term.value) LIKE ?)";
			$params[] = '%' . $this->escapeLikeParameter($word) . '%';
		}
		$offset = max(0, $offset);
		$result = $this->db->executeQuery("SELECT c.id FROM {$cards} c LEFT JOIN {$properties} sort_name ON sort_name.cardid = c.id AND sort_name.name = 'FN' WHERE {$where} GROUP BY c.id ORDER BY LOWER(MIN(sort_name.value)), c.id LIMIT 51 OFFSET {$offset}", $params);
		$ids = [];
		while ($row = $result->fetch()) {
			$ids[] = (int)$row['id'];
		}
		$hasMore = count($ids) > 50;
		$ids = array_slice($ids, 0, 50);
		$contacts = array_map(static fn(array $contact): array => [
			'uid' => (string)($contact['uid'] ?? ''),
			'name' => (string)($contact['name'] ?? ''),
			'firstName' => (string)($contact['firstName'] ?? ''),
			'lastName' => (string)($contact['lastName'] ?? ''),
			'emails' => (string)($contact['emails'] ?? ''),
		], $this->buildContactsFromIndexedCardIds($ids));
		return ['contacts' => $contacts, 'hasMore' => $hasMore, 'nextOffset' => $offset + count($ids)];
	}

	public function getTeam4AllContactGroupsForBackgroundJob(): array {
		$users = $this->groupProvisioningService->getTeam4AllGroupUsers();
		$provisioningUser = $this->groupProvisioningService->getProvisioningUser();
		if ($provisioningUser instanceof IUser) {
			array_unshift($users, $provisioningUser);
		}

		$seen = [];
		foreach ($users as $user) {
			if (!$user instanceof IUser) {
				continue;
			}

			$userUid = $user->getUID();
			if (isset($seen[$userUid])) {
				continue;
			}

			$seen[$userUid] = true;
			$groups = $this->getTeam4AllContactGroupsForUser($user);
			if ($groups !== []) {
				return $groups;
			}
		}

		return [];
	}

	/**
	 * @param list<array<string,mixed>> $addressBooks
	 * @return list<int>
	 */
	private function extractAddressBookIds(array $addressBooks): array {
		$addressBookIds = [];
		foreach ($addressBooks as $addressBook) {
			$addressBookId = (int)($addressBook['id'] ?? 0);
			if ($addressBookId > 0) {
				$addressBookIds[$addressBookId] = $addressBookId;
			}
		}

		return array_values($addressBookIds);
	}

	/**
	 * @param list<int> $addressBookIds
	 * @param list<string> $filterGroups
	 */
	private function countIndexedTeam4AllContacts(array $addressBookIds, string $search, array $filterGroups, string $contactUid = ''): int {
		[$whereSql, $params] = $this->buildIndexedContactWhereClause($addressBookIds, $search, $filterGroups, $contactUid);
		$cardsTable = $this->buildDbTableName('cards');
		$sql = 'SELECT COUNT(DISTINCT c.id) FROM ' . $cardsTable . ' c WHERE ' . $whereSql;

		$result = $this->db->executeQuery($sql, $params);

		return (int)$result->fetchOne();
	}

	/**
	 * @param list<int> $addressBookIds
	 * @param list<string> $filterGroups
	 * @return list<int>
	 */
	private function fetchIndexedTeam4AllContactIds(array $addressBookIds, int $offset, int $limit, string $search, array $filterGroups, string $contactUid = ''): array {
		[$whereSql, $whereParams] = $this->buildIndexedContactWhereClause($addressBookIds, $search, $filterGroups, $contactUid);
		$cardsTable = $this->buildDbTableName('cards');
		$propertiesTable = $this->buildDbTableName('cards_properties');
		$limit = max(1, $limit);
		$offset = max(0, $offset);
		$params = ['ORG', 'FN', ...$whereParams];
		$sql = <<<SQL
SELECT c.id,
       LOWER(COALESCE(MIN(org.value), '')) AS company_sort,
       LOWER(COALESCE(MIN(fn.value), '')) AS name_sort
FROM {$cardsTable} c
LEFT JOIN {$propertiesTable} org ON org.cardid = c.id AND org.name = ?
LEFT JOIN {$propertiesTable} fn ON fn.cardid = c.id AND fn.name = ?
WHERE {$whereSql}
GROUP BY c.id
ORDER BY company_sort ASC, name_sort ASC, c.id ASC
LIMIT {$limit} OFFSET {$offset}
SQL;

		$result = $this->db->executeQuery($sql, $params);
		$cardIds = [];
		while ($row = $result->fetch()) {
			$cardId = (int)($row['id'] ?? 0);
			if ($cardId > 0) {
				$cardIds[] = $cardId;
			}
		}

		return $cardIds;
	}

	/**
	 * @param list<int> $addressBookIds
	 * @param list<string> $filterGroups
	 * @return array{0:string,1:list<mixed>}
	 */
	private function buildIndexedContactWhereClause(array $addressBookIds, string $search, array $filterGroups, string $contactUid = ''): array {
		$propertiesTable = $this->buildDbTableName('cards_properties');
		$addressBookPlaceholders = implode(', ', array_fill(0, count($addressBookIds), '?'));
		$where = [
			'c.addressbookid IN (' . $addressBookPlaceholders . ')',
			'EXISTS (
				SELECT 1
				FROM ' . $propertiesTable . ' cat
				WHERE cat.cardid = c.id
				  AND cat.name = ?
				  AND LOWER(cat.value) LIKE ?
			)',
		];
		$params = [...$addressBookIds, 'CATEGORIES', '%' . mb_strtolower(self::CONTACT_GROUP_NAME) . '%'];

		if ($contactUid !== '') {
			$where[] = 'c.uid = ?';
			$params[] = $contactUid;
		}

		if ($search !== '') {
			$where[] = 'EXISTS (
				SELECT 1
				FROM ' . $propertiesTable . ' search_prop
				WHERE search_prop.cardid = c.id
				  AND LOWER(search_prop.value) LIKE ?
			)';
			$params[] = '%' . $this->escapeLikeParameter($search) . '%';
		}

		if ($filterGroups !== []) {
			$filterConditions = [];
			foreach ($filterGroups as $filterGroup) {
				$filterConditions[] = 'LOWER(filter_cat.value) LIKE ?';
				$params[] = '%' . $this->escapeLikeParameter($filterGroup) . '%';
			}

			$where[] = 'EXISTS (
				SELECT 1
				FROM ' . $propertiesTable . ' filter_cat
				WHERE filter_cat.cardid = c.id
				  AND filter_cat.name = ?
				  AND (' . implode(' OR ', $filterConditions) . ')
			)';
			array_splice($params, count($params) - count($filterGroups), 0, ['CATEGORIES']);
		}

		return [implode(' AND ', $where), $params];
	}

	private function escapeLikeParameter(string $value): string {
		return addcslashes(mb_strtolower($value), "\\%_");
	}

	private function buildDbTableName(string $tableName): string {
		$prefix = method_exists($this->db, 'getPrefix') ? (string)$this->db->getPrefix() : 'oc_';

		return $prefix . $tableName;
	}

	/**
	 * @param list<int> $cardIds
	 * @return list<array<string,mixed>>
	 */
	private function buildContactsFromIndexedCardIds(array $cardIds): array {
		if ($cardIds === []) {
			return [];
		}

		$cardsTable = $this->buildDbTableName('cards');
		$placeholders = implode(', ', array_fill(0, count($cardIds), '?'));
		$sql = 'SELECT id, addressbookid, uri, carddata FROM ' . $cardsTable . ' WHERE id IN (' . $placeholders . ')';
		$result = $this->db->executeQuery($sql, $cardIds);
		$cardsById = [];
		while ($row = $result->fetch()) {
			$cardId = (int)($row['id'] ?? 0);
			if ($cardId <= 0) {
				continue;
			}

			$cardData = $row['carddata'] ?? '';
			if (is_resource($cardData)) {
				$cardData = stream_get_contents($cardData) ?: '';
			}

			$cardsById[$cardId] = [
				'id' => $cardId,
				'addressbookid' => (int)($row['addressbookid'] ?? 0),
				'uri' => (string)($row['uri'] ?? ''),
				'carddata' => is_string($cardData) ? $cardData : '',
			];
		}

		$contacts = [];
		foreach ($cardIds as $cardId) {
			$card = $cardsById[$cardId] ?? null;
			if ($card === null) {
				continue;
			}

			$contacts = array_merge(
				$contacts,
				$this->collectTeam4AllContactsFromCards([$card], (int)$card['addressbookid'])
			);
		}

		return $contacts;
	}

	/**
	 * Search paging normally contains only cards matching the entered term. Add
	 * every contact with the same ORG and the matching company card so a search
	 * hit expands to the complete group represented by its team leader.
	 *
	 * @param list<array<string,mixed>> $contacts
	 * @param list<int> $readableAddressBookIds
	 * @return list<array<string,mixed>>
	 */
	private function includeMatchingCompanyContactsForPagedCompanies(array $contacts, array $readableAddressBookIds): array {
		$companyLabelsByKey = [];
		$knownContacts = [];
		foreach ($contacts as $contact) {
			$identity = $this->getContactIdentityKey($contact);
			if ($identity !== '') {
				$knownContacts[$identity] = true;
			}
			foreach (($contact['companies'] ?? []) as $company) {
				$company = trim((string)$company);
				if ($company !== '') {
					$companyLabelsByKey[$this->buildCompanyKey($company)] = $company;
				}
			}
		}
		if ($companyLabelsByKey === [] || $readableAddressBookIds === []) {
			return $contacts;
		}

		$cardsTable = $this->buildDbTableName('cards');
		$propertiesTable = $this->buildDbTableName('cards_properties');
		$bookPlaceholders = implode(', ', array_fill(0, count($readableAddressBookIds), '?'));
		$companyPlaceholders = implode(', ', array_fill(0, count($companyLabelsByKey), '?'));
		$leaderUidPlaceholders = implode(', ', array_fill(0, count($companyLabelsByKey), '?'));
		$companySearchValues = array_map(
			static fn(string $company): string => mb_strtolower($company),
			array_values($companyLabelsByKey),
		);
		$managedLeaderUids = array_map(
			fn(string $company): string => $this->buildGroupLeaderContactUid($company),
			array_values($companyLabelsByKey),
		);
		$result = $this->db->executeQuery(
			'SELECT DISTINCT c.id, c.addressbookid, c.uri, c.carddata FROM ' . $cardsTable . ' c'
			. ' INNER JOIN ' . $propertiesTable . ' p ON p.cardid = c.id'
			. ' WHERE c.addressbookid IN (' . $bookPlaceholders . ')'
			. ' AND ((p.name = ? AND LOWER(TRIM(p.value)) IN (' . $companyPlaceholders . '))'
			. ' OR (p.name = ? AND LOWER(TRIM(p.value)) IN (' . $companyPlaceholders . '))'
			. ' OR (p.name = ? AND p.value IN (' . $leaderUidPlaceholders . ')))',
			array_merge($readableAddressBookIds, ['FN'], $companySearchValues, ['ORG'], $companySearchValues, ['UID'], $managedLeaderUids),
		);

		while ($card = $result->fetch()) {
			$cardData = $card['carddata'] ?? '';
			if (is_resource($cardData)) {
				$cardData = stream_get_contents($cardData) ?: '';
			}
			$card['carddata'] = is_string($cardData) ? $cardData : '';
			$addressBookId = (int)($card['addressbookid'] ?? 0);
			foreach ($this->collectTeam4AllContactsFromCards([$card], $addressBookId) as $candidate) {
				$candidateNames = array_values(array_unique(array_filter([
					trim((string)($candidate['rawName'] ?? '')),
					trim((string)($candidate['name'] ?? '')),
				], static fn(string $name): bool => $name !== '')));
				$matchesCompany = false;
				foreach ($companyLabelsByKey as $companyKey => $company) {
					foreach (($candidate['companies'] ?? []) as $candidateCompany) {
						if ($this->buildCompanyKey((string)$candidateCompany) === $companyKey) {
							$matchesCompany = true;
							break;
						}
					}
					$nameMatches = false;
					if (!$matchesCompany) {
						foreach ($candidateNames as $candidateName) {
							if ($this->buildCompanyKey($candidateName) === $companyKey) {
								$nameMatches = true;
								break;
							}
						}
					}
					if ($matchesCompany || $nameMatches || $this->isManagedGroupLeaderContact($candidate, $company)) {
						$matchesCompany = true;
						break;
					}
				}
				$identity = $this->getContactIdentityKey($candidate);
				if (!$matchesCompany || $identity === '' || isset($knownContacts[$identity])) {
					continue;
				}
				$knownContacts[$identity] = true;
				$contacts[] = $candidate;
			}
		}

		return $contacts;
	}

	/**
	 * A company can span several indexed pages. Include its explicitly assigned
	 * leader on every affected page so the hierarchy is correct before scrolling.
	 *
	 * @param list<array<string,mixed>> $contacts
	 * @param list<int> $readableAddressBookIds
	 * @return list<array<string,mixed>>
	 */
	private function includeManualLeadersForPagedCompanies(array $contacts, array $readableAddressBookIds): array {
		$companyKeys = [];
		$knownContacts = [];
		foreach ($contacts as $contact) {
			$knownContacts[$this->getContactIdentityKey($contact)] = true;
			foreach (($contact['companies'] ?? []) as $company) {
				$companyKeys[$this->buildCompanyKey((string)$company)] = true;
			}
		}
		if ($companyKeys === [] || $readableAddressBookIds === []) {
			return $contacts;
		}

		foreach ($this->teamLeaderAssignmentMapper->findAllAssignments() as $assignment) {
			if (!isset($companyKeys[$assignment->getCompanyKey()])) {
				continue;
			}
			$card = $this->findAssignedLeaderCard($assignment, $readableAddressBookIds);
			if ($card === null) {
				continue;
			}
			$candidates = $this->collectTeam4AllContactsFromCards([$card], (int)$card['addressbookid']);
			foreach ($candidates as $candidate) {
				$candidateBelongsToCompany = false;
				foreach (($candidate['companies'] ?? []) as $company) {
					if ($this->buildCompanyKey((string)$company) === $assignment->getCompanyKey()) {
						$candidateBelongsToCompany = true;
						break;
					}
				}
				$identity = $this->getContactIdentityKey($candidate);
				if (!$candidateBelongsToCompany || $identity === '' || isset($knownContacts[$identity])) {
					continue;
				}
				$knownContacts[$identity] = true;
				$contacts[] = $candidate;
			}
		}

		return $contacts;
	}

	/**
	 * @param list<int> $readableAddressBookIds
	 * @return array<string,mixed>|null
	 */
	private function findAssignedLeaderCard(TeamLeaderAssignment $assignment, array $readableAddressBookIds): ?array {
		$cardsTable = $this->buildDbTableName('cards');
		$propertiesTable = $this->buildDbTableName('cards_properties');
		$card = null;
		if (in_array($assignment->getAddressBookId(), $readableAddressBookIds, true) && trim($assignment->getContactUri()) !== '') {
			$result = $this->db->executeQuery(
				'SELECT id, addressbookid, uri, carddata FROM ' . $cardsTable . ' WHERE addressbookid = ? AND uri = ?',
				[$assignment->getAddressBookId(), $assignment->getContactUri()],
			);
			$card = $result->fetch() ?: null;
		}

		$contactUid = trim((string)$assignment->getContactUid());
		if ($card === null && $contactUid !== '') {
			$placeholders = implode(', ', array_fill(0, count($readableAddressBookIds), '?'));
			$result = $this->db->executeQuery(
				'SELECT c.id, c.addressbookid, c.uri, c.carddata FROM ' . $cardsTable . ' c'
				. ' INNER JOIN ' . $propertiesTable . ' p ON p.cardid = c.id'
				. ' WHERE c.addressbookid IN (' . $placeholders . ') AND p.name = ? AND p.value = ?',
				array_merge($readableAddressBookIds, ['UID', $contactUid]),
			);
			$card = $result->fetch() ?: null;
		}
		if (!is_array($card)) {
			return null;
		}

		$cardData = $card['carddata'] ?? '';
		if (is_resource($cardData)) {
			$cardData = stream_get_contents($cardData) ?: '';
		}
		$card['carddata'] = is_string($cardData) ? $cardData : '';
		$card['addressbookid'] = (int)($card['addressbookid'] ?? 0);
		return $card;
	}

	/**
	 * @param list<array<string,mixed>> $groupEntries
	 * @param list<string> $filterGroups
	 * @return list<array<string,mixed>>
	 */
	private function filterContactGroupEntries(array $groupEntries, string $search, array $filterGroups): array {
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
	 * @param array<string,mixed> $contact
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
	 * @param list<array<string,mixed>> $groupEntries
	 */
	private function countContactsInGroupEntries(array $groupEntries): int {
		$count = 0;
		foreach ($groupEntries as $entry) {
			if (($entry['type'] ?? '') === 'person' && is_array($entry['person'] ?? null)) {
				$count++;
				continue;
			}

			$count += (is_array($entry['leader'] ?? null) ? 1 : 0)
				+ count(array_filter((array)($entry['members'] ?? []), static fn(mixed $member): bool => is_array($member)));
		}

		return $count;
	}

	/**
	 * @param list<array<string,mixed>> $groupEntries
	 * @return list<array<string,mixed>>
	 */
	private function sliceContactGroupEntries(array $groupEntries, int $offset, int $limit): array {
		$offset = max(0, $offset);
		$limit = max(1, $limit);
		$seen = 0;
		$included = 0;
		$page = [];

		foreach ($groupEntries as $entry) {
			$entryCount = 0;
			if (($entry['type'] ?? '') === 'person' && is_array($entry['person'] ?? null)) {
				$entryCount = 1;
			} else {
				$entryCount = (is_array($entry['leader'] ?? null) ? 1 : 0)
					+ count(array_filter((array)($entry['members'] ?? []), static fn(mixed $member): bool => is_array($member)));
			}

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

	private function getTeam4AllContactGroupsForUser(IUser $user): array {
		$cardDavBackend = $this->resolveCardDavBackend();
		if ($cardDavBackend === null) {
			return [];
		}

		$addressBooks = $this->addressBookAccessService->getReadableAddressBooksForUser($cardDavBackend, $user);
		if ($addressBooks === []) {
			return [];
		}

		$currentPrincipalUri = 'principals/users/' . $user->getUID();
		$targetAddressBook = $this->resolveProvisioningAddressBook($cardDavBackend, $currentPrincipalUri);
		$contacts = [];

		foreach ($addressBooks as $addressBook) {
			$addressBookId = (int)$addressBook['id'];
			$cards = $cardDavBackend->getCards($addressBookId);
			$bookContacts = $this->collectTeam4AllContactsFromCards($cards, $addressBookId);
			$contacts = array_merge($contacts, $bookContacts);
		}

		if ($targetAddressBook !== null && isset($targetAddressBook['id'])) {
			$createdLeader = $this->ensureMissingGroupLeaderContacts(
				$cardDavBackend,
				(int)$targetAddressBook['id'],
				$contacts,
			);
			if ($createdLeader) {
				$contacts = [];
				foreach ($addressBooks as $addressBook) {
					$addressBookId = (int)$addressBook['id'];
					$cards = $cardDavBackend->getCards($addressBookId);
					$contacts = array_merge($contacts, $this->collectTeam4AllContactsFromCards($cards, $addressBookId));
				}
			}
		}

		return $this->groupContactsByCompany($contacts);
	}

	/**
	 * @return list<array{id: string, label: string}>
	 */
	public function getMovableAddressBookOptions(): array {
		$cardDavBackend = $this->resolveCardDavBackend();
		if ($cardDavBackend === null) {
			return [];
		}

		$currentUser = $this->groupProvisioningService->getCurrentUser();
		if (!$currentUser instanceof IUser) {
			return [];
		}

		$principalUri = 'principals/users/' . $currentUser->getUID();
		$addressBooks = $this->addressBookAccessService->getAddressBooksForPrincipal($cardDavBackend, $principalUri);
		$options = [];

		foreach ($addressBooks as $addressBook) {
			$addressBookId = (int)($addressBook['id'] ?? 0);
			if ($addressBookId <= 0) {
				continue;
			}

			$options[] = [
				'id' => (string)$addressBookId,
				'label' => $this->addressBookAccessService->getDisplayName($addressBook),
			];
		}

		usort($options, static fn(array $left, array $right): int => strcasecmp($left['label'], $right['label']));

		return $options;
	}

	/** @return array{saved:bool,removed:bool,message:string} */
	public function setManualTeamLeader(string $company, string $uid, string $uri, int $addressBookId): array {
		$company = trim($company);
		$uid = trim($uid);
		$uri = trim($uri);
		if ($company === '' || $addressBookId <= 0 || ($uid === '' && $uri === '')) {
			return ['saved' => false, 'removed' => false, 'message' => 'Gruppe oder Kontakt ist unvollständig.'];
		}

		$cardDavBackend = $this->resolveCardDavBackend();
		$groupEntry = $cardDavBackend !== null ? $this->findGroupEntryForCurrentUser($cardDavBackend, $company) : null;
		$contact = is_array($groupEntry) ? $this->findContactInGroupEntry($groupEntry, $uid, $uri, $addressBookId) : null;
		if (!is_array($contact)) {
			return ['saved' => false, 'removed' => false, 'message' => 'Der Kontakt gehört nicht zur ausgewählten Team4All-Gruppe.'];
		}

		$companyKey = $this->buildCompanyKey($company);
		$assignment = $this->teamLeaderAssignmentMapper->findOneByCompanyKey($companyKey) ?? new TeamLeaderAssignment();
		$now = new DateTime('now', new DateTimeZone('UTC'));
		if ($assignment->getId() === null) {
			$assignment->setCompanyKey($companyKey);
			$assignment->setCreatedBy((string)($this->groupProvisioningService->getCurrentUser()?->getUID() ?? ''));
			$assignment->setCreatedAt(clone $now);
		}
		$assignment->setCompanyLabel($company);
		$assignment->setContactUid(trim((string)($contact['uid'] ?? '')) ?: null);
		$assignment->setContactUri(trim((string)($contact['uri'] ?? $uri)));
		$assignment->setAddressBookId((int)($contact['addressBookId'] ?? $addressBookId));
		$assignment->setUpdatedAt($now);
		$assignment->getId() === null
			? $this->teamLeaderAssignmentMapper->insert($assignment)
			: $this->teamLeaderAssignmentMapper->update($assignment);

		return ['saved' => true, 'removed' => false, 'message' => 'Der Teamleader wurde festgelegt.'];
	}

	/** @return array{saved:bool,removed:bool,message:string} */
	public function clearManualTeamLeader(string $company): array {
		$company = trim($company);
		$assignment = $company !== '' ? $this->teamLeaderAssignmentMapper->findOneByCompanyKey($this->buildCompanyKey($company)) : null;
		if (!$assignment instanceof TeamLeaderAssignment) {
			return ['saved' => true, 'removed' => false, 'message' => 'Für diese Gruppe besteht keine manuelle Teamleader-Zuordnung.'];
		}
		$this->teamLeaderAssignmentMapper->delete($assignment);
		return ['saved' => true, 'removed' => true, 'message' => 'Die manuelle Teamleader-Zuordnung wurde aufgehoben.'];
	}

	public function moveGroupToAddressBook(string $company, int $targetAddressBookId): bool {
		$company = trim($company);
		if ($company === '' || $targetAddressBookId <= 0) {
			return false;
		}

		$cardDavBackend = $this->resolveCardDavBackend();
		if ($cardDavBackend === null || !method_exists($cardDavBackend, 'deleteCard')) {
			return false;
		}

		$currentUser = $this->groupProvisioningService->getCurrentUser();
		if (!$currentUser instanceof IUser) {
			return false;
		}

		$principalUri = 'principals/users/' . $currentUser->getUID();
		$availableAddressBooks = $this->addressBookAccessService->getAddressBooksForPrincipal($cardDavBackend, $principalUri);
		$targetAddressBook = $this->findAddressBookById($availableAddressBooks, $targetAddressBookId);
		if ($targetAddressBook === null) {
			return false;
		}

		$groupEntry = $this->findGroupEntryForCurrentUser($cardDavBackend, $company);
		if ($groupEntry === null || ($groupEntry['leader'] ?? null) === null) {
			return false;
		}

		$contactsToMove = $this->getUniqueContactsForGroupEntry($groupEntry);
		if ($contactsToMove === []) {
			return false;
		}

		foreach ($contactsToMove as $contact) {
			if ($this->shouldSkipContactDuringGroupMove($contact, $company)) {
				$this->captureContactSnapshotFromArray($contact, 'group_move_contact_update', [
					'company' => $company,
					'targetAddressBookId' => $targetAddressBookId,
				]);
				$this->removeMovedCompanyFromSkippedContact($cardDavBackend, $contact, $company);
				continue;
			}

			if (!$this->moveContactToAddressBook($cardDavBackend, $contact, $targetAddressBookId, 'group_move_contact_delete_source', [
				'company' => $company,
				'targetAddressBookId' => $targetAddressBookId,
			])) {
				return false;
			}
		}

		return true;
	}

	/**
	 * @return array{filename: string, content: string}|null
	 */
	public function buildGroupVCardDownload(string $company): ?array {
		$company = trim($company);
		if ($company === '') {
			return null;
		}

		$cardDavBackend = $this->resolveCardDavBackend();
		if ($cardDavBackend === null) {
			return null;
		}

		$groupEntry = $this->findGroupEntryForCurrentUser($cardDavBackend, $company);
		if ($groupEntry === null || ($groupEntry['leader'] ?? null) === null) {
			return null;
		}

		$serializedCards = [];
		foreach ($this->getUniqueContactsForGroupEntry($groupEntry) as $contact) {
			$match = $this->findReadableCard(
				$cardDavBackend,
				trim((string)($contact['uid'] ?? '')),
				trim((string)($contact['uri'] ?? '')),
				(int)($contact['addressBookId'] ?? 0),
			);
			if ($match === null || !isset($match['card']['carddata']) || !is_string($match['card']['carddata'])) {
				continue;
			}

			$serializedCards[] = trim($match['card']['carddata']);
		}

		if ($serializedCards === []) {
			return null;
		}

		return [
			'filename' => $this->buildGroupVCardFilename($company),
			'content' => implode("\r\n", $serializedCards) . "\r\n",
		];
	}

	public function moveContactWithinGroup(
		string $company,
		string $uid,
		string $uri,
		int $addressBookId,
		int $targetAddressBookId,
	): bool {
		$company = trim($company);
		$uid = trim($uid);
		$uri = trim($uri);
		if ($company === '' || $targetAddressBookId <= 0 || ($uid === '' && $uri === '')) {
			return false;
		}

		$cardDavBackend = $this->resolveCardDavBackend();
		if ($cardDavBackend === null || !method_exists($cardDavBackend, 'deleteCard')) {
			return false;
		}

		$currentUser = $this->groupProvisioningService->getCurrentUser();
		if (!$currentUser instanceof IUser) {
			return false;
		}

		$principalUri = 'principals/users/' . $currentUser->getUID();
		$availableAddressBooks = $this->addressBookAccessService->getAddressBooksForPrincipal($cardDavBackend, $principalUri);
		$targetAddressBook = $this->findAddressBookById($availableAddressBooks, $targetAddressBookId);
		if ($targetAddressBook === null) {
			return false;
		}

		$groupEntry = $this->findGroupEntryForCurrentUser($cardDavBackend, $company);
		if ($groupEntry === null) {
			return false;
		}

		$contact = $this->findContactInGroupEntry($groupEntry, $uid, $uri, $addressBookId);
		if ($contact === null) {
			return false;
		}

		if ($this->shouldSkipContactDuringGroupMove($contact, $company)) {
			$this->captureContactSnapshotFromArray($contact, 'contact_move_update', [
				'company' => $company,
				'targetAddressBookId' => $targetAddressBookId,
			]);
			$this->removeMovedCompanyFromSkippedContact($cardDavBackend, $contact, $company);

			return true;
		}

		return $this->moveContactToAddressBook($cardDavBackend, $contact, $targetAddressBookId, 'contact_move_delete_source', [
			'company' => $company,
			'targetAddressBookId' => $targetAddressBookId,
		]);
	}

	public function mergeContacts(
		string $sourceUid,
		string $sourceUri,
		int $sourceAddressBookId,
		string $targetUid,
		string $targetUri,
		int $targetAddressBookId,
	): bool {
		$sourceUid = trim($sourceUid);
		$sourceUri = trim($sourceUri);
		$targetUid = trim($targetUid);
		$targetUri = trim($targetUri);
		if (($sourceUid === '' && $sourceUri === '') || ($targetUid === '' && $targetUri === '')) {
			return false;
		}

		if (
			$sourceUid !== '' && $targetUid !== '' && $sourceUid === $targetUid
			|| $sourceUri !== '' && $targetUri !== '' && $sourceUri === $targetUri
		) {
			return false;
		}

		$cardDavBackend = $this->resolveCardDavBackend();
		if ($cardDavBackend === null || !method_exists($cardDavBackend, 'deleteCard') || !method_exists($cardDavBackend, 'updateCard')) {
			return false;
		}

		$sourceMatch = $this->findReadableCard($cardDavBackend, $sourceUid, $sourceUri, $sourceAddressBookId);
		$targetMatch = $this->findReadableCard($cardDavBackend, $targetUid, $targetUri, $targetAddressBookId);
		if ($sourceMatch === null || $targetMatch === null) {
			return false;
		}

		$sourceBookId = (int)($sourceMatch['addressBook']['id'] ?? 0);
		$sourceCardUri = (string)($sourceMatch['card']['uri'] ?? '');
		$targetBookId = (int)($targetMatch['addressBook']['id'] ?? 0);
		$targetCardUri = (string)($targetMatch['card']['uri'] ?? '');
		if ($sourceBookId <= 0 || $targetBookId <= 0 || $sourceCardUri === '' || $targetCardUri === '') {
			return false;
		}

		if ($sourceBookId === $targetBookId && $sourceCardUri === $targetCardUri) {
			return false;
		}

		$mergedUids = null;
		$result = $this->withLockedCardRows(
			[
				['addressBookId' => $sourceBookId, 'uri' => $sourceCardUri],
				['addressBookId' => $targetBookId, 'uri' => $targetCardUri],
			],
			function () use (
				$cardDavBackend,
				$sourceBookId,
				$sourceCardUri,
				$targetBookId,
				$targetCardUri,
				&$mergedUids,
			): ?bool {
				// Re-read both cards after acquiring the row locks. This makes
				// concurrently synchronized categories part of the merge base.
				$sourceMatch = $this->findReadableCard($cardDavBackend, '', $sourceCardUri, $sourceBookId);
				$targetMatch = $this->findReadableCard($cardDavBackend, '', $targetCardUri, $targetBookId);
				if ($sourceMatch === null || $targetMatch === null) {
					return null;
				}

				$sourceVCard = $sourceMatch['vCard'];
				$targetVCard = $targetMatch['vCard'];
				$currentSourceUid = isset($sourceVCard->UID) ? trim((string)$sourceVCard->UID->getValue()) : '';
				$currentTargetUid = isset($targetVCard->UID) ? trim((string)$targetVCard->UID->getValue()) : '';

				$this->contactTrashService->captureContactSnapshot(
					$currentSourceUid,
					$sourceCardUri,
					$sourceBookId,
					'merge_source_delete',
					[
						'targetUid' => $currentTargetUid,
						'targetUri' => $targetCardUri,
						'targetAddressBookId' => $targetBookId,
					],
					(string)($sourceMatch['card']['carddata'] ?? ''),
				);
				$this->contactTrashService->captureContactSnapshot(
					$currentTargetUid,
					$targetCardUri,
					$targetBookId,
					'merge_target_update',
					[
						'sourceUid' => $currentSourceUid,
						'sourceUri' => $sourceCardUri,
						'sourceAddressBookId' => $sourceBookId,
					],
					(string)($targetMatch['card']['carddata'] ?? ''),
				);

				$this->mergeContactCardData($targetVCard, $sourceVCard);
				$cardDavBackend->updateCard($targetBookId, $targetCardUri, $targetVCard->serialize());
				$cardDavBackend->deleteCard($sourceBookId, $sourceCardUri);
				$mergedUids = ['source' => $currentSourceUid, 'target' => $currentTargetUid];

				return true;
			},
		);

		if ($result !== true) {
			return false;
		}

		if (is_array($mergedUids) && $mergedUids['source'] !== '' && $mergedUids['target'] !== '') {
			try {
				$this->eventDispatcher->dispatchTyped(new ContactMergedEvent($mergedUids['source'], $mergedUids['target']));
			} catch (Throwable $exception) {
				$this->logger->warning('Contact merge succeeded, but dependent apps could not update their UID references.', [
					'exception' => $exception,
					'sourceUid' => $mergedUids['source'],
					'targetUid' => $mergedUids['target'],
				]);
			}
		}

		return true;
	}

	/**
	 * @return array{filename: string, content: string}|null
	 */
	public function buildContactVCardDownload(string $uid, string $uri, int $addressBookId): ?array {
		$uid = trim($uid);
		$uri = trim($uri);
		if ($uid === '' && $uri === '') {
			return null;
		}

		$cardDavBackend = $this->resolveCardDavBackend();
		if ($cardDavBackend === null) {
			return null;
		}

		$match = $this->findReadableCard($cardDavBackend, $uid, $uri, $addressBookId);
		if ($match === null || !isset($match['card']['carddata']) || !is_string($match['card']['carddata'])) {
			return null;
		}

		$contact = $this->buildContactDataFromCard(
			$match['vCard'],
			(string)($match['card']['uri'] ?? $uri),
			(int)$match['addressBook']['id'],
		);

		return [
			'filename' => $this->buildContactVCardFilename((string)($contact['name'] ?? 'kontakt')),
			'content' => trim($match['card']['carddata']) . "\r\n",
		];
	}

	public function getContactByUri(string $uri, int $addressBookId = 0): ?array {
		$uri = trim($uri);
		if ($uri === '') {
			return null;
		}

		$cardDavBackend = $this->resolveCardDavBackend();
		if ($cardDavBackend === null) {
			return null;
		}

		$match = $this->findReadableCard($cardDavBackend, '', $uri, $addressBookId);
		if ($match === null) {
			return null;
		}

		return $this->buildContactDataFromCard(
			$match['vCard'],
			(string)($match['card']['uri'] ?? ''),
			(int)$match['addressBook']['id'],
		);
	}

	public function getContactByUid(string $uid, int $addressBookId = 0): ?array {
		$uid = trim($uid);
		if ($uid === '') {
			return null;
		}

		$cardDavBackend = $this->resolveCardDavBackend();
		if ($cardDavBackend === null) {
			return null;
		}

		$match = $this->findReadableCard($cardDavBackend, $uid, '', $addressBookId);
		if ($match === null) {
			return null;
		}

		return $this->buildContactDataFromCard(
			$match['vCard'],
			(string)($match['card']['uri'] ?? ''),
			(int)$match['addressBook']['id'],
		);
	}

	public function deleteContact(string $uid = '', string $uri = '', int $addressBookId = 0): bool {
		$uid = trim($uid);
		$uri = trim($uri);
		if ($uid === '' && $uri === '') {
			return false;
		}

		$cardDavBackend = $this->resolveCardDavBackend();
		if ($cardDavBackend === null || !method_exists($cardDavBackend, 'deleteCard')) {
			return false;
		}

		$match = $this->findReadableCard($cardDavBackend, $uid, $uri, $addressBookId);
		if ($match === null && $addressBookId > 0) {
			$match = $this->findReadableCard($cardDavBackend, $uid, $uri, 0);
		}
		if ($match === null) {
			return false;
		}

		$resolvedBookId = (int)($match['addressBook']['id'] ?? 0);
		$resolvedUri = trim((string)($match['card']['uri'] ?? $uri));
		$resolvedUid = isset($match['vCard']->UID) ? trim((string)$match['vCard']->UID->getValue()) : $uid;
		if ($resolvedBookId <= 0 || $resolvedUri === '') {
			return false;
		}

		try {
			$this->contactTrashService->captureContactSnapshot(
				$resolvedUid,
				$resolvedUri,
				$resolvedBookId,
				'contact_delete',
			);
			$cardDavBackend->deleteCard($resolvedBookId, $resolvedUri);
		} catch (Throwable $exception) {
			$this->logger->warning('Team4All contact delete failed.', [
				'exception' => $exception,
				'uid' => $resolvedUid,
				'uri' => $resolvedUri,
				'addressBookId' => $resolvedBookId,
			]);
			return false;
		}

		return true;
	}

	/**
	 * @return array{deleted:bool,deletedCount:int,deletedContactUids:list<string>,message:string}
	 */
	public function deleteGroupWithMembers(
		string $company = '',
		string $leaderUid = '',
		string $leaderUri = '',
		int $leaderAddressBookId = 0,
	): array {
		$company = trim($company);
		$leaderUid = trim($leaderUid);
		$leaderUri = trim($leaderUri);
		if ($company === '' && $leaderUid === '' && $leaderUri === '') {
			return [
				'deleted' => false,
				'deletedCount' => 0,
				'deletedContactUids' => [],
				'message' => 'Teamleader konnte nicht aufgelöst werden.',
			];
		}

		$cardDavBackend = $this->resolveCardDavBackend();
		if ($cardDavBackend === null || !method_exists($cardDavBackend, 'deleteCard')) {
			return [
				'deleted' => false,
				'deletedCount' => 0,
				'deletedContactUids' => [],
				'message' => 'CardDAV-Backend ist nicht verfügbar.',
			];
		}

		$groupEntry = $company !== ''
			? $this->findGroupEntryForCurrentUser($cardDavBackend, $company)
			: null;
		if ($groupEntry === null) {
			$groupEntry = $this->findGroupEntryForLeaderForCurrentUser(
				$cardDavBackend,
				$leaderUid,
				$leaderUri,
				$leaderAddressBookId,
			);
		}

		$leader = is_array($groupEntry['leader'] ?? null) ? $groupEntry['leader'] : null;
		if ($groupEntry === null || $leader === null) {
			return [
				'deleted' => false,
				'deletedCount' => 0,
				'deletedContactUids' => [],
				'message' => 'Teamleader-Gruppe wurde nicht gefunden.',
			];
		}

		$resolvedLeaderUid = trim((string)($leader['uid'] ?? ''));
		$resolvedLeaderUri = trim((string)($leader['uri'] ?? ''));
		$resolvedLeaderAddressBookId = (int)($leader['addressBookId'] ?? 0);
		if (
			($leaderUid !== '' && $resolvedLeaderUid !== $leaderUid)
			|| ($leaderUri !== '' && $resolvedLeaderUri !== $leaderUri)
			|| ($leaderAddressBookId > 0 && $resolvedLeaderAddressBookId !== $leaderAddressBookId)
		) {
			return [
				'deleted' => false,
				'deletedCount' => 0,
				'deletedContactUids' => [],
				'message' => 'Teamleader-Zuordnung ist nicht eindeutig.',
			];
		}

		$contactsToDelete = $this->getUniqueContactsForGroupEntry($groupEntry);
		if ($contactsToDelete === []) {
			return [
				'deleted' => false,
				'deletedCount' => 0,
				'deletedContactUids' => [],
				'message' => 'Keine Kontakte für die Teamleader-Gruppe gefunden.',
			];
		}

		$groupLabel = $company !== '' ? $company : trim((string)($groupEntry['company'] ?? ''));
		if ($groupLabel === '') {
			$groupLabel = trim((string)($leader['name'] ?? '')) ?: 'Teamleader-Gruppe';
		}

		$snapshotEntryId = $this->contactTrashService->captureGroupDeleteSnapshot(
			$contactsToDelete,
			$groupLabel,
			[
				'company' => $groupLabel,
				'leaderUid' => $resolvedLeaderUid,
				'leaderUri' => $resolvedLeaderUri,
				'leaderAddressBookId' => $resolvedLeaderAddressBookId,
			],
		);
		if ($snapshotEntryId === null) {
			return [
				'deleted' => false,
				'deletedCount' => 0,
				'deletedContactUids' => [],
				'message' => 'Papierkorb-Snapshot für die Gruppenlöschung konnte nicht erstellt werden.',
			];
		}

		$targets = [];
		$seen = [];
		foreach ($contactsToDelete as $contact) {
			$contactUid = trim((string)($contact['uid'] ?? ''));
			$contactUri = trim((string)($contact['uri'] ?? ''));
			$contactAddressBookId = (int)($contact['addressBookId'] ?? 0);
			if ($contactUid === '' && $contactUri === '') {
				continue;
			}

			$match = $this->findReadableCard($cardDavBackend, $contactUid, $contactUri, $contactAddressBookId);
			if ($match === null && $contactAddressBookId > 0) {
				$match = $this->findReadableCard($cardDavBackend, $contactUid, $contactUri, 0);
			}
			if ($match === null) {
				return [
					'deleted' => false,
					'deletedCount' => 0,
					'deletedContactUids' => [],
					'message' => 'Nicht alle Kontakte der Teamleader-Gruppe konnten aufgelöst werden.',
				];
			}

			$resolvedBookId = (int)($match['addressBook']['id'] ?? 0);
			$resolvedUri = trim((string)($match['card']['uri'] ?? ''));
			$resolvedUid = isset($match['vCard']->UID) ? trim((string)$match['vCard']->UID->getValue()) : $contactUid;
			if ($resolvedBookId <= 0 || $resolvedUri === '') {
				return [
					'deleted' => false,
					'deletedCount' => 0,
					'deletedContactUids' => [],
					'message' => 'Kontaktdaten für die Löschung sind unvollständig.',
				];
			}

			$key = $resolvedBookId . ':' . $resolvedUri;
			if (isset($seen[$key])) {
				continue;
			}

			$seen[$key] = true;
			$targets[] = [
				'uid' => $resolvedUid,
				'uri' => $resolvedUri,
				'addressBookId' => $resolvedBookId,
			];
		}

		if ($targets === []) {
			return [
				'deleted' => false,
				'deletedCount' => 0,
				'deletedContactUids' => [],
				'message' => 'Keine löschbaren Kontakte gefunden.',
			];
		}

		try {
			foreach ($targets as $target) {
				$cardDavBackend->deleteCard((int)$target['addressBookId'], (string)$target['uri']);
			}
		} catch (Throwable $exception) {
			$this->logger->warning('Team4All group delete failed.', [
				'exception' => $exception,
				'company' => $groupLabel,
				'leaderUid' => $resolvedLeaderUid,
				'snapshotEntryId' => $snapshotEntryId,
			]);
			return [
				'deleted' => false,
				'deletedCount' => 0,
				'deletedContactUids' => [],
				'message' => 'Teamleader-Gruppe konnte nicht vollständig gelöscht werden.',
			];
		}

		$deletedContactUids = array_values(array_unique(array_filter(
			array_map(
				static fn(array $target): string => trim((string)($target['uid'] ?? '')),
				$targets
			),
			static fn(string $uid): bool => $uid !== ''
		)));

		return [
			'deleted' => true,
			'deletedCount' => count($targets),
			'deletedContactUids' => $deletedContactUids,
			'message' => '',
		];
	}

	public function updateContactNoteByUri(string $uri, string $note, string $uid = '', int $addressBookId = 0): bool {
		$uri = trim($uri);
		$uid = trim($uid);
		if ($uri === '' && $uid === '') {
			return false;
		}

		$cardDavBackend = $this->resolveCardDavBackend();
		if ($cardDavBackend === null) {
			return false;
		}

		$match = $this->findReadableCard($cardDavBackend, $uid, $uri, $addressBookId);
		if ($match === null) {
			return false;
		}

		$resolvedBookId = (int)($match['addressBook']['id'] ?? 0);
		$resolvedUri = trim((string)($match['card']['uri'] ?? ''));
		$result = $this->withLockedCardRows(
			[['addressBookId' => $resolvedBookId, 'uri' => $resolvedUri]],
			function () use ($cardDavBackend, $resolvedBookId, $resolvedUri, $note): ?bool {
				$match = $this->findReadableCard($cardDavBackend, '', $resolvedUri, $resolvedBookId);
				if ($match === null) {
					return null;
				}

				$vCard = $match['vCard'];
				$currentUid = isset($vCard->UID) ? trim((string)$vCard->UID->getValue()) : '';
				$this->contactTrashService->captureContactSnapshot(
					$currentUid,
					$resolvedUri,
					$resolvedBookId,
					'note_update',
					[],
					(string)($match['card']['carddata'] ?? ''),
				);

				while (isset($vCard->NOTE)) {
					unset($vCard->NOTE);
				}
				if (trim($note) !== '') {
					$vCard->add('NOTE', $note);
				}

				$cardDavBackend->updateCard($resolvedBookId, $resolvedUri, $vCard->serialize());

				return true;
			},
		);

		return $result === true;
	}

	public function updateContactDetailsByUri(
		string $uri,
		string $prefix,
		string $firstName,
		string $lastName,
		string $addressType,
		string $streetAddress,
		string $postalCode,
		string $locality,
		string $telephones,
		string $emails,
		string $uid = '',
		int $addressBookId = 0,
	): bool {
		$uri = trim($uri);
		$uid = trim($uid);
		if ($uri === '' && $uid === '') {
			return false;
		}

		$cardDavBackend = $this->resolveCardDavBackend();
		if ($cardDavBackend === null) {
			return false;
		}

		$match = $this->findReadableCard($cardDavBackend, $uid, $uri, $addressBookId);
		if ($match === null) {
			return false;
		}

		$resolvedBookId = (int)($match['addressBook']['id'] ?? 0);
		$resolvedUri = trim((string)($match['card']['uri'] ?? ''));
		$result = $this->withLockedCardRows(
			[['addressBookId' => $resolvedBookId, 'uri' => $resolvedUri]],
			function () use (
				$cardDavBackend,
				$resolvedBookId,
				$resolvedUri,
				$prefix,
				$firstName,
				$lastName,
				$addressType,
				$streetAddress,
				$postalCode,
				$locality,
				$telephones,
				$emails,
			): ?bool {
				$match = $this->findReadableCard($cardDavBackend, '', $resolvedUri, $resolvedBookId);
				if ($match === null) {
					return null;
				}

				$vCard = $match['vCard'];
				$currentUid = isset($vCard->UID) ? trim((string)$vCard->UID->getValue()) : '';
				$this->contactTrashService->captureContactSnapshot(
					$currentUid,
					$resolvedUri,
					$resolvedBookId,
					'contact_update',
					[],
					(string)($match['card']['carddata'] ?? ''),
				);
				$this->applyEditableContactDetails(
					$vCard,
					trim($prefix),
					trim($firstName),
					trim($lastName),
					trim($addressType),
					trim($streetAddress),
					trim($postalCode),
					trim($locality),
					$telephones,
					$emails,
				);

				$cardDavBackend->updateCard($resolvedBookId, $resolvedUri, $vCard->serialize());

				return true;
			},
		);

		return $result === true;
	}

	/**
	 * @return array{saved:bool,alreadyExists:bool,message:string}
	 */
	public function appendEmailToContactByIdentity(string $uid, string $uri, int $addressBookId, string $email): array {
		$uid = trim($uid);
		$uri = trim($uri);
		$email = strtolower(trim($email));
		if (($uid === '' && $uri === '') || !$this->isValidEmailAddress($email)) {
			return [
				'saved' => false,
				'alreadyExists' => false,
				'message' => 'Kontakt oder Mailadresse fehlt.',
			];
		}

		$cardDavBackend = $this->resolveCardDavBackend();
		if ($cardDavBackend === null) {
			return [
				'saved' => false,
				'alreadyExists' => false,
				'message' => 'CardDAV-Backend ist nicht verfügbar.',
			];
		}

		$match = $this->findReadableCard($cardDavBackend, $uid, $uri, $addressBookId);
		if ($match === null) {
			return [
				'saved' => false,
				'alreadyExists' => false,
				'message' => 'Kontakt wurde nicht gefunden.',
			];
		}

		$resolvedBookId = (int)($match['addressBook']['id'] ?? 0);
		$resolvedUri = trim((string)($match['card']['uri'] ?? ''));
		$result = $this->withLockedCardRows(
			[['addressBookId' => $resolvedBookId, 'uri' => $resolvedUri]],
			function () use ($cardDavBackend, $resolvedBookId, $resolvedUri, $email): ?array {
				$match = $this->findReadableCard($cardDavBackend, '', $resolvedUri, $resolvedBookId);
				if ($match === null) {
					return null;
				}

				$vCard = $match['vCard'];
				foreach ($this->extractEmailValues($vCard) as $existingEmail) {
					if (strcasecmp($existingEmail, $email) === 0) {
						return [
							'saved' => false,
							'alreadyExists' => true,
							'message' => '',
						];
					}
				}

				$currentUid = isset($vCard->UID) ? trim((string)$vCard->UID->getValue()) : '';
				$this->contactTrashService->captureContactSnapshot(
					$currentUid,
					$resolvedUri,
					$resolvedBookId,
					'contact_email_append',
					[],
					(string)($match['card']['carddata'] ?? ''),
				);
				$vCard->add('EMAIL', $email, ['TYPE' => 'INTERNET']);
				$cardDavBackend->updateCard($resolvedBookId, $resolvedUri, $vCard->serialize());

				return [
					'saved' => true,
					'alreadyExists' => false,
					'message' => '',
				];
			},
		);

		return is_array($result) ? $result : [
			'saved' => false,
			'alreadyExists' => false,
			'message' => 'Kontakt wurde zwischenzeitlich geändert oder entfernt.',
		];
	}

	/**
	 * Serializes local card mutations with CardDAV writes and re-reads the
	 * affected cards only after the database rows have been locked.
	 *
	 * @template T
	 * @param list<array{addressBookId:int,uri:string}> $cardRows
	 * @param callable():T|null $operation
	 * @return T|null
	 */
	private function withLockedCardRows(array $cardRows, callable $operation): mixed {
		$uniqueRows = [];
		foreach ($cardRows as $cardRow) {
			$addressBookId = (int)($cardRow['addressBookId'] ?? 0);
			$uri = trim((string)($cardRow['uri'] ?? ''));
			if ($addressBookId <= 0 || $uri === '') {
				return null;
			}

			$uniqueRows[$addressBookId . "\0" . $uri] = [
				'addressBookId' => $addressBookId,
				'uri' => $uri,
			];
		}
		ksort($uniqueRows, SORT_STRING);

		$this->db->beginTransaction();
		try {
			foreach ($uniqueRows as $cardRow) {
				$query = $this->db->getQueryBuilder();
				$query->select('id')
					->from('cards')
					->where($query->expr()->eq(
						'addressbookid',
						$query->createNamedParameter($cardRow['addressBookId']),
					))
					->andWhere($query->expr()->eq(
						'uri',
						$query->createNamedParameter($cardRow['uri']),
					))
					->forUpdate();

				if ($query->executeQuery()->fetchOne() === false) {
					$this->db->rollBack();
					return null;
				}
			}

			$result = $operation();
			if ($result === null) {
				$this->db->rollBack();
				return null;
			}

			$this->db->commit();

			return $result;
		} catch (Throwable $exception) {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
			throw $exception;
		}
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
	 * @param list<array<string, mixed>> $addressBooks
	 * @return array<string, mixed>|null
	 */
	private function findAddressBookById(array $addressBooks, int $addressBookId): ?array {
		foreach ($addressBooks as $addressBook) {
			if ((int)($addressBook['id'] ?? 0) === $addressBookId) {
				return $addressBook;
			}
		}

		return null;
	}

	/**
	 * @return array{addressBook: array<string, mixed>, card: array<string, mixed>, vCard: VCard}|null
	 */
	private function findReadableCard(object $cardDavBackend, string $uid = '', string $uri = '', int $addressBookId = 0): ?array {
		$addressBooks = $this->addressBookAccessService->getReadableAddressBooksForCurrentUser($cardDavBackend);
		if ($addressBooks === []) {
			return null;
		}

		foreach ($addressBooks as $addressBook) {
			$currentAddressBookId = (int)$addressBook['id'];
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
				$currentUri = (string)($card['uri'] ?? '');
				$matchesUid = $uid !== '' && $currentUid === $uid;
				$matchesUri = $uri !== '' && $currentUri === $uri;

				if ($uid !== '' && $uri !== '') {
					if (!$matchesUid && !$matchesUri) {
						continue;
					}
				} elseif ($uid !== '') {
					if (!$matchesUid) {
						continue;
					}
				} elseif ($uri !== '') {
					if (!$matchesUri) {
						continue;
					}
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

	/**
	 * @return array<string, mixed>|null
	 */
	private function resolveContactsAddressBook(object $cardDavBackend, string $principalUri): ?array {
		$addressBooks = $cardDavBackend->getUsersOwnAddressBooks($principalUri);
		if (!empty($addressBooks)) {
			foreach ($addressBooks as $addressBook) {
				if (($addressBook['uri'] ?? null) === self::DEFAULT_ADDRESSBOOK_URI) {
					return $addressBook;
				}
			}
		}

		$addressBookId = $cardDavBackend->createAddressBook(
			$principalUri,
			self::DEFAULT_ADDRESSBOOK_URI,
			[
				'{DAV:}displayname' => 'Kontakte',
			],
		);

		$this->logger->info('Created default contacts address book for Team4All contact group provisioning.', [
			'principalUri' => $principalUri,
			'addressBookId' => (int)$addressBookId,
		]);

		return $cardDavBackend->getAddressBookById((int)$addressBookId);
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private function resolveProvisioningAddressBook(object $cardDavBackend, string $principalUri): ?array {
		$userUid = '';
		if (preg_match('#principals/users/([^/]+)$#', $principalUri, $matches) === 1) {
			$userUid = $matches[1];
		}

		$selectedIdentity = $this->addressBookSelectionService->getDefaultAddressBookId($userUid);
		if ($selectedIdentity !== '') {
			$addressBooks = $this->addressBookAccessService->getAddressBooksForPrincipal($cardDavBackend, $principalUri);
			$selectedAddressBook = $this->addressBookAccessService->findAddressBookByIdentity($addressBooks, $selectedIdentity);
			if ($selectedAddressBook !== null) {
				return $selectedAddressBook;
			}
		}

		return $this->resolveContactsAddressBook($cardDavBackend, $principalUri);
	}

	/**
	 * @param array<int, array<string, mixed>> $cards
	 * @return array<string, mixed>|null
	 */
	private function findMatchingCard(array $cards, IUser $user, string $managedUid): ?array {
		$emailAddress = strtolower((string)$user->getEMailAddress());

		foreach ($cards as $card) {
			if (!isset($card['carddata']) || !is_string($card['carddata'])) {
				continue;
			}

			$vCard = $this->parseVCard($card['carddata']);
			if (!$vCard instanceof VCard) {
				continue;
			}

			$currentUid = isset($vCard->UID) ? trim((string)$vCard->UID->getValue()) : '';
			if ($currentUid === $managedUid) {
				return $card;
			}

			if ($emailAddress === '') {
				continue;
			}

			foreach ($vCard->select('EMAIL') as $emailProperty) {
				$currentEmail = strtolower(trim((string)$emailProperty->getValue()));
				if ($currentEmail !== '' && $currentEmail === $emailAddress) {
					return $card;
				}
			}
		}

		return null;
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private function findGroupEntryForCurrentUser(object $cardDavBackend, string $company): ?array {
		$addressBooks = $this->addressBookAccessService->getReadableAddressBooksForCurrentUser($cardDavBackend);
		if ($addressBooks === []) {
			return null;
		}

		$contacts = [];
		foreach ($addressBooks as $addressBook) {
			$addressBookId = (int)$addressBook['id'];
			$cards = $cardDavBackend->getCards($addressBookId);
			$contacts = array_merge($contacts, $this->collectTeam4AllContactsFromCards($cards, $addressBookId));
		}

		foreach ($this->groupContactsByCompany($contacts) as $entry) {
			if (($entry['type'] ?? '') === 'group' && (string)($entry['company'] ?? '') === $company) {
				return $entry;
			}
		}

		return null;
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private function findGroupEntryForLeaderForCurrentUser(
		object $cardDavBackend,
		string $leaderUid,
		string $leaderUri,
		int $leaderAddressBookId,
	): ?array {
		$leaderUid = trim($leaderUid);
		$leaderUri = trim($leaderUri);
		if ($leaderUid === '' && $leaderUri === '') {
			return null;
		}

		$addressBooks = $this->addressBookAccessService->getReadableAddressBooksForCurrentUser($cardDavBackend);
		if ($addressBooks === []) {
			return null;
		}

		$contacts = [];
		foreach ($addressBooks as $addressBook) {
			$addressBookId = (int)$addressBook['id'];
			$cards = $cardDavBackend->getCards($addressBookId);
			$contacts = array_merge($contacts, $this->collectTeam4AllContactsFromCards($cards, $addressBookId));
		}

		foreach ($this->groupContactsByCompany($contacts) as $entry) {
			if (($entry['type'] ?? '') !== 'group' || !is_array($entry['leader'] ?? null)) {
				continue;
			}

			$entryLeader = $entry['leader'];
			$entryLeaderUid = trim((string)($entryLeader['uid'] ?? ''));
			$entryLeaderUri = trim((string)($entryLeader['uri'] ?? ''));
			$entryLeaderAddressBookId = (int)($entryLeader['addressBookId'] ?? 0);
			if ($leaderAddressBookId > 0 && $entryLeaderAddressBookId !== $leaderAddressBookId) {
				continue;
			}
			if ($leaderUid !== '' && $entryLeaderUid !== $leaderUid) {
				continue;
			}
			if ($leaderUri !== '' && $entryLeaderUri !== $leaderUri) {
				continue;
			}

			return $entry;
		}

		return null;
	}

	/**
	 * @param array<string, mixed> $groupEntry
	 * @return list<array<string, mixed>>
	 */
	private function getUniqueContactsForGroupEntry(array $groupEntry): array {
		$contacts = [];
		$seen = [];

		$groupContacts = [];
		if (isset($groupEntry['leader']) && is_array($groupEntry['leader'])) {
			$groupContacts[] = $groupEntry['leader'];
		}
		if (isset($groupEntry['members']) && is_array($groupEntry['members'])) {
			$groupContacts = array_merge($groupContacts, $groupEntry['members']);
		}

		foreach ($groupContacts as $contact) {
			if (!is_array($contact)) {
				continue;
			}

			$key = (string)($contact['sourceKey'] ?? (($contact['addressBookId'] ?? '') . ':' . ($contact['uri'] ?? '')));
			if ($key === '' || isset($seen[$key])) {
				continue;
			}

			$seen[$key] = true;
			$contacts[] = $contact;
		}

		return $contacts;
	}

	/**
	 * @param array<string, mixed> $groupEntry
	 * @return array<string, mixed>|null
	 */
	private function findContactInGroupEntry(array $groupEntry, string $uid, string $uri, int $addressBookId): ?array {
		foreach ($this->getUniqueContactsForGroupEntry($groupEntry) as $contact) {
			$contactUid = trim((string)($contact['uid'] ?? ''));
			$contactUri = trim((string)($contact['uri'] ?? ''));
			$contactAddressBookId = (int)($contact['addressBookId'] ?? 0);

			if ($addressBookId > 0 && $contactAddressBookId !== $addressBookId) {
				continue;
			}

			if ($uid !== '' && $contactUid === $uid) {
				return $contact;
			}

			if ($uri !== '' && $contactUri === $uri) {
				return $contact;
			}
		}

		return null;
	}

	/**
	 * @param array<string, mixed> $contact
	 */
	private function moveContactToAddressBook(
		object $cardDavBackend,
		array $contact,
		int $targetAddressBookId,
		string $trashAction = 'contact_move_delete_source',
		array $trashContext = [],
	): bool {
		$sourceAddressBookId = (int)($contact['addressBookId'] ?? 0);
		$uri = trim((string)($contact['uri'] ?? ''));
		$uid = trim((string)($contact['uid'] ?? ''));

		if ($sourceAddressBookId <= 0 || $uri === '') {
			return false;
		}

		if ($sourceAddressBookId === $targetAddressBookId) {
			return true;
		}

		$match = $this->findReadableCard($cardDavBackend, $uid, $uri, $sourceAddressBookId);
		if ($match === null || !isset($match['card']['carddata']) || !is_string($match['card']['carddata'])) {
			return false;
		}
		$this->contactTrashService->captureContactSnapshot(
			$uid,
			$uri,
			$sourceAddressBookId,
			$trashAction,
			$trashContext,
		);

		$cardData = $match['card']['carddata'];
		$targetCards = $cardDavBackend->getCards($targetAddressBookId);
		$targetUri = $uri;

		foreach ($targetCards as $targetCard) {
			if (!isset($targetCard['carddata']) || !is_string($targetCard['carddata'])) {
				continue;
			}

			$targetVCard = $this->parseVCard($targetCard['carddata']);
			if (!$targetVCard instanceof VCard) {
				continue;
			}

			$targetCardUid = isset($targetVCard->UID) ? trim((string)$targetVCard->UID->getValue()) : '';
			$targetCardUri = (string)($targetCard['uri'] ?? '');

			if (($uid !== '' && $targetCardUid === $uid) || $targetCardUri === $uri) {
				$cardDavBackend->updateCard($targetAddressBookId, $targetCardUri, $cardData);
				$cardDavBackend->deleteCard($sourceAddressBookId, $uri);

				return true;
			}
		}

		$cardDavBackend->createCard($targetAddressBookId, $targetUri, $cardData);
		$cardDavBackend->deleteCard($sourceAddressBookId, $uri);

		return true;
	}

	/**
	 * @param array<string, mixed> $contact
	 */
	private function shouldSkipContactDuringGroupMove(array $contact, string $company): bool {
		if ($this->isManagedGroupLeaderContact($contact, $company)) {
			return false;
		}

		$companies = array_values(array_filter(
			array_map(
				static fn(mixed $value): string => trim((string)$value),
				is_array($contact['companies'] ?? null) ? $contact['companies'] : []
			),
			static fn(string $value): bool => $value !== ''
		));

		return count($companies) > 1;
	}

	/**
	 * @param array<string, mixed> $contact
	 */
	private function removeMovedCompanyFromSkippedContact(object $cardDavBackend, array $contact, string $company): void {
		$uid = trim((string)($contact['uid'] ?? ''));
		$uri = trim((string)($contact['uri'] ?? ''));
		$addressBookId = (int)($contact['addressBookId'] ?? 0);
		if ($addressBookId <= 0 || ($uid === '' && $uri === '')) {
			return;
		}

		$match = $this->findReadableCard($cardDavBackend, $uid, $uri, $addressBookId);
		if ($match === null) {
			return;
		}

		$vCard = $match['vCard'];
		$remainingCompanies = $this->extractRemainingOrgParts($vCard, $company);

		$this->removeProperties($vCard, 'ORG');
		if ($remainingCompanies !== []) {
			$vCard->add('ORG', implode(' | ', $remainingCompanies));
		}

		$cardDavBackend->updateCard(
			(int)$match['addressBook']['id'],
			(string)($match['card']['uri'] ?? $uri),
			$vCard->serialize(),
		);
	}

	/**
	 * @param array<string, mixed> $contact
	 * @param array<string, mixed> $context
	 */
	private function captureContactSnapshotFromArray(array $contact, string $action, array $context = []): void {
		$this->contactTrashService->captureContactSnapshot(
			trim((string)($contact['uid'] ?? '')),
			trim((string)($contact['uri'] ?? '')),
			(int)($contact['addressBookId'] ?? 0),
			$action,
			$context,
		);
	}

	/**
	 * @return list<string>
	 */
	private function extractRemainingOrgParts(VCard $vCard, string $excludedCompany): array {
		if (!isset($vCard->ORG)) {
			return [];
		}

		$value = $vCard->ORG->getValue();
		$rawCompanies = is_array($value) ? $value : [$value];
		$remainingCompanies = [];

		foreach ($rawCompanies as $rawCompany) {
			foreach ($this->splitCompanyValue((string)$rawCompany) as $companyPart) {
				if ($this->canonicalizeCompanyName($companyPart) === $excludedCompany) {
					continue;
				}

				$cleanedPart = trim($companyPart);
				if ($cleanedPart !== '') {
					$remainingCompanies[] = $cleanedPart;
				}
			}
		}

		return array_values(array_unique($remainingCompanies));
	}

	private function buildGroupVCardFilename(string $company): string {
		$sanitized = preg_replace('/[^[:alnum:]\-_]+/u', '-', trim($company)) ?? 'team4all-group';
		$sanitized = trim($sanitized, '-');

		return ($sanitized !== '' ? $sanitized : 'team4all-group') . '.vcf';
	}

	private function buildContactVCardFilename(string $name): string {
		$sanitized = preg_replace('/[^[:alnum:]\-_]+/u', '-', trim($name)) ?? 'team4all-contact';
		$sanitized = trim($sanitized, '-');

		return ($sanitized !== '' ? $sanitized : 'team4all-contact') . '.vcf';
	}

	private function applyManagedContactData(VCard $vCard, IUser $user, string $managedUid): void {
		$displayName = $user->getDisplayName();
		$emailAddress = trim((string)$user->getEMailAddress());

		$this->setSingleProperty($vCard, 'UID', $managedUid);
		$vCard->FN = $displayName;

		if (!isset($vCard->N)) {
			$vCard->add('N', ['', $displayName, '', '', '']);
		}

		$emailExists = false;
		foreach ($vCard->select('EMAIL') as $emailProperty) {
			$currentEmail = strtolower(trim((string)$emailProperty->getValue()));
			if ($emailAddress !== '' && $currentEmail === strtolower($emailAddress)) {
				$emailExists = true;
				break;
			}
		}
		if ($emailAddress !== '' && !$emailExists) {
			$vCard->add('EMAIL', $emailAddress, ['TYPE' => 'INTERNET']);
		}

		$categories = $this->extractCategories($vCard);
		if (!in_array(self::CONTACT_GROUP_NAME, $categories, true)) {
			$vCard->add('CATEGORIES', self::CONTACT_GROUP_NAME);
		}
	}

	/**
	 * @return list<string>
	 */
	private function extractCategories(VCard $vCard): array {
		$categories = [];

		foreach ($vCard->select('CATEGORIES') as $categoriesProperty) {
			$rawValue = $categoriesProperty->getValue();
			$values = is_array($rawValue) ? $rawValue : explode(',', (string)$rawValue);
			foreach ($values as $value) {
				$value = trim($value);
				if ($value !== '') {
					$categories[] = $value;
				}
			}
		}

		return array_values(array_unique($categories));
	}

	/**
	 * @return list<string>
	 */
	private function extractVisibleContactGroups(VCard $vCard): array {
		return array_values(array_filter(
			$this->extractCategories($vCard),
			static fn(string $category): bool => $category !== self::CONTACT_GROUP_NAME
		));
	}

	private function extractCompany(VCard $vCard): string {
		$companies = $this->extractCompanies($vCard);

		return $companies[0] ?? '';
	}

	private function extractDisplayCompany(VCard $vCard): string {
		if (!isset($vCard->ORG)) {
			return '';
		}

		$value = $vCard->ORG->getValue();
		if (is_array($value)) {
			$value = $value[0] ?? '';
		}

		return $this->sanitizeVCardDisplayValue((string)$value);
	}

	/**
	 * @return list<string>
	 */
	private function extractCompanies(VCard $vCard): array {
		if (!isset($vCard->ORG)) {
			return [];
		}

		$value = $vCard->ORG->getValue();
		$rawCompanies = is_array($value) ? $value : [$value];
		$companies = [];

		foreach ($rawCompanies as $rawCompany) {
			foreach ($this->splitCompanyValue((string)$rawCompany) as $companyPart) {
				$company = $this->canonicalizeCompanyName($companyPart);
				if ($company !== '') {
					$companies[] = $company;
				}
			}
		}

		return array_values(array_unique($companies));
	}

	/**
	 * Verwendet als Trennzeichen für mehrere Firmen ausschließlich "|".
	 *
	 * @return list<string>
	 */
	private function splitCompanyValue(string $value): array {
		$parts = preg_split('/\|/u', $value) ?: [];

		return array_values(array_filter(array_map(
			static fn(string $part): string => trim(str_replace(';', ' ', $part), " \t\n\r\0\x0B;"),
			$parts
		), static fn(string $part): bool => $part !== ''));
	}

	private function canonicalizeCompanyName(string $value): string {
		$value = str_replace(';', ' ', $value);
		$value = trim($value, " \t\n\r\0\x0B;");
		$value = preg_replace('/\s+/', ' ', $value) ?? $value;
		if ($value === '') {
			return '';
		}

		if (preg_match('/^([[:alnum:]]{4})-/u', $value, $matches) === 1) {
			return $matches[1];
		}

		return $value;
	}

	/**
	 * @return array{lastName: string, firstName: string, additional: string, prefix: string, suffix: string}
	 */
	private function extractStructuredNameParts(VCard $vCard): array {
		if (!isset($vCard->N)) {
			return [
				'lastName' => '',
				'firstName' => '',
				'additional' => '',
				'prefix' => '',
				'suffix' => '',
			];
		}

		$value = $vCard->N->getValue();
		if (!is_array($value)) {
			$parts = array_pad(explode(';', (string)$value, 5), 5, '');

			return [
				'lastName' => $this->sanitizeVCardDisplayValue((string)($parts[0] ?? '')),
				'firstName' => $this->sanitizeVCardDisplayValue((string)($parts[1] ?? '')),
				'additional' => $this->sanitizeVCardDisplayValue((string)($parts[2] ?? '')),
				'prefix' => $this->sanitizeVCardDisplayValue((string)($parts[3] ?? '')),
				'suffix' => $this->sanitizeVCardDisplayValue((string)($parts[4] ?? '')),
			];
		}

		return [
			'lastName' => $this->sanitizeVCardDisplayValue((string)($value[0] ?? '')),
			'firstName' => $this->sanitizeVCardDisplayValue((string)($value[1] ?? '')),
			'additional' => $this->sanitizeVCardDisplayValue((string)($value[2] ?? '')),
			'prefix' => $this->sanitizeVCardDisplayValue((string)($value[3] ?? '')),
			'suffix' => $this->sanitizeVCardDisplayValue((string)($value[4] ?? '')),
		];
	}

	private function sanitizeVCardDisplayValue(string $value): string {
		$value = str_replace(
			['\\,', '\\;', '\\\\'],
			[',', ' ', '\\'],
			$value
		);
		$value = str_replace(';', ' ', $value);
		$value = trim($value, " \t\n\r\0\x0B;");
		$value = preg_replace('/\s+/', ' ', $value) ?? $value;

		return $value;
	}

	private function buildContactSearchText(string $formattedName, string $structuredName, string $company, string $email, string $telephone): string {
		return trim(implode(' ', array_filter([
			$formattedName,
			$structuredName,
			$company,
			$email,
			$telephone,
		], static fn(string $value): bool => trim($value) !== '')));
	}

	private function extractNote(VCard $vCard): string {
		foreach ($vCard->select('NOTE') as $noteProperty) {
			$note = trim((string)$noteProperty->getValue());
			if ($note !== '') {
				return $note;
			}
		}

		return '';
	}

	/**
	 * @return list<string>
	 */
	private function extractEmailValues(VCard $vCard): array {
		$emails = [];

		foreach ($vCard->select('EMAIL') as $emailProperty) {
			$email = trim((string)$emailProperty->getValue());
			if ($email !== '') {
				$emails[] = $email;
			}
		}

		return array_values(array_unique($emails));
	}

	private function isValidEmailAddress(string $email): bool {
		return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
	}

	/**
	 * @return list<array{label: string, value: string}>
	 */
	private function extractTelephoneEntries(VCard $vCard): array {
		$telephoneEntries = [];

		foreach ($vCard->select('TEL') as $telephoneProperty) {
			$telephone = $this->normalizeTelephoneValue((string)$telephoneProperty->getValue());
			if ($telephone === '') {
				continue;
			}

			$label = $this->buildTelephoneLabel($telephoneProperty);
			$key = $label . '|' . $telephone;
			$telephoneEntries[$key] = [
				'label' => $label,
				'value' => $telephone,
			];
		}

		return array_values($telephoneEntries);
	}

	private function buildTelephoneLabel($telephoneProperty): string {
		if (!isset($telephoneProperty['TYPE'])) {
			return 'Telefon';
		}

		$typeValue = (string)$telephoneProperty['TYPE']->getValue();
		$typeParts = array_map(
			static fn(string $part): string => mb_strtolower(trim($part)),
			explode(',', $typeValue)
		);

		if (in_array('cell', $typeParts, true) || in_array('mobile', $typeParts, true)) {
			return 'Mobil';
		}

		if (in_array('home', $typeParts, true)) {
			return 'Privat';
		}

		if (in_array('work', $typeParts, true)) {
			return 'Arbeit';
		}

		return 'Telefon';
	}

	private function composeStructuredName(array $nameParts): string {
		return trim(implode(' ', array_filter([
			$nameParts['prefix'] ?? '',
			$nameParts['firstName'] ?? '',
			$nameParts['additional'] ?? '',
			$nameParts['lastName'] ?? '',
			$nameParts['suffix'] ?? '',
		], static fn(string $value): bool => trim($value) !== '')));
	}

	/**
	 * @param array{lastName: string, firstName: string, additional: string, prefix: string, suffix: string} $nameParts
	 * @return array{prefix: string, firstName: string, lastName: string}
	 */
	private function buildEditableDisplayNameParts(string $formattedName, array $nameParts, string $company): array {
		$prefix = $nameParts['prefix'];
		$firstName = $nameParts['firstName'];
		$lastName = $nameParts['lastName'];

		if ($prefix === '' && $firstName === '' && $lastName === '') {
			$fallback = trim($formattedName);
			if ($fallback === '') {
				$fallback = trim($company);
			}
			if ($fallback !== '') {
				$lastName = $fallback;
			}
		}

		return [
			'prefix' => $prefix,
			'firstName' => $firstName,
			'lastName' => $lastName,
		];
	}

	private function extractStreetAddress(VCard $vCard): string {
		$value = $this->getPreferredAddressValue($vCard);
		return trim((string)($value[2] ?? ''));
	}

	private function extractPostalCode(VCard $vCard): string {
		$value = $this->getPreferredAddressValue($vCard);
		return trim((string)($value[5] ?? ''));
	}

	private function extractLocality(VCard $vCard): string {
		$value = $this->getPreferredAddressValue($vCard);
		return trim((string)($value[3] ?? ''));
	}

	private function extractAddressType(VCard $vCard): string {
		$address = $this->getPreferredAddress($vCard);

		return $address['type'];
	}

	/**
	 * @return list<array{type:string,label:string,streetAddress:string,postalCode:string,locality:string}>
	 */
	private function extractAllAddresses(VCard $vCard): array {
		$addresses = [];
		$seenAddresses = [];

		foreach ($vCard->select('ADR') as $addressProperty) {
			$type = $this->getAddressType($addressProperty);
			$value = $this->normalizeAddressValue($addressProperty->getValue());
			$address = [
				'type' => $type,
				'label' => match ($type) {
					'home' => 'Privat',
					'other' => 'Andere',
					default => 'Arbeit',
				},
				'streetAddress' => trim((string)($value[2] ?? '')),
				'postalCode' => trim((string)($value[5] ?? '')),
				'locality' => trim((string)($value[3] ?? '')),
			];

			$dedupeKey = implode('|', [
				$type,
				mb_strtolower($address['streetAddress']),
				mb_strtolower($address['postalCode']),
				mb_strtolower($address['locality']),
			]);

			if (isset($seenAddresses[$dedupeKey])) {
				continue;
			}

			$seenAddresses[$dedupeKey] = true;
			$addresses[] = $address;
		}

		usort($addresses, static function (array $left, array $right): int {
			$order = ['work' => 0, 'home' => 1, 'other' => 2];
			return ($order[$left['type']] ?? 99) <=> ($order[$right['type']] ?? 99);
		});

		return $addresses;
	}

	private function groupContactsByCompany(array $contacts): array {
		$grouped = [];
		$manualAssignments = [];
		foreach ($this->teamLeaderAssignmentMapper->findAllAssignments() as $assignment) {
			$manualAssignments[$assignment->getCompanyKey()] = $assignment;
		}

		foreach ($contacts as $contact) {
			$companies = array_values(array_filter(
				$contact['companies'] ?? [$contact['company']],
				static fn(string $company): bool => trim($company) !== ''
			));

			if ($companies === []) {
				$pseudoGroupKey = '__person__' . (string)($contact['sourceKey'] ?? $contact['uri'] ?? $contact['uid'] ?? $contact['name']);
				$grouped[$pseudoGroupKey] = [
					'type' => 'group',
					'label' => $contact['name'],
					'company' => '',
					'leader' => $contact,
					'members' => [],
					'person' => null,
					'isPseudoGroup' => true,
				];
				continue;
			}

			foreach ($companies as $company) {
				$companyKey = $this->buildCompanyKey($company);
				if (!isset($grouped[$companyKey])) {
					$grouped[$companyKey] = [
						'type' => 'group',
						'label' => $company,
						'company' => $company,
						'companyKey' => $companyKey,
						'leader' => null,
						'leaderCandidates' => [],
						'members' => [],
						'person' => null,
						'isPseudoGroup' => false,
					];
				}

				if ($this->isManagedGroupLeaderContact($contact, $company) || $this->isLeaderContact($contact['rawName'], $contact['name'], $company)) {
					$grouped[$companyKey]['leaderCandidates'][] = $contact;
					continue;
				}

				$grouped[$companyKey]['members'][] = $contact;
			}
		}

		// A separately maintained company card often has no ORG of its own.
		// If its contact name exactly matches an existing ORG group, use that
		// real card as the leader instead of rendering a second pseudo group.
		foreach (array_keys($grouped) as $groupKey) {
			if (!str_starts_with((string)$groupKey, '__person__')) {
				continue;
			}
			$standaloneContact = $grouped[$groupKey]['leader'] ?? null;
			if (!is_array($standaloneContact)) {
				continue;
			}
			$candidateNames = array_values(array_unique(array_filter([
				trim((string)($standaloneContact['rawName'] ?? '')),
				trim((string)($standaloneContact['name'] ?? '')),
			], static fn(string $name): bool => $name !== '')));
			foreach ($candidateNames as $candidateName) {
				$companyKey = $this->buildCompanyKey($candidateName);
				if (!isset($grouped[$companyKey]['leaderCandidates'])) {
					continue;
				}
				$grouped[$companyKey]['leaderCandidates'][] = $standaloneContact;
				unset($grouped[$groupKey]);
				break;
			}
		}

		foreach ($grouped as &$group) {
			$manualAssignment = $group['company'] !== ''
				? ($manualAssignments[$this->buildCompanyKey($group['company'])] ?? null)
				: null;
			if (array_key_exists('leaderCandidates', $group)) {
				$group['leaderCandidates'] = $this->getUniqueContacts($group['leaderCandidates']);
				$allCandidates = $this->getUniqueContacts(array_merge($group['leaderCandidates'], $group['members']));
				$manualLeader = $manualAssignment instanceof TeamLeaderAssignment
					? $this->findContactForManualLeaderAssignment($allCandidates, $manualAssignment)
					: null;
				$group['leader'] = $manualLeader ?? $this->pickPreferredLeaderCandidate($group['leaderCandidates']);
				$group['leaderIsManual'] = $manualLeader !== null;
				unset($group['leaderCandidates']);
			} else {
				$group['leaderIsManual'] = false;
			}

			$group['members'] = $this->getUniqueContacts($group['members']);

			if ($group['leader'] !== null) {
				$leaderSourceKey = $this->getContactIdentityKey($group['leader']);
				$group['members'] = array_values(
					array_filter(
						$group['members'],
						fn(array $member): bool => $this->getContactIdentityKey($member) !== $leaderSourceKey
					)
				);
			}

			usort(
				$group['members'],
				fn(array $left, array $right): int => $this->compareContactsForDisplayOrder($left, $right)
			);
		}
		unset($group);

		$entries = [];
		foreach (array_values($grouped) as $group) {
			if ($group['leader'] === null && $group['members'] === []) {
				continue;
			}

			$entries[] = $group;
		}

		usort(
			$entries,
			static fn(array $left, array $right): int => strcasecmp($left['label'], $right['label'])
		);

		return $entries;
	}

	/** @param list<array<string,mixed>> $contacts */
	private function findContactForManualLeaderAssignment(array $contacts, TeamLeaderAssignment $assignment): ?array {
		$assignedUid = trim((string)$assignment->getContactUid());
		$assignedUri = trim($assignment->getContactUri());
		foreach ($contacts as $contact) {
			if ((int)($contact['addressBookId'] ?? 0) !== $assignment->getAddressBookId()) {
				continue;
			}
			$uidMatches = $assignedUid !== '' && trim((string)($contact['uid'] ?? '')) === $assignedUid;
			$uriMatches = trim((string)($contact['uri'] ?? '')) === $assignedUri;
			if ($uidMatches || $uriMatches) {
				return $contact;
			}
		}
		if ($assignedUid !== '') {
			foreach ($contacts as $contact) {
				if (trim((string)($contact['uid'] ?? '')) === $assignedUid) {
					return $contact;
				}
			}
		}
		return null;
	}

	private function buildCompanyKey(string $company): string {
		return hash('sha256', $this->normalizeComparableValue($company));
	}

	/**
	 * @param list<array<string, mixed>> $contacts
	 * @return list<array<string, mixed>>
	 */
	private function getUniqueContacts(array $contacts): array {
		$uniqueContacts = [];
		$seen = [];

		foreach ($contacts as $contact) {
			$key = $this->getContactIdentityKey($contact);
			if ($key === '' || isset($seen[$key])) {
				continue;
			}

			$seen[$key] = true;
			$uniqueContacts[] = $contact;
		}

		return $uniqueContacts;
	}

	/**
	 * @param array<string, mixed> $contact
	 */
	private function getContactIdentityKey(array $contact): string {
		$key = trim((string)($contact['sourceKey'] ?? ''));
		if ($key !== '') {
			return $key;
		}

		$addressBookId = trim((string)($contact['addressBookId'] ?? ''));
		$uri = trim((string)($contact['uri'] ?? ''));
		if ($addressBookId !== '' && $uri !== '') {
			return $addressBookId . ':' . $uri;
		}

		$uid = trim((string)($contact['uid'] ?? ''));
		return $uid;
	}

	private function pickPreferredLeaderCandidate(array $candidates): ?array {
		if ($candidates === []) {
			return null;
		}

		usort($candidates, function (array $left, array $right): int {
			$leftScore = $this->leaderCandidateScore($left);
			$rightScore = $this->leaderCandidateScore($right);

			return $rightScore <=> $leftScore;
		});

		return $candidates[0];
	}

	private function isGeneratedGroupLeaderUri(string $uri): bool {
		return str_starts_with($uri, self::GROUP_LEADER_URI_PREFIX);
	}

	private function leaderCandidateScore(array $candidate): int {
		$score = 0;

		$uid = trim((string)($candidate['uid'] ?? ''));
		$uri = trim((string)($candidate['uri'] ?? ''));

		if ($this->isGeneratedGroupLeaderUri($uri) || str_starts_with($uid, self::GROUP_LEADER_UID_PREFIX)) {
			$score += 1000;
		}

		if (trim($candidate['note']) !== '') {
			$score += 50;
		}

		if (trim($candidate['rawName']) !== '') {
			$score += 10;
		}

		return $score;
	}

	private function ensureMissingGroupLeaderContacts(
		object $cardDavBackend,
		int $addressBookId,
		array $contacts,
		bool $removeOrphanedLeaders = true,
	): bool {
		$entries = $this->groupContactsByCompany($contacts);
		$allCards = $cardDavBackend->getCards($addressBookId);
		$createdLeader = false;
		$knownUris = array_map(
			static fn(array $contact): string => (string)($contact['uri'] ?? ''),
			$contacts
		);

		if ($removeOrphanedLeaders) {
			$activeCompanies = array_values(array_unique(array_map(
				static fn(array $entry): string => (string)($entry['company'] ?? ''),
				array_filter(
					$entries,
					static fn(array $entry): bool => $entry['type'] === 'group' && $entry['company'] !== '' && ($entry['members'] ?? []) !== []
				)
			)));
			foreach ($allCards as $card) {
				$cardUri = (string)($card['uri'] ?? '');
				if (!$this->isGeneratedGroupLeaderUri($cardUri) || !isset($card['carddata']) || !is_string($card['carddata'])) {
					continue;
				}

				$vCard = $this->parseVCard($card['carddata']);
				if (!$vCard instanceof VCard) {
					continue;
				}

				$companies = $this->extractCompanies($vCard);
				$hasActiveCompany = array_intersect($companies, $activeCompanies) !== [];
				if ($hasActiveCompany) {
					continue;
				}

				$categories = $this->extractCategories($vCard);
				if (!in_array(self::CONTACT_GROUP_NAME, $categories, true)) {
					continue;
				}

				$this->setCategories($vCard, array_values(array_filter(
					$categories,
					static fn(string $category): bool => $category !== self::CONTACT_GROUP_NAME
				)));
				$cardDavBackend->updateCard($addressBookId, $cardUri, $vCard->serialize());
				$createdLeader = true;
			}
		}

		if ($createdLeader) {
			$allCards = $cardDavBackend->getCards($addressBookId);
		}

		foreach ($entries as $entry) {
			if ($entry['type'] !== 'group' || $entry['company'] === '') {
				continue;
			}

			$company = $entry['company'];
			$existingLeaderContact = $this->findExistingLeaderContact($allCards, $company, $addressBookId);
			if ($existingLeaderContact !== null && ($entry['leader'] === null || $this->isGeneratedGroupLeaderUri($entry['leader']['uri']))) {
				if (!in_array((string)$existingLeaderContact['uri'], $knownUris, true)) {
					foreach ($allCards as $card) {
						if (($card['uri'] ?? '') !== $existingLeaderContact['uri'] || !isset($card['carddata']) || !is_string($card['carddata'])) {
							continue;
						}

						$vCard = $this->parseVCard($card['carddata']);
						if (!$vCard instanceof VCard) {
							break;
						}

						$categories = $this->extractCategories($vCard);
						if (!in_array(self::CONTACT_GROUP_NAME, $categories, true)) {
							$vCard->add('CATEGORIES', self::CONTACT_GROUP_NAME);
							$cardDavBackend->updateCard($addressBookId, (string)$card['uri'], $vCard->serialize());
							$allCards = $cardDavBackend->getCards($addressBookId);
						}

						$createdLeader = true;
						$knownUris[] = (string)$card['uri'];
						break;
					}
				}

				continue;
			}

			if ($entry['leader'] !== null) {
				continue;
			}

			$leaderUri = $this->buildGroupLeaderContactUri($company);
			$leaderUid = $this->buildGroupLeaderContactUid($company);

			foreach ($allCards as $card) {
				if (($card['uri'] ?? '') !== $leaderUri || !isset($card['carddata']) || !is_string($card['carddata'])) {
					continue;
				}

				$vCard = $this->parseVCard($card['carddata']);
				if (!$vCard instanceof VCard) {
					break;
				}

				$this->applyManagedGroupLeaderData($vCard, $company, $leaderUid);
				$cardDavBackend->updateCard($addressBookId, $leaderUri, $vCard->serialize());
				$createdLeader = true;
				$knownUris[] = $leaderUri;
				$allCards = $cardDavBackend->getCards($addressBookId);

				continue 2;
			}

			foreach ($allCards as $card) {
				if (!isset($card['carddata']) || !is_string($card['carddata'])) {
					continue;
				}

				$vCard = $this->parseVCard($card['carddata']);
				if (!$vCard instanceof VCard) {
					continue;
				}

				$existingUid = isset($vCard->UID) ? trim((string)$vCard->UID->getValue()) : '';
				if ($existingUid !== $leaderUid) {
					continue;
				}

				$this->applyManagedGroupLeaderData($vCard, $company, $leaderUid);
				$cardDavBackend->updateCard($addressBookId, (string)($card['uri'] ?? ''), $vCard->serialize());
				$createdLeader = true;
				$knownUris[] = (string)($card['uri'] ?? '');
				$allCards = $cardDavBackend->getCards($addressBookId);

				continue 2;
			}

			$vCard = new VCard();
			$this->applyManagedGroupLeaderData($vCard, $company, $leaderUid);
			$cardDavBackend->createCard($addressBookId, $leaderUri, $vCard->serialize());

			$this->logger->info('Created missing Team4All group leader contact in default contacts address book.', [
				'addressBookId' => $addressBookId,
				'company' => $company,
				'cardUri' => $leaderUri,
			]);
			$createdLeader = true;
			$knownUris[] = $leaderUri;
			$allCards = $cardDavBackend->getCards($addressBookId);
		}

		return $createdLeader;
	}

	private function findExistingLeaderContact(array $cards, string $company, int $addressBookId): ?array {
		$candidates = [];
		$expectedLeaderUid = $this->buildGroupLeaderContactUid($company);
		$expectedLeaderUri = $this->buildGroupLeaderContactUri($company);

		foreach ($cards as $card) {
			if (!isset($card['carddata']) || !is_string($card['carddata'])) {
				continue;
			}

			$vCard = $this->parseVCard($card['carddata']);
			if (!$vCard instanceof VCard) {
				continue;
			}

			$rawName = isset($vCard->FN) ? trim((string)$vCard->FN->getValue()) : '';
			$uid = isset($vCard->UID) ? trim((string)$vCard->UID->getValue()) : '';
			$uri = (string)($card['uri'] ?? '');
			$companies = $this->extractCompanies($vCard);
			$displayCompany = $this->extractDisplayCompany($vCard);
			if (!in_array($company, $companies, true)) {
				continue;
			}

			$normalizedCompany = $company;
			$effectiveName = $rawName !== '' ? $rawName : $normalizedCompany;

			$isManagedLeader = $uid === $expectedLeaderUid
				|| $uri === $expectedLeaderUri;

			if (!$isManagedLeader && !$this->isLeaderContact($rawName, $effectiveName, $company)) {
				continue;
			}

			$candidate = $this->buildContactDataFromCard($vCard, $uri, $addressBookId);
			$candidate['company'] = $normalizedCompany;
			$candidate['companyDisplay'] = $displayCompany;
			$candidate['companies'] = $companies;
			$candidates[] = $candidate;
		}

		return $this->pickPreferredLeaderCandidate($candidates);
	}

	private function buildManagedContactUid(IUser $user): string {
		return self::MANAGED_CONTACT_UID_PREFIX . $user->getUID() . '@team4all.local';
	}

	private function buildManagedContactUri(IUser $user): string {
		return self::MANAGED_CONTACT_URI_PREFIX . $user->getUID() . '.vcf';
	}

	private function buildGroupLeaderContactUid(string $company): string {
		return self::GROUP_LEADER_UID_PREFIX . sha1($this->normalizeComparableValue($company)) . '@team4all.local';
	}

	private function buildGroupLeaderContactUri(string $company): string {
		return self::GROUP_LEADER_URI_PREFIX . sha1($this->normalizeComparableValue($company)) . '.vcf';
	}

	private function applyManagedGroupLeaderData(VCard $vCard, string $company, string $uid): void {
		$this->setSingleProperty($vCard, 'UID', $uid);
		$vCard->FN = $company;
		$vCard->N = [$company, '', '', '', ''];
		$vCard->ORG = $company;
		$vCard->NOTE = 'Kontakt automatisch durch Team4All angelegt.';
		$vCard->add('CATEGORIES', self::CONTACT_GROUP_NAME);
	}

	/**
	 * @param array<int, array<string, mixed>> $cards
	 * @return list<array<string, mixed>>
	 */
	private function collectTeam4AllContactsFromCards(array $cards, int $addressBookId): array {
		$contacts = [];

		foreach ($cards as $card) {
			if (!isset($card['carddata']) || !is_string($card['carddata'])) {
				continue;
			}

			$vCard = $this->parseVCard($card['carddata']);
			if (!$vCard instanceof VCard) {
				continue;
			}

			$categories = $this->extractCategories($vCard);
			if (!in_array(self::CONTACT_GROUP_NAME, $categories, true)) {
				continue;
			}

			$contacts[] = $this->buildContactDataFromCard($vCard, (string)($card['uri'] ?? ''), $addressBookId);
		}

		return $contacts;
	}

	/**
	 * @return array<string, mixed>
	 */
	private function buildContactDataFromCard(VCard $vCard, string $uri, int $addressBookId): array {
		$name = isset($vCard->FN) ? trim((string)$vCard->FN->getValue()) : '';
		$nameParts = $this->extractStructuredNameParts($vCard);
		$note = $this->extractNote($vCard);
		$uid = isset($vCard->UID) ? trim((string)$vCard->UID->getValue()) : '';
		$companies = $this->extractCompanies($vCard);
		$displayCompany = $this->extractDisplayCompany($vCard);
		$company = $companies[0] ?? '';
		$effectiveName = $name !== '' ? $name : $company;
		$emails = $this->extractEmailValues($vCard);
		$telephoneEntries = $this->extractTelephoneEntries($vCard);
		$telephones = array_map(
			static fn(array $entry): string => $entry['value'],
			$telephoneEntries
		);
		$displayParts = $this->buildEditableDisplayNameParts($name, $nameParts, $company);
		$displayName = $this->buildDisplayedContactName($displayParts, $effectiveName);

		return [
			'name' => $displayName,
			'rawName' => $name,
			'searchText' => $this->buildContactSearchText(
				$name,
				$this->composeStructuredName($nameParts),
				implode(' ', $companies),
				implode(' ', $emails),
				implode(' ', $telephones),
			),
			'note' => $note,
			'uid' => $uid,
			'email' => $emails[0] ?? '',
			'uri' => $uri,
			'addressBookId' => $addressBookId,
			'sourceKey' => $addressBookId . ':' . $uri,
			'company' => $company,
			'companyDisplay' => $displayCompany,
			'companies' => $companies,
			'prefix' => $displayParts['prefix'],
			'firstName' => $displayParts['firstName'],
			'lastName' => $displayParts['lastName'],
			'addressType' => $this->extractAddressType($vCard),
			'streetAddress' => $this->extractStreetAddress($vCard),
			'postalCode' => $this->extractPostalCode($vCard),
			'locality' => $this->extractLocality($vCard),
			'addresses' => $this->extractAllAddresses($vCard),
			'telephoneEntries' => $telephoneEntries,
			'telephones' => implode("\n", $telephones),
			'emails' => implode("\n", $emails),
			'contactGroups' => $this->extractVisibleContactGroups($vCard),
		];
	}

	/**
	 * @param array{prefix: string, firstName: string, lastName: string} $displayParts
	 */
	private function buildDisplayedContactName(array $displayParts, string $fallback): string {
		$firstName = trim($displayParts['firstName']);
		$lastName = trim($displayParts['lastName']);

		if ($lastName !== '' && $firstName !== '') {
			return $lastName . ', ' . $firstName;
		}

		if ($lastName !== '') {
			return $lastName;
		}

		$fallback = trim($fallback);

		return $fallback !== '' ? $fallback : '(Ohne Namen)';
	}

	private function applyEditableContactDetails(
		VCard $vCard,
		string $prefix,
		string $firstName,
		string $lastName,
		string $addressType,
		string $streetAddress,
		string $postalCode,
		string $locality,
		string $telephones,
		string $emails,
	): void {
		$composedName = trim(implode(' ', array_filter([$prefix, $firstName, $lastName], static fn(string $value): bool => $value !== '')));
		$existingCompany = $this->extractCompany($vCard);
		$existingFormattedName = isset($vCard->FN) ? trim((string)$vCard->FN->getValue()) : '';
		$formattedName = $composedName !== '' ? $composedName : ($existingCompany !== '' ? $existingCompany : $existingFormattedName);

		while (isset($vCard->FN)) {
			unset($vCard->FN);
		}
		if ($formattedName !== '') {
			$vCard->add('FN', $formattedName);
		}

		while (isset($vCard->N)) {
			unset($vCard->N);
		}
		$vCard->add('N', [$lastName, $firstName, '', $prefix, '']);

		$addressType = $this->normalizeAddressType($addressType);
		$preferredAddressValue = $this->getPreferredAddressValue($vCard);
		$remainingAddresses = $this->getAddressEntriesExcludingPreferredAddress($vCard);
		$nextAddresses = [];
		if ($streetAddress !== '' || $postalCode !== '' || $locality !== '') {
			$preferredAddressValue[2] = $streetAddress;
			$preferredAddressValue[3] = $locality;
			$preferredAddressValue[5] = $postalCode;
			$nextAddresses[] = [
				'value' => $preferredAddressValue,
				'parameters' => ['TYPE' => strtoupper($addressType)],
			];
		}
		$nextAddresses = array_merge($nextAddresses, $remainingAddresses);
		$this->removeProperties($vCard, 'ADR');
		$seenAddresses = [];
		foreach ($nextAddresses as $addressEntry) {
			$signature = $this->buildAddressSignature($addressEntry['value']);
			if ($signature === '' || isset($seenAddresses[$signature])) {
				continue;
			}
			$vCard->add('ADR', $addressEntry['value'], $addressEntry['parameters']);
			$seenAddresses[$signature] = true;
		}

		$this->removeProperties($vCard, 'TEL');
		foreach ($this->splitMultilineValues($telephones) as $telephone) {
			$telephone = $this->normalizeTelephoneValue($telephone);
			if ($telephone !== '') {
				$vCard->add('TEL', $telephone);
			}
		}

		$this->removeProperties($vCard, 'EMAIL');
		foreach ($this->splitMultilineValues($emails) as $email) {
			$vCard->add('EMAIL', $email, ['TYPE' => 'INTERNET']);
		}
	}

	private function removeProperties(VCard $vCard, string $propertyName): void {
		while (isset($vCard->$propertyName)) {
			unset($vCard->$propertyName);
		}
	}

	private function setSingleProperty(VCard $vCard, string $propertyName, mixed $value): void {
		$this->removeProperties($vCard, $propertyName);
		$vCard->add($propertyName, $value);
	}

	private function mergeContactCardData(VCard $targetVCard, VCard $sourceVCard): void {
		$this->normalizeTelephoneProperties($targetVCard);
		$this->normalizeTelephoneProperties($sourceVCard);
		$mergeInformationNote = $this->buildMergeInformationNote($targetVCard, $sourceVCard);

		$this->mergeCategories($targetVCard, $sourceVCard);
		$this->mergeMultiValueProperty($targetVCard, $sourceVCard, 'EMAIL');
		$this->mergeMultiValueProperty($targetVCard, $sourceVCard, 'TEL');
		$this->mergeAddressProperties($targetVCard, $sourceVCard);
		$this->mergeMultiValueProperty($targetVCard, $sourceVCard, 'URL');
		$this->mergeMultiValueProperty($targetVCard, $sourceVCard, 'IMPP');

		$this->mergeSimpleFieldWhenMissing($targetVCard, $sourceVCard, 'FN');
		$this->mergeSimpleFieldWhenMissing($targetVCard, $sourceVCard, 'N');
		$this->mergeSimpleFieldWhenMissing($targetVCard, $sourceVCard, 'TITLE');
		$this->mergeSimpleFieldWhenMissing($targetVCard, $sourceVCard, 'ROLE');
		$this->mergeOrganizationField($targetVCard, $sourceVCard);

		$this->mergeNoteField($targetVCard, $sourceVCard);
		$this->appendNoteIfMissing($targetVCard, $mergeInformationNote);
		$this->mergeFallbackFields($targetVCard, $sourceVCard);
	}

	private function buildMergeInformationNote(VCard $targetVCard, VCard $sourceVCard): string {
		$lines = [];
		$sourceUid = $this->extractFirstPropertyDisplayValue($sourceVCard, 'UID');
		$targetUid = $this->extractFirstPropertyDisplayValue($targetVCard, 'UID');
		if ($sourceUid !== '' && $this->normalizeComparableValue($sourceUid) !== $this->normalizeComparableValue($targetUid)) {
			$lines[] = 'Quell-UID: ' . $sourceUid;
		}

		$this->appendMergeInformationLines($lines, $targetVCard, $sourceVCard, 'FN', 'Name');
		$this->appendMergeInformationLines($lines, $targetVCard, $sourceVCard, 'N', 'Strukturierter Name');
		$this->appendMergeInformationLines($lines, $targetVCard, $sourceVCard, 'ORG', 'Organisation');
		$this->appendMergeInformationLines($lines, $targetVCard, $sourceVCard, 'TITLE', 'Titel');
		$this->appendMergeInformationLines($lines, $targetVCard, $sourceVCard, 'ROLE', 'Funktion');

		if ($lines === []) {
			return '';
		}

		return "Zusammengeführt aus Kontakt:\n" . implode("\n", $lines);
	}

	/**
	 * @param list<string> $lines
	 */
	private function appendMergeInformationLines(array &$lines, VCard $targetVCard, VCard $sourceVCard, string $propertyName, string $label): void {
		$targetValues = $this->extractPropertyDisplayValues($targetVCard, $propertyName);
		if ($targetValues === []) {
			return;
		}

		$targetComparableValues = array_fill_keys(array_map([$this, 'normalizeComparableValue'], $targetValues), true);
		foreach ($this->extractPropertyDisplayValues($sourceVCard, $propertyName) as $sourceValue) {
			if ($sourceValue === '' || isset($targetComparableValues[$this->normalizeComparableValue($sourceValue)])) {
				continue;
			}

			$lines[] = $label . ': ' . $sourceValue;
		}
	}

	private function mergeOrganizationField(VCard $targetVCard, VCard $sourceVCard): void {
		$organizationParts = $this->extractOrganizationMergeParts($targetVCard);
		$organizationParts = $this->appendUniqueOrganizationParts($organizationParts, $this->extractOrganizationMergeParts($sourceVCard));
		if ($organizationParts === []) {
			return;
		}

		$this->removeProperties($targetVCard, 'ORG');
		$targetVCard->add('ORG', implode(' | ', $organizationParts));
	}

	/**
	 * @return list<string>
	 */
	private function extractOrganizationMergeParts(VCard $vCard): array {
		$parts = [];
		foreach ($vCard->select('ORG') as $organizationProperty) {
			$value = $organizationProperty->getValue();
			$rawValues = is_array($value) ? $value : [$value];
			foreach ($rawValues as $rawValue) {
				foreach ($this->splitCompanyValue((string)$rawValue) as $part) {
					$part = $this->normalizeOrganizationMergePart($part);
					if ($part !== '') {
						$parts[] = $part;
					}
				}
			}
		}

		return $this->appendUniqueOrganizationParts([], $parts);
	}

	/**
	 * @param list<string> $existingParts
	 * @param list<string> $additionalParts
	 * @return list<string>
	 */
	private function appendUniqueOrganizationParts(array $existingParts, array $additionalParts): array {
		$seen = [];
		foreach ($existingParts as $part) {
			$seen[$this->normalizeComparableValue($part)] = true;
		}

		foreach ($additionalParts as $part) {
			$key = $this->normalizeComparableValue($part);
			if ($part === '' || isset($seen[$key])) {
				continue;
			}

			$existingParts[] = $part;
			$seen[$key] = true;
		}

		return $existingParts;
	}

	private function normalizeOrganizationMergePart(string $value): string {
		$value = str_replace(';', ' ', $value);
		$value = trim($value, " \t\n\r\0\x0B;");

		return preg_replace('/\s+/', ' ', $value) ?? $value;
	}

	private function mergeCategories(VCard $targetVCard, VCard $sourceVCard): void {
		$categories = array_values(array_unique(array_merge(
			$this->extractCategories($targetVCard),
			$this->extractCategories($sourceVCard),
		)));

		$this->setCategories($targetVCard, $categories);
	}

	private function mergeMultiValueProperty(VCard $targetVCard, VCard $sourceVCard, string $propertyName): void {
		$existingSignatures = [];
		foreach ($targetVCard->select($propertyName) as $property) {
			$signature = $this->buildPropertySignature($property);
			if ($signature !== '') {
				$existingSignatures[$signature] = true;
			}
		}

		foreach ($sourceVCard->select($propertyName) as $property) {
			$signature = $this->buildPropertySignature($property);
			if ($signature === '' || isset($existingSignatures[$signature])) {
				continue;
			}

			$value = $property->getValue();
			if (strtoupper($propertyName) === 'TEL') {
				$value = $this->normalizeTelephoneValue((string)$value);
				if ($value === '') {
					continue;
				}
			}

			$targetVCard->add($propertyName, $value, $this->extractPropertyParameters($property));
			$existingSignatures[$signature] = true;
		}
	}

	private function mergeAddressProperties(VCard $targetVCard, VCard $sourceVCard): void {
		$addresses = [];
		$seen = [];
		foreach ([$targetVCard, $sourceVCard] as $vCard) {
			foreach ($vCard->select('ADR') as $addressProperty) {
				$value = $this->normalizeAddressValue($addressProperty->getValue());
				$signature = $this->buildAddressSignature($value);
				if ($signature === '' || isset($seen[$signature])) {
					continue;
				}
				$addresses[] = [
					'value' => $value,
					'parameters' => $this->extractPropertyParameters($addressProperty),
				];
				$seen[$signature] = true;
			}
		}

		$this->removeProperties($targetVCard, 'ADR');
		foreach ($addresses as $address) {
			// ADR must be passed as seven structured components. Passing the raw
			// semicolon string makes Sabre escape it into a single component.
			$targetVCard->add('ADR', $address['value'], $address['parameters']);
		}
	}

	/**
	 * @param array{0:string,1:string,2:string,3:string,4:string,5:string,6:string} $value
	 */
	private function buildAddressSignature(array $value): string {
		$parts = array_map(
			fn(string $part): string => $this->normalizeComparableValue($part),
			$value,
		);
		if (count(array_filter($parts, static fn(string $part): bool => $part !== '')) === 0) {
			return '';
		}

		// TYPE/PREF parameters do not make an otherwise identical postal
		// address a second address.
		return implode('|', $parts);
	}

	private function normalizeTelephoneProperties(VCard $vCard): void {
		$telephoneEntries = [];
		$seen = [];
		foreach ($vCard->select('TEL') as $telephoneProperty) {
			$value = $this->normalizeTelephoneValue((string)$telephoneProperty->getValue());
			if ($value === '') {
				continue;
			}

			$parameters = $this->extractPropertyParameters($telephoneProperty);
			$signature = $this->buildPropertySignatureFromParts('TEL', $value, $parameters);
			if ($signature === '' || isset($seen[$signature])) {
				continue;
			}

			$telephoneEntries[] = [
				'value' => $value,
				'parameters' => $parameters,
			];
			$seen[$signature] = true;
		}

		$this->removeProperties($vCard, 'TEL');
		foreach ($telephoneEntries as $telephoneEntry) {
			$vCard->add('TEL', $telephoneEntry['value'], $telephoneEntry['parameters']);
		}
	}

	private function normalizeTelephoneValue(string $telephone): string {
		return preg_replace('/[\s\\-‐‑‒–—―]+/u', '', trim($telephone)) ?? trim($telephone);
	}

	private function mergeSimpleFieldWhenMissing(VCard $targetVCard, VCard $sourceVCard, string $propertyName): void {
		$targetValue = $this->extractFirstPropertyValue($targetVCard, $propertyName);
		if ($targetValue !== '') {
			return;
		}

		$sourceProperties = $sourceVCard->select($propertyName);
		if ($sourceProperties === []) {
			return;
		}

		$sourceProperty = $sourceProperties[0];
		$sourceValue = $this->normalizePropertyValue($sourceProperty->getValue());
		if ($sourceValue === '') {
			return;
		}

		$this->removeProperties($targetVCard, $propertyName);
		$targetVCard->add($propertyName, $sourceProperty->getValue(), $this->extractPropertyParameters($sourceProperty));
	}

	private function mergeNoteField(VCard $targetVCard, VCard $sourceVCard): void {
		foreach ($this->extractPropertyDisplayValues($sourceVCard, 'NOTE') as $sourceNote) {
			$this->appendNoteIfMissing($targetVCard, $sourceNote);
		}
	}

	private function appendNoteIfMissing(VCard $vCard, string $note): void {
		$note = trim($note);
		if ($note === '') {
			return;
		}

		$existingNotes = $this->extractPropertyDisplayValues($vCard, 'NOTE');
		foreach ($existingNotes as $existingNote) {
			if ($this->normalizeComparableValue($existingNote) === $this->normalizeComparableValue($note)) {
				return;
			}
		}

		$mergedNotes = array_values(array_filter([...$existingNotes, $note], static fn(string $value): bool => trim($value) !== ''));
		$this->removeProperties($vCard, 'NOTE');
		if ($mergedNotes !== []) {
			$vCard->add('NOTE', implode("\n\n---\n", $mergedNotes));
		}
	}

	private function mergeFallbackFields(VCard $targetVCard, VCard $sourceVCard): void {
		$skipProperties = [
			'VERSION' => true,
			'PRODID' => true,
			'UID' => true,
			'REV' => true,
			'CATEGORIES' => true,
			'EMAIL' => true,
			'TEL' => true,
			'ADR' => true,
			'URL' => true,
			'IMPP' => true,
			'FN' => true,
			'N' => true,
			'TITLE' => true,
			'ROLE' => true,
			'ORG' => true,
			'NOTE' => true,
		];

		$existingSignatures = [];
		foreach ($targetVCard->children() as $property) {
			$signature = $this->buildPropertySignature($property);
			if ($signature !== '') {
				$existingSignatures[$signature] = true;
			}
		}

		foreach ($sourceVCard->children() as $property) {
			$propertyName = strtoupper((string)($property->name ?? ''));
			if ($propertyName === '' || isset($skipProperties[$propertyName])) {
				continue;
			}

			$signature = $this->buildPropertySignature($property);
			if ($signature === '' || isset($existingSignatures[$signature])) {
				continue;
			}

			$targetVCard->add($propertyName, $property->getValue(), $this->extractPropertyParameters($property));
			$existingSignatures[$signature] = true;
		}
	}

	/**
	 * @return array<string, string>
	 */
	private function extractPropertyParameters($property): array {
		$parameters = [];
		if (!method_exists($property, 'parameters')) {
			return $parameters;
		}

		foreach ($property->parameters() as $parameter) {
			$name = strtoupper(trim((string)($parameter->name ?? '')));
			if ($name === '') {
				continue;
			}

			$parameters[$name] = trim((string)$parameter->getValue());
		}

		return $parameters;
	}

	private function buildPropertySignature($property): string {
		$propertyName = strtoupper((string)($property->name ?? ''));
		if ($propertyName === '') {
			return '';
		}

		$value = $property->getValue();
		if ($propertyName === 'TEL') {
			$value = $this->normalizeTelephoneValue((string)$value);
		}

		$parameters = [];
		if (method_exists($property, 'parameters')) {
			foreach ($property->parameters() as $parameter) {
				$parameters[strtoupper((string)($parameter->name ?? ''))] = trim((string)$parameter->getValue());
			}
		}

		return $this->buildPropertySignatureFromParts($propertyName, $value, $parameters);
	}

	/**
	 * @param array<string,string> $parameters
	 */
	private function buildPropertySignatureFromParts(string $propertyName, mixed $value, array $parameters): string {
		$propertyName = strtoupper(trim($propertyName));
		if ($propertyName === '') {
			return '';
		}

		$parts = [$propertyName, $this->normalizePropertyValue($value)];
		ksort($parameters);
		foreach ($parameters as $name => $parameterValue) {
			$name = strtoupper(trim($name));
			if ($name === '') {
				continue;
			}
			$parts[] = $name . '=' . mb_strtolower(trim($parameterValue));
		}

		return implode('|', $parts);
	}

	private function extractFirstPropertyValue(VCard $vCard, string $propertyName): string {
		$properties = $vCard->select($propertyName);
		if ($properties === []) {
			return '';
		}

		return $this->normalizePropertyValue($properties[0]->getValue());
	}

	private function extractFirstPropertyDisplayValue(VCard $vCard, string $propertyName): string {
		$values = $this->extractPropertyDisplayValues($vCard, $propertyName);

		return $values[0] ?? '';
	}

	/**
	 * @return list<string>
	 */
	private function extractPropertyDisplayValues(VCard $vCard, string $propertyName): array {
		$values = [];
		$seen = [];
		foreach ($vCard->select($propertyName) as $property) {
			$value = $this->formatPropertyDisplayValue($property->getValue());
			if ($value === '') {
				continue;
			}

			$comparable = $this->normalizeComparableValue($value);
			if (isset($seen[$comparable])) {
				continue;
			}

			$values[] = $value;
			$seen[$comparable] = true;
		}

		return $values;
	}

	private function formatPropertyDisplayValue(mixed $value): string {
		if (is_array($value)) {
			$value = implode(' ', array_filter(
				array_map(fn(mixed $part): string => $this->sanitizeVCardDisplayValue((string)$part), $value),
				static fn(string $part): bool => $part !== ''
			));
		}

		return $this->sanitizeVCardDisplayValue((string)$value);
	}

	private function normalizePropertyValue(mixed $value): string {
		if (is_array($value)) {
			$value = implode(' ', array_map(
				static fn(mixed $part): string => trim((string)$part),
				$value
			));
		}

		return mb_strtolower(trim((string)$value));
	}

	/**
	 * @param list<string> $categories
	 */
	private function setCategories(VCard $vCard, array $categories): void {
		$this->removeProperties($vCard, 'CATEGORIES');

		if ($categories !== []) {
			$vCard->add('CATEGORIES', array_values(array_unique($categories)));
		}
	}

	/**
	 * @return array{type:string,value:array{0:string,1:string,2:string,3:string,4:string,5:string,6:string}}
	 */
	private function getPreferredAddress(VCard $vCard): array {
		$homeAddress = null;
		$otherAddress = null;

		foreach ($vCard->select('ADR') as $addressProperty) {
			$type = $this->getAddressType($addressProperty);
			$value = $this->normalizeAddressValue($addressProperty->getValue());

			if ($type === 'work') {
				return [
					'type' => 'work',
					'value' => $value,
				];
			}

			if ($homeAddress === null && $type === 'home') {
				$homeAddress = [
					'type' => 'home',
					'value' => $value,
				];
				continue;
			}

			if ($otherAddress === null && $type === 'other') {
				$otherAddress = [
					'type' => 'other',
					'value' => $value,
				];
			}
		}

		return $homeAddress
			?? $otherAddress
			?? [
				'type' => 'work',
				'value' => ['', '', '', '', '', '', ''],
			];
	}

	/**
	 * @return array{0:string,1:string,2:string,3:string,4:string,5:string,6:string}
	 */
	private function getPreferredAddressValue(VCard $vCard): array {
		return $this->getPreferredAddress($vCard)['value'];
	}

	/**
	 * @param mixed $value
	 * @return array{0:string,1:string,2:string,3:string,4:string,5:string,6:string}
	 */
	private function normalizeAddressValue(mixed $value): array {
		if (is_array($value)) {
			$parts = $value;
		} else {
			$parts = preg_split('/(?<!\\\\);/', (string)$value) ?: [];
			// Repair the legacy result of adding ADR as one scalar value. Sabre
			// escaped the original separators (\;) and left six empty components.
			if (
				count($parts) >= 7
				&& str_contains((string)($parts[0] ?? ''), '\\;')
				&& count(array_filter(array_slice($parts, 1), static fn(string $part): bool => $part !== '')) === 0
			) {
				$recoveredParts = explode('\\;', (string)$parts[0]);
				if (count($recoveredParts) === 7) {
					$parts = $recoveredParts;
				}
			}
		}

		$parts = array_pad($parts, 7, '');

		return [
			$this->sanitizeVCardDisplayValue((string)($parts[0] ?? '')),
			$this->sanitizeVCardDisplayValue((string)($parts[1] ?? '')),
			$this->sanitizeVCardDisplayValue((string)($parts[2] ?? '')),
			$this->sanitizeVCardDisplayValue((string)($parts[3] ?? '')),
			$this->sanitizeVCardDisplayValue((string)($parts[4] ?? '')),
			$this->sanitizeVCardDisplayValue((string)($parts[5] ?? '')),
			$this->sanitizeVCardDisplayValue((string)($parts[6] ?? '')),
		];
	}

	/**
	 * @return list<array{value: array{0:string,1:string,2:string,3:string,4:string,5:string,6:string}, parameters:array<string,string>}>
	 */
	private function getAddressEntriesExcludingPreferredAddress(VCard $vCard): array {
		$addressEntries = [];
		$preferredAddress = $this->getPreferredAddress($vCard);
		$preferredSignature = $this->buildAddressSignature($preferredAddress['value']);
		$preferredWasSkipped = false;

		foreach ($vCard->select('ADR') as $addressProperty) {
			$value = $this->normalizeAddressValue($addressProperty->getValue());
			if (
				!$preferredWasSkipped
				&& $this->getAddressType($addressProperty) === $preferredAddress['type']
				&& $this->buildAddressSignature($value) === $preferredSignature
			) {
				$preferredWasSkipped = true;
				continue;
			}

			$addressEntries[] = [
				'value' => $value,
				'parameters' => $this->extractPropertyParameters($addressProperty),
			];
		}

		return $addressEntries;
	}

	private function isWorkAddressProperty($addressProperty): bool {
		return $this->getAddressType($addressProperty) === 'work';
	}

	private function isHomeAddressProperty($addressProperty): bool {
		return $this->getAddressType($addressProperty) === 'home';
	}

	private function isOtherAddressProperty($addressProperty): bool {
		return $this->getAddressType($addressProperty) === 'other';
	}

	private function getAddressType($addressProperty): string {
		$typeParts = $this->getAddressTypeParts($addressProperty);

		if (in_array('work', $typeParts, true)) {
			return 'work';
		}

		if (in_array('home', $typeParts, true)) {
			return 'home';
		}

		if (in_array('other', $typeParts, true)) {
			return 'other';
		}

		return 'work';
	}

	private function normalizeAddressType(string $addressType): string {
		$addressType = mb_strtolower(trim($addressType));

		return match ($addressType) {
			'home', 'other' => $addressType,
			default => 'work',
		};
	}

	/**
	 * @return list<string>
	 */
	private function getAddressTypeParts($addressProperty): array {
		if (!isset($addressProperty['TYPE'])) {
			return [];
		}

		$typeValue = (string)$addressProperty['TYPE']->getValue();
		return array_map(
			static fn(string $part): string => mb_strtolower(trim($part)),
			explode(',', $typeValue)
		);
	}

	/**
	 * @return list<string>
	 */
	private function splitMultilineValues(string $value): array {
		$lines = preg_split('/\r\n|\r|\n/', $value) ?: [];

		return array_values(array_filter(array_map(
			static fn(string $line): string => trim($line),
			$lines
		), static fn(string $line): bool => $line !== ''));
	}

	private function isLeaderContact(string $rawName, string $effectiveName, string $company): bool {
		$normalizedCompany = $this->normalizeComparableValue($company);

		if ($normalizedCompany === '') {
			return false;
		}

		if ($this->normalizeComparableValue($rawName) === $normalizedCompany) {
			return true;
		}

		return $this->normalizeComparableValue($effectiveName) === $normalizedCompany;
	}

	/**
	 * @param array<string, mixed> $contact
	 */
	private function isManagedGroupLeaderContact(array $contact, string $company): bool {
		$expectedLeaderUid = $this->buildGroupLeaderContactUid($company);
		$expectedLeaderUri = $this->buildGroupLeaderContactUri($company);
		$uid = trim((string)($contact['uid'] ?? ''));
		$uri = trim((string)($contact['uri'] ?? ''));

		return $uid === $expectedLeaderUid
			|| $uri === $expectedLeaderUri;
	}

	/**
	 * @param array<string, mixed> $left
	 * @param array<string, mixed> $right
	 */
	private function compareContactsForDisplayOrder(array $left, array $right): int {
		$leftLastName = trim((string)($left['lastName'] ?? ''));
		$rightLastName = trim((string)($right['lastName'] ?? ''));

		if ($leftLastName !== '' && $rightLastName !== '') {
			$lastNameComparison = strcasecmp($leftLastName, $rightLastName);
			if ($lastNameComparison !== 0) {
				return $lastNameComparison;
			}

			$firstNameComparison = strcasecmp(
				trim((string)($left['firstName'] ?? '')),
				trim((string)($right['firstName'] ?? ''))
			);
			if ($firstNameComparison !== 0) {
				return $firstNameComparison;
			}
		}

		if ($leftLastName !== '' && $rightLastName === '') {
			return $this->compareTextValues($left['name'] ?? '', $right['name'] ?? '');
		}

		if ($leftLastName === '' && $rightLastName !== '') {
			return $this->compareTextValues($left['name'] ?? '', $right['name'] ?? '');
		}

		return $this->compareTextValues($left['name'] ?? '', $right['name'] ?? '');
	}

	private function compareTextValues(string $left, string $right): int {
		return strcasecmp(trim($left), trim($right));
	}

	private function normalizeComparableValue(string $value): string {
		$value = str_replace(
			['\\,', '\\;', '\\\\'],
			[',', ' ', '\\'],
			$value
		);
		$value = str_replace(';', ' ', $value);
		$value = mb_strtolower(trim($value, " \t\n\r\0\x0B;"));
		$value = preg_replace('/\s+/', ' ', $value) ?? $value;

		return $value;
	}

	private function cardContainsTeam4AllCategory(string $cardData): bool {
		$vCard = $this->parseVCard($cardData);
		if (!$vCard instanceof VCard) {
			$this->logger->warning('Could not inspect Team4All category state because the provisioning vCard could not be parsed.');
			return false;
		}

		$categories = $this->extractCategories($vCard);
		$hasCategory = in_array(self::CONTACT_GROUP_NAME, $categories, true);

		$this->logger->info('Inspected Team4All category state on provisioning contact.', [
			'hasTeam4AllCategory' => $hasCategory,
			'categories' => $categories,
		]);

		return $hasCategory;
	}

	private function parseVCard(string $cardData): ?VCard {
		try {
			$vCard = Reader::read($cardData);
		} catch (Throwable) {
			return null;
		}

		return $vCard instanceof VCard ? $vCard : null;
	}
}

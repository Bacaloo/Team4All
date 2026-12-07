<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use DateTimeImmutable;
use DateTimeZone;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

class Work4AllContactMigrationReviewService {
	private const PAGE_SIZE = 1;

	public function __construct(
		private IDBConnection $db,
	) {
	}

	/**
	 * @return array{available:bool,total:int,byReviewStatus:array<string,int>,byMatchStatus:array<string,int>}
	 */
	public function getSummary(): array {
		if (!$this->tableExists()) {
			return [
				'available' => false,
				'total' => 0,
				'byReviewStatus' => [],
				'byMatchStatus' => [],
			];
		}

		return [
			'available' => true,
			'total' => $this->countAll(),
			'byReviewStatus' => $this->countBy('review_status'),
			'byMatchStatus' => $this->countBy('match_status'),
		];
	}

	/**
	 * @param array{reviewStatus?:string,matchStatus?:string,sourceType?:string,query?:string,offset?:int} $filters
	 * @return array{available:bool,total:int,limit:int,offset:int,nextOffset:int,hasMore:bool,filters:array<string,mixed>,rows:list<array<string,mixed>>}
	 */
	public function getPage(array $filters = []): array {
		$reviewStatus = $this->normalizeFilter((string)($filters['reviewStatus'] ?? 'open'));
		$matchStatus = $this->normalizeFilter((string)($filters['matchStatus'] ?? 'all'));
		$sourceType = $this->normalizeFilter((string)($filters['sourceType'] ?? 'all'));
		$query = trim((string)($filters['query'] ?? ''));
		$offset = max(0, (int)($filters['offset'] ?? 0));

		$normalizedFilters = [
			'reviewStatus' => $reviewStatus,
			'matchStatus' => $matchStatus,
			'sourceType' => $sourceType,
			'query' => $query,
			'offset' => $offset,
		];

		if (!$this->tableExists()) {
			return [
				'available' => false,
				'total' => 0,
				'limit' => self::PAGE_SIZE,
				'offset' => $offset,
				'nextOffset' => $offset,
				'hasMore' => false,
				'filters' => $normalizedFilters,
				'rows' => [],
			];
		}

		$total = $this->countFiltered($reviewStatus, $matchStatus, $sourceType, $query);
		$qb = $this->db->getQueryBuilder();
		$qb->select(
			'id',
			'source_database',
			'source_table',
			'source_type',
			'source_id',
			'parent_source_table',
			'parent_source_id',
			'source_display_name',
			'source_company',
			'source_email',
			'source_phone',
			'source_postal_code',
			'source_locality',
			'vcard_uid',
			'vcard_uri',
			'addressbook_id',
			'addressbook_display_name',
			'match_status',
			'match_method',
			'match_confidence',
			'candidate_count',
			'candidate_payload_json',
			'match_notes',
			'review_status',
			'reviewed_by',
			'reviewed_at',
		)
			->from('team4all_work4all_contact_bridge')
			->orderBy('review_status', 'ASC')
			->addOrderBy('match_status', 'ASC')
			->addOrderBy('source_type', 'ASC')
			->addOrderBy('source_display_name', 'ASC')
			->addOrderBy('id', 'ASC')
			->setMaxResults(self::PAGE_SIZE)
			->setFirstResult($offset);
		$this->addFilters($qb, $reviewStatus, $matchStatus, $sourceType, $query);

		$rows = [];
		foreach ($qb->executeQuery()->fetchAllAssociative() as $row) {
			$rows[] = $this->formatRow($row);
		}

		$nextOffset = min($total, $offset + self::PAGE_SIZE);
		return [
			'available' => true,
			'total' => $total,
			'limit' => self::PAGE_SIZE,
			'offset' => $offset,
			'nextOffset' => $nextOffset,
			'hasMore' => $nextOffset < $total,
			'filters' => $normalizedFilters,
			'rows' => $rows,
		];
	}

	/**
	 * @param array{reviewStatus?:string,matchStatus?:string,sourceType?:string,query?:string,offset?:int} $filters
	 */
	public function getOffsetAfterReviewAction(array $filters, ?string $completedReviewStatus, bool $success): int {
		$reviewStatus = $this->normalizeFilter((string)($filters['reviewStatus'] ?? 'open'));
		$matchStatus = $this->normalizeFilter((string)($filters['matchStatus'] ?? 'all'));
		$sourceType = $this->normalizeFilter((string)($filters['sourceType'] ?? 'all'));
		$query = trim((string)($filters['query'] ?? ''));
		$currentOffset = max(0, (int)($filters['offset'] ?? 0));

		if (!$success || !$this->tableExists()) {
			return $currentOffset;
		}

		$completedReviewStatus = $completedReviewStatus !== null ? $this->normalizeFilter($completedReviewStatus) : '';
		$targetOffset = $currentOffset;
		if ($reviewStatus === 'all' || ($completedReviewStatus !== '' && $reviewStatus === $completedReviewStatus)) {
			$targetOffset += self::PAGE_SIZE;
		}

		$total = $this->countFiltered($reviewStatus, $matchStatus, $sourceType, $query);
		if ($total <= 0) {
			return 0;
		}

		return min($targetOffset, max(0, $total - self::PAGE_SIZE));
	}

	public function getReviewStatus(int $bridgeId): string {
		if ($bridgeId <= 0 || !$this->tableExists()) {
			return '';
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('review_status')
			->from('team4all_work4all_contact_bridge')
			->where($qb->expr()->eq('id', $qb->createNamedParameter($bridgeId, IQueryBuilder::PARAM_INT)))
			->setMaxResults(1);

		return trim((string)$qb->executeQuery()->fetchOne());
	}

	/**
	 * @param array{vcardUid:string,vcardUri?:string,addressbookId?:int|string,addressbookDisplayName?:string} $candidate
	 */
	public function confirmCandidate(int $bridgeId, array $candidate, string $reviewedBy): bool {
		$vcardUid = trim((string)$candidate['vcardUid']);
		if ($bridgeId <= 0 || $vcardUid === '') {
			return false;
		}

		return $this->updateReview($bridgeId, [
			'vcard_uid' => $vcardUid,
			'vcard_uri' => trim((string)($candidate['vcardUri'] ?? '')),
			'addressbook_id' => $this->normalizeNullableInt($candidate['addressbookId'] ?? null),
			'addressbook_display_name' => trim((string)($candidate['addressbookDisplayName'] ?? '')),
			'match_status' => 'matched',
			'match_method' => 'manual_review',
			'match_confidence' => 100,
			'review_status' => 'manually_matched',
			'reviewed_by' => $reviewedBy,
		]);
	}

	public function confirmManualVCardUid(int $bridgeId, string $vcardUid, string $reviewedBy): bool {
		$card = $this->findCardByUid($vcardUid);
		if ($bridgeId <= 0) {
			return false;
		}
		if ($card === null) {
			return $this->confirmReservedBridgeVCardUid($bridgeId, $vcardUid, $reviewedBy);
		}

		return $this->confirmCandidate($bridgeId, [
			'vcardUid' => $card['vcardUid'],
			'vcardUri' => $card['vcardUri'],
			'addressbookId' => $card['addressbookId'],
			'addressbookDisplayName' => $card['addressbookDisplayName'],
		], $reviewedBy);
	}

	private function confirmReservedBridgeVCardUid(int $bridgeId, string $vcardUid, string $reviewedBy): bool {
		$reservedUid = $this->findReservedBridgeVCardUid($vcardUid);
		if ($reservedUid === null) {
			return false;
		}

		return $this->updateReview($bridgeId, [
			'vcard_uid' => $reservedUid,
			'vcard_uri' => null,
			'addressbook_id' => null,
			'addressbook_display_name' => null,
			'match_status' => 'missing',
			'match_method' => 'shared_reserved_uid',
			'match_confidence' => 0,
			'review_status' => 'uid_reserved',
			'reviewed_by' => $reviewedBy,
		]);
	}

	public function markHistoricalWithoutVCard(int $bridgeId, string $reviewedBy): bool {
		if ($bridgeId <= 0) {
			return false;
		}

		return $this->updateReview($bridgeId, [
			'vcard_uid' => null,
			'vcard_uri' => null,
			'addressbook_id' => null,
			'addressbook_display_name' => null,
			'review_status' => 'historical_without_vcard',
			'reviewed_by' => $reviewedBy,
		]);
	}

	public function markIgnored(int $bridgeId, string $reviewedBy): bool {
		if ($bridgeId <= 0) {
			return false;
		}

		return $this->updateReview($bridgeId, [
			'review_status' => 'ignored',
			'reviewed_by' => $reviewedBy,
		]);
	}

	public function reserveGeneratedVCardUid(int $bridgeId, string $reviewedBy): ?string {
		if ($bridgeId <= 0) {
			return null;
		}

		$vcardUid = $this->generateFreeVCardUid();
		$saved = $this->updateReview($bridgeId, [
			'vcard_uid' => $vcardUid,
			'vcard_uri' => null,
			'addressbook_id' => null,
			'addressbook_display_name' => null,
			'match_status' => 'missing',
			'match_method' => 'generated_uid',
			'match_confidence' => 0,
			'review_status' => 'uid_reserved',
			'reviewed_by' => $reviewedBy,
		]);

		return $saved ? $vcardUid : null;
	}

	/**
	 * @return list<array<string,mixed>>
	 */
	public function searchCards(string $query, int $limit = 8): array {
		$query = trim($query);
		$limit = max(1, min(20, $limit));
		if (mb_strlen($query) < 2) {
			return [];
		}

		$like = '%' . $this->db->escapeLikeParameter(mb_strtolower($query)) . '%';
		$qb = $this->db->getQueryBuilder();
		$qb->selectAlias('c.id', 'card_id')
			->selectAlias('c.uid', 'card_uid')
			->addSelect('c.uri')
			->addSelect('c.addressbookid')
			->selectAlias('ab.displayname', 'addressbook_display_name')
			->from('cards', 'c')
			->leftJoin('c', 'addressbooks', 'ab', $qb->expr()->eq('ab.id', 'c.addressbookid'))
			->leftJoin('c', 'cards_properties', 'cp', $qb->expr()->eq('cp.cardid', 'c.id'))
			->where($qb->expr()->orX(
				$qb->expr()->like($qb->createFunction('LOWER(c.uid)'), $qb->createNamedParameter($like)),
				$qb->expr()->like($qb->createFunction('LOWER(cp.value)'), $qb->createNamedParameter($like)),
			))
			->groupBy('c.id')
			->addGroupBy('c.uid')
			->addGroupBy('c.uri')
			->addGroupBy('c.addressbookid')
			->addGroupBy('ab.displayname')
			->orderBy('ab.displayname', 'ASC')
			->addOrderBy('c.id', 'ASC')
			->setMaxResults($limit);

		$cards = $qb->executeQuery()->fetchAllAssociative();
		if ($cards === []) {
			return [];
		}

		$propertiesByCardId = $this->fetchCardProperties(array_map(
			static fn(array $card): int => (int)($card['card_id'] ?? 0),
			$cards
		));

		$results = [];
		foreach ($cards as $card) {
			$cardId = (int)($card['card_id'] ?? 0);
			$results[] = $this->formatCardSearchResult($card, $propertiesByCardId[$cardId] ?? []);
		}

		return $results;
	}

	/**
	 * @param array<string,mixed> $row
	 */
	public function buildSuggestedCardSearchQuery(array $row): string {
		$sourceType = (string)($row['sourceType'] ?? '');
		$company = trim((string)($row['company'] ?? ''));
		$displayName = trim((string)($row['displayName'] ?? ''));
		$email = trim((string)($row['email'] ?? ''));
		$phone = trim((string)($row['phone'] ?? ''));

		if (($sourceType === 'customer' || $sourceType === 'supplier') && $company !== '') {
			return $company;
		}
		if ($displayName !== '') {
			return $displayName;
		}
		if ($company !== '') {
			return $company;
		}
		if ($email !== '') {
			return $email;
		}

		return $phone;
	}

	/**
	 * @param list<int> $cardIds
	 * @return array<int,array<string,list<string>>>
	 */
	private function fetchCardProperties(array $cardIds): array {
		$cardIds = array_values(array_filter(array_unique($cardIds), static fn(int $id): bool => $id > 0));
		if ($cardIds === []) {
			return [];
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('cardid', 'name', 'value')
			->from('cards_properties')
			->where($qb->expr()->in('cardid', $qb->createNamedParameter($cardIds, IQueryBuilder::PARAM_INT_ARRAY)))
			->andWhere($qb->expr()->in('name', $qb->createNamedParameter(['UID', 'FN', 'N', 'ORG', 'EMAIL', 'TEL', 'ADR'], IQueryBuilder::PARAM_STR_ARRAY)))
			->orderBy('cardid', 'ASC')
			->addOrderBy('name', 'ASC');

		$propertiesByCardId = [];
		foreach ($qb->executeQuery()->fetchAllAssociative() as $row) {
			$cardId = (int)($row['cardid'] ?? 0);
			$name = (string)($row['name'] ?? '');
			$value = trim((string)($row['value'] ?? ''));
			if ($cardId <= 0 || $name === '' || $value === '') {
				continue;
			}

			$propertiesByCardId[$cardId][$name][] = $value;
		}

		return $propertiesByCardId;
	}

	/**
	 * @param array<string,mixed> $card
	 * @param array<string,list<string>> $properties
	 * @return array<string,mixed>
	 */
	private function formatCardSearchResult(array $card, array $properties): array {
		$vcardUid = trim((string)($properties['UID'][0] ?? $card['card_uid'] ?? ''));
		$names = $this->normalizeStringList($properties['FN'] ?? []);
		if ($names === []) {
			$names = $this->normalizeStringList($properties['N'] ?? []);
		}

		return [
			'vcardUid' => $vcardUid,
			'vcardUri' => trim((string)($card['uri'] ?? '')),
			'addressbookId' => $this->normalizeNullableInt($card['addressbookid'] ?? null),
			'addressbookDisplayName' => trim((string)($card['addressbook_display_name'] ?? '')),
			'names' => $names,
			'organizations' => $this->normalizeStringList($properties['ORG'] ?? []),
			'emails' => $this->normalizeStringList($properties['EMAIL'] ?? []),
			'phones' => $this->normalizeStringList($properties['TEL'] ?? []),
			'addresses' => $this->normalizeStringList($properties['ADR'] ?? []),
		];
	}

	private function generateFreeVCardUid(): string {
		for ($attempt = 0; $attempt < 25; $attempt++) {
			$vcardUid = $this->generateUuidV4();
			if (!$this->vCardUidExists($vcardUid)) {
				return $vcardUid;
			}
		}

		throw new \RuntimeException('Es konnte keine freie vCard-UID erzeugt werden.');
	}

	private function generateUuidV4(): string {
		$bytes = random_bytes(16);
		$bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
		$bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
		$hex = bin2hex($bytes);

		return substr($hex, 0, 8)
			. '-' . substr($hex, 8, 4)
			. '-' . substr($hex, 12, 4)
			. '-' . substr($hex, 16, 4)
			. '-' . substr($hex, 20);
	}

	private function vCardUidExists(string $vcardUid): bool {
		return $this->vCardUidExistsInCards($vcardUid) || $this->vCardUidExistsInBridge($vcardUid);
	}

	private function vCardUidExistsInCards(string $vcardUid): bool {
		$qb = $this->db->getQueryBuilder();
		$qb->selectAlias($qb->createFunction('COUNT(*)'), 'row_count')
			->from('cards', 'c')
			->leftJoin('c', 'cards_properties', 'cp', $qb->expr()->andX(
				$qb->expr()->eq('cp.cardid', 'c.id'),
				$qb->expr()->eq('cp.name', $qb->createNamedParameter('UID'))
			))
			->where($qb->expr()->orX(
				$qb->expr()->eq('c.uid', $qb->createNamedParameter($vcardUid)),
				$qb->expr()->eq('cp.value', $qb->createNamedParameter($vcardUid)),
			));

		return (int)$qb->executeQuery()->fetchOne() > 0;
	}

	private function vCardUidExistsInBridge(string $vcardUid): bool {
		$qb = $this->db->getQueryBuilder();
		$qb->selectAlias($qb->createFunction('COUNT(*)'), 'row_count')
			->from('team4all_work4all_contact_bridge')
			->where($qb->expr()->eq('vcard_uid', $qb->createNamedParameter($vcardUid)));

		return (int)$qb->executeQuery()->fetchOne() > 0;
	}

	private function tableExists(): bool {
		try {
			$qb = $this->db->getQueryBuilder();
			$qb->selectAlias($qb->createFunction('COUNT(*)'), 'row_count')
				->from('team4all_work4all_contact_bridge')
				->setMaxResults(1);
			$qb->executeQuery()->fetchOne();
			return true;
		} catch (\Throwable) {
			return false;
		}
	}

	private function countAll(): int {
		$qb = $this->db->getQueryBuilder();
		$qb->selectAlias($qb->createFunction('COUNT(*)'), 'row_count')
			->from('team4all_work4all_contact_bridge');

		return (int)$qb->executeQuery()->fetchOne();
	}

	/**
	 * @return array<string,int>
	 */
	private function countBy(string $field): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select($field)
			->selectAlias($qb->createFunction('COUNT(*)'), 'row_count')
			->from('team4all_work4all_contact_bridge')
			->groupBy($field)
			->orderBy($field, 'ASC');

		$result = [];
		foreach ($qb->executeQuery()->fetchAllAssociative() as $row) {
			$result[(string)($row[$field] ?? '')] = (int)($row['row_count'] ?? 0);
		}

		return $result;
	}

	private function countFiltered(string $reviewStatus, string $matchStatus, string $sourceType, string $query): int {
		$qb = $this->db->getQueryBuilder();
		$qb->selectAlias($qb->createFunction('COUNT(*)'), 'row_count')
			->from('team4all_work4all_contact_bridge');
		$this->addFilters($qb, $reviewStatus, $matchStatus, $sourceType, $query);

		return (int)$qb->executeQuery()->fetchOne();
	}

	private function addFilters(IQueryBuilder $qb, string $reviewStatus, string $matchStatus, string $sourceType, string $query): void {
		if ($reviewStatus !== 'all') {
			$qb->andWhere($qb->expr()->eq('review_status', $qb->createNamedParameter($reviewStatus)));
		}
		if ($matchStatus !== 'all') {
			$qb->andWhere($qb->expr()->eq('match_status', $qb->createNamedParameter($matchStatus)));
		}
		if ($sourceType !== 'all') {
			$qb->andWhere($qb->expr()->eq('source_type', $qb->createNamedParameter($sourceType)));
		}
		if ($query !== '') {
			$like = '%' . $this->db->escapeLikeParameter($query) . '%';
			$qb->andWhere($qb->expr()->orX(
				$qb->expr()->like('source_display_name', $qb->createNamedParameter($like)),
				$qb->expr()->like('source_company', $qb->createNamedParameter($like)),
				$qb->expr()->like('source_email', $qb->createNamedParameter($like)),
				$qb->expr()->like('source_phone', $qb->createNamedParameter($like)),
				$qb->expr()->like('source_postal_code', $qb->createNamedParameter($like)),
				$qb->expr()->like('source_locality', $qb->createNamedParameter($like)),
			));
		}
	}

	/**
	 * @param array<string,mixed> $row
	 * @return array<string,mixed>
	 */
	private function formatRow(array $row): array {
		$candidates = json_decode((string)($row['candidate_payload_json'] ?? ''), true);
		if (!is_array($candidates)) {
			$candidates = [];
		}

		return [
			'id' => (int)($row['id'] ?? 0),
			'sourceDatabase' => (string)($row['source_database'] ?? ''),
			'sourceTable' => (string)($row['source_table'] ?? ''),
			'sourceType' => (string)($row['source_type'] ?? ''),
			'sourceId' => (string)($row['source_id'] ?? ''),
			'parentSourceTable' => (string)($row['parent_source_table'] ?? ''),
			'parentSourceId' => (string)($row['parent_source_id'] ?? ''),
			'displayName' => (string)($row['source_display_name'] ?? ''),
			'company' => (string)($row['source_company'] ?? ''),
			'email' => (string)($row['source_email'] ?? ''),
			'phone' => (string)($row['source_phone'] ?? ''),
			'postalCode' => (string)($row['source_postal_code'] ?? ''),
			'locality' => (string)($row['source_locality'] ?? ''),
			'vcardUid' => (string)($row['vcard_uid'] ?? ''),
			'vcardUri' => (string)($row['vcard_uri'] ?? ''),
			'addressbookId' => $this->normalizeNullableInt($row['addressbook_id'] ?? null),
			'addressbookDisplayName' => (string)($row['addressbook_display_name'] ?? ''),
			'matchStatus' => (string)($row['match_status'] ?? ''),
			'matchMethod' => (string)($row['match_method'] ?? ''),
			'matchConfidence' => (int)($row['match_confidence'] ?? 0),
			'candidateCount' => (int)($row['candidate_count'] ?? 0),
			'candidates' => array_values(array_filter(array_map([$this, 'formatCandidate'], $candidates))),
			'matchNotes' => (string)($row['match_notes'] ?? ''),
			'reviewStatus' => (string)($row['review_status'] ?? ''),
			'reviewedBy' => (string)($row['reviewed_by'] ?? ''),
			'reviewedAt' => $this->formatDateTime($row['reviewed_at'] ?? null),
		];
	}

	/**
	 * @param mixed $candidate
	 * @return array<string,mixed>|null
	 */
	private function formatCandidate(mixed $candidate): ?array {
		if (!is_array($candidate)) {
			return null;
		}
		$vcardUid = trim((string)($candidate['vcard_uid'] ?? ''));
		if ($vcardUid === '') {
			return null;
		}

		return [
			'vcardUid' => $vcardUid,
			'vcardUri' => trim((string)($candidate['vcard_uri'] ?? '')),
			'addressbookId' => $this->normalizeNullableInt($candidate['addressbook_id'] ?? null),
			'addressbookDisplayName' => trim((string)($candidate['addressbook_display_name'] ?? '')),
			'names' => $this->normalizeStringList($candidate['fns'] ?? []),
			'organizations' => $this->normalizeStringList($candidate['orgs'] ?? []),
			'emails' => $this->normalizeStringList($candidate['emails'] ?? []),
			'phones' => $this->normalizeStringList($candidate['phones'] ?? []),
			'addresses' => $this->normalizeStringList($candidate['addresses'] ?? []),
		];
	}

	/**
	 * @param mixed $value
	 * @return list<string>
	 */
	private function normalizeStringList(mixed $value): array {
		if (!is_array($value)) {
			return [];
		}

		return array_values(array_filter(array_map(
			static fn(mixed $item): string => trim((string)$item),
			$value
		), static fn(string $item): bool => $item !== ''));
	}

	/**
	 * @return array{vcardUid:string,vcardUri:string,addressbookId:int,addressbookDisplayName:string}|null
	 */
	private function findCardByUid(string $vcardUid): ?array {
		$vcardUid = trim($vcardUid);
		if ($vcardUid === '') {
			return null;
		}

		$qb = $this->db->getQueryBuilder();
		$qb->selectAlias('c.uid', 'card_uid')
			->addSelect('c.uri')
			->addSelect('c.addressbookid')
			->selectAlias('ab.displayname', 'addressbook_display_name')
			->from('cards', 'c')
			->leftJoin('c', 'addressbooks', 'ab', $qb->expr()->eq('ab.id', 'c.addressbookid'))
			->leftJoin('c', 'cards_properties', 'cp', $qb->expr()->andX(
				$qb->expr()->eq('cp.cardid', 'c.id'),
				$qb->expr()->eq('cp.name', $qb->createNamedParameter('UID'))
			))
			->where($qb->expr()->orX(
				$qb->expr()->eq('c.uid', $qb->createNamedParameter($vcardUid)),
				$qb->expr()->eq('cp.value', $qb->createNamedParameter($vcardUid)),
			))
			->setMaxResults(1);

		$row = $qb->executeQuery()->fetchAssociative();
		if (!is_array($row)) {
			return null;
		}

		return [
			'vcardUid' => trim((string)($row['card_uid'] ?? $vcardUid)) ?: $vcardUid,
			'vcardUri' => trim((string)($row['uri'] ?? '')),
			'addressbookId' => (int)($row['addressbookid'] ?? 0),
			'addressbookDisplayName' => trim((string)($row['addressbook_display_name'] ?? '')),
		];
	}

	private function findReservedBridgeVCardUid(string $vcardUid): ?string {
		$vcardUid = trim($vcardUid);
		if ($vcardUid === '') {
			return null;
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('vcard_uid')
			->from('team4all_work4all_contact_bridge')
			->where($qb->expr()->eq('vcard_uid', $qb->createNamedParameter($vcardUid)))
			->andWhere($qb->expr()->eq('review_status', $qb->createNamedParameter('uid_reserved')))
			->setMaxResults(1);

		$row = $qb->executeQuery()->fetchAssociative();
		if (!is_array($row)) {
			return null;
		}

		$reservedUid = trim((string)($row['vcard_uid'] ?? ''));
		return $reservedUid !== '' ? $reservedUid : null;
	}

	/**
	 * @param array<string,mixed> $changes
	 */
	private function updateReview(int $bridgeId, array $changes): bool {
		$now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
		$qb = $this->db->getQueryBuilder();
		$qb->update('team4all_work4all_contact_bridge')
			->where($qb->expr()->eq('id', $qb->createNamedParameter($bridgeId, IQueryBuilder::PARAM_INT)));

		foreach ($changes as $field => $value) {
			if ($field === 'addressbook_id' || $field === 'match_confidence') {
				$type = IQueryBuilder::PARAM_INT;
			} else {
				$type = IQueryBuilder::PARAM_STR;
			}
			$qb->set($field, $value === null ? $qb->createNamedParameter(null) : $qb->createNamedParameter($value, $type));
		}
		$qb->set('reviewed_at', $qb->createNamedParameter($now));
		$qb->set('updated_at', $qb->createNamedParameter($now));

		return $qb->executeStatement() > 0;
	}

	private function normalizeFilter(string $value): string {
		$value = trim($value);
		return $value !== '' ? $value : 'all';
	}

	private function normalizeNullableInt(mixed $value): ?int {
		if ($value === null || $value === '') {
			return null;
		}

		$intValue = (int)$value;
		return $intValue > 0 ? $intValue : null;
	}

	private function formatDateTime(mixed $value): string {
		if ($value instanceof \DateTimeInterface) {
			return $value->format('Y-m-d H:i:s');
		}

		return trim((string)$value);
	}
}

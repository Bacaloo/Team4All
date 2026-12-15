<?php

declare(strict_types=1);

namespace OCA\Team4All\Db;

use OCA\Team4All\Service\MailReferenceService;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<MailReference>
 */
class MailReferenceMapper extends QBMapper {
	private const CONTACT_UID_QUERY_CHUNK_SIZE = 900;

	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'team4all_mail_reference', MailReference::class);
	}

	/**
	 * @param list<string> $contactUids
	 * @return list<MailReference>
	 */
	public function findByContactUids(array $contactUids): array {
		$contactUids = array_values(array_filter(array_map('trim', $contactUids), static fn(string $uid): bool => $uid !== ''));
		if ($contactUids === []) {
			return [];
		}

		$mailReferences = [];
		foreach (array_chunk($contactUids, self::CONTACT_UID_QUERY_CHUNK_SIZE) as $contactUidChunk) {
			$qb = $this->db->getQueryBuilder();
			$qb->select('*')
				->from($this->getTableName())
				->where($qb->expr()->orX(
					$qb->expr()->in('contact_uid', $qb->createNamedParameter($contactUidChunk, IQueryBuilder::PARAM_STR_ARRAY)),
					$qb->expr()->in('secondary_contact_uid', $qb->createNamedParameter($contactUidChunk, IQueryBuilder::PARAM_STR_ARRAY)),
				))
				->orderBy('mail_date', 'DESC')
				->addOrderBy('subject', 'ASC')
				->addOrderBy('file_name', 'ASC');

			$mailReferences = array_merge($mailReferences, $this->findEntities($qb));
		}

		usort($mailReferences, static function (MailReference $left, MailReference $right): int {
			return ($right->getMailDate()?->getTimestamp() ?? PHP_INT_MIN) <=> ($left->getMailDate()?->getTimestamp() ?? PHP_INT_MIN)
				?: strcmp((string)$left->getSubject(), (string)$right->getSubject())
				?: strcmp($left->getFileName(), $right->getFileName());
		});

		return $mailReferences;
	}

	/**
	 * @return list<MailReference>
	 */
	public function findVisibleUnassignedPage(int $limit, int $offset, string $currentUserUid = '', bool $includePrivate = false): array {
		$limit = max(1, min(500, $limit));
		$offset = max(0, $offset);

		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('contact_uid', $qb->createNamedParameter(MailReferenceService::UNASSIGNED_CONTACT_UID)))
			->orderBy('mail_date', 'DESC')
			->addOrderBy('subject', 'ASC')
			->addOrderBy('file_name', 'ASC')
			->setMaxResults($limit)
			->setFirstResult($offset);

		$this->addMailVisibilityCondition($qb, $currentUserUid, $includePrivate);

		return $this->findEntities($qb);
	}

	public function countVisibleUnassigned(string $currentUserUid = '', bool $includePrivate = false): int {
		$qb = $this->db->getQueryBuilder();
		$qb->selectAlias($qb->createFunction('COUNT(*)'), 'row_count')
			->from($this->getTableName())
			->where($qb->expr()->eq('contact_uid', $qb->createNamedParameter(MailReferenceService::UNASSIGNED_CONTACT_UID)));

		$this->addMailVisibilityCondition($qb, $currentUserUid, $includePrivate);

		return (int)$qb->executeQuery()->fetchOne();
	}

	public function findOneByStoragePath(string $storagePath): ?MailReference {
		$storagePath = trim($storagePath);
		if ($storagePath === '') {
			return null;
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('storage_path', $qb->createNamedParameter($storagePath)))
			->setMaxResults(1);

		try {
			return $this->findEntity($qb);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			return null;
		}
	}

	public function findOneByFileNameAndContactUid(string $fileName, string $contactUid): ?MailReference {
		$fileName = trim($fileName);
		$contactUid = trim($contactUid);
		if ($fileName === '' || $contactUid === '') {
			return null;
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('file_name', $qb->createNamedParameter($fileName)))
			->andWhere($qb->expr()->orX(
				$qb->expr()->eq('contact_uid', $qb->createNamedParameter($contactUid)),
				$qb->expr()->eq('secondary_contact_uid', $qb->createNamedParameter($contactUid)),
			))
			->orderBy('id', 'ASC')
			->setMaxResults(1);

		try {
			return $this->findEntity($qb);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			return null;
		}
	}

	/** Read the authoritative queue state; archived metadata can lag behind a worker. */
	public function findDispatch(int $id): ?array {
		$q = $this->db->getQueryBuilder();
		$d = $q->select('*')->from('team4all_dispatch')->where($q->expr()->eq('id', $q->createNamedParameter($id)))->executeQuery()->fetch();
		if (!$d) return null;
		$d['snapshot'] = json_decode($d['snapshot'], true, 512, JSON_THROW_ON_ERROR);
		$q = $this->db->getQueryBuilder();
		$d['items'] = $q->select('*')->from('team4all_dispatch_item')->where($q->expr()->eq('dispatch_id', $q->createNamedParameter($id)))->executeQuery()->fetchAll();
		return $d;
	}

	/** @return list<MailReference> */
	public function findByDispatchId(int $id): array {
		$q = $this->db->getQueryBuilder();
		$q->select('*')->from($this->getTableName())->where($q->expr()->eq('dispatch_id', $q->createNamedParameter($id)));
		return $this->findEntities($q);
	}

	private function addMailVisibilityCondition(IQueryBuilder $qb, string $currentUserUid, bool $includePrivate): void {
		if ($includePrivate) {
			return;
		}

		$visibleConditions = [
			$qb->expr()->isNull('private_flag'),
			$qb->expr()->eq('private_flag', $qb->createNamedParameter(0, IQueryBuilder::PARAM_INT)),
		];

		$currentUserUid = trim($currentUserUid);
		if ($currentUserUid !== '') {
			$visibleConditions[] = $qb->expr()->eq('private_owner_uid', $qb->createNamedParameter($currentUserUid));
		}

		$qb->andWhere($qb->expr()->orX(...$visibleConditions));
	}
}

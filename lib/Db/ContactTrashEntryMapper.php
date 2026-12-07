<?php

declare(strict_types=1);

namespace OCA\Team4All\Db;

use DateTime;
use DateTimeInterface;
use DateTimeZone;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\AppFramework\Db\QBMapper;
use OCP\IDBConnection;

/**
 * @extends QBMapper<ContactTrashEntry>
 */
class ContactTrashEntryMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'team4all_contact_trash', ContactTrashEntry::class);
	}

	public function findOneById(int $id): ?ContactTrashEntry {
		if ($id <= 0) {
			return null;
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id)));

		try {
			return $this->findEntity($qb);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			return null;
		}
	}

	/**
	 * @return list<ContactTrashEntry>
	 */
	public function findActive(int $limit = 50): array {
		if ($limit <= 0) {
			return [];
		}

		$now = new DateTime('now', new DateTimeZone('UTC'));
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->isNull('restored_at'))
			->andWhere($qb->expr()->gte('restore_until_at', $qb->createNamedParameter($now->format('Y-m-d H:i:s'))))
			->orderBy('created_at', 'DESC')
			->setMaxResults($limit);

		return $this->findEntities($qb);
	}

	/**
	 * @return list<ContactTrashEntry>
	 */
	public function findActiveByCreatedBy(string $createdBy, int $limit = 50): array {
		$createdBy = trim($createdBy);
		if ($createdBy === '' || $limit <= 0) {
			return [];
		}

		$now = new DateTime('now', new DateTimeZone('UTC'));
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->isNull('restored_at'))
			->andWhere($qb->expr()->eq('created_by', $qb->createNamedParameter($createdBy)))
			->andWhere($qb->expr()->gte('restore_until_at', $qb->createNamedParameter($now->format('Y-m-d H:i:s'))))
			->orderBy('created_at', 'DESC')
			->setMaxResults($limit);

		return $this->findEntities($qb);
	}

	public function deleteExpired(DateTimeInterface $now): int {
		$qb = $this->db->getQueryBuilder();
		$qb->delete($this->getTableName())
			->where($qb->expr()->lt('restore_until_at', $qb->createNamedParameter($now->format('Y-m-d H:i:s'))));

		return $qb->executeStatement();
	}
}

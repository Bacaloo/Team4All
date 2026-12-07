<?php

declare(strict_types=1);

namespace OCA\Team4All\Db;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\AppFramework\Db\QBMapper;
use OCP\IDBConnection;

/** @extends QBMapper<CollectionItem> */
class CollectionItemMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'team4all_collection_item', CollectionItem::class);
	}

	/** @return list<CollectionItem> */
	public function findByOwner(string $ownerUid): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from($this->getTableName())
			->where($qb->expr()->eq('owner_uid', $qb->createNamedParameter($ownerUid)))
			->orderBy('created_at', 'ASC')->addOrderBy('id', 'ASC');
		return $this->findEntities($qb);
	}

	public function findOneByOwnerAndSource(string $ownerUid, string $itemType, string $sourceKey): ?CollectionItem {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from($this->getTableName())
			->where($qb->expr()->eq('owner_uid', $qb->createNamedParameter($ownerUid)))
			->andWhere($qb->expr()->eq('item_type', $qb->createNamedParameter($itemType)))
			->andWhere($qb->expr()->eq('source_key', $qb->createNamedParameter($sourceKey)))
			->setMaxResults(1);
		try {
			return $this->findEntity($qb);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			return null;
		}
	}

	public function findOneByIdAndOwner(int $id, string $ownerUid): ?CollectionItem {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from($this->getTableName())
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id)))
			->andWhere($qb->expr()->eq('owner_uid', $qb->createNamedParameter($ownerUid)))
			->setMaxResults(1);
		try {
			return $this->findEntity($qb);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			return null;
		}
	}

	public function deleteByOwner(string $ownerUid): int {
		$qb = $this->db->getQueryBuilder();
		$qb->delete($this->getTableName())
			->where($qb->expr()->eq('owner_uid', $qb->createNamedParameter($ownerUid)));
		return $qb->executeStatement();
	}
}

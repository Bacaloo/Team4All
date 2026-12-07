<?php

declare(strict_types=1);

namespace OCA\Team4All\Db;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\AppFramework\Db\QBMapper;
use OCP\IDBConnection;

/** @extends QBMapper<CollectionState> */
class CollectionStateMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'team4all_collection_state', CollectionState::class);
	}

	public function findOneByOwner(string $ownerUid): ?CollectionState {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from($this->getTableName())
			->where($qb->expr()->eq('owner_uid', $qb->createNamedParameter($ownerUid)))
			->setMaxResults(1);
		try {
			return $this->findEntity($qb);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			return null;
		}
	}
}

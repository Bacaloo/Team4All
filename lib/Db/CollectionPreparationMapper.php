<?php

declare(strict_types=1);

namespace OCA\Team4All\Db;

use DateTimeInterface;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\AppFramework\Db\QBMapper;
use OCP\IDBConnection;

/** @extends QBMapper<CollectionPreparation> */
class CollectionPreparationMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'team4all_collection_preparation', CollectionPreparation::class);
	}

	public function findOneByTokenAndOwner(string $token, string $ownerUid): ?CollectionPreparation {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from($this->getTableName())
			->where($qb->expr()->eq('token', $qb->createNamedParameter($token)))
			->andWhere($qb->expr()->eq('owner_uid', $qb->createNamedParameter($ownerUid)))
			->setMaxResults(1);
		try {
			return $this->findEntity($qb);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			return null;
		}
	}

	public function findOneByToken(string $token): ?CollectionPreparation {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from($this->getTableName())
			->where($qb->expr()->eq('token', $qb->createNamedParameter($token)))
			->setMaxResults(1);
		try {
			return $this->findEntity($qb);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			return null;
		}
	}

	/** @return list<CollectionPreparation> */
	public function findExpired(DateTimeInterface $before, int $limit = 100): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from($this->getTableName())
			->where($qb->expr()->lt('expires_at', $qb->createNamedParameter($before->format('Y-m-d H:i:s'))))
			->orderBy('expires_at', 'ASC')
			->setMaxResults(max(1, $limit));
		return $this->findEntities($qb);
	}
}

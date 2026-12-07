<?php

declare(strict_types=1);

namespace OCA\Team4All\Db;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<ImapAccount>
 */
class ImapAccountMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'team4all_imap_account', ImapAccount::class);
	}

	/**
	 * @return list<ImapAccount>
	 */
	public function findByUserUid(string $userUid, bool $onlyActive = false): array {
		$userUid = trim($userUid);
		if ($userUid === '') {
			return [];
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('user_uid', $qb->createNamedParameter($userUid)))
			->orderBy('label', 'ASC')
			->addOrderBy('id', 'ASC');

		if ($onlyActive) {
			$qb->andWhere($qb->expr()->eq('active_flag', $qb->createNamedParameter(1, IQueryBuilder::PARAM_INT)));
		}

		return $this->findEntities($qb);
	}

	public function findOneByIdAndUserUid(int $id, string $userUid): ?ImapAccount {
		$userUid = trim($userUid);
		if ($id <= 0 || $userUid === '') {
			return null;
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('user_uid', $qb->createNamedParameter($userUid)));

		try {
			return $this->findEntity($qb);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			return null;
		}
	}
}

<?php

declare(strict_types=1);

namespace OCA\Team4All\Db;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\AppFramework\Db\QBMapper;
use OCP\IDBConnection;

/** @extends QBMapper<TeamLeaderAssignment> */
class TeamLeaderAssignmentMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'team4all_team_leader', TeamLeaderAssignment::class);
	}

	public function findOneByCompanyKey(string $companyKey): ?TeamLeaderAssignment {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from($this->getTableName())
			->where($qb->expr()->eq('company_key', $qb->createNamedParameter($companyKey)))
			->setMaxResults(1);
		try {
			return $this->findEntity($qb);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			return null;
		}
	}

	/** @return list<TeamLeaderAssignment> */
	public function findAllAssignments(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from($this->getTableName())->orderBy('company_label', 'ASC');
		return $this->findEntities($qb);
	}
}

<?php

declare(strict_types=1);

namespace OCA\Team4All\Db;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\MultipleObjectsReturnedException;
use OCP\AppFramework\Db\QBMapper;
use OCP\IDBConnection;

/**
 * @extends QBMapper<ContactMeta>
 */
class ContactMetaMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'team4all_contact_meta', ContactMeta::class);
	}

	public function findOneByNcUserIdAndContactUid(string $ncUserId, string $contactUid): ?ContactMeta {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('nc_user_id', $qb->createNamedParameter($ncUserId)))
			->andWhere($qb->expr()->eq('contact_uid', $qb->createNamedParameter($contactUid)));

		try {
			return $this->findEntity($qb);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			return null;
		}
	}

	public function findOneByContactUid(string $contactUid): ?ContactMeta {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('contact_uid', $qb->createNamedParameter($contactUid)))
			->orderBy('updated_at', 'DESC')
			->setMaxResults(1);

		try {
			return $this->findEntity($qb);
		} catch (DoesNotExistException|MultipleObjectsReturnedException) {
			return null;
		}
	}

	/**
	 * @return list<ContactMeta>
	 */
	public function findByContactUid(string $contactUid): array {
		$contactUid = trim($contactUid);
		if ($contactUid === '') {
			return [];
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('contact_uid', $qb->createNamedParameter($contactUid)))
			->orderBy('updated_at', 'DESC');

		return $this->findEntities($qb);
	}
}

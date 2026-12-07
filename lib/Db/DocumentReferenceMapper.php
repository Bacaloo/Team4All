<?php

declare(strict_types=1);

namespace OCA\Team4All\Db;

use OCA\Team4All\Service\DocumentReferenceSyncService;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<DocumentReference>
 */
class DocumentReferenceMapper extends QBMapper {
	private const CONTACT_UID_QUERY_CHUNK_SIZE = 900;

	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'team4all_document_reference', DocumentReference::class);
	}

	/**
	 * @param list<string> $contactUids
	 * @return list<DocumentReference>
	 */
	public function findByContactUids(array $contactUids): array {
		$contactUids = array_values(array_filter(array_map('trim', $contactUids), static fn(string $uid): bool => $uid !== ''));
		if ($contactUids === []) {
			return [];
		}

		$documentReferences = [];
		foreach (array_chunk($contactUids, self::CONTACT_UID_QUERY_CHUNK_SIZE) as $contactUidChunk) {
			$qb = $this->db->getQueryBuilder();
			$qb->select('*')
				->from($this->getTableName())
				->where($qb->expr()->orX(
					$qb->expr()->in('contact_uid', $qb->createNamedParameter($contactUidChunk, IQueryBuilder::PARAM_STR_ARRAY)),
					$qb->expr()->in('secondary_contact_uid', $qb->createNamedParameter($contactUidChunk, IQueryBuilder::PARAM_STR_ARRAY)),
				))
				->orderBy('document_created_at', 'DESC')
				->addOrderBy('subject', 'ASC')
				->addOrderBy('file_name', 'ASC');

			$documentReferences = array_merge($documentReferences, $this->findEntities($qb));
		}

		usort($documentReferences, static function (DocumentReference $left, DocumentReference $right): int {
			return ($right->getDocumentCreatedAt()?->getTimestamp() ?? PHP_INT_MIN) <=> ($left->getDocumentCreatedAt()?->getTimestamp() ?? PHP_INT_MIN)
				?: strcmp((string)$left->getSubject(), (string)$right->getSubject())
				?: strcmp($left->getFileName(), $right->getFileName());
		});

		return $documentReferences;
	}

	/**
	 * @return list<DocumentReference>
	 */
	public function findAllReferences(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->orderBy('file_name', 'ASC')
			->addOrderBy('contact_uid', 'ASC')
			->addOrderBy('secondary_contact_uid', 'ASC')
			->addOrderBy('id', 'ASC');

		return $this->findEntities($qb);
	}

	/**
	 * @return list<DocumentReference>
	 */
	public function findUnassigned(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('contact_uid', $qb->createNamedParameter(DocumentReferenceSyncService::UNASSIGNED_CONTACT_UID)))
			->orderBy('document_created_at', 'DESC')
			->addOrderBy('subject', 'ASC')
			->addOrderBy('file_name', 'ASC');

		return $this->findEntities($qb);
	}

	/**
	 * @return list<DocumentReference>
	 */
	public function findVisibleUnassignedPage(int $limit, int $offset, string $currentUserUid = '', bool $includePrivate = false): array {
		$limit = max(1, min(500, $limit));
		$offset = max(0, $offset);

		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('contact_uid', $qb->createNamedParameter(DocumentReferenceSyncService::UNASSIGNED_CONTACT_UID)))
			->orderBy('document_created_at', 'DESC')
			->addOrderBy('subject', 'ASC')
			->addOrderBy('file_name', 'ASC')
			->setMaxResults($limit)
			->setFirstResult($offset);

		$this->addDocumentVisibilityCondition($qb, $currentUserUid, $includePrivate);

		return $this->findEntities($qb);
	}

	/**
	 * @return list<DocumentReference>
	 */
	public function findByContactUid(string $contactUid): array {
		$contactUid = trim($contactUid);
		if ($contactUid === '') {
			return [];
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->orX(
				$qb->expr()->eq('contact_uid', $qb->createNamedParameter($contactUid)),
				$qb->expr()->eq('secondary_contact_uid', $qb->createNamedParameter($contactUid)),
			))
			->orderBy('document_created_at', 'DESC')
			->addOrderBy('subject', 'ASC')
			->addOrderBy('file_name', 'ASC');

		return $this->findEntities($qb);
	}

	/**
	 * @return list<DocumentReference>
	 */
	public function findByFileName(string $fileName): array {
		$fileName = trim($fileName);
		if ($fileName === '') {
			return [];
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('file_name', $qb->createNamedParameter($fileName)))
			->orderBy('id', 'ASC');

		return $this->findEntities($qb);
	}

	/**
	 * @return list<DocumentReference>
	 */
	public function findByFileNameOrStoragePathSearch(string $query, int $limit = 100): array {
		$query = trim($query);
		if ($query === '') {
			return [];
		}

		$limit = max(1, min(500, $limit));
		$likeQuery = '%' . $this->db->escapeLikeParameter($query) . '%';

		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->orX(
				$qb->expr()->like('file_name', $qb->createNamedParameter($likeQuery)),
				$qb->expr()->like('storage_path', $qb->createNamedParameter($likeQuery)),
			))
			->orderBy('document_created_at', 'DESC')
			->addOrderBy('file_name', 'ASC')
			->setMaxResults($limit);

		return $this->findEntities($qb);
	}

	/**
	 * @return list<DocumentReference>
	 */
	public function findByStoragePath(string $storagePath): array {
		$storagePath = trim($storagePath);
		if ($storagePath === '') {
			return [];
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('storage_path', $qb->createNamedParameter($storagePath)))
			->orderBy('id', 'ASC');

		return $this->findEntities($qb);
	}

	public function findOneByFileName(string $fileName): ?DocumentReference {
		$fileName = trim($fileName);
		if ($fileName === '') {
			return null;
		}

		return $this->selectPreferredReference($this->findByFileName($fileName));
	}

	public function findOneByStoragePath(string $storagePath): ?DocumentReference {
		$storagePath = trim($storagePath);
		if ($storagePath === '') {
			return null;
		}

		return $this->selectPreferredReference($this->findByStoragePath($storagePath));
	}

	public function findOneByFileNameAndContactUid(string $fileName, string $contactUid): ?DocumentReference {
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
			->orderBy('id', 'ASC');

		return $this->selectPreferredReference($this->findEntities($qb), $contactUid);
	}

	public function findOneByStoragePathAndContactUid(string $storagePath, string $contactUid): ?DocumentReference {
		$storagePath = trim($storagePath);
		$contactUid = trim($contactUid);
		if ($storagePath === '' || $contactUid === '') {
			return null;
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('storage_path', $qb->createNamedParameter($storagePath)))
			->andWhere($qb->expr()->orX(
				$qb->expr()->eq('contact_uid', $qb->createNamedParameter($contactUid)),
				$qb->expr()->eq('secondary_contact_uid', $qb->createNamedParameter($contactUid)),
			))
			->orderBy('id', 'ASC');

		return $this->selectPreferredReference($this->findEntities($qb), $contactUid);
	}

	public function countAll(): int {
		$qb = $this->db->getQueryBuilder();
		$qb->selectAlias($qb->createFunction('COUNT(*)'), 'row_count')
			->from($this->getTableName());

		return (int)$qb->executeQuery()->fetchOne();
	}

	public function countUnassigned(): int {
		$qb = $this->db->getQueryBuilder();
		$qb->selectAlias($qb->createFunction('COUNT(*)'), 'row_count')
			->from($this->getTableName())
			->where($qb->expr()->eq('contact_uid', $qb->createNamedParameter(DocumentReferenceSyncService::UNASSIGNED_CONTACT_UID)));

		return (int)$qb->executeQuery()->fetchOne();
	}

	public function countVisibleUnassigned(string $currentUserUid = '', bool $includePrivate = false): int {
		$qb = $this->db->getQueryBuilder();
		$qb->selectAlias($qb->createFunction('COUNT(*)'), 'row_count')
			->from($this->getTableName())
			->where($qb->expr()->eq('contact_uid', $qb->createNamedParameter(DocumentReferenceSyncService::UNASSIGNED_CONTACT_UID)));

		$this->addDocumentVisibilityCondition($qb, $currentUserUid, $includePrivate);

		return (int)$qb->executeQuery()->fetchOne();
	}

	private function addDocumentVisibilityCondition(IQueryBuilder $qb, string $currentUserUid, bool $includePrivate): void {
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

	/**
	 * @param list<DocumentReference> $references
	 */
	private function selectPreferredReference(array $references, string $preferredContactUid = ''): ?DocumentReference {
		if ($references === []) {
			return null;
		}

		$preferredContactUid = trim($preferredContactUid);
		usort($references, static function (DocumentReference $left, DocumentReference $right) use ($preferredContactUid): int {
			if ($preferredContactUid !== '') {
				$leftPrimary = trim($left->getContactUid()) === $preferredContactUid ? 0 : 1;
				$rightPrimary = trim($right->getContactUid()) === $preferredContactUid ? 0 : 1;
				if ($leftPrimary !== $rightPrimary) {
					return $leftPrimary <=> $rightPrimary;
				}
			}

			$leftUnassigned = trim($left->getContactUid()) === DocumentReferenceSyncService::UNASSIGNED_CONTACT_UID ? 1 : 0;
			$rightUnassigned = trim($right->getContactUid()) === DocumentReferenceSyncService::UNASSIGNED_CONTACT_UID ? 1 : 0;
			if ($leftUnassigned !== $rightUnassigned) {
				return $leftUnassigned <=> $rightUnassigned;
			}

			return (int)($left->getId() ?? 0) <=> (int)($right->getId() ?? 0);
		});

		return $references[0] instanceof DocumentReference ? $references[0] : null;
	}
}

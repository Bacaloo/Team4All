<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use InvalidArgumentException;
use OCP\IDBConnection;

/** Shared markers only: this service never retrieves or grants access to content. */
class FavoriteService {
	public function __construct(private IDBConnection $db) {
	}

	public static function documentKey(string $storagePath): string {
		return hash('sha256', 'document:path:' . trim($storagePath));
	}

	public static function mailKey(string $messageId, string $storagePath = '', int $accountId = 0, string $uid = ''): string {
		// Preserve the marker when an IMAP message is archived or moved.
		$identity = trim($messageId) !== '' ? 'message:' . trim($messageId)
			: (trim($storagePath) !== '' ? 'path:' . trim($storagePath) : 'imap:' . $accountId . ':' . $uid);
		return hash('sha256', 'mail:' . $identity);
	}

	/** @return list<string> Opaque keys, never paths, subjects or private content. */
	public function getKeys(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('source_key')->from('team4all_favorite');
		$result = $qb->executeQuery();
		try {
			return $result->fetchAll(\PDO::FETCH_COLUMN);
		} finally {
			$result->closeCursor();
		}
	}

	public function setFavorite(string $key, bool $favorite): void {
		if (preg_match('/\A[a-f0-9]{64}\z/', $key) !== 1) {
			throw new InvalidArgumentException('Ungültiger Favoritenschlüssel.');
		}
		$qb = $this->db->getQueryBuilder();
		if (!$favorite) {
			$qb->delete('team4all_favorite')->where($qb->expr()->eq('source_key', $qb->createNamedParameter($key)));
			$qb->executeStatement();
			return;
		}
		$this->db->insertIgnoreConflict('team4all_favorite', ['source_key' => $key]);
	}
}

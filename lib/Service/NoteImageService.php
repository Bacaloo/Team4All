<?php

declare(strict_types=1);
namespace OCA\Team4All\Service;

use InvalidArgumentException;
use OCP\Files\IAppData;
use OCP\Files\NotFoundException;
use OCP\IDBConnection;
use OCP\IURLGenerator;
use Psr\Log\LoggerInterface;
use Throwable;

/** Shared contact attachments. Every operation rechecks the caller's contact access. */
class NoteImageService {
	public function __construct(
		private IDBConnection $db,
		private IAppData $appData,
		private ContactGroupProvisioningService $contacts,
		private AppAccessService $access,
		private NoteImageProcessor $processor,
		private IURLGenerator $urls,
		private LoggerInterface $logger,
	) {}

	public function authorize(string $uid, int $addressBookId, bool $write = false): void {
		if (!$this->access->canCurrentUserAccess($write ? AppAccessService::SCOPE_CONTACTS_EDIT : AppAccessService::SCOPE_CONTACTS_VIEW)) {
			throw new NotFoundException('Notiz nicht verfügbar.');
		}
		if ($uid === '' || strlen($uid) > 255 || $addressBookId <= 0) {
			throw new InvalidArgumentException('Die eindeutige Kontaktzuordnung fehlt.');
		}
		$contact = $this->contacts->getContactByUid($uid, $addressBookId);
		if ($contact === null || ($contact['uid'] ?? '') !== $uid || (int)($contact['addressBookId'] ?? 0) !== $addressBookId) {
			throw new NotFoundException('Notiz nicht verfügbar.');
		}
	}

	public function listing(string $uid, int $addressBookId): array {
		$this->authorize($uid, $addressBookId);
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from('team4all_note_image')
			->where($qb->expr()->eq('contact_uid', $qb->createNamedParameter($uid)))
			->andWhere($qb->expr()->eq('address_book_id', $qb->createNamedParameter($addressBookId)))
			->orderBy('created_at')->addOrderBy('id');
		$result = $qb->executeQuery();
		try { $rows = $result->fetchAll(); } finally { $result->closeCursor(); }
		return ['images' => array_map($this->describe(...), $rows), 'canEdit' => $this->access->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_EDIT)];
	}

	public function store(string $uid, int $addressBookId, string $content, string $note = '', int $offset = -1, int $order = 0): array {
		$this->authorize($uid, $addressBookId, true);
		$position = $offset === -1 ? null : NoteImagePosition::fromText($note, $offset, $order);
		$converted = $this->processor->convert($content);
		$id = bin2hex(random_bytes(16));
		$folder = $this->appData->newFolder('note-image-' . $id);
		try {
			$folder->newFile('image.jpg', $converted['image']);
			$folder->newFile('thumbnail.jpg', $converted['thumbnail']);
			$row = ['id' => $id, 'contact_uid' => $uid, 'address_book_id' => $addressBookId,
				'width' => $converted['width'], 'height' => $converted['height'], 'created_at' => time(),
				'position_data' => $position === null ? null : json_encode($position, JSON_THROW_ON_ERROR)];
			$qb = $this->db->getQueryBuilder();
			$qb->insert('team4all_note_image');
			foreach ($row as $key => $value) { $qb->setValue($key, $qb->createNamedParameter($value)); }
			$qb->executeStatement();
		} catch (Throwable $e) {
			try { $folder->delete(); } catch (Throwable) { $this->logger->warning('Team4All note image cleanup failed.', ['imageId' => $id]); }
			throw $e;
		}
		return $this->describe($row);
	}

	public function savePositions(string $uid, int $addressBookId, string $note, array $positions): void {
		$this->authorize($uid, $addressBookId, true);
		if (count($positions) > 10000) { throw new InvalidArgumentException('Zu viele Bildpositionen.'); }
		$updates = [];
		foreach ($positions as $order => $position) {
			if (!is_array($position) || !is_string($position['id'] ?? null) || !is_int($position['offset'] ?? null)) {
				throw new InvalidArgumentException('Ungültige Bildposition.');
			}
			$row = $this->find($position['id']);
			if ($row['contact_uid'] !== $uid || (int)$row['address_book_id'] !== $addressBookId) {
				throw new NotFoundException('Bild nicht verfügbar.');
			}
			if (isset($updates[$position['id']])) { throw new InvalidArgumentException('Doppelte Bildposition.'); }
			$updates[$position['id']] = json_encode(NoteImagePosition::fromText($note, $position['offset'], (int)$order), JSON_THROW_ON_ERROR);
		}
		$this->db->beginTransaction();
		try {
			foreach ($updates as $id => $data) {
				$qb = $this->db->getQueryBuilder();
				$qb->update('team4all_note_image')->set('position_data', $qb->createNamedParameter($data))
					->where($qb->expr()->eq('id', $qb->createNamedParameter($id)))
					->andWhere($qb->expr()->eq('contact_uid', $qb->createNamedParameter($uid)))
					->andWhere($qb->expr()->eq('address_book_id', $qb->createNamedParameter($addressBookId)))->executeStatement();
			}
			$this->db->commit();
		} catch (Throwable $e) { $this->db->rollBack(); throw $e; }
	}

	public function read(string $id, bool $thumbnail): string {
		$row = $this->find($id);
		$this->authorize((string)$row['contact_uid'], (int)$row['address_book_id']);
		return $this->appData->getFolder('note-image-' . $id)->getFile($thumbnail ? 'thumbnail.jpg' : 'image.jpg')->getContent();
	}

	public function remove(string $id): void {
		$row = $this->find($id);
		$this->authorize((string)$row['contact_uid'], (int)$row['address_book_id'], true);
		$qb = $this->db->getQueryBuilder();
		$qb->delete('team4all_note_image')->where($qb->expr()->eq('id', $qb->createNamedParameter($id)))->executeStatement();
		// Metadata is authoritative: a removed image can no longer be fetched.
		try { $this->appData->getFolder('note-image-' . $id)->delete(); }
		catch (NotFoundException) {}
		catch (Throwable) { $this->logger->warning('Team4All note image cleanup failed.', ['imageId' => $id]); }
	}

	private function find(string $id): array {
		if (preg_match('/\A[a-f0-9]{32}\z/', $id) !== 1) { throw new NotFoundException('Bild nicht verfügbar.'); }
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from('team4all_note_image')->where($qb->expr()->eq('id', $qb->createNamedParameter($id)));
		$result = $qb->executeQuery();
		try { $row = $result->fetch(); } finally { $result->closeCursor(); }
		if (!is_array($row)) { throw new NotFoundException('Bild nicht verfügbar.'); }
		return $row;
	}

	private function describe(array $row): array {
		return ['id' => $row['id'], 'width' => (int)$row['width'], 'height' => (int)$row['height'],
			'position' => isset($row['position_data']) ? json_decode($row['position_data'], true, 16, JSON_THROW_ON_ERROR) : null,
			'url' => $this->urls->linkToRoute('team4all.noteImage.show', ['id' => $row['id']]),
			'thumbnailUrl' => $this->urls->linkToRoute('team4all.noteImage.show', ['id' => $row['id'], 'thumbnail' => '1'])];
	}
}

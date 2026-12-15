<?php
declare(strict_types=1);
namespace OCA\Team4All\Service;
use OCP\IDBConnection;
use OCP\IUserSession;
use RuntimeException;
use Throwable;

/** A durable dispatch and immutable recipient snapshot, shared by UI and cron. */
class MailDispatchService
{
	public function __construct(
		private IDBConnection $db,
		private IUserSession $session,
		private AppAccessService $access,
		private RecipientGroupService $groups,
		private MailReplyService $mail,
		private MailReferenceService $archive,
		private ViewCacheService $viewCache,
		private MailScheduleService $schedule,
	) {}
	private function owner(): string
	{
		return $this->session->getUser()?->getUID() ?? '';
	}
	private function row(string $table, array $where): ?array
	{
		$q = $this->db->getQueryBuilder();
		$q->select('*')->from($table);
		foreach ($where as $k => $v) {
			$q->andWhere($q->expr()->eq($k, $q->createNamedParameter($v)));
		}
		return $q->executeQuery()->fetch() ?: null;
	}
	private function insert(string $table, array $values): int
	{
		$q = $this->db->getQueryBuilder();
		$q->insert($table);
		foreach ($values as $k => $v) {
			$q->setValue($k, $q->createNamedParameter($v));
		}
		$q->executeStatement();
		return (int) $q->getLastInsertId();
	}
	private function update(string $table, int $id, array $values): void
	{
		$q = $this->db->getQueryBuilder();
		$q->update($table);
		foreach ($values as $k => $v) {
			$q->set($k, $q->createNamedParameter($v));
		}
		$q->where(
			$q->expr()->eq('id', $q->createNamedParameter($id)),
		)->executeStatement();
	}
	public function create(
		array $ids,
		string $additional,
		string $fingerprint,
		string $token,
		array $draft,
		array $attachments,
		string $scheduledAt = '',
	): array {
		$this->groups->requireAccess();
		if (
			!$this->access->canCurrentUserAccess(
				AppAccessService::SCOPE_DOCUMENTS_ASSIGN,
			) ||
			$this->owner() === ''
		) {
			throw new RuntimeException('Keine Versandberechtigung.');
		}
		if (!preg_match('/^[a-f0-9-]{32,64}$/', $token)) {
			throw new RuntimeException(
				'Versandkennung fehlt. Bitte Entwurf erneut öffnen.',
			);
		}
		MailReplyService::validatePriority((string)($draft['priority'] ?? 'normal'));
		$existing = $this->row('team4all_dispatch', ['token' => $token]);
		if ($existing) {
			if ($existing['owner_uid'] !== $this->owner()) {
				throw new RuntimeException('Versandkennung nicht verfügbar.');
			}
			return $this->result((int) $existing['id']);
		}
		$dueAt = $this->schedule->parse($scheduledAt);
		$p = $this->groups->preview($ids, $additional);
		if (!hash_equals($p['fingerprint'], $fingerprint)) {
			throw new RuntimeException(
				'Mitglieder oder Mailadressen haben sich geändert. Bitte Versandvorschau erneut prüfen.',
			);
		}
		if (!$p['groups'] || !$p['recipients']) {
			throw new RuntimeException(
				'Bitte eine Gruppe mit mindestens einer verwendbaren Mailadresse auswählen.',
			);
		}
		$id = $this->insert('team4all_dispatch', [
			'token' => $token,
			'owner_uid' => $this->owner(),
			'main_path' => '',
			'state' => 'preparing',
			'due_at' => $dueAt,
			'snapshot' => json_encode($p, JSON_THROW_ON_ERROR),
			'created_at' => time(),
			'updated_at' => time(),
		]);
		try {
			$main = $this->mail->prepareDispatchMail(
				$id,
				$draft,
				implode(', ', array_column($p['groups'], 'name')),
				'',
				$attachments,
				true,
			);
			$this->update('team4all_dispatch', $id, [
				'main_path' => $main['storagePath'],
			]);
			foreach ($p['recipients'] as $r) {
				$m = $this->mail->prepareDispatchMail(
					$id,
					$draft,
					$r['email'],
					$r['uid'],
					$attachments,
				);
				$this->insert('team4all_dispatch_item', [
					'dispatch_id' => $id,
					'contact_uid' => $r['uid'],
					'contact_name' => mb_substr($r['name'], 0, 255),
					'email' => $r['email'],
					'storage_path' => $m['storagePath'],
					'state' => 'queued',
					'error' => '',
				]);
				$this->archive->writeDispatchReceipt($m['storagePath'], [
					'id' => $id,
					'main_path' => $main['storagePath'],
					'owner_uid' => $this->owner(),
					'snapshot' => ['groups' => $p['groups']],
					'items' => [
						[
							'contact_name' => $r['name'],
							'email' => $r['email'],
							'state' => 'queued',
							'attempted_at' => null,
							'error' =>
								'Vollständiger aktueller Nachweis: ' .
								preg_replace(
									'/\.eml$/i',
									'.versand.txt',
									basename($main['storagePath']),
								),
						],
					],
				]);
			}
			$this->receipt($id, $dueAt !== null ? 'scheduled' : 'ready'); // No SMTP until every mail and the initial manifest are durable.
			$this->update('team4all_dispatch', $id, [
				'state' => $dueAt !== null ? 'scheduled' : 'ready',
				'updated_at' => time(),
			]);
		} catch (Throwable $e) {
			$this->update('team4all_dispatch', $id, ['state' => 'blocked']);
			throw new RuntimeException(
				'Vorbereitung angehalten; es wurde noch keine Mail dieses Vorgangs versandt. ' .
					$e->getMessage(),
				0,
				$e,
			);
		}
		return $this->result($id);
	}
	/** Archive the complete message and attachments before it becomes eligible for cron. */
	public function scheduleMessage(string $token, array $draft, array $attachments, string $scheduledAt): array {
		if ($this->owner() === '' || !$this->access->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_ASSIGN)) {
			throw new RuntimeException('Keine Versandberechtigung.');
		}
		if (!preg_match('/^[a-f0-9-]{32,64}$/D', $token)) {
			throw new RuntimeException('Versandkennung fehlt. Bitte Entwurf erneut öffnen.');
		}
		MailReplyService::validatePriority((string)($draft['priority'] ?? 'normal'));
		$existing = $this->row('team4all_dispatch', ['token' => $token]);
		if ($existing) {
			if ($existing['owner_uid'] !== $this->owner()) { throw new RuntimeException('Versandkennung nicht verfügbar.'); }
			return $this->result((int)$existing['id']);
		}
		$dueAt = $this->schedule->parse($scheduledAt);
		if ($dueAt === null) { throw new RuntimeException('Versandtermin fehlt.'); }
		$snapshot = ['mode' => 'message', 'subject' => $draft['subject'], 'groups' => [], 'skipped' => []];
		$id = $this->insert('team4all_dispatch', [
			'token' => $token, 'owner_uid' => $this->owner(), 'main_path' => '', 'state' => 'preparing',
			'due_at' => $dueAt, 'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR),
			'created_at' => time(), 'updated_at' => time(),
		]);
		try {
			$r = $this->mail->sendReply(
				(string)$draft['replyToStoragePath'], (int)$draft['smtpAccountId'],
				(string)$draft['to'], (string)$draft['cc'], (string)$draft['bcc'],
				(string)$draft['subject'], (string)$draft['body'], (string)$draft['bodyHtml'],
				(string)$draft['inReplyTo'], (string)$draft['referencesHeader'],
				(string)$draft['contactUid'], (string)$draft['secondaryContactUid'],
				(bool)$draft['private'], $attachments, $id, (string)($draft['priority'] ?? 'normal'),
			);
			if (!($r['created'] ?? false)) { throw new RuntimeException($r['message'] ?: 'Archivierung fehlgeschlagen.'); }
			$path = $r['mail']['storagePath'];
			$snapshot['envelope'] = $r['envelopeRecipients']; // Includes Bcc; never written to transmitted MIME headers.
			$snapshot['rawSha256'] = $r['rawSha256'];
			$this->update('team4all_dispatch', $id, ['main_path' => $path, 'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR)]);
			$this->insert('team4all_dispatch_item', [
				'dispatch_id' => $id, 'contact_uid' => $draft['contactUid'], 'contact_name' => 'E-Mail',
				'email' => '', 'storage_path' => $path, 'state' => 'queued', 'error' => '',
			]);
			$this->receipt($id, 'scheduled');
			$this->update('team4all_dispatch', $id, ['state' => 'scheduled', 'updated_at' => time()]);
		} catch (Throwable $e) {
			$this->update('team4all_dispatch', $id, ['state' => 'blocked']);
			throw new RuntimeException('Versandplanung angehalten; es wurde keine Mail versandt. ' . $e->getMessage(), 0, $e);
		}
		return $this->result($id);
	}

	public function get(int $id): array
	{
		if (
			!$this->access->canCurrentUserAccess(
				AppAccessService::SCOPE_CONTACTS_VIEW,
			)
		) {
			throw new RuntimeException('Keine Berechtigung.');
		}
		$d = $this->row('team4all_dispatch', ['id' => $id]);
		if (
			!$d ||
			!$this->archive->findVisibleMailReferenceByStoragePath(
				$d['main_path'],
			)
		) {
			throw new RuntimeException('Versandnachweis nicht zugänglich.');
		}
		unset($d['token']);
		$d['snapshot'] = json_decode(
			$d['snapshot'],
			true,
			512,
			JSON_THROW_ON_ERROR,
		);
		$q = $this->db->getQueryBuilder();
		$d['items'] = $q
			->select('*')
			->from('team4all_dispatch_item')
			->where(
				$q->expr()->eq('dispatch_id', $q->createNamedParameter($id)),
			)
			->orderBy('id')
			->executeQuery()
			->fetchAll();
		$d['canProcess'] =
			$d['owner_uid'] === $this->owner() &&
			$this->access->canCurrentUserAccess(
				AppAccessService::SCOPE_DOCUMENTS_ASSIGN,
			);
		$d['deleteBlockReason'] = MailDispatchPolicy::deletionBlockReason($d);
		$d['canDelete'] = $d['owner_uid'] === $this->owner() && $d['deleteBlockReason'] === ''
			&& $this->access->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_DELETE);
		$d['canCancel'] = $d['canProcess'] && $d['state'] === 'scheduled';
		$d['canProcess'] = $d['canProcess'] && ($d['due_at'] === null || (int)$d['due_at'] <= $this->schedule->dueCutoff());
		return $d;
	}
	public function recent(): array
	{
		if (
			!$this->access->canCurrentUserAccess(
				AppAccessService::SCOPE_CONTACTS_VIEW,
			)
		) {
			throw new RuntimeException('Keine Berechtigung.');
		}
		$q = $this->db->getQueryBuilder();
		$rows = $q
			->select('id')
			->from('team4all_dispatch')
			->orderBy('id', 'DESC')
			->setMaxResults(100)
			->executeQuery()
			->fetchAll();
		$result = [];
		foreach ($rows as $r) {
			try {
				$d = $this->get((int) $r['id']);
				$result[] = [
					'id' => $d['id'],
					'groups' => array_column($d['snapshot']['groups'], 'name'),
					'state' => $d['state'],
					'created_at' => $d['created_at'],
					'due_at' => $d['due_at'],
					'subject' => $d['snapshot']['subject'] ?? '',
				];
			} catch (RuntimeException) {
			}
		}
		return $result;
	}
	private function receipt(int $id, ?string $state = null): array
	{
		$d = $this->get($id);
		if ($state !== null) {
			$d['state'] = $state;
		}
		$this->archive->writeDispatchReceipt($d['main_path'], $d);
		return $d;
	}
	public function process(int $id, bool $retryFailed = false): array
	{
		$d = $this->get($id);
		if ($d['due_at'] !== null && (int)$d['due_at'] > $this->schedule->dueCutoff()) {
			throw new RuntimeException('Der Versandtermin ist noch nicht im fälligen Fünf-Minuten-Zeitfenster.');
		}
		if (!$d['canProcess']) {
			throw new RuntimeException(
				'Nur der Absender darf diesen Versand fortsetzen.',
			);
		}
		// An expired claim may have been accepted by SMTP. Never automatically repeat it.
		if (
			in_array($d['state'], ['processing', 'recovering'], true) &&
			(int) $d['updated_at'] < time() - 600
		) {
			$q = $this->db->getQueryBuilder();
			$changed = $q
				->update('team4all_dispatch')
				->set('state', $q->createNamedParameter('recovering'))
				->set('updated_at', $q->createNamedParameter(time()))
				->where($q->expr()->eq('id', $q->createNamedParameter($id)))
				->andWhere(
					$q
						->expr()
						->eq('state', $q->createNamedParameter($d['state'])),
				)
				->andWhere(
					$q
						->expr()
						->lt(
							'updated_at',
							$q->createNamedParameter(time() - 600),
						),
				)
				->executeStatement();
			if ($changed) {
				foreach ($d['items'] as $r) {
					if ($r['state'] === 'sending') {
						$this->update(
							'team4all_dispatch_item',
							(int) $r['id'],
							[
								'state' => 'uncertain',
								'error' =>
									'Unterbrochener Versand; Ausgang muss geprüft werden.',
							],
						);
						$r['state'] = 'uncertain';
						$r['error'] =
							'Unterbrochener Versand; Ausgang muss geprüft werden.';
						$this->archive->updateMailDeliveryStatus(
							$r['storage_path'],
							'uncertain',
							$r['error'],
						);
						$this->archive->writeDispatchReceipt(
							$r['storage_path'],
							[
								'id' => $id,
								'main_path' => $d['main_path'],
								'owner_uid' => $d['owner_uid'],
								'snapshot' => [
									'groups' => $d['snapshot']['groups'],
								],
								'items' => [$r],
							],
						);
					}
				}
				$this->update('team4all_dispatch', $id, ['state' => 'ready']);
			}
		}
		$q = $this->db->getQueryBuilder();
		$allowed = $retryFailed ? ['ready', 'scheduled', 'complete'] : ['ready', 'scheduled'];
		$claimed = $q
			->update('team4all_dispatch')
			->set('state', $q->createNamedParameter('processing'))
			->set('updated_at', $q->createNamedParameter(time()))
			->where($q->expr()->eq('id', $q->createNamedParameter($id)))
			->andWhere(
				$q
					->expr()
					->in(
						'state',
						$q->createNamedParameter(
							$allowed,
							\OCP\DB\QueryBuilder\IQueryBuilder::PARAM_STR_ARRAY,
						),
					),
			)
			->andWhere($q->expr()->orX($q->expr()->isNull('due_at'), $q->expr()->lte('due_at', $q->createNamedParameter($this->schedule->dueCutoff()))))
			->executeStatement();
		if (!$claimed) {
			return $this->get($id);
		}
		try {
			$d = $this->get($id);
			if ($retryFailed) {
				foreach ($d['items'] as $r) {
					if ($r['state'] === 'failed') {
						$this->update(
							'team4all_dispatch_item',
							(int) $r['id'],
							['state' => 'queued'],
						);
					}
				}
			}
			$item = $this->row('team4all_dispatch_item', [
				'dispatch_id' => $id,
				'state' => 'queued',
			]);
			if ($item) {
				$this->update('team4all_dispatch_item', (int) $item['id'], [
					'state' => 'sending',
					'attempted_at' => time(),
					'error' => '',
				]);
				$this->receipt($id); // A durable claim precedes the external side effect.
				try {
					$r = $this->mail->deliverDispatchMail(
						$item['storage_path'],
						$item['email'],
						($d['snapshot']['mode'] ?? '') === 'message' ? $d['snapshot']['envelope'] : [],
						(string)($d['snapshot']['rawSha256'] ?? ''),
					);
				} catch (Throwable $e) {
					$r = ['state' => 'uncertain', 'error' => $e->getMessage()];
				}
				$this->update('team4all_dispatch_item', (int) $item['id'], [
					'state' => $r['state'],
					'error' => mb_substr($r['error'], 0, 4000),
				]);
				$this->archive->updateMailDeliveryStatus(
					$item['storage_path'],
					$r['state'],
					$r['error'],
				);
				$this->archive->writeDispatchReceipt($item['storage_path'], [
					'id' => $id,
					'main_path' => $d['main_path'],
					'owner_uid' => $d['owner_uid'],
					'snapshot' => ['groups' => $d['snapshot']['groups']],
					'items' => [
						array_merge($item, $r, ['attempted_at' => time()]),
					],
				]);
			}
			$pending = $this->row('team4all_dispatch_item', [
				'dispatch_id' => $id,
				'state' => 'queued',
			]);
			$nextState = $pending ? 'ready' : 'complete';
			$d = $this->receipt($id, $nextState);
			$states = array_column($d['items'], 'state');
			$status = $pending
				? 'queued'
				: (count(
					array_filter($states, static fn($s) => $s !== 'submitted'),
				)
					? 'partial'
					: 'submitted');
			$this->archive->updateMailDeliveryStatus($d['main_path'], $status);
			$this->viewCache->bumpDocumentRevision();
			// Release the claim only after all filesystem evidence is up to date.
			$this->update('team4all_dispatch', $id, [
				'state' => $nextState,
				'updated_at' => time(),
			]);
			return $d;
		} catch (Throwable $e) {
			// Leave the claim intact: a subsequent recovery marks an interrupted item uncertain.
			throw $e;
		}
	}
	public function cancel(int $id): array {
		$d = $this->get($id);
		if (!$d['canCancel']) { throw new RuntimeException('Dieser geplante Versand kann nicht zurückgenommen werden.'); }
		$q = $this->db->getQueryBuilder();
		$changed = $q->update('team4all_dispatch')
			->set('state', $q->createNamedParameter('cancelling'))
			->set('updated_at', $q->createNamedParameter(time()))
			->where($q->expr()->eq('id', $q->createNamedParameter($id)))
			->andWhere($q->expr()->eq('state', $q->createNamedParameter('scheduled')))->executeStatement();
		if (!$changed) { throw new RuntimeException('Der Versand hat bereits begonnen.'); }
		try {
			foreach ($d['items'] as $item) {
				$this->update('team4all_dispatch_item', (int)$item['id'], ['state' => 'cancelled']);
				$this->archive->updateMailDeliveryStatus($item['storage_path'], 'cancelled');
			}
			$this->archive->updateMailDeliveryStatus($d['main_path'], 'cancelled');
			$this->receipt($id, 'cancelled');
			$this->update('team4all_dispatch', $id, ['state' => 'cancelled', 'updated_at' => time()]);
		} catch (Throwable $e) {
			$this->update('team4all_dispatch', $id, ['state' => 'blocked']);
			throw $e;
		}
		$this->viewCache->bumpDocumentRevision();
		return $this->get($id);
	}

	/** Atomically exclude SMTP before removing the complete unsent dispatch. */
	public function deleteUnsent(int $id): array {
		$d = $this->get($id);
		if (!$d['canDelete']) throw new RuntimeException($d['deleteBlockReason'] ?: 'Nur der Absender mit Löschberechtigung darf diesen Versand löschen.');
		$q = $this->db->getQueryBuilder();
		$changed = $q->update('team4all_dispatch')
			->set('state', $q->createNamedParameter('deleting'))
			->set('updated_at', $q->createNamedParameter(time()))
			->where($q->expr()->eq('id', $q->createNamedParameter($id)))
			->andWhere($q->expr()->eq('state', $q->createNamedParameter($d['state'])))
			->andWhere($q->expr()->eq('updated_at', $q->createNamedParameter((int)$d['updated_at'])))->executeStatement();
		if (!$changed) throw new RuntimeException('Der Versandstatus hat sich geändert. Bitte erneut prüfen.');
		// Recheck after the claim: a worker might have completed between the read and CAS.
		$claimed = $this->get($id);
		$claimed['state'] = 'delete_failed';
		if (MailDispatchPolicy::deletionBlockReason($claimed) !== '') {
			$this->update('team4all_dispatch', $id, ['state' => $d['state']]);
			throw new RuntimeException('Der Versand hat inzwischen begonnen.');
		}
		try {
			$references = $this->archive->deleteUnsentDispatchFiles($id);
			$this->db->beginTransaction();
			try {
				foreach ($references as $reference) {
					foreach (['team4all_favorite', 'team4all_collection_item'] as $table) {
						$q = $this->db->getQueryBuilder();
						$q->delete($table)->where($q->expr()->eq('source_key', $q->createNamedParameter($reference['favoriteKey'])))->executeStatement();
					}
					$q = $this->db->getQueryBuilder();
					$q->delete('team4all_collection_item')->where($q->expr()->eq('source_storage_path', $q->createNamedParameter($reference['storagePath'])))->executeStatement();
					$q = $this->db->getQueryBuilder();
					$q->update('team4all_mail_reference')->set('reply_to_storage_path', $q->createNamedParameter(null))
						->where($q->expr()->eq('reply_to_storage_path', $q->createNamedParameter($reference['storagePath'])))->executeStatement();
				}
				foreach (['team4all_mail_reference' => 'dispatch_id', 'team4all_dispatch_item' => 'dispatch_id', 'team4all_dispatch' => 'id'] as $table => $column) {
					$q = $this->db->getQueryBuilder();
					$q->delete($table)->where($q->expr()->eq($column, $q->createNamedParameter($id)))->executeStatement();
				}
				$this->db->commit();
			} catch (Throwable $e) { $this->db->rollBack(); throw $e; }
		} catch (Throwable $e) {
			// Never put a partly removed dispatch back into the sending queue.
			$this->update('team4all_dispatch', $id, ['state' => 'delete_failed', 'updated_at' => time()]);
			$this->viewCache->bumpDocumentRevision();
			throw new RuntimeException('Löschung nicht abgeschlossen; der Versand bleibt angehalten. Erneut löschen: ' . $e->getMessage(), 0, $e);
		}
		$this->viewCache->bumpDocumentRevision();
		return ['deleted' => true, 'dispatchId' => $id, 'storagePaths' => array_column($references, 'storagePath')];
	}

	public function work(): array
	{
		$q = $this->db->getQueryBuilder();
		return $q
			->select('id', 'owner_uid')
			->from('team4all_dispatch')
			->where(
				$q
					->expr()
					->in(
						'state',
						$q->createNamedParameter(
							['ready', 'scheduled', 'processing', 'recovering'],
							\OCP\DB\QueryBuilder\IQueryBuilder::PARAM_STR_ARRAY,
						),
					),
			)
			->andWhere($q->expr()->orX($q->expr()->isNull('due_at'), $q->expr()->lte('due_at', $q->createNamedParameter($this->schedule->dueCutoff()))))
			->orderBy('updated_at')
			->executeQuery()
			->fetchAll();
	}
	private function result(int $id): array
	{
		$d = $this->get($id);
		return [
			'created' => true,
			'sent' => false,
			'dispatchId' => $id,
			'dueAt' => $d['due_at'],
			'mail' => $this->archive->getVisibleMailPayload($d['main_path']),
			'message' =>
				$d['due_at'] !== null ? 'Versandtermin gespeichert. Die Mail wird automatisch versandt.' : 'Einzelmails wurden vorbereitet. Versand läuft im Hintergrund.',
		];
	}
}

<?php
declare(strict_types=1);
namespace OCA\Team4All\Service;
use OCP\IDBConnection;
use RuntimeException;

/** Team4All-only groups. Never writes CardDAV categories or Nextcloud user groups. */
class RecipientGroupService
{
	public function __construct(
		private IDBConnection $db,
		private ContactGroupProvisioningService $contacts,
		private AppAccessService $access,
	) {}
	public function requireAccess(bool $edit = false): void
	{
		if (
			!$this->access->canCurrentUserAccess(
				$edit
					? AppAccessService::SCOPE_CONTACTS_EDIT
					: AppAccessService::SCOPE_CONTACTS_VIEW,
			)
		) {
			throw new RuntimeException(
				'Keine Berechtigung für Team4All-Kontaktgruppen.',
			);
		}
	}
	public function all(): array
	{
		$this->requireAccess();
		$q = $this->db->getQueryBuilder();
		return $q
			->select('id', 'name')
			->from('team4all_recipient_group')
			->orderBy('name_key')
			->executeQuery()
			->fetchAll();
	}
	public function save(string $name, int $id = 0): array
	{
		$this->requireAccess(true);
		$name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
		if ($name === '' || mb_strlen($name) > 150) {
			throw new RuntimeException(
				'Gruppenname muss zwischen 1 und 150 Zeichen enthalten.',
			);
		}
		$key = mb_strtolower($name);
		$q = $this->db->getQueryBuilder();
		$found = $q
			->select('id', 'name')
			->from('team4all_recipient_group')
			->where($q->expr()->eq('name_key', $q->createNamedParameter($key)))
			->executeQuery()
			->fetch();
		if ($found && (int) $found['id'] !== $id) {
			if ($id === 0) {
				return $found;
			}
			throw new RuntimeException(
				'Dieser Gruppenname ist bereits vergeben.',
			);
		}
		$q = $this->db->getQueryBuilder();
		if ($id > 0) {
			$this->get($id);
			$q->update('team4all_recipient_group')
				->set('name', $q->createNamedParameter($name))
				->set('name_key', $q->createNamedParameter($key))
				->where($q->expr()->eq('id', $q->createNamedParameter($id)));
		} else {
			$q->insert('team4all_recipient_group')->values([
				'name' => $q->createNamedParameter($name),
				'name_key' => $q->createNamedParameter($key),
			]);
		}
		$q->executeStatement();
		return ['id' => $id ?: (int) $q->getLastInsertId(), 'name' => $name];
	}
	public function get(int $id): array
	{
		$this->requireAccess();
		$q = $this->db->getQueryBuilder();
		$r = $q
			->select('id', 'name')
			->from('team4all_recipient_group')
			->where($q->expr()->eq('id', $q->createNamedParameter($id)))
			->executeQuery()
			->fetch();
		if (!$r) {
			throw new RuntimeException('Team4All-Gruppe wurde nicht gefunden.');
		}
		return $r;
	}
	public function delete(int $id): void
	{
		$this->requireAccess(true);
		$this->get($id);
		$this->db->beginTransaction();
		try {
			foreach (
				[
					'team4all_group_member' => 'group_id',
					'team4all_recipient_group' => 'id',
				]
				as $t => $c
			) {
				$q = $this->db->getQueryBuilder();
				$q->delete($t)
					->where($q->expr()->eq($c, $q->createNamedParameter($id)))
					->executeStatement();
			}
			$this->db->commit();
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}
	public function contact(string $uid): array
	{
		$this->requireAccess();
		$c = $this->contacts->getContactByUid($uid);
		if (!$c) {
			throw new RuntimeException(
				'Kontakt wurde nicht gefunden oder ist nicht zugänglich.',
			);
		}
		return $c;
	}
	public function membership(string $uid): array
	{
		$this->contact($uid);
		$q = $this->db->getQueryBuilder();
		return $q
			->select('g.id', 'g.name')
			->from('team4all_recipient_group', 'g')
			->innerJoin('g', 'team4all_group_member', 'm', 'g.id = m.group_id')
			->where(
				$q->expr()->eq('m.contact_uid', $q->createNamedParameter($uid)),
			)
			->orderBy('g.name_key')
			->executeQuery()
			->fetchAll();
	}
	public function member(int $id, string $uid, bool $add): void
	{
		$this->requireAccess(true);
		$this->get($id);
		if ($add) {
			$this->contact($uid);
		}
		$q = $this->db->getQueryBuilder();
		$q->select('id')
			->from('team4all_group_member')
			->where($q->expr()->eq('group_id', $q->createNamedParameter($id)))
			->andWhere(
				$q->expr()->eq('contact_uid', $q->createNamedParameter($uid)),
			);
		$existing = $q->executeQuery()->fetchOne();
		$q = $this->db->getQueryBuilder();
		if ($add && !$existing) {
			$q->insert('team4all_group_member')
				->values([
					'group_id' => $q->createNamedParameter($id),
					'contact_uid' => $q->createNamedParameter($uid),
				])
				->executeStatement();
		}
		if (!$add && $existing) {
			$q->delete('team4all_group_member')
				->where(
					$q->expr()->eq('id', $q->createNamedParameter($existing)),
				)
				->executeStatement();
		}
	}
	public function members(int $id): array
	{
		$group = $this->get($id);
		$q = $this->db->getQueryBuilder();
		$uids = $q
			->select('contact_uid')
			->from('team4all_group_member')
			->where($q->expr()->eq('group_id', $q->createNamedParameter($id)))
			->orderBy('id')
			->executeQuery()
			->fetchAll();
		$members = [];
		$unavailable = 0;
		foreach ($uids as $r) {
			$c = $this->contacts->getContactByUid($r['contact_uid']);
			if (!$c) {
				$unavailable++;
				$members[] = [
					'uid' => $r['contact_uid'],
					'name' => 'Kontakt nicht mehr zugänglich',
					'email' => '',
					'emails' => '',
					'unavailable' => true,
				];
				continue;
			}
			$members[] = [
				'uid' => $r['contact_uid'],
				'name' => (string) ($c['name'] ?? ''),
				'email' => self::chooseEmail($c),
				'emails' => (string) ($c['emails'] ?? ''),
			];
		}
		usort(
			$members,
			static fn($a, $b) => strnatcasecmp($a['name'], $b['name']),
		);
		return [
			'group' => $group,
			'members' => $members,
			'unavailable' => $unavailable,
		];
	}
	public static function chooseEmail(array $c): string
	{
		// Contact data's primary email comes first; fallback is stable, never random.
		foreach (
			array_merge(
				[(string) ($c['email'] ?? '')],
				preg_split('/[\r\n;,]+/', (string) ($c['emails'] ?? '')) ?: [],
			)
			as $e
		) {
			if (filter_var(trim($e), FILTER_VALIDATE_EMAIL)) {
				return trim($e);
			}
		}
		return '';
	}
	public function searchContacts(string $query): array
	{
		$this->requireAccess();
		if (trim($query) === '') {
			return [];
		}
		$page = $this->contacts->getTeam4AllContactGroupsPage(0, 50, $query);
		$result = [];
		foreach ($page['groups'] as $g) {
			foreach (
				array_merge(
					isset($g['person']) ? [$g['person']] : [],
					isset($g['leader']) ? [$g['leader']] : [],
					$g['members'] ?? [],
				)
				as $c
			) {
				$uid = (string) ($c['uid'] ?? '');
				if ($uid !== '') {
					$result[$uid] = [
						'uid' => $uid,
						'name' => (string) ($c['name'] ?? ''),
						'email' => self::chooseEmail($c),
					];
				}
			}
		}
		return array_values($result);
	}
	public function preview(array $ids, string $additional = ''): array
	{
		$this->requireAccess();
		$groups = [];
		$recipients = [];
		$skipped = [];
		$seen = [];
		$unavailable = 0;
		foreach (array_unique(array_map('intval', $ids)) as $id) {
			$g = $this->members($id);
			$groups[] = $g['group'];
			$unavailable += $g['unavailable'];
			foreach ($g['members'] as $m) {
				if (isset($seen[$m['uid']])) {
					continue;
				}
				$seen[$m['uid']] = true;
				if ($m['email'] === '') {
					$skipped[] = $m;
					continue;
				}
				$recipients[] = $m;
			}
		}
		if ($unavailable > 0) {
			throw new RuntimeException(
				'Die Gruppe enthält nicht zugängliche oder gelöschte Kontakte. Bitte Mitgliedschaften vor dem Versand prüfen.',
			);
		}
		foreach (
			preg_split('/[;,\r\n]+/', $additional, -1, PREG_SPLIT_NO_EMPTY) ?:
			[]
			as $input
		) {
			$input = trim($input);
			$email = preg_match('/<([^>]+)>/', $input, $m)
				? trim($m[1])
				: $input;
			if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
				throw new RuntimeException(
					'Ungültige zusätzliche Mailadresse: ' . $input,
				);
			}
			if (
				array_filter(
					$recipients,
					static fn($r) => strcasecmp($r['email'], $email) === 0,
				)
			) {
				continue;
			}
			$matches = $this->contacts->findTeam4AllContactsByEmailAddresses([
				$email,
			]);
			$c = count($matches) === 1 ? $matches[0] : null;
			$uid = (string) ($c['uid'] ?? '');
			if ($uid !== '' && isset($seen[$uid])) {
				continue;
			}
			if ($uid !== '') {
				$seen[$uid] = true;
			}
			$recipients[] = [
				'uid' => $uid,
				'name' => (string) ($c['name'] ?? $email),
				'email' => $email,
			];
		}
		if (count($recipients) > 500) {
			throw new RuntimeException(
				'Pro Versand sind höchstens 500 Kontakte möglich.',
			);
		}
		$counts = array_count_values(
			array_map(static fn($r) => strtolower($r['email']), $recipients),
		);
		$p = [
			'groups' => $groups,
			'recipients' => $recipients,
			'skipped' => $skipped,
			'sharedAddresses' => array_keys(
				array_filter($counts, static fn($n) => $n > 1),
			),
		];
		$p['fingerprint'] = hash(
			'sha256',
			json_encode($p, JSON_THROW_ON_ERROR),
		);
		return $p;
	}
}

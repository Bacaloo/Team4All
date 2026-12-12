<?php
declare(strict_types=1);
namespace OCA\Team4All\Listener;
use OCA\Team4All\Event\ContactMergedEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IDBConnection;
/** @implements IEventListener<ContactMergedEvent> */
class RecipientGroupMergeListener implements IEventListener
{
	public function __construct(private IDBConnection $db) {}
	public function handle(Event $event): void
	{
		if (!($event instanceof ContactMergedEvent)) {
			return;
		}
		$q = $this->db->getQueryBuilder();
		$rows = $q
			->select('id', 'group_id')
			->from('team4all_group_member')
			->where(
				$q
					->expr()
					->eq(
						'contact_uid',
						$q->createNamedParameter($event->getSourceUid()),
					),
			)
			->executeQuery()
			->fetchAll();
		foreach ($rows as $r) {
			$q = $this->db->getQueryBuilder();
			$exists = $q
				->select('id')
				->from('team4all_group_member')
				->where(
					$q
						->expr()
						->eq(
							'group_id',
							$q->createNamedParameter($r['group_id']),
						),
				)
				->andWhere(
					$q
						->expr()
						->eq(
							'contact_uid',
							$q->createNamedParameter($event->getTargetUid()),
						),
				)
				->executeQuery()
				->fetchOne();
			$q = $this->db->getQueryBuilder();
			if ($exists) {
				$q->delete('team4all_group_member');
			} else {
				$q->update('team4all_group_member')->set(
					'contact_uid',
					$q->createNamedParameter($event->getTargetUid()),
				);
			}
			$q->where(
				$q->expr()->eq('id', $q->createNamedParameter($r['id'])),
			)->executeStatement();
		}
	}
}

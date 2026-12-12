<?php
declare(strict_types=1);
namespace OCA\Team4All\Migration;
use Closure;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
class Version000844Date20261212130000 extends SimpleMigrationStep
{
	public function changeSchema(
		IOutput $output,
		Closure $schemaClosure,
		array $options,
	): ?ISchemaWrapper {
		$s = $schemaClosure();
		foreach (
			[
				'team4all_recipient_group',
				'team4all_group_member',
				'team4all_dispatch',
				'team4all_dispatch_item',
			]
			as $name
		) {
			if ($s->hasTable($name)) {
				continue;
			}
			$t = $s->createTable($name);
			$t->addColumn('id', Types::BIGINT, [
				'autoincrement' => true,
				'notnull' => true,
			]);
			$t->setPrimaryKey(['id']);
			if ($name === 'team4all_recipient_group') {
				$t->addColumn('name', Types::STRING, ['length' => 150]);
				$t->addColumn('name_key', Types::STRING, ['length' => 150]);
				$t->addUniqueIndex(['name_key'], 't4a_rg_name');
			} elseif ($name === 'team4all_group_member') {
				$t->addColumn('group_id', Types::BIGINT);
				$t->addColumn('contact_uid', Types::STRING, ['length' => 255]);
				$t->addUniqueIndex(
					['group_id', 'contact_uid'],
					't4a_gm_unique',
				);
				$t->addIndex(['contact_uid'], 't4a_gm_contact');
			} elseif ($name === 'team4all_dispatch') {
				foreach (
					[
						'token' => 64,
						'owner_uid' => 64,
						'main_path' => 1024,
						'state' => 32,
					]
					as $c => $length
				) {
					$t->addColumn($c, Types::STRING, ['length' => $length]);
				}
				$t->addColumn('snapshot', Types::TEXT);
				$t->addColumn('created_at', Types::BIGINT);
				$t->addColumn('updated_at', Types::BIGINT);
				$t->addUniqueIndex(['token'], 't4a_dispatch_token');
				$t->addIndex(['state'], 't4a_dispatch_state');
			} else {
				$t->addColumn('dispatch_id', Types::BIGINT);
				foreach (
					[
						'contact_uid' => 255,
						'contact_name' => 255,
						'email' => 320,
						'storage_path' => 1024,
						'state' => 32,
					]
					as $c => $length
				) {
					$t->addColumn($c, Types::STRING, ['length' => $length]);
				}
				$t->addColumn('error', Types::TEXT, ['notnull' => false]);
				$t->addColumn('attempted_at', Types::BIGINT, [
					'notnull' => false,
				]);
				$t->addIndex(['dispatch_id', 'state'], 't4a_di_state');
			}
		}
		$t = $s->getTable('team4all_mail_reference');
		if (!$t->hasColumn('dispatch_id')) {
			$t->addColumn('dispatch_id', Types::BIGINT, ['notnull' => false]);
			$t->addIndex(['dispatch_id'], 't4a_mail_dispatch');
		}
		return $s;
	}
}

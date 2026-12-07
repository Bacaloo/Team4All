<?php

declare(strict_types=1);

namespace OCA\Team4All\Migration;

use Closure;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000504Date20260423120000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var Schema $schema */
		$schema = $schemaClosure();

		if ($schema->hasTable('team4all_contact_trash')) {
			return $schema;
		}

		$table = $schema->createTable('team4all_contact_trash');
		$table->addColumn('id', Types::INTEGER, [
			'autoincrement' => true,
			'notnull' => true,
			'unsigned' => true,
		]);
		$table->addColumn('contact_uid', Types::STRING, [
			'length' => 255,
			'notnull' => true,
		]);
		$table->addColumn('contact_uri', Types::STRING, [
			'length' => 1024,
			'notnull' => true,
		]);
		$table->addColumn('address_book_id', Types::INTEGER, [
			'notnull' => true,
			'unsigned' => true,
			'default' => 0,
		]);
		$table->addColumn('action', Types::STRING, [
			'length' => 64,
			'notnull' => true,
		]);
		$table->addColumn('snapshot_json', Types::TEXT, [
			'notnull' => true,
		]);
		$table->addColumn('created_at', Types::DATETIME_MUTABLE, [
			'notnull' => true,
		]);
		$table->addColumn('restore_until_at', Types::DATETIME_MUTABLE, [
			'notnull' => true,
		]);
		$table->addColumn('restored_at', Types::DATETIME_MUTABLE, [
			'notnull' => false,
		]);
		$table->addColumn('restored_by', Types::STRING, [
			'length' => 64,
			'notnull' => false,
		]);
		$table->setPrimaryKey(['id']);
		$table->addIndex(['contact_uid'], 't4a_contact_trash_uid_idx');
		$table->addIndex(['created_at'], 't4a_contact_trash_created_idx');
		$table->addIndex(['restore_until_at'], 't4a_contact_trash_until_idx');
		$table->addIndex(['restored_at'], 't4a_contact_trash_restored_idx');

		return $schema;
	}
}

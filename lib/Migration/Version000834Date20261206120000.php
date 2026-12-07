<?php

declare(strict_types=1);
namespace OCA\Team4All\Migration;

use Closure;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000834Date20261206120000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();
		if (!$schema->hasTable('team4all_note_image')) {
			$table = $schema->createTable('team4all_note_image');
			$table->addColumn('id', Types::STRING, ['length' => 32, 'notnull' => true]);
			$table->addColumn('address_book_id', Types::BIGINT, ['notnull' => true]);
			$table->addColumn('contact_uid', Types::STRING, ['length' => 255, 'notnull' => true]);
			$table->addColumn('width', Types::INTEGER, ['notnull' => true]);
			$table->addColumn('height', Types::INTEGER, ['notnull' => true]);
			$table->addColumn('created_at', Types::BIGINT, ['notnull' => true]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['address_book_id', 'contact_uid'], 't4a_note_image_contact');
		}
		return $schema;
	}
}

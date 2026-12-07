<?php

declare(strict_types=1);

namespace OCA\Team4All\Migration;

use Closure;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000515Date20260623123000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var Schema $schema */
		$schema = $schemaClosure();

		if ($schema->hasTable('team4all_mail_reference')) {
			$mailReference = $schema->getTable('team4all_mail_reference');
			if (!$mailReference->hasColumn('smtp_account_id')) {
				$mailReference->addColumn('smtp_account_id', Types::INTEGER, [
					'notnull' => false,
					'unsigned' => true,
				]);
			}
			if (!$mailReference->hasColumn('delivery_status')) {
				$mailReference->addColumn('delivery_status', Types::STRING, [
					'length' => 32,
					'notnull' => false,
				]);
			}
			if (!$mailReference->hasColumn('delivery_error')) {
				$mailReference->addColumn('delivery_error', Types::TEXT, [
					'notnull' => false,
				]);
			}
			if (!$mailReference->hasColumn('delivery_attempted_at')) {
				$mailReference->addColumn('delivery_attempted_at', Types::DATETIME_MUTABLE, [
					'notnull' => false,
				]);
			}
			if (!$mailReference->hasIndex('t4a_mail_delivery_idx')) {
				$mailReference->addIndex(['direction', 'delivery_status'], 't4a_mail_delivery_idx');
			}
			if (!$mailReference->hasIndex('t4a_mail_smtp_account_idx')) {
				$mailReference->addIndex(['smtp_account_id'], 't4a_mail_smtp_account_idx');
			}
		}

		return $schema;
	}
}

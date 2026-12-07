<?php

declare(strict_types=1);

namespace OCA\Team4All\Db;

use DateTime;
use OCP\AppFramework\Db\Entity;

class ContactTrashEntry extends Entity {
	protected string $contactUid = '';
	protected string $contactUri = '';
	protected int $addressBookId = 0;
	protected string $action = '';
	protected ?string $createdBy = null;
	protected string $snapshotJson = '';
	protected ?DateTime $createdAt = null;
	protected ?DateTime $restoreUntilAt = null;
	protected ?DateTime $restoredAt = null;
	protected ?string $restoredBy = null;

	public function __construct() {
		$this->addType('id', 'integer');
		$this->addType('addressBookId', 'integer');
		$this->addType('createdAt', 'datetime');
		$this->addType('restoreUntilAt', 'datetime');
		$this->addType('restoredAt', 'datetime');
	}
}

<?php

declare(strict_types=1);

namespace OCA\Team4All\Db;

use DateTime;
use OCP\AppFramework\Db\Entity;

class CollectionState extends Entity {
	protected string $ownerUid = '';
	protected ?DateTime $lastPromptedAt = null;
	protected ?DateTime $remindAfter = null;

	public function __construct() {
		$this->addType('id', 'integer');
		$this->addType('lastPromptedAt', 'datetime');
		$this->addType('remindAfter', 'datetime');
	}
}

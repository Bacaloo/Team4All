<?php

declare(strict_types=1);

namespace OCA\Team4All\Db;

use DateTime;
use OCP\AppFramework\Db\Entity;

class TeamLeaderAssignment extends Entity {
	protected string $companyKey = '';
	protected string $companyLabel = '';
	protected ?string $contactUid = null;
	protected string $contactUri = '';
	protected int $addressBookId = 0;
	protected string $createdBy = '';
	protected ?DateTime $createdAt = null;
	protected ?DateTime $updatedAt = null;

	public function __construct() {
		$this->addType('id', 'integer');
		$this->addType('addressBookId', 'integer');
		$this->addType('createdAt', 'datetime');
		$this->addType('updatedAt', 'datetime');
	}
}

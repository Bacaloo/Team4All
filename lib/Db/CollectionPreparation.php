<?php

declare(strict_types=1);

namespace OCA\Team4All\Db;

use DateTime;
use OCP\AppFramework\Db\Entity;

class CollectionPreparation extends Entity {
	protected string $ownerUid = '';
	protected string $token = '';
	protected string $status = 'pending';
	protected int $totalSteps = 0;
	protected int $completedSteps = 0;
	protected ?string $currentLabel = null;
	protected ?string $message = null;
	protected ?string $resultJson = null;
	protected ?DateTime $createdAt = null;
	protected ?DateTime $updatedAt = null;
	protected ?DateTime $expiresAt = null;

	public function __construct() {
		$this->addType('id', 'integer');
		$this->addType('totalSteps', 'integer');
		$this->addType('completedSteps', 'integer');
		$this->addType('createdAt', 'datetime');
		$this->addType('updatedAt', 'datetime');
		$this->addType('expiresAt', 'datetime');
	}
}

<?php

declare(strict_types=1);

namespace OCA\Team4All\Db;

use DateTime;
use OCP\AppFramework\Db\Entity;

class DocumentReference extends Entity {
	protected string $contactUid = '';
	protected ?string $secondaryContactUid = null;
	protected string $fileName = '';
	protected ?string $storagePath = null;
	protected ?string $subject = null;
	protected ?string $note = null;
	protected ?DateTime $documentCreatedAt = null;
	protected int $privateFlag = 0;
	protected ?string $privateOwnerUid = null;

	public function __construct() {
		$this->addType('id', 'integer');
		$this->addType('documentCreatedAt', 'datetime');
		$this->addType('privateFlag', 'integer');
	}
}

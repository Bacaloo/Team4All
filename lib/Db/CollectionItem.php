<?php

declare(strict_types=1);

namespace OCA\Team4All\Db;

use DateTime;
use OCP\AppFramework\Db\Entity;

class CollectionItem extends Entity {
	protected string $ownerUid = '';
	protected string $itemType = '';
	protected string $sourceKey = '';
	protected ?string $sourceStoragePath = null;
	protected ?string $sourceContactUid = null;
	protected ?string $sourceSecondaryContactUid = null;
	protected string $displayName = '';
	protected ?string $mimeType = null;
	protected ?string $snapshotContent = null;
	protected ?DateTime $createdAt = null;
	protected ?DateTime $updatedAt = null;

	public function __construct() {
		$this->addType('id', 'integer');
		$this->addType('createdAt', 'datetime');
		$this->addType('updatedAt', 'datetime');
	}
}

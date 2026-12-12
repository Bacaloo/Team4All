<?php

declare(strict_types=1);

namespace OCA\Team4All\Db;

use DateTime;
use OCP\AppFramework\Db\Entity;

class MailReference extends Entity {
	protected string $contactUid = '';
	protected ?int $dispatchId = null;
	protected ?string $secondaryContactUid = null;
	protected string $fileName = '';
	protected string $storagePath = '';
	protected ?string $subject = null;
	protected ?string $note = null;
	protected ?string $mailFrom = null;
	protected ?string $mailTo = null;
	protected ?DateTime $mailDate = null;
	protected ?string $messageId = null;
	protected string $direction = 'incoming';
	protected ?string $inReplyTo = null;
	protected ?string $referencesHeader = null;
	protected ?string $replyToStoragePath = null;
	protected ?int $smtpAccountId = null;
	protected ?string $deliveryStatus = null;
	protected ?string $deliveryError = null;
	protected ?DateTime $deliveryAttemptedAt = null;
	protected string $sourceType = 'file';
	protected ?int $imapAccountId = null;
	protected ?string $imapUid = null;
	protected int $privateFlag = 0;
	protected ?string $privateOwnerUid = null;
	protected ?string $importedByUid = null;
	protected ?DateTime $createdAt = null;

	public function __construct() {
		$this->addType('id', 'integer');
		$this->addType('dispatchId', 'integer');
		$this->addType('mailDate', 'datetime');
		$this->addType('imapAccountId', 'integer');
		$this->addType('smtpAccountId', 'integer');
		$this->addType('privateFlag', 'integer');
		$this->addType('deliveryAttemptedAt', 'datetime');
		$this->addType('createdAt', 'datetime');
	}
}

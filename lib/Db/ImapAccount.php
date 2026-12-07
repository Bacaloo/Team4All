<?php

declare(strict_types=1);

namespace OCA\Team4All\Db;

use DateTime;
use OCP\AppFramework\Db\Entity;

class ImapAccount extends Entity {
	protected string $userUid = '';
	protected string $label = '';
	protected string $host = '';
	protected int $port = 993;
	protected string $encryption = 'ssl';
	protected string $username = '';
	protected string $passwordEncrypted = '';
	protected string $mailbox = 'INBOX';
	protected ?string $emailAddress = null;
	protected ?string $senderName = null;
	protected ?string $smtpHost = null;
	protected int $smtpPort = 587;
	protected string $smtpEncryption = 'tls';
	protected ?string $smtpUsername = null;
	protected ?string $smtpPasswordEncrypted = null;
	protected int $smtpActiveFlag = 0;
	protected int $activeFlag = 1;
	protected ?DateTime $createdAt = null;
	protected ?DateTime $updatedAt = null;

	public function __construct() {
		$this->addType('id', 'integer');
		$this->addType('port', 'integer');
		$this->addType('smtpPort', 'integer');
		$this->addType('smtpActiveFlag', 'integer');
		$this->addType('activeFlag', 'integer');
		$this->addType('createdAt', 'datetime');
		$this->addType('updatedAt', 'datetime');
	}
}

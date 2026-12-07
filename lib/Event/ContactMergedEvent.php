<?php

declare(strict_types=1);

namespace OCA\Team4All\Event;

use OCP\EventDispatcher\Event;

final class ContactMergedEvent extends Event {
	public function __construct(
		private string $sourceUid,
		private string $targetUid,
	) {
		parent::__construct();
	}

	public function getSourceUid(): string {
		return $this->sourceUid;
	}

	public function getTargetUid(): string {
		return $this->targetUid;
	}
}

<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use OCA\Team4All\AppInfo\Application;
use OCP\IConfig;
use InvalidArgumentException;

class MailSettingsService {
	private const CONFIG_SENDER_ADDRESS = 'mail_sender_address';

	public function __construct(
		private IConfig $config,
	) {
	}

	/**
	 * @return array<string,string>
	 */
	public function getConfig(): array {
		return [
			'senderAddress' => $this->getSenderAddress(),
		];
	}

	public function saveConfig(string $senderAddress): void {
		$senderAddress = trim($senderAddress);
		if ($senderAddress !== '' && filter_var($senderAddress, FILTER_VALIDATE_EMAIL) === false) {
			throw new InvalidArgumentException('Die Absenderadresse ist keine gültige Mailadresse.');
		}

		$this->config->setAppValue(Application::APP_ID, self::CONFIG_SENDER_ADDRESS, $senderAddress);
	}

	public function getSenderAddress(): string {
		return trim($this->config->getAppValue(Application::APP_ID, self::CONFIG_SENDER_ADDRESS, ''));
	}
}

<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use OCP\IConfig;
use OCP\IUserSession;
use Throwable;

class UserDateTimeService {
	public function __construct(
		private IConfig $config,
		private IUserSession $userSession,
	) {
	}

	public function getCurrentUserTimeZoneName(): string {
		$user = $this->userSession->getUser();
		$userUid = $user?->getUID() ?? '';
		if ($userUid !== '') {
			$configuredTimeZone = trim((string)$this->config->getUserValue($userUid, 'core', 'timezone', ''));
			if ($this->isValidTimeZone($configuredTimeZone)) {
				return $configuredTimeZone;
			}
		}

		$defaultTimeZone = date_default_timezone_get();
		return $this->isValidTimeZone($defaultTimeZone) ? $defaultTimeZone : 'UTC';
	}

	public function formatTimestamp(?int $timestamp, string $fallback = 'n/a'): string {
		if ($timestamp === null || $timestamp <= 0) {
			return $fallback;
		}

		return $this->formatDateTime(new DateTimeImmutable('@' . $timestamp), $fallback);
	}

	public function formatDateTimeString(?string $value, string $fallback = 'n/a'): string {
		$value = trim((string)$value);
		if ($value === '') {
			return $fallback;
		}

		try {
			return $this->formatDateTime(new DateTimeImmutable($value), $fallback);
		} catch (Throwable) {
			return $value;
		}
	}

	public function formatDateTime(?DateTimeInterface $dateTime, string $fallback = 'n/a'): string {
		if (!$dateTime instanceof DateTimeInterface) {
			return $fallback;
		}

		return DateTimeImmutable::createFromInterface($dateTime)
			->setTimezone(new DateTimeZone($this->getCurrentUserTimeZoneName()))
			->format('Y-m-d H:i:s T');
	}

	private function isValidTimeZone(string $timeZoneName): bool {
		if ($timeZoneName === '') {
			return false;
		}

		try {
			new DateTimeZone($timeZoneName);
			return true;
		} catch (Throwable) {
			return false;
		}
	}
}

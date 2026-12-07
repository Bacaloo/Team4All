<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use DateTimeImmutable;
use DateTimeZone;
use OCA\Team4All\AppInfo\Application;
use OCP\IConfig;

class ReorganizationStatusService {
	private const CONFIG_LAST_STARTED_AT = 'reorg_last_started_at';
	private const CONFIG_LAST_COMPLETED_AT = 'reorg_last_completed_at';
	private const CONFIG_LAST_FAILED_AT = 'reorg_last_failed_at';
	private const CONFIG_LAST_FAILURE_MESSAGE = 'reorg_last_failure_message';
	private const CONFIG_LAST_SUMMARY = 'reorg_last_summary';
	private const CONFIG_NEXT_SCHEDULED_AT = 'reorg_next_scheduled_at';
	private const CONFIG_NEXT_SCHEDULED_DATE = 'reorg_next_scheduled_date';
	private const LOCAL_TIME_ZONE = 'Europe/Berlin';

	public function __construct(
		private IConfig $config,
	) {
	}

	public function isDue(?int $now = null): bool {
		$now ??= time();
		$scheduledAt = $this->getNextScheduledAt($now);
		if ($now < $scheduledAt) {
			return false;
		}

		$today = $this->localDate($now);
		$lastCompletedAt = $this->getLastCompletedAt();
		if ($lastCompletedAt !== null && $this->localDate($lastCompletedAt) === $today) {
			return false;
		}

		return true;
	}

	public function markStarted(?int $startedAt = null): void {
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_LAST_STARTED_AT, (string)($startedAt ?? time()));
	}

	/**
	 * @param array<string,mixed> $summary
	 */
	public function markCompleted(array $summary, ?int $completedAt = null): void {
		$completedAt ??= time();
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_LAST_COMPLETED_AT, (string)$completedAt);
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_LAST_SUMMARY, json_encode($summary, JSON_THROW_ON_ERROR));
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_LAST_FAILED_AT);
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_LAST_FAILURE_MESSAGE);
		$this->scheduleNextRun($completedAt + 86400);
	}

	public function markFailed(string $message, ?int $failedAt = null): void {
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_LAST_FAILED_AT, (string)($failedAt ?? time()));
		$this->config->setAppValue(
			Application::APP_ID,
			self::CONFIG_LAST_FAILURE_MESSAGE,
			trim($message) !== '' ? trim($message) : 'Reorganisation fehlgeschlagen.'
		);
	}

	/**
	 * @return array{
	 *     lastStartedAt:?int,
	 *     lastCompletedAt:?int,
	 *     lastFailedAt:?int,
	 *     lastFailureMessage:string,
	 *     lastSummary:array<string,mixed>,
	 *     nextScheduledAt:int
	 * }
	 */
	public function getStatus(): array {
		return [
			'lastStartedAt' => $this->getTimestamp(self::CONFIG_LAST_STARTED_AT),
			'lastCompletedAt' => $this->getLastCompletedAt(),
			'lastFailedAt' => $this->getTimestamp(self::CONFIG_LAST_FAILED_AT),
			'lastFailureMessage' => trim($this->config->getAppValue(Application::APP_ID, self::CONFIG_LAST_FAILURE_MESSAGE, '')),
			'lastSummary' => $this->getSummary(),
			'nextScheduledAt' => $this->getNextScheduledAt(),
		];
	}

	private function getLastCompletedAt(): ?int {
		return $this->getTimestamp(self::CONFIG_LAST_COMPLETED_AT);
	}

	private function getNextScheduledAt(?int $now = null): int {
		$now ??= time();
		$today = $this->localDate($now);
		$scheduledDate = trim($this->config->getAppValue(Application::APP_ID, self::CONFIG_NEXT_SCHEDULED_DATE, ''));
		$scheduledAt = (int)$this->config->getAppValue(Application::APP_ID, self::CONFIG_NEXT_SCHEDULED_AT, '0');

		if ($scheduledDate === $today && $scheduledAt > 0) {
			return $scheduledAt;
		}

		return $this->scheduleNextRun($now);
	}

	private function scheduleNextRun(int $referenceTimestamp): int {
		$date = $this->localDate($referenceTimestamp);
		$scheduledAt = $this->randomEveningTimestamp($date);
		if ($scheduledAt <= $referenceTimestamp) {
			$date = $this->localDate($referenceTimestamp + 86400);
			$scheduledAt = $this->randomEveningTimestamp($date);
		}

		$this->config->setAppValue(Application::APP_ID, self::CONFIG_NEXT_SCHEDULED_DATE, $date);
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_NEXT_SCHEDULED_AT, (string)$scheduledAt);

		return $scheduledAt;
	}

	private function randomEveningTimestamp(string $date): int {
		$timeZone = new DateTimeZone(self::LOCAL_TIME_ZONE);
		$base = new DateTimeImmutable($date . ' 21:00:00', $timeZone);

		return $base->getTimestamp() + random_int(0, 7200);
	}

	private function localDate(int $timestamp): string {
		return (new DateTimeImmutable('@' . $timestamp))
			->setTimezone(new DateTimeZone(self::LOCAL_TIME_ZONE))
			->format('Y-m-d');
	}

	private function getTimestamp(string $key): ?int {
		$value = (int)$this->config->getAppValue(Application::APP_ID, $key, '0');

		return $value > 0 ? $value : null;
	}

	/**
	 * @return array<string,mixed>
	 */
	private function getSummary(): array {
		$decoded = json_decode($this->config->getAppValue(Application::APP_ID, self::CONFIG_LAST_SUMMARY, '{}'), true);

		return is_array($decoded) ? $decoded : [];
	}
}

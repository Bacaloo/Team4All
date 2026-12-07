<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use OCA\Team4All\AppInfo\Application;
use OCP\IConfig;

class DocumentSyncStatusService {
	private const CONFIG_LAST_COMPLETED_AT = 'document_sync_last_completed_at';
	private const CONFIG_LAST_FILE_TOTAL = 'document_sync_last_file_total';
	private const CONFIG_LAST_FOLDER_TOTAL = 'document_sync_last_folder_total';
	private const CONFIG_LAST_FOLDER_PATH = 'document_sync_last_folder_path';
	private const CONFIG_LAST_FAILED_AT = 'document_sync_last_failed_at';
	private const CONFIG_LAST_FAILURE_MESSAGE = 'document_sync_last_failure_message';
	private const CONFIG_PENDING_QUEUED_AT = 'document_sync_pending_queued_at';

	public function __construct(
		private IConfig $config,
	) {
	}

	/**
	 * @param array<string, mixed>|null $result
	 */
	public function markCompleted(?array $result = null, ?int $completedAt = null): void {
		$this->config->setAppValue(
			Application::APP_ID,
			self::CONFIG_LAST_COMPLETED_AT,
			(string)($completedAt ?? time())
		);
		if (is_array($result)) {
			$this->config->setAppValue(Application::APP_ID, self::CONFIG_LAST_FILE_TOTAL, (string)max(0, (int)($result['total'] ?? 0)));
			$this->config->setAppValue(Application::APP_ID, self::CONFIG_LAST_FOLDER_TOTAL, (string)max(0, (int)($result['folders'] ?? 0)));
			$this->config->setAppValue(Application::APP_ID, self::CONFIG_LAST_FOLDER_PATH, trim((string)($result['folderPath'] ?? '')));
		}
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_LAST_FAILED_AT);
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_LAST_FAILURE_MESSAGE);
		$this->clearPending();
	}

	public function markFailed(string $message, ?int $failedAt = null): void {
		$this->config->setAppValue(
			Application::APP_ID,
			self::CONFIG_LAST_FAILED_AT,
			(string)($failedAt ?? time())
		);
		$this->config->setAppValue(
			Application::APP_ID,
			self::CONFIG_LAST_FAILURE_MESSAGE,
			trim($message) !== '' ? trim($message) : 'Dokumentabgleich fehlgeschlagen.'
		);
		$this->clearPending();
	}

	public function markQueued(?int $queuedAt = null): void {
		$this->config->setAppValue(
			Application::APP_ID,
			self::CONFIG_PENDING_QUEUED_AT,
			(string)($queuedAt ?? time())
		);
	}

	public function getLastCompletedAt(): ?int {
		$timestamp = (int)$this->config->getAppValue(Application::APP_ID, self::CONFIG_LAST_COMPLETED_AT, '0');

		return $timestamp > 0 ? $timestamp : null;
	}

	public function getLastFileTotal(): ?int {
		$total = (int)$this->config->getAppValue(Application::APP_ID, self::CONFIG_LAST_FILE_TOTAL, '-1');

		return $total >= 0 ? $total : null;
	}

	public function getLastFolderTotal(): ?int {
		$total = (int)$this->config->getAppValue(Application::APP_ID, self::CONFIG_LAST_FOLDER_TOTAL, '-1');

		return $total >= 0 ? $total : null;
	}

	public function getLastFolderPath(): string {
		return trim($this->config->getAppValue(Application::APP_ID, self::CONFIG_LAST_FOLDER_PATH, ''));
	}

	public function getLastFailedAt(): ?int {
		$timestamp = (int)$this->config->getAppValue(Application::APP_ID, self::CONFIG_LAST_FAILED_AT, '0');

		return $timestamp > 0 ? $timestamp : null;
	}

	public function getLastFailureMessage(): string {
		return trim($this->config->getAppValue(Application::APP_ID, self::CONFIG_LAST_FAILURE_MESSAGE, ''));
	}

	public function getPendingQueuedAt(): ?int {
		$queuedAt = (int)$this->config->getAppValue(Application::APP_ID, self::CONFIG_PENDING_QUEUED_AT, '0');
		$lastCompletedAt = $this->getLastCompletedAt() ?? 0;

		return $queuedAt > $lastCompletedAt ? $queuedAt : null;
	}

	public function clearPending(): void {
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_PENDING_QUEUED_AT);
	}
}

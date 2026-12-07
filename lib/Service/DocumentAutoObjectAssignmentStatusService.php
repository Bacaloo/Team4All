<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use JsonException;
use OCA\Team4All\AppInfo\Application;
use OCP\IConfig;

class DocumentAutoObjectAssignmentStatusService {
	private const CONFIG_PENDING_QUEUED_AT = 'document_auto_object_pending_queued_at';
	private const CONFIG_LAST_STARTED_AT = 'document_auto_object_last_started_at';
	private const CONFIG_LAST_COMPLETED_AT = 'document_auto_object_last_completed_at';
	private const CONFIG_LAST_FAILED_AT = 'document_auto_object_last_failed_at';
	private const CONFIG_LAST_FAILURE_MESSAGE = 'document_auto_object_last_failure_message';
	private const CONFIG_LAST_RESULT = 'document_auto_object_last_result';
	private const CONFIG_OCR_PENDING_QUEUED_AT = 'document_ocr_object_pending_queued_at';
	private const CONFIG_OCR_LAST_STARTED_AT = 'document_ocr_object_last_started_at';
	private const CONFIG_OCR_LAST_COMPLETED_AT = 'document_ocr_object_last_completed_at';
	private const CONFIG_OCR_LAST_FAILED_AT = 'document_ocr_object_last_failed_at';
	private const CONFIG_OCR_LAST_FAILURE_MESSAGE = 'document_ocr_object_last_failure_message';
	private const CONFIG_OCR_LAST_RESULT = 'document_ocr_object_last_result';

	public function __construct(
		private IConfig $config,
	) {
	}

	public function markQueued(?int $queuedAt = null): void {
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_PENDING_QUEUED_AT, (string)($queuedAt ?? time()));
	}

	public function markOcrQueued(?int $queuedAt = null): void {
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_OCR_PENDING_QUEUED_AT, (string)($queuedAt ?? time()));
	}

	public function markStarted(?int $startedAt = null): void {
		$startedAt ??= time();
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_LAST_STARTED_AT, (string)$startedAt);
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_PENDING_QUEUED_AT);
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_LAST_FAILED_AT);
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_LAST_FAILURE_MESSAGE);
	}

	public function markOcrStarted(?int $startedAt = null): void {
		$startedAt ??= time();
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_OCR_LAST_STARTED_AT, (string)$startedAt);
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_OCR_PENDING_QUEUED_AT);
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_OCR_LAST_FAILED_AT);
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_OCR_LAST_FAILURE_MESSAGE);
	}

	/**
	 * @param array<string,mixed> $result
	 */
	public function markCompleted(array $result, ?int $completedAt = null): void {
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_LAST_COMPLETED_AT, (string)($completedAt ?? time()));
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_LAST_RESULT, json_encode($this->summarizeResult($result), JSON_THROW_ON_ERROR));
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_LAST_FAILED_AT);
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_LAST_FAILURE_MESSAGE);
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_PENDING_QUEUED_AT);
	}

	/**
	 * @param array<string,mixed> $result
	 */
	public function markOcrCompleted(array $result, ?int $completedAt = null): void {
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_OCR_LAST_COMPLETED_AT, (string)($completedAt ?? time()));
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_OCR_LAST_RESULT, json_encode($this->summarizeOcrResult($result), JSON_THROW_ON_ERROR));
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_OCR_LAST_FAILED_AT);
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_OCR_LAST_FAILURE_MESSAGE);
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_OCR_PENDING_QUEUED_AT);
	}

	public function markFailed(string $message, ?int $failedAt = null): void {
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_LAST_FAILED_AT, (string)($failedAt ?? time()));
		$this->config->setAppValue(
			Application::APP_ID,
			self::CONFIG_LAST_FAILURE_MESSAGE,
			trim($message) !== '' ? trim($message) : 'Automatische Objektzuordnung fehlgeschlagen.'
		);
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_PENDING_QUEUED_AT);
	}

	public function markOcrFailed(string $message, ?int $failedAt = null): void {
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_OCR_LAST_FAILED_AT, (string)($failedAt ?? time()));
		$this->config->setAppValue(
			Application::APP_ID,
			self::CONFIG_OCR_LAST_FAILURE_MESSAGE,
			trim($message) !== '' ? trim($message) : 'OCR-Batch-Zuordnung fehlgeschlagen.'
		);
		$this->config->deleteAppValue(Application::APP_ID, self::CONFIG_OCR_PENDING_QUEUED_AT);
	}

	/**
	 * @return array{
	 *     pendingQueuedAt:?int,
	 *     lastStartedAt:?int,
	 *     lastCompletedAt:?int,
	 *     lastFinishedAt:?int,
	 *     lastFailedAt:?int,
	 *     lastFailureMessage:string,
	 *     lastResult:array<string,int>,
	 *     running:bool
	 * }
	 */
	public function getStatus(): array {
		$pendingQueuedAt = $this->getTimestamp(self::CONFIG_PENDING_QUEUED_AT);
		$lastStartedAt = $this->getTimestamp(self::CONFIG_LAST_STARTED_AT);
		$lastCompletedAt = $this->getTimestamp(self::CONFIG_LAST_COMPLETED_AT);
		$lastFailedAt = $this->getTimestamp(self::CONFIG_LAST_FAILED_AT);
		$lastFinishedAt = max($lastCompletedAt ?? 0, $lastFailedAt ?? 0);

		return [
			'pendingQueuedAt' => $pendingQueuedAt !== null && $pendingQueuedAt > $lastFinishedAt ? $pendingQueuedAt : null,
			'lastStartedAt' => $lastStartedAt,
			'lastCompletedAt' => $lastCompletedAt,
			'lastFinishedAt' => $lastFinishedAt > 0 ? $lastFinishedAt : null,
			'lastFailedAt' => $lastFailedAt,
			'lastFailureMessage' => trim($this->config->getAppValue(Application::APP_ID, self::CONFIG_LAST_FAILURE_MESSAGE, '')),
			'lastResult' => $this->getLastResult(),
			'running' => $lastStartedAt !== null && $lastStartedAt > $lastFinishedAt,
		];
	}

	/**
	 * @return array{
	 *     pendingQueuedAt:?int,
	 *     lastStartedAt:?int,
	 *     lastCompletedAt:?int,
	 *     lastFinishedAt:?int,
	 *     lastFailedAt:?int,
	 *     lastFailureMessage:string,
	 *     lastResult:array<string,int>,
	 *     running:bool
	 * }
	 */
	public function getOcrStatus(): array {
		$pendingQueuedAt = $this->getTimestamp(self::CONFIG_OCR_PENDING_QUEUED_AT);
		$lastStartedAt = $this->getTimestamp(self::CONFIG_OCR_LAST_STARTED_AT);
		$lastCompletedAt = $this->getTimestamp(self::CONFIG_OCR_LAST_COMPLETED_AT);
		$lastFailedAt = $this->getTimestamp(self::CONFIG_OCR_LAST_FAILED_AT);
		$lastFinishedAt = max($lastCompletedAt ?? 0, $lastFailedAt ?? 0);

		return [
			'pendingQueuedAt' => $pendingQueuedAt !== null && $pendingQueuedAt > $lastFinishedAt ? $pendingQueuedAt : null,
			'lastStartedAt' => $lastStartedAt,
			'lastCompletedAt' => $lastCompletedAt,
			'lastFinishedAt' => $lastFinishedAt > 0 ? $lastFinishedAt : null,
			'lastFailedAt' => $lastFailedAt,
			'lastFailureMessage' => trim($this->config->getAppValue(Application::APP_ID, self::CONFIG_OCR_LAST_FAILURE_MESSAGE, '')),
			'lastResult' => $this->getLastResultForKey(self::CONFIG_OCR_LAST_RESULT),
			'running' => $lastStartedAt !== null && $lastStartedAt > $lastFinishedAt,
		];
	}

	private function getTimestamp(string $key): ?int {
		$value = (int)$this->config->getAppValue(Application::APP_ID, $key, '0');

		return $value > 0 ? $value : null;
	}

	/**
	 * @param array<string,mixed> $result
	 * @return array<string,int>
	 */
	private function summarizeResult(array $result): array {
		return [
			'processed' => max(0, (int)($result['processed'] ?? 0)),
			'assigned' => max(0, (int)($result['assigned'] ?? 0)),
			'unsupported' => max(0, (int)($result['unsupported'] ?? 0)),
			'noUnit' => max(0, (int)($result['noUnit'] ?? 0)),
			'noObject' => max(0, (int)($result['noObject'] ?? 0)),
			'readFailed' => max(0, (int)($result['readFailed'] ?? 0)),
			'missingFile' => max(0, (int)($result['missingFile'] ?? 0)),
		];
	}

	/**
	 * @param array<string,mixed> $result
	 * @return array<string,int>
	 */
	private function summarizeOcrResult(array $result): array {
		return array_merge($this->summarizeResult($result), [
			'batchLimit' => max(0, (int)($result['batchLimit'] ?? 0)),
			'remainingPdfBefore' => max(0, (int)($result['remainingPdfBefore'] ?? 0)),
			'remainingPdfAfter' => max(0, (int)($result['remainingPdfAfter'] ?? 0)),
		]);
	}

	/**
	 * @return array<string,int>
	 */
	private function getLastResult(): array {
		return $this->getLastResultForKey(self::CONFIG_LAST_RESULT);
	}

	/**
	 * @return array<string,int>
	 */
	private function getLastResultForKey(string $configKey): array {
		try {
			$decoded = json_decode($this->config->getAppValue(Application::APP_ID, $configKey, '{}'), true, 512, JSON_THROW_ON_ERROR);
		} catch (JsonException) {
			return [];
		}

		if (!is_array($decoded)) {
			return [];
		}

		return array_map(static fn(mixed $value): int => max(0, (int)$value), $decoded);
	}
}

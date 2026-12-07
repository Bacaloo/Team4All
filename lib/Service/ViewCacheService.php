<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use OCP\ICacheFactory;
use Psr\Log\LoggerInterface;
use Throwable;

class ViewCacheService {
	private const CACHE_NAMESPACE = 'team4all-view-cache-v2';
	private const INDEX_KEY_PREFIX = 'index:';
	private const PERFORMANCE_METRICS_KEY = 'performance:index';
	private const DOCUMENT_PRIVACY_REVISION_KEY = 'document-privacy-revision';
	private const DEFAULT_INDEX_TTL_SECONDS = 20;
	private const PERFORMANCE_WINDOW_MAX_ENTRIES = 500;

	private object|null $cache = null;

	public function __construct(
		private ICacheFactory $cacheFactory,
		private LoggerInterface $logger,
	) {
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function getIndexPayload(string $userUid): ?array {
		$userUid = trim($userUid);
		if ($userUid === '') {
			return null;
		}

		$entry = $this->cacheGet(self::INDEX_KEY_PREFIX . $userUid);
		if (!is_array($entry)) {
			return null;
		}

		$expiresAt = (int)($entry['expiresAt'] ?? 0);
		$documentPrivacyRevision = (int)($entry['documentPrivacyRevision'] ?? 0);
		$payload = $entry['payload'] ?? null;
		if (
			$expiresAt <= time()
			|| $documentPrivacyRevision !== $this->getDocumentPrivacyRevision()
			|| !is_array($payload)
		) {
			$this->invalidateUser($userUid);
			return null;
		}

		return $payload;
	}

	/**
	 * @param array<string, mixed> $payload
	 */
	public function setIndexPayload(string $userUid, array $payload, int $ttlSeconds = self::DEFAULT_INDEX_TTL_SECONDS): void {
		$userUid = trim($userUid);
		if ($userUid === '') {
			return;
		}

		$ttlSeconds = max(1, $ttlSeconds);
		$this->cacheSet(self::INDEX_KEY_PREFIX . $userUid, [
			'expiresAt' => time() + $ttlSeconds,
			'documentPrivacyRevision' => $this->getDocumentPrivacyRevision(),
			'payload' => $payload,
		]);
	}

	public function invalidateUser(string $userUid): void {
		$userUid = trim($userUid);
		if ($userUid === '') {
			return;
		}

		$this->cacheRemove(self::INDEX_KEY_PREFIX . $userUid);
	}

	public function bumpDocumentPrivacyRevision(): void {
		$this->cacheSet(self::DOCUMENT_PRIVACY_REVISION_KEY, $this->getDocumentPrivacyRevision() + 1);
	}

	public function bumpDocumentRevision(): void {
		$this->bumpDocumentPrivacyRevision();
	}

	public function recordIndexRequestPerformance(
		bool $cacheHit,
		int $totalDurationMs,
		int $buildDurationMs,
		bool $documentSyncRan,
		int $documentSyncDurationMs,
	): void {
		$metrics = $this->cacheGet(self::PERFORMANCE_METRICS_KEY);
		if (!is_array($metrics)) {
			$metrics = [];
		}

		$sample = [
			'at' => time(),
			'cacheHit' => $cacheHit,
			'totalDurationMs' => max(0, $totalDurationMs),
			'buildDurationMs' => max(0, $buildDurationMs),
			'documentSyncRan' => $documentSyncRan,
			'documentSyncDurationMs' => max(0, $documentSyncDurationMs),
		];

		$window = isset($metrics['window']) && is_array($metrics['window']) ? $metrics['window'] : [];
		$window[] = $sample;
		if (count($window) > self::PERFORMANCE_WINDOW_MAX_ENTRIES) {
			$window = array_slice($window, -self::PERFORMANCE_WINDOW_MAX_ENTRIES);
		}

		$metrics['window'] = $window;
		$metrics['requests'] = ((int)($metrics['requests'] ?? 0)) + 1;
		$metrics['cacheHits'] = ((int)($metrics['cacheHits'] ?? 0)) + ($cacheHit ? 1 : 0);
		$metrics['cacheMisses'] = ((int)($metrics['cacheMisses'] ?? 0)) + ($cacheHit ? 0 : 1);
		$metrics['lastUpdatedAt'] = time();

		$this->cacheSet(self::PERFORMANCE_METRICS_KEY, $metrics);
	}

	/**
	 * @return array{requests:int,cacheHits:int,cacheMisses:int,hitRatePercent:float,p50TotalDurationMs:int,p95TotalDurationMs:int,p50BuildDurationMs:int,p95BuildDurationMs:int,syncRuns:int,p50SyncDurationMs:int,p95SyncDurationMs:int,lastUpdatedAt:?int,windowSize:int}
	 */
	public function getIndexPerformanceMetrics(): array {
		$metrics = $this->cacheGet(self::PERFORMANCE_METRICS_KEY);
		if (!is_array($metrics)) {
			return $this->buildEmptyPerformanceMetrics();
		}

		$window = isset($metrics['window']) && is_array($metrics['window']) ? $metrics['window'] : [];
		$totalDurations = [];
		$buildDurations = [];
		$syncDurations = [];

		foreach ($window as $entry) {
			if (!is_array($entry)) {
				continue;
			}

			$totalDurations[] = (int)($entry['totalDurationMs'] ?? 0);
			if ((bool)($entry['cacheHit'] ?? false) === false) {
				$buildDurations[] = (int)($entry['buildDurationMs'] ?? 0);
			}
			if ((bool)($entry['documentSyncRan'] ?? false)) {
				$syncDurations[] = (int)($entry['documentSyncDurationMs'] ?? 0);
			}
		}

		$requests = (int)($metrics['requests'] ?? 0);
		$cacheHits = (int)($metrics['cacheHits'] ?? 0);
		$cacheMisses = (int)($metrics['cacheMisses'] ?? 0);
		$hitRatePercent = $requests > 0 ? round(($cacheHits / $requests) * 100, 2) : 0.0;

		return [
			'requests' => $requests,
			'cacheHits' => $cacheHits,
			'cacheMisses' => $cacheMisses,
			'hitRatePercent' => $hitRatePercent,
			'p50TotalDurationMs' => $this->percentile($totalDurations, 50),
			'p95TotalDurationMs' => $this->percentile($totalDurations, 95),
			'p50BuildDurationMs' => $this->percentile($buildDurations, 50),
			'p95BuildDurationMs' => $this->percentile($buildDurations, 95),
			'syncRuns' => count($syncDurations),
			'p50SyncDurationMs' => $this->percentile($syncDurations, 50),
			'p95SyncDurationMs' => $this->percentile($syncDurations, 95),
			'lastUpdatedAt' => isset($metrics['lastUpdatedAt']) ? (int)$metrics['lastUpdatedAt'] : null,
			'windowSize' => count($window),
		];
	}

	public function resetIndexPerformanceMetrics(): void {
		$this->cacheRemove(self::PERFORMANCE_METRICS_KEY);
	}

	/**
	 * @return array{requests:int,cacheHits:int,cacheMisses:int,hitRatePercent:float,p50TotalDurationMs:int,p95TotalDurationMs:int,p50BuildDurationMs:int,p95BuildDurationMs:int,syncRuns:int,p50SyncDurationMs:int,p95SyncDurationMs:int,lastUpdatedAt:?int,windowSize:int}
	 */
	private function buildEmptyPerformanceMetrics(): array {
		return [
			'requests' => 0,
			'cacheHits' => 0,
			'cacheMisses' => 0,
			'hitRatePercent' => 0.0,
			'p50TotalDurationMs' => 0,
			'p95TotalDurationMs' => 0,
			'p50BuildDurationMs' => 0,
			'p95BuildDurationMs' => 0,
			'syncRuns' => 0,
			'p50SyncDurationMs' => 0,
			'p95SyncDurationMs' => 0,
			'lastUpdatedAt' => null,
			'windowSize' => 0,
		];
	}

	private function getDocumentPrivacyRevision(): int {
		return max(0, (int)$this->cacheGet(self::DOCUMENT_PRIVACY_REVISION_KEY));
	}

	/**
	 * @param list<int> $values
	 */
	private function percentile(array $values, int $percentile): int {
		if ($values === []) {
			return 0;
		}

		sort($values, SORT_NUMERIC);
		$percentile = max(0, min(100, $percentile));
		$index = (int)ceil(($percentile / 100) * count($values)) - 1;
		$index = max(0, min(count($values) - 1, $index));

		return (int)$values[$index];
	}

	/**
	 * @return mixed
	 */
	private function cacheGet(string $key): mixed {
		$cache = $this->resolveCache();
		if ($cache === null || !method_exists($cache, 'get')) {
			return null;
		}

		try {
			return $cache->get($key);
		} catch (Throwable $exception) {
			$this->logger->debug('Team4All cache get failed.', ['exception' => $exception, 'key' => $key]);
			return null;
		}
	}

	/**
	 * @param mixed $value
	 */
	private function cacheSet(string $key, mixed $value): void {
		$cache = $this->resolveCache();
		if ($cache === null || !method_exists($cache, 'set')) {
			return;
		}

		try {
			$cache->set($key, $value);
		} catch (Throwable $exception) {
			$this->logger->debug('Team4All cache set failed.', ['exception' => $exception, 'key' => $key]);
		}
	}

	private function cacheRemove(string $key): void {
		$cache = $this->resolveCache();
		if ($cache === null) {
			return;
		}

		try {
			if (method_exists($cache, 'remove')) {
				$cache->remove($key);
				return;
			}

			if (method_exists($cache, 'set')) {
				$cache->set($key, null);
			}
		} catch (Throwable $exception) {
			$this->logger->debug('Team4All cache remove failed.', ['exception' => $exception, 'key' => $key]);
		}
	}

	private function resolveCache(): object|null {
		if ($this->cache !== null) {
			return $this->cache;
		}

		try {
			if (method_exists($this->cacheFactory, 'createLocal')) {
				$this->cache = $this->cacheFactory->createLocal(self::CACHE_NAMESPACE);
				return $this->cache;
			}

			if (method_exists($this->cacheFactory, 'create')) {
				$this->cache = $this->cacheFactory->create(self::CACHE_NAMESPACE);
				return $this->cache;
			}
		} catch (Throwable $exception) {
			$this->logger->debug('Team4All cache initialization failed.', ['exception' => $exception]);
			$this->cache = null;
		}

		return null;
	}
}

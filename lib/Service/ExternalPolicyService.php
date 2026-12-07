<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use OCA\Team4All\AppInfo\Application;
use OCP\Http\Client\IClientService;
use OCP\IConfig;
use OCP\IUser;
use Throwable;

class ExternalPolicyService {
	private const CONFIG_MASTER_URL = 'bcontrol_master_url';
	private const CONFIG_INSTANCE_ID = 'bcontrol_instance_id';
	private const CONFIG_API_TOKEN = 'bcontrol_api_token';
	private const CONFIG_PUBLIC_KEY = 'bcontrol_public_key';
	private const CONFIG_CACHE_TTL = 'bcontrol_cache_ttl';
	private const CONFIG_CACHED_POLICY = 'bcontrol_cached_policy';
	private const CONFIG_CACHED_POLICY_AT = 'bcontrol_cached_policy_at';
	private const CONFIG_LAST_ERROR = 'bcontrol_last_error';
	private const DEFAULT_CACHE_TTL = 86400;
	private const DEFAULT_MASTER_URL = '';

	public function __construct(
		private IConfig $config,
		private IClientService $clientService,
		private IntegrityReportService $integrityReportService,
	) {
	}

	public function getFeatureDecisionForUser(string $featureKey, IUser $user): ?bool {
		$appPolicy = $this->getCurrentAppPolicy();
		if ($appPolicy === null) {
			return $this->isConfigured() ? false : null;
		}

		if (!(bool)($appPolicy['enabled'] ?? true)) {
			return false;
		}

		return true;
	}

	public function refreshPolicy(): bool {
		return $this->fetchAndCachePolicy() !== null;
	}

	/**
	 * @return array<string,mixed>
	 */
	public function getConfig(): array {
		return [
			'masterUrl' => $this->getMasterUrl(),
			'instanceId' => $this->getInstanceId(),
			'apiToken' => $this->getApiToken(),
			'publicKey' => $this->getPublicKey(),
			'cacheTtl' => (int)$this->config->getAppValue(Application::APP_ID, self::CONFIG_CACHE_TTL, (string)self::DEFAULT_CACHE_TTL),
		];
	}

	/**
	 * @param array<string,mixed> $config
	 */
	public function saveConfig(array $config): void {
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_MASTER_URL, rtrim(trim((string)($config['masterUrl'] ?? self::DEFAULT_MASTER_URL)), '/'));
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_INSTANCE_ID, trim((string)($config['instanceId'] ?? '')));
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_API_TOKEN, trim((string)($config['apiToken'] ?? '')));
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_PUBLIC_KEY, trim((string)($config['publicKey'] ?? '')));
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_CACHE_TTL, (string)max(30, (int)($config['cacheTtl'] ?? self::DEFAULT_CACHE_TTL)));
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_CACHED_POLICY, '');
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_CACHED_POLICY_AT, '0');
	}

	public function importLicense(string $licenseJson): void {
		$decoded = json_decode(trim($licenseJson), true, 512, JSON_THROW_ON_ERROR);
		if (!is_array($decoded)) {
			return;
		}

		$appConfig = is_array($decoded['apps'][Application::APP_ID] ?? null) ? $decoded['apps'][Application::APP_ID] : [];
		$this->saveConfig([
			'masterUrl' => (string)($decoded['masterUrl'] ?? self::DEFAULT_MASTER_URL),
			'instanceId' => (string)($appConfig['instanceId'] ?? $decoded['instanceId'] ?? ''),
			'apiToken' => (string)($decoded['apiToken'] ?? ''),
			'publicKey' => (string)($decoded['publicKey'] ?? ''),
			'cacheTtl' => (int)($decoded['cacheTtl'] ?? self::DEFAULT_CACHE_TTL),
		]);
	}

	/**
	 * @return array<string,mixed>
	 */
	public function getStatus(): array {
		$payload = $this->getCachedPayload();

		return [
			'configured' => $this->isConfigured(),
			'cachedAt' => (int)$this->config->getAppValue(Application::APP_ID, self::CONFIG_CACHED_POLICY_AT, '0'),
			'validUntil' => is_array($payload) ? (string)($payload['validUntil'] ?? '') : '',
			'lastError' => $this->config->getAppValue(Application::APP_ID, self::CONFIG_LAST_ERROR, ''),
		];
	}

	/**
	 * @return array<string,mixed>|null
	 */
	private function getCurrentAppPolicy(): ?array {
		$policy = $this->getPolicy();
		if ($policy === null) {
			return null;
		}

		$apps = is_array($policy['apps'] ?? null) ? $policy['apps'] : [];
		$appPolicy = $apps[Application::APP_ID] ?? null;

		return is_array($appPolicy) ? $appPolicy : null;
	}

	/**
	 * @return array<string,mixed>|null
	 */
	private function getPolicy(): ?array {
		if (!$this->isConfigured()) {
			return null;
		}

		$cachedPolicy = $this->getCachedPolicy();
		if ($cachedPolicy !== null && !$this->isCacheExpired()) {
			return $cachedPolicy;
		}

		return $this->fetchAndCachePolicy() ?? $cachedPolicy;
	}

	/**
	 * @return array<string,mixed>|null
	 */
	private function fetchAndCachePolicy(): ?array {
		if (!$this->isConfigured()) {
			$this->storeLastError('BControl ist nicht vollstaendig konfiguriert.');
			return null;
		}

		try {
			$response = $this->clientService->newClient()->get($this->buildPolicyUrl(), [
				'headers' => [
					'Authorization' => 'Bearer ' . $this->getApiToken(),
					'Accept' => 'application/json',
				],
				'timeout' => 5,
				'connect_timeout' => 3,
			]);

			if ($response->getStatusCode() !== 200) {
				$this->storeLastError('BControl returned HTTP ' . $response->getStatusCode() . '.');
				return null;
			}

			$decoded = json_decode($response->getBody(), true, 512, JSON_THROW_ON_ERROR);
			if (!is_array($decoded) || !$this->isValidEnvelope($decoded)) {
				$this->storeLastError('BControl returned an invalid signed policy.');
				return null;
			}

			$this->config->setAppValue(Application::APP_ID, self::CONFIG_CACHED_POLICY, json_encode($decoded, JSON_THROW_ON_ERROR));
			$this->config->setAppValue(Application::APP_ID, self::CONFIG_CACHED_POLICY_AT, (string)time());
			$this->config->setAppValue(Application::APP_ID, self::CONFIG_LAST_ERROR, '');

			return $this->extractPolicy($decoded);
		} catch (Throwable $throwable) {
			$this->storeLastError($throwable->getMessage());
			return null;
		}
	}

	/**
	 * @return array<string,mixed>|null
	 */
	private function getCachedPolicy(): ?array {
		$decoded = json_decode($this->config->getAppValue(Application::APP_ID, self::CONFIG_CACHED_POLICY, ''), true);
		if (!is_array($decoded) || !$this->isValidEnvelope($decoded)) {
			return null;
		}

		return $this->extractPolicy($decoded);
	}

	/**
	 * @return array<string,mixed>|null
	 */
	private function getCachedPayload(): ?array {
		$decoded = json_decode($this->config->getAppValue(Application::APP_ID, self::CONFIG_CACHED_POLICY, ''), true);
		if (!is_array($decoded) || !$this->isValidEnvelope($decoded)) {
			return null;
		}

		return $this->extractPayload($decoded);
	}

	private function isConfigured(): bool {
		return $this->getMasterUrl() !== ''
			&& $this->getInstanceId() !== ''
			&& $this->getApiToken() !== ''
			&& $this->getPublicKey() !== '';
	}

	private function isCacheExpired(): bool {
		$cachedAt = (int)$this->config->getAppValue(Application::APP_ID, self::CONFIG_CACHED_POLICY_AT, '0');
		$ttl = max(30, (int)$this->config->getAppValue(Application::APP_ID, self::CONFIG_CACHE_TTL, (string)self::DEFAULT_CACHE_TTL));

		return $cachedAt <= 0 || $cachedAt + $ttl < time();
	}

	private function buildPolicyUrl(): string {
		$masterUrl = $this->getMasterUrl();
		$instanceId = rawurlencode($this->getInstanceId());
		$query = http_build_query([
			'appId' => Application::APP_ID,
			'integrity' => $this->integrityReportService->buildQueryValue(),
		]);
		if (str_contains($masterUrl, '{instanceId}')) {
			return str_replace('{instanceId}', $instanceId, $masterUrl) . '?' . $query;
		}

		if (str_ends_with($masterUrl, '/apps/bcontrol/api/v1/policy')) {
			return $masterUrl . '/' . $instanceId . '?' . $query;
		}

		return rtrim($masterUrl, '/') . '/apps/bcontrol/api/v1/policy/' . $instanceId . '?' . $query;
	}

	private function getMasterUrl(): string {
		return rtrim(trim($this->config->getAppValue(Application::APP_ID, self::CONFIG_MASTER_URL, self::DEFAULT_MASTER_URL)), '/');
	}

	private function getInstanceId(): string {
		return trim($this->config->getAppValue(Application::APP_ID, self::CONFIG_INSTANCE_ID, ''));
	}

	private function getApiToken(): string {
		return trim($this->config->getAppValue(Application::APP_ID, self::CONFIG_API_TOKEN, ''));
	}

	private function getPublicKey(): string {
		return trim($this->config->getAppValue(Application::APP_ID, self::CONFIG_PUBLIC_KEY, ''));
	}

	/**
	 * @param array<string,mixed> $envelope
	 */
	private function isValidEnvelope(array $envelope): bool {
		if (($envelope['schema'] ?? '') !== 'bcontrol.signed-policy.v1' || ($envelope['algorithm'] ?? '') !== 'Ed25519') {
			return false;
		}
		if (!is_string($envelope['payload'] ?? null) || !is_string($envelope['signature'] ?? null)) {
			return false;
		}
		if (!extension_loaded('sodium')) {
			return false;
		}

		$publicKey = base64_decode($this->getPublicKey(), true);
		$signature = base64_decode($envelope['signature'], true);
		if ($publicKey === false || strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
			|| $signature === false || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
			return false;
		}
		if (!sodium_crypto_sign_verify_detached($signature, $envelope['payload'], $publicKey)) {
			return false;
		}

		return $this->extractPolicy($envelope) !== null;
	}

	/**
	 * @param array<string,mixed> $envelope
	 * @return array<string,mixed>|null
	 */
	private function extractPayload(array $envelope): ?array {
		$payloadJson = base64_decode((string)($envelope['payload'] ?? ''), true);
		if ($payloadJson === false) {
			return null;
		}

		$payload = json_decode($payloadJson, true);
		if (!is_array($payload)) {
			return null;
		}

		$validUntil = strtotime((string)($payload['validUntil'] ?? ''));
		if ($validUntil === false || $validUntil < time()) {
			return null;
		}

		return $payload;
	}

	/**
	 * @param array<string,mixed> $envelope
	 * @return array<string,mixed>|null
	 */
	private function extractPolicy(array $envelope): ?array {
		$payload = $this->extractPayload($envelope);
		$policy = is_array($payload) ? ($payload['policy'] ?? null) : null;

		return is_array($policy) ? $policy : null;
	}

	private function storeLastError(string $message): void {
		$this->config->setAppValue(Application::APP_ID, self::CONFIG_LAST_ERROR, mb_substr($message, 0, 500));
	}
}

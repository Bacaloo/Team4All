<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use OCA\Team4All\AppInfo\Application;

class IntegrityReportService {
	private const SCHEMA = 'bcontrol.integrity.v1';
	private const FILES = [
		'lib/AppInfo/Application.php',
		'lib/Controller/ContactMetaController.php',
		'lib/Controller/PageController.php',
		'lib/Service/AppAccessService.php',
		'lib/Service/ExternalPolicyService.php',
		'lib/Service/IntegrityReportService.php',
	];

	/**
	 * @return array{schema:string,appId:string,checks:array<string,string>}
	 */
	public function buildReport(): array {
		$checks = [];
		foreach (self::FILES as $relativePath) {
			$path = __DIR__ . '/../../' . $relativePath;
			$checks[$relativePath] = is_file($path) ? hash_file('sha256', $path) : 'missing';
		}

		return [
			'schema' => self::SCHEMA,
			'appId' => Application::APP_ID,
			'checks' => $checks,
		];
	}

	public function buildQueryValue(): string {
		return base64_encode(json_encode($this->buildReport(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
	}
}

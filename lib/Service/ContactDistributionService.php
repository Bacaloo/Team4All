<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use Psr\Log\LoggerInterface;
use RuntimeException;

class ContactDistributionService {
	public function __construct(
		private ContactGroupProvisioningService $contactGroupProvisioningService,
		private LoggerInterface $logger,
	) {
	}

	/**
	 * @return array{
	 *     contactUid:string,
	 *     displayName:string,
	 *     targets:array<string,array<string,mixed>>,
	 *     success:bool
	 * }
	 */
	public function distributeContactNow(string $contactUid, int $addressBookId = 0): array {
		$contactUid = trim($contactUid);
		if ($contactUid === '') {
			throw new RuntimeException('Kontakt-UID fehlt.');
		}

		$contact = $this->contactGroupProvisioningService->getContactByUid($contactUid, $addressBookId);
		if ($contact === null) {
			$this->logger->warning('Team4All-Kontakt konnte für die Verteilung nicht gelesen werden.', [
				'contactUid' => $contactUid,
				'addressBookId' => $addressBookId,
			]);

			return [
				'contactUid' => $contactUid,
				'displayName' => '',
				'targets' => [
					'carddav' => [
						'available' => false,
						'found' => false,
					],
				],
				'success' => false,
			];
		}

		return [
			'contactUid' => $contactUid,
			'displayName' => trim((string)($contact['name'] ?? $contact['displayName'] ?? '')),
			'targets' => [
				'carddav' => [
					'available' => true,
					'found' => true,
					'addressBookId' => (int)($contact['addressBookId'] ?? $addressBookId),
					'uri' => (string)($contact['uri'] ?? ''),
				],
			],
			'success' => true,
		];
	}
}

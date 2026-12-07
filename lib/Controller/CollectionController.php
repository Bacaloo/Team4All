<?php

declare(strict_types=1);

namespace OCA\Team4All\Controller;

use OCA\Team4All\Service\AppAccessService;
use OCA\Team4All\Service\CollectionBasketService;
use OCA\Team4All\Service\CollectionPreparationService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use Throwable;

class CollectionController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private CollectionBasketService $basketService,
		private CollectionPreparationService $preparationService,
		private AppAccessService $appAccessService,
	) {
		parent::__construct($appName, $request);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function index(): JSONResponse {
		return $this->run(fn(): array => $this->basketService->getBasket());
	}

	#[NoAdminRequired]
	public function addDocument(string $storagePath = ''): JSONResponse {
		return $this->run(fn(): array => $this->basketService->addDocument($storagePath), true);
	}

	#[NoAdminRequired]
	public function addMail(string $storagePath = ''): JSONResponse {
		return $this->run(fn(): array => $this->basketService->addMail($storagePath), true);
	}

	#[NoAdminRequired]
	public function addContact(string $uid = '', string $uri = '', string $addressBookId = '0'): JSONResponse {
		return $this->run(fn(): array => $this->basketService->addContact($uid, $uri, (int)$addressBookId), true);
	}

	#[NoAdminRequired]
	public function remove(string $id = '0'): JSONResponse {
		return $this->run(fn(): array => ['removed' => $this->basketService->removeItem((int)$id)], true);
	}

	#[NoAdminRequired]
	public function clear(): JSONResponse {
		return $this->run(fn(): array => ['cleared' => true, 'count' => $this->basketService->clearBasket()], true);
	}

	#[NoAdminRequired]
	public function snoozeReminder(): JSONResponse {
		return $this->run(function (): array {
			$this->basketService->snoozeReminder();
			return ['snoozed' => true];
		});
	}

	#[NoAdminRequired]
	public function startPreparation(): JSONResponse {
		return $this->run(fn(): array => $this->preparationService->start(), true);
	}

	#[NoAdminRequired]
	public function processPreparation(string $token = ''): JSONResponse {
		return $this->run(fn(): array => $this->preparationService->processNext($token), true);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function preparationStatus(string $token = ''): JSONResponse {
		return $this->run(fn(): array => $this->preparationService->status($token), true);
	}

	#[NoAdminRequired]
	public function cancelPreparation(string $token = ''): JSONResponse {
		return $this->run(fn(): array => $this->preparationService->cancel($token), true);
	}

	#[PublicPage]
	#[NoCSRFRequired]
	public function source(string $token = '', string $fileName = ''): DataDownloadResponse|JSONResponse {
		$source = $this->preparationService->readPublicSource($token, $fileName);
		if (!is_array($source)) {
			return new JSONResponse(['message' => 'Datei nicht gefunden.'], Http::STATUS_NOT_FOUND);
		}
		return new DataDownloadResponse($source['content'], $source['fileName'], $source['mimeType']);
	}

	private function run(callable $callback, bool $requiresWriteAccess = false): JSONResponse {
		$scope = $requiresWriteAccess ? AppAccessService::SCOPE_DOCUMENTS_ASSIGN : AppAccessService::SCOPE_CONTACTS_VIEW;
		if (!$this->appAccessService->canCurrentUserAccess($scope)) {
			return new JSONResponse(['message' => 'Access denied.'], Http::STATUS_FORBIDDEN);
		}
		try {
			return new JSONResponse($callback(), Http::STATUS_OK);
		} catch (Throwable $exception) {
			return new JSONResponse(['message' => $exception->getMessage()], Http::STATUS_BAD_REQUEST);
		}
	}
}

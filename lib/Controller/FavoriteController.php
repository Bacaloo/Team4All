<?php

declare(strict_types=1);

namespace OCA\Team4All\Controller;

use InvalidArgumentException;
use OCA\Team4All\Service\AppAccessService;
use OCA\Team4All\Service\FavoriteService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

class FavoriteController extends Controller {
	public function __construct(string $appName, IRequest $request, private FavoriteService $favoriteService, private AppAccessService $appAccessService) {
		parent::__construct($appName, $request);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function index(): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_CONTACTS_VIEW)) {
			return new JSONResponse(['message' => 'Access denied.'], Http::STATUS_FORBIDDEN);
		}
		return new JSONResponse(['keys' => $this->favoriteService->getKeys()]);
	}

	#[NoAdminRequired]
	public function update(string $key = '', string $favorite = ''): JSONResponse {
		if (!$this->appAccessService->canCurrentUserAccess(AppAccessService::SCOPE_DOCUMENTS_ASSIGN)) {
			return new JSONResponse(['message' => 'Access denied.'], Http::STATUS_FORBIDDEN);
		}
		if (!in_array($favorite, ['0', '1'], true)) {
			return new JSONResponse(['message' => 'Ungültiger Favoritenstatus.'], Http::STATUS_BAD_REQUEST);
		}
		try {
			$this->favoriteService->setFavorite($key, $favorite === '1');
		} catch (InvalidArgumentException $exception) {
			return new JSONResponse(['message' => $exception->getMessage()], Http::STATUS_BAD_REQUEST);
		}
		return new JSONResponse(['key' => $key, 'favorite' => $favorite === '1']);
	}
}

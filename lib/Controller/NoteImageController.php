<?php

declare(strict_types=1);
namespace OCA\Team4All\Controller;

use InvalidArgumentException;
use OCA\Team4All\Service\NoteImageProcessor;
use OCA\Team4All\Service\NoteImageService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Files\NotFoundException;
use OCP\IRequest;
use Psr\Log\LoggerInterface;
use Throwable;

class NoteImageController extends Controller {
	public function __construct(string $appName, IRequest $request, private NoteImageService $images, private LoggerInterface $logger) {
		parent::__construct($appName, $request);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function index(string $uid = '', int $addressBookId = 0): JSONResponse {
		try { return new JSONResponse($this->images->listing($uid, $addressBookId), 200, ['Cache-Control' => 'private, no-store']); }
		catch (Throwable $e) { return $this->failure($e); }
	}

	#[NoAdminRequired]
	public function create(string $uid = '', int $addressBookId = 0, string $note = '', int $offset = -1, int $order = 0): JSONResponse {
		try {
			$this->images->authorize($uid, $addressBookId, true);
			$file = $this->request->getUploadedFile('image');
			if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string)($file['tmp_name'] ?? ''))) {
				throw new InvalidArgumentException('Das Bild konnte nicht hochgeladen werden (höchstens 12 MB).');
			}
			$size = filesize($file['tmp_name']);
			if ($size === false || $size > NoteImageProcessor::MAX_BYTES) { throw new InvalidArgumentException('Ein Bild darf höchstens 12 MB groß sein.'); }
			$content = file_get_contents($file['tmp_name']);
			if (!is_string($content)) { throw new InvalidArgumentException('Das Bild konnte nicht gelesen werden.'); }
			return new JSONResponse(['image' => $this->images->store($uid, $addressBookId, $content, $note, $offset, $order)], 201);
		} catch (Throwable $e) { return $this->failure($e); }
	}

	#[NoAdminRequired]
	public function positions(string $uid = '', int $addressBookId = 0, string $note = '', array $positions = []): JSONResponse {
		try {
			$this->images->savePositions($uid, $addressBookId, $note, $positions);
			return new JSONResponse(['saved' => true]);
		} catch (Throwable $e) { return $this->failure($e); }
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function show(string $id, string $thumbnail = '0'): DataDisplayResponse|JSONResponse {
		try { return new DataDisplayResponse($this->images->read($id, $thumbnail === '1'), 200, [
			'Content-Type' => 'image/jpeg', 'Content-Disposition' => 'inline; filename="Notizbild.jpg"',
			'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
		]); } catch (Throwable $e) { return $this->failure($e); }
	}

	#[NoAdminRequired]
	public function destroy(string $id): JSONResponse {
		try { $this->images->remove($id); return new JSONResponse(['deleted' => true]); }
		catch (Throwable $e) { return $this->failure($e); }
	}

	private function failure(Throwable $e): JSONResponse {
		if ($e instanceof NotFoundException) { return new JSONResponse(['message' => 'Notiz oder Bild nicht verfügbar.'], 404); }
		if ($e instanceof InvalidArgumentException) { return new JSONResponse(['message' => $e->getMessage()], 400); }
		$this->logger->error('Team4All note image operation failed.', ['exception' => $e]);
		return new JSONResponse(['message' => 'Das Bild konnte nicht verarbeitet werden. Bitte erneut versuchen.'], 500);
	}
}

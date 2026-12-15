<?php
declare(strict_types=1);
namespace OCA\Team4All\Controller;
use OCA\Team4All\Service\RecipientGroupService;
use OCA\Team4All\Service\MailDispatchService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
class RecipientGroupController extends Controller
{
	public function __construct(
		string $appName,
		IRequest $request,
		private RecipientGroupService $groups,
		private MailDispatchService $dispatch,
	) {
		parent::__construct($appName, $request);
	}
	private function respond(callable $fn): JSONResponse
	{
		try {
			return new JSONResponse($fn());
		} catch (\RuntimeException $e) {
			return new JSONResponse(['message' => $e->getMessage()], 400);
		}
	}
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function index(string $contactUid = ''): JSONResponse
	{
		return $this->respond(
			fn() => [
				'groups' => $this->groups->all(),
				'memberships' =>
					$contactUid !== ''
						? $this->groups->membership($contactUid)
						: [],
			],
		);
	}
	#[NoAdminRequired]
	public function save(string $name = '', int $id = 0): JSONResponse
	{
		return $this->respond(
			fn() => ['group' => $this->groups->save($name, $id)],
		);
	}
	#[NoAdminRequired]
	public function delete(int $id): JSONResponse
	{
		return $this->respond(function () use ($id) {
			$this->groups->delete($id);
			return ['deleted' => true];
		});
	}
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function contacts(string $query = ''): JSONResponse
	{
		return $this->respond(
			fn() => ['contacts' => $this->groups->searchContacts($query)],
		);
	}
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function members(int $id): JSONResponse
	{
		return $this->respond(fn() => $this->groups->members($id));
	}
	#[NoAdminRequired]
	public function member(
		int $id,
		string $contactUid,
		bool $add = true,
	): JSONResponse {
		return $this->respond(function () use ($id, $contactUid, $add) {
			$this->groups->member($id, $contactUid, $add);
			return ['saved' => true];
		});
	}
	#[NoAdminRequired]
	public function preview(
		string $groupIds = '[]',
		string $additional = '',
	): JSONResponse {
		return $this->respond(
			fn() => $this->groups->preview(
				(array) json_decode($groupIds, true),
				$additional,
			),
		);
	}
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function dispatch(int $id): JSONResponse
	{
		return $this->respond(fn() => $this->dispatch->get($id));
	}
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function recent(): JSONResponse
	{
		return $this->respond(
			fn() => ['dispatches' => $this->dispatch->recent()],
		);
	}
	#[NoAdminRequired]
	public function process(int $id, bool $retryFailed = false): JSONResponse
	{
		return $this->respond(
			fn() => $this->dispatch->process($id, $retryFailed),
		);
	}
	#[NoAdminRequired]
	public function cancel(int $id): JSONResponse {
		return $this->respond(fn() => $this->dispatch->cancel($id));
	}

	#[NoAdminRequired]
	public function deleteDispatch(int $id): JSONResponse {
		return $this->respond(fn() => $this->dispatch->deleteUnsent($id));
	}

}

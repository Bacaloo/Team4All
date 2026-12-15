<?php
declare(strict_types=1);
namespace OCA\Team4All\Service;

/** Shared by the list payload and the guarded destructive operation. */
final class MailDispatchPolicy {
	public static function deletionBlockReason(array $dispatch): string {
		$state = $dispatch['state'];
		if ($state === 'deleting' && (int)$dispatch['updated_at'] >= time() - 600) {
			return 'Die Löschung läuft bereits.';
		}
		if (!in_array($state, ['scheduled', 'ready', 'cancelled', 'blocked', 'complete', 'delete_failed', 'deleting'], true)) {
			return 'Der Versand wird gerade vorbereitet oder ausgeführt.';
		}
		foreach ($dispatch['items'] as $item) {
			if (!in_array($item['state'], ['queued', 'cancelled', 'failed'], true)) {
				return 'Mindestens eine Mail wurde bereits versandt, wird gerade versandt oder hat einen unklaren Versandstatus.';
			}
		}
		return '';
	}

	public static function deliveryStatus(array $dispatch, string $storagePath): string {
		if ($dispatch['state'] === 'scheduled') return 'scheduled';
		if ($dispatch['state'] === 'cancelled') return 'cancelled';
		if (in_array($dispatch['state'], ['deleting', 'delete_failed'], true)) return $dispatch['state'];
		if ($dispatch['state'] === 'blocked') return 'blocked';
		if ($storagePath !== $dispatch['main_path'] || ($dispatch['snapshot']['mode'] ?? '') === 'message') {
			foreach ($dispatch['items'] as $item) {
				if ($item['storage_path'] === $storagePath) return $item['state'];
			}
		}
		$states = array_column($dispatch['items'], 'state');
		if (in_array('sending', $states, true)) return 'sending';
		if (in_array('uncertain', $states, true)) return 'uncertain';
		if (in_array('queued', $states, true) || !$states) return 'queued';
		return count(array_filter($states, static fn($s) => $s !== 'submitted')) ? 'partial' : 'submitted';
	}
}

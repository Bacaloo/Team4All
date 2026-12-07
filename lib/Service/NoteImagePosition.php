<?php
declare(strict_types=1);
namespace OCA\Team4All\Service;

use InvalidArgumentException;

/** Unicode character offsets with bounded context; no image markup enters vCard NOTE. */
class NoteImagePosition {
	public static function fromText(string $text, int $offset, int $order = 0): array {
		if (strlen($text) > 2 * 1024 * 1024 || !mb_check_encoding($text, 'UTF-8')
			|| $offset < 0 || $offset > mb_strlen($text, 'UTF-8') || $order < 0 || $order > 10000) {
			throw new InvalidArgumentException('Ungültige Bildposition in der Notiz.');
		}
		return ['offset' => $offset, 'order' => $order,
			'before' => mb_substr($text, max(0, $offset - 64), min(64, $offset), 'UTF-8'),
			'after' => mb_substr($text, $offset, 64, 'UTF-8')];
	}
}

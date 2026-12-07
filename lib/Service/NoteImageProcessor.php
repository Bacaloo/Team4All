<?php

declare(strict_types=1);
namespace OCA\Team4All\Service;

use InvalidArgumentException;
use RuntimeException;

/** Decodes raster pixels and produces fresh JPEGs, without source metadata. */
class NoteImageProcessor {
	public const MAX_BYTES = 12 * 1024 * 1024;
	public const MAX_PIXELS = 24000000;

	/** @return array{image:string,thumbnail:string,width:int,height:int} */
	public function convert(string $content): array {
		if ($content === '' || strlen($content) > self::MAX_BYTES) {
			throw new InvalidArgumentException('Ein Bild darf höchstens 12 MB groß sein.');
		}
		$info = @getimagesizefromstring($content);
		if (!is_array($info) || !in_array($info['mime'] ?? '', ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/bmp'], true)
			|| $info[0] < 1 || $info[1] < 1 || $info[0] > 16000 || $info[1] > 16000 || $info[0] * $info[1] > self::MAX_PIXELS) {
			throw new InvalidArgumentException('Bitte ein gültiges PNG-, JPG-, GIF-, WebP- oder BMP-Bild mit höchstens 24 Megapixeln einfügen.');
		}
		if (!function_exists('imagecreatefromstring')) {
			throw new RuntimeException('Die Bildverarbeitung ist auf dem Server nicht verfügbar.');
		}
		$source = @imagecreatefromstring($content);
		if ($source === false) {
			throw new InvalidArgumentException('Das Bild konnte nicht gelesen werden.');
		}
		try {
			$scale = min(1, 320 / $info[0], 200 / $info[1]);
			return ['image' => $this->jpeg($source, $info[0], $info[1]),
				'thumbnail' => $this->jpeg($source, max(1, (int)round($info[0] * $scale)), max(1, (int)round($info[1] * $scale))),
				'width' => $info[0], 'height' => $info[1]];
		} finally {
			imagedestroy($source);
		}
	}

	private function jpeg(\GdImage $source, int $width, int $height): string {
		$target = imagecreatetruecolor($width, $height);
		if ($target === false) { throw new RuntimeException('Das JPG konnte nicht erzeugt werden.'); }
		try {
			// JPEG has no alpha channel: transparent clipboard pixels become white.
			imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
			imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
			ob_start();
			try {
				if (!imagejpeg($target, null, 90)) { throw new RuntimeException('Das JPG konnte nicht erzeugt werden.'); }
				return (string)ob_get_contents();
			} finally { ob_end_clean(); }
		} finally { imagedestroy($target); }
	}
}

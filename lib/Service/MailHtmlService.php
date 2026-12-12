<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use DOMDocument;
use DOMElement;
use DOMNode;
use RuntimeException;

/** Restricted mail HTML. Images are resolved locally, never downloaded. */
class MailHtmlService {
	public const MAX_IMAGE_BYTES = 25 * 1024 * 1024;
	private const IMAGE_TYPES = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];

	public function imageDataUri(string $content): string {
		if (strlen($content) > self::MAX_IMAGE_BYTES) {
			throw new RuntimeException('Eingebettete Bilder überschreiten die zulässige Größe von 25 MB.');
		}
		$info = @getimagesizefromstring($content);
		$type = is_array($info) ? (string)($info['mime'] ?? '') : '';
		return in_array($type, self::IMAGE_TYPES, true) ? 'data:' . $type . ';base64,' . base64_encode($content) : '';
	}

	/** @return array{content:string,mimeType:string}|null */
	public function decodeImage(string $source): ?array {
		if (preg_match('~^data:(image/(?:png|jpeg|gif|webp));base64,([A-Za-z0-9+/=\r\n]+)$~D', $source, $matches) !== 1) {
			return null;
		}
		if (strlen($matches[2]) > (int)(self::MAX_IMAGE_BYTES * 4 / 3) + 1024) {
			throw new RuntimeException('Eingebettete Bilder überschreiten die zulässige Größe von 25 MB.');
		}
		$content = base64_decode($matches[2], true);
		if (!is_string($content) || $content === '' || $this->imageDataUri($content) === '') {
			return null;
		}
		$info = getimagesizefromstring($content);
		return ['content' => $content, 'mimeType' => $info['mime']];
	}

	/** $imageSource returns a trusted data URI or generated CID, or an empty string. */
	public function sanitize(string $html, callable $imageSource): string {
		if (trim($html) === '') {
			return '';
		}
		$document = new DOMDocument();
		$previous = libxml_use_internal_errors(true);
		try {
			$document->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_COMPACT);
		} finally {
			libxml_clear_errors();
			libxml_use_internal_errors($previous);
		}
		$serialize = function (DOMNode $node) use (&$serialize, $imageSource): string {
			if ($node->nodeType === XML_TEXT_NODE) {
				return htmlspecialchars($node->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
			}
			if (!$node instanceof DOMElement) {
				return '';
			}
			$tag = strtolower($node->tagName);
			if (in_array($tag, ['head', 'script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template'], true)) {
				return '';
			}
			if ($tag === 'img') {
				$source = $imageSource(trim($node->getAttribute('src')));
				$alt = htmlspecialchars($node->getAttribute('alt'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
				return $source === '' ? $alt : '<img src="' . htmlspecialchars($source, ENT_QUOTES, 'UTF-8') . '" alt="' . $alt . '" style="max-width:100%;height:auto">';
			}
			$children = '';
			foreach ($node->childNodes as $child) {
				$children .= $serialize($child);
			}
			if ($tag === 'br') {
				return '<br>';
			}
			// Mail clients do not load the editor stylesheet. Generate only our own
			// list styles here; untrusted incoming style attributes stay discarded.
			if ($tag === 'ul' || $tag === 'ol') {
				$nested = $node->parentNode instanceof DOMElement && strtolower($node->parentNode->tagName) === 'li';
				$margin = $nested ? '0 0 0 1.5em' : '0.75em 0';
				$type = $tag === 'ul' ? 'disc' : 'decimal';
				return '<' . $tag . ' style="margin:' . $margin . ';padding:0;list-style-type:' . $type . ';list-style-position:inside">' . $children . '</' . $tag . '>';
			}
			if ($tag === 'li') {
				return '<li style="display:list-item;margin:0;padding:0">' . $children . '</li>';
			}
			if (($tag === 'div' || $tag === 'p') && $node->parentNode instanceof DOMElement
				&& strtolower($node->parentNode->tagName) === 'li' && $node->previousElementSibling === null) {
				return '<' . $tag . ' style="display:inline">' . $children . '</' . $tag . '>';
			}
			if ($tag === 'p' || preg_match('/^h[1-6]$/', $tag) === 1) {
				$heading = $tag !== 'p' ? ';font-weight:700' : '';
				$margin = $tag === 'p' && $node->parentNode instanceof DOMElement && strtolower($node->parentNode->tagName) === 'li'
					? '0.75em 0' : '0 0 0.75em';
				return '<' . $tag . ' style="margin:' . $margin . ';padding:0;font-size:inherit;line-height:inherit' . $heading . '">' . $children . '</' . $tag . '>';
			}
			if (in_array($tag, ['p', 'div', 'b', 'strong', 'i', 'em', 'u', 'blockquote', 'table', 'tbody', 'thead', 'tfoot', 'tr', 'td', 'th'], true)) {
				return '<' . $tag . '>' . $children . '</' . $tag . '>';
			}
			if ($tag === 'span' || $tag === 'font') {
				$colors = ['#111827', '#b91c1c', '#1d4ed8', '#ca8a04'];
				$rgb = ['rgb(17, 24, 39)', 'rgb(185, 28, 28)', 'rgb(29, 78, 216)', 'rgb(202, 138, 4)'];
				$color = strtolower(trim($node->getAttribute('color')));
				if (preg_match('/(?:^|;)\s*color\s*:\s*([^;]+)/i', $node->getAttribute('style'), $m)) {
					$color = strtolower(trim($m[1]));
				}
				$index = array_search($color, $rgb, true);
				$color = $index !== false ? $colors[$index] : $color;
				return in_array($color, $colors, true) ? '<span style="color:' . $color . '">' . $children . '</span>' : $children;
			}
			return $children;
		};
		return $document->documentElement ? trim($serialize($document->documentElement)) : '';
	}
}

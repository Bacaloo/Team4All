<?php
declare(strict_types=1);
namespace OCA\Team4All\Service;

use DateTimeImmutable;
use OCP\AppFramework\Utility\ITimeFactory;
use RuntimeException;

class MailScheduleService {
	public function __construct(private ITimeFactory $time) {}

	/** Both cron entry points share fixed five-minute boundaries. */
	public function dueCutoff(): int {
		return intdiv($this->time->getTime(), 300) * 300;
	}

	/** The browser sends the selected local minute as an explicit UTC instant. */
	public function parse(string $value): ?int {
		if ($value === '') { return null; }
		if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:00(?:\.000)?(?:Z|[+-]\d{2}:\d{2})$/D', $value)) {
			throw new RuntimeException('Bitte einen gültigen Versandtermin mit Datum, Stunde und Minute angeben.');
		}
		try {
			$date = new DateTimeImmutable($value);
			$errors = DateTimeImmutable::getLastErrors();
		} catch (\Exception) {
			throw new RuntimeException('Der Versandtermin ist ungültig.');
		}
		if (($errors && ($errors['warning_count'] || $errors['error_count'])) || $date->format('Y-m-d\TH:i:s') !== substr($value, 0, 19)) {
			throw new RuntimeException('Der Versandtermin ist ungültig.');
		}
		if ($date->getTimestamp() <= $this->time->getTime()) {
			throw new RuntimeException('Der Versandtermin muss in der Zukunft liegen.');
		}
		return $date->getTimestamp();
	}
}

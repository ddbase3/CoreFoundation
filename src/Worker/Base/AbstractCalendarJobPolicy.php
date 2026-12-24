<?php declare(strict_types=1);

/***********************************************************************
 * This file is part of CoreFoundation for BASE3 Framework.
 *
 * CoreFoundation defines the stable shared contracts of BASE3 Framework.
 * It owns framework interfaces, models, DTOs, exceptions and common bases.
 * Concrete core implementations depend on it, never the reverse.
 *
 * Developed by Daniel Dahme
 * Licensed under GPL-3.0-or-later
 * https://www.gnu.org/licenses/gpl-3.0.en.html
 *
 * https://base3.de/v/corefoundation
 * https://github.com/ddbase3/CoreFoundation
 **********************************************************************/

namespace Base3\CoreFoundation\Worker\Base;

use Base3\CoreFoundation\State\Api\IStateStore;
use Base3\CoreFoundation\Translation\Api\ITranslation;
use Base3\CoreFoundation\Util\Schema\JsonSchemaValidator;
use Base3\CoreFoundation\Worker\Policy\AbstractJobExecutionPolicy;
use DateTimeImmutable;

/**
 * Calendar-date policy with an earliest local execution time and at most one
 * successful run per selected date. Uses the existing job/instance state key.
 * Concrete policies supply their calendar date predicate and schema.
 */
abstract class AbstractCalendarJobPolicy extends AbstractJobExecutionPolicy {

	public function __construct(
		private readonly IStateStore $state,
		protected readonly ITranslation $translation
	) {}

	/**
	 * Match a local civil date against previously schema-validated settings.
	 */
	abstract protected function matchesDate(DateTimeImmutable $date): bool;

	public function shouldRun(string $jobName) {
		return $this->shouldRunAt($jobName, new DateTimeImmutable());
	}

	/**
	 * Evaluate without writing state. Invalid configurations deny execution.
	 */
	protected function shouldRunAt(string $jobName, DateTimeImmutable $now): bool {
		$this->setReason('');
		if (!(new JsonSchemaValidator())->validate((object)$this->data, $this->getSchema())['valid']) {
			$this->setReason($this->label('invalid_schedule'));
			return false;
		}
		if (!$this->matchesDate($now)) {
			$this->setReason($this->label('date_not_selected'));
			return false;
		}
		if ($now->format('H:i') < $this->data['time']) {
			$this->setReason($this->label('before_time'));
			return false;
		}
		$last = $this->state->get($this->runKey($jobName), '');
		if (is_string($last) && substr($last, 0, 10) >= $now->format('Y-m-d')) {
			$this->setReason($this->label('date_handled'));
			return false;
		}
		return true;
	}

	public function markRun(string $jobName) {
		$this->markRunAt($jobName, new DateTimeImmutable());
	}

	/**
	 * Record completion at the caller's successful run boundary.
	 */
	protected function markRunAt(string $jobName, DateTimeImmutable $now): void {
		$this->state->set($this->runKey($jobName), $now->format('Y-m-d H:i:s'));
	}

	private function runKey(string $jobName): string {
		return $this->stateKey($jobName, static::getName(), 'last_run_at', $this->getPolicyId());
	}

	protected function label(string $key): string {
		return $this->translation->translate('WorkerPolicy', 'calendar_common', $key);
	}

	/**
	 * Complete the typed schema with the common time and optional instance ID.
	 */
	protected function calendarSchema(string $title, array $fields): array {
		return [
			'type' => 'object',
			'title' => $title,
			'additionalProperties' => false,
			'required' => [...array_keys($fields), 'time'],
			'properties' => $fields + [
				'time' => [
					'type' => 'string',
					'title' => $this->label('time'),
					'description' => $this->label('time_hint'),
					'pattern' => '^([01][0-9]|2[0-3]):[0-5][0-9]$',
					'default' => '08:00'
				],
				'id' => [
					'type' => 'string',
					'title' => $this->label('instance'),
					'description' => $this->label('instance_hint')
				]
			]
		];
	}

	protected function weekdayField(): array {
		return $this->enumList('weekdays', 'weekdays_hint', 'weekday_', 7, [1]);
	}

	protected function monthsField(): array {
		return $this->enumList('months', 'months_hint', 'month_', 12, range(1, 12));
	}

	protected function monthField(): array {
		return [
			'type' => 'integer',
			'title' => $this->label('month'),
			'description' => $this->label('month_hint'),
			'enum' => range(1, 12),
			'enumNames' => array_map(fn(int $value): string => $this->label('month_' . $value), range(1, 12)),
			'default' => 1
		];
	}

	protected function dayField(): array {
		return [
			'type' => 'integer',
			'title' => $this->label('day'),
			'description' => $this->label('day_hint'),
			'minimum' => 1, 'maximum' => 31, 'default' => 1
		];
	}

	/**
	 * At least one selected month must contain the requested day in some year.
	 */
	protected function monthDayConstraint(bool $multiple): array {
		$monthKey = $multiple ? 'months' : 'month';
		$months = static fn(array $allowed): array => $multiple
			? ['contains' => ['enum' => $allowed]]
			: ['enum' => $allowed];
		return ['anyOf' => [
			['properties' => ['day' => ['maximum' => 29]]],
			['properties' => ['day' => ['const' => 30], $monthKey => $months([1,3,4,5,6,7,8,9,10,11,12])]],
			['properties' => ['day' => ['const' => 31], $monthKey => $months([1,3,5,7,8,10,12])]]
		]];
	}

	private function enumList(string $title, string $hint, string $prefix, int $max, array $default): array {
		$values = range(1, $max);
		return [
			'type' => 'array',
			'title' => $this->label($title),
			'description' => $this->label($hint),
			'minItems' => 1,
			'maxItems' => $max,
			'uniqueItems' => true,
			'default' => $default,
			'items' => [
				'type' => 'integer',
				'enum' => $values,
				'enumNames' => array_map(fn(int $value): string => $this->label($prefix . $value), $values)
			]
		];
	}
}

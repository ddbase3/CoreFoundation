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

namespace Base3\CoreFoundation\Privacy\Dto;

use InvalidArgumentException;

/**
 * Explicit result of one owner batch; never interpret an absent result as NO_DATA.
 */
final readonly class PrivacyProviderResult {
	/**
	 * @param PrivacyOutcome $outcome Current owner outcome
	 * @param string $reasonCode Owner-defined technical reason, mandatory for non-complete outcomes
	 * @param list<array<string,mixed>> $records Subject-scoped, minimized structured export rows
	 * @param list<PrivacyExportArtifact> $artifacts Subject-scoped export file references
	 * @param string|null $nextCursor Continuation for an incomplete batch only
	 * @throws InvalidArgumentException Invalid or misleading result
	 */
	public function __construct(
		public PrivacyOutcome $outcome,
		public string $reasonCode = '',
		public array $records = [],
		public array $artifacts = [],
		public ?string $nextCursor = null
	) {
		if ($outcome !== PrivacyOutcome::COMPLETE && trim($reasonCode) === '') throw new InvalidArgumentException('Non-complete results require a reason code.');
		if (!array_is_list($records) || !array_is_list($artifacts)) throw new InvalidArgumentException('Expected bounded lists.');
		foreach ($records as $record) {
			if (!is_array($record)) throw new InvalidArgumentException('Export records must be structured arrays.');
		}
		foreach ($artifacts as $artifact) {
			if (!$artifact instanceof PrivacyExportArtifact) throw new InvalidArgumentException('Invalid export artifact.');
		}
		if ($nextCursor !== null && ($outcome !== PrivacyOutcome::PARTIAL || $nextCursor === '')) throw new InvalidArgumentException('Only a partial result may have a continuation.');
		if (!in_array($outcome, [PrivacyOutcome::COMPLETE, PrivacyOutcome::PARTIAL], true) && ($records || $artifacts)) {
			throw new InvalidArgumentException('An unresolved or empty result cannot certify export records.');
		}
	}
}

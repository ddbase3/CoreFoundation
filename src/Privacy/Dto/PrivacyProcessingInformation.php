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
 * Owner's technical description of one processing activity. Not a legal notice.
 */
final readonly class PrivacyProcessingInformation {
	/**
	 * @param string $id Stable owner-local activity identifier
	 * @param string $purpose Processing purpose, resolved for the deployment
	 * @param list<string> $dataCategories Actual relevant categories
	 * @param list<string> $sources Actual source categories
	 * @param list<string> $recipients Recipient categories, including applicable external services
	 * @param string $retention Actual retention/deletion rule or documented gap
	 * @param string|null $legalBasis Deployment-determined basis, null if not established
	 * @param string|null $automatedDecision Relevant automated-decision information or null
	 */
	public function __construct(
		public string $id,
		public string $purpose,
		public array $dataCategories,
		public array $sources,
		public array $recipients,
		public string $retention,
		public ?string $legalBasis = null,
		public ?string $automatedDecision = null
	) {
		foreach ([$id, $purpose, $retention] as $required) {
			if (trim($required) === '') throw new InvalidArgumentException('Processing activity requires identity, purpose and retention information.');
		}
	}
}

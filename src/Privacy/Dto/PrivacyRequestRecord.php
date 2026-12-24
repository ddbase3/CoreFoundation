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

use DateTimeImmutable;

/**
 * Authorized view of the workflow record, not another owner data store.
 */
final readonly class PrivacyRequestRecord {
	/**
	 * @param PrivacyRequest $request Original request
	 * @param PrivacyRequestState $state Overall workflow state
	 * @param DateTimeImmutable $receivedAt Verified receipt time
	 * @param DateTimeImmutable|null $dueAt Controller-determined deadline
	 * @param array<string,PrivacyProviderResult> $results Explicit results keyed by owner component ID
	 * @param string|null $decisionReason Authorized review/extension/refusal explanation
	 */
	public function __construct(
		public PrivacyRequest $request,
		public PrivacyRequestState $state,
		public DateTimeImmutable $receivedAt,
		public ?DateTimeImmutable $dueAt = null,
		public array $results = [],
		public ?string $decisionReason = null
	) {}
}

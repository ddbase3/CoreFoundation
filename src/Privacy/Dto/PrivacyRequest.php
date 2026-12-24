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

use Base3\CoreFoundation\Authorization\Dto\SubjectReference;
use InvalidArgumentException;

/**
 * Immutable request identity and requested operation; not itself authorization.
 */
final readonly class PrivacyRequest {
	/**
	 * @param string $id Opaque request ID assigned by the workflow
	 * @param SubjectReference $actor Trusted originating actor in the owning registered authority/instance, distinct from subject
	 * @param PrivacySubject $subject Exact subject selector
	 * @param PrivacyOperation $operation Requested right or processing operation
	 * @param array<string,mixed> $parameters Owner-specific structured scope and requested change; never credentials
	 * @throws InvalidArgumentException On missing request identity
	 */
	public function __construct(
		public string $id,
		public SubjectReference $actor,
		public PrivacySubject $subject,
		public PrivacyOperation $operation,
		public array $parameters = []
	) {
		if (trim($id) === '') throw new InvalidArgumentException('A privacy request ID is required.');
	}
}

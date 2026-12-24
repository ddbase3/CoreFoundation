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
 * An exact subject selector within one authority instance, not proof of identity.
 */
final readonly class PrivacySubject {
	/**
	 * Native account IDs use the existing SubjectReference without login or email conversion.
	 * An external reference is an opaque identifier assigned by the verified external-subject workflow.
	 * @param string $authority Owning identity authority
	 * @param string $instance Exact host/controller instance identifier
	 * @param SubjectReference|null $account Native user account selector
	 * @param string|null $externalReference Opaque non-account selector
	 * @throws InvalidArgumentException For ambiguous selectors or mismatched authority
	 */
	public function __construct(
		public string $authority,
		public string $instance,
		public ?SubjectReference $account = null,
		public ?string $externalReference = null
	) {
		if (trim($authority) === '' || trim($instance) === '' || ($account === null) === ($externalReference === null)
			|| ($account !== null && ($account->kind !== 'user' || $account->authority !== $authority))
			|| ($externalReference !== null && trim($externalReference) === '')) {
			throw new InvalidArgumentException('A privacy subject needs one authority-scoped selector.');
		}
	}
}

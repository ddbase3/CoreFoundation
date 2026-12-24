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
 * Bounded, resumable owner work for a verified and expressly authorized request.
 */
final readonly class PrivacyProviderRequest {
	/**
	 * @param PrivacyRequest $request Original verified, authorized request
	 * @param string $operationId Stable owner operation ID for idempotent retry
	 * @param int $limit Maximum returned records in this batch (positive)
	 * @param string|null $cursor Opaque owner cursor from previous partial result
	 * @throws InvalidArgumentException On invalid bounds or identity
	 */
	public function __construct(
		public PrivacyRequest $request,
		public string $operationId,
		public int $limit,
		public ?string $cursor = null
	) {
		if (trim($operationId) === '' || $limit < 1 || ($cursor !== null && $cursor === '')) {
			throw new InvalidArgumentException('Invalid owner operation identity or batch bounds.');
		}
	}
}

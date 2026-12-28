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

namespace Base3\CoreFoundation\Token\Api;

/** Atomic replay prevention using the existing scoped token store. */
interface IReplayTokenStore extends IToken {

	/**
	 * Claim a previously unused token until its expiry. Concurrent claims for
	 * the same scope, ID and token must have at most one successful result.
	 * @param string $scope Existing token scope.
	 * @param string $id Scope owner.
	 * @param string $token Verified unpredictable request nonce.
	 * @param int $duration Positive retention in seconds.
	 * @return bool True only after a successful durable claim; false for replay.
	 * @throws \RuntimeException On invalid input or unavailable/corrupt storage.
	 * Only digests and expiry are stored; failed signature checks must never call this method.
	 */
	public function claim(string $scope, string $id, string $token, int $duration): bool;
}

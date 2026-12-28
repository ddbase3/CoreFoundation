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

namespace Base3\CoreFoundation\Session\Api;

/**
 * Optional browser persistence capability of an existing native session.
 * The session ID, storage, and authentication authority remain unchanged.
 * Hosts without this capability continue to implement ISession alone.
 */
interface IPersistentSession extends ISession {

	/**
	 * Configured maximum remembered-login duration, in seconds.
	 * @return int Positive duration when enabled, zero when disabled.
	 * @throws \RuntimeException If the deployment specifies an invalid duration.
	 */
	public function getRememberLifetime(): int;

	/**
	 * Normal authenticated session idle limit, independent of remembered logins.
	 * @return int Positive duration in seconds.
	 */
	public function getIdleLifetime(): int;

	/**
	 * Change only the current native session cookie. No identity is granted,
	 * no new token is created, and no server-side expiry is extended here.
	 * Call while the session is active, before sending response headers.
	 * @param int $expiresAt Unix expiry time; zero restores a browser-session cookie.
	 * @return bool Whether a cookie header could be emitted; false for inactive,
	 * unsupported, expired or out-of-policy requests or sent headers.
	 */
	public function setCookieExpiry(int $expiresAt): bool;
}

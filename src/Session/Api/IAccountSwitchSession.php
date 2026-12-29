<?php declare(strict_types=1);

namespace Base3\CoreFoundation\Session\Api;

/** Optional capability of the existing authenticated browser session. Neither creates users nor grants permissions. */
interface IAccountSwitchSession {

	/**
	 * Replace the active authenticated native identity with an authorized target, preserving only the original session for return.
	 * The implementation must revalidate the original native admin permission and exact target binding, renew the session ID,
	 * and reject nested switches. No password, credential or permission is copied to the target.
	 * @param array{id:string,login:string,revision:string} $target Trusted native directory binding, not request-supplied identity.
	 * @return bool True if the existing browser session was changed; the client must reload the full document.
	 * @throws \RuntimeException On session or directory failure.
	 */
	public function switchAccount(array $target): bool;

	/**
	 * Restore the original still-valid account from this session only. No subject may be supplied by the caller.
	 * @return bool True on confirmed restoration; false on missing or revoked origin.
	 * @throws \RuntimeException On session failure.
	 */
	public function returnToAccount(): bool;

	/**
	 * Minimal switch information for the authenticated page, not an authorization decision.
	 * @return array{original:string,current:string,expires:int}|null Active switch, or null.
	 */
	public function accountSwitch(): ?array;
}

<?php declare(strict_types=1);

namespace Base3\CoreFoundation\Accesscontrol\Api;

/** Optional account-owned protection at the native password verification boundary. */
interface IAccountLoginGuard {

	/**
	 * Reserve a bounded login attempt before checking a password.
	 * @param string $login Submitted native login, not a numeric user ID.
	 * @return bool False when throttled; no identity or permission is granted.
	 * @throws \RuntimeException On unavailable protection.
	 */
	public function allowAttempt(string $login): bool;

	/**
	 * Determine whether a freshly password-verified native account requires a factor.
	 * @param int $id Verified native account ID.
	 * @param string $login Exact verified login.
	 * @param int $revision Credential revision observed during password verification.
	 * @return bool|null True for an enrolled factor, false for none, null for a stale or invalid account.
	 * No factor is consumed and no authentication or permission is granted.
	 * @throws \RuntimeException On unavailable storage or invalid factor records.
	 */
	public function requiresFactorAfterPassword(int $id, string $login, int $revision): ?bool;

	/**
	 * Verify the enrolled second factor after successful native password validation.
	 * @param int $id Verified native account ID.
	 * @param string $login Exact verified login.
	 * @param int $revision Credential revision observed during password verification.
	 * @param string $factor Submitted authenticator or single-use recovery code, possibly empty.
	 * @return bool Whether the current account permits this login. Recovery codes and
	 * accepted TOTP time steps are consumed atomically; changed credentials deny.
	 * @throws \RuntimeException On unavailable storage or encryption.
	 */
	public function verifyAfterPassword(int $id, string $login, int $revision, #[\SensitiveParameter] string $factor): bool;
}

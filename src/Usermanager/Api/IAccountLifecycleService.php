<?php declare(strict_types=1);

namespace Base3\CoreFoundation\Usermanager\Api;

/**
 * Optional account lifecycle for a locally owned account directory. Not a host
 * authentication adapter. Callers must protect browser mutations against CSRF.
 */
interface IAccountLifecycleService extends IAccountApprovalService {

	/** @return bool Whether a configured delivery channel accepts account mail. */
	public function canSendMail(): bool;

	/**
	 * Create an unapproved visitor account and send its verification code.
	 * @param array $data firstname, surname, email, language
	 * @return bool Whether the request was accepted; never implies membership or additional grants.
	 * @throws \RuntimeException On infrastructure failure.
	 */
	public function register(string $login, #[\SensitiveParameter] string $password, array $data): bool;

	/** @return bool Whether a verification request was accepted, without disclosing lookup results. */
	public function requestVerification(string $login): bool;

	/**
	 * Confirm the exact account's address by its unexpired, account-bound email code.
	 * This action does not authenticate the user, change the password, enable a second
	 * factor, approve membership or grant permissions.
	 * @param string $login Exact account login, not a display name or email address.
	 * @param string $code Secret one-time verification code delivered to that address.
	 * @param string $password Deprecated wire parameter; pass an empty string. Not used for verification.
	 * @return bool True only when the current address was confirmed by this operation.
	 * @throws \RuntimeException On infrastructure failure.
	 */
	public function verifyEmail(string $login, #[\SensitiveParameter] string $code, #[\SensitiveParameter] string $password): bool;

	/** @return bool Whether a reset request was accepted, without disclosing lookup results. */
	public function requestReset(string $login): bool;

	/** @return bool Whether a verified address's unexpired code replaced the credential once. */
	public function resetPassword(string $login, #[\SensitiveParameter] string $code, #[\SensitiveParameter] string $password): bool;

	/** @return bool Whether the current authenticated user's old credential was verified and replaced. */
	public function changePassword(#[\SensitiveParameter] string $old, #[\SensitiveParameter] string $new): bool;

}

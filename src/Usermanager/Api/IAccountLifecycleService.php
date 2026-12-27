<?php declare(strict_types=1);

namespace Base3\CoreFoundation\Usermanager\Api;

/**
 * Optional account lifecycle for a locally owned account directory. Not a host
 * authentication adapter. Callers must protect browser mutations against CSRF.
 */
interface IAccountLifecycleService {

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

	/** @return bool Whether the exact account's unexpired code confirmed its address once. */
	public function verifyEmail(string $login, #[\SensitiveParameter] string $code, #[\SensitiveParameter] string $password): bool;

	/** @return bool Whether a reset request was accepted, without disclosing lookup results. */
	public function requestReset(string $login): bool;

	/** @return bool Whether a verified address's unexpired code replaced the credential once. */
	public function resetPassword(string $login, #[\SensitiveParameter] string $code, #[\SensitiveParameter] string $password): bool;

	/** @return bool Whether the current authenticated user's old credential was verified and replaced. */
	public function changePassword(#[\SensitiveParameter] string $old, #[\SensitiveParameter] string $new): bool;

	/**
	 * List verified unapproved visitor accounts only, with bounded server-side pagination.
	 * Requires explicit current native administration authority; does not mutate accounts.
	 * @param int $page One-based page, at most 1000000.
	 * @param int $pageSize Between 1 and 100 inclusive.
	 * @param string $search Literal substring of login, full name or email, at most 255 bytes.
	 * @param string $sort One of id, name, fullname, email, email_verified_at.
	 * @param string $direction asc or desc.
	 * @return array{rows:array,total:int} Page and matching count, with stable ID tie-breaker.
	 * @throws \InvalidArgumentException On invalid query parameters.
	 * @throws \RuntimeException On denied authority or storage failure.
	 */
	public function pendingAccounts(int $page = 1, int $pageSize = 50, string $search = '', string $sort = 'name', string $direction = 'asc'): array;

	/** @return bool Whether current authorization allowed approval of a verified visitor as a member. */
	public function approve(int $id): bool;
}

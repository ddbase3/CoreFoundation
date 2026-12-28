<?php declare(strict_types=1);

namespace Base3\CoreFoundation\Usermanager\Api;

/** Native account approval capability. Bind only where the account directory is administered. */
interface IAccountApprovalService {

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

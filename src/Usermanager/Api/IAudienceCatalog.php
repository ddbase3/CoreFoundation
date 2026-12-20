<?php declare(strict_types=1);

namespace Base3\CoreFoundation\Usermanager\Api;

use Base3\CoreFoundation\Usermanager\User;

/** Host-owned BASE3 audience evaluation, not an authorization decision. */
interface IAudienceCatalog {
	/**
	 * @return list<string> Current logical BASE3 group names, not native role IDs.
	 * @throws \Throwable On catalog failure; read-only.
	 */
	public function groupNames(): array;

	/**
	 * Validate the complete expression, including referenced groups and criteria.
	 * @param array $expression Empty means no members.
	 * @return void
	 * @throws \InvalidArgumentException For unsupported or malformed expressions.
	 */
	public function validateAudience(array $expression): void;

	/**
	 * Check membership using the same evaluator and groups as host features.
	 * @param User|null $user Trusted host identity, never client input
	 * @param array $expression Validated complete audience
	 * @return bool Whether the subject belongs to the audience
	 * @throws \Throwable On invalid or unavailable data; no writes or grants.
	 */
	public function matchesAudience(?User $user, array $expression): bool;
}

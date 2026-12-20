<?php declare(strict_types=1);

namespace Base3\CoreFoundation\Usermanager\Api;

use Base3\CoreFoundation\Usermanager\User;

/**
 * Canonical logical BASE3 audience evaluation for the active host.
 * Membership is not an authorization decision or a native role assignment.
 */
interface IAudienceCatalog {

	/**
	 * Lists code-owned and host-managed logical group names from the same
	 * catalog exercised by feature authorization and other audience consumers.
	 * @return list<string> Unique logical BASE3 group names, not native role IDs
	 * @throws \Throwable On unavailable or malformed catalog data
	 * @sideEffects None; does not create settings or memberships.
	 */
	public function groupNames(): array;

	/**
	 * Validates the complete expression, including all referenced logical groups
	 * and discovered criteria. Empty expressions select nobody.
	 * @param array $expression Logical audience expression
	 * @return void
	 * @throws \InvalidArgumentException On unsupported or malformed expressions
	 * @throws \Throwable On catalog failure
	 * @sideEffects None.
	 */
	public function validateAudience(array $expression): void;

	/**
	 * Evaluates membership using the trusted subject, not the current request
	 * actor unless that actor is the supplied subject. The same group membership
	 * rules apply to interactive requests and background jobs.
	 * @param User|null $user Verified host identity, or null for the anonymous subject
	 * @param array $expression Complete audience expression
	 * @return bool Whether the subject belongs to the audience
	 * @throws \Throwable On invalid or unavailable data; callers must fail closed
	 * @sideEffects None; never writes or grants native permissions.
	 */
	public function matchesAudience(?User $user, array $expression): bool;
}

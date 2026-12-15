<?php declare(strict_types=1);

namespace Base3\CoreFoundation\Settings\Api;

use Base3\CoreFoundation\Api\IBase;

/**
 * A discoverable, code-owned settings definition. Its class-map name is the
 * stable composition key, independent of the domain record ID.
 * Domain configuration owners retain identity validation and persistence.
 */
interface IFixedSettingsDefinition extends IBase {

	/**
	 * Declares whether this definition belongs to an application by default.
	 * Project composition may override this value by exact getName(). The
	 * method must be deterministic and independent of users, credentials,
	 * stored settings, request context and operational activation.
	 *
	 * @return bool True to include the definition unless composition overrides it.
	 * @sideEffects None. Must not read or write persistent state or perform I/O.
	 */
	public function isAvailableByDefault(): bool;
}

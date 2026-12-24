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

namespace Base3\CoreFoundation\Settings;

use Base3\CoreFoundation\Settings\Api\IFixedSettingsDefinition;
use InvalidArgumentException;

/**
 * Evaluates one definition against the application's static composition map.
 * The container owns composition. This class performs no registration,
 * discovery, persistence, runtime selection or authorization.
 */
final class FixedSettingsDefinitionAvailability {

	public const PARAMETER = 'fixedSettingsDefinitionOverrides';

	/**
	 * @param array<string,bool> $overrides Exact getName() keys and availability
	 *        decisions from the final application composition; unknown names are
	 *        permitted. An empty map leaves all definition defaults unchanged.
	 * @throws InvalidArgumentException For malformed names or non-boolean values.
	 */
	public function __construct(private readonly array $overrides = []) {
		foreach ($overrides as $name => $available) {
			if (!is_string($name) || $name === '' || $name !== strtolower($name) || trim($name) !== $name) {
				throw new InvalidArgumentException('Invalid fixed settings definition name.');
			}
			if (!is_bool($available)) {
				throw new InvalidArgumentException('Fixed settings definition override must be boolean: ' . $name);
			}
		}
	}

	/**
	 * @param IFixedSettingsDefinition $definition An already discovered definition.
	 * @return bool Effective application membership, not activation or permission.
	 *              An explicit boolean wins; an absent name uses the definition's default.
	 * @sideEffects None.
	 */
	public function isAvailable(IFixedSettingsDefinition $definition): bool {
		return $this->overrides[$definition::getName()] ?? $definition->isAvailableByDefault();
	}
}

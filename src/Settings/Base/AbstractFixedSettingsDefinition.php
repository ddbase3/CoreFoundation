<?php declare(strict_types=1);

namespace Base3\CoreFoundation\Settings\Base;

use Base3\CoreFoundation\Settings\Api\IFixedSettingsDefinition;

/** Preserves the availability of existing code-owned settings definitions. */
abstract class AbstractFixedSettingsDefinition implements IFixedSettingsDefinition {

	public function isAvailableByDefault(): bool {
		return true;
	}
}

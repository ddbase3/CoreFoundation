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

namespace Base3\CoreFoundation\Module\Api;

use Base3\CoreFoundation\Module\Dto\ModuleStatus;

/**
 * Read-only lifecycle evidence for diagnostics and rights coordination.
 */
interface IModuleLifecycleStatus {
	/**
	 * Enumerate discoverable and historically recorded modules, including absent
	 * or interrupted modules. Unknown legacy source is not verified installation.
	 * @return array<string,ModuleStatus> Keyed by exact manifest module ID
	 * @throws \Throwable If the available source or journal cannot be read reliably
	 */
	public function getStatuses(): array;
}

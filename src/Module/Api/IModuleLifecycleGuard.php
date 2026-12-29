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

use Base3\CoreFoundation\Api\IBase;
use Base3\CoreFoundation\Module\Dto\ModuleOperation;

/**
 * Discoverable cross-module obligation check at the existing lifecycle boundary.
 * @deprecated Operational module lifecycle is retired. Standalone Core does not invoke this contract.
 */
interface IModuleLifecycleGuard extends IBase {
	/**
	 * Verify that a drained deployment can deactivate or uninstall an owner.
	 * No state changes, automatic transfers, grants or personal information in errors.
	 * @param string $module Exact manifest module ID selected by the coordinator
	 * @param ModuleOperation $operation DEACTIVATE, PREVIEW or UNINSTALL
	 * @return void Returns only when this guard's obligations permit the transition
	 * @throws \Throwable If work remains, the obligation cannot be inspected or the operation is unsafe
	 */
	public function assertCanRemove(string $module, ModuleOperation $operation): void;
}

<?php declare(strict_types=1);

namespace Base3\CoreFoundation\Module\Api;

use Base3\CoreFoundation\Api\IBase;
use Base3\CoreFoundation\Module\Dto\ModuleOperation;

/** Discoverable cross-module obligation check at the existing lifecycle boundary. */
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

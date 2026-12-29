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

use Base3\CoreFoundation\Api\IClassMap;
use Base3\CoreFoundation\Migration\Api\IMigrationRunner;
use Base3\CoreFoundation\Module\Dto\ModuleOperation;
use Base3\CoreFoundation\Module\Dto\ModuleRemovalPlan;

/**
 * Trusted deployment/host boundary, not a public request API. The caller must
 * authorize deployment, exclude concurrent operations and drain regular traffic,
 * background work and external entry points until the operation completes.
 * @deprecated Operational module lifecycle is retired. Standalone Core does not invoke this contract.
 */
interface IModuleLifecycle extends IModuleLifecycleStatus {
	/**
	 * Select the normal runtime modules in dependency order. A staged/unverified
	 * managed module or interrupted operation is excluded.
	 * @return list<string> Module IDs for the existing classmap
	 * @throws \Throwable On incompatible or missing required dependencies
	 */
	public function runtimeModules(): array;

	/**
	 * Validate and prepare one operation. Completion persists interruption
	 * evidence before any mutating owner work. Preview and adoption are read-only
	 * with respect to the owner; successful adoption records verified state.
	 * @param ModuleOperation $operation Explicit deployment operation
	 * @param string $module Exact module ID
	 * @param string|null $confirmation Digest of a previously previewed uninstall
	 * @return list<string> Modules for the same existing composition machinery
	 * @throws \Throwable On conflicts, missing source or invalid transition
	 */
	public function begin(ModuleOperation $operation, string $module, ?string $confirmation = null): array;

	/**
	 * Complete the started operation against the actual selected composition.
	 * @param IClassMap $classMap The existing classmap for the selected modules
	 * @param IMigrationRunner $migrations The composed migration owner
	 * @return ModuleRemovalPlan|null Preview inventory or null after verified completion
	 * @throws \Throwable Failure leaves a mutating operation incomplete
	 */
	public function complete(IClassMap $classMap, IMigrationRunner $migrations): ?ModuleRemovalPlan;
}

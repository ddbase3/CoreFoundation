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

namespace Base3\CoreFoundation\Module\Base;

use Base3\CoreFoundation\Module\Api\IModuleLifecycleParticipant;
use Base3\CoreFoundation\Module\Dto\ModuleOperation;
use Base3\CoreFoundation\Module\Dto\ModuleRemovalPlan;
use LogicException;

/**
 * Safe default: unsupported owner operations cannot certify completion.
 * @deprecated Operational module lifecycle is retired. Standalone Core does not invoke this contract.
 */
abstract class AbstractModuleLifecycleParticipant implements IModuleLifecycleParticipant {
	public function transition(ModuleOperation $operation, ?string $previousVersion, string $sourceVersion): void {
		throw new LogicException('Owner lifecycle transition is not implemented.');
	}

	public function planRemoval(): ModuleRemovalPlan {
		throw new LogicException('Owner removal inventory is not implemented.');
	}

	public function verifyRetainedObligation(string $departingModule, string $obligation): void {
		throw new LogicException('Retained obligation is not supported.');
	}

	public function remove(ModuleRemovalPlan $plan): void {
		throw new LogicException('Owner removal is not implemented.');
	}
}

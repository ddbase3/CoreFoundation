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
use Base3\CoreFoundation\Module\Dto\ModuleRemovalPlan;

/**
 * Exactly one discovered participant per managed module with owned resources.
 * The deployment coordinator alone calls these operations, with normal requests
 * and workers drained. The owner uses existing storage/services, never a new DDL runner.
 * @deprecated Operational module lifecycle is retired. Standalone Core does not invoke this contract.
 */
interface IModuleLifecycleParticipant extends IBase {
	/**
	 * Perform and verify the owner-specific work for install, adopt, update,
	 * activate or deactivate. Installation/update follow successful migrations;
	 * adoption only verifies existing state. Deactivation retains data and must
	 * verify that outstanding rights, retention and work remain accounted for.
	 * Implementations must be idempotent on interrupted attempts.
	 * @param ModuleOperation $operation Requested transition
	 * @param string|null $previousVersion Last verified version
	 * @param string $sourceVersion Selected source version
	 * @return void Returns only when all required owner work is verified
	 * @throws \Throwable Unavailable, unverified or failed work; never silently succeed
	 */
	public function transition(ModuleOperation $operation, ?string $previousVersion, string $sourceVersion): void;

	/**
	 * Inspect owned resources, affected processing and migration dispositions.
	 * No mutation, secrets, personal values or guessed resource prefixes.
	 * @return ModuleRemovalPlan Complete owner inventory, including surviving obligations
	 * @throws \Throwable When an accountable removal cannot be planned
	 */
	public function planRemoval(): ModuleRemovalPlan;

	/**
	 * Verify that this active receiver can durably honor a retained obligation.
	 * Read-only; no dependence on the departing owner's code.
	 * @param string $departingModule Exact departing module ID
	 * @param string $obligation Technical, non-personal obligation
	 * @return void Only if responsibility and access have been verified
	 * @throws \Throwable If the obligation cannot be honored
	 */
	public function verifyRetainedObligation(string $departingModule, string $obligation): void;

	/**
	 * Execute exactly the approved plan, safely repeating partially completed work.
	 * Verify actual cleanup/transfer and quiescence. Never reset migration history
	 * here; the existing runner owns it. Never remove source files here.
	 * @param ModuleRemovalPlan $plan Previously approved immutable plan
	 * @return void Only after verified cleanup and surviving obligations
	 * @throws \Throwable On incomplete or unsafe removal
	 */
	public function remove(ModuleRemovalPlan $plan): void;
}

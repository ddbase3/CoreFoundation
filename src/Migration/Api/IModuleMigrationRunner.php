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

namespace Base3\CoreFoundation\Migration\Api;

/**
 * Lifecycle-specific operations of the existing migration owner.
 * @deprecated Operational module lifecycle is retired. Standalone Core does not invoke this contract.
 */
interface IModuleMigrationRunner extends IMigrationRunner {
	/**
	 * Run the existing active composition with strict completion semantics.
	 * @return void No busy-lock early success
	 * @throws \Throwable If any relevant migration cannot be verified/completed
	 */
	public function migrateVerified(): void;

	/**
	 * Forget history only for expressly verified, wholly removed owner schemas.
	 * Names must resolve uniquely to providers belonging to the selected module.
	 * The ordinary migration lock and ledger are used; repeated resets are safe.
	 * @param string $module Exact manifest module ID
	 * @param list<string> $providers Already verified removed provider IDs
	 * @return void
	 * @throws \Throwable On invalid scope or persistence failure
	 */
	public function forgetRemovedProviders(string $module, array $providers): void;
}

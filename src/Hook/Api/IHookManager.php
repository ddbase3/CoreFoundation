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

namespace Base3\CoreFoundation\Hook\Api;

/**
 * Interface IHookManager
 *
 * Manages and dispatches hook listeners in the system.
 */
interface IHookManager {

	/**
	 * Dispatches a hook event to all registered listeners.
	 *
	 * @param object|string $event Either a hook object or a hook name
	 * @param mixed ...$args Optional arguments passed to listeners
	 * @return array<int, mixed> Return values from listeners
	 */
	public function dispatch(object|string $event, ...$args);

	/**
	 * Registers a hook listener.
	 *
	 * @param IHookListener $listener The listener instance to add
	 * @return void
	 */
	public function addHookListener(IHookListener $listener): void;
}

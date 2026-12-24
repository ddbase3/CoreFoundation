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

namespace Base3\CoreFoundation\Event\Api;

/**
 * Interface IEventManager
 *
 * Defines a generic event manager for registering and triggering event listeners.
 */
interface IEventManager {

	/**
	 * Registers a listener for a specific event.
	 *
	 * @param string $event Event name
	 * @param callable $listener Listener callback
	 * @param int $priority Execution priority (higher = earlier), default: 0
	 * @return void
	 */
	public function on(string $event, callable $listener, int $priority = 0): void;

	/**
	 * Registers a one-time listener for a specific event.
	 *
	 * The listener will be automatically removed after the first execution.
	 *
	 * @param string $event Event name
	 * @param callable $listener Listener callback
	 * @param int $priority Execution priority (higher = earlier), default: 0
	 * @return void
	 */
	public function once(string $event, callable $listener, int $priority = 0): void;

	/**
	 * Removes a previously registered listener for a specific event.
	 *
	 * @param string $event Event name
	 * @param callable $listener Listener callback to remove
	 * @return void
	 */
	public function off(string $event, callable $listener): void;

	/**
	 * Fires an event and calls all registered listeners.
	 *
	 * @param object|string $event An event object or event name
	 * @param mixed ...$args Additional arguments passed to the listeners
	 * @return array<int, mixed> Return values from all listeners
	 */
	public function fire(object|string $event, ...$args): array;
}

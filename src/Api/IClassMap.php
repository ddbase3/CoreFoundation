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

namespace Base3\CoreFoundation\Api;

/**
 * Interface IClassMap
 *
 * Provides methods to instantiate classes and retrieve plugin metadata.
 *
 * Note:
 * This interface includes "convenience" methods that are implemented by all
 * Base3 class map implementations via AbstractClassMap.
 */
interface IClassMap {

	/**
	 * Instantiates the given class name.
	 *
	 * @param string $class Fully qualified class name
	 * @return object|null Instance of the class, or null if not instantiable
	 */
	public function instantiate(string $class);

	/**
	 * Instantiates the given class name with constructor argument overrides.
	 *
	 * @param string $class Fully qualified class name
	 * @param array $arguments Constructor arguments by parameter name or type name
	 * @return object|null Instance of the class, or null if not instantiable
	 */
	public function instantiateWith(string $class, array $arguments = []);

	/**
	 * (Re)generates the class map cache.
	 *
	 * @param bool $regenerate If true, force regeneration even if cache exists
	 * @return void
	 */
	public function generate($regenerate = false): void;

	/**
	 * Returns all apps known to this class map.
	 *
	 * @return array
	 */
	public function getApps();

	/**
	 * Lists unique fully qualified interface names in the current class map.
	 * Includes declarations without concrete implementations and interfaces
	 * referenced by indexed classes. Does not instantiate services.
	 * Uses the existing scan scope and cache; generate(true) refreshes it.
	 *
	 * @return list<string> Interface names, sorted by name; empty if none
	 */
	public function getInterfaces(): array;

	/**
	 * Lists indexed concrete implementation classes across all apps.
	 * May autoload classes but does not instantiate them or resolve DI services.
	 * Unknown interfaces and interfaces without implementations return an empty list.
	 *
	 * @param string $interface Fully qualified interface name
	 * @return list<string> Unique available implementation class names
	 */
	public function getClassesByInterface(string $interface): array;

	/**
	 * Retrieves one or more instances matching the given search criteria.
	 *
	 * The $criteria array may contain:
	 * - 'app' (string)       Application identifier
	 * - 'interface' (string) Fully qualified interface name
	 * - 'name' (string)      Logical name as returned by getName()
	 * - 'arguments' (array)  Constructor argument overrides for instantiateWith()
	 *
	 * @param array $criteria Associative filter array
	 * @return array List of matching instances (may be empty)
	 */
	public function &getInstances(array $criteria = []);

	/**
	 * Convenience: returns all instances that implement $interface across all apps.
	 *
	 * @param string $interface Fully qualified interface name
	 * @return array
	 */
	public function &getInstancesByInterface($interface);

	/**
	 * Convenience: returns all instances that implement $interface within one app.
	 *
	 * @param string $app
	 * @param string $interface Fully qualified interface name
	 * @param bool $retry Internal: if true, do not regenerate again
	 * @return array
	 */
	public function &getInstancesByAppInterface($app, $interface, $retry = false);

	/**
	 * Convenience: returns one instance by app + logical name.
	 *
	 * @param string $app
	 * @param string $name Logical name as returned by getName()
	 * @param bool $retry Internal: if true, do not regenerate again
	 * @return object|null
	 */
	public function &getInstanceByAppName($app, $name, $retry = false);

	/**
	 * Convenience: returns the class name by interface + logical name.
	 *
	 * @param string $interface Fully qualified interface name
	 * @param string $name Logical name as returned by getName()
	 * @return string|null Fully qualified class name
	 */
	public function getClassByInterfaceName(string $interface, string $name): ?string;

	/**
	 * Convenience: returns one instance by interface + logical name.
	 *
	 * @param string $interface Fully qualified interface name
	 * @param string $name Logical name as returned by getName()
	 * @param bool $retry Internal: if true, do not regenerate again
	 * @return object|null
	 */
	public function &getInstanceByInterfaceName($interface, $name, $retry = false);

	/**
	 * Convenience: returns one instance by app + interface + logical name.
	 * If $app is empty, it behaves like getInstanceByInterfaceName().
	 *
	 * @param string $app
	 * @param string $interface Fully qualified interface name
	 * @param string $name Logical name as returned by getName()
	 * @param bool $retry Internal: if true, do not regenerate again
	 * @return object|null
	 */
	public function &getInstanceByAppInterfaceName($app, $interface, $name, $retry = false);

	/**
	 * Returns an array of all registered plugins.
	 *
	 * @return array List of plugin definitions
	 */
	public function getPlugins();
}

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
 * Interface IPlugin
 *
 * Defines a plugin initialized with its service container for runtime composition.
 */
interface IPlugin {

	/**
	 * Constructs the plugin with access to the dependency injection container.
	 *
	 * @param IContainer $container The shared service container
	 */
	public function __construct(IContainer $container);

	/**
	 * Initializes runtime composition (e.g. registers services).
	 *
	 * Called after construction to allow the plugin to configure its dependencies.
	 * Not installation, upgrade, activation, deactivation or uninstall.
	 * Do not perform destructive or persistent lifecycle work here.
	 *
	 * @return void
	 */
	public function init();

}

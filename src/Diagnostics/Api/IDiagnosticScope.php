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

namespace Base3\CoreFoundation\Diagnostics\Api;

use Base3\CoreFoundation\Api\IBase;
use Base3\CoreFoundation\Api\ISortable;

/**
 * Describes one classmap-discoverable diagnostic area and its UI display.
 *
 * The section named getName() in the providing module's DiagnosticScopes
 * translations supplies title and description. The diagnostic runner does
 * not depend on the selected UI implementation.
 */
interface IDiagnosticScope extends IBase, ISortable {

	/**
	 * Returns the IDisplay::getName() responsible for rendering this scope.
	 *
	 * The name is a technical classmap identifier, not a translated label.
	 * The host UI must skip scopes whose selected display is not installed.
	 *
	 * @return string Non-empty discoverable IDisplay name
	 */
	public function getDisplayName(): string;

}

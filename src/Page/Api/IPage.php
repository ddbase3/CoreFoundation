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

namespace Base3\CoreFoundation\Page\Api;

use Base3\CoreFoundation\Api\IOutput;

/**
 * Interface IPage
 *
 * Represents a renderable page that also provides a public URL.
 * Inherits output behavior from IOutput.
 */
interface IPage extends IOutput {

	/**
	 * Returns the public URL of the page.
	 *
	 * @return string|null The URL of the page, or null if not available
	 */
	public function getUrl();

}

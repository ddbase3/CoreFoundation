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
 * Interface IOutputSchemaProvider
 *
 * Provides schema definitions used for validating or describing structured output data.
 */
interface IOutputSchemaProvider {

	/**
	 * Returns schema definitions indexed by operation name.
	 *
	 * The schemas can be used for validation, documentation, or code generation purposes.
	 *
	 * @return array Associative array describing output schemas by operation name
	 */
	public function getOutputSchemas(): array;

}

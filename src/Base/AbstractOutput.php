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

namespace Base3\CoreFoundation\Base;

use Base3\CoreFoundation\Api\IOutput;

abstract class AbstractOutput implements IOutput {

	// Implementation of IBase

	public static function getName(): string {
		return strtolower(static::getClassName());
	}

	// Implementation of IOutput

		public function getHelp(): string {
				return 'Help of ' . static::getClassName() . "\n";
		}

	// Private methods

	private static function getClassName(): string {
		return basename(str_replace('\\', '/', static::class));
	}
}

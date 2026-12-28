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

namespace Base3\CoreFoundation\Test\Base;

use Base3\CoreFoundation\Base\AbstractClassMap;

final class RequiredNullableClassMapFixture extends AbstractClassMap {

		public function __construct(\Base3\CoreFoundation\Api\IContainer $container) {
		$this->container = $container;
		$this->ctorCache = [];
	}

protected function getScanTargets(): array {
		return [];
	}
}

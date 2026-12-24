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

namespace Base3\CoreFoundation\Worker\Policy;

use Base3\CoreFoundation\Worker\Api\IJobExecutionPolicy;

trait PolicyControlledJobTrait {

	private ?IJobExecutionPolicy $executionPolicy = null;

	public function setExecutionPolicy(IJobExecutionPolicy $policy): void {
		$this->executionPolicy = $policy;
	}

	public function markRun(): void {
		if ($this->executionPolicy === null) {
			return;
		}

		$this->executionPolicy->markRun(static::getName());
	}

}

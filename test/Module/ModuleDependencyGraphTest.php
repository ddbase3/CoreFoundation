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

namespace Base3\CoreFoundation\Test\Module;

use Base3\CoreFoundation\Module\ModuleDependencyGraph;
use PHPUnit\Framework\TestCase;

final class ModuleDependencyGraphTest extends TestCase {
	public function testDependencyOrderAndVersionValidation(): void {
		$modules = ['C' => ['version' => '1.0.0', 'dependencies' => ['B' => '^2.0']],
			'B' => ['version' => '2.1.0', 'dependencies' => ['A' => '>=1.0 <2.0']],
			'A' => ['version' => '1.5.0']];
		self::assertSame([], ModuleDependencyGraph::errors($modules));
		self::assertSame(['A','B','C'], ModuleDependencyGraph::order($modules));
		$modules['B']['version'] = '3.0.0';
		self::assertNotEmpty(ModuleDependencyGraph::errors($modules));
		unset($modules['A']);
		self::assertNotEmpty(ModuleDependencyGraph::errors($modules));
	}

	public function testCycleAndUnknownConstraintAreNotAccepted(): void {
		$modules = ['A' => ['version' => '1.0.0', 'dependencies' => ['B' => 'unrecognized']],
			'B' => ['version' => '1.0.0', 'dependencies' => ['A' => '*']]];
		self::assertCount(2, ModuleDependencyGraph::errors($modules));
	}
}

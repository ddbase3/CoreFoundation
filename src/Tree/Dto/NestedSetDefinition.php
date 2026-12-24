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

namespace Base3\CoreFoundation\Tree\Dto;

use InvalidArgumentException;

/**
 * Code-owned SQL identifiers defining one nested-set storage area.
 */
final readonly class NestedSetDefinition {

	public function __construct(
		public string $table,
		public string $scopeColumn,
		public string $parentTable,
		public string $parentKey = 'id',
		public string $idColumn = 'id',
		public string $parentColumn = 'parent_id',
		public string $leftColumn = 'lft',
		public string $rightColumn = 'rgt'
	) {
		foreach (get_object_vars($this) as $value) {
			if (preg_match('/^[a-z][a-z0-9_]*$/', $value) !== 1) {
				throw new InvalidArgumentException('Nested-set SQL identifiers must be trusted, simple identifiers.');
			}
		}
	}
}

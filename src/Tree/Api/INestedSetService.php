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

namespace Base3\CoreFoundation\Tree\Api;

use Base3\CoreFoundation\Tree\Dto\NestedSetDefinition;

/**
 * Sole mutation boundary for parent references and nested-set intervals.
 * Every operation locks its owning scope row and updates the whole tree atomically.
 */
interface INestedSetService {

	/**
	 * Inserts a new node with its domain-specific columns and immediately positions it
	 * in the nested set, under the same scope lock and database transaction.
	 * Column names and values MUST originate from trusted server-side code, never from
	 * an unvalidated request. The scope, parent and interval columns are managed here.
	 * The optional initializer runs inside the same transaction after the tree update,
	 * allowing its domain owner to persist related translations atomically.
	 * @param NestedSetDefinition $definition Trusted SQL structure definition
	 * @param int $scopeId Existing owning tree identifier
	 * @param array<string,int|string|bool|null> $values Additional domain column values
	 * @param int|null $parentId Parent node, or null for a root node
	 * @param int|null $beforeId Following sibling, or null to append
	 * @param callable(int):void|null $initialize Transactional domain row initializer
	 * @return int New node identifier
	 * @throws \InvalidArgumentException For invalid identifiers, values, parent, or position
	 * @throws \RuntimeException For database or transaction errors
	 * @sideeffect Inserts the node, recomputes its scope and optionally initializes related records
	 */
	public function insert(NestedSetDefinition $definition, int $scopeId, array $values, ?int $parentId = null, ?int $beforeId = null, ?callable $initialize = null): int;

	/**
	 * Relocates a node and its descendants within one tree, or positions an unplaced node.
	 * The node, parent and optional following sibling must belong to the same scope.
	 * A null parent creates a root; null beforeId appends to the new sibling group.
	 * @param NestedSetDefinition $definition Trusted physical storage definition
	 * @param int $scopeId Existing owning tree identifier
	 * @param int $nodeId Existing node identifier
	 * @param int|null $parentId New parent identifier, or null for root
	 * @param int|null $beforeId Insert directly before this sibling, or append
	 * @return void
	 * @throws \InvalidArgumentException For missing nodes, cycles or invalid sibling positions
	 * @throws \RuntimeException For failed locking, SQL or transaction operations
	 * @sideeffect Updates parent_id, lft and rgt transactionally for the scope
	 */
	public function move(NestedSetDefinition $definition, int $scopeId, int $nodeId, ?int $parentId = null, ?int $beforeId = null): void;

	/**
	 * Deletes a node and its complete subtree and recomputes remaining boundaries.
	 * Cascading business relationships remain the responsibility of the owning schema.
	 * @param NestedSetDefinition $definition Trusted physical storage definition
	 * @param int $scopeId Existing scope
	 * @param int $nodeId Root of the subtree to delete
	 * @return void
	 * @throws \InvalidArgumentException For an unknown node
	 * @throws \RuntimeException On SQL or transaction failure
	 * @sideeffect Deletes all records in the identified subtree atomically
	 */
	public function deleteSubtree(NestedSetDefinition $definition, int $scopeId, int $nodeId): void;

	/**
	 * Validates parents and rewrites all interval boundaries in one scope.
	 * This operation must be explicitly invoked, never used as a silent read fallback.
	 * @param NestedSetDefinition $definition Trusted physical storage definition
	 * @param int $scopeId Existing scope identifier
	 * @return void
	 * @throws \InvalidArgumentException For orphaned parents or cycles
	 * @throws \RuntimeException For database failure
	 * @sideeffect Updates all lft/rgt intervals atomically
	 */
	public function rebuild(NestedSetDefinition $definition, int $scopeId): void;
}

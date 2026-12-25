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

namespace Base3\CoreFoundation\Database\Api;

/**
 * Interface IDatabase
 *
 * Abstraction for database access used throughout the framework.
 *
 * Design principles:
 * ------------------
 * - Implementations MUST support lazy connections.
 * - Calling connect() multiple times MUST be safe.
 *
 * Consumers of this interface:
 * - SHOULD call connect() proactively before executing queries to guarantee connectivity
 * - MAY call connect() redundantly without replacing a live connection
 * - MUST use withConnectionScope() for session-bound SQL state (locks, temporary
 *   tables, session variables, or other state that must survive multiple operations)
 *
 * This explicit contract avoids:
 * - implicit connection assumptions
 * - "am I connected?" conditionals in application code
 * - accidental early or duplicate connections
 */
interface IDatabase {

	/**
	 * Establishes a database connection if not already connected.
	 *
	 * Semantics:
	 * - Implementations MUST implement this as a lazy connect.
	 * - A healthy connection MUST be reused. A known lost connection may be
	 *   replaced before dispatching new work, outside a transaction or scope.
	 * - An operation with an uncertain outcome MUST NOT be replayed.
	 * @throws \RuntimeException If a required pinned connection has been lost.
	 * - Calling this method multiple times MUST be safe.
	 */
	public function connect(): void;

	/**
	 * Indicates whether a database connection is established and not known lost.
	 * Does not establish another connection or replay work.
	 *
	 * @return bool True if a connection is currently established.
	 */
	public function connected(): bool;

	/**
	 * Closes the database connection.
	 *
	 * Semantics:
	 * - After disconnect(), connected() MUST return false.
	 * - A subsequent call to connect() MUST re-establish the connection.
	 * @throws \Throwable If a connection scope is active; a scope cannot be disconnected.
	 */
	public function disconnect(): void;

	/**
	 * Execute work on the same physical database connection. Nested scopes
	 * reuse the outer connection. The callback owns its session-bound SQL
	 * state and must release it before returning. Disconnect/reconnect is
	 * forbidden inside the scope; a lost connection aborts work. No implicit
	 * transaction, retry, or rollback of arbitrary SQL is implied.
	 * @param callable():mixed $work Synchronous operation using this database.
	 * @return mixed The callback result.
	 * @throws \Throwable Connection/scope failure or the callback exception.
	 */
	public function withConnectionScope(callable $work): mixed;

	/**
	 * Begins a database transaction.
	 *
	 * Semantics:
	 * - Implementations SHOULD throw if no connection exists (or auto-connect).
	 * - Nested transactions are implementation-defined (no requirement here).
	 */
	public function beginTransaction(): void;

	/**
	 * Commits the current transaction on its original connection.
	 * @throws \Throwable If the connection or commit fails; never reconnect to commit.
	 */
	public function commit(): void;

	/**
	 * Rolls back the current transaction on its original connection.
	 * @throws \Throwable If the original connection or rollback fails.
	 */
	public function rollback(): void;

	/**
	 * Executes a query that modifies data (INSERT, UPDATE, DELETE).
	 */
	public function nonQuery(string $query): void;

	/**
	 * Executes a query that returns a single scalar value.
	 *
	 * Semantics:
	 * - If the query yields no rows, NULL SHOULD be returned.
	 * - If multiple rows are returned, the first value is used.
	 *
	 * @return mixed Scalar value or NULL.
	 */
	public function scalarQuery(string $query): mixed;

	/**
	 * Executes a query that returns a single row as an associative array.
	 *
	 * Semantics:
	 * - If no row is found, NULL MUST be returned.
	 * - If multiple rows are found, only the first row is returned.
	 *
	 * @return array|null Row or NULL.
	 */
	public function singleQuery(string $query): ?array;

	/**
	 * Executes a query that returns a list of scalar values (single column).
	 *
	 * @return array List of scalar values.
	 */
	public function &listQuery(string $query): array;

	/**
	 * Executes a query that returns multiple rows as associative arrays.
	 *
	 * @return array List of associative rows.
	 */
	public function &multiQuery(string $query): array;

	/**
	 * Returns the number of rows affected by the last data-modifying query.
	 */
	public function affectedRows(): int;

	/**
	 * Returns the ID generated by the last INSERT operation.
	 *
	 * Note:
	 * - Backends may return int (auto-increment) or string (UUID).
	 */
	public function insertId(): int|string;

	/**
	 * Escapes a string for safe inclusion in SQL queries.
	 *
	 * Semantics:
	 * - This method MUST return a quoted-safe string fragment.
	 * - Consumers MUST still handle surrounding quotes themselves.
	 */
	public function escape(string $str): string;

	/**
	 * Indicates whether the last executed query resulted in an error.
	 */
	public function isError(): bool;

	/**
	 * Returns the numeric error code of the last error.
	 *
	 * Note (matches current MysqlDatabase behavior):
	 * - Returns 0 if no error occurred.
	 */
	public function errorNumber(): int;

	/**
	 * Returns the error message of the last error.
	 *
	 * Note (matches current MysqlDatabase behavior):
	 * - Returns an empty string if no error occurred.
	 */
	public function errorMessage(): string;
}

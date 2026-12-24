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

namespace Base3\CoreFoundation\Module\Dto;

/**
 * Lifecycle evidence, not an assertion of privacy compliance.
 */
final readonly class ModuleStatus {
	public const LEGACY = 'legacy';
	public const AVAILABLE = 'available';
	public const ACTIVE = 'active';
	public const INACTIVE = 'inactive';
	public const REMOVED = 'removed';
	public const INTERRUPTED = 'interrupted';
	public const MISSING = 'missing';
	public const CHANGED = 'changed';

	/**
	 * @param string $module Exact manifest module ID
	 * @param string $state One of the status constants
	 * @param string|null $sourceVersion Currently available version, null if absent
	 * @param string|null $installedVersion Last verified version, null if unverified
	 * @param ModuleOperation|null $pending Interrupted or in-progress operation
	 * @param array<string,string> $retainedObligations Surviving owner IDs and responsibilities
	 * @param string|null $removalDigest Original confirmed plan for interrupted uninstall
	 */
	public function __construct(
		public string $module,
		public string $state,
		public ?string $sourceVersion,
		public ?string $installedVersion,
		public ?ModuleOperation $pending = null,
		public array $retainedObligations = [],
		public ?string $removalDigest = null
	) {}
}

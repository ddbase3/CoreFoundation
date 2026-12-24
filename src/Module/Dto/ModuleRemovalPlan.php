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

use InvalidArgumentException;

/**
 * Non-personal, deterministic inventory of the owner's planned uninstall.
 */
final readonly class ModuleRemovalPlan {
	/**
	 * @param list<string> $resources Technical descriptions of all owned resource dispositions
	 * @param list<string> $removedProviders Migration provider IDs whose entire schema will be removed
	 * @param list<string> $retainedProviders Migration provider IDs whose schema and history will remain
	 * @param array<string,string> $retainedObligations Surviving module ID => technical obligation description
	 * @throws InvalidArgumentException Invalid or overlapping dispositions
	 */
	public function __construct(
		public array $resources,
		public array $removedProviders = [],
		public array $retainedProviders = [],
		public array $retainedObligations = []
	) {
		foreach ([$resources, $removedProviders, $retainedProviders] as $items) {
			if (!array_is_list($items)) throw new InvalidArgumentException('Expected a list.');
			foreach ($items as $item) {
				if (!is_string($item) || trim($item) === '') throw new InvalidArgumentException('Empty removal disposition.');
			}
			if (count(array_unique($items)) !== count($items)) throw new InvalidArgumentException('Duplicate removal disposition.');
		}
		if (array_intersect($removedProviders, $retainedProviders)) throw new InvalidArgumentException('Conflicting migration dispositions.');
		foreach ($retainedObligations as $owner => $description) {
			if (!is_string($owner) || $owner === '' || !is_string($description) || trim($description) === '') throw new InvalidArgumentException('Invalid retained obligation.');
		}
		if ($retainedProviders && !$retainedObligations) throw new InvalidArgumentException('Retained schema requires a surviving responsible owner.');
	}

	/**
	 * @return array<string,array> Serializable non-personal evidence
	 */
	public function toArray(): array {
		return ['resources' => $this->resources, 'removedProviders' => $this->removedProviders,
			'retainedProviders' => $this->retainedProviders, 'retainedObligations' => $this->retainedObligations];
	}

	/**
	 * @param string $module Exact module ID
	 * @param string $version Installed source version
	 * @return string Confirmation digest bound to this module, version and plan
	 */
	public function digest(string $module, string $version): string {
		return hash('sha256', json_encode([$module, $version, $this->toArray()], JSON_THROW_ON_ERROR));
	}
}

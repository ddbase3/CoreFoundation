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

use Base3\CoreFoundation\Api\IClassMap;
use Base3\CoreFoundation\Util\Schema\JsonSchemaValidator;
use Base3\CoreFoundation\Worker\Api\IJobExecutionPolicy;
use InvalidArgumentException;

/**
 * Discover, configure and describe existing execution policies. Does not execute a job.
 */
final class JobExecutionPolicyResolver {
	public function __construct(private readonly IClassMap $classes) {}

	/**
	 * @return array<string,IJobExecutionPolicy> Discoverable policy instances, without executing or configuring them.
	 */
	public function instances(): array {
		$rows = [];
		foreach ($this->classes->getInstancesByInterface(IJobExecutionPolicy::class) as $policy) {
			if (!$policy instanceof IJobExecutionPolicy) continue;
			$id = $policy::getName();
			if ($id === '' || isset($rows[$id])) throw new InvalidArgumentException('Invalid or duplicate job policy.');
			$rows[$id] = $policy;
		}
		return $rows;
	}

	/**
	 * @return array<string,array{id:string,label:string,class:string,schema:array}> Discovered schemas; no state writes.
	 */
	public function options(): array {
		$rows = [];
		foreach ($this->instances() as $id=>$policy) {
			$short = (new \ReflectionClass($policy))->getShortName();
			$label = trim(str_replace(' Job Policy', '', preg_replace('/(?<!^)[A-Z]/', ' $0', $short) ?? $short));
			$schema = $policy->getSchema();
			if (is_string($schema['title'] ?? null) && trim($schema['title']) !== '') $label = $schema['title'];
			$rows[$id] = ['id' => $id, 'label' => $label, 'class' => $policy::class, 'schema' => $schema];
		}
		uasort($rows, static fn(array $a, array $b): int => strcasecmp($a['label'], $b['label']));
		return $rows;
	}

	/**
	 * Resolve the configured policy via the existing class map.
	 * @param array $definition policy name and data
	 * @return IJobExecutionPolicy|null Unknown or absent policy yields null.
	 * @throws \Throwable On construction/configuration failure.
	 * Does not call shouldRun or markRun; the caller owns those operations.
	 */
	public function resolve(array $definition): ?IJobExecutionPolicy {
		$name = $definition['policy'] ?? null;
		if (!is_scalar($name) || trim((string)$name) === '') return null;
		$policy = $this->classes->getInstanceByInterfaceName(IJobExecutionPolicy::class, (string)$name);
		if (!$policy instanceof IJobExecutionPolicy) return null;
		$data = $definition['data'] ?? [];
		$policy->setData(is_array($data) ? $data : []);
		return $policy;
	}

	/**
	 * Validate nested policy definitions using their discovered schemas.
	 * @param array $definition Canonical policy and data pair
	 * @param string $identity Stable execution identity; internal policy IDs cannot be client supplied
	 * @return array Validated definition with isolated policy IDs
	 * @throws InvalidArgumentException On unknown policy, invalid schema or excessive nesting.
	 */
	public function isolated(array $definition, string $identity, int $depth = 0): array {
		if ($depth > 12 || !is_string($definition['policy'] ?? null) || !is_array($definition['data'] ?? null)) {
			throw new InvalidArgumentException('Invalid job policy definition.');
		}
		$id = $definition['policy'];
		$policy = $this->classes->getInstanceByInterfaceName(IJobExecutionPolicy::class, $id);
		if (!$policy instanceof IJobExecutionPolicy) throw new InvalidArgumentException('Unknown job policy.');
		$schema = $policy->getSchema();
		$data = $definition['data'];
		$instanceId = 'm_' . hash('sha256', $identity);
		// Nested policies use the existing policy/data grammar, not a second timing language.
		if (($schema['type'] ?? null) === 'array' && isset($schema['items']['properties']['policy'])) {
			$items = $data['items'] ?? $data;
			if (!is_array($items) || !array_is_list($items) || !$items || count($items) > 40) throw new InvalidArgumentException('Invalid policy items.');
			$data = ['items' => array_map(fn(array $item, int $i): array => $this->isolated($item, $identity . ':' . $i, $depth + 1), $items, array_keys($items))];
		} elseif (isset($schema['properties']['policy'], $schema['properties']['data'])) {
			$data = $this->isolated($data['item'] ?? $data, $identity . ':not', $depth + 1);
		} else {
			unset($data['id'], $data['policy_id']);
			$properties = $schema['properties'] ?? [];
			if (array_key_exists('id', $properties)) $data['id'] = $instanceId;
			if ($schema !== [] && !(new JsonSchemaValidator())->validate((object)$data, $schema)['valid']) {
				throw new InvalidArgumentException('Invalid policy configuration.');
			}
			if ($schema === [] && $data !== []) throw new InvalidArgumentException('Policy has no configuration.');
		}
		return ['policy' => $id, 'data' => $data];
	}
}

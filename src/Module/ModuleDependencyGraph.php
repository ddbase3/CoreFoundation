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

namespace Base3\CoreFoundation\Module;

use RuntimeException;

/**
 * Shared dependency analysis for source diagnosis and deployment composition.
 */
final class ModuleDependencyGraph {
	/**
	 * @param array<string,array<string,mixed>> $modules Manifest declarations in scope
	 * @return list<string> Ordered dependency errors; empty when evaluable and valid
	 */
	public static function errors(array $modules): array {
		$errors = [];
		foreach ($modules as $name => $manifest) {
			foreach ($manifest['dependencies'] ?? [] as $dependency => $constraint) {
				if (!isset($modules[$dependency])) {
					$errors[] = $name . ' requires missing ' . $dependency;
				} else {
					$match = self::matchesConstraint($modules[$dependency]['version'], $constraint);
					if ($match === null) $errors[] = $name . ' has unsupported constraint for ' . $dependency;
					elseif (!$match) $errors[] = $name . ' requires ' . $dependency . ' ' . $constraint;
				}
			}
		}
		try {
			self::order($modules);
		} catch (RuntimeException $exception) {
			$errors[] = $exception->getMessage();
		}
		return $errors;
	}

	/**
	 * @param array<string,array<string,mixed>> $modules Manifest declarations
	 * @return list<string> Dependencies precede consumers
	 * @throws RuntimeException For cyclic dependencies
	 */
	public static function order(array $modules): array {
		$state = [];
		$order = [];
		$visit = function (string $name) use (&$visit, &$state, &$order, $modules): void {
			if (($state[$name] ?? 0) === 1) throw new RuntimeException('Cyclic module dependency: ' . $name);
			if (($state[$name] ?? 0) === 2) return;
			$state[$name] = 1;
			foreach (array_keys($modules[$name]['dependencies'] ?? []) as $dependency) {
				if (isset($modules[$dependency])) $visit($dependency);
			}
			$state[$name] = 2;
			$order[] = $name;
		};
		foreach (array_keys($modules) as $name) $visit($name);
		return $order;
	}

	/**
	 * Checks the documented basic Composer-style constraints. Unknown syntax fails closed.
	 * @return bool|null Null means the expression cannot be evaluated reliably
	 */
	private static function matchesConstraint(string $version, string $constraint): ?bool {
		foreach(preg_split('/\s*\|\|\s*/', trim($constraint)) ?: [] as $alternative) {
			$parts = preg_split('/\s*,\s*|\s+/', trim($alternative), -1, PREG_SPLIT_NO_EMPTY);
			if(!$parts) return null;
			$all = true;
			foreach($parts as $part) {
				if($part === '*') continue;
				if(!preg_match('/^(\^|~|>=|<=|>|<|==|=)?(\d+(?:\.\d+){0,2})(\.\*)?$/D', $part, $match)) return null;
				$operator = $match[1] ?: '=';
				$raw = $match[2];
				$digits = array_map('intval', explode('.', $raw));
				$length = count($digits);
				$digits = array_pad($digits, 3, 0);
				$lower = implode('.', $digits);
				if(($match[3] ?? '') === '.*') {
					if($operator !== '=') return null;
					$upper = $length === 1 ? ($digits[0] + 1) . '.0.0' : $digits[0] . '.' . ($digits[1] + 1) . '.0';
					$okay = version_compare($version, $lower, '>=') && version_compare($version, $upper, '<');
				} elseif($operator === '^' || $operator === '~') {
					if($operator === '^') {
						if($digits[0] > 0) $upper = ($digits[0] + 1) . '.0.0';
						elseif($digits[1] > 0) $upper = '0.' . ($digits[1] + 1) . '.0';
						else $upper = '0.0.' . ($digits[2] + 1);
					} else {
						$upper = $length >= 3 ? $digits[0] . '.' . ($digits[1] + 1) . '.0' : ($digits[0] + 1) . '.0.0';
					}
					$okay = version_compare($version, $lower, '>=') && version_compare($version, $upper, '<');
				} else {
					$okay = version_compare($version, $lower, $operator);
				}
				$all = $all && $okay;
			}
			if($all) return true;
		}
		return false;
	}

}

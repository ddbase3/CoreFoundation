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

namespace Base3\CoreFoundation\Base;

use Base3\CoreFoundation\Api\IBase;
use Base3\CoreFoundation\Api\ICheck;
use Base3\CoreFoundation\Api\IClassMap;
use Base3\CoreFoundation\Api\IContainer;
use Base3\CoreFoundation\Api\IModuleRegistry;

abstract class AbstractClassMap implements IClassMap, ICheck {

	protected IContainer $container;

	protected string $classMapFile;
	protected ?array $map = null;

	protected string $ctorCacheFile;
	protected ?array $ctorCache = null;

	public function __construct(IContainer $container) {
		$this->container = $container;
		$this->classMapFile = DIR_TMP . 'classmap.php';
		$this->ctorCacheFile = DIR_TMP . 'ctorcache.php';
	}

	abstract protected function getScanTargets(): array;

	/**
	 * Build scan targets from the existing module registry and manifest namespaces.
	 * The module name remains the classmap app identity; it is not a namespace segment.
	 */
	protected function getModuleScanTargets(?array $selected = null): array {
		$registry = $this->container->get(IModuleRegistry::class);
		$targets = [];
		foreach ($selected ?? $registry->getModuleNames() as $moduleName) {
			$root = rtrim($registry->requireModulePath($moduleName), '/\\');
			if (!is_dir($root . '/src')) continue;
			$manifestFile = $root . '/base3.json';
			$manifest = json_decode((string) file_get_contents($manifestFile), true);
			$namespace = $manifest['namespace'] ?? null;
			if (!is_string($namespace) || !str_starts_with($namespace, 'Base3\\')) {
				throw new \RuntimeException('Invalid module namespace in ' . $manifestFile);
			}
			$targets[] = [
				'basedir' => dirname($root),
				'app' => basename($root),
				'module' => $moduleName,
				'subdir' => 'src',
				'subns' => $namespace
			];
		}
		return $targets;
	}

	/**
	 * Cache identity covers the existing classmap's actual selected roots.
	 */
	protected function cacheIdentity(): string {
		$targets = $this->getScanTargets();
		foreach ($targets as &$target) {
			$manifest = $target['basedir'] . '/' . ($target['app'] ?? '') . '/base3.json';
			$target['manifestChecksum'] = is_file($manifest) ? hash_file('sha256', $manifest) : null;
		}
		unset($target);
		return hash('sha256', serialize([static::class, $targets, 2]));
	}

	protected function &getMap(): array {
		if ($this->map === null) {
			$cached = is_file($this->classMapFile) && filesize($this->classMapFile) > 0
				? require $this->classMapFile : null;
			if (!is_array($cached) || ($cached['identity'] ?? null) !== $this->cacheIdentity() || !is_array($cached['map'] ?? null)) {
				$this->generate(true);
			} else {
				$this->map = $cached['map'];
			}
		}
		return $this->map;
	}

	protected function &getCtorCache(): array {
		if (isset($this->ctorCache)) return $this->ctorCache;

		if (!file_exists($this->ctorCacheFile) || filesize($this->ctorCacheFile) === 0) {
			$this->ctorCache = [];
			return $this->ctorCache;
		}

		$cache = require $this->ctorCacheFile;
		$this->ctorCache = is_array($cache) && ($cache['identity'] ?? null) === $this->cacheIdentity() && is_array($cache['recipes'] ?? null)
			? $cache['recipes'] : [];
		return $this->ctorCache;
	}

	public function generate($regenerate = false): void {
		if (!$regenerate) {
			$this->getMap();
			return;
		}

		if (!is_writable(DIR_TMP)) throw new \RuntimeException('Classmap cache directory must be writable.');

		$this->map = [];

		if (method_exists($this, 'generateFromComposerClassMap')) {
			$this->generateFromComposerClassMap();
			$this->generateConstructorCache();
			$this->writeClassMap();
			return;
		}

		foreach ($this->getScanTargets() as $target) {
			$basedir = $target['basedir'];
			$subdir = $target['subdir'] ?? '';
			$subns = $target['subns'] ?? '';

			$apps = isset($target['app'])
				? [$target['app']]
				: $this->getEntries($basedir);

			foreach ($apps as $app) {
				$apppath = $basedir . DIRECTORY_SEPARATOR . $app;
				if (!empty($subdir)) $apppath .= DIRECTORY_SEPARATOR . $subdir;
				if (!is_dir($apppath)) continue;

				$classes = [];
				$this->scanClasses($classes, $basedir, $app, $subdir, $subns);
				$this->fillClassMap($target['module'] ?? $app, $classes);
			}
		}

		$this->generateConstructorCache();
		$this->writeClassMap();
	}

	protected function scanClasses(&$classes, $basedir, $app, $subdir = "", $subns = "", $path = ""): void {
		$fullpath = $basedir . DIRECTORY_SEPARATOR . $app;
		if (!empty($subdir)) $fullpath .= DIRECTORY_SEPARATOR . $subdir;
		if (!empty($path)) $fullpath .= DIRECTORY_SEPARATOR . $path;

		foreach ($this->getEntries($fullpath) as $entry) {
			$fullentry = $fullpath . DIRECTORY_SEPARATOR . $entry;

			if (is_dir($fullentry)) {
				$this->scanClasses($classes, $basedir, $app, $subdir, $subns, $path . DIRECTORY_SEPARATOR . $entry);
				continue;
			}

			if (substr($entry, -4) !== ".php" || substr_count($entry, ".") !== 1) continue;

			require_once($fullentry);

			$nsparts = !empty($subns)
				? explode("\\", $subns)
				: explode(DIRECTORY_SEPARATOR, $app);

			foreach (explode(DIRECTORY_SEPARATOR, $path) as $pp)
				if (!empty($pp)) $nsparts[] = $pp;

			$namespace = implode("\\", $nsparts);
			$classname = $namespace . "\\" . substr($entry, 0, -4);

			$record = $this->describeClassMapEntry($classname, $fullentry);
			if ($record !== null) $classes[] = $record;
		}
	}

	protected function describeClassMapEntry(string $class, string $file): ?array {
		if (!class_exists($class, false) && !interface_exists($class, false)) return null;

		$rc = new \ReflectionClass($class);
		if (!$rc->isInterface() && $rc->isAbstract()) return null;

		return [
			'file' => $file,
			'class' => $class,
			'interfaces' => $rc->getInterfaceNames(),
			'isInterface' => $rc->isInterface()
		];
	}

	public function getInterfaces(): array {
		$interfaces = [];
		foreach ($this->getMap() as $data) {
			foreach (array_keys($data['interface'] ?? []) as $interface)
				$interfaces[$interface] = true;
		}
		$names = array_keys($interfaces);
		sort($names, SORT_STRING);
		return $names;
	}

	public function getClassesByInterface(string $interface): array {
		return array_values(array_unique($this->findClassesByInterface($interface)));
	}

	public function getApps() {
		return array_keys($this->getMap());
	}

	public function getPlugins() {
		return [];
	}

	public function &getInstances(array $criteria = []) {
		$instances = [];

		$app = $criteria['app'] ?? null;
		$interface = $criteria['interface'] ?? null;
		$name = $criteria['name'] ?? null;
		$arguments = $criteria['arguments'] ?? [];
		if (!is_array($arguments)) $arguments = [];

		// app + interface + name
		if ($app && $interface && $name) {
			$class = $this->findClassByAppInterfaceName($app, $interface, $name);
			if (!$class) {
				$this->generate(true);
				$class = $this->findClassByAppInterfaceName($app, $interface, $name);
			}
			if ($class) $instances[] = $this->instantiateWith($class, $arguments);
			return $instances;
		}

		// app + interface
		if ($app && $interface) {
			$classes = $this->findClassesByAppInterface($app, $interface);
			if (empty($classes)) {
				$this->generate(true);
				$classes = $this->findClassesByAppInterface($app, $interface);
			}
			foreach ($classes as $c)
				$instances[] = $this->instantiateWith($c, $arguments);
			return $instances;
		}

		// app + name
		if ($app && $name) {
			$class = $this->findClassByAppName($app, $name);
			if (!$class) {
				$this->generate(true);
				$class = $this->findClassByAppName($app, $name);
			}
			if ($class) $instances[] = $this->instantiateWith($class, $arguments);
			return $instances;
		}

		// interface + name
		if ($interface && $name) {
			$class = $this->findClassByInterfaceName($interface, $name);
			if (!$class) {
				$this->generate(true);
				$class = $this->findClassByInterfaceName($interface, $name);
			}
			if ($class) $instances[] = $this->instantiateWith($class, $arguments);
			return $instances;
		}

		// interface
		if ($interface) {
			$classes = $this->findClassesByInterface($interface);
			if (empty($classes)) {
				$this->generate(true);
				$classes = $this->findClassesByInterface($interface);
			}
			foreach ($classes as $c)
				$instances[] = $this->instantiateWith($c, $arguments);
			return $instances;
		}

		// name
		if ($name) {
			$map = $this->getMap();
			foreach ($map as $app => $data) {
				if (!isset($data['name'][$name])) continue;
				$c = $data['name'][$name];
				if (class_exists($c)) $instances[] = $this->instantiateWith($c, $arguments);
			}
			return $instances;
		}

		// no criteria: all instances
		$map = $this->getMap();
		foreach ($map as $app => $data) {
			if (!isset($data['name'])) continue;
			foreach ($data['name'] as $c) {
				if (class_exists($c)) $instances[] = $this->instantiateWith($c, $arguments);
			}
		}

		return $instances;
	}

	public function &getInstancesByInterface($interface) {
		$instances = [];
		foreach ($this->getMap() as $app => $m) {
			$is = $this->getInstancesByAppInterface($app, $interface, true);
			$instances = array_merge($instances, $is);
		}
		return $instances;
	}

	protected function findClassesByInterface($interface): array {
		$classes = [];

		foreach ($this->getMap() as $app => $m) {
			$classes = array_merge($classes, $this->findClassesByAppInterface($app, $interface));
		}

		return $classes;
	}

	public function &getInstancesByAppInterface($app, $interface, $retry = false) {
		$instances = [];

		foreach ($this->findClassesByAppInterface($app, $interface) as $c)
			$instances[] = $this->instantiate($c);

		if (!empty($instances) || $retry) return $instances;
		$this->generate(true);
		return $this->getInstancesByAppInterface($app, $interface, true);
	}

	protected function findClassesByAppInterface($app, $interface): array {
		$map = $this->getMap();

		if (!isset($map[$app]['interface'][$interface])) return [];

		return array_values(array_filter(
			$map[$app]['interface'][$interface],
			fn($c) => class_exists($c)
		));
	}

	public function &getInstanceByAppName($app, $name, $retry = false) {
		$instance = null;
		$class = $this->findClassByAppName($app, $name);

		if ($class) {
			$instance = $this->instantiate($class);
			return $instance;
		}

		if ($retry) return $instance;
		$this->generate(true);
		return $this->getInstanceByAppName($app, $name, true);
	}

	protected function findClassByAppName($app, $name): ?string {
		$map = $this->getMap();

		if (!isset($map[$app]['name'][$name])) return null;

		$class = $map[$app]['name'][$name];
		return class_exists($class) ? $class : null;
	}

	public function getClassByInterfaceName(string $interface, string $name): ?string {
		$class = $this->findClassByInterfaceName($interface, $name);
		if ($class) return $class;

		$this->generate(true);
		return $this->findClassByInterfaceName($interface, $name);
	}

	protected function findClassByInterfaceName($interface, $name): ?string {
		$map = $this->getMap();

		foreach ($map as $appdata) {
			if (!isset($appdata["name"])) continue;
			foreach ($appdata["name"] as $n => $c) {
				if ($n != $name || !class_exists($c)) continue;
				if (!in_array($interface, class_implements($c))) continue;
				return $c;
			}
		}

		return null;
	}

	public function &getInstanceByInterfaceName($interface, $name, $retry = false) {
		$instance = null;
		$class = $this->findClassByInterfaceName($interface, $name);

		if ($class) {
			$instance = $this->instantiate($class);
			return $instance;
		}

		if ($retry) return $instance;
		$this->generate(true);
		return $this->getInstanceByInterfaceName($interface, $name, true);
	}

	public function &getInstanceByAppInterfaceName($app, $interface, $name, $retry = false) {
		if (!strlen($app)) return $this->getInstanceByInterfaceName($interface, $name);

		$instance = null;
		$class = $this->findClassByAppInterfaceName($app, $interface, $name);

		if ($class) {
			$instance = $this->instantiate($class);
			return $instance;
		}

		if ($retry) return $instance;
		$this->generate(true);
		return $this->getInstanceByAppInterfaceName($app, $interface, $name, true);
	}

	protected function findClassByAppInterfaceName($app, $interface, $name): ?string {
		$map = $this->getMap();

		if (!isset($map[$app]['name'][$name], $map[$app]['interface'][$interface])) return null;

		$class = $map[$app]['name'][$name];
		if (!in_array($class, $map[$app]['interface'][$interface])) return null;

		return class_exists($class) ? $class : null;
	}

	public function instantiate(string $class) {
		return $this->instantiateWith($class);
	}

	public function instantiateWith(string $class, array $arguments = []) {
		try {
			static $mem = [];

			if (isset($mem[$class])) {
				return $this->instantiateFromRecipe($class, $mem[$class], $arguments);
			}

			$cache = &$this->getCtorCache();
			if (isset($cache[$class])) {
				$mem[$class] = $cache[$class];
				return $this->instantiateFromRecipe($class, $mem[$class], $arguments);
			}

			// No recipe available in request-time mode (build is expected to generate ctorcache.php)
			// Fallback to Reflection for safety.
			$recipe = $this->buildConstructorRecipe($class);
			$mem[$class] = $recipe;
			return $this->instantiateFromRecipe($class, $recipe, $arguments);

		} catch (\Throwable $e) {
			echo $e->getMessage();
			exit;
		}
	}

	protected function instantiateFromRecipe(string $class, array $recipe, array $arguments = []) {
		if (!empty($recipe['__abstract'])) return null;

		if (empty($recipe['__ctor'])) {
			return new $class();
		}

		$params = [];

		foreach ($recipe['p'] as $p) {
			$k = $p['k'] ?? 'x';
			$paramName = $p['n'] ?? '';
			$hasDefault = (bool) ($p['d'] ?? false);
			$defaultValue = $p['dv'] ?? null;
			$nullable = (bool) ($p['null'] ?? false);

			if ($paramName !== '' && array_key_exists($paramName, $arguments)) {
				$params[] = $arguments[$paramName];
				continue;
			}

			if (isset($p['t']) && is_string($p['t']) && array_key_exists($p['t'], $arguments)) {
				$params[] = $arguments[$p['t']];
				continue;
			}

			if ($k === 'u') {
				$resolved = false;
				foreach (($p['t'] ?? []) as $dep) {
					if (array_key_exists($dep, $arguments)) {
						$params[] = $arguments[$dep];
						$resolved = true;
						break;
					}

					if ($this->container->has($dep)) {
						$value = $this->container->get($dep);
						if ($value instanceof \Closure) $value = $value();
						$params[] = $value;
						$resolved = true;
						break;
					}
				}

				if (!$resolved) {
					if ($hasDefault) $params[] = $defaultValue;
					elseif ($nullable) $params[] = null;
					else return null;
				}
				continue;
			}

			if ($k === 'c') {
				$dep = (string) ($p['t'] ?? '');

				if (array_key_exists($dep, $arguments)) {
					$params[] = $arguments[$dep];
					continue;
				}

				// An explicit default remains authoritative. A required nullable
				// service slot accepts a registered dependency or null, not a mock.
				if ($nullable && $hasDefault) {
					$params[] = $defaultValue;
					continue;
				}

				if ($this->container->has($dep)) {
					$value = $this->container->get($dep);
				} elseif ($this->container->has($paramName)) {
					$value = $this->container->get($paramName);
				} elseif ($nullable) {
					$value = null;
				} else {
					$mock = \Base3\CoreFoundation\Util\DynamicMockFactory::createMock($dep);
					if ($mock === null) return null;
					$value = $mock;
				}

				if ($value instanceof \Closure) $value = $value();
				$params[] = $value;
				continue;
			}

			if ($k === 'b') {
				if ($this->container->has($paramName)) {
					$params[] = $this->container->get($paramName);
				} elseif ($hasDefault) {
					$params[] = $defaultValue;
				} elseif ($nullable) {
					$params[] = null;
				} else {
					return null;
				}
				continue;
			}

			// untyped fallback
			if ($paramName !== '' && array_key_exists($paramName, $arguments)) {
				$params[] = $arguments[$paramName];
			} elseif ($hasDefault) {
				$params[] = $defaultValue;
			} elseif ($nullable) {
				$params[] = null;
			} else {
				return null;
			}
		}

		return new $class(...$params);
	}

	protected function buildConstructorRecipe(string $class): array {
		$refClass = new \ReflectionClass($class);
		if ($refClass->isAbstract()) return ['__ctor' => false, '__abstract' => true];

		$ctor = $refClass->getConstructor();
		if (!$ctor) return ['__ctor' => false];

		$recipe = ['__ctor' => true, 'p' => []];

		foreach ($ctor->getParameters() as $param) {
			$type = $param->getType();
			$name = $param->getName();

			$entry = [
				'n' => $name,
				'd' => $param->isDefaultValueAvailable(),
				'dv' => $param->isDefaultValueAvailable() ? $param->getDefaultValue() : null,
			];

			if ($type instanceof \ReflectionUnionType) {
				$types = [];
				$nullable = false;

				foreach ($type->getTypes() as $t) {
					if (!$t instanceof \ReflectionNamedType) continue;
					if ($t->getName() === 'null') {
						$nullable = true;
						continue;
					}
					$types[] = $t->getName();
				}

				$entry['k'] = 'u';
				$entry['t'] = $types;
				$entry['null'] = $nullable;
				$recipe['p'][] = $entry;
				continue;
			}

			if ($type instanceof \ReflectionNamedType) {
				$entry['null'] = $type->allowsNull();
				$entry['tb'] = $type->isBuiltin();
				$entry['t'] = $type->getName();
				$entry['k'] = $type->isBuiltin() ? 'b' : 'c';
				$recipe['p'][] = $entry;
				continue;
			}

			$entry['k'] = 'x';
			$recipe['p'][] = $entry;
		}

		return $recipe;
	}

	protected function generateConstructorCache(): void {
		if (!is_writable(DIR_TMP)) return;

		$recipes = [];

		$map = $this->getMap();
		foreach ($map as $app => $data) {
			if (!isset($data['name'])) continue;

			foreach ($data['name'] as $c) {
				if (!class_exists($c)) continue;
				$recipes[$c] = $this->buildConstructorRecipe($c);
			}
		}

		$str = "<?php return ";
		$str .= var_export(['identity' => $this->cacheIdentity(), 'recipes' => $recipes], true);
		$str .= ";\n";
		$this->writeCache($this->ctorCacheFile, $str);

		$this->ctorCache = $recipes;
	}

	public function checkDependencies() {
		$this->getMap(); // Trigger loading
		return [
			'classmap_writable' => is_writable($this->classMapFile ?? '') ? 'Ok' : ($this->classMapFile ?? 'undefined') . ' not writable'
		];
	}

	protected function getEntries($path): array {
		$path = rtrim($path, DIRECTORY_SEPARATOR);
		$entries = [];
		$handle = opendir($path);
		while ($entry = readdir($handle)) {
			if ($entry[0] === '.' || $entry[0] === '_') continue;
			$entries[] = $entry;
		}
		closedir($handle);
		return $entries;
	}

	protected function fillClassMap(string $app, array $classes): void {
		foreach ($classes as $c) {
			if ($c['isInterface'] ?? false) {
				$this->map[$app]['interface'][$c['class']] ??= [];
				continue;
			}

			foreach ($c['interfaces'] as $interface) {
				$this->map[$app]['interface'][$interface][] = $c['class'];
			}

			if (!in_array(IBase::class, $c['interfaces'])) continue;
			if (!is_callable([$c['class'], 'getName'])) continue;

			try {
				$name = $c['class']::getName();
				$this->map[$app]['name'][$name] = $c['class'];
			} catch (\Throwable $e) {
				continue;
			}
		}
	}

	protected function writeClassMap(): void {
		$str = "<?php return ";
		$str .= var_export(['identity' => $this->cacheIdentity(), 'map' => $this->map], true);
		$str .= ";\n";
		$this->writeCache($this->classMapFile, $str);
	}

	/**
	 * Publish a complete cache file, never a partially written PHP expression.
	 */
	private function writeCache(string $file, string $contents): void {
		$temp = tempnam(dirname($file), '.classmap-');
		if ($temp === false) throw new \RuntimeException('Could not create classmap cache.');
		try {
			if (file_put_contents($temp, $contents) !== strlen($contents)
				|| !chmod($temp, 0666 & ~umask())
				|| !rename($temp, $file)) {
				throw new \RuntimeException('Could not publish classmap cache.');
			}
		} finally {
			if (is_file($temp)) unlink($temp);
		}
	}
}

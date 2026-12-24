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

/**
 * Standalone SQL identifier validation for the neutral framework tree contract.
 */
$root = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR;
foreach (['ROOT' => '', 'PLUGIN' => 'plugin/', 'TEST' => 'test/', 'TMP' => 'tmp/'] as $name => $rel) {
	if (!defined('DIR_' . $name)) define('DIR_' . $name, $root . $rel);
}
require_once DIR_ROOT . 'bootstrap/Autoloader.php';
\Base3\Bootstrap\Autoloader::register();

use Base3\CoreFoundation\Tree\Dto\NestedSetDefinition;

$valid = new NestedSetDefinition('tree_nodes', 'tree_id', 'tree_scopes');
if ($valid->table !== 'tree_nodes' || $valid->scopeColumn !== 'tree_id') throw new RuntimeException('Tree definition is not stable.');
try {
	new NestedSetDefinition('tree_nodes;drop table test', 'tree_id', 'tree_scopes');
	throw new RuntimeException('Unsafe table identifier was accepted.');
} catch (InvalidArgumentException $expected) {}
echo 'CoreFoundation nested-set definition smoke passed.' . PHP_EOL;

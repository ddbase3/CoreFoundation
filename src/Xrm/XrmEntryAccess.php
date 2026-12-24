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

namespace Base3\CoreFoundation\Xrm;

class XrmEntryAccess {

	public string $mode;		// owner | read | write
	public string $usergroup;	// user | group
	public $id;		// user id/group id

	public static function unserialize($data) {

		// wenn $data schon ein XrmEntryAccess ist, dann direkt zurückgeben
		if (is_object($data) && is_a($data, \Base3\CoreFoundation\Xrm\XrmEntryAccess::class)) return $data;

		if (is_string($data)) $data = json_decode($data, true);
		if (is_object($data)) $data = (array) $data;

		$xrmentry = new self();
		if (isset($data["mode"])) $xrmentry->mode = $data["mode"];
		if (isset($data["usergroup"])) $xrmentry->usergroup = $data["usergroup"];
		if (isset($data["id"])) $xrmentry->id = $data["id"];

		return $xrmentry;
	}
}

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

namespace Base3\CoreFoundation\Usermanager;

class User {

	public $id;
	public $userid;
	public $name;
	public $email;
	public $lang;
	public $role;        // Compatibility: "visit" | "member" | "admin"
	public $roles = array();
	public $groups = array();
	public $permissions = array();
	/** Opaque native credential revision; only the authoritative identity lookup sets it. */
	public $credentialRevision = null;

	public static function fromArray(array $data): self {
		$user = new self();

		foreach (['id', 'userid', 'name', 'email', 'lang', 'role', 'roles', 'groups', 'permissions', 'credentialRevision'] as $key) {
			if (array_key_exists($key, $data)) {
				$user->$key = $data[$key];
			}
		}

		foreach (['roles' => Role::class, 'groups' => Group::class, 'permissions' => Permission::class] as $name => $model) {
			if (!is_array($user->$name)) continue;
			$user->$name = array_map(
				static fn($entry) => is_array($entry) ? $model::fromArray($entry) : $entry,
				$user->$name
			);
		}

		return $user;
	}
}

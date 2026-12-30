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

namespace Base3\CoreFoundation\Accesscontrol;

use RuntimeException;

/**
 * Shared bookkeeping for the existing protected interactive login forms.
 * The callback owns authentication; this class only retains an opaque continuation
 * in the current PHP session and exposes the presentation status without secrets.
 */
final class InteractiveLoginSession {

	public const CSRF_SESSION_KEY = 'base3_login_csrf';
	private const PENDING = 'base3_login_pending';
	private static ?array $completion = null;
	private static bool $rejected = false;

	public static function isLoginPost(): bool {
		return session_status() === PHP_SESSION_ACTIVE && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
			&& isset($_POST['login']);
	}

	public static function hasValidCsrf(): bool {
		$expected = $_SESSION[self::CSRF_SESSION_KEY] ?? null;
		$provided = $_POST['login_csrf'] ?? null;
		return session_status() === PHP_SESSION_ACTIVE && is_string($expected) && strlen($expected) === 64
			&& is_string($provided) && hash_equals($expected, $provided);
	}

	/** @return array{factorRequired:bool,passwordChangeRequired:bool,loginFailed:bool} Safe presentation metadata only. */
	public static function status(): array {
		$pending = self::pending();
		return [
			'factorRequired' => ($pending['step'] ?? null) === 'factor',
			'passwordChangeRequired' => ($pending['step'] ?? null) === 'initial_password',
			'loginFailed' => self::$rejected && self::isLoginPost()
		];
	}

	private static function pending(): ?array {
		$p = $_SESSION[self::PENDING] ?? null;
		if (!is_array($p) || !is_int($p['expiresAt'] ?? null) || $p['expiresAt'] <= time()) {
			unset($_SESSION[self::PENDING]);
			return null;
		}
		return $p;
	}

	/** Discard the browser-side continuation. The central record is also cancelled if an authenticated callback is supplied. */
	public static function discard(?callable $invoke = null): void {
		$p = self::pending();
		unset($_SESSION[self::PENDING], $_SESSION['base3_login_initial_password']);
		self::$completion = null;
		if ($invoke !== null && $p !== null) $invoke(['login_step'=>'cancel', 'challenge'=>$p['challenge']]);
	}

	/** Clear an old identity before the existing accesscontrol participants attempt a new protected login. */
	public static function clearIdentityForPost(): void {
		if (self::isLoginPost() && self::hasValidCsrf()) unset($_SESSION['authentication']);
	}

	/**
	 * Process only the existing CSRF-protected form. Both local and remote
	 * providers call this same bookkeeping routine. Never retain a password,
	 * recovery code or TOTP in the browser session.
	 * @param callable(array):mixed $invoke Trusted authentication callback.
	 * @param bool $initialPasswordEnabled Whether this installation supports the existing initial-password replacement.
	 * @return string|null Verified login key or null while pending/denied.
	 * @throws \Throwable Infrastructure or malformed provider response.
	 */
	public static function submit(callable $invoke, bool $initialPasswordEnabled): ?string {
		self::$completion = null;
		self::$rejected = false;
		if (!self::isLoginPost()) return null;
		if (!self::hasValidCsrf()) { self::$rejected = true; return null; }
		$p = self::pending();
		$step = $_POST['login_step'] ?? null;
		if ($step === 'cancel') {
			self::discard($invoke);
			return null;
		}
		if ($step === 'factor' || $step === 'initial_password') {
			if ($p === null || $p['step'] !== $step || ($step === 'initial_password' && !$initialPasswordEnabled)) {
				self::$rejected = true;
				return null;
			}
			$field = $step === 'factor' ? 'factor' : 'initial_new_password';
			$value = $_POST[$field] ?? null;
			if (!is_string($value) || $value === '' || strlen($value) > ($step === 'factor' ? 128 : 1024)) {
				self::$rejected = true;
				return null;
			}
			$input = ['login_step'=>$step,'challenge'=>$p['challenge'],$field=>$value];
			$username = $p['login'];
			$remember = $p['remember'];
			// A continuation is claimed once centrally. A retry supplies a new opaque handle.
			unset($_SESSION[self::PENDING]);
		} elseif ($step === 'password' || $step === null) {
			self::discard($invoke);
			$username = $_POST['username'] ?? null;
			$password = $_POST['password'] ?? null;
			if (!is_string($username) || !is_string($password) || $username === '' || $password === ''
				|| strlen($username) > 255 || strlen($password) > 4096) {
				self::$rejected = true;
				return null;
			}
			$input = ['username'=>$username,'password'=>$password];
			if ($step !== null) $input['login_step'] = 'password';
			// Existing posted forms / explicit complete credentials remain supported.
			if ($step === null && isset($_POST['factor'])) {
				if (!is_string($_POST['factor']) || strlen($_POST['factor']) > 128) { self::$rejected = true; return null; }
				$input['factor'] = $_POST['factor'];
			}
			if ($initialPasswordEnabled) {
				$input['initial_password_challenge'] = true;
				if ($step === null && isset($_POST['initial_new_password'])) {
					if (!is_string($_POST['initial_new_password']) || strlen($_POST['initial_new_password']) > 1024) { self::$rejected = true; return null; }
					$input['initial_new_password'] = $_POST['initial_new_password'];
				}
			}
			$remember = ($_POST['remember_login'] ?? null) === '1';
		} else {
			self::$rejected = true;
			return null;
		}

		$result = $invoke($input);
		if ($result === null) { self::$rejected = true; return null; }
		if ($step === null && $initialPasswordEnabled && $result === ['passwordChangeRequired'=>true]) {
			$_SESSION['base3_login_initial_password'] = $username;
			return null;
		}
		if (is_array($result)) {
			$next = ($result['factorRequired'] ?? false) === true ? 'factor'
				: (($result['passwordChangeRequired'] ?? false) === true && $initialPasswordEnabled ? 'initial_password' : null);
			$flag = $next === 'factor' ? 'factorRequired' : 'passwordChangeRequired';
			if ($step === null || $next === null || ($step === 'initial_password' && $next !== 'initial_password') || array_diff(array_keys($result), [$flag,'challenge','expiresAt','rejected'])
				|| !is_string($result['challenge'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $result['challenge'])
				|| !is_int($result['expiresAt'] ?? null) || $result['expiresAt'] <= time()
				|| (isset($result['rejected']) && !is_bool($result['rejected']))) {
				throw new RuntimeException('Invalid interactive login continuation.');
			}
			$_SESSION[self::PENDING] = ['step'=>$next,'challenge'=>$result['challenge'],'expiresAt'=>$result['expiresAt'],
				'login'=>$username,'remember'=>$remember];
			self::$rejected = $result['rejected'] ?? false;
			return null;
		}
		if (!is_string($result) || $result === '' || $result !== $username) {
			throw new RuntimeException('Invalid interactive login identity.');
		}
		if (!session_regenerate_id(true)) throw new RuntimeException('Could not renew the local login session.');
		unset($_SESSION[self::PENDING], $_SESSION[self::CSRF_SESSION_KEY], $_SESSION['base3_login_initial_password']);
		self::$completion = ['login'=>$result,'remember'=>$remember,'session'=>session_id()];
		return $result;
	}

	/** @return bool|null One request's verified remember preference, consumed by the existing SessionAuth. */
	public static function takeRememberPreference(mixed $login): ?bool {
		$value = self::$completion;
		self::$completion = null;
		return $value !== null && $value['login'] === $login && $value['session'] === session_id()
			? $value['remember'] : null;
	}
}

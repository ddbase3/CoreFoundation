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

namespace Base3\CoreFoundation\Session;

use Base3\CoreFoundation\Session\Api\ISession;

/**
 * AbstractSession
 *
 * Provides a base implementation for ISession with common logic
 * for identifier handling, storage access and destruction.
 * Subclasses must implement start().
 */
abstract class AbstractSession implements ISession {

	protected bool $isStarted = false;
	private string $releasedId = '';
	private mixed $releasedBinding = null;
	private bool $resumeRejected = false;
	private int $sessionScopeDepth = 0;

	/**
	 * Starts the session if not already active.
	 *
	 * Must be implemented by subclasses.
	 *
	 * @return bool True if session was started successfully
	 */
	abstract public function start(): bool;

	public function started(): bool {
		return $this->isStarted && session_status() === PHP_SESSION_ACTIVE;
	}

	public function getId(): string {
		return $this->started() ? session_id() : ($this->resumeRejected ? '' : $this->releasedId);
	}

	/**
	 * Host-specific identity binding, compared only while resuming an existing
	 * session. The base has no knowledge of the host authentication schema.
	 * This value is not authorization and is never persisted by the base.
	 */
	protected function resumeIdentityBinding(): mixed {
		return null;
	}

	/** Native PHP session lifecycle shared by the existing PHP session adapters. */
	protected function startNativeSession(?callable $configure = null): bool {
		if ($this->resumeRejected) return false;
		if ($this->started()) return true;
		if ($this->releasedId !== '') {
			if (session_status() === PHP_SESSION_NONE) {
				if (session_id() !== $this->releasedId || !session_start()) {
					$this->resumeRejected = true;
					$this->isStarted = false;
					return false;
				}
			}
			if (session_status() !== PHP_SESSION_ACTIVE || session_id() !== $this->releasedId
				|| $this->resumeIdentityBinding() !== $this->releasedBinding) {
				if (session_status() === PHP_SESSION_ACTIVE) session_abort();
				$_SESSION = [];
				$this->resumeRejected = true;
				$this->isStarted = false;
				return false;
			}
			$this->isStarted = true;
			return true;
		}
		if (session_status() === PHP_SESSION_ACTIVE) {
			$this->isStarted = true;
			return true;
		}
		if (PHP_SAPI === 'cli') return false;
		if ($configure !== null) $configure();
		$this->isStarted = session_start();
		return $this->isStarted;
	}

	/** @inheritDoc */
	public function release(): bool {
		if ($this->sessionScopeDepth > 0) throw new \RuntimeException('Cannot release a session inside an active scope.');
		if ($this->resumeRejected) return false;
		if (session_status() !== PHP_SESSION_ACTIVE) {
			$this->isStarted = false;
			return true;
		}
		$id = session_id();
		$binding = $this->resumeIdentityBinding();
		if (!session_write_close()) return false;
		$this->releasedId = $id;
		$this->releasedBinding = $binding;
		$this->isStarted = false;
		// PHP does not allow changes to these options after response headers.
		// The cookie was established by the original start; never issue a new
		// cookie or cache header when opening a short scope later in the response.
		foreach (['session.use_cookies' => '0', 'session.cache_limiter' => '', 'session.use_trans_sid' => '0', 'session.use_strict_mode' => '1'] as $name => $value) {
			$current = ini_get($name);
			if ($name === 'session.cache_limiter' ? $current === $value : (bool)$current === (bool)$value) continue;
			if (headers_sent() || ini_set($name, $value) === false) {
				$this->resumeRejected = true;
				return false;
			}
		}
		return true;
	}

	/** @inheritDoc */
	public function withSession(callable $work): mixed {
		$alreadyStarted = $this->started() || session_status() === PHP_SESSION_ACTIVE;
		if (!$this->start() || !$this->started()) throw new \RuntimeException('Existing session could not be opened.');
		$this->sessionScopeDepth++;
		try {
			return $work();
		} finally {
			$this->sessionScopeDepth--;
			if (!$alreadyStarted && !$this->release()) throw new \RuntimeException('Session could not be saved and released.');
		}
	}

	public function destroy(): bool {
		if (!$this->started()) {
			return false;
		}
		if ($this->sessionScopeDepth > 0) throw new \RuntimeException('Cannot destroy a session inside an active scope.');
		$_SESSION = [];
		if (!session_destroy()) return false;
		$this->isStarted = false;
		$this->releasedId = '';
		$this->releasedBinding = null;
		$this->resumeRejected = true;
		return true;
	}

	public function get(string $key, mixed $default = null): mixed {
		return $this->started() && array_key_exists($key, $_SESSION)
			? $_SESSION[$key]
			: $default;
	}

	public function set(string $key, mixed $value): void {
		if ($this->started()) {
			$_SESSION[$key] = $value;
		}
	}

	public function has(string $key): bool {
		return $this->started() && array_key_exists($key, $_SESSION);
	}

	public function remove(string $key): void {
		if ($this->started() && array_key_exists($key, $_SESSION)) {
			unset($_SESSION[$key]);
		}
	}
}

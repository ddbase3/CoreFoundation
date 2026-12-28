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

namespace Base3\CoreFoundation\Microservice;

/**
 * Wire format of the existing internal Microservice authentication.
 * Provides the same canonical bytes to HTTP clients and the receiving authenticator.
 * Does not authenticate an account, store credentials or grant permissions.
 */
final class InternalHmacSignature {

	public const CLOCK_WINDOW = 300;

	/** @param array<string,mixed> $server Request server fields. */
	public static function isRequested(array $server): bool {
		return array_key_exists('HTTP_HASH', $server)
			|| array_key_exists('HTTP_AUTH', $server)
			|| ($server['HTTP_USER'] ?? null) === 'internal';
	}

	/** @param array<string,mixed> $server Request server fields. */
	public static function hasOtherAuthentication(array $server): bool {
		foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION', 'HTTP_X_BASE3_TIMESTAMP', 'HTTP_X_BASE3_NONCE', 'HTTP_X_BASE3_SIGNATURE'] as $key) {
			if (array_key_exists($key, $server) && $server[$key] !== '') return true;
		}
		return false;
	}

	/**
	 * Produce the request headers for the existing internal transport.
	 * @param string $url Exact absolute HTTP(S) destination without credentials or fragment.
	 * @param string $method Actual HTTP request method.
	 * @param string $body Exact transmitted bytes.
	 * @param string $contentType Actual Content-Type without parameters.
	 * @param string|null $login Exact authenticated host login, or null for actorless calls.
	 * @param string $secret Configured installation masterpass, never sent.
	 * @param int|null $time Optional fixed timestamp for deterministic tests.
	 * @param string|null $nonce Optional 32-character hexadecimal nonce for deterministic tests.
	 * @return array<string,string> Wire headers; never includes the secret.
	 * @throws \InvalidArgumentException On malformed or empty signing inputs.
	 */
	public static function createHeaders(string $url, string $method, string $body, string $contentType, ?string $login, #[\SensitiveParameter] string $secret, ?int $time = null, ?string $nonce = null): array {
		$parts = parse_url($url);
		if (!is_array($parts) || !in_array(strtolower($parts['scheme'] ?? ''), ['http','https'], true)
			|| empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
			throw new \InvalidArgumentException('Invalid internal Microservice destination.');
		}
		$authority = strtolower($parts['host']);
		if (isset($parts['port']) && $parts['port'] !== (strtolower($parts['scheme']) === 'https' ? 443 : 80)) {
			$authority .= ':' . $parts['port'];
		}
		$target = ($parts['path'] ?? '/') ?: '/';
		if (isset($parts['query'])) $target .= '?' . $parts['query'];
		$time ??= time();
		$nonce ??= bin2hex(random_bytes(16));
		$actor = $login === null ? '' : rawurlencode($login);
		if ($login !== null && !self::validLogin($login)) throw new \InvalidArgumentException('Invalid internal actor.');
		$signature = self::sign($secret, $method, $authority, $target, $body, $contentType, (string)$time, $nonce, $actor);
		$headers = ['User'=>'internal', 'Time'=>(string)$time, 'Token'=>$nonce, 'Hash'=>$signature];
		if ($login !== null) $headers['Auth'] = $actor;
		return $headers;
	}

	/**
	 * Verify the signed fields and clock window. Does not consume the nonce.
	 * @param array<string,mixed> $server Actual HTTP server fields, not model input.
	 * @param string $body Exact received bytes.
	 * @param string $secret Installation masterpass.
	 * @param int $now Receiver time in Unix seconds.
	 * @return bool True only after matching the complete request signature.
	 */
	public static function verify(array $server, string $body, #[\SensitiveParameter] string $secret, int $now): bool {
		if ($secret === '' || self::hasOtherAuthentication($server)) return false;
		foreach (['HTTP_USER','HTTP_TIME','HTTP_TOKEN','HTTP_HASH','REQUEST_METHOD','HTTP_HOST','REQUEST_URI','CONTENT_TYPE'] as $key) {
			if (!isset($server[$key]) || !is_string($server[$key])) return false;
		}
		$time = $server['HTTP_TIME'];
		$nonce = $server['HTTP_TOKEN'];
		$hash = $server['HTTP_HASH'];
		$actor = $server['HTTP_AUTH'] ?? '';
		if ($server['HTTP_USER'] !== 'internal' || !preg_match('/^[1-9][0-9]{0,10}$/D', $time)
			|| abs($now - (int)$time) > self::CLOCK_WINDOW || !preg_match('/^[a-f0-9]{32}$/D', $nonce)
			|| !preg_match('/^[a-f0-9]{64}$/D', $hash) || !is_string($actor)) return false;
		if (array_key_exists('HTTP_AUTH', $server)) {
			$login = rawurldecode($actor);
			if (!self::validLogin($login) || rawurlencode($login) !== $actor) return false;
		}
		try {
			$expected = self::sign($secret, $server['REQUEST_METHOD'], strtolower($server['HTTP_HOST']), $server['REQUEST_URI'], $body, $server['CONTENT_TYPE'], $time, $nonce, $actor);
		} catch (\InvalidArgumentException $e) { return false; }
		return hash_equals($expected, $hash);
	}

	private static function validLogin(string $login): bool {
		return $login !== '' && $login !== 'internal' && strlen($login) <= 1024 && !preg_match('/[\x00-\x1f\x7f]/', $login);
	}

	private static function sign(#[\SensitiveParameter] string $secret, string $method, string $authority, string $target, string $body, string $contentType, string $time, string $nonce, string $actor): string {
		if ($secret === '' || !preg_match('/^[A-Z]+$/D', $method)
			|| $authority === '' || !str_starts_with($target, '/') || preg_match('/[\x00-\x20\x7f]/', $authority.$target)
			|| !in_array($contentType,['application/json','application/x-www-form-urlencoded'],true)
			|| !preg_match('/^[1-9][0-9]{0,10}$/D', $time) || !preg_match('/^[a-f0-9]{32}$/D', $nonce)) {
			throw new \InvalidArgumentException('Invalid internal signing fields.');
		}
		return hash_hmac('sha256', implode("\n", ['BASE3-INTERNAL-HMAC-SHA256', 'internal', $method, $authority, $target, $contentType, $time, $nonce, $actor, hash('sha256',$body)]), $secret);
	}
}

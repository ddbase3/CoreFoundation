<?php declare(strict_types=1);

namespace Base3\CoreFoundation\Usermanager\Api;

/** Deliver short-lived account codes without persisting plaintext codes in application message history. */
interface IAccountNotificationSender {

	/** @return bool Whether the explicitly configured delivery channel is available. */
	public function isAvailable(): bool;

	/**
	 * @param string $purpose verification or reset
	 * @param string $email Existing account email
	 * @param string $language Account language
	 * @param string $code Short-lived opaque code, never log it
	 * @return bool Confirmed acceptance by the configured transport
	 */
	public function send(string $purpose, string $email, string $language, #[\SensitiveParameter] string $code): bool;
}

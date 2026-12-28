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
	 * @param string $login Exact account login for the code's account selector; never put it in a query URL.
	 * @return bool Confirmed acceptance by the configured transport; false for invalid input or unavailable delivery.
	 * @throws \Throwable On transport or infrastructure failure.
	 * The link must bind the code to its account using the existing authoritative
	 * application URL, without exposing either value in its HTTP query.
	 */
	public function send(string $purpose, string $email, string $language, #[\SensitiveParameter] string $code, string $login): bool;
}

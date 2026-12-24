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

namespace Base3\CoreFoundation\Privacy\Api;

use Base3\CoreFoundation\Authorization\Dto\SubjectReference;
use Base3\CoreFoundation\Privacy\Dto\PrivacyOperation;
use Base3\CoreFoundation\Privacy\Dto\PrivacyRequestRecord;
use Base3\CoreFoundation\Privacy\Dto\PrivacySubject;
use DateTimeImmutable;

/**
 * Single data-subject request workflow. Implementation owns durable requests,
 * review, evidence, exports and deadlines, not the domain data or native identity.
 * Every actor-facing operation must check the existing authorization authority.
 */
interface IPrivacyService {
	/**
	 * Record a request; receipt is not identity verification or approval.
	 * @param SubjectReference $actor Trusted originating actor
	 * @param PrivacySubject $subject Claimed exact subject selector
	 * @param PrivacyOperation $operation Requested operation
	 * @param array<string,mixed> $parameters Minimized structured request scope
	 * @return PrivacyRequestRecord Persisted request with assigned identity
	 * @throws \Throwable On denied submission or persistence failure
	 */
	public function submit(SubjectReference $actor, PrivacySubject $subject, PrivacyOperation $operation, array $parameters = []): PrivacyRequestRecord;

	/**
	 * Read a request after current actor-scoped disclosure authorization.
	 * @param SubjectReference $actor Trusted current actor
	 * @param string $requestId Opaque request ID
	 * @return PrivacyRequestRecord Authorized minimized view
	 * @throws \Throwable On denied or unavailable request
	 */
	public function get(SubjectReference $actor, string $requestId): PrivacyRequestRecord;

	/**
	 * Record a controller decision only after verified identity/representation and
	 * explicit authority approval. Never accept caller assertions as verification.
	 * @param SubjectReference $actor Trusted authorized reviewer
	 * @param string $requestId Opaque request ID
	 * @param bool $approved Approval or reasoned refusal
	 * @param string $reason Verified decision explanation
	 * @param DateTimeImmutable|null $dueAt Approved deadline, including any justified extension
	 * @return PrivacyRequestRecord Updated record
	 * @throws \Throwable On unauthorized, invalid or failed transition
	 */
	public function decide(SubjectReference $actor, string $requestId, bool $approved, string $reason, ?DateTimeImmutable $dueAt = null): PrivacyRequestRecord;

	/**
	 * Process or resume an explicitly approved request. Workers may only act
	 * under the stored scoped authorization, never under implicit admin rights.
	 * Missing, inactive, retained or failed owners prevent false completion.
	 * @param SubjectReference $actor Trusted requesting operator or scoped worker identity
	 * @param string $requestId Opaque authorized request ID
	 * @return PrivacyRequestRecord Current durable owner results and workflow state
	 * @throws \Throwable On denied, unverified or unavailable work
	 */
	public function process(SubjectReference $actor, string $requestId): PrivacyRequestRecord;

	/**
	 * Open a completed, currently authorized and unexpired export. No public links.
	 * @param SubjectReference $actor Trusted current actor
	 * @param string $requestId Opaque export request ID
	 * @return resource Readable protected export stream; caller closes it
	 * @throws \Throwable On denial, withdrawal, expiry, incomplete export or storage failure
	 */
	public function openExport(SubjectReference $actor, string $requestId);
}

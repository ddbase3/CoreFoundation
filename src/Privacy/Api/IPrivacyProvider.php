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

use Base3\CoreFoundation\Api\IBase;
use Base3\CoreFoundation\Privacy\Dto\PrivacyOperation;
use Base3\CoreFoundation\Privacy\Dto\PrivacyProcessingInformation;
use Base3\CoreFoundation\Privacy\Dto\PrivacyProviderRequest;
use Base3\CoreFoundation\Privacy\Dto\PrivacyProviderResult;
use Base3\CoreFoundation\Privacy\Dto\PrivacySubject;

/**
 * Classmap-discoverable participant owned by the module which actually processes
 * the data. Use existing repositories/services. No dependency on PrivacyDesk.
 */
interface IPrivacyProvider extends IBase {
	/**
	 * Describe actual relevant processing without mutating state.
	 * @param PrivacySubject $subject Exact authority-instance-scoped subject
	 * @return list<PrivacyProcessingInformation> Relevant activities, not legal certification
	 * @throws \Throwable If processing information cannot be reliably determined
	 */
	public function describe(PrivacySubject $subject): array;

	/**
	 * Report implemented, applicable owner capabilities without performing them.
	 * An empty list means no declared capability, not no personal data.
	 * ACCOUNT_ANONYMIZATION is exclusive to the authoritative native backend
	 * selected in this composition. Other data owners must not claim it merely
	 * because they hold data related to that account. COMPLETE certifies the
	 * expressly scoped native account transformation, not erasure elsewhere.
	 * @param PrivacySubject $subject Exact subject selector
	 * @return list<PrivacyOperation> Operations implemented for this owner and composition
	 * @throws \Throwable If applicability cannot be determined
	 */
	public function getCapabilities(PrivacySubject $subject): array;

	/**
	 * Execute bounded work for a verified, expressly authorized workflow.
	 * The caller must enforce existing IAuthorizationService decisions and
	 * subject verification; the provider must reject wrong authority/instance,
	 * unsupported scope, and data outside the verified subject. Destructive
	 * owner operations must be idempotent and enforce required quiescence.
	 * @param PrivacyProviderRequest $request Scoped owner operation and cursor
	 * @return PrivacyProviderResult Explicit outcome; never fabricate success
	 * @throws \Throwable On invalid authority, invalid request or operational failure
	 */
	public function execute(PrivacyProviderRequest $request): PrivacyProviderResult;

	/**
	 * Open an artifact previously reported by this same owner/request. Recheck
	 * scope and current authorization, including withdrawal/revocation. Never
	 * treat an artifact ID as a path or disclose unrelated data.
	 * @param PrivacyProviderRequest $request Authorized export operation
	 * @param string $artifactId Previously issued opaque artifact ID
	 * @return resource Readable stream positioned at the beginning; caller closes
	 * @throws \Throwable If absent, expired, unauthorized or unreadable
	 */
	public function openArtifact(PrivacyProviderRequest $request, string $artifactId);
}

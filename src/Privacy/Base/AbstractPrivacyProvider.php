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

namespace Base3\CoreFoundation\Privacy\Base;

use Base3\CoreFoundation\Privacy\Api\IPrivacyProvider;
use Base3\CoreFoundation\Privacy\Dto\PrivacySubject;
use Base3\CoreFoundation\Privacy\Dto\PrivacyOutcome;
use Base3\CoreFoundation\Privacy\Dto\PrivacyProviderRequest;
use Base3\CoreFoundation\Privacy\Dto\PrivacyProviderResult;
use LogicException;

/**
 * Unimplemented operations are explicitly unsupported, never certified empty.
 */
abstract class AbstractPrivacyProvider implements IPrivacyProvider {
	public function describe(PrivacySubject $subject): array {
		throw new LogicException('Processing information has not been implemented.');
	}

	public function getCapabilities(PrivacySubject $subject): array {
		return [];
	}

	public function execute(PrivacyProviderRequest $request): PrivacyProviderResult {
		return new PrivacyProviderResult(PrivacyOutcome::UNSUPPORTED, 'unsupported');
	}

	public function openArtifact(PrivacyProviderRequest $request, string $artifactId) {
		throw new LogicException('Export artifacts are not supported.');
	}
}

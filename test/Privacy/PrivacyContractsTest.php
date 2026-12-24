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

namespace Base3\CoreFoundation\Test\Privacy;

use Base3\CoreFoundation\Authorization\Dto\SubjectReference;
use Base3\CoreFoundation\Privacy\Dto\PrivacySubject;
use Base3\CoreFoundation\Privacy\Dto\PrivacyOutcome;
use Base3\CoreFoundation\Privacy\Dto\PrivacyProviderResult;
use Base3\CoreFoundation\Privacy\Dto\PrivacyExportArtifact;
use PHPUnit\Framework\TestCase;
use InvalidArgumentException;

final class PrivacyContractsTest extends TestCase {
	public function testNativeIdentifierIsPreservedExactly(): void {
		$reference = new SubjectReference('fixture', 'user', '00042');
		$subject = new PrivacySubject('fixture', 'instance1', $reference);
		self::assertSame('00042', $subject->account->id);
		self::assertSame('instance1', $subject->instance);
	}

	public function testWrongAuthorityIsRejected(): void {
		$this->expectException(InvalidArgumentException::class);
		new PrivacySubject('different', 'instance1', new SubjectReference('fixture', 'user', '42'));
	}

	public function testUnsupportedIsNotEmptySuccess(): void {
		$result = new PrivacyProviderResult(PrivacyOutcome::UNSUPPORTED, 'not_implemented');
		self::assertSame(PrivacyOutcome::UNSUPPORTED, $result->outcome);
		$this->expectException(InvalidArgumentException::class);
		new PrivacyProviderResult(PrivacyOutcome::UNSUPPORTED);
	}

	public function testCompleteResultCannotExposeAnUnfinishedCursor(): void {
		$this->expectException(InvalidArgumentException::class);
		new PrivacyProviderResult(PrivacyOutcome::COMPLETE, '', [], [], 'next');
	}

	public function testExportArtifactRejectsPathTraversal(): void {
		$this->expectException(InvalidArgumentException::class);
		new PrivacyExportArtifact('opaque', '../secret', 'application/octet-stream');
	}
}

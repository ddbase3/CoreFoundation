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

namespace Base3\CoreFoundation\Privacy\Dto;

/**
 * Per-owner operation evidence. COMPLETE certifies performed work; NO_DATA and NOT_APPLICABLE require verified evidence.
 */
enum PrivacyOutcome: string {
	case COMPLETE = 'complete';
	case NO_DATA = 'no_data';
	case NOT_APPLICABLE = 'not_applicable';
	case UNSUPPORTED = 'unsupported';
	case UNAVAILABLE = 'unavailable';
	case RETAINED = 'retained';
	case PENDING = 'pending';
	case PARTIAL = 'partial';
	case FAILED = 'failed';
}

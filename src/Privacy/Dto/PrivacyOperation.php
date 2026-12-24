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
 * Technical operation identifiers, not a decision about legal applicability.
 */
enum PrivacyOperation: string {
	case INFORMATION = 'information';
	case ACCESS = 'access';
	case PORTABILITY = 'portability';
	case RECTIFICATION = 'rectification';
	case ERASURE = 'erasure';
	case ACCOUNT_ERASURE = 'account_erasure';
	/**
	 * Explicit native account row operation; never whole-installation erasure.
	 */
	case ACCOUNT_ANONYMIZATION = 'account_anonymization';
	case RESTRICTION = 'restriction';
	case RELEASE_RESTRICTION = 'release_restriction';
	case OBJECTION = 'objection';
	case CONSENT_RECORD = 'consent_record';
	case CONSENT_WITHDRAWAL = 'consent_withdrawal';
	case AUTOMATED_DECISION_REVIEW = 'automated_decision_review';
	case RECIPIENT_NOTIFICATION = 'recipient_notification';
}

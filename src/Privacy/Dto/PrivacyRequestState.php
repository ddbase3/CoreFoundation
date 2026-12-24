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
 * Workflow state is separate from individual owner outcomes.
 */
enum PrivacyRequestState: string {
	case SUBMITTED = 'submitted';
	case VERIFICATION_REQUIRED = 'verification_required';
	case REVIEW_REQUIRED = 'review_required';
	case READY = 'ready';
	case PROCESSING = 'processing';
	case PARTIAL = 'partial';
	case COMPLETED = 'completed';
	case REFUSED = 'refused';
	case FAILED = 'failed';
}

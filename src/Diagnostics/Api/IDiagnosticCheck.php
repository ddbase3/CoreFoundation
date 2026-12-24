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

namespace Base3\CoreFoundation\Diagnostics\Api;

use Base3\CoreFoundation\Api\IBase;
use Base3\CoreFoundation\Diagnostics\Dto\DiagnosticCheckResult;

/**
 * A read-only, classmap-discoverable diagnostic owned by its providing module.
 *
 * Implementations must not mutate resources, trigger remediation, expose secrets,
 * or include personal data in their result. Human-facing text is resolved from
 * the module's lang/DiagnosticChecks/<language>.ini, using getName() as section.
 *
 * Diagnostic results must be complete and independent of their presentation.
 * Implementations must return all reportable findings, including failures and
 * warnings, together with complete messages and relevant diagnostic details.
 * Findings must not be omitted, sampled, shortened or truncated for presentation
 * purposes, regardless of their number or the length of the resulting report.
 *
 * Shortening diagnostic information for display is exclusively the responsibility
 * of the user interface. Any shortened representation must leave the underlying
 * result unchanged. Consumers that copy, export or otherwise provide a complete
 * diagnostic report must use the original, unabridged result rather than its
 * shortened presentation.
 *
 * Completeness applies within the permitted diagnostic disclosure boundaries.
 * It does not override restrictions concerning secrets, personal data or other
 * sensitive information.
 */
interface IDiagnosticCheck extends IBase {

	/**
	 * Returns the unique name of an existing IDiagnosticScope implementation.
	 *
	 * The scope is code-owned and must not depend on mutable user input. A check
	 * belongs to exactly one scope. Callers must reject unknown scopes.
	 *
	 * @return string IDiagnosticScope::getName() of this check's scope
	 */
	public function getScope(): string;

	/**
	 * Runs this check without changing the inspected system.
	 *
	 * Each invocation independently evaluates current conditions and returns a
	 * single structured result. A failed condition is a FAILED result, whereas
	 * a condition that cannot be reliably evaluated is ERROR. An irrelevant
	 * resource may return NOT_APPLICABLE; it must never report PASSED without
	 * actually evaluating the condition. Results contain translation keys and
	 * safe scalar measurements, not HTML or sensitive source records.
	 *
	 * The returned result must contain the complete diagnostic information
	 * obtained during the evaluation. All reportable individual findings,
	 * including failures and warnings, must be included regardless of the
	 * overall result status. Reported counts must accurately reflect the
	 * corresponding findings.
	 *
	 * Messages, message parameters, findings and diagnostic details must not
	 * be shortened or limited for presentation purposes. Implementations must
	 * not replace individual findings with omission markers, remaining-item
	 * counts, representative examples or abbreviated messages.
	 *
	 * The result is the authoritative source for subsequent presentation,
	 * copying and export. Any presentation-specific shortening must occur
	 * exclusively in the user interface without modifying the original result.
	 * Complete reports, including individual and aggregate JSON exports,
	 * must preserve the full messages, findings and diagnostic details.
	 *
	 * These completeness requirements apply to every invocation and every
	 * result status, subject to the confidentiality and data protection
	 * restrictions defined by this interface.
	 *
	 * @return DiagnosticCheckResult Current result; no persistent report is created
	 * @throws \Throwable For unexpected evaluation errors; the runner converts
	 *                    these to a generic ERROR without exposing details
	 */
	public function run(): DiagnosticCheckResult;

}

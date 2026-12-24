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

namespace Base3\CoreFoundation\Worker\Api;

use Base3\CoreFoundation\Api\IBase;

/**
 * Interface IWorker
 *
 * Represents a worker capable of executing one or more jobs.
 */
interface IWorker extends IBase {

	/**
	 * Indicates whether the worker is currently active.
	 *
	 * @return bool True if active, false otherwise
	 */
	public function isActive();

	/**
	 * Returns the worker's priority (0–100).
	 *
	 * Used to determine execution order or resource allocation.
	 *
	 * @return int Priority value
	 */
	public function getPriority();

	/**
	 * Returns the list of jobs this worker is responsible for.
	 *
	 * @return array<int, IJob> List of job instances
	 */
	public function getJobs();

	/**
	 * Executes a specific job.
	 *
	 * @param IJob $job The job to be executed
	 * @return mixed Result of the job execution
	 */
	public function doJob($job);

}

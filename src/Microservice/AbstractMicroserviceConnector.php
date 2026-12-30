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

namespace Base3\CoreFoundation\Microservice;

use Base3\CoreFoundation\Api\IContainer;
use Base3\CoreFoundation\Microservice\Api\IMicroserviceConnector;
use Base3\CoreFoundation\Microservice\Api\IMicroserviceFlags;

abstract class AbstractMicroserviceConnector implements IMicroserviceConnector, IMicroserviceFlags {

	protected $url;
	protected $service;

	protected $servicelocator;
	protected $accesscontrol;
	protected $cnf;

	protected $flags;

	public function __construct($url, $service, IContainer $container, $flags = 0) {
		$this->url = $url;
		$this->service = $service;
		$this->flags = $flags;

		$this->servicelocator = $container;
		$this->accesscontrol = $this->servicelocator->get('accesscontrol');
		$configuration = $this->servicelocator->get('configuration');
		$this->cnf = $configuration == null ? array("masterpass" => "") : $configuration->get('microservice');
	}

	public function __call($method, $args) {

		$binarystream = $this->flags & self::BINARYSTREAM;
		$serialized = $this->flags & self::SERIALIZED;

		$methoddata = $this->getMethodData($method);
		if (!$methoddata) die('method not found - ' . print_r($this->service, true) . ' - ' . $this->url . ' - ' . $method);

		$params = array();
		if ($methoddata != null && isset($methoddata["params"]))
			foreach ($methoddata["params"] as $k => $p)
				$params[$p] = isset($args[$k]) ? $args[$k] : null;

		// params per JSON gesendet, da nur max. 1000 Parameter gesendet werden (Array-Elemente werden einzeln gezählt!)
		$data = [
			'call' => $method,
			'params' => json_encode($params),
			'binarystream' => $binarystream,
			'serialized' => $serialized
		];

		$response = $this->httpPost($this->url, $data);

		if ($response === false || $response === null || $response === '') return null;

		if ($binarystream) return $response;

		if ($serialized) {
			$result = @unserialize($response);
			return $result === false && $response !== 'b:0;' ? null : $result;
		}

		$decoded = json_decode($response, true);
		if (json_last_error() === JSON_ERROR_NONE) return $decoded;

		return null;
	}

	protected function getMethodData($method) {
		$methoddata = null;
		foreach ($this->service["methods"] as $m) {
			if ($m["name"] != $method) continue;
			$methoddata = $m;
			break;
		}
		return $methoddata;
	}

	/**
	 * Resolve the optional host-account identity for the signed transport.
	 * The reserved CLI identity is installation-local, not a native login.
	 * @return ?string Exact authenticated login, or null for actorless transport.
	 * @throws \Throwable If the existing accesscontrol cannot resolve the identity.
	 */
	protected function internalActor(): ?string {
		if (($this->flags & self::INTERNALONLY) || $this->accesscontrol === null) return null;
		$identity = $this->accesscontrol->getUserId();
		if (is_string($identity) && $identity !== '' && $identity !== 'internal') return $identity;
		return is_int($identity) && $identity > 0 ? (string)$identity : null;
	}

	protected function httpPost($url, $data) {
		$body = http_build_query($data);
		$actor = $this->internalActor();
		$header = ['Content-Type: application/x-www-form-urlencoded'];
		$secret = (string)($this->cnf['masterpass'] ?? '');
		if ($secret === '') return null;
		foreach (InternalHmacSignature::createHeaders($url,'POST',$body,'application/x-www-form-urlencoded',$actor,$secret) as $name=>$value) {
			$header[] = $name . ': ' . $value;
		}

		$curl = curl_init($url);
		curl_setopt($curl, CURLOPT_POST, true);
		curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
		curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
		curl_setopt($curl, CURLOPT_FOLLOWLOCATION, false);
		curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);

		// only if https disabled
		// curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
		// curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);

		$response = curl_exec($curl);
		if (isset($_SERVER['HTTP_HOST']) && str_ends_with((string) parse_url($url, PHP_URL_PATH), '/entitydatamicroservice.json')) {
			header('X-Contourz-Remote-HTTP: ' . (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE));
			header('X-Contourz-Remote-Curl-Errno: ' . (int) curl_errno($curl));
			header('X-Contourz-Remote-Body: ' . ($response === false ? 'curl-failure' : ($response === '' ? 'empty' : 'present')));
			if (is_string($response)) {
				$body = ltrim($response);
				$format = 'other';
				if (preg_match('/^a:[0-9]+:\{/', $body)) $format = 'php-array';
				elseif (str_starts_with($body, 'N;')) $format = 'php-null';
				elseif (preg_match('/^[OisbdC]:/', $body)) $format = 'php-other';
				elseif (preg_match('/^<(?:!doctype|html|\?xml)/i', $body)) $format = 'html-xml';
				elseif (str_starts_with($body, '{') || str_starts_with($body, '[')) $format = 'json';
				header('X-Contourz-Remote-Format: ' . $format);
				header('X-Contourz-Remote-Bytes: ' . strlen($response));
				header('X-Contourz-Remote-Type: ' . preg_replace('/[^a-zA-Z0-9\/;= +._-]/', '', (string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE)));
			}

		}
		curl_close($curl);
		return $response;
	}

	protected function generateToken($length = 32) {
		$characters = "0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz";
		$random_string = "";
		for ($p = 0; $p < $length; $p++) $random_string .= $characters[random_int(0, strlen($characters)-1)];
		return $random_string;
	}

	// Implementation of IMicroserviceConnector

	public function getMicroserviceUrl() {
		return $this->url;
	}

	// Implementation of IProxy

	public function getProxiedInstance(): object {
		return $this;
	}
}

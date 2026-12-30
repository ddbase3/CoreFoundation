<?php declare(strict_types=1);

namespace Base3\CoreFoundation\Test\Microservice;

use Base3\CoreFoundation\Microservice\AbstractMicroserviceConnector;
use Base3\CoreFoundation\Microservice\InternalHmacSignature;

final class InternalMicroserviceConnectorFixture extends AbstractMicroserviceConnector {

	public function signedHeaders(): array {
		return InternalHmacSignature::createHeaders('https://example.test/service.json', 'POST', 'call=test',
			'application/x-www-form-urlencoded', $this->internalActor(), 'test-secret', 1780000000, str_repeat('a',32));
	}
}

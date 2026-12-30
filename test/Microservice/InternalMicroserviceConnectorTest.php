<?php declare(strict_types=1);

namespace Base3\CoreFoundation\Test\Microservice;

use Base3\CoreFoundation\Accesscontrol\Api\IAccesscontrol;
use Base3\CoreFoundation\Api\IContainer;
use Base3\CoreFoundation\Microservice\InternalHmacSignature;
use Base3\CoreFoundation\Microservice\Api\IMicroserviceFlags;
use PHPUnit\Framework\TestCase;

final class InternalMicroserviceConnectorTest extends TestCase {

	public function testCliIdentityIsNotTransmittedAsNativeActor(): void {
		$access = $this->createMock(IAccesscontrol::class);
		$access->method('getUserId')->willReturn('internal');
		$container = $this->createMock(IContainer::class);
		$container->method('get')->willReturnCallback(static fn($key) => $key === 'accesscontrol' ? $access : null);
		$connector = new InternalMicroserviceConnectorFixture('https://example.test/service.json', [], $container);
		$headers = $connector->signedHeaders();
		self::assertArrayNotHasKey('Auth', $headers);
		$server = ['REQUEST_METHOD'=>'POST','HTTP_HOST'=>'example.test','REQUEST_URI'=>'/service.json','CONTENT_TYPE'=>'application/x-www-form-urlencoded'];
		foreach ($headers as $key=>$value) $server['HTTP_' . strtoupper($key)] = $value;
		self::assertTrue(InternalHmacSignature::verify($server,'call=test','test-secret',1780000000));
		$server['HTTP_AUTH'] = 'internal';
		self::assertFalse(InternalHmacSignature::verify($server,'call=test','test-secret',1780000000));
	}

	public function testVerifiedNativeIdentityAndExplicitInternalOnlyFlagStayDistinct(): void {
		$access = $this->createMock(IAccesscontrol::class);
		$access->method('getUserId')->willReturn('alice+test');
		$container = $this->createMock(IContainer::class);
		$container->method('get')->willReturnCallback(static fn($key) => $key === 'accesscontrol' ? $access : null);
		$connector = new InternalMicroserviceConnectorFixture('https://example.test/service.json', [], $container);
		self::assertSame('alice%2Btest', $connector->signedHeaders()['Auth']);
		$internal = new InternalMicroserviceConnectorFixture('https://example.test/service.json', [], $container, IMicroserviceFlags::INTERNALONLY);
		self::assertArrayNotHasKey('Auth', $internal->signedHeaders());
	}

	public function testSignerStillRejectsReservedNativeLogin(): void {
		$this->expectException(\InvalidArgumentException::class);
		InternalHmacSignature::createHeaders('https://example.test/service.json','POST','call=test',
			'application/x-www-form-urlencoded','internal','test-secret',1780000000,str_repeat('a',32));
	}
}

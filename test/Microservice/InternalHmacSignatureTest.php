<?php declare(strict_types=1);

namespace Base3\CoreFoundation\Test\Microservice;

use Base3\CoreFoundation\Microservice\InternalHmacSignature;
use PHPUnit\Framework\TestCase;

final class InternalHmacSignatureTest extends TestCase {

	public function testCanonicalSignatureAndAllSignedFields(): void {
		$time=1780000000;
		$body='{"jsonrpc":"2.0","id":1,"method":"tools/list"}';
		$headers=InternalHmacSignature::createHeaders('https://example.test/mcp.php?profile=read','POST',$body,'application/json','alice+test','test-secret',$time,str_repeat('a',32));
		self::assertSame('c86431bfa4bf3beb4406c08d53498802a88974260997a6df82afe6499be3490c',$headers['Hash']);
		$server=['REQUEST_METHOD'=>'POST','HTTP_HOST'=>'example.test','REQUEST_URI'=>'/mcp.php?profile=read','CONTENT_TYPE'=>'application/json'];
		foreach($headers as $name=>$value)$server['HTTP_'.strtoupper($name)]=$value;
		self::assertTrue(InternalHmacSignature::verify($server,$body,'test-secret',$time));
		self::assertFalse(InternalHmacSignature::verify($server,$body.' ','test-secret',$time));
		self::assertFalse(InternalHmacSignature::verify($server,$body,'other-secret',$time));
		self::assertFalse(InternalHmacSignature::verify($server,$body,'',$time));
		foreach(['HTTP_AUTH'=>'alice','HTTP_USER'=>'service','HTTP_TIME'=>(string)($time+1),'HTTP_TOKEN'=>str_repeat('b',32),'HTTP_HOST'=>'other.test','REQUEST_URI'=>'/mcp.php?profile=write','REQUEST_METHOD'=>'GET','CONTENT_TYPE'=>'application/x-www-form-urlencoded'] as $name=>$value) {
			self::assertFalse(InternalHmacSignature::verify(array_replace($server,[$name=>$value]),$body,'test-secret',$time),$name);
		}
		unset($server['HTTP_AUTH']);
		self::assertFalse(InternalHmacSignature::verify($server,$body,'test-secret',$time));
	}
}

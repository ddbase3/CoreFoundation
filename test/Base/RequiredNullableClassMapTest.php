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

namespace Base3\CoreFoundation\Test\Base;

use Base3\CoreFoundation\Api\IBase;
use Base3\CoreFoundation\Api\IContainer;
use PHPUnit\Framework\TestCase;

final class RequiredNullableClassMapTest extends TestCase {

	public function testRequiredNullableSlotResolvesBindingButExplicitDefaultRemainsNull(): void {
		$dependency = $this->createStub(IBase::class);
		$container = $this->createStub(IContainer::class);
		$container->method('has')->willReturnCallback(static fn(string $id): bool => $id === IBase::class);
		$container->method('get')->willReturnCallback(static fn(string $id) => $id === IBase::class ? $dependency : null);
		$map = new RequiredNullableClassMapFixture($container);

		self::assertSame($dependency, $map->instantiate(RequiredNullableDependencyFixture::class)->dependency);
		self::assertNull($map->instantiate(DefaultNullableDependencyFixture::class)->dependency);
		self::assertNull($map->instantiateWith(RequiredNullableDependencyFixture::class, ['dependency' => null])->dependency);
	}

	public function testRequiredNullableSlotDoesNotSynthesizeMissingService(): void {
		$container = $this->createMock(IContainer::class);
		$container->method('has')->willReturn(false);
		$container->expects(self::never())->method('get');
		$map = new RequiredNullableClassMapFixture($container);
		self::assertNull($map->instantiate(RequiredNullableDependencyFixture::class)->dependency);
	}
}

<?php

declare( strict_types = 1 );

namespace Wikibase\EDTF\Tests\Unit;

use DataValues\BooleanValue;
use PHPUnit\Framework\TestCase;
use Wikibase\EDTF\Services\Normalizer;

/**
 * @covers \Wikibase\EDTF\Services\Normalizer
 */
class NormalizerTest extends TestCase {

	public function testLeavesValuesOfOtherTypesAlone(): void {
		$this->assertEquals(
			new BooleanValue( true ),
			( new Normalizer() )->normalize( new BooleanValue( true ) )
		);
	}

}

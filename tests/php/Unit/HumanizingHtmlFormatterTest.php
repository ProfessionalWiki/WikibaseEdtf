<?php

declare( strict_types = 1 );

namespace Wikibase\EDTF\Tests\Unit;

use DataValues\BooleanValue;
use DataValues\StringValue;
use EDTF\EdtfFactory;
use PHPUnit\Framework\TestCase;
use Wikibase\EDTF\Services\HumanizingHtmlFormatter;
use Wikibase\EDTF\Services\Normalizer;

/**
 * @covers \Wikibase\EDTF\Services\HumanizingHtmlFormatter
 */
class HumanizingHtmlFormatterTest extends TestCase {

	public function testThrowsExceptionForNonStringValues() {
		$this->expectException( \InvalidArgumentException::class );
		$this->newFormatter()->format( new BooleanValue( false ) );
	}

	private function newFormatter(): HumanizingHtmlFormatter {
		return new HumanizingHtmlFormatter(
			new Normalizer(),
			EdtfFactory::newParser(),
			EdtfFactory::newStructuredHumanizerForLanguage( 'en' )
		);
	}

	public function testHumanizes() {
		$this->assertSame(
			'<div class="edtf-value"><span class="edtf-plain">1985-04</span><br><span class="edtf-humanized">(April 1985)</span></div>',
			$this->newFormatter()->format( new StringValue( '1985-04' ) )
		);
	}

	public function testOutputsOnlyPlainValueWhenThereIsNoHumanizedVersion() {
		$this->assertSame(
			'<div class="edtf-value"><span class="edtf-plain">cant humanize this</span></div>',
			$this->newFormatter()->format( new StringValue( 'cant humanize this' ) )
		);
	}

	public function testHumanizesSetWithSingleMessage() {
		$this->assertSame(
			'<div class="edtf-value"><span class="edtf-plain">[2020,2021]</span><br><span class="edtf-humanized">(2020 or 2021)</span></div>',
			$this->newFormatter()->format( new StringValue( '[2020,2021]' ) )
		);
	}

	public function testHumanizesValueStoredWithSpaces(): void {
		$this->assertSame(
			'<div class="edtf-value"><span class="edtf-plain">[2020, 2021]</span><br><span class="edtf-humanized">(2020 or 2021)</span></div>',
			$this->newFormatter()->format( new StringValue( '[2020, 2021]' ) )
		);
	}

	public function testHumanizesSetWithList() {
		$this->assertSame(
			'<div class="edtf-value"><span class="edtf-plain">[1985-04,1985-05,1985-06,1985-07,1985-08,1985-09]</span>'
				. '<br><span class="edtf-humanized-context">One of these:</span><ul class="edtf-humanized"><li>April 1985</li><li>May 1985</li>'
				. '<li>June 1985</li><li>July 1985</li><li>August 1985</li><li>September 1985</li></ul></div>',
			$this->newFormatter()->format( new StringValue( '[1985-04,1985-05,1985-06,1985-07,1985-08,1985-09]' ) )
		);
	}

	/**
	 * @requires function EDTF\EdtfFactory::newNormalizer
	 */
	public function testDoesNotRepeatYearStoredWithSpace(): void {
		$this->assertSame(
			'<div class="edtf-value"><span class="edtf-plain">1985 </span></div>',
			$this->newFormatter()->format( new StringValue( '1985 ' ) )
		);
	}

	public function testDoesNotShowHumanizationWhenIdenticalToPlainValue() {
		$this->assertSame(
			'<div class="edtf-value"><span class="edtf-plain">1985</span></div>',
			$this->newFormatter()->format( new StringValue( '1985' ) )
		);
	}

}

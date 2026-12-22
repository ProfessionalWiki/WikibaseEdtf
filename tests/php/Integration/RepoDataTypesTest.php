<?php

declare( strict_types = 1 );

namespace Wikibase\EDTF\Tests\Unit;

use DataValues\StringValue;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use ValueFormatters\FormatterOptions;
use ValueParsers\ParserOptions;
use Wikibase\DataModel\Entity\NumericPropertyId;
use Wikibase\DataModel\Services\Lookup\InMemoryDataTypeLookup;
use Wikibase\DataModel\Snak\PropertyValueSnak;
use Wikibase\EDTF\HookHandlers;
use Wikibase\EDTF\Services\Validator;
use Wikibase\Lib\DataTypeDefinitions;
use Wikibase\Lib\Formatters\SnakFormatter;
use Wikibase\Lib\Normalization\SnakNormalizer;
use Wikibase\Repo\WikibaseRepo;

/**
 * @covers \Wikibase\EDTF\HookHandlers
 */
class RepoDataTypesTest extends TestCase {

	private const VALID_DATE_AND_TIME = '1985-04-12T23:20:30';

	public function testCanConstructDataTypeDefinitions() {
		$definitions = new DataTypeDefinitions( $this->newTypeArray() );

		$this->assertSame( [ 'edtf' ], $definitions->getTypeIds() );
	}

	private function newTypeArray(): array {
		$types = [];
		HookHandlers::onWikibaseRepoDataTypes( $types );
		return $types;
	}

	public function testTypeIsRegistered() {
		$this->assertContains(
			'edtf',
			$this->getRepoTypeDefinitions()->getTypeIds()
		);
	}

	private function getRepoTypeDefinitions(): DataTypeDefinitions {
		return WikibaseRepo::getDataTypeDefinitions();
	}

	public function testValidatorIsRegisteredInTypeDefinitions() {
		$validatorFactories = $this->getRepoTypeDefinitions()->getValidatorFactoryCallbacks();

		$this->assertArrayHasKey( 'edtf', $validatorFactories );
		$this->assertInstanceOf( Validator::class, $validatorFactories['edtf']()[0] );
	}

	public function testParsing() {
		$this->assertEquals(
			new StringValue( self::VALID_DATE_AND_TIME ),
			WikibaseRepo::getValueParserFactory()->newParser(
				'edtf',
				new ParserOptions()
			)->parse( self::VALID_DATE_AND_TIME )
		);
	}

	/**
	 * @requires function EDTF\EdtfFactory::newNormalizer
	 */
	public function testCorrectsTypedValue(): void {
		$this->assertEquals(
			new StringValue( '[2020,2021]' ),
			WikibaseRepo::getValueParserFactory()->newParser( 'edtf', new ParserOptions() )->parse( '[2020, 2021]' )
		);
	}

	/**
	 * @requires function EDTF\EdtfFactory::newNormalizer
	 */
	public function testCorrectsValueOnSave(): void {
		$this->assertEquals(
			$this->newSnak( '[2020,2021]' ),
			$this->newSnakNormalizer()->normalize( $this->newSnak( '[2020, 2021]' ) )
		);
	}

	private function newSnak( string $edtf ): PropertyValueSnak {
		return new PropertyValueSnak( new NumericPropertyId( 'P1' ), new StringValue( $edtf ) );
	}

	private function newSnakNormalizer(): SnakNormalizer {
		$dataTypeLookup = new InMemoryDataTypeLookup();
		$dataTypeLookup->setDataTypeForProperty( new NumericPropertyId( 'P1' ), 'edtf' );

		return new SnakNormalizer(
			$dataTypeLookup,
			new NullLogger(),
			$this->getRepoTypeDefinitions()->getNormalizerFactoryCallbacks()
		);
	}

	public function testFormatting() {
		$this->assertEquals(
			self::VALID_DATE_AND_TIME,
			WikibaseRepo::getValueFormatterFactory()->getValueFormatter(
				SnakFormatter::FORMAT_PLAIN,
				new FormatterOptions()
			)->formatValue( new StringValue( self::VALID_DATE_AND_TIME ), 'edtf' )
		);
	}

	public function testFormattingAsHtml(): void {
		$this->assertStringContainsString(
			'April 1985',
			WikibaseRepo::getValueFormatterFactory()->getValueFormatter(
				SnakFormatter::FORMAT_HTML,
				new FormatterOptions( [ 'lang' => 'en' ] )
			)->formatValue( new StringValue( '1985-04' ), 'edtf' )
		);
	}

	public function testValidatorIsRegisteredInValidatorFactory() {
		$this->assertInstanceOf(
			Validator::class,
			WikibaseRepo::getDataTypeValidatorFactory()->getValidators( 'edtf' )[0]
		);
	}

}

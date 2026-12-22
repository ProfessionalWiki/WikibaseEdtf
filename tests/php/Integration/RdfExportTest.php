<?php

declare( strict_types = 1 );

namespace Wikibase\EDTF\Tests\Integration;

use DataValues\StringValue;
use PHPUnit\Framework\TestCase;
use Wikibase\DataModel\Entity\NumericPropertyId;
use Wikibase\DataModel\Snak\PropertyValueSnak;
use Wikibase\Repo\Rdf\HashDedupeBag;
use Wikibase\Repo\Rdf\NullEntityMentionListener;
use Wikibase\Repo\Rdf\RdfProducer;
use Wikibase\Repo\Rdf\RdfVocabulary;
use Wikibase\Repo\WikibaseRepo;
use Wikimedia\Purtle\NTriplesRdfWriter;

/**
 * @covers \Wikibase\EDTF\HookHandlers
 * @covers \Wikibase\EDTF\WikibaseEdtf
 * @covers \Wikibase\EDTF\Services\RdfBuilder
 */
class RdfExportTest extends TestCase {

	public function testExportsEdtfAndItsDates(): void {
		$this->assertEqualsCanonicalizing(
			[
				'<http://example.com/Q1> <http://example.com/ps/P1> "[2020,2021-03-28]"^^<http://www.w3.org/2001/XMLSchema#edtf> .',
				'<http://example.com/Q1> <http://example.com/ps/P1> "2020-01-01T00:00:00Z"^^<http://www.w3.org/2001/XMLSchema#dateTime> .',
				'<http://example.com/Q1> <http://example.com/ps/P1> "2021-03-28T00:00:00Z"^^<http://www.w3.org/2001/XMLSchema#dateTime> .',
			],
			$this->export( '[2020,2021-03-28]', 0 )
		);
	}

	/**
	 * @return string[] Triples
	 */
	private function export( string $edtf, int $flags ): array {
		$writer = new NTriplesRdfWriter();

		foreach ( [ 'item' => '', 'ps' => 'ps/', 'psv' => 'psv/', 'v' => 'v/', 'wikibase' => 'wikibase/' ] as $prefix => $path ) {
			$writer->prefix( $prefix, 'http://example.com/' . $path );
		}

		$writer->start();
		$writer->about( 'item', 'Q1' );

		WikibaseRepo::getValueSnakRdfBuilderFactory()
			->getValueSnakRdfBuilder(
				$flags,
				WikibaseRepo::getRdfVocabulary(),
				$writer,
				new NullEntityMentionListener(),
				new HashDedupeBag()
			)
			->addValue(
				$writer,
				RdfVocabulary::NSP_CLAIM_STATEMENT,
				'P1',
				'edtf',
				RdfVocabulary::NS_VALUE,
				new PropertyValueSnak( new NumericPropertyId( 'P1' ), new StringValue( $edtf ) )
			);

		return explode( "\n", trim( $writer->drain() ) );
	}

	public function testExportsFullValueOfEachDate(): void {
		$triples = $this->export( '[2020,2021-03-28]', RdfProducer::PRODUCE_FULL_VALUES );

		$this->assertCount( 2, preg_grep( '~ <http://example.com/psv/P1> ~', $triples ) );
	}

	/**
	 * @requires function EDTF\EdtfFactory::newNormalizer
	 */
	public function testExportsValueStoredWithSpacesAsValidEdtf(): void {
		$this->assertSame(
			$this->export( '[2020,2021]', 0 ),
			$this->export( '[2020, 2021]', 0 )
		);
	}

}

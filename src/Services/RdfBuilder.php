<?php

declare( strict_types = 1 );

namespace Wikibase\EDTF\Services;

use DataValues\TimeValue;
use Wikibase\DataModel\Entity\PropertyId;
use Wikibase\DataModel\Snak\PropertyValueSnak;
use Wikibase\Repo\Rdf\Values\TimeRdfBuilder;
use Wikibase\Repo\Rdf\ValueSnakRdfBuilder;
use Wikimedia\Purtle\RdfWriter;

class RdfBuilder implements ValueSnakRdfBuilder {

	private TimeRdfBuilder $timeRdfBuilder;
	private TimeValueBuilder $timeValueBuilder;
	private Normalizer $normalizer;

	public function __construct(
		TimeRdfBuilder $timeRdfBuilder,
		TimeValueBuilder $timeValueBuilder,
		Normalizer $normalizer
	) {
		$this->timeRdfBuilder = $timeRdfBuilder;
		$this->timeValueBuilder = $timeValueBuilder;
		$this->normalizer = $normalizer;
	}

	/**
	 * @param RdfWriter $writer
	 * @param string $propertyValueNamespace Property value relation namespace
	 * @param string $propertyValueLName Property value relation name
	 * @param string $dataType Property data type
	 * @param PropertyValueSnak $edtfSnak
	 */
	public function addValue( RdfWriter $writer, $propertyValueNamespace, $propertyValueLName, $dataType, $snakNamespace, PropertyValueSnak $edtfSnak ) {
		$edtf = $this->normalizer->normalize( $edtfSnak->getDataValue() )->getValue();

		$writer->say( $propertyValueNamespace, $propertyValueLName )
			->value( $edtf, 'xsd', 'edtf' );

		foreach ( $this->edtfToTimeSnaks( $edtf, $edtfSnak->getPropertyId() ) as $timeValueSnak ) {
			$this->timeRdfBuilder->addValue(
				$writer,
				$propertyValueNamespace,
				$propertyValueLName,
				$dataType,
				$snakNamespace,
				$timeValueSnak
			);
		}
	}

	/**
	 * @return PropertyValueSnak[]
	 */
	private function edtfToTimeSnaks( string $edtf, PropertyId $propertyId ): array {
		return array_map(
			fn ( TimeValue $time ) => new PropertyValueSnak( $propertyId, $time ),
			$this->timeValueBuilder->edtfToTimeValues( $edtf )
		);
	}

}

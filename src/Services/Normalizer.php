<?php

declare( strict_types = 1 );

namespace Wikibase\EDTF\Services;

use DataValues\DataValue;
use DataValues\StringValue;
use EDTF\EdtfFactory;
use Wikibase\Lib\Normalization\DataValueNormalizer;

/**
 * Returns every value unchanged with EDTF 3, which has no normalizer and reads values such as "[2020, 2021]" itself.
 */
class Normalizer implements DataValueNormalizer {

	public function normalize( DataValue $value ): DataValue {
		if ( !( $value instanceof StringValue ) || !method_exists( EdtfFactory::class, 'newNormalizer' ) ) {
			return $value;
		}

		return new StringValue( EdtfFactory::newNormalizer()->normalize( $value->getValue() ) );
	}

}

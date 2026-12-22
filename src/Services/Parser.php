<?php

declare( strict_types = 1 );

namespace Wikibase\EDTF\Services;

use DataValues\StringValue;
use ValueParsers\ParseException;
use ValueParsers\ValueParser;

class Parser implements ValueParser {

	private Normalizer $normalizer;

	public function __construct( Normalizer $normalizer ) {
		$this->normalizer = $normalizer;
	}

	/**
	 * @param string $value
	 * @throws ParseException
	 * @return StringValue
	 */
	public function parse( $value ): StringValue {
		return $this->normalizer->normalize( new StringValue( $value ) );
	}

}

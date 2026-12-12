import { describe, expect, it } from 'vitest';

import { clampPerPage } from '../utils';

describe( 'clampPerPage', () => {
	it.each( [ 1, 6, 12 ] )( 'keeps %i, which is within range', ( value ) => {
		expect( clampPerPage( value ) ).toBe( value );
	} );

	it.each( [ 0, -5 ] )( 'raises %i to the minimum', ( value ) => {
		expect( clampPerPage( value ) ).toBe( 1 );
	} );

	it.each( [ 13, 100 ] )( 'lowers %i to the maximum', ( value ) => {
		expect( clampPerPage( value ) ).toBe( 12 );
	} );
} );

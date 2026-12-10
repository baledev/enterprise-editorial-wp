/**
 * k6 load test for the performance baseline (docs/performance-report.md).
 *
 * One run loads one URL, so that req/s belongs to that URL alone:
 * docker run --rm -i --network host grafana/k6 run -e TARGET=archive - < loadtest.js
 * docker run --rm -i --network host grafana/k6 run -e TARGET=page - < loadtest.js
 * docker run --rm -i --network host grafana/k6 run -e TARGET=rest - < loadtest.js
 */

/* global __ENV */

// "k6" is built into the k6 runtime and is not an npm package.
/* eslint-disable import/no-unresolved */
import http from 'k6/http';
import { check } from 'k6';
/* eslint-enable import/no-unresolved */

const BASE_URL = __ENV.BASE_URL || 'http://localhost:8888';

const PATHS = {
	archive: '/index.php/topic/ai/',
	page: '/index.php/topic-collection-baseline/',
	// setup() appends the ID of the "ai" topic, which differs per install.
	rest: '/index.php/wp-json/pulsetech/v1/topics/',
};

let path = PATHS[ __ENV.TARGET ];

export const options = {
	vus: 20,
	duration: '30s',
	thresholds: {
		checks: [ 'rate==1' ],
	},
};

function get( url ) {
	// A redirect would measure two requests, so it counts as a failure.
	return http.get( url, { redirects: 0 } );
}

export function setup() {
	if ( ! path ) {
		throw new Error( 'Set TARGET to "archive", "page" or "rest".' );
	}

	if ( __ENV.TARGET === 'rest' ) {
		const topics = get(
			`${ BASE_URL }/index.php/wp-json/wp/v2/topic?slug=ai`
		).json();
		path += `${ topics[ 0 ].id }/articles?per_page=12`;
	}

	const url = `${ BASE_URL }${ path }`;
	const { status } = get( url );

	if ( status !== 200 ) {
		throw new Error( `${ path } answered ${ status } instead of 200.` );
	}

	return { url };
}

export default function ( { url } ) {
	check( get( url ), { 'status is 200': ( res ) => res.status === 200 } );
}

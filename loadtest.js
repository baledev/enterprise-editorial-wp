/**
 * k6 load test for the performance baseline (docs/performance-report.md).
 *
 * One run loads one URL, so that req/s belongs to that URL alone:
 * docker run --rm -i --network host grafana/k6 run -e TARGET=archive - < loadtest.js
 * docker run --rm -i --network host grafana/k6 run -e TARGET=page - < loadtest.js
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
};

const path = PATHS[ __ENV.TARGET ];

export const options = {
	vus: 20,
	duration: '30s',
	thresholds: {
		checks: [ 'rate==1' ],
	},
};

function get() {
	// A redirect would measure two requests, so it counts as a failure.
	return http.get( `${ BASE_URL }${ path }`, { redirects: 0 } );
}

export function setup() {
	if ( ! path ) {
		throw new Error( 'Set TARGET to "archive" or "page".' );
	}

	const { status } = get();

	if ( status !== 200 ) {
		throw new Error( `${ path } answered ${ status } instead of 200.` );
	}
}

export default function () {
	check( get(), { 'status is 200': ( res ) => res.status === 200 } );
}

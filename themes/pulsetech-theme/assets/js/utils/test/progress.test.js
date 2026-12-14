import { describe, expect, it } from 'vitest';

import { readingProgress } from '../progress';

describe('readingProgress', () => {
	it('is the share of the scrollable distance', () => {
		expect(readingProgress(500, 2000, 1000)).toBe(0.5);
	});

	it('is 0 when the page cannot scroll', () => {
		expect(readingProgress(0, 800, 1000)).toBe(0);
	});

	it('stays between 0 and 1 when the browser overscrolls', () => {
		expect(readingProgress(-40, 2000, 1000)).toBe(0);
		expect(readingProgress(1040, 2000, 1000)).toBe(1);
	});
});

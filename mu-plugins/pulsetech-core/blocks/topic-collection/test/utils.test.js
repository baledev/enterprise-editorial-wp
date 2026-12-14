import { describe, expect, it } from 'vitest';

import { clampPerPage, getTermOptions } from '../utils';

describe('clampPerPage', () => {
	it.each([1, 6, 12])('keeps %i, which is within range', (value) => {
		expect(clampPerPage(value)).toBe(value);
	});

	it.each([0, -5])('raises %i to the minimum', (value) => {
		expect(clampPerPage(value)).toBe(1);
	});

	it.each([13, 100])('lowers %i to the maximum', (value) => {
		expect(clampPerPage(value)).toBe(12);
	});
});

describe('getTermOptions', () => {
	const terms = [{ id: 3, name: 'AI' }];
	const options = (list, selected) => getTermOptions(list, selected, 'All', (id) => `#${id}`);

	it('lists "all" before the terms', () => {
		expect(options(terms, 3)).toEqual([
			{ value: 0, label: 'All' },
			{ value: 3, label: 'AI' },
		]);
	});

	it('keeps a selected term that is not in the list', () => {
		expect(options(terms, 9).at(-1)).toEqual({ value: 9, label: '#9' });
	});

	it.each([null, undefined])('offers only "all" while terms are %s', (list) => {
		expect(options(list, 0)).toEqual([{ value: 0, label: 'All' }]);
	});
});

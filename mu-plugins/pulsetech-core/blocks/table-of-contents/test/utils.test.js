import { describe, expect, it } from 'vitest';

import { currentSection } from '../utils';

describe('currentSection', () => {
	it('picks the first section before any heading is reached', () => {
		expect(currentSection([400, 900], 120)).toBe(0);
	});

	it('picks the last heading above the reading line', () => {
		expect(currentSection([-500, 100, 600], 120)).toBe(1);
	});

	it('picks the last section once all headings have passed', () => {
		expect(currentSection([-900, -400, -10], 120)).toBe(2);
	});
});

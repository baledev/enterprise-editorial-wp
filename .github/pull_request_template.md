<!--
Write this PR in English.
Title: <type>(<scope>): <imperative summary>
Example: feat(campaign): register campaign CPT
Put "Closes #<issue number>" on the first line so the issue closes on merge.
-->

Closes #

## Summary

<!-- What changed and why. One paragraph; technical details go in the next section. -->

## Approach & trade-offs

<!-- The chosen approach, the rejected alternatives, and why. -->

## Edge cases

<!-- Edge cases handled, those not handled, and why. -->

## How to test

<!-- Concrete steps or commands the reviewer can run, not "run the app". -->

```bash

```

## Screenshots

<!-- Required for UI changes (before/after). Write "N/A" if there are none. -->

## Checklist

- [ ] Related issue linked (`Closes #...`)
- [ ] Self-review done: at least one comment on a diff line, not only in the description
- [ ] `cd mu-plugins/pulsetech-core && composer lint` passes
- [ ] `cd mu-plugins/pulsetech-core && composer static` passes
- [ ] `npx wp-scripts lint-js --no-error-on-unmatched-pattern` passes
- [ ] `npm run test:unit` passes
- [ ] No secrets or credentials in the diff
- [ ] Documentation updated if behaviour changed

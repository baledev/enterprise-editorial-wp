---
title: The deployment checklist we wish we had on day one
topic: devops
flags: featured
rank: 15
author: sari-wulandari
tags: CI/CD, Observability
excerpt: Short enough to use, specific enough to catch the mistakes that actually happen.
alt: A hand ticking boxes on a paper checklist
---
Checklists fail when they try to be complete. A forty-item list is skimmed, then ignored, then quietly removed from the pull request template. The one below grew out of real incidents and stays short on purpose.

## Before you deploy

- Can this change be turned off without another deployment?
- Does the previous version still work with the new database schema?
- Which graph will move if this goes wrong, and are you looking at it?
- Who else needs to know that this is shipping now?

The schema question prevents the worst afternoons. Add columns first, deploy code that handles both shapes, and remove the old column in a later release. Rolling back then means rolling back code only.

## During the rollout

Send a small share of traffic first and wait long enough for slow failures to show. Errors appear in seconds. A memory leak or a growing queue may take an hour.

Decide the abort condition before starting. "We will roll back if the error rate doubles" is a decision. "We will keep an eye on it" is a hope.

## After

Check the business number as well as the technical one. A release can return 200 to every request while the sign-up button sits behind a banner. Somebody should look at the actual page.

> The best rollback is the one you have already performed on an ordinary day.

## Keeping it alive

Review the list after every incident. Add an item only if it would have changed the outcome, and remove one that nobody has needed for a year. Automate whatever a machine can check, so that the human list holds only questions that need judgement.

Ours lost three lines that way last year, all of them now enforced by the pipeline. That is the direction to aim for: a checklist that keeps getting shorter because the system keeps learning what the people used to remember.

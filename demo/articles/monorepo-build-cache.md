---
title: Monorepo builds got faster when one team deleted its custom cache
topic: devops
flags: 
rank: 27
author: sari-wulandari
tags: CI/CD, Open source
excerpt: The replacement is boring, documented and owned by nobody in particular.
alt: A restored steam traction engine with red wheels
---
For three years the build at the fictional travel company Vantara relied on a caching layer written in-house. It hashed source folders, stored results in object storage and was understood completely by one person, who left in June.

In September the team removed it and adopted the cache built into its build tool. Median build time fell from eleven minutes to six.

## Why the old one slowed down

The cache had been correct when written. Since then the repository had gained code generation, a second language and environment variables that changed outputs without changing sources. Each surprise was patched by adding more to the hash, until almost any commit invalidated almost everything.

## The switch

- Declare the inputs and outputs of every task.
- Fail the build when a task reads an undeclared file.
- Run old and new side by side for two weeks and compare results.
- Delete the old code in the same week, not someday.

The second step took longest and found real bugs: tests that passed only because of files left over from earlier runs.

## Not a universal answer

Off-the-shelf caches have limits, and a very unusual build may outgrow them. The lesson the team draws is narrower. Custom infrastructure needs a named owner and a reason that is still true.

> We were maintaining a solution to a problem the tool had since solved.

## Check your own

Look for the script everybody is afraid to edit. Find out what it was for and whether the reason still holds. Sometimes it does, and the answer is to document it properly. Surprisingly often the honest answer is that the ecosystem caught up a while ago and nobody had a free week to notice.

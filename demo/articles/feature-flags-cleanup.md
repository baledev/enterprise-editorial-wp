---
title: The feature flags nobody remembers to remove
topic: devops
flags: 
rank: 38
author: sari-wulandari
tags: CI/CD
excerpt: Every flag is a fork in the code. Old forks are where surprising bugs live.
alt: Wooden footpath signpost on a green cliff
---
Feature flags make releases safer. They also accumulate. A flag added for a two-week rollout is still there a year later, switched on for everyone, with an untested off branch that no longer compiles in anyone's head.

## Why they stay

Removing a flag is work with no visible result. The ticket is created, ranked low and closed during a tidy-up without being done.

## Give each flag an end

- Record an owner and an expected removal date when the flag is created.
- Separate release flags from permanent switches such as plan limits.
- Fail a scheduled job when a release flag is past its date.
- Delete the flag and the losing branch in one change.

The separation matters. A kill switch for a payment provider is meant to live for years and should be tested as such. A rollout flag is not.

## Limit the total

Some teams cap the number of active release flags. Adding a new one past the cap means removing an old one first. It is crude and it works, because it attaches the cleanup to a moment when somebody cares.

> A flag that has been on for six months is not a flag. It is code with extra steps.

## When removing is risky

If nobody is sure what the off state does, do not flip it to find out. Log how often each branch runs for a couple of weeks. An unused branch can be deleted with confidence; a used one has just told you something important.

Make the removal pull request small and dull. A diff that only deletes is pleasant to review, and a team that sees a few of them merge tends to start writing them without being asked.

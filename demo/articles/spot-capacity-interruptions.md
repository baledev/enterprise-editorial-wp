---
title: Spot capacity is harder to get. Plan for interruptions
topic: cloud
flags: 
rank: 22
author: lina-park
tags: Kubernetes, FinOps
excerpt: Discounted machines still save money if losing one is a non-event.
alt: Heavy storm clouds over power lines
---
Teams that run batch work on discounted spare capacity report more frequent reclaims this year, as demand for compute absorbs the slack that made it cheap. The discount remains large. The assumption that machines will usually stay does not.

## Know your notice

Providers give a short warning before taking a machine back, from half a minute to two minutes. That is enough to stop accepting work and save progress, and not enough to finish a long job.

## Design for loss

- Checkpoint long jobs at intervals you can afford to repeat.
- Make tasks idempotent, so running one twice is harmless.
- Spread across several instance types and zones.
- Keep a small base of regular capacity for the work that cannot wait.

The third point helps most. Reclaims usually hit one type in one zone, and a workload that accepts only that combination waits for it.

## Test the interruption

Kill a node during a run and watch. Does the job resume, restart from zero or silently lose a batch? Many systems that claim to handle interruption have never been interrupted on purpose.

> If losing a machine pages someone, it should not be a spot machine.

## Is it still worth it

Compare the cost of completed work, not the hourly price. A job that restarts three times may cost more than one on a regular instance. Count the hours thrown away and add them to the bill.

For stateless workers and resumable training the answer is usually still yes. For a single database, a long unsaveable calculation or anything with a customer waiting, the saving was never worth the risk, and the current market merely makes that easier to see.

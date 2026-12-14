---
title: Multi-region is a promise most teams never test
topic: cloud
flags: opinion
rank: 11
author: dewa-putra
tags: Kubernetes, Observability
excerpt: A second region that has never taken real traffic is a theory with a monthly bill.
alt: Long light trails above the horizon of the Earth seen from orbit
---
Ask a team whether it can survive the loss of a region and you will often hear yes, followed by a description of what exists: a standby cluster, replicated data, a runbook. Ask when traffic last moved there and the room gets quiet.

## Architecture is not evidence

Standby environments decay. A secret is rotated in one region only. A new service is deployed to the primary because the pipeline for the second was broken that week. Quotas in the quiet region were never raised. None of this is visible until the day it matters.

The only proof that a failover works is having done it recently.

## Why teams avoid it

Because the test can hurt, and the pain has an owner, while the risk of not testing belongs to nobody in particular. That is an incentive problem, and leadership has to solve it by asking for the drill and accepting the small outage it may cause.

- Start by sending one percent of real reads to the second region.
- Move on to a planned, announced failover during quiet hours.
- Write down every manual step that was needed.
- Remove one of those steps before the next drill.

## Or stop claiming it

There is an honest alternative. Many products do not need two active regions. A tested backup, a documented rebuild and a stated recovery time of several hours may be entirely acceptable to customers, and cost a fraction as much.

> Choose a recovery time you can demonstrate, not one that sounds good in a sales call.

What is not acceptable is paying for the second region, promising customers that it protects them and never finding out whether it does. That combination buys the expense and the outage together.

So schedule the drill. If the answer is that the company cannot afford to run it, then it cannot afford the promise either, and somebody should say so before the region does it for them.

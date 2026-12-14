---
title: Teams are moving CI runners back in-house to control queue times
topic: devops
flags: 
rank: 6
author: sari-wulandari
tags: CI/CD, Observability
excerpt: Hosted runners are convenient until the whole company pushes at four in the afternoon.
alt: Processor socket and memory slots on a motherboard
---
At 4pm on release day, the build queue at the fictional payments firm Oakline used to stretch past twenty minutes. Engineers started batching changes to avoid it, which made each change riskier and reviews slower. This spring the company moved most of its jobs to machines it operates itself.

It is not alone. Several platform teams interviewed for this story describe the same motive, and it is not mainly price.

## Waiting is the cost

A queue is invisible on an invoice. It shows up as context switching, as larger pull requests and as people who stop running the full test suite before asking for review.

"We priced the minutes and ignored the waiting," said Bram Kessler, who runs developer experience at Oakline. "The waiting was the expensive part."

## What running your own involves

- Images that must be patched and rebuilt on a schedule.
- Isolation between jobs, so one build cannot read another's files.
- Autoscaling that shrinks at night without killing running work.
- Someone on call when the runners stop picking up jobs.

That list is the reason hosted runners exist. Oakline kept them for public repositories, where untrusted code would otherwise run inside its own network.

## A middle way

Some teams buy larger hosted machines or reserve concurrency instead. Others cut the work: running only the tests affected by a change, or splitting a slow suite across several jobs. These are often cheaper than owning hardware and worth trying first.

> Measure the queue before you buy anything. Many queues are really one slow job.

## Measuring it

Track the time between a push and the first job starting, separately from how long the job runs. If the first number is high, you have a capacity problem. If the second is high, you have a build problem, and new runners will only make you wait for it somewhere else.

Oakline reports a typical queue of under a minute now. Kessler is careful about the claim: the team also deleted a third of its pipeline steps during the move, and he cannot say how much credit belongs to which change.

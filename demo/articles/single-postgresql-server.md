---
title: When a single PostgreSQL server is still the right answer
topic: data
flags: featured
rank: 17
author: tom-becker
tags: PostgreSQL, FinOps
excerpt: Distributed databases solve real problems. Check that you have one of them first.
alt: Hard disk drives laid flat with their circuit boards up
---
Architecture reviews have a habit of jumping ahead. A product with a few hundred requests a second is offered sharding, a distributed database and a message bus, mostly because they are interesting. A single well-run PostgreSQL server would carry it for years.

## What one server can do

Modern hardware is large. A machine with many cores and enough memory to hold the working set answers most queries without touching a disk. Read replicas absorb reporting load. Partitioning keeps big tables manageable without spreading them over a network.

## Signs you have outgrown it

- Write volume saturates the primary after queries and indexes have been tuned.
- The working set no longer fits in the largest instance you can afford.
- Legal rules require data to stay in several regions.
- Recovery from a failed primary takes longer than the business can accept.

The last one often arrives first, and replication plus a tested failover answers it without changing database.

## Before you migrate

Turn on slow query logging and read it for a week. Missing indexes, queries that fetch entire tables and connection storms explain most "the database is too slow" complaints. Fixing them costs days. Migrating costs quarters.

> Distribution is a price you pay for a capability. Do not pay it for a feeling.

## The hidden costs

A distributed system brings partial failure, transactions that span nodes and fewer people who understand what it is doing at three in the morning. Those costs are worth it when the problem demands them.

Write down the numbers that would make you revisit the decision, such as sustained write rate or recovery time. Put them on a dashboard. That turns "will it scale" from an argument into a threshold, and lets you spend the intervening years building the product instead of its future database.

---
title: A cheaper way to keep staging environments asleep
topic: cloud
flags: 
rank: 23
author: lina-park
tags: FinOps, Serverless
excerpt: Waking on the first request beats a schedule when teams work across time zones.
alt: A white light switch on a textured wall
---
Scheduled shutdown works for a team in one office. It works badly for one spread across three continents, where somebody is always starting their day when the schedule says night.

## Wake on demand

The alternative is to scale staging to zero after a period without requests and start it again when one arrives. A small proxy holds the first request, starts the services and forwards it once they are ready.

The first visitor waits, typically somewhere between twenty seconds and a minute depending on how heavy the services are. Everyone after that notices nothing.

## What makes it practical

- Services that start quickly and fail clearly when a dependency is missing.
- A database that can pause, or one small shared instance.
- A page that says "waking up" instead of timing out.
- Health checks and monitors that do not count as visits.

The last item defeats many first attempts. An uptime check that pings every minute keeps the environment awake forever, and the bill looks exactly as before.

## What stays running

Queues, scheduled jobs and webhooks from outside services expect somebody to be there. Either route them through the same proxy or accept that they will be delayed. Write this down, or someone will spend a morning debugging a webhook that arrived while everything slept.

> Staging exists to be tested, not to be available.

## Measure before and after

Count compute hours for a fortnight on each side of the change. Teams often find that staging was used for fewer than forty hours a week and billed for a hundred and sixty-eight. Even a clumsy wake-up is easy to defend with those two numbers on the same slide.

---
title: Serverless databases add longer connections for agent workloads
topic: cloud
flags: 
rank: 4
author: lina-park
tags: PostgreSQL, Serverless
excerpt: The change removes a common reason teams kept a small always-on server around.
alt: Fiber cable marker posts beside a utility pole
---
Serverless databases were built for short requests: open a connection, run a query, leave. Agent workloads do not behave that way. A single task can sit waiting on a model for half a minute between two statements, and a dropped session in the middle means starting over.

Several managed database vendors have responded this quarter by raising idle timeouts and adding a connection mode meant to stay open. Northbeam, one of the smaller providers, described it as "a session that survives thinking time".

## Why teams kept a server

The workaround until now was dull and effective. Teams ran a small virtual machine with a connection pooler on it, paid for it around the clock, and pointed everything at that. It solved the timeout problem and created a new one: a single host to patch, monitor and explain.

With longer sessions handled by the platform, that host can often go.

## What to check

- Whether open but idle sessions are billed, and at what rate.
- How many concurrent sessions your plan allows.
- What happens to a transaction when the database scales down.
- Whether your driver reconnects cleanly after a failover.

Pricing differs more than the marketing suggests. One provider charges for compute while any session is open, which quietly turns a serverless database back into an always-on one.

## A word of caution

Long connections make it easy to hold a transaction open while waiting for an outside service. That was a bad idea on a traditional server and it is still a bad idea here, because locks do not care why you are waiting.

> Keep the session open if you like. Keep the transaction short regardless.

The safer pattern is to read what you need, release the transaction, call the model, then write in a new one with a check that nothing changed in between. It is a few more lines of code and far fewer late-night surprises.

## The bottom line

For teams already pooling connections well, little changes. For small teams that run a server only to keep sessions alive, this is a reason to look at the bill again and see whether that machine still earns its place.

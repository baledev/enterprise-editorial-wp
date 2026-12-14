---
title: How to read your egress charges before they surprise you
topic: cloud
flags: featured
rank: 2
author: lina-park
tags: FinOps, Networking
excerpt: Data transfer is billed in several places under several names. A one-hour review shows which ones matter to you.
alt: Yellow network cables with clear connectors on a white surface
---
Egress is the line on a cloud bill that engineers meet last and finance teams question first. It is the charge for data leaving somewhere: a region, an availability zone, a private network or the provider as a whole. Each boundary has its own rate, and they rarely appear next to each other.

## Find the boundaries

Start with a list of the places your data crosses a line. A typical web product has at least four: responses to users, traffic between zones for replicated databases, calls to services in another region, and backups copied off site. Billing exports name these differently, so filter on the usage type and not on the service name.

The zone-to-zone traffic is the one people miss. A chatty service that talks to a cache in another zone pays for every round trip, in both directions, all day.

## Rank them

- Sort the last three months of transfer charges by usage type.
- Note the three largest and who owns the service behind each.
- Compare each with request volume, to see whether it grows with customers or with deployments.
- Look for a sudden step, which usually marks a configuration change.

A spreadsheet is enough for this. The goal is not precision, it is knowing which two numbers deserve an engineer's week.

## Cheap fixes

Compression is the usual first win, especially for JSON responses between internal services that nobody ever enabled it for. Keeping readers in the same zone as their replica is the second. A content delivery network helps with public assets, though its own transfer pricing deserves a look before you assume a saving.

> If you cannot say which service produced a transfer charge, you cannot reduce it.

Private endpoints to storage services are worth checking too. Traffic that leaves your network through a gateway and comes back can be billed twice for no benefit.

## Keep watching

Add the three largest items to the same dashboard that shows latency and error rate. A budget alert at the account level arrives too late and too vaguely to act on. An alert on transfer per thousand requests tells the on-call engineer that a deployment changed something, on the day it changed it.

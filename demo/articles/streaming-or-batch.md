---
title: Streaming or batch? Most dashboards only need the second
topic: data
flags: 
rank: 26
author: tom-becker
tags: PostgreSQL, Observability
excerpt: A look at freshness requirements, and what each extra minute of delay saves.
alt: A waterfall running over dark rocks
---
"Real time" appears in many project briefs and survives very few follow-up questions. Ask what decision changes if the number is an hour old, and there is often a long pause.

## Start with the decision

Fraud scoring and stock reservation need answers in seconds, because something happens immediately. A weekly revenue review does not. Most internal dashboards sit firmly in the second group, opened a few times a day by people who will act tomorrow.

## What streaming costs

- A broker and stream processors that must run continuously.
- Handling of late and duplicated events.
- State that has to be rebuilt after a change in logic.
- On-call coverage for a pipeline that now has a deadline.

A batch job that fails at midnight can be rerun at eight. A stream that stalls falls further behind every minute.

## The middle ground

Micro-batches every five or fifteen minutes satisfy many people who asked for real time, using the same tools as the nightly run. Incremental models that process only new rows keep the cost flat as history grows.

> Freshness is a requirement with a price tag. Show the tag when someone asks for it.

## How to decide

For each dataset, write the acceptable delay next to the name of the person who needs it and the action they take. Build to that number. Review it in a few months, because needs change in both directions.

When streaming is justified, apply it to that one path and leave the rest alone. A company rarely needs a real-time architecture. It may well need one real-time table, which is a far smaller thing to own.

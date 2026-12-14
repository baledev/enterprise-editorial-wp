---
title: The data warehouse did not die. It moved
topic: data
flags: 
rank: 7
author: tom-becker
tags: Open source, FinOps
excerpt: Open table formats changed where the data lives, not the work of keeping it trustworthy.
alt: A cargo ship moored beside a frozen harbour
---
Every few years the warehouse is declared finished. The current obituary says that open table formats on object storage have replaced it. What actually happened is narrower and more useful: the storage and the query engine came apart.

## What changed

Data can now sit in files you own, described by a format several engines understand. A team can run the dashboard queries on one engine and the model training scans on another without copying anything. That is a real gain, and it loosens the grip of any one vendor.

## What did not

Someone still has to decide what "active customer" means. Someone still has to notice that a column started arriving empty on Tuesday. Access rules, retention, lineage and cost control did not move into the file format with the data.

- Definitions that finance and product both accept.
- Tests that run before a table is published.
- An owner for every dataset people make decisions from.
- A way to delete a person's records when the law requires it.

A lake without these is a folder of files with optimistic names.

## Choosing sensibly

If one engine serves all your needs and the bill is acceptable, moving is a project with no customer. If several teams copy the same data into different systems, open formats remove the copies and the arguments about which one is right.

> The warehouse was never the building. It was the agreement about what the numbers mean.

## A migration that pays

The teams that report good results tend to move one domain at a time, starting with a large and rarely changing one such as event history. They keep the old tables in place until the new ones have matched them for a full reporting cycle. It is slow, and nobody writes a conference talk about it, but the month-end numbers stay the same throughout. That is the only measure most of the business will ever apply.

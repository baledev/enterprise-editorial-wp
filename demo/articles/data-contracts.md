---
title: Data contracts move from slide decks into code review
topic: data
flags: 
rank: 37
author: tom-becker
tags: CI/CD, Open source
excerpt: A schema file and a failing check do more than a shared agreement nobody opens.
alt: A fountain pen resting on paper beside white petals
---
The idea of a data contract is simple: the team that produces a dataset promises its shape and meaning to the teams that consume it. For a while the promise lived in documents. It is now moving into the producer's repository, where a change that breaks it fails the build.

## What a contract holds

- Field names, types and which may be empty.
- What each field means, in a sentence.
- How fresh the data should be.
- Who to contact, and how much notice a change needs.

The meaning is the part a schema registry alone does not capture. A column called `total` that starts including tax is unchanged in type and completely different.

## Where the check runs

The useful place is the pull request of the service that emits the data. A developer renaming a field sees the failure and the list of consumers before merging, not three days later in a message from finance.

## Adoption

Teams that succeed start with the two or three datasets whose breakage has already caused trouble. A mandate to write contracts for every table produces hundreds of files filled with placeholders.

> A contract nobody would be upset to break is documentation.

## The social part

A failing check tells a producer that someone depends on them. It does not settle who does the work when a change is needed. Agree on that separately: how long old fields remain, and who migrates the consumers.

The tooling is now ordinary. The change is that producers can no longer say they did not know, and consumers can no longer depend on things that were never promised.

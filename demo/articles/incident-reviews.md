---
title: Incident reviews that lead to changes, not documents
topic: devops
flags: 
rank: 39
author: sari-wulandari
tags: Observability
excerpt: A review is finished when something in the system is different.
alt: A fire extinguisher cabinet on a tan wall
---
Many organisations write good incident reviews and then file them. The same failure returns a few months later, and someone finds the previous document with its action items still open.

## Keep the meeting about the system

Ask what made the mistake easy, not who made it. A person who typed the wrong command was working with a tool that accepted it. That is the thing to fix, and people describe events honestly only when they are not on trial.

## Write fewer actions

- One action that prevents this failure or limits its damage.
- One that would have detected it sooner.
- An owner with a name and a date for each.

A list of eleven improvements signals that nobody chose. Two that ship are worth more than all of them.

## Protect the time

Actions compete with features and usually lose. Teams that close them reserve capacity in advance, or treat open items from serious incidents as blocking the next release of that service.

> "Be more careful" is not an action. It is the absence of one.

## Follow up

Look at open actions in the same weekly meeting that reviews the roadmap. After three months, ask whether the change did what it was meant to. Sometimes it did not, and it is better to learn that from a discussion than from the next page.

Short incidents and near misses deserve a few paragraphs too. They reveal the same weaknesses at a far lower price, and writing them down is the cheapest training a new on-call engineer will ever receive.

---
title: Your AI budget is an infrastructure budget now
topic: ai
flags: opinion
rank: 10
author: rina-hart
tags: FinOps, LLMOps
excerpt: Treating model spend as a research expense keeps it away from the people who know how to control it.
alt: A calculator, pencil and sticky notes on a desk
---
Many companies still file model spending under innovation. It sits in a budget owned by a small team with a mandate to experiment, reviewed once a quarter and defended with screenshots. That made sense when it paid for prototypes. It makes no sense when it pays for production.

## Experiments do not have uptime

Once a feature ships, its model calls are as much a part of the product as its database. They have latency that customers feel, failure modes that wake people up and costs that rise with use. We already know how to run things like that. We simply have not been asked to.

## What moving it changes

Put the spend under the infrastructure budget and several good habits arrive for free. Every service gets an owner. Costs are tagged per feature. Capacity is planned against a forecast. Changes that double the bill are caught in review, because reviewers have learned to look.

The objection is that process will slow experimentation. It can, if applied to experiments. The line to draw is the one we draw elsewhere: prototypes live in a sandbox with a hard cap, and anything customers depend on follows the rules.

> A budget nobody can break down is a budget nobody can cut safely.

## The uncomfortable part

This also means product managers must hear a price for the features they ask for. A summary on every page is not free, and "the model can just do it" is not an estimate. Engineers should be ready to say that a request costs more than it is worth, with a number to back it up.

Finance teams will not learn tokens, nor should they. They understand cost per customer, per order or per ticket. Translate into those and the conversation becomes ordinary, which is what a maturing technology should want. The companies that manage this will not necessarily spend less. They will know what they are buying.

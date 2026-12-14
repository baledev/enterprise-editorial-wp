---
title: Inference bills are forcing teams to redraw their cloud architecture
topic: ai
flags: featured
rank: 1
author: nadia-kusuma
tags: LLMOps, FinOps
excerpt: Caching, smaller models and regional routing are moving from experiments to the default design. Here is what changes first.
alt: Dense rows of network cabling in a server hall
---
:::tldr
- Inference, not training, is now the largest AI line item for many product teams.
- Caching and model routing usually cut spend before any infrastructure migration.
- Teams that measure cost per request make better trade-offs than teams that watch the monthly total.
:::

A year ago the architecture diagram at Larkfield, a mid-sized logistics software company, had one box labelled "model". Today it has a cache, a router, two hosted models, a small self-run model and a queue for work that can wait until night. Nothing about the product changed. The invoice did.

"We could explain every line of our cloud bill except the fastest growing one," said Ilse Varga, who leads the platform group there. Her team now treats each model call the way it treats a database query: something with a price, a latency budget and an owner.

## Where the money goes

Most of the cost is not exotic. It comes from long system prompts sent with every request, documents pasted in whole when two paragraphs would do, and retries that nobody counts. Teams that log token usage per feature often find that one internal tool, used by a handful of people, costs more than the customer-facing assistant.

The second surprise is idle capacity. Companies that reserved accelerators to control price per token now pay for them through weekends and nights, when traffic drops to a fraction of the peak.

## What teams change first

- Cache answers for repeated questions, and cache the shared prefix of long prompts.
- Route short classification work to a small model and keep the large one for open-ended tasks.
- Move summaries, tagging and reports to batch processing.
- Set a token ceiling per feature, with an alert when it is crossed.

None of these requires a new vendor. Larkfield says caching alone removed about a third of its calls in the first month, though the figure depends heavily on how repetitive a product's traffic is.

## The regional question

Routing by region is the newest and least settled part. Sending a request to a cheaper region saves money but adds latency, and for some customers it breaks a promise about where their data is processed.

> The cheapest region is only cheap if your contract lets you use it.

Varga's team answered with a simple rule: interactive requests stay close to the user, and anything asynchronous can travel. The harder work was writing down which data belongs in which group.

## What comes next

The pattern looks familiar to anyone who lived through the early days of cloud spending. First comes the shock, then dashboards, then architecture. The difference is speed. Model prices and capabilities shift every few months, so a routing decision made in spring may be wrong by autumn. The teams coping best are not the ones with the cleverest design, but the ones that can change it in an afternoon.

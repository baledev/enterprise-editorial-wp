---
title: Build a private model gateway with rate limits
topic: ai
flags: tutorial
rank: 32
author: nadia-kusuma
tags: LLMOps, Zero trust
excerpt: One internal endpoint in front of every model gives you keys, limits and logs in one place.
alt: A green circuit board crowded with components
---
When each service holds its own provider key, nobody can answer who spent what, and revoking one key means finding every copy. A small gateway fixes both.

## What it does

Services call your endpoint with an internal token. The gateway checks the token, applies a limit, forwards the request with the real provider key and records the usage.

## A minimal limiter

A token bucket in Redis is enough to start.

```
def allow(redis, caller, limit=60, window=60):
    key = f"rate:{caller}:{int(time.time() // window)}"
    count = redis.incr(key)
    if count == 1:
        redis.expire(key, window)
    return count <= limit
```

Return status 429 with a `Retry-After` header when it says no, so that well-behaved clients back off.

## Log the right things

- The caller and the feature it serves.
- The model, token counts and latency.
- Whether the answer came from cache.
- Never the raw prompt, unless the owner of the data has agreed.

## Set limits per caller

One global limit lets a runaway batch job starve the customer-facing assistant. Give each service its own bucket and a daily token ceiling, and alert the owner at eighty percent.

## Make it boring

The gateway is now on the path of every request, so it needs the care of any critical service: health checks, more than one instance and a timeout on upstream calls. Decide what happens when Redis is unreachable. Failing open keeps the product running; failing closed protects the budget. Either can be right, but choose it in advance.

Start with one team and one model. Add routing and caching only after the logs show where they would help, because a gateway that tries to be clever on day one is much harder to trust.

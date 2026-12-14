---
title: Edge caching rules that survive logged-in users
topic: cloud
flags: 
rank: 30
author: lina-park
tags: Edge, Observability
excerpt: Decide what is private before deciding what is fast.
alt: Antenna towers on a hilltop under a blue sky
---
Caching at the edge is easy for a site without accounts. Add a login and the fear of serving one person's page to another leads many teams to switch caching off for everyone.

## Split the page

Most of a page is identical for every visitor. The parts that differ are usually a name, a cart and a few buttons. Cache the shared page and fetch the personal parts separately, with responses marked private.

## Be explicit

- Send `private, no-store` on any response containing personal data.
- Give public pages a short browser lifetime and a longer shared one.
- Bypass the cache when a session cookie is present, unless the page is proven identical.
- Never let an unknown query string create a personal cached copy.

Defaults differ between providers, so write the header yourself and do not rely on what the edge guesses.

## Test like an attacker

Sign in as one user, load a page, then request the same address without cookies. Anything personal in the second response is an incident waiting for traffic. Automate that check and run it after every change to caching rules.

> A cache key is a statement about which visitors are the same.

## Invalidation

Short lifetimes with stale-while-revalidate cover most content sites. Purging by tag helps when a correction must appear at once. Whatever you choose, make sure an editor knows how long a mistake can remain visible.

The reward is large. A cached article page survives a traffic spike without touching the application at all, and the logged-in experience loses nothing, because the parts that matter to that person were never cached in the first place.

---
title: Columnar formats get a shared catalog spec, with caveats
topic: data
flags: opinion
rank: 13
author: tom-becker
tags: Open source, PostgreSQL
excerpt: A common way to find tables would end a lot of glue code. The draft leaves permissions for later.
alt: Printed cards filed in a library card catalog drawer
---
A working group of data infrastructure vendors has published a draft specification for table catalogs, the service that tells a query engine which files make up a table. I think it is good news, and I think readers should not celebrate yet.

## Why it matters

Open file formats solved half of the lock-in problem. You can own your data in a public format and still be tied to whoever keeps the list of tables, because every catalog speaks its own dialect. A shared interface would let an engine ask any catalog the same questions.

## What the draft covers

- Creating, listing and renaming tables.
- Committing a new snapshot atomically.
- Reading schema history.
- Basic namespace organisation.

## What it does not

Permissions are marked as future work. So are column masking and audit records. These are not details. They are the part that decides whether a company can actually point two engines at one catalog, or whether each engine keeps its own access rules and they slowly drift apart.

> An open catalog with closed permissions is an open door with a different lock behind it.

## What to do now

Do not wait for the final text to organise your tables. Keep access rules in one place you control, written in a form you can translate. Ask vendors which parts of the draft they implement today, and ask them to show it rather than put it on a slide.

Standards in this field tend to succeed when two competing products can swap places in a real deployment. When someone demonstrates that with this draft, including who is allowed to read what, I will happily write a more cheerful column. Until then the sensible position is interest, not dependence.

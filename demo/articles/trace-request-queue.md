---
title: Trace one request across queue, worker and database
topic: data
flags: tutorial
rank: 33
author: tom-becker
tags: Observability, PostgreSQL
excerpt: The trick is carrying the trace context inside the message, where most setups drop it.
alt: Railway tracks running past a station platform
---
Distributed traces usually look fine until a message queue appears. The web request shows one trace, the worker shows another, and the slow part hides in the gap between them.

## Put the context in the message

When you publish, inject the current context into the message headers.

```
headers = {}
inject(headers)
queue.publish("invoices", payload, headers=headers)
```

In the worker, extract it before starting a span.

```
context = extract(message.headers)
with tracer.start_as_current_span("invoice.process", context=context):
    handle(message)
```

## Measure the waiting

The time a message spends in the queue is invisible unless you record it. Store the publish time in a header and set it as an attribute on the worker span. A trace that shows nine seconds of waiting and one second of work tells a different story from the reverse.

## Add the database

Most drivers have instrumentation that records each statement as a child span. Turn it on, and check that statements are recorded without parameter values, which may contain personal data.

- Name spans after operations, not after identifiers.
- Sample all errors and a share of successes.
- Link batch spans to each message instead of choosing one parent.

## Read the result

Look for the gaps first. White space between spans is time nobody has instrumented: a connection wait, a serialisation step or a retry with a sleep in it. Then look for the same query repeated many times inside one job, a pattern that is obvious on a timeline and nearly impossible to spot in separate logs.

Once one path is traced end to end, copy the small publish and consume helpers into a shared library, so the next queue gets it for free.

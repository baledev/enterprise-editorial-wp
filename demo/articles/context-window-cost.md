---
title: What a context window really costs at scale
topic: ai
flags: 
rank: 21
author: nadia-kusuma
tags: LLMOps, FinOps
excerpt: Long context is useful and billed on every call. The arithmetic is worth doing before launch.
alt: A black vintage typewriter seen from above
---
A larger context window invites a simple design: send everything. The whole manual, the whole conversation, the whole ticket history. It works in the demo and then the traffic arrives.

## The arithmetic

Suppose a request carries 40,000 tokens of documents and the feature handles 50,000 requests a day. That is two billion input tokens daily, before a single word of output. Multiply by your provider's rate and the number tends to end the meeting.

## Where the tokens go

- A system prompt that has grown for months without anyone trimming it.
- Full documents where a few passages would answer the question.
- Conversation history replayed in its entirety on every turn.
- Tool descriptions for tools this request will never use.

## Cheaper habits

Retrieve passages instead of files. Summarise older turns and keep the recent ones verbatim. Load tool descriptions only when a task needs them. Use prompt caching for the part that never changes, and put that part first, since caching works on a shared beginning.

None of this is free. Retrieval can miss the paragraph that mattered, and summaries lose detail. Test quality after each cut, with the same set of questions.

## Latency counts too

More input means a slower first word. Users notice that long before anyone notices the invoice.

> Send what the question needs, not what you happen to have.

## A useful habit

Log the size of each part of the prompt separately. Most teams are surprised by which part is largest, and it is rarely the user's question. Once the breakdown is on a dashboard, the growth of the system prompt becomes visible, and somebody finally asks whether the paragraph about holiday greetings still needs to be there.

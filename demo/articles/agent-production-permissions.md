---
title: Five permissions to audit before giving an agent production access
topic: security
flags: featured
rank: 3
author: mara-ortiz
tags: Zero trust, LLMOps
excerpt: An agent does what its credentials allow, not what its instructions say. Check these five grants first.
alt: A pile of old metal keys and padlocks
---
Teams are wiring agents into deployment tools, ticket queues and databases, often with the credentials that were already at hand. Those credentials were created for a person who reads warnings, hesitates and asks a colleague. An agent does none of that unless something forces it to.

## Start from the credential

Instructions in a prompt are not a security boundary. Anything the token can do, assume it eventually will, whether through a mistake, a misleading document or a deliberate attack hidden in an issue comment.

## The five to check

- Write access to production data. Read replicas cover most investigation work.
- The ability to change its own permissions or create new tokens.
- Network access to the public internet from a host that also holds secrets.
- Deletion rights on backups, snapshots and logs.
- Merge or deploy rights that skip human review.

Each of these is convenient on the day it is granted. Together they let a single bad input turn into an incident that is hard to reconstruct.

## Make the narrow path easy

Short-lived tokens issued per task beat a long-lived key in an environment file. A separate identity for the agent, not borrowed from an engineer, makes the audit log readable afterwards. Where an action cannot be undone, require an approval that happens outside the agent's own context.

> Treat the agent as a new contractor on the first day: useful, fast and not yet trusted with the master key.

## Test the limits

Before launch, give a test agent a task that tempts it to overreach, such as fixing a failing job whose real cause is a missing permission. Watch whether the system stops it. If the only thing that stopped it was politeness in the prompt, the audit is not finished.

Repeat the exercise after every change to the tool list. Permissions accumulate quietly, and the set that was reasonable in the first week rarely survives the third integration unchanged.

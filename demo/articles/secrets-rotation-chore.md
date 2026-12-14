---
title: Stop treating secrets rotation as an annual chore
topic: security
flags: opinion
rank: 12
author: mara-ortiz
tags: Zero trust
excerpt: A rotation you perform once a year is a migration. A rotation you perform every night is a feature.
alt: A brass handle and lock on an old safe door
---
Every security policy has the line. Credentials shall be rotated every twelve months. Every year a ticket appears, somebody discovers that nobody knows where a key is used, and the deadline is extended.

The policy is not too strict. It is far too lenient, and that is why it fails.

## Rare things stay hard

Anything done once a year is done by someone who has forgotten how, against systems that changed since. The risk of breaking production is real, so people postpone it, and the key that should be old at twelve months is old at thirty.

Do it weekly and the work has to be automated. Once automated, frequency costs almost nothing.

## Better: nothing to rotate

Short-lived credentials issued from workload identity remove the chore altogether. A job asks for access, receives a token that expires in minutes and leaves nothing behind to leak. Where a platform supports this, use it and delete the stored key.

For the rest, a few habits help.

- Support two valid keys at once, so replacement never needs downtime.
- Keep a single inventory of where each secret is read.
- Alert when a credential is older than its stated lifetime.
- Practise emergency revocation before you need it.

> If revoking a key scares you, the key already controls you.

## The real cost

Teams say they have no time to build this. They do find time during an incident, when the same work is done at night, under pressure, with customers asking questions. Building it calmly is cheaper.

Start with one credential, the one whose loss would hurt most. Make replacing it boring. Then do the next one. In a year you will still have the policy line about rotation, but it will describe something that happens while everyone is asleep.

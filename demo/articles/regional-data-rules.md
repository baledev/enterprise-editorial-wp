---
title: What the new regional data rules mean for backup copies
topic: cloud
flags: 
rank: 29
author: lina-park
tags: Zero trust
excerpt: Where the second copy lives now matters as much as the first.
alt: A hand-drawn map of streets and land plots
---
Rules requiring certain data to stay within a region have mostly been discussed in terms of primary databases. Backups tend to be configured once, pointed at a distant region for safety and forgotten. Under tighter residency rules, that sensible habit can put a company out of compliance.

This article is general information, not legal advice. Which rules apply depends on where you operate and what you hold.

## Find every copy

- Database snapshots and their cross-region replicas.
- Object storage replication rules.
- Log exports, which often contain personal data.
- Copies held by third-party backup and analytics services.

The last two are the ones teams miss in an inventory.

## Separate distance from jurisdiction

The reason for a remote copy is that one disaster should not destroy both. That needs physical separation, not necessarily another country. Many providers now have two or more regions inside one jurisdiction, which satisfies both aims.

Where only one region exists, separate zones and an isolated account may be the best available answer, and the trade-off should be written down and accepted by someone with the authority to accept it.

## Encryption helps less than hoped

Keeping keys at home while encrypted data sits abroad is sometimes proposed. Whether that counts is a legal question that differs by rule. Do not assume it.

> Know where the bytes are before debating what the law says about them.

## A sensible order

Build the inventory first, then ask counsel specific questions about specific copies. A vague question gets a cautious answer that helps nobody. Finally, add a policy check to your infrastructure code, so that a new bucket replicating to the wrong place is refused at review time and not discovered during an audit.

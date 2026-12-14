---
title: Object storage prices drop again as providers court AI workloads
topic: cloud
flags: 
rank: 24
author: lina-park
tags: FinOps
excerpt: The headline rate fell. Request and retrieval fees deserve a closer look than usual.
alt: Long racks of equipment on warehouse shelving
---
Two cloud providers cut standard object storage rates this month, the second round of reductions this year. Both announcements named training data and model checkpoints as the workloads they want.

## What changed

The per-gigabyte rate for the standard tier fell by low double digits in the cheapest regions. Colder tiers were mostly left alone. Neither company changed what it charges to move data out to the internet.

That last detail matters. Storage is where data arrives and stays; transfer is what it costs to leave.

## Read past the headline

- Request fees, which dominate for millions of small files.
- Retrieval charges on infrequent access tiers.
- Minimum storage periods that bill deleted objects.
- Transfer between the storage region and your compute.

A training run that reads the same small files many times can spend more on requests than on space. Packing files into larger shards is the usual remedy.

## Should you move

A lower rate rarely pays for a migration on its own. Copying a large dataset out of one provider incurs transfer charges that can exceed years of savings, and the work of changing access policies is easy to underestimate.

> Compare the bill you would actually receive, not two price lists.

## What to do this week

Turn on a storage inventory report and find the objects nobody has read in six months. Most accounts hold old build artefacts, abandoned experiments and duplicate exports. A lifecycle rule that deletes or archives them saves more than any announced price cut, and takes an hour to write.

Then check whether incomplete multipart uploads are being cleaned up. They are invisible in the file listing and billed all the same, a small and durable surprise that has outlived many price reductions.

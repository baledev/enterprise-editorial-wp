---
title: Run a restore drill for your backups
topic: data
flags: tutorial
rank: 35
author: tom-becker
tags: PostgreSQL
excerpt: A backup is a hypothesis until you have restored it and counted the rows.
alt: An old video cassette in its open case
---
Green checkmarks on a backup job say that a file was written. They do not say that the file restores, that it contains what you think or that anyone remembers the steps.

## Restore somewhere disposable

Take the latest backup and restore it into a fresh instance with no access from production.

```
$ createdb restore_drill
$ pg_restore --dbname=restore_drill --jobs=4 --exit-on-error latest.dump
```

Time it. That number is your real recovery time, and it is usually longer than the one in the plan.

## Check the contents

A restore that finishes is not a restore that is right.

```
SELECT count(*), max(created_at) FROM orders;
```

Compare the row count with production and look at the newest timestamp. A newest row from last Tuesday means the job has been copying something stale.

## Include the things around the data

- Roles, extensions and configuration.
- The encryption key, stored somewhere that survives the loss of the database.
- Uploaded files that the rows refer to.
- The written steps, followed by someone who did not write them.

## Automate the dull part

A weekly job can restore, run a handful of checks and report the duration. Keep a person involved twice a year, because the automation will not notice that the documentation points to a dashboard that no longer exists.

Delete the restored copy when you finish. It holds real data and deserves the same protection as the original. Then write down what surprised you. The first drill nearly always produces a short list, and each item on it is a problem you were lucky to meet on a quiet afternoon.

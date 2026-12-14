---
title: Set budget alerts that someone will actually read
topic: cloud
flags: tutorial
rank: 36
author: lina-park
tags: FinOps, Observability
excerpt: One monthly total sent to a shared inbox is not an alert. It is a newsletter.
alt: A blue digital alarm clock on a wooden table
---
Most accounts have a budget alert. It fires at ninety percent, goes to a list nobody owns and arrives three weeks after the change that caused it. Here is a better setup.

## Alert per owner

Tag resources by team and service, then create a budget for each tag. An alert that names a team gets a reply. An alert about the whole account gets forwarded.

## Watch the daily rate

A monthly threshold reacts slowly. Compare each day with the same weekday of the previous two weeks and alert on a sharp rise.

```
if today > 1.3 * median(previous_same_weekdays) and today - median > 50:
    notify(owner, service, today, median)
```

The second condition stops a tiny service from paging anyone over a few coins.

## Make the message useful

- The service and the team that owns it.
- Yesterday's cost next to the usual cost.
- The usage type that moved most.
- A link to the deployments of that day.

With those four lines, the reader can often name the cause without opening the billing console.

## Choose the channel

Send it where the team already talks. Reserve paging for rates that would cause real harm overnight, such as a runaway job that multiplies spend every hour.

## Review the noise

After a month, count the alerts and how many led to an action. If most were ignored, raise the threshold or remove the alert. An ignored alert is worse than none, because everyone believes somebody is watching.

Finally, give the person who receives it the permission to act. An engineer who can see a runaway job but cannot stop it will file a ticket, and the meter will keep running while the ticket waits.

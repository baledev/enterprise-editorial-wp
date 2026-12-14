---
title: A two-person team raises a seed round for GPU scheduling
topic: startup
flags: 
rank: 9
author: dewa-putra
tags: LLMOps, FinOps
excerpt: Slotwise says most reserved accelerators sit idle while other teams in the same company wait.
alt: Close-up of chips on a blue circuit board
---
Slotwise, a fictional two-person company, has raised a seed round of 2.1 million dollars for software that shares reserved accelerators between teams. The round was led by Tidewater Ventures.

The founders, Ana Reis and Kofi Mensah, met while running infrastructure at a video company where, as Reis tells it, one group queued for hardware while another group's machines did nothing for days.

## The problem

Companies reserve accelerators to guarantee supply and get a better rate. Reservations are usually made per team, because that is how budgets work. Utilisation then depends on each team's calendar, and calendars do not line up.

Slotwise places jobs on any idle reserved machine and returns it when the owning team needs it. Interrupted jobs resume from their last checkpoint.

## The catch

That last sentence carries a lot of weight. A training job that does not checkpoint loses its work when preempted, and adding checkpointing is real engineering. The founders say their library handles the common frameworks, and acknowledge that custom training loops need changes.

- Jobs must tolerate interruption.
- Data has to be reachable from every pool of machines.
- Finance needs a way to charge borrowed hours back.

The third item is where Mensah says most conversations stall. Nobody wants to lend hardware that appears on their own budget line.

## Competition

Cluster schedulers already do much of this, and cloud providers are adding their own pooling features. Slotwise argues that it is simpler to adopt than the former and works across more than one provider, unlike the latter.

> Our competitor is a shared spreadsheet and a chat channel where people ask who is using node seven.

## What the money is for

The company plans to hire three engineers and to support a second cloud by summer. It says six organisations use the product in test environments, a figure that could not be independently checked. None has yet disclosed savings, and the founders declined to estimate them, which in this corner of the market is almost refreshing.

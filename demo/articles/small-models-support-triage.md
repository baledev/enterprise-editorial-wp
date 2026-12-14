---
title: Small models now handle most support triage, one survey finds
topic: ai
flags: 
rank: 8
author: nadia-kusuma
tags: LLMOps, Edge
excerpt: Routing and tagging tickets rarely needs the largest model. Answering them is another matter.
alt: Black headphones resting on a desk beside a phone
---
Support teams are giving the first pass on incoming tickets to small models, according to a survey of 240 companies published by the fictional research firm Halden Group. Just over half of respondents that use automated triage said a small model does the sorting.

The reason is plain. Deciding whether a message is about billing, a bug or a password is a narrow task with a short answer. It happens thousands of times a day and rewards speed.

## What triage covers

The survey separates triage from replying. Triage means assigning a category, a priority and a queue, and spotting messages that need a person immediately. Writing the answer still goes to larger models or to staff in most organisations.

## Where small models struggle

- Messages that raise two problems at once.
- Sarcasm and understatement, especially from frustrated customers.
- Languages with little training data in the chosen model.
- New products whose names appeared after the model was trained.

Several respondents handle this with a confidence threshold: anything uncertain is passed up to a larger model or a human. The cost of that second look is small if only a fraction of tickets need it.

## Measuring quality

The most common mistake, the report argues, is judging triage by overall accuracy. A system can be right 95 percent of the time and still send every outage report to the slow queue.

> Count the errors that hurt, not the errors.

Teams that do this well keep a hand-labelled set of difficult tickets and run it before any change to the model or the prompt. It takes a few days to build and is updated whenever something slips through.

## The staffing question

Few respondents said triage automation reduced headcount. More said agents spend less time forwarding tickets and more time on the ones that needed judgement. Whether that holds as models improve is something the survey cannot answer, and its authors do not pretend otherwise.

As with any survey of adopters, the sample leans toward companies that were already comfortable with automation. Treat the percentages as a direction rather than a census.

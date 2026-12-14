---
title: Evaluation suites are becoming part of the release pipeline
topic: ai
flags: 
rank: 19
author: nadia-kusuma
tags: LLMOps, CI/CD
excerpt: Teams now block a deploy when answer quality drops, the same way they do for failing tests.
alt: Yellow measuring tapes laid side by side
---
A prompt change looks harmless in a diff. It is three words. It can also quietly make a support assistant refuse refunds it used to explain, and nothing in a conventional test run will notice.

That gap is why more teams now run an evaluation suite before release: a fixed set of inputs, scored automatically, with a threshold that stops the deployment.

## What goes in the set

The useful examples are not invented at a desk. They come from real failures: the question that was answered confidently and wrongly, the request in a second language, the user who tried to talk the assistant into something.

Most teams start with fifty to two hundred cases. Larger sets exist, but a small one that people trust is worth more than a large one they ignore.

## How scoring works

- Exact checks where the answer has one right form, such as a date or a category.
- Rules that forbid specific content, such as another customer's data.
- A second model that grades tone and completeness against a rubric.
- Human review of a sample, to check that the grader still agrees with people.

The last step matters. A grading model has its own blind spots, and a score that rises while users complain more is a broken instrument.

## The threshold problem

Model output varies between runs, so a single score bounces. Teams deal with this by running each case several times and comparing against the current production version instead of a fixed number.

> The question is not whether it scored 87. It is whether it got worse.

## Cost and speed

Running a few hundred cases through a large model on every commit adds up. Common practice is a small fast set on each change and the full set before release, much like the split between unit and integration tests.

The discipline is familiar even if the material is new. A team that would never ship code without tests is learning that a sentence in a prompt is code too.

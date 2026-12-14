---
title: A leaked build token exposed private container images for six days
topic: security
flags: 
rank: 5
author: mara-ortiz
tags: CI/CD, Supply chain
excerpt: The token was printed by a debugging line that survived review. Access logs show what was, and was not, pulled.
alt: Rusty padlocks fastened to a heavy chain
---
A registry token belonging to the fictional hosting company Quillstone appeared in a public build log for six days last month, the company said in a post-incident report. The token could read every private image in the organisation's registry.

The cause was ordinary. An engineer chasing a failing build added a line that dumped the environment. The secret masking in the build system caught the variable as stored, but not the base64 form that a later step produced from it.

## The timeline

The debugging change merged on a Monday. An outside researcher reported the exposed value the following Sunday. Quillstone says it revoked the token within 40 minutes of reading the message, then spent two days reviewing registry access logs.

Those logs showed pulls from two unfamiliar addresses. Both fetched base images that contain no customer data, according to the company, though it has asked customers to rotate any credential they had baked into an image of their own.

## What went wrong

- The token was long-lived and had not been rotated in eleven months.
- It granted organisation-wide read access when the job needed one repository.
- Build logs for public repositories were readable by anyone.
- No alert fired on pulls from new networks.

## Fixes underway

The company is replacing stored tokens with identity federation, so each job receives a credential that expires when it ends. Debug output from builds now runs through a second scanner, and logs are private by default.

> We relied on masking to protect a secret that should not have been there to mask.

## A lesson beyond one company

Secret masking is a helpful last line, not a control. Encoding, splitting or reformatting a value is enough to slip past it, and build scripts do all three routinely. The durable protection is a credential that is worth little: narrow in scope, short in life and tied to one job.

If you run public pipelines, searching your own logs for encoded forms of your secrets is an unglamorous afternoon that is worth spending before somebody else does it for you.

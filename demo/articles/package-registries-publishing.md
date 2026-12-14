---
title: Package registries tighten publishing rules after a wave of hijacked accounts
topic: security
flags: 
rank: 25
author: mara-ortiz
tags: Supply chain, Open source, CI/CD
excerpt: Short-lived tokens and required second factors will change how release scripts authenticate.
alt: An open cardboard shipping box with a printed label
---
Several public package registries have announced stricter publishing rules following a series of account takeovers that pushed malicious versions of otherwise ordinary libraries. The changes arrive over the next six months.

## What is changing

Maintainers of widely downloaded packages will need a second factor. Long-lived publishing tokens are being phased out in favour of tokens issued to a specific build pipeline. Some registries will also hold new versions from a recently changed account for a short period before they become installable.

## Who is affected

Anyone who publishes from a script with a saved token, which describes a large share of small projects. The script will stop working on the cut-off date.

- Move publishing into CI with trusted publishing where offered.
- Remove stored tokens once the new path works.
- Turn on the second factor for every maintainer.
- Check who still has rights and remove those who left.

## Maintainers push back

The rules add work for volunteers, and some have said so plainly. Trusted publishing assumes a supported CI service, which excludes people who release from their own machine or a self-hosted system.

> Security that only fits one workflow moves the risk to whoever cannot follow it.

Registry operators say more providers will be supported and that a manual path with a second factor will remain.

## For everyone who installs

Publishing rules reduce one risk. They do nothing about a maintainer who ships something harmful on purpose, or a legitimate package with a flaw. Pin versions, commit lock files and do not upgrade within minutes of a release unless you have a reason. A few days of patience would have spared many teams in the recent incidents, at no cost to anyone.

---
title: Passkeys for internal tools, step by step
topic: security
flags: featured
rank: 16
author: mara-ortiz
tags: Zero trust
excerpt: Admin panels are a good first target: few users, high value and a captive audience.
alt: Modifier keys on a laptop keyboard
---
Public sign-up flows are a hard place to begin with passkeys. You do not control the devices, and a locked-out customer is expensive. Internal tools are the opposite. You know who uses them, you know their hardware and you can walk over to help.

## Choose one tool

Pick the admin panel or deployment dashboard with the most power and the fewest users. If it already sits behind single sign-on, the work may be a setting in your identity provider and not code at all.

## Roll out in order

- Let people enrol a passkey while passwords still work.
- Require two enrolled authenticators per person, so a lost laptop is not a crisis.
- Turn on passkey-required for the pilot group.
- Remove password sign-in once everyone has enrolled.

The second step is the one teams skip and regret.

## Recovery is the design

A strong front door with a weak recovery process is a weak front door. If anyone can reset access with a friendly message to the help desk, an attacker can too. Require a second person to approve recovery, verified through a channel the requester did not choose.

> The security of a login is the security of its easiest way around.

## What can go wrong

Some older command-line tools cannot perform the browser step. Give them short-lived tokens issued after a browser sign-in, not a permanent password kept for compatibility. Shared accounts also have to go, since a passkey belongs to a person.

## Is it worth it

Phishing a password and a one-time code is a well-rehearsed attack. A passkey is bound to the site it was created for, so a convincing copy of your login page receives nothing useful. For a panel that can delete production, that property alone justifies an afternoon of enrolment and the mild grumbling that comes with it.

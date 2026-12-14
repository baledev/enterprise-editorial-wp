---
title: Sign container images in your CI pipeline
topic: devops
flags: tutorial
rank: 34
author: sari-wulandari
tags: CI/CD, Supply chain
excerpt: Signing takes two steps. Verifying at deploy time is what makes it mean something.
alt: A sealed cardboard parcel on a wooden table
---
A signature answers one question: did this image come from our pipeline? Without it, anyone who can push to your registry can put code into production.

## Sign after pushing

Keyless signing uses the identity of the pipeline job, so there is no private key to store. Sign the digest, never a tag, because tags can be moved.

```
$ DIGEST=$(crane digest registry.example.com/app:1.4.0)
$ cosign sign --yes registry.example.com/app@$DIGEST
```

The job needs permission to request an identity token. In most CI systems that is one line in the workflow file.

## Verify before running

A signature nobody checks is decoration. Verify in the deploy job, or better, with an admission policy in the cluster.

```
$ cosign verify registry.example.com/app@$DIGEST \
    --certificate-identity-regexp '^https://ci.example.com/acme/app/' \
    --certificate-oidc-issuer https://ci.example.com
```

Be strict about the identity. Accepting any valid signature accepts signatures from anyone.

## Roll it out gently

- Sign everything for two weeks before enforcing anything.
- Run the policy in warn mode and list what would be blocked.
- Decide how third-party images are handled.
- Document the break-glass path, and alert when it is used.

## What it does not cover

Signing proves origin, not safety. A pipeline that builds a vulnerable dependency will sign it faithfully. Pair signatures with dependency scanning, and protect the pipeline definition itself with required review, since whoever edits it can sign whatever they like.

The first run usually turns up an image nobody knew was built by hand on a laptop. Finding it is worth the exercise on its own.

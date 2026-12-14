---
title: Put preview environments to sleep and cut the idle bill
topic: devops
flags: tutorial
rank: 31
author: sari-wulandari
tags: Kubernetes, FinOps
excerpt: A scheduled job that scales previews to zero at night is about twenty lines of work.
alt: Blurred city lights at night
---
Preview environments are used during working hours and paid for around the clock. Scaling them to zero in the evening is one of the few savings that needs no negotiation.

## Create the job

The job below runs on weekday evenings and scales every deployment in one namespace.

```
# scale a preview environment to zero at night
$ kubectl create cronjob sleep-preview \
    --image=bitnami/kubectl --schedule="0 20 * * 1-5" \
    -- kubectl scale deploy --all --replicas=0 -n preview
```

## Give it permission

The pod needs a service account that may scale deployments in that namespace and nothing else. Use a Role, not a ClusterRole.

```
$ kubectl create serviceaccount sleeper -n preview
$ kubectl create role sleeper -n preview \
    --verb=get,list,patch --resource=deployments,deployments/scale
$ kubectl create rolebinding sleeper -n preview \
    --role=sleeper --serviceaccount=preview:sleeper
```

Then set `serviceAccountName: sleeper` in the job template.

## Wake them up

A second job with `--replicas=1` in the morning is the simple option. If your previews need different replica counts, store the original number in an annotation before scaling down and read it back.

- Leave stateful sets alone until you have tested restoring them.
- Check that the schedule uses the time zone you expect.
- Offer a button or chat command to wake one early.

## Check the saving

Scaling pods to zero only saves money if nodes are removed as well, so confirm that the cluster autoscaler actually shrinks the pool overnight. Compare node hours for a week before and after. If nothing moved, look for a pod that keeps each node busy, often a log collector or a forgotten test database.

The whole change fits in one pull request, and the worst failure is mild: somebody working late finds their preview asleep and has to wake it.

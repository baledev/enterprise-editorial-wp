---
title: On-device models get good enough for offline field apps
topic: ai
flags: 
rank: 20
author: nadia-kusuma
tags: Edge, LLMOps
excerpt: Inspectors and technicians work where the signal drops. A model on the phone does not care.
alt: Hands holding a tablet over printed charts
---
A technician inside a concrete plant room has no signal. Until recently that meant typing notes and waiting. Small models that run on a phone now let the app turn a spoken description into a structured report on the spot.

The fictional inspection company Fernwell has rolled this out to 80 field staff. It is a modest use and a good illustration of where local models fit.

## What runs on the phone

The app transcribes speech, fills a form from the transcript and suggests a severity level. The inspector confirms or corrects each field. Photos are stored and analysed later, once the device reconnects.

## The limits

- Older phones drain their battery and slow down when warm.
- A model of a few gigabytes is a large update over mobile data.
- Updating behaviour means shipping a new model to every device.
- Accuracy drops for trade jargon the model never saw.

Fernwell handled the last point with a glossary applied after transcription, a simple fix that did more than any change to the model.

## Privacy, with a caveat

Keeping audio on the device is a selling point. It holds only if the app does not quietly upload it later, and if the files are deleted after use. Local processing is a capability, not a guarantee.

> Offline first is a design choice. The model is just the newest thing that has to work that way.

## Should you

If your users are usually connected, a hosted model will be better and easier to update. If they regularly lose signal, or if the data may not leave the device, the trade is now worth testing. Try it on the oldest phone your staff actually carry, not on the one in the developer's pocket, and let a full shift pass before judging the battery.

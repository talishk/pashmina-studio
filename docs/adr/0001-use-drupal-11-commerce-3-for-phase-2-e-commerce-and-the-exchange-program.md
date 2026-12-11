# 0001. Use Drupal 11 + Commerce 3 for Phase 2 e-commerce and the Exchange Program

- **Status:** Accepted
- **Date:** 2026-12-11
- **Deciders:** Lead architect (project owner)

## Context
Phase 1 is a static boutique landing page. Phase 2 must sell high-value, mostly
one-of-a-kind pieces (₹30k–₹2L+) to Indian and international buyers, and run the
**Exchange Program**: wear up to 6 months → return → inspection → 70% store credit,
redeemable within 12 months. Its domain is a workflow plus a ledger, not a returns
feature:

- An exchange case with its own lifecycle (requested → in transit → received →
  inspected → approved/rejected → credited), inspection notes and photos.
- A store-credit ledger with expiry, partial redemption and balances.
- Per-tier eligibility (GI-tagged shawls; stoles possibly not).
- Returned pieces may be resold as pre-loved, keeping their provenance.
- Per-piece provenance (QR, artisan, GI certificate) as public pages.

Constraints: small team with deep Drupal expertise; low order volume, high order
value; INR (Razorpay) and international (Stripe) payments; GST treatment of the
70% credit (credit note vs second-hand buyback) is still to be confirmed.

Alternatives considered:
- **Shopify:** native store credit and returns, low TCO, self-operable. But
  Shopify Payments is unavailable in India (extra fee on third-party gateways),
  inspection and approval end up as tags and apps, and buyback/resale history
  is awkward to model.
- **Hybrid** (Drupal content + Shopify checkout): two systems and sync overhead
  for no gain at this volume.
- **Headless frontend:** no requirement justifies it.

## Decision
We will build Phase 2 on **Drupal 11 + Commerce 3** (`drupal/recommended-project`
+ `drupal/commerce:^3.4`), with a coupled custom theme ported from the Phase 1
design (SDC + GSAP/Lenis). Commerce Kickstart (now 5.x, recipe-based) was not
used: its demo theme and config would be removed anyway.

- One product variation per physical piece (SKU = GI label/QR ID); no stock module.
- Custom entities: `piece` (provenance), `exchange_case` (`state_machine`
  workflow), `store_credit` ledger. Reminders and expiry go through the Queue API.
- Payments: Stripe via `commerce_stripe`. Razorpay via contrib if it has a
  maintained Drupal 11 release, otherwise a small custom offsite gateway.
- Delivery is phased: 2a catalogue, provenance and checkout; 2b exchange and
  credit (after the GST decision); 2c pre-loved resale.

## Consequences
- **Easier:** modelling the exchange, credit and provenance domain exactly;
  storytelling content and provenance pages in one system; full data ownership;
  config-as-code deployments.
- **Harder:** the exchange case, credit ledger and redemption are custom code we
  own, test and maintain. We carry hosting, security updates and PCI-adjacent
  care ourselves. The client cannot self-run the store without a retainer.
- **Risks / follow-ups:**
  - Verify Drupal 11 readiness and maintenance of `commerce_razorpay`,
    `commerce_giftcard` and any RMA module before depending on them.
  - Get the accountant's ruling on GST: it decides whether store credit is
    modelled as an order adjustment (credit note) or a payment instrument
    (buyback, margin scheme). This blocks Phase 2b.
  - Follow-up ADRs: store-credit modelling; hosting platform; Razorpay
    integration approach.

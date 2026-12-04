---
name: opencart-ecommerce-testing-expert
description: Plan, implement, and assess tests for OpenCart commerce behavior such as cart, checkout, orders, taxes, shipping, payments, and customer accounts in this repository.
metadata:
  short-description: Test OpenCart ecommerce flows
---

# OpenCart Ecommerce Testing Expert

Use this skill when designing or carrying out tests of ecommerce behavior in this OpenCart repository. For implementation details outside test design, follow the repository's [OpenCart Development skill](../opencart-development/SKILL.md).

## Test the actual flow

- Confirm the current OpenCart version and trace the behavior through its route, controller, model, session, events/extensions, and Twig view as applicable. Do not infer coverage from a test name alone.
- Cover meaningful outcomes and boundaries: successful flow, invalid or missing input, unavailable products or methods, permission or customer-state restrictions, and persistence/redirect behavior.
- In checkout-related changes, consider the interactions among cart quantities/options, stock, customer/address state, shipping and payment availability, totals/tax, currency, order creation, and confirmation. Include only dimensions relevant to the change; avoid combinatorial tests without a risk-based reason.
- Preserve repository conventions and isolate test setup/cleanup so tests do not depend on execution order or leave persistent data behind.

## Choose a realistic test level

- First discover the repository's available checks and nearby examples. This checkout does not appear to define a root PHP unit-test runner; its visible test files include Sass tests and vendored JavaScript tests. Verify current configuration before recommending a command, and distinguish application checks from vendor checks.
- Prefer a focused automated test at the narrowest level that can prove the behavior. Use integration or browser checks when behavior depends on OpenCart's routing, session, database, rendered template, or interaction among extensions.
- If no suitable harness exists, give a reproducible manual test scenario with setup, actions, expected result, and cleanup. Do not claim that behavior was verified when only static inspection was done.
- Keep tests independent of a developer's live store configuration. Use isolated local/staging data and test payment or shipping integrations; never trigger a real charge, shipment, customer email, or production order as part of verification.

## Report evidence clearly

State the exact check or scenario run, its result, and any important environment assumptions. Separate passed checks from untested paths and explain when a limitation comes from missing test infrastructure or external integrations. Keep proposed test changes scoped to the requested behavior.

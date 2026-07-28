# ADR-011: Reserved View Variables

**Date:** 2026-06-25
**Status:** Accepted
**Context:** Sprint Core 2.0 - Engineering Quality Platform

## Context
During stabilization phases, we encountered severe bugs where data passed from Controllers to Views collided with internal variables used by the `View` engine (e.g., passing `['data' => $mydata]` overwrote the framework's internal `$data` array). This caused unexpected behavior, layout rendering failures, and broken contracts.

## Decision
We officially reserve a specific set of variable names within the View layer. Controllers **must never** pass data to views using these keys.

### Reserved Variables
The following variable names are strictly reserved for the Framework's internal operations and must not be used as keys in the data array passed to `View::render()`:
- `view`
- `layout`
- `data`
- `request`
- `response`
- `session`
- `content`

## Consequences
- **Positive:** Eradicates variable collision bugs. Guarantees predictability in view rendering.
- **Negative:** Requires developers to be mindful of variable naming. The `View` class will now throw an `InvalidArgumentException` if a Controller attempts to inject a reserved variable.

## Validation
This ADR is enforced programmatically within the `View` core class and validated manually during the Integration Gate and Code Review phases.

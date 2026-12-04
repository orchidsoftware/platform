---
name: orchid-pr-evidence
description: Check the practical value of proposed or existing Orchid Platform pull requests. Use when preparing or auditing a draft, proposing a speculative bug fix, or selecting the next Soda rule.
---

# Orchid PR evidence

Before opening or updating a draft, establish the affected workflow and the consequence for an Orchid user or integrator. Use the user's acceptance criteria for a requested feature. Treat a requested PR count as a way to track progress.

## Establish the scenario

- Start at the current `master` and trace the normal entry point through the code that owns the behavior. Use an issue that describes the same scenario, a real caller, or a supported public contract with a concrete consequence. Check that older reports still apply.
- Distinguish an ordinary value from a manufactured fixture. Zero is a routine range bound and filter value. A field whose entire name is `"0"` needs evidence of a real consumer. An explicitly empty `sandbox` attribute is consequential because the browser applies sandbox restrictions when it is present.
- Check the source of the state before adding recovery logic. For example, a test that deletes an attachment directly from storage proves that the file can be missing. It leaves open how Orchid reached that state and whether a storage lookup belongs on every duplicate upload.

## Verify behavior on both revisions

- Record both SHAs and exercise the same supported scenario on each. Check that the base fails for the reported reason and the patch passes. Use framework inputs as the framework sends them. An Octane `RequestReceived` listener receives an event object with its payload.
- Use fresh compiled Blade views when switching revisions. If markup drives a JavaScript selector or changes how a browser submits a form, verify the interaction in Dusk with the assets from the revision under test. Record when a setup error, stale asset, or flaky test prevents proving the change.
- When the patch changes a public contract, test existing consumers as well as the new behavior. Pay particular attention to default DOM IDs, requests from open tabs after deployment, stored data, and new I/O on common code paths.
- For a Soda rule, verify that it catches a relevant defect or redundant code and accepts meaningful names, framework hooks, and public extension points. Choose the rule for its signal, with zero project diagnostics treated as a compatibility check.

## Decide and act

- Keep or improve a draft when the scenario holds and a small change fixes the cause. Prefer the existing Laravel or Orchid API. Keep public behavior clear with named operations instead of new boolean mode flags.
- Weigh the demonstrated impact against what the patch adds to ordinary calls and future maintenance. An override, mutable state, or remote lookup needs an affected consumer or a substantial consequence, even when the edge is reproducible.
- Defer a draft when the benefit depends on a contrived input, an unsupported setup, or a rule that mainly changes presentation. Close a low-value draft when the user has authorized closure. Leave its branch available unless the user also requests deletion.
- In the review or PR description, record the affected workflow, what happened before and after, and any compatibility check that mattered. For a batch, give each draft its own decision and reason. A review request authorizes reporting findings. Apply repository changes and publish or close PRs within the user's authorized scope.

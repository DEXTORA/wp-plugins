# 0003. Updates only through wordpress.org SVN

- Status: Accepted
- Date: 2026-12-14
- Decided by: owner

## Context

wordpress.org guideline 8 forbids plugin updates or add-ons from servers other than wordpress.org [S1].

## Decision

- All releases go to the wordpress.org SVN repository of each plugin through the CI deploy job (10up action-wordpress-plugin-deploy) [S6].
- No own update server, no license server, no update checks to DEXTORA servers.
- GitHub releases carry the same zip, checksums and provenance for verification only.

## Consequences

- SVN is a release repository: deploy only tagged releases; readme-only updates for "Tested up to" [S1].
- Deploy needs the owner's approval in the GitHub environment `wordpress-org` (SECURITY.md G3).

## Sources

S1, S6 in [../SOURCES.md](../SOURCES.md).

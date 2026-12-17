# Change history

## 0.8.51 — mail transfer progress, 2026-12-17

- Lock the page with a visible progress message while a confirmed mail transfer or assignment is running.
- Prevent repeated confirmations and accidental dialog dismissal during the request.
- Release the page when processing finishes or reports an error, preserving entered values after a failed request.
- Not a signed App Store release.

## 0.8.50 — remove unsent mail, 2026-12-15

- Show scheduled messages as `terminiert` using the authoritative dispatch state.
- Allow senders with deletion permission to remove a wholly unsent dispatch, including its message files, previews, receipts, favorites and collection references.
- Protect messages that are being submitted, already submitted or have an uncertain outcome; retain partly sent groups together.
- Exclude delivery during deletion and allow interrupted file cleanup to be resumed safely.
- Not a signed App Store release.

## 0.8.49 — mail composer layout and priority, 2026-12-15

- Order the composer as sender, recipients, subject, message, text block, attachments and sending options; place contact groups below the To field.
- Collapse the optional sending date behind a clickable triangle and line, while keeping any selected date visible when collapsed.
- Add Normal, High and Low priority beside scheduling and retain it in immediate, scheduled and group messages.
- Not a signed App Store release.

## 0.8.48 — fixed scheduling boundaries, 2026-12-14

- Use the same five-minute eligibility boundary for the dedicated scheduler, Nextcloud cron and manual processing requests.
- A message planned for 10:27 becomes eligible at 10:30, even when general background jobs run between fixed timer ticks.
- Not a signed App Store release.

## 0.8.47 — scheduled outgoing mail, 2026-12-14

- Optionally choose a future date and minute for new mail, replies, forwards and group dispatches.
- Store the message and attachments before delivery, and process due or overdue messages without an active browser session.
- Show the scheduled time and allow the sender to withdraw a planned dispatch before processing starts.
- Provide a dedicated `occ team4all:mail-dispatch` command for a five-minute server scheduler, alongside the Nextcloud background job.
- Preserve Cc/Bcc envelopes, group isolation and protection against repeated or ambiguous delivery attempts.
- Not a signed App Store release.

## 0.8.46 — mail formatting, 2026-12-12

- Preserve paragraph spacing, headings, bold and italic text when pasting formatted content into the mail editor.
- Keep paragraph spacing in sent and archived mail, including replies and forwards.
- Preserve plain-text paste, selection replacement and undo; remove foreign page layout attributes.
- Not a signed App Store release.

## 0.8.45 — layout fix, 2026-12-12

- Keep Team4All contact groups inside the scrolling contact-field grid so controls cannot overlap address or other contact fields.
- Wrap long group names within narrow contact panels.
- Not a signed App Store release.

## 0.8.44 — source update, 2026-12-12

- Add Team4All-owned contact groups, multiple memberships and group recipient chips.
- Expand group mail into separate, single-recipient messages with a reviewed address snapshot and duplicate-contact suppression.
- Archive delivery evidence alongside mail, continue prepared dispatches through background jobs, and retry definite failures without repeating ambiguous deliveries.
- Keep group membership independent of CardDAV categories.
- Not a signed App Store release.

## 0.8.43 — preparation candidate, 2026-12-11

- Show recipient suggestions only after a non-whitespace character is entered, including each additional recipient. Empty fields no longer trigger searches.
- Not a signed App Store release.

## 0.8.42 — preparation candidate, 2026-12-11

- Keep mail drafts open after backdrop clicks. Confirm discarding edited drafts on Cancel/Escape and warn before leaving the page.
- Search accessible Team4All contact names and email addresses in To, CC and BCC, with keyboard selection, multiple recipients and separated dropdown entries.
- Load additional matches on demand and ignore stale search responses.
- Not a signed App Store release.

## 0.8.41 — preparation candidate, 2026-12-11

- Resolve an assigned contact outside the loaded list by UID in a single request, avoiding slow traversal through contact pages.
- Preserve address-book access checks, Team4All membership and the regular team/document context.
- Not a signed App Store release.

## 0.8.40 — preparation candidate, 2026-12-11

- After assigning an IMAP or archived email, open the primary contact across the contact, document, mail and note panels, using the same selection behavior as a contact click.
- Preserve team context for contacts selected through dialog search or loaded from later contact pages.
- Keep the previous selection when assignment is cancelled or saving fails.
- Not a signed App Store release.

## 0.8.39 — preparation candidate, 2026-12-07

- Harden local authorization and signed-policy validation.
- Replace two private Nextcloud Core references with public API equivalents.
- Prepare confidential security reporting and update qualification notes.
- Not a signed App Store release.

## 0.8.38 — preparation snapshot (2026-12-06)

- Transparent matching white/black app symbols with stronger small-size geometry.
- Nextcloud-generated themed favicon and normal asset URLs; removed the JavaScript favicon override.
- Settings use the black symbol; action icons use Core assets and theme-aware foregrounds.
- Removed a deployment-specific default URL from the optional external policy settings.
- Updated product metadata and declared Nextcloud range to 32–35; see the narrower actual verification in REQUIREMENTS.md.
- Added user/admin documentation and reproducible source inventory.

This is not a public release announcement.

## Earlier development milestones

0.8.37 adjusted note editor width. 0.8.36 placed images within note text; 0.8.35 improved image overlays; 0.8.34 introduced stored note images. 0.8.33 refined mail formatting; 0.8.32 handled inline images in replies/forwards; 0.8.31 added favourites. These are development history entries, not claims of past App Store releases.

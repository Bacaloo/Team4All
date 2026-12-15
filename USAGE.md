# Using Team4All

The interface is currently mainly German. Team4All links information around contacts; the source applications continue to own their normal data and permissions.

| Area | Available behaviour | Boundaries |
| --- | --- | --- |
| Contacts | Company/contact groups, leaders, search/filter, shared extra fields and notes | Reads permitted own/shared CardDAV books. Standard fields remain in CardDAV. Shared metadata does not grant address-book access. |
| Documents | Associate files with contacts, view assigned/unassigned documents, favourites, templates and imports | Depends on Team folders/file permissions. Opening uses Nextcloud's configured file/editor handling. |
| Office | Fill template placeholders and prepare converted PDFs | PDF conversion directly uses ONLYOFFICE; see requirements. No Collabora promise. |
| Mail | Per-user IMAP/SMTP accounts, contact/mail references, archive, reply/forward and embedded images | Account connectivity and permissions required. Remote images are not automatically fetched as trusted inline attachments. |
| Notes | Contact notes and stored images with scaled preview | GD required; permissions are rechecked. |
| Collection basket | Collect eligible contacts/documents/mail and prepare output | PDF/image conversion depends on additional components. It is not a general Office implementation. |
| Favourites | Shared markers for eligible documents and mail | Markers do not make inaccessible source content visible. |
| Calendar, Tasks, Talk | Continue using the separate Nextcloud applications | No integrated Team4All calendar/task/chat module in this version. Calendar and Tasks are nevertheless in the current required-app gate. |

Begin by selecting a contact or group. Use the document/mail areas to inspect associated information and explicitly assign unassigned items. Review access before sharing address books or changing group memberships. Team4All-specific administration permissions control actions such as document assignment, deletion and restoration.

For templates, place source documents in `Team4All/Dokumente/Vorlagen`. Available placeholder handling includes DOCX/XLSX archives. The `{{brieftrenner}}` placeholder produces `[[NeuerBrief]]`; postal control text must remain real document text, not an image, shape or WordArt. A real export/print check is required for postal delivery workflows; successful editing alone is insufficient.

Automated regressions cover selected permission, reference, template, mail, favourite and note-image behaviour. They do not prove every production workflow. Automatic OCR assignment, migration review and third-party app integrations have configuration-specific limitations. A missing required app currently blocks the main page; a complete degraded mode is not implemented.

## Team4All contact groups

Use **Team4All-Gruppen** to create a named group and manage its contacts. A contact can belong to several groups through the separate **Team4All-Gruppen** field. These assignments are stored by Team4All and do not modify Contacts-app categories. Group editing requires contact-edit permission.

Choose **Mail an diese Gruppe schreiben**, or add groups in the mail composer's To area. Before submitting, review the exact contacts and selected addresses. Team4All chooses one valid address per contact and removes duplicate contacts across groups. Contacts without an address are listed as skipped. Distinct contacts sharing an address remain separate and are highlighted. Inaccessible members must be resolved before sending. The first version supports up to 500 recipients per dispatch, identical text and attachments, and no per-contact salutation expansion. Additional recipients belong in To; Cc/Bcc are disabled for group dispatches.

Each generated message has exactly one envelope recipient and one To address, with its own Message-ID. Recipient lists are not attached or placed in additional headers. The composer displays the selected group names; recipients receive their individual message.

Open **Versandnachweise**, or the receipt button beside an archived group message, to see historical recipient names, addresses, timestamps and outcomes. The latest 100 visible dispatches appear in the general list. The archive stores a summary and individual EML files, plus internal `.versand.txt` and `.versand.json` receipts. Individual receipts point to the full summary receipt. These files inherit the mail folder's existing file permissions. They are never sent as attachments. Group renaming, membership changes and deletion do not rewrite old recipient snapshots.

Prepared dispatches continue through Nextcloud background jobs after the browser is closed. Configure background jobs and a working sender SMTP account. “An Mailserver übergeben” means SMTP acceptance, not proof of inbox delivery. The sender can explicitly retry definite failures. Ambiguous outcomes after a connection loss or interrupted worker are not automatically repeated. Individual archive deletion remains blocked for group messages to preserve their connected evidence. A wholly unsent dispatch can be removed as one operation; see below.


## Scheduled mail

At the bottom of the mail composer, click the triangle or horizontal line under **Versandtermin** to expand the optional date and time field. It accepts a future date and time to the minute. Collapsing the field keeps the chosen date visible and does not clear it. The displayed timezone is the browser's timezone. Leave it empty for immediate delivery; otherwise choose **Versand planen und archivieren**. This applies to new messages, replies, forwards and contact-group dispatches.

The message, recipients and attachments are archived when the plan is saved. Delivery does not require the sender to stay logged in. In **Versandnachweise**, check the planned time and status or choose **Geplanten Versand zurücknehmen** before processing begins. The archived copy remains available. Changing the original attachment later does not change the stored message.

Administrators must configure server-side background processing. The Nextcloud job checks eligible work with a 300-second interval. For a fixed five-minute cadence independent of the general job queue, schedule `php occ team4all:mail-dispatch` as the Nextcloud web-service user at minutes 00, 05, 10 and so on. The command processes all due and overdue dispatches; duplicate workers share the same database claims. For example, a chosen time of 10:27 is handled by the next run at 10:30. Server downtime delays delivery until processing resumes.

The sender must remain enabled and retain permission to send using the configured SMTP account. Delivery errors and ambiguous outcomes appear in the receipt. Ambiguous submissions are not retried automatically. Sent or partly sent group dispatches retain their connected archive evidence. Individual group messages cannot be removed separately.

The **Dringlichkeit** selector beside scheduling offers **Normal** (default), **Hoch** and **Niedrig**. This marks the priority of immediate, scheduled and group messages; the receiving mail application controls how it displays that priority. Priority does not change the sending date. A new draft starts with normal priority and an empty, collapsed schedule.


## Deleting unsent mail

Scheduled messages appear as **terminiert** in the mail list. The sender, with document deletion permission, can use **löschen** in that list or **Unversendete Mail vollständig löschen** in the message or dispatch dialog. Confirming removes the whole unsent dispatch, including any individual group messages, stored attachments within the mail, PDF previews and internal receipts. Associated favorites and collection references are removed too.

This also applies to withdrawn plans and definite failures. Deletion is blocked while processing is active, after any message has been submitted, or when an SMTP outcome is uncertain. The server checks again when deletion is requested. If file cleanup is interrupted, delivery stays stopped and deletion can be retried. Separately saved source attachments, independent exports and backups are unaffected; Nextcloud file-retention and trash settings still apply.

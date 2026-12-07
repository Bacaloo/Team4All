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

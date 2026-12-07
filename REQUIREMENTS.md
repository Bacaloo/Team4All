# Requirements

Applies to Team4All **0.8.39**.

## Version support and verification

The manifest declares **Nextcloud 32–35**. The previously declared range was 32–34. The preparation work checks the updated source against **Nextcloud 35.0.3 / PHP 8.4.28** and the existing deployment. A separate clean installation was additionally checked on **Nextcloud 35.0.3 / PHP 8.4.25 / SQLite** with synthetic data. The 0.8.38 baseline covered database setup, selected access boundaries, dependency failures, deactivation, removal and reinstallation. The 0.8.39 candidate adds targeted authorization and policy-validation corrections; 104 PHP tests and 10 frontend tests passed, and the isolated installation upgraded from 0.8.38 to 0.8.39 while retaining the checked synthetic data. This does not qualify upgrades from older versions or other databases. This is not full end-to-end certification. Nextcloud 32, 33 and 34 were not rerun in this phase; no initial release support for those versions is established. The first installable release will initially target **Nextcloud 35 only**, subject to its remaining release qualification. The manifest will be narrowed to the approved version matrix before that release; its current range is not a support promise. Use the PHP, database and server requirements of the selected Nextcloud version; a working Nextcloud installation is required first.

The inspected configuration uses Contacts 8.10.0, Team folders 23.0.3, ONLYOFFICE 10.2.1, Mail 5.13.5, Calendar 6.7.1, Teams 35.0.0 and Tasks 0.18.1. These are observed versions, not independently established minimum requirements. Other combinations require validation.

## Nextcloud applications

| Classification | App IDs | Effect |
| --- | --- | --- |
| Required by the current start-page check | `calendar`, `circles`, `files`, `files_pdfviewer`, `files_sharing`, `groupfolders`, `mail`, `tasks`, `onlyoffice` | If any is not enabled for anyone, the main page shows a blocking missing-app list. Enable the apps for the intended users as well. |
| Required underlying service | `dav` | Team4All reads/writes CardDAV address books using Nextcloud DAV. |
| Recommended contact editor | `contacts` | Provides the normal contact/address-book UI. The current gate does not explicitly check this app; Team4All accesses DAV directly. |
| Recommended theme support | `theming` | Nextcloud generates the favicon and theme styles. SVG conversion support is needed for generated app icons. |
| Optional | Talk (`spreed`) | Used independently; there is no integrated Team4All chat module. |

Calendar, Teams and Tasks are currently hard requirements of the page check even though Team4All does not implement dedicated workflows for them. A future reduced-dependency mode is not included in this version. The app does not download, install or enable these dependencies automatically.

## Server components and configuration

| Workflow | Component / configuration | Missing component |
| --- | --- | --- |
| All workflows | Working Nextcloud database, DAV, files and scheduled background jobs; appropriate user, group and file permissions | Setup or the affected operation fails |
| IMAP mail | PHP IMAP extension; reachable IMAP server; per-user account in Team4All personal settings | Mailbox operations unavailable; other data remains stored |
| Sending mail | Configured reachable SMTP server and account; correct DNS/TLS from the Nextcloud runtime | Mail delivery fails |
| DOCX/XLSX templates | PHP Zip (`ZipArchive`), XML support | Template processing restricted/unavailable |
| Note images | PHP GD with supported image formats, writable Nextcloud AppData | Image upload/normalisation unavailable |
| PDF preparation / collection basket | ONLYOFFICE connector and Document Server; executable `/usr/bin/pdfunite`, PHP `proc_open` | Conversion/preparation can fail even for input that is already PDF because readiness checks require both components |
| Image-to-PDF | PHP Imagick and TCPDF available in the Nextcloud runtime | Image conversion falls back to original files or reports limitations |
| Split imported PDFs | Executable `/usr/bin/pdfseparate` and `proc_open` | PDF splitting unavailable |
| Automatic text/OCR assignment | `pdftotext`; for scanned PDFs also `pdftoppm`, Tesseract and suitable OCR language data; PHP `shell_exec` | Reduced automatic text recognition; manual assignment remains necessary |
| Generated theme favicon | Nextcloud Theming, Imagick with SVG support, unless the administrator supplies a custom favicon | Nextcloud fallback/custom icon is used |

Team folders requires write permissions within the managed subfolders. The root is deliberately restricted through ACLs, while `Dokumente`, `eMails` and `Downloads` permit the configured team operations. App access is available to administrators and configured access groups, or the fallback `Team4All` group. File/address-book permissions and per-operation Team4All permissions still apply. Administrators must configure sharing and account membership deliberately.

## ONLYOFFICE and alternatives

The Office workflows were developed and tested using ONLYOFFICE. A configured Nextcloud `onlyoffice` connector and a compatible **ONLYOFFICE Docs / Document Server** are required for its conversion service. The server must fetch Team4All's temporary source URL, and Nextcloud must retrieve the converted PDF. Configure trusted URLs, TLS, networking and the connector's authentication/JWT settings consistently on both sides. Team4All does not install Document Server or configure its keys. An exact supported Document Server version matrix has not yet been established here.

There is a direct dependency on `OCA\Onlyoffice\DocumentService::getConvertedUri()` in PDF preparation. The PHP method exists in connector 10.2.1, but a stable third-party extension contract for this method has not been established. The documented ONLYOFFICE HTTP Conversion API is a possible future integration boundary. The isolated clean-install check did not include a configured Document Server or a successful Office-to-PDF conversion. Ordinary file access, contact metadata and template placeholder substitution are not inherently tied to that API. However, the current start-page gate also requires ONLYOFFICE, so disabling the connector blocks normal entry to the workspace rather than offering a complete reduced mode.

Replacing ONLYOFFICE with another editor alone is insufficient for the current PDF-conversion path. An adapter and explicit tests would be needed. Nextcloud Office / Collabora Online has **not** been tested; no general compatibility or general incompatibility claim is made. Apache OpenOffice is not a requirement.

## Known theme limitation

On the inspected Nextcloud 35 / Imagick stack, generated favicons on bright primary colours show an incorrect white area/outline instead of the expected filled black symbol. This was reproduced using Nextcloud’s unchanged Files icon as well. Team4All leaves favicon generation and administrator overrides to Nextcloud. A corrected server stack or further validation is needed; light-theme favicon rendering is not claimed to be fully resolved.

The authenticated browser check also found a separate Team4All dark-theme limitation: some workspace panels keep a white background while inheriting light text, making content difficult to read. Use the light theme for this preparation snapshot. This needs correction before general release; it is separate from the Nextcloud-generated favicon issue.

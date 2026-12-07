# Installation and setup

This source snapshot is a preparation version, not a signed App Store release. Start in an isolated Nextcloud test installation and read [REQUIREMENTS.md](REQUIREMENTS.md). Back up application files, the Nextcloud database and relevant data before changing an existing installation.

1. Install and configure the required Nextcloud apps and server components. Team4All does not do this automatically.
2. Place the application source in a configured writable app directory under the exact folder name `team4all`. `appinfo/info.xml`, `lib`, `templates`, `js`, `css`, `img` and licence files must remain together. There is no npm/build step for runtime code.
3. Set filesystem ownership and permissions according to your Nextcloud deployment. Run `php occ app:enable team4all` as the Nextcloud web-server user; when upgrading an existing version, run `php occ upgrade` as that user.
4. Open Team4All as a Nextcloud administrator. Resolve every app in the missing-app page first. Review Team4All administration settings, group membership, address-book sharing and Team folders ACLs.
5. Set up each user's IMAP/SMTP account in personal Team4All settings where mail features are needed. Check actual connectivity from the Nextcloud runtime.
6. Verify with test contacts and files: access restrictions, a document link, note image, mail handling and ONLYOFFICE/PDF conversion. Configure Nextcloud background processing and inspect its logs.

## What setup actually creates

Database migrations create the app's tables. The installation repair step attempts to provision the `Team4All` contact category and team-folder structure, and warns about missing ONLYOFFICE, pdfunite or Imagick. Without a suitable user context or dependencies, provisioning can be skipped and logged.

On an authorised administrator's first uncached page load, Team4All creates the Nextcloud **user group** `Team4All` if absent and adds that administrator when creating the group. It does **not** create a separate Circles/Nextcloud Team object. Existing membership is not broadly populated automatically.

Contact provisioning selects or creates an address book for the provisioning user and ensures a suitable contact has the `Team4All` category, creating a provisioning contact when needed. This category is a vCard category, not a user group. Review the resulting contact/address-book visibility before inviting users.

With Team folders available, setup attempts to create a `Team4All` folder and managed subfolders `Dokumente`, `Dokumente/Vorlagen`, `eMails` and `Downloads`, including group permissions and ACLs. Some steps require the later user context. Setup therefore needs verification; an enabled app alone does not prove complete provisioning. Install the dependencies before activating Team4All. In the clean-install check, installing Team folders only after Team4All activation did not immediately create the folder; the repair step and subsequent user-context provisioning had to run after the dependency was available.

## Failure and removal behaviour

Missing gated apps block the main page and are listed there. Missing optional conversion, image, OCR or mail components cause operation-specific failures or reduced functionality; they are not automatically installed. Check logs and [requirements](REQUIREMENTS.md) before repeating activation.

On the isolated Nextcloud 35.0.3 / SQLite check, disabling, removing with `occ app:remove`, and reinstalling Team4All 0.8.38 preserved the synthetic foreign file, address books, contacts and Team4All contact metadata that were checked. This is a scoped result, not a guarantee for every data type, database or future uninstall implementation. Keep backups before uninstalling or changing versions. A subsequent isolated upgrade from 0.8.38 to candidate 0.8.39 preserved the checked data. Earlier upgrade paths, other database engines and downgrades remain unqualified; reinstalling the same version alone is not an upgrade test.

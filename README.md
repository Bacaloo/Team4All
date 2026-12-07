# Team4All

<p align="center"><img src="docs/branding/team4all-logo-768.png" alt="Team4All product logo" width="360"></p>

[Product artwork and provenance](docs/branding/README.md)

Team4All is an integrated workspace for teams using Nextcloud. It connects people and organisations in CardDAV address books with documents, mail, shared notes and favourites. Users can work from the contact context instead of repeatedly finding the same information in separate applications.

Nextcloud provides the underlying files, sharing, address books and connected applications. Team4All adds the relationships and workflows between them; it does not replace these applications.

**Current source: 0.8.39, preparation version. No App Store release is available yet.** The interface is currently predominantly German. [Deutscher Einstieg](docs/de/README.md).

- [Requirements and tested configuration](REQUIREMENTS.md)
- [Installation and first setup](INSTALL.md)
- [Usage and functional limits](USAGE.md)
- [Change history](CHANGELOG.md)
- [Contributing](CONTRIBUTING.md) · [Security and data flows](SECURITY.md)

Implemented workflows include contact and company groups, shared contact metadata, document/contact links, document templates, mail assignment and replies, a collection basket, favourites and images in contact notes. Automated regression coverage checks selected operations; this is not a certification of every workflow or server configuration. Calendar, Tasks and Talk retain their own Nextcloud interfaces; Team4All does not currently provide integrated calendar, task or chat modules.

The main page currently requires all applications listed in [REQUIREMENTS.md](REQUIREMENTS.md), including ONLYOFFICE. Missing applications produce a blocking status page. Please read this before installation.

Team4All is licensed under the GNU Affero General Public License, version 3 or later (SPDX: `AGPL-3.0-or-later`). See [LICENSE](LICENSE). The repository provides the application source and resources; no frontend compilation step is required. Nextcloud and the separately installed applications retain their own licences.

# Security policy

## Reporting a vulnerability privately

Do **not** report security vulnerabilities in public GitHub issues, discussions or pull requests. Please provide only the data needed to reproduce the problem; do not include passwords, private keys or real customer records. Reports may be written in **German or English**.

Our intended primary channel is **GitHub Private Vulnerability Reporting**: open this repository's Security tab and choose **Report a vulnerability**. This feature will be activated immediately after the repository becomes public, and delivery of its notifications will be checked. Until that activation has been verified, this document does not claim that the channel is available.

The central Bacaloo security mailbox **[security@bacaloo.com](mailto:security@bacaloo.com)** is an **active confidential reporting channel**, including for people without a GitHub account. Its setup and external reachability were confirmed on 7 December 2026. Until GitHub Private Vulnerability Reporting is activated and verified, please use this email address.

We aim to acknowledge reports within **three working days**. Assessment and remediation depend on severity, impact and available mitigations. We coordinate disclosure with the reporter so that affected users can receive protection before technical exploit details become public. There is currently **no bug-bounty programme** and no promised monetary reward.

Once Team4All is released, security updates will be distributed through the **Nextcloud App Store**. This preparation snapshot is not yet an App Store release; no version is currently advertised as a supported public release. The support/version policy will be updated for the first release.

For general enquiries, contact **[info@bacaloo.com](mailto:info@bacaloo.com)**. For ordinary, non-sensitive support requests, you may also use the [issue tracker](https://github.com/Bacaloo/Team4All/issues). Security-sensitive details must remain in the private channel.

## Data handling and external connections

Team4All stores contact metadata, references, favourites and mail-account configuration in the Nextcloud database; image and preparation files use Nextcloud storage. Mail credentials are encrypted through Nextcloud's crypto service. Operators must protect database backups and instance secrets together. Temporary document-conversion URLs grant scoped access to prepared content and must be treated as sensitive.

Configured IMAP/SMTP services receive the mail traffic needed for their operations. ONLYOFFICE Document Server receives source documents for conversion and serves the resulting PDFs. Administrators must choose and secure these servers and inform their users.

There is an existing optional external policy integration. It is disabled by absence of a complete configuration; there is no preselected remote server. If configured, requests send the instance identifier, application ID and hashes of selected program files, authenticated with the configured token. Use an operator-controlled HTTPS endpoint; the current configuration form does not enforce HTTPS. The token is stored in Nextcloud application configuration and must be protected with the database and backups. Local Team4All authorization is always required in this candidate. Signed responses can additionally restrict access, including when a usable policy is unavailable. This is separate from ordinary Nextcloud file/address-book permissions.

The preparation checks are not a full security audit. A scoped isolated clean-install and access-boundary check has been completed. Cross-app API qualification, comprehensive authorization review and verification of GitHub private-report notifications remain release-qualification work. Report data should contain only the minimum needed to reproduce a defect.

# TIP — System guide and operational handbook

**The Incubator Platform | Production development branch | December 2026**

This guide explains the website and staff workspace, what each part does, who operates it, and the conditions required before accepting real applications or money. The production target is a Kenyan cPanel host running PHP 8.3+ and MySQL 8 or MariaDB 10.6. The repository's original GitHub Pages demonstration is separate.

## 1. System at a glance

| Part | Purpose | Current implementation |
|---|---|---|
| Public website | Introduce TIP, projects, membership, partnerships, gallery and constitution | Existing React design; content requires NGO sign-off |
| Public request forms | Collect inquiries from applicants and interested organisations | Membership, partnership, sponsorship, invitation, volunteer, general enquiry |
| Donations | Generate a reference and allow finance to reconcile actual bank credits | Bank instructions disabled by default; no payment initiated by the site |
| Staff operations portal | Central workspace for reviewing and following up submissions | Overview, request inbox, donation ledger and audit trail |
| PHP API | Validate submissions, authorise staff, update records and audit activity | Same-origin JSON API |
| MySQL database | Durable storage for staff, requests, notes, donations and audit records | Schema supplied; staging validation required |
| Local review | Demonstrate workflows without collecting real personal data or money | Browser-only fictional data, enabled only in Vite development review mode |

## 2. Public website and applications

The navigation, visual identity and existing content are retained. The production build enables the new request forms and Donate Now control. Visitors do not need a staff account to submit an enquiry. Forms ask for name, email, optional phone/organisation, subject, purpose-specific message and acknowledgement of the processing notice. Each accepted submission receives a unique request reference; it begins as New. The reference is an acknowledgement, not proof of membership approval.

| Form | What the applicant should explain | Initial handling |
|---|---|---|
| Membership | Motivation and intended participation | Membership officer |
| Partnership | Organisation and collaboration idea | Programme officer |
| Sponsorship | Project and proposed contribution | Communications officer |
| Invitation | Event date, venue and requested participation | Programme officer |
| Volunteer | Skills, availability and interests | Membership officer |
| General enquiry | Question or requested assistance | Communications officer |

Staff should request only information necessary for the relevant service. Do not collect ID scans, health records, financial credentials or children's personal data through these general-purpose forms. The NGO must approve the privacy notice and data retention procedures before live collection.

## 3. Administration workspace

Open `/admin` on the official domain using HTTPS. The redesign uses a persistent sidebar, overview cards, searchable tables, coloured status labels and a side detail panel. Staff sign in with their provisioned email and password; the local demo entry button is not available in a production build.

### Overview

- Open requests: requests not marked Completed or Rejected.
- Follow-ups due: open requests with a due date today or earlier, using Nairobi time.
- Pending donations: contributions awaiting evidence from the bank.
- Confirmed donations: sum of reconciled contributions only, not pledges or intended payments.
- Pipeline: breakdown of the request statuses; recent requests provide quick access to details.

The present overview is calculated from the latest 200 records per permitted module. It is not a full accounting or statutory report. Server-side pagination, full-period reports and export are future enhancements.

### Requests and follow-ups

1. Select Requests & follow-ups. Search by reference, applicant, organisation or subject. Filter by type, status or follow-up due.
2. Open a request. Review the submission before contacting the applicant.
3. Record the appropriate status, assigned officer and next follow-up date. Add a short factual internal note, avoiding unrelated personal information.
4. Save changes. The status, assignment and date are recorded; internal notes are retained by author and time.
5. On a later visit, use the follow-up due filter to identify open work. The dashboard does not yet send automated reminders or email; officers must actively check it.

Statuses are New, Under review, Assigned, Contacted, Awaiting response, Approved, Rejected and Completed. Approval is a staff decision and does not automatically create a legal member record, payment demand or external notification.

## 4. Donations and financial control

The donor selects a project/general donation, an amount in KES and optional contact information. When the bank method is configured, the server creates a pending record and returns the official account instructions with a donation reference. The donor transfers funds outside TIP. An intended donation is not income.

Finance staff open the donation ledger and compare the reference, credited amount and actual bank statement. Record the verified bank transaction reference and exact amount only after the credit is confirmed. Duplicate transaction references are prevented; a confirmed donation cannot be confirmed again. Audit entries identify the officer responsible. The donor never supplies passwords, PINs or online-banking credentials to TIP.

The local review uses a deliberately invalid bank account and simulated verification. No transfer takes place. Production bank details must belong to the NGO and be independently checked by finance before enabling the setting.

M-Pesa STK Push and automated confirmation remain separate launch tasks. Obtain the official Paybill/Till, merchant onboarding and provider credentials. Implement and verify provider-side transaction confirmation, duplicate prevention, timeout handling and reconciliation in a sandbox before enabling real collection. No live M-Pesa collection is present in this version. Do not enter or commit credentials in GitHub. Receipts and email notifications are not yet generated; finance must use the approved accounting process until those features are implemented.

## 5. Roles and privacy boundaries

| Role | Request scope | Donation access | Audit access |
|---|---|---|---|
| Administrator | All; manages assignments | Read and verify | Read |
| Director | All; manages assignments | Read | Read |
| Programme | Own assignments and unassigned invitations/partnerships | None | None |
| Membership | Own assignments and unassigned memberships/volunteers | None | None |
| Communications | Own assignments and unassigned enquiries/sponsorships | None | None |
| Finance | None | Read and verify | None |
| Auditor | Read all | Read only | Read |

Officer assignments are enforced on the API, not merely hidden in the browser. Administrators and directors assign work across teams; officers can assign eligible work to themselves. Staff accounts are created by an authorised administrator via the private command-line provisioning tool. Password changes, MFA, account recovery and richer staff administration need implementation before a wider rollout. Disable staff accounts when duties end and regularly review access.

## 6. Audit and data model

The database contains:

- `staff`: identities, hashed passwords, roles, active status.
- `requests`: applicant details, category, status, reference, owner and follow-up date.
- `request_notes`: internal correspondence and actions linked to a request and author.
- `donations`: intended or confirmed amounts, method, unique reconciliation references and verifying staff.
- `audit_log`: request changes and verified donations, with actor and time.
- `rate_limits`: temporary counters for public submissions and login attempts.

MySQL uses InnoDB and foreign keys. The API uses prepared statements, input validation, HTTP-only secure session cookies, CSRF checks on staff mutations, and role checks. These controls are not a security certification. Audit access should be limited; logs are not intended to be publicly exposed.

## 7. Local review instructions

From `frontend`, install dependencies (`npm ci`) and run `npm run review`. Open `http://localhost:8443/` for the website or `http://localhost:8443/admin` for the dashboard. Select Enter demo administrator dashboard. Submit a fictional request on the website, refresh the dashboard, assign it and add a note. Create a simulated bank donation, reconcile it using a made-up unique reference, and inspect the audit trail. All test records live in the browser; reset from the demo sign-in page. Do not enter real personal information.

## 8. Production deployment, operations and release gates

Read [deployment instructions](README.md). Deploy to a staging subdomain first, set up SSL, a private configuration file and restricted MySQL account, then verify real PHP/MySQL execution using fictional records. Run both frontend builds and automated validation in GitHub Actions. Configure email and backup/restore procedures with the host. Keep the database and private config outside the public web root; never upload real databases or secrets to GitHub.

Before approving public launch, TIP's leadership and finance must confirm: official legal identity and contact details; approved constitution, policies and authentic project/partner/impact claims; privacy notice, consent and retention requirements; official payment details and verified settlement; staff onboarding, MFA/recovery, operating procedures and least-privilege access; staging test results; backup restoration, monitoring and incident response. Do not enable payments or public forms with actual data until these checks are complete. The current website remains intentionally set to noindex until content approval.

Further development: M-Pesa sandbox/live onboarding, email acknowledgements, reminders, receipt generation, member and donor management, project milestones, editable website content, finance exports, full-report pagination, image optimisation, accessibility validation and deployment acceptance. This is a production-oriented foundation, not a statement that all NGO functions are already implemented or that the site is ready to receive real funds.

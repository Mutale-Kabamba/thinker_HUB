# Job Module Blueprint

A reusable specification for an **opportunities and job board with in-platform applications**. It can be built on any stack. Its reference implementation is the job module in think.er HUB, and a Laravel package that implements it lives in `packages/job-module`.

- **Part I** is for everyone (product, operations, design, developers): what the module does and how people use it.
- **Part II** is for developers: data model, rules, API, security and tests.

---

# Part I — Overview

## 1. What it does

Employers post opportunities (jobs, internships, scholarships and more). An admin approves each listing before the public can see it. Candidates apply: through a form on the platform with documents attached, by email, or on the employer's own website. Employers review applications in an inbox, move candidates through stages, schedule interviews, and the candidate is kept informed by email at every step. Candidates can check their progress at any time with a reference code.

## 2. Who uses it

| Role | What they do |
|---|---|
| **Public visitor** | Browses and searches published listings. |
| **Applicant** | Applies to a listing, either as a guest or signed in. Gets a reference code and email updates, and can track the application. |
| **Employer** (poster) | Creates and edits their own listings, builds the application form, reviews applicants, changes statuses, schedules interviews and exports data. Sees only their own listings and applicants. |
| **Admin** | Approves, unpublishes and edits any listing, and can see every application. Is alerted when listings are waiting for approval. |

## 3. Features

- **Listing types:** Job, Internship, Graduate Program, Fellowship, Scholarship or Bursary, Grant or Funding, Hackathon or Event, Consultancy or Contract. The list can be configured.
- **Listing details:** organisation, work mode (On-site, Hybrid or Remote), location, pay, closing date, description.
- **Three ways to apply**, chosen per listing:
  1. **On the platform**, through a custom form with document uploads (the default).
  2. **By email**: the listing shows an address, a suggested subject line and a checklist of documents to attach.
  3. **External link**: the listing sends applicants to the employer's own website or applicant tracking system.
- **Form builder:** employers add their own questions (short text, long text, email, phone, link, number, dropdown, tick box) and request documents (for example a CV or cover letter), each with allowed file types, a size limit and a required flag. Ready-made starter sets are available.
- **Approval queue:** nothing an employer posts is public until an admin approves it. Editing a live listing sends it back for approval.
- **Applicant inbox:** filter by listing and status, view each application in full, download documents one by one or as a ZIP, and export everything to CSV.
- **Status pipeline:** Submitted → Under Review → Shortlisted → Interview → Accepted or Rejected.
- **Interviews:** 1 to 5 rounds, each with a type (oral, practical, presentation, live demonstration, written test), in person (venue and map link) or online (platform and meeting link), date, time and timezone, contact person and preparation notes. Applicants get an "Add to Google Calendar" link for each round.
- **Tracking:** each application gets a reference code (for example `TH-2026-K7Q2ZP`). Applicants look it up with their email to see their status and interview details.
- **Notifications:** sent by email, plus an in-app message where the person has an account. See section 5.

## 4. How it works: the four workflows

### 4.1 Posting and approval

```
Employer creates listing ──► Pending review ──(admin approves)──► Published ──► visible to public
                                   ▲                                   │
                                   └──── employer edits a live listing ┘   (hidden again until re-approved)
                         Admin can unpublish at any time ──► Unpublished
                         Closing date passes ──► Closed (still listed, applications refused)
```

1. An employer creates a listing and sets up how people apply.
2. The listing is saved as **pending review**. It is not public, and its public link shows "not found".
3. Admins are alerted: an in-app message, an email and a count on the menu.
4. An admin opens it and chooses **Approve & Publish**. The employer is told it is live, with the public link.
5. If the employer later edits a live listing, it goes back to **pending review** and admins are alerted again. Applications already received are kept.
6. An admin can **unpublish** a listing at any time. The employer is told.

### 4.2 Applying (on-platform form)

1. An applicant opens a published listing and fills in the form, attaching any requested documents.
2. The system checks every answer and file against the employer's rules, and refuses the application if the closing date has passed.
3. The application is saved with status **Submitted** and a unique reference code.
4. The applicant gets a confirmation email with the reference code. The employer gets an alert email with a link to the inbox.

For **email** and **external link** listings the platform only shows the instructions. Applications happen outside it and are not tracked.

### 4.3 Reviewing

1. The employer (or an admin) opens the inbox, reads the application and downloads documents.
2. They set a new status. If it's **Interview**, they fill in the rounds.
3. They choose whether to email the applicant. This is on by default. Private reviewer notes are never sent.
4. The applicant gets an email for that status (see section 5). If interview details change later, the applicant gets an "Interview schedule updated" email.

### 4.4 Tracking

The applicant enters their reference code and email on the tracking page, or follows the link in any email. They see the current status and, at the interview stage, each round's details and calendar links.

## 5. Who is told what

| Event | Admins | Employer | Applicant |
|---|---|---|---|
| Listing submitted for approval | In-app + email | — | — |
| Live listing edited (needs re-approval) | In-app + email | On-screen notice | — |
| Listing approved (now live) | — | In-app + email | — |
| Listing unpublished by admin | — | In-app + email | — |
| Application submitted | — | Email (to the listing's notification address, or the employer) | Confirmation email with reference code |
| Status changed (not back to Submitted) | — | — | Email (+ in-app if they have an account), if the reviewer leaves it switched on |
| Interview schedule changed | — | — | "Schedule updated" email |

Repeat edits to a listing that is already waiting alert admins **at most once every 30 minutes**.

---

# Part II — Technical specification

## 6. Domain model

```
Owner (employer user / org) 1───* JobListing 1───* JobApplication 1───* ApplicationDocument
                                                         │ 1───* InterviewRound
                                                         │ 1───* ApplicationStatusEvent
                                                         └ *───1 User (nullable: guest applicants)
```

### JobListing
| Field | Type | Notes |
|---|---|---|
| id | id | |
| owner | reference | The employer that owns the listing (polymorphic in the package). |
| title | string(255) | required |
| slug | string(180) | unique, URL-safe (see 11.7) |
| summary | string(500) | optional short description |
| description | rich text | optional |
| opportunity_type | enum | Job, Internship, Graduate Program, Fellowship, Scholarship, Grant, Event, Consultancy |
| organization | string | provider or employer display name |
| work_mode | enum | On-site, Hybrid, Remote |
| location, compensation | string | free text |
| deadline | date | nullable; see 11.1 |
| status | enum | `draft`, `pending_review`, `published`, `unpublished`, `closed` (see 7.1) |
| application_mode | enum | `platform_form`, `email`, `external_link` |
| application_email, application_email_subject | string | email mode; subject defaults to `Application: {title}` |
| required_documents_checklist | string[] | email mode |
| external_url | url | external_link mode |
| application_instructions | text | email or external mode |
| notification_email | email | platform mode; where new-application alerts go (falls back to the owner's email) |
| form_fields | FormField[] | platform mode (see 10) |
| document_requests | DocumentRequest[] | platform mode (see 10) |
| submitted_at, approved_at, approved_by | timestamps, user | approval audit |
| created_at, updated_at, deleted_at | timestamps | soft delete |

### JobApplication
| Field | Type | Notes |
|---|---|---|
| id | id | |
| listing | reference | cascade on delete |
| user | reference, nullable | null for guests |
| reference_code | string(32) | unique, see 11.3 |
| applicant_name | string(160) | required |
| applicant_email | string(190) | required, RFC email |
| applicant_phone | string(60) | optional |
| answers | `{key,label,type,value}[]` | a snapshot of the questions **as they were when submitted**, so later form edits don't change past answers |
| status | enum | see 7.2 |
| reviewer_notes | text | **private**: never shown or sent to the applicant |
| reviewed_at | timestamp | last status change |

### ApplicationDocument
`application`, `key` (matches the DocumentRequest key), `label`, `disk`, `path`, `original_name`, `mime_type`, `size` (bytes).

### InterviewRound
`application`, `round_number`, `rounds_total`, `title`, `interview_type` (`standard_oral`, `practical`, `presentation`, `live_demonstration`, `standard_test_written`), `format` (`physical` or `online`), `date`, `time_slot` (for example `09:30 AM`), `timezone` (see 11.5), `location` and `map_url` (physical), `platform` (`google_meet`, `zoom`, `microsoft_teams`, `webex`, `skype`, `other`) and `meeting_link` (online), `contact`, `contact_details`, `instructions`.

### ApplicationStatusEvent (audit)
`application`, `from_status`, `to_status`, `actor`, `notified` (bool), `created_at`.

## 7. State machines

### 7.1 Listing
| From → To | Who | Trigger |
|---|---|---|
| (new) → `pending_review` | Employer | create, when approval is required |
| (new) → `published` | Admin | create (admins skip review) |
| `pending_review` / `unpublished` → `published` | Admin | **Approve & Publish** |
| `published` → `unpublished` | Admin | **Unpublish** |
| `published` → `pending_review` | Employer | any edit to a live listing (re-approval) |
| `unpublished` → `pending_review` | Employer | edit and save (asks for review again) |
| `published` → `closed` | System | deadline passed (may be computed rather than stored) |

**Publicly visible** means `status = published` (and the listing is not deleted). Other statuses return *not found* on the public page.

### 7.2 Application
`submitted → under_review → shortlisted → interview → accepted | rejected`. The employer can set **any** status from any status, for example to undo a mistake. Every change writes an `ApplicationStatusEvent`.

## 8. Permissions

| Action | Visitor | Applicant | Employer (own listings) | Admin |
|---|---|---|---|---|
| View published listings | ✓ | ✓ | ✓ | ✓ |
| Create / edit listing | | | ✓ | ✓ (any) |
| Publish / approve / unpublish | | | | ✓ |
| Apply (platform mode) | ✓ (as guest) | ✓ | | |
| View applications & documents | | | ✓ | ✓ (all) |
| Change status / schedule interviews | | | ✓ | ✓ |
| Export ZIP / CSV | | | ✓ | ✓ |
| Delete application | | | ✓ | ✓ |
| Track an application | with code + email | with code + email | | |

Every document download must check that the user is an admin or owns the application's listing. Never serve uploads from a public URL.

## 9. API contract (REST, JSON)

Base path `/api/job-module`. Auth uses the host app's session or token. Errors use standard validation-error responses (`422` with `errors` per field).

| Method & path | Who | Purpose |
|---|---|---|
| `GET /listings?type=&work_mode=&q=&page=` | public | Published listings, paginated |
| `GET /listings/{slug}` | public | One published listing (404 otherwise) |
| `POST /listings` | employer | Create (→ `pending_review`, or `published` for admins) |
| `PATCH /listings/{id}` | owner/admin | Update (owner edit of a live listing → `pending_review`) |
| `POST /listings/{id}/approve` | admin | → `published` |
| `POST /listings/{id}/unpublish` | admin | → `unpublished` |
| `GET /listings/pending` | admin | Approval queue |
| `POST /listings/{slug}/applications` | public | Apply (multipart: `name`, `email`, `phone`, `answers[key]`, `documents[key]`, honeypot `website`) → `201 {reference_code}` |
| `GET /listings/{id}/applications?status=` | owner/admin | Inbox |
| `GET /applications/{id}` | owner/admin | One application (includes private notes) |
| `PATCH /applications/{id}/status` | owner/admin | `{status, reviewer_notes?, notify_applicant=true, interview_rounds?[]}` |
| `GET /applications/{id}/documents/{documentId}?inline=1` | owner/admin | Stream one file |
| `GET /applications/{id}/documents.zip` | owner/admin | ZIP for one application |
| `GET /listings/{id}/documents.zip` | owner/admin | ZIP of every application's documents |
| `GET /listings/{id}/applications.csv` | owner/admin | CSV export (see 12) |
| `POST /track` | public | `{reference_code, email}` → status, listing title, interview rounds (no notes, no answers) |

## 10. Dynamic application form

**FormField:** `label` (required), `type`, `options` (comma-separated, for `select`), `placeholder`, `required`.

| Type | Validation |
|---|---|
| text, phone | string, max 500 |
| textarea | string, max 5000 |
| email | RFC email, max 190 |
| url | URL, max 500 |
| number | numeric |
| select | must be one of `options` |
| checkbox | must be accepted if required, otherwise boolean |

Optional fields add `nullable`, required ones add `required`. Unknown types are treated as `text`.

**DocumentRequest:** `label`, `accepted_types`, `max_size_mb` (clamped to **1–20**, default 5), `required`.

| accepted_types | Extensions |
|---|---|
| `pdf` | pdf |
| `pdf_doc` (default) | pdf, doc, docx |
| `image` | png, jpg, jpeg, webp |
| `any_archive` | pdf, doc, docx, png, jpg, jpeg, zip |

**Stable keys.** Each field or document gets a key built from its label: lowercased, non-alphanumerics replaced by `_`. Duplicates get a suffix: `_2`, `_3`, and so on. Fields with an empty label are skipped. Answers are stored as `{key, label, type, value}` so they still read correctly after the form changes.

## 11. Business rules

1. **Deadline:** applications close **after** the deadline day. A listing whose deadline is today still accepts applications.
2. **Apply mode for older data:** if no mode is set, use `email` when an application email exists, otherwise `external_link` when an external URL exists, otherwise `platform_form`.
3. **Reference code:** `{PREFIX}-{YYYY}-{6 random A–Z/0–9}`, for example `TH-2026-K7Q2ZP`. Unique, so regenerate on a clash. Looked up case-insensitively.
4. **Rate limit:** at most **5 applications per 10 minutes per listing per IP address**. Validation runs first, then the attempt is counted.
5. **Interview times:** 15-minute slots from 06:00 to 21:45. Timezones offered: CAT, SAST, EAT, WAT, GMT, UTC, BST, CET, EST, EDT, CST, PST, IST, GST (default CAT).
6. **Calendar link:** each round builds a Google Calendar template URL (`calendar.google.com/calendar/render?action=TEMPLATE`).
   - The title reads `Interview (Round n of N) · {type}: {listing} ({organisation})`.
   - Start time is the round's time in its timezone, and the event lasts 1 hour unless an end time is given. Without a time it is an all-day event.
   - The location is the meeting link (online) or the venue (in person).
   - The details include the reference, role, round, contact, instructions and tracking link.
7. **Slugs:** always stored URL-safe: lowercase, hyphen-separated, at most 180 characters, unique with a `-1`, `-2` suffix. Free text (spaces, punctuation) must never be stored, because chat apps cut links at spaces and drop trailing full stops. Old non-clean URLs should redirect (301) to the clean slug.
8. **Duplicates:** the same email applying twice to the same listing is configurable as `allow`, `warn` or `block`. Default is `block`.

## 12. Security

- **Uploads** go on private storage under `{base}/{listing_id}/{uuid}.{ext}`, never in a public folder. File type and size are validated against the DocumentRequest. The original filename is stored only as metadata.
- **Downloads and ZIPs** are authorised per request (admin or listing owner).
- **CSV export:** to block formula injection, any cell starting with `=`, `+`, `-`, `@`, a tab or a carriage return is prefixed with `'`. Columns: Reference Code, Applicant Name, Email, Phone, Status, Applied At, one column per form question, Documents Uploaded.
- **Reviewer notes** are never included in applicant emails, the tracker or any applicant-facing API.
- **Spam:** a hidden honeypot field (silently drop if filled) plus the rate limit.
- **Tracking** needs the **reference code and the email** used to apply. Codes alone are not proof of identity.
- **Deletion:** deleting an application deletes its stored files. Deleting a listing deletes its applications and their files.
- **Emails never block saves:** sending failures are logged. A save, approval or status change must still succeed.

## 13. Notifications (implementation notes)

| Notification | Channels | Key content |
|---|---|---|
| ListingAwaitingApproval (new / re-approval) | in-app + email, to all active admins (fallback: configured admin inbox) | title, type, employer, organisation, deadline, "Review & approve" link |
| ListingPublicationChanged (live / unpublished) | in-app + email, to the owner (skipped if the owner is an admin) | public link and inbox link (live), or edit link (unpublished) |
| ApplicationReceived | email, to the notification address or the owner | applicant, answers, documents, inbox link |
| ApplicationConfirmation | email, to the applicant | reference code, answers, uploaded file names |
| ApplicationStatusUpdated | email, plus in-app if the applicant has an account | wording for each status, interview rounds and calendar buttons, tracking link; reply-to = employer |

- Send **immediately**, with a fallback mailer on failure. Queuing is an option.
- A status email is sent only when the status actually changes, or interview details change while at Interview. Moving back to `submitted` never sends one.
- Only notify on actions taken by signed-in users. Imports and seeders must stay silent.

## 14. Configurable options

| Option | Default |
|---|---|
| Approval required for non-admin listings | on |
| Duplicate applications | block |
| Tracking requires email | on |
| Delete files with application | on |
| Queue notifications | off (send immediately) |
| Reference prefix | `JM` (think.er HUB uses `TH`) |
| Listing types, timezone list, rate limits, max upload size | as above |

## 15. Acceptance test checklist

**Listings and approval**
- Employer creates a listing → it is not public, and admins are alerted (once, not on every edit).
- Admin approves → it is public, and the employer is told. Admin unpublishes → it is hidden, and the employer is told.
- Employer edits a live listing → it is hidden again, and admins get a re-approval alert.
- A listing created by an import or seeder sends no notifications.
- A listing with a free-text slug is stored URL-safe, and the old URL redirects.

**Applying**
- A guest applies with required answers and documents → a reference code is issued, and both emails are sent.
- A missing required field or file, a wrong file type or an oversized file is rejected per field.
- After the deadline, applying is refused. On the deadline day itself it is accepted.
- More than 5 attempts in 10 minutes from one IP are refused. A filled honeypot is silently dropped.
- A duplicate email on the same listing is blocked (default).

**Reviewing**
- The inbox shows only the employer's own listings. A stranger gets 403 on documents and ZIPs.
- Status → Shortlisted with notify on → the applicant gets the email, without the reviewer notes.
- Notify off → no email.
- Interview with 2 rounds → the email lists both rounds with calendar links. Saving again unchanged → no email. Changing the date → a "schedule updated" email.
- CSV cells starting with `=` are escaped. A ZIP contains every uploaded file.

**Tracking**
- Correct code and email → status and rounds are shown. Wrong email → not found. Notes are never shown.

---

# Appendix A — How think.er HUB maps to this blueprint

| Blueprint | think.er HUB today |
|---|---|
| JobListing | `hub_posts` row with `type = 'opportunity'` ([HubPost.php](../../app/Models/HubPost.php)) |
| status | `is_published` boolean (`false` = pending, unpublished or draft) |
| opportunity_type, organization, work_mode, location, compensation | `extra.opportunity_type`, `extra.provider`, `extra.work_mode`, `extra.location`, `extra.compensation` |
| deadline | `opportunity_deadline` |
| application_mode, email fields, notification_email | `extra.application_mode`, `extra.application_email`, `extra.application_email_subject`, `extra.required_documents_checklist`, `extra.notification_email` |
| external_url | `opportunity_link` |
| form_fields / document_requests | `extra.form_fields` / `extra.document_requests` |
| JobApplication | `hub_opportunity_applications` ([HubOpportunityApplication.php](../../app/Models/HubOpportunityApplication.php)) |
| ApplicationDocument | `documents` JSON column on the application |
| InterviewRound | `interview_details` JSON (`{rounds_count, rounds[]}`) |
| ApplicationStatusEvent | not stored (only `reviewed_at`) |
| Apply flow | `HubShow::submitApplication()` |
| Approval notifications | `HubPostObserver` |
| Status emails | `HubApplicationStatusNotifier` |
| Inbox, ZIP, CSV | `HubApplicationsTable`, `InteractsWithHubApplicationsPage`, `HubApplicationDocumentService` |
| Tracking | `HubIndex::lookupApplication()` (`/hub?track=CODE`) |

**Known differences in think.er HUB:**
- Tracking does **not** yet require the email.
- Duplicate applications are allowed.
- Files are not deleted with applications.
- There is no status audit trail.
- The public quick-submit pop-up (`HubIndex::submit`) also writes a copy into the legacy `opportunities` table (`extra.opportunity_id`). That table feeds the student "Opportunities" page and the AI search, and awards gamification points.

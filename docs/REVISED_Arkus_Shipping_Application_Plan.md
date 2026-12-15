# Arkus Shipping Web Application

## Application plan and beta scope

**Document purpose:** This is the working product and technical plan for the Arkus Shipping web application. It records the decisions agreed for the initial beta, the intended behaviour, and topics deliberately deferred for later review.

**Status:** Working plan  
**Initial stack:** Laravel (PHP) and SQLite  
**Expected initial scale:** Approximately 50 users, with relatively low simultaneous usage and a modest data volume.

---

## 1. Product overview

Arkus Shipping is a web application for shipping operators to record and follow the progress of vessel loading and offloading during a port call. The central record is the **Statement of Facts (SOF)**, represented in the database by a `PortCall`.

The primary use case is to let authorized users view SOFs and understand whether the work is progressing within its expected time or appears to be delayed. The application should retain a reliable record of operational data and of who changed it and when.

The initial release will be a beta lasting a few months. Its goals are to validate that the application is useful, collect operational data, and establish a sound foundation for possible future reports, dashboards, and forecasting.

The first version should remain deliberately small. It should prioritize correctness of access control, data integrity, a clear SOF workflow, and an audit trail over real-time infrastructure or advanced analytics.

### Initial application capabilities

- Social authentication.
- User activation and account-status management.
- Role-based authorization.
- User administration.
- SOF listing, filtering, and detail views.
- SOF creation, editing, and finalization.
- Cargo information and an initial delay-estimation capability, subject to agreed calculation rules.
- Audit history for user-administration actions and SOF changes.

## 2. Scope and design principles

The beta is designed for a small user base and low concurrency. Laravel with SQLite is considered sufficient for this expected workload.

The implementation should nevertheless follow sound application practices:

- Enforce authorization on the server for every protected page, query, and write operation. Hiding a button is not authorization.
- Use database transactions for operations that must succeed or fail as a whole.
- Preserve audit history; do not delete operational or audit records as a normal workflow.
- Use optimistic locking to prevent one user's changes from silently overwriting another user's work.
- Keep the first version simple, while documenting decisions that may need to change as usage grows.
- Store timestamps consistently in UTC and use the relevant port's timezone when presenting operational times.

## 3. Authentication and account lifecycle

### 3.1 Authentication providers

Authentication will use external social identity providers. The application will not manage user passwords or password-reset flows.

The expected providers are:

- Microsoft accounts for users from companies using Microsoft identity.
- Google accounts for users from companies that need an alternative.

A successful provider login identifies the person; it does not automatically grant application access. A user record is created on first successful login with status `PENDING`.

The application should identify a provider account using the provider and its stable provider-side identity identifier—not by email address. Email is profile/contact information and may be used for searching and display, but should not be treated as the immutable authentication key.

The current product assumption is one social identity per person, with no account-linking workflow.

### 3.2 User statuses

Users have one of these statuses:

| Status | Meaning | Access |
| --- | --- | --- |
| `PENDING` | The person has authenticated but has not been approved. | Only the pending/information page and sign-out. |
| `ACTIVE` | The account has been approved. | Access according to assigned role. |
| `BLOCKED` | An administrator has blocked the account. | Only the blocked/information page and sign-out. |

Allowed transitions:

- `PENDING` → `ACTIVE` (administrator verifies the user).
- `ACTIVE` → `BLOCKED` (administrator blocks the user).
- `BLOCKED` → `ACTIVE` (administrator unblocks the user).

There is no role-change workflow in the beta. A user's role is assigned when the user is verified. Any exceptional role correction can be handled administratively outside the normal UI until a proper workflow is justified.

### 3.3 Blocked-user handling

Blocking a user must take effect beyond the current browser session:

1. Update the user's status to `BLOCKED`.
2. Invalidate/delete that user's database-backed Laravel sessions as part of the same operation where practical.
3. Ensure protected requests check that the user is still `ACTIVE`; deleting sessions alone is not the security boundary. // TODO I mean it can be, why not? also making another DB call unecesssarily, revise!
4. Prevent access to SOF data and all other protected application information.

The blocked page should explain that access has been blocked and that the user can contact an administrator.

### 3.4 Profile information

The application stores profile details received from the identity provider, such as name, email, and phone where available. The user can view these details on **My Account**. There is no profile-editing workflow in the initial scope.

Provider profile information may be refreshed at login. Routine synchronization is not considered an administrative action and does not need to create a user-audit entry on every login.

## 4. Authorization and roles

The beta has three roles. They are defined and seeded through database migrations/seeders; there is no role-management UI.

| Capability | `ADMIN` | `VIEWER` | `SHIPPER_AGENT` |
| --- | --- | --- | --- |
| View SOFs | All SOFs | All SOFs | Only SOFs for their assigned shipper company |
| Create a SOF | Yes | No | Yes |
| Edit a draft SOF they can access | Yes | No | Yes |
| Finalize a draft SOF they can access | Yes | No | Yes |
| Correct a finalized SOF | Yes, with explicit confirmation | No | No |
| Manage users | Yes | No | No |

All users must be `ACTIVE` to use these capabilities.

A `SHIPPER_AGENT` is associated with one shipper company through a `ShipperAgentProfile`. The company restriction must be applied in backend queries and every relevant read/write operation. It must not rely on filtering the table in the browser.

Users belonging to the same shipper company can access and edit that company's draft SOFs. A SOF is associated with the shipper company handling that port call.

## 5. User administration

Only `ADMIN` users can access **Manage Users**.

### 5.1 User list

The page displays users in a paginated table, with a default page size of 100. It should support filtering by:

- Email
- Shipper company
- Name
- Phone
- Status
- Creation date
- Last login date

Sorting is required at least for creation date and last login date. The default sort and exact filter controls can be finalized during UI implementation.

The table supports selecting one or more users.

### 5.2 Verify pending users

The Verify action is enabled only when all selected users are `PENDING`.

The action opens a confirmation modal. The administrator chooses one role to apply to all selected users. If the chosen role is `SHIPPER_AGENT`, the administrator must also choose the shipper company to apply to all selected users.

The modal must clearly state that the selected role and, where applicable, company will be applied to every selected user.

Verification is an **all-or-nothing** bulk operation. The backend must validate the full selection and required role/company information before applying any changes. If any part fails, no user in the selection should be verified.

### 5.3 Block and unblock users

The Block/Unblock action is enabled only when the selection is homogeneous:

- All selected users are `ACTIVE` → offer **Block**.
- All selected users are `BLOCKED` → offer **Unblock**.
- A mixed selection, or a selection containing `PENDING` users → disable the action.

The action opens a modal requiring one remark/reason for the whole selection. The modal must make clear that the same remark will be recorded for every affected user.

Bulk block/unblock is also all-or-nothing. Blocking must invalidate the affected users' sessions.

### 5.4 User audit

Administrative user actions must be recorded in `AuditUsers`, including:

- The affected user.
- The administrator who performed the action (or a null actor for a system-originated event, if one is ever recorded).
- The action, such as activation, blocking, or unblocking.
- The remark where supplied.
- The date and time.

Bulk actions create an audit entry for each affected user. User records and audit records must be written in the same database transaction.

## 6. SOF listing and navigation

All active roles can access the **SOFs** page.

The page presents a paginated table of port calls/SOFs. It should support useful filters, including vessel, SOF status, shipper company/agent, port, and other operational fields as the UI is refined. Sorting should be supported for relevant columns, with `updated_at` descending as the default order.

A row should provide a normal link or first-column action to open the SOF details page. It should support opening in a new browser tab through the browser's standard link context menu. A double-click interaction may be added, but should not be the only way to open a record.

`SHIPPER_AGENT` users must only receive records associated with their own shipper company, including when using filters, direct URLs, or API endpoints.

A **Start new** action is available to `ADMIN` and `SHIPPER_AGENT` users, but not to `VIEWER` users. It opens the SOF details page in creation mode.

### Live updates

Live table updates (polling or WebSockets) are not part of the beta. The first version can use normal page loading and an explicit refresh/reload action. The data model and endpoints should not make later live updates unnecessarily difficult.

## 7. SOF / PortCall workflow

### 7.1 Statuses

A SOF has only two statuses in the beta:

- `DRAFT`
- `FINALIZED`

No separate reopened, corrected, or amended status is introduced.

A user with permission can create a SOF as `DRAFT`. Users with access can edit draft SOFs. A draft can be finalized when all required fields are present and valid.

The exact list of mandatory fields and validation rules must be defined as part of implementation. Finalization must be validated on the server, not only in the browser.

### 7.2 Finalized SOFs

A finalized SOF is read-only for non-administrators.

An administrator can correct a finalized SOF, but only after choosing **Edit** and explicitly confirming a warning that the record is already finalized. Fields are disabled by default until this confirmation.

An administrative correction does **not** reopen the SOF. Its status remains `FINALIZED`. The correction must be recorded in the SOF audit log and clearly identifiable as a post-finalization administrative correction.

A reason is not mandatory for an administrator's correction in the beta. The UI should still make the consequence of editing a finalized record clear.

### 7.3 SOF details page

The details page should provide:

- **Refresh** — reload the latest persisted data and version.
- **Save** — save changes to a draft, or to a finalized SOF when an administrator has explicitly entered correction mode.
- **Finalize** — validate and finalize a draft.
- **Edit** — shown instead of the normal editable state when an administrator opens a finalized SOF.

If a user tries to finalize while the form contains unsaved changes, show a confirmation modal. The unsaved fields should be visually highlighted (for example, in yellow) so the user understands what would otherwise be lost or excluded from finalization. The user should be guided to save first or explicitly discard the unsaved changes before finalizing; unsaved form data must never be silently omitted.

### 7.4 Concurrent editing and optimistic locking

Each `PortCall` has an integer `version`, initialized when the record is created and incremented on every successful change, including finalization and administrative corrections.

A save/finalize request includes the version the user originally loaded. The backend performs an atomic update conditioned on both the record ID and expected version. If no row is updated because the version has changed, the request fails with a conflict response.

The UI should explain that another user has modified the SOF and that the current user's changes were not saved. Where available, show the identity of the last modifier and offer a refresh/reload path. The backend must not silently overwrite the newer version.

## 8. SOF data and delay estimation

The `PortCall` record stores the vessel, handling shipper company, port, operational timestamps, remarks, status, and workflow metadata.

A port call can have multiple `PortCallCargo` records. Each cargo record includes:

- Cargo name.
- Cargo quantity and unit.
- Bill-of-lading quantity, unit, and reference.
- Expected daily loading quantity and unit.

The initial delay-estimation concept is to use the cargo information and an operational start/arrival time to estimate expected work duration/completion, then compare that estimate with the relevant actual or current operational state.

**The calculation is not fully specified yet.** Before implementing a definitive delay result, the business rules must be agreed. In particular:

- Whether cargoes are handled sequentially or simultaneously.
- Which quantity is the target for each cargo: declared quantity, bill-of-lading quantity, or another value.
- Whether expected daily quantity is a rate and how its unit relates to the cargo quantity unit.
- Which timestamp starts the calculation (for example, arrival, berthing, or loading start).
- How interruptions, stoppages, non-working periods, and partial progress are represented.
- How loading and offloading are distinguished if their rules differ.

Keep the calculation in a dedicated application service (for example, `PortCallDelayCalculator`) rather than scattering formulae across controllers or UI code. The service should return explicit calculated values and the assumptions used. Do not present an estimate as authoritative until the operational rules have been agreed.

## 9. Audit history

There are two distinct audit concerns:

1. `AuditUsers` records administrative actions affecting user accounts.
2. `PortCallChangesLog` records changes and workflow events affecting SOFs/port calls.

For SOF changes, the application compares the persisted values with the submitted values at save time and records the actual differences. This avoids creating misleading history entries for fields that were not changed.

The SOF audit record should capture:

- Port call ID.
- Acting user ID.
- Action/event type (for example, `STARTED`, `CHANGED`, `FINALIZED`, or `ADMIN_OVERRIDE`).
- Changed fields with their previous and new values, stored as JSON.
- Request IP address when available.
- Creation timestamp.

The audit log is append-only from the application's normal workflows. A post-finalization administrator correction must be distinguishable from an ordinary draft edit. A no-op save should not create a change entry.

The SOF update and its audit entry must be committed in the same database transaction. If the audit write fails, the corresponding data change must also roll back. The same transactional principle applies to user administration.

## 10. Data model overview

The accompanying `DATABASE_MODEL_V2.puml` is the proposed beta database model.

Its main areas are:

- **Geography:** `Country`, `Region`, `Port`.
- **Identity and authorization:** `User`, `Role`, `Session`.
- **User/company association:** `ShipperCompany`, `ShipperAgentProfile`.
- **Vessel and operations:** `Vessel`, `PortCall`, `PortCallCargo`.
- **Audit:** `AuditUsers`, `PortCallChangesLog`.

Roles and workflow statuses are controlled values seeded or validated by the application. They do not need separate administration screens in the beta.

There is no separate social-account-linking table because the current requirement is one provider identity per user. Provider identity is stored on `User`.

There is no milestone-plan, port-call-event, or cargo-progress table in the beta. The current fixed operational timestamp fields and cargo-level quantities are sufficient for the first iteration, provided the limitations are understood.

## 11. Technical approach

### 11.1 Stack

- Laravel / PHP for backend and application UI.
- SQLite for the initial database.
- Social login through the selected identity providers.
- A left-hand sidebar as the primary application navigation.

No Figma design or established UI system currently exists. The UI can be designed pragmatically around the workflows in this document.

### 11.2 SQLite and persistence

SQLite is considered appropriate for the expected beta scale. Use Laravel migrations and Eloquent models, enforce foreign keys, and use database transactions for multi-step writes.

SQLite does not provide PostgreSQL-specific column types such as `timestamptz` or `jsonb` in the same way. The UML therefore describes portable logical types: Laravel date/time values stored consistently in SQLite-compatible date/time columns, and JSON values stored using Laravel's JSON support.

The database file must live on persistent storage and must not be treated as disposable application-local state. Backups and a tested restore procedure are operational requirements before relying on the application for important records.

### 11.3 Time handling

Store timestamps in UTC. Each `Port` has an IANA timezone identifier (for example, `Europe/Lisbon`). Display and interpret port-operation timestamps in that port's local timezone, converting to/from UTC at the application boundary.

Do not store fixed UTC offsets as a substitute for a timezone, because daylight-saving rules can change.

### 11.4 Sessions

Use Laravel's database session driver for the initial implementation. The session table should follow Laravel's expected structure rather than a custom simplified session entity. Session invalidation is part of the block-user workflow.

### 11.5 Validation, authorization, and transactions

- Validate all inputs on the backend.
- Apply role, status, and company scoping to every relevant backend operation.
- Use database transactions for bulk user actions and SOF update-plus-audit operations.
- Use optimistic locking for SOF writes.
- Keep audit records immutable through normal application operations.
- Add database indexes based on actual list filters, sort orders, foreign keys, and audit queries. Review the query patterns before finalizing the index set.

---

## 12. Deferred items and decisions to review

These items are intentionally not required to complete the first beta. They should remain visible as future review topics rather than being mistaken for forgotten requirements.

### 12.1 Business rules to settle before the relevant feature is considered complete

| Topic | Current position | Review needed |
| --- | --- | --- |
| Delay calculation | Cargo-based estimate using cargo quantities, bill-of-lading quantities, expected daily quantities, and an operational start time. | Confirm sequential vs simultaneous cargo handling, target quantity, rate units, start timestamp, interruptions, working calendars, and loading/offloading differences. |
| Finalization requirements | A draft can be finalized only when mandatory data is present. | Define the exact mandatory field list and validation rules. |
| Timezone policy | UTC storage and port-local display are the recommended approach and are reflected in the model. | Confirm this policy with operational users, especially for manual entry and historical records. |
| Identity-provider uniqueness | One social identity per person; provider plus provider identity ID is the key. | Confirm whether Microsoft identity needs issuer/tenant context in the unique identity key for the chosen integration. |

### 12.2 Potential future functionality

- Live SOF list updates through polling or WebSockets.
- Dashboards and operational reports.
- Forecasting based on accumulated operational data.
- A milestone-plan table if expected work needs to be represented as a planned sequence of stages.
- A `PortCallEvent` table if repeated or irregular events (multiple NORs, anchoring events, interruptions, etc.) need to be recorded without overloading fixed columns.
- A `PortCallCargoProgress` table if the application needs a time series of cargo progress. Before adding it, decide whether each entry represents cumulative or incremental quantity.
- More complete company, port, vessel, and reference-data administration.
- A role-change workflow if role corrections become frequent enough to justify one.
- A richer conflict-resolution experience if optimistic-lock conflicts become common.
- Notifications, if users need to be alerted about status changes or delays.
- A PostgreSQL migration if concurrency, deployment topology, or data volume outgrows SQLite.

### 12.3 Operational and engineering review

- Establish automated backups and periodically test restoration.
- Confirm deployment and persistent-volume strategy for the SQLite database.
- Review indexes after the list pages and their real query patterns are implemented.
- Define audit retention and any export requirements.
- Review whether the current fixed PortCall milestone columns remain practical as the range of operational events grows.
- Review data quality and units for cargo quantities before using collected data for reports or forecasts.

---

## 13. Beta acceptance priorities

The beta should not be considered ready until these core behaviours work:

1. Users can authenticate through the configured providers without application-managed passwords.
2. New users enter `PENDING`; only administrators can activate them.
3. `BLOCKED` users cannot continue using protected pages or data, including through an existing session.
4. Role and shipper-company restrictions are enforced server-side.
5. Administrators can perform validated, all-or-nothing bulk user actions with audit entries.
6. Authorized users can list and open the SOFs they are allowed to see.
7. Administrators and shipper agents can create and edit drafts within their access scope.
8. Draft finalization enforces the agreed mandatory fields.
9. Finalized SOFs are read-only except for an explicitly confirmed administrator correction; such corrections leave the status finalized.
10. Concurrent SOF writes are protected by version checks.
11. SOF changes and user-administration actions are audited transactionally.
12. The database is persisted and backed up with a tested recovery path.

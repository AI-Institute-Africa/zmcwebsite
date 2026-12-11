# Staff portal request & inquiry routing (concept)

This is the routing rule for the ZMC staff portal. Requests/inquiries are received by the system centrally, but **visibility and handling in the staff portal is segmented by role**. No single staff role is assumed to see every request/inquiry.

## Rule

- **Capture centrally, route by responsibility.** Website/public submissions are stored in the portal database; staff access is granted through role-gated portal queues.
- **Notify the responsible role, not all staff.** Automated notifications go to the role responsible for the queue (where implemented).
- **Keep queues role-specific.** A submission appears in the inbox/dashboard for the role that owns that workflow.

## Current routing map

| Submission / request type | Public entry point | Stored as | Staff portal queue | Roles with portal access | Notification |
|---|---|---|---|---|---|
| Website contact enquiry | `POST /api/v1/contact-messages` (`WebsiteApiController::contactMessage`) | `complaints` row, `type=enquiry`, ref `ENQ-XXXXXX` | PR Contact Messages (`/staff/pr/messages`, `WebsiteMessagesController`) | `pr_officer`, `super_admin` | `pr_officer` users (`WebsiteMessageReceived`) + sender acknowledgement email |
| FOI request for access to information (S.I. 229 of 2021) | `POST /api/v1/foi-requests` (`WebsiteApiController::foiRequest`) | `complaints` row, `type=foi_request`, ref `FOI-YYYY-XXXXXX` | PR Contact Messages (`/staff/pr/messages`, same inbox) | `pr_officer`, `super_admin` | `pr_officer` users (`WebsiteMessageReceived`) + sender FOI acknowledgement email |
| Public complaint / concern | `POST /api/v1/complaints` (`PublicContentController::submitComplaint`) | complaint record (complaints workflow) | Complaints/Research dashboard | `complaints_officer`, `research_training`, `super_admin`, `director` (+ auditor read access where configured) | per complaints workflow |
| Accreditation / registration / media-house applications | portal application flows | application records | Accreditation/Registrar/Accounts/Production queues | role-middleware gated per route (e.g. `accreditation_officer`, `registrar`, `accounts_payments`, `production`, `super_admin`, etc.) | per application workflow |
| Organisation staff-link requests | accreditation org/staff flow | staff link record | Accreditation / organisation/practitioner portal views | authenticated owning parties; staff review via accreditation roles | per workflow |

## Implementation references

- PR inbox controller: `portal/app/Http/Controllers/Staff/WebsiteMessagesController.php` (types `enquiry`, `foi_request`; middleware `auth`, `staff.portal`, `role:pr_officer|super_admin`).
- Website/FOI intake: `portal/app/Http/Controllers/Api/WebsiteApiController.php` (`contactMessage`, `foiRequest`).
- PR notification: `portal/app/Notifications/WebsiteMessageReceived.php`.
- Route gating: `portal/routes/web.php` (PR group, complaints routes, and role-specific staff queues).

## Change guidance

When adding a new public request/inquiry type:

1. Define the owning staff role/queue first.
2. Store the submission with a clear type/reference.
3. Add role-gated portal access (middleware + controller guard).
4. Notify only the responsible role(s).
5. Add the route to this document.

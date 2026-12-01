# Change Request (UAT 24/11/2026) – Specs for items not built in code yet

These items depend on systems or decisions outside this repository. Each lists what is needed before build.

## Item 6 – Omni-System synchronisation
- **Goal:** real-time sync of existing digital systems and the physical (paper) system into the portal, no one-off migration.
- **Needed:** inventory of legacy systems (DB type, API availability), a system-of-record decision per entity (practitioner, media house, payment), and a stable external ID per record.
- **Approach:** an integration layer in the portal (Laravel queue + webhooks/polling per source) writing through a single service (`SyncService`) with idempotency keys and a conflict log; physical records enter via the existing staff physical-intake screens, and flow outward through the same service.
- **Open questions:** which systems, who owns them, sync direction, acceptable latency.

## Item 8 – PayNow / Finance alignment
- **Goal:** no manual double entry, no duplicate payments.
- **Needed:** Finance system API or export format, chart of accounts mapping.
- **Approach:** on the Paynow callback (`Portal/PaynowController::callback`) push a posted-payment event to Finance using the Paynow reference as an idempotency key; reject a second payment for an already-paid invoice; nightly reconciliation report of Paynow vs Finance.
- **Already present:** `Services/PayNowService.php`, `Models/Payment.php`, accounts verification in `Staff/AccountsPaymentsController.php`.

## Item 11 – Voice command & multilingual assistant
- **Goal:** voice assistant (Serai) in 3 local languages (excluding English) to help fill forms, accessible to visually impaired users.
- **Needed:** confirmation of the 3 languages (likely Shona, Ndebele, plus one more), speech-to-text/text-to-speech provider with those languages, translated form labels.
- **Approach:** build on `Chatbot.tsx` / `ChatbotController.php`; use the browser Web Speech API where supported, with a server fallback; field-by-field guided mode keyed to form field names. Website i18n already has `sn.ts` and `nd.ts`.

## Item 16 – Fraud and deepfake detection
- **Goal:** automated checks on submitted media and identity records.
- **Needed:** provider/model choice (cost, data residency), policy for false positives and human review.
- **Approach:** extend `Services/FraudDetection*` and `Services/Validation/*`: image/video authenticity scoring on upload (queued job), duplicate-ID and duplicate-document hash checks (the form already does a client-side duplicate check), flag to officer queue rather than auto-reject.

## Remaining Priority 2 portal work (not yet built)
- Item 10/9: soft-copy Digital ID on the individual dashboard, Complaints category with notifications, event/workshop recommendations, renewal pre-fill.
- Item 14: media-house "staff left / status change" notification flow (`MediaHouseStaffController`).

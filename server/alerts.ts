const SENDPULSE_URL = "https://api.sendpulse.com/smtp/emails";

/**
 * Emails the people who look after the chatbot (CHAT_ALERT_RECIPIENT, falling back
 * to COMPLAINT_RECIPIENT) using the same SendPulse settings as the complaint form.
 * Never throws: an alert that cannot be sent is logged and the caller carries on.
 */
export async function sendAlertEmail(
  subject: string,
  text: string,
  env: Record<string, string | undefined> = process.env,
  fetchImpl: typeof fetch = fetch,
): Promise<boolean> {
  const apiKey = env.SENDPULSE_API_KEY;
  const from = env.MAIL_FROM;
  const to = env.CHAT_ALERT_RECIPIENT || env.COMPLAINT_RECIPIENT;
  if (!apiKey || !from || !to) {
    console.warn(`[alert] not emailed (mail not configured): ${subject}`);
    return false;
  }
  try {
    const res = await fetchImpl(SENDPULSE_URL, {
      method: "POST",
      headers: { Authorization: `Bearer ${apiKey}`, "Content-Type": "application/json" },
      body: JSON.stringify({
        email: { subject: `[ZMC chatbot] ${subject}`, text, from: { email: from }, to: [{ email: to }] },
      }),
    });
    if (!res.ok) {
      console.error(`[alert] email provider answered ${res.status}`);
      return false;
    }
    return true;
  } catch (err) {
    console.error("[alert] could not send email:", (err as Error).message);
    return false;
  }
}

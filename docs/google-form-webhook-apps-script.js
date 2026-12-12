/**
 * FitPanther Google Form -> Zolo Food Dashboard Auto-Sync
 *
 * Setup in Google Forms:
 * 1. Open FitPanther "Customer Details" Google Form -> 3-dots -> Script editor.
 * 2. Paste this script and set WEBHOOK_URL and WEBHOOK_SECRET (if configured in Admin Settings).
 * 3. Click Triggers (clock icon) -> Add Trigger:
 *    - Function: onFormSubmit
 *    - Event source: From form
 *    - Event type: On form submit
 */

const WEBHOOK_URL = 'https://food.animazon.in/api/webhooks/google-form-lead';
const WEBHOOK_SECRET = ''; // Optional: match Subscription Settings -> Webhook Secret

function onFormSubmit(e) {
  const itemResponses = e.response.getItemResponses();
  const payload = {
    google_form_response_id: e.response.getId(),
    submitted_at: e.response.getTimestamp().toISOString(),
  };

  for (let i = 0; i < itemResponses.length; i++) {
    const item = itemResponses[i];
    const title = item.getItem().getTitle().trim();
    const answer = item.getResponse();
    payload[title] = Array.isArray(answer) ? answer.join(', ') : answer;
  }

  const options = {
    method: 'post',
    contentType: 'application/json',
    payload: JSON.stringify(payload),
    muteHttpExceptions: true,
    headers: WEBHOOK_SECRET ? { 'X-Webhook-Secret': WEBHOOK_SECRET } : {},
  };

  const response = UrlFetchApp.fetch(WEBHOOK_URL, options);
  Logger.log('FitPanther webhook status: ' + response.getResponseCode() + ' body: ' + response.getContentText());
}

# FitPanther Subscription, Kitchen & Delivery Platform — Product Specification & Proposal

- **Prepared For:** FitPanther (`https://fitpanther.in/`), VOC Park Kitchen, Erode
- **Prepared By:** Nandhakumar & Vignesh (Animazon), Manickampalayam, Nasiyanur Road, Erode
- **Date:** December 12, 2026
- **Live Demo Foundation:** `https://food.animazon.in` (Zolo Food Laravel 12 + Vue 3 + Flutter Platform)
- **Sources:** Discovery Call (`fitpanther-call-transcript.md`), Customer Details Google Form (`fitpanther101@gmail.com` / `+918667410711`), and `https://fitpanther.in/`

---

## 1. Executive Summary & Business Context

FitPanther operates a high-protein, dietitian-prepared meal subscription business in Erode offering Trial (`₹250/meal`), Weekly (`₹220/meal`), Monthly (`₹200/meal`), and 1/2/3-Month structured plans (`₹275–₹325/meal`) across a 4-week rotating Veg and Non-Veg menu.

### Current Operational Bottleneck
Today, FitPanther's funnel relies on disconnected manual handoffs:
1. Leads arrive from `fitpanther.in` / Instagram and are called by sales (e.g., Dhanam).
2. Converted customers fill out the **Customer Details Google Form** (14 health, dietary, and plan fields), receive a manual payment link, and get logged into a spreadsheet/Drive.
3. Kitchen prep counts at the VOC Park kitchen, allergy/medical checks, daily meal deductions, and skip/pause updates ("no meal today/tomorrow") require manual coordination over WhatsApp/sheets.
4. Rider dispatch and doorstep delivery confirmation lack live end-to-end status tracking tied back to each subscriber's remaining meal balance.

### Proposed Solution
Build a unified **FitPanther Operations Platform** on top of the already-deployed Zolo Food (`food.animazon.in`) backend and mobile apps. Both the **existing Google Form (via automatic webhook)** and the **Zolo Food Customer Portal** feed into one central system, giving Sales, Customers, the VOC Park Kitchen Team, and Erode Delivery Partners one real-time source of truth—from onboarding and gateway/QR payment through admin-configurable Lunch/Dinner cutoffs, daily prep sheets, trial plans, and doorstep delivery confirmation.

```mermaid
flowchart LR
    Lead["Lead (fitpanther.in / Instagram)"] --> Form["Google Form (Webhook)"]
    Lead --> Portal["Zolo Food Customer Portal"]
    Form -->|"Auto-Sync"| API["Zolo Food / FitPanther API"]
    Portal -->|"Self-Onboard"| API
    API --> Pay["Payment (Gateway or Admin UPI QR)"]
    Pay -->|"Verified & Activated"| Dash["Owner & Sales Dashboard"]
    Cust["Customer Portal / App"] -->|"Skip Lunch/Dinner Before Slot Cutoff"| API
    API -->|"Active Count Minus Skips"| KDS["VOC Park Kitchen Prep & KDS"]
    KDS -->|"Packed & Ready"| Rider["Delivery Partner App"]
    Rider -->|"Delivered (Auto -1 Meal)"| API
```

---

## 2. User Roles & Core Workflows

| Role | Primary Platform | Core Daily Actions & Responsibilities |
| :--- | :--- | :--- |
| **Customer** | Zolo Food Web Portal & Android App (`Zolo Food`) | Self-onboard or view synced Google Form profile; see active **Trial / Regular Plan**, meals consumed, and remaining balance; browse the 4-week rotating menu; pay via **existing payment gateway** or scan the **Admin UPI QR Code** and submit UTR/screenshot; skip/cancel **Lunch** (e.g., before 9:00/10:00 AM) or **Dinner** before admin-configured slot cutoffs; update Erode delivery address; track live delivery. |
| **Sales / CRM Executive** | Admin Web Panel (`Sales & Onboarding`) | Receive auto-synced leads from both Google Form webhook and Customer Portal; review medical/allergy flags; configure **per-lead overrides** (custom trial days, meal count, delivery timing, or custom slot cutoff if needed); verify Admin UPI QR payments (or confirm gateway auto-payments) and activate subscriptions with 1 click. |
| **Kitchen Team (VOC Park)** | Kitchen Prep Sheet & KDS | View **Today / Lunch / Dinner / Tomorrow** auto-calculated meal headcount (Active Subscribers minus Skipped/Paused before cutoff); view highlighted **Allergy & Medical Condition warnings** per subscriber; print box labels (`Name`, `Goal`, `Meal Preference`, `Allergies/Medical`, `Lunch/Dinner`, `Address`); mark boxes `Preparing` -> `Packed`. |
| **Delivery Partner** | Delivery Partner Android App (`Zolo Food Delivery`) | Receive auto-assigned Lunch and Dinner Erode delivery routes based on configured slot timings; view exact address/GPS pin and tap-to-call phone number; mark `Picked Up` -> `Delivered` (which automatically deducts 1 meal from the subscriber's ledger). |
| **Owner / Admin** | Admin Web Dashboard | Configure global **Subscription Settings** (Lunch & Dinner skip cutoffs, delivery windows, default Trial duration/meals, active delivery days, and upload the official **UPI QR Code**); override timings or meal counts for individual leads; monitor headcounts, revenue, and expiring plans (`<= 3 meals remaining`). |

---

## 3. Complete Customer Data Schema (Google Form 1:1 Mapping)

Every field from FitPanther's existing **Customer Details** Google Form (`fitpanther101@gmail.com` / `+918667410711`) maps directly into structured database tables so existing sales workflows require zero re-learning.

### A. 1:1 Mapping of All 14 Google Form Fields

| # | Google Form Field Label | Form Type & Exact Options | Required | Target Table & Column |
| :--- | :--- | :--- | :--- | :--- |
| 1 | **Name** | Short Text | Yes | `users.name` |
| 2 | **Age** | Short Text (Integer) | Yes | `customer_health_profiles.age` |
| 3 | **Fitness Goal** | Multiple Choice: `Weight Loss`, `Hitting my daily protein requirement`, `Eating Healthy`, `Gaining weight / Bulking` | Yes | `customer_health_profiles.fitness_goal` |
| 4 | **GENDER** | Multiple Choice: `MALE`, `FEMALE`, `PREFER NOT TO SAY` | Yes | `customer_health_profiles.gender` |
| 5 | **Height & Weight** | Short Text (e.g., `175 cm / 72 kg`) | Yes | `customer_health_profiles.height_weight_raw` (+ parsed `height_cm`, `weight_kg`) |
| 6 | **Meal Preference** | Multiple Choice: `Non-Veg`, `Veg`, `Both` | Yes | `meal_subscriptions.meal_preference` |
| 7 | **Any Allergies & Foods to Avoid** (`Please list any food allergies or foods you want to avoid (e.g., nuts, milk, gluten, seafood, eggs, spicy foods):`) | Short Text | Yes | `customer_health_profiles.allergies_avoid` |
| 8 | **Medical Conditions** | Multiple Choice: `Diabetes (Sugar)`, `Thyroid Issues`, `Blood Pressure (High/Low)`, `Lactose Intolerance / Milk Allergy`, `Gastric / Acidity / Ulcer Problems`, `Nothing` | Yes | `customer_health_profiles.medical_conditions` |
| 9 | **Starting Date** | Date Picker | Yes | `meal_subscriptions.start_date` |
| 10 | **Meal Plan** | Multiple Choice: `1 Meal/Day`, `2 Meal/Day` | Yes | `meal_subscriptions.meals_per_day` (`1` or `2`) |
| 11 | **Duration** | Multiple Choice: `4 Days`, `7  Days`, `14 Days`, `30  Days` | Yes | `meal_subscriptions.duration_days` (`4`, `7`, `14`, `30`) |
| 12 | **Meal Type** | Multiple Choice: `Lunch`, `Dinner`, `Lunch & Dinner` | Yes | `meal_subscriptions.meal_slot` |
| 13 | **Delivery Address:** | Paragraph Text | Yes | `addresses.address` (+ `latitude`, `longitude`, `pincode`) |
| 14 | **Phone Number** | Short Text | Yes | `users.phone` (+ `country_code = '+91'`) |

### B. Proposed Laravel / MySQL Subscription & Kitchen Tables

1. **`subscription_settings`** *(Global Admin Defaults)*
   - `id`, `branch_id` (nullable FK -> Erode Kitchen), `lunch_cutoff_time` (e.g., `09:30:00` or `10:00:00`), `dinner_cutoff_time` (e.g., `16:00:00`), `lunch_delivery_window` (e.g., `12:00 PM - 2:00 PM`), `dinner_delivery_window` (e.g., `7:00 PM - 9:00 PM`), `default_trial_days` (e.g., `4`), `default_trial_meals` (e.g., `4`), `delivery_days_mask` (e.g., Mon–Sat or Mon–Sun), `upi_id`, `upi_qr_image_path` (displayed directly in Customer Portal), `updated_by`, `timestamps`.
2. **`customer_health_profiles`**
   - `id`, `user_id` (FK -> `users.id`), `age`, `gender`, `fitness_goal`, `height_weight_raw`, `height_cm` (nullable), `weight_kg` (nullable), `allergies_avoid`, `medical_conditions`, `dietitian_notes`, `timestamps`.
3. **`meal_subscriptions`** *(Supports Trial + Standard Plans, Dual Source & Per-Lead Overrides)*
   - `id`, `user_id` (FK), `branch_id` (FK -> Erode Kitchen), `sales_rep_id` (nullable FK -> `users.id`), `source` (`google_form`, `customer_portal`, `admin_manual`), `google_form_response_id` (nullable, idempotency key), `is_trial` (boolean, default `false`), `plan_code` (`trial`, `weekly_7d`, `biweekly_14d`, `monthly_30d`, `2m`, `3m`, `custom`), `plan_tier` (`Standard`, `Custom`), `meal_preference` (`Non-Veg`, `Veg`, `Both`), `meals_per_day` (`1`, `2`), `duration_days`, `meal_slot` (`Lunch`, `Dinner`, `Lunch & Dinner`), `total_meals` (`duration_days * meals_per_day`, or overridden), `meals_consumed` (default `0`), `meals_remaining` (computed/maintained), **Per-Lead Admin Overrides (nullable; fall back to `subscription_settings` when null):** `custom_lunch_cutoff`, `custom_dinner_cutoff`, `custom_delivery_window`, `custom_duration_days`, `custom_total_meals`, `custom_price_per_meal`, **Payment Fields:** `payment_method` (`gateway`, `upi_qr`, `cash`), `amount_paid` (`decimal(12,2)`), `payment_status` (`pending`, `verification_pending`, `paid`, `partial`, `refunded`), `payment_reference`, `utr_reference` (nullable), `payment_proof_path` (nullable), `verified_by` (nullable FK -> `users.id`), `verified_at` (nullable), `start_date`, `end_date` (auto-extended on skips), `status` (`lead`, `active`, `paused`, `completed`, `cancelled`), `timestamps`.
4. **`subscription_daily_deliveries`** *(one row per scheduled meal slot per day)*
   - `id`, `subscription_id` (FK), `user_id` (FK), `delivery_date`, `meal_slot` (`Lunch`, `Dinner`), `menu_item_id` (nullable FK -> `items.id`), `driver_id` (nullable FK -> `users.id`), `delivery_address`, `latitude`, `longitude`, `status` (`scheduled`, `skipped`, `paused`, `kitchen_prep`, `packed`, `out_for_delivery`, `delivered`, `cancelled`), `allergy_flag` (boolean), `delivered_at`, `timestamps`.
5. **`meal_skip_requests`**
   - `id`, `subscription_id` (FK), `user_id` (FK), `skip_date`, `meal_slot` (`Lunch`, `Dinner`, `Both`), `reason` (nullable), `requested_at`, `approved_by_cutoff` (boolean), `timestamps`.
6. **`rotating_menu_schedules`**
   - `id`, `week_number` (`1..4`), `day_of_week` (`1..7`), `meal_slot` (`Lunch`, `Dinner`), `meal_preference` (`Veg`, `Non-Veg`), `item_id` (FK -> `items.id`), `calories_kcal`, `protein_g`, `carbs_g`, `fat_g`, `status`.

---

## 4. Key Business Rules & State Machine

### Daily Meal Ledger Lifecycle

```mermaid
stateDiagram-v2
    [*] --> scheduled : "Subscription or Trial Activated (N Meals)"
    scheduled --> skipped : "Customer Skip Before Slot Cutoff (End Date +1 Slot)"
    scheduled --> paused : "Subscription Paused Before Slot Cutoff"
    paused --> scheduled : "Customer Resumes Plan"
    scheduled --> kitchen_prep : "Slot Cutoff Passed (Locked in Kitchen Sheet)"
    kitchen_prep --> packed : "Chef Packs & Labels Box"
    packed --> out_for_delivery : "Rider Picks Up Batch"
    out_for_delivery --> delivered : "Rider Confirms Delivery (meals_remaining - 1)"
    delivered --> [*]
```

### Core Operational Rules
1. **Dual Onboarding (Google Form Webhook + Zolo Food Customer Portal)**
   - Both channels run simultaneously and write into the exact same `customer_health_profiles` and `meal_subscriptions` tables (`source`: `google_form` vs. `customer_portal`).
   - A lightweight Google Apps Script `onFormSubmit` trigger on the existing **Customer Details** Google Form posts signed JSON to `POST /api/webhooks/google-form-lead` on `food.animazon.in`.
   - New customers on the **Zolo Food Customer Portal** can also complete onboarding directly in-app and immediately pay or view their plan status.
2. **Admin-Configurable Per-Slot Cutoffs (Lunch & Dinner)**
   - Admin sets global cutoffs per meal slot in `subscription_settings` (e.g., **Lunch cutoff `09:00 AM` or `10:00 AM` same day**; **Dinner cutoff `04:00 PM` same day**), and can override them per individual customer lead on `meal_subscriptions`.
   - Customers can cancel/skip today's **Lunch** anytime before the morning Lunch cutoff, or cancel/skip **Dinner** anytime before the Dinner cutoff.
   - Once a slot's cutoff passes, that slot's `subscription_daily_deliveries` rows lock into `kitchen_prep` for the VOC Park kitchen, preventing food waste.
   - Approved skips preserve paid balance (`meals_remaining` unchanged) and extend `end_date` by 1 meal slot.
3. **Trial Plans + Global Defaults with Per-Lead Overrides**
   - Customers can enroll in a **Trial Plan** (`is_trial = true`) with admin-configured default trial days/meals and pricing.
   - Admin controls global defaults (`subscription_settings`: slot timings, cutoffs, trial days, plan durations) while retaining full flexibility to customize delivery timing, plan days, meal counts, or cutoffs for **individual customer leads** (e.g., VIP custom timing or 3-day custom trial).
4. **Dual Payment Flow (Existing Gateways + Admin UPI QR Code in Customer Portal)**
   - **Option A — Existing Payment Gateway:** Customers pay online via Zolo Food's integrated gateways (Razorpay, PhonePe, Cashfree, Paytm), which auto-activate `meal_subscriptions` on payment callback.
   - **Option B — Admin UPI QR Code in Customer Portal:** Admin uploads FitPanther's official UPI QR image and UPI ID in `subscription_settings`. Inside the Customer Portal, the customer sees the live QR code, scans and pays directly, and submits their UTR number or payment screenshot (`payment_status = verification_pending`) for 1-click Sales/Admin approval.
5. **Allergy & Medical Condition Safety Gates**
   - Any subscriber whose `allergies_avoid` is non-empty (other than `None`/`Nil`) or whose `medical_conditions` is not `Nothing` receives a high-contrast **CUSTOM DIET / ALLERGY** badge on both the Kitchen Prep Sheet and printed box label.
6. **Renewal & Balance Automation**
   - Every rider `delivered` confirmation increments `meals_consumed` and decrements `meals_remaining`.
   - When `meals_remaining <= 3` (or `<= 1` on a Trial Plan), the dashboard flags the customer under **Expiring Soon** so Sales (Dhanam) can trigger a renewal payment link or QR prompt.

---

## 5. Reusing Existing Zolo Food Platform (`https://food.animazon.in`)

| Capability | Already Built & Live in Zolo Food (`food.animazon.in`) | Custom FitPanther Layer to Build |
| :--- | :--- | :--- |
| **Auth & Roles** | Laravel Sanctum token auth + Spatie roles (`Admin`, `Branch Manager`, `Chef`, `Delivery Boy`, `Customer`) | Add `Sales / Dietitian` role permissions |
| **Location & Zones** | Erode Main (`VOC Park / Perundurai Rd`) & Thindal branches + GeoJSON delivery zones + `₹` INR / `Asia/Kolkata` | Map subscriber `Delivery Address` & pincode to Erode delivery batches |
| **Menu & Macros** | `Item`, `ItemCategory`, `ItemVariation`, `ItemExtra`, `Coupon` (`FIT10`), `FitPantherDemoSeeder` | Add structured `kcal / protein / carbs / fat` fields + **4-Week Rotating Menu Scheduler** |
| **Kitchen Workflow** | Live Kitchen Display System (`KDS`) & order status pipeline | Add **Daily Subscription Prep Sheet** (Lunch/Dinner cutoff lock, allergy badges, box label print) |
| **Payments** | Razorpay, PhonePe, Cashfree, Paytm, and Stripe gateway integrations | Auto-activate subscriptions on gateway webhook + display **Admin UPI QR Code** in Customer Portal with UTR/screenshot verification |
| **Mobile Apps & Portal** | Branded `Zolo Food` Web Portal, Customer App, and `Zolo Food Delivery` App pointed to `https://food.animazon.in` | Add **Customer Portal Self-Onboarding**, **Trial & Plan Ledger**, **QR Payment View**, and **Per-Slot Skip / Pause** screens; batch route checklist in Delivery App |
| **CRM & Forms** | Basic customer list & order history | Add **Google Form Webhook Sync** (`POST /api/webhooks/google-form-lead`) + **Per-Lead Override Controls** + Health Profile view |

---

## 6. Prototype Scope & Phased Implementation Roadmap

### Phase 0: Clickable / Working Prototype (2–3 Days — Immediate Deliverable)
*Directly addresses the owner's request on the call ("give me a simple prototype first, then I'll add what I want, approve quotation, and send advance"):*
- Interactive **FitPanther Admin & Kitchen Prep Dashboard** showing:
  - Lunch & Dinner active meal headcounts (Veg / Non-Veg, Standard / Custom, Trial vs. Regular).
  - Global **Subscription Settings** (Lunch morning cutoff e.g. `09:30 AM`, Dinner cutoff, Trial defaults, Admin UPI QR preview) + **Per-Lead Override** modal.
  - Subscriber table with all 14 Google Form fields, paid amount, meals remaining, and highlighted allergy/medical warnings.
  - Working **Zolo Food Customer Portal** prototype view showing **Admin UPI QR + Gateway checkout** and per-slot **Skip Lunch / Skip Dinner** toggles that update the Kitchen Prep Sheet live.
  - Sample **Google Form -> Dashboard live webhook** demonstration.

### Phase 1: Core Subscription MVP (Weeks 1–2)
- Production database migrations (`subscription_settings`, `customer_health_profiles`, `meal_subscriptions`, `subscription_daily_deliveries`, `meal_skip_requests`, `rotating_menu_schedules`).
- Dual onboarding: Live **Google Form webhook sync** + **Zolo Food Customer Portal** onboarding + CSV bulk import for existing subscribers.
- Dual payment flow: **Existing payment gateways** (auto-activation) + **Customer Portal Admin UPI QR Code** with UTR/screenshot verification queue.
- **Trial Plans** + global admin timing/day configuration + **per-lead custom overrides**.
- VOC Park **Kitchen Daily Prep Sheet** + printable box labels + per-slot **Lunch & Dinner Cutoff Engine**.
- Renewal Alerts (`<= 3 meals remaining` or Trial ending) and Owner Daily Summary report.

### Phase 2: Branded Mobile Apps & Automation (Weeks 3–4)
- Rebrand & publish **FitPanther Customer App** (Android APK / Play Store ready) with Active Plan Ledger, 4-Week Menu Calendar, One-Tap Skip/Pause before cutoff, and Live Delivery Tracking.
- Update **FitPanther Delivery Partner App** with daily Lunch/Dinner batch list, Erode map pin, tap-to-call, and `Delivered` trigger that auto-deducts 1 meal.
- Automated WhatsApp/Push/SMS notifications (welcome confirmation, daily delivery dispatched/delivered, and 3-day renewal reminder).

---

## 7. Rough Quotation & Commercial Milestones

*Indicative rough estimate leveraging the existing Zolo Food (`food.animazon.in`) codebase instead of building from scratch:*

| Phase / Deliverable | Scope Summary | Timeline | Estimated Cost (INR) |
| :--- | :--- | :--- | :--- |
| **Phase 0: FitPanther Prototype** | Custom FitPanther dashboard & skip/prep prototype on `food.animazon.in` for owner walkthrough | 2–3 Days | **₹0** *(Included to kick off review)* |
| **Phase 1: Core Web Platform & Kitchen Automation** | Subscription + Trial ledger, 14-field Health Profile, Dual Onboarding (Google Form + Customer Portal), Global + Per-Lead Overrides, Gateway + Admin UPI QR Payment, Kitchen Daily Prep Sheet & Box Labels, Per-Slot Lunch/Dinner Cutoff Engine | 2 Weeks | **₹35,000 – ₹45,000** |
| **Phase 2: Customer & Delivery Mobile Apps + 4-Week Menu** | Branded FitPanther Customer & Delivery Partner Android APKs, Skip/Pause mobile UI, Live Delivery Tracking & auto meal deduction, 4-Week Rotating Menu Scheduler, WhatsApp/Push alerts | 2 Weeks | **₹30,000 – ₹40,000** |
| **Total Turnkey Package (Phase 1 + Phase 2)** | Complete Web + Kitchen + Sales + Customer App + Delivery App | **4 Weeks** | **₹65,000 – ₹85,000** |
| *Optional Add-On* | Monthly server hosting, SSL, daily DB backups, WhatsApp API pass-through & priority support | Ongoing | *₹2,500 – ₹4,000 / month* |

### Suggested Milestone Payment Schedule
1. **40% Advance** upon prototype sign-off and Phase 1 kickoff.
2. **30% Milestone** upon Phase 1 Kitchen Dashboard & Google Form Auto-Sync UAT sign-off.
3. **30% Final** upon Phase 2 Mobile APKs & Production Go-Live.

---

## 8. Open Decisions to Confirm with FitPanther Owner

*Confirmed in this spec: parallel Google Form webhook + Zolo Food Customer Portal onboarding, admin-configurable per-slot Lunch/Dinner cutoffs, Trial plans with global + per-lead overrides, and dual gateway + Admin UPI QR payments.*

Remaining items to confirm after prototype review:
1. **Default Delivery Days:** Do Trial, Weekly, and Monthly plans deliver **Monday–Saturday** (Sunday off) or **all 7 days** by default? Ans: all 7 days
2. **Separate Slot Skips for `2 Meal/Day` Plans:** If a `Lunch & Dinner` subscriber skips only **Lunch** before the morning cutoff, confirm it extends their plan end date by **1 meal slot** (half-day) rather than requiring full-day skips. Ans: 1 meal slot (half day)

3. **Kitchen Label Printing:** Does the VOC Park kitchen want **4×6 thermal sticker box labels** (`Name`, `Meal`, `Allergies/Medical`, `Address`) generated directly as PDF from the Kitchen Prep Sheet? Ans: Yes needed thermal printing setup, also kitchen dashboard.
4. **UPI QR Payment Verification:** Should customers uploading a QR payment screenshot/UTR get an automated WhatsApp receipt once Sales/Admin clicks **Verify & Activate**? Ans: Yes, based on the whatsapp integration.

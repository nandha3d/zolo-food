<template>
    <div class="col-12">
        <!-- Header & Quick Actions -->
        <div class="db-card p-5 mb-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-bold text-heading">FitPanther Meal Subscriptions &amp; Kitchen Ops</h2>
                    <p class="text-xs text-paragraph mt-1">
                        Dual onboarding (Google Form Webhook + Customer Portal), per-slot cutoffs, trial overrides, and Admin UPI QR verification.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button @click="goToPlanCreator" :disabled="busy"
                        class="db-btn py-2 px-4 text-xs font-bold text-white bg-primary hover:opacity-90 rounded-lg">
                        + Create Subscription Plan
                    </button>
                    <button @click="openCreateSubscriberModal" :disabled="busy"
                        class="db-btn py-2 px-4 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg">
                        + Add Subscriber / Trial
                    </button>
                    <button @click="simulateGoogleFormLead" :disabled="busy"
                        class="db-btn py-2 px-4 text-xs text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg">
                        Simulate Google Form Lead
                    </button>
                    <button @click="refreshAll" :disabled="busy"
                        class="db-btn py-2 px-4 text-xs text-heading bg-gray-100 hover:bg-gray-200 rounded-lg">
                        Refresh
                    </button>
                </div>
            </div>

            <!-- KPI Cards -->
            <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mt-5" v-if="summary">
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200">
                    <div class="text-xs text-emerald-700 font-medium">Active Plans</div>
                    <div class="text-2xl font-bold text-emerald-900 mt-1">{{ summary.active_subscriptions }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200">
                    <div class="text-xs text-amber-700 font-medium">Pending QR Verify</div>
                    <div class="text-2xl font-bold text-amber-900 mt-1">{{ summary.pending_qr_verifications }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-pink-50 border border-pink-200">
                    <div class="text-xs text-pink-700 font-medium">Today Lunch / Dinner</div>
                    <div class="text-2xl font-bold text-pink-900 mt-1">{{ summary.today_lunch }} / {{ summary.today_dinner }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-orange-50 border border-orange-200">
                    <div class="text-xs text-orange-700 font-medium">Skipped Today / Expiring</div>
                    <div class="text-2xl font-bold text-orange-900 mt-1">{{ summary.today_skipped }} / {{ summary.expiring_soon }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200">
                    <div class="text-xs text-sky-700 font-medium">Collected Revenue</div>
                    <div class="text-2xl font-bold text-sky-900 mt-1">₹{{ Number(summary.total_revenue || 0).toFixed(0) }}</div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="flex flex-wrap gap-2 mt-5 border-t pt-4">
                <button v-for="t in tabs" :key="t.key" @click="activeTab = t.key"
                    :class="activeTab === t.key ? 'bg-primary text-white' : 'bg-gray-100 text-heading hover:bg-gray-200'"
                    class="px-4 py-2 rounded-lg text-xs font-semibold transition">
                    {{ t.label }}
                </button>
            </div>
        </div>

        <div v-if="notice" class="mb-4 p-3 rounded-lg text-xs font-medium"
            :class="noticeError ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'">
            {{ notice }}
        </div>

        <!-- TAB 1: SUBSCRIBERS & LEADS -->
        <div v-if="activeTab === 'subscribers'" class="db-card p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <h3 class="db-card-title">Subscribers &amp; Onboarding Leads</h3>
                <div class="flex flex-wrap gap-2">
                    <input v-model="filters.search" @keyup.enter="loadSubscriptions" type="text"
                        placeholder="Search name, phone..." class="db-field-control w-48 text-xs" />
                    <select v-model="filters.status" @change="loadSubscriptions" class="db-field-control w-36 text-xs">
                        <option value="">All Status</option>
                        <option value="lead">Lead</option>
                        <option value="active">Active</option>
                        <option value="paused">Paused</option>
                        <option value="completed">Completed</option>
                    </select>
                    <select v-model="filters.payment_status" @change="loadSubscriptions" class="db-field-control w-44 text-xs">
                        <option value="">All Payments</option>
                        <option value="verification_pending">QR Verification Pending</option>
                        <option value="pending">Payment Pending</option>
                        <option value="paid">Paid</option>
                    </select>
                </div>
            </div>

            <div class="db-table-responsive">
                <table class="db-table stripe">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th">Customer &amp; Source</th>
                            <th class="db-table-head-th">Plan &amp; Meals</th>
                            <th class="db-table-head-th">Health / Allergy Flag</th>
                            <th class="db-table-head-th">Payment / UTR / QR</th>
                            <th class="db-table-head-th">Cutoffs &amp; Status</th>
                            <th class="db-table-head-th">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body">
                        <tr v-for="sub in subscriptions" :key="sub.id" class="db-table-body-tr">
                            <td class="db-table-body-td">
                                <div class="font-semibold text-heading">{{ sub.user?.name }}</div>
                                <div class="text-xs text-paragraph">+91 {{ sub.user?.phone }}</div>
                                <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-semibold rounded bg-slate-100 text-slate-700 uppercase">
                                    {{ sub.source }}
                                </span>
                                <span v-if="sub.is_trial"
                                    class="inline-block mt-1 ml-1 px-2 py-0.5 text-[10px] font-semibold rounded bg-purple-100 text-purple-700">
                                    TRIAL
                                </span>
                            </td>
                            <td class="db-table-body-td text-xs">
                                <div class="font-semibold">{{ sub.plan_code }} ({{ sub.meal_preference }})</div>
                                <div>{{ sub.meal_slot }} • {{ sub.duration_days }}d</div>
                                <div class="mt-1 font-bold text-primary">
                                    {{ sub.meals_remaining }} / {{ sub.total_meals }} meals left
                                </div>
                                <div class="text-[11px] text-paragraph">{{ sub.start_date }} → {{ sub.end_date }}</div>
                            </td>
                            <td class="db-table-body-td text-xs max-w-xs">
                                <div><span class="font-medium">Goal:</span> {{ sub.health_profile?.fitness_goal || '-' }}</div>
                                <div><span class="font-medium">Body:</span> {{ sub.health_profile?.height_weight_raw || '-' }}</div>
                                <div v-if="hasAlert(sub)" class="mt-1 p-1.5 rounded bg-red-50 border border-red-200 text-red-700 font-semibold">
                                    ⚠ {{ sub.health_profile?.allergies_avoid }} | {{ sub.health_profile?.medical_conditions }}
                                </div>
                                <div v-else class="text-emerald-700 mt-1">Standard (No Allergies)</div>
                            </td>
                            <td class="db-table-body-td text-xs">
                                <div class="font-semibold">₹{{ Number(sub.total_amount || 0).toFixed(0) }}</div>
                                <div class="uppercase text-[10px] font-semibold text-slate-600">{{ sub.payment_method }}</div>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-semibold"
                                    :class="sub.payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : (sub.payment_status === 'verification_pending' ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-700')">
                                    {{ sub.payment_status }}
                                </span>
                                <div v-if="sub.utr_reference" class="mt-1 text-[11px] font-mono">UTR: {{ sub.utr_reference }}</div>
                                <a v-if="sub.payment_proof_url" :href="sub.payment_proof_url" target="_blank"
                                    class="block mt-1 text-primary underline">View Proof</a>
                            </td>
                            <td class="db-table-body-td text-xs">
                                <div>
                                    Lunch: <span class="font-mono">{{ sub.custom_lunch_cutoff || settings.lunch_cutoff_time }}</span>
                                    <span v-if="sub.custom_lunch_cutoff" class="text-[10px] text-indigo-600 font-bold"> (custom)</span>
                                </div>
                                <div>
                                    Dinner: <span class="font-mono">{{ sub.custom_dinner_cutoff || settings.dinner_cutoff_time }}</span>
                                    <span v-if="sub.custom_dinner_cutoff" class="text-[10px] text-indigo-600 font-bold"> (custom)</span>
                                </div>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                                    :class="sub.status === 'active' ? 'bg-emerald-100 text-emerald-700' : (sub.status === 'paused' ? 'bg-amber-100 text-amber-700' : 'bg-sky-100 text-sky-700')">
                                    {{ sub.status }}
                                </span>
                            </td>
                            <td class="db-table-body-td text-xs">
                                <div class="flex flex-col gap-1.5">
                                    <button v-if="sub.payment_status !== 'paid' || sub.status === 'lead'"
                                        @click="verifyActivate(sub)"
                                        class="px-2.5 py-1 rounded bg-emerald-600 text-white font-semibold hover:bg-emerald-700">
                                        Verify &amp; Activate
                                    </button>
                                    <button @click="openAdminPlanner(sub)"
                                        class="px-2.5 py-1 rounded bg-purple-50 text-primary font-semibold border border-purple-200 hover:bg-purple-100">
                                        Meal Planner
                                    </button>
                                    <button @click="openOverrideModal(sub)"
                                        class="px-2.5 py-1 rounded bg-indigo-50 text-indigo-700 font-semibold border border-indigo-200 hover:bg-indigo-100">
                                        Edit Plan &amp; Overrides
                                    </button>
                                    <button v-if="sub.status === 'active' || sub.status === 'paused'"
                                        @click="togglePause(sub)"
                                        class="px-2.5 py-1 rounded bg-amber-50 text-amber-800 font-semibold border border-amber-200">
                                        {{ sub.status === 'paused' ? 'Resume Plan' : 'Pause Plan' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: VOC PARK KITCHEN PREP SHEET -->
        <div v-if="activeTab === 'kitchen'" class="db-card p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <h3 class="db-card-title">VOC Park Kitchen Daily Prep Sheet</h3>
                    <p class="text-xs text-paragraph">Auto-deducts skipped &amp; paused meals; highlights allergy/medical warnings.</p>
                </div>
                <div class="flex flex-wrap gap-2 items-center">
                    <input v-model="kitchenDate" @change="loadKitchenSheet" type="date" class="db-field-control w-40 text-xs" />
                    <select v-model="kitchenSlot" @change="loadKitchenSheet" class="db-field-control w-32 text-xs">
                        <option value="">All Slots</option>
                        <option value="Lunch">Lunch</option>
                        <option value="Dinner">Dinner</option>
                    </select>
                    <button @click="printBoxLabels" class="db-btn py-2 px-3 text-xs text-white bg-heading rounded-lg">
                        Print 4x6 Box Labels
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-6 gap-2 mb-4" v-if="kitchen.counts">
                <div class="p-3 rounded-lg bg-slate-50 border text-xs"><b>Active Boxes:</b> {{ kitchen.counts.total_scheduled }}</div>
                <div class="p-3 rounded-lg bg-slate-50 border text-xs"><b>Lunch:</b> {{ kitchen.counts.lunch_count }}</div>
                <div class="p-3 rounded-lg bg-slate-50 border text-xs"><b>Dinner:</b> {{ kitchen.counts.dinner_count }}</div>
                <div class="p-3 rounded-lg bg-emerald-50 border text-xs"><b>Veg / Non-Veg:</b> {{ kitchen.counts.veg_count }} / {{ kitchen.counts.non_veg_count }}</div>
                <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700"><b>Allergy Custom:</b> {{ kitchen.counts.allergy_count }}</div>
                <div class="p-3 rounded-lg bg-amber-50 border text-xs"><b>Skipped / Done:</b> {{ kitchen.counts.skipped_count }} / {{ kitchen.counts.delivered_count }}</div>
            </div>

            <div class="db-table-responsive">
                <table class="db-table stripe" id="kitchen-print-area">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th">Slot</th>
                            <th class="db-table-head-th">Subscriber &amp; Address</th>
                            <th class="db-table-head-th">Preference &amp; Safety Warning</th>
                            <th class="db-table-head-th">Status</th>
                            <th class="db-table-head-th">Kitchen / Rider Action</th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body">
                        <tr v-for="d in kitchen.deliveries" :key="d.id" class="db-table-body-tr">
                            <td class="db-table-body-td text-xs font-bold">{{ d.meal_slot }}</td>
                            <td class="db-table-body-td text-xs">
                                <div class="font-semibold">{{ d.user?.name }} (+91 {{ d.user?.phone }})</div>
                                <div class="text-paragraph">{{ d.delivery_address }}</div>
                            </td>
                            <td class="db-table-body-td text-xs">
                                <span class="font-semibold">{{ d.meal_preference || d.subscription?.meal_preference }}</span> • {{ d.subscription?.health_profile?.fitness_goal }}
                                <div v-if="d.planned_meal_name" class="mt-1 font-semibold text-heading">
                                    Box: {{ d.planned_meal_name }}
                                    <span v-if="d.calories_kcal" class="text-primary">({{ d.calories_kcal }} kcal / {{ d.protein_g }}g P)</span>
                                    <span v-if="d.is_customized" class="ml-1 px-1.5 py-0.5 rounded bg-purple-100 text-primary text-[10px]">SWAPPED</span>
                                </div>
                                <div v-if="d.customization_notes" class="mt-0.5 text-[11px] text-indigo-700 font-medium">
                                    Note: {{ d.customization_notes }}
                                </div>
                                <div v-if="d.allergy_flag" class="mt-1 px-2 py-1 rounded bg-red-100 text-red-800 font-bold">
                                    CUSTOM DIET: {{ d.subscription?.health_profile?.allergies_avoid }} | {{ d.subscription?.health_profile?.medical_conditions }}
                                </div>
                            </td>
                            <td class="db-table-body-td text-xs">
                                <span class="px-2 py-0.5 rounded font-bold uppercase text-[10px]"
                                    :class="d.status === 'delivered' ? 'bg-emerald-100 text-emerald-800' : (d.status === 'skipped' ? 'bg-red-100 text-red-700' : 'bg-sky-100 text-sky-800')">
                                    {{ d.status }}
                                </span>
                            </td>
                            <td class="db-table-body-td text-xs">
                                <div class="flex flex-wrap gap-1" v-if="d.status !== 'skipped' && d.status !== 'paused'">
                                    <button @click="setDeliveryStatus(d, 'kitchen_prep')" class="px-2 py-1 rounded bg-amber-100 text-amber-900">Prep</button>
                                    <button @click="setDeliveryStatus(d, 'packed')" class="px-2 py-1 rounded bg-indigo-100 text-indigo-900">Pack</button>
                                    <button @click="setDeliveryStatus(d, 'out_for_delivery')" class="px-2 py-1 rounded bg-sky-100 text-sky-900">Dispatch</button>
                                    <button @click="setDeliveryStatus(d, 'delivered')" class="px-2 py-1 rounded bg-emerald-600 text-white">Delivered</button>
                                </div>
                                <span v-else class="text-gray-400 italic">Excluded ({{ d.status }})</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 3: GLOBAL SETTINGS, CUSTOMIZABLE PLANS & ADMIN UPI QR -->
        <div v-if="activeTab === 'settings'" class="db-card p-5 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="db-card-title">Fit Panther Subscription Plan Builder, Cutoffs &amp; Admin UPI QR</h3>
                    <p class="text-xs text-paragraph mt-1">
                        Create or edit subscription plans, calculator rates per meal, days slider bounds, cutoffs, promo code, and UPI QR synced live to Web &amp; Flutter Apps.
                    </p>
                </div>
                <button type="button" @click="saveSettings" :disabled="busy"
                    class="db-btn py-2.5 px-5 text-xs font-bold text-white bg-primary rounded-lg">
                    Save All Plans &amp; Settings
                </button>
            </div>
            <form @submit.prevent="saveSettings" class="space-y-6">
                <!-- 1. CUSTOM PLAN CARDS EDITOR (AT TOP FOR IMMEDIATE ACCESS) -->
                <div class="p-4 rounded-xl border-2 border-purple-200 bg-white space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-primary">
                                1. Subscription Plan Formats (Create / Edit / Enable / Delete)
                            </div>
                            <p class="text-[11px] text-paragraph">Each enabled plan appears as a selectable tier card in the Web &amp; Mobile Price Calculator.</p>
                        </div>
                        <button type="button" @click="addCustomPlan" class="px-3.5 py-2 rounded-lg bg-primary text-white text-xs font-bold">
                            + Add New Plan Card
                        </button>
                    </div>
                    <div class="space-y-2">
                        <div v-for="(plan, idx) in plansEditor" :key="idx"
                            class="grid grid-cols-1 md:grid-cols-12 gap-2 p-3 rounded-lg bg-slate-50 border items-center text-xs">
                            <div class="md:col-span-2">
                                <label class="block text-[10px] font-bold text-paragraph">Plan Code</label>
                                <input v-model="plan.code" type="text" class="db-field-control bg-white h-8 text-xs" />
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-[10px] font-bold text-paragraph">Plan Title</label>
                                <input v-model="plan.name" type="text" class="db-field-control bg-white h-8 text-xs" />
                            </div>
                            <div class="md:col-span-1">
                                <label class="block text-[10px] font-bold text-paragraph">Days</label>
                                <input v-model.number="plan.days" type="number" min="1" class="db-field-control bg-white h-8 text-xs" />
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-[10px] font-bold text-paragraph">Rate ₹/Meal</label>
                                <input v-model.number="plan.rate_per_meal" type="number" step="1" class="db-field-control bg-white h-8 text-xs" />
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-[10px] font-bold text-paragraph">Badge</label>
                                <input v-model="plan.badge" type="text" placeholder="Popular" class="db-field-control bg-white h-8 text-xs" />
                            </div>
                            <div class="md:col-span-3 flex items-center justify-end gap-2 pt-3">
                                <label class="flex items-center gap-1 font-semibold cursor-pointer">
                                    <input type="checkbox" v-model="plan.is_trial" />
                                    Trial
                                </label>
                                <label class="flex items-center gap-1 font-semibold cursor-pointer">
                                    <input type="checkbox" v-model="plan.enabled" />
                                    Active
                                </label>
                                <button type="button" @click="removeCustomPlan(idx)" class="px-2 py-1 rounded bg-red-50 text-red-700 font-bold">✕</button>
                            </div>
                            <div class="md:col-span-12">
                                <input v-model="plan.subtitle" type="text" placeholder="Plan subtitle / benefit summary" class="db-field-control bg-white h-8 text-xs" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. CALCULATOR PRICING & SLIDER BOUNDS -->
                <div class="p-4 rounded-xl bg-purple-50/60 border border-purple-200 space-y-4">
                    <div class="text-xs font-bold uppercase tracking-wider text-primary">
                        2. Price Calculator Rates &amp; Days Slider Bounds
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-6 gap-3">
                        <div>
                            <label class="db-field-title">Trial Rate (₹/meal)</label>
                            <input v-model="settingsForm.trial_rate_per_meal" type="number" step="1" class="db-field-control bg-white" />
                        </div>
                        <div>
                            <label class="db-field-title">Weekly Rate (₹/meal)</label>
                            <input v-model="settingsForm.weekly_rate_per_meal" type="number" step="1" class="db-field-control bg-white" />
                        </div>
                        <div>
                            <label class="db-field-title">Biweekly Rate (₹/meal)</label>
                            <input v-model="settingsForm.biweekly_rate_per_meal" type="number" step="1" class="db-field-control bg-white" />
                        </div>
                        <div>
                            <label class="db-field-title">Monthly Rate (₹/meal)</label>
                            <input v-model="settingsForm.monthly_rate_per_meal" type="number" step="1" class="db-field-control bg-white" />
                        </div>
                        <div>
                            <label class="db-field-title">Slider Min Days</label>
                            <input v-model="settingsForm.slider_min_days" type="number" min="1" max="30" class="db-field-control bg-white" />
                        </div>
                        <div>
                            <label class="db-field-title">Slider Max Days</label>
                            <input v-model="settingsForm.slider_max_days" type="number" min="7" max="180" class="db-field-control bg-white" />
                        </div>
                    </div>
                </div>

                <!-- 3. CUTOFFS & TRIAL DEFAULTS -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="db-field-title">Lunch Morning Cutoff (e.g., 09:30)</label>
                        <input v-model="settingsForm.lunch_cutoff_time" type="time" step="1" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Dinner Cutoff (e.g., 16:00)</label>
                        <input v-model="settingsForm.dinner_cutoff_time" type="time" step="1" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Delivery Days (1=Mon..7=Sun)</label>
                        <input v-model="settingsForm.delivery_days_mask" type="text" class="db-field-control" placeholder="1,2,3,4,5,6,7" />
                    </div>
                    <div>
                        <label class="db-field-title">Lunch Delivery Window</label>
                        <input v-model="settingsForm.lunch_delivery_window" type="text" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Dinner Delivery Window</label>
                        <input v-model="settingsForm.dinner_delivery_window" type="text" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Default Trial Days / Meals / Price (₹)</label>
                        <div class="flex gap-2">
                            <input v-model="settingsForm.default_trial_days" type="number" class="db-field-control" placeholder="Days" />
                            <input v-model="settingsForm.default_trial_meals" type="number" class="db-field-control" placeholder="Meals" />
                            <input v-model="settingsForm.default_trial_price" type="number" class="db-field-control" placeholder="Price" />
                        </div>
                    </div>
                </div>

                <!-- 4. PROMO & KITCHEN SUPPORT -->
                <div class="p-4 rounded-xl bg-slate-50 border space-y-4">
                    <div class="text-xs font-bold uppercase tracking-wider text-heading">
                        Promo Banner, Coupon &amp; Erode Kitchen Support
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="md:col-span-2">
                            <label class="db-field-title">Promo Banner Text</label>
                            <input v-model="settingsForm.promo_banner_text" type="text" class="db-field-control bg-white" />
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="db-field-title">Promo Code</label>
                                <input v-model="settingsForm.promo_code" type="text" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Discount %</label>
                                <input v-model="settingsForm.promo_discount_percent" type="number" min="0" max="80" class="db-field-control bg-white" />
                            </div>
                        </div>
                        <div>
                            <label class="db-field-title">Support / WhatsApp Phone</label>
                            <input v-model="settingsForm.support_phone" type="text" class="db-field-control bg-white" />
                        </div>
                        <div>
                            <label class="db-field-title">Nutrition Support Email</label>
                            <input v-model="settingsForm.support_email" type="email" class="db-field-control bg-white" />
                        </div>
                        <div>
                            <label class="db-field-title">Delivery Radius (km)</label>
                            <input v-model="settingsForm.delivery_radius_km" type="number" min="1" max="100" class="db-field-control bg-white" />
                        </div>
                        <div class="md:col-span-3">
                            <label class="db-field-title">Kitchen Address</label>
                            <input v-model="settingsForm.kitchen_address" type="text" class="db-field-control bg-white" />
                        </div>
                    </div>
                </div>

                <!-- 5. ADMIN UPI QR -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-center">
                    <div>
                        <label class="db-field-title">Admin UPI ID (Shown in Customer Portal &amp; App)</label>
                        <input v-model="settingsForm.upi_id" type="text" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Upload New Admin UPI QR Image</label>
                        <input type="file" @change="onQrFileChange" accept="image/*" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Current Customer Portal UPI QR</label>
                        <img v-if="settings.upi_qr_url" :src="settings.upi_qr_url" alt="UPI QR"
                            class="w-28 h-28 object-contain border rounded-lg p-1 bg-white" />
                    </div>
                </div>

                <div class="p-3 rounded-lg bg-slate-50 border text-xs">
                    <b>Google Form Webhook URL:</b>
                    <code class="ml-2 text-primary select-all">https://food.animazon.in/api/webhooks/google-form-lead</code>
                </div>
                <div>
                    <button type="submit" :disabled="busy" class="db-btn py-2.5 px-6 text-white bg-primary rounded-lg">
                        Save All Plans &amp; Global Settings
                    </button>
                </div>
            </form>
        </div>

        <!-- TAB 4: 4-WEEK ROTATING MENU -->
        <div v-if="activeTab === 'menu'" class="db-card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="db-card-title">4-Week Rotating Menu Schedule</h3>
                <div class="flex gap-2">
                    <button v-for="w in [1,2,3,4]" :key="w" @click="selectedWeek = w"
                        :class="selectedWeek === w ? 'bg-primary text-white' : 'bg-gray-100 text-heading'"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold">
                        Week {{ w }}
                    </button>
                </div>
            </div>
            <div class="db-table-responsive">
                <table class="db-table stripe">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th">Day</th>
                            <th class="db-table-head-th">Slot</th>
                            <th class="db-table-head-th">Preference</th>
                            <th class="db-table-head-th">Meal</th>
                            <th class="db-table-head-th">Macros (kcal / P / C / F)</th>
                            <th class="db-table-head-th">Action</th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body">
                        <tr v-for="m in weekMenu" :key="m.id" class="db-table-body-tr text-xs">
                            <td class="db-table-body-td font-semibold">Day {{ m.day_of_week }}</td>
                            <td class="db-table-body-td">{{ m.meal_slot }}</td>
                            <td class="db-table-body-td">{{ m.meal_preference }}</td>
                            <td class="db-table-body-td font-semibold text-heading">{{ m.meal_name }}</td>
                            <td class="db-table-body-td">{{ m.calories_kcal }} kcal | {{ m.protein_g }}g P | {{ m.carbs_g }}g C | {{ m.fat_g }}g F</td>
                            <td class="db-table-body-td">
                                <button @click="openMenuModal(m)" class="px-2.5 py-1 rounded bg-purple-50 text-primary border border-purple-200 font-semibold">
                                    Edit Dish
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- EDIT SUBSCRIBER PLAN & OVERRIDES MODAL -->
        <div v-if="overrideModal.open" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl my-6">
                <h3 class="text-lg font-bold text-heading mb-1">Edit Subscriber Plan &amp; Custom Overrides</h3>
                <p class="text-xs text-paragraph mb-4">
                    Customer: <b>{{ overrideModal.sub?.user?.name }}</b> (+91 {{ overrideModal.sub?.user?.phone }}) — customize plan tier, preference, health notes, or per-lead cutoffs.
                </p>
                <form @submit.prevent="saveOverrides" class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <label class="md:col-span-2 flex items-center gap-2 font-semibold">
                        <input type="checkbox" v-model="overrideModal.form.is_trial" />
                        Mark as Trial Plan
                    </label>
                    <div>
                        <label class="db-field-title">Plan Code</label>
                        <select v-model="overrideModal.form.plan_code" class="db-field-control">
                            <option v-for="p in plansEditor" :key="p.code" :value="p.code">{{ p.name }} ({{ p.code }})</option>
                            <option value="custom">custom</option>
                        </select>
                    </div>
                    <div>
                        <label class="db-field-title">Meal Preference</label>
                        <select v-model="overrideModal.form.meal_preference" class="db-field-control">
                            <option value="Non-Veg">Non-Veg</option>
                            <option value="Veg">Veg</option>
                            <option value="Both">Both</option>
                        </select>
                    </div>
                    <div>
                        <label class="db-field-title">Meal Slot</label>
                        <select v-model="overrideModal.form.meal_slot" class="db-field-control">
                            <option value="Lunch">Lunch</option>
                            <option value="Dinner">Dinner</option>
                            <option value="Lunch & Dinner">Lunch &amp; Dinner</option>
                        </select>
                    </div>
                    <div>
                        <label class="db-field-title">Fitness Goal</label>
                        <input v-model="overrideModal.form.fitness_goal" type="text" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Allergies / Foods to Avoid</label>
                        <input v-model="overrideModal.form.allergies_avoid" type="text" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Medical Conditions</label>
                        <input v-model="overrideModal.form.medical_conditions" type="text" class="db-field-control" />
                    </div>
                    <div class="md:col-span-2">
                        <label class="db-field-title">Delivery Address</label>
                        <input v-model="overrideModal.form.delivery_address" type="text" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Custom Lunch Cutoff</label>
                        <input v-model="overrideModal.form.custom_lunch_cutoff" type="time" step="1" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Custom Dinner Cutoff</label>
                        <input v-model="overrideModal.form.custom_dinner_cutoff" type="time" step="1" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Custom Delivery Window</label>
                        <input v-model="overrideModal.form.custom_delivery_window" type="text" placeholder="e.g. 1:00 PM - 2:00 PM" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Custom Duration (Days)</label>
                        <input v-model="overrideModal.form.custom_duration_days" type="number" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Custom Total Meals</label>
                        <input v-model="overrideModal.form.custom_total_meals" type="number" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Custom Rate / Meal (₹)</label>
                        <input v-model="overrideModal.form.custom_price_per_meal" type="number" step="0.01" class="db-field-control" />
                    </div>
                    <div class="md:col-span-2 flex justify-end gap-2 mt-4">
                        <button type="button" @click="overrideModal.open = false" class="px-4 py-2 rounded-lg bg-gray-100 text-heading">Cancel</button>
                        <button type="submit" :disabled="busy" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold">Save Subscriber Plan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- CREATE NEW SUBSCRIBER / TRIAL MODAL -->
        <div v-if="createSubModal.open" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl my-6">
                <h3 class="text-lg font-bold text-heading mb-1">Add New Subscriber / Custom Plan</h3>
                <p class="text-xs text-paragraph mb-4">Manually create a subscription or trial plan for a walk-in or phone lead.</p>
                <form @submit.prevent="saveNewSubscriber" class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="db-field-title">Customer Name *</label>
                        <input v-model="createSubModal.form.name" required type="text" placeholder="e.g. Karthik Selvam" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Mobile Number *</label>
                        <input v-model="createSubModal.form.phone" required type="text" placeholder="9842212345" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Select Plan Tier</label>
                        <select v-model="createSubModal.form.plan_code" @change="onCreatePlanSelect" class="db-field-control">
                            <option v-for="p in plansEditor" :key="p.code" :value="p.code">{{ p.name }} ({{ p.days }}d • ₹{{ p.rate_per_meal }}/meal)</option>
                        </select>
                    </div>
                    <div>
                        <label class="db-field-title">Duration (Days)</label>
                        <input v-model.number="createSubModal.form.duration_days" required type="number" min="1" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Meal Preference</label>
                        <select v-model="createSubModal.form.meal_preference" class="db-field-control">
                            <option value="Non-Veg">Non-Veg</option>
                            <option value="Veg">Veg</option>
                            <option value="Both">Both</option>
                        </select>
                    </div>
                    <div>
                        <label class="db-field-title">Meal Slot</label>
                        <select v-model="createSubModal.form.meal_slot" class="db-field-control">
                            <option value="Lunch">Lunch</option>
                            <option value="Dinner">Dinner</option>
                            <option value="Lunch & Dinner">Lunch &amp; Dinner (2 Meals/Day)</option>
                        </select>
                    </div>
                    <div>
                        <label class="db-field-title">Start Date</label>
                        <input v-model="createSubModal.form.start_date" required type="date" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Fitness Goal</label>
                        <input v-model="createSubModal.form.fitness_goal" type="text" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Allergies / Foods to Avoid</label>
                        <input v-model="createSubModal.form.allergies_avoid" type="text" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Medical Conditions</label>
                        <input v-model="createSubModal.form.medical_conditions" type="text" class="db-field-control" />
                    </div>
                    <div class="md:col-span-2">
                        <label class="db-field-title">Delivery Address (Erode) *</label>
                        <input v-model="createSubModal.form.delivery_address" required type="text" class="db-field-control" />
                    </div>
                    <label class="md:col-span-2 flex items-center gap-2 font-semibold">
                        <input type="checkbox" v-model="createSubModal.form.activate_now" />
                        Verify &amp; Activate Immediately (Generate Daily Meal Schedule Now)
                    </label>
                    <div class="md:col-span-2 flex justify-end gap-2 mt-4">
                        <button type="button" @click="createSubModal.open = false" class="px-4 py-2 rounded-lg bg-gray-100 text-heading">Cancel</button>
                        <button type="submit" :disabled="busy" class="px-4 py-2 rounded-lg bg-emerald-600 text-white font-semibold">Create Subscriber</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- EDIT ROTATING MENU DISH MODAL -->
        <div v-if="menuModal.open" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-xl">
                <h3 class="text-lg font-bold text-heading mb-1">Edit Rotating Menu Dish</h3>
                <p class="text-xs text-paragraph mb-4">
                    Week {{ menuModal.form.week_number }} • Day {{ menuModal.form.day_of_week }} • {{ menuModal.form.meal_slot }} ({{ menuModal.form.meal_preference }})
                </p>
                <form @submit.prevent="saveMenuItem" class="grid grid-cols-2 gap-3 text-xs">
                    <div class="col-span-2">
                        <label class="db-field-title">Dish / Plate Contents *</label>
                        <textarea v-model="menuModal.form.meal_name" required rows="2" class="db-field-control"></textarea>
                    </div>
                    <div>
                        <label class="db-field-title">Calories (kcal)</label>
                        <input v-model.number="menuModal.form.calories_kcal" required type="number" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Protein (g)</label>
                        <input v-model.number="menuModal.form.protein_g" required type="number" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Carbs (g)</label>
                        <input v-model.number="menuModal.form.carbs_g" required type="number" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Fats (g)</label>
                        <input v-model.number="menuModal.form.fat_g" required type="number" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Fiber (g)</label>
                        <input v-model.number="menuModal.form.fiber_g" type="number" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Dietary Tags</label>
                        <input v-model="menuModal.form.dietary_tags" type="text" class="db-field-control" />
                    </div>
                    <div class="col-span-2">
                        <label class="db-field-title">Allergens &amp; Diet Info</label>
                        <input v-model="menuModal.form.allergen_info" type="text" class="db-field-control" />
                    </div>
                    <div class="col-span-2 flex justify-end gap-2 mt-3">
                        <button type="button" @click="menuModal.open = false" class="px-4 py-2 rounded-lg bg-gray-100 text-heading">Cancel</button>
                        <button type="submit" :disabled="busy" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold">Save Dish</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ADMIN SUBSCRIBER MEAL PLANNER MODAL -->
        <div v-if="plannerModal.open" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-4xl w-full p-6 shadow-2xl max-h-[90vh] flex flex-col gap-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-lg font-bold text-heading">
                            Subscription Meal Planner — {{ plannerModal.sub?.user?.name }}
                        </h3>
                        <p class="text-xs text-paragraph">
                            {{ plannerModal.sub?.plan_code }} • {{ plannerModal.sub?.meal_preference }} • {{ plannerModal.sub?.meal_slot }} — Auto-plan whole schedule or swap individual boxes.
                        </p>
                    </div>
                    <button @click="plannerModal.open = false" class="px-3 py-1 rounded-lg bg-gray-100 font-bold">✕</button>
                </div>

                <div class="flex flex-wrap gap-2 text-xs">
                    <button v-for="st in adminPlannerStrategies" :key="st.key"
                        @click="adminAutoPlan(st.key)" :disabled="busy"
                        class="px-3 py-1.5 rounded-lg bg-purple-50 text-primary border border-purple-200 font-semibold hover:bg-primary hover:text-white transition">
                        {{ st.label }}
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto space-y-2 pr-1">
                    <div v-for="d in plannerModal.deliveries" :key="d.id"
                        class="p-3 rounded-xl border text-xs grid grid-cols-1 md:grid-cols-12 gap-2 items-center"
                        :class="d.is_customized ? 'bg-purple-50/40 border-purple-300' : 'bg-white'">
                        <div class="md:col-span-3">
                            <div class="font-bold text-heading">{{ d.delivery_date }} • {{ d.meal_slot }}</div>
                            <span class="uppercase text-[10px] font-bold" :class="d.status === 'skipped' ? 'text-red-600' : 'text-emerald-700'">
                                {{ d.status }}
                            </span>
                        </div>
                        <div class="md:col-span-5">
                            <select v-if="d.status === 'scheduled' || d.status === 'paused'"
                                v-model="d._editMenuId"
                                class="db-field-control text-xs h-8">
                                <option v-for="m in uniquePlannerDishes" :key="m.id" :value="m.id">
                                    {{ m.meal_preference }} • {{ m.meal_name }} ({{ m.calories_kcal }} kcal / {{ m.protein_g }}g P)
                                </option>
                            </select>
                            <div v-else class="font-semibold text-heading">{{ d.planned_meal_name }}</div>
                        </div>
                        <div class="md:col-span-2">
                            <input v-if="d.status === 'scheduled' || d.status === 'paused'"
                                v-model="d._editNotes" type="text" placeholder="Prep note..." class="db-field-control text-xs h-8" />
                        </div>
                        <div class="md:col-span-2 text-right">
                            <button v-if="d.status === 'scheduled' || d.status === 'paused'"
                                @click="saveAdminPlannerRow(d)" :disabled="busy"
                                class="px-3 py-1.5 rounded-lg bg-primary text-white font-semibold">
                                Save Box
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import axios from "axios";

export default {
    name: "MealSubscriptionDashboardComponent",
    data() {
        return {
            activeTab: "subscribers",
            tabs: [
                { key: "subscribers", label: "Subscribers & Leads" },
                { key: "kitchen", label: "VOC Park Kitchen Prep" },
                { key: "settings", label: "Plans Customizer, Cutoffs & UPI QR" },
                { key: "menu", label: "4-Week Rotating Menu" },
            ],
            busy: false,
            notice: "",
            noticeError: false,
            summary: null,
            subscriptions: [],
            settings: {},
            settingsForm: {},
            plansEditor: [],
            qrFile: null,
            filters: { search: "", status: "", payment_status: "" },
            kitchenDate: new Date().toISOString().slice(0, 10),
            kitchenSlot: "",
            kitchen: { counts: null, deliveries: [] },
            rotatingMenu: [],
            selectedWeek: 1,
            overrideModal: {
                open: false,
                sub: null,
                form: {},
            },
            createSubModal: {
                open: false,
                form: {},
            },
            menuModal: {
                open: false,
                item: null,
                form: {},
            },
            plannerModal: {
                open: false,
                sub: null,
                deliveries: [],
            },
            adminPlannerStrategies: [
                { key: "high_protein", label: "Auto-Plan: High Protein" },
                { key: "low_carb_fat_burn", label: "Auto-Plan: Fat Burn" },
                { key: "tamil_traditional", label: "Auto-Plan: Tamil Traditional" },
                { key: "pure_veg", label: "Auto-Plan: Pure Veg" },
                { key: "balanced", label: "Reset 4-Wk Rotation" },
            ],
        };
    },
    computed: {
        weekMenu() {
            return this.rotatingMenu.filter((m) => Number(m.week_number) === this.selectedWeek);
        },
        uniquePlannerDishes() {
            const seen = new Set();
            return this.rotatingMenu.filter((m) => {
                const k = `${m.meal_name}|${m.meal_preference}`;
                if (seen.has(k)) return false;
                seen.add(k);
                return true;
            });
        },
    },
    mounted() {
        this.refreshAll();
    },
    methods: {
        flash(msg, isError = false) {
            this.notice = msg;
            this.noticeError = isError;
        },
        hasAlert(sub) {
            const a = (sub.health_profile?.allergies_avoid || "").trim().toLowerCase();
            const m = (sub.health_profile?.medical_conditions || "").trim().toLowerCase();
            const none = ["", "none", "nil", "no", "na", "nothing"];
            return !none.includes(a) || !none.includes(m);
        },
        async refreshAll() {
            await Promise.all([
                this.loadSummary(),
                this.loadSubscriptions(),
                this.loadSettings(),
                this.loadKitchenSheet(),
                this.loadRotatingMenu(),
            ]);
        },
        async loadSummary() {
            const res = await axios.get("admin/meal-subscriptions/summary");
            this.summary = res.data.data;
        },
        async loadSubscriptions() {
            const res = await axios.get("admin/meal-subscriptions", { params: this.filters });
            this.subscriptions = res.data.data;
        },
        async loadSettings() {
            const res = await axios.get("admin/meal-subscriptions/settings");
            this.settings = res.data.data || {};
            this.settingsForm = { ...this.settings };
            const catalog = this.settings.plans_catalog || this.settings.custom_plans_json || [];
            this.plansEditor = Array.isArray(catalog)
                ? catalog.map((p) => ({
                      code: p.code || "custom",
                      name: p.name || "Custom Plan",
                      days: Number(p.days || 7),
                      rate_per_meal: Number(p.rate_per_meal || 220),
                      badge: p.badge || "",
                      subtitle: p.subtitle || p.description || "",
                      is_trial: !!p.is_trial,
                      enabled: p.enabled !== false,
                  }))
                : [];
        },
        goToPlanCreator() {
            this.activeTab = "settings";
            this.addCustomPlan();
            this.flash("Added a new plan card below. Edit its Name/Days/Rate and click 'Save All Plans & Settings'.");
        },
        addCustomPlan() {
            this.plansEditor.push({
                code: `plan_${this.plansEditor.length + 1}`,
                name: "Custom Macro Plan",
                days: 15,
                rate_per_meal: Number(this.settingsForm.biweekly_rate_per_meal || 210),
                badge: "Custom",
                subtitle: "Flexible macro-counted Fit Panther subscription.",
                is_trial: false,
                enabled: true,
            });
        },
        removeCustomPlan(idx) {
            this.plansEditor.splice(idx, 1);
        },
        openCreateSubscriberModal() {
            const firstPlan = this.plansEditor[0] || { code: "trial", days: 4 };
            this.createSubModal = {
                open: true,
                form: {
                    name: "",
                    phone: "",
                    plan_code: firstPlan.code || "trial",
                    duration_days: Number(firstPlan.days || 4),
                    meal_preference: "Non-Veg",
                    meal_slot: "Lunch",
                    start_date: new Date().toISOString().slice(0, 10),
                    fitness_goal: "Hitting my daily protein requirement",
                    allergies_avoid: "None",
                    medical_conditions: "Nothing",
                    delivery_address: "789 Perundurai Road, Erode, Tamil Nadu 638011",
                    activate_now: true,
                },
            };
        },
        onCreatePlanSelect() {
            const found = this.plansEditor.find((p) => p.code === this.createSubModal.form.plan_code);
            if (found && found.days) {
                this.createSubModal.form.duration_days = Number(found.days);
            }
        },
        async saveNewSubscriber() {
            this.busy = true;
            try {
                const f = this.createSubModal.form;
                await axios.post("admin/meal-subscriptions", {
                    ...f,
                    meals_per_day: f.meal_slot === "Lunch & Dinner" ? "2 Meal/Day" : "1 Meal/Day",
                    is_trial: f.plan_code === "trial" ? 1 : 0,
                });
                this.createSubModal.open = false;
                this.flash("Subscriber created successfully.");
                await this.refreshAll();
            } catch (e) {
                this.flash(e.response?.data?.message || "Failed to create subscriber.", true);
            } finally {
                this.busy = false;
            }
        },
        openMenuModal(item) {
            this.menuModal = {
                open: true,
                item,
                form: { ...item },
            };
        },
        async saveMenuItem() {
            this.busy = true;
            try {
                await axios.put(`admin/meal-subscriptions/rotating-menu/${this.menuModal.item.id}`, this.menuModal.form);
                this.menuModal.open = false;
                this.flash("Updated rotating menu dish & macros.");
                await this.loadRotatingMenu();
            } catch (e) {
                this.flash(e.response?.data?.message || "Failed to update menu dish.", true);
            } finally {
                this.busy = false;
            }
        },
        async loadKitchenSheet() {
            const res = await axios.get("admin/meal-subscriptions/kitchen-sheet", {
                params: { date: this.kitchenDate, meal_slot: this.kitchenSlot },
            });
            this.kitchen = res.data.data;
        },
        async loadRotatingMenu() {
            const res = await axios.get("admin/meal-subscriptions/rotating-menu");
            this.rotatingMenu = res.data.data || [];
        },
        async verifyActivate(sub) {
            this.busy = true;
            try {
                await axios.post(`admin/meal-subscriptions/${sub.id}/verify-activate`, {
                    amount_paid: sub.total_amount,
                });
                this.flash(`Activated plan for ${sub.user?.name}.`);
                await this.refreshAll();
            } catch (e) {
                this.flash(e.response?.data?.message || "Activation failed.", true);
            } finally {
                this.busy = false;
            }
        },
        async togglePause(sub) {
            this.busy = true;
            try {
                await axios.post(`admin/meal-subscriptions/${sub.id}/pause`, {
                    pause: sub.status !== "paused",
                });
                this.flash(`Updated pause status for ${sub.user?.name}.`);
                await this.refreshAll();
            } finally {
                this.busy = false;
            }
        },
        openOverrideModal(sub) {
            this.overrideModal = {
                open: true,
                sub,
                form: {
                    is_trial: !!sub.is_trial,
                    plan_code: sub.plan_code || "trial",
                    meal_preference: sub.meal_preference || "Non-Veg",
                    meal_slot: sub.meal_slot || "Lunch",
                    delivery_address: sub.delivery_address || "",
                    fitness_goal: sub.health_profile?.fitness_goal || "",
                    allergies_avoid: sub.health_profile?.allergies_avoid || "None",
                    medical_conditions: sub.health_profile?.medical_conditions || "Nothing",
                    custom_lunch_cutoff: sub.custom_lunch_cutoff || "",
                    custom_dinner_cutoff: sub.custom_dinner_cutoff || "",
                    custom_delivery_window: sub.custom_delivery_window || "",
                    custom_duration_days: sub.custom_duration_days || "",
                    custom_total_meals: sub.custom_total_meals || "",
                    custom_price_per_meal: sub.custom_price_per_meal || "",
                },
            };
        },
        async saveOverrides() {
            this.busy = true;
            try {
                const payload = {};
                Object.entries(this.overrideModal.form).forEach(([k, v]) => {
                    payload[k] = v === "" ? null : v;
                });
                await axios.put(`admin/meal-subscriptions/${this.overrideModal.sub.id}/overrides`, payload);
                this.overrideModal.open = false;
                this.flash("Saved per-lead overrides.");
                await this.refreshAll();
            } catch (e) {
                this.flash(e.response?.data?.message || "Failed to save overrides.", true);
            } finally {
                this.busy = false;
            }
        },
        async setDeliveryStatus(delivery, status) {
            this.busy = true;
            try {
                await axios.post(`admin/meal-subscriptions/deliveries/${delivery.id}/status`, { status });
                this.flash(`Delivery #${delivery.id} marked ${status}.`);
                await Promise.all([this.loadKitchenSheet(), this.loadSubscriptions(), this.loadSummary()]);
            } finally {
                this.busy = false;
            }
        },
        onQrFileChange(e) {
            this.qrFile = e.target.files?.[0] || null;
        },
        async saveSettings() {
            this.busy = true;
            try {
                const fd = new FormData();
                [
                    "lunch_cutoff_time",
                    "dinner_cutoff_time",
                    "lunch_delivery_window",
                    "dinner_delivery_window",
                    "default_trial_days",
                    "default_trial_meals",
                    "default_trial_price",
                    "trial_rate_per_meal",
                    "weekly_rate_per_meal",
                    "biweekly_rate_per_meal",
                    "monthly_rate_per_meal",
                    "slider_min_days",
                    "slider_max_days",
                    "delivery_radius_km",
                    "support_phone",
                    "support_email",
                    "kitchen_address",
                    "promo_banner_text",
                    "promo_code",
                    "promo_discount_percent",
                    "delivery_days_mask",
                    "upi_id",
                ].forEach((k) => {
                    if (this.settingsForm[k] !== undefined && this.settingsForm[k] !== null) {
                        fd.append(k, this.settingsForm[k]);
                    }
                });
                fd.append("custom_plans_json", JSON.stringify(this.plansEditor));
                if (this.qrFile) {
                    fd.append("upi_qr_image", this.qrFile);
                }
                await axios.post("admin/meal-subscriptions/settings", fd);
                this.qrFile = null;
                this.flash("Saved global subscription settings.");
                await this.loadSettings();
            } catch (e) {
                this.flash(e.response?.data?.message || "Failed to update settings.", true);
            } finally {
                this.busy = false;
            }
        },
        async simulateGoogleFormLead() {
            this.busy = true;
            try {
                const rand = Math.floor(1000 + Math.random() * 9000);
                await axios.post("webhooks/google-form-lead", {
                    google_form_response_id: `demo-sim-${Date.now()}`,
                    Name: `Erode Demo Lead ${rand}`,
                    Age: "28",
                    "Fitness Goal": "Hitting my daily protein requirement",
                    GENDER: "MALE",
                    "Height & Weight": "175 cm / 72 kg",
                    "Meal Preference": "Non-Veg",
                    "Any Allergies & Foods to Avoid": "No Peanuts",
                    "Medical Conditions": "Nothing",
                    "Starting Date": new Date().toISOString().slice(0, 10),
                    "Meal Plan": "1 Meal/Day",
                    Duration: "4 Days",
                    "Meal Type": "Lunch",
                    "Delivery Address:": "VOC Park Road, Erode 638001",
                    "Phone Number": `984221${rand}`,
                });
                this.flash("Simulated Google Form webhook ingested a new Trial lead.");
                await this.refreshAll();
            } catch (e) {
                this.flash(e.response?.data?.message || "Webhook simulation failed.", true);
            } finally {
                this.busy = false;
            }
        },
        printBoxLabels() {
            const rows = (this.kitchen.deliveries || []).filter((d) => !["skipped", "paused", "cancelled"].includes(d.status));
            const html = rows
                .map(
                    (d) => `<div style="border:2px solid #111;padding:12px;margin:8px;width:340px;font-family:sans-serif;page-break-inside:avoid;">
                    <div style="font-size:16px;font-weight:bold;">FitPanther • ${d.meal_slot}</div>
                    <div><b>${d.user?.name || ""}</b> (+91 ${d.user?.phone || ""})</div>
                    <div>Pref: ${d.meal_preference || d.subscription?.meal_preference || ""} | Goal: ${d.subscription?.health_profile?.fitness_goal || ""}</div>
                    ${d.planned_meal_name ? `<div style="margin-top:4px;font-weight:bold;">Dish: ${d.planned_meal_name} (${d.calories_kcal || 0} kcal, ${d.protein_g || 0}g P)</div>` : ""}
                    ${d.customization_notes ? `<div style="margin-top:2px;color:#4338ca;font-weight:bold;">Prep Note: ${d.customization_notes}</div>` : ""}
                    ${d.allergy_flag ? `<div style="color:#b91c1c;font-weight:bold;margin-top:4px;">ALLERGY/MED: ${d.subscription?.health_profile?.allergies_avoid || ""} | ${d.subscription?.health_profile?.medical_conditions || ""}</div>` : ""}
                    <div style="margin-top:6px;font-size:12px;">${d.delivery_address || ""}</div>
                </div>`
                )
                .join("");
            const w = window.open("", "_blank");
            if (w) {
                w.document.write(`<html><body>${html || "<p>No active boxes for selected date.</p>"}</body></html>`);
                w.document.close();
                w.print();
            }
        },
        async openAdminPlanner(sub) {
            this.busy = true;
            try {
                const res = await axios.get(`admin/meal-subscriptions/${sub.id}`);
                const full = res.data.data;
                this.plannerModal = {
                    open: true,
                    sub: full,
                    deliveries: (full.daily_deliveries || []).map((d) => ({
                        ...d,
                        _editMenuId: d.rotating_menu_id || (this.uniquePlannerDishes[0]?.id ?? null),
                        _editNotes: d.customization_notes || "",
                    })),
                };
            } finally {
                this.busy = false;
            }
        },
        async saveAdminPlannerRow(delivery) {
            this.busy = true;
            try {
                await axios.post(`admin/meal-subscriptions/${this.plannerModal.sub.id}/planner/customize`, {
                    delivery_id: delivery.id,
                    rotating_menu_id: delivery._editMenuId,
                    customization_notes: delivery._editNotes,
                });
                this.flash(`Updated ${delivery.delivery_date} ${delivery.meal_slot} dish.`);
                await this.openAdminPlanner(this.plannerModal.sub);
                await this.loadKitchenSheet();
            } catch (e) {
                this.flash(e.response?.data?.message || "Failed to update planner box.", true);
            } finally {
                this.busy = false;
            }
        },
        async adminAutoPlan(strategy) {
            this.busy = true;
            try {
                await axios.post(`admin/meal-subscriptions/${this.plannerModal.sub.id}/planner/auto-plan`, { strategy });
                this.flash("Auto-planned all upcoming meals by strategy.");
                await this.openAdminPlanner(this.plannerModal.sub);
                await this.loadKitchenSheet();
            } catch (e) {
                this.flash(e.response?.data?.message || "Auto-plan failed.", true);
            } finally {
                this.busy = false;
            }
        },
    },
};
</script>

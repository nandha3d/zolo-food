<template>
    <div v-if="hasAccess" class="mb-8 space-y-5">
        <!-- Header Bar -->
        <div class="rounded-2xl bg-gradient-to-r from-[#2A0845] via-[#43126B] to-[#5B21B6] text-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-white/15 text-[11px] font-bold text-[#FACC15] mb-1.5">
                        <i class="fa-solid fa-fire-burner text-[10px]"></i>
                        <span>SUBSCRIPTION-FIRST OPERATIONS</span>
                    </div>
                    <h3 class="text-xl sm:text-2xl font-extrabold tracking-tight">FitPanther Daily Subscription Overview</h3>
                    <p class="text-xs text-purple-100 mt-0.5">
                        Showing counts for <b>{{ dayMode === 'tomorrow' ? 'Tomorrow' : 'Today' }} ({{ summary.date || selectedDate }})</b> — automatically excludes skipped and paused meals.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex rounded-full bg-white/15 p-1 border border-white/20">
                        <button type="button" @click="setDayMode('today')"
                            :class="dayMode === 'today' ? 'bg-[#FACC15] text-[#1A0B2E] font-extrabold shadow-xs' : 'text-white hover:bg-white/10 font-semibold'"
                            class="px-3.5 py-1.5 rounded-full text-xs transition-colors">
                            Today
                        </button>
                        <button type="button" @click="setDayMode('tomorrow')"
                            :class="dayMode === 'tomorrow' ? 'bg-[#FACC15] text-[#1A0B2E] font-extrabold shadow-xs' : 'text-white hover:bg-white/10 font-semibold'"
                            class="px-3.5 py-1.5 rounded-full text-xs transition-colors">
                            Tomorrow
                        </button>
                    </div>

                    <router-link :to="{ name: 'admin.mealSubscriptions.kitchen' }"
                        class="px-3.5 py-2 rounded-full text-xs font-bold bg-white text-[#1A0B2E] hover:bg-purple-50 transition flex items-center gap-1.5">
                        <i class="fa-solid fa-kitchen-set text-[#5B21B6]"></i>
                        <span>Kitchen Dashboard</span>
                    </router-link>
                    <router-link :to="{ name: 'admin.mealSubscriptions.leads' }"
                        class="px-3.5 py-2 rounded-full text-xs font-bold bg-white/15 text-white border border-white/25 hover:bg-white/25 transition flex items-center gap-1.5">
                        <i class="fa-solid fa-user-plus"></i>
                        <span>New Leads CRM</span>
                    </router-link>
                    <router-link :to="{ name: 'admin.mealSubscriptions.subscribers' }"
                        class="px-3.5 py-2 rounded-full text-xs font-bold bg-white/15 text-white border border-white/25 hover:bg-white/25 transition flex items-center gap-1.5">
                        <i class="fa-solid fa-users"></i>
                        <span>Active Subscribers</span>
                    </router-link>
                    <button type="button" @click="copyPublicFormLink"
                        class="px-3.5 py-2 rounded-full text-xs font-bold bg-emerald-400 text-[#064E3B] hover:bg-emerald-300 transition flex items-center gap-1.5">
                        <i class="fa-regular fa-copy"></i>
                        <span>{{ copied ? 'Copied Link!' : 'Copy Public Form Link' }}</span>
                    </button>
                    <button type="button" @click="loadSummary" :disabled="loading"
                        class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center text-white transition"
                        title="Refresh counts">
                        <i class="fa-solid fa-rotate-right text-xs" :class="{ 'animate-spin': loading }"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Row 1: 5 Kitchen Order Cards for Selected Day -->
        <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-3.5">
            <div class="p-4 rounded-2xl bg-white border border-purple-200 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-600 uppercase">Total Orders</span>
                    <span class="w-8 h-8 rounded-lg bg-purple-100 text-[#5B21B6] flex items-center justify-center">
                        <i class="fa-solid fa-box-open text-sm"></i>
                    </span>
                </div>
                <div class="text-3xl font-extrabold text-[#1A0B2E] mt-2">{{ summary.today_total || 0 }}</div>
                <div class="text-xs text-slate-600 mt-1 font-medium">
                    Lunch: <b>{{ summary.today_lunch || 0 }}</b> • Dinner: <b>{{ summary.today_dinner || 0 }}</b>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-emerald-800 uppercase">Veg Orders</span>
                    <span class="w-8 h-8 rounded-lg bg-emerald-500 text-white flex items-center justify-center">
                        <i class="fa-solid fa-leaf text-sm"></i>
                    </span>
                </div>
                <div class="text-3xl font-extrabold text-emerald-950 mt-2">{{ summary.today_veg || 0 }}</div>
                <div class="text-xs text-emerald-800 mt-1 font-medium">
                    Lunch: <b>{{ summary.today_veg_lunch || 0 }}</b> • Dinner: <b>{{ summary.today_veg_dinner || 0 }}</b>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-rose-800 uppercase">Non-Veg Orders</span>
                    <span class="w-8 h-8 rounded-lg bg-rose-500 text-white flex items-center justify-center">
                        <i class="fa-solid fa-drumstick-bite text-sm"></i>
                    </span>
                </div>
                <div class="text-3xl font-extrabold text-rose-950 mt-2">{{ summary.today_non_veg || 0 }}</div>
                <div class="text-xs text-rose-800 mt-1 font-medium">
                    Lunch: <b>{{ summary.today_non_veg_lunch || 0 }}</b> • Dinner: <b>{{ summary.today_non_veg_dinner || 0 }}</b>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-amber-800 uppercase">Skipped / Paused</span>
                    <span class="w-8 h-8 rounded-lg bg-amber-500 text-white flex items-center justify-center">
                        <i class="fa-regular fa-circle-pause text-sm"></i>
                    </span>
                </div>
                <div class="text-3xl font-extrabold text-amber-950 mt-2">
                    {{ (summary.today_skipped || 0) + (summary.today_paused || 0) }}
                </div>
                <div class="text-xs text-amber-800 mt-1 font-medium">
                    Skipped: <b>{{ summary.today_skipped || 0 }}</b> • Paused: <b>{{ summary.today_paused || 0 }}</b>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-red-50 border-2 border-red-200 shadow-xs col-span-2 sm:col-span-1">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-red-800 uppercase">Allergy / Custom Meals</span>
                    <span class="w-8 h-8 rounded-lg bg-red-600 text-white flex items-center justify-center">
                        <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                    </span>
                </div>
                <div class="text-3xl font-extrabold text-red-950 mt-2">{{ summary.today_allergy || 0 }}</div>
                <div class="text-xs text-red-700 mt-1 font-semibold">Special kitchen attention</div>
            </div>
        </div>

        <!-- Row 2: 4 Business & Funnel Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
            <router-link :to="{ name: 'admin.mealSubscriptions.subscribers' }"
                class="p-4 rounded-2xl bg-white border border-slate-200 hover:border-purple-300 shadow-xs transition block">
                <div class="text-xs font-bold text-slate-500 uppercase">Active Subscribers</div>
                <div class="text-2xl font-extrabold text-heading mt-1">{{ summary.active_subscriptions || 0 }}</div>
                <div class="text-xs text-amber-700 font-semibold mt-1">
                    Expiring soon (&le;3 meals): <b>{{ summary.expiring_soon || 0 }}</b>
                </div>
            </router-link>

            <router-link :to="{ name: 'admin.mealSubscriptions.leads' }"
                class="p-4 rounded-2xl bg-white border border-slate-200 hover:border-indigo-300 shadow-xs transition block">
                <div class="text-xs font-bold text-slate-500 uppercase">New Leads (CRM)</div>
                <div class="text-2xl font-extrabold text-[#5B21B6] mt-1">{{ summary.lead_count || 0 }}</div>
                <div class="text-xs text-amber-700 font-semibold mt-1">
                    Waiting Payment Check: <b>{{ summary.pending_qr_verifications || 0 }}</b>
                </div>
            </router-link>

            <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
                <div class="text-xs font-bold text-slate-500 uppercase mb-2">Delivery Progress</div>
                <div class="flex flex-wrap gap-1.5 text-[11px] font-semibold">
                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700">Pending: {{ statusBreakdown.scheduled || 0 }}</span>
                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900">Cooking: {{ statusBreakdown.kitchen_prep || 0 }}</span>
                    <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-900">Packed: {{ statusBreakdown.packed || 0 }}</span>
                    <span class="px-2 py-0.5 rounded bg-sky-100 text-sky-900">On Way: {{ statusBreakdown.out_for_delivery || 0 }}</span>
                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">Done: {{ statusBreakdown.delivered || 0 }}</span>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs">
                <div class="text-xs font-bold text-slate-500 uppercase">Subscription Revenue</div>
                <div class="text-2xl font-extrabold text-emerald-700 mt-1">₹{{ Number(summary.total_revenue || 0).toLocaleString('en-IN') }}</div>
                <div class="text-xs text-slate-600 mt-1">
                    Tomorrow Scheduled: <b>{{ summary.tomorrow_total || 0 }} meals</b>
                    <span class="text-[11px]">(Veg {{ summary.tomorrow_veg || 0 }} / Non-Veg {{ summary.tomorrow_non_veg || 0 }})</span>
                </div>
            </div>
        </div>

        <!-- Row 3: 2 Action Panels -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <!-- Left: What Kitchen Needs to Cook (Dish Batch Count) -->
            <div class="rounded-2xl bg-white border border-slate-200 p-4 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <div>
                            <h4 class="text-sm font-extrabold text-heading">What Kitchen Needs to Cook (Dish Batch Count)</h4>
                            <p class="text-[11px] text-paragraph">Live box totals grouped by dish, Veg/Non-Veg, and meal time.</p>
                        </div>
                        <router-link :to="{ name: 'admin.mealSubscriptions.kitchen' }"
                            class="px-3 py-1.5 rounded-lg bg-[#5B21B6] text-white text-xs font-bold hover:opacity-90 shrink-0">
                            Open Full Kitchen Sheet &rarr;
                        </router-link>
                    </div>

                    <div v-if="!(summary.dish_prep_summary || []).length" class="p-4 rounded-xl bg-slate-50 text-xs text-paragraph text-center">
                        No active meal boxes scheduled for {{ dayMode === 'tomorrow' ? 'tomorrow' : 'today' }}.
                    </div>

                    <div v-else class="space-y-2 max-h-72 overflow-y-auto pr-1">
                        <div v-for="(dish, i) in summary.dish_prep_summary" :key="i"
                            class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="px-2.5 py-1 rounded-lg bg-[#5B21B6] text-white text-xs font-extrabold shrink-0">
                                    {{ dish.count }} &times;
                                </span>
                                <span class="text-xs font-bold text-heading truncate">{{ dish.dish_name }}</span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                    :class="dish.meal_preference === 'Veg' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'">
                                    {{ dish.meal_preference }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800">
                                    {{ dish.meal_slot }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Action Needed by Team (Leads & Renewals) -->
            <div class="rounded-2xl bg-white border border-slate-200 p-4 shadow-xs space-y-4">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <h4 class="text-sm font-extrabold text-heading">New Leads &amp; Payment Checks Waiting</h4>
                        <router-link :to="{ name: 'admin.mealSubscriptions.leads' }"
                            class="text-xs font-bold text-[#5B21B6] hover:underline">
                            Open Leads CRM &rarr;
                        </router-link>
                    </div>
                    <div v-if="!(summary.action_leads || []).length" class="p-3 rounded-xl bg-emerald-50 text-xs text-emerald-800">
                        All recent leads approved and paid.
                    </div>
                    <div v-else class="space-y-2">
                        <div v-for="lead in summary.action_leads" :key="`lead-${lead.id}`"
                            class="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-xl bg-purple-50/50 border border-purple-100 text-xs">
                            <div>
                                <div class="font-bold text-heading">{{ lead.name }}</div>
                                <div class="text-[11px] text-paragraph">
                                    <a v-if="lead.phone" :href="`tel:+91${lead.phone}`" class="text-[#5B21B6] font-semibold hover:underline">+91 {{ lead.phone }}</a>
                                    • {{ friendlyPlan(lead.plan_code, lead.duration_days) }} • ₹{{ Number(lead.total_amount || 0).toFixed(0) }}
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold"
                                    :class="lead.payment_status === 'verification_pending' ? 'bg-amber-100 text-amber-900' : 'bg-slate-200 text-slate-700'">
                                    {{ friendlyPayment(lead.payment_status) }}
                                </span>
                                <router-link :to="{ name: 'admin.mealSubscriptions.leads' }"
                                    class="px-2.5 py-1 rounded bg-emerald-600 text-white text-[11px] font-bold hover:bg-emerald-700">
                                    Review
                                </router-link>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <h4 class="text-sm font-extrabold text-heading">Subscribers Expiring Soon (&le;3 Meals Left)</h4>
                        <router-link :to="{ name: 'admin.mealSubscriptions.subscribers' }"
                            class="text-xs font-bold text-[#5B21B6] hover:underline">
                            Open Subscribers &rarr;
                        </router-link>
                    </div>
                    <div v-if="!(summary.expiring_subscribers || []).length" class="p-3 rounded-xl bg-slate-50 text-xs text-paragraph">
                        No active plans expiring within 3 meals.
                    </div>
                    <div v-else class="space-y-2">
                        <div v-for="sub in summary.expiring_subscribers" :key="`exp-${sub.id}`"
                            class="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-xl bg-amber-50/70 border border-amber-200 text-xs">
                            <div>
                                <div class="font-bold text-heading">{{ sub.name }}</div>
                                <div class="text-[11px] text-paragraph">
                                    <a v-if="sub.phone" :href="`tel:+91${sub.phone}`" class="text-[#5B21B6] font-semibold hover:underline">+91 {{ sub.phone }}</a>
                                    • Ends: {{ sub.end_date }}
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-amber-200 text-amber-950 font-extrabold text-[11px]">
                                {{ sub.meals_remaining }} / {{ sub.total_meals }} meals left
                            </span>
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
    name: "SubscriptionDashboardOverviewComponent",
    data() {
        return {
            hasAccess: true,
            loading: false,
            copied: false,
            dayMode: "today",
            summary: {},
        };
    },
    computed: {
        selectedDate() {
            const d = new Date();
            if (this.dayMode === "tomorrow") {
                d.setDate(d.getDate() + 1);
            }
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, "0");
            const day = String(d.getDate()).padStart(2, "0");
            return `${y}-${m}-${day}`;
        },
        statusBreakdown() {
            return this.summary?.today_status_breakdown || {};
        },
        publicFormUrl() {
            const origin = typeof window !== "undefined" && window.location?.origin
                ? window.location.origin
                : "https://food.animazon.in";
            return `${origin}/subscription-form`;
        },
    },
    mounted() {
        this.loadSummary();
    },
    methods: {
        setDayMode(mode) {
            this.dayMode = mode;
            this.loadSummary();
        },
        async loadSummary() {
            this.loading = true;
            try {
                const res = await axios.get("admin/meal-subscriptions/summary", {
                    params: { date: this.selectedDate },
                });
                this.summary = res.data?.data || {};
                this.hasAccess = true;
            } catch (e) {
                if (e?.response?.status === 403) {
                    this.hasAccess = false;
                }
            } finally {
                this.loading = false;
            }
        },
        async copyPublicFormLink() {
            const url = this.publicFormUrl;
            try {
                if (navigator?.clipboard?.writeText) {
                    await navigator.clipboard.writeText(url);
                }
                this.copied = true;
                setTimeout(() => {
                    this.copied = false;
                }, 2000);
            } catch {
                this.copied = true;
            }
        },
        friendlyPlan(code, days) {
            const map = {
                trial: "Trial Plan",
                weekly_7d: "Weekly Plan",
                biweekly_14d: "2-Week Plan",
                monthly_30d: "Monthly Plan",
            };
            const label = map[code] || String(code || "Custom Plan").replace(/_/g, " ");
            return days ? `${label} (${days}d)` : label;
        },
        friendlyPayment(st) {
            if (st === "verification_pending") return "Waiting Payment Check";
            if (st === "pending") return "Not Paid Yet";
            if (st === "paid") return "Paid";
            return String(st || "Pending");
        },
    },
};
</script>

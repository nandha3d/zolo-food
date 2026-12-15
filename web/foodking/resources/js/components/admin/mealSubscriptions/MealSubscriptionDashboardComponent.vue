<template>
    <div class="col-12">
        <!-- Tailored Plain-Language Header per Sub-Menu Section -->
        <div class="rounded-2xl bg-white border border-purple-100 p-5 mb-5 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#5B21B6] to-[#7C3AED] text-white flex items-center justify-center shadow-sm shrink-0">
                        <i :class="sectionHeader.icon" class="text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-extrabold text-heading">{{ sectionHeader.title }}</h2>
                        <p class="text-xs text-paragraph mt-0.5">{{ sectionHeader.subtitle }}</p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button v-if="activeTab === 'settings'" @click="goToPlanCreator" :disabled="busy"
                        class="px-4 py-2 rounded-full text-xs font-bold text-white bg-gradient-to-r from-[#5B21B6] to-[#7C3AED] hover:opacity-95 shadow-xs transition">
                        + Create Subscription Plan
                    </button>
                    <button v-if="activeTab === 'leads' || activeTab === 'subscribers'" @click="openCreateSubscriberModal" :disabled="busy"
                        class="px-4 py-2 rounded-full text-xs font-bold text-white bg-emerald-500 hover:bg-emerald-600 shadow-xs transition">
                        {{ activeTab === 'leads' ? '+ Add New Lead' : '+ Add Subscriber' }}
                    </button>
                    <button v-if="activeTab === 'leads' || activeTab === 'settings'" type="button" @click="copyPublicLink(publicFormUrl, 'Public Form link')"
                        class="px-3.5 py-2 rounded-full text-xs font-bold text-purple-800 bg-purple-50 border border-purple-200 hover:bg-purple-100 transition flex items-center gap-1.5">
                        <i class="fa-regular fa-copy text-[11px]"></i>
                        <span>Copy Public Form Link</span>
                    </button>
                    <button v-if="activeTab === 'kitchen'" type="button" @click="printBoxLabels"
                        class="px-4 py-2 rounded-full text-xs font-bold text-white bg-heading hover:opacity-95 transition flex items-center gap-1.5">
                        <i class="fa-solid fa-print text-[11px]"></i>
                        <span>Print 4x6 Box Labels</span>
                    </button>
                    <button v-if="activeTab === 'menu'" type="button" @click="openUnifiedItemModal()"
                        class="px-4 py-2 rounded-full text-xs font-bold text-white bg-emerald-500 hover:bg-emerald-600 shadow-xs transition">
                        + Add Recipe / Food Item
                    </button>
                    <button @click="refreshAll" :disabled="busy"
                        class="px-4 py-2 rounded-full text-xs font-bold text-heading bg-white border border-slate-200 hover:bg-slate-50 transition flex items-center gap-1.5">
                        <i class="fa-solid fa-rotate-right text-[11px]"></i>
                        <span>Refresh</span>
                    </button>
                </div>
            </div>

            <!-- 4 Clean Plain-Language KPI Tiles for Leads CRM -->
            <div v-if="activeTab === 'leads' && summary" class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-5">
                <div class="p-3.5 rounded-2xl bg-purple-50 border border-purple-200 flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-[#5B21B6] text-white flex items-center justify-center shrink-0"><i class="fa-solid fa-user-plus"></i></span>
                    <div>
                        <div class="text-xl font-extrabold text-heading">{{ summary.lead_count || 0 }}</div>
                        <div class="text-[11px] font-semibold text-purple-800">Total New Leads</div>
                    </div>
                </div>
                <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0"><i class="fa-solid fa-qrcode"></i></span>
                    <div>
                        <div class="text-xl font-extrabold text-amber-950">{{ summary.pending_qr_verifications || 0 }}</div>
                        <div class="text-[11px] font-semibold text-amber-800">Waiting Payment Check</div>
                    </div>
                </div>
                <div class="p-3.5 rounded-2xl bg-sky-50 border border-sky-200 flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-sky-500 text-white flex items-center justify-center shrink-0"><i class="fa-solid fa-seedling"></i></span>
                    <div>
                        <div class="text-xl font-extrabold text-sky-950">{{ summary.trial_leads || 0 }}</div>
                        <div class="text-[11px] font-semibold text-sky-800">Trial Requests</div>
                    </div>
                </div>
                <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0"><i class="fa-solid fa-users"></i></span>
                    <div>
                        <div class="text-xl font-extrabold text-emerald-950">{{ summary.active_subscriptions || 0 }}</div>
                        <div class="text-[11px] font-semibold text-emerald-800">Active Subscribers</div>
                    </div>
                </div>
            </div>

            <!-- 4 Clean Plain-Language KPI Tiles for Active Subscribers -->
            <div v-if="activeTab === 'subscribers' && summary" class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-5">
                <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0"><i class="fa-regular fa-calendar-check"></i></span>
                    <div>
                        <div class="text-xl font-extrabold text-emerald-950">{{ summary.active_subscriptions || 0 }}</div>
                        <div class="text-[11px] font-semibold text-emerald-800">Active Plans</div>
                    </div>
                </div>
                <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0"><i class="fa-regular fa-clock"></i></span>
                    <div>
                        <div class="text-xl font-extrabold text-amber-950">{{ summary.expiring_soon || 0 }}</div>
                        <div class="text-[11px] font-semibold text-amber-800">Expiring Soon (&le;3 Meals)</div>
                    </div>
                </div>
                <div class="p-3.5 rounded-2xl bg-slate-100 border border-slate-200 flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-slate-600 text-white flex items-center justify-center shrink-0"><i class="fa-regular fa-circle-pause"></i></span>
                    <div>
                        <div class="text-xl font-extrabold text-slate-900">{{ summary.paused_subscriptions || 0 }}</div>
                        <div class="text-[11px] font-semibold text-slate-700">Paused Plans</div>
                    </div>
                </div>
                <div class="p-3.5 rounded-2xl bg-sky-50 border border-sky-200 flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-sky-500 text-white flex items-center justify-center font-extrabold shrink-0">₹</span>
                    <div>
                        <div class="text-xl font-extrabold text-sky-950">₹{{ Number(summary.total_revenue || 0).toLocaleString('en-IN') }}</div>
                        <div class="text-[11px] font-semibold text-sky-800">Collected Revenue</div>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="notice" class="mb-4 p-3 rounded-lg text-xs font-medium"
            :class="noticeError ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'">
            {{ notice }}
        </div>

        <!-- SECTION: NEW LEADS (CRM) -->
        <div v-if="activeTab === 'leads'" class="db-card p-5 space-y-4">
            <!-- At-a-Glance Veg / Non-Veg / Both Classification & Filter Bar -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <button type="button" @click="prefFilter = 'all'"
                    :class="prefFilter === 'all' ? 'bg-[#5B21B6] text-white border-[#5B21B6] ring-2 ring-purple-300 shadow-sm' : 'bg-slate-50 text-heading border-slate-200 hover:bg-slate-100'"
                    class="p-3.5 rounded-2xl border text-left transition-colors flex items-center justify-between gap-3">
                    <div>
                        <div class="text-sm font-bold">All Leads</div>
                        <div class="text-sm opacity-85">Every food preference</div>
                    </div>
                    <div class="text-2xl font-extrabold">{{ prefCounts.all }}</div>
                </button>
                <button type="button" @click="prefFilter = 'veg'"
                    :class="prefFilter === 'veg' ? 'bg-emerald-600 text-white border-emerald-600 ring-2 ring-emerald-300 shadow-sm' : 'bg-emerald-50 text-emerald-950 border-emerald-200 hover:bg-emerald-100'"
                    class="p-3.5 rounded-2xl border text-left transition-colors flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-4 h-4 rounded-full border-2 border-white shrink-0 bg-emerald-500"></span>
                        <div>
                            <div class="text-sm font-bold">Veg Only</div>
                            <div class="text-sm opacity-85">Vegetarian meals</div>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold">{{ prefCounts.veg }}</div>
                </button>
                <button type="button" @click="prefFilter = 'non_veg'"
                    :class="prefFilter === 'non_veg' ? 'bg-rose-600 text-white border-rose-600 ring-2 ring-rose-300 shadow-sm' : 'bg-rose-50 text-rose-950 border-rose-200 hover:bg-rose-100'"
                    class="p-3.5 rounded-2xl border text-left transition-colors flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-4 h-4 rounded-full border-2 border-white shrink-0 bg-rose-500"></span>
                        <div>
                            <div class="text-sm font-bold">Non-Veg Only</div>
                            <div class="text-sm opacity-85">Chicken / Egg / Fish</div>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold">{{ prefCounts.non_veg }}</div>
                </button>
                <button type="button" @click="prefFilter = 'both'"
                    :class="prefFilter === 'both' ? 'bg-purple-700 text-white border-purple-700 ring-2 ring-purple-300 shadow-sm' : 'bg-purple-50 text-purple-950 border-purple-200 hover:bg-purple-100'"
                    class="p-3.5 rounded-2xl border text-left transition-colors flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-4 h-4 rounded-full border-2 border-white shrink-0 bg-purple-600"></span>
                        <div>
                            <div class="text-sm font-bold">Veg &amp; Non-Veg</div>
                            <div class="text-sm opacity-85">Both mix</div>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold">{{ prefCounts.both }}</div>
                </button>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-2">
                    <button v-for="f in leadFilterPills" :key="f.key" type="button" @click="leadFilterMode = f.key"
                        :class="leadFilterMode === f.key ? 'bg-[#5B21B6] text-white border-[#5B21B6]' : 'bg-slate-50 text-heading border-slate-200 hover:bg-slate-100'"
                        class="px-4 py-2 rounded-full text-sm font-bold border transition-colors">
                        {{ f.label }}
                    </button>
                </div>
                <input v-model="filters.search" @keyup.enter="loadSubscriptions" type="text"
                    placeholder="Search name or phone..." class="db-field-control w-64 h-10 text-sm" />
            </div>

            <div class="db-table-responsive">
                <table class="db-table stripe">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th text-sm">Customer &amp; Contact</th>
                            <th class="db-table-head-th text-sm">Veg / Non-Veg</th>
                            <th class="db-table-head-th text-sm">Requested Plan &amp; Meals</th>
                            <th class="db-table-head-th text-sm">Health &amp; Allergies</th>
                            <th class="db-table-head-th text-sm">Amount &amp; Payment</th>
                            <th class="db-table-head-th text-sm">Next Step</th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body">
                        <tr v-if="!filteredLeadsList.length">
                            <td colspan="6" class="db-table-body-td text-center py-8 text-sm text-paragraph">
                                No new leads waiting in this view.
                            </td>
                        </tr>
                        <tr v-for="sub in filteredLeadsList" :key="sub.id" @click="openCustomerDetail(sub)"
                            class="db-table-body-tr cursor-pointer hover:bg-purple-50/50 transition-colors">
                            <td class="db-table-body-td !whitespace-normal break-words align-top min-w-[230px]">
                                <button type="button" @click.stop="openCustomerDetail(sub)"
                                    class="text-left text-base font-extrabold text-[#1A0B2E] hover:text-[#5B21B6] underline-offset-2 hover:underline">
                                    {{ sub.user?.name }}
                                </button>
                                <div class="text-sm font-semibold text-[#5B21B6] mt-0.5">View Full Profile &rarr;</div>
                                <div class="flex flex-wrap items-center gap-2 mt-2 text-sm">
                                    <a v-if="sub.user?.phone" @click.stop :href="`tel:+91${sub.user.phone}`"
                                        class="px-2.5 py-1 rounded-lg bg-purple-50 text-[#5B21B6] font-bold hover:bg-purple-100 whitespace-nowrap">
                                        +91 {{ sub.user.phone }}
                                    </a>
                                    <a v-if="sub.user?.phone" @click.stop :href="`https://wa.me/91${sub.user.phone}`" target="_blank"
                                        class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-bold hover:bg-emerald-100 whitespace-nowrap">
                                        WhatsApp
                                    </a>
                                </div>
                                <div v-if="sub.delivery_address" class="text-sm text-paragraph max-w-[260px] mt-1.5 whitespace-normal break-words" :title="sub.delivery_address">
                                    {{ sub.delivery_address }}
                                </div>
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    <span class="inline-block px-2.5 py-0.5 text-sm font-bold rounded-lg bg-slate-100 text-slate-700">
                                        {{ formatSourceLabel(sub.source) }}
                                    </span>
                                    <span v-if="sub.is_trial" class="inline-block px-2.5 py-0.5 text-sm font-bold rounded-lg bg-purple-100 text-purple-800">
                                        Trial
                                    </span>
                                </div>
                            </td>
                            <td class="db-table-body-td align-top">
                                <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border text-sm font-extrabold whitespace-nowrap"
                                    :class="prefBadgeMeta(sub.meal_preference).boxClass">
                                    <span class="w-3 h-3 rounded-full shrink-0" :class="prefBadgeMeta(sub.meal_preference).dotClass"></span>
                                    <span>{{ prefBadgeMeta(sub.meal_preference).label }}</span>
                                </span>
                            </td>
                            <td class="db-table-body-td !whitespace-normal break-words text-sm align-top space-y-1.5 min-w-[220px]">
                                <div class="text-base font-extrabold text-heading">{{ formatPlanLabel(sub.plan_code, sub.duration_days) }}</div>
                                <div class="p-2.5 rounded-xl bg-purple-50 border border-purple-200">
                                    <div class="text-base font-extrabold text-[#5B21B6]">{{ sub.total_meals }} Meals Planned</div>
                                    <div class="text-sm font-semibold text-slate-700">{{ sub.meal_slot }} • {{ sub.duration_days }} Days</div>
                                </div>
                                <div class="text-sm text-paragraph">Starts: <b class="text-heading">{{ sub.start_date }}</b></div>
                            </td>
                            <td class="db-table-body-td !whitespace-normal break-words text-sm align-top min-w-[240px] max-w-[300px] space-y-1">
                                <div><span class="font-bold">Goal:</span> {{ sub.health_profile?.fitness_goal || '-' }}</div>
                                <div>
                                    <span class="font-bold">Body:</span>
                                    {{ sub.health_profile?.age ? sub.health_profile.age + ' yrs • ' : '' }}{{ sub.health_profile?.gender ? sub.health_profile.gender + ' • ' : '' }}{{ sub.health_profile?.height_weight_raw || '-' }}
                                </div>
                                <div v-if="hasAlert(sub)" class="mt-1.5 p-2.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-bold whitespace-normal break-words leading-snug">
                                    ⚠ {{ sub.health_profile?.allergies_avoid }} | {{ sub.health_profile?.medical_conditions }}
                                </div>
                                <div v-else class="text-emerald-700 mt-1 text-sm font-bold">No allergies</div>
                            </td>
                            <td class="db-table-body-td text-sm align-top space-y-1.5">
                                <div class="text-lg font-extrabold text-heading">₹{{ Number(sub.total_amount || 0).toLocaleString('en-IN') }}</div>
                                <div class="text-sm font-bold text-emerald-700">Paid: ₹{{ Number(sub.amount_paid || 0).toLocaleString('en-IN') }}</div>
                                <span class="inline-block px-3 py-1 rounded-lg text-sm font-bold"
                                    :class="sub.payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : (sub.payment_status === 'verification_pending' ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-800')">
                                    {{ formatPaymentStatus(sub.payment_status) }}
                                </span>
                                <div v-if="sub.utr_reference" class="text-sm font-mono text-slate-700">Ref: {{ sub.utr_reference }}</div>
                                <a v-if="sub.payment_proof_url" @click.stop :href="sub.payment_proof_url" target="_blank"
                                    class="block text-sm text-primary font-bold underline">View Screenshot</a>
                            </td>
                            <td class="db-table-body-td text-sm align-top" @click.stop>
                                <div class="flex flex-col gap-2 min-w-[175px]">
                                    <button @click="verifyActivate(sub)" :disabled="busy"
                                        class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-sm font-bold hover:bg-emerald-700">
                                        Approve &amp; Start Meals
                                    </button>
                                    <button @click="openCustomerDetail(sub)"
                                        class="px-3.5 py-2 rounded-xl bg-purple-50 text-[#5B21B6] text-sm font-bold border border-purple-200 hover:bg-purple-100">
                                        View Full Details
                                    </button>
                                    <button @click="openOverrideModal(sub)"
                                        class="px-3.5 py-2 rounded-xl bg-indigo-50 text-indigo-700 text-sm font-bold border border-indigo-200 hover:bg-indigo-100">
                                        Edit Customer &amp; Plan
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SECTION: ACTIVE SUBSCRIBERS -->
        <div v-if="activeTab === 'subscribers'" class="db-card p-5 space-y-4">
            <!-- At-a-Glance Veg / Non-Veg / Both Classification & Filter Bar -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <button type="button" @click="prefFilter = 'all'"
                    :class="prefFilter === 'all' ? 'bg-[#5B21B6] text-white border-[#5B21B6] ring-2 ring-purple-300 shadow-sm' : 'bg-slate-50 text-heading border-slate-200 hover:bg-slate-100'"
                    class="p-3.5 rounded-2xl border text-left transition-colors flex items-center justify-between gap-3">
                    <div>
                        <div class="text-sm font-bold">All Subscribers</div>
                        <div class="text-sm opacity-85">Every food type</div>
                    </div>
                    <div class="text-2xl font-extrabold">{{ prefCounts.all }}</div>
                </button>
                <button type="button" @click="prefFilter = 'veg'"
                    :class="prefFilter === 'veg' ? 'bg-emerald-600 text-white border-emerald-600 ring-2 ring-emerald-300 shadow-sm' : 'bg-emerald-50 text-emerald-950 border-emerald-200 hover:bg-emerald-100'"
                    class="p-3.5 rounded-2xl border text-left transition-colors flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-4 h-4 rounded-full border-2 border-white shrink-0 bg-emerald-500"></span>
                        <div>
                            <div class="text-sm font-bold">Veg Subscribers</div>
                            <div class="text-sm opacity-85">Vegetarian boxes</div>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold">{{ prefCounts.veg }}</div>
                </button>
                <button type="button" @click="prefFilter = 'non_veg'"
                    :class="prefFilter === 'non_veg' ? 'bg-rose-600 text-white border-rose-600 ring-2 ring-rose-300 shadow-sm' : 'bg-rose-50 text-rose-950 border-rose-200 hover:bg-rose-100'"
                    class="p-3.5 rounded-2xl border text-left transition-colors flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-4 h-4 rounded-full border-2 border-white shrink-0 bg-rose-500"></span>
                        <div>
                            <div class="text-sm font-bold">Non-Veg Subscribers</div>
                            <div class="text-sm opacity-85">Chicken / Egg / Fish</div>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold">{{ prefCounts.non_veg }}</div>
                </button>
                <button type="button" @click="prefFilter = 'both'"
                    :class="prefFilter === 'both' ? 'bg-purple-700 text-white border-purple-700 ring-2 ring-purple-300 shadow-sm' : 'bg-purple-50 text-purple-950 border-purple-200 hover:bg-purple-100'"
                    class="p-3.5 rounded-2xl border text-left transition-colors flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-4 h-4 rounded-full border-2 border-white shrink-0 bg-purple-600"></span>
                        <div>
                            <div class="text-sm font-bold">Veg &amp; Non-Veg (Both)</div>
                            <div class="text-sm opacity-85">Both preference</div>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold">{{ prefCounts.both }}</div>
                </button>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-2">
                    <button v-for="f in subscriberFilterPills" :key="f.key" type="button" @click="subFilterMode = f.key"
                        :class="subFilterMode === f.key ? 'bg-[#5B21B6] text-white border-[#5B21B6]' : 'bg-slate-50 text-heading border-slate-200 hover:bg-slate-100'"
                        class="px-4 py-2 rounded-full text-sm font-bold border transition-colors">
                        {{ f.label }}
                    </button>
                </div>
                <input v-model="filters.search" @keyup.enter="loadSubscriptions" type="text"
                    placeholder="Search name or phone..." class="db-field-control w-64 h-10 text-sm" />
            </div>

            <div class="db-table-responsive">
                <table class="db-table stripe">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th text-sm">Customer</th>
                            <th class="db-table-head-th text-sm">Veg / Non-Veg</th>
                            <th class="db-table-head-th text-sm">Plan &amp; Meals Left / Taken</th>
                            <th class="db-table-head-th text-sm">Amount Paid &amp; Diet</th>
                            <th class="db-table-head-th text-sm">Status &amp; Cutoffs</th>
                            <th class="db-table-head-th text-sm">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body">
                        <tr v-if="!filteredSubscribersList.length">
                            <td colspan="6" class="db-table-body-td text-center py-8 text-sm text-paragraph">
                                No subscribers found in this view.
                            </td>
                        </tr>
                        <tr v-for="sub in filteredSubscribersList" :key="sub.id" @click="openCustomerDetail(sub)"
                            class="db-table-body-tr cursor-pointer hover:bg-purple-50/50 transition-colors">
                            <td class="db-table-body-td !whitespace-normal break-words align-top min-w-[230px]">
                                <button type="button" @click.stop="openCustomerDetail(sub)"
                                    class="text-left text-base font-extrabold text-[#1A0B2E] hover:text-[#5B21B6] underline-offset-2 hover:underline">
                                    {{ sub.user?.name }}
                                </button>
                                <div class="text-sm font-semibold text-[#5B21B6] mt-0.5">Click for Full Details &rarr;</div>
                                <div class="flex flex-wrap items-center gap-2 mt-2 text-sm">
                                    <a v-if="sub.user?.phone" @click.stop :href="`tel:+91${sub.user.phone}`"
                                        class="px-2.5 py-1 rounded-lg bg-purple-50 text-[#5B21B6] font-bold hover:bg-purple-100 whitespace-nowrap">
                                        +91 {{ sub.user.phone }}
                                    </a>
                                    <a v-if="sub.user?.phone" @click.stop :href="`https://wa.me/91${sub.user.phone}`" target="_blank"
                                        class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-bold hover:bg-emerald-100 whitespace-nowrap">
                                        WhatsApp
                                    </a>
                                </div>
                                <div v-if="sub.delivery_address" class="text-sm text-paragraph max-w-[240px] mt-1.5 whitespace-normal break-words" :title="sub.delivery_address">
                                    {{ sub.delivery_address }}
                                </div>
                            </td>
                            <td class="db-table-body-td align-top">
                                <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border text-sm font-extrabold whitespace-nowrap"
                                    :class="prefBadgeMeta(sub.meal_preference).boxClass">
                                    <span class="w-3 h-3 rounded-full shrink-0" :class="prefBadgeMeta(sub.meal_preference).dotClass"></span>
                                    <span>{{ prefBadgeMeta(sub.meal_preference).label }}</span>
                                </span>
                            </td>
                            <td class="db-table-body-td !whitespace-normal break-words text-sm align-top min-w-[250px]">
                                <div class="text-base font-extrabold text-heading">{{ formatPlanLabel(sub.plan_code, sub.duration_days) }}</div>
                                <div class="text-sm text-slate-600 mt-0.5 font-medium">{{ sub.meal_slot }} • {{ sub.start_date }} to {{ sub.end_date }}</div>

                                <div class="mt-2 p-3 rounded-xl border"
                                    :class="Number(sub.meals_remaining) <= 3 && sub.status === 'active' ? 'bg-amber-50 border-amber-300' : 'bg-purple-50/70 border-purple-200'">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-lg font-extrabold"
                                            :class="Number(sub.meals_remaining) <= 3 && sub.status === 'active' ? 'text-amber-800' : 'text-[#5B21B6]'">
                                            {{ sub.meals_remaining }} Meals Left
                                        </span>
                                        <span v-if="Number(sub.meals_remaining) <= 3 && sub.status === 'active'"
                                            class="px-2.5 py-0.5 rounded-full bg-amber-200 text-amber-950 text-sm font-extrabold">
                                            Renew Soon
                                        </span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 mt-1.5 text-sm font-bold">
                                        <span class="px-2.5 py-0.5 rounded-lg bg-emerald-100 text-emerald-800">
                                            Taken: {{ mealsTaken(sub) }}
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-lg bg-white border border-purple-200 text-heading">
                                            Total: {{ sub.total_meals }} Meals
                                        </span>
                                    </div>
                                    <div class="w-full h-3 rounded-full bg-white border border-purple-100 overflow-hidden mt-2">
                                        <div class="h-full bg-[#5B21B6] rounded-full transition-all"
                                            :style="{ width: `${mealsRemainingPercent(sub)}%` }"></div>
                                    </div>
                                </div>
                            </td>
                            <td class="db-table-body-td !whitespace-normal break-words text-sm align-top min-w-[260px] max-w-[320px] space-y-1.5">
                                <div class="p-2.5 rounded-xl bg-sky-50 border border-sky-200">
                                    <div class="text-base font-extrabold text-emerald-700">
                                        ₹{{ Number(sub.amount_paid || 0).toLocaleString('en-IN') }} Paid
                                    </div>
                                    <div class="text-sm text-slate-700 font-medium">
                                        Plan Value: ₹{{ Number(sub.total_amount || 0).toLocaleString('en-IN') }}
                                    </div>
                                </div>
                                <div><span class="font-bold">Goal:</span> {{ sub.health_profile?.fitness_goal || '-' }}</div>
                                <div>
                                    <span class="font-bold">Body:</span>
                                    {{ sub.health_profile?.age ? sub.health_profile.age + ' yrs • ' : '' }}{{ sub.health_profile?.gender ? sub.health_profile.gender + ' • ' : '' }}{{ sub.health_profile?.height_weight_raw || '-' }}
                                </div>
                                <div v-if="hasAlert(sub)" class="p-2.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-bold whitespace-normal break-words leading-snug">
                                    ⚠ {{ sub.health_profile?.allergies_avoid }} | {{ sub.health_profile?.medical_conditions }}
                                </div>
                                <div v-else class="text-emerald-700 text-sm font-bold">Standard diet (No allergies)</div>
                            </td>
                            <td class="db-table-body-td text-sm align-top space-y-1">
                                <span class="inline-block mb-1 px-3 py-1 rounded-full text-sm font-extrabold uppercase"
                                    :class="sub.status === 'active' ? 'bg-emerald-100 text-emerald-800' : (sub.status === 'paused' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-700')">
                                    {{ sub.status }}
                                </span>
                                <div class="text-sm">Lunch Cutoff: <span class="font-mono font-semibold">{{ sub.custom_lunch_cutoff || settings.lunch_cutoff_time }}</span></div>
                                <div class="text-sm">Dinner Cutoff: <span class="font-mono font-semibold">{{ sub.custom_dinner_cutoff || settings.dinner_cutoff_time }}</span></div>
                            </td>
                            <td class="db-table-body-td text-sm align-top" @click.stop>
                                <div class="flex flex-col gap-2 min-w-[175px]">
                                    <button @click="openCustomerDetail(sub)"
                                        class="px-3.5 py-2 rounded-xl bg-[#5B21B6] text-white text-sm font-bold hover:opacity-90">
                                        Full Customer View
                                    </button>
                                    <button @click="openAdminPlanner(sub)"
                                        class="px-3.5 py-2 rounded-xl bg-purple-50 text-primary text-sm font-bold border border-purple-200 hover:bg-purple-100">
                                        Customize Meals
                                    </button>
                                    <button @click="openOverrideModal(sub)"
                                        class="px-3.5 py-2 rounded-xl bg-indigo-50 text-indigo-700 text-sm font-bold border border-indigo-200 hover:bg-indigo-100">
                                        Edit Customer &amp; Plan
                                    </button>
                                    <button v-if="sub.status === 'active' || sub.status === 'paused'"
                                        @click="togglePause(sub)"
                                        class="px-3.5 py-2 rounded-xl bg-amber-50 text-amber-800 text-sm font-bold border border-amber-200 hover:bg-amber-100">
                                        {{ sub.status === 'paused' ? 'Resume Plan' : 'Pause Plan' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SECTION: KITCHEN DASHBOARD (PREP & DELIVERY) -->
        <div v-if="activeTab === 'kitchen'" class="db-card p-5 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="setKitchenDay('today')"
                        :class="isKitchenToday ? 'bg-[#5B21B6] text-white' : 'bg-slate-100 text-heading hover:bg-slate-200'"
                        class="px-3.5 py-2 rounded-lg text-xs font-bold transition-colors">
                        Today
                    </button>
                    <button type="button" @click="setKitchenDay('tomorrow')"
                        :class="isKitchenTomorrow ? 'bg-[#5B21B6] text-white' : 'bg-slate-100 text-heading hover:bg-slate-200'"
                        class="px-3.5 py-2 rounded-lg text-xs font-bold transition-colors">
                        Tomorrow
                    </button>
                    <input v-model="kitchenDate" @change="loadKitchenSheet" type="date" class="db-field-control w-40 text-xs" />
                    <div class="inline-flex rounded-lg bg-slate-100 p-0.5">
                        <button v-for="sl in ['', 'Lunch', 'Dinner']" :key="sl || 'all'" type="button"
                            @click="kitchenSlot = sl; loadKitchenSheet();"
                            :class="kitchenSlot === sl ? 'bg-white text-heading shadow-xs font-bold' : 'text-paragraph font-medium'"
                            class="px-3 py-1.5 rounded-md text-xs transition">
                            {{ sl || 'All Slots' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- 6 Clear Kitchen Count Cards -->
            <div class="grid grid-cols-2 md:grid-cols-6 gap-3" v-if="kitchen.counts">
                <div class="p-3.5 rounded-xl bg-purple-50 border border-purple-200">
                    <div class="text-[11px] font-bold text-purple-800 uppercase">Total Meals to Cook</div>
                    <div class="text-2xl font-extrabold text-heading mt-1">{{ kitchen.counts.total_scheduled }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200">
                    <div class="text-[11px] font-bold text-emerald-800 uppercase">Veg Boxes</div>
                    <div class="text-2xl font-extrabold text-emerald-950 mt-1">{{ kitchen.counts.veg_count }}</div>
                    <div class="text-[11px] text-emerald-700 font-medium">L: {{ kitchen.counts.veg_lunch_count || 0 }} • D: {{ kitchen.counts.veg_dinner_count || 0 }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200">
                    <div class="text-[11px] font-bold text-rose-800 uppercase">Non-Veg Boxes</div>
                    <div class="text-2xl font-extrabold text-rose-950 mt-1">{{ kitchen.counts.non_veg_count }}</div>
                    <div class="text-[11px] text-rose-700 font-medium">L: {{ kitchen.counts.non_veg_lunch_count || 0 }} • D: {{ kitchen.counts.non_veg_dinner_count || 0 }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200">
                    <div class="text-[11px] font-bold text-sky-800 uppercase">Lunch / Dinner</div>
                    <div class="text-2xl font-extrabold text-sky-950 mt-1">{{ kitchen.counts.lunch_count }} / {{ kitchen.counts.dinner_count }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200">
                    <div class="text-[11px] font-bold text-amber-800 uppercase">Skipped / Paused</div>
                    <div class="text-2xl font-extrabold text-amber-950 mt-1">{{ kitchen.counts.skipped_count }} / {{ kitchen.counts.paused_count || 0 }}</div>
                    <div class="text-[10px] text-amber-700 font-semibold">Do not cook</div>
                </div>
                <div class="p-3.5 rounded-xl bg-red-50 border-2 border-red-200">
                    <div class="text-[11px] font-bold text-red-800 uppercase">Allergy / Special Diet</div>
                    <div class="text-2xl font-extrabold text-red-950 mt-1">{{ kitchen.counts.allergy_count }}</div>
                </div>
            </div>

            <!-- Dish Batch Summary ("What to Cook Today") -->
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-xs font-extrabold text-heading mb-2">What to Cook (Dish Batch Summary)</div>
                <div v-if="!(kitchen.dish_prep_summary || []).length" class="text-xs text-paragraph">
                    No active meals scheduled for this date.
                </div>
                <div v-else class="flex flex-wrap gap-2">
                    <div v-for="(dish, idx) in kitchen.dish_prep_summary" :key="idx"
                        class="px-3 py-1.5 rounded-xl bg-white border border-purple-200 text-xs flex items-center gap-2 shadow-2xs">
                        <span class="px-2 py-0.5 rounded bg-[#5B21B6] text-white font-extrabold">{{ dish.count }} &times;</span>
                        <span class="font-bold text-heading">{{ dish.dish_name }}</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold"
                            :class="dish.meal_preference === 'Veg' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'">
                            {{ dish.meal_preference }}
                        </span>
                        <span class="text-[10px] font-semibold text-purple-700">{{ dish.meal_slot }}</span>
                    </div>
                </div>
            </div>

            <!-- Kitchen Table Quick Filter Pills -->
            <div class="flex flex-wrap gap-2">
                <button v-for="kf in kitchenFilterPills" :key="kf.key" type="button" @click="kitchenFilterMode = kf.key"
                    :class="kitchenFilterMode === kf.key ? 'bg-[#5B21B6] text-white border-[#5B21B6]' : 'bg-white text-heading border-slate-200 hover:bg-slate-50'"
                    class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition-colors">
                    {{ kf.label }}
                </button>
            </div>

            <div class="db-table-responsive">
                <table class="db-table stripe" id="kitchen-print-area">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th">Meal Time</th>
                            <th class="db-table-head-th">Customer &amp; Delivery Address</th>
                            <th class="db-table-head-th">Box Dish &amp; Allergy Warning</th>
                            <th class="db-table-head-th">Kitchen Status</th>
                            <th class="db-table-head-th">Update Progress</th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body">
                        <tr v-if="!filteredKitchenDeliveries.length">
                            <td colspan="5" class="db-table-body-td text-center py-8 text-xs text-paragraph">
                                No boxes match the current filter.
                            </td>
                        </tr>
                        <tr v-for="d in filteredKitchenDeliveries" :key="d.id"
                            :class="d.status === 'skipped' || d.status === 'paused' ? 'db-table-body-tr bg-slate-50/80 opacity-65' : 'db-table-body-tr'">
                            <td class="db-table-body-td text-xs font-bold">
                                <div>{{ d.meal_slot }}</div>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold"
                                    :class="String(d.meal_preference || d.subscription?.meal_preference || '').toLowerCase() === 'veg' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'">
                                    {{ d.meal_preference || d.subscription?.meal_preference || 'Non-Veg' }}
                                </span>
                            </td>
                            <td class="db-table-body-td !whitespace-normal break-words text-sm min-w-[220px]">
                                <div class="font-bold text-heading">{{ d.user?.name }} (+91 {{ d.user?.phone }})</div>
                                <div class="text-paragraph whitespace-normal break-words">{{ d.delivery_address }}</div>
                            </td>
                            <td class="db-table-body-td !whitespace-normal break-words text-sm min-w-[260px] max-w-[340px]">
                                <div class="text-paragraph">{{ d.subscription?.health_profile?.fitness_goal || 'Healthy Meal' }}</div>
                                <div v-if="d.planned_meal_name" class="mt-1 font-bold text-heading">
                                    Box: {{ d.planned_meal_name }}
                                    <span v-if="d.calories_kcal" class="text-primary">({{ d.calories_kcal }} kcal / {{ d.protein_g }}g P)</span>
                                    <span v-if="d.is_customized" class="ml-1 px-1.5 py-0.5 rounded bg-purple-100 text-primary text-xs">CUSTOMIZED</span>
                                </div>
                                <div v-if="d.customization_notes" class="mt-0.5 text-sm text-indigo-700 font-semibold whitespace-normal break-words">
                                    Prep Note: {{ d.customization_notes }}
                                </div>
                                <div v-if="d.allergy_flag" class="mt-1 p-2 rounded-xl bg-red-100 text-red-800 font-bold whitespace-normal break-words leading-snug">
                                    ALLERGY / SPECIAL DIET: {{ d.subscription?.health_profile?.allergies_avoid }} | {{ d.subscription?.health_profile?.medical_conditions }}
                                </div>
                            </td>
                            <td class="db-table-body-td text-xs">
                                <span class="px-2.5 py-0.5 rounded-full font-bold text-[10px]"
                                    :class="d.status === 'delivered' ? 'bg-emerald-100 text-emerald-800' : (d.status === 'skipped' || d.status === 'paused' ? 'bg-amber-100 text-amber-800' : 'bg-sky-100 text-sky-800')">
                                    {{ formatKitchenStatus(d.status) }}
                                </span>
                            </td>
                            <td class="db-table-body-td text-xs">
                                <div class="flex flex-wrap gap-1" v-if="d.status !== 'skipped' && d.status !== 'paused'">
                                    <button @click="setDeliveryStatus(d, 'kitchen_prep')"
                                        :class="d.status === 'kitchen_prep' ? 'ring-2 ring-amber-500 font-bold' : ''"
                                        class="px-2.5 py-1 rounded bg-amber-100 text-amber-900 hover:bg-amber-200">
                                        Start Cooking
                                    </button>
                                    <button @click="setDeliveryStatus(d, 'packed')"
                                        :class="d.status === 'packed' ? 'ring-2 ring-indigo-500 font-bold' : ''"
                                        class="px-2.5 py-1 rounded bg-indigo-100 text-indigo-900 hover:bg-indigo-200">
                                        Mark Packed
                                    </button>
                                    <button @click="setDeliveryStatus(d, 'out_for_delivery')"
                                        :class="d.status === 'out_for_delivery' ? 'ring-2 ring-sky-500 font-bold' : ''"
                                        class="px-2.5 py-1 rounded bg-sky-100 text-sky-900 hover:bg-sky-200">
                                        Out for Delivery
                                    </button>
                                    <button @click="setDeliveryStatus(d, 'delivered')"
                                        class="px-2.5 py-1 rounded bg-emerald-600 text-white font-semibold hover:bg-emerald-700">
                                        Mark Delivered
                                    </button>
                                </div>
                                <span v-else class="text-amber-700 font-semibold italic">Do Not Cook ({{ formatKitchenStatus(d.status) }})</span>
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
                <!-- 1. PLAN-WISE CONFIGURATOR: RATES, VEGGIE/NON-VEG PRICING, SLIDER BOUNDS & RULES PER PLAN -->
                <div class="p-4 rounded-xl border-2 border-purple-200 bg-white space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-primary">
                                1. Plan-Wise Rate Calculator, Slider Bounds &amp; Rules Configurator
                            </div>
                            <p class="text-[11px] text-paragraph">Configure Non-Veg/Veg ₹/meal rates, 2-meal combo discount %, slider min/max days, allowed slots &amp; goal template per plan.</p>
                        </div>
                        <button type="button" @click="addCustomPlan" class="px-3.5 py-2 rounded-lg bg-primary text-white text-xs font-bold">
                            + Add New Plan Card
                        </button>
                    </div>
                    <div class="space-y-3">
                        <div v-for="(plan, idx) in plansEditor" :key="idx"
                            class="p-3.5 rounded-2xl bg-purple-50/40 border border-purple-200 space-y-2.5 text-xs">
                            <!-- Row 1: Identity & Status -->
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] font-bold text-paragraph">Plan Code</label>
                                    <input v-model="plan.code" type="text" class="db-field-control bg-white h-8 text-xs font-mono" />
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-[10px] font-bold text-paragraph">Plan Title</label>
                                    <input v-model="plan.name" type="text" class="db-field-control bg-white h-8 text-xs font-bold" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] font-bold text-paragraph">Badge Tag</label>
                                    <input v-model="plan.badge" type="text" placeholder="Popular" class="db-field-control bg-white h-8 text-xs" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] font-bold text-paragraph">Goal Template</label>
                                    <select v-model="plan.default_goal_type" class="db-field-control bg-white h-8 text-xs">
                                        <option value="">Any Goal</option>
                                        <option v-for="gt in goalTemplates" :key="gt.key" :value="gt.key">{{ gt.label }}</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-3 flex flex-wrap items-center justify-end gap-2 pt-3">
                                    <label class="flex items-center gap-1 font-semibold cursor-pointer">
                                        <input type="checkbox" v-model="plan.is_trial" />
                                        Trial
                                    </label>
                                    <label class="flex items-center gap-1 font-semibold cursor-pointer">
                                        <input type="checkbox" v-model="plan.enabled" />
                                        Active
                                    </label>
                                    <button type="button" @click="duplicateCustomPlan(plan)" title="Duplicate plan"
                                        class="px-2 py-1 rounded bg-white border border-purple-200 text-primary font-bold">
                                        Clone
                                    </button>
                                    <button type="button" @click="removeCustomPlan(idx)" class="px-2 py-1 rounded bg-red-50 text-red-700 font-bold">✕</button>
                                </div>
                            </div>

                            <!-- Row 2: Plan-Wise Rates & Days Slider Bounds -->
                            <div class="grid grid-cols-2 sm:grid-cols-6 gap-2 p-2.5 rounded-xl bg-white border border-purple-100">
                                <div>
                                    <label class="block text-[10px] font-bold text-primary">Non-Veg ₹/Meal</label>
                                    <input v-model.number="plan.rate_per_meal" type="number" step="1" min="1" class="db-field-control h-8 text-xs font-bold" />
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-emerald-700">Veg ₹/Meal</label>
                                    <input v-model.number="plan.veg_rate_per_meal" type="number" step="1" min="1" placeholder="Same" class="db-field-control h-8 text-xs font-bold" />
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-indigo-700">2-Meal Disc %</label>
                                    <input v-model.number="plan.two_meal_discount_percent" type="number" step="1" min="0" max="50" class="db-field-control h-8 text-xs font-bold" />
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-heading">Default Days</label>
                                    <input v-model.number="plan.days" type="number" min="1" max="180" class="db-field-control h-8 text-xs font-bold" />
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-heading">Slider Min Days</label>
                                    <input v-model.number="plan.min_days" type="number" min="1" max="180" class="db-field-control h-8 text-xs font-bold" />
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-heading">Slider Max Days</label>
                                    <input v-model.number="plan.max_days" type="number" min="1" max="365" class="db-field-control h-8 text-xs font-bold" />
                                </div>
                            </div>

                            <!-- Row 3: Allowed Slots, Subtitle & Features -->
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                                <div class="sm:col-span-3">
                                    <label class="block text-[10px] font-bold text-paragraph">Allowed Slots</label>
                                    <select v-model="plan.allowed_slots" class="db-field-control bg-white h-8 text-xs">
                                        <option value="all">Lunch, Dinner or Both</option>
                                        <option value="lunch_only">Lunch Only</option>
                                        <option value="dinner_only">Dinner Only</option>
                                        <option value="both_required">2 Meals/Day Mandatory</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-4">
                                    <label class="block text-[10px] font-bold text-paragraph">Subtitle</label>
                                    <input v-model="plan.subtitle" type="text" placeholder="Plan benefit headline" class="db-field-control bg-white h-8 text-xs" />
                                </div>
                                <div class="sm:col-span-5">
                                    <label class="block text-[10px] font-bold text-paragraph">Included Highlights (comma separated)</label>
                                    <input v-model="plan._featuresText" type="text" placeholder="Chilled delivery, Flexible skip, Macro tracked" class="db-field-control bg-white h-8 text-xs" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. CUTOFFS, DELIVERY WINDOWS & FALLBACK DEFAULTS -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3 p-4 rounded-xl bg-slate-50 border">
                    <div>
                        <label class="db-field-title">Lunch Morning Cutoff</label>
                        <input v-model="settingsForm.lunch_cutoff_time" type="time" step="1" class="db-field-control bg-white" />
                    </div>
                    <div>
                        <label class="db-field-title">Dinner Cutoff</label>
                        <input v-model="settingsForm.dinner_cutoff_time" type="time" step="1" class="db-field-control bg-white" />
                    </div>
                    <div>
                        <label class="db-field-title">Delivery Days (1=Mon..7=Sun)</label>
                        <input v-model="settingsForm.delivery_days_mask" type="text" class="db-field-control bg-white" placeholder="1,2,3,4,5,6,7" />
                    </div>
                    <div>
                        <label class="db-field-title">Global Fallback Slider Min / Max</label>
                        <div class="flex gap-2">
                            <input v-model.number="settingsForm.slider_min_days" type="number" min="1" class="db-field-control bg-white" placeholder="Min" />
                            <input v-model.number="settingsForm.slider_max_days" type="number" min="7" class="db-field-control bg-white" placeholder="Max" />
                        </div>
                    </div>
                    <div>
                        <label class="db-field-title">Lunch Delivery Window</label>
                        <input v-model="settingsForm.lunch_delivery_window" type="text" class="db-field-control bg-white" />
                    </div>
                    <div>
                        <label class="db-field-title">Dinner Delivery Window</label>
                        <input v-model="settingsForm.dinner_delivery_window" type="text" class="db-field-control bg-white" />
                    </div>
                    <div class="md:col-span-2">
                        <label class="db-field-title">Webhook Fallback Trial Days / Meals / Price (₹)</label>
                        <div class="flex gap-2">
                            <input v-model="settingsForm.default_trial_days" type="number" class="db-field-control bg-white" placeholder="Days" />
                            <input v-model="settingsForm.default_trial_meals" type="number" class="db-field-control bg-white" placeholder="Meals" />
                            <input v-model="settingsForm.default_trial_price" type="number" class="db-field-control bg-white" placeholder="Price" />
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

                <div class="p-4 rounded-xl bg-purple-50/70 border border-purple-200 space-y-2.5 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="px-2 py-0.5 rounded bg-[#5B21B6] text-white font-bold text-[10px] uppercase mr-2">Primary</span>
                            <b>Public Customer Onboarding Form Link (Share Instead of Google Form):</b>
                            <code class="ml-2 text-primary font-semibold select-all">{{ publicFormUrl }}</code>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" @click="copyPublicLink(publicFormUrl, 'Public Form link')"
                                class="px-3 py-1 rounded-lg bg-white border border-purple-300 text-purple-800 font-bold hover:bg-purple-100">
                                Copy Form Link
                            </button>
                            <a :href="publicFormUrl" target="_blank"
                                class="px-3 py-1 rounded-lg bg-[#5B21B6] text-white font-bold hover:opacity-90">
                                Open Form
                            </a>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-purple-200/70">
                        <div>
                            <b>Full Customer Subscription Portal Link:</b>
                            <code class="ml-2 text-primary select-all">{{ portalUrl }}</code>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" @click="copyPublicLink(portalUrl, 'Subscription Portal link')"
                                class="px-3 py-1 rounded-lg bg-white border border-purple-200 text-heading font-semibold hover:bg-slate-50">
                                Copy Portal Link
                            </button>
                            <a :href="portalUrl" target="_blank"
                                class="px-3 py-1 rounded-lg bg-white border border-purple-200 text-primary font-semibold hover:bg-purple-50">
                                Open Portal
                            </a>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-purple-200/70 text-slate-600">
                        <div>
                            <b>Google Form Webhook URL (Kept Active During Changeover):</b>
                            <code class="ml-2 text-slate-800 select-all">{{ googleWebhookUrl }}</code>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" @click="copyPublicLink(googleWebhookUrl, 'Google Form webhook URL')"
                                class="px-3 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 font-semibold hover:bg-slate-100">
                                Copy Webhook
                            </button>
                            <button type="button" @click="simulateGoogleFormLead" :disabled="busy"
                                class="px-3 py-1 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 font-semibold hover:bg-indigo-100">
                                Test Sample Lead
                            </button>
                        </div>
                    </div>
                </div>
                <div>
                    <button type="submit" :disabled="busy" class="db-btn py-2.5 px-6 text-white bg-primary rounded-lg">
                        Save All Plans &amp; Global Settings
                    </button>
                </div>
            </form>
        </div>

        <!-- TAB 4: MIX-AND-MATCH WEEKLY MEAL PLANNER & INDIVIDUAL RECIPES -->
        <div v-if="activeTab === 'menu'" class="space-y-4">
            <!-- Hero Banner matching FitPanther Mockup -->
            <div class="relative rounded-2xl border border-purple-200 bg-gradient-to-r from-[#F1EBFE] via-[#FAF7FF] to-[#EDE9FE] p-4 sm:p-5 shadow-xs overflow-hidden">
                <img :src="'/images/fitpanther/planner-hero-bowl.jpg'" alt="FitPanther Healthy Bowl"
                    class="hidden md:block absolute right-0 top-0 h-full w-64 object-cover object-left pointer-events-none select-none opacity-95"
                    style="mask-image: linear-gradient(to left, black 62%, transparent 100%); -webkit-mask-image: linear-gradient(to left, black 62%, transparent 100%);" />
                <div class="relative z-10 space-y-3 max-w-4xl">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-[#5B21B6] to-[#7C3AED] text-white flex items-center justify-center shadow-sm shrink-0">
                            <i class="fa-regular fa-calendar-days text-base"></i>
                        </div>
                        <div>
                            <h3 class="text-base sm:text-lg font-extrabold text-heading">Mix &amp; Match Weekly Meal Planner &amp; Individual Recipes</h3>
                            <p class="text-xs text-paragraph">
                                Drag individual recipes onto any day slot or adjust g/pcs portions — target nutrition charts &amp; daily macros calculate automatically.
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button v-for="w in [1,2,3,4]" :key="w" @click="selectedWeek = w"
                            :class="selectedWeek === w ? 'bg-[#5B21B6] text-white shadow-sm' : 'bg-white text-heading border border-purple-200 hover:bg-purple-50'"
                            class="px-4 py-1.5 rounded-full text-xs font-bold transition">
                            Week {{ w }}
                        </button>
                        <select v-model="menuBoardPref" class="db-field-control bg-white rounded-full w-28 text-xs h-8 font-bold border-purple-200">
                            <option value="Non-Veg">Non-Veg</option>
                            <option value="Veg">Veg</option>
                        </select>
                        <button type="button" @click="toggleAllDays"
                            class="px-3.5 py-1.5 rounded-full bg-white text-[#5B21B6] border border-purple-200 text-xs font-bold hover:bg-purple-50">
                            {{ areAllDaysExpanded ? "Collapse All" : "Expand All" }}
                        </button>
                        <button type="button" data-drawer="#sidebar" @click.stop="openCreateRecipeModal" :disabled="busy"
                            class="px-4 py-1.5 rounded-full bg-emerald-500 text-white text-xs font-bold hover:bg-emerald-600 shadow-xs">
                            + Add Item / Recipe (Walk-In &amp; Planner)
                        </button>
                    </div>
                    <!-- 4-Week Goal Template Selector -->
                    <div class="flex flex-wrap items-center gap-1.5 pt-1">
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#5B21B6] mr-1">Goal Template:</span>
                        <button v-for="gt in goalTemplates" :key="gt.key" type="button" @click="menuBoardGoal = gt.key"
                            :class="menuBoardGoal === gt.key ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-white text-heading border-purple-200 hover:bg-purple-50'"
                            class="px-3 py-1 rounded-full border text-[11px] font-bold transition">
                            {{ gt.label }}
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex flex-col xl:flex-row gap-3.5 items-start">
                <!-- LEFT: COLLAPSIBLE MON-SUN WEEKLY MIX & MATCH BOARD -->
                <div class="flex-1 min-w-0 w-full space-y-2.5">
                    <div v-for="day in weekDays" :key="day.num"
                        class="rounded-2xl border border-purple-200 bg-slate-50/70 overflow-hidden">
                        <!-- Collapsible Day Header -->
                        <div @click="toggleDayExpanded(day.num)"
                            class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 cursor-pointer hover:bg-purple-50/60 transition select-none">
                            <div class="flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-white border border-purple-200 text-primary text-xs font-extrabold flex items-center justify-center">
                                    {{ isDayExpanded(day.num) ? "▾" : "▸" }}
                                </span>
                                <span class="text-sm font-extrabold text-heading">
                                    Week {{ selectedWeek }} • {{ day.label }}
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                                <span class="px-2.5 py-0.5 rounded-full bg-white border border-purple-200 text-primary">
                                    {{ weekDayTotals(day.num).calories }} kcal • {{ weekDayTotals(day.num).protein }}P / {{ weekDayTotals(day.num).carbs }}C / {{ weekDayTotals(day.num).fat }}F
                                </span>
                                <span v-if="weekDayTotals(day.num).cost > 0"
                                    class="px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700"
                                    title="Estimated ingredient / making cost">
                                    Approx Cost: ₹{{ weekDayTotals(day.num).cost }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-purple-100 text-primary">
                                    {{ menuBoardPref }}
                                </span>
                            </div>
                        </div>

                        <!-- COLLAPSED TEXT-ONLY LIST VIEW (NO IMAGES, NO CHARTS, NO CARDS) -->
                        <div v-if="!isDayExpanded(day.num)" class="px-3.5 pb-2.5 pt-1 border-t border-purple-100/80 divide-y divide-purple-100/70 bg-white/80">
                            <div v-for="slot in ['Lunch', 'Dinner']" :key="slot"
                                @dragenter.prevent="onWeekDragEnter(`${day.num}-${slot}`)"
                                @dragover.prevent
                                @dragleave="onWeekDragLeave($event, `${day.num}-${slot}`)"
                                @drop.prevent="dropOnWeekSlot(day.num, slot)"
                                :class="dragOverWeekKey === `${day.num}-${slot}` ? 'bg-purple-100/80' : ''"
                                class="py-1.5 flex flex-wrap items-center justify-between gap-2 text-xs transition-colors">
                                <div class="flex items-center gap-2 min-w-0 flex-1">
                                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-extrabold text-[10px] uppercase shrink-0">
                                        {{ slot }}
                                    </span>
                                    <span class="font-semibold text-heading truncate">
                                        {{ collapsedSlotSummary(findWeekSlotItem(day.num, slot, menuBoardPref)) }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0 text-[11px] font-bold">
                                    <span v-if="findWeekSlotItem(day.num, slot, menuBoardPref)" class="text-primary">
                                        {{ findWeekSlotItem(day.num, slot, menuBoardPref).calories_kcal || 0 }} kcal •
                                        {{ findWeekSlotItem(day.num, slot, menuBoardPref).protein_g || 0 }}P/{{ findWeekSlotItem(day.num, slot, menuBoardPref).carbs_g || 0 }}C/{{ findWeekSlotItem(day.num, slot, menuBoardPref).fat_g || 0 }}F
                                    </span>
                                    <span v-if="mealCostTotal(findWeekSlotItem(day.num, slot, menuBoardPref)?.recipe_items) > 0"
                                        class="text-emerald-700" title="Estimated making cost">
                                        Approx ₹{{ mealCostTotal(findWeekSlotItem(day.num, slot, menuBoardPref)?.recipe_items) }}
                                    </span>
                                    <button type="button" @click="toggleDayExpanded(day.num)"
                                        class="px-2 py-0.5 rounded bg-purple-50 text-primary border border-purple-200 text-[10px] font-bold hover:bg-purple-100">
                                        Edit
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- EXPANDED VIEW: SINGLE UNIFIED BOX WITH SEPARATOR LINE BETWEEN LUNCH & DINNER -->
                        <div v-else class="mx-3 mb-3 rounded-2xl border border-purple-200 bg-white divide-y divide-purple-200 overflow-hidden shadow-2xs">
                            <div v-for="slot in ['Lunch', 'Dinner']" :key="slot"
                                @dragenter.prevent="onWeekDragEnter(`${day.num}-${slot}`)"
                                @dragover.prevent
                                @dragleave="onWeekDragLeave($event, `${day.num}-${slot}`)"
                                @drop.prevent="dropOnWeekSlot(day.num, slot)"
                                :class="dragOverWeekKey === `${day.num}-${slot}`
                                    ? 'bg-purple-50/90 ring-2 ring-inset ring-primary'
                                    : 'bg-white'"
                                class="relative p-3.5 flex flex-col gap-2.5 transition-colors duration-150">
                                <div v-if="dragOverWeekKey === `${day.num}-${slot}`"
                                    class="pointer-events-none absolute top-2 right-3 z-10 px-3 py-1 rounded-full bg-primary text-white font-bold text-xs shadow">
                                    + Drop “{{ adminDraggedDish?.name || adminDraggedDish?.meal_name }}” into {{ slot }}
                                </div>

                                <template v-if="findWeekSlotItem(day.num, slot, menuBoardPref)">
                                    <!-- Compact Slot Bar -->
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm">{{ slot === 'Lunch' ? '☀️' : '🌙' }}</span>
                                            <span class="text-xs sm:text-sm font-extrabold text-heading">
                                                {{ slot }} • {{ day.label }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 font-bold text-[10px]">
                                                {{ (findWeekSlotItem(day.num, slot, menuBoardPref).recipe_items || []).length }} items
                                            </span>
                                            <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full"
                                                v-if="mealCostTotal(findWeekSlotItem(day.num, slot, menuBoardPref).recipe_items) > 0"
                                                title="Estimated recipe making cost">
                                                Approx Cost: ₹{{ mealCostTotal(findWeekSlotItem(day.num, slot, menuBoardPref).recipe_items) }}
                                            </span>
                                        </div>
                                        <button type="button"
                                            @click="openTargetModal(day.num, slot, findWeekSlotItem(day.num, slot, menuBoardPref))"
                                            class="px-2.5 py-1 rounded-lg bg-purple-50 border border-purple-200 text-primary text-[11px] font-bold hover:bg-purple-100">
                                            🎯 Targets
                                        </button>
                                    </div>

                                    <!-- Main Body: Full Pie Chart + Macro Bars + Auto-Hide Micros Column Left + 7-Col Square Cards Right -->
                                    <div class="flex flex-col lg:flex-row gap-3.5 items-stretch">
                                        <!-- LEFT: FULL PIE CHART + PROGRESS BARS + EXPANDABLE MICROS COLUMN -->
                                        <div :class="shouldShowMicros(`w-${day.num}-${slot}`, (findWeekSlotItem(day.num, slot, menuBoardPref).recipe_items || []).length) ? 'w-full lg:w-[400px]' : 'w-full lg:w-[290px]'"
                                            class="shrink-0 rounded-2xl bg-slate-50/90 border border-slate-200/80 p-3 flex items-center gap-3 transition-all duration-200">
                                            <div class="flex flex-col items-center shrink-0 w-[118px]">
                                                <svg viewBox="0 0 120 120" class="w-[112px] h-[112px]" @mouseleave="hoveredDonut = null">
                                                    <g v-for="seg in svgPieWedges(findWeekSlotItem(day.num, slot, menuBoardPref), slot, menuBoardPref, menuBoardGoal)"
                                                        :key="seg.key"
                                                        class="cursor-pointer transition-opacity duration-150"
                                                        :style="{ opacity: hoveredDonut && hoveredDonut.boxKey === `w-${day.num}-${slot}` && hoveredDonut.key !== seg.key ? 0.42 : 1 }"
                                                        @mouseenter="hoveredDonut = { boxKey: `w-${day.num}-${slot}`, key: seg.key, label: seg.label, actual: seg.actual, target: seg.target, unit: seg.unit, color: seg.color }">
                                                        <path :d="seg.bgPath" :fill="seg.trackColor" stroke="#ffffff"
                                                            :stroke-width="hoveredDonut && hoveredDonut.boxKey === `w-${day.num}-${slot}` && hoveredDonut.key === seg.key ? 2 : 1.5" />
                                                        <path :d="seg.fgPath" :fill="seg.color" />
                                                    </g>
                                                </svg>
                                                <div class="mt-1 h-[34px] w-full flex flex-col items-center justify-center overflow-hidden rounded-xl bg-white border border-purple-100 px-1.5 text-center leading-tight shadow-2xs">
                                                    <template v-if="hoveredDonut && hoveredDonut.boxKey === `w-${day.num}-${slot}`">
                                                        <span class="text-[10px] font-extrabold truncate max-w-full" :style="{ color: hoveredDonut.color }">
                                                            {{ hoveredDonut.label }} • {{ hoveredDonut.actual }}/{{ hoveredDonut.target }}{{ hoveredDonut.unit }}
                                                        </span>
                                                        <span class="text-[9px] font-bold text-paragraph">
                                                            {{ targetPct(hoveredDonut.actual, hoveredDonut.target) }}% of target
                                                        </span>
                                                    </template>
                                                    <template v-else>
                                                        <span class="text-[11px] font-extrabold text-heading">{{ findWeekSlotItem(day.num, slot, menuBoardPref).calories_kcal || 0 }} kcal</span>
                                                        <span class="text-[9px] font-semibold text-paragraph">Total Meal</span>
                                                    </template>
                                                </div>
                                            </div>

                                            <div class="flex-1 min-w-0 flex gap-2.5 items-start">
                                                <!-- Column 1: Macros with Bars & Values -->
                                                <div class="flex-1 min-w-0 space-y-1 text-[10.5px]">
                                                    <div class="flex items-center justify-between gap-1 mb-0.5">
                                                        <span class="font-extrabold text-heading text-[11px]">Nutrition Target</span>
                                                        <button type="button"
                                                            @click.stop="toggleMicrosExpanded(`w-${day.num}-${slot}`, (findWeekSlotItem(day.num, slot, menuBoardPref).recipe_items || []).length)"
                                                            class="px-1.5 py-0.5 rounded bg-white border border-purple-200 text-[9.5px] font-bold text-primary hover:bg-purple-50 shrink-0"
                                                            title="Show or hide Vitamins & Minerals">
                                                            Micros {{ shouldShowMicros(`w-${day.num}-${slot}`, (findWeekSlotItem(day.num, slot, menuBoardPref).recipe_items || []).length) ? "▴" : "▾" }}
                                                        </button>
                                                    </div>
                                                    <div v-for="bar in slotMacroRows(findWeekSlotItem(day.num, slot, menuBoardPref), slot, menuBoardPref, menuBoardGoal)" :key="bar.key"
                                                        @mouseenter="hoveredDonut = { boxKey: `w-${day.num}-${slot}`, key: bar.donutKey, label: bar.label, actual: bar.actual, target: bar.target, unit: bar.unit, color: macroDotColor(bar.key) }"
                                                        @mouseleave="hoveredDonut = null"
                                                        :class="hoveredDonut && hoveredDonut.boxKey === `w-${day.num}-${slot}` && hoveredDonut.key === bar.donutKey ? 'bg-white ring-1 ring-purple-200 px-1 -mx-1 rounded' : ''"
                                                        class="space-y-0.5 cursor-default transition-all">
                                                        <div class="flex items-center justify-between gap-1 leading-tight">
                                                            <span class="flex items-center gap-1 font-semibold text-heading">
                                                                <span class="w-1.5 h-1.5 rounded-full shrink-0" :style="{ backgroundColor: macroDotColor(bar.key) }"></span>
                                                                <span>{{ bar.label }}</span>
                                                            </span>
                                                            <span class="font-bold whitespace-nowrap"
                                                                :class="targetPct(bar.actual, bar.target) > 110 ? 'text-rose-600' : (targetPct(bar.actual, bar.target) >= 85 ? 'text-emerald-700' : 'text-primary')">
                                                                {{ bar.actual }}/{{ bar.target }}{{ bar.unit }}
                                                            </span>
                                                        </div>
                                                        <div class="h-1.5 w-full rounded-full bg-slate-200 overflow-hidden">
                                                            <div class="h-full rounded-full transition-all duration-300"
                                                                :style="{ width: Math.min(100, targetPct(bar.actual, bar.target)) + '%', backgroundColor: macroDotColor(bar.key) }"></div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Column 2: Vitamins & Minerals (Auto-hidden when crowded >= 4 recipes; expandable via arrow) -->
                                                <div v-if="shouldShowMicros(`w-${day.num}-${slot}`, (findWeekSlotItem(day.num, slot, menuBoardPref).recipe_items || []).length)"
                                                    class="w-[104px] shrink-0 border-l border-slate-200 pl-2.5 space-y-1 text-[10px]">
                                                    <div class="font-extrabold text-emerald-800 text-[10.5px] mb-0.5">Vit &amp; Min</div>
                                                    <div v-for="mbar in slotMicroRows(findWeekSlotItem(day.num, slot, menuBoardPref), slot, menuBoardPref, menuBoardGoal)" :key="mbar.key"
                                                        class="space-y-0.5">
                                                        <div class="flex items-center justify-between gap-1 leading-tight">
                                                            <span class="font-semibold text-emerald-900">{{ mbar.label }}</span>
                                                            <span class="font-bold text-emerald-700 whitespace-nowrap">{{ mbar.actual }}/{{ mbar.target }}</span>
                                                        </div>
                                                        <div class="h-1 w-full rounded-full bg-emerald-100 overflow-hidden">
                                                            <div class="h-full rounded-full bg-emerald-500 transition-all duration-300"
                                                                :style="{ width: Math.min(100, targetPct(mbar.actual, mbar.target)) + '%' }"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- RIGHT: AUTO-ALIGNING SQUARED CARDS (FITS 7+ ITEMS/ROW WITH FOOD THUMB + PORTION EDITOR) -->
                                        <div class="flex-1 min-w-0 grid grid-cols-2 sm:grid-cols-4 md:grid-cols-5 xl:grid-cols-7 gap-2 items-stretch">
                                            <div v-for="ri in findWeekSlotItem(day.num, slot, menuBoardPref).recipe_items" :key="ri.item_id"
                                                class="p-2 rounded-2xl bg-white border border-purple-200 hover:border-primary flex flex-col justify-between gap-1 text-center shadow-2xs transition">
                                                <div class="flex items-center justify-between gap-1">
                                                    <span class="px-1.5 py-0.5 rounded-md bg-purple-50 text-[8.5px] font-extrabold uppercase text-primary truncate">
                                                        {{ ri.recipe_role || 'item' }}
                                                    </span>
                                                    <button type="button" @click="removeSlotRecipe(day.num, slot, ri)"
                                                        class="w-4 h-4 rounded-full bg-red-50 border border-red-200 text-[10px] font-bold text-red-700 hover:bg-red-100 flex items-center justify-center shrink-0"
                                                        title="Remove recipe">×</button>
                                                </div>

                                                <!-- Circular Dish Food Photo -->
                                                <div class="w-11 h-11 rounded-full mx-auto overflow-hidden border border-purple-100 bg-purple-50/70 flex items-center justify-center shrink-0 shadow-2xs">
                                                    <img :src="riThumb(ri)" @error="onThumbError" :alt="ri.name" class="w-full h-full object-cover" />
                                                </div>

                                                <div class="text-[11px] font-extrabold text-heading leading-tight line-clamp-2" :title="ri.name">
                                                    {{ ri.name }}
                                                </div>

                                                <!-- Portion Size & Direct Inline Portion Editor -->
                                                <div class="space-y-0.5">
                                                    <div class="flex items-center justify-center gap-0.5">
                                                        <button type="button" @click="adjustSlotPortion(day.num, slot, ri, -0.25)"
                                                            class="w-4 h-5 rounded bg-slate-100 border border-purple-200 text-[11px] font-extrabold text-heading hover:bg-purple-100"
                                                            title="-0.25×">−</button>
                                                        <input type="number" step="any" min="1"
                                                            :value="effectivePortionInputValue(ri)"
                                                            @change="setSlotPortionExact(day.num, slot, ri, $event.target.value)"
                                                            class="w-10 h-5 text-center text-[10.5px] font-extrabold text-primary bg-white border border-purple-300 rounded px-0.5"
                                                            :title="`Base: ${ri.serving_size || '1 serving'}`" />
                                                        <span class="text-[9px] font-bold text-paragraph">{{ portionUnitSuffix(ri) }}</span>
                                                        <button type="button" @click="adjustSlotPortion(day.num, slot, ri, 0.25)"
                                                            class="w-4 h-5 rounded bg-slate-100 border border-purple-200 text-[11px] font-extrabold text-heading hover:bg-purple-100"
                                                            title="+0.25×">+</button>
                                                    </div>
                                                    <div class="text-[9.5px] font-bold text-primary leading-tight">
                                                        {{ Math.round((ri.calories_kcal || 0) * (ri.qty || 1)) }} cal • {{ Math.round((ri.protein_g || 0) * (ri.qty || 1)) }}P
                                                    </div>
                                                    <div class="text-[8.5px] text-paragraph leading-tight">
                                                        {{ Math.round((ri.carbs_g || 0) * (ri.qty || 1)) }}C • {{ Math.round((ri.fat_g || 0) * (ri.qty || 1)) }}F • {{ Math.round((ri.fiber_g || 0) * (ri.qty || 1)) }}Fib
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Dashed + Add Recipe Card inside Grid -->
                                            <button type="button" @click="openQuickPickModal(day.num, slot)"
                                                class="min-h-[142px] p-2 rounded-xl border-2 border-dashed border-purple-300 bg-purple-50/30 hover:bg-purple-50 flex flex-col items-center justify-center gap-1 text-primary font-bold text-[11px] transition">
                                                <span class="w-6 h-6 rounded-full border-2 border-primary flex items-center justify-center text-sm leading-none">+</span>
                                                <span>Add Recipe</span>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                                <template v-else>
                                    <div class="py-4 text-center text-paragraph flex flex-wrap items-center justify-center gap-3">
                                        <span class="text-xs font-bold text-heading">{{ slot }} — Empty Slot</span>
                                        <button type="button" @click="openQuickPickModal(day.num, slot)"
                                            class="px-3 py-1 rounded-lg bg-primary text-white text-xs font-bold">
                                            + Add Recipe
                                        </button>
                                        <button type="button" @click="openTargetModal(day.num, slot, null)"
                                            class="px-2.5 py-1 rounded-lg bg-purple-50 border border-purple-200 text-primary text-xs font-bold">
                                            🎯 Targets
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT: SLIM DRAGGABLE INDIVIDUAL RECIPES LIBRARY (FIXED 270px ON DESKTOP, OWNER REF PRICE) -->
                <aside class="w-full xl:w-[270px] shrink-0 xl:sticky xl:top-4 rounded-2xl border border-purple-200 bg-purple-50/40 p-3 space-y-2 overflow-hidden">
                    <div class="flex items-center justify-between gap-1.5">
                        <div class="min-w-0">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-primary">Drag &amp; Mix</div>
                            <h4 class="text-sm font-extrabold text-heading truncate">Recipes ({{ filteredAdminRecipes.length }})</h4>
                        </div>
                        <button type="button" data-drawer="#sidebar" @click.stop="openCreateRecipeModal" class="shrink-0 px-2.5 py-1 rounded-lg bg-primary text-white text-[11px] font-bold">
                            + Add
                        </button>
                    </div>
                    <input v-model="adminPaletteSearch" type="text" placeholder="Search chicken, paneer, millet..."
                        class="db-field-control bg-white text-xs h-8" />
                    <div class="flex flex-wrap gap-1 text-[10px] font-bold">
                        <button v-for="rf in availableAdminRoles" :key="rf" @click="adminRecipeRole = rf"
                            :class="adminRecipeRole === rf ? 'bg-primary text-white' : 'bg-white text-heading border'"
                            class="px-2 py-0.5 rounded uppercase">
                            {{ rf }}
                        </button>
                    </div>
                    <div class="flex flex-wrap gap-1 text-[11px] font-bold">
                        <button v-for="pf in ['All', 'Non-Veg', 'Veg']" :key="pf" @click="adminPalettePref = pf"
                            :class="adminPalettePref === pf ? 'bg-primary text-white' : 'bg-white text-heading border'"
                            class="px-2 py-0.5 rounded-lg">
                            {{ pf }}
                        </button>
                    </div>
                    <div class="max-h-[780px] overflow-y-auto space-y-1.5 pr-1">
                        <div v-for="r in filteredAdminRecipes" :key="r.id"
                            draggable="true"
                            @dragstart="startAdminDrag(r, $event)"
                            @dragend="endAdminDrag"
                            class="p-2 rounded-xl border border-purple-200 bg-white hover:border-primary cursor-grab active:cursor-grabbing shadow-2xs select-none">
                            <div class="flex items-start justify-between gap-1.5">
                                <div class="flex items-start gap-1.5 min-w-0">
                                    <div class="w-9 h-9 rounded-full overflow-hidden border border-purple-100 bg-purple-50/70 flex items-center justify-center shrink-0 mt-0.5">
                                        <img :src="riThumb({ item_id: r.id, thumb: r.thumb, recipe_role: r.recipe_role, meal_preference: Number(r.item_type) === 5 ? 'Veg' : 'Non-Veg', name: r.name })" @error="onThumbError" :alt="r.name" class="w-full h-full object-cover" />
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-heading leading-snug break-words">
                                            {{ r.name }}
                                            <span v-if="r.serving_size" class="text-[10.5px] font-normal text-paragraph">({{ r.serving_size }})</span>
                                        </div>
                                        <div class="text-[10.5px] text-paragraph flex flex-wrap gap-1 mt-0.5">
                                            <span :class="Number(r.item_type) === 5 ? 'text-emerald-700 font-bold' : 'text-rose-700 font-bold'">
                                                {{ Number(r.item_type) === 5 ? 'Veg' : 'Non-Veg' }}
                                            </span>
                                            <span v-if="Number(r.cost_price || 0) > 0" title="Approx ingredient cost">• Cost ₹{{ Number(r.cost_price).toFixed(0) }}</span>
                                            <span v-else title="Walk-in price">• Price ₹{{ Number(r.price || 0).toFixed(0) }}</span>
                                        </div>
                                    </div>
                                </div>
                                <button type="button" data-drawer="#sidebar" @mousedown.stop @click.stop="openEditRecipeModal(r)"
                                    class="shrink-0 px-2 py-0.5 rounded bg-purple-50 text-primary border border-purple-200 font-bold text-[10.5px] hover:bg-purple-100">
                                    Edit
                                </button>
                            </div>
                            <div class="mt-1 text-[10.5px] font-semibold text-primary">
                                {{ r.calories_kcal || 0 }} cal • {{ r.protein_g || 0 }}P/{{ r.carbs_g || 0 }}C/{{ r.fat_g || 0 }}F/{{ r.fiber_g || 0 }}Fib
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>

        <!-- EDIT SUBSCRIBER PLAN & OVERRIDES MODAL (ALL 14 GOOGLE FORM FIELDS + INLINE "+" ADD) -->
        <div v-if="overrideModal.open" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-3xl w-full p-6 shadow-xl my-4 max-h-[92vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-2 mb-3">
                    <div>
                        <h3 class="text-lg font-bold text-heading">Edit Subscriber Plan &amp; Custom Overrides</h3>
                        <p class="text-xs text-paragraph">
                            Customer: <b>{{ overrideModal.sub?.user?.name }}</b> (+91 {{ overrideModal.sub?.user?.phone }}) — all 14 Google Form fields, inline <b>+</b> option add, and per-lead cutoffs.
                        </p>
                    </div>
                    <button type="button" @click="overrideModal.open = false" class="px-2.5 py-1 rounded-lg bg-slate-100 font-bold text-xs">✕</button>
                </div>
                <form @submit.prevent="saveOverrides" class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <label class="md:col-span-2 flex items-center gap-2 font-semibold">
                        <input type="checkbox" v-model="overrideModal.form.is_trial" />
                        Mark as Trial Plan
                    </label>

                    <!-- Plan Tier with inline "+" -->
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="db-field-title mb-0">Plan Tier</label>
                            <button type="button" @click="inlinePlanAdd = { open: !inlinePlanAdd.open, targetModal: 'override', name: '', days: 7, rate_per_meal: 220, saving: false }"
                                class="text-[11px] font-extrabold text-primary hover:underline">+ New Plan</button>
                        </div>
                        <select v-model="overrideModal.form.plan_code" class="db-field-control mt-1">
                            <option v-for="p in plansEditor" :key="p.code" :value="p.code">{{ p.name }} ({{ p.days }}d • ₹{{ p.rate_per_meal }}/meal)</option>
                            <option value="custom">custom</option>
                        </select>
                        <div v-if="inlinePlanAdd.open && inlinePlanAdd.targetModal === 'override'" class="mt-1.5 p-2 rounded-lg bg-purple-50 border border-purple-200 grid grid-cols-12 gap-1.5">
                            <input v-model="inlinePlanAdd.name" type="text" placeholder="Plan Name" class="col-span-5 db-field-control bg-white h-7 text-[11px]" />
                            <input v-model.number="inlinePlanAdd.days" type="number" min="1" placeholder="Days" class="col-span-2 db-field-control bg-white h-7 text-[11px]" />
                            <input v-model.number="inlinePlanAdd.rate_per_meal" type="number" min="1" placeholder="₹" class="col-span-3 db-field-control bg-white h-7 text-[11px]" />
                            <button type="button" @click="saveInlinePlanTier(overrideModal.form)" :disabled="inlinePlanAdd.saving"
                                class="col-span-2 rounded bg-primary text-white font-bold text-[10px]">Add</button>
                        </div>
                    </div>

                    <!-- Age & Gender (+ inline add) -->
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="db-field-title">Age</label>
                            <input v-model.number="overrideModal.form.age" type="number" min="10" max="100" placeholder="e.g. 28" class="db-field-control" />
                        </div>
                        <div>
                            <div class="flex items-center justify-between">
                                <label class="db-field-title mb-0">Gender</label>
                                <button type="button" @click="toggleInlineOption('genders', 'override')"
                                    class="text-[11px] font-extrabold text-primary hover:underline">+</button>
                            </div>
                            <select v-model="overrideModal.form.gender" class="db-field-control mt-1">
                                <option v-for="g in optionListWithValue('genders', overrideModal.form.gender)" :key="g" :value="g">{{ g }}</option>
                            </select>
                            <div v-if="inlineOptionAdd.field === 'genders' && inlineOptionAdd.targetModal === 'override'" class="mt-1 flex gap-1">
                                <input v-model="inlineOptionAdd.value" type="text" placeholder="Add Gender" class="db-field-control h-7 text-[11px] flex-1" @keyup.enter.prevent="saveInlineOption('genders', overrideModal.form, 'gender')" />
                                <button type="button" @click="saveInlineOption('genders', overrideModal.form, 'gender')" :disabled="inlineOptionAdd.saving" class="px-2 rounded bg-primary text-white font-bold text-[10px]">Add</button>
                            </div>
                        </div>
                    </div>

                    <!-- Height & Weight -->
                    <div>
                        <label class="db-field-title">Height &amp; Weight</label>
                        <input v-model="overrideModal.form.height_weight_raw" type="text" placeholder="e.g. 175 cm / 72 kg" class="db-field-control" />
                    </div>

                    <!-- Fitness Goal (+ inline add) -->
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="db-field-title mb-0">Fitness Goal</label>
                            <button type="button" @click="toggleInlineOption('fitness_goals', 'override')"
                                class="text-[11px] font-extrabold text-primary hover:underline">+ Add</button>
                        </div>
                        <select v-model="overrideModal.form.fitness_goal" class="db-field-control mt-1">
                            <option v-for="g in optionListWithValue('fitness_goals', overrideModal.form.fitness_goal)" :key="g" :value="g">{{ g }}</option>
                        </select>
                        <div v-if="inlineOptionAdd.field === 'fitness_goals' && inlineOptionAdd.targetModal === 'override'" class="mt-1 flex gap-1">
                            <input v-model="inlineOptionAdd.value" type="text" placeholder="e.g. Weight Gain / PCOS" class="db-field-control h-7 text-[11px] flex-1" @keyup.enter.prevent="saveInlineOption('fitness_goals', overrideModal.form, 'fitness_goal')" />
                            <button type="button" @click="saveInlineOption('fitness_goals', overrideModal.form, 'fitness_goal')" :disabled="inlineOptionAdd.saving" class="px-2.5 rounded bg-primary text-white font-bold text-[10px]">Add</button>
                        </div>
                    </div>

                    <!-- Meal Preference (+ inline add) -->
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="db-field-title mb-0">Meal Preference</label>
                            <button type="button" @click="toggleInlineOption('meal_preferences', 'override')"
                                class="text-[11px] font-extrabold text-primary hover:underline">+ Add</button>
                        </div>
                        <select v-model="overrideModal.form.meal_preference" class="db-field-control mt-1">
                            <option v-for="mp in optionListWithValue('meal_preferences', overrideModal.form.meal_preference)" :key="mp" :value="mp">{{ mp }}</option>
                        </select>
                        <div v-if="inlineOptionAdd.field === 'meal_preferences' && inlineOptionAdd.targetModal === 'override'" class="mt-1 flex gap-1">
                            <input v-model="inlineOptionAdd.value" type="text" placeholder="e.g. Eggetarian" class="db-field-control h-7 text-[11px] flex-1" @keyup.enter.prevent="saveInlineOption('meal_preferences', overrideModal.form, 'meal_preference')" />
                            <button type="button" @click="saveInlineOption('meal_preferences', overrideModal.form, 'meal_preference')" :disabled="inlineOptionAdd.saving" class="px-2.5 rounded bg-primary text-white font-bold text-[10px]">Add</button>
                        </div>
                    </div>

                    <!-- Medical Conditions (+ inline add) -->
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="db-field-title mb-0">Medical Conditions</label>
                            <button type="button" @click="toggleInlineOption('medical_conditions', 'override')"
                                class="text-[11px] font-extrabold text-primary hover:underline">+ Add</button>
                        </div>
                        <select v-model="overrideModal.form.medical_conditions" class="db-field-control mt-1">
                            <option v-for="mc in optionListWithValue('medical_conditions', overrideModal.form.medical_conditions)" :key="mc" :value="mc">{{ mc }}</option>
                        </select>
                        <div v-if="inlineOptionAdd.field === 'medical_conditions' && inlineOptionAdd.targetModal === 'override'" class="mt-1 flex gap-1">
                            <input v-model="inlineOptionAdd.value" type="text" placeholder="e.g. PCOS / Cholesterol" class="db-field-control h-7 text-[11px] flex-1" @keyup.enter.prevent="saveInlineOption('medical_conditions', overrideModal.form, 'medical_conditions')" />
                            <button type="button" @click="saveInlineOption('medical_conditions', overrideModal.form, 'medical_conditions')" :disabled="inlineOptionAdd.saving" class="px-2.5 rounded bg-primary text-white font-bold text-[10px]">Add</button>
                        </div>
                    </div>

                    <!-- Allergies / Foods to Avoid (+ preset & inline add) -->
                    <div class="md:col-span-2">
                        <div class="flex items-center justify-between">
                            <label class="db-field-title mb-0">Any Allergies &amp; Foods to Avoid <span class="font-normal text-paragraph">(nuts, milk, gluten, seafood, eggs, spicy foods)</span></label>
                            <button type="button" @click="toggleInlineOption('allergies', 'override')"
                                class="text-[11px] font-extrabold text-primary hover:underline">+ Add Preset</button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mt-1">
                            <select @change="applyAllergyPreset(overrideModal.form, $event.target.value); $event.target.value = ''" class="db-field-control">
                                <option value="">Quick add allergy preset...</option>
                                <option v-for="al in formOptions.allergies" :key="al" :value="al">{{ al }}</option>
                            </select>
                            <input v-model="overrideModal.form.allergies_avoid" type="text" placeholder="e.g. No Peanuts, No Mushrooms (or None)" class="sm:col-span-2 db-field-control" />
                        </div>
                        <div v-if="inlineOptionAdd.field === 'allergies' && inlineOptionAdd.targetModal === 'override'" class="mt-1 flex gap-1">
                            <input v-model="inlineOptionAdd.value" type="text" placeholder="New allergy preset (e.g. Soy / Sesame)" class="db-field-control h-7 text-[11px] flex-1" @keyup.enter.prevent="saveInlineOption('allergies', overrideModal.form, 'allergies_avoid')" />
                            <button type="button" @click="saveInlineOption('allergies', overrideModal.form, 'allergies_avoid')" :disabled="inlineOptionAdd.saving" class="px-2.5 rounded bg-primary text-white font-bold text-[10px]">Add</button>
                        </div>
                    </div>

                    <!-- Meal Plan, Meal Type, Start Date -->
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="db-field-title">Meal Plan</label>
                            <select v-model="overrideModal.form.meals_per_day" @change="syncOverrideMealPlan" class="db-field-control">
                                <option value="1 Meal/Day">1 Meal/Day</option>
                                <option value="2 Meal/Day">2 Meal/Day</option>
                            </select>
                        </div>
                        <div>
                            <label class="db-field-title">Meal Type</label>
                            <select v-model="overrideModal.form.meal_slot" @change="syncOverrideMealSlot" class="db-field-control">
                                <option value="Lunch">Lunch</option>
                                <option value="Dinner">Dinner</option>
                                <option value="Lunch & Dinner">Lunch &amp; Dinner</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="db-field-title">Starting Date</label>
                        <input v-model="overrideModal.form.start_date" type="date" class="db-field-control" />
                    </div>

                    <div class="md:col-span-2">
                        <label class="db-field-title">Delivery Address</label>
                        <textarea v-model="overrideModal.form.delivery_address" rows="2" class="db-field-control"></textarea>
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

        <!-- CREATE NEW SUBSCRIBER / TRIAL MODAL (ALL 14 GOOGLE FORM FIELDS + INLINE "+" ADD) -->
        <div v-if="createSubModal.open" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-3xl w-full p-6 shadow-xl my-4 max-h-[92vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-2 mb-3">
                    <div>
                        <h3 class="text-lg font-bold text-heading">Add New Subscriber / Custom Plan</h3>
                        <p class="text-xs text-paragraph">Complete 14-field Customer Details onboarding — add new dropdown options right inline via <b>+</b>.</p>
                    </div>
                    <button type="button" @click="createSubModal.open = false" class="px-2.5 py-1 rounded-lg bg-slate-100 font-bold text-xs">✕</button>
                </div>
                <form @submit.prevent="saveNewSubscriber" class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="db-field-title">Customer Name *</label>
                        <input v-model="createSubModal.form.name" required type="text" placeholder="e.g. Karthik Selvam" class="db-field-control" />
                    </div>
                    <div>
                        <label class="db-field-title">Phone Number *</label>
                        <input v-model="createSubModal.form.phone" required type="text" placeholder="9842212345" class="db-field-control" />
                    </div>

                    <!-- Age & Gender (+ inline add) -->
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="db-field-title">Age *</label>
                            <input v-model.number="createSubModal.form.age" required type="number" min="10" max="100" placeholder="28" class="db-field-control" />
                        </div>
                        <div>
                            <div class="flex items-center justify-between">
                                <label class="db-field-title mb-0">Gender *</label>
                                <button type="button" @click="toggleInlineOption('genders', 'create')"
                                    class="text-[11px] font-extrabold text-primary hover:underline">+</button>
                            </div>
                            <select v-model="createSubModal.form.gender" required class="db-field-control mt-1">
                                <option v-for="g in formOptions.genders" :key="g" :value="g">{{ g }}</option>
                            </select>
                            <div v-if="inlineOptionAdd.field === 'genders' && inlineOptionAdd.targetModal === 'create'" class="mt-1 flex gap-1">
                                <input v-model="inlineOptionAdd.value" type="text" placeholder="New gender" class="db-field-control h-7 text-[11px] flex-1" @keyup.enter.prevent="saveInlineOption('genders', createSubModal.form, 'gender')" />
                                <button type="button" @click="saveInlineOption('genders', createSubModal.form, 'gender')" :disabled="inlineOptionAdd.saving" class="px-2 rounded bg-primary text-white font-bold text-[10px]">Add</button>
                            </div>
                        </div>
                    </div>

                    <!-- Height & Weight -->
                    <div>
                        <label class="db-field-title">Height &amp; Weight *</label>
                        <input v-model="createSubModal.form.height_weight_raw" required type="text" placeholder="e.g. 175 cm / 72 kg" class="db-field-control" />
                    </div>

                    <!-- Fitness Goal (+ inline add) -->
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="db-field-title mb-0">Fitness Goal *</label>
                            <button type="button" @click="toggleInlineOption('fitness_goals', 'create')"
                                class="text-[11px] font-extrabold text-primary hover:underline">+ Add</button>
                        </div>
                        <select v-model="createSubModal.form.fitness_goal" required class="db-field-control mt-1">
                            <option v-for="fg in formOptions.fitness_goals" :key="fg" :value="fg">{{ fg }}</option>
                        </select>
                        <div v-if="inlineOptionAdd.field === 'fitness_goals' && inlineOptionAdd.targetModal === 'create'" class="mt-1 flex gap-1">
                            <input v-model="inlineOptionAdd.value" type="text" placeholder="e.g. Weight Gain / Strength" class="db-field-control h-7 text-[11px] flex-1" @keyup.enter.prevent="saveInlineOption('fitness_goals', createSubModal.form, 'fitness_goal')" />
                            <button type="button" @click="saveInlineOption('fitness_goals', createSubModal.form, 'fitness_goal')" :disabled="inlineOptionAdd.saving" class="px-2.5 rounded bg-primary text-white font-bold text-[10px]">Add</button>
                        </div>
                    </div>

                    <!-- Meal Preference (+ inline add) -->
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="db-field-title mb-0">Meal Preference *</label>
                            <button type="button" @click="toggleInlineOption('meal_preferences', 'create')"
                                class="text-[11px] font-extrabold text-primary hover:underline">+ Add</button>
                        </div>
                        <select v-model="createSubModal.form.meal_preference" required class="db-field-control mt-1">
                            <option v-for="mp in formOptions.meal_preferences" :key="mp" :value="mp">{{ mp }}</option>
                        </select>
                        <div v-if="inlineOptionAdd.field === 'meal_preferences' && inlineOptionAdd.targetModal === 'create'" class="mt-1 flex gap-1">
                            <input v-model="inlineOptionAdd.value" type="text" placeholder="e.g. Eggetarian" class="db-field-control h-7 text-[11px] flex-1" @keyup.enter.prevent="saveInlineOption('meal_preferences', createSubModal.form, 'meal_preference')" />
                            <button type="button" @click="saveInlineOption('meal_preferences', createSubModal.form, 'meal_preference')" :disabled="inlineOptionAdd.saving" class="px-2.5 rounded bg-primary text-white font-bold text-[10px]">Add</button>
                        </div>
                    </div>

                    <!-- Medical Conditions (+ inline add) -->
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="db-field-title mb-0">Medical Conditions *</label>
                            <button type="button" @click="toggleInlineOption('medical_conditions', 'create')"
                                class="text-[11px] font-extrabold text-primary hover:underline">+ Add</button>
                        </div>
                        <select v-model="createSubModal.form.medical_conditions" required class="db-field-control mt-1">
                            <option v-for="mc in formOptions.medical_conditions" :key="mc" :value="mc">{{ mc }}</option>
                        </select>
                        <div v-if="inlineOptionAdd.field === 'medical_conditions' && inlineOptionAdd.targetModal === 'create'" class="mt-1 flex gap-1">
                            <input v-model="inlineOptionAdd.value" type="text" placeholder="e.g. PCOS / Thyroid" class="db-field-control h-7 text-[11px] flex-1" @keyup.enter.prevent="saveInlineOption('medical_conditions', createSubModal.form, 'medical_conditions')" />
                            <button type="button" @click="saveInlineOption('medical_conditions', createSubModal.form, 'medical_conditions')" :disabled="inlineOptionAdd.saving" class="px-2.5 rounded bg-primary text-white font-bold text-[10px]">Add</button>
                        </div>
                    </div>

                    <!-- Plan Tier (+ inline create) -->
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="db-field-title mb-0">Select Plan Tier</label>
                            <button type="button" @click="inlinePlanAdd = { open: !inlinePlanAdd.open, targetModal: 'create', name: '', days: 7, rate_per_meal: 220, saving: false }"
                                class="text-[11px] font-extrabold text-primary hover:underline">+ New Plan</button>
                        </div>
                        <select v-model="createSubModal.form.plan_code" @change="onCreatePlanSelect" class="db-field-control mt-1">
                            <option v-for="p in plansEditor" :key="p.code" :value="p.code">{{ p.name }} ({{ p.days }}d • ₹{{ p.rate_per_meal }}/meal)</option>
                        </select>
                        <div v-if="inlinePlanAdd.open && inlinePlanAdd.targetModal === 'create'" class="mt-1.5 p-2 rounded-lg bg-purple-50 border border-purple-200 grid grid-cols-12 gap-1.5">
                            <input v-model="inlinePlanAdd.name" type="text" placeholder="Plan Name" class="col-span-5 db-field-control bg-white h-7 text-[11px]" />
                            <input v-model.number="inlinePlanAdd.days" type="number" min="1" placeholder="Days" class="col-span-2 db-field-control bg-white h-7 text-[11px]" />
                            <input v-model.number="inlinePlanAdd.rate_per_meal" type="number" min="1" placeholder="₹" class="col-span-3 db-field-control bg-white h-7 text-[11px]" />
                            <button type="button" @click="saveInlinePlanTier(createSubModal.form)" :disabled="inlinePlanAdd.saving"
                                class="col-span-2 rounded bg-primary text-white font-bold text-[10px]">Add</button>
                        </div>
                    </div>

                    <!-- Allergies & Foods to Avoid (+ inline preset add) -->
                    <div class="md:col-span-2">
                        <div class="flex items-center justify-between">
                            <label class="db-field-title mb-0">Any Allergies &amp; Foods to Avoid * <span class="font-normal text-paragraph">(nuts, milk, gluten, seafood, eggs, spicy foods)</span></label>
                            <button type="button" @click="toggleInlineOption('allergies', 'create')"
                                class="text-[11px] font-extrabold text-primary hover:underline">+ Add Preset</button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mt-1">
                            <select @change="applyAllergyPreset(createSubModal.form, $event.target.value); $event.target.value = ''" class="db-field-control">
                                <option value="">Quick add allergy...</option>
                                <option v-for="al in formOptions.allergies" :key="al" :value="al">{{ al }}</option>
                            </select>
                            <input v-model="createSubModal.form.allergies_avoid" required type="text" placeholder="e.g. nuts, milk, gluten — or None" class="sm:col-span-2 db-field-control" />
                        </div>
                        <div v-if="inlineOptionAdd.field === 'allergies' && inlineOptionAdd.targetModal === 'create'" class="mt-1 flex gap-1">
                            <input v-model="inlineOptionAdd.value" type="text" placeholder="New allergy preset (e.g. Soy)" class="db-field-control h-7 text-[11px] flex-1" @keyup.enter.prevent="saveInlineOption('allergies', createSubModal.form, 'allergies_avoid')" />
                            <button type="button" @click="saveInlineOption('allergies', createSubModal.form, 'allergies_avoid')" :disabled="inlineOptionAdd.saving" class="px-2.5 rounded bg-primary text-white font-bold text-[10px]">Add</button>
                        </div>
                    </div>

                    <!-- Meal Plan & Meal Type -->
                    <div>
                        <label class="db-field-title">Meal Plan *</label>
                        <select v-model="createSubModal.form.meals_per_day" @change="syncCreateMealPlan" class="db-field-control">
                            <option value="1 Meal/Day">1 Meal/Day</option>
                            <option value="2 Meal/Day">2 Meal/Day</option>
                        </select>
                    </div>
                    <div>
                        <label class="db-field-title">Meal Type *</label>
                        <select v-model="createSubModal.form.meal_slot" @change="syncCreateMealSlot" class="db-field-control">
                            <option value="Lunch">Lunch</option>
                            <option value="Dinner">Dinner</option>
                            <option value="Lunch & Dinner">Lunch &amp; Dinner</option>
                        </select>
                    </div>

                    <!-- Duration + Google Form Presets & Start Date -->
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <label class="db-field-title mb-0">Duration (Days) *</label>
                            <div class="flex gap-1">
                                <button v-for="d in googleFormDurationPresets" :key="d" type="button"
                                    @click="createSubModal.form.duration_days = d"
                                    :class="Number(createSubModal.form.duration_days) === d ? 'bg-primary text-white' : 'bg-purple-50 text-primary'"
                                    class="px-1.5 py-0.5 rounded text-[10px] font-bold">
                                    {{ d }}d
                                </button>
                            </div>
                        </div>
                        <input v-model.number="createSubModal.form.duration_days" required type="number" min="1" class="db-field-control mt-1" />
                    </div>
                    <div>
                        <label class="db-field-title">Starting Date *</label>
                        <input v-model="createSubModal.form.start_date" required type="date" class="db-field-control" />
                    </div>

                    <div class="md:col-span-2">
                        <label class="db-field-title">Delivery Address (Erode) *</label>
                        <textarea v-model="createSubModal.form.delivery_address" required rows="2" class="db-field-control"></textarea>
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

        <!-- ADD / EDIT RECIPE MODAL (MACRO & MICRO NUTRIENTS) -->
        <div v-if="menuModal.open" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl my-6">
                <div class="flex items-start justify-between gap-2 mb-3">
                    <div>
                        <h3 class="text-lg font-bold text-heading">
                            {{ menuModal.isNew ? "Add New Recipe (Macros & Micros)" : "Edit Recipe & Nutrient Profile" }}
                        </h3>
                        <p class="text-xs text-paragraph">
                            Week {{ menuModal.form.week_number }} • Day {{ menuModal.form.day_of_week }} • {{ menuModal.form.meal_slot }} ({{ menuModal.form.meal_preference }})
                        </p>
                    </div>
                    <button type="button" @click="menuModal.open = false" class="px-2.5 py-1 rounded-lg bg-gray-100 font-bold">✕</button>
                </div>
                <form @submit.prevent="saveMenuItem" class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                    <div v-if="menuModal.isNew">
                        <label class="db-field-title">Week</label>
                        <select v-model.number="menuModal.form.week_number" class="db-field-control">
                            <option v-for="w in [1,2,3,4]" :key="w" :value="w">Week {{ w }}</option>
                        </select>
                    </div>
                    <div v-if="menuModal.isNew">
                        <label class="db-field-title">Day</label>
                        <select v-model.number="menuModal.form.day_of_week" class="db-field-control">
                            <option v-for="d in weekDays" :key="d.num" :value="d.num">{{ d.label }}</option>
                        </select>
                    </div>
                    <div v-if="menuModal.isNew">
                        <label class="db-field-title">Slot</label>
                        <select v-model="menuModal.form.meal_slot" class="db-field-control">
                            <option value="Lunch">Lunch</option>
                            <option value="Dinner">Dinner</option>
                        </select>
                    </div>
                    <div v-if="menuModal.isNew">
                        <label class="db-field-title">Preference</label>
                        <select v-model="menuModal.form.meal_preference" class="db-field-control">
                            <option value="Non-Veg">Non-Veg</option>
                            <option value="Veg">Veg</option>
                        </select>
                    </div>

                    <div class="col-span-2 md:col-span-4">
                        <label class="db-field-title">Recipe / Dish Contents *</label>
                        <textarea v-model="menuModal.form.meal_name" required rows="2" placeholder="e.g. Chettinad Grilled Chicken, Foxtail Millet Pulao, Boiled Veg" class="db-field-control"></textarea>
                    </div>

                    <!-- MACRONUTRIENTS -->
                    <div class="col-span-2 md:col-span-4 p-3 rounded-xl bg-purple-50/70 border border-purple-200 space-y-2">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-primary">Macronutrients</div>
                        <div class="grid grid-cols-2 md:grid-cols-5 gap-2">
                            <div>
                                <label class="db-field-title">Calories (kcal) *</label>
                                <input v-model.number="menuModal.form.calories_kcal" required type="number" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Protein (g) *</label>
                                <input v-model.number="menuModal.form.protein_g" required type="number" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Carbs (g) *</label>
                                <input v-model.number="menuModal.form.carbs_g" required type="number" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Fats (g) *</label>
                                <input v-model.number="menuModal.form.fat_g" required type="number" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Fiber (g)</label>
                                <input v-model.number="menuModal.form.fiber_g" type="number" class="db-field-control bg-white" />
                            </div>
                        </div>
                    </div>

                    <!-- MICRONUTRIENTS -->
                    <div class="col-span-2 md:col-span-4 p-3 rounded-xl bg-emerald-50/60 border border-emerald-200 space-y-2" v-if="menuModal.form.micronutrients">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Micronutrients (Vitamins &amp; Minerals)</div>
                        <div class="grid grid-cols-3 md:grid-cols-5 gap-2">
                            <div>
                                <label class="db-field-title">Iron (mg)</label>
                                <input v-model.number="menuModal.form.micronutrients.iron_mg" type="number" step="0.1" min="0" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Calcium (mg)</label>
                                <input v-model.number="menuModal.form.micronutrients.calcium_mg" type="number" step="1" min="0" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Potassium (mg)</label>
                                <input v-model.number="menuModal.form.micronutrients.potassium_mg" type="number" step="1" min="0" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Sodium (mg)</label>
                                <input v-model.number="menuModal.form.micronutrients.sodium_mg" type="number" step="1" min="0" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Magnesium (mg)</label>
                                <input v-model.number="menuModal.form.micronutrients.magnesium_mg" type="number" step="1" min="0" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Zinc (mg)</label>
                                <input v-model.number="menuModal.form.micronutrients.zinc_mg" type="number" step="0.1" min="0" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Vitamin C (mg)</label>
                                <input v-model.number="menuModal.form.micronutrients.vitamin_c_mg" type="number" step="1" min="0" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Vitamin D (IU)</label>
                                <input v-model.number="menuModal.form.micronutrients.vitamin_d_iu" type="number" step="1" min="0" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Vit B12 (mcg)</label>
                                <input v-model.number="menuModal.form.micronutrients.vitamin_b12_mcg" type="number" step="0.1" min="0" class="db-field-control bg-white" />
                            </div>
                        </div>
                    </div>

                    <div class="col-span-2">
                        <label class="db-field-title">Ingredients List</label>
                        <input v-model="menuModal.form.ingredients_list" type="text" placeholder="Chicken breast, foxtail millet, cold-pressed oil..." class="db-field-control" />
                    </div>
                    <div class="col-span-2">
                        <label class="db-field-title">Dietary Tags</label>
                        <input v-model="menuModal.form.dietary_tags" type="text" placeholder="High Protein • Gut Friendly • Low GI" class="db-field-control" />
                    </div>
                    <div class="col-span-2">
                        <label class="db-field-title">Prep Notes</label>
                        <input v-model="menuModal.form.prep_notes" type="text" placeholder="Zero refined sugar, fresh spices" class="db-field-control" />
                    </div>
                    <div class="col-span-2">
                        <label class="db-field-title">Allergens &amp; Diet Info</label>
                        <input v-model="menuModal.form.allergen_info" type="text" placeholder="Contains dairy / nut-free..." class="db-field-control" />
                    </div>
                    <div class="col-span-2 md:col-span-4 flex justify-end gap-2 mt-3">
                        <button type="button" @click="menuModal.open = false" class="px-4 py-2 rounded-lg bg-gray-100 text-heading">Cancel</button>
                        <button type="submit" :disabled="busy" class="px-5 py-2 rounded-lg bg-primary text-white font-semibold">
                            {{ menuModal.isNew ? "Save New Recipe" : "Update Recipe" }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ADMIN SUBSCRIBER WEEKLY DRAG & DROP MEAL PLANNER MODAL (MATCHING MAIN PLANNER STUDIO) -->
        <div v-if="plannerModal.open" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-3 sm:p-4">
            <div class="bg-white rounded-2xl max-w-[1400px] w-full p-4 sm:p-5 shadow-2xl max-h-[94vh] flex flex-col gap-3.5">
                <!-- Header Banner -->
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-purple-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#5B21B6] to-[#7C3AED] text-white flex items-center justify-center shadow-sm shrink-0">
                            <i class="fa-solid fa-sliders text-sm"></i>
                        </div>
                        <div>
                            <h3 class="text-base sm:text-lg font-extrabold text-heading">
                                Customer Meal Override Studio — {{ plannerModal.sub?.user?.name }}
                            </h3>
                            <p class="text-xs text-paragraph">
                                {{ plannerModal.sub?.plan_code }} • {{ plannerModal.sub?.meal_preference }} • {{ plannerModal.sub?.meal_slot }} • Status: <b class="uppercase text-primary">{{ plannerModal.sub?.status }}</b> — Drag recipes from right library or edit g/pcs portions per day.
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="plannerModal.open = false" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold text-sm">✕</button>
                </div>

                <!-- Auto-Plan & Action Toolbar -->
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap gap-1.5 text-xs">
                        <button v-for="st in adminPlannerStrategies" :key="st.key"
                            @click="adminAutoPlan(st.key)" :disabled="busy"
                            class="px-3 py-1.5 rounded-full bg-purple-50 text-primary border border-purple-200 font-bold hover:bg-primary hover:text-white transition">
                            {{ st.label }}
                        </button>
                    </div>
                    <button type="button" data-drawer="#sidebar" @click.stop="openCreateRecipeModal" class="px-3.5 py-1.5 rounded-full bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-xs">
                        + Add Item / Recipe
                    </button>
                </div>

                <div class="flex-1 overflow-hidden flex flex-col xl:flex-row gap-3.5 items-stretch">
                    <!-- LEFT: CUSTOMER GROUPED-BY-DATE SINGLE BOX BOARD (SAME AS MAIN PLANNER) -->
                    <div class="flex-1 min-w-0 overflow-y-auto space-y-2.5 pr-1">
                        <div v-if="!plannerGroupedDays.length" class="p-8 rounded-2xl border border-dashed border-purple-200 text-center text-xs text-paragraph">
                            No scheduled meal boxes found for this subscriber yet.
                        </div>
                        <div v-for="dayGrp in plannerGroupedDays" :key="dayGrp.date"
                            class="rounded-2xl border border-purple-200 bg-slate-50/70 overflow-hidden">
                            <!-- Collapsible Subscriber Day Header -->
                            <div @click="toggleSubDayExpanded(dayGrp.date)"
                                class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 cursor-pointer hover:bg-purple-50/60 transition select-none">
                                <div class="flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-lg bg-white border border-purple-200 text-primary text-xs font-extrabold flex items-center justify-center">
                                        {{ isSubDayExpanded(dayGrp.date) ? "▾" : "▸" }}
                                    </span>
                                    <span class="text-sm font-extrabold text-heading">
                                        {{ dayGrp.label }}
                                    </span>
                                    <span v-if="dayGrp.isCustomized" class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 font-bold text-[10px]">
                                        OVERRIDDEN
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                                    <span class="px-2.5 py-0.5 rounded-full bg-white border border-purple-200 text-primary">
                                        {{ dayGrp.calories }} kcal • {{ dayGrp.protein }}P / {{ dayGrp.carbs }}C / {{ dayGrp.fat }}F
                                    </span>
                                    <span v-if="dayGrp.cost > 0"
                                        class="px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700"
                                        title="Estimated ingredient cost">
                                        Approx Cost: ₹{{ dayGrp.cost }}
                                    </span>
                                </div>
                            </div>

                            <!-- COLLAPSED TEXT SUMMARY -->
                            <div v-if="!isSubDayExpanded(dayGrp.date)" class="px-3.5 pb-2.5 pt-1 border-t border-purple-100/80 divide-y divide-purple-100/70 bg-white/80">
                                <div v-for="d in dayGrp.slots" :key="d.id"
                                    @dragenter.prevent="(d.status === 'scheduled' || d.status === 'paused') && (dragOverSubscriberDeliveryId = d.id)"
                                    @dragover.prevent
                                    @dragleave="onSubDragLeave($event, d.id)"
                                    @drop.prevent="dropOnSubscriberDelivery(d)"
                                    :class="dragOverSubscriberDeliveryId === d.id ? 'bg-purple-100/80' : ''"
                                    class="py-1.5 flex flex-wrap items-center justify-between gap-2 text-xs transition-colors">
                                    <div class="flex items-center gap-2 min-w-0 flex-1">
                                        <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-extrabold text-[10px] uppercase shrink-0">
                                            {{ d.meal_slot }}
                                        </span>
                                        <span class="font-semibold text-heading truncate">
                                            {{ collapsedSlotSummary({ meal_name: d.planned_meal_name, recipe_items: d.recipe_items }) }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0 text-[11px] font-bold">
                                        <span class="text-primary">{{ d.calories_kcal || 0 }} kcal • {{ d.protein_g || 0 }}P/{{ d.carbs_g || 0 }}C/{{ d.fat_g || 0 }}F</span>
                                        <span class="uppercase text-[10px]" :class="d.status === 'skipped' ? 'text-red-600' : 'text-emerald-700'">{{ d.status }}</span>
                                        <button type="button" @click.stop="toggleSubDayExpanded(dayGrp.date)"
                                            class="px-2 py-0.5 rounded bg-purple-50 text-primary border border-purple-200 text-[10px] font-bold hover:bg-purple-100">
                                            Override
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- EXPANDED SINGLE WHITE BOX WITH SEPARATOR LINE -->
                            <div v-else class="mx-3 mb-3 rounded-2xl border border-purple-200 bg-white divide-y divide-purple-200 overflow-hidden shadow-2xs">
                                <div v-for="d in dayGrp.slots" :key="d.id"
                                    @dragenter.prevent="(d.status === 'scheduled' || d.status === 'paused') && (dragOverSubscriberDeliveryId = d.id)"
                                    @dragover.prevent
                                    @dragleave="onSubDragLeave($event, d.id)"
                                    @drop.prevent="dropOnSubscriberDelivery(d)"
                                    :class="dragOverSubscriberDeliveryId === d.id
                                        ? 'bg-purple-50/90 ring-2 ring-inset ring-primary'
                                        : 'bg-white'"
                                    class="relative p-3.5 flex flex-col gap-2.5 transition-colors duration-150">
                                    <div v-if="dragOverSubscriberDeliveryId === d.id"
                                        class="pointer-events-none absolute top-2 right-3 z-10 px-3 py-1 rounded-full bg-primary text-white font-bold text-xs shadow">
                                        + Drop “{{ adminDraggedDish?.name || adminDraggedDish?.meal_name }}” into {{ d.meal_slot }}
                                    </div>

                                    <!-- Compact Slot Header -->
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm">{{ d.meal_slot === 'Lunch' ? '☀️' : '🌙' }}</span>
                                            <span class="text-xs sm:text-sm font-extrabold text-heading">{{ d.meal_slot }} • {{ d.delivery_date }}</span>
                                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 font-bold text-[10px]">
                                                {{ (d.recipe_items || []).length }} items
                                            </span>
                                            <span v-if="mealCostTotal(d.recipe_items) > 0"
                                                class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                                                Approx Cost: ₹{{ mealCostTotal(d.recipe_items) }}
                                            </span>
                                            <span class="uppercase text-[10px] font-bold px-2 py-0.5 rounded-full"
                                                :class="d.status === 'skipped' ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700'">
                                                {{ d.status }}
                                            </span>
                                            <span v-if="d.is_customized" class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 font-bold text-[9.5px]">
                                                SWAPPED
                                            </span>
                                        </div>
                                        <button v-if="d.status === 'scheduled' || d.status === 'paused'" type="button"
                                            @click="openTargetModalForDelivery(d)"
                                            class="px-2.5 py-1 rounded-lg bg-purple-50 border border-purple-200 text-primary text-[11px] font-bold hover:bg-purple-100">
                                            🎯 Targets
                                        </button>
                                    </div>

                                    <!-- Main Body: Full Pie Chart + Macro Bars + Expandable Micros Column Left + 6-Col Squared Recipe Cards Right -->
                                    <div class="flex flex-col lg:flex-row gap-3.5 items-stretch">
                                        <div :class="shouldShowMicros(`sub-${d.id}`, (d.recipe_items || []).length) ? 'w-full lg:w-[390px]' : 'w-full lg:w-[285px]'"
                                            class="shrink-0 rounded-2xl bg-slate-50/90 border border-slate-200/80 p-3 flex items-center gap-3 transition-all duration-200">
                                            <div class="flex flex-col items-center shrink-0 w-[114px]">
                                                <svg viewBox="0 0 120 120" class="w-[108px] h-[108px]" @mouseleave="hoveredDonut = null">
                                                    <g v-for="seg in svgPieWedges(d, d.meal_slot, d.meal_preference || plannerModal.sub?.meal_preference || 'Non-Veg', subscriberGoalType(plannerModal.sub))"
                                                        :key="seg.key"
                                                        class="cursor-pointer transition-opacity duration-150"
                                                        :style="{ opacity: hoveredDonut && hoveredDonut.boxKey === `sub-${d.id}` && hoveredDonut.key !== seg.key ? 0.42 : 1 }"
                                                        @mouseenter="hoveredDonut = { boxKey: `sub-${d.id}`, key: seg.key, label: seg.label, actual: seg.actual, target: seg.target, unit: seg.unit, color: seg.color }">
                                                        <path :d="seg.bgPath" :fill="seg.trackColor" stroke="#ffffff"
                                                            :stroke-width="hoveredDonut && hoveredDonut.boxKey === `sub-${d.id}` && hoveredDonut.key === seg.key ? 2 : 1.5" />
                                                        <path :d="seg.fgPath" :fill="seg.color" />
                                                    </g>
                                                </svg>
                                                <div class="mt-1 h-[34px] w-full flex flex-col items-center justify-center overflow-hidden rounded-xl bg-white border border-purple-100 px-1.5 text-center leading-tight shadow-2xs">
                                                    <template v-if="hoveredDonut && hoveredDonut.boxKey === `sub-${d.id}`">
                                                        <span class="text-[10px] font-extrabold truncate max-w-full" :style="{ color: hoveredDonut.color }">
                                                            {{ hoveredDonut.label }} • {{ hoveredDonut.actual }}/{{ hoveredDonut.target }}{{ hoveredDonut.unit }}
                                                        </span>
                                                        <span class="text-[9px] font-bold text-paragraph">
                                                            {{ targetPct(hoveredDonut.actual, hoveredDonut.target) }}% of target
                                                        </span>
                                                    </template>
                                                    <template v-else>
                                                        <span class="text-[11px] font-extrabold text-heading">{{ d.calories_kcal || 0 }} kcal</span>
                                                        <span class="text-[9px] font-semibold text-paragraph">Total Meal</span>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="flex-1 min-w-0 flex gap-2 items-start">
                                                <div class="flex-1 min-w-0 space-y-1 text-[10.5px]">
                                                    <div class="flex items-center justify-between gap-1 mb-0.5">
                                                        <span class="font-extrabold text-heading text-[11px]">Nutrition Target</span>
                                                        <button type="button"
                                                            @click.stop="toggleMicrosExpanded(`sub-${d.id}`, (d.recipe_items || []).length)"
                                                            class="px-1.5 py-0.5 rounded bg-white border border-purple-200 text-[9.5px] font-bold text-primary hover:bg-purple-50 shrink-0"
                                                            title="Show or hide Vitamins & Minerals">
                                                            Micros {{ shouldShowMicros(`sub-${d.id}`, (d.recipe_items || []).length) ? "▴" : "▾" }}
                                                        </button>
                                                    </div>
                                                    <div v-for="bar in slotMacroRows(d, d.meal_slot, d.meal_preference || plannerModal.sub?.meal_preference || 'Non-Veg', subscriberGoalType(plannerModal.sub))" :key="bar.key"
                                                        @mouseenter="hoveredDonut = { boxKey: `sub-${d.id}`, key: bar.donutKey, label: bar.label, actual: bar.actual, target: bar.target, unit: bar.unit, color: macroDotColor(bar.key) }"
                                                        @mouseleave="hoveredDonut = null"
                                                        :class="hoveredDonut && hoveredDonut.boxKey === `sub-${d.id}` && hoveredDonut.key === bar.donutKey ? 'bg-white ring-1 ring-purple-200 px-1 -mx-1 rounded' : ''"
                                                        class="space-y-0.5 cursor-default transition-all">
                                                        <div class="flex items-center justify-between gap-1 leading-tight">
                                                            <span class="flex items-center gap-1 font-semibold text-heading">
                                                                <span class="w-1.5 h-1.5 rounded-full shrink-0" :style="{ backgroundColor: macroDotColor(bar.key) }"></span>
                                                                <span>{{ bar.label }}</span>
                                                            </span>
                                                            <span class="font-bold whitespace-nowrap"
                                                                :class="targetPct(bar.actual, bar.target) > 110 ? 'text-rose-600' : (targetPct(bar.actual, bar.target) >= 85 ? 'text-emerald-700' : 'text-primary')">
                                                                {{ bar.actual }}/{{ bar.target }}{{ bar.unit }}
                                                            </span>
                                                        </div>
                                                        <div class="h-1.5 w-full rounded-full bg-slate-200 overflow-hidden">
                                                            <div class="h-full rounded-full transition-all duration-300"
                                                                :style="{ width: Math.min(100, targetPct(bar.actual, bar.target)) + '%', backgroundColor: macroDotColor(bar.key) }"></div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div v-if="shouldShowMicros(`sub-${d.id}`, (d.recipe_items || []).length)"
                                                    class="w-[100px] shrink-0 border-l border-slate-200 pl-2 space-y-1 text-[10px]">
                                                    <div class="font-extrabold text-emerald-800 text-[10.5px] mb-0.5">Vit &amp; Min</div>
                                                    <div v-for="mbar in slotMicroRows(d, d.meal_slot, d.meal_preference || plannerModal.sub?.meal_preference || 'Non-Veg', subscriberGoalType(plannerModal.sub))" :key="mbar.key"
                                                        class="space-y-0.5">
                                                        <div class="flex items-center justify-between gap-1 leading-tight">
                                                            <span class="font-semibold text-emerald-900">{{ mbar.label }}</span>
                                                            <span class="font-bold text-emerald-700 whitespace-nowrap">{{ mbar.actual }}/{{ mbar.target }}</span>
                                                        </div>
                                                        <div class="h-1 w-full rounded-full bg-emerald-100 overflow-hidden">
                                                            <div class="h-full rounded-full bg-emerald-500 transition-all duration-300"
                                                                :style="{ width: Math.min(100, targetPct(mbar.actual, mbar.target)) + '%' }"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="flex-1 min-w-0 grid grid-cols-2 sm:grid-cols-4 md:grid-cols-5 xl:grid-cols-6 gap-2 items-stretch">
                                            <div v-for="ri in (d.recipe_items || [])" :key="ri.item_id"
                                                class="p-2 rounded-2xl bg-white border border-purple-200 hover:border-primary flex flex-col justify-between gap-1 text-center shadow-2xs transition">
                                                <div class="flex items-center justify-between gap-1">
                                                    <span class="px-1.5 py-0.5 rounded-md bg-purple-50 text-[8.5px] font-extrabold uppercase text-primary truncate">
                                                        {{ ri.recipe_role || 'item' }}
                                                    </span>
                                                    <button v-if="d.status === 'scheduled' || d.status === 'paused'" type="button" @click="removeSubscriberRecipe(d, ri)"
                                                        class="w-4 h-4 rounded-full bg-red-50 border border-red-200 text-[10px] font-bold text-red-700 hover:bg-red-100 flex items-center justify-center shrink-0"
                                                        title="Remove recipe">×</button>
                                                </div>
                                                <div class="w-11 h-11 rounded-full mx-auto overflow-hidden border border-purple-100 bg-purple-50/70 flex items-center justify-center shrink-0 shadow-2xs">
                                                    <img :src="riThumb(ri)" @error="onThumbError" :alt="ri.name" class="w-full h-full object-cover" />
                                                </div>
                                                <div class="text-[11px] font-extrabold text-heading leading-tight line-clamp-2" :title="ri.name">
                                                    {{ ri.name }}
                                                </div>
                                                <div class="space-y-0.5">
                                                    <div v-if="d.status === 'scheduled' || d.status === 'paused'" class="flex items-center justify-center gap-0.5">
                                                        <button type="button" @click="adjustSubscriberRecipeQty(d, ri, -0.25)"
                                                            class="w-4 h-5 rounded bg-slate-100 border border-purple-200 text-[11px] font-extrabold text-heading hover:bg-purple-100">−</button>
                                                        <input type="number" step="any" min="1"
                                                            :value="effectivePortionInputValue(ri)"
                                                            @change="setSubPortionExact(d, ri, $event.target.value)"
                                                            class="w-10 h-5 text-center text-[10.5px] font-extrabold text-primary bg-white border border-purple-300 rounded px-0.5" />
                                                        <span class="text-[9px] font-bold text-paragraph">{{ portionUnitSuffix(ri) }}</span>
                                                        <button type="button" @click="adjustSubscriberRecipeQty(d, ri, 0.25)"
                                                            class="w-4 h-5 rounded bg-slate-100 border border-purple-200 text-[11px] font-extrabold text-heading hover:bg-purple-100">+</button>
                                                    </div>
                                                    <div v-else class="text-[10px] font-bold text-primary">
                                                        {{ ri.portion_label || ri.serving_size || '1 serving' }}
                                                    </div>
                                                    <div class="text-[9.5px] font-bold text-primary leading-tight">
                                                        {{ Math.round((ri.calories_kcal || 0) * (ri.qty || 1)) }} cal • {{ Math.round((ri.protein_g || 0) * (ri.qty || 1)) }}P
                                                    </div>
                                                    <div class="text-[8.5px] text-paragraph leading-tight">
                                                        {{ Math.round((ri.carbs_g || 0) * (ri.qty || 1)) }}C • {{ Math.round((ri.fat_g || 0) * (ri.qty || 1)) }}F
                                                    </div>
                                                </div>
                                            </div>

                                            <button v-if="d.status === 'scheduled' || d.status === 'paused'" type="button"
                                                @click="openQuickPickForDelivery(d)"
                                                class="min-h-[140px] p-2 rounded-xl border-2 border-dashed border-purple-300 bg-purple-50/30 hover:bg-purple-50 flex flex-col items-center justify-center gap-1 text-primary font-bold text-[11px] transition">
                                                <span class="w-6 h-6 rounded-full border-2 border-primary flex items-center justify-center text-sm leading-none">+</span>
                                                <span>Add Recipe</span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Compact Kitchen Prep Note -->
                                    <div v-if="d.status === 'scheduled' || d.status === 'paused'" class="flex flex-wrap gap-2 items-center pt-1 border-t border-purple-100/70">
                                        <input v-model="d._editNotes" type="text" placeholder="Customer override / allergy prep note..."
                                            class="flex-1 min-w-[180px] db-field-control bg-slate-50/70 text-xs h-8" />
                                        <button type="button" @click="saveAdminPlannerRow(d)" :disabled="busy"
                                            class="px-3 py-1.5 rounded-lg bg-primary text-white font-semibold text-xs">
                                            Save Note
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT: SLIM DRAGGABLE INDIVIDUAL RECIPES LIBRARY (MATCHING MAIN PLANNER) -->
                    <aside class="w-full xl:w-[270px] shrink-0 rounded-2xl border border-purple-200 bg-purple-50/40 p-3 flex flex-col gap-2 overflow-hidden">
                        <div class="flex items-center justify-between gap-1.5">
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-primary">Drag &amp; Mix</div>
                                <h4 class="text-sm font-extrabold text-heading truncate">Recipes ({{ filteredAdminRecipes.length }})</h4>
                            </div>
                            <button type="button" data-drawer="#sidebar" @click.stop="openCreateRecipeModal" class="shrink-0 px-2.5 py-1 rounded-lg bg-primary text-white text-[11px] font-bold">
                                + Add
                            </button>
                        </div>
                        <input v-model="adminPaletteSearch" type="text" placeholder="Search recipes..."
                            class="db-field-control bg-white text-xs h-8" />
                        <div class="flex flex-wrap gap-1 text-[10px] font-bold">
                            <button v-for="rf in availableAdminRoles" :key="rf" @click="adminRecipeRole = rf"
                                :class="adminRecipeRole === rf ? 'bg-primary text-white' : 'bg-white text-heading border'"
                                class="px-2 py-0.5 rounded uppercase">
                                {{ rf }}
                            </button>
                        </div>
                        <div class="flex flex-wrap gap-1 text-[11px] font-bold">
                            <button v-for="pf in ['All', 'Non-Veg', 'Veg']" :key="pf" @click="adminPalettePref = pf"
                                :class="adminPalettePref === pf ? 'bg-primary text-white' : 'bg-white text-heading border'"
                                class="px-2 py-0.5 rounded-lg">
                                {{ pf }}
                            </button>
                        </div>
                        <div class="flex-1 overflow-y-auto space-y-1.5 pr-1">
                            <div v-for="r in filteredAdminRecipes" :key="r.id"
                                draggable="true"
                                @dragstart="startAdminDrag(r, $event)"
                                @dragend="endAdminDrag"
                                class="p-2 rounded-xl border border-purple-200 bg-white hover:border-primary cursor-grab active:cursor-grabbing shadow-2xs select-none">
                                <div class="flex items-start justify-between gap-1.5">
                                    <div class="flex items-start gap-1.5 min-w-0">
                                        <div class="w-8 h-8 rounded-full overflow-hidden border border-purple-100 bg-purple-50/70 flex items-center justify-center shrink-0 mt-0.5">
                                            <img :src="riThumb({ item_id: r.id, thumb: r.thumb, recipe_role: r.recipe_role, meal_preference: Number(r.item_type) === 5 ? 'Veg' : 'Non-Veg', name: r.name })" @error="onThumbError" :alt="r.name" class="w-full h-full object-cover" />
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-heading leading-snug break-words">{{ r.name }}</div>
                                            <div class="text-[10px] text-paragraph flex flex-wrap gap-1 mt-0.5">
                                                <span :class="Number(r.item_type) === 5 ? 'text-emerald-700 font-bold' : 'text-rose-700 font-bold'">
                                                    {{ Number(r.item_type) === 5 ? 'Veg' : 'Non-Veg' }}
                                                </span>
                                                <span v-if="Number(r.cost_price || 0) > 0">• Cost ₹{{ Number(r.cost_price).toFixed(0) }}</span>
                                                <span v-else>• ₹{{ Number(r.price || 0).toFixed(0) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" data-drawer="#sidebar" @mousedown.stop @click.stop="openEditRecipeModal(r)"
                                        class="shrink-0 px-2 py-0.5 rounded bg-purple-50 text-primary border border-purple-200 font-bold text-[10px] hover:bg-purple-100">
                                        Edit
                                    </button>
                                </div>
                                <div class="mt-1 text-[10px] font-semibold text-primary">
                                    {{ r.calories_kcal || 0 }} cal • {{ r.protein_g || 0 }}P/{{ r.carbs_g || 0 }}C/{{ r.fat_g || 0 }}F
                                </div>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </div>

        <!-- QUICK ADD RECIPE TO SLOT MODAL (SUPPORTS WEEKLY BOARD & INDIVIDUAL CUSTOMER OVERRIDE) -->
        <div v-if="quickPickModal.open" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-xl w-full p-5 shadow-xl space-y-3 my-6">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-extrabold text-heading">
                            {{ quickPickModal.mode === 'subscriber'
                                ? `Add Recipe to ${quickPickModal.deliveryDate} • ${quickPickModal.slot}`
                                : `Add Recipe to Week ${quickPickModal.week} Day ${quickPickModal.day} • ${quickPickModal.slot}` }}
                        </h3>
                        <p class="text-xs text-paragraph">Click any recipe to add immediately and update target chart.</p>
                    </div>
                    <button type="button" @click="quickPickModal.open = false" class="px-2.5 py-1 rounded-lg bg-gray-100 font-bold">✕</button>
                </div>
                <input v-model="quickPickModal.search" type="text" placeholder="Search chicken, paneer, millet, egg..."
                    class="db-field-control text-xs h-9" />
                <div class="max-h-80 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-2 pr-1">
                    <button v-for="r in quickPickFilteredRecipes" :key="r.id" type="button"
                        @click="addRecipeFromQuickPick(r)" :disabled="busy"
                        class="p-2.5 rounded-xl border border-purple-200 bg-white hover:border-primary hover:bg-purple-50/40 text-left flex items-center gap-2 transition">
                        <div class="w-9 h-9 rounded-full overflow-hidden border border-purple-100 bg-purple-50 flex items-center justify-center shrink-0">
                            <img :src="riThumb({ item_id: r.id, thumb: r.thumb, name: r.name })" @error="onThumbError" class="w-full h-full object-cover" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold text-heading truncate">{{ r.name }}</div>
                            <div class="text-[10.5px] text-primary font-semibold">
                                {{ r.serving_size || '1 portion' }} • {{ r.calories_kcal || 0 }} cal • {{ r.protein_g || 0 }}g P
                            </div>
                        </div>
                    </button>
                </div>
            </div>
        </div>

        <!-- SET MEAL NUTRITIONAL TARGETS MODAL (SUPPORTS WEEKLY BOARD & CUSTOMER OVERRIDE) -->
        <div v-if="targetModal.open" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl my-6">
                <div class="flex items-start justify-between gap-2 mb-3">
                    <div>
                        <h3 class="text-lg font-bold text-heading">
                            {{ targetModal.mode === 'subscriber'
                                ? `Set Customer Target — ${targetModal.deliveryDate} • ${targetModal.slot} (${targetModal.pref})`
                                : `Set Target Nutrition — Week ${targetModal.week} Day ${targetModal.day} • ${targetModal.slot} (${targetModal.pref})` }}
                        </h3>
                        <p class="text-xs text-paragraph">
                            Dynamic progress bars inside the meal planner compare summed recipe nutrients against these targets.
                        </p>
                    </div>
                    <button type="button" @click="targetModal.open = false" class="px-2.5 py-1 rounded-lg bg-gray-100 font-bold">✕</button>
                </div>
                <form @submit.prevent="saveSlotTargets" class="space-y-4 text-xs">
                    <div class="p-3.5 rounded-xl bg-purple-50/70 border border-purple-200 space-y-2">
                        <div class="text-xs font-bold uppercase tracking-wider text-primary">Macronutrient Targets</div>
                        <div class="grid grid-cols-2 md:grid-cols-5 gap-2.5">
                            <div>
                                <label class="db-field-title">Calories (kcal)</label>
                                <input v-model.number="targetModal.form.calories_kcal" required type="number" min="0" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Protein (g)</label>
                                <input v-model.number="targetModal.form.protein_g" required type="number" min="0" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Carbs (g)</label>
                                <input v-model.number="targetModal.form.carbs_g" required type="number" min="0" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Fats (g)</label>
                                <input v-model.number="targetModal.form.fat_g" required type="number" min="0" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Fiber (g)</label>
                                <input v-model.number="targetModal.form.fiber_g" type="number" min="0" class="db-field-control bg-white" />
                            </div>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-emerald-50/60 border border-emerald-200 space-y-2">
                        <div class="text-xs font-bold uppercase tracking-wider text-emerald-800">Micronutrient Targets</div>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5">
                            <div>
                                <label class="db-field-title">Iron (mg)</label>
                                <input v-model.number="targetModal.form.iron_mg" type="number" step="0.1" min="0" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Calcium (mg)</label>
                                <input v-model.number="targetModal.form.calcium_mg" type="number" step="1" min="0" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Vitamin C (mg)</label>
                                <input v-model.number="targetModal.form.vitamin_c_mg" type="number" step="1" min="0" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title">Magnesium (mg)</label>
                                <input v-model.number="targetModal.form.magnesium_mg" type="number" step="1" min="0" class="db-field-control bg-white" />
                            </div>
                        </div>
                    </div>

                    <label v-if="targetModal.mode !== 'subscriber'" class="flex items-center gap-2 font-semibold text-sm text-heading cursor-pointer">
                        <input type="checkbox" v-model="targetModal.applyToWeek" />
                        <span>Apply these targets to all {{ targetModal.slot }} ({{ targetModal.pref }}) slots in Week {{ targetModal.week }}</span>
                    </label>

                    <div class="flex justify-end gap-2">
                        <button type="button" @click="targetModal.open = false" class="px-4 py-2 rounded-lg bg-gray-100 text-heading">Cancel</button>
                        <button type="submit" :disabled="busy" class="px-5 py-2 rounded-lg bg-primary text-white font-bold">
                            Save Nutritional Targets
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- FULL CUSTOMER DETAIL POPUP MODAL -->
        <div v-if="customerDetailModal.open && customerDetailModal.sub"
            @click.self="customerDetailModal.open = false"
            class="fixed inset-0 z-[70] bg-black/60 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto p-6 space-y-5 shadow-2xl">
                <!-- Header -->
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h3 class="text-2xl font-extrabold text-[#1A0B2E]">
                                {{ customerDetailModal.sub.user?.name || 'Customer Profile' }}
                            </h3>
                            <span class="px-3 py-1 rounded-full text-sm font-extrabold uppercase"
                                :class="customerDetailModal.sub.status === 'active' ? 'bg-emerald-100 text-emerald-800' : (customerDetailModal.sub.status === 'paused' ? 'bg-amber-100 text-amber-800' : 'bg-purple-100 text-purple-800')">
                                {{ customerDetailModal.sub.status }}
                            </span>
                            <span v-if="customerDetailModal.sub.is_trial"
                                class="px-3 py-1 rounded-full text-sm font-extrabold bg-purple-100 text-purple-800">
                                Trial Plan
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5 mt-2 text-sm">
                            <a v-if="customerDetailModal.sub.user?.phone" :href="`tel:+91${customerDetailModal.sub.user.phone}`"
                                class="px-3 py-1.5 rounded-xl bg-purple-50 text-[#5B21B6] font-bold hover:bg-purple-100">
                                Call +91 {{ customerDetailModal.sub.user.phone }}
                            </a>
                            <a v-if="customerDetailModal.sub.user?.phone" :href="`https://wa.me/91${customerDetailModal.sub.user.phone}`" target="_blank"
                                class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 font-bold hover:bg-emerald-100">
                                WhatsApp Chat
                            </a>
                            <span class="text-sm font-semibold text-slate-600">
                                {{ formatPlanLabel(customerDetailModal.sub.plan_code, customerDetailModal.sub.duration_days) }}
                            </span>
                        </div>
                    </div>
                    <button type="button" @click="customerDetailModal.open = false"
                        class="w-10 h-10 rounded-full bg-slate-100 hover:bg-slate-200 text-lg font-bold text-heading flex items-center justify-center">
                        ✕
                    </button>
                </div>

                <!-- 4 Big Summary Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                    <div class="p-4 rounded-2xl bg-purple-50 border border-purple-200">
                        <div class="text-sm font-bold text-purple-800 uppercase">Meals Pending / Left</div>
                        <div class="text-3xl font-extrabold text-[#5B21B6] mt-1">
                            {{ customerDetailModal.sub.meals_remaining }} Left
                        </div>
                        <div class="text-sm text-slate-700 font-medium mt-0.5">
                            Out of {{ customerDetailModal.sub.total_meals }} total meals
                        </div>
                        <div class="w-full h-2.5 rounded-full bg-white border border-purple-200 overflow-hidden mt-2">
                            <div class="h-full bg-[#5B21B6] rounded-full"
                                :style="{ width: `${mealsRemainingPercent(customerDetailModal.sub)}%` }"></div>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200">
                        <div class="text-sm font-bold text-emerald-800 uppercase">Meals Taken</div>
                        <div class="text-3xl font-extrabold text-emerald-700 mt-1">
                            {{ mealsTaken(customerDetailModal.sub) }} Taken
                        </div>
                        <div class="text-sm text-emerald-900 font-medium mt-0.5">
                            Completed deliveries
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-sky-50 border border-sky-200">
                        <div class="text-sm font-bold text-sky-800 uppercase">Amount Paid</div>
                        <div class="text-3xl font-extrabold text-sky-900 mt-1">
                            ₹{{ Number(customerDetailModal.sub.amount_paid || 0).toLocaleString('en-IN') }}
                        </div>
                        <div class="text-sm text-slate-700 font-medium mt-0.5">
                            Total: ₹{{ Number(customerDetailModal.sub.total_amount || 0).toLocaleString('en-IN') }} • {{ formatPaymentStatus(customerDetailModal.sub.payment_status) }}
                        </div>
                        <a v-if="customerDetailModal.sub.payment_proof_url" :href="customerDetailModal.sub.payment_proof_url" target="_blank"
                            class="inline-block mt-1 text-sm font-bold text-[#5B21B6] underline">View Payment Proof</a>
                    </div>

                    <div class="p-4 rounded-2xl border bg-white border-slate-200">
                        <div class="text-sm font-bold text-slate-600 uppercase">Food Type &amp; Slot</div>
                        <div class="mt-2">
                            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-base font-extrabold"
                                :class="prefBadgeMeta(customerDetailModal.sub.meal_preference).boxClass">
                                <span class="w-3 h-3 rounded-full shrink-0" :class="prefBadgeMeta(customerDetailModal.sub.meal_preference).dotClass"></span>
                                <span>{{ prefBadgeMeta(customerDetailModal.sub.meal_preference).label }}</span>
                            </span>
                        </div>
                        <div class="text-sm text-heading font-bold mt-2">
                            {{ customerDetailModal.sub.meal_slot }} • {{ customerDetailModal.sub.duration_days }} Days
                        </div>
                    </div>
                </div>

                <!-- Full Profile & Delivery Details -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                        <div class="text-base font-extrabold text-heading">Plan &amp; Delivery Info</div>
                        <div><b>Delivery Address:</b> {{ customerDetailModal.sub.delivery_address || '-' }}</div>
                        <div><b>Start &rarr; End Dates:</b> {{ customerDetailModal.sub.start_date }} to {{ customerDetailModal.sub.end_date }}</div>
                        <div><b>Lunch Cutoff:</b> {{ customerDetailModal.sub.custom_lunch_cutoff || settings.lunch_cutoff_time }}</div>
                        <div><b>Dinner Cutoff:</b> {{ customerDetailModal.sub.custom_dinner_cutoff || settings.dinner_cutoff_time }}</div>
                        <div><b>Source:</b> {{ formatSourceLabel(customerDetailModal.sub.source) }}</div>
                        <div>
                            <b>Payment Method:</b> <span class="uppercase">{{ customerDetailModal.sub.payment_method || '-' }}</span>
                            <span v-if="customerDetailModal.sub.utr_reference" class="ml-2 font-mono">({{ customerDetailModal.sub.utr_reference }})</span>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                        <div class="text-base font-extrabold text-heading">Health, Fitness Goal &amp; Safety</div>
                        <div><b>Fitness Goal:</b> {{ customerDetailModal.sub.health_profile?.fitness_goal || '-' }}</div>
                        <div>
                            <b>Age / Gender / Body:</b>
                            {{ customerDetailModal.sub.health_profile?.age ? customerDetailModal.sub.health_profile.age + ' yrs • ' : '' }}
                            {{ customerDetailModal.sub.health_profile?.gender || '-' }} •
                            {{ customerDetailModal.sub.health_profile?.height_weight_raw || '-' }}
                        </div>
                        <div v-if="hasAlert(customerDetailModal.sub)"
                            class="p-3 rounded-xl bg-red-50 border border-red-300 text-red-800 text-sm font-bold">
                            ⚠ Allergies / Conditions: {{ customerDetailModal.sub.health_profile?.allergies_avoid || 'None' }} | {{ customerDetailModal.sub.health_profile?.medical_conditions || 'Nothing' }}
                        </div>
                        <div v-else class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-bold">
                            No allergies or medical conditions reported.
                        </div>
                        <div v-if="customerDetailModal.sub.health_profile?.dietitian_notes">
                            <b>Dietitian Notes:</b> {{ customerDetailModal.sub.health_profile.dietitian_notes }}
                        </div>
                    </div>
                </div>

                <!-- Scheduled & Past Meal Deliveries -->
                <div class="p-4 rounded-2xl bg-white border border-slate-200 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h4 class="text-base font-extrabold text-heading">Meal Delivery Schedule &amp; History</h4>
                        <span v-if="customerDetailModal.loading" class="text-sm font-semibold text-primary">Loading meals...</span>
                    </div>
                    <div v-if="!customerDetailModal.loading && !(customerDetailModal.sub.daily_deliveries || []).length"
                        class="text-sm text-paragraph py-3">
                        Meals schedule will generate automatically when plan is activated.
                    </div>
                    <div v-else class="max-h-64 overflow-y-auto divide-y divide-slate-100 border rounded-xl">
                        <div v-for="d in (customerDetailModal.sub.daily_deliveries || [])" :key="d.id"
                            class="p-3 flex flex-wrap items-center justify-between gap-3 text-sm">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="font-bold text-heading min-w-[95px]">{{ d.delivery_date }}</span>
                                <span class="px-2.5 py-0.5 rounded-lg bg-purple-50 text-[#5B21B6] font-bold">{{ d.meal_slot }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-sm font-bold border"
                                    :class="prefBadgeMeta(d.meal_preference || customerDetailModal.sub.meal_preference).boxClass">
                                    {{ prefBadgeMeta(d.meal_preference || customerDetailModal.sub.meal_preference).label }}
                                </span>
                                <span class="font-semibold text-heading">{{ d.planned_meal_name || 'Chef Daily Meal' }}</span>
                            </div>
                            <span class="px-3 py-1 rounded-full text-sm font-bold"
                                :class="d.status === 'delivered' ? 'bg-emerald-100 text-emerald-800' : (d.status === 'skipped' || d.status === 'paused' ? 'bg-amber-100 text-amber-900' : 'bg-sky-100 text-sky-900')">
                                {{ formatKitchenStatus(d.status) }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-200">
                    <div class="flex flex-wrap gap-2">
                        <button v-if="customerDetailModal.sub.payment_status !== 'paid' || customerDetailModal.sub.status === 'lead'"
                            @click="verifyActivate(customerDetailModal.sub); customerDetailModal.open = false" :disabled="busy"
                            class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-bold hover:bg-emerald-700">
                            Approve &amp; Start Meals
                        </button>
                        <button @click="openAdminPlanner(customerDetailModal.sub); customerDetailModal.open = false"
                            class="px-4 py-2.5 rounded-xl bg-[#5B21B6] text-white text-sm font-bold hover:opacity-90">
                            Customize Meals
                        </button>
                        <button @click="openOverrideModal(customerDetailModal.sub); customerDetailModal.open = false"
                            class="px-4 py-2.5 rounded-xl bg-indigo-50 text-indigo-700 text-sm font-bold border border-indigo-200 hover:bg-indigo-100">
                            Edit Customer &amp; Plan
                        </button>
                        <button v-if="customerDetailModal.sub.status === 'active' || customerDetailModal.sub.status === 'paused'"
                            @click="togglePause(customerDetailModal.sub); customerDetailModal.open = false"
                            class="px-4 py-2.5 rounded-xl bg-amber-50 text-amber-800 text-sm font-bold border border-amber-200 hover:bg-amber-100">
                            {{ customerDetailModal.sub.status === 'paused' ? 'Resume Plan' : 'Pause Plan' }}
                        </button>
                    </div>
                    <button type="button" @click="customerDetailModal.open = false"
                        class="px-5 py-2.5 rounded-xl bg-slate-100 text-heading text-sm font-bold hover:bg-slate-200">
                        Close
                    </button>
                </div>
            </div>
        </div>

        <!-- UNIFIED ITEM & INDIVIDUAL RECIPE DRAWER (SAME ITEMS TABLE & FORM) -->
        <ItemCreateComponent :props="itemDrawerProps" :hideTrigger="true" @saved="onUnifiedItemSaved" />
    </div>
</template>

<script>
import axios from "axios";
import ItemCreateComponent from "../items/ItemCreateComponent";
import appService from "../../../services/appService";

export default {
    name: "MealSubscriptionDashboardComponent",
    components: { ItemCreateComponent },
    props: {
        section: {
            type: String,
            default: "subscribers",
        },
    },
    data() {
        return {
            activeTab: this.section || "subscribers",
            prefFilter: "all",
            customerDetailModal: { open: false, loading: false, sub: null },
            leadFilterMode: "all",
            subFilterMode: "all",
            kitchenFilterMode: "all",
            leadFilterPills: [
                { key: "all", label: "All Leads" },
                { key: "verification_pending", label: "Waiting Payment Check" },
                { key: "pending", label: "Payment Not Yet Sent" },
                { key: "trial", label: "Trial Only" },
            ],
            subscriberFilterPills: [
                { key: "all", label: "All Subscribers" },
                { key: "active", label: "Active" },
                { key: "expiring", label: "Expiring Soon (≤3 Meals)" },
                { key: "paused", label: "Paused" },
                { key: "completed", label: "Completed" },
            ],
            kitchenFilterPills: [
                { key: "all", label: "All Boxes" },
                { key: "veg", label: "Veg Only" },
                { key: "non_veg", label: "Non-Veg Only" },
                { key: "allergy", label: "Allergy Only" },
                { key: "excluded", label: "Excluded (Skipped/Paused)" },
            ],
            tabs: [
                {
                    key: "subscribers",
                    label: "Subscribers & Leads",
                    icon: "fa-solid fa-users",
                    inactiveClass: "bg-rose-50 text-rose-900 border-rose-200 hover:bg-rose-100",
                },
                {
                    key: "kitchen",
                    label: "Kitchen Prep",
                    icon: "fa-solid fa-fire-burner",
                    inactiveClass: "bg-emerald-50 text-emerald-900 border-emerald-200 hover:bg-emerald-100",
                },
                {
                    key: "settings",
                    label: "Plans Customizer, Cutoffs & UPI QR",
                    icon: "fa-solid fa-qrcode",
                    inactiveClass: "bg-amber-50 text-amber-900 border-amber-200 hover:bg-amber-100",
                },
                {
                    key: "menu",
                    label: "4-Week Rotating Menu",
                    icon: "fa-regular fa-calendar-days",
                    inactiveClass: "bg-indigo-50 text-indigo-900 border-indigo-200 hover:bg-indigo-100",
                },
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
            recipes: [],
            catalogItems: [],
            selectedWeek: 1,
            menuBoardPref: "Non-Veg",
            menuBoardGoal: "high_protein",
            goalTemplates: [
                { key: "high_protein", label: "High Protein (Default)" },
                { key: "weight_loss", label: "Weight Loss (Calorie Deficit)" },
                { key: "weight_gain", label: "Weight Gain / Bulking" },
                { key: "eating_healthy", label: "Eating Healthy (Balanced)" },
            ],
            weekDays: [
                { num: 1, label: "Day 1 (Mon)" },
                { num: 2, label: "Day 2 (Tue)" },
                { num: 3, label: "Day 3 (Wed)" },
                { num: 4, label: "Day 4 (Thu)" },
                { num: 5, label: "Day 5 (Fri)" },
                { num: 6, label: "Day 6 (Sat)" },
                { num: 7, label: "Day 7 (Sun)" },
            ],
            adminPaletteSearch: "",
            adminPalettePref: "All",
            adminRecipeRole: "all",
            adminDraggedDish: null,
            dragOverWeekKey: null,
            dragOverSubscriberDeliveryId: null,
            expandedDays: { 1: true },
            subExpandedDays: {},
            expandedMicros: {},
            hoveredDonut: null,
            googleFormDurationPresets: [4, 7, 14, 30],
            formOptions: {
                fitness_goals: ["Weight Loss", "Hitting my daily protein requirement", "Eating Healthy", "Gaining weight / Bulking"],
                genders: ["MALE", "FEMALE", "PREFER NOT TO SAY"],
                meal_preferences: ["Non-Veg", "Veg", "Both"],
                medical_conditions: ["Nothing", "Diabetes (Sugar)", "Thyroid Issues", "Blood Pressure (High/Low)", "Lactose Intolerance / Milk Allergy", "Gastric / Acidity / Ulcer Problems"],
                allergies: ["None", "Nuts", "Milk / Dairy", "Gluten", "Seafood", "Eggs", "Spicy Foods"],
            },
            inlineOptionAdd: { field: null, targetModal: null, value: "", saving: false },
            inlinePlanAdd: { open: false, targetModal: null, name: "", days: 7, rate_per_meal: 220, saving: false },
            quickPickModal: {
                open: false,
                mode: "week",
                deliveryId: null,
                deliveryDate: "",
                week: 1,
                day: 1,
                slot: "Lunch",
                pref: "Non-Veg",
                search: "",
            },
            targetModal: {
                open: false,
                mode: "week",
                deliveryId: null,
                deliveryDate: "",
                week: 1,
                day: 1,
                slot: "Lunch",
                pref: "Non-Veg",
                applyToWeek: false,
                form: {},
            },
            itemDrawerProps: {
                form: {
                    name: "",
                    price: "",
                    cost_price: null,
                    description: "",
                    caution: "",
                    calories_kcal: null,
                    protein_g: null,
                    carbs_g: null,
                    fat_g: null,
                    fiber_g: null,
                    is_recipe: true,
                    recipe_role: "protein",
                    serving_size: "150g",
                    micronutrients: {
                        iron_mg: null,
                        calcium_mg: null,
                        potassium_mg: null,
                        sodium_mg: null,
                        magnesium_mg: null,
                        zinc_mg: null,
                        vitamin_c_mg: null,
                        vitamin_d_iu: null,
                        vitamin_b12_mcg: null,
                    },
                    is_featured: 10,
                    item_type: 10,
                    item_category_id: null,
                    tax_id: null,
                    status: 5,
                },
                search: {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    order_column: "id",
                    order_type: "desc",
                },
            },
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
                isNew: false,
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
                { key: "low_carb_fat_burn", label: "Auto-Plan: Weight Loss" },
                { key: "weight_gain", label: "Auto-Plan: Weight Gain" },
                { key: "eating_healthy", label: "Auto-Plan: Eating Healthy" },
                { key: "pure_veg", label: "Auto-Plan: Pure Veg" },
                { key: "balanced", label: "Reset to Goal Template" },
            ],
        };
    },
    computed: {
        weekMenu() {
            return this.rotatingMenu.filter(
                (m) =>
                    Number(m.week_number) === this.selectedWeek &&
                    String(m.goal_type || "high_protein") === this.menuBoardGoal
            );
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
        availableAdminRoles() {
            const roles = ["all", "protein", "base", "veggie", "side"];
            const seen = new Set(roles);
            (this.recipes || []).forEach((r) => {
                const role = String(r.recipe_role || "").trim().toLowerCase();
                if (role && !seen.has(role)) {
                    seen.add(role);
                    roles.push(role);
                }
            });
            return roles;
        },
        areAllDaysExpanded() {
            return this.weekDays.every((d) => !!this.expandedDays[d.num]);
        },
        plannerGroupedDays() {
            const list = this.plannerModal?.deliveries || [];
            const groups = [];
            const byDate = {};
            const dayNames = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];
            list.forEach((d) => {
                const dateStr = d.delivery_date || "Unscheduled";
                if (!byDate[dateStr]) {
                    const dt = new Date(`${dateStr}T00:00:00`);
                    const dow = Number.isNaN(dt.getTime()) ? "" : dayNames[dt.getDay()];
                    byDate[dateStr] = {
                        date: dateStr,
                        label: dow ? `${dateStr} (${dow})` : dateStr,
                        slots: [],
                        calories: 0,
                        protein: 0,
                        carbs: 0,
                        fat: 0,
                        cost: 0,
                        isCustomized: false,
                    };
                    groups.push(byDate[dateStr]);
                }
                const grp = byDate[dateStr];
                grp.slots.push(d);
                grp.calories += Number(d.calories_kcal || 0);
                grp.protein += Number(d.protein_g || 0);
                grp.carbs += Number(d.carbs_g || 0);
                grp.fat += Number(d.fat_g || 0);
                grp.cost += this.mealCostTotal(d.recipe_items);
                if (d.is_customized) grp.isCustomized = true;
            });
            groups.forEach((g) => {
                g.slots.sort((a, b) => (a.meal_slot === "Lunch" ? 0 : 1) - (b.meal_slot === "Lunch" ? 0 : 1));
            });
            return groups;
        },
        quickPickFilteredRecipes() {
            const q = (this.quickPickModal.search || "").trim().toLowerCase();
            return (this.recipes || []).filter((r) => {
                if (!q) return true;
                return String(r.name || "").toLowerCase().includes(q) || String(r.recipe_role || "").toLowerCase().includes(q);
            });
        },
        filteredAdminRecipes() {
            const q = (this.adminPaletteSearch || "").trim().toLowerCase();
            return (this.recipes || []).filter((r) => {
                const pref = Number(r.item_type) === 5 ? "Veg" : "Non-Veg";
                if (this.adminPalettePref !== "All" && pref !== this.adminPalettePref) return false;
                if (this.adminRecipeRole !== "all" && (r.recipe_role || "side") !== this.adminRecipeRole) return false;
                if (q && !String(r.name || "").toLowerCase().includes(q)) return false;
                return true;
            });
        },
        siteOrigin() {
            if (typeof window !== "undefined" && window.location?.origin) {
                return window.location.origin;
            }
            return "https://food.animazon.in";
        },
        publicFormUrl() {
            return `${this.siteOrigin}/subscription-form`;
        },
        portalUrl() {
            return `${this.siteOrigin}/meal-plans`;
        },
        googleWebhookUrl() {
            return `${this.siteOrigin}/api/webhooks/google-form-lead`;
        },
        sectionHeader() {
            const map = {
                leads: {
                    title: "New Leads & Sales CRM",
                    subtitle: "Follow up new form inquiries, check payment proof, and start their meal plan in 1 click.",
                    icon: "fa-solid fa-user-plus",
                },
                subscribers: {
                    title: "Active Subscribers",
                    subtitle: "Track meals left, pause or skip meals on request, and customize daily boxes.",
                    icon: "fa-solid fa-users",
                },
                kitchen: {
                    title: "Kitchen Prep & Delivery Dashboard",
                    subtitle: "See exact Veg, Non-Veg, skipped, and allergy box counts for today or tomorrow.",
                    icon: "fa-solid fa-fire-burner",
                },
                menu: {
                    title: "Weekly Meal Planning & Recipes",
                    subtitle: "Plan 4-week rotating menus, drag and drop recipes onto meals, and manage nutrition targets.",
                    icon: "fa-regular fa-calendar-days",
                },
                settings: {
                    title: "Subscription Plans & Settings",
                    subtitle: "Create custom plans, set Veg/Non-Veg meal rates, cutoffs, UPI QR, and share your public form link.",
                    icon: "fa-solid fa-sliders",
                },
            };
            return map[this.activeTab] || map.subscribers;
        },
        isKitchenToday() {
            return this.kitchenDate === this.localDateStr(0);
        },
        isKitchenTomorrow() {
            return this.kitchenDate === this.localDateStr(1);
        },
        filteredLeadsList() {
            return (this.subscriptions || []).filter((sub) => {
                if (this.prefFilter !== "all" && this.normalizePref(sub.meal_preference) !== this.prefFilter) return false;
                if (this.leadFilterMode === "verification_pending") return sub.payment_status === "verification_pending";
                if (this.leadFilterMode === "pending") return sub.payment_status === "pending";
                if (this.leadFilterMode === "trial") return Boolean(sub.is_trial);
                return true;
            });
        },
        filteredSubscribersList() {
            return (this.subscriptions || []).filter((sub) => {
                if (this.prefFilter !== "all" && this.normalizePref(sub.meal_preference) !== this.prefFilter) return false;
                if (this.subFilterMode === "active") return sub.status === "active";
                if (this.subFilterMode === "expiring") return sub.status === "active" && Number(sub.meals_remaining || 0) <= 3;
                if (this.subFilterMode === "paused") return sub.status === "paused";
                if (this.subFilterMode === "completed") return sub.status === "completed";
                return true;
            });
        },
        prefCounts() {
            const list = this.subscriptions || [];
            let veg = 0;
            let non_veg = 0;
            let both = 0;
            list.forEach((s) => {
                const p = this.normalizePref(s.meal_preference);
                if (p === "veg") veg++;
                else if (p === "both") both++;
                else non_veg++;
            });
            return { all: list.length, veg, non_veg, both };
        },
        filteredKitchenDeliveries() {
            const list = this.kitchen?.deliveries || [];
            return list.filter((d) => {
                const isExcluded = d.status === "skipped" || d.status === "paused";
                const isVeg = String(d.meal_preference || d.subscription?.meal_preference || "").toLowerCase() === "veg";
                if (this.kitchenFilterMode === "veg") return !isExcluded && isVeg;
                if (this.kitchenFilterMode === "non_veg") return !isExcluded && !isVeg;
                if (this.kitchenFilterMode === "allergy") return !isExcluded && Boolean(d.allergy_flag);
                if (this.kitchenFilterMode === "excluded") return isExcluded;
                return true;
            });
        },
    },
    watch: {
        section(newSection) {
            this.activeTab = newSection || "subscribers";
            this.prefFilter = "all";
            if (newSection === "leads" || newSection === "subscribers") {
                this.loadSubscriptions();
            } else if (newSection === "kitchen") {
                this.loadKitchenSheet();
            }
        },
    },
    mounted() {
        this.activeTab = this.section || "subscribers";
        this.refreshAll();
    },
    methods: {
        flash(msg, isError = false) {
            this.notice = msg;
            this.noticeError = isError;
        },
        normalizePref(pref) {
            const val = String(pref || "").trim().toLowerCase();
            if (val === "veg") return "veg";
            if (val === "both") return "both";
            return "non_veg";
        },
        prefBadgeMeta(pref) {
            const kind = this.normalizePref(pref);
            if (kind === "veg") {
                return {
                    label: "VEG",
                    dotClass: "bg-emerald-600",
                    boxClass: "bg-emerald-100 text-emerald-900 border-emerald-300",
                };
            }
            if (kind === "both") {
                return {
                    label: "VEG & NON-VEG",
                    dotClass: "bg-purple-600",
                    boxClass: "bg-purple-100 text-purple-900 border-purple-300",
                };
            }
            return {
                label: "NON-VEG",
                dotClass: "bg-rose-600",
                boxClass: "bg-rose-100 text-rose-900 border-rose-300",
            };
        },
        mealsTaken(sub) {
            const total = Number(sub?.total_meals || 0);
            const left = Number(sub?.meals_remaining ?? total);
            const consumed = sub?.meals_consumed !== undefined && sub?.meals_consumed !== null
                ? Number(sub.meals_consumed)
                : Math.max(0, total - left);
            return Math.max(0, consumed);
        },
        mealsRemainingPercent(sub) {
            const total = Math.max(1, Number(sub?.total_meals || 1));
            const left = Math.max(0, Number(sub?.meals_remaining || 0));
            return Math.min(100, Math.round((left / total) * 100));
        },
        async openCustomerDetail(sub) {
            this.customerDetailModal = {
                open: true,
                loading: true,
                sub,
            };
            try {
                const res = await axios.get(`admin/meal-subscriptions/${sub.id}`);
                if (res.data?.data) {
                    this.customerDetailModal.sub = res.data.data;
                }
            } catch {
                // Keep initial row snapshot visible even if detail fetch fails
            } finally {
                this.customerDetailModal.loading = false;
            }
        },
        localDateStr(offsetDays = 0) {
            const d = new Date();
            d.setDate(d.getDate() + offsetDays);
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, "0");
            const day = String(d.getDate()).padStart(2, "0");
            return `${y}-${m}-${day}`;
        },
        setKitchenDay(mode) {
            this.kitchenDate = this.localDateStr(mode === "tomorrow" ? 1 : 0);
            this.loadKitchenSheet();
        },
        formatPlanLabel(code, days) {
            const found = (this.plansEditor || []).find((p) => p.code === code);
            if (found?.name) {
                return days ? `${found.name} (${days}d)` : found.name;
            }
            const map = {
                trial: "Trial Plan",
                weekly_7d: "Weekly Plan",
                biweekly_14d: "2-Week Plan",
                monthly_30d: "Monthly Plan",
            };
            const label = map[code] || String(code || "Custom Plan").replace(/_/g, " ");
            return days ? `${label} (${days}d)` : label;
        },
        formatPaymentStatus(st) {
            if (st === "verification_pending") return "Waiting Payment Check";
            if (st === "pending") return "Not Paid Yet";
            if (st === "paid") return "Paid";
            return String(st || "Pending");
        },
        formatKitchenStatus(st) {
            const map = {
                scheduled: "Pending",
                kitchen_prep: "Cooking",
                packed: "Packed",
                out_for_delivery: "Out for Delivery",
                delivered: "Delivered",
                skipped: "Skipped",
                paused: "Paused",
                cancelled: "Cancelled",
            };
            return map[st] || String(st || "Pending");
        },
        formatSourceLabel(src) {
            if (src === "public_form") return "Public Form";
            if (src === "google_form") return "Google Form";
            if (src === "customer_portal") return "Customer Portal";
            return "Manual Entry";
        },
        async copyPublicLink(url, label) {
            try {
                if (navigator?.clipboard?.writeText) {
                    await navigator.clipboard.writeText(url);
                } else {
                    const el = document.createElement("textarea");
                    el.value = url;
                    document.body.appendChild(el);
                    el.select();
                    document.execCommand("copy");
                    document.body.removeChild(el);
                }
                this.flash(`Copied ${label}: ${url}`);
            } catch {
                this.flash(`Share link: ${url}`);
            }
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
            const params = { ...this.filters };
            if (this.activeTab === "leads") {
                params.segment = "leads";
            } else if (this.activeTab === "subscribers") {
                params.segment = "subscribers";
            }
            const res = await axios.get("admin/meal-subscriptions", { params });
            this.subscriptions = res.data.data;
        },
        async loadSettings() {
            const res = await axios.get("admin/meal-subscriptions/settings");
            this.settings = res.data.data || {};
            this.settingsForm = { ...this.settings };
            const serverOpts = this.settings.form_options;
            if (serverOpts && typeof serverOpts === "object") {
                this.formOptions = {
                    fitness_goals: Array.isArray(serverOpts.fitness_goals) && serverOpts.fitness_goals.length ? serverOpts.fitness_goals : this.formOptions.fitness_goals,
                    genders: Array.isArray(serverOpts.genders) && serverOpts.genders.length ? serverOpts.genders : this.formOptions.genders,
                    meal_preferences: Array.isArray(serverOpts.meal_preferences) && serverOpts.meal_preferences.length ? serverOpts.meal_preferences : this.formOptions.meal_preferences,
                    medical_conditions: Array.isArray(serverOpts.medical_conditions) && serverOpts.medical_conditions.length ? serverOpts.medical_conditions : this.formOptions.medical_conditions,
                    allergies: Array.isArray(serverOpts.allergies) && serverOpts.allergies.length ? serverOpts.allergies : this.formOptions.allergies,
                };
            }
            const catalog = this.settings.plans_catalog || this.settings.custom_plans_json || [];
            this.plansEditor = Array.isArray(catalog)
                ? catalog.map((p) => ({
                      code: p.code || "custom",
                      name: p.name || "Custom Plan",
                      days: Number(p.days || 7),
                      min_days: Number(p.min_days || 1),
                      max_days: Number(p.max_days || 90),
                      rate_per_meal: Number(p.rate_per_meal || 220),
                      veg_rate_per_meal: p.veg_rate_per_meal !== undefined && p.veg_rate_per_meal !== null && p.veg_rate_per_meal !== "" ? Number(p.veg_rate_per_meal) : null,
                      two_meal_discount_percent: Number(p.two_meal_discount_percent || 0),
                      allowed_slots: p.allowed_slots || "all",
                      default_goal_type: p.default_goal_type || "",
                      badge: p.badge || "",
                      subtitle: p.subtitle || p.description || "",
                      is_trial: !!p.is_trial,
                      enabled: p.enabled !== false,
                      _featuresText: Array.isArray(p.features) ? p.features.join(", ") : "",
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
                min_days: 5,
                max_days: 60,
                rate_per_meal: Number(this.settingsForm.biweekly_rate_per_meal || 210),
                veg_rate_per_meal: Math.max(1, Number(this.settingsForm.biweekly_rate_per_meal || 210) - 20),
                two_meal_discount_percent: 5,
                allowed_slots: "all",
                default_goal_type: "",
                badge: "Custom",
                subtitle: "Flexible macro-counted Fit Panther subscription.",
                is_trial: false,
                enabled: true,
                _featuresText: "Free chilled delivery, Skip anytime, Macro tracked",
            });
        },
        duplicateCustomPlan(plan) {
            this.plansEditor.push({
                ...plan,
                code: `${plan.code}_copy`,
                name: `${plan.name} Copy`,
            });
        },
        removeCustomPlan(idx) {
            this.plansEditor.splice(idx, 1);
        },
        optionListWithValue(field, currentVal) {
            const list = [...(this.formOptions[field] || [])];
            const val = String(currentVal || "").trim();
            if (val && !list.includes(val)) {
                list.push(val);
            }
            return list;
        },
        toggleInlineOption(field, targetModal) {
            if (this.inlineOptionAdd.field === field && this.inlineOptionAdd.targetModal === targetModal) {
                this.inlineOptionAdd = { field: null, targetModal: null, value: "", saving: false };
            } else {
                this.inlineOptionAdd = { field, targetModal, value: "", saving: false };
            }
        },
        applyAllergyPreset(formObj, val) {
            const v = String(val || "").trim();
            if (!v || !formObj) return;
            if (v.toLowerCase() === "none") {
                formObj.allergies_avoid = "None";
                return;
            }
            const cur = String(formObj.allergies_avoid || "").trim();
            if (!cur || cur.toLowerCase() === "none") {
                formObj.allergies_avoid = v;
                return;
            }
            const parts = cur.split(",").map((s) => s.trim()).filter(Boolean);
            if (!parts.some((p) => p.toLowerCase() === v.toLowerCase())) {
                formObj.allergies_avoid = [...parts, v].join(", ");
            }
        },
        async saveInlineOption(field, formObj, formKey) {
            const val = String(this.inlineOptionAdd.value || "").trim();
            if (!val) return;
            const list = [...(this.formOptions[field] || [])];
            const existing = list.find((x) => x.toLowerCase() === val.toLowerCase());
            const chosen = existing || val;
            if (!existing) {
                list.push(val);
                this.formOptions = { ...this.formOptions, [field]: list };
            }
            if (formKey === "allergies_avoid") {
                this.applyAllergyPreset(formObj, chosen);
            } else if (formObj && formKey) {
                formObj[formKey] = chosen;
            }
            this.inlineOptionAdd = { field: null, targetModal: null, value: "", saving: true };
            try {
                await axios.post("admin/meal-subscriptions/settings", {
                    custom_options_json: JSON.stringify(this.formOptions),
                });
                this.flash(`Added "${chosen}" & saved to dropdown options.`);
            } catch (e) {
                this.flash(e.response?.data?.message || "Saved locally, but failed to persist option.", true);
            } finally {
                this.inlineOptionAdd.saving = false;
            }
        },
        async saveInlinePlanTier(formObj) {
            const name = String(this.inlinePlanAdd.name || "").trim();
            if (!name) return;
            const days = Math.max(1, Number(this.inlinePlanAdd.days || 7));
            const rate = Math.max(1, Number(this.inlinePlanAdd.rate_per_meal || 220));
            let code = name.toLowerCase().replace(/[^a-z0-9]+/g, "_").replace(/^_|_$/g, "") || `plan_${Date.now()}`;
            if (this.plansEditor.some((p) => p.code === code)) {
                code = `${code}_${days}d`;
            }
            const newPlan = {
                code,
                name,
                days,
                min_days: 1,
                max_days: Math.max(30, days),
                rate_per_meal: rate,
                veg_rate_per_meal: Math.max(1, rate - 20),
                two_meal_discount_percent: 5,
                allowed_slots: "all",
                default_goal_type: "",
                badge: "Custom",
                subtitle: `${days}-day custom FitPanther meal plan`,
                is_trial: days <= 4,
                enabled: true,
                _featuresText: "Custom macro balanced, Free chilled delivery",
            };
            this.plansEditor.push(newPlan);
            if (formObj) {
                formObj.plan_code = newPlan.code;
                if ("duration_days" in formObj) {
                    formObj.duration_days = days;
                }
            }
            this.inlinePlanAdd = { open: false, targetModal: null, name: "", days: 7, rate_per_meal: 220, saving: true };
            try {
                await axios.post("admin/meal-subscriptions/settings", {
                    custom_plans_json: JSON.stringify(this.serializePlansEditor()),
                });
                this.flash(`Created plan tier "${name}" & selected it.`);
            } catch (e) {
                this.flash(e.response?.data?.message || "Added plan locally, but failed to persist.", true);
            } finally {
                this.inlinePlanAdd.saving = false;
            }
        },
        syncCreateMealPlan() {
            const f = this.createSubModal.form;
            if (f.meals_per_day === "2 Meal/Day") {
                f.meal_slot = "Lunch & Dinner";
            } else if (f.meal_slot === "Lunch & Dinner") {
                f.meal_slot = "Lunch";
            }
        },
        syncCreateMealSlot() {
            const f = this.createSubModal.form;
            f.meals_per_day = f.meal_slot === "Lunch & Dinner" ? "2 Meal/Day" : "1 Meal/Day";
        },
        syncOverrideMealPlan() {
            const f = this.overrideModal.form;
            if (f.meals_per_day === "2 Meal/Day") {
                f.meal_slot = "Lunch & Dinner";
            } else if (f.meal_slot === "Lunch & Dinner") {
                f.meal_slot = "Lunch";
            }
        },
        syncOverrideMealSlot() {
            const f = this.overrideModal.form;
            f.meals_per_day = f.meal_slot === "Lunch & Dinner" ? "2 Meal/Day" : "1 Meal/Day";
        },
        openCreateSubscriberModal() {
            const firstPlan = this.plansEditor[0] || { code: "trial", days: 4 };
            this.inlineOptionAdd = { field: null, targetModal: null, value: "", saving: false };
            this.inlinePlanAdd = { open: false, targetModal: null, name: "", days: 7, rate_per_meal: 220, saving: false };
            this.createSubModal = {
                open: true,
                form: {
                    name: "",
                    phone: "",
                    age: 28,
                    gender: this.formOptions.genders[0] || "MALE",
                    height_weight_raw: "",
                    plan_code: firstPlan.code || "trial",
                    duration_days: Number(firstPlan.days || 4),
                    meal_preference: this.formOptions.meal_preferences[0] || "Non-Veg",
                    meals_per_day: "1 Meal/Day",
                    meal_slot: "Lunch",
                    start_date: new Date().toISOString().slice(0, 10),
                    fitness_goal: this.formOptions.fitness_goals[1] || "Hitting my daily protein requirement",
                    allergies_avoid: "None",
                    medical_conditions: this.formOptions.medical_conditions[0] || "Nothing",
                    delivery_address: "789 Perundurai Road, Erode, Tamil Nadu 638011",
                    activate_now: true,
                },
            };
        },
        onCreatePlanSelect() {
            const found = this.plansEditor.find((p) => p.code === this.createSubModal.form.plan_code);
            if (!found) return;
            if (found.days) {
                this.createSubModal.form.duration_days = Number(found.days);
            }
            if (found.allowed_slots === "both_required") {
                this.createSubModal.form.meals_per_day = "2 Meal/Day";
                this.createSubModal.form.meal_slot = "Lunch & Dinner";
            } else if (found.allowed_slots === "lunch_only") {
                this.createSubModal.form.meals_per_day = "1 Meal/Day";
                this.createSubModal.form.meal_slot = "Lunch";
            } else if (found.allowed_slots === "dinner_only") {
                this.createSubModal.form.meals_per_day = "1 Meal/Day";
                this.createSubModal.form.meal_slot = "Dinner";
            }
            if (found.default_goal_type === "weight_loss") {
                this.createSubModal.form.fitness_goal = "Weight Loss";
            } else if (found.default_goal_type === "weight_gain") {
                this.createSubModal.form.fitness_goal = "Gaining weight / Bulking";
            } else if (found.default_goal_type === "eating_healthy") {
                this.createSubModal.form.fitness_goal = "Eating Healthy";
            } else if (found.default_goal_type === "high_protein") {
                this.createSubModal.form.fitness_goal = "Hitting my daily protein requirement";
            }
        },
        async saveNewSubscriber() {
            this.busy = true;
            try {
                const f = this.createSubModal.form;
                const foundPlan = this.plansEditor.find((p) => p.code === f.plan_code);
                const mealsPerDay = f.meal_slot === "Lunch & Dinner" || f.meals_per_day === "2 Meal/Day" ? "2 Meal/Day" : "1 Meal/Day";
                await axios.post("admin/meal-subscriptions", {
                    ...f,
                    meals_per_day: mealsPerDay,
                    is_trial: foundPlan ? (foundPlan.is_trial ? 1 : 0) : (f.plan_code === "trial" ? 1 : 0),
                });
                this.createSubModal.open = false;
                this.flash("Subscriber created with all 14 Google Form details.");
                await this.refreshAll();
            } catch (e) {
                this.flash(e.response?.data?.message || "Failed to create subscriber.", true);
            } finally {
                this.busy = false;
            }
        },
        defaultMicros() {
            return {
                iron_mg: 4.5,
                calcium_mg: 180,
                potassium_mg: 550,
                sodium_mg: 480,
                magnesium_mg: 95,
                zinc_mg: 3.2,
                vitamin_c_mg: 28,
                vitamin_d_iu: 100,
                vitamin_b12_mcg: 1.4,
            };
        },
        formatMicroBadges(micros) {
            if (!micros || typeof micros !== "object") return [];
            const out = [];
            if (micros.iron_mg) out.push(`Fe ${micros.iron_mg}mg`);
            if (micros.calcium_mg) out.push(`Ca ${micros.calcium_mg}mg`);
            if (micros.vitamin_c_mg) out.push(`VitC ${micros.vitamin_c_mg}mg`);
            if (micros.vitamin_d_iu) out.push(`VitD ${micros.vitamin_d_iu}IU`);
            if (micros.magnesium_mg) out.push(`Mg ${micros.magnesium_mg}mg`);
            if (micros.vitamin_b12_mcg) out.push(`B12 ${micros.vitamin_b12_mcg}mcg`);
            return out.slice(0, 4);
        },
        findWeekSlotItem(dayNum, slot, pref) {
            return this.weekMenu.find(
                (m) => Number(m.day_of_week) === Number(dayNum) && m.meal_slot === slot && m.meal_preference === pref
            );
        },
        openCreateMenuModal() {
            this.openCreateMenuModalForSlot(this.selectedWeek || 1, 1, "Lunch", this.menuBoardPref || "Non-Veg");
        },
        openCreateMenuModalForSlot(week, day, slot, pref) {
            this.menuModal = {
                open: true,
                isNew: true,
                item: null,
                form: {
                    week_number: week,
                    day_of_week: day,
                    meal_slot: slot,
                    meal_preference: pref,
                    meal_name: "",
                    calories_kcal: 520,
                    protein_g: 38,
                    carbs_g: 46,
                    fat_g: 14,
                    fiber_g: 8,
                    micronutrients: this.defaultMicros(),
                    ingredients_list: "",
                    dietary_tags: "High Protein • Macro Balanced",
                    prep_notes: "",
                    allergen_info: "",
                },
            };
        },
        openMenuModal(item) {
            this.menuModal = {
                open: true,
                isNew: false,
                item,
                form: {
                    ...item,
                    micronutrients: {
                        ...this.defaultMicros(),
                        ...(item.micronutrients || {}),
                    },
                },
            };
        },
        async saveMenuItem() {
            this.busy = true;
            try {
                if (this.menuModal.isNew) {
                    await axios.post("admin/meal-subscriptions/rotating-menu", this.menuModal.form);
                    this.flash("New recipe added with macro & micro nutrients.");
                } else {
                    await axios.put(`admin/meal-subscriptions/rotating-menu/${this.menuModal.item.id}`, this.menuModal.form);
                    this.flash("Updated rotating menu dish, macros & micronutrients.");
                }
                this.menuModal.open = false;
                await this.loadRotatingMenu();
            } catch (e) {
                this.flash(e.response?.data?.message || "Failed to save recipe.", true);
            } finally {
                this.busy = false;
            }
        },
        startAdminDrag(dish, e) {
            this.adminDraggedDish = dish;
            if (e?.dataTransfer) {
                e.dataTransfer.effectAllowed = "copy";
                e.dataTransfer.setData("text/plain", dish._paletteKey || String(dish.id));
            }
        },
        endAdminDrag() {
            this.adminDraggedDish = null;
            this.dragOverWeekKey = null;
            this.dragOverSubscriberDeliveryId = null;
        },
        mealCostTotal(recipeItems) {
            if (!Array.isArray(recipeItems)) return 0;
            return Math.round(
                recipeItems.reduce((s, r) => {
                    let c = r.cost_price;
                    if (c === undefined || c === null || c === "") {
                        const match = (this.recipes || []).find((x) => Number(x.id) === Number(r?.item_id));
                        c = match?.cost_price ?? 0;
                    }
                    return s + Number(c || 0) * Number(r.qty || 1);
                }, 0)
            );
        },
        weekDayTotals(dayNum) {
            const lunch = this.findWeekSlotItem(dayNum, "Lunch", this.menuBoardPref);
            const dinner = this.findWeekSlotItem(dayNum, "Dinner", this.menuBoardPref);
            return {
                calories: Number(lunch?.calories_kcal || 0) + Number(dinner?.calories_kcal || 0),
                protein: Number(lunch?.protein_g || 0) + Number(dinner?.protein_g || 0),
                carbs: Number(lunch?.carbs_g || 0) + Number(dinner?.carbs_g || 0),
                fat: Number(lunch?.fat_g || 0) + Number(dinner?.fat_g || 0),
                cost: this.mealCostTotal(lunch?.recipe_items) + this.mealCostTotal(dinner?.recipe_items),
            };
        },
        isDayExpanded(dayNum) {
            return !!this.expandedDays[dayNum];
        },
        toggleDayExpanded(dayNum) {
            this.expandedDays = { ...this.expandedDays, [dayNum]: !this.expandedDays[dayNum] };
        },
        isSubDayExpanded(dateStr) {
            return !!this.subExpandedDays[dateStr];
        },
        toggleSubDayExpanded(dateStr) {
            this.subExpandedDays = { ...this.subExpandedDays, [dateStr]: !this.subExpandedDays[dateStr] };
        },
        toggleAllDays() {
            const target = !this.areAllDaysExpanded;
            const next = {};
            this.weekDays.forEach((d) => {
                next[d.num] = target;
            });
            this.expandedDays = next;
        },
        collapsedSlotSummary(slotObj) {
            if (!slotObj) return "Empty slot";
            const items = slotObj.recipe_items || [];
            if (!items.length) return slotObj.meal_name || "Custom meal";
            return items.map((ri) => `${ri.name} (${ri.portion_label || ri.serving_size || `${ri.qty || 1}×`})`).join(", ");
        },
        riThumb(ri) {
            if (ri?.thumb) return ri.thumb;
            const match = (this.recipes || []).find((r) => Number(r.id) === Number(ri?.item_id));
            if (match?.thumb) return match.thumb;
            return "/images/fitpanther/default-dish-thumb.jpg";
        },
        onThumbError(e) {
            const fallback = "/images/fitpanther/default-dish-thumb.jpg";
            if (e?.target && !e.target.src.endsWith(fallback)) {
                e.target.src = fallback;
            }
        },
        roleEmoji(role, pref) {
            const r = String(role || "").toLowerCase();
            if (r === "protein") return String(pref).toLowerCase() === "veg" ? "🧀" : "🍗";
            if (r === "base") return "🍚";
            if (r === "veggie") return "🥬";
            if (r === "side") return "🥗";
            return "🍽️";
        },
        macroDotColor(key) {
            if (key === "calories_kcal") return "#10B981";
            if (key === "protein_g") return "#F43F5E";
            if (key === "carbs_g") return "#7C3AED";
            if (key === "fat_g") return "#F59E0B";
            return "#0EA5E9";
        },
        pieSectorPath(cx, cy, r, startDeg, endDeg) {
            const sweep = endDeg - startDeg;
            if (sweep <= 0.2) return "";
            const rad1 = ((startDeg - 90) * Math.PI) / 180;
            const rad2 = ((endDeg - 90) * Math.PI) / 180;
            const x1 = cx + r * Math.cos(rad1);
            const y1 = cy + r * Math.sin(rad1);
            const x2 = cx + r * Math.cos(rad2);
            const y2 = cy + r * Math.sin(rad2);
            const large = sweep > 180 ? 1 : 0;
            return `M ${cx} ${cy} L ${x1.toFixed(2)} ${y1.toFixed(2)} A ${r} ${r} 0 ${large} 1 ${x2.toFixed(2)} ${y2.toFixed(2)} Z`;
        },
        svgPieWedges(slotObj, slot, pref, goalType = "high_protein") {
            const t = this.slotTargets(slotObj, slot, pref, goalType);
            const metrics = [
                { key: "cal", label: "Calories", unit: "", actual: Number(slotObj?.calories_kcal || 0), target: Number(t.calories_kcal || 600), color: "#10B981", trackColor: "#D1FAE5" },
                { key: "pro", label: "Protein", unit: "g", actual: Number(slotObj?.protein_g || 0), target: Number(t.protein_g || 40), color: "#F43F5E", trackColor: "#FFE4E6" },
                { key: "carb", label: "Carbs", unit: "g", actual: Number(slotObj?.carbs_g || 0), target: Number(t.carbs_g || 55), color: "#7C3AED", trackColor: "#EDE9FE" },
                { key: "fat", label: "Fats", unit: "g", actual: Number(slotObj?.fat_g || 0), target: Number(t.fat_g || 18), color: "#F59E0B", trackColor: "#FEF3C7" },
                { key: "fib", label: "Fiber", unit: "g", actual: Number(slotObj?.fiber_g || 0), target: Number(t.fiber_g || 10), color: "#0EA5E9", trackColor: "#E0F2FE" },
            ];
            const sectorDeg = 72;
            const gapDeg = 5;
            const sweepMax = sectorDeg - gapDeg;
            return metrics.map((m, idx) => {
                const startDeg = idx * sectorDeg + gapDeg / 2;
                const endDeg = startDeg + sweepMax;
                const ratio = m.target > 0 ? Math.min(1, Math.max(0.08, m.actual / m.target)) : 0;
                const fillEnd = startDeg + ratio * sweepMax;
                return {
                    ...m,
                    bgPath: this.pieSectorPath(60, 60, 52, startDeg, endDeg),
                    fgPath: this.pieSectorPath(60, 60, 52, startDeg, fillEnd),
                };
            });
        },
        shouldShowMicros(boxKey, recipeCount) {
            if (this.expandedMicros && Object.prototype.hasOwnProperty.call(this.expandedMicros, boxKey)) {
                return !!this.expandedMicros[boxKey];
            }
            return Number(recipeCount || 0) <= 3;
        },
        toggleMicrosExpanded(boxKey, recipeCount) {
            const cur = this.shouldShowMicros(boxKey, recipeCount);
            this.expandedMicros = { ...this.expandedMicros, [boxKey]: !cur };
        },
        subscriberGoalType(sub) {
            const g = String(sub?.health_profile?.fitness_goal || "").toLowerCase();
            if (g.includes("loss") || g.includes("fat")) return "weight_loss";
            if (g.includes("gain") || g.includes("bulk")) return "weight_gain";
            if (g.includes("healthy")) return "eating_healthy";
            return "high_protein";
        },
        slotMicroSummaryLine(slotObj, slot, pref) {
            const m = this.slotMicroRows(slotObj, slot, pref);
            return m.map((x) => `${x.label} ${x.actual}/${x.target}`).join(" • ");
        },
        openQuickPickModal(dayNum, slot) {
            this.quickPickModal = {
                open: true,
                mode: "week",
                deliveryId: null,
                deliveryDate: "",
                week: this.selectedWeek,
                day: dayNum,
                slot,
                pref: this.menuBoardPref,
                search: "",
            };
        },
        openQuickPickForDelivery(d) {
            this.quickPickModal = {
                open: true,
                mode: "subscriber",
                deliveryId: d.id,
                deliveryDate: d.delivery_date,
                week: 1,
                day: 1,
                slot: d.meal_slot,
                pref: d.meal_preference || this.plannerModal.sub?.meal_preference || "Non-Veg",
                search: "",
            };
        },
        async addRecipeFromQuickPick(r) {
            this.busy = true;
            try {
                if (this.quickPickModal.mode === "subscriber" && this.quickPickModal.deliveryId && this.plannerModal.sub) {
                    await axios.post(`admin/meal-subscriptions/${this.plannerModal.sub.id}/planner/customize`, {
                        delivery_id: this.quickPickModal.deliveryId,
                        action: "add_recipe",
                        item_id: r.id,
                    });
                    this.quickPickModal.open = false;
                    this.flash(`Added "${r.name}" to ${this.quickPickModal.deliveryDate} (${this.quickPickModal.slot}).`);
                    await this.openAdminPlanner(this.plannerModal.sub);
                    await this.loadKitchenSheet();
                } else {
                    const res = await axios.post("admin/meal-subscriptions/rotating-menu/plan-slot", {
                        week_number: this.quickPickModal.week,
                        day_of_week: this.quickPickModal.day,
                        meal_slot: this.quickPickModal.slot,
                        meal_preference: this.quickPickModal.pref,
                        goal_type: this.menuBoardGoal,
                        action: "add_recipe",
                        item_id: r.id,
                    });
                    this.upsertLocalWeekSlot(res.data?.data);
                    this.quickPickModal.open = false;
                    this.flash(`Added "${r.name}" to Week ${this.quickPickModal.week} Day ${this.quickPickModal.day} (${this.quickPickModal.slot}).`);
                }
            } catch (e) {
                this.flash(e.response?.data?.message || "Could not add recipe.", true);
            } finally {
                this.busy = false;
            }
        },
        defaultTargets(slot = "Lunch", pref = "Non-Veg", goalType = "high_protein") {
            const isDinner = String(slot).toLowerCase() === "dinner";
            const isVeg = String(pref).toLowerCase() === "veg";
            if (goalType === "weight_loss") {
                if (isDinner) {
                    return isVeg
                        ? { calories_kcal: 360, protein_g: 24, carbs_g: 32, fat_g: 11, fiber_g: 12, iron_mg: 6.0, calcium_mg: 220, vitamin_c_mg: 35, magnesium_mg: 115 }
                        : { calories_kcal: 380, protein_g: 34, carbs_g: 26, fat_g: 11, fiber_g: 11, iron_mg: 5.5, calcium_mg: 200, vitamin_c_mg: 32, magnesium_mg: 110 };
                }
                return isVeg
                    ? { calories_kcal: 420, protein_g: 28, carbs_g: 40, fat_g: 12, fiber_g: 13, iron_mg: 6.5, calcium_mg: 240, vitamin_c_mg: 38, magnesium_mg: 125 }
                    : { calories_kcal: 440, protein_g: 38, carbs_g: 34, fat_g: 12, fiber_g: 11, iron_mg: 6.0, calcium_mg: 210, vitamin_c_mg: 34, magnesium_mg: 120 };
            }
            if (goalType === "weight_gain") {
                if (isDinner) {
                    return isVeg
                        ? { calories_kcal: 650, protein_g: 34, carbs_g: 80, fat_g: 20, fiber_g: 12, iron_mg: 7.0, calcium_mg: 280, vitamin_c_mg: 30, magnesium_mg: 140 }
                        : { calories_kcal: 680, protein_g: 44, carbs_g: 76, fat_g: 22, fiber_g: 11, iron_mg: 6.5, calcium_mg: 250, vitamin_c_mg: 30, magnesium_mg: 135 };
                }
                return isVeg
                    ? { calories_kcal: 740, protein_g: 38, carbs_g: 92, fat_g: 22, fiber_g: 13, iron_mg: 7.5, calcium_mg: 300, vitamin_c_mg: 35, magnesium_mg: 150 }
                    : { calories_kcal: 780, protein_g: 50, carbs_g: 88, fat_g: 24, fiber_g: 12, iron_mg: 7.0, calcium_mg: 260, vitamin_c_mg: 32, magnesium_mg: 145 };
            }
            if (goalType === "eating_healthy") {
                if (isDinner) {
                    return isVeg
                        ? { calories_kcal: 430, protein_g: 24, carbs_g: 48, fat_g: 13, fiber_g: 13, iron_mg: 7.0, calcium_mg: 250, vitamin_c_mg: 38, magnesium_mg: 130 }
                        : { calories_kcal: 460, protein_g: 32, carbs_g: 46, fat_g: 14, fiber_g: 12, iron_mg: 6.5, calcium_mg: 230, vitamin_c_mg: 36, magnesium_mg: 125 };
                }
                return isVeg
                    ? { calories_kcal: 510, protein_g: 28, carbs_g: 58, fat_g: 15, fiber_g: 14, iron_mg: 7.5, calcium_mg: 260, vitamin_c_mg: 40, magnesium_mg: 140 }
                    : { calories_kcal: 540, protein_g: 36, carbs_g: 54, fat_g: 16, fiber_g: 13, iron_mg: 7.0, calcium_mg: 240, vitamin_c_mg: 38, magnesium_mg: 135 };
            }
            if (isDinner) {
                return isVeg
                    ? { calories_kcal: 460, protein_g: 25, carbs_g: 55, fat_g: 14, fiber_g: 11, iron_mg: 6.0, calcium_mg: 220, vitamin_c_mg: 30, magnesium_mg: 110 }
                    : { calories_kcal: 500, protein_g: 36, carbs_g: 50, fat_g: 15, fiber_g: 10, iron_mg: 5.5, calcium_mg: 200, vitamin_c_mg: 28, magnesium_mg: 105 };
            }
            return isVeg
                ? { calories_kcal: 550, protein_g: 30, carbs_g: 65, fat_g: 16, fiber_g: 12, iron_mg: 6.5, calcium_mg: 240, vitamin_c_mg: 35, magnesium_mg: 125 }
                : { calories_kcal: 600, protein_g: 42, carbs_g: 60, fat_g: 18, fiber_g: 10, iron_mg: 6.0, calcium_mg: 210, vitamin_c_mg: 30, magnesium_mg: 115 };
        },
        slotTargets(slotObj, slot = "Lunch", pref = "Non-Veg", goalType = "high_protein") {
            const base = this.defaultTargets(slot, pref, goalType || this.menuBoardGoal);
            const saved = slotObj?.target_nutrition;
            return saved && typeof saved === "object" ? { ...base, ...saved } : base;
        },
        targetPct(actual, target) {
            const t = Number(target || 0);
            if (t <= 0) return 0;
            return Math.round((Number(actual || 0) / t) * 100);
        },
        targetBarColor(actual, target) {
            const pct = this.targetPct(actual, target);
            if (pct > 110) return "bg-rose-500";
            if (pct >= 85) return "bg-emerald-500";
            return "bg-primary";
        },
        slotMacroRows(slotObj, slot, pref, goalType = "high_protein") {
            const t = this.slotTargets(slotObj, slot, pref, goalType);
            return [
                { key: "calories_kcal", donutKey: "cal", label: "Calories", unit: "", actual: Number(slotObj?.calories_kcal || 0), target: Number(t.calories_kcal || 600) },
                { key: "protein_g", donutKey: "pro", label: "Protein", unit: "g", actual: Number(slotObj?.protein_g || 0), target: Number(t.protein_g || 40) },
                { key: "carbs_g", donutKey: "carb", label: "Carbs", unit: "g", actual: Number(slotObj?.carbs_g || 0), target: Number(t.carbs_g || 55) },
                { key: "fat_g", donutKey: "fat", label: "Fats", unit: "g", actual: Number(slotObj?.fat_g || 0), target: Number(t.fat_g || 18) },
                { key: "fiber_g", donutKey: "fib", label: "Fiber", unit: "g", actual: Number(slotObj?.fiber_g || 0), target: Number(t.fiber_g || 10) },
            ];
        },
        slotMicroRows(slotObj, slot, pref, goalType = "high_protein") {
            const t = this.slotTargets(slotObj, slot, pref, goalType);
            const m = slotObj?.micronutrients || {};
            return [
                { key: "iron_mg", label: "Iron", unit: "mg", actual: Number(m.iron_mg || 0), target: Number(t.iron_mg || 6) },
                { key: "calcium_mg", label: "Calcium", unit: "mg", actual: Number(m.calcium_mg || 0), target: Number(t.calcium_mg || 210) },
                { key: "vitamin_c_mg", label: "Vit C", unit: "mg", actual: Number(m.vitamin_c_mg || 0), target: Number(t.vitamin_c_mg || 30) },
                { key: "magnesium_mg", label: "Mg", unit: "mg", actual: Number(m.magnesium_mg || 0), target: Number(t.magnesium_mg || 115) },
            ];
        },
        openTargetModal(dayNum, slot, slotObj) {
            const t = this.slotTargets(slotObj, slot, this.menuBoardPref, this.menuBoardGoal);
            this.targetModal = {
                open: true,
                mode: "week",
                deliveryId: null,
                deliveryDate: "",
                week: this.selectedWeek,
                day: dayNum,
                slot,
                pref: this.menuBoardPref,
                applyToWeek: false,
                form: { ...t },
            };
        },
        openTargetModalForDelivery(d) {
            const pref = d.meal_preference || this.plannerModal.sub?.meal_preference || "Non-Veg";
            const t = this.slotTargets(d, d.meal_slot, pref, this.subscriberGoalType(this.plannerModal.sub));
            this.targetModal = {
                open: true,
                mode: "subscriber",
                deliveryId: d.id,
                deliveryDate: d.delivery_date,
                week: 1,
                day: 1,
                slot: d.meal_slot,
                pref,
                applyToWeek: false,
                form: { ...t },
            };
        },
        upsertLocalWeekSlot(updatedRow) {
            if (!updatedRow) return;
            const rowGoal = String(updatedRow.goal_type || "high_protein");
            const idx = this.rotatingMenu.findIndex(
                (m) =>
                    Number(m.week_number) === Number(updatedRow.week_number) &&
                    Number(m.day_of_week) === Number(updatedRow.day_of_week) &&
                    m.meal_slot === updatedRow.meal_slot &&
                    m.meal_preference === updatedRow.meal_preference &&
                    String(m.goal_type || "high_protein") === rowGoal
            );
            if (idx >= 0) {
                this.rotatingMenu.splice(idx, 1, updatedRow);
            } else {
                this.rotatingMenu.push(updatedRow);
            }
        },
        async saveSlotTargets() {
            this.busy = true;
            try {
                if (this.targetModal.mode === "subscriber" && this.targetModal.deliveryId && this.plannerModal.sub) {
                    await axios.post(`admin/meal-subscriptions/${this.plannerModal.sub.id}/planner/customize`, {
                        delivery_id: this.targetModal.deliveryId,
                        target_nutrition: this.targetModal.form,
                    });
                    this.targetModal.open = false;
                    this.flash(`Saved nutrition targets for ${this.targetModal.deliveryDate} (${this.targetModal.slot}).`);
                    await this.openAdminPlanner(this.plannerModal.sub);
                } else {
                    const res = await axios.post("admin/meal-subscriptions/rotating-menu/plan-slot", {
                        week_number: this.targetModal.week,
                        day_of_week: this.targetModal.day,
                        meal_slot: this.targetModal.slot,
                        meal_preference: this.targetModal.pref,
                        goal_type: this.menuBoardGoal,
                        action: "set_targets",
                        target_nutrition: this.targetModal.form,
                        apply_to_week: this.targetModal.applyToWeek,
                    });
                    this.targetModal.open = false;
                    if (this.targetModal.applyToWeek) {
                        await this.loadRotatingMenu();
                        this.flash(`Updated ${this.targetModal.slot} nutrition targets for all days in Week ${this.targetModal.week}.`);
                    } else {
                        this.upsertLocalWeekSlot(res.data?.data);
                        this.flash(`Saved nutrition targets for Week ${this.targetModal.week} Day ${this.targetModal.day} (${this.targetModal.slot}).`);
                    }
                }
            } catch (e) {
                this.flash(e.response?.data?.message || "Failed to save nutrition targets.", true);
            } finally {
                this.busy = false;
            }
        },
        resolveRecipeCategoryId() {
            const cats = this.$store.getters["itemCategory/lists"] || [];
            const found = cats.find((c) => c.slug === "fitpanther-individual-recipes") || cats[0];
            return found?.id || this.recipes[0]?.item_category_id || null;
        },
        onWeekDragEnter(key) {
            if (this.dragOverWeekKey !== key) {
                this.dragOverWeekKey = key;
            }
        },
        onWeekDragLeave(e, key) {
            if (!e?.currentTarget?.contains(e.relatedTarget) && this.dragOverWeekKey === key) {
                this.dragOverWeekKey = null;
            }
        },
        parseBasePortion(ri) {
            if (ri?.base_amount && ri?.base_unit) {
                return { amount: Number(ri.base_amount), unit: String(ri.base_unit), hasNumeric: true };
            }
            const raw = String(ri?.serving_size || "").trim();
            const m = raw.match(/^(\d+(?:\.\d+)?)\s*([a-zA-Z%]+.*)?$/);
            if (m) {
                const amt = Number(m[1]);
                const unit = (m[2] || "g").trim();
                if (amt > 0) return { amount: amt, unit, hasNumeric: true };
            }
            return { amount: 1, unit: "×", hasNumeric: false };
        },
        effectivePortionInputValue(ri) {
            const qty = Number(ri?.qty || 1);
            const base = this.parseBasePortion(ri);
            if (base.hasNumeric) {
                const val = Math.round(base.amount * qty * 10) / 10;
                return Number.isInteger(val) ? val : val;
            }
            return Math.round(qty * 100) / 100;
        },
        portionUnitSuffix(ri) {
            const base = this.parseBasePortion(ri);
            return base.hasNumeric ? base.unit : "×";
        },
        async adjustSlotPortion(dayNum, slot, ri, deltaMultiplier) {
            const nextQty = Math.round((Number(ri.qty || 1) + deltaMultiplier) * 100) / 100;
            this.busy = true;
            try {
                const res = await axios.post("admin/meal-subscriptions/rotating-menu/plan-slot", {
                    week_number: this.selectedWeek,
                    day_of_week: dayNum,
                    meal_slot: slot,
                    meal_preference: this.menuBoardPref,
                    goal_type: this.menuBoardGoal,
                    action: nextQty <= 0.05 ? "remove_recipe" : "set_qty",
                    item_id: ri.item_id,
                    qty: nextQty,
                });
                this.upsertLocalWeekSlot(res.data?.data);
            } catch (e) {
                this.flash(e.response?.data?.message || "Could not update recipe portion.", true);
            } finally {
                this.busy = false;
            }
        },
        async setSlotPortionExact(dayNum, slot, ri, rawValue) {
            const num = Number(rawValue);
            if (Number.isNaN(num)) return;
            const base = this.parseBasePortion(ri);
            const nextQty = base.hasNumeric
                ? Math.round((num / base.amount) * 100) / 100
                : Math.round(num * 100) / 100;
            this.busy = true;
            try {
                const res = await axios.post("admin/meal-subscriptions/rotating-menu/plan-slot", {
                    week_number: this.selectedWeek,
                    day_of_week: dayNum,
                    meal_slot: slot,
                    meal_preference: this.menuBoardPref,
                    goal_type: this.menuBoardGoal,
                    action: nextQty <= 0.05 ? "remove_recipe" : "set_qty",
                    item_id: ri.item_id,
                    qty: nextQty,
                });
                this.upsertLocalWeekSlot(res.data?.data);
                this.flash(`Updated ${ri.name} portion to ${num}${base.hasNumeric ? base.unit : '×'} & recalculated targets.`);
            } catch (e) {
                this.flash(e.response?.data?.message || "Could not set recipe portion.", true);
            } finally {
                this.busy = false;
            }
        },
        openCreateRecipeModal() {
            this.$store.dispatch("item/reset").catch(() => {});
            this.itemDrawerProps.form = {
                name: "",
                price: 120,
                cost_price: 55,
                description: "",
                caution: "Gluten-Free",
                calories_kcal: 220,
                protein_g: 25,
                carbs_g: 12,
                fat_g: 8,
                fiber_g: 2,
                is_recipe: true,
                recipe_role: "protein",
                serving_size: "150g",
                micronutrients: this.defaultMicros(),
                is_featured: 10,
                item_type: this.menuBoardPref === "Veg" ? 5 : 10,
                item_category_id: this.resolveRecipeCategoryId(),
                tax_id: null,
                status: 5,
            };
            appService.sideDrawerShow("sidebar");
        },
        openEditRecipeModal(recipe) {
            this.$store.dispatch("item/edit", recipe.id);
            this.itemDrawerProps.form = {
                name: recipe.name,
                price: Number(recipe.price || 100),
                cost_price: recipe.cost_price !== undefined && recipe.cost_price !== null ? Number(recipe.cost_price) : null,
                description: recipe.description || "",
                caution: recipe.caution || "",
                calories_kcal: recipe.calories_kcal ?? 0,
                protein_g: recipe.protein_g ?? 0,
                carbs_g: recipe.carbs_g ?? 0,
                fat_g: recipe.fat_g ?? 0,
                fiber_g: recipe.fiber_g ?? 0,
                is_recipe: true,
                recipe_role: recipe.recipe_role || "protein",
                serving_size: recipe.serving_size || "1 portion",
                micronutrients: {
                    iron_mg: recipe.micronutrients?.iron_mg ?? null,
                    calcium_mg: recipe.micronutrients?.calcium_mg ?? null,
                    potassium_mg: recipe.micronutrients?.potassium_mg ?? null,
                    sodium_mg: recipe.micronutrients?.sodium_mg ?? null,
                    magnesium_mg: recipe.micronutrients?.magnesium_mg ?? null,
                    zinc_mg: recipe.micronutrients?.zinc_mg ?? null,
                    vitamin_c_mg: recipe.micronutrients?.vitamin_c_mg ?? null,
                    vitamin_d_iu: recipe.micronutrients?.vitamin_d_iu ?? null,
                    vitamin_b12_mcg: recipe.micronutrients?.vitamin_b12_mcg ?? null,
                },
                is_featured: recipe.is_featured || 10,
                item_type: Number(recipe.item_type) === 5 ? 5 : 10,
                item_category_id: recipe.item_category_id || this.resolveRecipeCategoryId(),
                tax_id: recipe.tax_id || null,
                status: recipe.status || 5,
            };
            appService.sideDrawerShow("sidebar");
        },
        async onUnifiedItemSaved() {
            await this.loadRotatingMenu();
            this.flash("Saved item & synced individual recipe library + weekly planner.");
        },
        async adjustSlotRecipeQty(dayNum, slot, ri, delta) {
            const nextQty = Number(ri.qty || 1) + delta;
            this.busy = true;
            try {
                const res = await axios.post("admin/meal-subscriptions/rotating-menu/plan-slot", {
                    week_number: this.selectedWeek,
                    day_of_week: dayNum,
                    meal_slot: slot,
                    meal_preference: this.menuBoardPref,
                    goal_type: this.menuBoardGoal,
                    action: nextQty <= 0 ? "remove_recipe" : "set_qty",
                    item_id: ri.item_id,
                    qty: nextQty,
                });
                this.upsertLocalWeekSlot(res.data?.data);
            } catch (e) {
                this.flash(e.response?.data?.message || "Could not update recipe quantity.", true);
            } finally {
                this.busy = false;
            }
        },
        async removeSlotRecipe(dayNum, slot, ri) {
            this.busy = true;
            try {
                const res = await axios.post("admin/meal-subscriptions/rotating-menu/plan-slot", {
                    week_number: this.selectedWeek,
                    day_of_week: dayNum,
                    meal_slot: slot,
                    meal_preference: this.menuBoardPref,
                    goal_type: this.menuBoardGoal,
                    action: "remove_recipe",
                    item_id: ri.item_id,
                });
                this.upsertLocalWeekSlot(res.data?.data);
                this.flash(`Removed "${ri.name}" and updated target progress.`);
            } catch (e) {
                this.flash(e.response?.data?.message || "Could not remove recipe.", true);
            } finally {
                this.busy = false;
            }
        },
        onSubDragLeave(e, id) {
            if (!e?.currentTarget?.contains(e.relatedTarget) && this.dragOverSubscriberDeliveryId === id) {
                this.dragOverSubscriberDeliveryId = null;
            }
        },
        async adjustSubscriberRecipeQty(delivery, ri, delta) {
            const nextQty = Math.round((Number(ri.qty || 1) + delta) * 100) / 100;
            this.busy = true;
            try {
                await axios.post(`admin/meal-subscriptions/${this.plannerModal.sub.id}/planner/customize`, {
                    delivery_id: delivery.id,
                    action: nextQty <= 0.05 ? "remove_recipe" : "set_qty",
                    item_id: ri.item_id,
                    qty: nextQty,
                    customization_notes: delivery._editNotes || "",
                });
                await this.openAdminPlanner(this.plannerModal.sub);
                await this.loadKitchenSheet();
            } catch (e) {
                this.flash(e.response?.data?.message || "Failed to adjust recipe.", true);
            } finally {
                this.busy = false;
            }
        },
        async setSubPortionExact(delivery, ri, rawValue) {
            const num = Number(rawValue);
            if (Number.isNaN(num)) return;
            const base = this.parseBasePortion(ri);
            const nextQty = base.hasNumeric
                ? Math.round((num / base.amount) * 100) / 100
                : Math.round(num * 100) / 100;
            this.busy = true;
            try {
                await axios.post(`admin/meal-subscriptions/${this.plannerModal.sub.id}/planner/customize`, {
                    delivery_id: delivery.id,
                    action: nextQty <= 0.05 ? "remove_recipe" : "set_qty",
                    item_id: ri.item_id,
                    qty: nextQty,
                    customization_notes: delivery._editNotes || "",
                });
                await this.openAdminPlanner(this.plannerModal.sub);
                await this.loadKitchenSheet();
            } catch (e) {
                this.flash(e.response?.data?.message || "Failed to set portion size.", true);
            } finally {
                this.busy = false;
            }
        },
        async removeSubscriberRecipe(delivery, ri) {
            this.busy = true;
            try {
                await axios.post(`admin/meal-subscriptions/${this.plannerModal.sub.id}/planner/customize`, {
                    delivery_id: delivery.id,
                    action: "remove_recipe",
                    item_id: ri.item_id,
                    customization_notes: delivery._editNotes || "",
                });
                this.flash(`Removed "${ri.name}" from delivery box.`);
                await this.openAdminPlanner(this.plannerModal.sub);
                await this.loadKitchenSheet();
            } catch (e) {
                this.flash(e.response?.data?.message || "Cannot remove last recipe.", true);
            } finally {
                this.busy = false;
            }
        },
        async dropOnWeekSlot(dayNum, slot) {
            const dish = this.adminDraggedDish;
            this.dragOverWeekKey = null;
            this.adminDraggedDish = null;
            if (!dish) return;
            this.busy = true;
            try {
                const res = await axios.post("admin/meal-subscriptions/rotating-menu/plan-slot", {
                    week_number: this.selectedWeek,
                    day_of_week: dayNum,
                    meal_slot: slot,
                    meal_preference: this.menuBoardPref,
                    goal_type: this.menuBoardGoal,
                    action: "add_recipe",
                    item_id: dish.id,
                });
                this.upsertLocalWeekSlot(res.data?.data);
                this.flash(`Added "${dish.name}" to Week ${this.selectedWeek} Day ${dayNum} (${slot}) & updated target progress.`);
            } catch (e) {
                this.flash(e.response?.data?.message || "Could not add recipe to slot.", true);
            } finally {
                this.busy = false;
            }
        },
        async dropOnSubscriberDelivery(delivery) {
            const dish = this.adminDraggedDish;
            this.dragOverSubscriberDeliveryId = null;
            this.adminDraggedDish = null;
            if (!dish || !this.plannerModal.sub) return;
            this.busy = true;
            try {
                await axios.post(`admin/meal-subscriptions/${this.plannerModal.sub.id}/planner/customize`, {
                    delivery_id: delivery.id,
                    action: "add_recipe",
                    item_id: dish.id,
                    customization_notes: delivery._editNotes || "",
                });
                this.flash(`Added "${dish.name}" to ${delivery.delivery_date} ${delivery.meal_slot}.`);
                await this.openAdminPlanner(this.plannerModal.sub);
                await this.loadKitchenSheet();
            } catch (e) {
                this.flash(e.response?.data?.message || "Failed to add recipe to delivery.", true);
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
            const [menuRes, recRes] = await Promise.all([
                axios.get("admin/meal-subscriptions/rotating-menu"),
                axios.get("admin/meal-subscriptions/recipes").catch(() => null),
            ]);
            this.rotatingMenu = menuRes.data.data || [];
            if (recRes?.data?.data) {
                this.recipes = recRes.data.data;
            }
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
            this.inlineOptionAdd = { field: null, targetModal: null, value: "", saving: false };
            this.inlinePlanAdd = { open: false, targetModal: null, name: "", days: 7, rate_per_meal: 220, saving: false };
            const isTwoMeals = Number(sub.meals_per_day) === 2 || sub.meal_slot === "Lunch & Dinner";
            this.overrideModal = {
                open: true,
                sub,
                form: {
                    is_trial: !!sub.is_trial,
                    plan_code: sub.plan_code || "trial",
                    age: sub.health_profile?.age ?? "",
                    gender: sub.health_profile?.gender || "MALE",
                    height_weight_raw: sub.health_profile?.height_weight_raw || "",
                    meal_preference: sub.meal_preference || "Non-Veg",
                    meals_per_day: isTwoMeals ? "2 Meal/Day" : "1 Meal/Day",
                    meal_slot: isTwoMeals ? "Lunch & Dinner" : (sub.meal_slot || "Lunch"),
                    start_date: sub.start_date || new Date().toISOString().slice(0, 10),
                    delivery_address: sub.delivery_address || "",
                    fitness_goal: sub.health_profile?.fitness_goal || "Hitting my daily protein requirement",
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
        serializePlansEditor() {
            return (this.plansEditor || []).map((p) => ({
                code: String(p.code || "custom").trim(),
                name: String(p.name || "Custom Plan").trim(),
                subtitle: p.subtitle || "",
                badge: p.badge || "",
                is_trial: !!p.is_trial,
                enabled: p.enabled !== false,
                days: Math.max(1, Number(p.days || 7)),
                min_days: Math.max(1, Number(p.min_days || 1)),
                max_days: Math.max(Number(p.min_days || 1), Number(p.max_days || 90)),
                rate_per_meal: Number(p.rate_per_meal || 220),
                veg_rate_per_meal: p.veg_rate_per_meal !== null && p.veg_rate_per_meal !== "" && p.veg_rate_per_meal !== undefined ? Number(p.veg_rate_per_meal) : null,
                two_meal_discount_percent: Math.max(0, Math.min(50, Number(p.two_meal_discount_percent || 0))),
                allowed_slots: p.allowed_slots || "all",
                default_goal_type: p.default_goal_type || "",
                features: String(p._featuresText || "")
                    .split(",")
                    .map((s) => s.trim())
                    .filter(Boolean),
            }));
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
                fd.append("custom_plans_json", JSON.stringify(this.serializePlansEditor()));
                fd.append("custom_options_json", JSON.stringify(this.formOptions));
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
                const deliveries = (full.daily_deliveries || []).map((d) => ({
                    ...d,
                    _editMenuId: d.rotating_menu_id || (this.uniquePlannerDishes[0]?.id ?? null),
                    _editNotes: d.customization_notes || "",
                }));
                this.plannerModal = {
                    open: true,
                    sub: full,
                    deliveries,
                };
                if (deliveries.length && !Object.keys(this.subExpandedDays || {}).some((k) => this.subExpandedDays[k])) {
                    this.subExpandedDays = { [deliveries[0].delivery_date]: true };
                }
            } finally {
                this.busy = false;
            }
        },
        async saveAdminPlannerRow(delivery) {
            this.busy = true;
            try {
                await axios.post(`admin/meal-subscriptions/${this.plannerModal.sub.id}/planner/customize`, {
                    delivery_id: delivery.id,
                    customization_notes: delivery._editNotes,
                });
                this.flash(`Updated ${delivery.delivery_date} ${delivery.meal_slot} prep note.`);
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

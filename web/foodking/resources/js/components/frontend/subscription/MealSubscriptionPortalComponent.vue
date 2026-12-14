<template>
    <section class="bg-[#F5F0FF] min-h-screen">
        <!-- FITPANTHER TOP PROMO BAR -->
        <div class="bg-white border-b border-purple-100 py-2 px-4 text-center text-xs font-medium text-[#1A0B2E]">
            <span>✨ {{ settings.promo_banner_text || "Get 15% off your first order! Use code:" }}</span>
            <button
                type="button"
                @click="applyDefaultPromo"
                class="ml-2 px-2.5 py-0.5 rounded font-bold bg-[#FACC15] text-[#1A0B2E] hover:opacity-90">
                {{ settings.promo_code || "PURPLE15" }}
            </button>
        </div>

        <div class="container py-8 space-y-8">
            <!-- HEADER & TABS -->
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-[#EDE9FE] text-[#5B21B6] mb-2">
                        Fit Panther • {{ isPublicForm ? 'Public Customer Details Form' : 'We are your Health Partner' }}
                    </span>
                    <h1 class="text-2xl md:text-3xl font-bold text-[#1A0B2E]">
                        {{ isPublicForm ? 'Customer Details & Meal Plan Onboarding Form' : 'Healthy Meal Plans, Calculator & Customer Portal' }}
                    </h1>
                    <p class="text-sm text-paragraph mt-1">
                        Lunch skip cutoff: <b>{{ settings.lunch_cutoff_time || "09:30:00" }}</b> • Dinner skip cutoff: <b>{{ settings.dinner_cutoff_time || "16:00:00" }}</b> • Radius: <b>{{ settings.delivery_radius_km || 20 }} km</b>
                    </p>
                </div>
                <div v-if="isPublicForm" class="flex flex-wrap gap-2">
                    <router-link :to="{ name: 'frontend.mealPlans' }"
                        class="px-4 py-2 rounded-full text-xs font-semibold bg-white text-[#5B21B6] border border-purple-200 hover:bg-purple-50 transition">
                        Open Price Calculator &amp; Customer Portal →
                    </router-link>
                </div>
                <div v-else class="flex flex-wrap gap-2">
                    <button v-for="t in portalTabs" :key="t.key" @click="tab = t.key"
                        :class="tab === t.key ? 'bg-[#5B21B6] text-white shadow-sm' : 'bg-white text-[#1A0B2E] border border-purple-200'"
                        class="px-4 py-2 rounded-full text-xs font-semibold transition">
                        {{ t.label }}
                    </button>
                </div>
            </div>

            <div v-if="notice" class="p-3.5 rounded-xl text-sm font-medium"
                :class="noticeError ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'">
                {{ notice }}
            </div>

            <div v-if="submittedLead" class="p-4 rounded-2xl bg-white border-2 border-emerald-300 shadow-xs flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="text-xs font-bold uppercase text-emerald-700">Registration #{{ submittedLead.id }} Received</div>
                    <div class="text-sm font-bold text-[#1A0B2E] mt-0.5">
                        {{ submittedLead.plan_code }} • {{ submittedLead.meal_preference }} • {{ submittedLead.meal_slot }} • {{ submittedLead.duration_days }} Days (₹{{ Number(submittedLead.total_amount || 0).toLocaleString('en-IN') }})
                    </div>
                    <div class="text-xs text-paragraph mt-0.5">
                        Starts: <b>{{ submittedLead.start_date }}</b> • Status: <b class="uppercase">{{ submittedLead.status }}</b>
                    </div>
                </div>
                <router-link :to="{ name: 'frontend.mealPlans' }" class="px-4 py-2 rounded-full text-xs font-bold bg-[#5B21B6] text-white">
                    Go to Customer Portal
                </router-link>
            </div>

            <!-- TAB 1: FITPANTHER INTERACTIVE PRICE CALCULATOR + ONBOARDING -->
            <div v-if="tab === 'onboard' || isPublicForm" class="space-y-8">
                <!-- COMPACT PUBLIC FORM PLAN BAR WHEN ON /subscription-form -->
                <div v-if="isPublicForm" class="rounded-2xl p-5 md:p-6 text-white shadow-lg"
                    style="background: linear-gradient(135deg, #2A0845 0%, #3B0764 55%, #43126B 100%);">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-center">
                        <div class="lg:col-span-9 space-y-2.5">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-purple-200">
                                Select Subscription Plan
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5">
                                <button v-for="(p, pIdx) in displayPlans" :key="`${p.code}-${pIdx}`" type="button"
                                    @click="selectCalculatorPlan(p)"
                                    :class="selectedPlanCode === p.code
                                        ? 'bg-[#FACC15] text-[#1A0B2E] border-[#FACC15] shadow-md ring-2 ring-[#FACC15]/40'
                                        : 'bg-white/10 text-white border-purple-300/25 hover:bg-white/15 hover:border-purple-200/50'"
                                    class="text-left px-3.5 py-2.5 rounded-xl border transition-[background-color,border-color,color,box-shadow] duration-200 ease-out flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold truncate">{{ p.name }}</div>
                                        <div class="text-[11px] font-medium"
                                            :class="selectedPlanCode === p.code ? 'text-[#3B0764]' : 'text-purple-200'">
                                            {{ p.days }}d • ₹{{ p.rate_per_meal }}/meal
                                        </div>
                                    </div>
                                    <span class="w-4 h-4 rounded-full border flex items-center justify-center shrink-0 text-[10px] font-bold transition-colors duration-200"
                                        :class="selectedPlanCode === p.code ? 'bg-[#1A0B2E] text-[#FACC15] border-[#1A0B2E]' : 'border-purple-300/40 text-transparent'">
                                        ✓
                                    </span>
                                </button>
                            </div>
                        </div>
                        <div class="lg:col-span-3 rounded-xl bg-white/10 border border-purple-300/25 p-4 text-left lg:text-right">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-purple-200">
                                {{ activePlan?.name || "Selected Plan" }} • {{ totalMealsCount }} Meals
                            </div>
                            <div class="text-3xl font-extrabold text-[#FACC15] mt-1 tabular-nums">
                                ₹{{ finalTotalAmount.toLocaleString('en-IN') }}
                            </div>
                            <div class="text-[11px] text-purple-200 mt-0.5">
                                ₹{{ activeRatePerMeal }}/meal • {{ form.meals_per_day }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- INTERACTIVE FITPANTHER PRICE CALCULATOR -->
                <div v-else class="rounded-3xl p-6 md:p-8 text-white shadow-xl"
                    style="background: linear-gradient(135deg, #2A0845 0%, #3B0764 55%, #43126B 100%);">
                    <div class="text-center max-w-2xl mx-auto mb-7">
                        <div class="text-[11px] font-bold tracking-[0.18em] text-[#FACC15] uppercase">
                            Interactive Calculator
                        </div>
                        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight mt-1">
                            FITPANTHER PRICE CALCULATOR
                        </h2>
                        <p class="text-xs md:text-sm text-purple-200 mt-1">
                            Configure your meal count and subscription duration to calculate your exact cost and savings instantly.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        <!-- LEFT CONTROLS -->
                        <div class="lg:col-span-7 space-y-6">
                            <!-- 1. SUBSCRIPTION FORMAT -->
                            <div>
                                <div class="text-xs font-bold uppercase tracking-wider text-purple-100 mb-3">
                                    1. Select Subscription Format
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <button
                                        v-for="(p, pIdx) in displayPlans"
                                        :key="`${p.code}-${pIdx}`"
                                        type="button"
                                        @click="selectCalculatorPlan(p)"
                                        :class="selectedPlanCode === p.code
                                            ? 'border-[#FACC15] bg-white/15 ring-1 ring-[#FACC15]'
                                            : 'border-purple-400/35 bg-white/5 hover:bg-white/10'"
                                        class="text-left p-4 rounded-2xl border transition-[background-color,border-color,box-shadow] duration-200 ease-out relative">
                                        <span v-if="p.badge"
                                            class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold mb-1.5 bg-[#FACC15] text-[#1A0B2E]">
                                            {{ p.badge }}
                                        </span>
                                        <div class="text-xs font-extrabold uppercase text-white">
                                            {{ p.name }}
                                        </div>
                                        <div class="text-base font-extrabold text-[#FACC15] mt-1">
                                            ₹{{ p.rate_per_meal }}/meal
                                            <span v-if="p.veg_rate_per_meal" class="text-[11px] font-semibold text-emerald-300 ml-1">
                                                (Veg ₹{{ p.veg_rate_per_meal }})
                                            </span>
                                        </div>
                                        <div class="text-[11px] text-purple-200 mt-0.5">
                                            {{ p.days }}d • range {{ p.min_days || 1 }}–{{ p.max_days || 90 }}d
                                        </div>
                                        <div v-if="Number(p.two_meal_discount_percent || 0) > 0" class="text-[10px] text-emerald-300 font-bold mt-0.5">
                                            +{{ p.two_meal_discount_percent }}% off 2 meals/day
                                        </div>
                                    </button>
                                </div>
                            </div>

                            <!-- 2. MEALS PER DAY -->
                            <div>
                                <div class="text-xs font-bold uppercase tracking-wider text-purple-100 mb-3">
                                    2. Meals Per Day
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <button
                                        type="button"
                                        @click="setMealsPerDay('1 Meal/Day')"
                                        :class="form.meals_per_day === '1 Meal/Day'
                                            ? 'border-[#FACC15] bg-white/15 ring-1 ring-[#FACC15]'
                                            : 'border-purple-400/35 bg-white/5 hover:bg-white/10'"
                                        class="text-left p-4 rounded-2xl border transition-[background-color,border-color,box-shadow] duration-200 ease-out">
                                        <div class="text-xs font-extrabold uppercase text-white">1 Meal / Day</div>
                                        <div class="text-[11px] text-purple-200 mt-0.5">Lunch OR Dinner</div>
                                    </button>
                                    <button
                                        type="button"
                                        @click="setMealsPerDay('2 Meal/Day')"
                                        :class="form.meals_per_day === '2 Meal/Day'
                                            ? 'border-[#FACC15] bg-white/15 ring-1 ring-[#FACC15]'
                                            : 'border-purple-400/35 bg-white/5 hover:bg-white/10'"
                                        class="text-left p-4 rounded-2xl border transition-[background-color,border-color,box-shadow] duration-200 ease-out">
                                        <div class="text-xs font-extrabold uppercase text-white">2 Meals / Day</div>
                                        <div class="text-[11px] text-purple-200 mt-0.5">Lunch AND Dinner</div>
                                    </button>
                                </div>
                            </div>

                            <!-- 3. SUBSCRIPTION DAYS SLIDER -->
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <div class="text-xs font-bold uppercase tracking-wider text-purple-100">
                                        3. Subscription Days: <span class="text-[#FACC15]">{{ form.duration_days }} Days</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" @click="stepDays(-1)"
                                            class="w-7 h-7 rounded-lg bg-white/15 hover:bg-white/25 font-bold text-sm">-</button>
                                        <button type="button" @click="stepDays(1)"
                                            class="w-7 h-7 rounded-lg bg-white/15 hover:bg-white/25 font-bold text-sm">+</button>
                                    </div>
                                </div>
                                <input
                                    v-model.number="form.duration_days"
                                    type="range"
                                    :min="sliderMin"
                                    :max="sliderMax"
                                    class="w-full accent-[#FACC15] cursor-pointer" />
                                <div class="flex justify-between text-[11px] text-purple-200 mt-1">
                                    <span>{{ sliderMin }} Days</span>
                                    <div class="flex gap-2">
                                        <button v-for="q in quickDayPresets" :key="q" type="button"
                                            @click="setDays(q)"
                                            :class="Number(form.duration_days) === q ? 'bg-[#FACC15] text-[#1A0B2E]' : 'bg-white/10 text-purple-100'"
                                            class="px-2 py-0.5 rounded font-bold">
                                            {{ q }}d
                                        </button>
                                    </div>
                                    <span>{{ sliderMax }} Days</span>
                                </div>
                            </div>
                        </div>

                        <!-- RIGHT COST BREAKDOWN CARD -->
                        <div class="lg:col-span-5 rounded-2xl p-5 bg-white/10 border border-purple-300/20 space-y-4">
                            <div class="text-xs font-extrabold uppercase tracking-wider text-[#FACC15]">
                                Cost Breakdown
                            </div>
                            <div class="space-y-2.5 text-xs">
                                <div class="flex justify-between border-b border-white/10 pb-2">
                                    <span class="text-purple-200">SELECTED PLAN</span>
                                    <span class="font-bold text-[#FACC15] uppercase">{{ activePlan?.name || "Custom Plan" }}</span>
                                </div>
                                <div class="flex justify-between border-b border-white/10 pb-2">
                                    <span class="text-purple-200">RATE PER MEAL</span>
                                    <span class="font-bold text-[#FACC15]">₹{{ activeRatePerMeal }}</span>
                                </div>
                                <div class="flex justify-between border-b border-white/10 pb-2">
                                    <span class="text-purple-200">TOTAL MEALS COUNT</span>
                                    <span class="font-bold text-[#FACC15]">{{ totalMealsCount }} MEALS</span>
                                </div>
                                <div class="flex justify-between border-b border-white/10 pb-2 items-center">
                                    <span class="text-purple-200">PROMO CODE</span>
                                    <div class="flex gap-1.5">
                                        <input v-model="form.promo_code" type="text" placeholder="PURPLE15"
                                            class="w-24 px-2 py-1 rounded bg-white/15 border border-purple-300/30 text-white placeholder-purple-300 text-[11px] uppercase" />
                                        <button type="button" @click="applyDefaultPromo"
                                            class="px-2 py-1 rounded bg-[#FACC15] text-[#1A0B2E] font-bold text-[10px]">
                                            APPLY
                                        </button>
                                    </div>
                                </div>
                                <div class="flex justify-between items-baseline border-b border-white/10 pb-2">
                                    <span class="text-purple-200">TOTAL PRICE</span>
                                    <span class="text-2xl font-extrabold text-white">₹{{ finalTotalAmount.toLocaleString("en-IN") }}</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-purple-200">TOTAL SAVINGS</span>
                                    <span class="text-sm font-bold text-emerald-400">₹{{ totalSavingsAmount.toLocaleString("en-IN") }}</span>
                                </div>
                            </div>
                            <button type="button" @click="scrollToForm"
                                class="w-full py-3 rounded-xl bg-[#FACC15] text-[#1A0B2E] font-extrabold text-xs uppercase tracking-wide hover:opacity-95 transition">
                                Continue With {{ totalMealsCount }} Meals • ₹{{ finalTotalAmount.toLocaleString("en-IN") }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ONBOARDING FORM + HEALTH PROFILE + QR + SUPPORT -->
                <div ref="onboardingFormCard" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 bg-white rounded-2xl p-6 shadow-xs border border-purple-100">
                        <h2 class="text-lg font-bold text-[#1A0B2E] mb-1">Start Your Fit Panther Trial or Meal Plan</h2>
                        <p class="text-xs text-paragraph mb-5">
                            14 health &amp; dietitian onboarding fields synced directly to the Fit Panther Erode kitchen.
                        </p>

                        <form @submit.prevent="submitOnboarding" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                            <div>
                                <label class="block text-xs font-semibold mb-1">Name *</label>
                                <input v-model="form.name" required type="text" class="w-full border rounded-lg px-3 py-2" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Phone Number *</label>
                                <input v-model="form.phone" required type="text" placeholder="10-digit mobile" class="w-full border rounded-lg px-3 py-2" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Age *</label>
                                <input v-model="form.age" required type="number" class="w-full border rounded-lg px-3 py-2" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Gender *</label>
                                <select v-model="form.gender" class="w-full border rounded-lg px-3 py-2">
                                    <option v-for="g in (settings.form_options?.genders || ['MALE', 'FEMALE', 'PREFER NOT TO SAY'])" :key="g" :value="g">{{ g }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Fitness Goal *</label>
                                <select v-model="form.fitness_goal" class="w-full border rounded-lg px-3 py-2">
                                    <option v-for="fg in (settings.form_options?.fitness_goals || ['Weight Loss', 'Hitting my daily protein requirement', 'Eating Healthy', 'Gaining weight / Bulking'])" :key="fg" :value="fg">{{ fg }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Height &amp; Weight *</label>
                                <input v-model="form.height_weight_raw" required type="text" placeholder="e.g. 175 cm / 72 kg" class="w-full border rounded-lg px-3 py-2" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Meal Preference *</label>
                                <select v-model="form.meal_preference" class="w-full border rounded-lg px-3 py-2">
                                    <option v-for="mp in (settings.form_options?.meal_preferences || ['Non-Veg', 'Veg', 'Both'])" :key="mp" :value="mp">{{ mp }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Medical Conditions *</label>
                                <select v-model="form.medical_conditions" class="w-full border rounded-lg px-3 py-2">
                                    <option v-for="mc in (settings.form_options?.medical_conditions || ['Nothing', 'Diabetes (Sugar)', 'Thyroid Issues', 'Blood Pressure (High/Low)', 'Lactose Intolerance / Milk Allergy', 'Gastric / Acidity / Ulcer Problems'])" :key="mc" :value="mc">{{ mc }}</option>
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold mb-1">Any Allergies &amp; Foods to Avoid *</label>
                                <input v-model="form.allergies_avoid" list="portal-allergy-suggestions" required type="text" placeholder="e.g., nuts, milk, gluten, seafood, eggs, spicy foods (or None)" class="w-full border rounded-lg px-3 py-2" />
                                <datalist id="portal-allergy-suggestions">
                                    <option v-for="al in (settings.form_options?.allergies || ['None', 'Nuts', 'Milk / Dairy', 'Gluten', 'Seafood', 'Eggs', 'Spicy Foods'])" :key="al" :value="al" />
                                </datalist>
                                <div class="flex flex-wrap gap-1.5 mt-1.5">
                                    <button v-for="al in (settings.form_options?.allergies || ['None', 'Nuts', 'Milk / Dairy', 'Gluten', 'Seafood', 'Eggs', 'Spicy Foods'])" :key="al" type="button"
                                        @click="form.allergies_avoid = al"
                                        :class="form.allergies_avoid === al ? 'bg-[#5B21B6] text-white border-[#5B21B6]' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-purple-50'"
                                        class="px-2 py-0.5 rounded-full border text-[11px] font-medium transition">
                                        {{ al }}
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Starting Date *</label>
                                <input v-model="form.start_date" required type="date" class="w-full border rounded-lg px-3 py-2" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Selected Duration (Days) *</label>
                                <input v-model.number="form.duration_days" required type="number" :min="sliderMin" :max="sliderMax" class="w-full border rounded-lg px-3 py-2" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Meal Plan *</label>
                                <select v-model="form.meals_per_day" @change="setMealsPerDay(form.meals_per_day)" class="w-full border rounded-lg px-3 py-2">
                                    <option value="1 Meal/Day">1 Meal/Day</option>
                                    <option value="2 Meal/Day">2 Meal/Day</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Meal Type *</label>
                                <select v-model="form.meal_slot" class="w-full border rounded-lg px-3 py-2">
                                    <option value="Lunch">Lunch</option>
                                    <option value="Dinner">Dinner</option>
                                    <option value="Lunch & Dinner">Lunch &amp; Dinner</option>
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold mb-1">Delivery Address (Erode {{ settings.delivery_radius_km || 20 }}km Radius) *</label>
                                <textarea v-model="form.delivery_address" required rows="2" class="w-full border rounded-lg px-3 py-2"></textarea>
                            </div>

                            <!-- Dual Payment Choice -->
                            <div class="md:col-span-2 p-4 rounded-xl bg-[#F5F0FF] border border-purple-200">
                                <div class="text-xs font-bold text-[#1A0B2E] mb-2">Choose Payment Method</div>
                                <div class="flex flex-wrap gap-4 text-xs mb-3">
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="radio" v-model="form.payment_method" value="upi_qr" />
                                        Scan Admin UPI QR Code (Instant in Portal)
                                    </label>
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="radio" v-model="form.payment_method" value="gateway" />
                                        Pay via Fit Panther Gateway (Razorpay / UPI / Card)
                                    </label>
                                </div>
                                <div v-if="form.payment_method === 'upi_qr'" class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                                    <div>
                                        <label class="block font-semibold mb-1">UTR / Transaction Reference (if already paid)</label>
                                        <input v-model="form.utr_reference" type="text" placeholder="e.g. UTR435190..." class="w-full border rounded-lg px-3 py-2 bg-white" />
                                    </div>
                                    <div>
                                        <label class="block font-semibold mb-1">Upload Payment Screenshot (optional)</label>
                                        <input type="file" @change="e => proofFile = e.target.files?.[0] || null" accept="image/*" class="w-full border rounded-lg px-2 py-1.5 bg-white" />
                                    </div>
                                </div>
                            </div>

                            <div class="md:col-span-2 flex flex-wrap items-center justify-between gap-3">
                                <div class="text-xs text-paragraph">
                                    Calculated Total: <b class="text-base text-[#5B21B6]">₹{{ finalTotalAmount.toLocaleString("en-IN") }}</b>
                                    <span v-if="totalSavingsAmount > 0" class="ml-1 text-emerald-600 font-semibold">(Save ₹{{ totalSavingsAmount }})</span>
                                </div>
                                <button type="submit" :disabled="busy"
                                    class="w-full md:w-auto px-6 py-3 rounded-full bg-[#5B21B6] text-white font-semibold hover:bg-[#43126B]">
                                    {{ form.payment_method === 'gateway' ? 'Complete Onboarding & Pay Now' : 'Submit Plan & UPI Details' }}
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- SIDEBAR: NUTRITION SNAPSHOT, ADMIN UPI QR & SUPPORT -->
                    <div class="space-y-4">
                        <!-- LIVE NUTRITION & BMI INSIGHT -->
                        <div class="rounded-2xl p-5 bg-white border border-purple-100 shadow-xs space-y-2">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#5B21B6]">
                                Your Live Nutrition Target
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-center pt-1">
                                <div class="p-3 rounded-xl bg-[#F5F0FF]">
                                    <div class="text-lg font-extrabold text-[#1A0B2E]">{{ nutritionStats.bmi || "--" }}</div>
                                    <div class="text-[11px] text-paragraph">Estimated BMI</div>
                                </div>
                                <div class="p-3 rounded-xl bg-[#F5F0FF]">
                                    <div class="text-lg font-extrabold text-[#5B21B6]">{{ nutritionStats.proteinTarget }}g</div>
                                    <div class="text-[11px] text-paragraph">Daily Protein</div>
                                </div>
                            </div>
                            <div class="text-[11px] text-paragraph pt-1">
                                Goal: <b>{{ form.fitness_goal }}</b> • {{ nutritionStats.calorieGuide }}
                            </div>
                        </div>

                        <!-- ADMIN UPI QR -->
                        <div class="bg-white rounded-2xl p-5 shadow-xs border border-purple-100 text-center">
                            <h3 class="text-sm font-bold text-[#1A0B2E] mb-1">Scan &amp; Pay via Admin UPI QR</h3>
                            <p class="text-xs text-paragraph mb-3">UPI ID: <b>{{ settings.upi_id || 'fitpanther@upi' }}</b></p>
                            <img v-if="settings.upi_qr_url" :src="settings.upi_qr_url" alt="Admin UPI QR"
                                class="w-44 h-44 mx-auto border rounded-xl p-2 bg-white object-contain" />
                            <p class="text-[11px] text-paragraph mt-3">
                                After scanning, enter your UTR or upload screenshot. Sales/Admin activates your meals in 1 click.
                            </p>
                        </div>

                        <!-- TODAY'S MENU PREVIEW -->
                        <div class="bg-white rounded-2xl p-5 shadow-xs border border-purple-100">
                            <div class="flex items-center justify-between mb-2">
                                <h3 class="text-sm font-bold text-[#1A0B2E]">Today's Kitchen Highlights</h3>
                                <button type="button" @click="tab = 'menu'" class="text-xs font-bold text-[#5B21B6]">Full Menu</button>
                            </div>
                            <div v-for="m in todayMenuHighlights" :key="m.id" class="py-2 border-b last:border-0 text-xs flex justify-between gap-2">
                                <div>
                                    <div class="font-semibold text-[#1A0B2E]">{{ m.meal_name }}</div>
                                    <div class="text-[11px] text-paragraph">{{ m.meal_slot }} • {{ m.meal_preference }}</div>
                                </div>
                                <div class="text-right font-bold text-[#5B21B6]">
                                    {{ m.calories_kcal }} kcal<br />
                                    <span class="text-[10px] text-paragraph">{{ m.protein_g }}g P</span>
                                </div>
                            </div>
                        </div>

                        <!-- ERODE KITCHEN SUPPORT CARD -->
                        <div class="rounded-2xl p-5 border border-purple-200 bg-[#EDE9FE]/60 space-y-2 text-xs">
                            <div class="font-bold uppercase tracking-wider text-[#5B21B6]">
                                Support &amp; {{ settings.delivery_radius_km || 20 }}km Delivery Zone
                            </div>
                            <div><b>WhatsApp / Call:</b> {{ settings.support_phone || '+91 91765 43210' }}</div>
                            <div><b>Nutritionist:</b> {{ settings.support_email || 'nutrition@fitpanther.com' }}</div>
                            <div><b>Kitchen:</b> {{ settings.kitchen_address || '789 Perundurai Road, Erode, Tamil Nadu 638011' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: MY SUBSCRIPTION & SKIP/PAUSE -->
            <div v-if="tab === 'my'" class="bg-white rounded-2xl p-6 shadow-xs border border-purple-100">
                <div v-if="!logged" class="text-center py-8">
                    <p class="text-sm text-paragraph mb-4">Log in with your customer account (demo: <code>customer@example.com</code> / <code>123456</code>) to manage meals and skips.</p>
                    <router-link :to="{ name: 'auth.login' }" class="px-6 py-2.5 rounded-full bg-[#5B21B6] text-white text-sm font-semibold">
                        Log In
                    </router-link>
                </div>
                <div v-else-if="mySubs.length === 0" class="text-center py-8 text-sm text-paragraph">
                    No active subscription found yet. Start a Trial or Meal Plan in the first tab.
                </div>
                <div v-else class="space-y-6">
                    <div v-for="sub in mySubs" :key="sub.id" class="border border-purple-200 rounded-2xl p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b pb-4">
                            <div>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase bg-[#EDE9FE] text-[#5B21B6]">
                                    {{ sub.is_trial ? 'Trial Plan' : sub.plan_code }}
                                </span>
                                <span class="ml-2 px-2.5 py-0.5 rounded-full text-xs font-bold uppercase bg-emerald-100 text-emerald-700">
                                    {{ sub.status }}
                                </span>
                                <h3 class="text-lg font-bold text-[#1A0B2E] mt-1">
                                    {{ sub.meals_remaining }} of {{ sub.total_meals }} Meals Remaining
                                </h3>
                                <p class="text-xs text-paragraph">
                                    {{ sub.meal_preference }} • {{ sub.meal_slot }} • {{ sub.start_date }} to {{ sub.end_date }}
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button v-if="sub.status === 'active' || sub.status === 'paused'" @click="toggleMyPause(sub)"
                                    class="px-4 py-2 rounded-full text-xs font-semibold border border-amber-400 bg-amber-50 text-amber-800">
                                    {{ sub.status === 'paused' ? 'Resume Plan' : 'Pause Plan' }}
                                </button>
                            </div>
                        </div>

                        <!-- Pending payment panel inside Customer Portal -->
                        <div v-if="sub.payment_status !== 'paid'" class="mt-4 p-4 rounded-xl bg-amber-50 border border-amber-200 flex flex-wrap items-center justify-between gap-4">
                            <div class="text-xs">
                                <div class="font-bold text-amber-900">Payment {{ sub.payment_status }} — ₹{{ sub.total_amount }}</div>
                                <div>Scan Admin UPI QR ({{ settings.upi_id }}) or pay via Fit Panther Gateway.</div>
                            </div>
                            <div class="flex flex-wrap gap-2 items-center text-xs">
                                <input v-model="utrBySub[sub.id]" type="text" placeholder="Enter UTR No." class="border rounded-lg px-2.5 py-1.5 bg-white" />
                                <button @click="submitPortalQr(sub)" class="px-3 py-1.5 rounded-lg bg-[#1A0B2E] text-white font-semibold">Submit UTR</button>
                                <button @click="payViaGateway(sub)" class="px-3 py-1.5 rounded-lg bg-[#5B21B6] text-white font-semibold">Pay via Gateway</button>
                            </div>
                        </div>

                        <!-- SUBSCRIPTION MEAL PLANNER ENGINE -->
                        <div class="mt-5 space-y-4" v-if="sub.daily_deliveries?.length">
                            <!-- PLANNER STATS & 1-CLICK GOAL AUTO-PLANNER -->
                            <div class="p-4 rounded-2xl border border-purple-200 bg-[#F5F0FF] space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <div class="text-[10px] font-extrabold uppercase tracking-widest text-[#5B21B6]">
                                            Subscription Meal Planner
                                        </div>
                                        <div class="text-xs font-bold text-[#1A0B2E]">
                                            Auto-plan your entire calendar by fitness goal or swap any dish before cutoff
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap gap-2 text-[11px] font-bold">
                                        <span class="px-2.5 py-1 rounded-full bg-white text-[#5B21B6] border border-purple-200">
                                            Avg {{ plannerStats(sub).avgCalories }} kcal/meal
                                        </span>
                                        <span class="px-2.5 py-1 rounded-full bg-white text-emerald-700 border border-emerald-200">
                                            {{ plannerStats(sub).totalProtein }}g Total Protein
                                        </span>
                                        <span class="px-2.5 py-1 rounded-full bg-[#FACC15] text-[#1A0B2E]">
                                            {{ plannerStats(sub).customCount }} Swapped
                                        </span>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-1.5" v-if="sub.status === 'active' || sub.status === 'paused'">
                                    <button v-for="st in plannerStrategies" :key="st.key"
                                        @click="autoPlanSubscription(sub, st.key)"
                                        :disabled="busy"
                                        class="px-3 py-1.5 rounded-full text-[11px] font-bold bg-white hover:bg-[#5B21B6] hover:text-white text-[#1A0B2E] border border-purple-200 transition">
                                        {{ st.label }}
                                    </button>
                                </div>
                            </div>

                            <!-- DAY-BY-DAY WEEKLY DRAG & DROP MEAL PLANNER STUDIO -->
                            <div class="flex flex-col xl:flex-row gap-4 items-start">
                                <!-- LEFT: WEEKLY MEAL PLANNER CALENDAR -->
                                <div class="flex-1 min-w-0 w-full space-y-3">
                                    <!-- Week switcher tabs + drag instruction -->
                                    <div class="flex flex-wrap items-center justify-between gap-2 bg-purple-50/70 p-2.5 rounded-2xl border border-purple-100">
                                        <div class="flex flex-wrap gap-1.5">
                                            <button v-for="wk in subscriptionWeeks(sub)" :key="wk.week"
                                                @click="setPlannerWeek(sub.id, wk.week)"
                                                :class="getPlannerWeek(sub) === wk.week ? 'bg-[#5B21B6] text-white shadow-sm' : 'bg-white text-[#1A0B2E] border border-purple-200'"
                                                class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition">
                                                {{ wk.label }}
                                            </button>
                                            <button @click="setPlannerWeek(sub.id, 0)"
                                                :class="getPlannerWeek(sub) === 0 ? 'bg-[#5B21B6] text-white shadow-sm' : 'bg-white text-[#1A0B2E] border border-purple-200'"
                                                class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition">
                                                All Days
                                            </button>
                                        </div>
                                        <span class="text-[11px] font-semibold text-[#5B21B6]">
                                            {{ draggedDish ? 'Drop onto any day slot to plan!' : 'Drag any dish from right → onto your week' }}
                                        </span>
                                    </div>

                                    <!-- Grouped Day Cards (Bigger Cards + Target Progress Bars) -->
                                    <div v-for="dayGroup in groupedWeekDeliveries(sub)" :key="dayGroup.date"
                                        class="rounded-2xl border border-purple-200 bg-slate-50/70 p-4 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-purple-100">
                                            <div class="text-sm font-extrabold text-[#1A0B2E]">
                                                {{ formatDayHeader(dayGroup.date) }}
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                                                <span class="px-3 py-1 rounded-full bg-white border border-purple-200 text-[#5B21B6]">
                                                    Day Total: {{ dayGroupTotals(dayGroup.items).calories_kcal }} kcal • {{ dayGroupTotals(dayGroup.items).protein_g }}g P • {{ dayGroupTotals(dayGroup.items).carbs_g }}g C • {{ dayGroupTotals(dayGroup.items).fat_g }}g F
                                                </span>
                                                <span class="text-[#5B21B6]">
                                                    {{ dayGroup.items.length }} {{ dayGroup.items.length === 1 ? 'meal' : 'meals' }}
                                                </span>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 gap-3.5">
                                            <div v-for="d in dayGroup.items" :key="d.id"
                                                @dragenter.prevent="canDropOnDelivery(d) && (dragOverDeliveryId = d.id)"
                                                @dragover.prevent
                                                @dragleave="onPortalDragLeave($event, d.id)"
                                                @drop.prevent="dropDishOnDelivery(sub, d)"
                                                class="relative p-4 rounded-2xl border flex flex-col justify-between gap-3 transition-colors duration-150"
                                                :class="[
                                                    dragOverDeliveryId === d.id && canDropOnDelivery(d)
                                                        ? 'border-2 border-dashed border-[#5B21B6] bg-[#EDE9FE] shadow-md'
                                                        : (d.is_customized ? 'border-[#5B21B6] bg-[#F5F0FF]/70' : 'border-purple-200 bg-white')
                                                ]">
                                                <div v-if="dragOverDeliveryId === d.id && canDropOnDelivery(d)"
                                                    class="pointer-events-none absolute top-2 right-3 z-10 px-3 py-1 rounded-full bg-[#5B21B6] text-white font-bold text-xs shadow">
                                                    + Drop “{{ draggedDish?.meal_name || draggedDish?.name }}”
                                                </div>
                                                <div class="space-y-2.5">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-[#FACC15] text-[#1A0B2E] uppercase">
                                                            {{ d.meal_slot }}
                                                        </span>
                                                        <div class="flex items-center gap-2">
                                                            <span v-if="d.is_customized" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#FACC15] text-[#1A0B2E]">
                                                                SWAPPED
                                                            </span>
                                                            <span class="uppercase text-xs font-bold px-2.5 py-1 rounded-full"
                                                                :class="d.status === 'skipped' ? 'bg-red-100 text-red-700' : (d.status === 'delivered' ? 'bg-emerald-100 text-emerald-700' : 'bg-[#EDE9FE] text-[#5B21B6]')">
                                                                {{ d.status }}
                                                            </span>
                                                        </div>
                                                    </div>

                                                    <div class="text-sm font-extrabold text-[#1A0B2E] leading-snug">
                                                        {{ d.planned_meal_name || "Fit Panther Chef Daily Rotation" }}
                                                    </div>

                                                    <!-- Full Interactive Pie Chart + Nutrient Gaps + Macro Bars -->
                                                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row items-center gap-3.5">
                                                        <div class="flex flex-col items-center shrink-0 w-[114px]">
                                                            <svg viewBox="0 0 120 120" class="w-[106px] h-[106px]" @mouseleave="hoveredPortalDonut = null">
                                                                <g v-for="seg in portalDonutSegments(d)" :key="seg.key"
                                                                    class="cursor-pointer transition-opacity duration-150"
                                                                    :style="{ opacity: hoveredPortalDonut && hoveredPortalDonut.deliveryId === d.id && hoveredPortalDonut.key !== seg.key ? 0.42 : 1 }"
                                                                    @mouseenter="hoveredPortalDonut = { deliveryId: d.id, key: seg.key, label: seg.label, actual: seg.actual, target: seg.target, unit: seg.unit, color: seg.color }">
                                                                    <path :d="seg.bgPath" :fill="seg.trackColor" stroke="#ffffff"
                                                                        :stroke-width="hoveredPortalDonut && hoveredPortalDonut.deliveryId === d.id && hoveredPortalDonut.key === seg.key ? 2 : 1.5" />
                                                                    <path :d="seg.fgPath" :fill="seg.color" />
                                                                </g>
                                                            </svg>
                                                            <div class="mt-1 h-[34px] w-full flex flex-col items-center justify-center overflow-hidden rounded-xl bg-white border border-purple-100 px-1.5 text-center leading-tight shadow-2xs">
                                                                <template v-if="hoveredPortalDonut && hoveredPortalDonut.deliveryId === d.id">
                                                                    <span class="text-[10px] font-extrabold truncate max-w-full" :style="{ color: hoveredPortalDonut.color }">
                                                                        {{ hoveredPortalDonut.label }} • {{ hoveredPortalDonut.actual }}/{{ hoveredPortalDonut.target }}{{ hoveredPortalDonut.unit }}
                                                                    </span>
                                                                    <span class="text-[9px] font-bold text-[#6E7191]">
                                                                        {{ portalTargetPct(hoveredPortalDonut.actual, hoveredPortalDonut.target) }}% of target
                                                                    </span>
                                                                </template>
                                                                <template v-else>
                                                                    <span class="text-[11px] font-extrabold text-[#1A0B2E]">{{ d.calories_kcal || 0 }} kcal</span>
                                                                    <span class="text-[9px] font-semibold text-[#6E7191]">Total Meal</span>
                                                                </template>
                                                            </div>
                                                        </div>
                                                        <div class="flex-1 w-full grid grid-cols-2 sm:grid-cols-5 gap-2">
                                                            <div v-for="bar in portalSlotMacroRows(d)" :key="bar.key"
                                                                @mouseenter="portalSegForKey(d, bar.key) && (hoveredPortalDonut = { deliveryId: d.id, ...portalSegForKey(d, bar.key) })"
                                                                @mouseleave="hoveredPortalDonut = null"
                                                                :class="hoveredPortalDonut && hoveredPortalDonut.deliveryId === d.id && hoveredPortalDonut.key === bar.key ? 'bg-white ring-1 ring-purple-200 px-1 rounded' : ''"
                                                                class="cursor-default transition-all">
                                                                <div class="flex items-center justify-between text-[10.5px] mb-0.5">
                                                                    <span class="font-bold text-[#1A0B2E]">{{ bar.label }}</span>
                                                                    <span class="font-bold text-[#5B21B6]">{{ bar.actual }}/{{ bar.target }}{{ bar.unit }}</span>
                                                                </div>
                                                                <div class="h-1.5 w-full rounded-full bg-slate-200 overflow-hidden">
                                                                    <div class="h-full rounded-full transition-all duration-300"
                                                                        :class="portalTargetBarColor(bar.actual, bar.target)"
                                                                        :style="{ width: Math.min(100, portalTargetPct(bar.actual, bar.target)) + '%' }"></div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Squared Mix & Match Recipe Cards (Fits 7/row + Thumb + Portion Size Editor) -->
                                                    <div v-if="(d.recipe_items || []).length" class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-5 xl:grid-cols-7 gap-2">
                                                        <div v-for="ri in d.recipe_items" :key="ri.item_id"
                                                            class="p-2 rounded-xl bg-[#FAF7FF] border border-purple-200 flex flex-col justify-between gap-1 text-center">
                                                            <div class="flex items-center justify-between gap-1">
                                                                <span class="px-1.5 py-0.5 rounded bg-white border border-purple-100 text-[8.5px] font-extrabold uppercase text-[#5B21B6] truncate">
                                                                    {{ ri.recipe_role || 'item' }}
                                                                </span>
                                                                <button v-if="canDropOnDelivery(d)" type="button" @click="removePortalRecipe(sub, d, ri)" :disabled="busy"
                                                                    class="w-4 h-4 rounded-full bg-rose-50 text-rose-600 font-extrabold hover:bg-rose-100 shrink-0 text-[10px]" title="Remove recipe">×</button>
                                                            </div>
                                                            <div class="w-10 h-10 rounded-full mx-auto overflow-hidden border border-purple-100 bg-white flex items-center justify-center shrink-0">
                                                                <img :src="portalRiThumb(ri)" @error="onPortalThumbError" :alt="ri.name" class="w-full h-full object-cover" />
                                                            </div>
                                                            <div class="text-[11px] font-extrabold text-[#1A0B2E] leading-tight line-clamp-2" :title="ri.name">
                                                                {{ ri.name }}
                                                            </div>
                                                            <div class="space-y-0.5">
                                                                <div v-if="canDropOnDelivery(d)" class="flex items-center justify-center gap-0.5">
                                                                    <button type="button" @click="adjustPortalRecipeQty(sub, d, ri, -0.25)" :disabled="busy"
                                                                        class="w-4 h-5 rounded bg-purple-100 text-[#5B21B6] font-extrabold hover:bg-purple-200">-</button>
                                                                    <input type="number" step="any" min="1"
                                                                        :value="effectivePortalPortionInput(ri)"
                                                                        @change="setPortalPortionExact(sub, d, ri, $event.target.value)"
                                                                        class="w-10 h-5 text-center text-[10.5px] font-extrabold text-[#5B21B6] bg-white border border-purple-300 rounded px-0.5" />
                                                                    <span class="text-[9px] font-bold text-[#6E7191]">{{ portalPortionUnit(ri) }}</span>
                                                                    <button type="button" @click="adjustPortalRecipeQty(sub, d, ri, 0.25)" :disabled="busy"
                                                                        class="w-4 h-5 rounded bg-purple-100 text-[#5B21B6] font-extrabold hover:bg-purple-200">+</button>
                                                                </div>
                                                                <div v-else class="text-[11px] font-bold text-[#5B21B6]">
                                                                    {{ ri.portion_label || ri.serving_size || `${ri.qty || 1}×` }}
                                                                </div>
                                                                <div class="text-[9.5px] font-bold text-[#5B21B6]">
                                                                    {{ Math.round((ri.calories_kcal || 0) * (ri.qty || 1)) }} cal • {{ Math.round((ri.protein_g || 0) * (ri.qty || 1)) }}g P
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Micronutrients -->
                                                    <div v-if="formatMicroBadges(d.micronutrients).length" class="flex flex-wrap gap-1.5 text-[11px] text-emerald-800 font-semibold">
                                                        <span v-for="mb in formatMicroBadges(d.micronutrients)" :key="mb"
                                                            class="px-2 py-0.5 rounded-lg bg-emerald-50 border border-emerald-200">
                                                            {{ mb }}
                                                        </span>
                                                    </div>

                                                    <div v-if="d.customization_notes" class="text-xs text-indigo-700 font-medium">
                                                        Note: {{ d.customization_notes }}
                                                    </div>
                                                </div>

                                                <div v-if="canDropOnDelivery(d)" class="flex flex-wrap gap-2 pt-2.5 border-t border-purple-100 text-xs">
                                                    <button v-if="selectedPaletteDish"
                                                        @click="applySelectedPaletteDish(sub, d)"
                                                        :disabled="busy"
                                                        class="flex-1 px-3 py-2 rounded-xl bg-[#FACC15] text-[#1A0B2E] font-extrabold hover:opacity-90">
                                                        Assign Selected Recipe
                                                    </button>
                                                    <button @click="openSwapModal(sub, d)"
                                                        class="flex-1 px-3 py-2 rounded-xl bg-[#5B21B6] text-white font-bold hover:opacity-90">
                                                        Swap / Note
                                                    </button>
                                                    <button v-if="d.status === 'scheduled'" @click="skipMyMeal(sub, d)"
                                                        class="px-3 py-2 rounded-xl bg-red-50 text-red-700 border border-red-200 font-semibold hover:bg-red-100">
                                                        Skip
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- RIGHT: SLIM DRAGGABLE INDIVIDUAL RECIPES PALETTE -->
                                <aside class="w-full xl:w-[270px] shrink-0 xl:sticky xl:top-4 rounded-2xl border border-purple-200 bg-[#FAF7FF] p-3 space-y-2.5 shadow-sm overflow-hidden">
                                    <div class="flex items-center justify-between gap-2">
                                        <div>
                                            <div class="text-xs font-extrabold uppercase tracking-widest text-[#5B21B6]">
                                                Drag &amp; Drop Mix-Match
                                            </div>
                                            <h4 class="text-base font-extrabold text-[#1A0B2E]">
                                                Individual Recipes ({{ filteredPortalRecipes.length }})
                                            </h4>
                                        </div>
                                        <button v-if="selectedPaletteDish" type="button" @click="selectedPaletteDish = null"
                                            class="text-xs font-bold px-2.5 py-1 rounded-full bg-[#FACC15] text-[#1A0B2E]">
                                            Clear ✕
                                        </button>
                                    </div>

                                    <input v-model="paletteSearch" type="text"
                                        placeholder="Search chicken, paneer, millet..."
                                        class="w-full rounded-xl border border-purple-200 bg-white px-3 py-2 text-xs focus:outline-none focus:border-[#5B21B6]" />

                                    <div class="flex flex-wrap gap-1 text-[11px] font-bold">
                                        <button v-for="pf in ['All', 'Non-Veg', 'Veg']" :key="pf" type="button"
                                            @click="palettePref = pf"
                                            :class="palettePref === pf ? 'bg-[#5B21B6] text-white' : 'bg-white text-[#1A0B2E] border border-purple-200'"
                                            class="px-2.5 py-1 rounded-lg transition">
                                            {{ pf }}
                                        </button>
                                        <button v-for="rf in [{k:'all',l:'All'},{k:'protein',l:'Protein'},{k:'base',l:'Base'},{k:'veggie',l:'Veg'},{k:'side',l:'Side'}]" :key="rf.k" type="button"
                                            @click="paletteRole = rf.k"
                                            :class="paletteRole === rf.k ? 'bg-[#2A0845] text-[#FACC15]' : 'bg-white text-[#6E7191] border border-purple-200'"
                                            class="px-2 py-1 rounded-lg transition text-[10px]">
                                            {{ rf.l }}
                                        </button>
                                    </div>

                                    <div v-if="selectedPaletteDish"
                                        class="p-2.5 rounded-xl bg-[#EDE9FE] border border-[#5B21B6] text-[11px] font-bold text-[#2A0845]">
                                        Tap “Assign Selected Recipe” on any day slot to add: {{ selectedPaletteDish.meal_name }}
                                    </div>

                                    <div class="max-h-[760px] overflow-y-auto space-y-2 pr-1">
                                        <div v-for="m in filteredPortalRecipes" :key="m._paletteKey"
                                            draggable="true"
                                            @dragstart="startDragDish(m, $event)"
                                            @dragend="endDragDish"
                                            @click="selectedPaletteDish = (selectedPaletteDish?._paletteKey === m._paletteKey ? null : m)"
                                            :class="selectedPaletteDish?._paletteKey === m._paletteKey ? 'border-[#5B21B6] bg-[#EDE9FE] ring-1 ring-[#5B21B6]' : 'border-purple-200 bg-white hover:border-[#5B21B6]'"
                                            class="p-2.5 rounded-xl border cursor-grab active:cursor-grabbing transition shadow-2xs select-none">
                                            <div class="flex items-start justify-between gap-1.5">
                                                <div class="flex items-start gap-2 min-w-0">
                                                    <div class="w-8 h-8 rounded-full overflow-hidden border border-purple-100 bg-purple-50 flex items-center justify-center shrink-0 mt-0.5">
                                                        <img :src="portalRiThumb(m)" @error="onPortalThumbError" :alt="m.meal_name" class="w-full h-full object-cover" />
                                                    </div>
                                                    <div class="min-w-0">
                                                        <div class="text-xs font-bold text-[#1A0B2E] leading-snug break-words">
                                                            {{ m.meal_name }}
                                                        </div>
                                                        <div class="text-[11px] text-[#6E7191] mt-0.5">
                                                            <span :class="m.meal_preference === 'Veg' ? 'text-emerald-700 font-bold' : 'text-rose-700 font-bold'">
                                                                {{ m.meal_preference }}
                                                            </span>
                                                            <span v-if="m.serving_size"> • {{ m.serving_size }}</span>
                                                            <span v-if="m.recipe_role"> • {{ m.recipe_role }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <span class="shrink-0 px-1.5 py-0.5 rounded bg-[#F5F0FF] text-[#5B21B6] font-extrabold text-[11px]">
                                                    {{ m.calories_kcal || 0 }} kcal
                                                </span>
                                            </div>
                                            <div class="mt-2 flex flex-wrap gap-1.5 text-xs font-semibold text-[#5B21B6]">
                                                <span>{{ m.protein_g || 0 }}g P</span>
                                                <span>• {{ m.carbs_g || 0 }}g C</span>
                                                <span>• {{ m.fat_g || 0 }}g F</span>
                                                <span>• {{ m.fiber_g || 0 }}g Fib</span>
                                            </div>
                                            <div v-if="formatMicroBadges(m.micronutrients).length" class="mt-1.5 flex flex-wrap gap-1 text-[11px] text-emerald-800 font-semibold">
                                                <span v-for="mb in formatMicroBadges(m.micronutrients)" :key="mb"
                                                    class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200">
                                                    {{ mb }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <a href="/#/menu"
                                        class="block text-center py-2.5 rounded-xl bg-[#1A0B2E] text-[#FACC15] text-xs font-extrabold hover:opacity-90">
                                        Order Single Recipes (Walk-In) →
                                    </a>
                                </aside>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CUSTOMER MEAL SWAP MODAL -->
                <div v-if="swapModal.open" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                    <div class="bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl max-h-[90vh] flex flex-col gap-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#5B21B6]">
                                    Customize Meal Box
                                </div>
                                <h3 class="text-lg font-extrabold text-[#1A0B2E]">
                                    {{ swapModal.delivery?.delivery_date }} • {{ swapModal.delivery?.meal_slot }}
                                </h3>
                            </div>
                            <button @click="swapModal.open = false" class="text-sm font-bold px-2.5 py-1 rounded-lg bg-gray-100">✕</button>
                        </div>
                        <div class="flex flex-wrap gap-2 text-xs">
                            <input v-model="swapModal.search" type="text" placeholder="Search dish (biryani, millet, paneer, tikka, ragi...)"
                                class="flex-1 min-w-[200px] border rounded-xl px-3 py-2" />
                            <select v-model="swapModal.prefFilter" class="border rounded-xl px-3 py-2">
                                <option value="All">All Veg &amp; Non-Veg</option>
                                <option value="Non-Veg">Non-Veg Only</option>
                                <option value="Veg">Veg Only</option>
                            </select>
                        </div>
                        <div class="flex-1 overflow-y-auto space-y-2 pr-1">
                            <button
                                v-for="m in swapMenuOptions"
                                :key="m.id"
                                type="button"
                                @click="swapModal.selectedMenuId = m.id"
                                :class="swapModal.selectedMenuId === m.id ? 'border-[#5B21B6] bg-[#F5F0FF] ring-1 ring-[#5B21B6]' : 'border-purple-100 bg-white'"
                                class="w-full text-left p-3 rounded-xl border transition flex items-center justify-between gap-3 text-xs">
                                <div>
                                    <div class="font-bold text-[#1A0B2E]">{{ m.meal_name }}</div>
                                    <div class="text-[11px] text-paragraph mt-0.5">
                                        {{ m.meal_preference }} • {{ m.meal_slot }} • {{ m.allergen_info || "" }}
                                    </div>
                                </div>
                                <div class="text-right font-bold text-[#5B21B6] shrink-0">
                                    {{ m.calories_kcal }} kcal<br />
                                    <span class="text-[10px] text-paragraph">{{ m.protein_g }}g P • {{ m.carbs_g }}g C • {{ m.fat_g }}g F</span>
                                </div>
                            </button>
                        </div>
                        <div class="text-xs">
                            <label class="block font-bold mb-1 text-[#1A0B2E]">Kitchen Cooking / Prep Note (optional)</label>
                            <input v-model="swapModal.notes" type="text" placeholder="e.g. Less oil, extra pepper, no onion/garlic..."
                                class="w-full border rounded-xl px-3 py-2" />
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="swapModal.open = false" class="px-4 py-2 rounded-xl bg-gray-100 text-xs font-semibold">
                                Cancel
                            </button>
                            <button type="button" @click="confirmSwapMeal" :disabled="busy"
                                class="px-5 py-2 rounded-xl bg-[#5B21B6] text-white text-xs font-bold">
                                Save Meal Selection
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 3: 4-WEEK ROTATING MENU (MATCHING FITPANTHER.IN/MENU.HTML) -->
            <div v-if="tab === 'menu'" class="space-y-6">
                <div class="bg-white rounded-3xl p-6 shadow-xs border border-purple-100 space-y-5">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-widest text-[#5B21B6]">Rotating Schedule</div>
                        <h2 class="text-2xl font-extrabold text-[#1A0B2E]">Weekly Healthy Meal Menu</h2>
                        <p class="text-xs text-paragraph mt-1">
                            Fresh Erode cloud-kitchen preparation • Detailed calories, Protein/Carbs/Fats/Fiber macros, dietary notes &amp; allergens.
                        </p>
                    </div>

                    <!-- SELECT MENU WEEK -->
                    <div>
                        <div class="text-[10px] font-extrabold uppercase tracking-widest text-paragraph mb-2">Select Menu Week</div>
                        <div class="grid grid-cols-4 gap-2 bg-[#F5F0FF] p-1.5 rounded-2xl border border-purple-100">
                            <button v-for="w in [1,2,3,4]" :key="w" @click="selectedWeek = w"
                                :class="selectedWeek === w ? 'bg-[#5B21B6] text-white shadow-sm' : 'text-[#6E7191] hover:text-[#1A0B2E]'"
                                class="py-2.5 rounded-xl text-xs font-bold uppercase transition">
                                Week {{ w }}
                            </button>
                        </div>
                    </div>

                    <!-- SELECT DAY -->
                    <div>
                        <div class="text-[10px] font-extrabold uppercase tracking-widest text-paragraph mb-2">Select Day</div>
                        <div class="flex flex-wrap gap-2">
                            <button v-for="d in menuDays" :key="d.num" @click="selectedDay = d.num"
                                :class="selectedDay === d.num ? 'bg-[#7C3AED] text-white shadow-sm' : 'bg-white border border-purple-200 text-[#6E7191]'"
                                class="px-4 py-2 rounded-full text-xs font-bold uppercase transition">
                                {{ d.label }}
                            </button>
                        </div>
                    </div>

                    <!-- DIET PREFERENCE -->
                    <div>
                        <div class="text-[10px] font-extrabold uppercase tracking-widest text-paragraph mb-2">Diet Preference</div>
                        <div class="flex flex-wrap gap-3">
                            <button v-for="pref in ['Non-Veg', 'Veg']" :key="pref" @click="selectedMenuPref = pref"
                                :class="selectedMenuPref === pref ? 'border-2 border-[#5B21B6] bg-[#EDE9FE] text-[#5B21B6]' : 'border border-purple-200 text-[#6E7191] bg-white'"
                                class="px-5 py-2.5 rounded-full text-xs font-bold uppercase transition">
                                {{ pref === 'Non-Veg' ? 'Non-Vegetarian' : 'Vegetarian' }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- CHEF'S LUNCH PREP & DINNER PREP CARDS -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div v-for="m in dayMenuCards" :key="m.id"
                        class="bg-white rounded-3xl border border-purple-100 shadow-sm overflow-hidden flex flex-col justify-between">
                        <div>
                            <div class="px-6 py-4 text-white flex items-center justify-between"
                                :style="m.meal_slot === 'Lunch'
                                    ? 'background: linear-gradient(90deg, #6D28D9 0%, #4338CA 100%);'
                                    : 'background: linear-gradient(90deg, #312E81 0%, #2A0845 100%);'">
                                <div class="font-extrabold tracking-widest text-xs uppercase">
                                    {{ m.meal_slot === 'Lunch' ? "Chef's Lunch Prep" : "Chef's Dinner Prep" }}
                                </div>
                                <span class="text-xs font-bold bg-white/20 px-3 py-1 rounded-full">
                                    {{ m.calories_kcal }} Cal
                                </span>
                            </div>

                            <div class="p-6 space-y-4">
                                <div>
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5B21B6] block">Menu Selection</span>
                                    <h3 class="font-extrabold text-lg text-[#1A0B2E] uppercase mt-0.5">
                                        {{ m.meal_preference === 'Non-Veg' ? 'High Protein Non-Veg' : 'Balanced Veggie' }} {{ m.meal_slot }}
                                    </h3>
                                </div>

                                <ul class="divide-y divide-purple-50 border-y border-purple-100 py-2 text-xs">
                                    <li v-for="(dishPart, idx) in splitMealItems(m.meal_name)" :key="idx"
                                        class="py-1.5 flex items-center gap-2 text-[#1A0B2E] font-medium">
                                        <span class="w-4 h-4 rounded-full bg-[#EDE9FE] text-[#5B21B6] inline-flex items-center justify-center text-[10px] font-bold">✓</span>
                                        <span>{{ dishPart }}</span>
                                    </li>
                                </ul>

                                <!-- FOOD INFORMATION: TAGS, MICROS, ALLERGENS & PREP -->
                                <div v-if="formatMicroBadges(m.micronutrients).length" class="flex flex-wrap gap-1.5 text-[10px] font-bold text-emerald-800">
                                    <span v-for="mb in formatMicroBadges(m.micronutrients)" :key="mb"
                                        class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200">
                                        {{ mb }}
                                    </span>
                                </div>
                                <div class="p-3.5 rounded-2xl bg-[#F5F0FF] border border-purple-100 space-y-1.5 text-[11px]">
                                    <div v-if="m.dietary_tags" class="font-bold text-[#5B21B6]">
                                        {{ m.dietary_tags }}
                                    </div>
                                    <div v-if="m.allergen_info" class="text-[#1A0B2E]">
                                        <b>Allergens &amp; Diet:</b> {{ m.allergen_info }}
                                    </div>
                                    <div v-if="m.prep_notes" class="text-paragraph">
                                        <b>Kitchen Prep:</b> {{ m.prep_notes }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- MACRONUTRIENT BARS -->
                        <div class="px-6 py-4 bg-slate-50 border-t border-purple-100 space-y-2.5">
                            <div class="flex justify-between items-center text-[10px] font-extrabold uppercase tracking-wider text-paragraph">
                                <span>Portioned Macronutrients</span>
                                <span v-if="m.fiber_g" class="text-[#5B21B6]">Fiber: {{ m.fiber_g }}g</span>
                            </div>
                            <div class="grid grid-cols-3 gap-4 text-[11px] font-bold">
                                <div>
                                    <div class="flex justify-between mb-1">
                                        <span class="text-paragraph">Protein</span>
                                        <span class="text-[#5B21B6]">{{ m.protein_g }}g</span>
                                    </div>
                                    <div class="h-1.5 bg-purple-100 rounded-full overflow-hidden">
                                        <div class="h-full bg-[#5B21B6] rounded-full" :style="{ width: Math.min(100, Math.round((m.protein_g / 50) * 100)) + '%' }"></div>
                                    </div>
                                </div>
                                <div>
                                    <div class="flex justify-between mb-1">
                                        <span class="text-paragraph">Carbs</span>
                                        <span class="text-indigo-600">{{ m.carbs_g }}g</span>
                                    </div>
                                    <div class="h-1.5 bg-indigo-100 rounded-full overflow-hidden">
                                        <div class="h-full bg-indigo-500 rounded-full" :style="{ width: Math.min(100, Math.round((m.carbs_g / 80) * 100)) + '%' }"></div>
                                    </div>
                                </div>
                                <div>
                                    <div class="flex justify-between mb-1">
                                        <span class="text-paragraph">Fats</span>
                                        <span class="text-amber-600">{{ m.fat_g }}g</span>
                                    </div>
                                    <div class="h-1.5 bg-amber-100 rounded-full overflow-hidden">
                                        <div class="h-full bg-amber-500 rounded-full" :style="{ width: Math.min(100, Math.round((m.fat_g / 40) * 100)) + '%' }"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<script>
import axios from "axios";

export default {
    name: "MealSubscriptionPortalComponent",
    data() {
        return {
            tab: "onboard",
            portalTabs: [
                { key: "onboard", label: "Calculator & Start Plan" },
                { key: "my", label: "My Plan & Meal Planner" },
                { key: "menu", label: "4-Week Rotating Menu" },
            ],
            plannerStrategies: [
                { key: "high_protein", label: "Auto-Fill: High Protein" },
                { key: "low_carb_fat_burn", label: "Auto-Fill: Fat Burn Low-Cal" },
                { key: "tamil_traditional", label: "Auto-Fill: Tamil Millet & Tiffin" },
                { key: "pure_veg", label: "Auto-Fill: Pure Veg Clean" },
                { key: "balanced", label: "Reset: Chef 4-Wk Rotation" },
            ],
            swapModal: {
                open: false,
                sub: null,
                delivery: null,
                selectedMenuId: null,
                notes: "",
                search: "",
                prefFilter: "All",
            },
            menuItems: [],
            recipes: [],
            plannerWeekBySub: {},
            paletteSearch: "",
            palettePref: "All",
            paletteSlot: "All Slots",
            paletteRole: "all",
            draggedDish: null,
            dragOverDeliveryId: null,
            hoveredPortalDonut: null,
            selectedPaletteDish: null,
            busy: false,
            notice: "",
            noticeError: false,
            settings: {},
            plans: [],
            selectedPlanCode: "monthly",
            rotatingMenu: [],
            selectedWeek: 1,
            selectedDay: 1,
            selectedMenuPref: "Non-Veg",
            menuDays: [
                { num: 1, label: "Day 1 (Mon)" },
                { num: 2, label: "Day 2 (Tue)" },
                { num: 3, label: "Day 3 (Wed)" },
                { num: 4, label: "Day 4 (Thu)" },
                { num: 5, label: "Day 5 (Fri)" },
                { num: 6, label: "Day 6 (Sat)" },
            ],
            mySubs: [],
            submittedLead: null,
            proofFile: null,
            utrBySub: {},
            form: {
                name: "",
                phone: "",
                age: 28,
                gender: "MALE",
                fitness_goal: "Hitting my daily protein requirement",
                height_weight_raw: "175 cm / 72 kg",
                meal_preference: "Non-Veg",
                allergies_avoid: "None",
                medical_conditions: "Nothing",
                start_date: new Date().toISOString().slice(0, 10),
                meals_per_day: "1 Meal/Day",
                duration_days: 24,
                meal_slot: "Lunch",
                delivery_address: "",
                payment_method: "upi_qr",
                utr_reference: "",
                promo_code: "",
            },
        };
    },
    computed: {
        logged() {
            return this.$store.getters.authStatus;
        },
        isPublicForm() {
            return Boolean(this.$route?.meta?.publicFormMode);
        },
        sliderMin() {
            return Number(this.activePlan?.min_days || this.settings.slider_min_days || 1);
        },
        sliderMax() {
            return Number(this.activePlan?.max_days || this.settings.slider_max_days || 90);
        },
        quickDayPresets() {
            const p = this.activePlan;
            const presets = [p?.min_days, p?.days, 4, 7, 14, 24, 30, 60, p?.max_days]
                .map((n) => Number(n))
                .filter((d, i, arr) => d && !Number.isNaN(d) && arr.indexOf(d) === i && d >= this.sliderMin && d <= this.sliderMax)
                .sort((a, b) => a - b);
            return presets.length ? presets : [this.sliderMin, this.sliderMax];
        },
        displayPlans() {
            if (Array.isArray(this.plans) && this.plans.length > 0) {
                return this.plans;
            }
            return [
                { code: "trial", name: "Trial Plan", days: 4, rate_per_meal: Number(this.settings.trial_rate_per_meal || 250), badge: "Starter" },
                { code: "weekly", name: "Weekly Plan", days: 7, rate_per_meal: Number(this.settings.weekly_rate_per_meal || 220), badge: "Save 12%" },
                { code: "monthly", name: "Monthly Plan", days: 24, rate_per_meal: Number(this.settings.monthly_rate_per_meal || 200), badge: "Best Value" },
            ];
        },
        activePlan() {
            return this.displayPlans.find((p) => p.code === this.selectedPlanCode) || this.displayPlans[0];
        },
        activeRatePerMeal() {
            const plan = this.activePlan;
            let base = plan?.rate_per_meal ? Number(plan.rate_per_meal) : null;
            if (plan && String(this.form.meal_preference || "").toLowerCase() === "veg" && plan.veg_rate_per_meal) {
                base = Number(plan.veg_rate_per_meal);
            }
            if (base !== null) {
                const disc = Number(plan?.two_meal_discount_percent || 0);
                if (this.mealsPerDayInt >= 2 && disc > 0) {
                    return Math.round(base * (1 - Math.min(50, disc) / 100) * 100) / 100;
                }
                return base;
            }
            const d = Number(this.form.duration_days || 4);
            if (d <= 4) return Number(this.settings.trial_rate_per_meal || 250);
            if (d <= 12) return Number(this.settings.weekly_rate_per_meal || 220);
            if (d <= 20) return Number(this.settings.biweekly_rate_per_meal || 210);
            return Number(this.settings.monthly_rate_per_meal || 200);
        },
        mealsPerDayInt() {
            return String(this.form.meals_per_day).includes("2") ? 2 : 1;
        },
        totalMealsCount() {
            return Math.max(1, Number(this.form.duration_days || 1)) * this.mealsPerDayInt;
        },
        grossAmount() {
            return Math.round(this.totalMealsCount * this.activeRatePerMeal);
        },
        promoDiscountAmount() {
            const code = (this.form.promo_code || "").trim().toUpperCase();
            const expected = (this.settings.promo_code || "PURPLE15").trim().toUpperCase();
            const pct = Number(this.settings.promo_discount_percent || 15);
            if (code && code === expected && pct > 0) {
                return Math.round((this.grossAmount * pct) / 100);
            }
            return 0;
        },
        finalTotalAmount() {
            return Math.max(0, this.grossAmount - this.promoDiscountAmount);
        },
        totalSavingsAmount() {
            const baseline = Number(this.settings.trial_rate_per_meal || 250);
            const tierSavings = Math.max(0, Math.round((baseline - this.activeRatePerMeal) * this.totalMealsCount));
            return tierSavings + this.promoDiscountAmount;
        },
        weekMenu() {
            return this.rotatingMenu.filter((m) => Number(m.week_number) === this.selectedWeek);
        },
        dayMenuCards() {
            return this.rotatingMenu.filter(
                (m) =>
                    Number(m.week_number) === this.selectedWeek &&
                    Number(m.day_of_week) === this.selectedDay &&
                    m.meal_preference === this.selectedMenuPref
            );
        },
        swapMenuOptions() {
            const q = (this.swapModal.search || "").trim().toLowerCase();
            const seen = new Set();
            return this.rotatingMenu.filter((m) => {
                if (this.swapModal.prefFilter !== "All" && m.meal_preference !== this.swapModal.prefFilter) {
                    return false;
                }
                if (q && !String(m.meal_name || "").toLowerCase().includes(q)) {
                    return false;
                }
                const key = `${m.meal_name}|${m.meal_preference}`;
                if (seen.has(key)) return false;
                seen.add(key);
                return true;
            });
        },
        uniquePaletteDishes() {
            const seen = new Set();
            const out = [];
            this.rotatingMenu.forEach((m) => {
                const key = `${m.meal_name}|${m.meal_preference}`;
                if (seen.has(key)) return;
                seen.add(key);
                out.push({
                    ...m,
                    _paletteKey: `rm-${m.id}`,
                    _sourceType: "rotating_menu",
                });
            });
            (this.menuItems || []).forEach((it) => {
                const pref = Number(it.item_type) === 5 ? "Veg" : "Non-Veg";
                const key = `${it.name}|${pref}`;
                if (seen.has(key)) return;
                seen.add(key);
                out.push({
                    id: it.id,
                    meal_name: it.name,
                    meal_preference: pref,
                    meal_slot: "Lunch",
                    calories_kcal: it.calories_kcal || 480,
                    protein_g: it.protein_g || 28,
                    carbs_g: it.carbs_g || 46,
                    fat_g: it.fat_g || 14,
                    fiber_g: it.fiber_g || 7,
                    micronutrients: it.micronutrients || null,
                    dietary_tags: it.caution || "",
                    _paletteKey: `item-${it.id}`,
                    _sourceType: "item",
                });
            });
            return out;
        },
        filteredPaletteDishes() {
            const q = (this.paletteSearch || "").trim().toLowerCase();
            return this.uniquePaletteDishes.filter((m) => {
                if (this.palettePref !== "All" && m.meal_preference !== this.palettePref) {
                    return false;
                }
                if (this.paletteSlot !== "All Slots" && m.meal_slot && m.meal_slot !== this.paletteSlot) {
                    return false;
                }
                if (q && !String(m.meal_name || "").toLowerCase().includes(q) && !String(m.dietary_tags || "").toLowerCase().includes(q)) {
                    return false;
                }
                return true;
            });
        },
        filteredPortalRecipes() {
            const list = (this.recipes && this.recipes.length ? this.recipes : (this.menuItems || []))
                .map((r) => ({
                    id: r.id,
                    meal_name: r.name,
                    meal_preference: Number(r.item_type) === 5 ? "Veg" : "Non-Veg",
                    recipe_role: r.recipe_role || "combo",
                    serving_size: r.serving_size || "",
                    price: r.price || 0,
                    calories_kcal: r.calories_kcal || 0,
                    protein_g: r.protein_g || 0,
                    carbs_g: r.carbs_g || 0,
                    fat_g: r.fat_g || 0,
                    fiber_g: r.fiber_g || 0,
                    micronutrients: r.micronutrients || null,
                    dietary_tags: r.caution || "",
                    _paletteKey: `recipe-${r.id}`,
                    _sourceType: "recipe",
                }));
            const q = (this.paletteSearch || "").trim().toLowerCase();
            return list.filter((m) => {
                if (this.palettePref !== "All" && m.meal_preference !== this.palettePref) {
                    return false;
                }
                if (this.paletteRole !== "all" && String(m.recipe_role || "").toLowerCase() !== this.paletteRole) {
                    return false;
                }
                if (q && !String(m.meal_name || "").toLowerCase().includes(q) && !String(m.dietary_tags || "").toLowerCase().includes(q)) {
                    return false;
                }
                return true;
            });
        },
        todayMenuHighlights() {
            return this.rotatingMenu.slice(0, 4);
        },
        nutritionStats() {
            const matches = String(this.form.height_weight_raw || "").match(/(\d+(?:\.\d+)?)/g) || [];
            const heightCm = matches[0] ? Number(matches[0]) : 175;
            const weightKg = matches[1] ? Number(matches[1]) : 72;
            const hMeters = heightCm > 3 ? heightCm / 100 : 1.75;
            const bmi = hMeters > 0 ? (weightKg / (hMeters * hMeters)).toFixed(1) : null;
            const goal = String(this.form.fitness_goal || "").toLowerCase();
            let multiplier = 1.4;
            let calorieGuide = "Balanced 1,850 kcal/day maintenance target";
            if (goal.includes("weight loss")) {
                multiplier = 1.6;
                calorieGuide = "Deficit 1,450 kcal/day high-satiety target";
            } else if (goal.includes("bulk") || goal.includes("gaining")) {
                multiplier = 2.0;
                calorieGuide = "Surplus 2,350 kcal/day lean mass target";
            } else if (goal.includes("protein")) {
                multiplier = 1.9;
                calorieGuide = "High-protein 1,950 kcal/day performance target";
            }
            return {
                bmi,
                proteinTarget: Math.round(weightKg * multiplier),
                calorieGuide,
            };
        },
    },
    watch: {
        "$route.meta.publicFormMode"(val) {
            if (val) {
                this.tab = "onboard";
            }
        },
    },
    mounted() {
        if (this.isPublicForm) {
            this.tab = "onboard";
        }
        this.loadConfig();
        if (this.logged) {
            this.loadMySubscriptions();
        }
    },
    methods: {
        flash(msg, isError = false) {
            this.notice = msg;
            this.noticeError = isError;
        },
        selectCalculatorPlan(plan) {
            this.selectedPlanCode = plan.code;
            const min = Number(plan.min_days || this.settings.slider_min_days || 1);
            const max = Number(plan.max_days || this.settings.slider_max_days || 90);
            if (plan.days) {
                this.form.duration_days = Math.min(max, Math.max(min, Number(plan.days)));
            }
            if (plan.default_goal_type === "weight_loss") {
                this.form.fitness_goal = "Weight Loss";
            } else if (plan.default_goal_type === "weight_gain") {
                this.form.fitness_goal = "Gaining weight / Bulking";
            } else if (plan.default_goal_type === "eating_healthy") {
                this.form.fitness_goal = "Eating Healthy";
            } else if (plan.default_goal_type === "high_protein") {
                this.form.fitness_goal = "Hitting my daily protein requirement";
            }
            if (plan.allowed_slots === "both_required") {
                this.setMealsPerDay("2 Meal/Day");
            } else if (plan.allowed_slots === "lunch_only") {
                this.setMealsPerDay("1 Meal/Day");
                this.form.meal_slot = "Lunch";
            } else if (plan.allowed_slots === "dinner_only") {
                this.setMealsPerDay("1 Meal/Day");
                this.form.meal_slot = "Dinner";
            }
        },
        setMealsPerDay(val) {
            this.form.meals_per_day = val;
            if (String(val).includes("2")) {
                this.form.meal_slot = "Lunch & Dinner";
            } else if (this.form.meal_slot === "Lunch & Dinner") {
                this.form.meal_slot = "Lunch";
            }
        },
        setDays(days) {
            this.form.duration_days = Math.min(this.sliderMax, Math.max(this.sliderMin, Number(days)));
        },
        stepDays(delta) {
            this.setDays(Number(this.form.duration_days || this.sliderMin) + delta);
        },
        applyDefaultPromo() {
            this.form.promo_code = this.settings.promo_code || "PURPLE15";
        },
        scrollToForm() {
            this.$refs.onboardingFormCard?.scrollIntoView({ behavior: "smooth", block: "start" });
        },
        splitMealItems(str) {
            return String(str || "")
                .split(",")
                .map((s) => s.trim())
                .filter(Boolean);
        },
        async loadConfig() {
            const res = await axios.get("frontend/meal-subscriptions/config");
            this.settings = res.data.data.settings || {};
            this.plans = res.data.data.plans || [];
            this.rotatingMenu = res.data.data.rotating_menu || [];
            this.menuItems = res.data.data.menu_items || [];
            this.recipes = res.data.data.recipes || [];
            const preferred = this.displayPlans.find((p) => p.code === "monthly") || this.displayPlans[0];
            if (preferred) {
                this.selectedPlanCode = preferred.code;
                this.form.duration_days = preferred.days || this.settings.default_trial_days || 24;
            }
        },
        async loadMySubscriptions() {
            try {
                const res = await axios.get("frontend/meal-subscriptions/my");
                this.mySubs = res.data.data || [];
            } catch {
                // ignore if unauthenticated
            }
        },
        async submitOnboarding() {
            this.busy = true;
            try {
                const fd = new FormData();
                Object.entries(this.form).forEach(([k, v]) => {
                    if (v !== null && v !== undefined && v !== "") fd.append(k, v);
                });
                fd.append("plan_code", this.selectedPlanCode || "");
                fd.append("lead_source", this.isPublicForm ? "public_form" : "customer_portal");
                if (this.proofFile) {
                    fd.append("payment_proof", this.proofFile);
                }
                const res = await axios.post("frontend/meal-subscriptions/onboard", fd);
                this.submittedLead = res.data?.data || null;
                this.flash(
                    this.form.payment_method === "gateway"
                        ? "Subscription activated via Fit Panther gateway!"
                        : "Onboarding submitted! Admin will verify your UPI QR payment shortly."
                );
                if (this.logged) {
                    await this.loadMySubscriptions();
                    this.tab = "my";
                }
                return res;
            } catch (e) {
                this.flash(e.response?.data?.message || "Could not submit plan.", true);
            } finally {
                this.busy = false;
            }
        },
        async submitPortalQr(sub) {
            this.busy = true;
            try {
                await axios.post(`frontend/meal-subscriptions/${sub.id}/payment`, {
                    payment_method: "upi_qr",
                    utr_reference: this.utrBySub[sub.id] || "",
                });
                this.flash("UTR submitted for admin verification.");
                await this.loadMySubscriptions();
            } catch (e) {
                this.flash(e.response?.data?.message || "Payment submission failed.", true);
            } finally {
                this.busy = false;
            }
        },
        async payViaGateway(sub) {
            this.busy = true;
            try {
                await axios.post(`frontend/meal-subscriptions/${sub.id}/payment`, {
                    payment_method: "gateway",
                });
                this.flash("Gateway payment confirmed! Your meals are scheduled.");
                await this.loadMySubscriptions();
            } catch (e) {
                this.flash(e.response?.data?.message || "Gateway payment failed.", true);
            } finally {
                this.busy = false;
            }
        },
        async skipMyMeal(sub, delivery) {
            this.busy = true;
            try {
                await axios.post(`frontend/meal-subscriptions/${sub.id}/skip`, {
                    skip_date: delivery.delivery_date,
                    meal_slot: delivery.meal_slot,
                    reason: "Skipped from customer portal",
                });
                this.flash(`${delivery.meal_slot} on ${delivery.delivery_date} skipped and replacement slot added.`);
                await this.loadMySubscriptions();
            } catch (e) {
                this.flash(e.response?.data?.message || "Cutoff passed for this slot.", true);
            } finally {
                this.busy = false;
            }
        },
        async toggleMyPause(sub) {
            this.busy = true;
            try {
                await axios.post(`frontend/meal-subscriptions/${sub.id}/pause`, {
                    pause: sub.status !== "paused",
                });
                this.flash("Subscription pause state updated.");
                await this.loadMySubscriptions();
            } finally {
                this.busy = false;
            }
        },
        plannerStats(sub) {
            const rows = (sub.daily_deliveries || []).filter((d) => !["skipped", "cancelled"].includes(d.status));
            const totalProtein = rows.reduce((s, d) => s + Number(d.protein_g || 0), 0);
            const totalCal = rows.reduce((s, d) => s + Number(d.calories_kcal || 0), 0);
            return {
                avgCalories: rows.length ? Math.round(totalCal / rows.length) : 0,
                totalProtein,
                customCount: rows.filter((d) => !!d.is_customized).length,
            };
        },
        openSwapModal(sub, delivery) {
            this.swapModal = {
                open: true,
                sub,
                delivery,
                selectedMenuId: delivery.rotating_menu_id || null,
                notes: delivery.customization_notes || "",
                search: "",
                prefFilter: delivery.meal_preference || sub.meal_preference === "Veg" ? "Veg" : "All",
            };
        },
        async confirmSwapMeal() {
            if (!this.swapModal.sub || !this.swapModal.delivery) return;
            this.busy = true;
            try {
                await axios.post(`frontend/meal-subscriptions/${this.swapModal.sub.id}/planner/customize`, {
                    delivery_id: this.swapModal.delivery.id,
                    rotating_menu_id: this.swapModal.selectedMenuId,
                    customization_notes: this.swapModal.notes,
                });
                this.swapModal.open = false;
                this.flash("Meal updated in your subscription planner.");
                await this.loadMySubscriptions();
            } catch (e) {
                this.flash(e.response?.data?.message || "Cutoff passed for customizing this meal.", true);
            } finally {
                this.busy = false;
            }
        },
        async autoPlanSubscription(sub, strategy) {
            this.busy = true;
            try {
                await axios.post(`frontend/meal-subscriptions/${sub.id}/planner/auto-plan`, { strategy });
                this.flash("Meal planner schedule updated for your goal.");
                await this.loadMySubscriptions();
            } catch (e) {
                this.flash(e.response?.data?.message || "Failed to auto-plan schedule.", true);
            } finally {
                this.busy = false;
            }
        },
        canDropOnDelivery(d) {
            return d && (d.status === "scheduled" || d.status === "paused");
        },
        formatMicroBadges(micros) {
            if (!micros || typeof micros !== "object") return [];
            const labels = [];
            if (micros.iron_mg) labels.push(`Fe ${micros.iron_mg}mg`);
            if (micros.calcium_mg) labels.push(`Ca ${micros.calcium_mg}mg`);
            if (micros.vitamin_c_mg) labels.push(`VitC ${micros.vitamin_c_mg}mg`);
            if (micros.vitamin_d_iu) labels.push(`VitD ${micros.vitamin_d_iu}IU`);
            if (micros.magnesium_mg) labels.push(`Mg ${micros.magnesium_mg}mg`);
            if (micros.vitamin_b12_mcg) labels.push(`B12 ${micros.vitamin_b12_mcg}mcg`);
            return labels.slice(0, 4);
        },
        subscriptionWeeks(sub) {
            const rows = sub.daily_deliveries || [];
            if (!rows.length) return [];
            const firstMs = new Date(`${rows[0].delivery_date}T00:00:00`).getTime();
            const seen = new Map();
            rows.forEach((d) => {
                const ms = new Date(`${d.delivery_date}T00:00:00`).getTime();
                const wk = Math.max(1, Math.floor((ms - firstMs) / (7 * 86400000)) + 1);
                if (!seen.has(wk)) seen.set(wk, { week: wk, label: `Week ${wk}` });
            });
            return Array.from(seen.values());
        },
        getPlannerWeek(sub) {
            if (this.plannerWeekBySub[sub.id] !== undefined) {
                return this.plannerWeekBySub[sub.id];
            }
            const wks = this.subscriptionWeeks(sub);
            return wks[0]?.week || 1;
        },
        setPlannerWeek(subId, week) {
            this.plannerWeekBySub = { ...this.plannerWeekBySub, [subId]: week };
        },
        groupedWeekDeliveries(sub) {
            const rows = sub.daily_deliveries || [];
            if (!rows.length) return [];
            const activeWeek = this.getPlannerWeek(sub);
            const firstMs = new Date(`${rows[0].delivery_date}T00:00:00`).getTime();
            const filtered = activeWeek === 0
                ? rows
                : rows.filter((d) => {
                      const ms = new Date(`${d.delivery_date}T00:00:00`).getTime();
                      const wk = Math.max(1, Math.floor((ms - firstMs) / (7 * 86400000)) + 1);
                      return wk === activeWeek;
                  });
            const groups = [];
            const byDate = {};
            filtered.forEach((d) => {
                if (!byDate[d.delivery_date]) {
                    byDate[d.delivery_date] = { date: d.delivery_date, items: [] };
                    groups.push(byDate[d.delivery_date]);
                }
                byDate[d.delivery_date].items.push(d);
            });
            return groups;
        },
        formatDayHeader(dateStr) {
            try {
                const dt = new Date(`${dateStr}T00:00:00`);
                return dt.toLocaleDateString("en-IN", { weekday: "short", day: "2-digit", month: "short" });
            } catch {
                return dateStr;
            }
        },
        startDragDish(dish, e) {
            this.draggedDish = dish;
            if (e?.dataTransfer) {
                e.dataTransfer.effectAllowed = "copy";
                e.dataTransfer.setData("text/plain", dish._paletteKey || String(dish.id));
            }
        },
        endDragDish() {
            this.draggedDish = null;
            this.dragOverDeliveryId = null;
        },
        portalRiThumb(ri) {
            if (ri?.thumb) return ri.thumb;
            return "/images/fitpanther/default-dish-thumb.jpg";
        },
        onPortalThumbError(e) {
            const fallback = "/images/fitpanther/default-dish-thumb.jpg";
            if (e?.target && !e.target.src.endsWith(fallback)) {
                e.target.src = fallback;
            }
        },
        portalPieSectorPath(cx, cy, r, startDeg, endDeg) {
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
        portalSegForKey(d, key) {
            return this.portalDonutSegments(d).find((s) => s.key === key) || null;
        },
        portalDonutSegments(d) {
            const rows = this.portalSlotMacroRows(d);
            const cfg = {
                calories_kcal: { color: "#10B981", trackColor: "#D1FAE5" },
                protein_g: { color: "#F43F5E", trackColor: "#FFE4E6" },
                carbs_g: { color: "#7C3AED", trackColor: "#EDE9FE" },
                fat_g: { color: "#F59E0B", trackColor: "#FEF3C7" },
                fiber_g: { color: "#0EA5E9", trackColor: "#E0F2FE" },
            };
            const list = rows.filter((r) => cfg[r.key]);
            const sectorDeg = 360 / Math.max(1, list.length);
            const gapDeg = 5;
            const sweepMax = sectorDeg - gapDeg;
            return list.map((r, idx) => {
                const startDeg = idx * sectorDeg + gapDeg / 2;
                const endDeg = startDeg + sweepMax;
                const ratio = r.target > 0 ? Math.min(1, Math.max(0.08, r.actual / r.target)) : 0;
                return {
                    key: r.key,
                    label: r.label,
                    unit: r.unit,
                    actual: r.actual,
                    target: r.target,
                    color: cfg[r.key].color,
                    trackColor: cfg[r.key].trackColor,
                    bgPath: this.portalPieSectorPath(60, 60, 52, startDeg, endDeg),
                    fgPath: this.portalPieSectorPath(60, 60, 52, startDeg, startDeg + ratio * sweepMax),
                };
            });
        },
        portalTargetPct(actual, target) {
            const t = Number(target || 0);
            if (t <= 0) return 0;
            return Math.round((Number(actual || 0) / t) * 100);
        },
        portalTargetBarColor(actual, target) {
            const pct = this.portalTargetPct(actual, target);
            if (pct > 110) return "bg-rose-500";
            if (pct >= 85) return "bg-emerald-500";
            return "bg-[#5B21B6]";
        },
        portalSlotMacroRows(d) {
            const isDinner = String(d?.meal_slot || "").toLowerCase() === "dinner";
            const isVeg = String(d?.meal_preference || "").toLowerCase() === "veg";
            const def = isDinner
                ? (isVeg ? { calories_kcal: 460, protein_g: 25, carbs_g: 55, fat_g: 14, fiber_g: 11 } : { calories_kcal: 500, protein_g: 36, carbs_g: 50, fat_g: 15, fiber_g: 10 })
                : (isVeg ? { calories_kcal: 550, protein_g: 30, carbs_g: 65, fat_g: 16, fiber_g: 12 } : { calories_kcal: 600, protein_g: 42, carbs_g: 60, fat_g: 18, fiber_g: 10 });
            const t = d?.target_nutrition && typeof d.target_nutrition === "object" ? { ...def, ...d.target_nutrition } : def;
            return [
                { key: "calories_kcal", label: "Calories", unit: "", actual: Number(d?.calories_kcal || 0), target: Number(t.calories_kcal || 600) },
                { key: "protein_g", label: "Protein", unit: "g", actual: Number(d?.protein_g || 0), target: Number(t.protein_g || 40) },
                { key: "carbs_g", label: "Carbs", unit: "g", actual: Number(d?.carbs_g || 0), target: Number(t.carbs_g || 55) },
                { key: "fat_g", label: "Fats", unit: "g", actual: Number(d?.fat_g || 0), target: Number(t.fat_g || 18) },
                { key: "fiber_g", label: "Fiber", unit: "g", actual: Number(d?.fiber_g || 0), target: Number(t.fiber_g || 10) },
            ];
        },
        dayGroupTotals(items) {
            const active = (items || []).filter((d) => d.status !== "skipped");
            return active.reduce(
                (acc, d) => ({
                    calories_kcal: Math.round(acc.calories_kcal + Number(d.calories_kcal || 0)),
                    protein_g: Math.round((acc.protein_g + Number(d.protein_g || 0)) * 10) / 10,
                    carbs_g: Math.round((acc.carbs_g + Number(d.carbs_g || 0)) * 10) / 10,
                    fat_g: Math.round((acc.fat_g + Number(d.fat_g || 0)) * 10) / 10,
                }),
                { calories_kcal: 0, protein_g: 0, carbs_g: 0, fat_g: 0 }
            );
        },
        onPortalDragLeave(e, id) {
            if (!e?.currentTarget?.contains(e.relatedTarget) && this.dragOverDeliveryId === id) {
                this.dragOverDeliveryId = null;
            }
        },
        parsePortalPortion(ri) {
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
        effectivePortalPortionInput(ri) {
            const qty = Number(ri?.qty || 1);
            const base = this.parsePortalPortion(ri);
            if (base.hasNumeric) {
                return Math.round(base.amount * qty * 10) / 10;
            }
            return Math.round(qty * 100) / 100;
        },
        portalPortionUnit(ri) {
            const base = this.parsePortalPortion(ri);
            return base.hasNumeric ? base.unit : "×";
        },
        async adjustPortalRecipeQty(sub, delivery, recipeItem, delta) {
            const nextQty = Math.max(0.25, Math.round((Number(recipeItem.qty || 1) + delta) * 100) / 100);
            this.busy = true;
            try {
                await axios.post(`frontend/meal-subscriptions/${sub.id}/planner/customize`, {
                    delivery_id: delivery.id,
                    action: "set_qty",
                    item_id: recipeItem.item_id,
                    qty: nextQty,
                });
                await this.loadMySubscriptions();
            } catch (e) {
                this.flash(e.response?.data?.message || "Failed to update recipe portion.", true);
            } finally {
                this.busy = false;
            }
        },
        async setPortalPortionExact(sub, delivery, recipeItem, rawValue) {
            const num = Number(rawValue);
            if (Number.isNaN(num)) return;
            const base = this.parsePortalPortion(recipeItem);
            const nextQty = Math.max(
                0.25,
                Math.round((base.hasNumeric ? num / base.amount : num) * 100) / 100
            );
            this.busy = true;
            try {
                await axios.post(`frontend/meal-subscriptions/${sub.id}/planner/customize`, {
                    delivery_id: delivery.id,
                    action: "set_qty",
                    item_id: recipeItem.item_id,
                    qty: nextQty,
                });
                await this.loadMySubscriptions();
            } catch (e) {
                this.flash(e.response?.data?.message || "Failed to update portion.", true);
            } finally {
                this.busy = false;
            }
        },
        async removePortalRecipe(sub, delivery, recipeItem) {
            this.busy = true;
            try {
                await axios.post(`frontend/meal-subscriptions/${sub.id}/planner/customize`, {
                    delivery_id: delivery.id,
                    action: "remove_recipe",
                    item_id: recipeItem.item_id,
                });
                await this.loadMySubscriptions();
            } catch (e) {
                this.flash(e.response?.data?.message || "Cannot remove last recipe.", true);
            } finally {
                this.busy = false;
            }
        },
        async applyPaletteDishToDelivery(sub, delivery, dish) {
            if (!this.canDropOnDelivery(delivery) || !dish) return;
            this.busy = true;
            try {
                const payload = { delivery_id: delivery.id };
                if (dish._sourceType === "recipe" || dish._sourceType === "item") {
                    payload.item_id = dish.id;
                    payload.action = "add_recipe";
                } else {
                    payload.rotating_menu_id = dish.id;
                }
                await axios.post(`frontend/meal-subscriptions/${sub.id}/planner/customize`, payload);
                this.flash(`Added "${dish.meal_name}" to ${delivery.delivery_date} (${delivery.meal_slot}).`);
                await this.loadMySubscriptions();
            } catch (e) {
                this.flash(e.response?.data?.message || "Cutoff passed for customizing this meal.", true);
            } finally {
                this.busy = false;
            }
        },
        async dropDishOnDelivery(sub, delivery) {
            const dish = this.draggedDish;
            this.dragOverDeliveryId = null;
            this.draggedDish = null;
            if (!dish) return;
            await this.applyPaletteDishToDelivery(sub, delivery, dish);
        },
        async applySelectedPaletteDish(sub, delivery) {
            if (!this.selectedPaletteDish) return;
            await this.applyPaletteDishToDelivery(sub, delivery, this.selectedPaletteDish);
        },
    },
};
</script>

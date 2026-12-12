<template>
    <section class="py-10 bg-[#F7F7FC] min-h-screen">
        <div class="container">
            <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-pink-100 text-primary mb-2">
                        FitPanther × Zolo Food • Erode
                    </span>
                    <h1 class="text-2xl md:text-3xl font-bold text-heading">
                        Healthy Meal Plans, Trial &amp; Customer Portal
                    </h1>
                    <p class="text-sm text-paragraph mt-1">
                        Lunch skip cutoff: <b>{{ settings.lunch_cutoff_time }}</b> • Dinner skip cutoff: <b>{{ settings.dinner_cutoff_time }}</b>
                    </p>
                </div>
                <div class="flex gap-2">
                    <button v-for="t in portalTabs" :key="t.key" @click="tab = t.key"
                        :class="tab === t.key ? 'bg-primary text-white' : 'bg-white text-heading border'"
                        class="px-4 py-2 rounded-full text-xs font-semibold transition">
                        {{ t.label }}
                    </button>
                </div>
            </div>

            <div v-if="notice" class="mb-6 p-3.5 rounded-xl text-sm font-medium"
                :class="noticeError ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'">
                {{ notice }}
            </div>

            <!-- TAB 1: ONBOARDING & PLANS -->
            <div v-if="tab === 'onboard'" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white rounded-2xl p-6 shadow-xs">
                    <h2 class="text-lg font-bold text-heading mb-1">Start Your FitPanther Trial or Meal Plan</h2>
                    <p class="text-xs text-paragraph mb-5">
                        Same 14 health &amp; dietitian onboarding fields as our Google Form—synced directly to the kitchen.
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
                                <option value="MALE">MALE</option>
                                <option value="FEMALE">FEMALE</option>
                                <option value="PREFER NOT TO SAY">PREFER NOT TO SAY</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Fitness Goal *</label>
                            <select v-model="form.fitness_goal" class="w-full border rounded-lg px-3 py-2">
                                <option value="Weight Loss">Weight Loss</option>
                                <option value="Hitting my daily protein requirement">Hitting my daily protein requirement</option>
                                <option value="Eating Healthy">Eating Healthy</option>
                                <option value="Gaining weight / Bulking">Gaining weight / Bulking</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Height &amp; Weight *</label>
                            <input v-model="form.height_weight_raw" required type="text" placeholder="e.g. 175 cm / 72 kg" class="w-full border rounded-lg px-3 py-2" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Meal Preference *</label>
                            <select v-model="form.meal_preference" class="w-full border rounded-lg px-3 py-2">
                                <option value="Non-Veg">Non-Veg</option>
                                <option value="Veg">Veg</option>
                                <option value="Both">Both</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Medical Conditions *</label>
                            <select v-model="form.medical_conditions" class="w-full border rounded-lg px-3 py-2">
                                <option value="Nothing">Nothing</option>
                                <option value="Diabetes (Sugar)">Diabetes (Sugar)</option>
                                <option value="Thyroid Issues">Thyroid Issues</option>
                                <option value="Blood Pressure (High/Low)">Blood Pressure (High/Low)</option>
                                <option value="Lactose Intolerance / Milk Allergy">Lactose Intolerance / Milk Allergy</option>
                                <option value="Gastric / Acidity / Ulcer Problems">Gastric / Acidity / Ulcer Problems</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold mb-1">Any Allergies &amp; Foods to Avoid *</label>
                            <input v-model="form.allergies_avoid" required type="text" placeholder="e.g., nuts, milk, gluten, seafood, eggs, spicy foods (or None)" class="w-full border rounded-lg px-3 py-2" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Starting Date *</label>
                            <input v-model="form.start_date" required type="date" class="w-full border rounded-lg px-3 py-2" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Duration (Includes Trial) *</label>
                            <select v-model="form.duration_days" class="w-full border rounded-lg px-3 py-2">
                                <option :value="settings.default_trial_days || 4">{{ settings.default_trial_days || 4 }} Days (Trial Plan)</option>
                                <option :value="7">7 Days (Weekly)</option>
                                <option :value="14">14 Days</option>
                                <option :value="30">30 Days (Monthly)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Meal Plan *</label>
                            <select v-model="form.meals_per_day" class="w-full border rounded-lg px-3 py-2">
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
                            <label class="block text-xs font-semibold mb-1">Delivery Address (Erode) *</label>
                            <textarea v-model="form.delivery_address" required rows="2" class="w-full border rounded-lg px-3 py-2"></textarea>
                        </div>

                        <!-- Dual Payment Choice -->
                        <div class="md:col-span-2 p-4 rounded-xl bg-slate-50 border">
                            <div class="text-xs font-bold text-heading mb-2">Choose Payment Method</div>
                            <div class="flex flex-wrap gap-4 text-xs mb-3">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" v-model="form.payment_method" value="upi_qr" />
                                    Scan Admin UPI QR Code (Instant in Portal)
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" v-model="form.payment_method" value="gateway" />
                                    Pay via Zolo Food Gateway (Razorpay / UPI / Card)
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

                        <div class="md:col-span-2">
                            <button type="submit" :disabled="busy"
                                class="w-full md:w-auto px-6 py-3 rounded-full bg-primary text-white font-semibold hover:opacity-90">
                                {{ form.payment_method === 'gateway' ? 'Complete Onboarding & Pay Now' : 'Submit Plan & UPI Details' }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Sidebar: Admin UPI QR & Plan Summary -->
                <div class="space-y-4">
                    <div class="bg-white rounded-2xl p-5 shadow-xs text-center">
                        <h3 class="text-sm font-bold text-heading mb-1">Scan &amp; Pay via Admin UPI QR</h3>
                        <p class="text-xs text-paragraph mb-3">UPI ID: <b>{{ settings.upi_id || 'fitpanther@upi' }}</b></p>
                        <img v-if="settings.upi_qr_url" :src="settings.upi_qr_url" alt="Admin UPI QR"
                            class="w-48 h-48 mx-auto border rounded-xl p-2 bg-white object-contain" />
                        <p class="text-[11px] text-paragraph mt-3">
                            After scanning, enter your UTR or upload screenshot. Sales/Admin activates your meals in 1 click.
                        </p>
                    </div>
                    <div class="bg-white rounded-2xl p-5 shadow-xs">
                        <h3 class="text-sm font-bold text-heading mb-2">Available Plans</h3>
                        <div v-for="p in plans" :key="p.code" class="flex items-center justify-between py-2 border-b last:border-0 text-xs">
                            <div>
                                <div class="font-semibold">{{ p.name }}</div>
                                <div class="text-paragraph">{{ p.days }} days</div>
                            </div>
                            <div class="font-bold text-primary">₹{{ p.rate_per_meal }}/meal</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: MY SUBSCRIPTION & SKIP/PAUSE -->
            <div v-if="tab === 'my'" class="bg-white rounded-2xl p-6 shadow-xs">
                <div v-if="!logged" class="text-center py-8">
                    <p class="text-sm text-paragraph mb-4">Log in with your customer account (demo: <code>customer@example.com</code> / <code>123456</code>) to manage meals and skips.</p>
                    <router-link :to="{ name: 'auth.login' }" class="px-6 py-2.5 rounded-full bg-primary text-white text-sm font-semibold">
                        Log In
                    </router-link>
                </div>
                <div v-else-if="mySubs.length === 0" class="text-center py-8 text-sm text-paragraph">
                    No active subscription found yet. Start a Trial or Meal Plan in the first tab.
                </div>
                <div v-else class="space-y-6">
                    <div v-for="sub in mySubs" :key="sub.id" class="border rounded-2xl p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b pb-4">
                            <div>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase bg-pink-100 text-primary">
                                    {{ sub.is_trial ? 'Trial Plan' : sub.plan_code }}
                                </span>
                                <span class="ml-2 px-2.5 py-0.5 rounded-full text-xs font-bold uppercase bg-emerald-100 text-emerald-700">
                                    {{ sub.status }}
                                </span>
                                <h3 class="text-lg font-bold text-heading mt-1">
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
                                <div>Scan Admin UPI QR ({{ settings.upi_id }}) or pay via Zolo Food Gateway.</div>
                            </div>
                            <div class="flex flex-wrap gap-2 items-center text-xs">
                                <input v-model="utrBySub[sub.id]" type="text" placeholder="Enter UTR No." class="border rounded-lg px-2.5 py-1.5 bg-white" />
                                <button @click="submitPortalQr(sub)" class="px-3 py-1.5 rounded-lg bg-heading text-white font-semibold">Submit UTR</button>
                                <button @click="payViaGateway(sub)" class="px-3 py-1.5 rounded-lg bg-primary text-white font-semibold">Pay via Gateway</button>
                            </div>
                        </div>

                        <!-- Upcoming Scheduled Meals with Skip Lunch / Dinner -->
                        <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-3" v-if="sub.daily_deliveries?.length">
                            <div v-for="d in sub.daily_deliveries.slice(0, 12)" :key="d.id"
                                class="p-3 rounded-xl border text-xs flex items-center justify-between">
                                <div>
                                    <div class="font-bold text-heading">{{ d.delivery_date }} • {{ d.meal_slot }}</div>
                                    <div class="uppercase text-[10px] font-semibold mt-0.5"
                                        :class="d.status === 'skipped' ? 'text-red-600' : (d.status === 'delivered' ? 'text-emerald-600' : 'text-sky-700')">
                                        {{ d.status }}
                                    </div>
                                </div>
                                <button v-if="d.status === 'scheduled'" @click="skipMyMeal(sub, d)"
                                    class="px-2.5 py-1 rounded bg-red-50 text-red-700 border border-red-200 font-semibold hover:bg-red-100">
                                    Skip {{ d.meal_slot }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 3: 4-WEEK ROTATING MENU -->
            <div v-if="tab === 'menu'" class="bg-white rounded-2xl p-6 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <h2 class="text-lg font-bold text-heading">4-Week Rotating Menu</h2>
                    <div class="flex gap-2">
                        <button v-for="w in [1,2,3,4]" :key="w" @click="selectedWeek = w"
                            :class="selectedWeek === w ? 'bg-primary text-white' : 'bg-gray-100 text-heading'"
                            class="px-3 py-1.5 rounded-full text-xs font-semibold">
                            Week {{ w }}
                        </button>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div v-for="m in weekMenu" :key="m.id" class="p-3.5 rounded-xl border text-xs flex items-center justify-between">
                        <div>
                            <div class="font-bold text-heading">{{ m.meal_name }}</div>
                            <div class="text-paragraph">Day {{ m.day_of_week }} • {{ m.meal_slot }} • {{ m.meal_preference }}</div>
                        </div>
                        <div class="text-right font-semibold text-primary">
                            {{ m.calories_kcal }} kcal<br />
                            <span class="text-[11px] text-paragraph">{{ m.protein_g }}g P • {{ m.carbs_g }}g C • {{ m.fat_g }}g F</span>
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
                { key: "onboard", label: "Start Trial / Plan" },
                { key: "my", label: "My Plan & Skip Meals" },
                { key: "menu", label: "4-Week Rotating Menu" },
            ],
            busy: false,
            notice: "",
            noticeError: false,
            settings: {},
            plans: [],
            rotatingMenu: [],
            selectedWeek: 1,
            mySubs: [],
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
                duration_days: 4,
                meal_slot: "Lunch",
                delivery_address: "",
                payment_method: "upi_qr",
                utr_reference: "",
            },
        };
    },
    computed: {
        logged() {
            return this.$store.getters.authStatus;
        },
        weekMenu() {
            return this.rotatingMenu.filter((m) => Number(m.week_number) === this.selectedWeek);
        },
    },
    mounted() {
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
        async loadConfig() {
            const res = await axios.get("frontend/meal-subscriptions/config");
            this.settings = res.data.data.settings || {};
            this.plans = res.data.data.plans || [];
            this.rotatingMenu = res.data.data.rotating_menu || [];
            if (this.settings.default_trial_days) {
                this.form.duration_days = this.settings.default_trial_days;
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
                    if (v !== null && v !== undefined) fd.append(k, v);
                });
                if (this.proofFile) {
                    fd.append("payment_proof", this.proofFile);
                }
                const res = await axios.post("frontend/meal-subscriptions/onboard", fd);
                this.flash(
                    this.form.payment_method === "gateway"
                        ? "Subscription activated via gateway!"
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
    },
};
</script>

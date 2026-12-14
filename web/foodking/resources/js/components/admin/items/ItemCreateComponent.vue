<template>
    <LoadingComponent :props="loading" />
    <SmSidebarModalCreateComponent v-if="!hideTrigger" :props="addButton" @click="addReset" />

    <div id="sidebar" class="drawer" @click.stop>
        <div class="drawer-header">
            <h3 class="drawer-title">{{ props.form.is_recipe ? "Item & Individual Recipe" : $t("menu.items") }}</h3>
            <button class="fa-solid fa-xmark close-btn" @click="reset"></button>
        </div>
        <div class="drawer-body">
            <form @submit.prevent="save">
                <div class="form-row">
                    <div class="form-col-12 sm:form-col-6">
                        <div class="flex items-center justify-between">
                            <label for="name" class="db-field-title">{{ $t("label.name") }}</label>
                            <button v-if="aiStatus" type="button" @click="generateAiName" class="flex items-center text-xs cursor-pointer text-primary">
                                <i class="lab-fill-ai text-[#8B5CF6]"></i>
                                <span :class="aiNameLoading ? '' : 'hidden'" class="ai-text-animation" role="status">
                                    {{ $t("label.just_a_second") }}
                                </span>
                                <span :class="!aiNameLoading && !props.form.name ? '' : 'hidden'" class="btn-text">
                                    {{ $t("label.generate") }}
                                </span>
                                <span :class="!aiNameLoading && props.form.name ? '' : 'hidden'" class="btn-text">
                                    {{ $t("label.regenerate") }}
                                </span>
                            </button>
                        </div>
                        <input v-model="props.form.name" v-bind:class="errors.name ? 'invalid' : ''" type="text"
                            id="name" class="db-field-control">
                        <small class="db-field-alert" v-if="errors.name">{{ errors.name[0] }}</small>
                    </div>

                    <div class="form-col-6 sm:form-col-3">
                        <label for="price" class="db-field-title required">{{ $t("label.price") }}</label>
                        <input v-model="props.form.price" v-bind:class="errors.price ? 'invalid' : ''" type="text"
                            id="price" class="db-field-control">
                        <small class="db-field-alert" v-if="errors.price">{{ errors.price[0] }}</small>
                    </div>

                    <div class="form-col-6 sm:form-col-3">
                        <label for="cost_price" class="db-field-title">Approx Cost (₹)</label>
                        <input v-model="props.form.cost_price" v-bind:class="errors.cost_price ? 'invalid' : ''" type="number" step="0.01" min="0"
                            id="cost_price" placeholder="e.g. 55" class="db-field-control">
                        <small class="db-field-alert" v-if="errors.cost_price">{{ errors.cost_price[0] }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <div class="flex items-center justify-between gap-2">
                            <label for="item_category_id" class="db-field-title required">{{ $t("label.category") }}</label>
                            <button type="button" @click="showInstantCategory = !showInstantCategory"
                                class="text-[11px] font-bold text-primary hover:underline">
                                {{ showInstantCategory ? "Cancel" : "+ New Category" }}
                            </button>
                        </div>
                        <div v-if="showInstantCategory" class="flex gap-1.5 mb-2">
                            <input v-model="newCategoryName" type="text" placeholder="e.g. Protein Salads..."
                                class="db-field-control h-8 text-xs flex-1" @keyup.enter.prevent="createInstantCategory" />
                            <button type="button" @click="createInstantCategory" :disabled="instantCatSaving"
                                class="px-3 h-8 rounded-lg bg-primary text-white text-xs font-bold shrink-0">
                                {{ instantCatSaving ? "..." : "Add" }}
                            </button>
                        </div>
                        <vue-select class="db-field-control f-b-custom-select" id="item_category_id"
                            v-bind:class="errors.item_category_id ? 'invalid' : ''"
                            v-model="props.form.item_category_id" :options="itemCategories" label-by="name"
                            value-by="id" :closeOnSelect="true" :searchable="true" :clearOnClose="true" placeholder="--"
                            search-placeholder="--" />
                        <small class="db-field-alert" v-if="errors.item_category_id">{{
                            errors.item_category_id[0]
                            }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="tax_id" class="db-field-title">{{ $t("label.tax") }} ({{ $t("label.including")
                            }})</label>
                        <vue-select class="db-field-control f-b-custom-select" id="tax_id"
                            v-bind:class="errors.tax_id ? 'invalid' : ''" v-model="props.form.tax_id" :options="taxes"
                            label-by="code" value-by="id" :closeOnSelect="true" :searchable="true" :clearOnClose="true"
                            placeholder="--" search-placeholder="--" />
                        <small class="db-field-alert" v-if="errors.tax_id">{{ errors.tax_id[0] }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title">{{ $t("label.image") }}</label>
                        <input @change="changeImage" v-bind:class="errors.image ? 'invalid' : ''" id="image" type="file"
                            class="db-field-control" ref="imageProperty" accept="image/png, image/jpeg, image/jpg">
                        <small class="db-field-alert" v-if="errors.image">{{ errors.image[0] }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title" for="veg">{{ $t("label.item_type") }}</label>
                        <div class="db-field-radio-group">
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" v-model="props.form.item_type" id="veg"
                                        :value="enums.itemTypeEnum.VEG" class="custom-radio-field">
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="veg" class="db-field-label">{{ $t('label.veg') }}</label>
                            </div>
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" class="custom-radio-field" v-model="props.form.item_type"
                                        id="nonVeg" :value="enums.itemTypeEnum.NON_VEG">
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="nonVeg" class="db-field-label">{{ $t('label.non_veg') }}</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title" for="yes">{{ $t("label.is_featured") }}</label>
                        <div class="db-field-radio-group">
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" v-model="props.form.is_featured" id="yes"
                                        :value="enums.askEnum.YES" class="custom-radio-field">
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="yes" class="db-field-label">{{ $t('label.yes') }}</label>
                            </div>
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" class="custom-radio-field" v-model="props.form.is_featured"
                                        id="no" :value="enums.askEnum.NO">
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="no" class="db-field-label">{{ $t('label.no') }}</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title">{{ $t("label.status") }}</label>
                        <div class="db-field-radio-group">
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" v-model="props.form.status" id="active"
                                        :value="enums.statusEnum.ACTIVE" class="custom-radio-field">
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="active" class="db-field-label">{{ $t('label.active') }}</label>
                            </div>
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" class="custom-radio-field" v-model="props.form.status"
                                        id="inactive" :value="enums.statusEnum.INACTIVE">
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="inactive" class="db-field-label">{{ $t('label.inactive') }}</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-col-12">
                        <div class="flex items-center justify-between">
                            <label for="caution" class="db-field-title">{{ $t("label.caution") }}</label>
                            <button v-if="aiStatus" type="button" @click="generateAiCaution" class="flex items-center text-xs cursor-pointer text-primary">
                                <i class="lab-fill-ai text-[#8B5CF6]"></i>
                                <span :class="aiCautionLoading ? '' : 'hidden'" class="ai-text-animation" role="status">
                                    {{ $t("label.just_a_second") }}
                                </span>
                                <span :class="!aiCautionLoading && !props.form.caution ? '' : 'hidden'" class="btn-text">
                                    {{ $t("label.generate") }}
                                </span>
                                <span :class="!aiCautionLoading && props.form.caution ? '' : 'hidden'" class="btn-text">
                                    {{ $t("label.regenerate") }}
                                </span>
                            </button>
                        </div>
                        <textarea v-model="props.form.caution" v-bind:class="errors.caution ? 'invalid' : ''"
                            id="caution" rows="2" class="db-field-control"></textarea>
                        <small class="db-field-alert" v-if="errors.caution">{{
                            errors.caution[0]
                            }}</small>
                    </div>

                    <div class="form-col-12">
                        <div class="flex items-center justify-between">
                            <label for="description" class="db-field-title">{{ $t("label.description") }}</label>
                            <button v-if="aiStatus" type="button" @click="generateAiDescription" class="flex items-center text-xs cursor-pointer text-primary">
                                <i class="lab-fill-ai text-[#8B5CF6]"></i>
                                <span :class="aiDescriptionLoading ? '' : 'hidden'" class="ai-text-animation" role="status">
                                    {{ $t("label.just_a_second") }}
                                </span>
                                <span :class="!aiDescriptionLoading && !props.form.description ? '' : 'hidden'" class="btn-text">
                                    {{ $t("label.generate") }}
                                </span>
                                <span :class="!aiDescriptionLoading && props.form.description ? '' : 'hidden'" class="btn-text">
                                    {{ $t("label.regenerate") }}
                                </span>
                            </button>
                        </div>
                        <textarea v-model="props.form.description" v-bind:class="errors.description ? 'invalid' : ''"
                            id="description" class="db-field-control"></textarea>
                        <small class="db-field-alert" v-if="errors.description">{{
                            errors.description[0]
                            }}</small>
                    </div>

                    <div class="form-col-12 mt-2 p-3 rounded-xl bg-purple-50/70 border border-purple-200">
                        <label class="flex items-center gap-2 text-xs font-bold text-primary cursor-pointer mb-3 pb-2 border-b border-purple-200">
                            <input type="checkbox" v-model="props.form.is_recipe" />
                            <span>Available as Individual Recipe in Weekly Meal Planner</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <label class="db-field-title text-[11px]">Recipe Role</label>
                                    <button type="button" @click="showInstantRole = !showInstantRole"
                                        class="text-[11px] font-bold text-primary hover:underline">
                                        {{ showInstantRole ? "Cancel" : "+ New Role" }}
                                    </button>
                                </div>
                                <div v-if="showInstantRole" class="flex gap-1.5 mb-1.5">
                                    <input v-model="newRoleName" type="text" placeholder="e.g. soup, breakfast, drink..."
                                        class="db-field-control bg-white h-8 text-xs flex-1" @keyup.enter.prevent="addInstantRole" />
                                    <button type="button" @click="addInstantRole"
                                        class="px-3 h-8 rounded-lg bg-primary text-white text-xs font-bold shrink-0">
                                        Add
                                    </button>
                                </div>
                                <select v-model="props.form.recipe_role" class="db-field-control bg-white text-xs">
                                    <option v-for="ro in roleOptions" :key="ro.value" :value="ro.value">{{ ro.label }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="db-field-title text-[11px]">Serving Size (e.g. 150g / 2 pcs)</label>
                                <input v-model="props.form.serving_size" type="text" placeholder="150g / 2 pcs" class="db-field-control bg-white text-xs" />
                            </div>
                        </div>
                        <div class="text-xs font-bold uppercase tracking-wider text-primary mb-2">
                            Macronutrients (Per Serving)
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                            <div>
                                <label class="db-field-title text-[11px]">Calories (kcal)</label>
                                <input v-model.number="props.form.calories_kcal" type="number" min="0" placeholder="520" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title text-[11px]">Protein (g)</label>
                                <input v-model.number="props.form.protein_g" type="number" min="0" placeholder="38" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title text-[11px]">Carbs (g)</label>
                                <input v-model.number="props.form.carbs_g" type="number" min="0" placeholder="48" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title text-[11px]">Fats (g)</label>
                                <input v-model.number="props.form.fat_g" type="number" min="0" placeholder="14" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title text-[11px]">Fiber (g)</label>
                                <input v-model.number="props.form.fiber_g" type="number" min="0" placeholder="8" class="db-field-control bg-white" />
                            </div>
                        </div>

                        <div class="text-xs font-bold uppercase tracking-wider text-primary mt-3 mb-2">
                            Micronutrients (Vitamins &amp; Minerals)
                        </div>
                        <div class="grid grid-cols-3 gap-2" v-if="props.form.micronutrients">
                            <div>
                                <label class="db-field-title text-[11px]">Iron (mg)</label>
                                <input v-model.number="props.form.micronutrients.iron_mg" type="number" step="0.1" min="0" placeholder="4.2" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title text-[11px]">Calcium (mg)</label>
                                <input v-model.number="props.form.micronutrients.calcium_mg" type="number" step="1" min="0" placeholder="180" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title text-[11px]">Potassium (mg)</label>
                                <input v-model.number="props.form.micronutrients.potassium_mg" type="number" step="1" min="0" placeholder="540" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title text-[11px]">Sodium (mg)</label>
                                <input v-model.number="props.form.micronutrients.sodium_mg" type="number" step="1" min="0" placeholder="480" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title text-[11px]">Magnesium (mg)</label>
                                <input v-model.number="props.form.micronutrients.magnesium_mg" type="number" step="1" min="0" placeholder="95" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title text-[11px]">Zinc (mg)</label>
                                <input v-model.number="props.form.micronutrients.zinc_mg" type="number" step="0.1" min="0" placeholder="3.4" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title text-[11px]">Vitamin C (mg)</label>
                                <input v-model.number="props.form.micronutrients.vitamin_c_mg" type="number" step="1" min="0" placeholder="28" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title text-[11px]">Vitamin D (IU)</label>
                                <input v-model.number="props.form.micronutrients.vitamin_d_iu" type="number" step="1" min="0" placeholder="120" class="db-field-control bg-white" />
                            </div>
                            <div>
                                <label class="db-field-title text-[11px]">Vitamin B12 (mcg)</label>
                                <input v-model.number="props.form.micronutrients.vitamin_b12_mcg" type="number" step="0.1" min="0" placeholder="1.6" class="db-field-control bg-white" />
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="flex flex-wrap gap-3 mt-4">
                            <button type="submit" class="py-2 text-white db-btn bg-primary">
                                <i class="lab lab-save"></i>
                                <span>{{ $t("label.save") }}</span>
                            </button>
                            <button type="button" class="modal-btn-outline modal-close" @click="reset">
                                <i class="lab lab-close"></i>
                                <span>{{ $t("button.close") }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>
<script>
import axios from "axios";
import SmSidebarModalCreateComponent from "../components/buttons/SmSidebarModalCreateComponent";
import LoadingComponent from "../components/LoadingComponent";
import itemTypeEnum from "../../../enums/modules/itemTypeEnum";
import askEnum from "../../../enums/modules/askEnum";
import statusEnum from "../../../enums/modules/statusEnum";
import alertService from "../../../services/alertService";
import appService from "../../../services/appService";

export default {
    name: "ItemCreateComponent",
    components: { SmSidebarModalCreateComponent, LoadingComponent },
    props: {
        props: { type: Object, required: true },
        hideTrigger: { type: Boolean, default: false },
    },
    emits: ['saved'],
    data() {
        return {
            loading: {
                isActive: false
            },
            showInstantCategory: false,
            newCategoryName: "",
            instantCatSaving: false,
            showInstantRole: false,
            newRoleName: "",
            customRecipeRoles: [],
            aiNameLoading: false,
            aiDescriptionLoading: false,
            aiCautionLoading: false,
            enums: {
                statusEnum: statusEnum,
                itemTypeEnum: itemTypeEnum,
                askEnum: askEnum,
                statusEnumArray: {
                    [statusEnum.ACTIVE]: this.$t("label.active"),
                    [statusEnum.INACTIVE]: this.$t("label.inactive")
                },
                itemTypeEnumArray: {
                    [itemTypeEnum.VEG]: this.$t("label.veg"),
                    [itemTypeEnum.NON_VEG]: this.$t("label.non_veg")
                },
                askEnumArray: {
                    [askEnum.YES]: this.$t("label.yes"),
                    [askEnum.NO]: this.$t("label.no")
                }
            },
            image: "",
            errors: {},
        }
    },
    computed: {
        addButton: function () {
            return { title: this.$t('button.add_item') };
        },
        itemCategories: function () {
            return this.$store.getters['itemCategory/lists'];
        },
        taxes: function () {
            return this.$store.getters['tax/lists'];
        },
        aiStatus: function () {
            return this.$store.getters['ai/status'];
        },
        roleOptions: function () {
            const base = [
                { value: "protein", label: "Protein Main" },
                { value: "base", label: "Grain / Millet Base" },
                { value: "veggie", label: "Veggie / Greens" },
                { value: "side", label: "Salad / Side" },
                { value: "combo", label: "Combo Bowl" },
            ];
            const seen = new Set(base.map((o) => o.value));
            (this.customRecipeRoles || []).forEach((r) => {
                if (r && !seen.has(r.value)) {
                    seen.add(r.value);
                    base.push(r);
                }
            });
            const cur = String(this.props?.form?.recipe_role || "").trim();
            if (cur && !seen.has(cur)) {
                base.push({ value: cur, label: cur.charAt(0).toUpperCase() + cur.slice(1) });
            }
            return base;
        },
    },
    mounted() {
        this.loading.isActive = true;
        this.$store.dispatch('itemCategory/lists', {
            order_column: 'sort',
            order_type: 'asc',
            status: statusEnum.ACTIVE
        }).then((res) => {
            if (this.props?.form?.is_recipe && !this.props?.form?.item_category_id) {
                const cats = res?.data?.data || this.$store.getters['itemCategory/lists'] || [];
                const found = cats.find((c) => c.slug === 'fitpanther-individual-recipes') || cats[0];
                if (found?.id) {
                    this.props.form.item_category_id = found.id;
                }
            }
        }).catch(() => {});
        this.$store.dispatch('tax/lists', {
            order_column: 'id',
            order_type: 'asc'
        });
        this.$store.dispatch('ai/fetchStatus').then((res) => {
            this.loading.isActive = false;
        }).catch((err) => {
            this.loading.isActive = false;
        });
        this.loading.isActive = false;
    },
    methods: {
        changeImage: function (e) {
            this.image = e.target.files[0];
        },
        createInstantCategory: async function () {
            const name = (this.newCategoryName || "").trim();
            if (!name) return;
            this.instantCatSaving = true;
            try {
                const res = await axios.post("admin/setting/item-category", {
                    name,
                    status: statusEnum.ACTIVE,
                });
                const created = res.data?.data;
                await this.$store.dispatch("itemCategory/lists", {
                    order_column: "sort",
                    order_type: "asc",
                    status: statusEnum.ACTIVE,
                });
                if (created?.id) {
                    this.props.form.item_category_id = created.id;
                }
                this.newCategoryName = "";
                this.showInstantCategory = false;
                alertService.success(`Category "${name}" added & selected.`);
            } catch (err) {
                alertService.error(err.response?.data?.errors?.name?.[0] || err.response?.data?.message || "Failed to add category.");
            } finally {
                this.instantCatSaving = false;
            }
        },
        addInstantRole: function () {
            const raw = (this.newRoleName || "").trim();
            if (!raw) return;
            const slug = raw.toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
            if (!slug) return;
            if (!this.customRecipeRoles.some((r) => r.value === slug)) {
                this.customRecipeRoles.push({ value: slug, label: raw });
            }
            this.props.form.recipe_role = slug;
            this.newRoleName = "";
            this.showInstantRole = false;
        },
        blankMicros: function () {
            return {
                iron_mg: null,
                calcium_mg: null,
                potassium_mg: null,
                sodium_mg: null,
                magnesium_mg: null,
                zinc_mg: null,
                vitamin_c_mg: null,
                vitamin_d_iu: null,
                vitamin_b12_mcg: null,
            };
        },
        reset: function () {
            appService.sideDrawerHide();
            this.$store.dispatch('item/reset').then().catch();
            this.errors = {};
            this.$props.props.form = {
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
                is_recipe: false,
                recipe_role: "protein",
                serving_size: "",
                micronutrients: this.blankMicros(),
                is_featured: askEnum.YES,
                item_type: itemTypeEnum.VEG,
                item_category_id: null,
                tax_id: null,
                status: statusEnum.ACTIVE,
            };
            if (this.image) {
                this.image = "";
                if (this.$refs.imageProperty) {
                    this.$refs.imageProperty.value = null;
                }
            }
        },
        addReset: function () {
            this.$store.dispatch('item/reset').then().catch();
            this.errors = {};
            this.$props.props.form = {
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
                is_recipe: false,
                recipe_role: "protein",
                serving_size: "",
                micronutrients: this.blankMicros(),
                is_featured: askEnum.YES,
                item_type: itemTypeEnum.VEG,
                item_category_id: null,
                tax_id: null,
                status: statusEnum.ACTIVE,
            };
            if (this.image) {
                this.image = "";
                if (this.$refs.imageProperty) {
                    this.$refs.imageProperty.value = null;
                }
            }
        },
        save: function () {
            try {
                const fd = new FormData();
                fd.append('name', this.props.form.name || '');
                fd.append('price', this.props.form.price ?? '');
                if (this.props.form.cost_price !== '' && this.props.form.cost_price !== null && this.props.form.cost_price !== undefined) {
                    fd.append('cost_price', this.props.form.cost_price);
                }
                fd.append('item_category_id', this.props.form.item_category_id == null ? '' : this.props.form.item_category_id);
                fd.append('tax_id', this.props.form.tax_id == null ? '' : this.props.form.tax_id);
                fd.append('item_type', this.props.form.item_type);
                fd.append('is_featured', this.props.form.is_featured);
                fd.append('description', this.props.form.description || '');
                fd.append('caution', this.props.form.caution || '');
                ['calories_kcal', 'protein_g', 'carbs_g', 'fat_g', 'fiber_g'].forEach((k) => {
                    const v = this.props.form[k];
                    if (v !== '' && v !== null && v !== undefined) {
                        fd.append(k, v);
                    }
                });
                fd.append('is_recipe', this.props.form.is_recipe ? '1' : '0');
                if (this.props.form.recipe_role) {
                    fd.append('recipe_role', this.props.form.recipe_role);
                }
                if (this.props.form.serving_size) {
                    fd.append('serving_size', this.props.form.serving_size);
                }
                if (this.props.form.micronutrients) {
                    const cleanMicros = {};
                    Object.entries(this.props.form.micronutrients).forEach(([k, v]) => {
                        if (v !== '' && v !== null && v !== undefined) {
                            cleanMicros[k] = Number(v);
                        }
                    });
                    fd.append('micronutrients', JSON.stringify(cleanMicros));
                }
                fd.append('order', 1);
                fd.append('status', this.props.form.status);
                if (this.image) {
                    fd.append('image', this.image);
                }
                const tempId = this.$store.getters['item/temp'].temp_id;
                const searchParams = this.props.search || {
                    paginate: 1,
                    page: 1,
                    per_page: 10,
                    order_column: 'id',
                    order_type: 'desc',
                };
                this.loading.isActive = true;
                this.$store.dispatch('item/save', {
                    form: fd,
                    search: searchParams
                }).then((res) => {
                    appService.sideDrawerHide();
                    this.loading.isActive = false;
                    alertService.successFlip((tempId === null ? 0 : 1), this.$t('menu.items'));
                    this.props.form = {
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
                        is_recipe: false,
                        recipe_role: "protein",
                        serving_size: "",
                        micronutrients: this.blankMicros(),
                        is_featured: askEnum.YES,
                        item_type: itemTypeEnum.VEG,
                        item_category_id: null,
                        tax_id: null,
                        status: statusEnum.ACTIVE,
                    };
                    this.image = "";
                    this.errors = {};
                    if (this.$refs.imageProperty) {
                        this.$refs.imageProperty.value = null;
                    }
                    this.$emit('saved', res.data?.data);
                }).catch((err) => {
                    this.loading.isActive = false;
                    this.errors = {};
                    if (err.response && err.response.data && err.response.data.errors) {
                        this.errors = err.response.data.errors;
                    } else {
                        alertService.error(err.response?.data?.message || err.message);
                    }
                })
            } catch (err) {
                this.loading.isActive = false;
                alertService.error(err)
            }
        },
        generateAiName: function () {
            if (!this.props.form.name) {
                alertService.warning(this.$t('message.item_name_is_required_to_generate_name'));
                return;
            }
            this.aiNameLoading = true;
            this.$store.dispatch("ai/fetchName", { name: this.props.form.name }).then((res) => {
                this.aiNameLoading = false;
                if (res.data.data) {
                    this.props.form.name = res.data.data;
                }
            }).catch((err) => {
                this.aiNameLoading = false;
                alertService.error(err.response?.data?.message || err.message);
            });
        },
        generateAiDescription: function () {
            if (!this.props.form.name) {
                alertService.warning(this.$t('message.item_name_is_required_to_generate_description'));
                return;
            }
            this.aiDescriptionLoading = true;
            this.$store.dispatch("ai/fetchDescription", { name: this.props.form.name }).then((res) => {
                this.aiDescriptionLoading = false;
                if (res.data.data) {
                    this.props.form.description = res.data.data;
                }
            }).catch((err) => {
                this.aiDescriptionLoading = false;
                alertService.error(err.response?.data?.message || err.message);
            });
        },
        generateAiCaution: function () {
            if (!this.props.form.name) {
                alertService.warning(this.$t('message.item_name_is_required_to_generate_caution'));
                return;
            }
            this.aiCautionLoading = true;
            this.$store.dispatch("ai/fetchCaution", { name: this.props.form.name }).then((res) => {
                this.aiCautionLoading = false;
                if (res.data.data) {
                    this.props.form.caution = res.data.data;
                }
            }).catch((err) => {
                this.aiCautionLoading = false;
                alertService.error(err.response?.data?.message || err.message);
            });
        },
    }
}
</script>

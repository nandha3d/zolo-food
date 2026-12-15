<template>
    <aside class="db-sidebar"
        :class="$route.path.includes('kitchen-display-system') || $route.path.includes('order-status-screen') ? 'hidden' : ''">
        <div class="db-sidebar-header">
            <router-link class="w-36 block" :to="{ name: 'frontend.home' }">
                <img class="h-10 w-auto object-contain" :src="setting.theme_footer_logo || setting.theme_logo" alt="FitPanther">
            </router-link>
            <button @click.prevent="handleSidebar" class="lg:hidden fa-solid fa-xmark xmark-btn close-db-menu text-white"></button>
        </div>
        <!--        {{ menus }}-->
        <nav class="db-sidebar-nav flex-1">
            <ul class="db-sidebar-nav-list" v-if="menus.length > 0" v-for="menu in menus" :key="menu">
                <li class="db-sidebar-nav-item" v-if="menu.url === '#'" @click.prevent="sidebarActive($event)">
                    <a href="javascript:void(0);" class="db-sidebar-nav-title">
                        {{ $t('menu.' + menu.language) }}
                    </a>
                </li>

                <li class="db-sidebar-nav-item" v-else @click.prevent="sidebarActive($event)">
                    <router-link :to="'/admin/' + menu.url" class="db-sidebar-nav-menu">
                        <i class="text-sm" :class="menu.icon"></i>
                        <span class="text-sm flex-auto">{{ $t('menu.' + menu.language) }}</span>
                    </router-link>
                </li>

                <li class="db-sidebar-nav-item" v-if="menu.children" v-for="children in menu.children"
                    @click.prevent="sidebarActive($event)">
                    <router-link :to="'/admin/' + children.url" class="db-sidebar-nav-menu">
                        <i class="text-sm" :class="children.icon"></i>
                        <span class="text-sm flex-auto">{{ $t('menu.' + children.language) }}</span>
                    </router-link>
                </li>
            </ul>
        </nav>
        <div class="mt-4 pt-4 border-t border-white/15 shrink-0 flex items-end justify-between gap-2 px-1">
            <svg viewBox="0 0 64 64" class="w-12 h-12 text-purple-200/80 shrink-0" fill="currentColor">
                <circle cx="38" cy="12" r="5" />
                <path d="M28 21l8 4 9-5 3 4-11 7-6-3-5 8 10 6-4 14-5-2 3-10-10-6-8 10-4-3 10-13 5-8-9-2-6 6-3-3 8-9 11 2z" />
            </svg>
            <div class="text-right leading-tight pb-1">
                <div class="text-xs font-extrabold italic text-white">Eat Healthy</div>
                <div class="text-xs font-bold italic text-[#FACC15]">Live Better</div>
            </div>
        </div>
    </aside>
</template>

<script>
export default {
    name: "BackendMenuComponent",
    data: function () {
        return {
            activeParentId: 1,
            activeChildId: 0,
            sidebarOpen: false,
        }
    },
    computed: {
        setting: function () {
            return this.$store.getters['frontendSetting/lists'];
        },
        menus: function () {
            const raw = Array.isArray(this.$store.getters.authMenu) ? this.$store.getters.authMenu : [];
            const hidden = new Set([
                "dining-tables",
                "subscribers",
                "meal-subscriptions",
                "meal-subscriptions/leads",
                "meal-subscriptions/subscribers",
                "meal-subscriptions/kitchen",
                "meal-subscriptions/meal-planning",
                "meal-subscriptions/plans",
            ]);

            let hadSubAccess = false;
            const filtered = raw
                .filter((m) => {
                    if (m?.url === "meal-subscriptions" || m?.language === "meal_subscriptions") {
                        hadSubAccess = true;
                        return false;
                    }
                    return !hidden.has(m?.url);
                })
                .map((m) => {
                    const copy = { ...m };
                    if (Array.isArray(copy.children)) {
                        copy.children = copy.children.filter((c) => !hidden.has(c?.url));
                    }
                    return copy;
                });

            const perms = this.$store.getters.authPermission || {};
            const hasPerm = Array.isArray(perms)
                ? perms.some((p) => p?.url === "meal-subscriptions" && p?.access)
                : Boolean(perms["meal-subscriptions"]);

            if (hadSubAccess || hasPerm || raw.length > 0) {
                const subGroup = {
                    id: 9300,
                    name: "Meal Subscriptions",
                    language: "meal_subscriptions",
                    url: "#",
                    icon: "lab lab-reserve-line",
                    priority: 15,
                    status: 1,
                    children: [
                        {
                            id: 9301,
                            name: "New Leads (CRM)",
                            language: "meal_subscription_leads",
                            url: "meal-subscriptions/leads",
                            icon: "fa-solid fa-user-plus",
                            priority: 15,
                            status: 1,
                        },
                        {
                            id: 9302,
                            name: "Active Subscribers",
                            language: "meal_subscription_subscribers",
                            url: "meal-subscriptions/subscribers",
                            icon: "fa-solid fa-users",
                            priority: 15,
                            status: 1,
                        },
                        {
                            id: 9303,
                            name: "Kitchen Dashboard",
                            language: "meal_subscription_kitchen",
                            url: "meal-subscriptions/kitchen",
                            icon: "fa-solid fa-fire-burner",
                            priority: 15,
                            status: 1,
                        },
                        {
                            id: 9304,
                            name: "Meal Planning",
                            language: "meal_subscription_planning",
                            url: "meal-subscriptions/meal-planning",
                            icon: "fa-regular fa-calendar-days",
                            priority: 15,
                            status: 1,
                        },
                        {
                            id: 9305,
                            name: "Subscription Plans",
                            language: "meal_subscription_plans",
                            url: "meal-subscriptions/plans",
                            icon: "fa-solid fa-sliders",
                            priority: 15,
                            status: 1,
                        },
                    ],
                };
                const itemsIdx = filtered.findIndex((m) => m.url === "items");
                const insertAt = itemsIdx >= 0 ? itemsIdx + 1 : 0;
                filtered.splice(insertAt, 0, subGroup);
            }
            return filtered;
        },
        sidebar() {
            return this.$store.getters['globalState/lists'].topSidebar;
        },
    },
    mounted() {
        this.defaultSidebarActive();

    },
    methods: {
        sidebarActive: function (e) {
            const activeMenu = document.querySelector('.db-sidebar-nav-item.active');
            if (activeMenu) {
                activeMenu.classList.remove('active');
            }
            e?.currentTarget?.classList?.add('active');
        },
        defaultSidebarActive: function () {
            if (document?.querySelector(".db-sidebar-nav-menu")?.classList?.contains("active")) {
                document?.querySelector('.db-sidebar-nav-menu')?.parentElement?.classList?.add('active');
            } else {
                document?.querySelector('.router-link-exact-active')?.parentElement?.classList?.add('active');
            }
        },
        handleSidebar: function () {
            this.sidebarOpen = !this.sidebar;
            this.$store.dispatch("globalState/set", { topSidebar: this.sidebarOpen });

            if (document?.querySelector(".db-sidebar")?.classList?.contains("active")) {
                document?.querySelector(".db-main")?.classList?.remove("expand");
                document?.querySelector(".db-sidebar")?.classList?.remove("active");
            } else {
                document?.querySelector(".db-sidebar")?.classList?.add("active");
                document?.querySelector(".db-main")?.classList?.add("expand");
            }
        },
    }
}
</script>
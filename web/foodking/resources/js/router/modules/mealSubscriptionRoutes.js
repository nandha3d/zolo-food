const MealSubscriptionDashboardComponent = () =>
    import("../../components/admin/mealSubscriptions/MealSubscriptionDashboardComponent");

export default [
    {
        path: "/admin/meal-subscriptions",
        name: "admin.mealSubscriptions",
        redirect: { name: "admin.mealSubscriptions.subscribers" },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "meal-subscriptions",
            breadcrumb: "meal_subscriptions",
        },
    },
    {
        path: "/admin/meal-subscriptions/leads",
        component: MealSubscriptionDashboardComponent,
        name: "admin.mealSubscriptions.leads",
        props: { section: "leads" },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "meal-subscriptions",
            breadcrumb: "meal_subscription_leads",
        },
    },
    {
        path: "/admin/meal-subscriptions/subscribers",
        component: MealSubscriptionDashboardComponent,
        name: "admin.mealSubscriptions.subscribers",
        props: { section: "subscribers" },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "meal-subscriptions",
            breadcrumb: "meal_subscription_subscribers",
        },
    },
    {
        path: "/admin/meal-subscriptions/kitchen",
        component: MealSubscriptionDashboardComponent,
        name: "admin.mealSubscriptions.kitchen",
        props: { section: "kitchen" },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "meal-subscriptions",
            breadcrumb: "meal_subscription_kitchen",
        },
    },
    {
        path: "/admin/meal-subscriptions/meal-planning",
        component: MealSubscriptionDashboardComponent,
        name: "admin.mealSubscriptions.planning",
        props: { section: "menu" },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "meal-subscriptions",
            breadcrumb: "meal_subscription_planning",
        },
    },
    {
        path: "/admin/meal-subscriptions/plans",
        component: MealSubscriptionDashboardComponent,
        name: "admin.mealSubscriptions.plans",
        props: { section: "settings" },
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "meal-subscriptions",
            breadcrumb: "meal_subscription_plans",
        },
    },
];

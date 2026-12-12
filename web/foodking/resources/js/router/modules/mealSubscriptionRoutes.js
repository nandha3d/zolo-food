const MealSubscriptionDashboardComponent = () =>
    import("../../components/admin/mealSubscriptions/MealSubscriptionDashboardComponent");

export default [
    {
        path: "/admin/meal-subscriptions",
        component: MealSubscriptionDashboardComponent,
        name: "admin.mealSubscriptions",
        meta: {
            isFrontend: false,
            auth: true,
            permissionUrl: "meal-subscriptions",
            breadcrumb: "meal_subscriptions",
        },
    },
];

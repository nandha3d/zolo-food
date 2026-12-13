// ignore_for_file: sort_child_properties_last, deprecated_member_use

import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:get/get.dart';
import 'package:get_storage/get_storage.dart';
import 'package:shimmer/shimmer.dart';
import '../../../../util/constant.dart';
import '../../../../widget/loader.dart';
import '../../offer/controllers/offer_controller.dart';
import '../../live_tracking/views/live_tracking_view.dart';
import '../../meal_plans/controllers/meal_plan_controller.dart';
import '../../meal_plans/views/meal_plan_view.dart';
import '../../search/views/search_view.dart';
import '../controllers/home_controller.dart';
import '../widget/active_order_status.dart';
import '../widget/featured_item_section.dart';
import '../widget/home_menu_section.dart';
import '../widget/home_offer_section.dart';
import '../widget/home_vew_shimmer.dart';
import '../widget/popular_item_section.dart';

class HomeView extends StatefulWidget {
  final void Function(int planTab)? onOpenPlans;
  const HomeView({super.key, this.onOpenPlans});
  @override
  State<HomeView> createState() => _HomeViewState();
}

class _HomeViewState extends State<HomeView> {
  final box = GetStorage();
  @override
  void initState() {
    Future.delayed(Duration.zero, () {
      Get.find<HomeController>().getBranchList();
      Get.find<HomeController>().getCategoryList();
      Get.find<HomeController>().getPopularItemDataList();
      Get.find<HomeController>().getFeaturedItemDataList();
      Get.find<OfferController>().getOfferList();

      if (box.read('isLogedIn') == true) {
        Get.find<HomeController>().getActiveOrderList();
      }
      if (Get.isRegistered<MealPlanController>()) {
        Get.find<MealPlanController>().loadAll();
      }
    });
    super.initState();
  }

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: GetBuilder<HomeController>(
        builder:
            (homeController) => Stack(
              children: [
                Scaffold(
                  backgroundColor: Colors.white,
                  appBar: AppBar(
                    leadingWidth: 100.w,
                    leading: Padding(
                      padding: EdgeInsets.only(left: 16.w, right: 16.w),
                      child: Image.asset(Images.logo, width: 85.w),
                    ),
                    centerTitle: false,
                    elevation: 0,
                    backgroundColor: Colors.white,
                  ),
                  body: GetBuilder<HomeController>(
                    builder:
                        (homeController) => Stack(
                          children: [
                            Padding(
                              padding:
                                  homeController.activeOrderData.isEmpty ||
                                          box.read('isLogedIn') == false
                                      ? EdgeInsets.only(left: 16.h, right: 16.h)
                                      : EdgeInsets.only(
                                        left: 16.h,
                                        right: 16.h,
                                        bottom: 100.h,
                                      ),
                              child: Column(
                                children: [
                                  SizedBox(
                                    child:
                                        homeController.loader
                                            ? Shimmer.fromColors(
                                              baseColor: Colors.grey[200]!,
                                              highlightColor: Colors.grey[300]!,
                                              child: Container(
                                                height: 52.h,
                                                decoration: BoxDecoration(
                                                  borderRadius:
                                                      BorderRadius.circular(
                                                        16.r,
                                                      ),
                                                  color: Colors.white,
                                                ),
                                              ),
                                            )
                                            : SizedBox(
                                              child: TextField(
                                                showCursor: true,
                                                readOnly: true,
                                                onTap: () {
                                                  Get.to(
                                                    () => const SearchView(),
                                                  );
                                                },
                                                decoration: InputDecoration(
                                                  contentPadding:
                                                      EdgeInsets.symmetric(
                                                        horizontal: 0.w,
                                                        vertical: 0.h,
                                                      ),
                                                  hintText: "SEARCH".tr,
                                                  hintStyle: const TextStyle(
                                                    color: AppColor.gray,
                                                  ),
                                                  prefixIcon: SizedBox(
                                                    child: Padding(
                                                      padding: EdgeInsets.all(
                                                        12.r,
                                                      ),
                                                      child: SvgPicture.asset(
                                                        Images.iconSearch,
                                                        fit: BoxFit.cover,
                                                        color: AppColor.gray,
                                                        height: 16.h,
                                                        width: 16.w,
                                                      ),
                                                    ),
                                                  ),
                                                  filled: true,
                                                  fillColor: AppColor.itembg,
                                                  focusedBorder:
                                                      OutlineInputBorder(
                                                        borderRadius:
                                                            BorderRadius.all(
                                                              Radius.circular(
                                                                12.r,
                                                              ),
                                                            ),
                                                        borderSide: BorderSide(
                                                          color:
                                                              AppColor.itembg,
                                                          width: 1.w,
                                                        ),
                                                      ),
                                                  enabledBorder:
                                                      OutlineInputBorder(
                                                        borderRadius:
                                                            BorderRadius.all(
                                                              Radius.circular(
                                                                12.r,
                                                              ),
                                                            ),
                                                        borderSide: BorderSide(
                                                          width: 0.w,
                                                          color:
                                                              AppColor.itembg,
                                                        ),
                                                      ),
                                                ),
                                              ),
                                            ),
                                  ),
                                  SizedBox(height: 14.h),
                                  Expanded(
                                    child: RefreshIndicator(
                                      color: AppColor.primaryColor,
                                      onRefresh: () async {
                                        homeController.getBranchList();
                                        homeController.getCategoryList();
                                        homeController
                                            .getFeaturedItemDataList();
                                        homeController.getPopularItemDataList();
                                        if (box.read('isLogedIn') == true) {
                                          homeController.getActiveOrderList();
                                        }
                                        if (Get.isRegistered<
                                            MealPlanController>()) {
                                          Get.find<MealPlanController>()
                                              .loadAll();
                                        }
                                      },
                                      child: SingleChildScrollView(
                                        physics: const BouncingScrollPhysics(),
                                        primary: false,
                                        scrollDirection: Axis.vertical,
                                        child: Stack(
                                          children: [
                                            Column(
                                              children: [
                                                _buildSubscriptionHeroCard(),
                                                homeController.menuLoader ||
                                                        homeController
                                                            .categoryDataList
                                                            .isEmpty
                                                    ? menuSectionShimmer()
                                                    : homeMenuSection(),
                                                homeController.featuredLoader ||
                                                        homeController
                                                            .featuredItemDataList
                                                            .isEmpty
                                                    ? featureditemSectionShimmer()
                                                    : featureditemSection(),
                                                Get.find<OfferController>()
                                                            .offerDataList
                                                            .isEmpty ||
                                                        Get.find<
                                                              OfferController
                                                            >()
                                                            .lodear
                                                    ? const SizedBox.shrink()
                                                    : homeOfferSection(),
                                                homeController.popularLoader ||
                                                        homeController
                                                            .popularItemDataList
                                                            .isEmpty
                                                    ? popularItemSectionShimmer()
                                                    : popularItemSection(),
                                              ],
                                            ),
                                          ],
                                        ),
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            if (homeController.activeOrderData.isNotEmpty &&
                                box.read('isLogedIn') == true)
                              const ActiveOrderStatus(),
                          ],
                        ),
                  ),
                ),
                Get.find<OfferController>().offerItemlodear
                    ? Positioned(
                      child: Container(
                        height: MediaQuery.of(context).size.height,
                        width: MediaQuery.of(context).size.width,
                        color: Colors.white60,
                        child: const Center(child: LoaderCircle()),
                      ),
                    )
                    : const SizedBox(),
              ],
            ),
      ),
    );
  }

  void _openPlanTab(int tab) {
    if (widget.onOpenPlans != null) {
      widget.onOpenPlans!(tab);
      return;
    }
    if (Get.isRegistered<MealPlanController>()) {
      Get.find<MealPlanController>().setTab(tab);
    }
    Get.to(() => const MealPlanView(showBackButton: true));
  }

  Widget _buildSubscriptionHeroCard() {
    if (!Get.isRegistered<MealPlanController>()) {
      return const SizedBox.shrink();
    }
    return GetBuilder<MealPlanController>(
      builder: (mp) {
        final sub = mp.primarySubscription;
        if (sub != null) {
          final remaining = int.tryParse('${sub['meals_remaining'] ?? 0}') ?? 0;
          final total = int.tryParse('${sub['total_meals'] ?? 1}') ?? 1;
          final progress =
              total > 0 ? (remaining / total).clamp(0.0, 1.0) : 0.0;
          final effLunch =
              (sub['custom_lunch_cutoff'] ?? mp.lunchCutoff).toString();
          final effDinner =
              (sub['custom_dinner_cutoff'] ?? mp.dinnerCutoff).toString();
          final slot = (sub['meal_slot'] ?? 'Lunch').toString();

          return Container(
            width: double.infinity,
            margin: EdgeInsets.only(bottom: 14.h),
            padding: EdgeInsets.all(14.r),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [Color(0xff1F1F39), Color(0xff411E50)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(16.r),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Expanded(
                      child: Text(
                        'My FitPanther Plan • ${sub['meal_preference']} ($slot)',
                        style: TextStyle(
                          fontFamily: 'Rubik',
                          color: Colors.white,
                          fontSize: 13.sp,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ),
                    Container(
                      padding: EdgeInsets.symmetric(
                        horizontal: 8.w,
                        vertical: 3.h,
                      ),
                      decoration: BoxDecoration(
                        color: AppColor.primaryColor,
                        borderRadius: BorderRadius.circular(8.r),
                      ),
                      child: Text(
                        '${sub['status'] ?? 'active'}'.toUpperCase(),
                        style: TextStyle(
                          fontSize: 9.sp,
                          color: Colors.white,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ),
                  ],
                ),
                SizedBox(height: 8.h),
                Text(
                  '$remaining of $total meals left • Ends ${sub['end_date']}',
                  style: TextStyle(color: Colors.white70, fontSize: 11.sp),
                ),
                SizedBox(height: 6.h),
                ClipRRect(
                  borderRadius: BorderRadius.circular(6.r),
                  child: LinearProgressIndicator(
                    value: progress,
                    minHeight: 6.h,
                    backgroundColor: Colors.white24,
                    valueColor: const AlwaysStoppedAnimation<Color>(
                      Color(0xff2AC769),
                    ),
                  ),
                ),
                SizedBox(height: 6.h),
                Text(
                  'Skip cutoffs: Lunch $effLunch • Dinner $effDinner',
                  style: TextStyle(color: Colors.white60, fontSize: 10.sp),
                ),
                SizedBox(height: 10.h),
                Wrap(
                  spacing: 8.w,
                  runSpacing: 6.h,
                  children: [
                    if (slot.contains('Lunch'))
                      _heroBtn(
                        'Skip Next Lunch',
                        Colors.white12,
                        () => mp.quickSkipNextSlot('Lunch'),
                      ),
                    if (slot.contains('Dinner'))
                      _heroBtn(
                        'Skip Next Dinner',
                        Colors.white12,
                        () => mp.quickSkipNextSlot('Dinner'),
                      ),
                    _heroBtn(
                      'Manage Plan',
                      AppColor.primaryColor,
                      () => _openPlanTab(1),
                    ),
                    _heroBtn(
                      'Live Track',
                      const Color(0xff2AC769),
                      () => Get.to(
                        () => LiveTrackingView(
                          subscriptionId: int.tryParse('${sub['id']}'),
                          title: 'FitPanther #SUB-${sub['id']}',
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          );
        }

        return Container(
          width: double.infinity,
          margin: EdgeInsets.only(bottom: 14.h),
          padding: EdgeInsets.all(14.r),
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              colors: [Color(0xff1F1F39), Color(0xff8D0B49)],
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
            borderRadius: BorderRadius.circular(16.r),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    padding: EdgeInsets.symmetric(
                      horizontal: 8.w,
                      vertical: 3.h,
                    ),
                    decoration: BoxDecoration(
                      color: const Color(0xffFFDB1F),
                      borderRadius: BorderRadius.circular(6.r),
                    ),
                    child: Text(
                      'FITPANTHER PLANS',
                      style: TextStyle(
                        fontSize: 9.sp,
                        fontWeight: FontWeight.w700,
                        color: const Color(0xff1F1F39),
                      ),
                    ),
                  ),
                  SizedBox(width: 8.w),
                  Text(
                    'Trial ${mp.defaultTrialDays}d • Weekly • Monthly',
                    style: TextStyle(
                      color: Colors.white70,
                      fontSize: 11.sp,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ],
              ),
              SizedBox(height: 8.h),
              Text(
                'Daily High-Protein Meal Subscriptions',
                style: TextStyle(
                  fontFamily: 'Rubik',
                  color: Colors.white,
                  fontSize: 15.sp,
                  fontWeight: FontWeight.w700,
                ),
              ),
              SizedBox(height: 4.h),
              Text(
                '4-Week Rotating Veg & Non-Veg Menu • Skip Lunch (${mp.lunchCutoff}) / Dinner (${mp.dinnerCutoff}) • Pay via Gateway or UPI QR',
                style: TextStyle(color: Colors.white70, fontSize: 10.sp),
              ),
              SizedBox(height: 10.h),
              Row(
                children: [
                  _heroBtn(
                    'Start Trial / Subscribe',
                    AppColor.primaryColor,
                    () => _openPlanTab(0),
                  ),
                  SizedBox(width: 8.w),
                  _heroBtn(
                    '4-Wk Menu',
                    Colors.white12,
                    () => _openPlanTab(2),
                  ),
                ],
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _heroBtn(String label, Color bg, VoidCallback onTap) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: EdgeInsets.symmetric(horizontal: 11.w, vertical: 7.h),
        decoration: BoxDecoration(
          color: bg,
          borderRadius: BorderRadius.circular(9.r),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontFamily: 'Rubik',
            fontSize: 11.sp,
            fontWeight: FontWeight.w600,
            color: Colors.white,
          ),
        ),
      ),
    );
  }
}

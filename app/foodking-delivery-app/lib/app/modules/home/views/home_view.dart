import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';
import 'package:get/get.dart';
import 'package:shimmer/shimmer.dart';
import '../../../../util/constant.dart';
import '../../../../util/style.dart';
import '../../../../widgets/loader.dart';
import '../../meal_drops/controllers/meal_drops_controller.dart';
import '../../meal_drops/views/meal_drops_view.dart';
import '../../live_tracking/views/live_route_map_view.dart';
import '../controllers/home_controller.dart';
import '../widget/active_order_widget.dart';

class HomeView extends StatefulWidget {
  final VoidCallback? onOpenMealDrops;
  const HomeView({super.key, this.onOpenMealDrops});

  @override
  State<HomeView> createState() => _HomeViewState();
}

class _HomeViewState extends State<HomeView> {
  @override
  void initState() {
    super.initState();
  }

  @override
  Widget build(BuildContext context) {
    return GetBuilder<HomeController>(
      builder: (homeController) => SafeArea(
        child: Stack(
          children: [
            Scaffold(
              backgroundColor: Colors.white,
              appBar: AppBar(
                title: SizedBox(
                  height: 35.h,
                  child: Image.asset(
                    Images.logo,
                    fit: BoxFit.contain,
                  ),
                ),
                centerTitle: false,
                elevation: 0,
                backgroundColor: Colors.white,
              ),
              body: RefreshIndicator(
                color: AppColor.primaryColor,
                onRefresh: () async {
                  homeController.getOrderList();
                  homeController.getOrderCount();
                  if (Get.isRegistered<MealDropsController>()) {
                    Get.find<MealDropsController>().fetchDrops();
                  }
                },
                child: SingleChildScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  scrollDirection: Axis.vertical,
                  child: Padding(
                    padding: EdgeInsets.symmetric(horizontal: 16.w),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        homeController.orderCountLoader
                            ? Row(
                                children: [
                                  Expanded(
                                    flex: 1,
                                    child: Shimmer.fromColors(
                                      baseColor: Colors.grey[200]!,
                                      highlightColor: Colors.grey[300]!,
                                      child: Container(
                                        height: 132.h,
                                        width: 156.w,
                                        decoration: BoxDecoration(
                                            color: AppColor.cardGreen,
                                            borderRadius:
                                                BorderRadius.circular(16)),
                                      ),
                                    ),
                                  ),
                                  SizedBox(
                                    width: 16.w,
                                  ),
                                  Expanded(
                                    flex: 1,
                                    child: Shimmer.fromColors(
                                      baseColor: Colors.grey[200]!,
                                      highlightColor: Colors.grey[300]!,
                                      child: Container(
                                        height: 132.h,
                                        width: 156.w,
                                        decoration: BoxDecoration(
                                            color: AppColor.cardGreen,
                                            borderRadius:
                                                BorderRadius.circular(16)),
                                      ),
                                    ),
                                  ),
                                ],
                              )
                            : Row(
                                children: [
                                  Expanded(
                                    flex: 1,
                                    child: Container(
                                      height: 132.h,
                                      width: 156.w,
                                      decoration: BoxDecoration(
                                          color: AppColor.cardGreen,
                                          borderRadius:
                                              BorderRadius.circular(16)),
                                      child: Padding(
                                        padding: const EdgeInsets.symmetric(
                                            vertical: 16),
                                        child: Column(
                                          mainAxisAlignment:
                                              MainAxisAlignment.spaceAround,
                                          crossAxisAlignment:
                                              CrossAxisAlignment.center,
                                          children: [
                                            SvgPicture.asset(
                                              Images.iconOrderComplete,
                                              width: 32.w,
                                              height: 32.h,
                                              fit: BoxFit.contain,
                                            ),
                                            homeController.countData
                                                        .totalDelivered ==
                                                    null
                                                ? Text(
                                                    "0",
                                                    style: fontBold,
                                                  )
                                                : Text(
                                                    homeController.countData
                                                        .totalDelivered
                                                        .toString(),
                                                    style: fontBold,
                                                  ),
                                            Text(
                                              "COMPLETE_DELIVERY".tr,
                                              style: fontRegularPro,
                                            ),
                                          ],
                                        ),
                                      ),
                                    ),
                                  ),
                                  SizedBox(
                                    width: 16.w,
                                  ),
                                  Expanded(
                                    flex: 1,
                                    child: Container(
                                      height: 132.h,
                                      width: 156.w,
                                      decoration: BoxDecoration(
                                          color: AppColor.cardsky,
                                          borderRadius:
                                              BorderRadius.circular(16)),
                                      child: Padding(
                                        padding: const EdgeInsets.symmetric(
                                            vertical: 16),
                                        child: Column(
                                          mainAxisAlignment:
                                              MainAxisAlignment.spaceAround,
                                          crossAxisAlignment:
                                              CrossAxisAlignment.center,
                                          children: [
                                            SvgPicture.asset(
                                              Images.iconReturnDelivery,
                                              width: 32.w,
                                              height: 32.h,
                                              fit: BoxFit.contain,
                                            ),
                                            homeController.countData
                                                        .totalReturned ==
                                                    null
                                                ? Text(
                                                    "0",
                                                    style: fontBold,
                                                  )
                                                : Text(
                                                    homeController
                                                        .countData.totalReturned
                                                        .toString(),
                                                    style: fontBold,
                                                  ),
                                            Text(
                                              "RETURN_DELIVERY".tr,
                                              style: fontRegularPro,
                                            ),
                                          ],
                                        ),
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                        SizedBox(
                          height: 18.h,
                        ),
                        _buildMealDropsSummaryCard(),
                        SizedBox(
                          height: 18.h,
                        ),
                        const ActiveOrder()
                      ],
                    ),
                  ),
                ),
              ),
            ),
            homeController.orderDetailsLoader
                ? Positioned(
                    child: Container(
                      height: MediaQuery.of(context).size.height,
                      width: MediaQuery.of(context).size.width,
                      color: Colors.white60,
                      child: const Center(
                        child: LoaderCircle(),
                      ),
                    ),
                  )
                : const SizedBox.shrink(),
          ],
        ),
      ),
    );
  }

  Widget _buildMealDropsSummaryCard() {
    if (!Get.isRegistered<MealDropsController>()) {
      return const SizedBox.shrink();
    }
    return GetBuilder<MealDropsController>(
      builder: (md) => Container(
        width: double.infinity,
        padding: EdgeInsets.all(14.r),
        decoration: BoxDecoration(
          gradient: const LinearGradient(
            colors: [Color(0xff1F1F39), Color(0xff3B1D4A)],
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
                Text(
                  'FitPanther Meal Drops (${md.formattedDate})',
                  style: TextStyle(
                    fontFamily: 'Rubik',
                    color: Colors.white,
                    fontSize: 13.sp,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                if (md.allergyCount > 0)
                  Container(
                    padding: EdgeInsets.symmetric(horizontal: 7.w, vertical: 2.h),
                    decoration: BoxDecoration(
                      color: AppColor.error,
                      borderRadius: BorderRadius.circular(6.r),
                    ),
                    child: Text(
                      '${md.allergyCount} ALLERGY',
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
              'Lunch: ${md.lunchCount} • Dinner: ${md.dinnerCount} • Delivered: ${md.deliveredCount}',
              style: TextStyle(color: Colors.white70, fontSize: 12.sp),
            ),
            SizedBox(height: 10.h),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton.icon(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColor.primaryColor,
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10.r),
                      ),
                    ),
                    onPressed: () {
                      if (widget.onOpenMealDrops != null) {
                        widget.onOpenMealDrops!();
                      } else {
                        Get.to(() => const MealDropsView(showBackButton: true));
                      }
                    },
                    icon: const Icon(Icons.list_alt, color: Colors.white, size: 17),
                    label: Text(
                      'Drops (${md.drops.length})',
                      style: TextStyle(
                        fontSize: 12.sp,
                        fontWeight: FontWeight.w600,
                        color: Colors.white,
                      ),
                    ),
                  ),
                ),
                SizedBox(width: 8.w),
                Expanded(
                  child: ElevatedButton.icon(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColor.green,
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10.r),
                      ),
                    ),
                    onPressed: () => Get.to(
                      () => LiveRouteMapView(mealStops: md.drops),
                    ),
                    icon: const Icon(Icons.navigation, color: Colors.white, size: 17),
                    label: Text(
                      'Live GPS Route',
                      style: TextStyle(
                        fontSize: 12.sp,
                        fontWeight: FontWeight.w600,
                        color: Colors.white,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:get/get.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../../util/constant.dart';
import '../../../../util/style.dart';
import '../../live_tracking/views/live_route_map_view.dart';
import '../controllers/meal_drops_controller.dart';

class MealDropsView extends StatefulWidget {
  final bool showBackButton;
  const MealDropsView({super.key, this.showBackButton = false});

  @override
  State<MealDropsView> createState() => _MealDropsViewState();
}

class _MealDropsViewState extends State<MealDropsView> {
  @override
  void initState() {
    super.initState();
    Future.delayed(Duration.zero, () {
      if (Get.isRegistered<MealDropsController>()) {
        Get.find<MealDropsController>().fetchDrops();
      }
    });
  }

  Future<void> _launchCall(String phone) async {
    final cleaned = phone.trim();
    if (cleaned.isEmpty) return;
    final uri = Uri(scheme: 'tel', path: cleaned);
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri);
    }
  }

  @override
  Widget build(BuildContext context) {
    return GetBuilder<MealDropsController>(
      builder: (c) => SafeArea(
        child: Scaffold(
          backgroundColor: AppColor.bgColor,
          appBar: AppBar(
            backgroundColor: Colors.white,
            elevation: 0,
            automaticallyImplyLeading: widget.showBackButton,
            leading: widget.showBackButton
                ? IconButton(
                    icon: Icon(
                      Icons.arrow_back_ios,
                      color: AppColor.fontColor,
                      size: 18.sp,
                    ),
                    onPressed: () => Get.back(),
                  )
                : null,
            title: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'FitPanther Meal Drops',
                  style: fontBold.copyWith(fontSize: 16.sp),
                ),
                Text(
                  'Route Date: ${c.formattedDate} • Tap Delivered to deduct -1 meal',
                  style: fontSizeSmallGray,
                ),
              ],
            ),
            actions: [
              IconButton(
                icon: Icon(Icons.calendar_today, color: AppColor.primaryColor),
                onPressed: () async {
                  final picked = await showDatePicker(
                    context: context,
                    initialDate: c.selectedDate,
                    firstDate: DateTime.now().subtract(const Duration(days: 7)),
                    lastDate: DateTime.now().add(const Duration(days: 30)),
                  );
                  if (picked != null) {
                    c.setDate(picked);
                  }
                },
              ),
              IconButton(
                icon: Icon(Icons.refresh, color: AppColor.primaryColor),
                onPressed: c.fetchDrops,
              ),
            ],
          ),
          body: Column(
            children: [
              _buildFilterHeader(context, c),
              Expanded(
                child: RefreshIndicator(
                  color: AppColor.primaryColor,
                  onRefresh: c.fetchDrops,
                  child: c.loading && c.drops.isEmpty
                      ? const Center(child: CircularProgressIndicator())
                      : c.filteredDrops.isEmpty
                          ? ListView(
                              padding: EdgeInsets.all(24.r),
                              children: [
                                SizedBox(height: 60.h),
                                Icon(
                                  Icons.inventory_2_outlined,
                                  size: 48.sp,
                                  color: AppColor.gray,
                                ),
                                SizedBox(height: 12.h),
                                Text(
                                  'No Meal Subscription Drops for ${c.formattedDate}',
                                  textAlign: TextAlign.center,
                                  style: fontBold,
                                ),
                                SizedBox(height: 6.h),
                                Text(
                                  'Switch date or pull down to refresh route assignments.',
                                  textAlign: TextAlign.center,
                                  style: fontSizeSmallGray,
                                ),
                              ],
                            )
                          : ListView.builder(
                              padding: EdgeInsets.all(14.r),
                              itemCount: c.filteredDrops.length,
                              itemBuilder: (_, idx) =>
                                  _buildDropCard(context, c, c.filteredDrops[idx]),
                            ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildFilterHeader(BuildContext context, MealDropsController c) {
    return Container(
      color: Colors.white,
      padding: EdgeInsets.fromLTRB(14.w, 6.h, 14.w, 12.h),
      child: Column(
        children: [
          Row(
            children: [
              _statChip('Lunch', '${c.lunchCount}', AppColor.cardsky, AppColor.darkBlue),
              SizedBox(width: 8.w),
              _statChip('Dinner', '${c.dinnerCount}', AppColor.pending, AppColor.pendingText),
              SizedBox(width: 8.w),
              _statChip('Allergies', '${c.allergyCount}', AppColor.canceled, AppColor.error),
              SizedBox(width: 8.w),
              _statChip('Delivered', '${c.deliveredCount}', AppColor.cardGreen, AppColor.green),
            ],
          ),
          SizedBox(height: 10.h),
          Row(
            children: ['All', 'Lunch', 'Dinner'].map((slot) {
              final active = c.slotFilter == slot;
              return Expanded(
                child: GestureDetector(
                  onTap: () => c.setSlotFilter(slot),
                  child: Container(
                    margin: EdgeInsets.symmetric(horizontal: 3.w),
                    padding: EdgeInsets.symmetric(vertical: 7.h),
                    decoration: BoxDecoration(
                      color: active ? AppColor.primaryColor : AppColor.itembg,
                      borderRadius: BorderRadius.circular(10.r),
                    ),
                    alignment: Alignment.center,
                    child: Text(
                      slot,
                      style: TextStyle(
                        fontSize: 11.sp,
                        fontWeight: FontWeight.w600,
                        color: active ? Colors.white : AppColor.fontColor,
                      ),
                    ),
                  ),
                ),
              );
            }).toList(),
          ),
          if (c.filteredDrops.isNotEmpty) ...[
            SizedBox(height: 10.h),
            SizedBox(
              width: double.infinity,
              height: 40.h,
              child: ElevatedButton.icon(
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xff1F1F39),
                  elevation: 0,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(10.r),
                  ),
                ),
                onPressed: () => Get.to(
                  () => LiveRouteMapView(mealStops: c.filteredDrops),
                ),
                icon: Icon(
                  Icons.navigation_rounded,
                  color: AppColor.primaryColor,
                  size: 18.sp,
                ),
                label: Text(
                  'Live Multi-Stop GPS Route (${c.filteredDrops.length} Stops)',
                  style: TextStyle(
                    fontSize: 12.sp,
                    fontWeight: FontWeight.w600,
                    color: Colors.white,
                  ),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _statChip(String label, String value, Color bg, Color fg) {
    return Expanded(
      child: Container(
        padding: EdgeInsets.symmetric(vertical: 8.h),
        decoration: BoxDecoration(
          color: bg,
          borderRadius: BorderRadius.circular(10.r),
        ),
        child: Column(
          children: [
            Text(
              value,
              style: TextStyle(
                fontSize: 14.sp,
                fontWeight: FontWeight.w700,
                color: fg,
              ),
            ),
            Text(
              label,
              style: TextStyle(fontSize: 9.sp, color: AppColor.fontColor),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDropCard(
    BuildContext context,
    MealDropsController c,
    Map<String, dynamic> d,
  ) {
    final id = int.tryParse('${d['id']}') ?? 0;
    final user = (d['user'] as Map<String, dynamic>?) ?? {};
    final sub = (d['subscription'] as Map<String, dynamic>?) ?? {};
    final hp = (sub['health_profile'] as Map<String, dynamic>?) ?? {};
    final status = (d['status'] ?? 'scheduled').toString();
    final hasAllergy = d['allergy_flag'] == true || d['allergy_flag'] == 1;
    final phone = (user['phone'] ?? '').toString();
    final isDelivered = status == 'delivered';
    final isOut = status == 'out_for_delivery';

    return Container(
      margin: EdgeInsets.only(bottom: 12.h),
      padding: EdgeInsets.all(14.r),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14.r),
        border: Border.all(
          color: hasAllergy ? AppColor.error : AppColor.dividerColor,
          width: hasAllergy ? 1.4 : 1,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Expanded(
                child: Text(
                  '${user['name'] ?? 'Subscriber'}',
                  style: fontBold.copyWith(fontSize: 14.sp),
                ),
              ),
              Container(
                padding: EdgeInsets.symmetric(horizontal: 8.w, vertical: 3.h),
                decoration: BoxDecoration(
                  color: isDelivered
                      ? AppColor.preparing
                      : isOut
                          ? AppColor.ontheway
                          : AppColor.pending,
                  borderRadius: BorderRadius.circular(8.r),
                ),
                child: Text(
                  status.replaceAll('_', ' ').toUpperCase(),
                  style: TextStyle(
                    fontSize: 9.sp,
                    fontWeight: FontWeight.w700,
                    color: isDelivered
                        ? AppColor.preparingText
                        : isOut
                            ? AppColor.darkBlue
                            : AppColor.pendingText,
                  ),
                ),
              ),
            ],
          ),
          SizedBox(height: 6.h),
          Wrap(
            spacing: 6.w,
            runSpacing: 4.h,
            children: [
              _badge('${d['meal_slot']}', AppColor.addNewBtnColor, AppColor.primaryColor),
              _badge('${d['meal_preference'] ?? sub['meal_preference'] ?? 'Meal'}', AppColor.itembg, AppColor.fontColor),
              if (d['is_customized'] == true || d['is_customized'] == 1)
                _badge('SWAPPED', const Color(0xFFFEF08A), const Color(0xFF713F12)),
              _badge(
                'Rem: ${sub['meals_remaining'] ?? '-'} meals',
                AppColor.cardsky,
                AppColor.darkBlue,
              ),
            ],
          ),
          if ((d['planned_meal_name'] ?? '').toString().trim().isNotEmpty) ...[
            SizedBox(height: 8.h),
            Container(
              width: double.infinity,
              padding: EdgeInsets.all(8.r),
              decoration: BoxDecoration(
                color: const Color(0xFFF5F3FF),
                borderRadius: BorderRadius.circular(8.r),
                border: Border.all(color: const Color(0xFFDDD6FE)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Box Dish: ${d['planned_meal_name']}',
                    style: fontMedium.copyWith(
                      fontSize: 11.sp,
                      color: const Color(0xFF2A0845),
                    ),
                  ),
                  if (d['calories_kcal'] != null || d['protein_g'] != null)
                    Text(
                      '${d['calories_kcal'] ?? 0} kcal • ${d['protein_g'] ?? 0}g P / ${d['carbs_g'] ?? 0}g C / ${d['fat_g'] ?? 0}g F',
                      style: fontRegular.copyWith(
                        fontSize: 10.sp,
                        color: const Color(0xFF5B21B6),
                      ),
                    ),
                  if ((d['customization_notes'] ?? '').toString().trim().isNotEmpty)
                    Text(
                      'Note: ${d['customization_notes']}',
                      style: fontRegular.copyWith(
                        fontSize: 10.sp,
                        color: const Color(0xFFB45309),
                      ),
                    ),
                ],
              ),
            ),
          ],
          if (hasAllergy) ...[
            SizedBox(height: 8.h),
            Container(
              width: double.infinity,
              padding: EdgeInsets.all(8.r),
              decoration: BoxDecoration(
                color: AppColor.canceled,
                borderRadius: BorderRadius.circular(8.r),
              ),
              child: Text(
                'ALLERGY / CUSTOM DIET: ${hp['allergies_avoid'] ?? 'Check Label'} • Medical: ${hp['medical_conditions'] ?? 'Note'}',
                style: TextStyle(
                  fontSize: 10.sp,
                  fontWeight: FontWeight.w700,
                  color: AppColor.error,
                ),
              ),
            ),
          ],
          SizedBox(height: 8.h),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(Icons.location_on, size: 15.sp, color: AppColor.primaryColor),
              SizedBox(width: 4.w),
              Expanded(
                child: Text(
                  '${d['delivery_address'] ?? 'Erode'}',
                  style: fontRegular.copyWith(color: AppColor.fontColor),
                ),
              ),
            ],
          ),
          SizedBox(height: 10.h),
          Row(
            children: [
              OutlinedButton.icon(
                onPressed: phone.isEmpty ? null : () => _launchCall(phone),
                icon: Icon(Icons.call, size: 15.sp, color: AppColor.green),
                label: Text(
                  'Call',
                  style: TextStyle(fontSize: 11.sp, color: AppColor.fontColor),
                ),
              ),
              SizedBox(width: 8.w),
              OutlinedButton.icon(
                onPressed: () => Get.to(
                  () => LiveRouteMapView(
                    mealStops: c.filteredDrops,
                    initialStopIndex: c.filteredDrops.indexOf(d),
                  ),
                ),
                icon: Icon(Icons.navigation, size: 15.sp, color: AppColor.darkBlue),
                label: Text(
                  'Live GPS',
                  style: TextStyle(fontSize: 11.sp, color: AppColor.fontColor),
                ),
              ),
              const Spacer(),
              if (!isDelivered && !isOut)
                ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColor.darkBlue,
                    elevation: 0,
                  ),
                  onPressed: c.updating
                      ? null
                      : () => c.updateStatus(id, 'out_for_delivery'),
                  child: Text(
                    'Picked Up',
                    style: TextStyle(fontSize: 11.sp, color: Colors.white),
                  ),
                ),
              if (isOut)
                ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColor.green,
                    elevation: 0,
                  ),
                  onPressed: c.updating
                      ? null
                      : () => _confirmDelivered(context, c, id, '${user['name']}'),
                  child: Text(
                    'Delivered (-1)',
                    style: TextStyle(fontSize: 11.sp, color: Colors.white),
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _badge(String text, Color bg, Color fg) {
    return Container(
      padding: EdgeInsets.symmetric(horizontal: 7.w, vertical: 3.h),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(6.r),
      ),
      child: Text(
        text,
        style: TextStyle(
          fontSize: 10.sp,
          fontWeight: FontWeight.w600,
          color: fg,
        ),
      ),
    );
  }

  Future<void> _confirmDelivered(
    BuildContext context,
    MealDropsController c,
    int deliveryId,
    String customerName,
  ) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Confirm Meal Delivered'),
        content: Text(
          'Mark $customerName\'s meal as delivered? This automatically deducts 1 meal from their subscription balance.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: AppColor.green),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text(
              'Confirm Delivered',
              style: TextStyle(color: Colors.white),
            ),
          ),
        ],
      ),
    );
    if (ok == true) {
      await c.updateStatus(deliveryId, 'delivered');
    }
  }
}

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:get/get.dart';
import 'package:image_picker/image_picker.dart';
import '../../../../util/constant.dart';
import '../../../../util/style.dart';
import '../../auth/views/login_view.dart';
import '../../live_tracking/views/live_tracking_view.dart';
import '../controllers/meal_plan_controller.dart';

class MealPlanView extends StatefulWidget {
  final bool showBackButton;
  const MealPlanView({super.key, this.showBackButton = false});

  @override
  State<MealPlanView> createState() => _MealPlanViewState();
}

class _MealPlanViewState extends State<MealPlanView> {
  static const List<String> _goals = [
    'Weight Loss',
    'Hitting my daily protein requirement',
    'Eating Healthy',
    'Gaining weight / Bulking',
  ];

  static const List<String> _genders = [
    'MALE',
    'FEMALE',
    'PREFER NOT TO SAY',
  ];

  static const List<String> _medicalOptions = [
    'Nothing',
    'Diabetes (Sugar)',
    'Thyroid Issues',
    'Blood Pressure (High/Low)',
    'Lactose Intolerance / Milk Allergy',
    'Gastric / Acidity / Ulcer Problems',
  ];

  static const List<String> _durations = [
    '4 Days',
    '7 Days',
    '14 Days',
    '30 Days',
  ];

  static const List<String> _dayNames = [
    '',
    'Mon',
    'Tue',
    'Wed',
    'Thu',
    'Fri',
    'Sat',
    'Sun',
  ];

  @override
  void initState() {
    super.initState();
    Future.delayed(Duration.zero, () {
      if (Get.isRegistered<MealPlanController>()) {
        Get.find<MealPlanController>().loadAll();
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return GetBuilder<MealPlanController>(
      builder: (c) => Scaffold(
        backgroundColor: AppColor.bgColor,
        appBar: AppBar(
          backgroundColor: Colors.white,
          elevation: 0,
          centerTitle: false,
          automaticallyImplyLeading: widget.showBackButton,
          leading: widget.showBackButton
              ? IconButton(
                  icon: Icon(Icons.arrow_back_ios, color: AppColor.fontColor, size: 18.sp),
                  onPressed: () => Get.back(),
                )
              : null,
          title: Row(
            children: [
              Container(
                padding: EdgeInsets.all(6.r),
                decoration: BoxDecoration(
                  color: AppColor.addNewBtnColor,
                  borderRadius: BorderRadius.circular(10.r),
                ),
                child: Icon(
                  Icons.restaurant_menu,
                  color: AppColor.primaryColor,
                  size: 18.sp,
                ),
              ),
              SizedBox(width: 8.w),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'FitPanther Meal Plans',
                      style: fontBoldWithColorBlack.copyWith(fontSize: 15.sp),
                    ),
                    Text(
                      'Lunch cutoff ${c.lunchCutoff} • Dinner ${c.dinnerCutoff}',
                      style: fontSizeSmallGray.copyWith(fontSize: 10.sp),
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
            ],
          ),
          actions: [
            IconButton(
              icon: Icon(Icons.refresh, color: AppColor.primaryColor, size: 20.sp),
              onPressed: () => c.loadAll(),
            ),
          ],
        ),
        body: SafeArea(
          child: Column(
            children: [
              _buildTabBar(c),
              Expanded(
                child: RefreshIndicator(
                  color: AppColor.primaryColor,
                  onRefresh: c.loadAll,
                  child: SingleChildScrollView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    padding: EdgeInsets.fromLTRB(14.w, 10.h, 14.w, 90.h),
                    child: c.activeTabIndex == 0
                        ? _buildSubscribeTab(context, c)
                        : c.activeTabIndex == 1
                            ? _buildMyPlanTab(context, c)
                            : _buildMenuTab(c),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildTabBar(MealPlanController c) {
    final tabs = ['Subscribe & Plans', 'My Plan & Skip', '4-Wk Menu'];
    return Container(
      color: Colors.white,
      padding: EdgeInsets.fromLTRB(12.w, 6.h, 12.w, 10.h),
      child: Row(
        children: List.generate(tabs.length, (idx) {
          final active = c.activeTabIndex == idx;
          return Expanded(
            child: GestureDetector(
              onTap: () => c.setTab(idx),
              child: Container(
                margin: EdgeInsets.symmetric(horizontal: 3.w),
                padding: EdgeInsets.symmetric(vertical: 8.h),
                decoration: BoxDecoration(
                  color: active ? AppColor.primaryColor : AppColor.itembg,
                  borderRadius: BorderRadius.circular(10.r),
                ),
                alignment: Alignment.center,
                child: Text(
                  tabs[idx],
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontFamily: 'Rubik',
                    fontSize: 11.sp,
                    fontWeight: FontWeight.w600,
                    color: active ? Colors.white : AppColor.fontColor,
                  ),
                ),
              ),
            ),
          );
        }),
      ),
    );
  }

  // ---------------- TAB 1: SUBSCRIBE & ONBOARD ----------------
  Widget _buildSubscribeTab(BuildContext context, MealPlanController c) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildInfoBanner(c),
        SizedBox(height: 12.h),
        Text('Choose Plan Tier', style: fontBoldWithColorBlack),
        SizedBox(height: 8.h),
        if (c.configLoading && c.plans.isEmpty)
          const Center(child: Padding(
            padding: EdgeInsets.all(16),
            child: CircularProgressIndicator(),
          ))
        else
          SizedBox(
            height: 112.h,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              itemCount: c.plans.length,
              separatorBuilder: (ctx, i) => SizedBox(width: 10.w),
              itemBuilder: (_, idx) {
                final plan = c.plans[idx];
                final selected = c.selectedPlanCode == plan['code'];
                return GestureDetector(
                  onTap: () => c.selectPlan(plan),
                  child: Container(
                    width: 152.w,
                    padding: EdgeInsets.all(10.r),
                    decoration: BoxDecoration(
                      color: selected ? AppColor.addNewBtnColor : Colors.white,
                      borderRadius: BorderRadius.circular(14.r),
                      border: Border.all(
                        color: selected
                            ? AppColor.primaryColor
                            : AppColor.dividerColor,
                        width: selected ? 1.6 : 1,
                      ),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Container(
                              padding: EdgeInsets.symmetric(
                                horizontal: 6.w,
                                vertical: 2.h,
                              ),
                              decoration: BoxDecoration(
                                color: plan['is_trial'] == true
                                    ? AppColor.pending
                                    : AppColor.preparing,
                                borderRadius: BorderRadius.circular(6.r),
                              ),
                              child: Text(
                                '${plan['badge'] ?? 'Plan'}',
                                style: TextStyle(
                                  fontSize: 9.sp,
                                  fontWeight: FontWeight.w600,
                                  color: plan['is_trial'] == true
                                      ? AppColor.pendingText
                                      : AppColor.preparingText,
                                ),
                              ),
                            ),
                            Text(
                              '${plan['days']}d',
                              style: fontSizeSmallGray,
                            ),
                          ],
                        ),
                        Text(
                          '${plan['name']}',
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontFamily: 'Rubik',
                            fontSize: 12.sp,
                            fontWeight: FontWeight.w600,
                            color: AppColor.fontColor,
                          ),
                        ),
                        Text(
                          '₹${plan['rate_per_meal']}/meal',
                          style: TextStyle(
                            fontFamily: 'Rubik',
                            fontSize: 13.sp,
                            fontWeight: FontWeight.w700,
                            color: AppColor.primaryColor,
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          ),
        SizedBox(height: 14.h),
        _sectionCard(
          title: '1. Health & Nutrition Profile (14 Fields)',
          children: [
            _textInput('Full Name *', c.nameCtrl, hint: 'Karthik Raja'),
            SizedBox(height: 10.h),
            Row(
              children: [
                Expanded(
                  child: _textInput(
                    'Phone (+91) *',
                    c.phoneCtrl,
                    hint: '9876543210',
                    type: TextInputType.phone,
                  ),
                ),
                SizedBox(width: 10.w),
                Expanded(
                  child: _textInput(
                    'Age',
                    c.ageCtrl,
                    hint: '28',
                    type: TextInputType.number,
                  ),
                ),
              ],
            ),
            SizedBox(height: 10.h),
            _textInput(
              'Email (optional)',
              c.emailCtrl,
              hint: 'you@example.com',
              type: TextInputType.emailAddress,
            ),
            SizedBox(height: 10.h),
            _label('GENDER'),
            _chipGroup(
              options: _genders,
              selected: c.selectedGender,
              onSelect: (v) {
                c.selectedGender = v;
                c.update();
              },
            ),
            SizedBox(height: 10.h),
            _label('Fitness Goal'),
            _chipGroup(
              options: _goals,
              selected: c.selectedGoal,
              onSelect: (v) {
                c.selectedGoal = v;
                c.update();
              },
            ),
            SizedBox(height: 10.h),
            _textInput(
              'Height & Weight',
              c.heightWeightCtrl,
              hint: '175 cm / 72 kg',
            ),
            SizedBox(height: 10.h),
            _label('Meal Preference'),
            _chipGroup(
              options: const ['Non-Veg', 'Veg', 'Both'],
              selected: c.selectedPreference,
              onSelect: (v) {
                c.selectedPreference = v;
                c.update();
              },
            ),
            SizedBox(height: 10.h),
            _textInput(
              'Allergies & Foods to Avoid',
              c.allergiesCtrl,
              hint: 'None / Peanuts / Seafood / Eggs...',
            ),
            SizedBox(height: 10.h),
            _label('Medical Conditions (multi-select)'),
            Wrap(
              spacing: 6.w,
              runSpacing: 6.h,
              children: _medicalOptions.map((m) {
                final active = c.selectedMedicalConditions.contains(m);
                return FilterChip(
                  selected: active,
                  label: Text(
                    m,
                    style: TextStyle(
                      fontSize: 10.sp,
                      color: active ? Colors.white : AppColor.fontColor,
                    ),
                  ),
                  selectedColor: AppColor.primaryColor,
                  backgroundColor: AppColor.itembg,
                  checkmarkColor: Colors.white,
                  onSelected: (_) => c.toggleMedicalCondition(m),
                );
              }).toList(),
            ),
          ],
        ),
        SizedBox(height: 12.h),
        _sectionCard(
          title: '2. Schedule & Delivery Address',
          children: [
            _label('Starting Date'),
            InkWell(
              onTap: () async {
                final picked = await showDatePicker(
                  context: context,
                  initialDate: c.selectedStartDate,
                  firstDate: DateTime.now(),
                  lastDate: DateTime.now().add(const Duration(days: 90)),
                );
                if (picked != null) {
                  c.selectedStartDate = picked;
                  c.update();
                }
              },
              child: Container(
                width: double.infinity,
                padding: EdgeInsets.symmetric(horizontal: 12.w, vertical: 11.h),
                decoration: BoxDecoration(
                  color: AppColor.itembg,
                  borderRadius: BorderRadius.circular(10.r),
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      '${c.selectedStartDate.year}-${c.selectedStartDate.month.toString().padLeft(2, '0')}-${c.selectedStartDate.day.toString().padLeft(2, '0')}',
                      style: fontRegular.copyWith(fontWeight: FontWeight.w600),
                    ),
                    Icon(
                      Icons.calendar_today,
                      size: 16.sp,
                      color: AppColor.primaryColor,
                    ),
                  ],
                ),
              ),
            ),
            SizedBox(height: 10.h),
            _label('Meal Plan'),
            _chipGroup(
              options: const ['1 Meal/Day', '2 Meal/Day'],
              selected: c.selectedMealsPerDay,
              onSelect: c.setMealsPerDay,
            ),
            SizedBox(height: 10.h),
            _label('Duration'),
            _chipGroup(
              options: _durations,
              selected: c.selectedDuration,
              onSelect: (v) {
                c.selectedDuration = v;
                c.update();
              },
            ),
            SizedBox(height: 10.h),
            _label('Meal Type'),
            _chipGroup(
              options: const ['Lunch', 'Dinner', 'Lunch & Dinner'],
              selected: c.selectedMealType,
              onSelect: c.setMealType,
            ),
            SizedBox(height: 10.h),
            _textInput(
              'Erode Delivery Address *',
              c.addressCtrl,
              hint: 'Door No, Street, Landmark, Erode 638001',
              maxLines: 2,
            ),
          ],
        ),
        SizedBox(height: 12.h),
        _buildPaymentCard(c),
        SizedBox(height: 14.h),
        SizedBox(
          width: double.infinity,
          height: 48.h,
          child: ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: AppColor.primaryColor,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(14.r),
              ),
              elevation: 0,
            ),
            onPressed: c.submitting ? null : c.submitOnboarding,
            child: c.submitting
                ? const SizedBox(
                    height: 20,
                    width: 20,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: Colors.white,
                    ),
                  )
                : Text(
                    c.selectedPaymentMethod == 'gateway'
                        ? 'Pay ₹${c.computedTotalAmount.toStringAsFixed(0)} & Activate Plan'
                        : 'Submit Plan & UPI Details (₹${c.computedTotalAmount.toStringAsFixed(0)})',
                    style: TextStyle(
                      fontFamily: 'Rubik',
                      fontSize: 13.sp,
                      fontWeight: FontWeight.w600,
                      color: Colors.white,
                    ),
                  ),
          ),
        ),
      ],
    );
  }

  Widget _buildInfoBanner(MealPlanController c) {
    return Container(
      padding: EdgeInsets.all(12.r),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xff1F1F39), Color(0xff34234E)],
        ),
        borderRadius: BorderRadius.circular(14.r),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'VOC Park Kitchen • Erode Daily Meal Subscriptions',
            style: TextStyle(
              fontFamily: 'Rubik',
              color: Colors.white,
              fontSize: 13.sp,
              fontWeight: FontWeight.w600,
            ),
          ),
          SizedBox(height: 4.h),
          Text(
            'Lunch ${c.lunchWindow} (skip before ${c.lunchCutoff}) • Dinner ${c.dinnerWindow} (skip before ${c.dinnerCutoff})',
            style: TextStyle(
              fontFamily: 'Rubik',
              color: Colors.white70,
              fontSize: 10.sp,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPaymentCard(MealPlanController c) {
    return _sectionCard(
      title: '3. Payment Method & Total',
      children: [
        Container(
          padding: EdgeInsets.all(10.r),
          decoration: BoxDecoration(
            color: AppColor.addNewBtnColor,
            borderRadius: BorderRadius.circular(10.r),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                '${c.computedTotalMeals} meals × ₹${c.computedRatePerMeal.toStringAsFixed(0)}',
                style: fontRegular.copyWith(fontWeight: FontWeight.w600),
              ),
              Text(
                '₹${c.computedTotalAmount.toStringAsFixed(0)}',
                style: TextStyle(
                  fontFamily: 'Rubik',
                  fontSize: 16.sp,
                  fontWeight: FontWeight.w700,
                  color: AppColor.primaryColor,
                ),
              ),
            ],
          ),
        ),
        SizedBox(height: 10.h),
        Row(
          children: [
            Expanded(
              child: _paymentOptionTile(
                label: 'Admin UPI QR',
                selected: c.selectedPaymentMethod == 'upi_qr',
                onTap: () {
                  c.selectedPaymentMethod = 'upi_qr';
                  c.update();
                },
              ),
            ),
            SizedBox(width: 8.w),
            Expanded(
              child: _paymentOptionTile(
                label: 'Online Gateway',
                selected: c.selectedPaymentMethod == 'gateway',
                onTap: () {
                  c.selectedPaymentMethod = 'gateway';
                  c.update();
                },
              ),
            ),
          ],
        ),
        if (c.selectedPaymentMethod == 'upi_qr') ...[
          SizedBox(height: 12.h),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              _qrPreviewWidget(c.upiQrUrl, size: 104.w),
              SizedBox(width: 12.w),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Scan Official FitPanther QR', style: fontSmallBold),
                    SizedBox(height: 4.h),
                    SelectableText(
                      'UPI ID: ${c.upiId}',
                      style: TextStyle(
                        fontSize: 11.sp,
                        fontWeight: FontWeight.w600,
                        color: AppColor.primaryColor,
                      ),
                    ),
                    SizedBox(height: 6.h),
                    Text(
                      'Pay & enter UTR below or attach screenshot for quick activation.',
                      style: fontSizeSmallGray,
                    ),
                  ],
                ),
              ),
            ],
          ),
          SizedBox(height: 10.h),
          _textInput('UTR / Transaction ID', c.utrCtrl, hint: 'e.g. 434512987654'),
          SizedBox(height: 8.h),
          OutlinedButton.icon(
            onPressed: c.pickProofImage,
            icon: Icon(Icons.upload_file, size: 16.sp, color: AppColor.primaryColor),
            label: Text(
              c.selectedProofFile != null
                  ? 'Screenshot: ${c.selectedProofFile!.name}'
                  : 'Attach Payment Screenshot (Optional)',
              overflow: TextOverflow.ellipsis,
              style: TextStyle(fontSize: 11.sp, color: AppColor.fontColor),
            ),
          ),
        ] else ...[
          SizedBox(height: 10.h),
          Text(
            'Pays via Zolo Food Online Gateway and immediately activates your daily meal schedule.',
            style: fontSizeSmallGray,
          ),
        ],
      ],
    );
  }

  // ---------------- TAB 2: MY PLAN & SKIP ----------------
  Widget _buildMyPlanTab(BuildContext context, MealPlanController c) {
    if (!c.isLoggedIn) {
      return Container(
        width: double.infinity,
        padding: EdgeInsets.all(20.r),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14.r),
        ),
        child: Column(
          children: [
            Icon(Icons.lock_outline, size: 42.sp, color: AppColor.primaryColor),
            SizedBox(height: 10.h),
            Text(
              'Login to View Your Meal Balance & Skip Meals',
              textAlign: TextAlign.center,
              style: fontBoldWithColorBlack,
            ),
            SizedBox(height: 6.h),
            Text(
              'Track meals remaining, scan UPI QR, skip Lunch or Dinner before cutoff, and pause/resume anytime.',
              textAlign: TextAlign.center,
              style: fontSizeSmallGray,
            ),
            SizedBox(height: 14.h),
            ElevatedButton(
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColor.primaryColor,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12.r),
                ),
              ),
              onPressed: () async {
                await Get.to(() => LoginView());
                c.loadAll();
              },
              child: const Text('Login Now', style: TextStyle(color: Colors.white)),
            ),
          ],
        ),
      );
    }

    if (c.myLoading && c.mySubscriptions.isEmpty) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.all(24),
          child: CircularProgressIndicator(),
        ),
      );
    }

    if (c.mySubscriptions.isEmpty) {
      return Container(
        width: double.infinity,
        padding: EdgeInsets.all(20.r),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14.r),
        ),
        child: Column(
          children: [
            Icon(Icons.no_meals, size: 42.sp, color: AppColor.gray),
            SizedBox(height: 8.h),
            Text('No Meal Subscriptions Yet', style: fontBoldWithColorBlack),
            SizedBox(height: 6.h),
            Text(
              'Start with a 4-day Trial or choose a Weekly/Monthly plan.',
              textAlign: TextAlign.center,
              style: fontSizeSmallGray,
            ),
            SizedBox(height: 12.h),
            ElevatedButton(
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColor.primaryColor,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12.r),
                ),
              ),
              onPressed: () => c.setTab(0),
              child: const Text(
                'Browse Plans',
                style: TextStyle(color: Colors.white),
              ),
            ),
          ],
        ),
      );
    }

    return Column(
      children: c.mySubscriptions.map((sub) {
        final subId = int.tryParse('${sub['id']}') ?? 0;
        final total = int.tryParse('${sub['total_meals'] ?? 1}') ?? 1;
        final remaining = int.tryParse('${sub['meals_remaining'] ?? 0}') ?? 0;
        final consumed = int.tryParse('${sub['meals_consumed'] ?? 0}') ?? 0;
        final progress = total > 0 ? (remaining / total).clamp(0.0, 1.0) : 0.0;
        final status = (sub['status'] ?? 'lead').toString();
        final payStatus = (sub['payment_status'] ?? 'pending').toString();
        final isTrial = sub['is_trial'] == true || sub['is_trial'] == 1;
        final hp = sub['health_profile'] as Map<String, dynamic>?;
        final hasAllergy = sub['plan_tier'] == 'Custom' ||
            (hp != null &&
                !['none', 'nil', ''].contains(
                    '${hp['allergies_avoid'] ?? ''}'.toLowerCase().trim()));
        final effLunch = (sub['custom_lunch_cutoff'] ?? c.lunchCutoff).toString();
        final effDinner =
            (sub['custom_dinner_cutoff'] ?? c.dinnerCutoff).toString();
        final deliveries = List<Map<String, dynamic>>.from(
          (sub['daily_deliveries'] as List? ?? []).map(
            (e) => Map<String, dynamic>.from(e as Map),
          ),
        );

        return Container(
          margin: EdgeInsets.only(bottom: 14.h),
          padding: EdgeInsets.all(14.r),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14.r),
            border: Border.all(color: AppColor.dividerColor),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(
                    child: Wrap(
                      spacing: 6.w,
                      runSpacing: 4.h,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      children: [
                        Text(
                          '#SUB-$subId • ${sub['meal_preference']} • ${sub['meal_slot']}',
                          style: fontBoldWithColorBlack.copyWith(fontSize: 13.sp),
                        ),
                        if (isTrial)
                          _pill('TRIAL', AppColor.pending, AppColor.pendingText),
                        if (hasAllergy)
                          _pill('ALLERGY/CUSTOM', AppColor.canceled, AppColor.error),
                      ],
                    ),
                  ),
                  _pill(
                    status.toUpperCase(),
                    status == 'active'
                        ? AppColor.preparing
                        : status == 'paused'
                            ? AppColor.pending
                            : AppColor.itembg,
                    status == 'active'
                        ? AppColor.preparingText
                        : status == 'paused'
                            ? AppColor.pendingText
                            : AppColor.fontColor,
                  ),
                ],
              ),
              SizedBox(height: 8.h),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    '$remaining of $total meals remaining ($consumed used)',
                    style: fontRegular.copyWith(fontWeight: FontWeight.w600),
                  ),
                  Text(
                    '₹${sub['total_amount'] ?? 0}',
                    style: fontBoldWithColorBlack.copyWith(
                      color: AppColor.primaryColor,
                    ),
                  ),
                ],
              ),
              SizedBox(height: 6.h),
              ClipRRect(
                borderRadius: BorderRadius.circular(8.r),
                child: LinearProgressIndicator(
                  value: progress,
                  minHeight: 7.h,
                  backgroundColor: AppColor.itembg,
                  valueColor: const AlwaysStoppedAnimation<Color>(
                    AppColor.primaryColor,
                  ),
                ),
              ),
              SizedBox(height: 8.h),
              Text(
                '${sub['start_date']} → ${sub['end_date']}  •  Payment: $payStatus',
                style: fontSizeSmallGray,
              ),
              Text(
                'Your cutoffs — Lunch: $effLunch • Dinner: $effDinner',
                style: fontSizeSmallGray,
              ),
              if (hp != null && hasAllergy) ...[
                SizedBox(height: 6.h),
                Text(
                  'Allergy/Medical: ${hp['allergies_avoid']} | ${hp['medical_conditions']}',
                  style: TextStyle(
                    fontSize: 11.sp,
                    color: AppColor.error,
                    fontWeight: FontWeight.w500,
                  ),
                ),
              ],
              if (status == 'active' || status == 'paused') ...[
                SizedBox(height: 10.h),
                Wrap(
                  spacing: 8.w,
                  runSpacing: 6.h,
                  children: [
                    ElevatedButton.icon(
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColor.green,
                        elevation: 0,
                      ),
                      onPressed: () => Get.to(
                        () => LiveTrackingView(
                          subscriptionId: subId,
                          title: 'FitPanther #SUB-$subId',
                        ),
                      ),
                      icon: Icon(
                        Icons.my_location,
                        size: 16.sp,
                        color: Colors.white,
                      ),
                      label: Text(
                        'Live GPS Track',
                        style: TextStyle(
                          fontSize: 11.sp,
                          color: Colors.white,
                        ),
                      ),
                    ),
                    OutlinedButton.icon(
                      onPressed: c.submitting
                          ? null
                          : () => c.togglePause(subId, status != 'paused'),
                      icon: Icon(
                        status == 'paused'
                            ? Icons.play_arrow
                            : Icons.pause_circle_outline,
                        size: 16.sp,
                        color: AppColor.primaryColor,
                      ),
                      label: Text(
                        status == 'paused' ? 'Resume Plan' : 'Pause Plan',
                        style: TextStyle(
                          fontSize: 11.sp,
                          color: AppColor.primaryColor,
                        ),
                      ),
                    ),
                  ],
                ),
              ],
              if (payStatus != 'paid') ...[
                SizedBox(height: 10.h),
                Container(
                  padding: EdgeInsets.all(10.r),
                  decoration: BoxDecoration(
                    color: AppColor.pending.withOpacity(0.45),
                    borderRadius: BorderRadius.circular(10.r),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Complete Payment to Activate (${c.upiId})',
                        style: fontSmallBold,
                      ),
                      SizedBox(height: 6.h),
                      Row(
                        children: [
                          _qrPreviewWidget(c.upiQrUrl, size: 72.w),
                          SizedBox(width: 10.w),
                          Expanded(
                            child: Column(
                              children: [
                                SizedBox(
                                  width: double.infinity,
                                  child: ElevatedButton(
                                    style: ElevatedButton.styleFrom(
                                      backgroundColor: AppColor.primaryColor,
                                      elevation: 0,
                                    ),
                                    onPressed: c.submitting
                                        ? null
                                        : () => _openPayUpiSheet(
                                            context,
                                            c,
                                            subId,
                                          ),
                                    child: Text(
                                      'Submit UTR / Proof',
                                      style: TextStyle(
                                        fontSize: 11.sp,
                                        color: Colors.white,
                                      ),
                                    ),
                                  ),
                                ),
                                SizedBox(
                                  width: double.infinity,
                                  child: OutlinedButton(
                                    onPressed: c.submitting
                                        ? null
                                        : () => c.submitExistingPayment(
                                            subId,
                                            method: 'gateway',
                                          ),
                                    child: Text(
                                      'Pay Online Gateway',
                                      style: TextStyle(fontSize: 11.sp),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ],
              if (deliveries.isNotEmpty) ...[
                SizedBox(height: 12.h),
                Text('Scheduled Meals (Skip Before Cutoff)', style: fontSmallBold),
                SizedBox(height: 6.h),
                ...deliveries.take(12).map((d) {
                  final dStatus = (d['status'] ?? 'scheduled').toString();
                  final isSkipped = dStatus == 'skipped';
                  final isDelivered = dStatus == 'delivered';
                  return Container(
                    margin: EdgeInsets.only(bottom: 6.h),
                    padding: EdgeInsets.symmetric(
                      horizontal: 10.w,
                      vertical: 8.h,
                    ),
                    decoration: BoxDecoration(
                      color: AppColor.bgColor,
                      borderRadius: BorderRadius.circular(10.r),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              '${d['delivery_date']} • ${d['meal_slot']}',
                              style: fontRegular.copyWith(
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                            Text(
                              dStatus.toUpperCase(),
                              style: TextStyle(
                                fontSize: 10.sp,
                                fontWeight: FontWeight.w600,
                                color: isSkipped
                                    ? AppColor.error
                                    : isDelivered
                                        ? AppColor.green
                                        : AppColor.activeTxtColor,
                              ),
                            ),
                          ],
                        ),
                        if (dStatus == 'scheduled')
                          ElevatedButton(
                            style: ElevatedButton.styleFrom(
                              backgroundColor: AppColor.primaryColor,
                              elevation: 0,
                              padding: EdgeInsets.symmetric(
                                horizontal: 10.w,
                                vertical: 6.h,
                              ),
                              minimumSize: Size.zero,
                              tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                            ),
                            onPressed: c.submitting
                                ? null
                                : () => c.skipMeal(
                                    subId,
                                    skipDate: '${d['delivery_date']}',
                                    mealSlot: '${d['meal_slot']}',
                                  ),
                            child: Text(
                              'Skip ${d['meal_slot']}',
                              style: TextStyle(
                                fontSize: 10.sp,
                                color: Colors.white,
                              ),
                            ),
                          ),
                      ],
                    ),
                  );
                }),
              ],
            ],
          ),
        );
      }).toList(),
    );
  }

  Future<void> _openPayUpiSheet(
    BuildContext context,
    MealPlanController c,
    int subId,
  ) async {
    final utrInput = TextEditingController();
    XFile? sheetProof;
    await showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(18.r)),
      ),
      builder: (ctx) {
        return StatefulBuilder(
          builder: (ctx, setModalState) => Padding(
            padding: EdgeInsets.fromLTRB(
              16.w,
              16.h,
              16.w,
              MediaQuery.of(ctx).viewInsets.bottom + 20.h,
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Submit UPI Payment Proof', style: fontBoldWithColorBlack),
                SizedBox(height: 10.h),
                TextField(
                  controller: utrInput,
                  decoration: InputDecoration(
                    labelText: 'UTR / Reference Number',
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(10.r),
                    ),
                  ),
                ),
                SizedBox(height: 10.h),
                OutlinedButton.icon(
                  onPressed: () async {
                    final f = await ImagePicker().pickImage(
                      source: ImageSource.gallery,
                      imageQuality: 80,
                    );
                    if (f != null) {
                      setModalState(() => sheetProof = f);
                    }
                  },
                  icon: const Icon(Icons.image),
                  label: Text(
                    sheetProof != null
                        ? sheetProof!.name
                        : 'Attach Screenshot (Optional)',
                  ),
                ),
                SizedBox(height: 12.h),
                SizedBox(
                  width: double.infinity,
                  height: 44.h,
                  child: ElevatedButton(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColor.primaryColor,
                    ),
                    onPressed: () async {
                      Navigator.pop(ctx);
                      await c.submitExistingPayment(
                        subId,
                        method: 'upi_qr',
                        utr: utrInput.text,
                        proofFile: sheetProof,
                      );
                    },
                    child: const Text(
                      'Submit Verification',
                      style: TextStyle(color: Colors.white),
                    ),
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  // ---------------- TAB 3: 4-WEEK ROTATING MENU ----------------
  Widget _buildMenuTab(MealPlanController c) {
    final items = c.filteredMenu;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _sectionCard(
          title: '4-Week Rotating Menu Calendar',
          children: [
            _label('Week'),
            Row(
              children: [1, 2, 3, 4].map((wk) {
                final active = c.menuFilterWeek == wk;
                return Expanded(
                  child: GestureDetector(
                    onTap: () {
                      c.menuFilterWeek = wk;
                      c.update();
                    },
                    child: Container(
                      margin: EdgeInsets.symmetric(horizontal: 3.w),
                      padding: EdgeInsets.symmetric(vertical: 8.h),
                      decoration: BoxDecoration(
                        color: active ? AppColor.primaryColor : AppColor.itembg,
                        borderRadius: BorderRadius.circular(8.r),
                      ),
                      alignment: Alignment.center,
                      child: Text(
                        'W$wk',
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
            SizedBox(height: 8.h),
            _chipGroup(
              options: const ['All', 'Veg', 'Non-Veg'],
              selected: c.menuFilterPreference,
              onSelect: (v) {
                c.menuFilterPreference = v;
                c.update();
              },
            ),
            SizedBox(height: 6.h),
            _chipGroup(
              options: const ['All', 'Lunch', 'Dinner'],
              selected: c.menuFilterSlot,
              onSelect: (v) {
                c.menuFilterSlot = v;
                c.update();
              },
            ),
          ],
        ),
        SizedBox(height: 12.h),
        if (items.isEmpty)
          const Center(
            child: Padding(
              padding: EdgeInsets.all(20),
              child: Text('No menu items for this filter.'),
            ),
          )
        else
          ...items.map((m) {
            final dow = int.tryParse('${m['day_of_week'] ?? 1}') ?? 1;
            final dayName = dow >= 1 && dow <= 7 ? _dayNames[dow] : 'Day $dow';
            final isVeg = m['meal_preference'] == 'Veg';
            return Container(
              margin: EdgeInsets.only(bottom: 8.h),
              padding: EdgeInsets.all(12.r),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(12.r),
                border: Border.all(color: AppColor.dividerColor),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    width: 46.w,
                    padding: EdgeInsets.symmetric(vertical: 6.h),
                    decoration: BoxDecoration(
                      color: AppColor.addNewBtnColor,
                      borderRadius: BorderRadius.circular(8.r),
                    ),
                    alignment: Alignment.center,
                    child: Column(
                      children: [
                        Text(
                          dayName,
                          style: TextStyle(
                            fontSize: 11.sp,
                            fontWeight: FontWeight.w700,
                            color: AppColor.primaryColor,
                          ),
                        ),
                        Text(
                          '${m['meal_slot']}',
                          style: TextStyle(
                            fontSize: 9.sp,
                            color: AppColor.fontColor,
                          ),
                        ),
                      ],
                    ),
                  ),
                  SizedBox(width: 10.w),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                '${m['meal_name'] ?? ''}',
                                style: fontRegular.copyWith(
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ),
                            _pill(
                              '${m['meal_preference']}',
                              isVeg ? AppColor.preparing : AppColor.pending,
                              isVeg
                                  ? AppColor.preparingText
                                  : AppColor.pendingText,
                            ),
                          ],
                        ),
                        SizedBox(height: 6.h),
                        Wrap(
                          spacing: 6.w,
                          children: [
                            _macroTag('${m['calories_kcal'] ?? 0} kcal'),
                            _macroTag('P ${m['protein_g'] ?? 0}g'),
                            _macroTag('C ${m['carbs_g'] ?? 0}g'),
                            _macroTag('F ${m['fat_g'] ?? 0}g'),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            );
          }),
      ],
    );
  }

  // ---------------- SHARED UI HELPERS ----------------
  Widget _qrPreviewWidget(String url, {required double size}) {
    if (url.isEmpty) {
      return Container(
        width: size,
        height: size,
        decoration: BoxDecoration(
          color: AppColor.itembg,
          borderRadius: BorderRadius.circular(10.r),
        ),
        alignment: Alignment.center,
        child: const Icon(Icons.qr_code_2, size: 48),
      );
    }
    return ClipRRect(
      borderRadius: BorderRadius.circular(10.r),
      child: url.toLowerCase().endsWith('.svg')
          ? Container(
              width: size,
              height: size,
              color: Colors.white,
              padding: EdgeInsets.all(4.r),
              child: SvgPicture.network(url, fit: BoxFit.contain),
            )
          : CachedNetworkImage(
              imageUrl: url,
              width: size,
              height: size,
              fit: BoxFit.cover,
            ),
    );
  }

  Widget _sectionCard({
    required String title,
    required List<Widget> children,
  }) {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(14.r),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14.r),
        border: Border.all(color: AppColor.dividerColor),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: fontBoldWithColorBlack.copyWith(fontSize: 13.sp)),
          SizedBox(height: 10.h),
          ...children,
        ],
      ),
    );
  }

  Widget _label(String text) => Padding(
        padding: EdgeInsets.only(bottom: 6.h),
        child: Text(
          text,
          style: TextStyle(
            fontFamily: 'Rubik',
            fontSize: 11.sp,
            fontWeight: FontWeight.w600,
            color: AppColor.fontColor,
          ),
        ),
      );

  Widget _textInput(
    String label,
    TextEditingController ctrl, {
    String? hint,
    TextInputType type = TextInputType.text,
    int maxLines = 1,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _label(label),
        TextField(
          controller: ctrl,
          keyboardType: type,
          maxLines: maxLines,
          style: TextStyle(fontSize: 12.sp),
          decoration: InputDecoration(
            hintText: hint,
            isDense: true,
            filled: true,
            fillColor: AppColor.bgColor,
            contentPadding: EdgeInsets.symmetric(
              horizontal: 10.w,
              vertical: 10.h,
            ),
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10.r),
              borderSide: BorderSide.none,
            ),
          ),
        ),
      ],
    );
  }

  Widget _chipGroup({
    required List<String> options,
    required String selected,
    required ValueChanged<String> onSelect,
  }) {
    return Wrap(
      spacing: 6.w,
      runSpacing: 6.h,
      children: options.map((opt) {
        final active = selected == opt;
        return ChoiceChip(
          selected: active,
          label: Text(
            opt,
            style: TextStyle(
              fontSize: 10.sp,
              fontWeight: FontWeight.w500,
              color: active ? Colors.white : AppColor.fontColor,
            ),
          ),
          selectedColor: AppColor.primaryColor,
          backgroundColor: AppColor.itembg,
          onSelected: (_) => onSelect(opt),
        );
      }).toList(),
    );
  }

  Widget _paymentOptionTile({
    required String label,
    required bool selected,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: EdgeInsets.symmetric(vertical: 10.h, horizontal: 8.w),
        decoration: BoxDecoration(
          color: selected ? AppColor.addNewBtnColor : AppColor.bgColor,
          borderRadius: BorderRadius.circular(10.r),
          border: Border.all(
            color: selected ? AppColor.primaryColor : AppColor.dividerColor,
          ),
        ),
        alignment: Alignment.center,
        child: Text(
          label,
          style: TextStyle(
            fontSize: 11.sp,
            fontWeight: FontWeight.w600,
            color: selected ? AppColor.primaryColor : AppColor.fontColor,
          ),
        ),
      ),
    );
  }

  Widget _pill(String text, Color bg, Color fg) {
    return Container(
      padding: EdgeInsets.symmetric(horizontal: 6.w, vertical: 2.h),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(6.r),
      ),
      child: Text(
        text,
        style: TextStyle(
          fontSize: 9.sp,
          fontWeight: FontWeight.w600,
          color: fg,
        ),
      ),
    );
  }

  Widget _macroTag(String text) {
    return Container(
      padding: EdgeInsets.symmetric(horizontal: 6.w, vertical: 2.h),
      decoration: BoxDecoration(
        color: AppColor.itembg,
        borderRadius: BorderRadius.circular(6.r),
      ),
      child: Text(
        text,
        style: TextStyle(fontSize: 10.sp, color: AppColor.fontColor),
      ),
    );
  }
}

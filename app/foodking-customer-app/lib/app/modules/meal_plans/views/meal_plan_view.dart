import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:get/get.dart';
import 'package:image_picker/image_picker.dart';
import 'package:url_launcher/url_launcher.dart';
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
  final GlobalKey _formSectionKey = GlobalKey();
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

  static const List<int> _quickDayPresets = [4, 7, 14, 24, 30, 60];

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
                      'Fit Panther Meal Plans',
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
    final tabs = ['Subscribe & Plans', 'My Plan & Planner', '4-Wk Menu'];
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

  // ---------------- TAB 1: FITPANTHER CALCULATOR & SUBSCRIBE ----------------
  Widget _buildSubscribeTab(BuildContext context, MealPlanController c) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildPromoBar(c),
        SizedBox(height: 10.h),
        _buildPriceCalculatorCard(c),
        SizedBox(height: 12.h),
        _buildNutritionInsightCard(c),
        SizedBox(height: 12.h),
        _buildTodayMenuCarousel(c),
        SizedBox(height: 12.h),
        _buildInfoBanner(c),
        SizedBox(height: 12.h),
        Container(
          key: _formSectionKey,
          child: _sectionCard(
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
            _label('Selected Duration: ${c.computedDurationDays} Days (Synced with Calculator)'),
            Wrap(
              spacing: 6.w,
              runSpacing: 6.h,
              children: _quickDayPresets
                  .where((d) => d >= c.sliderMinDays && d <= c.sliderMaxDays)
                  .map((d) {
                    final active = c.computedDurationDays == d;
                    return ChoiceChip(
                      selected: active,
                      label: Text(
                        '$d Days',
                        style: TextStyle(
                          fontSize: 10.sp,
                          fontWeight: FontWeight.w600,
                          color: active ? Colors.white : AppColor.fontColor,
                        ),
                      ),
                      selectedColor: AppColor.primaryColor,
                      backgroundColor: AppColor.itembg,
                      onSelected: (_) => c.setDurationDays(d),
                    );
                  })
                  .toList(),
            ),
            SizedBox(height: 10.h),
            _label('Meal Plan'),
            _chipGroup(
              options: const ['1 Meal/Day', '2 Meal/Day'],
              selected: c.selectedMealsPerDay,
              onSelect: c.setMealsPerDay,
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
              'Erode Delivery Address (${c.deliveryRadiusKm}km Radius) *',
              c.addressCtrl,
              hint: 'Door No, Street, Landmark, Erode 638011',
              maxLines: 2,
            ),
          ],
        ),
        SizedBox(height: 12.h),
        _buildPaymentCard(c),
        SizedBox(height: 12.h),
        _buildSupportCard(c),
        SizedBox(height: 14.h),
        SizedBox(
          width: double.infinity,
          height: 50.h,
          child: ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: AppColor.accentGold,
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
                      color: AppColor.deepPurple,
                    ),
                  )
                : Text(
                    c.selectedPaymentMethod == 'gateway'
                        ? 'PAY ₹${c.computedTotalAmount.toStringAsFixed(0)} & ACTIVATE PLAN'
                        : 'SUBMIT PLAN & UPI DETAILS (₹${c.computedTotalAmount.toStringAsFixed(0)})',
                    style: TextStyle(
                      fontFamily: 'Rubik',
                      fontSize: 13.sp,
                      fontWeight: FontWeight.w800,
                      color: AppColor.fontColor,
                    ),
                  ),
          ),
        ),
      ],
    );
  }

  Widget _buildPromoBar(MealPlanController c) {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.symmetric(horizontal: 12.w, vertical: 8.h),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12.r),
        border: Border.all(color: AppColor.lavenderBadge),
      ),
      child: Row(
        children: [
          Expanded(
            child: Text(
              c.promoBannerText,
              style: TextStyle(
                fontSize: 11.sp,
                fontWeight: FontWeight.w600,
                color: AppColor.fontColor,
              ),
            ),
          ),
          SizedBox(width: 8.w),
          GestureDetector(
            onTap: c.applyDefaultPromo,
            child: Container(
              padding: EdgeInsets.symmetric(horizontal: 9.w, vertical: 4.h),
              decoration: BoxDecoration(
                color: AppColor.accentGold,
                borderRadius: BorderRadius.circular(6.r),
              ),
              child: Text(
                c.promoCodeExpected,
                style: TextStyle(
                  fontSize: 10.sp,
                  fontWeight: FontWeight.w800,
                  color: AppColor.fontColor,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPriceCalculatorCard(MealPlanController c) {
    final minD = c.sliderMinDays.toDouble();
    final maxD = c.sliderMaxDays > c.sliderMinDays
        ? c.sliderMaxDays.toDouble()
        : (c.sliderMinDays + 30).toDouble();
    final currentD = c.computedDurationDays.toDouble().clamp(minD, maxD);

    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(16.r),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [AppColor.deepPurple, AppColor.deepPurpleMid],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(20.r),
        boxShadow: const [
          BoxShadow(
            color: Color(0x332A0845),
            blurRadius: 14,
            offset: Offset(0, 6),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Center(
            child: Column(
              children: [
                Text(
                  'INTERACTIVE CALCULATOR',
                  style: TextStyle(
                    fontSize: 10.sp,
                    letterSpacing: 1.5,
                    fontWeight: FontWeight.w700,
                    color: AppColor.accentGold,
                  ),
                ),
                SizedBox(height: 3.h),
                Text(
                  'FITPANTHER PRICE CALCULATOR',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontFamily: 'Rubik',
                    fontSize: 17.sp,
                    fontWeight: FontWeight.w800,
                    color: Colors.white,
                  ),
                ),
                SizedBox(height: 4.h),
                Text(
                  'Configure your meal count & days slider to calculate your exact cost & savings.',
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 10.5.sp, color: Colors.white70),
                ),
              ],
            ),
          ),
          SizedBox(height: 14.h),
          Text(
            '1. SELECT SUBSCRIPTION FORMAT',
            style: TextStyle(
              fontSize: 10.5.sp,
              fontWeight: FontWeight.w700,
              color: Colors.white,
            ),
          ),
          SizedBox(height: 8.h),
          if (c.configLoading && c.plans.isEmpty)
            const Center(
              child: Padding(
                padding: EdgeInsets.all(14),
                child: CircularProgressIndicator(color: AppColor.accentGold),
              ),
            )
          else
            SizedBox(
              height: 100.h,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: c.plans.length,
                separatorBuilder: (ctx, i) => SizedBox(width: 8.w),
                itemBuilder: (_, idx) {
                  final plan = c.plans[idx];
                  final selected = c.selectedPlanCode == plan['code'];
                  return GestureDetector(
                    onTap: () => c.selectPlan(plan),
                    child: Container(
                      width: 140.w,
                      padding: EdgeInsets.all(10.r),
                      decoration: BoxDecoration(
                        color: selected
                            ? Colors.white.withOpacity(0.16)
                            : Colors.white.withOpacity(0.06),
                        borderRadius: BorderRadius.circular(14.r),
                        border: Border.all(
                          color: selected
                              ? AppColor.accentGold
                              : Colors.white24,
                          width: selected ? 1.8 : 1,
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
                                  color: selected
                                      ? AppColor.accentGold
                                      : Colors.white12,
                                  borderRadius: BorderRadius.circular(6.r),
                                ),
                                child: Text(
                                  '${plan['badge'] ?? 'Plan'}',
                                  style: TextStyle(
                                    fontSize: 8.5.sp,
                                    fontWeight: FontWeight.w700,
                                    color: selected
                                        ? AppColor.fontColor
                                        : Colors.white,
                                  ),
                                ),
                              ),
                              Text(
                                '${plan['days']}d',
                                style: TextStyle(
                                  fontSize: 10.sp,
                                  color: Colors.white70,
                                ),
                              ),
                            ],
                          ),
                          Text(
                            '${plan['name']}'.toUpperCase(),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 11.sp,
                              fontWeight: FontWeight.w700,
                              color: Colors.white,
                            ),
                          ),
                          Text(
                            '₹${plan['rate_per_meal']}/meal',
                            style: TextStyle(
                              fontSize: 13.sp,
                              fontWeight: FontWeight.w800,
                              color: AppColor.accentGold,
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
          Text(
            '2. MEALS PER DAY',
            style: TextStyle(
              fontSize: 10.5.sp,
              fontWeight: FontWeight.w700,
              color: Colors.white,
            ),
          ),
          SizedBox(height: 8.h),
          Row(
            children: [
              Expanded(
                child: _calcMealsOptionCard(
                  title: '1 MEAL / DAY',
                  subtitle: 'Lunch OR Dinner',
                  selected: c.computedMealsPerDay == 1,
                  onTap: () => c.setMealsPerDay('1 Meal/Day'),
                ),
              ),
              SizedBox(width: 8.w),
              Expanded(
                child: _calcMealsOptionCard(
                  title: '2 MEALS / DAY',
                  subtitle: 'Lunch AND Dinner',
                  selected: c.computedMealsPerDay == 2,
                  onTap: () => c.setMealsPerDay('2 Meal/Day'),
                ),
              ),
            ],
          ),
          SizedBox(height: 14.h),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Expanded(
                child: Text(
                  '3. SUBSCRIPTION DAYS: ${c.computedDurationDays} DAYS',
                  style: TextStyle(
                    fontSize: 10.5.sp,
                    fontWeight: FontWeight.w700,
                    color: AppColor.accentGold,
                  ),
                ),
              ),
              Row(
                children: [
                  _dayStepBtn(
                    Icons.remove,
                    () => c.setDurationDays(c.computedDurationDays - 1),
                  ),
                  SizedBox(width: 6.w),
                  _dayStepBtn(
                    Icons.add,
                    () => c.setDurationDays(c.computedDurationDays + 1),
                  ),
                ],
              ),
            ],
          ),
          SliderTheme(
            data: SliderTheme.of(context).copyWith(
              activeTrackColor: AppColor.accentGold,
              inactiveTrackColor: Colors.white24,
              thumbColor: AppColor.accentGold,
              overlayColor: AppColor.accentGold.withOpacity(0.2),
            ),
            child: Slider(
              min: minD,
              max: maxD,
              divisions: (maxD - minD).round().clamp(1, 180),
              value: currentD,
              onChanged: (val) => c.setDurationDays(val.round()),
            ),
          ),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                '${c.sliderMinDays} Days',
                style: TextStyle(fontSize: 10.sp, color: Colors.white60),
              ),
              Text(
                '${c.sliderMaxDays} Days',
                style: TextStyle(fontSize: 10.sp, color: Colors.white60),
              ),
            ],
          ),
          SizedBox(height: 12.h),
          Container(
            padding: EdgeInsets.all(14.r),
            decoration: BoxDecoration(
              color: Colors.white.withOpacity(0.08),
              borderRadius: BorderRadius.circular(14.r),
              border: Border.all(color: Colors.white12),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'COST BREAKDOWN',
                  style: TextStyle(
                    fontSize: 10.5.sp,
                    fontWeight: FontWeight.w800,
                    color: AppColor.accentGold,
                  ),
                ),
                SizedBox(height: 8.h),
                _breakdownRow('SELECTED PLAN', c.selectedPlanTitle.toUpperCase()),
                _breakdownRow(
                  'RATE PER MEAL',
                  '₹${c.computedRatePerMeal.toStringAsFixed(0)}',
                ),
                _breakdownRow('TOTAL MEALS COUNT', '${c.computedTotalMeals} MEALS'),
                SizedBox(height: 6.h),
                Row(
                  children: [
                    Expanded(
                      child: SizedBox(
                        height: 34.h,
                        child: TextField(
                          controller: c.promoCodeCtrl,
                          onChanged: (_) => c.update(),
                          style: TextStyle(color: Colors.white, fontSize: 11.sp),
                          decoration: InputDecoration(
                            hintText: 'Promo code (${c.promoCodeExpected})',
                            hintStyle: TextStyle(
                              color: Colors.white54,
                              fontSize: 10.sp,
                            ),
                            isDense: true,
                            filled: true,
                            fillColor: Colors.white12,
                            contentPadding: EdgeInsets.symmetric(
                              horizontal: 10.w,
                              vertical: 8.h,
                            ),
                            border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(8.r),
                              borderSide: BorderSide.none,
                            ),
                          ),
                        ),
                      ),
                    ),
                    SizedBox(width: 6.w),
                    ElevatedButton(
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColor.accentGold,
                        elevation: 0,
                        minimumSize: Size(0, 34.h),
                        padding: EdgeInsets.symmetric(horizontal: 12.w),
                      ),
                      onPressed: c.applyDefaultPromo,
                      child: Text(
                        'APPLY',
                        style: TextStyle(
                          fontSize: 10.sp,
                          fontWeight: FontWeight.w800,
                          color: AppColor.fontColor,
                        ),
                      ),
                    ),
                  ],
                ),
                SizedBox(height: 10.h),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      'TOTAL PRICE',
                      style: TextStyle(fontSize: 11.sp, color: Colors.white70),
                    ),
                    Text(
                      '₹${c.computedTotalAmount.toStringAsFixed(0)}',
                      style: TextStyle(
                        fontSize: 22.sp,
                        fontWeight: FontWeight.w800,
                        color: Colors.white,
                      ),
                    ),
                  ],
                ),
                SizedBox(height: 4.h),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      'TOTAL SAVINGS',
                      style: TextStyle(fontSize: 10.5.sp, color: Colors.white70),
                    ),
                    Text(
                      '₹${c.computedSavingsAmount.toStringAsFixed(0)}',
                      style: TextStyle(
                        fontSize: 13.sp,
                        fontWeight: FontWeight.w800,
                        color: AppColor.emeraldSavings,
                      ),
                    ),
                  ],
                ),
                SizedBox(height: 10.h),
                SizedBox(
                  width: double.infinity,
                  height: 42.h,
                  child: ElevatedButton(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColor.accentGold,
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10.r),
                      ),
                    ),
                    onPressed: () {
                      final ctx = _formSectionKey.currentContext;
                      if (ctx != null) {
                        Scrollable.ensureVisible(
                          ctx,
                          duration: const Duration(milliseconds: 350),
                        );
                      }
                    },
                    child: Text(
                      'PROCEED WITH ${c.computedTotalMeals} MEALS',
                      style: TextStyle(
                        fontSize: 11.5.sp,
                        fontWeight: FontWeight.w800,
                        color: AppColor.fontColor,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _calcMealsOptionCard({
    required String title,
    required String subtitle,
    required bool selected,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: EdgeInsets.all(10.r),
        decoration: BoxDecoration(
          color: selected
              ? Colors.white.withOpacity(0.16)
              : Colors.white.withOpacity(0.06),
          borderRadius: BorderRadius.circular(12.r),
          border: Border.all(
            color: selected ? AppColor.accentGold : Colors.white24,
            width: selected ? 1.5 : 1,
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              title,
              style: TextStyle(
                fontSize: 11.sp,
                fontWeight: FontWeight.w700,
                color: Colors.white,
              ),
            ),
            SizedBox(height: 2.h),
            Text(
              subtitle,
              style: TextStyle(fontSize: 10.sp, color: Colors.white70),
            ),
          ],
        ),
      ),
    );
  }

  Widget _dayStepBtn(IconData icon, VoidCallback onTap) {
    return InkWell(
      onTap: onTap,
      child: Container(
        padding: EdgeInsets.all(5.r),
        decoration: BoxDecoration(
          color: Colors.white12,
          borderRadius: BorderRadius.circular(6.r),
        ),
        child: Icon(icon, size: 15.sp, color: Colors.white),
      ),
    );
  }

  Widget _breakdownRow(String k, String v) {
    return Padding(
      padding: EdgeInsets.symmetric(vertical: 3.h),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(k, style: TextStyle(fontSize: 10.sp, color: Colors.white70)),
          Text(
            v,
            style: TextStyle(
              fontSize: 10.5.sp,
              fontWeight: FontWeight.w700,
              color: AppColor.accentGold,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildNutritionInsightCard(MealPlanController c) {
    final bmiStr = c.estimatedBmi != null
        ? c.estimatedBmi!.toStringAsFixed(1)
        : '--';
    return _sectionCard(
      title: 'Live Health & Macro Target',
      children: [
        Row(
          children: [
            Expanded(
              child: Container(
                padding: EdgeInsets.all(10.r),
                decoration: BoxDecoration(
                  color: AppColor.lavenderSurface,
                  borderRadius: BorderRadius.circular(10.r),
                ),
                child: Column(
                  children: [
                    Text(
                      bmiStr,
                      style: TextStyle(
                        fontSize: 18.sp,
                        fontWeight: FontWeight.w800,
                        color: AppColor.fontColor,
                      ),
                    ),
                    Text('Estimated BMI', style: fontSizeSmallGray),
                  ],
                ),
              ),
            ),
            SizedBox(width: 10.w),
            Expanded(
              child: Container(
                padding: EdgeInsets.all(10.r),
                decoration: BoxDecoration(
                  color: AppColor.lavenderSurface,
                  borderRadius: BorderRadius.circular(10.r),
                ),
                child: Column(
                  children: [
                    Text(
                      '${c.dailyProteinTargetG}g / day',
                      style: TextStyle(
                        fontSize: 18.sp,
                        fontWeight: FontWeight.w800,
                        color: AppColor.primaryColor,
                      ),
                    ),
                    Text('Protein Target', style: fontSizeSmallGray),
                  ],
                ),
              ),
            ),
          ],
        ),
        SizedBox(height: 8.h),
        Text(
          '${c.selectedGoal} • ${c.calorieGuide}',
          style: fontSizeSmallGray,
        ),
      ],
    );
  }

  Widget _buildTodayMenuCarousel(MealPlanController c) {
    final items = c.todayMenuHighlights;
    if (items.isEmpty) return const SizedBox.shrink();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text('Today\'s Rotating Kitchen Menu', style: fontBoldWithColorBlack),
            TextButton(
              onPressed: () => c.setTab(2),
              child: const Text(
                'View All 4 Weeks',
                style: TextStyle(color: AppColor.primaryColor),
              ),
            ),
          ],
        ),
        SizedBox(
          height: 92.h,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            itemCount: items.length,
            separatorBuilder: (ctx, i) => SizedBox(width: 8.w),
            itemBuilder: (_, idx) {
              final m = items[idx];
              return Container(
                width: 185.w,
                padding: EdgeInsets.all(10.r),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12.r),
                  border: Border.all(color: AppColor.dividerColor),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      '${m['meal_name'] ?? ''}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: fontRegular.copyWith(fontWeight: FontWeight.w700),
                    ),
                    Text(
                      '${m['meal_slot']} • ${m['meal_preference']}',
                      style: fontSizeSmallGray,
                    ),
                    Text(
                      '${m['calories_kcal']} kcal • ${m['protein_g']}g P',
                      style: TextStyle(
                        fontSize: 10.5.sp,
                        fontWeight: FontWeight.w700,
                        color: AppColor.primaryColor,
                      ),
                    ),
                  ],
                ),
              );
            },
          ),
        ),
      ],
    );
  }

  Widget _buildSupportCard(MealPlanController c) {
    final cleanPhone = c.supportPhone.replaceAll(RegExp(r'[^0-9+]'), '');
    return _sectionCard(
      title: 'Support & ${c.deliveryRadiusKm}km Erode Delivery Zone',
      children: [
        Text('Kitchen: ${c.kitchenAddress}', style: fontSizeSmallGray),
        SizedBox(height: 4.h),
        Text(
          'Nutritionist Email: ${c.supportEmail}',
          style: fontSizeSmallGray,
        ),
        SizedBox(height: 8.h),
        Row(
          children: [
            Expanded(
              child: OutlinedButton.icon(
                onPressed: () => launchUrl(
                  Uri.parse('tel:$cleanPhone'),
                  mode: LaunchMode.externalApplication,
                ),
                icon: Icon(Icons.call, size: 15.sp, color: AppColor.primaryColor),
                label: Text(
                  c.supportPhone,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(fontSize: 10.5.sp, color: AppColor.fontColor),
                ),
              ),
            ),
            SizedBox(width: 8.w),
            Expanded(
              child: OutlinedButton.icon(
                onPressed: () => launchUrl(
                  Uri.parse('https://wa.me/${cleanPhone.replaceAll('+', '')}'),
                  mode: LaunchMode.externalApplication,
                ),
                icon: Icon(Icons.chat, size: 15.sp, color: AppColor.emeraldSavings),
                label: Text(
                  'WhatsApp Order',
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(fontSize: 10.5.sp, color: AppColor.fontColor),
                ),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildInfoBanner(MealPlanController c) {
    return Container(
      padding: EdgeInsets.all(12.r),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xff2A0845), Color(0xff5B21B6)],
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
            'Pays via Fit Panther Online Gateway and immediately activates your daily meal schedule.',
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
                SizedBox(height: 14.h),
                _buildPlannerHeaderBox(c, subId, deliveries),
                SizedBox(height: 10.h),
                _buildDraggableMenuStrip(c),
                SizedBox(height: 10.h),
                ...deliveries.map((d) {
                  final dStatus = (d['status'] ?? 'scheduled').toString();
                  final isSkipped = dStatus == 'skipped';
                  final isDelivered = dStatus == 'delivered';
                  final isCustomized =
                      d['is_customized'] == true || d['is_customized'] == 1;
                  final dishName = (d['planned_meal_name'] ??
                          'Fit Panther Chef Daily Rotation')
                      .toString();
                  final notes = (d['customization_notes'] ?? '').toString();
                  final kcal = d['calories_kcal'];
                  final pro = d['protein_g'];
                  final carbs = d['carbs_g'];
                  final fat = d['fat_g'];
                  final fib = d['fiber_g'];
                  final microText = _microSummary(d['micronutrients']);
                  final delivId = int.tryParse('${d['id'] ?? 0}') ?? 0;
                  final canEdit =
                      dStatus == 'scheduled' || dStatus == 'paused';

                  final recipeItems = List<Map<String, dynamic>>.from(
                    (d['recipe_items'] as List? ?? []).map(
                      (e) => Map<String, dynamic>.from(e as Map),
                    ),
                  );

                  return DragTarget<Map<String, dynamic>>(
                    onWillAcceptWithDetails: (_) => canEdit && !c.submitting,
                    onAcceptWithDetails: (details) {
                      final dropped = details.data;
                      final menuId = int.tryParse('${dropped['id'] ?? 0}') ?? 0;
                      if (menuId > 0) {
                        final isRecipe = dropped['_sourceType'] == 'recipe' ||
                            dropped['is_recipe'] == true ||
                            dropped['is_recipe'] == 1;
                        if (isRecipe) {
                          c.customizePlannerMeal(
                            subId,
                            deliveryId: delivId,
                            itemId: menuId,
                            action: 'add_recipe',
                          );
                        } else {
                          c.customizePlannerMeal(
                            subId,
                            deliveryId: delivId,
                            rotatingMenuId: menuId,
                          );
                        }
                      }
                    },
                    builder: (context, candidateData, _) {
                      final isDragOver = candidateData.isNotEmpty;
                      return Container(
                        margin: EdgeInsets.only(bottom: 8.h),
                        padding: EdgeInsets.all(11.r),
                        decoration: BoxDecoration(
                          color: isDragOver
                              ? AppColor.lavenderBadge
                              : isCustomized
                                  ? AppColor.lavenderSurface
                                  : AppColor.bgColor,
                          borderRadius: BorderRadius.circular(12.r),
                          border: Border.all(
                            width: isDragOver ? 2 : 1,
                            color: isDragOver || isCustomized
                                ? AppColor.primaryColor
                                : AppColor.lavenderBadge,
                          ),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(
                                  '${d['delivery_date']} • ${d['meal_slot']}',
                                  style: fontRegular.copyWith(
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                Row(
                                  children: [
                                    if (isCustomized)
                                      Container(
                                        margin: EdgeInsets.only(right: 6.w),
                                        padding: EdgeInsets.symmetric(
                                          horizontal: 6.w,
                                          vertical: 2.h,
                                        ),
                                        decoration: BoxDecoration(
                                          color: AppColor.accentGold,
                                          borderRadius:
                                              BorderRadius.circular(6.r),
                                        ),
                                        child: Text(
                                          'SWAPPED',
                                          style: TextStyle(
                                            fontSize: 8.5.sp,
                                            fontWeight: FontWeight.w800,
                                            color: AppColor.fontColor,
                                          ),
                                        ),
                                      ),
                                    Text(
                                      dStatus.toUpperCase(),
                                      style: TextStyle(
                                        fontSize: 10.sp,
                                        fontWeight: FontWeight.w700,
                                        color: isSkipped
                                            ? AppColor.error
                                            : isDelivered
                                                ? AppColor.green
                                                : AppColor.activeTxtColor,
                                      ),
                                    ),
                                  ],
                                ),
                              ],
                            ),
                            if (isDragOver) ...[
                              SizedBox(height: 4.h),
                              Text(
                                'Release to plan dropped dish here',
                                style: TextStyle(
                                  fontSize: 10.sp,
                                  fontWeight: FontWeight.w800,
                                  color: AppColor.primaryColor,
                                ),
                              ),
                            ],
                            SizedBox(height: 5.h),
                            Text(
                              dishName,
                              style: TextStyle(
                                fontSize: 11.5.sp,
                                fontWeight: FontWeight.w600,
                                color: AppColor.fontColor,
                              ),
                            ),
                            if (recipeItems.isNotEmpty) ...[
                              SizedBox(height: 5.h),
                              Wrap(
                                spacing: 5.w,
                                runSpacing: 5.h,
                                children: recipeItems.map((ri) {
                                  final riId =
                                      int.tryParse('${ri['item_id'] ?? 0}') ?? 0;
                                  final riQty =
                                      int.tryParse('${ri['qty'] ?? 1}') ?? 1;
                                  return Container(
                                    padding: EdgeInsets.symmetric(
                                      horizontal: 7.w,
                                      vertical: 3.h,
                                    ),
                                    decoration: BoxDecoration(
                                      color: Colors.white,
                                      borderRadius: BorderRadius.circular(8.r),
                                      border: Border.all(
                                        color: AppColor.lavenderBadge,
                                      ),
                                    ),
                                    child: Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Text(
                                          '${ri['name'] ?? 'Recipe'}',
                                          style: TextStyle(
                                            fontSize: 9.sp,
                                            fontWeight: FontWeight.w700,
                                            color: AppColor.fontColor,
                                          ),
                                        ),
                                        if (canEdit && riId > 0) ...[
                                          SizedBox(width: 4.w),
                                          InkWell(
                                            onTap: c.submitting || riQty <= 1
                                                ? null
                                                : () => c.customizePlannerMeal(
                                                      subId,
                                                      deliveryId: delivId,
                                                      itemId: riId,
                                                      action: 'set_qty',
                                                      qty: riQty - 1,
                                                    ),
                                            child: Padding(
                                              padding: EdgeInsets.symmetric(
                                                horizontal: 3.w,
                                              ),
                                              child: Text(
                                                '-',
                                                style: TextStyle(
                                                  fontSize: 10.sp,
                                                  fontWeight: FontWeight.w800,
                                                  color: AppColor.primaryColor,
                                                ),
                                              ),
                                            ),
                                          ),
                                          Text(
                                            '×$riQty',
                                            style: TextStyle(
                                              fontSize: 9.sp,
                                              fontWeight: FontWeight.w800,
                                              color: AppColor.primaryColor,
                                            ),
                                          ),
                                          InkWell(
                                            onTap: c.submitting
                                                ? null
                                                : () => c.customizePlannerMeal(
                                                      subId,
                                                      deliveryId: delivId,
                                                      itemId: riId,
                                                      action: 'set_qty',
                                                      qty: riQty + 1,
                                                    ),
                                            child: Padding(
                                              padding: EdgeInsets.symmetric(
                                                horizontal: 3.w,
                                              ),
                                              child: Text(
                                                '+',
                                                style: TextStyle(
                                                  fontSize: 10.sp,
                                                  fontWeight: FontWeight.w800,
                                                  color: AppColor.primaryColor,
                                                ),
                                              ),
                                            ),
                                          ),
                                          InkWell(
                                            onTap: c.submitting
                                                ? null
                                                : () => c.customizePlannerMeal(
                                                      subId,
                                                      deliveryId: delivId,
                                                      itemId: riId,
                                                      action: 'remove_recipe',
                                                    ),
                                            child: Padding(
                                              padding: EdgeInsets.only(left: 2.w),
                                              child: Text(
                                                '×',
                                                style: TextStyle(
                                                  fontSize: 10.sp,
                                                  fontWeight: FontWeight.w800,
                                                  color: AppColor.error,
                                                ),
                                              ),
                                            ),
                                          ),
                                        ] else if (riQty > 1) ...[
                                          Text(
                                            ' ×$riQty',
                                            style: TextStyle(
                                              fontSize: 9.sp,
                                              fontWeight: FontWeight.w800,
                                              color: AppColor.primaryColor,
                                            ),
                                          ),
                                        ],
                                      ],
                                    ),
                                  );
                                }).toList(),
                              ),
                            ],
                            if (kcal != null) ...[
                              SizedBox(height: 4.h),
                              Text(
                                '$kcal kcal • ${pro ?? 0}g P • ${carbs ?? 0}g C • ${fat ?? 0}g F${fib != null ? ' • ${fib}g Fib' : ''}',
                                style: TextStyle(
                                  fontSize: 10.sp,
                                  fontWeight: FontWeight.w600,
                                  color: AppColor.primaryColor,
                                ),
                              ),
                            ],
                            if (microText.isNotEmpty) ...[
                              SizedBox(height: 3.h),
                              Text(
                                'Micros: $microText',
                                style: TextStyle(
                                  fontSize: 9.5.sp,
                                  fontWeight: FontWeight.w600,
                                  color: AppColor.green,
                                ),
                              ),
                            ],
                            if (notes.isNotEmpty) ...[
                              SizedBox(height: 3.h),
                              Text(
                                'Note: $notes',
                                style: TextStyle(
                                  fontSize: 10.sp,
                                  color: AppColor.gray,
                                  fontStyle: FontStyle.italic,
                                ),
                              ),
                            ],
                            if (canEdit) ...[
                              SizedBox(height: 8.h),
                              Row(
                                children: [
                                  Expanded(
                                    child: ElevatedButton.icon(
                                      style: ElevatedButton.styleFrom(
                                        backgroundColor: AppColor.primaryColor,
                                        elevation: 0,
                                        padding:
                                            EdgeInsets.symmetric(vertical: 7.h),
                                        minimumSize: Size.zero,
                                        tapTargetSize:
                                            MaterialTapTargetSize.shrinkWrap,
                                      ),
                                      onPressed: c.submitting
                                          ? null
                                          : () => _openSwapDishSheet(
                                              context,
                                              c,
                                              subId,
                                              delivId,
                                              d,
                                            ),
                                      icon: Icon(
                                        Icons.swap_horiz,
                                        size: 14.sp,
                                        color: Colors.white,
                                      ),
                                      label: Text(
                                        'Swap Dish / Note',
                                        style: TextStyle(
                                          fontSize: 10.sp,
                                          fontWeight: FontWeight.w700,
                                          color: Colors.white,
                                        ),
                                      ),
                                    ),
                                  ),
                                  if (dStatus == 'scheduled') ...[
                                    SizedBox(width: 8.w),
                                    OutlinedButton(
                                      style: OutlinedButton.styleFrom(
                                        side: const BorderSide(
                                          color: AppColor.error,
                                        ),
                                        padding: EdgeInsets.symmetric(
                                          horizontal: 10.w,
                                          vertical: 7.h,
                                        ),
                                        minimumSize: Size.zero,
                                        tapTargetSize:
                                            MaterialTapTargetSize.shrinkWrap,
                                      ),
                                      onPressed: c.submitting
                                          ? null
                                          : () => c.skipMeal(
                                              subId,
                                              skipDate: '${d['delivery_date']}',
                                              mealSlot: '${d['meal_slot']}',
                                            ),
                                      child: Text(
                                        'Skip',
                                        style: TextStyle(
                                          fontSize: 10.sp,
                                          fontWeight: FontWeight.w700,
                                          color: AppColor.error,
                                        ),
                                      ),
                                    ),
                                  ],
                                ],
                              ),
                            ],
                          ],
                        ),
                      );
                    },
                  );
                }),
              ],
            ],
          ),
        );
      }).toList(),
    );
  }

  Widget _buildDraggableMenuStrip(MealPlanController c) {
    final dishes = c.recipes.isNotEmpty
        ? c.recipes
            .map((r) => {...r, '_sourceType': 'recipe', 'meal_name': r['name']})
            .take(32)
            .toList()
        : c.uniquePlannerDishes.take(16).toList();
    if (dishes.isEmpty) return const SizedBox.shrink();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Hold & drag individual recipes onto any day below to mix & match:',
          style: TextStyle(
            fontSize: 10.sp,
            fontWeight: FontWeight.w700,
            color: AppColor.primaryColor,
          ),
        ),
        SizedBox(height: 6.h),
        SizedBox(
          height: 70.h,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            itemCount: dishes.length,
            separatorBuilder: (_, __) => SizedBox(width: 8.w),
            itemBuilder: (_, i) {
              final m = dishes[i];
              final labelName = (m['meal_name'] ?? m['name'] ?? '').toString();
              final roleOrPref = (m['recipe_role'] ?? m['meal_preference'] ?? '').toString();
              final serving = (m['serving_size'] ?? '').toString();
              final servingStr = serving.isNotEmpty ? ' • $serving' : '';
              final chip = Container(
                width: 175.w,
                padding: EdgeInsets.all(8.r),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(10.r),
                  border: Border.all(color: AppColor.lavenderBadge),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Text(
                      '⋮⋮ $labelName',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 10.sp,
                        fontWeight: FontWeight.w700,
                        color: AppColor.fontColor,
                      ),
                    ),
                    SizedBox(height: 3.h),
                    Text(
                      '${m['calories_kcal'] ?? 0} kcal • ${m['protein_g'] ?? 0}g P • $roleOrPref$servingStr',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 9.sp,
                        fontWeight: FontWeight.w600,
                        color: AppColor.primaryColor,
                      ),
                    ),
                  ],
                ),
              );
              return LongPressDraggable<Map<String, dynamic>>(
                data: m,
                feedback: Material(
                  color: Colors.transparent,
                  child: Opacity(opacity: 0.9, child: chip),
                ),
                child: chip,
              );
            },
          ),
        ),
      ],
    );
  }

  String _microSummary(dynamic micros) {
    if (micros is! Map) return '';
    final parts = <String>[];
    if (micros['iron_mg'] != null) parts.add('Fe ${micros['iron_mg']}mg');
    if (micros['calcium_mg'] != null) parts.add('Ca ${micros['calcium_mg']}mg');
    if (micros['vitamin_c_mg'] != null) parts.add('VitC ${micros['vitamin_c_mg']}mg');
    if (micros['magnesium_mg'] != null) parts.add('Mg ${micros['magnesium_mg']}mg');
    return parts.take(4).join(' • ');
  }

  Widget _buildPlannerHeaderBox(
    MealPlanController c,
    int subId,
    List<Map<String, dynamic>> deliveries,
  ) {
    final activeRows = deliveries
        .where((d) => !['skipped', 'cancelled'].contains(d['status']))
        .toList();
    final totalKcal = activeRows.fold<int>(
      0,
      (sum, d) => sum + (int.tryParse('${d['calories_kcal'] ?? 0}') ?? 0),
    );
    final totalPro = activeRows.fold<int>(
      0,
      (sum, d) => sum + (int.tryParse('${d['protein_g'] ?? 0}') ?? 0),
    );
    final avgKcal = activeRows.isNotEmpty
        ? (totalKcal / activeRows.length).round()
        : 0;
    final swapped = activeRows
        .where((d) => d['is_customized'] == true || d['is_customized'] == 1)
        .length;

    const strategies = [
      ('high_protein', 'High Protein'),
      ('low_carb_fat_burn', 'Fat Burn Low-Cal'),
      ('tamil_traditional', 'Tamil Millet'),
      ('pure_veg', 'Pure Veg'),
      ('balanced', 'Reset 4-Wk'),
    ];

    return Container(
      padding: EdgeInsets.all(11.r),
      decoration: BoxDecoration(
        color: AppColor.lavenderSurface,
        borderRadius: BorderRadius.circular(12.r),
        border: Border.all(color: AppColor.lavenderBadge),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'MEAL PLANNER & GOAL AUTO-FILL',
                style: TextStyle(
                  fontSize: 10.sp,
                  fontWeight: FontWeight.w800,
                  color: AppColor.primaryColor,
                ),
              ),
              Text(
                'Avg $avgKcal kcal • ${totalPro}g P • $swapped swapped',
                style: TextStyle(
                  fontSize: 9.5.sp,
                  fontWeight: FontWeight.w700,
                  color: AppColor.fontColor,
                ),
              ),
            ],
          ),
          SizedBox(height: 8.h),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: strategies.map((st) {
                return Padding(
                  padding: EdgeInsets.only(right: 6.w),
                  child: ActionChip(
                    backgroundColor: Colors.white,
                    side: const BorderSide(color: AppColor.lavenderBadge),
                    label: Text(
                      st.$2,
                      style: TextStyle(
                        fontSize: 10.sp,
                        fontWeight: FontWeight.w700,
                        color: AppColor.fontColor,
                      ),
                    ),
                    onPressed: c.submitting
                        ? null
                        : () => c.autoPlanSchedule(subId, st.$1),
                  ),
                );
              }).toList(),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _openSwapDishSheet(
    BuildContext context,
    MealPlanController c,
    int subId,
    int deliveryId,
    Map<String, dynamic> delivery,
  ) async {
    int? selectedMenuId = int.tryParse('${delivery['rotating_menu_id'] ?? ''}');
    String prefFilter = (delivery['meal_preference'] ?? 'All').toString();
    if (prefFilter != 'Veg' && prefFilter != 'Non-Veg') {
      prefFilter = 'All';
    }
    String searchText = '';
    final notesCtrl = TextEditingController(
      text: (delivery['customization_notes'] ?? '').toString(),
    );

    await showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20.r)),
      ),
      builder: (ctx) {
        return StatefulBuilder(
          builder: (ctx, setSheetState) {
            final options = c.uniquePlannerDishes.where((m) {
              if (prefFilter != 'All' && m['meal_preference'] != prefFilter) {
                return false;
              }
              if (searchText.trim().isNotEmpty &&
                  !'${m['meal_name'] ?? ''}'
                      .toLowerCase()
                      .contains(searchText.toLowerCase())) {
                return false;
              }
              return true;
            }).toList();

            return SizedBox(
              height: MediaQuery.of(ctx).size.height * 0.78,
              child: Padding(
                padding: EdgeInsets.fromLTRB(
                  16.w,
                  14.h,
                  16.w,
                  MediaQuery.of(ctx).viewInsets.bottom + 14.h,
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Swap Dish • ${delivery['delivery_date']} (${delivery['meal_slot']})',
                      style: fontBoldWithColorBlack,
                    ),
                    SizedBox(height: 8.h),
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            onChanged: (v) =>
                                setSheetState(() => searchText = v),
                            decoration: InputDecoration(
                              hintText: 'Search dish (millet, chicken, paneer...)',
                              isDense: true,
                              filled: true,
                              fillColor: AppColor.bgColor,
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(10.r),
                                borderSide: BorderSide.none,
                              ),
                            ),
                          ),
                        ),
                        SizedBox(width: 8.w),
                        DropdownButton<String>(
                          value: prefFilter,
                          items: const ['All', 'Non-Veg', 'Veg']
                              .map((p) => DropdownMenuItem(
                                    value: p,
                                    child: Text(p, style: const TextStyle(fontSize: 12)),
                                  ))
                              .toList(),
                          onChanged: (v) {
                            if (v != null) setSheetState(() => prefFilter = v);
                          },
                        ),
                      ],
                    ),
                    SizedBox(height: 8.h),
                    Expanded(
                      child: ListView.builder(
                        itemCount: options.length,
                        itemBuilder: (_, idx) {
                          final m = options[idx];
                          final id = int.tryParse('${m['id'] ?? 0}');
                          final active = selectedMenuId == id;
                          return GestureDetector(
                            onTap: () =>
                                setSheetState(() => selectedMenuId = id),
                            child: Container(
                              margin: EdgeInsets.only(bottom: 7.h),
                              padding: EdgeInsets.all(10.r),
                              decoration: BoxDecoration(
                                color: active
                                    ? AppColor.lavenderSurface
                                    : Colors.white,
                                borderRadius: BorderRadius.circular(12.r),
                                border: Border.all(
                                  color: active
                                      ? AppColor.primaryColor
                                      : AppColor.dividerColor,
                                  width: active ? 1.5 : 1,
                                ),
                              ),
                              child: Row(
                                children: [
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          '${m['meal_name'] ?? ''}',
                                          style: TextStyle(
                                            fontSize: 11.5.sp,
                                            fontWeight: FontWeight.w700,
                                            color: AppColor.fontColor,
                                          ),
                                        ),
                                        Text(
                                          '${m['meal_preference']} • ${m['calories_kcal']} kcal • ${m['protein_g']}g P',
                                          style: TextStyle(
                                            fontSize: 10.sp,
                                            color: AppColor.primaryColor,
                                            fontWeight: FontWeight.w600,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  if (active)
                                    const Icon(
                                      Icons.check_circle,
                                      color: AppColor.primaryColor,
                                    ),
                                ],
                              ),
                            ),
                          );
                        },
                      ),
                    ),
                    SizedBox(height: 8.h),
                    TextField(
                      controller: notesCtrl,
                      decoration: InputDecoration(
                        labelText: 'Cooking Note (optional)',
                        hintText: 'e.g. Less spicy, dairy-free prep...',
                        isDense: true,
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(10.r),
                        ),
                      ),
                    ),
                    SizedBox(height: 10.h),
                    SizedBox(
                      width: double.infinity,
                      height: 44.h,
                      child: ElevatedButton(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColor.primaryColor,
                        ),
                        onPressed: () async {
                          Navigator.pop(ctx);
                          await c.customizePlannerMeal(
                            subId,
                            deliveryId: deliveryId,
                            rotatingMenuId: selectedMenuId,
                            notes: notesCtrl.text,
                          );
                        },
                        child: const Text(
                          'Save Dish & Note',
                          style: TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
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
          title: 'Weekly Healthy Meal Menu (fitpanther.in)',
          children: [
            _label('Select Menu Week'),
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
                        'WEEK $wk',
                        style: TextStyle(
                          fontSize: 10.5.sp,
                          fontWeight: FontWeight.w700,
                          color: active ? Colors.white : AppColor.fontColor,
                        ),
                      ),
                    ),
                  ),
                );
              }).toList(),
            ),
            SizedBox(height: 10.h),
            _label('Select Day'),
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [0, 1, 2, 3, 4, 5, 6].map((d) {
                  final active = c.menuFilterDay == d;
                  final label = d == 0
                      ? 'All Days'
                      : 'Day $d (${_dayNames[d]})';
                  return Padding(
                    padding: EdgeInsets.only(right: 6.w),
                    child: ChoiceChip(
                      selected: active,
                      label: Text(
                        label,
                        style: TextStyle(
                          fontSize: 10.sp,
                          fontWeight: FontWeight.w600,
                          color: active ? Colors.white : AppColor.fontColor,
                        ),
                      ),
                      selectedColor: AppColor.primaryColor,
                      backgroundColor: AppColor.itembg,
                      onSelected: (_) {
                        c.menuFilterDay = d;
                        c.update();
                      },
                    ),
                  );
                }).toList(),
              ),
            ),
            SizedBox(height: 8.h),
            _label('Diet Preference'),
            _chipGroup(
              options: const ['Non-Veg', 'Veg', 'All'],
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
            final slot = (m['meal_slot'] ?? 'Lunch').toString();
            final isLunch = slot.toLowerCase() == 'lunch';
            final isVeg = m['meal_preference'] == 'Veg';
            final kcal = int.tryParse('${m['calories_kcal'] ?? 0}') ?? 0;
            final pro = int.tryParse('${m['protein_g'] ?? 0}') ?? 0;
            final carbs = int.tryParse('${m['carbs_g'] ?? 0}') ?? 0;
            final fat = int.tryParse('${m['fat_g'] ?? 0}') ?? 0;
            final fiber = int.tryParse('${m['fiber_g'] ?? 7}') ?? 7;
            final dishParts = '${m['meal_name'] ?? ''}'
                .split(',')
                .map((s) => s.trim())
                .where((s) => s.isNotEmpty)
                .toList();
            final tags = (m['dietary_tags'] ?? '').toString();
            final allergen = (m['allergen_info'] ?? '').toString();
            final prep = (m['prep_notes'] ?? '').toString();

            return Container(
              margin: EdgeInsets.only(bottom: 12.h),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(18.r),
                border: Border.all(color: AppColor.lavenderBadge),
                boxShadow: const [
                  BoxShadow(
                    color: Color(0x142A0845),
                    blurRadius: 10,
                    offset: Offset(0, 4),
                  ),
                ],
              ),
              clipBehavior: Clip.antiAlias,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    padding: EdgeInsets.symmetric(
                      horizontal: 14.w,
                      vertical: 10.h,
                    ),
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        colors: isLunch
                            ? const [Color(0xFF6D28D9), Color(0xFF4338CA)]
                            : const [Color(0xFF312E81), AppColor.deepPurple],
                      ),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Row(
                          children: [
                            Icon(
                              isLunch ? Icons.wb_sunny : Icons.nights_stay,
                              color: AppColor.accentGold,
                              size: 16.sp,
                            ),
                            SizedBox(width: 6.w),
                            Text(
                              isLunch
                                  ? "CHEF'S LUNCH PREP • $dayName"
                                  : "CHEF'S DINNER PREP • $dayName",
                              style: TextStyle(
                                color: Colors.white,
                                fontSize: 10.5.sp,
                                fontWeight: FontWeight.w800,
                                letterSpacing: 0.6,
                              ),
                            ),
                          ],
                        ),
                        Container(
                          padding: EdgeInsets.symmetric(
                            horizontal: 8.w,
                            vertical: 3.h,
                          ),
                          decoration: BoxDecoration(
                            color: Colors.white.withOpacity(0.18),
                            borderRadius: BorderRadius.circular(12.r),
                          ),
                          child: Text(
                            '$kcal Cal',
                            style: TextStyle(
                              color: Colors.white,
                              fontSize: 10.5.sp,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  Padding(
                    padding: EdgeInsets.all(12.r),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(
                              isVeg
                                  ? 'BALANCED VEGGIE ${slot.toUpperCase()}'
                                  : 'HIGH PROTEIN NON-VEG ${slot.toUpperCase()}',
                              style: TextStyle(
                                fontFamily: 'Rubik',
                                fontSize: 12.5.sp,
                                fontWeight: FontWeight.w800,
                                color: AppColor.fontColor,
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
                        SizedBox(height: 8.h),
                        ...dishParts.map(
                          (part) => Padding(
                            padding: EdgeInsets.only(bottom: 4.h),
                            child: Row(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Icon(
                                  Icons.check_circle,
                                  size: 14.sp,
                                  color: AppColor.primaryColor,
                                ),
                                SizedBox(width: 6.w),
                                Expanded(
                                  child: Text(
                                    part,
                                    style: TextStyle(
                                      fontSize: 11.sp,
                                      fontWeight: FontWeight.w500,
                                      color: AppColor.fontColor,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                        if (tags.isNotEmpty || allergen.isNotEmpty) ...[
                          SizedBox(height: 8.h),
                          Container(
                            width: double.infinity,
                            padding: EdgeInsets.all(9.r),
                            decoration: BoxDecoration(
                              color: AppColor.lavenderSurface,
                              borderRadius: BorderRadius.circular(10.r),
                              border: Border.all(color: AppColor.lavenderBadge),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                if (tags.isNotEmpty)
                                  Text(
                                    tags,
                                    style: TextStyle(
                                      fontSize: 10.sp,
                                      fontWeight: FontWeight.w700,
                                      color: AppColor.primaryColor,
                                    ),
                                  ),
                                if (allergen.isNotEmpty) ...[
                                  SizedBox(height: 3.h),
                                  Text(
                                    'Allergens & Diet: $allergen',
                                    style: TextStyle(
                                      fontSize: 10.sp,
                                      color: AppColor.fontColor,
                                    ),
                                  ),
                                ],
                                if (prep.isNotEmpty) ...[
                                  SizedBox(height: 3.h),
                                  Text(
                                    'Prep: $prep',
                                    style: TextStyle(
                                      fontSize: 9.5.sp,
                                      color: AppColor.gray,
                                    ),
                                  ),
                                ],
                              ],
                            ),
                          ),
                        ],
                        SizedBox(height: 10.h),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(
                              'PORTIONED MACRONUTRIENTS',
                              style: TextStyle(
                                fontSize: 9.5.sp,
                                fontWeight: FontWeight.w800,
                                color: AppColor.gray,
                              ),
                            ),
                            Text(
                              'Fiber: ${fiber}g',
                              style: TextStyle(
                                fontSize: 10.sp,
                                fontWeight: FontWeight.w700,
                                color: AppColor.primaryColor,
                              ),
                            ),
                          ],
                        ),
                        SizedBox(height: 6.h),
                        Row(
                          children: [
                            Expanded(
                              child: _macroBar(
                                'Protein',
                                '${pro}g',
                                (pro / 50.0).clamp(0.0, 1.0),
                                AppColor.primaryColor,
                              ),
                            ),
                            SizedBox(width: 8.w),
                            Expanded(
                              child: _macroBar(
                                'Carbs',
                                '${carbs}g',
                                (carbs / 80.0).clamp(0.0, 1.0),
                                const Color(0xFF4F46E5),
                              ),
                            ),
                            SizedBox(width: 8.w),
                            Expanded(
                              child: _macroBar(
                                'Fats',
                                '${fat}g',
                                (fat / 40.0).clamp(0.0, 1.0),
                                AppColor.warning,
                              ),
                            ),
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

  Widget _macroBar(String label, String value, double ratio, Color color) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(
              label,
              style: TextStyle(
                fontSize: 9.5.sp,
                fontWeight: FontWeight.w600,
                color: AppColor.gray,
              ),
            ),
            Text(
              value,
              style: TextStyle(
                fontSize: 9.5.sp,
                fontWeight: FontWeight.w800,
                color: color,
              ),
            ),
          ],
        ),
        SizedBox(height: 3.h),
        ClipRRect(
          borderRadius: BorderRadius.circular(4.r),
          child: LinearProgressIndicator(
            value: ratio,
            minHeight: 5.h,
            backgroundColor: AppColor.itembg,
            valueColor: AlwaysStoppedAnimation<Color>(color),
          ),
        ),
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
}

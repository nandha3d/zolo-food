// ignore_for_file: depend_on_referenced_packages
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:get_storage/get_storage.dart';
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';
import '../../../../util/api-list.dart';
import '../../../../util/constant.dart';
import '../../../../widget/custom_snackbar.dart';

class MealPlanController extends GetxController {
  final GetStorage box = GetStorage();
  final ImagePicker _picker = ImagePicker();

  bool configLoading = false;
  bool myLoading = false;
  bool submitting = false;
  int activeTabIndex = 0;

  Map<String, dynamic> settings = {};
  List<Map<String, dynamic>> plans = [];
  List<Map<String, dynamic>> rotatingMenu = [];
  List<Map<String, dynamic>> recipes = [];
  List<Map<String, dynamic>> mySubscriptions = [];

  // 14-Field FitPanther Onboarding Form State
  final TextEditingController nameCtrl = TextEditingController();
  final TextEditingController phoneCtrl = TextEditingController();
  final TextEditingController emailCtrl = TextEditingController();
  final TextEditingController ageCtrl = TextEditingController(text: '28');
  final TextEditingController heightWeightCtrl = TextEditingController(
    text: '172 cm / 74 kg',
  );
  final TextEditingController allergiesCtrl = TextEditingController(
    text: 'None',
  );
  final TextEditingController addressCtrl = TextEditingController(
    text: 'VOC Park Road, Erode 638001',
  );
  final TextEditingController utrCtrl = TextEditingController();
  final TextEditingController promoCodeCtrl = TextEditingController();

  String selectedPlanCode = 'monthly';
  String selectedGender = 'MALE';
  String selectedGoal = 'Hitting my daily protein requirement';
  String selectedPreference = 'Non-Veg';
  List<String> selectedMedicalConditions = ['Nothing'];
  DateTime selectedStartDate = DateTime.now().add(const Duration(days: 1));
  String selectedMealsPerDay = '1 Meal/Day';
  String selectedDuration = '24 Days';
  int customDays = 24;
  String selectedMealType = 'Lunch';
  String selectedPaymentMethod = 'upi_qr';
  XFile? selectedProofFile;

  // 4-Week Menu Filters
  int menuFilterWeek = 1;
  int menuFilterDay = 1; // 1..6 (Mon..Sat), 0 = All Days
  String menuFilterPreference = 'Non-Veg';
  String menuFilterSlot = 'All';

  bool get isLoggedIn => box.read('isLogedIn') == true;

  String get lunchCutoff =>
      (settings['lunch_cutoff_time'] ?? '09:30:00').toString();
  String get dinnerCutoff =>
      (settings['dinner_cutoff_time'] ?? '16:00:00').toString();
  String get lunchWindow =>
      (settings['lunch_delivery_window'] ?? '12:00 PM - 2:00 PM').toString();
  String get dinnerWindow =>
      (settings['dinner_delivery_window'] ?? '7:00 PM - 9:00 PM').toString();
  String get upiId => (settings['upi_id'] ?? 'fitpanther@upi').toString();
  String get upiQrUrl => (settings['upi_qr_url'] ?? '').toString();
  String get promoBannerText =>
      (settings['promo_banner_text'] ??
              'Get 15% off your first order! Use code:')
          .toString();
  String get promoCodeExpected =>
      (settings['promo_code'] ?? 'PURPLE15').toString();
  int get promoDiscountPercent =>
      int.tryParse('${settings['promo_discount_percent'] ?? 15}') ?? 15;
  int get sliderMinDays =>
      int.tryParse('${settings['slider_min_days'] ?? 1}') ?? 1;
  int get sliderMaxDays =>
      int.tryParse('${settings['slider_max_days'] ?? 90}') ?? 90;
  int get deliveryRadiusKm =>
      int.tryParse('${settings['delivery_radius_km'] ?? 20}') ?? 20;
  String get supportPhone =>
      (settings['support_phone'] ?? '+91 91765 43210').toString();
  String get supportEmail =>
      (settings['support_email'] ?? 'nutrition@fitpanther.com').toString();
  String get kitchenAddress =>
      (settings['kitchen_address'] ??
              '789 Perundurai Road, Erode, Tamil Nadu 638011')
          .toString();

  int get defaultTrialDays =>
      int.tryParse('${settings['default_trial_days'] ?? 4}') ?? 4;

  Map<String, dynamic>? get primarySubscription {
    if (mySubscriptions.isEmpty) return null;
    for (final s in mySubscriptions) {
      if (s['status'] == 'active') return s;
    }
    return mySubscriptions.first;
  }

  int get computedDurationDays =>
      customDays.clamp(sliderMinDays, sliderMaxDays);

  int get computedMealsPerDay =>
      selectedMealType == 'Lunch & Dinner' || selectedMealsPerDay.contains('2')
          ? 2
          : 1;

  int get computedTotalMeals => computedDurationDays * computedMealsPerDay;

  double get baselineRatePerMeal =>
      double.tryParse('${settings['trial_rate_per_meal'] ?? 250}') ?? 250;

  double get computedRatePerMeal {
    for (final p in plans) {
      if (p['code'] == selectedPlanCode) {
        final rate = double.tryParse('${p['rate_per_meal'] ?? ''}');
        if (rate != null && rate > 0) return rate;
      }
    }
    if (selectedPlanCode == 'trial' || computedDurationDays <= 4) {
      return double.tryParse('${settings['trial_rate_per_meal'] ?? 250}') ?? 250;
    }
    if (computedDurationDays >= 24) {
      return double.tryParse('${settings['monthly_rate_per_meal'] ?? 200}') ?? 200;
    }
    if (computedDurationDays >= 14) {
      return double.tryParse('${settings['biweekly_rate_per_meal'] ?? 210}') ?? 210;
    }
    return double.tryParse('${settings['weekly_rate_per_meal'] ?? 220}') ?? 220;
  }

  double get computedGrossAmount => computedTotalMeals * computedRatePerMeal;

  double get computedPromoDiscount {
    final code = promoCodeCtrl.text.trim().toUpperCase();
    final expected = promoCodeExpected.trim().toUpperCase();
    if (code.isNotEmpty && code == expected && promoDiscountPercent > 0) {
      return (computedGrossAmount * promoDiscountPercent / 100).roundToDouble();
    }
    return 0;
  }

  double get computedTotalAmount =>
      (computedGrossAmount - computedPromoDiscount).clamp(0, double.infinity);

  double get computedSavingsAmount {
    final tierSavings =
        ((baselineRatePerMeal - computedRatePerMeal) * computedTotalMeals)
            .clamp(0, double.infinity);
    return tierSavings + computedPromoDiscount;
  }

  String get selectedPlanTitle {
    for (final p in plans) {
      if (p['code'] == selectedPlanCode) {
        return (p['name'] ?? 'Fit Panther Plan').toString();
      }
    }
    return 'Monthly Plan';
  }

  double? get estimatedBmi {
    final nums = RegExp(r'(\d+(?:\.\d+)?)')
        .allMatches(heightWeightCtrl.text)
        .map((m) => double.tryParse(m.group(1) ?? ''))
        .whereType<double>()
        .toList();
    if (nums.length < 2) return null;
    final hMeters = nums[0] > 3 ? nums[0] / 100.0 : nums[0];
    if (hMeters <= 0) return null;
    return nums[1] / (hMeters * hMeters);
  }

  int get dailyProteinTargetG {
    final nums = RegExp(r'(\d+(?:\.\d+)?)')
        .allMatches(heightWeightCtrl.text)
        .map((m) => double.tryParse(m.group(1) ?? ''))
        .whereType<double>()
        .toList();
    final weight = nums.length >= 2 ? nums[1] : 72.0;
    final goal = selectedGoal.toLowerCase();
    var mult = 1.5;
    if (goal.contains('weight loss')) {
      mult = 1.6;
    } else if (goal.contains('bulk') || goal.contains('gaining')) {
      mult = 2.0;
    } else if (goal.contains('protein')) {
      mult = 1.9;
    }
    return (weight * mult).round();
  }

  String get calorieGuide {
    final goal = selectedGoal.toLowerCase();
    if (goal.contains('weight loss')) {
      return 'Deficit ~1,450 kcal/day fat-burn macro split';
    }
    if (goal.contains('bulk') || goal.contains('gaining')) {
      return 'Surplus ~2,350 kcal/day lean muscle macro split';
    }
    if (goal.contains('protein')) {
      return 'High-Protein ~1,950 kcal/day performance split';
    }
    return 'Balanced ~1,850 kcal/day clean eating split';
  }

  List<Map<String, dynamic>> get todayMenuHighlights =>
      rotatingMenu.take(5).toList();

  List<Map<String, dynamic>> get uniquePlannerDishes {
    final seen = <String>{};
    final out = <Map<String, dynamic>>[];
    for (final m in rotatingMenu) {
      final key = '${m['meal_name']}|${m['meal_preference']}';
      if (seen.add(key)) {
        out.add(m);
      }
    }
    return out;
  }

  @override
  void onInit() {
    super.onInit();
    loadAll();
  }

  Future<void> loadAll() async {
    await fetchConfig();
    if (isLoggedIn) {
      await fetchMySubscriptions();
    } else {
      mySubscriptions = [];
      update();
    }
  }

  void setTab(int index) {
    activeTabIndex = index;
    update();
  }

  void selectPlan(Map<String, dynamic> plan) {
    selectedPlanCode = (plan['code'] ?? 'trial').toString();
    final days = int.tryParse('${plan['days'] ?? 4}') ?? 4;
    setDurationDays(days);
  }

  void setDurationDays(int days) {
    final clamped = days.clamp(sliderMinDays, sliderMaxDays);
    customDays = clamped;
    selectedDuration = '$clamped Days';
    update();
  }

  void applyDefaultPromo() {
    promoCodeCtrl.text = promoCodeExpected;
    update();
  }

  void setMealType(String type) {
    selectedMealType = type;
    if (type == 'Lunch & Dinner') {
      selectedMealsPerDay = '2 Meal/Day';
    } else if (selectedMealsPerDay == '2 Meal/Day') {
      selectedMealsPerDay = '1 Meal/Day';
    }
    update();
  }

  void setMealsPerDay(String plan) {
    selectedMealsPerDay = plan;
    if (plan.contains('2')) {
      selectedMealType = 'Lunch & Dinner';
    } else if (selectedMealType == 'Lunch & Dinner') {
      selectedMealType = 'Lunch';
    }
    update();
  }

  void toggleMedicalCondition(String condition) {
    if (condition == 'Nothing') {
      selectedMedicalConditions = ['Nothing'];
    } else {
      selectedMedicalConditions.remove('Nothing');
      if (selectedMedicalConditions.contains(condition)) {
        selectedMedicalConditions.remove(condition);
      } else {
        selectedMedicalConditions.add(condition);
      }
      if (selectedMedicalConditions.isEmpty) {
        selectedMedicalConditions = ['Nothing'];
      }
    }
    update();
  }

  Future<void> pickProofImage() async {
    try {
      final XFile? file = await _picker.pickImage(
        source: ImageSource.gallery,
        imageQuality: 80,
      );
      if (file != null) {
        selectedProofFile = file;
        update();
      }
    } catch (e) {
      customSnackbar('ERROR'.tr, 'Could not pick image: $e', AppColor.error);
    }
  }

  Map<String, String> _headers({bool includeAuth = true, bool jsonBody = true}) {
    final headers = <String, String>{
      'x-api-key': APIList.licenseCode.toString(),
      'Accept': 'application/json',
    };
    if (jsonBody) {
      headers['Content-Type'] = 'application/json';
    }
    final token = box.read('token')?.toString();
    if (includeAuth && token != null && token.isNotEmpty && isLoggedIn) {
      headers['Authorization'] = token;
    }
    return headers;
  }

  Future<void> fetchConfig() async {
    configLoading = true;
    update();
    try {
      final resp = await http.get(
        Uri.parse(APIList.mealSubscriptionConfig),
        headers: _headers(includeAuth: false),
      );
      if (resp.statusCode == 200) {
        final decoded = json.decode(resp.body) as Map<String, dynamic>;
        final data = (decoded['data'] as Map<String, dynamic>?) ?? {};
        settings = Map<String, dynamic>.from(data['settings'] ?? {});
        plans = List<Map<String, dynamic>>.from(
          (data['plans'] as List? ?? []).map(
            (e) => Map<String, dynamic>.from(e as Map),
          ),
        );
        rotatingMenu = List<Map<String, dynamic>>.from(
          (data['rotating_menu'] as List? ?? []).map(
            (e) => Map<String, dynamic>.from(e as Map),
          ),
        );
        recipes = List<Map<String, dynamic>>.from(
          (data['recipes'] as List? ?? []).map(
            (e) => Map<String, dynamic>.from(e as Map),
          ),
        );
        if (plans.isNotEmpty) {
          final hasCurrent =
              plans.any((p) => p['code'] == selectedPlanCode);
          if (!hasCurrent) {
            final pref = plans.firstWhere(
              (p) => p['code'] == 'monthly',
              orElse: () => plans.first,
            );
            selectedPlanCode = (pref['code'] ?? 'monthly').toString();
            final d = int.tryParse('${pref['days'] ?? 24}') ?? 24;
            customDays = d.clamp(sliderMinDays, sliderMaxDays);
            selectedDuration = '$customDays Days';
          }
        }
      }
    } catch (_) {
      // keep silent; UI shows retry
    } finally {
      configLoading = false;
      update();
    }
  }

  Future<void> fetchMySubscriptions() async {
    if (!isLoggedIn) {
      mySubscriptions = [];
      update();
      return;
    }
    myLoading = true;
    update();
    try {
      final resp = await http.get(
        Uri.parse(APIList.mealSubscriptionMy),
        headers: _headers(includeAuth: true),
      );
      if (resp.statusCode == 200) {
        final decoded = json.decode(resp.body) as Map<String, dynamic>;
        mySubscriptions = List<Map<String, dynamic>>.from(
          (decoded['data'] as List? ?? []).map(
            (e) => Map<String, dynamic>.from(e as Map),
          ),
        );
      }
    } catch (_) {
      // ignore transient network errors
    } finally {
      myLoading = false;
      update();
    }
  }

  List<Map<String, dynamic>> get filteredMenu {
    return rotatingMenu.where((item) {
      final wk = int.tryParse('${item['week_number'] ?? 1}') ?? 1;
      if (wk != menuFilterWeek) return false;
      final dow = int.tryParse('${item['day_of_week'] ?? 1}') ?? 1;
      if (menuFilterDay > 0 && dow != menuFilterDay) return false;
      if (menuFilterPreference != 'All' &&
          item['meal_preference'] != menuFilterPreference) {
        return false;
      }
      if (menuFilterSlot != 'All' && item['meal_slot'] != menuFilterSlot) {
        return false;
      }
      return true;
    }).toList();
  }

  String _formatDate(DateTime dt) {
    final m = dt.month.toString().padLeft(2, '0');
    final d = dt.day.toString().padLeft(2, '0');
    return '${dt.year}-$m-$d';
  }

  Future<void> submitOnboarding() async {
    if (nameCtrl.text.trim().isEmpty ||
        phoneCtrl.text.trim().isEmpty ||
        addressCtrl.text.trim().isEmpty) {
      customSnackbar(
        'ERROR'.tr,
        'Name, phone number, and delivery address are required.',
        AppColor.error,
      );
      return;
    }

    submitting = true;
    update();
    try {
      final startStr = _formatDate(selectedStartDate);
      final medicalStr = selectedMedicalConditions.join(', ');
      final fields = <String, String>{
        'name': nameCtrl.text.trim(),
        'phone': phoneCtrl.text.trim(),
        'email': emailCtrl.text.trim(),
        'age': ageCtrl.text.trim().isEmpty ? '28' : ageCtrl.text.trim(),
        'gender': selectedGender,
        'fitness_goal': selectedGoal,
        'height_weight_raw': heightWeightCtrl.text.trim(),
        'meal_preference': selectedPreference,
        'allergies_avoid':
            allergiesCtrl.text.trim().isEmpty ? 'None' : allergiesCtrl.text.trim(),
        'medical_conditions': medicalStr,
        'start_date': startStr,
        'meal_plan': selectedMealsPerDay,
        'duration': '$computedDurationDays Days',
        'duration_days': '$computedDurationDays',
        'meal_slot': selectedMealType,
        'delivery_address': addressCtrl.text.trim(),
        'plan_code': selectedPlanCode,
        'is_trial': selectedPlanCode == 'trial' ? '1' : '0',
        'payment_method': selectedPaymentMethod,
      };
      if (promoCodeCtrl.text.trim().isNotEmpty) {
        fields['promo_code'] = promoCodeCtrl.text.trim().toUpperCase();
      }
      if (selectedPaymentMethod == 'gateway') {
        fields['payment_reference'] =
            'APP-GW-${DateTime.now().millisecondsSinceEpoch}';
      } else if (utrCtrl.text.trim().isNotEmpty) {
        fields['utr_reference'] = utrCtrl.text.trim();
      }

      http.Response resp;
      if (selectedPaymentMethod == 'upi_qr' && selectedProofFile != null) {
        final req = http.MultipartRequest(
          'POST',
          Uri.parse(APIList.mealSubscriptionOnboard),
        );
        req.headers.addAll(_headers(includeAuth: true, jsonBody: false));
        req.fields.addAll(fields);
        req.files.add(
          await http.MultipartFile.fromPath(
            'payment_proof',
            selectedProofFile!.path,
          ),
        );
        final streamed = await req.send();
        resp = await http.Response.fromStream(streamed);
      } else {
        resp = await http.post(
          Uri.parse(APIList.mealSubscriptionOnboard),
          headers: _headers(includeAuth: true),
          body: json.encode(fields),
        );
      }

      final decoded = json.decode(resp.body) as Map<String, dynamic>;
      if (resp.statusCode == 200 || resp.statusCode == 201) {
        utrCtrl.clear();
        selectedProofFile = null;
        if (isLoggedIn) {
          await fetchMySubscriptions();
        }
        activeTabIndex = 1;
        update();
        customSnackbar(
          'SUCCESS'.tr,
          selectedPaymentMethod == 'gateway'
              ? 'Plan activated! Daily meals scheduled.'
              : (decoded['message'] ?? 'Plan submitted successfully.')
                  .toString(),
          AppColor.success,
        );
      } else {
        customSnackbar(
          'ERROR'.tr,
          (decoded['message'] ?? 'Could not submit meal plan.').toString(),
          AppColor.error,
        );
      }
    } catch (e) {
      customSnackbar('ERROR'.tr, 'Submission failed: $e', AppColor.error);
    } finally {
      submitting = false;
      update();
    }
  }

  Future<void> submitExistingPayment(
    int subscriptionId, {
    required String method,
    String? utr,
    XFile? proofFile,
  }) async {
    submitting = true;
    update();
    try {
      http.Response resp;
      if (method == 'upi_qr' && proofFile != null) {
        final req = http.MultipartRequest(
          'POST',
          Uri.parse(APIList.mealSubscriptionPayment(subscriptionId)),
        );
        req.headers.addAll(_headers(includeAuth: true, jsonBody: false));
        req.fields['payment_method'] = 'upi_qr';
        if (utr != null && utr.trim().isNotEmpty) {
          req.fields['utr_reference'] = utr.trim();
        }
        req.files.add(
          await http.MultipartFile.fromPath('payment_proof', proofFile.path),
        );
        final streamed = await req.send();
        resp = await http.Response.fromStream(streamed);
      } else {
        final body = <String, dynamic>{'payment_method': method};
        if (method == 'gateway') {
          body['payment_reference'] =
              'APP-GW-${DateTime.now().millisecondsSinceEpoch}';
        } else if (utr != null && utr.trim().isNotEmpty) {
          body['utr_reference'] = utr.trim();
        }
        resp = await http.post(
          Uri.parse(APIList.mealSubscriptionPayment(subscriptionId)),
          headers: _headers(includeAuth: true),
          body: json.encode(body),
        );
      }

      final decoded = json.decode(resp.body) as Map<String, dynamic>;
      if (resp.statusCode == 200) {
        await fetchMySubscriptions();
        customSnackbar(
          'SUCCESS'.tr,
          (decoded['message'] ?? 'Payment updated.').toString(),
          AppColor.success,
        );
      } else {
        customSnackbar(
          'ERROR'.tr,
          (decoded['message'] ?? 'Payment update failed.').toString(),
          AppColor.error,
        );
      }
    } catch (e) {
      customSnackbar('ERROR'.tr, 'Payment error: $e', AppColor.error);
    } finally {
      submitting = false;
      update();
    }
  }

  Future<void> skipMeal(
    int subscriptionId, {
    required String skipDate,
    required String mealSlot,
    String reason = 'Skipped from Fit Panther mobile app',
  }) async {
    submitting = true;
    update();
    try {
      final resp = await http.post(
        Uri.parse(APIList.mealSubscriptionSkip(subscriptionId)),
        headers: _headers(includeAuth: true),
        body: json.encode({
          'skip_date': skipDate,
          'meal_slot': mealSlot,
          'reason': reason,
        }),
      );
      final decoded = json.decode(resp.body) as Map<String, dynamic>;
      if (resp.statusCode == 200) {
        await fetchMySubscriptions();
        customSnackbar(
          'SUCCESS'.tr,
          (decoded['message'] ?? '$mealSlot skipped & end date extended.')
              .toString(),
          AppColor.success,
        );
      } else {
        customSnackbar(
          'ERROR'.tr,
          (decoded['message'] ?? 'Cutoff passed or skip rejected.').toString(),
          AppColor.error,
        );
      }
    } catch (e) {
      customSnackbar('ERROR'.tr, 'Skip request failed: $e', AppColor.error);
    } finally {
      submitting = false;
      update();
    }
  }

  Future<void> quickSkipNextSlot(String slot) async {
    final sub = primarySubscription;
    if (sub == null) return;
    final subId = int.tryParse('${sub['id']}');
    if (subId == null) return;
    final deliveries = List<Map<String, dynamic>>.from(
      (sub['daily_deliveries'] as List? ?? []).map(
        (e) => Map<String, dynamic>.from(e as Map),
      ),
    );
    for (final d in deliveries) {
      if (d['status'] == 'scheduled' && d['meal_slot'] == slot) {
        await skipMeal(
          subId,
          skipDate: (d['delivery_date'] ?? '').toString(),
          mealSlot: slot,
        );
        return;
      }
    }
    customSnackbar(
      'INFO',
      'No upcoming scheduled $slot slot found to skip.',
      AppColor.warning,
    );
  }

  Future<void> togglePause(int subscriptionId, bool pause) async {
    submitting = true;
    update();
    try {
      final resp = await http.post(
        Uri.parse(APIList.mealSubscriptionPause(subscriptionId)),
        headers: _headers(includeAuth: true),
        body: json.encode({'pause': pause}),
      );
      final decoded = json.decode(resp.body) as Map<String, dynamic>;
      if (resp.statusCode == 200) {
        await fetchMySubscriptions();
        customSnackbar(
          'SUCCESS'.tr,
          (decoded['message'] ?? 'Subscription updated.').toString(),
          AppColor.success,
        );
      } else {
        customSnackbar(
          'ERROR'.tr,
          (decoded['message'] ?? 'Could not update status.').toString(),
          AppColor.error,
        );
      }
    } catch (e) {
      customSnackbar('ERROR'.tr, 'Update failed: $e', AppColor.error);
    } finally {
      submitting = false;
      update();
    }
  }

  Future<void> customizePlannerMeal(
    int subscriptionId, {
    required int deliveryId,
    int? rotatingMenuId,
    int? itemId,
    String? action,
    int? qty,
    String? notes,
  }) async {
    submitting = true;
    update();
    try {
      final resp = await http.post(
        Uri.parse(APIList.mealSubscriptionPlannerCustomize(subscriptionId)),
        headers: _headers(includeAuth: true),
        body: json.encode({
          'delivery_id': deliveryId,
          if (rotatingMenuId != null) 'rotating_menu_id': rotatingMenuId,
          if (itemId != null) 'item_id': itemId,
          if (action != null) 'action': action,
          if (qty != null) 'qty': qty,
          if (notes != null) 'customization_notes': notes,
        }),
      );
      final decoded = json.decode(resp.body) as Map<String, dynamic>;
      if (resp.statusCode == 200) {
        await fetchMySubscriptions();
        customSnackbar(
          'SUCCESS'.tr,
          (decoded['message'] ?? 'Meal updated in your planner.').toString(),
          AppColor.success,
        );
      } else {
        customSnackbar(
          'ERROR'.tr,
          (decoded['message'] ?? 'Cutoff passed for this slot.').toString(),
          AppColor.error,
        );
      }
    } catch (e) {
      customSnackbar('ERROR'.tr, 'Could not customize meal: $e', AppColor.error);
    } finally {
      submitting = false;
      update();
    }
  }

  Future<void> autoPlanSchedule(int subscriptionId, String strategy) async {
    submitting = true;
    update();
    try {
      final resp = await http.post(
        Uri.parse(APIList.mealSubscriptionAutoPlan(subscriptionId)),
        headers: _headers(includeAuth: true),
        body: json.encode({'strategy': strategy}),
      );
      final decoded = json.decode(resp.body) as Map<String, dynamic>;
      if (resp.statusCode == 200) {
        await fetchMySubscriptions();
        customSnackbar(
          'SUCCESS'.tr,
          (decoded['message'] ?? 'Meal planner updated for your goal.')
              .toString(),
          AppColor.success,
        );
      } else {
        customSnackbar(
          'ERROR'.tr,
          (decoded['message'] ?? 'Could not auto-plan meals.').toString(),
          AppColor.error,
        );
      }
    } catch (e) {
      customSnackbar('ERROR'.tr, 'Auto-plan failed: $e', AppColor.error);
    } finally {
      submitting = false;
      update();
    }
  }
}

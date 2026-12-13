import 'dart:convert';
import 'package:get/get.dart';
import 'package:get_storage/get_storage.dart';
import 'package:http/http.dart' as http;
import '../../../../util/api-list.dart';
import '../../../../util/constant.dart';
import '../../../../widgets/custom_snackbar.dart';

class MealDropsController extends GetxController {
  final GetStorage box = GetStorage();

  bool loading = false;
  bool updating = false;
  DateTime selectedDate = DateTime.now();
  String slotFilter = 'All';
  List<Map<String, dynamic>> drops = [];

  @override
  void onInit() {
    super.onInit();
    fetchDrops();
  }

  String get formattedDate {
    final m = selectedDate.month.toString().padLeft(2, '0');
    final d = selectedDate.day.toString().padLeft(2, '0');
    return '${selectedDate.year}-$m-$d';
  }

  int get lunchCount => drops.where((d) => d['meal_slot'] == 'Lunch').length;
  int get dinnerCount => drops.where((d) => d['meal_slot'] == 'Dinner').length;
  int get deliveredCount =>
      drops.where((d) => d['status'] == 'delivered').length;
  int get allergyCount =>
      drops.where((d) => d['allergy_flag'] == true || d['allergy_flag'] == 1).length;

  List<Map<String, dynamic>> get filteredDrops {
    if (slotFilter == 'All') return drops;
    return drops.where((d) => d['meal_slot'] == slotFilter).toList();
  }

  void setDate(DateTime date) {
    selectedDate = date;
    fetchDrops();
  }

  void setSlotFilter(String slot) {
    slotFilter = slot;
    update();
  }

  Map<String, String> _headers() {
    final headers = <String, String>{
      'x-api-key': APIList.licenseCode.toString(),
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    };
    final token = box.read('token')?.toString();
    if (token != null && token.isNotEmpty) {
      headers['Authorization'] = token;
    }
    return headers;
  }

  Future<void> fetchDrops() async {
    if (box.read('isLogedIn') != true) {
      drops = [];
      update();
      return;
    }
    loading = true;
    update();
    try {
      final resp = await http.get(
        Uri.parse('${APIList.mealDropList}?date=$formattedDate'),
        headers: _headers(),
      );
      if (resp.statusCode == 200) {
        final decoded = json.decode(resp.body) as Map<String, dynamic>;
        drops = List<Map<String, dynamic>>.from(
          (decoded['data'] as List? ?? []).map(
            (e) => Map<String, dynamic>.from(e as Map),
          ),
        );
      }
    } catch (_) {
      // keep silent; user can pull to refresh
    } finally {
      loading = false;
      update();
    }
  }

  Future<void> updateStatus(int deliveryId, String newStatus) async {
    updating = true;
    update();
    try {
      final resp = await http.post(
        Uri.parse(APIList.mealDropStatus(deliveryId)),
        headers: _headers(),
        body: json.encode({'status': newStatus}),
      );
      final decoded = json.decode(resp.body) as Map<String, dynamic>;
      if (resp.statusCode == 200) {
        await fetchDrops();
        customSnackbar(
          'SUCCESS'.tr,
          newStatus == 'delivered'
              ? 'Delivered! 1 meal deducted from subscriber balance.'
              : 'Status updated to Out for Delivery.',
          AppColor.success,
        );
      } else {
        customSnackbar(
          'ERROR'.tr,
          (decoded['message'] ?? 'Status update failed.').toString(),
          AppColor.error,
        );
      }
    } catch (e) {
      customSnackbar('ERROR'.tr, 'Request failed: $e', AppColor.error);
    } finally {
      updating = false;
      update();
    }
  }
}

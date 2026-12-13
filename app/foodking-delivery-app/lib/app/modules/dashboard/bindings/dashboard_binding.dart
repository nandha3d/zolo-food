import 'package:get/get.dart';

import '../../meal_drops/controllers/meal_drops_controller.dart';
import '../controllers/dashboard_controller.dart';

class DashboardBinding extends Bindings {
  @override
  void dependencies() {
    if (!Get.isRegistered<MealDropsController>()) {
      Get.put(MealDropsController());
    }
    Get.lazyPut<DashboardController>(
      () => DashboardController(),
    );
  }
}

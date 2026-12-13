// ignore_for_file: file_names

class APIList {
  static String? baseUrl = "https://food.animazon.in";
  static String? mapApiKey = "AIzaSyB3S4fcKMcU-Ll9RSPkCiwdk1jXPmrTC_c";
  static String? licenseCode = "b6d68vy2-m7g5-20r0-5275-h103w73453q120";
  static String? login = "${baseUrl!}/api/auth/login";
  static String? profile = "${baseUrl!}/api/profile";
  static String? changeProfileImage = "${baseUrl!}/api/profile/change-image";
  static String? configuration = "${baseUrl!}/api/frontend/setting";
  static String? countryInfo = "${baseUrl!}/api/frontend/country-code/show/";
  static String? changePassword = "${baseUrl!}/api/profile/change-password";
  static String? branch = "${baseUrl!}/api/frontend/branch";
  static String? token = "${baseUrl!}/api/frontend/device-token/mobile";
  static String? orderList = "${baseUrl!}/api/frontend/delivery-boy-order";
  static String? orderDetails =
      "${baseUrl!}/api/frontend/delivery-boy-order/show/";
  static String? orderCount =
      "${baseUrl!}/api/frontend/delivery-boy-order/count";
  static String? changeOrderStatus =
      "${baseUrl!}/api/frontend/delivery-boy-order/change-status/";
  static String? refreshToken = "${baseUrl!}/api/refresh-token?token=";
  static String? pages = "${baseUrl!}/api/frontend/page";
  static String? language = "${baseUrl!}/api/frontend/language";
  static String mealDropList =
      "${baseUrl!}/api/frontend/meal-subscriptions/delivery-partner/list";
  static String mealDropStatus(int deliveryId) =>
      "${baseUrl!}/api/frontend/meal-subscriptions/delivery-partner/$deliveryId/status";
  static String liveLocation =
      "${baseUrl!}/api/frontend/delivery-boy-order/live-location";
}

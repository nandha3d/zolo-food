import 'dart:async';

import 'package:flutter/material.dart';
import 'package:get/get.dart';

import '../../../../helper/device_token.dart';
import '../../../../helper/notification_helper.dart';
import '../../../../util/constant.dart';
import '../../history/views/history_view.dart';
import '../../home/controllers/home_controller.dart';
import '../../home/views/home_view.dart';
import '../../home/controllers/location_controller.dart';
import '../../meal_drops/controllers/meal_drops_controller.dart';
import '../../meal_drops/views/meal_drops_view.dart';
import '../../profile/views/profile_view.dart';

class DashboardView extends StatefulWidget {
  const DashboardView({super.key});
  @override
  State<DashboardView> createState() => _MyDashboardViewState();
}

class _MyDashboardViewState extends State<DashboardView> {
  PageController? pageController;
  GlobalKey<ScaffoldMessengerState> scaffoldKey = GlobalKey();
  bool canExit = false;
  int pageIndex = 0;
  NotificationHelper notificationHelper = NotificationHelper();
  DeviceToken deviceToken = DeviceToken();
  @override
  void initState() {
    Get.find<HomeController>().getOrderList();
    Get.find<HomeController>().getOrderCount();
    if (!Get.isRegistered<MealDropsController>()) {
      Get.put(MealDropsController());
    } else {
      Get.find<MealDropsController>().fetchDrops();
    }
    if (Get.isRegistered<LocationController>()) {
      Get.find<LocationController>().startLiveStream();
    }
    notificationHelper.notificationPermission();
    deviceToken.getDeviceToken();

    super.initState();
  }

  int _currentPage = 0;
  final _pageController = PageController();
  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: canExit,
      onPopInvokedWithResult: (_, dynamic) async {
        if (_currentPage != 0) {
          _setPage(0);
        } else {
          if (canExit) {
            _setPage(0);
          } else {
            ScaffoldMessenger.of(context).showSnackBar(
              SnackBar(
                content: Text(
                  'PRESS_BACK_AGAIN_TO_EXIT'.tr,
                  style: const TextStyle(color: Colors.white),
                ),
                behavior: SnackBarBehavior.floating,
                backgroundColor: AppColor.primaryColor,
                duration: const Duration(seconds: 2),
                margin: const EdgeInsets.all(10),
              ),
            );
            canExit = true;
            Timer(const Duration(seconds: 2), () {
              canExit = false;
            });
          }
        }
      },
      child: Scaffold(
        body: PageView(
          controller: _pageController,
          children: [
            HomeView(onOpenMealDrops: () => _setPage(1)),
            const MealDropsView(),
            const HistoryView(),
            const ProfileView(),
          ],
          onPageChanged: (index) {
            setState(() {
              _currentPage = index;
              Get.find<HomeController>().getOrderList();
              if (index == 1 && Get.isRegistered<MealDropsController>()) {
                Get.find<MealDropsController>().fetchDrops();
              }
            });
          },
        ),
        bottomNavigationBar: BottomNavigationBar(
          backgroundColor: Colors.white,
          type: BottomNavigationBarType.fixed,
          currentIndex: _currentPage,
          selectedItemColor: AppColor.primaryColor,
          unselectedItemColor: AppColor.gray,
          selectedLabelStyle: const TextStyle(fontWeight: FontWeight.bold),
          onTap: (int index) {
            _pageController.jumpToPage(index);
            setState(() => _currentPage = index);
          },
          items: [
            BottomNavigationBarItem(
              icon: ImageIcon(AssetImage(Images.iconHome), size: 24),
              label: 'HOME'.tr,
            ),
            const BottomNavigationBarItem(
              icon: Icon(Icons.lunch_dining_rounded, size: 24),
              label: 'Meal Drops',
            ),
            BottomNavigationBarItem(
              icon: ImageIcon(AssetImage(Images.iconHistory), size: 24),
              label: 'HISTORY'.tr,
            ),
            BottomNavigationBarItem(
              icon: ImageIcon(AssetImage(Images.iconProfile), size: 24),
              label: 'PROFILE'.tr,
            ),
          ],
        ),
      ),
    );
  }

  void _setPage(int index) {
    setState(() {
      _pageController.jumpToPage(index);
      setState(() => _currentPage = index);
    });
  }
}

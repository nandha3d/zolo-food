// ignore_for_file: avoid_print, depend_on_referenced_packages

import 'dart:async';
import 'dart:convert';
import 'package:geolocator/geolocator.dart';
import 'package:get/get.dart';
import 'package:get_storage/get_storage.dart';
import 'package:http/http.dart' as http;
import '../../../../util/api-list.dart';

class LocationController extends GetxController {
  Position position = Position(
    longitude: 77.7172,
    latitude: 11.3410,
    timestamp: DateTime.now(),
    accuracy: 1,
    altitude: 1,
    heading: 0,
    speed: 0,
    speedAccuracy: 1,
    altitudeAccuracy: 1,
    headingAccuracy: 1,
  );
  Position? currentPosition;
  final box = GetStorage();

  StreamSubscription<Position>? _posSub;
  DateTime? _lastPushAt;
  bool isLiveStreaming = false;
  int? activeOrderId;
  int? activeDeliveryId;

  double get speedKmh =>
      position.speed.isFinite && position.speed >= 0 ? position.speed * 3.6 : 0;

  Future<void> getCurrentLocation() async {
    try {
      LocationPermission perm = await Geolocator.checkPermission();
      if (perm == LocationPermission.denied) {
        perm = await Geolocator.requestPermission();
      }
      if (perm == LocationPermission.denied ||
          perm == LocationPermission.deniedForever) {
        return;
      }
      position = await Geolocator.getCurrentPosition(
        locationSettings:
            AndroidSettings(accuracy: LocationAccuracy.bestForNavigation),
      );
      currentPosition = position;
      update();
      await startLiveStream();
      await pushLiveLocation(force: true);
    } catch (e) {
      print(e.toString());
    }
  }

  Future<void> startLiveStream({int? orderId, int? deliveryId}) async {
    if (orderId != null) activeOrderId = orderId;
    if (deliveryId != null) activeDeliveryId = deliveryId;
    if (_posSub != null) return;

    LocationPermission perm = await Geolocator.checkPermission();
    if (perm == LocationPermission.denied) {
      perm = await Geolocator.requestPermission();
    }
    if (perm == LocationPermission.denied ||
        perm == LocationPermission.deniedForever) {
      return;
    }

    isLiveStreaming = true;
    update();
    _posSub = Geolocator.getPositionStream(
      locationSettings: AndroidSettings(
        accuracy: LocationAccuracy.bestForNavigation,
        distanceFilter: 8,
      ),
    ).listen((pos) {
      position = pos;
      currentPosition = pos;
      update();
      pushLiveLocation();
    });
  }

  Future<void> pushLiveLocation({bool force = false}) async {
    if (box.read('isLogedIn') != true) return;
    final token = box.read('token')?.toString() ?? '';
    if (token.isEmpty) return;

    final now = DateTime.now();
    if (!force &&
        _lastPushAt != null &&
        now.difference(_lastPushAt!).inSeconds < 5) {
      return;
    }
    _lastPushAt = now;

    try {
      await http.post(
        Uri.parse(APIList.liveLocation),
        headers: {
          'Authorization': token,
          'x-api-key': APIList.licenseCode.toString(),
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode({
          'latitude': position.latitude,
          'longitude': position.longitude,
          'heading': position.heading.isFinite ? position.heading : 0,
          'speed_kmh': speedKmh,
          'active_order_id': activeOrderId,
          'active_delivery_id': activeDeliveryId,
        }),
      );
    } catch (_) {
      // retry next tick
    }
  }

  @override
  void onClose() {
    _posSub?.cancel();
    super.onClose();
  }
}

// ignore_for_file: depend_on_referenced_packages
import 'dart:async';
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:get/get.dart';
import 'package:get_storage/get_storage.dart';
import 'package:google_maps_flutter/google_maps_flutter.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import '../../../../util/api-list.dart';
import '../../../../util/constant.dart';
import '../../../../util/style.dart';
import '../services/gps_route_service.dart';

class LiveTrackingView extends StatefulWidget {
  final int? orderId;
  final int? subscriptionId;
  final int? deliveryId;
  final String title;

  const LiveTrackingView({
    super.key,
    this.orderId,
    this.subscriptionId,
    this.deliveryId,
    this.title = 'Live Delivery Tracking',
  });

  @override
  State<LiveTrackingView> createState() => _LiveTrackingViewState();
}

class _LiveTrackingViewState extends State<LiveTrackingView>
    with SingleTickerProviderStateMixin {
  final GetStorage box = GetStorage();
  GoogleMapController? _mapCtrl;
  Timer? _pollTimer;

  late final AnimationController _markerAnimCtrl;
  LatLng? _animFrom;
  LatLng? _animTo;
  LatLng? _renderedRiderPos;
  double _riderHeading = 0;

  bool _loading = true;
  bool _followRider = true;
  bool _trafficEnabled = true;
  bool _darkMode = false;

  LatLng _origin = const LatLng(11.3410, 77.7172);
  LatLng _destination = const LatLng(11.3442, 77.7279);
  LatLng? _latestDriverPos;
  Map<String, dynamic> _trackingData = {};
  List<LatLng> _routePoints = [];
  int _etaMinutes = 12;
  double _distanceKm = 2.0;

  BitmapDescriptor? _riderIcon;
  BitmapDescriptor? _kitchenIcon;
  BitmapDescriptor? _homeIcon;

  @override
  void initState() {
    super.initState();
    _markerAnimCtrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1100),
    )..addListener(() {
        if (_animFrom != null && _animTo != null) {
          final t = Curves.easeOut.transform(_markerAnimCtrl.value);
          setState(() {
            _renderedRiderPos = LatLng(
              _animFrom!.latitude + (_animTo!.latitude - _animFrom!.latitude) * t,
              _animFrom!.longitude +
                  (_animTo!.longitude - _animFrom!.longitude) * t,
            );
          });
        }
      });

    _initAssetsAndStart();
  }

  Future<void> _initAssetsAndStart() async {
    _riderIcon = await GpsRouteService.createRiderIcon();
    _kitchenIcon = await GpsRouteService.createPinIcon(
      color: AppColor.darkGray,
      label: 'K',
    );
    _homeIcon = await GpsRouteService.createPinIcon(
      color: AppColor.green,
      label: 'H',
    );
    await _pollTracking();
    _pollTimer = Timer.periodic(
      const Duration(seconds: 5),
      (_) => _pollTracking(),
    );
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    _markerAnimCtrl.dispose();
    _mapCtrl?.dispose();
    super.dispose();
  }

  Map<String, String> _headers() {
    final headers = <String, String>{
      'x-api-key': APIList.licenseCode.toString(),
      'Accept': 'application/json',
    };
    final token = box.read('token')?.toString();
    if (token != null && token.isNotEmpty) {
      headers['Authorization'] = token;
    }
    return headers;
  }

  Future<void> _pollTracking() async {
    try {
      final url = APIList.liveTracking(
        orderId: widget.orderId,
        subscriptionId: widget.subscriptionId,
        deliveryId: widget.deliveryId,
      );
      final resp = await http
          .get(Uri.parse(url), headers: _headers())
          .timeout(const Duration(seconds: 8));
      if (resp.statusCode != 200) {
        if (mounted) setState(() => _loading = false);
        return;
      }

      final decoded = json.decode(resp.body) as Map<String, dynamic>;
      final data = (decoded['data'] as Map<String, dynamic>?) ?? {};
      final orig = (data['origin'] as Map<String, dynamic>?) ?? {};
      final dest = (data['destination'] as Map<String, dynamic>?) ?? {};
      final drv = data['driver'] as Map<String, dynamic>?;

      final nextOrigin = LatLng(
        double.tryParse('${orig['latitude'] ?? 11.3410}') ?? 11.3410,
        double.tryParse('${orig['longitude'] ?? 77.7172}') ?? 77.7172,
      );
      final nextDest = LatLng(
        double.tryParse('${dest['latitude'] ?? 11.3442}') ?? 11.3442,
        double.tryParse('${dest['longitude'] ?? 77.7279}') ?? 77.7279,
      );

      LatLng? nextDriverPos;
      double nextHeading = _riderHeading;
      if (drv != null && drv['latitude'] != null && drv['longitude'] != null) {
        nextDriverPos = LatLng(
          double.tryParse('${drv['latitude']}') ?? nextOrigin.latitude,
          double.tryParse('${drv['longitude']}') ?? nextOrigin.longitude,
        );
        nextHeading = double.tryParse('${drv['heading'] ?? 0}') ?? 0;
        if (nextHeading == 0 && _latestDriverPos != null) {
          nextHeading =
              GpsRouteService.bearingDegrees(_latestDriverPos!, nextDriverPos);
        }
      }

      final activeFrom = nextDriverPos ?? nextOrigin;
      final bool needRouteRefresh = _routePoints.isEmpty ||
          _latestDriverPos == null ||
          (nextDriverPos != null &&
              GpsRouteService.haversineKm(_latestDriverPos!, nextDriverPos) >
                  0.06);

      GpsRouteResult? routeRes;
      if (needRouteRefresh) {
        routeRes = await GpsRouteService.fetchRoute(activeFrom, nextDest);
      }

      if (!mounted) return;
      setState(() {
        _loading = false;
        _trackingData = data;
        _origin = nextOrigin;
        _destination = nextDest;
        _riderHeading = nextHeading;
        if (routeRes != null) {
          _routePoints = routeRes.points;
          _etaMinutes = routeRes.etaMinutes;
          _distanceKm = routeRes.distanceKm;
        } else {
          _etaMinutes = int.tryParse('${data['eta_minutes'] ?? _etaMinutes}') ??
              _etaMinutes;
          _distanceKm =
              double.tryParse('${data['distance_km'] ?? _distanceKm}') ??
                  _distanceKm;
        }
      });

      if (nextDriverPos != null) {
        if (_renderedRiderPos == null) {
          setState(() {
            _renderedRiderPos = nextDriverPos;
            _latestDriverPos = nextDriverPos;
          });
        } else {
          _animFrom = _renderedRiderPos;
          _animTo = nextDriverPos;
          _latestDriverPos = nextDriverPos;
          _markerAnimCtrl.forward(from: 0);
        }
        if (_followRider && _mapCtrl != null) {
          _mapCtrl!.animateCamera(
            CameraUpdate.newCameraPosition(
              CameraPosition(
                target: nextDriverPos,
                zoom: 15.6,
                tilt: 42,
                bearing: _riderHeading,
              ),
            ),
          );
        }
      } else if (_routePoints.isNotEmpty && _mapCtrl != null && _followRider) {
        _fitRouteBounds();
        _followRider = false;
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _fitRouteBounds() {
    if (_mapCtrl == null) return;
    final pts = <LatLng>[
      _origin,
      _destination,
      if (_renderedRiderPos != null) _renderedRiderPos!,
      ..._routePoints,
    ];
    if (pts.isEmpty) return;
    double minLat = pts.first.latitude, maxLat = pts.first.latitude;
    double minLng = pts.first.longitude, maxLng = pts.first.longitude;
    for (final p in pts) {
      if (p.latitude < minLat) minLat = p.latitude;
      if (p.latitude > maxLat) maxLat = p.latitude;
      if (p.longitude < minLng) minLng = p.longitude;
      if (p.longitude > maxLng) maxLng = p.longitude;
    }
    _mapCtrl!.animateCamera(
      CameraUpdate.newLatLngBounds(
        LatLngBounds(
          southwest: LatLng(minLat, minLng),
          northeast: LatLng(maxLat, maxLng),
        ),
        70,
      ),
    );
  }

  Set<Marker> _buildMarkers() {
    final markers = <Marker>{
      Marker(
        markerId: const MarkerId('kitchen'),
        position: _origin,
        icon: _kitchenIcon ??
            BitmapDescriptor.defaultMarkerWithHue(BitmapDescriptor.hueViolet),
        infoWindow: InfoWindow(
          title: '${_trackingData['origin']?['name'] ?? 'Kitchen'}',
        ),
      ),
      Marker(
        markerId: const MarkerId('destination'),
        position: _destination,
        icon: _homeIcon ??
            BitmapDescriptor.defaultMarkerWithHue(BitmapDescriptor.hueGreen),
        infoWindow: InfoWindow(
          title: 'Delivery Address',
          snippet: '${_trackingData['destination']?['address'] ?? ''}',
        ),
      ),
    };

    final rider = _renderedRiderPos;
    if (rider != null) {
      markers.add(
        Marker(
          markerId: const MarkerId('rider'),
          position: rider,
          rotation: _riderHeading,
          flat: true,
          anchor: const Offset(0.5, 0.5),
          icon: _riderIcon ??
              BitmapDescriptor.defaultMarkerWithHue(BitmapDescriptor.hueRose),
          infoWindow: InfoWindow(
            title: '${_trackingData['driver']?['name'] ?? 'Rider'}',
            snippet: 'Speed: ${_trackingData['driver']?['speed_kmh'] ?? 0} km/h',
          ),
        ),
      );
    }
    return markers;
  }

  Set<Polyline> _buildPolylines() {
    if (_routePoints.length < 2) return {};
    return {
      Polyline(
        polylineId: const PolylineId('route_glow'),
        points: _routePoints,
        width: 9,
        color: AppColor.primaryColor.withOpacity(0.28),
        jointType: JointType.round,
        startCap: Cap.roundCap,
        endCap: Cap.roundCap,
      ),
      Polyline(
        polylineId: const PolylineId('route_core'),
        points: _routePoints,
        width: 5,
        color: AppColor.primaryColor,
        jointType: JointType.round,
        startCap: Cap.roundCap,
        endCap: Cap.roundCap,
      ),
    };
  }

  Future<void> _callPhone(String? phone) async {
    if (phone == null || phone.trim().isEmpty) return;
    final uri = Uri(scheme: 'tel', path: phone.trim());
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri);
    }
  }

  @override
  Widget build(BuildContext context) {
    final driver = _trackingData['driver'] as Map<String, dynamic>?;
    final statusText =
        (_trackingData['status_text'] ?? 'preparing').toString().replaceAll('_', ' ');
    final destAddr =
        (_trackingData['destination']?['address'] ?? 'Erode').toString();
    final hasLiveGps =
        driver != null && driver['latitude'] != null && driver['longitude'] != null;

    return Scaffold(
      body: Stack(
        children: [
          GoogleMap(
            initialCameraPosition: CameraPosition(
              target: _renderedRiderPos ?? _origin,
              zoom: 14.5,
            ),
            onMapCreated: (ctrl) {
              _mapCtrl = ctrl;
              _fitRouteBounds();
            },
            markers: _buildMarkers(),
            polylines: _buildPolylines(),
            trafficEnabled: _trafficEnabled,
            myLocationEnabled: true,
            myLocationButtonEnabled: false,
            zoomControlsEnabled: false,
            compassEnabled: true,
            style: _darkMode ? GpsRouteService.darkMapStyle : null,
          ),

          // TOP FLOATING ETA & HEADER HUD (Swiggy / Zomato style)
          SafeArea(
            child: Padding(
              padding: EdgeInsets.fromLTRB(14.w, 10.h, 14.w, 0),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    padding: EdgeInsets.all(12.r),
                    decoration: BoxDecoration(
                      color: const Color(0xFF1F1F39),
                      borderRadius: BorderRadius.circular(16.r),
                      boxShadow: const [
                        BoxShadow(
                          color: Colors.black26,
                          blurRadius: 12,
                          offset: Offset(0, 4),
                        ),
                      ],
                    ),
                    child: Row(
                      children: [
                        InkWell(
                          onTap: () => Get.back(),
                          child: CircleAvatar(
                            radius: 17.r,
                            backgroundColor: Colors.white12,
                            child: const Icon(
                              Icons.arrow_back,
                              color: Colors.white,
                              size: 18,
                            ),
                          ),
                        ),
                        SizedBox(width: 10.w),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Container(
                                    width: 8.r,
                                    height: 8.r,
                                    decoration: BoxDecoration(
                                      color: hasLiveGps
                                          ? const Color(0xFF2AC769)
                                          : const Color(0xFFF6A609),
                                      shape: BoxShape.circle,
                                    ),
                                  ),
                                  SizedBox(width: 6.w),
                                  Text(
                                    hasLiveGps
                                        ? 'Arriving in ~$_etaMinutes mins'
                                        : '${statusText.toUpperCase()} • ~$_etaMinutes mins',
                                    style: TextStyle(
                                      fontFamily: 'Rubik',
                                      color: Colors.white,
                                      fontSize: 14.sp,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                ],
                              ),
                              SizedBox(height: 3.h),
                              Text(
                                '${widget.title} • ${_distanceKm.toStringAsFixed(1)} km away',
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  color: Colors.white70,
                                  fontSize: 11.sp,
                                ),
                              ),
                            ],
                          ),
                        ),
                        IconButton(
                          icon: const Icon(Icons.refresh, color: Colors.white),
                          onPressed: _pollTracking,
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),

          // RIGHT-SIDE MAP CONTROLS (Traffic, Night Nav, Follow Rider, Fit Bounds)
          Positioned(
            right: 12.w,
            top: 120.h,
            child: Column(
              children: [
                _mapCtrlBtn(
                  icon: Icons.traffic,
                  active: _trafficEnabled,
                  tooltip: 'Traffic',
                  onTap: () => setState(() => _trafficEnabled = !_trafficEnabled),
                ),
                SizedBox(height: 8.h),
                _mapCtrlBtn(
                  icon: _darkMode ? Icons.light_mode : Icons.dark_mode,
                  active: _darkMode,
                  tooltip: 'Night Map',
                  onTap: () => setState(() => _darkMode = !_darkMode),
                ),
                SizedBox(height: 8.h),
                _mapCtrlBtn(
                  icon: Icons.near_me,
                  active: _followRider,
                  tooltip: 'Follow Rider',
                  onTap: () {
                    setState(() => _followRider = true);
                    final target = _renderedRiderPos ?? _origin;
                    _mapCtrl?.animateCamera(
                      CameraUpdate.newCameraPosition(
                        CameraPosition(
                          target: target,
                          zoom: 16,
                          tilt: 42,
                          bearing: _riderHeading,
                        ),
                      ),
                    );
                  },
                ),
                SizedBox(height: 8.h),
                _mapCtrlBtn(
                  icon: Icons.zoom_out_map,
                  active: false,
                  tooltip: 'Fit Route',
                  onTap: () {
                    setState(() => _followRider = false);
                    _fitRouteBounds();
                  },
                ),
              ],
            ),
          ),

          // BOTTOM LIVE TELEMETRY & STATUS SHEET
          Positioned(
            left: 12.w,
            right: 12.w,
            bottom: 16.h,
            child: Container(
              padding: EdgeInsets.all(14.r),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(18.r),
                boxShadow: const [
                  BoxShadow(
                    color: Colors.black26,
                    blurRadius: 16,
                    offset: Offset(0, -2),
                  ),
                ],
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _buildStatusStepper(statusText),
                  SizedBox(height: 12.h),
                  Row(
                    children: [
                      CircleAvatar(
                        radius: 22.r,
                        backgroundColor: AppColor.addNewBtnColor,
                        child: Icon(
                          Icons.delivery_dining,
                          color: AppColor.primaryColor,
                          size: 24.sp,
                        ),
                      ),
                      SizedBox(width: 10.w),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              driver != null
                                  ? '${driver['name'] ?? 'Delivery Partner'}'
                                  : 'Assigning Rider at Kitchen',
                              style: fontBoldWithColorBlack.copyWith(
                                fontSize: 13.sp,
                              ),
                            ),
                            SizedBox(height: 2.h),
                            Text(
                              hasLiveGps
                                  ? 'Live GPS • ${driver['speed_kmh'] ?? 0} km/h • ${_distanceKm.toStringAsFixed(1)} km'
                                  : 'Destination: $destAddr',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: fontSizeSmallGray,
                            ),
                          ],
                        ),
                      ),
                      if (driver != null && '${driver['phone'] ?? ''}'.isNotEmpty)
                        ElevatedButton.icon(
                          style: ElevatedButton.styleFrom(
                            backgroundColor: AppColor.green,
                            elevation: 0,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(10.r),
                            ),
                          ),
                          onPressed: () => _callPhone('${driver['phone']}'),
                          icon: const Icon(Icons.call, color: Colors.white, size: 16),
                          label: const Text(
                            'Call',
                            style: TextStyle(color: Colors.white, fontSize: 12),
                          ),
                        ),
                    ],
                  ),
                  SizedBox(height: 8.h),
                  Row(
                    children: [
                      Icon(
                        Icons.location_on,
                        size: 14.sp,
                        color: AppColor.primaryColor,
                      ),
                      SizedBox(width: 4.w),
                      Expanded(
                        child: Text(
                          destAddr,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: fontSizeSmallGray,
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),

          if (_loading)
            const Positioned.fill(
              child: Center(child: CircularProgressIndicator()),
            ),
        ],
      ),
    );
  }

  Widget _buildStatusStepper(String rawStatus) {
    final s = rawStatus.toLowerCase();
    int stage = 0;
    if (s.contains('packed') || s.contains('prepared')) stage = 1;
    if (s.contains('out') || s.contains('way')) stage = 2;
    if (s.contains('delivered')) stage = 3;

    final steps = ['Prep', 'Packed', 'On Way', 'Delivered'];
    return Row(
      children: List.generate(steps.length, (i) {
        final done = i <= stage;
        return Expanded(
          child: Column(
            children: [
              Row(
                children: [
                  Expanded(
                    child: Container(
                      height: 3.h,
                      color: i == 0
                          ? Colors.transparent
                          : (i <= stage ? AppColor.primaryColor : AppColor.itembg),
                    ),
                  ),
                  CircleAvatar(
                    radius: 8.r,
                    backgroundColor:
                        done ? AppColor.primaryColor : AppColor.itembg,
                    child: Icon(
                      done ? Icons.check : Icons.circle,
                      size: 10.sp,
                      color: done ? Colors.white : AppColor.gray,
                    ),
                  ),
                  Expanded(
                    child: Container(
                      height: 3.h,
                      color: i == steps.length - 1
                          ? Colors.transparent
                          : (i < stage ? AppColor.primaryColor : AppColor.itembg),
                    ),
                  ),
                ],
              ),
              SizedBox(height: 4.h),
              Text(
                steps[i],
                style: TextStyle(
                  fontSize: 9.sp,
                  fontWeight: done ? FontWeight.w700 : FontWeight.w400,
                  color: done ? AppColor.primaryColor : AppColor.gray,
                ),
              ),
            ],
          ),
        );
      }),
    );
  }

  Widget _mapCtrlBtn({
    required IconData icon,
    required bool active,
    required String tooltip,
    required VoidCallback onTap,
  }) {
    return Tooltip(
      message: tooltip,
      child: InkWell(
        onTap: onTap,
        child: Container(
          width: 40.w,
          height: 40.w,
          decoration: BoxDecoration(
            color: active ? AppColor.primaryColor : Colors.white,
            borderRadius: BorderRadius.circular(12.r),
            boxShadow: const [
              BoxShadow(
                color: Colors.black26,
                blurRadius: 6,
                offset: Offset(0, 2),
              ),
            ],
          ),
          child: Icon(
            icon,
            size: 20.sp,
            color: active ? Colors.white : AppColor.fontColor,
          ),
        ),
      ),
    );
  }
}

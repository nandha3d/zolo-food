// ignore_for_file: depend_on_referenced_packages
import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:get/get.dart';
import 'package:google_maps_flutter/google_maps_flutter.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../../util/constant.dart';
import '../../../../util/style.dart';
import '../../home/controllers/location_controller.dart';
import '../../meal_drops/controllers/meal_drops_controller.dart';
import '../services/gps_route_service.dart';

class LiveRouteMapView extends StatefulWidget {
  /// When navigating FitPanther multi-stop Meal Drops
  final List<Map<String, dynamic>>? mealStops;
  final int initialStopIndex;

  /// When navigating a single Fit Panther Order
  final int? singleOrderId;
  final String? singleTitle;
  final String? singleAddress;
  final String? singlePhone;
  final double? singleLat;
  final double? singleLng;

  const LiveRouteMapView({
    super.key,
    this.mealStops,
    this.initialStopIndex = 0,
    this.singleOrderId,
    this.singleTitle,
    this.singleAddress,
    this.singlePhone,
    this.singleLat,
    this.singleLng,
  });

  @override
  State<LiveRouteMapView> createState() => _LiveRouteMapViewState();
}

class _LiveRouteMapViewState extends State<LiveRouteMapView> {
  GoogleMapController? _mapCtrl;
  Timer? _routeRefreshTimer;

  bool _loading = true;
  bool _followRider = true;
  bool _trafficEnabled = true;
  bool _darkMode = false;

  late List<Map<String, dynamic>> _orderedStops;
  int _activeStopIndex = 0;

  List<LatLng> _routePoints = [];
  List<RouteStepInfo> _steps = [];
  double _distanceKm = 0;
  int _etaMinutes = 5;

  BitmapDescriptor? _riderIcon;
  final Map<int, BitmapDescriptor> _stopIcons = {};
  BitmapDescriptor? _singlePinIcon;

  bool get _isMultiStop => widget.mealStops != null && widget.mealStops!.isNotEmpty;

  @override
  void initState() {
    super.initState();
    _initNavigation();
  }

  Future<void> _initNavigation() async {
    final locCtrl = Get.find<LocationController>();
    await locCtrl.getCurrentLocation();

    final activeId = _isMultiStop && widget.mealStops!.isNotEmpty
        ? int.tryParse('${widget.mealStops!.first['id']}')
        : null;
    await locCtrl.startLiveStream(
      orderId: widget.singleOrderId,
      deliveryId: activeId,
    );

    final riderStart = LatLng(
      locCtrl.position.latitude != 0 ? locCtrl.position.latitude : 11.3410,
      locCtrl.position.longitude != 0 ? locCtrl.position.longitude : 77.7172,
    );

    if (_isMultiStop) {
      final activeStops = widget.mealStops!
          .where((s) => s['status'] != 'delivered')
          .toList();
      final source = activeStops.isNotEmpty ? activeStops : widget.mealStops!;
      _orderedStops = GpsRouteService.optimizeStopOrder(riderStart, source);
      _activeStopIndex = widget.initialStopIndex.clamp(0, _orderedStops.length - 1);
    } else {
      _orderedStops = [];
    }

    _riderIcon = await GpsRouteService.createRiderIcon();
    _singlePinIcon = await GpsRouteService.createStopIcon(
      color: AppColor.green,
      label: 'D',
    );
    for (int i = 0; i < _orderedStops.length; i++) {
      final hasAllergy = _orderedStops[i]['allergy_flag'] == true ||
          _orderedStops[i]['allergy_flag'] == 1;
      _stopIcons[i] = await GpsRouteService.createStopIcon(
        color: hasAllergy ? AppColor.error : AppColor.primaryColor,
        label: '${i + 1}',
      );
    }

    await _recalculateRoute();
    _routeRefreshTimer = Timer.periodic(
      const Duration(seconds: 12),
      (_) => _recalculateRoute(),
    );
  }

  @override
  void dispose() {
    _routeRefreshTimer?.cancel();
    _mapCtrl?.dispose();
    super.dispose();
  }

  LatLng _currentRiderLatLng() {
    final loc = Get.find<LocationController>().position;
    if (loc.latitude == 0 && loc.longitude == 0) {
      return const LatLng(11.3410, 77.7172);
    }
    return LatLng(loc.latitude, loc.longitude);
  }

  LatLng _targetStopLatLng() {
    if (_isMultiStop && _orderedStops.isNotEmpty) {
      final s = _orderedStops[_activeStopIndex];
      return LatLng(
        double.tryParse('${s['latitude'] ?? 11.3410}') ?? 11.3410,
        double.tryParse('${s['longitude'] ?? 77.7172}') ?? 77.7172,
      );
    }
    return LatLng(
      widget.singleLat ?? 11.3442,
      widget.singleLng ?? 77.7279,
    );
  }

  Future<void> _recalculateRoute() async {
    final origin = _currentRiderLatLng();
    final List<LatLng> allTargets = _isMultiStop
        ? _orderedStops
            .map((s) => LatLng(
                  double.tryParse('${s['latitude'] ?? 11.3410}') ?? 11.3410,
                  double.tryParse('${s['longitude'] ?? 77.7172}') ?? 77.7172,
                ))
            .toList()
        : [_targetStopLatLng()];

    if (allTargets.isEmpty) {
      if (mounted) setState(() => _loading = false);
      return;
    }

    final dest = _isMultiStop ? allTargets[_activeStopIndex] : allTargets.first;
    final waypoints = _isMultiStop && allTargets.length > 1
        ? allTargets.where((p) => p != dest).take(6).toList()
        : const <LatLng>[];

    final res = await GpsRouteService.fetchRoute(
      origin,
      _isMultiStop && allTargets.length > 1 ? allTargets.last : dest,
      waypoints: _isMultiStop && allTargets.length > 1
          ? allTargets.sublist(0, allTargets.length - 1)
          : waypoints,
    );

    if (!mounted) return;
    setState(() {
      _loading = false;
      _routePoints = res.points;
      _steps = res.steps;
      _distanceKm = res.distanceKm;
      _etaMinutes = res.etaMinutes;
    });
  }

  void _focusStop(int index) {
    if (index < 0 || index >= _orderedStops.length) return;
    setState(() {
      _activeStopIndex = index;
      _followRider = false;
    });
    final stop = _orderedStops[index];
    final target = LatLng(
      double.tryParse('${stop['latitude'] ?? 11.3410}') ?? 11.3410,
      double.tryParse('${stop['longitude'] ?? 77.7172}') ?? 77.7172,
    );
    _mapCtrl?.animateCamera(CameraUpdate.newLatLngZoom(target, 16.0));
  }

  void _fitBounds() {
    if (_mapCtrl == null) return;
    final pts = <LatLng>[
      _currentRiderLatLng(),
      ..._routePoints,
      if (!_isMultiStop) _targetStopLatLng(),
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
        75,
      ),
    );
  }

  Set<Marker> _buildMarkers(LocationController locCtrl) {
    final riderPos = _currentRiderLatLng();
    final heading =
        locCtrl.position.heading.isFinite ? locCtrl.position.heading : 0.0;

    final markers = <Marker>{
      Marker(
        markerId: const MarkerId('self_rider'),
        position: riderPos,
        rotation: heading,
        flat: true,
        anchor: const Offset(0.5, 0.5),
        icon: _riderIcon ??
            BitmapDescriptor.defaultMarkerWithHue(BitmapDescriptor.hueAzure),
        infoWindow: InfoWindow(
          title: 'You (${locCtrl.speedKmh.toStringAsFixed(0)} km/h)',
        ),
      ),
    };

    if (_isMultiStop) {
      for (int i = 0; i < _orderedStops.length; i++) {
        final s = _orderedStops[i];
        final lat = double.tryParse('${s['latitude'] ?? 11.3410}') ?? 11.3410;
        final lng = double.tryParse('${s['longitude'] ?? 77.7172}') ?? 77.7172;
        final user = (s['user'] as Map<String, dynamic>?) ?? {};
        markers.add(
          Marker(
            markerId: MarkerId('stop_${s['id']}'),
            position: LatLng(lat, lng),
            icon: _stopIcons[i] ??
                BitmapDescriptor.defaultMarkerWithHue(BitmapDescriptor.hueRose),
            infoWindow: InfoWindow(
              title: '#${i + 1} ${user['name'] ?? 'Subscriber'}',
              snippet: '${s['meal_slot']} • ${s['delivery_address'] ?? ''}',
            ),
            onTap: () => _focusStop(i),
          ),
        );
      }
    } else {
      markers.add(
        Marker(
          markerId: const MarkerId('single_dest'),
          position: _targetStopLatLng(),
          icon: _singlePinIcon ??
              BitmapDescriptor.defaultMarkerWithHue(BitmapDescriptor.hueGreen),
          infoWindow: InfoWindow(
            title: widget.singleTitle ?? 'Customer Drop',
            snippet: widget.singleAddress ?? '',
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
        polylineId: const PolylineId('nav_glow'),
        points: _routePoints,
        width: 10,
        color: AppColor.darkBlue.withOpacity(0.28),
        jointType: JointType.round,
      ),
      Polyline(
        polylineId: const PolylineId('nav_core'),
        points: _routePoints,
        width: 5,
        color: AppColor.darkBlue,
        jointType: JointType.round,
      ),
    };
  }

  Future<void> _call(String phone) async {
    if (phone.trim().isEmpty) return;
    final uri = Uri(scheme: 'tel', path: phone.trim());
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri);
    }
  }

  Future<void> _openExternalGoogleMaps(LatLng target) async {
    final uri = Uri.parse(
      'https://www.google.com/maps/dir/?api=1&destination=${target.latitude},${target.longitude}&travelmode=driving',
    );
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  @override
  Widget build(BuildContext context) {
    return GetBuilder<LocationController>(
      builder: (locCtrl) {
        final nextTurn = _steps.isNotEmpty
            ? _steps.first
            : const RouteStepInfo(
                instruction: 'Follow highlighted route',
                distanceText: '',
              );
        final stop = _isMultiStop && _orderedStops.isNotEmpty
            ? _orderedStops[_activeStopIndex]
            : null;
        final stopUser = (stop?['user'] as Map<String, dynamic>?) ?? {};
        final stopSub = (stop?['subscription'] as Map<String, dynamic>?) ?? {};
        final hasAllergy =
            stop != null && (stop['allergy_flag'] == true || stop['allergy_flag'] == 1);

        return Scaffold(
          body: Stack(
            children: [
              GoogleMap(
                initialCameraPosition: CameraPosition(
                  target: _currentRiderLatLng(),
                  zoom: 15.2,
                  tilt: 45,
                ),
                onMapCreated: (ctrl) {
                  _mapCtrl = ctrl;
                  _fitBounds();
                },
                markers: _buildMarkers(locCtrl),
                polylines: _buildPolylines(),
                trafficEnabled: _trafficEnabled,
                myLocationEnabled: true,
                myLocationButtonEnabled: false,
                zoomControlsEnabled: false,
                compassEnabled: true,
                style: _darkMode ? GpsRouteService.darkMapStyle : null,
              ),

              // TOP TURN-BY-TURN BANNER (Google Maps / Swiggy Rider style)
              SafeArea(
                child: Padding(
                  padding: EdgeInsets.fromLTRB(12.w, 8.h, 12.w, 0),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        padding: EdgeInsets.all(12.r),
                        decoration: BoxDecoration(
                          color: const Color(0xFF2A0845),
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
                                backgroundColor: Colors.white24,
                                child: const Icon(
                                  Icons.arrow_back,
                                  color: Colors.white,
                                  size: 18,
                                ),
                              ),
                            ),
                            SizedBox(width: 10.w),
                            const Icon(
                              Icons.turn_right,
                              color: Colors.white,
                              size: 26,
                            ),
                            SizedBox(width: 8.w),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    nextTurn.instruction,
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      fontFamily: 'Rubik',
                                      color: Colors.white,
                                      fontSize: 13.sp,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                  SizedBox(height: 2.h),
                                  Text(
                                    '${nextTurn.distanceText} • Route ${_distanceKm.toStringAsFixed(1)} km • ~$_etaMinutes min • ${locCtrl.speedKmh.toStringAsFixed(0)} km/h',
                                    style: TextStyle(
                                      color: Colors.white70,
                                      fontSize: 10.sp,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                      if (_isMultiStop && _orderedStops.length > 1) ...[
                        SizedBox(height: 8.h),
                        SizedBox(
                          height: 34.h,
                          child: ListView.separated(
                            scrollDirection: Axis.horizontal,
                            itemCount: _orderedStops.length,
                            separatorBuilder: (c, i) => SizedBox(width: 6.w),
                            itemBuilder: (_, idx) {
                              final active = idx == _activeStopIndex;
                              final u = (_orderedStops[idx]['user']
                                      as Map<String, dynamic>?) ??
                                  {};
                              return GestureDetector(
                                onTap: () => _focusStop(idx),
                                child: Container(
                                  padding: EdgeInsets.symmetric(
                                    horizontal: 10.w,
                                    vertical: 6.h,
                                  ),
                                  decoration: BoxDecoration(
                                    color: active
                                        ? AppColor.primaryColor
                                        : Colors.white,
                                    borderRadius: BorderRadius.circular(18.r),
                                    boxShadow: const [
                                      BoxShadow(
                                        color: Colors.black12,
                                        blurRadius: 4,
                                      ),
                                    ],
                                  ),
                                  child: Text(
                                    '#${idx + 1} ${u['name'] ?? 'Stop'}',
                                    style: TextStyle(
                                      fontSize: 11.sp,
                                      fontWeight: FontWeight.w600,
                                      color: active
                                          ? Colors.white
                                          : AppColor.fontColor,
                                    ),
                                  ),
                                ),
                              );
                            },
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              ),

              // RIGHT-SIDE NAV CONTROLS
              Positioned(
                right: 12.w,
                top: 145.h,
                child: Column(
                  children: [
                    _navBtn(
                      icon: Icons.traffic,
                      active: _trafficEnabled,
                      onTap: () =>
                          setState(() => _trafficEnabled = !_trafficEnabled),
                    ),
                    SizedBox(height: 8.h),
                    _navBtn(
                      icon: _darkMode ? Icons.light_mode : Icons.dark_mode,
                      active: _darkMode,
                      onTap: () => setState(() => _darkMode = !_darkMode),
                    ),
                    SizedBox(height: 8.h),
                    _navBtn(
                      icon: Icons.navigation,
                      active: _followRider,
                      onTap: () {
                        setState(() => _followRider = true);
                        _mapCtrl?.animateCamera(
                          CameraUpdate.newCameraPosition(
                            CameraPosition(
                              target: _currentRiderLatLng(),
                              zoom: 17,
                              tilt: 52,
                              bearing: locCtrl.position.heading.isFinite
                                  ? locCtrl.position.heading
                                  : 0,
                            ),
                          ),
                        );
                      },
                    ),
                    SizedBox(height: 8.h),
                    _navBtn(
                      icon: Icons.zoom_out_map,
                      active: false,
                      onTap: () {
                        setState(() => _followRider = false);
                        _fitBounds();
                      },
                    ),
                  ],
                ),
              ),

              // BOTTOM STOP ACTION CARD
              Positioned(
                left: 12.w,
                right: 12.w,
                bottom: 14.h,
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
                  child: stop != null
                      ? _buildMealStopSheet(stop, stopUser, stopSub, hasAllergy)
                      : _buildSingleOrderSheet(),
                ),
              ),

              if (_loading)
                const Positioned.fill(
                  child: Center(child: CircularProgressIndicator()),
                ),
            ],
          ),
        );
      },
    );
  }

  Widget _buildMealStopSheet(
    Map<String, dynamic> stop,
    Map<String, dynamic> stopUser,
    Map<String, dynamic> stopSub,
    bool hasAllergy,
  ) {
    final id = int.tryParse('${stop['id']}') ?? 0;
    final phone = '${stopUser['phone'] ?? ''}';
    final status = '${stop['status'] ?? 'scheduled'}';
    final isOut = status == 'out_for_delivery';
    final isDelivered = status == 'delivered';
    final md = Get.isRegistered<MealDropsController>()
        ? Get.find<MealDropsController>()
        : null;

    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Expanded(
              child: Text(
                'Stop #${_activeStopIndex + 1}/${_orderedStops.length}: ${stopUser['name'] ?? 'Subscriber'}',
                style: fontBold.copyWith(fontSize: 14.sp),
              ),
            ),
            Container(
              padding: EdgeInsets.symmetric(horizontal: 7.w, vertical: 3.h),
              decoration: BoxDecoration(
                color: AppColor.addNewBtnColor,
                borderRadius: BorderRadius.circular(6.r),
              ),
              child: Text(
                '${stop['meal_slot']} • ${stopSub['meal_preference'] ?? ''}',
                style: TextStyle(
                  fontSize: 10.sp,
                  fontWeight: FontWeight.w700,
                  color: AppColor.primaryColor,
                ),
              ),
            ),
          ],
        ),
        if (hasAllergy) ...[
          SizedBox(height: 6.h),
          Text(
            'ALLERGY ALERT: Check custom meal label before handoff!',
            style: TextStyle(
              fontSize: 11.sp,
              fontWeight: FontWeight.w700,
              color: AppColor.error,
            ),
          ),
        ],
        SizedBox(height: 4.h),
        Text(
          '${stop['delivery_address'] ?? 'Erode'}',
          maxLines: 2,
          overflow: TextOverflow.ellipsis,
          style: fontSizeSmallGray,
        ),
        SizedBox(height: 10.h),
        Row(
          children: [
            OutlinedButton.icon(
              onPressed: phone.isEmpty ? null : () => _call(phone),
              icon: const Icon(Icons.call, size: 15, color: AppColor.green),
              label: const Text('Call', style: TextStyle(fontSize: 11)),
            ),
            SizedBox(width: 6.w),
            OutlinedButton.icon(
              onPressed: () => _openExternalGoogleMaps(_targetStopLatLng()),
              icon: const Icon(Icons.open_in_new, size: 15),
              label: const Text('GMaps', style: TextStyle(fontSize: 11)),
            ),
            const Spacer(),
            if (md != null && !isDelivered && !isOut)
              ElevatedButton(
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppColor.darkBlue,
                  elevation: 0,
                ),
                onPressed: () async {
                  await md.updateStatus(id, 'out_for_delivery');
                  setState(() => _orderedStops[_activeStopIndex]['status'] = 'out_for_delivery');
                },
                child: const Text(
                  'Picked Up',
                  style: TextStyle(color: Colors.white, fontSize: 11),
                ),
              ),
            if (md != null && isOut)
              ElevatedButton(
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppColor.green,
                  elevation: 0,
                ),
                onPressed: () async {
                  await md.updateStatus(id, 'delivered');
                  setState(() => _orderedStops[_activeStopIndex]['status'] = 'delivered');
                  if (_activeStopIndex < _orderedStops.length - 1) {
                    _focusStop(_activeStopIndex + 1);
                  }
                },
                child: const Text(
                  'Delivered (-1)',
                  style: TextStyle(color: Colors.white, fontSize: 11),
                ),
              ),
          ],
        ),
      ],
    );
  }

  Widget _buildSingleOrderSheet() {
    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          widget.singleTitle ?? 'Order Navigation',
          style: fontBold.copyWith(fontSize: 14.sp),
        ),
        SizedBox(height: 4.h),
        Text(
          widget.singleAddress ?? 'Erode Delivery Location',
          maxLines: 2,
          overflow: TextOverflow.ellipsis,
          style: fontSizeSmallGray,
        ),
        SizedBox(height: 10.h),
        Row(
          children: [
            if ((widget.singlePhone ?? '').isNotEmpty)
              OutlinedButton.icon(
                onPressed: () => _call(widget.singlePhone!),
                icon: const Icon(Icons.call, size: 16, color: AppColor.green),
                label: const Text('Call Customer'),
              ),
            const Spacer(),
            ElevatedButton.icon(
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColor.darkBlue,
                elevation: 0,
              ),
              onPressed: () => _openExternalGoogleMaps(_targetStopLatLng()),
              icon: const Icon(Icons.directions, color: Colors.white, size: 16),
              label: const Text(
                'Open External GMaps',
                style: TextStyle(color: Colors.white, fontSize: 11),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _navBtn({
    required IconData icon,
    required bool active,
    required VoidCallback onTap,
  }) {
    return InkWell(
      onTap: onTap,
      child: Container(
        width: 40.w,
        height: 40.w,
        decoration: BoxDecoration(
          color: active ? AppColor.darkBlue : Colors.white,
          borderRadius: BorderRadius.circular(12.r),
          boxShadow: const [BoxShadow(color: Colors.black26, blurRadius: 6)],
        ),
        child: Icon(
          icon,
          size: 20.sp,
          color: active ? Colors.white : AppColor.fontColor,
        ),
      ),
    );
  }
}

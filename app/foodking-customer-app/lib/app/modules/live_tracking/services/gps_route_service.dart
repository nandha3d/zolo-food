// ignore_for_file: depend_on_referenced_packages
import 'dart:convert';
import 'dart:math' as math;
import 'dart:ui' as ui;
import 'package:flutter/material.dart';
import 'package:google_maps_flutter/google_maps_flutter.dart';
import 'package:http/http.dart' as http;
import '../../../../util/api-list.dart';

class RouteStepInfo {
  final String instruction;
  final String distanceText;
  final String maneuver;

  const RouteStepInfo({
    required this.instruction,
    required this.distanceText,
    this.maneuver = '',
  });
}

class GpsRouteResult {
  final List<LatLng> points;
  final List<RouteStepInfo> steps;
  final double distanceKm;
  final int etaMinutes;
  final String source;

  const GpsRouteResult({
    required this.points,
    required this.steps,
    required this.distanceKm,
    required this.etaMinutes,
    required this.source,
  });
}

class GpsRouteService {
  static const String darkMapStyle = '''
[
  {"elementType": "geometry", "stylers": [{"color": "#1d2c4d"}]},
  {"elementType": "labels.text.fill", "stylers": [{"color": "#8ec3b9"}]},
  {"elementType": "labels.text.stroke", "stylers": [{"color": "#1a3646"}]},
  {"featureType": "road", "elementType": "geometry", "stylers": [{"color": "#304a7d"}]},
  {"featureType": "road.highway", "elementType": "geometry", "stylers": [{"color": "#2c6675"}]},
  {"featureType": "water", "elementType": "geometry", "stylers": [{"color": "#0e1626"}]}
]
''';

  static double haversineKm(LatLng a, LatLng b) {
    const r = 6371.0;
    final dLat = _rad(b.latitude - a.latitude);
    final dLon = _rad(b.longitude - a.longitude);
    final x = math.sin(dLat / 2) * math.sin(dLat / 2) +
        math.cos(_rad(a.latitude)) *
            math.cos(_rad(b.latitude)) *
            math.sin(dLon / 2) *
            math.sin(dLon / 2);
    return r * 2 * math.atan2(math.sqrt(x), math.sqrt(1 - x));
  }

  static double bearingDegrees(LatLng from, LatLng to) {
    final lat1 = _rad(from.latitude);
    final lat2 = _rad(to.latitude);
    final dLon = _rad(to.longitude - from.longitude);
    final y = math.sin(dLon) * math.cos(lat2);
    final x = math.cos(lat1) * math.sin(lat2) -
        math.sin(lat1) * math.cos(lat2) * math.cos(dLon);
    return (math.atan2(y, x) * 180.0 / math.pi + 360.0) % 360.0;
  }

  static double _rad(double deg) => deg * math.pi / 180.0;

  static List<LatLng> decodePolyline(String encoded) {
    final List<LatLng> poly = [];
    int index = 0;
    int lat = 0;
    int lng = 0;
    while (index < encoded.length) {
      int b;
      int shift = 0;
      int result = 0;
      do {
        b = encoded.codeUnitAt(index++) - 63;
        result |= (b & 0x1f) << shift;
        shift += 5;
      } while (b >= 0x20 && index < encoded.length);
      final dlat = (result & 1) != 0 ? ~(result >> 1) : (result >> 1);
      lat += dlat;

      shift = 0;
      result = 0;
      while (index < encoded.length) {
        b = encoded.codeUnitAt(index++) - 63;
        result |= (b & 0x1f) << shift;
        shift += 5;
        if (b < 0x20) break;
      }
      final dlng = (result & 1) != 0 ? ~(result >> 1) : (result >> 1);
      lng += dlng;

      poly.add(LatLng(lat / 1E5, lng / 1E5));
    }
    return poly;
  }

  static Future<GpsRouteResult> fetchRoute(
    LatLng origin,
    LatLng destination, {
    List<LatLng> waypoints = const [],
  }) async {
    // 1. Google Directions API
    try {
      final apiKey = APIList.mapApiKey ?? '';
      if (apiKey.isNotEmpty) {
        final wpParam = waypoints.isNotEmpty
            ? '&waypoints=${waypoints.map((w) => '${w.latitude},${w.longitude}').join('|')}'
            : '';
        final url = Uri.parse(
          'https://maps.googleapis.com/maps/api/directions/json'
          '?origin=${origin.latitude},${origin.longitude}'
          '&destination=${destination.latitude},${destination.longitude}'
          '$wpParam&mode=driving&key=$apiKey',
        );
        final resp = await http.get(url).timeout(const Duration(seconds: 6));
        if (resp.statusCode == 200) {
          final data = json.decode(resp.body) as Map<String, dynamic>;
          if (data['status'] == 'OK' && (data['routes'] as List).isNotEmpty) {
            final route = data['routes'][0] as Map<String, dynamic>;
            final encoded =
                (route['overview_polyline']?['points'] ?? '').toString();
            final points = decodePolyline(encoded);
            final legs = (route['legs'] as List? ?? []);
            int distMeters = 0;
            int durSec = 0;
            final List<RouteStepInfo> steps = [];
            for (final leg in legs) {
              distMeters +=
                  int.tryParse('${leg['distance']?['value'] ?? 0}') ?? 0;
              durSec += int.tryParse('${leg['duration']?['value'] ?? 0}') ?? 0;
              for (final s in (leg['steps'] as List? ?? [])) {
                final cleanText = (s['html_instructions'] ?? '')
                    .toString()
                    .replaceAll(RegExp(r'<[^>]*>'), ' ')
                    .replaceAll(RegExp(r'\s+'), ' ')
                    .trim();
                steps.add(
                  RouteStepInfo(
                    instruction: cleanText,
                    distanceText: (s['distance']?['text'] ?? '').toString(),
                    maneuver: (s['maneuver'] ?? '').toString(),
                  ),
                );
              }
            }
            if (points.length >= 2) {
              return GpsRouteResult(
                points: points,
                steps: steps,
                distanceKm: double.parse((distMeters / 1000.0).toStringAsFixed(2)),
                etaMinutes: math.max(2, (durSec / 60.0).ceil()),
                source: 'google',
              );
            }
          }
        }
      }
    } catch (_) {
      // fall through to OSRM
    }

    // 2. OSRM Driving Road Geometry Fallback
    try {
      final coords = <LatLng>[origin, ...waypoints, destination]
          .map((p) => '${p.longitude},${p.latitude}')
          .join(';');
      final url = Uri.parse(
        'https://router.project-osrm.org/route/v1/driving/$coords'
        '?overview=full&geometries=polyline&steps=true',
      );
      final resp = await http.get(url).timeout(const Duration(seconds: 7));
      if (resp.statusCode == 200) {
        final data = json.decode(resp.body) as Map<String, dynamic>;
        if (data['code'] == 'Ok' && (data['routes'] as List).isNotEmpty) {
          final route = data['routes'][0] as Map<String, dynamic>;
          final points = decodePolyline((route['geometry'] ?? '').toString());
          final distM = double.tryParse('${route['distance'] ?? 0}') ?? 0;
          final durS = double.tryParse('${route['duration'] ?? 0}') ?? 0;
          final List<RouteStepInfo> steps = [];
          for (final leg in (route['legs'] as List? ?? [])) {
            for (final s in (leg['steps'] as List? ?? [])) {
              final man = (s['maneuver'] as Map?) ?? {};
              final type = (man['type'] ?? 'continue').toString();
              final mod = (man['modifier'] ?? '').toString();
              final road = (s['name'] ?? '').toString();
              final dMeters =
                  (double.tryParse('${s['distance'] ?? 0}') ?? 0).round();
              final label = [
                type.replaceAll('_', ' '),
                if (mod.isNotEmpty) mod,
                if (road.isNotEmpty) 'onto $road',
              ].join(' ').trim();
              steps.add(
                RouteStepInfo(
                  instruction: label,
                  distanceText: dMeters >= 1000
                      ? '${(dMeters / 1000).toStringAsFixed(1)} km'
                      : '$dMeters m',
                  maneuver: mod,
                ),
              );
            }
          }
          if (points.length >= 2) {
            return GpsRouteResult(
              points: points,
              steps: steps,
              distanceKm: double.parse((distM / 1000.0).toStringAsFixed(2)),
              etaMinutes: math.max(2, (durS / 60.0).ceil()),
              source: 'osrm',
            );
          }
        }
      }
    } catch (_) {
      // fall through to direct
    }

    // 3. Direct curved fallback
    final all = <LatLng>[origin, ...waypoints, destination];
    double totalKm = 0;
    for (int i = 0; i < all.length - 1; i++) {
      totalKm += haversineKm(all[i], all[i + 1]);
    }
    return GpsRouteResult(
      points: all,
      steps: [
        RouteStepInfo(
          instruction: 'Head toward destination',
          distanceText: '${totalKm.toStringAsFixed(1)} km',
        ),
      ],
      distanceKm: double.parse(totalKm.toStringAsFixed(2)),
      etaMinutes: math.max(3, ((totalKm / 26.0) * 60).ceil() + 2),
      source: 'direct',
    );
  }

  static Future<BitmapDescriptor> createRiderIcon() async {
    const double s = 112;
    final recorder = ui.PictureRecorder();
    final canvas = Canvas(recorder);
    final center = const Offset(s / 2, s / 2);

    canvas.drawCircle(
      center,
      50,
      Paint()..color = const Color(0x335B21B6),
    );
    canvas.drawCircle(
      center,
      36,
      Paint()..color = Colors.white,
    );
    canvas.drawCircle(
      center,
      30,
      Paint()..color = const Color(0xFF5B21B6),
    );

    final path = Path()
      ..moveTo(center.dx, center.dy - 17)
      ..lineTo(center.dx + 13, center.dy + 13)
      ..lineTo(center.dx, center.dy + 6)
      ..lineTo(center.dx - 13, center.dy + 13)
      ..close();
    canvas.drawPath(path, Paint()..color = Colors.white);

    final img = await recorder.endRecording().toImage(s.toInt(), s.toInt());
    final bytes = await img.toByteData(format: ui.ImageByteFormat.png);
    return BitmapDescriptor.bytes(bytes!.buffer.asUint8List());
  }

  static Future<BitmapDescriptor> createPinIcon({
    required Color color,
    required String label,
  }) async {
    const double w = 92;
    const double h = 92;
    final recorder = ui.PictureRecorder();
    final canvas = Canvas(recorder);
    final center = const Offset(w / 2, h / 2 - 4);

    canvas.drawCircle(
      center,
      32,
      Paint()..color = Colors.white,
    );
    canvas.drawCircle(
      center,
      26,
      Paint()..color = color,
    );

    final tp = TextPainter(
      text: TextSpan(
        text: label,
        style: const TextStyle(
          color: Colors.white,
          fontSize: 22,
          fontWeight: FontWeight.w800,
        ),
      ),
      textDirection: TextDirection.ltr,
    )..layout();
    tp.paint(
      canvas,
      Offset(center.dx - tp.width / 2, center.dy - tp.height / 2),
    );

    final img = await recorder.endRecording().toImage(w.toInt(), h.toInt());
    final bytes = await img.toByteData(format: ui.ImageByteFormat.png);
    return BitmapDescriptor.bytes(bytes!.buffer.asUint8List());
  }
}

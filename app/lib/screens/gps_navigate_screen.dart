import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:geolocator/geolocator.dart';
import 'package:http/http.dart' as http;
import 'package:latlong2/latlong.dart';
import 'package:provider/provider.dart';
import '../providers/distributor_provider.dart';
import '../services/distributor_api_service.dart';
import '../widgets/status_animations.dart';
import 'field_tracking_map_screen.dart';
import 'retailer_visit_wizard_screen.dart';

class GpsNavigateScreen extends StatefulWidget {
  final LatLng? initialPosition;

  const GpsNavigateScreen({
    super.key,
    this.initialPosition,
  });

  @override
  State<GpsNavigateScreen> createState() => _GpsNavigateScreenState();
}

class _GpsNavigateScreenState extends State<GpsNavigateScreen> {
  final MapController _mapController = MapController();
  late LatLng _selectedPosition;
  bool _checkingDistance = false;
  DistanceCheckResult? _checkResult;
  String? _clientAddress;
  bool _hasAutoFitted = false;
  bool _isMapFullscreen = false;
  bool _isFetchingGps = false;
  GpsSyncStatus? _gpsIssueStatus;

  String? _detectedCity;
  String? _detectedDistrict;
  String? _detectedState;
  String? _detectedPincode;
  StreamSubscription<Position>? _positionSub;

  @override
  void dispose() {
    _positionSub?.cancel();
    super.dispose();
  }

  @override
  void initState() {
    super.initState();
    final provider = context.read<DistributorProvider>();
    final isFlutterTest = Platform.environment.containsKey('FLUTTER_TEST');
    _selectedPosition = widget.initialPosition ?? provider.currentPosition;
    _isFetchingGps = widget.initialPosition == null && !isFlutterTest;

    WidgetsBinding.instance.addPostFrameCallback((_) async {
      if (!mounted) return;

      if (widget.initialPosition == null && !isFlutterTest) {
        await _fetchInitialGps();
      } else {
        _evaluateLocation(_selectedPosition);
      }
    });
  }

  Future<void> _fetchInitialGps() async {
    if (!mounted) return;
    final provider = context.read<DistributorProvider>();
    setState(() {
      _isFetchingGps = true;
      _gpsIssueStatus = null;
    });

    GpsSyncStatus status = GpsSyncStatus.failed;
    try {
      status = await provider.syncDeviceGpsWithStatus();
    } catch (_) {
      status = GpsSyncStatus.failed;
    }

    if (!mounted) return;

    if (status == GpsSyncStatus.success) {
      setState(() {
        _isFetchingGps = false;
        _gpsIssueStatus = null;
        _selectedPosition = provider.currentPosition;
      });
      _evaluateLocation(_selectedPosition);
      if (!Platform.environment.containsKey('FLUTTER_TEST')) {
        _startLiveGpsStream();
      }
    } else {
      setState(() {
        _isFetchingGps = false;
        _gpsIssueStatus = status;
      });
    }
  }

  Future<void> _startLiveGpsStream() async {
    try {
      final permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied || permission == LocationPermission.deniedForever) {
        return;
      }
      _positionSub?.cancel();
      _positionSub = Geolocator.getPositionStream(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          distanceFilter: 5,
        ),
      ).listen((pos) {
        if (!mounted) return;
        final nextPos = LatLng(pos.latitude, pos.longitude);
        final movedM = const Distance().as(LengthUnit.Meter, _selectedPosition, nextPos);
        if (movedM >= 5) {
          setState(() => _selectedPosition = nextPos);
          context.read<DistributorProvider>().movePin(nextPos);
          _zoomToMyLocation();
          _evaluateLocation(nextPos);
        }
      }, onError: (_) {});
    } catch (_) {}
  }

  /// Fit camera to include entire drawn territory polygon and pins (matching Web Admin view)
  void _fitTerritoryBounds() {
    final rawPolygon = _checkResult?.coveragePolygon ?? context.read<DistributorProvider>().user?.coveragePolygon;
    final List<LatLng> pts = [];
    if (rawPolygon != null) {
      for (final pt in rawPolygon) {
        if (pt is Map) {
          final lat = (pt['lat'] ?? pt['latitude'] ?? 0.0).toDouble();
          final lng = (pt['lng'] ?? pt['longitude'] ?? 0.0).toDouble();
          if (lat != 0.0 && lng != 0.0) {
            pts.add(LatLng(lat, lng));
          }
        }
      }
    }

    if (pts.isNotEmpty) {
      pts.add(_selectedPosition);
      final hubLat = _checkResult?.hubLatitude ?? context.read<DistributorProvider>().user?.latitude;
      final hubLng = _checkResult?.hubLongitude ?? context.read<DistributorProvider>().user?.longitude;
      if (hubLat != null && hubLng != null) {
        pts.add(LatLng(hubLat, hubLng));
      }
      try {
        final bounds = LatLngBounds.fromPoints(pts);
        _mapController.fitCamera(
          CameraFit.bounds(
            bounds: bounds,
            padding: const EdgeInsets.all(36),
          ),
        );
      } catch (_) {}
    } else {
      _zoomToMyLocation();
    }
  }

  void _zoomToMyLocation() {
    try {
      _mapController.move(_selectedPosition, 16.0);
    } catch (_) {}
  }

  /// Reverse geocode location client-side as fallback / fast resolution
  Future<void> _fetchReverseGeocode(LatLng pos) async {
    try {
      final url = Uri.parse(
        'https://nominatim.openstreetmap.org/reverse?lat=${pos.latitude}&lon=${pos.longitude}&format=json',
      );
      final res = await http.get(url, headers: {'User-Agent': 'RedyonApp/1.0'}).timeout(const Duration(seconds: 4));
      if (res.statusCode == 200) {
        final data = json.decode(res.body);
        final addr = data['address'] as Map<String, dynamic>?;
        if (addr != null && mounted) {
          final parts = [
            addr['road'] ?? addr['pedestrian'] ?? addr['neighbourhood'],
            addr['suburb'] ?? addr['commercial'],
            addr['city'] ?? addr['town'] ?? addr['village'],
          ].where((e) => e != null && e.toString().trim().isNotEmpty).toList();

          setState(() {
            _detectedPincode ??= addr['postcode']?.toString();
            _detectedState ??= addr['state']?.toString();
            _detectedDistrict ??= (addr['state_district'] ?? addr['county'] ?? addr['district'])?.toString();
            _detectedCity ??= (addr['city'] ?? addr['town'] ?? addr['village'] ?? addr['municipality'] ?? addr['suburb'])?.toString();
            if (parts.isNotEmpty) {
              _clientAddress = parts.join(', ');
            }
          });
          return;
        }
      }
    } catch (_) {}

    if (mounted && _clientAddress == null) {
      setState(() {
        _clientAddress = 'Location (${pos.latitude.toStringAsFixed(4)}, ${pos.longitude.toStringAsFixed(4)})';
      });
    }
  }

  /// Evaluate whether a location is Green, Yellow, or Red:
  /// - RED: Outside logged-in distributor's territory (Next disabled, alert only)
  /// - YELLOW: Inside territory BUT another retailer is within 500m (Next enabled)
  /// - GREEN: Inside territory AND no retailer within 500m (Next enabled)
  Future<void> _evaluateLocation(LatLng pos) async {
    setState(() => _checkingDistance = true);
    final provider = context.read<DistributorProvider>();

    _fetchReverseGeocode(pos);

    try {
      // 1. Call server API to evaluate geofence & conflicts
      final result = await provider.checkPinDistance(pos);
      if (mounted) {
        setState(() {
          _checkResult = result;
          if (result.currentLocationName != null && result.currentLocationName!.trim().isNotEmpty) {
            _clientAddress = result.currentLocationName;
          }
          if (result.city?.isNotEmpty == true) _detectedCity = result.city;
          if (result.district?.isNotEmpty == true) _detectedDistrict = result.district;
          if (result.state?.isNotEmpty == true) _detectedState = result.state;
          if (result.pincode?.isNotEmpty == true) _detectedPincode = result.pincode;
          _checkingDistance = false;
        });

        if (!_hasAutoFitted) {
          _hasAutoFitted = true;
          if (result.coveragePolygon != null && result.coveragePolygon!.length >= 3) {
            _fitTerritoryBounds();
          } else {
            _zoomToMyLocation();
          }
        }
      }
    } catch (_) {
      // 2. Client-side fallback calculation if offline / API timeout
      if (!mounted) return;
      final fallbackResult = _calculateClientFallback(pos, provider);
      setState(() {
        _checkResult = fallbackResult;
        _checkingDistance = false;
      });

      if (!_hasAutoFitted) {
        _hasAutoFitted = true;
        _fitTerritoryBounds();
      }
    }
  }

  DistanceCheckResult _calculateClientFallback(LatLng pos, DistributorProvider provider) {
    final user = provider.user;
    final minDistanceM = user?.effectiveRadiusM ?? 500;

    // A. Check if inside distributor territory
    bool isInside = true;
    double? distFromHubKm;

    if (user != null && user.coveragePolygon != null && user.coveragePolygon!.length >= 3) {
      isInside = _pointInPolygon(pos, user.coveragePolygon!);
    } else if (user?.latitude != null && user?.longitude != null) {
      final hub = LatLng(user!.latitude!, user.longitude!);
      final distM = const Distance().as(LengthUnit.Meter, pos, hub);
      distFromHubKm = distM / 1000.0;
      final maxReachKm = user.radiusKm ?? 50.0;
      isInside = distFromHubKm <= maxReachKm;
    }

    // B. Check if another retailer is within 500m
    double? nearestConflictM;
    String? conflictShopName;

    for (final agent in provider.agents) {
      final aPos = LatLng(agent.latitude, agent.longitude);
      final dist = const Distance().as(LengthUnit.Meter, pos, aPos);
      if (dist < minDistanceM) {
        if (nearestConflictM == null || dist < nearestConflictM) {
          nearestConflictM = dist;
          conflictShopName = agent.shopName;
        }
      }
    }

    String status = 'green';
    String message = 'Location Access Okay. You are in the correct visit radius.';
    bool canContinue = true;

    if (!isInside) {
      status = 'red';
      message = 'This partner is not in your area.';
      canContinue = false;
    } else if (nearestConflictM != null) {
      status = 'yellow';
      message = 'Nearby partner within ${nearestConflictM.round()}m (${conflictShopName ?? 'Shop'}).';
      canContinue = true;
    }

    return DistanceCheckResult(
      minDistanceM: minDistanceM,
      isClear: nearestConflictM == null,
      verificationBadge: status,
      status: status,
      canContinue: canContinue,
      message: message,
      isWithinTerritory: isInside,
      conflictShopName: conflictShopName,
      conflictDistanceM: nearestConflictM,
      distanceFromHubKm: distFromHubKm,
      territoryName: user?.territoryName ?? 'Assigned Zone',
      territoryType: (user?.coveragePolygon != null && user!.coveragePolygon!.length >= 3) ? 'polygon' : 'circle',
      coveragePolygon: user?.coveragePolygon,
      hubLatitude: user?.latitude,
      hubLongitude: user?.longitude,
      hubRadiusKm: user?.radiusKm ?? 50.0,
      currentLocationName: _clientAddress ?? 'Location (${pos.latitude.toStringAsFixed(4)}, ${pos.longitude.toStringAsFixed(4)})',
    );
  }

  bool _pointInPolygon(LatLng point, List<dynamic> polygon) {
    if (polygon.length < 3) return false;
    bool inside = false;
    int j = polygon.length - 1;

    for (int i = 0; i < polygon.length; i++) {
      final pi = polygon[i];
      final pj = polygon[j];

      double latI = 0.0, lngI = 0.0, latJ = 0.0, lngJ = 0.0;
      if (pi is Map) {
        latI = (pi['lat'] ?? pi['latitude'] ?? 0.0).toDouble();
        lngI = (pi['lng'] ?? pi['longitude'] ?? 0.0).toDouble();
      }
      if (pj is Map) {
        latJ = (pj['lat'] ?? pj['latitude'] ?? 0.0).toDouble();
        lngJ = (pj['lng'] ?? pj['longitude'] ?? 0.0).toDouble();
      }

      if (((lngI > point.longitude) != (lngJ > point.longitude)) &&
          (point.latitude < (latJ - latI) * (point.longitude - lngI) / ((lngJ - lngI) == 0 ? 0.00000001 : (lngJ - lngI)) + latI)) {
        inside = !inside;
      }
      j = i;
    }
    return inside;
  }

  void _recenterGps() {
    final provider = context.read<DistributorProvider>();
    provider.syncDeviceGpsIfAllowed().then((_) {
      if (!mounted) return;
      setState(() => _selectedPosition = provider.currentPosition);
      _zoomToMyLocation();
      _evaluateLocation(_selectedPosition);
    });
  }

  void _toggleMapFullscreen() {
    setState(() {
      _isMapFullscreen = !_isMapFullscreen;
    });

    if (_isMapFullscreen) {
      _fitTerritoryBounds();
    } else {
      _zoomToMyLocation();
    }
  }

  void _onContinueVisit() {
    final provider = context.read<DistributorProvider>();
    provider.movePin(_selectedPosition);

    final initialAddr = _clientAddress ?? _checkResult?.currentLocationName;
    final initialCity = _detectedCity ?? _checkResult?.city;
    final initialDist = _detectedDistrict ?? _checkResult?.district;
    final initialSt = _detectedState ?? _checkResult?.state;
    final initialPin = _detectedPincode ?? _checkResult?.pincode;

    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => RetailerVisitWizardScreen(
          initialLocation: _selectedPosition,
          initialAddress: initialAddr,
          initialCity: initialCity,
          initialDistrict: initialDist,
          initialState: initialSt,
          initialPincode: initialPin,
          distanceResult: _checkResult,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final radiusM = (_checkResult?.minDistanceM != null && _checkResult!.minDistanceM <= 2000)
        ? _checkResult!.minDistanceM.toDouble()
        : 500.0;

    final status = _checkResult?.status ?? 'green';
    final isGreen = status == 'green';
    final isYellow = status == 'yellow';
    final isRed = status == 'red';
    final canContinue = _checkResult?.canContinue ?? (isGreen || isYellow);

    // Dynamic brand state colors matching Figma reference
    final Color stateColor = isGreen
        ? const Color(0xFF16A34A)
        : (isYellow ? const Color(0xFFD97706) : const Color(0xFFDC2626));

    final Color stateBgLight = isGreen
        ? const Color(0xFFDCFCE7)
        : (isYellow ? const Color(0xFFFEF3C7) : const Color(0xFFFEE2E2));

    final Color stateBorderLight = isGreen
        ? const Color(0xFF86EFAC)
        : (isYellow ? const Color(0xFFFDE68A) : const Color(0xFFFCA5A5));

    // Resolve assigned territory & drawn polygon (Points 1, 2, 3, 4, 5 like in Web Admin view)
    final territoryName = _checkResult?.territoryName ?? provider.user?.territoryName ?? 'Assigned Territory';
    final rawPolygon = _checkResult?.coveragePolygon ?? provider.user?.coveragePolygon;
    final List<LatLng> polygonPoints = [];
    if (rawPolygon != null) {
      for (final pt in rawPolygon) {
        if (pt is Map) {
          final lat = (pt['lat'] ?? pt['latitude'] ?? 0.0).toDouble();
          final lng = (pt['lng'] ?? pt['longitude'] ?? 0.0).toDouble();
          if (lat != 0.0 && lng != 0.0) {
            polygonPoints.add(LatLng(lat, lng));
          }
        }
      }
    }
    final bool hasPolygon = polygonPoints.length >= 3;

    // Center hub position
    final hubLat = _checkResult?.hubLatitude ?? provider.user?.latitude;
    final hubLng = _checkResult?.hubLongitude ?? provider.user?.longitude;
    final hubRadiusKm = _checkResult?.hubRadiusKm ?? provider.user?.radiusKm ?? 50.0;
    final distKm = _checkResult?.distanceFromHubKm;

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      body: PopScope(
        canPop: !_isMapFullscreen,
        onPopInvokedWithResult: (didPop, result) {
          if (!didPop && _isMapFullscreen) {
            _toggleMapFullscreen();
          }
        },
        child: Stack(
          children: [
            Column(
              children: [
            if (!_isMapFullscreen) ...[
              // Same REDYON Header across the entire app (redyon + Headphone + User icon)
              Container(
                width: double.infinity,
                decoration: const BoxDecoration(
                  color: Colors.white,
                  border: Border(bottom: BorderSide(color: Color(0xFFF1F5F9), width: 1)),
                ),
                child: SafeArea(
                  bottom: false,
                  child: Padding(
                    padding: const EdgeInsets.fromLTRB(16, 8, 16, 10),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.center,
                      children: [
                        const Expanded(
                          child: Text(
                            'redyon',
                            style: TextStyle(
                              color: Color(0xFF1E293B),
                              fontSize: 21,
                              fontWeight: FontWeight.w700,
                              letterSpacing: 1.4,
                              height: 1.05,
                            ),
                          ),
                        ),
                        Container(
                          width: 34,
                          height: 34,
                          decoration: BoxDecoration(
                            color: const Color(0xFFF8FAFC),
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                          ),
                          child: const Icon(Icons.headset_mic_outlined, color: Color(0xFF334155), size: 19),
                        ),
                        const SizedBox(width: 10),
                        Container(
                          width: 34,
                          height: 34,
                          decoration: const BoxDecoration(
                            shape: BoxShape.circle,
                            color: Color(0xFF334155),
                          ),
                          child: const Icon(Icons.person_rounded, color: Colors.white, size: 20),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
              // Flush GPS NAVIGATE Toolbar with Back Icon
              Container(
                width: double.infinity,
                padding: const EdgeInsets.fromLTRB(10, 4, 16, 8),
                decoration: const BoxDecoration(
                  color: Colors.white,
                  border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0))),
                ),
                child: Row(
                  children: [
                    IconButton(
                      onPressed: () => Navigator.of(context).pop(),
                      icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Color(0xFF334155), size: 18),
                      padding: EdgeInsets.zero,
                      constraints: const BoxConstraints(minWidth: 34, minHeight: 34),
                    ),
                    const SizedBox(width: 4),
                    const Expanded(
                      child: Text(
                        'GPS NAVIGATE',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 15.5,
                          fontWeight: FontWeight.w700,
                          letterSpacing: 0.5,
                          color: Color(0xFF1E293B),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],
            Expanded(
              child: SafeArea(
                top: _isMapFullscreen,
                child: Column(
                  children: [
              // =================================================================
              // Top Half: Full-Bleed Live GPS Map (Rapido-style)
              // (Expands to 100% full screen when _isMapFullscreen is true)
              // =================================================================
              Expanded(
                flex: _isMapFullscreen ? 1 : 46,
                child: Container(
                  margin: EdgeInsets.zero,
                  color: Colors.white,
                  child: Stack(
                    children: [
                      FlutterMap(
                        mapController: _mapController,
                        options: MapOptions(
                          initialCenter: _selectedPosition,
                          initialZoom: hasPolygon ? 9.5 : 16.0,
                        ),
                        children: [
                          TileLayer(
                            urlTemplate: 'https://mt{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}',
                            subdomains: const ['0', '1', '2', '3'],
                            userAgentPackageName: 'com.redyon.app',
                          ),

                          // ---------------------------------------------------
                          // 1. Draw the Custom Territory Polygon (Exact match to Web Admin)
                          // ---------------------------------------------------
                          if (hasPolygon)
                            PolygonLayer(
                              polygons: [
                                Polygon(
                                  points: polygonPoints,
                                  color: const Color(0xFFDC2626).withValues(alpha: 0.15), // Red translucent fill
                                  borderColor: const Color(0xFFDC2626), // Red perimeter
                                  borderStrokeWidth: 2.5,
                                ),
                              ],
                            )
                          else if (hubLat != null && hubLng != null)
                            CircleLayer(
                              circles: [
                                CircleMarker(
                                  point: LatLng(hubLat, hubLng),
                                  radius: hubRadiusKm * 1000.0,
                                  useRadiusInMeter: true,
                                  color: const Color(0xFFDC2626).withValues(alpha: 0.08),
                                  borderColor: const Color(0xFFDC2626).withValues(alpha: 0.7),
                                  borderStrokeWidth: 2.0,
                                ),
                              ],
                            ),

                          // ---------------------------------------------------
                          // 2. Concentric 500m Visit Radius Circles around user's spot
                          // ---------------------------------------------------
                          CircleLayer(
                            circles: [
                              // Outer dashed green/state 500m geofence circle
                              CircleMarker(
                                point: _selectedPosition,
                                radius: radiusM,
                                useRadiusInMeter: true,
                                color: stateColor.withValues(alpha: 0.08),
                                borderColor: stateColor.withValues(alpha: 0.85),
                                borderStrokeWidth: 2.0,
                              ),
                              // Inner blue circle matching reference design
                              CircleMarker(
                                point: _selectedPosition,
                                radius: radiusM * 0.55,
                                useRadiusInMeter: true,
                                color: const Color(0xFF2563EB).withValues(alpha: 0.07),
                                borderColor: const Color(0xFF2563EB).withValues(alpha: 0.60),
                                borderStrokeWidth: 1.5,
                              ),
                            ],
                          ),

                          // ---------------------------------------------------
                          // 2b. Nearby Retailers within 500m Range (Yellow Pins)
                          // ---------------------------------------------------
                          MarkerLayer(
                            markers: [
                              for (final agent in provider.agents)
                                if (const Distance().as(
                                      LengthUnit.Meter,
                                      _selectedPosition,
                                      LatLng(agent.latitude, agent.longitude),
                                    ) <=
                                    radiusM)
                                  Marker(
                                    point: LatLng(agent.latitude, agent.longitude),
                                    width: 120,
                                    height: 54,
                                    alignment: Alignment.center,
                                    child: Column(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2.5),
                                          decoration: BoxDecoration(
                                            color: const Color(0xFFFEF3C7),
                                            borderRadius: BorderRadius.circular(10),
                                            border: Border.all(color: const Color(0xFFF59E0B), width: 1),
                                            boxShadow: const [
                                              BoxShadow(color: Colors.black12, blurRadius: 4, offset: Offset(0, 1)),
                                            ],
                                          ),
                                          child: Text(
                                            agent.shopName,
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: const TextStyle(
                                              fontSize: 9.5,
                                              fontWeight: FontWeight.w700,
                                              color: Color(0xFF92400E),
                                            ),
                                          ),
                                        ),
                                        const SizedBox(height: 3),
                                        Container(
                                          width: 18,
                                          height: 18,
                                          decoration: BoxDecoration(
                                            shape: BoxShape.circle,
                                            color: const Color(0xFFF59E0B),
                                            border: Border.all(color: Colors.white, width: 2.5),
                                            boxShadow: [
                                              BoxShadow(
                                                color: const Color(0xFFF59E0B).withValues(alpha: 0.55),
                                                blurRadius: 6,
                                                spreadRadius: 1,
                                              ),
                                            ],
                                          ),
                                          child: const Icon(Icons.storefront_rounded, size: 9, color: Colors.white),
                                        ),
                                      ],
                                    ),
                                  ),
                            ],
                          ),

                          // ---------------------------------------------------
                          // 3. Distributor Blue Dot + Status Pill (Green/Yellow/Red)
                          // ---------------------------------------------------
                          MarkerLayer(
                            markers: [
                              Marker(
                                point: _selectedPosition,
                                width: 165,
                                height: 96,
                                alignment: Alignment.center,
                                child: Column(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
                                      decoration: BoxDecoration(
                                        color: _checkingDistance ? const Color(0xFF1E293B) : stateColor,
                                        borderRadius: BorderRadius.circular(20),
                                        boxShadow: const [
                                          BoxShadow(color: Colors.black26, blurRadius: 6, offset: Offset(0, 2)),
                                        ],
                                      ),
                                      child: Text(
                                        _checkingDistance
                                            ? 'Checking GPS...'
                                            : (isGreen
                                                ? 'In Range (500m)'
                                                : (isYellow ? 'Nearby Partner' : 'Outside Range')),
                                        style: const TextStyle(
                                          fontSize: 11,
                                          fontWeight: FontWeight.w700,
                                          color: Colors.white,
                                        ),
                                      ),
                                    ),
                                    const SizedBox(height: 5),
                                    // Blue Dot for Distributor's Live Location
                                    const _PulsingRadarMarker(color: Color(0xFF2563EB)),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),

                      // Floating Address Pill at bottom of map (Split Mode)
                      if (!_isMapFullscreen)
                        Positioned(
                          left: 14,
                          right: 14,
                          bottom: 12,
                          child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(999),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                            boxShadow: const [
                              BoxShadow(color: Color(0x18000000), blurRadius: 12, offset: Offset(0, 4)),
                            ],
                          ),
                          child: Row(
                            children: [
                              Container(
                                width: 10,
                                height: 10,
                                decoration: BoxDecoration(
                                  shape: BoxShape.circle,
                                  color: _checkingDistance ? const Color(0xFF2563EB) : stateColor,
                                  border: Border.all(color: Colors.white, width: 1.5),
                                ),
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Text(
                                  _checkingDistance
                                      ? 'Fetching live location...'
                                      : (_clientAddress ??
                                          _checkResult?.currentLocationName ??
                                          '${_selectedPosition.latitude.toStringAsFixed(4)}, ${_selectedPosition.longitude.toStringAsFixed(4)}'),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    fontSize: 12.5,
                                    fontWeight: FontWeight.w500,
                                    color: Color(0xFF1E293B),
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),

                      // =======================================================
                      // CONTROLS OVERLAY: EXPAND & FULLSCREEN CONTROLS
                      // =======================================================
                      if (_isMapFullscreen) ...[
                        // Fullscreen Mode Top Bar (Clean white pills matching app UI)
                        Positioned(
                          top: 12,
                          left: 12,
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                            decoration: BoxDecoration(
                              color: Colors.white.withValues(alpha: 0.96),
                              borderRadius: BorderRadius.circular(10),
                              border: Border.all(color: const Color(0xFFE2E8F0)),
                              boxShadow: const [BoxShadow(color: Color(0x14000000), blurRadius: 8)],
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const Icon(Icons.map_outlined, size: 16, color: Color(0xFF2563EB)),
                                const SizedBox(width: 6),
                                Text(
                                  'TERRITORY: ${hubRadiusKm.toStringAsFixed(0)} KM COVERAGE',
                                  style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF1E293B), letterSpacing: 0.3),
                                ),
                              ],
                            ),
                          ),
                        ),
                        Positioned(
                          top: 12,
                          right: 12,
                          child: Material(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(10),
                            elevation: 3,
                            shadowColor: Colors.black26,
                            child: InkWell(
                              onTap: _toggleMapFullscreen,
                              borderRadius: BorderRadius.circular(10),
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                                decoration: BoxDecoration(
                                  borderRadius: BorderRadius.circular(10),
                                  border: Border.all(color: const Color(0xFFE2E8F0)),
                                ),
                                child: const Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Icon(Icons.fullscreen_exit_rounded, color: Color(0xFF334155), size: 16),
                                    SizedBox(width: 6),
                                    Text(
                                      'COLLAPSE',
                                      style: TextStyle(color: Color(0xFF1E293B), fontSize: 11.5, fontWeight: FontWeight.w600, letterSpacing: 0.4),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ),
                        ),

                        // Fullscreen Mode Bottom Bar (Address Pill + Action Button, no overlap)
                        Positioned(
                          bottom: 16,
                          left: 14,
                          right: 14,
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                                margin: const EdgeInsets.only(bottom: 10),
                                decoration: BoxDecoration(
                                  color: Colors.white.withValues(alpha: 0.96),
                                  borderRadius: BorderRadius.circular(999),
                                  border: Border.all(color: const Color(0xFFE2E8F0)),
                                  boxShadow: const [BoxShadow(color: Color(0x18000000), blurRadius: 12, offset: Offset(0, 4))],
                                ),
                                child: Row(
                                  children: [
                                    Container(
                                      width: 10,
                                      height: 10,
                                      decoration: BoxDecoration(
                                        shape: BoxShape.circle,
                                        color: _checkingDistance ? const Color(0xFF2563EB) : stateColor,
                                      ),
                                    ),
                                    const SizedBox(width: 10),
                                    Expanded(
                                      child: Text(
                                        _checkingDistance
                                            ? 'Fetching live location...'
                                            : (_clientAddress ??
                                                _checkResult?.currentLocationName ??
                                                '${_selectedPosition.latitude.toStringAsFixed(4)}, ${_selectedPosition.longitude.toStringAsFixed(4)}'),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(
                                          color: Color(0xFF1E293B),
                                          fontWeight: FontWeight.w500,
                                          fontSize: 12.5,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              if (!_checkingDistance)
                                SizedBox(
                                  width: double.infinity,
                                  height: 50,
                                  child: ElevatedButton(
                                    onPressed: canContinue ? _onContinueVisit : () => Navigator.of(context).pop(),
                                    style: ElevatedButton.styleFrom(
                                      backgroundColor: const Color(0xFFDC2626),
                                      foregroundColor: Colors.white,
                                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                                      elevation: 3,
                                    ),
                                    child: Row(
                                      mainAxisAlignment: MainAxisAlignment.center,
                                      children: [
                                        if (!canContinue) ...[
                                          const Icon(Icons.arrow_back_rounded, size: 19),
                                          const SizedBox(width: 8),
                                        ],
                                        Text(
                                          canContinue ? 'CONTINUE VISIT' : 'BACK',
                                          style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, letterSpacing: 0.6),
                                        ),
                                        if (canContinue) ...[
                                          const SizedBox(width: 8),
                                          const Icon(Icons.arrow_forward_rounded, size: 19),
                                        ],
                                      ],
                                    ),
                                  ),
                                ),
                            ],
                          ),
                        ),
                      ] else ...[
                        // Normal Split Mode: Simple Normal Expand Button (above address pill)
                        Positioned(
                          bottom: 64,
                          right: 12,
                          child: Material(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(10),
                            elevation: 3,
                            shadowColor: Colors.black26,
                            child: InkWell(
                              onTap: _toggleMapFullscreen,
                              borderRadius: BorderRadius.circular(10),
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                                decoration: BoxDecoration(
                                  borderRadius: BorderRadius.circular(10),
                                  border: Border.all(color: const Color(0xFFE2E8F0)),
                                ),
                                child: const Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Icon(Icons.open_in_full_rounded, color: Color(0xFF334155), size: 15),
                                    SizedBox(width: 6),
                                    Text(
                                      'Expand',
                                      style: TextStyle(
                                        color: Color(0xFF1E293B),
                                        fontSize: 12,
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ),
                        ),
                      ],

                      // Checking spinner badge
                      if (_checkingDistance)
                        Positioned(
                          bottom: 10,
                          left: 60,
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                            decoration: BoxDecoration(
                              color: const Color(0xFF0F172A).withValues(alpha: 0.85),
                              borderRadius: BorderRadius.circular(20),
                            ),
                            child: const Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                SizedBox(
                                  width: 12,
                                  height: 12,
                                  child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                                ),
                                SizedBox(width: 8),
                                Text(
                                  'Verifying live radius...',
                                  style: TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w700),
                                ),
                              ],
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
              ),

            // =================================================================
            // Lower Half: Rapido-Style Bottom Sheet (Loader / Status & Action)
            // (Hidden in full screen map view)
            // =================================================================
            if (!_isMapFullscreen)
              Expanded(
                flex: 54,
                child: Container(
                  width: double.infinity,
                  decoration: const BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
                    boxShadow: [
                      BoxShadow(color: Color(0x14000000), blurRadius: 16, offset: Offset(0, -4)),
                    ],
                  ),
                  child: Column(
                    children: [
                      // Bottom Sheet Drag Handle
                      Center(
                        child: Container(
                          margin: const EdgeInsets.only(top: 10, bottom: 6),
                          width: 40,
                          height: 4,
                          decoration: BoxDecoration(
                            color: const Color(0xFFCBD5E1),
                            borderRadius: BorderRadius.circular(2),
                          ),
                        ),
                      ),
                      Expanded(
                        child: _checkingDistance
                            ? const Center(
                                child: Padding(
                                  padding: EdgeInsets.all(24),
                                  child: Column(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      SizedBox(
                                        width: 34,
                                        height: 34,
                                        child: CircularProgressIndicator(
                                          strokeWidth: 3,
                                          color: Color(0xFF2563EB),
                                        ),
                                      ),
                                      SizedBox(height: 14),
                                      Text(
                                        'Fetching live location...',
                                        style: TextStyle(
                                          fontSize: 14.5,
                                          fontWeight: FontWeight.w600,
                                          color: Color(0xFF1E293B),
                                        ),
                                      ),
                                      SizedBox(height: 4),
                                      Text(
                                        'Checking 500m radius & territory access',
                                        style: TextStyle(
                                          fontSize: 12,
                                          color: Color(0xFF64748B),
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              )
                            : SingleChildScrollView(
                                physics: const BouncingScrollPhysics(),
                                padding: const EdgeInsets.fromLTRB(14, 4, 14, 12),
                                child: Column(
                                  children: [
                    // ---------------------------------------------------------
                    // Card 1: Main Status Card (Animated double concentric circle icon)
                    // ---------------------------------------------------------
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 16),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: stateBorderLight),
                        boxShadow: [
                          BoxShadow(
                            color: stateColor.withValues(alpha: 0.05),
                            blurRadius: 8,
                            offset: const Offset(0, 3),
                          ),
                        ],
                      ),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          // Animated concentric double circle icon matching reference image
                          _AnimatedStatusIcon(
                            stateColor: stateColor,
                            stateBgLight: stateBgLight,
                            icon: isGreen
                                ? Icons.check_rounded
                                : (isYellow ? Icons.priority_high_rounded : Icons.close_rounded),
                          ),
                          const SizedBox(height: 8),
                          Text(
                            isGreen
                                ? 'LOCATION ACCESS OKAY'
                                : (isYellow ? 'NEARBY PARTNER WITHIN 500M' : 'OUTSIDE ASSIGNED TERRITORY'),
                            textAlign: TextAlign.center,
                            style: TextStyle(
                              fontSize: 14.5,
                              fontWeight: FontWeight.w900,
                              letterSpacing: 0.6,
                              color: stateColor,
                            ),
                          ),
                          const SizedBox(height: 3),
                          Text(
                            isGreen
                                ? 'You are in the correct visit radius.\nYou are in proper location access.'
                                : (isYellow
                                    ? 'Nearby partner within ${_checkResult?.conflictDistanceM?.round() ?? 320}m (${_checkResult?.conflictShopName ?? 'Shop'}).\nYou may still continue for verification.'
                                    : 'This partner is not in your area.\nYou cannot record visits outside $territoryName.'),
                            textAlign: TextAlign.center,
                            style: const TextStyle(
                              fontSize: 11.5,
                              color: Color(0xFF64748B),
                              height: 1.3,
                            ),
                          ),
                        ],
                      ),
                    ),

                    const SizedBox(height: 8),

                    // ---------------------------------------------------------
                    // Card 2: Visit Radius Information (3 Columns)
                    // ---------------------------------------------------------
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                        boxShadow: const [
                          BoxShadow(color: Color(0x06000000), blurRadius: 6, offset: Offset(0, 2)),
                        ],
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'VISIT RADIUS INFORMATION',
                            style: TextStyle(
                              fontSize: 10.5,
                              fontWeight: FontWeight.w900,
                              letterSpacing: 0.7,
                              color: Color(0xFF0F172A),
                            ),
                          ),
                          const SizedBox(height: 9),
                          Row(
                            children: [
                              // Column 1: Allowed Radius
                              Expanded(
                                child: _RadiusMetricCol(
                                  icon: Icons.location_on_rounded,
                                  iconColor: const Color(0xFF16A34A),
                                  iconBg: const Color(0xFFDCFCE7),
                                  label: 'Allowed Radius',
                                  value: '${radiusM.toInt()} Meters',
                                  valueColor: const Color(0xFF16A34A),
                                ),
                              ),

                              // Column 2: Distance from Retailer
                              Expanded(
                                child: _RadiusMetricCol(
                                  icon: Icons.my_location_rounded,
                                  iconColor: const Color(0xFF16A34A),
                                  iconBg: const Color(0xFFDCFCE7),
                                  label: 'Distance from Partner',
                                  value: _checkResult?.conflictDistanceM != null
                                      ? '${_checkResult!.conflictDistanceM!.round()} Meters'
                                      : 'No Conflict',
                                  valueColor: isGreen ? const Color(0xFF16A34A) : const Color(0xFF0F172A),
                                ),
                              ),

                              // Column 3: Radius Status
                              Expanded(
                                child: _RadiusMetricCol(
                                  icon: Icons.info_outline_rounded,
                                  iconColor: isGreen ? const Color(0xFF16A34A) : stateColor,
                                  iconBg: isGreen ? const Color(0xFFDCFCE7) : stateBgLight,
                                  label: 'Radius Status',
                                  value: isGreen
                                      ? 'Within Range'
                                      : (isYellow ? 'Nearby Alert' : 'Out of Area'),
                                  valueColor: isGreen ? const Color(0xFF16A34A) : stateColor,
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),

                    const SizedBox(height: 8),

                    // ---------------------------------------------------------
                    // Card 3: Info Notice Banner
                    // ---------------------------------------------------------
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8.5),
                      decoration: BoxDecoration(
                        color: isRed
                            ? const Color(0xFFFEF2F2)
                            : (isYellow ? const Color(0xFFFEF3C7) : const Color(0xFFEFF6FF)),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: isRed
                              ? const Color(0xFFFECACA)
                              : (isYellow ? const Color(0xFFFDE68A) : const Color(0xFFDBEAFE)),
                        ),
                      ),
                      child: Row(
                        children: [
                          Icon(
                            isRed
                                ? Icons.error_outline_rounded
                                : (isYellow ? Icons.warning_amber_rounded : Icons.info_rounded),
                            color: isRed
                                ? const Color(0xFFDC2626)
                                : (isYellow ? const Color(0xFFD97706) : const Color(0xFF2563EB)),
                            size: 19,
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              isRed
                                  ? 'This partner is not in your area. Next step is disabled.'
                                  : (isYellow
                                      ? 'Another partner within 500m. Next visit step is allowed with yellow tag.'
                                      : 'This visit will be recorded successfully. Radius status is only for your information.'),
                              style: TextStyle(
                                fontSize: 11,
                                color: isRed
                                    ? const Color(0xFF991B1B)
                                    : (isYellow ? const Color(0xFF92400E) : const Color(0xFF1E40AF)),
                                height: 1.3,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),

                    const SizedBox(height: 9),

                    // ---------------------------------------------------------
                    // Bottom Action Button: CONTINUE VISIT (Green & Yellow)
                    // When RED: Button is disabled / hidden per user instruction!
                    // ---------------------------------------------------------
                    if (canContinue)
                      SizedBox(
                        width: double.infinity,
                        height: 50,
                        child: ElevatedButton(
                          onPressed: _onContinueVisit,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFFDC2626), // Primary red brand color
                            foregroundColor: Colors.white,
                            elevation: 2,
                            shadowColor: const Color(0xFFDC2626).withValues(alpha: 0.35),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(14),
                            ),
                          ),
                          child: const Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Text(
                                'CONTINUE VISIT',
                                style: TextStyle(
                                  fontSize: 14.5,
                                  fontWeight: FontWeight.w900,
                                  letterSpacing: 0.8,
                                ),
                              ),
                              SizedBox(width: 10),
                              Icon(Icons.arrow_forward_rounded, size: 20),
                            ],
                          ),
                        ),
                      )
                    else
                      SizedBox(
                        width: double.infinity,
                        height: 50,
                        child: ElevatedButton(
                          onPressed: () => Navigator.of(context).pop(),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFFDC2626),
                            foregroundColor: Colors.white,
                            elevation: 2,
                            shadowColor: const Color(0xFFDC2626).withValues(alpha: 0.35),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(14),
                            ),
                          ),
                          child: const Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(Icons.arrow_back_rounded, size: 20),
                              SizedBox(width: 8),
                              Text(
                                'BACK',
                                style: TextStyle(
                                  fontSize: 14.5,
                                  fontWeight: FontWeight.w800,
                                  letterSpacing: 0.8,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                                  ],
                                ),
                              ),
                      ),
                    ],
                  ),
                ),
              ),
          ],
        ),
      ),
    ),
          ],
        ),
            if (_isFetchingGps || _gpsIssueStatus != null) _buildGpsGateOverlay(),
          ],
        ),
      ),
    );
  }

  Widget _buildGpsGateOverlay() {
    final isLoading = _isFetchingGps;
    final status = _gpsIssueStatus;

    String title = 'Fetching Current Location';
    String subtitle = 'Please wait while we lock your live GPS coordinates...';
    IconData icon = Icons.my_location_rounded;
    Color accentColor = const Color(0xFF2563EB);
    String primaryLabel = 'Turn On GPS';
    Future<void> Function()? primaryAction;

    if (!isLoading && status != null) {
      accentColor = const Color(0xFFDC2626);
      switch (status) {
        case GpsSyncStatus.serviceDisabled:
          title = 'GPS is Turned Off';
          subtitle = 'Please turn on your device GPS / Location Services to continue your visit.';
          icon = Icons.location_off_rounded;
          primaryLabel = 'Turn On GPS';
          primaryAction = () async {
            await Geolocator.openLocationSettings();
            if (mounted) await _fetchInitialGps();
          };
          break;
        case GpsSyncStatus.permissionDeniedForever:
          title = 'Location Permission Blocked';
          subtitle = 'Location permission is permanently denied. Please enable it in App Settings.';
          icon = Icons.settings_outlined;
          primaryLabel = 'Open App Settings';
          primaryAction = () async {
            await Geolocator.openAppSettings();
            if (mounted) await _fetchInitialGps();
          };
          break;
        case GpsSyncStatus.permissionDenied:
          title = 'Location Permission Required';
          subtitle = 'Please allow location access so we can verify your visit area.';
          icon = Icons.location_searching_rounded;
          primaryLabel = 'Allow Location';
          primaryAction = _fetchInitialGps;
          break;
        case GpsSyncStatus.failed:
        case GpsSyncStatus.success:
          title = 'Unable to Fetch Location';
          subtitle = 'Could not get a GPS fix right now. Ensure GPS is on and try again.';
          icon = Icons.gps_off_rounded;
          primaryLabel = 'Turn On GPS';
          primaryAction = () async {
            await Geolocator.openLocationSettings();
            if (mounted) await _fetchInitialGps();
          };
          break;
      }
    }

    return Positioned.fill(
      child: Container(
        color: const Color(0xFFF8FAFC).withValues(alpha: 0.96),
        child: SafeArea(
          child: Center(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 24),
              child: Container(
                width: double.infinity,
                constraints: const BoxConstraints(maxWidth: 380),
                padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 28),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(24),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.06),
                      blurRadius: 24,
                      offset: const Offset(0, 10),
                    ),
                  ],
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Container(
                      width: 72,
                      height: 72,
                      decoration: BoxDecoration(
                        color: accentColor.withValues(alpha: 0.1),
                        shape: BoxShape.circle,
                      ),
                      child: Stack(
                        alignment: Alignment.center,
                        children: [
                          if (isLoading)
                            SizedBox(
                              width: 72,
                              height: 72,
                              child: CircularProgressIndicator(
                                strokeWidth: 3,
                                color: accentColor,
                              ),
                            ),
                          Icon(icon, size: 32, color: accentColor),
                        ],
                      ),
                    ),
                    const SizedBox(height: 20),
                    Text(
                      title,
                      textAlign: TextAlign.center,
                      style: const TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.w800,
                        color: Color(0xFF0F172A),
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      subtitle,
                      textAlign: TextAlign.center,
                      style: const TextStyle(
                        fontSize: 13,
                        color: Color(0xFF64748B),
                        height: 1.45,
                      ),
                    ),
                    if (!isLoading) ...[
                      const SizedBox(height: 22),
                      SizedBox(
                        width: double.infinity,
                        height: 48,
                        child: ElevatedButton.icon(
                          onPressed: primaryAction,
                          icon: Icon(
                            status == GpsSyncStatus.permissionDeniedForever
                                ? Icons.settings_rounded
                                : Icons.gps_fixed_rounded,
                            size: 18,
                          ),
                          label: Text(
                            primaryLabel,
                            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
                          ),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF1E3A8A),
                            foregroundColor: Colors.white,
                            elevation: 0,
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                        ),
                      ),
                      const SizedBox(height: 10),
                      SizedBox(
                        width: double.infinity,
                        height: 44,
                        child: OutlinedButton.icon(
                          onPressed: _fetchInitialGps,
                          icon: const Icon(Icons.refresh_rounded, size: 18),
                          label: const Text(
                            'Retry Location',
                            style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700),
                          ),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: const Color(0xFF1E293B),
                            side: const BorderSide(color: Color(0xFFCBD5E1)),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                        ),
                      ),
                    ],
                    const SizedBox(height: 12),
                    TextButton(
                      onPressed: () => Navigator.of(context).pop(),
                      child: const Text(
                        'Go Back',
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                          color: Color(0xFF64748B),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _RadiusMetricCol extends StatelessWidget {
  final IconData icon;
  final Color iconColor;
  final Color iconBg;
  final String label;
  final String value;
  final Color? valueColor;

  const _RadiusMetricCol({
    required this.icon,
    required this.iconColor,
    required this.iconBg,
    required this.label,
    required this.value,
    this.valueColor,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Container(
          width: 34,
          height: 34,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            color: iconBg,
          ),
          child: Icon(icon, color: iconColor, size: 17),
        ),
        const SizedBox(height: 5),
        Text(
          label,
          textAlign: TextAlign.center,
          style: const TextStyle(
            fontSize: 9.5,
            color: Color(0xFF64748B),
            fontWeight: FontWeight.w500,
            height: 1.2,
          ),
        ),
        const SizedBox(height: 2),
        Text(
          value,
          textAlign: TextAlign.center,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w800,
            color: valueColor ?? const Color(0xFF0F172A),
          ),
        ),
      ],
    );
  }
}

class _AnimatedStatusIcon extends StatefulWidget {
  final Color stateColor;
  final Color stateBgLight;
  final IconData icon;

  const _AnimatedStatusIcon({
    required this.stateColor,
    required this.stateBgLight,
    required this.icon,
  });

  @override
  State<_AnimatedStatusIcon> createState() => _AnimatedStatusIconState();
}

class _AnimatedStatusIconState extends State<_AnimatedStatusIcon> with SingleTickerProviderStateMixin {
  late final AnimationController _controller;
  late final Animation<double> _pulseScale;
  late final Animation<double> _pulseOpacity;
  late final Animation<double> _iconScale;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1600),
    );
    if (!Platform.environment.containsKey('FLUTTER_TEST')) {
      _controller.repeat(reverse: true);
    } else {
      _controller.value = 0.5;
    }

    _pulseScale = Tween<double>(begin: 0.96, end: 1.16).animate(
      CurvedAnimation(parent: _controller, curve: Curves.easeInOut),
    );
    _pulseOpacity = Tween<double>(begin: 0.95, end: 0.45).animate(
      CurvedAnimation(parent: _controller, curve: Curves.easeInOut),
    );
    _iconScale = Tween<double>(begin: 0.96, end: 1.06).animate(
      CurvedAnimation(parent: _controller, curve: Curves.easeInOut),
    );
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    if (widget.icon == Icons.check_rounded) {
      return const AnimatedCheckmarkBadge(size: 46);
    } else if (widget.icon == Icons.priority_high_rounded) {
      return const AnimatedClockBadge(size: 46);
    } else {
      return const AnimatedCrossBadge(size: 46);
    }
  }
}

class _PulsingRadarMarker extends StatefulWidget {
  final Color color;

  const _PulsingRadarMarker({required this.color});

  @override
  State<_PulsingRadarMarker> createState() => _PulsingRadarMarkerState();
}

class _PulsingRadarMarkerState extends State<_PulsingRadarMarker> with SingleTickerProviderStateMixin {
  late AnimationController _animController;
  late Animation<double> _scaleAnimation;
  late Animation<double> _opacityAnimation;

  @override
  void initState() {
    super.initState();
    _animController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1200),
    );
    if (!Platform.environment.containsKey('FLUTTER_TEST')) {
      _animController.repeat();
    } else {
      _animController.value = 0.5;
    }

    _scaleAnimation = Tween<double>(begin: 0.85, end: 2.6).animate(
      CurvedAnimation(parent: _animController, curve: Curves.easeOutQuad),
    );
    _opacityAnimation = Tween<double>(begin: 0.95, end: 0.0).animate(
      CurvedAnimation(parent: _animController, curve: Curves.easeOutQuad),
    );
  }

  @override
  void dispose() {
    _animController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _animController,
      builder: (context, child) {
        return SizedBox(
          width: 36,
          height: 36,
          child: Stack(
            alignment: Alignment.center,
            children: [
              // Blinking / pulsing outer radar wave
              Transform.scale(
                scale: _scaleAnimation.value,
                child: Container(
                  width: 20,
                  height: 20,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: widget.color.withValues(alpha: _opacityAnimation.value * 0.40),
                    border: Border.all(
                      color: widget.color.withValues(alpha: _opacityAnimation.value),
                      width: 1.5,
                    ),
                  ),
                ),
              ),
              // Glowing solid inner core dot
              Container(
                width: 22,
                height: 22,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: Colors.white,
                  border: Border.all(color: widget.color, width: 3.5),
                  boxShadow: [
                    BoxShadow(
                      color: widget.color.withValues(alpha: 0.45),
                      blurRadius: 8,
                      spreadRadius: 2,
                    ),
                  ],
                ),
                child: Center(
                  child: Container(
                    width: 8,
                    height: 8,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      color: widget.color,
                    ),
                  ),
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}

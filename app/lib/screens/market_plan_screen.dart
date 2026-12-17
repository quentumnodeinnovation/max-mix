import 'dart:async';
import 'dart:convert';
import 'dart:math' as math;
import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:geolocator/geolocator.dart';
import 'package:http/http.dart' as http;
import 'package:latlong2/latlong.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart';
import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';

class MarketPlanStop {
  final String id;
  final int? agentId;
  final String shopName;
  final String ownerName;
  final double latitude;
  final double longitude;
  final String? address;
  final int? customHour;
  final int? customMinute;

  const MarketPlanStop({
    required this.id,
    this.agentId,
    required this.shopName,
    required this.ownerName,
    required this.latitude,
    required this.longitude,
    this.address,
    this.customHour,
    this.customMinute,
  });

  LatLng get latLng => LatLng(latitude, longitude);

  TimeOfDay? get customTime =>
      (customHour != null && customMinute != null)
          ? TimeOfDay(hour: customHour!, minute: customMinute!)
          : null;

  MarketPlanStop copyWith({int? customHour, int? customMinute}) {
    return MarketPlanStop(
      id: id,
      agentId: agentId,
      shopName: shopName,
      ownerName: ownerName,
      latitude: latitude,
      longitude: longitude,
      address: address,
      customHour: customHour ?? this.customHour,
      customMinute: customMinute ?? this.customMinute,
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'agent_id': agentId,
        'shop_name': shopName,
        'owner_name': ownerName,
        'latitude': latitude,
        'longitude': longitude,
        'address': address,
        'custom_hour': customHour,
        'custom_minute': customMinute,
      };

  factory MarketPlanStop.fromJson(Map<String, dynamic> json) {
    return MarketPlanStop(
      id: (json['id'] ?? DateTime.now().millisecondsSinceEpoch.toString()).toString(),
      agentId: json['agent_id'] as int?,
      shopName: (json['shop_name'] ?? 'Stop').toString(),
      ownerName: (json['owner_name'] ?? 'Retailer').toString(),
      latitude: (json['latitude'] as num).toDouble(),
      longitude: (json['longitude'] as num).toDouble(),
      address: json['address'] as String?,
      customHour: (json['custom_hour'] as num?)?.toInt(),
      customMinute: (json['custom_minute'] as num?)?.toInt(),
    );
  }
}

class SavedMarketPlan {
  final String id;
  final String title;
  final String territoryName;
  final DateTime createdAt;
  final int startHour;
  final int startMinute;
  final double totalDistanceKm;
  final int estimatedMinutes;
  final String status; // 'planned', 'active', 'completed'
  final List<MarketPlanStop> stops;

  const SavedMarketPlan({
    required this.id,
    required this.title,
    required this.territoryName,
    required this.createdAt,
    required this.startHour,
    required this.startMinute,
    required this.totalDistanceKm,
    required this.estimatedMinutes,
    required this.status,
    required this.stops,
  });

  SavedMarketPlan copyWith({String? status, String? title, List<MarketPlanStop>? stops}) {
    return SavedMarketPlan(
      id: id,
      title: title ?? this.title,
      territoryName: territoryName,
      createdAt: createdAt,
      startHour: startHour,
      startMinute: startMinute,
      totalDistanceKm: totalDistanceKm,
      estimatedMinutes: estimatedMinutes,
      status: status ?? this.status,
      stops: stops ?? this.stops,
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'title': title,
        'territory_name': territoryName,
        'created_at': createdAt.toIso8601String(),
        'start_hour': startHour,
        'start_minute': startMinute,
        'total_distance_km': totalDistanceKm,
        'estimated_minutes': estimatedMinutes,
        'status': status,
        'stops': stops.map((s) => s.toJson()).toList(),
      };

  factory SavedMarketPlan.fromJson(Map<String, dynamic> json) {
    return SavedMarketPlan(
      id: (json['id'] ?? '').toString(),
      title: (json['title'] ?? 'Market Plan').toString(),
      territoryName: (json['territory_name'] ?? 'Assigned Territory').toString(),
      createdAt: DateTime.tryParse((json['created_at'] ?? '').toString()) ?? DateTime.now(),
      startHour: (json['start_hour'] as num?)?.toInt() ?? 9,
      startMinute: (json['start_minute'] as num?)?.toInt() ?? 0,
      totalDistanceKm: (json['total_distance_km'] as num?)?.toDouble() ?? 0,
      estimatedMinutes: (json['estimated_minutes'] as num?)?.toInt() ?? 0,
      status: (json['status'] ?? 'planned').toString(),
      stops: (json['stops'] as List? ?? [])
          .whereType<Map<String, dynamic>>()
          .map(MarketPlanStop.fromJson)
          .toList(),
    );
  }
}

class MarketPlanScreen extends StatefulWidget {
  final VoidCallback? onStartVisit;

  const MarketPlanScreen({super.key, this.onStartVisit});

  @override
  State<MarketPlanScreen> createState() => _MarketPlanScreenState();
}

class _MarketPlanScreenState extends State<MarketPlanScreen> {
  static const String _prefsKey = 'saved_market_plans_v1';

  final MapController _mapController = MapController();
  final TextEditingController _mapSearchController = TextEditingController();
  final TextEditingController _plansSearchController = TextEditingController();

  int _activeTab = 0; // 0 = Create Market Plan, 1 = View Market Plan
  bool _showHowItWorks = false;
  bool _showAreaPartnersOnMap = false;
  bool _isMapExpanded = false;
  double _sheetExtent = 0.42;
  String _mapSearchQuery = '';
  Timer? _placeSearchDebounce;
  bool _searchingPlaces = false;
  List<_MapPlaceResult> _placeResults = [];
  LatLng? _searchedFocusPin;
  String? _searchedFocusLabel;
  String _plansSearchQuery = '';
  String _plansStatusFilter = 'all';

  TimeOfDay _startTime = const TimeOfDay(hour: 9, minute: 0);
  LatLng _startLocation = const LatLng(26.9124, 75.7873);
  double _currentZoom = 13.5;

  final List<MarketPlanStop> _stops = [];
  List<SavedMarketPlan> _savedPlans = [];
  bool _loadingPlans = true;
  String? _editingPlanId;

  @override
  void initState() {
    super.initState();
    _initLocationAndTerritory();
    _loadSavedPlans();
  }

  @override
  void dispose() {
    _placeSearchDebounce?.cancel();
    _mapSearchController.dispose();
    _plansSearchController.dispose();
    super.dispose();
  }

  Future<void> _initLocationAndTerritory() async {
    final provider = context.read<DistributorProvider>();
    final user = provider.user;
    final polygon = _resolveTerritoryPolygon(provider);

    if (user?.latitude != null && user?.longitude != null) {
      _startLocation = LatLng(user!.latitude!, user.longitude!);
    } else if (polygon.isNotEmpty) {
      final avgLat = polygon.map((p) => p.latitude).reduce((a, b) => a + b) / polygon.length;
      final avgLng = polygon.map((p) => p.longitude).reduce((a, b) => a + b) / polygon.length;
      _startLocation = LatLng(avgLat, avgLng);
    }

    // Fit territory immediately so map opens directly on the distributor's area
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) _fitTerritoryCamera();
    });

    try {
      final serviceEnabled = await Geolocator.isLocationServiceEnabled();
      if (serviceEnabled) {
        var permission = await Geolocator.checkPermission();
        if (permission == LocationPermission.denied) {
          permission = await Geolocator.requestPermission();
        }
        if (permission == LocationPermission.always || permission == LocationPermission.whileInUse) {
          final pos = await Geolocator.getCurrentPosition(
            locationSettings: const LocationSettings(accuracy: LocationAccuracy.medium),
          ).timeout(const Duration(seconds: 4));
          final gpsLatLng = LatLng(pos.latitude, pos.longitude);
          // Only override hub start location if GPS is actually inside the distributor's assigned area
          if (mounted && _isInsideTerritory(gpsLatLng, provider)) {
            setState(() {
              _startLocation = gpsLatLng;
            });
          }
        }
      }
    } catch (_) {
      // Keep distributor hub fallback
    }
  }

  Future<void> _loadSavedPlans() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final raw = prefs.getString(_prefsKey);
      if (raw != null && raw.isNotEmpty) {
        final decoded = jsonDecode(raw);
        if (decoded is List) {
          final loaded = decoded
              .whereType<Map<String, dynamic>>()
              .map(SavedMarketPlan.fromJson)
              .toList()
            ..sort((a, b) => b.createdAt.compareTo(a.createdAt));
          if (mounted) {
            setState(() {
              _savedPlans = loaded;
              _loadingPlans = false;
            });
            return;
          }
        }
      }
    } catch (_) {}
    if (mounted) {
      setState(() => _loadingPlans = false);
    }
  }

  Future<void> _persistSavedPlans() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final encoded = jsonEncode(_savedPlans.map((p) => p.toJson()).toList());
      await prefs.setString(_prefsKey, encoded);
    } catch (_) {}
  }

  List<LatLng> _resolveTerritoryPolygon(DistributorProvider provider) {
    final raw = provider.user?.coveragePolygon;
    if (raw == null || raw.length < 3) return const [];
    final pts = <LatLng>[];
    for (final pt in raw) {
      if (pt is Map) {
        final lat = double.tryParse((pt['lat'] ?? pt['latitude'] ?? '').toString());
        final lng = double.tryParse((pt['lng'] ?? pt['longitude'] ?? '').toString());
        if (lat != null && lng != null) {
          pts.add(LatLng(lat, lng));
        }
      }
    }
    return pts;
  }

  bool _isInsideTerritory(LatLng pos, DistributorProvider provider) {
    final polygon = _resolveTerritoryPolygon(provider);
    if (polygon.length >= 3) {
      bool inside = false;
      for (int i = 0, j = polygon.length - 1; i < polygon.length; j = i++) {
        final xi = polygon[i].latitude;
        final yi = polygon[i].longitude;
        final xj = polygon[j].latitude;
        final yj = polygon[j].longitude;
        final intersect = ((yi > pos.longitude) != (yj > pos.longitude)) &&
            (pos.latitude < (xj - xi) * (pos.longitude - yi) / ((yj - yi) == 0 ? 1e-12 : (yj - yi)) + xi);
        if (intersect) inside = !inside;
      }
      return inside;
    }

    final user = provider.user;
    if (user?.latitude != null && user?.longitude != null) {
      final radiusMeters = (user!.radiusKm ?? 15.0) * 1000.0;
      final dist = const Distance().as(
        LengthUnit.Meter,
        LatLng(user.latitude!, user.longitude!),
        pos,
      );
      return dist <= radiusMeters;
    }
    return true;
  }

  List<AgentModel> _areaPartners(DistributorProvider provider) {
    return provider.agents.where((a) {
      if (a.latitude == 0 || a.longitude == 0) return false;
      return a.isWithinGeofence || _isInsideTerritory(LatLng(a.latitude, a.longitude), provider);
    }).toList();
  }

  void _fitTerritoryCamera() {
    final provider = context.read<DistributorProvider>();
    final polygon = _resolveTerritoryPolygon(provider);
    final pts = <LatLng>[...polygon];
    for (final stop in _stops) {
      pts.add(stop.latLng);
    }
    if (pts.isEmpty) {
      final user = provider.user;
      final center = (user?.latitude != null && user?.longitude != null)
          ? LatLng(user!.latitude!, user.longitude!)
          : _startLocation;
      _mapController.move(center, 11.2);
      return;
    }
    if (polygon.isEmpty) {
      pts.add(_startLocation);
    }
    if (pts.length == 1) {
      _mapController.move(pts.first, 12.5);
      return;
    }
    try {
      final bounds = LatLngBounds.fromPoints(pts);
      _mapController.fitCamera(
        CameraFit.bounds(
          bounds: bounds,
          padding: const EdgeInsets.fromLTRB(36, 60, 36, 220),
        ),
      );
    } catch (_) {}
  }

  double _segmentDistanceKm(LatLng a, LatLng b) {
    final meters = const Distance().as(LengthUnit.Meter, a, b);
    return meters / 1000.0;
  }

  List<double> _segmentDistancesKm() {
    final dists = <double>[];
    LatLng? prev;
    for (final stop in _stops) {
      dists.add(prev == null ? 0.0 : _segmentDistanceKm(prev, stop.latLng));
      prev = stop.latLng;
    }
    return dists;
  }

  double get _totalDistanceKm {
    return _segmentDistancesKm().fold<double>(0.0, (sum, d) => sum + d);
  }

  /// Travel (~25 km/h city speed) + ~15 min stop time per shop
  int get _estimatedTotalMinutes {
    if (_stops.isEmpty) return 0;
    final travelMinutes = (_totalDistanceKm / 24.0 * 60).round();
    final visitMinutes = _stops.length * 15;
    return math.max(10, travelMinutes + visitMinutes);
  }

  List<TimeOfDay> _computeEtas() {
    final etas = <TimeOfDay>[];
    int totalMins = _startTime.hour * 60 + _startTime.minute;
    LatLng? prev;
    for (int i = 0; i < _stops.length; i++) {
      final stop = _stops[i];
      if (stop.customTime != null) {
        final ct = stop.customTime!;
        totalMins = ct.hour * 60 + ct.minute;
        etas.add(ct);
      } else {
        final km = prev == null ? 0.0 : _segmentDistanceKm(prev, stop.latLng);
        final legTravel = prev == null ? 0 : math.max(5, (km / 24.0 * 60).round());
        totalMins += legTravel + (i > 0 ? 15 : 0);
        final h = (totalMins ~/ 60) % 24;
        final m = totalMins % 60;
        etas.add(TimeOfDay(hour: h, minute: m));
      }
      prev = stop.latLng;
    }
    return etas;
  }

  Future<void> _pickStopTime(int index, TimeOfDay currentEta) async {
    final picked = await showTimePicker(
      context: context,
      initialTime: _stops[index].customTime ?? currentEta,
    );
    if (picked != null && mounted) {
      setState(() {
        _stops[index] = _stops[index].copyWith(
          customHour: picked.hour,
          customMinute: picked.minute,
        );
      });
    }
  }

  String _formatTimeOfDay(TimeOfDay t) {
    final hour12 = t.hourOfPeriod == 0 ? 12 : t.hourOfPeriod;
    final min = t.minute.toString().padLeft(2, '0');
    final period = t.period == DayPeriod.am ? 'AM' : 'PM';
    return '${hour12.toString().padLeft(2, '0')}:$min $period';
  }

  String _formatDuration(int minutes) {
    if (minutes <= 0) return '0m';
    final h = minutes ~/ 60;
    final m = minutes % 60;
    if (h == 0) return '${m}m';
    if (m == 0) return '${h}h';
    return '${h}h ${m}m';
  }

  void _onMapSearchChanged(String val, DistributorProvider provider) {
    setState(() => _mapSearchQuery = val);
    _placeSearchDebounce?.cancel();

    final trimmed = val.trim();
    if (trimmed.length < 3) {
      setState(() {
        _searchingPlaces = false;
        _placeResults = [];
      });
      return;
    }

    setState(() => _searchingPlaces = true);
    _placeSearchDebounce = Timer(const Duration(milliseconds: 350), () async {
      await _fetchMapPlaces(trimmed, provider);
    });
  }

  Future<void> _fetchMapPlaces(String query, DistributorProvider provider) async {
    final results = <_MapPlaceResult>[];
    final center = _startLocation;

    // 1. Primary: Backend Google Places API (New) + Registered DB Shops
    try {
      final apiPlaces = await provider.api.searchPlaces(
        query,
        lat: center.latitude,
        lng: center.longitude,
      );
      if (!mounted || _mapSearchQuery.trim() != query) return;
      for (final item in apiPlaces) {
        final lat = (item['latitude'] as num?)?.toDouble() ?? double.tryParse((item['latitude'] ?? '').toString());
        final lng = (item['longitude'] as num?)?.toDouble() ?? double.tryParse((item['longitude'] ?? '').toString());
        if (lat != null && lng != null) {
          final pos = LatLng(lat, lng);
          final name = (item['name'] ?? query).toString().trim();
          final addr = (item['address'] ?? item['type'] ?? '').toString().trim();
          results.add(
            _MapPlaceResult(
              name: name.isEmpty ? query : name,
              displayName: addr.isEmpty ? name : addr,
              latLng: pos,
              isInsideArea: _isInsideTerritory(pos, provider),
            ),
          );
        }
      }
    } catch (_) {}

    // 2. Fallback: Photon (fast partial-word map area & POI autocomplete biased to user's area)
    if (results.isEmpty) {
      try {
        final photonUri = Uri.parse(
          'https://photon.komoot.io/api/?q=${Uri.encodeQueryComponent(query)}&lat=${center.latitude}&lon=${center.longitude}&limit=6',
        );
        final res = await http.get(photonUri, headers: {'User-Agent': 'RedyonMaxMixApp/1.0'}).timeout(const Duration(seconds: 5));
        if (!mounted || _mapSearchQuery.trim() != query) return;
        if (res.statusCode == 200) {
          final decoded = jsonDecode(res.body);
          if (decoded is Map && decoded['features'] is List) {
            for (final feat in (decoded['features'] as List)) {
              if (feat is Map) {
                final geom = feat['geometry'];
                final props = feat['properties'];
                if (geom is Map && geom['coordinates'] is List && (geom['coordinates'] as List).length >= 2 && props is Map) {
                  final coords = geom['coordinates'] as List;
                  final lng = (coords[0] as num?)?.toDouble();
                  final lat = (coords[1] as num?)?.toDouble();
                  if (lat != null && lng != null) {
                    final pos = LatLng(lat, lng);
                    final name = (props['name'] ?? props['street'] ?? props['city'] ?? query).toString().trim();
                    final parts = <String>[
                      if ((props['street'] ?? '').toString().trim().isNotEmpty && props['street'] != name)
                        props['street'].toString().trim(),
                      if ((props['city'] ?? '').toString().trim().isNotEmpty) props['city'].toString().trim(),
                      if ((props['state'] ?? '').toString().trim().isNotEmpty) props['state'].toString().trim(),
                    ];
                    final display = parts.isEmpty ? name : '$name, ${parts.join(', ')}';
                    results.add(
                      _MapPlaceResult(
                        name: name.isEmpty ? query : name,
                        displayName: display,
                        latLng: pos,
                        isInsideArea: _isInsideTerritory(pos, provider),
                      ),
                    );
                  }
                }
              }
            }
          }
        }
      } catch (_) {}
    }

    // 3. Fallback: Nominatim if Photon returned no results
    if (results.isEmpty) {
      try {
        final viewbox =
            '${center.longitude - 0.6},${center.latitude + 0.6},${center.longitude + 0.6},${center.latitude - 0.6}';
        final uri = Uri.parse(
          'https://nominatim.openstreetmap.org/search?format=jsonv2&q=${Uri.encodeQueryComponent(query)}&limit=6&countrycodes=in&addressdetails=1&viewbox=$viewbox&bounded=0',
        );
        final res = await http.get(uri, headers: {'User-Agent': 'RedyonMaxMixApp/1.0'}).timeout(const Duration(seconds: 6));
        if (!mounted || _mapSearchQuery.trim() != query) return;
        if (res.statusCode == 200) {
          final decoded = jsonDecode(res.body);
          if (decoded is List) {
            for (final item in decoded) {
              if (item is Map) {
                final lat = double.tryParse((item['lat'] ?? '').toString());
                final lng = double.tryParse((item['lon'] ?? '').toString());
                if (lat != null && lng != null) {
                  final pos = LatLng(lat, lng);
                  final display = (item['display_name'] ?? query).toString();
                  final shortName = (item['name'] ?? '').toString().trim().isNotEmpty
                      ? item['name'].toString().trim()
                      : display.split(',').first.trim();
                  results.add(
                    _MapPlaceResult(
                      name: shortName,
                      displayName: display,
                      latLng: pos,
                      isInsideArea: _isInsideTerritory(pos, provider),
                    ),
                  );
                }
              }
            }
          }
        }
      } catch (_) {}
    }

    if (!mounted || _mapSearchQuery.trim() != query) return;
    setState(() {
      _placeResults = results;
      _searchingPlaces = false;
    });
  }

  void _focusSearchedPlace(_MapPlaceResult place) {
    setState(() {
      _searchedFocusPin = place.latLng;
      _searchedFocusLabel = place.name;
      _mapSearchQuery = '';
      _mapSearchController.clear();
      _placeResults = [];
    });
    _mapController.move(place.latLng, 15.2);
    _showToast(
      place.isInsideArea
          ? 'Focused "${place.name}" on map — tap the purple pin to add as stop!'
          : 'Focused "${place.name}" (outside your assigned territory)',
    );
  }

  void _addSearchedPlaceStop(_MapPlaceResult place, DistributorProvider provider) {
    if (!place.isInsideArea) {
      final territory = provider.user?.territoryName ?? 'your assigned area';
      _showToast('Outside $territory! You can only add stops inside your territory.', isError: true);
      _focusSearchedPlace(place);
      return;
    }
    setState(() {
      _stops.add(
        MarketPlanStop(
          id: 'place_${DateTime.now().millisecondsSinceEpoch}',
          shopName: place.name,
          ownerName: place.displayName,
          latitude: place.latLng.latitude,
          longitude: place.latLng.longitude,
          address: place.displayName,
        ),
      );
      _searchedFocusPin = null;
      _searchedFocusLabel = null;
      _mapSearchQuery = '';
      _mapSearchController.clear();
      _placeResults = [];
    });
  }

  void _addPartnerStop(AgentModel agent) {
    final alreadyAdded = _stops.any((s) => s.agentId == agent.id);
    if (alreadyAdded) {
      _showToast('${agent.shopName} is already in your route.');
      return;
    }
    setState(() {
      _stops.add(
        MarketPlanStop(
          id: 'agent_${agent.id}_${DateTime.now().millisecondsSinceEpoch}',
          agentId: agent.id,
          shopName: agent.shopName,
          ownerName: agent.ownerName,
          latitude: agent.latitude,
          longitude: agent.longitude,
          address: agent.address,
        ),
      );
      _mapSearchQuery = '';
      _mapSearchController.clear();
      _placeResults = [];
    });
  }

  void _onMapTap(LatLng pos) {
    final provider = context.read<DistributorProvider>();
    if (!_isInsideTerritory(pos, provider)) {
      final territory = provider.user?.territoryName ?? 'your assigned area';
      _showToast('Outside $territory! Tap inside your territory boundary to add a stop.', isError: true);
      return;
    }

    // Check if near an area partner within 180m
    for (final agent in _areaPartners(provider)) {
      final d = const Distance().as(LengthUnit.Meter, pos, LatLng(agent.latitude, agent.longitude));
      if (d <= 180) {
        _addPartnerStop(agent);
        return;
      }
    }

    setState(() {
      final stopNum = _stops.length + 1;
      _stops.add(
        MarketPlanStop(
          id: 'custom_${DateTime.now().millisecondsSinceEpoch}',
          shopName: 'Market Stop #$stopNum',
          ownerName: '${pos.latitude.toStringAsFixed(4)}, ${pos.longitude.toStringAsFixed(4)}',
          latitude: pos.latitude,
          longitude: pos.longitude,
        ),
      );
    });
  }

  void _removeStop(int index) {
    if (index < 0 || index >= _stops.length) return;
    final removed = _stops[index];
    setState(() => _stops.removeAt(index));
    _showToast('Removed ${removed.shopName} from route');
  }

  void _optimizeRouteOrder() {
    if (_stops.length < 2) {
      _showToast('Add at least 2 stops to optimize route.');
      return;
    }
    final remaining = List<MarketPlanStop>.from(_stops);
    final ordered = <MarketPlanStop>[];
    LatLng current = _startLocation;
    while (remaining.isNotEmpty) {
      remaining.sort(
        (a, b) => _segmentDistanceKm(current, a.latLng).compareTo(_segmentDistanceKm(current, b.latLng)),
      );
      final nearest = remaining.removeAt(0);
      ordered.add(nearest);
      current = nearest.latLng;
    }
    setState(() {
      _stops
        ..clear()
        ..addAll(ordered);
    });
    _showToast('Route optimized by nearest distance!');
  }

  Future<void> _pickStartTime() async {
    final picked = await showTimePicker(context: context, initialTime: _startTime);
    if (picked != null && mounted) {
      setState(() => _startTime = picked);
    }
  }

  Future<void> _saveCurrentPlan({String status = 'planned'}) async {
    if (_stops.isEmpty) {
      _showToast('Please add at least 1 stop in your area first.', isError: true);
      return;
    }
    final provider = context.read<DistributorProvider>();
    final territory = provider.user?.territoryName ?? 'Assigned Territory';
    final now = DateTime.now();
    final defaultTitle = 'Market Plan • ${now.day}/${now.month} (${_stops.length} stops)';
    final controller = TextEditingController(text: defaultTitle);

    final confirmedTitle = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        title: Text(status == 'active' ? 'Start & Save Market Plan' : 'Save Market Plan'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Area: $territory • ${_stops.length} stops • ${_totalDistanceKm.toStringAsFixed(1)} km',
              style: const TextStyle(fontSize: 12.5, color: Color(0xFF64748B)),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: controller,
              decoration: InputDecoration(
                labelText: 'Plan Name',
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                isDense: true,
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(ctx).pop(controller.text.trim().isEmpty ? defaultTitle : controller.text.trim()),
            style: FilledButton.styleFrom(backgroundColor: const Color(0xFF1D4ED8)),
            child: Text(status == 'active' ? 'Start Route' : 'Save Plan'),
          ),
        ],
      ),
    );

    if (confirmedTitle == null || !mounted) return;

    final plan = SavedMarketPlan(
      id: _editingPlanId ?? 'plan_${now.millisecondsSinceEpoch}',
      title: confirmedTitle,
      territoryName: territory,
      createdAt: now,
      startHour: _startTime.hour,
      startMinute: _startTime.minute,
      totalDistanceKm: double.parse(_totalDistanceKm.toStringAsFixed(2)),
      estimatedMinutes: _estimatedTotalMinutes,
      status: status,
      stops: List<MarketPlanStop>.from(_stops),
    );

    setState(() {
      _savedPlans.removeWhere((p) => p.id == plan.id);
      _savedPlans.insert(0, plan);
      _editingPlanId = plan.id;
    });
    await _persistSavedPlans();

    if (!mounted) return;
    if (status == 'active') {
      _showRouteStartedSheet(plan);
    } else {
      _showToast('Market Plan saved! View it anytime in "View Plans".');
    }
  }

  void _showRouteStartedSheet(SavedMarketPlan plan) {
    final firstStop = plan.stops.first;
    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (ctx) => Padding(
        padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  width: 42,
                  height: 42,
                  decoration: BoxDecoration(
                    color: const Color(0xFFDCFCE7),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: const Icon(Icons.near_me_rounded, color: Color(0xFF16A34A)),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Market Route Active!',
                        style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                      ),
                      Text(
                        '${plan.title} • ${plan.stops.length} Stops (${plan.totalDistanceKm.toStringAsFixed(1)} km)',
                        style: const TextStyle(fontSize: 12.5, color: Color(0xFF64748B)),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: const Color(0xFFF8FAFC),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Row(
                children: [
                  const CircleAvatar(
                    radius: 14,
                    backgroundColor: Color(0xFF16A34A),
                    child: Text('1', style: TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w800)),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Next Stop: ${firstStop.shopName}', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5)),
                        Text(firstStop.ownerName, style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                      ],
                    ),
                  ),
                  TextButton.icon(
                    onPressed: () {
                      Navigator.of(ctx).pop();
                      _launchGoogleMapsStop(firstStop);
                    },
                    icon: const Icon(Icons.directions_rounded, size: 18),
                    label: const Text('Maps'),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton(
                    onPressed: () {
                      Navigator.of(ctx).pop();
                      setState(() => _activeTab = 1);
                    },
                    style: OutlinedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    child: const Text('View All Plans'),
                  ),
                ),
                const SizedBox(width: 10),
                if (widget.onStartVisit != null)
                  Expanded(
                    child: FilledButton(
                      onPressed: () {
                        Navigator.of(ctx).pop();
                        widget.onStartVisit!();
                      },
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFF1D4ED8),
                        padding: const EdgeInsets.symmetric(vertical: 12),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      child: const Text('Tap Your Visit'),
                    ),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _launchGoogleMapsStop(MarketPlanStop stop) async {
    final uri = Uri.parse(
      'https://www.google.com/maps/dir/?api=1&destination=${stop.latitude},${stop.longitude}',
    );
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  void _openAddStopSheet(DistributorProvider provider) {
    final partners = _areaPartners(provider);
    final queryCtrl = TextEditingController();
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (ctx) {
        return StatefulBuilder(
          builder: (ctx, setSheetState) {
            final q = queryCtrl.text.trim().toLowerCase();
            final filtered = partners.where((a) {
              if (q.isEmpty) return true;
              return a.shopName.toLowerCase().contains(q) ||
                  a.ownerName.toLowerCase().contains(q) ||
                  a.address.toLowerCase().contains(q);
            }).toList();

            return DraggableScrollableSheet(
              expand: false,
              initialChildSize: 0.65,
              minChildSize: 0.4,
              maxChildSize: 0.9,
              builder: (_, scrollCtrl) => Column(
                children: [
                  Center(
                    child: Container(
                      width: 40,
                      height: 4,
                      margin: const EdgeInsets.only(top: 10, bottom: 10),
                      decoration: BoxDecoration(
                        color: const Color(0xFFCBD5E1),
                        borderRadius: BorderRadius.circular(2),
                      ),
                    ),
                  ),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: Row(
                      children: [
                        const Icon(Icons.add_location_alt_rounded, color: Color(0xFF1D4ED8), size: 22),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text(
                                'Add Stop in Your Area',
                                style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                              ),
                              Text(
                                '${provider.user?.territoryName ?? 'Assigned Territory'} • ${partners.length} partners',
                                style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                              ),
                            ],
                          ),
                        ),
                        IconButton(
                          icon: const Icon(Icons.close_rounded),
                          onPressed: () => Navigator.of(ctx).pop(),
                        ),
                      ],
                    ),
                  ),
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 8, 16, 10),
                    child: TextField(
                      controller: queryCtrl,
                      onChanged: (_) => setSheetState(() {}),
                      decoration: InputDecoration(
                        hintText: 'Search shop or partner in your area...',
                        prefixIcon: const Icon(Icons.search_rounded, size: 20),
                        isDense: true,
                        filled: true,
                        fillColor: const Color(0xFFF8FAFC),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                        ),
                      ),
                    ),
                  ),
                  Expanded(
                    child: filtered.isEmpty
                        ? const Center(
                            child: Padding(
                              padding: EdgeInsets.all(24),
                              child: Text(
                                'No partners found in your territory.\nTip: You can also tap anywhere inside your blue territory boundary on the map to add a custom stop!',
                                textAlign: TextAlign.center,
                                style: TextStyle(color: Color(0xFF64748B), fontSize: 13),
                              ),
                            ),
                          )
                        : ListView.separated(
                            controller: scrollCtrl,
                            padding: const EdgeInsets.fromLTRB(16, 0, 16, 20),
                            itemCount: filtered.length,
                            separatorBuilder: (_, _) => const Divider(height: 1),
                            itemBuilder: (_, i) {
                              final agent = filtered[i];
                              final added = _stops.any((s) => s.agentId == agent.id);
                              final distKm = _segmentDistanceKm(
                                _startLocation,
                                LatLng(agent.latitude, agent.longitude),
                              );
                              return ListTile(
                                contentPadding: const EdgeInsets.symmetric(vertical: 4),
                                leading: CircleAvatar(
                                  backgroundColor: added ? const Color(0xFFDCFCE7) : const Color(0xFFEFF6FF),
                                  child: Icon(
                                    added ? Icons.check_rounded : Icons.storefront_rounded,
                                    color: added ? const Color(0xFF16A34A) : const Color(0xFF1D4ED8),
                                    size: 20,
                                  ),
                                ),
                                title: Text(
                                  agent.shopName,
                                  style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
                                ),
                                subtitle: Text(
                                  '${agent.ownerName} • ${distKm.toStringAsFixed(1)} km away',
                                  style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                                ),
                                trailing: added
                                    ? const Chip(
                                        label: Text('Added', style: TextStyle(fontSize: 11, color: Color(0xFF16A34A))),
                                        backgroundColor: Color(0xFFDCFCE7),
                                        side: BorderSide.none,
                                      )
                                    : FilledButton(
                                        onPressed: () {
                                          _addPartnerStop(agent);
                                          setSheetState(() {});
                                        },
                                        style: FilledButton.styleFrom(
                                          backgroundColor: const Color(0xFF1D4ED8),
                                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
                                          minimumSize: Size.zero,
                                        ),
                                        child: const Text('Add', style: TextStyle(fontSize: 12)),
                                      ),
                              );
                            },
                          ),
                  ),
                ],
              ),
            );
          },
        );
      },
    );
  }

  void _openPlanOnMap(SavedMarketPlan plan) {
    setState(() {
      _stops
        ..clear()
        ..addAll(plan.stops);
      _startTime = TimeOfDay(hour: plan.startHour, minute: plan.startMinute);
      _editingPlanId = plan.id;
      _activeTab = 0;
    });
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) _fitTerritoryCamera();
    });
  }

  Future<void> _updatePlanStatus(SavedMarketPlan plan, String newStatus) async {
    setState(() {
      final idx = _savedPlans.indexWhere((p) => p.id == plan.id);
      if (idx != -1) {
        _savedPlans[idx] = _savedPlans[idx].copyWith(status: newStatus);
      }
    });
    await _persistSavedPlans();
    _showToast('Plan marked as ${newStatus.toUpperCase()}');
  }

  Future<void> _deletePlan(SavedMarketPlan plan) async {
    setState(() {
      _savedPlans.removeWhere((p) => p.id == plan.id);
      if (_editingPlanId == plan.id) _editingPlanId = null;
    });
    await _persistSavedPlans();
    _showToast('Deleted ${plan.title}');
  }

  void _showToast(String message, {bool isError = false}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          content: Text(message),
          backgroundColor: isError ? const Color(0xFFDC2626) : const Color(0xFF0F172A),
          behavior: SnackBarBehavior.floating,
          duration: const Duration(seconds: 2),
        ),
      );
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();

    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          // Top Brand Bar (Matches See Your Visit / Partner Hub / App Shell)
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

          // Flush Market Plan Toolbar with Back Icon & Mode Switcher
          Container(
            width: double.infinity,
            padding: const EdgeInsets.fromLTRB(10, 6, 12, 12),
            decoration: const BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.vertical(bottom: Radius.circular(18)),
              border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0))),
            ),
            child: Column(
              children: [
                Row(
                  children: [
                    IconButton(
                      onPressed: () => Navigator.of(context).pop(),
                      icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Color(0xFF334155), size: 18),
                      padding: EdgeInsets.zero,
                      constraints: const BoxConstraints(minWidth: 34, minHeight: 34),
                    ),
                    const SizedBox(width: 4),
                    Container(
                      width: 36,
                      height: 36,
                      decoration: BoxDecoration(
                        color: const Color(0xFFEEF2FF),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Icon(Icons.route_rounded, color: Color(0xFF4F46E5), size: 20),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            _activeTab == 0 ? 'Market Plan' : 'Saved Market Plans',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 16.5,
                              fontWeight: FontWeight.w600,
                              color: Color(0xFF1E293B),
                            ),
                          ),
                          if ((provider.user?.territoryName ?? '').isNotEmpty)
                            Text(
                              provider.user!.territoryName!,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 11.5,
                                color: Color(0xFF64748B),
                                fontWeight: FontWeight.w500,
                              ),
                            ),
                        ],
                      ),
                    ),
                    if (_activeTab == 0) ...[
                      IconButton(
                        tooltip: _showAreaPartnersOnMap ? 'Hide Area Shops' : 'Show Area Shops',
                        icon: Icon(
                          Icons.storefront_outlined,
                          size: 20,
                          color: _showAreaPartnersOnMap ? const Color(0xFF1D4ED8) : const Color(0xFF64748B),
                        ),
                        onPressed: () {
                          setState(() => _showAreaPartnersOnMap = !_showAreaPartnersOnMap);
                          _showToast(_showAreaPartnersOnMap
                              ? 'Showing all shops in your area'
                              : 'Showing only selected route stops');
                        },
                      ),
                      IconButton(
                        tooltip: 'Save Market Plan',
                        icon: const Icon(Icons.save_outlined, size: 20, color: Color(0xFF334155)),
                        onPressed: () => _saveCurrentPlan(status: 'planned'),
                      ),
                      PopupMenuButton<String>(
                        icon: const Icon(Icons.more_vert_rounded, size: 20, color: Color(0xFF334155)),
                        onSelected: (val) {
                          if (val == 'optimize') _optimizeRouteOrder();
                          if (val == 'fit') _fitTerritoryCamera();
                          if (val == 'tips') setState(() => _showHowItWorks = !_showHowItWorks);
                        },
                        itemBuilder: (_) => [
                          const PopupMenuItem(value: 'optimize', child: Text('Optimize Order (Nearest First)')),
                          const PopupMenuItem(value: 'fit', child: Text('Fit My Territory')),
                          PopupMenuItem(
                            value: 'tips',
                            child: Text(_showHowItWorks ? 'Hide "How it works"' : 'Show "How it works"'),
                          ),
                        ],
                      ),
                    ] else
                      IconButton(
                        tooltip: 'Create New Plan',
                        icon: const Icon(Icons.add_circle_outline_rounded, color: Color(0xFF1D4ED8)),
                        onPressed: () {
                          setState(() {
                            _editingPlanId = null;
                            _stops.clear();
                            _activeTab = 0;
                          });
                        },
                      ),
                  ],
                ),
                const SizedBox(height: 10),
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 6),
                  child: Container(
                    height: 38,
                    padding: const EdgeInsets.all(3),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF1F5F9),
                      borderRadius: BorderRadius.circular(11),
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          child: _ModeTabButton(
                            label: 'Create Market Plan',
                            selected: _activeTab == 0,
                            onTap: () => setState(() => _activeTab = 0),
                          ),
                        ),
                        Expanded(
                          child: _ModeTabButton(
                            label: 'View Market Plan${_savedPlans.isNotEmpty ? ' (${_savedPlans.length})' : ''}',
                            selected: _activeTab == 1,
                            onTap: () => setState(() => _activeTab = 1),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),

          Expanded(
            child: _activeTab == 0 ? _buildCreatePlanBody(provider) : _buildViewPlansBody(provider),
          ),
        ],
      ),
    );
  }

  Widget _buildCreatePlanBody(DistributorProvider provider) {
    final polygon = _resolveTerritoryPolygon(provider);
    final areaPartners = _areaPartners(provider);
    final etas = _computeEtas();
    final segmentDistances = _segmentDistancesKm();
    final routePoints = <LatLng>[
      ..._stops.map((s) => s.latLng),
    ];

    final searchMatches = _mapSearchQuery.trim().isEmpty
        ? const <AgentModel>[]
        : areaPartners.where((a) {
            final q = _mapSearchQuery.trim().toLowerCase();
            final haystack = '${a.shopName} ${a.ownerName} ${a.address}'.toLowerCase();
            if (haystack.contains(q)) return true;
            final words = q.split(RegExp(r'\s+')).where((w) => w.length >= 3).toList();
            return words.isNotEmpty && words.any((w) => haystack.contains(w));
          }).take(6).toList();

    return Column(
      children: [
        // Map + Draggable Bottom Sheet
        Expanded(
          child: LayoutBuilder(
            builder: (context, constraints) => Stack(
              children: [
              // Interactive FlutterMap
              FlutterMap(
                mapController: _mapController,
                options: MapOptions(
                  initialCenter: _startLocation,
                  initialZoom: _currentZoom,
                  onTap: (_, latLng) => _onMapTap(latLng),
                  onPositionChanged: (pos, _) {
                    _currentZoom = pos.zoom;
                  },
                ),
                children: [
                  TileLayer(
                    urlTemplate: 'https://mt{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}',
                    subdomains: const ['0', '1', '2', '3'],
                    userAgentPackageName: 'com.redyon.app',
                  ),

                  // Territory Boundary Polygon
                  if (polygon.length >= 3)
                    PolygonLayer(
                      polygons: [
                        Polygon(
                          points: polygon,
                          color: const Color(0xFF2563EB).withValues(alpha: 0.14),
                          borderColor: const Color(0xFF1D4ED8),
                          borderStrokeWidth: 2.8,
                        ),
                      ],
                    )
                  else if (provider.user?.latitude != null && provider.user?.longitude != null)
                    CircleLayer(
                      circles: [
                        CircleMarker(
                          point: LatLng(provider.user!.latitude!, provider.user!.longitude!),
                          radius: (provider.user!.radiusKm ?? 15.0) * 1000.0,
                          useRadiusInMeter: true,
                          color: const Color(0xFF2563EB).withValues(alpha: 0.14),
                          borderColor: const Color(0xFF1D4ED8),
                          borderStrokeWidth: 2.6,
                        ),
                      ],
                    ),

                  // Blue Route Polyline
                  if (routePoints.length >= 2)
                    PolylineLayer(
                      polylines: [
                        Polyline(
                          points: routePoints,
                          color: const Color(0xFF2563EB),
                          strokeWidth: 4.0,
                        ),
                      ],
                    ),

                  // Available Area Partner Pins (clickable to add)
                  if (_showAreaPartnersOnMap)
                    MarkerLayer(
                      markers: areaPartners
                          .where((a) => !_stops.any((s) => s.agentId == a.id))
                          .map(
                            (agent) => Marker(
                              point: LatLng(agent.latitude, agent.longitude),
                              width: 145,
                              height: 36,
                              alignment: Alignment.centerLeft,
                              child: GestureDetector(
                                onTap: () => _addPartnerStop(agent),
                                child: Tooltip(
                                  message: 'Tap to add ${agent.shopName}',
                                  child: Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      Container(
                                        width: 28,
                                        height: 28,
                                        decoration: BoxDecoration(
                                          color: agent.isPartner ? const Color(0xFF0F766E) : Colors.white,
                                          shape: BoxShape.circle,
                                          border: Border.all(
                                            color: agent.isPartner ? Colors.white : const Color(0xFF475569),
                                            width: 1.8,
                                          ),
                                          boxShadow: [
                                            BoxShadow(
                                              color: Colors.black.withValues(alpha: 0.16),
                                              blurRadius: 4,
                                              offset: const Offset(0, 2),
                                            ),
                                          ],
                                        ),
                                        child: Icon(
                                          Icons.storefront_rounded,
                                          size: 15,
                                          color: agent.isPartner ? Colors.white : const Color(0xFF334155),
                                        ),
                                      ),
                                      const SizedBox(width: 4),
                                      Flexible(
                                        child: Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                          decoration: BoxDecoration(
                                            color: Colors.white.withValues(alpha: 0.94),
                                            borderRadius: BorderRadius.circular(6),
                                            border: Border.all(color: const Color(0xFFE2E8F0)),
                                          ),
                                          child: Text(
                                            agent.shopName,
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: const TextStyle(
                                              fontSize: 9.5,
                                              fontWeight: FontWeight.w700,
                                              color: Color(0xFF1E293B),
                                            ),
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                            ),
                          )
                          .toList(),
                    ),

                  // Numbered Stop & Focus Markers
                  MarkerLayer(
                    markers: [
                      // Searched Focus Pin (when user taps a map search result)
                      if (_searchedFocusPin != null)
                        Marker(
                          point: _searchedFocusPin!,
                          width: 170,
                          height: 44,
                          alignment: Alignment.centerLeft,
                          child: GestureDetector(
                            onTap: () => _onMapTap(_searchedFocusPin!),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Container(
                                  width: 30,
                                  height: 30,
                                  decoration: BoxDecoration(
                                    color: const Color(0xFF7C3AED),
                                    shape: BoxShape.circle,
                                    border: Border.all(color: Colors.white, width: 2),
                                  ),
                                  child: const Icon(Icons.place_rounded, color: Colors.white, size: 17),
                                ),
                                const SizedBox(width: 5),
                                Flexible(
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
                                    decoration: BoxDecoration(
                                      color: Colors.white,
                                      borderRadius: BorderRadius.circular(8),
                                      boxShadow: [
                                        BoxShadow(color: Colors.black.withValues(alpha: 0.14), blurRadius: 4),
                                      ],
                                    ),
                                    child: Text(
                                      _searchedFocusLabel ?? 'Tap to Add',
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: Color(0xFF4C1D95)),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),

                      // Numbered Green Route Stop Markers
                      for (int i = 0; i < _stops.length; i++)
                        Marker(
                          point: _stops[i].latLng,
                          width: 165,
                          height: 44,
                          alignment: Alignment.centerLeft,
                          child: GestureDetector(
                            onLongPress: () => _removeStop(i),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Container(
                                  width: 28,
                                  height: 28,
                                  decoration: BoxDecoration(
                                    color: const Color(0xFF16A34A),
                                    shape: BoxShape.circle,
                                    border: Border.all(color: Colors.white, width: 2),
                                    boxShadow: [
                                      BoxShadow(
                                        color: Colors.black.withValues(alpha: 0.18),
                                        blurRadius: 5,
                                      ),
                                    ],
                                  ),
                                  alignment: Alignment.center,
                                  child: Text(
                                    '${i + 1}',
                                    style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w800),
                                  ),
                                ),
                                const SizedBox(width: 5),
                                Flexible(
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
                                    decoration: BoxDecoration(
                                      color: Colors.white,
                                      borderRadius: BorderRadius.circular(8),
                                      boxShadow: [
                                        BoxShadow(
                                          color: Colors.black.withValues(alpha: 0.12),
                                          blurRadius: 4,
                                        ),
                                      ],
                                    ),
                                    child: Column(
                                      mainAxisSize: MainAxisSize.min,
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          _stops[i].shopName,
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                                        ),
                                        Text(
                                          _formatTimeOfDay(etas[i]),
                                          style: const TextStyle(fontSize: 9.5, color: Color(0xFF475569), fontWeight: FontWeight.w600),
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
                ],
              ),

              // Floating Top-Left Search Bar + How it works card
              Positioned(
                top: 10,
                left: 12,
                right: 68,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      height: 40,
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(12),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.1),
                            blurRadius: 8,
                            offset: const Offset(0, 2),
                          ),
                        ],
                      ),
                      child: TextField(
                        controller: _mapSearchController,
                        textInputAction: TextInputAction.search,
                        onChanged: (val) => _onMapSearchChanged(val, provider),
                        onSubmitted: (val) async {
                          final q = val.trim();
                          if (q.isEmpty) return;
                          _placeSearchDebounce?.cancel();
                          await _fetchMapPlaces(q, provider);
                          if (mounted && _placeResults.isNotEmpty) {
                            _focusSearchedPlace(_placeResults.first);
                          }
                        },
                        style: const TextStyle(fontSize: 13),
                        decoration: InputDecoration(
                          hintText: 'Search area, road, or shop on map',
                          hintStyle: const TextStyle(color: Color(0xFF94A3B8), fontSize: 13),
                          prefixIcon: const Icon(Icons.search_rounded, size: 19, color: Color(0xFF64748B)),
                          suffixIcon: _mapSearchQuery.isNotEmpty
                              ? IconButton(
                                  icon: const Icon(Icons.clear_rounded, size: 17),
                                  onPressed: () {
                                    _placeSearchDebounce?.cancel();
                                    _mapSearchController.clear();
                                    setState(() {
                                      _mapSearchQuery = '';
                                      _placeResults = [];
                                      _searchingPlaces = false;
                                    });
                                  },
                                )
                              : const Icon(Icons.mic_none_rounded, size: 19, color: Color(0xFF64748B)),
                          border: InputBorder.none,
                          contentPadding: const EdgeInsets.symmetric(vertical: 10),
                        ),
                      ),
                    ),

                    if (_mapSearchQuery.trim().length >= 2 || searchMatches.isNotEmpty || _placeResults.isNotEmpty || _searchingPlaces)
                      Container(
                        margin: const EdgeInsets.only(top: 6),
                        constraints: const BoxConstraints(maxHeight: 280),
                        child: Material(
                          color: Colors.white,
                          elevation: 6,
                          borderRadius: BorderRadius.circular(12),
                          clipBehavior: Clip.antiAlias,
                          child: ListView(
                          shrinkWrap: true,
                          padding: const EdgeInsets.symmetric(vertical: 4),
                          children: [
                            if (searchMatches.isNotEmpty) ...[
                              const Padding(
                                padding: EdgeInsets.fromLTRB(12, 6, 12, 2),
                                child: Text(
                                  'SHOPS IN YOUR AREA',
                                  style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8), letterSpacing: 0.5),
                                ),
                              ),
                              ...searchMatches.map(
                                (agent) => ListTile(
                                  dense: true,
                                  leading: const Icon(Icons.storefront_rounded, size: 18, color: Color(0xFF1D4ED8)),
                                  title: Text(agent.shopName, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                                  subtitle: Text(agent.ownerName, style: const TextStyle(fontSize: 11)),
                                  trailing: const Icon(Icons.add_circle_outline_rounded, size: 19, color: Color(0xFF16A34A)),
                                  onTap: () => _addPartnerStop(agent),
                                ),
                              ),
                            ],
                            if (_searchingPlaces)
                              const Padding(
                                padding: EdgeInsets.all(12),
                                child: Row(
                                  children: [
                                    SizedBox(width: 14, height: 14, child: CircularProgressIndicator(strokeWidth: 2)),
                                    SizedBox(width: 10),
                                    Text('Searching map locations...', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                                  ],
                                ),
                              ),
                            if (_placeResults.isNotEmpty) ...[
                              const Padding(
                                padding: EdgeInsets.fromLTRB(12, 6, 12, 2),
                                child: Text(
                                  'MAP LOCATIONS & SHOPS',
                                  style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.5),
                                ),
                              ),
                              ..._placeResults.map(
                                (place) => ListTile(
                                  dense: true,
                                  leading: Icon(
                                    Icons.place_rounded,
                                    size: 19,
                                    color: place.isInsideArea ? const Color(0xFF16A34A) : const Color(0xFF94A3B8),
                                  ),
                                  title: Text(
                                    place.name,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
                                  ),
                                  subtitle: Text(
                                    place.displayName,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                                  ),
                                  trailing: place.isInsideArea
                                      ? IconButton(
                                          tooltip: 'Add as Stop',
                                          icon: const Icon(Icons.add_circle_outline_rounded, size: 20, color: Color(0xFF16A34A)),
                                          onPressed: () => _addSearchedPlaceStop(place, provider),
                                        )
                                      : const Text(
                                          'Out',
                                          style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: Color(0xFFDC2626)),
                                        ),
                                  onTap: () => _focusSearchedPlace(place),
                                ),
                              ),
                            ],
                            if (_mapSearchQuery.trim().length >= 2)
                              ListTile(
                                dense: true,
                                leading: const Icon(Icons.add_location_alt_rounded, size: 19, color: Color(0xFF1D4ED8)),
                                title: Text(
                                  'Add "${_mapSearchQuery.trim()}" at map center',
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8)),
                                ),
                                subtitle: const Text(
                                  'Create custom stop inside your territory',
                                  style: TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                                ),
                                onTap: () {
                                  final center = _mapController.camera.center;
                                  if (!_isInsideTerritory(center, provider)) {
                                    _showToast('Move map inside your territory first to add a custom stop.', isError: true);
                                    return;
                                  }
                                  final customName = _mapSearchQuery.trim();
                                  setState(() {
                                    _stops.add(
                                      MarketPlanStop(
                                        id: 'custom_${DateTime.now().millisecondsSinceEpoch}',
                                        shopName: customName,
                                        ownerName: '${center.latitude.toStringAsFixed(4)}, ${center.longitude.toStringAsFixed(4)}',
                                        latitude: center.latitude,
                                        longitude: center.longitude,
                                      ),
                                    );
                                    _mapSearchQuery = '';
                                    _mapSearchController.clear();
                                    _placeResults = [];
                                  });
                                },
                              ),
                          ],
                        ),
                      ),
                    ),

                    if (_showHowItWorks && _mapSearchQuery.trim().length < 2 && searchMatches.isEmpty && _placeResults.isEmpty && !_searchingPlaces) ...[
                      const SizedBox(height: 10),
                      Container(
                        width: 192,
                        padding: const EdgeInsets.fromLTRB(12, 10, 10, 10),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.96),
                          borderRadius: BorderRadius.circular(14),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withValues(alpha: 0.08),
                              blurRadius: 10,
                              offset: const Offset(0, 3),
                            ),
                          ],
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                const Expanded(
                                  child: Text(
                                    'How it works',
                                    style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                                  ),
                                ),
                                GestureDetector(
                                  onTap: () => setState(() => _showHowItWorks = false),
                                  child: const Icon(Icons.close_rounded, size: 15, color: Color(0xFF94A3B8)),
                                ),
                              ],
                            ),
                            const SizedBox(height: 6),
                            const _TipRow(icon: Icons.location_on, color: Color(0xFF2563EB), text: 'Tap on map to add stop'),
                            const SizedBox(height: 4),
                            const _TipRow(icon: Icons.drag_indicator, color: Color(0xFF64748B), text: 'Drag to reorder stops'),
                            const SizedBox(height: 4),
                            const _TipRow(icon: Icons.delete_outline, color: Color(0xFFEF4444), text: 'Long press to remove'),
                          ],
                        ),
                      ),
                    ],
                  ],
                ),
              ),

              // Floating Right Map Controls (Expand/Collapse, Locate, +, -)
              Positioned(
                top: 10,
                right: 12,
                child: Column(
                  children: [
                    _MapControlButton(
                      icon: _isMapExpanded ? Icons.close_fullscreen_rounded : Icons.open_in_full_rounded,
                      onTap: () => setState(() => _isMapExpanded = !_isMapExpanded),
                    ),
                    const SizedBox(height: 8),
                    _MapControlButton(
                      icon: Icons.my_location_rounded,
                      onTap: _fitTerritoryCamera,
                    ),
                    const SizedBox(height: 8),
                    Container(
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(10),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.1),
                            blurRadius: 8,
                          ),
                        ],
                      ),
                      child: Column(
                        children: [
                          InkWell(
                            onTap: () {
                              _currentZoom = math.min(18.0, _currentZoom + 1.0);
                              _mapController.move(_mapController.camera.center, _currentZoom);
                            },
                            child: const SizedBox(
                              width: 38,
                              height: 36,
                              child: Icon(Icons.add_rounded, size: 20, color: Color(0xFF334155)),
                            ),
                          ),
                          Container(width: 24, height: 1, color: const Color(0xFFE2E8F0)),
                          InkWell(
                            onTap: () {
                              _currentZoom = math.max(5.0, _currentZoom - 1.0);
                              _mapController.move(_mapController.camera.center, _currentZoom);
                            },
                            child: const SizedBox(
                              width: 38,
                              height: 36,
                              child: Icon(Icons.remove_rounded, size: 20, color: Color(0xFF334155)),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),

              // Floating "+ Add Stop" button cleanly anchored 12px above the bottom sheet
              Positioned(
                right: 14,
                bottom: _isMapExpanded ? 86 : (_sheetExtent * constraints.maxHeight) + 12,
                child: Column(
                  children: [
                    FloatingActionButton.small(
                      heroTag: 'market_plan_add_stop',
                      backgroundColor: const Color(0xFF1D4ED8),
                      foregroundColor: Colors.white,
                      elevation: 4,
                      shape: const CircleBorder(),
                      onPressed: () => _openAddStopSheet(provider),
                      child: const Icon(Icons.add_rounded, size: 24),
                    ),
                    const SizedBox(height: 3),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.92),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: const Text(
                        'Add Stop',
                        style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: Color(0xFF1E293B)),
                      ),
                    ),
                  ],
                ),
              ),

              // Collapsed Route Bar (when Map Expanded) or Draggable Bottom Sheet: YOUR ROUTE (N STOPS)
              if (_isMapExpanded)
                Positioned(
                  left: 14,
                  right: 14,
                  bottom: 14,
                  child: SafeArea(
                    top: false,
                    child: Material(
                      color: Colors.white,
                      elevation: 6,
                      borderRadius: BorderRadius.circular(16),
                      child: InkWell(
                        onTap: () => setState(() => _isMapExpanded = false),
                        borderRadius: BorderRadius.circular(16),
                        child: Padding(
                          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                          child: Row(
                            children: [
                              Container(
                                width: 32,
                                height: 32,
                                decoration: BoxDecoration(
                                  color: const Color(0xFFEFF6FF),
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: const Icon(Icons.route_rounded, size: 18, color: Color(0xFF1D4ED8)),
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Text(
                                      'YOUR ROUTE (${_stops.length} STOPS)',
                                      style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                                    ),
                                    Text(
                                      '${_totalDistanceKm.toStringAsFixed(1)} km • ${_formatDuration(_estimatedTotalMinutes)}',
                                      style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B), fontWeight: FontWeight.w600),
                                    ),
                                  ],
                                ),
                              ),
                              const Text(
                                'Show Route',
                                style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8)),
                              ),
                              const SizedBox(width: 4),
                              const Icon(Icons.keyboard_arrow_up_rounded, color: Color(0xFF1D4ED8), size: 20),
                            ],
                          ),
                        ),
                      ),
                    ),
                  ),
                )
              else
                NotificationListener<DraggableScrollableNotification>(
                  onNotification: (notification) {
                    if ((notification.extent - _sheetExtent).abs() > 0.01) {
                      setState(() => _sheetExtent = notification.extent);
                    }
                    return false;
                  },
                  child: DraggableScrollableSheet(
                    initialChildSize: 0.42,
                    minChildSize: 0.24,
                    maxChildSize: 0.80,
                    builder: (context, scrollController) {
                      return Container(
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: const BorderRadius.vertical(top: Radius.circular(22)),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withValues(alpha: 0.12),
                              blurRadius: 16,
                              offset: const Offset(0, -4),
                            ),
                          ],
                        ),
                        child: Column(
                          children: [
                            // Drag Handle + Sheet Header
                            Center(
                              child: Container(
                                width: 38,
                                height: 4,
                                margin: const EdgeInsets.only(top: 10, bottom: 8),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFCBD5E1),
                                  borderRadius: BorderRadius.circular(2),
                                ),
                              ),
                            ),
                            Padding(
                              padding: const EdgeInsets.fromLTRB(16, 2, 12, 8),
                              child: Row(
                                children: [
                                  Expanded(
                                    child: Text(
                                      'YOUR ROUTE (${_stops.length})',
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(
                                        fontSize: 13.5,
                                        fontWeight: FontWeight.w800,
                                        letterSpacing: 0.3,
                                        color: Color(0xFF0F172A),
                                      ),
                                    ),
                                  ),
                              InkWell(
                                onTap: _pickStartTime,
                                borderRadius: BorderRadius.circular(6),
                                child: Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
                                  decoration: BoxDecoration(
                                    color: const Color(0xFFEFF6FF),
                                    borderRadius: BorderRadius.circular(6),
                                    border: Border.all(color: const Color(0xFFBFDBFE)),
                                  ),
                                  child: Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      const Icon(Icons.access_time_rounded, size: 12.5, color: Color(0xFF1D4ED8)),
                                      const SizedBox(width: 4),
                                      Text(
                                        _formatTimeOfDay(_startTime),
                                        style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8)),
                                      ),
                                      const SizedBox(width: 3),
                                      const Icon(Icons.edit_outlined, size: 11, color: Color(0xFF1D4ED8)),
                                    ],
                                  ),
                                ),
                              ),
                              const SizedBox(width: 8),
                              InkWell(
                                onTap: _optimizeRouteOrder,
                                borderRadius: BorderRadius.circular(8),
                                child: const Padding(
                                  padding: EdgeInsets.symmetric(horizontal: 6, vertical: 4),
                                  child: Row(
                                    children: [
                                      Icon(Icons.swap_vert_rounded, size: 16, color: Color(0xFF1D4ED8)),
                                      SizedBox(width: 4),
                                      Text(
                                        'Reorder',
                                        style: TextStyle(
                                          fontSize: 12.5,
                                          fontWeight: FontWeight.w700,
                                          color: Color(0xFF1D4ED8),
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                        const Divider(height: 1, color: Color(0xFFE2E8F0)),

                        // Route Stops List
                        Expanded(
                          child: ListView(
                            controller: scrollController,
                            padding: const EdgeInsets.fromLTRB(16, 6, 12, 10),
                            children: [

                              if (_stops.isEmpty)
                                Container(
                                  margin: const EdgeInsets.symmetric(vertical: 12),
                                  padding: const EdgeInsets.all(14),
                                  decoration: BoxDecoration(
                                    color: const Color(0xFFF8FAFC),
                                    borderRadius: BorderRadius.circular(12),
                                    border: Border.all(color: const Color(0xFFE2E8F0)),
                                  ),
                                  child: Column(
                                    children: [
                                      const Text(
                                        'No stops added yet',
                                        style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: Color(0xFF334155)),
                                      ),
                                      const SizedBox(height: 4),
                                      Text(
                                        'Tap "+ Add Stop" or tap inside your ${provider.user?.territoryName ?? 'assigned territory'} on the map.',
                                        textAlign: TextAlign.center,
                                        style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                                      ),
                                    ],
                                  ),
                                )
                              else
                                ReorderableListView.builder(
                                  shrinkWrap: true,
                                  physics: const NeverScrollableScrollPhysics(),
                                  itemCount: _stops.length,
                                  onReorderItem: (oldIndex, newIndex) {
                                    setState(() {
                                      final item = _stops.removeAt(oldIndex);
                                      _stops.insert(newIndex, item);
                                    });
                                  },
                                  itemBuilder: (context, idx) {
                                    final stop = _stops[idx];
                                    return Container(
                                      key: ValueKey(stop.id),
                                      padding: const EdgeInsets.symmetric(vertical: 8),
                                      decoration: const BoxDecoration(
                                        border: Border(top: BorderSide(color: Color(0xFFF1F5F9))),
                                      ),
                                      child: Row(
                                        children: [
                                          Container(
                                            width: 28,
                                            height: 28,
                                            decoration: const BoxDecoration(
                                              color: Color(0xFF16A34A),
                                              shape: BoxShape.circle,
                                            ),
                                            alignment: Alignment.center,
                                            child: Text(
                                              '${idx + 1}',
                                              style: const TextStyle(color: Colors.white, fontSize: 12.5, fontWeight: FontWeight.w800),
                                            ),
                                          ),
                                          const SizedBox(width: 12),
                                          Expanded(
                                            child: Column(
                                              crossAxisAlignment: CrossAxisAlignment.start,
                                              children: [
                                                Text(
                                                  stop.shopName,
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                                                ),
                                                Text(
                                                  stop.ownerName,
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                                                ),
                                              ],
                                            ),
                                          ),
                                          Column(
                                            crossAxisAlignment: CrossAxisAlignment.end,
                                            children: [
                                              InkWell(
                                                onTap: () => _pickStopTime(idx, etas[idx]),
                                                borderRadius: BorderRadius.circular(6),
                                                child: Container(
                                                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 3),
                                                  decoration: BoxDecoration(
                                                    color: stop.customTime != null
                                                        ? const Color(0xFFEFF6FF)
                                                        : const Color(0xFFF8FAFC),
                                                    borderRadius: BorderRadius.circular(6),
                                                    border: Border.all(
                                                      color: stop.customTime != null
                                                          ? const Color(0xFFBFDBFE)
                                                          : const Color(0xFFE2E8F0),
                                                    ),
                                                  ),
                                                  child: Row(
                                                    mainAxisSize: MainAxisSize.min,
                                                    children: [
                                                      Icon(
                                                        Icons.access_time_rounded,
                                                        size: 12.5,
                                                        color: stop.customTime != null
                                                            ? const Color(0xFF1D4ED8)
                                                            : const Color(0xFF64748B),
                                                      ),
                                                      const SizedBox(width: 3),
                                                      Text(
                                                        _formatTimeOfDay(etas[idx]),
                                                        style: TextStyle(
                                                          fontSize: 11.5,
                                                          fontWeight: FontWeight.w700,
                                                          color: stop.customTime != null
                                                              ? const Color(0xFF1D4ED8)
                                                              : const Color(0xFF334155),
                                                        ),
                                                      ),
                                                      const SizedBox(width: 3),
                                                      Icon(
                                                        Icons.edit_outlined,
                                                        size: 11,
                                                        color: stop.customTime != null
                                                            ? const Color(0xFF1D4ED8)
                                                            : const Color(0xFF94A3B8),
                                                      ),
                                                    ],
                                                  ),
                                                ),
                                              ),
                                              const SizedBox(height: 2),
                                              Text(
                                                '${segmentDistances[idx].toStringAsFixed(1)} km',
                                                style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Color(0xFF16A34A)),
                                              ),
                                            ],
                                          ),
                                          const SizedBox(width: 6),
                                          ReorderableDragStartListener(
                                            index: idx,
                                            child: const Padding(
                                              padding: EdgeInsets.symmetric(horizontal: 4),
                                              child: Icon(Icons.drag_indicator_rounded, size: 19, color: Color(0xFF94A3B8)),
                                            ),
                                          ),
                                          PopupMenuButton<String>(
                                            padding: EdgeInsets.zero,
                                            icon: const Icon(Icons.more_vert_rounded, size: 18, color: Color(0xFF64748B)),
                                            onSelected: (val) {
                                              if (val == 'remove') _removeStop(idx);
                                              if (val == 'maps') _launchGoogleMapsStop(stop);
                                            },
                                            itemBuilder: (_) => const [
                                              PopupMenuItem(value: 'maps', child: Text('Navigate in Maps')),
                                              PopupMenuItem(value: 'remove', child: Text('Remove Stop', style: TextStyle(color: Color(0xFFDC2626)))),
                                            ],
                                          ),
                                        ],
                                      ),
                                    );
                                  },
                                ),

                              const SizedBox(height: 8),

                              // Bottom Distance & Time Summary Box
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFF8FAFC),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(color: const Color(0xFFE2E8F0)),
                                ),
                                child: Row(
                                  children: [
                                    Expanded(
                                      child: Row(
                                        children: [
                                          Container(
                                            width: 30,
                                            height: 30,
                                            decoration: BoxDecoration(
                                              color: const Color(0xFFDCFCE7),
                                              borderRadius: BorderRadius.circular(8),
                                            ),
                                            child: const Icon(Icons.hub_outlined, size: 17, color: Color(0xFF16A34A)),
                                          ),
                                          const SizedBox(width: 10),
                                          Column(
                                            crossAxisAlignment: CrossAxisAlignment.start,
                                            children: [
                                              const Text('Total Distance', style: TextStyle(fontSize: 10.5, color: Color(0xFF64748B))),
                                              Text(
                                                '${_totalDistanceKm.toStringAsFixed(1)} km',
                                                style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                                              ),
                                            ],
                                          ),
                                        ],
                                      ),
                                    ),
                                    Container(width: 1, height: 28, color: const Color(0xFFE2E8F0)),
                                    const SizedBox(width: 14),
                                    Expanded(
                                      child: Row(
                                        children: [
                                          Container(
                                            width: 30,
                                            height: 30,
                                            decoration: BoxDecoration(
                                              color: const Color(0xFFFEF3C7),
                                              borderRadius: BorderRadius.circular(8),
                                            ),
                                            child: const Icon(Icons.access_time_rounded, size: 17, color: Color(0xFFD97706)),
                                          ),
                                          const SizedBox(width: 10),
                                          Column(
                                            crossAxisAlignment: CrossAxisAlignment.start,
                                            children: [
                                              const Text('Estimated Time', style: TextStyle(fontSize: 10.5, color: Color(0xFF64748B))),
                                              Text(
                                                _formatDuration(_estimatedTotalMinutes),
                                                style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                                              ),
                                            ],
                                          ),
                                        ],
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),

                        // Bottom Action Buttons: CLEAR ROUTE | START ROUTE
                        SafeArea(
                          top: false,
                          child: Padding(
                            padding: const EdgeInsets.fromLTRB(16, 6, 16, 12),
                            child: Row(
                              children: [
                                Expanded(
                                  child: OutlinedButton.icon(
                                    onPressed: _stops.isEmpty
                                        ? null
                                        : () => setState(() {
                                              _stops.clear();
                                              _editingPlanId = null;
                                            }),
                                    icon: const Icon(Icons.refresh_rounded, size: 18),
                                    label: const Text('CLEAR ROUTE', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                                    style: OutlinedButton.styleFrom(
                                      foregroundColor: const Color(0xFF1D4ED8),
                                      side: const BorderSide(color: Color(0xFFCBD5E1)),
                                      padding: const EdgeInsets.symmetric(vertical: 13),
                                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                    ),
                                  ),
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: FilledButton.icon(
                                    onPressed: () => _saveCurrentPlan(status: 'active'),
                                    icon: const Icon(Icons.near_me_outlined, size: 18),
                                    label: const Text('START ROUTE', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                                    style: FilledButton.styleFrom(
                                      backgroundColor: const Color(0xFF1D4ED8),
                                      foregroundColor: Colors.white,
                                      padding: const EdgeInsets.symmetric(vertical: 13),
                                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  );
                },
              ),
                ),
            ],
          ),
        ),
      ),
      ],
    );
  }

  Widget _buildViewPlansBody(DistributorProvider provider) {
    final q = _plansSearchQuery.trim().toLowerCase();
    final filtered = _savedPlans.where((p) {
      if (_plansStatusFilter != 'all' && p.status != _plansStatusFilter) return false;
      if (q.isEmpty) return true;
      return p.title.toLowerCase().contains(q) ||
          p.territoryName.toLowerCase().contains(q) ||
          p.stops.any((s) => s.shopName.toLowerCase().contains(q));
    }).toList();

    return Column(
      children: [
        Container(
          color: Colors.white,
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
          child: Column(
            children: [
              TextField(
                controller: _plansSearchController,
                onChanged: (v) => setState(() => _plansSearchQuery = v),
                decoration: InputDecoration(
                  hintText: 'Search saved market plans or shops...',
                  prefixIcon: const Icon(Icons.search_rounded, size: 20, color: Color(0xFF64748B)),
                  isDense: true,
                  filled: true,
                  fillColor: const Color(0xFFF8FAFC),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                    borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                  ),
                ),
              ),
              const SizedBox(height: 10),
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [
                    for (final entry in const [
                      ('all', 'All Plans'),
                      ('active', 'Active'),
                      ('planned', 'Planned'),
                      ('completed', 'Completed'),
                    ])
                      Padding(
                        padding: const EdgeInsets.only(right: 8),
                        child: ChoiceChip(
                          label: Text(entry.$2),
                          selected: _plansStatusFilter == entry.$1,
                          onSelected: (_) => setState(() => _plansStatusFilter = entry.$1),
                          selectedColor: const Color(0xFFEFF6FF),
                          labelStyle: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: _plansStatusFilter == entry.$1 ? const Color(0xFF1D4ED8) : const Color(0xFF475569),
                          ),
                        ),
                      ),
                  ],
                ),
              ),
            ],
          ),
        ),
        Expanded(
          child: _loadingPlans
              ? const Center(child: CircularProgressIndicator())
              : filtered.isEmpty
                  ? Center(
                      child: Padding(
                        padding: const EdgeInsets.all(28),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Container(
                              width: 64,
                              height: 64,
                              decoration: BoxDecoration(
                                color: const Color(0xFFEFF6FF),
                                borderRadius: BorderRadius.circular(18),
                              ),
                              child: const Icon(Icons.route_rounded, size: 32, color: Color(0xFF1D4ED8)),
                            ),
                            const SizedBox(height: 14),
                            const Text(
                              'No Market Plans Yet',
                              style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                            ),
                            const SizedBox(height: 6),
                            Text(
                              'Create your first market plan inside ${provider.user?.territoryName ?? 'your area'} and save or start your route.',
                              textAlign: TextAlign.center,
                              style: const TextStyle(fontSize: 13, color: Color(0xFF64748B)),
                            ),
                            const SizedBox(height: 16),
                            FilledButton.icon(
                              onPressed: () => setState(() => _activeTab = 0),
                              icon: const Icon(Icons.add_rounded),
                              label: const Text('Create Market Plan'),
                              style: FilledButton.styleFrom(backgroundColor: const Color(0xFF1D4ED8)),
                            ),
                          ],
                        ),
                      ),
                    )
                  : ListView.separated(
                      padding: const EdgeInsets.all(16),
                      itemCount: filtered.length,
                      separatorBuilder: (_, _) => const SizedBox(height: 12),
                      itemBuilder: (ctx, i) {
                        final plan = filtered[i];
                        final statusColor = plan.status == 'active'
                            ? const Color(0xFF16A34A)
                            : plan.status == 'completed'
                                ? const Color(0xFF2563EB)
                                : const Color(0xFFD97706);
                        final statusBg = plan.status == 'active'
                            ? const Color(0xFFDCFCE7)
                            : plan.status == 'completed'
                                ? const Color(0xFFEFF6FF)
                                : const Color(0xFFFEF3C7);

                        return Container(
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(16),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                            boxShadow: [
                              BoxShadow(
                                color: Colors.black.withValues(alpha: 0.03),
                                blurRadius: 8,
                                offset: const Offset(0, 2),
                              ),
                            ],
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Expanded(
                                    child: Text(
                                      plan.title,
                                      style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                                    ),
                                  ),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
                                    decoration: BoxDecoration(
                                      color: statusBg,
                                      borderRadius: BorderRadius.circular(999),
                                    ),
                                    child: Text(
                                      plan.status.toUpperCase(),
                                      style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: statusColor),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 6),
                              Row(
                                children: [
                                  const Icon(Icons.location_on_outlined, size: 14, color: Color(0xFF64748B)),
                                  const SizedBox(width: 4),
                                  Text(
                                    '${plan.territoryName} • Start ${_formatTimeOfDay(TimeOfDay(hour: plan.startHour, minute: plan.startMinute))}',
                                    style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 10),
                              Row(
                                children: [
                                  _PlanMiniStat(label: '${plan.stops.length} Stops', icon: Icons.pin_drop_outlined),
                                  const SizedBox(width: 12),
                                  _PlanMiniStat(label: '${plan.totalDistanceKm.toStringAsFixed(1)} km', icon: Icons.route_rounded),
                                  const SizedBox(width: 12),
                                  _PlanMiniStat(label: _formatDuration(plan.estimatedMinutes), icon: Icons.access_time_rounded),
                                ],
                              ),
                              if (plan.stops.isNotEmpty) ...[
                                const SizedBox(height: 10),
                                Wrap(
                                  spacing: 6,
                                  runSpacing: 6,
                                  children: [
                                    for (int idx = 0; idx < math.min(4, plan.stops.length); idx++)
                                      Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                        decoration: BoxDecoration(
                                          color: const Color(0xFFF8FAFC),
                                          borderRadius: BorderRadius.circular(8),
                                          border: Border.all(color: const Color(0xFFE2E8F0)),
                                        ),
                                        child: Text(
                                          '${idx + 1}. ${plan.stops[idx].shopName}',
                                          style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF334155)),
                                        ),
                                      ),
                                    if (plan.stops.length > 4)
                                      Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                        decoration: BoxDecoration(
                                          color: const Color(0xFFEFF6FF),
                                          borderRadius: BorderRadius.circular(8),
                                        ),
                                        child: Text(
                                          '+${plan.stops.length - 4} more',
                                          style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8)),
                                        ),
                                      ),
                                  ],
                                ),
                              ],
                              const SizedBox(height: 12),
                              Row(
                                children: [
                                  Expanded(
                                    child: OutlinedButton.icon(
                                      onPressed: () => _openPlanOnMap(plan),
                                      icon: const Icon(Icons.map_outlined, size: 17),
                                      label: const Text('View on Map', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                                      style: OutlinedButton.styleFrom(
                                        foregroundColor: const Color(0xFF1D4ED8),
                                        side: const BorderSide(color: Color(0xFFCBD5E1)),
                                        padding: const EdgeInsets.symmetric(vertical: 9),
                                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                      ),
                                    ),
                                  ),
                                  if (plan.status != 'completed') ...[
                                    const SizedBox(width: 8),
                                    Expanded(
                                      child: FilledButton.icon(
                                        onPressed: () => _updatePlanStatus(plan, 'completed'),
                                        icon: const Icon(Icons.check_circle_outline_rounded, size: 17),
                                        label: const Text('Complete', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                                        style: FilledButton.styleFrom(
                                          backgroundColor: const Color(0xFF16A34A),
                                          padding: const EdgeInsets.symmetric(vertical: 9),
                                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                        ),
                                      ),
                                    ),
                                  ],
                                  IconButton(
                                    tooltip: 'Delete Plan',
                                    icon: const Icon(Icons.delete_outline_rounded, color: Color(0xFFDC2626), size: 20),
                                    onPressed: () => _deletePlan(plan),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        );
                      },
                    ),
        ),
      ],
    );
  }
}

class _ModeTabButton extends StatelessWidget {
  final String label;
  final bool selected;
  final VoidCallback onTap;

  const _ModeTabButton({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        alignment: Alignment.center,
        decoration: BoxDecoration(
          color: selected ? Colors.white : Colors.transparent,
          borderRadius: BorderRadius.circular(8),
          boxShadow: selected
              ? [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.06),
                    blurRadius: 4,
                  ),
                ]
              : null,
        ),
        child: Text(
          label,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: TextStyle(
            fontSize: 12,
            fontWeight: selected ? FontWeight.w700 : FontWeight.w600,
            color: selected ? const Color(0xFF1D4ED8) : const Color(0xFF64748B),
          ),
        ),
      ),
    );
  }
}

class _TipRow extends StatelessWidget {
  final IconData icon;
  final Color color;
  final String text;

  const _TipRow({required this.icon, required this.color, required this.text});

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Icon(icon, size: 13, color: color),
        const SizedBox(width: 6),
        Expanded(
          child: Text(
            text,
            style: const TextStyle(fontSize: 11, color: Color(0xFF475569), fontWeight: FontWeight.w500),
          ),
        ),
      ],
    );
  }
}

class _MapControlButton extends StatelessWidget {
  final IconData icon;
  final VoidCallback onTap;

  const _MapControlButton({required this.icon, required this.onTap});

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      borderRadius: BorderRadius.circular(10),
      elevation: 2,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(10),
        child: SizedBox(
          width: 38,
          height: 38,
          child: Icon(icon, size: 20, color: const Color(0xFF334155)),
        ),
      ),
    );
  }
}

class _PlanMiniStat extends StatelessWidget {
  final String label;
  final IconData icon;

  const _PlanMiniStat({required this.label, required this.icon});

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 14, color: const Color(0xFF1D4ED8)),
        const SizedBox(width: 4),
        Text(
          label,
          style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF334155)),
        ),
      ],
    );
  }
}

class _MapPlaceResult {
  final String name;
  final String displayName;
  final LatLng latLng;
  final bool isInsideArea;

  const _MapPlaceResult({
    required this.name,
    required this.displayName,
    required this.latLng,
    required this.isInsideArea,
  });
}

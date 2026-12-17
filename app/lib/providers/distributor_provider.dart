import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:latlong2/latlong.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../models/distributor_models.dart';
import '../services/distributor_api_service.dart';
import '../utils/status_master.dart';

enum GpsSyncStatus {
  success,
  serviceDisabled,
  permissionDenied,
  permissionDeniedForever,
  failed,
}

class DistributorProvider extends ChangeNotifier {
  final DistributorApiService api;

  DistributorProvider({DistributorApiService? api}) : api = api ?? DistributorApiService();

  DistributorUser? user;
  FieldSummaryModel? summary;
  List<AgentModel> agents = [];
  List<TrackingSessionModel> trackingSessions = [];
  TrackingSessionModel? activeSession;
  List<DistributorStockModel> distributorStocks = [];
  List<AgentStockSummaryModel> agentStocks = [];
  List<StockMovementModel> stockMovements = [];
  List<ClothingItemModel> clothingItems = [];
  List<BannerModel> banners = [];
  List<ManagedUser> managedUsers = [];
  List<PartnerFeedbackModel> partnerFeedbacks = [];
  UserStatsModel? userStats;
  bool isLoadingUsers = false;

  LatLng currentPosition = const LatLng(26.9124, 75.7873);
  bool isInitialized = false;
  bool isLoading = false;
  String? errorMessage;

  Timer? _gpsTimer;
  Map<String, Map<String, dynamic>> _localPartnerMeta = {};

  bool get isAuthenticated => user != null && api.token != null;
  List<AgentModel> get partners => agents.where((a) => a.isPartner).toList();
  List<AgentModel> get activePartners => agents.where((a) => a.isPartner && !a.isDisabled).toList();
  List<AgentModel> get disabledPartners => agents.where((a) => a.isPartner && a.isDisabled).toList();
  List<AgentModel> get visitOnlyShops => agents.where((a) => !a.isPartner).toList();
  /// Visits eligible to be added as Partner in Become Family:
  /// - Must not already be a Partner (!a.isPartner)
  /// - Must not be rejected/cancelled
  /// - Green Visits (isGreenMark) OR Admin-approved visits (isApproved)
  List<AgentModel> get becomeFamilyEligibleVisits => agents.where((a) {
        if (a.isPartner) return false;
        if (a.isRejected || a.isCancelled) return false;
        return a.isGreenMark || a.isApproved;
      }).toList();

  Future<void> init({bool forceLogout = false}) async {
    if (isInitialized) return;
    final prefs = await SharedPreferences.getInstance();
    final savedPartnerRaw = prefs.getString('mm_local_partners');
    if (savedPartnerRaw != null && savedPartnerRaw.isNotEmpty) {
      try {
        final decoded = json.decode(savedPartnerRaw) as Map<String, dynamic>;
        _localPartnerMeta = decoded.map((k, v) => MapEntry(k, Map<String, dynamic>.from(v as Map)));
      } catch (_) {}
    }
    final savedUrl = prefs.getString('mm_base_url');
    if (savedUrl != null && savedUrl.isNotEmpty) {
      api.baseUrl = savedUrl;
    }

    if (forceLogout) {
      await prefs.remove('mm_token');
      await prefs.remove('mm_user');
      api.token = null;
      user = null;
    } else {
      final savedToken = prefs.getString('mm_token');
      final savedUserJson = prefs.getString('mm_user');
      if (savedToken != null && savedUserJson != null) {
        api.token = savedToken;
        user = DistributorUser.fromJson(json.decode(savedUserJson) as Map<String, dynamic>);
        await refreshAll();
      }
    }
    isInitialized = true;
    notifyListeners();
  }

  Future<void> setBaseUrl(String url) async {
    final clean = url.trim().replaceAll(RegExp(r'/+$'), '');
    api.baseUrl = clean;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString('mm_base_url', clean);
    notifyListeners();
  }

  Future<void> login(String email, String password) async {
    isLoading = true;
    errorMessage = null;
    notifyListeners();

    try {
      final (loggedUser, authToken) = await api.login(email, password);
      user = loggedUser;
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString('mm_token', authToken);
      await prefs.setString('mm_user', json.encode(loggedUser.toJson()));
      await refreshAll();
    } catch (e) {
      errorMessage = e.toString().replaceFirst('Exception: ', '');
      rethrow;
    } finally {
      isLoading = false;
      notifyListeners();
    }
  }

  Future<void> logout() async {
    _stopGpsTimer();
    await api.logout();
    user = null;
    summary = null;
    activeSession = null;
    agents = [];
    trackingSessions = [];
    distributorStocks = [];
    agentStocks = [];
    stockMovements = [];
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove('mm_token');
    await prefs.remove('mm_user');
    notifyListeners();
  }

  Future<void> refreshAll() async {
    if (!isAuthenticated) return;
    isLoading = true;
    errorMessage = null;
    notifyListeners();

    try {
      // Load dynamic Status Master silently in parallel
      api.getStatuses().then((grouped) {
        if (grouped.isNotEmpty) StatusMaster.loadFromApiGrouped(grouped);
      }).catchError((_) {});

      final results = await Future.wait([
        api.getSummary(),
        api.getAgents(),
        api.getTrackingSessions(),
        api.getStockOverview(),
        api.getClothingItems(),
        api.getBanners(),
      ]);

      summary = results[0] as FieldSummaryModel;
      final fetchedAgents = results[1] as List<AgentModel>;
      agents = fetchedAgents.map(_applyLocalPartnerMeta).toList();
      trackingSessions = results[2] as List<TrackingSessionModel>;
      final stockData = results[3] as ({
        List<DistributorStockModel> distributorStocks,
        List<AgentStockSummaryModel> agentStocks,
        List<StockMovementModel> movements,
      });
      distributorStocks = stockData.distributorStocks;
      agentStocks = stockData.agentStocks;
      stockMovements = stockData.movements;
      clothingItems = results[4] as List<ClothingItemModel>;
      banners = results[5] as List<BannerModel>;

      await loadPartnerFeedbacks(notify: false);

      activeSession = summary?.activeSession;
      if (activeSession != null && activeSession!.points.isNotEmpty) {
        final last = activeSession!.points.last;
        currentPosition = LatLng(last.latitude, last.longitude);
        _startGpsTimer();
      } else if (agents.isNotEmpty) {
        currentPosition = LatLng(agents.first.latitude, agents.first.longitude);
      } else if (user?.latitude != null && user?.longitude != null) {
        currentPosition = LatLng(user!.latitude!, user!.longitude!);
      }
    } catch (e) {
      errorMessage = e.toString().replaceFirst('Exception: ', '');
    } finally {
      isLoading = false;
      notifyListeners();
    }
  }

  Future<void> syncDeviceGpsIfAllowed() async {
    await syncDeviceGpsWithStatus();
  }

  /// Syncs device GPS and returns a status so screens can show loading or GPS recovery UI.
  Future<GpsSyncStatus> syncDeviceGpsWithStatus() async {
    try {
      final serviceEnabled = await Geolocator.isLocationServiceEnabled();
      if (!serviceEnabled) return GpsSyncStatus.serviceDisabled;
      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied) {
        return GpsSyncStatus.permissionDenied;
      }
      if (permission == LocationPermission.deniedForever) {
        return GpsSyncStatus.permissionDeniedForever;
      }

      // Fast cached fix first so UI updates immediately
      final lastKnown = await Geolocator.getLastKnownPosition();
      if (lastKnown != null) {
        currentPosition = LatLng(lastKnown.latitude, lastKnown.longitude);
        notifyListeners();
      }

      final pos = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 10),
        ),
      );
      currentPosition = LatLng(pos.latitude, pos.longitude);
      notifyListeners();
      return GpsSyncStatus.success;
    } catch (_) {
      // On desktop/simulators without GPS hardware, keep current map pin
      return GpsSyncStatus.failed;
    }
  }

  void movePin(LatLng target) {
    currentPosition = target;
    notifyListeners();
  }

  Future<void> startFieldTracking({String? notes}) async {
    await syncDeviceGpsIfAllowed();
    final session = await api.startTracking(
      currentPosition.latitude,
      currentPosition.longitude,
      notes: notes,
    );
    activeSession = session;
    _startGpsTimer();
    await refreshAll();
  }

  Future<void> logCurrentStepPoint(LatLng nextPos) async {
    currentPosition = nextPos;
    if (activeSession != null) {
      activeSession = await api.addTrackingPoint(
        activeSession!.id,
        nextPos.latitude,
        nextPos.longitude,
      );
      await refreshAll();
    } else {
      notifyListeners();
    }
  }

  Future<void> stopFieldTracking() async {
    _stopGpsTimer();
    if (activeSession == null) return;
    await api.stopTracking(
      activeSession!.id,
      currentPosition.latitude,
      currentPosition.longitude,
    );
    activeSession = null;
    await refreshAll();
  }

  Future<DistanceCheckResult> checkPinDistance(LatLng pos) {
    return api.checkDistance(pos.latitude, pos.longitude);
  }

  Future<String> changePassword({
    required String currentPassword,
    required String newPassword,
    required String confirmPassword,
  }) {
    return api.changePassword(
      currentPassword: currentPassword,
      newPassword: newPassword,
      confirmPassword: confirmPassword,
    );
  }

  Future<(AgentModel, String)> onboardShop({
    required String shopName,
    required String ownerName,
    String? aadhaarNumber,
    required String phone,
    String? secondaryPhone,
    String? email,
    required String address,
    String? addressLine2,
    required String city,
    String? pincode,
    String? district,
    String? state,
    String? gstNumber,
    String? panNumber,
    required LatLng location,
    String? initialNote,
    Uint8List? photoBytes,
    String? photoFilename,
    Uint8List? insidePhotoBytes,
    String? insidePhotoFilename,
    Uint8List? selfieBytes,
    String? selfieFilename,
  }) async {
    final result = await api.submitAgent(
      shopName: shopName,
      ownerName: ownerName,
      aadhaarNumber: aadhaarNumber,
      phone: phone,
      secondaryPhone: secondaryPhone,
      email: email,
      address: address,
      addressLine2: addressLine2,
      city: city,
      pincode: pincode,
      district: district,
      state: state,
      gstNumber: gstNumber,
      panNumber: panNumber,
      latitude: location.latitude,
      longitude: location.longitude,
      trackingSessionId: activeSession?.id,
      initialNote: initialNote,
      photoBytes: photoBytes,
      photoFilename: photoFilename,
      insidePhotoBytes: insidePhotoBytes,
      insidePhotoFilename: insidePhotoFilename,
      selfieBytes: selfieBytes,
      selfieFilename: selfieFilename,
    );
    await refreshAll();
    return result;
  }

  Future<Map<String, String>> reverseGeocode(LatLng pos) {
    return api.reverseGeocode(pos.latitude, pos.longitude);
  }

  AgentModel _applyLocalPartnerMeta(AgentModel agent) {
    if (agent.isPartner) return agent;
    final meta = _localPartnerMeta['${agent.id}'];
    if (meta == null) return agent;
    return agent.copyWith(
      isPartner: true,
      partnerCode: meta['partner_code']?.toString(),
      partnerType: meta['partner_type']?.toString() ?? 'Partner',
      partnerAddedAt: meta['partner_added_at'] != null
          ? DateTime.tryParse(meta['partner_added_at'].toString())
          : DateTime.now(),
    );
  }

  Future<AgentModel> convertToPartner(AgentModel agent, {String partnerType = 'Partner'}) async {
    AgentModel updated;
    try {
      updated = await api.convertAgentToPartner(agent.id, partnerType: partnerType);
    } catch (_) {
      final existingCount = agents.where((a) => a.isPartner).length + _localPartnerMeta.length + 1;
      final generatedCode = 'RPF${existingCount.toString().padLeft(5, '0')}';
      updated = agent.copyWith(
        isPartner: true,
        partnerCode: agent.partnerCode ?? generatedCode,
        partnerType: partnerType,
        partnerAddedAt: DateTime.now(),
      );
    }

    _localPartnerMeta['${agent.id}'] = {
      'partner_code': updated.partnerCode ?? 'RPF00001',
      'partner_type': updated.partnerType ?? partnerType,
      'partner_added_at': (updated.partnerAddedAt ?? DateTime.now()).toIso8601String(),
    };
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString('mm_local_partners', json.encode(_localPartnerMeta));

    agents = agents.map((a) => a.id == agent.id ? updated : a).toList();
    notifyListeners();
    return updated;
  }

  Future<AgentModel> fetchAgentDetail(int agentId) async {
    final agent = await api.getAgentDetail(agentId);
    return _applyLocalPartnerMeta(agent);
  }

  Future<void> postDiscussionMessage(int agentId, String message) async {
    await api.sendDiscussion(agentId, message);
    await refreshAll();
  }

  Future<AgentModel> updatePartner(AgentModel partner, Map<String, dynamic> fields) async {
    AgentModel updated;
    try {
      updated = await api.updateAgent(partner.id, fields);
    } catch (_) {
      updated = partner.copyWith(
        shopName: fields['shop_name']?.toString(),
        ownerName: fields['owner_name']?.toString(),
        phone: fields['phone']?.toString(),
        address: fields['address']?.toString(),
        city: fields['city']?.toString(),
        district: fields['district']?.toString(),
        state: fields['state']?.toString(),
        pincode: fields['pincode']?.toString(),
        gstNumber: fields['gst_number']?.toString(),
        partnerType: fields['partner_type']?.toString(),
      );
    }
    agents = agents.map((a) => a.id == partner.id ? _applyLocalPartnerMeta(updated) : a).toList();
    notifyListeners();
    return updated;
  }

  Future<AgentModel> togglePartnerBlock(AgentModel partner) async {
    AgentModel updated;
    try {
      updated = await api.toggleAgentBlock(partner.id);
    } catch (_) {
      final newStatus = partner.isDisabled ? 'approved' : 'disabled';
      updated = partner.copyWith(status: newStatus);
    }
    agents = agents.map((a) => a.id == partner.id ? _applyLocalPartnerMeta(updated) : a).toList();
    notifyListeners();
    return updated;
  }

  Future<void> loadPartnerFeedbacks({bool notify = true}) async {
    try {
      final remote = await api.getPartnerFeedbacks();
      partnerFeedbacks = remote;
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(
        'mm_partner_feedbacks',
        json.encode(remote.map((e) => e.toJson()).toList()),
      );
    } catch (_) {
      final prefs = await SharedPreferences.getInstance();
      final raw = prefs.getString('mm_partner_feedbacks');
      if (raw != null && raw.isNotEmpty) {
        try {
          final list = json.decode(raw) as List;
          partnerFeedbacks = list
              .map((e) => PartnerFeedbackModel.fromJson(Map<String, dynamic>.from(e as Map)))
              .toList();
        } catch (_) {}
      }
    }
    if (notify) notifyListeners();
  }

  Future<PartnerFeedbackModel> submitPartnerFeedback({
    required AgentModel partner,
    required String subject,
    required String review,
    Uint8List? attachmentBytes,
    String? attachmentFilename,
  }) async {
    PartnerFeedbackModel created;
    try {
      created = await api.submitPartnerFeedback(
        agentId: partner.id,
        subject: subject,
        review: review,
        attachmentBytes: attachmentBytes,
        attachmentFilename: attachmentFilename,
      );
    } catch (_) {
      created = PartnerFeedbackModel(
        id: DateTime.now().millisecondsSinceEpoch.toString(),
        partnerId: partner.id,
        partnerCode: partner.partnerCode ?? partner.agentCode,
        shopName: partner.shopName,
        ownerName: partner.ownerName,
        subject: subject,
        review: review,
        status: 'New',
        attachmentName: attachmentFilename,
        attachmentSizeBytes: attachmentBytes?.length ?? 0,
        createdAt: DateTime.now(),
      );
    }

    partnerFeedbacks = [created, ...partnerFeedbacks];
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(
      'mm_partner_feedbacks',
      json.encode(partnerFeedbacks.map((e) => e.toJson()).toList()),
    );
    notifyListeners();
    return created;
  }

  Future<String> transferStock({
    required int agentId,
    required int clothingItemId,
    required int quantity,
    String? notes,
  }) async {
    final msg = await api.transferStockToAgent(
      agentId: agentId,
      clothingItemId: clothingItemId,
      quantity: quantity,
      notes: notes,
    );
    await refreshAll();
    return msg;
  }

  Future<String> recordSale({
    required int agentId,
    required int clothingItemId,
    required int quantity,
    String? notes,
  }) async {
    final msg = await api.recordAgentSale(
      agentId: agentId,
      clothingItemId: clothingItemId,
      quantity: quantity,
      notes: notes,
    );
    await refreshAll();
    return msg;
  }

  Future<void> fetchUsers({String? role, String? search}) async {
    isLoadingUsers = true;
    notifyListeners();
    try {
      final res = await api.getUsers(role: role, search: search);
      managedUsers = res['users'] as List<ManagedUser>;
      userStats = res['stats'] as UserStatsModel;
    } catch (e) {
      errorMessage = e.toString().replaceFirst('Exception: ', '');
    } finally {
      isLoadingUsers = false;
      notifyListeners();
    }
  }

  Future<ManagedUser> createDistributor(Map<String, dynamic> data) async {
    final newUser = await api.createDistributor(data);
    await fetchUsers();
    return newUser;
  }

  Future<ManagedUser> toggleUserStatus(int userId) async {
    final updated = await api.toggleUserStatus(userId);
    final idx = managedUsers.indexWhere((u) => u.id == userId);
    if (idx != -1) {
      managedUsers[idx] = updated;
      notifyListeners();
    }
    return updated;
  }

  void _startGpsTimer() {
    _stopGpsTimer();
    _gpsTimer = Timer.periodic(const Duration(seconds: 20), (_) async {
      if (activeSession == null) return;
      final before = currentPosition;
      await syncDeviceGpsIfAllowed();
      if (currentPosition.latitude != before.latitude || currentPosition.longitude != before.longitude) {
        try {
          activeSession = await api.addTrackingPoint(
            activeSession!.id,
            currentPosition.latitude,
            currentPosition.longitude,
          );
          notifyListeners();
        } catch (_) {}
      }
    });
  }

  void _stopGpsTimer() {
    _gpsTimer?.cancel();
    _gpsTimer = null;
  }

  @override
  void dispose() {
    _stopGpsTimer();
    super.dispose();
  }
}

import 'dart:convert';
import 'dart:typed_data';
import 'package:http/http.dart' as http;
import '../models/distributor_models.dart';

class DistanceCheckResult {
  final int minDistanceM;
  final bool isClear;
  final String verificationBadge;
  final String status;
  final bool canContinue;
  final String message;
  final bool isWithinTerritory;
  final String? conflictShopName;
  final double? conflictDistanceM;
  final double? distanceFromHubKm;
  final String? territoryName;
  final String? territoryType;
  final List<dynamic>? coveragePolygon;
  final double? hubLatitude;
  final double? hubLongitude;
  final double? hubRadiusKm;
  final String? currentLocationName;
  final String? city;
  final String? district;
  final String? state;
  final String? pincode;

  DistanceCheckResult({
    required this.minDistanceM,
    required this.isClear,
    required this.verificationBadge,
    this.status = 'green',
    this.canContinue = true,
    this.message = 'Location Access Okay',
    this.isWithinTerritory = true,
    this.conflictShopName,
    this.conflictDistanceM,
    this.distanceFromHubKm,
    this.territoryName,
    this.territoryType,
    this.coveragePolygon,
    this.hubLatitude,
    this.hubLongitude,
    this.hubRadiusKm,
    this.currentLocationName,
    this.city,
    this.district,
    this.state,
    this.pincode,
  });

  bool get isGreen => status == 'green';
  bool get isYellow => status == 'yellow';
  bool get isRed => status == 'red';

  factory DistanceCheckResult.fromJson(Map<String, dynamic> json) {
    final conflict = json['nearest_conflict'] as Map<String, dynamic>?;
    final badge = (json['status'] ?? json['verification_badge'] ?? 'green').toString().toLowerCase();
    final canCont = json['can_continue'] != null
        ? (json['can_continue'] == true)
        : (badge != 'red');

    return DistanceCheckResult(
      minDistanceM: (json['min_distance_m'] as num?)?.toInt() ?? 500,
      isClear: json['is_clear'] == true,
      verificationBadge: badge,
      status: badge,
      canContinue: canCont,
      message: json['message'] ?? (badge == 'red' ? 'This partner is not in your area.' : 'Location Access Okay'),
      isWithinTerritory: json['is_within_territory'] ?? (badge != 'red'),
      conflictShopName: conflict?['shop_name'],
      conflictDistanceM: (conflict?['distance_m'] as num?)?.toDouble(),
      distanceFromHubKm: (json['distance_from_hub_km'] as num?)?.toDouble(),
      territoryName: json['territory_name']?.toString(),
      territoryType: json['territory_type']?.toString(),
      coveragePolygon: json['coverage_polygon'] is List ? json['coverage_polygon'] as List : null,
      hubLatitude: (json['hub_latitude'] as num?)?.toDouble(),
      hubLongitude: (json['hub_longitude'] as num?)?.toDouble(),
      hubRadiusKm: (json['hub_radius_km'] as num?)?.toDouble(),
      currentLocationName: json['current_location_name']?.toString(),
      city: json['city']?.toString(),
      district: json['district']?.toString(),
      state: json['state']?.toString(),
      pincode: json['pincode']?.toString(),
    );
  }
}

class DistributorApiService {
  static String defaultBaseUrl() {
    return 'https://admin-radeyon.duckdns.org/api';
  }

  String baseUrl = defaultBaseUrl();
  String? token;

  Map<String, String> _headers({bool jsonBody = true}) {
    final map = <String, String>{'Accept': 'application/json'};
    if (jsonBody) map['Content-Type'] = 'application/json';
    if (token != null && token!.isNotEmpty) {
      map['Authorization'] = 'Bearer $token';
    }
    return map;
  }

  Future<(DistributorUser, String)> login(String loginId, String password) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/login'),
          headers: _headers(),
          body: json.encode({'login': loginId, 'password': password}),
        )
        .timeout(const Duration(seconds: 10));

    final body = json.decode(res.body) as Map<String, dynamic>;
    if (res.statusCode != 200 || body['success'] != true) {
      throw Exception(body['message'] ?? 'Login failed');
    }

    final data = body['data'] as Map<String, dynamic>;
    final user = DistributorUser.fromJson(data['user'] as Map<String, dynamic>);
    final authToken = data['token'] as String;
    token = authToken;
    return (user, authToken);
  }

  Future<void> logout() async {
    try {
      await http.post(Uri.parse('$baseUrl/logout'), headers: _headers()).timeout(const Duration(seconds: 5));
    } catch (_) {}
    token = null;
  }

  Future<Map<String, dynamic>> getStatuses() async {
    final res = await http
        .get(Uri.parse('$baseUrl/statuses'), headers: _headers())
        .timeout(const Duration(seconds: 6));
    final body = _decode(res);
    return (body['grouped'] as Map<String, dynamic>?) ?? {};
  }

  Future<FieldSummaryModel> getSummary() async {
    final res = await http.get(Uri.parse('$baseUrl/distributor/summary'), headers: _headers()).timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return FieldSummaryModel.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<List<TrackingSessionModel>> getTrackingSessions() async {
    final res = await http.get(Uri.parse('$baseUrl/tracking/sessions'), headers: _headers()).timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return (body['data'] as List).map((e) => TrackingSessionModel.fromJson(e as Map<String, dynamic>)).toList();
  }

  Future<TrackingSessionModel> startTracking(double lat, double lng, {String? notes}) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/tracking/start'),
          headers: _headers(),
          body: json.encode({'latitude': lat, 'longitude': lng, 'notes': notes}),
        )
        .timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return TrackingSessionModel.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<TrackingSessionModel> addTrackingPoint(int sessionId, double lat, double lng) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/tracking/$sessionId/point'),
          headers: _headers(),
          body: json.encode({'latitude': lat, 'longitude': lng, 'accuracy_m': 8}),
        )
        .timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return TrackingSessionModel.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<TrackingSessionModel> stopTracking(int sessionId, double lat, double lng) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/tracking/$sessionId/stop'),
          headers: _headers(),
          body: json.encode({'latitude': lat, 'longitude': lng}),
        )
        .timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return TrackingSessionModel.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<List<AgentModel>> getAgents({
    String? status,
    DateTime? fromDate,
    DateTime? toDate,
    String? area,
    String? search,
    bool visitOnly = false,
  }) async {
    final result = await getAgentsPaginated(
      status: status,
      fromDate: fromDate,
      toDate: toDate,
      area: area,
      search: search,
      visitOnly: visitOnly,
      paginated: false,
    );
    return result.items;
  }

  Future<({List<AgentModel> items, bool hasMore, int total})> getAgentsPaginated({
    int page = 1,
    int perPage = 20,
    bool paginated = true,
    String? status,
    DateTime? fromDate,
    DateTime? toDate,
    String? area,
    String? search,
    bool visitOnly = false,
  }) async {
    final params = <String, String>{};
    if (paginated) {
      params['page'] = '$page';
      params['per_page'] = '$perPage';
    }
    if (visitOnly) params['visit_only'] = '1';
    if (status != null && status.isNotEmpty && status != 'all') params['status'] = status;
    if (area != null && area.isNotEmpty && area != 'all') params['area'] = area;
    if (search != null && search.trim().isNotEmpty) params['search'] = search.trim();
    if (fromDate != null) params['from_date'] = fromDate.toIso8601String().split('T').first;
    if (toDate != null) params['to_date'] = toDate.toIso8601String().split('T').first;

    final uri = Uri.parse('$baseUrl/agents').replace(
      queryParameters: params.isEmpty ? null : params,
    );
    final res = await http.get(uri, headers: _headers()).timeout(const Duration(seconds: 8));
    final body = _decode(res);
    final items = (body['data'] as List).map((e) => AgentModel.fromJson(e as Map<String, dynamic>)).toList();
    final meta = body['meta'] as Map<String, dynamic>?;
    return (
      items: items,
      hasMore: meta?['has_more'] == true,
      total: (meta?['total'] as num?)?.toInt() ?? items.length,
    );
  }

  Future<({List<AgentModel> items, bool hasMore, int total})> getBecomeFamilyVisits({
    int page = 1,
    int perPage = 10,
    String? search,
    DateTime? fromDate,
    DateTime? toDate,
  }) async {
    final params = <String, String>{
      'page': '$page',
      'per_page': '$perPage',
    };
    if (search != null && search.trim().isNotEmpty) {
      params['search'] = search.trim();
    }
    if (fromDate != null) {
      params['from_date'] =
          '${fromDate.year}-${fromDate.month.toString().padLeft(2, '0')}-${fromDate.day.toString().padLeft(2, '0')}';
    }
    if (toDate != null) {
      params['to_date'] =
          '${toDate.year}-${toDate.month.toString().padLeft(2, '0')}-${toDate.day.toString().padLeft(2, '0')}';
    }

    final uri = Uri.parse('$baseUrl/become-family/visits').replace(queryParameters: params);
    final res = await http.get(uri, headers: _headers()).timeout(const Duration(seconds: 8));
    final body = _decode(res);
    final items = (body['data'] as List)
        .map((e) => AgentModel.fromJson(e as Map<String, dynamic>))
        .toList();
    final meta = body['meta'] as Map<String, dynamic>? ?? {};
    return (
      items: items,
      hasMore: meta['has_more'] == true,
      total: (meta['total'] as num?)?.toInt() ?? items.length,
    );
  }

  Future<({List<AgentModel> items, bool hasMore, int total})> getSeeYourFamilyPartners({
    int page = 1,
    int perPage = 10,
    String? search,
    String status = 'all',
  }) async {
    final params = <String, String>{
      'page': '$page',
      'per_page': '$perPage',
      'status': status,
    };
    if (search != null && search.trim().isNotEmpty) {
      params['search'] = search.trim();
    }
    final uri = Uri.parse('$baseUrl/see-your-family/partners').replace(queryParameters: params);
    final res = await http.get(uri, headers: _headers()).timeout(const Duration(seconds: 8));
    final body = _decode(res);
    final items = (body['data'] as List)
        .map((e) => AgentModel.fromJson(e as Map<String, dynamic>))
        .toList();
    final meta = body['meta'] as Map<String, dynamic>? ?? {};
    return (
      items: items,
      hasMore: meta['has_more'] == true,
      total: (meta['total'] as num?)?.toInt() ?? items.length,
    );
  }

  Future<DistanceCheckResult> checkDistance(double lat, double lng) async {
    final uri = Uri.parse('$baseUrl/agents/check-distance').replace(
      queryParameters: {'latitude': lat.toString(), 'longitude': lng.toString()},
    );
    final res = await http.get(uri, headers: _headers()).timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return DistanceCheckResult.fromJson(body['data'] as Map<String, dynamic>);
  }

  /// Reverse geocode coordinates to structured address parts (city, district, state, pincode)
  Future<Map<String, String>> reverseGeocode(double lat, double lng) async {
    try {
      final uri = Uri.parse('$baseUrl/distributor/reverse-geocode').replace(
        queryParameters: {'latitude': lat.toString(), 'longitude': lng.toString()},
      );
      final res = await http.get(uri, headers: _headers()).timeout(const Duration(seconds: 5));
      if (res.statusCode == 200) {
        final body = json.decode(res.body);
        final data = body['data'] as Map<String, dynamic>?;
        if (data != null) {
          return {
            'formatted_address': data['formatted_address']?.toString() ?? '',
            'city': data['city']?.toString() ?? '',
            'district': data['district']?.toString() ?? '',
            'state': data['state']?.toString() ?? '',
            'pincode': data['pincode']?.toString() ?? '',
          };
        }
      }
    } catch (_) {}

    // Fallback directly to Nominatim
    try {
      final uri = Uri.parse('https://nominatim.openstreetmap.org/reverse?lat=$lat&lon=$lng&format=json');
      final res = await http.get(uri, headers: {'User-Agent': 'RedyonApp/1.0'}).timeout(const Duration(seconds: 4));
      if (res.statusCode == 200) {
        final body = json.decode(res.body);
        final addr = body['address'] as Map<String, dynamic>? ?? {};
        return {
          'formatted_address': body['display_name']?.toString() ?? '',
          'city': (addr['city'] ?? addr['town'] ?? addr['village'] ?? addr['municipality'] ?? addr['suburb'] ?? '').toString(),
          'district': (addr['state_district'] ?? addr['county'] ?? addr['district'] ?? '').toString(),
          'state': (addr['state'] ?? '').toString(),
          'pincode': (addr['postcode'] ?? '').toString(),
        };
      }
    } catch (_) {}

    return {};
  }

  Future<(AgentModel, String)> submitAgent({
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
    required double latitude,
    required double longitude,
    int? trackingSessionId,
    String? initialNote,
    Uint8List? photoBytes,
    String? photoFilename,
    Uint8List? insidePhotoBytes,
    String? insidePhotoFilename,
    Uint8List? selfieBytes,
    String? selfieFilename,
  }) async {
    final req = http.MultipartRequest('POST', Uri.parse('$baseUrl/distributor/visits'));
    req.headers.addAll(_headers(jsonBody: false));
    req.fields['shop_name'] = shopName;
    req.fields['owner_name'] = ownerName;
    if (aadhaarNumber != null && aadhaarNumber.trim().isNotEmpty) {
      req.fields['aadhaar_number'] = aadhaarNumber.trim();
    }
    req.fields['phone'] = phone;
    if (secondaryPhone != null && secondaryPhone.trim().isNotEmpty) {
      req.fields['secondary_phone'] = secondaryPhone.trim();
    }
    if (email != null && email.trim().isNotEmpty) {
      req.fields['email'] = email.trim();
    }
    req.fields['address'] = address;
    if (addressLine2 != null && addressLine2.trim().isNotEmpty) {
      req.fields['address_line_2'] = addressLine2.trim();
    }
    req.fields['city'] = city;
    if (pincode != null && pincode.trim().isNotEmpty) {
      req.fields['pincode'] = pincode.trim();
    }
    if (district != null && district.trim().isNotEmpty) {
      req.fields['district'] = district.trim();
    }
    if (state != null && state.trim().isNotEmpty) {
      req.fields['state'] = state.trim();
    }
    if (gstNumber != null && gstNumber.trim().isNotEmpty) {
      req.fields['gst_number'] = gstNumber.trim();
    }
    if (panNumber != null && panNumber.trim().isNotEmpty) {
      req.fields['pan_number'] = panNumber.trim();
    }
    req.fields['latitude'] = latitude.toString();
    req.fields['longitude'] = longitude.toString();
    if (trackingSessionId != null) {
      req.fields['tracking_session_id'] = trackingSessionId.toString();
    }
    if (initialNote != null && initialNote.trim().isNotEmpty) {
      req.fields['initial_note'] = initialNote.trim();
    }
    if (photoBytes != null && photoBytes.isNotEmpty) {
      req.files.add(http.MultipartFile.fromBytes(
        'shop_photo',
        photoBytes,
        filename: photoFilename ?? 'shop_photo.jpg',
      ));
    }
    final insideBytes = insidePhotoBytes ?? selfieBytes;
    final insideFilename = insidePhotoFilename ?? selfieFilename ?? 'shop_inside.jpg';
    if (insideBytes != null && insideBytes.isNotEmpty) {
      req.files.add(http.MultipartFile.fromBytes(
        'shop_inside_photo',
        insideBytes,
        filename: insideFilename,
      ));
      req.files.add(http.MultipartFile.fromBytes(
        'selfie_photo',
        insideBytes,
        filename: insideFilename,
      ));
    }

    final streamed = await req.send().timeout(const Duration(seconds: 15));
    final res = await http.Response.fromStream(streamed);
    final body = _decode(res);
    return (
      AgentModel.fromJson(body['data'] as Map<String, dynamic>),
      (body['message'] as String?) ?? 'Visit submitted',
    );
  }

  Future<List<AgentModel>> getVisits() async {
    final res = await http.get(Uri.parse('$baseUrl/distributor/visits'), headers: _headers()).timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return (body['data'] as List).map((e) => AgentModel.fromJson(e as Map<String, dynamic>)).toList();
  }

  Future<AgentModel> getAgentDetail(int agentId) async {
    final res = await http.get(Uri.parse('$baseUrl/agents/$agentId'), headers: _headers()).timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return AgentModel.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<AgentDiscussionModel> sendDiscussion(int agentId, String message) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/agents/$agentId/discussions'),
          headers: _headers(),
          body: json.encode({'message': message}),
        )
        .timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return AgentDiscussionModel.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<AgentModel> convertAgentToPartner(int agentId, {String partnerType = 'Partner'}) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/agents/$agentId/convert-partner'),
          headers: _headers(),
          body: json.encode({'partner_type': partnerType}),
        )
        .timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return AgentModel.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<AgentModel> updateAgent(int agentId, Map<String, dynamic> fields) async {
    final res = await http
        .put(
          Uri.parse('$baseUrl/agents/$agentId'),
          headers: _headers(),
          body: json.encode(fields),
        )
        .timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return AgentModel.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<AgentModel> toggleAgentBlock(int agentId) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/agents/$agentId/toggle-block'),
          headers: _headers(),
        )
        .timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return AgentModel.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<List<PartnerFeedbackModel>> getPartnerFeedbacks() async {
    final res = await http
        .get(Uri.parse('$baseUrl/partner-feedbacks'), headers: _headers())
        .timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return (body['data'] as List)
        .map((e) => PartnerFeedbackModel.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  Future<PartnerFeedbackModel> submitPartnerFeedback({
    required int agentId,
    required String subject,
    required String review,
    Uint8List? attachmentBytes,
    String? attachmentFilename,
  }) async {
    final req = http.MultipartRequest('POST', Uri.parse('$baseUrl/partner-feedbacks'));
    req.headers.addAll(_headers(jsonBody: false));
    req.fields['agent_id'] = '$agentId';
    req.fields['subject'] = subject;
    req.fields['review'] = review;
    if (attachmentBytes != null && attachmentBytes.isNotEmpty) {
      req.files.add(
        http.MultipartFile.fromBytes(
          'attachment',
          attachmentBytes,
          filename: attachmentFilename ?? 'feedback_attachment.jpg',
        ),
      );
    }
    final streamed = await req.send().timeout(const Duration(seconds: 15));
    final res = await http.Response.fromStream(streamed);
    final body = _decode(res);
    return PartnerFeedbackModel.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<List<ClothingItemModel>> getClothingItems() async {
    final res = await http.get(Uri.parse('$baseUrl/clothing'), headers: _headers()).timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return (body['data'] as List).map((e) => ClothingItemModel.fromJson(e as Map<String, dynamic>)).toList();
  }

  Future<({
    List<DistributorStockModel> distributorStocks,
    List<AgentStockSummaryModel> agentStocks,
    List<StockMovementModel> movements,
  })> getStockOverview() async {
    final res = await http.get(Uri.parse('$baseUrl/stock/overview'), headers: _headers()).timeout(const Duration(seconds: 8));
    final body = _decode(res);
    final data = body['data'] as Map<String, dynamic>;

    return (
      distributorStocks: (data['distributor_stocks'] as List)
          .map((e) => DistributorStockModel.fromJson(e as Map<String, dynamic>))
          .toList(),
      agentStocks: (data['agent_stocks'] as List)
          .map((e) => AgentStockSummaryModel.fromJson(e as Map<String, dynamic>))
          .toList(),
      movements: (data['recent_movements'] as List)
          .map((e) => StockMovementModel.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }

  Future<String> transferStockToAgent({
    required int agentId,
    required int clothingItemId,
    required int quantity,
    String? notes,
  }) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/stock/transfer'),
          headers: _headers(),
          body: json.encode({
            'agent_id': agentId,
            'clothing_item_id': clothingItemId,
            'quantity': quantity,
            'notes': notes,
          }),
        )
        .timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return (body['message'] as String?) ?? 'Stock transferred';
  }

  Future<String> recordAgentSale({
    required int agentId,
    required int clothingItemId,
    required int quantity,
    String? notes,
  }) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/stock/agent-sale'),
          headers: _headers(),
          body: json.encode({
            'agent_id': agentId,
            'clothing_item_id': clothingItemId,
            'quantity': quantity,
            'notes': notes,
          }),
        )
        .timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return (body['message'] as String?) ?? 'Sale recorded';
  }

  Future<Map<String, dynamic>> getUsers({String? role, String? search}) async {
    final params = <String, String>{};
    if (role != null && role.isNotEmpty && role != 'all') {
      params['role'] = role;
    }
    if (search != null && search.trim().isNotEmpty) {
      params['q'] = search.trim();
    }

    final uri = Uri.parse('$baseUrl/users').replace(queryParameters: params.isNotEmpty ? params : null);
    final res = await http.get(uri, headers: _headers(jsonBody: false)).timeout(const Duration(seconds: 8));
    final body = _decode(res);
    final data = body['data'] as Map<String, dynamic>;

    final users = (data['users'] as List? ?? [])
        .map((e) => ManagedUser.fromJson(e as Map<String, dynamic>))
        .toList();
    final stats = UserStatsModel.fromJson(data['stats'] as Map<String, dynamic>? ?? {});

    return {
      'users': users,
      'stats': stats,
    };
  }

  Future<ManagedUser> createDistributor(Map<String, dynamic> data) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/distributors'),
          headers: _headers(),
          body: json.encode(data),
        )
        .timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return ManagedUser.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<ManagedUser> toggleUserStatus(int userId) async {
    final res = await http
        .patch(
          Uri.parse('$baseUrl/users/$userId/toggle-status'),
          headers: _headers(),
        )
        .timeout(const Duration(seconds: 8));
    final body = _decode(res);
    return ManagedUser.fromJson(body['data'] as Map<String, dynamic>);
  }

  Future<List<BannerModel>> getBanners() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/banners'), headers: _headers())
          .timeout(const Duration(seconds: 6));
      if (res.statusCode >= 400) return [];
      final body = json.decode(res.body) as Map<String, dynamic>;
      final list = (body['banners'] as List?) ?? [];
      return list.map((e) => BannerModel.fromJson(e as Map<String, dynamic>)).toList();
    } catch (_) {
      return [];
    }
  }

  Future<String> changePassword({
    required String currentPassword,
    required String newPassword,
    required String confirmPassword,
  }) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/change-password'),
          headers: _headers(),
          body: json.encode({
            'current_password': currentPassword,
            'new_password': newPassword,
            'new_password_confirmation': confirmPassword,
          }),
        )
        .timeout(const Duration(seconds: 10));
    final body = _decode(res);
    return body['message']?.toString() ?? 'Password updated successfully.';
  }

  Future<({List<Map<String, dynamic>> orders, bool hasMore, int total})> listPartnerOrders({
    int page = 1,
    int perPage = 10,
    String status = 'all',
    String search = '',
  }) async {
    final params = <String, String>{
      'page': page.toString(),
      'per_page': perPage.toString(),
      if (status.isNotEmpty && status != 'all') 'status': status,
      if (search.trim().isNotEmpty) 'search': search.trim(),
    };
    final uri = Uri.parse('$baseUrl/distributor/orders').replace(queryParameters: params);
    final res = await http.get(uri, headers: _headers()).timeout(const Duration(seconds: 10));
    final body = _decode(res);
    final list = (body['data'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
    final meta = body['meta'] as Map<String, dynamic>?;
    final hasMore = meta != null ? (meta['has_more'] == true) : false;
    final total = meta != null ? ((meta['total'] as num?)?.toInt() ?? list.length) : list.length;
    return (orders: list, hasMore: hasMore, total: total);
  }

  Future<Map<String, dynamic>> updatePartnerOrder(
    int orderId, {
    String? status,
    String? statusRemark,
    String? notes,
    List<Map<String, int>>? items,
    String? discountType,
    double? discountValue,
    double? shippingCharge,
  }) async {
    final payload = <String, dynamic>{};
    if (status != null) payload['status'] = status;
    if (statusRemark != null) payload['status_remark'] = statusRemark;
    if (notes != null) payload['notes'] = notes;
    if (items != null) payload['items'] = items;
    if (discountType != null) payload['discount_type'] = discountType;
    if (discountValue != null) payload['discount_value'] = discountValue;
    if (shippingCharge != null) payload['shipping_charge'] = shippingCharge;

    final res = await http
        .patch(
          Uri.parse('$baseUrl/distributor/orders/$orderId'),
          headers: _headers(),
          body: json.encode(payload),
        )
        .timeout(const Duration(seconds: 12));
    return _decode(res);
  }

  String invoicePdfUrl(int orderId) {
    final t = Uri.encodeComponent(token ?? '');
    return '$baseUrl/distributor/orders/$orderId/invoice-pdf?token=$t';
  }

  String partnerCertificatePdfUrl(int partnerId) {
    final t = Uri.encodeComponent(token ?? '');
    return '$baseUrl/distributor/partners/$partnerId/certificate-pdf?token=$t';
  }

  Future<Map<String, dynamic>> getPurchases({
    int page = 1,
    int perPage = 10,
    String status = 'all',
    String search = '',
    DateTime? fromDate,
    DateTime? toDate,
  }) async {
    String fmtYmd(DateTime d) =>
        '${d.year.toString().padLeft(4, '0')}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';

    final params = <String, String>{
      'page': '$page',
      'per_page': '$perPage',
      'status': status,
    };
    if (search.trim().isNotEmpty) {
      params['search'] = search.trim();
    }
    if (fromDate != null) {
      params['from_date'] = fmtYmd(fromDate);
    }
    if (toDate != null) {
      params['to_date'] = fmtYmd(toDate);
    }
    final uri = Uri.parse('$baseUrl/distributor/purchases').replace(queryParameters: params);
    final res = await http.get(uri, headers: _headers()).timeout(const Duration(seconds: 12));
    return _decode(res);
  }

  Future<Map<String, dynamic>> createPurchase({
    required List<Map<String, int>> items,
    String? notes,
  }) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/distributor/purchases'),
          headers: _headers(),
          body: json.encode({
            'items': items,
            if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
          }),
        )
        .timeout(const Duration(seconds: 12));
    return _decode(res);
  }

  Future<Map<String, dynamic>> updatePurchase({
    required int purchaseId,
    required List<Map<String, int>> items,
    String? notes,
  }) async {
    final res = await http
        .put(
          Uri.parse('$baseUrl/distributor/purchases/$purchaseId'),
          headers: _headers(),
          body: json.encode({
            'items': items,
            if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
          }),
        )
        .timeout(const Duration(seconds: 12));
    return _decode(res);
  }

  Future<Map<String, dynamic>> requestPurchaseEdit({
    required int purchaseId,
    required String reason,
  }) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/distributor/purchases/$purchaseId/edit-request'),
          headers: _headers(),
          body: json.encode({'reason': reason.trim()}),
        )
        .timeout(const Duration(seconds: 10));
    return _decode(res);
  }

  String purchasePdfUrl(int purchaseId) {
    final t = Uri.encodeComponent(token ?? '');
    return '$baseUrl/distributor/purchases/$purchaseId/pdf?token=$t';
  }

  Future<Map<String, dynamic>> getExchanges() async {
    final res = await http
        .get(Uri.parse('$baseUrl/distributor/exchanges'), headers: _headers())
        .timeout(const Duration(seconds: 12));
    return _decode(res);
  }

  Future<Map<String, dynamic>> createExchange({
    required List<Map<String, dynamic>> items,
    String? wantedItemNote,
    List<String> photoPaths = const [],
    String? videoPath,
  }) async {
    final req = http.MultipartRequest('POST', Uri.parse('$baseUrl/distributor/exchanges'));
    if (token != null && token!.isNotEmpty) {
      req.headers['Authorization'] = 'Bearer $token';
    }
    req.headers['Accept'] = 'application/json';
    req.fields['items'] = json.encode(items);
    if (wantedItemNote != null && wantedItemNote.trim().isNotEmpty) {
      req.fields['wanted_item_note'] = wantedItemNote.trim();
    }
    for (final path in photoPaths) {
      if (path.isNotEmpty) {
        req.files.add(await http.MultipartFile.fromPath('photos[]', path));
      }
    }
    if (videoPath != null && videoPath.isNotEmpty) {
      req.files.add(await http.MultipartFile.fromPath('video', videoPath));
    }
    final streamed = await req.send().timeout(const Duration(seconds: 30));
    final res = await http.Response.fromStream(streamed);
    return _decode(res);
  }

  Future<Map<String, dynamic>> updateExchange({
    required int exchangeId,
    required List<Map<String, dynamic>> items,
    String? wantedItemNote,
    List<String> photoPaths = const [],
    String? videoPath,
  }) async {
    final req = http.MultipartRequest('POST', Uri.parse('$baseUrl/distributor/exchanges/$exchangeId'));
    if (token != null && token!.isNotEmpty) {
      req.headers['Authorization'] = 'Bearer $token';
    }
    req.headers['Accept'] = 'application/json';
    req.fields['_method'] = 'PATCH';
    req.fields['items'] = json.encode(items);
    if (wantedItemNote != null && wantedItemNote.trim().isNotEmpty) {
      req.fields['wanted_item_note'] = wantedItemNote.trim();
    }
    for (final path in photoPaths) {
      if (path.isNotEmpty) {
        req.files.add(await http.MultipartFile.fromPath('photos[]', path));
      }
    }
    if (videoPath != null && videoPath.isNotEmpty) {
      req.files.add(await http.MultipartFile.fromPath('video', videoPath));
    }
    final streamed = await req.send().timeout(const Duration(seconds: 30));
    final res = await http.Response.fromStream(streamed);
    return _decode(res);
  }

  Future<Map<String, dynamic>> requestExchange({
    required int exchangeId,
    required int offeredClothingItemId,
    required int offeredQuantity,
    String? requestNote,
  }) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/distributor/exchanges/$exchangeId/request'),
          headers: _headers(),
          body: json.encode({
            'offered_clothing_item_id': offeredClothingItemId,
            'offered_quantity': offeredQuantity,
            if (requestNote != null && requestNote.trim().isNotEmpty) 'request_note': requestNote.trim(),
          }),
        )
        .timeout(const Duration(seconds: 12));
    return _decode(res);
  }

  Future<Map<String, dynamic>> respondExchange({
    required int exchangeId,
    required String action,
  }) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/distributor/exchanges/$exchangeId/respond'),
          headers: _headers(),
          body: json.encode({'action': action}),
        )
        .timeout(const Duration(seconds: 12));
    return _decode(res);
  }

  Future<Map<String, dynamic>> cancelExchange(int exchangeId) async {
    final res = await http
        .delete(Uri.parse('$baseUrl/distributor/exchanges/$exchangeId'), headers: _headers())
        .timeout(const Duration(seconds: 12));
    return _decode(res);
  }

  Future<Map<String, dynamic>> updateExchangeSaleStatus({
    required int exchangeId,
    required String status,
  }) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/distributor/exchanges/$exchangeId/status'),
          headers: _headers(),
          body: json.encode({'status': status}),
        )
        .timeout(const Duration(seconds: 12));
    return _decode(res);
  }

  Future<Map<String, dynamic>> requestOrderEdit({
    required int orderId,
    required String reason,
  }) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/distributor/orders/$orderId/edit-request'),
          headers: _headers(),
          body: json.encode({'reason': reason.trim()}),
        )
        .timeout(const Duration(seconds: 10));
    return _decode(res);
  }

  Future<Map<String, dynamic>> createPartnerOrder({
    required int agentId,
    String orderType = 'ready',
    required List<Map<String, int>> items,
    String discountType = 'none',
    double discountValue = 0,
    double shippingCharge = 0,
    String? notes,
  }) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/distributor/orders'),
          headers: _headers(),
          body: json.encode({
            'agent_id': agentId,
            'order_type': orderType,
            'items': items,
            'discount_type': discountType,
            'discount_value': discountValue,
            'shipping_charge': shippingCharge,
            if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
          }),
        )
        .timeout(const Duration(seconds: 12));
    return _decode(res);
  }

  Future<List<Map<String, dynamic>>> searchPlaces(
    String query, {
    double? lat,
    double? lng,
  }) async {
    final params = <String, String>{'q': query};
    if (lat != null) params['lat'] = lat.toString();
    if (lng != null) params['lng'] = lng.toString();

    final uri = Uri.parse('$baseUrl/distributor/places/search').replace(queryParameters: params);
    final res = await http.get(uri, headers: _headers()).timeout(const Duration(seconds: 7));
    final body = json.decode(res.body) as Map<String, dynamic>;
    if (res.statusCode >= 400) {
      throw Exception(body['message'] ?? 'Places search failed');
    }
    return (body['places'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
  }

  Future<Map<String, dynamic>> submitExchangeOffer({
    required int exchangeId,
    required int clothingItemId,
    required int quantity,
    required double offerPrice,
    String? selectedColor,
    String? selectedSize,
    String? message,
  }) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/distributor/exchanges/$exchangeId/offers'),
          headers: _headers(jsonBody: true),
          body: json.encode({
            'clothing_item_id': clothingItemId,
            'quantity': quantity,
            'offer_price': offerPrice,
            if (selectedColor != null && selectedColor.isNotEmpty) 'selected_color': selectedColor,
            if (selectedSize != null && selectedSize.isNotEmpty) 'selected_size': selectedSize,
            if (message != null && message.trim().isNotEmpty) 'message': message.trim(),
          }),
        )
        .timeout(const Duration(seconds: 12));
    return _decode(res);
  }

  Future<Map<String, dynamic>> replyExchangeOffer({
    required int offerId,
    required String action, // accept, reject, counter
    double? offerPrice,
    String? message,
  }) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/distributor/exchange-offers/$offerId/reply'),
          headers: _headers(jsonBody: true),
          body: json.encode({
            'action': action,
            if (offerPrice != null) 'offer_price': offerPrice,
            if (message != null && message.trim().isNotEmpty) 'message': message.trim(),
          }),
        )
        .timeout(const Duration(seconds: 12));
    return _decode(res);
  }

  Future<Map<String, dynamic>> updateExchangeOfferAddress({
    required int offerId,
    required String deliveryAddress,
    String? lrNumber,
  }) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/distributor/exchange-offers/$offerId/address'),
          headers: _headers(jsonBody: true),
          body: json.encode({
            'delivery_address': deliveryAddress,
            if (lrNumber != null && lrNumber.trim().isNotEmpty) 'lr_number': lrNumber.trim(),
          }),
        )
        .timeout(const Duration(seconds: 12));
    return _decode(res);
  }

  Future<Map<String, dynamic>> updateExchangeOfferOrderStatus({
    required int offerId,
    required String orderStatus,
    String? lrNumber,
  }) async {
    final res = await http
        .post(
          Uri.parse('$baseUrl/distributor/exchange-offers/$offerId/order-status'),
          headers: _headers(jsonBody: true),
          body: json.encode({
            'order_status': orderStatus,
            if (lrNumber != null && lrNumber.trim().isNotEmpty) 'lr_number': lrNumber.trim(),
          }),
        )
        .timeout(const Duration(seconds: 12));
    return _decode(res);
  }

  Map<String, dynamic> _decode(http.Response res) {
    final trimmed = res.body.trimLeft();
    if (trimmed.isEmpty || (!trimmed.startsWith('{') && !trimmed.startsWith('['))) {
      throw Exception('Server unavailable or returned HTML (HTTP ${res.statusCode}). Please check live backend.');
    }
    try {
      final body = json.decode(res.body) as Map<String, dynamic>;
      if (res.statusCode >= 400 || body['success'] == false) {
        throw Exception(body['message'] ?? 'Request failed (${res.statusCode})');
      }
      return body;
    } on FormatException {
      throw Exception('Invalid server response (HTTP ${res.statusCode}).');
    }
  }
}

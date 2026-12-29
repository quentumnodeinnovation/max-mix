import 'dart:convert';

class DistributorUser {
  final int id;
  final String name;
  final String email;
  final String? phone;
  final String role;
  final String? distributorCode;
  final String? territoryName;
  final int effectiveRadiusM;
  final bool isVerified;
  final double? latitude;
  final double? longitude;
  final double? radiusKm;
  final List<dynamic>? coveragePolygon;

  DistributorUser({
    required this.id,
    required this.name,
    required this.email,
    this.phone,
    required this.role,
    this.distributorCode,
    this.territoryName,
    this.effectiveRadiusM = 500,
    this.isVerified = true,
    this.latitude,
    this.longitude,
    this.radiusKm,
    this.coveragePolygon,
  });

  factory DistributorUser.fromJson(Map<String, dynamic> json) {
    List<dynamic>? polygon;
    if (json['coverage_polygon'] is List) {
      polygon = json['coverage_polygon'];
    } else if (json['coverage_polygon'] is String && json['coverage_polygon'].toString().trim().isNotEmpty) {
      try {
        polygon = jsonDecode(json['coverage_polygon'].toString());
      } catch (_) {}
    }

    return DistributorUser(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: json['name'] ?? '',
      email: json['email'] ?? '',
      phone: json['phone'],
      role: json['role'] ?? 'distributor',
      distributorCode: json['distributor_code'],
      territoryName: json['territory_name'],
      effectiveRadiusM: (json['effective_radius_m'] ?? json['assigned_radius_m'] ?? 500) as int,
      isVerified: json['is_verified'] == null ? true : (json['is_verified'] == true || json['is_verified'] == 1),
      latitude: json['latitude'] != null ? double.tryParse(json['latitude'].toString()) : null,
      longitude: json['longitude'] != null ? double.tryParse(json['longitude'].toString()) : null,
      radiusKm: json['radius_km'] != null ? double.tryParse(json['radius_km'].toString()) : null,
      coveragePolygon: polygon,
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'name': name,
        'email': email,
        'phone': phone,
        'role': role,
        'distributor_code': distributorCode,
        'territory_name': territoryName,
        'effective_radius_m': effectiveRadiusM,
        'is_verified': isVerified,
        'latitude': latitude,
        'longitude': longitude,
        'radius_km': radiusKm,
        'coverage_polygon': coveragePolygon,
      };
}

class TrackingPointModel {
  final int id;
  final double latitude;
  final double longitude;
  final DateTime? recordedAt;

  TrackingPointModel({
    required this.id,
    required this.latitude,
    required this.longitude,
    this.recordedAt,
  });

  factory TrackingPointModel.fromJson(Map<String, dynamic> json) {
    return TrackingPointModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      latitude: (json['latitude'] as num?)?.toDouble() ?? 0.0,
      longitude: (json['longitude'] as num?)?.toDouble() ?? 0.0,
      recordedAt: json['recorded_at'] != null ? DateTime.tryParse(json['recorded_at']) : null,
    );
  }
}

class TrackingSessionModel {
  final int id;
  final String status;
  final double totalDistanceKm;
  final String? notes;
  final DateTime? startedAt;
  final DateTime? endedAt;
  final List<TrackingPointModel> points;

  TrackingSessionModel({
    required this.id,
    required this.status,
    required this.totalDistanceKm,
    this.notes,
    this.startedAt,
    this.endedAt,
    required this.points,
  });

  factory TrackingSessionModel.fromJson(Map<String, dynamic> json) {
    final pts = (json['points'] as List? ?? [])
        .map((e) => TrackingPointModel.fromJson(e as Map<String, dynamic>))
        .toList();
    return TrackingSessionModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      status: json['status'] ?? 'active',
      totalDistanceKm: (json['total_distance_km'] as num?)?.toDouble() ?? 0.0,
      notes: json['notes'],
      startedAt: json['started_at'] != null ? DateTime.tryParse(json['started_at']) : null,
      endedAt: json['ended_at'] != null ? DateTime.tryParse(json['ended_at']) : null,
      points: pts,
    );
  }
}

class AgentDiscussionModel {
  final int id;
  final String message;
  final bool isSystem;
  final String authorName;
  final String authorRole;
  final DateTime? createdAt;

  AgentDiscussionModel({
    required this.id,
    required this.message,
    required this.isSystem,
    required this.authorName,
    required this.authorRole,
    this.createdAt,
  });

  factory AgentDiscussionModel.fromJson(Map<String, dynamic> json) {
    final user = json['user'] as Map<String, dynamic>?;
    return AgentDiscussionModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      message: json['message'] ?? '',
      isSystem: json['is_system'] == true || json['is_system'] == 1,
      authorName: user?['name'] ?? 'System',
      authorRole: user?['role'] ?? 'system',
      createdAt: json['created_at'] != null ? DateTime.tryParse(json['created_at']) : null,
    );
  }
}

class AgentStockItemModel {
  final int clothingItemId;
  final String sku;
  final String name;
  final String size;
  final String? color;
  final int quantity;

  AgentStockItemModel({
    required this.clothingItemId,
    required this.sku,
    required this.name,
    required this.size,
    this.color,
    required this.quantity,
  });

  factory AgentStockItemModel.fromJson(Map<String, dynamic> json) {
    final item = json['clothing_item'] as Map<String, dynamic>?;
    return AgentStockItemModel(
      clothingItemId: json['clothing_item_id'] ?? item?['id'] ?? 0,
      sku: json['sku'] ?? item?['sku'] ?? '',
      name: json['name'] ?? item?['name'] ?? '',
      size: json['size'] ?? item?['size'] ?? 'Free',
      color: json['color'] ?? item?['color'],
      quantity: (json['quantity'] as num?)?.toInt() ?? 0,
    );
  }
}

class AgentModel {
  final int id;
  final String agentCode;
  final String? serialNumber1;
  final String? serialNumber2;
  final String shopName;
  final String ownerName;
  final String? aadhaarNumber;
  final String phone;
  final String? secondaryPhone;
  final String? email;
  final String address;
  final String? addressLine2;
  final String? city;
  final String? pincode;
  final String? district;
  final String? state;
  final String? gstNumber;
  final String? panNumber;
  final double latitude;
  final double longitude;
  final String? shopPhotoUrl;
  final String? shopInsidePhotoUrl;
  final String? selfiePhotoUrl;
  final int distanceRadiusCheckedM;
  final bool isWithinGeofence;
  final double? distanceFromDistributorKm;
  final String? nearestConflictShop;
  final double? nearestConflictDistanceM;
  final String verificationStatus;
  final String approvalStatus;
  final String status;
  final bool isPartner;
  final String? partnerCode;
  final String? partnerType;
  final DateTime? partnerAddedAt;
  final String? distributorName;
  final String? distributorCode;
  final String? adminRemark;
  final DateTime? createdAt;
  final List<AgentStockItemModel> stocks;
  final List<AgentDiscussionModel> discussions;

  AgentModel({
    required this.id,
    required this.agentCode,
    this.serialNumber1,
    this.serialNumber2,
    required this.shopName,
    required this.ownerName,
    this.aadhaarNumber,
    required this.phone,
    this.secondaryPhone,
    this.email,
    required this.address,
    this.addressLine2,
    this.city,
    this.pincode,
    this.district,
    this.state,
    this.gstNumber,
    this.panNumber,
    required this.latitude,
    required this.longitude,
    this.shopPhotoUrl,
    this.shopInsidePhotoUrl,
    this.selfiePhotoUrl,
    required this.distanceRadiusCheckedM,
    this.isWithinGeofence = true,
    this.distanceFromDistributorKm,
    this.nearestConflictShop,
    this.nearestConflictDistanceM,
    required this.verificationStatus,
    required this.approvalStatus,
    this.status = 'pending',
    this.isPartner = false,
    this.partnerCode,
    this.partnerType,
    this.partnerAddedAt,
    this.distributorName,
    this.distributorCode,
    this.adminRemark,
    this.createdAt,
    required this.stocks,
    required this.discussions,
  });

  int get totalStockUnits => stocks.fold(0, (sum, s) => sum + s.quantity);
  bool get isDisabled => status == 'disabled' || status == 'blocked';
  bool get isGreenApproved => !isDisabled && (status == 'approved' || (status == 'pending' && isWithinGeofence && verificationStatus != 'conflict'));
  bool get isYellowConflict => !isWithinGeofence || verificationStatus == 'conflict';
  bool get isPending => status == 'pending';
  bool get isApproved => status == 'approved';
  bool get isRejected => status == 'rejected';
  bool get isCancelled => status == 'cancelled';
  bool get isGreenMark => isWithinGeofence && verificationStatus != 'conflict';
  bool get isYellowMark => !isGreenMark;

  factory AgentModel.fromJson(Map<String, dynamic> json) {
    final conflict = json['nearest_conflict_agent'] as Map<String, dynamic>?;
    final distributor = json['distributor'] as Map<String, dynamic>?;
    final stockList = (json['stocks'] as List? ?? [])
        .map((e) => AgentStockItemModel.fromJson(e as Map<String, dynamic>))
        .where((s) => s.quantity > 0)
        .toList();
    final discussionList = (json['discussions'] as List? ?? [])
        .map((e) => AgentDiscussionModel.fromJson(e as Map<String, dynamic>))
        .toList();

    return AgentModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      agentCode: json['agent_code'] ?? '',
      serialNumber1: json['serial_number_1'] ?? json['agent_code'],
      serialNumber2: json['serial_number_2'],
      shopName: json['shop_name'] ?? '',
      ownerName: json['owner_name'] ?? '',
      aadhaarNumber: json['aadhaar_number'],
      phone: json['phone'] ?? '',
      secondaryPhone: json['secondary_phone'],
      email: json['email'],
      address: json['address'] ?? '',
      addressLine2: json['address_line_2'],
      city: json['city'],
      pincode: json['pincode'],
      district: json['district'],
      state: json['state'],
      gstNumber: json['gst_number'],
      panNumber: json['pan_number'],
      latitude: (json['latitude'] as num?)?.toDouble() ?? 0.0,
      longitude: (json['longitude'] as num?)?.toDouble() ?? 0.0,
      shopPhotoUrl: json['shop_photo_url'],
      shopInsidePhotoUrl: json['shop_inside_photo_url'] ?? json['selfie_photo_url'],
      selfiePhotoUrl: json['selfie_photo_url'] ?? json['shop_inside_photo_url'],
      distanceRadiusCheckedM: (json['distance_radius_checked_m'] as num?)?.toInt() ?? 500,
      isWithinGeofence: json['is_within_geofence'] == null ? true : (json['is_within_geofence'] == true || json['is_within_geofence'] == 1),
      distanceFromDistributorKm: (json['distance_from_distributor_km'] as num?)?.toDouble(),
      nearestConflictShop: conflict?['shop_name'],
      nearestConflictDistanceM: (json['nearest_conflict_distance_m'] as num?)?.toDouble(),
      verificationStatus: json['verification_status'] ?? 'verified',
      approvalStatus: json['approval_status'] ?? 'pending_discussion',
      status: json['status'] ?? (json['approval_status'] == 'approved' ? 'approved' : 'pending'),
      isPartner: json['is_partner'] == true || json['is_partner'] == 1,
      partnerCode: json['partner_code']?.toString(),
      partnerType: json['partner_type']?.toString(),
      partnerAddedAt: json['partner_added_at'] != null ? DateTime.tryParse(json['partner_added_at'].toString()) : null,
      distributorName: distributor?['name']?.toString() ?? json['distributor_name']?.toString(),
      distributorCode: distributor?['distributor_code']?.toString() ?? json['distributor_code']?.toString(),
      adminRemark: json['admin_remark'],
      createdAt: json['created_at'] != null ? DateTime.tryParse(json['created_at']) : null,
      stocks: stockList,
      discussions: discussionList,
    );
  }

  AgentModel copyWith({
    String? shopName,
    String? ownerName,
    String? phone,
    String? address,
    String? city,
    String? district,
    String? state,
    String? pincode,
    String? gstNumber,
    String? status,
    bool? isPartner,
    String? partnerCode,
    String? partnerType,
    DateTime? partnerAddedAt,
    String? distributorName,
    String? distributorCode,
  }) {
    return AgentModel(
      id: id,
      agentCode: agentCode,
      serialNumber1: serialNumber1,
      serialNumber2: serialNumber2,
      shopName: shopName ?? this.shopName,
      ownerName: ownerName ?? this.ownerName,
      aadhaarNumber: aadhaarNumber,
      phone: phone ?? this.phone,
      secondaryPhone: secondaryPhone,
      email: email,
      address: address ?? this.address,
      addressLine2: addressLine2,
      city: city ?? this.city,
      pincode: pincode ?? this.pincode,
      district: district ?? this.district,
      state: state ?? this.state,
      gstNumber: gstNumber ?? this.gstNumber,
      panNumber: panNumber,
      latitude: latitude,
      longitude: longitude,
      shopPhotoUrl: shopPhotoUrl,
      shopInsidePhotoUrl: shopInsidePhotoUrl,
      selfiePhotoUrl: selfiePhotoUrl,
      distanceRadiusCheckedM: distanceRadiusCheckedM,
      isWithinGeofence: isWithinGeofence,
      distanceFromDistributorKm: distanceFromDistributorKm,
      nearestConflictShop: nearestConflictShop,
      nearestConflictDistanceM: nearestConflictDistanceM,
      verificationStatus: verificationStatus,
      approvalStatus: approvalStatus,
      status: status ?? this.status,
      isPartner: isPartner ?? this.isPartner,
      partnerCode: partnerCode ?? this.partnerCode,
      partnerType: partnerType ?? this.partnerType,
      partnerAddedAt: partnerAddedAt ?? this.partnerAddedAt,
      distributorName: distributorName ?? this.distributorName,
      distributorCode: distributorCode ?? this.distributorCode,
      adminRemark: adminRemark,
      createdAt: createdAt,
      stocks: stocks,
      discussions: discussions,
    );
  }
}

class SizeRatioConfig {
  final String size;
  final int piecesPerSet;
  final int minQty;
  final int availableSets;

  const SizeRatioConfig({
    required this.size,
    required this.piecesPerSet,
    required this.minQty,
    required this.availableSets,
  });

  factory SizeRatioConfig.fromJson(Map<String, dynamic> json) {
    return SizeRatioConfig(
      size: (json['size'] ?? '').toString().trim(),
      piecesPerSet: ((json['pieces_per_set'] as num?)?.toInt() ?? 1).clamp(1, 9999),
      minQty: ((json['min_qty'] as num?)?.toInt() ?? 1).clamp(1, 9999),
      availableSets: ((json['available_sets'] as num?)?.toInt() ?? 0).clamp(0, 999999),
    );
  }
}

class ColorVariantModel {
  final String name;
  final String code;
  final String group;
  final String? imageUrl;

  const ColorVariantModel({
    required this.name,
    this.code = '',
    this.group = '',
    this.imageUrl,
  });

  int? get swatchColorValue {
    return _parseHex(code) ?? _parseHex(name);
  }

  bool get isHexOnlyName => _parseHex(name) != null;

  static int? _parseHex(String raw) {
    final c = raw.trim();
    if (c.startsWith('#') && c.length == 7) {
      final parsed = int.tryParse(c.substring(1), radix: 16);
      if (parsed != null) return 0xFF000000 | parsed;
    }
    return null;
  }

  factory ColorVariantModel.fromJson(Map<String, dynamic> json) {
    return ColorVariantModel(
      name: (json['name'] ?? '').toString().trim(),
      code: (json['code'] ?? '').toString().trim(),
      group: (json['group'] ?? '').toString().trim(),
      imageUrl: json['image_url']?.toString(),
    );
  }
}

class ClothingItemModel {
  final int id;
  final String sku;
  final String name;
  final String category;
  final String? style;
  final String? fabric;
  final String? fit;
  final String size;
  final String? color;
  final List<String> colors;
  final List<ColorVariantModel> colorVariants;
  final String colorMode;
  final int minColors;
  final String stockType;
  final int? forwardDeliveryDays;
  final String? forwardStatus;
  final int minQty;
  final int piecesPerSet;
  final double wholesalePrice;
  final double mrp;
  final String? imageUrl;
  final List<String> galleryUrls;
  final String? instaLink;
  final List<String> sizeRatios;
  final List<SizeRatioConfig> sizeRatioDetails;
  final String? description;
  final bool showOnHome;

  bool get isForwardItem => stockType == 'forward';

  List<String> get allImages {
    final list = <String>[];
    if (imageUrl != null && imageUrl!.trim().isNotEmpty) {
      list.add(imageUrl!.trim());
    }
    for (final url in galleryUrls) {
      final u = url.trim();
      if (u.isNotEmpty && !list.contains(u)) {
        list.add(u);
      }
    }
    return list;
  }

  ClothingItemModel({
    required this.id,
    required this.sku,
    required this.name,
    required this.category,
    this.style,
    this.fabric,
    this.fit,
    required this.size,
    this.color,
    this.colors = const [],
    this.colorVariants = const [],
    this.colorMode = 'optional',
    this.minColors = 1,
    this.stockType = 'ready',
    this.forwardDeliveryDays,
    this.forwardStatus,
    this.minQty = 1,
    this.piecesPerSet = 1,
    required this.wholesalePrice,
    required this.mrp,
    this.imageUrl,
    this.galleryUrls = const [],
    this.instaLink,
    this.sizeRatios = const [],
    this.sizeRatioDetails = const [],
    this.description,
    this.showOnHome = false,
  });

  SizeRatioConfig configForRatio(String ratio) {
    final key = ratio.trim().toLowerCase();
    for (final d in sizeRatioDetails) {
      if (d.size.trim().toLowerCase() == key) {
        return d;
      }
    }
    return SizeRatioConfig(
      size: ratio,
      piecesPerSet: piecesPerSet > 0 ? piecesPerSet : 1,
      minQty: minQty > 0 ? minQty : 1,
      availableSets: 0,
    );
  }

  factory ClothingItemModel.fromJson(Map<String, dynamic> json) {
    final rawGallery = json['gallery_urls'];
    final parsedGallery = rawGallery is List
        ? rawGallery.map((e) => e.toString().trim()).where((e) => e.isNotEmpty).toList()
        : <String>[];
    final rawColors = json['colors'];
    List<String> parsedColors = [];
    if (rawColors is List) {
      parsedColors = rawColors.map((e) => e.toString().trim()).where((e) => e.isNotEmpty).toList();
    } else if (json['color'] != null && json['color'].toString().trim().isNotEmpty) {
      parsedColors = json['color']
          .toString()
          .split(',')
          .map((e) => e.trim())
          .where((e) => e.isNotEmpty)
          .toList();
    }

    return ClothingItemModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      sku: json['sku'] ?? '',
      name: json['name'] ?? '',
      category: json['category'] ?? '',
      style: json['style']?.toString(),
      fabric: json['fabric']?.toString(),
      fit: json['fit']?.toString(),
      size: json['size'] ?? 'Free',
      color: json['color']?.toString(),
      colors: parsedColors,
      colorVariants: (json['color_variant_items'] is List)
          ? (json['color_variant_items'] as List)
              .whereType<Map>()
              .map((e) => ColorVariantModel.fromJson(Map<String, dynamic>.from(e)))
              .where((v) => v.name.isNotEmpty)
              .toList()
          : const [],
      colorMode: (json['color_mode'] ?? 'optional').toString(),
      minColors: ((json['min_colors'] as num?)?.toInt() ?? 1).clamp(1, 99),
      stockType: (json['stock_type'] ?? 'ready').toString(),
      forwardDeliveryDays: (json['forward_delivery_days'] as num?)?.toInt(),
      forwardStatus: json['forward_status']?.toString(),
      minQty: ((json['min_qty'] as num?)?.toInt() ?? 1).clamp(1, 9999),
      piecesPerSet: ((json['pieces_per_set'] as num?)?.toInt() ?? (json['min_qty'] as num?)?.toInt() ?? 1).clamp(1, 9999),
      wholesalePrice: (json['wholesale_price'] as num?)?.toDouble() ?? 0.0,
      mrp: (json['mrp'] as num?)?.toDouble() ?? 0.0,
      imageUrl: json['image_url']?.toString(),
      galleryUrls: parsedGallery,
      instaLink: json['insta_link']?.toString(),
      sizeRatios: (json['size_ratios'] is List)
          ? (json['size_ratios'] as List).map((e) => e.toString().trim()).where((e) => e.isNotEmpty).toList()
          : const [],
      sizeRatioDetails: (json['size_ratio_details'] is List)
          ? (json['size_ratio_details'] as List)
              .whereType<Map>()
              .map((e) => SizeRatioConfig.fromJson(Map<String, dynamic>.from(e)))
              .where((d) => d.size.isNotEmpty)
              .toList()
          : const [],
      description: json['description']?.toString(),
      showOnHome: json['show_on_home'] == true || json['show_on_home'] == 1,
    );
  }
}

class DistributorStockModel {
  final int clothingItemId;
  final int quantity;
  final List<Map<String, dynamic>> stockBreakdown;
  final ClothingItemModel item;

  DistributorStockModel({
    required this.clothingItemId,
    required this.quantity,
    this.stockBreakdown = const [],
    required this.item,
  });

  factory DistributorStockModel.fromJson(Map<String, dynamic> json) {
    final rawBd = json['stock_breakdown'];
    final parsedBd = rawBd is List
        ? rawBd.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList()
        : <Map<String, dynamic>>[];
    return DistributorStockModel(
      clothingItemId: json['clothing_item_id'] ?? 0,
      quantity: (json['quantity'] as num?)?.toInt() ?? 0,
      stockBreakdown: parsedBd,
      item: ClothingItemModel.fromJson(json['clothing_item'] as Map<String, dynamic>),
    );
  }
}

class AgentStockSummaryModel {
  final int id;
  final String agentCode;
  final String shopName;
  final String ownerName;
  final String? city;
  final String approvalStatus;
  final int totalUnits;
  final List<AgentStockItemModel> items;

  AgentStockSummaryModel({
    required this.id,
    required this.agentCode,
    required this.shopName,
    required this.ownerName,
    this.city,
    required this.approvalStatus,
    required this.totalUnits,
    required this.items,
  });

  factory AgentStockSummaryModel.fromJson(Map<String, dynamic> json) {
    return AgentStockSummaryModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      agentCode: json['agent_code'] ?? '',
      shopName: json['shop_name'] ?? '',
      ownerName: json['owner_name'] ?? '',
      city: json['city'],
      approvalStatus: json['approval_status'] ?? 'approved',
      totalUnits: (json['total_units'] as num?)?.toInt() ?? 0,
      items: (json['items'] as List? ?? [])
          .map((e) => AgentStockItemModel.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class StockMovementModel {
  final int id;
  final String itemName;
  final String itemSku;
  final String itemCategory;
  final String itemSize;
  final String? itemImageUrl;
  final double unitPrice;
  final String? performerName;
  final String fromType;
  final String toType;
  final int quantity;
  final String? notes;
  final DateTime? createdAt;

  String get billNumber => 'PUR-${id.toString().padLeft(5, '0')}';
  double get totalAmount => quantity * unitPrice;

  StockMovementModel({
    required this.id,
    required this.itemName,
    this.itemSku = '',
    this.itemCategory = '',
    this.itemSize = '',
    this.itemImageUrl,
    this.unitPrice = 0.0,
    this.performerName,
    required this.fromType,
    required this.toType,
    required this.quantity,
    this.notes,
    this.createdAt,
  });

  factory StockMovementModel.fromJson(Map<String, dynamic> json) {
    final item = json['clothing_item'] as Map<String, dynamic>?;
    final performer = json['performer'] as Map<String, dynamic>?;
    return StockMovementModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      itemName: item?['name'] ?? 'Clothing SKU',
      itemSku: (item?['sku'] ?? '').toString(),
      itemCategory: (item?['category'] ?? '').toString(),
      itemSize: (item?['size'] ?? '').toString(),
      itemImageUrl: item?['image_url']?.toString(),
      unitPrice: (item?['wholesale_price'] as num?)?.toDouble() ?? 0.0,
      performerName: performer?['name']?.toString(),
      fromType: json['from_type'] ?? '',
      toType: json['to_type'] ?? '',
      quantity: (json['quantity'] as num?)?.toInt() ?? 0,
      notes: json['notes'],
      createdAt: json['created_at'] != null ? DateTime.tryParse(json['created_at']) : null,
    );
  }
}

class OrderSummaryModel {
  final int id;
  final String orderNumber;
  final String customerName;
  final double totalAmount;
  final String status;
  final String paymentMethod;
  final DateTime? createdAt;

  OrderSummaryModel({
    required this.id,
    required this.orderNumber,
    required this.customerName,
    required this.totalAmount,
    required this.status,
    required this.paymentMethod,
    this.createdAt,
  });

  bool get isPaid => status == 'delivered';

  factory OrderSummaryModel.fromJson(Map<String, dynamic> json) {
    return OrderSummaryModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      orderNumber: json['order_number'] ?? '',
      customerName: json['customer_name'] ?? 'Retail Partner',
      totalAmount: (json['total_amount'] as num?)?.toDouble() ?? 0.0,
      status: json['status'] ?? 'received',
      paymentMethod: json['payment_method'] ?? 'COD',
      createdAt: json['created_at'] != null ? DateTime.tryParse(json['created_at']) : null,
    );
  }
}

class FieldSummaryModel {
  final int minDistanceM;
  final double totalDistanceKm;
  final int totalSessions;
  final int agentsTotal;
  final int agentsGreen;
  final int agentsYellow;
  final int agentsRejected;
  final int distributorStockUnits;
  final int agentStockUnits;
  final double stockValueWholesale;
  final int stockMovementsCount;
  final int ordersTotal;
  final int ordersPaid;
  final int ordersPending;
  final double ordersTotalValue;
  final double ordersPaidValue;
  final double ordersPendingValue;
  final double salesTarget;
  final double salesAchieved;
  final List<OrderSummaryModel> recentOrders;
  final TrackingSessionModel? activeSession;

  FieldSummaryModel({
    required this.minDistanceM,
    required this.totalDistanceKm,
    required this.totalSessions,
    required this.agentsTotal,
    required this.agentsGreen,
    required this.agentsYellow,
    required this.agentsRejected,
    required this.distributorStockUnits,
    required this.agentStockUnits,
    this.stockValueWholesale = 0.0,
    this.stockMovementsCount = 0,
    this.ordersTotal = 0,
    this.ordersPaid = 0,
    this.ordersPending = 0,
    this.ordersTotalValue = 0.0,
    this.ordersPaidValue = 0.0,
    this.ordersPendingValue = 0.0,
    this.salesTarget = 0.0,
    this.salesAchieved = 0.0,
    this.recentOrders = const [],
    this.activeSession,
  });

  factory FieldSummaryModel.fromJson(Map<String, dynamic> json) {
    final orders = (json['recent_orders'] as List? ?? [])
        .map((e) => OrderSummaryModel.fromJson(e as Map<String, dynamic>))
        .toList();

    return FieldSummaryModel(
      minDistanceM: (json['min_distance_m'] as num?)?.toInt() ?? 500,
      totalDistanceKm: (json['total_distance_km'] as num?)?.toDouble() ?? 0.0,
      totalSessions: (json['total_sessions'] as num?)?.toInt() ?? 0,
      agentsTotal: (json['agents_total'] as num?)?.toInt() ?? 0,
      agentsGreen: (json['agents_green'] as num?)?.toInt() ?? 0,
      agentsYellow: (json['agents_yellow'] as num?)?.toInt() ?? 0,
      agentsRejected: (json['agents_rejected'] as num?)?.toInt() ?? 0,
      distributorStockUnits: (json['distributor_stock_units'] as num?)?.toInt() ?? 0,
      agentStockUnits: (json['agent_stock_units'] as num?)?.toInt() ?? 0,
      stockValueWholesale: (json['stock_value_wholesale'] as num?)?.toDouble() ?? 0.0,
      stockMovementsCount: (json['stock_movements_count'] as num?)?.toInt() ?? 0,
      ordersTotal: (json['orders_total'] as num?)?.toInt() ?? 0,
      ordersPaid: (json['orders_paid'] as num?)?.toInt() ?? 0,
      ordersPending: (json['orders_pending'] as num?)?.toInt() ?? 0,
      ordersTotalValue: (json['orders_total_value'] as num?)?.toDouble() ?? 0.0,
      ordersPaidValue: (json['orders_paid_value'] as num?)?.toDouble() ?? 0.0,
      ordersPendingValue: (json['orders_pending_value'] as num?)?.toDouble() ?? 0.0,
      salesTarget: (json['sales_target'] as num?)?.toDouble() ?? 0.0,
      salesAchieved: (json['sales_achieved'] as num?)?.toDouble() ??
          (json['orders_total_value'] as num?)?.toDouble() ??
          0.0,
      recentOrders: orders,
      activeSession: json['active_session'] != null
          ? TrackingSessionModel.fromJson(json['active_session'] as Map<String, dynamic>)
          : null,
    );
  }
}

class ManagedUser {
  final int id;
  final String name;
  final String email;
  final String? phone;
  final String role;
  final String? distributorCode;
  final String? territoryName;
  final int assignedRadiusM;
  final bool isActive;
  final bool isVerified;
  final int agentsCount;
  final int ordersCount;
  final DateTime? createdAt;

  ManagedUser({
    required this.id,
    required this.name,
    required this.email,
    this.phone,
    required this.role,
    this.distributorCode,
    this.territoryName,
    this.assignedRadiusM = 500,
    this.isActive = true,
    this.isVerified = true,
    this.agentsCount = 0,
    this.ordersCount = 0,
    this.createdAt,
  });

  factory ManagedUser.fromJson(Map<String, dynamic> json) {
    return ManagedUser(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: json['name'] ?? '',
      email: json['email'] ?? '',
      phone: json['phone'] as String?,
      role: json['role'] ?? 'distributor',
      distributorCode: json['distributor_code'] as String?,
      territoryName: json['territory_name'] as String?,
      assignedRadiusM: (json['assigned_radius_m'] as num?)?.toInt() ?? 500,
      isActive: json['is_active'] == null ? true : (json['is_active'] == true || json['is_active'] == 1),
      isVerified: json['is_verified'] == null ? true : (json['is_verified'] == true || json['is_verified'] == 1),
      agentsCount: (json['agents_count'] as num?)?.toInt() ?? 0,
      ordersCount: (json['orders_count'] as num?)?.toInt() ?? 0,
      createdAt: json['created_at'] != null ? DateTime.tryParse(json['created_at'].toString()) : null,
    );
  }

  bool get isDistributor => role == 'distributor';
  bool get isAdmin => role == 'admin';

  String get displayCode => distributorCode?.isNotEmpty == true ? distributorCode! : 'ID #$id';
}

class UserStatsModel {
  final int total;
  final int distributors;
  final int admins;
  final int active;

  UserStatsModel({
    this.total = 0,
    this.distributors = 0,
    this.admins = 0,
    this.active = 0,
  });

  factory UserStatsModel.fromJson(Map<String, dynamic> json) {
    return UserStatsModel(
      total: (json['total'] as num?)?.toInt() ?? 0,
      distributors: (json['distributors'] as num?)?.toInt() ?? 0,
      admins: (json['admins'] as num?)?.toInt() ?? 0,
      active: (json['active'] as num?)?.toInt() ?? 0,
    );
  }
}

class BannerModel {
  final int id;
  final String? title;
  final String? subtitle;
  final String? ctaText;
  final String? imageUrl;
  final String bgColor;

  BannerModel({
    required this.id,
    this.title,
    this.subtitle,
    this.ctaText,
    this.imageUrl,
    this.bgColor = '#0F4C81',
  });

  factory BannerModel.fromJson(Map<String, dynamic> json) {
    return BannerModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: json['title']?.toString(),
      subtitle: json['subtitle']?.toString(),
      ctaText: json['cta_text']?.toString(),
      imageUrl: json['image_url']?.toString(),
      bgColor: json['bg_color']?.toString() ?? '#0F4C81',
    );
  }
}

class PartnerFeedbackModel {
  final String id;
  final int partnerId;
  final String partnerCode;
  final String shopName;
  final String ownerName;
  final String subject;
  final String review;
  final String status;
  final String? adminReply;
  final String? attachmentName;
  final String? attachmentUrl;
  final int attachmentSizeBytes;
  final DateTime createdAt;

  PartnerFeedbackModel({
    required this.id,
    required this.partnerId,
    required this.partnerCode,
    required this.shopName,
    required this.ownerName,
    required this.subject,
    required this.review,
    this.status = 'New',
    this.adminReply,
    this.attachmentName,
    this.attachmentUrl,
    this.attachmentSizeBytes = 0,
    required this.createdAt,
  });

  Map<String, dynamic> toJson() => {
        'id': id,
        'partner_id': partnerId,
        'partner_code': partnerCode,
        'shop_name': shopName,
        'owner_name': ownerName,
        'subject': subject,
        'review': review,
        'status': status,
        'admin_reply': adminReply,
        'attachment_name': attachmentName,
        'attachment_url': attachmentUrl,
        'attachment_size_bytes': attachmentSizeBytes,
        'created_at': createdAt.toIso8601String(),
      };

  factory PartnerFeedbackModel.fromJson(Map<String, dynamic> json) {
    final agent = json['agent'] as Map<String, dynamic>?;
    return PartnerFeedbackModel(
      id: json['id']?.toString() ?? '',
      partnerId: (json['agent_id'] ?? json['partner_id'] as num?)?.toInt() ?? 0,
      partnerCode: json['partner_code']?.toString() ??
          agent?['partner_code']?.toString() ??
          agent?['agent_code']?.toString() ??
          'RPF00001',
      shopName: json['shop_name']?.toString() ?? agent?['shop_name']?.toString() ?? '',
      ownerName: json['owner_name']?.toString() ?? agent?['owner_name']?.toString() ?? '',
      subject: json['subject']?.toString() ?? '',
      review: json['review']?.toString() ?? '',
      status: json['status']?.toString() ?? 'New',
      adminReply: json['admin_reply']?.toString(),
      attachmentName: json['attachment_name']?.toString(),
      attachmentUrl: json['attachment_url']?.toString(),
      attachmentSizeBytes:
          (json['attachment_size'] ?? json['attachment_size_bytes'] as num?)?.toInt() ?? 0,
      createdAt: DateTime.tryParse(json['created_at']?.toString() ?? '') ?? DateTime.now(),
    );
  }
}

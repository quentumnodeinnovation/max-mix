import 'package:flutter/material.dart';

typedef StatusStyle = ({Color fg, Color bg, String label, IconData icon});

/// Centralized Status Master for Orders, Purchases, Stock Exchanges, Visits, and Partners.
class StatusMaster {
  StatusMaster._();

  static final Map<String, Map<String, StatusStyle>> _apiStyles = {};
  static final Map<String, List<({String key, String label})>> _apiLists = {};

  static void loadFromApiGrouped(Map<String, dynamic> grouped) {
    _apiStyles.clear();
    _apiLists.clear();
    for (final entry in grouped.entries) {
      final mod = entry.key.toLowerCase();
      final rawList = entry.value;
      if (rawList is! List) continue;
      final styleMap = <String, StatusStyle>{};
      final list = <({String key, String label})>[];
      for (final item in rawList) {
        if (item is! Map) continue;
        final code = normalize(item['code']?.toString());
        final label = (item['label'] ?? code).toString().trim();
        final fg = _parseHexColor(item['color']?.toString()) ?? const Color(0xFFB45309);
        final bg = _parseHexColor(item['bg_color']?.toString()) ?? const Color(0xFFFEF3C7);
        final icon = _iconFromKey(item['icon']?.toString());
        styleMap[code] = (fg: fg, bg: bg, label: label, icon: icon);
        list.add((key: code, label: label));
      }
      if (styleMap.isNotEmpty) _apiStyles[mod] = styleMap;
      if (list.isNotEmpty) _apiLists[mod] = list;
    }
  }

  static Color? _parseHexColor(String? hex) {
    if (hex == null || hex.isEmpty) return null;
    final clean = hex.replaceFirst('#', '').trim();
    if (clean.length == 6) {
      final val = int.tryParse('FF$clean', radix: 16);
      return val != null ? Color(val) : null;
    }
    if (clean.length == 8) {
      final val = int.tryParse(clean, radix: 16);
      return val != null ? Color(val) : null;
    }
    return null;
  }

  static IconData _iconFromKey(String? key) {
    switch ((key ?? '').toLowerCase()) {
      case 'verified':
        return Icons.verified_outlined;
      case 'truck':
        return Icons.local_shipping_outlined;
      case 'check':
        return Icons.check_rounded;
      case 'pause':
        return Icons.pause_circle_outline_rounded;
      case 'alert':
        return Icons.error_outline_rounded;
      case 'cancel':
        return Icons.cancel_outlined;
      case 'swap':
        return Icons.swap_horiz_rounded;
      case 'clock':
      default:
        return Icons.access_time_rounded;
    }
  }

  static List<({String key, String label})> listForModule(String module) {
    final items = _apiLists[module.toLowerCase()];
    if (items != null && items.isNotEmpty) {
      return [(key: 'all', label: 'All'), ...items];
    }
    return orderStatuses;
  }

  static const List<({String key, String label})> orderStatuses = [
    (key: 'all', label: 'All'),
    (key: 'pending', label: 'Pending'),
    (key: 'approved', label: 'Approved'),
    (key: 'dispatched', label: 'Dispatched'),
    (key: 'delivered', label: 'Delivered'),
    (key: 'hold', label: 'Hold'),
    (key: 'delayed', label: 'Delayed'),
    (key: 'cancelled', label: 'Cancelled'),
  ];

  static String normalize(String? rawStatus) {
    final s = (rawStatus ?? 'pending').trim().toLowerCase();
    switch (s) {
      case 'confirmed':
      case 'approved':
      case 'available':
        return 'approved';
      case 'dispatch':
      case 'dispatched':
        return 'dispatched';
      case 'delivered':
      case 'completed':
      case 'sold':
        return 'delivered';
      case 'cancelled':
      case 'canceled':
        return 'cancelled';
      case 'rejected':
        return 'rejected';
      case 'delayed':
        return 'delayed';
      case 'hold':
        return 'hold';
      case 'requested':
        return 'requested';
      case 'pending':
      default:
        return 'pending';
    }
  }

  static StatusStyle style(String? rawStatus, {bool isExchange = false, String? module}) {
    final norm = normalize(rawStatus);
    final modKey = module ?? (isExchange ? 'exchange' : null);
    if (modKey != null) {
      final apiStyle = _apiStyles[modKey.toLowerCase()]?[norm];
      if (apiStyle != null) return apiStyle;
    }
    switch (norm) {
      case 'approved':
        return isExchange
            ? (
                fg: const Color(0xFF16A34A),
                bg: const Color(0xFFECFDF5),
                label: 'Exchange Available',
                icon: Icons.verified_outlined,
              )
            : (
                fg: const Color(0xFF1D4ED8),
                bg: const Color(0xFFEFF6FF),
                label: 'Approved',
                icon: Icons.verified_outlined,
              );
      case 'requested':
        return (
          fg: const Color(0xFF7B1FA2),
          bg: const Color(0xFFF3E8FF),
          label: 'Requested',
          icon: Icons.swap_horiz_rounded,
        );
      case 'dispatched':
        return (
          fg: const Color(0xFF0284C7),
          bg: const Color(0xFFF0F9FF),
          label: 'Dispatched',
          icon: Icons.local_shipping_outlined,
        );
      case 'delivered':
        return (
          fg: const Color(0xFF16A34A),
          bg: const Color(0xFFECFDF5),
          label: isExchange ? 'Completed' : 'Delivered',
          icon: Icons.check_rounded,
        );
      case 'cancelled':
        return (
          fg: const Color(0xFFDC2626),
          bg: const Color(0xFFFEF2F2),
          label: 'Cancelled',
          icon: Icons.cancel_outlined,
        );
      case 'rejected':
        return (
          fg: const Color(0xFFDC2626),
          bg: const Color(0xFFFEF2F2),
          label: 'Rejected',
          icon: Icons.cancel_outlined,
        );
      case 'delayed':
        return (
          fg: const Color(0xFFDC2626),
          bg: const Color(0xFFFEF2F2),
          label: 'Delayed',
          icon: Icons.error_outline_rounded,
        );
      case 'hold':
        return (
          fg: const Color(0xFFD97706),
          bg: const Color(0xFFFFFBEB),
          label: 'Hold',
          icon: Icons.pause_circle_outline_rounded,
        );
      case 'pending':
      default:
        return (
          fg: const Color(0xFFB45309),
          bg: const Color(0xFFFEF3C7),
          label: isExchange ? 'Pending Review' : 'Pending',
          icon: Icons.access_time_rounded,
        );
    }
  }

  static bool isApprovedOrLater(String? rawStatus) {
    final norm = normalize(rawStatus);
    return norm == 'approved' || norm == 'dispatched' || norm == 'delivered';
  }

  static bool isDispatchedOrLater(String? rawStatus) {
    final norm = normalize(rawStatus);
    return norm == 'dispatched' || norm == 'delivered';
  }

  static bool isDelivered(String? rawStatus) => normalize(rawStatus) == 'delivered';

  static bool isSpecialStatus(String? rawStatus) {
    final norm = normalize(rawStatus);
    return norm == 'cancelled' || norm == 'rejected' || norm == 'delayed' || norm == 'hold';
  }
}

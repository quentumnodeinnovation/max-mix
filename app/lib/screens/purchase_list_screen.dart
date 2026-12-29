import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../providers/distributor_provider.dart';
import '../utils/po_pdf_downloader.dart';
import '../utils/status_master.dart';
import '../widgets/redyon_sub_header.dart';
import 'make_purchase_screen.dart';

({Color fg, Color bg, String label, IconData icon}) _purchaseStatusStyle(String rawStatus) {
  return StatusMaster.style(rawStatus, module: 'purchase');
}

class PurchaseListScreen extends StatefulWidget {
  const PurchaseListScreen({super.key});

  @override
  State<PurchaseListScreen> createState() => _PurchaseListScreenState();
}

class _PurchaseListScreenState extends State<PurchaseListScreen> {
  final TextEditingController _searchCtrl = TextEditingController();
  final ScrollController _scrollCtrl = ScrollController();

  final List<Map<String, dynamic>> _purchases = [];
  bool _initialLoading = true;
  bool _loadingMore = false;
  bool _hasMore = true;
  int _currentPage = 1;
  String _statusFilter = 'all';
  DateTime? _fromDate;
  DateTime? _toDate;
  String _searchQuery = '';
  Timer? _debounce;

  @override
  void initState() {
    super.initState();
    _scrollCtrl.addListener(_onScroll);
    _loadPurchases(reset: true);
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _scrollCtrl.dispose();
    _searchCtrl.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_scrollCtrl.hasClients || _loadingMore || !_hasMore) return;
    if (_scrollCtrl.position.pixels >= _scrollCtrl.position.maxScrollExtent - 220) {
      _loadMore();
    }
  }

  Future<void> _loadPurchases({bool reset = false}) async {
    if (reset) {
      setState(() {
        _initialLoading = true;
        _currentPage = 1;
        _hasMore = true;
      });
    }
    try {
      final api = context.read<DistributorProvider>().api;
      final res = await api.getPurchases(
        page: 1,
        perPage: 10,
        status: _statusFilter,
        search: _searchQuery,
        fromDate: _fromDate,
        toDate: _toDate,
      );
      final list = (res['data'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
      final meta = res['meta'] as Map<String, dynamic>?;
      if (!mounted) return;
      setState(() {
        _purchases
          ..clear()
          ..addAll(list);
        _currentPage = (meta?['current_page'] as num?)?.toInt() ?? 1;
        _hasMore = meta?['has_more'] == true;
        _initialLoading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _initialLoading = false);
    }
  }

  Future<void> _loadMore() async {
    if (_loadingMore || !_hasMore) return;
    setState(() => _loadingMore = true);
    try {
      final api = context.read<DistributorProvider>().api;
      final res = await api.getPurchases(
        page: _currentPage + 1,
        perPage: 10,
        status: _statusFilter,
        search: _searchQuery,
        fromDate: _fromDate,
        toDate: _toDate,
      );
      final list = (res['data'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
      final meta = res['meta'] as Map<String, dynamic>?;
      if (!mounted) return;
      setState(() {
        _purchases.addAll(list);
        _currentPage = (meta?['current_page'] as num?)?.toInt() ?? (_currentPage + 1);
        _hasMore = meta?['has_more'] == true;
        _loadingMore = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loadingMore = false);
    }
  }

  bool _isThreeHoursElapsed(Map<String, dynamic> pur) {
    final raw = pur['created_at']?.toString();
    if (raw == null || raw.isEmpty) return false;
    final created = DateTime.tryParse(raw)?.toLocal();
    if (created == null) return false;
    return DateTime.now().difference(created).inMinutes >= 180;
  }

  bool _isWithinEditWindow(Map<String, dynamic> pur) {
    final s = (pur['status'] ?? 'pending').toString().toLowerCase();
    if (s == 'rejected' || s == 'cancelled' || s == 'dispatched' || s == 'dispatch' || s == 'delivered' || s == 'completed') {
      return false;
    }
    return !_isThreeHoursElapsed(pur);
  }

  bool _canDownloadPdf(Map<String, dynamic> pur) {
    final s = (pur['status'] ?? 'pending').toString().toLowerCase();
    if (s == 'rejected' || s == 'cancelled') return false;
    if (s == 'approved' || s == 'dispatched' || s == 'dispatch' || s == 'delivered' || s == 'completed') {
      return true;
    }
    return _isThreeHoursElapsed(pur);
  }

  ({Color fg, Color bg, String label, IconData icon}) _statusStyle(String rawStatus) {
    return _purchaseStatusStyle(rawStatus);
  }

  String _fmtDateTime(String? raw) {
    final dt = DateTime.tryParse(raw ?? '')?.toLocal() ?? DateTime.now();
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    final hour12 = dt.hour % 12 == 0 ? 12 : dt.hour % 12;
    final min = dt.minute.toString().padLeft(2, '0');
    final period = dt.hour >= 12 ? 'PM' : 'AM';
    return '${dt.day.toString().padLeft(2, '0')} ${months[dt.month - 1]} ${dt.year} • ${hour12.toString().padLeft(2, '0')}:$min $period';
  }

  void _openEditRequestDialog(Map<String, dynamic> purchase) {
    final purchaseId = (purchase['id'] as num?)?.toInt();
    if (purchaseId == null) return;
    final reasonCtrl = TextEditingController();
    bool submitting = false;
    String? errorText;

    showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => Dialog(
          backgroundColor: Colors.white,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
          child: Padding(
            padding: const EdgeInsets.all(20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Request Edit • ${purchase['purchase_number'] ?? ''}',
                  style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                ),
                const SizedBox(height: 6),
                const Text(
                  'Admin will review your request and edit this purchase order.',
                  style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: reasonCtrl,
                  maxLines: 3,
                  onChanged: (_) {
                    if (errorText != null) setDialogState(() => errorText = null);
                  },
                  decoration: InputDecoration(
                    labelText: 'Edit Reason *',
                    hintText: 'e.g. Please increase quantity of SKU...',
                    errorText: errorText,
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
                const SizedBox(height: 16),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed: submitting ? null : () => Navigator.of(ctx).pop(),
                        child: const Text('Cancel'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: FilledButton(
                        onPressed: submitting
                            ? null
                            : () async {
                                if (reasonCtrl.text.trim().length < 3) {
                                  setDialogState(() => errorText = 'Enter a valid reason');
                                  return;
                                }
                                setDialogState(() => submitting = true);
                                try {
                                  await context.read<DistributorProvider>().api.requestPurchaseEdit(
                                        purchaseId: purchaseId,
                                        reason: reasonCtrl.text.trim(),
                                      );
                                  if (ctx.mounted) Navigator.of(ctx).pop();
                                  if (mounted) {
                                    ScaffoldMessenger.of(context).showSnackBar(
                                      const SnackBar(
                                        content: Text('Purchase edit request sent to Admin!'),
                                        backgroundColor: Color(0xFF16A34A),
                                      ),
                                    );
                                  }
                                  _loadPurchases(reset: true);
                                } catch (e) {
                                  setDialogState(() => submitting = false);
                                  if (mounted) {
                                    ScaffoldMessenger.of(context).showSnackBar(
                                      SnackBar(content: Text(e.toString().replaceFirst('Exception: ', ''))),
                                    );
                                  }
                                }
                              },
                        style: FilledButton.styleFrom(backgroundColor: const Color(0xFF1D4ED8)),
                        child: submitting
                            ? const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                            : const Text('Submit Request'),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  String _fmtDate(DateTime d) {
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    return '${d.day.toString().padLeft(2, '0')} ${months[d.month - 1]} ${d.year}';
  }

  Widget _buildCleanDropdownField({
    required String value,
    required List<(String, String)> options,
    required ValueChanged<String> onChanged,
  }) {
    final selectedLabel = options
        .firstWhere((e) => e.$1 == value, orElse: () => options.first)
        .$2;

    return LayoutBuilder(
      builder: (context, constraints) {
        return PopupMenuButton<String>(
          initialValue: value,
          onSelected: onChanged,
          position: PopupMenuPosition.under,
          offset: const Offset(0, 4),
          color: Colors.white,
          surfaceTintColor: Colors.white,
          elevation: 4,
          shadowColor: Colors.black.withValues(alpha: 0.12),
          constraints: BoxConstraints(
            minWidth: constraints.maxWidth,
            maxWidth: constraints.maxWidth,
            maxHeight: 240,
          ),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
            side: const BorderSide(color: Color(0xFFCBD5E1), width: 1),
          ),
          itemBuilder: (context) => [
            for (int i = 0; i < options.length; i++)
              PopupMenuItem<String>(
                value: options[i].$1,
                height: 40,
                padding: const EdgeInsets.symmetric(horizontal: 14),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        options[i].$2,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: options[i].$1 == value ? FontWeight.w600 : FontWeight.w500,
                          color: options[i].$1 == value ? const Color(0xFF1D4ED8) : const Color(0xFF1E293B),
                        ),
                      ),
                    ),
                    if (options[i].$1 == value)
                      const Icon(Icons.check_rounded, size: 16, color: Color(0xFF1D4ED8)),
                  ],
                ),
              ),
          ],
          child: Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
            decoration: BoxDecoration(
              color: const Color(0xFFF8FAFC),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: const Color(0xFFCBD5E1), width: 1),
            ),
            child: Row(
              children: [
                Expanded(
                  child: Text(
                    selectedLabel,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w500,
                      color: Color(0xFF1E293B),
                    ),
                  ),
                ),
                const Icon(Icons.keyboard_arrow_down_rounded, size: 20, color: Color(0xFF64748B)),
              ],
            ),
          ),
        );
      },
    );
  }

  void _openFilterSheet() {
    String draftStatus = _statusFilter;
    DateTime? draftFromDate = _fromDate;
    DateTime? draftToDate = _toDate;

    const statusOptions = [
      ('all', 'All Purchases'),
      ('pending', 'Pending'),
      ('approved', 'Approved'),
      ('packing', 'Packing'),
      ('dispatched', 'Dispatched'),
      ('delivered', 'Delivered'),
      ('cancelled', 'Cancelled'),
      ('delayed', 'Delayed'),
      ('hold', 'Hold'),
    ];

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          return Container(
            constraints: BoxConstraints(maxHeight: MediaQuery.of(ctx).size.height * 0.78),
            decoration: const BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
            ),
            child: SafeArea(
              top: false,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Center(
                    child: Container(
                      width: 40,
                      height: 4,
                      margin: const EdgeInsets.only(top: 12, bottom: 6),
                      decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(2)),
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.fromLTRB(20, 8, 12, 14),
                    decoration: const BoxDecoration(border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0)))),
                    child: Row(
                      children: [
                        const Icon(Icons.filter_alt_rounded, color: Color(0xFF1D4ED8), size: 21),
                        const SizedBox(width: 10),
                        const Text('Filters', style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w600, color: Color(0xFF1E293B))),
                        const Spacer(),
                        IconButton(
                          icon: const Icon(Icons.close_rounded, size: 22, color: Color(0xFF64748B)),
                          onPressed: () => Navigator.of(ctx).pop(),
                        ),
                      ],
                    ),
                  ),
                  Flexible(
                    child: ListView(
                      shrinkWrap: true,
                      padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
                      children: [
                        const Text(
                          'STATUS',
                          style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B), letterSpacing: 0.8),
                        ),
                        const SizedBox(height: 8),
                        _buildCleanDropdownField(
                          value: draftStatus,
                          options: statusOptions,
                          onChanged: (val) => setSheetState(() => draftStatus = val),
                        ),
                        const SizedBox(height: 18),
                        const Text(
                          'DATE RANGE',
                          style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B), letterSpacing: 0.8),
                        ),
                        const SizedBox(height: 8),
                        Row(
                          children: [
                            Expanded(
                              child: OutlinedButton.icon(
                                onPressed: () async {
                                  final picked = await showDatePicker(
                                    context: ctx,
                                    initialDate: draftFromDate ?? DateTime.now(),
                                    firstDate: DateTime(2020),
                                    lastDate: DateTime.now().add(const Duration(days: 1)),
                                  );
                                  if (picked != null) {
                                    setSheetState(() {
                                      draftFromDate = picked;
                                      if (draftToDate != null && draftToDate!.isBefore(picked)) {
                                        draftToDate = picked;
                                      }
                                    });
                                  }
                                },
                                icon: const Icon(Icons.calendar_today_outlined, size: 15, color: Color(0xFF1D4ED8)),
                                label: Text(
                                  draftFromDate != null ? _fmtDate(draftFromDate!) : 'From Date',
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: TextStyle(
                                    fontSize: 12.5,
                                    fontWeight: draftFromDate != null ? FontWeight.w600 : FontWeight.w500,
                                    color: draftFromDate != null ? const Color(0xFF0F172A) : const Color(0xFF64748B),
                                  ),
                                ),
                                style: OutlinedButton.styleFrom(
                                  backgroundColor: const Color(0xFFF8FAFC),
                                  side: const BorderSide(color: Color(0xFFCBD5E1)),
                                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 12),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                ),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: OutlinedButton.icon(
                                onPressed: () async {
                                  final picked = await showDatePicker(
                                    context: ctx,
                                    initialDate: draftToDate ?? draftFromDate ?? DateTime.now(),
                                    firstDate: draftFromDate ?? DateTime(2020),
                                    lastDate: DateTime.now().add(const Duration(days: 1)),
                                  );
                                  if (picked != null) {
                                    setSheetState(() => draftToDate = picked);
                                  }
                                },
                                icon: const Icon(Icons.calendar_today_outlined, size: 15, color: Color(0xFF1D4ED8)),
                                label: Text(
                                  draftToDate != null ? _fmtDate(draftToDate!) : 'To Date',
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: TextStyle(
                                    fontSize: 12.5,
                                    fontWeight: draftToDate != null ? FontWeight.w600 : FontWeight.w500,
                                    color: draftToDate != null ? const Color(0xFF0F172A) : const Color(0xFF64748B),
                                  ),
                                ),
                                style: OutlinedButton.styleFrom(
                                  backgroundColor: const Color(0xFFF8FAFC),
                                  side: const BorderSide(color: Color(0xFFCBD5E1)),
                                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 12),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                ),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.fromLTRB(20, 12, 20, 14),
                    decoration: const BoxDecoration(border: Border(top: BorderSide(color: Color(0xFFE2E8F0)))),
                    child: Row(
                      children: [
                        Expanded(
                          child: OutlinedButton(
                            onPressed: () {
                              setState(() {
                                _statusFilter = 'all';
                                _fromDate = null;
                                _toDate = null;
                              });
                              Navigator.of(ctx).pop();
                              _loadPurchases(reset: true);
                            },
                            child: const Text('Reset', style: TextStyle(fontWeight: FontWeight.w600)),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: FilledButton(
                            onPressed: () {
                              setState(() {
                                _statusFilter = draftStatus;
                                _fromDate = draftFromDate;
                                _toDate = draftToDate;
                              });
                              Navigator.of(ctx).pop();
                              _loadPurchases(reset: true);
                            },
                            style: FilledButton.styleFrom(backgroundColor: const Color(0xFF1D4ED8)),
                            child: const Text('Apply', style: TextStyle(fontWeight: FontWeight.w600)),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }

  void _openTrackingModal(Map<String, dynamic> purchase) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => _AnimatedPurchaseTrackingModal(purchase: purchase),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          RedyonSubHeader(
            title: 'Purchase Summary',
            icon: Icons.inventory_2_outlined,
            iconColor: const Color(0xFF0284C7),
            iconBgColor: const Color(0xFFF0F9FF),
            trailing: IconButton(
              icon: const Icon(Icons.refresh_rounded, color: Color(0xFF0F172A)),
              onPressed: () => _loadPurchases(reset: true),
            ),
          ),
          Container(
            color: Colors.white,
            padding: const EdgeInsets.fromLTRB(14, 10, 14, 12),
            child: Container(
              height: 44,
              decoration: BoxDecoration(
                color: const Color(0xFFF8FAFC),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Row(
                children: [
                  const SizedBox(width: 12),
                  const Icon(Icons.search_rounded, size: 20, color: Color(0xFF64748B)),
                  const SizedBox(width: 8),
                  Expanded(
                    child: TextField(
                      controller: _searchCtrl,
                      onChanged: (v) {
                        _debounce?.cancel();
                        _debounce = Timer(const Duration(milliseconds: 350), () {
                          setState(() => _searchQuery = v.trim());
                          _loadPurchases(reset: true);
                        });
                      },
                      decoration: const InputDecoration(
                        hintText: 'Search Purchase No., Bill No...',
                        hintStyle: TextStyle(fontSize: 13, color: Color(0xFF94A3B8)),
                        border: InputBorder.none,
                        isDense: true,
                      ),
                    ),
                  ),
                  Container(height: 22, width: 1, color: const Color(0xFFE2E8F0)),
                  IconButton(
                    tooltip: 'Filter Purchases',
                    onPressed: _openFilterSheet,
                    icon: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          Icons.tune_rounded,
                          size: 20,
                          color: (_statusFilter != 'all' || _fromDate != null || _toDate != null)
                              ? const Color(0xFF0052CC)
                              : const Color(0xFF475569),
                        ),
                        if (_statusFilter != 'all' || _fromDate != null || _toDate != null) ...[
                          const SizedBox(width: 3),
                          Container(
                            width: 6,
                            height: 6,
                            decoration: const BoxDecoration(
                              shape: BoxShape.circle,
                              color: Color(0xFF0052CC),
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
          Expanded(
            child: _initialLoading
                ? ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 4, 16, 20),
                    itemCount: 5,
                    separatorBuilder: (_, _) => const SizedBox(height: 10),
                    itemBuilder: (_, _) => Container(
                      height: 126,
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                      ),
                    ),
                  )
                : _purchases.isEmpty
                    ? const Center(child: Text('No purchase orders found.', style: TextStyle(color: Color(0xFF64748B))))
                    : RefreshIndicator(
                        onRefresh: () => _loadPurchases(reset: true),
                        child: ListView.separated(
                          controller: _scrollCtrl,
                          padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                          itemCount: _purchases.length + (_loadingMore ? 2 : 0),
                          separatorBuilder: (_, _) => const SizedBox(height: 10),
                          itemBuilder: (_, i) {
                            if (i >= _purchases.length) {
                              return Container(
                                height: 110,
                                decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14)),
                              );
                            }
                            final pur = _purchases[i];
                            final purId = (pur['id'] as num?)?.toInt();
                            final purNo = (pur['purchase_number'] ?? 'PUR').toString();
                            final rawStatus = (pur['status'] ?? 'pending').toString();
                            final st = _statusStyle(rawStatus);
                            final canDownload = _canDownloadPdf(pur);
                            final canEdit = _isWithinEditWindow(pur);
                            final items = (pur['items'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
                            final totalPcs = (pur['total_items'] as num?)?.toInt() ?? 0;
                            final totalAmt = (pur['total_amount'] as num?)?.toDouble() ?? 0.0;
                            final remark = (pur['status_remark'] ?? '').toString().trim();

                            return Material(
                              color: Colors.white,
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(14),
                                side: const BorderSide(color: Color(0xFFE2E8F0)),
                              ),
                              child: InkWell(
                                borderRadius: BorderRadius.circular(14),
                                onTap: () => Navigator.of(context).push(
                                  MaterialPageRoute(
                                    builder: (_) => PurchaseDetailScreen(
                                      purchase: pur,
                                      onEditRequestTap: () => _openEditRequestDialog(pur),
                                    ),
                                  ),
                                ),
                                child: Padding(
                                  padding: const EdgeInsets.all(13),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        children: [
                                          Expanded(
                                            child: Column(
                                              crossAxisAlignment: CrossAxisAlignment.start,
                                              children: [
                                                Text(purNo, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                                                Text(_fmtDateTime(pur['created_at']?.toString()), style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                                              ],
                                            ),
                                          ),
                                          Container(
                                            padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                                            decoration: BoxDecoration(color: st.bg, borderRadius: BorderRadius.circular(999)),
                                            child: Row(
                                              mainAxisSize: MainAxisSize.min,
                                              children: [
                                                Icon(st.icon, size: 13, color: st.fg),
                                                const SizedBox(width: 4),
                                                Text(st.label, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: st.fg)),
                                              ],
                                            ),
                                          ),
                                        ],
                                      ),
                                      const Divider(height: 16, color: Color(0xFFF1F5F9)),
                                      Row(
                                        children: [
                                          Expanded(
                                            child: Text(
                                              '${items.length} Items • $totalPcs Pcs',
                                              style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Color(0xFF475569)),
                                            ),
                                          ),
                                          Text(
                                            '₹${totalAmt.toStringAsFixed(0)}',
                                            style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                                          ),
                                        ],
                                      ),
                                      if (remark.isNotEmpty) ...[
                                        const SizedBox(height: 8),
                                        Container(
                                          width: double.infinity,
                                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                                          decoration: BoxDecoration(
                                            color: const Color(0xFFFEF2F2),
                                            borderRadius: BorderRadius.circular(8),
                                            border: Border.all(color: const Color(0xFFFECACA)),
                                          ),
                                          child: Text('Remark: $remark', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF991B1B))),
                                        ),
                                      ],
                                      const SizedBox(height: 10),
                                      Row(
                                        children: [
                                          if (pur['latest_edit_request'] is Map<String, dynamic>) ...[
                                            Builder(builder: (_) {
                                              final req = pur['latest_edit_request'] as Map<String, dynamic>;
                                              final rStatus = (req['status'] ?? 'pending').toString().toLowerCase();
                                              return Container(
                                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                                decoration: BoxDecoration(
                                                  color: rStatus == 'approved' ? const Color(0xFFECFDF5) : const Color(0xFFFFFBEB),
                                                  borderRadius: BorderRadius.circular(999),
                                                ),
                                                child: Text(
                                                  rStatus == 'approved'
                                                      ? 'Edit Approved'
                                                      : rStatus == 'rejected'
                                                          ? 'Edit Rejected'
                                                          : 'Edit Requested',
                                                  style: TextStyle(
                                                    fontSize: 10.5,
                                                    fontWeight: FontWeight.w700,
                                                    color: rStatus == 'approved' ? const Color(0xFF16A34A) : const Color(0xFFD97706),
                                                  ),
                                                ),
                                              );
                                            }),
                                          ],
                                          const Spacer(),
                                          Tooltip(
                                            message: 'Track Order',
                                            child: InkWell(
                                              onTap: () => _openTrackingModal(pur),
                                              borderRadius: BorderRadius.circular(8),
                                              child: Container(
                                                width: 38,
                                                height: 36,
                                                decoration: BoxDecoration(
                                                  color: const Color(0xFFF0F9FF),
                                                  borderRadius: BorderRadius.circular(8),
                                                  border: Border.all(color: const Color(0xFFBAE6FD)),
                                                ),
                                                child: const Icon(Icons.local_shipping_outlined, size: 18, color: Color(0xFF0284C7)),
                                              ),
                                            ),
                                          ),
                                          const SizedBox(width: 8),
                                          Tooltip(
                                            message: 'View Purchase',
                                            child: InkWell(
                                              onTap: () => Navigator.of(context).push(
                                                MaterialPageRoute(
                                                  builder: (_) => PurchaseDetailScreen(
                                                    purchase: pur,
                                                    onEditRequestTap: () => _openEditRequestDialog(pur),
                                                  ),
                                                ),
                                              ),
                                              borderRadius: BorderRadius.circular(8),
                                              child: Container(
                                                width: 38,
                                                height: 36,
                                                decoration: BoxDecoration(
                                                  color: const Color(0xFFF8FAFC),
                                                  borderRadius: BorderRadius.circular(8),
                                                  border: Border.all(color: const Color(0xFFE2E8F0)),
                                                ),
                                                child: const Icon(Icons.visibility_outlined, size: 18, color: Color(0xFF0F172A)),
                                              ),
                                            ),
                                          ),
                                          const SizedBox(width: 8),
                                          Tooltip(
                                            message: canEdit ? 'Edit Purchase (within 3 hours)' : 'Edit locked after 3 hours',
                                            child: InkWell(
                                              onTap: () async {
                                                if (!canEdit) {
                                                  ScaffoldMessenger.of(context).showSnackBar(
                                                    const SnackBar(content: Text('Edit is locked after 3 hours of placing the order.')),
                                                  );
                                                  return;
                                                }
                                                await Navigator.of(context).push(
                                                  MaterialPageRoute(
                                                    builder: (_) => MakePurchaseScreen(initialPurchase: pur),
                                                  ),
                                                );
                                                if (mounted) _loadPurchases(reset: true);
                                              },
                                              borderRadius: BorderRadius.circular(8),
                                              child: Container(
                                                width: 38,
                                                height: 36,
                                                decoration: BoxDecoration(
                                                  color: canEdit ? const Color(0xFFEFF6FF) : const Color(0xFFF1F5F9),
                                                  borderRadius: BorderRadius.circular(8),
                                                  border: Border.all(color: canEdit ? const Color(0xFFBFDBFE) : const Color(0xFFE2E8F0)),
                                                ),
                                                child: Icon(
                                                  canEdit ? Icons.edit_note_rounded : Icons.lock_outline_rounded,
                                                  size: 20,
                                                  color: canEdit ? const Color(0xFF1D4ED8) : const Color(0xFF94A3B8),
                                                ),
                                              ),
                                            ),
                                          ),
                                          const SizedBox(width: 8),
                                          Tooltip(
                                            message: canDownload ? 'Download PO PDF' : 'Unlocks automatically after 3 hours or Admin approval',
                                            child: InkWell(
                                              onTap: () async {
                                                if (!canDownload) {
                                                  ScaffoldMessenger.of(context).showSnackBar(
                                                    const SnackBar(content: Text('PO PDF unlocks automatically after 3 hours or Admin approval.')),
                                                  );
                                                  return;
                                                }
                                                if (purId == null) return;
                                                final url = context.read<DistributorProvider>().api.purchasePdfUrl(purId);
                                                await PoPdfDownloader.downloadAndOpen(
                                                  context,
                                                  orderId: purId,
                                                  orderNumber: purNo,
                                                  customUrl: url,
                                                  filePrefix: 'Purchase',
                                                );
                                              },
                                              borderRadius: BorderRadius.circular(8),
                                              child: Container(
                                                width: 38,
                                                height: 36,
                                                decoration: BoxDecoration(
                                                  color: canDownload ? const Color(0xFFECFDF5) : const Color(0xFFF1F5F9),
                                                  borderRadius: BorderRadius.circular(8),
                                                  border: Border.all(color: canDownload ? const Color(0xFFA7F3D0) : const Color(0xFFE2E8F0)),
                                                ),
                                                child: Icon(
                                                  canDownload ? Icons.download_rounded : Icons.lock_outline_rounded,
                                                  size: 18,
                                                  color: canDownload ? const Color(0xFF16A34A) : const Color(0xFF94A3B8),
                                                ),
                                              ),
                                            ),
                                          ),
                                        ],
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                            );
                          },
                        ),
                      ),
          ),
        ],
      ),
    );
  }
}

class PurchaseDetailScreen extends StatelessWidget {
  final Map<String, dynamic> purchase;
  final VoidCallback onEditRequestTap;

  const PurchaseDetailScreen({
    super.key,
    required this.purchase,
    required this.onEditRequestTap,
  });

  @override
  Widget build(BuildContext context) {
    final purId = (purchase['id'] as num?)?.toInt();
    final purNo = (purchase['purchase_number'] ?? 'PUR').toString();
    final rawStatus = (purchase['status'] ?? 'pending').toString().toLowerCase();
    final st = _purchaseStatusStyle(rawStatus);
    final createdDt = DateTime.tryParse((purchase['created_at'] ?? '').toString())?.toLocal();
    final threeHoursElapsed = createdDt != null && DateTime.now().difference(createdDt).inMinutes >= 180;
    final canDownload = rawStatus != 'rejected' &&
        rawStatus != 'cancelled' &&
        (rawStatus == 'approved' ||
            rawStatus == 'dispatched' ||
            rawStatus == 'dispatch' ||
            rawStatus == 'delivered' ||
            rawStatus == 'completed' ||
            threeHoursElapsed);
    final items = (purchase['items'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
    final totalAmt = (purchase['total_amount'] as num?)?.toDouble() ?? 0.0;
    final totalPcs = (purchase['total_items'] as num?)?.toInt() ?? 0;
    final remark = (purchase['status_remark'] ?? '').toString().trim();

    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          RedyonSubHeader(
            title: purNo,
            icon: Icons.inventory_2_outlined,
            iconColor: const Color(0xFF0284C7),
            iconBgColor: const Color(0xFFF0F9FF),
          ),
          Expanded(
            child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
        children: [
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
            margin: const EdgeInsets.only(bottom: 12),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Row(
              children: [
                const Text(
                  'Order Status',
                  style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF475569)),
                ),
                const Spacer(),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: st.bg,
                    borderRadius: BorderRadius.circular(999),
                    border: Border.all(color: st.fg.withValues(alpha: 0.25)),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(st.icon, size: 13, color: st.fg),
                      const SizedBox(width: 4),
                      Text(st.label, style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: st.fg)),
                    ],
                  ),
                ),
              ],
            ),
          ),
          if (remark.isNotEmpty)
            Container(
              padding: const EdgeInsets.all(12),
              margin: const EdgeInsets.only(bottom: 12),
              decoration: BoxDecoration(
                color: const Color(0xFFFEF2F2),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFFFECACA)),
              ),
              child: Text('Remark: $remark', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Color(0xFF991B1B))),
            ),
          Text(
            'PURCHASED ITEMS (${items.length} ITEMS • $totalPcs PCS)',
            style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.6),
          ),
          const SizedBox(height: 8),
          ...() {
            final notesRaw = (purchase['notes'] ?? '').toString();
            final breakdownLines = <String>[];
            if (notesRaw.contains('[Combo & Size Breakdown]')) {
              final parts = notesRaw.split('[Combo & Size Breakdown]');
              if (parts.length > 1) {
                for (final rawL in parts[1].split('\n')) {
                  final t = rawL.trim();
                  if (t.startsWith('•')) {
                    breakdownLines.add(t.substring(1).trim());
                  }
                }
              }
            }
            return items.map((li) {
              final item = li['clothing_item'] as Map<String, dynamic>?;
              final itemName = (item?['name'] ?? 'Product').toString().trim();
              final imageUrl = (item?['image_url'] ?? '').toString().trim();
              final qty = (li['quantity'] as num?)?.toInt() ?? 0;
              final unitPrice = (li['unit_price'] as num?)?.toDouble() ?? 0.0;
              final lineTotal = (li['line_total'] as num?)?.toDouble() ?? 0.0;
              final matchedBreakdowns = breakdownLines
                  .where((l) => itemName.isNotEmpty && l.toLowerCase().startsWith('${itemName.toLowerCase()} |'))
                  .toList();

              return Container(
                margin: const EdgeInsets.only(bottom: 10),
                padding: const EdgeInsets.all(11),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(13),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        ClipRRect(
                          borderRadius: BorderRadius.circular(10),
                          child: Container(
                            width: 62,
                            height: 62,
                            color: const Color(0xFFF1F5F9),
                            child: imageUrl.isNotEmpty
                                ? Image.network(imageUrl, fit: BoxFit.cover)
                                : const Icon(Icons.checkroom_rounded, color: Color(0xFF2E5AAC)),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(itemName, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700)),
                              Text('${item?['sku'] ?? ''} • Size: ${item?['size'] ?? ''}', style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
                              const SizedBox(height: 4),
                              Row(
                                children: [
                                  Text('$qty pcs × ₹${unitPrice.toStringAsFixed(0)}', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8))),
                                  const Spacer(),
                                  Text('₹${lineTotal.toStringAsFixed(0)}', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                    if (matchedBreakdowns.isNotEmpty) ...[
                      const SizedBox(height: 8),
                      ...matchedBreakdowns.map((bd) {
                        final segs = bd.split('|').map((s) => s.trim()).where((s) => s.isNotEmpty).toList();
                        final detailSegs = segs.length > 1 ? segs.sublist(1) : segs;
                        final comboSeg = detailSegs.isNotEmpty ? detailSegs.first : '';
                        final totalSeg = detailSegs.length > 1 ? detailSegs.last : '';
                        final sizeSeg = detailSegs.length > 2 ? detailSegs.sublist(1, detailSegs.length - 1).join(' • ') : '';
                        return Container(
                          width: double.infinity,
                          margin: const EdgeInsets.only(top: 4),
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF8FAFC),
                            borderRadius: BorderRadius.circular(9),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  if (comboSeg.isNotEmpty)
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                      decoration: BoxDecoration(
                                        color: const Color(0xFFECFDF5),
                                        borderRadius: BorderRadius.circular(6),
                                      ),
                                      child: Text(comboSeg, style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: Color(0xFF059669))),
                                    ),
                                  const Spacer(),
                                  if (totalSeg.isNotEmpty)
                                    Text(totalSeg, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8))),
                                ],
                              ),
                              if (sizeSeg.isNotEmpty) ...[
                                const SizedBox(height: 4),
                                Text(sizeSeg, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF334155))),
                              ],
                            ],
                          ),
                        );
                      }),
                    ],
                  ],
                ),
              );
            });
          }(),
          const SizedBox(height: 8),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text('Grand Total', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                Text('₹${totalAmt.toStringAsFixed(0)}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8))),
              ],
            ),
          ),
        ],
            ),
          ),
        ],
      ),
      bottomNavigationBar: SafeArea(
        top: false,
        child: Container(
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 14),
          decoration: const BoxDecoration(color: Colors.white, border: Border(top: BorderSide(color: Color(0xFFE2E8F0)))),
          child: Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: () {
                    Navigator.of(context).pop();
                    onEditRequestTap();
                  },
                  icon: const Icon(Icons.edit_note_rounded, size: 18),
                  label: const Text('Request Edit', style: TextStyle(fontWeight: FontWeight.w700)),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: const Color(0xFF1D4ED8),
                    side: const BorderSide(color: Color(0xFFBFDBFE)),
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: FilledButton.icon(
                  onPressed: () async {
                    if (!canDownload) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(content: Text('PO PDF can be downloaded after Admin approval.')),
                      );
                      return;
                    }
                    if (purId == null) return;
                    final url = context.read<DistributorProvider>().api.purchasePdfUrl(purId);
                    await PoPdfDownloader.downloadAndOpen(
                      context,
                      orderId: purId,
                      orderNumber: purNo,
                      customUrl: url,
                      filePrefix: 'Purchase',
                    );
                  },
                  icon: Icon(canDownload ? Icons.download_rounded : Icons.lock_outline_rounded, size: 18),
                  label: const Text('Download PO', style: TextStyle(fontWeight: FontWeight.w700)),
                  style: FilledButton.styleFrom(
                    backgroundColor: canDownload ? const Color(0xFF16A34A) : const Color(0xFF94A3B8),
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _AnimatedPurchaseTrackingModal extends StatefulWidget {
  final Map<String, dynamic> purchase;

  const _AnimatedPurchaseTrackingModal({required this.purchase});

  @override
  State<_AnimatedPurchaseTrackingModal> createState() => _AnimatedPurchaseTrackingModalState();
}

class _AnimatedPurchaseTrackingModalState extends State<_AnimatedPurchaseTrackingModal>
    with SingleTickerProviderStateMixin {
  late final AnimationController _animCtrl;
  late final Animation<double> _progressAnim;

  @override
  void initState() {
    super.initState();
    _animCtrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 4000),
    );
    _progressAnim = CurvedAnimation(parent: _animCtrl, curve: Curves.linear);
    _animCtrl.forward();
  }

  @override
  void dispose() {
    _animCtrl.dispose();
    super.dispose();
  }

  String _fmtDate(String? iso) {
    if (iso == null || iso.isEmpty) return '—';
    final dt = DateTime.tryParse(iso)?.toLocal();
    if (dt == null) return '—';
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    return '${dt.day.toString().padLeft(2, '0')} ${months[dt.month - 1]} ${dt.year}';
  }

  String _fmtTime(String? iso) {
    if (iso == null || iso.isEmpty) return '';
    final dt = DateTime.tryParse(iso)?.toLocal();
    if (dt == null) return '';
    final hr = dt.hour % 12 == 0 ? 12 : dt.hour % 12;
    final min = dt.minute.toString().padLeft(2, '0');
    final ampm = dt.hour >= 12 ? 'PM' : 'AM';
    return '${hr.toString().padLeft(2, '0')}:$min $ampm';
  }

  @override
  Widget build(BuildContext context) {
    final purchase = widget.purchase;
    final purNo = (purchase['purchase_number'] ?? 'PUR').toString();
    final rawStatus = (purchase['status'] ?? 'pending').toString().toLowerCase();
    final st = _purchaseStatusStyle(rawStatus);
    final items = (purchase['items'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
    final totalPcs = (purchase['total_items'] as num?)?.toInt() ?? 0;
    final totalAmt = (purchase['total_amount'] as num?)?.toDouble() ?? 0.0;
    final billNumber = (purchase['bill_number'] ?? '').toString().trim();
    final remark = (purchase['status_remark'] ?? '').toString().trim();
    final lrNo = (purchase['lr_number'] ?? purchase['tracking_number'] ?? '').toString().trim();
    final courierName = (purchase['courier_name'] ?? '').toString().trim();
    final expDelivery = (purchase['expected_delivery_date'] ?? '').toString().trim();
    final createdIso = purchase['created_at']?.toString();
    final approvedIso = purchase['approved_at']?.toString();
    final updatedIso = purchase['updated_at']?.toString();

    final isCancelled = rawStatus == 'cancelled' || rawStatus == 'rejected';
    final isSpecialStatus = isCancelled || rawStatus == 'delayed' || rawStatus == 'hold';

    final isApprovedOrLater = rawStatus == 'approved' ||
        rawStatus == 'packing' ||
        rawStatus == 'dispatched' ||
        rawStatus == 'dispatch' ||
        rawStatus == 'delivered' ||
        rawStatus == 'completed';
    final isDispatchedOrLater = rawStatus == 'dispatched' ||
        rawStatus == 'dispatch' ||
        rawStatus == 'delivered' ||
        rawStatus == 'completed';
    final isDelivered = rawStatus == 'delivered' || rawStatus == 'completed';

    final approvedDateIso = (approvedIso != null && approvedIso.isNotEmpty) ? approvedIso : updatedIso;

    return Container(
      constraints: BoxConstraints(maxHeight: MediaQuery.of(context).size.height * 0.86),
      decoration: const BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      child: SafeArea(
        top: false,
        child: AnimatedBuilder(
          animation: _progressAnim,
          builder: (_, _) {
            final t = _progressAnim.value;
            final step1Active = t >= 0.05;
            final line1Fill = isApprovedOrLater ? ((t - 0.12) / 0.16).clamp(0.0, 1.0) : 0.0;
            final step2Active = isApprovedOrLater && t >= 0.30;
            final line2Fill = isDispatchedOrLater ? ((t - 0.37) / 0.16).clamp(0.0, 1.0) : 0.0;
            final step3Active = isDispatchedOrLater && t >= 0.55;
            final line3Fill = isDelivered ? ((t - 0.62) / 0.16).clamp(0.0, 1.0) : 0.0;
            final step4Active = isDelivered && t >= 0.82;

            return Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Center(
                  child: Container(
                    width: 42,
                    height: 4,
                    margin: const EdgeInsets.only(top: 12, bottom: 6),
                    decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(2)),
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(18, 6, 10, 10),
                  child: Row(
                    children: [
                      Container(
                        width: 40,
                        height: 40,
                        decoration: BoxDecoration(
                          color: const Color(0xFFF0F9FF),
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: const Icon(Icons.local_shipping_outlined, color: Color(0xFF0284C7), size: 21),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              purNo,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                            ),
                            Text(
                              '${items.length} Items • $totalPcs Pcs • ₹${totalAmt.toStringAsFixed(0)}',
                              style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600, color: Color(0xFF64748B)),
                            ),
                          ],
                        ),
                      ),
                      IconButton(
                        onPressed: () => Navigator.of(context).pop(),
                        icon: const Icon(Icons.close_rounded, color: Color(0xFF64748B)),
                      ),
                    ],
                  ),
                ),
                const Divider(height: 1, color: Color(0xFFE2E8F0)),
                Flexible(
                  child: SingleChildScrollView(
                    padding: const EdgeInsets.fromLTRB(18, 14, 18, 22),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                      if (isSpecialStatus || remark.isNotEmpty) ...[
                        Container(
                          margin: const EdgeInsets.only(bottom: 14),
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: st.bg,
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: st.fg.withValues(alpha: 0.28)),
                          ),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Icon(st.icon, size: 18, color: st.fg),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  remark.isNotEmpty ? remark : 'Status: ${st.label}',
                                  style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: st.fg),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                      if (billNumber.isNotEmpty || courierName.isNotEmpty || lrNo.isNotEmpty || expDelivery.isNotEmpty) ...[
                        Container(
                          margin: const EdgeInsets.only(bottom: 16),
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF8FAFC),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                          ),
                          child: Column(
                            children: [
                              if (billNumber.isNotEmpty)
                                Row(
                                  children: [
                                    const Text('Bill No.: ', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                                    Expanded(
                                      child: Text(
                                        billNumber,
                                        style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                                      ),
                                    ),
                                  ],
                                ),
                              if (courierName.isNotEmpty) ...[
                                if (billNumber.isNotEmpty) const SizedBox(height: 4),
                                Row(
                                  children: [
                                    const Text('Courier: ', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                                    Expanded(
                                      child: Text(
                                        courierName,
                                        style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                                      ),
                                    ),
                                  ],
                                ),
                              ],
                              if (expDelivery.isNotEmpty) ...[
                                const SizedBox(height: 4),
                                Row(
                                  children: [
                                    const Text('Expected Delivery: ', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                                    Text(
                                      _fmtDate(expDelivery),
                                      style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                                    ),
                                  ],
                                ),
                              ],
                              if (lrNo.isNotEmpty) ...[
                                const SizedBox(height: 6),
                                Row(
                                  children: [
                                    const Text('L/R No.: ', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                                    Expanded(
                                      child: Text(
                                        lrNo,
                                        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                                      ),
                                    ),
                                    InkWell(
                                      onTap: () {
                                        Clipboard.setData(ClipboardData(text: lrNo));
                                        ScaffoldMessenger.of(context).showSnackBar(
                                          const SnackBar(content: Text('L/R No. copied!')),
                                        );
                                      },
                                      child: const Icon(Icons.copy_rounded, size: 17, color: Color(0xFF2563EB)),
                                    ),
                                  ],
                                ),
                              ],
                            ],
                          ),
                        ),
                      ],
                      _TrackingStepTile(
                        stepNumber: '1',
                        title: 'Order Placed',
                        icon: Icons.receipt_long_outlined,
                        iconBg: const Color(0xFFFEF3C7),
                        iconColor: const Color(0xFFB45309),
                        isDone: step1Active,
                        lineFill: line1Fill,
                        dateText: _fmtDate(createdIso),
                        timeText: _fmtTime(createdIso),
                      ),
                      _TrackingStepTile(
                        stepNumber: '2',
                        title: 'Approved',
                        icon: Icons.verified_outlined,
                        iconBg: const Color(0xFFEFF6FF),
                        iconColor: const Color(0xFF1D4ED8),
                        isDone: step2Active,
                        lineFill: line2Fill,
                        dateText: isApprovedOrLater ? _fmtDate(approvedDateIso) : '—',
                        timeText: isApprovedOrLater ? _fmtTime(approvedDateIso) : '',
                      ),
                      _TrackingStepTile(
                        stepNumber: '3',
                        title: 'Dispatched',
                        icon: Icons.local_shipping_outlined,
                        iconBg: const Color(0xFFF0F9FF),
                        iconColor: const Color(0xFF0284C7),
                        isDone: step3Active,
                        lineFill: line3Fill,
                        isTruckStep: true,
                        truckDriveProgress: isDispatchedOrLater ? ((t - 0.52) / 0.18).clamp(0.0, 1.0) : 0.0,
                        dateText: isDispatchedOrLater ? _fmtDate(updatedIso) : '—',
                        timeText: isDispatchedOrLater ? _fmtTime(updatedIso) : '',
                      ),
                      _TrackingStepTile(
                        stepNumber: '4',
                        title: 'Delivered',
                        icon: Icons.check_circle_rounded,
                        iconBg: const Color(0xFFDCFCE7),
                        iconColor: const Color(0xFF16A34A),
                        isDone: step4Active,
                        isLast: true,
                        dateText: isDelivered ? _fmtDate(updatedIso) : '—',
                        timeText: isDelivered ? _fmtTime(updatedIso) : '',
                      ),
                    ],
                    ),
                  ),
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _TrackingStepTile extends StatelessWidget {
  final String stepNumber;
  final String title;
  final IconData icon;
  final Color iconBg;
  final Color iconColor;
  final bool isDone;
  final double lineFill;
  final bool isLast;
  final bool isTruckStep;
  final double truckDriveProgress;
  final String dateText;
  final String timeText;

  const _TrackingStepTile({
    required this.stepNumber,
    required this.title,
    required this.icon,
    required this.iconBg,
    required this.iconColor,
    required this.isDone,
    this.lineFill = 0.0,
    this.isLast = false,
    this.isTruckStep = false,
    this.truckDriveProgress = 0.0,
    required this.dateText,
    required this.timeText,
  });

  @override
  Widget build(BuildContext context) {
    final effectiveBg = isDone ? iconBg : const Color(0xFFF1F5F9);
    final effectiveIconColor = isDone ? iconColor : const Color(0xFF94A3B8);
    final effectiveTitleColor = isDone ? iconColor : const Color(0xFF64748B);
    final double truckOffsetX = isTruckStep ? (-10.0 * (1.0 - truckDriveProgress)) : 0.0;

    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Column(
          children: [
            AnimatedScale(
              scale: isDone ? 1.0 : 0.9,
              duration: const Duration(milliseconds: 240),
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 240),
                width: 40,
                height: 40,
                clipBehavior: Clip.antiAlias,
                decoration: BoxDecoration(
                  color: effectiveBg,
                  shape: BoxShape.circle,
                  border: Border.all(
                    color: isDone ? iconColor.withValues(alpha: 0.45) : const Color(0xFFE2E8F0),
                    width: isDone ? 1.8 : 1,
                  ),
                ),
                child: Transform.translate(
                  offset: Offset(truckOffsetX, 0),
                  child: Icon(icon, size: 19, color: effectiveIconColor),
                ),
              ),
            ),
            if (!isLast)
              Container(
                width: 3,
                height: 32,
                margin: const EdgeInsets.symmetric(vertical: 4),
                decoration: BoxDecoration(
                  color: const Color(0xFFE2E8F0),
                  borderRadius: BorderRadius.circular(2),
                ),
                alignment: Alignment.topCenter,
                child: Container(
                  width: 3,
                  height: 32 * lineFill.clamp(0.0, 1.0),
                  decoration: BoxDecoration(
                    color: iconColor.withValues(alpha: 0.75),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
          ],
        ),
          const SizedBox(width: 14),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.only(top: 8, bottom: 14),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  Expanded(
                    child: Row(
                      children: [
                        Text(
                          '$stepNumber. $title',
                          style: TextStyle(
                            fontSize: 14.5,
                            fontWeight: FontWeight.w800,
                            color: effectiveTitleColor,
                          ),
                        ),
                        const SizedBox(width: 6),
                        AnimatedScale(
                          scale: isDone ? 1.0 : 0.0,
                          duration: const Duration(milliseconds: 350),
                          curve: Curves.easeOutBack,
                          child: Icon(Icons.check_circle_rounded, size: 17, color: iconColor),
                        ),
                      ],
                    ),
                  ),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [
                      Text(
                        dateText,
                        style: TextStyle(
                          fontSize: 11.5,
                          fontWeight: isDone ? FontWeight.w600 : FontWeight.w500,
                          color: isDone ? const Color(0xFF334155) : const Color(0xFF94A3B8),
                        ),
                      ),
                      if (timeText.isNotEmpty)
                        Text(timeText, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ],
    );
  }
}

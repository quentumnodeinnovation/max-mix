import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../providers/distributor_provider.dart';
import '../utils/po_pdf_downloader.dart';
import '../utils/status_master.dart';
import '../widgets/redyon_sub_header.dart';
import 'make_order_screen.dart';
import 'order_detail_screen.dart';

class ViewOrdersScreen extends StatefulWidget {
  const ViewOrdersScreen({super.key});

  @override
  State<ViewOrdersScreen> createState() => _ViewOrdersScreenState();
}

class _ViewOrdersScreenState extends State<ViewOrdersScreen> {
  final TextEditingController _searchController = TextEditingController();
  final ScrollController _scrollController = ScrollController();

  bool _isLoading = true;
  bool _isLoadingMore = false;
  bool _hasMore = false;
  int _currentPage = 1;
  int _totalOrders = 0;
  String? _error;
  List<Map<String, dynamic>> _orders = [];
  String _searchQuery = '';
  String _statusFilter = 'all'; // 'all', 'pending', 'completed', 'delayed'
  Timer? _searchDebounce;

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    _loadOrders(reset: true);
  }

  @override
  void dispose() {
    _searchDebounce?.cancel();
    _scrollController.dispose();
    _searchController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_scrollController.hasClients) return;
    final pos = _scrollController.position;
    if (pos.pixels >= pos.maxScrollExtent - 140 && _hasMore && !_isLoadingMore && !_isLoading) {
      _loadMoreOrders();
    }
  }

  Future<void> _loadOrders({bool reset = true}) async {
    if (reset) {
      setState(() {
        _isLoading = true;
        _error = null;
        _currentPage = 1;
        _hasMore = false;
      });
    }
    try {
      final api = context.read<DistributorProvider>().api;
      final res = await api.listPartnerOrders(
        page: 1,
        perPage: 10,
        status: _statusFilter,
        search: _searchQuery,
      );
      if (!mounted) return;
      setState(() {
        _orders = res.orders;
        _hasMore = res.hasMore;
        _totalOrders = res.total;
        _currentPage = 1;
        _isLoading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _error = e.toString().replaceFirst('Exception: ', '');
      });
    }
  }

  Future<void> _loadMoreOrders() async {
    if (_isLoadingMore || !_hasMore) return;
    setState(() => _isLoadingMore = true);
    try {
      final nextPage = _currentPage + 1;
      final api = context.read<DistributorProvider>().api;
      final res = await api.listPartnerOrders(
        page: nextPage,
        perPage: 10,
        status: _statusFilter,
        search: _searchQuery,
      );
      if (!mounted) return;
      setState(() {
        _orders = [..._orders, ...res.orders];
        _hasMore = res.hasMore;
        _totalOrders = res.total;
        _currentPage = nextPage;
        _isLoadingMore = false;
      });
    } catch (_) {
      if (mounted) setState(() => _isLoadingMore = false);
    }
  }

  void _onSearchChanged(String val) {
    setState(() => _searchQuery = val);
    _searchDebounce?.cancel();
    _searchDebounce = Timer(const Duration(milliseconds: 320), () {
      if (mounted) _loadOrders(reset: true);
    });
  }

  String _normalizedStatus(Map<String, dynamic> order) {
    return StatusMaster.normalize(order['status']?.toString());
  }

  ({Color fg, Color bg, String label, IconData icon}) _statusStyle(String status) {
    return StatusMaster.style(status, module: 'order');
  }

  String _fmtDateTime(String? raw) {
    final dt = DateTime.tryParse(raw ?? '')?.toLocal() ?? DateTime.now();
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    final hour12 = dt.hour % 12 == 0 ? 12 : dt.hour % 12;
    final min = dt.minute.toString().padLeft(2, '0');
    final period = dt.hour >= 12 ? 'PM' : 'AM';
    return '${dt.day.toString().padLeft(2, '0')} ${months[dt.month - 1]} ${dt.year} • ${hour12.toString().padLeft(2, '0')}:$min $period';
  }

  void _openFilterSheet() {
    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.white,
      sheetAnimationStyle: AnimationStyle(
        duration: const Duration(milliseconds: 300),
        reverseDuration: const Duration(milliseconds: 220),
      ),
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (ctx) => SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 22),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  margin: const EdgeInsets.only(bottom: 12),
                  decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(2)),
                ),
              ),
              Row(
                children: [
                  const Icon(Icons.filter_alt_rounded, color: Color(0xFF1D4ED8), size: 20),
                  const SizedBox(width: 8),
                  const Expanded(
                    child: Text('Filter Orders', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                  ),
                  IconButton(
                    icon: const Icon(Icons.close_rounded, color: Color(0xFF64748B)),
                    onPressed: () => Navigator.of(ctx).pop(),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              const Text('ORDER STATUS', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.7)),
              const SizedBox(height: 10),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  for (final item in const [
                    ('all', 'All Orders'),
                    ('pending', 'Pending'),
                    ('approved', 'Approved'),
                    ('dispatched', 'Dispatched'),
                    ('delivered', 'Delivered'),
                    ('cancelled', 'Cancelled'),
                    ('delayed', 'Delayed'),
                    ('hold', 'Hold'),
                  ])
                    ChoiceChip(
                      label: Text(item.$2),
                      selected: _statusFilter == item.$1,
                      onSelected: (_) {
                        Navigator.of(ctx).pop();
                        setState(() => _statusFilter = item.$1);
                        _loadOrders(reset: true);
                      },
                    ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _openOrderDetailScreen(Map<String, dynamic> order) {
    final orderId = (order['id'] as num?)?.toInt();
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => OrderDetailScreen(
          order: order,
          onStatusTap: () => _openEditOrderSheet(order),
          onOrderUpdated: () => _loadOrders(reset: true),
          onHoldTap: () => _openReasonActionDialog(
            order,
            targetStatus: 'hold',
            title: 'Hold Order',
            hint: 'Enter reason to hold this order...',
          ),
          onCancelRequestTap: () => _openReasonActionDialog(
            order,
            targetStatus: 'cancel_request',
            title: 'Cancel Request (Admin Approval)',
            hint: 'Enter reason for cancellation request...',
          ),
          onGenerateBillTap: () async {
            if (orderId != null) {
              await _quickUpdateOrderStatus(orderId, 'invoiced');
            }
            _openInvoiceSheet(order);
          },
          onDispatchTap: () async {
            if (orderId != null) {
              await _quickUpdateOrderStatus(orderId, 'dispatched');
            }
          },
          onResumeTap: () async {
            if (orderId != null) {
              await _quickUpdateOrderStatus(orderId, 'approved');
            }
          },
        ),
      ),
    );
  }

  void _openOrderDetailsSheet(Map<String, dynamic> order) {
    final agent = order['agent'] as Map<String, dynamic>?;
    final items = (order['items'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
    final orderNo = (order['order_number'] ?? '').toString();
    final subtotal = (order['subtotal_amount'] as num?)?.toDouble() ?? (order['total_amount'] as num?)?.toDouble() ?? 0.0;
    final discountAmt = (order['discount_amount'] as num?)?.toDouble() ?? 0.0;
    final shippingAmt = (order['shipping_charge'] as num?)?.toDouble() ?? 0.0;
    final total = (order['total_amount'] as num?)?.toDouble() ?? 0.0;
    final totalPcs = (order['total_items'] as num?)?.toInt() ?? 0;
    final notes = (order['notes'] ?? '').toString().trim();
    final statusRemark = (order['status_remark'] ?? '').toString().trim();
    final status = _normalizedStatus(order);
    final stStyle = _statusStyle(status);
    final Color statusFg = stStyle.fg;
    final Color statusBg = stStyle.bg;
    final String statusLabel = stStyle.label;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Container(
        constraints: BoxConstraints(maxHeight: MediaQuery.of(context).size.height * 0.85),
        decoration: const BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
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
                  margin: const EdgeInsets.only(top: 12, bottom: 8),
                  decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(2)),
                ),
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 4, 12, 10),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Flexible(
                                child: Text(
                                  orderNo,
                                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                                ),
                              ),
                              const SizedBox(width: 6),
                              GestureDetector(
                                onTap: () {
                                  Clipboard.setData(ClipboardData(text: orderNo));
                                  ScaffoldMessenger.of(context).showSnackBar(
                                    const SnackBar(content: Text('Order number copied!')),
                                  );
                                },
                                child: const Icon(Icons.copy_rounded, size: 16, color: Color(0xFF1D4ED8)),
                              ),
                            ],
                          ),
                          Text(_fmtDateTime(order['created_at']?.toString()), style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
                        ],
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(color: statusBg, borderRadius: BorderRadius.circular(999)),
                      child: Text(statusLabel, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: statusFg)),
                    ),
                    IconButton(
                      icon: const Icon(Icons.close_rounded, color: Color(0xFF64748B)),
                      onPressed: () => Navigator.of(ctx).pop(),
                    ),
                  ],
                ),
              ),
              const Divider(height: 1, color: Color(0xFFE2E8F0)),
              Flexible(
                child: ListView(
                  shrinkWrap: true,
                  padding: const EdgeInsets.fromLTRB(20, 14, 20, 16),
                  children: [
                    if (statusRemark.isNotEmpty) ...[
                      Container(
                        padding: const EdgeInsets.all(11),
                        margin: const EdgeInsets.only(bottom: 12),
                        decoration: BoxDecoration(
                          color: const Color(0xFFFEF2F2),
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(color: const Color(0xFFFECACA)),
                        ),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Icon(Icons.info_outline_rounded, size: 17, color: Color(0xFFDC2626)),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                'Remark ($statusLabel): $statusRemark',
                                style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Color(0xFF991B1B)),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                    // Partner Details Box
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: const Color(0xFFF8FAFC),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('PARTNER DETAILS', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.6)),
                          const SizedBox(height: 6),
                          Text((agent?['shop_name'] ?? 'Partner').toString(), style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                          Text(
                            'ID: ${agent?['partner_code'] ?? agent?['agent_code'] ?? '-'}${(agent?['phone'] ?? '').toString().isNotEmpty ? ' • ${agent?['phone']}' : ''}',
                            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF475569)),
                          ),
                          if ((agent?['address'] ?? agent?['city'] ?? '').toString().isNotEmpty)
                            Text(
                              (agent?['address'] ?? agent?['city']).toString(),
                              style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                            ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 14),
                    Text('ORDERED ITEMS (${items.length} SKUs • $totalPcs Pcs)', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.6)),
                    const SizedBox(height: 8),
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                      ),
                      child: Column(
                        children: [
                          for (int idx = 0; idx < items.length; idx++) ...[
                            if (idx > 0) const Divider(height: 14, color: Color(0xFFF1F5F9)),
                            Builder(
                              builder: (_) {
                                final li = items[idx];
                                final ci = li['clothing_item'] as Map<String, dynamic>?;
                                final qty = (li['quantity'] as num?)?.toInt() ?? 0;
                                final unitPrice = (li['unit_price'] as num?)?.toDouble() ?? 0;
                                final lineTotal = (li['line_total'] as num?)?.toDouble() ?? (qty * unitPrice);
                                return Row(
                                  children: [
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Text((ci?['name'] ?? 'Product').toString(), style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
                                          Text(
                                            '${ci?['sku'] ?? ''} • Size ${ci?['size'] ?? '-'} • $qty × ₹${unitPrice.toStringAsFixed(0)}',
                                            style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                                          ),
                                        ],
                                      ),
                                    ),
                                    Text('₹${lineTotal.toStringAsFixed(0)}', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                                  ],
                                );
                              },
                            ),
                          ],
                        ],
                      ),
                    ),
                    const SizedBox(height: 14),
                    // Price Summary Box
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: const Color(0xFFF8FAFC),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                      ),
                      child: Column(
                        children: [
                          _InvoiceRow(label: 'Subtotal', value: '₹${subtotal.toStringAsFixed(0)}'),
                          if (discountAmt > 0)
                            _InvoiceRow(label: 'Discount', value: '- ₹${discountAmt.toStringAsFixed(0)}', valueColor: const Color(0xFF16A34A)),
                          if (shippingAmt > 0)
                            _InvoiceRow(label: 'Shipping Charge', value: '+ ₹${shippingAmt.toStringAsFixed(0)}'),
                          const Divider(height: 14, color: Color(0xFFE2E8F0)),
                          _InvoiceRow(label: 'Grand Total', value: '₹${total.toStringAsFixed(0)}', isBold: true, valueColor: const Color(0xFF1D4ED8)),
                        ],
                      ),
                    ),
                    if (notes.isNotEmpty) ...[
                      const SizedBox(height: 12),
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: const Color(0xFFFFFBEB),
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(color: const Color(0xFFFDE68A)),
                        ),
                        child: Text('Note: $notes', style: const TextStyle(fontSize: 12, color: Color(0xFF92400E))),
                      ),
                    ],
                    Builder(builder: (_) {
                      final thumbUrl = (order['thumbnail_url'] ?? '').toString();
                      final gallery = (order['gallery_urls'] as List? ?? [])
                          .map((e) => e.toString())
                          .where((e) => e.isNotEmpty)
                          .toList();
                      final allPhotos = <String>[
                        if (thumbUrl.isNotEmpty) thumbUrl,
                        ...gallery,
                      ];
                      if (allPhotos.isEmpty) return const SizedBox.shrink();
                      return Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const SizedBox(height: 14),
                          const Text('Order Photos', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                          const SizedBox(height: 8),
                          SizedBox(
                            height: 76,
                            child: ListView.separated(
                              scrollDirection: Axis.horizontal,
                              itemCount: allPhotos.length,
                              separatorBuilder: (context, index) => const SizedBox(width: 8),
                              itemBuilder: (_, i) => ClipRRect(
                                borderRadius: BorderRadius.circular(10),
                                child: Image.network(
                                  allPhotos[i],
                                  width: 76,
                                  height: 76,
                                  fit: BoxFit.cover,
                                  errorBuilder: (context, error, stackTrace) => Container(
                                    width: 76,
                                    height: 76,
                                    color: const Color(0xFFF1F5F9),
                                    child: const Icon(Icons.broken_image_outlined, color: Color(0xFF94A3B8)),
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ],
                      );
                    }),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.fromLTRB(20, 10, 20, 14),
                decoration: const BoxDecoration(border: Border(top: BorderSide(color: Color(0xFFE2E8F0)))),
                child: Builder(
                  builder: (_) {
                    final st = _normalizedStatus(order);
                    final orderId = (order['id'] as num?)?.toInt();
                    if (st == 'pending') {
                      return Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          SizedBox(
                            width: double.infinity,
                            child: FilledButton.icon(
                              onPressed: () => _launchOrderWhatsApp(order, isDelivery: false),
                              icon: const Icon(Icons.chat_rounded, size: 17),
                              label: const Text('Send Approval on WhatsApp', style: TextStyle(fontWeight: FontWeight.w700)),
                              style: FilledButton.styleFrom(
                                backgroundColor: const Color(0xFF16A34A),
                                padding: const EdgeInsets.symmetric(vertical: 11),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                              ),
                            ),
                          ),
                          const SizedBox(height: 8),
                          SizedBox(
                            width: double.infinity,
                            child: OutlinedButton.icon(
                              onPressed: () {
                                Navigator.of(ctx).pop();
                                _openEditOrderSheet(order);
                              },
                              icon: const Icon(Icons.edit_outlined, size: 16),
                              label: const Text('Edit Order', style: TextStyle(fontWeight: FontWeight.w700)),
                              style: OutlinedButton.styleFrom(
                                foregroundColor: const Color(0xFF1D4ED8),
                                side: const BorderSide(color: Color(0xFFCBD5E1)),
                                padding: const EdgeInsets.symmetric(vertical: 11),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                              ),
                            ),
                          ),
                        ],
                      );
                    }
                    if (st == 'approved' || st == 'confirmed') {
                      return Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: OutlinedButton.icon(
                                  onPressed: () {
                                    Navigator.of(ctx).pop();
                                    _openReasonActionDialog(
                                      order,
                                      targetStatus: 'hold',
                                      title: 'Hold Order',
                                      hint: 'Enter reason to hold this order...',
                                    );
                                  },
                                  icon: const Icon(Icons.pause_circle_outline_rounded, size: 16),
                                  label: const Text('Hold', style: TextStyle(fontWeight: FontWeight.w700)),
                                  style: OutlinedButton.styleFrom(
                                    foregroundColor: const Color(0xFFD97706),
                                    side: const BorderSide(color: Color(0xFFFDE68A)),
                                    padding: const EdgeInsets.symmetric(vertical: 11),
                                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                  ),
                                ),
                              ),
                              const SizedBox(width: 8),
                              Expanded(
                                child: OutlinedButton.icon(
                                  onPressed: () {
                                    Navigator.of(ctx).pop();
                                    _openReasonActionDialog(
                                      order,
                                      targetStatus: 'cancel_request',
                                      title: 'Cancel Request (Admin Approval)',
                                      hint: 'Enter reason for cancellation request...',
                                    );
                                  },
                                  icon: const Icon(Icons.cancel_outlined, size: 16),
                                  label: const Text('Cancel Req', style: TextStyle(fontWeight: FontWeight.w700)),
                                  style: OutlinedButton.styleFrom(
                                    foregroundColor: const Color(0xFFDC2626),
                                    side: const BorderSide(color: Color(0xFFFECACA)),
                                    padding: const EdgeInsets.symmetric(vertical: 11),
                                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 8),
                          SizedBox(
                            width: double.infinity,
                            child: FilledButton.icon(
                              onPressed: () async {
                                Navigator.of(ctx).pop();
                                if (orderId != null) {
                                  await _quickUpdateOrderStatus(orderId, 'invoiced');
                                }
                                _openInvoiceSheet(order);
                              },
                              icon: const Icon(Icons.receipt_long_rounded, size: 17),
                              label: const Text('Generate Bill & Move to Dispatch', style: TextStyle(fontWeight: FontWeight.w700)),
                              style: FilledButton.styleFrom(
                                backgroundColor: const Color(0xFF1D4ED8),
                                padding: const EdgeInsets.symmetric(vertical: 11),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                              ),
                            ),
                          ),
                        ],
                      );
                    }
                    if (st == 'hold') {
                      return Row(
                        children: [
                          Expanded(
                            child: OutlinedButton.icon(
                              onPressed: () {
                                Navigator.of(ctx).pop();
                                _openReasonActionDialog(
                                  order,
                                  targetStatus: 'cancel_request',
                                  title: 'Cancel Request (Admin Approval)',
                                  hint: 'Enter reason for cancellation request...',
                                );
                              },
                              icon: const Icon(Icons.cancel_outlined, size: 16),
                              label: const Text('Cancel Req', style: TextStyle(fontWeight: FontWeight.w700)),
                              style: OutlinedButton.styleFrom(
                                foregroundColor: const Color(0xFFDC2626),
                                side: const BorderSide(color: Color(0xFFFECACA)),
                                padding: const EdgeInsets.symmetric(vertical: 11),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                              ),
                            ),
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: FilledButton.icon(
                              onPressed: () async {
                                Navigator.of(ctx).pop();
                                if (orderId != null) {
                                  await _quickUpdateOrderStatus(orderId, 'approved');
                                }
                              },
                              icon: const Icon(Icons.play_arrow_rounded, size: 17),
                              label: const Text('Resume Order', style: TextStyle(fontWeight: FontWeight.w700)),
                              style: FilledButton.styleFrom(
                                backgroundColor: const Color(0xFF16A34A),
                                padding: const EdgeInsets.symmetric(vertical: 11),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                              ),
                            ),
                          ),
                        ],
                      );
                    }
                    if (st == 'invoiced') {
                      return SizedBox(
                        width: double.infinity,
                        child: FilledButton.icon(
                          onPressed: () async {
                            Navigator.of(ctx).pop();
                            if (orderId != null) {
                              await _quickUpdateOrderStatus(orderId, 'dispatched');
                            }
                          },
                          icon: const Icon(Icons.local_shipping_outlined, size: 17),
                          label: const Text('Dispatch Order', style: TextStyle(fontWeight: FontWeight.w700)),
                          style: FilledButton.styleFrom(
                            backgroundColor: const Color(0xFF7C3AED),
                            padding: const EdgeInsets.symmetric(vertical: 11),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                          ),
                        ),
                      );
                    }
                    if (st == 'dispatched') {
                      return SizedBox(
                        width: double.infinity,
                        child: FilledButton.icon(
                          onPressed: () => _launchOrderWhatsApp(order, isDelivery: true),
                          icon: const Icon(Icons.chat_rounded, size: 17),
                          label: const Text('Send Delivery Link on WhatsApp', style: TextStyle(fontWeight: FontWeight.w700)),
                          style: FilledButton.styleFrom(
                            backgroundColor: const Color(0xFF16A34A),
                            padding: const EdgeInsets.symmetric(vertical: 11),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                          ),
                        ),
                      );
                    }
                    return Row(
                      children: [
                        Expanded(
                          child: FilledButton.icon(
                            onPressed: () {
                              Navigator.of(ctx).pop();
                              _openInvoiceSheet(order);
                            },
                            icon: const Icon(Icons.description_outlined, size: 16),
                            label: const Text('View Bill / Invoice', style: TextStyle(fontWeight: FontWeight.w700)),
                            style: FilledButton.styleFrom(
                              backgroundColor: const Color(0xFF16A34A),
                              padding: const EdgeInsets.symmetric(vertical: 11),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                            ),
                          ),
                        ),
                      ],
                    );
                  },
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Future<void> _launchOrderWhatsApp(Map<String, dynamic> order, {required bool isDelivery}) async {
    final agent = order['agent'] as Map<String, dynamic>?;
    final rawPhone = (agent?['phone'] ?? '').toString().replaceAll(RegExp(r'\D+'), '');
    if (rawPhone.length < 10) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Partner mobile number is not available.')),
      );
      return;
    }
    final phone10 = rawPhone.substring(rawPhone.length - 10);
    final orderNo = (order['order_number'] ?? 'ORD').toString();
    final total = (order['total_amount'] as num?)?.toDouble() ?? 0.0;
    final pcs = (order['total_items'] as num?)?.toInt() ?? 0;
    final link = isDelivery
        ? (order['delivery_confirm_url'] ?? '').toString()
        : (order['approval_url'] ?? '').toString();
    final msg = isDelivery
        ? 'Hello ${agent?['shop_name'] ?? 'Partner'},\nYour REDYON order $orderNo ($pcs pcs, ₹${total.toStringAsFixed(0)}) has been dispatched!\nPlease open this link & verify your registered mobile number ($phone10) to confirm delivery (Accept / Not Received):\n$link'
        : 'Hello ${agent?['shop_name'] ?? 'Partner'},\nYour REDYON order $orderNo ($pcs pcs, ₹${total.toStringAsFixed(0)}) is pending your approval.\nPlease open this link & verify your registered mobile number ($phone10) to Approve or Reject:\n$link';
    final uri = Uri.parse('https://wa.me/91$phone10?text=${Uri.encodeComponent(msg)}');
    final opened = await launchUrl(uri, mode: LaunchMode.externalApplication);
    if (!opened && mounted) {
      await Clipboard.setData(ClipboardData(text: msg));
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('WhatsApp app not found; message & link copied to clipboard!')),
      );
      if (link.isNotEmpty) {
        await launchUrl(Uri.parse(link), mode: LaunchMode.externalApplication);
      }
    }
  }

  Future<void> _quickUpdateOrderStatus(int orderId, String status, {String? remark}) async {
    try {
      final api = context.read<DistributorProvider>().api;
      await api.updatePartnerOrder(
        orderId,
        status: status,
        statusRemark: remark,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Order updated to ${status.toUpperCase()}'),
          backgroundColor: const Color(0xFF16A34A),
        ),
      );
      await _loadOrders(reset: true);
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString().replaceFirst('Exception: ', '')),
          backgroundColor: const Color(0xFFDC2626),
        ),
      );
    }
  }

  void _openReasonActionDialog(
    Map<String, dynamic> order, {
    required String targetStatus,
    required String title,
    required String hint,
  }) {
    final orderId = (order['id'] as num?)?.toInt();
    if (orderId == null) return;
    final ctrl = TextEditingController();
    String? err;
    bool saving = false;

    showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          title: Text(title, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(
                controller: ctrl,
                maxLines: 3,
                decoration: InputDecoration(
                  hintText: hint,
                  errorText: err,
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                ),
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: saving ? null : () => Navigator.of(ctx).pop(),
              child: const Text('Cancel'),
            ),
            FilledButton(
              onPressed: saving
                  ? null
                  : () async {
                      final reason = ctrl.text.trim();
                      if (reason.isEmpty) {
                        setDialogState(() => err = 'Reason is required');
                        return;
                      }
                      setDialogState(() => saving = true);
                      Navigator.of(ctx).pop();
                      await _quickUpdateOrderStatus(orderId, targetStatus, remark: reason);
                    },
              child: const Text('Submit'),
            ),
          ],
        ),
      ),
    );
  }

  void _openEditOrderSheet(Map<String, dynamic> order) {
    final orderId = (order['id'] as num?)?.toInt();
    if (orderId == null) return;
    String selectedStatus = _normalizedStatus(order);
    final remarkCtrl = TextEditingController(text: (order['status_remark'] ?? '').toString());
    final notesCtrl = TextEditingController(text: (order['notes'] ?? '').toString());
    bool saving = false;
    String? remarkError;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          final needsRemark = selectedStatus == 'cancelled' ||
              selectedStatus == 'cancel_request' ||
              selectedStatus == 'delayed' ||
              selectedStatus == 'hold';
          return SafeArea(
            top: false,
            child: SingleChildScrollView(
              padding: EdgeInsets.fromLTRB(20, 16, 20, MediaQuery.of(ctx).viewInsets.bottom + 24),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Update Status • ${order['order_number'] ?? ''}',
                    style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                  ),
                  const SizedBox(height: 12),
                  const Text('Order Status', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF64748B))),
                  const SizedBox(height: 8),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      for (final st in const [
                        ('pending', 'Pending'),
                        ('approved', 'Approved'),
                        ('dispatched', 'Dispatched'),
                        ('delivered', 'Delivered'),
                        ('cancelled', 'Cancel'),
                        ('delayed', 'Delayed'),
                        ('hold', 'Hold'),
                        ('cancel_request', 'Cancel Request'),
                      ])
                        ChoiceChip(
                          label: Text(st.$2, style: const TextStyle(fontWeight: FontWeight.w600)),
                          selected: selectedStatus == st.$1,
                          onSelected: (_) => setSheetState(() {
                            selectedStatus = st.$1;
                            remarkError = null;
                          }),
                        ),
                    ],
                  ),
                  if (needsRemark) ...[
                    const SizedBox(height: 14),
                    TextField(
                      controller: remarkCtrl,
                      maxLines: 2,
                      onChanged: (_) {
                        if (remarkError != null) {
                          setSheetState(() => remarkError = null);
                        }
                      },
                      decoration: InputDecoration(
                        labelText: 'Remark * (Required for ${selectedStatus == 'cancelled' ? 'Cancel' : selectedStatus == 'delayed' ? 'Delayed' : 'Hold'})',
                        hintText: 'Enter reason...',
                        errorText: remarkError,
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                        focusedBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(10),
                          borderSide: const BorderSide(color: Color(0xFFDC2626), width: 1.5),
                        ),
                      ),
                    ),
                  ],
                  const SizedBox(height: 14),
                  TextField(
                    controller: notesCtrl,
                    maxLines: 2,
                    decoration: InputDecoration(
                      labelText: 'Order Notes',
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                  const SizedBox(height: 16),
                  SizedBox(
                    width: double.infinity,
                    child: FilledButton(
                      onPressed: saving
                          ? null
                          : () async {
                              if (needsRemark && remarkCtrl.text.trim().isEmpty) {
                                setSheetState(() => remarkError = 'Please enter a remark');
                                return;
                              }
                              setSheetState(() => saving = true);
                              try {
                                final provider = context.read<DistributorProvider>();
                                await provider.api.updatePartnerOrder(
                                  orderId,
                                  status: selectedStatus,
                                  statusRemark: needsRemark ? remarkCtrl.text.trim() : '',
                                  notes: notesCtrl.text.trim(),
                                );
                                await provider.refreshAll();
                                if (ctx.mounted) Navigator.of(ctx).pop();
                                if (mounted) {
                                  ScaffoldMessenger.of(context).showSnackBar(
                                    const SnackBar(
                                      content: Text('Order status & details updated!'),
                                      backgroundColor: Color(0xFF16A34A),
                                    ),
                                  );
                                }
                                _loadOrders(reset: true);
                              } catch (e) {
                                setSheetState(() => saving = false);
                                if (mounted) {
                                  ScaffoldMessenger.of(context).showSnackBar(
                                    SnackBar(content: Text(e.toString().replaceFirst('Exception: ', ''))),
                                  );
                                }
                              }
                            },
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFF1D4ED8),
                        padding: const EdgeInsets.symmetric(vertical: 13),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                      child: saving
                          ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                          : const Text('Save Status & Notes', style: TextStyle(fontWeight: FontWeight.w700)),
                    ),
                  ),
                const SizedBox(height: 10),
                SizedBox(
                  width: double.infinity,
                  child: OutlinedButton.icon(
                    onPressed: saving
                        ? null
                        : () async {
                            Navigator.of(ctx).pop();
                            await Navigator.of(context).push(
                              MaterialPageRoute(
                                builder: (_) => MakeOrderScreen(initialOrder: order),
                              ),
                            );
                            _loadOrders(reset: true);
                          },
                    icon: const Icon(Icons.shopping_cart_checkout_rounded, size: 18),
                    label: const Text('Edit Items & Qty in Cart', style: TextStyle(fontWeight: FontWeight.w700)),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: const Color(0xFF1D4ED8),
                      side: const BorderSide(color: Color(0xFF93C5FD)),
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                ),
                const SizedBox(height: 4),
                SizedBox(
                  width: double.infinity,
                  child: TextButton.icon(
                    onPressed: saving
                        ? null
                        : () {
                            Navigator.of(ctx).pop();
                            _openEditRequestDialog(order);
                          },
                    icon: const Icon(Icons.support_agent_rounded, size: 17),
                    label: const Text('Send Edit Request to Admin'),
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

  void _openEditRequestDialog(Map<String, dynamic> order) {
    final orderId = (order['id'] as num?)?.toInt();
    if (orderId == null) return;
    final reasonCtrl = TextEditingController();
    bool submitting = false;
    String? errorText;

    showDialog(
      context: context,
      barrierDismissible: !submitting,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => Dialog(
          backgroundColor: Colors.white,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
          insetPadding: const EdgeInsets.symmetric(horizontal: 24),
          child: Padding(
            padding: const EdgeInsets.fromLTRB(20, 24, 20, 20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  width: 56,
                  height: 56,
                  decoration: const BoxDecoration(
                    color: Color(0xFFE0ECFF),
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    Icons.edit_outlined,
                    size: 26,
                    color: Color(0xFF1D4ED8),
                  ),
                ),
                const SizedBox(height: 16),
                const Text(
                  'Why you want edit\nthis order?',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.w800,
                    color: Color(0xFF0F172A),
                    height: 1.25,
                  ),
                ),
                const SizedBox(height: 16),
                TextField(
                  controller: reasonCtrl,
                  maxLines: 4,
                  maxLength: 500,
                  onChanged: (_) {
                    if (errorText != null) {
                      setDialogState(() => errorText = null);
                    } else {
                      setDialogState(() {});
                    }
                  },
                  decoration: InputDecoration(
                    hintText: 'Type your reason here...',
                    hintStyle: const TextStyle(color: Color(0xFF94A3B8), fontSize: 13.5),
                    errorText: errorText,
                    filled: true,
                    fillColor: Colors.white,
                    contentPadding: const EdgeInsets.all(14),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                      borderSide: const BorderSide(color: Color(0xFFCBD5E1)),
                    ),
                    enabledBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                      borderSide: const BorderSide(color: Color(0xFFCBD5E1)),
                    ),
                    focusedBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                      borderSide: const BorderSide(color: Color(0xFF2563EB), width: 1.5),
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed: submitting ? null : () => Navigator.of(ctx).pop(),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: const Color(0xFF2563EB),
                          side: const BorderSide(color: Color(0xFF93C5FD)),
                          padding: const EdgeInsets.symmetric(vertical: 13),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                        child: const Text('Cancel', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: ElevatedButton(
                        onPressed: submitting
                            ? null
                            : () async {
                                final reason = reasonCtrl.text.trim();
                                if (reason.length < 3) {
                                  setDialogState(() => errorText = 'Please enter a valid reason (min 3 chars).');
                                  return;
                                }
                                setDialogState(() => submitting = true);
                                try {
                                  final api = context.read<DistributorProvider>().api;
                                  final res = await api.requestOrderEdit(orderId: orderId, reason: reason);
                                  if (ctx.mounted) Navigator.of(ctx).pop();
                                  if (mounted) {
                                    ScaffoldMessenger.of(context).showSnackBar(
                                      SnackBar(
                                        content: Text((res['message'] ?? 'Edit request sent to admin!').toString()),
                                        backgroundColor: const Color(0xFF16A34A),
                                      ),
                                    );
                                  }
                                  _loadOrders(reset: true);
                                } catch (e) {
                                  setDialogState(() => submitting = false);
                                  if (mounted) {
                                    ScaffoldMessenger.of(context).showSnackBar(
                                      SnackBar(content: Text(e.toString().replaceFirst('Exception: ', ''))),
                                    );
                                  }
                                }
                              },
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF2563EB),
                          foregroundColor: Colors.white,
                          elevation: 0,
                          padding: const EdgeInsets.symmetric(vertical: 13),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                        child: submitting
                            ? const SizedBox(
                                width: 18,
                                height: 18,
                                child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                              )
                            : const Text('Submit', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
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

  void _openInvoiceSheet(Map<String, dynamic> order) {
    showDialog(
      context: context,
      builder: (ctx) => Dialog(
        backgroundColor: Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        insetPadding: const EdgeInsets.symmetric(horizontal: 24),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(22, 26, 22, 22),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(
                Icons.error_outline_rounded,
                size: 58,
                color: Color(0xFFEA580C),
              ),
              const SizedBox(height: 16),
              RichText(
                textAlign: TextAlign.center,
                text: const TextSpan(
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                    color: Color(0xFF0F172A),
                    height: 1.45,
                  ),
                  children: [
                    TextSpan(
                      text: 'Please ensure that the invoice\nis generated only if the order is\ndelivered to the Redyon Partner\nwithin ',
                    ),
                    TextSpan(
                      text: '24 hours.',
                      style: TextStyle(
                        color: Color(0xFFDC2626),
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 22),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      onPressed: () => Navigator.of(ctx).pop(),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: const Color(0xFF2563EB),
                        side: const BorderSide(color: Color(0xFF93C5FD)),
                        padding: const EdgeInsets.symmetric(vertical: 13),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                      child: const Text('Cancel', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    flex: 2,
                    child: ElevatedButton.icon(
                      onPressed: () {
                        Navigator.of(ctx).pop();
                        _showInvoiceSheet(order);
                      },
                      icon: const Icon(Icons.receipt_long_outlined, size: 17),
                      label: const Text('Generate Invoice', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF2563EB),
                        foregroundColor: Colors.white,
                        elevation: 0,
                        padding: const EdgeInsets.symmetric(vertical: 13),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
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
  }

  void _showInvoiceSheet(Map<String, dynamic> order) {
    final agent = order['agent'] as Map<String, dynamic>?;
    final items = (order['items'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
    final orderNo = (order['order_number'] ?? '').toString();
    final subtotal = (order['subtotal_amount'] as num?)?.toDouble() ?? (order['total_amount'] as num?)?.toDouble() ?? 0.0;
    final discountAmt = (order['discount_amount'] as num?)?.toDouble() ?? 0.0;
    final shippingAmt = (order['shipping_charge'] as num?)?.toDouble() ?? 0.0;
    final total = (order['total_amount'] as num?)?.toDouble() ?? 0.0;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (ctx) => SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Icon(Icons.receipt_long_rounded, color: Color(0xFF16A34A), size: 22),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'Invoice • $orderNo',
                      style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.close_rounded),
                    onPressed: () => Navigator.of(ctx).pop(),
                  ),
                ],
              ),
              Text(
                'Partner: ${agent?['shop_name'] ?? '-'} (${agent?['partner_code'] ?? agent?['agent_code'] ?? ''})',
                style: const TextStyle(fontSize: 12.5, color: Color(0xFF475569), fontWeight: FontWeight.w600),
              ),
              const Divider(height: 20),
              for (final li in items)
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 4),
                  child: Row(
                    children: [
                      Expanded(
                        child: Text(
                          '${(li['clothing_item']?['name'] ?? 'Item')} × ${li['quantity']}',
                          style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
                        ),
                      ),
                      Text(
                        '₹${((li['line_total'] as num?)?.toDouble() ?? 0).toStringAsFixed(0)}',
                        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
                      ),
                    ],
                  ),
                ),
              const Divider(height: 18),
              _InvoiceRow(label: 'Subtotal', value: '₹${subtotal.toStringAsFixed(0)}'),
              if (discountAmt > 0)
                _InvoiceRow(label: 'Discount', value: '- ₹${discountAmt.toStringAsFixed(0)}', valueColor: const Color(0xFF16A34A)),
              if (shippingAmt > 0)
                _InvoiceRow(label: 'Shipping', value: '+ ₹${shippingAmt.toStringAsFixed(0)}'),
              const SizedBox(height: 6),
              _InvoiceRow(
                label: 'Total Invoice Amount',
                value: '₹${total.toStringAsFixed(0)}',
                isBold: true,
                valueColor: const Color(0xFF1D4ED8),
              ),
              const SizedBox(height: 16),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () {
                        Clipboard.setData(ClipboardData(
                          text: 'REDYON INVOICE\nOrder: $orderNo\nPartner: ${agent?['shop_name'] ?? '-'}\nTotal: ₹${total.toStringAsFixed(0)}',
                        ));
                        Navigator.of(ctx).pop();
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(content: Text('Invoice details copied!')),
                        );
                      },
                      icon: const Icon(Icons.copy_rounded, size: 17),
                      label: const Text('Copy'),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: const Color(0xFF1D4ED8),
                        side: const BorderSide(color: Color(0xFF93C5FD)),
                        padding: const EdgeInsets.symmetric(vertical: 13),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    flex: 2,
                    child: FilledButton.icon(
                      onPressed: () async {
                        final orderId = (order['id'] as num?)?.toInt();
                        final orderNo = (order['order_number'] ?? 'ORD').toString();
                        if (orderId == null) return;
                        Navigator.of(ctx).pop();
                        await PoPdfDownloader.downloadAndOpen(
                          context,
                          orderId: orderId,
                          orderNumber: orderNo,
                        );
                      },
                      icon: const Icon(Icons.picture_as_pdf_rounded, size: 18),
                      label: const Text('Download PDF', style: TextStyle(fontWeight: FontWeight.w700)),
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFF16A34A),
                        padding: const EdgeInsets.symmetric(vertical: 13),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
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
  }

  @override
  Widget build(BuildContext context) {
    const palette = <({Color iconColor, Color bgColor})>[
      (iconColor: Color(0xFF16A34A), bgColor: Color(0xFFECFDF5)),
      (iconColor: Color(0xFF1D4ED8), bgColor: Color(0xFFEFF6FF)),
      (iconColor: Color(0xFF7C3AED), bgColor: Color(0xFFF3E8FF)),
      (iconColor: Color(0xFFD97706), bgColor: Color(0xFFFEF3C7)),
    ];

    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          const RedyonSubHeader(
            title: 'Sales List',
            icon: Icons.description_outlined,
            iconColor: Color(0xFF1D4ED8),
            iconBgColor: Color(0xFFEFF6FF),
          ),
          // Full-width Search Bar
          Container(
            padding: const EdgeInsets.fromLTRB(14, 10, 14, 10),
            decoration: const BoxDecoration(
              color: Colors.white,
              border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0))),
            ),
            child: Container(
              height: 42,
              decoration: BoxDecoration(
                color: const Color(0xFFF8FAFC),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: TextField(
                controller: _searchController,
                onChanged: _onSearchChanged,
                style: const TextStyle(fontSize: 13),
                decoration: InputDecoration(
                  hintText: 'Search by PO No., Partner Name...',
                  hintStyle: const TextStyle(fontSize: 12.5, color: Color(0xFF94A3B8)),
                  prefixIcon: const Icon(Icons.search_rounded, size: 19, color: Color(0xFF64748B)),
                  suffixIcon: _searchQuery.isNotEmpty
                      ? IconButton(
                          icon: const Icon(Icons.clear_rounded, size: 17),
                          onPressed: () {
                            _searchController.clear();
                            _onSearchChanged('');
                          },
                        )
                      : null,
                  border: InputBorder.none,
                  contentPadding: const EdgeInsets.symmetric(vertical: 10),
                ),
              ),
            ),
          ),

          // Orders List (10 per page + Scroll Skeleton Effect)
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => _loadOrders(reset: true),
              child: _isLoading
                  ? const _OrdersSkeletonList(itemCount: 5)
                  : _error != null
                      ? ListView(
                          children: [
                            Padding(
                              padding: const EdgeInsets.all(24),
                              child: Column(
                                children: [
                                  const Icon(Icons.cloud_off_rounded, size: 40, color: Color(0xFF94A3B8)),
                                  const SizedBox(height: 8),
                                  Text(_error!, textAlign: TextAlign.center, style: const TextStyle(color: Color(0xFFDC2626))),
                                  const SizedBox(height: 10),
                                  OutlinedButton(onPressed: () => _loadOrders(reset: true), child: const Text('Retry')),
                                ],
                              ),
                            ),
                          ],
                        )
                      : _orders.isEmpty
                          ? ListView(
                              children: const [
                                Padding(
                                  padding: EdgeInsets.all(40),
                                  child: Column(
                                    children: [
                                      Icon(Icons.receipt_long_outlined, size: 46, color: Color(0xFF94A3B8)),
                                      SizedBox(height: 10),
                                      Text('No Orders Found', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Color(0xFF1E293B))),
                                      SizedBox(height: 4),
                                      Text(
                                        'Orders created from Make Order will appear here.',
                                        textAlign: TextAlign.center,
                                        style: TextStyle(fontSize: 12.5, color: Color(0xFF64748B)),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            )
                          : ListView.separated(
                              controller: _scrollController,
                              padding: const EdgeInsets.fromLTRB(14, 12, 14, 24),
                              itemCount: _orders.length + (_isLoadingMore ? 2 : 0),
                              separatorBuilder: (_, _) => const SizedBox(height: 10),
                              itemBuilder: (_, i) {
                                if (i >= _orders.length) {
                                  return const _OrderCardSkeleton();
                                }

                                final order = _orders[i];
                                final agent = order['agent'] as Map<String, dynamic>?;
                                final itemsList = (order['items'] as List? ?? []);
                                final status = _normalizedStatus(order);
                                final colors = palette[i % palette.length];
                                final totalAmount = (order['total_amount'] as num?)?.toDouble() ?? 0.0;
                                final totalPcs = (order['total_items'] as num?)?.toInt() ?? 0;
                                final statusRemark = (order['status_remark'] ?? '').toString().trim();

                                final stStyle = _statusStyle(status);
                                final Color statusFg = stStyle.fg;
                                final Color statusBg = stStyle.bg;
                                final String statusLabel = stStyle.label;
                                final IconData statusIcon = stStyle.icon;

                                return Material(
                                  color: Colors.white,
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(14),
                                    side: const BorderSide(color: Color(0xFFE2E8F0)),
                                  ),
                                  clipBehavior: Clip.antiAlias,
                                  child: InkWell(
                                    onTap: () => _openOrderDetailScreen(order),
                                    borderRadius: BorderRadius.circular(14),
                                    child: Padding(
                                      padding: const EdgeInsets.all(13),
                                      child: Column(
                                        children: [
                                          // Row 1: PO No + Status Badge
                                          Row(
                                            children: [
                                              Expanded(
                                                child: Column(
                                                  crossAxisAlignment: CrossAxisAlignment.start,
                                                  children: [
                                                    Text(
                                                      (order['order_number'] ?? 'ORD').toString(),
                                                      style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                                                    ),
                                                    Text(
                                                      _fmtDateTime(order['created_at']?.toString()),
                                                      style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                                                    ),
                                                  ],
                                                ),
                                              ),
                                              Container(
                                                padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                                                decoration: BoxDecoration(
                                                  color: statusBg,
                                                  borderRadius: BorderRadius.circular(999),
                                                ),
                                                child: Row(
                                                  mainAxisSize: MainAxisSize.min,
                                                  children: [
                                                    Icon(statusIcon, size: 13, color: statusFg),
                                                    const SizedBox(width: 4),
                                                    Text(
                                                      statusLabel,
                                                      style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: statusFg),
                                                    ),
                                                  ],
                                                ),
                                              ),
                                            ],
                                          ),
                                          const Divider(height: 18, color: Color(0xFFF1F5F9)),
                                          // Row 2: Partner Info + Amount
                                          Row(
                                            children: [
                                              Container(
                                                width: 40,
                                                height: 40,
                                                decoration: BoxDecoration(color: colors.bgColor, shape: BoxShape.circle),
                                                child: Icon(Icons.storefront_rounded, color: colors.iconColor, size: 20),
                                              ),
                                              const SizedBox(width: 10),
                                              Expanded(
                                                child: Column(
                                                  crossAxisAlignment: CrossAxisAlignment.start,
                                                  children: [
                                                    Text(
                                                      (agent?['shop_name'] ?? 'Partner').toString(),
                                                      maxLines: 1,
                                                      overflow: TextOverflow.ellipsis,
                                                      style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                                                    ),
                                                    Text(
                                                      '${itemsList.length} Items • $totalPcs Pcs${(agent?['city'] ?? '').toString().isNotEmpty ? ' • ${agent?['city']}' : ''}',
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
                                                  Text(
                                                    '₹${totalAmount.toStringAsFixed(0)}',
                                                    style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                                                  ),
                                                  const Text('Total Amount', style: TextStyle(fontSize: 10, color: Color(0xFF64748B))),
                                                ],
                                              ),
                                            ],
                                          ),
                                          if (statusRemark.isNotEmpty) ...[
                                            const SizedBox(height: 8),
                                            Container(
                                              width: double.infinity,
                                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                                              decoration: BoxDecoration(
                                                color: const Color(0xFFFEF2F2),
                                                borderRadius: BorderRadius.circular(8),
                                                border: Border.all(color: const Color(0xFFFECACA)),
                                              ),
                                              child: Text(
                                                'Remark: $statusRemark',
                                                maxLines: 2,
                                                overflow: TextOverflow.ellipsis,
                                                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF991B1B)),
                                              ),
                                            ),
                                          ],
                                          const SizedBox(height: 10),
                                          // Row 3: Edit request status pill (if any) + View | Edit | Invoice icon actions
                                          Row(
                                            children: [
                                              if (order['latest_edit_request'] is Map<String, dynamic>) ...[
                                                Builder(builder: (_) {
                                                  final req = order['latest_edit_request'] as Map<String, dynamic>;
                                                  final rStatus = (req['status'] ?? 'pending').toString().toLowerCase();
                                                  final bg = rStatus == 'approved'
                                                      ? const Color(0xFFECFDF5)
                                                      : rStatus == 'rejected'
                                                          ? const Color(0xFFFEF2F2)
                                                          : const Color(0xFFFFFBEB);
                                                  final fg = rStatus == 'approved'
                                                      ? const Color(0xFF16A34A)
                                                      : rStatus == 'rejected'
                                                          ? const Color(0xFFDC2626)
                                                          : const Color(0xFFD97706);
                                                  final label = rStatus == 'approved'
                                                      ? 'Edit Approved'
                                                      : rStatus == 'rejected'
                                                          ? 'Edit Rejected'
                                                          : 'Edit Requested';
                                                  return Container(
                                                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                                    decoration: BoxDecoration(
                                                      color: bg,
                                                      borderRadius: BorderRadius.circular(999),
                                                    ),
                                                    child: Text(
                                                      label,
                                                      style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: fg),
                                                    ),
                                                  );
                                                }),
                                              ],
                                              const Spacer(),
                                              if (_normalizedStatus(order) == 'pending' || _normalizedStatus(order) == 'dispatched') ...[
                                                Tooltip(
                                                  message: _normalizedStatus(order) == 'pending'
                                                      ? 'Send Approval on WhatsApp'
                                                      : 'Send Delivery Link on WhatsApp',
                                                  child: InkWell(
                                                    onTap: () => _launchOrderWhatsApp(
                                                      order,
                                                      isDelivery: _normalizedStatus(order) == 'dispatched',
                                                    ),
                                                    borderRadius: BorderRadius.circular(8),
                                                    child: Container(
                                                      width: 38,
                                                      height: 36,
                                                      decoration: BoxDecoration(
                                                        color: const Color(0xFFECFDF5),
                                                        borderRadius: BorderRadius.circular(8),
                                                        border: Border.all(color: const Color(0xFFA7F3D0)),
                                                      ),
                                                      child: const Icon(Icons.chat_rounded, size: 18, color: Color(0xFF16A34A)),
                                                    ),
                                                  ),
                                                ),
                                                const SizedBox(width: 8),
                                              ],
                                              Tooltip(
                                                message: 'View Order',
                                                child: InkWell(
                                                  onTap: () => _openOrderDetailScreen(order),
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
                                                message: 'Edit in Cart',
                                                child: InkWell(
                                                  onTap: () async {
                                                    await Navigator.of(context).push(
                                                      MaterialPageRoute(
                                                        builder: (_) => MakeOrderScreen(initialOrder: order),
                                                      ),
                                                    );
                                                    _loadOrders(reset: true);
                                                  },
                                                  borderRadius: BorderRadius.circular(8),
                                                  child: Container(
                                                    width: 38,
                                                    height: 36,
                                                    decoration: BoxDecoration(
                                                      color: const Color(0xFFEFF6FF),
                                                      borderRadius: BorderRadius.circular(8),
                                                      border: Border.all(color: const Color(0xFFBFDBFE)),
                                                    ),
                                                    child: const Icon(Icons.edit_outlined, size: 18, color: Color(0xFF1D4ED8)),
                                                  ),
                                                ),
                                              ),
                                              const SizedBox(width: 8),
                                              Tooltip(
                                                message: 'Change Status',
                                                child: InkWell(
                                                  onTap: () => _openEditOrderSheet(order),
                                                  borderRadius: BorderRadius.circular(8),
                                                  child: Container(
                                                    width: 38,
                                                    height: 36,
                                                    decoration: BoxDecoration(
                                                      color: const Color(0xFFF3E8FF),
                                                      borderRadius: BorderRadius.circular(8),
                                                      border: Border.all(color: const Color(0xFFE9D5FF)),
                                                    ),
                                                    child: const Icon(Icons.published_with_changes_rounded, size: 18, color: Color(0xFF7B1FA2)),
                                                  ),
                                                ),
                                              ),
                                              const SizedBox(width: 8),
                                              Tooltip(
                                                message: 'Download PO',
                                                child: InkWell(
                                                  onTap: () async {
                                                    final orderId = (order['id'] as num?)?.toInt();
                                                    final orderNo = (order['order_number'] ?? 'ORD').toString();
                                                    if (orderId == null) return;
                                                    await PoPdfDownloader.downloadAndOpen(
                                                      context,
                                                      orderId: orderId,
                                                      orderNumber: orderNo,
                                                    );
                                                  },
                                                  borderRadius: BorderRadius.circular(8),
                                                  child: Container(
                                                    width: 38,
                                                    height: 36,
                                                    decoration: BoxDecoration(
                                                      color: const Color(0xFFECFDF5),
                                                      borderRadius: BorderRadius.circular(8),
                                                      border: Border.all(color: const Color(0xFFA7F3D0)),
                                                    ),
                                                    child: const Icon(Icons.download_rounded, size: 18, color: Color(0xFF16A34A)),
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

class _InvoiceRow extends StatelessWidget {
  final String label;
  final String value;
  final bool isBold;
  final Color? valueColor;

  const _InvoiceRow({
    required this.label,
    required this.value,
    this.isBold = false,
    this.valueColor,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 2),
      child: Row(
        children: [
          Text(
            label,
            style: TextStyle(
              fontSize: isBold ? 14 : 13,
              fontWeight: isBold ? FontWeight.w800 : FontWeight.w500,
              color: const Color(0xFF334155),
            ),
          ),
          const Spacer(),
          Text(
            value,
            style: TextStyle(
              fontSize: isBold ? 15.5 : 13,
              fontWeight: isBold ? FontWeight.w800 : FontWeight.w700,
              color: valueColor ?? const Color(0xFF0F172A),
            ),
          ),
        ],
      ),
    );
  }
}

class _OrdersSkeletonList extends StatelessWidget {
  final int itemCount;

  const _OrdersSkeletonList({this.itemCount = 5});

  @override
  Widget build(BuildContext context) {
    return ListView.separated(
      padding: const EdgeInsets.fromLTRB(14, 12, 14, 24),
      itemCount: itemCount,
      separatorBuilder: (_, _) => const SizedBox(height: 10),
      itemBuilder: (_, _) => const _OrderCardSkeleton(),
    );
  }
}

class _OrderCardSkeleton extends StatelessWidget {
  const _OrderCardSkeleton();

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(height: 14, width: 120, decoration: BoxDecoration(color: const Color(0xFFE2E8F0), borderRadius: BorderRadius.circular(6))),
              const Spacer(),
              Container(height: 22, width: 80, decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(999))),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Container(width: 40, height: 40, decoration: const BoxDecoration(color: Color(0xFFF1F5F9), shape: BoxShape.circle)),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(height: 13, width: 140, decoration: BoxDecoration(color: const Color(0xFFE2E8F0), borderRadius: BorderRadius.circular(6))),
                    const SizedBox(height: 6),
                    Container(height: 11, width: 100, decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(6))),
                  ],
                ),
              ),
              Container(height: 16, width: 55, decoration: BoxDecoration(color: const Color(0xFFE2E8F0), borderRadius: BorderRadius.circular(6))),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(child: Container(height: 34, decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(8)))),
              const SizedBox(width: 8),
              Expanded(child: Container(height: 34, decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(8)))),
              const SizedBox(width: 8),
              Expanded(child: Container(height: 34, decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(8)))),
            ],
          ),
        ],
      ),
    );
  }
}

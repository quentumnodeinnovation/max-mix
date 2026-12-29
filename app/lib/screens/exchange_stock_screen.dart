import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../providers/distributor_provider.dart';
import '../widgets/redyon_sub_header.dart';
import 'new_exchange_flow_screen.dart';

typedef _ExchangeMenuCard = ({
  String title,
  String btnLabel,
  IconData icon,
  Color accent,
  Color bg,
  Widget Function() pageBuilder,
});

class _ExchangeMenuListScreen extends StatelessWidget {
  final String headerTitle;
  final IconData headerIcon;
  final Color headerIconColor;
  final Color headerIconBgColor;
  final List<_ExchangeMenuCard> cards;

  const _ExchangeMenuListScreen({
    required this.headerTitle,
    required this.headerIcon,
    required this.headerIconColor,
    required this.headerIconBgColor,
    required this.cards,
  });

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          RedyonSubHeader(
            title: headerTitle,
            icon: headerIcon,
            iconColor: headerIconColor,
            iconBgColor: headerIconBgColor,
          ),
          Expanded(
            child: ListView.separated(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
              itemCount: cards.length,
              separatorBuilder: (_, _) => const SizedBox(height: 12),
              itemBuilder: (_, i) {
                final c = cards[i];
                return Material(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  child: InkWell(
                    borderRadius: BorderRadius.circular(16),
                    onTap: () => Navigator.of(context).push(
                      MaterialPageRoute(builder: (_) => c.pageBuilder()),
                    ),
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 15),
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: const Color(0xFFE2E8F0), width: 1.1),
                        boxShadow: [
                          BoxShadow(
                            color: const Color(0xFF0F172A).withValues(alpha: 0.03),
                            blurRadius: 10,
                            offset: const Offset(0, 3),
                          ),
                        ],
                      ),
                      child: Row(
                        children: [
                          Container(
                            width: 48,
                            height: 48,
                            decoration: BoxDecoration(
                              color: c.bg,
                              borderRadius: BorderRadius.circular(13),
                              border: Border.all(color: c.accent.withValues(alpha: 0.18)),
                            ),
                            child: Icon(c.icon, color: c.accent, size: 23),
                          ),
                          const SizedBox(width: 14),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  c.title,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    fontSize: 15,
                                    fontWeight: FontWeight.w700,
                                    color: Color(0xFF0F172A),
                                  ),
                                ),
                                const SizedBox(height: 5),
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                  decoration: BoxDecoration(
                                    color: c.bg,
                                    borderRadius: BorderRadius.circular(6),
                                  ),
                                  child: Text(
                                    c.btnLabel,
                                    style: TextStyle(
                                      fontSize: 11,
                                      fontWeight: FontWeight.w700,
                                      color: c.accent,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                          Container(
                            width: 32,
                            height: 32,
                            decoration: BoxDecoration(
                              color: const Color(0xFFF8FAFC),
                              borderRadius: BorderRadius.circular(9),
                              border: Border.all(color: const Color(0xFFE2E8F0)),
                            ),
                            child: const Icon(
                              Icons.arrow_forward_ios_rounded,
                              size: 14,
                              color: Color(0xFF64748B),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}

class ExchangeHubScreen extends StatelessWidget {
  const ExchangeHubScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final mainMenus = <_ExchangeMenuCard>[
      (
        title: 'Sales Exchange',
        btnLabel: 'Listings, Offers & Sales Orders',
        icon: Icons.outbox_rounded,
        accent: const Color(0xFF059669),
        bg: const Color(0xFFECFDF5),
        pageBuilder: () => _ExchangeMenuListScreen(
          headerTitle: 'Sales Exchange',
          headerIcon: Icons.outbox_rounded,
          headerIconColor: const Color(0xFF059669),
          headerIconBgColor: const Color(0xFFECFDF5),
          cards: [
            (
              title: 'New Exchange',
              btnLabel: 'Create Exchange',
              icon: Icons.add_box_outlined,
              accent: const Color(0xFF7B1FA2),
              bg: const Color(0xFFF3E8FF),
              pageBuilder: () => const NewExchangeFlowScreen(),
            ),
            (
              title: 'My Exchange',
              btnLabel: 'My Listings',
              icon: Icons.inventory_2_outlined,
              accent: const Color(0xFF1D4ED8),
              bg: const Color(0xFFEFF6FF),
              pageBuilder: () => const ExchangeStockScreen(initialTabIndex: 1),
            ),
            (
              title: 'Offer for Sales',
              btnLabel: 'Incoming Offers',
              icon: Icons.local_offer_outlined,
              accent: const Color(0xFF7C3AED),
              bg: const Color(0xFFF5F3FF),
              pageBuilder: () => const ExchangeStockScreen(initialTabIndex: 4),
            ),
            (
              title: 'My Sales Exchange',
              btnLabel: 'Sales Orders',
              icon: Icons.outbox_rounded,
              accent: const Color(0xFF059669),
              bg: const Color(0xFFECFDF5),
              pageBuilder: () => const ExchangeStockScreen(initialTabIndex: 5),
            ),
          ],
        ),
      ),
      (
        title: 'Purchase Exchange',
        btnLabel: 'Available Stock, Offers & Orders',
        icon: Icons.move_to_inbox_rounded,
        accent: const Color(0xFFEA580C),
        bg: const Color(0xFFFFF7ED),
        pageBuilder: () => _ExchangeMenuListScreen(
          headerTitle: 'Purchase Exchange',
          headerIcon: Icons.move_to_inbox_rounded,
          headerIconColor: const Color(0xFFEA580C),
          headerIconBgColor: const Color(0xFFFFF7ED),
          cards: [
            (
              title: 'Exchange Purchase',
              btnLabel: 'Available Stock',
              icon: Icons.shopping_bag_outlined,
              accent: const Color(0xFFEA580C),
              bg: const Color(0xFFFFF7ED),
              pageBuilder: () => const ExchangeStockScreen(initialTabIndex: 2),
            ),
            (
              title: 'Offer for Purchase',
              btnLabel: 'Sent Offers',
              icon: Icons.receipt_long_outlined,
              accent: const Color(0xFF0284C7),
              bg: const Color(0xFFF0F9FF),
              pageBuilder: () => const ExchangeStockScreen(initialTabIndex: 3),
            ),
            (
              title: 'Purchase Exchange',
              btnLabel: 'Purchase Orders',
              icon: Icons.move_to_inbox_rounded,
              accent: const Color(0xFFD97706),
              bg: const Color(0xFFFFFBEB),
              pageBuilder: () => const ExchangeStockScreen(initialTabIndex: 6),
            ),
          ],
        ),
      ),
    ];

    return _ExchangeMenuListScreen(
      headerTitle: 'Smart Exchange',
      headerIcon: Icons.sync_rounded,
      headerIconColor: const Color(0xFF7B1FA2),
      headerIconBgColor: const Color(0xFFF3E8FF),
      cards: mainMenus,
    );
  }
}

class ExchangeStockScreen extends StatefulWidget {
  final int initialTabIndex;

  const ExchangeStockScreen({super.key, this.initialTabIndex = 0});

  @override
  State<ExchangeStockScreen> createState() => _ExchangeStockScreenState();
}

class _ExchangeStockScreenState extends State<ExchangeStockScreen> {
  final ImagePicker _picker = ImagePicker();
  bool _loading = true;
  List<Map<String, dynamic>> _available = [];
  List<Map<String, dynamic>> _myListings = [];
  List<Map<String, dynamic>> _exchangeSalesPending = [];
  List<Map<String, dynamic>> _exchangeSalesHistory = [];
  List<Map<String, dynamic>> _myStockOffers = [];
  List<Map<String, dynamic>> _purchaseOffers = [];
  List<Map<String, dynamic>> _salesExchangeOrders = [];
  List<Map<String, dynamic>> _purchaseExchangeOrders = [];
  String _myExchangeStatusFilter = 'all'; // 'all', 'listings', 'sale_requests', 'stock_offers', 'delivered'
  final TextEditingController _purchaseSearchCtrl = TextEditingController();
  String _purchaseSearchQuery = '';
  String? _filterCategory;
  String? _filterStyle;
  String? _filterFabric;
  String? _filterFit;
  final TextEditingController _offerSearchCtrl = TextEditingController();
  String _offerSearchQuery = '';
  String _offerStatusFilter = 'all'; // 'all', 'action_required', 'waiting', 'accepted', 'rejected'
  DateTime? _offerStartDate;
  DateTime? _offerEndDate;
  int _purchaseVisibleCount = 20;
  bool _purchaseLoadingMore = false;
  int _offerVisibleCount = 20;
  bool _offerLoadingMore = false;
  int _ordersVisibleCount = 20;
  bool _ordersLoadingMore = false;
  final TextEditingController _ordersSearchCtrl = TextEditingController();
  String _ordersSearchQuery = '';
  String _ordersStatusFilter = 'all'; // 'all', 'approved', 'packing', 'dispatched', 'delivered'
  DateTime? _ordersStartDate;
  DateTime? _ordersEndDate;

  final Map<int, int> _selectedStockQty = {};
  final List<XFile> _selectedPhotos = [];
  XFile? _selectedVideo;
  final TextEditingController _wantedCtrl = TextEditingController();
  bool _posting = false;

  @override
  void initState() {
    super.initState();
    _loadExchanges();
  }

  @override
  void dispose() {
    _purchaseSearchCtrl.dispose();
    _offerSearchCtrl.dispose();
    _ordersSearchCtrl.dispose();
    _wantedCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadExchanges() async {
    setState(() => _loading = true);
    try {
      final provider = context.read<DistributorProvider>();
      final res = await provider.api.getExchanges();
      final data = res['data'] as Map<String, dynamic>?;
      if (!mounted) return;
      setState(() {
        _available = (data?['available'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
        _myListings = (data?['my_listings'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
        _exchangeSalesPending = (data?['exchange_sales_pending'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
        _exchangeSalesHistory = (data?['exchange_sales_history'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
        _myStockOffers = (data?['my_stock_offers'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
        _purchaseOffers = (data?['purchase_offers'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
        _salesExchangeOrders = (data?['sales_exchange_orders'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
        if (_salesExchangeOrders.isEmpty && _myStockOffers.isNotEmpty) {
          _salesExchangeOrders = _myStockOffers.where((o) => (o['status'] ?? '').toString().toLowerCase() == 'accepted').toList();
        }
        _purchaseExchangeOrders = (data?['purchase_exchange_orders'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
        if (_purchaseExchangeOrders.isEmpty && _purchaseOffers.isNotEmpty) {
          _purchaseExchangeOrders = _purchaseOffers.where((o) => (o['status'] ?? '').toString().toLowerCase() == 'accepted').toList();
        }
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _pickPhotos() async {
    final picked = await _picker.pickMultiImage(imageQuality: 80);
    if (picked.isNotEmpty && mounted) {
      setState(() => _selectedPhotos.addAll(picked));
    }
  }

  Future<void> _pickVideo() async {
    final picked = await _picker.pickVideo(source: ImageSource.gallery);
    if (picked != null && mounted) {
      setState(() => _selectedVideo = picked);
    }
  }

  Future<void> _postListing(DistributorProvider provider) async {
    final items = _selectedStockQty.entries
        .where((e) => e.value > 0)
        .map((e) => {'clothing_item_id': e.key, 'quantity': e.value})
        .toList();

    if (items.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please select at least one stock item.')),
      );
      return;
    }

    setState(() => _posting = true);
    try {
      await provider.api.createExchange(
        items: items,
        wantedItemNote: _wantedCtrl.text,
        photoPaths: _selectedPhotos.map((p) => p.path).toList(),
        videoPath: _selectedVideo?.path,
      );
      _selectedStockQty.clear();
      _selectedPhotos.clear();
      _selectedVideo = null;
      _wantedCtrl.clear();
      if (!mounted) return;
      setState(() => _posting = false);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Exchange posted with items & media!'), backgroundColor: Color(0xFF16A34A)),
      );
      _loadExchanges();
    } catch (e) {
      if (!mounted) return;
      setState(() => _posting = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString().replaceFirst('Exception: ', '')), backgroundColor: const Color(0xFFDC2626)),
      );
    }
  }

  void _openRequestExchangeSheet(Map<String, dynamic> exchange, DistributorProvider provider) {
    final myStocks = provider.distributorStocks.where((s) => s.quantity > 0).toList();
    if (myStocks.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('You need available stock to offer in exchange.')),
      );
      return;
    }

    int offeredId = myStocks.first.clothingItemId;
    final offerQtyCtrl = TextEditingController(text: '1');
    final noteCtrl = TextEditingController();
    bool submitting = false;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) => SafeArea(
          top: false,
          child: Padding(
            padding: EdgeInsets.fromLTRB(20, 16, 20, MediaQuery.of(ctx).viewInsets.bottom + 24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Exchange Purchase • ${exchange['exchange_code'] ?? ''}',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<int>(
                  isExpanded: true,
                  initialValue: offeredId,
                  decoration: InputDecoration(
                    labelText: 'Select Your Stock to Offer',
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                  items: myStocks
                      .map((s) => DropdownMenuItem<int>(
                            value: s.clothingItemId,
                            child: Text('${s.item.name} (${s.quantity} pcs)', maxLines: 1, overflow: TextOverflow.ellipsis),
                          ))
                      .toList(),
                  onChanged: (v) {
                    if (v != null) setSheetState(() => offeredId = v);
                  },
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: offerQtyCtrl,
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(
                    labelText: 'Offer Quantity (Min 1 pc)',
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: noteCtrl,
                  decoration: InputDecoration(
                    labelText: 'Note (Optional)',
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
                const SizedBox(height: 16),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton(
                    onPressed: submitting
                        ? null
                        : () async {
                            final q = int.tryParse(offerQtyCtrl.text.trim()) ?? 0;
                            if (q < 1) {
                              ScaffoldMessenger.of(ctx).showSnackBar(
                                const SnackBar(content: Text('Minimum offer quantity is 1.')),
                              );
                              return;
                            }
                            setSheetState(() => submitting = true);
                            try {
                              await provider.api.requestExchange(
                                exchangeId: (exchange['id'] as num).toInt(),
                                offeredClothingItemId: offeredId,
                                offeredQuantity: q,
                                requestNote: noteCtrl.text,
                              );
                              if (ctx.mounted) Navigator.of(ctx).pop();
                              if (mounted) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  const SnackBar(content: Text('Exchange request sent!'), backgroundColor: Color(0xFF16A34A)),
                                );
                                Navigator.of(context).pushReplacement(
                                  MaterialPageRoute(builder: (_) => const ExchangeStockScreen(initialTabIndex: 3)),
                                );
                              }
                            } catch (e) {
                              setSheetState(() => submitting = false);
                              if (mounted) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(content: Text(e.toString().replaceFirst('Exception: ', ''))),
                                );
                              }
                            }
                          },
                    style: FilledButton.styleFrom(
                      backgroundColor: const Color(0xFF7B1FA2),
                      padding: const EdgeInsets.symmetric(vertical: 13),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                    child: submitting
                        ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                        : const Text('Send Exchange Request', style: TextStyle(fontWeight: FontWeight.w700)),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  List<Map<String, dynamic>> _extractItems(Map<String, dynamic> ex) {
    final raw = ex['items'];
    if (raw is List && raw.isNotEmpty) {
      return raw.whereType<Map<String, dynamic>>().toList();
    }
    final ci = ex['clothing_item'] as Map<String, dynamic>?;
    return [
      {
        'name': ci?['name'] ?? 'Product',
        'sku': ci?['sku'] ?? '',
        'quantity': ex['quantity'] ?? 0,
        'image_url': ci?['image_url'],
      }
    ];
  }

  Widget _buildExchangeCard(Map<String, dynamic> ex, {Widget? footer}) {
    final items = _extractItems(ex);
    final st = (ex['status'] ?? 'pending').toString().toLowerCase();
    final adminRemark = (ex['admin_remark'] ?? '').toString().trim();
    final owner = ex['owner'] as Map<String, dynamic>?;
    final exId = (ex['id'] as num?)?.toInt();
    final isPending = st == 'pending';

    int totalPcs = 0;
    double totalAmt = 0;
    for (final it in items) {
      final q = (it['quantity'] as num?)?.toInt() ?? 0;
      final p = (it['exchange_price'] as num?)?.toDouble() ?? 0.0;
      totalPcs += q;
      totalAmt += q * p;
    }

    final dt = DateTime.tryParse((ex['created_at'] ?? '').toString())?.toLocal();
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    String dateLabel = '';
    if (dt != null) {
      final hr = dt.hour % 12 == 0 ? 12 : dt.hour % 12;
      final min = dt.minute.toString().padLeft(2, '0');
      final ampm = dt.hour >= 12 ? 'PM' : 'AM';
      dateLabel = '${dt.day.toString().padLeft(2, '0')} ${months[dt.month - 1]} ${dt.year} • ${hr.toString().padLeft(2, '0')}:$min $ampm';
    }

    final Color stBg;
    final Color stFg;
    if (st == 'approved' || st == 'completed' || st == 'delivered') {
      stBg = const Color(0xFFECFDF5);
      stFg = const Color(0xFF16A34A);
    } else if (st == 'rejected' || st == 'cancelled') {
      stBg = const Color(0xFFFEF2F2);
      stFg = const Color(0xFFDC2626);
    } else if (st == 'pending' || st == 'hold') {
      stBg = const Color(0xFFFFFBEB);
      stFg = const Color(0xFFD97706);
    } else {
      stBg = const Color(0xFFF3E8FF);
      stFg = const Color(0xFF7B1FA2);
    }

    final distCode = owner != null
        ? ((owner['distributor_code'] ?? '').toString().isNotEmpty ? owner['distributor_code'].toString() : 'DST-${owner['id'] ?? ''}')
        : '';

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
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      (ex['exchange_code'] ?? '').toString(),
                      style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                    ),
                    if (dateLabel.isNotEmpty) ...[
                      const SizedBox(height: 2),
                      Text(dateLabel, style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
                    ],
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(color: stBg, borderRadius: BorderRadius.circular(999)),
                child: Text(
                  st.toUpperCase(),
                  style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: stFg),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              Text(
                '${items.length} ${items.length == 1 ? 'Item' : 'Items'} • $totalPcs Pcs',
                style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Color(0xFF334155)),
              ),
              if (distCode.isNotEmpty) ...[
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                  decoration: BoxDecoration(color: const Color(0xFFEFF6FF), borderRadius: BorderRadius.circular(6)),
                  child: Text(distCode, style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8))),
                ),
              ],
              const Spacer(),
              if (totalAmt > 0)
                Text(
                  '₹${totalAmt.toStringAsFixed(0)}',
                  style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                ),
            ],
          ),
          if (adminRemark.isNotEmpty) ...[
            const SizedBox(height: 8),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
              decoration: BoxDecoration(
                color: const Color(0xFFFEF2F2),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: const Color(0xFFFECACA)),
              ),
              child: Text('Remark: $adminRemark', style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600, color: Color(0xFF991B1B))),
            ),
          ],
          const SizedBox(height: 10),
          Row(
            children: [
              if (footer != null) Expanded(child: footer) else const Spacer(),
              Tooltip(
                message: 'View Exchange',
                child: InkWell(
                  onTap: () => Navigator.of(context).push(
                    MaterialPageRoute(builder: (_) => ExchangeDetailScreen(exchange: ex)),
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
              if (isPending) ...[
                const SizedBox(width: 8),
                Tooltip(
                  message: 'Edit Exchange',
                  child: InkWell(
                    onTap: () async {
                      await Navigator.of(context).push(
                        MaterialPageRoute(builder: (_) => NewExchangeFlowScreen(initialExchange: ex)),
                      );
                      _loadExchanges();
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
                  message: 'Cancel Listing',
                  child: InkWell(
                    onTap: exId == null
                        ? null
                        : () async {
                            await context.read<DistributorProvider>().api.cancelExchange(exId);
                            _loadExchanges();
                          },
                    borderRadius: BorderRadius.circular(8),
                    child: Container(
                      width: 38,
                      height: 36,
                      decoration: BoxDecoration(
                        color: const Color(0xFFFEF2F2),
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(color: const Color(0xFFFECACA)),
                      ),
                      child: const Icon(Icons.cancel_outlined, size: 18, color: Color(0xFFDC2626)),
                    ),
                  ),
                ),
              ],
            ],
          ),
        ],
      ),
    );
  }

  Color _parseColorHex(String raw, {Color fallback = const Color(0xFF94A3B8)}) {
    final clean = raw.trim().replaceAll('#', '');
    if (clean.length == 6) {
      final val = int.tryParse('FF$clean', radix: 16);
      if (val != null) return Color(val);
    }
    switch (raw.trim().toLowerCase()) {
      case 'red':
        return Colors.red.shade600;
      case 'blue':
        return Colors.blue.shade600;
      case 'black':
        return Colors.black87;
      case 'white':
        return Colors.grey.shade200;
      case 'green':
        return Colors.green.shade600;
      case 'yellow':
        return Colors.amber.shade600;
      case 'pink':
        return Colors.pink.shade400;
      case 'grey':
      case 'gray':
        return Colors.grey.shade500;
      case 'navy':
        return const Color(0xFF1E3A8A);
      case 'teal':
        return Colors.teal.shade600;
      default:
        return fallback;
    }
  }

  List<Map<String, dynamic>> _flattenAvailableProducts() {
    final out = <Map<String, dynamic>>[];
    for (final ex in _available) {
      final enriched = (ex['enriched_items'] as List?)?.whereType<Map<String, dynamic>>().toList();
      final items = (enriched != null && enriched.isNotEmpty) ? enriched : _extractItems(ex);
      for (final item in items) {
        out.add({'exchange': ex, 'item': item});
      }
    }
    return out;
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

  void _openPurchaseFilterSheet(List<Map<String, dynamic>> allEntries) {
    Set<String> collect(String key) {
      final s = <String>{};
      for (final e in allEntries) {
        final v = (e['item'][key] ?? '').toString().trim();
        if (v.isNotEmpty) s.add(v);
      }
      return s;
    }

    final categories = collect('category').toList()..sort();
    final styles = collect('style').toList()..sort();
    final fabrics = collect('fabric').toList()..sort();
    final fits = collect('fit').toList()..sort();

    String? tmpCat = _filterCategory;
    String? tmpStyle = _filterStyle;
    String? tmpFabric = _filterFabric;
    String? tmpFit = _filterFit;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheet) {
          Widget dropdown(String label, String? value, List<String> options, ValueChanged<String?> onChanged) {
            final items = <(String, String)>[
              ('__all__', 'All $label'),
              for (final opt in options) (opt, opt),
            ];
            final current = (value != null && options.contains(value)) ? value : '__all__';
            return Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label.toUpperCase(),
                  style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B), letterSpacing: 0.8),
                ),
                const SizedBox(height: 8),
                _buildCleanDropdownField(
                  value: current,
                  options: items,
                  onChanged: (v) => onChanged(v == '__all__' ? null : v),
                ),
                const SizedBox(height: 14),
              ],
            );
          }

          return SafeArea(
            top: false,
            child: Padding(
              padding: const EdgeInsets.fromLTRB(20, 16, 20, 20),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Text('Filter Stock', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                      const Spacer(),
                      TextButton(
                        onPressed: () {
                          setSheet(() {
                            tmpCat = null;
                            tmpStyle = null;
                            tmpFabric = null;
                            tmpFit = null;
                          });
                        },
                        child: const Text('Reset All'),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  dropdown('Category', tmpCat, categories, (v) => setSheet(() => tmpCat = v)),
                  dropdown('Style', tmpStyle, styles, (v) => setSheet(() => tmpStyle = v)),
                  dropdown('Fabric', tmpFabric, fabrics, (v) => setSheet(() => tmpFabric = v)),
                  dropdown('Fit', tmpFit, fits, (v) => setSheet(() => tmpFit = v)),
                  const SizedBox(height: 8),
                  SizedBox(
                    width: double.infinity,
                    height: 44,
                    child: FilledButton(
                      onPressed: () {
                        setState(() {
                          _filterCategory = tmpCat;
                          _filterStyle = tmpStyle;
                          _filterFabric = tmpFabric;
                          _filterFit = tmpFit;
                        });
                        Navigator.pop(ctx);
                      },
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFF1D4ED8),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                      child: const Text('Apply Filters', style: TextStyle(fontWeight: FontWeight.w700)),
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

  void _openMakeOfferDrawer(Map<String, dynamic> ex, Map<String, dynamic> item, DistributorProvider provider) {
    final exchangeId = (ex['id'] as num?)?.toInt() ?? 0;
    final itemId = (item['clothing_item_id'] as num?)?.toInt() ?? 0;
    final listedPrice = (item['exchange_price'] as num?)?.toDouble() ?? 0;
    final totalStock = (item['quantity'] as num?)?.toInt() ?? 1;

    // Extract colors from color_variant_items, stock_breakdown, or colors
    final rawVariants = (item['color_variant_items'] as List?)?.whereType<Map<String, dynamic>>().toList() ?? [];
    final rawColors = (item['colors'] as List?)?.map((e) => e.toString()).toList() ?? [];
    final breakdown = item['stock_breakdown'] is Map ? Map<String, dynamic>.from(item['stock_breakdown'] as Map) : <String, dynamic>{};

    final colorOptions = <({String name, String hex})>[];
    for (final cv in rawVariants) {
      final name = (cv['color_name'] ?? cv['name'] ?? '').toString().trim();
      final hex = (cv['color_code'] ?? cv['hex'] ?? '').toString().trim();
      if (name.isNotEmpty) colorOptions.add((name: name, hex: hex));
    }
    if (colorOptions.isEmpty && breakdown.isNotEmpty) {
      for (final k in breakdown.keys) {
        if (k.toString().trim().isNotEmpty) colorOptions.add((name: k.toString().trim(), hex: k.toString().trim()));
      }
    }
    if (colorOptions.isEmpty && rawColors.isNotEmpty) {
      for (final c in rawColors) {
        if (c.trim().isNotEmpty) colorOptions.add((name: c.trim(), hex: c.trim()));
      }
    }
    if (colorOptions.isEmpty) {
      colorOptions.add((name: 'Standard', hex: ''));
    }

    String selectedColor = colorOptions.first.name;

    List<({String size, int maxQty})> sizesForColor(String color) {
      final list = <({String size, int maxQty})>[];
      final colorEntry = breakdown[color];
      if (colorEntry is Map) {
        colorEntry.forEach((sz, q) {
          final qty = (q as num?)?.toInt() ?? 0;
          if (qty > 0) list.add((size: sz.toString(), maxQty: qty));
        });
      }
      if (list.isEmpty) {
        final rawSize = (item['size'] ?? '').toString().trim();
        if (rawSize.isNotEmpty) {
          for (final s in rawSize.split(',').map((e) => e.trim()).where((e) => e.isNotEmpty)) {
            list.add((size: s, maxQty: totalStock));
          }
        }
      }
      if (list.isEmpty) {
        list.add((size: 'Free Size', maxQty: totalStock));
      }
      return list;
    }

    var currentSizes = sizesForColor(selectedColor);
    String selectedSize = currentSizes.first.size;
    int maxQty = currentSizes.first.maxQty.clamp(1, totalStock);
    int qty = 1;
    final priceCtrl = TextEditingController(text: listedPrice > 0 ? listedPrice.toStringAsFixed(0) : '');
    final msgCtrl = TextEditingController();
    bool submitting = false;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheet) {
          final img = (item['image_url'] ?? '').toString();
          return Padding(
            padding: EdgeInsets.fromLTRB(20, 16, 20, MediaQuery.of(ctx).viewInsets.bottom + 24),
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        width: 52,
                        height: 52,
                        decoration: BoxDecoration(
                          color: const Color(0xFFF8FAFC),
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(color: const Color(0xFFE2E8F0)),
                        ),
                        clipBehavior: Clip.antiAlias,
                        child: img.isNotEmpty
                            ? Image.network(img, fit: BoxFit.cover, errorBuilder: (_, _, _) => const Icon(Icons.checkroom_rounded, color: Color(0xFF1D4ED8)))
                            : const Icon(Icons.checkroom_rounded, color: Color(0xFF1D4ED8)),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text((item['name'] ?? 'Product').toString(), style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                            const SizedBox(height: 2),
                            Text('Listed: ₹${listedPrice.toStringAsFixed(0)} • Available: $totalStock pcs', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF64748B))),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  const Text('Select Color', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF475569))),
                  const SizedBox(height: 8),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      for (final c in colorOptions)
                        ChoiceChip(
                          avatar: c.hex.isNotEmpty
                              ? CircleAvatar(backgroundColor: _parseColorHex(c.hex), radius: 8)
                              : null,
                          label: Text(c.name, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                          selected: selectedColor == c.name,
                          onSelected: (_) {
                            setSheet(() {
                              selectedColor = c.name;
                              currentSizes = sizesForColor(selectedColor);
                              selectedSize = currentSizes.first.size;
                              maxQty = currentSizes.first.maxQty.clamp(1, totalStock);
                              if (qty > maxQty) qty = maxQty;
                            });
                          },
                          selectedColor: const Color(0xFFEFF6FF),
                        ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  const Text('Select Size', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF475569))),
                  const SizedBox(height: 8),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      for (final s in currentSizes)
                        ChoiceChip(
                          label: Text('${s.size} (${s.maxQty})', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                          selected: selectedSize == s.size,
                          onSelected: (_) {
                            setSheet(() {
                              selectedSize = s.size;
                              maxQty = s.maxQty.clamp(1, totalStock);
                              if (qty > maxQty) qty = maxQty;
                            });
                          },
                          selectedColor: const Color(0xFFEFF6FF),
                        ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('Quantity (Max $maxQty)', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF475569))),
                            const SizedBox(height: 6),
                            Container(
                              height: 44,
                              decoration: BoxDecoration(
                                borderRadius: BorderRadius.circular(10),
                                border: Border.all(color: const Color(0xFFCBD5E1)),
                              ),
                              child: Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  IconButton(
                                    onPressed: qty > 1 ? () => setSheet(() => qty--) : null,
                                    icon: const Icon(Icons.remove_rounded, size: 18),
                                  ),
                                  Text('$qty', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                                  IconButton(
                                    onPressed: qty < maxQty ? () => setSheet(() => qty++) : null,
                                    icon: const Icon(Icons.add_rounded, size: 18),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('Offer Price (₹ / pc)', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF475569))),
                            const SizedBox(height: 6),
                            TextField(
                              controller: priceCtrl,
                              keyboardType: TextInputType.number,
                              decoration: InputDecoration(
                                isDense: true,
                                prefixText: '₹ ',
                                contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
                                border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: msgCtrl,
                    maxLines: 2,
                    decoration: InputDecoration(
                      labelText: 'Note / Message (Optional)',
                      isDense: true,
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                  const SizedBox(height: 16),
                  SizedBox(
                    width: double.infinity,
                    height: 46,
                    child: FilledButton(
                      onPressed: submitting
                          ? null
                          : () async {
                              final offerPrice = double.tryParse(priceCtrl.text.trim()) ?? 0;
                              if (offerPrice <= 0) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  const SnackBar(content: Text('Please enter a valid offer price.')),
                                );
                                return;
                              }
                              setSheet(() => submitting = true);
                              try {
                                await provider.api.submitExchangeOffer(
                                  exchangeId: exchangeId,
                                  clothingItemId: itemId,
                                  quantity: qty,
                                  offerPrice: offerPrice,
                                  selectedColor: selectedColor,
                                  selectedSize: selectedSize,
                                  message: msgCtrl.text.trim(),
                                );
                                if (!ctx.mounted) return;
                                Navigator.pop(ctx);
                                if (mounted) {
                                  ScaffoldMessenger.of(context).showSnackBar(
                                    const SnackBar(content: Text('Offer submitted! Waiting for owner reply.'), backgroundColor: Color(0xFF059669)),
                                  );
                                }
                                _loadExchanges();
                              } catch (e) {
                                if (!ctx.mounted) return;
                                setSheet(() => submitting = false);
                                if (mounted) {
                                  ScaffoldMessenger.of(context).showSnackBar(
                                    SnackBar(content: Text(e.toString().replaceFirst('Exception: ', '')), backgroundColor: Colors.red.shade600),
                                  );
                                }
                              }
                            },
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFFEA580C),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                      child: submitting
                          ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                          : const Text('Submit Offer Price', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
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

  Widget _buildUnifiedSearchFilterBar({
    required TextEditingController controller,
    required String query,
    required String hintText,
    required ValueChanged<String> onChanged,
    required VoidCallback onClear,
    required VoidCallback onFilterTap,
    required int activeFilterCount,
  }) {
    return Container(
      color: Colors.white,
      padding: const EdgeInsets.fromLTRB(14, 10, 14, 10),
      child: Container(
        height: 46,
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: const Color(0xFFE2E8F0)),
        ),
        child: Row(
          children: [
            const SizedBox(width: 12),
            const Icon(Icons.search_rounded, size: 20, color: Color(0xFF64748B)),
            const SizedBox(width: 8),
            Expanded(
              child: TextField(
                controller: controller,
                onChanged: onChanged,
                decoration: InputDecoration(
                  hintText: hintText,
                  hintStyle: const TextStyle(fontSize: 13.5, color: Color(0xFF94A3B8)),
                  border: InputBorder.none,
                  isDense: true,
                  contentPadding: const EdgeInsets.symmetric(vertical: 10),
                ),
              ),
            ),
            if (query.isNotEmpty)
              IconButton(
                icon: const Icon(Icons.close_rounded, size: 18, color: Color(0xFF64748B)),
                onPressed: onClear,
                padding: EdgeInsets.zero,
                constraints: const BoxConstraints(minWidth: 32, minHeight: 32),
              ),
            Container(
              width: 1,
              height: 22,
              color: const Color(0xFFE2E8F0),
            ),
            Stack(
              clipBehavior: Clip.none,
              children: [
                IconButton(
                  onPressed: onFilterTap,
                  icon: Icon(
                    Icons.filter_alt_rounded,
                    size: 20,
                    color: activeFilterCount > 0 ? const Color(0xFF1D4ED8) : const Color(0xFF475569),
                  ),
                ),
                if (activeFilterCount > 0)
                  Positioned(
                    top: 6,
                    right: 6,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 1),
                      decoration: const BoxDecoration(color: Color(0xFF1D4ED8), shape: BoxShape.circle),
                      child: Text('$activeFilterCount', style: const TextStyle(fontSize: 9, fontWeight: FontWeight.w800, color: Colors.white)),
                    ),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSkeletonCard({bool isGrid = false}) {
    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0.45, end: 0.9),
      duration: const Duration(milliseconds: 700),
      builder: (_, opacity, _) => Opacity(
        opacity: opacity,
        child: Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          child: isGrid
              ? Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Container(
                        decoration: BoxDecoration(
                          color: const Color(0xFFE2E8F0),
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                    ),
                    const SizedBox(height: 8),
                    Container(height: 12, width: double.infinity, decoration: BoxDecoration(color: const Color(0xFFE2E8F0), borderRadius: BorderRadius.circular(6))),
                    const SizedBox(height: 6),
                    Container(height: 10, width: 80, decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(6))),
                    const SizedBox(height: 8),
                    Container(height: 30, width: double.infinity, decoration: BoxDecoration(color: const Color(0xFFE2E8F0), borderRadius: BorderRadius.circular(8))),
                  ],
                )
              : Row(
                  children: [
                    Container(width: 56, height: 56, decoration: BoxDecoration(color: const Color(0xFFE2E8F0), borderRadius: BorderRadius.circular(10))),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Container(height: 13, width: 150, decoration: BoxDecoration(color: const Color(0xFFE2E8F0), borderRadius: BorderRadius.circular(6))),
                          const SizedBox(height: 6),
                          Container(height: 11, width: 110, decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(6))),
                          const SizedBox(height: 6),
                          Container(height: 11, width: 90, decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(6))),
                        ],
                      ),
                    ),
                  ],
                ),
        ),
      ),
    );
  }

  Widget _buildListSkeletonLoader({bool isGrid = false}) {
    if (isGrid) {
      return GridView.builder(
        padding: const EdgeInsets.fromLTRB(14, 12, 14, 20),
        gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
          crossAxisCount: 2,
          crossAxisSpacing: 10,
          mainAxisSpacing: 10,
          childAspectRatio: 0.58,
        ),
        itemCount: 6,
        itemBuilder: (_, _) => _buildSkeletonCard(isGrid: true),
      );
    }
    return ListView.separated(
      padding: const EdgeInsets.all(14),
      itemCount: 6,
      separatorBuilder: (_, _) => const SizedBox(height: 10),
      itemBuilder: (_, _) => _buildSkeletonCard(),
    );
  }

  void _triggerLoadMore({
    required bool isLoadingMore,
    required int currentCount,
    required int totalCount,
    required VoidCallback onStart,
    required VoidCallback onComplete,
  }) {
    if (isLoadingMore || currentCount >= totalCount) return;
    onStart();
    Future.delayed(const Duration(milliseconds: 350), () {
      if (!mounted) return;
      onComplete();
    });
  }

  Widget _buildExchangePurchaseGrid(DistributorProvider provider) {
    if (_loading) return _buildListSkeletonLoader(isGrid: true);

    final allEntries = _flattenAvailableProducts();
    final activeFilterCount = [_filterCategory, _filterStyle, _filterFabric, _filterFit].where((v) => v != null && v.isNotEmpty).length;

    final filtered = allEntries.where((entry) {
      final ex = entry['exchange'] as Map<String, dynamic>;
      final item = entry['item'] as Map<String, dynamic>;
      if (_purchaseSearchQuery.isNotEmpty) {
        final q = _purchaseSearchQuery.toLowerCase();
        final name = (item['name'] ?? '').toString().toLowerCase();
        final sku = (item['sku'] ?? '').toString().toLowerCase();
        final code = (ex['exchange_code'] ?? '').toString().toLowerCase();
        if (!name.contains(q) && !sku.contains(q) && !code.contains(q)) return false;
      }
      if (_filterCategory != null && (item['category'] ?? '').toString() != _filterCategory) return false;
      if (_filterStyle != null && (item['style'] ?? '').toString() != _filterStyle) return false;
      if (_filterFabric != null && (item['fabric'] ?? '').toString() != _filterFabric) return false;
      if (_filterFit != null && (item['fit'] ?? '').toString() != _filterFit) return false;
      return true;
    }).toList();

    return Column(
      children: [
        _buildUnifiedSearchFilterBar(
          controller: _purchaseSearchCtrl,
          query: _purchaseSearchQuery,
          hintText: 'Search stock, SKU...',
          onChanged: (v) => setState(() {
            _purchaseSearchQuery = v.trim();
            _purchaseVisibleCount = 20;
          }),
          onClear: () {
            _purchaseSearchCtrl.clear();
            setState(() {
              _purchaseSearchQuery = '';
              _purchaseVisibleCount = 20;
            });
          },
          onFilterTap: () => _openPurchaseFilterSheet(allEntries),
          activeFilterCount: activeFilterCount,
        ),
        Expanded(
          child: filtered.isEmpty
              ? const Center(
                  child: Padding(
                    padding: EdgeInsets.all(24),
                    child: Text(
                      'No matching exchange stock available right now.',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: Color(0xFF64748B)),
                    ),
                  ),
                )
              : NotificationListener<ScrollNotification>(
                  onNotification: (scroll) {
                    if (scroll.metrics.pixels >= scroll.metrics.maxScrollExtent - 160) {
                      _triggerLoadMore(
                        isLoadingMore: _purchaseLoadingMore,
                        currentCount: _purchaseVisibleCount,
                        totalCount: filtered.length,
                        onStart: () => setState(() => _purchaseLoadingMore = true),
                        onComplete: () => setState(() {
                          _purchaseVisibleCount = (_purchaseVisibleCount + 20).clamp(0, filtered.length);
                          _purchaseLoadingMore = false;
                        }),
                      );
                    }
                    return false;
                  },
                  child: RefreshIndicator(
                    onRefresh: _loadExchanges,
                    child: GridView.builder(
                      padding: const EdgeInsets.fromLTRB(14, 12, 14, 20),
                      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                        crossAxisCount: 2,
                        crossAxisSpacing: 10,
                        mainAxisSpacing: 10,
                        childAspectRatio: 0.58,
                      ),
                      itemCount: filtered.length.clamp(0, _purchaseVisibleCount) + (_purchaseLoadingMore ? 2 : 0),
                      itemBuilder: (_, i) {
                        final visibleLen = filtered.length.clamp(0, _purchaseVisibleCount);
                        if (i >= visibleLen) {
                          return _buildSkeletonCard(isGrid: true);
                        }
                        final entry = filtered[i];
                      final ex = entry['exchange'] as Map<String, dynamic>;
                      final item = entry['item'] as Map<String, dynamic>;
                      final img = (item['image_url'] ?? '').toString();
                      final exPrice = (item['exchange_price'] as num?)?.toDouble();
                      final stockQty = (item['quantity'] as num?)?.toInt() ?? 0;
                      final hasPendingOffer = item['has_pending_offer'] == true;
                      final owner = ex['owner'] as Map<String, dynamic>?;
                      final distId = (owner?['distributor_code'] ?? '').toString().isNotEmpty
                          ? owner!['distributor_code'].toString()
                          : 'DST-${owner?['id'] ?? ''}';

                      final colorDots = <String>[];
                      final variants = (item['color_variant_items'] as List?)?.whereType<Map<String, dynamic>>().toList() ?? [];
                      for (final v in variants) {
                        final hex = (v['color_code'] ?? v['hex'] ?? v['color_name'] ?? '').toString().trim();
                        if (hex.isNotEmpty) colorDots.add(hex);
                      }
                      if (colorDots.isEmpty) {
                        for (final c in (item['colors'] as List?) ?? []) {
                          if (c.toString().trim().isNotEmpty) colorDots.add(c.toString().trim());
                        }
                      }

                      return Material(
                        color: Colors.white,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14),
                          side: const BorderSide(color: Color(0xFFE2E8F0)),
                        ),
                        clipBehavior: Clip.antiAlias,
                        child: InkWell(
                          onTap: hasPendingOffer ? null : () => _openMakeOfferDrawer(ex, item, provider),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Expanded(
                                child: Stack(
                                  children: [
                                    Container(
                                      width: double.infinity,
                                      margin: const EdgeInsets.all(6),
                                      decoration: BoxDecoration(
                                        color: const Color(0xFFF8FAFC),
                                        borderRadius: BorderRadius.circular(10),
                                      ),
                                      clipBehavior: Clip.antiAlias,
                                      child: img.isNotEmpty
                                          ? Image.network(
                                              img,
                                              fit: BoxFit.cover,
                                              errorBuilder: (_, _, _) => const Center(
                                                child: Icon(Icons.checkroom_rounded, size: 38, color: Color(0xFF1D4ED8)),
                                              ),
                                            )
                                          : const Center(
                                              child: Icon(Icons.checkroom_rounded, size: 38, color: Color(0xFF1D4ED8)),
                                            ),
                                    ),
                                    Positioned(
                                      top: 10,
                                      left: 10,
                                      child: Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                        decoration: BoxDecoration(
                                          color: const Color(0xFFECFDF5),
                                          borderRadius: BorderRadius.circular(6),
                                          border: Border.all(color: const Color(0xFFA7F3D0)),
                                        ),
                                        child: Text(
                                          '$stockQty pcs',
                                          style: const TextStyle(fontSize: 9.5, fontWeight: FontWeight.w800, color: Color(0xFF059669)),
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              Padding(
                                padding: const EdgeInsets.fromLTRB(9, 2, 9, 9),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      (item['name'] ?? 'Product').toString(),
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                                    ),
                                    const SizedBox(height: 2),
                                    Text(
                                      exPrice != null && exPrice > 0 ? '₹${exPrice.toStringAsFixed(0)} • ${item['sku'] ?? ''}' : (item['sku'] ?? '').toString(),
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8)),
                                    ),
                                    if (colorDots.isNotEmpty) ...[
                                      const SizedBox(height: 4),
                                      Row(
                                        children: [
                                          for (final dot in colorDots.take(5))
                                            Container(
                                              width: 11,
                                              height: 11,
                                              margin: const EdgeInsets.only(right: 4),
                                              decoration: BoxDecoration(
                                                color: _parseColorHex(dot),
                                                shape: BoxShape.circle,
                                                border: Border.all(color: const Color(0xFFCBD5E1), width: 0.8),
                                              ),
                                            ),
                                          if (colorDots.length > 5)
                                            Text('+${colorDots.length - 5}', style: const TextStyle(fontSize: 9.5, color: Color(0xFF64748B), fontWeight: FontWeight.w700)),
                                        ],
                                      ),
                                    ],
                                    const SizedBox(height: 4),
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                      decoration: BoxDecoration(
                                        color: const Color(0xFFF1F5F9),
                                        borderRadius: BorderRadius.circular(5),
                                      ),
                                      child: Text(
                                        'ID: $distId',
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: Color(0xFF475569)),
                                      ),
                                    ),
                                    const SizedBox(height: 6),
                                    SizedBox(
                                      width: double.infinity,
                                      height: 32,
                                      child: FilledButton(
                                        onPressed: hasPendingOffer ? null : () => _openMakeOfferDrawer(ex, item, provider),
                                        style: FilledButton.styleFrom(
                                          backgroundColor: hasPendingOffer ? const Color(0xFFCBD5E1) : const Color(0xFFEA580C),
                                          disabledBackgroundColor: const Color(0xFFF1F5F9),
                                          disabledForegroundColor: const Color(0xFF64748B),
                                          padding: EdgeInsets.zero,
                                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                                        ),
                                        child: Text(
                                          hasPendingOffer ? 'Offer Pending' : 'Offer Price',
                                          style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700),
                                        ),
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
                ),
                ),
        ),
      ],
    );
  }

  Future<void> _sendOfferReply(
    Map<String, dynamic> offer, {
    required String action,
    double? offerPrice,
    String? message,
  }) async {
    final offerId = (offer['id'] as num?)?.toInt() ?? 0;
    if (offerId == 0) return;
    final provider = context.read<DistributorProvider>();
    try {
      final res = await provider.api.replyExchangeOffer(
        offerId: offerId,
        action: action,
        offerPrice: offerPrice,
        message: message,
      );
      if (!mounted) return;
      final msg = (res['message'] ?? 'Updated').toString();
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(msg), backgroundColor: action == 'reject' ? Colors.red.shade600 : const Color(0xFF059669)),
      );
      await _loadExchanges();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString().replaceFirst('Exception: ', '')), backgroundColor: Colors.red.shade600),
      );
    }
  }

  void _showOfferReplyDialog(Map<String, dynamic> offer, {required String action}) {
    final priceCtrl = TextEditingController(
      text: ((offer['offer_price'] as num?)?.toDouble() ?? 0).toStringAsFixed(0),
    );
    final msgCtrl = TextEditingController();
    bool saving = false;

    final title = action == 'reject'
        ? 'Reject Offer'
        : action == 'counter'
            ? 'Counter / Set Final Price'
            : 'Accept Offer';

    showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: Text(title, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (action == 'counter') ...[
                TextField(
                  controller: priceCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(
                    labelText: 'Offer / Final Amount (₹ / pc)',
                    prefixText: '₹ ',
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 12),
              ],
              TextField(
                controller: msgCtrl,
                maxLines: 2,
                decoration: InputDecoration(
                  labelText: action == 'reject' ? 'Reason (Required)' : 'Message (Optional)',
                  border: const OutlineInputBorder(),
                ),
              ),
            ],
          ),
          actions: [
            TextButton(onPressed: saving ? null : () => Navigator.pop(ctx), child: const Text('Cancel')),
            FilledButton(
              onPressed: saving
                  ? null
                  : () async {
                      final msg = msgCtrl.text.trim();
                      if (action == 'reject' && msg.isEmpty) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(content: Text('Please enter a reason to reject.')),
                        );
                        return;
                      }
                      double? price;
                      if (action == 'counter') {
                        price = double.tryParse(priceCtrl.text.trim());
                        if (price == null || price <= 0) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            const SnackBar(content: Text('Please enter a valid price.')),
                          );
                          return;
                        }
                      }
                      setDlg(() => saving = true);
                      await _sendOfferReply(offer, action: action, offerPrice: price, message: msg);
                      if (ctx.mounted) Navigator.pop(ctx);
                    },
              style: FilledButton.styleFrom(
                backgroundColor: action == 'reject' ? const Color(0xFFDC2626) : const Color(0xFF1D4ED8),
              ),
              child: saving
                  ? const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                  : Text(action == 'reject' ? 'Reject' : action == 'counter' ? 'Send Counter' : 'Confirm Accept'),
            ),
          ],
        ),
      ),
    );
  }

  void _openOfferChatSheet(Map<String, dynamic> offer, {required bool isOwnerView}) {
    final messages = (offer['messages'] as List?)?.whereType<Map<String, dynamic>>().toList() ?? [];
    final status = (offer['status'] ?? 'pending').toString().toLowerCase();
    final lastBy = (offer['last_offered_by'] ?? 'buyer').toString().toLowerCase();
    final myRole = isOwnerView ? 'owner' : 'buyer';
    final isMyTurn = status == 'pending' && lastBy != myRole;
    final ci = offer['clothing_item'] as Map<String, dynamic>? ?? {};
    final ex = offer['exchange'] as Map<String, dynamic>? ?? {};

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => DraggableScrollableSheet(
        expand: false,
        initialChildSize: 0.72,
        minChildSize: 0.45,
        maxChildSize: 0.92,
        builder: (ctx, scrollCtrl) => Column(
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 14, 14, 10),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Offer Chat • ${ex['exchange_code'] ?? ''}',
                          style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                        ),
                        Text(
                          '${ci['name'] ?? 'Product'} • ${offer['selected_color'] ?? '-'} • ${offer['selected_size'] ?? '-'} • ${offer['quantity'] ?? 0} pcs',
                          style: const TextStyle(fontSize: 12, color: Color(0xFF64748B), fontWeight: FontWeight.w600),
                        ),
                      ],
                    ),
                  ),
                  IconButton(onPressed: () => Navigator.pop(ctx), icon: const Icon(Icons.close_rounded)),
                ],
              ),
            ),
            const Divider(height: 1),
            Expanded(
              child: messages.isEmpty
                  ? const Center(child: Text('No messages yet.', style: TextStyle(color: Color(0xFF64748B))))
                  : ListView.builder(
                      controller: scrollCtrl,
                      padding: const EdgeInsets.all(14),
                      itemCount: messages.length,
                      itemBuilder: (_, idx) {
                        final m = messages[idx];
                        final senderRole = (m['sender_role'] ?? '').toString().toLowerCase();
                        final isMe = senderRole == myRole;
                        final actionType = (m['action_type'] ?? 'offer').toString().toUpperCase();
                        final price = (m['offer_price'] as num?)?.toDouble();
                        final sender = m['sender'] as Map<String, dynamic>?;
                        final senderName = (sender?['name'] ?? senderRole).toString();

                        return Align(
                          alignment: isMe ? Alignment.centerRight : Alignment.centerLeft,
                          child: Container(
                            margin: const EdgeInsets.only(bottom: 10),
                            padding: const EdgeInsets.all(12),
                            constraints: BoxConstraints(maxWidth: MediaQuery.of(ctx).size.width * 0.78),
                            decoration: BoxDecoration(
                              color: isMe ? const Color(0xFFEFF6FF) : const Color(0xFFF8FAFC),
                              borderRadius: BorderRadius.circular(14),
                              border: Border.all(color: isMe ? const Color(0xFFBFDBFE) : const Color(0xFFE2E8F0)),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Text(
                                      isMe ? 'You' : senderName,
                                      style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF334155)),
                                    ),
                                    const SizedBox(width: 6),
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                                      decoration: BoxDecoration(
                                        color: actionType == 'ACCEPT'
                                            ? const Color(0xFFDCFCE7)
                                            : actionType == 'REJECT'
                                                ? const Color(0xFFFEE2E2)
                                                : const Color(0xFFE0E7FF),
                                        borderRadius: BorderRadius.circular(999),
                                      ),
                                      child: Text(
                                        actionType,
                                        style: TextStyle(
                                          fontSize: 9.5,
                                          fontWeight: FontWeight.w800,
                                          color: actionType == 'ACCEPT'
                                              ? const Color(0xFF166534)
                                              : actionType == 'REJECT'
                                                  ? const Color(0xFF991B1B)
                                                  : const Color(0xFF1E40AF),
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                                if (price != null) ...[
                                  const SizedBox(height: 4),
                                  Text(
                                    '₹${price.toStringAsFixed(0)} / pc',
                                    style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8)),
                                  ),
                                ],
                                if ((m['message'] ?? '').toString().trim().isNotEmpty) ...[
                                  const SizedBox(height: 4),
                                  Text(
                                    m['message'].toString(),
                                    style: const TextStyle(fontSize: 12.5, color: Color(0xFF0F172A)),
                                  ),
                                ],
                              ],
                            ),
                          ),
                        );
                      },
                    ),
            ),
            if (isMyTurn)
              SafeArea(
                top: false,
                child: Container(
                  padding: const EdgeInsets.fromLTRB(14, 10, 14, 14),
                  decoration: const BoxDecoration(
                    color: Colors.white,
                    border: Border(top: BorderSide(color: Color(0xFFE2E8F0))),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: OutlinedButton(
                          onPressed: () {
                            Navigator.pop(ctx);
                            _showOfferReplyDialog(offer, action: 'reject');
                          },
                          style: OutlinedButton.styleFrom(
                            foregroundColor: const Color(0xFFDC2626),
                            side: const BorderSide(color: Color(0xFFFCA5A5)),
                          ),
                          child: const Text('Reject', style: TextStyle(fontWeight: FontWeight.w700)),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: OutlinedButton(
                          onPressed: () {
                            Navigator.pop(ctx);
                            _showOfferReplyDialog(offer, action: 'counter');
                          },
                          style: OutlinedButton.styleFrom(
                            foregroundColor: const Color(0xFF1D4ED8),
                            side: const BorderSide(color: Color(0xFF93C5FD)),
                          ),
                          child: const Text('Set Price', style: TextStyle(fontWeight: FontWeight.w700)),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: FilledButton(
                          onPressed: () {
                            Navigator.pop(ctx);
                            _sendOfferReply(offer, action: 'accept');
                          },
                          style: FilledButton.styleFrom(backgroundColor: const Color(0xFF059669)),
                          child: const Text('Accept', style: TextStyle(fontWeight: FontWeight.w700)),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildOfferCard(Map<String, dynamic> offer, {required bool isOwnerView}) {
    final ci = offer['clothing_item'] as Map<String, dynamic>? ?? {};
    final ex = offer['exchange'] as Map<String, dynamic>? ?? {};
    final counterparty = (isOwnerView ? offer['buyer'] : offer['owner']) as Map<String, dynamic>?;
    final distCode = (counterparty?['distributor_code'] ?? '').toString().isNotEmpty
        ? counterparty!['distributor_code'].toString()
        : (counterparty?['name'] ?? 'Distributor').toString();

    final img = (ci['image_url'] ?? '').toString();
    final status = (offer['status'] ?? 'pending').toString().toLowerCase();
    final lastBy = (offer['last_offered_by'] ?? 'buyer').toString().toLowerCase();
    final myRole = isOwnerView ? 'owner' : 'buyer';
    final isWaiting = status == 'pending' && lastBy == myRole;
    final isMyTurn = status == 'pending' && lastBy != myRole;

    final offerPrice = (offer['offer_price'] as num?)?.toDouble() ?? 0;
    final finalPrice = (offer['final_price'] as num?)?.toDouble();
    final listedPrice = (offer['listed_price'] as num?)?.toDouble() ?? 0;
    final rejectReason = (offer['reject_reason'] ?? '').toString().trim();
    final msgCount = (offer['messages'] as List?)?.length ?? 0;

    final Color stBg;
    final Color stFg;
    final String stLabel;
    if (status == 'accepted') {
      stBg = const Color(0xFFECFDF5);
      stFg = const Color(0xFF16A34A);
      stLabel = 'ACCEPTED';
    } else if (status == 'rejected') {
      stBg = const Color(0xFFFEF2F2);
      stFg = const Color(0xFFDC2626);
      stLabel = 'REJECTED';
    } else {
      stBg = const Color(0xFFFFFBEB);
      stFg = const Color(0xFFD97706);
      stLabel = isWaiting ? 'PENDING • WAITING' : 'OFFER RECEIVED';
    }

    return Container(
      padding: const EdgeInsets.all(12),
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
              ClipRRect(
                borderRadius: BorderRadius.circular(10),
                child: Container(
                  width: 56,
                  height: 56,
                  color: const Color(0xFFF1F5F9),
                  child: img.isNotEmpty
                      ? Image.network(img, fit: BoxFit.cover, errorBuilder: (_, _, _) => const Icon(Icons.checkroom_rounded, color: Color(0xFF1D4ED8)))
                      : const Icon(Icons.checkroom_rounded, color: Color(0xFF1D4ED8)),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      (ci['name'] ?? 'Product').toString(),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      '${offer['selected_color'] ?? '-'} • ${offer['selected_size'] ?? '-'} • ${offer['quantity'] ?? 0} pcs',
                      style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600, color: Color(0xFF475569)),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      '${isOwnerView ? 'Buyer' : 'Owner'}: $distCode • ${ex['exchange_code'] ?? ''}',
                      style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF64748B)),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                decoration: BoxDecoration(color: stBg, borderRadius: BorderRadius.circular(999)),
                child: Text(stLabel, style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: stFg)),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              Text(
                'Listed: ₹${listedPrice.toStringAsFixed(0)}',
                style: const TextStyle(fontSize: 12, color: Color(0xFF64748B), fontWeight: FontWeight.w600),
              ),
              const SizedBox(width: 12),
              Text(
                finalPrice != null ? 'Final: ₹${finalPrice.toStringAsFixed(0)} / pc' : 'Offer: ₹${offerPrice.toStringAsFixed(0)} / pc',
                style: const TextStyle(fontSize: 13, color: Color(0xFF1D4ED8), fontWeight: FontWeight.w800),
              ),
              const Spacer(),
              TextButton.icon(
                onPressed: () => _openOfferChatSheet(offer, isOwnerView: isOwnerView),
                icon: const Icon(Icons.chat_bubble_outline_rounded, size: 15),
                label: Text('Chat ($msgCount)', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
              ),
            ],
          ),
          if (rejectReason.isNotEmpty) ...[
            const SizedBox(height: 6),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              decoration: BoxDecoration(
                color: const Color(0xFFFEF2F2),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: const Color(0xFFFECACA)),
              ),
              child: Text('Reason: $rejectReason', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF991B1B))),
            ),
          ],
          if (isMyTurn) ...[
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton(
                    onPressed: () => _showOfferReplyDialog(offer, action: 'reject'),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: const Color(0xFFDC2626),
                      side: const BorderSide(color: Color(0xFFFCA5A5)),
                      padding: EdgeInsets.zero,
                    ),
                    child: const Text('Reject', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: OutlinedButton(
                    onPressed: () => _showOfferReplyDialog(offer, action: 'counter'),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: const Color(0xFF1D4ED8),
                      side: const BorderSide(color: Color(0xFF93C5FD)),
                      padding: EdgeInsets.zero,
                    ),
                    child: const Text('Set Price', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: FilledButton(
                    onPressed: () => _sendOfferReply(offer, action: 'accept'),
                    style: FilledButton.styleFrom(
                      backgroundColor: const Color(0xFF059669),
                      padding: EdgeInsets.zero,
                    ),
                    child: const Text('Accept', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  void _openOfferFilterSheet(List<Map<String, dynamic>> list) {
    String tmpStatus = _offerStatusFilter;
    DateTime? tmpStart = _offerStartDate;
    DateTime? tmpEnd = _offerEndDate;

    String fmtDate(DateTime d) => '${d.day.toString().padLeft(2, '0')}/${d.month.toString().padLeft(2, '0')}/${d.year}';

    const statusOptions = [
      ('all', 'All Offers'),
      ('action_required', 'Offer Received'),
      ('waiting', 'Waiting Reply'),
      ('accepted', 'Accepted'),
      ('rejected', 'Rejected'),
    ];

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheet) => SafeArea(
          top: false,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 18, 20, 10),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        const Icon(Icons.filter_alt_rounded, size: 18, color: Color(0xFF1D4ED8)),
                        const SizedBox(width: 8),
                        const Text('Filters', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                        const Spacer(),
                        IconButton(
                          onPressed: () => Navigator.pop(ctx),
                          icon: const Icon(Icons.close_rounded, color: Color(0xFF64748B)),
                        ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    const Text(
                      'OFFER STATUS',
                      style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B), letterSpacing: 0.8),
                    ),
                    const SizedBox(height: 8),
                    _buildCleanDropdownField(
                      value: tmpStatus,
                      options: statusOptions,
                      onChanged: (v) => setSheet(() => tmpStatus = v),
                    ),
                    const SizedBox(height: 16),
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
                                initialDate: tmpStart ?? DateTime.now(),
                                firstDate: DateTime(2020),
                                lastDate: DateTime.now().add(const Duration(days: 365)),
                              );
                              if (picked != null) {
                                setSheet(() {
                                  tmpStart = picked;
                                  if (tmpEnd != null && tmpEnd!.isBefore(picked)) {
                                    tmpEnd = picked;
                                  }
                                });
                              }
                            },
                            icon: const Icon(Icons.calendar_today_outlined, size: 15, color: Color(0xFF1D4ED8)),
                            label: Text(
                              tmpStart != null ? fmtDate(tmpStart!) : 'From Date',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontSize: 12.5,
                                fontWeight: tmpStart != null ? FontWeight.w600 : FontWeight.w500,
                                color: tmpStart != null ? const Color(0xFF0F172A) : const Color(0xFF64748B),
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
                                initialDate: tmpEnd ?? tmpStart ?? DateTime.now(),
                                firstDate: tmpStart ?? DateTime(2020),
                                lastDate: DateTime.now().add(const Duration(days: 365)),
                              );
                              if (picked != null) {
                                setSheet(() => tmpEnd = picked);
                              }
                            },
                            icon: const Icon(Icons.calendar_today_outlined, size: 15, color: Color(0xFF1D4ED8)),
                            label: Text(
                              tmpEnd != null ? fmtDate(tmpEnd!) : 'To Date',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontSize: 12.5,
                                fontWeight: tmpEnd != null ? FontWeight.w600 : FontWeight.w500,
                                color: tmpEnd != null ? const Color(0xFF0F172A) : const Color(0xFF64748B),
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
                    const SizedBox(height: 8),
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
                            _offerStatusFilter = 'all';
                            _offerStartDate = null;
                            _offerEndDate = null;
                            _offerVisibleCount = 20;
                          });
                          Navigator.pop(ctx);
                        },
                        style: OutlinedButton.styleFrom(
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          side: const BorderSide(color: Color(0xFFCBD5E1)),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                        child: const Text('Reset', style: TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF475569))),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      flex: 2,
                      child: FilledButton(
                        onPressed: () {
                          setState(() {
                            _offerStatusFilter = tmpStatus;
                            _offerStartDate = tmpStart;
                            _offerEndDate = tmpEnd;
                            _offerVisibleCount = 20;
                          });
                          Navigator.pop(ctx);
                        },
                        style: FilledButton.styleFrom(
                          backgroundColor: const Color(0xFF1D4ED8),
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                        child: const Text('Apply Filter', style: TextStyle(fontWeight: FontWeight.w700)),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildOfferList(List<Map<String, dynamic>> list, {required bool isOwnerView, required String emptyText}) {
    if (_loading) return _buildListSkeletonLoader();

    final myRole = isOwnerView ? 'owner' : 'buyer';
    final filtered = list.where((offer) {
      final status = (offer['status'] ?? 'pending').toString().toLowerCase();
      final lastBy = (offer['last_offered_by'] ?? 'buyer').toString().toLowerCase();
      if (_offerStatusFilter == 'action_required' && !(status == 'pending' && lastBy != myRole)) return false;
      if (_offerStatusFilter == 'waiting' && !(status == 'pending' && lastBy == myRole)) return false;
      if (_offerStatusFilter == 'accepted' && status != 'accepted') return false;
      if (_offerStatusFilter == 'rejected' && status != 'rejected') return false;

      if (_offerStartDate != null || _offerEndDate != null) {
        final createdAt = DateTime.tryParse((offer['created_at'] ?? '').toString())?.toLocal();
        if (createdAt != null) {
          if (_offerStartDate != null) {
            final start = DateTime(_offerStartDate!.year, _offerStartDate!.month, _offerStartDate!.day);
            if (createdAt.isBefore(start)) return false;
          }
          if (_offerEndDate != null) {
            final end = DateTime(_offerEndDate!.year, _offerEndDate!.month, _offerEndDate!.day, 23, 59, 59);
            if (createdAt.isAfter(end)) return false;
          }
        }
      }

      if (_offerSearchQuery.isNotEmpty) {
        final q = _offerSearchQuery.toLowerCase();
        final ci = offer['clothing_item'] as Map<String, dynamic>? ?? {};
        final ex = offer['exchange'] as Map<String, dynamic>? ?? {};
        final cp = (isOwnerView ? offer['buyer'] : offer['owner']) as Map<String, dynamic>? ?? {};
        final haystack = [
          ci['name'],
          ci['sku'],
          ex['exchange_code'],
          cp['name'],
          cp['distributor_code'],
          offer['selected_color'],
          offer['selected_size'],
        ].map((e) => (e ?? '').toString().toLowerCase()).join(' ');
        if (!haystack.contains(q)) return false;
      }
      return true;
    }).toList();

    final activeFilterCount = (_offerStatusFilter != 'all' ? 1 : 0) + ((_offerStartDate != null || _offerEndDate != null) ? 1 : 0);

    return Column(
      children: [
        _buildUnifiedSearchFilterBar(
          controller: _offerSearchCtrl,
          query: _offerSearchQuery,
          hintText: 'Search product, code, distributor...',
          onChanged: (v) => setState(() {
            _offerSearchQuery = v.trim();
            _offerVisibleCount = 20;
          }),
          onClear: () {
            _offerSearchCtrl.clear();
            setState(() {
              _offerSearchQuery = '';
              _offerVisibleCount = 20;
            });
          },
          onFilterTap: () => _openOfferFilterSheet(list),
          activeFilterCount: activeFilterCount,
        ),
        Expanded(
          child: filtered.isEmpty
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Text(emptyText, textAlign: TextAlign.center, style: const TextStyle(color: Color(0xFF64748B))),
                  ),
                )
              : NotificationListener<ScrollNotification>(
                  onNotification: (scroll) {
                    if (scroll.metrics.pixels >= scroll.metrics.maxScrollExtent - 160) {
                      _triggerLoadMore(
                        isLoadingMore: _offerLoadingMore,
                        currentCount: _offerVisibleCount,
                        totalCount: filtered.length,
                        onStart: () => setState(() => _offerLoadingMore = true),
                        onComplete: () => setState(() {
                          _offerVisibleCount = (_offerVisibleCount + 20).clamp(0, filtered.length);
                          _offerLoadingMore = false;
                        }),
                      );
                    }
                    return false;
                  },
                  child: RefreshIndicator(
                    onRefresh: _loadExchanges,
                    child: ListView.separated(
                      padding: const EdgeInsets.all(14),
                      itemCount: filtered.length.clamp(0, _offerVisibleCount) + (_offerLoadingMore ? 2 : 0),
                      separatorBuilder: (_, _) => const SizedBox(height: 10),
                      itemBuilder: (_, i) {
                        final visibleLen = filtered.length.clamp(0, _offerVisibleCount);
                        if (i >= visibleLen) return _buildSkeletonCard();
                        return _buildOfferCard(filtered[i], isOwnerView: isOwnerView);
                      },
                    ),
                  ),
                ),
        ),
      ],
    );
  }

  static const List<String> _indianStates = [
    'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh',
    'Delhi', 'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jharkhand',
    'Karnataka', 'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur',
    'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Punjab', 'Rajasthan',
    'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh',
    'Uttarakhand', 'West Bengal', 'Chandigarh', 'Puducherry',
  ];

  String _autoBuyerAddress(Map<String, dynamic> order) {
    final saved = (order['delivery_address'] ?? '').toString().trim();
    if (saved.isNotEmpty) return saved;
    final buyer = order['buyer'] as Map<String, dynamic>?;
    if (buyer == null) return '';
    final parts = [
      buyer['shop_address'],
      buyer['city'],
      if ((buyer['district'] ?? '').toString().trim() != (buyer['city'] ?? '').toString().trim()) buyer['district'],
      buyer['state'],
    ].map((e) => (e ?? '').toString().trim()).where((e) => e.isNotEmpty).toList();
    final pin = (buyer['pincode'] ?? '').toString().trim();
    final base = parts.join(', ');
    if (pin.isNotEmpty && base.isNotEmpty) return '$base - $pin';
    if (pin.isNotEmpty) return pin;
    return base;
  }

  Widget _buildBuyerDeliveryDetailsBox(Map<String, dynamic> order) {
    final buyer = order['buyer'] as Map<String, dynamic>? ?? {};
    final shopName = (buyer['shop_name'] ?? '').toString().trim();
    final ownerName = (buyer['name'] ?? '').toString().trim();
    final phone = (buyer['phone'] ?? '').toString().trim();
    final distCode = (buyer['distributor_code'] ?? '').toString().trim();
    final fullAddress = _autoBuyerAddress(order);

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: const Color(0xFFF8FAFC),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Row(
            children: [
              Icon(Icons.location_on_outlined, size: 15, color: Color(0xFF1D4ED8)),
              SizedBox(width: 5),
              Text('BUYER DELIVERY DETAILS', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.7)),
            ],
          ),
          const SizedBox(height: 8),
          if (shopName.isNotEmpty) ...[
            Text(
              shopName,
              style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
            ),
            const SizedBox(height: 3),
          ],
          if (ownerName.isNotEmpty || distCode.isNotEmpty)
            Text(
              [if (ownerName.isNotEmpty) 'Owner: $ownerName', if (distCode.isNotEmpty) distCode].join(' • '),
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF334155)),
            ),
          if (phone.isNotEmpty) ...[
            const SizedBox(height: 2),
            Text(
              'Phone: $phone',
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF475569)),
            ),
          ],
          const SizedBox(height: 6),
          const Divider(height: 1, color: Color(0xFFE2E8F0)),
          const SizedBox(height: 6),
          Text(
            fullAddress.isNotEmpty ? fullAddress : 'No delivery address added yet.',
            style: TextStyle(
              fontSize: 12.5,
              height: 1.35,
              fontWeight: fullAddress.isNotEmpty ? FontWeight.w600 : FontWeight.w500,
              color: fullAddress.isNotEmpty ? const Color(0xFF0F172A) : const Color(0xFF94A3B8),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _openAddressAndLrSheet(
    Map<String, dynamic> order, {
    bool showLrField = true,
    bool addressReadOnly = false,
  }) async {
    final offerId = (order['id'] as num?)?.toInt() ?? 0;
    if (offerId == 0) return;

    final buyer = order['buyer'] as Map<String, dynamic>? ?? {};
    final savedDelivery = (order['delivery_address'] ?? '').toString().trim();
    final pinFromSaved = RegExp(r'\b\d{6}\b').firstMatch(savedDelivery)?.group(0) ?? '';
    final buyerPin = (buyer['pincode'] ?? '').toString().trim();
    final initialPin = buyerPin.isNotEmpty ? buyerPin : pinFromSaved;
    final initialState = (buyer['state'] ?? '').toString().trim();
    final initialCity = (buyer['city'] ?? '').toString().trim();
    final buyerShopAddr = (buyer['shop_address'] ?? '').toString().trim();
    final initialAddr = (savedDelivery.isNotEmpty && savedDelivery.toLowerCase() != initialCity.toLowerCase())
        ? savedDelivery
        : buyerShopAddr;

    final pinCtrl = TextEditingController(text: initialPin);
    final addrCtrl = TextEditingController(text: initialAddr);
    final lrCtrl = TextEditingController(text: (order['lr_number'] ?? '').toString().trim());

    final stateList = <String>[..._indianStates];
    if (initialState.isNotEmpty && !stateList.contains(initialState)) {
      stateList.insert(0, initialState);
    }
    String selectedState = initialState.isNotEmpty ? initialState : stateList.first;
    bool didAutoFetchPin = false;
    List<String> cityAreaOptions = [
      if (initialCity.isNotEmpty) initialCity,
      if ((buyer['district'] ?? '').toString().trim().isNotEmpty &&
          (buyer['district'] ?? '').toString().trim() != initialCity)
        buyer['district'].toString().trim(),
    ];
    if (cityAreaOptions.isEmpty) cityAreaOptions = ['Select Pincode First'];
    String selectedCityArea = cityAreaOptions.first;

    bool fetchingPin = false;
    bool saving = false;
    String? pinNote;

    Future<void> lookupPincode(String pin, StateSetter setSheet) async {
      if (pin.length != 6) return;
      setSheet(() {
        fetchingPin = true;
        pinNote = null;
      });
      try {
        final res = await http
            .get(Uri.parse('https://api.postalpincode.in/pincode/$pin'))
            .timeout(const Duration(seconds: 8));
        if (res.statusCode == 200) {
          final decoded = json.decode(res.body);
          if (decoded is List && decoded.isNotEmpty && decoded[0]['Status'] == 'Success') {
            final postOffices = (decoded[0]['PostOffice'] as List?) ?? [];
            final fetchedState = postOffices.isNotEmpty ? (postOffices[0]['State'] ?? '').toString().trim() : '';
            final areas = <String>{};
            for (final po in postOffices) {
              final n = (po['Name'] ?? '').toString().trim();
              final d = (po['District'] ?? '').toString().trim();
              if (n.isNotEmpty && d.isNotEmpty) {
                areas.add('$n, $d');
              } else if (d.isNotEmpty) {
                areas.add(d);
              }
            }
            setSheet(() {
              if (fetchedState.isNotEmpty) {
                if (!stateList.contains(fetchedState)) stateList.insert(0, fetchedState);
                selectedState = fetchedState;
              }
              if (areas.isNotEmpty) {
                cityAreaOptions = areas.toList();
                selectedCityArea = cityAreaOptions.first;
              }
              pinNote = 'Fetched ${areas.length} area(s) for $pin';
              fetchingPin = false;
            });
            return;
          }
        }
        setSheet(() {
          pinNote = 'No area found for pincode $pin';
          fetchingPin = false;
        });
      } catch (_) {
        setSheet(() {
          pinNote = 'Could not fetch pincode details';
          fetchingPin = false;
        });
      }
    }

    await showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheet) {
          if (!didAutoFetchPin && !addressReadOnly && initialPin.length == 6) {
            didAutoFetchPin = true;
            Future.microtask(() => lookupPincode(initialPin, setSheet));
          }
          return Padding(
          padding: EdgeInsets.fromLTRB(20, 16, 20, MediaQuery.of(ctx).viewInsets.bottom + 24),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Icon(Icons.location_on_outlined, size: 20, color: Color(0xFF1D4ED8)),
                    const SizedBox(width: 8),
                    Text(
                      addressReadOnly
                          ? 'Delivery Address & LR'
                          : (showLrField ? 'Address & LR Details' : 'Edit Delivery Address'),
                      style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                    ),
                    const Spacer(),
                    IconButton(onPressed: () => Navigator.pop(ctx), icon: const Icon(Icons.close_rounded, color: Color(0xFF64748B))),
                  ],
                ),
                const SizedBox(height: 10),
                if (!addressReadOnly) ...[
                  if ((buyer['shop_name'] ?? '').toString().trim().isNotEmpty || (buyer['name'] ?? '').toString().trim().isNotEmpty) ...[
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                      decoration: BoxDecoration(
                        color: const Color(0xFFF8FAFC),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                      ),
                      child: Text(
                        [
                          if ((buyer['shop_name'] ?? '').toString().trim().isNotEmpty) buyer['shop_name'].toString().trim(),
                          if ((buyer['name'] ?? '').toString().trim().isNotEmpty) 'Owner: ${buyer['name'].toString().trim()}',
                          if ((buyer['phone'] ?? '').toString().trim().isNotEmpty) buyer['phone'].toString().trim(),
                        ].join(' • '),
                        style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF334155)),
                      ),
                    ),
                    const SizedBox(height: 10),
                  ],
                ],
                if (addressReadOnly) ...[
                  _buildBuyerDeliveryDetailsBox(order),
                ] else ...[
                const Text('PINCODE (AUTO-FETCH AREA & STATE)', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B), letterSpacing: 0.7)),
                const SizedBox(height: 6),
                TextField(
                  controller: pinCtrl,
                  keyboardType: TextInputType.number,
                  maxLength: 6,
                  onChanged: (v) {
                    if (v.trim().length == 6) {
                      lookupPincode(v.trim(), setSheet);
                    }
                  },
                  decoration: InputDecoration(
                    counterText: '',
                    hintText: 'Enter 6-digit Pincode',
                    isDense: true,
                    filled: true,
                    fillColor: const Color(0xFFF8FAFC),
                    suffixIcon: fetchingPin
                        ? const Padding(
                            padding: EdgeInsets.all(10),
                            child: SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2)),
                          )
                        : IconButton(
                            icon: const Icon(Icons.search_rounded, color: Color(0xFF1D4ED8)),
                            onPressed: () => lookupPincode(pinCtrl.text.trim(), setSheet),
                          ),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Color(0xFFCBD5E1))),
                    enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Color(0xFFCBD5E1))),
                  ),
                ),
                if (pinNote != null) ...[
                  const SizedBox(height: 4),
                  Text(pinNote!, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF1D4ED8))),
                ],
                const SizedBox(height: 12),
                const Text('STATE', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B), letterSpacing: 0.7)),
                const SizedBox(height: 6),
                _buildCleanDropdownField(
                  value: selectedState,
                  options: [for (final s in stateList) (s, s)],
                  onChanged: (v) => setSheet(() => selectedState = v),
                ),
                const SizedBox(height: 12),
                const Text('CITY / AREA', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B), letterSpacing: 0.7)),
                const SizedBox(height: 6),
                _buildCleanDropdownField(
                  value: selectedCityArea,
                  options: [for (final c in cityAreaOptions) (c, c)],
                  onChanged: (v) => setSheet(() => selectedCityArea = v),
                ),
                const SizedBox(height: 12),
                const Text('FULL ADDRESS', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B), letterSpacing: 0.7)),
                const SizedBox(height: 6),
                TextField(
                  controller: addrCtrl,
                  maxLines: 2,
                  decoration: InputDecoration(
                    hintText: 'Shop / Warehouse street address...',
                    filled: true,
                    fillColor: const Color(0xFFF8FAFC),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Color(0xFFCBD5E1))),
                    enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Color(0xFFCBD5E1))),
                  ),
                ),
                ],
                if (showLrField) ...[
                  const SizedBox(height: 12),
                  const Text('LR NUMBER (OPTIONAL)', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B), letterSpacing: 0.7)),
                  const SizedBox(height: 6),
                  TextField(
                    controller: lrCtrl,
                    decoration: InputDecoration(
                      hintText: 'Enter Transport LR / Tracking No.',
                      isDense: true,
                      filled: true,
                      fillColor: const Color(0xFFF8FAFC),
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Color(0xFFCBD5E1))),
                      enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Color(0xFFCBD5E1))),
                    ),
                  ),
                ],
                const SizedBox(height: 16),
                SizedBox(
                  width: double.infinity,
                  height: 46,
                  child: FilledButton(
                    onPressed: saving
                        ? null
                        : () async {
                            final lr = lrCtrl.text.trim();
                            String combined = _autoBuyerAddress(order);
                            if (!addressReadOnly) {
                              final street = addrCtrl.text.trim();
                              final pin = pinCtrl.text.trim();
                              final cityPart = selectedCityArea == 'Select Pincode First' ? '' : selectedCityArea;
                              combined = [
                                if (street.isNotEmpty) street,
                                if (cityPart.isNotEmpty) cityPart,
                                if (selectedState.isNotEmpty) selectedState,
                                if (pin.isNotEmpty) pin,
                              ].join(', ');
                              if (combined.isEmpty) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  const SnackBar(content: Text('Please enter delivery address.')),
                                );
                                return;
                              }
                            } else if (lr.isEmpty) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                const SnackBar(content: Text('Please enter LR Number.')),
                              );
                              return;
                            }
                            setSheet(() => saving = true);
                            try {
                              await context.read<DistributorProvider>().api.updateExchangeOfferAddress(
                                    offerId: offerId,
                                    deliveryAddress: combined,
                                    lrNumber: lr,
                                  );
                              if (!ctx.mounted) return;
                              Navigator.pop(ctx);
                              if (mounted) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  const SnackBar(content: Text('Address & LR saved!'), backgroundColor: Color(0xFF059669)),
                                );
                              }
                              _loadExchanges();
                            } catch (e) {
                              if (!ctx.mounted) return;
                              setSheet(() => saving = false);
                              if (mounted) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(content: Text(e.toString().replaceFirst('Exception: ', '')), backgroundColor: Colors.red.shade600),
                                );
                              }
                            }
                          },
                    style: FilledButton.styleFrom(
                      backgroundColor: const Color(0xFF1D4ED8),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                    child: saving
                        ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                        : Text(
                            addressReadOnly ? 'Save LR Number' : (showLrField ? 'Save Address & LR' : 'Save Address'),
                            style: const TextStyle(fontWeight: FontWeight.w800),
                          ),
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

  void _openUpdateOrderStatusSheet(Map<String, dynamic> order) {
    final offerId = (order['id'] as num?)?.toInt() ?? 0;
    if (offerId == 0) return;
    String selected = (order['order_status'] ?? 'approved').toString().toLowerCase();
    if (!['approved', 'packing', 'dispatched', 'delivered'].contains(selected)) {
      selected = 'approved';
    }
    final lrCtrl = TextEditingController(text: (order['lr_number'] ?? '').toString());
    bool saving = false;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheet) => Padding(
          padding: EdgeInsets.fromLTRB(20, 16, 20, MediaQuery.of(ctx).viewInsets.bottom + 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Icon(Icons.published_with_changes_rounded, size: 20, color: Color(0xFF1D4ED8)),
                  const SizedBox(width: 8),
                  const Text('Update Order Status', style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                  const Spacer(),
                  IconButton(onPressed: () => Navigator.pop(ctx), icon: const Icon(Icons.close_rounded, color: Color(0xFF64748B))),
                ],
              ),
              const SizedBox(height: 10),
              const Text('ORDER STATUS', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B), letterSpacing: 0.7)),
              const SizedBox(height: 6),
              _buildCleanDropdownField(
                value: selected,
                options: const [
                  ('approved', 'Approved'),
                  ('packing', 'Packing'),
                  ('dispatched', 'Dispatched'),
                  ('delivered', 'Delivered'),
                ],
                onChanged: (v) => setSheet(() => selected = v),
              ),
              if (selected == 'dispatched') ...[
                const SizedBox(height: 14),
                TextField(
                  controller: lrCtrl,
                  decoration: InputDecoration(
                    labelText: 'LR Number (Required for Dispatch)',
                    hintText: 'Enter Transport LR / Tracking No.',
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ],
              const SizedBox(height: 16),
              SizedBox(
                width: double.infinity,
                height: 46,
                child: FilledButton(
                  onPressed: saving
                      ? null
                      : () async {
                          final lr = lrCtrl.text.trim();
                          if (selected == 'dispatched' && lr.isEmpty) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              const SnackBar(content: Text('Please enter LR Number for Dispatch.')),
                            );
                            return;
                          }
                          setSheet(() => saving = true);
                          try {
                            await context.read<DistributorProvider>().api.updateExchangeOfferOrderStatus(
                                  offerId: offerId,
                                  orderStatus: selected,
                                  lrNumber: lr.isNotEmpty ? lr : null,
                                );
                            if (!ctx.mounted) return;
                            Navigator.pop(ctx);
                            if (mounted) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text('Order updated to ${selected.toUpperCase()}'), backgroundColor: const Color(0xFF059669)),
                              );
                            }
                            _loadExchanges();
                          } catch (e) {
                            if (!ctx.mounted) return;
                            setSheet(() => saving = false);
                            if (mounted) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text(e.toString().replaceFirst('Exception: ', '')), backgroundColor: Colors.red.shade600),
                              );
                            }
                          }
                        },
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFF1D4ED8),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                  child: saving
                      ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                      : const Text('Save Order Status', style: TextStyle(fontWeight: FontWeight.w800)),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _openOrderDetailsSheet(Map<String, dynamic> order, {required bool isSellerView}) {
    final ci = order['clothing_item'] as Map<String, dynamic>? ?? {};
    final ex = order['exchange'] as Map<String, dynamic>? ?? {};
    final img = (ci['image_url'] ?? '').toString();
    final qty = (order['quantity'] as num?)?.toInt() ?? 0;
    final finalPrice = (order['final_price'] as num?)?.toDouble() ?? (order['offer_price'] as num?)?.toDouble() ?? 0;
    final totalAmt = qty * finalPrice;
    final orderStatus = (order['order_status'] ?? 'approved').toString().toLowerCase();
    final lrNumber = (order['lr_number'] ?? '').toString().trim();
    const steps = ['approved', 'packing', 'dispatched', 'delivered'];
    final currentStep = steps.indexOf(orderStatus).clamp(0, 3);

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(22))),
      builder: (ctx) => SafeArea(
        top: false,
        child: SingleChildScrollView(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(18, 14, 18, 24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Center(
                  child: Container(
                    width: 38,
                    height: 4,
                    margin: const EdgeInsets.only(bottom: 12),
                    decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(999)),
                  ),
                ),
                Row(
                  children: [
                    Container(
                      width: 40,
                      height: 40,
                      decoration: BoxDecoration(
                        color: const Color(0xFFEFF6FF),
                        borderRadius: BorderRadius.circular(11),
                        border: Border.all(color: const Color(0xFFBFDBFE)),
                      ),
                      child: const Icon(Icons.receipt_long_rounded, size: 20, color: Color(0xFF1D4ED8)),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('Order Details', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                          const SizedBox(height: 2),
                          Text(
                            (ex['exchange_code'] ?? '').toString(),
                            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF64748B)),
                          ),
                        ],
                      ),
                    ),
                    IconButton(
                      onPressed: () => Navigator.pop(ctx),
                      icon: const Icon(Icons.close_rounded, color: Color(0xFF64748B)),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                const Divider(height: 1, color: Color(0xFFE2E8F0)),
                const SizedBox(height: 14),
                // Product Table (Photo | Name & Detail | Single Blue Price)
                Container(
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  clipBehavior: Clip.antiAlias,
                  child: Table(
                    columnWidths: const {
                      0: FixedColumnWidth(68),
                      1: FlexColumnWidth(),
                      2: FixedColumnWidth(76),
                    },
                    border: const TableBorder.symmetric(
                      inside: BorderSide(color: Color(0xFFE2E8F0), width: 1),
                    ),
                    defaultVerticalAlignment: TableCellVerticalAlignment.middle,
                    children: [
                      TableRow(
                        decoration: const BoxDecoration(color: Color(0xFFF8FAFC)),
                        children: [
                          Padding(
                            padding: const EdgeInsets.symmetric(vertical: 7, horizontal: 6),
                            child: Text('PHOTO', textAlign: TextAlign.center, style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: Color(0xFF64748B))),
                          ),
                          Padding(
                            padding: const EdgeInsets.symmetric(vertical: 7, horizontal: 10),
                            child: Text('PRODUCT & DETAIL', style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: Color(0xFF64748B))),
                          ),
                          Padding(
                            padding: const EdgeInsets.symmetric(vertical: 7, horizontal: 8),
                            child: Text('PRICE', textAlign: TextAlign.right, style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: Color(0xFF64748B))),
                          ),
                        ],
                      ),
                      TableRow(
                        children: [
                          Padding(
                            padding: const EdgeInsets.all(8),
                            child: Center(
                              child: ClipRRect(
                                borderRadius: BorderRadius.circular(8),
                                child: Container(
                                  width: 48,
                                  height: 48,
                                  color: const Color(0xFFF8FAFC),
                                  child: img.isNotEmpty
                                      ? Image.network(img, fit: BoxFit.cover, errorBuilder: (_, _, _) => const Icon(Icons.checkroom_rounded, color: Color(0xFF1D4ED8)))
                                      : const Icon(Icons.checkroom_rounded, color: Color(0xFF1D4ED8)),
                                ),
                              ),
                            ),
                          ),
                          Padding(
                            padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 10),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  (ci['name'] ?? 'Product').toString(),
                                  maxLines: 2,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  '${order['selected_color'] ?? '-'} • ${order['selected_size'] ?? '-'} • $qty pcs',
                                  style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600, color: Color(0xFF475569)),
                                ),
                              ],
                            ),
                          ),
                          Padding(
                            padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 8),
                            child: Text(
                              '₹${totalAmt.toStringAsFixed(0)}',
                              textAlign: TextAlign.right,
                              style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8)),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                if (lrNumber.isNotEmpty) ...[
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    decoration: BoxDecoration(
                      color: const Color(0xFFEEF2FF),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: const Color(0xFFC7D2FE)),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        const Text('LR Number', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF3730A3))),
                        Text(lrNumber, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Color(0xFF3730A3))),
                      ],
                    ),
                  ),
                  const SizedBox(height: 12),
                ],
                // Order Progress Card
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text('ORDER PROGRESS', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.7)),
                      const SizedBox(height: 10),
                      Row(
                        children: [
                          for (int i = 0; i < steps.length; i++) ...[
                            Expanded(
                              child: Column(
                                children: [
                                  Container(
                                    height: 5,
                                    decoration: BoxDecoration(
                                      color: i <= currentStep ? const Color(0xFF1D4ED8) : const Color(0xFFE2E8F0),
                                      borderRadius: BorderRadius.circular(4),
                                    ),
                                  ),
                                  const SizedBox(height: 5),
                                  Text(
                                    steps[i][0].toUpperCase() + steps[i].substring(1),
                                    style: TextStyle(
                                      fontSize: 10,
                                      fontWeight: i <= currentStep ? FontWeight.w800 : FontWeight.w600,
                                      color: i <= currentStep ? const Color(0xFF1D4ED8) : const Color(0xFF94A3B8),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            if (i < steps.length - 1) const SizedBox(width: 5),
                          ],
                        ],
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                // Delivery Address Card
                _buildBuyerDeliveryDetailsBox(order),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildAcceptedOrderCard(Map<String, dynamic> order, {required bool isSellerView}) {
    final ci = order['clothing_item'] as Map<String, dynamic>? ?? {};
    final img = (ci['image_url'] ?? '').toString();
    final qty = (order['quantity'] as num?)?.toInt() ?? 0;
    final finalPrice = (order['final_price'] as num?)?.toDouble() ?? (order['offer_price'] as num?)?.toDouble() ?? 0;
    final totalAmt = qty * finalPrice;
    final orderStatus = (order['order_status'] ?? 'approved').toString().toLowerCase();
    final lrNumber = (order['lr_number'] ?? '').toString().trim();

    final Color stBg;
    final Color stFg;
    switch (orderStatus) {
      case 'delivered':
        stBg = const Color(0xFFECFDF5);
        stFg = const Color(0xFF16A34A);
        break;
      case 'dispatched':
        stBg = const Color(0xFFE0E7FF);
        stFg = const Color(0xFF3730A3);
        break;
      case 'packing':
        stBg = const Color(0xFFFFFBEB);
        stFg = const Color(0xFFD97706);
        break;
      default:
        stBg = const Color(0xFFEFF6FF);
        stFg = const Color(0xFF1D4ED8);
    }

    Widget iconBtn({
      required IconData icon,
      required Color color,
      required Color bg,
      required String tooltip,
      required VoidCallback onTap,
    }) {
      return Tooltip(
        message: tooltip,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(10),
          child: Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(
              color: bg,
              borderRadius: BorderRadius.circular(10),
              border: Border.all(color: color.withValues(alpha: 0.22)),
            ),
            child: Icon(icon, size: 18, color: color),
          ),
        ),
      );
    }

    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(10),
                child: Container(
                  width: 54,
                  height: 54,
                  color: const Color(0xFFF1F5F9),
                  child: img.isNotEmpty
                      ? Image.network(img, fit: BoxFit.cover, errorBuilder: (_, _, _) => const Icon(Icons.checkroom_rounded, color: Color(0xFF1D4ED8)))
                      : const Icon(Icons.checkroom_rounded, color: Color(0xFF1D4ED8)),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      (ci['name'] ?? 'Product').toString(),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                    ),
                    const SizedBox(height: 6),
                    Wrap(
                      spacing: 6,
                      runSpacing: 5,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                          decoration: BoxDecoration(
                            color: const Color(0xFFEFF6FF),
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(color: const Color(0xFFBFDBFE)),
                          ),
                          child: Text(
                            '₹${totalAmt.toStringAsFixed(0)}',
                            style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8)),
                          ),
                        ),
                        if (lrNumber.isNotEmpty)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                            decoration: BoxDecoration(
                              color: const Color(0xFFEEF2FF),
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(color: const Color(0xFFC7D2FE)),
                            ),
                            child: Text(
                              'LR: $lrNumber',
                              style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Color(0xFF3730A3)),
                            ),
                          ),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                decoration: BoxDecoration(color: stBg, borderRadius: BorderRadius.circular(999)),
                child: Text(orderStatus.toUpperCase(), style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: stFg)),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            mainAxisAlignment: MainAxisAlignment.end,
            children: [
              iconBtn(
                icon: Icons.visibility_outlined,
                color: const Color(0xFF475569),
                bg: const Color(0xFFF8FAFC),
                tooltip: 'View Details',
                onTap: () => _openOrderDetailsSheet(order, isSellerView: isSellerView),
              ),
              if (orderStatus != 'delivered') ...[
                const SizedBox(width: 8),
                if (isSellerView) ...[
                  iconBtn(
                    icon: Icons.local_shipping_outlined,
                    color: const Color(0xFF7C3AED),
                    bg: const Color(0xFFF5F3FF),
                    tooltip: 'Address & LR',
                    onTap: () => _openAddressAndLrSheet(order, showLrField: true, addressReadOnly: false),
                  ),
                  const SizedBox(width: 8),
                  iconBtn(
                    icon: Icons.published_with_changes_rounded,
                    color: const Color(0xFF1D4ED8),
                    bg: const Color(0xFFEFF6FF),
                    tooltip: 'Update Status',
                    onTap: () => _openUpdateOrderStatusSheet(order),
                  ),
                ] else
                  iconBtn(
                    icon: Icons.edit_location_alt_outlined,
                    color: const Color(0xFF1D4ED8),
                    bg: const Color(0xFFEFF6FF),
                    tooltip: 'Edit Address',
                    onTap: () => _openAddressAndLrSheet(order, showLrField: false, addressReadOnly: false),
                  ),
              ],
            ],
          ),
        ],
      ),
    );
  }

  void _openOrdersFilterSheet() {
    String tmpStatus = _ordersStatusFilter;
    DateTime? tmpStart = _ordersStartDate;
    DateTime? tmpEnd = _ordersEndDate;

    String fmtDate(DateTime d) => '${d.day.toString().padLeft(2, '0')}/${d.month.toString().padLeft(2, '0')}/${d.year}';

    const statusOptions = [
      ('all', 'All Orders'),
      ('approved', 'Approved'),
      ('packing', 'Packing'),
      ('dispatched', 'Dispatched'),
      ('delivered', 'Delivered'),
    ];

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheet) => SafeArea(
          top: false,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 18, 20, 10),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        const Icon(Icons.filter_alt_rounded, size: 18, color: Color(0xFF1D4ED8)),
                        const SizedBox(width: 8),
                        const Text('Filters', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                        const Spacer(),
                        IconButton(onPressed: () => Navigator.pop(ctx), icon: const Icon(Icons.close_rounded, color: Color(0xFF64748B))),
                      ],
                    ),
                    const SizedBox(height: 10),
                    const Text('ORDER STATUS', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B), letterSpacing: 0.8)),
                    const SizedBox(height: 8),
                    _buildCleanDropdownField(
                      value: tmpStatus,
                      options: statusOptions,
                      onChanged: (v) => setSheet(() => tmpStatus = v),
                    ),
                    const SizedBox(height: 16),
                    const Text('DATE RANGE', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B), letterSpacing: 0.8)),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: () async {
                              final picked = await showDatePicker(
                                context: ctx,
                                initialDate: tmpStart ?? DateTime.now(),
                                firstDate: DateTime(2020),
                                lastDate: DateTime.now().add(const Duration(days: 365)),
                              );
                              if (picked != null) {
                                setSheet(() {
                                  tmpStart = picked;
                                  if (tmpEnd != null && tmpEnd!.isBefore(picked)) tmpEnd = picked;
                                });
                              }
                            },
                            icon: const Icon(Icons.calendar_today_outlined, size: 15, color: Color(0xFF1D4ED8)),
                            label: Text(tmpStart != null ? fmtDate(tmpStart!) : 'From Date', maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyle(fontSize: 12.5, fontWeight: tmpStart != null ? FontWeight.w600 : FontWeight.w500, color: tmpStart != null ? const Color(0xFF0F172A) : const Color(0xFF64748B))),
                            style: OutlinedButton.styleFrom(backgroundColor: const Color(0xFFF8FAFC), side: const BorderSide(color: Color(0xFFCBD5E1)), padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 12), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12))),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: () async {
                              final picked = await showDatePicker(
                                context: ctx,
                                initialDate: tmpEnd ?? tmpStart ?? DateTime.now(),
                                firstDate: tmpStart ?? DateTime(2020),
                                lastDate: DateTime.now().add(const Duration(days: 365)),
                              );
                              if (picked != null) setSheet(() => tmpEnd = picked);
                            },
                            icon: const Icon(Icons.calendar_today_outlined, size: 15, color: Color(0xFF1D4ED8)),
                            label: Text(tmpEnd != null ? fmtDate(tmpEnd!) : 'To Date', maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyle(fontSize: 12.5, fontWeight: tmpEnd != null ? FontWeight.w600 : FontWeight.w500, color: tmpEnd != null ? const Color(0xFF0F172A) : const Color(0xFF64748B))),
                            style: OutlinedButton.styleFrom(backgroundColor: const Color(0xFFF8FAFC), side: const BorderSide(color: Color(0xFFCBD5E1)), padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 12), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12))),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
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
                            _ordersStatusFilter = 'all';
                            _ordersStartDate = null;
                            _ordersEndDate = null;
                            _ordersVisibleCount = 20;
                          });
                          Navigator.pop(ctx);
                        },
                        style: OutlinedButton.styleFrom(padding: const EdgeInsets.symmetric(vertical: 12), side: const BorderSide(color: Color(0xFFCBD5E1)), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10))),
                        child: const Text('Reset', style: TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF475569))),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      flex: 2,
                      child: FilledButton(
                        onPressed: () {
                          setState(() {
                            _ordersStatusFilter = tmpStatus;
                            _ordersStartDate = tmpStart;
                            _ordersEndDate = tmpEnd;
                            _ordersVisibleCount = 20;
                          });
                          Navigator.pop(ctx);
                        },
                        style: FilledButton.styleFrom(backgroundColor: const Color(0xFF1D4ED8), padding: const EdgeInsets.symmetric(vertical: 12), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10))),
                        child: const Text('Apply Filter', style: TextStyle(fontWeight: FontWeight.w700)),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildAcceptedOrdersTab(List<Map<String, dynamic>> list, {required bool isSellerView, required String emptyText}) {
    if (_loading) return _buildListSkeletonLoader();

    final filtered = list.where((order) {
      final orderStatus = (order['order_status'] ?? 'approved').toString().toLowerCase();
      if (_ordersStatusFilter != 'all' && orderStatus != _ordersStatusFilter) return false;

      if (_ordersStartDate != null || _ordersEndDate != null) {
        final createdAt = DateTime.tryParse((order['created_at'] ?? '').toString())?.toLocal();
        if (createdAt != null) {
          if (_ordersStartDate != null) {
            final start = DateTime(_ordersStartDate!.year, _ordersStartDate!.month, _ordersStartDate!.day);
            if (createdAt.isBefore(start)) return false;
          }
          if (_ordersEndDate != null) {
            final end = DateTime(_ordersEndDate!.year, _ordersEndDate!.month, _ordersEndDate!.day, 23, 59, 59);
            if (createdAt.isAfter(end)) return false;
          }
        }
      }

      if (_ordersSearchQuery.isNotEmpty) {
        final q = _ordersSearchQuery.toLowerCase();
        final ci = order['clothing_item'] as Map<String, dynamic>? ?? {};
        final ex = order['exchange'] as Map<String, dynamic>? ?? {};
        final cp = (isSellerView ? order['buyer'] : order['owner']) as Map<String, dynamic>? ?? {};
        final haystack = [
          ci['name'],
          ci['sku'],
          ex['exchange_code'],
          cp['name'],
          cp['distributor_code'],
          order['lr_number'],
          order['delivery_address'],
          order['selected_color'],
          order['selected_size'],
        ].map((e) => (e ?? '').toString().toLowerCase()).join(' ');
        if (!haystack.contains(q)) return false;
      }
      return true;
    }).toList();

    final activeFilterCount = (_ordersStatusFilter != 'all' ? 1 : 0) + ((_ordersStartDate != null || _ordersEndDate != null) ? 1 : 0);

    return Column(
      children: [
        _buildUnifiedSearchFilterBar(
          controller: _ordersSearchCtrl,
          query: _ordersSearchQuery,
          hintText: 'Search product, code, LR...',
          onChanged: (v) => setState(() {
            _ordersSearchQuery = v.trim();
            _ordersVisibleCount = 20;
          }),
          onClear: () {
            _ordersSearchCtrl.clear();
            setState(() {
              _ordersSearchQuery = '';
              _ordersVisibleCount = 20;
            });
          },
          onFilterTap: _openOrdersFilterSheet,
          activeFilterCount: activeFilterCount,
        ),
        Expanded(
          child: filtered.isEmpty
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Text(emptyText, textAlign: TextAlign.center, style: const TextStyle(color: Color(0xFF64748B))),
                  ),
                )
              : NotificationListener<ScrollNotification>(
                  onNotification: (scroll) {
                    if (scroll.metrics.pixels >= scroll.metrics.maxScrollExtent - 160) {
                      _triggerLoadMore(
                        isLoadingMore: _ordersLoadingMore,
                        currentCount: _ordersVisibleCount,
                        totalCount: filtered.length,
                        onStart: () => setState(() => _ordersLoadingMore = true),
                        onComplete: () => setState(() {
                          _ordersVisibleCount = (_ordersVisibleCount + 20).clamp(0, filtered.length);
                          _ordersLoadingMore = false;
                        }),
                      );
                    }
                    return false;
                  },
                  child: RefreshIndicator(
                    onRefresh: _loadExchanges,
                    child: ListView.separated(
                      padding: const EdgeInsets.all(14),
                      itemCount: filtered.length.clamp(0, _ordersVisibleCount) + (_ordersLoadingMore ? 2 : 0),
                      separatorBuilder: (_, _) => const SizedBox(height: 10),
                      itemBuilder: (_, i) {
                        final visibleLen = filtered.length.clamp(0, _ordersVisibleCount);
                        if (i >= visibleLen) return _buildSkeletonCard();
                        return _buildAcceptedOrderCard(filtered[i], isSellerView: isSellerView);
                      },
                    ),
                  ),
                ),
        ),
      ],
    );
  }

  Widget _buildExchangePurchaseListTab() {
    return _buildOfferList(
      _purchaseOffers,
      isOwnerView: false,
      emptyText: 'No purchase offers sent yet.',
    );
  }

  Widget _buildListTab(List<Map<String, dynamic>> list, String emptyText, Widget Function(Map<String, dynamic> ex)? footerBuilder) {
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (list.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Text(emptyText, textAlign: TextAlign.center, style: const TextStyle(color: Color(0xFF64748B))),
        ),
      );
    }
    return RefreshIndicator(
      onRefresh: _loadExchanges,
      child: ListView.separated(
        padding: const EdgeInsets.all(14),
        itemCount: list.length,
        separatorBuilder: (_, _) => const SizedBox(height: 10),
        itemBuilder: (_, i) => _buildExchangeCard(list[i], footer: footerBuilder?.call(list[i])),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final myStocks = provider.distributorStocks.where((s) => s.quantity > 0).toList();

    final idx = widget.initialTabIndex.clamp(0, 6);
    const titles = [
      'NEW EXCHANGE',
      'MY EXCHANGES',
      'EXCHANGE PURCHASE',
      'OFFER FOR PURCHASE',
      'OFFER FOR SALES',
      'MY SALES EXCHANGE',
      'PURCHASE EXCHANGE',
    ];

    final sections = <Widget>[
      // 0. New Exchange (Multi-Item Stock Selection + Multiple Photos + Video)
      ListView(
              padding: const EdgeInsets.all(14),
              children: [
                const Text('SELECT MULTIPLE STOCK ITEMS', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.5)),
                const SizedBox(height: 8),
                if (myStocks.isEmpty)
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(12)),
                    child: const Text('No stock available in your inventory.', style: TextStyle(color: Color(0xFF64748B))),
                  )
                else
                  GridView.builder(
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                      crossAxisCount: 2,
                      crossAxisSpacing: 10,
                      mainAxisSpacing: 10,
                      childAspectRatio: 0.68,
                    ),
                    itemCount: myStocks.length,
                    itemBuilder: (_, idx) {
                      final s = myStocks[idx];
                      final selQty = _selectedStockQty[s.clothingItemId] ?? 0;
                      final step = s.item.minQty > 0 ? s.item.minQty : 1;
                      return Container(
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: selQty > 0 ? const Color(0xFF7B1FA2) : const Color(0xFFE2E8F0),
                            width: selQty > 0 ? 1.5 : 1.0,
                          ),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Expanded(
                              child: Stack(
                                children: [
                                  Container(
                                    width: double.infinity,
                                    margin: const EdgeInsets.all(6),
                                    decoration: BoxDecoration(
                                      color: const Color(0xFFF8FAFC),
                                      borderRadius: BorderRadius.circular(10),
                                    ),
                                    clipBehavior: Clip.antiAlias,
                                    child: (s.item.imageUrl ?? '').isNotEmpty
                                        ? Image.network(s.item.imageUrl!, fit: BoxFit.cover)
                                        : const Center(child: Icon(Icons.checkroom_rounded, size: 38, color: Color(0xFF7B1FA2))),
                                  ),
                                  Positioned(
                                    top: 10,
                                    left: 10,
                                    child: Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                      decoration: BoxDecoration(
                                        color: const Color(0xFFECFDF5),
                                        borderRadius: BorderRadius.circular(6),
                                        border: Border.all(color: const Color(0xFFA7F3D0)),
                                      ),
                                      child: Text(
                                        'Stock: ${s.quantity}',
                                        style: const TextStyle(fontSize: 9.5, fontWeight: FontWeight.w800, color: Color(0xFF059669)),
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            Padding(
                              padding: const EdgeInsets.fromLTRB(9, 2, 9, 8),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    s.item.name,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                                  ),
                                  const SizedBox(height: 2),
                                  Text(
                                    '${s.item.sku} • ${s.item.size}',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(fontSize: 10.5, color: Color(0xFF64748B)),
                                  ),
                                  const SizedBox(height: 6),
                                  Container(
                                    height: 30,
                                    decoration: BoxDecoration(
                                      color: const Color(0xFFF8FAFC),
                                      borderRadius: BorderRadius.circular(8),
                                      border: Border.all(color: const Color(0xFFE2E8F0)),
                                    ),
                                    child: Row(
                                      children: [
                                        Expanded(
                                          child: InkWell(
                                            onTap: selQty > 0
                                                ? () => setState(() {
                                                      final next = selQty - step;
                                                      if (next <= 0) {
                                                        _selectedStockQty.remove(s.clothingItemId);
                                                      } else {
                                                        _selectedStockQty[s.clothingItemId] = next;
                                                      }
                                                    })
                                                : null,
                                            child: const Center(child: Icon(Icons.remove_rounded, size: 16, color: Color(0xFF64748B))),
                                          ),
                                        ),
                                        Text('$selQty', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800)),
                                        Expanded(
                                          child: InkWell(
                                            onTap: selQty + step <= s.quantity
                                                ? () => setState(() => _selectedStockQty[s.clothingItemId] = selQty + step)
                                                : null,
                                            child: const Center(child: Icon(Icons.add_rounded, size: 16, color: Color(0xFF7B1FA2))),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      );
                    },
                  ),

                const SizedBox(height: 10),
                const Text('ADD MORE PHOTOS & VIDEO', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.5)),
                const SizedBox(height: 8),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: _pickPhotos,
                        icon: const Icon(Icons.photo_library_outlined, size: 18),
                        label: Text('Add Photos (${_selectedPhotos.length})'),
                        style: OutlinedButton.styleFrom(backgroundColor: Colors.white, padding: const EdgeInsets.symmetric(vertical: 12)),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: _pickVideo,
                        icon: const Icon(Icons.videocam_outlined, size: 18),
                        label: Text(_selectedVideo == null ? 'Add Video' : 'Video Ready'),
                        style: OutlinedButton.styleFrom(backgroundColor: Colors.white, padding: const EdgeInsets.symmetric(vertical: 12)),
                      ),
                    ),
                  ],
                ),
                if (_selectedPhotos.isNotEmpty) ...[
                  const SizedBox(height: 10),
                  SizedBox(
                    height: 66,
                    child: ListView.separated(
                      scrollDirection: Axis.horizontal,
                      itemCount: _selectedPhotos.length,
                      separatorBuilder: (_, _) => const SizedBox(width: 8),
                      itemBuilder: (_, idx) => Stack(
                        children: [
                          ClipRRect(
                            borderRadius: BorderRadius.circular(10),
                            child: Image.file(File(_selectedPhotos[idx].path), width: 66, height: 66, fit: BoxFit.cover),
                          ),
                          Positioned(
                            top: 2,
                            right: 2,
                            child: GestureDetector(
                              onTap: () => setState(() => _selectedPhotos.removeAt(idx)),
                              child: Container(
                                padding: const EdgeInsets.all(2),
                                decoration: const BoxDecoration(color: Colors.black54, shape: BoxShape.circle),
                                child: const Icon(Icons.close_rounded, size: 13, color: Colors.white),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
                if (_selectedVideo != null) ...[
                  const SizedBox(height: 8),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    decoration: BoxDecoration(color: const Color(0xFFEFF6FF), borderRadius: BorderRadius.circular(10)),
                    child: Row(
                      children: [
                        const Icon(Icons.videocam_rounded, color: Color(0xFF1D4ED8), size: 18),
                        const SizedBox(width: 8),
                        Expanded(child: Text(_selectedVideo!.name, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600))),
                        IconButton(
                          icon: const Icon(Icons.close_rounded, size: 18),
                          onPressed: () => setState(() => _selectedVideo = null),
                        ),
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 12),
                TextField(
                  controller: _wantedCtrl,
                  decoration: InputDecoration(
                    labelText: 'What do you want in exchange? (Optional)',
                    filled: true,
                    fillColor: Colors.white,
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                ),
                const SizedBox(height: 14),
                FilledButton(
                  onPressed: _posting ? null : () => _postListing(provider),
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFF7B1FA2),
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  child: _posting
                      ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                      : const Text('POST EXCHANGE LISTING', style: TextStyle(fontWeight: FontWeight.w800)),
                ),
              ],
            ),

            // 1. My Exchanges (My Listings + Incoming Exchange Sales + Delivered Sales by Status)
            _buildMyExchangesWithStatusTab(provider),

            // 3. Exchange Purchase (Available Exchanges 2-Column Product Grid)
            _buildExchangePurchaseGrid(provider),

            // 4. Exchange Purchase List (My Outgoing Requests)
            _buildExchangePurchaseListTab(),

            // 4. Offer for Sales (Incoming Offers on My Stock)
            _buildOfferList(
              _myStockOffers,
              isOwnerView: true,
              emptyText: 'No incoming offers on your stock yet.',
            ),

            // 5. Sales Exchange (Accepted Sales Orders with Packing / Dispatch / LR / Delivered)
            _buildAcceptedOrdersTab(
              _salesExchangeOrders,
              isSellerView: true,
              emptyText: 'No sales exchange orders yet.',
            ),

            // 6. Purchase Exchange (Accepted Purchase Orders with Edit Address & Status Tracking)
            _buildAcceptedOrdersTab(
              _purchaseExchangeOrders,
              isSellerView: false,
              emptyText: 'No purchase exchange orders yet.',
            ),
    ];

    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          RedyonSubHeader(
            title: titles[idx],
            icon: Icons.sync_rounded,
            iconColor: const Color(0xFF7B1FA2),
            iconBgColor: const Color(0xFFF3E8FF),
            trailing: IconButton(
              icon: const Icon(Icons.refresh_rounded, color: Color(0xFF0F172A)),
              onPressed: _loadExchanges,
            ),
          ),
          Expanded(child: sections[idx]),
        ],
      ),
    );
  }

  Widget _buildMyExchangesWithStatusTab(DistributorProvider provider) {
    final List<Map<String, dynamic>> combined = [];
    final seenIds = <int>{};

    void addItems(List<Map<String, dynamic>> src) {
      for (final item in src) {
        final id = (item['id'] as num?)?.toInt();
        if (id != null && seenIds.add(id)) {
          combined.add(item);
        }
      }
    }

    if (_myExchangeStatusFilter == 'all') {
      addItems(_exchangeSalesPending);
      addItems(_myListings);
      addItems(_exchangeSalesHistory);
    } else if (_myExchangeStatusFilter == 'listings') {
      addItems(_myListings);
    } else if (_myExchangeStatusFilter == 'sale_requests') {
      addItems(_exchangeSalesPending);
    } else if (_myExchangeStatusFilter == 'delivered') {
      addItems(
        _exchangeSalesHistory.where((e) {
          final st = (e['status'] ?? '').toString().toLowerCase();
          return st == 'delivered' || st == 'completed';
        }).toList(),
      );
    }

    final filterChips = [
      ('all', 'All'),
      ('stock_offers', 'My Stock Offers (${_myStockOffers.length})'),
      ('listings', 'My Listings'),
      ('sale_requests', 'Exchange Sale'),
      ('delivered', 'Delivered'),
    ];

    return Column(
      children: [
        Container(
          width: double.infinity,
          color: Colors.white,
          padding: const EdgeInsets.fromLTRB(14, 10, 14, 10),
          child: SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                for (final chip in filterChips) ...[
                  ChoiceChip(
                    label: Text(chip.$2, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                    selected: _myExchangeStatusFilter == chip.$1,
                    onSelected: (_) => setState(() => _myExchangeStatusFilter = chip.$1),
                    selectedColor: const Color(0xFFEFF6FF),
                    labelStyle: TextStyle(
                      color: _myExchangeStatusFilter == chip.$1 ? const Color(0xFF1D4ED8) : const Color(0xFF475569),
                    ),
                  ),
                  const SizedBox(width: 8),
                ],
              ],
            ),
          ),
        ),
        Expanded(
          child: _myExchangeStatusFilter == 'stock_offers'
              ? _buildOfferList(
                  _myStockOffers,
                  isOwnerView: true,
                  emptyText: 'No incoming offers on your stock yet.',
                )
              : _buildListTab(
            combined,
            'No exchanges found for this status.',
            (ex) {
              final exId = (ex['id'] as num?)?.toInt();
              if (exId == null) return const SizedBox.shrink();
              final st = (ex['status'] ?? '').toString().toLowerCase();
              final isIncomingSale = _exchangeSalesPending.any((s) => (s['id'] as num?)?.toInt() == exId);

              if (isIncomingSale) {
                return SizedBox(
                  width: double.infinity,
                  child: FilledButton.icon(
                    onPressed: () {
                      String selected = st.isEmpty ? 'requested' : st;
                      bool saving = false;
                      showModalBottomSheet(
                        context: context,
                        backgroundColor: Colors.white,
                        shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
                        builder: (ctx) => StatefulBuilder(
                          builder: (ctx, setSheetState) => SafeArea(
                            top: false,
                            child: Padding(
                              padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text('Update Status • ${ex['exchange_code'] ?? ''}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                                  const SizedBox(height: 12),
                                  Wrap(
                                    spacing: 8,
                                    runSpacing: 8,
                                    children: [
                                      for (final opt in const [
                                        ('accepted', 'Accept'),
                                        ('in_progress', 'In Progress'),
                                        ('hold', 'Hold'),
                                        ('cancelled', 'Cancel'),
                                        ('delivered', 'Delivered'),
                                      ])
                                        ChoiceChip(
                                          label: Text(opt.$2, style: const TextStyle(fontWeight: FontWeight.w600)),
                                          selected: selected == opt.$1,
                                          onSelected: (_) => setSheetState(() => selected = opt.$1),
                                        ),
                                    ],
                                  ),
                                  const SizedBox(height: 16),
                                  SizedBox(
                                    width: double.infinity,
                                    child: FilledButton(
                                      onPressed: saving
                                          ? null
                                          : () async {
                                              setSheetState(() => saving = true);
                                              try {
                                                await provider.api.updateExchangeSaleStatus(exchangeId: exId, status: selected);
                                                if (ctx.mounted) Navigator.of(ctx).pop();
                                                _loadExchanges();
                                              } catch (e) {
                                                setSheetState(() => saving = false);
                                                if (ctx.mounted) {
                                                  ScaffoldMessenger.of(ctx).showSnackBar(
                                                    SnackBar(content: Text(e.toString().replaceFirst('Exception: ', ''))),
                                                  );
                                                }
                                              }
                                            },
                                      child: saving
                                          ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                                          : const Text('SAVE STATUS', style: TextStyle(fontWeight: FontWeight.w800)),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      );
                    },
                    icon: const Icon(Icons.edit_note_rounded, size: 18),
                    label: const Text('Update Sale Status', style: TextStyle(fontWeight: FontWeight.w700)),
                    style: FilledButton.styleFrom(backgroundColor: const Color(0xFF1D4ED8)),
                  ),
                );
              }

              return const SizedBox.shrink();
            },
          ),
        ),
      ],
    );
  }
}

class ExchangeDetailScreen extends StatefulWidget {
  final Map<String, dynamic> exchange;
  final VoidCallback? onRequestTap;

  const ExchangeDetailScreen({
    super.key,
    required this.exchange,
    this.onRequestTap,
  });

  @override
  State<ExchangeDetailScreen> createState() => _ExchangeDetailScreenState();
}

class _ExchangeDetailScreenState extends State<ExchangeDetailScreen> {
  final PageController _pageCtrl = PageController();
  int _activeImg = 0;
  bool _loadingDetail = true;
  late Map<String, dynamic> _ex;

  @override
  void initState() {
    super.initState();
    _ex = Map<String, dynamic>.from(widget.exchange);
    WidgetsBinding.instance.addPostFrameCallback((_) => _refreshFromApi());
  }

  Future<void> _refreshFromApi() async {
    try {
      final api = context.read<DistributorProvider>().api;
      final res = await api.getExchanges();
      final data = res['data'] as Map<String, dynamic>? ?? {};
      final id = (_ex['id'] as num?)?.toInt();
      if (id != null) {
        final pools = [
          ...(data['my_listings'] as List? ?? []),
          ...(data['available'] as List? ?? []),
          ...(data['my_requests'] as List? ?? []),
          ...(data['incoming_requests'] as List? ?? []),
          ...(data['completed_sales'] as List? ?? []),
        ].whereType<Map<String, dynamic>>();
        final found = pools.where((e) => (e['id'] as num?)?.toInt() == id).toList();
        if (found.isNotEmpty && mounted) {
          setState(() => _ex = found.first);
        }
      }
    } catch (_) {}
    if (mounted) setState(() => _loadingDetail = false);
  }

  @override
  void dispose() {
    _pageCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final ex = _ex;
    final code = (ex['exchange_code'] ?? 'EXG').toString();
    final rawItems = ex['items'];
    final items = (rawItems is List && rawItems.isNotEmpty)
        ? rawItems.whereType<Map<String, dynamic>>().toList()
        : [
            {
              'name': (ex['clothing_item'] as Map<String, dynamic>?)?['name'] ?? 'Product',
              'sku': (ex['clothing_item'] as Map<String, dynamic>?)?['sku'] ?? '',
              'quantity': ex['quantity'] ?? 0,
              'image_url': (ex['clothing_item'] as Map<String, dynamic>?)?['image_url'],
            }
          ];

    final allPhotos = <String>[];
    for (final p in (ex['photo_urls'] as List? ?? [])) {
      final u = p.toString().trim();
      if (u.isNotEmpty && !allPhotos.contains(u)) allPhotos.add(u);
    }

    final videoUrl = (ex['video_url'] ?? '').toString().trim();
    final wantedNote = (ex['wanted_item_note'] ?? '').toString().trim();
    final owner = ex['owner'] as Map<String, dynamic>?;
    final distId = (owner?['distributor_code'] ?? '').toString().isNotEmpty
        ? owner!['distributor_code'].toString()
        : 'DST-${owner?['id'] ?? ''}';

    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          RedyonSubHeader(
            title: code,
            subtitle: 'Distributor ID: $distId',
            icon: Icons.sync_rounded,
            iconColor: const Color(0xFF1D4ED8),
            iconBgColor: const Color(0xFFEFF6FF),
          ),
          if (_loadingDetail)
            const LinearProgressIndicator(minHeight: 2.5, color: Color(0xFF1D4ED8)),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.only(bottom: 24),
              children: [
                if (allPhotos.isNotEmpty)
                  Container(
                    color: Colors.white,
                    padding: const EdgeInsets.only(bottom: 14),
                    child: Column(
                      children: [
                        SizedBox(
                          height: 220,
                          child: Stack(
                            children: [
                              PageView.builder(
                                controller: _pageCtrl,
                                itemCount: allPhotos.length,
                                onPageChanged: (i) => setState(() => _activeImg = i),
                                itemBuilder: (_, i) => Padding(
                                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                                  child: ClipRRect(
                                    borderRadius: BorderRadius.circular(14),
                                    child: Image.network(allPhotos[i], fit: BoxFit.contain),
                                  ),
                                ),
                              ),
                              if (allPhotos.length > 1)
                                Positioned(
                                  bottom: 16,
                                  right: 24,
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                                    decoration: BoxDecoration(color: Colors.black54, borderRadius: BorderRadius.circular(999)),
                                    child: Text('${_activeImg + 1} / ${allPhotos.length}', style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w700)),
                                  ),
                                ),
                            ],
                          ),
                        ),
                        if (allPhotos.length > 1)
                          SizedBox(
                            height: 58,
                            child: ListView.separated(
                              scrollDirection: Axis.horizontal,
                              padding: const EdgeInsets.symmetric(horizontal: 16),
                              itemCount: allPhotos.length,
                              separatorBuilder: (_, _) => const SizedBox(width: 8),
                              itemBuilder: (_, i) => GestureDetector(
                                onTap: () => _pageCtrl.animateToPage(i, duration: const Duration(milliseconds: 220), curve: Curves.easeOut),
                                child: Container(
                                  width: 58,
                                  height: 58,
                                  decoration: BoxDecoration(
                                    borderRadius: BorderRadius.circular(9),
                                    border: Border.all(color: i == _activeImg ? const Color(0xFF1D4ED8) : const Color(0xFFE2E8F0), width: i == _activeImg ? 2 : 1),
                                  ),
                                  clipBehavior: Clip.antiAlias,
                                  child: Image.network(allPhotos[i], fit: BoxFit.cover),
                                ),
                              ),
                            ),
                          ),
                      ],
                    ),
                  ),

                // Video Card (if uploaded by distributor)
                if (videoUrl.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
                    child: Material(
                      color: const Color(0xFFEFF6FF),
                      borderRadius: BorderRadius.circular(14),
                      child: InkWell(
                        borderRadius: BorderRadius.circular(14),
                        onTap: () => launchUrl(Uri.parse(videoUrl), mode: LaunchMode.externalApplication),
                        child: Padding(
                          padding: const EdgeInsets.all(14),
                          child: Row(
                            children: [
                              Container(
                                width: 44,
                                height: 44,
                                decoration: const BoxDecoration(color: Color(0xFF1D4ED8), shape: BoxShape.circle),
                                child: const Icon(Icons.play_arrow_rounded, color: Colors.white, size: 28),
                              ),
                              const SizedBox(width: 12),
                              const Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text('Product Video Attached', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                                    Text('Tap to play uploaded video', style: TextStyle(fontSize: 12, color: Color(0xFF1D4ED8), fontWeight: FontWeight.w600)),
                                  ],
                                ),
                              ),
                              const Icon(Icons.open_in_new_rounded, size: 18, color: Color(0xFF1D4ED8)),
                            ],
                          ),
                        ),
                      ),
                    ),
                  ),

                // Products + Added Descriptions
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 14, 16, 0),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text('PRODUCTS & DESCRIPTION', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.6)),
                      const SizedBox(height: 8),
                      ...items.map((it) {
                        final img = (it['image_url'] ?? '').toString();
                        final exPrice = (it['exchange_price'] as num?)?.toDouble();
                        final desc = (it['description'] ?? '').toString().trim();
                        return Container(
                          margin: const EdgeInsets.only(bottom: 10),
                          padding: const EdgeInsets.all(12),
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
                                    borderRadius: BorderRadius.circular(9),
                                    child: Container(
                                      width: 56,
                                      height: 56,
                                      color: const Color(0xFFF1F5F9),
                                      child: img.isNotEmpty
                                          ? Image.network(img, fit: BoxFit.cover)
                                          : const Icon(Icons.checkroom_rounded, color: Color(0xFF1D4ED8)),
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text((it['name'] ?? 'Product').toString(), style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                                        Text('SKU: ${it['sku'] ?? ''}', style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
                                      ],
                                    ),
                                  ),
                                  Column(
                                    crossAxisAlignment: CrossAxisAlignment.end,
                                    children: [
                                      Text('${it['quantity'] ?? 0} pcs', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8))),
                                      if (exPrice != null && exPrice > 0)
                                        Text('₹${exPrice.toStringAsFixed(0)}', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
                                    ],
                                  ),
                                ],
                              ),
                              if (desc.isNotEmpty) ...[
                                const Divider(height: 16, color: Color(0xFFF1F5F9)),
                                Text(desc, style: const TextStyle(fontSize: 12.5, color: Color(0xFF334155), height: 1.4)),
                              ],
                            ],
                          ),
                        );
                      }),
                      if (wantedNote.isNotEmpty)
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.all(13),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(13),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text('WANTED IN EXCHANGE', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Color(0xFF64748B))),
                              const SizedBox(height: 4),
                              Text(wantedNote, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: Color(0xFF0F172A))),
                            ],
                          ),
                        ),
                      if (ex['requester'] is Map<String, dynamic>) ...[
                        const SizedBox(height: 10),
                        Builder(builder: (_) {
                          final req = ex['requester'] as Map<String, dynamic>;
                          final reqCode = (req['distributor_code'] ?? '').toString().isNotEmpty ? req['distributor_code'] : 'DST-${req['id'] ?? ''}';
                          final addr = [
                            if ((req['territory_name'] ?? '').toString().isNotEmpty) req['territory_name'].toString(),
                            if ((req['city'] ?? '').toString().isNotEmpty) req['city'].toString(),
                            if ((req['state'] ?? '').toString().isNotEmpty) req['state'].toString(),
                          ].join(', ');
                          return Container(
                            width: double.infinity,
                            padding: const EdgeInsets.all(13),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(13),
                              border: Border.all(color: const Color(0xFFBFDBFE)),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text('REQUESTER DISPATCH ADDRESS', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8))),
                                const SizedBox(height: 4),
                                Text('Distributor ID: $reqCode', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                                if (addr.isNotEmpty) Text('Address: $addr', style: const TextStyle(fontSize: 12.5, color: Color(0xFF334155))),
                                if ((req['phone'] ?? '').toString().isNotEmpty) Text('Phone: ${req['phone']}', style: const TextStyle(fontSize: 12.5, color: Color(0xFF334155))),
                              ],
                            ),
                          );
                        }),
                      ],
                    ],
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
      bottomNavigationBar: widget.onRequestTap == null
          ? null
          : SafeArea(
              top: false,
              child: Container(
                padding: const EdgeInsets.fromLTRB(16, 10, 16, 14),
                decoration: const BoxDecoration(color: Colors.white, border: Border(top: BorderSide(color: Color(0xFFE2E8F0)))),
                child: SizedBox(
                  width: double.infinity,
                  child: FilledButton.icon(
                    onPressed: () {
                      Navigator.of(context).pop();
                      widget.onRequestTap!();
                    },
                    icon: const Icon(Icons.swap_horiz_rounded, size: 19),
                    label: const Text('REQUEST EXCHANGE', style: TextStyle(fontWeight: FontWeight.w800)),
                    style: FilledButton.styleFrom(
                      backgroundColor: const Color(0xFF1D4ED8),
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                  ),
                ),
              ),
            ),
    );
  }
}

import 'dart:io';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../providers/distributor_provider.dart';
import '../widgets/redyon_header.dart';
import 'new_exchange_flow_screen.dart';

class ExchangeHubScreen extends StatelessWidget {
  const ExchangeHubScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final cards = <({
      String title,
      String btnLabel,
      IconData icon,
      Color accent,
      Color bg,
      int tabIndex,
    })>[
      (
        title: 'New Exchange',
        btnLabel: 'Create Exchange',
        icon: Icons.add_box_outlined,
        accent: const Color(0xFF7B1FA2),
        bg: const Color(0xFFF3E8FF),
        tabIndex: 0,
      ),
      (
        title: 'My Exchanges',
        btnLabel: 'My Listings',
        icon: Icons.inventory_2_outlined,
        accent: const Color(0xFF1D4ED8),
        bg: const Color(0xFFEFF6FF),
        tabIndex: 1,
      ),
      (
        title: 'Exchange Purchase',
        btnLabel: 'Available Stock',
        icon: Icons.shopping_bag_outlined,
        accent: const Color(0xFFEA580C),
        bg: const Color(0xFFFFF7ED),
        tabIndex: 2,
      ),
      (
        title: 'Requested Purchase List',
        btnLabel: 'Requested List',
        icon: Icons.receipt_long_outlined,
        accent: const Color(0xFF0284C7),
        bg: const Color(0xFFF0F9FF),
        tabIndex: 3,
      ),
    ];

    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          const RedyonHeader(
            title: 'Exchange Stock',
            icon: Icons.sync_rounded,
            iconColor: Color(0xFF7B1FA2),
            iconBgColor: Color(0xFFF3E8FF),
          ),
          Expanded(
            child: GridView.builder(
        padding: const EdgeInsets.all(16),
        gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
          crossAxisCount: 2,
          crossAxisSpacing: 12,
          mainAxisSpacing: 12,
          childAspectRatio: 0.92,
        ),
        itemCount: cards.length,
        itemBuilder: (_, i) {
          final c = cards[i];
          return Material(
            color: Colors.white,
            borderRadius: BorderRadius.circular(18),
            child: InkWell(
              borderRadius: BorderRadius.circular(18),
              onTap: () => Navigator.of(context).push(
                MaterialPageRoute(
                  builder: (_) => c.tabIndex == 0
                      ? const NewExchangeFlowScreen()
                      : ExchangeStockScreen(initialTabIndex: c.tabIndex),
                ),
              ),
              child: Container(
                padding: const EdgeInsets.fromLTRB(13, 16, 13, 14),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(18),
                  border: Border.all(color: const Color(0xFFE2E8F0), width: 1.2),
                ),
                child: Column(
                  children: [
                    Container(
                      width: 52,
                      height: 52,
                      decoration: BoxDecoration(
                        color: c.bg,
                        shape: BoxShape.circle,
                        border: Border.all(color: c.accent.withValues(alpha: 0.18)),
                      ),
                      child: Icon(c.icon, color: c.accent, size: 25),
                    ),
                    const SizedBox(height: 12),
                    Text(
                      c.title,
                      textAlign: TextAlign.center,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w700,
                        color: Color(0xFF0F172A),
                      ),
                    ),
                    const SizedBox(height: 6),
                    Container(
                      width: 26,
                      height: 2.5,
                      decoration: BoxDecoration(color: c.accent, borderRadius: BorderRadius.circular(2)),
                    ),
                    const Spacer(),
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.symmetric(vertical: 9, horizontal: 10),
                      decoration: BoxDecoration(
                        color: c.accent,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Flexible(
                            child: Text(
                              c.btnLabel,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.w700),
                            ),
                          ),
                          const SizedBox(width: 4),
                          const Icon(Icons.arrow_forward_rounded, color: Colors.white, size: 14),
                        ],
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
  List<Map<String, dynamic>> _exchangePurchases = [];
  List<Map<String, dynamic>> _exchangeSalesPending = [];
  List<Map<String, dynamic>> _exchangeSalesHistory = [];
  String _myExchangeStatusFilter = 'all'; // 'all', 'listings', 'sale_requests', 'delivered'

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
        _exchangePurchases = (data?['exchange_purchases'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
        _exchangeSalesPending = (data?['exchange_sales_pending'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
        _exchangeSalesHistory = (data?['exchange_sales_history'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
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
    final photoUrls = (ex['photo_urls'] as List? ?? []).map((e) => e.toString()).where((e) => e.isNotEmpty).toList();
    final hasVideo = (ex['video_url'] ?? '').toString().isNotEmpty;
    final st = (ex['status'] ?? 'pending').toString().toLowerCase();
    final adminRemark = (ex['admin_remark'] ?? '').toString().trim();
    final owner = ex['owner'] as Map<String, dynamic>?;
    final offered = ex['offered_clothing_item'] as Map<String, dynamic>?;

    final Color stBg;
    final Color stFg;
    if (st == 'approved' || st == 'completed') {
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

    return Container(
      padding: const EdgeInsets.all(13),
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
                child: Text((ex['exchange_code'] ?? '').toString(), style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(color: stBg, borderRadius: BorderRadius.circular(999)),
                child: Text(
                  st.toUpperCase(),
                  style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: stFg),
                ),
              ),
            ],
          ),
          if (adminRemark.isNotEmpty) ...[
            const SizedBox(height: 6),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 6),
              decoration: BoxDecoration(
                color: const Color(0xFFFEF2F2),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: const Color(0xFFFECACA)),
              ),
              child: Text('Admin Remark: $adminRemark', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF991B1B))),
            ),
          ],
          const Divider(height: 14, color: Color(0xFFF1F5F9)),
          ...items.map((it) {
            final img = (it['image_url'] ?? '').toString();
            final exPrice = (it['exchange_price'] as num?)?.toDouble();
            final desc = (it['description'] ?? '').toString().trim();
            return Container(
              margin: const EdgeInsets.only(bottom: 8),
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: const Color(0xFFF8FAFC),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Row(
                children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: Container(
                      width: 52,
                      height: 52,
                      color: Colors.white,
                      child: img.isNotEmpty
                          ? Image.network(img, fit: BoxFit.cover)
                          : const Icon(Icons.checkroom_rounded, size: 22, color: Color(0xFF1D4ED8)),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          (it['name'] ?? 'Product').toString(),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                        ),
                        if ((it['sku'] ?? '').toString().isNotEmpty)
                          Text(
                            it['sku'].toString(),
                            style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                          ),
                        if (desc.isNotEmpty)
                          Text(
                            desc,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontSize: 11, color: Color(0xFF475569)),
                          ),
                      ],
                    ),
                  ),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [
                      Text('${it['quantity'] ?? 0} pcs', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8))),
                      if (exPrice != null && exPrice > 0)
                        Text('₹${exPrice.toStringAsFixed(0)}', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
                    ],
                  ),
                ],
              ),
            );
          }),
          if (owner != null)
            Padding(
              padding: const EdgeInsets.only(bottom: 4),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                decoration: BoxDecoration(
                  color: const Color(0xFFEFF6FF),
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  'Distributor ID: ${(owner['distributor_code'] ?? '').toString().isNotEmpty ? owner['distributor_code'] : 'DST-${owner['id'] ?? ''}'}',
                  style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8)),
                ),
              ),
            ),
          if (photoUrls.isNotEmpty || hasVideo) ...[
            const SizedBox(height: 4),
            SizedBox(
              height: 52,
              child: ListView(
                scrollDirection: Axis.horizontal,
                children: [
                  ...photoUrls.map((url) => Padding(
                        padding: const EdgeInsets.only(right: 8),
                        child: ClipRRect(
                          borderRadius: BorderRadius.circular(8),
                          child: Image.network(url, width: 52, height: 52, fit: BoxFit.cover),
                        ),
                      )),
                  if (hasVideo)
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10),
                      decoration: BoxDecoration(
                        color: const Color(0xFFEFF6FF),
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(color: const Color(0xFFBFDBFE)),
                      ),
                      child: const Row(
                        children: [
                          Icon(Icons.videocam_rounded, size: 16, color: Color(0xFF1D4ED8)),
                          SizedBox(width: 4),
                          Text('Video Attached', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8))),
                        ],
                      ),
                    ),
                ],
              ),
            ),
          ],
          if ((ex['wanted_item_note'] ?? '').toString().isNotEmpty) ...[
            const SizedBox(height: 6),
            Text('Looking for: ${ex['wanted_item_note']}', style: const TextStyle(fontSize: 11.5, color: Color(0xFF475569))),
          ],
          if (offered != null) ...[
            const SizedBox(height: 4),
            Text(
              'Offered: ${offered['name'] ?? ''} • ${ex['offered_quantity'] ?? 0} pcs',
              style: const TextStyle(fontSize: 12, color: Color(0xFF1D4ED8), fontWeight: FontWeight.w700),
            ),
          ],
          if (ex['requester'] is Map<String, dynamic>) ...[
            const SizedBox(height: 6),
            Builder(builder: (_) {
              final req = ex['requester'] as Map<String, dynamic>;
              final reqCode = (req['distributor_code'] ?? '').toString().isNotEmpty ? req['distributor_code'] : 'DST-${req['id'] ?? ''}';
              final addrParts = [
                if ((req['territory_name'] ?? '').toString().isNotEmpty) req['territory_name'].toString(),
                if ((req['city'] ?? '').toString().isNotEmpty) req['city'].toString(),
                if ((req['state'] ?? '').toString().isNotEmpty) req['state'].toString(),
              ].join(', ');
              return GestureDetector(
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => ExchangeDetailScreen(exchange: ex)),
                ),
                child: Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(9),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF8FAFC),
                    borderRadius: BorderRadius.circular(9),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Requester: $reqCode${(req['phone'] ?? '').toString().isNotEmpty ? ' • ${req['phone']}' : ''}',
                        style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                      ),
                      if (addrParts.isNotEmpty)
                        Text(
                          'Address: $addrParts',
                          style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                        ),
                    ],
                  ),
                ),
              );
            }),
          ],
          if (footer != null) ...[
            const SizedBox(height: 10),
            footer,
          ],
        ],
      ),
    );
  }

  Widget _buildExchangePurchaseGrid(DistributorProvider provider) {
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_available.isEmpty) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.all(24),
          child: Text(
            'No available exchanges from other distributors right now.',
            textAlign: TextAlign.center,
            style: TextStyle(color: Color(0xFF64748B)),
          ),
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _loadExchanges,
      child: GridView.builder(
        padding: const EdgeInsets.fromLTRB(14, 12, 14, 20),
        gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
          crossAxisCount: 2,
          crossAxisSpacing: 10,
          mainAxisSpacing: 10,
          childAspectRatio: 0.61,
        ),
        itemCount: _available.length,
        itemBuilder: (_, i) {
          final ex = _available[i];
          final items = _extractItems(ex);
          final first = items.isNotEmpty ? items.first : <String, dynamic>{};
          final img = (first['image_url'] ?? '').toString();
          final exPrice = (first['exchange_price'] as num?)?.toDouble();
          final owner = ex['owner'] as Map<String, dynamic>?;
          final distId = (owner?['distributor_code'] ?? '').toString().isNotEmpty
              ? owner!['distributor_code'].toString()
              : 'DST-${owner?['id'] ?? ''}';

          return Material(
            color: Colors.white,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(14),
              side: const BorderSide(color: Color(0xFFE2E8F0)),
            ),
            clipBehavior: Clip.antiAlias,
            child: InkWell(
              onTap: () => Navigator.of(context).push(
                MaterialPageRoute(
                  builder: (_) => ExchangeDetailScreen(
                    exchange: ex,
                    onRequestTap: () => _openRequestExchangeSheet(ex, provider),
                  ),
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
                            '${ex['quantity'] ?? 0} pcs',
                            style: const TextStyle(fontSize: 9.5, fontWeight: FontWeight.w800, color: Color(0xFF059669)),
                          ),
                        ),
                      ),
                      if (items.length > 1)
                        Positioned(
                          top: 10,
                          right: 10,
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                            decoration: BoxDecoration(
                              color: const Color(0xFFEFF6FF),
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: Text(
                              '+${items.length - 1} more',
                              style: const TextStyle(fontSize: 9.5, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8)),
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
                        (first['name'] ?? 'Product').toString(),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        exPrice != null && exPrice > 0 ? '₹${exPrice.toStringAsFixed(0)} • ${first['sku'] ?? ''}' : (first['sku'] ?? '').toString(),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8)),
                      ),
                      const SizedBox(height: 3),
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
                          onPressed: () => _openRequestExchangeSheet(ex, provider),
                          style: FilledButton.styleFrom(
                            backgroundColor: const Color(0xFF1D4ED8),
                            padding: EdgeInsets.zero,
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                          ),
                          child: const Text('Request Exchange', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700)),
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

  Widget _buildExchangePurchaseListTab() {
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_exchangePurchases.isEmpty) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.all(24),
          child: Text('No exchange purchase requests sent yet.', style: TextStyle(color: Color(0xFF64748B))),
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _loadExchanges,
      child: ListView.separated(
        padding: const EdgeInsets.all(14),
        itemCount: _exchangePurchases.length,
        separatorBuilder: (_, _) => const SizedBox(height: 10),
        itemBuilder: (_, i) {
          final ex = _exchangePurchases[i];
          final items = _extractItems(ex);
          final first = items.isNotEmpty ? items.first : <String, dynamic>{};
          final img = (first['image_url'] ?? '').toString();
          final exPrice = (first['exchange_price'] as num?)?.toDouble() ?? 0.0;
          final st = (ex['status'] ?? 'requested').toString().toLowerCase();
          final remark = (ex['admin_remark'] ?? '').toString().trim();
          final owner = ex['owner'] as Map<String, dynamic>?;
          final distId = (owner?['distributor_code'] ?? '').toString().isNotEmpty
              ? owner!['distributor_code'].toString()
              : 'DST-${owner?['id'] ?? ''}';

          final Color stBg;
          final Color stFg;
          if (st == 'approved' || st == 'delivered' || st == 'completed') {
            stBg = const Color(0xFFECFDF5);
            stFg = const Color(0xFF16A34A);
          } else if (st == 'cancelled' || st == 'rejected' || st == 'delayed') {
            stBg = const Color(0xFFFEF2F2);
            stFg = const Color(0xFFDC2626);
          } else if (st == 'hold') {
            stBg = const Color(0xFFFFFBEB);
            stFg = const Color(0xFFD97706);
          } else {
            stBg = const Color(0xFFEFF6FF);
            stFg = const Color(0xFF1D4ED8);
          }

          return Material(
            color: Colors.white,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(14),
              side: const BorderSide(color: Color(0xFFE2E8F0)),
            ),
            child: InkWell(
              borderRadius: BorderRadius.circular(14),
              onTap: () => Navigator.of(context).push(
                MaterialPageRoute(builder: (_) => ExchangeDetailScreen(exchange: ex)),
              ),
              child: Padding(
                padding: const EdgeInsets.all(12),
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
                                ? Image.network(img, fit: BoxFit.cover)
                                : const Icon(Icons.checkroom_rounded, color: Color(0xFF1D4ED8)),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                (first['name'] ?? 'Product').toString(),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                'Price: ₹${exPrice.toStringAsFixed(0)} • ${ex['quantity'] ?? 0} pcs',
                                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8)),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                'Distributor ID: $distId',
                                style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600, color: Color(0xFF64748B)),
                              ),
                            ],
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                          decoration: BoxDecoration(color: stBg, borderRadius: BorderRadius.circular(999)),
                          child: Text(
                            st.toUpperCase(),
                            style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: stFg),
                          ),
                        ),
                      ],
                    ),
                    if (remark.isNotEmpty) ...[
                      const SizedBox(height: 8),
                      Container(
                        width: double.infinity,
                        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 6),
                        decoration: BoxDecoration(
                          color: const Color(0xFFFEF2F2),
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(color: const Color(0xFFFECACA)),
                        ),
                        child: Text('Remark: $remark', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF991B1B))),
                      ),
                    ],
                  ],
                ),
              ),
            ),
          );
        },
      ),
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

    final idx = widget.initialTabIndex.clamp(0, 5);
    const titles = [
      'NEW EXCHANGE',
      'MY EXCHANGES',
      'EXCHANGE PURCHASE',
      'REQUESTED PURCHASE LIST',
      'MY EXCHANGES',
      'MY EXCHANGES',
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

            // 5. Exchange Sale (Incoming Requests: Accept, Cancel, Hold, In Progress, Delivered)
            _buildListTab(
              _exchangeSalesPending,
              'No exchange sale requests right now.',
              (ex) {
                final exId = (ex['id'] as num?)?.toInt();
                if (exId == null) return const SizedBox.shrink();
                final curSt = (ex['status'] ?? 'requested').toString().toLowerCase();
                return SizedBox(
                  width: double.infinity,
                  child: FilledButton.icon(
                    onPressed: () {
                      String selected = curSt;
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
                                      for (final st in const [
                                        ('accepted', 'Accept'),
                                        ('in_progress', 'In Progress'),
                                        ('hold', 'Hold'),
                                        ('cancelled', 'Cancel'),
                                        ('delivered', 'Delivered'),
                                      ])
                                        ChoiceChip(
                                          label: Text(st.$2, style: const TextStyle(fontWeight: FontWeight.w600)),
                                          selected: selected == st.$1,
                                          onSelected: (_) => setSheetState(() => selected = st.$1),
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
                                                await provider.refreshAll();
                                                if (ctx.mounted) Navigator.of(ctx).pop();
                                                _loadExchanges();
                                              } catch (e) {
                                                setSheetState(() => saving = false);
                                                if (mounted) {
                                                  ScaffoldMessenger.of(context).showSnackBar(
                                                    SnackBar(content: Text(e.toString().replaceFirst('Exception: ', ''))),
                                                  );
                                                }
                                              }
                                            },
                                      style: FilledButton.styleFrom(backgroundColor: const Color(0xFF1D4ED8), padding: const EdgeInsets.symmetric(vertical: 13)),
                                      child: saving
                                          ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                                          : const Text('Save Status', style: TextStyle(fontWeight: FontWeight.w700)),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      );
                    },
                    icon: const Icon(Icons.published_with_changes_rounded, size: 18),
                    label: const Text('Update Status', style: TextStyle(fontWeight: FontWeight.w700)),
                    style: FilledButton.styleFrom(backgroundColor: const Color(0xFF1D4ED8)),
                  ),
                );
              },
            ),

            // 6. Delivered Sales (Only Delivered Exchanges)
            _buildListTab(
              _exchangeSalesHistory,
              'No delivered sales yet.',
              null,
            ),
    ];

    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          RedyonHeader(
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

    const filterChips = [
      ('all', 'All'),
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
          child: _buildListTab(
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

              if (st != 'pending' && st != 'approved' && st != 'open') return const SizedBox.shrink();
              return Row(
                mainAxisAlignment: MainAxisAlignment.end,
                children: [
                  if (st == 'pending')
                    OutlinedButton.icon(
                      onPressed: () async {
                        await Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) => NewExchangeFlowScreen(initialExchange: ex),
                          ),
                        );
                        _loadExchanges();
                      },
                      icon: const Icon(Icons.edit_outlined, size: 16),
                      label: const Text('Edit'),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: const Color(0xFF1D4ED8),
                        side: const BorderSide(color: Color(0xFFBFDBFE)),
                      ),
                    ),
                  const SizedBox(width: 8),
                  TextButton(
                    onPressed: () async {
                      await provider.api.cancelExchange(exId);
                      _loadExchanges();
                    },
                    child: const Text('Cancel Listing', style: TextStyle(color: Color(0xFFDC2626))),
                  ),
                ],
              );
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

  @override
  void dispose() {
    _pageCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final ex = widget.exchange;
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
    for (final it in items) {
      final u = (it['image_url'] ?? '').toString().trim();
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
          RedyonHeader(
            title: code,
            subtitle: 'Distributor ID: $distId',
            icon: Icons.sync_rounded,
            iconColor: const Color(0xFF1D4ED8),
            iconBgColor: const Color(0xFFEFF6FF),
          ),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.only(bottom: 24),
              children: [
                // Photos Carousel
                Container(
                  color: Colors.white,
                  padding: const EdgeInsets.only(bottom: 14),
                  child: Column(
                    children: [
                      SizedBox(
                        height: 260,
                        child: allPhotos.isEmpty
                            ? const Center(child: Icon(Icons.checkroom_rounded, size: 72, color: Color(0xFF1D4ED8)))
                            : Stack(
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

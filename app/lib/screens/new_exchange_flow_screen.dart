import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:provider/provider.dart';

import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';
import '../widgets/redyon_header.dart';
import 'exchange_stock_screen.dart';

class NewExchangeFlowScreen extends StatefulWidget {
  final Map<String, dynamic>? initialExchange;

  const NewExchangeFlowScreen({super.key, this.initialExchange});

  @override
  State<NewExchangeFlowScreen> createState() => _NewExchangeFlowScreenState();
}

class _NewExchangeFlowScreenState extends State<NewExchangeFlowScreen> {
  static const Color _primary = Color(0xFF1D4ED8);

  int _step = 0; // 0: Select Stock, 1: Edit Price & Media, 2: Summary, 3: Thank You
  final ImagePicker _picker = ImagePicker();
  final TextEditingController _searchCtrl = TextEditingController();
  final TextEditingController _wantedCtrl = TextEditingController();

  String _query = '';
  String _categoryFilter = 'all';
  String _sizeFilter = 'all';
  String _fabricFilter = 'all';
  String _styleFilter = 'all';
  final Map<int, int> _selectedQty = {};

  bool get _hasFilters =>
      _categoryFilter != 'all' ||
      _sizeFilter != 'all' ||
      _fabricFilter != 'all' ||
      _styleFilter != 'all';
  final Map<int, TextEditingController> _priceCtrls = {};
  final Map<int, TextEditingController> _descCtrls = {};
  final List<XFile> _photos = [];
  XFile? _video;
  bool _submitting = false;
  int? _editingExchangeId;
  String? _confirmedCode;

  @override
  void initState() {
    super.initState();
    final ex = widget.initialExchange;
    if (ex != null) {
      _editingExchangeId = (ex['id'] as num?)?.toInt();
      _wantedCtrl.text = (ex['wanted_item_note'] ?? '').toString();
      final rawItems = (ex['items'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
      if (rawItems.isNotEmpty) {
        for (final row in rawItems) {
          final cid = (row['clothing_item_id'] as num?)?.toInt();
          final qty = (row['quantity'] as num?)?.toInt() ?? 0;
          if (cid != null && qty > 0) {
            _selectedQty[cid] = qty;
            if (row['exchange_price'] != null) {
              _priceCtrls[cid] = TextEditingController(text: ((row['exchange_price'] as num).toDouble()).toStringAsFixed(0));
            }
            if ((row['description'] ?? '').toString().isNotEmpty) {
              _descCtrls[cid] = TextEditingController(text: row['description'].toString());
            }
          }
        }
      } else {
        final cid = (ex['clothing_item_id'] as num?)?.toInt();
        final qty = (ex['quantity'] as num?)?.toInt() ?? 0;
        if (cid != null && qty > 0) {
          _selectedQty[cid] = qty;
        }
      }
      _step = 1; // Open directly in Edit Products & Media when editing
    }
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) context.read<DistributorProvider>().refreshAll();
    });
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    _wantedCtrl.dispose();
    for (final c in _priceCtrls.values) {
      c.dispose();
    }
    for (final c in _descCtrls.values) {
      c.dispose();
    }
    super.dispose();
  }

  TextEditingController _priceControllerFor(ClothingItemModel item) {
    return _priceCtrls.putIfAbsent(
      item.id,
      () => TextEditingController(text: item.wholesalePrice.toStringAsFixed(0)),
    );
  }

  TextEditingController _descControllerFor(ClothingItemModel item) {
    return _descCtrls.putIfAbsent(
      item.id,
      () => TextEditingController(),
    );
  }

  double _customPriceFor(ClothingItemModel item) {
    final txt = _priceCtrls[item.id]?.text.trim() ?? '';
    return double.tryParse(txt) ?? item.wholesalePrice;
  }

  int get _totalPieces => _selectedQty.values.fold<int>(0, (sum, q) => sum + q);

  double _totalExchangeValue(List<DistributorStockModel> stocks) {
    double sum = 0;
    for (final s in stocks) {
      final q = _selectedQty[s.clothingItemId] ?? 0;
      if (q > 0) sum += q * _customPriceFor(s.item);
    }
    return sum;
  }

  Future<void> _pickPhotos() async {
    final picked = await _picker.pickMultiImage(imageQuality: 80);
    if (picked.isNotEmpty && mounted) {
      setState(() => _photos.addAll(picked));
    }
  }

  Future<void> _pickVideo() async {
    final picked = await _picker.pickVideo(source: ImageSource.gallery);
    if (picked != null && mounted) {
      setState(() => _video = picked);
    }
  }

  Future<void> _submitExchange(DistributorProvider provider, List<DistributorStockModel> stocks) async {
    final items = <Map<String, dynamic>>[];
    for (final s in stocks) {
      final q = _selectedQty[s.clothingItemId] ?? 0;
      if (q > 0) {
        items.add({
          'clothing_item_id': s.clothingItemId,
          'quantity': q,
          'exchange_price': _customPriceFor(s.item),
          'description': _descCtrls[s.clothingItemId]?.text.trim() ?? '',
        });
      }
    }
    if (items.isEmpty) return;

    setState(() => _submitting = true);
    try {
      final res = _editingExchangeId != null
          ? await provider.api.updateExchange(
              exchangeId: _editingExchangeId!,
              items: items,
              wantedItemNote: _wantedCtrl.text,
              photoPaths: _photos.map((p) => p.path).toList(),
              videoPath: _video?.path,
            )
          : await provider.api.createExchange(
              items: items,
              wantedItemNote: _wantedCtrl.text,
              photoPaths: _photos.map((p) => p.path).toList(),
              videoPath: _video?.path,
            );
      final data = res['data'] as Map<String, dynamic>?;
      final code = data?['exchange_code']?.toString() ?? 'EXG-${DateTime.now().millisecondsSinceEpoch}';
      if (!mounted) return;
      setState(() {
        _confirmedCode = code;
        _submitting = false;
        _step = 3;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() => _submitting = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString().replaceFirst('Exception: ', '')), backgroundColor: const Color(0xFFDC2626)),
      );
    }
  }

  void _openProductEditSheet(DistributorStockModel s) {
    final item = s.item;
    final priceCtrl = _priceControllerFor(item);
    final descCtrl = _descControllerFor(item);
    int qty = _selectedQty[item.id] ?? 1;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) => SafeArea(
          top: false,
          child: SingleChildScrollView(
            padding: EdgeInsets.fromLTRB(20, 16, 20, MediaQuery.of(ctx).viewInsets.bottom + 24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Edit ${item.name}',
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: priceCtrl,
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(
                    labelText: 'Exchange Price (₹)',
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    const Text('Quantity:', style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700)),
                    const Spacer(),
                    IconButton(
                      icon: const Icon(Icons.remove_circle_outline_rounded),
                      onPressed: qty > 1 ? () => setSheetState(() => qty--) : null,
                    ),
                    Text('$qty / ${s.quantity}', style: const TextStyle(fontWeight: FontWeight.w800)),
                    IconButton(
                      icon: const Icon(Icons.add_circle_outline_rounded, color: _primary),
                      onPressed: qty < s.quantity ? () => setSheetState(() => qty++) : null,
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: descCtrl,
                  maxLines: 3,
                  decoration: InputDecoration(
                    labelText: 'More Description / Condition Note',
                    hintText: 'Add size ratio, packaging, or exchange details...',
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () async {
                          await _pickPhotos();
                          setSheetState(() {});
                        },
                        icon: const Icon(Icons.photo_library_outlined, size: 18),
                        label: Text('Photos (${_photos.length})'),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () async {
                          await _pickVideo();
                          setSheetState(() {});
                        },
                        icon: const Icon(Icons.videocam_outlined, size: 18),
                        label: Text(_video == null ? 'Add Video' : 'Video Ready'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton(
                    onPressed: () {
                      setState(() => _selectedQty[item.id] = qty);
                      Navigator.of(ctx).pop();
                    },
                    style: FilledButton.styleFrom(
                      backgroundColor: _primary,
                      padding: const EdgeInsets.symmetric(vertical: 13),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                    child: const Text('Save Changes', style: TextStyle(fontWeight: FontWeight.w700)),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildStepBar() {
    const labels = ['Select Stock', 'Edit & Media', 'Summary', 'Confirm'];

    return Container(
      color: Colors.white,
      padding: const EdgeInsets.fromLTRB(12, 8, 12, 14),
      child: Row(
        children: [
          for (int i = 0; i < labels.length; i++) ...[
            Expanded(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Container(
                          height: 1.5,
                          color: i == 0
                              ? Colors.transparent
                              : i <= _step
                                  ? _primary
                                  : const Color(0xFFE2E8F0),
                        ),
                      ),
                      Container(
                        width: 26,
                        height: 26,
                        decoration: BoxDecoration(
                          color: i < _step
                              ? const Color(0xFF16A34A)
                              : i == _step
                                  ? _primary
                                  : const Color(0xFFE2E8F0),
                          shape: BoxShape.circle,
                        ),
                        alignment: Alignment.center,
                        child: i < _step
                            ? const Icon(Icons.check_rounded, color: Colors.white, size: 15)
                            : Text(
                                '${i + 1}',
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w800,
                                  color: i == _step ? Colors.white : const Color(0xFF94A3B8),
                                ),
                              ),
                      ),
                      Expanded(
                        child: Container(
                          height: 1.5,
                          color: i == labels.length - 1
                              ? Colors.transparent
                              : i < _step
                                  ? _primary
                                  : const Color(0xFFE2E8F0),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  Text(
                    labels[i],
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 10.5,
                      fontWeight: i == _step ? FontWeight.w700 : FontWeight.w500,
                      color: i == _step ? _primary : const Color(0xFF64748B),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final myStocks = provider.distributorStocks.where((s) => s.quantity > 0).toList();

    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          RedyonHeader(
            title: _step == 0
                ? 'New Exchange'
                : _step == 1
                    ? 'Edit Products & Media'
                    : _step == 2
                        ? 'Exchange Summary'
                        : 'Thank You',
            icon: Icons.sync_rounded,
            iconColor: _primary,
            iconBgColor: const Color(0xFFEFF6FF),
            onBack: () {
              if (_step == 1 || _step == 2) {
                setState(() => _step -= 1);
              } else {
                Navigator.of(context).pop();
              }
            },
          ),
          _buildStepBar(),
          Expanded(
            child: _step == 0
                ? _buildSelectStep(myStocks)
                : _step == 1
                    ? _buildEditStep(myStocks)
                    : _step == 2
                        ? _buildSummaryStep(myStocks)
                        : _buildThankYouStep(myStocks),
          ),
        ],
      ),
      bottomNavigationBar: _step == 3 ? null : _buildBottomBar(provider, myStocks),
    );
  }

  void _openStockFilterSheet(List<DistributorStockModel> myStocks) {
    final categories = myStocks.map((s) => s.item.category).where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
    final sizes = myStocks.map((s) => s.item.size).where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
    final fabrics = myStocks.map((s) => s.item.fabric ?? '').where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
    final styles = myStocks.map((s) => s.item.style ?? '').where((e) => e.trim().isNotEmpty).toSet().toList()..sort();

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          Widget buildChipSection(String title, List<String> options, String current, ValueChanged<String> onPick) {
            if (options.isEmpty) return const SizedBox.shrink();
            return Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.7),
                ),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    ChoiceChip(
                      label: const Text('All'),
                      selected: current == 'all',
                      onSelected: (_) {
                        setState(() => onPick('all'));
                        setSheetState(() {});
                      },
                    ),
                    for (final opt in options)
                      ChoiceChip(
                        label: Text(opt),
                        selected: current == opt,
                        onSelected: (_) {
                          setState(() => onPick(opt));
                          setSheetState(() {});
                        },
                      ),
                  ],
                ),
                const SizedBox(height: 14),
              ],
            );
          }

          return Container(
            constraints: BoxConstraints(maxHeight: MediaQuery.of(ctx).size.height * 0.75),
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
                      margin: const EdgeInsets.only(top: 12, bottom: 6),
                      decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(2)),
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.fromLTRB(20, 6, 12, 12),
                    decoration: const BoxDecoration(border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0)))),
                    child: Row(
                      children: [
                        const Icon(Icons.filter_alt_rounded, color: _primary, size: 21),
                        const SizedBox(width: 8),
                        const Text('Filter Exchange Stock', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
                        const Spacer(),
                        IconButton(
                          icon: const Icon(Icons.close_rounded, color: Color(0xFF64748B)),
                          onPressed: () => Navigator.of(ctx).pop(),
                        ),
                      ],
                    ),
                  ),
                  Flexible(
                    child: ListView(
                      shrinkWrap: true,
                      padding: const EdgeInsets.fromLTRB(20, 14, 20, 10),
                      children: [
                        buildChipSection('CATEGORY', categories, _categoryFilter, (v) => _categoryFilter = v),
                        buildChipSection('SIZE RATIO', sizes, _sizeFilter, (v) => _sizeFilter = v),
                        buildChipSection('FABRIC', fabrics, _fabricFilter, (v) => _fabricFilter = v),
                        buildChipSection('STYLE', styles, _styleFilter, (v) => _styleFilter = v),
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
                                _categoryFilter = 'all';
                                _sizeFilter = 'all';
                                _fabricFilter = 'all';
                                _styleFilter = 'all';
                              });
                              Navigator.of(ctx).pop();
                            },
                            child: const Text('Reset', style: TextStyle(fontWeight: FontWeight.w600)),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: FilledButton(
                            onPressed: () => Navigator.of(ctx).pop(),
                            style: FilledButton.styleFrom(backgroundColor: _primary),
                            child: const Text('Apply Filter', style: TextStyle(fontWeight: FontWeight.w700)),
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

  Widget _buildSelectStep(List<DistributorStockModel> myStocks) {
    final q = _query.trim().toLowerCase();
    final filtered = myStocks.where((s) {
      if (_categoryFilter != 'all' && s.item.category != _categoryFilter) return false;
      if (_sizeFilter != 'all' && s.item.size != _sizeFilter) return false;
      if (_fabricFilter != 'all' && (s.item.fabric ?? '').trim() != _fabricFilter) return false;
      if (_styleFilter != 'all' && (s.item.style ?? '').trim() != _styleFilter) return false;
      if (q.isEmpty) return true;
      return s.item.name.toLowerCase().contains(q) ||
          s.item.sku.toLowerCase().contains(q) ||
          s.item.category.toLowerCase().contains(q) ||
          (s.item.fabric ?? '').toLowerCase().contains(q);
    }).toList();

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(14, 10, 14, 10),
          child: Container(
            height: 44,
            decoration: BoxDecoration(
              color: Colors.white,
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
                    onChanged: (v) => setState(() => _query = v),
                    style: const TextStyle(fontSize: 13.5, color: Color(0xFF1E293B)),
                    decoration: InputDecoration(
                      hintText: 'Search your stock products...',
                      hintStyle: const TextStyle(fontSize: 13, color: Color(0xFF94A3B8)),
                      border: InputBorder.none,
                      isDense: true,
                      suffixIcon: _query.isNotEmpty
                          ? IconButton(
                              icon: const Icon(Icons.clear_rounded, size: 17, color: Color(0xFF94A3B8)),
                              onPressed: () {
                                _searchCtrl.clear();
                                setState(() => _query = '');
                              },
                            )
                          : null,
                    ),
                  ),
                ),
                Container(height: 22, width: 1, color: const Color(0xFFE2E8F0)),
                IconButton(
                  tooltip: 'Filter Stock',
                  onPressed: () => _openStockFilterSheet(myStocks),
                  icon: Icon(
                    Icons.filter_alt_rounded,
                    size: 20,
                    color: _hasFilters ? _primary : const Color(0xFF475569),
                  ),
                ),
              ],
            ),
          ),
        ),
        Expanded(
          child: filtered.isEmpty
              ? const Center(child: Text('No stock available in your inventory.', style: TextStyle(color: Color(0xFF64748B))))
              : GridView.builder(
                  padding: const EdgeInsets.fromLTRB(14, 2, 14, 18),
                  gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                    crossAxisCount: 2,
                    crossAxisSpacing: 10,
                    mainAxisSpacing: 10,
                    childAspectRatio: 0.68,
                  ),
                  itemCount: filtered.length,
                  itemBuilder: (_, idx) {
                    final s = filtered[idx];
                    final selQty = _selectedQty[s.clothingItemId] ?? 0;
                    final step = s.item.minQty > 0 ? s.item.minQty : 1;

                    return Container(
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(
                          color: selQty > 0 ? _primary : const Color(0xFFE2E8F0),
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
                                  decoration: BoxDecoration(color: const Color(0xFFF8FAFC), borderRadius: BorderRadius.circular(10)),
                                  clipBehavior: Clip.antiAlias,
                                  child: (s.item.imageUrl ?? '').isNotEmpty
                                      ? Image.network(s.item.imageUrl!, fit: BoxFit.cover)
                                      : const Center(child: Icon(Icons.checkroom_rounded, size: 38, color: _primary)),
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
                                    child: Text('Stock: ${s.quantity}', style: const TextStyle(fontSize: 9.5, fontWeight: FontWeight.w800, color: Color(0xFF059669))),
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
                                Text(s.item.name, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                                Text('₹${s.item.wholesalePrice.toStringAsFixed(0)} • ${s.item.size}', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: _primary)),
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
                                                      _selectedQty.remove(s.clothingItemId);
                                                    } else {
                                                      _selectedQty[s.clothingItemId] = next;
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
                                              ? () => setState(() {
                                                    _priceControllerFor(s.item);
                                                    _selectedQty[s.clothingItemId] = selQty + step;
                                                  })
                                              : null,
                                          child: const Center(child: Icon(Icons.add_rounded, size: 16, color: _primary)),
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
        ),
      ],
    );
  }

  Widget _buildEditStep(List<DistributorStockModel> myStocks) {
    final selected = myStocks.where((s) => (_selectedQty[s.clothingItemId] ?? 0) > 0).toList();

    return ListView(
      padding: const EdgeInsets.all(14),
      children: [
        const Text('EDIT EXCHANGE PRICE, DESCRIPTION & QUANTITY', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.5)),
        const SizedBox(height: 8),
        ...selected.map((s) {
          final qty = _selectedQty[s.clothingItemId] ?? 0;
          final priceCtrl = _priceControllerFor(s.item);
          final descCtrl = _descControllerFor(s.item);
          return Container(
            margin: const EdgeInsets.only(bottom: 10),
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(13),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Column(
              children: [
                Row(
                  children: [
                    ClipRRect(
                      borderRadius: BorderRadius.circular(8),
                      child: Container(
                        width: 50,
                        height: 50,
                        color: const Color(0xFFF1F5F9),
                        child: (s.item.imageUrl ?? '').isNotEmpty
                            ? Image.network(s.item.imageUrl!, fit: BoxFit.cover)
                            : const Icon(Icons.checkroom_rounded, color: _primary),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(s.item.name, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700)),
                          Text('${s.item.sku} • Max ${s.quantity} pcs', style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
                        ],
                      ),
                    ),
                    IconButton(
                      tooltip: 'Edit Details & Media',
                      icon: const Icon(Icons.edit_outlined, color: _primary),
                      onPressed: () => _openProductEditSheet(s),
                    ),
                    IconButton(
                      tooltip: 'Remove',
                      icon: const Icon(Icons.delete_outline_rounded, color: Color(0xFFDC2626)),
                      onPressed: () {
                        setState(() {
                          _selectedQty.remove(s.clothingItemId);
                          if (_selectedQty.isEmpty) _step = 0;
                        });
                      },
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: priceCtrl,
                        keyboardType: TextInputType.number,
                        onChanged: (_) => setState(() {}),
                        decoration: InputDecoration(
                          labelText: 'Exchange Price (₹)',
                          isDense: true,
                          border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Container(
                      decoration: BoxDecoration(
                        color: const Color(0xFFF8FAFC),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                      ),
                      child: Row(
                        children: [
                          IconButton(
                            icon: const Icon(Icons.remove_rounded, size: 18),
                            onPressed: qty > 1 ? () => setState(() => _selectedQty[s.clothingItemId] = qty - 1) : null,
                          ),
                          Text('$qty', style: const TextStyle(fontWeight: FontWeight.w800)),
                          IconButton(
                            icon: const Icon(Icons.add_rounded, size: 18, color: _primary),
                            onPressed: qty < s.quantity ? () => setState(() => _selectedQty[s.clothingItemId] = qty + 1) : null,
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: descCtrl,
                  maxLines: 2,
                  decoration: InputDecoration(
                    labelText: 'More Description (Optional)',
                    hintText: 'Add details for this product...',
                    isDense: true,
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ],
            ),
          );
        }),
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
      ],
    );
  }

  Widget _buildSummaryStep(List<DistributorStockModel> myStocks) {
    final selected = myStocks.where((s) => (_selectedQty[s.clothingItemId] ?? 0) > 0).toList();
    final totalVal = _totalExchangeValue(myStocks);

    return ListView(
      padding: const EdgeInsets.all(14),
      children: [
        ...selected.map((s) {
          final qty = _selectedQty[s.clothingItemId] ?? 0;
          final price = _customPriceFor(s.item);
          final desc = _descCtrls[s.clothingItemId]?.text.trim() ?? '';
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
                        width: 52,
                        height: 52,
                        color: const Color(0xFFF1F5F9),
                        child: (s.item.imageUrl ?? '').isNotEmpty
                            ? Image.network(s.item.imageUrl!, fit: BoxFit.cover)
                            : const Icon(Icons.checkroom_rounded, color: _primary),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(s.item.name, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700)),
                          Text('$qty pcs × ₹${price.toStringAsFixed(0)}', style: const TextStyle(fontSize: 12, color: _primary, fontWeight: FontWeight.w700)),
                        ],
                      ),
                    ),
                    Text('₹${(qty * price).toStringAsFixed(0)}', style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                  ],
                ),
                if (desc.isNotEmpty) ...[
                  const SizedBox(height: 4),
                  Text(desc, style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
                ],
              ],
            ),
          );
        }),
        if (_photos.isNotEmpty) ...[
          const SizedBox(height: 4),
          SizedBox(
            height: 66,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              itemCount: _photos.length,
              separatorBuilder: (_, _) => const SizedBox(width: 8),
              itemBuilder: (_, idx) => ClipRRect(
                borderRadius: BorderRadius.circular(10),
                child: Image.file(File(_photos[idx].path), width: 66, height: 66, fit: BoxFit.cover),
              ),
            ),
          ),
          const SizedBox(height: 10),
        ],
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(13),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          child: Column(
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('Total Pieces', style: TextStyle(color: Color(0xFF64748B))),
                  Text('$_totalPieces pcs', style: const TextStyle(fontWeight: FontWeight.w800)),
                ],
              ),
              const SizedBox(height: 6),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('Media Attached', style: TextStyle(color: Color(0xFF64748B))),
                  Text('${_photos.length} Photo(s) • ${_video != null ? '1 Video' : 'No Video'}', style: const TextStyle(fontWeight: FontWeight.w700)),
                ],
              ),
              const Divider(height: 18),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('Exchange Value', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                  Text('₹${totalVal.toStringAsFixed(0)}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: _primary)),
                ],
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildThankYouStep(List<DistributorStockModel> myStocks) {
    final code = _confirmedCode ?? '';
    final totalVal = _totalExchangeValue(myStocks);

    return Center(
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: TweenAnimationBuilder<double>(
          tween: Tween(begin: 0.0, end: 1.0),
          duration: const Duration(milliseconds: 550),
          curve: Curves.easeOutBack,
          builder: (context, anim, child) {
            return Opacity(
              opacity: anim.clamp(0.0, 1.0),
              child: Transform.translate(
                offset: Offset(0, 18 * (1 - anim)),
                child: child,
              ),
            );
          },
          child: Container(
            padding: const EdgeInsets.all(22),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(20),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TweenAnimationBuilder<double>(
                  tween: Tween(begin: 0.4, end: 1.0),
                  duration: const Duration(milliseconds: 650),
                  curve: Curves.elasticOut,
                  builder: (_, scale, child) => Transform.scale(scale: scale, child: child),
                  child: Container(
                    width: 68,
                    height: 68,
                    decoration: BoxDecoration(
                      color: const Color(0xFFDCFCE7),
                      shape: BoxShape.circle,
                      border: Border.all(color: const Color(0xFFBBF7D0), width: 4),
                    ),
                    child: Center(
                      child: Container(
                        width: 46,
                        height: 46,
                        decoration: const BoxDecoration(color: Color(0xFF16A34A), shape: BoxShape.circle),
                        child: const Icon(Icons.check_rounded, size: 28, color: Colors.white),
                      ),
                    ),
                  ),
                ),
              const SizedBox(height: 14),
              const Text('Thank You for Exchange!', style: TextStyle(fontSize: 19, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
              const SizedBox(height: 4),
              const Text('Submitted for Admin approval. Once approved, it will be visible to other distributors.', textAlign: TextAlign.center, style: TextStyle(fontSize: 12.5, color: Color(0xFF64748B))),
              const SizedBox(height: 14),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                decoration: BoxDecoration(color: const Color(0xFFF8FAFC), borderRadius: BorderRadius.circular(12), border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Row(
                  children: [
                    const Icon(Icons.sync_rounded, color: _primary, size: 18),
                    const SizedBox(width: 8),
                    Expanded(child: Text(code, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800))),
                    IconButton(
                      icon: const Icon(Icons.copy_rounded, size: 18, color: _primary),
                      onPressed: () {
                        Clipboard.setData(ClipboardData(text: code));
                        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Exchange code copied!')));
                      },
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              Text('$_totalPieces pcs • ₹${totalVal.toStringAsFixed(0)}', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: _primary)),
              const SizedBox(height: 18),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      onPressed: () {
                        setState(() {
                          _selectedQty.clear();
                          _photos.clear();
                          _video = null;
                          _wantedCtrl.clear();
                          _confirmedCode = null;
                          _step = 0;
                        });
                      },
                      child: const Text('New Exchange'),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: FilledButton(
                      onPressed: () {
                        Navigator.of(context).pushReplacement(
                          MaterialPageRoute(builder: (_) => const ExchangeStockScreen(initialTabIndex: 1)),
                        );
                      },
                      style: FilledButton.styleFrom(backgroundColor: _primary),
                      child: const Text('My Exchanges'),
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

  Widget _buildBottomBar(DistributorProvider provider, List<DistributorStockModel> myStocks) {
    return SafeArea(
      top: false,
      child: Container(
        padding: const EdgeInsets.fromLTRB(16, 10, 16, 14),
        decoration: const BoxDecoration(color: Colors.white, border: Border(top: BorderSide(color: Color(0xFFE2E8F0)))),
        child: _step == 0
            ? SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: _totalPieces > 0 ? () => setState(() => _step = 1) : null,
                  style: FilledButton.styleFrom(
                    backgroundColor: _primary,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  child: Text(
                    _totalPieces > 0
                        ? 'NEXT ($_totalPieces pcs • ₹${_totalExchangeValue(myStocks).toStringAsFixed(0)})'
                        : 'SELECT ITEMS TO CONTINUE',
                    style: const TextStyle(fontWeight: FontWeight.w800),
                  ),
                ),
              )
            : _step == 1
                ? SizedBox(
                    width: double.infinity,
                    child: FilledButton(
                      onPressed: () => setState(() => _step = 2),
                      style: FilledButton.styleFrom(
                        backgroundColor: _primary,
                        padding: const EdgeInsets.symmetric(vertical: 14),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      child: const Text('NEXT • REVIEW SUMMARY', style: TextStyle(fontWeight: FontWeight.w800)),
                    ),
                  )
                : SizedBox(
                    width: double.infinity,
                    child: FilledButton(
                      onPressed: _submitting ? null : () => _submitExchange(provider, myStocks),
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFF16A34A),
                        padding: const EdgeInsets.symmetric(vertical: 14),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      child: _submitting
                          ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                          : Text(_editingExchangeId != null ? 'UPDATE EXCHANGE' : 'CONFIRM EXCHANGE', style: const TextStyle(fontWeight: FontWeight.w800)),
                    ),
                  ),
      ),
    );
  }
}

import 'dart:io';
import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:provider/provider.dart';

import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';
import '../widgets/redyon_sub_header.dart';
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
  final Map<int, int> _previewColorIndex = {};
  final Map<int, Map<String, Map<String, int>>> _selectedComboSizePcs = {};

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
          RedyonSubHeader(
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
                  icon: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        Icons.tune_rounded,
                        size: 20,
                        color: _hasFilters ? const Color(0xFF0052CC) : const Color(0xFF475569),
                      ),
                      if (_hasFilters) ...[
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
          child: filtered.isEmpty
              ? const Center(child: Text('No stock available in your inventory.', style: TextStyle(color: Color(0xFF64748B))))
              : GridView.builder(
                  padding: const EdgeInsets.fromLTRB(14, 2, 14, 18),
                  gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                    crossAxisCount: 2,
                    crossAxisSpacing: 10,
                    mainAxisSpacing: 10,
                    childAspectRatio: 0.54,
                  ),
                  itemCount: filtered.length,
                  itemBuilder: (_, idx) {
                    final s = filtered[idx];
                    final selQty = _selectedQty[s.clothingItemId] ?? 0;
                    const int step = 1;
                    final bd = _effectiveBreakdown(s);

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
                                  child: Builder(
                                    builder: (_) {
                                      final pIdx = _previewColorIndex[s.clothingItemId];
                                      String selectedUrl = (s.item.imageUrl ?? '').trim();
                                      if (pIdx != null && pIdx >= 0) {
                                        if (pIdx < bd.length && (bd[pIdx]['image_url'] ?? '').toString().trim().isNotEmpty) {
                                          selectedUrl = bd[pIdx]['image_url'].toString().trim();
                                        } else if (pIdx < s.item.colorVariants.length &&
                                            (s.item.colorVariants[pIdx].imageUrl ?? '').trim().isNotEmpty) {
                                          selectedUrl = s.item.colorVariants[pIdx].imageUrl!.trim();
                                        }
                                      }
                                      return selectedUrl.isNotEmpty
                                          ? Image.network(selectedUrl, fit: BoxFit.cover)
                                          : const Center(child: Icon(Icons.checkroom_rounded, size: 38, color: _primary));
                                    },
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
                                Builder(
                                  builder: (_) {
                                    final dotColors = <Color>[];
                                    if (bd.isNotEmpty) {
                                      for (final entry in bd) {
                                        final raw = (entry['code'] ?? '').toString().trim().replaceFirst('#', '');
                                        Color c = const Color(0xFF64748B);
                                        if (raw.length == 6) {
                                          final val = int.tryParse('FF$raw', radix: 16);
                                          if (val != null) c = Color(val);
                                        }
                                        dotColors.add(c);
                                      }
                                    } else {
                                      for (final v in s.item.colorVariants) {
                                        dotColors.add(
                                          v.swatchColorValue != null ? Color(v.swatchColorValue!) : const Color(0xFF64748B),
                                        );
                                      }
                                    }
                                    if (dotColors.isEmpty) return const SizedBox.shrink();
                                    return Padding(
                                      padding: const EdgeInsets.only(top: 4),
                                      child: Wrap(
                                        spacing: 4,
                                        runSpacing: 4,
                                        children: [
                                          for (int cIdx = 0; cIdx < math.min(8, dotColors.length); cIdx++)
                                            GestureDetector(
                                              onTap: () => setState(() => _previewColorIndex[s.clothingItemId] = cIdx),
                                              child: Container(
                                                padding: const EdgeInsets.all(1.8),
                                                decoration: BoxDecoration(
                                                  shape: BoxShape.circle,
                                                  border: Border.all(
                                                    color: (_previewColorIndex[s.clothingItemId] ?? 0) == cIdx
                                                        ? const Color(0xFF0F172A)
                                                        : const Color(0xFFE2E8F0),
                                                    width: (_previewColorIndex[s.clothingItemId] ?? 0) == cIdx ? 1.6 : 0.8,
                                                  ),
                                                ),
                                                child: Container(
                                                  width: 11,
                                                  height: 11,
                                                  decoration: BoxDecoration(
                                                    color: dotColors[cIdx],
                                                    shape: BoxShape.circle,
                                                  ),
                                                ),
                                              ),
                                            ),
                                        ],
                                      ),
                                    );
                                  },
                                ),
                                const SizedBox(height: 4),
                                Text('₹${s.item.wholesalePrice.toStringAsFixed(0)}/pc', style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: _primary)),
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
                                              ? () {
                                                  if (bd.isNotEmpty) {
                                                    _openPurchasedStockDrawer(s);
                                                    return;
                                                  }
                                                  setState(() {
                                                    final next = selQty - step;
                                                    if (next <= 0) {
                                                      _selectedQty.remove(s.clothingItemId);
                                                    } else {
                                                      _selectedQty[s.clothingItemId] = next;
                                                    }
                                                  });
                                                }
                                              : null,
                                          child: const Center(child: Icon(Icons.remove_rounded, size: 16, color: Color(0xFF64748B))),
                                        ),
                                      ),
                                      Expanded(
                                        child: InkWell(
                                          onTap: bd.isNotEmpty ? () => _openPurchasedStockDrawer(s) : null,
                                          child: Center(
                                            child: Text('$selQty', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800)),
                                          ),
                                        ),
                                      ),
                                      Expanded(
                                        child: InkWell(
                                          onTap: () {
                                            if (bd.isNotEmpty) {
                                              _openPurchasedStockDrawer(s);
                                              return;
                                            }
                                            if (selQty + step > s.quantity) {
                                              ScaffoldMessenger.of(context).showSnackBar(
                                                SnackBar(content: Text('Only ${s.quantity} pcs available in stock.')),
                                              );
                                              return;
                                            }
                                            setState(() {
                                              _priceControllerFor(s.item);
                                              _selectedQty[s.clothingItemId] = selQty + step;
                                            });
                                          },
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

  List<Map<String, dynamic>> _effectiveBreakdown(DistributorStockModel stock) {
    if (stock.stockBreakdown.isNotEmpty) return stock.stockBreakdown;
    if (stock.quantity <= 0) return const [];
    final item = stock.item;
    final variants = item.colorVariants.isNotEmpty
        ? item.colorVariants
            .map((v) => <String, dynamic>{'name': v.name, 'code': v.code, 'image_url': v.imageUrl})
            .toList()
        : item.colors
            .map((c) => <String, dynamic>{'name': c, 'code': '', 'image_url': null})
            .toList();
    if (variants.isEmpty && item.sizeRatios.isEmpty && item.size.trim().isEmpty) {
      return const [];
    }
    final targetColors = variants.isNotEmpty
        ? variants
        : <Map<String, dynamic>>[
            {'name': 'Default', 'code': '', 'image_url': null},
          ];
    final sizeTokens = <String>[];
    final rawRatios = item.sizeRatios.isNotEmpty ? item.sizeRatios : [item.size];
    for (final sr in rawRatios) {
      for (final tok in sr.split(RegExp(r'[\s,|]+'))) {
        final t = tok.trim();
        if (t.isNotEmpty && !sizeTokens.contains(t)) sizeTokens.add(t);
      }
    }
    if (sizeTokens.isEmpty) sizeTokens.add('Free Size');

    final result = <Map<String, dynamic>>[];
    final cCount = targetColors.length;
    final sCount = sizeTokens.length;
    for (int ci = 0; ci < cCount; ci++) {
      final v = targetColors[ci];
      final cShare = (stock.quantity ~/ cCount) + (ci < (stock.quantity % cCount) ? 1 : 0);
      if (cShare <= 0) continue;
      final sizes = <String, int>{};
      for (int si = 0; si < sCount; si++) {
        final sShare = (cShare ~/ sCount) + (si < (cShare % sCount) ? 1 : 0);
        if (sShare > 0) sizes[sizeTokens[si]] = sShare;
      }
      result.add({
        'color': (v['name'] ?? 'Default').toString(),
        'code': (v['code'] ?? '').toString(),
        'image_url': v['image_url'],
        'sizes': sizes,
      });
    }
    return result;
  }

  void _openPurchasedStockDrawer(DistributorStockModel stock) {
    final item = stock.item;
    final breakdown = _effectiveBreakdown(stock);
    final unitPrice = item.wholesalePrice;
    final expandedByColor = <String, Map<String, int>>{};
    final draft = <String, Map<String, int>>{};
    final prev = _selectedComboSizePcs[item.id] ?? {};

    for (final entry in breakdown) {
      final keyName = (entry['color'] ?? entry['combo'] ?? 'Default').toString();
      final rawSizes = entry['sizes'] as Map? ?? {};
      final expanded = <String, int>{};
      for (final szEntry in rawSizes.entries) {
        final rawKey = szEntry.key.toString().trim();
        final pcs = (szEntry.value as num?)?.toInt() ?? 0;
        if (pcs <= 0 || rawKey.isEmpty) continue;
        final tokens = rawKey
            .split(RegExp(r'[\s,|]+'))
            .map((t) => t.trim())
            .where((t) => t.isNotEmpty)
            .toList();
        if (tokens.length <= 1) {
          expanded[rawKey] = (expanded[rawKey] ?? 0) + pcs;
        } else {
          final base = pcs ~/ tokens.length;
          final rem = pcs % tokens.length;
          for (int ti = 0; ti < tokens.length; ti++) {
            final share = base + (ti < rem ? 1 : 0);
            if (share > 0) {
              expanded[tokens[ti]] = (expanded[tokens[ti]] ?? 0) + share;
            }
          }
        }
      }
      expandedByColor[keyName] = expanded;
      final map = <String, int>{};
      for (final szKey in expanded.keys) {
        map[szKey] = prev[keyName]?[szKey] ?? 0;
      }
      draft[keyName] = map;
    }

    String? activeKey;

    showGeneralDialog<void>(
      context: context,
      barrierDismissible: true,
      barrierLabel: 'Close Exchange Stock Drawer',
      barrierColor: Colors.black.withValues(alpha: 0.45),
      transitionDuration: const Duration(milliseconds: 260),
      pageBuilder: (dialogCtx, _, _) {
        return Align(
          alignment: Alignment.centerRight,
          child: Material(
            color: Colors.white,
            borderRadius: const BorderRadius.horizontal(left: Radius.circular(20)),
            child: SizedBox(
              width: math.min(MediaQuery.of(context).size.width * 0.86, 350),
              height: double.infinity,
              child: SafeArea(
                child: StatefulBuilder(
                  builder: (ctx, setDrawerState) {
                    int totalPcs = 0;
                    draft.forEach((_, sizesMap) {
                      for (final v in sizesMap.values) {
                        totalPcs += v;
                      }
                    });
                    final totalAmount = totalPcs * unitPrice;

                    return Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Container(
                          padding: const EdgeInsets.fromLTRB(16, 14, 10, 12),
                          decoration: const BoxDecoration(
                            border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0))),
                          ),
                          child: Row(
                            children: [
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      item.name,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                                    ),
                                    const SizedBox(height: 2),
                                    Text(
                                      '₹${unitPrice.toStringAsFixed(0)}/pc • Max Stock: ${stock.quantity} pcs',
                                      style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                                    ),
                                  ],
                                ),
                              ),
                              IconButton(
                                onPressed: () => Navigator.of(dialogCtx).pop(),
                                icon: const Icon(Icons.close_rounded, color: Color(0xFF64748B)),
                              ),
                            ],
                          ),
                        ),
                        Expanded(
                          child: ListView.separated(
                            padding: const EdgeInsets.all(14),
                            itemCount: breakdown.length,
                            separatorBuilder: (_, _) => const SizedBox(height: 10),
                            itemBuilder: (_, idx) {
                              final entry = breakdown[idx];
                              final keyName = (entry['color'] ?? entry['combo'] ?? 'Default').toString();
                              final hexCode = (entry['code'] ?? '').toString().trim().replaceFirst('#', '');
                              Color? dotColor;
                              if (hexCode.length == 6) {
                                final parsed = int.tryParse('FF$hexCode', radix: 16);
                                if (parsed != null) dotColor = Color(parsed);
                              }
                              final thumbUrl = (entry['image_url'] ?? item.imageUrl ?? '').toString().trim();
                              final sizesMap = expandedByColor[keyName] ?? {};
                              int colorAvail = 0;
                              for (final v in sizesMap.values) {
                                colorAvail += v;
                              }
                              final selectedMap = draft[keyName] ?? {};
                              int colorSelected = 0;
                              for (final v in selectedMap.values) {
                                colorSelected += v;
                              }
                              final isOpen = activeKey == keyName;

                              return Container(
                                decoration: BoxDecoration(
                                  color: colorSelected > 0 ? const Color(0xFFEFF6FF) : const Color(0xFFF8FAFC),
                                  borderRadius: BorderRadius.circular(14),
                                  border: Border.all(
                                    color: colorSelected > 0 ? const Color(0xFF93C5FD) : const Color(0xFFE2E8F0),
                                  ),
                                ),
                                child: Column(
                                  children: [
                                    InkWell(
                                      borderRadius: BorderRadius.circular(14),
                                      onTap: () => setDrawerState(() {
                                        activeKey = isOpen ? null : keyName;
                                      }),
                                      child: Padding(
                                        padding: const EdgeInsets.all(10),
                                        child: Row(
                                          children: [
                                            ClipRRect(
                                              borderRadius: BorderRadius.circular(8),
                                              child: Container(
                                                width: 40,
                                                height: 40,
                                                color: Colors.white,
                                                child: thumbUrl.isNotEmpty
                                                    ? Image.network(thumbUrl, fit: BoxFit.cover)
                                                    : const Icon(Icons.checkroom_rounded, size: 18, color: _primary),
                                              ),
                                            ),
                                            const SizedBox(width: 10),
                                            Expanded(
                                              child: Column(
                                                crossAxisAlignment: CrossAxisAlignment.start,
                                                children: [
                                                  Row(
                                                    children: [
                                                      if (dotColor != null) ...[
                                                        Container(
                                                          width: 12,
                                                          height: 12,
                                                          decoration: BoxDecoration(
                                                            color: dotColor,
                                                            shape: BoxShape.circle,
                                                            border: Border.all(color: const Color(0xFFCBD5E1)),
                                                          ),
                                                        ),
                                                        const SizedBox(width: 6),
                                                      ],
                                                      Expanded(
                                                        child: Text(
                                                          keyName,
                                                          maxLines: 1,
                                                          overflow: TextOverflow.ellipsis,
                                                          style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                                                        ),
                                                      ),
                                                    ],
                                                  ),
                                                  const SizedBox(height: 2),
                                                  Text(
                                                    colorSelected > 0
                                                        ? '$colorSelected pcs selected • Available: $colorAvail pcs'
                                                        : 'Available Stock: $colorAvail pcs',
                                                    style: TextStyle(
                                                      fontSize: 11,
                                                      fontWeight: colorSelected > 0 ? FontWeight.w700 : FontWeight.w500,
                                                      color: colorSelected > 0 ? _primary : const Color(0xFF64748B),
                                                    ),
                                                  ),
                                                ],
                                              ),
                                            ),
                                            Icon(
                                              isOpen ? Icons.keyboard_arrow_up_rounded : Icons.keyboard_arrow_down_rounded,
                                              color: const Color(0xFF64748B),
                                            ),
                                          ],
                                        ),
                                      ),
                                    ),
                                    if (isOpen) ...[
                                      const Divider(height: 1, color: Color(0xFFE2E8F0)),
                                      Padding(
                                        padding: const EdgeInsets.fromLTRB(10, 8, 10, 10),
                                        child: Column(
                                          children: sizesMap.entries.map((sz) {
                                            final szName = sz.key;
                                            final maxPcs = sz.value;
                                            final cur = selectedMap[szName] ?? 0;

                                            return Container(
                                              margin: const EdgeInsets.only(bottom: 6),
                                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
                                              decoration: BoxDecoration(
                                                color: Colors.white,
                                                borderRadius: BorderRadius.circular(10),
                                                border: Border.all(color: const Color(0xFFE2E8F0)),
                                              ),
                                              child: Row(
                                                children: [
                                                  Expanded(
                                                    child: Column(
                                                      crossAxisAlignment: CrossAxisAlignment.start,
                                                      children: [
                                                        Text(szName, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                                                        Text('Available: $maxPcs pcs', style: const TextStyle(fontSize: 10.5, color: Color(0xFF64748B))),
                                                      ],
                                                    ),
                                                  ),
                                                  Container(
                                                    height: 30,
                                                    decoration: BoxDecoration(
                                                      color: const Color(0xFFF8FAFC),
                                                      borderRadius: BorderRadius.circular(8),
                                                      border: Border.all(color: const Color(0xFFE2E8F0)),
                                                    ),
                                                    child: Row(
                                                      children: [
                                                        InkWell(
                                                          onTap: cur > 0
                                                              ? () => setDrawerState(() => draft[keyName]![szName] = cur - 1)
                                                              : null,
                                                          child: const Padding(
                                                            padding: EdgeInsets.symmetric(horizontal: 9),
                                                            child: Icon(Icons.remove_rounded, size: 15),
                                                          ),
                                                        ),
                                                        Text('$cur', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800)),
                                                        InkWell(
                                                          onTap: (cur < maxPcs && totalPcs < stock.quantity)
                                                              ? () => setDrawerState(() => draft[keyName]![szName] = cur + 1)
                                                              : () {
                                                                  ScaffoldMessenger.of(context).showSnackBar(
                                                                    SnackBar(content: Text('Max $maxPcs pcs available for $szName ($keyName).')),
                                                                  );
                                                                },
                                                          child: const Padding(
                                                            padding: EdgeInsets.symmetric(horizontal: 9),
                                                            child: Icon(Icons.add_rounded, size: 15, color: _primary),
                                                          ),
                                                        ),
                                                      ],
                                                    ),
                                                  ),
                                                ],
                                              ),
                                            );
                                          }).toList(),
                                        ),
                                      ),
                                    ],
                                  ],
                                ),
                              );
                            },
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
                          decoration: const BoxDecoration(
                            color: Colors.white,
                            border: Border(top: BorderSide(color: Color(0xFFE2E8F0))),
                          ),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  Text('$totalPcs pcs selected', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                                  Text('₹${totalAmount.toStringAsFixed(0)}', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _primary)),
                                ],
                              ),
                              const SizedBox(height: 10),
                              SizedBox(
                                width: double.infinity,
                                child: FilledButton(
                                  onPressed: () {
                                    setState(() {
                                      _priceControllerFor(item);
                                      final clean = <String, Map<String, int>>{};
                                      draft.forEach((cKey, szMap) {
                                        final sub = <String, int>{};
                                        szMap.forEach((sKey, val) {
                                          if (val > 0) sub[sKey] = val;
                                        });
                                        if (sub.isNotEmpty) clean[cKey] = sub;
                                      });
                                      if (clean.isEmpty) {
                                        _selectedComboSizePcs.remove(item.id);
                                      } else {
                                        _selectedComboSizePcs[item.id] = clean;
                                      }
                                      if (totalPcs <= 0) {
                                        _selectedQty.remove(item.id);
                                      } else {
                                        _selectedQty[item.id] = totalPcs;
                                      }
                                    });
                                    Navigator.of(dialogCtx).pop();
                                  },
                                  style: FilledButton.styleFrom(
                                    backgroundColor: _primary,
                                    padding: const EdgeInsets.symmetric(vertical: 12),
                                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                  ),
                                  child: Text(
                                    totalPcs > 0 ? 'Add $totalPcs pcs to Exchange' : 'Clear Selection',
                                    style: const TextStyle(fontWeight: FontWeight.w700),
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    );
                  },
                ),
              ),
            ),
          ),
        );
      },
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
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    ClipRRect(
                      borderRadius: BorderRadius.circular(10),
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
                          Text(
                            s.item.name,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            '${s.item.sku} • Max ${s.quantity} pcs',
                            style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B), fontWeight: FontWeight.w500),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 8),
                    InkWell(
                      borderRadius: BorderRadius.circular(8),
                      onTap: () {
                        if (_effectiveBreakdown(s).isNotEmpty) {
                          _openPurchasedStockDrawer(s);
                        } else {
                          _openProductEditSheet(s);
                        }
                      },
                      child: Container(
                        width: 34,
                        height: 34,
                        decoration: BoxDecoration(
                          color: const Color(0xFFEFF6FF),
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(color: const Color(0xFFBFDBFE)),
                        ),
                        child: const Icon(Icons.tune_rounded, size: 17, color: _primary),
                      ),
                    ),
                    const SizedBox(width: 6),
                    InkWell(
                      borderRadius: BorderRadius.circular(8),
                      onTap: () {
                        setState(() {
                          _selectedQty.remove(s.clothingItemId);
                          _selectedComboSizePcs.remove(s.clothingItemId);
                          if (_selectedQty.isEmpty) _step = 0;
                        });
                      },
                      child: Container(
                        width: 34,
                        height: 34,
                        decoration: BoxDecoration(
                          color: const Color(0xFFFEF2F2),
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(color: const Color(0xFFFECACA)),
                        ),
                        child: const Icon(Icons.delete_outline_rounded, size: 17, color: Color(0xFFDC2626)),
                      ),
                    ),
                  ],
                ),
                if ((_selectedComboSizePcs[s.clothingItemId] ?? {}).isNotEmpty) ...[
                  const SizedBox(height: 10),
                  _buildSelectedColorSizePills(s.item),
                ],
                const SizedBox(height: 12),
                Row(
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    Expanded(
                      child: SizedBox(
                        height: 44,
                        child: TextField(
                          controller: priceCtrl,
                          keyboardType: TextInputType.number,
                          onChanged: (_) => setState(() {}),
                          style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                          decoration: InputDecoration(
                            labelText: 'Exchange Price (₹)',
                            labelStyle: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                            prefixText: '₹ ',
                            prefixStyle: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: _primary),
                            filled: true,
                            fillColor: const Color(0xFFF8FAFC),
                            contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                            border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(10),
                              borderSide: const BorderSide(color: Color(0xFFCBD5E1)),
                            ),
                            enabledBorder: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(10),
                              borderSide: const BorderSide(color: Color(0xFFCBD5E1)),
                            ),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Container(
                      height: 44,
                      decoration: BoxDecoration(
                        color: const Color(0xFFF8FAFC),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: const Color(0xFFCBD5E1)),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          InkWell(
                            borderRadius: const BorderRadius.horizontal(left: Radius.circular(10)),
                            onTap: qty > 1
                                ? () {
                                    if (_effectiveBreakdown(s).isNotEmpty) {
                                      _openPurchasedStockDrawer(s);
                                      return;
                                    }
                                    setState(() => _selectedQty[s.clothingItemId] = qty - 1);
                                  }
                                : null,
                            child: SizedBox(
                              width: 38,
                              height: 44,
                              child: Icon(
                                Icons.remove_rounded,
                                size: 17,
                                color: qty > 1 ? const Color(0xFF334155) : const Color(0xFFCBD5E1),
                              ),
                            ),
                          ),
                          Container(width: 1, height: 24, color: const Color(0xFFE2E8F0)),
                          InkWell(
                            onTap: _effectiveBreakdown(s).isNotEmpty ? () => _openPurchasedStockDrawer(s) : null,
                            child: Container(
                              constraints: const BoxConstraints(minWidth: 36),
                              alignment: Alignment.center,
                              padding: const EdgeInsets.symmetric(horizontal: 6),
                              child: Text('$qty', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                            ),
                          ),
                          Container(width: 1, height: 24, color: const Color(0xFFE2E8F0)),
                          InkWell(
                            borderRadius: const BorderRadius.horizontal(right: Radius.circular(10)),
                            onTap: qty < s.quantity
                                ? () {
                                    if (_effectiveBreakdown(s).isNotEmpty) {
                                      _openPurchasedStockDrawer(s);
                                      return;
                                    }
                                    setState(() => _selectedQty[s.clothingItemId] = qty + 1);
                                  }
                                : null,
                            child: SizedBox(
                              width: 38,
                              height: 44,
                              child: Icon(
                                Icons.add_rounded,
                                size: 17,
                                color: qty < s.quantity ? _primary : const Color(0xFFCBD5E1),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: descCtrl,
                  maxLines: 2,
                  style: const TextStyle(fontSize: 13, color: Color(0xFF0F172A)),
                  decoration: InputDecoration(
                    labelText: 'More Description (Optional)',
                    labelStyle: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                    hintText: 'Add details for this product...',
                    hintStyle: const TextStyle(fontSize: 12.5, color: Color(0xFF94A3B8)),
                    filled: true,
                    fillColor: const Color(0xFFF8FAFC),
                    contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(10),
                      borderSide: const BorderSide(color: Color(0xFFCBD5E1)),
                    ),
                    enabledBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(10),
                      borderSide: const BorderSide(color: Color(0xFFCBD5E1)),
                    ),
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

  Widget _buildSelectedColorSizePills(ClothingItemModel item) {
    final map = _selectedComboSizePcs[item.id] ?? {};
    if (map.isEmpty) return const SizedBox.shrink();
    return Align(
      alignment: Alignment.centerLeft,
      child: Wrap(
        spacing: 6,
        runSpacing: 6,
        children: [
          for (final cEntry in map.entries)
            Builder(
              builder: (_) {
                final rawKey = cEntry.key.trim();
                final isHexName = RegExp(r'^#[0-9a-fA-F]{6}$').hasMatch(rawKey);
                Color? dotColor;
                if (isHexName) {
                  final parsed = int.tryParse('FF${rawKey.substring(1)}', radix: 16);
                  if (parsed != null) dotColor = Color(parsed);
                } else {
                  final matched = item.colorVariants.where((v) => v.name.toLowerCase() == rawKey.toLowerCase());
                  if (matched.isNotEmpty && matched.first.swatchColorValue != null) {
                    dotColor = Color(matched.first.swatchColorValue!);
                  }
                }
                final sizeStr = cEntry.value.entries.map((e) => '${e.key} (${e.value})').join(', ');
                return Container(
                  padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                  decoration: BoxDecoration(
                    color: const Color(0xFFEFF6FF),
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: const Color(0xFFBFDBFE)),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      if (dotColor != null) ...[
                        Container(
                          width: 10,
                          height: 10,
                          decoration: BoxDecoration(
                            color: dotColor,
                            shape: BoxShape.circle,
                            border: Border.all(color: Colors.white, width: 1),
                          ),
                        ),
                        const SizedBox(width: 5),
                      ],
                      Text(
                        isHexName ? sizeStr : '$rawKey: $sizeStr',
                        style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: _primary),
                      ),
                    ],
                  ),
                );
              },
            ),
        ],
      ),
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
                if ((_selectedComboSizePcs[s.clothingItemId] ?? {}).isNotEmpty) ...[
                  const SizedBox(height: 8),
                  _buildSelectedColorSizePills(s.item),
                ],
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
    final code = _confirmedCode ?? 'EXG-${DateTime.now().millisecondsSinceEpoch}';
    final totalVal = _totalExchangeValue(myStocks);
    final selected = myStocks.where((s) => (_selectedQty[s.clothingItemId] ?? 0) > 0).toList();
    final now = DateTime.now();
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    final hr = now.hour % 12 == 0 ? 12 : now.hour % 12;
    final period = now.hour >= 12 ? 'PM' : 'AM';
    final dateStr = '${now.day.toString().padLeft(2, '0')} ${months[now.month - 1]} ${now.year} • ${hr.toString().padLeft(2, '0')}:${now.minute.toString().padLeft(2, '0')} $period';

    return ListView(
      padding: const EdgeInsets.fromLTRB(14, 12, 14, 24),
      children: [
        TweenAnimationBuilder<double>(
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
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(color: const Color(0xFFBBF7D0), width: 1.5),
              boxShadow: [
                BoxShadow(
                  color: const Color(0xFF16A34A).withValues(alpha: 0.06),
                  blurRadius: 16,
                  offset: const Offset(0, 6),
                ),
              ],
            ),
            child: Column(
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    TweenAnimationBuilder<double>(
                      tween: Tween(begin: 0.4, end: 1.0),
                      duration: const Duration(milliseconds: 650),
                      curve: Curves.elasticOut,
                      builder: (_, scale, child) => Transform.scale(scale: scale, child: child),
                      child: Container(
                        width: 66,
                        height: 66,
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
                    const SizedBox(width: 14),
                    const Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Exchange Listed Successfully!',
                            style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Color(0xFF16A34A)),
                          ),
                          SizedBox(height: 4),
                          Text(
                            'Submitted for Admin approval.\nCurrent Status: Pending Approval.',
                            style: TextStyle(fontSize: 12, color: Color(0xFF475569), height: 1.35),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                Row(
                  children: [
                    Expanded(
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                        decoration: BoxDecoration(
                          color: const Color(0xFFF8FAFC),
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(color: const Color(0xFFE2E8F0)),
                        ),
                        child: Row(
                          children: [
                            const Icon(Icons.calendar_today_outlined, size: 16, color: Color(0xFF16A34A)),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Text('Listed Date', style: TextStyle(fontSize: 10, color: Color(0xFF64748B))),
                                  Text(
                                    dateStr,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                        decoration: BoxDecoration(
                          color: const Color(0xFFFFFBEB),
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(color: const Color(0xFFFDE68A)),
                        ),
                        child: const Row(
                          children: [
                            Icon(Icons.hourglass_top_rounded, size: 16, color: Color(0xFFD97706)),
                            SizedBox(width: 8),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text('Status', style: TextStyle(fontSize: 10, color: Color(0xFFB45309))),
                                  Text(
                                    'PENDING',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFFD97706)),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
                const Divider(height: 22, color: Color(0xFFE2E8F0)),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF8FAFC),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  child: Row(
                    children: [
                      Container(
                        width: 36,
                        height: 36,
                        decoration: const BoxDecoration(color: Color(0xFFECFDF5), shape: BoxShape.circle),
                        child: const Icon(Icons.sync_rounded, color: Color(0xFF16A34A), size: 18),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('Exchange Listing No.', style: TextStyle(fontSize: 10.5, color: Color(0xFF64748B))),
                            Text(
                              code,
                              style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: Color(0xFF16A34A)),
                            ),
                          ],
                        ),
                      ),
                      IconButton(
                        tooltip: 'Copy Code',
                        icon: const Icon(Icons.copy_rounded, size: 18, color: _primary),
                        onPressed: () {
                          Clipboard.setData(ClipboardData(text: code));
                          ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Exchange code copied!')));
                        },
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 12),
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'LISTED ITEMS (${selected.length} • $_totalPieces PCS)',
                style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.6),
              ),
              const SizedBox(height: 10),
              ...selected.map((s) {
                final qty = _selectedQty[s.clothingItemId] ?? 0;
                final price = _customPriceFor(s.item);
                return Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          ClipRRect(
                            borderRadius: BorderRadius.circular(8),
                            child: Container(
                              width: 44,
                              height: 44,
                              color: const Color(0xFFF1F5F9),
                              child: (s.item.imageUrl ?? '').isNotEmpty
                                  ? Image.network(s.item.imageUrl!, fit: BoxFit.cover)
                                  : const Icon(Icons.checkroom_rounded, color: _primary, size: 20),
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(s.item.name, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                                Text('$qty pcs × ₹${price.toStringAsFixed(0)}', style: const TextStyle(fontSize: 11.5, color: _primary, fontWeight: FontWeight.w700)),
                              ],
                            ),
                          ),
                          Text('₹${(qty * price).toStringAsFixed(0)}', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
                        ],
                      ),
                      if ((_selectedComboSizePcs[s.clothingItemId] ?? {}).isNotEmpty) ...[
                        const SizedBox(height: 6),
                        _buildSelectedColorSizePills(s.item),
                      ],
                    ],
                  ),
                );
              }),
              const Divider(height: 16, color: Color(0xFFE2E8F0)),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('Total Exchange Value', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                  Text('₹${totalVal.toStringAsFixed(0)}', style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: _primary)),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        Row(
          children: [
            Expanded(
              child: OutlinedButton.icon(
                onPressed: () {
                  Navigator.of(context).pushReplacement(
                    MaterialPageRoute(builder: (_) => const ExchangeStockScreen(initialTabIndex: 1)),
                  );
                },
                icon: const Icon(Icons.list_alt_rounded, size: 17, color: _primary),
                label: const Text('My Exchanges', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                style: OutlinedButton.styleFrom(
                  foregroundColor: const Color(0xFF0F172A),
                  side: const BorderSide(color: Color(0xFFCBD5E1)),
                  padding: const EdgeInsets.symmetric(vertical: 13),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: FilledButton.icon(
                onPressed: () {
                  setState(() {
                    _selectedQty.clear();
                    _selectedComboSizePcs.clear();
                    _photos.clear();
                    _video = null;
                    _wantedCtrl.clear();
                    _confirmedCode = null;
                    _step = 0;
                  });
                },
                icon: const Icon(Icons.add_circle_outline_rounded, size: 17),
                label: const Text('New Exchange', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                style: FilledButton.styleFrom(
                  backgroundColor: _primary,
                  padding: const EdgeInsets.symmetric(vertical: 13),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ),
          ],
        ),
      ],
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

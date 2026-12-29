import 'package:flutter/material.dart';
import '../models/distributor_models.dart';
import '../widgets/redyon_sub_header.dart';

class ProductDetailScreen extends StatefulWidget {
  final ClothingItemModel item;
  final int currentQty;
  final int? availableStock;
  final ValueChanged<int>? onQuantityChanged;
  final Map<String, int>? initialSizeRatioSets;
  final ValueChanged<Map<String, int>>? onSizeRatioSetsChanged;
  final List<Map<String, dynamic>>? initialComboSelections;
  final ValueChanged<List<Map<String, dynamic>>>? onComboSelectionsChanged;

  const ProductDetailScreen({
    super.key,
    required this.item,
    this.currentQty = 0,
    this.availableStock,
    this.onQuantityChanged,
    this.initialSizeRatioSets,
    this.onSizeRatioSetsChanged,
    this.initialComboSelections,
    this.onComboSelectionsChanged,
  });

  @override
  State<ProductDetailScreen> createState() => _ProductDetailScreenState();
}

class _ProductDetailScreenState extends State<ProductDetailScreen> {
  final PageController _pageCtrl = PageController();
  int _activeIndex = 0;
  String? _selectedColorName;
  String? _overrideColorImageUrl;
  late int _qty;
  late Map<String, int> _ratioSets;
  String? _activeComboGroup;
  final Map<String, Map<String, int>> _comboRatioSets = {};

  List<String> get _comboGroups => widget.item.colorVariants
      .map((v) => v.group)
      .where((g) => g.isNotEmpty)
      .toSet()
      .toList();

  bool get _hasColorCombos => _comboGroups.isNotEmpty;

  @override
  void initState() {
    super.initState();
    _qty = widget.currentQty;
    final ratios = widget.item.sizeRatios.isNotEmpty ? widget.item.sizeRatios : [widget.item.size];
    _ratioSets = Map<String, int>.from(widget.initialSizeRatioSets ?? {});
    for (final r in ratios) {
      _ratioSets.putIfAbsent(r, () => 0);
    }
    if (_hasColorCombos && (widget.initialComboSelections?.isNotEmpty ?? false)) {
      for (final sel in widget.initialComboSelections!) {
        final label = (sel['comboLabel'] ?? '').toString();
        final matchedGroup = _comboGroups.firstWhere(
          (g) => label.startsWith(g),
          orElse: () => '',
        );
        if (matchedGroup.isNotEmpty) {
          final rawSets = sel['sizeRatioSets'] as Map? ?? {};
          final map = <String, int>{};
          for (final r in ratios) {
            map[r] = (rawSets[r] as num?)?.toInt() ?? 0;
          }
          _comboRatioSets[matchedGroup] = map;
        }
      }
      _recalcComboQty();
    } else if (_hasMultipleRatios) {
      int sumPcs = 0;
      for (final r in ratios) {
        final s = _ratioSets[r] ?? 0;
        sumPcs += s * widget.item.configForRatio(r).piecesPerSet;
      }
      if (sumPcs > 0) {
        _qty = sumPcs;
      }
    }
  }

  void _recalcComboQty() {
    if (!_hasColorCombos) return;
    final ratios = widget.item.sizeRatios.isNotEmpty ? widget.item.sizeRatios : [widget.item.size];
    int totalPcs = 0;
    for (final g in _comboGroups) {
      final setsMap = _comboRatioSets[g];
      if (setsMap == null) continue;
      for (final r in ratios) {
        totalPcs += (setsMap[r] ?? 0) * widget.item.configForRatio(r).piecesPerSet;
      }
    }
    _qty = totalPcs;
  }

  void _updateComboRatioSet(String group, String ratio, int nextSets) {
    if (nextSets < 0) nextSets = 0;
    final cfg = widget.item.configForRatio(ratio);
    int usedInOtherCombos = 0;
    for (final g in _comboGroups) {
      if (g != group) {
        usedInOtherCombos += _comboRatioSets[g]?[ratio] ?? 0;
      }
    }
    final totalSetsForRatio = usedInOtherCombos + nextSets;
    if (!widget.item.isForwardItem && widget.item.sizeRatioDetails.isNotEmpty && totalSetsForRatio > cfg.availableSets) {
      ScaffoldMessenger.of(context)
        ..hideCurrentSnackBar()
        ..showSnackBar(
          SnackBar(content: Text('Only ${cfg.availableSets * cfg.piecesPerSet} pcs (${cfg.availableSets} sets) available for $ratio')),
        );
      return;
    }
    setState(() {
      final map = _comboRatioSets.putIfAbsent(group, () => {});
      map[ratio] = nextSets;
      _recalcComboQty();
    });
  }

  @override
  void dispose() {
    _pageCtrl.dispose();
    super.dispose();
  }

  bool get _hasMultipleRatios => widget.item.sizeRatios.length > 1;
  int get _pps => widget.item.piecesPerSet > 0 ? widget.item.piecesPerSet : 1;
  int get _minSets => widget.item.minQty > 0 ? widget.item.minQty : 1;
  int get _stepQty => _pps * _minSets;
  int get _totalRatioSets => _ratioSets.values.fold<int>(0, (s, v) => s + v);

  void _updateQty(bool increment) {
    final int next;
    if (increment) {
      next = _qty == 0 ? _stepQty : _qty + _pps;
      if (!widget.item.isForwardItem && widget.item.sizeRatioDetails.isNotEmpty && !_hasMultipleRatios) {
        final cfg = widget.item.configForRatio(widget.item.sizeRatios.first);
        final maxPcs = cfg.availableSets * cfg.piecesPerSet;
        if (next > maxPcs) {
          ScaffoldMessenger.of(context)
            ..hideCurrentSnackBar()
            ..showSnackBar(
              SnackBar(content: Text('Only $maxPcs pcs (${cfg.availableSets} sets) available.')),
            );
          return;
        }
      }
      if (widget.availableStock != null && !widget.item.isForwardItem && next > widget.availableStock!) {
        ScaffoldMessenger.of(context)
          ..hideCurrentSnackBar()
          ..showSnackBar(
            SnackBar(content: Text('Only ${widget.availableStock} pcs available in stock.')),
          );
        return;
      }
    } else {
      next = _qty <= _stepQty ? 0 : _qty - _pps;
    }
    setState(() => _qty = next);
    widget.onQuantityChanged?.call(next);
  }

  void _updateRatioSet(String ratio, int nextSets) {
    if (nextSets < 0) nextSets = 0;
    final cfg = widget.item.configForRatio(ratio);
    if (!widget.item.isForwardItem && widget.item.sizeRatioDetails.isNotEmpty && nextSets > cfg.availableSets) {
      ScaffoldMessenger.of(context)
        ..hideCurrentSnackBar()
        ..showSnackBar(
          SnackBar(
            content: Text('Only ${cfg.availableSets} sets available for $ratio'),
            duration: const Duration(seconds: 2),
          ),
        );
      return;
    }
    final nextMap = Map<String, int>.from(_ratioSets);
    nextMap[ratio] = nextSets;
    int nextPcs = 0;
    for (final r in widget.item.sizeRatios) {
      final s = nextMap[r] ?? 0;
      nextPcs += s * widget.item.configForRatio(r).piecesPerSet;
    }
    if (widget.availableStock != null && !widget.item.isForwardItem && nextPcs > widget.availableStock!) {
      ScaffoldMessenger.of(context)
        ..hideCurrentSnackBar()
        ..showSnackBar(
          SnackBar(content: Text('Only ${widget.availableStock} pcs available in stock.')),
        );
      return;
    }
    setState(() {
      _ratioSets = nextMap;
      _qty = nextPcs;
    });
  }

  @override
  Widget build(BuildContext context) {
    final item = widget.item;
    final images = item.allImages;
    final colorSwatches = item.colorVariants.isNotEmpty
        ? item.colorVariants
        : item.colors.map((c) => ColorVariantModel(name: c)).toList();
    bool meetsMin = true;
    String? minErrorRatio;
    int minErrorRequired = 1;
    if (_hasMultipleRatios) {
      for (final r in item.sizeRatios) {
        final s = _ratioSets[r] ?? 0;
        final cfg = item.configForRatio(r);
        if (s > 0 && s < cfg.minQty) {
          meetsMin = false;
          minErrorRatio = r;
          minErrorRequired = cfg.minQty;
          break;
        }
      }
    }

    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          RedyonSubHeader(
            title: item.name,
            icon: Icons.checkroom_rounded,
            iconColor: const Color(0xFF1D4ED8),
            iconBgColor: const Color(0xFFEFF6FF),
          ),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.only(bottom: 24),
              children: [
                // Multiple Images Carousel
                Container(
                  color: Colors.white,
                  padding: const EdgeInsets.only(bottom: 14),
                  child: Column(
                    children: [
                      SizedBox(
                        height: 270,
                        child: (_overrideColorImageUrl != null && _overrideColorImageUrl!.isNotEmpty)
                            ? Padding(
                                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                                child: ClipRRect(
                                  borderRadius: BorderRadius.circular(16),
                                  child: Container(
                                    width: double.infinity,
                                    color: const Color(0xFFF8FAFC),
                                    child: Image.network(
                                      _overrideColorImageUrl!,
                                      fit: BoxFit.contain,
                                      errorBuilder: (_, _, _) => const Center(
                                        child: Icon(Icons.broken_image_outlined, size: 48, color: Color(0xFF94A3B8)),
                                      ),
                                    ),
                                  ),
                                ),
                              )
                            : images.isEmpty
                                ? const Center(
                                    child: Icon(Icons.checkroom_rounded, size: 80, color: Color(0xFF2E5AAC)),
                                  )
                                : Stack(
                                    children: [
                                      PageView.builder(
                                        controller: _pageCtrl,
                                        itemCount: images.length,
                                        onPageChanged: (idx) => setState(() => _activeIndex = idx),
                                        itemBuilder: (_, idx) => Padding(
                                          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                                          child: ClipRRect(
                                            borderRadius: BorderRadius.circular(16),
                                            child: Container(
                                              color: const Color(0xFFF8FAFC),
                                              child: Image.network(
                                                images[idx],
                                                fit: BoxFit.contain,
                                                errorBuilder: (_, _, _) => const Center(
                                                  child: Icon(Icons.broken_image_outlined, size: 48, color: Color(0xFF94A3B8)),
                                                ),
                                              ),
                                            ),
                                          ),
                                        ),
                                      ),
                                      if (images.length > 1)
                                        Positioned(
                                          bottom: 18,
                                          right: 26,
                                          child: Container(
                                            padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                                            decoration: BoxDecoration(
                                              color: Colors.black.withValues(alpha: 0.65),
                                              borderRadius: BorderRadius.circular(999),
                                            ),
                                            child: Text(
                                              '${_activeIndex + 1} / ${images.length}',
                                              style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w700),
                                            ),
                                          ),
                                        ),
                                    ],
                                  ),
                      ),
                      if (images.isNotEmpty)
                        SizedBox(
                          height: 60,
                          child: ListView.separated(
                            scrollDirection: Axis.horizontal,
                            padding: const EdgeInsets.symmetric(horizontal: 16),
                            itemCount: images.length,
                            separatorBuilder: (_, _) => const SizedBox(width: 8),
                            itemBuilder: (_, idx) {
                              final selected = _overrideColorImageUrl == null && idx == _activeIndex;
                              return GestureDetector(
                                onTap: () {
                                  setState(() => _overrideColorImageUrl = null);
                                  WidgetsBinding.instance.addPostFrameCallback((_) {
                                    if (_pageCtrl.hasClients) {
                                      _pageCtrl.animateToPage(
                                        idx,
                                        duration: const Duration(milliseconds: 250),
                                        curve: Curves.easeOut,
                                      );
                                    }
                                  });
                                },
                                child: Container(
                                  width: 60,
                                  height: 60,
                                  decoration: BoxDecoration(
                                    borderRadius: BorderRadius.circular(10),
                                    border: Border.all(
                                      color: selected ? const Color(0xFF1D4ED8) : const Color(0xFFE2E8F0),
                                      width: selected ? 2 : 1,
                                    ),
                                  ),
                                  clipBehavior: Clip.antiAlias,
                                  child: Image.network(images[idx], fit: BoxFit.cover),
                                ),
                              );
                            },
                          ),
                        ),
                      if (colorSwatches.isNotEmpty) ...[
                        const SizedBox(height: 12),
                        Padding(
                          padding: const EdgeInsets.symmetric(horizontal: 16),
                          child: Align(
                            alignment: Alignment.centerLeft,
                            child: Text(
                              'Color: ${_selectedColorName ?? (colorSwatches.first.isHexOnlyName ? 'Color 1' : colorSwatches.first.name)}',
                              style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF334155)),
                            ),
                          ),
                        ),
                        const SizedBox(height: 8),
                        SizedBox(
                          height: 44,
                          child: ListView.separated(
                            scrollDirection: Axis.horizontal,
                            padding: const EdgeInsets.symmetric(horizontal: 16),
                            itemCount: colorSwatches.length,
                            separatorBuilder: (_, _) => const SizedBox(width: 10),
                            itemBuilder: (_, idx) {
                              final cv = colorSwatches[idx];
                              final isSelected = (_selectedColorName != null && _selectedColorName == cv.name) ||
                                  (_selectedColorName == null && idx == 0);
                              final thumbUrl = (cv.imageUrl ?? '').trim();
                              final dotColor = cv.swatchColorValue != null
                                  ? Color(cv.swatchColorValue!)
                                  : const Color(0xFF64748B);
                              return GestureDetector(
                                onTap: () {
                                  setState(() {
                                    _selectedColorName = cv.name;
                                    _overrideColorImageUrl = thumbUrl.isNotEmpty ? thumbUrl : null;
                                  });
                                },
                                child: Container(
                                  padding: const EdgeInsets.all(3),
                                  decoration: BoxDecoration(
                                    shape: BoxShape.circle,
                                    border: Border.all(
                                      color: isSelected ? const Color(0xFF1D4ED8) : const Color(0xFFE2E8F0),
                                      width: isSelected ? 2.2 : 1,
                                    ),
                                  ),
                                  child: Container(
                                    width: 28,
                                    height: 28,
                                    decoration: BoxDecoration(
                                      color: dotColor,
                                      shape: BoxShape.circle,
                                      border: Border.all(color: Colors.white, width: 1.5),
                                    ),
                                  ),
                                ),
                              );
                            },
                          ),
                        ),
                      ],
                    ],
                  ),
                ),

                const SizedBox(height: 12),

                // Title & Pricing Card
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  child: Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: const Color(0xFFE2E8F0)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Wrap(
                          spacing: 8,
                          runSpacing: 6,
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(
                                color: item.isForwardItem ? const Color(0xFFFFFBEB) : const Color(0xFFECFDF5),
                                borderRadius: BorderRadius.circular(6),
                              ),
                              child: Text(
                                item.isForwardItem
                                    ? 'FORWARD ITEM'
                                    : widget.availableStock != null
                                        ? 'IN STOCK: ${widget.availableStock} PCS'
                                        : 'READY STOCK',
                                style: TextStyle(
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w700,
                                  color: item.isForwardItem ? const Color(0xFFD97706) : const Color(0xFF059669),
                                ),
                              ),
                            ),
                            if (item.isForwardItem && item.forwardDeliveryDays != null && item.forwardDeliveryDays! > 0)
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFEFF6FF),
                                  borderRadius: BorderRadius.circular(6),
                                  border: Border.all(color: const Color(0xFF93C5FD)),
                                ),
                                child: Text(
                                  'Delivery: ${item.forwardDeliveryDays} Days',
                                  style: const TextStyle(
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.w700,
                                    color: Color(0xFF1D4ED8),
                                  ),
                                ),
                              ),
                            if (item.isForwardItem && (item.forwardStatus ?? '').trim().isNotEmpty)
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFEEF2FF),
                                  borderRadius: BorderRadius.circular(6),
                                  border: Border.all(color: const Color(0xFFC7D2FE)),
                                ),
                                child: Text(
                                  item.forwardStatus!.replaceAll('_', ' ').toUpperCase(),
                                  style: const TextStyle(
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.w700,
                                    color: Color(0xFF4338CA),
                                  ),
                                ),
                              ),
                            if (item.category.trim().isNotEmpty)
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFF1F5F9),
                                  borderRadius: BorderRadius.circular(6),
                                ),
                                child: Text(
                                  item.category,
                                  style: const TextStyle(
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.w600,
                                    color: Color(0xFF475569),
                                  ),
                                ),
                              ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        Text(
                          item.name,
                          style: const TextStyle(
                            fontSize: 17,
                            fontWeight: FontWeight.w700,
                            color: Color(0xFF0F172A),
                            height: 1.25,
                          ),
                        ),
                        const SizedBox(height: 12),
                        Row(
                          children: [
                            Expanded(
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFEFF6FF),
                                  borderRadius: BorderRadius.circular(12),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    const Text(
                                      'Price / Piece',
                                      style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF64748B)),
                                    ),
                                    const SizedBox(height: 2),
                                    Text(
                                      '₹${item.wholesalePrice.toStringAsFixed(0)}',
                                      style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8)),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFF8FAFC),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(color: const Color(0xFFE2E8F0)),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      item.mrp > 0 ? 'MRP' : 'Pieces / Set',
                                      style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF64748B)),
                                    ),
                                    const SizedBox(height: 2),
                                    Text(
                                      item.mrp > 0 ? '₹${item.mrp.toStringAsFixed(0)}' : '$_pps pcs',
                                      style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),

                if (_hasColorCombos && widget.onQuantityChanged != null) ...[
                  const SizedBox(height: 12),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            '1. SELECT COLOR COMBO',
                            style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.6),
                          ),
                          const SizedBox(height: 10),
                          ..._comboGroups.map((groupName) {
                            final members = item.colorVariants.where((v) => v.group == groupName).toList();
                            final isActive = _activeComboGroup == groupName;
                            final groupSets = _comboRatioSets[groupName]?.values.fold<int>(0, (s, v) => s + v) ?? 0;
                            return InkWell(
                              onTap: () => setState(() {
                                _activeComboGroup = isActive ? null : groupName;
                              }),
                              borderRadius: BorderRadius.circular(12),
                              child: Container(
                                width: double.infinity,
                                margin: const EdgeInsets.only(bottom: 10),
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: isActive ? const Color(0xFFEFF6FF) : const Color(0xFFF8FAFC),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                    color: isActive ? const Color(0xFF1D4ED8) : const Color(0xFFE2E8F0),
                                    width: isActive ? 1.6 : 1,
                                  ),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                          decoration: BoxDecoration(
                                            color: isActive ? const Color(0xFF1D4ED8) : const Color(0xFFE2E8F0),
                                            borderRadius: BorderRadius.circular(6),
                                          ),
                                          child: Text(
                                            '$groupName (${members.length} Colors • Min ${members.length})',
                                            style: TextStyle(
                                              fontSize: 11,
                                              fontWeight: FontWeight.w700,
                                              color: isActive ? Colors.white : const Color(0xFF0F172A),
                                            ),
                                          ),
                                        ),
                                        const Spacer(),
                                        if (groupSets > 0) ...[
                                          Container(
                                            margin: const EdgeInsets.only(right: 4),
                                            padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                            decoration: BoxDecoration(
                                              color: const Color(0xFFECFDF5),
                                              borderRadius: BorderRadius.circular(999),
                                            ),
                                            child: Text(
                                              '$groupSets sets',
                                              style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: Color(0xFF059669)),
                                            ),
                                          ),
                                          InkWell(
                                            onTap: () {
                                              setState(() {
                                                _comboRatioSets.remove(groupName);
                                                if (_activeComboGroup == groupName) {
                                                  _activeComboGroup = null;
                                                }
                                                _recalcComboQty();
                                              });
                                            },
                                            borderRadius: BorderRadius.circular(999),
                                            child: const Padding(
                                              padding: EdgeInsets.all(4),
                                              child: Icon(Icons.delete_outline_rounded, size: 18, color: Color(0xFFDC2626)),
                                            ),
                                          ),
                                        ],
                                        Icon(
                                          isActive ? Icons.radio_button_checked_rounded : Icons.radio_button_off_rounded,
                                          color: isActive ? const Color(0xFF1D4ED8) : const Color(0xFF94A3B8),
                                          size: 20,
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 10),
                                    Wrap(
                                      spacing: 8,
                                      runSpacing: 8,
                                      children: members.map((cv) {
                                        return SizedBox(
                                          width: 64,
                                          child: Column(
                                            mainAxisSize: MainAxisSize.min,
                                            children: [
                                              ClipRRect(
                                                borderRadius: BorderRadius.circular(8),
                                                child: Container(
                                                  width: 60,
                                                  height: 50,
                                                  color: Colors.white,
                                                  child: (cv.imageUrl ?? '').isNotEmpty
                                                      ? Image.network(cv.imageUrl!, fit: BoxFit.cover)
                                                      : const Icon(Icons.palette_outlined, size: 20, color: Color(0xFF64748B)),
                                                ),
                                              ),
                                              const SizedBox(height: 4),
                                              Row(
                                                mainAxisAlignment: MainAxisAlignment.center,
                                                children: [
                                                  if (cv.swatchColorValue != null)
                                                    Container(
                                                      width: cv.isHexOnlyName ? 14 : 8,
                                                      height: cv.isHexOnlyName ? 14 : 8,
                                                      margin: cv.isHexOnlyName ? EdgeInsets.zero : const EdgeInsets.only(right: 3),
                                                      decoration: BoxDecoration(
                                                        color: Color(cv.swatchColorValue!),
                                                        shape: BoxShape.circle,
                                                        border: Border.all(color: const Color(0xFFCBD5E1), width: 0.7),
                                                      ),
                                                    ),
                                                  if (!cv.isHexOnlyName)
                                                    Flexible(
                                                      child: Text(
                                                        cv.name,
                                                        maxLines: 1,
                                                        overflow: TextOverflow.ellipsis,
                                                        style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w600, color: Color(0xFF0F172A)),
                                                      ),
                                                    ),
                                                ],
                                              ),
                                            ],
                                          ),
                                        );
                                      }).toList(),
                                    ),
                                    AnimatedSize(
                                      duration: const Duration(milliseconds: 260),
                                      curve: Curves.easeOutCubic,
                                      alignment: Alignment.topCenter,
                                      child: !isActive
                                          ? const SizedBox.shrink()
                                          : Column(
                                              crossAxisAlignment: CrossAxisAlignment.start,
                                              children: [
                                                const Divider(height: 18, color: Color(0xFFBFDBFE)),
                                                const Text(
                                                  'SELECT SIZE',
                                                  style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8), letterSpacing: 0.5),
                                                ),
                                                const SizedBox(height: 8),
                                                ...(item.sizeRatios.isNotEmpty ? item.sizeRatios : [item.size]).map((ratio) {
                                                  final cfg = item.configForRatio(ratio);
                                                  final reqMin = members.isNotEmpty ? members.length : cfg.minQty;
                                                  final sets = _comboRatioSets[groupName]?[ratio] ?? 0;
                                                  final pcs = sets * cfg.piecesPerSet;
                                                  final linePrice = pcs * item.wholesalePrice;
                                                  return Container(
                                                    margin: const EdgeInsets.only(bottom: 6),
                                                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                                                    decoration: BoxDecoration(
                                                      color: Colors.white,
                                                      borderRadius: BorderRadius.circular(10),
                                                      border: Border.all(color: sets > 0 ? const Color(0xFF93C5FD) : const Color(0xFFE2E8F0)),
                                                    ),
                                                    child: Row(
                                                      children: [
                                                        Expanded(
                                                          child: Column(
                                                            crossAxisAlignment: CrossAxisAlignment.start,
                                                            children: [
                                                              Text(ratio, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
                                                              Text(
                                                                sets > 0
                                                                    ? '$sets sets • ₹${linePrice.toStringAsFixed(0)}'
                                                                    : '₹${item.wholesalePrice.toStringAsFixed(0)}/pc • ${cfg.piecesPerSet} pcs/set • Min ${reqMin * cfg.piecesPerSet} pcs',
                                                                style: TextStyle(
                                                                  fontSize: 11,
                                                                  fontWeight: sets > 0 ? FontWeight.w600 : FontWeight.w400,
                                                                  color: sets > 0 ? const Color(0xFF1D4ED8) : const Color(0xFF64748B),
                                                                ),
                                                              ),
                                                            ],
                                                          ),
                                                        ),
                                                        Container(
                                                          height: 30,
                                                          decoration: BoxDecoration(
                                                            color: const Color(0xFFF8FAFC),
                                                            borderRadius: BorderRadius.circular(8),
                                                            border: Border.all(color: const Color(0xFFCBD5E1)),
                                                          ),
                                                          child: Row(
                                                            mainAxisSize: MainAxisSize.min,
                                                            children: [
                                                              InkWell(
                                                                onTap: sets > 0
                                                                    ? () => _updateComboRatioSet(groupName, ratio, sets <= reqMin ? 0 : sets - reqMin)
                                                                    : null,
                                                                child: SizedBox(
                                                                  width: 28,
                                                                  height: 30,
                                                                  child: Icon(Icons.remove_rounded, size: 15, color: sets > 0 ? const Color(0xFF1D4ED8) : const Color(0xFFCBD5E1)),
                                                                ),
                                                              ),
                                                              Padding(
                                                                padding: const EdgeInsets.symmetric(horizontal: 6),
                                                                child: Text('$pcs', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                                                              ),
                                                              InkWell(
                                                                onTap: () => _updateComboRatioSet(groupName, ratio, sets + reqMin),
                                                                child: SizedBox(
                                                                  width: 28,
                                                                  height: 30,
                                                                  child: Icon(
                                                                    Icons.add_rounded,
                                                                    size: 15,
                                                                    color: (!item.isForwardItem &&
                                                                            item.sizeRatioDetails.isNotEmpty &&
                                                                            (_comboGroups.fold<int>(0, (s, g) => s + (_comboRatioSets[g]?[ratio] ?? 0)) + reqMin) > cfg.availableSets)
                                                                        ? const Color(0xFFCBD5E1)
                                                                        : const Color(0xFF1D4ED8),
                                                                  ),
                                                                ),
                                                              ),
                                                            ],
                                                          ),
                                                        ),
                                                      ],
                                                    ),
                                                  );
                                                }),
                                              ],
                                            ),
                                    ),
                                  ],
                                ),
                              ),
                            );
                          }),
                        ],
                      ),
                    ),
                  ),
                ],

                if (!_hasColorCombos && _hasMultipleRatios && widget.onQuantityChanged != null) ...[
                  const SizedBox(height: 12),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              const Text(
                                'SELECT SIZE RATIO',
                                style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.6),
                              ),
                              Text(
                                _minSets > 1 ? '$_pps pcs/set • Min $_minSets sets ($_stepQty pcs)' : '$_pps pcs/set',
                                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF1D4ED8)),
                              ),
                            ],
                          ),
                          const SizedBox(height: 10),
                          ...item.sizeRatios.map((ratio) {
                            final cfg = item.configForRatio(ratio);
                            final sets = _ratioSets[ratio] ?? 0;
                            final pcs = sets * cfg.piecesPerSet;
                            final linePrice = pcs * item.wholesalePrice;
                            return Container(
                              margin: const EdgeInsets.only(bottom: 8),
                              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                              decoration: BoxDecoration(
                                color: sets > 0 ? const Color(0xFFEFF6FF) : const Color(0xFFF8FAFC),
                                borderRadius: BorderRadius.circular(12),
                                border: Border.all(
                                  color: sets > 0 ? const Color(0xFF93C5FD) : const Color(0xFFE2E8F0),
                                ),
                              ),
                              child: Row(
                                children: [
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          ratio,
                                          style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w600, color: Color(0xFF0F172A)),
                                        ),
                                        const SizedBox(height: 2),
                                        Text(
                                          sets > 0
                                              ? '$sets sets • ₹${linePrice.toStringAsFixed(0)}'
                                              : '₹${item.wholesalePrice.toStringAsFixed(0)}/pc • ${cfg.piecesPerSet} pcs/set${cfg.minQty > 1 ? ' • Min ${cfg.minQty * cfg.piecesPerSet} pcs' : ''}${!item.isForwardItem && item.sizeRatioDetails.isNotEmpty ? ' • Avail ${cfg.availableSets * cfg.piecesPerSet} pcs' : ''}',
                                          style: TextStyle(
                                            fontSize: 11.5,
                                            fontWeight: sets > 0 ? FontWeight.w600 : FontWeight.w400,
                                            color: sets > 0 ? const Color(0xFF1D4ED8) : const Color(0xFF64748B),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  Container(
                                    height: 32,
                                    decoration: BoxDecoration(
                                      color: Colors.white,
                                      borderRadius: BorderRadius.circular(8),
                                      border: Border.all(color: const Color(0xFFCBD5E1)),
                                    ),
                                    child: Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        InkWell(
                                          onTap: sets > 0
                                              ? () => _updateRatioSet(ratio, sets <= cfg.minQty ? 0 : sets - 1)
                                              : null,
                                          child: SizedBox(
                                            width: 30,
                                            height: 32,
                                            child: Icon(
                                              Icons.remove_rounded,
                                              size: 16,
                                              color: sets > 0 ? const Color(0xFF1D4ED8) : const Color(0xFFCBD5E1),
                                            ),
                                          ),
                                        ),
                                        Padding(
                                          padding: const EdgeInsets.symmetric(horizontal: 8),
                                          child: Text('$pcs', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                                        ),
                                        InkWell(
                                          onTap: () {
                                            if (sets == 0 && cfg.minQty > 1) {
                                              _updateRatioSet(ratio, cfg.minQty);
                                            } else {
                                              _updateRatioSet(ratio, sets + 1);
                                            }
                                          },
                                          child: SizedBox(
                                            width: 30,
                                            height: 32,
                                            child: Icon(
                                              Icons.add_rounded,
                                              size: 16,
                                              color: (!item.isForwardItem && item.sizeRatioDetails.isNotEmpty && sets >= cfg.availableSets)
                                                  ? const Color(0xFFCBD5E1)
                                                  : const Color(0xFF1D4ED8),
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                            );
                          }),
                        ],
                      ),
                    ),
                  ),
                ],

                if (item.colorVariants.isNotEmpty && !(_hasColorCombos && widget.onQuantityChanged != null)) ...[
                  const SizedBox(height: 12),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              const Text(
                                'COLORS & SETS',
                                style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.6),
                              ),
                              if (item.colorMode == 'min_colors')
                                Text(
                                  'Min ${item.minColors} colors',
                                  style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF1D4ED8)),
                                )
                              else if (item.colorMode == 'all_compulsory')
                                const Text(
                                  'All colors compulsory',
                                  style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF1D4ED8)),
                                ),
                            ],
                          ),
                          const SizedBox(height: 10),
                          Wrap(
                            spacing: 10,
                            runSpacing: 10,
                            children: item.colorVariants.map((cv) {
                              return InkWell(
                                borderRadius: BorderRadius.circular(10),
                                onTap: () {
                                  showDialog<void>(
                                    context: context,
                                    builder: (dCtx) => Dialog(
                                      backgroundColor: Colors.white,
                                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
                                      child: Padding(
                                        padding: const EdgeInsets.all(14),
                                        child: Column(
                                          mainAxisSize: MainAxisSize.min,
                                          children: [
                                            Row(
                                              children: [
                                                if (cv.swatchColorValue != null)
                                                  Container(
                                                    width: 16,
                                                    height: 16,
                                                    margin: const EdgeInsets.only(right: 8),
                                                    decoration: BoxDecoration(
                                                      color: Color(cv.swatchColorValue!),
                                                      shape: BoxShape.circle,
                                                      border: Border.all(color: const Color(0xFFCBD5E1)),
                                                    ),
                                                  ),
                                                Expanded(
                                                  child: Text(
                                                    cv.name,
                                                    style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                                                  ),
                                                ),
                                                IconButton(
                                                  visualDensity: VisualDensity.compact,
                                                  onPressed: () => Navigator.of(dCtx).pop(),
                                                  icon: const Icon(Icons.close_rounded, color: Color(0xFF64748B)),
                                                ),
                                              ],
                                            ),
                                            const SizedBox(height: 8),
                                            ClipRRect(
                                              borderRadius: BorderRadius.circular(12),
                                              child: Container(
                                                height: 240,
                                                width: double.infinity,
                                                color: const Color(0xFFF8FAFC),
                                                child: (cv.imageUrl ?? '').isNotEmpty
                                                    ? Image.network(cv.imageUrl!, fit: BoxFit.contain)
                                                    : const Center(child: Icon(Icons.palette_outlined, size: 54, color: Color(0xFF64748B))),
                                              ),
                                            ),
                                            if (cv.code.isNotEmpty || cv.group.isNotEmpty) ...[
                                              const SizedBox(height: 10),
                                              Row(
                                                mainAxisAlignment: MainAxisAlignment.center,
                                                children: [
                                                  if (cv.code.isNotEmpty)
                                                    Container(
                                                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                                      decoration: BoxDecoration(
                                                        color: const Color(0xFFF1F5F9),
                                                        borderRadius: BorderRadius.circular(999),
                                                      ),
                                                      child: Text(cv.code, style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Color(0xFF334155))),
                                                    ),
                                                  if (cv.code.isNotEmpty && cv.group.isNotEmpty) const SizedBox(width: 8),
                                                  if (cv.group.isNotEmpty)
                                                    Container(
                                                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                                      decoration: BoxDecoration(
                                                        color: const Color(0xFFEFF6FF),
                                                        borderRadius: BorderRadius.circular(999),
                                                      ),
                                                      child: Text(cv.group, style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8))),
                                                    ),
                                                ],
                                              ),
                                            ],
                                          ],
                                        ),
                                      ),
                                    ),
                                  );
                                },
                                child: Container(
                                  width: 90,
                                  padding: const EdgeInsets.all(6),
                                  decoration: BoxDecoration(
                                    color: const Color(0xFFF8FAFC),
                                    borderRadius: BorderRadius.circular(10),
                                    border: Border.all(color: const Color(0xFFE2E8F0)),
                                  ),
                                  child: Column(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      ClipRRect(
                                        borderRadius: BorderRadius.circular(7),
                                        child: Container(
                                          width: 78,
                                          height: 62,
                                          color: Colors.white,
                                          child: (cv.imageUrl ?? '').isNotEmpty
                                              ? Image.network(cv.imageUrl!, fit: BoxFit.cover)
                                              : const Icon(Icons.palette_outlined, size: 24, color: Color(0xFF64748B)),
                                        ),
                                      ),
                                      const SizedBox(height: 5),
                                      Row(
                                        mainAxisAlignment: MainAxisAlignment.center,
                                        children: [
                                          if (cv.swatchColorValue != null)
                                            Container(
                                              width: cv.isHexOnlyName ? 16 : 9,
                                              height: cv.isHexOnlyName ? 16 : 9,
                                              margin: cv.isHexOnlyName ? EdgeInsets.zero : const EdgeInsets.only(right: 4),
                                              decoration: BoxDecoration(
                                                color: Color(cv.swatchColorValue!),
                                                shape: BoxShape.circle,
                                                border: Border.all(color: const Color(0xFFCBD5E1), width: 0.8),
                                              ),
                                            ),
                                          if (!cv.isHexOnlyName)
                                            Flexible(
                                              child: Text(
                                                cv.name,
                                                maxLines: 1,
                                                overflow: TextOverflow.ellipsis,
                                                textAlign: TextAlign.center,
                                                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                                              ),
                                            ),
                                        ],
                                      ),
                                      if (cv.group.isNotEmpty)
                                        Text(
                                          cv.group,
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(fontSize: 9.5, color: Color(0xFF1D4ED8), fontWeight: FontWeight.w600),
                                        ),
                                    ],
                                  ),
                                ),
                              );
                            }).toList(),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],

                const SizedBox(height: 12),

                // Product Specifications
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  child: Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: const Color(0xFFE2E8F0)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'PRODUCT DETAILS',
                          style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.6),
                        ),
                        const SizedBox(height: 10),
                        _SpecRow('Size / Ratio', item.sizeRatios.isNotEmpty ? item.sizeRatios.join(' | ') : item.size),
                        _SpecRow('Pieces / Set', '$_pps pcs'),
                        if (_minSets > 1) _SpecRow('Min Order', '$_minSets sets ($_stepQty pcs)'),
                        if ((item.style ?? '').isNotEmpty) _SpecRow('Style', item.style!),
                        if ((item.fabric ?? '').isNotEmpty) _SpecRow('Fabric', item.fabric!),
                        if ((item.fit ?? '').isNotEmpty) _SpecRow('Fit', item.fit!),
                        if (item.colors.isNotEmpty) _SpecRow('Colors', item.colors.join(', ')),
                        if ((item.description ?? '').trim().isNotEmpty) ...[
                          const Divider(height: 18, color: Color(0xFFE2E8F0)),
                          Text(item.description!.trim(), style: const TextStyle(fontSize: 13, color: Color(0xFF334155), height: 1.45)),
                        ],
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
      bottomNavigationBar: widget.onQuantityChanged == null
          ? null
          : SafeArea(
              top: false,
              child: Container(
                padding: const EdgeInsets.fromLTRB(16, 10, 16, 14),
                decoration: const BoxDecoration(
                  color: Colors.white,
                  border: Border(top: BorderSide(color: Color(0xFFE2E8F0))),
                ),
                child: (_hasColorCombos || _hasMultipleRatios)
                    ? Row(
                        children: [
                          Expanded(
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  _hasColorCombos
                                      ? '$_qty pcs selected'
                                      : '$_totalRatioSets Sets ($_qty pcs)',
                                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF475569)),
                                ),
                                Text(
                                  '₹${(_qty * item.wholesalePrice).toStringAsFixed(0)}',
                                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8)),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            flex: 2,
                            child: FilledButton(
                              onPressed: (_hasColorCombos || meetsMin)
                                  ? () {
                                      if (_hasColorCombos) {
                                        final ratios = item.sizeRatios.isNotEmpty ? item.sizeRatios : [item.size];
                                        final out = <Map<String, dynamic>>[];
                                        for (final g in _comboGroups) {
                                          final setsMap = _comboRatioSets[g] ?? {};
                                          int pcs = 0;
                                          for (final r in ratios) {
                                            pcs += (setsMap[r] ?? 0) * item.configForRatio(r).piecesPerSet;
                                          }
                                          if (pcs <= 0) continue;
                                          final colors = item.colorVariants
                                              .where((v) => v.group == g)
                                              .map((v) => v.name)
                                              .toList();
                                          out.add({
                                            'comboLabel': '$g (${colors.length})',
                                            'colors': colors,
                                            'sizeRatioSets': setsMap,
                                            'pieces': pcs,
                                          });
                                        }
                                        widget.onComboSelectionsChanged?.call(out);
                                      } else {
                                        widget.onSizeRatioSetsChanged?.call(_ratioSets);
                                      }
                                      widget.onQuantityChanged?.call(_qty);
                                      Navigator.of(context).pop();
                                    }
                                  : null,
                              style: FilledButton.styleFrom(
                                backgroundColor: const Color(0xFF1D4ED8),
                                disabledBackgroundColor: const Color(0xFFCBD5E1),
                                padding: const EdgeInsets.symmetric(vertical: 14),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                              ),
                              child: Text(
                                (!_hasColorCombos && !meetsMin)
                                    ? 'Min $minErrorRequired sets ($minErrorRatio)'
                                    : _qty > 0
                                        ? 'ADD $_qty PCS TO CART'
                                        : 'DONE',
                                style: const TextStyle(fontWeight: FontWeight.w700),
                              ),
                            ),
                          ),
                        ],
                      )
                    : Row(
                        children: [
                          Container(
                            decoration: BoxDecoration(
                              color: const Color(0xFFF8FAFC),
                              borderRadius: BorderRadius.circular(10),
                              border: Border.all(color: const Color(0xFFE2E8F0)),
                            ),
                            child: Row(
                              children: [
                                IconButton(
                                  icon: const Icon(Icons.remove_rounded),
                                  onPressed: _qty > 0 ? () => _updateQty(false) : null,
                                ),
                                Text('$_qty', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                                IconButton(
                                  icon: const Icon(Icons.add_rounded, color: Color(0xFF1D4ED8)),
                                  onPressed: () => _updateQty(true),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: FilledButton(
                              onPressed: () {
                                if (_qty == 0) {
                                  _updateQty(true);
                                }
                                Navigator.of(context).pop();
                              },
                              style: FilledButton.styleFrom(
                                backgroundColor: const Color(0xFF1D4ED8),
                                padding: const EdgeInsets.symmetric(vertical: 14),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                              ),
                              child: Text(
                                _qty == 0 ? 'ADD $_stepQty PCS TO CART' : 'DONE ($_qty PCS)',
                                style: const TextStyle(fontWeight: FontWeight.w800),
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

class _SpecRow extends StatelessWidget {
  final String label;
  final String value;

  const _SpecRow(this.label, this.value);

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 110,
            child: Text(label, style: const TextStyle(fontSize: 12.5, color: Color(0xFF64748B))),
          ),
          Expanded(
            child: Text(value, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: Color(0xFF0F172A))),
          ),
        ],
      ),
    );
  }
}

import 'dart:async';
import 'dart:convert';
import 'dart:math' as math;
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';
import '../widgets/color_combo_picker_sheet.dart';
import '../widgets/redyon_sub_header.dart';
import 'product_detail_screen.dart';
import 'purchase_list_screen.dart';

class _PurchaseComboLine {
  final String comboKey;
  final String comboLabel;
  final Set<String> colors;
  final Map<String, int> sizeRatioSets;
  int pieces;

  _PurchaseComboLine({
    required this.comboKey,
    required this.comboLabel,
    required this.colors,
    Map<String, int>? sizeRatioSets,
    this.pieces = 0,
  }) : sizeRatioSets = sizeRatioSets ?? {};

  Map<String, dynamic> toJson() => {
        'comboKey': comboKey,
        'comboLabel': comboLabel,
        'colors': colors.toList(),
        'sizeRatioSets': sizeRatioSets,
        'pieces': pieces,
      };

  factory _PurchaseComboLine.fromJson(Map<String, dynamic> json) {
    final rawSets = json['sizeRatioSets'];
    final parsedSets = <String, int>{};
    if (rawSets is Map) {
      rawSets.forEach((k, v) {
        final iv = (v as num?)?.toInt() ?? 0;
        if (iv > 0) parsedSets[k.toString()] = iv;
      });
    }
    return _PurchaseComboLine(
      comboKey: (json['comboKey'] ?? 'default').toString(),
      comboLabel: (json['comboLabel'] ?? '').toString(),
      colors: (json['colors'] as List? ?? []).map((e) => e.toString()).toSet(),
      sizeRatioSets: parsedSets,
      pieces: (json['pieces'] as num?)?.toInt() ?? 0,
    );
  }
}

class MakePurchaseScreen extends StatefulWidget {
  final Map<String, dynamic>? initialPurchase;

  const MakePurchaseScreen({super.key, this.initialPurchase});

  @override
  State<MakePurchaseScreen> createState() => _MakePurchaseScreenState();
}

class _MakePurchaseScreenState extends State<MakePurchaseScreen> {
  int _step = 0; // 0: Catalog, 1: Review, 2: Success
  final TextEditingController _searchCtrl = TextEditingController();
  final TextEditingController _notesCtrl = TextEditingController();
  final ScrollController _scrollCtrl = ScrollController();

  String _query = '';
  String _categoryFilter = 'all';
  String _styleFilter = 'all';
  String _fabricFilter = 'all';
  String _sizeFilter = 'all';
  String _fitFilter = 'all';
  final int _columns = 2;
  int _visibleLimit = 20;
  int _lastFilteredCount = 0;
  bool _isLoadingMore = false;
  Timer? _loadMoreTimer;

  static const String _draftStorageKey = 'redyon_purchase_cart_draft';

  final Map<int, int> _cart = {};
  final Map<int, Map<String, int>> _selectedSizeRatioSets = {};
  final Map<int, Set<String>> _selectedColors = {};
  final Map<int, List<_PurchaseComboLine>> _comboLines = {};
  final Map<int, int> _previewColorIndex = {};
  int? _editingPurchaseId;
  bool _submitting = false;
  String? _confirmedPurchaseNo;

  bool get _hasFilters =>
      _categoryFilter != 'all' ||
      _styleFilter != 'all' ||
      _fabricFilter != 'all' ||
      _sizeFilter != 'all' ||
      _fitFilter != 'all';

  @override
  void initState() {
    super.initState();
    _scrollCtrl.addListener(_onScroll);
    final p = widget.initialPurchase;
    if (p != null) {
      _editingPurchaseId = (p['id'] as num?)?.toInt();
      final items = (p['items'] as List? ?? []).whereType<Map<String, dynamic>>();
      for (final li in items) {
        final cid = (li['clothing_item_id'] as num?)?.toInt() ??
            ((li['clothing_item'] as Map<String, dynamic>?)?['id'] as num?)?.toInt();
        final qty = (li['quantity'] as num?)?.toInt() ?? 0;
        if (cid != null && qty > 0) {
          _cart[cid] = qty;
        }
      }
      if ((p['notes'] ?? '').toString().trim().isNotEmpty) {
        _notesCtrl.text = p['notes'].toString();
      }
    }
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        context.read<DistributorProvider>().refreshAll();
        if (widget.initialPurchase == null) {
          _loadDraft();
        }
      }
    });
  }

  Future<void> _loadDraft() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final raw = prefs.getString(_draftStorageKey);
      if (raw == null || raw.isEmpty || !mounted) return;
      final map = jsonDecode(raw) as Map<String, dynamic>;
      final rawCart = map['cart'] as Map<String, dynamic>? ?? {};
      final rawLines = map['comboLines'] as Map<String, dynamic>? ?? {};
      final savedNotes = (map['notes'] ?? '').toString();

      setState(() {
        _cart.clear();
        rawCart.forEach((k, v) {
          final id = int.tryParse(k);
          final q = (v as num?)?.toInt() ?? 0;
          if (id != null && q > 0) _cart[id] = q;
        });
        _comboLines.clear();
        rawLines.forEach((k, v) {
          final id = int.tryParse(k);
          if (id != null && v is List) {
            final parsed = v
                .whereType<Map>()
                .map((e) => _PurchaseComboLine.fromJson(Map<String, dynamic>.from(e)))
                .where((l) => l.pieces > 0)
                .toList();
            if (parsed.isNotEmpty) {
              _comboLines[id] = parsed;
              _selectedColors[id] = parsed.last.colors;
            }
          }
        });
        _syncCartFromLines();
        if (savedNotes.isNotEmpty && _notesCtrl.text.isEmpty) {
          _notesCtrl.text = savedNotes;
        }
      });
    } catch (_) {}
  }

  Future<void> _saveDraft() async {
    if (_editingPurchaseId != null) return;
    try {
      final prefs = await SharedPreferences.getInstance();
      if (_cart.isEmpty && _comboLines.isEmpty) {
        await prefs.remove(_draftStorageKey);
        return;
      }
      final payload = {
        'cart': _cart.map((k, v) => MapEntry(k.toString(), v)),
        'comboLines': _comboLines.map(
          (k, v) => MapEntry(k.toString(), v.map((l) => l.toJson()).toList()),
        ),
        'notes': _notesCtrl.text,
      };
      await prefs.setString(_draftStorageKey, jsonEncode(payload));
    } catch (_) {}
  }

  Future<void> _clearDraft() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.remove(_draftStorageKey);
    } catch (_) {}
  }

  void _syncCartFromLines() {
    for (final entry in _comboLines.entries) {
      final total = entry.value.fold<int>(0, (s, l) => s + l.pieces);
      if (total <= 0) {
        _cart.remove(entry.key);
      } else {
        _cart[entry.key] = total;
      }
    }
    _comboLines.removeWhere((_, lines) => lines.every((l) => l.pieces <= 0));
  }

  String _comboKeyFor(Set<String> colors) {
    if (colors.isEmpty) return 'default';
    final sorted = colors.toList()..sort();
    return sorted.join('|');
  }

  String _comboLabelFor(ClothingItemModel item, Set<String> colors) {
    if (colors.isEmpty) return '';
    final groups = item.colorVariants.map((v) => v.group).where((g) => g.isNotEmpty).toSet();
    final matchedGroups = <String>[];
    for (final g in groups) {
      final members = item.colorVariants.where((v) => v.group == g).map((v) => v.name).toSet();
      if (members.isNotEmpty && members.every((m) => colors.contains(m))) {
        matchedGroups.add('$g (${members.length})');
      }
    }
    if (matchedGroups.isNotEmpty) return matchedGroups.join(' + ');
    return '${colors.length} Colors: ${colors.join(', ')}';
  }

  @override
  void dispose() {
    _loadMoreTimer?.cancel();
    _scrollCtrl.dispose();
    _searchCtrl.dispose();
    _notesCtrl.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_scrollCtrl.hasClients || _isLoadingMore) return;
    if (_visibleLimit >= _lastFilteredCount) return;
    if (_scrollCtrl.position.pixels >= _scrollCtrl.position.maxScrollExtent - 220) {
      setState(() => _isLoadingMore = true);
      _loadMoreTimer?.cancel();
      _loadMoreTimer = Timer(const Duration(milliseconds: 350), () {
        if (!mounted) return;
        setState(() {
          _visibleLimit += 20;
          _isLoadingMore = false;
        });
      });
    }
  }

  int get _totalPieces => _cart.values.fold<int>(0, (sum, q) => sum + q);

  double _totalAmount(List<ClothingItemModel> catalog) {
    double sum = 0;
    for (final item in catalog) {
      final q = _cart[item.id] ?? 0;
      if (q > 0) sum += q * item.wholesalePrice;
    }
    return sum;
  }

  String _buildPurchaseNotesWithBreakdown(List<ClothingItemModel> catalog) {
    final base = _notesCtrl.text.trim();
    final details = <String>[];
    for (final item in catalog) {
      final lines = _comboLines[item.id];
      if (lines == null || lines.isEmpty) continue;
      for (final line in lines) {
        if (line.pieces <= 0) continue;
        final parts = <String>[item.name];
        if (line.comboLabel.isNotEmpty) parts.add(line.comboLabel);
        if (line.sizeRatioSets.isNotEmpty) {
          final sr = line.sizeRatioSets.entries
              .where((e) => e.value > 0)
              .map((e) {
                final cfg = item.configForRatio(e.key);
                final pcs = e.value * cfg.piecesPerSet;
                return '${e.key}: ${e.value} sets ($pcs pcs)';
              })
              .join(', ');
          if (sr.isNotEmpty) parts.add(sr);
        }
        parts.add('Total: ${line.pieces} pcs');
        details.add('• ${parts.join(' | ')}');
      }
    }
    if (details.isEmpty) return base;
    final breakdown = '[Combo & Size Breakdown]\n${details.join('\n')}';
    return base.isEmpty ? breakdown : '$base\n\n$breakdown';
  }

  Future<void> _submitPurchase(DistributorProvider provider) async {
    final items = _cart.entries
        .where((e) => e.value > 0)
        .map((e) => {'clothing_item_id': e.key, 'quantity': e.value})
        .toList();
    if (items.isEmpty) return;

    final fullNotes = _buildPurchaseNotesWithBreakdown(provider.clothingItems);

    setState(() => _submitting = true);
    try {
      final res = _editingPurchaseId != null
          ? await provider.api.updatePurchase(
              purchaseId: _editingPurchaseId!,
              items: items,
              notes: fullNotes,
            )
          : await provider.api.createPurchase(
              items: items,
              notes: fullNotes,
            );
      final data = res['data'] as Map<String, dynamic>?;
      final purNo = data?['purchase_number']?.toString() ??
          widget.initialPurchase?['purchase_number']?.toString() ??
          'PUR-${DateTime.now().millisecondsSinceEpoch}';
      await _clearDraft();
      if (!mounted) return;
      setState(() {
        _confirmedPurchaseNo = purNo;
        _submitting = false;
        _step = 2;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() => _submitting = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString().replaceFirst('Exception: ', '')),
          backgroundColor: const Color(0xFFDC2626),
        ),
      );
    }
  }

  int _purchaseStepQty(ClothingItemModel item) {
    final pps = item.piecesPerSet > 0 ? item.piecesPerSet : 1;
    final minSets = item.minQty > 0 ? item.minQty : 1;
    return pps * minSets;
  }

  void _applyComboSelections(ClothingItemModel item, List<Map<String, dynamic>> selections) {
    setState(() {
      final nextLines = <_PurchaseComboLine>[];
      for (final sel in selections) {
        final colors = (sel['colors'] as List? ?? []).map((e) => e.toString()).toSet();
        final rawSets = sel['sizeRatioSets'] as Map? ?? {};
        final setsMap = <String, int>{};
        rawSets.forEach((k, v) {
          final iv = (v as num?)?.toInt() ?? 0;
          if (iv > 0) setsMap[k.toString()] = iv;
        });
        final pcs = (sel['pieces'] as num?)?.toInt() ?? 0;
        if (pcs > 0) {
          nextLines.add(_PurchaseComboLine(
            comboKey: _comboKeyFor(colors),
            comboLabel: (sel['comboLabel'] ?? '').toString(),
            colors: colors,
            sizeRatioSets: setsMap,
            pieces: pcs,
          ));
        }
      }
      if (nextLines.isEmpty) {
        _comboLines.remove(item.id);
        _cart.remove(item.id);
        _selectedColors.remove(item.id);
      } else {
        _comboLines[item.id] = nextLines;
        _selectedColors[item.id] = nextLines.last.colors;
        _syncCartFromLines();
      }
    });
    _saveDraft();
  }

  Future<void> _handleAddTap(ClothingItemModel item, int currentQty) async {
    final hasCombos = item.colorVariants.any((v) => v.group.isNotEmpty);
    final hasColorRule = item.colors.isNotEmpty && item.colorMode == 'min_colors';

    if (hasCombos) {
      final selections = await showComboAndSizePickerSheet(
        context: context,
        item: item,
        initialSelections: (_comboLines[item.id] ?? []).map((l) => l.toJson()).toList(),
      );
      if (selections == null || !mounted) return;
      _applyComboSelections(item, selections);
      return;
    }

    if (item.colorMode == 'all_compulsory' && item.colors.isNotEmpty) {
      _selectedColors[item.id] = item.colors.toSet();
    } else if (hasColorRule) {
      final picked = await showColorComboPickerSheet(
        context: context,
        item: item,
        initialSelection: currentQty == 0 ? (_selectedColors[item.id] ?? <String>{}) : <String>{},
        confirmButtonLabel: 'Apply Combo & Continue',
      );
      if (picked == null || !mounted) return;

      final key = _comboKeyFor(picked);
      final label = _comboLabelFor(item, picked);
      final lines = _comboLines.putIfAbsent(item.id, () => []);
      final existingIdx = lines.indexWhere((l) => l.comboKey == key);
      final _PurchaseComboLine targetLine;
      if (existingIdx >= 0) {
        targetLine = lines[existingIdx];
      } else {
        targetLine = _PurchaseComboLine(
          comboKey: key,
          comboLabel: label,
          colors: picked,
        );
        lines.add(targetLine);
      }
      setState(() => _selectedColors[item.id] = picked);

      if (item.sizeRatios.length > 1) {
        _openSizeRatioDrawer(item, targetLine: targetLine);
      } else {
        _stepSingleRatioLine(item, targetLine, true);
      }
      return;
    }

    if (!mounted) return;
    if (item.sizeRatios.length > 1) {
      _openSizeRatioDrawer(item);
      return;
    }
    _stepSingleRatioCart(item, currentQty, true);
  }

  void _stepSingleRatioLine(ClothingItemModel item, _PurchaseComboLine line, bool increment) {
    final pps = item.piecesPerSet > 0 ? item.piecesPerSet : 1;
    final hasCombos = item.colorVariants.any((v) => v.group.isNotEmpty);
    final selectedCount = line.colors.length;
    final minPcs = (hasCombos && selectedCount > 0)
        ? (selectedCount * pps)
        : _purchaseStepQty(item);
    final stepAmt = (hasCombos && selectedCount > 0) ? minPcs : pps;
    final int next;
    if (increment) {
      next = line.pieces == 0 ? minPcs : line.pieces + stepAmt;
      if (!item.isForwardItem && item.sizeRatioDetails.isNotEmpty && item.sizeRatios.length <= 1) {
        final cfg = item.configForRatio(item.sizeRatios.first);
        final maxPcs = cfg.availableSets * cfg.piecesPerSet;
        final otherPcs = (_comboLines[item.id] ?? [])
            .where((l) => l != line)
            .fold<int>(0, (s, l) => s + l.pieces);
        if (otherPcs + next > maxPcs) {
          ScaffoldMessenger.of(context)
            ..hideCurrentSnackBar()
            ..showSnackBar(
              SnackBar(
                content: Text('Only $maxPcs pcs (${cfg.availableSets} sets) available'),
                duration: const Duration(seconds: 2),
              ),
            );
          return;
        }
      }
    } else {
      next = line.pieces <= minPcs ? 0 : line.pieces - stepAmt;
    }
    setState(() {
      line.pieces = next;
      if (next <= 0) {
        _comboLines[item.id]?.remove(line);
      }
      _syncCartFromLines();
    });
    _saveDraft();
  }

  void _stepSingleRatioCart(ClothingItemModel item, int currentQty, bool increment) {
    final pps = item.piecesPerSet > 0 ? item.piecesPerSet : 1;
    final hasCombos = item.colorVariants.any((v) => v.group.isNotEmpty);
    final selectedCount = _selectedColors[item.id]?.length ?? 0;
    final minPcs = (hasCombos && selectedCount > 0)
        ? (selectedCount * pps)
        : _purchaseStepQty(item);
    final int next;
    if (increment) {
      next = currentQty == 0 ? minPcs : currentQty + pps;
      if (!item.isForwardItem && item.sizeRatioDetails.isNotEmpty && item.sizeRatios.length <= 1) {
        final cfg = item.configForRatio(item.sizeRatios.first);
        final maxPcs = cfg.availableSets * cfg.piecesPerSet;
        if (next > maxPcs) {
          ScaffoldMessenger.of(context)
            ..hideCurrentSnackBar()
            ..showSnackBar(
              SnackBar(
                content: Text('Only $maxPcs pcs (${cfg.availableSets} sets) available'),
                duration: const Duration(seconds: 2),
              ),
            );
          return;
        }
      }
    } else {
      next = currentQty <= minPcs ? 0 : currentQty - pps;
    }
    setState(() {
      if (next <= 0) {
        _cart.remove(item.id);
      } else {
        _cart[item.id] = next;
      }
    });
    _saveDraft();
  }

  void _openSizeRatioDrawer(ClothingItemModel item, {_PurchaseComboLine? targetLine}) {
    final ratios = item.sizeRatios.isNotEmpty ? item.sizeRatios : [item.size];
    final hasCombos = item.colorVariants.any((v) => v.group.isNotEmpty);
    final selectedComboCount = targetLine != null
        ? targetLine.colors.length
        : (_selectedColors[item.id]?.length ?? 0);
    int effectiveMinFor(SizeRatioConfig cfg) =>
        (hasCombos && selectedComboCount > 0) ? selectedComboCount : cfg.minQty;
    final existingSets = Map<String, int>.from(
      targetLine != null ? targetLine.sizeRatioSets : (_selectedSizeRatioSets[item.id] ?? {}),
    );
    for (final r in ratios) {
      existingSets.putIfAbsent(r, () => 0);
    }

    showGeneralDialog<void>(
      context: context,
      barrierDismissible: true,
      barrierLabel: 'Close Size Set Drawer',
      barrierColor: Colors.black.withValues(alpha: 0.45),
      transitionDuration: const Duration(milliseconds: 260),
      pageBuilder: (dialogCtx, _, _) {
        return Align(
          alignment: Alignment.centerRight,
          child: Material(
            color: Colors.white,
            borderRadius: const BorderRadius.horizontal(left: Radius.circular(20)),
            child: SizedBox(
              width: math.min(MediaQuery.of(context).size.width * 0.84, 340),
              height: double.infinity,
              child: SafeArea(
                child: StatefulBuilder(
                  builder: (ctx, setDrawerState) {
                    final totalSets = existingSets.values.fold<int>(0, (sum, v) => sum + v);
                    int totalPcs = 0;
                    String? minErrorRatio;
                    int minErrorRequired = 1;
                    for (final r in ratios) {
                      final s = existingSets[r] ?? 0;
                      final cfg = item.configForRatio(r);
                      final reqMin = effectiveMinFor(cfg);
                      totalPcs += s * cfg.piecesPerSet;
                      if (s > 0 && s < reqMin && minErrorRatio == null) {
                        minErrorRatio = r;
                        minErrorRequired = reqMin;
                      }
                    }
                    final totalAmount = totalPcs * item.wholesalePrice;
                    final meetsMin = minErrorRatio == null;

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
                                      style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w600, color: Color(0xFF0F172A)),
                                    ),
                                    const SizedBox(height: 2),
                                    Text(
                                      '₹${item.wholesalePrice.toStringAsFixed(0)}/pc',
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
                            itemCount: ratios.length,
                            separatorBuilder: (_, _) => const SizedBox(height: 10),
                            itemBuilder: (_, idx) {
                              final ratio = ratios[idx];
                              final cfg = item.configForRatio(ratio);
                              final reqMin = effectiveMinFor(cfg);
                              final sets = existingSets[ratio] ?? 0;
                              final pcs = sets * cfg.piecesPerSet;
                              final linePrice = pcs * item.wholesalePrice;

                              return Container(
                                padding: const EdgeInsets.all(12),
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
                                                : '₹${item.wholesalePrice.toStringAsFixed(0)}/pc • ${cfg.piecesPerSet} pcs/set${reqMin > 1 ? ' • Min ${reqMin * cfg.piecesPerSet} pcs' : ''}${!item.isForwardItem && item.sizeRatioDetails.isNotEmpty ? ' • Avail ${cfg.availableSets * cfg.piecesPerSet} pcs' : ''}',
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
                                                ? () => setDrawerState(() {
                                                      existingSets[ratio] = sets <= reqMin ? 0 : sets - 1;
                                                    })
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
                                              final nextSets = (sets == 0 && reqMin > 1) ? reqMin : sets + 1;
                                              if (!item.isForwardItem && item.sizeRatioDetails.isNotEmpty && nextSets > cfg.availableSets) {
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
                                              setDrawerState(() {
                                                existingSets[ratio] = nextSets;
                                              });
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
                            },
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
                          decoration: const BoxDecoration(
                            color: Colors.white,
                            border: Border(top: BorderSide(color: Color(0xFFE2E8F0))),
                          ),
                          child: Column(
                            children: [
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  Text(
                                    '$totalSets Sets ($totalPcs pcs)',
                                    style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Color(0xFF475569)),
                                  ),
                                  Text(
                                    '₹${totalAmount.toStringAsFixed(0)}',
                                    style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8)),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 10),
                              SizedBox(
                                width: double.infinity,
                                height: 44,
                                child: FilledButton(
                                  onPressed: meetsMin
                                      ? () {
                                          setState(() {
                                            if (targetLine != null) {
                                              targetLine.sizeRatioSets
                                                ..clear()
                                                ..addAll(existingSets);
                                              targetLine.pieces = totalPcs;
                                              if (totalPcs <= 0) {
                                                _comboLines[item.id]?.remove(targetLine);
                                              }
                                              _syncCartFromLines();
                                            } else {
                                              _selectedSizeRatioSets[item.id] = existingSets;
                                              if (totalPcs <= 0) {
                                                _cart.remove(item.id);
                                                _selectedSizeRatioSets.remove(item.id);
                                              } else {
                                                _cart[item.id] = totalPcs;
                                              }
                                            }
                                            if (_cart.isEmpty && _step == 1) {
                                              _step = 0;
                                            }
                                          });
                                          _saveDraft();
                                          Navigator.of(dialogCtx).pop();
                                        }
                                      : null,
                                  style: FilledButton.styleFrom(
                                    backgroundColor: const Color(0xFF1D4ED8),
                                    disabledBackgroundColor: const Color(0xFFCBD5E1),
                                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                  ),
                                  child: Text(
                                    !meetsMin
                                        ? 'Min $minErrorRequired sets required ($minErrorRatio)'
                                        : totalPcs > 0
                                            ? 'Add $totalPcs pcs to Purchase'
                                            : 'Done',
                                    style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w600),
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
      transitionBuilder: (_, anim, _, child) {
        return SlideTransition(
          position: Tween<Offset>(begin: const Offset(1, 0), end: Offset.zero).animate(
            CurvedAnimation(parent: anim, curve: Curves.easeOutCubic),
          ),
          child: child,
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final catalog = provider.clothingItems;

    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          RedyonSubHeader(
            title: _step == 0
                ? 'Make Purchase'
                : _step == 1
                    ? 'Review Purchase'
                    : 'Thank You',
            icon: Icons.add_shopping_cart_rounded,
            iconColor: const Color(0xFFEA580C),
            iconBgColor: const Color(0xFFFFF7ED),
            onBack: () {
              if (_step == 1) {
                setState(() => _step = 0);
              } else {
                Navigator.of(context).pop();
              }
            },
            trailing: _step < 2
                ? Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                    decoration: BoxDecoration(
                      color: const Color(0xFFEFF6FF),
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      '$_totalPieces pcs',
                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8)),
                    ),
                  )
                : null,
          ),
          Expanded(
            child: _step == 0
                ? _buildCatalogStep(provider, catalog)
                : _step == 1
                    ? _buildReviewStep(catalog)
                    : _buildSuccessStep(catalog),
          ),
        ],
      ),
      bottomNavigationBar: _step == 2
          ? null
          : _buildBottomBar(provider, catalog),
    );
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

  void _openProductFilterSheet(List<ClothingItemModel> catalog) {
    final categories = catalog.map((e) => e.category).where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
    final styles = catalog.map((e) => e.style ?? '').where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
    final fabrics = catalog.map((e) => e.fabric ?? '').where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
    final sizes = catalog.map((e) => e.size).where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
    final fits = catalog.map((e) => e.fit ?? '').where((e) => e.trim().isNotEmpty).toSet().toList()..sort();

    String draftCategory = _categoryFilter;
    String draftStyle = _styleFilter;
    String draftFabric = _fabricFilter;
    String draftSize = _sizeFilter;
    String draftFit = _fitFilter;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          Widget buildDropdownSection(String title, String allLabel, List<String> options, String current, ValueChanged<String> onPick) {
            if (options.isEmpty) return const SizedBox.shrink();
            return Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B), letterSpacing: 0.8),
                ),
                const SizedBox(height: 8),
                _buildCleanDropdownField(
                  value: current,
                  options: [
                    ('all', allLabel),
                    ...options.map((opt) => (opt, opt)),
                  ],
                  onChanged: (val) => setSheetState(() => onPick(val)),
                ),
                const SizedBox(height: 16),
              ],
            );
          }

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
                        buildDropdownSection('CATEGORY', 'All Categories', categories, draftCategory, (v) => draftCategory = v),
                        buildDropdownSection('STYLE', 'All Styles', styles, draftStyle, (v) => draftStyle = v),
                        buildDropdownSection('FABRIC', 'All Fabrics', fabrics, draftFabric, (v) => draftFabric = v),
                        buildDropdownSection('SIZE RATIO', 'All Sizes', sizes, draftSize, (v) => draftSize = v),
                        buildDropdownSection('FIT', 'All Fits', fits, draftFit, (v) => draftFit = v),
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
                                _styleFilter = 'all';
                                _fabricFilter = 'all';
                                _sizeFilter = 'all';
                                _fitFilter = 'all';
                              });
                              Navigator.of(ctx).pop();
                            },
                            child: const Text('Reset', style: TextStyle(fontWeight: FontWeight.w600)),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: FilledButton(
                            onPressed: () {
                              setState(() {
                                _categoryFilter = draftCategory;
                                _styleFilter = draftStyle;
                                _fabricFilter = draftFabric;
                                _sizeFilter = draftSize;
                                _fitFilter = draftFit;
                              });
                              Navigator.of(ctx).pop();
                            },
                            style: FilledButton.styleFrom(backgroundColor: const Color(0xFF1D4ED8)),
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

  Widget _buildCatalogStep(DistributorProvider provider, List<ClothingItemModel> catalog) {
    final q = _query.trim().toLowerCase();
    final filtered = catalog.where((item) {
      if (_categoryFilter != 'all' && item.category != _categoryFilter) return false;
      if (_styleFilter != 'all' && (item.style ?? '').trim() != _styleFilter) return false;
      if (_fabricFilter != 'all' && (item.fabric ?? '').trim() != _fabricFilter) return false;
      if (_sizeFilter != 'all' && item.size != _sizeFilter) return false;
      if (_fitFilter != 'all' && (item.fit ?? '').trim() != _fitFilter) return false;
      if (q.isEmpty) return true;
      return item.name.toLowerCase().contains(q) ||
          item.sku.toLowerCase().contains(q) ||
          item.category.toLowerCase().contains(q) ||
          (item.fabric ?? '').toLowerCase().contains(q) ||
          (item.color ?? '').toLowerCase().contains(q);
    }).toList();

    _lastFilteredCount = filtered.length;
    final visibleCount = math.min(_visibleLimit, filtered.length);
    final hasMore = visibleCount < filtered.length;
    final totalItems = visibleCount + (_isLoadingMore && hasMore ? _columns : 0);

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(14, 10, 14, 8),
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
                    onChanged: (v) => setState(() {
                      _query = v;
                      _visibleLimit = 20;
                    }),
                    style: const TextStyle(fontSize: 13.5, color: Color(0xFF1E293B)),
                    decoration: InputDecoration(
                      hintText: 'Search factory products, SKU...',
                      hintStyle: const TextStyle(fontSize: 13, color: Color(0xFF94A3B8)),
                      border: InputBorder.none,
                      isDense: true,
                      suffixIcon: _query.isNotEmpty
                          ? IconButton(
                              icon: const Icon(Icons.close_rounded, size: 18, color: Color(0xFF94A3B8)),
                              onPressed: () {
                                _searchCtrl.clear();
                                setState(() {
                                  _query = '';
                                  _visibleLimit = 20;
                                });
                              },
                            )
                          : null,
                    ),
                  ),
                ),
                Container(height: 22, width: 1, color: const Color(0xFFE2E8F0)),
                IconButton(
                  tooltip: 'Filter Products',
                  onPressed: () => _openProductFilterSheet(catalog),
                  icon: Icon(
                    Icons.filter_alt_rounded,
                    size: 20,
                    color: _hasFilters ? const Color(0xFF1D4ED8) : const Color(0xFF475569),
                  ),
                ),
              ],
            ),
          ),
        ),
        Expanded(
          child: (provider.isLoading && catalog.isEmpty)
              ? GridView.builder(
                  padding: const EdgeInsets.fromLTRB(14, 4, 14, 18),
                  gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                    crossAxisCount: _columns,
                    crossAxisSpacing: 10,
                    mainAxisSpacing: 10,
                    childAspectRatio: _columns == 1 ? 1.05 : _columns == 2 ? 0.54 : 0.46,
                  ),
                  itemCount: 6,
                  itemBuilder: (_, _) => const _PurchaseSkeletonCard(),
                )
              : filtered.isEmpty
                  ? const Center(
                      child: Text('No products found in factory catalog.', style: TextStyle(color: Color(0xFF64748B))),
                    )
                  : GridView.builder(
                      controller: _scrollCtrl,
                      padding: const EdgeInsets.fromLTRB(14, 4, 14, 18),
                      gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                        crossAxisCount: _columns,
                        crossAxisSpacing: 10,
                        mainAxisSpacing: 10,
                        childAspectRatio: _columns == 1 ? 1.05 : _columns == 2 ? 0.54 : 0.46,
                      ),
                      itemCount: totalItems,
                      itemBuilder: (_, i) {
                        if (i >= visibleCount) {
                          return const _PurchaseSkeletonCard();
                        }
                        final item = filtered[i];
                        final qty = _cart[item.id] ?? 0;
                        final isCompact = _columns == 3;

                        return Container(
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(14),
                            border: Border.all(
                              color: qty > 0 ? const Color(0xFF1D4ED8) : const Color(0xFFE2E8F0),
                              width: qty > 0 ? 1.4 : 1.0,
                            ),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Expanded(
                                child: GestureDetector(
                                  onTap: () => Navigator.of(context).push(
                                    MaterialPageRoute(
                                      builder: (_) => ProductDetailScreen(
                                        item: item,
                                        currentQty: qty,
                                        initialSizeRatioSets: _selectedSizeRatioSets[item.id],
                                        initialComboSelections: (_comboLines[item.id] ?? [])
                                            .map((l) => l.toJson())
                                            .toList(),
                                        onComboSelectionsChanged: (selections) =>
                                            _applyComboSelections(item, selections),
                                        onSizeRatioSetsChanged: (sets) {
                                          setState(() => _selectedSizeRatioSets[item.id] = sets);
                                          _saveDraft();
                                        },
                                        onQuantityChanged: (newQty) {
                                          if (item.colorVariants.any((v) => v.group.isNotEmpty)) {
                                            return;
                                          }
                                          setState(() {
                                            if (newQty <= 0) {
                                              _cart.remove(item.id);
                                            } else {
                                              _cart[item.id] = newQty;
                                            }
                                          });
                                          _saveDraft();
                                        },
                                      ),
                                    ),
                                  ),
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
                                      child: Builder(
                                        builder: (_) {
                                          final pIdx = _previewColorIndex[item.id];
                                          final selectedUrl = (pIdx != null &&
                                                  pIdx >= 0 &&
                                                  pIdx < item.colorVariants.length &&
                                                  (item.colorVariants[pIdx].imageUrl ?? '').trim().isNotEmpty)
                                              ? item.colorVariants[pIdx].imageUrl!.trim()
                                              : (item.imageUrl ?? '').trim();
                                          return selectedUrl.isNotEmpty
                                              ? Image.network(
                                                  selectedUrl,
                                                  fit: BoxFit.cover,
                                                  errorBuilder: (_, _, _) => const Center(
                                                    child: Icon(Icons.checkroom_rounded, size: 42, color: Color(0xFF2E5AAC)),
                                                  ),
                                                )
                                              : const Center(
                                                  child: Icon(Icons.checkroom_rounded, size: 42, color: Color(0xFF2E5AAC)),
                                                );
                                        },
                                      ),
                                    ),
                                  ],
                                  ),
                                ),
                              ),
                              Padding(
                                padding: EdgeInsets.fromLTRB(isCompact ? 6 : 10, 2, isCompact ? 6 : 10, isCompact ? 6 : 8),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      item.name,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(fontSize: isCompact ? 11.5 : 13, fontWeight: FontWeight.w700, color: const Color(0xFF0F172A)),
                                    ),
                                    if (item.colorVariants.isNotEmpty) ...[
                                      const SizedBox(height: 5),
                                      Wrap(
                                        spacing: 5,
                                        runSpacing: 4,
                                        children: [
                                          for (int cIdx = 0; cIdx < math.min(8, item.colorVariants.length); cIdx++)
                                            GestureDetector(
                                              onTap: () => setState(() => _previewColorIndex[item.id] = cIdx),
                                              child: Container(
                                                padding: const EdgeInsets.all(2),
                                                decoration: BoxDecoration(
                                                  shape: BoxShape.circle,
                                                  border: Border.all(
                                                    color: (_previewColorIndex[item.id] ?? 0) == cIdx
                                                        ? const Color(0xFF0F172A)
                                                        : const Color(0xFFE2E8F0),
                                                    width: (_previewColorIndex[item.id] ?? 0) == cIdx ? 1.8 : 0.8,
                                                  ),
                                                ),
                                                child: Container(
                                                  width: isCompact ? 11 : 13,
                                                  height: isCompact ? 11 : 13,
                                                  decoration: BoxDecoration(
                                                    color: item.colorVariants[cIdx].swatchColorValue != null
                                                        ? Color(item.colorVariants[cIdx].swatchColorValue!)
                                                        : const Color(0xFF64748B),
                                                    shape: BoxShape.circle,
                                                  ),
                                                ),
                                              ),
                                            ),
                                        ],
                                      ),
                                    ],
                                    const SizedBox(height: 4),
                                    Text(
                                      '₹${item.wholesalePrice.toStringAsFixed(0)}',
                                      style: TextStyle(fontSize: isCompact ? 10.5 : 12, fontWeight: FontWeight.w800, color: const Color(0xFF1D4ED8)),
                                    ),
                                    if (item.colorVariants.any((v) => v.group.isNotEmpty) || item.colorMode == 'min_colors') ...[
                                      const SizedBox(height: 3),
                                      InkWell(
                                        onTap: () async {
                                          final picked = await showColorComboPickerSheet(
                                            context: context,
                                            item: item,
                                            initialSelection: _selectedColors[item.id] ?? <String>{},
                                            confirmButtonLabel: 'Save Color Combo',
                                          );
                                          if (picked != null && mounted) {
                                            setState(() => _selectedColors[item.id] = picked);
                                          }
                                        },
                                        child: Text(
                                          (_selectedColors[item.id]?.isNotEmpty ?? false)
                                              ? '${_selectedColors[item.id]!.length} Colors Selected'
                                              : 'Select Color Combo',
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: TextStyle(
                                            fontSize: isCompact ? 9.5 : 10.5,
                                            fontWeight: FontWeight.w600,
                                            color: (_selectedColors[item.id]?.isNotEmpty ?? false)
                                                ? const Color(0xFF059669)
                                                : const Color(0xFF64748B),
                                          ),
                                        ),
                                      ),
                                    ],
                                    const SizedBox(height: 6),
                                    Container(
                                      height: isCompact ? 28 : 32,
                                      decoration: BoxDecoration(
                                        color: const Color(0xFFF8FAFC),
                                        borderRadius: BorderRadius.circular(8),
                                        border: Border.all(color: const Color(0xFFE2E8F0)),
                                      ),
                                      child: Row(
                                        children: [
                                          Expanded(
                                            child: InkWell(
                                              onTap: () {
                                                if (qty <= 0) return;
                                                if (item.colorVariants.any((v) => v.group.isNotEmpty)) {
                                                  _handleAddTap(item, qty);
                                                  return;
                                                }
                                                final lines = _comboLines[item.id] ?? [];
                                                if (lines.length > 1) {
                                                  _handleAddTap(item, qty);
                                                  return;
                                                }
                                                if (item.sizeRatios.length > 1) {
                                                  _openSizeRatioDrawer(
                                                    item,
                                                    targetLine: lines.isNotEmpty ? lines.first : null,
                                                  );
                                                  return;
                                                }
                                                if (lines.isNotEmpty) {
                                                  _stepSingleRatioLine(item, lines.first, false);
                                                } else {
                                                  _stepSingleRatioCart(item, qty, false);
                                                }
                                              },
                                              child: const Center(child: Icon(Icons.remove_rounded, size: 16, color: Color(0xFF475569))),
                                            ),
                                          ),
                                          Expanded(
                                            child: InkWell(
                                              onTap: () {
                                                final hasCombos = item.colorVariants.any((v) => v.group.isNotEmpty);
                                                final lines = _comboLines[item.id] ?? [];
                                                if (hasCombos || item.colorMode == 'min_colors') {
                                                  if (lines.length == 1 && item.sizeRatios.length > 1) {
                                                    _openSizeRatioDrawer(item, targetLine: lines.first);
                                                  } else {
                                                    _handleAddTap(item, qty);
                                                  }
                                                  return;
                                                }
                                                if (item.sizeRatios.length > 1) {
                                                  _openSizeRatioDrawer(item);
                                                }
                                              },
                                              child: Center(
                                                child: Text(
                                                  qty > 0 ? '$qty pcs' : '0',
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: TextStyle(fontSize: isCompact ? 10.5 : 12, fontWeight: FontWeight.w800, color: qty > 0 ? const Color(0xFF1D4ED8) : const Color(0xFF0F172A)),
                                                ),
                                              ),
                                            ),
                                          ),
                                          Expanded(
                                            child: InkWell(
                                              onTap: () => _handleAddTap(item, qty),
                                              child: const Center(child: Icon(Icons.add_rounded, size: 16, color: Color(0xFF1D4ED8))),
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

  void _showReviewLineDetailsDialog(
    ClothingItemModel item,
    _PurchaseComboLine? line,
    int qty,
  ) {
    final lineTotal = qty * item.wholesalePrice;
    showDialog<void>(
      context: context,
      builder: (dCtx) => Dialog(
        backgroundColor: Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        child: ConstrainedBox(
          constraints: BoxConstraints(maxHeight: MediaQuery.of(context).size.height * 0.78),
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    ClipRRect(
                      borderRadius: BorderRadius.circular(10),
                      child: Container(
                        width: 48,
                        height: 48,
                        color: const Color(0xFFF1F5F9),
                        child: (item.imageUrl ?? '').isNotEmpty
                            ? Image.network(item.imageUrl!, fit: BoxFit.cover)
                            : const Icon(Icons.checkroom_rounded, color: Color(0xFF2E5AAC)),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            item.name,
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                          ),
                          Text(
                            '₹${item.wholesalePrice.toStringAsFixed(0)}/pc • $qty pcs • ₹${lineTotal.toStringAsFixed(0)}',
                            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8)),
                          ),
                        ],
                      ),
                    ),
                    IconButton(
                      visualDensity: VisualDensity.compact,
                      onPressed: () => Navigator.of(dCtx).pop(),
                      icon: const Icon(Icons.close_rounded, color: Color(0xFF64748B)),
                    ),
                  ],
                ),
                const Divider(height: 20, color: Color(0xFFE2E8F0)),
                Flexible(
                  child: SingleChildScrollView(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        if (line != null && line.comboLabel.isNotEmpty) ...[
                          Text(
                            'COMBO: ${line.comboLabel}',
                            style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF059669)),
                          ),
                          const SizedBox(height: 8),
                          Wrap(
                            spacing: 8,
                            runSpacing: 8,
                            children: line.colors.map((cName) {
                              final matched = item.colorVariants.where((v) => v.name == cName);
                              final cv = matched.isNotEmpty ? matched.first : null;
                              final swatch = cv?.swatchColorValue;
                              final hideText = cv?.isHexOnlyName ?? (cName.startsWith('#') && cName.length == 7);
                              return Container(
                                width: 72,
                                padding: const EdgeInsets.all(5),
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
                                        width: 60,
                                        height: 48,
                                        color: Colors.white,
                                        child: (cv?.imageUrl ?? '').isNotEmpty
                                            ? Image.network(cv!.imageUrl!, fit: BoxFit.cover)
                                            : const Icon(Icons.palette_outlined, size: 20, color: Color(0xFF64748B)),
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    Row(
                                      mainAxisAlignment: MainAxisAlignment.center,
                                      children: [
                                        if (swatch != null)
                                          Container(
                                            width: hideText ? 12 : 8,
                                            height: hideText ? 12 : 8,
                                            margin: hideText ? EdgeInsets.zero : const EdgeInsets.only(right: 3),
                                            decoration: BoxDecoration(
                                              color: Color(swatch),
                                              shape: BoxShape.circle,
                                              border: Border.all(color: const Color(0xFFCBD5E1), width: 0.6),
                                            ),
                                          ),
                                        if (!hideText)
                                          Flexible(
                                            child: Text(
                                              cName,
                                              maxLines: 1,
                                              overflow: TextOverflow.ellipsis,
                                              style: const TextStyle(fontSize: 9.5, fontWeight: FontWeight.w600),
                                            ),
                                          ),
                                      ],
                                    ),
                                  ],
                                ),
                              );
                            }).toList(),
                          ),
                          const SizedBox(height: 14),
                        ],
                        if (line != null && line.sizeRatioSets.isNotEmpty) ...[
                          const Text(
                            'SIZE RATIOS',
                            style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF64748B)),
                          ),
                          const SizedBox(height: 6),
                          ...line.sizeRatioSets.entries.where((e) => e.value > 0).map((e) {
                            final cfg = item.configForRatio(e.key);
                            final pcs = e.value * cfg.piecesPerSet;
                            return Padding(
                              padding: const EdgeInsets.only(bottom: 4),
                              child: Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  Text('${e.key} (${cfg.piecesPerSet} pcs/set)', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600)),
                                  Text('${e.value} sets ($pcs pcs)', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8))),
                                ],
                              ),
                            );
                          }),
                        ],
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton(
                    onPressed: () => Navigator.of(dCtx).pop(),
                    style: FilledButton.styleFrom(backgroundColor: const Color(0xFF1D4ED8)),
                    child: const Text('OK', style: TextStyle(fontWeight: FontWeight.w700)),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildReviewStep(List<ClothingItemModel> catalog) {
    final selected = catalog.where((c) => (_cart[c.id] ?? 0) > 0).toList();
    final totalAmt = _totalAmount(catalog);
    final reviewRows = <(ClothingItemModel, _PurchaseComboLine?)>[];
    for (final item in selected) {
      final lines = (_comboLines[item.id] ?? []).where((l) => l.pieces > 0).toList();
      if (lines.isNotEmpty) {
        for (final line in lines) {
          reviewRows.add((item, line));
        }
      } else {
        reviewRows.add((item, null));
      }
    }

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
      children: [
        ...reviewRows.map((row) {
          final item = row.$1;
          final line = row.$2;
          final qty = line != null ? line.pieces : (_cart[item.id] ?? 0);
          final lineTotal = qty * item.wholesalePrice;
          final hasCombos = item.colorVariants.any((v) => v.group.isNotEmpty);
          final ratioEntries = line != null && line.sizeRatioSets.isNotEmpty
              ? line.sizeRatioSets.entries.where((e) => e.value > 0).toList()
              : <MapEntry<String, int>>[];

          Future<void> openReviewEditor() async {
            if (hasCombos) {
              await _handleAddTap(item, qty);
              if (mounted && _cart.isEmpty) setState(() => _step = 0);
              return;
            }
            if (item.sizeRatios.length > 1) {
              _openSizeRatioDrawer(item, targetLine: line);
            }
          }

          return Container(
            margin: const EdgeInsets.only(bottom: 12),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: const Color(0xFFE2E8F0)),
              boxShadow: [
                BoxShadow(
                  color: const Color(0xFF0F172A).withValues(alpha: 0.03),
                  blurRadius: 10,
                  offset: const Offset(0, 3),
                ),
              ],
            ),
            child: InkWell(
              borderRadius: BorderRadius.circular(16),
              onTap: (hasCombos || item.sizeRatios.length > 1) ? openReviewEditor : null,
              child: Padding(
                padding: const EdgeInsets.all(14),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        ClipRRect(
                          borderRadius: BorderRadius.circular(11),
                          child: Container(
                            width: 60,
                            height: 60,
                            color: const Color(0xFFF1F5F9),
                            child: (item.imageUrl ?? '').isNotEmpty
                                ? Image.network(item.imageUrl!, fit: BoxFit.cover)
                                : const Icon(Icons.checkroom_rounded, color: Color(0xFF2E5AAC)),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                item.name,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                '₹${item.wholesalePrice.toStringAsFixed(0)} / pc',
                                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF64748B)),
                              ),
                              if (line != null && line.comboLabel.isNotEmpty) ...[
                                const SizedBox(height: 6),
                                Wrap(
                                  spacing: 5,
                                  runSpacing: 4,
                                  crossAxisAlignment: WrapCrossAlignment.center,
                                  children: [
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                      decoration: BoxDecoration(
                                        color: const Color(0xFFECFDF5),
                                        borderRadius: BorderRadius.circular(6),
                                      ),
                                      child: Text(
                                        line.comboLabel,
                                        style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: Color(0xFF059669)),
                                      ),
                                    ),
                                    ...line.colors.map((cName) {
                                      final matched = item.colorVariants.where((v) => v.name == cName);
                                      final variant = matched.isNotEmpty ? matched.first : null;
                                      final swatchVal = variant?.swatchColorValue;
                                      final hideText = variant?.isHexOnlyName ?? (cName.startsWith('#') && cName.length == 7);
                                      return Container(
                                        padding: EdgeInsets.symmetric(horizontal: hideText ? 3 : 5, vertical: 2),
                                        decoration: BoxDecoration(
                                          color: const Color(0xFFF1F5F9),
                                          borderRadius: BorderRadius.circular(999),
                                        ),
                                        child: Row(
                                          mainAxisSize: MainAxisSize.min,
                                          children: [
                                            if (swatchVal != null)
                                              Container(
                                                width: hideText ? 12 : 8,
                                                height: hideText ? 12 : 8,
                                                margin: hideText ? EdgeInsets.zero : const EdgeInsets.only(right: 3),
                                                decoration: BoxDecoration(
                                                  color: Color(swatchVal),
                                                  shape: BoxShape.circle,
                                                  border: Border.all(color: const Color(0xFFCBD5E1), width: 0.6),
                                                ),
                                              ),
                                            if (!hideText)
                                              Text(cName, style: const TextStyle(fontSize: 9.5, fontWeight: FontWeight.w600, color: Color(0xFF334155))),
                                          ],
                                        ),
                                      );
                                    }),
                                  ],
                                ),
                              ],
                            ],
                          ),
                        ),
                        Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            IconButton(
                              visualDensity: VisualDensity.compact,
                              padding: EdgeInsets.zero,
                              constraints: const BoxConstraints(minWidth: 30, minHeight: 30),
                              tooltip: 'View Details',
                              icon: const Icon(Icons.info_outline_rounded, size: 19, color: Color(0xFF1D4ED8)),
                              onPressed: () => _showReviewLineDetailsDialog(item, line, qty),
                            ),
                            IconButton(
                              visualDensity: VisualDensity.compact,
                              padding: EdgeInsets.zero,
                              constraints: const BoxConstraints(minWidth: 30, minHeight: 30),
                              tooltip: 'Remove item',
                              icon: const Icon(Icons.delete_outline_rounded, size: 19, color: Color(0xFFDC2626)),
                              onPressed: () {
                                setState(() {
                                  if (line != null) {
                                    _comboLines[item.id]?.remove(line);
                                    _syncCartFromLines();
                                  } else {
                                    _cart.remove(item.id);
                                    _selectedSizeRatioSets.remove(item.id);
                                  }
                                  if (_cart.isEmpty) _step = 0;
                                });
                                _saveDraft();
                              },
                            ),
                          ],
                        ),
                      ],
                    ),
                    if (ratioEntries.isNotEmpty) ...[
                      const SizedBox(height: 10),
                      Wrap(
                        spacing: 6,
                        runSpacing: 6,
                        children: ratioEntries.map((e) {
                          final cfg = item.configForRatio(e.key);
                          return Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                            decoration: BoxDecoration(
                              color: const Color(0xFFF8FAFC),
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(color: const Color(0xFFE2E8F0)),
                            ),
                            child: Text(
                              '${e.key}: ${e.value} sets (${e.value * cfg.piecesPerSet} pcs)',
                              style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF334155)),
                            ),
                          );
                        }).toList(),
                      ),
                    ],
                    const Padding(
                      padding: EdgeInsets.symmetric(vertical: 10),
                      child: Divider(height: 1, color: Color(0xFFF1F5F9)),
                    ),
                    Row(
                      children: [
                        Container(
                          height: 34,
                          decoration: BoxDecoration(
                            color: const Color(0xFFF8FAFC),
                            borderRadius: BorderRadius.circular(9),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              InkWell(
                                onTap: () {
                                  if (hasCombos || item.sizeRatios.length > 1) {
                                    openReviewEditor();
                                    return;
                                  }
                                  if (line != null) {
                                    _stepSingleRatioLine(item, line, false);
                                  } else {
                                    _stepSingleRatioCart(item, qty, false);
                                  }
                                  if (_cart.isEmpty) setState(() => _step = 0);
                                },
                                child: const SizedBox(
                                  width: 34,
                                  height: 34,
                                  child: Icon(Icons.remove_rounded, size: 17, color: Color(0xFF475569)),
                                ),
                              ),
                              InkWell(
                                onTap: (hasCombos || item.sizeRatios.length > 1) ? openReviewEditor : null,
                                child: Padding(
                                  padding: const EdgeInsets.symmetric(horizontal: 10),
                                  child: Text(
                                    '$qty pcs',
                                    style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8)),
                                  ),
                                ),
                              ),
                              InkWell(
                                onTap: () {
                                  if (hasCombos || item.sizeRatios.length > 1) {
                                    openReviewEditor();
                                    return;
                                  }
                                  if (line != null) {
                                    _stepSingleRatioLine(item, line, true);
                                  } else {
                                    _stepSingleRatioCart(item, qty, true);
                                  }
                                },
                                child: const SizedBox(
                                  width: 34,
                                  height: 34,
                                  child: Icon(Icons.add_rounded, size: 17, color: Color(0xFF1D4ED8)),
                                ),
                              ),
                            ],
                          ),
                        ),
                        const Spacer(),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.end,
                          children: [
                            const Text('Line Total', style: TextStyle(fontSize: 10, color: Color(0xFF64748B), fontWeight: FontWeight.w600)),
                            Text(
                              '₹${lineTotal.toStringAsFixed(0)}',
                              style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          );
        }),
        const SizedBox(height: 8),
        TextField(
          controller: _notesCtrl,
          maxLines: 2,
          decoration: InputDecoration(
            labelText: 'Purchase Notes (Optional)',
            filled: true,
            fillColor: Colors.white,
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
          ),
        ),
        const SizedBox(height: 14),
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(13),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text('Total ($_totalPieces pcs)', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
              Text('₹${totalAmt.toStringAsFixed(0)}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8))),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildSuccessStep(List<ClothingItemModel> catalog) {
    final purNo = _confirmedPurchaseNo ?? 'PUR-${DateTime.now().millisecondsSinceEpoch}';
    final selectedCount = _cart.values.where((q) => q > 0).length;
    final totalAmt = _totalAmount(catalog);

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
      children: [
        // 1. Animated Hero Thank You Card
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
            padding: const EdgeInsets.fromLTRB(18, 22, 18, 18),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(color: const Color(0xFFA7F3D0)),
            ),
            child: Column(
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
              const SizedBox(height: 12),
              const Text(
                'Thank You for Purchase!',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 19, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
              ),
              const SizedBox(height: 4),
              const Text(
                'Your factory purchase order has been submitted successfully.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 12.5, color: Color(0xFF64748B)),
              ),
              const SizedBox(height: 14),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                decoration: BoxDecoration(
                  color: const Color(0xFFF8FAFC),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.receipt_long_rounded, size: 18, color: Color(0xFF1D4ED8)),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('Purchase Order No.', style: TextStyle(fontSize: 10.5, color: Color(0xFF64748B))),
                          Text(
                            purNo,
                            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                          ),
                        ],
                      ),
                    ),
                    IconButton(
                      onPressed: () {
                        Clipboard.setData(ClipboardData(text: purNo));
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(content: Text('Purchase Order No. copied!')),
                        );
                      },
                      icon: const Icon(Icons.copy_rounded, size: 18, color: Color(0xFF1D4ED8)),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: const Color(0xFFEFF6FF),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceAround,
                  children: [
                    _SuccessStat('Items', '$selectedCount SKUs'),
                    _SuccessStat('Pieces', '$_totalPieces pcs'),
                    _SuccessStat('Total Amount', '₹${totalAmt.toStringAsFixed(0)}'),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),

        const SizedBox(height: 12),

        // 1b. Clear 3-Hour Edit & PO Download Warning Banner
        Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: const Color(0xFFFFFBEB),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: const Color(0xFFFDE68A)),
          ),
          child: const Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(Icons.warning_amber_rounded, color: Color(0xFFD97706), size: 20),
              SizedBox(width: 10),
              Expanded(
                child: Text(
                  'Important: You can edit this purchase order within 3 hours of placing it. After 3 hours, editing will be locked and PO PDF download will be enabled automatically.',
                  style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF92400E), height: 1.35),
                ),
              ),
            ],
          ),
        ),

        const SizedBox(height: 12),

        // 2. Purchase Timeline
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          child: const Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('Purchase Timeline', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
              SizedBox(height: 12),
              _PurchaseTimelineRow(title: 'Order Submitted', subtitle: 'Purchase order sent to REDYON Admin.', isDone: true),
              _PurchaseTimelineRow(title: 'Admin Approval & PO PDF', subtitle: 'PO PDF unlocks once Admin approves.'),
              _PurchaseTimelineRow(title: 'Dispatched', subtitle: 'Factory dispatches your purchase order.'),
              _PurchaseTimelineRow(title: 'Delivered & Stock Added', subtitle: 'Stock credits to your inventory on delivery.', isLast: true),
            ],
          ),
        ),

        const SizedBox(height: 16),

        // 3. Bottom Action Buttons
        Row(
          children: [
            Expanded(
              child: OutlinedButton(
                onPressed: () {
                  setState(() {
                    _cart.clear();
                    _selectedSizeRatioSets.clear();
                    _selectedColors.clear();
                    _comboLines.clear();
                    _clearDraft();
                    _notesCtrl.clear();
                    _confirmedPurchaseNo = null;
                    _step = 0;
                  });
                },
                style: OutlinedButton.styleFrom(
                  padding: const EdgeInsets.symmetric(vertical: 13),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
                child: const Text('New Purchase', style: TextStyle(fontWeight: FontWeight.w700)),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: FilledButton(
                onPressed: () {
                  Navigator.of(context).pushReplacement(
                    MaterialPageRoute(builder: (_) => const PurchaseListScreen()),
                  );
                },
                style: FilledButton.styleFrom(
                  backgroundColor: const Color(0xFF1D4ED8),
                  padding: const EdgeInsets.symmetric(vertical: 13),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
                child: const Text('Purchase Summary', style: TextStyle(fontWeight: FontWeight.w700)),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildBottomBar(DistributorProvider provider, List<ClothingItemModel> catalog) {
    final total = _totalAmount(catalog);
    return SafeArea(
      top: false,
      child: Container(
        padding: const EdgeInsets.fromLTRB(16, 10, 16, 14),
        decoration: const BoxDecoration(
          color: Colors.white,
          border: Border(top: BorderSide(color: Color(0xFFE2E8F0))),
        ),
        child: _step == 0
            ? Row(
                children: [
                  Expanded(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('$_totalPieces pcs selected', style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                        Text('₹${total.toStringAsFixed(0)}', style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                      ],
                    ),
                  ),
                  FilledButton(
                    onPressed: _totalPieces > 0 ? () => setState(() => _step = 1) : null,
                    style: FilledButton.styleFrom(
                      backgroundColor: const Color(0xFF1D4ED8),
                      padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 13),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                    child: const Text('REVIEW PURCHASE', style: TextStyle(fontWeight: FontWeight.w800)),
                  ),
                ],
              )
            : SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: _submitting ? null : () => _submitPurchase(provider),
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFF16A34A),
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  child: _submitting
                      ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                      : const Text('SUBMIT PURCHASE ORDER', style: TextStyle(fontWeight: FontWeight.w800)),
                ),
              ),
      ),
    );
  }
}

class _SuccessStat extends StatelessWidget {
  final String label;
  final String value;

  const _SuccessStat(this.label, this.value);

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Text(label, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
        const SizedBox(height: 2),
        Text(value, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
      ],
    );
  }
}

class _PurchaseTimelineRow extends StatelessWidget {
  final String title;
  final String subtitle;
  final bool isDone;
  final bool isActive;
  final bool isLast;

  const _PurchaseTimelineRow({
    required this.title,
    required this.subtitle,
    this.isDone = false,
    this.isActive = false,
    this.isLast = false,
  });

  @override
  Widget build(BuildContext context) {
    final dotColor = isDone
        ? const Color(0xFF16A34A)
        : isActive
            ? const Color(0xFF1D4ED8)
            : const Color(0xFFCBD5E1);

    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Column(
            children: [
              Container(
                width: 18,
                height: 18,
                decoration: BoxDecoration(
                  color: (isDone || isActive) ? dotColor.withValues(alpha: 0.14) : Colors.transparent,
                  shape: BoxShape.circle,
                  border: Border.all(color: dotColor, width: 2),
                ),
                child: isDone ? Icon(Icons.check_rounded, size: 11, color: dotColor) : null,
              ),
              if (!isLast) Expanded(child: Container(width: 2, color: const Color(0xFFE2E8F0))),
            ],
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Padding(
              padding: EdgeInsets.only(bottom: isLast ? 0 : 12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w700,
                      color: (isDone || isActive) ? const Color(0xFF0F172A) : const Color(0xFF64748B),
                    ),
                  ),
                  Text(subtitle, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _PurchaseSkeletonCard extends StatelessWidget {
  const _PurchaseSkeletonCard();

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        children: [
          Expanded(
            child: Container(
              margin: const EdgeInsets.all(6),
              decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(10)),
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(10),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(height: 12, width: double.infinity, decoration: BoxDecoration(color: const Color(0xFFE2E8F0), borderRadius: BorderRadius.circular(6))),
                const SizedBox(height: 6),
                Container(height: 10, width: 70, decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(6))),
                const SizedBox(height: 8),
                Container(height: 28, width: double.infinity, decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(8))),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

import 'dart:async';
import 'dart:math' as math;
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';
import '../widgets/redyon_sub_header.dart';
import 'product_detail_screen.dart';

class StockSummaryScreen extends StatefulWidget {
  const StockSummaryScreen({super.key});

  @override
  State<StockSummaryScreen> createState() => _StockSummaryScreenState();
}

class _StockSummaryScreenState extends State<StockSummaryScreen> {
  final TextEditingController _searchCtrl = TextEditingController();
  final ScrollController _scrollCtrl = ScrollController();
  String _query = '';
  String _filter = 'all'; // 'all', 'in_stock', 'out_of_stock'
  String _categoryFilter = 'all';
  String _styleFilter = 'all';
  String _fabricFilter = 'all';
  String _fitFilter = 'all';
  int _visibleCount = 20;
  bool _loadingMore = false;
  int _lastFilteredTotal = 0;

  bool get _hasActiveFilters =>
      _filter != 'all' ||
      _categoryFilter != 'all' ||
      _styleFilter != 'all' ||
      _fabricFilter != 'all' ||
      _fitFilter != 'all';

  @override
  void initState() {
    super.initState();
    _scrollCtrl.addListener(_onScroll);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        context.read<DistributorProvider>().refreshAll();
      }
    });
  }

  @override
  void dispose() {
    _scrollCtrl.dispose();
    _searchCtrl.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_scrollCtrl.hasClients || _loadingMore) return;
    if (_visibleCount >= _lastFilteredTotal) return;
    if (_scrollCtrl.position.pixels >= _scrollCtrl.position.maxScrollExtent - 180) {
      setState(() => _loadingMore = true);
      Future<void>.delayed(const Duration(milliseconds: 300), () {
        if (!mounted) return;
        setState(() {
          _visibleCount += 20;
          _loadingMore = false;
        });
      });
    }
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

  Color _parseHexColor(String? hex, {Color fallback = const Color(0xFF64748B)}) {
    final raw = (hex ?? '').trim().replaceFirst('#', '');
    if (raw.length == 6) {
      final val = int.tryParse('FF$raw', radix: 16);
      if (val != null) return Color(val);
    } else if (raw.length == 8) {
      final val = int.tryParse(raw, radix: 16);
      if (val != null) return Color(val);
    }
    return fallback;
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

  void _openStockBreakdownSheet(DistributorStockModel stock) {
    final item = stock.item;
    final rawBreakdown = _effectiveBreakdown(stock);
    final colorRows = <({String name, String code, String? imageUrl, int total, Map<String, int> sizes})>[];

    for (final entry in rawBreakdown) {
      final cName = (entry['color'] ?? entry['combo'] ?? 'Default').toString();
      final cCode = (entry['code'] ?? '').toString();
      final cImg = entry['image_url']?.toString();
      final rawSizes = entry['sizes'] as Map? ?? {};
      final expanded = <String, int>{};
      int cTotal = 0;

      for (final szEntry in rawSizes.entries) {
        final rawKey = szEntry.key.toString().trim();
        final pcs = (szEntry.value as num?)?.toInt() ?? 0;
        if (pcs <= 0 || rawKey.isEmpty) continue;
        cTotal += pcs;
        final tokens = rawKey
            .split(RegExp(r'[\s,|]+'))
            .map((t) => t.trim())
            .where((t) => t.isNotEmpty)
            .toList();
        if (tokens.length <= 1) {
          final normKey = rawKey.toUpperCase();
          expanded[normKey] = (expanded[normKey] ?? 0) + pcs;
        } else {
          final base = pcs ~/ tokens.length;
          final rem = pcs % tokens.length;
          for (int ti = 0; ti < tokens.length; ti++) {
            final share = base + (ti < rem ? 1 : 0);
            if (share > 0) {
              final normTok = tokens[ti].toUpperCase();
              expanded[normTok] = (expanded[normTok] ?? 0) + share;
            }
          }
        }
      }

      if (cTotal > 0) {
        colorRows.add((
          name: cName,
          code: cCode,
          imageUrl: (cImg != null && cImg.isNotEmpty) ? cImg : item.imageUrl,
          total: cTotal,
          sizes: expanded,
        ));
      }
    }

    bool sheetLoading = true;
    bool timerStarted = false;

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          if (!timerStarted) {
            timerStarted = true;
            Future<void>.delayed(const Duration(milliseconds: 380), () {
              if (ctx.mounted) {
                setSheetState(() => sheetLoading = false);
              }
            });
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
                    padding: const EdgeInsets.fromLTRB(18, 8, 12, 14),
                    decoration: const BoxDecoration(border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0)))),
                    child: Row(
                      children: [
                        Container(
                          width: 46,
                          height: 46,
                          decoration: BoxDecoration(
                            color: const Color(0xFFF8FAFC),
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                          ),
                          clipBehavior: Clip.antiAlias,
                          child: (item.imageUrl ?? '').isNotEmpty
                              ? Image.network(
                                  item.imageUrl!,
                                  fit: BoxFit.cover,
                                  errorBuilder: (_, _, _) => const Icon(Icons.checkroom_rounded, color: Color(0xFF2E5AAC)),
                                )
                              : const Icon(Icons.checkroom_rounded, color: Color(0xFF2E5AAC)),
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
                                style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                'Available Stock: ${stock.quantity} pcs • ₹${item.wholesalePrice.toStringAsFixed(0)}/pc',
                                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF059669)),
                              ),
                            ],
                          ),
                        ),
                        IconButton(
                          icon: const Icon(Icons.close_rounded, color: Color(0xFF64748B)),
                          onPressed: () => Navigator.of(ctx).pop(),
                        ),
                      ],
                    ),
                  ),
                  Flexible(
                    child: sheetLoading
                        ? ListView.separated(
                            shrinkWrap: true,
                            padding: const EdgeInsets.fromLTRB(16, 14, 16, 20),
                            itemCount: 3,
                            separatorBuilder: (_, _) => const SizedBox(height: 10),
                            itemBuilder: (_, _) => const _StockSkeletonCard(),
                          )
                        : colorRows.isEmpty
                            ? Padding(
                                padding: const EdgeInsets.all(24),
                                child: Text(
                                  stock.quantity > 0
                                      ? 'Available Stock: ${stock.quantity} pcs'
                                      : 'Currently out of stock.',
                                  style: const TextStyle(fontSize: 13.5, color: Color(0xFF64748B), fontWeight: FontWeight.w600),
                                ),
                              )
                            : ListView.separated(
                                shrinkWrap: true,
                                padding: const EdgeInsets.fromLTRB(16, 14, 16, 20),
                                itemCount: colorRows.length,
                                separatorBuilder: (_, _) => const SizedBox(height: 10),
                                itemBuilder: (_, idx) {
                                  final row = colorRows[idx];
                                  final dotColor = _parseHexColor(row.code);
                                  return Container(
                                    padding: const EdgeInsets.all(12),
                                    decoration: BoxDecoration(
                                      color: const Color(0xFFF8FAFC),
                                      borderRadius: BorderRadius.circular(14),
                                      border: Border.all(color: const Color(0xFFE2E8F0)),
                                    ),
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          children: [
                                            Container(
                                              width: 36,
                                              height: 36,
                                              decoration: BoxDecoration(
                                                color: Colors.white,
                                                borderRadius: BorderRadius.circular(8),
                                                border: Border.all(color: const Color(0xFFE2E8F0)),
                                              ),
                                              clipBehavior: Clip.antiAlias,
                                              child: (row.imageUrl ?? '').isNotEmpty
                                                  ? Image.network(
                                                      row.imageUrl!,
                                                      fit: BoxFit.cover,
                                                      errorBuilder: (_, _, _) => const Icon(Icons.palette_outlined, size: 18, color: Color(0xFF64748B)),
                                                    )
                                                  : const Icon(Icons.palette_outlined, size: 18, color: Color(0xFF64748B)),
                                            ),
                                            const SizedBox(width: 10),
                                            Container(
                                              width: 14,
                                              height: 14,
                                              decoration: BoxDecoration(
                                                color: dotColor,
                                                shape: BoxShape.circle,
                                                border: Border.all(color: const Color(0xFFCBD5E1), width: 1.2),
                                              ),
                                            ),
                                            const SizedBox(width: 8),
                                            Expanded(
                                              child: Text(
                                                row.name,
                                                maxLines: 1,
                                                overflow: TextOverflow.ellipsis,
                                                style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                                              ),
                                            ),
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                                              decoration: BoxDecoration(
                                                color: const Color(0xFFECFDF5),
                                                borderRadius: BorderRadius.circular(999),
                                                border: Border.all(color: const Color(0xFFA7F3D0)),
                                              ),
                                              child: Text(
                                                '${row.total} pcs',
                                                style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF059669)),
                                              ),
                                            ),
                                          ],
                                        ),
                                        const SizedBox(height: 10),
                                        Wrap(
                                          spacing: 8,
                                          runSpacing: 8,
                                          children: [
                                            for (final sz in row.sizes.entries)
                                              Container(
                                                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                                                decoration: BoxDecoration(
                                                  color: Colors.white,
                                                  borderRadius: BorderRadius.circular(9),
                                                  border: Border.all(color: const Color(0xFFCBD5E1)),
                                                ),
                                                child: RichText(
                                                  text: TextSpan(
                                                    children: [
                                                      TextSpan(
                                                        text: '${sz.key}: ',
                                                        style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF334155)),
                                                      ),
                                                      TextSpan(
                                                        text: '${sz.value} pcs',
                                                        style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8)),
                                                      ),
                                                    ],
                                                  ),
                                                ),
                                              ),
                                          ],
                                        ),
                                      ],
                                    ),
                                  );
                                },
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

  void _openFilterSheet(List<DistributorStockModel> allStocks) {
    final categories = allStocks.map((s) => s.item.category).where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
    final styles = allStocks.map((s) => s.item.style ?? '').where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
    final fabrics = allStocks.map((s) => s.item.fabric ?? '').where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
    final fits = allStocks.map((s) => s.item.fit ?? '').where((e) => e.trim().isNotEmpty).toSet().toList()..sort();

    String draftStatus = _filter;
    String draftCategory = _categoryFilter;
    String draftStyle = _styleFilter;
    String draftFabric = _fabricFilter;
    String draftFit = _fitFilter;

    showModalBottomSheet<void>(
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
                        const Text(
                          'STOCK STATUS',
                          style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B), letterSpacing: 0.8),
                        ),
                        const SizedBox(height: 8),
                        _buildCleanDropdownField(
                          value: draftStatus,
                          options: const [
                            ('all', 'All Stock'),
                            ('in_stock', 'In Stock'),
                            ('out_of_stock', 'Out of Stock'),
                          ],
                          onChanged: (val) => setSheetState(() => draftStatus = val),
                        ),
                        const SizedBox(height: 16),
                        buildDropdownSection('CATEGORY', 'All Categories', categories, draftCategory, (v) => draftCategory = v),
                        buildDropdownSection('STYLE', 'All Styles', styles, draftStyle, (v) => draftStyle = v),
                        buildDropdownSection('FABRIC', 'All Fabrics', fabrics, draftFabric, (v) => draftFabric = v),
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
                                _filter = 'all';
                                _categoryFilter = 'all';
                                _styleFilter = 'all';
                                _fabricFilter = 'all';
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
                                _filter = draftStatus;
                                _categoryFilter = draftCategory;
                                _styleFilter = draftStyle;
                                _fabricFilter = draftFabric;
                                _fitFilter = draftFit;
                              });
                              Navigator.of(ctx).pop();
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

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final allStocks = List<DistributorStockModel>.from(provider.distributorStocks)
      ..sort((a, b) {
        if ((a.quantity > 0) != (b.quantity > 0)) {
          return a.quantity > 0 ? -1 : 1;
        }
        return b.quantity.compareTo(a.quantity);
      });

    final inStockCount = allStocks.where((s) => s.quantity > 0).length;
    final outStockCount = allStocks.where((s) => s.quantity <= 0).length;
    final totalPcs = allStocks.fold<int>(0, (sum, s) => sum + (s.quantity > 0 ? s.quantity : 0));

    final q = _query.trim().toLowerCase();
    final filtered = allStocks.where((s) {
      if (_filter == 'in_stock' && s.quantity <= 0) return false;
      if (_filter == 'out_of_stock' && s.quantity > 0) return false;
      if (_categoryFilter != 'all' && s.item.category != _categoryFilter) return false;
      if (_styleFilter != 'all' && (s.item.style ?? '') != _styleFilter) return false;
      if (_fabricFilter != 'all' && (s.item.fabric ?? '') != _fabricFilter) return false;
      if (_fitFilter != 'all' && (s.item.fit ?? '') != _fitFilter) return false;
      if (q.isEmpty) return true;
      return s.item.name.toLowerCase().contains(q) ||
          s.item.sku.toLowerCase().contains(q) ||
          s.item.category.toLowerCase().contains(q) ||
          (s.item.fabric ?? '').toLowerCase().contains(q) ||
          (s.item.style ?? '').toLowerCase().contains(q);
    }).toList();
    _lastFilteredTotal = filtered.length;
    final visibleItems = filtered.take(math.min(_visibleCount, filtered.length)).toList();

    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          RedyonSubHeader(
            title: 'Stock Summary',
            icon: Icons.assignment_outlined,
            iconColor: const Color(0xFF059669),
            iconBgColor: const Color(0xFFECFDF5),
            trailing: IconButton(
              icon: const Icon(Icons.refresh_rounded, color: Color(0xFF0F172A)),
              onPressed: provider.refreshAll,
            ),
          ),
          // Summary KPI Strip
          Padding(
            padding: const EdgeInsets.fromLTRB(14, 10, 14, 8),
            child: Row(
              children: [
                _StockKpiTile(label: 'In Stock SKUs', value: '$inStockCount', color: const Color(0xFF16A34A), bg: const Color(0xFFECFDF5)),
                const SizedBox(width: 8),
                _StockKpiTile(label: 'Total Pcs', value: '$totalPcs', color: const Color(0xFF1D4ED8), bg: const Color(0xFFEFF6FF)),
                const SizedBox(width: 8),
                _StockKpiTile(label: 'Out of Stock', value: '$outStockCount', color: const Color(0xFFDC2626), bg: const Color(0xFFFEF2F2)),
              ],
            ),
          ),

          // Unified Search + Settings/Tune Filter Bar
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
                      onChanged: (v) => setState(() {
                        _query = v;
                        _visibleCount = 20;
                      }),
                      decoration: const InputDecoration(
                        hintText: 'Search stock by name, SKU, category...',
                        hintStyle: TextStyle(fontSize: 13, color: Color(0xFF94A3B8)),
                        border: InputBorder.none,
                        isDense: true,
                      ),
                    ),
                  ),
                  if (_query.isNotEmpty)
                    IconButton(
                      icon: const Icon(Icons.close_rounded, size: 18, color: Color(0xFF64748B)),
                      onPressed: () {
                        _searchCtrl.clear();
                        setState(() => _query = '');
                      },
                    ),
                  Container(height: 22, width: 1, color: const Color(0xFFE2E8F0)),
                  IconButton(
                    tooltip: 'Filter Stock',
                    onPressed: () => _openFilterSheet(allStocks),
                    icon: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          Icons.tune_rounded,
                          size: 20,
                          color: _hasActiveFilters ? const Color(0xFF0052CC) : const Color(0xFF475569),
                        ),
                        if (_hasActiveFilters) ...[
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
          const SizedBox(height: 8),

          // Stock Product List
          Expanded(
            child: filtered.isEmpty
                ? const Center(
                    child: Text('No stock items found.', style: TextStyle(color: Color(0xFF64748B))),
                  )
                : RefreshIndicator(
                    onRefresh: () async {
                      setState(() => _visibleCount = 20);
                      await provider.refreshAll();
                    },
                    child: ListView.separated(
                      controller: _scrollCtrl,
                      padding: const EdgeInsets.fromLTRB(14, 2, 14, 20),
                      itemCount: visibleItems.length + (_loadingMore ? 2 : 0),
                      separatorBuilder: (_, _) => const SizedBox(height: 10),
                      itemBuilder: (_, i) {
                        if (i >= visibleItems.length) {
                          return const _StockSkeletonCard();
                        }
                        final stock = visibleItems[i];
                        final item = stock.item;
                        final inStock = stock.quantity > 0;

                        return Material(
                          color: Colors.white,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14),
                            side: BorderSide(
                              color: inStock ? const Color(0xFFE2E8F0) : const Color(0xFFFECACA),
                            ),
                          ),
                          clipBehavior: Clip.antiAlias,
                          child: InkWell(
                            onTap: () => Navigator.of(context).push(
                              MaterialPageRoute(
                                builder: (_) => ProductDetailScreen(
                                  item: item,
                                  availableStock: stock.quantity,
                                ),
                              ),
                            ),
                            child: Padding(
                              padding: const EdgeInsets.all(10),
                              child: Row(
                                children: [
                                  Container(
                                    width: 68,
                                    height: 68,
                                    decoration: BoxDecoration(
                                      color: const Color(0xFFF8FAFC),
                                      borderRadius: BorderRadius.circular(10),
                                      border: Border.all(color: const Color(0xFFE2E8F0)),
                                    ),
                                    clipBehavior: Clip.antiAlias,
                                    child: (item.imageUrl ?? '').isNotEmpty
                                        ? Image.network(
                                            item.imageUrl!,
                                            fit: BoxFit.cover,
                                            errorBuilder: (_, _, _) => const Center(
                                              child: Icon(Icons.checkroom_rounded, size: 30, color: Color(0xFF2E5AAC)),
                                            ),
                                          )
                                        : const Center(
                                            child: Icon(Icons.checkroom_rounded, size: 30, color: Color(0xFF2E5AAC)),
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
                                          style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                                        ),
                                        const SizedBox(height: 4),
                                        Row(
                                          children: [
                                            Text(
                                              '₹${item.wholesalePrice.toStringAsFixed(0)}/pc',
                                              style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8)),
                                            ),
                                            if (item.mrp > 0) ...[
                                              const SizedBox(width: 8),
                                              Text(
                                                'MRP ₹${item.mrp.toStringAsFixed(0)}',
                                                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF64748B)),
                                              ),
                                            ],
                                          ],
                                        ),
                                        const SizedBox(height: 6),
                                        Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                          decoration: BoxDecoration(
                                            color: inStock ? const Color(0xFFECFDF5) : const Color(0xFFFEF2F2),
                                            borderRadius: BorderRadius.circular(6),
                                            border: Border.all(
                                              color: inStock ? const Color(0xFFA7F3D0) : const Color(0xFFFECACA),
                                            ),
                                          ),
                                          child: Text(
                                            inStock ? 'Available Stock: ${stock.quantity} pcs' : 'Out of Stock',
                                            style: TextStyle(
                                              fontSize: 11,
                                              fontWeight: FontWeight.w800,
                                              color: inStock ? const Color(0xFF059669) : const Color(0xFFDC2626),
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  const SizedBox(width: 8),
                                  IconButton(
                                    tooltip: 'View Color & Size Stock',
                                    onPressed: () => _openStockBreakdownSheet(stock),
                                    style: IconButton.styleFrom(
                                      backgroundColor: const Color(0xFFEFF6FF),
                                      foregroundColor: const Color(0xFF1D4ED8),
                                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                    ),
                                    icon: const Icon(Icons.visibility_outlined, size: 20),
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

class _StockKpiTile extends StatelessWidget {
  final String label;
  final String value;
  final Color color;
  final Color bg;

  const _StockKpiTile({
    required this.label,
    required this.value,
    required this.color,
    required this.bg,
  });

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
        decoration: BoxDecoration(
          color: bg,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: color.withValues(alpha: 0.2)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(value, style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: color)),
            Text(label, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w600, color: Color(0xFF475569))),
          ],
        ),
      ),
    );
  }
}

class _StockSkeletonCard extends StatefulWidget {
  const _StockSkeletonCard();

  @override
  State<_StockSkeletonCard> createState() => _StockSkeletonCardState();
}

class _StockSkeletonCardState extends State<_StockSkeletonCard> with SingleTickerProviderStateMixin {
  late final AnimationController _ctrl;

  @override
  void initState() {
    super.initState();
    _ctrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 900),
    )..repeat(reverse: true);
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _ctrl,
      builder: (_, _) {
        final tone = Color.lerp(const Color(0xFFE2E8F0), const Color(0xFFF1F5F9), _ctrl.value)!;
        return Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          child: Row(
            children: [
              Container(
                width: 48,
                height: 48,
                decoration: BoxDecoration(color: tone, borderRadius: BorderRadius.circular(10)),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(height: 13, width: 150, decoration: BoxDecoration(color: tone, borderRadius: BorderRadius.circular(6))),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Container(height: 11, width: 64, decoration: BoxDecoration(color: tone, borderRadius: BorderRadius.circular(6))),
                        const SizedBox(width: 8),
                        Container(height: 11, width: 82, decoration: BoxDecoration(color: tone, borderRadius: BorderRadius.circular(6))),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Container(width: 34, height: 34, decoration: BoxDecoration(color: tone, borderRadius: BorderRadius.circular(9))),
            ],
          ),
        );
      },
    );
  }
}

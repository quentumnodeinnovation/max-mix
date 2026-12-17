import 'dart:async';
import 'dart:math' as math;
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';
import '../widgets/redyon_header.dart';
import 'product_detail_screen.dart';
import 'purchase_list_screen.dart';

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

  final Map<int, int> _cart = {};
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
      }
    });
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

  Future<void> _submitPurchase(DistributorProvider provider) async {
    final items = _cart.entries
        .where((e) => e.value > 0)
        .map((e) => {'clothing_item_id': e.key, 'quantity': e.value})
        .toList();
    if (items.isEmpty) return;

    setState(() => _submitting = true);
    try {
      final res = _editingPurchaseId != null
          ? await provider.api.updatePurchase(
              purchaseId: _editingPurchaseId!,
              items: items,
              notes: _notesCtrl.text,
            )
          : await provider.api.createPurchase(
              items: items,
              notes: _notesCtrl.text,
            );
      final data = res['data'] as Map<String, dynamic>?;
      final purNo = data?['purchase_number']?.toString() ??
          widget.initialPurchase?['purchase_number']?.toString() ??
          'PUR-${DateTime.now().millisecondsSinceEpoch}';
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

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final catalog = provider.clothingItems;

    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          RedyonHeader(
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

  void _openProductFilterSheet(List<ClothingItemModel> catalog) {
    final categories = catalog.map((e) => e.category).where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
    final styles = catalog.map((e) => e.style ?? '').where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
    final fabrics = catalog.map((e) => e.fabric ?? '').where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
    final sizes = catalog.map((e) => e.size).where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
    final fits = catalog.map((e) => e.fit ?? '').where((e) => e.trim().isNotEmpty).toSet().toList()..sort();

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
            constraints: BoxConstraints(maxHeight: MediaQuery.of(ctx).size.height * 0.78),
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
                        const Icon(Icons.filter_alt_rounded, color: Color(0xFF1D4ED8), size: 21),
                        const SizedBox(width: 8),
                        const Text('Filter Products', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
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
                        buildChipSection('STYLE', styles, _styleFilter, (v) => _styleFilter = v),
                        buildChipSection('FABRIC', fabrics, _fabricFilter, (v) => _fabricFilter = v),
                        buildChipSection('SIZE RATIO', sizes, _sizeFilter, (v) => _sizeFilter = v),
                        buildChipSection('FIT', fits, _fitFilter, (v) => _fitFilter = v),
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
                            onPressed: () => Navigator.of(ctx).pop(),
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
                    childAspectRatio: _columns == 1 ? 1.25 : _columns == 2 ? 0.66 : 0.56,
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
                        childAspectRatio: _columns == 1 ? 1.25 : _columns == 2 ? 0.66 : 0.56,
                      ),
                      itemCount: totalItems,
                      itemBuilder: (_, i) {
                        if (i >= visibleCount) {
                          return const _PurchaseSkeletonCard();
                        }
                        final item = filtered[i];
                        final qty = _cart[item.id] ?? 0;
                        final isCompact = _columns == 3;
                        final stepQty = item.minQty > 0 ? item.minQty : 1;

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
                                        onQuantityChanged: (newQty) {
                                          setState(() {
                                            if (newQty <= 0) {
                                              _cart.remove(item.id);
                                            } else {
                                              _cart[item.id] = newQty;
                                            }
                                          });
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
                                      child: (item.imageUrl ?? '').isNotEmpty
                                          ? Image.network(
                                              item.imageUrl!,
                                              fit: BoxFit.cover,
                                              errorBuilder: (_, _, _) => const Center(
                                                child: Icon(Icons.checkroom_rounded, size: 42, color: Color(0xFF2E5AAC)),
                                              ),
                                            )
                                          : const Center(
                                              child: Icon(Icons.checkroom_rounded, size: 42, color: Color(0xFF2E5AAC)),
                                            ),
                                    ),
                                    Positioned(
                                      top: 10,
                                      left: 10,
                                      child: Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                        decoration: BoxDecoration(
                                          color: const Color(0xFFEFF6FF),
                                          borderRadius: BorderRadius.circular(6),
                                          border: Border.all(color: const Color(0xFFBFDBFE)),
                                        ),
                                        child: Text(
                                          'Min $stepQty',
                                          style: TextStyle(
                                            fontSize: isCompact ? 8.5 : 10,
                                            fontWeight: FontWeight.w700,
                                            color: const Color(0xFF1D4ED8),
                                          ),
                                        ),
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
                                    const SizedBox(height: 2),
                                    Text(
                                      '₹${item.wholesalePrice.toStringAsFixed(0)} • ${item.size}',
                                      style: TextStyle(fontSize: isCompact ? 10.5 : 12, fontWeight: FontWeight.w800, color: const Color(0xFF1D4ED8)),
                                    ),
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
                                                setState(() {
                                                  final next = qty - stepQty;
                                                  if (next <= 0) {
                                                    _cart.remove(item.id);
                                                  } else {
                                                    _cart[item.id] = next;
                                                  }
                                                });
                                              },
                                              child: const Center(child: Icon(Icons.remove_rounded, size: 16, color: Color(0xFF475569))),
                                            ),
                                          ),
                                          Text(
                                            '$qty',
                                            style: TextStyle(fontSize: isCompact ? 11.5 : 13, fontWeight: FontWeight.w800, color: const Color(0xFF0F172A)),
                                          ),
                                          Expanded(
                                            child: InkWell(
                                              onTap: () {
                                                setState(() {
                                                  _cart[item.id] = qty + stepQty;
                                                });
                                              },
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

  Widget _buildReviewStep(List<ClothingItemModel> catalog) {
    final selected = catalog.where((c) => (_cart[c.id] ?? 0) > 0).toList();
    final totalAmt = _totalAmount(catalog);

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
      children: [
        ...selected.map((item) {
          final qty = _cart[item.id] ?? 0;
          final stepQty = item.minQty > 0 ? item.minQty : 1;
          final lineTotal = qty * item.wholesalePrice;

          return Container(
            margin: const EdgeInsets.only(bottom: 10),
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(13),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Row(
              children: [
                ClipRRect(
                  borderRadius: BorderRadius.circular(9),
                  child: Container(
                    width: 56,
                    height: 56,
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
                      Text(item.name, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
                      Text('${item.sku} • ₹${item.wholesalePrice.toStringAsFixed(0)}', style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
                      const SizedBox(height: 4),
                      Text('Total: ₹${lineTotal.toStringAsFixed(0)}', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8))),
                    ],
                  ),
                ),
                Row(
                  children: [
                    IconButton(
                      icon: const Icon(Icons.remove_circle_outline_rounded, color: Color(0xFF64748B)),
                      onPressed: () {
                        setState(() {
                          final next = qty - stepQty;
                          if (next <= 0) {
                            _cart.remove(item.id);
                          } else {
                            _cart[item.id] = next;
                          }
                          if (_cart.isEmpty) _step = 0;
                        });
                      },
                    ),
                    Text('$qty', style: const TextStyle(fontWeight: FontWeight.w800)),
                    IconButton(
                      icon: const Icon(Icons.add_circle_outline_rounded, color: Color(0xFF1D4ED8)),
                      onPressed: () => setState(() => _cart[item.id] = qty + stepQty),
                    ),
                  ],
                ),
              ],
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

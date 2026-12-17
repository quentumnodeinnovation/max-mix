import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';
import '../widgets/redyon_header.dart';
import 'product_detail_screen.dart';

class StockSummaryScreen extends StatefulWidget {
  const StockSummaryScreen({super.key});

  @override
  State<StockSummaryScreen> createState() => _StockSummaryScreenState();
}

class _StockSummaryScreenState extends State<StockSummaryScreen> {
  final TextEditingController _searchCtrl = TextEditingController();
  String _query = '';
  String _filter = 'all'; // 'all', 'in_stock', 'out_of_stock'

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        context.read<DistributorProvider>().refreshAll();
      }
    });
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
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
      if (q.isEmpty) return true;
      return s.item.name.toLowerCase().contains(q) ||
          s.item.sku.toLowerCase().contains(q) ||
          s.item.category.toLowerCase().contains(q);
    }).toList();

    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          RedyonHeader(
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

          // Search + Filter Chips
          Padding(
            padding: const EdgeInsets.fromLTRB(14, 0, 14, 8),
            child: TextField(
              controller: _searchCtrl,
              onChanged: (v) => setState(() => _query = v),
              decoration: InputDecoration(
                hintText: 'Search stock by name, SKU, category...',
                hintStyle: const TextStyle(fontSize: 13, color: Color(0xFF94A3B8)),
                prefixIcon: const Icon(Icons.search_rounded, size: 20, color: Color(0xFF64748B)),
                suffixIcon: _query.isNotEmpty
                    ? IconButton(
                        icon: const Icon(Icons.close_rounded, size: 18),
                        onPressed: () {
                          _searchCtrl.clear();
                          setState(() => _query = '');
                        },
                      )
                    : null,
                filled: true,
                fillColor: Colors.white,
                contentPadding: const EdgeInsets.symmetric(vertical: 10),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Color(0xFFE2E8F0))),
                enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Color(0xFFE2E8F0))),
              ),
            ),
          ),

          Padding(
            padding: const EdgeInsets.fromLTRB(14, 0, 14, 10),
            child: Row(
              children: [
                for (final opt in const [
                  ('all', 'All'),
                  ('in_stock', 'In Stock'),
                  ('out_of_stock', 'Out of Stock'),
                ]) ...[
                  Expanded(
                    child: GestureDetector(
                      onTap: () => setState(() => _filter = opt.$1),
                      child: Container(
                        padding: const EdgeInsets.symmetric(vertical: 7),
                        decoration: BoxDecoration(
                          color: _filter == opt.$1 ? const Color(0xFF1D4ED8) : Colors.white,
                          borderRadius: BorderRadius.circular(9),
                          border: Border.all(
                            color: _filter == opt.$1 ? const Color(0xFF1D4ED8) : const Color(0xFFE2E8F0),
                          ),
                        ),
                        alignment: Alignment.center,
                        child: Text(
                          opt.$2,
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: _filter == opt.$1 ? Colors.white : const Color(0xFF475569),
                          ),
                        ),
                      ),
                    ),
                  ),
                  if (opt.$1 != 'out_of_stock') const SizedBox(width: 8),
                ],
              ],
            ),
          ),

          // 2-Column Product Grid
          Expanded(
            child: filtered.isEmpty
                ? const Center(
                    child: Text('No stock items found.', style: TextStyle(color: Color(0xFF64748B))),
                  )
                : RefreshIndicator(
                    onRefresh: provider.refreshAll,
                    child: GridView.builder(
                      padding: const EdgeInsets.fromLTRB(14, 2, 14, 20),
                      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                        crossAxisCount: 2,
                        crossAxisSpacing: 10,
                        mainAxisSpacing: 10,
                        childAspectRatio: 0.65,
                      ),
                      itemCount: filtered.length,
                      itemBuilder: (_, i) {
                        final stock = filtered[i];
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
                                          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
                                          decoration: BoxDecoration(
                                            color: inStock ? const Color(0xFFECFDF5) : const Color(0xFFFEF2F2),
                                            borderRadius: BorderRadius.circular(6),
                                            border: Border.all(
                                              color: inStock ? const Color(0xFFA7F3D0) : const Color(0xFFFECACA),
                                            ),
                                          ),
                                          child: Text(
                                            inStock ? '${stock.quantity} pcs' : 'Out of Stock',
                                            style: TextStyle(
                                              fontSize: 10,
                                              fontWeight: FontWeight.w800,
                                              color: inStock ? const Color(0xFF059669) : const Color(0xFFDC2626),
                                            ),
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                Padding(
                                  padding: const EdgeInsets.fromLTRB(10, 2, 10, 10),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        item.name,
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                                      ),
                                      const SizedBox(height: 2),
                                      Text(
                                        '${item.sku} • ${item.size}',
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                                      ),
                                      const SizedBox(height: 6),
                                      Row(
                                        children: [
                                          Expanded(
                                            child: Column(
                                              crossAxisAlignment: CrossAxisAlignment.start,
                                              children: [
                                                Text(
                                                  'Pur: ₹${item.wholesalePrice.toStringAsFixed(0)}',
                                                  style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8)),
                                                ),
                                                if (item.mrp > 0)
                                                  Text(
                                                    'MRP: ₹${item.mrp.toStringAsFixed(0)}',
                                                    style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w600, color: Color(0xFF64748B)),
                                                  ),
                                              ],
                                            ),
                                          ),
                                          Container(
                                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                            decoration: BoxDecoration(
                                              color: const Color(0xFFEFF6FF),
                                              borderRadius: BorderRadius.circular(7),
                                            ),
                                            child: const Text(
                                              'Details',
                                              style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8)),
                                            ),
                                          ),
                                        ],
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

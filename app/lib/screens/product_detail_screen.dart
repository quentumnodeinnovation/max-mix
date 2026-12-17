import 'package:flutter/material.dart';
import '../models/distributor_models.dart';
import '../widgets/redyon_header.dart';

class ProductDetailScreen extends StatefulWidget {
  final ClothingItemModel item;
  final int currentQty;
  final int? availableStock;
  final ValueChanged<int>? onQuantityChanged;

  const ProductDetailScreen({
    super.key,
    required this.item,
    this.currentQty = 0,
    this.availableStock,
    this.onQuantityChanged,
  });

  @override
  State<ProductDetailScreen> createState() => _ProductDetailScreenState();
}

class _ProductDetailScreenState extends State<ProductDetailScreen> {
  final PageController _pageCtrl = PageController();
  int _activeIndex = 0;
  late int _qty;

  @override
  void initState() {
    super.initState();
    _qty = widget.currentQty;
  }

  @override
  void dispose() {
    _pageCtrl.dispose();
    super.dispose();
  }

  int get _stepQty => widget.item.minQty > 0 ? widget.item.minQty : 1;

  void _updateQty(int next) {
    if (next < 0) next = 0;
    if (widget.availableStock != null && !widget.item.isForwardItem && next > widget.availableStock!) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Only ${widget.availableStock} pcs available in stock.')),
      );
      return;
    }
    setState(() => _qty = next);
    widget.onQuantityChanged?.call(next);
  }

  @override
  Widget build(BuildContext context) {
    final item = widget.item;
    final images = item.allImages;

    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          RedyonHeader(
            title: item.name,
            subtitle: item.sku,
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
                  height: 310,
                  child: images.isEmpty
                      ? const Center(
                          child: Icon(Icons.checkroom_rounded, size: 84, color: Color(0xFF2E5AAC)),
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
                if (images.length > 1)
                  SizedBox(
                    height: 62,
                    child: ListView.separated(
                      scrollDirection: Axis.horizontal,
                      padding: const EdgeInsets.symmetric(horizontal: 16),
                      itemCount: images.length,
                      separatorBuilder: (_, _) => const SizedBox(width: 8),
                      itemBuilder: (_, idx) {
                        final selected = idx == _activeIndex;
                        return GestureDetector(
                          onTap: () {
                            _pageCtrl.animateToPage(
                              idx,
                              duration: const Duration(milliseconds: 250),
                              curve: Curves.easeOut,
                            );
                          },
                          child: Container(
                            width: 62,
                            height: 62,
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
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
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
                                  : 'STOCK ITEM',
                          style: TextStyle(
                            fontSize: 10.5,
                            fontWeight: FontWeight.w800,
                            color: item.isForwardItem ? const Color(0xFFD97706) : const Color(0xFF059669),
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(
                          color: const Color(0xFFEFF6FF),
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: Text(
                          'MIN QTY: $_stepQty',
                          style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8)),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Text(
                    item.name,
                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    'SKU: ${item.sku} • ${item.category}',
                    style: const TextStyle(fontSize: 12.5, color: Color(0xFF64748B)),
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      Expanded(
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                          decoration: BoxDecoration(
                            color: const Color(0xFFEFF6FF),
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text('Purchase Price', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w600, color: Color(0xFF64748B))),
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
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF8FAFC),
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text('MRP', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w600, color: Color(0xFF64748B))),
                              Text(
                                item.mrp > 0 ? '₹${item.mrp.toStringAsFixed(0)}' : '—',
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

          const SizedBox(height: 12),

          // Product Specifications
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('PRODUCT DETAILS', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.6)),
                  const SizedBox(height: 10),
                  _SpecRow('Size / Ratio', item.size),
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
                child: Row(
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
                            onPressed: _qty > 0 ? () => _updateQty(_qty - _stepQty) : null,
                          ),
                          Text('$_qty', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                          IconButton(
                            icon: const Icon(Icons.add_rounded, color: Color(0xFF1D4ED8)),
                            onPressed: () => _updateQty(_qty + _stepQty),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: FilledButton(
                        onPressed: () {
                          if (_qty == 0) {
                            _updateQty(_stepQty);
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

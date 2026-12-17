import 'dart:async';
import 'dart:math' as math;
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';
import '../utils/po_pdf_downloader.dart';
import 'product_detail_screen.dart';
import 'view_orders_screen.dart';

class MakeOrderScreen extends StatefulWidget {
  final Map<String, dynamic>? initialOrder;
  final AgentModel? initialPartner;

  const MakeOrderScreen({super.key, this.initialOrder, this.initialPartner});

  @override
  State<MakeOrderScreen> createState() => _MakeOrderScreenState();
}

class _MakeOrderScreenState extends State<MakeOrderScreen> {
  final TextEditingController _partnerSearchController = TextEditingController();
  final TextEditingController _productSearchController = TextEditingController();
  final TextEditingController _notesController = TextEditingController();
  final TextEditingController _discountController = TextEditingController();
  final TextEditingController _shippingController = TextEditingController();

  int _currentStep = 0; // 0: Partner, 1: Order Type & Products, 2: Discount & Shipping, 3: Review, 4: Confirm
  String _orderType = 'ready'; // 'ready' or 'forward'
  bool _orderTypeSelected = false;
  String _partnerQuery = '';
  String _cityFilter = 'all';
  AgentModel? _selectedPartner;

  String _productQuery = '';
  String _categoryFilter = 'all';
  String _styleFilter = 'all';
  String _fabricFilter = 'all';
  String _sizeFilter = 'all';
  String _fitFilter = 'all';
  final int _catalogColumns = 2;
  final Map<int, int> _cartQuantities = {};
  final Map<int, Set<String>> _selectedColors = {};
  String _discountMode = 'percent'; // 'percent' or 'amount'
  bool _shippingEnabled = false; // false = NIL, true = ₹ Amount
  int? _editingOrderId;
  int? _confirmedOrderId;
  String? _confirmedOrderNumber;
  bool _submittingOrder = false;
  bool _isPartnerFiltering = false;
  Timer? _partnerSkeletonTimer;
  final ScrollController _productScrollController = ScrollController();
  int _visibleProductLimit = 20;
  bool _isLoadingMoreProducts = false;
  Timer? _productLoadMoreTimer;
  int _lastFilteredProductCount = 0;

  @override
  void initState() {
    super.initState();
    _productScrollController.addListener(_onProductScroll);
    final o = widget.initialOrder;
    if (o != null) {
      _editingOrderId = (o['id'] as num?)?.toInt();
      if (o['agent'] is Map<String, dynamic>) {
        _selectedPartner = AgentModel.fromJson(o['agent'] as Map<String, dynamic>);
      }
      final items = (o['items'] as List? ?? []).whereType<Map<String, dynamic>>();
      for (final li in items) {
        final cid = (li['clothing_item_id'] as num?)?.toInt() ??
            ((li['clothing_item'] as Map<String, dynamic>?)?['id'] as num?)?.toInt();
        final qty = (li['quantity'] as num?)?.toInt() ?? 0;
        if (cid != null && qty > 0) {
          _cartQuantities[cid] = qty;
        }
      }
      final dType = (o['discount_type'] ?? 'none').toString();
      final dVal = (o['discount_value'] as num?)?.toDouble() ?? 0.0;
      if (dType == 'amount' || dType == 'percent') {
        _discountMode = dType;
        if (dVal > 0) _discountController.text = dVal.toStringAsFixed(0);
      }
      final ship = (o['shipping_charge'] as num?)?.toDouble() ?? 0.0;
      if (ship > 0) {
        _shippingEnabled = true;
        _shippingController.text = ship.toStringAsFixed(0);
      }
      if ((o['notes'] ?? '').toString().isNotEmpty) {
        _notesController.text = o['notes'].toString();
      }
      if ((o['order_type'] ?? '').toString() == 'forward') {
        _orderType = 'forward';
      } else {
        _orderType = 'ready';
      }
      _orderTypeSelected = true;
      _currentStep = 3; // Open directly in Cart Preview / Review Order
    } else if (widget.initialPartner != null) {
      _selectedPartner = widget.initialPartner;
      _orderTypeSelected = false;
      _currentStep = 1; // Open Order Type selection for this partner
    }
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        context.read<DistributorProvider>().refreshAll();
      }
    });
  }

  @override
  void dispose() {
    _partnerSkeletonTimer?.cancel();
    _productLoadMoreTimer?.cancel();
    _productScrollController.dispose();
    _partnerSearchController.dispose();
    _productSearchController.dispose();
    _notesController.dispose();
    _discountController.dispose();
    _shippingController.dispose();
    super.dispose();
  }

  void _triggerPartnerSkeleton() {
    _partnerSkeletonTimer?.cancel();
    setState(() => _isPartnerFiltering = true);
    _partnerSkeletonTimer = Timer(const Duration(milliseconds: 240), () {
      if (mounted) setState(() => _isPartnerFiltering = false);
    });
  }

  void _onProductScroll() {
    if (!_productScrollController.hasClients) return;
    if (_isLoadingMoreProducts) return;
    if (_visibleProductLimit >= _lastFilteredProductCount) return;
    final pos = _productScrollController.position;
    if (pos.pixels >= pos.maxScrollExtent - 220) {
      _loadMoreProducts();
    }
  }

  void _loadMoreProducts() {
    if (_isLoadingMoreProducts || _visibleProductLimit >= _lastFilteredProductCount) return;
    setState(() => _isLoadingMoreProducts = true);
    _productLoadMoreTimer?.cancel();
    _productLoadMoreTimer = Timer(const Duration(milliseconds: 380), () {
      if (!mounted) return;
      setState(() {
        _visibleProductLimit += 20;
        _isLoadingMoreProducts = false;
      });
    });
  }

  int get _totalCartItems => _cartQuantities.values.fold<int>(0, (sum, q) => sum + q);

  List<DistributorStockModel> _inventoryStocks(DistributorProvider provider) {
    if (_orderType == 'forward') {
      return provider.clothingItems
          .where((c) => c.isForwardItem)
          .map((c) => DistributorStockModel(clothingItemId: c.id, quantity: 9999, item: c))
          .toList();
    }
    return provider.distributorStocks
        .where((s) => s.quantity > 0 && !s.item.isForwardItem)
        .toList();
  }

  double _totalAmount(List<ClothingItemModel> items) {
    double sum = 0;
    for (final item in items) {
      final qty = _cartQuantities[item.id] ?? 0;
      if (qty > 0) {
        sum += qty * item.wholesalePrice;
      }
    }
    return sum;
  }

  double _totalInventoryCartAmount(DistributorProvider provider) {
    double sum = 0;
    for (final stock in _inventoryStocks(provider)) {
      final qty = _cartQuantities[stock.item.id] ?? 0;
      if (qty > 0) {
        sum += qty * stock.item.wholesalePrice;
      }
    }
    return sum;
  }

  List<AgentModel> _filteredPartners(DistributorProvider provider) {
    final base = provider.activePartners.isNotEmpty ? provider.activePartners : provider.partners;
    final q = _partnerQuery.trim().toLowerCase();
    return base.where((p) {
      if (_cityFilter != 'all' && (p.city ?? '').trim().toLowerCase() != _cityFilter.toLowerCase()) {
        return false;
      }
      if (q.isEmpty) return true;
      final code = (p.partnerCode ?? p.agentCode).toLowerCase();
      return p.shopName.toLowerCase().contains(q) ||
          p.ownerName.toLowerCase().contains(q) ||
          code.contains(q) ||
          p.phone.toLowerCase().contains(q) ||
          (p.city ?? '').toLowerCase().contains(q) ||
          p.address.toLowerCase().contains(q);
    }).toList();
  }

  void _openCityFilterSheet(DistributorProvider provider) {
    final base = provider.activePartners.isNotEmpty ? provider.activePartners : provider.partners;
    final cities = base
        .map((p) => (p.city ?? '').trim())
        .where((c) => c.isNotEmpty)
        .toSet()
        .toList()
      ..sort();

    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 14, 20, 20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Icon(Icons.filter_alt_outlined, color: Color(0xFF1D4ED8), size: 20),
                  const SizedBox(width: 8),
                  const Expanded(
                    child: Text(
                      'Filter Partners by City',
                      style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.close_rounded, size: 20),
                    onPressed: () => Navigator.of(ctx).pop(),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  ChoiceChip(
                    label: const Text('All Cities'),
                    selected: _cityFilter == 'all',
                    onSelected: (_) {
                      setState(() => _cityFilter = 'all');
                      Navigator.of(ctx).pop();
                    },
                  ),
                  for (final city in cities)
                    ChoiceChip(
                      label: Text(city),
                      selected: _cityFilter.toLowerCase() == city.toLowerCase(),
                      onSelected: (_) {
                        setState(() => _cityFilter = city);
                        Navigator.of(ctx).pop();
                      },
                    ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  double _discountValue() => double.tryParse(_discountController.text.trim()) ?? 0.0;

  double _discountAmount(double subtotal) {
    final val = _discountValue();
    if (val <= 0) return 0.0;
    if (_discountMode == 'percent') {
      return (subtotal * val.clamp(0.0, 100.0)) / 100.0;
    }
    return val.clamp(0.0, subtotal);
  }

  double _shippingAmount() {
    if (!_shippingEnabled) return 0.0;
    final val = double.tryParse(_shippingController.text.trim()) ?? 0.0;
    return val < 0 ? 0.0 : val;
  }

  Future<void> _handleNext() async {
    final provider = context.read<DistributorProvider>();
    if (_currentStep == 0) {
      if (_selectedPartner == null) return;
      setState(() => _currentStep = 1);
      return;
    }
    if (_currentStep == 1) {
      if (_totalCartItems == 0) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Please select at least 1 product to continue.')),
        );
        return;
      }
      setState(() => _currentStep = _editingOrderId != null ? 3 : 2);
      return;
    }
    if (_currentStep == 2) {
      setState(() => _currentStep = 3);
      return;
    }
    if (_currentStep == 3) {
      if (_selectedPartner == null || _submittingOrder) return;
      setState(() => _submittingOrder = true);
      try {
        final orderItems = _cartQuantities.entries
            .where((e) => e.value > 0)
            .map((e) => {'clothing_item_id': e.key, 'quantity': e.value})
            .toList();
        final dVal = _discountValue();
        final dType = dVal > 0 ? _discountMode : 'none';
        final res = _editingOrderId != null
            ? await provider.api.updatePartnerOrder(
                _editingOrderId!,
                items: orderItems,
                discountType: dType,
                discountValue: dVal,
                shippingCharge: _shippingAmount(),
                notes: _notesController.text,
              )
            : await provider.api.createPartnerOrder(
                agentId: _selectedPartner!.id,
                orderType: _orderType,
                items: orderItems,
                discountType: dType,
                discountValue: dVal,
                shippingCharge: _shippingAmount(),
                notes: _notesController.text,
              );
        final data = res['data'] as Map<String, dynamic>?;
        final orderId = (data?['id'] as num?)?.toInt() ?? _editingOrderId;
        final orderNum = data?['order_number']?.toString() ??
            'ORD-${DateTime.now().millisecondsSinceEpoch}';
        await provider.refreshAll();
        if (!mounted) return;
        setState(() {
          _confirmedOrderId = orderId;
          _confirmedOrderNumber = orderNum;
          _submittingOrder = false;
          _currentStep = 4;
        });
      } catch (e) {
        if (!mounted) return;
        setState(() => _submittingOrder = false);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(e.toString().replaceFirst('Exception: ', '')),
            backgroundColor: const Color(0xFFDC2626),
          ),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();

    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          // Top Brand Bar (Matches See Your Visit / Market Plan / Partner Hub)
          Container(
            width: double.infinity,
            decoration: const BoxDecoration(
              color: Colors.white,
              border: Border(bottom: BorderSide(color: Color(0xFFF1F5F9), width: 1)),
            ),
            child: SafeArea(
              bottom: false,
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 10),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    const Expanded(
                      child: Text(
                        'redyon',
                        style: TextStyle(
                          color: Color(0xFF1E293B),
                          fontSize: 21,
                          fontWeight: FontWeight.w700,
                          letterSpacing: 1.4,
                          height: 1.05,
                        ),
                      ),
                    ),
                    Container(
                      width: 34,
                      height: 34,
                      decoration: BoxDecoration(
                        color: const Color(0xFFF8FAFC),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                      ),
                      child: const Icon(Icons.headset_mic_outlined, color: Color(0xFF334155), size: 19),
                    ),
                    const SizedBox(width: 10),
                    Container(
                      width: 34,
                      height: 34,
                      decoration: const BoxDecoration(
                        shape: BoxShape.circle,
                        color: Color(0xFF334155),
                      ),
                      child: const Icon(Icons.person_rounded, color: Colors.white, size: 20),
                    ),
                  ],
                ),
              ),
            ),
          ),

          // Flush Rounded-Bottom Toolbar
          Container(
            width: double.infinity,
            padding: const EdgeInsets.fromLTRB(10, 6, 14, 12),
            decoration: const BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.vertical(bottom: Radius.circular(18)),
              border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0))),
            ),
            child: Row(
              children: [
                IconButton(
                  onPressed: () {
                    if (_currentStep > 0 && _currentStep < 4) {
                      setState(() => _currentStep -= 1);
                    } else {
                      Navigator.of(context).pop();
                    }
                  },
                  icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Color(0xFF334155), size: 18),
                  padding: EdgeInsets.zero,
                  constraints: const BoxConstraints(minWidth: 34, minHeight: 34),
                ),
                const SizedBox(width: 4),
                Container(
                  width: 36,
                  height: 36,
                  decoration: BoxDecoration(
                    color: _currentStep == 4 ? const Color(0xFFECFDF5) : const Color(0xFFEFF6FF),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Icon(
                    _currentStep == 4
                        ? Icons.check_circle_outline_rounded
                        : _currentStep == 2
                            ? Icons.percent_rounded
                            : Icons.shopping_bag_outlined,
                    color: _currentStep == 4 ? const Color(0xFF16A34A) : const Color(0xFF1D4ED8),
                    size: 20,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    _currentStep == 2
                        ? 'Discount & Shipping'
                        : _currentStep == 4
                            ? 'Order Successful'
                            : 'Make Order',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 16.5,
                      fontWeight: FontWeight.w600,
                      color: Color(0xFF1E293B),
                    ),
                  ),
                ),
                if (_currentStep != 2)
                  Stack(
                    alignment: Alignment.center,
                    children: [
                      IconButton(
                        tooltip: 'Order Cart',
                        onPressed: _totalCartItems > 0
                            ? () => setState(() => _currentStep = 3)
                            : null,
                        icon: const Icon(Icons.shopping_cart_outlined, color: Color(0xFF0F172A), size: 22),
                      ),
                      Positioned(
                        right: 4,
                        top: 4,
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                          decoration: const BoxDecoration(
                            color: Color(0xFFDC2626),
                            shape: BoxShape.circle,
                          ),
                          constraints: const BoxConstraints(minWidth: 17, minHeight: 17),
                          alignment: Alignment.center,
                          child: Text(
                            '$_totalCartItems',
                            style: const TextStyle(color: Colors.white, fontSize: 9.5, fontWeight: FontWeight.w800),
                          ),
                        ),
                      ),
                    ],
                  ),
              ],
            ),
          ),

          // 4-Step Progress Stepper (hidden on Discount & Shipping and Order Successful)
          if (_currentStep != 2 && _currentStep != 4)
            _OrderStepperBar(currentStep: _currentStep >= 3 ? _currentStep - 1 : _currentStep),

          Expanded(
            child: _currentStep == 0
                ? _buildSelectPartnerStep(provider)
                : _currentStep == 1
                    ? _buildSelectProductsStep(provider)
                    : _currentStep == 2
                        ? _buildDiscountAndShippingStep()
                        : _currentStep == 3
                            ? _buildReviewOrderStep(provider)
                            : _buildConfirmOrderStep(provider),
          ),
        ],
      ),
      bottomNavigationBar: _currentStep == 1
          ? Container(
              decoration: BoxDecoration(
                color: Colors.white,
                border: const Border(top: BorderSide(color: Color(0xFFE2E8F0))),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.05),
                    blurRadius: 10,
                    offset: const Offset(0, -3),
                  ),
                ],
              ),
              padding: const EdgeInsets.fromLTRB(14, 10, 14, 12),
              child: SafeArea(
                top: false,
                child: Row(
                  children: [
                    Container(
                      width: 40,
                      height: 40,
                      decoration: BoxDecoration(
                        color: const Color(0xFFEFF6FF),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Icon(Icons.shopping_cart_outlined, color: Color(0xFF1D4ED8), size: 21),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        '$_totalCartItems ${_totalCartItems == 1 ? 'Item' : 'Items'}',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                      ),
                    ),
                    Text(
                      '₹${_totalInventoryCartAmount(provider).toStringAsFixed(0)}',
                      style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8)),
                    ),
                    const SizedBox(width: 12),
                    FilledButton(
                      onPressed: _totalCartItems > 0 ? _handleNext : null,
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFF1D4ED8),
                        disabledBackgroundColor: const Color(0xFFBFDBFE),
                        foregroundColor: Colors.white,
                        disabledForegroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                      child: const Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text('REVIEW ORDER', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                          SizedBox(width: 5),
                          Icon(Icons.arrow_forward_rounded, size: 16),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            )
          : _currentStep == 2
              ? Container(
                  color: Colors.white,
                  padding: const EdgeInsets.fromLTRB(16, 10, 16, 14),
                  child: SafeArea(
                    top: false,
                    child: Row(
                      children: [
                        Expanded(
                          child: OutlinedButton(
                            onPressed: () {
                              setState(() {
                                _discountController.clear();
                                _shippingController.clear();
                                _shippingEnabled = false;
                                _currentStep = 3;
                              });
                            },
                            style: OutlinedButton.styleFrom(
                              foregroundColor: const Color(0xFF0F172A),
                              side: const BorderSide(color: Color(0xFFCBD5E1)),
                              padding: const EdgeInsets.symmetric(vertical: 14),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: const Text('Skip', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w700)),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          flex: 2,
                          child: FilledButton(
                            onPressed: _handleNext,
                            style: FilledButton.styleFrom(
                              backgroundColor: const Color(0xFF0052CC),
                              foregroundColor: Colors.white,
                              padding: const EdgeInsets.symmetric(vertical: 14),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: const Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Text('Proceed Next', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w700)),
                                SizedBox(width: 6),
                                Icon(Icons.arrow_forward_rounded, size: 18),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                )
              : _currentStep == 3
                  ? Container(
                      color: Colors.white,
                      padding: const EdgeInsets.fromLTRB(16, 10, 16, 14),
                      child: SafeArea(
                        top: false,
                        child: _editingOrderId != null
                            ? Row(
                                children: [
                                  Expanded(
                                    child: SizedBox(
                                      height: 48,
                                      child: OutlinedButton.icon(
                                        onPressed: _submittingOrder ? null : () => setState(() => _currentStep = 1),
                                        icon: const Icon(Icons.add_shopping_cart_rounded, size: 17),
                                        label: const Text('Add More', style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700)),
                                        style: OutlinedButton.styleFrom(
                                          foregroundColor: const Color(0xFF1D4ED8),
                                          side: const BorderSide(color: Color(0xFF93C5FD)),
                                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                        ),
                                      ),
                                    ),
                                  ),
                                  const SizedBox(width: 10),
                                  Expanded(
                                    flex: 2,
                                    child: SizedBox(
                                      height: 48,
                                      child: FilledButton(
                                        onPressed: (_submittingOrder || _totalCartItems == 0) ? null : _handleNext,
                                        style: FilledButton.styleFrom(
                                          backgroundColor: const Color(0xFF1D4ED8),
                                          disabledBackgroundColor: const Color(0xFFBFDBFE),
                                          foregroundColor: Colors.white,
                                          disabledForegroundColor: Colors.white,
                                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                        ),
                                        child: _submittingOrder
                                            ? const SizedBox(
                                                width: 20,
                                                height: 20,
                                                child: CircularProgressIndicator(strokeWidth: 2.2, color: Colors.white),
                                              )
                                            : const Text(
                                                'UPDATE ORDER',
                                                style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700, letterSpacing: 0.4),
                                              ),
                                      ),
                                    ),
                                  ),
                                ],
                              )
                            : SizedBox(
                                height: 48,
                                width: double.infinity,
                                child: FilledButton(
                                  onPressed: _submittingOrder ? null : _handleNext,
                                  style: FilledButton.styleFrom(
                                    backgroundColor: const Color(0xFF1D4ED8),
                                    disabledBackgroundColor: const Color(0xFFBFDBFE),
                                    foregroundColor: Colors.white,
                                    disabledForegroundColor: Colors.white,
                                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                  ),
                                  child: _submittingOrder
                                      ? const SizedBox(
                                          width: 20,
                                          height: 20,
                                          child: CircularProgressIndicator(strokeWidth: 2.2, color: Colors.white),
                                        )
                                      : const Text(
                                          'CONFIRM ORDER',
                                          style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w700, letterSpacing: 0.4),
                                        ),
                                ),
                              ),
                      ),
                    )
                  : null,
    );
  }

  Widget _buildSelectPartnerStep(DistributorProvider provider) {
    final partners = _filteredPartners(provider);

    const palette = <({Color iconColor, Color bgColor, Color idColor})>[
      (iconColor: Color(0xFF16A34A), bgColor: Color(0xFFECFDF5), idColor: Color(0xFF16A34A)),
      (iconColor: Color(0xFF1D4ED8), bgColor: Color(0xFFEFF6FF), idColor: Color(0xFF1D4ED8)),
      (iconColor: Color(0xFF7C3AED), bgColor: Color(0xFFF3E8FF), idColor: Color(0xFF7C3AED)),
      (iconColor: Color(0xFFD97706), bgColor: Color(0xFFFEF3C7), idColor: Color(0xFFD97706)),
    ];

    return Column(
      children: [
        // Clean Search + Filter Bar (matching Partner List section)
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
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
                    controller: _partnerSearchController,
                    onChanged: (v) {
                      _partnerQuery = v;
                      _triggerPartnerSkeleton();
                    },
                    style: const TextStyle(fontSize: 13.5, color: Color(0xFF1E293B)),
                    decoration: InputDecoration(
                      hintText: 'Search by Partner Name, ID or Mobile...',
                      hintStyle: const TextStyle(color: Color(0xFF94A3B8), fontSize: 13),
                      border: InputBorder.none,
                      isDense: true,
                      suffixIcon: _partnerQuery.isNotEmpty
                          ? IconButton(
                              icon: const Icon(Icons.clear_rounded, size: 17, color: Color(0xFF94A3B8)),
                              onPressed: () {
                                _partnerSearchController.clear();
                                _partnerQuery = '';
                                _triggerPartnerSkeleton();
                              },
                            )
                          : null,
                    ),
                  ),
                ),
                Container(height: 22, width: 1, color: const Color(0xFFE2E8F0)),
                IconButton(
                  tooltip: 'Filter by City',
                  onPressed: () => _openCityFilterSheet(provider),
                  icon: Icon(
                    Icons.filter_alt_rounded,
                    size: 20,
                    color: _cityFilter != 'all' ? const Color(0xFF1D4ED8) : const Color(0xFF475569),
                  ),
                ),
              ],
            ),
          ),
        ),

        if (_cityFilter != 'all')
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 6),
            child: Align(
              alignment: Alignment.centerLeft,
              child: Chip(
                label: Text(_cityFilter, style: const TextStyle(fontSize: 11.5, color: Color(0xFF1D4ED8))),
                backgroundColor: const Color(0xFFEFF6FF),
                deleteIcon: const Icon(Icons.close, size: 14),
                onDeleted: () => setState(() => _cityFilter = 'all'),
                visualDensity: VisualDensity.compact,
                side: BorderSide.none,
              ),
            ),
          ),

        // Direct Partner Cards List (matching Partner List section)
        Expanded(
          child: ((provider.isLoading && partners.isEmpty) || _isPartnerFiltering)
              ? const _OrderPartnerSkeletonList()
              : partners.isEmpty
                  ? Center(
                      child: Padding(
                        padding: const EdgeInsets.all(24),
                        child: Container(
                          padding: const EdgeInsets.all(24),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(14),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                          ),
                          child: const Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(Icons.storefront_outlined, size: 38, color: Color(0xFF94A3B8)),
                              SizedBox(height: 10),
                              Text(
                                'No Partners Found',
                                style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w700, color: Color(0xFF1E293B)),
                              ),
                              SizedBox(height: 4),
                              Text(
                                'Convert approved shop visits into partners in "My Partners" to place orders.',
                                textAlign: TextAlign.center,
                                style: TextStyle(fontSize: 12.5, color: Color(0xFF64748B)),
                              ),
                            ],
                          ),
                        ),
                      ),
                    )
                  : ListView.separated(
                      padding: const EdgeInsets.fromLTRB(16, 4, 16, 20),
                      itemCount: partners.length,
                      separatorBuilder: (_, _) => const SizedBox(height: 10),
                      itemBuilder: (_, i) {
                        final partner = partners[i];
                        return Material(
                          color: Colors.white,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14),
                            side: const BorderSide(color: Color(0xFFE2E8F0), width: 1.0),
                          ),
                          clipBehavior: Clip.antiAlias,
                          child: _PartnerSelectRow(
                            partner: partner,
                            colors: palette[i % palette.length],
                            selected: false,
                            onTap: () {
                              setState(() {
                                _selectedPartner = partner;
                                _orderTypeSelected = false;
                                _currentStep = 1;
                              });
                            },
                          ),
                        );
                      },
                    ),
        ),
      ],
    );
  }

  bool get _hasProductFilters =>
      _categoryFilter != 'all' ||
      _styleFilter != 'all' ||
      _fabricFilter != 'all' ||
      _sizeFilter != 'all' ||
      _fitFilter != 'all' ||
      _productQuery.trim().isNotEmpty;

  void _openSelectedPartnerSheet() {
    final partner = _selectedPartner;
    if (partner == null) return;
    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.white,
      sheetAnimationStyle: AnimationStyle(
        duration: const Duration(milliseconds: 320),
        reverseDuration: const Duration(milliseconds: 240),
      ),
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (ctx) => SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 22),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  margin: const EdgeInsets.only(bottom: 14),
                  decoration: BoxDecoration(
                    color: const Color(0xFFCBD5E1),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              Row(
                children: [
                  Container(
                    width: 46,
                    height: 46,
                    decoration: const BoxDecoration(
                      color: Color(0xFFECFDF5),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(Icons.storefront_rounded, color: Color(0xFF16A34A), size: 23),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          partner.shopName,
                          style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                        ),
                        Text(
                          'ID: ${partner.partnerCode ?? partner.agentCode}',
                          style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF16A34A)),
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
              const Divider(height: 22, color: Color(0xFFE2E8F0)),
              Row(
                children: [
                  const Icon(Icons.person_outline_rounded, size: 17, color: Color(0xFF64748B)),
                  const SizedBox(width: 8),
                  Text('Owner: ${partner.ownerName}', style: const TextStyle(fontSize: 13, color: Color(0xFF334155), fontWeight: FontWeight.w600)),
                ],
              ),
              if (partner.phone.isNotEmpty) ...[
                const SizedBox(height: 8),
                Row(
                  children: [
                    const Icon(Icons.phone_outlined, size: 17, color: Color(0xFF64748B)),
                    const SizedBox(width: 8),
                    Text(partner.phone, style: const TextStyle(fontSize: 13, color: Color(0xFF334155))),
                  ],
                ),
              ],
              const SizedBox(height: 8),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(Icons.location_on_outlined, size: 17, color: Color(0xFF64748B)),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      partner.address.isNotEmpty ? partner.address : (partner.city ?? '-'),
                      style: const TextStyle(fontSize: 13, color: Color(0xFF475569)),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 18),
              SizedBox(
                width: double.infinity,
                child: OutlinedButton.icon(
                  onPressed: () {
                    Navigator.of(ctx).pop();
                    setState(() => _currentStep = 0);
                  },
                  icon: const Icon(Icons.swap_horiz_rounded, size: 18),
                  label: const Text('Change Partner', style: TextStyle(fontWeight: FontWeight.w700)),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: const Color(0xFF1D4ED8),
                    side: const BorderSide(color: Color(0xFFBFDBFE)),
                    backgroundColor: const Color(0xFFEFF6FF),
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _openProductFilterSheet({
    required List<String> categories,
    required List<String> styles,
    required List<String> fabrics,
    required List<String> sizes,
    required List<String> fits,
  }) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      sheetAnimationStyle: AnimationStyle(
        duration: const Duration(milliseconds: 320),
        reverseDuration: const Duration(milliseconds: 240),
      ),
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
                const SizedBox(height: 16),
              ],
            );
          }

          return Container(
            constraints: BoxConstraints(maxHeight: MediaQuery.of(context).size.height * 0.78),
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
                        TextField(
                          controller: _productSearchController,
                          onChanged: (v) {
                            setState(() => _productQuery = v);
                            setSheetState(() {});
                          },
                          decoration: InputDecoration(
                            hintText: 'Search by product name, SKU or fabric...',
                            prefixIcon: const Icon(Icons.search_rounded, size: 19),
                            isDense: true,
                            filled: true,
                            fillColor: const Color(0xFFF8FAFC),
                            border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(10),
                              borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                            ),
                          ),
                        ),
                        const SizedBox(height: 16),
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
                                _productSearchController.clear();
                                _productQuery = '';
                                _categoryFilter = 'all';
                                _styleFilter = 'all';
                                _fabricFilter = 'all';
                                _sizeFilter = 'all';
                                _fitFilter = 'all';
                              });
                              Navigator.of(ctx).pop();
                            },
                            style: OutlinedButton.styleFrom(
                              foregroundColor: const Color(0xFF64748B),
                              side: const BorderSide(color: Color(0xFFCBD5E1)),
                              padding: const EdgeInsets.symmetric(vertical: 12),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                            ),
                            child: const Text('Reset', style: TextStyle(fontWeight: FontWeight.w600)),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: FilledButton(
                            onPressed: () => Navigator.of(ctx).pop(),
                            style: FilledButton.styleFrom(
                              backgroundColor: const Color(0xFF1D4ED8),
                              padding: const EdgeInsets.symmetric(vertical: 12),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                            ),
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

  Widget _buildOrderTypeSelectionStep(DistributorProvider provider) {
    final readyCount = provider.distributorStocks.where((s) => s.quantity > 0 && !s.item.isForwardItem).length;
    final forwardCount = provider.clothingItems.where((c) => c.isForwardItem).length;

    Widget buildTypeCard({
      required String type,
      required String title,
      required String subtitle,
      required String badgeText,
      required IconData icon,
      required Color accent,
      required Color bgTint,
    }) {
      return Material(
        color: Colors.white,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: BorderSide(color: accent.withValues(alpha: 0.35), width: 1.3),
        ),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: () {
            setState(() {
              if (_orderType != type) {
                _cartQuantities.clear();
              }
              _orderType = type;
              _orderTypeSelected = true;
              _visibleProductLimit = 20;
            });
          },
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              children: [
                Container(
                  width: 50,
                  height: 50,
                  decoration: BoxDecoration(
                    color: bgTint,
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: Icon(icon, color: accent, size: 26),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        title,
                        style: const TextStyle(
                          fontSize: 15.5,
                          fontWeight: FontWeight.w800,
                          color: Color(0xFF0F172A),
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        subtitle,
                        style: const TextStyle(
                          fontSize: 12.5,
                          color: Color(0xFF64748B),
                          height: 1.3,
                        ),
                      ),
                      const SizedBox(height: 8),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
                        decoration: BoxDecoration(
                          color: bgTint,
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: Text(
                          badgeText,
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                            color: accent,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                Icon(Icons.arrow_forward_ios_rounded, size: 17, color: accent),
              ],
            ),
          ),
        ),
      );
    }

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
      children: [
        if (_selectedPartner != null)
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
            margin: const EdgeInsets.only(bottom: 18),
            decoration: BoxDecoration(
              color: const Color(0xFFF8FAFC),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Row(
              children: [
                const Icon(Icons.storefront_rounded, color: Color(0xFF16A34A), size: 18),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    _selectedPartner!.shopName,
                    style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                  ),
                ),
                TextButton(
                  onPressed: () => setState(() => _currentStep = 0),
                  style: TextButton.styleFrom(visualDensity: VisualDensity.compact),
                  child: const Text('Change'),
                ),
              ],
            ),
          ),
        const Text(
          'ORDER TYPE',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.w900, color: Color(0xFF0F172A), letterSpacing: 0.4),
        ),
        const SizedBox(height: 4),
        const Text(
          'Select order type before choosing products:',
          style: TextStyle(fontSize: 13, color: Color(0xFF64748B)),
        ),
        const SizedBox(height: 16),
        buildTypeCard(
          type: 'ready',
          title: '1. Ready Stock Order',
          subtitle: 'Order from ready stock available in your distributor inventory.',
          badgeText: '$readyCount Ready Stock Items',
          icon: Icons.inventory_2_rounded,
          accent: const Color(0xFF1D4ED8),
          bgTint: const Color(0xFFEFF6FF),
        ),
        const SizedBox(height: 12),
        buildTypeCard(
          type: 'forward',
          title: '2. Forward Order',
          subtitle: 'Order forward items listed directly by REDYON Admin.',
          badgeText: '$forwardCount Forward Items',
          icon: Icons.schedule_send_rounded,
          accent: const Color(0xFFD97706),
          bgTint: const Color(0xFFFFFBEB),
        ),
      ],
    );
  }

  Widget _buildSelectProductsStep(DistributorProvider provider) {
    if (!_orderTypeSelected) {
      return _buildOrderTypeSelectionStep(provider);
    }
    final stocks = _inventoryStocks(provider);
    final q = _productQuery.trim().toLowerCase();

    final filtered = stocks.where((stock) {
      final item = stock.item;
      if (_categoryFilter != 'all' && item.category != _categoryFilter) return false;
      if (_styleFilter != 'all' && (item.style ?? '').trim() != _styleFilter) return false;
      if (_fabricFilter != 'all' && (item.fabric ?? '').trim() != _fabricFilter) return false;
      if (_sizeFilter != 'all' && item.size != _sizeFilter) return false;
      if (_fitFilter != 'all' && (item.fit ?? '').trim() != _fitFilter) return false;
      if (q.isEmpty) return true;
      return item.name.toLowerCase().contains(q) ||
          item.sku.toLowerCase().contains(q) ||
          item.category.toLowerCase().contains(q) ||
          (item.fabric ?? '').toLowerCase().contains(q);
    }).toList();

    _lastFilteredProductCount = filtered.length;
    final visibleCount = math.min(_visibleProductLimit, filtered.length);
    final hasMoreProducts = visibleCount < filtered.length;
    final gridItemCount = visibleCount + (_isLoadingMoreProducts && hasMoreProducts ? _catalogColumns : 0);

    return Column(
      children: [
        // 1. Compact Shop Name + Filter Icon Row (tapping either opens its bottom sheet!)
        Padding(
          padding: const EdgeInsets.fromLTRB(14, 10, 14, 8),
          child: Row(
            children: [
              Expanded(
                child: Material(
                  color: Colors.white,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                    side: const BorderSide(color: Color(0xFFE2E8F0)),
                  ),
                  clipBehavior: Clip.antiAlias,
                  child: InkWell(
                    onTap: _openSelectedPartnerSheet,
                    borderRadius: BorderRadius.circular(12),
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                      child: Row(
                        children: [
                          Container(
                            width: 28,
                            height: 28,
                            decoration: const BoxDecoration(
                              color: Color(0xFFECFDF5),
                              shape: BoxShape.circle,
                            ),
                            child: const Icon(Icons.storefront_rounded, color: Color(0xFF16A34A), size: 16),
                          ),
                          const SizedBox(width: 9),
                          Expanded(
                            child: Text(
                              _selectedPartner?.shopName ?? 'Select Shop',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 13.5,
                                fontWeight: FontWeight.w700,
                                color: Color(0xFF0F172A),
                              ),
                            ),
                          ),
                          InkWell(
                            onTap: () => setState(() => _orderTypeSelected = false),
                            borderRadius: BorderRadius.circular(999),
                            child: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                              margin: const EdgeInsets.only(right: 4),
                              decoration: BoxDecoration(
                                color: _orderType == 'forward' ? const Color(0xFFFFFBEB) : const Color(0xFFEFF6FF),
                                borderRadius: BorderRadius.circular(999),
                              ),
                              child: Text(
                                _orderType == 'forward' ? 'Forward' : 'Ready Stock',
                                style: TextStyle(
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w800,
                                  color: _orderType == 'forward' ? const Color(0xFFD97706) : const Color(0xFF1D4ED8),
                                ),
                              ),
                            ),
                          ),
                          const Icon(Icons.keyboard_arrow_down_rounded, size: 19, color: Color(0xFF64748B)),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),

        // 1b. Search Bar + Filter Button (matching Select Partner)
        Padding(
          padding: const EdgeInsets.fromLTRB(14, 0, 14, 10),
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
                    controller: _productSearchController,
                    onChanged: (v) {
                      setState(() {
                        _productQuery = v;
                        _visibleProductLimit = 20;
                      });
                    },
                    style: const TextStyle(fontSize: 13.5, color: Color(0xFF1E293B)),
                    decoration: InputDecoration(
                      hintText: 'Search by product name, SKU or fabric...',
                      hintStyle: const TextStyle(color: Color(0xFF94A3B8), fontSize: 13),
                      border: InputBorder.none,
                      isDense: true,
                      suffixIcon: _productQuery.isNotEmpty
                          ? IconButton(
                              icon: const Icon(Icons.clear_rounded, size: 17, color: Color(0xFF94A3B8)),
                              onPressed: () {
                                _productSearchController.clear();
                                setState(() {
                                  _productQuery = '';
                                  _visibleProductLimit = 20;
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
                  onPressed: () {
                    final categories = stocks.map((s) => s.item.category).where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
                    final styles = stocks.map((s) => s.item.style ?? '').where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
                    final fabrics = stocks.map((s) => s.item.fabric ?? '').where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
                    final sizes = stocks.map((s) => s.item.size).where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
                    final fits = stocks.map((s) => s.item.fit ?? '').where((e) => e.trim().isNotEmpty).toSet().toList()..sort();
                    _openProductFilterSheet(
                      categories: categories,
                      styles: styles,
                      fabrics: fabrics,
                      sizes: sizes,
                      fits: fits,
                    );
                  },
                  icon: Icon(
                    Icons.filter_alt_rounded,
                    size: 20,
                    color: _hasProductFilters ? const Color(0xFF1D4ED8) : const Color(0xFF475569),
                  ),
                ),
              ],
            ),
          ),
        ),

        // 2. Inventory Product Grid
        Expanded(
          child: (provider.isLoading && stocks.isEmpty)
              ? _OrderProductSkeletonGrid(columns: _catalogColumns)
              : filtered.isEmpty
                  ? Center(
                  child: SingleChildScrollView(
                    padding: const EdgeInsets.all(20),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(Icons.inventory_2_outlined, size: 44, color: Color(0xFF94A3B8)),
                        const SizedBox(height: 10),
                        const Text(
                          'Not Available Right Now',
                          style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: Color(0xFF1E293B)),
                        ),
                        const SizedBox(height: 4),
                        const Text(
                          'Only products purchased and available in your distributor stock appear here.',
                          textAlign: TextAlign.center,
                          style: TextStyle(fontSize: 12.5, color: Color(0xFF64748B)),
                        ),
                        const SizedBox(height: 12),
                        OutlinedButton.icon(
                          onPressed: provider.refreshAll,
                          icon: const Icon(Icons.refresh_rounded, size: 17),
                          label: const Text('Refresh Inventory'),
                        ),
                      ],
                    ),
                  ),
                )
              : GridView.builder(
                  controller: _productScrollController,
                  padding: const EdgeInsets.fromLTRB(14, 2, 14, 18),
                  gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                    crossAxisCount: _catalogColumns,
                    crossAxisSpacing: 10,
                    mainAxisSpacing: 10,
                    childAspectRatio: _catalogColumns == 1
                        ? 1.25
                        : _catalogColumns == 2
                            ? 0.66
                            : 0.56,
                  ),
                  itemCount: gridItemCount,
                  itemBuilder: (_, i) {
                    if (i >= visibleCount) {
                      return _OrderProductSkeletonCard(isCompact: _catalogColumns == 3);
                    }
                    final stock = filtered[i];
                    final item = stock.item;
                    final qty = _cartQuantities[item.id] ?? 0;
                    final isCompact = _catalogColumns == 3;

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
                          // Product Visual / Stock Badge
                          Expanded(
                            child: GestureDetector(
                              onTap: () => Navigator.of(context).push(
                                MaterialPageRoute(
                                  builder: (_) => ProductDetailScreen(
                                    item: item,
                                    currentQty: qty,
                                    availableStock: item.isForwardItem ? null : stock.quantity,
                                    onQuantityChanged: (newQty) {
                                      setState(() {
                                        if (newQty <= 0) {
                                          _cartQuantities.remove(item.id);
                                        } else {
                                          _cartQuantities[item.id] = newQty;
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
                                  child: (item.imageUrl != null && item.imageUrl!.isNotEmpty)
                                      ? Image.network(
                                          item.imageUrl!,
                                          fit: BoxFit.cover,
                                          width: double.infinity,
                                          height: double.infinity,
                                          errorBuilder: (_, _, _) => Center(
                                            child: Icon(
                                              Icons.checkroom_rounded,
                                              size: _catalogColumns == 1 ? 64 : isCompact ? 34 : 48,
                                              color: const Color(0xFF2E5AAC),
                                            ),
                                          ),
                                        )
                                      : Center(
                                          child: Icon(
                                            Icons.checkroom_rounded,
                                            size: _catalogColumns == 1 ? 64 : isCompact ? 34 : 48,
                                            color: const Color(0xFF2E5AAC),
                                          ),
                                        ),
                                ),
                                Positioned(
                                  top: 10,
                                  left: 10,
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                    decoration: BoxDecoration(
                                      color: item.isForwardItem ? const Color(0xFFFFFBEB) : const Color(0xFFECFDF5),
                                      borderRadius: BorderRadius.circular(6),
                                      border: Border.all(
                                        color: item.isForwardItem ? const Color(0xFFFDE68A) : const Color(0xFFA7F3D0),
                                      ),
                                    ),
                                    child: Text(
                                      item.isForwardItem ? 'FORWARD' : 'Stock: ${stock.quantity}',
                                      style: TextStyle(
                                        fontSize: isCompact ? 8.5 : 10,
                                        fontWeight: FontWeight.w700,
                                        color: item.isForwardItem ? const Color(0xFFD97706) : const Color(0xFF059669),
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
                                  style: TextStyle(
                                    fontSize: isCompact ? 11 : 13,
                                    fontWeight: FontWeight.w700,
                                    color: const Color(0xFF0F172A),
                                  ),
                                ),
                                const SizedBox(height: 1),
                                Text(
                                  'Size ${item.size} • ${item.category}',
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: TextStyle(fontSize: isCompact ? 9.5 : 11, color: const Color(0xFF64748B)),
                                ),
                                const SizedBox(height: 4),
                                Row(
                                  children: [
                                    Text(
                                      '₹${item.wholesalePrice.toStringAsFixed(0)}',
                                      style: TextStyle(
                                        fontSize: isCompact ? 12 : 14,
                                        fontWeight: FontWeight.w800,
                                        color: const Color(0xFF0F172A),
                                      ),
                                    ),
                                    if (item.minQty > 1) ...[
                                      const SizedBox(width: 6),
                                      Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                                        decoration: BoxDecoration(
                                          color: const Color(0xFFEFF6FF),
                                          borderRadius: BorderRadius.circular(4),
                                        ),
                                        child: Text(
                                          'Min ${item.minQty}',
                                          style: const TextStyle(fontSize: 9.5, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8)),
                                        ),
                                      ),
                                    ],
                                  ],
                                ),
                                if (item.colors.isNotEmpty) ...[
                                  const SizedBox(height: 4),
                                  GestureDetector(
                                    onTap: () => _openColorPickerSheet(item),
                                    child: Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2.5),
                                      decoration: BoxDecoration(
                                        color: const Color(0xFFF8FAFC),
                                        borderRadius: BorderRadius.circular(5),
                                        border: Border.all(color: const Color(0xFFCBD5E1)),
                                      ),
                                      child: Row(
                                        mainAxisSize: MainAxisSize.min,
                                        children: [
                                          const Icon(Icons.palette_outlined, size: 11, color: Color(0xFF475569)),
                                          const SizedBox(width: 4),
                                          Flexible(
                                            child: Text(
                                              item.colorMode == 'all_compulsory'
                                                  ? 'All ${item.colors.length} Colors'
                                                  : item.colorMode == 'min_colors'
                                                      ? 'Colors (${_selectedColors[item.id]?.length ?? 0}/${item.minColors}+)'
                                                      : 'Colors (${_selectedColors[item.id]?.length ?? 0}/${item.colors.length})',
                                              maxLines: 1,
                                              overflow: TextOverflow.ellipsis,
                                              style: const TextStyle(fontSize: 9.5, fontWeight: FontWeight.w700, color: Color(0xFF334155)),
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ),
                                ],
                                const SizedBox(height: 6),
                                // Bordered - | qty | + Stepper (steps by item.minQty)
                                Container(
                                  height: isCompact ? 28 : 32,
                                  decoration: BoxDecoration(
                                    borderRadius: BorderRadius.circular(8),
                                    border: Border.all(color: const Color(0xFFCBD5E1)),
                                  ),
                                  child: Row(
                                    children: [
                                      Expanded(
                                        child: InkWell(
                                          onTap: qty > 0
                                              ? () => setState(() {
                                                    final step = item.minQty;
                                                    final nextQty = qty - step;
                                                    if (nextQty <= 0) {
                                                      _cartQuantities.remove(item.id);
                                                    } else {
                                                      _cartQuantities[item.id] = nextQty;
                                                    }
                                                  })
                                              : null,
                                          child: Center(
                                            child: Icon(
                                              Icons.remove_rounded,
                                              size: isCompact ? 14 : 17,
                                              color: qty > 0 ? const Color(0xFF1D4ED8) : const Color(0xFFCBD5E1),
                                            ),
                                          ),
                                        ),
                                      ),
                                      Container(width: 1, color: const Color(0xFFE2E8F0)),
                                      Expanded(
                                        child: Center(
                                          child: Text(
                                            '$qty',
                                            style: TextStyle(
                                              fontSize: isCompact ? 11 : 12.5,
                                              fontWeight: FontWeight.w800,
                                              color: const Color(0xFF0F172A),
                                            ),
                                          ),
                                        ),
                                      ),
                                      Container(width: 1, color: const Color(0xFFE2E8F0)),
                                      Expanded(
                                        child: InkWell(
                                          onTap: () {
                                            if (item.colors.isNotEmpty) {
                                              if (item.colorMode == 'all_compulsory') {
                                                _selectedColors[item.id] = item.colors.toSet();
                                              } else if (item.colorMode == 'min_colors' &&
                                                  (_selectedColors[item.id]?.length ?? 0) < item.minColors) {
                                                _openColorPickerSheet(item);
                                                return;
                                              }
                                            }
                                            final step = item.minQty;
                                            final nextQty = qty + step;
                                            if (!item.isForwardItem && nextQty > stock.quantity) {
                                              ScaffoldMessenger.of(context)
                                                ..hideCurrentSnackBar()
                                                ..showSnackBar(
                                                  SnackBar(
                                                    content: Text('Max available stock for ${item.name} is ${stock.quantity}.'),
                                                    duration: const Duration(seconds: 2),
                                                  ),
                                                );
                                              return;
                                            }
                                            setState(() => _cartQuantities[item.id] = nextQty);
                                          },
                                          child: Center(
                                            child: Icon(
                                              Icons.add_rounded,
                                              size: isCompact ? 14 : 17,
                                              color: (item.isForwardItem || qty + item.minQty <= stock.quantity)
                                                  ? const Color(0xFF1D4ED8)
                                                  : const Color(0xFFCBD5E1),
                                            ),
                                          ),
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

  void _openColorPickerSheet(ClothingItemModel item) {
    final current = Set<String>.from(
      item.colorMode == 'all_compulsory'
          ? item.colors
          : (_selectedColors[item.id] ?? <String>{}),
    );

    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          final isAllCompulsory = item.colorMode == 'all_compulsory';
          final minReq = item.colorMode == 'min_colors' ? item.minColors : 0;
          final meetsRule = isAllCompulsory
              ? current.length == item.colors.length
              : current.length >= minReq;

          return SafeArea(
            top: false,
            child: Padding(
              padding: const EdgeInsets.fromLTRB(20, 16, 20, 22),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Select Colors • ${item.name}',
                    style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    isAllCompulsory
                        ? 'All ${item.colors.length} colours are compulsory for this item.'
                        : minReq > 0
                            ? 'Select at least $minReq colour(s) before ordering.'
                            : 'Select preferred colour(s).',
                    style: TextStyle(
                      fontSize: 12,
                      color: isAllCompulsory || minReq > 0 ? const Color(0xFF1D4ED8) : const Color(0xFF64748B),
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  const SizedBox(height: 14),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: item.colors.map((c) {
                      final selected = current.contains(c);
                      return FilterChip(
                        label: Text(c, style: const TextStyle(fontWeight: FontWeight.w600)),
                        selected: selected,
                        onSelected: isAllCompulsory
                            ? null
                            : (val) {
                                setSheetState(() {
                                  if (val) {
                                    current.add(c);
                                  } else {
                                    current.remove(c);
                                  }
                                });
                              },
                      );
                    }).toList(),
                  ),
                  const SizedBox(height: 18),
                  SizedBox(
                    width: double.infinity,
                    child: FilledButton(
                      onPressed: meetsRule
                          ? () {
                              setState(() {
                                _selectedColors[item.id] = current;
                                if ((_cartQuantities[item.id] ?? 0) == 0) {
                                  _cartQuantities[item.id] = item.minQty;
                                }
                              });
                              Navigator.of(ctx).pop();
                            }
                          : null,
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFF1D4ED8),
                        padding: const EdgeInsets.symmetric(vertical: 12),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                      child: Text(
                        meetsRule ? 'Apply Colors & Add (${item.minQty} pcs)' : 'Select at least $minReq colour(s)',
                        style: const TextStyle(fontWeight: FontWeight.w700),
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

  Widget _buildDiscountAndShippingStep() {
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
      children: [
        // Top Info Banner
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: const Color(0xFFEEF2FF),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFFE0E7FF)),
          ),
          child: Row(
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: const BoxDecoration(
                  color: Color(0xFF0052CC),
                  shape: BoxShape.circle,
                ),
                child: const Icon(Icons.percent_rounded, color: Colors.white, size: 21),
              ),
              const SizedBox(width: 12),
              Container(width: 1, height: 32, color: const Color(0xFFCBD5E1)),
              const SizedBox(width: 12),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Apply Discount & Shipping Charge',
                      style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                    ),
                    SizedBox(height: 2),
                    Text(
                      "You can skip this step if you don't want to apply any.",
                      style: TextStyle(fontSize: 12, color: Color(0xFF475569)),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),

        const SizedBox(height: 16),

        // 1. Discount Card
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Row(
                children: [
                  Icon(Icons.local_offer_rounded, color: Color(0xFF0052CC), size: 20),
                  SizedBox(width: 8),
                  Text(
                    'Discount',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              Container(
                height: 44,
                padding: const EdgeInsets.all(3),
                decoration: BoxDecoration(
                  color: const Color(0xFFF1F5F9),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: const Color(0xFFCBD5E1)),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: InkWell(
                        borderRadius: BorderRadius.circular(7),
                        onTap: () => setState(() => _discountMode = 'percent'),
                        child: Container(
                          decoration: BoxDecoration(
                            color: _discountMode == 'percent' ? const Color(0xFF0052CC) : Colors.transparent,
                            borderRadius: BorderRadius.circular(7),
                          ),
                          alignment: Alignment.center,
                          child: Text(
                            '%',
                            style: TextStyle(
                              fontSize: 14.5,
                              fontWeight: FontWeight.w800,
                              color: _discountMode == 'percent' ? Colors.white : const Color(0xFF0F172A),
                            ),
                          ),
                        ),
                      ),
                    ),
                    Expanded(
                      child: InkWell(
                        borderRadius: BorderRadius.circular(7),
                        onTap: () => setState(() => _discountMode = 'amount'),
                        child: Container(
                          decoration: BoxDecoration(
                            color: _discountMode == 'amount' ? const Color(0xFF0052CC) : Colors.transparent,
                            borderRadius: BorderRadius.circular(7),
                          ),
                          alignment: Alignment.center,
                          child: Text(
                            '₹ Amount',
                            style: TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.w700,
                              color: _discountMode == 'amount' ? Colors.white : const Color(0xFF0F172A),
                            ),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 14),
              TextField(
                controller: _discountController,
                keyboardType: const TextInputType.numberWithOptions(decimal: true),
                onChanged: (_) => setState(() {}),
                decoration: InputDecoration(
                  hintText: _discountMode == 'percent'
                      ? 'Enter Discount Percentage'
                      : 'Enter Discount Amount',
                  hintStyle: const TextStyle(fontSize: 13.5, color: Color(0xFF94A3B8)),
                  suffixIcon: Padding(
                    padding: const EdgeInsets.only(right: 14),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Text(
                          _discountMode == 'percent' ? '%' : '₹',
                          style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                        ),
                      ],
                    ),
                  ),
                  filled: true,
                  fillColor: const Color(0xFFF8FAFC),
                  contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(10),
                    borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                  ),
                  enabledBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(10),
                    borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                  ),
                ),
              ),
              const SizedBox(height: 8),
              Text(
                _discountMode == 'percent' ? 'e.g. 5, 10, 15' : 'e.g. 200, 500',
                style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
              ),
            ],
          ),
        ),

        const SizedBox(height: 16),

        // 2. Shipping Charge Card
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Row(
                children: [
                  Icon(Icons.local_shipping_rounded, color: Color(0xFF0052CC), size: 20),
                  SizedBox(width: 8),
                  Text(
                    'Shipping Charge',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              Container(
                height: 44,
                padding: const EdgeInsets.all(3),
                decoration: BoxDecoration(
                  color: const Color(0xFFF1F5F9),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: const Color(0xFFCBD5E1)),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: InkWell(
                        borderRadius: BorderRadius.circular(7),
                        onTap: () => setState(() {
                          _shippingEnabled = false;
                          _shippingController.clear();
                        }),
                        child: Container(
                          decoration: BoxDecoration(
                            color: !_shippingEnabled ? const Color(0xFF0052CC) : Colors.transparent,
                            borderRadius: BorderRadius.circular(7),
                          ),
                          alignment: Alignment.center,
                          child: Text(
                            'NIL',
                            style: TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.w800,
                              color: !_shippingEnabled ? Colors.white : const Color(0xFF0F172A),
                            ),
                          ),
                        ),
                      ),
                    ),
                    Expanded(
                      child: InkWell(
                        borderRadius: BorderRadius.circular(7),
                        onTap: () => setState(() => _shippingEnabled = true),
                        child: Container(
                          decoration: BoxDecoration(
                            color: _shippingEnabled ? const Color(0xFF0052CC) : Colors.transparent,
                            borderRadius: BorderRadius.circular(7),
                          ),
                          alignment: Alignment.center,
                          child: Text(
                            '₹ Amount',
                            style: TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.w700,
                              color: _shippingEnabled ? Colors.white : const Color(0xFF0F172A),
                            ),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 14),
              TextField(
                controller: _shippingController,
                enabled: _shippingEnabled,
                keyboardType: const TextInputType.numberWithOptions(decimal: true),
                onChanged: (_) => setState(() {}),
                decoration: InputDecoration(
                  hintText: 'Enter Shipping Charge Amount',
                  hintStyle: const TextStyle(fontSize: 13.5, color: Color(0xFF94A3B8)),
                  suffixIcon: const Padding(
                    padding: EdgeInsets.only(right: 14),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Text(
                          '₹',
                          style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                        ),
                      ],
                    ),
                  ),
                  filled: true,
                  fillColor: _shippingEnabled ? const Color(0xFFF8FAFC) : const Color(0xFFF1F5F9),
                  contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(10),
                    borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                  ),
                  enabledBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(10),
                    borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                  ),
                ),
              ),
              const SizedBox(height: 8),
              const Text(
                'Enter amount if applicable',
                style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildReviewOrderStep(DistributorProvider provider) {
    final inventoryStocks = _inventoryStocks(provider);
    final selectedStocks = inventoryStocks.where((s) => (_cartQuantities[s.item.id] ?? 0) > 0).toList();
    final inventoryItems = inventoryStocks.map((s) => s.item).toList();
    final subtotal = _totalAmount(inventoryItems);
    final discountAmt = _discountAmount(subtotal);
    final shippingAmt = _shippingAmount();
    final grandTotal = (subtotal - discountAmt + shippingAmt).clamp(0.0, double.infinity);

    return ListView(
      padding: const EdgeInsets.fromLTRB(14, 12, 14, 24),
      children: [
        // 1. Partner Header Card with Change Partner
        if (_selectedPartner != null)
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Row(
              children: [
                Container(
                  width: 44,
                  height: 44,
                  decoration: const BoxDecoration(
                    color: Color(0xFFECFDF5),
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(Icons.storefront_rounded, color: Color(0xFF16A34A), size: 22),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        _selectedPartner!.shopName,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        'ID: ${_selectedPartner!.partnerCode ?? _selectedPartner!.agentCode}',
                        style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Color(0xFF16A34A)),
                      ),
                      const SizedBox(height: 2),
                      Row(
                        children: [
                          const Icon(Icons.location_on_outlined, size: 13, color: Color(0xFF64748B)),
                          const SizedBox(width: 3),
                          Expanded(
                            child: Text(
                              _selectedPartner!.city ?? _selectedPartner!.address,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                OutlinedButton.icon(
                  onPressed: () => setState(() => _currentStep = 0),
                  icon: const Icon(Icons.swap_horiz_rounded, size: 15),
                  label: const Text('Change Partner', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700)),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: const Color(0xFF1D4ED8),
                    side: const BorderSide(color: Color(0xFFCBD5E1)),
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ],
            ),
          ),

        const SizedBox(height: 12),

        // 2. Order Items Card with Thumbnails, Size Chips, Qty Stepper & Trash
        Container(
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
                  Text(
                    'Order Items (${selectedStocks.length})',
                    style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                  ),
                  const Spacer(),
                  InkWell(
                    onTap: () => setState(() => _currentStep = 1),
                    child: const Row(
                      children: [
                        Text('Edit Cart', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8))),
                        SizedBox(width: 4),
                        Icon(Icons.edit_outlined, size: 14, color: Color(0xFF1D4ED8)),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              if (selectedStocks.isEmpty)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 20),
                  child: Center(
                    child: Text('Your cart is empty.', style: TextStyle(color: Color(0xFF64748B))),
                  ),
                )
              else
                for (int idx = 0; idx < selectedStocks.length; idx++) ...[
                  if (idx > 0) const Divider(height: 20, color: Color(0xFFF1F5F9)),
                  Builder(builder: (_) {
                    final stock = selectedStocks[idx];
                    final item = stock.item;
                    final qty = _cartQuantities[item.id] ?? 0;
                    final lineTotal = qty * item.wholesalePrice;
                    final sizeParts = item.size.split(',').map((e) => e.trim()).where((e) => e.isNotEmpty).toList();
                    final subtitleParts = [
                      if ((item.style ?? '').trim().isNotEmpty) item.style!.trim(),
                      if ((item.fabric ?? '').trim().isNotEmpty) item.fabric!.trim(),
                    ];

                    return Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        ClipRRect(
                          borderRadius: BorderRadius.circular(10),
                          child: (item.imageUrl ?? '').isNotEmpty
                              ? Image.network(
                                  item.imageUrl!,
                                  width: 68,
                                  height: 68,
                                  fit: BoxFit.cover,
                                  errorBuilder: (context, error, stackTrace) => _reviewThumbFallback(),
                                )
                              : _reviewThumbFallback(),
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
                                style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                              ),
                              if (subtitleParts.isNotEmpty)
                                Text(
                                  subtitleParts.join(' • '),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                                ),
                              Text(
                                'SKU: ${item.sku}',
                                style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                              ),
                              if (sizeParts.isNotEmpty) ...[
                                const SizedBox(height: 5),
                                Wrap(
                                  spacing: 4,
                                  runSpacing: 4,
                                  children: sizeParts
                                      .take(4)
                                      .map(
                                        (sz) => Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                          decoration: BoxDecoration(
                                            color: const Color(0xFFEFF6FF),
                                            borderRadius: BorderRadius.circular(5),
                                            border: Border.all(color: const Color(0xFFBFDBFE)),
                                          ),
                                          child: Text(
                                            sz,
                                            style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8)),
                                          ),
                                        ),
                                      )
                                      .toList(),
                                ),
                              ],
                            ],
                          ),
                        ),
                        const SizedBox(width: 8),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.end,
                          children: [
                            Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Text(
                                  '₹${item.wholesalePrice.toStringAsFixed(0)}',
                                  style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                                ),
                                const SizedBox(width: 6),
                                InkWell(
                                  onTap: () => setState(() => _cartQuantities.remove(item.id)),
                                  child: const Icon(Icons.delete_outline_rounded, size: 18, color: Color(0xFFDC2626)),
                                ),
                              ],
                            ),
                            const SizedBox(height: 6),
                            Container(
                              decoration: BoxDecoration(
                                border: Border.all(color: const Color(0xFFCBD5E1)),
                                borderRadius: BorderRadius.circular(8),
                              ),
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  InkWell(
                                    onTap: () {
                                      setState(() {
                                        if (qty <= 1) {
                                          _cartQuantities.remove(item.id);
                                        } else {
                                          _cartQuantities[item.id] = qty - 1;
                                        }
                                      });
                                    },
                                    child: const Padding(
                                      padding: EdgeInsets.symmetric(horizontal: 7, vertical: 4),
                                      child: Icon(Icons.remove, size: 14, color: Color(0xFF1D4ED8)),
                                    ),
                                  ),
                                  Padding(
                                    padding: const EdgeInsets.symmetric(horizontal: 8),
                                    child: Text('$qty', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800)),
                                  ),
                                  InkWell(
                                    onTap: () {
                                      if (qty >= stock.quantity) {
                                        ScaffoldMessenger.of(context).showSnackBar(
                                          SnackBar(content: Text('Only ${stock.quantity} pcs available in stock.')),
                                        );
                                        return;
                                      }
                                      setState(() => _cartQuantities[item.id] = qty + 1);
                                    },
                                    child: const Padding(
                                      padding: EdgeInsets.symmetric(horizontal: 7, vertical: 4),
                                      child: Icon(Icons.add, size: 14, color: Color(0xFF1D4ED8)),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              'Total: ₹${lineTotal.toStringAsFixed(0)}',
                              style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Color(0xFF475569)),
                            ),
                          ],
                        ),
                      ],
                    );
                  }),
                ],
            ],
          ),
        ),

        if (discountAmt > 0) ...[
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
            decoration: BoxDecoration(
              color: const Color(0xFFEFF6FF),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: const Color(0xFFBFDBFE)),
            ),
            child: Row(
              children: [
                const Icon(Icons.local_offer_outlined, size: 18, color: Color(0xFF1D4ED8)),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text('Discount Applied', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: Color(0xFF1E3A8A))),
                      Text(
                        _discountMode == 'percent'
                            ? '${_discountValue().toStringAsFixed(0)}% Flat Discount on Entire Order'
                            : 'Flat ₹${discountAmt.toStringAsFixed(0)} Discount Applied',
                        style: const TextStyle(fontSize: 11, color: Color(0xFF475569)),
                      ),
                    ],
                  ),
                ),
                Text(
                  '-₹${discountAmt.toStringAsFixed(0)}',
                  style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF16A34A)),
                ),
              ],
            ),
          ),
        ],

        const SizedBox(height: 12),

        // 4. Totals Breakdown Card
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          child: Column(
            children: [
              Row(
                children: [
                  const Text('Total Qty', style: TextStyle(fontSize: 13, color: Color(0xFF475569))),
                  const Spacer(),
                  Text(
                    '${_cartQuantities.values.fold<int>(0, (sum, q) => sum + q)}',
                    style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Row(
                children: [
                  const Text('Sub Total', style: TextStyle(fontSize: 13, color: Color(0xFF475569))),
                  const Spacer(),
                  Text('₹${subtotal.toStringAsFixed(0)}', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700)),
                ],
              ),
              if (discountAmt > 0) ...[
                const SizedBox(height: 6),
                Row(
                  children: [
                    Text(
                      _discountMode == 'percent' ? 'Discount (${_discountValue().toStringAsFixed(0)}%)' : 'Discount',
                      style: const TextStyle(fontSize: 13, color: Color(0xFF475569)),
                    ),
                    const Spacer(),
                    Text('-₹${discountAmt.toStringAsFixed(0)}', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: Color(0xFF16A34A))),
                  ],
                ),
              ],
              const SizedBox(height: 6),
              Row(
                children: [
                  const Text('Shipping Charges', style: TextStyle(fontSize: 13, color: Color(0xFF475569))),
                  const Spacer(),
                  Text(
                    shippingAmt <= 0 ? 'FREE' : '+₹${shippingAmt.toStringAsFixed(0)}',
                    style: TextStyle(
                      fontSize: 13.5,
                      fontWeight: FontWeight.w700,
                      color: shippingAmt <= 0 ? const Color(0xFF16A34A) : const Color(0xFF0F172A),
                    ),
                  ),
                ],
              ),
              const Divider(height: 18, color: Color(0xFFE2E8F0)),
              Row(
                children: [
                  const Text('Grand Total', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                  const Spacer(),
                  Text(
                    '₹${grandTotal.toStringAsFixed(0)}',
                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                  ),
                ],
              ),
            ],
          ),
        ),

        const SizedBox(height: 12),

        TextField(
          controller: _notesController,
          maxLines: 2,
          decoration: InputDecoration(
            labelText: 'Order Notes / Delivery Instructions (Optional)',
            filled: true,
            fillColor: Colors.white,
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
          ),
        ),
      ],
    );
  }

  Widget _reviewThumbFallback() {
    return Container(
      width: 68,
      height: 68,
      decoration: BoxDecoration(
        color: const Color(0xFFF1F5F9),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: const Icon(Icons.checkroom_rounded, color: Color(0xFF94A3B8), size: 28),
    );
  }

  String _fmtDateTimeShort(DateTime dt) {
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    final hour12 = dt.hour % 12 == 0 ? 12 : dt.hour % 12;
    final min = dt.minute.toString().padLeft(2, '0');
    final period = dt.hour >= 12 ? 'PM' : 'AM';
    return '${dt.day} ${months[dt.month - 1]} ${dt.year}, $hour12:$min $period';
  }

  void _showPoDownloadSheet(String orderNo, double grandTotal) {
    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Icon(Icons.description_outlined, color: Color(0xFF16A34A)),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'Purchase Order: $orderNo',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Text('Partner: ${_selectedPartner?.shopName ?? '-'}', style: const TextStyle(fontSize: 13)),
              Text('Total Pieces: $_totalCartItems pcs', style: const TextStyle(fontSize: 13)),
              Text('Grand Total: ₹${grandTotal.toStringAsFixed(0)}', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700)),
              const SizedBox(height: 16),
              if (_confirmedOrderId != null) ...[
                SizedBox(
                  width: double.infinity,
                  child: FilledButton.icon(
                    onPressed: () async {
                      final oid = _confirmedOrderId!;
                      Navigator.of(ctx).pop();
                      await PoPdfDownloader.downloadAndOpen(
                        context,
                        orderId: oid,
                        orderNumber: orderNo,
                      );
                    },
                    icon: const Icon(Icons.picture_as_pdf_rounded, size: 18),
                    label: const Text('Download PO PDF', style: TextStyle(fontWeight: FontWeight.w700)),
                    style: FilledButton.styleFrom(
                      backgroundColor: const Color(0xFF16A34A),
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                ),
                const SizedBox(height: 8),
              ],
              SizedBox(
                width: double.infinity,
                child: OutlinedButton.icon(
                  onPressed: () {
                    Clipboard.setData(ClipboardData(
                      text: 'REDYON Purchase Order\nPO No: $orderNo\nPartner: ${_selectedPartner?.shopName ?? '-'}\nPieces: $_totalCartItems\nTotal: ₹${grandTotal.toStringAsFixed(0)}',
                    ));
                    Navigator.of(ctx).pop();
                    ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(content: Text('Purchase Order summary copied!')),
                    );
                  },
                  icon: const Icon(Icons.copy_rounded, size: 18),
                  label: const Text('Copy PO Summary'),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: const Color(0xFF16A34A),
                    side: const BorderSide(color: Color(0xFFA7F3D0)),
                    padding: const EdgeInsets.symmetric(vertical: 11),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildConfirmOrderStep(DistributorProvider provider) {
    final now = DateTime.now();
    final orderNo = _confirmedOrderNumber ?? 'ORD-${now.millisecondsSinceEpoch}';
    final inventoryItems = _inventoryStocks(provider).map((s) => s.item).toList();
    final subtotal = _totalAmount(inventoryItems);
    final discountAmt = _discountAmount(subtotal);
    final shippingAmt = _shippingAmount();
    final grandTotal = (subtotal - discountAmt + shippingAmt).clamp(0.0, double.infinity);

    return ListView(
      padding: const EdgeInsets.fromLTRB(14, 12, 14, 24),
      children: [
        // 1. Animated Hero Order Placed Successfully Card (with Purchase Order No. + Download PO)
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
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: const Color(0xFFE2E8F0)),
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
                      builder: (context, scale, child) => Transform.scale(scale: scale, child: child),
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
                            decoration: const BoxDecoration(
                              color: Color(0xFF16A34A),
                              shape: BoxShape.circle,
                            ),
                            child: const Icon(Icons.check_rounded, color: Colors.white, size: 28),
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
                            'Order Placed Successfully!',
                            style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Color(0xFF16A34A)),
                          ),
                          SizedBox(height: 4),
                          Text(
                            'Your order has been placed successfully.\nThank you for your business.',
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
                                  const Text('Order Date', style: TextStyle(fontSize: 10, color: Color(0xFF64748B))),
                                  Text(
                                    _fmtDateTimeShort(now),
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
                          color: const Color(0xFFF8FAFC),
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(color: const Color(0xFFE2E8F0)),
                        ),
                        child: Row(
                          children: [
                            const Icon(Icons.person_outline_rounded, size: 17, color: Color(0xFF16A34A)),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Text('Partner', style: TextStyle(fontSize: 10, color: Color(0xFF64748B))),
                                  Text(
                                    _selectedPartner?.shopName ?? '-',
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
                  ],
                ),
                const Divider(height: 22, color: Color(0xFFE2E8F0)),
                // Purchase Order No. (Full Width) + Normal Download PO Button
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
                        child: const Icon(Icons.description_outlined, color: Color(0xFF16A34A), size: 18),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('Purchase Order No.', style: TextStyle(fontSize: 10.5, color: Color(0xFF64748B))),
                            Text(
                              orderNo,
                              style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: Color(0xFF16A34A)),
                            ),
                          ],
                        ),
                      ),
                      IconButton(
                        tooltip: 'Copy PO No.',
                        onPressed: () {
                          Clipboard.setData(ClipboardData(text: orderNo));
                          ScaffoldMessenger.of(context).showSnackBar(
                            const SnackBar(content: Text('Order number copied!')),
                          );
                        },
                        icon: const Icon(Icons.copy_rounded, size: 18, color: Color(0xFF1D4ED8)),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 10),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton.icon(
                    onPressed: () {
                      if (_confirmedOrderId != null) {
                        PoPdfDownloader.downloadAndOpen(
                          context,
                          orderId: _confirmedOrderId!,
                          orderNumber: orderNo,
                        );
                      } else {
                        _showPoDownloadSheet(orderNo, grandTotal);
                      }
                    },
                    icon: const Icon(Icons.download_rounded, size: 18),
                    label: const Text('Download PO', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                    style: FilledButton.styleFrom(
                      backgroundColor: const Color(0xFF16A34A),
                      padding: const EdgeInsets.symmetric(vertical: 11),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),

        const SizedBox(height: 12),

        // 3. Order Timeline (Full Width, Clean Vertical Steps)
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
              const Text('Order Timeline', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
              const SizedBox(height: 12),
              _TimelineStepRow(
                title: 'Order Confirmed',
                subtitle: '${_fmtDateTimeShort(now)} • Your order has been confirmed.',
                isDone: true,
                isActive: false,
                showLine: true,
              ),
              const _TimelineStepRow(
                title: 'Order Processing',
                subtitle: 'We are processing your order.',
                isDone: false,
                isActive: true,
                showLine: true,
              ),
              const _TimelineStepRow(
                title: 'Order Dispatched',
                subtitle: 'Your order will be dispatched soon.',
                isDone: false,
                isActive: false,
                showLine: true,
              ),
              const _TimelineStepRow(
                title: 'Order Delivered',
                subtitle: 'Your order will be delivered soon.',
                isDone: false,
                isActive: false,
                showLine: false,
              ),
            ],
          ),
        ),

        const SizedBox(height: 12),

        // 3b. Need Help Card (Estimated Delivery Removed)
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          child: Row(
            children: [
              Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(
                  color: const Color(0xFFEFF6FF),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Icon(Icons.headset_mic_outlined, size: 19, color: Color(0xFF1D4ED8)),
              ),
              const SizedBox(width: 12),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Need Help?', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
                    SizedBox(height: 2),
                    Text(
                      'Have any query? Contact our support team.',
                      style: TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                    ),
                  ],
                ),
              ),
              OutlinedButton(
                onPressed: () {
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('REDYON Support: support@redyon.com')),
                  );
                },
                style: OutlinedButton.styleFrom(
                  foregroundColor: const Color(0xFF1D4ED8),
                  side: const BorderSide(color: Color(0xFFCBD5E1)),
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  minimumSize: Size.zero,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                ),
                child: const Text('Contact', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
              ),
            ],
          ),
        ),

        const SizedBox(height: 14),

        // 4. Bottom Buttons: View Order Summary | Continue Ordering
        Row(
          children: [
            Expanded(
              child: OutlinedButton(
                onPressed: () => Navigator.of(context).pushReplacement(
                  MaterialPageRoute(builder: (_) => const ViewOrdersScreen()),
                ),
                style: OutlinedButton.styleFrom(
                  foregroundColor: const Color(0xFF0F172A),
                  side: const BorderSide(color: Color(0xFFCBD5E1)),
                  padding: const EdgeInsets.symmetric(vertical: 13),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
                child: const Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(Icons.list_alt_rounded, size: 17, color: Color(0xFF1D4ED8)),
                    SizedBox(width: 6),
                    Flexible(child: Text('View Order Summary', maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700))),
                  ],
                ),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: FilledButton(
                onPressed: () {
                  setState(() {
                    _cartQuantities.clear();
                    _discountController.clear();
                    _shippingController.clear();
                    _shippingEnabled = false;
                    _notesController.clear();
                    _selectedPartner = null;
                    _confirmedOrderId = null;
                    _confirmedOrderNumber = null;
                    _currentStep = 0;
                  });
                },
                style: FilledButton.styleFrom(
                  backgroundColor: const Color(0xFF0052CC),
                  padding: const EdgeInsets.symmetric(vertical: 13),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
                child: const Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(Icons.shopping_bag_outlined, size: 17),
                    SizedBox(width: 6),
                    Flexible(child: Text('Continue Ordering', maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700))),
                  ],
                ),
              ),
            ),
          ],
        ),

        const SizedBox(height: 14),

        // 6. Footer Trust Bar
        const Row(
          children: [
            Icon(Icons.verified_user_outlined, size: 14, color: Color(0xFF64748B)),
            SizedBox(width: 5),
            Text('Secure Transaction', style: TextStyle(fontSize: 11, color: Color(0xFF64748B))),
            Spacer(),
            Text('Thank you for choosing Redyon!', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF475569))),
          ],
        ),
      ],
    );
  }
}

class _OrderStepperBar extends StatelessWidget {
  final int currentStep;

  const _OrderStepperBar({required this.currentStep});

  @override
  Widget build(BuildContext context) {
    const labels = ['Select Partner', 'Select Products', 'Review Order', 'Confirm Order'];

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
                              : i <= currentStep
                                  ? const Color(0xFF1D4ED8)
                                  : const Color(0xFFE2E8F0),
                        ),
                      ),
                      Container(
                        width: 26,
                        height: 26,
                        decoration: BoxDecoration(
                          color: i < currentStep
                              ? const Color(0xFF16A34A)
                              : i == currentStep
                                  ? const Color(0xFF1D4ED8)
                                  : const Color(0xFFE2E8F0),
                          shape: BoxShape.circle,
                        ),
                        alignment: Alignment.center,
                        child: i < currentStep
                            ? const Icon(Icons.check_rounded, color: Colors.white, size: 15)
                            : Text(
                                '${i + 1}',
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w800,
                                  color: i == currentStep ? Colors.white : const Color(0xFF94A3B8),
                                ),
                              ),
                      ),
                      Expanded(
                        child: Container(
                          height: 1.5,
                          color: i == labels.length - 1
                              ? Colors.transparent
                              : i < currentStep
                                  ? const Color(0xFF1D4ED8)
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
                      fontWeight: i == currentStep ? FontWeight.w700 : FontWeight.w500,
                      color: i == currentStep ? const Color(0xFF1D4ED8) : const Color(0xFF64748B),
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
}

class _PartnerSelectRow extends StatelessWidget {
  final AgentModel partner;
  final ({Color iconColor, Color bgColor, Color idColor}) colors;
  final bool selected;
  final VoidCallback onTap;

  const _PartnerSelectRow({
    required this.partner,
    required this.colors,
    required this.selected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final partnerId = partner.partnerCode ?? partner.agentCode;
    final locationText = (partner.city != null && partner.city!.trim().isNotEmpty)
        ? partner.city!
        : partner.address;

    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(14),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
        child: Row(
          children: [
            Container(
              width: 46,
              height: 46,
              decoration: BoxDecoration(
                color: colors.bgColor,
                shape: BoxShape.circle,
              ),
              child: Icon(Icons.storefront_rounded, color: colors.iconColor, size: 22),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    partner.shopName,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 14.5,
                      fontWeight: FontWeight.w700,
                      color: Color(0xFF0F172A),
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    'ID: $partnerId',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                      color: colors.idColor,
                    ),
                  ),
                  const SizedBox(height: 3),
                  Row(
                    children: [
                      const Icon(Icons.location_on_outlined, size: 13.5, color: Color(0xFF64748B)),
                      const SizedBox(width: 3),
                      Expanded(
                        child: Text(
                          locationText,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            const Icon(
              Icons.chevron_right_rounded,
              color: Color(0xFF64748B),
              size: 22,
            ),
          ],
        ),
      ),
    );
  }
}

class _OrderPartnerSkeletonList extends StatelessWidget {
  const _OrderPartnerSkeletonList();

  @override
  Widget build(BuildContext context) {
    return ListView.separated(
      padding: const EdgeInsets.fromLTRB(16, 4, 16, 20),
      itemCount: 5,
      separatorBuilder: (_, _) => const SizedBox(height: 10),
      itemBuilder: (_, _) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: const Color(0xFFE2E8F0)),
        ),
        child: Row(
          children: [
            Container(
              width: 46,
              height: 46,
              decoration: const BoxDecoration(color: Color(0xFFF1F5F9), shape: BoxShape.circle),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(height: 14, width: 150, decoration: BoxDecoration(color: const Color(0xFFE2E8F0), borderRadius: BorderRadius.circular(6))),
                  const SizedBox(height: 6),
                  Container(height: 11, width: 95, decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(6))),
                  const SizedBox(height: 6),
                  Container(height: 11, width: 130, decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(6))),
                ],
              ),
            ),
            Container(width: 18, height: 18, decoration: BoxDecoration(color: const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(6))),
          ],
        ),
      ),
    );
  }
}

class _TimelineStepRow extends StatelessWidget {
  final String title;
  final String subtitle;
  final bool isDone;
  final bool isActive;
  final bool showLine;

  const _TimelineStepRow({
    required this.title,
    required this.subtitle,
    required this.isDone,
    required this.isActive,
    required this.showLine,
  });

  @override
  Widget build(BuildContext context) {
    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Column(
            children: [
              Container(
                width: 22,
                height: 22,
                decoration: BoxDecoration(
                  color: isDone
                      ? const Color(0xFF16A34A)
                      : isActive
                          ? const Color(0xFF1D4ED8)
                          : Colors.white,
                  shape: BoxShape.circle,
                  border: Border.all(
                    color: isDone
                        ? const Color(0xFF16A34A)
                        : isActive
                            ? const Color(0xFF1D4ED8)
                            : const Color(0xFFCBD5E1),
                    width: 1.5,
                  ),
                ),
                child: isDone
                    ? const Icon(Icons.check_rounded, color: Colors.white, size: 14)
                    : isActive
                        ? const Icon(Icons.access_time_filled_rounded, color: Colors.white, size: 13)
                        : null,
              ),
              if (showLine)
                Expanded(
                  child: Container(
                    width: 2,
                    margin: const EdgeInsets.symmetric(vertical: 2),
                    color: isDone ? const Color(0xFFA7F3D0) : const Color(0xFFE2E8F0),
                  ),
                ),
            ],
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                      color: (isDone || isActive) ? const Color(0xFF0F172A) : const Color(0xFF64748B),
                    ),
                  ),
                  const SizedBox(height: 1),
                  Text(
                    subtitle,
                    style: const TextStyle(fontSize: 10.5, color: Color(0xFF64748B), height: 1.3),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _OrderProductSkeletonGrid extends StatelessWidget {
  final int columns;

  const _OrderProductSkeletonGrid({required this.columns});

  @override
  Widget build(BuildContext context) {
    return GridView.builder(
      padding: const EdgeInsets.fromLTRB(14, 2, 14, 18),
      gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: columns,
        crossAxisSpacing: 10,
        mainAxisSpacing: 10,
        childAspectRatio: columns == 1
            ? 1.25
            : columns == 2
                ? 0.66
                : 0.56,
      ),
      itemCount: 6,
      itemBuilder: (_, _) => _OrderProductSkeletonCard(isCompact: columns == 3),
    );
  }
}

class _OrderProductSkeletonCard extends StatefulWidget {
  final bool isCompact;

  const _OrderProductSkeletonCard({required this.isCompact});

  @override
  State<_OrderProductSkeletonCard> createState() => _OrderProductSkeletonCardState();
}

class _OrderProductSkeletonCardState extends State<_OrderProductSkeletonCard>
    with SingleTickerProviderStateMixin {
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
    return FadeTransition(
      opacity: Tween<double>(begin: 0.45, end: 1.0).animate(
        CurvedAnimation(parent: _ctrl, curve: Curves.easeInOut),
      ),
      child: Container(
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: const Color(0xFFE2E8F0)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(
              child: Container(
                margin: const EdgeInsets.all(6),
                decoration: BoxDecoration(
                  color: const Color(0xFFF1F5F9),
                  borderRadius: BorderRadius.circular(10),
                ),
              ),
            ),
            Padding(
              padding: EdgeInsets.fromLTRB(
                widget.isCompact ? 6 : 10,
                2,
                widget.isCompact ? 6 : 10,
                widget.isCompact ? 6 : 8,
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    height: 12,
                    width: double.infinity,
                    decoration: BoxDecoration(
                      color: const Color(0xFFE2E8F0),
                      borderRadius: BorderRadius.circular(6),
                    ),
                  ),
                  const SizedBox(height: 6),
                  Container(
                    height: 10,
                    width: 72,
                    decoration: BoxDecoration(
                      color: const Color(0xFFF1F5F9),
                      borderRadius: BorderRadius.circular(6),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Container(
                    height: 28,
                    width: double.infinity,
                    decoration: BoxDecoration(
                      color: const Color(0xFFF1F5F9),
                      borderRadius: BorderRadius.circular(8),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

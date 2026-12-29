import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../providers/distributor_provider.dart';
import '../widgets/redyon_sub_header.dart';

class PerformanceOverviewScreen extends StatefulWidget {
  final VoidCallback onBack;

  const PerformanceOverviewScreen({super.key, required this.onBack});

  @override
  State<PerformanceOverviewScreen> createState() => _PerformanceOverviewScreenState();
}

class _PerformanceOverviewScreenState extends State<PerformanceOverviewScreen> {
  bool _loading = true;
  List<Map<String, dynamic>> _orders = [];
  int _ordersTotalCount = 0;
  List<Map<String, dynamic>> _purchases = [];
  int _myListingsCount = 0;
  int _exchangeOffersCount = 0;
  int _exchangeOrdersCount = 0;

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  Future<void> _loadData() async {
    setState(() => _loading = true);
    final provider = context.read<DistributorProvider>();
    try {
      final results = await Future.wait([
        provider.api.listPartnerOrders(perPage: 50),
        provider.api.getPurchases(perPage: 50),
        provider.api.getExchanges(),
      ]);

      final orderRes = results[0] as ({List<Map<String, dynamic>> orders, bool hasMore, int total});
      final purRes = results[1] as Map<String, dynamic>;
      final exRes = results[2] as Map<String, dynamic>;

      final purData = purRes['data'];
      final purList = purData is List
          ? purData.whereType<Map<String, dynamic>>().toList()
          : (purData is Map && purData['data'] is List)
              ? (purData['data'] as List).whereType<Map<String, dynamic>>().toList()
              : <Map<String, dynamic>>[];

      final exData = exRes['data'] as Map<String, dynamic>? ?? {};
      final myListings = (exData['my_listings'] as List? ?? []).length;
      final myStockOffers = (exData['my_stock_offers'] as List? ?? []).length;
      final purchaseOffers = (exData['purchase_offers'] as List? ?? []).length;
      final salesOrders = (exData['sales_exchange_orders'] as List? ?? []).length;
      final purOrders = (exData['purchase_exchange_orders'] as List? ?? []).length;

      if (!mounted) return;
      setState(() {
        _orders = orderRes.orders;
        _ordersTotalCount = orderRes.total;
        _purchases = purList;
        _myListingsCount = myListings;
        _exchangeOffersCount = myStockOffers + purchaseOffers;
        _exchangeOrdersCount = salesOrders + purOrders;
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() => _loading = false);
    }
  }

  double _sumAmount(List<Map<String, dynamic>> list, List<String> keys) {
    double sum = 0;
    for (final row in list) {
      for (final k in keys) {
        final v = (row[k] as num?)?.toDouble();
        if (v != null && v > 0) {
          sum += v;
          break;
        }
      }
    }
    return sum;
  }

  Map<String, int> _statusCounts(List<Map<String, dynamic>> list) {
    final map = <String, int>{'pending': 0, 'approved': 0, 'dispatched': 0, 'delivered': 0};
    for (final row in list) {
      final st = (row['status'] ?? 'pending').toString().toLowerCase();
      if (st == 'delivered' || st == 'completed') {
        map['delivered'] = (map['delivered'] ?? 0) + 1;
      } else if (st == 'dispatched' || st == 'dispatch') {
        map['dispatched'] = (map['dispatched'] ?? 0) + 1;
      } else if (st == 'approved' || st == 'packing') {
        map['approved'] = (map['approved'] ?? 0) + 1;
      } else {
        map['pending'] = (map['pending'] ?? 0) + 1;
      }
    }
    return map;
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final user = provider.user;
    final partnersCount = provider.partners.length;
    final totalShops = provider.agents.length;
    final totalStockPcs = provider.distributorStocks.fold<int>(0, (s, e) => s + e.quantity);
    final totalStockValue = provider.distributorStocks.fold<double>(0, (s, e) => s + (e.quantity * e.item.wholesalePrice));
    final totalKm = provider.trackingSessions.fold<double>(0, (s, e) => s + e.totalDistanceKm);

    final salesAmount = _sumAmount(_orders, ['total_amount', 'grand_total', 'amount']);
    final purchaseAmount = _sumAmount(_purchases, ['total_amount', 'grand_total', 'amount']);
    final totalBiz = salesAmount + purchaseAmount;
    final pct = totalBiz > 0 ? (salesAmount / totalBiz).clamp(0.0, 1.0) : 0.0;

    final orderCounts = _statusCounts(_orders);
    final purchaseCounts = _statusCounts(_purchases);

    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          RedyonSubHeader(
            title: 'Performance',
            icon: Icons.bar_chart_rounded,
            iconColor: const Color(0xFF1D4ED8),
            iconBgColor: const Color(0xFFEFF6FF),
            onBack: widget.onBack,
            trailing: IconButton(
              icon: const Icon(Icons.refresh_rounded, color: Color(0xFF0F172A)),
              onPressed: () async {
                await provider.refreshAll();
                await _loadData();
              },
            ),
          ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : RefreshIndicator(
                    onRefresh: () async {
                      await provider.refreshAll();
                      await _loadData();
                    },
                    child: ListView(
                      padding: const EdgeInsets.fromLTRB(14, 14, 14, 28),
                      children: [
                        // Hero Target & Achievement Card
                        Container(
                          padding: const EdgeInsets.all(18),
                          decoration: BoxDecoration(
                            gradient: const LinearGradient(
                              colors: [Color(0xFF0F172A), Color(0xFF1E3A8A)],
                              begin: Alignment.topLeft,
                              end: Alignment.bottomRight,
                            ),
                            borderRadius: BorderRadius.circular(20),
                            boxShadow: [
                              BoxShadow(
                                color: const Color(0xFF1E3A8A).withValues(alpha: 0.22),
                                blurRadius: 16,
                                offset: const Offset(0, 6),
                              ),
                            ],
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  CircleAvatar(
                                    radius: 22,
                                    backgroundColor: const Color(0xFFF59E0B),
                                    child: Text(
                                      (user?.name ?? 'D').substring(0, 1).toUpperCase(),
                                      style: const TextStyle(color: Color(0xFF0F172A), fontWeight: FontWeight.w800, fontSize: 18),
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          user?.name ?? 'Distributor',
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w800),
                                        ),
                                        const SizedBox(height: 2),
                                        Text(
                                          '${user?.distributorCode ?? 'DIST'} • ${user?.territoryName ?? 'Territory'}',
                                          style: const TextStyle(color: Color(0xFFCBD5E1), fontSize: 12, fontWeight: FontWeight.w600),
                                        ),
                                      ],
                                    ),
                                  ),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                                    decoration: BoxDecoration(
                                      color: Colors.white.withValues(alpha: 0.14),
                                      borderRadius: BorderRadius.circular(999),
                                    ),
                                    child: Text(
                                      '${(pct * 100).toStringAsFixed(0)}% Goal',
                                      style: const TextStyle(color: Color(0xFFFDE68A), fontSize: 11.5, fontWeight: FontWeight.w800),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 16),
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      const Text('TOTAL SALES', style: TextStyle(color: Color(0xFF94A3B8), fontSize: 10.5, fontWeight: FontWeight.w700, letterSpacing: 0.7)),
                                      const SizedBox(height: 2),
                                      Text('₹${salesAmount.toStringAsFixed(0)}', style: const TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.w800)),
                                    ],
                                  ),
                                  Column(
                                    crossAxisAlignment: CrossAxisAlignment.end,
                                    children: [
                                      const Text('TOTAL PURCHASES', style: TextStyle(color: Color(0xFF94A3B8), fontSize: 10.5, fontWeight: FontWeight.w700, letterSpacing: 0.7)),
                                      const SizedBox(height: 2),
                                      Text('₹${purchaseAmount.toStringAsFixed(0)}', style: const TextStyle(color: Color(0xFFBAE6FD), fontSize: 15, fontWeight: FontWeight.w800)),
                                    ],
                                  ),
                                ],
                              ),
                              const SizedBox(height: 10),
                              ClipRRect(
                                borderRadius: BorderRadius.circular(999),
                                child: LinearProgressIndicator(
                                  value: pct,
                                  minHeight: 7,
                                  backgroundColor: Colors.white.withValues(alpha: 0.16),
                                  valueColor: const AlwaysStoppedAnimation<Color>(Color(0xFF38BDF8)),
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 10),
                        // 2-Column Aesthetic KPI Grid
                        GridView.count(
                          padding: EdgeInsets.zero,
                          crossAxisCount: 2,
                          shrinkWrap: true,
                          physics: const NeverScrollableScrollPhysics(),
                          crossAxisSpacing: 10,
                          mainAxisSpacing: 10,
                          childAspectRatio: 1.6,
                          children: [
                            _kpiCard(
                              title: 'Sales Orders',
                              value: '$_ordersTotalCount',
                              sub: '₹${salesAmount.toStringAsFixed(0)}',
                              icon: Icons.shopping_bag_outlined,
                              color: const Color(0xFF1D4ED8),
                              bg: const Color(0xFFEFF6FF),
                            ),
                            _kpiCard(
                              title: 'Purchases',
                              value: '${_purchases.length}',
                              sub: '₹${purchaseAmount.toStringAsFixed(0)}',
                              icon: Icons.inventory_2_outlined,
                              color: const Color(0xFF059669),
                              bg: const Color(0xFFECFDF5),
                            ),
                            _kpiCard(
                              title: 'Available Stock',
                              value: '$totalStockPcs pcs',
                              sub: '₹${totalStockValue.toStringAsFixed(0)} value',
                              icon: Icons.warehouse_outlined,
                              color: const Color(0xFF7C3AED),
                              bg: const Color(0xFFF5F3FF),
                            ),
                            _kpiCard(
                              title: 'Partners & Visits',
                              value: '$partnersCount Partners',
                              sub: '$totalShops Total Shops',
                              icon: Icons.storefront_outlined,
                              color: const Color(0xFFEA580C),
                              bg: const Color(0xFFFFF7ED),
                            ),
                            _kpiCard(
                              title: 'Smart Exchange',
                              value: '$_myListingsCount Listings',
                              sub: '$_exchangeOffersCount Offers • $_exchangeOrdersCount Orders',
                              icon: Icons.sync_rounded,
                              color: const Color(0xFF0284C7),
                              bg: const Color(0xFFF0F9FF),
                            ),
                            _kpiCard(
                              title: 'Field Distance',
                              value: '${totalKm.toStringAsFixed(1)} km',
                              sub: '${provider.trackingSessions.length} Routes',
                              icon: Icons.route_rounded,
                              color: const Color(0xFFD97706),
                              bg: const Color(0xFFFFFBEB),
                            ),
                          ],
                        ),
                        const SizedBox(height: 14),
                        // Order & Purchase Status Breakdown
                        _statusBreakdownCard('SALES ORDER STATUS', orderCounts, const Color(0xFF1D4ED8)),
                        const SizedBox(height: 10),
                        _statusBreakdownCard('PURCHASE STATUS', purchaseCounts, const Color(0xFF059669)),
                        const SizedBox(height: 14),
                        // Recent Activity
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
                              const Text(
                                'RECENT ORDERS & PURCHASES',
                                style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.7),
                              ),
                              const SizedBox(height: 10),
                              if (_orders.isEmpty && _purchases.isEmpty)
                                const Padding(
                                  padding: EdgeInsets.symmetric(vertical: 14),
                                  child: Center(
                                    child: Text('No recent activity yet.', style: TextStyle(color: Color(0xFF64748B), fontSize: 12.5)),
                                  ),
                                )
                              else ...[
                                for (final o in _orders.take(4))
                                  _activityRow(
                                    title: (o['order_number'] ?? 'Order #${o['id']}').toString(),
                                    subtitle: (o['partner_name'] ?? o['agent']?['shop_name'] ?? 'Partner Order').toString(),
                                    amount: '₹${((o['total_amount'] ?? o['grand_total'] ?? 0) as num).toStringAsFixed(0)}',
                                    status: (o['status'] ?? 'pending').toString(),
                                    icon: Icons.outbox_rounded,
                                    accent: const Color(0xFF1D4ED8),
                                  ),
                                for (final p in _purchases.take(4))
                                  _activityRow(
                                    title: (p['purchase_number'] ?? 'Purchase #${p['id']}').toString(),
                                    subtitle: 'Factory Purchase',
                                    amount: '₹${((p['total_amount'] ?? p['grand_total'] ?? 0) as num).toStringAsFixed(0)}',
                                    status: (p['status'] ?? 'pending').toString(),
                                    icon: Icons.move_to_inbox_rounded,
                                    accent: const Color(0xFF059669),
                                  ),
                              ],
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
          ),
        ],
      ),
    );
  }

  Widget _kpiCard({
    required String title,
    required String value,
    required String sub,
    required IconData icon,
    required Color color,
    required Color bg,
  }) {
    return Container(
      padding: const EdgeInsets.all(13),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Row(
            children: [
              Container(
                width: 34,
                height: 34,
                decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(10)),
                child: Icon(icon, size: 18, color: color),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  title,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF475569)),
                ),
              ),
            ],
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(value, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
              const SizedBox(height: 2),
              Text(sub, maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: color)),
            ],
          ),
        ],
      ),
    );
  }

  Widget _statusBreakdownCard(String title, Map<String, int> counts, Color accent) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.7)),
          const SizedBox(height: 10),
          Row(
            children: [
              for (final entry in [
                ('Pending', counts['pending'] ?? 0, const Color(0xFFD97706), const Color(0xFFFFFBEB)),
                ('Approved', counts['approved'] ?? 0, accent, const Color(0xFFEFF6FF)),
                ('Dispatched', counts['dispatched'] ?? 0, const Color(0xFF7C3AED), const Color(0xFFF5F3FF)),
                ('Delivered', counts['delivered'] ?? 0, const Color(0xFF16A34A), const Color(0xFFECFDF5)),
              ])
                Expanded(
                  child: Container(
                    margin: const EdgeInsets.symmetric(horizontal: 3),
                    padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 4),
                    decoration: BoxDecoration(
                      color: entry.$4,
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Column(
                      children: [
                        Text('${entry.$2}', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: entry.$3)),
                        const SizedBox(height: 2),
                        Text(entry.$1, maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: entry.$3)),
                      ],
                    ),
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _activityRow({
    required String title,
    required String subtitle,
    required String amount,
    required String status,
    required IconData icon,
    required Color accent,
  }) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Row(
        children: [
          Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(
              color: accent.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(icon, size: 18, color: accent),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                Text(subtitle, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B), fontWeight: FontWeight.w600)),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(amount, style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: accent)),
              Text(status.toUpperCase(), style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: Color(0xFF64748B))),
            ],
          ),
        ],
      ),
    );
  }
}

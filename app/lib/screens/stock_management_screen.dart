import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';

class StockManagementScreen extends StatelessWidget {
  final int initialTabIndex;

  const StockManagementScreen({super.key, this.initialTabIndex = 0});

  Future<void> _openTransferSheet(BuildContext context, DistributorProvider provider, {AgentStockSummaryModel? preselectedAgent}) async {
    final approvedAgents = provider.agents.where((a) => a.isGreenApproved).toList();
    final availableStocks = provider.distributorStocks.where((s) => s.quantity > 0).toList();

    if (approvedAgents.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Mal bhejne ke liye pehle kam se kam ek Green Approved agent hona chahiye.')),
      );
      return;
    }
    if (availableStocks.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Aapke paas abhi koi stock available nahi hai.')),
      );
      return;
    }

    int selectedAgentId = preselectedAgent?.id ?? approvedAgents.first.id;
    int selectedItemId = availableStocks.first.clothingItemId;
    final qtyCtrl = TextEditingController(text: '10');
    final noteCtrl = TextEditingController();

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setStateDialog) => AlertDialog(
          title: const Text('Dispatch Mal to Agent'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                DropdownButtonFormField<int>(
                  initialValue: selectedAgentId,
                  isExpanded: true,
                  decoration: const InputDecoration(labelText: 'Approved Shop / Agent', border: OutlineInputBorder()),
                  items: approvedAgents
                      .map((a) => DropdownMenuItem(value: a.id, child: Text('${a.shopName} (${a.agentCode})')))
                      .toList(),
                  onChanged: (v) {
                    if (v != null) setStateDialog(() => selectedAgentId = v);
                  },
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<int>(
                  initialValue: selectedItemId,
                  isExpanded: true,
                  decoration: const InputDecoration(labelText: 'Clothing SKU', border: OutlineInputBorder()),
                  items: availableStocks
                      .map(
                        (s) => DropdownMenuItem(
                          value: s.clothingItemId,
                          child: Text('${s.item.name} (${s.item.size}) • Avail: ${s.quantity}'),
                        ),
                      )
                      .toList(),
                  onChanged: (v) {
                    if (v != null) setStateDialog(() => selectedItemId = v);
                  },
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: qtyCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(labelText: 'Quantity (pcs)', border: OutlineInputBorder()),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: noteCtrl,
                  decoration: const InputDecoration(labelText: 'Dispatch Note', border: OutlineInputBorder()),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
            FilledButton(
              onPressed: () async {
                final qty = int.tryParse(qtyCtrl.text.trim()) ?? 0;
                if (qty <= 0) return;
                try {
                  final msg = await provider.transferStock(
                    agentId: selectedAgentId,
                    clothingItemId: selectedItemId,
                    quantity: qty,
                    notes: noteCtrl.text.trim(),
                  );
                  if (!ctx.mounted) return;
                  Navigator.pop(ctx);
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text(msg), backgroundColor: const Color(0xFF16A34A)),
                  );
                } catch (e) {
                  if (!ctx.mounted) return;
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text(e.toString().replaceFirst('Exception: ', '')), backgroundColor: Colors.red.shade700),
                  );
                }
              },
              child: const Text('Confirm Dispatch'),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _openSaleSheet(BuildContext context, DistributorProvider provider, AgentStockSummaryModel agent) async {
    final heldItems = agent.items.where((i) => i.quantity > 0).toList();
    if (heldItems.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Is shop ke paas abhi koi stock nahi hai.')),
      );
      return;
    }

    int selectedItemId = heldItems.first.clothingItemId;
    final qtyCtrl = TextEditingController(text: '2');
    final noteCtrl = TextEditingController(text: 'Retail counter sale');

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setStateDialog) => AlertDialog(
          title: Text('Record Sale • ${agent.shopName}'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              DropdownButtonFormField<int>(
                initialValue: selectedItemId,
                isExpanded: true,
                decoration: const InputDecoration(labelText: 'Sold Clothing Item', border: OutlineInputBorder()),
                items: heldItems
                    .map((i) => DropdownMenuItem(value: i.clothingItemId, child: Text('${i.name} (${i.size}) — Held: ${i.quantity}')))
                    .toList(),
                onChanged: (v) {
                  if (v != null) setStateDialog(() => selectedItemId = v);
                },
              ),
              const SizedBox(height: 12),
              TextField(
                controller: qtyCtrl,
                keyboardType: TextInputType.number,
                decoration: const InputDecoration(labelText: 'Sold Quantity (pcs)', border: OutlineInputBorder()),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: noteCtrl,
                decoration: const InputDecoration(labelText: 'Note', border: OutlineInputBorder()),
              ),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
            FilledButton(
              onPressed: () async {
                final qty = int.tryParse(qtyCtrl.text.trim()) ?? 0;
                if (qty <= 0) return;
                try {
                  final msg = await provider.recordSale(
                    agentId: agent.id,
                    clothingItemId: selectedItemId,
                    quantity: qty,
                    notes: noteCtrl.text.trim(),
                  );
                  if (!ctx.mounted) return;
                  Navigator.pop(ctx);
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text(msg), backgroundColor: const Color(0xFF2563EB)),
                  );
                } catch (e) {
                  if (!ctx.mounted) return;
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text(e.toString().replaceFirst('Exception: ', '')), backgroundColor: Colors.red.shade700),
                  );
                }
              },
              child: const Text('Record Sale'),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();

    return DefaultTabController(
      length: 3,
      initialIndex: initialTabIndex.clamp(0, 2),
      child: Column(
        children: [
          Container(
            color: Colors.white,
            child: const TabBar(
              labelColor: Color(0xFF0F172A),
              indicatorColor: Color(0xFFF59E0B),
              labelStyle: TextStyle(fontWeight: FontWeight.w800, fontSize: 12),
              tabs: [
                Tab(text: 'Mere Pass Mal'),
                Tab(text: 'Kiske Pass Kitna'),
                Tab(text: 'History'),
              ],
            ),
          ),
          Expanded(
            child: TabBarView(
              children: [
                // Tab 1: Distributor Stock
                RefreshIndicator(
                  onRefresh: provider.refreshAll,
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Text(
                              'Distributor Stock (${provider.summary?.distributorStockUnits ?? 0} pcs)',
                              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                            ),
                          ),
                          FilledButton.icon(
                            onPressed: () => _openTransferSheet(context, provider),
                            style: FilledButton.styleFrom(backgroundColor: const Color(0xFF0F172A)),
                            icon: const Icon(Icons.send_rounded, size: 16),
                            label: const Text('Send Mal'),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      if (provider.distributorStocks.isEmpty)
                        const Card(
                          child: Padding(
                            padding: EdgeInsets.all(16),
                            child: Text('Koi warehouse stock dispatch abhi assign nahi hua hai.'),
                          ),
                        )
                      else
                        ...provider.distributorStocks.map(
                          (s) => Card(
                            elevation: 0,
                            margin: const EdgeInsets.only(bottom: 10),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(16),
                              side: BorderSide(color: Colors.grey.shade200),
                            ),
                            child: ListTile(
                              leading: const CircleAvatar(
                                backgroundColor: Color(0xFFFEF3C7),
                                child: Icon(Icons.checkroom_rounded, color: Color(0xFFD97706)),
                              ),
                              title: Text(s.item.name, style: const TextStyle(fontWeight: FontWeight.w800)),
                              subtitle: Text(
                                '${s.item.sku} • Size ${s.item.size}${s.item.color != null ? " • ${s.item.color}" : ""}\nWholesale ₹${s.item.wholesalePrice.toStringAsFixed(0)} | MRP ₹${s.item.mrp.toStringAsFixed(0)}',
                                style: const TextStyle(fontSize: 12),
                              ),
                              isThreeLine: true,
                              trailing: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                                decoration: BoxDecoration(
                                  color: const Color(0xFF0F172A),
                                  borderRadius: BorderRadius.circular(12),
                                ),
                                child: Text(
                                  '${s.quantity} pcs',
                                  style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800),
                                ),
                              ),
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
                // Tab 2: Kiske Pass Kitna Mal Hai
                RefreshIndicator(
                  onRefresh: provider.refreshAll,
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Text(
                        'Har Agent / Dukan Ka Stock (${provider.summary?.agentStockUnits ?? 0} pcs)',
                        style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                      ),
                      const SizedBox(height: 12),
                      if (provider.agentStocks.isEmpty)
                        const Card(
                          child: Padding(
                            padding: EdgeInsets.all(16),
                            child: Text('Abhi koi agent stock data nahi hai.'),
                          ),
                        )
                      else
                        ...provider.agentStocks.map(
                          (agent) => Card(
                            elevation: 0,
                            margin: const EdgeInsets.only(bottom: 12),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(18),
                              side: BorderSide(color: Colors.grey.shade200),
                            ),
                            child: Padding(
                              padding: const EdgeInsets.all(14),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    children: [
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Text(
                                              agent.shopName,
                                              style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                                            ),
                                            Text(
                                              '${agent.ownerName} • ${agent.agentCode} • ${agent.approvalStatus.toUpperCase()}',
                                              style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                                            ),
                                          ],
                                        ),
                                      ),
                                      Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                                        decoration: BoxDecoration(
                                          color: const Color(0xFFEEF2FF),
                                          borderRadius: BorderRadius.circular(999),
                                        ),
                                        child: Text(
                                          '${agent.totalUnits} pcs',
                                          style: const TextStyle(
                                            fontWeight: FontWeight.w800,
                                            color: Color(0xFF4338CA),
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                  if (agent.items.isNotEmpty) ...[
                                    const Divider(height: 18),
                                    ...agent.items.map(
                                      (i) => Padding(
                                        padding: const EdgeInsets.symmetric(vertical: 3),
                                        child: Row(
                                          children: [
                                            Expanded(
                                              child: Text(
                                                '${i.name} (${i.size})',
                                                style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w500),
                                              ),
                                            ),
                                            Text(
                                              '${i.quantity} pcs',
                                              style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
                                            ),
                                          ],
                                        ),
                                      ),
                                    ),
                                  ],
                                  const SizedBox(height: 10),
                                  Row(
                                    children: [
                                      if (agent.approvalStatus == 'approved')
                                        Expanded(
                                          child: OutlinedButton.icon(
                                            onPressed: () => _openTransferSheet(context, provider, preselectedAgent: agent),
                                            icon: const Icon(Icons.add_box_outlined, size: 16),
                                            label: const Text('Send Mal', style: TextStyle(fontSize: 12)),
                                          ),
                                        ),
                                      if (agent.approvalStatus == 'approved' && agent.totalUnits > 0)
                                        const SizedBox(width: 8),
                                      if (agent.totalUnits > 0)
                                        Expanded(
                                          child: FilledButton.icon(
                                            onPressed: () => _openSaleSheet(context, provider, agent),
                                            style: FilledButton.styleFrom(backgroundColor: const Color(0xFF2563EB)),
                                            icon: const Icon(Icons.point_of_sale_rounded, size: 16),
                                            label: const Text('Record Sale', style: TextStyle(fontSize: 12)),
                                          ),
                                        ),
                                    ],
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
                // Tab 3: Stock Movements History
                RefreshIndicator(
                  onRefresh: provider.refreshAll,
                  child: ListView.builder(
                    padding: const EdgeInsets.all(16),
                    itemCount: provider.stockMovements.length,
                    itemBuilder: (context, idx) {
                      final m = provider.stockMovements[idx];
                      return Card(
                        elevation: 0,
                        margin: const EdgeInsets.only(bottom: 8),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14),
                          side: BorderSide(color: Colors.grey.shade200),
                        ),
                        child: ListTile(
                          leading: const CircleAvatar(
                            backgroundColor: Color(0xFFF1F5F9),
                            child: Icon(Icons.swap_horiz_rounded, color: Color(0xFF0F172A)),
                          ),
                          title: Text(m.itemName, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                          subtitle: Text(
                            '${m.fromType.toUpperCase()} -> ${m.toType.toUpperCase()}${m.notes != null && m.notes!.isNotEmpty ? "\n${m.notes}" : ""}',
                            style: const TextStyle(fontSize: 12),
                          ),
                          isThreeLine: m.notes != null && m.notes!.isNotEmpty,
                          trailing: Text(
                            '${m.quantity} pcs',
                            style: const TextStyle(fontWeight: FontWeight.w800, color: Color(0xFF16A34A)),
                          ),
                        ),
                      );
                    },
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

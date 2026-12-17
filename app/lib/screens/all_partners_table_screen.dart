import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';

class AllPartnersTableScreen extends StatefulWidget {
  const AllPartnersTableScreen({super.key});

  @override
  State<AllPartnersTableScreen> createState() => _AllPartnersTableScreenState();
}

class _AllPartnersTableScreenState extends State<AllPartnersTableScreen> {
  String _search = '';
  String _statusFilter = 'all'; // 'all', 'active', 'disabled'

  void _showViewDialog(BuildContext context, AgentModel p, String distName) {
    showDialog<void>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Row(
          children: [
            const Icon(Icons.storefront_rounded, color: Color(0xFF1565C0)),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                p.shopName,
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
              ),
            ),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
              decoration: BoxDecoration(
                color: p.isDisabled ? const Color(0xFFFEE2E2) : const Color(0xFFDCFCE7),
                borderRadius: BorderRadius.circular(6),
              ),
              child: Text(
                p.isDisabled ? 'Disabled' : 'Active',
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  color: p.isDisabled ? const Color(0xFFDC2626) : const Color(0xFF15803D),
                ),
              ),
            ),
          ],
        ),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              _DetailLine('Partner ID', p.partnerCode ?? p.agentCode),
              _DetailLine('Owner Name', p.ownerName),
              _DetailLine('Distributor', distName),
              _DetailLine('Partner Type', p.partnerType ?? 'Partner'),
              _DetailLine('Phone', p.phone),
              _DetailLine('Address', p.address),
              _DetailLine('City / District', [p.city, p.district].where((e) => e != null && e.isNotEmpty).join(', ')),
              _DetailLine('State / Pincode', [p.state, p.pincode].where((e) => e != null && e.isNotEmpty).join(' - ')),
              _DetailLine('GST No.', p.gstNumber ?? 'N/A'),
              _DetailLine('Mark', p.isGreenMark ? 'Green (Redyon)' : 'Yellow (Admin Approved)'),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: const Text('Close'),
          ),
        ],
      ),
    );
  }

  void _showEditDialog(BuildContext context, AgentModel p) {
    final shopCtrl = TextEditingController(text: p.shopName);
    final ownerCtrl = TextEditingController(text: p.ownerName);
    final phoneCtrl = TextEditingController(text: p.phone);
    final addrCtrl = TextEditingController(text: p.address);
    final cityCtrl = TextEditingController(text: p.city ?? '');
    final gstCtrl = TextEditingController(text: p.gstNumber ?? '');
    String partnerType = p.partnerType ?? 'Partner';

    showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          title: const Text('Edit Partner', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextField(
                  controller: shopCtrl,
                  decoration: const InputDecoration(labelText: 'Shop Name', isDense: true),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: ownerCtrl,
                  decoration: const InputDecoration(labelText: 'Owner Name', isDense: true),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: phoneCtrl,
                  decoration: const InputDecoration(labelText: 'Phone', isDense: true),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: addrCtrl,
                  decoration: const InputDecoration(labelText: 'Address', isDense: true),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: cityCtrl,
                  decoration: const InputDecoration(labelText: 'City', isDense: true),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: gstCtrl,
                  decoration: const InputDecoration(labelText: 'GST No.', isDense: true),
                ),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  initialValue: ['Partner', 'Dealer', 'Sub-Distributor'].contains(partnerType) ? partnerType : 'Partner',
                  decoration: const InputDecoration(labelText: 'Partner Type', isDense: true),
                  items: const [
                    DropdownMenuItem(value: 'Partner', child: Text('Partner')),
                    DropdownMenuItem(value: 'Dealer', child: Text('Dealer')),
                    DropdownMenuItem(value: 'Sub-Distributor', child: Text('Sub-Distributor')),
                  ],
                  onChanged: (val) {
                    if (val != null) setDialogState(() => partnerType = val);
                  },
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(),
              child: const Text('Cancel'),
            ),
            ElevatedButton(
              onPressed: () async {
                await context.read<DistributorProvider>().updatePartner(p, {
                  'shop_name': shopCtrl.text.trim(),
                  'owner_name': ownerCtrl.text.trim(),
                  'phone': phoneCtrl.text.trim(),
                  'address': addrCtrl.text.trim(),
                  'city': cityCtrl.text.trim(),
                  'gst_number': gstCtrl.text.trim().isEmpty ? null : gstCtrl.text.trim().toUpperCase(),
                  'partner_type': partnerType,
                });
                if (!ctx.mounted) return;
                Navigator.of(ctx).pop();
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(content: Text('Partner updated successfully')),
                );
              },
              style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF1565C0), foregroundColor: Colors.white),
              child: const Text('Save'),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final all = provider.partners;
    final activeCount = provider.activePartners.length;
    final disabledCount = provider.disabledPartners.length;

    final filtered = all.where((p) {
      if (_statusFilter == 'active' && p.isDisabled) return false;
      if (_statusFilter == 'disabled' && !p.isDisabled) return false;
      if (_search.isNotEmpty) {
        final q = _search.toLowerCase();
        final dist = (p.distributorName ?? provider.user?.name ?? '').toLowerCase();
        return p.shopName.toLowerCase().contains(q) ||
            p.ownerName.toLowerCase().contains(q) ||
            (p.partnerCode ?? p.agentCode).toLowerCase().contains(q) ||
            dist.contains(q);
      }
      return true;
    }).toList();

    return RefreshIndicator(
      onRefresh: provider.refreshAll,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(14, 12, 14, 28),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Search Bar
            Container(
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFFDBEAFE)),
              ),
              child: TextField(
                onChanged: (v) => setState(() => _search = v.trim()),
                decoration: const InputDecoration(
                  hintText: 'Search Partner ID, Shop, Owner, Distributor...',
                  hintStyle: TextStyle(fontSize: 13, color: Color(0xFF94A3B8)),
                  prefixIcon: Icon(Icons.search_rounded, color: Color(0xFF1565C0), size: 20),
                  border: InputBorder.none,
                  contentPadding: EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                ),
              ),
            ),
            const SizedBox(height: 10),

            // Filter Chips: All / Active / Disabled
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  _TabChip(
                    label: 'All Partners (${all.length})',
                    selected: _statusFilter == 'all',
                    color: const Color(0xFF1565C0),
                    onTap: () => setState(() => _statusFilter = 'all'),
                  ),
                  const SizedBox(width: 8),
                  _TabChip(
                    label: 'Active ($activeCount)',
                    selected: _statusFilter == 'active',
                    color: const Color(0xFF16A34A),
                    onTap: () => setState(() => _statusFilter = 'active'),
                  ),
                  const SizedBox(width: 8),
                  _TabChip(
                    label: 'Disabled ($disabledCount)',
                    selected: _statusFilter == 'disabled',
                    color: const Color(0xFFDC2626),
                    onTap: () => setState(() => _statusFilter = 'disabled'),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),

            // Bordered Table View
            if (filtered.isEmpty)
              Container(
                padding: const EdgeInsets.all(32),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                ),
                child: const Column(
                  children: [
                    Icon(Icons.storefront_outlined, size: 46, color: Color(0xFF94A3B8)),
                    SizedBox(height: 10),
                    Text(
                      'No partners found',
                      style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Color(0xFF334155)),
                    ),
                    SizedBox(height: 4),
                    Text(
                      'Add partners from Partner > Become Family to manage them here.',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                    ),
                  ],
                ),
              )
            else
              Container(
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFFCBD5E1)),
                ),
                clipBehavior: Clip.antiAlias,
                child: SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: DataTable(
                    headingRowColor: WidgetStateProperty.all(const Color(0xFFF1F5F9)),
                    border: TableBorder.all(color: const Color(0xFFE2E8F0), width: 1),
                    columnSpacing: 16,
                    horizontalMargin: 12,
                    columns: const [
                      DataColumn(label: Text('Partner ID', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12))),
                      DataColumn(label: Text('Partner / Shop', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12))),
                      DataColumn(label: Text('Distributor', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12))),
                      DataColumn(label: Text('Status', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12))),
                      DataColumn(label: Text('Actions', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12))),
                    ],
                    rows: filtered.map((p) {
                      final distName = p.distributorName ?? provider.user?.name ?? 'Distributor';
                      return DataRow(
                        cells: [
                          DataCell(
                            Text(
                              p.partnerCode ?? p.agentCode,
                              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12, color: Color(0xFF1565C0)),
                            ),
                          ),
                          DataCell(
                            Column(
                              mainAxisAlignment: MainAxisAlignment.center,
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(p.shopName, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                                Text(p.ownerName, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                              ],
                            ),
                          ),
                          DataCell(
                            Text(distName, style: const TextStyle(fontSize: 12, color: Color(0xFF334155))),
                          ),
                          DataCell(
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(
                                color: p.isDisabled ? const Color(0xFFFEE2E2) : const Color(0xFFDCFCE7),
                                borderRadius: BorderRadius.circular(6),
                              ),
                              child: Text(
                                p.isDisabled ? 'Disabled' : 'Active',
                                style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                  color: p.isDisabled ? const Color(0xFFDC2626) : const Color(0xFF15803D),
                                ),
                              ),
                            ),
                          ),
                          DataCell(
                            Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                IconButton(
                                  tooltip: 'View Details',
                                  icon: const Icon(Icons.visibility_outlined, size: 19, color: Color(0xFF1565C0)),
                                  onPressed: () => _showViewDialog(context, p, distName),
                                ),
                                IconButton(
                                  tooltip: 'Edit Partner',
                                  icon: const Icon(Icons.edit_outlined, size: 19, color: Color(0xFF059669)),
                                  onPressed: () => _showEditDialog(context, p),
                                ),
                                IconButton(
                                  tooltip: p.isDisabled ? 'Activate Partner' : 'Block / Disable Partner',
                                  icon: Icon(
                                    p.isDisabled ? Icons.check_circle_outline : Icons.block_rounded,
                                    size: 19,
                                    color: p.isDisabled ? const Color(0xFF16A34A) : const Color(0xFFDC2626),
                                  ),
                                  onPressed: () async {
                                    await context.read<DistributorProvider>().togglePartnerBlock(p);
                                    if (!context.mounted) return;
                                    ScaffoldMessenger.of(context).showSnackBar(
                                      SnackBar(
                                        content: Text(
                                          p.isDisabled ? '${p.shopName} activated' : '${p.shopName} disabled/blocked',
                                        ),
                                      ),
                                    );
                                  },
                                ),
                              ],
                            ),
                          ),
                        ],
                      );
                    }).toList(),
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _TabChip extends StatelessWidget {
  final String label;
  final bool selected;
  final Color color;
  final VoidCallback onTap;

  const _TabChip({
    required this.label,
    required this.selected,
    required this.color,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return ChoiceChip(
      label: Text(
        label,
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          color: selected ? Colors.white : const Color(0xFF334155),
        ),
      ),
      selected: selected,
      selectedColor: color,
      backgroundColor: Colors.white,
      side: BorderSide(color: selected ? color : const Color(0xFFE2E8F0)),
      onSelected: (_) => onTap(),
    );
  }
}

class _DetailLine extends StatelessWidget {
  final String label;
  final String value;

  const _DetailLine(this.label, this.value);

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 105,
            child: Text('$label:', style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
          ),
          Expanded(
            child: Text(
              value.isEmpty ? 'N/A' : value,
              style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Color(0xFF0F172A)),
            ),
          ),
        ],
      ),
    );
  }
}

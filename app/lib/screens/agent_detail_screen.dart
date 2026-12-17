import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import 'package:provider/provider.dart';
import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';

class AgentDetailScreen extends StatefulWidget {
  final int agentId;

  const AgentDetailScreen({super.key, required this.agentId});

  @override
  State<AgentDetailScreen> createState() => _AgentDetailScreenState();
}

class _AgentDetailScreenState extends State<AgentDetailScreen> {
  AgentModel? _detail;
  bool _loading = true;
  bool _sendingMsg = false;
  final _messageController = TextEditingController();

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _messageController.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final agent = await context.read<DistributorProvider>().fetchAgentDetail(widget.agentId);
      if (mounted) {
        setState(() {
          _detail = agent;
          _loading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() => _loading = false);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Error loading shop: $e'), backgroundColor: Colors.red.shade700),
        );
      }
    }
  }

  Future<void> _sendDiscussion() async {
    final text = _messageController.text.trim();
    if (text.isEmpty) return;
    setState(() => _sendingMsg = true);
    try {
      await context.read<DistributorProvider>().postDiscussionMessage(widget.agentId, text);
      _messageController.clear();
      await _load();
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Send failed: $e'), backgroundColor: Colors.red.shade700),
        );
      }
    } finally {
      if (mounted) setState(() => _sendingMsg = false);
    }
  }

  Future<void> _showTransferDialog(AgentModel agent) async {
    final provider = context.read<DistributorProvider>();
    final available = provider.distributorStocks.where((s) => s.quantity > 0).toList();
    if (available.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Aapke paas abhi koi clothing stock available nahi hai.')),
      );
      return;
    }

    int selectedItemId = available.first.clothingItemId;
    final qtyCtrl = TextEditingController(text: '10');
    final noteCtrl = TextEditingController();

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => AlertDialog(
          title: Text('Send Mal to ${agent.shopName}'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              DropdownButtonFormField<int>(
                initialValue: selectedItemId,
                isExpanded: true,
                decoration: const InputDecoration(labelText: 'Select Clothing Item', border: OutlineInputBorder()),
                items: available
                    .map(
                      (s) => DropdownMenuItem(
                        value: s.clothingItemId,
                        child: Text('${s.item.name} (${s.item.size}) — Avail: ${s.quantity}'),
                      ),
                    )
                    .toList(),
                onChanged: (v) {
                  if (v != null) setModalState(() => selectedItemId = v);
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
                decoration: const InputDecoration(labelText: 'Note (Optional)', border: OutlineInputBorder()),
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
                  final msg = await provider.transferStock(
                    agentId: agent.id,
                    clothingItemId: selectedItemId,
                    quantity: qty,
                    notes: noteCtrl.text.trim(),
                  );
                  if (!ctx.mounted) return;
                  Navigator.pop(ctx);
                  if (!mounted) return;
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text(msg), backgroundColor: const Color(0xFF16A34A)),
                  );
                  _load();
                } catch (e) {
                  if (!ctx.mounted) return;
                  ScaffoldMessenger.of(ctx).showSnackBar(
                    SnackBar(content: Text(e.toString().replaceFirst('Exception: ', '')), backgroundColor: Colors.red.shade700),
                  );
                }
              },
              child: const Text('Transfer Stock'),
            ),
          ],
        ),
      ),
    );
  }

  String? _resolvePhotoUrl(String baseUrl, String? rawUrl) {
    if (rawUrl == null || rawUrl.isEmpty) return null;
    if (rawUrl.startsWith('http://') || rawUrl.startsWith('https://')) return rawUrl;
    final host = baseUrl.replaceFirst(RegExp(r'/api$'), '');
    return rawUrl.startsWith('/') ? '$host$rawUrl' : '$host/$rawUrl';
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final agent = _detail;

    return Scaffold(
      backgroundColor: const Color(0xFFF4F6FA),
      appBar: AppBar(
        title: Text(
          agent?.shopName ?? 'Shop Detail',
          style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
        ),
        backgroundColor: Colors.white,
        foregroundColor: const Color(0xFF0F172A),
        elevation: 0,
        actions: [
          IconButton(icon: const Icon(Icons.refresh), onPressed: _load),
        ],
      ),
      body: _loading || agent == null
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  if (_resolvePhotoUrl(provider.api.baseUrl, agent.shopPhotoUrl) != null) ...[
                    ClipRRect(
                      borderRadius: BorderRadius.circular(18),
                      child: Image.network(
                        _resolvePhotoUrl(provider.api.baseUrl, agent.shopPhotoUrl)!,
                        height: 190,
                        width: double.infinity,
                        fit: BoxFit.cover,
                        errorBuilder: (_, _, _) => const SizedBox.shrink(),
                      ),
                    ),
                    const SizedBox(height: 14),
                  ],
                  Card(
                    elevation: 0,
                    color: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(18),
                      side: BorderSide(color: Colors.grey.shade200),
                    ),
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                                decoration: BoxDecoration(
                                  color: agent.isGreenApproved
                                      ? const Color(0xFFDCFCE7)
                                      : (agent.isYellowConflict ? const Color(0xFFFEF3C7) : const Color(0xFFFEE2E2)),
                                  borderRadius: BorderRadius.circular(999),
                                ),
                                child: Text(
                                  agent.isGreenApproved
                                      ? 'GREEN VERIFIED & APPROVED'
                                      : (agent.isYellowConflict ? 'YELLOW CONFLICT • DISCUSSION' : 'REJECTED'),
                                  style: TextStyle(
                                    fontSize: 11,
                                    fontWeight: FontWeight.w800,
                                    color: agent.isGreenApproved
                                        ? const Color(0xFF166534)
                                        : (agent.isYellowConflict ? const Color(0xFF92400E) : const Color(0xFF991B1B)),
                                  ),
                                ),
                              ),
                              const Spacer(),
                              Text(agent.agentCode, style: const TextStyle(fontWeight: FontWeight.w700)),
                            ],
                          ),
                          const SizedBox(height: 10),
                          Text(agent.shopName, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
                          const SizedBox(height: 4),
                          Text('Owner: ${agent.ownerName} • ${agent.phone}', style: TextStyle(color: Colors.grey.shade700)),
                          const SizedBox(height: 4),
                          Text('${agent.address}, ${agent.city ?? ''}', style: TextStyle(color: Colors.grey.shade600, fontSize: 13)),
                          if (agent.isYellowConflict) ...[
                            const SizedBox(height: 12),
                            Container(
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: const Color(0xFFFFFBEB),
                                borderRadius: BorderRadius.circular(12),
                                border: Border.all(color: const Color(0xFFFCD34D)),
                              ),
                              child: Row(
                                children: [
                                  const Icon(Icons.warning_amber_rounded, color: Color(0xFFD97706)),
                                  const SizedBox(width: 10),
                                  Expanded(
                                    child: Text(
                                      'Conflict with "${agent.nearestConflictShop ?? "existing shop"}" at ${agent.nearestConflictDistanceM?.toStringAsFixed(1) ?? "?"}m (Min rule: ${agent.distanceRadiusCheckedM}m). Admin se discussion karke approval lein.',
                                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF92400E)),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 14),
                  SizedBox(
                    height: 170,
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(18),
                      child: FlutterMap(
                        options: MapOptions(
                          initialCenter: LatLng(agent.latitude, agent.longitude),
                          initialZoom: 15,
                        ),
                        children: [
                          TileLayer(
                            urlTemplate: 'https://mt{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}',
                            subdomains: const ['0', '1', '2', '3'],
                            userAgentPackageName: 'com.redyon.app',
                          ),
                          CircleLayer(
                            circles: [
                              CircleMarker(
                                point: LatLng(agent.latitude, agent.longitude),
                                radius: agent.distanceRadiusCheckedM.toDouble(),
                                useRadiusInMeter: true,
                                color: (agent.isGreenApproved ? const Color(0xFF16A34A) : const Color(0xFFF59E0B))
                                    .withValues(alpha: 0.16),
                                borderColor: agent.isGreenApproved ? const Color(0xFF16A34A) : const Color(0xFFD97706),
                                borderStrokeWidth: 1.5,
                              ),
                            ],
                          ),
                          MarkerLayer(
                            markers: [
                              Marker(
                                point: LatLng(agent.latitude, agent.longitude),
                                width: 40,
                                height: 40,
                                child: Icon(
                                  Icons.location_on_rounded,
                                  size: 38,
                                  color: agent.isGreenApproved ? const Color(0xFF16A34A) : const Color(0xFFD97706),
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      const Text(
                        'Shop Ke Pass Mal (Stock)',
                        style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                      ),
                      const Spacer(),
                      if (agent.isGreenApproved)
                        FilledButton.icon(
                          onPressed: () => _showTransferDialog(agent),
                          style: FilledButton.styleFrom(
                            backgroundColor: const Color(0xFF0F172A),
                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                          ),
                          icon: const Icon(Icons.local_shipping_outlined, size: 16),
                          label: const Text('Send Mal', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  if (agent.stocks.isEmpty)
                    Card(
                      elevation: 0,
                      child: Padding(
                        padding: const EdgeInsets.all(14),
                        child: Text(
                          agent.isGreenApproved
                              ? 'Is dukan ko abhi koi mal dispatch nahi hua hai.'
                              : 'Green approval milne ke baad hi mal transfer hoga.',
                          style: TextStyle(color: Colors.grey.shade600, fontSize: 13),
                        ),
                      ),
                    )
                  else
                    ...agent.stocks.map(
                      (s) => Card(
                        elevation: 0,
                        margin: const EdgeInsets.only(bottom: 8),
                        child: ListTile(
                          leading: const CircleAvatar(
                            backgroundColor: Color(0xFFEEF2FF),
                            child: Icon(Icons.checkroom_rounded, color: Color(0xFF4F46E5)),
                          ),
                          title: Text('${s.name} (${s.size})', style: const TextStyle(fontWeight: FontWeight.w700)),
                          subtitle: Text('SKU: ${s.sku}${s.color != null ? " • ${s.color}" : ""}'),
                          trailing: Text(
                            '${s.quantity} pcs',
                            style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                          ),
                        ),
                      ),
                    ),
                  const SizedBox(height: 18),
                  const Text(
                    'Backend Verification Discussion Thread',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                  ),
                  const SizedBox(height: 8),
                  Card(
                    elevation: 0,
                    color: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(18),
                      side: BorderSide(color: Colors.grey.shade200),
                    ),
                    child: Padding(
                      padding: const EdgeInsets.all(14),
                      child: Column(
                        children: [
                          if (agent.discussions.isEmpty)
                            Padding(
                              padding: const EdgeInsets.symmetric(vertical: 12),
                              child: Text('Abhi koi discussion note nahi hai.', style: TextStyle(color: Colors.grey.shade600)),
                            )
                          else
                            ...agent.discussions.map(
                              (msg) => Container(
                                width: double.infinity,
                                margin: const EdgeInsets.only(bottom: 10),
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: msg.isSystem
                                      ? const Color(0xFFFFFBEB)
                                      : (msg.authorRole == 'admin' ? const Color(0xFFEFF6FF) : const Color(0xFFF8FAFC)),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(color: Colors.grey.shade200),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        Text(
                                          msg.isSystem ? 'System Radius Engine' : '${msg.authorName} (${msg.authorRole})',
                                          style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF334155)),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 4),
                                    Text(msg.message, style: const TextStyle(fontSize: 13, height: 1.4)),
                                  ],
                                ),
                              ),
                            ),
                          const Divider(height: 20),
                          Row(
                            children: [
                              Expanded(
                                child: TextField(
                                  controller: _messageController,
                                  decoration: InputDecoration(
                                    hintText: 'Backend Admin ke liye note likhein...',
                                    isDense: true,
                                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                                  ),
                                ),
                              ),
                              const SizedBox(width: 8),
                              IconButton.filled(
                                onPressed: _sendingMsg ? null : _sendDiscussion,
                                style: IconButton.styleFrom(backgroundColor: const Color(0xFF0F172A)),
                                icon: _sendingMsg
                                    ? const SizedBox(
                                        width: 18,
                                        height: 18,
                                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                                      )
                                    : const Icon(Icons.send_rounded),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
    );
  }
}

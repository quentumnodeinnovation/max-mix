import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';
import 'agent_detail_screen.dart';

class AgentsListScreen extends StatefulWidget {
  final String initialFilter;

  const AgentsListScreen({super.key, this.initialFilter = 'green'});

  @override
  State<AgentsListScreen> createState() => _AgentsListScreenState();
}

class _AgentsListScreenState extends State<AgentsListScreen> {
  late String _filter;
  String _search = '';

  @override
  void initState() {
    super.initState();
    _filter = widget.initialFilter == 'all' ? 'green' : widget.initialFilter;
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

    final partnersList = provider.partners;

    final verifiedCount = partnersList.where((a) => !a.isDisabled).length;
    final disabledCount = partnersList.where((a) => a.isDisabled).length;

    final filtered = partnersList.where((a) {
      if (_filter == 'green' && a.isDisabled) {
        return false;
      }
      if (_filter == 'disabled' && !a.isDisabled) {
        return false;
      }
      if (_search.isNotEmpty) {
        final q = _search.toLowerCase();
        return a.shopName.toLowerCase().contains(q) ||
            a.ownerName.toLowerCase().contains(q) ||
            a.agentCode.toLowerCase().contains(q) ||
            (a.partnerCode ?? '').toLowerCase().contains(q) ||
            (a.city ?? '').toLowerCase().contains(q);
      }
      return true;
    }).toList();

    return Material(
      type: MaterialType.transparency,
      child: Column(
        children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
          child: Column(
            children: [
              TextField(
                onChanged: (v) => setState(() => _search = v.trim()),
                decoration: InputDecoration(
                  hintText: 'Search verified / pending partners...',
                  prefixIcon: const Icon(Icons.search_rounded),
                  filled: true,
                  fillColor: Colors.white,
                  isDense: true,
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(14),
                    borderSide: BorderSide(color: Colors.grey.shade300),
                  ),
                ),
              ),
              const SizedBox(height: 10),
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [
                    _FilterChip(
                      label: '🟢 Active Partners ($verifiedCount)',
                      selected: _filter == 'green',
                      color: const Color(0xFF16A34A),
                      onSelected: () => setState(() => _filter = 'green'),
                    ),
                    const SizedBox(width: 8),
                    _FilterChip(
                      label: '🔴 Disabled Partners ($disabledCount)',
                      selected: _filter == 'disabled',
                      color: const Color(0xFFDC2626),
                      onSelected: () => setState(() => _filter = 'disabled'),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: provider.refreshAll,
            child: filtered.isEmpty
                ? ListView(
                    children: const [
                      SizedBox(height: 80),
                      Center(
                        child: Text(
                          'No partners found in this filter. Add partners from Partner > Become Family.',
                          textAlign: TextAlign.center,
                          style: TextStyle(color: Colors.grey),
                        ),
                      ),
                    ],
                  )
                : ListView.builder(
                    padding: const EdgeInsets.fromLTRB(16, 4, 16, 20),
                    itemCount: filtered.length,
                    itemBuilder: (context, idx) {
                      final agent = filtered[idx];
                      final photoUrl = _resolvePhotoUrl(provider.api.baseUrl, agent.shopPhotoUrl);
                      return _AgentCard(
                        agent: agent,
                        photoUrl: photoUrl,
                        onTap: () {
                          Navigator.of(context).push(
                            MaterialPageRoute(builder: (_) => AgentDetailScreen(agentId: agent.id)),
                          );
                        },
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

class _FilterChip extends StatelessWidget {
  final String label;
  final bool selected;
  final Color? color;
  final VoidCallback onSelected;

  const _FilterChip({
    required this.label,
    required this.selected,
    this.color,
    required this.onSelected,
  });

  @override
  Widget build(BuildContext context) {
    final activeColor = color ?? const Color(0xFF0F172A);
    return ChoiceChip(
      label: Text(label),
      selected: selected,
      onSelected: (_) => onSelected(),
      selectedColor: activeColor.withValues(alpha: 0.16),
      labelStyle: TextStyle(
        fontSize: 12,
        fontWeight: FontWeight.w600,
        color: selected ? activeColor : Colors.grey.shade700,
      ),
    );
  }
}

class _AgentCard extends StatelessWidget {
  final AgentModel agent;
  final String? photoUrl;
  final VoidCallback onTap;

  const _AgentCard({required this.agent, this.photoUrl, required this.onTap});

  @override
  Widget build(BuildContext context) {
    final isVerified = agent.isGreenApproved || agent.status == 'approved' || agent.verificationStatus == 'verified';
    final isRejected = agent.status == 'rejected' || agent.status == 'cancelled' || agent.approvalStatus == 'rejected';

    final badgeBg = isVerified
        ? const Color(0xFFDCFCE7)
        : (isRejected ? const Color(0xFFFEE2E2) : const Color(0xFFFEF3C7));
    final badgeFg = isVerified
        ? const Color(0xFF166534)
        : (isRejected ? const Color(0xFF991B1B) : const Color(0xFF92400E));
    final badgeText = isVerified
        ? '🟢 VERIFIED PARTNER'
        : (isRejected ? '🔴 REJECTED' : '🟡 PENDING APPROVAL');

    return Card(
      elevation: 0,
      margin: const EdgeInsets.only(bottom: 12),
      color: Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: BorderSide(
          color: agent.isYellowConflict ? const Color(0xFFFCD34D) : Colors.grey.shade200,
          width: agent.isYellowConflict ? 1.4 : 1,
        ),
      ),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(18),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(12),
                child: photoUrl != null
                    ? Image.network(
                        photoUrl!,
                        width: 64,
                        height: 64,
                        fit: BoxFit.cover,
                        errorBuilder: (_, _, _) => _fallbackThumb(agent),
                      )
                    : _fallbackThumb(agent),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(color: badgeBg, borderRadius: BorderRadius.circular(999)),
                          child: Text(
                            badgeText,
                            style: TextStyle(fontSize: 10, fontWeight: FontWeight.w600, color: badgeFg),
                          ),
                        ),
                        const Spacer(),
                        Text(
                          agent.agentCode,
                          style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Colors.grey.shade600),
                        ),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(
                      agent.shopName,
                      style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      '${agent.ownerName} • ${agent.city ?? agent.address}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                    ),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Icon(Icons.checkroom_outlined, size: 15, color: Colors.indigo.shade600),
                        const SizedBox(width: 4),
                        Text(
                          '${agent.totalStockUnits} pcs Mal',
                          style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Colors.indigo.shade700),
                        ),
                        if (agent.isYellowConflict && agent.nearestConflictDistanceM != null) ...[
                          const SizedBox(width: 12),
                          const Icon(Icons.social_distance_rounded, size: 15, color: Color(0xFFD97706)),
                          const SizedBox(width: 4),
                          Text(
                            '${agent.nearestConflictDistanceM!.toStringAsFixed(0)}m overlap',
                            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFFD97706)),
                          ),
                        ],
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _fallbackThumb(AgentModel agent) {
    return Container(
      width: 64,
      height: 64,
      color: agent.isGreenApproved ? const Color(0xFFDCFCE7) : const Color(0xFFFEF3C7),
      child: Icon(
        Icons.storefront_rounded,
        color: agent.isGreenApproved ? const Color(0xFF16A34A) : const Color(0xFFD97706),
        size: 30,
      ),
    );
  }
}

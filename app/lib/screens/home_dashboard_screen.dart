import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';
import 'agent_detail_screen.dart';

class HomeDashboardScreen extends StatelessWidget {
  final ValueChanged<int> onNavigateTab;

  const HomeDashboardScreen({super.key, required this.onNavigateTab});

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final user = provider.user;
    final summary = provider.summary;
    final yellowAgents = provider.agents.where((a) => a.isYellowConflict).toList();

    return RefreshIndicator(
      onRefresh: provider.refreshAll,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [Color(0xFF0F172A), Color(0xFF1E3A5F)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(22),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    CircleAvatar(
                      radius: 24,
                      backgroundColor: const Color(0xFFF59E0B),
                      child: Text(
                        (user?.name ?? 'D').substring(0, 1).toUpperCase(),
                        style: const TextStyle(
                          color: Color(0xFF0F172A),
                          fontWeight: FontWeight.w800,
                          fontSize: 20,
                        ),
                      ),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            user?.name ?? 'Distributor',
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 18,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            '${user?.distributorCode ?? 'DIST'} • ${user?.territoryName ?? 'Field Territory'}',
                            style: const TextStyle(color: Color(0xFFCBD5E1), fontSize: 13),
                          ),
                        ],
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.14),
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Text(
                        '${summary?.minDistanceM ?? user?.effectiveRadiusM ?? 500}m Rule',
                        style: const TextStyle(
                          color: Color(0xFFFDE68A),
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 18),
                Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.08),
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: Colors.white.withValues(alpha: 0.12)),
                  ),
                  child: Row(
                    children: [
                      Icon(
                        provider.activeSession != null ? Icons.sensors_rounded : Icons.route_outlined,
                        color: provider.activeSession != null ? const Color(0xFF4ADE80) : Colors.white70,
                        size: 28,
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              provider.activeSession != null
                                  ? 'Live Field Tracking Active'
                                  : 'Field Tracking Ready',
                              style: const TextStyle(
                                color: Colors.white,
                                fontWeight: FontWeight.w700,
                                fontSize: 14,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              provider.activeSession != null
                                  ? '${provider.activeSession!.totalDistanceKm.toStringAsFixed(2)} km • ${provider.activeSession!.points.length} GPS points logged'
                                  : 'Tap "Field Map" to start moving & onboarding shops',
                              style: const TextStyle(color: Color(0xFFCBD5E1), fontSize: 12),
                            ),
                          ],
                        ),
                      ),
                      FilledButton(
                        onPressed: () => onNavigateTab(1),
                        style: FilledButton.styleFrom(
                          backgroundColor: const Color(0xFFF59E0B),
                          foregroundColor: const Color(0xFF0F172A),
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                        ),
                        child: Text(
                          provider.activeSession != null ? 'Open Map' : 'Start Route',
                          style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 12),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            crossAxisSpacing: 12,
            mainAxisSpacing: 12,
            childAspectRatio: 1.45,
            children: [
              _StatCard(
                title: 'Total Ghumai (Distance)',
                value: '${(summary?.totalDistanceKm ?? 0).toStringAsFixed(2)} km',
                subtitle: '${summary?.totalSessions ?? provider.trackingSessions.length} field trips',
                icon: Icons.alt_route_rounded,
                color: const Color(0xFF2563EB),
                onTap: () => onNavigateTab(1),
              ),
              _StatCard(
                title: 'Green Approved Shops',
                value: '${summary?.agentsGreen ?? 0}',
                subtitle: '${summary?.agentsYellow ?? 0} Yellow Conflict',
                icon: Icons.verified_rounded,
                color: const Color(0xFF16A34A),
                onTap: () => onNavigateTab(2),
              ),
              _StatCard(
                title: 'Mere Pass Mal',
                value: '${summary?.distributorStockUnits ?? 0} pcs',
                subtitle: 'Ready to dispatch',
                icon: Icons.inventory_2_rounded,
                color: const Color(0xFFD97706),
                onTap: () => onNavigateTab(3),
              ),
              _StatCard(
                title: 'Agents Ke Pass Mal',
                value: '${summary?.agentStockUnits ?? 0} pcs',
                subtitle: '${summary?.agentsTotal ?? provider.agents.length} total shops',
                icon: Icons.storefront_rounded,
                color: const Color(0xFF7C3AED),
                onTap: () => onNavigateTab(3),
              ),
            ],
          ),
          const SizedBox(height: 18),
          Row(
            children: [
              const Expanded(
                child: Text(
                  'Yellow Sign • Pending Discussion',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              TextButton(
                onPressed: () => onNavigateTab(2),
                child: const Text('All Agents'),
              ),
            ],
          ),
          const SizedBox(height: 6),
          if (yellowAgents.isEmpty)
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: const Color(0xFFF0FDF4),
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: const Color(0xFFBBF7D0)),
              ),
              child: const Row(
                children: [
                  Icon(Icons.check_circle_outline_rounded, color: Color(0xFF16A34A)),
                  SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      'Sabhi onboarded dukanen radius rule ke bahar hain — koi Yellow conflict pending nahi hai.',
                      style: TextStyle(fontSize: 13, color: Color(0xFF166534), fontWeight: FontWeight.w500),
                    ),
                  ),
                ],
              ),
            )
          else
            ...yellowAgents.map((agent) => _YellowConflictTile(agent: agent)),
          const SizedBox(height: 16),
          const Text(
            'Recent Field Trips',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
          ),
          const SizedBox(height: 8),
          if (provider.trackingSessions.isEmpty)
            Card(
              elevation: 0,
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Text(
                  'Abhi koi tracking session record nahi hua hai. Field Map tab se Start Route karein.',
                  style: TextStyle(color: Colors.grey.shade600, fontSize: 13),
                ),
              ),
            )
          else
            ...provider.trackingSessions.take(4).map(
                  (session) => Card(
                    elevation: 0,
                    margin: const EdgeInsets.only(bottom: 8),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14),
                      side: BorderSide(color: Colors.grey.shade200),
                    ),
                    child: ListTile(
                      leading: CircleAvatar(
                        backgroundColor: session.status == 'active'
                            ? const Color(0xFFDCFCE7)
                            : const Color(0xFFEFF6FF),
                        child: Icon(
                          session.status == 'active' ? Icons.sensors : Icons.route,
                          color: session.status == 'active'
                              ? const Color(0xFF16A34A)
                              : const Color(0xFF2563EB),
                        ),
                      ),
                      title: Text(
                        session.notes?.isNotEmpty == true ? session.notes! : 'Field Trip #${session.id}',
                        style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
                      ),
                      subtitle: Text(
                        '${session.totalDistanceKm.toStringAsFixed(2)} km • ${session.points.length} GPS points',
                        style: const TextStyle(fontSize: 12),
                      ),
                      trailing: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(
                          color: session.status == 'active' ? const Color(0xFFDCFCE7) : Colors.grey.shade100,
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: Text(
                          session.status.toUpperCase(),
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                            color: session.status == 'active' ? const Color(0xFF166534) : Colors.grey.shade700,
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
        ],
      ),
    );
  }
}

class _StatCard extends StatelessWidget {
  final String title;
  final String value;
  final String subtitle;
  final IconData icon;
  final Color color;
  final VoidCallback onTap;

  const _StatCard({
    required this.title,
    required this.value,
    required this.subtitle,
    required this.icon,
    required this.color,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(18),
      child: Ink(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(18),
          border: Border.all(color: Colors.grey.shade200),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(7),
                  decoration: BoxDecoration(
                    color: color.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Icon(icon, color: color, size: 18),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    title,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF475569)),
                  ),
                ),
              ],
            ),
            Text(
              value,
              style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
            ),
            Text(
              subtitle,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(fontSize: 11, color: Colors.grey.shade600),
            ),
          ],
        ),
      ),
    );
  }
}

class _YellowConflictTile extends StatelessWidget {
  final AgentModel agent;

  const _YellowConflictTile({required this.agent});

  @override
  Widget build(BuildContext context) {
    return Card(
      elevation: 0,
      color: const Color(0xFFFFFBEB),
      margin: const EdgeInsets.only(bottom: 10),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: const BorderSide(color: Color(0xFFFDE68A)),
      ),
      child: ListTile(
        leading: const CircleAvatar(
          backgroundColor: Color(0xFFFEF3C7),
          child: Icon(Icons.warning_amber_rounded, color: Color(0xFFD97706)),
        ),
        title: Text(
          agent.shopName,
          style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14, color: Color(0xFF78350F)),
        ),
        subtitle: Text(
          '${agent.nearestConflictShop ?? "Nearby shop"} se ${agent.nearestConflictDistanceM?.toStringAsFixed(1) ?? "?"}m door • Backend discussion open',
          style: const TextStyle(fontSize: 12, color: Color(0xFF92400E)),
        ),
        trailing: const Icon(Icons.chat_bubble_outline_rounded, color: Color(0xFFD97706)),
        onTap: () {
          Navigator.of(context).push(
            MaterialPageRoute(builder: (_) => AgentDetailScreen(agentId: agent.id)),
          );
        },
      ),
    );
  }
}

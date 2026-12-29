import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'package:url_launcher/url_launcher.dart';

import '../utils/po_pdf_downloader.dart';
import '../utils/status_master.dart';
import '../widgets/redyon_sub_header.dart';
import 'make_order_screen.dart';

class OrderDetailScreen extends StatelessWidget {
  final Map<String, dynamic> order;
  final VoidCallback? onStatusTap;
  final VoidCallback? onOrderUpdated;
  final VoidCallback? onHoldTap;
  final VoidCallback? onCancelRequestTap;
  final VoidCallback? onGenerateBillTap;
  final VoidCallback? onDispatchTap;
  final VoidCallback? onResumeTap;

  const OrderDetailScreen({
    super.key,
    required this.order,
    this.onStatusTap,
    this.onOrderUpdated,
    this.onHoldTap,
    this.onCancelRequestTap,
    this.onGenerateBillTap,
    this.onDispatchTap,
    this.onResumeTap,
  });

  String _fmtDateTime(String? raw) {
    final dt = DateTime.tryParse(raw ?? '')?.toLocal() ?? DateTime.now();
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    final hour12 = dt.hour % 12 == 0 ? 12 : dt.hour % 12;
    final min = dt.minute.toString().padLeft(2, '0');
    final period = dt.hour >= 12 ? 'PM' : 'AM';
    return '${dt.day.toString().padLeft(2, '0')} ${months[dt.month - 1]} ${dt.year} • ${hour12.toString().padLeft(2, '0')}:$min $period';
  }

  ({Color fg, Color bg, String label, IconData icon}) _statusStyle(String rawStatus) {
    return StatusMaster.style(rawStatus, module: 'order');
  }

  Future<void> _downloadPoPdf(BuildContext context, int? orderId, String orderNo) async {
    if (orderId == null) return;
    await PoPdfDownloader.downloadAndOpen(
      context,
      orderId: orderId,
      orderNumber: orderNo,
    );
  }

  @override
  Widget build(BuildContext context) {
    final orderId = (order['id'] as num?)?.toInt();
    final orderNo = (order['order_number'] ?? 'ORD').toString();
    final agent = order['agent'] as Map<String, dynamic>?;
    final items = (order['items'] as List? ?? []).whereType<Map<String, dynamic>>().toList();
    final subtotal = (order['subtotal_amount'] as num?)?.toDouble() ?? (order['total_amount'] as num?)?.toDouble() ?? 0.0;
    final discountAmt = (order['discount_amount'] as num?)?.toDouble() ?? 0.0;
    final shippingAmt = (order['shipping_charge'] as num?)?.toDouble() ?? 0.0;
    final total = (order['total_amount'] as num?)?.toDouble() ?? 0.0;
    final totalPcs = (order['total_items'] as num?)?.toInt() ?? 0;
    final notes = (order['notes'] ?? '').toString().trim();
    final statusRemark = (order['status_remark'] ?? '').toString().trim();
    final thumbUrl = (order['thumbnail_url'] ?? '').toString().trim();
    final galleryUrls = (order['gallery_urls'] as List? ?? []).map((e) => e.toString()).where((e) => e.isNotEmpty).toList();
    final st = _statusStyle((order['status'] ?? 'pending').toString());

    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      body: Column(
        children: [
          RedyonSubHeader(
            title: orderNo,
            icon: Icons.description_outlined,
            iconColor: const Color(0xFF1D4ED8),
            iconBgColor: const Color(0xFFEFF6FF),
            trailing: Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
              decoration: BoxDecoration(color: st.bg, borderRadius: BorderRadius.circular(999)),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(st.icon, size: 13, color: st.fg),
                  const SizedBox(width: 4),
                  Text(st.label, style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: st.fg)),
                ],
              ),
            ),
          ),
          Expanded(
            child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
        children: [
          if (statusRemark.isNotEmpty) ...[
            Container(
              padding: const EdgeInsets.all(12),
              margin: const EdgeInsets.only(bottom: 12),
              decoration: BoxDecoration(
                color: const Color(0xFFFEF2F2),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFFFECACA)),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(Icons.info_outline_rounded, size: 18, color: Color(0xFFDC2626)),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'Remark (${st.label}): $statusRemark',
                      style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Color(0xFF991B1B)),
                    ),
                  ),
                ],
              ),
            ),
          ],

          // Partner Details Card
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
                  decoration: const BoxDecoration(color: Color(0xFFECFDF5), shape: BoxShape.circle),
                  child: const Icon(Icons.storefront_rounded, color: Color(0xFF16A34A), size: 22),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        (agent?['shop_name'] ?? 'Partner').toString(),
                        style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        [
                          if ((agent?['partner_code'] ?? agent?['agent_code'] ?? '').toString().isNotEmpty)
                            (agent?['partner_code'] ?? agent?['agent_code']).toString(),
                          if ((agent?['city'] ?? '').toString().isNotEmpty) agent!['city'].toString(),
                          if ((agent?['phone'] ?? '').toString().isNotEmpty) agent!['phone'].toString(),
                        ].join(' • '),
                        style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        _fmtDateTime(order['created_at']?.toString()),
                        style: const TextStyle(fontSize: 11, color: Color(0xFF94A3B8)),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),

          const SizedBox(height: 14),

          // Products Section with Photos
          Text(
            'PRODUCTS (${items.length} ITEMS • $totalPcs PCS)',
            style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.6),
          ),
          const SizedBox(height: 8),

          ...items.map((li) {
            final item = li['clothing_item'] as Map<String, dynamic>?;
            final name = (item?['name'] ?? 'Product').toString();
            final sku = (item?['sku'] ?? '').toString();
            final size = (item?['size'] ?? '').toString();
            final color = (item?['color'] ?? '').toString();
            final imageUrl = (item?['image_url'] ?? '').toString().trim();
            final qty = (li['quantity'] as num?)?.toInt() ?? 0;
            final unitPrice = (li['unit_price'] as num?)?.toDouble() ?? 0.0;
            final lineTotal = (li['line_total'] as num?)?.toDouble() ?? 0.0;

            return Container(
              margin: const EdgeInsets.only(bottom: 10),
              padding: const EdgeInsets.all(11),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(13),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(10),
                    child: Container(
                      width: 66,
                      height: 66,
                      color: const Color(0xFFF1F5F9),
                      child: imageUrl.isNotEmpty
                          ? Image.network(
                              imageUrl,
                              fit: BoxFit.cover,
                              errorBuilder: (_, _, _) => const Icon(Icons.checkroom_rounded, color: Color(0xFF2E5AAC), size: 28),
                            )
                          : const Icon(Icons.checkroom_rounded, color: Color(0xFF2E5AAC), size: 28),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          name,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                        ),
                        const SizedBox(height: 3),
                        Text(
                          [
                            if (sku.isNotEmpty) sku,
                            if (size.isNotEmpty) 'Size: $size',
                            if (color.isNotEmpty) color,
                          ].join(' • '),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                        ),
                        const SizedBox(height: 5),
                        Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(
                                color: const Color(0xFFEFF6FF),
                                borderRadius: BorderRadius.circular(6),
                              ),
                              child: Text(
                                '$qty pcs × ₹${unitPrice.toStringAsFixed(0)}',
                                style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8)),
                              ),
                            ),
                            const Spacer(),
                            Text(
                              '₹${lineTotal.toStringAsFixed(0)}',
                              style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            );
          }),

          if (thumbUrl.isNotEmpty || galleryUrls.isNotEmpty) ...[
            const SizedBox(height: 8),
            const Text(
              'ORDER PHOTOS',
              style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF64748B), letterSpacing: 0.6),
            ),
            const SizedBox(height: 8),
            SizedBox(
              height: 88,
              child: ListView(
                scrollDirection: Axis.horizontal,
                children: [
                  if (thumbUrl.isNotEmpty)
                    Padding(
                      padding: const EdgeInsets.only(right: 10),
                      child: ClipRRect(
                        borderRadius: BorderRadius.circular(10),
                        child: Image.network(thumbUrl, width: 88, height: 88, fit: BoxFit.cover),
                      ),
                    ),
                  ...galleryUrls.map(
                    (url) => Padding(
                      padding: const EdgeInsets.only(right: 10),
                      child: ClipRRect(
                        borderRadius: BorderRadius.circular(10),
                        child: Image.network(url, width: 88, height: 88, fit: BoxFit.cover),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],

          const SizedBox(height: 10),

          // Amount Breakdown Card
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Column(
              children: [
                _AmountRow('Subtotal', '₹${subtotal.toStringAsFixed(0)}'),
                const SizedBox(height: 6),
                _AmountRow('Discount', '- ₹${discountAmt.toStringAsFixed(0)}', valueColor: const Color(0xFF16A34A)),
                const SizedBox(height: 6),
                _AmountRow('Shipping Charge', shippingAmt > 0 ? '+ ₹${shippingAmt.toStringAsFixed(0)}' : 'NIL'),
                const Divider(height: 18, color: Color(0xFFE2E8F0)),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text('Grand Total', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                    Text('₹${total.toStringAsFixed(0)}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8))),
                  ],
                ),
                if (notes.isNotEmpty) ...[
                  const Divider(height: 18, color: Color(0xFFE2E8F0)),
                  Align(
                    alignment: Alignment.centerLeft,
                    child: Text('Notes: $notes', style: const TextStyle(fontSize: 12.5, color: Color(0xFF475569))),
                  ),
                ],
              ],
            ),
          ),
        ],
            ),
          ),
        ],
      ),
      bottomNavigationBar: SafeArea(
        top: false,
        child: Container(
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 14),
          decoration: const BoxDecoration(
            color: Colors.white,
            border: Border(top: BorderSide(color: Color(0xFFE2E8F0))),
          ),
          child: Builder(
            builder: (_) {
              final st = (order['status'] ?? 'pending').toString().toLowerCase();
              final rawPhone = (agent?['phone'] ?? '').toString().replaceAll(RegExp(r'\D+'), '');
              Future<void> launchWa(bool isDelivery) async {
                if (rawPhone.length < 10) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('Partner mobile number is not available.')),
                  );
                  return;
                }
                final phone10 = rawPhone.substring(rawPhone.length - 10);
                final link = isDelivery
                    ? (order['delivery_confirm_url'] ?? '').toString()
                    : (order['approval_url'] ?? '').toString();
                final msg = isDelivery
                    ? 'Hello ${agent?['shop_name'] ?? 'Partner'},\nYour REDYON order $orderNo ($totalPcs pcs, ₹${total.toStringAsFixed(0)}) has been dispatched!\nPlease open this link & verify your registered mobile number ($phone10) to confirm delivery:\n$link'
                    : 'Hello ${agent?['shop_name'] ?? 'Partner'},\nYour REDYON order $orderNo ($totalPcs pcs, ₹${total.toStringAsFixed(0)}) is pending your approval.\nPlease open this link & verify your registered mobile number ($phone10) to Approve or Reject:\n$link';
                await launchUrl(Uri.parse('https://wa.me/91$phone10?text=${Uri.encodeComponent(msg)}'), mode: LaunchMode.externalApplication);
              }

              if (st == 'pending') {
                return Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    SizedBox(
                      width: double.infinity,
                      child: FilledButton.icon(
                        onPressed: () => launchWa(false),
                        icon: const Icon(Icons.chat_rounded, size: 17),
                        label: const Text('Send Approval on WhatsApp', style: TextStyle(fontWeight: FontWeight.w700)),
                        style: FilledButton.styleFrom(
                          backgroundColor: const Color(0xFF16A34A),
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                      ),
                    ),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: () async {
                              await Navigator.of(context).push(
                                MaterialPageRoute(builder: (_) => MakeOrderScreen(initialOrder: order)),
                              );
                              onOrderUpdated?.call();
                              if (context.mounted) Navigator.of(context).pop();
                            },
                            icon: const Icon(Icons.edit_outlined, size: 17),
                            label: const Text('Edit', style: TextStyle(fontWeight: FontWeight.w700)),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: const Color(0xFF1D4ED8),
                              side: const BorderSide(color: Color(0xFFBFDBFE)),
                              padding: const EdgeInsets.symmetric(vertical: 11),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: () => _downloadPoPdf(context, orderId, orderNo),
                            icon: const Icon(Icons.download_rounded, size: 17),
                            label: const Text('Download PO', style: TextStyle(fontWeight: FontWeight.w700)),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: const Color(0xFF0F172A),
                              side: const BorderSide(color: Color(0xFFCBD5E1)),
                              padding: const EdgeInsets.symmetric(vertical: 11),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                );
              }
              if (st == 'approved' || st == 'confirmed') {
                return Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Row(
                      children: [
                        if (onHoldTap != null)
                          Expanded(
                            child: OutlinedButton.icon(
                              onPressed: () {
                                Navigator.of(context).pop();
                                onHoldTap!();
                              },
                              icon: const Icon(Icons.pause_circle_outline_rounded, size: 16),
                              label: const Text('Hold', style: TextStyle(fontWeight: FontWeight.w700)),
                              style: OutlinedButton.styleFrom(
                                foregroundColor: const Color(0xFFD97706),
                                side: const BorderSide(color: Color(0xFFFDE68A)),
                                padding: const EdgeInsets.symmetric(vertical: 11),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                              ),
                            ),
                          ),
                        if (onHoldTap != null && onCancelRequestTap != null) const SizedBox(width: 8),
                        if (onCancelRequestTap != null)
                          Expanded(
                            child: OutlinedButton.icon(
                              onPressed: () {
                                Navigator.of(context).pop();
                                onCancelRequestTap!();
                              },
                              icon: const Icon(Icons.cancel_outlined, size: 16),
                              label: const Text('Cancel Req', style: TextStyle(fontWeight: FontWeight.w700)),
                              style: OutlinedButton.styleFrom(
                                foregroundColor: const Color(0xFFDC2626),
                                side: const BorderSide(color: Color(0xFFFECACA)),
                                padding: const EdgeInsets.symmetric(vertical: 11),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                              ),
                            ),
                          ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    SizedBox(
                      width: double.infinity,
                      child: FilledButton.icon(
                        onPressed: () {
                          Navigator.of(context).pop();
                          if (onGenerateBillTap != null) {
                            onGenerateBillTap!();
                          } else {
                            _downloadPoPdf(context, orderId, orderNo);
                          }
                        },
                        icon: const Icon(Icons.receipt_long_rounded, size: 17),
                        label: const Text('Generate Bill & Move to Dispatch', style: TextStyle(fontWeight: FontWeight.w700)),
                        style: FilledButton.styleFrom(
                          backgroundColor: const Color(0xFF1D4ED8),
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                      ),
                    ),
                  ],
                );
              }
              if (st == 'hold') {
                return Row(
                  children: [
                    if (onCancelRequestTap != null)
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: () {
                            Navigator.of(context).pop();
                            onCancelRequestTap!();
                          },
                          icon: const Icon(Icons.cancel_outlined, size: 16),
                          label: const Text('Cancel Req', style: TextStyle(fontWeight: FontWeight.w700)),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: const Color(0xFFDC2626),
                            side: const BorderSide(color: Color(0xFFFECACA)),
                            padding: const EdgeInsets.symmetric(vertical: 11),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                          ),
                        ),
                      ),
                    if (onCancelRequestTap != null && onResumeTap != null) const SizedBox(width: 8),
                    if (onResumeTap != null)
                      Expanded(
                        child: FilledButton.icon(
                          onPressed: () {
                            Navigator.of(context).pop();
                            onResumeTap!();
                          },
                          icon: const Icon(Icons.play_arrow_rounded, size: 17),
                          label: const Text('Resume Order', style: TextStyle(fontWeight: FontWeight.w700)),
                          style: FilledButton.styleFrom(
                            backgroundColor: const Color(0xFF16A34A),
                            padding: const EdgeInsets.symmetric(vertical: 12),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                          ),
                        ),
                      ),
                  ],
                );
              }
              if (st == 'invoiced' && onDispatchTap != null) {
                return SizedBox(
                  width: double.infinity,
                  child: FilledButton.icon(
                    onPressed: () {
                      Navigator.of(context).pop();
                      onDispatchTap!();
                    },
                    icon: const Icon(Icons.local_shipping_outlined, size: 17),
                    label: const Text('Dispatch Order', style: TextStyle(fontWeight: FontWeight.w700)),
                    style: FilledButton.styleFrom(
                      backgroundColor: const Color(0xFF7C3AED),
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                );
              }
              if (st == 'dispatched') {
                return SizedBox(
                  width: double.infinity,
                  child: FilledButton.icon(
                    onPressed: () => launchWa(true),
                    icon: const Icon(Icons.chat_rounded, size: 17),
                    label: const Text('Send Delivery Link on WhatsApp', style: TextStyle(fontWeight: FontWeight.w700)),
                    style: FilledButton.styleFrom(
                      backgroundColor: const Color(0xFF16A34A),
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                );
              }
              return Row(
                children: [
                  if (onStatusTap != null) ...[
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () {
                          Navigator.of(context).pop();
                          onStatusTap!();
                        },
                        icon: const Icon(Icons.published_with_changes_rounded, size: 17),
                        label: const Text('Status', style: TextStyle(fontWeight: FontWeight.w700)),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: const Color(0xFF7B1FA2),
                          side: const BorderSide(color: Color(0xFFE9D5FF)),
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                  ],
                  Expanded(
                    flex: 2,
                    child: FilledButton.icon(
                      onPressed: () => _downloadPoPdf(context, orderId, orderNo),
                      icon: const Icon(Icons.download_rounded, size: 18),
                      label: const Text('Download PO', style: TextStyle(fontWeight: FontWeight.w700)),
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFF16A34A),
                        padding: const EdgeInsets.symmetric(vertical: 12),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                    ),
                  ),
                ],
              );
            },
          ),
        ),
      ),
    );
  }
}

class _AmountRow extends StatelessWidget {
  final String label;
  final String value;
  final Color? valueColor;

  const _AmountRow(this.label, this.value, {this.valueColor});

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(label, style: const TextStyle(fontSize: 13, color: Color(0xFF64748B))),
        Text(value, style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: valueColor ?? const Color(0xFF0F172A))),
      ],
    );
  }
}

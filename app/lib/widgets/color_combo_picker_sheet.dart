import 'package:flutter/material.dart';
import '../models/distributor_models.dart';

/// Opens a modal bottom sheet for selecting color combos (with photos) or individual colors.
/// Returns the selected color names if confirmed, or null if dismissed.
Future<Set<String>?> showColorComboPickerSheet({
  required BuildContext context,
  required ClothingItemModel item,
  Set<String> initialSelection = const {},
  String? confirmButtonLabel,
}) {
  final allNames = item.colorVariants.isNotEmpty
      ? item.colorVariants.map((v) => v.name).toList()
      : item.colors;

  final current = Set<String>.from(
    item.colorMode == 'all_compulsory' ? allNames : initialSelection,
  );

  return showModalBottomSheet<Set<String>>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
    ),
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setSheetState) {
        final isAllCompulsory = item.colorMode == 'all_compulsory';
        final minReq = item.colorMode == 'min_colors' ? item.minColors : 0;
        final groups = item.colorVariants
            .map((v) => v.group)
            .where((g) => g.isNotEmpty)
            .toSet()
            .toList();
        final hasCombos = groups.isNotEmpty;

        final effectiveMin = hasCombos && minReq <= 0 ? 1 : minReq;
        final meetsRule = isAllCompulsory
            ? current.length == allNames.length
            : current.length >= effectiveMin;

        return SafeArea(
          top: false,
          child: ConstrainedBox(
            constraints: BoxConstraints(maxHeight: MediaQuery.of(ctx).size.height * 0.8),
            child: Padding(
              padding: const EdgeInsets.fromLTRB(20, 16, 20, 22),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          hasCombos ? 'Select Color Combo • ${item.name}' : 'Select Colors • ${item.name}',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                        ),
                      ),
                      IconButton(
                        visualDensity: VisualDensity.compact,
                        onPressed: () => Navigator.of(ctx).pop(),
                        icon: const Icon(Icons.close_rounded, color: Color(0xFF64748B)),
                      ),
                    ],
                  ),
                  const SizedBox(height: 2),
                  Text(
                    isAllCompulsory
                        ? 'All ${allNames.length} colours are compulsory for this item.'
                        : hasCombos
                            ? 'Choose a color combo (${current.length} selected)'
                            : minReq > 0
                                ? 'Select at least $minReq colour(s) (${current.length}/$minReq).'
                                : 'Select preferred colour(s).',
                    style: TextStyle(
                      fontSize: 12,
                      color: isAllCompulsory || effectiveMin > 0 ? const Color(0xFF1D4ED8) : const Color(0xFF64748B),
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  const SizedBox(height: 12),
                  Flexible(
                    child: SingleChildScrollView(
                      child: hasCombos
                          ? Column(
                              children: groups.map((groupName) {
                                final members = item.colorVariants
                                    .where((v) => v.group == groupName)
                                    .toList();
                                final memberNames = members.map((v) => v.name).toSet();
                                final isComboSelected = memberNames.isNotEmpty &&
                                    memberNames.every((n) => current.contains(n));

                                return InkWell(
                                  onTap: isAllCompulsory
                                      ? null
                                      : () {
                                          setSheetState(() {
                                            if (isComboSelected) {
                                              current.removeAll(memberNames);
                                            } else {
                                              current.addAll(memberNames);
                                            }
                                          });
                                        },
                                  borderRadius: BorderRadius.circular(14),
                                  child: Container(
                                    width: double.infinity,
                                    margin: const EdgeInsets.only(bottom: 12),
                                    padding: const EdgeInsets.all(12),
                                    decoration: BoxDecoration(
                                      color: isComboSelected ? const Color(0xFFEFF6FF) : const Color(0xFFF8FAFC),
                                      borderRadius: BorderRadius.circular(14),
                                      border: Border.all(
                                        color: isComboSelected ? const Color(0xFF1D4ED8) : const Color(0xFFE2E8F0),
                                        width: isComboSelected ? 1.6 : 1,
                                      ),
                                    ),
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          children: [
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                              decoration: BoxDecoration(
                                                color: isComboSelected ? const Color(0xFF1D4ED8) : const Color(0xFFE2E8F0),
                                                borderRadius: BorderRadius.circular(6),
                                              ),
                                              child: Text(
                                                '$groupName (${members.length} Colors • Min ${members.length})',
                                                style: TextStyle(
                                                  fontSize: 11.5,
                                                  fontWeight: FontWeight.w700,
                                                  color: isComboSelected ? Colors.white : const Color(0xFF0F172A),
                                                ),
                                              ),
                                            ),
                                            const Spacer(),
                                            Icon(
                                              isComboSelected ? Icons.check_circle_rounded : Icons.radio_button_unchecked_rounded,
                                              color: isComboSelected ? const Color(0xFF1D4ED8) : const Color(0xFF94A3B8),
                                              size: 22,
                                            ),
                                          ],
                                        ),
                                        const SizedBox(height: 10),
                                        Wrap(
                                          spacing: 8,
                                          runSpacing: 8,
                                          children: members.map((variant) {
                                            return SizedBox(
                                              width: 72,
                                              child: Column(
                                                mainAxisSize: MainAxisSize.min,
                                                children: [
                                                  ClipRRect(
                                                    borderRadius: BorderRadius.circular(8),
                                                    child: Container(
                                                      width: 68,
                                                      height: 54,
                                                      color: Colors.white,
                                                      child: (variant.imageUrl ?? '').isNotEmpty
                                                          ? Image.network(variant.imageUrl!, fit: BoxFit.cover)
                                                          : const Icon(Icons.palette_outlined, size: 22, color: Color(0xFF64748B)),
                                                    ),
                                                  ),
                                                  const SizedBox(height: 5),
                                                  Row(
                                                    mainAxisAlignment: MainAxisAlignment.center,
                                                    children: [
                                                      if (variant.swatchColorValue != null)
                                                        Container(
                                                          width: variant.isHexOnlyName ? 16 : 9,
                                                          height: variant.isHexOnlyName ? 16 : 9,
                                                          margin: variant.isHexOnlyName ? EdgeInsets.zero : const EdgeInsets.only(right: 4),
                                                          decoration: BoxDecoration(
                                                            color: Color(variant.swatchColorValue!),
                                                            shape: BoxShape.circle,
                                                            border: Border.all(color: const Color(0xFFCBD5E1), width: 0.8),
                                                          ),
                                                        ),
                                                      if (!variant.isHexOnlyName)
                                                        Flexible(
                                                          child: Text(
                                                            variant.name,
                                                            maxLines: 1,
                                                            overflow: TextOverflow.ellipsis,
                                                            textAlign: TextAlign.center,
                                                            style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w600, color: Color(0xFF0F172A)),
                                                          ),
                                                        ),
                                                    ],
                                                  ),
                                                ],
                                              ),
                                            );
                                          }).toList(),
                                        ),
                                      ],
                                    ),
                                  ),
                                );
                              }).toList(),
                            )
                          : item.colorVariants.isNotEmpty
                              ? Wrap(
                                  spacing: 10,
                                  runSpacing: 10,
                                  children: item.colorVariants.map((variant) {
                                    final selected = current.contains(variant.name);
                                    return InkWell(
                                      onTap: isAllCompulsory
                                          ? null
                                          : () {
                                              setSheetState(() {
                                                if (selected) {
                                                  current.remove(variant.name);
                                                } else {
                                                  current.add(variant.name);
                                                }
                                              });
                                            },
                                      borderRadius: BorderRadius.circular(12),
                                      child: Container(
                                        width: 96,
                                        padding: const EdgeInsets.all(6),
                                        decoration: BoxDecoration(
                                          color: selected ? const Color(0xFFEFF6FF) : const Color(0xFFF8FAFC),
                                          borderRadius: BorderRadius.circular(12),
                                          border: Border.all(
                                            color: selected ? const Color(0xFF1D4ED8) : const Color(0xFFE2E8F0),
                                            width: selected ? 1.6 : 1,
                                          ),
                                        ),
                                        child: Column(
                                          mainAxisSize: MainAxisSize.min,
                                          children: [
                                            Stack(
                                              children: [
                                                ClipRRect(
                                                  borderRadius: BorderRadius.circular(8),
                                                  child: Container(
                                                    width: 84,
                                                    height: 68,
                                                    color: Colors.white,
                                                    child: (variant.imageUrl ?? '').isNotEmpty
                                                        ? Image.network(variant.imageUrl!, fit: BoxFit.cover)
                                                        : const Icon(Icons.palette_outlined, size: 28, color: Color(0xFF64748B)),
                                                  ),
                                                ),
                                                if (selected)
                                                  const Positioned(
                                                    top: 4,
                                                    right: 4,
                                                    child: CircleAvatar(
                                                      radius: 10,
                                                      backgroundColor: Color(0xFF1D4ED8),
                                                      child: Icon(Icons.check_rounded, size: 13, color: Colors.white),
                                                    ),
                                                  ),
                                              ],
                                            ),
                                            const SizedBox(height: 5),
                                            Row(
                                              mainAxisAlignment: MainAxisAlignment.center,
                                              children: [
                                                if (variant.swatchColorValue != null)
                                                  Container(
                                                    width: variant.isHexOnlyName ? 16 : 9,
                                                    height: variant.isHexOnlyName ? 16 : 9,
                                                    margin: variant.isHexOnlyName ? EdgeInsets.zero : const EdgeInsets.only(right: 4),
                                                    decoration: BoxDecoration(
                                                      color: Color(variant.swatchColorValue!),
                                                      shape: BoxShape.circle,
                                                      border: Border.all(color: const Color(0xFFCBD5E1), width: 0.8),
                                                    ),
                                                  ),
                                                if (!variant.isHexOnlyName)
                                                  Flexible(
                                                    child: Text(
                                                      variant.name,
                                                      maxLines: 1,
                                                      overflow: TextOverflow.ellipsis,
                                                      textAlign: TextAlign.center,
                                                      style: TextStyle(
                                                        fontSize: 11.5,
                                                        fontWeight: FontWeight.w700,
                                                        color: selected ? const Color(0xFF1D4ED8) : const Color(0xFF0F172A),
                                                      ),
                                                    ),
                                                  ),
                                              ],
                                            ),
                                          ],
                                        ),
                                      ),
                                    );
                                  }).toList(),
                                )
                              : Wrap(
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
                    ),
                  ),
                  const SizedBox(height: 16),
                  SizedBox(
                    width: double.infinity,
                    child: FilledButton(
                      onPressed: meetsRule ? () => Navigator.of(ctx).pop(current) : null,
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFF1D4ED8),
                        padding: const EdgeInsets.symmetric(vertical: 12),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                      child: Text(
                        meetsRule
                            ? (confirmButtonLabel ?? 'Apply Combo & Continue')
                            : (hasCombos ? 'Select at least 1 combo' : 'Select at least $effectiveMin colour(s)'),
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        );
      },
    ),
  );
}

/// Unified bottom sheet: select a Color Combo (nothing pre-selected),
/// expand its Size Ratios inline right below with animation, and delete/edit existing combos.
Future<List<Map<String, dynamic>>?> showComboAndSizePickerSheet({
  required BuildContext context,
  required ClothingItemModel item,
  List<Map<String, dynamic>> initialSelections = const [],
}) {
  final groups = item.colorVariants
      .map((v) => v.group)
      .where((g) => g.isNotEmpty)
      .toSet()
      .toList();
  final ratios = item.sizeRatios.isNotEmpty ? item.sizeRatios : [item.size];

  final comboRatioSets = <String, Map<String, int>>{};
  for (final sel in initialSelections) {
    final label = (sel['comboLabel'] ?? '').toString();
    final matchedGroup = groups.firstWhere(
      (g) => label.startsWith(g),
      orElse: () => '',
    );
    if (matchedGroup.isNotEmpty) {
      final rawSets = sel['sizeRatioSets'] as Map? ?? {};
      final map = <String, int>{};
      for (final r in ratios) {
        final v = (rawSets[r] as num?)?.toInt() ?? 0;
        if (v > 0) map[r] = v;
      }
      if (map.isNotEmpty) {
        comboRatioSets[matchedGroup] = map;
      }
    }
  }

  String? activeGroup;

  return showModalBottomSheet<List<Map<String, dynamic>>>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
    ),
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setSheetState) {
        int totalPcs = 0;
        for (final g in groups) {
          final map = comboRatioSets[g];
          if (map == null) continue;
          for (final r in ratios) {
            totalPcs += (map[r] ?? 0) * item.configForRatio(r).piecesPerSet;
          }
        }
        final totalAmt = totalPcs * item.wholesalePrice;

        return SafeArea(
          top: false,
          child: ConstrainedBox(
            constraints: BoxConstraints(maxHeight: MediaQuery.of(ctx).size.height * 0.86),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Center(
                  child: Container(
                    width: 40,
                    height: 4,
                    margin: const EdgeInsets.only(top: 10, bottom: 4),
                    decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(2)),
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(18, 6, 10, 10),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              item.name,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                            ),
                            Text(
                              '₹${item.wholesalePrice.toStringAsFixed(0)}/pc • Select combo & size',
                              style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                            ),
                          ],
                        ),
                      ),
                      IconButton(
                        onPressed: () => Navigator.of(ctx).pop(),
                        icon: const Icon(Icons.close_rounded, color: Color(0xFF64748B)),
                      ),
                    ],
                  ),
                ),
                const Divider(height: 1, color: Color(0xFFE2E8F0)),
                Flexible(
                  child: SingleChildScrollView(
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        ...groups.map((groupName) {
                          final members = item.colorVariants.where((v) => v.group == groupName).toList();
                          final isActive = activeGroup == groupName;
                          final groupSets = comboRatioSets[groupName]?.values.fold<int>(0, (s, v) => s + v) ?? 0;

                          return Container(
                            margin: const EdgeInsets.only(bottom: 10),
                            decoration: BoxDecoration(
                              color: isActive ? const Color(0xFFEFF6FF) : const Color(0xFFF8FAFC),
                              borderRadius: BorderRadius.circular(14),
                              border: Border.all(
                                color: isActive ? const Color(0xFF1D4ED8) : const Color(0xFFE2E8F0),
                                width: isActive ? 1.5 : 1,
                              ),
                            ),
                            child: Column(
                              children: [
                                InkWell(
                                  onTap: () => setSheetState(() {
                                    activeGroup = isActive ? null : groupName;
                                  }),
                                  borderRadius: BorderRadius.circular(14),
                                  child: Padding(
                                    padding: const EdgeInsets.all(12),
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          children: [
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                              decoration: BoxDecoration(
                                                color: isActive ? const Color(0xFF1D4ED8) : const Color(0xFFE2E8F0),
                                                borderRadius: BorderRadius.circular(6),
                                              ),
                                              child: Text(
                                                '$groupName (${members.length} Colors • Min ${members.length})',
                                                style: TextStyle(
                                                  fontSize: 11,
                                                  fontWeight: FontWeight.w700,
                                                  color: isActive ? Colors.white : const Color(0xFF0F172A),
                                                ),
                                              ),
                                            ),
                                            const Spacer(),
                                            if (groupSets > 0) ...[
                                              Container(
                                                margin: const EdgeInsets.only(right: 4),
                                                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                                decoration: BoxDecoration(
                                                  color: const Color(0xFFECFDF5),
                                                  borderRadius: BorderRadius.circular(999),
                                                ),
                                                child: Text(
                                                  '$groupSets sets',
                                                  style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: Color(0xFF059669)),
                                                ),
                                              ),
                                              InkWell(
                                                onTap: () => setSheetState(() {
                                                  comboRatioSets.remove(groupName);
                                                  if (activeGroup == groupName) activeGroup = null;
                                                }),
                                                borderRadius: BorderRadius.circular(999),
                                                child: const Padding(
                                                  padding: EdgeInsets.all(4),
                                                  child: Icon(Icons.delete_outline_rounded, size: 18, color: Color(0xFFDC2626)),
                                                ),
                                              ),
                                            ],
                                            Icon(
                                              isActive ? Icons.keyboard_arrow_up_rounded : Icons.keyboard_arrow_down_rounded,
                                              color: isActive ? const Color(0xFF1D4ED8) : const Color(0xFF64748B),
                                            ),
                                          ],
                                        ),
                                        const SizedBox(height: 10),
                                        Wrap(
                                          spacing: 8,
                                          runSpacing: 8,
                                          children: members.asMap().entries.map((entry) {
                                            final mIdx = entry.key;
                                            final variant = entry.value;
                                            return GestureDetector(
                                              onTap: () => _showComboPhotoPreviewDialog(
                                                ctx,
                                                groupName: groupName,
                                                members: members,
                                                initialIndex: mIdx,
                                                fallbackImageUrl: item.imageUrl,
                                              ),
                                              child: SizedBox(
                                                width: 62,
                                                child: Column(
                                                  mainAxisSize: MainAxisSize.min,
                                                  children: [
                                                    Stack(
                                                      children: [
                                                        ClipRRect(
                                                          borderRadius: BorderRadius.circular(8),
                                                          child: Container(
                                                            width: 58,
                                                            height: 48,
                                                            color: Colors.white,
                                                            child: (variant.imageUrl ?? '').isNotEmpty
                                                                ? Image.network(variant.imageUrl!, fit: BoxFit.cover)
                                                                : (item.imageUrl ?? '').isNotEmpty
                                                                    ? Image.network(item.imageUrl!, fit: BoxFit.cover)
                                                                    : const Icon(Icons.palette_outlined, size: 20, color: Color(0xFF64748B)),
                                                          ),
                                                        ),
                                                        Positioned(
                                                          right: 2,
                                                          bottom: 2,
                                                          child: Container(
                                                            padding: const EdgeInsets.all(2),
                                                            decoration: BoxDecoration(
                                                              color: Colors.black.withValues(alpha: 0.55),
                                                              borderRadius: BorderRadius.circular(4),
                                                            ),
                                                            child: const Icon(Icons.zoom_in_rounded, size: 11, color: Colors.white),
                                                          ),
                                                        ),
                                                      ],
                                                    ),
                                                    const SizedBox(height: 4),
                                                    Row(
                                                      mainAxisAlignment: MainAxisAlignment.center,
                                                      children: [
                                                        if (variant.swatchColorValue != null)
                                                          Container(
                                                            width: variant.isHexOnlyName ? 13 : 8,
                                                            height: variant.isHexOnlyName ? 13 : 8,
                                                            margin: variant.isHexOnlyName ? EdgeInsets.zero : const EdgeInsets.only(right: 3),
                                                            decoration: BoxDecoration(
                                                              color: Color(variant.swatchColorValue!),
                                                              shape: BoxShape.circle,
                                                              border: Border.all(color: const Color(0xFFCBD5E1), width: 0.7),
                                                            ),
                                                          ),
                                                        if (!variant.isHexOnlyName)
                                                          Flexible(
                                                            child: Text(
                                                              variant.name,
                                                              maxLines: 1,
                                                              overflow: TextOverflow.ellipsis,
                                                              style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w600, color: Color(0xFF0F172A)),
                                                            ),
                                                          ),
                                                      ],
                                                    ),
                                                  ],
                                                ),
                                              ),
                                            );
                                          }).toList(),
                                        ),
                                      ],
                                    ),
                                  ),
                                ),
                                AnimatedSize(
                                  duration: const Duration(milliseconds: 260),
                                  curve: Curves.easeOutCubic,
                                  alignment: Alignment.topCenter,
                                  child: !isActive
                                      ? const SizedBox.shrink()
                                      : Container(
                                          padding: const EdgeInsets.fromLTRB(12, 0, 12, 12),
                                          child: Column(
                                            crossAxisAlignment: CrossAxisAlignment.start,
                                            children: [
                                              const Divider(height: 12, color: Color(0xFFBFDBFE)),
                                              const Text(
                                                'SELECT SIZE',
                                                style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8), letterSpacing: 0.5),
                                              ),
                                              const SizedBox(height: 8),
                                              ...ratios.map((ratio) {
                                                final cfg = item.configForRatio(ratio);
                                                final reqMin = members.isNotEmpty ? members.length : cfg.minQty;
                                                final sets = comboRatioSets[groupName]?[ratio] ?? 0;
                                                final pcs = sets * cfg.piecesPerSet;
                                                final linePrice = pcs * item.wholesalePrice;

                                                return Container(
                                                  margin: const EdgeInsets.only(bottom: 6),
                                                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                                                  decoration: BoxDecoration(
                                                    color: Colors.white,
                                                    borderRadius: BorderRadius.circular(10),
                                                    border: Border.all(color: sets > 0 ? const Color(0xFF93C5FD) : const Color(0xFFE2E8F0)),
                                                  ),
                                                  child: Row(
                                                    children: [
                                                      Expanded(
                                                        child: Column(
                                                          crossAxisAlignment: CrossAxisAlignment.start,
                                                          children: [
                                                            Text(ratio, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
                                                            Text(
                                                              sets > 0
                                                                  ? '$sets sets • ₹${linePrice.toStringAsFixed(0)}'
                                                                  : '₹${item.wholesalePrice.toStringAsFixed(0)}/pc • ${cfg.piecesPerSet} pcs/set • Min ${reqMin * cfg.piecesPerSet} pcs',
                                                              style: TextStyle(
                                                                fontSize: 11,
                                                                fontWeight: sets > 0 ? FontWeight.w600 : FontWeight.w400,
                                                                color: sets > 0 ? const Color(0xFF1D4ED8) : const Color(0xFF64748B),
                                                              ),
                                                            ),
                                                          ],
                                                        ),
                                                      ),
                                                      Container(
                                                        height: 30,
                                                        decoration: BoxDecoration(
                                                          color: const Color(0xFFF8FAFC),
                                                          borderRadius: BorderRadius.circular(8),
                                                          border: Border.all(color: const Color(0xFFCBD5E1)),
                                                        ),
                                                        child: Row(
                                                          mainAxisSize: MainAxisSize.min,
                                                          children: [
                                                            InkWell(
                                                              onTap: sets > 0
                                                                  ? () => setSheetState(() {
                                                                        final map = comboRatioSets.putIfAbsent(groupName, () => {});
                                                                        final next = sets <= reqMin ? 0 : sets - reqMin;
                                                                        if (next <= 0) {
                                                                          map.remove(ratio);
                                                                        } else {
                                                                          map[ratio] = next;
                                                                        }
                                                                      })
                                                                  : null,
                                                              child: SizedBox(
                                                                width: 28,
                                                                height: 30,
                                                                child: Icon(Icons.remove_rounded, size: 15, color: sets > 0 ? const Color(0xFF1D4ED8) : const Color(0xFFCBD5E1)),
                                                              ),
                                                            ),
                                                            Padding(
                                                              padding: const EdgeInsets.symmetric(horizontal: 6),
                                                              child: Text('$pcs', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                                                            ),
                                                            InkWell(
                                                              onTap: () {
                                                                final nextSets = sets + reqMin;
                                                                int usedInOtherCombos = 0;
                                                                for (final g in groups) {
                                                                  if (g != groupName) {
                                                                    usedInOtherCombos += comboRatioSets[g]?[ratio] ?? 0;
                                                                  }
                                                                }
                                                                final totalSetsForRatio = usedInOtherCombos + nextSets;
                                                                if (!item.isForwardItem && item.sizeRatioDetails.isNotEmpty && totalSetsForRatio > cfg.availableSets) {
                                                                  ScaffoldMessenger.of(context)
                                                                    ..hideCurrentSnackBar()
                                                                    ..showSnackBar(SnackBar(content: Text('Only ${cfg.availableSets * cfg.piecesPerSet} pcs (${cfg.availableSets} sets) available for $ratio')));
                                                                  return;
                                                                }
                                                                setSheetState(() {
                                                                  comboRatioSets.putIfAbsent(groupName, () => {})[ratio] = nextSets;
                                                                });
                                                              },
                                                              child: SizedBox(
                                                                width: 28,
                                                                height: 30,
                                                                child: Icon(
                                                                  Icons.add_rounded,
                                                                  size: 15,
                                                                  color: (!item.isForwardItem &&
                                                                          item.sizeRatioDetails.isNotEmpty &&
                                                                          (groups.fold<int>(0, (s, g) => s + (comboRatioSets[g]?[ratio] ?? 0)) + reqMin) > cfg.availableSets)
                                                                      ? const Color(0xFFCBD5E1)
                                                                      : const Color(0xFF1D4ED8),
                                                                ),
                                                              ),
                                                            ),
                                                          ],
                                                        ),
                                                      ),
                                                    ],
                                                  ),
                                                );
                                              }),
                                            ],
                                          ),
                                        ),
                                ),
                              ],
                            ),
                          );
                        }),
                      ],
                    ),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
                  decoration: const BoxDecoration(
                    color: Colors.white,
                    border: Border(top: BorderSide(color: Color(0xFFE2E8F0))),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('$totalPcs pcs', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF475569))),
                            Text('₹${totalAmt.toStringAsFixed(0)}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF1D4ED8))),
                          ],
                        ),
                      ),
                      Expanded(
                        flex: 2,
                        child: FilledButton(
                          onPressed: () {
                            final out = <Map<String, dynamic>>[];
                            for (final g in groups) {
                              final setsMap = comboRatioSets[g] ?? {};
                              int pcs = 0;
                              for (final r in ratios) {
                                pcs += (setsMap[r] ?? 0) * item.configForRatio(r).piecesPerSet;
                              }
                              if (pcs <= 0) continue;
                              final colors = item.colorVariants
                                  .where((v) => v.group == g)
                                  .map((v) => v.name)
                                  .toList();
                              out.add({
                                'comboLabel': '$g (${colors.length})',
                                'colors': colors,
                                'sizeRatioSets': setsMap,
                                'pieces': pcs,
                              });
                            }
                            Navigator.of(ctx).pop(out);
                          },
                          style: FilledButton.styleFrom(
                            backgroundColor: const Color(0xFF1D4ED8),
                            padding: const EdgeInsets.symmetric(vertical: 12),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                          ),
                          child: Text(
                            totalPcs > 0 ? 'Add $totalPcs pcs to Cart' : 'Save Changes',
                            style: const TextStyle(fontWeight: FontWeight.w700),
                          ),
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

void _showComboPhotoPreviewDialog(
  BuildContext context, {
  required String groupName,
  required List<ColorVariantModel> members,
  required int initialIndex,
  String? fallbackImageUrl,
}) {
  final pageCtrl = PageController(initialPage: initialIndex);
  int currentIdx = initialIndex;

  showDialog<void>(
    context: context,
    barrierColor: Colors.black.withValues(alpha: 0.88),
    builder: (dialogCtx) => StatefulBuilder(
      builder: (dialogCtx, setDialogState) {
        final activeVariant = members[currentIdx];
        final activeImg = (activeVariant.imageUrl ?? '').isNotEmpty
            ? activeVariant.imageUrl!
            : (fallbackImageUrl ?? '');

        return Dialog(
          backgroundColor: Colors.transparent,
          insetPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 24),
          child: SafeArea(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.14),
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          if (activeVariant.swatchColorValue != null) ...[
                            Container(
                              width: 12,
                              height: 12,
                              decoration: BoxDecoration(
                                color: Color(activeVariant.swatchColorValue!),
                                shape: BoxShape.circle,
                                border: Border.all(color: Colors.white, width: 1.2),
                              ),
                            ),
                            const SizedBox(width: 6),
                          ],
                          Text(
                            '$groupName • ${activeVariant.isHexOnlyName ? 'Color ${currentIdx + 1}' : activeVariant.name}',
                            style: const TextStyle(color: Colors.white, fontSize: 13, fontWeight: FontWeight.w700),
                          ),
                        ],
                      ),
                    ),
                    const Spacer(),
                    Text(
                      '${currentIdx + 1} / ${members.length}',
                      style: const TextStyle(color: Colors.white70, fontSize: 12, fontWeight: FontWeight.w600),
                    ),
                    const SizedBox(width: 6),
                    IconButton(
                      onPressed: () => Navigator.of(dialogCtx).pop(),
                      icon: const Icon(Icons.close_rounded, color: Colors.white),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                SizedBox(
                  height: MediaQuery.of(dialogCtx).size.height * 0.56,
                  child: PageView.builder(
                    controller: pageCtrl,
                    itemCount: members.length,
                    onPageChanged: (idx) => setDialogState(() => currentIdx = idx),
                    itemBuilder: (_, idx) {
                      final v = members[idx];
                      final url = (v.imageUrl ?? '').isNotEmpty ? v.imageUrl! : (fallbackImageUrl ?? '');
                      return ClipRRect(
                        borderRadius: BorderRadius.circular(18),
                        child: Container(
                          color: const Color(0xFF0F172A),
                          child: url.isNotEmpty
                              ? InteractiveViewer(
                                  minScale: 1.0,
                                  maxScale: 4.0,
                                  child: Image.network(
                                    url,
                                    fit: BoxFit.contain,
                                    errorBuilder: (_, _, _) => const Center(
                                      child: Icon(Icons.broken_image_outlined, size: 52, color: Colors.white54),
                                    ),
                                  ),
                                )
                              : Center(
                                  child: Column(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      if (v.swatchColorValue != null)
                                        Container(
                                          width: 68,
                                          height: 68,
                                          decoration: BoxDecoration(
                                            color: Color(v.swatchColorValue!),
                                            shape: BoxShape.circle,
                                            border: Border.all(color: Colors.white, width: 2.5),
                                          ),
                                        )
                                      else
                                        const Icon(Icons.palette_outlined, size: 52, color: Colors.white54),
                                      const SizedBox(height: 10),
                                      Text(
                                        v.name,
                                        style: const TextStyle(color: Colors.white, fontSize: 15, fontWeight: FontWeight.w700),
                                      ),
                                    ],
                                  ),
                                ),
                        ),
                      );
                    },
                  ),
                ),
                const SizedBox(height: 12),
                SizedBox(
                  height: 64,
                  child: ListView.separated(
                    scrollDirection: Axis.horizontal,
                    itemCount: members.length,
                    separatorBuilder: (_, _) => const SizedBox(width: 8),
                    itemBuilder: (_, idx) {
                      final v = members[idx];
                      final url = (v.imageUrl ?? '').isNotEmpty ? v.imageUrl! : (fallbackImageUrl ?? '');
                      final selected = idx == currentIdx;
                      return GestureDetector(
                        onTap: () => pageCtrl.animateToPage(
                          idx,
                          duration: const Duration(milliseconds: 220),
                          curve: Curves.easeOut,
                        ),
                        child: Container(
                          width: 58,
                          decoration: BoxDecoration(
                            color: const Color(0xFF1E293B),
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(
                              color: selected ? const Color(0xFF60A5FA) : Colors.white24,
                              width: selected ? 2.2 : 1,
                            ),
                          ),
                          clipBehavior: Clip.antiAlias,
                          child: url.isNotEmpty
                              ? Image.network(url, fit: BoxFit.cover)
                              : Center(
                                  child: Container(
                                    width: 24,
                                    height: 24,
                                    decoration: BoxDecoration(
                                      color: v.swatchColorValue != null
                                          ? Color(v.swatchColorValue!)
                                          : const Color(0xFF64748B),
                                      shape: BoxShape.circle,
                                    ),
                                  ),
                                ),
                        ),
                      );
                    },
                  ),
                ),
                if (activeImg.isNotEmpty)
                  const Padding(
                    padding: EdgeInsets.only(top: 8),
                    child: Text(
                      'Pinch to zoom • Swipe for more colors',
                      style: TextStyle(color: Colors.white60, fontSize: 11),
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

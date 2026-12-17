import 'dart:io';
import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:image_picker/image_picker.dart';
import 'package:latlong2/latlong.dart';
import 'package:provider/provider.dart';
import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';

class FieldTrackingMapScreen extends StatefulWidget {
  final LatLng? initialLocation;
  final String? initialAddress;
  final String? initialCity;
  final String? initialDistrict;
  final String? initialState;
  final String? initialPincode;

  const FieldTrackingMapScreen({
    super.key,
    this.initialLocation,
    this.initialAddress,
    this.initialCity,
    this.initialDistrict,
    this.initialState,
    this.initialPincode,
  });

  @override
  State<FieldTrackingMapScreen> createState() => _FieldTrackingMapScreenState();
}

class _FieldTrackingMapScreenState extends State<FieldTrackingMapScreen> {
  final MapController _mapController = MapController();

  // Form State
  final _formKey = GlobalKey<FormState>();
  final _ownerNameController = TextEditingController();
  final _phoneController = TextEditingController();
  final _emailController = TextEditingController();
  final _shopNameController = TextEditingController();
  final _addressController = TextEditingController();
  final _cityController = TextEditingController();
  final _districtController = TextEditingController();
  final _stateController = TextEditingController();
  final _pincodeController = TextEditingController();
  final _notesController = TextEditingController();

  Uint8List? _shopPhotoBytes;
  String? _shopPhotoFilename;

  Uint8List? _selfiePhotoBytes;
  String? _selfiePhotoFilename;

  int _currentStep = 0; // 0 = Personal & Shop Details, 1 = Photos & Submit
  bool _submitting = false;
  bool _isAutoFilling = false;

  @override
  void initState() {
    super.initState();
    if (widget.initialAddress?.isNotEmpty == true) {
      _addressController.text = widget.initialAddress!;
    }
    if (widget.initialCity?.isNotEmpty == true) {
      _cityController.text = widget.initialCity!;
    }
    if (widget.initialDistrict?.isNotEmpty == true) {
      _districtController.text = widget.initialDistrict!;
    }
    if (widget.initialState?.isNotEmpty == true) {
      _stateController.text = widget.initialState!;
    }
    if (widget.initialPincode?.isNotEmpty == true) {
      _pincodeController.text = widget.initialPincode!;
    }

    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      final targetLoc = widget.initialLocation;
      if (targetLoc != null) {
        context.read<DistributorProvider>().movePin(targetLoc);
        if (_districtController.text.isEmpty || _pincodeController.text.isEmpty) {
          _reverseGeocodeAndFill(targetLoc);
        }
      } else {
        context.read<DistributorProvider>().syncDeviceGpsIfAllowed().then((_) {
          if (!mounted) return;
          final cur = context.read<DistributorProvider>().currentPosition;
          if (_districtController.text.isEmpty || _pincodeController.text.isEmpty) {
            _reverseGeocodeAndFill(cur);
          }
        });
      }
    });
  }

  Future<void> _reverseGeocodeAndFill(LatLng pos) async {
    if (!mounted) return;
    setState(() => _isAutoFilling = true);
    try {
      final data = await context.read<DistributorProvider>().reverseGeocode(pos);
      if (!mounted) return;
      setState(() {
        if (data['city']?.isNotEmpty == true) {
          _cityController.text = data['city']!;
        }
        if (data['district']?.isNotEmpty == true) {
          _districtController.text = data['district']!;
        }
        if (data['state']?.isNotEmpty == true) {
          _stateController.text = data['state']!;
        }
        if (data['pincode']?.isNotEmpty == true) {
          _pincodeController.text = data['pincode']!;
        }
        if (_addressController.text.isEmpty && data['formatted_address']?.isNotEmpty == true) {
          _addressController.text = data['formatted_address']!;
        }
        _isAutoFilling = false;
      });
    } catch (_) {
      if (mounted) setState(() => _isAutoFilling = false);
    }
  }

  @override
  void dispose() {
    _ownerNameController.dispose();
    _phoneController.dispose();
    _emailController.dispose();
    _shopNameController.dispose();
    _addressController.dispose();
    _cityController.dispose();
    _districtController.dispose();
    _stateController.dispose();
    _pincodeController.dispose();
    _notesController.dispose();
    super.dispose();
  }

  Future<void> _pickPhoto({required bool isSelfie, required ImageSource source}) async {
    try {
      final picker = ImagePicker();
      final xfile = await picker.pickImage(
        source: source,
        maxWidth: 1280,
        imageQuality: 80,
        preferredCameraDevice: isSelfie ? CameraDevice.front : CameraDevice.rear,
      );
      if (xfile == null) return;
      final bytes = await xfile.readAsBytes();
      if (!mounted) return;

      setState(() {
        if (isSelfie) {
          _selfiePhotoBytes = bytes;
          _selfiePhotoFilename = xfile.name;
        } else {
          _shopPhotoBytes = bytes;
          _shopPhotoFilename = xfile.name;
        }
      });
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Photo picker error: $e')),
      );
    }
  }

  void _onMapTap(LatLng point, DistributorProvider provider) {
    provider.movePin(point);
    _reverseGeocodeAndFill(point);
  }

  Future<void> _submitVisit(DistributorProvider provider) async {
    if (!_formKey.currentState!.validate()) {
      setState(() => _currentStep = 0);
      return;
    }

    setState(() => _submitting = true);

    try {
      final (agent, message) = await provider.onboardShop(
        shopName: _shopNameController.text.trim(),
        ownerName: _ownerNameController.text.trim(),
        phone: _phoneController.text.trim(),
        email: _emailController.text.trim().isEmpty ? null : _emailController.text.trim(),
        address: _addressController.text.trim(),
        city: _cityController.text.trim(),
        pincode: _pincodeController.text.trim().isEmpty ? null : _pincodeController.text.trim(),
        district: _districtController.text.trim().isEmpty ? null : _districtController.text.trim(),
        state: _stateController.text.trim().isEmpty ? null : _stateController.text.trim(),
        location: provider.currentPosition,
        initialNote: _notesController.text.trim().isEmpty ? null : _notesController.text.trim(),
        photoBytes: _shopPhotoBytes,
        photoFilename: _shopPhotoFilename,
        selfieBytes: _selfiePhotoBytes,
        selfieFilename: _selfiePhotoFilename,
      );

      if (!mounted) return;

      // Show Success Dialog with Geofence Mark & Pending Status
      await _showSubmissionOutcomeDialog(agent, message);
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString().replaceFirst('Exception: ', '')),
          backgroundColor: Colors.red.shade700,
        ),
      );
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _showSubmissionOutcomeDialog(AgentModel agent, String message) async {
    final isGreen = agent.isGreenApproved || agent.status == 'approved' || agent.verificationStatus == 'verified';

    await showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
        titlePadding: const EdgeInsets.fromLTRB(20, 20, 20, 10),
        contentPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
        actionsPadding: const EdgeInsets.fromLTRB(16, 10, 16, 18),
        title: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: isGreen ? const Color(0xFFDCFCE7) : const Color(0xFFFEF3C7),
              ),
              child: Icon(
                isGreen ? Icons.verified_rounded : Icons.pending_actions_rounded,
                color: isGreen ? const Color(0xFF16A34A) : const Color(0xFFD97706),
                size: 28,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    isGreen ? '🟢 Verified Visit' : '🟡 Pending Visit',
                    style: TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w900,
                      color: isGreen ? const Color(0xFF166534) : const Color(0xFF92400E),
                    ),
                  ),
                  Text(
                    isGreen ? 'Directly Verified & Approved' : 'Requires Admin Approval',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                      color: isGreen ? const Color(0xFF16A34A) : const Color(0xFFD97706),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              isGreen
                  ? 'Partner is within territory and has clear exclusivity (> 500m). Visit is verified!'
                  : 'Partner is near an existing shop (< 500m). Details saved and submitted to Admin for verification.',
              style: const TextStyle(fontSize: 13, color: Color(0xFF334155), height: 1.4),
            ),
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: const Color(0xFFF8FAFC),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Shop: ${agent.shopName}', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13)),
                  const SizedBox(height: 3),
                  Text('Agent: ${agent.ownerName} (${agent.phone})', style: const TextStyle(fontSize: 12, color: Color(0xFF475569))),
                  const SizedBox(height: 3),
                  Text('Address: ${agent.address}', style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
                  const SizedBox(height: 6),
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                        decoration: BoxDecoration(
                          color: isGreen ? const Color(0xFFDCFCE7) : const Color(0xFFFEF3C7),
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: Text(
                          isGreen ? '✅ AUTO-VERIFIED & APPROVED' : '⏳ PENDING ADMIN APPROVAL',
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.w800,
                            color: isGreen ? const Color(0xFF15803D) : const Color(0xFF92400E),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () {
              Navigator.of(ctx).pop();
              _resetForm();
            },
            child: const Text('Add Another Visit', style: TextStyle(fontWeight: FontWeight.w700)),
          ),
          FilledButton(
            onPressed: () {
              Navigator.of(ctx).pop();
              Navigator.of(context).pop(); // Back to hub
            },
            style: FilledButton.styleFrom(
              backgroundColor: const Color(0xFF0F172A),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            ),
            child: const Text('View in See Your Visit', style: TextStyle(fontWeight: FontWeight.w800)),
          ),
        ],
      ),
    );
  }

  void _resetForm() {
    _ownerNameController.clear();
    _phoneController.clear();
    _emailController.clear();
    _shopNameController.clear();
    _addressController.clear();
    _cityController.clear();
    _districtController.clear();
    _stateController.clear();
    _pincodeController.clear();
    _notesController.clear();
    setState(() {
      _shopPhotoBytes = null;
      _shopPhotoFilename = null;
      _selfiePhotoBytes = null;
      _selfiePhotoFilename = null;
      _currentStep = 0;
    });
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final radiusM = (provider.summary?.minDistanceM ?? provider.user?.effectiveRadiusM ?? 500).toDouble();

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      body: Column(
        children: [
          // Upper Live Map (Height ~ 220dp)
          SizedBox(
            height: 220,
            child: Stack(
              children: [
                FlutterMap(
                  mapController: _mapController,
                  options: MapOptions(
                    initialCenter: provider.currentPosition,
                    initialZoom: 15.0,
                    onTap: (tapPos, point) => _onMapTap(point, provider),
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
                          point: provider.currentPosition,
                          radius: radiusM,
                          useRadiusInMeter: true,
                          color: const Color(0xFF2563EB).withValues(alpha: 0.12),
                          borderColor: const Color(0xFF2563EB),
                          borderStrokeWidth: 1.8,
                        ),
                      ],
                    ),
                    MarkerLayer(
                      markers: [
                        Marker(
                          point: provider.currentPosition,
                          width: 44,
                          height: 44,
                          child: const _PulsingRadarMarker(color: Color(0xFF16A34A)),
                        ),
                      ],
                    ),
                  ],
                ),

                // Top GPS Coordinates strip
                Positioned(
                  top: 10,
                  left: 12,
                  right: 12,
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.94),
                      borderRadius: BorderRadius.circular(12),
                      boxShadow: [
                        BoxShadow(color: Colors.black.withValues(alpha: 0.08), blurRadius: 4),
                      ],
                    ),
                    child: Row(
                      children: [
                        const Icon(Icons.my_location_rounded, size: 18, color: Color(0xFF16A34A)),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const Text('Live GPS Location Locked', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                              Text(
                                '${provider.currentPosition.latitude.toStringAsFixed(5)}, ${provider.currentPosition.longitude.toStringAsFixed(5)}',
                                style: const TextStyle(fontSize: 11, color: Color(0xFF64748B), fontFamily: 'monospace'),
                              ),
                            ],
                          ),
                        ),
                        IconButton(
                          icon: const Icon(Icons.refresh_rounded, size: 18),
                          tooltip: 'Recenter GPS',
                          padding: EdgeInsets.zero,
                          constraints: const BoxConstraints(),
                          onPressed: () async {
                            await provider.syncDeviceGpsIfAllowed();
                            _mapController.move(provider.currentPosition, 15);
                          },
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),

          // Lower Section: Agent Onboarding & Visit Form
          Expanded(
            child: SingleChildScrollView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
              child: Form(
                key: _formKey,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    // Step Tab Selector (Step 1: Details | Step 2: Photos)
                    Container(
                      padding: const EdgeInsets.all(4),
                      decoration: BoxDecoration(
                        color: const Color(0xFFE2E8F0),
                        borderRadius: BorderRadius.circular(14),
                      ),
                      child: Row(
                        children: [
                          Expanded(
                            child: InkWell(
                              onTap: () => setState(() => _currentStep = 0),
                              borderRadius: BorderRadius.circular(10),
                              child: Container(
                                padding: const EdgeInsets.symmetric(vertical: 8),
                                decoration: BoxDecoration(
                                  color: _currentStep == 0 ? Colors.white : Colors.transparent,
                                  borderRadius: BorderRadius.circular(10),
                                  boxShadow: _currentStep == 0 ? [BoxShadow(color: Colors.black.withValues(alpha: 0.05), blurRadius: 4)] : null,
                                ),
                                alignment: Alignment.center,
                                child: Text(
                                  '1. Agent & Shop Details',
                                  style: TextStyle(
                                    fontSize: 12.5,
                                    fontWeight: _currentStep == 0 ? FontWeight.w800 : FontWeight.w600,
                                    color: _currentStep == 0 ? const Color(0xFF0F172A) : const Color(0xFF64748B),
                                  ),
                                ),
                              ),
                            ),
                          ),
                          Expanded(
                            child: InkWell(
                              onTap: () {
                                if (_formKey.currentState!.validate()) {
                                  setState(() => _currentStep = 1);
                                }
                              },
                              borderRadius: BorderRadius.circular(10),
                              child: Container(
                                padding: const EdgeInsets.symmetric(vertical: 8),
                                decoration: BoxDecoration(
                                  color: _currentStep == 1 ? Colors.white : Colors.transparent,
                                  borderRadius: BorderRadius.circular(10),
                                  boxShadow: _currentStep == 1 ? [BoxShadow(color: Colors.black.withValues(alpha: 0.05), blurRadius: 4)] : null,
                                ),
                                alignment: Alignment.center,
                                child: Text(
                                  '2. Photos & Submit',
                                  style: TextStyle(
                                    fontSize: 12.5,
                                    fontWeight: _currentStep == 1 ? FontWeight.w800 : FontWeight.w600,
                                    color: _currentStep == 1 ? const Color(0xFF0F172A) : const Color(0xFF64748B),
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),

                    const SizedBox(height: 14),

                    // STEP 1 CONTENT: Personal & Shop Details
                    if (_currentStep == 0) ...[
                      // Section A: Agent Personal Details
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
                            const Row(
                              children: [
                                Icon(Icons.person_outline_rounded, size: 18, color: Color(0xFF1D4ED8)),
                                SizedBox(width: 8),
                                Text(
                                  'Agent Personal Details',
                                  style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                                ),
                              ],
                            ),
                            const SizedBox(height: 12),
                            TextFormField(
                              controller: _ownerNameController,
                              decoration: const InputDecoration(
                                labelText: 'Agent / Owner Name *',
                                hintText: 'Enter full name',
                                isDense: true,
                                border: OutlineInputBorder(borderRadius: BorderRadius.all(Radius.circular(10))),
                              ),
                              validator: (v) => (v == null || v.trim().isEmpty) ? 'Agent name is required' : null,
                            ),
                            const SizedBox(height: 10),
                            Row(
                              children: [
                                Expanded(
                                  child: TextFormField(
                                    controller: _phoneController,
                                    keyboardType: TextInputType.phone,
                                    decoration: const InputDecoration(
                                      labelText: 'Phone Number *',
                                      hintText: '10-digit mobile',
                                      isDense: true,
                                      border: OutlineInputBorder(borderRadius: BorderRadius.all(Radius.circular(10))),
                                    ),
                                    validator: (v) => (v == null || v.trim().length < 8) ? 'Valid phone required' : null,
                                  ),
                                ),
                                const SizedBox(width: 10),
                                Expanded(
                                  child: TextFormField(
                                    controller: _emailController,
                                    keyboardType: TextInputType.emailAddress,
                                    decoration: const InputDecoration(
                                      labelText: 'Email (Optional)',
                                      hintText: 'agent@email.com',
                                      isDense: true,
                                      border: OutlineInputBorder(borderRadius: BorderRadius.all(Radius.circular(10))),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),

                      const SizedBox(height: 12),

                      // Section B: Shop Details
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
                            const Row(
                              children: [
                                Icon(Icons.storefront_outlined, size: 18, color: Color(0xFF1D4ED8)),
                                SizedBox(width: 8),
                                Text(
                                  'Shop / Retail Outlet Details',
                                  style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                                ),
                              ],
                            ),
                            const SizedBox(height: 12),
                            TextFormField(
                              controller: _shopNameController,
                              decoration: const InputDecoration(
                                labelText: 'Shop / Outlet Name *',
                                hintText: 'e.g. Royal Fashion Mart',
                                isDense: true,
                                border: OutlineInputBorder(borderRadius: BorderRadius.all(Radius.circular(10))),
                              ),
                              validator: (v) => (v == null || v.trim().isEmpty) ? 'Shop name is required' : null,
                            ),
                            const SizedBox(height: 10),
                            TextFormField(
                              controller: _addressController,
                              maxLines: 2,
                              decoration: const InputDecoration(
                                labelText: 'Full Shop Address *',
                                hintText: 'Shop No., Market / Street name',
                                isDense: true,
                                border: OutlineInputBorder(borderRadius: BorderRadius.all(Radius.circular(10))),
                              ),
                              validator: (v) => (v == null || v.trim().isEmpty) ? 'Address is required' : null,
                            ),
                            const SizedBox(height: 10),
                            // Auto-detection status badge & refresh button
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6.5),
                              decoration: BoxDecoration(
                                color: const Color(0xFFF0FDF4),
                                borderRadius: BorderRadius.circular(8),
                                border: Border.all(color: const Color(0xFFBBF7D0)),
                              ),
                              child: Row(
                                children: [
                                  const Icon(Icons.auto_awesome, size: 14, color: Color(0xFF16A34A)),
                                  const SizedBox(width: 6),
                                  Expanded(
                                    child: Text(
                                      _isAutoFilling
                                          ? 'Auto-detecting District, State & Pincode from location...'
                                          : 'District, State & Pincode auto-filled from Location GPS',
                                      style: TextStyle(
                                        fontSize: 11,
                                        fontWeight: FontWeight.w700,
                                        color: _isAutoFilling ? const Color(0xFFD97706) : const Color(0xFF16A34A),
                                      ),
                                    ),
                                  ),
                                  if (_isAutoFilling)
                                    const SizedBox(
                                      width: 12,
                                      height: 12,
                                      child: CircularProgressIndicator(strokeWidth: 2, color: Color(0xFFD97706)),
                                    )
                                  else
                                    InkWell(
                                      onTap: () => _reverseGeocodeAndFill(provider.currentPosition),
                                      child: const Padding(
                                        padding: EdgeInsets.all(2.0),
                                        child: Icon(Icons.refresh_rounded, size: 16, color: Color(0xFF16A34A)),
                                      ),
                                    ),
                                ],
                              ),
                            ),
                            const SizedBox(height: 10),
                            // Row 1: City & District
                            Row(
                              children: [
                                Expanded(
                                  child: TextFormField(
                                    controller: _cityController,
                                    decoration: const InputDecoration(
                                      labelText: 'City *',
                                      hintText: 'e.g. Salem',
                                      isDense: true,
                                      border: OutlineInputBorder(borderRadius: BorderRadius.all(Radius.circular(10))),
                                    ),
                                    validator: (v) => (v == null || v.trim().isEmpty) ? 'City required' : null,
                                  ),
                                ),
                                const SizedBox(width: 10),
                                Expanded(
                                  child: TextFormField(
                                    controller: _districtController,
                                    decoration: const InputDecoration(
                                      labelText: 'District *',
                                      hintText: 'e.g. Salem',
                                      isDense: true,
                                      border: OutlineInputBorder(borderRadius: BorderRadius.all(Radius.circular(10))),
                                    ),
                                    validator: (v) => (v == null || v.trim().isEmpty) ? 'District required' : null,
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 10),
                            // Row 2: State & Pincode
                            Row(
                              children: [
                                Expanded(
                                  child: TextFormField(
                                    controller: _stateController,
                                    decoration: const InputDecoration(
                                      labelText: 'State *',
                                      hintText: 'e.g. Tamil Nadu',
                                      isDense: true,
                                      border: OutlineInputBorder(borderRadius: BorderRadius.all(Radius.circular(10))),
                                    ),
                                    validator: (v) => (v == null || v.trim().isEmpty) ? 'State required' : null,
                                  ),
                                ),
                                const SizedBox(width: 10),
                                Expanded(
                                  child: TextFormField(
                                    controller: _pincodeController,
                                    keyboardType: TextInputType.number,
                                    decoration: const InputDecoration(
                                      labelText: 'Pincode',
                                      hintText: '636001',
                                      isDense: true,
                                      border: OutlineInputBorder(borderRadius: BorderRadius.all(Radius.circular(10))),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),

                      const SizedBox(height: 16),

                      FilledButton.icon(
                        onPressed: () {
                          if (_formKey.currentState!.validate()) {
                            setState(() => _currentStep = 1);
                          }
                        },
                        style: FilledButton.styleFrom(
                          backgroundColor: const Color(0xFF0F172A),
                          padding: const EdgeInsets.symmetric(vertical: 14),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                        ),
                        icon: const Icon(Icons.arrow_forward_rounded, size: 20),
                        label: const Text(
                          'Next: Upload Photos & Submit',
                          style: TextStyle(fontWeight: FontWeight.w800, fontSize: 14),
                        ),
                      ),
                    ],

                    // STEP 2 CONTENT: Photos & Geofence
                    if (_currentStep == 1) ...[
                      // Geofence status card
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: const Color(0xFFF0FDF4),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(color: const Color(0xFFBBF7D0)),
                        ),
                        child: const Row(
                          children: [
                            Icon(Icons.gps_fixed_rounded, color: Color(0xFF16A34A), size: 20),
                            SizedBox(width: 10),
                            Expanded(
                              child: Text(
                                'GPS coordinates locked. Submitting will check territory geofence (Green = in area, Yellow = out of area) with Status Pending Verification.',
                                style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF166534)),
                              ),
                            ),
                          ],
                        ),
                      ),

                      const SizedBox(height: 14),

                      // Photo 1: Shop Photo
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
                            const Row(
                              children: [
                                Icon(Icons.storefront_rounded, size: 18, color: Color(0xFF0F172A)),
                                SizedBox(width: 8),
                                Text('1. Shop Front Photo', style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                              ],
                            ),
                            const SizedBox(height: 10),
                            if (_shopPhotoBytes != null) ...[
                              ClipRRect(
                                borderRadius: BorderRadius.circular(12),
                                child: Image.memory(_shopPhotoBytes!, height: 120, width: double.infinity, fit: BoxFit.cover),
                              ),
                              const SizedBox(height: 8),
                            ],
                            Row(
                              children: [
                                Expanded(
                                  child: OutlinedButton.icon(
                                    onPressed: () => _pickPhoto(isSelfie: false, source: ImageSource.camera),
                                    style: OutlinedButton.styleFrom(
                                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                      padding: const EdgeInsets.symmetric(vertical: 10),
                                    ),
                                    icon: const Icon(Icons.camera_alt_outlined, size: 18),
                                    label: const Text('Camera', style: TextStyle(fontWeight: FontWeight.w700)),
                                  ),
                                ),
                                const SizedBox(width: 10),
                                Expanded(
                                  child: OutlinedButton.icon(
                                    onPressed: () => _pickPhoto(isSelfie: false, source: ImageSource.gallery),
                                    style: OutlinedButton.styleFrom(
                                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                      padding: const EdgeInsets.symmetric(vertical: 10),
                                    ),
                                    icon: const Icon(Icons.photo_library_outlined, size: 18),
                                    label: const Text('Gallery', style: TextStyle(fontWeight: FontWeight.w700)),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),

                      const SizedBox(height: 12),

                      // Photo 2: Selfie Photo with Agent / Shop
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
                            const Row(
                              children: [
                                Icon(Icons.camera_front_rounded, size: 18, color: Color(0xFF0F172A)),
                                SizedBox(width: 8),
                                Text('2. Selfie with Agent / Shop', style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                              ],
                            ),
                            const SizedBox(height: 10),
                            if (_selfiePhotoBytes != null) ...[
                              ClipRRect(
                                borderRadius: BorderRadius.circular(12),
                                child: Image.memory(_selfiePhotoBytes!, height: 120, width: double.infinity, fit: BoxFit.cover),
                              ),
                              const SizedBox(height: 8),
                            ],
                            Row(
                              children: [
                                Expanded(
                                  child: OutlinedButton.icon(
                                    onPressed: () => _pickPhoto(isSelfie: true, source: ImageSource.camera),
                                    style: OutlinedButton.styleFrom(
                                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                      padding: const EdgeInsets.symmetric(vertical: 10),
                                    ),
                                    icon: const Icon(Icons.camera_alt_outlined, size: 18),
                                    label: const Text('Selfie Camera', style: TextStyle(fontWeight: FontWeight.w700)),
                                  ),
                                ),
                                const SizedBox(width: 10),
                                Expanded(
                                  child: OutlinedButton.icon(
                                    onPressed: () => _pickPhoto(isSelfie: true, source: ImageSource.gallery),
                                    style: OutlinedButton.styleFrom(
                                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                      padding: const EdgeInsets.symmetric(vertical: 10),
                                    ),
                                    icon: const Icon(Icons.photo_library_outlined, size: 18),
                                    label: const Text('Gallery', style: TextStyle(fontWeight: FontWeight.w700)),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),

                      const SizedBox(height: 12),

                      // Optional Note
                      TextFormField(
                        controller: _notesController,
                        decoration: const InputDecoration(
                          labelText: 'Optional Visit Note',
                          hintText: 'e.g. Visited shop owner, agreed on pilot stock placement',
                          isDense: true,
                          border: OutlineInputBorder(borderRadius: BorderRadius.all(Radius.circular(10))),
                        ),
                      ),

                      const SizedBox(height: 16),

                      Row(
                        children: [
                          OutlinedButton.icon(
                            onPressed: () => setState(() => _currentStep = 0),
                            style: OutlinedButton.styleFrom(
                              padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 16),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                            ),
                            icon: const Icon(Icons.arrow_back_rounded, size: 18),
                            label: const Text('Back', style: TextStyle(fontWeight: FontWeight.w700)),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: FilledButton.icon(
                              onPressed: _submitting ? null : () => _submitVisit(provider),
                              style: FilledButton.styleFrom(
                                backgroundColor: const Color(0xFF16A34A),
                                padding: const EdgeInsets.symmetric(vertical: 14),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                              ),
                              icon: _submitting
                                  ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                                  : const Icon(Icons.check_circle_rounded, size: 20),
                              label: const Text(
                                'Submit Visit & Agent',
                                style: TextStyle(fontWeight: FontWeight.w900, fontSize: 14),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _PulsingRadarMarker extends StatefulWidget {
  final Color color;

  const _PulsingRadarMarker({required this.color});

  @override
  State<_PulsingRadarMarker> createState() => _PulsingRadarMarkerState();
}

class _PulsingRadarMarkerState extends State<_PulsingRadarMarker> with SingleTickerProviderStateMixin {
  late AnimationController _animController;
  late Animation<double> _scaleAnimation;
  late Animation<double> _opacityAnimation;

  @override
  void initState() {
    super.initState();
    _animController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1500),
    );
    if (!Platform.environment.containsKey('FLUTTER_TEST')) {
      _animController.repeat();
    } else {
      _animController.value = 0.5;
    }

    _scaleAnimation = Tween<double>(begin: 0.8, end: 2.3).animate(
      CurvedAnimation(parent: _animController, curve: Curves.easeOutQuad),
    );
    _opacityAnimation = Tween<double>(begin: 0.85, end: 0.0).animate(
      CurvedAnimation(parent: _animController, curve: Curves.easeOutQuad),
    );
  }

  @override
  void dispose() {
    _animController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _animController,
      builder: (context, child) {
        return SizedBox(
          width: 36,
          height: 36,
          child: Stack(
            alignment: Alignment.center,
            children: [
              Transform.scale(
                scale: _scaleAnimation.value,
                child: Container(
                  width: 20,
                  height: 20,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: widget.color.withValues(alpha: _opacityAnimation.value * 0.40),
                    border: Border.all(
                      color: widget.color.withValues(alpha: _opacityAnimation.value),
                      width: 1.5,
                    ),
                  ),
                ),
              ),
              Container(
                width: 22,
                height: 22,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: Colors.white,
                  border: Border.all(color: widget.color, width: 3.5),
                  boxShadow: [
                    BoxShadow(
                      color: widget.color.withValues(alpha: 0.45),
                      blurRadius: 8,
                      spreadRadius: 2,
                    ),
                  ],
                ),
                child: Center(
                  child: Container(
                    width: 8,
                    height: 8,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      color: widget.color,
                    ),
                  ),
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}

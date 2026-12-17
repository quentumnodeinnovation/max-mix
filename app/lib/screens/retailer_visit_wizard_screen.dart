import 'dart:io';
import 'dart:math' as math;
import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:latlong2/latlong.dart';
import 'package:provider/provider.dart';

import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';
import '../services/distributor_api_service.dart';
import '../widgets/status_animations.dart';
import 'market_visit_hub_screen.dart';

class RetailerVisitWizardScreen extends StatefulWidget {
  final LatLng? initialLocation;
  final String? initialAddress;
  final String? initialCity;
  final String? initialDistrict;
  final String? initialState;
  final String? initialPincode;
  final DistanceCheckResult? distanceResult;
  final Uint8List? initialOutsidePhotoBytes;
  final Uint8List? initialInsidePhotoBytes;

  const RetailerVisitWizardScreen({
    super.key,
    this.initialLocation,
    this.initialAddress,
    this.initialCity,
    this.initialDistrict,
    this.initialState,
    this.initialPincode,
    this.distanceResult,
    this.initialOutsidePhotoBytes,
    this.initialInsidePhotoBytes,
  });

  @override
  State<RetailerVisitWizardScreen> createState() => _RetailerVisitWizardScreenState();
}

class _RetailerVisitWizardScreenState extends State<RetailerVisitWizardScreen> {
  // Wizard steps:
  // 0: SHOP & CUSTOMER DETAILS
  // 1: SHOP PHOTOS
  // 2: CONTACT & ADDRESS
  // 3: TAX DETAILS
  // 4: FINISH & REVIEW
  // 5: FINISH (Success Screen)
  int _currentStep = 0;

  // Controllers
  final _shopNameController = TextEditingController();
  final _customerNameController = TextEditingController();
  final _aadhaarController = TextEditingController();

  final _phoneController = TextEditingController();
  final _secondaryPhoneController = TextEditingController();
  final _emailController = TextEditingController();
  final _addressLine1Controller = TextEditingController();
  final _addressLine2Controller = TextEditingController();
  final _cityController = TextEditingController();
  final _districtController = TextEditingController();
  final _stateController = TextEditingController();
  final _pincodeController = TextEditingController();

  // Tax Details
  bool _hasGst = true;
  final _gstController = TextEditingController();
  final _panController = TextEditingController();

  // Photos
  Uint8List? _outsidePhotoBytes;
  String? _outsidePhotoFilename;
  Uint8List? _insidePhotoBytes;
  String? _insidePhotoFilename;

  // Submission State
  bool _submitting = false;
  final Map<String, String> _fieldErrors = {};
  AgentModel? _createdAgent;
  String _serialNo1 = 'DIST-AG-01';

  final ImagePicker _picker = ImagePicker();

  @override
  void initState() {
    super.initState();
    _initFieldsFromGps();
  }

  void _initFieldsFromGps() {
    if (widget.initialAddress != null && widget.initialAddress!.isNotEmpty) {
      _addressLine1Controller.text = widget.initialAddress!;
    }
    if (widget.initialCity != null && widget.initialCity!.isNotEmpty) {
      _cityController.text = widget.initialCity!;
    }
    if (widget.initialDistrict != null && widget.initialDistrict!.isNotEmpty) {
      _districtController.text = widget.initialDistrict!;
    }
    if (widget.initialState != null && widget.initialState!.isNotEmpty) {
      _stateController.text = widget.initialState!;
    }
    if (widget.initialPincode != null && widget.initialPincode!.isNotEmpty) {
      _pincodeController.text = widget.initialPincode!;
    }
    if (widget.initialOutsidePhotoBytes != null) {
      _outsidePhotoBytes = widget.initialOutsidePhotoBytes;
      _outsidePhotoFilename = 'shop_outside.jpg';
    }
    if (widget.initialInsidePhotoBytes != null) {
      _insidePhotoBytes = widget.initialInsidePhotoBytes;
      _insidePhotoFilename = 'shop_inside.jpg';
    }
  }

  @override
  void dispose() {
    _shopNameController.dispose();
    _customerNameController.dispose();
    _aadhaarController.dispose();
    _phoneController.dispose();
    _secondaryPhoneController.dispose();
    _emailController.dispose();
    _addressLine1Controller.dispose();
    _addressLine2Controller.dispose();
    _cityController.dispose();
    _districtController.dispose();
    _stateController.dispose();
    _pincodeController.dispose();
    _gstController.dispose();
    _panController.dispose();
    super.dispose();
  }

  void _onBack() {
    if (_currentStep > 0 && _currentStep < 5) {
      setState(() => _currentStep--);
    } else {
      Navigator.of(context).pop();
    }
  }

  String _getStepTitle() {
    switch (_currentStep) {
      case 0:
        return 'NEXT: SHOP & CUSTOMER DETAILS';
      case 1:
        return 'NEXT: SHOP PHOTOS';
      case 2:
        return 'NEXT: CONTACT & ADDRESS';
      case 3:
        return 'NEXT: TAX DETAILS';
      case 4:
        return 'REVIEW & FINISH';
      case 5:
        return 'FINISH';
      default:
        return 'VISIT RECORD';
    }
  }

  void _validateAndContinue() {
    FocusScope.of(context).unfocus();
    setState(() => _fieldErrors.clear());

    if (_currentStep == 0) {
      if (_shopNameController.text.trim().isEmpty) {
        setState(() => _fieldErrors['shopName'] = 'Shop Name is required');
        _showToast('Please enter Shop Name', isError: true);
        return;
      }
      if (_customerNameController.text.trim().isEmpty) {
        setState(() => _fieldErrors['customerName'] = 'Customer Name is required');
        _showToast('Please enter Customer Name', isError: true);
        return;
      }
      setState(() => _currentStep = 1);
    } else if (_currentStep == 1) {
      if (_outsidePhotoBytes == null) {
        setState(() => _fieldErrors['outsidePhoto'] = 'Shop Outside Photo is required');
        _showToast('Please upload Shop Outside Photo', isError: true);
        return;
      }
      if (_insidePhotoBytes == null) {
        setState(() => _fieldErrors['insidePhoto'] = 'Shop Inside Photo is required');
        _showToast('Please upload Shop Inside Photo', isError: true);
        return;
      }
      setState(() => _currentStep = 2);
    } else if (_currentStep == 2) {
      if (_phoneController.text.trim().length < 10) {
        setState(() => _fieldErrors['phone'] = 'Enter a valid 10-digit Primary Phone Number');
        _showToast('Please enter a valid 10-digit Primary Phone Number', isError: true);
        return;
      }
      final email = _emailController.text.trim();
      if (email.isNotEmpty && (!email.contains('@') || !email.contains('.'))) {
        setState(() => _fieldErrors['email'] = 'Enter a valid Email Address');
        _showToast('Please enter a valid Email Address', isError: true);
        return;
      }
      if (_addressLine1Controller.text.trim().isEmpty) {
        setState(() => _fieldErrors['address1'] = 'Shop Address Line 1 is required');
        _showToast('Please enter Shop Address Line 1', isError: true);
        return;
      }
      setState(() => _currentStep = 3);
    } else if (_currentStep == 3) {
      if (_hasGst && _gstController.text.trim().isEmpty) {
        setState(() => _fieldErrors['gst'] = 'Enter valid GST Number or switch off GST');
        _showToast('Please enter valid GST Number or switch off GST', isError: true);
        return;
      }
      setState(() => _currentStep = 4);
    }
  }

  void _showToast(String message, {bool isError = false}) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message, style: const TextStyle(fontWeight: FontWeight.w600)),
        backgroundColor: isError ? const Color(0xFFDC2626) : const Color(0xFF0F172A),
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
        duration: const Duration(seconds: 2),
      ),
    );
  }

  Future<void> _pickPhoto({required bool isOutside}) async {
    try {
      final picked = await _picker.pickImage(
        source: ImageSource.camera,
        imageQuality: 85,
        maxWidth: 1200,
      );
      if (picked != null) {
        final bytes = await picked.readAsBytes();
        setState(() {
          if (isOutside) {
            _outsidePhotoBytes = bytes;
            _outsidePhotoFilename = picked.name;
            _fieldErrors.remove('outsidePhoto');
          } else {
            _insidePhotoBytes = bytes;
            _insidePhotoFilename = picked.name;
            _fieldErrors.remove('insidePhoto');
          }
        });
      }
    } catch (e) {
      _showToast('Failed to capture photo: $e');
    }
  }

  Future<void> _submitVisit() async {
    if (_submitting) return;

    final provider = context.read<DistributorProvider>();
    final pos = widget.initialLocation ?? provider.currentPosition;

    setState(() => _submitting = true);

    try {
      final (agent, message) = await provider.onboardShop(
        shopName: _shopNameController.text.trim(),
        ownerName: _customerNameController.text.trim(),
        aadhaarNumber: _aadhaarController.text.trim().isNotEmpty ? _aadhaarController.text.trim() : null,
        phone: _phoneController.text.trim(),
        secondaryPhone: _secondaryPhoneController.text.trim().isNotEmpty ? _secondaryPhoneController.text.trim() : null,
        email: _emailController.text.trim().isNotEmpty ? _emailController.text.trim() : null,
        address: _addressLine1Controller.text.trim(),
        addressLine2: _addressLine2Controller.text.trim().isNotEmpty ? _addressLine2Controller.text.trim() : null,
        city: _cityController.text.trim().isNotEmpty ? _cityController.text.trim() : (widget.initialCity ?? 'Local Area'),
        district: _districtController.text.trim().isNotEmpty ? _districtController.text.trim() : widget.initialDistrict,
        state: _stateController.text.trim().isNotEmpty ? _stateController.text.trim() : widget.initialState,
        pincode: _pincodeController.text.trim().isNotEmpty ? _pincodeController.text.trim() : widget.initialPincode,
        gstNumber: _hasGst && _gstController.text.trim().isNotEmpty ? _gstController.text.trim().toUpperCase() : null,
        panNumber: _panController.text.trim().isNotEmpty ? _panController.text.trim().toUpperCase() : null,
        location: pos,
        photoBytes: _outsidePhotoBytes,
        photoFilename: _outsidePhotoFilename ?? 'shop_outside.jpg',
        insidePhotoBytes: _insidePhotoBytes,
        insidePhotoFilename: _insidePhotoFilename ?? 'shop_inside.jpg',
      );

      final s1 = agent.serialNumber1 ?? agent.agentCode;

      setState(() {
        _createdAgent = agent;
        _serialNo1 = s1;
        _submitting = false;
        _currentStep = 5; // Finish Screen
      });
    } catch (e) {
      setState(() => _submitting = false);
      _showToast('Failed to submit visit: $e');
    }
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: _currentStep == 0 || _currentStep == 5,
      onPopInvokedWithResult: (didPop, result) {
        if (!didPop && _currentStep > 0 && _currentStep < 5) {
          setState(() => _currentStep--);
        }
      },
      child: Scaffold(
        backgroundColor: const Color(0xFFF8FAFC),
        body: SafeArea(
          bottom: false,
          child: Column(
            children: [
              // Top White Header Bar (Clean, readable, white background)
              _buildTopHeader(),

              // Content Area
              Expanded(
                child: _buildStepBody(),
              ),
            ],
          ),
        ),
      ),
    );
  }

  // Top White Header Bar with Progress Bar
  Widget _buildTopHeader() {
    return Container(
      decoration: const BoxDecoration(
        color: Colors.white,
        border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0), width: 1)),
      ),
      padding: const EdgeInsets.fromLTRB(10, 8, 16, 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              IconButton(
                icon: const Icon(Icons.arrow_back, color: Color(0xFF0F172A), size: 24),
                onPressed: _onBack,
                padding: EdgeInsets.zero,
                constraints: const BoxConstraints(),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Text(
                  _getStepTitle(),
                  style: const TextStyle(
                    color: Color(0xFF0F172A),
                    fontSize: 15.5,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.3,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          // Segmented Progress Bar (6 segments on clean white header)
          _buildSegmentedProgressBar(),
        ],
      ),
    );
  }

  Widget _buildSegmentedProgressBar() {
    // 6 segments
    // Step 0 in wizard = Step 2 of flow (Shop & Customer Details) -> segment index 1 active
    // Step 1 = Step 3 (Photos) -> segment index 2 active
    // Step 2 = Step 4 (Contact) -> segment index 3 active
    // Step 3 = Step 5 (Tax) -> segment index 4 active
    // Step 4 = Step 6 (Review) -> segment index 5 active
    // Step 5 = Finish -> all segments completed + checkmark dot!
    final activeIndex = _currentStep == 5 ? 5 : (_currentStep + 1);
    final isFinishScreen = _currentStep == 5;

    return Row(
      children: [
        for (int i = 0; i < 6; i++) ...[
          Expanded(
            child: AnimatedContainer(
              duration: const Duration(milliseconds: 250),
              height: 4.0,
              decoration: BoxDecoration(
                color: (i <= activeIndex) ? const Color(0xFFDC2626) : const Color(0xFFE2E8F0),
                borderRadius: BorderRadius.circular(2),
              ),
            ),
          ),
          if (i < 5) const SizedBox(width: 6),
        ],
        if (isFinishScreen) ...[
          const SizedBox(width: 8),
          Container(
            width: 14,
            height: 14,
            decoration: const BoxDecoration(
              color: Color(0xFF16A34A),
              shape: BoxShape.circle,
            ),
            child: const Icon(Icons.check, size: 10, color: Colors.white),
          ),
        ],
      ],
    );
  }

  Widget _buildStepBody() {
    switch (_currentStep) {
      case 0:
        return _buildStepShopAndCustomer();
      case 1:
        return _buildStepShopPhotos();
      case 2:
        return _buildStepContactAndAddress();
      case 3:
        return _buildStepTaxDetails();
      case 4:
        return _buildStepFinishAndReview();
      case 5:
        return _buildStepFinishSuccess();
      default:
        return const SizedBox.shrink();
    }
  }

  // ==========================================
  // STEP 2: NEXT: SHOP & CUSTOMER DETAILS
  // ==========================================
  Widget _buildStepShopAndCustomer() {
    return Column(
      children: [
        Expanded(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Top Info Callout
                _buildInfoBanner(
                  title: 'Fill shop and customer details',
                  message: 'Enter shop name and customer name.\nAadhaar number is optional.',
                ),
                const SizedBox(height: 14),

                // Form Container Card
                Container(
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      // Field 1: SHOP NAME*
                      _buildFieldHeader(
                        icon: Icons.storefront_outlined,
                        label: 'SHOP NAME',
                        isRequired: true,
                        sublabel: 'Enter shop name',
                      ),
                      const SizedBox(height: 8),
                      _buildTextField(
                        controller: _shopNameController,
                        hintText: 'Enter shop name',
                        textCapitalization: TextCapitalization.words,
                        errorKey: 'shopName',
                      ),

                      const Padding(
                        padding: EdgeInsets.symmetric(vertical: 18),
                        child: Divider(height: 1, color: Color(0xFFF1F5F9)),
                      ),

                      // Field 2: CUSTOMER NAME*
                      _buildFieldHeader(
                        icon: Icons.person_outline_rounded,
                        label: 'CUSTOMER NAME',
                        isRequired: true,
                        sublabel: 'Enter customer name as per Aadhaar card',
                      ),
                      const SizedBox(height: 8),
                      _buildTextField(
                        controller: _customerNameController,
                        hintText: 'Enter customer name',
                        textCapitalization: TextCapitalization.words,
                        errorKey: 'customerName',
                      ),

                      const Padding(
                        padding: EdgeInsets.symmetric(vertical: 18),
                        child: Divider(height: 1, color: Color(0xFFF1F5F9)),
                      ),

                      // Field 3: AADHAAR NUMBER (OPTIONAL)
                      _buildFieldHeader(
                        icon: Icons.badge_outlined,
                        label: 'AADHAAR NUMBER (OPTIONAL)',
                        isRequired: false,
                        sublabel: 'Enter Aadhaar number if available',
                      ),
                      const SizedBox(height: 8),
                      _buildTextField(
                        controller: _aadhaarController,
                        hintText: 'Enter Aadhaar number (optional)',
                        keyboardType: TextInputType.number,
                        trailingIcon: Icons.qr_code_scanner_rounded,
                        onTrailingTap: () {
                          _showToast('Aadhaar Scanner ready');
                        },
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),

                // Bottom Verification Note
                _buildInfoBanner(
                  title: '',
                  message: 'All details will be used for verification and visit record only.\nAadhaar number is optional.',
                ),
                const SizedBox(height: 12),
              ],
            ),
          ),
        ),

        // Bottom Continue Button
        _buildBottomButton(title: 'CONTINUE', onTap: _validateAndContinue),
      ],
    );
  }

  // ==========================================
  // STEP 3: NEXT: SHOP PHOTOS
  // ==========================================
  Widget _buildStepShopPhotos() {
    return Column(
      children: [
        Expanded(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildInfoBanner(
                  title: 'Upload shop photos',
                  message: 'Please upload clear photos of the shop.\nBoth inside and outside photos are required.',
                ),
                const SizedBox(height: 16),

                // 1. SHOP OUTSIDE PHOTO*
                _buildPhotoSection(
                  stepNumber: '1',
                  title: 'SHOP OUTSIDE PHOTO',
                  subtitle: 'Upload photo of the shop from outside',
                  photoBytes: _outsidePhotoBytes,
                  errorText: _fieldErrors['outsidePhoto'],
                  onPick: () => _pickPhoto(isOutside: true),
                  tips: const [
                    (Icons.wb_sunny_outlined, 'Take clear photo in good lighting'),
                    (Icons.store_outlined, 'Make sure shop board is visible'),
                    (Icons.location_on_outlined, 'Stand in front of the shop'),
                  ],
                ),
                const SizedBox(height: 18),

                // 2. SHOP INSIDE PHOTO*
                _buildPhotoSection(
                  stepNumber: '2',
                  title: 'SHOP INSIDE PHOTO',
                  subtitle: 'Upload photo of the shop from inside with shop owner',
                  photoBytes: _insidePhotoBytes,
                  errorText: _fieldErrors['insidePhoto'],
                  onPick: () => _pickPhoto(isOutside: false),
                  tips: const [
                    (Icons.meeting_room_outlined, 'Capture overall interior view'),
                    (Icons.checkroom_outlined, 'Show stock or products clearly'),
                    (Icons.wb_incandescent_outlined, 'Ensure good lighting'),
                  ],
                ),
                const SizedBox(height: 16),

                _buildInfoBanner(
                  title: '',
                  message: 'Photos are used for visit verification and record purpose only. Please ensure genuine photos.',
                ),
                const SizedBox(height: 12),
              ],
            ),
          ),
        ),

        _buildBottomButton(title: 'CONTINUE', onTap: _validateAndContinue),
      ],
    );
  }

  Widget _buildPhotoSection({
    required String stepNumber,
    required String title,
    required String subtitle,
    required Uint8List? photoBytes,
    required VoidCallback onPick,
    required List<(IconData, String)> tips,
    String? errorText,
  }) {
    final hasError = errorText != null && errorText.isNotEmpty;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              '$stepNumber. $title',
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: hasError ? const Color(0xFFDC2626) : const Color(0xFF1E293B),
              ),
            ),
            const Text(' *', style: TextStyle(color: Color(0xFFDC2626), fontWeight: FontWeight.bold)),
          ],
        ),
        const SizedBox(height: 2),
        Text(subtitle, style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
        const SizedBox(height: 10),
        Container(
          decoration: BoxDecoration(
            color: hasError ? const Color(0xFFFEF2F2) : Colors.white,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(
              color: hasError ? const Color(0xFFDC2626) : const Color(0xFFE2E8F0),
              width: hasError ? 1.4 : 1.0,
            ),
          ),
          padding: const EdgeInsets.all(12),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Left: Upload Box
              Expanded(
                flex: 11,
                child: GestureDetector(
                  onTap: onPick,
                  child: Container(
                    height: 140,
                    decoration: BoxDecoration(
                      color: const Color(0xFFF8FAFC),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(
                        color: photoBytes != null ? const Color(0xFF10B981) : const Color(0xFFCBD5E1),
                        width: 1.5,
                      ),
                    ),
                    child: photoBytes != null
                        ? ClipRRect(
                            borderRadius: BorderRadius.circular(10),
                            child: Stack(
                              fit: StackFit.expand,
                              children: [
                                Image.memory(photoBytes, fit: BoxFit.cover),
                                Container(
                                  color: Colors.black.withOpacity(0.2),
                                ),
                                Positioned(
                                  bottom: 6,
                                  left: 6,
                                  right: 6,
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(vertical: 4),
                                    decoration: BoxDecoration(
                                      color: Colors.black.withOpacity(0.7),
                                      borderRadius: BorderRadius.circular(6),
                                    ),
                                    child: const Row(
                                      mainAxisAlignment: MainAxisAlignment.center,
                                      children: [
                                        Icon(Icons.edit, size: 12, color: Colors.white),
                                        SizedBox(width: 4),
                                        Text('Change', style: TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.bold)),
                                      ],
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          )
                        : Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Container(
                                padding: const EdgeInsets.all(10),
                                decoration: const BoxDecoration(
                                  color: Color(0xFFEFF6FF),
                                  shape: BoxShape.circle,
                                ),
                                child: const Icon(Icons.add_a_photo_outlined, size: 22, color: Color(0xFF0F172A)),
                              ),
                              const SizedBox(height: 8),
                              const Text(
                                'Tap to Capture Photo',
                                textAlign: TextAlign.center,
                                style: TextStyle(fontWeight: FontWeight.w700, fontSize: 11, color: Color(0xFF0F172A)),
                              ),
                              const SizedBox(height: 3),
                              const Text('JPG / PNG • Max 5 MB', style: TextStyle(fontSize: 9.5, color: Color(0xFF94A3B8))),
                            ],
                          ),
                  ),
                ),
              ),
              const SizedBox(width: 14),

              // Right: TIPS Column
              Expanded(
                flex: 12,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('TIPS', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF2563EB), letterSpacing: 0.8)),
                    const SizedBox(height: 6),
                    for (int i = 0; i < tips.length; i++) ...[
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Icon(tips[i].$1, size: 15, color: const Color(0xFF475569)),
                          const SizedBox(width: 6),
                          Expanded(
                            child: Text(
                              tips[i].$2,
                              style: const TextStyle(fontSize: 11, color: Color(0xFF334155), height: 1.3),
                            ),
                          ),
                        ],
                      ),
                      if (i < tips.length - 1)
                        const Padding(
                          padding: EdgeInsets.symmetric(vertical: 6),
                          child: Divider(height: 1, color: Color(0xFFF1F5F9)),
                        ),
                    ],
                  ],
                ),
              ),
            ],
          ),
        ),
        if (errorText != null && errorText.isNotEmpty) ...[
          const SizedBox(height: 6),
          Row(
            children: [
              const Icon(Icons.error_outline_rounded, size: 14, color: Color(0xFFDC2626)),
              const SizedBox(width: 5),
              Text(
                errorText,
                style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600, color: Color(0xFFDC2626)),
              ),
            ],
          ),
        ],
      ],
    );
  }

  // ==========================================
  // STEP 4: NEXT: CONTACT & ADDRESS
  // ==========================================
  Widget _buildStepContactAndAddress() {
    return Column(
      children: [
        Expanded(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildInfoBanner(
                  title: 'Fill contact and address details',
                  message: 'Enter partner contact number and verify shop address.',
                ),
                const SizedBox(height: 16),

                // Card 1: Contact Details
                Container(
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _buildFieldHeader(
                        icon: Icons.phone_outlined,
                        label: 'PRIMARY PHONE NUMBER',
                        isRequired: true,
                        sublabel: 'Primary contact number of the shop owner',
                      ),
                      const SizedBox(height: 8),
                      _buildTextField(
                        controller: _phoneController,
                        hintText: 'Enter 10-digit mobile number',
                        keyboardType: TextInputType.phone,
                        prefixText: '+91 ',
                        errorKey: 'phone',
                      ),

                      const Padding(
                        padding: EdgeInsets.symmetric(vertical: 18),
                        child: Divider(height: 1, color: Color(0xFFF1F5F9)),
                      ),

                      _buildFieldHeader(
                        icon: Icons.phone_in_talk_outlined,
                        label: 'SECONDARY PHONE NUMBER (OPTIONAL)',
                        isRequired: false,
                        sublabel: 'Alternative phone number if available',
                      ),
                      const SizedBox(height: 8),
                      _buildTextField(
                        controller: _secondaryPhoneController,
                        hintText: 'Enter secondary number (optional)',
                        keyboardType: TextInputType.phone,
                        prefixText: '+91 ',
                      ),

                      const Padding(
                        padding: EdgeInsets.symmetric(vertical: 18),
                        child: Divider(height: 1, color: Color(0xFFF1F5F9)),
                      ),

                      _buildFieldHeader(
                        icon: Icons.email_outlined,
                        label: 'EMAIL ADDRESS (OPTIONAL)',
                        isRequired: false,
                        sublabel: 'Email address of the shop owner if available',
                      ),
                      const SizedBox(height: 8),
                      _buildTextField(
                        controller: _emailController,
                        hintText: 'Enter email address (optional)',
                        keyboardType: TextInputType.emailAddress,
                        errorKey: 'email',
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),

                // Card 2: Shop Address
                Container(
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _buildFieldHeader(
                        icon: Icons.location_on_outlined,
                        label: 'SHOP ADDRESS LINE 1',
                        isRequired: true,
                        sublabel: 'Shop number, street, market name',
                      ),
                      const SizedBox(height: 8),
                      _buildTextField(
                        controller: _addressLine1Controller,
                        hintText: 'Enter shop address line 1',
                        errorKey: 'address1',
                      ),

                      const Padding(
                        padding: EdgeInsets.symmetric(vertical: 18),
                        child: Divider(height: 1, color: Color(0xFFF1F5F9)),
                      ),

                      _buildFieldHeader(
                        icon: Icons.map_outlined,
                        label: 'SHOP ADDRESS LINE 2 (OPTIONAL)',
                        isRequired: false,
                        sublabel: 'Area, landmark',
                      ),
                      const SizedBox(height: 8),
                      _buildTextField(
                        controller: _addressLine2Controller,
                        hintText: 'Enter address line 2 (optional)',
                      ),

                      const Padding(
                        padding: EdgeInsets.symmetric(vertical: 18),
                        child: Divider(height: 1, color: Color(0xFFF1F5F9)),
                      ),

                      // City & District Row
                      Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text('CITY / TOWN*', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                                const SizedBox(height: 6),
                                _buildTextField(controller: _cityController, hintText: 'City'),
                              ],
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text('DISTRICT*', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                                const SizedBox(height: 6),
                                _buildTextField(controller: _districtController, hintText: 'District'),
                              ],
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),

                      // State & Pincode Row
                      Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text('STATE*', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                                const SizedBox(height: 6),
                                _buildTextField(controller: _stateController, hintText: 'State'),
                              ],
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text('PINCODE*', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                                const SizedBox(height: 6),
                                _buildTextField(
                                  controller: _pincodeController,
                                  hintText: 'Pincode',
                                  keyboardType: TextInputType.number,
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),

                _buildInfoBanner(
                  title: '',
                  message: 'GPS coordinates and verified boundary are tagged with this visit record.',
                ),
                const SizedBox(height: 12),
              ],
            ),
          ),
        ),

        _buildBottomButton(title: 'CONTINUE', onTap: _validateAndContinue),
      ],
    );
  }

  // ==========================================
  // STEP 5: NEXT: TAX DETAILS
  // ==========================================
  Widget _buildStepTaxDetails() {
    return Column(
      children: [
        Expanded(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildInfoBanner(
                  title: 'Tax Information',
                  message: 'Please provide tax details of the shop.\nYou can provide either GST number or PAN number.',
                ),
                const SizedBox(height: 16),

                // 1. DO YOU HAVE GST NO?
                Container(
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                '1. DO YOU HAVE GST NO?',
                                style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w900, color: Color(0xFF0F172A)),
                              ),
                              SizedBox(height: 4),
                              Text(
                                'Switch ON if you have GST number\nSwitch OFF if you do not have GST number',
                                style: TextStyle(fontSize: 11.5, color: Color(0xFF64748B), height: 1.35),
                              ),
                            ],
                          ),
                          Row(
                            children: [
                              Switch(
                                value: _hasGst,
                                activeColor: const Color(0xFF22C55E),
                                activeTrackColor: const Color(0xFFDCFCE7),
                                onChanged: (val) {
                                  setState(() => _hasGst = val);
                                },
                              ),
                              Text(
                                _hasGst ? 'YES' : 'NO',
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w900,
                                  color: _hasGst ? const Color(0xFF16A34A) : const Color(0xFF64748B),
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),

                      if (_hasGst) ...[
                        const SizedBox(height: 16),
                        Container(
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF0FDF4),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: const Color(0xFFBBF7D0)),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  _buildBadgeIcon('GST', const Color(0xFF16A34A)),
                                  const SizedBox(width: 10),
                                  Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        mainAxisSize: MainAxisSize.min,
                                        children: const [
                                          Text(
                                            'GST NUMBER ',
                                            style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13, color: Color(0xFF0F172A)),
                                          ),
                                          Text(
                                            '(REQUIRED)',
                                            style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13, color: Color(0xFFDC2626)),
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 2),
                                      const Text('Enter valid GST number of the shop', style: TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                                    ],
                                  ),
                                ],
                              ),
                              const SizedBox(height: 10),
                              _buildTextField(
                                controller: _gstController,
                                hintText: 'Enter GST number',
                                textCapitalization: TextCapitalization.characters,
                                errorKey: 'gst',
                              ),
                            ],
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
                const SizedBox(height: 14),

                // OR Divider Pill
                Row(
                  children: [
                    const Expanded(child: Divider(color: Color(0xFFE2E8F0), thickness: 1)),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 4),
                      decoration: BoxDecoration(
                        color: const Color(0xFFF1F5F9),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: const Text('OR', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF64748B))),
                    ),
                    const Expanded(child: Divider(color: Color(0xFFE2E8F0), thickness: 1)),
                  ],
                ),
                const SizedBox(height: 14),

                // PAN NUMBER (OPTIONAL)
                Container(
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          _buildBadgeIcon('PAN', const Color(0xFF475569)),
                          const SizedBox(width: 10),
                          const Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'PAN NUMBER (OPTIONAL)',
                                style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13, color: Color(0xFF0F172A)),
                              ),
                              SizedBox(height: 2),
                              Text('Enter PAN number if GST number is not available', style: TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                            ],
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      _buildTextField(
                        controller: _panController,
                        hintText: 'Enter PAN number (optional)',
                        textCapitalization: TextCapitalization.characters,
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),

                // Note Banner
                _buildInfoBanner(
                  title: 'Note',
                  message: '• Provide either GST number or PAN number.\n• This information is used for record and verification purpose only.',
                ),
                const SizedBox(height: 12),
              ],
            ),
          ),
        ),

        _buildBottomButton(title: 'CONTINUE', onTap: _validateAndContinue),
      ],
    );
  }

  // ==========================================
  // STEP 6: FINISH & REVIEW
  // ==========================================
  Widget _buildStepFinishAndReview() {
    final distMeters = widget.distanceResult?.minDistanceM ?? 320;
    final shopName = _shopNameController.text.trim().isNotEmpty ? _shopNameController.text.trim() : 'Sharma Garments';
    final custName = _customerNameController.text.trim().isNotEmpty ? _customerNameController.text.trim() : 'Rajesh Sharma';
    final phone = _phoneController.text.trim().isNotEmpty ? _phoneController.text.trim() : '9829012345';
    final pincode = _pincodeController.text.trim().isNotEmpty ? _pincodeController.text.trim() : '452001';
    final taxText = _hasGst && _gstController.text.trim().isNotEmpty
        ? 'GST No: ${_gstController.text.trim()}'
        : (_panController.text.trim().isNotEmpty ? 'PAN No: ${_panController.text.trim()}' : 'Not provided');

    return Column(
      children: [
        Expanded(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildInfoBanner(
                  title: 'Review your visit details',
                  message: 'Please review all the information below.\nYou can edit any details before submitting.',
                ),
                const SizedBox(height: 16),

                // VISIT SUMMARY Header & EDIT ALL
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text(
                      'VISIT SUMMARY',
                      style: TextStyle(fontSize: 13, fontWeight: FontWeight.w900, color: Color(0xFF0F172A), letterSpacing: 0.5),
                    ),
                    OutlinedButton.icon(
                      onPressed: () => setState(() => _currentStep = 0),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: const Color(0xFF2563EB),
                        side: const BorderSide(color: Color(0xFFBFDBFE)),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        minimumSize: Size.zero,
                        tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                      ),
                      icon: const Icon(Icons.edit_outlined, size: 13),
                      label: const Text('EDIT ALL', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800)),
                    ),
                  ],
                ),
                const SizedBox(height: 10),

                // Review Summary List
                Container(
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  child: Column(
                    children: [
                      _buildReviewTile(
                        icon: Icons.location_on_outlined,
                        iconBg: const Color(0xFFDCFCE7),
                        iconColor: const Color(0xFF16A34A),
                        title: 'GPS NAVIGATE',
                        subtitle: 'Within Range  |  Distance: $distMeters m',
                        subtitleColor: const Color(0xFF16A34A),
                        onTap: () => Navigator.of(context).pop(), // return to GPS Navigate
                      ),
                      const Divider(height: 1, color: Color(0xFFF1F5F9)),
                      _buildReviewTile(
                        icon: Icons.storefront_outlined,
                        iconBg: const Color(0xFFF3E8FF),
                        iconColor: const Color(0xFF9333EA),
                        title: 'SHOP & CUSTOMER DETAILS',
                        subtitle: 'Shop: $shopName  |  Customer: $custName',
                        onTap: () => setState(() => _currentStep = 0),
                      ),
                      const Divider(height: 1, color: Color(0xFFF1F5F9)),
                      _buildReviewTile(
                        icon: Icons.photo_camera_outlined,
                        iconBg: const Color(0xFFEFF6FF),
                        iconColor: const Color(0xFF2563EB),
                        title: 'SHOP PHOTOS',
                        subtitle: 'Outside Photo  |  Inside Photo',
                        onTap: () => setState(() => _currentStep = 1),
                      ),
                      const Divider(height: 1, color: Color(0xFFF1F5F9)),
                      _buildReviewTile(
                        icon: Icons.phone_outlined,
                        iconBg: const Color(0xFFFFEDD5),
                        iconColor: const Color(0xFFEA580C),
                        title: 'CONTACT & ADDRESS',
                        subtitle: 'Contact: $phone  |  Address: 2 Line  |  Pincode: $pincode',
                        onTap: () => setState(() => _currentStep = 2),
                      ),
                      const Divider(height: 1, color: Color(0xFFF1F5F9)),
                      _buildReviewTile(
                        icon: Icons.receipt_long_outlined,
                        iconBg: const Color(0xFFE0F2FE),
                        iconColor: const Color(0xFF0284C7),
                        title: 'TAX DETAILS',
                        subtitle: taxText,
                        onTap: () => setState(() => _currentStep = 3),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),

                _buildInfoBanner(
                  title: 'Important',
                  message: 'Please ensure all details are correct.\nOnce submitted, visit will be recorded and synced.',
                ),
                const SizedBox(height: 14),

                // Ready to Submit Card
                Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF0FDF4),
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: const Color(0xFFBBF7D0)),
                  ),
                  child: Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(8),
                        decoration: const BoxDecoration(
                          color: Color(0xFF16A34A),
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(Icons.check, color: Colors.white, size: 16),
                      ),
                      const SizedBox(width: 12),
                      const Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('Ready to Submit', style: TextStyle(fontWeight: FontWeight.w900, fontSize: 13, color: Color(0xFF166534))),
                            SizedBox(height: 2),
                            Text('All details are complete.\nYou can submit the visit now.', style: TextStyle(fontSize: 11, color: Color(0xFF15803D), height: 1.3)),
                          ],
                        ),
                      ),
                      const Icon(Icons.assignment_turned_in_outlined, color: Color(0xFF16A34A), size: 36),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
              ],
            ),
          ),
        ),

        // SUBMIT VISIT Button
        Container(
          color: Colors.white,
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 18),
          child: SizedBox(
            width: double.infinity,
            height: 54,
            child: ElevatedButton(
              onPressed: _submitting ? null : _submitVisit,
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.black,
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                elevation: 0,
              ),
              child: _submitting
                  ? const SizedBox(
                      width: 24,
                      height: 24,
                      child: CircularProgressIndicator(strokeWidth: 2.5, color: Colors.white),
                    )
                  : const Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(Icons.send_rounded, size: 18),
                        SizedBox(width: 10),
                        Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          crossAxisAlignment: CrossAxisAlignment.center,
                          children: [
                            Text(
                              'SUBMIT VISIT',
                              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w900, letterSpacing: 0.6),
                            ),
                            Text(
                              'Tap to finish and submit visit',
                              style: TextStyle(fontSize: 10, color: Color(0xFF94A3B8)),
                            ),
                          ],
                        ),
                      ],
                    ),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildReviewTile({
    required IconData icon,
    required Color iconBg,
    required Color iconColor,
    required String title,
    required String subtitle,
    Color? subtitleColor,
    required VoidCallback onTap,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(color: iconBg, shape: BoxShape.circle),
              child: Icon(icon, color: iconColor, size: 18),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w900, color: Color(0xFF0F172A))),
                  const SizedBox(height: 2),
                  Text(
                    subtitle,
                    style: TextStyle(fontSize: 11, color: subtitleColor ?? const Color(0xFF64748B)),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            Container(
              padding: const EdgeInsets.all(2),
              decoration: const BoxDecoration(
                color: Color(0xFFDCFCE7),
                shape: BoxShape.circle,
              ),
              child: const Icon(Icons.check, size: 13, color: Color(0xFF16A34A)),
            ),
            const SizedBox(width: 6),
            const Icon(Icons.chevron_right, size: 18, color: Color(0xFF94A3B8)),
          ],
        ),
      ),
    );
  }

  // ==========================================
  // STEP 7: FINISH (Success Screen)
  // ==========================================
  Widget _buildStepFinishSuccess() {
    final shopName = _createdAgent?.shopName ?? (_shopNameController.text.trim().isNotEmpty ? _shopNameController.text.trim() : 'Sharma Garments');
    final isYellowPending = _createdAgent != null && (_createdAgent!.isYellowConflict || _createdAgent!.status == 'pending');
    final hasConflict = _createdAgent?.isYellowConflict == true;
    final isRejected = _createdAgent != null && _createdAgent!.status == 'rejected';

    return SingleChildScrollView(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          // Celebratory Animated Status Badges (Checkmark / Clock / Cross)
          if (isYellowPending)
            const AnimatedClockBadge(size: 76)
          else if (isRejected)
            const AnimatedCrossBadge(size: 76)
          else
            const AnimatedCheckmarkBadge(
              size: 80,
              showConfetti: true,
              showRipple: true,
            ),
          const SizedBox(height: 14),

          Text(
            isYellowPending
                ? 'Visit Submitted\nfor Admin Approval'
                : (isRejected ? 'Visit Marked as\nExcluded / Rejected' : 'Visit Completed\nSuccessfully!'),
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 20.5, fontWeight: FontWeight.w700, color: Color(0xFF1E293B), height: 1.2),
          ),
          const SizedBox(height: 6),
          Text(
            isYellowPending
                ? (hasConflict
                    ? 'Pending approval due to nearby partner within 500m.'
                    : 'Your shop visit has been submitted and is awaiting approval.')
                : (isRejected ? 'Location is outside authorized territory.' : 'Your visit has been recorded.'),
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 12.5, color: Color(0xFF64748B)),
          ),
          const SizedBox(height: 16),

          // Status Confirmation banner
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
            decoration: BoxDecoration(
              color: isYellowPending
                  ? const Color(0xFFFFFBEB)
                  : (isRejected ? const Color(0xFFFEF2F2) : const Color(0xFFF0FDF4)),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: isYellowPending
                    ? const Color(0xFFFDE68A)
                    : (isRejected ? const Color(0xFFFCA5A5) : const Color(0xFFBBF7D0)),
              ),
            ),
            child: Row(
              children: [
                Icon(
                  isYellowPending
                      ? Icons.hourglass_top_rounded
                      : (isRejected ? Icons.error_outline_rounded : Icons.verified_rounded),
                  color: isYellowPending
                      ? const Color(0xFFD97706)
                      : (isRejected ? const Color(0xFFDC2626) : const Color(0xFF16A34A)),
                  size: 22,
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        isYellowPending ? 'Pending Verification' : (isRejected ? 'Notice' : 'Thank you!'),
                        style: TextStyle(
                          fontWeight: FontWeight.w600,
                          fontSize: 13,
                          color: isYellowPending
                              ? const Color(0xFFB45309)
                              : (isRejected ? const Color(0xFF991B1B) : const Color(0xFF15803D)),
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        isYellowPending
                            ? (hasConflict
                                ? 'Nearby partner conflict detected. Admin will verify and approve.'
                                : 'All shop details and photos saved. Admin will verify shortly.')
                            : (isRejected
                                ? 'Location is outside authorized distributor zone.'
                                : 'All details have been saved successfully.'),
                        style: TextStyle(
                          fontSize: 11.5,
                          color: isYellowPending
                              ? const Color(0xFF92400E)
                              : (isRejected ? const Color(0xFF7F1D1D) : const Color(0xFF166534)),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),

          // Unified Professional Summary Card (Shop Name + Serial No. 1 & 2)
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: const Color(0xFFE2E8F0)),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.03),
                  blurRadius: 12,
                  offset: const Offset(0, 4),
                ),
              ],
            ),
            child: Column(
              children: [
                Row(
                  children: [
                    Container(
                      width: 42,
                      height: 42,
                      decoration: BoxDecoration(
                        color: const Color(0xFFEFF6FF),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: const Icon(Icons.storefront_rounded, color: Color(0xFF2E5AAC), size: 22),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'SHOP NAME',
                            style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w600, color: Color(0xFF64748B), letterSpacing: 0.6),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            shopName,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: Color(0xFF1E293B)),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 14),
                  child: Divider(height: 1, color: Color(0xFFF1F5F9)),
                ),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 14),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF8FAFC),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  child: Column(
                    children: [
                      const Text(
                        'VISIT NO.',
                        style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w600, color: Color(0xFF64748B), letterSpacing: 0.6),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        _serialNo1,
                        style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF2E5AAC), letterSpacing: 0.6),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 18),

          // Action Buttons Row (Clean & Properly Aligned)
          Row(
            children: [
              Expanded(
                child: SizedBox(
                  height: 46,
                  child: OutlinedButton.icon(
                    onPressed: () => Navigator.of(context).pop(),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: const Color(0xFF1E293B),
                      side: const BorderSide(color: Color(0xFFCBD5E1), width: 1.2),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    icon: const Icon(Icons.add_circle_outline, size: 16),
                    label: const Text('ADD ANOTHER', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600)),
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: SizedBox(
                  height: 46,
                  child: FilledButton.tonalIcon(
                    onPressed: () {
                      Navigator.of(context).push(
                        MaterialPageRoute(
                          builder: (_) => const VisitHistoryScreen(),
                        ),
                      );
                    },
                    style: FilledButton.styleFrom(
                      backgroundColor: const Color(0xFFEFF6FF),
                      foregroundColor: const Color(0xFF2E5AAC),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    icon: const Icon(Icons.bar_chart_rounded, size: 16),
                    label: const Text('VISIT HISTORY', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600)),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),

          // Primary CTA: BACK TO DASHBOARD
          SizedBox(
            width: double.infinity,
            height: 48,
            child: ElevatedButton.icon(
              onPressed: () => Navigator.of(context).popUntil((route) => route.isFirst),
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF1E293B),
                foregroundColor: Colors.white,
                elevation: 0,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
              icon: const Icon(Icons.home_outlined, size: 18),
              label: const Text('BACK TO DASHBOARD', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, letterSpacing: 0.4)),
            ),
          ),
        ],
      ),
    );
  }

  // ==========================================
  // SHARED REUSABLE COMPONENTS
  // ==========================================
  Widget _buildInfoBanner({required String title, required String message}) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: const Color(0xFFEFF6FF),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFDBEAFE)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 24,
            height: 24,
            decoration: const BoxDecoration(
              color: Color(0xFF2563EB),
              shape: BoxShape.circle,
            ),
            child: const Center(
              child: Text(
                'i',
                style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 14),
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (title.isNotEmpty) ...[
                  Text(
                    title,
                    style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13, color: Color(0xFF0F172A)),
                  ),
                  const SizedBox(height: 3),
                ],
                Text(
                  message,
                  style: const TextStyle(fontSize: 12, color: Color(0xFF475569), height: 1.35),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFieldHeader({
    required IconData icon,
    required String label,
    required bool isRequired,
    required String sublabel,
  }) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
          padding: const EdgeInsets.all(7),
          decoration: BoxDecoration(
            color: const Color(0xFFF1F5F9),
            borderRadius: BorderRadius.circular(10),
          ),
          child: Icon(icon, color: const Color(0xFF0F172A), size: 18),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    label,
                    style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 12.5, color: Color(0xFF0F172A)),
                  ),
                  if (isRequired)
                    const Text('*', style: TextStyle(color: Color(0xFFDC2626), fontWeight: FontWeight.bold)),
                ],
              ),
              const SizedBox(height: 2),
              Text(sublabel, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildTextField({
    required TextEditingController controller,
    required String hintText,
    TextInputType keyboardType = TextInputType.text,
    TextCapitalization textCapitalization = TextCapitalization.none,
    String? prefixText,
    IconData? trailingIcon,
    VoidCallback? onTrailingTap,
    String? errorKey,
  }) {
    final String? err = errorKey != null ? _fieldErrors[errorKey] : null;
    final bool hasError = err != null && err.isNotEmpty;

    return TextFormField(
      controller: controller,
      keyboardType: keyboardType,
      textCapitalization: textCapitalization,
      onChanged: errorKey != null
          ? (_) {
              if (_fieldErrors.containsKey(errorKey)) {
                setState(() => _fieldErrors.remove(errorKey));
              }
            }
          : null,
      style: const TextStyle(fontSize: 13.5, color: Color(0xFF1E293B), fontWeight: FontWeight.w500),
      decoration: InputDecoration(
        hintText: hintText,
        hintStyle: const TextStyle(fontSize: 13, color: Color(0xFF94A3B8), fontWeight: FontWeight.normal),
        errorText: err,
        errorStyle: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600, color: Color(0xFFDC2626)),
        prefixText: prefixText,
        prefixStyle: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13.5, color: Color(0xFF1E293B)),
        suffixIcon: trailingIcon != null
            ? IconButton(
                icon: Icon(trailingIcon, color: const Color(0xFF475569), size: 20),
                onPressed: onTrailingTap,
              )
            : null,
        filled: true,
        fillColor: hasError ? const Color(0xFFFEF2F2) : Colors.white,
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: BorderSide(
            color: hasError ? const Color(0xFFDC2626) : const Color(0xFFCBD5E1),
            width: hasError ? 1.4 : 1.0,
          ),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: BorderSide(
            color: hasError ? const Color(0xFFDC2626) : const Color(0xFF2E5AAC),
            width: 1.5,
          ),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: Color(0xFFDC2626), width: 1.4),
        ),
        focusedErrorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: Color(0xFFDC2626), width: 1.6),
        ),
      ),
    );
  }

  Widget _buildBadgeIcon(String text, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 4),
      decoration: BoxDecoration(
        color: color.withOpacity(0.12),
        borderRadius: BorderRadius.circular(6),
        border: Border.all(color: color.withOpacity(0.3)),
      ),
      child: Text(
        text,
        style: TextStyle(fontSize: 10, fontWeight: FontWeight.w900, color: color),
      ),
    );
  }

  Widget _buildBottomButton({required String title, required VoidCallback onTap}) {
    return Container(
      color: Colors.white,
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
      child: SizedBox(
        width: double.infinity,
        height: 50,
        child: ElevatedButton(
          onPressed: onTap,
          style: ElevatedButton.styleFrom(
            backgroundColor: Colors.black,
            foregroundColor: Colors.white,
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            elevation: 0,
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Text(
                title,
                style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w900, letterSpacing: 0.8),
              ),
              const SizedBox(width: 8),
              const Icon(Icons.arrow_forward_rounded, size: 18),
            ],
          ),
        ),
      ),
    );
  }
}

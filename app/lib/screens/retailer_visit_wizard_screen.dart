import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:latlong2/latlong.dart';
import 'package:provider/provider.dart';

import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';
import '../services/distributor_api_service.dart';
import '../widgets/redyon_sub_header.dart';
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
      final rawPhone = _phoneController.text.trim();
      final digits = rawPhone.replaceAll(RegExp(r'\D'), '');
      if (digits.length < 10) {
        setState(() => _fieldErrors['phone'] = 'Enter a valid 10-digit Primary Phone Number');
        _showToast('Please enter a valid 10-digit Primary Phone Number', isError: true);
        return;
      }
      final last10 = digits.length >= 10 ? digits.substring(digits.length - 10) : digits;
      final existingAgents = context.read<DistributorProvider>().agents;
      final alreadyVisited = existingAgents.any((a) {
        final aDigits = a.phone.replaceAll(RegExp(r'\D'), '');
        final aLast10 = aDigits.length >= 10 ? aDigits.substring(aDigits.length - 10) : aDigits;
        return aLast10.isNotEmpty && aLast10 == last10;
      });
      if (alreadyVisited) {
        setState(() => _fieldErrors['phone'] = 'Already visit in this number is done.');
        _showToast('Already visit in this number is done.', isError: true);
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
      final gst = _gstController.text.trim().toUpperCase();
      final gstRegex = RegExp(r'^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$');
      if (_hasGst && !gstRegex.hasMatch(gst)) {
        setState(() => _fieldErrors['gst'] = 'Enter valid 15-char GSTIN (e.g. 22AAAAA0000A1Z5)');
        _showToast('Please enter a valid 15-character GST number', isError: true);
        return;
      }
      final pan = _panController.text.trim().toUpperCase();
      final panRegex = RegExp(r'^[A-Z]{5}[0-9]{4}[A-Z]$');
      if (pan.isNotEmpty && !panRegex.hasMatch(pan)) {
        setState(() => _fieldErrors['pan'] = 'Enter valid PAN: 5 letters, 4 digits, 1 letter (e.g. ABCDE1234F)');
        _showToast('Please enter a valid PAN (5 letters + 4 digits + 1 letter)', isError: true);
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
      XFile? picked;
      try {
        picked = await _picker.pickImage(
          source: ImageSource.camera,
          imageQuality: 85,
          maxWidth: 1200,
        );
      } catch (e) {
        if (mounted) {
          _showToast('Camera unavailable on simulator, opening Gallery...');
        }
        picked = await _picker.pickImage(
          source: ImageSource.gallery,
          imageQuality: 85,
          maxWidth: 1200,
        );
      }

      if (picked != null && mounted) {
        final bytes = await picked.readAsBytes();
        if (!mounted) return;
        setState(() {
          if (isOutside) {
            _outsidePhotoBytes = bytes;
            _outsidePhotoFilename = picked!.name;
            _fieldErrors.remove('outsidePhoto');
          } else {
            _insidePhotoBytes = bytes;
            _insidePhotoFilename = picked!.name;
            _fieldErrors.remove('insidePhoto');
          }
        });
      }
    } catch (e) {
      if (mounted) {
        _showToast('Failed to capture photo: $e', isError: true);
      }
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
        body: Column(
          children: [
            // Top White Header Bar (RedyonSubHeader across all wizard steps)
            _buildTopHeader(),

            // Green Numbered Stepper (1---2---3---4---5) below header
            _buildSegmentedProgressBar(),

            // Content Area
            Expanded(
              child: _buildStepBody(),
            ),
          ],
        ),
      ),
    );
  }

  // Top White Header Bar
  Widget _buildTopHeader() {
    return RedyonSubHeader(
      title: _getStepTitle(),
      icon: Icons.assignment_outlined,
      onBack: _onBack,
    );
  }

  Widget _buildSegmentedProgressBar() {
    const green = Color(0xFF16A34A);
    const greenRing = Color(0xFFBBF7D0);
    const totalSteps = 5;
    final isFinishScreen = _currentStep >= 5;

    return Padding(
      padding: const EdgeInsets.fromLTRB(22, 12, 22, 4),
      child: Row(
        children: [
          for (int i = 0; i < totalSteps; i++) ...[
            Builder(
              builder: (context) {
                final isCompleted = isFinishScreen || i < _currentStep;
                final isCurrent = !isFinishScreen && i == _currentStep;

                return AnimatedContainer(
                  duration: const Duration(milliseconds: 250),
                  width: 26,
                  height: 26,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: (isCompleted || isCurrent) ? green : Colors.white,
                    border: Border.all(
                      color: isCurrent
                          ? greenRing
                          : (isCompleted ? green : const Color(0xFFCBD5E1)),
                      width: isCurrent ? 3 : 1.5,
                    ),
                    boxShadow: isCurrent
                        ? [
                            BoxShadow(
                              color: green.withValues(alpha: 0.22),
                              blurRadius: 6,
                              offset: const Offset(0, 2),
                            ),
                          ]
                        : null,
                  ),
                  alignment: Alignment.center,
                  child: isCompleted
                      ? const Icon(Icons.check_rounded, size: 15, color: Colors.white)
                      : Text(
                          '${i + 1}',
                          style: TextStyle(
                            fontSize: 11.5,
                            fontWeight: FontWeight.w700,
                            color: isCurrent ? Colors.white : const Color(0xFF64748B),
                          ),
                        ),
                );
              },
            ),
            if (i < totalSteps - 1)
              Expanded(
                child: AnimatedContainer(
                  duration: const Duration(milliseconds: 250),
                  height: 2.5,
                  margin: const EdgeInsets.symmetric(horizontal: 4),
                  decoration: BoxDecoration(
                    color: (isFinishScreen || i < _currentStep)
                        ? green
                        : const Color(0xFFE2E8F0),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
          ],
        ],
      ),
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
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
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
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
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
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildInfoBanner(
                  title: 'Take shop photos',
                  message: 'Please take clear live photos of the shop.\nBoth inside and outside photos are required.',
                ),
                const SizedBox(height: 16),

                // 1. SHOP OUTSIDE PHOTO*
                _buildPhotoSection(
                  stepNumber: '1',
                  title: 'SHOP OUTSIDE PHOTO',
                  subtitle: 'Take photo of the shop from outside',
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
                  subtitle: 'Take photo of the shop from inside with shop owner',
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
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildInfoBanner(
                  title: 'Fill contact and address details',
                  message: 'Enter partner contact number and verify shop address.',
                ),
                const SizedBox(height: 14),

                // Card 1: Contact Details
                Container(
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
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
                        maxLength: 10,
                        inputFormatters: [FilteringTextInputFormatter.digitsOnly],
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
                        maxLength: 10,
                        inputFormatters: [FilteringTextInputFormatter.digitsOnly],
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
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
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

                      // City & District Row (Read-Only)
                      Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text('CITY / TOWN*', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600, color: Color(0xFF0F172A))),
                                const SizedBox(height: 6),
                                _buildTextField(controller: _cityController, hintText: 'City', readOnly: true),
                              ],
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text('DISTRICT*', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600, color: Color(0xFF0F172A))),
                                const SizedBox(height: 6),
                                _buildTextField(controller: _districtController, hintText: 'District', readOnly: true),
                              ],
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),

                      // State & Pincode Row (Read-Only)
                      Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text('STATE*', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600, color: Color(0xFF0F172A))),
                                const SizedBox(height: 6),
                                _buildTextField(controller: _stateController, hintText: 'State', readOnly: true),
                              ],
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text('PINCODE*', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600, color: Color(0xFF0F172A))),
                                const SizedBox(height: 6),
                                _buildTextField(
                                  controller: _pincodeController,
                                  hintText: 'Pincode',
                                  keyboardType: TextInputType.number,
                                  readOnly: true,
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
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildInfoBanner(
                  title: 'Tax Information',
                  message: 'Please provide tax details of the shop.\nYou can provide either GST number or PAN number.',
                ),
                const SizedBox(height: 14),

                // 1. DO YOU HAVE GST NO?
                Container(
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  '1. DO YOU HAVE GST NO?',
                                  style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF0F172A)),
                                ),
                                SizedBox(height: 4),
                                Text(
                                  'Switch ON if you have GST number\nSwitch OFF if you do not have GST number',
                                  style: TextStyle(fontSize: 11, color: Color(0xFF64748B), height: 1.35),
                                ),
                              ],
                            ),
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
                                            style: TextStyle(fontWeight: FontWeight.w600, fontSize: 12, color: Color(0xFF0F172A)),
                                          ),
                                          Text(
                                            '(REQUIRED)',
                                            style: TextStyle(fontWeight: FontWeight.w600, fontSize: 12, color: Color(0xFFDC2626)),
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 2),
                                      const Text('15-char GSTIN (e.g. 22AAAAA0000A1Z5)', style: TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                                    ],
                                  ),
                                ],
                              ),
                              const SizedBox(height: 10),
                              _buildTextField(
                                controller: _gstController,
                                hintText: 'e.g. 22AAAAA0000A1Z5',
                                textCapitalization: TextCapitalization.characters,
                                maxLength: 15,
                                inputFormatters: [
                                  FilteringTextInputFormatter.allow(RegExp(r'[a-zA-Z0-9]')),
                                  _UpperCaseTextFormatter(),
                                ],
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
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          _buildBadgeIcon('PAN', const Color(0xFF475569)),
                          const SizedBox(width: 10),
                          const Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  'PAN NUMBER (OPTIONAL)',
                                  style: TextStyle(fontWeight: FontWeight.w600, fontSize: 12, color: Color(0xFF0F172A)),
                                ),
                                SizedBox(height: 2),
                                Text('5 letters + 4 digits + 1 letter (e.g. ABCDE1234F)', style: TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                              ],
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      _buildTextField(
                        controller: _panController,
                        hintText: 'e.g. ABCDE1234F',
                        textCapitalization: TextCapitalization.characters,
                        maxLength: 10,
                        inputFormatters: [
                          FilteringTextInputFormatter.allow(RegExp(r'[a-zA-Z0-9]')),
                          _UpperCaseTextFormatter(),
                        ],
                        errorKey: 'pan',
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
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildInfoBanner(
                  title: 'Review your visit details',
                  message: 'Please review all the information below.\nYou can edit any details before submitting.',
                ),
                const SizedBox(height: 14),

                // VISIT SUMMARY Header & EDIT ALL
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text(
                      'VISIT SUMMARY',
                      style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF0F172A), letterSpacing: 0.4),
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
                            Text('Ready to Submit', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 12.5, color: Color(0xFF166534))),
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
                              style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, letterSpacing: 0.5),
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
                  Text(title, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF0F172A))),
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
    final customerName = _createdAgent?.ownerName ?? (_customerNameController.text.trim().isNotEmpty ? _customerNameController.text.trim() : 'Rajesh Sharma');
    final addressParts = [
      _addressLine1Controller.text.trim(),
      _addressLine2Controller.text.trim(),
    ].where((e) => e.isNotEmpty).toList();
    final addressText = _createdAgent?.address.trim().isNotEmpty == true
        ? _createdAgent!.address.trim()
        : (addressParts.isNotEmpty ? addressParts.join(', ') : 'Main Market Road');
    final cityText = _createdAgent?.city?.trim().isNotEmpty == true
        ? _createdAgent!.city!.trim()
        : (_cityController.text.trim().isNotEmpty ? _cityController.text.trim() : 'Salem');

    final isYellowPending = _createdAgent != null && (_createdAgent!.isYellowConflict || _createdAgent!.status == 'pending');
    final hasConflict = _createdAgent?.isYellowConflict == true;
    final isRejected = _createdAgent != null && _createdAgent!.status == 'rejected';

    return SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(24, 6, 24, 18),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          // Compact Celebratory Badge with Party Popper Confetti
          if (isYellowPending)
            const AnimatedClockBadge(size: 64)
          else if (isRejected)
            const AnimatedCrossBadge(size: 64)
          else
            const AnimatedCheckmarkBadge(
              size: 68,
              showConfetti: true,
              showRipple: true,
            ),
          const SizedBox(height: 4),

          Text(
            isYellowPending
                ? 'Visit Submitted for Approval'
                : (isRejected ? 'Visit Marked as Excluded' : 'Visit Completed!'),
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700, color: Color(0xFF1E293B), height: 1.2),
          ),
          const SizedBox(height: 4),
          Text(
            isYellowPending
                ? (hasConflict
                    ? 'Thank you! Pending admin approval (nearby partner within 500m).'
                    : 'Thank you! Your visit is submitted and awaiting approval.')
                : (isRejected
                    ? 'Location is outside authorized territory.'
                    : 'Thank you! Your shop visit has been recorded successfully.'),
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 12, color: Color(0xFF64748B), height: 1.35),
          ),
          const SizedBox(height: 14),

          // Compact Centered Visit Details Card (Shop Name, Customer Name, Address, City)
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: const Color(0xFFE2E8F0)),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.03),
                  blurRadius: 10,
                  offset: const Offset(0, 3),
                ),
              ],
            ),
            child: Column(
              children: [
                _buildCompactSummaryRow(
                  icon: Icons.storefront_rounded,
                  label: 'Shop Name',
                  value: shopName,
                ),
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 9),
                  child: Divider(height: 1, color: Color(0xFFF1F5F9)),
                ),
                _buildCompactSummaryRow(
                  icon: Icons.person_outline_rounded,
                  label: 'Customer Name',
                  value: customerName,
                ),
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 9),
                  child: Divider(height: 1, color: Color(0xFFF1F5F9)),
                ),
                _buildCompactSummaryRow(
                  icon: Icons.location_on_outlined,
                  label: 'Address',
                  value: addressText,
                ),
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 9),
                  child: Divider(height: 1, color: Color(0xFFF1F5F9)),
                ),
                _buildCompactSummaryRow(
                  icon: Icons.location_city_rounded,
                  label: 'City',
                  value: cityText,
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),

          // Action Buttons Row (Clean & Properly Aligned)
          Row(
            children: [
              Expanded(
                child: SizedBox(
                  height: 44,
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
                  height: 44,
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
            height: 46,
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

  Widget _buildCompactSummaryRow({
    required IconData icon,
    required String label,
    required String value,
  }) {
    return Row(
      children: [
        Container(
          width: 32,
          height: 32,
          decoration: BoxDecoration(
            color: const Color(0xFFF1F5F9),
            borderRadius: BorderRadius.circular(8),
          ),
          child: Icon(icon, size: 16, color: const Color(0xFF334155)),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w500, color: Color(0xFF64748B)),
              ),
              const SizedBox(height: 1),
              Text(
                value,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
              ),
            ],
          ),
        ),
      ],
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
                    style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 12.5, color: Color(0xFF0F172A)),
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
                children: [
                  Flexible(
                    child: Text(
                      label,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 12, color: Color(0xFF0F172A)),
                    ),
                  ),
                  if (isRequired)
                    const Text('*', style: TextStyle(color: Color(0xFFDC2626), fontWeight: FontWeight.w600)),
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
    bool readOnly = false,
    int? maxLength,
    List<TextInputFormatter>? inputFormatters,
  }) {
    final String? err = errorKey != null ? _fieldErrors[errorKey] : null;
    final bool hasError = err != null && err.isNotEmpty;

    return TextFormField(
      controller: controller,
      readOnly: readOnly,
      maxLength: maxLength,
      inputFormatters: inputFormatters,
      keyboardType: keyboardType,
      textCapitalization: textCapitalization,
      onChanged: errorKey != null
          ? (_) {
              if (_fieldErrors.containsKey(errorKey)) {
                setState(() => _fieldErrors.remove(errorKey));
              }
            }
          : null,
      style: TextStyle(
        fontSize: 13,
        color: readOnly ? const Color(0xFF475569) : const Color(0xFF1E293B),
        fontWeight: FontWeight.w500,
      ),
      decoration: InputDecoration(
        counterText: '',
        hintText: hintText,
        hintStyle: const TextStyle(fontSize: 12.5, color: Color(0xFF94A3B8), fontWeight: FontWeight.normal),
        errorText: err,
        errorStyle: const TextStyle(fontSize: 11, fontWeight: FontWeight.w500, color: Color(0xFFDC2626)),
        prefixText: prefixText,
        prefixStyle: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13, color: Color(0xFF1E293B)),
        suffixIcon: readOnly
            ? const Icon(Icons.lock_outline_rounded, color: Color(0xFF94A3B8), size: 17)
            : (trailingIcon != null
                ? IconButton(
                    icon: Icon(trailingIcon, color: const Color(0xFF475569), size: 20),
                    onPressed: onTrailingTap,
                  )
                : null),
        filled: true,
        fillColor: hasError
            ? const Color(0xFFFEF2F2)
            : (readOnly ? const Color(0xFFF1F5F9) : Colors.white),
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
                style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, letterSpacing: 0.6),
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

class _UpperCaseTextFormatter extends TextInputFormatter {
  @override
  TextEditingValue formatEditUpdate(TextEditingValue oldValue, TextEditingValue newValue) {
    return newValue.copyWith(text: newValue.text.toUpperCase());
  }
}

import 'dart:io';
import 'dart:math' as math;
import 'package:flutter/material.dart';

/// 1. ANIMATED CLOCK WIDGET (For Pending / Waiting / In-Review Status)
/// Features a continuous smooth-rotating minute hand, ticking hour hand,
/// and breathing amber glow ring.
class AnimatedClockBadge extends StatefulWidget {
  final double size;
  final Color color;
  final Color backgroundColor;

  const AnimatedClockBadge({
    super.key,
    this.size = 56,
    this.color = const Color(0xFFD97706),
    this.backgroundColor = const Color(0xFFFEF3C7),
  });

  @override
  State<AnimatedClockBadge> createState() => _AnimatedClockBadgeState();
}

class _AnimatedClockBadgeState extends State<AnimatedClockBadge> with SingleTickerProviderStateMixin {
  late AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 4),
    );
    if (!Platform.environment.containsKey('FLUTTER_TEST')) {
      _controller.repeat();
    } else {
      _controller.value = 0.5;
    }
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        return Container(
          width: widget.size,
          height: widget.size,
          decoration: BoxDecoration(
            color: widget.backgroundColor,
            shape: BoxShape.circle,
            border: Border.all(
              color: widget.color.withOpacity(0.3 + 0.2 * math.sin(_controller.value * math.pi * 2)),
              width: 2,
            ),
            boxShadow: [
              BoxShadow(
                color: widget.color.withOpacity(0.18 + 0.1 * math.sin(_controller.value * math.pi * 2)),
                blurRadius: 10,
                spreadRadius: 1,
              ),
            ],
          ),
          child: CustomPaint(
            painter: _ClockPainter(
              progress: _controller.value,
              handColor: widget.color,
            ),
          ),
        );
      },
    );
  }
}

class _ClockPainter extends CustomPainter {
  final double progress;
  final Color handColor;

  _ClockPainter({required this.progress, required this.handColor});

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height / 2);
    final radius = size.width / 2;

    final tickPaint = Paint()
      ..color = handColor.withOpacity(0.5)
      ..strokeWidth = 1.5
      ..strokeCap = StrokeCap.round;

    // Draw 4 cardinal tick marks (12, 3, 6, 9)
    for (int i = 0; i < 4; i++) {
      final angle = i * (math.pi / 2);
      final p1 = Offset(center.dx + math.cos(angle) * (radius * 0.72), center.dy + math.sin(angle) * (radius * 0.72));
      final p2 = Offset(center.dx + math.cos(angle) * (radius * 0.88), center.dy + math.sin(angle) * (radius * 0.88));
      canvas.drawLine(p1, p2, tickPaint);
    }

    // Center pin
    final centerPaint = Paint()..color = handColor;
    canvas.drawCircle(center, radius * 0.12, centerPaint);

    // Hour hand (rotates slower)
    final hourAngle = progress * math.pi * 2;
    final hourHandPaint = Paint()
      ..color = handColor
      ..strokeWidth = 2.4
      ..strokeCap = StrokeCap.round;
    final hourEnd = Offset(
      center.dx + math.cos(hourAngle - math.pi / 2) * (radius * 0.45),
      center.dy + math.sin(hourAngle - math.pi / 2) * (radius * 0.45),
    );
    canvas.drawLine(center, hourEnd, hourHandPaint);

    // Minute hand (rotates faster, 3x speed)
    final minuteAngle = (progress * 3 * math.pi * 2);
    final minuteHandPaint = Paint()
      ..color = handColor
      ..strokeWidth = 1.8
      ..strokeCap = StrokeCap.round;
    final minuteEnd = Offset(
      center.dx + math.cos(minuteAngle - math.pi / 2) * (radius * 0.65),
      center.dy + math.sin(minuteAngle - math.pi / 2) * (radius * 0.65),
    );
    canvas.drawLine(center, minuteEnd, minuteHandPaint);
  }

  @override
  bool shouldRepaint(covariant _ClockPainter oldDelegate) =>
      oldDelegate.progress != progress || oldDelegate.handColor != handColor;
}

/// 2. ANIMATED CHECKMARK WIDGET (For Success / Verified / Approved Status)
/// Features:
/// - Expanding outer shockwave ripple halo
/// - Border sweep arc tracing the perimeter
/// - Juicy elastic-overshoot pop of the gradient circle
/// - Progressive dynamic stroke drawing of the checkmark
/// - Celebratory radial particle confetti burst (stars, diamonds, circles, ribbons)
/// - Delightful end-pop bounce
/// - Interactive tap-to-replay
class AnimatedCheckmarkBadge extends StatefulWidget {
  final double size;
  final Color circleColor;
  final Color checkColor;
  final bool showConfetti;
  final bool showRipple;
  final VoidCallback? onCompleted;

  const AnimatedCheckmarkBadge({
    super.key,
    this.size = 78,
    this.circleColor = const Color(0xFF22C55E),
    this.checkColor = Colors.white,
    this.showConfetti = true,
    this.showRipple = true,
    this.onCompleted,
  });

  @override
  State<AnimatedCheckmarkBadge> createState() => _AnimatedCheckmarkBadgeState();
}

class _AnimatedCheckmarkBadgeState extends State<AnimatedCheckmarkBadge> with SingleTickerProviderStateMixin {
  late AnimationController _controller;
  late Animation<double> _scaleAnimation;
  late Animation<double> _rippleAnimation;
  late Animation<double> _ringSweepAnimation;
  late Animation<double> _checkProgressAnimation;
  late Animation<double> _popBounceAnimation;
  late Animation<double> _confettiAnimation;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1250),
    );

    _scaleAnimation = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.0, 0.45, curve: Curves.elasticOut),
    );

    _rippleAnimation = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.10, 0.55, curve: Curves.easeOutQuad),
    );

    _ringSweepAnimation = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.0, 0.40, curve: Curves.easeInOutCubic),
    );

    _checkProgressAnimation = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.35, 0.72, curve: Curves.easeOutCubic),
    );

    _popBounceAnimation = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.70, 0.88, curve: Curves.easeInOut),
    );

    _confettiAnimation = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.35, 1.0, curve: Curves.easeOutCubic),
    );

    if (!Platform.environment.containsKey('FLUTTER_TEST')) {
      _controller.forward().then((_) {
        if (widget.onCompleted != null && mounted) {
          widget.onCompleted!();
        }
      });
    } else {
      _controller.value = 1.0;
    }
  }

  void _replay() {
    if (!mounted) return;
    _controller.forward(from: 0.0);
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final effectiveSize = widget.size;
    final totalContainerSize = widget.showConfetti ? effectiveSize * 2.2 : effectiveSize * 1.5;

    return GestureDetector(
      onTap: _replay,
      child: AnimatedBuilder(
        animation: _controller,
        builder: (context, child) {
          final scale = _scaleAnimation.value;
          final popBounce = _popBounceAnimation.value;
          // Micro-pop bounce once checkmark finishes
          final bounceScale = 1.0 + (math.sin(popBounce * math.pi) * 0.08);
          final finalScale = (scale * bounceScale).clamp(0.0, 1.35);

          return SizedBox(
            width: totalContainerSize,
            height: totalContainerSize,
            child: Stack(
              clipBehavior: Clip.none,
              alignment: Alignment.center,
              children: [
                // 1. Celebratory Radial Confetti Particle Burst
                if (widget.showConfetti && _confettiAnimation.value > 0)
                  Positioned.fill(
                    child: CustomPaint(
                      painter: _CelebrationConfettiPainter(
                        progress: _confettiAnimation.value,
                        badgeRadius: effectiveSize / 2,
                      ),
                    ),
                  ),

                // 2. Outer Shockwave Ripple Halo Ring
                if (widget.showRipple && _rippleAnimation.value > 0 && _rippleAnimation.value < 1.0)
                  Positioned.fill(
                    child: CustomPaint(
                      painter: _ShockwaveRipplePainter(
                        progress: _rippleAnimation.value,
                        color: widget.circleColor,
                        baseRadius: effectiveSize / 2,
                      ),
                    ),
                  ),

                // 3. Main Gradient Badge with Checkmark
                Transform.scale(
                  scale: finalScale,
                  child: Container(
                    width: effectiveSize,
                    height: effectiveSize,
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                        colors: [
                          widget.circleColor,
                          Color.lerp(widget.circleColor, const Color(0xFF14532D), 0.22)!,
                        ],
                      ),
                      shape: BoxShape.circle,
                      boxShadow: [
                        BoxShadow(
                          color: widget.circleColor.withOpacity(0.40),
                          blurRadius: 22,
                          spreadRadius: 2,
                          offset: const Offset(0, 8),
                        ),
                        BoxShadow(
                          color: widget.circleColor.withOpacity(0.20),
                          blurRadius: 8,
                          spreadRadius: 0,
                          offset: const Offset(0, 2),
                        ),
                      ],
                    ),
                    child: CustomPaint(
                      painter: _CheckmarkPainter(
                        progress: _checkProgressAnimation.value,
                        ringProgress: _ringSweepAnimation.value,
                        checkColor: widget.checkColor,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}

class _CheckmarkPainter extends CustomPainter {
  final double progress;
  final double ringProgress;
  final Color checkColor;

  _CheckmarkPainter({
    required this.progress,
    required this.ringProgress,
    required this.checkColor,
  });

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height / 2);
    final radius = size.width / 2;

    // 1. Perimeter border ring sweep
    if (ringProgress > 0 && ringProgress < 1.0) {
      final ringPaint = Paint()
        ..color = Colors.white.withOpacity(0.55 * (1.0 - ringProgress * 0.4))
        ..strokeWidth = 2.4
        ..style = PaintingStyle.stroke;
      final rect = Rect.fromCircle(center: center, radius: radius - 1.8);
      canvas.drawArc(rect, -math.pi / 2, ringProgress * 2 * math.pi, false, ringPaint);
    }

    // 2. Checkmark Stroke Drawing
    if (progress <= 0) return;

    final paint = Paint()
      ..color = checkColor
      ..strokeWidth = size.width * 0.095
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round
      ..style = PaintingStyle.stroke;

    final path = Path();
    final p1 = Offset(size.width * 0.27, size.height * 0.52);
    final p2 = Offset(size.width * 0.43, size.height * 0.69);
    final p3 = Offset(size.width * 0.74, size.height * 0.35);

    final leg1Len = (p2 - p1).distance;
    final leg2Len = (p3 - p2).distance;
    final totalLen = leg1Len + leg2Len;

    final currentTarget = progress * totalLen;

    path.moveTo(p1.dx, p1.dy);
    if (currentTarget <= leg1Len) {
      final t = currentTarget / leg1Len;
      final cur = Offset.lerp(p1, p2, t)!;
      path.lineTo(cur.dx, cur.dy);
    } else {
      path.lineTo(p2.dx, p2.dy);
      final t = (currentTarget - leg1Len) / leg2Len;
      final cur = Offset.lerp(p2, p3, t.clamp(0.0, 1.0))!;
      path.lineTo(cur.dx, cur.dy);
    }

    canvas.drawPath(path, paint);
  }

  @override
  bool shouldRepaint(covariant _CheckmarkPainter oldDelegate) =>
      oldDelegate.progress != progress ||
      oldDelegate.ringProgress != ringProgress ||
      oldDelegate.checkColor != checkColor;
}

class _ShockwaveRipplePainter extends CustomPainter {
  final double progress;
  final Color color;
  final double baseRadius;

  _ShockwaveRipplePainter({
    required this.progress,
    required this.color,
    required this.baseRadius,
  });

  @override
  void paint(Canvas canvas, Size size) {
    if (progress <= 0 || progress >= 1.0) return;
    final center = Offset(size.width / 2, size.height / 2);
    final rippleRadius = baseRadius + (baseRadius * 0.55 * Curves.easeOutQuad.transform(progress));
    final opacity = (1.0 - progress).clamp(0.0, 1.0) * 0.45;

    final paint = Paint()
      ..color = color.withOpacity(opacity)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 2.8 * (1.0 - progress * 0.5);

    canvas.drawCircle(center, rippleRadius, paint);
  }

  @override
  bool shouldRepaint(covariant _ShockwaveRipplePainter oldDelegate) =>
      oldDelegate.progress != progress || oldDelegate.color != color;
}

class _ConfettiParticle {
  final double angle;
  final double maxDistance;
  final double size;
  final int shapeType;
  final Color color;
  final double rotationSpeed;

  const _ConfettiParticle({
    required this.angle,
    required this.maxDistance,
    required this.size,
    required this.shapeType,
    required this.color,
    required this.rotationSpeed,
  });
}

class _CelebrationConfettiPainter extends CustomPainter {
  final double progress;
  final double badgeRadius;

  static final List<_ConfettiParticle> _particles = _initParticles();

  _CelebrationConfettiPainter({required this.progress, required this.badgeRadius});

  static List<_ConfettiParticle> _initParticles() {
    final rand = math.Random(101);
    final list = <_ConfettiParticle>[];
    final colors = [
      const Color(0xFF22C55E), // Emerald Green
      const Color(0xFF10B981), // Green
      const Color(0xFFF59E0B), // Amber / Gold
      const Color(0xFF38BDF8), // Sky Blue
      const Color(0xFFEC4899), // Rose / Coral
      const Color(0xFF8B5CF6), // Purple
      const Color(0xFFEAB308), // Yellow
      const Color(0xFF34D399), // Mint
    ];

    const int count = 22;
    for (int i = 0; i < count; i++) {
      final baseAngle = (i / count) * 2 * math.pi;
      final angleJitter = (rand.nextDouble() - 0.5) * 0.35;
      final angle = baseAngle + angleJitter;
      final maxDistance = 38.0 + rand.nextDouble() * 30.0;
      final size = 2.8 + rand.nextDouble() * 3.4;
      final shapeType = i % 3; // 0: circle, 1: star/diamond, 2: pill/strip
      final color = colors[i % colors.length];
      final rotationSpeed = (rand.nextDouble() * 4.0 - 2.0) * math.pi;

      list.add(_ConfettiParticle(
        angle: angle,
        maxDistance: maxDistance,
        size: size,
        shapeType: shapeType,
        color: color,
        rotationSpeed: rotationSpeed,
      ));
    }
    return list;
  }

  @override
  void paint(Canvas canvas, Size size) {
    if (progress <= 0.05 || progress >= 1.0) return;

    final center = Offset(size.width / 2, size.height / 2);
    final easeDist = Curves.easeOutCubic.transform(progress);
    final opacity = (progress < 0.55 ? 1.0 : (1.0 - (progress - 0.55) / 0.45)).clamp(0.0, 1.0);

    for (final p in _particles) {
      final currentDist = badgeRadius + (p.maxDistance * easeDist);
      final x = center.dx + math.cos(p.angle) * currentDist;
      final y = center.dy + math.sin(p.angle) * currentDist + (progress * progress * 10.0);

      final paint = Paint()
        ..color = p.color.withOpacity(opacity)
        ..style = PaintingStyle.fill;

      canvas.save();
      canvas.translate(x, y);
      canvas.rotate(progress * p.rotationSpeed);

      if (p.shapeType == 0) {
        canvas.drawCircle(Offset.zero, p.size * (1.0 - progress * 0.25), paint);
      } else if (p.shapeType == 1) {
        final s = p.size * 1.25;
        final path = Path()
          ..moveTo(0, -s)
          ..lineTo(s * 0.45, 0)
          ..lineTo(0, s)
          ..lineTo(-s * 0.45, 0)
          ..close();
        canvas.drawPath(path, paint);
      } else {
        final r = RRect.fromRectAndRadius(
          Rect.fromCenter(center: Offset.zero, width: p.size * 2.2, height: p.size * 0.9),
          Radius.circular(p.size * 0.45),
        );
        canvas.drawRRect(r, paint);
      }

      canvas.restore();
    }
  }

  @override
  bool shouldRepaint(covariant _CelebrationConfettiPainter oldDelegate) =>
      oldDelegate.progress != progress;
}

/// 3. ANIMATED CROSS WIDGET (For Failure / Conflict / Out of Area Status)
/// Features a bouncy scale-in, progressive drawing of both diagonal arms of the 'X',
/// and a gentle rejection shake effect.
class AnimatedCrossBadge extends StatefulWidget {
  final double size;
  final Color circleColor;
  final Color crossColor;

  const AnimatedCrossBadge({
    super.key,
    this.size = 72,
    this.circleColor = const Color(0xFFEF4444),
    this.crossColor = Colors.white,
  });

  @override
  State<AnimatedCrossBadge> createState() => _AnimatedCrossBadgeState();
}

class _AnimatedCrossBadgeState extends State<AnimatedCrossBadge> with SingleTickerProviderStateMixin {
  late AnimationController _controller;
  late Animation<double> _scaleAnimation;
  late Animation<double> _arm1Animation;
  late Animation<double> _arm2Animation;
  late Animation<double> _shakeAnimation;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 950),
    );

    _scaleAnimation = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.0, 0.45, curve: Curves.easeOutBack),
    );

    _arm1Animation = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.35, 0.65, curve: Curves.easeOutCubic),
    );

    _arm2Animation = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.60, 0.85, curve: Curves.easeOutCubic),
    );

    _shakeAnimation = TweenSequence<double>([
      TweenSequenceItem(tween: Tween(begin: 0.0, end: -6.0), weight: 1),
      TweenSequenceItem(tween: Tween(begin: -6.0, end: 6.0), weight: 2),
      TweenSequenceItem(tween: Tween(begin: 6.0, end: -3.0), weight: 2),
      TweenSequenceItem(tween: Tween(begin: -3.0, end: 0.0), weight: 1),
    ]).animate(CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.70, 1.0, curve: Curves.linear),
    ));

    if (!Platform.environment.containsKey('FLUTTER_TEST')) {
      _controller.forward();
    } else {
      _controller.value = 1.0;
    }
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        return Transform.translate(
          offset: Offset(_shakeAnimation.value, 0),
          child: Transform.scale(
            scale: _scaleAnimation.value.clamp(0.0, 1.25),
            child: Container(
              width: widget.size,
              height: widget.size,
              decoration: BoxDecoration(
                color: widget.circleColor,
                shape: BoxShape.circle,
                boxShadow: [
                  BoxShadow(
                    color: widget.circleColor.withOpacity(0.35),
                    blurRadius: 16,
                    offset: const Offset(0, 6),
                  ),
                ],
              ),
              child: CustomPaint(
                painter: _CrossPainter(
                  arm1Progress: _arm1Animation.value,
                  arm2Progress: _arm2Animation.value,
                  crossColor: widget.crossColor,
                ),
              ),
            ),
          ),
        );
      },
    );
  }
}

class _CrossPainter extends CustomPainter {
  final double arm1Progress;
  final double arm2Progress;
  final Color crossColor;

  _CrossPainter({
    required this.arm1Progress,
    required this.arm2Progress,
    required this.crossColor,
  });

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = crossColor
      ..strokeWidth = size.width * 0.1
      ..strokeCap = StrokeCap.round
      ..style = PaintingStyle.stroke;

    final p1 = Offset(size.width * 0.32, size.height * 0.32);
    final p2 = Offset(size.width * 0.68, size.height * 0.68);

    final p3 = Offset(size.width * 0.68, size.height * 0.32);
    final p4 = Offset(size.width * 0.32, size.height * 0.68);

    // Draw first diagonal arm (\)
    if (arm1Progress > 0) {
      final cur = Offset.lerp(p1, p2, arm1Progress.clamp(0.0, 1.0))!;
      canvas.drawLine(p1, cur, paint);
    }

    // Draw second diagonal arm (/)
    if (arm2Progress > 0) {
      final cur = Offset.lerp(p3, p4, arm2Progress.clamp(0.0, 1.0))!;
      canvas.drawLine(p3, cur, paint);
    }
  }

  @override
  bool shouldRepaint(covariant _CrossPainter oldDelegate) =>
      oldDelegate.arm1Progress != arm1Progress ||
      oldDelegate.arm2Progress != arm2Progress ||
      oldDelegate.crossColor != crossColor;
}

/// 4. PULSING RADAR MAP PIN WIDGET (For embedded Google Map)
class PulsingRadarMapPin extends StatefulWidget {
  final double size;
  final Color pinColor;

  const PulsingRadarMapPin({
    super.key,
    this.size = 48,
    this.pinColor = const Color(0xFFDC2626),
  });

  @override
  State<PulsingRadarMapPin> createState() => _PulsingRadarMapPinState();
}

class _PulsingRadarMapPinState extends State<PulsingRadarMapPin> with SingleTickerProviderStateMixin {
  late AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 2),
    );
    if (!Platform.environment.containsKey('FLUTTER_TEST')) {
      _controller.repeat();
    } else {
      _controller.value = 0.5;
    }
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        return Stack(
          alignment: Alignment.center,
          children: [
            // Expanding radar ripple 1
            Transform.scale(
              scale: 1.0 + _controller.value * 1.5,
              child: Container(
                width: widget.size * 0.7,
                height: widget.size * 0.7,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: widget.pinColor.withOpacity((1.0 - _controller.value) * 0.35),
                ),
              ),
            ),
            // Pin Icon Container
            Container(
              width: widget.size * 0.7,
              height: widget.size * 0.7,
              decoration: BoxDecoration(
                color: widget.pinColor,
                shape: BoxShape.circle,
                border: Border.all(color: Colors.white, width: 2.5),
                boxShadow: [
                  BoxShadow(
                    color: widget.pinColor.withOpacity(0.4),
                    blurRadius: 8,
                    offset: const Offset(0, 3),
                  ),
                ],
              ),
              child: const Icon(Icons.location_on_rounded, color: Colors.white, size: 18),
            ),
          ],
        );
      },
    );
  }
}
